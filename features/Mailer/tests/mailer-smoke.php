<?php
declare(strict_types=1);

/**
 *	Nino
 *	mailer-smoke.php	Contract test for the Mailer feature (Modules\Mailer):
 *										the manifest and the activation through \Nino\Features,
 *										the SMTP transport itself against a fake server run as a
 *										child process (no network) - the dialogue, the message it
 *										builds, From resolution, refusals and a dead port - and
 *										the workbench panel with its permission. Travels with the
 *										feature and runs against the checkout three levels up, or
 *										the one NINO_ROOT names (see tests/harness.php there).
 *
 *	Usage: php features/Mailer/tests/mailer-smoke.php
 *	       NINO_ROOT=../nino php features/Mailer/tests/mailer-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';


// --- The fake SMTP server, as a child process -------------------------------

/**
 *	A local port nothing is listening on: bind it, then close it again. Good
 *	enough for "nothing is listening" - a real gap between the two calls is
 *	not a concern on a loopback address in a test sandbox.
 *
 *	@return 	int
 */
function freeMailerPort(): int {

	$probe = stream_socket_server( 'tcp://127.0.0.1:0', $errno, $errstr );
	if( $probe === false )
		throw new \RuntimeException( 'could not reserve a port: '. $errstr );

	$name = stream_socket_get_name( $probe, false );
	$port = (int) substr( $name, (int) strrpos( $name, ':' ) + 1 );
	fclose( $probe );

	return $port;
}

/**
 *	Start tests/fake-smtp-server.php as a child process and wait for it to
 *	report the port it bound. Registers a shutdown function so the process
 *	is killed even if a check fails or throws.
 *
 *	@return 	array										{ process, port, controlFile, logFile }
 */
function startMailerServer(): array {

	$controlFile	= sys_get_temp_dir(). '/nino-mailer-smoke-control-'. uniqid(). '.json';
	$logFile			= sys_get_temp_dir(). '/nino-mailer-smoke-log-'. uniqid(). '.json';
	file_put_contents( $controlFile, '{}' );

	$descriptors = [ 0 => [ 'pipe', 'r' ], 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ];
	$process = proc_open( [ PHP_BINARY, __DIR__. '/fake-smtp-server.php', $controlFile, $logFile ], $descriptors, $pipes );

	if( is_resource( $process ) === false )
		throw new \RuntimeException( 'could not start the fake smtp server' );

	$port = (int) trim( (string) fgets( $pipes[1] ) );
	fclose( $pipes[0] );

	register_shutdown_function( static function() use ( $process, $pipes, $controlFile, $logFile ): void {
		if( is_resource( $process ) === true )
			proc_terminate( $process );
		foreach( $pipes as $pipe )
			if( is_resource( $pipe ) === true )
				@fclose( $pipe );
		@unlink( $controlFile );
		@unlink( $logFile );
	} );

	if( $port <= 0 )
		throw new \RuntimeException( 'the fake smtp server did not report a port' );

	return [ 'process' => $process, 'port' => $port, 'controlFile' => $controlFile, 'logFile' => $logFile ];
}

function setMailerControl( array $server, array $control ): void {
	file_put_contents( $server['controlFile'], json_encode( $control ) );
}

/**
 *	Removes any log left over from an earlier session, so waitForMailerLog()
 *	cannot mistake a stale file for this one's
 *
 *	@param		array 		$server
 *
 *	@return 	void
 */
function resetMailerLog( array $server ): void {
	@unlink( $server['logFile'] );
}

/**
 *	@param		array 		$server
 *	@param		float			$timeoutSeconds
 *
 *	@return 	array|null							{ commands: string[], data: string }, null if no session completed in time
 */
function waitForMailerLog( array $server, float $timeoutSeconds = 2.0 ): ?array {

	$deadline = microtime( true ) + $timeoutSeconds;

	while( microtime( true ) < $deadline ) {

		clearstatcache( true, $server['logFile'] );

		if( is_file( $server['logFile'] ) === true ) {
			$decoded = json_decode( (string) file_get_contents( $server['logFile'] ), true );
			if( is_array( $decoded ) === true )
				return $decoded;
		}

		usleep( 10000 );
	}

	return null;
}

// The workbench's entry point, which ninoCall() hands a panel action
$panel = [ \Nino\Admin\Admin::class, 'handlePost' ];

$server = startMailerServer();


// --- The feature - manifest and activation ----------------------------------

echo "The feature - manifest and activation\n";

$appData = ninoSandbox( 'mailer' );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$dir = dirname( __DIR__ );
$manifest = \Nino\Features::manifest( $dir );
check( 'the manifest validates, key "mailer"', is_array( $manifest ) && $manifest['key'] === 'mailer' && ninoWarnings() === [] );
check( 'the feature is written for this kernel, and brings no migration of the settings of Nino 1', is_array( $manifest ) && \Nino\Features::satisfies( $manifest['nino'] ) === true && isset( $manifest['components'] ) === false
	&& method_exists( \Nino\Modules\Mailer::class, 'upgrade' ) === false );
check( 'it names and describes itself in both interface languages', is_array( $manifest )
	&& \Nino\Features::localized( $manifest['description'], 'de_DE' ) !== \Nino\Features::localized( $manifest['description'], 'en_US' ) );
check( 'the hint of the From address is told in both languages, and the manual names the setting by its own label, in a line each under a thousand bytes', is_array( $manifest )
	&& \Nino\Features::localized( $manifest['settings']['from']['hint'], 'de_DE' ) !== \Nino\Features::localized( $manifest['settings']['from']['hint'], 'en_US' )
	&& ( static function() use ( $manifest ): bool {
		foreach( [ 'en_US', 'de_DE' ] as $locale ) {
			$line = \Nino\Features::localized( $manifest['manual']['callbacks']['/nino/mail/send'], $locale );
			if( strlen( $line ) >= 1000 || str_contains( $line, \Nino\Features::localized( $manifest['settings']['from']['label'], $locale ) ) === false )
				return false;
		}
		return true;
	} )() );
check( 'the settings schema declares every setting this feature reads', is_array( $manifest )
	&& array_keys( $manifest['settings'] ) === [ 'host', 'port', 'encryption', 'username', 'password', 'from', 'fromName', 'timeout', 'verify' ] );
check( 'it declares the file of last errors it keeps, so a backup carries it', is_array( $manifest ) && $manifest['data'] === [ '/data/mailer.php' ] );
check( 'the port may be 0, which is what it is until somebody sets one', is_array( $manifest ) && $manifest['settings']['port']['min'] === 0 && $manifest['settings']['port']['default'] === 0 );

\Nino\AppData::writeContentData( $appData, [ '/nino/modules', '/nino/locales/available', '/nino/locales/native' ] );
ninoWarnings();

// Where this kernel has the Legal module: the type its unit creates, which is what
// the feature's section is added to when it is activated below
$legalFile	= $root. '/_nino/Nino/Modules/Legal/install/elements/privacy.php';
$hasLegal		= class_exists( '\\Nino\\Modules\\Legal' ) === true && is_file( $legalFile ) === true;

if( $hasLegal === true )
	check( 'the module\'s type is seeded', \Nino\Elements::seed( $appData, 'privacy', include $legalFile, [ 'de_DE', 'en_US' ] ) === true );

check( 'the Features registry lists it, inactive', ( \Nino\Features::get( $appData, 'mailer' )['active'] ?? null ) === false );
check( 'activation succeeds', \Nino\Features::activate( $appData, 'mailer' ) === true );
check( 'the class is listed and the version recorded', in_array( '\\Nino\\Modules\\Mailer', \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'], true ) === true
	&& \Nino\Features::get( $appData, 'mailer' )['installed'] === $manifest['version'] );
check( 'its unit carries the feature\'s section of the privacy policy, and nothing else', array_keys( include $dir. '/install/manifest.php' ) === [ 'elements' ]
	&& ( include $dir. '/install/manifest.php' )['elements'] === [ 'privacy' => 'elements/privacy.php' ] && is_file( $dir. '/install/elements/privacy.php' ) === true );

if( $hasLegal === false )
	echo "  note - this Nino has no \\Nino\\Modules\\Legal: the section is not added to a type here, tests/legal-smoke.php of the catalogue says what it can\n";
else {
	$privacyOf = static fn( string $locale ): array => (array) \Nino\Elements::getElement( $appData, '/privacy/mailer', $locale, false );
	check( 'activation added the section "mailer" to the module\'s type, in both languages and at its position', ( $privacyOf( 'de_DE' )['title'] ?? null ) === 'E-Mail-Versand'
		&& ( $privacyOf( 'en_US' )['title'] ?? null ) === 'Sending emails' && ( $privacyOf( 'en_US' )['order'] ?? null ) === 540 );

	// An editor's change stays, and the next activation adds nothing
	\Nino\Filesystem::mutate( $appData, '/elements/privacy.php', static function( array $type ): array {
		$type['de_DE']['mailer']['title'] = 'Vom Redakteur geändert';
		return $type;
	}, [] );
	$typeBefore = \Nino\Filesystem::getFileContent( $appData, '/elements/privacy.php', [] );
	check( 'activating again leaves the type as it is - an edited section stays and nothing is added twice', \Nino\Features::activate( $appData, 'mailer' ) === true
		&& \Nino\Filesystem::getFileContent( $appData, '/elements/privacy.php', [] ) === $typeBefore );
}
check( 'the settings answer their defaults', \Nino\Features::settings( $appData, 'mailer' ) === [
	'host' => '', 'port' => 0, 'encryption' => 'starttls', 'username' => '', 'password' => '',
	'from' => '', 'fromName' => '', 'timeout' => 15, 'verify' => true,
] );

\Nino\Modules::callModules( $appData, 'init' );
check( 'init registers the transport under \\Nino\\Mail::TRANSPORT', isset( $appData['./nino/callbacks'][ \Nino\Mail::TRANSPORT ] ) === true );

echo "\n";


// --- The port, from the encryption -----------------------------------------

echo "Modules\\Mailer::port - 0 is what the encryption says, any other number is used as it is\n";

check( 'port 0 with STARTTLS is 587, with TLS from the start 465, with none 25',
	\Nino\Modules\Mailer::port( [ 'port' => 0, 'encryption' => 'starttls' ] ) === 587
	&& \Nino\Modules\Mailer::port( [ 'port' => 0, 'encryption' => 'tls' ] ) === 465
	&& \Nino\Modules\Mailer::port( [ 'port' => 0, 'encryption' => 'none' ] ) === 25 );
check( 'an explicit port wins over the encryption, a mismatch included', \Nino\Modules\Mailer::port( [ 'port' => 2525, 'encryption' => 'tls' ] ) === 2525
	&& \Nino\Modules\Mailer::port( [ 'port' => 587, 'encryption' => 'tls' ] ) === 587 );
check( 'the settings as they are stored resolve the same way - nothing saved is port 0, so STARTTLS, so 587', \Nino\Modules\Mailer::port( \Nino\Features::settings( $appData, 'mailer' ) ) === 587 );


echo "\n";


// --- Not configured, and no From address available -------------------------

echo "Modules\\Mailer::callbackSend - not configured leaves the mail for mail()\n";

$notConfigured = [ 'to' => 'to@example.org', 'subject' => 'x', 'body' => 'y', 'replyTo' => '', 'sender' => '', 'headers' => 'MIME-Version: 1.0', 'sent' => null ];
\Nino\Modules\Mailer::callbackSend( $appData, $notConfigured );
check( 'an empty host leaves "sent" at null rather than false', $notConfigured['sent'] === null );
check( 'and warns nothing - this is the expected, unconfigured state', ninoWarnings() === [] );

\Nino\Features::saveSettings( $appData, 'mailer', [ 'host' => '127.0.0.1', 'port' => (string) $server['port'], 'encryption' => 'none', 'timeout' => '5' ] );

$noFrom = [ 'to' => 'to@example.org', 'subject' => 'x', 'body' => 'y', 'replyTo' => '', 'sender' => '', 'headers' => 'MIME-Version: 1.0', 'sent' => null ];
\Nino\Modules\Mailer::callbackSend( $appData, $noFrom );
check( 'a host with neither a kernel sender nor a "from" setting refuses rather than guessing', $noFrom['sent'] === false );
check( 'and records why, without ever mentioning a password', str_contains( implode( ' ', ninoWarnings() ), 'From address' ) === true );

\Nino\Features::saveSettings( $appData, 'mailer', [
	'username'	=> 'mailer-user',
	'password'	=> 's3cret-passw0rd',
	'from'			=> 'no-reply@example.org',
	'fromName'	=> 'Café Nino',
] );

echo "\n";


// --- A real send against the fake server ------------------------------------

echo "Modules\\Mailer\\Smtp - a real SMTP session against the fake server\n";

\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
resetMailerLog( $server );

$sentSubject = "Grüße!\r\nBcc: x@example.org"; // \Nino\Mail::send() itself strips the header-injection attempt
$sentBody = "<p>Hello</p>\n.Signature line\nBye"; // the middle line must be dot-stuffed on the wire

$sendResult = \Nino\Mail::send( $appData, 'to@example.org', $sentSubject, $sentBody, 'reply@example.org' );
check( 'the send reports success', $sendResult === true );

$session = waitForMailerLog( $server );
check( 'the fake server received exactly one session', is_array( $session ) === true );

$commands = $session['commands'] ?? [];
$data			= (string) ( $session['data'] ?? '' );

check( 'the client greeted with EHLO', ( static function() use ( $commands ): bool {
	foreach( $commands as $command )
		if( str_starts_with( strtoupper( $command ), 'EHLO' ) === true )
			return true;
	return false;
} )() );

$authCommand = null;
foreach( $commands as $command )
	if( str_starts_with( strtoupper( $command ), 'AUTH PLAIN ' ) === true )
		$authCommand = $command;
check( 'it authenticated with AUTH PLAIN, advertised by the fake server\'s EHLO', $authCommand !== null );
check( 'the credentials travel as the advertised base64(\0user\0pass), decodable back to what was configured',
	$authCommand !== null && base64_decode( substr( $authCommand, strlen( 'AUTH PLAIN ' ) ) ) === "\0mailer-user\0s3cret-passw0rd" );

check( 'MAIL FROM names the configured From address', in_array( 'MAIL FROM:<no-reply@example.org>', $commands, true ) === true );
check( 'exactly one RCPT TO for the one recipient', array_values( array_filter( $commands, static fn( string $c ): bool => str_starts_with( $c, 'RCPT TO:' ) ) ) === [ 'RCPT TO:<to@example.org>' ] );
check( 'DATA was sent', in_array( 'DATA', $commands, true ) === true );

check( 'the payload uses CRLF line endings throughout, never a bare LF', preg_match( '/(?<!\r)\n/', $data ) !== 1 );
check( 'it ends with the DATA terminator, CRLF "." CRLF', str_ends_with( $data, "\r\n.\r\n" ) === true );
check( 'a non-ascii subject is RFC 2047 B-encoded and decodes back to the original', ( static function() use ( $data, $sentSubject ): bool {
	if( preg_match( '/^Subject: =\?UTF-8\?B\?([A-Za-z0-9+\/=]+)\?=\r$/m', $data, $m ) !== 1 )
		return false;
	// _headerValue() in Mail::send() already stripped the injected header line
	return base64_decode( $m[1] ) === "Grüße!Bcc: x@example.org";
} )() );
check( 'Content-Type from the kernel\'s own header block is carried through', str_contains( $data, "Content-Type: text/html; charset=UTF-8\r\n" ) === true );
check( 'Reply-To from the mail is present', str_contains( $data, "Reply-To: reply@example.org\r\n" ) === true );
check( 'MIME-Version appears exactly once - not duplicated with the kernel\'s own', substr_count( $data, 'MIME-Version:' ) === 1 );
check( 'Date and Message-ID headers are present', preg_match( '/^Date: .+\r$/m', $data ) === 1 && preg_match( '/^Message-ID: <[0-9a-f]+@127\.0\.0\.1>\r$/m', $data ) === 1 );
check( 'the body line starting with "." was dot-stuffed', str_contains( $data, "\r\n..Signature line\r\n" ) === true );
/*	Not quoted: an encoded word is not a quoted-string and may not stand
	inside one (RFC 2047 section 5), so a reader that takes the quotes at
	their word shows the site owner "=?UTF-8?B?Q2Fmw6kgTmluMg==?=". A name
	that needs no encoding keeps its quotes, which is what lets it carry a
	comma or a full stop	*/
check( 'the From: header uses the configured address and RFC 2047-encodes the non-ascii display name, unquoted',
	preg_match( '/^From: (=\?UTF-8\?B\?[A-Za-z0-9+\/=]+\?=) <no-reply@example\.org>\r$/m', $data, $m ) === 1
	&& mb_decode_mimeheader( $m[1] ) === 'Café Nino' );

echo "\n";


// --- A subject longer than one encoded word may be --------------------------

echo "A long non-ascii subject - RFC 2047 words, folded the way the kernel folds\n";

\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
resetMailerLog( $server );

/*	An encoded word may be 75 characters and no more (RFC 2047 section 2), and
	a subject this long is several of them. \Nino\Mail::send() encodes a
	subject with mb_encode_mimeheader(), which splits and folds; this used to
	base64 the whole value into one word of whatever length came out, so a
	subject somebody wrote in German went onto the wire as a single header line
	of 148 characters - past what an encoded word may be and, for a longer one,
	past what a header line may be	*/
$longSubject = 'Grüße aus München: der monatliche Rundbrief über Bücher, Größen und Straßenbahnen im Frühjahr';

check( 'a long non-ascii subject sends', \Nino\Mail::send( $appData, 'to@example.org', $longSubject, '<p>Hello</p>', '' ) === true );

$longData	= (string) ( waitForMailerLog( $server )['data'] ?? '' );
// The Subject line and everything folded under it, which is every following
// line that begins with whitespace
$subjectLines = preg_match( '/^Subject: [^\r\n]*(?:\r\n[ \t][^\r\n]*)*/m', $longData, $m ) === 1
	? preg_split( '/\r\n/', $m[0] ) ?: []
	: [];

check( 'the subject is encoded exactly the way \Nino\Mail::send() encodes one, which is what this feature claims to do',
	str_contains( $longData, 'Subject: '. mb_encode_mimeheader( $longSubject, 'UTF-8', 'B' ). "\r\n" ) === true );
check( '...so it stands on several lines rather than on one long one', count( $subjectLines ) > 1 );
/*	75 is the whole of an encoded word, delimiters included. The first line is
	81 characters all the same, because mb_encode_mimeheader() is not told that
	"Subject: " stands in front of it - the kernel does not tell it either,
	since mail() puts that prefix on afterwards, and being the same as the
	kernel is what this is measured against	*/
check( '...as several encoded words, none over the 75 characters RFC 2047 allows one',
	preg_match_all( '/=\?[^?]+\?[BbQq]\?[^?]*\?=/', implode( '', $subjectLines ), $words ) > 1
	&& array_filter( $words[0], static fn( string $word ): bool => strlen( $word ) > 75 ) === [] );
check( '...and the whole of it decodes back to what was sent',
	mb_decode_mimeheader( substr( implode( "\r\n", $subjectLines ), strlen( 'Subject: ' ) ) ) === $longSubject );

echo "\n";


// --- A body no server has to take apart -------------------------------------

echo "The body - quoted-printable, 76 characters a line, one Content-Transfer-Encoding\n";

/*	One paragraph of 1,800 characters with umlauts and an emoji is what a
	contact form's message becomes in the owner's mail; SMTP takes 998 octets a
	line, so the paragraph cannot go out as the one line it is. The other
	lines: a full stop alone and one that starts with one, bare LF and bare CR
	ends, a space at the end of a line	*/
$paragraph = mb_substr( str_repeat( 'Größe, Übung und Grüße aus München 😀 ', 60 ), 0, 1800 );
$hardBody	 = '<p>'. $paragraph. "</p>\n.\n.Signature\r\ntrailing \rbare cr\nend";

\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
resetMailerLog( $server );
check( 'a mail with a 1,800 character paragraph sends', \Nino\Mail::send( $appData, 'to@example.org', 'x', $hardBody, '' ) === true );

$bodyData		= (string) ( waitForMailerLog( $server )['data'] ?? '' );
$bodyParts	= explode( "\r\n\r\n", $bodyData, 2 );
$bodyHeader = $bodyParts[0];
$bodyWire		= $bodyParts[1] ?? '';

// What the receiving server undoes: the terminator and the stuffed dots
$bodyLines	= explode( "\r\n", substr( $bodyWire, 0, -strlen( "\r\n.\r\n" ) ) );
$bodyUnstuffed = array_map( static fn( string $line ): string => str_starts_with( $line, '..' ) ? substr( $line, 1 ) : $line, $bodyLines );

check( 'no line of the message is over 76 characters, the headers apart', max( array_map( 'strlen', $bodyLines ) ) <= 76 );
check( 'no line of the message, header or body, is over 998 octets', max( array_map( 'strlen', explode( "\r\n", $bodyData ) ) ) <= 998 );
check( 'the body says what it is encoded in, once', preg_match_all( '/^Content-Transfer-Encoding:/mi', $bodyHeader ) === 1
	&& str_contains( $bodyHeader, "\r\nContent-Transfer-Encoding: quoted-printable" ) === true );
check( '...and decodes to the text sent, byte for byte, with CRLF line ends', quoted_printable_decode( implode( "\r\n", $bodyUnstuffed ) )
	=== preg_replace( '/\r\n|\r|\n/', "\r\n", $hardBody ) );
check( 'a line of a full stop alone and one starting with a full stop are dot-stuffed after the encoding',
	in_array( '..', $bodyLines, true ) === true && in_array( '..Signature', $bodyLines, true ) === true );
check( 'the dialogue is still CRLF throughout and ends with the terminator', preg_match( '/(?<!\r)\n/', $bodyData ) !== 1 && str_ends_with( $bodyData, "\r\n.\r\n" ) === true );

// An encoded line that starts with a full stop is stuffed as well: this paragraph breaks where the soft line break leaves one at the head of the next line
$dotBody = str_repeat( 'a', 74 ). str_repeat( '.', 40 );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
resetMailerLog( $server );
\Nino\Mail::send( $appData, 'to@example.org', 'x', $dotBody, '' );
$dotWire		= explode( "\r\n\r\n", (string) ( waitForMailerLog( $server )['data'] ?? '' ), 2 )[1] ?? '';
$dotLines		= explode( "\r\n", substr( $dotWire, 0, -strlen( "\r\n.\r\n" ) ) );
check( 'a full stop that the line break of the encoding puts first on a line is stuffed', count( array_filter( $dotLines, static fn( string $line ): bool => str_starts_with( $line, '..' ) ) ) === 1
	&& quoted_printable_decode( implode( "\r\n", array_map( static fn( string $line ): string => str_starts_with( $line, '..' ) ? substr( $line, 1 ) : $line, $dotLines ) ) ) === $dotBody );

// A header block with an encoding of its own does not make two
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
resetMailerLog( $server );
$ownEncoding = [ 'to' => 'to@example.org', 'subject' => 'x', 'body' => 'y', 'replyTo' => '', 'sender' => '', 'headers' => "MIME-Version: 1.0\r\ncontent-transfer-encoding: 8bit\r\nContent-Type: text/plain", 'sent' => null ];
\Nino\Modules\Mailer::callbackSend( $appData, $ownEncoding );
$ownEncodingData = (string) ( waitForMailerLog( $server )['data'] ?? '' );
check( 'a block that names an encoding of its own is replaced by the one the body is in', $ownEncoding['sent'] === true
	&& preg_match_all( '/^Content-Transfer-Encoding:/mi', $ownEncodingData ) === 1 && stripos( $ownEncodingData, '8bit' ) === false );

// A subject without a space to fold at, longer than a line may be
$longWord = str_repeat( 'x', 1500 );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
resetMailerLog( $server );
\Nino\Mail::send( $appData, 'to@example.org', $longWord, 'y', '' );
$longWordData = (string) ( waitForMailerLog( $server )['data'] ?? '' );
check( 'a subject of 1,500 characters without a space stands on lines of 998 octets at most', max( array_map( 'strlen', explode( "\r\n", $longWordData ) ) ) <= 998 );
check( '...the subject decodes back to what was sent', preg_match( '/^Subject: [^\r\n]*(?:\r\n[ \t][^\r\n]*)*/m', $longWordData, $wordMatch ) === 1
	&& mb_decode_mimeheader( substr( $wordMatch[0], strlen( 'Subject: ' ) ) ) === $longWord );
check( '...and every encoded word of it is 75 characters at most', preg_match_all( '/=\?UTF-8\?B\?[^?]*\?=/', $wordMatch[0], $words ) > 1
	&& max( array_map( 'strlen', $words[0] ) ) <= 75 );

echo "\n";


// --- From resolution: the setting wins where it is set ---------------------

echo "From resolution\n";

/*	The kernel's envelope sender, set the way the kernel reads it: the
	'[[/project/mail/address/envelope]]' textfill. A site practically always
	has one - the wizard writes the owner's address - so the setting has to win
	over it, or an authenticated server refuses the sender	*/
\Nino\Html::addFills( $appData, [ '[[/project/mail/address/envelope]]' => 'kernel-sender@example.org' ], '*' );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
resetMailerLog( $server );
check( 'a send with a kernel sender and a setting succeeds', \Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', 'reply@example.org' ) === true );

$ownSession = waitForMailerLog( $server );
$ownData = (string) ( $ownSession['data'] ?? '' );
$ownCommands = $ownSession['commands'] ?? [];
check( 'MAIL FROM is the setting, not the kernel\'s sender', in_array( 'MAIL FROM:<no-reply@example.org>', $ownCommands, true ) === true
	&& in_array( 'MAIL FROM:<kernel-sender@example.org>', $ownCommands, true ) === false );
check( 'the header block has one From: line, the setting with its name - and the kernel\'s is gone', substr_count( $ownData, "\r\nFrom:" ) === 1
	&& preg_match( '/^From: (=\?UTF-8\?B\?[A-Za-z0-9+\/=]+\?=) <no-reply@example\.org>\r$/m', $ownData, $ownMatch ) === 1
	&& mb_decode_mimeheader( $ownMatch[1] ) === 'Café Nino' && str_contains( $ownData, 'kernel-sender@example.org' ) === false );
check( '...and every other line of the block is kept: Content-Type and Reply-To, MIME-Version once', str_contains( $ownData, "Content-Type: text/html; charset=UTF-8\r\n" ) === true
	&& str_contains( $ownData, "Reply-To: reply@example.org\r\n" ) === true && substr_count( $ownData, 'MIME-Version:' ) === 1 );
check( '...a Reply-To of the mail\'s own is kept, once, and the kernel\'s sender is not put beside it', substr_count( $ownData, "\r\nReply-To:" ) === 1 );
check( '...the From: line standing where the kernel\'s stood, between them', preg_match( '/Content-Type: [^\r]+\r\nFrom: [^\r]+\r\nReply-To: /', $ownData ) === 1 );

// A mail with no Reply-To of its own: the replies go to the site's sender, which the From: line no longer names
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
resetMailerLog( $server );
\Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', '' );
$noReplyData = (string) ( waitForMailerLog( $server )['data'] ?? '' );
check( 'where the block has no Reply-To the kernel\'s sender is added as one, once', substr_count( $noReplyData, "\r\nReply-To: kernel-sender@example.org\r\n" ) === 1 && substr_count( $noReplyData, "\r\nReply-To:" ) === 1 );

// A header block made by hand: the From: stands where it stood, before the line that follows it
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
resetMailerLog( $server );
$handMade = [ 'to' => 'to@example.org', 'subject' => 'x', 'body' => 'y', 'replyTo' => 'r@example.org', 'sender' => 'k@example.org', 'headers' => "MIME-Version: 1.0\r\nFrom: k@example.org\r\nX-A: 1\r\nContent-Type: text/plain\r\nReply-To: r@example.org", 'sent' => null ];
\Nino\Modules\Mailer::callbackSend( $appData, $handMade );
$handData = (string) ( waitForMailerLog( $server )['data'] ?? '' );
check( 'a hand-made block: the setting\'s From: stands where the kernel\'s stood, before the line after it, and is the only one', $handMade['sent'] === true
	&& substr_count( $handData, "\r\nFrom:" ) === 1 && preg_match( '/\r\nFrom: [^\r]*<no-reply@example\.org>\r\nX-A: 1\r\nContent-Type: text\/plain\r\nReply-To: r@example\.org\r\n/', $handData ) === 1
	&& str_contains( $handData, 'k@example.org' ) === false );

// Where the setting is empty, the site's sender is the envelope and the header, as before
\Nino\Features::saveSettings( $appData, 'mailer', [ 'from' => '' ] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
resetMailerLog( $server );
check( 'a send with a kernel sender and no setting succeeds', \Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', '' ) === true );

$kernelSenderSession = waitForMailerLog( $server );
$kernelSenderData = (string) ( $kernelSenderSession['data'] ?? '' );
$kernelSenderCommands = $kernelSenderSession['commands'] ?? [];
check( 'MAIL FROM is the kernel\'s own sender where the setting is empty', in_array( 'MAIL FROM:<kernel-sender@example.org>', $kernelSenderCommands, true ) === true );
check( 'the header block\'s own From: is kept, and Mailer adds none of its own', substr_count( $kernelSenderData, "\r\nFrom:" ) === 1
	&& str_contains( $kernelSenderData, "From: kernel-sender@example.org\r\n" ) === true );
check( '...and nothing is added to the block, no Reply-To either', str_contains( $kernelSenderData, 'Reply-To:' ) === false );

// ...and where there is neither, the mail is refused (the check above, with no setting)
\Nino\Html::addFills( $appData, [ '[[/project/mail/address/envelope]]' => '' ], '*' );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
ninoWarnings();
check( 'with neither a kernel sender nor a setting the send is refused', \Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', '' ) === false
	&& str_contains( (string) ( $appData['./mailer/last'] ?? '' ), 'From address' ) === true );
ninoWarnings();

// No kernel sender, a setting: the header block has no From: and ours is added
\Nino\Features::saveSettings( $appData, 'mailer', [ 'from' => 'no-reply@example.org' ] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
resetMailerLog( $server );
check( 'a send with no kernel sender and a setting succeeds', \Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', '' ) === true );
$addedData = (string) ( waitForMailerLog( $server )['data'] ?? '' );
check( '...with one From: line of the setting, and no Reply-To - there is no sender of the site to name', substr_count( $addedData, "\r\nFrom:" ) === 1 && str_contains( $addedData, '<no-reply@example.org>' ) === true
	&& str_contains( $addedData, 'Reply-To:' ) === false );

echo "\n";


// --- Several recipients on one "to" -----------------------------------------

echo "Several recipients on one comma-separated \"to\"\n";

resetMailerLog( $server );
$multiRecipient = [
	'to' => 'a@example.org, b@example.org',
	'subject' => 'many',
	'body' => '<p>hi</p>',
	'replyTo' => '',
	'sender' => '',
	'headers' => "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8",
	'sent' => null,
];
\Nino\Modules\Mailer::callbackSend( $appData, $multiRecipient );
check( 'a mail with several comma-separated addresses is accepted, one RCPT TO per address', $multiRecipient['sent'] === true );

$multiSession = waitForMailerLog( $server );
$rcpts = array_values( array_filter( $multiSession['commands'] ?? [], static fn( string $c ): bool => str_starts_with( $c, 'RCPT TO:' ) ) );
check( 'both addresses were RCPT TO\'d, in order', $rcpts === [ 'RCPT TO:<a@example.org>', 'RCPT TO:<b@example.org>' ] );

echo "\n";


// --- AUTH LOGIN, when that is the only mechanism advertised -----------------

echo "AUTH LOGIN, when the server offers no AUTH PLAIN\n";

setMailerControl( $server, [ 'authMethods' => 'LOGIN' ] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
resetMailerLog( $server );
check( 'the send still succeeds, over AUTH LOGIN instead', \Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', '' ) === true );

$loginSession = waitForMailerLog( $server );
$loginCommands = $loginSession['commands'] ?? [];
check( 'AUTH LOGIN was used, not AUTH PLAIN', in_array( 'AUTH LOGIN', $loginCommands, true ) === true
	&& array_filter( $loginCommands, static fn( string $c ): bool => str_starts_with( $c, 'AUTH PLAIN' ) ) === [] );
check( 'the username and password each travel base64-encoded, on their own line, after AUTH LOGIN', ( static function() use ( $loginCommands ): bool {
	$i = array_search( 'AUTH LOGIN', $loginCommands, true );
	return $i !== false && ( $loginCommands[$i + 1] ?? null ) === base64_encode( 'mailer-user' ) && ( $loginCommands[$i + 2] ?? null ) === base64_encode( 's3cret-passw0rd' );
} )() );

setMailerControl( $server, [] );

echo "\n";


// --- Refusals ----------------------------------------------------------------

echo "Refusals: RCPT and AUTH\n";

setMailerControl( $server, [ 'failRcpt' => true ] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
check( 'a 550 to RCPT TO is a failure, not an exception', \Nino\Mail::send( $appData, 'refused@example.org', 'x', 'y', '' ) === false );
check( 'a warning names the server\'s own reply, never the password', ( static function(): bool {
	foreach( ninoWarnings() as $warning )
		if( str_starts_with( $warning, 'Mailer: ' ) === true && str_contains( $warning, 'mailbox unavailable' ) === true && str_contains( $warning, 's3cret' ) === false )
			return true;
	return false;
} )() );

setMailerControl( $server, [ 'failAuth' => true ] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
check( 'a 535 to AUTH is a failure', \Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', '' ) === false );
check( 'and is recorded too, without the password', ( static function(): bool {
	foreach( ninoWarnings() as $warning )
		if( str_starts_with( $warning, 'Mailer: ' ) === true && str_contains( $warning, 'authentication failed' ) === true && str_contains( $warning, 's3cret' ) === false )
			return true;
	return false;
} )() );
check( 'a refused AUTH gets no sender hint', str_contains( (string) ( $appData['./mailer/last'] ?? '' ), 'authentication failed' ) === true
	&& str_contains( (string) ( $appData['./mailer/last'] ?? '' ), '(hint: ' ) === false && str_contains( (string) ( $appData['./mailer/last'] ?? '' ), '(Hinweis: ' ) === false );

// A sender the server refuses (a 5xx to MAIL FROM) is explained: the server's
// line, the address that was refused, and a hint in both languages of the feature
setMailerControl( $server, [ 'failMailFrom' => true ] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
ninoWarnings();
check( 'a 550 to MAIL FROM is a failure', \Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', '' ) === false );
$senderReason = (string) ( $appData['./mailer/last'] ?? '' );
check( 'the reason carries the server\'s own line', str_contains( $senderReason, '550 5.7.1 Sender mismatch' ) === true );
check( '...and the hint, which names the address that was refused - once in each language', str_contains( $senderReason, '(hint: ' ) === true && str_contains( $senderReason, '(Hinweis: ' ) === true
	&& substr_count( $senderReason, 'no-reply@example.org' ) === 2 );
check( '...the server\'s line first and the hint after it, the hint whole', strpos( $senderReason, 'Sender mismatch' ) < strpos( $senderReason, '(hint: ' )
	&& str_ends_with( $senderReason, ')' ) === true );
check( '...and it is what the log carries too', in_array( 'Mailer: '. $senderReason, ninoWarnings(), true ) === true );

// A long address does not eat the server's line in the list of errors: the reason is cut on its own, the hint comes after it
$longAddress = 'sender@'. str_repeat( 'a', 62 ). '.'. str_repeat( 'b', 62 ). '.example';
\Nino\Features::saveSettings( $appData, 'mailer', [ 'from' => $longAddress ] );
setMailerControl( $server, [ 'failMailFrom' => true ] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
\Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', '' );
$longListed = \Nino\Modules\Mailer::errors( $appData )[0]['reason'] ?? '';
check( 'with an address of 140 characters the entry of the list still starts with the server\'s line, and carries the hint whole', strlen( $longAddress ) >= 140
	&& str_starts_with( $longListed, 'MAIL FROM refused: 550 5.7.1 Sender mismatch (hint: ' ) === true && str_ends_with( $longListed, ')' ) === true && substr_count( $longListed, $longAddress ) === 2 );
\Nino\Features::saveSettings( $appData, 'mailer', [ 'from' => 'no-reply@example.org' ] );

// A 4xx to MAIL FROM is no refusal of the sender - it is to be tried again - and gets no hint
setMailerControl( $server, [ 'tempMailFrom' => true ] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
check( 'a 451 to MAIL FROM is a failure', \Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', '' ) === false && str_contains( (string) ( $appData['./mailer/last'] ?? '' ), '451' ) === true );
check( '...with no sender hint', str_contains( (string) ( $appData['./mailer/last'] ?? '' ), '(hint: ' ) === false && str_contains( (string) ( $appData['./mailer/last'] ?? '' ), '(Hinweis: ' ) === false );

setMailerControl( $server, [ 'failRcpt' => true ] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
\Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', '' );
check( 'a refusal of anything but the sender gets no sender hint', str_contains( (string) ( $appData['./mailer/last'] ?? '' ), '(hint: the server refused' ) === false
	&& str_contains( (string) ( $appData['./mailer/last'] ?? '' ), '(Hinweis: ' ) === false );
ninoWarnings();

setMailerControl( $server, [] );

echo "\n";


// --- Nothing listening -------------------------------------------------------

echo "Nothing listening on the configured port\n";

$deadPort = freeMailerPort();
\Nino\Features::saveSettings( $appData, 'mailer', [ 'port' => (string) $deadPort ] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );

$deadPortResult = \Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', '' );

check( 'a refused connection fails rather than hanging', $deadPortResult === false );
check( 'the refusal is recorded', ( static function(): bool {
	foreach( ninoWarnings() as $warning )
		if( str_starts_with( $warning, 'Mailer: could not connect' ) === true )
			return true;
	return false;
} )() );

/*	A pair that does not go together - TLS from the start on 587, the STARTTLS
	port - gets a sentence that says so. The reason is keyed on the pair, not on
	how the send failed: STARTTLS against 465 connects fine and then waits for
	a greeting that never comes, so there is nothing in that failure that says
	why. A mailbox listening on 587 here would make this not a dead port, so
	it is skipped where there is one	*/
$probe = @stream_socket_client( 'tcp://127.0.0.1:587', $probeErrno, $probeErrstr, 1 );
$probe465 = @stream_socket_client( 'tcp://127.0.0.1:465', $probeErrno, $probeErrstr, 1 );
if( $probe !== false || $probe465 !== false ) {
	foreach( [ $probe, $probe465 ] as $open )
		if( $open !== false )
			fclose( $open );
	echo "  --  - something listens on 127.0.0.1:587 or :465 here: the hint check was NOT run\n";
} else {
	\Nino\Features::saveSettings( $appData, 'mailer', [ 'port' => '587', 'encryption' => 'tls' ] );
	\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
	ninoWarnings();
	$hintResult = \Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', '' );
	$hintReason = (string) ( $appData['./mailer/last'] ?? '' );
	check( 'TLS from the start on port 587, nothing listening, fails and says why the pair is wrong', $hintResult === false
		&& str_starts_with( $hintReason, 'could not connect' ) === true && str_contains( $hintReason, 'hint: port 587 speaks STARTTLS' ) === true );

	\Nino\Features::saveSettings( $appData, 'mailer', [ 'port' => '465', 'encryption' => 'starttls' ] );
	\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
	\Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', '' );
	check( 'STARTTLS on port 465 gets the other sentence', str_contains( (string) ( $appData['./mailer/last'] ?? '' ), 'hint: port 465 speaks TLS from the start' ) === true );

	\Nino\Features::saveSettings( $appData, 'mailer', [ 'port' => '0', 'encryption' => 'starttls' ] );
	\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
	\Nino\Mail::send( $appData, 'to@example.org', 'x', 'y', '' );
	check( 'a pair that is fine - port 0, so 587 with STARTTLS - gets none', str_contains( (string) ( $appData['./mailer/last'] ?? '' ), 'hint:' ) === false );
	ninoWarnings();
}

\Nino\Features::saveSettings( $appData, 'mailer', [ 'port' => (string) $server['port'], 'encryption' => 'none' ] );

echo "\n";


// --- A write that fails while authenticating --------------------------------

echo "A failed write never carries the credentials into its reason\n";

/*	A stream whose writes stop after a few and whose reads are scripted: a
	socket cannot be made to fail a write at a chosen line, and one that is
	reset races the client. Smtp::_authenticate() and _command() are private,
	so they are reached by reflection - the reason they answer is the whole of
	what travels on to the log, the stored errors and the panel	*/
final class MailerBrokenStream {

	public static int $writes = 0;
	public static array $replies = [];
	public $context;
	private string $pending = '';

	public function stream_open( string $path, string $mode, int $options, ?string &$opened ): bool {
		return true;
	}

	public function stream_write( string $data ): int|false {
		return self::$writes-- > 0 ? strlen( $data ) : false;
	}

	public function stream_read( int $count ): string|false {
		if( $this->pending === '' )
			$this->pending = array_shift( self::$replies ). "\r\n";
		$chunk = substr( $this->pending, 0, $count );
		$this->pending = (string) substr( $this->pending, $count );
		return $chunk;
	}

	public function stream_eof(): bool {
		return self::$replies === [] && $this->pending === '';
	}
}

stream_wrapper_register( 'mailerbroken', MailerBrokenStream::class );

$brokenCall = static function( string $method, array $arguments, int $writes, array $replies ): string {
	MailerBrokenStream::$writes = $writes;
	MailerBrokenStream::$replies = $replies;
	$stream = fopen( 'mailerbroken://session', 'r+' );
	$result = ( new \ReflectionMethod( \Nino\Modules\Mailer\Smtp::class, $method ) )->invoke( null, $stream, ...$arguments );
	fclose( $stream );
	return is_string( $result ) === true ? $result : '';
};

$brokenUser		= 'bait-user@example.org';
$brokenPass		= 'S3cret!pw<script>[[x]]';
$brokenSecrets	= [ $brokenUser, $brokenPass, base64_encode( $brokenUser ), base64_encode( $brokenPass ), base64_encode( "\0". $brokenUser. "\0". $brokenPass ) ];
$leaksSecret		= static function( string $reason ) use ( $brokenSecrets ): bool {
	foreach( $brokenSecrets as $secret )
		if( str_contains( $reason, $secret ) === true )
			return true;
	return false;
};

$plainReason = $brokenCall( '_authenticate', [ [ 'auth' => [ 'PLAIN' ] ], $brokenUser, $brokenPass ], 0, [] );
$loginFirst = $brokenCall( '_authenticate', [ [ 'auth' => [ 'LOGIN' ] ], $brokenUser, $brokenPass ], 0, [] );
$loginUser = $brokenCall( '_authenticate', [ [ 'auth' => [ 'LOGIN' ] ], $brokenUser, $brokenPass ], 1, [ '334 VXNlcm5hbWU6' ] );
$loginPass = $brokenCall( '_authenticate', [ [ 'auth' => [ 'LOGIN' ] ], $brokenUser, $brokenPass ], 2, [ '334 VXNlcm5hbWU6', '334 UGFzc3dvcmQ6' ] );
check( 'a write that fails during AUTH PLAIN or either step of AUTH LOGIN leaks neither the user, the password nor their base64', $plainReason !== '' && $loginFirst !== '' && $loginUser !== '' && $loginPass !== ''
	&& $leaksSecret( $plainReason ) === false && $leaksSecret( $loginFirst ) === false && $leaksSecret( $loginUser ) === false && $leaksSecret( $loginPass ) === false );
check( '...and the four reasons differ from one another, so each says which step failed', count( array_unique( [ $plainReason, $loginFirst, $loginUser, $loginPass ] ) ) === 4 );

// A server that echoes what it was sent puts the credentials into its own reply
$plainLine = base64_encode( "\0". $brokenUser. "\0". $brokenPass );
$echoes = [
	'AUTH PLAIN string as a 535'		=> [ [ 'auth' => [ 'PLAIN' ] ], [ '535 bad '. $plainLine ] ],
	'AUTH PLAIN string, unparseable'	=> [ [ 'auth' => [ 'PLAIN' ] ], [ $plainLine ] ],
	'base64 user as a 535'				=> [ [ 'auth' => [ 'LOGIN' ] ], [ '334 VXNlcm5hbWU6', '535 no '. base64_encode( $brokenUser ) ] ],
	'base64 user, unparseable'			=> [ [ 'auth' => [ 'LOGIN' ] ], [ '334 VXNlcm5hbWU6', base64_encode( $brokenUser ) ] ],
	'base64 password as a 535'			=> [ [ 'auth' => [ 'LOGIN' ] ], [ '334 VXNlcm5hbWU6', '334 UGFzc3dvcmQ6', '535 no '. base64_encode( $brokenPass ) ] ],
	'base64 password, unparseable'		=> [ [ 'auth' => [ 'LOGIN' ] ], [ '334 VXNlcm5hbWU6', '334 UGFzc3dvcmQ6', base64_encode( $brokenPass ) ] ],
	'plain password as a 535'			=> [ [ 'auth' => [ 'PLAIN' ] ], [ '535 '. $brokenPass. ' for '. $brokenUser ] ],
];
foreach( $echoes as $label => [ $capabilities, $replies ] ) {
	$echoed = $brokenCall( '_authenticate', [ $capabilities, $brokenUser, $brokenPass ], 9, $replies );
	check( "a server echoing the $label leaves no secret in the reason", $echoed !== '' && $leaksSecret( $echoed ) === false );
}

$mailFromReason = $brokenCall( '_command', [ 'MAIL FROM:<no-reply@example.org>' ], 0, [] );
check( 'a write that fails outside authentication still names its command', str_contains( $mailFromReason, 'MAIL FROM:<no-reply@example.org>' ) === true );

// A plain form that contains another is replaced whole, and a short plain credential does not shred the reason
$overlap = $brokenCall( '_authenticate', [ [ 'auth' => [ 'PLAIN' ] ], 'john2024', '2024' ], 9, [ '535 echo john2024 and 2024' ] );
check( 'a user name that contains the password leaves no part of itself in the reason', $overlap !== '' && str_contains( $overlap, 'john' ) === false && str_contains( $overlap, '2024' ) === false );
$short = $brokenCall( '_authenticate', [ [ 'auth' => [ 'PLAIN' ] ], 'r', 'c' ], 9, [ '535 refused '. base64_encode( 'c' ) ] );
check( 'a one-letter user name and password leave the reason readable, and the base64 of the password is gone', str_contains( $short, 'refused' ) === true && str_contains( $short, base64_encode( 'c' ) ) === false );

// A reply is not ours: whatever it holds, the reason is one line of printable text within the bound the list keeps
$hostile = "535 a\rFAKE LOG LINE\x1B[31m\x00 ". str_repeat( 'x', 4000 );
$appDataFail = $appData;
( new \ReflectionMethod( \Nino\Modules\Mailer::class, '_fail' ) )->invokeArgs( null, [ &$appDataFail, $hostile ] );
$failEntry = \Nino\Modules\Mailer::errors( $appDataFail )[0]['reason'] ?? '';
$failLast = (string) ( $appDataFail['./mailer/last'] ?? '' );
check( 'a reply with CR, ESC, NUL and 4000 bytes leaves no control byte in the last reason nor in the stored entry', $failLast !== '' && $failEntry !== ''
	&& preg_match( '/[\x00-\x1F\x7F]/', $failLast. $failEntry ) !== 1 );
check( '...and both are cut to one bound, the log line with them', strlen( $failLast ) <= 300 && strlen( $failEntry ) <= 300
	&& str_starts_with( $failLast, '535 a FAKE LOG LINE' ) === true && ( static function(): bool {
		$logged = array_values( array_filter( ninoWarnings(), static fn( string $w ): bool => str_starts_with( $w, 'Mailer: ' ) ) );
		return count( $logged ) === 1 && strlen( $logged[0] ) <= 310 && preg_match( '/[\x00-\x1F\x7F]/', $logged[0] ) !== 1;
	} )() );

echo "\n";


// --- The panel ---------------------------------------------------------------

echo "Modules\\Mailer\\Admin - status, the test mail action and its permission\n";

$appData['/nino/install/completed'] = true;
ninoUser( $appData, 'plain@example.com', [], 'plain password' );
ninoUser( $appData, 'admin@example.com' );

// Merges the panel's own text() fills (the test mail's subject and body
// among them) into \Nino\Html - the same bootstrap _admin/index.php does
// for every real request
\Nino\Admin\Admin::init( $appData );

check( 'the panel is in the registry while the feature is active', isset( \Nino\Admin\Admin::panels( $appData )['mailer'] ) === true );

/*	The failures so far are in the ring file; the panel's own checks start
	from an empty one, so what it lists is what these checks did	*/
$ringFile = \Nino\Filesystem::path( $appData, '/data/mailer.php' );
check( 'every failure above was kept in the ring file the manifest declares, five at most',
	is_file( $ringFile ) === true && count( \Nino\Modules\Mailer::errors( $appData ) ) === 5 );
unlink( $ringFile );
unset( $appData['./nino/filesystem/cache']['/data/mailer.php'] );

[ $statusCode, $statusBody ] = ninoCall( $appData, $panel, [], 'mailer/status' );
check( 'mailer/status answers host, the port a send really uses, encryption, the address to test with and the last errors - and never the password or username', $statusCode === 200
	&& $statusBody === [ 'host' => '127.0.0.1', 'port' => $server['port'], 'encryption' => 'none', 'testTo' => 'admin@example.com', 'errors' => [] ]
	&& array_key_exists( 'password', $statusBody ) === false && array_key_exists( 'username', $statusBody ) === false );

/*	The port the status line names is the one a send connects to: port 0 is
	what the encryption says	*/
\Nino\Features::saveSettings( $appData, 'mailer', [ 'port' => '0', 'encryption' => 'tls' ] );
[ , $resolvedBody ] = ninoCall( $appData, $panel, [], 'mailer/status' );
check( 'with port 0 the status line shows the one the encryption names', ( $resolvedBody['port'] ?? null ) === 465 );
\Nino\Features::saveSettings( $appData, 'mailer', [ 'port' => (string) $server['port'], 'encryption' => 'none' ] );

// The address the test mail is offered to: the signed-in account's own while
// it is an address, the From address after that, none at all otherwise
$account = $appData['./nino/auth/current'];
$appData['./nino/auth/current']['mail'] = 'not-an-address';
[ , $fallbackBody ] = ninoCall( $appData, $panel, [], 'mailer/status' );
\Nino\Features::saveSettings( $appData, 'mailer', [ 'from' => '' ] );
[ , $noneBody ] = ninoCall( $appData, $panel, [], 'mailer/status' );
\Nino\Features::saveSettings( $appData, 'mailer', [ 'from' => 'no-reply@example.org' ] );
$appData['./nino/auth/current'] = $account;
check( 'the address to test with is the From address where the account\'s own is none', ( $fallbackBody['testTo'] ?? null ) === 'no-reply@example.org' );
check( '...and nothing where neither is an address', ( $noneBody['testTo'] ?? null ) === '' );

[ $invalidCode, $invalidBody ] = ninoCall( $appData, $panel, [ 'to' => 'not-an-email' ], 'mailer/test' );
check( 'an address that is none is a 400 with the code mailer_address, naming the field it was refused for', $invalidCode === 400 && $invalidBody['code'] === 'mailer_address' && $invalidBody['field'] === 'to' );
foreach( [ 'en_US', 'de_DE' ] as $locale )
	check( "...and the code has its sentence in $locale", trim( \Nino\Admin\Admin::textFills( $appData, '/features/Mailer/text', $locale )['[[/_admin/error/'. $invalidBody['code']. ']]'] ?? '' ) !== '' );

foreach( [ 'en_US', 'de_DE' ] as $locale )
	check( "the intro of the panel names the cap of mails without a number that the kernel's config could contradict, in $locale", preg_match( '/\d/', \Nino\Admin\Admin::textFills( $appData, '/features/Mailer/text', $locale )['[[/_admin/mailer/hint/intro]]'] ?? '0' ) === 0 );

// The payload is untrusted json: an address that is a list is as much none as a word is, and no warning is raised for it
ninoWarnings();
[ $listedCode, $listedBody ] = ninoCall( $appData, $panel, [ 'to' => [ 'a@example.org' ] ], 'mailer/test' );
check( 'an address posted as a list is refused with the same code, not with a 500', $listedCode === 400 && $listedBody['code'] === 'mailer_address' && ninoWarnings() === [] );
check( '...and the log line for it names nobody instead of failing', \Nino\Modules\Mailer\Admin::log( 'mailer/test', [ 'to' => [ 'a@example.org' ] ] ) === 'Send test mail to ""' && ninoWarnings() === [] );

\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
resetMailerLog( $server );
[ $sendCode, $sendBody ] = ninoCall( $appData, $panel, [ 'to' => 'panel-target@example.org' ], 'mailer/test' );
check( 'a valid address sends through the fake server and answers 200', $sendCode === 200 && $sendBody === [ 'sent' => true ] );
check( 'the fake server actually received that test mail', is_array( waitForMailerLog( $server ) ) === true );

\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
resetMailerLog( $server );
[ $spacedCode ] = ninoCall( $appData, $panel, [ 'to' => ' panel-target@example.org ' ], 'mailer/test' );
check( 'a space around the address is not part of it', $spacedCode === 200 && in_array( 'RCPT TO:<panel-target@example.org>', waitForMailerLog( $server )['commands'] ?? [], true ) === true );
check( 'the log line names the recipient', \Nino\Modules\Mailer\Admin::log( 'mailer/test', [ 'to' => 'panel-target@example.org' ] ) === 'Send test mail to "panel-target@example.org"' );

setMailerControl( $server, [ 'failRcpt' => true ] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
[ $refusedCode, $refusedBody ] = ninoCall( $appData, $panel, [ 'to' => 'refused@example.org' ], 'mailer/test' );
check( 'a transport refusal is a 500 naming the reason the transport recorded, and has no code - it is the mail server\'s own line', $refusedCode === 500
	&& str_contains( (string) ( $refusedBody['error'] ?? '' ), 'mailbox unavailable' ) === true && isset( $refusedBody['code'] ) === false );

[ , $afterRefusal ] = ninoCall( $appData, $panel, [], 'mailer/status' );
check( 'the refusal is the newest of the errors the panel lists, with a date and without a password', count( $afterRefusal['errors'] ) === 1
	&& str_contains( $afterRefusal['errors'][0]['reason'], 'mailbox unavailable' ) === true
	&& $afterRefusal['errors'][0]['date'] === \Nino\Format::datetime( $appData, \Nino\Modules\Mailer::errors( $appData )[0]['date'] )
	&& str_contains( json_encode( $afterRefusal ). (string) file_get_contents( $ringFile ), 's3cret' ) === false );

// The sender the server refuses: the button shows the reason with its hint, the
// list keeps it whole
setMailerControl( $server, [ 'failMailFrom' => true ] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
[ $mismatchCode, $mismatchBody ] = ninoCall( $appData, $panel, [ 'to' => 'mismatch@example.org' ], 'mailer/test' );
$mismatchError = (string) ( $mismatchBody['error'] ?? '' );
check( 'a refused sender is a 500 whose reason holds the server\'s line and the hint naming the refused address, in both languages', $mismatchCode === 500
	&& str_contains( $mismatchError, 'Sender mismatch' ) === true && str_contains( $mismatchError, '(hint: ' ) === true && str_contains( $mismatchError, '(Hinweis: ' ) === true
	&& substr_count( $mismatchError, 'no-reply@example.org' ) === 2 && isset( $mismatchBody['code'] ) === false );
[ , $mismatchStatus ] = ninoCall( $appData, $panel, [], 'mailer/status' );
check( '...and the list keeps the reason whole: the hint is not cut', ( $mismatchStatus['errors'][0]['reason'] ?? null ) === $mismatchError && count( $mismatchStatus['errors'] ) === 2 );
setMailerControl( $server, [ 'failRcpt' => true ] );

// Newest first, and a ring: the sixth failure pushes the first one out
for( $i = 2; $i <= 6; $i++ ) {
	\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
	ninoCall( $appData, $panel, [ 'to' => 'refused'. $i. '@example.org' ], 'mailer/test' );
}
$ring = \Nino\Modules\Mailer::errors( $appData );
check( 'the list is capped at five, the oldest one gone', count( $ring ) === 5 );
check( '...newest first', array_column( $ring, 'date' ) === ( static function( array $dates ): array { rsort( $dates ); return $dates; } )( array_column( $ring, 'date' ) ) );
check( 'a delivered test mail adds nothing to it', ( static function() use ( &$appData, $server, $panel ): bool {
	setMailerControl( $server, [] );
	\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
	$before = \Nino\Modules\Mailer::errors( $appData );
	$code = ninoCall( $appData, $panel, [ 'to' => 'fine@example.org' ], 'mailer/test' )[0];
	return $code === 200 && \Nino\Modules\Mailer::errors( $appData ) === $before;
} )() );

// A file that is not what the class wrote is an empty list, not a broken panel
\Nino\Filesystem::putFileContent( $appData, '/data/mailer.php', [ 'junk', [ 'date' => 1, 'reason' => [] ], [ 'date' => '2026-01-01 00:00:00', 'reason' => 'kept' ] ] );
check( 'a ring file with entries of another shape lists the ones that are entries', \Nino\Modules\Mailer::errors( $appData ) === [ [ 'date' => '2026-01-01 00:00:00', 'reason' => 'kept' ] ] );

// ...and a file that holds no array at all is an empty list as well - the
// panel answers, and the next failure is recorded instead of lost
\Nino\Filesystem::putFileContent( $appData, '/data/mailer.php', 'not a list' );
ninoWarnings();
check( 'a ring file that holds no array lists nothing and raises nothing', \Nino\Modules\Mailer::errors( $appData ) === [] && ninoWarnings() === [] );
[ $brokenCode, $brokenBody ] = ninoCall( $appData, $panel, [], 'mailer/status' );
check( '...mailer/status still answers, with no errors', $brokenCode === 200 && ( $brokenBody['errors'] ?? null ) === [] );
setMailerControl( $server, [ 'failRcpt' => true ] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
ninoCall( $appData, $panel, [ 'to' => 'refused-after-junk@example.org' ], 'mailer/test' );
$recorded = \Nino\Modules\Mailer::errors( $appData );
check( '...and the next failure is recorded over it', count( $recorded ) === 1 && str_contains( $recorded[0]['reason'], 'mailbox unavailable' ) === true );
\Nino\Filesystem::putFileContent( $appData, '/data/mailer.php', [] );
setMailerControl( $server, [] );

// Exhaust the per-ip budget and confirm the panel says so rather than
// reporting a generic failure - \Nino\Mail::send()'s own cap, not the
// transport, refuses this one. The budget is spent the way the kernel spends
// it: the default of five tries of this client counted
setMailerControl( $server, [] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
for( $try = 0; $try < 5; $try++ )
	\Nino\Feature::count( $appData, 'ratelimit', '127.0.0.1', 5, 3600 );
[ $limitedCode, $limitedBody ] = ninoCall( $appData, $panel, [ 'to' => 'capped@example.org' ], 'mailer/test' );
check( 'a capped client ip is refused with the code mailer_ratelimit, not reported as a transport failure', $limitedCode === 400 && $limitedBody['code'] === 'mailer_ratelimit' );
$limitedSentence = static fn( string $locale ): string => trim( \Nino\Admin\Admin::textFills( $appData, '/features/Mailer/text', $locale )['[[/_admin/error/'. $limitedBody['code']. ']]'] ?? '' );
foreach( [ 'en_US' => 'de_DE', 'de_DE' => 'en_US' ] as $locale => $other )
	check( "...and the code has its sentence in $locale, which is not empty and is not the one of the other language", $limitedSentence( $locale ) !== '' && $limitedSentence( $locale ) !== $limitedSentence( $other ) );

/*	The counter is the kernel's: its entry is keyed by the sha256 of the client's
	address, never by the address, and the try that was refused was counted
	too - six tries for the default cap of five	*/
$rateState = ninoCounter( $appData, 'ratelimit' );
check( 'the refused try was counted as well, under the hash of the address and under no other key', ( $rateState[hash( 'sha256', '127.0.0.1' )]['tries'] ?? null ) === 6 && isset( $rateState['127.0.0.1'] ) === false );

// ...and what the cap said belongs to that call: the next one, refused by the
// transport this time, is not reported as capped though nothing here put the flag down
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
setMailerControl( $server, [ 'failRcpt' => true ] );
[ $afterCapCode, $afterCapBody ] = ninoCall( $appData, $panel, [ 'to' => 'refused-after-cap@example.org' ], 'mailer/test' );
check( 'a send after a capped one that the transport fails is the transport\'s failure, not a second cap', $afterCapCode === 500 && isset( $afterCapBody['code'] ) === false );
setMailerControl( $server, [] );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );

\Nino\Auth::logoutUser( $appData );
[ $statusCode ] = ninoCall( $appData, $panel, [], 'mailer/status' );
check( 'mailer/status requires a signed-in account', $statusCode === 401 );
[ $testCode ] = ninoCall( $appData, $panel, [ 'to' => 'to@example.org' ], 'mailer/test' );
check( 'mailer/test requires a signed-in account', $testCode === 401 );

\Nino\Auth::loginUser( $appData, 'plain@example.com', 'plain password' );
[ $statusCode ] = ninoCall( $appData, $panel, [], 'mailer/status' );
check( 'an account without the permission is rejected from mailer/status', $statusCode === 403 );
[ $testCode ] = ninoCall( $appData, $panel, [ 'to' => 'to@example.org' ], 'mailer/test' );
check( 'an account without the permission is rejected from mailer/test', $testCode === 403 );

\Nino\Auth::loginUser( $appData, 'admin@example.com', 'correct horse battery staple' );

echo "\n";


// --- The lines of the header, the limits of the session and the certificate -------

echo "What the session and the header are held to\n";

\Nino\Features::saveSettings( $appData, 'mailer', [ 'host' => '127.0.0.1', 'port' => (string) $server['port'], 'encryption' => 'none', 'username' => '', 'from' => 'no-reply@example.org', 'fromName' => 'Evil' ] );

// The kernel refuses a line end in a setting of one line; where it is stored all the same, the feature cleans it itself
\Nino\Features::saveSettings( $appData, 'mailer', [ 'fromName' => "Evil\r\nBcc: victim@example.org\r\nX-Injected: 1\r\n\r\nbody" ] );
resetMailerLog( $server );
$injected = [ 'to' => 'to@example.org', 'subject' => "Subject\r\nBcc: victim2@example.org", 'body' => 'y', 'replyTo' => '', 'sender' => "k@example.org\r\nX-Sender: 1", 'headers' => "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8", 'sent' => null ];
\Nino\Modules\Mailer::callbackSend( $appData, $injected );
$injectedData = (string) ( waitForMailerLog( $server )['data'] ?? '' );
$injectedHead = explode( "\r\n\r\n", $injectedData, 2 )[0];
check( 'a line end or another control character in the sender name, the subject or the sender never starts a line of the header or the body',
	$injected['sent'] === true && preg_match( '/^(Bcc|X-Injected|X-Sender):/mi', $injectedHead ) === 0 && substr_count( $injectedData, "\r\n\r\n" ) === 1
	&& preg_match( '/^From: .*Evil/m', $injectedHead ) === 1 );

// Not an address at all: nothing is sent
$notAddress = [ 'to' => 'to@example.org', 'subject' => 'x', 'body' => 'y', 'replyTo' => '', 'sender' => "bad\r\nRCPT TO:<victim@example.org>", 'headers' => 'MIME-Version: 1.0', 'sent' => null ];
\Nino\Features::saveSettings( $appData, 'mailer', [ 'from' => '', 'fromName' => '' ] );
resetMailerLog( $server );
ninoWarnings();
\Nino\Modules\Mailer::callbackSend( $appData, $notAddress );
ninoWarnings();
check( 'a sender that is no address is refused rather than put into a command', $notAddress['sent'] === false && waitForMailerLog( $server, 0.3 ) === null );
\Nino\Features::saveSettings( $appData, 'mailer', [ 'from' => 'no-reply@example.org' ] );

// A server that says yes to STARTTLS and then speaks plain text: no AUTH, no sender, no recipient, no message, the session ends
$tlsConfig = [ 'host' => '127.0.0.1', 'port' => $server['port'], 'encryption' => 'starttls', 'username' => 'u-tls', 'password' => 'p-tls-secret', 'timeout' => 5, 'verify' => true ];
setMailerControl( $server, [ 'junkTls' => true ] );
resetMailerLog( $server );
$downgrade = \Nino\Modules\Mailer\Smtp::send( $tlsConfig, 'a@example.org', [ 'b@example.org' ], "Subject: x\r\n\r\ny\r\n.\r\n" );
$downgradeLog = waitForMailerLog( $server ) ?? [];
$afterTls = array_slice( $downgradeLog['commands'] ?? [], (int) array_search( 'STARTTLS', $downgradeLog['commands'] ?? [], true ) + 1 );
check( 'a server that accepts STARTTLS and then speaks plain text ends the session: no AUTH, no MAIL FROM, no RCPT TO, no DATA, and the reason says why',
	$downgrade['sent'] === false && str_contains( (string) $downgrade['reason'], 'refusing to send unencrypted' ) === true && in_array( 'STARTTLS', $downgradeLog['commands'] ?? [], true ) === true
	&& count( array_filter( $afterTls, static fn( string $line ): bool => preg_match( '/^(AUTH|MAIL FROM|RCPT TO|DATA)/i', $line ) === 1 ) ) === 0
	&& str_contains( json_encode( $downgradeLog ) ?: '', 'p-tls-secret' ) === false );
setMailerControl( $server, [] );

// The certificate is checked where the setting says so, and only there
check( 'the certificate and its name are checked exactly where the setting asks, and a self-signed one is let by only without it',
	\Nino\Modules\Mailer\Smtp::sslOptions( true ) === [ 'verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false ]
	&& \Nino\Modules\Mailer\Smtp::sslOptions( false ) === [ 'verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true ]
	&& str_contains( (string) file_get_contents( $dir. '/Smtp/Smtp.php' ), "'ssl' => self::sslOptions( (bool) \$config['verify'] )" ) === true );

// One limit for the whole session: a server that sends a byte now and then runs out of it as one that sends nothing does, measured on a clock the test moves, not on the wall
$ticks = 0;
\Nino\Modules\Mailer\Smtp::$clock = static function() use ( &$ticks ): float { return (float) ( $ticks++ ); };
setMailerControl( $server, [ 'drip' => true ] );
$dripped = \Nino\Modules\Mailer\Smtp::send( [ 'host' => '127.0.0.1', 'port' => $server['port'], 'encryption' => 'none', 'username' => '', 'password' => '', 'timeout' => 5, 'verify' => true ], 'a@example.org', [ 'b@example.org' ], "x\r\n.\r\n" );
\Nino\Modules\Mailer\Smtp::$clock = null;
setMailerControl( $server, [] );
check( 'a server that answers a byte at a time ends the session at the limit of the session: the reason is the timeout, and the clock was asked more than once',
	$dripped['sent'] === false && str_contains( (string) $dripped['reason'], 'timed out' ) === true && $ticks > 5 );

echo "\n";


// --- A transport that only logs: no network -----------------------------------

echo "A mail that no server is asked for\n";

/*	Without a host the Mailer leaves the mail to the next transport, and the test mail of the panel goes where every other mail does: here to a callback
	that writes it down, which is a transport that needs no network	*/
\Nino\Features::saveSettings( $appData, 'mailer', [ 'host' => '', 'password' => null ] );
$logged = new \ArrayObject();
\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ) use ( $logged ): void {
	$logged[] = [ 'to' => $mail['to'], 'subject' => $mail['subject'] ];
	$mail['sent'] = true;
}, 9 );
\Nino\Feature::forget( $appData, 'ratelimit', '127.0.0.1' );
ninoUser( $appData, 'admin@example.com' );
[ $logCode, $logBody ] = ninoCall( $appData, $panel, [ 'to' => 'probe@example.org' ], 'mailer/test' );
check( 'a test mail to a test recipient lands in the transport that logs, and no server was asked', $logCode === 200 && $logBody === [ 'sent' => true ] && count( $logged ) === 1
	&& $logged[0]['to'] === 'probe@example.org' && trim( $logged[0]['subject'] ) !== '' && ( $appData['./mailer/last'] ?? '' ) === '' );

echo "\n";


// --- Deactivation --------------------------------------------------------------

echo "Deactivation\n";

check( 'deactivation succeeds', \Nino\Features::deactivate( $appData, 'mailer' ) === true );
check( 'the class leaves /nino/modules', in_array( '\\Nino\\Modules\\Mailer', \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'], true ) === false );
check( 'the panel is gone with it', isset( \Nino\Admin\Admin::panels( $appData )['mailer'] ) === false );
check( 'the settings survive the deactivation', \Nino\Features::setting( $appData, 'mailer', 'from' ) === 'no-reply@example.org' );

/*	The transport reads its settings once. Features::setting() answers one
	name by building every value the manifest declares - it reads the feature
	and validates each stored value against its schema - so the nine names
	this transport needs used to cost nine of those per mail. Nothing next to
	an smtp round trip (0.0104 ms against 0.0012), but nine reads of one thing
	is nine places for the ninth to be forgotten	*/
$transportSource = (string) file_get_contents( __DIR__. '/../Mailer.php' );
$transportBody	 = preg_match( '/function callbackSend\(.*?\n\t\t\}\n/s', $transportSource, $transport ) === 1 ? $transport[0] : '';
check( 'the transport takes its settings in one read', $transportBody !== '' && substr_count( $transportBody, '\Nino\Features::settings(' ) === 1
	&& substr_count( $transportSource, '\Nino\Features::setting(' ) === 0 );

// --- The script of the panel ----------------------------------------------------

echo "The script of the panel\n";

$script = (string) file_get_contents( $dir. '/assets/admin.js' );
$words = [ 'de_DE' => include $dir. '/text/de_DE.php', 'en_US' => include $dir. '/text/en_US.php' ];

check( 'the script takes its button, field and bar from the workbench and builds none of them itself, in the shape of the guide',
	preg_match( '/createElement\(\s*.button|window\.confirm|\balert\(|nino-admin-btn-|type\s*[:=]\s*.file|<dialog/', $script ) === 0
	&& str_contains( $script, 'noValidate = true' ) === true && str_contains( $script, 'Nino.adminUi.actionBar( {' ) === true && substr_count( $script, "kind : 'primary'" ) === 1
	&& str_contains( $script, "'fieldset'" ) === true && str_contains( $script, 'nino-admin-fieldgrid' ) === true );
check( 'the answer of a test mail is a toast, a refusal stands at the field and a failure in the line of the bar - never a line in the content',
	str_contains( $script, 'Nino.adminUi.say(' ) === true && str_contains( $script, 'Nino.adminUi.fieldError(' ) === true && str_contains( $script, 'bar.line.fail(' ) === true );
check( 'the state of the transport stands at the field as its note, and no secret is read by the script: no password, no user name',
	str_contains( $script, 'note' ) === true && preg_match( '/\b(password|username|secret)\b/i', (string) preg_replace( [ '~/\*.*?\*/~s', '~//[^\n]*~' ], '', $script ) ) === 0 );
check( 'what the server sent is set as text', preg_match( '/innerHTML\s*=\s*[^\x27"\s]/', $script ) === 0 && str_contains( $script, 'insertAdjacentHTML' ) === false );
check( 'both languages of the panel have the same keys, and every word the script reads is one of them or the workbench\'s own', array_keys( $words['de_DE'] ) === array_keys( $words['en_US'] )
	&& ( static function() use ( $script, $words ): bool {
		preg_match_all( "~'(/_admin/(?!common/)[a-z/_-]+)'~", $script, $read );
		$own = array_map( static fn( string $key ): string => trim( $key, '[]' ), array_keys( $words['en_US'] ) );
		return array_diff( array_unique( $read[1] ), $own ) === [];
	} )() );
check( 'the status line takes its numbers and its host by position: three blanks', substr_count( $words['en_US']['[[/_admin/mailer/label/status]]'], '%s' ) === 3 && substr_count( $words['de_DE']['[[/_admin/mailer/label/status]]'], '%s' ) === 3 );

echo "\n";

// Nothing of the old components API or the old stylesheet vocabulary is left in the folder
$oldWorld = [];
foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) ) as $file )
	if( str_contains( (string) $file, '/tests/' ) === false && preg_match( '/Feature::shortcode|Modules\\\\Components|(?<![-\w])nino-(?!admin-)[a-z]|--(?:space|color|radius|fontsize)-|Nino\.ui\./', (string) file_get_contents( (string) $file ) ) === 1 )
		$oldWorld[] = (string) $file;
check( 'no file of the feature names the vocabulary of Nino 1', $oldWorld === [] );

ninoDone( $appData );

<?php
declare(strict_types=1);

/**
 *	Nino features
 *	sysadmin-status-smoke.php		Contract test for the status of the Sysadmin feature (Modules\Sysadmin\Status), over real
 *															requests through \Nino\request() of a project that boots for each one: the setting and the route;
 *															what a request that is not signed, signed with another key, for another host or out of time gets
 *															(the page of a path that is not there, byte for byte); the answer - its signature, its fields and
 *															their types and limits, no sentence; the report that is kept for ten minutes and the lock that is
 *															not waited for, held by a process of its own; that a request writes none of what the mails remember;
 *															maintenance, a feature that is off, no recipient; the hook the features bring findings with.
 *															Travels with the feature and runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/Sysadmin/tests/sysadmin-status-smoke.php
 *	       NINO_ROOT=../nino php features/Sysadmin/tests/sysadmin-status-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$feature = dirname( __DIR__ );

$asks = (string) ( (array) include $feature. '/feature.php' )['nino'];

if( \Nino\Features::satisfies( $asks ) === false ) {
	echo "  --  - this Nino (". \Nino\VERSION. ") is older than the one the feature asks for ($asks): the checks were NOT run\n";
	exit( 0 );
}

$appData = ninoSandbox( 'sysadmin-status' );
$sandbox = ninoSandboxDir( $appData );
$appData['/nino/install/completed']	= true;
$appData['/nino/dir']								= '';
$appData['/nino/auth/user']					= [];
$appData['/nino/modules']						= [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Maintenance' ];
$_SERVER['REMOTE_ADDR']							= '127.0.0.1';
\Nino\AppData::writeContentData( $appData, [ '/nino/modules', '/nino/locales/available', '/nino/locales/native' ] );

mkdir( $sandbox. '/private/templates', 0777, true );
file_put_contents( $sandbox. '/private/templates/page-404.tpl', '<h1>This page of the project is not there</h1>' );

$hex		= hash( 'sha256', 'the key of the status test' );
$key		= (string) hex2bin( $hex );
$base		= (int) strtotime( date( 'Y-m-d' ). ' 06:00:00' );
$day		= 86400;
$host		= 'example.com';
$clock	= $base;

/** Put keys into config.php, as a project that was set up has them */
$configure = static function( array $change, array $drop = [] ) use ( &$appData ): void {
	$config = (array) \Nino\Filesystem::getFileContent( $appData, '/config.php', [] );
	foreach( $drop as $name )
		unset( $config[$name] );
	\Nino\Filesystem::putFileContent( $appData, '/config.php', array_merge( $config, $change ) );
};

/** The project as the next request boots it, with the clock of the test */
$boot = static function() use ( &$appData, &$clock ): array {

	$booted = [ './nino/uid' => ninoSandboxDir( $appData ) ];
	\Nino\AppData::prepare( $booted );

	foreach( [ 'path' => ninoSandboxDir( $appData ), 'configpath' => ninoSandboxDir( $appData ). '/private', 'contentpath' => ninoSandboxDir( $appData ). '/private', 'publicpath' => ninoSandboxDir( $appData ). '/public' ] as $part => $path )
		$booted['./nino/filesystem/'. $part] = $path;

	\Nino\Filesystem::init( $booted );
	\Nino\AppData::init( $booted );
	$booted['/nino/dir'] = '';
	\Nino\Locales::init( $booted );
	\Nino\Csrf::init( $booted );
	\Nino\Html::init( $booted );
	\Nino\Auth::init( $booted );
	$booted['./sysadmin/now']		= $clock;
	$booted['./sysadmin/disk']	= [ 50 * 1073741824, 100 * 1073741824 ];

	return $booted;
};

/** The app data of the last request, to see what it read */
$last = [];

/** One request of the project, through the whole of \Nino\request(); $prepare may add to the booted app data before it is made */
$visit = static function( string $uri, array $server = [], ?callable $prepare = null ) use ( $boot, $host, &$last ): array {

	$booted = $boot();

	\Nino\Features::registerComponents( $booted );
	\Nino\Modules::callModules( $booted, 'init' );

	if( $prepare !== null )
		$prepare( $booted );

	$request = \Nino\request( $booted, array_merge( [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => $host, 'HTTPS' => 'on' ], $server ) );
	$last = $booted;

	return $request['/nino/http/response'];
};

/** The signature of a request for a host and a time, with a key */
$sign = static function( string $forHost, int|string $t, ?string $withKey = null ) use ( $key ): string {
	return hash_hmac( 'sha256', "nino-status\n". $forHost. "\n". $t, $withKey ?? $key );
};

/** The address of a request for the status */
$address = static fn( int|string $t, string $s ): string => '/.sysadmin/status?t='. $t. '&s='. $s;

/** A request for the status, signed as the CRM signs it, at a time that may differ from the clock of the website */
$ask = static function( int $offset = 0, array $server = [], ?string $forHost = null, ?string $withKey = null, ?callable $prepare = null ) use ( $visit, $sign, $address, &$clock, $host ): array {
	$t = $clock + $offset;
	return $visit( $address( $t, $sign( $forHost ?? $host, $t, $withKey ) ), $server, $prepare );
};

/** The answer of a valid request, taken apart: [ the response, line 1, the rest, the rest as an array ] */
$taken = static function( array $response ): array {
	[ $line, $rest ] = array_pad( explode( "\n", (string) $response['body'], 2 ), 2, '' );
	$decoded = json_decode( $rest, true );
	return [ $response, $line, $rest, is_array( $decoded ) === true ? $decoded : [] ];
};

$state = static function() use ( &$appData ): string {
	clearstatcache();
	$file = \Nino\Filesystem::path( $appData, \Nino\Modules\Sysadmin::STATE );
	return is_file( $file ) === true ? md5_file( $file ). ':'. filemtime( $file ). ':'. filesize( $file ) : 'none';
};

$cacheFile = static function() use ( &$appData ): array {
	clearstatcache();
	$file = \Nino\Filesystem::path( $appData, \Nino\Modules\Sysadmin\Status::CACHE );
	$content = is_file( $file ) === true ? include $file : [];
	return is_array( $content ) === true ? $content : [];
};


// --- The setting and the route -------------------------------------------------------------

echo "Sysadmin status - the setting and the route\n";

$manifest = \Nino\Features::manifest( $feature );
$setting = is_array( $manifest ) === true ? ( $manifest['settings']['statusKey'] ?? [] ) : [];
check( 'the key of the status is a secret with no default and a label and a hint in both languages, none of them empty', ( $setting['type'] ?? '' ) === 'secret' && array_key_exists( 'default', $setting ) === false
	&& count( array_filter( [ $setting['label']['en_US'] ?? '', $setting['label']['de_DE'] ?? '', $setting['hint']['en_US'] ?? '', $setting['hint']['de_DE'] ?? '' ], static fn( string $text ): bool => trim( $text ) !== '' ) ) === 4 );
check( '...it takes no more than the 64 characters of a key, and the German texts say Webseite where they name the website', ( $setting['maxlength'] ?? 0 ) === 64 && str_contains( $setting['hint']['de_DE'] ?? '', 'Webseite' ) === true
	&& str_contains( $setting['hint']['de_DE'] ?? '', 'Website' ) === false && str_contains( $setting['hint']['en_US'] ?? '', 'website' ) === true );
check( 'the manual names the route in both languages', is_array( $manifest ) === true && isset( $manifest['manual']['routes']['/.sysadmin/status'] ) === true );

check( 'activation succeeds', \Nino\Features::activate( $appData, 'sysadmin' ) === true );
$configure( [ '/nino/http/routes' => [ 'GET://404' => [ 'uri' => '/404', 'body' => '[template /templates/page-404]', 'statusCode' => 404, 'header' => [ 'X-Page' => 'not-there' ] ] ] ] );
$appData['/nino/modules'] = (array) \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'];

// init() puts the route in, with no recipient and no key, and reads no manifest of the catalogue: the key is read by the callback
$fresh = $boot();
\Nino\Modules\Sysadmin::init( $fresh );
check( 'init registers the route of the feature, with no manifest read and no file written', ( $fresh['/nino/http/routes']['GET://.sysadmin/status'] ?? [] ) === [ 'uri' => '/.sysadmin/status', 'feature' => 'sysadmin' ]
	&& isset( $fresh['./nino/features/all'] ) === false && $state() === 'none' && is_file( \Nino\Filesystem::path( $appData, \Nino\Modules\Sysadmin\Status::CACHE ) ) === false );

echo "\n";


// --- A request that is not for the status of this key --------------------------------------

echo "Sysadmin status - what everybody else gets\n";

// The page of a path that is not there: what the project answers for an address no route has
$missing = $visit( '/.sysadmin/nothing' );
check( 'the project has a page for a path that is not there: the status 404, the page of the project and the header its route adds to the others', $missing['statusCode'] === 404 && str_contains( (string) $missing['body'], 'This page of the project is not there' ) === true
	&& ( $missing['header']['X-Page'] ?? '' ) === 'not-there' && ( $missing['header']['Cache-Control'] ?? '' ) === 'no-store' );

// Without a key: the website has none set
$noKey = $ask();
check( 'without a key the signed request is the page of a path that is not there: the same response, the status, the header and every byte of the body', $noKey === $missing );

$set = \Nino\Features::saveSettings( $appData, 'sysadmin', [ 'statusKey' => $hex ] );
check( 'the key is a setting the kernel takes', $set === [] );

$bad = [];
$expect404 = static function( string $what, array $response ) use ( &$bad, $missing ): void {
	if( $response !== $missing )
		$bad[] = $what;
};

$expect404( 'no query', $visit( '/.sysadmin/status' ) );
$expect404( 'a signature of another key', $ask( 0, [], null, hash( 'sha256', 'another key' ) ) );
$expect404( 'a key that is the text of the key and no bytes', $ask( 0, [], null, $hex ) );
$expect404( 'a time 301 seconds back', $ask( -301 ) );
$expect404( 'a time 301 seconds ahead', $ask( 301 ) );
$expect404( 'another host', $ask( 0, [], 'other.example.org' ) );
$expect404( 'a request for another host', $ask( 0, [ 'HTTP_HOST' => 'other.example.org' ] ) );
$expect404( 'a signature in capital letters', $visit( $address( $clock, strtoupper( $sign( $host, $clock ) ) ) ) );
$expect404( 'a signature that is a character short', $visit( $address( $clock, substr( $sign( $host, $clock ), 1 ) ) ) );
$expect404( 'a signature with a character that is no digit of hex', $visit( $address( $clock, substr( $sign( $host, $clock ), 1 ). 'g' ) ) );
$expect404( 'a time with a letter', $visit( $address( $clock. 'a', $sign( $host, $clock. 'a' ) ) ) );
$expect404( 'a time of eleven digits', $visit( $address( '0'. $clock, $sign( $host, '0'. $clock ) ) ) );
$expect404( 'a time with a sign', $visit( $address( '+'. $clock, $sign( $host, '+'. $clock ) ) ) );
$expect404( 'a time that is empty', $visit( $address( '', $sign( $host, '' ) ) ) );
$expect404( 'a time that is a list', $visit( '/.sysadmin/status?t[]='. $clock. '&s='. $sign( $host, $clock ) ) );
$expect404( 'a signature that is a list', $visit( '/.sysadmin/status?t='. $clock. '&s[]='. $sign( $host, $clock ) ) );
$expect404( 'a signature of the time of a request a while ago', $visit( $address( $clock, $sign( $host, $clock - 1 ) ) ) );
$expect404( 'a signature of the answer', $visit( $address( $clock, hash_hmac( 'sha256', "nino-status-answer\n". $clock. "\n", $key ) ) ) );
$goodSignature = $sign( $host, $clock );
$expect404( 'a signature that is right but for its last character', $visit( $address( $clock, substr( $goodSignature, 0, 63 ). ( $goodSignature[63] === '0' ? '1' : '0' ) ) ) );
$expect404( 'a time with a line feed behind its digits', $visit( '/.sysadmin/status?t='. $clock. '%0A&s='. $sign( $host, $clock. "\n" ) ) );
$expect404( 'a request without a host', $ask( 0, [ 'HTTP_HOST' => '' ] ) );
$expect404( 'a host that is no name', $ask( 0, [ 'HTTP_HOST' => 'localhost' ], 'localhost' ) );
check( 'with a key, a request that is not signed for this website and this time is the same page of a path that is not there, in every one of its kinds'. ( $bad === [] ? '' : ' - '. implode( ' | ', $bad ) ), $bad === [] );

// The callback itself, asked for a request that is not signed: it reads no manifest of the catalogue (the routing of a request has read them already)
$direct = $boot();
\Nino\Modules::callModules( $direct, 'init' );
$unsignedRequest = [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/.sysadmin/status?t='. $clock. '&s='. str_repeat( '0', 64 ), 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => $host, 'HTTPS' => 'on' ];
\Nino\Http::request( $direct, $unsignedRequest );
unset( $direct['./nino/features/all'] );
\Nino\Modules\Sysadmin\Status::callbackStatus( $direct, $unsignedRequest );
check( 'a request that is not signed reads no manifest of the catalogue and no file of the feature before it is answered as a path that is not there', $unsignedRequest['/nino/http/response']['statusCode'] === 404 && isset( $direct['./nino/features/all'] ) === false );

$cacheKey = \Nino\Modules\Sysadmin\Status::CACHE;
check( 'none of them has read the file of the report or the file of the mails, made the report or made a lock for it', isset( $last['./nino/filesystem/cache'][$cacheKey] ) === false && isset( $last['./nino/filesystem/cache'][ \Nino\Modules\Sysadmin::STATE ] ) === false
	&& $state() === 'none' && is_file( \Nino\Filesystem::path( $appData, $cacheKey ) ) === false && is_file( \Nino\Filesystem::path( $appData, '/data' ). '/.locks/'. sha1( \Nino\Filesystem::lockKey( $appData, \Nino\Modules\Sysadmin\Status::LOCK ) ). '.lock' ) === false );

check( 'a key that is not 64 digits of hex is no key: with a short one, one in capital letters, one of 31 bytes and one that is no hex, the status stays off', ( static function() use ( &$appData, $sign, $missing, $address, $visit, &$clock, $host, $hex ): bool {
	$off = true;
	foreach( [ 'abcd', strtoupper( $hex ), substr( $hex, 0, 62 ), 'zz'. substr( $hex, 2 ) ] as $other ) {
		\Nino\Features::saveSettings( $appData, 'sysadmin', [ 'statusKey' => $other ] );
		$off = $off && $visit( $address( $clock, $sign( $host, $clock, $other ) ) ) === $missing && $visit( $address( $clock, $sign( $host, $clock, (string) @hex2bin( $other ) ) ) ) === $missing;
	}
	\Nino\Features::saveSettings( $appData, 'sysadmin', [ 'statusKey' => $hex ] );
	return $off;
} )() );
check( '...and it is a request that is answered with the key that is set', $ask()['statusCode'] === 200 );

echo "\n";


// --- The answer ----------------------------------------------------------------------------

echo "Sysadmin status - the answer\n";

check( 'nothing of the status or its cache has been written before the first valid request but what that request answers with', $state() === 'none' );

$valid = $ask();
[ , $line, $rest, $data ] = $taken( $valid );

check( 'a request signed with the key is answered with the status 200, as plain text in utf-8, that is not stored', $valid['statusCode'] === 200 && ( $valid['header']['Content-Type'] ?? '' ) === 'text/plain; charset=utf-8' && ( $valid['header']['Cache-Control'] ?? '' ) === 'no-store' );
check( '...line 1 is the signature of the answer over the time of the request and the rest, which only the key makes', preg_match( '/^[0-9a-f]{64}$/D', $line ) === 1 && hash_equals( hash_hmac( 'sha256', "nino-status-answer\n". $clock. "\n". $rest, $key ), $line ) === true
	&& hash_equals( hash_hmac( 'sha256', "nino-status-answer\n". $clock. "\n". $rest, hash( 'sha256', 'another key', true ) ), $line ) === false && hash_equals( hash_hmac( 'sha256', "nino-status-answer\n". ( $clock - 1 ). "\n". $rest, $key ), $line ) === false );
check( '...and the rest is one json object with every field of the format, in its order', array_keys( $data ) === [ 'v', 'host', 't', 'at', 'maintenance', 'nino', 'php', 'rank', 'findings', 'facts', 'features' ]
	&& $rest === json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
check( '...v is 1, host is the name of the request, t is the time of the request, at the time the report was worked out', $data['v'] === 1 && $data['host'] === $host && $data['t'] === $clock && $data['at'] === $clock );
check( '...maintenance is false, nino and php are the versions in their characters, and the rank is a rank', $data['maintenance'] === false && $data['nino'] === \Nino\VERSION && $data['php'] === PHP_VERSION
	&& preg_match( '/^[0-9A-Za-z.+-]{1,32}$/D', $data['nino'] ) === 1 && preg_match( '/^[0-9A-Za-z.+-]{1,32}$/D', $data['php'] ) === 1 && in_array( $data['rank'], [ 0, 1, 2, 3 ], true ) === true );
check( '...the findings are keys and ranks and nothing else, in the characters and the length of a key', $data['findings'] !== [] || $data['rank'] === 0 );
check( '...every finding has its key and its rank and no sentence', count( array_filter( $data['findings'], static fn( mixed $finding ): bool => is_array( $finding ) === true && array_keys( $finding ) === [ 'key', 'rank' ] && is_string( $finding['key'] ) === true
	&& preg_match( '/^[a-z0-9:\/._-]{1,120}$/D', $finding['key'] ) === 1 && in_array( $finding['rank'], [ 1, 2, 3 ], true ) === true ) ) === count( $data['findings'] ) );
check( '...the facts are the seven numbers of the format, each a whole number or null', array_keys( $data['facts'] ) === [ 'backupAge', 'logErrors', 'mailFailed', 'locked', 'refused', 'diskFree', 'diskTotal' ]
	&& count( array_filter( $data['facts'], static fn( mixed $fact ): bool => $fact === null || ( is_int( $fact ) === true && $fact >= 0 ) ) ) === 7 );
check( '...the disk is what the disk says, the mail has not failed, no account is locked and no manifest is refused', $data['facts']['diskFree'] === 50 * 1073741824 && $data['facts']['diskTotal'] === 100 * 1073741824 && $data['facts']['mailFailed'] === 0 && $data['facts']['locked'] === 0 && $data['facts']['refused'] === 0 );
$features = array_column( $data['features'], 'version', 'key' );
check( '...the features are the ones that are on, each with its key and its version, and Sysadmin is one of them', ( $features['sysadmin'] ?? '' ) === '2.0.0' && count( array_filter( $data['features'], static fn( mixed $entry ): bool => is_array( $entry ) === true && array_keys( $entry ) === [ 'key', 'version' ]
	&& preg_match( \Nino\Features::KEY_PATTERN, $entry['key'] ) === 1 && preg_match( '/^[0-9A-Za-z.+-]{1,32}$/D', $entry['version'] ) === 1 ) ) === count( $data['features'] ) && count( $data['features'] ) <= 100 );
$inactive = array_keys( array_filter( \Nino\Features::all( $appData ), static fn( array $entry ): bool => $entry['active'] === false ) );
check( '...a feature that is in the catalogue and not on is not among them', $inactive !== [] && array_intersect( $inactive, array_keys( $features ) ) === [] );
check( '...it says nothing of a person: no address, no path of the server, not the key, not the secret of the project', preg_match( '/@|'. preg_quote( $sandbox, '/' ). '|'. preg_quote( $hex, '/' ). '/', (string) $valid['body'] ) === 0
	&& str_contains( (string) $valid['body'], '"text"' ) === false );

$kept = $cacheFile();
check( 'the report is kept in a file of its own: the report without the time and the host of the request, and the time of the request', array_keys( $kept ) === [ 'format', 'asked', 'at', 'rank', 'findings', 'facts', 'features' ] && $kept['at'] === $clock && $kept['asked'] === $clock
	&& $kept['rank'] === $data['rank'] && $kept['facts'] === $data['facts'] && str_contains( (string) file_get_contents( \Nino\Filesystem::path( $appData, \Nino\Modules\Sysadmin\Status::CACHE ) ), $hex ) === false );
check( '...and the file of the mails is neither written nor made by it', $state() === 'none' && \Nino\Modules\Sysadmin\Status::CACHE !== \Nino\Modules\Sysadmin::STATE && \Nino\Modules\Sysadmin::stored( $appData, 'to', '' ) === '' );

// The edges of the window and the form of the name of the request
$edge = $taken( $ask( 300 ) );
$edgeBack = $taken( $ask( -300 ) );
check( 'a request 300 seconds ahead of the clock and one 300 seconds behind it are answered', $edge[0]['statusCode'] === 200 && $edge[3]['t'] === $clock + 300 && $edgeBack[0]['statusCode'] === 200 && $edgeBack[3]['t'] === $clock - 300
	&& hash_equals( hash_hmac( 'sha256', "nino-status-answer\n". ( $clock + 300 ). "\n". $edge[2], $key ), $edge[1] ) === true );
$port = $taken( $ask( 0, [ 'HTTP_HOST' => 'Example.COM:8443' ] ) );
check( 'the name of the request has no port and no capital letter: it is signed and answered as example.com', $port[0]['statusCode'] === 200 && $port[3]['host'] === 'example.com' );

echo "\n";


// --- The report is kept for ten minutes ------------------------------------------------------

echo "Sysadmin status - what a request pays\n";

// A disk that fills is what the next report finds, not the one that is kept
$tight = static function( array &$booted ): void { $booted['./sysadmin/disk'] = [ 1073741824, 100 * 1073741824 ]; };
$kept = $taken( $ask( 0, [], null, null, $tight ) );
check( 'a second valid request within ten minutes is answered from the report that is kept: the time of the report and the disk are the first one\'s', $kept[3]['at'] === $clock && $kept[3]['facts']['diskFree'] === 50 * 1073741824 && $kept[3]['rank'] === $data['rank'] );
$clock = $base + 599;
$kept = $taken( $ask( 0, [], null, null, $tight ) );
check( '...also after 599 seconds, with the time of its own request in it', $kept[3]['at'] === $base && $kept[3]['t'] === $base + 599 && $kept[3]['facts']['diskFree'] === 50 * 1073741824 && $cacheFile()['asked'] === $base + 599 );
$clock = $base + 600;
check( '...and after exactly 600', $taken( $ask( 0, [], null, null, $tight ) )[3]['at'] === $base );
$clock = $base + 601;
$fresh = $taken( $ask( 0, [], null, null, $tight ) );
check( 'after 601 seconds the report is worked out anew: the disk is the one it is, the rank is a disk\'s, and the time of the report is the time of the request', $fresh[3]['at'] === $base + 601 && $fresh[3]['facts']['diskFree'] === 1073741824
	&& $fresh[3]['rank'] === 3 && in_array( 'disk', array_column( $fresh[3]['findings'], 'key' ), true ) === true && $cacheFile()['at'] === $base + 601 );
check( '...the findings are the worst first', $fresh[3]['findings'][0]['rank'] === 3 && array_column( $fresh[3]['findings'], 'rank' ) === array_values( array_column( $fresh[3]['findings'], 'rank' ) ) );

$clock = $base + 400;
$jumped = $taken( $ask() );
check( 'a report that was worked out at a time after the clock - the clock went back - is no report to answer from: it is worked out anew', $jumped[3]['at'] === $base + 400 && $cacheFile()['at'] === $base + 400 );
$clock = $base + 700;
$wasAsked = $cacheFile()['asked'];
$visit( $address( $clock, $sign( $host, $clock, hash( 'sha256', 'another key' ) ) ) );
check( 'a request that is not valid leaves the time of the last valid one where it was', $cacheFile()['asked'] === $wasAsked && \Nino\Modules\Sysadmin\Status::asked( $boot() ) === $wasAsked );
$ask();
check( '...and a valid one sets it, to the time of the clock', \Nino\Modules\Sysadmin\Status::asked( $boot() ) === $clock && $cacheFile()['at'] === $base + 400 );

echo "\n";


// --- What a request leaves of the mails ------------------------------------------------------

echo "Sysadmin status - the mails stay as they are\n";

$clock = $base + $day;
\Nino\Filesystem::putFileContent( $appData, \Nino\Modules\Sysadmin::STATE, [ 'format' => 1, 'since' => $base - $day, 'lastEval' => $base - 3600, 'lastProblem' => $base - 7200, 'lastBeat' => $base - $day, 'lastMail' => $base - 7200, 'reported' => [ 'disk' => 2 ], 'try' => 0, 'failed' => 0, 'fails' => 0, 'aborts' => 0, 'delivered' => [ 'kind' => '', 'to' => [] ], 'tested' => 0 ] );
$before = $state();
$one = $taken( $ask() );
$clock += 601;
$two = $taken( $ask() );
$clock += 5;
$three = $taken( $ask( 0, [], null, null, $tight ) );
check( 'valid requests, one of them with a report that is worked out, leave the file of the mails as it is, byte for byte and to the time of its writing', $one[0]['statusCode'] === 200 && $two[3]['at'] > $one[3]['at'] && $three[0]['statusCode'] === 200 && $state() === $before );
check( '...and an invalid one does too', ( static function() use ( $visit, $address, $sign, $host, &$clock, $state, $before ): bool { $visit( $address( $clock, $sign( $host, $clock, hash( 'sha256', 'x' ) ) ) ); return $state() === $before; } )() );

// The mail that failed is a fact, read from the state of the mails
\Nino\Filesystem::putFileContent( $appData, \Nino\Modules\Sysadmin::STATE, [ 'format' => 1, 'since' => $base - $day, 'lastEval' => $base - 3600, 'lastProblem' => $base - 7200, 'lastBeat' => $base - $day, 'lastMail' => $base - 7200, 'reported' => [ 'disk' => 2 ], 'try' => $clock - 100, 'failed' => $clock - 100, 'fails' => 2, 'aborts' => 0, 'delivered' => [ 'kind' => '', 'to' => [] ], 'tested' => 0 ] );
$before = $state();
$clock += 601;
$failed = $taken( $ask() );
check( 'a send that failed is the fact mailFailed, 1, read from the file of the mails, which stays as it is', $failed[3]['facts']['mailFailed'] === 1 && $state() === $before );
\Nino\Filesystem::putFileContent( $appData, \Nino\Modules\Sysadmin::STATE, [ 'format' => 1, 'since' => $base - $day, 'lastEval' => $base - 3600, 'lastProblem' => $base - 7200, 'lastBeat' => $base - $day, 'lastMail' => $base - 7200, 'reported' => [ 'disk' => 2 ], 'try' => 0, 'failed' => 0, 'fails' => 0, 'aborts' => 0, 'delivered' => [ 'kind' => '', 'to' => [] ], 'tested' => 0 ] );

// The log: the errors of the last 24 hours are a fact, and no finding that raises the rank
$clock += 601;
$quiet = $taken( $ask() );
$logPath = '/data/logs.'. date( 'Y-m', $clock ). '.php';
$entry = static fn( int $time, mixed $type, string $message ): array => [ 'type' => $type, 'message' => $message, 'file' => '/srv/www/secret/app/Thing.php', 'line' => 7, 'date' => date( 'Y-m-d H:i:s', $time ) ];
\Nino\Filesystem::putFileContent( $appData, $logPath, [ $entry( $clock - 3600, 'Exception', 'Broke for ana@example.org' ), $entry( $clock - 7200, E_WARNING, 'An engine warning' ), $entry( $clock - 2 * $day, 'Exception', 'Two days ago' ), $entry( $clock - 36 * 3600, 'Exception', 'A day and a half ago' ), $entry( $clock - 3600, E_USER_WARNING, 'A warning' ) ] );
$clock += 601;
$logged = $taken( $ask() );
check( 'the errors of the log of the last 24 hours are the fact logErrors - those of a day and a half and of two days ago are not in it - and they raise no rank and are no finding', $quiet[3]['facts']['logErrors'] === 0 && $logged[3]['facts']['logErrors'] === 2
	&& $logged[3]['rank'] === $quiet[3]['rank'] && in_array( 'log-errors', array_column( $logged[3]['findings'], 'key' ), true ) === false && $logged[3]['findings'] === $quiet[3]['findings'] && str_contains( (string) $logged[0]['body'], 'ana' ) === false );
// The backup: its age in whole days, null where there is none
$archives = \Nino\Modules\Backups::dir( $boot() );
is_dir( $archives ) === true || mkdir( $archives, 0777, true );
file_put_contents( $archives. '/'. date( 'Y-m-d', $clock ). '.php', '<?php exit;' );
$clock += 601;
$backedUp = $taken( $ask() );
check( 'the age of the last backup is the fact backupAge in whole days, 0 for one of today, and null where there is none', $logged[3]['facts']['backupAge'] === null && $backedUp[3]['facts']['backupAge'] === 0 );
check( '...the mails count them since the last mail all the same: the finding is there for the report of the mails', ( static function() use ( $boot, $clock ): bool {
	$booted = $boot();
	$report = \Nino\Modules\Sysadmin::inNative( $booted, static fn( string $native ): array => \Nino\Modules\Sysadmin\Report::collect( $booted, $native, $clock - 3 * 86400, $clock ) );
	return in_array( 'log-errors', array_column( $report['findings'], 'key' ), true ) === true;
} )() );

echo "\n";


// --- Maintenance, a feature that is off, no recipient ------------------------------------------

echo "Sysadmin status - maintenance, off, no recipient\n";

check( 'the website has no recipient for the mails and answers the status all the same', \Nino\Modules\Sysadmin::recipients( $appData ) === [] && $ask()['statusCode'] === 200 );

$configure( [ '/nino/maintenance/status' => true ] );
/** A request through the response phase of the project in maintenance, as far as the switch: [ whether the maintenance page was applied, the response ] */
$inSwitch = static function( string $uri, array $server = [] ) use ( $boot, $host ): array {
	$booted = $boot();
	\Nino\Features::registerComponents( $booted );
	\Nino\Modules::callModules( $booted, 'init' );
	$request = array_merge( [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => $host, 'HTTPS' => 'on' ], $server );
	\Nino\Http::request( $booted, $request );
	$route = \Nino\Http::requestRoute( $booted, $request['/nino/http/request']['uri'], 'GET' ) ?? \Nino\Http::requestRoute( $booted, '/404', 'GET' ) ?? [];
	$route['header'] = array_merge( $request['/nino/http/response']['header'], $route['header'] ?? [] );
	$request['/nino/http/response'] = array_merge( $request['/nino/http/response'], $route );
	$applied = \Nino\Modules\Maintenance::_prepare( $booted, $request );
	// What is sent: the status, the header and the body
	return [ $applied, array_intersect_key( $request['/nino/http/response'], [ 'statusCode' => 1, 'header' => 1, 'body' => 1 ] ) ];
};
[ $pageApplied ] = $inSwitch( '/' );
[ $missingApplied, $missingInMaintenance ] = $inSwitch( '/.sysadmin/nothing' );
[ $validApplied ] = $inSwitch( $address( $clock, $sign( $host, $clock ) ) );
$unsigned = [ $inSwitch( '/.sysadmin/status' ), $inSwitch( $address( $clock, $sign( $host, $clock, hash( 'sha256', 'another key' ) ) ) ), $inSwitch( $address( $clock + 301, $sign( $host, $clock + 301 ) ) ),
	$inSwitch( $address( $clock, $sign( 'other.example.org', $clock ) ) ), $inSwitch( $address( $clock, $sign( $host, $clock ) ), [ 'HTTP_HOST' => 'other.example.org' ] ) ];
check( 'in maintenance the maintenance page is what a page of the website gets and a path that is not there, and the signed request for the status is the one that stays open', $pageApplied === true && $missingApplied === true && $missingInMaintenance['statusCode'] === 503 && $validApplied === false );
// A header that the project's own route /404 adds is the one thing the maintenance page of the status route lacks: the route has no way to know it before it is asked
unset( $missingInMaintenance['header']['X-Page'] );
$same = count( array_filter( $unsigned, static fn( array $answer ): bool => $answer[0] === true && $answer[1] === $missingInMaintenance ) );
check( '...a request for the status that is not signed for this key, host and time gets the same maintenance page as a path that is not there, status, header and body, but for a header of the route /404 of the project'. ( $same === 5 ? '' : ' - '. $same. ' of 5' ), $same === 5 );
$inMaintenance = $taken( $ask() );
check( 'in maintenance the status is answered, with maintenance true', $inMaintenance[0]['statusCode'] === 200 && $inMaintenance[3]['maintenance'] === true
	&& hash_equals( hash_hmac( 'sha256', "nino-status-answer\n". $clock. "\n". $inMaintenance[2], $key ), $inMaintenance[1] ) === true );
$configure( [], [ '/nino/maintenance/status' ] );
check( '...and with maintenance switched off it is false at once, though the report is the one that is kept', $taken( $ask() )[3]['maintenance'] === false );

$modules = $appData['/nino/modules'];
$configure( [ '/nino/modules' => array_values( array_diff( $modules, [ '\\Nino\\Modules\\Sysadmin' ] ) ) ] );
$off = $visit( '/.sysadmin/nothing' );
$registered = static function( array &$booted ): void { \Nino\Modules\Sysadmin\Status::init( $booted ); };
check( 'where the feature is off, a signed request is the page of the project for a path that is not there - also where the route has been put in the table', $off['statusCode'] === 404 && $ask() === $off && $off === $missing && $ask( 0, [], null, null, $registered ) === $missing );
$configure( [ '/nino/modules' => $modules ] );
check( '...and the feature switched back on answers it', $ask()['statusCode'] === 200 );

echo "\n";


// --- The lock that is not waited for ------------------------------------------------------------

echo "Sysadmin status - a report that is worked out by another process\n";

$child = $sandbox. '/child.php';
file_put_contents( $child, '<?php
declare(strict_types=1);
// A process that holds the lock of the report until the parent closes the pipe, or for ten seconds at the most
$root = $argv[1]; $features = $argv[2]; $sandbox = $argv[3]; $lock = $argv[4];
define( "NINO_FEATURES_DIR", $features );
require $root . "/tests/harness.php";
$appData = [ "./nino/uid" => $sandbox ];
\Nino\AppData::prepare( $appData );
foreach( [ "path" => $sandbox, "configpath" => $sandbox . "/private", "contentpath" => $sandbox . "/private", "publicpath" => $sandbox . "/public" ] as $name => $value )
	$appData["./nino/filesystem/" . $name] = $value;
$appData["./nino/test/sandbox"] = $sandbox;
$held = \Nino\Filesystem::lockFile( $appData, $lock, false );
echo ( $held === true ? "HELD" : "FREE" ) . "\n";
flush();
$read = [ STDIN ]; $write = null; $except = null;
stream_select( $read, $write, $except, 10 );
exit( 0 );
' );

$holder = static function( string $lock = \Nino\Modules\Sysadmin\Status::LOCK ) use ( $child, $root, $feature, $sandbox ): array {
	$pipes = [];
	$process = proc_open( [ PHP_BINARY, $child, $root, dirname( $feature ), $sandbox, $lock ], [ 0 => [ 'pipe', 'r' ], 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes );
	return [ $process, $pipes, trim( (string) fgets( $pipes[1] ) ) ];
};
$release = static function( array $held ): void {
	[ $process, $pipes ] = $held;
	fclose( $pipes[0] );
	fclose( $pipes[1] );
	fclose( $pipes[2] );
	proc_close( $process );
};

// With a report that is kept and old: the old one
$clock = $base + 3 * $day;
$old = $taken( $ask() );
$clock += 601;
$held = $holder();
$start = microtime( true );
$busy = $taken( $ask() );
$waited = microtime( true ) - $start;
check( 'a request that finds the lock of the report taken by another process answers from the old report and does not wait for the lock', $held[2] === 'HELD' && $busy[0]['statusCode'] === 200 && $busy[3]['at'] === $old[3]['at'] && $busy[3]['t'] === $clock && $waited < 5.0
	&& $busy[3]['facts'] === $old[3]['facts'] && $cacheFile()['at'] === $old[3]['at'] && $cacheFile()['asked'] === $clock );

// Without a report: what the mails told last, and nothing else
\Nino\Filesystem::putFileContent( $appData, \Nino\Modules\Sysadmin::STATE, [ 'format' => 1, 'since' => $base - $day, 'lastEval' => $base, 'lastProblem' => $base, 'lastBeat' => $base, 'lastMail' => $base, 'reported' => [ 'disk' => 2, 'dashboard:mail' => 1 ], 'try' => 0, 'failed' => 0, 'fails' => 0, 'aborts' => 0, 'delivered' => [ 'kind' => '', 'to' => [] ], 'tested' => 0 ] );
$before = $state();
unlink( \Nino\Filesystem::path( $appData, \Nino\Modules\Sysadmin\Status::CACHE ) );
$appData['./nino/filesystem/cache'] = [];
$start = microtime( true );
$empty = $taken( $ask() );
$waited = microtime( true ) - $start;
check( 'without a report that is kept it answers the rank of the report the mails told last, no findings, no fact, no feature and the time 0, and does not wait for the lock', $empty[0]['statusCode'] === 200 && $empty[3]['at'] === 0 && $empty[3]['rank'] === 2
	&& $empty[3]['findings'] === [] && $empty[3]['features'] === [] && array_values( array_filter( $empty[3]['facts'], static fn( mixed $fact ): bool => $fact !== null ) ) === [] && count( $empty[3]['facts'] ) === 7 && $waited < 5.0 && $state() === $before );
check( '...it is signed all the same, and what it asked is noted', hash_equals( hash_hmac( 'sha256', "nino-status-answer\n". $clock. "\n". $empty[2], $key ), $empty[1] ) === true && \Nino\Modules\Sysadmin\Status::asked( $boot() ) === $clock && ( $cacheFile()['at'] ?? 0 ) === 0 );
$release( $held );

$clock += 5;
$after = $taken( $ask() );
check( 'with the lock free the report is worked out and kept', $after[3]['at'] === $clock && $cacheFile()['at'] === $clock && $after[3]['facts']['diskFree'] === 50 * 1073741824 );

// Nothing to tell the last time: the rank is 0
\Nino\Filesystem::putFileContent( $appData, \Nino\Modules\Sysadmin::STATE, [ 'format' => 1, 'since' => $base - $day, 'lastEval' => $base, 'lastProblem' => $base, 'lastBeat' => $base, 'lastMail' => $base, 'reported' => [], 'try' => 0, 'failed' => 0, 'fails' => 0, 'aborts' => 0, 'delivered' => [ 'kind' => '', 'to' => [] ], 'tested' => 0 ] );
unlink( \Nino\Filesystem::path( $appData, \Nino\Modules\Sysadmin\Status::CACHE ) );
$appData['./nino/filesystem/cache'] = [];
$held = $holder();
$nothing = $taken( $ask() );
$release( $held );
check( 'where the mails told nothing and no report is kept, the rank of a report that cannot be had is 0', $held[2] === 'HELD' && $nothing[3]['at'] === 0 && $nothing[3]['rank'] === 0 );

// The lock of the mails is another one: a run that makes the mail does not keep the status from its report, and the other way round
$clock += 601;
unlink( \Nino\Filesystem::path( $appData, \Nino\Modules\Sysadmin\Status::CACHE ) );
$appData['./nino/filesystem/cache'] = [];
$held = $holder( \Nino\Modules\Sysadmin::LOCK );
$whileMailing = $taken( $ask() );
$release( $held );
check( 'a valid request works its report out while another process holds the lock of the mails', $held[2] === 'HELD' && $whileMailing[3]['at'] === $clock && $cacheFile()['at'] === $clock );

\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ): void { $mail['sent'] = true; } );
$appData['/nino/mail/cap'] = 0;
$appData['./sysadmin/inline'] = true;
$appData['./sysadmin/disk'] = [ 50 * 1073741824, 100 * 1073741824 ];
$appData['./sysadmin/now'] = $clock;
$appData['/nino/features']['sysadmin']['settings']['to'] = 'a@example.org';
\Nino\Filesystem::putFileContent( $appData, \Nino\Modules\Sysadmin::STATE, [ 'format' => 1, 'since' => $base - $day, 'lastEval' => 0, 'lastProblem' => 0, 'lastBeat' => $base - $day, 'lastMail' => 0, 'reported' => [], 'try' => 0, 'failed' => 0, 'fails' => 0, 'aborts' => 0, 'delivered' => [ 'kind' => '', 'to' => [] ], 'tested' => 0 ] );
$held = $holder( \Nino\Modules\Sysadmin\Status::LOCK );
$mailRun = \Nino\Modules\Sysadmin::run( $appData );
$release( $held );
$appData['/nino/features']['sysadmin']['settings']['to'] = '';
check( 'the run that makes the mails goes ahead while another process holds the lock of the status', $held[2] === 'HELD' && $mailRun !== 'none' && $mailRun !== 'failed' );

echo "\n";


// --- A report that cannot be worked out --------------------------------------------------------------

echo "Sysadmin status - a report that throws\n";

$clock += 601;
unlink( \Nino\Filesystem::path( $appData, \Nino\Modules\Sysadmin\Status::CACHE ) );
$appData['./nino/filesystem/cache'] = [];
$before = $state();
$throwing = static function( array &$booted ): void {
	\Nino\Callbacks::registerCallback( $booted, \Nino\Modules\Sysadmin\Report::HOOK, static function( array &$appData, array &$ask ): void { throw new \RuntimeException( 'a feature that breaks' ); } );
};
$thrown = null;
$answered = [];
$errors = ninoErrors( static function() use ( $ask, $throwing, &$thrown, &$answered ): void {
	try {
		$answered = $ask( 0, [], null, null, $throwing );
	} catch( \Throwable $error ) {
		$thrown = $error;
	}
} );
$gave = $answered === [] ? [ 0 => null, 1 => '', 2 => '', 3 => [] ] : $taken( $answered );
check( 'a report that throws while it is worked out is no error of the request: the answer is the status 200 of the report that cannot be had - the time 0, no finding, no fact, no feature - signed all the same', $thrown === null && $gave[0]['statusCode'] === 200 && $gave[3]['at'] === 0
	&& $gave[3]['findings'] === [] && $gave[3]['features'] === [] && count( array_filter( $gave[3]['facts'], static fn( mixed $fact ): bool => $fact !== null ) ) === 0 && hash_equals( hash_hmac( 'sha256', "nino-status-answer\n". $clock. "\n". $gave[2], $key ), $gave[1] ) === true );
check( '...it is a warning of the log that names the feature, no report is kept, the lock is free, and the file of the mails is as it was', count( array_filter( $errors, static fn( array $error ): bool => $error[0] === E_USER_WARNING && str_starts_with( $error[1], 'Sysadmin: RuntimeException' ) ) ) === 1
	&& ( $cacheFile()['at'] ?? 0 ) === 0 && $state() === $before && $ask()['statusCode'] === 200 && $cacheFile()['at'] === $clock );

echo "\n";


// --- A file that is not the report ----------------------------------------------------------------

echo "Sysadmin status - the file of the report is read as what it should be\n";

$clock += 700;
$sound = [ 'format' => 1, 'asked' => 1, 'at' => $clock - 1, 'rank' => 1, 'findings' => [ [ 'key' => 'disk', 'rank' => 1 ] ], 'facts' => [ 'logErrors' => 0 ], 'features' => [] ];
$defects = [ 'a rank of 9' => [ 'rank' => 9 ], 'a rank below 0' => [ 'rank' => -1 ], 'a rank that is a text' => [ 'rank' => '1' ], 'findings that are no list' => [ 'findings' => 'disk' ], 'facts that are no list' => [ 'facts' => 'none' ],
	'features that are none' => [ 'features' => null ], 'a time that is a text' => [ 'at' => (string) ( $clock - 1 ) ], 'a time of 0' => [ 'at' => 0 ] ];
$kept = [];
foreach( $defects as $what => $defect ) {
	\Nino\Filesystem::putFileContent( $appData, \Nino\Modules\Sysadmin\Status::CACHE, array_merge( $sound, $defect ) );
	$worked = $taken( $ask() );
	if( $worked[3]['at'] !== $clock )
		$kept[] = $what;
}
\Nino\Filesystem::putFileContent( $appData, \Nino\Modules\Sysadmin\Status::CACHE, $sound );
$soundRead = $taken( $ask() );
check( 'a file with a rank that is no rank, a list that is none or a time that is none is no report: the next request works it out'. ( $kept === [] ? '' : ' - answered from: '. implode( ', ', $kept ) ), $kept === [] && $soundRead[3]['at'] === $clock - 1 && $soundRead[3]['rank'] === 1 );
\Nino\Filesystem::putFileContent( $appData, \Nino\Modules\Sysadmin\Status::CACHE, [ 'format' => 1, 'asked' => 1, 'at' => $clock, 'rank' => 2,
	'findings' => array_merge( [ [ 'key' => 'Disk', 'rank' => 2 ], [ 'key' => 'ok:key', 'rank' => 0 ], [ 'key' => 'disk', 'rank' => 2, 'text' => 'a sentence' ] ], array_map( static fn( int $i ): array => [ 'key' => 'f:'. $i, 'rank' => 1 ], range( 1, 80 ) ) ),
	'facts' => [ 'backupAge' => 3, 'logErrors' => -1, 'mailFailed' => 1.5, 'locked' => '2', 'refused' => 0, 'diskFree' => 7, 'diskTotal' => null, 'dataSize' => 5 ],
	'features' => array_merge( [ [ 'key' => 'Big', 'version' => '1' ], [ 'key' => 'good', 'version' => '1.2.3' ], [ 'key' => 'long', 'version' => str_repeat( '1', 33 ) ], [ 'key' => 'odd', 'version' => '1~2' ] ], array_map( static fn( int $i ): array => [ 'key' => 'p'. $i, 'version' => '1.0.0' ], range( 1, 150 ) ) ) ] );
$read = $taken( $ask() );
check( 'a kept report that is longer than the format is cut to it: 50 findings and 100 features, no key or version that does not fit, no number that is none, no field of its own', count( $read[3]['findings'] ) === 50 && $read[3]['findings'][0] === [ 'key' => 'disk', 'rank' => 2 ]
	&& count( $read[3]['features'] ) === 100 && array_slice( array_column( $read[3]['features'], 'key' ), 0, 3 ) === [ 'good', 'p1', 'p2' ] && $read[3]['facts'] === [ 'backupAge' => 3, 'logErrors' => null, 'mailFailed' => null, 'locked' => null, 'refused' => 0, 'diskFree' => 7, 'diskTotal' => null ]
	&& str_contains( $read[2], 'a sentence' ) === false );
check( 'the version of nino and php is its first 32 characters of the allowed ones, null where it begins with none', \Nino\Modules\Sysadmin\Status::version( '8.2.7-1~deb12u1' ) === '8.2.7-1' && \Nino\Modules\Sysadmin\Status::version( str_repeat( '1', 40 ) ) === str_repeat( '1', 32 )
	&& \Nino\Modules\Sysadmin\Status::version( '~8.4' ) === null && \Nino\Modules\Sysadmin\Status::version( '2.0.0-dev' ) === '2.0.0-dev' );

echo "\n";


// --- The hook the features add findings with ---------------------------------------------------------

echo "Sysadmin status - the findings of a feature\n";

$findingsOf = static function( array &$booted ): array {
	$report = \Nino\Modules\Sysadmin::inNative( $booted, static fn( string $native ): array => \Nino\Modules\Sysadmin\Report::collect( $booted, $native, 0, 1 ) );
	return $report['findings'];
};

// A report that has findings of its own: a disk that is nearly full and a manifest that was refused
$crowd = static function( array &$booted ): void {
	$booted['./sysadmin/disk'] = [ 2 * 1073741824, 100 * 1073741824 ];
	\Nino\Features::all( $booted );
	$booted['./nino/features/rejected'] = [ 'Off' => 'claims the key "x"' ];
};

$plain = $boot();
$crowd( $plain );
$withoutHook = $findingsOf( $plain );
$brought = static function( array &$booted, array $list, string $feature = 'probe' ): void {
	\Nino\Callbacks::registerCallback( $booted, \Nino\Modules\Sysadmin\Report::HOOK, static function( array &$appData, array &$ask ) use ( $list, $feature ): void { $ask[$feature] = array_merge( $ask[$feature] ?? [], $list ); } );
};

$good = [ 'key' => 'probe:one', 'rank' => 2, 'event' => false, 'text' => 'A sentence of the feature' ];
$hooked = $boot();
$crowd( $hooked );
$brought( $hooked, [
	$good,
	[ 'key' => 'probe:event', 'rank' => 1, 'event' => true, 'text' => 'It happened' ],
	[ 'key' => 'probe:high', 'rank' => 3, 'event' => false, 'text' => 'An error of the feature' ],
	[ 'key' => 'probe:lines', 'rank' => 1, 'event' => false, 'text' => "A sentence\nof two lines" ],
	[ 'key' => 'other:one', 'rank' => 2, 'event' => false, 'text' => 'Not of this feature' ],
	[ 'key' => 'probe', 'rank' => 2, 'event' => false, 'text' => 'No prefix' ],
	[ 'key' => 'probe:zero', 'rank' => 0, 'event' => false, 'text' => 'Rank 0' ],
	[ 'key' => 'probe:four', 'rank' => 4, 'event' => false, 'text' => 'Rank 4' ],
	[ 'key' => 'probe:text', 'rank' => '2', 'event' => false, 'text' => 'A rank that is a text' ],
	[ 'key' => 'probe:empty', 'rank' => 2, 'event' => false, 'text' => '' ],
	[ 'key' => 'probe:long', 'rank' => 2, 'event' => false, 'text' => str_repeat( 'x', 301 ) ],
	[ 'key' => 'probe:Big', 'rank' => 2, 'event' => false, 'text' => 'A capital letter' ],
	[ 'key' => 'probe:'. str_repeat( 'k', 115 ), 'rank' => 2, 'event' => false, 'text' => 'A key of 121 characters' ],
	[ 'key' => 'probe:one', 'rank' => 3, 'event' => false, 'text' => 'The same key twice' ],
	[ 'key' => 'disk', 'rank' => 3, 'event' => false, 'text' => 'A key of the report' ],
	[ 'rank' => 2, 'text' => 'No key' ],
	'not a finding',
] );
$brought( $hooked, [ [ 'key' => 'a.b:x', 'rank' => 2, 'event' => false, 'text' => 'A feature key that is none' ] ], 'a.b' );
$brought( $hooked, [ [ 'key' => 'Probe:x', 'rank' => 2, 'event' => false, 'text' => 'A feature key with a capital letter' ] ], 'Probe' );
$brought( $hooked, [ [ 'key' => 'sysadmin:x', 'rank' => 1, 'event' => false, 'text' => str_repeat( 'y', 300 ) ] ], 'sysadmin' );
$hookedFindings = $findingsOf( $hooked );
$keys = array_column( $hookedFindings, 'key' );
check( 'a feature brings a finding at the hook: it is in the report with its rank, its sentence and whether it is an event; what has no prefix of the feature, a rank outside 1 to 3, no sentence or one of more than 300 characters, a key that does not fit or is there already is left out',
	$keys === [ 'disk', 'probe:high', 'manifest:Off', 'probe:one', 'probe:event', 'probe:lines', 'sysadmin:x' ] && $hookedFindings[ array_search( 'probe:one', $keys, true ) ] === $good
	&& $hookedFindings[ array_search( 'probe:event', $keys, true ) ]['event'] === true && $hookedFindings[ array_search( 'probe:lines', $keys, true ) ]['text'] === 'A sentence of two lines' && mb_strlen( $hookedFindings[ array_search( 'sysadmin:x', $keys, true ) ]['text'] ) === 300 );
check( '...the new ones are merged by rank, each behind the findings of its rank: an error of the feature stands behind the error of the report and before its warning - and the findings of the report keep their order', array_values( array_filter( $hookedFindings, static fn( array $finding ): bool => in_array( $finding['key'], [ 'probe:one', 'probe:event', 'probe:high', 'probe:lines', 'sysadmin:x' ], true ) === false ) ) === $withoutHook
	&& array_column( $withoutHook, 'key' ) === [ 'disk', 'manifest:Off' ] );

// A finding whose key does not fit the format is shown with a key that does
$refusedOnly = $boot();
\Nino\Features::all( $refusedOnly );
$refusedOnly['./nino/features/rejected'] = [ 'Off' => 'claims the key "x"' ];
$builtRefused = \Nino\Modules\Sysadmin\Status::build( $refusedOnly, $clock );
check( 'a finding with a key that has a capital letter in it - a refused manifest by its directory - is in the list with the key in lower case, and in the rank and the count of the refused manifests', $builtRefused['findings'] === [ [ 'key' => 'manifest:off', 'rank' => 2 ] ] && $builtRefused['rank'] === 2 && $builtRefused['facts']['refused'] === 1 );
check( '...a key is lower case, every character outside the ones of the format is a hyphen, it is cut to 120 characters, and the report keeps its own key', \Nino\Modules\Sysadmin\Status::findingKey( 'dashboard:untranslated:en_US' ) === 'dashboard:untranslated:en_us' && \Nino\Modules\Sysadmin\Status::findingKey( 'feature-missing:Hello World' ) === 'feature-missing:hello-world'
	&& \Nino\Modules\Sysadmin\Status::findingKey( str_repeat( 'a', 130 ) ) === str_repeat( 'a', 120 ) );
$twin = $boot();
\Nino\Features::all( $twin );
$twin['./nino/features/rejected'] = [ 'Off' => 'claims the key "x"', 'OFF' => 'claims the key "y"' ];
$twin['/nino/modules'][] = '\\Nino\\Modules\\OFF';
$builtTwin = \Nino\Modules\Sysadmin\Status::build( $twin, $clock );
$twinKeys = \Nino\Modules\Sysadmin::inNative( $twin, static fn( string $native ): array => array_column( \Nino\Modules\Sysadmin\Report::collect( $twin, $native, 0, 1 )['findings'], 'key' ) );
check( '...of two keys that come out the same the first, the worst, is listed once, and the report has both with their own keys', $builtTwin['findings'] === [ [ 'key' => 'manifest:off', 'rank' => 3 ] ] && $twinKeys === [ 'manifest:OFF', 'manifest:Off' ] );

$hookedTight = static function( array &$booted ) use ( $brought, $good ): void {
	$brought( $booted, [ $good, [ 'key' => 'probe:bad', 'rank' => 3, 'event' => false, 'text' => 'An error of the feature' ] ] );
};
$clock += 601;
$viaStatus = $taken( $ask( 0, [], null, null, $hookedTight ) );
check( 'the status lists them with the key and the rank and no sentence, and the rank is the highest of them all', $viaStatus[0]['statusCode'] === 200 && in_array( [ 'key' => 'probe:one', 'rank' => 2 ], $viaStatus[3]['findings'], true ) === true
	&& in_array( [ 'key' => 'probe:bad', 'rank' => 3 ], $viaStatus[3]['findings'], true ) === true && $viaStatus[3]['rank'] === 3 && str_contains( $viaStatus[2], 'An error of the feature' ) === false && str_contains( $viaStatus[2], 'A sentence of the feature' ) === false );

$mailBooted = $boot();
$brought( $mailBooted, [ $good ] );
$mail = \Nino\Modules\Sysadmin::inNative( $mailBooted, static function( string $native ) use ( &$mailBooted, $clock ): array {
	return \Nino\Modules\Sysadmin::compose( $mailBooted, $native, 'beat', \Nino\Modules\Sysadmin\Report::collect( $mailBooted, $native, $clock - 86400, $clock ), [ 'probe:one' ], \Nino\Modules\Sysadmin::state( $mailBooted ), $clock );
} );
check( 'the mail says the sentence of the finding, and marks it as new where it is', str_contains( $mail['text'], 'A sentence of the feature' ) === true && str_contains( $mail['text'], '(' ) === true );

$many = $boot();
$brought( $many, array_map( static fn( int $i ): array => [ 'key' => 'probe:n'. $i, 'rank' => 1, 'event' => false, 'text' => 'Number '. $i ], range( 1, 70 ) ) );
$many['./sysadmin/now'] = $clock + 1;
$built = \Nino\Modules\Sysadmin\Status::build( $many, $clock + 1 );
check( 'more findings than the format holds are cut to the 50 of the worst and the first, and the rank is the rank of all of them', count( $built['findings'] ) === 50 );
$tall = $boot();
$brought( $tall, array_merge( array_map( static fn( int $i ): array => [ 'key' => 'probe:n'. $i, 'rank' => 1, 'event' => false, 'text' => 'Number '. $i ], range( 1, 70 ) ), [ [ 'key' => 'probe:last', 'rank' => 3, 'event' => false, 'text' => 'The last' ] ] ) );
$builtTall = \Nino\Modules\Sysadmin\Status::build( $tall, $clock + 1 );
check( '...the worst first, so that the error the feature brings last is one of them', count( $builtTall['findings'] ) === 50 && $builtTall['findings'][0] === [ 'key' => 'probe:last', 'rank' => 3 ] && $builtTall['rank'] === 3 );

// A notice of the Dashboard about a language that has a text less is a finding with a capital letter in its key
\Nino\Filesystem::putFileContent( $appData, '/text/de_DE.php', [ '[[/sysadmin-test/gap]]' => 'A gap' ] + (array) \Nino\Filesystem::getFileContent( $appData, '/text/de_DE.php', [] ) );
$gapBooted = $boot();
$builtGap = \Nino\Modules\Sysadmin\Status::build( $gapBooted, $clock );
$gapKeys = \Nino\Modules\Sysadmin::inNative( $gapBooted, static fn( string $native ): array => array_column( \Nino\Modules\Sysadmin\Report::collect( $gapBooted, $native, 0, 1 )['findings'], 'key' ) );
check( 'the notice about the texts a language lacks is in the list as dashboard:untranslated:en_us, and the mail and the panel have it as dashboard:untranslated:en_US', in_array( [ 'key' => 'dashboard:untranslated:en_us', 'rank' => 1 ], $builtGap['findings'], true ) === true
	&& in_array( 'dashboard:untranslated:en_US', $gapKeys, true ) === true && $builtGap['rank'] >= 1 );

echo "\n";


// --- What the panel says of the status ----------------------------------------------------------

echo "Sysadmin status - the panel\n";

// The panel's action as the workbench calls it, for the account that is signed in. It is last, because an account is a change of the
// project that other checks of this suite (the age of the last backup, maintenance for a visitor) are not to see
$panel = static function() use ( &$appData, &$clock ): array {
	$appData['./sysadmin/now'] = $clock;
	[ $answered, $body ] = ninoCall( $appData, [ \Nino\Modules\Sysadmin\Admin::class, 'apiStatus' ] );
	return [ $answered, is_array( $body ) === true ? $body : [] ];
};
/** A time as the panel writes it */
$written = static fn( int $time ): string => \Nino\Format::datetime( $appData, \Nino\Modules\Sysadmin\Report::stamp( $time ) );

ninoUser( $appData, 'plain@example.com', [], 'plain password' );
[ $refused, $refusedBody ] = $panel();
\Nino\Auth::logoutUser( $appData );
[ $visitor ] = $panel();
check( 'an account without the permission of the panel and a visitor who is not signed in are told nothing of the status', $refused === 403 && isset( $refusedBody['status'] ) === false && $visitor === 401 );
ninoUser( $appData, 'admin@example.com' );

$clock += 601;
$ask();
[ $answered, $read ] = $panel();
check( 'the panel says that a key is set and when the status was last read, in the form of the clocks beside it', $answered === 200 && ( $read['status'] ?? null ) === [ 'key' => true, 'asked' => $written( $clock ) ] );
check( '...and nothing of the key or of whoever asked is in what it answers', preg_match( '/@|'. preg_quote( $hex, '/' ). '/', (string) json_encode( $read ) ) === 0 && str_contains( (string) json_encode( $read ), base64_encode( $key ) ) === false && array_keys( $read['status'] ) === [ 'key', 'asked' ] );

\Nino\Features::saveSettings( $appData, 'sysadmin', [ 'statusKey' => 'abcd' ] );
check( 'a setting that is no key is no key to the panel either, and what was read stays said', ( $panel()[1]['status'] ?? null ) === [ 'key' => false, 'asked' => $written( $clock ) ] );
\Nino\Features::saveSettings( $appData, 'sysadmin', [ 'statusKey' => '' ] );
check( 'with no key set the panel says so, and says when the status was last read all the same', ( $panel()[1]['status'] ?? null ) === [ 'key' => false, 'asked' => $written( $clock ) ] );

\Nino\Features::saveSettings( $appData, 'sysadmin', [ 'statusKey' => $hex ] );
unlink( \Nino\Filesystem::path( $appData, \Nino\Modules\Sysadmin\Status::CACHE ) );
check( 'a key set and no request ever read says no time', ( $panel()[1]['status'] ?? null ) === [ 'key' => true, 'asked' => null ] );

echo "\n";

ninoDone( $appData );

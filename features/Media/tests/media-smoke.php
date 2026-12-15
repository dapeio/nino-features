<?php
declare(strict_types=1);

/**
 *	Nino
 *	media-smoke.php		The test of the feature Media, server side: the manifest and the table of the types, the names, the shape of
 *										the index, the panel's actions with their rights and their token, what an upload is refused for and in which
 *										order, what the address answers and what it answers for everything that is not a file, the quota between two
 *										processes, and the backup and restore of the index with the bytes. An upload is a real request: a php -S
 *										server answers it with a multipart body that php itself reads, so that is_uploaded_file() is true there, and the
 *										same dispatcher, token check and activity log as the workbench run in it. An address is asked for through
 *										\Nino\request(), the whole request of a site, in the process of the suite.
 *
 *	Usage: php features/Media/tests/media-smoke.php
 *	       NINO_ROOT=../nino php features/Media/tests/media-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$dir = dirname( __DIR__ );

use Nino\Modules\Media;
use Nino\Modules\Media\Admin;

/** The codes the panel answered during the run, to be held against the words of the panel at the end */
$GLOBALS['mediaCodes'] = [];

/**
 *	One real sample of each type the feature takes by default: the smallest bytes finfo calls by the type
 *
 *	@return 	array										Extension => bytes
 */
function mediaSamples(): array {

	$zip = static function( array $entries, bool $stored = false ): string {
		$path = (string) tempnam( sys_get_temp_dir(), 'nino-z' );
		$archive = new ZipArchive();
		$archive->open( $path, ZipArchive::OVERWRITE | ZipArchive::CREATE );

		foreach( $entries as $name => $bytes ) {
			$archive->addFromString( $name, $bytes );

			if( $stored === true )
				$archive->setCompressionName( $name, ZipArchive::CM_STORE );
		}

		$archive->close();
		$out = (string) file_get_contents( $path );
		unlink( $path );

		return $out;
	};
	$types = static fn( string $part, string $kind ): string => '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="'. $part. '" ContentType="'. $kind. '"/></Types>';
	$open = static fn( string $kind ): array => [ 'mimetype' => 'application/vnd.oasis.opendocument.'. $kind, 'content.xml' => '<office:document-content/>' ];

	return [
		'pdf'		=> "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n",
		'docx'	=> $zip( [ '[Content_Types].xml' => $types( '/word/document.xml', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml' ), '_rels/.rels' => '<Relationships/>', 'word/document.xml' => '<w:document/>' ] ),
		'xlsx'	=> $zip( [ '[Content_Types].xml' => $types( '/xl/workbook.xml', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml' ), '_rels/.rels' => '<Relationships/>', 'xl/workbook.xml' => '<workbook/>' ] ),
		'pptx'	=> $zip( [ '[Content_Types].xml' => $types( '/ppt/presentation.xml', 'application/vnd.openxmlformats-officedocument.presentationml.presentation.main+xml' ), '_rels/.rels' => '<Relationships/>', 'ppt/presentation.xml' => '<p:presentation/>' ] ),
		'odt'		=> $zip( $open( 'text' ), true ),
		'ods'		=> $zip( $open( 'spreadsheet' ), true ),
		'odp'		=> $zip( $open( 'presentation' ), true ),
		'txt'		=> "Notes\nof the day\n",
		'csv'		=> "a,b,c\n1,2,3\n4,5,6\n",
		'zip'		=> $zip( [ 'a.txt' => 'hello' ] ),
		'mp3'		=> "\xFF\xFB\x90\x00". str_repeat( "\x00", 400 ),
		'm4a'		=> "\x00\x00\x00\x20ftypM4A \x00\x00\x00\x00M4A mp42isom\x00\x00\x00\x00",
		'ogg'		=> "OggS\x00\x02". str_repeat( "\x00", 8 ). "\x01\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x01\x1e\x01vorbis\x00\x00\x00\x00\x01\x44\xac\x00\x00",
		'opus'	=> "OggS\x00\x02". str_repeat( "\x00", 8 ). "\x01\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x01\x13OpusHead\x01\x01\x00\x00\x80\xbb\x00\x00\x00\x00\x00",
		'wav'		=> "RIFF\x24\x00\x00\x00WAVEfmt \x10\x00\x00\x00\x01\x00\x01\x00\x40\x1f\x00\x00\x80\x3e\x00\x00\x02\x00\x10\x00data\x00\x00\x00\x00",
		'flac'	=> "fLaC\x00\x00\x00\x22\x10\x00\x10\x00\x00\x00\x00\x00\x00\x00\x0a\xc4\x42\xf0\x00\x00\x00\x00". str_repeat( "\x00", 16 ),
		'aac'		=> "\xFF\xF1\x50\x80\x02\x1F\xFC". str_repeat( "\x00", 300 ),
		'mp4'		=> "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom",
		'm4v'		=> "\x00\x00\x00\x18ftypM4V \x00\x00\x00\x00M4V mp42isom",
		'webm'	=> "\x1a\x45\xdf\xa3\x9f\x42\x86\x81\x01\x42\xf7\x81\x01\x42\xf2\x81\x04\x42\xf3\x81\x08\x42\x82\x84webm\x42\x87\x81\x02\x42\x85\x81\x02",
		'vtt'		=> "WEBVTT\n\n00:00.000 --> 00:01.000\nHello\n",
	];
}

/** A pdf of exactly this many bytes: the sample, padded after its end marker */
function mediaPdf( int $bytes = 0, string $tag = '' ): string {

	$pdf = mediaSamples()['pdf']. ( $tag !== '' ? '% '. $tag. "\n" : '' );

	return $bytes > strlen( $pdf ) ? $pdf. str_repeat( '%', $bytes - strlen( $pdf ) ) : $pdf;
}

/**
 *	A project with the feature on: basis and the feature switched on the way a project does, the modules read, an account that may do
 *	everything the panel offers (admin), one that may do nothing (plain)
 *
 *	@param		string		$name
 *
 *	@return 	array										The app data of the sandbox
 */
function mediaSite( string $name ): array {

	global $root;

	$site = ninoSandbox( $name );
	$sandbox = ninoSandboxDir( $site );
	mkdir( $sandbox. '/private', 0755, true );
	mkdir( $sandbox. '/public', 0755, true );
	\Nino\Features::activate( $site, 'media' );

	// The page of a path nothing answers, as a project has it: a route and a template, here the smallest. It names the path, as the 404 page of the starter does
	\Nino\Filesystem::putFileContent( $site, '/templates/page-404.tpl', "<!-- nino:template-name Page not found -->\n<html><head><title>Page not found</title></head><body><h1>Page not found</h1><p>[[/nino/http/response/uri]]</p></body></html>\n" );
	\Nino\Filesystem::mutate( $site, '/config.php', static function( array $config ): array {
		$config['/nino/http/routes']['GET://404'] = [ 'uri' => '/404', 'body' => '[template /templates/page-404]', 'statusCode' => 404 ];

		return $config;
	} );

	$site['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/modules'] ?? [] );
	$site['/nino/features'] = (array) ( \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/features'] ?? [] );
	ninoUser( $site, 'plain@example.org', [] );
	ninoUser( $site, 'gallery@example.org', [ '/_admin/gallery/manage', '/_admin/files/manage' ] );
	ninoUser( $site, 'admin@example.org', [ Admin::MANAGE_PERM ] );
	\Nino\Modules::callModules( $site, 'init' );
	ninoWarnings();

	return $site;
}

/** The files of the bytes folder, relative to it, a dot file left out as a backup leaves it */
function mediaDisk( array &$site ): array {

	$base = \Nino\Filesystem::path( $site, Media::BYTES );
	clearstatcache();

	return is_dir( $base ) === true ? array_values( array_filter( (array) scandir( $base ), static fn( string $name ): bool => $name !== '.' && $name !== '..' ) ) : [];
}

/**
 *	What is on the disk and not in the index, and what the index has that has no bytes: a half-written file, the copy of a refused upload, the
 *	bytes of a file that was deleted. Both empty is the state every action leaves
 *
 *	@param		array 		&$site
 *
 *	@return 	array											[ on the disk only, in the index only ]
 */
function mediaStray( array &$site ): array {

	$held = [];

	foreach( mediaFolders( $site ) as $folder )
		foreach( $folder['files'] as $file )
			$held[] = basename( (string) Media::path( $site, $file ) );

	$disk = mediaDisk( $site );

	return [ array_values( array_diff( $disk, $held ) ), array_values( array_diff( $held, $disk ) ) ];
}

/** The settings of the feature as the Features panel saves them; the problems it names, none for a value that is within its bounds */
function mediaSet( array &$site, array $values ): array {

	$problems = [];
	\Nino\Features::saveSettings( $site, 'media', $values, $problems );
	mediaFresh( $site );

	return $problems;
}

/**
 *	Uploads that reach the index at the same moment, each in a server of its own - processes of their own, and no sleep that stands in for an order.
 *	Where the lock files can be asked who waits (/proc/locks), the suite holds the lock of the index itself, sends every request, and lets go when
 *	each of them stands at the lock: all of them have made every check that is made before the lock, on the index as it was, and the ones after
 *	it are made one after the other - a check made before the lock cannot see the file another request writes. Where it cannot be asked, every
 *	request waits at the gate of its router and the gate opens when all are there, which is a race by chance and is run more often
 *
 *	@param		array 		&$site
 *	@param		array 		$jobs					Each: the port of the server, the data of the request, [ name, bytes ] of the file
 *
 *	@return 	array											The answers in the order of the jobs
 */
function mediaRace( array &$site, array $jobs ): array {

	$gate = ninoSandboxDir( $site ). '/gate-'. bin2hex( random_bytes( 4 ) );
	$hold = mediaCanHold();
	$sockets = [];

	if( $hold === true )
		\Nino\Filesystem::lockFile( $site, Media::INDEX );

	foreach( $jobs as $at => [ $port, $data, $file ] )
		$sockets[$at] = mediaSend( $port, 'media/upload', $data, $file, $hold === true ? [] : [ 'gate' => $gate ] );

	// Every request is where it waits once it says so: asked until they are (a fuse of ten seconds, no verdict)
	if( $hold === true ) {

		$inode = (int) mediaInode( \Nino\Filesystem::path( $site, '/data' ). '/.locks/'. sha1( \Nino\Filesystem::lockKey( $site, Media::INDEX ) ). '.lock' );

		for( $wait = 0; $wait < 20000 && mediaWaiting( $inode ) < count( $jobs ); $wait++ )
			usleep( 500 );

		\Nino\Filesystem::unlockFile( $site, Media::INDEX );
	}
	else {

		for( $wait = 0; $wait < 20000 && count( glob( $gate. '.at.*' ) ?: [] ) < count( $jobs ); $wait++ )
			usleep( 500 );

		touch( $gate );
	}

	return array_map( 'mediaRead', $sockets );
}

/** Whether the system says who waits for a lock: /proc/locks, which the kernel of Linux keeps */
function mediaCanHold(): bool {

	return is_readable( '/proc/locks' ) === true;
}

/** The inode of a file */
function mediaInode( string $path ): int|false {

	clearstatcache();

	return @fileinode( $path );
}

/** How many processes wait for the lock of a file, by its inode: the lines of /proc/locks that start with an arrow */
function mediaWaiting( int $inode ): int {

	$waiting = 0;

	foreach( (array) file( '/proc/locks', FILE_IGNORE_NEW_LINES ) as $line )
		if( preg_match( '/^\d+:\s+->\s+FLOCK\s.*\s[0-9a-f]+:[0-9a-f]+:(\d+)\s/', $line, $found ) === 1 && (int) $found[1] === $inode )
			$waiting++;

	return $waiting;
}

/** The lines of the activity log that belong to this feature, the newest first - the lines of the sign-in and of the day's base are not what a pin asks about */
function mediaLog( array &$site ): array {

	mediaFresh( $site );
	$lines = array_map( static fn( mixed $line ): string => is_array( $line ) === true ? (string) json_encode( $line ) : (string) $line, \Nino\Modules\Logs\Admin::recentLines( $site, 500 ) );

	return array_values( array_filter( $lines, static fn( string $line ): bool => preg_match( '/  (Login|Backup created|Add Base Texts \d+)$/', $line ) !== 1 ) );
}

/** What the panel keeps, read from the disk and not from what the process remembers */
function mediaFresh( array &$site ): void {

	unset( $site['./nino/filesystem/cache'] );
	clearstatcache();
}

/** The folders of the index as the disk has them */
function mediaFolders( array &$site ): array {

	mediaFresh( $site );

	return Media::folders( $site );
}

/** Every file of the index with the key of its folder, by name */
function mediaByName( array &$site ): array {

	$files = [];

	foreach( mediaFolders( $site ) as $folder )
		foreach( $folder['files'] as $file )
			$files[$file['name']] = $file + [ 'folder' => $folder['key'] ];

	return $files;
}

/** The answer of one action of the panel called as the panel's script does it, in this process, by the account that is signed in */
function mediaAdmin( array &$site, string $action, array $data = [] ): array {

	$methods = [];

	foreach( Admin::actions() as $name => [ , $method ] )
		$methods[$name] = $method;

	$answer = ninoCall( $site, [ Admin::class, $methods[$action] ], $data, $action );

	if( is_array( $answer[1] ) === true && is_string( $answer[1]['code'] ?? null ) === true )
		$GLOBALS['mediaCodes'][$answer[1]['code']] = true;

	return $answer;
}

/** A file of the index and its bytes put there by hand, as an upload leaves them: for the tests of what does not upload */
function mediaSeed( array &$site, string $folder, string $name, string $bytes, string $mime, array $more = [] ): array {

	[ $clean, $ext ] = Media::cleanName( $name );

	do
		$id = bin2hex( random_bytes( 6 ) );
	while( Media::file( $site, $id ) !== null );

	$stamp = gmdate( Media::TIME );
	$file = [ 'id' => $id, 'name' => $clean, 'title' => '', 'ext' => $ext, 'mime' => $mime, 'kind' => Media::kind( $ext ), 'size' => strlen( $bytes ), 'sha256' => hash( 'sha256', $bytes ), 'rev' => '', 'created' => $stamp, 'modified' => $stamp ] + $more;

	\Nino\Filesystem::forceDir( $site, Media::BYTES );
	file_put_contents( (string) Media::path( $site, $file ), $bytes );
	Media::change( $site, static function( array $folders ) use ( $folder, $file ): array {

		foreach( $folders as $at => $each )
			if( $each['key'] === $folder )
				$folders[$at]['files'][] = $file;

		return $folders;
	} );

	return $file;
}

/**
 *	A project booted the way a request of the site boots it: the configuration of the sandbox, the modules, the components, and nobody signed in
 *	unless the test says so
 *
 *	@param		string		$sandbox
 *
 *	@return 	array										The app data of one request
 */
function mediaBoot( string $sandbox ): array {

	$_SESSION = [];
	$appData = [ './nino/uid' => $sandbox ];
	\Nino\AppData::prepare( $appData );

	foreach( [ 'path' => $sandbox, 'configpath' => $sandbox. '/private', 'contentpath' => $sandbox. '/private', 'publicpath' => $sandbox. '/public' ] as $name => $value )
		$appData['./nino/filesystem/'. $name] = $value;

	$appData['./nino/test/sandbox'] = $sandbox;
	\Nino\Filesystem::init( $appData );
	\Nino\AppData::init( $appData );
	$appData['/nino/dir'] = '';
	// The modules every project has before its own: the one that draws a template
	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Csrf' ], (array) ( $appData['/nino/modules'] ?? [] ) ) ) );
	\Nino\Locales::init( $appData );
	\Nino\Csrf::init( $appData );
	\Nino\Html::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
	$appData['./nino/locales/current'] = 'de_DE';
	// The nonce of the page's script is drawn from chance: fixed, so that two answers of the same page are the same bytes
	$appData['./nino/jstext/nonce'] = str_repeat( 'a', 32 );
	\Nino\Runtime::setSessionValue( $appData, './nino/csrf/token', str_repeat( 'c', 64 ) );

	return $appData;
}

/**
 *	One request of the site for an address, answered by the whole of the request of the kernel (\Nino\request()): the global callbacks, the
 *	route, the page. A file that the answer names is finished the way output() finishes it, so that its length, its range and the bytes to be sent
 *	are there to read
 *
 *	@param		string		$sandbox
 *	@param		string		$uri
 *	@param		array 		$server				More of $_SERVER: HTTP_RANGE, REQUEST_METHOD
 *	@param		callable|null	$prepare		Called with the app data before the request, to put the project in a state
 *
 *	@return 	array											The request, response and all - and under 'bytes' what the kernel would send, for a file
 */
function mediaGet( string $sandbox, string $uri, array $server = [], ?callable $prepare = null ): array {

	$appData = mediaBoot( $sandbox );

	if( $prepare !== null )
		$prepare( $appData );

	$request = \Nino\request( $appData, $server + [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'example.com', 'HTTPS' => 'on' ] );

	if( isset( $request['/nino/http/response']['file'] ) === true ) {

		$finalize = new ReflectionMethod( '\Nino\Http', '_finalizeResponse' );
		$finalize->invokeArgs( null, [ &$request ] );
		$stream = $request['./nino/http/stream'] ?? null;
		$request['bytes'] = null;

		if( is_array( $stream ) === true && ( $request['/nino/http/request']['rawMethod'] ?? 'GET' ) !== 'HEAD' ) {

			// What sendFile() writes, caught: the bytes the visitor gets, in the pieces the kernel sends them in
			ob_start();
			\Nino\Http::sendFile( $stream['path'], $stream['start'], $stream['length'] );
			$request['bytes'] = (string) ob_get_clean();
		}
	}

	return $request;
}

/** The answer of mediaGet() as the places a visitor reads it: status, the headers that matter and the body */
function mediaAnswer( array $request ): array {

	$response = $request['/nino/http/response'];

	return [ 'status' => $response['statusCode'], 'type' => (string) ( $response['header']['Content-Type'] ?? '' ), 'body' => (string) ( $response['body'] ?? '' ), 'header' => $response['header'], 'file' => $response['file'] ?? null ];
}

/**
 *	The router of the servers of this suite: the boot of a project of the sandbox, an account signed in (the header X-Test-User, admin by
 *	default), the real dispatcher of POST /_admin with the real token check (the header X-Test-Token: good, wrong or none) and the real
 *	multipart body read by php itself - which is why is_uploaded_file() is true here. A request that carries X-Test-Gate waits at the
 *	gate - a file that the suite makes - before it calls the dispatcher, and says it is there by a file of its own, so that two requests
 *	reach the index at the same moment without a sleep
 *
 *	@return 	string
 */
function mediaRouter(): string {

	return <<<'ROUTER'
<?php
define( 'NINO_FEATURES_DIR', (string) getenv( 'NINO_FEATURES' ) );
require getenv( 'NINO_ROOT' ). '/tests/harness.php';

$sandbox = (string) getenv( 'NINO_SANDBOX' );
$appData = [ './nino/uid' => $sandbox ];
\Nino\AppData::prepare( $appData );

foreach( [ 'path' => $sandbox, 'configpath' => $sandbox. '/private', 'contentpath' => $sandbox. '/private', 'publicpath' => $sandbox. '/public' ] as $name => $value )
	$appData['./nino/filesystem/'. $name] = $value;

$appData['./nino/test/sandbox'] = $sandbox;
\Nino\Filesystem::init( $appData );
\Nino\AppData::init( $appData );
$appData['/nino/dir'] = '';
\Nino\Locales::init( $appData );
$appData['./nino/locales/current'] = 'de_DE';
\Nino\Csrf::init( $appData );
\Nino\Html::init( $appData );
\Nino\Auth::init( $appData );
\Nino\Modules::callModules( $appData, 'init' );

$mail = (string) ( $_SERVER['HTTP_X_TEST_USER'] ?? 'admin@example.org' );
$token = (string) ( $_SERVER['HTTP_X_TEST_TOKEN'] ?? 'good' );
\Nino\Auth::loginUser( $appData, $mail, 'correct horse battery staple' );
ninoWireLive( $appData );

if( $token === 'good' )
	$_POST['_csrf'] = \Nino\Csrf::getToken( $appData );
else if( $token === 'wrong' )
	$_POST['_csrf'] = 'wrong';

if( isset( $_SERVER['HTTP_X_TEST_GATE'] ) === true ) {

	touch( $_SERVER['HTTP_X_TEST_GATE']. '.at.'. getmypid() );

	for( $wait = 0; $wait < 40000 && is_file( $_SERVER['HTTP_X_TEST_GATE'] ) === false; $wait++ )
		usleep( 250 );
}

$failure = null;
$request = [ 'REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/_admin', 'REMOTE_ADDR' => '127.0.0.1' ];

if( $token === 'good' || $token === 'wrong' )
	$request['HTTP_X_CSRF_TOKEN'] = $_POST['_csrf'];

ninoBoot( $appData );

try {
	\Nino\Http::request( $appData, $request );
	\Nino\Http::response( $appData, $request );
}
catch( \Nino\Failure $caught ) {
	$failure = $caught->getMessage();
}

header( 'Content-Type: application/json' );
echo json_encode( [ 'status' => $failure !== null ? 500 : $request['/nino/http/response']['statusCode'], 'body' => $request['/nino/http/response']['body'] ?? null, 'failure' => $failure ] );
ROUTER;
}

/**
 *	A server of php on a port of its own, one worker, answering through the router of the suite for the project of the sandbox. The limits of php for
 *	an upload are set here, so that the suite does not depend on the host's
 *
 *	@param		array 		&$site
 *	@param		array 		$ini					More of -d
 *
 *	@return 	array											[ port, process ]
 */
function mediaServer( array &$site, array $ini = [] ): array {

	global $root;

	$sandbox = ninoSandboxDir( $site );
	$router = $sandbox. '/router.php';

	if( is_file( $router ) === false )
		file_put_contents( $router, mediaRouter() );

	$probe = stream_socket_server( 'tcp://127.0.0.1:0' );
	$name = (string) stream_socket_get_name( $probe, false );
	$port = (int) substr( $name, (int) strrpos( $name, ':' ) + 1 );
	fclose( $probe );

	// OPcache off: the suite writes the index from its own process, and the server answers an include from what it compiled before for as long
	// as opcache.revalidate_freq - opcache_invalidate() of the writer reaches the cache of the writer only. Measured 15.12.: a read of the
	// server three seconds after the last write, then a write of the suite, and the next upload saw the old index (900017 bytes used of 300017)
	$command = [ PHP_BINARY, '-d', 'opcache.enable=0', '-d', 'upload_max_filesize=2M', '-d', 'post_max_size=8M', '-d', 'display_errors=0', '-d', 'memory_limit=256M' ];

	foreach( $ini as $setting )
		array_push( $command, '-d', $setting );

	array_push( $command, '-S', '127.0.0.1:'. $port, $router );

	$process = proc_open( $command, [ 1 => [ 'file', '/dev/null', 'w' ], 2 => [ 'file', '/dev/null', 'w' ] ], $pipes, $sandbox, [ 'NINO_ROOT' => $root, 'NINO_SANDBOX' => $sandbox, 'NINO_FEATURES' => NINO_FEATURES_DIR, 'PATH' => (string) getenv( 'PATH' ) ] );

	// The server is there when it takes a connection: asked until it does (a fuse of ten seconds, no verdict)
	for( $ready = 0; $ready < 200; $ready++ ) {

		$try = @stream_socket_client( 'tcp://127.0.0.1:'. $port, $errno, $errstr, 1 );

		if( is_resource( $try ) === true ) {
			fclose( $try );
			break;
		}

		usleep( 50000 );
	}

	register_shutdown_function( static function() use ( $process ): void {

		if( is_resource( $process ) === true )
			proc_terminate( $process );
	} );

	return [ $port, $process ];
}

/**
 *	One request of the panel to a server of the suite, sent whole and not yet read: a multipart post with the action, its data and - where
 *	there is one - one file part, the way the workbench's script posts it
 *
 *	@param		int				$port
 *	@param		string		$action
 *	@param		array 		$data
 *	@param		array|null	$file					[ the name the browser sends, the bytes ] for a file part
 *	@param		array 		$o						user, token (good, wrong, none), gate (the path of the gate)
 *
 *	@return 	resource
 */
function mediaSend( int $port, string $action, array $data = [], ?array $file = null, array $o = [] ) {

	$boundary = '----media'. bin2hex( random_bytes( 8 ) );
	$body = '';

	foreach( [ 'action' => $action, 'data' => json_encode( $data ) ] as $name => $value )
		$body .= '--'. $boundary. "\r\nContent-Disposition: form-data; name=\"". $name. "\"\r\n\r\n". $value. "\r\n";

	if( $file !== null )
		$body .= '--'. $boundary. "\r\nContent-Disposition: form-data; name=\"file\"; filename=\"". str_replace( [ '\\', '"' ], [ '\\\\', '%22' ], $file[0] ). "\"\r\nContent-Type: application/octet-stream\r\n\r\n". $file[1]. "\r\n";

	$body .= '--'. $boundary. "--\r\n";

	$head = "POST /_admin HTTP/1.1\r\nHost: x\r\nConnection: close\r\nContent-Type: multipart/form-data; boundary=". $boundary. "\r\nContent-Length: ". strlen( $body ). "\r\n";

	foreach( [ 'user' => 'X-Test-User', 'token' => 'X-Test-Token', 'gate' => 'X-Test-Gate' ] as $key => $header )
		if( isset( $o[$key] ) === true )
			$head .= $header. ': '. $o[$key]. "\r\n";

	$socket = stream_socket_client( 'tcp://127.0.0.1:'. $port, $errno, $errstr, 5 );
	fwrite( $socket, $head. "\r\n". $body );

	return $socket;
}

/**
 *	The answer of a request sent with mediaSend()
 *
 *	@param		resource	$socket
 *
 *	@return 	array											[ status, body (the decoded body of the answer of the dispatcher), failure ] - the status the dispatcher gave
 */
function mediaRead( $socket ): array {

	stream_set_timeout( $socket, 60 );
	$raw = (string) stream_get_contents( $socket );
	fclose( $socket );
	$answer = json_decode( (string) substr( $raw, (int) strpos( $raw, "\r\n\r\n" ) + 4 ), true );
	$body = is_array( $answer ) === true ? $answer['body'] : null;

	if( is_array( $body ) === true && is_string( $body['code'] ?? null ) === true )
		$GLOBALS['mediaCodes'][$body['code']] = true;

	return [ is_array( $answer ) === true ? (int) $answer['status'] : 0, $body, is_array( $answer ) === true ? $answer['failure'] : $raw ];
}

/** One request of the panel to a server of the suite, answered */
function mediaPost( int $port, string $action, array $data = [], ?array $file = null, array $o = [] ): array {

	return mediaRead( mediaSend( $port, $action, $data, $file, $o ) );
}

// ---------------------------------------------------------------------------------------------------------------------------------
echo "A. The manifest, the table of the types, the route\n";

$site = mediaSite( 'media' );
$sandbox = ninoSandboxDir( $site );
$manifest = \Nino\Features::manifest( $dir );

check( 'the manifest validates, is written for this kernel, and names the key, the category and the version of a new feature',
	is_array( $manifest ) === true && \Nino\Features::satisfies( (string) $manifest['nino'] ) === true && $manifest['key'] === 'media' && $manifest['category'] === 'content' && $manifest['version'] === '1.0.0' && $manifest['nino'] === '^2.0' );
check( 'it requires Basis, which its component stands on, brings no stylesheet and no script, and has no answer for the backup',
	$manifest['requires'] === [ 'basis' ] && $manifest['assets'] === [] && $manifest['answers'] === [] && isset( $manifest['components'] ) === false );
check( 'the backup carries the index and the folder of the bytes, both named in the manifest', $manifest['data'] === [ '/data/media.php', '/data/media/' ] && Media::INDEX === '/data/media.php' && Media::BYTES === '/data/media' );
check( 'the four settings have their numbers: 32 MB for a file, 250 MB in all, 300 seconds in the browser, and the types of the table',
	array_keys( $manifest['settings'] ) === [ 'types', 'maxSize', 'quota', 'cache' ]
	&& [ $manifest['settings']['maxSize']['default'], $manifest['settings']['maxSize']['unit'] ] === [ 32, 'megabytes' ] && [ $manifest['settings']['quota']['default'], $manifest['settings']['quota']['unit'] ] === [ 250, 'megabytes' ]
	&& $manifest['settings']['cache']['default'] === 300 && $manifest['settings']['types']['type'] === 'lines' && $manifest['settings']['types']['default'] === array_keys( Media::TYPES ) );
check( 'the permission of the panel is /_admin/media/manage, and Media::MAX_FOLDERS and MAX_FILES are 50 and 200', Admin::MANAGE_PERM === '/_admin/media/manage' && Admin::perm() === Admin::MANAGE_PERM && Media::MAX_FOLDERS === 50 && Media::MAX_FILES === 200 );

$route = $site['/nino/http/routes']['GET://.media/*'] ?? null;
check( 'init() registers the one route, a wildcard that is a route only while the feature is on, and the callback that answers it', $route === [ 'uri' => '/.media/*', 'feature' => 'media' ]
	&& \Nino\Callbacks::registered( $site, '/nino/http/response/GET://.media/*' ) === [ [ Media::class, 'callbackServe' ] ] );

check( 'the table has twenty rows for documents, sound and film and the one for subtitles, in this order, and no other',
	array_keys( Media::TYPES ) === [ 'pdf', 'docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp', 'txt', 'csv', 'zip', 'mp3', 'm4a', 'ogg', 'opus', 'wav', 'flac', 'aac', 'mp4', 'm4v', 'webm', 'vtt' ] && Media::TYPES['vtt'] === [ 'text/vtt', 'text/plain' ] );
check( 'nothing a browser executes, no picture and no format that only Safari plays is in it',
	array_intersect( [ 'html', 'htm', 'svg', 'xml', 'xhtml', 'js', 'mjs', 'php', 'phtml', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'mov', 'aiff', 'aif', 'md', 'exe', 'sh', 'swf', 'css', 'json' ], array_keys( Media::TYPES ) ) === [] );

// Twin: every row is the row of Files, word for word - where Files is in the project the two are held against each other
if( class_exists( '\Nino\Modules\Files\Store' ) === true ) {

	$rows = [];

	foreach( Media::TYPES as $ext => $mimes )
		if( $ext !== 'vtt' && ( \Nino\Modules\Files\Store::MIME[$ext] ?? null ) !== $mimes )
			$rows[] = $ext;

	check( 'every row of the table is the row of Files\Store::MIME for the same extension, word for word (vtt is Media\'s own)'. ( $rows === [] ? '' : ' - differs: '. implode( ', ', $rows ) ), $rows === [] );
}
else
	echo "  --  the twin check against Files\\Store::MIME did not run: the feature Files is not in this project\n";

check( 'sound and film are told by the extension, webm is film and everything else a document', array_map( [ Media::class, 'kind' ], [ 'mp3', 'm4a', 'ogg', 'opus', 'wav', 'flac', 'aac', 'mp4', 'm4v', 'webm', 'pdf', 'docx', 'txt', 'zip', 'vtt', 'csv' ] )
	=== [ 'audio', 'audio', 'audio', 'audio', 'audio', 'audio', 'audio', 'video', 'video', 'video', 'document', 'document', 'document', 'document', 'document', 'document' ] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nB. Names and the shape of the index\n";

$cleaned = [];

foreach( [
	'Preisliste 2026.PDF'				=> [ 'preisliste 2026.pdf', 'pdf' ],
	'../../etc/passwd.txt'				=> [ 'passwd.txt', 'txt' ],
	'C:\\Users\\Ada\\Menu.PDF'		=> [ 'menu.pdf', 'pdf' ],
	"a\0b.pdf"								=> [ 'ab.pdf', 'pdf' ],
	"x\r\nSet-Cookie: a=b.pdf"			=> [ 'xset-cookie: a=b.pdf', 'pdf' ],
	"a\u{202E}fdp.exe.pdf"				=> [ 'afdp.exe.pdf', 'pdf' ],
	'  Satzung  .Pdf '						=> [ 'satzung.pdf', 'pdf' ],
	'A.PDF'										=> [ 'a.pdf', 'pdf' ],
	'Größe.TXT'								=> [ 'größe.txt', 'txt' ],
	'...'											=> [ '', '' ],
	'.pdf'										=> [ '', '' ],
	'pdf'											=> [ '', '' ],
	'name.'										=> [ '', '' ],
	'name.toolongext'					=> [ '', '' ],
	''												=> [ '', '' ],
	str_repeat( 'x', 300 ). '.pdf'		=> [ str_repeat( 'x', Media::NAME_LENGTH - 4 ). '.pdf', 'pdf' ],
] as $raw => $wanted )
	$cleaned[$raw] = Media::cleanName( (string) $raw ) === $wanted;

check( 'a name is cut to the file name, in lower case, without a control character or a character that turns a text around, with the extension whole - and a name that is none is none',
	array_keys( array_filter( $cleaned, static fn( bool $same ): bool => $same === false ) ) === [] );
$tricky = [ '. .x.txt', ' . . .a.pdf', '. .a.pdf', '.  .a.pdf', "\t. .a.pdf", ".\u{200B}.a.pdf", '. . .', 'a. .pdf', 'a .pdf', '. a.pdf', '..a..pdf..', ' .pdf', '. .pdf', "x\0. .y.csv", '/. .z.txt', '\\. .z.txt', 'İ.PDF', 'ǅ.txt', str_repeat( '. ', 90 ). 'a.pdf', str_repeat( 'a', 150 ). ' .  .pdf', str_repeat( 'ä', 159 ). ' .docx', '', '.', 'a' ];
$unstable = array_values( array_filter( $tricky, static fn( string $name ): bool => Media::cleanName( Media::cleanName( $name )[0] ) !== Media::cleanName( $name ) ) );
check( 'cleaning a name twice is cleaning it once, for every one of a fixed set of tricky names: what is stored is what reads back'. ( $unstable === [] ? '' : ' - not stable: '. json_encode( $unstable ) ), $unstable === [] && Media::cleanName( '. .x.txt' ) === [ 'x.txt', 'txt' ] );
check( 'two names that differ in case only are one name', Media::cleanName( 'Preis.PDF' ) === Media::cleanName( 'preis.pdf' ) && Media::cleanName( 'PREIS.pdf' ) === Media::cleanName( 'Preis.Pdf' ) );
check( 'a name of the longest length that is cut keeps its extension and is not longer than the limit', strlen( Media::cleanName( str_repeat( 'ä', 400 ). '.docx' )[0] ) <= Media::NAME_LENGTH * 2 && str_ends_with( Media::cleanName( str_repeat( 'ä', 400 ). '.docx' )[0], '.docx' ) === true
	&& mb_strlen( Media::cleanName( str_repeat( 'ä', 400 ). '.docx' )[0], 'UTF-8' ) === Media::NAME_LENGTH );

check( 'the header of a file names it twice, in a plain form cut down to letters and digits and in the one of RFC 5987, and no character of the name can end the header',
	Media::disposition( 'Größe "x"; a=b.pdf', true ) === 'inline; filename="Gr_e _x_ a_b.pdf"; filename*=UTF-8\'\'Gr%C3%B6%C3%9Fe%20%22x%22%3B%20a%3Db.pdf'
	&& str_starts_with( Media::disposition( '', false ), 'attachment; filename="file";' ) === true && preg_match( '/[\r\n]/', Media::disposition( "a\r\nb", false ) ) !== 1 );

// What a stored index may hold: a file that the table does not allow, a type that is not the row's, a name that is not clean or an id that is none is not there
$stamp = gmdate( Media::TIME );
$good = [ 'id' => '0123456789ab', 'name' => 'a.pdf', 'title' => [ 'de_DE' => 'Preisliste', 'en_US' => '', 'x' => [ 1 ] ], 'ext' => 'pdf', 'mime' => 'application/pdf', 'size' => 5, 'sha256' => str_repeat( 'a', 64 ), 'created' => $stamp, 'modified' => $stamp ];
$stored = [
	[ 'key' => 'forms', 'name' => 'Formulare', 'files' => [
		$good,
		[ 'id' => '0123456789ac', 'name' => 'b.html', 'ext' => 'html', 'mime' => 'text/html' ] + $good,
		[ 'id' => '0123456789ad', 'mime' => 'text/html' ] + $good,
		[ 'id' => '0123456789ae', 'name' => 'B.pdf' ] + $good,
		[ 'id' => '0123456789AF' ] + $good,
		[ 'id' => '0123456789ag' ] + $good,
		[ 'id' => '0123456789ab', 'name' => 'copy.pdf' ] + $good,
		[ 'id' => '0123456789b0', 'name' => 'c.pdf', 'sha256' => 'x' ] + $good,
		[ 'id' => '0123456789b1', 'name' => 'd.pdf', 'size' => -1 ] + $good,
		[ 'id' => '0123456789b2', 'name' => 'e.pdf', 'rev' => '../x' ] + $good,
		[ 'id' => '0123456789b3', 'name' => 'f.pdf', 'rev' => 'a1b2c3d4' ] + $good,
		'not a file',
	] ],
	[ 'key' => 'Bad', 'name' => 'x', 'files' => [] ],
	[ 'key' => 'forms', 'name' => 'twice', 'files' => [] ],
	'not a folder',
	[ 'key' => 'ohne-name', 'files' => 'x' ],
];
$read = Media::fromState( $stored );
check( 'the index is read for what it has to be: a file whose extension is no row, whose type is not a type of its row, whose name is not the clean one, whose id, hash, size or revision is none, or whose id is a second one, is not there',
	count( $read ) === 2 && array_column( $read[0]['files'], 'id' ) === [ '0123456789ab', '0123456789b3' ] && $read[1]['key'] === 'ohne-name' && $read[1]['name'] === 'ohne-name' && $read[1]['files'] === [] && $read[0]['name'] === 'Formulare' );
check( 'the kind of a file is the extension\'s and is kept in the index for sound and film to be told apart, a title is a text or a map of the languages that have one', $read[0]['files'][0]['kind'] === 'document' && $read[0]['files'][0]['title'] === [ 'de_DE' => 'Preisliste' ]
	&& Media::text( [ 1 ] ) === '' && Media::text( 'x' ) === 'x' && Media::localized( [ 'en_US' => 'Price list', 'de_DE' => 'Preisliste' ], 'fr_FR', 'de_DE' ) === 'Preisliste' && Media::localized( 'x', 'de_DE', 'de_DE' ) === 'x' );
check( 'the address of a file is made of the directory the project is served from, the id and the name percent-encoded, and the bytes are where the id and the revision say',
	Media::url( $site, [ 'id' => '0123456789ab', 'name' => 'größe & preis.pdf' ] ) === '/.media/0123456789ab/gr%C3%B6%C3%9Fe%20%26%20preis.pdf'
	&& Media::bytes( $site, '0123456789ab', 'pdf' ) === \Nino\Filesystem::path( $site, '/data/media' ). '/0123456789ab.pdf' && Media::bytes( $site, '0123456789ab', 'pdf', 'a1b2c3d4' ) === \Nino\Filesystem::path( $site, '/data/media' ). '/0123456789ab-a1b2c3d4.pdf'
	&& array_filter( [ [ '../x', 'pdf', '' ], [ '0123456789ab', '../pdf', '' ], [ '0123456789ab', 'pdf', '../x' ], [ '0123456789AB', 'pdf', '' ], [ "0123456789ab\n", 'pdf', '' ] ], static fn( array $case ): bool => Media::bytes( $site, ...$case ) !== null ) === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nC. The panel: the right, the token and the folders\n";

[ $port, $server ] = mediaServer( $site );
$password = 'correct horse battery staple';
$indexFile = \Nino\Filesystem::path( $site, Media::INDEX );

// A folder to work in, made the way the panel makes it: through the dispatcher, the token and the right of an account
$made = mediaPost( $port, 'media/folder-save', [ 'folder' => 'forms', 'name' => 'Formulare', 'isNew' => true ] );
check( 'a folder is made through the real dispatcher with the token of the page, and the answer holds the folders and what they take up', $made[0] === 200 && array_column( $made[1]['folders'], 'key' ) === [ 'forms' ] && $made[1]['used'] === 0 );

// Every action of the panel, as an account sees it that may not and as a request does that has no token
$samples = [
	'media/list' => [], 'media/limits' => [], 'media/folder-save' => [ 'folder' => 'other', 'name' => 'x', 'isNew' => true ], 'media/folder-delete' => [ 'folder' => 'forms' ], 'media/folder-reorder' => [ 'order' => [ 'forms' ] ],
	'media/upload' => [ 'folder' => 'forms' ], 'media/replace' => [ 'id' => '0123456789ab' ], 'media/file-rename' => [ 'id' => '0123456789ab', 'name' => 'x.pdf' ], 'media/file-title' => [ 'id' => '0123456789ab', 'locale' => 'de_DE', 'title' => 'x' ],
	'media/file-move' => [ 'id' => '0123456789ab', 'folder' => 'forms' ], 'media/file-reorder' => [ 'folder' => 'forms', 'order' => [] ], 'media/file-delete' => [ 'id' => '0123456789ab' ],
];
check( 'the panel has these twelve actions and no other, and every one is a method of the class', array_keys( Admin::actions() ) === array_keys( $samples ) && array_filter( Admin::actions(), static fn( array $target ): bool => method_exists( $target[0], $target[1] ) === false ) === [] );

$indexBefore = (string) file_get_contents( $indexFile );
$denied = [];
$otherPanel = [];
$tokenless = [];
$wrong = [];

foreach( $samples as $action => $data ) {

	$file = in_array( $action, [ 'media/upload', 'media/replace' ], true ) === true ? [ 'x.pdf', mediaPdf() ] : null;
	$denied[$action] = mediaPost( $port, $action, $data, $file, [ 'user' => 'plain@example.org' ] )[0];
	$otherPanel[$action] = mediaPost( $port, $action, $data, $file, [ 'user' => 'gallery@example.org' ] )[0];
	$tokenless[$action] = mediaPost( $port, $action, $data, $file, [ 'token' => 'none' ] )[0];
	$wrong[$action] = mediaPost( $port, $action, $data, $file, [ 'token' => 'wrong' ] )[0];
}

check( 'an account without the right of the panel, and one that has the right of the panel of another feature, is refused with 403 at every one of the twelve actions - the upload and the replacement with their files too',
	array_unique( array_values( $denied ) ) === [ 403 ] && array_unique( array_values( $otherPanel ) ) === [ 403 ] && count( $denied ) === 12 && count( $otherPanel ) === 12 );
check( 'a request without the token of the page, or with one that is not the session\'s, is refused at every one of them, and the dispatcher says why', array_unique( array_values( $tokenless ) ) === [ 403 ] && array_unique( array_values( $wrong ) ) === [ 403 ] );
mediaFresh( $site );
check( 'none of these wrote the index, made a file or left a line in the activity log', (string) file_get_contents( $indexFile ) === $indexBefore && mediaDisk( $site ) === [] );

$listed = mediaPost( $port, 'media/list' );
check( 'with the right and the token the list answers the folders, the limits and the native language - and the largest file is what php takes, the server being set to 2 MB for an upload',
	$listed[0] === 200 && isset( $listed[1]['folders'], $listed[1]['limits']['maxBytes'] ) === true && is_string( $listed[1]['native'] ) === true && $listed[1]['limits']['maxBytes'] === 2097152 && $listed[1]['limits']['setting'] === 33554432 && $listed[1]['limits']['php'] === 2097152 );

// What a request names is held to a pattern before anything is looked up, written or made
mediaFresh( $site );
\Nino\Auth::loginUser( $site, 'admin@example.org', $password );
$refused = [];

foreach( [ 'Forms', '../forms', 'a/b', '', 'forms ', "forms\n", "fo\0rms", '9lives', [ 'forms' ], 'a--'. str_repeat( 'b', 80 ) ] as $key )
	$refused[] = mediaAdmin( $site, 'media/folder-save', [ 'folder' => $key, 'name' => 'x', 'isNew' => true ] )[0];

foreach( [ 'ffffffffffff', '../x', '0123456789ABCDEF', '0123456789a', "0123456789ab\n", [ 'x' ] ] as $id )
	$refused[] = mediaAdmin( $site, 'media/file-delete', [ 'id' => $id ] )[0];

check( 'a folder key and a file id that do not fit their pattern are refused, and nothing is written', array_unique( $refused ) === [ 400 ] && (string) file_get_contents( $indexFile ) === $indexBefore );

$long = mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'a'. str_repeat( 'b', Media::MAX_KEY ), 'name' => 'x', 'isNew' => true ] );
check( 'the key of a new folder has at most the most that a directory name can be, and says so with the number', $long[0] === 400 && $long[1]['code'] === 'media_long' && $long[1]['params'] === [ Media::MAX_KEY ] );

$retaken = mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'forms', 'name' => 'Retaken', 'isNew' => true ] );
$renamed = mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'forms', 'name' => '<b>Vordrucke</b>' ] );
$long120 = mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'umlaut', 'name' => 'a'. str_repeat( 'ä', 100 ), 'isNew' => true ] );
check( 'a folder key that is taken is refused rather than renamed; a folder is renamed without a new flag and the name stays the text it is; a name is cut on a character and stays valid text',
	$retaken[0] === 400 && $retaken[1]['code'] === 'media_taken' && $renamed[0] === 200 && Media::folder( $site, 'forms' )['name'] === '<b>Vordrucke</b>' && $long120[0] === 200
	&& mb_check_encoding( Media::folder( $site, 'umlaut' )['name'], 'UTF-8' ) === true && strlen( Media::folder( $site, 'umlaut' )['name'] ) <= Media::MAX_NAME );
$bare = mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'bare', 'name' => '  ', 'isNew' => true ] );
mediaFresh( $site );
$stored = array_column( (array) \Nino\Filesystem::getFileContent( $site, Media::INDEX, [] ), 'name', 'key' );
check( 'a folder made without a name is named by its key, in the index as it is stored and not only as it is read', $bare[0] === 200 && $stored['bare'] === 'bare' && Media::folder( $site, 'bare' )['name'] === 'bare' );

$order = mediaAdmin( $site, 'media/folder-reorder', [ 'order' => [ 'bare', 'umlaut', 'forms' ] ] );
$partial = mediaAdmin( $site, 'media/folder-reorder', [ 'order' => [ 'forms' ] ] );
$unknown = mediaAdmin( $site, 'media/folder-reorder', [ 'order' => [ 'bare', 'umlaut', 'forms', 'ghost' ] ] );
check( 'the folders are ordered by a list that names every one, and a list that leaves one out or names one that is none is refused whole and changes nothing',
	$order[0] === 200 && array_column( Media::folders( $site ), 'key' ) === [ 'bare', 'umlaut', 'forms' ] && $partial[0] === 400 && $partial[1]['code'] === 'media_folder_order' && $unknown[0] === 400 && $unknown[1]['code'] === 'media_folder'
	&& array_column( mediaFolders( $site ), 'key' ) === [ 'bare', 'umlaut', 'forms' ] );

$options = Media::folderOptions( $site, 'folder' );
check( 'the choices of a folder for the component are the empty one first - no folder - and then each folder by its key with its name, in the order of the index',
	array_keys( $options ) === [ '', 'bare', 'umlaut', 'forms' ] && $options['forms'] === '<b>Vordrucke</b>' && $options['bare'] === 'bare' && $options['']['de_DE'] === 'Kein Ordner' && $options['']['en_US'] === 'No folder' );

// The most folders there may be: a project that has more from before goes on working, only a new one is held to the number
$many = [];

for( $at = 0; $at < Media::MAX_FOLDERS; $at++ )
	$many[] = [ 'key' => 'folder-'. $at, 'name' => 'F', 'files' => [] ];

\Nino\Filesystem::putFileContent( $site, Media::INDEX, $many );
$more = mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'one-more', 'name' => 'x', 'isNew' => true ] );
$rename = mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'folder-3', 'name' => 'Renamed' ] );
check( 'there may be no more folders than the most, a refused one is not made, and a folder that is there can still be renamed', $more[0] === 400 && $more[1]['code'] === 'media_folders_full' && $more[1]['params'] === [ Media::MAX_FOLDERS ]
	&& Media::folder( $site, 'one-more' ) === null && $rename[0] === 200 && count( Media::folders( $site ) ) === Media::MAX_FOLDERS );
check( 'a folder that is none is refused where it is deleted', mediaAdmin( $site, 'media/folder-delete', [ 'folder' => 'ghost' ] )[1]['code'] === 'media_folder' );

\Nino\Filesystem::putFileContent( $site, Media::INDEX, [ [ 'key' => 'forms', 'name' => 'Formulare', 'files' => [] ] ] );
mediaFresh( $site );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nD. An upload that is taken\n";

$samples = mediaSamples();
$answers = [];

foreach( $samples as $ext => $bytes )
	$answers[$ext] = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'Sample.'. strtoupper( $ext ), $bytes ] );

check( 'a file of each of the twenty-one rows is taken, by the name it is sent under, whatever its case', array_unique( array_column( $answers, 0 ) ) === [ 200 ] && count( $answers ) === 21, );

$index = mediaByName( $site );
$wrong = [];

foreach( $samples as $ext => $bytes ) {

	$file = $index['sample.'. $ext] ?? null;

	if( $file === null || $file['ext'] !== $ext || in_array( $file['mime'], Media::TYPES[$ext], true ) === false || $file['kind'] !== Media::kind( $ext ) || $file['size'] !== strlen( $bytes ) || $file['sha256'] !== hash( 'sha256', $bytes )
		|| $file['rev'] !== '' || $file['title'] !== '' || $file['created'] !== $file['modified'] || preg_match( '/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/', $file['created'] ) !== 1 || preg_match( Media::ID_PATTERN, $file['id'] ) !== 1
		|| is_file( (string) Media::path( $site, $file ) ) === false || file_get_contents( (string) Media::path( $site, $file ) ) !== $bytes )
		$wrong[] = $ext;
}

check( 'each is in the index with the extension, a type of its row, the kind of the extension, the size and the sha-256 of its bytes, the time, and its bytes lie under its id and extension, equal to what was sent'. ( $wrong === [] ? '' : ' - wrong: '. implode( ', ', $wrong ) ), $wrong === [] );
check( 'nothing else is on the disk: no half-written file, no copy of the upload, and not one file more than the index has, and no file of the index without its bytes', mediaStray( $site ) === [ [], [] ] );
check( 'sound and film are kept as what the extension says even where finfo names the other: an m4a is audio, whatever the type of its bytes, and a webm is film',
	$index['sample.m4a']['kind'] === 'audio' && $index['sample.webm']['kind'] === 'video' && $index['sample.ogg']['kind'] === 'audio' && $index['sample.mp4']['kind'] === 'video' && $index['sample.vtt']['kind'] === 'document' );

$sizes = mediaPost( $port, 'media/list' )[1];
$total = array_sum( array_map( static fn( string $bytes ): int => strlen( $bytes ), $samples ) );
check( 'the list gives each file the address it is answered at, and the sum of what the files take up', $sizes['used'] === $total && array_column( $sizes['folders'][0]['files'], 'url', 'name' )['sample.pdf'] === '/.media/'. $index['sample.pdf']['id']. '/sample.pdf' );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nE. The address\n";

$sandbox = ninoSandboxDir( $site );
$pdfPolicy = 'sandbox';
$otherPolicy = "default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'; sandbox allow-same-origin";
$bad = [];
$headers = [];

foreach( $samples as $ext => $bytes ) {

	$file = $index['sample.'. $ext];
	$request = mediaGet( $sandbox, '/.media/'. $file['id']. '/sample.'. $ext );
	$answer = mediaAnswer( $request );
	$shown = $ext === 'pdf' || in_array( $ext, [ 'mp3', 'm4a', 'ogg', 'opus', 'wav', 'flac', 'aac', 'mp4', 'm4v', 'webm' ], true );
	$header = $answer['header'];
	$headers[$ext] = $header;

	$wanted = [
		'status'		=> $answer['status'] === 200 && $answer['body'] === '' && $answer['file'] === Media::path( $site, $file ) && $request['bytes'] === $bytes,
		'type'			=> ( $header['Content-Type'] ?? '' ) === $file['mime'],
		'disposition'	=> ( $header['Content-Disposition'] ?? '' ) === ( $shown === true ? 'inline' : 'attachment' ). '; filename="sample.'. $ext. '"; filename*=UTF-8\'\'sample.'. $ext,
		'cache'			=> ( $header['Cache-Control'] ?? '' ) === 'public, max-age=300',
		'nosniff'		=> ( $header['X-Content-Type-Options'] ?? '' ) === 'nosniff',
		'policy'		=> ( $header['Content-Security-Policy'] ?? '' ) === ( $ext === 'pdf' ? $pdfPolicy : $otherPolicy ),
		'length'		=> ( $header['Content-Length'] ?? '' ) === (string) strlen( $bytes ) && ( $header['Accept-Ranges'] ?? '' ) === 'bytes',
		'plain'			=> array_filter( $header, static fn( mixed $value ): bool => preg_match( '/[\r\n]/', (string) $value ) === 1 ) === [],
	];

	foreach( $wanted as $what => $held )
		if( $held === false )
			$bad[] = $ext. ':'. $what;
}

check( 'every type of the table is answered the same way: the file named for the kernel and its bytes sent whole, the type of the index, shown for pdf, sound and film and saved for the rest, public for 300 seconds, nosniff, and a policy of its own'. ( $bad === [] ? '' : ' - wrong: '. implode( ', ', $bad ) ), $bad === [] );
check( '...a pdf that is shown is in a sandbox, so that nothing in it runs as the website, and everything else may run nothing at all, load its own sound and film, and nothing else', $headers['pdf']['Content-Security-Policy'] === 'sandbox' && $headers['mp3']['Content-Security-Policy'] === $otherPolicy && $headers['docx']['Content-Security-Policy'] === $otherPolicy );

$saved = mediaAnswer( mediaGet( $sandbox, '/.media/'. $index['sample.pdf']['id']. '/sample.pdf?download=1' ) );
$savedMp3 = mediaAnswer( mediaGet( $sandbox, '/.media/'. $index['sample.mp3']['id']. '/sample.mp3?download=1' ) );
$other = mediaAnswer( mediaGet( $sandbox, '/.media/'. $index['sample.pdf']['id']. '/sample.pdf?download=0' ) );
check( 'with ?download=1 a file that is shown is saved, and the pdf has the policy of a file that is not shown; no other value of download is read',
	str_starts_with( $saved['header']['Content-Disposition'], 'attachment; filename="sample.pdf"' ) === true && $saved['header']['Content-Security-Policy'] === $otherPolicy && str_starts_with( $savedMp3['header']['Content-Disposition'], 'attachment;' ) === true
	&& str_starts_with( $other['header']['Content-Disposition'], 'inline;' ) === true && $saved['status'] === 200 && $other['header']['Content-Security-Policy'] === $pdfPolicy );

// A file that has bytes that are another thing than their name says in all but the first bytes: finfo takes it for a pdf, so it is one - and is as harmless as one, by its type, nosniff and the sandbox
$html = mediaPdf( 0, '<html><script>alert(1)</script></html>' );
$tricky = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'tricky.pdf', $html ] );
$trickyId = mediaByName( $site )['tricky.pdf']['id'] ?? '';
$trickyAnswer = mediaAnswer( mediaGet( $sandbox, '/.media/'. $trickyId. '/tricky.pdf' ) );
check( 'a pdf that carries html behind its first bytes is taken as the pdf finfo calls it, and answered with the type of a pdf, nosniff and the sandbox - never as a page of the website',
	$tricky[0] === 200 && $trickyAnswer['header']['Content-Type'] === 'application/pdf' && $trickyAnswer['header']['X-Content-Type-Options'] === 'nosniff' && $trickyAnswer['header']['Content-Security-Policy'] === 'sandbox' && $trickyAnswer['status'] === 200 );

\Nino\Features::saveSettings( $site, 'media', [ 'cache' => '0' ] );
$zero = mediaAnswer( mediaGet( $sandbox, '/.media/'. $index['sample.pdf']['id']. '/sample.pdf' ) );
\Nino\Features::saveSettings( $site, 'media', [ 'cache' => '3600' ] );
$hour = mediaAnswer( mediaGet( $sandbox, '/.media/'. $index['sample.pdf']['id']. '/sample.pdf' ) );
\Nino\Features::saveSettings( $site, 'media', [ 'cache' => '300' ] );
check( 'the time in the browser cache is the setting cache, from 0 up', $zero['header']['Cache-Control'] === 'public, max-age=0' && $hour['header']['Cache-Control'] === 'public, max-age=3600' );

// The setting types is for what is uploaded: a file that is there is answered whatever the setting says
mediaSet( $site, [ 'types' => [ 'txt' ] ] );
$stillThere = mediaAnswer( mediaGet( $sandbox, '/.media/'. $index['sample.pdf']['id']. '/sample.pdf' ) );
mediaSet( $site, [ 'types' => array_keys( Media::TYPES ) ] );
check( 'a file stays answered where its extension is taken out of the setting types: the setting is for what is uploaded', $stillThere['status'] === 200 && $stillThere['header']['Content-Type'] === 'application/pdf' );

// The kernel's part, held against the file this feature names: a range, the end of the file, a request for the head
$pdf = $index['sample.pdf'];
$pdfUri = '/.media/'. $pdf['id']. '/sample.pdf';
$range = mediaGet( $sandbox, $pdfUri, [ 'HTTP_RANGE' => 'bytes=10-19' ] );
$suffix = mediaGet( $sandbox, $pdfUri, [ 'HTTP_RANGE' => 'bytes=-5' ] );
$beyond = mediaGet( $sandbox, $pdfUri, [ 'HTTP_RANGE' => 'bytes=9999-' ] );
$head = mediaGet( $sandbox, $pdfUri, [ 'REQUEST_METHOD' => 'HEAD' ] );
check( 'a Range is a 206 with the Content-Range of the part and the right bytes of the file, the end of it too', $range['/nino/http/response']['statusCode'] === 206 && $range['/nino/http/response']['header']['Content-Range'] === 'bytes 10-19/'. strlen( $samples['pdf'] )
	&& $range['bytes'] === substr( $samples['pdf'], 10, 10 ) && $suffix['/nino/http/response']['statusCode'] === 206 && $suffix['bytes'] === substr( $samples['pdf'], -5 ) && $range['/nino/http/response']['header']['Content-Disposition'] === $headers['pdf']['Content-Disposition'] );
check( 'a Range that no byte satisfies is the 416 of the kernel, and a request for the head has the headers of the file and not one byte of it', $beyond['/nino/http/response']['statusCode'] === 416 && $beyond['/nino/http/response']['header']['Content-Range'] === 'bytes */'. strlen( $samples['pdf'] )
	&& $head['/nino/http/response']['statusCode'] === 200 && $head['/nino/http/response']['header']['Content-Length'] === (string) strlen( $samples['pdf'] ) && $head['bytes'] === null && $head['/nino/http/response']['header']['Content-Type'] === 'application/pdf' );

// A name with letters and signs that are no part of a path: the address is made of it percent-encoded, and the header of the file says it twice
$umlaut = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'Größe & Preis (neu).PDF', $samples['pdf'] ] );
$umlautFile = mediaByName( $site )['größe & preis (neu).pdf'] ?? [ 'id' => '', 'name' => '' ];
$umlautUrl = Media::url( $site, $umlautFile );
$umlautAnswer = mediaAnswer( mediaGet( $sandbox, $umlautUrl ) );
check( 'a name with a space, an umlaut, an ampersand and brackets is kept in lower case and answered at its address with the name in the header in both forms',
	$umlaut[0] === 200 && $umlautUrl === '/.media/'. $umlautFile['id']. '/gr%C3%B6%C3%9Fe%20%26%20preis%20%28neu%29.pdf' && $umlautAnswer['status'] === 200
	&& $umlautAnswer['header']['Content-Disposition'] === 'inline; filename="gr_e _ preis _neu_.pdf"; filename*=UTF-8\'\'gr%C3%B6%C3%9Fe%20%26%20preis%20%28neu%29.pdf' );

// Everything that is not a file is the answer for a path nothing has: the same status, the same page, the same headers, byte for byte
$gone = mediaSeed( $site, 'forms', 'gone.pdf', $samples['pdf'], 'application/pdf' );
unlink( (string) Media::path( $site, $gone ) );
$off = static function( array &$appData ): void {
	unset( $appData['/nino/http/routes']['GET://.media/*'] );
};
$nothing = [];

foreach( [
	'an id nobody has'								=> '/.media/ffffffffffff/sample.pdf',
	'the name of another file'					=> '/.media/'. $pdf['id']. '/sample.mp3',
	'the name in other letters'					=> '/.media/'. $pdf['id']. '/SAMPLE.PDF',
	'a name that is a path'						=> '/.media/'. $pdf['id']. '/..%2Fsample.pdf',
	'a path behind the name'					=> '/.media/'. $pdf['id']. '/sample.pdf/more',
	'a path behind the id'						=> '/.media/'. $pdf['id']. '/x/sample.pdf',
	'the id alone'								=> '/.media/'. $pdf['id'],
	'the id with a slash and no name'			=> '/.media/'. $pdf['id']. '/',
	'the folder alone'							=> '/.media/',
	'the name of the folder'						=> '/.media',
	'an id in capitals'							=> '/.media/'. strtoupper( $pdf['id'] ). '/sample.pdf',
	'an id that is none'						=> '/.media/..%2f..%2fetc/passwd',
	'an id with a final newline'				=> '/.media/'. $pdf['id']. '%0A/sample.pdf',
	'a name with a zero byte'					=> '/.media/'. $pdf['id']. '/sample.pdf%00.txt',
	'a file whose bytes are gone'				=> '/.media/'. $gone['id']. '/gone.pdf',
] as $what => $uri ) {

	$on = mediaAnswer( mediaGet( $sandbox, $uri ) );
	$base = mediaAnswer( mediaGet( $sandbox, $uri, [], $off ) );

	if( $on['status'] !== 404 || $on !== $base || $on['file'] !== null || str_contains( $on['body'], 'Page not found' ) === false || isset( $on['header']['Content-Disposition'] ) === true )
		$nothing[] = $what;
}

check( 'an unknown id, a name that is not the stored one, a path that is none, and a file whose bytes are gone are all the 404 page of the website - the status, the body and the headers those of a path nothing has'. ( $nothing === [] ? '' : ' - differs: '. implode( ', ', $nothing ) ), $nothing === [] );

// The route is a route only while the feature is on: off, the kernel answers
$gonePdf = mediaAnswer( mediaGet( $sandbox, $pdfUri ) );
\Nino\Features::deactivate( $site, 'media' );
$withFeatureOff = mediaAnswer( mediaGet( $sandbox, $pdfUri ) );
$stays = is_file( (string) Media::path( $site, $pdf ) );
\Nino\Features::activate( $site, 'media' );
$withFeatureOn = mediaAnswer( mediaGet( $sandbox, $pdfUri ) );
check( 'with the feature off the address is the 404 page and nothing of the file; the bytes stay and the address answers where it is on', $gonePdf['status'] === 200 && $withFeatureOff['status'] === 404 && str_contains( $withFeatureOff['body'], 'Page not found' ) === true
	&& isset( $withFeatureOff['header']['Content-Disposition'] ) === false && $stays === true && $withFeatureOn['status'] === 200 && $withFeatureOn['header']['Content-Type'] === 'application/pdf' );

// The route names its feature: where init() has run and the feature is not on in the request - the module taken out of the list - the route is none and the kernel answers
$unlisted = mediaAnswer( mediaGet( $sandbox, $pdfUri, [], static function( array &$appData ): void {
	$appData['/nino/modules'] = array_values( array_diff( $appData['/nino/modules'], [ '\\Nino\\Modules\\Media' ] ) );
} ) );
check( 'a route that names the feature is no route where the feature is not on in the request, whatever init() registered: the kernel answers with the 404 page', $unlisted['status'] === 404 && $unlisted['file'] === null && str_contains( $unlisted['body'], 'Page not found' ) === true );

// Maintenance: the address is none of the ways that stay open, so a visitor gets the page of the maintenance and an account that is signed in gets the file
$appData = mediaBoot( $sandbox );
$appData['/nino/maintenance/status'] = true;
$visit = ninoVisit( $appData, $pdfUri );
$visit['/nino/http/response'] = array_merge( $visit['/nino/http/response'], \Nino\Http::requestRoute( $appData, '/.media/'. $pdf['id']. '/sample.pdf', 'GET' ) ?? [] );
$closed = \Nino\Modules\Maintenance::_prepare( $appData, $visit );
$visitor = [ $closed, $visit['/nino/http/response']['statusCode'], isset( $visit['/nino/http/response']['file'] ) ];
\Nino\Auth::loginUser( $appData, 'admin@example.org', $password );
$visit = ninoVisit( $appData, $pdfUri );
$visit['/nino/http/response'] = array_merge( $visit['/nino/http/response'], \Nino\Http::requestRoute( $appData, '/.media/'. $pdf['id']. '/sample.pdf', 'GET' ) ?? [] );
check( 'in the maintenance mode a visitor is answered with 503 and the file is not, an account that is signed in has the file as it is', $visitor === [ true, 503, false ] && \Nino\Modules\Maintenance::_prepare( $appData, $visit ) === false && isset( $site['/nino/http/routes']['GET://.media/*']['maintenance'] ) === false );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nF. An upload that is refused, and in which order\n";

$indexFile = \Nino\Filesystem::path( $site, Media::INDEX );
$before = mediaDisk( $site );
mediaAdmin( $site, 'media/folder-delete', [ 'folder' => 'forms' ] );
mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'forms', 'name' => 'Formulare', 'isNew' => true ] );
check( 'a folder deleted takes the bytes of every file in it off the disk and leaves no file of its in the index', count( $before ) === 23 && mediaDisk( $site ) === [] && mediaStray( $site ) === [ [], [] ] );

$snapshot = static function() use ( &$site, $indexFile ): array {
	mediaFresh( $site );

	return [ (string) @file_get_contents( $indexFile ), mediaDisk( $site ) ];
};

/** Every case is one upload that is refused with its status and its code, and leaves the index and the disk as they were. The ones that fail are named */
$refused = static function( array $cases ) use ( $port, $snapshot ): array {

	$failed = [];

	foreach( $cases as $label => $case ) {

		[ $file, $status, $code ] = $case;
		$state = $snapshot();
		$answer = mediaPost( $port, 'media/upload', $case[4] ?? [ 'folder' => 'forms' ], $file, $case[5] ?? [] );

		if( $answer[0] !== $status || ( $answer[1]['code'] ?? '' ) !== $code || ( isset( $case[3] ) === true && ( $answer[1]['params'] ?? null ) !== $case[3] ) || $snapshot() !== $state )
			$failed[] = $label. ' ('. $answer[0]. ' '. ( is_array( $answer[1] ) === true ? ( $answer[1]['code'] ?? '-' ) : '-' ). ')';
	}

	return $failed;
};
$said = static fn( array $failed ): string => $failed === [] ? '' : ' - wrong: '. implode( ' | ', $failed );

$pdf = $samples['pdf'];
$allTypes = implode( ', ', Media::types( $site ) );
$jpeg = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xD9";
$markup = "<html><body><script>alert(1)</script></body></html>\n";
$svg = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

$failed = $refused( [
	'no file at all'														=> [ null, 400, 'upload_missing' ],
	'a folder that is none'												=> [ [ 'a.pdf', $pdf ], 400, 'media_folder', null, [ 'folder' => 'ghost' ] ],
	'a key that is no key'											=> [ [ 'a.pdf', $pdf ], 400, 'media_folder', null, [ 'folder' => '../forms' ] ],
	'no folder named'													=> [ [ 'a.pdf', $pdf ], 400, 'media_folder', null, [] ],
] );
check( 'a request without a file, or for a folder that is none, is refused before anything is read, and writes nothing'. $said( $failed ), $failed === [] );

$names = [ 'x.html', 'x.htm', 'x.svg', 'x.xml', 'x.php', 'x.phtml', 'x.js', 'x.css', 'x.json', 'x.exe', 'x.sh', 'x.jpg', 'x.jpeg', 'x.png', 'x.gif', 'x.webp', 'x.mov', 'x.aiff', 'x.md', 'x', 'x.', '.pdf', 'x.pdf.exe', '.htaccess', 'x.toolongextension', ' ', '....', 'x.pdf%00.html' ];
$cases = [];

foreach( $names as $name )
	$cases['the name "'. addcslashes( $name, "\0" ). '"'] = [ [ $name, $pdf ], 400, 'media_ext', [ $allTypes ] ];

$failed = $refused( $cases );
check( 'a name whose extension is no row of the table - html, svg, a script, a picture, mov, aiff, md, none at all, or too long - is refused whatever the bytes are, and says what is taken'. $said( $failed ), $failed === [] );

$failed = $refused( [
	'html named pdf'																=> [ [ 'a.pdf', $markup ], 400, 'media_type', [ 'pdf' ] ],
	'a picture named pdf'														=> [ [ 'a.pdf', $jpeg ], 400, 'media_type', [ 'pdf' ] ],
	'svg named txt'																=> [ [ 'a.txt', $svg ], 400, 'media_type', [ 'txt' ] ],
	'html named txt'																=> [ [ 'a.txt', $markup ], 400, 'media_type', [ 'txt' ] ],
	'html named vtt'																=> [ [ 'a.vtt', $markup ], 400, 'media_type', [ 'vtt' ] ],
	'html named csv'																=> [ [ 'a.csv', $markup ], 400, 'media_type', [ 'csv' ] ],
	'a script of php named csv'												=> [ [ 'a.csv', "<?php echo 1;\n" ], 400, 'media_type', [ 'csv' ] ],
	'a script of the shell named txt'											=> [ [ 'a.txt', "#!/bin/sh\necho 1\n" ], 400, 'media_type', [ 'txt' ] ],
	'a pdf named mp3'																=> [ [ 'a.mp3', $pdf ], 400, 'media_type', [ 'mp3' ] ],
	'a zip named docx'																=> [ [ 'a.docx', $samples['zip'] ], 400, 'media_type', [ 'docx' ] ],
	'a docx named xlsx'															=> [ [ 'a.xlsx', $samples['docx'] ], 400, 'media_type', [ 'xlsx' ] ],
	'nothing at all named txt'													=> [ [ 'a.txt', '' ], 400, 'media_type', [ 'txt' ] ],
	'a script with the first line of subtitles after it'				=> [ [ 'a.vtt', "<script>alert(1)</script>\nWEBVTT\n\n00:00.000 --> 00:01.000\nHello\n" ], 400, 'media_type', [ 'vtt' ] ],
] );
check( 'the bytes are judged by finfo and not by the name: html as pdf, txt, vtt or csv, a picture as pdf, svg as txt, a script as csv, one office format as another, and nothing at all - each is refused with the extension it was sent under'. $said( $failed ), $failed === [] );

// What finfo cannot tell from a harmless file is taken, and is as harmless as the file: an answer for it is pinned in E
$ok = [];

foreach( [ 'js as csv' => [ 'a.csv', "alert(1);\nvar a = 1;\n" ], 'a zip with a double extension' => [ 'a.pdf.zip', $samples['zip'] ], 'mp4 bytes named m4a' => [ 'b.m4a', $samples['mp4'] ] ] as $label => $file )
	$ok[$label] = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], $file )[0] === 200;

$kept = mediaByName( $site );
check( 'a text that is a script of the browser is no more than a text file to finfo and is taken as the file it is named; an archive with two extensions is a zip; the type of an m4a may be the one of a film, and it is audio',
	array_values( array_unique( $ok ) ) === [ true ] && $kept['a.csv']['mime'] === 'text/plain' && $kept['a.pdf.zip']['ext'] === 'zip' && $kept['b.m4a']['mime'] === 'video/mp4' && $kept['b.m4a']['kind'] === 'audio' );
mediaAdmin( $site, 'media/folder-delete', [ 'folder' => 'forms' ] );
mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'forms', 'name' => 'Formulare', 'isNew' => true ] );

// The setting types chooses among the rows and never goes beyond them
$problems = mediaSet( $site, [ 'types' => [ 'pdf', 'html', 'PNG', '.txt', 'pdf' ] ] );
$failed = $refused( [
	'docx, which the setting leaves out'		=> [ [ 'a.docx', $samples['docx'] ], 400, 'media_ext', [ 'pdf, txt' ] ],
	'html, which the setting names'			=> [ [ 'a.html', $markup ], 400, 'media_ext', [ 'pdf, txt' ] ],
	'png, which the setting names'			=> [ [ 'a.png', $jpeg ], 400, 'media_ext', [ 'pdf, txt' ] ],
] );
$taken = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'a.PDF', $pdf ] )[0];
check( 'the setting types chooses among the rows of the table, takes a dot and a capital, and cannot name a type that is none'. $said( $failed ), $problems === [] && Media::types( $site ) === [ 'pdf', 'txt' ] && $failed === [] && $taken === 200 );
mediaSet( $site, [ 'types' => array_keys( Media::TYPES ) ] );
mediaAdmin( $site, 'media/file-delete', [ 'id' => mediaByName( $site )['a.pdf']['id'] ] );

// The size: the smaller of the setting and what php takes
mediaSet( $site, [ 'maxSize' => '1' ] );
$megabyte = 1048576;
$failed = $refused( [
	'a megabyte and a byte'													=> [ [ 'big.pdf', mediaPdf( $megabyte + 1 ) ], 413, 'media_size', [ '1 MB' ] ],
	'a file over what php takes'												=> [ [ 'huge.pdf', mediaPdf( 3 * $megabyte ) ], 413, 'upload_too_large' ],
] );
$exact = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'exact.pdf', mediaPdf( $megabyte ) ] );
check( 'a file larger than the setting maxSize is refused with the limit, one of exactly that size is taken, and a file larger than php takes in a request is refused with the number of php\'s'. $said( $failed ), $failed === [] && $exact[0] === 200
	&& mediaByName( $site )['exact.pdf']['size'] === $megabyte );
mediaSet( $site, [ 'maxSize' => '32' ] );
$limits = mediaPost( $port, 'media/limits' );
mediaSet( $site, [ 'maxSize' => '1' ] );
$small = mediaPost( $port, 'media/limits' );
mediaSet( $site, [ 'maxSize' => '32' ] );
check( 'the limit the panel names is the smaller of the setting and what php takes: the 2 MB of the server where the setting is 32, the 1 MB of the setting where it is smaller, and the types, their kinds and whether finfo is there',
	$limits[0] === 200 && $limits[1]['maxBytes'] === 2 * $megabyte && $limits[1]['setting'] === 32 * $megabyte && $limits[1]['php'] === 2 * $megabyte && $small[1]['maxBytes'] === $megabyte
	&& $limits[1]['types'] === array_keys( Media::TYPES ) && $limits[1]['kinds']['webm'] === 'video' && $limits[1]['kinds']['mp3'] === 'audio' && $limits[1]['kinds']['pdf'] === 'document' && $limits[1]['finfo'] === true
	&& $limits[1]['quota'] === 250 * $megabyte && $limits[1]['used'] === $megabyte );
mediaAdmin( $site, 'media/file-delete', [ 'id' => mediaByName( $site )['exact.pdf']['id'] ] );

// A name that is taken in the folder, in any case; nothing is left of the refused upload
mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'dup.pdf', $pdf ] );
$failed = $refused( [
	'the same name'																=> [ [ 'dup.pdf', $pdf ], 400, 'media_name_taken' ],
	'the same name in capitals'										=> [ [ 'DUP.PDF', $pdf ], 400, 'media_name_taken' ],
	'the same name with a path before it'						=> [ [ '../x/Dup.Pdf', $pdf ], 400, 'media_name_taken' ],
] );
mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'second', 'name' => 'Second', 'isNew' => true ] );
$other = mediaPost( $port, 'media/upload', [ 'folder' => 'second' ], [ 'dup.pdf', $pdf ] )[0];
$twins = [ Media::folder( $site, 'forms' )['files'][0]['id'], Media::folder( $site, 'second' )['files'][0]['id'] ];
check( 'a folder has no two files of one name, whatever the letters, and a refused file leaves no bytes behind; another folder may have the name, and its file has an id of its own, made by chance and not by the name'. $said( $failed ),
	$failed === [] && $other === 200 && mediaStray( $site ) === [ [], [] ] && $twins[0] !== $twins[1] && preg_match( Media::ID_PATTERN, $twins[0] ) === 1 && preg_match( Media::ID_PATTERN, $twins[1] ) === 1 );

// The room: the quota is the sum of what the index holds, held under the lock of the index
mediaSet( $site, [ 'quota' => '1', 'maxSize' => '2' ] );
mediaAdmin( $site, 'media/folder-delete', [ 'folder' => 'second' ] );
mediaAdmin( $site, 'media/file-delete', [ 'id' => mediaByName( $site )['dup.pdf']['id'] ] );
$whole = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'whole.pdf', mediaPdf( $megabyte ) ] );
$failed = $refused( [ 'one byte more than the quota' => [ [ 'tiny.txt', "one line of text\n" ], 400, 'media_quota', [ '1 MB' ] ] ] );
check( 'files up to exactly the quota are taken and the next byte is refused, with the quota in words'. $said( $failed ), $whole[0] === 200 && $failed === [] );
mediaAdmin( $site, 'media/file-delete', [ 'id' => mediaByName( $site )['whole.pdf']['id'] ] );
$first = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'first.pdf', mediaPdf( 600000 ) ] );
$failed = $refused( [ 'a second 600 kB over a quota of 1 MB' => [ [ 'second.pdf', mediaPdf( 600000 ) ], 400, 'media_quota', [ '1 MB' ] ] ] );
mediaAdmin( $site, 'media/file-delete', [ 'id' => mediaByName( $site )['first.pdf']['id'] ] );
$later = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'second.pdf', mediaPdf( 600000 ) ] );
check( 'what a deleted file took is room to use, and what a refused file would have taken is not counted'. $said( $failed ), $first[0] === 200 && $failed === [] && $later[0] === 200 && Media::used( Media::folders( $site ) ) === 600000 );

// The order of the checks: the first that fails answers
mediaSet( $site, [ 'maxSize' => '1' ] );
$used = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'used.pdf', mediaPdf( 300000, 'used' ) ] );
$failed = $refused( [
	'the extension before the size'														=> [ [ 'big.html', mediaPdf( $megabyte + 1 ) ], 400, 'media_ext' ],
	'the size before the bytes'																=> [ [ 'big.pdf', $markup. str_repeat( ' ', $megabyte ) ], 413, 'media_size' ],
	'the bytes before the quota'																=> [ [ 'html.pdf', $markup. str_repeat( ' ', 200000 ) ], 400, 'media_type' ],
	'the name that is taken before the quota'												=> [ [ 'used.pdf', mediaPdf( 200000, 'twin' ) ], 400, 'media_name_taken' ],
	'the quota for a file that is none of the others'										=> [ [ 'over.pdf', mediaPdf( 200000 ) ], 400, 'media_quota' ],
	'the folder before the extension'														=> [ [ 'x.html', $markup ], 400, 'media_folder', null, [ 'folder' => 'ghost' ] ],
	'the right before everything'															=> [ [ 'x.html', $markup ], 403, 'not_allowed', null, [ 'folder' => 'ghost' ], [ 'user' => 'plain@example.org' ] ],
] );
check( 'the checks run in their order and the first that fails answers: the right and the token, the folder, the extension, the size, the bytes, the name, the quota'. $said( $failed ), $used[0] === 200 && $failed === [] );
mediaSet( $site, [ 'maxSize' => '32', 'quota' => '250' ] );

// A name that one pass of cleaning leaves unclean is cleaned to the end: it ends in a listed file the quota counts, never in bytes that no folder lists
mediaAdmin( $site, 'media/folder-delete', [ 'folder' => 'forms' ] );
mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'forms', 'name' => 'Formulare', 'isNew' => true ] );
mediaSet( $site, [ 'quota' => '1', 'maxSize' => '2' ] );
$odd = [];

foreach( [ '. .x.txt' => 'x.txt', ' . . .a.pdf' => 'a.pdf' ] as $sent => $kept ) {

	$answer = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ $sent, $sent === '. .x.txt' ? "one line of text\n" : mediaPdf( 300000, 'odd' ) ] );
	$odd[$sent] = $answer[0] === 200 && isset( mediaByName( $site )[$kept] ) === true;
}

$room = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'big.pdf', mediaPdf( 800000, 'big' ) ] );
check( 'a name like ". .x.txt" or " . . .a.pdf" is stored cleaned, is listed, its bytes are counted by the quota, and no bytes lie on the disk that the index does not name',
	array_values( array_unique( $odd ) ) === [ true ] && $room[0] === 400 && $room[1]['code'] === 'media_quota' && mediaStray( $site ) === [ [], [] ] && Media::used( Media::folders( $site ) ) === 300000 + strlen( "one line of text\n" ) );
mediaAdmin( $site, 'media/folder-delete', [ 'folder' => 'forms' ] );
mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'forms', 'name' => 'Formulare', 'isNew' => true ] );
mediaSet( $site, [ 'quota' => '250', 'maxSize' => '32' ] );

// A folder that holds the most files takes no more, whatever the file is
$full = [];

for( $at = 0; $at < Media::MAX_FILES; $at++ )
	$full[] = [ 'id' => sprintf( '%012x', $at + 1 ), 'name' => 'f'. $at. '.pdf', 'ext' => 'pdf', 'mime' => 'application/pdf', 'size' => 1, 'sha256' => str_repeat( 'a', 64 ), 'created' => $stamp, 'modified' => $stamp ];

\Nino\Filesystem::putFileContent( $site, Media::INDEX, [ [ 'key' => 'forms', 'name' => 'Formulare', 'files' => $full ], [ 'key' => 'second', 'name' => 'Second', 'files' => [] ] ] );
$state = $snapshot();
$failed = $refused( [
	'a good file'																				=> [ [ 'new.pdf', $pdf ], 400, 'media_files_full', [ Media::MAX_FILES ] ],
	'a file with an extension that is none'											=> [ [ 'new.html', $markup ], 400, 'media_files_full', [ Media::MAX_FILES ] ],
] );
check( 'a folder of the most files takes no more, before the file is looked at, and the number is the one the panel says'. $said( $failed ), $failed === [] && count( Media::folder( $site, 'forms' )['files'] ) === Media::MAX_FILES );
\Nino\Filesystem::putFileContent( $site, Media::INDEX, [ [ 'key' => 'forms', 'name' => 'Formulare', 'files' => [] ] ] );
mediaFresh( $site );
foreach( mediaDisk( $site ) as $name )
	unlink( \Nino\Filesystem::path( $site, Media::BYTES ). '/'. $name );

// An upload that did not come from php: the path of $_FILES is none that php made, whatever the file says - and the kinds of failure php itself reports
$sandbox = ninoSandboxDir( $site );
file_put_contents( $sandbox. '/forged.pdf', $pdf );
$forged = static function( array $file ) use ( &$site ): array {

	$_FILES = [ 'file' => $file ];
	$answer = mediaAdmin( $site, 'media/upload', [ 'folder' => 'forms' ] );
	$_FILES = [];

	return [ $answer[0], is_array( $answer[1] ) === true ? ( $answer[1]['code'] ?? '' ) : '' ];
};
$tmp = $sandbox. '/forged.pdf';
check( 'a file that php did not make from an upload is refused before its name is read, and the one that php says nothing arrived for is the sentence of the kernel: missing, partial, the server\'s own failure',
	$forged( [ 'name' => 'a.pdf', 'type' => '', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen( $pdf ) ] ) === [ 400, 'media_arrived' ]
	&& $forged( [ 'name' => 'a.html', 'type' => '', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen( $pdf ) ] ) === [ 400, 'media_arrived' ]
	&& $forged( [ 'name' => 'a.pdf', 'type' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_OK, 'size' => 0 ] ) === [ 400, 'media_arrived' ]
	&& $forged( [ 'name' => 'a.pdf', 'type' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0 ] ) === [ 400, 'upload_missing' ]
	&& $forged( [ 'name' => 'a.pdf', 'type' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_PARTIAL, 'size' => 0 ] ) === [ 400, 'upload_partial' ]
	&& $forged( [ 'name' => 'a.pdf', 'type' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_TMP_DIR, 'size' => 0 ] ) === [ 500, 'upload_server' ]
	&& $forged( [ 'name' => 'a.pdf', 'type' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_INI_SIZE, 'size' => 0 ] ) === [ 413, 'upload_too_large' ]
	&& $forged( [ 'name' => 'a.html', 'type' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_INI_SIZE, 'size' => 0 ] ) === [ 400, 'media_ext' ]
	&& mediaDisk( $site ) === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nG. A file replaced, renamed, titled, moved, ordered and deleted\n";

mediaSet( $site, [ 'quota' => '250', 'maxSize' => '32' ] );
mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'second', 'name' => 'Second', 'isNew' => true ] );

foreach( [ 'one.pdf' => $pdf, 'two.pdf' => mediaPdf( 0, 'two' ), 'three.txt' => $samples['txt'] ] as $name => $bytes )
	mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ $name, $bytes ] );

$files = mediaByName( $site );
$one = $files['one.pdf'];
$oneUri = Media::url( $site, $one );
mediaAdmin( $site, 'media/file-title', [ 'id' => $one['id'], 'locale' => 'de_DE', 'title' => 'Eins' ] );

$new = mediaPdf( 0, 'the second version' );
$replaced = mediaPost( $port, 'media/replace', [ 'id' => $one['id'] ], [ 'Anything Else.PDF', $new ] );
$after = mediaByName( $site )['one.pdf'] ?? [];
$served = mediaGet( $sandbox, $oneUri );
check( 'a file is replaced by bytes that keep its id, its name and so its address, its extension, its title, its place and its first time - and the address gives the new bytes',
	$replaced[0] === 200 && ( $after['id'] ?? '' ) === $one['id'] && $after['name'] === 'one.pdf' && $after['ext'] === 'pdf' && $after['title'] === [ 'de_DE' => 'Eins' ] && $after['created'] === $one['created'] && $after['folder'] === 'forms'
	&& array_column( Media::folder( $site, 'forms' )['files'], 'name' ) === [ 'one.pdf', 'two.pdf', 'three.txt' ] && $after['size'] === strlen( $new ) && $after['sha256'] === hash( 'sha256', $new ) && $served['bytes'] === $new );
check( '...the new bytes lie beside where the old were, under a revision, and the old are gone: one file on the disk for it, and none that the index does not name', preg_match( '/^[a-f0-9]{8}$/', $after['rev'] ) === 1 && is_file( (string) Media::path( $site, $after ) ) === true
	&& is_file( (string) Media::bytes( $site, $one['id'], 'pdf' ) ) === false && mediaStray( $site ) === [ [], [] ] && count( mediaDisk( $site ) ) === 3 );

$twice = mediaPost( $port, 'media/replace', [ 'id' => $one['id'] ], [ 'x.pdf', mediaPdf( 0, 'the third version' ) ] );
$third = mediaByName( $site )['one.pdf'];
check( 'a file replaced a second time takes a revision of its own and leaves one file', $twice[0] === 200 && $third['rev'] !== $after['rev'] && is_file( (string) Media::path( $site, $after ) ) === false && count( mediaDisk( $site ) ) === 3 && mediaStray( $site ) === [ [], [] ] );

$bytesNow = (string) file_get_contents( (string) Media::path( $site, $third ) );
$refuse = static function( array $answer, int $status, string $code ) use ( &$site, $third, $bytesNow ): bool {

	$stamp = mediaByName( $site )['one.pdf'] ?? [];

	return $answer[0] === $status && ( $answer[1]['code'] ?? '' ) === $code && $stamp === $third && (string) file_get_contents( (string) Media::path( $site, $third ) ) === $bytesNow && mediaStray( $site ) === [ [], [] ] && count( mediaDisk( $site ) ) === 3;
};
check( 'a file of another extension does not replace one - that is another file; bytes that are not what the extension says do not, a file that is none is not replaced, and nothing was left behind or changed by any of them',
	$refuse( mediaPost( $port, 'media/replace', [ 'id' => $one['id'] ], [ 'x.docx', $samples['docx'] ] ), 400, 'media_ext_changed' ) && $refuse( mediaPost( $port, 'media/replace', [ 'id' => $one['id'] ], [ 'x.pdf', $markup ] ), 400, 'media_type' )
	&& $refuse( mediaPost( $port, 'media/replace', [ 'id' => 'ffffffffffff' ], [ 'x.pdf', $pdf ] ), 400, 'media_file' ) && $refuse( mediaPost( $port, 'media/replace', [ 'id' => $one['id'] ] ), 400, 'upload_missing' )
	&& $refuse( mediaPost( $port, 'media/replace', [ 'id' => '../x' ], [ 'x.pdf', $pdf ] ), 400, 'media_file' ) );

// The room is asked for what the file takes more, not for all of it a second time
mediaSet( $site, [ 'quota' => '1', 'maxSize' => '2' ] );
mediaAdmin( $site, 'media/file-delete', [ 'id' => mediaByName( $site )['two.pdf']['id'] ] );
mediaAdmin( $site, 'media/file-delete', [ 'id' => mediaByName( $site )['three.txt']['id'] ] );
mediaPost( $port, 'media/replace', [ 'id' => $one['id'] ], [ 'x.pdf', mediaPdf( 600000 ) ] );
$bigger = mediaPost( $port, 'media/replace', [ 'id' => $one['id'] ], [ 'x.pdf', mediaPdf( 700000 ) ] );
$tooBig = mediaPost( $port, 'media/replace', [ 'id' => $one['id'] ], [ 'x.pdf', mediaPdf( $megabyte + 1 ) ] );
$more = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'more.pdf', mediaPdf( 700000 ) ] );
check( 'a replacement counts what it adds to the quota: 700 kB replacing 600 kB fits where 700 kB more would not, one that would not fit is refused with the old bytes in place and nothing beside them',
	$bigger[0] === 200 && mediaByName( $site )['one.pdf']['size'] === 700000 && $tooBig[0] === 400 && $tooBig[1]['code'] === 'media_quota' && $more[0] === 400 && $more[1]['code'] === 'media_quota' && Media::used( Media::folders( $site ) ) === 700000
	&& mediaStray( $site ) === [ [], [] ] && count( mediaDisk( $site ) ) === 1 );
mediaSet( $site, [ 'quota' => '250', 'maxSize' => '32' ] );
foreach( [ 'two.pdf' => mediaPdf( 0, 'two' ), 'three.txt' => $samples['txt'] ] as $name => $bytes )
	mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ $name, $bytes ] );
mediaAdmin( $site, 'media/file-title', [ 'id' => $one['id'], 'locale' => 'de_DE', 'title' => 'Eins' ] );

// Renamed
$files = mediaByName( $site );
$two = $files['two.pdf'];
$twoUri = Media::url( $site, $two );
$renamed = mediaAdmin( $site, 'media/file-rename', [ 'id' => $two['id'], 'name' => '../x/Neue Preisliste.PDF' ] );
$twoAfter = mediaByName( $site )['neue preisliste.pdf'] ?? [];
$oldAddress = mediaAnswer( mediaGet( $sandbox, $twoUri ) );
$newAddress = mediaAnswer( mediaGet( $sandbox, Media::url( $site, $twoAfter ) ) );
check( 'a file is renamed to the clean form of the name, keeps its id, bytes and place, has the address of the new name, and the address of the old name is the 404 page from then on',
	$renamed[0] === 200 && ( $twoAfter['id'] ?? '' ) === $two['id'] && $twoAfter['rev'] === $two['rev'] && $oldAddress['status'] === 404 && $newAddress['status'] === 200 && $newAddress['header']['Content-Disposition'] === 'inline; filename="neue preisliste.pdf"; filename*=UTF-8\'\'neue%20preisliste.pdf'
	&& array_column( Media::folder( $site, 'forms' )['files'], 'name' ) === [ 'one.pdf', 'neue preisliste.pdf', 'three.txt' ] );

$oddRename = mediaAdmin( $site, 'media/file-rename', [ 'id' => $two['id'], 'name' => ' . . .Odd Name.PDF' ] );
$oddFile = mediaByName( $site )['odd name.pdf'] ?? null;
$oddServed = $oddFile === null ? [ 'status' => 0 ] : mediaAnswer( mediaGet( $sandbox, Media::url( $site, $oddFile ) ) );
check( 'a rename to a name that one pass of cleaning leaves unclean ends in a listed file at its address, never in a file that is gone from the list', $oddRename[0] === 200 && $oddFile !== null && $oddFile['id'] === $two['id'] && $oddServed['status'] === 200 && mediaStray( $site ) === [ [], [] ] );
mediaAdmin( $site, 'media/file-rename', [ 'id' => $two['id'], 'name' => 'neue preisliste.pdf' ] );

$wrongNames = [];

foreach( [
	'a name that is taken'													=> [ $two['id'], 'one.pdf', 'media_name_taken' ],
	'a name taken in other letters'										=> [ $two['id'], 'ONE.PDF', 'media_name_taken' ],
	'another extension'													=> [ $two['id'], 'x.docx', 'media_ext_changed' ],
	'no extension'															=> [ $two['id'], 'x', 'media_name' ],
	'nothing'																	=> [ $two['id'], '', 'media_name' ],
	'an extension that is none'											=> [ $two['id'], 'x.', 'media_name' ],
	'dots'																		=> [ $two['id'], '....', 'media_name' ],
	'a file that is none'													=> [ 'ffffffffffff', 'x.pdf', 'media_file' ],
] as $what => [ $id, $name, $code ] ) {

	$answer = mediaAdmin( $site, 'media/file-rename', [ 'id' => $id, 'name' => $name ] );

	if( $answer[0] !== 400 || ( $answer[1]['code'] ?? '' ) !== $code )
		$wrongNames[] = $what. ' ('. $answer[0]. ' '. ( $answer[1]['code'] ?? '-' ). ')';
}

check( 'a rename that is refused says why - a name that is taken, in any letters, a name of another extension, a name with none, nothing, dots, a file that is none - and changes nothing'. $said( $wrongNames ), $wrongNames === [] && array_keys( mediaByName( $site ) ) === [ 'one.pdf', 'neue preisliste.pdf', 'three.txt' ] );
$same = mediaAdmin( $site, 'media/file-rename', [ 'id' => $two['id'], 'name' => 'NEUE PREISLISTE.pdf' ] );
check( 'a file may be given its own name in other letters', $same[0] === 200 && array_keys( mediaByName( $site ) ) === [ 'one.pdf', 'neue preisliste.pdf', 'three.txt' ] );

// Titled, each language of its own
$id = $two['id'];
$de = mediaAdmin( $site, 'media/file-title', [ 'id' => $id, 'locale' => 'de_DE', 'title' => 'Preisliste' ] );
$en = mediaAdmin( $site, 'media/file-title', [ 'id' => $id, 'locale' => 'en_US', 'title' => '<b>Price</b> "list" [gallery album="x"] {{x}}' ] );
$titles = mediaByName( $site )['neue preisliste.pdf']['title'];
$cut = mediaAdmin( $site, 'media/file-title', [ 'id' => $id, 'locale' => 'de_DE', 'title' => str_repeat( 'ä', 400 ) ] );
$cutTitle = mediaByName( $site )['neue preisliste.pdf']['title']['de_DE'];
$gone = mediaAdmin( $site, 'media/file-title', [ 'id' => $id, 'locale' => 'de_DE', 'title' => '' ] );
check( 'a title is kept in each language, as the text that was typed - markup, quotes and the call of a shortcode included - cut on a character, and a language is taken away by an empty one',
	$de[0] === 200 && $en[0] === 200 && $titles === [ 'de_DE' => 'Preisliste', 'en_US' => '<b>Price</b> "list" [gallery album="x"] {{x}}' ] && $cut[0] === 200 && mb_check_encoding( $cutTitle, 'UTF-8' ) === true && strlen( $cutTitle ) <= Media::MAX_TITLE
	&& $gone[0] === 200 && array_keys( (array) mediaByName( $site )['neue preisliste.pdf']['title'] ) === [ 'en_US' ] );
check( 'a language the project does not have and a file that is none are refused',
	mediaAdmin( $site, 'media/file-title', [ 'id' => $id, 'locale' => 'xx_XX', 'title' => 'x' ] )[1]['code'] === 'media_locale' && mediaAdmin( $site, 'media/file-title', [ 'id' => 'ffffffffffff', 'locale' => 'de_DE', 'title' => 'x' ] )[1]['code'] === 'media_file' );

// Moved, and ordered
$three = mediaByName( $site )['three.txt'];
$threeUri = Media::url( $site, $three );
$moved = mediaAdmin( $site, 'media/file-move', [ 'id' => $three['id'], 'folder' => 'second' ] );
$afterMove = mediaByName( $site )['three.txt'];
$movedAnswer = mediaAnswer( mediaGet( $sandbox, $threeUri ) );
check( 'a file is moved to the end of another folder and keeps its id, its name, its bytes and so its address',
	$moved[0] === 200 && $afterMove['folder'] === 'second' && $afterMove['id'] === $three['id'] && $afterMove['sha256'] === $three['sha256'] && array_column( Media::folder( $site, 'forms' )['files'], 'name' ) === [ 'one.pdf', 'neue preisliste.pdf' ]
	&& $movedAnswer['status'] === 200 && mediaStray( $site ) === [ [], [] ] );
mediaPost( $port, 'media/upload', [ 'folder' => 'second' ], [ 'four.txt', $samples['txt'] ] );
mediaPost( $port, 'media/upload', [ 'folder' => 'second' ], [ 'one.pdf', $pdf ] );
$clash = mediaAdmin( $site, 'media/file-move', [ 'id' => $one['id'], 'folder' => 'second' ] );
check( 'a move is refused for a name the target has, a folder that is none and a file that is none, and a move into the folder the file is in changes nothing',
	$clash[1]['code'] === 'media_name_taken' && mediaAdmin( $site, 'media/file-move', [ 'id' => $one['id'], 'folder' => 'ghost' ] )[1]['code'] === 'media_folder' && mediaAdmin( $site, 'media/file-move', [ 'id' => 'ffffffffffff', 'folder' => 'second' ] )[1]['code'] === 'media_file'
	&& mediaAdmin( $site, 'media/file-move', [ 'id' => $one['id'], 'folder' => 'forms' ] )[0] === 200 && mediaByName( $site )['neue preisliste.pdf']['folder'] === 'forms' && array_column( Media::folder( $site, 'forms' )['files'], 'name' ) === [ 'one.pdf', 'neue preisliste.pdf' ] );

$ids = array_column( Media::folder( $site, 'second' )['files'], 'id', 'name' );
$order = mediaAdmin( $site, 'media/file-reorder', [ 'folder' => 'second', 'order' => [ $ids['one.pdf'], $ids['four.txt'], $ids['three.txt'] ] ] );
$partial = mediaAdmin( $site, 'media/file-reorder', [ 'folder' => 'second', 'order' => [ $ids['one.pdf'] ] ] );
$alien = mediaAdmin( $site, 'media/file-reorder', [ 'folder' => 'second', 'order' => [ $ids['one.pdf'], $ids['four.txt'], $ids['three.txt'], $one['id'] ] ] );
$twice = mediaAdmin( $site, 'media/file-reorder', [ 'folder' => 'second', 'order' => [ $ids['one.pdf'], $ids['one.pdf'], $ids['four.txt'] ] ] );
check( 'the files of a folder are ordered by a list that names every one; a list that leaves one out, names one of another folder or one twice, or a folder that is none, is refused whole and changes nothing',
	$order[0] === 200 && array_column( Media::folder( $site, 'second' )['files'], 'name' ) === [ 'one.pdf', 'four.txt', 'three.txt' ] && $partial[1]['code'] === 'media_order' && $alien[1]['code'] === 'media_file' && $twice[1]['code'] === 'media_file'
	&& mediaAdmin( $site, 'media/file-reorder', [ 'folder' => 'ghost', 'order' => [] ] )[1]['code'] === 'media_folder' && array_column( mediaFolders( $site )[1]['files'], 'name' ) === [ 'one.pdf', 'four.txt', 'three.txt' ] );

// A folder that holds the most files takes none by a move
$full = [];

for( $at = 0; $at < Media::MAX_FILES; $at++ )
	$full[] = [ 'id' => sprintf( '%012x', $at + 1 ), 'name' => 'f'. $at. '.pdf', 'ext' => 'pdf', 'mime' => 'application/pdf', 'size' => 1, 'sha256' => str_repeat( 'a', 64 ), 'created' => $stamp, 'modified' => $stamp ];

$folders = mediaFolders( $site );
$folders[] = [ 'key' => 'crowded', 'name' => 'Crowded', 'files' => $full ];
\Nino\Filesystem::putFileContent( $site, Media::INDEX, $folders );
$crowded = mediaAdmin( $site, 'media/file-move', [ 'id' => $ids['four.txt'], 'folder' => 'crowded' ] );
check( 'a folder of the most files takes no file by a move either', $crowded[0] === 400 && $crowded[1]['code'] === 'media_files_full' && Media::file( $site, $ids['four.txt'] )['folder'] === 'second' );
mediaAdmin( $site, 'media/folder-delete', [ 'folder' => 'crowded' ] );

// Deleted: the bytes are gone with the file, the address is the 404 page
$delete = Media::file( $site, $ids['four.txt'] );
$deleteUri = Media::url( $site, $delete );
$bytesPath = (string) Media::path( $site, $delete );
$deleted = mediaAdmin( $site, 'media/file-delete', [ 'id' => $delete['id'] ] );
$deletedAnswer = mediaAnswer( mediaGet( $sandbox, $deleteUri ) );
check( 'a deleted file is gone from the index, its bytes are gone from the disk and its address is the 404 page; one that is none is refused',
	$deleted[0] === 200 && Media::file( $site, $delete['id'] ) === null && is_file( $bytesPath ) === false && $deletedAnswer['status'] === 404 && mediaStray( $site ) === [ [], [] ] && mediaAdmin( $site, 'media/file-delete', [ 'id' => $delete['id'] ] )[1]['code'] === 'media_file' );

$replacedFile = Media::file( $site, $one['id'] );
$replacedBytes = (string) Media::path( $site, $replacedFile );
mediaAdmin( $site, 'media/file-delete', [ 'id' => $one['id'] ] );
check( 'the bytes of a file that was replaced go with it, the revision and nothing of the first upload left', is_file( $replacedBytes ) === false && is_file( (string) Media::bytes( $site, $one['id'], 'pdf' ) ) === false && mediaStray( $site ) === [ [], [] ] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nH. The quota between two processes\n";

foreach( mediaFolders( $site ) as $folder )
	mediaAdmin( $site, 'media/folder-delete', [ 'folder' => $folder['key'] ] );

mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'forms', 'name' => 'Formulare', 'isNew' => true ] );
[ $portB, $serverB ] = mediaServer( $site );
mediaSet( $site, [ 'quota' => '1', 'maxSize' => '2' ] );

// Where the race is a race by chance it is run more often, so that it is not one that passes by chance
$times = mediaCanHold() === true ? 4 : 30;
$rounds = [];
$overfull = 0;

for( $round = 0; $round < $times; $round++ ) {

	$answers = mediaRace( $site, [
		[ $port, [ 'folder' => 'forms' ], [ 'race-a.pdf', mediaPdf( 600000, 'a'. $round ) ] ],
		[ $portB, [ 'folder' => 'forms' ], [ 'race-b.pdf', mediaPdf( 600000, 'b'. $round ) ] ],
	] );
	$statuses = array_column( $answers, 0 );
	sort( $statuses );
	$codes = array_map( static fn( array $answer ): string => (string) ( $answer[1]['code'] ?? '' ), $answers );
	$rounds[] = [ $statuses, in_array( 'media_quota', $codes, true ) ];

	if( Media::used( mediaFolders( $site ) ) > 1048576 )
		$overfull++;

	foreach( mediaFolders( $site )[0]['files'] as $file )
		mediaAdmin( $site, 'media/file-delete', [ 'id' => $file['id'] ] );
}

check( 'two uploads of 600 kB at the same moment, each in a process of its own, into a quota of 1 MB: one of them is taken and one is refused for the quota, in every round, and the files never take up more than the quota',
	array_unique( array_map( 'json_encode', $rounds ) ) === [ json_encode( [ [ 200, 400 ], true ] ) ] && $overfull === 0 );
check( 'and what the refused one put on the disk is gone', mediaStray( $site ) === [ [], [] ] && mediaDisk( $site ) === [] );

mediaSet( $site, [ 'quota' => '250' ] );
$names = [];

for( $round = 0; $round < $times; $round++ ) {

	$answers = mediaRace( $site, [
		[ $port, [ 'folder' => 'forms' ], [ 'same.pdf', mediaPdf( 0, 'a'. $round ) ] ],
		[ $portB, [ 'folder' => 'forms' ], [ 'SAME.pdf', mediaPdf( 0, 'b'. $round ) ] ],
	] );
	$statuses = array_column( $answers, 0 );
	sort( $statuses );
	$names[] = [ $statuses, count( mediaFolders( $site )[0]['files'] ), count( mediaDisk( $site ) ) ];

	foreach( mediaFolders( $site )[0]['files'] as $file )
		mediaAdmin( $site, 'media/file-delete', [ 'id' => $file['id'] ] );
}

check( 'two uploads of one name at the same moment are one file and one refusal, never two files of one name', array_unique( array_map( 'json_encode', $names ) ) === [ json_encode( [ [ 200, 400 ], 1, 1 ] ) ] );

// A folder with room for one file more
$last = [];

for( $at = 0; $at < Media::MAX_FILES - 1; $at++ )
	$last[] = [ 'id' => sprintf( '%012x', $at + 1 ), 'name' => 'f'. $at. '.pdf', 'ext' => 'pdf', 'mime' => 'application/pdf', 'size' => 1, 'sha256' => str_repeat( 'a', 64 ), 'created' => $stamp, 'modified' => $stamp ];

$rooms = [];

for( $round = 0; $round < $times; $round++ ) {

	\Nino\Filesystem::putFileContent( $site, Media::INDEX, [ [ 'key' => 'forms', 'name' => 'Formulare', 'files' => $last ] ] );
	$answers = mediaRace( $site, [
		[ $port, [ 'folder' => 'forms' ], [ 'last-a.pdf', mediaPdf( 0, 'a'. $round ) ] ],
		[ $portB, [ 'folder' => 'forms' ], [ 'last-b.pdf', mediaPdf( 0, 'b'. $round ) ] ],
	] );
	$statuses = array_column( $answers, 0 );
	sort( $statuses );
	$rooms[] = [ $statuses, count( mediaFolders( $site )[0]['files'] ) ];
	foreach( mediaDisk( $site ) as $name )
		unlink( \Nino\Filesystem::path( $site, Media::BYTES ). '/'. $name );
}

check( 'two uploads at the same moment into a folder with room for one are one file and one refusal: the room is asked under the lock', array_unique( array_map( 'json_encode', $rooms ) ) === [ json_encode( [ [ 200, 400 ], Media::MAX_FILES ] ) ] );
\Nino\Filesystem::putFileContent( $site, Media::INDEX, [ [ 'key' => 'forms', 'name' => 'Formulare', 'files' => [] ] ] );
proc_terminate( $serverB );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nI. The backup and the restore\n";

mediaSet( $site, [ 'quota' => '250', 'maxSize' => '2' ] );
$kept = [ 'a.pdf' => mediaPdf( 0, 'kept a' ), 'b.mp3' => $samples['mp3'], 'c.txt' => $samples['txt'] ];

foreach( $kept as $name => $bytes )
	mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ $name, $bytes ] );

$read = static function() use ( &$site ): array {

	mediaFresh( $site );
	$state = [ 'index' => (string) file_get_contents( \Nino\Filesystem::path( $site, Media::INDEX ) ) ];

	foreach( mediaDisk( $site ) as $name )
		$state['bytes/'. $name] = (string) file_get_contents( \Nino\Filesystem::path( $site, Media::BYTES ). '/'. $name );

	ksort( $state );

	return $state;
};
$state = $read();
$carried = array_values( \Nino\Backup::manifest( $site ) );
$inBackup = array_values( array_filter( $carried, static fn( string $name ): bool => str_starts_with( $name, 'data/media' ) ) );
$expected = [ 'data/media.php' ];

foreach( mediaByName( $site ) as $file )
	$expected[] = 'data/media/'. $file['id']. '.'. $file['ext'];

sort( $inBackup );
sort( $expected );
check( 'the backup carries the index and the bytes of every file, by the manifest of the feature', $inBackup === $expected && count( $inBackup ) === 4 );

$backup = \Nino\Modules\Backups::now( $site );

// A change after the archive: a file gone, a file new, a file renamed, a file's bytes replaced
$files = mediaByName( $site );
mediaAdmin( $site, 'media/file-delete', [ 'id' => $files['b.mp3']['id'] ] );
mediaAdmin( $site, 'media/file-rename', [ 'id' => $files['a.pdf']['id'], 'name' => 'renamed.pdf' ] );
mediaPost( $port, 'media/replace', [ 'id' => $files['c.txt']['id'] ], [ 'c.txt', "other bytes\n" ] );
mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'later.pdf', mediaPdf( 0, 'later' ) ] );
$later = mediaByName( $site )['later.pdf'];

// A restore removes a file that came after the archive only where it was written in a second before the one the restore starts its list in (a file of the same second may
// be one the snapshot holds in another state, and the next restore removes it - \Nino\Backup::sweep()). The change time cannot be put into the past, so the restore waits
// for the clock to leave the second of the newest file: no test of a value of the clock, and no fixed sleep
clearstatcache();
$newest = 0;

foreach( glob( \Nino\Filesystem::path( $site, Media::BYTES ). '/*' ) ?: [] as $path )
	$newest = max( $newest, (int) filemtime( $path ), (int) filectime( $path ) );

while( time() <= $newest )
	usleep( 20000 );

$changed = $read();

// The restore is the Backups panel's, and the right of an owner: the account that has the right of the whole workbench
ninoUser( $site, 'owner@example.org', [ '/*' ] );
$restored = ninoCall( $site, [ \Nino\Modules\Backups\Admin::class, 'apiRestore' ], [ 'date' => (string) $backup ] );
\Nino\Auth::loginUser( $site, 'admin@example.org', $password );
check( 'a backup is made and, after changes, restored: the index and the bytes of every file are what they were in the archive, byte for byte - the file that was deleted is back, the one that was replaced has its first bytes, the one that came after is gone, and the name is the first',
	is_string( $backup ) === true && $restored[0] === 200 && $changed !== $state && $read() === $state && array_keys( mediaByName( $site ) ) === [ 'a.pdf', 'b.mp3', 'c.txt' ] && mediaStray( $site ) === [ [], [] ] );
$back = mediaAnswer( mediaGet( $sandbox, Media::url( $site, mediaByName( $site )['b.mp3'] ) ) );
check( 'and the address of the file that came back answers it', $back['status'] === 200 && $back['file'] === Media::path( $site, mediaByName( $site )['b.mp3'] ) );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nJ. One line of the activity log for a deed\n";

$logged = [];
$post = static function( string $action, array $data, ?array $file = null, array $o = [] ) use ( $port, &$site, &$logged ): array {

	$before = mediaLog( $site );
	$answer = mediaPost( $port, $action, $data, $file, $o );
	$after = mediaLog( $site );
	$logged[] = [ $action. ( $answer[0] === 200 ? '' : ' (refused)' ), count( $after ) - count( $before ), $after[0] ?? '' ];

	return $answer;
};

$post( 'media/folder-save', [ 'folder' => 'logged', 'name' => 'Logged', 'isNew' => true ] );
$post( 'media/folder-save', [ 'folder' => 'other', 'name' => 'Other', 'isNew' => true ] );
$post( 'media/upload', [ 'folder' => 'logged' ], [ 'one.pdf', $samples['pdf'] ] );
$fileId = mediaByName( $site )['one.pdf']['id'];
$post( 'media/replace', [ 'id' => $fileId ], [ 'one.pdf', mediaPdf( 0, 'replaced' ) ] );
$post( 'media/file-rename', [ 'id' => $fileId, 'name' => 'two.pdf' ] );
$post( 'media/file-title', [ 'id' => $fileId, 'locale' => 'en_US', 'title' => 'The text a person typed' ] );
$post( 'media/file-move', [ 'id' => $fileId, 'folder' => 'other' ] );
$post( 'media/file-reorder', [ 'folder' => 'other', 'order' => [ $fileId ] ] );
$post( 'media/folder-reorder', [ 'order' => array_reverse( array_column( mediaFolders( $site ), 'key' ) ) ] );
$post( 'media/file-delete', [ 'id' => $fileId ] );
$post( 'media/folder-delete', [ 'folder' => 'other' ] );
$post( 'media/list', [] );
$post( 'media/limits', [] );
$post( 'media/upload', [ 'folder' => 'logged' ], [ 'one.html', $markup ] );
$post( 'media/upload', [ 'folder' => 'logged' ], [ 'one.pdf', $samples['pdf'] ], [ 'user' => 'plain@example.org' ] );
$post( 'media/upload', [ 'folder' => 'logged' ], [ 'one.pdf', $samples['pdf'] ], [ 'token' => 'none' ] );

$silentActions = [ 'media/list', 'media/limits' ];
$deeds = array_filter( $logged, static fn( array $line ): bool => str_contains( $line[0], '(refused)' ) === false && in_array( $line[0], $silentActions, true ) === false );
$silent = array_filter( $logged, static fn( array $line ): bool => str_contains( $line[0], '(refused)' ) === true || in_array( $line[0], $silentActions, true ) === true );
$lineOf = array_column( $logged, 2, 0 );

check( 'each of the eleven deeds - a folder made twice, ordered and deleted; a file uploaded, replaced, renamed, titled, moved, ordered and deleted - writes one line of the activity log, no more: the shell writes it and the feature does not write a second one',
	count( $deeds ) === 11 && array_unique( array_column( $deeds, 1 ) ) === [ 1 ] );
check( 'a read, a refusal for the extension, an account without the right and a request without the token write none', count( $silent ) === 5 && array_unique( array_column( $silent, 1 ) ) === [ 0 ] );
check( 'the line names the account, the deed, and the key of the folder or the id of the file - never a name, a title or a path',
	str_ends_with( $lineOf['media/upload'], '  Upload a file to media folder "logged"' ) === true && str_contains( $lineOf['media/upload'], 'admin@example.org' ) === true && str_ends_with( $lineOf['media/file-rename'], '  Rename media file "'. $fileId. '"' ) === true
	&& str_ends_with( $lineOf['media/file-title'], '  Change the title of media file "'. $fileId. '"' ) === true && str_contains( $lineOf['media/file-title'], 'typed' ) === false && str_ends_with( $lineOf['media/file-move'], '  Move media file "'. $fileId. '" to folder "other"' ) === true
	&& str_ends_with( $lineOf['media/folder-delete'], '  Delete media folder "other" and its files' ) === true && str_ends_with( $lineOf['media/file-delete'], '  Delete media file "'. $fileId. '"' ) === true );
check( 'the line of a read is empty and a name that is no key or id never reaches a line', Admin::log( 'media/list', [] ) === '' && Admin::log( 'media/limits', [] ) === '' && Admin::log( 'media/file-delete', [ 'id' => "x\ny" ] ) === 'Delete media file ""'
	&& Admin::log( 'media/folder-delete', [ 'folder' => [ 'a' ] ] ) === 'Delete media folder "" and its files' );

check( 'the panel is a panel of the workbench: a nav entry for a feature, an icon of one svg, the permission, two panes, the words in a folder of its own, and the number of files for the dashboard',
	Admin::nav()[0] === 'media' && str_starts_with( Admin::icon(), '<svg' ) === true && stripos( Admin::icon(), '<script' ) === false && Admin::panes() === [ 'media-list', 'media-folder' ] && Admin::summary( $site )['label'] === '/_admin/media/label/files'
	&& Admin::summary( $site )['value'] === count( mediaByName( $site ) ) && is_dir( $dir. '/text' ) === true && str_ends_with( Admin::text(), '/features/Media/text' ) === true && Media::adminPanels( $site ) === [ Admin::class ] );

// The folder of the bytes is a file: nothing can be put anywhere, which is said with a word of its own, and nothing is changed
mediaAdmin( $site, 'media/folder-delete', [ 'folder' => 'logged' ] );
mediaAdmin( $site, 'media/folder-save', [ 'folder' => 'forms', 'name' => 'Formulare', 'isNew' => true ] );
$bytesFolder = \Nino\Filesystem::path( $site, Media::BYTES );
$written = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'w1.pdf', $samples['pdf'] ] );
$namesBefore = array_keys( mediaByName( $site ) );
mediaFresh( $site );
is_dir( $bytesFolder ) === true && rename( $bytesFolder, $bytesFolder. '.moved' );
file_put_contents( $bytesFolder, 'not a folder' );
$stuck = mediaPost( $port, 'media/upload', [ 'folder' => 'forms' ], [ 'w2.pdf', $samples['pdf'] ] );
unlink( $bytesFolder );
rename( $bytesFolder. '.moved', $bytesFolder );
mediaFresh( $site );
check( 'where the bytes cannot be put in place the upload is refused with the word for it and writes no index entry', $written[0] === 200 && $stuck[0] === 500 && $stuck[1]['code'] === 'media_write' && array_keys( mediaByName( $site ) ) === $namesBefore && in_array( 'w1.pdf', $namesBefore, true ) === true && mediaStray( $site ) === [ [], [] ] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nK. A host without finfo\n";

[ $portNoFinfo, $serverNoFinfo ] = mediaServer( $site, [ 'disable_functions=finfo_open,finfo_file' ] );
$state = $snapshot();
$none = mediaPost( $portNoFinfo, 'media/upload', [ 'folder' => 'forms' ], [ 'none.pdf', $samples['pdf'] ] );
$noneHtml = mediaPost( $portNoFinfo, 'media/upload', [ 'folder' => 'forms' ], [ 'none.pdf', $markup ] );
$extFirst = mediaPost( $portNoFinfo, 'media/upload', [ 'folder' => 'forms' ], [ 'none.html', $markup ] );
$noneLimits = mediaPost( $portNoFinfo, 'media/limits' );
$listedNone = mediaPost( $portNoFinfo, 'media/list' );
proc_terminate( $serverNoFinfo );
check( 'where php has no finfo every upload is refused and the answer says so - a pdf, and html named pdf alike, never "then without looking" - and the checks before it still come first',
	$none[0] === 400 && $none[1]['code'] === 'media_finfo' && $noneHtml[0] === 400 && $noneHtml[1]['code'] === 'media_finfo' && $extFirst[1]['code'] === 'media_ext' && $snapshot() === $state );
check( 'the panel is told before a file is chosen, and the rest of the panel goes on working', $noneLimits[1]['finfo'] === false && $listedNone[0] === 200 && $limits[1]['finfo'] === true && Media::canSniff() === true );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nL. The words of the panel\n";

$de = require $dir. '/text/de_DE.php';
$en = require $dir. '/text/en_US.php';
$words = static fn( array $file ): array => array_values( array_map( static fn( string $key ): string => substr( $key, strlen( '[[/_admin/error/' ), -2 ), array_filter( array_keys( $file ), static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/error/media_' ) === true ) ) );
$seen = array_keys( array_filter( $GLOBALS['mediaCodes'], static fn( string $code ): bool => str_starts_with( $code, 'media_' ) === true, ARRAY_FILTER_USE_KEY ) );
sort( $seen );
$german = $words( $de );
$english = $words( $en );
sort( $german );
sort( $english );
check( 'the panel has a sentence in German and one in English for every code the server of the feature sent in this run, the same codes in both languages, and no sentence for a code it does not send',
	array_keys( $de ) === array_keys( $en ) || ( static function() use ( $de, $en ): bool { $a = array_keys( $de ); $b = array_keys( $en ); sort( $a ); sort( $b ); return $a === $b; } )() );
check( '...the codes sent are the codes worded: '. implode( ' ', $seen ), $seen === $german && $seen === $english );
check( 'no sentence has an empty text or a placeholder the other language does not have', array_filter( $de, static fn( string $text, string $key ): bool => $text === '' || $en[$key] === '' || substr_count( $text, '%s' ) !== substr_count( $en[$key], '%s' ), ARRAY_FILTER_USE_BOTH ) === [] );
check( 'the German says Webseite and not Website', array_filter( $de, static fn( string $text ): bool => stripos( $text, 'website' ) !== false ) === [] );

echo "\n";
ninoDone( $site );

<?php
declare(strict_types=1);

// The helpers of the suites of the package that need nothing of the kernel: copying and removing folders, and the waiting of processes for one another by files

function cfCopy( string $from, string $to, array $skip = [] ): void {

	mkdir( $to, 0755, true );

	foreach( array_diff( (array) scandir( $from ), [ '.', '..' ] ) as $name ) {

		if( in_array( $name, $skip, true ) === true )
			continue;

		if( is_dir( $from. '/'. $name ) === true )
			cfCopy( $from. '/'. $name, $to. '/'. $name, $skip );
		else
			copy( $from. '/'. $name, $to. '/'. $name );
	}
}

function cfRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	if( is_link( $folder ) === true ) {
		unlink( $folder );

		return;
	}

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? @rmdir( (string) $item->getPathname() ) : @unlink( (string) $item->getPathname() );

	@rmdir( $folder );
}

/**
 *	Wait until a file is there, or a number of seconds have gone: signal files are how the processes of the suite wait for one another, never a sleep of a length that is a guess
 */
function cfAwait( string $file, int $seconds = 30 ): bool {

	for( $waited = 0; $waited < $seconds * 1000; $waited++ ) {

		clearstatcache( true, $file );

		if( is_file( $file ) === true )
			return true;

		usleep( 1000 );
	}

	return false;
}

/**
 *	Wait until a process is idle: it sleeps - the state of the process is S, which is what a process that waits for a lock of the database is in between its tries - and has used no time of the processor over some looks one after the other. A process
 *	that is runnable and waits for the processor, or reads from the disk, is not idle. Where /proc is not there it is a short while
 */
function cfAwaitIdle( int $pid ): void {

	if( is_readable( '/proc/'. $pid. '/stat' ) === false ) {
		usleep( 1500000 );

		return;
	}

	$last = '';
	$same = 0;

	for( $looks = 0; $looks < 1200 && $same < 8; $looks++ ) {

		$fields = explode( ' ', (string) preg_replace( '/^.*\) /', '', (string) @file_get_contents( '/proc/'. $pid. '/stat' ) ) );
		$used = ( $fields[11] ?? '' ). '/'. ( $fields[12] ?? '' );
		$same = $used === $last && ( $fields[0] ?? '' ) === 'S' ? $same + 1 : 0;
		$last = $used;
		usleep( 25000 );
	}
}

/**
 *	Start a process of the suite: this file again, in a mode of its own
 *
 *	@return 	array											[ process, pipes ]
 */
function cfSpawn( string $file, array $args, array $env = [] ): array {

	$ini = [];

	foreach( array_filter( explode( ';', (string) ( $env['CF_INI'] ?? '' ) ) ) as $one )
		array_push( $ini, '-d', $one );

	$process = proc_open( array_merge( [ PHP_BINARY, '-d', 'error_reporting=-1' ], $ini, [ $file ], $args ), [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, null, $env + getenv() );

	return [ $process, $pipes ];
}

/**
 *	What a process wrote, and its end: [ output, errors, status ]
 */
function cfFinish( array $spawned ): array {

	[ $process, $pipes ] = $spawned;
	$out = (string) stream_get_contents( $pipes[1] );
	$err = (string) stream_get_contents( $pipes[2] );
	fclose( $pipes[1] );
	fclose( $pipes[2] );

	return [ $out, $err, proc_close( $process ) ];
}

/**	A statement of the database that counts itself in the made: the statements of a request are the ones made after it is set on the connection	*/
class CpCounted extends \PDOStatement {

	protected function __construct() {

		$GLOBALS['cpStatements'] = (int) ( $GLOBALS['cpStatements'] ?? 0 ) + 1;
	}
}

/**
 *	A request of a project that exists, the way the server builds it: the modules that draw a page, the routes of the project, the session of whoever is signed in
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		array 		$set
 *
 *	@return 	array
 */
function cpRequest( string $where, array $session = [], array $set = [] ): array {

	$_SESSION = $session;
	$appData = [ './nino/uid' => $where ];
	\Nino\AppData::prepare( $appData );

	// A connection of the suite waits one second for a lock another process holds, not the five of a site (Db::BUSY): what holds the file for longer than the wait holds it until it is told to let go
	$appData['./crm/db/wait'] = 1000;
	$appData['./nino/filesystem/path']				= $where;
	$appData['./nino/filesystem/configpath']	= $where. '/private';
	$appData['./nino/filesystem/contentpath']	= $where. '/private';
	$appData['./nino/filesystem/publicpath']	= $where. '/public';
	$appData['./nino/locales/current']				= $GLOBALS['cpLocale'] ?? 'de_DE';
	$appData['/nino/locales/native']					= 'de_DE';
	$appData['/nino/locales/available']				= [ 'de_DE', 'en_US' ];
	$appData['/nino/dir']											= '';
	$config																		= (array) \Nino\Filesystem::getFileContent( $appData, '/config.php', [] );
	$appData['/nino/modules']									= (array) ( $config['/nino/modules'] ?? [] );
	$appData['/nino/auth/user']								= (array) ( $config['/nino/auth/user'] ?? [] );
	$appData['/nino/features']								= (array) ( $config['/nino/features'] ?? [] );
	$appData['/nino/http/routes']							= (array) ( $config['/nino/http/routes'] ?? $appData['/nino/http/routes'] ?? [] );
	$appData['./nino/test/sandbox']						= $where;
	$appData																	= $set + $appData;

	foreach( [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Localepicker', '\\Nino\\Modules\\Navigation' ] as $module )
		if( in_array( $module, $appData['/nino/modules'], true ) === false )
			$appData['/nino/modules'][] = $module;

	\Nino\Html::init( $appData );
	\Nino\Html::addFills( $appData, [ '[[/project/website/general/url]]' => 'example.org', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'The Club', '[[/project/mail/address/envelope]]' => 'owner@example.org' ], '*' );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ): void {

		$GLOBALS['cpMails'][] = $mail;
		$mail['sent'] = true;
	} );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );

	return $appData;
}

/**
 *	One request of the site: the route, the callbacks of the response, the page drawn the way the kernel draws a body, and the work the outbox leaves for after the answer
 *
 *	@param		string		$where
 *	@param		array 		$session			Whoever is signed in; what the request leaves in it comes out
 *	@param		string		$uri
 *	@param		string		$method
 *	@param		array 		$post					What the form posts; the token of the session is added unless 'token' is false
 *	@param		array 		$o						token, files, set, locale, host
 *
 *	@return 	array											[ status, headers, body, the app data of the request ]
 */
function cpServe( string $where, array &$session, string $uri, string $method = 'GET', array $post = [], array $o = [] ): array {

	$GLOBALS['cpLocale'] = (string) ( $o['locale'] ?? 'de_DE' );
	$a = cpRequest( $where, $session, (array) ( $o['set'] ?? [] ) );
	// The statements the request makes are counted where the suite asks for it ($GLOBALS['cpCounting']): the class of the statements counts each one that is made from here on
	if( ( $GLOBALS['cpCounting'] ?? false ) === true )
		\Nino\Modules\Crm\Db::pdo( $a )->setAttribute( \PDO::ATTR_STATEMENT_CLASS, [ CpCounted::class ] );

	$_POST = $post + ( $method === 'POST' && ( $o['token'] ?? true ) !== false ? [ '_csrf' => \Nino\Csrf::getToken( $a ) ] : [] );
	$_FILES = (array) ( $o['files'] ?? [] );
	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
	$_SERVER['REQUEST_METHOD'] = $method;
	$request = ninoVisit( $a, $uri, $method, [ 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'Smoke/1.0' ] + ( isset( $o['host'] ) === true ? [ 'HTTP_HOST' => $o['host'] ] : [] ) );

	try {
		\Nino\Html::addFills( $a, \Nino\Html::bootFills( $a ), '*' );
		\Nino\Http::response( $a, $request );
		\Nino\Locales::response( $a, $request );
		\Nino\Html::addFills( $a, \Nino\Html::requestFills( $request, '' ), '*' );
		\Nino\Html::response( $a, $request );
	}
	catch( \Throwable $e ) {
		$request['/nino/http/response']['statusCode'] = 599;
		$request['/nino/http/response']['body'] = 'thrown '. get_class( $e ). ': '. $e->getMessage();
	}

	// The work after the answer: what the kernel hands out where the server cannot let the client go itself is run by the suite, and the outbox is delivered, which is what the answer of a site that finds a mail due does after it
	try {
		foreach( \Nino\Http::prepareAfter( $a, $request ) as $work )
			$work();

		\Nino\Mail::deliverQueued( $a );
	}
	catch( \Throwable $e ) {
		echo 'FAIL  - the work after the answer threw '. get_class( $e ). ': '. $e->getMessage(). "\n";
	}

	$_POST = [];
	$_FILES = [];
	$session = $_SESSION;

	return [ (int) $request['/nino/http/response']['statusCode'], (array) ( $request['/nino/http/response']['header'] ?? [] ), $request['/nino/http/response']['body'] ?? null, $a ];
}

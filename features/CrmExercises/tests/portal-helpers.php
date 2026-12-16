<?php
declare(strict_types=1);

// The helpers of the suite of the portal page of the exercises that need the kernel, which the suite has loaded before it requires this file: the sandboxes, the requests of the site, the clients, the exercises, the plans and the accounts of the clients

function peCopy( string $from, string $to, array $skip = [] ): void {

	mkdir( $to, 0755, true );

	foreach( array_diff( (array) scandir( $from ), [ '.', '..' ] ) as $name ) {

		if( in_array( $name, $skip, true ) === true )
			continue;

		if( is_dir( $from. '/'. $name ) === true )
			peCopy( $from. '/'. $name, $to. '/'. $name, $skip );
		else
			copy( $from. '/'. $name, $to. '/'. $name );
	}
}

function peRemove( string $folder ): void {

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
 *	A request of a project that exists, the way the server builds it: the modules that draw a page, the routes of the project, the session of whoever is signed in
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		array 		$set					What the request has before its modules start
 *
 *	@return 	array
 */
function peRequest( string $where, array $session = [], array $set = [] ): array {

	$_SESSION = $session;
	$appData = [ './nino/uid' => $where ];
	\Nino\AppData::prepare( $appData );

	// A connection of the suite waits one second for a lock another process holds, not the five of a site (Db::BUSY): what holds the file for longer than the wait holds it until it is told to let go
	$appData['./crm/db/wait'] = 1000;
	$appData['./nino/filesystem/path']				= $where;
	$appData['./nino/filesystem/configpath']	= $where. '/private';
	$appData['./nino/filesystem/contentpath']	= $where. '/private';
	$appData['./nino/filesystem/publicpath']	= $where. '/public';
	$appData['./nino/locales/current']				= $GLOBALS['peLocale'] ?? 'de_DE';
	$appData['/nino/locales/native']					= 'de_DE';
	$appData['/nino/locales/available']				= [ 'de_DE', 'en_US' ];
	$appData['/nino/dir']											= '';
	$config																		= (array) \Nino\Filesystem::getFileContent( $appData, '/config.php', [] );
	$appData['/nino/modules']									= (array) ( $config['/nino/modules'] ?? [] );
	$appData['/nino/auth/user']								= (array) ( $config['/nino/auth/user'] ?? [] );
	$appData['/nino/features']								= (array) ( $config['/nino/features'] ?? [] );
	$appData['/nino/http/routes']							= (array) ( $config['/nino/http/routes'] ?? $appData['/nino/http/routes'] ?? [] );
	$appData['/nino/maintenance/status']			= $config['/nino/maintenance/status'] ?? false;
	$appData['./nino/test/sandbox']						= $where;
	$appData																	= $set + ( $GLOBALS['peSet'] ?? [] ) + $appData;

	foreach( array_merge( [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Localepicker', '\\Nino\\Modules\\Navigation' ], (array) ( $GLOBALS['peModules'] ?? [] ) ) as $module )
		if( in_array( $module, $appData['/nino/modules'], true ) === false )
			$appData['/nino/modules'][] = $module;

	\Nino\Html::init( $appData );
	\Nino\Html::addFills( $appData, [ '[[/project/website/general/url]]' => 'example.org/club', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'The Club', '[[/project/mail/address/envelope]]' => 'owner@example.org' ], '*' );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );

	// The switch of the maintenance page, as the module registers it, ahead of the callbacks of the features - but it throws where the module would end the request, so that a page that is shut is a failed check and no end of the suite
	if( ( $GLOBALS['peMaintenance'] ?? false ) === true )
		\Nino\Callbacks::registerCallback( $appData, '/nino/http/response', static function( array &$appData, array &$request ): void {

			if( \Nino\Modules\Maintenance::_prepare( $appData, $request ) === true )
				throw new \RuntimeException( 'the maintenance page' );
		}, 1 );

	\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ): void {

		$GLOBALS['peMails'][] = $mail;
		$mail['sent'] = true;
	} );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );

	return $appData;
}

/**
 *	One request of the site, all of it: the route, the callbacks of the response, the page drawn - what \Nino\request() does for the server
 *
 *	@param		string		$where
 *	@param		array 		$session			Whoever is signed in; what the request leaves in it comes out
 *	@param		string		$uri
 *	@param		string		$method
 *	@param		array 		$post					What the form posts; the token of the session is added unless 'token' is false
 *	@param		array 		$o						token (false for none, a text for a wrong one), locale, set (what the request has before its modules start), hook (a function the request is given once its modules have started), ip
 *
 *	@return 	array											[ status, headers, body, the app data of the request ]
 */
function peServe( string $where, array &$session, string $uri, string $method = 'GET', array $post = [], array $o = [] ): array {

	$GLOBALS['peLocale'] = (string) ( $o['locale'] ?? 'de_DE' );
	$a = peRequest( $where, $session, (array) ( $o['set'] ?? $GLOBALS['peSet'] ?? [] ) );

	if( isset( $o['hook'] ) === true )
		( $o['hook'] )( $a );

	$query = (string) parse_url( $uri, PHP_URL_QUERY );
	$_GET = [];
	parse_str( $query, $_GET );
	$token = array_key_exists( 'token', $o ) === true ? $o['token'] : true;
	$_POST = $post + ( $method === 'POST' && $token !== false ? [ '_csrf' => $token === true ? \Nino\Csrf::getToken( $a ) : (string) $token ] : [] );
	$_FILES = [];
	$ip = (string) ( $o['ip'] ?? '127.0.0.1' );
	$_SERVER['REMOTE_ADDR'] = $ip;
	$_SERVER['REQUEST_METHOD'] = $method;
	$_SERVER['HTTP_USER_AGENT'] = 'Smoke/1.0';

	try {
		$request = \Nino\request( $a, (array) ( $o['server'] ?? [] ) + [ 'REQUEST_METHOD' => $method, 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => $ip, 'HTTP_USER_AGENT' => 'Smoke/1.0' ] );
	}
	catch( \Throwable $e ) {
		$request = [ '/nino/http/response' => [ 'statusCode' => 599, 'body' => 'thrown '. get_class( $e ). ': '. $e->getMessage(), 'header' => [] ] ];
	}

	$_POST = [];
	$_GET = [];
	$_FILES = [];
	$session = $_SESSION;

	return [ (int) $request['/nino/http/response']['statusCode'], (array) ( $request['/nino/http/response']['header'] ?? [] ), $request['/nino/http/response']['body'] ?? null, $a, (array) $request['/nino/http/response'] ];
}

/**
 *	What a response says that two answers of "the same" have to say alike: the status, the body, the headers and the file - without the headers the kernel adds by the clock or by the request (the nonce of the policy)
 *
 *	@param		array 		$r						As peServe() answers
 *
 *	@return 	string
 */
function peSame( array $r ): string {

	$header = $r[1];
	ksort( $header );
	unset( $header['Date'], $header['Last-Modified'] );
	$header = preg_replace( '~nonce-[0-9a-f]+~', 'nonce-', $header );

	return json_encode( [ $r[0], $header, $r[2], $r[4]['file'] ?? null ] );
}

/**
 *	A project with the features on, in order, and the accounts of the suite
 *
 *	@return 	array											[ the directory of the project, the app data of the owner ]
 */
function peWorld( string $name, array $only ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['peSandboxes'][] = ninoSandboxDir( $project );

	foreach( $only as $key ) {
		$done = \Nino\Features::activate( $project, $key );

		if( $done !== true )
			fwrite( STDERR, 'activating '. $key. ': '. ( is_string( $done ) === true ? $done : 'refused' ). "\n" );
	}

	$where = ninoSandboxDir( $project );
	$a = peRequest( $where );
	\Nino\Auth::insertUser( $a, 'admin@example.org', 'admin password', [ '/*' ] );
	ninoWarnings();

	return [ $where, $a ];
}

/**
 *	The session of the owner
 */
function peOwner( string $where ): array {

	$a = peRequest( $where );
	\Nino\Auth::loginUser( $a, 'admin@example.org', 'admin password' );

	return $_SESSION;
}

/**
 *	One post to the endpoint of the CRM, as the owner's page makes it
 *
 *	@return 	array											The body of the answer; [] where it is no 200
 */
function peBody( string $where, array $session, string $action, mixed $data = [] ): array {

	$a = peRequest( $where, $session );
	$_SESSION = $session;
	$request = ninoVisit( $a, '/crm/api', 'POST', [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => \Nino\Csrf::getToken( $a ) ] );
	$request['/nino/http/request']['body'] = json_encode( [ 'action' => $action, 'data' => $data ] );
	\Nino\Http::response( $a, $request );
	$body = $request['/nino/http/response']['body'] ?? null;
	\Nino\Modules\Crm\Db::close( $a );

	return (int) $request['/nino/http/response']['statusCode'] === 200 && is_array( $body ) === true ? $body : [];
}

/**
 *	A piece of work in a request of its own, the connection of the core let go afterwards
 *
 *	@param		string		$where
 *	@param		callable	$work					( array &$appData ): mixed
 *
 *	@return 	mixed
 */
function peTx( string $where, callable $work ): mixed {

	$a = peRequest( $where );

	try {
		return $work( $a );
	}
	finally {
		\Nino\Modules\Crm\Db::close( $a );
	}
}

/**
 *	Rows of the database of the CRM, in a request of their own
 */
function peRows( string $where, string $sql, array $params = [] ): array {

	return peTx( $where, static fn( array &$a ): array => \Nino\Modules\Crm\Db::rows( $a, $sql, $params ) );
}

/**
 *	One statement on the database of the CRM, in a request of its own
 *
 *	@return 	int												The rows it changed
 */
function peRun( string $where, string $sql, array $params = [] ): int {

	return (int) peTx( $where, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, $sql, $params ) );
}

/**
 *	One exercise made through the endpoint with the short name it is to have
 */
function peExercise( string $where, array $session, string $uri, string $title, string $description = '', bool $hidden = false ): bool {

	$a = peRequest( $where, $session );
	$made = \Nino\Elements::insertElement( $a, '/crm-exercises/'. $uri, [ 'title' => $title, 'description' => $description, 'hidden' => $hidden ], 'de_DE' );

	return is_array( $made );
}

/**
 *	A client made through the endpoint
 *
 *	@return 	array											As the endpoint has it: id and number
 */
function peClient( string $where, array $session, string $name ): array {

	return (array) ( peBody( $where, $session, 'crm-clients/save', [ 'name' => $name, 'street' => 'Weg 1', 'zip' => '12345', 'city' => 'Berlin', 'country' => 'DE' ] )['client'] ?? [] );
}

/**
 *	Assignments added to the plan of a client at its end, one for each name; then the fields of each one saved
 *
 *	@param		array 		$items				A list of [ exercise, fields ] - the fields as item-save takes them beyond the exercise
 *
 *	@return 	array											The ids of the assignments in the order of the list
 */
function pePlan( string $where, array $session, int $client, array $items ): array {

	$ids = [];

	foreach( $items as [ $exercise, $fields ] ) {

		$plan = peBody( $where, $session, 'crm-exercises/plan', [ 'client' => $client ] );
		$added = peBody( $where, $session, 'crm-exercises/item-add', [ 'client' => $client, 'was' => (string) ( $plan['plan']['changed'] ?? '' ), 'exercises' => [ $exercise ] ] );
		$last = (array) ( $added['items'] ?? [] );
		$id = (int) ( end( $last )['id'] ?? 0 );
		$ids[] = $id;

		if( $fields !== [] )
			peBody( $where, $session, 'crm-exercises/item-save', $fields + [ 'client' => $client, 'was' => (string) ( $added['plan']['changed'] ?? '' ), 'id' => $id, 'text' => '', 'day' => '', 'rhythm' => 'once', 'times' => 0, 'mode' => 'check' ] );
	}

	return $ids;
}

/**
 *	A member of the group of a client who signs in as a member does: a link is mailed, the page it opens asks, the button of that page signs in
 *
 *	@return 	array											The account with its session under 'session'
 */
function peMember( string $where, string $name, string $group ): array {

	$GLOBALS['peMails'] = [];
	$a = peRequest( $where );
	$account = \Nino\Modules\Members::add( $a, $name. '@example.org', ucfirst( $name ), $group );
	\Nino\Modules\Members::link( $a, $account, 'login' );
	$body = (string) ( $GLOBALS['peMails'][0]['body'] ?? '' );

	if( preg_match( '~href="https://example\.org/club/\.members/login\?t=([A-Za-z0-9_-]+)"~', $body, $found ) !== 1 )
		return $account + [ 'session' => [] ];

	$session = [];
	peServe( $where, $session, '/.members/login?t='. $found[1] );
	peServe( $where, $session, '/.members/confirm', 'POST', [ 'token' => $found[1] ] );

	return $account + [ 'session' => $session ];
}

/**
 *	One action of the endpoint with a file part, the way the page of the library posts the chunk of an upload
 *
 *	@return 	array											[ status, body ]
 */
function pePost( string $where, array $session, string $action, array $data, string $chunk ): array {

	$a = peRequest( $where, $session );
	$request = ninoVisit( $a, '/crm/api', 'POST', [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'multipart/form-data; boundary=suite', 'HTTP_X_CSRF_TOKEN' => \Nino\Csrf::getToken( $a ) ] );
	$path = $where. '/chunk-'. bin2hex( random_bytes( 4 ) );
	file_put_contents( $path, $chunk );
	$_POST = [ 'action' => $action, 'data' => json_encode( $data ) ];
	$_FILES = [ 'chunk' => [ 'name' => 'blob', 'type' => 'application/octet-stream', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => strlen( $chunk ) ] ];

	try {
		\Nino\Http::response( $a, $request );
	}
	finally {
		$_POST = [];
		$_FILES = [];
		\Nino\Modules\Crm\Db::close( $a );
	}

	$body = $request['/nino/http/response']['body'] ?? null;

	return [ (int) $request['/nino/http/response']['statusCode'], is_array( $body ) === true ? (array) json_decode( (string) json_encode( $body ), true ) : $body ];
}

/**
 *	A file uploaded to an exercise as a medium, in one chunk
 *
 *	@return 	array											The medium as the owner is told of it; [] where the upload did not finish
 */
function peMedium( string $where, array $session, string $exercise, string $name, string $bytes, string $label = '' ): array {

	[ $status, $body ] = pePost( $where, $session, 'crm-exercises/media-upload', [ 'exercise' => $exercise, 'name' => $name, 'size' => strlen( $bytes ), 'upload' => '', 'index' => 0, 'count' => 1 ] + ( $label === '' ? [] : [ 'label' => $label ] ), $bytes );

	return $status === 200 && is_array( $body['media'] ?? null ) === true ? $body['media'] : [];
}

/**
 *	The statements a request runs on the database of the CRM: the statement class of the connection counts every one that is executed
 */
final class PeCounting extends \PDOStatement {

	public static int $count = 0;

	protected function __construct() {
	}

	public function execute( ?array $params = null ): bool {

		self::$count++;

		return parent::execute( $params );
	}
}

/**
 *	A second process that holds the write lock of the database of the CRM - BEGIN EXCLUSIVE - until it is told to let go
 *
 *	@return 	array											The process, its pipes and what it said
 */
function peLock( string $where ): array {

	$code = '$p = new PDO( "sqlite:". getenv( "PE_DB" ) ); $p->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION ); $p->exec( "BEGIN EXCLUSIVE" ); echo "locked\n"; fflush( STDOUT ); fgets( STDIN ); $p->exec( "ROLLBACK" ); echo "free\n";';
	$process = proc_open( [ PHP_BINARY, '-r', $code ], [ [ 'pipe', 'r' ], [ 'pipe', 'w' ], [ 'file', '/dev/null', 'w' ] ], $pipes, null, [ 'PE_DB' => $where. '/private/data/crm.sqlite' ] );

	return [ $process, $pipes, trim( (string) fgets( $pipes[1] ) ) ];
}

/**
 *	Let the lock go
 *
 *	@return 	string										free
 */
function peUnlock( array $lock ): string {

	fwrite( $lock[1][0], "go\n" );
	$line = trim( (string) fgets( $lock[1][1] ) );
	proc_close( $lock[0] );

	return $line;
}

<?php
declare(strict_types=1);

// The helpers of the suite of the portal pages that need the kernel, which the suite has loaded before it requires this file: the sandboxes, the requests of the site, the clients, the dates and the accounts of the customers

function pdCopy( string $from, string $to, array $skip = [] ): void {

	mkdir( $to, 0755, true );

	foreach( array_diff( (array) scandir( $from ), [ '.', '..' ] ) as $name ) {

		if( in_array( $name, $skip, true ) === true )
			continue;

		if( is_dir( $from. '/'. $name ) === true )
			pdCopy( $from. '/'. $name, $to. '/'. $name, $skip );
		else
			copy( $from. '/'. $name, $to. '/'. $name );
	}
}

function pdRemove( string $folder ): void {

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
function pdRequest( string $where, array $session = [], array $set = [] ): array {

	$_SESSION = $session;
	$appData = [ './nino/uid' => $where ];
	\Nino\AppData::prepare( $appData );
	$appData['./nino/filesystem/path']				= $where;
	$appData['./nino/filesystem/configpath']	= $where. '/private';
	$appData['./nino/filesystem/contentpath']	= $where. '/private';
	$appData['./nino/filesystem/publicpath']	= $where. '/public';
	$appData['./nino/locales/current']				= $GLOBALS['pdLocale'] ?? 'de_DE';
	$appData['/nino/locales/native']					= 'de_DE';
	$appData['/nino/locales/available']				= [ 'de_DE', 'en_US' ];
	$appData['/nino/dir']											= '';
	$config																		= (array) \Nino\Filesystem::getFileContent( $appData, '/config.php', [] );
	$appData['/nino/modules']									= (array) ( $config['/nino/modules'] ?? [] );
	$appData['/nino/auth/user']								= (array) ( $config['/nino/auth/user'] ?? [] );
	$appData['/nino/features']								= (array) ( $config['/nino/features'] ?? [] );
	$appData['/nino/http/routes']							= (array) ( $config['/nino/http/routes'] ?? $appData['/nino/http/routes'] ?? [] );
	$appData['./nino/test/sandbox']						= $where;
	$appData																	= $set + ( $GLOBALS['pdSet'] ?? [] ) + $appData;

	foreach( [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Localepicker', '\\Nino\\Modules\\Navigation' ] as $module )
		if( in_array( $module, $appData['/nino/modules'], true ) === false )
			$appData['/nino/modules'][] = $module;

	\Nino\Html::init( $appData );
	\Nino\Html::addFills( $appData, [ '[[/project/website/general/url]]' => 'example.org/club', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'The Club', '[[/project/mail/address/envelope]]' => 'owner@example.org' ], '*' );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ): void {

		$GLOBALS['pdMails'][] = $mail;
		$mail['sent'] = true;
	} );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );

	return $appData;
}

/**
 *	One request of the site: the route, the callbacks of the response, the page drawn the way the kernel draws a body
 *
 *	@param		string		$where
 *	@param		array 		$session			Whoever is signed in; what the request leaves in it comes out
 *	@param		string		$uri
 *	@param		string		$method
 *	@param		array 		$post					What the form posts; the token of the session is added unless 'token' is false
 *	@param		array 		$o						token, locale, set (what the request has before its modules start), hook (a function the request is given once its modules have started)
 *
 *	@return 	array											[ status, headers, body, the app data of the request ]
 */
function pdServe( string $where, array &$session, string $uri, string $method = 'GET', array $post = [], array $o = [] ): array {

	$GLOBALS['pdLocale'] = (string) ( $o['locale'] ?? 'de_DE' );
	$a = pdRequest( $where, $session, (array) ( $o['set'] ?? $GLOBALS['pdSet'] ?? [] ) );

	if( isset( $o['hook'] ) === true )
		( $o['hook'] )( $a );

	// The query a server hands to the script
	$query = (string) parse_url( $uri, PHP_URL_QUERY );
	$_GET = [];
	parse_str( $query, $_GET );
	$_POST = $post + ( $method === 'POST' && ( $o['token'] ?? true ) !== false ? [ '_csrf' => \Nino\Csrf::getToken( $a ) ] : [] );
	$_FILES = [];
	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
	$_SERVER['REQUEST_METHOD'] = $method;
	$request = ninoVisit( $a, $uri, $method, [ 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'Smoke/1.0' ] );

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

	$_POST = [];
	$_GET = [];
	$_FILES = [];
	$session = $_SESSION;

	return [ (int) $request['/nino/http/response']['statusCode'], (array) ( $request['/nino/http/response']['header'] ?? [] ), $request['/nino/http/response']['body'] ?? null, $a ];
}

/**
 *	A project with the features on, in order, and the accounts of the suite
 *
 *	@return 	array											[ the directory of the project, the app data of the owner ]
 */
function pdWorld( string $name, array $only ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['pdSandboxes'][] = ninoSandboxDir( $project );

	foreach( $only as $key ) {
		$done = \Nino\Features::activate( $project, $key );

		if( $done !== true )
			fwrite( STDERR, 'activating '. $key. ': '. ( is_string( $done ) === true ? $done : 'refused' ). "\n" );
	}

	$where = ninoSandboxDir( $project );
	$a = pdRequest( $where );
	\Nino\Auth::insertUser( $a, 'admin@example.org', 'admin password', [ '/*' ] );
	ninoWarnings();

	return [ $where, $a ];
}

/**
 *	The session of the owner
 */
function pdOwner( string $where ): array {

	$a = pdRequest( $where );
	\Nino\Auth::loginUser( $a, 'admin@example.org', 'admin password' );

	return $_SESSION;
}

/**
 *	One post to the endpoint of the CRM, as the owner's page makes it
 *
 *	@return 	array											The body of the answer; [] where it is no 200
 */
function pdBody( string $where, array $session, string $action, mixed $data = [] ): array {

	$a = pdRequest( $where, $session );
	$_SESSION = $session;
	$request = ninoVisit( $a, '/crm/api', 'POST', [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => \Nino\Csrf::getToken( $a ) ] );
	$request['/nino/http/request']['body'] = json_encode( [ 'action' => $action, 'data' => $data ] );
	\Nino\Http::response( $a, $request );
	$body = $request['/nino/http/response']['body'] ?? null;

	return (int) $request['/nino/http/response']['statusCode'] === 200 && is_array( $body ) === true ? $body : [];
}

/**
 *	An element of Events and, where the group is a client's, the row of the package that names the client
 */
function pdMake( string $where, string $name, array $fields, bool $row = true ): void {

	$a = pdRequest( $where );
	$made = \Nino\Elements::insertElement( $a, '/events/'. $name, $fields, 'de_DE' );

	if( is_array( $made ) === false )
		echo "FAIL  - the fixture $name was not made\n";

	$number = strtoupper( trim( (string) ( $fields['group'] ?? '' ) ) );
	$client = $row === true && preg_match( '/^K-[0-9]{4,}$/D', $number ) === 1 ? \Nino\Modules\Crm\Clients::byNumber( $a, $number ) : null;

	if( $client !== null )
		\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO crm_dates ( name, client_id ) VALUES ( :name, :client )', [ 'name' => $name, 'client' => $client['id'] ] );

	\Nino\Modules\Crm\Db::close( $a );
}

/**
 *	A member of the group of a client who signs in as a member does: a link is mailed, the page it opens asks, the button of that page signs in
 *
 *	@return 	array											The account with its session under 'session'
 */
function pdMember( string $where, string $name, string $group ): array {

	$GLOBALS['pdMails'] = [];
	$a = pdRequest( $where );
	$account = \Nino\Modules\Members::add( $a, $name. '@example.org', ucfirst( $name ), $group );
	\Nino\Modules\Members::link( $a, $account, 'login' );
	$body = (string) ( $GLOBALS['pdMails'][0]['body'] ?? '' );

	if( preg_match( '~href="https://example\.org/club/\.members/login\?t=([A-Za-z0-9_-]+)"~', $body, $found ) !== 1 )
		return $account + [ 'session' => [] ];

	$session = [];
	pdServe( $where, $session, '/.members/login?t='. $found[1] );
	pdServe( $where, $session, '/.members/confirm', 'POST', [ 'token' => $found[1] ] );

	return $account + [ 'session' => $session ];
}

/**
 *	The rows of the table of the package: which date belongs to which client
 */
function pdBodyRows( string $where, array $session ): array {

	$a = pdRequest( $where, $session );
	$rows = \Nino\Modules\Crm\Db::rows( $a, 'SELECT name, client_id FROM crm_dates ORDER BY name' );
	\Nino\Modules\Crm\Db::close( $a );

	return $rows;
}

<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-maintenance-smoke.php		The test of what the CRM, the portal and the sign-in of the clients do while the site is in maintenance (\Nino\Modules\Maintenance::set()): every route of the CRM and of its packages, of the portal
 *															and of the sign-in of Members answers as it does with the switch off - a request for each of them, GET and POST with the token of the session -, the pages of the
 *															portal that a project holds in config.php too, and the routes that belong to the website (the calendar feed, the signing, the sign-out of the kernel, the refusals of a host, an address nobody has) answer
 *															the maintenance page, on the host of the website and on the host of the CRM. The routes are counted: the list of those that carry 'maintenance' => false and the list of those that do not (among them the pages
 *															of the portal and the sign-in of Members, which the portal keeps open for the request through \Nino\Modules\Maintenance::open()) are each
 *															the whole of what the features register, so a route that comes into the catalogue is told here. A device that stays signed in comes back before the maintenance page is asked, also to a page of a package
 *															whose route says nothing about it; the sign-in by the link of an invitation, by a code and the sign-out of a client end on the portal, those of a member of the website on the start page of Members, whichever way the switch stands (each request followed
 *															to the page it ends on); the routes of Files are open for the file of a client's project and the upload to its folder and for nothing else; the modules may start in any order; the workbench is open as the kernel opens it, and the request that moves a bookmark of the workbench to its host stays open. The last part runs the request in a process
 *															of its own with the module as it is registered, which ends the request itself. It travels with the feature and runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/Crm/tests/crm-maintenance-smoke.php
 *	       NINO_ROOT=../nino php features/Crm/tests/crm-maintenance-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__ );
$catalogue = dirname( $source );

/**
 *	Copy a folder with what is in it
 *
 *	@param		string		$from
 *	@param		string		$to
 *
 *	@return 	void
 */
function mntCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $from, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::SELF_FIRST ) as $item ) {

		$target = $to. '/'. substr( (string) $item->getPathname(), strlen( $from ) + 1 );

		if( $item->isDir() === true )
			mkdir( $target, 0755, true );
		else
			copy( (string) $item->getPathname(), $target );
	}
}

/**
 *	Take a folder of the suite away with what is in it
 *
 *	@param		string		$folder
 *
 *	@return 	void
 */
function mntRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/*	The process of the last part serves one request and prints what it answered; it builds nothing of its own	*/
$worker = ( $argv[1] ?? '' ) === 'serve-worker';

/*	The features directory of the suite: a folder of its own, made for the run, with copies of the features the routes belong to and the package of the suite whose page says nothing about maintenance - never the folder of the catalogue	*/
if( $worker === true )
	$features = (string) $argv[2];
else {
	$features = sys_get_temp_dir(). '/nino-crm-maintenance-features-'. bin2hex( random_bytes( 6 ) );
	mkdir( $features, 0755, true );

	register_shutdown_function( static function() use ( $features ): void {
		mntRemove( $features );
	} );

	foreach( [ 'Basis', 'Crm', 'Members', 'Files', 'Pdf', 'Events', 'Sign', 'CrmPortal', 'CrmFiles', 'CrmDocuments', 'CrmMediareview', 'CrmWorkshops', 'CrmPdf', 'CrmDates' ] as $name )
		mntCopy( $catalogue. '/'. $name, $features. '/'. $name );

	mntCopy( $source. '/tests/fixtures/CrmSurfaceProbe', $features. '/CrmSurfaceProbe' );
}

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-maintenance-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

/**	What the switch does in a request of the suite: the answer is made and the request goes on to the end, which the registered callback does not allow - it ends the request. The last part of the suite runs the registered one	*/
class MntEnded extends \RuntimeException {}

/**
 *	The app data of a request of a project that exists, with the switch of the maintenance page registered where the module registers it - at the priority 1, ahead of the callbacks of the features -, and the state of the switch the project holds
 *
 *	@param		string		$sandbox							The directory of the project
 *	@param		array|null	$session						What the session holds: null for a visitor
 *	@param		array 		$cookies							The cookies of the request
 *	@param		bool			$real									Whether the module registers itself (init()), which ends the request where it answers
 *
 *	@return 	array
 */
function mntRequest( string $sandbox, ?array $session = null, array $cookies = [], bool $real = false ): array {

	$_SESSION = $session ?? [];
	$_COOKIE = $cookies;

	$appData = [ './nino/uid' => $sandbox ];
	\Nino\AppData::prepare( $appData );
	$appData['./nino/filesystem/path']				= $sandbox;
	$appData['./nino/filesystem/configpath']	= $sandbox. '/private';
	$appData['./nino/filesystem/contentpath']	= $sandbox. '/private';
	$appData['./nino/filesystem/publicpath']	= $sandbox. '/public';
	$appData['./nino/locales/current']				= 'de_DE';
	$appData['/nino/locales/native']					= 'de_DE';
	$appData['/nino/locales/available']				= [ 'de_DE', 'en_US' ];
	$appData['/nino/dir']											= '';
	$config																		= (array) \Nino\Filesystem::getFileContent( $appData, '/config.php', [] );
	$appData['/nino/modules']									= (array) ( $config['/nino/modules'] ?? [] );
	$appData['/nino/auth/user']								= (array) ( $config['/nino/auth/user'] ?? [] );
	$appData['/nino/features']								= (array) ( $config['/nino/features'] ?? [] );
	$appData['/nino/http/routes']							= (array) ( $config['/nino/http/routes'] ?? $appData['/nino/http/routes'] ?? [] );
	$appData['/nino/auth/maxtries']						= 5;
	$appData['/nino/auth/cooldown']						= 3600;
	$appData['/nino/maintenance/status']			= $config['/nino/maintenance/status'] ?? false;
	$appData['./nino/test/sandbox']						= $sandbox;

	\Nino\Html::init( $appData );
	\Nino\Html::addFills( $appData, [ '[[/project/website/general/url]]' => 'example.org', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'Example Studio' ], '*' );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ): void {

		$GLOBALS['mntMails'][] = $mail;
		$mail['sent'] = true;
	} );

	if( $real === true )
		\Nino\Modules\Maintenance::init( $appData );
	else
		\Nino\Callbacks::registerCallback( $appData, '/nino/http/response', static function( array &$appData, array &$request ): void {

			if( \Nino\Modules\Maintenance::_prepare( $appData, $request ) === true ) {
				$GLOBALS['mntEnded'] = $request;

				throw new MntEnded( 'the maintenance page' );
			}
		}, 1 );

	\Nino\Modules::callModules( $appData, 'init' );

	return $appData;
}

const MNT_ACCOUNTS = [ 'admin@example.org' => [ 'correct horse battery staple', [ '/*' ] ], 'crm@example.org' => [ 'crm password', [ '/_admin/crm/manage' ] ], 'plain@example.org' => [ 'plain password', [] ] ];

/**
 *	A project with the features of the suite on, the accounts of the suite, one page of the website and the state of the switch the caller asks for
 *
 *	@param		string		$name
 *
 *	@return 	array											[ the directory of the project, the sessions of the accounts by their address ]
 */
function mntWorld( string $name ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['mntSandboxes'][] = ninoSandboxDir( $project );

	foreach( [ 'basis', 'members', 'files', 'pdf', 'events', 'sign', 'crm', 'crm-portal', 'crm-files', 'crm-documents', 'crm-mediareview', 'crm-workshops', 'crm-pdf', 'crm-dates', 'crm-surface-probe' ] as $key )
		\Nino\Features::activate( $project, $key );

	$where = ninoSandboxDir( $project );
	$a = mntRequest( $where );

	// A page of the website, which is no page of the portal: a route of the project, as the Routes panel writes one
	\Nino\Filesystem::mutate( $a, '/config.php', static function( mixed $content ): array {

		$content = is_array( $content ) === true ? $content : [];
		$content['/nino/http/routes']['GET://about-us'] = [ 'uri' => '/about-us', 'body' => '<p>about us</p>' ];

		// Pages of the portal that the strict shape of an address would not take: a star, a capital and an underscore
		$content['/nino/http/routes']['GET://portal/news/*'] = [ 'uri' => '/portal/news/*', 'body' => '<p>news</p>' ];
		$content['/nino/http/routes']['GET://portal/Info_Seite'] = [ 'uri' => '/portal/Info_Seite', 'body' => '<p>info</p>' ];

		return $content;
	}, [] );

	$sessions = [];

	foreach( MNT_ACCOUNTS as $mail => [ $password, $perms ] )
		\Nino\Auth::insertUser( $a, $mail, $password, $perms );

	foreach( MNT_ACCOUNTS as $mail => [ $password ] ) {
		$b = mntRequest( $where );
		\Nino\Auth::loginUser( $b, $mail, $password );
		$sessions[$mail] = $_SESSION;
	}

	// The workbench opened by its owner, as a site has it: its guard writes the base texts of the kernel once, on its first guarded request
	$b = mntRequest( $where, $sessions['admin@example.org'] );
	$request = ninoVisit( $b, '/_admin/', 'GET' );
	\Nino\Admin\Admin::guard( $b, $request ) === true || exit( "the suite cannot open the workbench of the world ". $name. "\n" );

	$warnings = ninoWarnings();
	check( 'the world of the suite, '. $name. ', starts with no warning or notice of PHP', $warnings === [] );
	$warnings === [] || print( json_encode( $warnings ). "\n" );

	return [ $where, $sessions ];
}

/**
 *	Switch the maintenance page on or off the way code outside the workbench does
 *
 *	@param		string		$where
 *	@param		bool			$on
 *
 *	@return 	void
 */
function mntSwitch( string $where, bool $on ): void {

	$a = mntRequest( $where );

	check( 'the switch is '. ( $on === true ? 'on' : 'off' ). ' (Maintenance::set() answers true)', \Nino\Modules\Maintenance::set( $a, $on ) === true );
}

/**
 *	One request of the site, the way the server hands it over: the route, the callbacks of the response - the switch of the maintenance page, the guard of the token, the sign-in of Members, the resume of a device among them -, and the route's own
 *
 *	@param		string		$where
 *	@param		string		$method
 *	@param		string		$uri
 *	@param		array 		$o						session (the session of an account), cookies, host (the Host header), body (the body of a post), set (a function the app data is given once its modules have started), token (false: none is posted)
 *
 *	@return 	array											[ status, headers, body, ended (whether the switch answered), the app data, the session, the request ]
 */
function mntServe( string $where, string $method, string $uri, array $o = [] ): array {

	$a = mntRequest( $where, $o['session'] ?? null, (array) ( $o['cookies'] ?? [] ) );

	if( isset( $o['set'] ) === true )
		$o['set']( $a );

	$_POST = ( $method === 'POST' && ( $o['token'] ?? true ) !== false ? [ '_csrf' => \Nino\Csrf::getToken( $a ) ] : [] ) + (array) ( $o['post'] ?? [] );
	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
	$_SERVER['REQUEST_METHOD'] = $method;
	$server = [ 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'Smoke/1.0 (Test)' ];

	if( $method === 'POST' && ( $o['token'] ?? true ) !== false )
		$server['HTTP_X_CSRF_TOKEN'] = \Nino\Csrf::getToken( $a );

	if( isset( $o['host'] ) === true )
		$server['HTTP_HOST'] = $o['host'];

	unset( $GLOBALS['mntEnded'] );
	$ended = false;
	$request = ninoVisit( $a, $uri, $method, $server );

	if( isset( $o['body'] ) === true )
		$request['/nino/http/request']['body'] = $o['body'];

	try {
		\Nino\Http::response( $a, $request );
	}
	catch( MntEnded $e ) {
		$ended = true;
		$request = $GLOBALS['mntEnded'];
	}
	catch( \Throwable $e ) {
		$request['/nino/http/response']['statusCode'] = 599;
		$request['/nino/http/response']['body'] = 'thrown '. get_class( $e ). ': '. $e->getMessage();
	}

	// What \Nino\Http::output() does once the answer is finished: the work the answer left, the mail of a code among it
	if( $ended === false )
		try {
			foreach( \Nino\Http::prepareAfter( $a, $request ) as $work )
				$work();
		}
		catch( \Throwable $e ) {
			echo 'FAIL  - the work after the answer threw '. get_class( $e ). ': '. $e->getMessage(). "\n";
		}

	$_POST = [];

	return [ (int) $request['/nino/http/response']['statusCode'], (array) ( $request['/nino/http/response']['header'] ?? [] ), $request['/nino/http/response']['body'] ?? null, $ended, $a, $_SESSION, $request ];
}

/**
 *	How many banners of the maintenance mode a page of html is given in the answer of a request: the output of the switch, run over a page of the answer's request
 *
 *	@param		array 		$answer				What mntServe() answered
 *
 *	@return 	int
 */
function mntBanners( array $answer ): int {

	// The template and the words of the banner are files of the module, which the checkout has and the project of the suite has not: the account is the one of the request, the files are the checkout's
	$a = $answer[4];
	$a['./nino/filesystem/path'] = $GLOBALS['root'];
	$request = $answer[6];
	$request['/nino/http/response']['header']['Content-Type'] = 'text/html; charset=utf-8';
	$request['/nino/http/response']['body'] = '<html><body><p>page</p></body></html>';
	\Nino\Modules\Maintenance::callbackOutput( $a, $request );

	return substr_count( (string) $request['/nino/http/response']['body'], 'role="status"' );
}

/**
 *	A request and every redirect it leads to, the way a browser goes: the session is carried from one answer to the next
 *
 *	@param		string		$where
 *	@param		array 		&$session			Whoever is signed in; changed by the requests
 *	@param		string		$method
 *	@param		string		$uri
 *	@param		array 		$post
 *
 *	@return 	array											[ the status of the last answer, the path it was at (without the query), the paths gone through, the answer that ended the request on the switch (true) or not ]
 */
function mntFollow( string $where, array &$session, string $method, string $uri, array $post = [] ): array {

	$path = [ $uri ];
	$ended = false;

	for( $hop = 0; $hop < 8; $hop++ ) {

		$answer = mntServe( $where, $method, $uri, [ 'session' => $session, 'post' => $post ] );
		$session = $answer[5];
		$ended = $ended || $answer[3];
		$location = (string) ( $answer[1]['Location'] ?? '' );

		if( $answer[0] < 300 || $answer[0] > 399 || $location === '' )
			return [ $answer[0], (string) parse_url( $uri, PHP_URL_PATH ), $path, $ended ];

		$method = 'GET';
		$post = [];
		$uri = (string) preg_replace( '~^https?://[^/]+~', '', $location );
		$path[] = $uri;
	}

	return [ 0, (string) parse_url( $uri, PHP_URL_PATH ), $path, $ended ];
}

/**
 *	The address a route of the project is asked at: its key without the method, a star turned into a name that no file or id has
 *
 *	@param		string		$key
 *
 *	@return 	string
 */
function mntUri( string $key ): string {

	return '/'. ltrim( str_replace( '*', 'ffffffffffff', substr( $key, (int) strpos( $key, ':' ) + 2 ) ), '/' );
}

/**
 *	A section that stopped with an exception is one pin that fell, said with the section and the kind of the exception, and the run goes on with the next
 *
 *	@param		string		$section
 *	@param		\Throwable	$error
 *
 *	@return 	void
 */
function mntCrashed( string $section, \Throwable $error ): void {

	if( $error instanceof \Nino\Failure )
		throw $error;

	check( $section. ' ends with no exception ('. get_class( $error ). ': '. $error->getMessage(). ' at '. basename( $error->getFile() ). ':'. $error->getLine(). ')', false );
}

/*	The routes the features register, as a request of the project builds them	*/

/**	What every route of the CRM, of its packages, of the portal and of the sign-in answers while the site is in maintenance, and where each comes from	*/
const MNT_OPEN = [
	// The kernel's own sign-in of the workbench, which the CRM page uses
	'POST://.nino/auth/login',
	// The core: the surface and its assets, the manifest and the icons of its two apps, the endpoint, the name that shows a host is this installation
	'GET://crm', 'GET://crm/assets/*', 'GET://crm/manifest.webmanifest', 'GET://crm/icon.svg', 'GET://crm/icon.png', 'GET://crm/icon-192.png', 'GET://crm/icon-512.png',
	'GET://crm/todo', 'GET://crm/todo/manifest.webmanifest', 'GET://crm/todo/icon.svg', 'GET://crm/todo/icon.png', 'GET://crm/todo/icon-192.png', 'GET://crm/todo/icon-512.png',
	'POST://crm/api', 'GET://.crm/probe',
	// The packages of the CRM
	'GET://crm/files', 'GET://crm/files/manifest.webmanifest', 'GET://crm/files/icon.svg', 'GET://crm/files/icon.png', 'GET://crm/files/icon-192.png', 'GET://crm/files/icon-512.png', 'GET://crm/files.zip', 'GET://crm/uploads.zip', 'GET://.crm/files/final.zip',
	'GET://crm/workshops', 'GET://crm/workshops/manifest.webmanifest', 'GET://crm/workshops/icon.svg', 'GET://crm/workshops/icon.png', 'GET://crm/workshops/icon-192.png', 'GET://crm/workshops/icon-512.png',
	'GET://.crm/pdf/*', 'GET://.crm/xml/*', 'GET://crm/preview/*', 'GET://crm/export/*',
	'POST://.crm/mediareview/comment', 'POST://.crm/mediareview/approve',
	'GET://.crm/documents/pdf/*', 'GET://.crm/documents/xml/*', 'POST://.crm/documents/order', 'POST://.crm/documents/decline', 'POST://.crm/documents/payment',
	// The portal: the forms, the fragments, the host, the robots file, the manifest and the icons of its app
	'POST://.crm/portal/privacy', 'POST://.crm/portal/data', 'POST://.crm/portal/address', 'POST://.crm/portal/address/code', 'POST://.crm/portal/devices', 'POST://.crm/portal/language', 'POST://.crm/portal/consent/revoke',
	'POST://.crm/portal/message/dismiss', 'POST://.crm/portal/problem', 'POST://.crm/portal/welcome', 'GET://.crm/portal/fragment', 'GET://.crm/portal/host', 'GET://portal/robots.txt',
	'GET://portal/manifest.webmanifest', 'GET://portal/icon.svg', 'GET://portal/icon.png', 'GET://portal/icon-192.png', 'GET://portal/icon-512.png',
];

/**	The routes the portal keeps open for the request (Maintenance::open()) and that carry no field: the sign-in and the sign-out of Members, which the portal sends its clients through, and the pages of the portal that its packages make and the project holds in config.php	*/
const MNT_KEPT = [
	'POST://.members/login', 'POST://.members/code', 'GET://.members/login', 'GET://.members/logout', 'POST://.members/logout', 'POST://.members/confirm',
	'GET://portal', 'GET://portal/projects', 'GET://portal/projekte', 'GET://portal/my-data', 'GET://portal/meine-daten', 'GET://portal/privacy', 'GET://portal/datenschutz',
	'GET://portal/upload', 'GET://portal/dates', 'GET://portal/documents', 'GET://portal/events/*',
];

/**	The pages of the portal that a project made by hand - a star, a capital and an underscore are no shape of the unit's - and the portal keeps open as well	*/
const MNT_KEPT_PROBE = [ 'GET://portal/news/*', 'GET://portal/Info_Seite' ];

/**	The icons of the app of the package of the suite: the surface registers them for every app, and says the field on them	*/
const MNT_PROBE_OPEN = [ 'GET://crm/probeapp/icon.svg', 'GET://crm/probeapp/icon.png', 'GET://crm/probeapp/icon-192.png', 'GET://crm/probeapp/icon-512.png' ];

/**	What the website keeps in maintenance: the routes of Events and Sign, which no part of the CRM or of the portal calls, the sign-out of the kernel, the answer that refuses a request for another host, and the page of the package of the suite	*/
const MNT_SITE = [ 'GET://.files/*', 'POST://.files/upload', 'POST://.nino/auth/logout', 'GET://.events.ics', 'GET://.events/*', 'GET://events/*', 'POST://events/*', 'POST://portal/events/*', 'GET://.sign', 'POST://.sign', 'GET://.sign/pdf', 'GET://.crm/place', 'GET://crm/probe', 'GET://crm/probeapp' ];

/**
 *	The routes of a request of the project that carry 'maintenance' => false, and those that do not (the routes of the project's own pages left out)
 *
 *	@param		array 		$a						The app data of a request
 *
 *	@return 	array											[ the keys that carry false, the keys that carry nothing, the keys that carry anything else ]
 */
function mntRoutes( array $a ): array {

	$open = [];
	$site = [];
	$odd = [];

	foreach( (array) $a['/nino/http/routes'] as $key => $route ) {

		if( in_array( $key, [ 'GET://about-us' ], true ) === true )
			continue;

		if( array_key_exists( 'maintenance', (array) $route ) === false )
			$site[] = (string) $key;
		else if( $route['maintenance'] === false )
			$open[] = (string) $key;
		else
			$odd[] = (string) $key;
	}

	return [ $open, $site, $odd ];
}

if( $worker === true ) {

	// One request, served with the module as it is registered: it ends the request itself, so the status and the body are read when the process ends
	[ , , , $where, $method, $uri, $out ] = $argv;
	$cookies = (array) json_decode( (string) ( $argv[7] ?? '[]' ), true );
	$a = mntRequest( $where, null, $cookies, true );
	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
	$_SERVER['REQUEST_METHOD'] = $method;

	ob_start();
	register_shutdown_function( static function() use ( $out ): void {

		// The request ended in the module: what it sent is the answer. A request that went on to its end wrote its own
		if( ( $GLOBALS['mntWent'] ?? false ) === false )
			file_put_contents( $out, json_encode( [ 'status' => http_response_code(), 'body' => (string) ob_get_contents() ] ) );
	} );

	$request = ninoVisit( $a, $uri, $method, [ 'REMOTE_ADDR' => '127.0.0.1' ] );
	\Nino\Http::response( $a, $request );

	// The request went on to its end: the module did not answer
	$GLOBALS['mntWent'] = true;
	file_put_contents( $out, json_encode( [ 'status' => (int) $request['/nino/http/response']['statusCode'], 'body' => 'the request went on', 'went' => true ] ) );
	exit;
}

$statuses = [];

/*	The routes are counted: the ones that carry the field and the ones that do not are the whole of what the features register	*/
try {

	[ $where, $S ] = mntWorld( 'routes' );
	[ $open, $site, $odd ] = mntRoutes( mntServe( $where, 'GET', '/about-us' )[4] );
	$expectedOpen = array_merge( MNT_OPEN, MNT_PROBE_OPEN );
	sort( $open );
	sort( $site );
	sort( $expectedOpen );
	$expectedSite = array_merge( MNT_SITE, MNT_KEPT, MNT_KEPT_PROBE );
	sort( $expectedSite );

	check( 'the routes that carry maintenance false are the '. count( $expectedOpen ). ' of the CRM and its packages, the portal and the sign-in of the kernel, and no other: this is what the features register', $open === $expectedOpen );
	check( 'the routes that carry nothing are the '. count( $expectedSite ). ' of Events, Sign, Files (a file, an upload: they are open per request, never by the route), the sign-out of the kernel, the refusal of a host, the two pages of the package of the suite, and the '. ( count( MNT_KEPT ) + count( MNT_KEPT_PROBE ) ). ' that the portal keeps open for the request (the sign-in of Members, its pages), and no other', $site === $expectedSite );
	check( 'no route carries the field with another value than false', $odd === [] );
	$b = mntRequest( $where );
	$held = (array) ( (array) \Nino\Filesystem::getFileContent( $b, '/config.php', [] ) )['/nino/http/routes'];
	check( 'the pages of the portal that the project holds in config.php carry no field there: the unit that made them is add-only, and the portal says the field for them', $held['GET://portal'] === [ 'uri' => '/portal', 'body' => '[template /templates/page-portal]', 'feature' => 'crm-portal' ] );
}
catch( \Throwable $e ) {
	mntCrashed( 'the routes', $e );
}

/*	Every counted route answers with the switch on as it does with the switch off; a page of the website is the maintenance page with it on	*/
try {

	[ $where, $S ] = mntWorld( 'requests' );
	$visit = static function( string $key, array $o = [] ) use ( $where ): array {

		$method = substr( $key, 0, (int) strpos( $key, ':' ) );

		return mntServe( $where, $method, mntUri( $key ), $o );
	};

	$off = [];
	$every = array_merge( MNT_OPEN, MNT_KEPT, MNT_KEPT_PROBE );

	foreach( $every as $key )
		$off[$key] = $visit( $key );

	mntSwitch( $where, true );

	foreach( $every as $key ) {

		$on = $visit( $key );
		$method = substr( $key, 0, (int) strpos( $key, ':' ) );
		check( $method. ' '. mntUri( $key ). ' answers as it does without maintenance ('. $off[$key][0]. '), never with the maintenance page', $on[0] === $off[$key][0] && $on[3] === false && $off[$key][0] !== 503 && isset( $on[1]['Retry-After'] ) === false );
	}

	// A post without the token of the session is refused with the guard's answer as it is with the switch off: the switch does not turn it into another
	$noToken = [ mntServe( $where, 'POST', '/crm/api', [ 'token' => false ] ), mntServe( $where, 'POST', '/.members/login', [ 'token' => false ] ) ];
	mntSwitch( $where, false );
	$noTokenOff = [ mntServe( $where, 'POST', '/crm/api', [ 'token' => false ] ), mntServe( $where, 'POST', '/.members/login', [ 'token' => false ] ) ];
	check( 'a post without the token is answered as with the switch off', $noToken[0][0] === $noTokenOff[0][0] && $noToken[1][0] === $noTokenOff[1][0] && $noTokenOff[0][0] === 403 && $noToken[0][3] === false && $noToken[1][3] === false );

	// The website: each page is the maintenance page with the switch on and its own answer with it off
	$pages = [ 'GET /about-us' => [ 'GET', '/about-us' ], 'GET /impressum (no page has it: the 404 page)' => [ 'GET', '/impressum' ], 'GET / (the start page)' => [ 'GET', '/' ], 'GET /.events.ics' => [ 'GET', '/.events.ics' ], 'GET /.events/x.ics' => [ 'GET', '/.events/x.ics' ],
		'GET /.crm/place (the route of the refusals, asked for by hand)' => [ 'GET', '/.crm/place' ], 'GET /.sign?t=x' => [ 'GET', '/.sign?t=x' ], 'POST /.sign' => [ 'POST', '/.sign' ], 'GET /.sign/pdf?t=x' => [ 'GET', '/.sign/pdf?t=x&kind=shown' ], 'POST /.nino/auth/logout' => [ 'POST', '/.nino/auth/logout' ] ];
	$siteOff = [];

	foreach( $pages as $label => [ $method, $uri ] )
		$siteOff[$label] = mntServe( $where, $method, $uri );

	mntSwitch( $where, true );

	foreach( $pages as $label => [ $method, $uri ] ) {

		$on = mntServe( $where, $method, $uri );
		check( $label. ' is the maintenance page with the switch on (503, Retry-After, no store) and its own answer ('. $siteOff[$label][0]. ') with it off', $on[0] === 503 && $on[3] === true && isset( $on[1]['Retry-After'] ) === true && ( $on[1]['Cache-Control'] ?? '' ) === 'no-store' && $siteOff[$label][0] !== 503 );
	}

	// The workbench is open as the kernel opens it: the page of its sign-in is answered, never the maintenance page
	$bench = [ mntServe( $where, 'GET', '/_admin' ), mntServe( $where, 'GET', '/_admin/' ), mntServe( $where, 'GET', '/_admin/crm' ) ];
	check( 'the workbench is not the maintenance page for a visitor: the kernel leaves /_admin and what is below it as it is', array_filter( $bench, static fn( array $answer ): bool => $answer[0] === 503 || $answer[3] === true ) === [] );

	// An account of the workbench sees the website as it is, the CRM as well
	$owner = mntServe( $where, 'GET', '/about-us', [ 'session' => $S['admin@example.org'] ] );
	check( 'an account that is signed in sees a page of the website as it is, as the kernel has it', $owner[0] === $siteOff['GET /about-us'][0] && $owner[3] === false );
}
catch( \Throwable $e ) {
	mntCrashed( 'the requests', $e );
}

/*	The portal: the pages the project holds, a project from before the field existed, and the portal under a host of its own	*/
try {

	[ $where, $S ] = mntWorld( 'portal' );
	mntSwitch( $where, true );
	$a = mntRequest( $where );
	$page = mntServe( $where, 'GET', '/portal' );
	check( 'the start page of the portal is not the maintenance page, with the switch on', $page[0] !== 503 && $page[3] === false );
	check( 'a page of the portal that a project made later - a route with the Element-URI /portal/x, written by the Routes panel - is open too, as a route of the project is read at the start of the request', ( function() use ( $where ): bool {

		$b = mntRequest( $where );
		\Nino\Filesystem::mutate( $b, '/config.php', static function( mixed $content ): array {

			$content = is_array( $content ) === true ? $content : [];
			$content['/nino/http/routes']['GET://portal/extra'] = [ 'uri' => '/portal/extra', 'body' => '<p>extra</p>' ];

			return $content;
		}, [] );

		$answer = mntServe( $where, 'GET', '/portal/extra' );

		return $answer[0] === 200 && $answer[3] === false;
	} )() );

	$site = mntServe( $where, 'GET', '/about-us' );
	check( 'a page of the website beside the pages of the portal is the maintenance page, with the switch on', $site[0] === 503 && $site[3] === true );

	// The portal under a host of its own: the address / of that host is the start page of the portal
	mntSwitch( $where, false );
	$b = mntRequest( $where );
	\Nino\Modules\Crm\Settings::set( $b, 'portal_host', 'portal.example.org' );
	$hostOff = mntServe( $where, 'GET', '/', [ 'host' => 'portal.example.org' ] );
	$aboutOff = mntServe( $where, 'GET', '/about-us', [ 'host' => 'portal.example.org' ] );
	mntSwitch( $where, true );
	$hostOn = mntServe( $where, 'GET', '/', [ 'host' => 'portal.example.org' ] );
	$aboutOn = mntServe( $where, 'GET', '/about-us', [ 'host' => 'portal.example.org' ] );
	check( 'the start page on the host of the portal is answered as with the switch off, and a page of the website on that host is the maintenance page with it on and the refusal of the host (404) with it off', $hostOff[0] !== 503 && $hostOn[0] === $hostOff[0] && $hostOn[3] === false && $aboutOff[0] === 404 && $aboutOn[0] === 503 && $aboutOn[3] === true );
}
catch( \Throwable $e ) {
	mntCrashed( 'the portal', $e );
}

/*	The portal keeps open its pages and the sign-in by the method each has: a post below /portal is the website's and stays the maintenance page, and an account that is signed in sees no banner on what stays open	*/
try {

	[ $where, $S ] = mntWorld( 'kept' );
	$posts = [ 'POST /portal/events/x (the sign-up for a workshop)' => [ 'POST', '/portal/events/x' ], 'POST /portal/events/x/y' => [ 'POST', '/portal/events/x/y' ], 'POST /portal (the page takes none)' => [ 'POST', '/portal' ],
		'POST /portal/projekte (a page of the portal takes none)' => [ 'POST', '/portal/projekte' ], 'GET /.members/code (only a post is a route of the sign-in)' => [ 'GET', '/.members/code' ], 'GET /.members/confirm (only a post is a route of the sign-in)' => [ 'GET', '/.members/confirm' ] ];
	$off = [];

	foreach( $posts as $label => [ $method, $uri ] )
		$off[$label] = mntServe( $where, $method, $uri );

	mntSwitch( $where, true );

	foreach( $posts as $label => [ $method, $uri ] ) {

		$on = mntServe( $where, $method, $uri );
		check( $label. ' is the maintenance page with the switch on (503, Retry-After, no store) and its own answer ('. $off[$label][0]. ') with it off', $on[0] === 503 && $on[3] === true && isset( $on[1]['Retry-After'] ) === true && ( $on[1]['Cache-Control'] ?? '' ) === 'no-store' && $off[$label][0] !== 503 );
	}

	// A route of Members at the path of the sign-in with a method the sign-in has not: the path is named to the switch, the method decides
	$other = static function( array &$a ): void {

		$a['/nino/http/routes']['PUT://.members/login'] = [ 'uri' => '/.members/login', 'body' => '<p>put</p>' ];
	};
	mntSwitch( $where, false );
	$putOff = mntServe( $where, 'PUT', '/.members/login', [ 'set' => $other ] );
	mntSwitch( $where, true );
	$putOn = mntServe( $where, 'PUT', '/.members/login', [ 'set' => $other ] );
	check( 'PUT /.members/login, a route at the path of the sign-in that is none of its six, is the maintenance page with the switch on (503) and its own answer ('. $putOff[0]. ') with it off', $putOn[0] === 503 && $putOn[3] === true && $putOff[0] !== 503 );

	// A route at an address below /portal that renders a page of the website is no page of the portal
	$shop = static function( array &$a ): void {

		$a['/nino/http/routes']['GET://portal/shop'] = [ 'uri' => '/shop', 'body' => '<p>shop</p>' ];
	};
	mntSwitch( $where, false );
	$shopOff = mntServe( $where, 'GET', '/portal/shop', [ 'set' => $shop ] );
	mntSwitch( $where, true );
	$shopOn = mntServe( $where, 'GET', '/portal/shop', [ 'set' => $shop ] );
	check( 'GET /portal/shop, a route that renders a page of the website below the address of the portal, is the maintenance page with the switch on (503) and its own answer ('. $shopOff[0]. ') with it off', $shopOn[0] === 503 && $shopOn[3] === true && $shopOff[0] === 200 );

	$kept = [ 'GET /portal' => [ 'GET', '/portal' ], 'GET /portal/projekte' => [ 'GET', '/portal/projekte' ], 'GET /portal/events/x' => [ 'GET', '/portal/events/x' ], 'GET /.members/login' => [ 'GET', '/.members/login' ], 'POST /.members/login' => [ 'POST', '/.members/login' ] ];

	foreach( $kept as $label => [ $method, $uri ] ) {

		$owner = mntServe( $where, $method, $uri, [ 'session' => $S['admin@example.org'] ] );
		check( $label. ' is answered as it is for a signed-in account, with no banner of the maintenance mode: the page stays open for visitors', $owner[3] === false && $owner[0] !== 503 && mntBanners( $owner ) === 0 );
	}

	$about = mntServe( $where, 'GET', '/about-us', [ 'session' => $S['admin@example.org'] ] );
	check( 'a page of the website is shown to a signed-in account with the banner of the maintenance mode, which the pages above are not', $about[3] === false && mntBanners( $about ) === 1 );
}
catch( \Throwable $e ) {
	mntCrashed( 'the kept pages', $e );
}

/*	An address is a word of the project: the start page of the portal and its projects renamed to /kundenbereich stay open, on the host of the site and on the host of the portal, which maps / to the base	*/
try {
	[ $where ] = mntWorld( 'renamed' );
	$b = mntRequest( $where );
	\Nino\Filesystem::mutate( $b, '/config.php', static function( mixed $content ): array {

		$content = is_array( $content ) === true ? $content : [];
		$routes = (array) ( $content['/nino/http/routes'] ?? [] );
		$content['/nino/http/routes']['GET://kundenbereich'] = $routes['GET://portal'];
		$content['/nino/http/routes']['GET://kundenbereich/projekte'] = $routes['GET://portal/projekte'];
		unset( $content['/nino/http/routes']['GET://portal'], $content['/nino/http/routes']['GET://portal/projekte'] );

		return $content;
	}, [] );
	// The site answers the pages of the portal on its own host until a host of the portal is set; from then on the host of the portal does
	$hosts = [ 'the host of the site' => [ 'GET /kundenbereich' => [ '/kundenbereich', [] ], 'GET /kundenbereich/projekte' => [ '/kundenbereich/projekte', [] ] ],
		'the host of the portal' => [ 'GET /' => [ '/', [ 'host' => 'portal.example.org' ] ], 'GET /projekte' => [ '/projekte', [ 'host' => 'portal.example.org' ] ] ] ];

	foreach( $hosts as $host => $renamed ) {

		if( $host === 'the host of the portal' ) {

			$b = mntRequest( $where );
			\Nino\Modules\Crm\Settings::set( $b, 'portal_host', 'portal.example.org' );
		}

		mntSwitch( $where, false );
		$off = [];

		foreach( $renamed as $label => [ $uri, $o ] )
			$off[$label] = mntServe( $where, 'GET', $uri, $o );

		mntSwitch( $where, true );

		foreach( $renamed as $label => [ $uri, $o ] ) {

			$on = mntServe( $where, 'GET', $uri, $o );
			check( $label. ' on '. $host. ', a page of the portal at a renamed address, is answered with the switch on as with it off ('. $off[$label][0]. ')', $off[$label][0] === 200 && $on[0] === 200 && $on[3] === $off[$label][3] );
		}
	}
}
catch( \Throwable $e ) {
	mntCrashed( 'the renamed address', $e );
}

/*	The host of the CRM: the surface is open, the pages of the website are the maintenance page there too, and the bookmark of the workbench is moved to its host	*/
try {

	[ $where, $S ] = mntWorld( 'host' );
	$b = mntRequest( $where );
	\Nino\Modules\Crm\Settings::set( $b, 'crm_host', 'crm.example.org' );
	\Nino\Modules\Crm\Settings::set( $b, 'app_host', 'app.example.org' );
	$at = [ 'the page of the website' => [ 'GET', '/about-us' ], 'the start page, which is the CRM there' => [ 'GET', '/' ], 'the bookmark of the workbench' => [ 'GET', '/_admin/crm?x=1' ], 'a page of the CRM' => [ 'GET', '/crm/todo' ], 'the endpoint' => [ 'POST', '/crm/api' ] ];
	$off = [];

	foreach( $at as $label => [ $method, $uri ] )
		$off[$label] = mntServe( $where, $method, $uri, [ 'host' => 'crm.example.org' ] );

	mntSwitch( $where, true );
	$on = [];

	foreach( $at as $label => [ $method, $uri ] )
		$on[$label] = mntServe( $where, $method, $uri, [ 'host' => 'crm.example.org' ] );

	check( 'a page of the website on the host of the CRM is refused with 404 with the switch off and is the maintenance page with it on', $off['the page of the website'][0] === 404 && $on['the page of the website'][0] === 503 && $on['the page of the website'][3] === true );
	check( 'the start page of the host of the CRM is the CRM with the switch on as with it off', $on['the start page, which is the CRM there'][0] === $off['the start page, which is the CRM there'][0] && $on['the start page, which is the CRM there'][3] === false && $off['the start page, which is the CRM there'][0] === 200 );
	check( 'the bookmark of the workbench on the host of the CRM is moved to the host of the workbench (301) with the switch on as with it off', $off['the bookmark of the workbench'][0] === 301 && $on['the bookmark of the workbench'][0] === 301 && $on['the bookmark of the workbench'][3] === false
		&& ( $on['the bookmark of the workbench'][1]['Location'] ?? '' ) === 'https://app.example.org/_admin/crm?x=1' );
	check( 'a page and the endpoint of the CRM on its host answer as with the switch off', $on['a page of the CRM'][0] === $off['a page of the CRM'][0] && $on['the endpoint'][0] === $off['the endpoint'][0] && $on['a page of the CRM'][3] === false && $on['the endpoint'][3] === false );

	// A page of the website that is asked at the host of the website while the CRM has a host of its own is refused with 404 - the page of the website is the maintenance page there
	$web = mntServe( $where, 'GET', '/about-us', [ 'host' => 'example.org' ] );
	check( 'a page of the website on the host of the website is the maintenance page', $web[0] === 503 && $web[3] === true );

	// The place the bookmark is moved from is the only refusal that says it stays open: another method is refused as the website's refusal is, and the switch answers it
	$post = mntServe( $where, 'POST', '/_admin/crm', [ 'host' => 'crm.example.org' ] );
	check( 'a post to the path of the workbench on the host of the CRM is the refusal of the host, which is a page of the website to the switch: the maintenance page', $post[0] === 503 && $post[3] === true );
}
catch( \Throwable $e ) {
	mntCrashed( 'the host of the CRM', $e );
}

/*	A request that is moved to the workbench and refused after that by another listener is a refusal, which the switch answers as it answers a page of the website	*/
try {

	[ $where, $S ] = mntWorld( 'refused' );
	$b = mntRequest( $where );
	\Nino\Modules\Crm\Settings::set( $b, 'crm_host', 'crm.example.org' );
	\Nino\Modules\Crm\Settings::set( $b, 'app_host', 'app.example.org' );
	\Nino\Modules\Crm\Settings::set( $b, 'portal_host', 'portal.example.org' );

	$then = static function( array &$a ): void {

		// A listener of a package that runs after the host of the CRM and refuses what is not its own, the way the host of the portal does
		\Nino\Callbacks::registerCallback( $a, '/nino/http/request', static function( array &$appData, array &$request ): void {

			if( isset( $request['/nino/http/request']['uri'] ) === true && $request['/nino/http/request']['uri'] === \Nino\Modules\Crm\Hosts::ROUTE )
				\Nino\Modules\Crm\Hosts::refuse( $request );
		}, 9 );
	};

	mntSwitch( $where, false );
	$off = mntServe( $where, 'GET', '/_admin/crm?x=1', [ 'host' => 'crm.example.org', 'set' => $then ] );
	mntSwitch( $where, true );
	$on = mntServe( $where, 'GET', '/_admin/crm?x=1', [ 'host' => 'crm.example.org', 'set' => $then ] );
	check( 'a bookmark of the workbench that another listener refuses after the host of the CRM moved it is the refusal of the host (404) with the switch off and the maintenance page with it on, as a page of the website is', $off[0] === 404 && $on[0] === 503 && $on[3] === true && isset( $on[1]['Location'] ) === false );
	$plain = mntServe( $where, 'GET', '/_admin/crm?x=1', [ 'host' => 'crm.example.org' ] );
	check( 'the same bookmark with no listener after it is moved to the host of the workbench (301) with the switch on, which stays open', $plain[0] === 301 && $plain[3] === false );
}
catch( \Throwable $e ) {
	mntCrashed( 'the refusal', $e );
}

/*	The devices that stay signed in come back before the maintenance page is asked	*/
try {

	[ $where, $S ] = mntWorld( 'devices' );
	$crm = $S['crm@example.org'];

	$a = mntRequest( $where, $crm );
	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
	$request = ninoVisit( $a, '/crm/api', 'POST', [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => \Nino\Csrf::getToken( $a ) ] );
	$request['/nino/http/request']['body'] = json_encode( [ 'action' => 'crm/device-remember', 'data' => [] ] );
	\Nino\Http::response( $a, $request );
	$value = '';

	foreach( (array) ( $a['./crm/cookies'] ?? [] ) as $line )
		if( preg_match( '/^crm_remember=([^;]*);/', (string) $line, $found ) === 1 )
			$value = $found[1];

	check( 'a device is kept for the account of the CRM: the cookie is "<id>.<token>"', preg_match( '/^[1-9][0-9]*\.[A-Za-z0-9_-]{43}$/D', $value ) === 1 );

	$cookie = static function( array $a ): string {

		foreach( (array) ( $a['./crm/cookies'] ?? [] ) as $line )
			if( preg_match( '/^crm_remember=([^;]*);/', (string) $line, $found ) === 1 )
				return $found[1];

		return '';
	};

	$isPage = static fn( array $answer ): bool => $answer[0] === 200 && str_contains( (string) $answer[2], 'id="login"' ) === false && str_contains( (string) $answer[2], 'class="rail"' ) === true;

	$offCrm = mntServe( $where, 'GET', '/crm', [ 'cookies' => [ 'crm_remember' => $value ] ] );
	$value = $cookie( $offCrm[4] ) ?: $value;
	$offProbe = mntServe( $where, 'GET', '/crm/probe', [ 'cookies' => [ 'crm_remember' => $value ] ] );
	$value = $cookie( $offProbe[4] ) ?: $value;
	check( 'with the switch off a device that has no session is signed in at /crm and at the page of a package: the surface, not the login', $isPage( $offCrm ) === true && $offProbe[0] === 200 && $offProbe[2] === 'the probe page of crm@example.org' );

	mntSwitch( $where, true );
	$onCrm = mntServe( $where, 'GET', '/crm', [ 'cookies' => [ 'crm_remember' => $value ] ] );
	$value = $cookie( $onCrm[4] ) ?: $value;
	check( 'with the switch on a device that has no session is signed in at /crm as with it off: the surface, not the login and not the maintenance page', $isPage( $onCrm ) === true && $onCrm[3] === false );

	$onProbe = mntServe( $where, 'GET', '/crm/probe', [ 'cookies' => [ 'crm_remember' => $value ] ] );
	check( 'with the switch on a device is signed in at the page of a package whose route says nothing about maintenance: the resume stands ahead of the maintenance page', $onProbe[0] === 200 && $onProbe[2] === 'the probe page of crm@example.org' && $onProbe[3] === false );

	$visitor = mntServe( $where, 'GET', '/crm/probe' );
	check( 'a visitor with no device is the maintenance page at that page - its route is no route of the CRM that says so', $visitor[0] === 503 && $visitor[3] === true );

	$login = mntServe( $where, 'GET', '/crm' );
	check( 'a visitor with no device at /crm is the login of the surface: 200, the login and no maintenance page', $login[0] === 200 && str_contains( (string) $login[2], 'id="login"' ) === true && $login[3] === false );

	$bad = mntServe( $where, 'GET', '/crm', [ 'cookies' => [ 'crm_remember' => '1.'. str_repeat( 'A', 43 ) ] ] );
	check( 'a cookie that is no device is the login at /crm, with the switch on as with it off', $bad[0] === 200 && str_contains( (string) $bad[2], 'id="login"' ) === true && $bad[3] === false );
}
catch( \Throwable $e ) {
	mntCrashed( 'the devices', $e );
}

/**
 *	A client of the CRM with a member who has not signed in yet, and a member of the website's group
 *
 *	@param		string		$where
 *
 *	@return 	array											[ the link token of the invitation of a client's member, the address of a client's member, the address of a member of the website, the id of the client, the group of the client ]
 */
function mntPeople( string $where ): array {

	$a = mntRequest( $where );
	$client = \Nino\Modules\Crm\Clients::add( $a, [ 'company' => 'Ada Ltd' ] );
	$client = array_diff_key( (array) $client, [ 'packages' => 1 ] );
	$group = \Nino\Modules\Crm\Clients::group( (string) $client['number'] );

	$invited = \Nino\Modules\CrmPortal\Accounts::invite( $a, $client + [ 'group' => $group ], 'ada@client.example', 'Ada', false );
	$other = \Nino\Modules\CrmPortal\Accounts::invite( $a, $client + [ 'group' => $group ], 'bob@client.example', 'Bob', false );
	$web = \Nino\Modules\Members::add( $a, 'cleo@club.example', 'Cleo', 'club' );
	\Nino\Features::saveSettings( $a, 'members', [ 'start' => '/about-us' ] );
	\Nino\Modules\Crm\Db::close( $a );

	return [ (string) preg_replace( '~^.*\?t=~', '', (string) $invited['link'] ), 'bob@client.example', 'cleo@club.example', (int) $client['id'], $group, (string) preg_replace( '~^.*\?t=~', '', (string) $other['link'] ) ];
}

/**
 *	The sign-in at the door the way a visitor does it: an address, the code of the mail, the code
 *
 *	@param		string		$where
 *	@param		array 		&$session
 *	@param		string		$email
 *
 *	@return 	array											What mntFollow() answers for the post of the code
 */
function mntCodeIn( string $where, array &$session, string $email ): array {

	$GLOBALS['mntMails'] = [];
	mntFollow( $where, $session, 'POST', '/.members/login', [ 'email' => $email ] );
	$mail = (array) end( $GLOBALS['mntMails'] );
	$code = preg_match( '~>\s*([0-9]{3} [0-9]{3})\s*</p>~', (string) ( $mail['body'] ?? '' ), $found ) === 1 ? $found[1] : '';

	return mntFollow( $where, $session, 'POST', '/.members/code', [ 'code' => $code ] );
}

/*	The sign-in and the sign-out of the clients end on the portal, whatever the switch says, and the members of the website go where they went	*/
try {

	[ $where, $S ] = mntWorld( 'landing' );
	[ $invite, $codeMember, $webMember, , , $inviteOther ] = mntPeople( $where );
	$ways = [];

	foreach( [ false, true ] as $on ) {

		mntSwitch( $where, $on );
		$state = $on === true ? 'on' : 'off';

		// A new window for the caps on the mails an hour
		$a = mntRequest( $where );
		ninoCounterSet( $a, 'ratelimit', [] );
		ninoCounterSet( $a, 'members-tries', [] );
		@unlink( \Nino\Filesystem::path( $a, \Nino\MailQueue::KEYS ) );
		clearstatcache();

		// The link of an invitation: the page of the link, then the post that confirms it
		$session = [];
		mntFollow( $where, $session, 'GET', '/.members/login?t='. ( $on === true ? $inviteOther : $invite ) );
		$ways['invite'] = mntFollow( $where, $session, 'POST', '/.members/confirm', [ 'token' => $on === true ? $inviteOther : $invite ] );
		check( 'a client who signs in with the link of an invitation ends on a page of the portal, 200, with the switch '. $state. ' ('. implode( ' > ', $ways['invite'][2] ). ')', $ways['invite'][0] === 200 && str_starts_with( $ways['invite'][1], '/portal' ) === true && $ways['invite'][3] === false );

		// The code at the door
		$session = [];
		$ways['code'] = mntCodeIn( $where, $session, $codeMember );
		check( 'a client who signs in with the code of a mail ends on a page of the portal, 200, with the switch '. $state. ' ('. implode( ' > ', $ways['code'][2] ). ')', $ways['code'][0] === 200 && str_starts_with( $ways['code'][1], '/portal' ) === true && $ways['code'][3] === false );

		// The sign-out of the client who is signed in
		$ways['out'] = mntFollow( $where, $session, 'POST', '/.members/logout' );
		check( 'a client who signs out ends on a page of the portal, 200, signed out, with the switch '. $state. ' ('. implode( ' > ', $ways['out'][2] ). ')', $ways['out'][0] === 200 && str_starts_with( $ways['out'][1], '/portal' ) === true && $ways['out'][3] === false && ( $session['./members/account'] ?? null ) === null );

		// A member of the website lands where the setting of Members says: the page of the website, which is the maintenance page with the switch on
		$session = [];
		$ways['web'] = mntCodeIn( $where, $session, $webMember );
		check( 'a member of the website who signs in with the code lands on the start page of Members, with the switch '. $state. ' ('. implode( ' > ', $ways['web'][2] ). '): the page of the website, 503 in maintenance', $ways['web'][1] === '/about-us' && $ways['web'][0] === ( $on === true ? 503 : 200 ) && $ways['web'][3] === $on );
		$out = mntFollow( $where, $session, 'POST', '/.members/logout' );
		check( 'a member of the website who signs out lands on the start page of Members, with the switch '. $state. ' ('. implode( ' > ', $out[2] ). ')', $out[1] === '/about-us' && $out[0] === ( $on === true ? 503 : 200 ) );
	}
}
catch( \Throwable $e ) {
	mntCrashed( 'the landing', $e );
}

/*	The routes of Files are open for a file of a client's project and for nothing else: the request says which it is	*/
try {

	[ $where, $S ] = mntWorld( 'files' );
	[ , $codeMember, $webMember, , $group ] = mntPeople( $where );
	$client = [];
	$cleo = [];
	mntCodeIn( $where, $client, $codeMember );
	mntCodeIn( $where, $cleo, $webMember );

	$a = mntRequest( $where );
	$project = \Nino\Modules\Files\Store::addFolder( $a, $group, 'Project' );
	$club = \Nino\Modules\Files\Store::addFolder( $a, 'club', 'Club' );
	// The upload folder of a client is the group's own: a member of the client reads what is in it without a project that names it
	\Nino\Modules\Files\Store::markUpload( $a, (string) $project['id'], true );
	$made = [];

	foreach( [ 'client' => $project, 'club' => $club ] as $name => $folder ) {

		$id = bin2hex( random_bytes( 6 ) );
		$bytes = (string) \Nino\Modules\Files\Store::bytes( $a, $id, 'txt' );
		is_dir( dirname( $bytes ) ) === true || mkdir( dirname( $bytes ), 0755, true );
		file_put_contents( $bytes, 'BYTES-OF-'. $name );
		$entry = \Nino\Modules\Files\Store::addFile( $a, $id, [ 'folder' => $folder['id'], 'name' => $name. '.txt', 'ext' => 'txt', 'size' => strlen( 'BYTES-OF-'. $name ), 'mime' => 'text/plain', 'sha256' => hash( 'sha256', 'BYTES-OF-'. $name ), 'by' => [ 'kind' => 'owner', 'id' => '' ], 'visible' => true, 'final' => false,
			'created' => gmdate( \Nino\Modules\Files\Store::TIME, time() - 5 ) ], 0 );
		$made[$name] = is_array( $entry ) === true ? $id : '';
	}

	check( 'the world of the files has a file in a project of a client and a file of the club', $made['client'] !== '' && $made['club'] !== '' && is_array( $project ) === true && is_array( $club ) === true );

	$ask = static function( string $who ) use ( $where, &$client, &$cleo, $made, $project, $club ): array {

		$answers = [];

		foreach( [ 'the file of the client, signed in as his member' => [ 'GET', '/.files/'. $made['client'], &$client, [] ], 'the file of the club, signed in as a member of the club' => [ 'GET', '/.files/'. $made['club'], &$cleo, [] ],
			'the file of the client, asked by a visitor' => [ 'GET', '/.files/'. $made['client'], null, [] ], 'the file of the client, asked by a member of the club' => [ 'GET', '/.files/'. $made['client'], &$cleo, [] ],
			'an upload to the folder of the client by a member of the club' => [ 'POST', '/.files/upload', &$cleo, [ 'folder' => $project['id'] ] ], 'a file nobody has' => [ 'GET', '/.files/ffffffffffff', &$client, [] ],
			'an upload to the folder of the client' => [ 'POST', '/.files/upload', &$client, [ 'folder' => $project['id'] ] ], 'an upload to the folder of the club' => [ 'POST', '/.files/upload', &$cleo, [ 'folder' => $club['id'] ] ],
			'an upload to a folder nobody has' => [ 'POST', '/.files/upload', &$client, [ 'folder' => 'ffffffffffff' ] ], 'an upload that names no folder' => [ 'POST', '/.files/upload', &$client, [] ],
				'a path below the file of the client, signed in as his member' => [ 'GET', '/.files/'. $made['client']. '/x', &$client, [] ], 'the path of the upload asked with GET, signed in as a member of the client' => [ 'GET', '/.files/upload', &$client, [] ] ] as $label => [ $method, $uri, $session, $post ] ) {

			$answer = mntServe( $where, $method, $uri, [ 'session' => $session, 'post' => $post ] );
			$answers[$label] = [ $answer[0], $answer[3], (string) ( $answer[1]['Content-Type'] ?? '' ), (string) $answer[2], (string) ( $answer[1]['Retry-After'] ?? '' ) ];
		}

		return $answers;
	};

	mntSwitch( $where, false );
	$off = $ask( 'off' );
	mntSwitch( $where, true );
	$on = $ask( 'on' );

	check( 'without maintenance the file of the client is streamed to his member and the file of the club to its member (200, text/plain)', $off['the file of the client, signed in as his member'][0] === 200 && $off['the file of the club, signed in as a member of the club'][0] === 200
		&& $off['the file of the client, signed in as his member'][2] === 'text/plain' && $off['the file of the club, signed in as a member of the club'][2] === 'text/plain' );
	check( 'in maintenance the file of a client\'s project is streamed to his member as without maintenance: 200, text/plain, no maintenance page', $on['the file of the client, signed in as his member'][0] === 200 && $on['the file of the client, signed in as his member'][1] === false && $on['the file of the client, signed in as his member'][2] === 'text/plain' );
	check( 'in maintenance the file of the club is the maintenance page for its member (503), as the website is', $on['the file of the club, signed in as a member of the club'][0] === 503 && $on['the file of the club, signed in as a member of the club'][1] === true );
	check( 'in maintenance a visitor and a member of another group get the maintenance page for the file of a client as for a file nobody has: the answer does not tell whose a file is, and without maintenance Files refuses both alike',
		$on['the file of the client, asked by a visitor'][0] === 503 && $on['the file of the client, asked by a visitor'][1] === true && $on['the file of the client, asked by a member of the club'][0] === 503 && $on['the file of the client, asked by a member of the club'][1] === true
		&& $off['the file of the client, asked by a visitor'][0] === $off['a file nobody has'][0] && $off['the file of the client, asked by a member of the club'][0] === $off['a file nobody has'][0] );
	$alike = static fn( array $one, array $other ): bool => $one[0] === $other[0] && $one[2] === $other[2] && $one[3] === $other[3] && $one[4] === $other[4];
	check( 'in maintenance the answer for the file of a client to a visitor and to a member of another group is the one for a file nobody has, to the byte: status, headers and page', $on['the file of the client, asked by a visitor'][3] !== '' && $alike( $on['the file of the client, asked by a visitor'], $on['a file nobody has'] ) === true
		&& $on['the file of the client, asked by a member of the club'][3] !== '' && $alike( $on['the file of the client, asked by a member of the club'], $on['a file nobody has'] ) === true && $on['an upload to the folder of the club'][3] === $on['an upload to a folder nobody has'][3] );
	check( 'in maintenance an upload of a member of another group to the folder of a client is the maintenance page (503)', $on['an upload to the folder of the client by a member of the club'][0] === 503 && $on['an upload to the folder of the client by a member of the club'][1] === true );
	check( 'in maintenance a file nobody has is the maintenance page: what cannot be found is no file of a client (fail closed)', $on['a file nobody has'][0] === 503 && $on['a file nobody has'][1] === true && $off['a file nobody has'][0] === 404 );
	check( 'in maintenance an upload to the folder of a client is answered by Files as without maintenance (' . $off['an upload to the folder of the client'][0]. '), never with the maintenance page', $off['an upload to the folder of the client'][0] !== 503 && $on['an upload to the folder of the client'][0] === $off['an upload to the folder of the client'][0] && $on['an upload to the folder of the client'][1] === false );
	check( 'in maintenance an upload to the folder of the club is the maintenance page (503), without maintenance it is answered by Files', $on['an upload to the folder of the club'][0] === 503 && $on['an upload to the folder of the club'][1] === true && $off['an upload to the folder of the club'][0] !== 503 );
	check( 'in maintenance a path below a file and the path of the upload asked with GET are the maintenance page for a member of the client (503), as without maintenance they are no file', $on['a path below the file of the client, signed in as his member'][0] === 503 && $on['a path below the file of the client, signed in as his member'][1] === true
		&& $on['the path of the upload asked with GET, signed in as a member of the client'][0] === 503 && $on['the path of the upload asked with GET, signed in as a member of the client'][1] === true && $off['a path below the file of the client, signed in as his member'][0] !== 503 && $off['the path of the upload asked with GET, signed in as a member of the client'][0] !== 503 );
	check( 'in maintenance an upload to a folder nobody has and an upload that names none are the maintenance page (fail closed)', $on['an upload to a folder nobody has'][0] === 503 && $on['an upload that names no folder'][0] === 503 && $off['an upload to a folder nobody has'][0] !== 503 && $off['an upload that names no folder'][0] !== 503 );

	// What decide() cannot read keeps the file shut: with the database of the CRM unreadable the group of the folder is no client the CRM can name, and the member of the client gets the maintenance page
	file_put_contents( $where. '/private/data/crm.sqlite', 'no database' );
	$broken = mntServe( $where, 'GET', '/.files/'. $made['client'], [ 'session' => $client ] );
	check( 'in maintenance the file of a client is the maintenance page for his member while the database of the CRM cannot be read (503, fail closed), not the file and not a failure of the server ('. $broken[0]. ')', $broken[0] === 503 && $broken[3] === true );
}
catch( \Throwable $e ) {
	mntCrashed( 'the files', $e );
}

/*	What the features open does not depend on the order the modules start in: the project lists them the other way round	*/
try {

	[ $where, $S ] = mntWorld( 'order' );
	$b = mntRequest( $where );
	$was = (array) ( (array) \Nino\Filesystem::getFileContent( $b, '/config.php', [] ) )['/nino/modules'];
	\Nino\Filesystem::mutate( $b, '/config.php', static function( mixed $content ): array {

		$content = is_array( $content ) === true ? $content : [];
		$content['/nino/modules'] = array_reverse( array_values( (array) ( $content['/nino/modules'] ?? [] ) ) );

		return $content;
	}, [] );
	$c = mntRequest( $where );
	$reversed = (array) ( (array) \Nino\Filesystem::getFileContent( $c, '/config.php', [] ) )['/nino/modules'];
	check( 'the modules of the project start in the order opposite to the one the features were switched on in ('. count( $reversed ). ' of them)', count( $reversed ) > 5 && array_values( $reversed ) === array_reverse( array_values( $was ) ) );

	[ $open, $site, $odd ] = mntRoutes( mntServe( $where, 'GET', '/about-us' )[4] );
	$expected = array_merge( MNT_OPEN, MNT_PROBE_OPEN );
	sort( $open );
	sort( $expected );
	check( 'with the modules in the other order the same '. count( $expected ). ' routes carry maintenance false, and no other', $open === $expected && $odd === [] );

	mntSwitch( $where, true );
	$answers = [];

	foreach( [ 'GET /portal' => [ 'GET', '/portal' ], 'GET /portal/news/today (a route with a star)' => [ 'GET', '/portal/news/today' ], 'GET /portal/Info_Seite' => [ 'GET', '/portal/Info_Seite' ], 'GET /.members/login' => [ 'GET', '/.members/login' ], 'POST /.members/login' => [ 'POST', '/.members/login' ], 'GET /crm' => [ 'GET', '/crm' ] ] as $label => [ $method, $uri ] )
		$answers[$label] = mntServe( $where, $method, $uri );

	foreach( $answers as $label => $answer )
		check( $label. ' is not the maintenance page with the modules in the other order ('. $answer[0]. ')', $answer[0] !== 503 && $answer[3] === false );

	$about = mntServe( $where, 'GET', '/about-us' );
	check( 'a page of the website is the maintenance page with the modules in the other order', $about[0] === 503 && $about[3] === true );
}
catch( \Throwable $e ) {
	mntCrashed( 'the order', $e );
}

/*	The module as it is registered: it ends the request itself, so each request goes to a process of its own	*/
try {

	[ $where, $S ] = mntWorld( 'registered' );
	mntSwitch( $where, true );

	$serve = static function( string $method, string $uri, array $cookies = [] ) use ( $where, $features, $root ): array {

		$out = $where. '/served-'. bin2hex( random_bytes( 4 ) ). '.json';
		$command = [ PHP_BINARY, '-d', 'error_reporting=-1', __FILE__, 'serve-worker', $features, $where, $method, $uri, $out, json_encode( $cookies ) ];
		$process = proc_open( $command, [ 0 => [ 'pipe', 'r' ], 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, null, [ 'NINO_ROOT' => $root ] + $_ENV + [ 'PATH' => (string) getenv( 'PATH' ) ] );
		fclose( $pipes[0] );
		stream_get_contents( $pipes[1] );
		stream_get_contents( $pipes[2] );
		proc_close( $process );

		return is_file( $out ) === true ? (array) json_decode( (string) file_get_contents( $out ), true ) : [];
	};

	$page = $serve( 'GET', '/about-us' );
	check( 'the registered module ends the request at a page of the website: 503 and the page of maintenance, the request does not go on to the page', ( $page['status'] ?? 0 ) === 503 && ( $page['went'] ?? false ) === false && str_contains( (string) ( $page['body'] ?? '' ), 'about us' ) === false && ( $page['body'] ?? '' ) !== '' );
	$crmPage = $serve( 'GET', '/crm' );
	check( 'the registered module lets the page of the CRM through: the request goes on to its route', ( $crmPage['went'] ?? false ) === true && ( $crmPage['status'] ?? 0 ) === 200 );
	$portal = $serve( 'GET', '/portal' );
	check( 'the registered module lets the start page of the portal through', ( $portal['went'] ?? false ) === true && ( $portal['status'] ?? 0 ) !== 503 );
	$signup = $serve( 'POST', '/portal/events/x' );
	check( 'the registered module ends a post below /portal at the maintenance page: the sign-up for a workshop is the website\'s', ( $signup['status'] ?? 0 ) === 503 && ( $signup['went'] ?? false ) === false );
	$login = $serve( 'GET', '/.members/login' );
	check( 'the registered module lets the sign-in of Members through', ( $login['went'] ?? false ) === true && ( $login['status'] ?? 0 ) !== 503 );
}
catch( \Throwable $e ) {
	mntCrashed( 'the registered module', $e );
}

foreach( (array) ( $GLOBALS['mntSandboxes'] ?? [] ) as $folder )
	mntRemove( (string) $folder );

mntRemove( $features );

$done = []; ninoDone( $done );

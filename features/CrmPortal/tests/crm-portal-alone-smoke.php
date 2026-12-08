<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-portal-alone-smoke.php		The portal on its own: a project whose features are Basis, the core, Members and the portal and no other package, over real requests - every request is the one the kernel makes of a request
 *														(\Nino\request()). The packages that dock to the portal are not there, and the kernel knows none of them; every page of the portal and every route of its forms answers a member of a client, a guest of a shared
 *														project and a visitor with no 5xx and no warning, and the page of a project is drawn with no tab. No file of the package names a class of another package, and no template or script of it names a route, an
 *														action or a shortcode of one. A package that enters something at every point of Slots::POINTS gives the same pages whether its init() runs before the one of the portal or after it, and every entry is drawn.
 *														With the portal off, and with its folder gone, the pages of the core are as they were and the data of the portal keep the deletion of a client; with Members off, every route of the portal answers with no
 *														fatal error. One pin for each behaviour, over the structure and never the words. The one pin over the source is the one of the dependencies.
 *
 *	Usage: php features/CrmPortal/tests/crm-portal-alone-smoke.php
 *	       NINO_ROOT=../nino php features/CrmPortal/tests/crm-portal-alone-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$catalogue = dirname( __DIR__, 2 );



/**
 *	Copy a folder with what is in it
 *
 *	@param		string		$from
 *	@param		string		$to
 *
 *	@return 	void
 */
function ptCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $from, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::SELF_FIRST ) as $item ) {

		$target = $to. '/'. substr( (string) $item->getPathname(), strlen( $from ) + 1 );

		if( $item->isDir() === true )
			mkdir( $target, 0755, true );
		else {
			copy( (string) $item->getPathname(), $target );

			// A file of a bundle that is as new as the bundle is "racy": its stamp has its content in it until the next second, and the stamp in the address of the bundle changes between two requests of the same page. The copies are as old as they have to be to have a steady one
			touch( $target, 1700000000 );
		}
	}
}

/**
 *	Take a folder of the suite away with what is in it
 *
 *	@param		string		$folder
 *
 *	@return 	void
 */
function ptRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it, with the session of whoever is signed in
 *
 *	@param		string		$sandbox							The directory of the project
 *	@param		array|null	$session						What the session holds; null for a visitor
 *	@param		array 		$set									What the request has before the modules are initialised
 *
 *	@return 	array
 */
function ptRequest( string $sandbox, ?array $session = null, array $set = [] ): array {

	$_SESSION = $session ?? [];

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
	$appData['./nino/test/sandbox']						= $sandbox;
	$appData																	= $set + ( $GLOBALS['ptSet'] ?? [] ) + $appData;

	// The modules of the kernel that draw a page are on, after the ones the features brought
	foreach( (array) ( $GLOBALS['ptModules'] ?? [] ) as $module )
		if( in_array( $module, $appData['/nino/modules'], true ) === false )
			$appData['/nino/modules'][] = $module;

	\Nino\Html::init( $appData );
	\Nino\Html::addFills( $appData, [ '[[/project/website/general/url]]' => 'example.org', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'Example Studio', '[[/module/localepicker/menu/title]]' => 'Language', '[[/_nino/webpage/portal/probe/name]]' => 'Probe', '[[/_nino/webpage/portal/dotfail/name]]' => 'Dotfail', '[[/_nino/webpage/portal/hidden/name]]' => 'Hidden' ], '*' );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ): void {

		$GLOBALS['ptMails'][] = $mail;
		$mail['sent'] = true;
	} );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );

	return $appData;
}

const PT_ACCOUNTS = [
	'admin@example.org'		=> [ 'admin password', [ '/*' ] ],
	'crm@example.org'			=> [ 'crm password', [ '/_admin/crm/manage' ] ],
	'plain@example.org'		=> [ 'plain password', [] ],
	'members@example.org'	=> [ 'members password', [ '/_admin/crm/manage', '/_admin/members/manage' ] ],
];

/**
 *	A project with Basis, the core, Members and the package switched on, the accounts of the workbench of the suite and the routes of the four pages the portal names
 *
 *	@param		string		$name
 *	@param		array 		$only					The features to switch on, in order
 *	@param		bool			$pages				Whether the project has the routes of the pages
 *
 *	@return 	array											[ the directory of the project, the sessions of the accounts of the workbench by their address ]
 */
function ptWorld( string $name, array $only = [ 'basis', 'crm', 'members', 'crm-portal' ] ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['ptSandboxes'][] = ninoSandboxDir( $project );

	foreach( $only as $key )
		\Nino\Features::activate( $project, $key );

	$where = ninoSandboxDir( $project );

	$a = ptRequest( $where );
	$sessions = [];

	foreach( PT_ACCOUNTS as $mail => [ $password, $perms ] )
		\Nino\Auth::insertUser( $a, $mail, $password, $perms );

	foreach( PT_ACCOUNTS as $mail => [ $password ] ) {
		$b = ptRequest( $where );
		\Nino\Auth::loginUser( $b, $mail, $password );
		$sessions[$mail] = $_SESSION;
	}

	// The workbench opened by its owner, as a site has it: the guard of the workbench writes the base texts of the kernel ([[/project/mail/address/envelope]] and the rest) once, on its first guarded request
	$b = ptRequest( $where, $sessions['admin@example.org'] );
	$request = ninoVisit( $b, '/_admin/', 'GET' );
	\Nino\Admin\Admin::guard( $b, $request ) === true || exit( "the suite cannot open the workbench of the world ". $name. "\n" );

	check( 'the world of the suite, '. $name. ', starts with no warning or notice of PHP', ninoWarnings() === [] );

	return [ $where, $sessions ];
}

/**
 *	One request of the site, the way the server hands it over: the route, the callbacks of the response - the gate of Members, the gate of the portal, the guard of the token among them -, and the work the outbox leaves for after
 *	the answer. The session of whoever is there goes in, and what the request leaves in it comes out
 *
 *	@param		string		$where
 *	@param		array|null	&$session			Whoever is signed in; changed by the request
 *	@param		string		$uri
 *	@param		string		$method
 *	@param		array 		$post					What the form posts; the token of the session is added unless it holds '_csrf'
 *	@param		array 		$o						set (what the request has before its modules start), host (the Host header), token (false: none is posted), ip, agent
 *
 *	@return 	array											[ status, headers, body, the app data of the request ]
 */
function ptServe( string $where, ?array &$session, string $uri, string $method = 'GET', array $post = [], array $o = [] ): array {

	$a = ptRequest( $where, $session, (array) ( $o['set'] ?? [] ) );

	$_POST = $post + ( $method === 'POST' && ( $o['token'] ?? true ) !== false ? [ '_csrf' => \Nino\Csrf::getToken( $a ) ] : [] );
	$_SERVER['REMOTE_ADDR'] = (string) ( $o['ip'] ?? '127.0.0.1' );
	$_SERVER['REQUEST_METHOD'] = $method;
	$server = [ 'REMOTE_ADDR' => (string) ( $o['ip'] ?? '127.0.0.1' ), 'HTTP_USER_AGENT' => (string) ( $o['agent'] ?? 'Smoke/1.0 (Test)' ) ];

	if( isset( $o['host'] ) === true )
		$server['HTTP_HOST'] = $o['host'];

	// The request the kernel makes of a request: the route, the callbacks of the response, the language and the drawing of the body, in the order the server runs them
	$request = [ 'REQUEST_METHOD' => $method, 'REQUEST_URI' => $uri ] + $server;

	try {
		$request = \Nino\request( $a, $request );
	}
	catch( \Throwable $e ) {
		$request['/nino/http/response']['statusCode'] = 599;
		$request['/nino/http/response']['body'] = 'thrown '. get_class( $e ). ': '. $e->getMessage();
	}

	// What \Nino\Http::output() does once the answer is finished: the work the answer left, with the clock of the request
	try {
		foreach( \Nino\Http::prepareAfter( $a, $request ) as $work )
			$work();
	}
	catch( \Throwable $e ) {
		echo 'FAIL  - the work after the answer threw '. get_class( $e ). ': '. $e->getMessage(). "\n";
	}

	$_POST = [];
	$session = $_SESSION;

	return [ (int) $request['/nino/http/response']['statusCode'], (array) ( $request['/nino/http/response']['header'] ?? [] ), $request['/nino/http/response']['body'] ?? null, $a ];
}

/**
 *	A question to the project, asked inside a request of its own: the callable is given the app data and its answer comes back. The connection to the database is let go of after it
 *
 *	@param		string		$where
 *	@param		callable	$ask
 *	@param		array|null	$session
 *	@param		array 		$set
 *
 *	@return 	mixed
 */
function ptAsk( string $where, callable $ask, ?array $session = null, array $set = [] ): mixed {

	$a = ptRequest( $where, $session, $set );
	$answer = $ask( $a );
	\Nino\Modules\Crm\Db::close( $a );

	return $answer;
}

/**
 *	A new window for every cap that a mail of a client counts against: the cap of mails an hour of the address of the visitor, the sign-in counters of Members, the keys of the outbox - which a request of the same
 *	mail would meet ten minutes after it went out - and the states of the mails delivered
 *
 *	@param		string		$where
 *
 *	@return 	void
 */
function ptFresh( string $where ): void {

	ptAsk( $where, static function( array &$a ): void {

		ninoCounterSet( $a, 'ratelimit', [] );
		ninoCounterSet( $a, 'members-tries', [] );
		@unlink( \Nino\Filesystem::path( $a, \Nino\MailQueue::KEYS ) );
		@unlink( \Nino\Filesystem::path( $a, '/data/mail-states.php' ) );
		clearstatcache();
	} );
}

/**
 *	The rows of a table of the CRM, as a question to the project
 *
 *	@param		string		$where
 *	@param		string		$sql
 *	@param		array 		$params
 *
 *	@return 	array
 */
function ptRows( string $where, string $sql, array $params = [] ): array {

	return ptAsk( $where, static fn( array &$a ): array => \Nino\Modules\Crm\Db::rows( $a, $sql, $params ) );
}

/**
 *	Make a client, as the endpoint does, and answer it
 *
 *	@param		string		$where
 *	@param		array 		$fields
 *
 *	@return 	array											The client as Clients::get() has it
 */

function ptClient( string $where, array $fields = [] ): array {

	return ptAsk( $where, static function( array &$a ) use ( $fields ): array {

		$made = \Nino\Modules\Crm\Clients::add( $a, $fields + [ 'company' => 'Ada Ltd' ] );

		return is_array( $made ) === true ? array_diff_key( $made, [ 'packages' => 1 ] ) : [];
	} );
}

/**
 *	A project of a client, made as a package makes one
 *
 *	@param		string		$where
 *	@param		int				$clientId
 *	@param		string		$title
 *
 *	@return 	string										The id of the project
 */
function ptProject( string $where, int $clientId, string $title = 'Website' ): string {

	return ptAsk( $where, static function( array &$a ) use ( $clientId, $title ): string {

		$made = \Nino\Modules\Crm\Projects::add( $a, $clientId, [ 'title' => $title ], [ 'source' => 'crm-portal', 'text' => 'The suite made a project' ] );

		return is_array( $made ) === true ? (string) $made['project']['id'] : '';
	} );
}

/**
 *	An account of a client in Members, linked as the portal links it, and signed in the way a member does it: the link is asked for and shown, followed, and the button pressed
 *
 *	@param		string		$where
 *	@param		array 		$client				As Clients::get() has it
 *	@param		string		$email
 *	@param		string		$name
 *	@param		bool			$signIn				Whether the member signs in; the session is answered
 *
 *	@return 	array											[ the account as accountsDetailed() has it, the session of the member ]
 */
function ptMember( string $where, array $client, string $email, string $name = '', bool $signIn = true ): array {

	ptFresh( $where );

	$account = ptAsk( $where, static function( array &$a ) use ( $client, $email, $name ): array {

		$made = \Nino\Modules\CrmPortal\Accounts::invite( $a, $client + [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $client['number'] ) ], $email, $name, false );

		return is_array( $made ) === true ? $made : [];
	} );

	$session = [];

	if( $signIn === false || ( $account['link'] ?? '' ) === '' )
		return [ $account['account'] ?? [], $session ];

	$token = (string) preg_replace( '~^.*\?t=~', '', (string) $account['link'] );
	ptServe( $where, $session, '/.members/login?t='. $token );
	ptServe( $where, $session, '/.members/confirm', 'POST', [ 'token' => $token ] );

	return [ $account['account'], $session ];
}

/**
 *	Put a module in or out of the list of the project, as the old suite does: Features::deactivate() is refused for a package another one requires
 *
 *	@param		string		$where
 *	@param		string		$key
 *	@param		bool			$active
 *
 *	@return 	void
 */
function ptSwitch( string $where, string $key, bool $active ): void {

	$a = ptRequest( $where );
	$module = (string) \Nino\Features::get( $a, $key )['module'];

	\Nino\Filesystem::mutate( $a, '/config.php', static function( mixed $content ) use ( $module, $active ): array {

		$content = is_array( $content ) === true ? $content : [];
		$listed = array_values( array_filter( (array) ( $content['/nino/modules'] ?? [] ), static fn( mixed $one ): bool => $one !== $module ) );
		$content['/nino/modules'] = $active === true ? array_merge( $listed, [ $module ] ) : $listed;

		return $content;
	}, [] );
}

/**
 *	One post to the endpoint of the CRM, the way the page makes it
 *
 *	@param		string		$where
 *	@param		array|null	$session			The session of an account of the workbench
 *	@param		string		$action
 *	@param		mixed			$data
 *	@param		array 		$o						token (null: the token of the session; '' none), set, hook
 *
 *	@return 	array											[ status, body, the app data of the request, the request ]
 */
function ptPost( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	$a = ptRequest( $where, $session, (array) ( $o['set'] ?? [] ) );

	if( isset( $o['hook'] ) === true )
		$o['hook']( $a );

	$token = array_key_exists( 'token', $o ) === true ? (string) $o['token'] : \Nino\Csrf::getToken( $a );
	$server = [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json' ];

	if( $token !== '' )
		$server['HTTP_X_CSRF_TOKEN'] = $token;

	if( isset( $o['host'] ) === true )
		$server['HTTP_HOST'] = $o['host'];

	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$request = ninoVisit( $a, '/crm/api', 'POST', $server );
	$request['/nino/http/request']['body'] = json_encode( [ 'action' => $action, 'data' => $data ] );
	$posted = $_POST;
	$_POST = [];

	try {
		\Nino\Http::response( $a, $request );
	}
	catch( \Throwable $e ) {
		$request['/nino/http/response']['statusCode'] = 599;
		$request['/nino/http/response']['body'] = [ 'thrown' => get_class( $e ), 'message' => $e->getMessage() ];
	}
	finally {
		$_POST = $posted;
	}

	try {
		foreach( \Nino\Http::prepareAfter( $a, $request ) as $work )
			$work();
	}
	catch( \Throwable $e ) {
		echo 'FAIL  - the work after the answer threw '. get_class( $e ). ': '. $e->getMessage(). "\n";
	}

	$body = $request['/nino/http/response']['body'] ?? null;
	$body = is_array( $body ) === true ? json_decode( (string) json_encode( $body ), true ) : $body;

	return [ (int) $request['/nino/http/response']['statusCode'], $body, $a, $request ];
}

/**
 *	The status and the code of a post, for a pin that asks nothing more
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$action
 *	@param		mixed			$data
 *	@param		array 		$o
 *
 *	@return 	string										'400 crm_portal_account' - the status and the code ('-' for none)
 */
function ptAnswer( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): string {

	[ $status, $body ] = ptPost( $where, $session, $action, $data, $o );

	return $status. ' '. ( is_array( $body ) === true && is_string( $body['code'] ?? null ) === true ? $body['code'] : '-' );
}

$features = sys_get_temp_dir(). '/nino-crm-portal-alone-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static function() use ( $features ): void {
	ptRemove( $features );
} );

// Basis is what Members requires; the core, Members and the portal are the three packages of the project, and no other package is in the directory of the features
foreach( [ 'Basis', 'Crm', 'Members', 'CrmPortal' ] as $name )
	ptCopy( $catalogue. '/'. $name, $features. '/'. $name );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-portal-alone-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

$GLOBALS['ptMails'] = [];

// The modules of the kernel that draw a page: the scaffold, the bundles, the token, the language picker
$GLOBALS['ptModules'] = [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Localepicker', '\\Nino\\Modules\\Navigation' ];

/*TESTS*/

/**
 *	The fields a browser would send for a form of a page: the hidden fields, the values the inputs hold, the option a list shows; what the test types is given as $typed. The token is left to the request
 *
 *	@param		array 		$page					An answer of ptServe()
 *	@param		string		$action				The action of the form
 *	@param		array 		$typed
 *
 *	@return 	array
 */
function apFill( array $page, string $action, array $typed = [] ): array {

	$dom = new \DOMDocument();
	@$dom->loadHTML( '<?xml encoding="utf-8"?>'. (string) $page[2] );
	$xpath = new \DOMXPath( $dom );
	$form = $xpath->query( '//form[@action="'. $action. '"]' )->item( 0 );

	if( $form === null )
		return [ '__no_form' => $action ];

	$fields = [];

	foreach( $xpath->query( './/input[@name]|.//textarea[@name]|.//select[@name]', $form ) as $node ) {

		$name = $node->getAttribute( 'name' );

		if( $name === '_csrf' || ( $node->nodeName === 'input' && in_array( $node->getAttribute( 'type' ), [ 'checkbox', 'radio', 'submit' ], true ) === true ) )
			continue;

		if( $node->nodeName === 'select' ) {

			$option = $xpath->query( './/option[@selected]', $node )->item( 0 ) ?? $xpath->query( './/option', $node )->item( 0 );
			$fields[$name] = $option === null ? '' : $option->getAttribute( 'value' );
		}
		else
			$fields[$name] = $node->nodeName === 'textarea' ? $node->textContent : $node->getAttribute( 'value' );
	}

	$boxes = [];

	foreach( $xpath->query( './/input[@type="checkbox"][@name]', $form ) as $node )
		$boxes[$node->getAttribute( 'name' )] = $node->getAttribute( 'value' );

	// A name the form does not have is sent as a name nobody reads, so that the request the test makes is the one the page lets a person make
	foreach( $typed as $name => $value ) {

		if( isset( $boxes[$name] ) === true ) {

			if( $value === true )
				$fields[$name] = $boxes[$name];
		}
		else if( array_key_exists( $name, $fields ) === true )
			$fields[$name] = (string) $value;
		else
			$fields['__missing_'. $name] = $value;
	}

	return $fields;
}

/**
 *	A client with an account of Members and a project of its own, and a second one that shares a project with it
 *
 *	@param		string		$where
 *	@param		string		$tag					Makes the names of the two clients and their addresses
 *
 *	@return 	array											ann and ben (the client, the session of its member), the projects: own, done, ben's own and the shared one
 */
function apMake( string $where, string $tag ): array {

	$made = [];

	foreach( [ 'ann' => 'Ann', 'ben' => 'Ben' ] as $key => $name ) {

		$client = ptClient( $where, [ 'company' => $name. ' Ltd '. $tag, 'name' => $name, 'street' => 'Main 1', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE', 'email' => 'billing-'. $key. $tag. '@client.example' ] );
		[ $account, $session ] = ptMember( $where, $client, $key. $tag. '@client.example', $name );
		$made[$key] = [ $client, $session, $account ];
	}

	$made['own'] = ptProject( $where, (int) $made['ann'][0]['id'], 'Album' );
	$made['done'] = ptProject( $where, (int) $made['ann'][0]['id'], 'Old job' );
	$made['theirs'] = ptProject( $where, (int) $made['ben'][0]['id'], 'Ben secret job' );
	$made['shared'] = ptProject( $where, (int) $made['ben'][0]['id'], 'Shared with Ann' );

	ptAsk( $where, static function( array &$a ) use ( $made ): void {

		\Nino\Elements::updateElement( $a, '/crm-projects/'. $made['done'], [ 'done' => true ], '*' );
		\Nino\Modules\Crm\Projects::share( $a, $made['shared'], (int) $made['ann'][0]['id'], [ 'source' => 'crm-portal' ] );
	} );

	return $made;
}

/**
 *	Every request of a list for every person of a list: the status of each, none of them changes the session of the person
 *
 *	@param		string		$where
 *	@param		array 		$people				name => session
 *	@param		array 		$requests			A list of [ method, uri, post ]
 *
 *	@return 	array											'<person> <method> <uri>' => status
 */
function apSweep( string $where, array $people, array $requests ): array {

	$answers = [];

	foreach( $people as $person => $session )
		foreach( $requests as [ $method, $uri, $post ] ) {

			$copy = $session;
			$answers[$person. ' '. $method. ' '. $uri] = ptServe( $where, $copy, $uri, $method, $post )[0];
		}

	return $answers;
}

/**
 *	An answer of a sweep with its keys in order, for a comparison that does not care for the order the requests were made in
 *
 *	@param		array 		$answers
 *
 *	@return 	array
 */
function ptSorted( array $answers ): array {

	ksort( $answers );

	return $answers;
}

// The files of the app on the home screen: answers of the portal that look at nobody. The two sizes of the picture the owner uploads are not there while there is none
const AP_APP = [ '/portal/manifest.webmanifest', '/portal/icon.svg', '/portal/icon.png' ];
const AP_PICTURE = [ '/portal/icon-192.png', '/portal/icon-512.png' ];

// The pages of the core that the portal leaves as they are when it is not there: the workbench, its list of things to do, their manifests and the icon
const AP_CORE = [ '/crm', '/crm/todo', '/crm/manifest.webmanifest', '/crm/todo/manifest.webmanifest', '/crm/icon.svg' ];

const AP_PAGES = [ '/portal', '/portal/projects', '/portal/projekte', '/portal/my-data', '/portal/meine-daten', '/portal/privacy', '/portal/datenschutz', '/portal?welcome=1', ...AP_APP, ...AP_PICTURE ];

// What answers nobody at all in a project that has no host of the portal and no package that enters a fragment: the file of the robots of the host, the answer of the host and a fragment that nobody entered
const AP_QUIET = [ '/portal/robots.txt', '/.crm/portal/host', '/.crm/portal/fragment?key=probe' ];

// The routes of the forms, the one that signs the devices out last: it ends the sessions of the account
const AP_FORMS = [ '/.crm/portal/privacy', '/.crm/portal/data', '/.crm/portal/address', '/.crm/portal/address/code', '/.crm/portal/language', '/.crm/portal/consent/revoke', '/.crm/portal/message/dismiss', '/.crm/portal/problem', '/.crm/portal/welcome', '/.crm/portal/devices' ];

/**
 *	The requests of a round that are asked as a person who is signed in: the pages, what answers nobody, and the page of each project - the own one, a done one, one of another client, the shared one, one that is none, with a tab
 *	nobody entered and with the address of a file nobody entered
 *
 *	@param		array 		$made
 *
 *	@return 	array											A list of [ method, uri, post ]
 */
function apGets( array $made ): array {

	$projects = [ $made['own'], $made['done'], $made['theirs'], $made['shared'], 'nope' ];
	$uris = array_merge( AP_PAGES, AP_QUIET, array_map( static fn( string $id ): string => '/portal/projects?project='. $id, $projects ), [ '/portal/projects?project='. $made['own']. '&tab=probe', '/portal/projects?project='. $made['own']. '&file=7' ] );

	return array_map( static fn( string $uri ): array => [ 'GET', $uri, [] ], $uris );
}

/**
 *	The routes of the forms with what a form of the page that has it holds: the fields of the form as the browser would send them, and what a person types where the route asks for something
 *
 *	@param		string		$where
 *	@param		array 		$session
 *
 *	@return 	array											A list of [ method, uri, post ], the forms the pages of the account do not draw with what the route reads
 */
function apPosts( string $where, array $session ): array {

	$typed = [ '/.crm/portal/problem' => [ 'text' => 'A report of the suite' ], '/.crm/portal/language' => [ 'locale' => 'en_US' ], '/.crm/portal/privacy' => [ 'agree' => true ], '/.crm/portal/address' => [ 'email' => 'new@client.example' ], '/.crm/portal/address/code' => [ 'code' => '000000' ] ];
	$pages = [];

	foreach( [ '/portal/my-data', '/portal/privacy', '/portal' ] as $uri ) {

		$copy = $session;
		$pages[] = ptServe( $where, $copy, $uri );
	}

	$requests = [];

	foreach( AP_FORMS as $route ) {

		$post = [ 'text' => 'A report of the suite', 'locale' => 'en_US', 'agree' => '1', 'page' => '/portal' ];

		foreach( $pages as $page )
			if( str_contains( (string) $page[2], 'action="'. $route. '"' ) === true ) {
				$post = apFill( $page, $route, $typed[$route] ?? [] );
				break;
			}

		$requests[] = [ 'POST', $route, $post ];
	}

	return $requests;
}

/**
 *	One round: two clients with an account each and a project each - one shared with the other -, every page and every route of the forms asked by the member that owns the shared project, by the guest that reads it and by
 *	a visitor. With the texts the owner writes - the privacy text, the sentences of the consents, a message, the legal links - the gate holds both accounts at the privacy text until they have agreed
 *
 *	@param		string		$where
 *	@param		string		$tag					Makes the names of the clients and the addresses of the accounts
 *	@param		bool			$texts				Whether the owner has written the texts
 *
 *	@return 	array											made, pending (the statuses of the gate, with the texts), gets, posts, warnings
 */
function apRound( string $where, string $tag, bool $texts ): array {

	foreach( $texts === true ? [ 'privacy_text' => "Privacy\n\nWe keep what you tell us.", 'consent_social' => 'We may show the work.', 'consent_archive' => 'We may keep the work.', 'portal_message' => 'A message of the owner', 'portal_legal' => '1', 'bug_report' => 'data' ] : [] as $key => $value )
		ptAsk( $where, static fn( array &$a ): mixed => \Nino\Modules\Crm\Settings::set( $a, $key, $value ) );

	$made = apMake( $where, $tag );
	ninoWarnings();
	$visitor = [];
	$people = [ 'member' => $made['ben'][1], 'guest' => $made['ann'][1], 'visitor' => $visitor ];
	$round = [ 'made' => $made, 'pending' => [] ];

	if( $texts === true ) {

		$round['pending'] = apSweep( $where, $people, apGets( $made ) );

		// Both accounts agree to the privacy text, with the form of the page that asks for it
		foreach( [ 'member', 'guest' ] as $who ) {

			$page = ptServe( $where, $people[$who], '/portal/datenschutz' );
			$round['agreed'][$who] = ptServe( $where, $people[$who], '/.crm/portal/privacy', 'POST', apFill( $page, '/.crm/portal/privacy', [ 'agree' => true ] ) )[0];
		}
	}

	$round['gets'] = apSweep( $where, $people, apGets( $made ) );

	// The pages of the projects as each of them reads them: what the pages say is read before the routes of the forms end the sessions
	$round['pages'] = [];

	foreach( [ 'member' => [ $made['shared'] ], 'guest' => [ $made['own'], $made['shared'], $made['theirs'], 'nope' ], 'visitor' => [ $made['own'] ] ] as $who => $ids )
		foreach( $ids as $id ) {

			$copy = $people[$who];
			$answer = ptServe( $where, $copy, '/portal/projects?project='. $id );
			$round['pages'][$who. ' '. $id] = [ $answer[0], $answer[1], (string) $answer[2] ];
		}

	$round['posts'] = [];

	foreach( [ 'member', 'guest', 'visitor' ] as $who )
		$round['posts'] += apSweep( $where, [ $who => $people[$who] ], $who === 'visitor' ? array_map( static fn( string $route ): array => [ 'POST', $route, [ 'text' => 'A report of the suite' ] ], AP_FORMS ) : apPosts( $where, $people[$who] ) );

	$round['warnings'] = ninoWarnings();

	return $round;
}

echo "\nA project with the core, Members and the portal only\n";

[ $w, $sessions ] = ptWorld( 'alone' );
ptAsk( $w, static fn( array &$a ): mixed => \Nino\Features::saveSettings( $a, 'members', [ 'paths' => [ '/portal' ], 'start' => '/portal' ] ) );
$GLOBALS['ptSet'] = [ './crm/portal/greeting/clock' => gmmktime( 9, 30, 0, 3, 4, 2026 ) ];

$others = [ 'files', 'pdf', 'sign', 'events', 'crm-files', 'crm-documents', 'crm-dates', 'crm-pdf', 'crm-mediareview', 'crm-workshops', 'crm-portal-probe' ];
$classes = [ 'Files', 'Review', 'Events', 'Sign', 'Pdf', 'CrmFiles', 'CrmDocuments', 'CrmDates', 'CrmPdf', 'CrmMediareview', 'CrmWorkshops', 'CrmPortalProbe' ];
$state = ptAsk( $w, static fn( array &$a ): array => [
	array_values( array_map( static fn( string $key ): bool => \Nino\Features::get( $a, $key ) !== null, [ 'basis', 'crm', 'members', 'crm-portal' ] ) ),
	array_values( array_unique( array_map( static fn( string $key ): bool => \Nino\Features::get( $a, $key ) !== null, $others ) ) ),
	array_values( array_unique( array_map( static fn( string $class ): bool => class_exists( '\\Nino\\Modules\\'. $class ), $classes ) ) ),
	array_values( array_unique( array_map( static fn( string $key ): bool => \Nino\Modules\Crm::featureOn( $a, $key ), $others ) ) ),
	array_map( static fn( string $key ): bool => \Nino\Modules\Crm::featureOn( $a, $key ), [ 'crm', 'members', 'crm-portal' ] ),
] );
check( 'the project has Basis, the core, Members and the portal; the kernel knows none of the packages that dock to the portal - no feature of files, pdf, sign, events or any other crm-... - and no class of one, and the core says none of them is on',
	$state === [ [ true, true, true, true ], [ false ], [ false ], [ false ], [ true, true, true ] ] );
$dirs = array_values( array_diff( (array) scandir( $features ), [ '.', '..' ] ) );
sort( $dirs );
check( '...and the directory of the features of the run holds nothing but those four', $dirs === [ 'Basis', 'Crm', 'CrmPortal', 'Members' ] );

echo "\nEvery page and every route of the forms, for a member, a guest and a visitor\n";

$has = static fn( array $page, string $needle ): bool => str_contains( $page[2], $needle );

foreach( [ [ false, 'with the settings as they come' ], [ true, 'with the texts of the owner written' ] ] as [ $texts, $label ] ) {

	$round = apRound( $w, $texts === true ? 'b' : 'a', $texts );
	$made = $round['made'];
	$requests = count( apGets( $made ) );

	// What each person is answered: a member and a guest the pages and the nothing of what no package entered, a visitor the door - the files of the app are for everybody
	$expected = [];

	foreach( apGets( $made ) as [ , $uri ] ) {

		$app = in_array( $uri, AP_APP, true );
		$quiet = in_array( $uri, array_merge( AP_QUIET, AP_PICTURE ), true );
		$expected['member GET '. $uri] = $expected['guest GET '. $uri] = $quiet ? 404 : 200;
		$expected['visitor GET '. $uri] = $quiet ? 404 : ( $app ? 200 : 401 );
	}

	$pending = [];

	foreach( $expected as $key => $status )
		$pending[$key] = $status === 200 && str_starts_with( $key, 'visitor' ) === false && preg_match( '~ GET /portal/(privacy|datenschutz|manifest\.webmanifest|icon\.svg|icon\.png)$~', $key ) !== 1 ? 303 : $status;

	$posts = [];

	foreach( AP_FORMS as $route )
		$posts['member POST '. $route] = $posts['guest POST '. $route] = 303;

	foreach( AP_FORMS as $route )
		$posts['visitor POST '. $route] = 404;

	$all = array_merge( array_values( $round['gets'] ), array_values( $round['posts'] ), array_values( $round['pending'] ) );
	check( 'a member, a guest and a visitor ask every page and every route of the forms of the portal '. $label. ': '. ( $requests * 3 ). ' requests to the pages and the files of the app, 30 to the routes - no answer is a 5xx or the answer of a thrown exception, and PHP says nothing',
		count( $round['gets'] ) === $requests * 3 && count( $round['posts'] ) === 30 && array_filter( $all, static fn( int $status ): bool => $status >= 500 ) === [] && $round['warnings'] === [] );
	check( '...the pages answer a member and a guest 200, a visitor the door - 401 -, the files of the app everybody, and what no package entered nobody', ptSorted( $round['gets'] ) === ptSorted( $expected ) );
	check( '...the routes of the forms answer the account that is signed in with the redirect to the page they belong to, a visitor 404', ptSorted( $round['posts'] ) === ptSorted( $posts ) );

	if( $texts === true )
		check( '...with the privacy text written the gate holds both accounts at the text until they have agreed: every page but the text itself is the redirect, and the agreement is kept', ptSorted( $round['pending'] ) === ptSorted( $pending ) && $round['agreed'] === [ 'member' => 303, 'guest' => 303 ] );
	else
		check( '...and with no text written there is nothing to agree to: the gate holds nobody', $round['pending'] === [] );

	$own = $round['pages']['guest '. $made['own']];
	$sections = preg_match_all( '~id="crm-project-[a-z0-9-]+"~', $own[2], $found );
	check( 'the page of a project draws with no tab of a package: the page, the overview and nothing else - no row of tabs, no tab, no panel of a package', $own[0] === 200 && str_contains( $own[2], 'data-project="'. $made['own']. '"' ) && $sections === 1 && $found[0] === [ 'id="crm-project-overview"' ]
		&& str_contains( $own[2], 'crm-project__nav' ) === false && str_contains( $own[2], 'data-tab=' ) === false && str_contains( $own[2], 'crm-project__tab' ) === false );
	$shared = $round['pages']['guest '. $made['shared']];
	$mine = $round['pages']['member '. $made['shared']];
	check( 'a project that is released to a client is read as a guest: the page, the pill that says so, and not the client of the project; the client of the project reads it as its own', $shared[0] === 200 && str_contains( $shared[2], 'crm-projects__guest' ) && str_contains( $shared[2], 'crm-overview__fact--client' ) === false && str_contains( $shared[2], 'Ben Ltd' ) === false
		&& $mine[0] === 200 && str_contains( $mine[2], 'crm-projects__guest' ) === false );
	$foreign = [ $round['pages']['guest '. $made['theirs']], $round['pages']['guest nope'] ];
	check( 'the project of another client and a project that is none are the list with the one sentence that the project is unknown - nothing of the project', array_filter( $foreign, static fn( array $page ): bool => $page[0] !== 200 || substr_count( $page[2], 'role="alert"' ) !== 1 || str_contains( $page[2], 'Ben secret job' ) === true ) === [] );
	$door = $round['pages']['visitor '. $made['own']];
	check( 'a visitor who asks for a project is answered with the door and nothing of the project', $door[0] === 401 && str_contains( $door[2], 'crm-door__card' ) && str_contains( $door[2], 'Album' ) === false );
}

$accounts = ptRows( $w, 'SELECT welcomed, locale FROM client_accounts' );
check( 'the routes of the forms reach the database: each of the four accounts of the two rounds reported a problem, took the language it chose and closed the lightbox of its first visit, and the two that had a message of the owner took it away',
	count( $accounts ) === 4 && array_filter( $accounts, static fn( array $row ): bool => $row['welcomed'] === '' || $row['locale'] !== 'en_US' ) === [] && ptRows( $w, 'SELECT COUNT(*) AS n FROM portal_problems' )[0]['n'] === 4 && ptRows( $w, 'SELECT COUNT(*) AS n FROM portal_dismissals' )[0]['n'] === 2 );

echo "\nThe portal names no other package\n";

// The files of the package that are code or markup the project runs: not the tests, which name the packages that dock to the portal on purpose
$read = [ 'php' => [], 'tpl' => [], 'js' => [] ];

foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $catalogue. '/CrmPortal', \FilesystemIterator::SKIP_DOTS ) ) as $item ) {

	$relative = substr( (string) $item->getPathname(), strlen( $catalogue. '/CrmPortal/' ) );
	$extension = strtolower( (string) pathinfo( $relative, PATHINFO_EXTENSION ) );

	if( str_starts_with( $relative, 'tests/' ) === false && isset( $read[$extension] ) === true )
		$read[$extension][$relative] = (string) file_get_contents( (string) $item->getPathname() );
}

check( 'the files read are the code, the templates and the scripts of the package: its class, a page, the scripts of the surface', isset( $read['php']['CrmPortal.php'], $read['php']['Slots/Slots.php'] ) && isset( $read['tpl']['install/templates/portal/start.tpl'] ) && isset( $read['js']['assets/portal.js'], $read['js']['Surface/assets/crm-portal.js'] ) && count( $read['tpl'] ) > 100 );

$classPattern = '~Nino\\\\{1,2}Modules\\\\{1,2}(?:(?:Files|Review|Events|Sign|Pdf)(?![A-Za-z0-9])|Crm(?!Portal(?![A-Za-z0-9]))[A-Z])~';
$routePattern = '~/\.(?:files|review|sign|events|pdf|documents|dates|workshops|mediareview)(?![A-Za-z0-9-])|/\.crm/(?:files|review|sign|events|pdf|xml|documents|dates|workshops|mediareview)(?![A-Za-z0-9-])|\.events\.ics~';
$actionPattern = '~(?<![A-Za-z0-9-])crm-(?:files|documents|dates|pdf|mediareview|workshops|sign|events|review)/~';
$shortcodePattern = '~\[(?:files-|sign-|events?[\] -]|event-|crm-(?:files|documents|dates|pdf|mediareview|workshops|sign|events|review)[\] -])~';

check( 'no PHP file of the package names a class of the packages that dock to it: not Files, Review, Events, Sign or Pdf of Nino\Modules, and not a class of a package of the CRM but its own',
	array_keys( array_filter( $read['php'], static fn( string $code ): bool => preg_match( $classPattern, $code ) === 1 ) ) === [] );
check( 'no template and no script names a route, an action or a shortcode of another package',
	array_keys( array_filter( $read['tpl'] + $read['js'], static fn( string $code ): bool => preg_match( $routePattern, $code ) === 1 || preg_match( $actionPattern, $code ) === 1 || preg_match( $shortcodePattern, $code ) === 1 ) ) === [] );

echo "\nThe pages of the core with the portal off, and with it gone\n";


/**
 *	The pages of the core as the owner of the workbench reads them, with what a session holds taken out: the token of the page
 *
 *	@param		string		$where
 *	@param		array 		$session
 *
 *	@return 	array											uri => [ status, body ]
 */
function apCore( string $where, array $session ): array {

	$pages = [];

	foreach( AP_CORE as $uri ) {

		$copy = $session;
		$answer = ptServe( $where, $copy, $uri );
		$pages[$uri] = [ $answer[0], (string) preg_replace( '~"csrf":"[0-9a-f]{64}"~', '"csrf":"T"', (string) $answer[2] ) ];
	}

	return $pages;
}

[ $plain, $plainSessions ] = ptWorld( 'plain', [ 'basis', 'crm', 'members' ] );
$core = apCore( $plain, $plainSessions['crm@example.org'] );
$onCore = apCore( $w, $sessions['crm@example.org'] );
check( 'the project the pages are compared with has the core and Members and no portal: the pages of the workbench and of its todo list, their manifests and the icon, all answered 200', array_keys( $core ) === AP_CORE && array_values( array_unique( array_column( $core, 0 ) ) ) === [ 200 ] );
check( '...and with the portal on the page of the workbench is not the same: it links the style sheet and the script of the portal, which the comparison below looks for', $onCore['/crm'][1] !== $core['/crm'][1] && preg_match( '~/crm/assets/[0-9a-f]+-crm-portal\.(css|js)~', $onCore['/crm'][1] ) === 1 );

$routeConfig = (array) ptAsk( $w, static fn( array &$a ): array => (array) \Nino\Filesystem::getFileContent( $a, '/config.php', [] ) );
$pageRoutes = array_filter( (array) ( $routeConfig['/nino/http/routes'] ?? [] ), static fn( mixed $route, string $key ): bool => str_starts_with( $key, 'GET://portal' ) === true && is_array( $route ) === true && isset( $route['body'] ) === true && str_starts_with( (string) $route['body'], '[template /templates/page-portal' ) === true, ARRAY_FILTER_USE_BOTH );
check( 'the seven routes of the pages that the unit installs name the feature crm-portal, as config.php has them after the activation', array_keys( $pageRoutes ) === [ 'GET://portal', 'GET://portal/projects', 'GET://portal/projekte', 'GET://portal/my-data', 'GET://portal/meine-daten', 'GET://portal/privacy', 'GET://portal/datenschutz' ] && array_unique( array_column( $pageRoutes, 'feature' ) ) === [ 'crm-portal' ] && count( array_column( $pageRoutes, 'feature' ) ) === 7 );

[ $off, $offSessions ] = ptWorld( 'off' );
$offMade = apMake( $off, 'o' );
ptSwitch( $off, 'crm-portal', false );
ninoWarnings();
$offAdmin = $offSessions['admin@example.org'];
check( 'with the portal switched off the pages of the core are the pages of a project that never had it, byte for byte', apCore( $off, $offSessions['crm@example.org'] ) === $core );
preg_match_all( '~/crm/assets/[0-9a-f]+-crm-portal\.(?:css|js)~', $onCore['/crm'][1], $assets );
$assetAnswers = [];

foreach( [ $w => $sessions, $off => $offSessions ] as $where => $ses ) {

	$assetAnswers[$where] = [];

	foreach( $assets[0] as $uri ) {
		$copy = $ses['crm@example.org'];
		$assetAnswers[$where][] = ptServe( $where, $copy, $uri )[0];
	}
}

check( '...and the files of the portal that the page of the workbench linked with it are there while it is on and are not answered once it is off', count( $assets[0] ) === 2 && $assetAnswers[$w] === [ 200, 200 ] && $assetAnswers[$off] === [ 404, 404 ] );
// The roles of the brand: Design asks the hook by its path, and the portal answers it while it is on - the menu of the portal is drawn in the second colour
$roles = static fn( string $where, array $before ): mixed => ptAsk( $where, static function( array &$a ) use ( $before ): mixed {
	$args = $before;
	return \Nino\Callbacks::registered( $a, '/design/roles' ) === [] ? null : \Nino\Callbacks::doCallbacks( $a, '/design/roles', $args );
} );
check( 'the portal answers the question of Design which roles of the brand the website paints with the second colour, once, after what was answered before it; switched off it does not answer',
	$roles( $w, [] ) === [ 'second' ] && $roles( $w, [ 'accent' ] ) === [ 'accent', 'second' ] && $roles( $w, [ 'second' ] ) === [ 'second' ] && $roles( $off, [] ) === null );
$offWarnings = ninoWarnings();
$visitor = [];
$offGets = apSweep( $off, [ 'member' => $offMade['ben'][1], 'visitor' => $visitor ], array_map( static fn( string $uri ): array => [ 'GET', $uri, [] ], array_merge( AP_PAGES, AP_QUIET ) ) );
$offPosts = apSweep( $off, [ 'member' => $offMade['ben'][1], 'visitor' => $visitor ], array_map( static fn( string $uri ): array => [ 'POST', $uri, [ 'text' => 'A report' ] ], AP_FORMS ) );
check( 'with the portal off no route that it registers answers, a form is the 404 of a route that is not there, each page of its addresses is the 404 of the project, and nothing fails: no 5xx',
	array_values( array_unique( $offPosts ) ) === [ 404 ] && array_values( array_unique( $offGets ) ) === [ 404 ] && array_filter( $offGets + $offPosts, static fn( int $status ): bool => $status >= 500 ) === [] );
check( '...the data of the portal are the data of a package that is not on: the database names it as one with data and no package, and the deletion of a client says so and deletes nothing',
	array_column( (array) ptAsk( $off, static fn( array &$a ): array => (array) \Nino\Modules\Crm\Db::orphans( $a ) ), 'package' ) === [ 'crm-portal' ]
	&& ptAnswer( $off, $offAdmin, 'crm-clients/delete', [ 'id' => (string) $offMade['ann'][0]['id'], 'confirm' => $offMade['ann'][0]['number'] ] ) === '409 crm_package_off'
	&& ptRows( $off, 'SELECT COUNT(*) AS n FROM client_accounts' )[0]['n'] === 2 && ptAnswer( $off, $offAdmin, 'crm-portal/accounts', [ 'id' => (string) $offMade['ann'][0]['id'] ] ) === '404 action' );
ninoWarnings();

// The folder of the package gone: it is still in the list of the modules, and there is nothing to load
ptSwitch( $off, 'crm-portal', true );
rename( $features. '/CrmPortal', $features. '-portal-hidden' );
ninoWarnings();
$goneCore = apCore( $off, $offSessions['crm@example.org'] );
$goneGets = apSweep( $off, [ 'member' => $offMade['ben'][1], 'visitor' => $visitor ], array_map( static fn( string $uri ): array => [ 'GET', $uri, [] ], array_merge( AP_PAGES, AP_QUIET ) ) );
$gonePosts = apSweep( $off, [ 'member' => $offMade['ben'][1], 'visitor' => $visitor ], array_map( static fn( string $uri ): array => [ 'POST', $uri, [ 'text' => 'A report' ] ], AP_FORMS ) );
$goneDelete = ptAnswer( $off, $offAdmin, 'crm-clients/delete', [ 'id' => (string) $offMade['ann'][0]['id'], 'confirm' => $offMade['ann'][0]['number'] ] );
$goneOrphans = array_column( (array) ptAsk( $off, static fn( array &$a ): array => (array) \Nino\Modules\Crm\Db::orphans( $a ) ), 'package' );
$goneWarnings = ninoWarnings();
rename( $features. '-portal-hidden', $features. '/CrmPortal' );
ninoWarnings();
check( 'with the folder of the portal gone the pages of the core are those of a project that never had it, no route of a form answers, no page of its addresses answers, and nothing fails: no 5xx, no warning', $goneCore === $core && array_values( array_unique( $gonePosts ) ) === [ 404 ] && array_values( array_unique( $goneGets ) ) === [ 404 ] && array_filter( $goneGets + $gonePosts, static fn( int $status ): bool => $status >= 500 ) === [] && $goneWarnings === [] );
check( '...the data of the portal are still named as the data of a package that is not there, and the deletion of a client does not go on', $goneOrphans === [ 'crm-portal' ] && $goneDelete === '409 crm_package_data' && ptRows( $off, 'SELECT COUNT(*) AS n FROM client_accounts' )[0]['n'] === 2 );

echo "\nMembers switched off\n";

[ $nm ] = ptWorld( 'no-members' );
ptAsk( $nm, static fn( array &$a ): mixed => \Nino\Features::saveSettings( $a, 'members', [ 'paths' => [ '/portal' ], 'start' => '/portal' ] ) );
$nmMade = apMake( $nm, 'n' );
ptSwitch( $nm, 'members', false );
ninoWarnings();
$nmPeople = [ 'member' => $nmMade['ben'][1], 'guest' => $nmMade['ann'][1], 'visitor' => $visitor ];
$nmGets = apSweep( $nm, $nmPeople, apGets( $nmMade ) );
$nmPosts = apSweep( $nm, $nmPeople, array_map( static fn( string $uri ): array => [ 'POST', $uri, [ 'text' => 'A report', 'agree' => '1', 'locale' => 'en_US' ] ], AP_FORMS ) );
$nmWarnings = ninoWarnings();
check( 'with Members switched off every page and every route of the portal answers a member, a guest and a visitor with no 5xx and no warning: the pages are the pages the project has, a route of a form is the 404 of a stranger',
	array_filter( $nmGets + $nmPosts, static fn( int $status ): bool => $status >= 500 ) === [] && count( $nmGets ) === count( apGets( $nmMade ) ) * 3 && count( $nmPosts ) === 30 && array_values( array_unique( $nmPosts ) ) === [ 404 ] && $nmWarnings === [] );

echo "\nThe order the packages start in\n";

/**
 *	Put the package of the probe before or after the portal in the list of the modules of the project, where the order of init() is decided
 *
 *	@param		string		$where
 *	@param		bool			$probeFirst
 *
 *	@return 	array											[ the place of the portal, the place of the probe ] in the list a request starts its modules from
 */
function apOrder( string $where, bool $probeFirst ): array {

	$a = ptRequest( $where );
	$portal = (string) \Nino\Features::get( $a, 'crm-portal' )['module'];
	$probe = (string) \Nino\Features::get( $a, 'crm-portal-probe' )['module'];

	\Nino\Filesystem::mutate( $a, '/config.php', static function( mixed $content ) use ( $portal, $probe, $probeFirst ): array {

		$content = is_array( $content ) === true ? $content : [];
		$listed = array_values( array_filter( (array) ( $content['/nino/modules'] ?? [] ), static fn( mixed $one ): bool => $one !== $probe ) );
		array_splice( $listed, (int) array_search( $portal, $listed, true ) + ( $probeFirst === true ? 0 : 1 ), 0, [ $probe ] );
		$content['/nino/modules'] = $listed;

		return $content;
	}, [] );

	$modules = array_values( (array) ptRequest( $where )['/nino/modules'] );

	return [ array_search( $portal, $modules, true ), array_search( $probe, $modules, true ) ];
}

/**
 *	The pages that the package of the probe enters something in, as the account of a client reads them, and the bundles of the portal after them
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		array 		$made
 *
 *	@return 	array											uri => [ status, body ], bundle:css and bundle:js
 */
function apDocked( string $where, array $session, array $made ): array {

	$pages = [];

	foreach( [ '/portal', '/portal/projects', '/portal/projects?project='. $made['own']. '&tab=probe', '/portal/projects?project='. $made['shared'], '/portal/my-data', '/.crm/portal/fragment?key=probe&x=1' ] as $uri ) {

		$copy = $session;
		$answer = ptServe( $where, $copy, $uri );
		// The one thing a request writes new into every page: the nonce of its inline scripts
		$pages[$uri] = [ $answer[0], (string) preg_replace( '~nonce="[0-9a-f]{32}"~', 'nonce="N"', (string) $answer[2] ) ];
	}

	foreach( [ 'css', 'js' ] as $type )
		$pages['bundle:'. $type] = [ 200, (string) @file_get_contents( $where. '/public/.cache/crm-portal.'. $type ) ];

	return $pages;
}

// The package of the probe is in the directory of the features from here on
ptCopy( $catalogue. '/CrmPortal/tests/fixtures/CrmPortalProbe', $features. '/CrmPortalProbe' );
$GLOBALS['ptSet'] = [ './crm/portal/greeting/clock' => gmmktime( 9, 30, 0, 3, 4, 2026 ), './crm-portal-probe/surface' => true, './crm-portal-probe/start' => true, './crm-portal-probe/rows' => 3, './crm-portal-probe/fresh' => 2, './crm-portal-probe/hold' => true, './crm-portal-probe/tab-fresh' => 2 ];
[ $o ] = ptWorld( 'order', [ 'basis', 'crm', 'members', 'crm-portal', 'crm-portal-probe' ] );
ptAsk( $o, static fn( array &$a ): mixed => \Nino\Features::saveSettings( $a, 'members', [ 'paths' => [ '/portal' ], 'start' => '/portal' ] ) );

// The pages the entries of the navigation lead to are pages of the project
ptAsk( $o, static function( array &$a ): void {

	\Nino\Filesystem::mutate( $a, '/config.php', static function( mixed $content ): array {

		$content = is_array( $content ) === true ? $content : [];

		foreach( [ 'probe', 'hidden', 'dotfail' ] as $name )
			$content['/nino/http/routes']['GET://portal/'. $name] = [ 'uri' => '/portal/'. $name, 'body' => '<p>'. $name. '</p>' ];

		return $content;
	}, [] );
} );
// The sentence of the greeting is drawn at random for each request: it is switched off, so that two requests of the same page are the same bytes
ptAsk( $o, static fn( array &$a ): mixed => \Nino\Modules\Crm\Settings::set( $a, 'greet_sentence', '0' ) );
$om = apMake( $o, 'p' );
// What is new is told since the visit before: the account has one
ptAsk( $o, static fn( array &$a ): mixed => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE client_accounts SET visited_before = :b, visited = :v WHERE member_id = :m', [ 'b' => '2026-03-03T08:00:00Z', 'v' => '2026-03-03T09:00:00Z', 'm' => $om['ann'][2]['id'] ] ) );
$GLOBALS['ptSet']['./crm-portal-probe/counts'] = [ $om['own'] => [ 'count' => 2, 'last' => '2027-01-01' ], $om['shared'] => [ 'count' => 4, 'last' => '2026-02-02' ] ];
[ , $incomplete ] = ptMember( $o, ptClient( $o, [ 'company' => 'Dina Ltd', 'name' => 'Dina' ] ), 'dina@client.example', 'Dina' );
ninoWarnings();

$orders = [];

foreach( [ 'portal first' => false, 'probe first' => true, 'portal first repeated' => false ] as $name => $probeFirst ) {

	[ $portalAt, $probeAt ] = apOrder( $o, $probeFirst );
	$orders[$name] = [ 'order' => $probeAt < $portalAt, 'pages' => apDocked( $o, $om['ann'][1], $om ), 'gate' => ptServe( $o, $incomplete, '/portal' ), 'warnings' => ninoWarnings(),
		'entries' => ptAsk( $o, static function( array &$a ): array {

			$answer = [];

			foreach( array_keys( \Nino\Modules\CrmPortal\Slots::POINTS ) as $point )
				$answer[$point] = array_map( static fn( array $entry ): string => $entry['package']. ':'. $entry['key'], \Nino\Modules\CrmPortal\Slots::list( $a, $point ) );

			return $answer;
		} ), 'owned' => ptAsk( $o, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Host::owned( $a ) ) ];
}

[ $first, $second, $repeat ] = array_values( $orders );
check( 'the list of the modules of the project puts the package of the probe after the portal in one run and before it in the other - the order init() runs in', $first['order'] === false && $second['order'] === true && $repeat['order'] === false );
check( 'a package that enters something at every point of the portal: the probe has an entry at each of the '. count( \Nino\Modules\CrmPortal\Slots::POINTS ). ' points, whichever order they start in',
	array_filter( $first['entries'] + $second['entries'], static fn( array $keys ): bool => array_filter( $keys, static fn( string $entry ): bool => str_starts_with( $entry, 'crm-portal-probe:' ) ) === [] ) === [] );
check( 'the entries of every point are the same, in the same order, whichever package starts first', $first['entries'] === $second['entries'] && $first['owned'] === $second['owned'] );
check( 'the pages are the same bytes whichever package starts first: the start page, the list of the projects, the page of a project with its tab and of a shared one, the data, the piece of a page and the two bundles of the portal',
	array_keys( $first['pages'] ) === array_keys( $second['pages'] ) && count( $first['pages'] ) === 8 && $first['pages'] === $second['pages'] && $first['pages'] === $repeat['pages'] && $first['gate'][0] === $second['gate'][0] && $first['gate'][2] === $second['gate'][2] );
check( '...and the run that is repeated in the same order gives the same bytes too: what the two orders are compared by is steady', $first['pages'] === $repeat['pages'] && $first['gate'][2] === $repeat['gate'][2] );
check( 'the entries that the probe makes broken on purpose - a dot, a reading, a card, a tile, a row that cannot be told or drawn - are the only things PHP is told of, in the same words whichever package starts first',
	$first['warnings'] !== [] && $first['warnings'] === $second['warnings'] && $first['warnings'] === $repeat['warnings'] && array_filter( $first['warnings'], static fn( string $warning ): bool => preg_match( '~^CrmPortal: [^(]*\\(probe-[a-z-]+\\)~', $warning ) !== 1 ) === [] );

// Every point of the portal has an entry of the probe, and each entry is drawn by the page it belongs to: what each point makes of its entry is read from the pages of the first run, which are the pages of the others
$start = $first['pages']['/portal'][1];
$list = $first['pages']['/portal/projects'][1];
$tab = $first['pages']['/portal/projects?project='. $om['own']. '&tab=probe'][1];
$data = $first['pages']['/portal/my-data'][1];
$fragment = $first['pages']['/.crm/portal/fragment?key=probe&x=1'][1];
preg_match_all( '~class="crm-nav__link" href="([^"]+)"~', $start, $nav );
$files = ptAsk( $o, static fn( array &$a ): array => (array) $a['/nino/html/assets'] );
$esc = static fn( string $text ): string => htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
$draws = [
	'ready' => $first['gate'][0] === 303 && str_contains( (string) ( $first['gate'][1]['Location'] ?? '' ), '/portal/meine-daten' ),
	'owned' => in_array( '/.files', $first['owned'], true ) && in_array( '/.review', $first['owned'], true ),
	'area' => in_array( '/portal/probe', $nav[1], true ) && in_array( '/portal/dotfail', $nav[1], true ) && in_array( '/portal/hidden', $nav[1], true ) === false,
	'style' => in_array( '/features/CrmPortalProbe/assets/probe.css', (array) ( $files['/.cache/crm-portal.css'] ?? [] ), true ) && strpos( $first['pages']['bundle:css'][1], '.probe-early' ) < strpos( $first['pages']['bundle:css'][1], '.probe-block' ) && strpos( $first['pages']['bundle:css'][1], '.probe-early' ) !== false,
	'script' => in_array( '/features/CrmPortalProbe/assets/probe.js', (array) ( $files['/.cache/crm-portal.js'] ?? [] ), true ),
	'words' => str_contains( $start, 'Probe-Karte' ),
	'headAction' => preg_match( '~<div class="crm-head__actions"><a class="probe-action"~', $data ) === 1,
	'block' => str_contains( $data, 'class="probe-block">'. $esc( (string) $om['ann'][0]['company'] ). '</p>' ),
	'card' => str_contains( $start, 'data-card="probe"' ) && str_contains( $start, 'class="probe-card">'. $esc( (string) $om['ann'][0]['company'] ). '|start|' ),
	'gather' => str_contains( $start, 'class="probe-card">'. $esc( (string) $om['ann'][0]['company'] ). '|start|' ) && str_contains( $tab, 'class="probe-need">Album</span>' ),
	'action' => str_contains( $start, 'Do &lt;script&gt;alert(1)&lt;/script&gt; 1' ) && str_contains( $start, '<script>alert(1)' ) === false,
	'tile' => str_contains( $start, '7 &lt;b&gt;' ) && str_contains( $start, 'Probe-Zahl' ),
	'fresh' => str_contains( $start, 'href="/portal/probe?new=1"' ),
	'pill' => str_contains( $list, '<span data-package="probe"><span class="crm-projects__number">2</span>' ),
	'need' => str_contains( $tab, 'class="probe-need">Album</span>' ),
	'fact' => str_contains( $tab, '<span class="probe-fact">fact</span>' ),
	'button' => str_contains( $tab, '<a class="probe-button" href="#probe">Probe</a>' ),
	'hold' => str_contains( $tab, 'Held by the probe: Probe &lt;b&gt;hold&lt;/b&gt;' ),
	'tab' => str_contains( $tab, 'id="crm-project-probe">' ) && str_contains( $tab, '<p class="probe-tab">Album</p>' ),
	'fragment' => $fragment === '<p class="probe-fragment">'. $esc( (string) $om['ann'][0]['company'] ). '|1|1</p>',
	'icon' => str_contains( $start, 'lucide-probe-star' ),
];
$draws = array_replace( array_fill_keys( array_keys( \Nino\Modules\CrmPortal\Slots::POINTS ), false ), $draws );
check( 'every entry of the probe is drawn by the page it belongs to, point by point: the condition of the gate, the paths of the host, the navigation, the style and the script of the bundles, the words, the button of a head, the block of the data, the card, what it gathered, the rows, the key figure, what is new, the pill, what the project needs, its fact, its button, the hold, the tab, the piece of a page and the icon',
	array_keys( $draws ) === array_keys( \Nino\Modules\CrmPortal\Slots::POINTS ) && array_keys( array_filter( $draws, static fn( bool $drawn ): bool => $drawn === false ) ) === [] );
ninoDone( ptRequest( $o ) );

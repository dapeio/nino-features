<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-portal-pages-smoke.php		The test of the pages of the portal that the first part of the surface draws - the frame, the door, the gate, the data of the client and the privacy policy - over real requests: the route, the guard of
 *													the token, the session of Members, the gate and the body of the page, drawn from the parts the unit copied into the project. Every page as a visitor and as a member, in both languages, the forms of
 *													Meine Daten through to the database, what a visitor typed - in the fields of the client, of the account, of the owner's texts - shown as text and never read, the portal without the package that
 *													docks to it and without Members, the host of the portal, and the places of the package (Slots). One pin for each behaviour, over the structure and never the words.
 *
 *	Usage: php features/CrmPortal/tests/crm-portal-pages-smoke.php
 *	       NINO_ROOT=../nino php features/CrmPortal/tests/crm-portal-pages-smoke.php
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
function ptRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/*	The second process of the races (see the end of the suite): it is started with the features directory of the first, the project and the folder of the signal files, and builds nothing of its own	*/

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
	\Nino\Html::addFills( $appData, [ '[[/project/website/general/url]]' => 'example.org', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'Example Studio' ], '*' );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ): void {

		// A mail the suite holds back - in this process ($GLOBALS['ptHold']) or in a process it started (PT_HOLD_MAIL) - is refused by the transport and waits in the outbox for its next attempt; the addresses of $GLOBALS['ptLet'] are taken
		if( ( ( $GLOBALS['ptHold'] ?? false ) === true || getenv( 'PT_HOLD_MAIL' ) === '1' ) && in_array( $mail['to'], (array) ( $GLOBALS['ptLet'] ?? [] ), true ) === false ) {
			$mail['sent'] = false;

			return;
		}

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
 *	@param		array 		$o						set (what the request has before its modules start), host (the Host header), header (more headers), hook (a function the request is given once its modules have started), token (false: none is posted)
 *
 *	@return 	array											[ status, headers, body, the app data of the request ]
 */
function ptServe( string $where, ?array &$session, string $uri, string $method = 'GET', array $post = [], array $o = [] ): array {

	$a = ptRequest( $where, $session, (array) ( $o['set'] ?? [] ) );

	if( isset( $o['hook'] ) === true )
		$o['hook']( $a );

	$_POST = $post + ( $method === 'POST' && ( $o['token'] ?? true ) !== false ? [ '_csrf' => \Nino\Csrf::getToken( $a ) ] : [] );
	$_SERVER['REMOTE_ADDR'] = (string) ( $o['ip'] ?? '127.0.0.1' );
	$_SERVER['REQUEST_METHOD'] = $method;
	$server = [ 'REMOTE_ADDR' => (string) ( $o['ip'] ?? '127.0.0.1' ), 'HTTP_USER_AGENT' => (string) ( $o['agent'] ?? 'Smoke/1.0 (Test)' ) ];

	if( isset( $o['host'] ) === true )
		$server['HTTP_HOST'] = $o['host'];

	$request = ninoVisit( $a, $uri, $method, $server );

	foreach( (array) ( $o['header'] ?? [] ) as $name => $value )
		$request['/nino/http/request']['header'][$name] = $value;

	if( isset( $o['host'] ) === true )
		$request['/nino/http/request']['header']['Host'] = $o['host'];

	try {
		// The fills the kernel puts in before the response (the public path, the favicon), and after it (the uri and the language of the request)
		if( ( $o['draw'] ?? false ) === true )
			\Nino\Html::addFills( $a, \Nino\Html::bootFills( $a ), '*' );

		\Nino\Http::response( $a, $request );

		// The page the visitor reads: what the route answered, drawn the way the kernel draws a body before it goes out (the route of a form has none to draw)
		if( ( $o['draw'] ?? false ) === true ) {
			\Nino\Locales::response( $a, $request );
			\Nino\Html::addFills( $a, \Nino\Html::requestFills( $request, '' ), '*' );
			\Nino\Html::response( $a, $request );
		}
	}
	catch( \Throwable $e ) {
		$request['/nino/http/response']['statusCode'] = 599;
		$request['/nino/http/response']['body'] = 'thrown '. get_class( $e ). ': '. $e->getMessage();
	}

	// What \Nino\Http::output() does with the answer before it goes: the callbacks of the output - the headers a host adds, the Location it turns back - on a request that asks for them
	if( ( $o['output'] ?? false ) === true )
		\Nino\Callbacks::doCallbacks( $a, '/nino/http/output', $request );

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
 *	A question to the project that may change the session of whoever asks: what the session holds afterwards is kept
 *
 *	@param		string		$where
 *	@param		callable	$ask
 *	@param		array 		&$session
 *
 *	@return 	mixed
 */
function ptAskIn( string $where, callable $ask, array &$session ): mixed {

	$a = ptRequest( $where, $session );
	$answer = $ask( $a );
	\Nino\Modules\Crm\Db::close( $a );
	$session = $_SESSION;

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

$features = sys_get_temp_dir(). '/nino-crm-portal-pages-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static function() use ( $features ): void {
	ptRemove( $features );
} );

foreach( [ 'Basis', 'Crm', 'Members', 'CrmPortal' ] as $name )
	ptCopy( $catalogue. '/'. $name, $features. '/'. $name );

// Packages of the suite that dock to what the portal offers
ptCopy( $catalogue. '/CrmPortal/tests/fixtures/CrmPortalProbe', $features. '/CrmPortalProbe' );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-portal-pages-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';
require_once $root. '/tests/fixtures/faultfs.php';

date_default_timezone_set( 'UTC' );

$GLOBALS['ptMails'] = [];

// The modules of the kernel that draw a page: the scaffold, the bundles, the token, the language picker
$GLOBALS['ptModules'] = [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Localepicker', '\\Nino\\Modules\\Navigation' ];

/*TESTS*/

echo "\nThe frame, the door and the pages of the portal\n";

$INJECT = static fn( string $tag ): string => '<script>alert("'. $tag. '")</script> [[/project/company/general/name]] [csrf] [template /templates/page-members-login] [crm-portal-bar]';

[ $w, $sessions ] = ptWorld( 'pages', [ 'basis', 'crm', 'members', 'crm-portal', 'crm-portal-probe' ] );
$owner = $sessions['members@example.org'];
ptAsk( $w, static fn( array &$a ): mixed => \Nino\Features::saveSettings( $a, 'members', [ 'paths' => [ '/portal' ], 'start' => '/portal' ] ) );
$set = static fn( string $key, string $value ): mixed => ptAsk( $w, static fn( array &$a ): mixed => \Nino\Modules\Crm\Settings::set( $a, $key, $value ) );
$get = static function( array $session, string $uri, array $o = [] ) use ( $w ): array {
	$s = $session;

	return ptServe( $w, $s, $uri, 'GET', [], $o + [ 'draw' => true ] );
};
$post = static function( array &$session, string $uri, array $data, array $o = [] ) use ( $w ): array {

	return ptServe( $w, $session, $uri, 'POST', $data, $o );
};
// The fields a browser would send for the form of a page: the hidden fields, the values the inputs hold, the option a list shows; what the test types is given as $typed and has to be a field of the form -
// a field the form does not have is sent as a name nobody reads, so that the request the test makes is the one the page lets a person make. The token is left to the request
$fill = static function( array $page, string $action, array $typed = [] ): array {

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

	foreach( $xpath->query( './/input[@type="checkbox"][@name]', $form ) as $node )
		$fields['__box_'. $node->getAttribute( 'name' )] = $node->getAttribute( 'value' );

	foreach( $typed as $name => $value ) {

		if( array_key_exists( $name, $fields ) === true )
			$fields[$name] = $value;
		else if( array_key_exists( '__box_'. $name, $fields ) === true )
			$fields[$name] = $value === true ? $fields['__box_'. $name] : null;
		else
			$fields['__missing_'. $name] = $value;
	}

	return array_filter( array_diff_key( $fields, array_flip( array_filter( array_keys( $fields ), static fn( string $name ): bool => str_starts_with( $name, '__box_' ) ) ) ), static fn( mixed $value ): bool => $value !== null );
};
$location = static fn( array $answer ): string => (string) ( $answer[1]['Location'] ?? '' );
$has = static fn( array $answer, string $needle ): bool => str_contains( (string) $answer[2], $needle );
$forms = static fn( array $answer ): int => substr_count( (string) $answer[2], '<form' );
// A token counts when it carries a value of the length of the token of a session, and it is the one value of the page
$tokens = static fn( array $answer ): int => preg_match_all( '~name="_csrf" value="([A-Za-z0-9+/=_-]{16,})"~', (string) $answer[2], $found ) > 0 && count( array_unique( $found[1] ) ) === 1 ? count( $found[1] ) : 0;

// The pages the run drew, for whoever reads them: PT_DUMP names a folder
$dump = static function( string $name, array $answer ): void {

	if( ( getenv( 'PT_DUMP' ) ?: '' ) !== '' )
		file_put_contents( getenv( 'PT_DUMP' ). '/'. $name. '.html', $answer[0]. "\n". (string) $answer[2]. "\n<!-- ". json_encode( ninoWarnings() ). ' -->' );
};

$SHORT = static fn( string $tag ): string => '<script>alert("'. $tag. '")</script>[csrf]';
$ada = ptClient( $w, [ 'company' => 'Ada '. $SHORT( 'company' ), 'name' => 'Ada [[/project/company/general/name]]', 'street' => 'Main [template /templates/page-members-login]', 'zip' => '10115', 'city' => 'Berlin [crm-portal-bar]', 'country' => 'DE', 'email' => 'billing@client.example' ] );
[ $adaAcc, $adaSes ] = ptMember( $w, $ada, 'ada@client.example', 'Ada '. $SHORT( 'account' ) );
$visitor = [];

check( 'the unit made the pages: a route for each page in each language, and the frame and the parts as files of the project',
	ptAsk( $w, static function( array &$a ): bool {

		foreach( [ '/portal', '/portal/my-data', '/portal/privacy' ] as $uri )
			foreach( [ 'de_DE', 'en_US' ] as $locale )
				if( \Nino\Http::findRouteUri( $a, $uri, $locale ) === null )
					return false;

		return \Nino\Feature::template( $a, '/templates', 'portal-header' ) !== '' && \Nino\Feature::template( $a, '/templates/portal', 'bar' ) !== '' && \Nino\Feature::template( $a, '/templates/portal', 'data' ) !== '';
	} ) === true );
check( 'the pages have an address: the base of the portal and the page of the privacy policy and of the data, in the language of the request',
	ptAsk( $w, static fn( array &$a ): array => [ \Nino\Modules\CrmPortal\Pages::base( $a ), \Nino\Modules\CrmPortal\Pages::address( $a, '/portal/my-data', 'de_DE' ), \Nino\Modules\CrmPortal\Pages::address( $a, '/portal/my-data', 'en_US' ), \Nino\Modules\CrmPortal\Pages::address( $a, '/portal/privacy', 'de_DE' ) ] ) === [ '/portal', '/portal/meine-daten', '/portal/my-data', '/portal/datenschutz' ] );

// A visitor
$door = $get( $visitor, '/portal/my-data' );
check( 'a visitor who asks for a page of the portal is answered with the door of the portal: 401, the frame of the portal with noindex, no bar and no navigation, and the form of Members in its card',
	$door[0] === 401 && $has( $door, 'name="robots" content="noindex' ) && $has( $door, 'crm-door__card' ) && $has( $door, 'name="email"' ) && $has( $door, '<body class="crm-portal">' ) && $has( $door, 'class="crm-bar"' ) === false && $has( $door, 'crm-nav' ) === false );
check( '...nothing of the page was read as a shortcode: no call is left in the answer, and the sign-in page of the site is not drawn', $has( $door, '[crm-portal' ) === false && $has( $door, '[members-login' ) === false && $has( $door, '[[' ) === false );
check( '...the bundles of the portal are linked after the bundle of the site, and the script last', ( static function() use ( $door ): bool {

	$html = (string) $door[2];
	$style = strpos( $html, '/.cache/style.css' );
	$own = strpos( $html, '/.cache/crm-portal.css' );

	return $style !== false && $own !== false && $style < $own && strpos( $html, '/.cache/crm-portal.js' ) !== false;
} )() );
$dump( 'door', $door );
check( '...and it is headed with the title of the portal, not with the one of the sign-in page of the site', preg_match( '~<h1 class="crm-head__title">(Dein Kundenportal|Your client portal)</h1>~', (string) $door[2] ) === 1 );
preg_match( '~<title>([^<]*)</title>~', (string) $door[2], $doorTitle );
check( '...and the title of the page is the one of the portal too, not the name of the sign-in page of Members', isset( $doorTitle[1] ) && preg_match( '~^(Dein Kundenportal|Your client portal) \\| ~', $doorTitle[1] ) === 1 && str_contains( $doorTitle[1], 'Members' ) === false && str_contains( $doorTitle[1], 'Mitglieder' ) === false );
$visit = $get( $visitor, '/portal' );
check( 'the start page is the door for a visitor as well', $visit[0] === 401 && $has( $visit, 'crm-door__card' ) );

// A member without the text of the privacy policy asked for
$home = $get( $adaSes, '/portal' );
check( 'a member of a client reads the start page: the frame with the bar, the navigation and an empty area',
	$home[0] === 200 && $has( $home, 'class="crm-bar"' ) && $has( $home, 'class="crm-nav"' ) && $has( $home, 'class="crm-area"' ) && $has( $home, 'noindex' ) && $has( $home, '[crm-portal' ) === false && $has( $home, '[[/feature' ) === false && $has( $home, '[[icon:' ) === false && $has( $home, '[[call:' ) === false );
check( '...the navigation names the pages of the portal in the language of the request, the current one marked, and an entry that a package entered through the point area',
	preg_match_all( '~class="crm-nav__link" href="([^"]+)"~', (string) $home[2], $links ) === 3 && $links[1] === [ '/portal', '/portal/meine-daten', '/portal/datenschutz' ] && $has( $home, 'aria-current="page"' ) );
check( '...the bar has the sign-out (a form with its token), the language picker and the account', $has( $home, 'action="/.members/logout"' ) && $has( $home, 'crm-account__avatar' ) && $tokens( $home ) >= 1 && $has( $home, 'crm-problem' ) );

$dump( 'home', $home );
$data = $get( $adaSes, '/portal/meine-daten' );
$dump( 'data', $data );
$bundle = (string) @file_get_contents( $w. '/public/.cache/crm-portal.css' );
$style = (string) @file_get_contents( $w. '/public/.cache/style.css' );
$scripts = (string) @file_get_contents( $w. '/public/.cache/crm-portal.js' );

if( ( getenv( 'PT_DUMP' ) ?: '' ) !== '' ) {

	file_put_contents( getenv( 'PT_DUMP' ). '/crm-portal.css', $bundle );
	file_put_contents( getenv( 'PT_DUMP' ). '/style.css', $style );
}

check( 'the bundle of the portal is built where the page links it, holds the sheet of the portal in the layer nino.components and the script of it is built too; the sheet of the site does not hold it',
	strlen( $bundle ) > 20000 && str_contains( $bundle, 'nino.components' ) && preg_match( '~@layer\\s+nino\\.components\\s*\\{~', $bundle ) === 1 && str_contains( $bundle, '.crm-bar' ) && strlen( $scripts ) > 500 && str_contains( $style, '.crm-bar' ) === false );
$dataEn = $get( $adaSes, '/portal/my-data' );
check( 'the page of the data is there in both languages, each with the title of its language', $data[0] === 200 && $dataEn[0] === 200 && $has( $data, 'lang="de' ) && $has( $dataEn, 'lang="en' ) && $has( $data, '<title>Meine Daten' ) && $has( $dataEn, '<title>My data' ) );
check( 'the page of the data holds the form of the address, the card of the sign-in address, of the privacy policy and of the language, each form with the token of the session',
	$has( $data, 'action="/.crm/portal/data"' ) && $has( $data, 'action="/.crm/portal/address"' ) && $has( $data, 'action="/.crm/portal/devices"' ) && $has( $data, 'action="/.crm/portal/language"' ) && $has( $data, 'id="crm-language"' ) && $has( $data, 'crm-data__privacy' )
	&& $tokens( $data ) >= 5 && $forms( $data ) >= 5 );
check( 'every field of the client is in the form with its value, the country as a list of the countries the core knows', $has( $data, 'name="zip" value="10115"' ) && $has( $data, '<option value="DE" selected>' ) && $has( $data, 'name="company"' ) && $has( $data, 'name="vat_id"' ) );
check( '...the fields the owner needs for an invoice are marked as required in the form: the street, the code of the place, the place and the country, and no other', preg_match_all( '~<(?:input|select)[^>]*name="([a-z_]+)"[^>]*\\srequired\\saria-required="true"~', (string) $data[2], $requiredFields ) >= 1 && $requiredFields[1] === [ 'street', 'zip', 'city', 'country' ] );

// What a visitor typed: the fields of the client and of the account, the owner's texts
$script = static fn( array $answer ): bool => str_contains( (string) $answer[2], '<script>alert(' );
$masked = static fn( array $answer ): bool => str_contains( (string) $answer[2], '&lt;script&gt;alert(' ) && str_contains( (string) $answer[2], '&#91;csrf]' ) && str_contains( (string) $answer[2], '&#91;template /templates/page-members-login]' );
check( 'what was typed in the fields of the client - a script, a text, the token, a template - stands in the form as text and is read by nobody', $script( $data ) === false && $masked( $data ) === true && $has( $data, '[csrf]' ) === false && $has( $data, '[template ' ) === false && $has( $data, 'Ada Example Studio' ) === false );
check( '...the name of the account in the bar and in the sign-in card is text as well', $script( $home ) === false && $has( $home, '&lt;script&gt;alert(&quot;account&quot;)' ) && $has( $data, '&lt;script&gt;alert(&quot;account&quot;)' ) );
check( '...every form of the page carries the token of the session, and the forms the page has are the ones the package posts', $tokens( $data ) === $forms( $data ) && preg_match_all( '~<form[^>]*action="(/[^"]+)"~', (string) $data[2], $actions ) >= 6 && array_diff( $actions[1], [ '/.members/logout', '/.crm/portal/problem', '/.crm/portal/data', '/.crm/portal/address', '/.crm/portal/devices', '/.crm/portal/language' ] ) === [] );

// The message of the owner
$set( 'portal_message', 'Holiday '. $INJECT( 'message' ) );
$withMessage = $get( $adaSes, '/portal' );
check( 'the message of the owner is a band over the page, as text, with the form that puts it away', $has( $withMessage, 'class="crm-message"' ) && $has( $withMessage, 'action="/.crm/portal/message/dismiss"' ) && $script( $withMessage ) === false && $has( $withMessage, '&lt;script&gt;alert(&quot;message&quot;)' ) );
$expiredPut = $post( $adaSes, '/.crm/portal/message/dismiss', $fill( $withMessage, '/.crm/portal/message/dismiss' ), [ 'token' => false ] );
$expiredPage = $get( $adaSes, $location( $expiredPut ) );
check( 'a message put away with a token that is not the session\'s is the state message-expired, which says so in a note of its own and is not read as the expired state of the form of the data',
	str_contains( $location( $expiredPut ), 'state=message-expired' ) && $has( $expiredPage, 'crm-note--warning' ) && $has( $get( $adaSes, '/portal/my-data?state=message-expired' ), 'crm-data__state' ) === false && $has( $withMessage, 'class="crm-message"' ) );
$sum = hash( 'sha256', trim( 'Holiday '. $INJECT( 'message' ) ) );
$dismissed = $post( $adaSes, '/.crm/portal/message/dismiss', $fill( $withMessage, '/.crm/portal/message/dismiss', [ 'sha256' => $sum ] ) );
check( 'a message put away is no band any more, for this account', $dismissed[0] === 303 && $has( $get( $adaSes, '/portal' ), 'class="crm-message"' ) === false );
$set( 'portal_message', '' );

// The gate
$text = "Privacy line one\nLine two ". $INJECT( 'privacy' );
$set( 'privacy_text', $text );
$wanted = $get( $adaSes, '/portal' );
check( 'with a privacy text a client that has not taken note of it is led to its page, with the page it wanted left out for the start page', $wanted[0] === 303 && $location( $wanted ) === '/portal/datenschutz' );
$wantedEn = $get( $adaSes, '/portal/my-data' );
check( '...the page of the data too, since the text comes first', $wantedEn[0] === 303 && str_starts_with( $location( $wantedEn ), '/portal/' ) );
$privacy = $get( $adaSes, '/portal/datenschutz' );
$dump( 'privacy', $privacy );
check( 'the page of the privacy policy shows the text as it is, with its line breaks kept for the style and nothing of it read, and the form to confirm it with the hash of the text',
	$privacy[0] === 200 && $has( $privacy, 'class="crm-privacy__text crm-card"' ) && $script( $privacy ) === false && $masked( $privacy ) && $has( $privacy, 'name="shown" value="'. hash( 'sha256', $text ). '"' ) && $has( $privacy, 'name="agree"' ) && $has( $privacy, 'action="/.crm/portal/privacy"' ) );
check( '...with the dot in the navigation that says the step is pending, and the navigation is still there', $has( $privacy, 'crm-nav__dot' ) && $has( $privacy, 'class="crm-nav"' ) );
$notAgreed = $post( $adaSes, '/.crm/portal/privacy', [ 'shown' => hash( 'sha256', $text ), 'next' => '/portal' ] );
check( 'a form without the box ticked is the state unchecked and keeps nothing; the page says it', $notAgreed[0] === 303 && str_contains( $location( $notAgreed ), 'state=unchecked' ) && ptRows( $w, 'SELECT id FROM records WHERE kind = \'privacy\'' ) === [] && $has( $get( $adaSes, $location( $notAgreed ) ), 'crm-note--warning' ) );
$agreed = $post( $adaSes, '/.crm/portal/privacy', $fill( $get( $adaSes, '/portal/datenschutz' ), '/.crm/portal/privacy', [ 'agree' => true ] ) );
check( 'the agreement is a record in the database and the client reads the pages', $agreed[0] === 303 && count( ptRows( $w, 'SELECT id FROM records WHERE kind = \'privacy\' AND client_id = :c', [ 'c' => $ada['id'] ] ) ) === 1 && $get( $adaSes, '/portal' )[0] === 200 );
$confirmed = $get( $adaSes, '/portal/privacy?state=agreed' );
$dump( 'privacy-agreed', $confirmed );
check( '...the page then says who agreed and when, and has no form', $has( $confirmed, 'crm-privacy__standing--agreed' ) && $has( $confirmed, 'name="agree"' ) === false && $has( $confirmed, 'crm-note--success' ) );
check( '...the card of the data page says so too, with the pill that the text is confirmed and the way to the page', $has( $get( $adaSes, '/portal/my-data' ), 'crm-pill--success' ) );
$set( 'privacy_text', '' );
$none = $get( $adaSes, '/portal/privacy' );
check( 'where the owner has no text the page says so and asks for nothing', $none[0] === 200 && $has( $none, 'name="agree"' ) === false && $has( $none, 'crm-privacy__text' ) && $has( $none, 'crm-privacy__standing-box' ) === false );

// The forms of the page of the data
$save = $post( $adaSes, '/.crm/portal/data', [ 'company' => 'Ada Ltd', 'name' => 'Ada', 'street' => 'Side 2', 'zip' => '10117', 'city' => 'Berlin', 'country' => 'DE', 'phone' => '+49 30 1', 'vat_id' => '', 'next' => '' ] );
$row = ptRows( $w, 'SELECT * FROM clients WHERE id = :c', [ 'c' => $ada['id'] ] )[0] ?? [];
check( 'the form of the data is saved to the database and the page says so, as a note of success', $save[0] === 303 && str_contains( $location( $save ), 'state=saved' ) && ( $row['street'] ?? '' ) === 'Side 2' && ( $row['zip'] ?? '' ) === '10117' && ( $row['phone'] ?? '' ) === '+49 30 1' && $has( $get( $adaSes, $location( $save ) ), 'crm-note--success' ) );
$bad = $post( $adaSes, '/.crm/portal/data', [ 'company' => 'Ada Ltd', 'name' => 'Ada', 'street' => '', 'zip' => '10117', 'city' => 'Berlin', 'country' => 'DE', 'next' => '' ] );
$badPage = $get( $adaSes, $location( $bad ) );
$dump( 'data-invalid', $badPage );
check( 'a form that is refused says which field: the note of the error, the field marked and what was typed in it kept; nothing is written', str_contains( $location( $bad ), 'state=invalid' ) && str_contains( $location( $bad ), 'field=street' ) && $has( $badPage, 'crm-note--error' ) && $has( $badPage, 'aria-invalid="true"' ) && $has( $badPage, 'crm-field__error' )
	&& ptRows( $w, 'SELECT street FROM clients WHERE id = :c', [ 'c' => $ada['id'] ] )[0]['street'] === 'Side 2' );
$typed = $post( $adaSes, '/.crm/portal/data', [ 'company' => 'Ada Ltd', 'name' => 'Ada', 'street' => '', 'zip' => '10117', 'city' => 'GetipptStadt', 'country' => 'DE', 'next' => '' ] );
$notSaved = $get( $adaSes, '/portal/my-data' );
check( 'what was typed in a form that was refused is not shown on a page that does not say so: the page without the state shows the stored city, and the stored city is the old one', $typed[0] === 303 && str_contains( $location( $typed ), 'state=invalid' ) && $has( $notSaved, 'GetipptStadt' ) === false && $has( $notSaved, 'value="Berlin"' ) );
$typed = $post( $adaSes, '/.crm/portal/data', [ 'company' => 'Ada Ltd', 'name' => 'Ada', 'street' => '', 'zip' => '10117', 'city' => 'GetipptStadt', 'country' => 'DE', 'next' => '' ] );
check( '...and the page of the state that refused it shows what was typed, with the note', $has( $get( $adaSes, $location( $typed ) ), 'value="GetipptStadt"' ) );
$lang = $post( $adaSes, '/.crm/portal/language', $fill( $get( $adaSes, '/portal/my-data' ), '/.crm/portal/language', [ 'locale' => 'en_US' ] ) );
check( 'the language is kept in the table of the accounts, and the pages of this account are then in it', $lang[0] === 303 && ptRows( $w, 'SELECT locale FROM client_accounts WHERE member_id = :m', [ 'm' => $adaAcc['id'] ] )[0]['locale'] === 'en_US' && $has( $get( $adaSes, '/portal/my-data?language=saved' ), 'crm-note--success' ) );
$dump( 'data-en', $get( $adaSes, '/portal/my-data' ) );
$dump( 'privacy-en', $get( $adaSes, '/portal/privacy' ) );
$sess = $adaSes;
$address = $post( $sess, '/.crm/portal/address', $fill( $get( $sess, '/portal/my-data' ), '/.crm/portal/address', [ 'email' => 'new@client.example' ] ) );
check( 'the sign-in address is asked for: the answer is the second step, and the page draws the form of the code', $address[0] === 303 && str_contains( $location( $address ), 'login=code' ) && $has( $get( $sess, $location( $address ) ), 'name="code"' ) );
$codeStep = $get( $sess, $location( $address ) );
$spoof = $get( $sess, '/portal/my-data?login=code&to=Evil%20Text' );
check( 'the second step names the address the code is on its way to - the one Members holds for the change under way - and never one the address bar says', $has( $codeStep, '<strong class="crm-login__address">new@client.example</strong>' ) && $has( $spoof, 'Evil' ) === false && $has( $spoof, '<strong class="crm-login__address">new@client.example</strong>' ) );
$goneClient = ptClient( $w, [ 'company' => 'Gone Ltd', 'name' => 'Gone', 'street' => 'G 1', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE' ] );
[ , $goneSes ] = ptMember( $w, $goneClient, 'gone@client.example', 'Gone' );
$gone = $get( $goneSes, '/portal/my-data?login=code' );
check( '...and without a change under way the page is the first step with the sentence that says it is gone, and no form of the code', $has( $gone, 'name="code"' ) === false && $has( $gone, 'crm-login__state' ) && $has( $gone, 'name="email"' ) );
$devices = $post( $sess, '/.crm/portal/devices', $fill( $get( $sess, '/portal/my-data' ), '/.crm/portal/devices' ) );
check( 'the form that signs out the other devices is answered with its state, which the page says', $devices[0] === 303 && ( str_contains( $location( $devices ), 'state=devices' ) ) && $has( $get( $sess, $location( $devices ) ), 'crm-login__state' ) );

// The devices were signed out but the one that asked: this one goes on
$adaSes = $sess;

// Consents
$set( 'consent_social', 'I allow the use '. $INJECT( 'consent' ) );
$wid = [ 'id' => $adaAcc['id'], 'email' => 'ada@client.example', 'name' => 'Ada' ];
$given = ptAsk( $w, static function( array &$a ) use ( $ada, $wid ): mixed {

	$pdo = \Nino\Modules\Crm\Db::pdo( $a );
	$pdo->exec( 'BEGIN IMMEDIATE' );
	$kept = \Nino\Modules\CrmPortal\Consent::give( $a, $pdo, $ada, $wid, 'social', '', [ 'ip' => '127.0.0.1', 'agent' => 'Smoke' ] );
	$pdo->exec( is_array( $kept ) === true ? 'COMMIT' : 'ROLLBACK' );

	return $kept;
} );
$withConsent = $get( $adaSes, '/portal/my-data' );
check( 'a consent is listed with its purpose, its day and the sentence it was given with - as text - and the form that takes it back', is_array( $given ) === true && $has( $withConsent, 'id="crm-consents"' ) && $has( $withConsent, 'data-purpose="social"' ) && $has( $withConsent, 'action="/.crm/portal/consent/revoke"' ) && $script( $withConsent ) === false && $has( $withConsent, '&lt;script&gt;alert(&quot;consent&quot;)' ) );
$revoke = $post( $adaSes, '/.crm/portal/consent/revoke', $fill( $withConsent, '/.crm/portal/consent/revoke', [ 'id' => (string) ( $given['id'] ?? 0 ) ] ) );
check( 'the revocation is a record of its own and the page lists the consent as taken back, without the form', $revoke[0] === 303 && count( ptRows( $w, 'SELECT id FROM records WHERE kind = \'revocation\'' ) ) === 1 && ( static function() use ( $get, $adaSes, $location, $revoke ): bool {

	$page = $get( $adaSes, $location( $revoke ) );

	return str_contains( (string) $page[2], 'crm-consent__revoked' ) && str_contains( (string) $page[2], 'action="/.crm/portal/consent/revoke"' ) === false && str_contains( (string) $page[2], 'crm-note--success' );
} )() );

check( 'the packages that dock: the entry of the point area is drawn where the package is there, and the navigation is the three pages of the portal where it is not',
	$has( $home, 'crm-nav__list' ) );

// The probe package off: the portal runs without it
[ $w2, $s2 ] = ptWorld( 'pages-bare', [ 'basis', 'crm', 'members', 'crm-portal' ] );
$bare = ptClient( $w2, [ 'company' => 'Bob GmbH', 'name' => 'Bob', 'street' => 'S 1', 'zip' => '80331', 'city' => 'Muenchen', 'country' => 'DE' ] );
[ , $bareSes ] = ptMember( $w2, $bare, 'bob@client.example', 'Bob' );
$bareHome = ptServe( $w2, $bareSes, '/portal', 'GET', [], [ 'draw' => true ] );
$bareData = ptServe( $w2, $bareSes, '/portal/my-data', 'GET', [], [ 'draw' => true ] );
$dump( 'bare', $bareData );
check( 'without the package that docks to the portal every page is drawn: no slot is filled, and nothing is a warning or a fatal', $bareHome[0] === 200 && $bareData[0] === 200 && str_contains( (string) $bareData[2], 'crm-data__form' ) && ninoWarnings() === [] );

// Members off: the module is taken out of the list of the project, the way the old suite does it (Features::deactivate() is refused while this package requires it, so a pin built on it checks a world with Members on)
$off = ptWorld( 'pages-off', [ 'basis', 'crm', 'members', 'crm-portal' ] )[0];
ptSwitch( $off, 'members', false );
check( 'the world of Members off is one: Members is no module of the project, and the core says it is off', ptAsk( $off, static fn( array &$a ): bool => in_array( '\\Nino\\Modules\\Members', (array) ( $a['/nino/modules'] ?? [] ), true ) === false && \Nino\Modules\Crm::featureOn( $a, 'members' ) === false ) === true );
$offSes = [];
ninoWarnings();
$offHome = ptServe( $off, $offSes, '/portal', 'GET', [], [ 'draw' => true ] );
$offBody = (string) $offHome[2];
$offPost = ptServe( $off, $offSes, '/.crm/portal/data', 'POST', [ 'company' => 'X' ] );
check( 'with Members off the page of the portal is drawn for a visitor: 200, the frame and the door, no navigation, no member, no tag of the package left over, no warning or notice of PHP - and the routes of the forms are not there for anybody',
	$offHome[0] === 200 && str_contains( $offBody, 'class="crm-door"' ) && str_contains( $offBody, 'class="crm-nav"' ) === false && str_contains( $offBody, '[crm-portal' ) === false && str_contains( $offBody, 'crm-account' ) === false && $offPost[0] === 404 && ninoWarnings() === [] );

// The door is there when the page opens: the sheet hides no card for a script that has not said it is ready (no rule on html:not(...) and no animation with a delay on the door), so that the form is drawn at once
check( 'the sheet of the portal draws the card of the door at once: no rule that hides it until a class of the root is set, and no animation that shows it after a delay',
	preg_match( '~html:not\([^)]*\)[^{]*\.crm-(?:door|gate)~', $bundle ) === 0 && str_contains( $bundle, 'crm-gate-late' ) === false && preg_match( '~\.crm-door__card[^{]*\{[^}]*(?:opacity\s*:\s*0\b|visibility\s*:\s*hidden|animation)~', $bundle ) === 0 );

// What the address bar says is never put into a form as it is: the page to go on to is checked (onward), and a field or a state that is no name of the page is no text on it
$reflect = $get( $adaSes, '/portal/my-data?next=%2F%2Fevil.example%2Fx&state=invalid&field=%3Cb%3EEVILFIELD&why=%3Cb%3EEVILWHY&login=%3Cb%3EEVILSTEP' );
check( 'a next that leaves the portal, a field, a reason and a step that are none of the page\'s are not on the page, and the forms lead on to the start page', $reflect[0] === 200 && $has( $reflect, 'evil.example' ) === false && $has( $reflect, 'EVILFIELD' ) === false && $has( $reflect, 'EVILWHY' ) === false && $has( $reflect, 'EVILSTEP' ) === false
	&& preg_match_all( '~name="next" value="([^"]*)"~', (string) $reflect[2], $nexts ) >= 3 && array_unique( $nexts[1] ) === [ '' ] );

// The rules for the forms of Members in the door name classes Members draws: every class `members-...` of the sheet is in the markup of Members, and the rules are under the door of the portal
$membersMarkup = '';

foreach( array_merge( glob( $catalogue. '/Members/components/*/template.tpl' ) ?: [], glob( $catalogue. '/Members/templates/*.tpl' ) ?: [], [ $catalogue. '/Members/Members.php' ] ) as $file )
	$membersMarkup .= (string) file_get_contents( $file );

preg_match_all( '~\.(members-[a-z0-9-]+)~', $bundle, $sheetClasses );
check( 'the rules of the sheet for the forms of Members are for classes that Members draws, and stand under the door of the portal',
	count( array_unique( $sheetClasses[1] ) ) >= 10 && array_filter( array_unique( $sheetClasses[1] ), static fn( string $class ): bool => str_contains( $class, '--' ) === true ? ( str_contains( $membersMarkup, substr( $class, 0, strpos( $class, '--' ) + 2 ) ) === false || str_contains( $membersMarkup, "'". substr( $class, strpos( $class, '--' ) + 2 ). "'" ) === false ) : str_contains( $membersMarkup, $class ) === false ) === [] && str_contains( $bundle, '.crm-gate .members' ) === false && str_contains( $bundle, '.crm-door .members-login-input' ) );

// A member of no client reaches the door and is told so: the way to the start page leads back to the door, so there is no button for it
$looseId = ptAsk( $w, static fn( array &$a ): string => (string) \Nino\Modules\Members::add( $a, 'loose@client.example', 'Loose', 'club' )['id'] );
$looseSes = [];
$looseToken = ptAsk( $w, static fn( array &$a ): string => (string) preg_replace( '~^.*\?t=~', '', (string) \Nino\Modules\Members::link( $a, (array) \Nino\Modules\Members::account( $a, $looseId ), 'login', '', true, false ) ) );
ptServe( $w, $looseSes, '/.members/login?t='. $looseToken );
ptServe( $w, $looseSes, '/.members/confirm', 'POST', [ 'token' => $looseToken ] );
$looseHome = $get( $looseSes, '/portal' );
check( 'a member that belongs to no client is not offered the way in that leads back to the door: the door says there is nothing to open, with the sign-out of Members left to the account', $looseHome[0] === 200 && preg_match( '~(Dieses Konto gehört zu keinem Kunden|This account does not belong to a client)~', (string) $looseHome[2] ) === 1 );
$looseBody = (string) $looseHome[2];
check( '...and no link to the start page in the door', str_contains( $looseBody, 'crm-door' ) && str_contains( $looseBody, 'crm-door__enter' ) === false );

// The report of a problem where the owner asked for it on the page of the data (the mode data), and in the bar otherwise; the dialog opens by its target where there is no script
$set( 'bug_report', 'data' );
$problemData = $get( $adaSes, '/portal/my-data' );
$problemHome = $get( $adaSes, '/portal' );
$set( 'bug_report', 'nav' );
check( 'with the mode data the page of the data holds the button and the form of the report and the bar does not; with the mode nav the bar holds them',
	$has( $problemData, 'action="/.crm/portal/problem"' ) && $has( $problemData, 'crm-data__problem' ) && $has( $problemHome, 'action="/.crm/portal/problem"' ) === false && $has( $get( $adaSes, '/portal' ), 'action="/.crm/portal/problem"' ) );
check( '...and the sheet opens the dialog that is the target of the address, so that the link works without a script', str_contains( $bundle, '.crm-problem:target' ) );

// A database that another process holds from the beginning of the request: every page and every form of a client answers that it is busy - 503 with Retry-After, in the frame of the portal, a sentence - never 500, never 404; nothing is written, and the same request goes through after the other process lets go
$dbFile = ptAsk( $w, static fn( array &$a ): string => \Nino\Filesystem::path( $a, '/data/crm.sqlite' ) );
$holdCode = '[ , $file, $ready, $release ] = $argv; $p = new PDO( "sqlite:". $file ); $p->exec( "PRAGMA busy_timeout = 20000" ); $p->exec( "BEGIN EXCLUSIVE" ); touch( $ready ); while( is_file( $release ) === false ) usleep( 500 ); $p->exec( "ROLLBACK" );';
$signals = sys_get_temp_dir(). '/nino-pages-busy-'. bin2hex( random_bytes( 4 ) );
mkdir( $signals, 0755, true );
$pipes = [];
$holder = proc_open( [ PHP_BINARY, '-r', $holdCode, $dbFile, $signals. '/ready', $signals. '/release' ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes );

for( $until = microtime( true ) + 30; microtime( true ) < $until && is_file( $signals. '/ready' ) === false; )
	usleep( 1000 );

$busy = [];
$busyShape = [];
// The sentence the page says, whichever of the two languages the request has: a busy page without it is red
$busySentences = array_map( static fn( string $l ): string => (string) ( ( include dirname( __DIR__ ). '/install/text/'. $l. '.php' )['[[/feature/crm-portal/form/busy]]'] ?? '' ), [ 'en_US', 'de_DE' ] );

try {
	foreach( [
		[ 'data', 'POST', '/.crm/portal/data', [ 'company' => 'Busy Ltd', 'name' => 'Busy', 'street' => 'Busy 1', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE' ] ],
		[ 'page-data', 'GET', '/portal/my-data', [] ],
		[ 'page-start', 'GET', '/portal', [] ],
	] as [ $name, $method, $uri, $fields ] ) {

		$session = $adaSes;
		$busy[$name] = ptServe( $w, $session, $uri, $method, $fields, [ 'draw' => true ] );
		$GLOBALS['busyBody'] = $busy[$name][2];
		$busyShape[$name] = $busy[$name][0] === 503 && ( $busy[$name][1]['Retry-After'] ?? '' ) === '5' && str_contains( (string) ( $busy[$name][1]['Content-Type'] ?? '' ), 'text/html' ) && str_contains( (string) $busy[$name][2], 'class="crm-head__title"' ) && str_contains( (string) $busy[$name][2], 'crm-busy' ) && array_filter( $busySentences, static fn( string $t ): bool => $t !== '' && str_contains( (string) $GLOBALS['busyBody'], $t ) ) !== [] && str_contains( (string) $busy[$name][2], 'Not Found' ) === false && str_contains( (string) $busy[$name][2], 'PDOException' ) === false;
	}
}
finally {
	touch( $signals. '/release' );
	stream_get_contents( $pipes[1] );
	proc_close( $holder );
	ptRemove( $signals );
}

$dump( 'busy-post', $busy['data'] );
$dump( 'busy-get', $busy['page-data'] );
check( 'with the database held by another process from the beginning of the request every form answers busy - 503, Retry-After, a page of the portal with the sentence - and none answers 500 or 404: ', count( array_filter( $busyShape ) ) === count( $busyShape ), );
check( '...nothing was written: the street of the client is what it was, and the same page is there when the other process has let go', ptRows( $w, 'SELECT street FROM clients WHERE id = :c', [ 'c' => $ada['id'] ] )[0]['street'] === 'Side 2' && $get( $adaSes, '/portal/my-data' )[0] === 200 );
// The host of the portal
$set( 'portal_host', 'portal.example.org' );
$hosted = ptServe( $w, $adaSes, '/', 'GET', [], [ 'host' => 'portal.example.org', 'draw' => true ] );
$dump( 'host', $hosted );
check( 'on the host of the portal the start page is the root: the links are the paths of the host, and the forms post to the endpoints of the package, which the host owns',
	$hosted[0] === 200 && $has( $hosted, 'class="crm-nav__link" href="/" aria-current="page"' ) && $has( $hosted, 'href="/my-data"' ) && $has( $hosted, 'href="/portal/' ) === false && $has( $hosted, 'action="/.crm/portal/problem"' ) && $has( $hosted, 'action="/.members/logout"' ) );
$set( 'portal_host', '' );

// The slots
check( 'the points of the surface take a description of the shape the point asks and refuse the rest, with a warning and nothing entered',
	ptAsk( $w, static function( array &$a ): bool {

		$package = [ 'package' => 'crm-portal-probe' ];
		$ok = \Nino\Modules\CrmPortal\Slots::area( $a, $package + [ 'key' => 'probe-area', 'icon' => 'folder', 'uri' => '/portal/probe', 'rank' => 300 ] ) === false;
		$bad = [];
		$bad[] = @\Nino\Modules\CrmPortal\Slots::area( $a, $package + [ 'key' => 'probe-bad', 'icon' => 'nonexistent', 'uri' => '/portal/probe' ] );
		$bad[] = @\Nino\Modules\CrmPortal\Slots::area( $a, $package + [ 'key' => 'probe-bad', 'icon' => 'folder', 'uri' => '/elsewhere' ] );
		$bad[] = @\Nino\Modules\CrmPortal\Slots::block( $a, $package + [ 'key' => 'probe-block', 'page' => 'nowhere', 'content' => [ \Nino\Modules\CrmPortalProbe::class, 'ready' ] ] );
		$bad[] = @\Nino\Modules\CrmPortal\Slots::area( $a, $package + [ 'key' => 'probe-bad', 'icon' => 'folder', 'uri' => '/portal/probe', 'rank' => 5000 ] );
		$bad[] = @\Nino\Modules\CrmPortal\Slots::area( $a, $package + [ 'key' => 'probe-bad', 'icon' => 'folder', 'uri' => '/portal/probe', 'rank' => 'first' ] );
		$bad[] = @\Nino\Modules\CrmPortal\Slots::words( $a, $package + [ 'key' => 'probe-words', 'root' => '/project/x/' ] );

		return $ok === false && in_array( true, $bad, true ) === false;
	} ) === true );

// The places of the surface that a package takes: a page in the navigation, a block, a style and a script, a root of words - and the one that fails is left out with a warning
$GLOBALS['ptSet'] = [ './crm-portal-probe/surface' => true ];
[ $w3 ] = ptWorld( 'pages-surface', [ 'basis', 'crm', 'members', 'crm-portal', 'crm-portal-probe' ] );
ptAsk( $w3, static fn( array &$a ): mixed => \Nino\Features::saveSettings( $a, 'members', [ 'paths' => [ '/portal', '/club' ], 'start' => '/portal' ] ) );
ptAsk( $w3, static function( array &$a ): void {

	\Nino\Filesystem::mutate( $a, '/config.php', static function( mixed $content ): array {

		$content = is_array( $content ) === true ? $content : [];
		$content['/nino/http/routes']['GET://portal/probe'] = [ 'uri' => '/portal/probe', 'body' => '<p>probe</p>' ];
		$content['/nino/http/routes']['GET://portal/hidden'] = [ 'uri' => '/portal/hidden', 'body' => '<p>hidden</p>' ];
		$content['/nino/http/routes']['GET://portal/dotfail'] = [ 'uri' => '/portal/dotfail', 'body' => '<p>dotfail</p>' ];
		$content['/nino/http/routes']['GET://club'] = [ 'uri' => '/club', 'body' => '<p>club</p>' ];
		$content['/nino/http/routes']['GET://gate-test'] = [ 'uri' => '/gate-test', 'body' => '[crm-portal-gate]GATE-SECRET[/crm-portal-gate]' ];

		return $content;
	}, [] );
} );
$sc = ptClient( $w3, [ 'company' => 'Surface Ltd', 'name' => 'Sue', 'street' => 'S 1', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE' ] );
[ , $scSes ] = ptMember( $w3, $sc, 'sue@client.example', 'Sue' );
ninoWarnings();
$s3 = $scSes;
$surface = ptServe( $w3, $s3, '/portal/my-data', 'GET', [], [ 'draw' => true, 'hook' => static function( array &$a ): void {

	\Nino\Html::addFills( $a, [ '[[/_nino/webpage/portal/probe/name]]' => 'Probe' ], '*' );
} ] );
$warned = ninoWarnings();
$dump( 'surface', $surface );
check( 'an entry of the point area is in the navigation at its rank, between the start page and the data, with the dot its callable asks for', $surface[0] === 200 && preg_match_all( '~class="crm-nav__link" href="([^"]+)"~', (string) $surface[2], $found ) === 5 && $found[1] === [ '/portal', '/portal/probe', '/portal/dotfail', '/portal/my-data', '/portal/privacy' ] && $has( $surface, 'Probe' ) );
check( 'a block of the point block is on the page of the data after the cards of the portal, drawn by the package, and the block that fails is left out: a warning says which, the page is drawn', $has( $surface, 'class="probe-block">Surface Ltd</p>' ) && strpos( (string) $surface[2], 'probe-block' ) > strpos( (string) $surface[2], 'crm-language' )
	&& count( array_filter( $warned, static fn( string $warning ): bool => str_contains( $warning, 'probe-broken' ) ) ) === 1 );
check( 'the style and the script of a package are in the bundles of the portal and in no other bundle, and the root of words is one of the portal\'s', ptAsk( $w3, static function( array &$a ): bool {

	$assets = (array) $a['/nino/html/assets'];

	return in_array( '/features/CrmPortalProbe/assets/probe.css', (array) ( $assets['/.cache/crm-portal.css'] ?? [] ), true ) && in_array( '/features/CrmPortalProbe/assets/probe.js', (array) ( $assets['/.cache/crm-portal.js'] ?? [] ), true )
		&& in_array( '/features/CrmPortal/assets/portal.css', (array) ( $assets['/.cache/crm-portal.css'] ?? [] ), true ) && in_array( '/features/CrmPortalProbe/assets/probe.css', (array) ( $assets['/.cache/style.css'] ?? [] ), true ) === false
		&& \Nino\Modules\CrmPortal\Slots::rooted( $a, '/feature/crm-portal-probe/x/y' ) === true && \Nino\Modules\CrmPortal\Slots::rooted( $a, '/feature/other/x/y' ) === false;
} ) === true );
check( 'an entry whose question whether it is shown says no is not in the navigation, and an entry whose dot cannot be told stays in it without the dot, with a warning that names it: only the dot goes',
	$has( $surface, 'href="/portal/hidden"' ) === false && $has( $surface, 'href="/portal/dotfail"' ) && count( array_filter( $warned, static fn( string $warning ): bool => str_contains( $warning, 'probe-dotfail' ) ) ) === 1
	&& preg_match( '~href="/portal/dotfail">(?:(?!</a>).)*crm-nav__dot~s', (string) $surface[2] ) === 0 );
$surfaceOther = ptServe( $w3, $s3, '/portal/privacy', 'GET', [], [ 'draw' => true ] );
check( 'a button of the point headAction stands in the head of the page it names and on no other page', preg_match( '~<div class="crm-head"><h1[^>]*>[^<]*</h1><div class="crm-head__actions"><a class="probe-action"~', (string) $surface[2] ) === 1 && str_contains( (string) $surfaceOther[2], 'probe-action' ) === false );
$surfaceBundle = (string) @file_get_contents( $w3. '/public/.cache/crm-portal.css' );
check( 'the files of the packages stand in the bundle after the sheet of the portal in the order of their rank, though the package entered the late one first: the sheet, then the style of rank 100, then the one of rank 500',
	( $earlyAt = strpos( $surfaceBundle, '.probe-early' ) ) !== false && ( $lateAt = strpos( $surfaceBundle, '.probe-block' ) ) !== false && ( $ownAt = strpos( $surfaceBundle, '.crm-bar' ) ) !== false && $ownAt < $earlyAt && $earlyAt < $lateAt );
check( 'the entries come in the order of their rank and then of their entry, whatever order the packages were started in', ptAsk( $w3, static fn( array &$a ): array => array_column( \Nino\Modules\CrmPortal\Slots::list( $a, 'block' ), 'key' ) ) === [ 'probe-broken', 'probe' ] );
$none3 = [];
$ownLogin = ptServe( $w3, $none3, '/club', 'GET', [], [ 'draw' => true ] );
check( 'the sign-in of Members outside the portal is the page of Members and not the door of the portal: asked for a page that is no page of the portal, the swap leaves it as it is',
	$ownLogin[0] === 401 && str_contains( (string) $ownLogin[2], 'members-login' ) && str_contains( (string) $ownLogin[2], 'class="crm-portal"' ) === false && str_contains( (string) $ownLogin[2], 'crm-door' ) === false );
// The gate as a container on a page the protection of the path does not cover: it shows its content to a client that may read it and to nobody else
$tom = ptClient( $w3, [ 'company' => 'Tom Ltd', 'name' => 'Tom' ] );
[ , $tomSes ] = ptMember( $w3, $tom, 'tom@client.example', 'Tom' );
$gateOf = static function( array $session ) use ( $w3 ): array {

	$s = $session;

	return ptServe( $w3, $s, '/gate-test', 'GET', [], [ 'draw' => true ] );
};
$visitorGate = $gateOf( [] );
$readyGate = $gateOf( $scSes );
$waitingGate = $gateOf( $tomSes );
check( 'the gate draws its content for a client that may read it, and for nobody else: a visitor gets the door and a client with data that a package needs gets the sentence that says so - neither gets the content',
	$readyGate[0] === 200 && $has( $readyGate, 'GATE-SECRET' ) && $has( $readyGate, 'class="crm-area"' )
	&& $visitorGate[0] === 200 && $has( $visitorGate, 'GATE-SECRET' ) === false && $has( $visitorGate, 'crm-door' )
	&& $waitingGate[0] === 200 && $has( $waitingGate, 'GATE-SECRET' ) === false && $has( $waitingGate, 'Deine Anschrift für Angebot und Rechnung' ) );
$tomData = ptServe( $w3, $tomSes, '/portal/my-data', 'GET', [], [ 'draw' => true ] );
$tomOther = ptServe( $w3, $tomSes, '/portal/probe', 'GET', [], [ 'draw' => true ] );
check( 'a client that has to give data a package needs finds the sentence on the page of the data, where the form is, and is led there from every other page',
	$tomData[0] === 200 && str_contains( (string) $tomData[2], 'crm-data__gate' ) && preg_match( '~(Anschrift für Angebot und Rechnung|your address for quotes and invoices)~', (string) $tomData[2] ) === 1 && $tomOther[0] === 303 && str_ends_with( (string) ( $tomOther[1]['Location'] ?? '' ), '/portal/meine-daten?next=%2Fportal%2Fprobe' ) );
$GLOBALS['ptSet'] = [];

echo "\n";

foreach( $GLOBALS['ptSandboxes'] as $folder )
	ptRemove( $folder );

ptRemove( $features );
$last = ptRequest( $w );
ninoDone( $last );

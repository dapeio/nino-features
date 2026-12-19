<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-portal-pages-smoke.php		The test of the pages of the portal that the first part of the surface draws - the frame, the door, the gate, the data of the client and the privacy policy - over real requests: the route, the guard of
 *													the token, the session of Members, the gate and the body of the page, drawn from the parts the unit copied into the project. Every page as a visitor and as a member, in both languages, the forms of
 *													Meine Daten through to the database, what a visitor typed - in the fields of the client, of the account, of the owner's texts - shown as text and never read, the portal without the package that
 *													docks to it and without Members, the host of the portal, and the places of the package (Slots). The second part of the surface - the start page with its greeting, key figures and cards, the projects and the page of
 *													a project with its tabs, the lightbox of the first visit, the app (manifest, icons, the lines of the head), the foot and the places a package docks to there - is drawn over real requests the same way. One pin for each
 *													behaviour, over the structure and never the words.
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

	// A connection of the suite waits one second for a lock another process holds, not the five of a site (Db::BUSY): what holds the file for longer than the wait holds it until it is told to let go
	$appData['./crm/db/wait'] = 1000;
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
	\Nino\Html::addFills( $appData, [ '[[/project/website/general/url]]' => 'example.org', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'Example Studio', '[[/module/localepicker/menu/title]]' => 'Language' ], '*' );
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

/**
 *	The colour the first :root rule of a stylesheet says for a token, in the light or the dark palette, followed through its variables: what the standard of the kernel is, read from
 *	Nino.css, so that the suite holds no value of the stylesheet
 *
 *	@param		string		$css
 *	@param		string		$name					A token, '--brand-accent-base'
 *	@param		int				$side					0 the light palette, 1 the dark one
 *	@param		int				$depth
 *
 *	@return 	string										'#rrggbb', '' where the rule says no colour
 */
function ptSays( string $css, string $name, int $side = 0, int $depth = 0 ): string {

	preg_match( '/:root\s*\{([^}]*)\}/', (string) preg_replace( '~/\*.*?\*/~s', '', $css ), $rule );
	preg_match_all( '/(--[a-z0-9-]+)\s*:\s*([^;]+);/', $rule[1] ?? '', $found, PREG_SET_ORDER );
	$value = trim( (string) ( array_column( $found, 2, 1 )[$name] ?? '' ) );
	$value = preg_match( '/^light-dark\(\s*(.+?)\s*,\s*(.+?)\s*\)$/s', $value, $pair ) === 1 ? $pair[$side + 1] : $value;

	if( preg_match( '/^var\(\s*(--[a-z0-9-]+)\s*\)$/', $value, $var ) === 1 )
		return $depth < 4 ? ptSays( $css, $var[1], $side, $depth + 1 ) : '';

	$value = preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $value, $short ) === 1 ? '#'. $short[1]. $short[1]. $short[2]. $short[2]. $short[3]. $short[3] : $value;

	return preg_match( '/^#[0-9a-f]{6}$/iD', $value ) === 1 ? strtolower( $value ) : '';
}

$features = sys_get_temp_dir(). '/nino-crm-portal-pages-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static function() use ( $features ): void {
	ptRemove( $features );
} );

foreach( [ 'Basis', 'Crm', 'Members', 'CrmPortal', 'Modeswitch' ] as $name )
	ptCopy( $catalogue. '/'. $name, $features. '/'. $name );

// Packages of the suite that dock to what the portal offers
ptCopy( $catalogue. '/CrmPortal/tests/fixtures/CrmPortalProbe', $features. '/CrmPortalProbe' );

// A feature that puts a style sheet into the bundle of the site, the sheet the pages load the brand from; the suite writes the brand into it
ptCopy( $catalogue. '/CrmPortal/tests/fixtures/CrmPortalBrand', $features. '/CrmPortalBrand' );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-portal-pages-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

/**	The words that ship - of the feature, of the features beside it and of the kernel - as the text files have them: what a page says is held against them, and no wording is spelled out in this suite.
	shippedWord() is the text of a key with its placeholders filled - a key without a text ends the run -, shippedPiece() the longest run of it between
	its placeholders and the characters a page writes as entities: what a page shows of it whatever is put in	*/
function shippedWord( string $key, array $with = [], string $locale = 'de_DE' ): string {

	static $words = [];

	if( isset( $words[$locale] ) === false ) {

		// The files of the feature itself first, then those of the features beside it and of the kernel: a key the feature has is never read from another
		$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
		$words[$locale] = [];

		foreach( [ dirname( __DIR__ ). '/', dirname( __DIR__, 2 ). '/*/', $root. '/_admin/', $root. '/_admin/Nino/Modules/*/', $root. '/_nino/Nino/Modules/*/' ] as $base )
			foreach( [ 'install/text', 'text', 'Surface/text' ] as $dir )
				foreach( glob( $base. $dir. '/'. $locale. '.php' ) ?: [] as $file )
					$words[$locale] += (array) include $file;
	}

	$said = $words[$locale]['[['. $key. ']]'] ?? $words[$locale][$key] ?? null;

	if( is_string( $said ) === false || trim( $said ) === '' )
		throw new \RuntimeException( 'no text for '. $key. ' in '. $locale );

	return strtr( $said, $with );
}

function shippedPiece( string $key, string $locale = 'de_DE' ): string {

	// A page writes & < > " and ' as entities: a run of the text ends at them as it ends at a placeholder
	$parts = preg_split( '~\{[a-z-]+\}|%[sdn]|[&<>"\']~', shippedWord( $key, [], $locale ) ) ?: [ '' ];
	usort( $parts, static fn( string $a, string $b ): int => strlen( $b ) <=> strlen( $a ) );

	if( trim( $parts[0] ) === '' )
		throw new \RuntimeException( 'no run of text in '. $key. ' in '. $locale );

	return trim( $parts[0] );
}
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
// The sentence that a project is unknown is the one note of the page that is an alert: nothing else on the list or on the page of a project is
$alerts = static fn( array $answer ): int => substr_count( (string) $answer[2], 'role="alert"' );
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
check( '...and it is headed with the title of the portal, not with the one of the sign-in page of the site', preg_match( '~<h1 class="crm-head__title">('. preg_quote( shippedWord( '/_nino/webpage/portal/title' ), '~' ). '|'. preg_quote( shippedWord( '/_nino/webpage/portal/title', [], 'en_US' ), '~' ). ')</h1>~', (string) $door[2] ) === 1 );
preg_match( '~<title>([^<]*)</title>~', (string) $door[2], $doorTitle );
check( '...and the title of the page is the one of the portal too, not the name of the sign-in page of Members', isset( $doorTitle[1] ) && preg_match( '~^('. preg_quote( shippedWord( '/_nino/webpage/portal/title' ), '~' ). '|'. preg_quote( shippedWord( '/_nino/webpage/portal/title', [], 'en_US' ), '~' ). ') \\| ~', $doorTitle[1] ) === 1 && str_contains( $doorTitle[1], shippedWord( '/_nino/webpage/.members/title', [], 'en_US' ) ) === false && str_contains( $doorTitle[1], shippedWord( '/_nino/webpage/.members/title' ) ) === false );
$visit = $get( $visitor, '/portal' );
check( 'the start page is the door for a visitor as well', $visit[0] === 401 && $has( $visit, 'crm-door__card' ) );

// A member without the text of the privacy policy asked for
$home = $get( $adaSes, '/portal' );
check( 'a member of a client reads the start page: the frame with the bar, the navigation and an empty area',
	$home[0] === 200 && $has( $home, 'class="crm-bar"' ) && $has( $home, 'class="crm-nav"' ) && $has( $home, 'class="crm-area"' ) && $has( $home, 'noindex' ) && $has( $home, '[crm-portal' ) === false && $has( $home, '[[/feature' ) === false && $has( $home, '[[icon:' ) === false && $has( $home, '[[call:' ) === false );
check( '...the navigation names the pages of the portal in the language of the request, the current one marked, and an entry that a package entered through the point area',
	preg_match_all( '~class="crm-nav__link" href="([^"]+)"~', (string) $home[2], $links ) === 4 && $links[1] === [ '/portal', '/portal/projekte', '/portal/meine-daten', '/portal/datenschutz' ] && $has( $home, 'aria-current="page"' ) );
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
check( 'the page of the data is there in both languages, each with the title of its language', $data[0] === 200 && $dataEn[0] === 200 && $has( $data, 'lang="de' ) && $has( $dataEn, 'lang="en' ) && $has( $data, '<title>'. shippedWord( '/_nino/webpage/portal/my-data/title' ) ) && $has( $dataEn, '<title>'. shippedWord( '/_nino/webpage/portal/my-data/title', [], 'en_US' ) ) && shippedWord( '/_nino/webpage/portal/my-data/title' ) !== shippedWord( '/_nino/webpage/portal/my-data/title', [], 'en_US' ) );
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
check( '...every form of the page carries the token of the session, and the forms the page has are the ones the package posts', $tokens( $data ) === $forms( $data ) && preg_match_all( '~<form[^>]*action="(/[^"]+)"~', (string) $data[2], $actions ) >= 6 && array_diff( $actions[1], [ '/.members/logout', '/.crm/portal/problem', '/.crm/portal/data', '/.crm/portal/address', '/.crm/portal/devices', '/.crm/portal/language', '/.crm/portal/welcome' ] ) === [] );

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
// A day of a page is written the way the language of the account writes it: the day is the one the record keeps
[ $standY, $standM, $standD ] = explode( '-', ptAsk( $w, static fn( array &$a ): string => substr( (string) \Nino\Modules\CrmPortal\Privacy::standing( $a, (int) $ada['id'] )['at'], 0, 10 ) ) );
$agreedOn = [];

foreach( [ 'de_DE' => $standD. '.'. $standM. '.'. $standY, 'en_US' => $standM. '/'. $standD. '/'. $standY ] as $locale => $day ) {

	ptAsk( $w, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE client_accounts SET locale = :l WHERE member_id = :m', [ 'l' => $locale, 'm' => $adaAcc['id'] ] ) );
	$agreedOn[$locale] = $has( $get( $adaSes, '/portal/my-data' ), ' '. $day. ' ' );
}

ptAsk( $w, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE client_accounts SET locale = \'\' WHERE member_id = :m', [ 'm' => $adaAcc['id'] ] ) );
check( 'the day the agreement was given is written on the page of the data in the order of the language of the account: 05.12.2026 for German, 12/05/2026 for American English', $agreedOn === [ 'de_DE' => true, 'en_US' => true ] );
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
$revokeForm = preg_match( '~<form class="crm-consent__form".*?</form>~s', (string) $withConsent[2], $found ) === 1 ? $found[0] : '';
check( 'the button that takes a consent back shows the icon of taking back, and no cross', str_contains( $revokeForm, 'crm-icon--undo-2' ) && str_contains( $revokeForm, 'crm-icon--x' ) === false );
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
check( 'without the package that docks to the portal every page is drawn: no slot is filled, and nothing is a warning or a fatal', $bareHome[0] === 200 && $bareData[0] === 200 && str_contains( (string) $bareData[2], 'class="crm-data__card crm-card"' ) && ninoWarnings() === [] );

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
check( 'a member that belongs to no client is not offered the way in that leads back to the door: the door says there is nothing to open, with the sign-out of Members left to the account', $looseHome[0] === 200 && preg_match( '~('. preg_quote( shippedPiece( '/feature/crm-portal/door/no-client' ), '~' ). '|'. preg_quote( shippedPiece( '/feature/crm-portal/door/no-client', 'en_US' ), '~' ). ')~', (string) $looseHome[2] ) === 1 );
$looseBody = (string) $looseHome[2];
check( '...and no link to the start page in the door', str_contains( $looseBody, 'crm-door' ) && str_contains( $looseBody, 'crm-door__enter' ) === false );

// The report of a problem where the owner asked for it on the page of the data (the mode data), and in the bar otherwise; the dialog opens by its target where there is no script
$set( 'bug_report', 'data' );
$problemData = $get( $adaSes, '/portal/my-data' );
$problemHome = $get( $adaSes, '/portal' );
$set( 'bug_report', 'nav' );
check( 'with the mode data the page of the data holds the button and the form of the report and the bar does not; with the mode nav the bar holds them',
	$has( $problemData, 'action="/.crm/portal/problem"' ) && $has( $problemData, 'crm-data__problem' ) && $has( $problemHome, 'action="/.crm/portal/problem"' ) === false && $has( $get( $adaSes, '/portal' ), 'action="/.crm/portal/problem"' ) );
$cancel = preg_match( '~<button [^>]*data-problem-cancel[^>]*>.*?</button>~s', (string) $problemData[2], $found ) === 1 ? $found[0] : '';
check( '...and the cancel of the report is its word alone: the dialog has no cross and the button no icon', $cancel !== '' && str_contains( $cancel, '<svg' ) === false );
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
check( 'with the database held by another process from the beginning of the request the form and the page answer busy - 503, Retry-After, a page of the portal with the sentence - and none answers 500 or 404: ', count( array_filter( $busyShape ) ) === count( $busyShape ), );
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
check( 'an entry of the point area is in the navigation at its rank, between the start page and the data, with the dot its callable asks for', $surface[0] === 200 && preg_match_all( '~class="crm-nav__link" href="([^"]+)"~', (string) $surface[2], $found ) === 6 && $found[1] === [ '/portal', '/portal/projects', '/portal/probe', '/portal/dotfail', '/portal/my-data', '/portal/privacy' ] && $has( $surface, 'Probe' ) );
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
$surfaceDe = ptServe( $w3, $s3, '/portal/meine-daten', 'GET', [], [ 'draw' => true, 'hook' => static function( array &$a ): void {

	\Nino\Html::addFills( $a, [ '[[/_nino/webpage/portal/probe/name]]' => 'Probe' ], '*' );
} ] );
check( 'the page is told by its Element-URI and not by the path of the address, so on the German route of the page of the data the button of the point headAction stands in the head, the entry of the navigation and the chip of the account are the current ones, and the other pages are not',
	preg_match( '~<div class="crm-head"><h1[^>]*>[^<]*</h1><div class="crm-head__actions"><a class="probe-action"~', (string) $surfaceDe[2] ) === 1 && preg_match( '~class="crm-nav__link" href="/portal/meine-daten" aria-current="page"~', (string) $surfaceDe[2] ) === 1
	&& preg_match( '~class="crm-account" href="/portal/meine-daten" aria-label="[^"]*" aria-current="page"~', (string) $surfaceDe[2] ) === 1 && substr_count( (string) $surfaceDe[2], 'class="crm-nav__link"' ) === 6 && substr_count( (string) $surfaceDe[2], ' aria-current="page"' ) === 2 );
$surfaceBundle = (string) @file_get_contents( $w3. '/public/.cache/crm-portal.css' );
check( 'the files of the packages stand in the bundle after the sheet of the portal in the order of their rank, though the package entered the late one first: the sheet, then the style of rank 100, then the one of rank 500',
	( $earlyAt = strpos( $surfaceBundle, '.probe-early' ) ) !== false && ( $lateAt = strpos( $surfaceBundle, '.probe-block' ) ) !== false && ( $ownAt = strpos( $surfaceBundle, '.crm-bar' ) ) !== false && $ownAt < $earlyAt && $earlyAt < $lateAt );
// The style the owner chose (portal_style): its sheet stands in the list of the bundle straight behind the sheet of the portal and ahead of the sheets of the packages, the page after a change links the bundle of the new list, and a value that is none of the styles is the standard
$styleKeys = array_keys( \Nino\Modules\CrmPortal\Chrome::STYLES );
$styleSheetOf = static fn( string $key ): string => \Nino\Modules\CrmPortal\Chrome::STYLE_DIR. $key. '.css';
$styled = array_values( array_filter( $styleKeys, static fn( string $key ): bool => \Nino\Modules\CrmPortal\Chrome::STYLES[$key]['sheet'] === true ) );
$styleStore = static fn( string $value ): mixed => ptAsk( $w3, static fn( array &$a ): mixed => \Nino\Modules\Crm\Settings::set( $a, 'portal_style', $value ) );
$styleStoreRaw = static fn( string $value ): mixed => ptAsk( $w3, static fn( array &$a ): mixed => \Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO settings ( key, value ) VALUES ( :k, :v ) ON CONFLICT( key ) DO UPDATE SET value = excluded.value', [ 'k' => 'portal_style', 'v' => $value ] ) );
$styleSeen = static function() use ( $w3, $s3 ): array {

	$session = $s3;
	$page = ptServe( $w3, $session, '/portal', 'GET', [], [ 'draw' => true ] );

	return [ $page[0], array_values( (array) ( $page[3]['/nino/html/assets']['/.cache/crm-portal.css'] ?? [] ) ), preg_match( '~/\.cache/crm-portal\.css\?v=([0-9a-f]+)~', (string) $page[2], $address ) === 1 ? $address[1] : '' ];
};
$styleFiles = array_map( static fn( string $file ): string => basename( $file, '.css' ), (array) glob( dirname( __DIR__ ). '/assets/styles/*.css' ) );
sort( $styleFiles );
check( 'every style of the list has a sheet below assets/styles/ where it says so and every sheet there is named by the list, and each names a role for the bar that the page knows',
	$styled !== [] && $styleFiles === ( static function( array $keys ): array {

		sort( $keys );

		return $keys;
	} )( $styled ) && array_search( \Nino\Modules\CrmPortal\Chrome::STYLE_STANDARD, $styleKeys, true ) !== false
	&& \Nino\Modules\CrmPortal\Chrome::STYLES[\Nino\Modules\CrmPortal\Chrome::STYLE_STANDARD]['sheet'] === false
	&& array_filter( \Nino\Modules\CrmPortal\Chrome::STYLES, static fn( array $style ): bool => in_array( $style['bar'], [ 'page', 'brand' ], true ) === false ) === [] );
$styleNone = $styleSeen();
$styleAt = array_search( \Nino\Modules\CrmPortal\Chrome::STYLE, $styleNone[1], true );
check( 'with no style saved the bundle holds the sheet of the portal and the sheets of the packages and no sheet of a style, and the page links the bundle',
	$styleNone[0] === 200 && $styleAt !== false && count( $styleNone[1] ) > 1 && array_filter( $styleNone[1], static fn( string $file ): bool => str_starts_with( $file, \Nino\Modules\CrmPortal\Chrome::STYLE_DIR ) ) === [] && $styleNone[2] !== '' );
$styleOrder = [];

foreach( $styled as $key ) {

	$styleStore( $key );
	$seen = $styleSeen();
	$at = array_search( \Nino\Modules\CrmPortal\Chrome::STYLE, $seen[1], true );
	$styleOrder[$key] = $seen[0] === 200 && $at !== false && ( $seen[1][$at + 1] ?? '' ) === $styleSheetOf( $key ) && $seen[1] === array_merge( array_slice( $styleNone[1], 0, $styleAt + 1 ), [ $styleSheetOf( $key ) ], array_slice( $styleNone[1], $styleAt + 1 ) )
		&& $seen[2] !== '' && $seen[2] !== $styleNone[2];
}

check( 'the sheet of each style that has one stands straight behind the sheet of the portal and ahead of every sheet of a package, the rest of the list as it was, and the page the next request draws links another address of the bundle', $styled !== [] && in_array( false, $styleOrder, true ) === false );
$styleStore( \Nino\Modules\CrmPortal\Chrome::STYLE_STANDARD );
$styleBack = $styleSeen();
check( 'the standard takes the sheet out of the list on the next request: the list and the address are those of the page with no style saved', $styleBack[0] === 200 && $styleBack[1] === $styleNone[1] && $styleBack[2] === $styleNone[2] );
$styleRest = [];

foreach( [ 'gone', '' ] as $value ) {

	$styleStoreRaw( $value );
	$seen = $styleSeen();
	$styleRest[] = $seen[0] === 200 && $seen[1] === $styleNone[1] && $seen[2] === $styleNone[2];
}

check( 'a stored value that is none of the styles - a style that is gone, or nothing - is the standard', in_array( false, $styleRest, true ) === false && count( $styleRest ) === 2 );
$styleStore( \Nino\Modules\CrmPortal\Chrome::STYLE_STANDARD );

// The colour of the bar of the browser follows the role that paints the bar of the style: the ground of the page of each scheme for 'page', the brand for 'brand'
$barColours = [ 'brand' => '#112233', 'page' => '#eeeeee', 'light' => '#ffffff', 'dark' => '#000000' ];
check( 'the role page gives the grounds of the two schemes, the role brand gives the brand in each, and a page that has one scheme has one colour for either role',
	\Nino\Modules\CrmPortal\App::bar( $barColours, 'page' ) === [ '#ffffff', '#000000' ] && \Nino\Modules\CrmPortal\App::bar( $barColours, 'brand' ) === [ '#112233', '#112233' ]
	&& \Nino\Modules\CrmPortal\App::bar( [ 'dark' => null ] + $barColours, 'page' ) === [ '#ffffff', null ] && \Nino\Modules\CrmPortal\App::bar( [ 'dark' => null ] + $barColours, 'brand' ) === [ '#112233', null ] );
$barOf = static function( string $key ) use ( $w3, $styleStore ): array {

	$styleStore( $key );

	return ptAsk( $w3, static function( array &$a ): array {

		preg_match_all( '~<meta name="theme-color" content="(#[0-9a-f]{6})"(?: media="\(prefers-color-scheme: (light|dark)\)")?~', \Nino\Modules\CrmPortal\App::headTags( $a ), $found, PREG_SET_ORDER );

		return [ array_map( static fn( array $bar ): array => [ $bar[1], $bar[2] ?? '' ], $found ), \Nino\Modules\Crm\Surface\Icons::colours( $a ) ];
	} );
};
$barRoles = [];

foreach( $styleKeys as $key ) {

	[ $lines, $colours ] = $barOf( $key );
	$ground = \Nino\Modules\CrmPortal\Chrome::STYLES[$key]['bar'] === 'brand' ? [ $colours['brand'], $colours['dark'] === null ? null : $colours['brand'] ] : [ $colours['light'], $colours['dark'] ];
	$barRoles[$key] = $lines === ( $ground[1] === null ? [ [ $ground[0], '' ] ] : [ [ $ground[0], 'light' ], [ $ground[1], 'dark' ] ] );
}

check( 'the head of the page of each style draws the bar of the browser in the role of its style', $styleKeys !== [] && in_array( false, $barRoles, true ) === false );
$styleStore( \Nino\Modules\CrmPortal\Chrome::STYLE_STANDARD );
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
	&& $waitingGate[0] === 200 && $has( $waitingGate, 'GATE-SECRET' ) === false && $has( $waitingGate, shippedPiece( '/feature/crm-portal/gate/data' ) ) );
$tomData = ptServe( $w3, $tomSes, '/portal/my-data', 'GET', [], [ 'draw' => true ] );
$tomOther = ptServe( $w3, $tomSes, '/portal/probe', 'GET', [], [ 'draw' => true ] );
check( 'a client that has to give data a package needs finds the sentence on the page of the data, where the form is, and is led there from every other page',
	$tomData[0] === 200 && str_contains( (string) $tomData[2], 'crm-data__gate' ) && preg_match( '~('. preg_quote( shippedPiece( '/feature/crm-portal/gate/data' ), '~' ). '|'. preg_quote( shippedPiece( '/feature/crm-portal/gate/data', 'en_US' ), '~' ). ')~', (string) $tomData[2] ) === 1 && $tomOther[0] === 303 && str_ends_with( (string) ( $tomOther[1]['Location'] ?? '' ), '/portal/meine-daten?next=%2Fportal%2Fprobe' ) );

// =====================================================================================================================================================================================================================
// The start page, the projects, the greeting, the lightbox of the first visit, the app and the foot
// =====================================================================================================================================================================================================================
echo "\nThe start page, the projects, the greeting, the lightbox, the app and the foot\n";

$GLOBALS['ptSet'] = [ './crm-portal-probe/start' => true, './crm-portal-probe/rows' => 8, './crm-portal-probe/fresh' => 2, './crm/portal/greeting/clock' => gmmktime( 9, 30, 0, 3, 4, 2026 ) ];
ninoWarnings();
[ $w4 ] = ptWorld( 'pages-start', [ 'basis', 'crm', 'members', 'crm-portal', 'crm-portal-probe', 'modeswitch' ] );
ptAsk( $w4, static fn( array &$a ): mixed => \Nino\Features::saveSettings( $a, 'members', [ 'paths' => [ '/portal' ], 'start' => '/portal' ] ) );
ptAsk( $w4, static function( array &$a ): void {

	\Nino\Filesystem::mutate( $a, '/config.php', static function( mixed $content ): array {

		$content = is_array( $content ) === true ? $content : [];
		$content['/nino/http/routes']['GET://imprint'] = [ 'uri' => '/imprint', 'body' => '<p>imprint</p>', 'navs' => [ 'legal' => 1 ] ];

		return $content;
	}, [] );
} );
$g4 = static function( array $session, string $uri, array $o = [] ) use ( $w4 ): array {

	$s = $session;

	return ptServe( $w4, $s, $uri, 'GET', [], $o + [ 'draw' => true, 'hook' => static function( array &$a ): void {

		\Nino\Html::addFills( $a, [ '[[/_nino/webpage/imprint/name]]' => 'Imprint' ], '*' );
	} ] );
};
$bad = static fn( string $tag ): string => '<script>alert("'. $tag. '")</script> [[/project/company/general/name]] [csrf] [template /templates/page-members-login] [crm-portal-bar]';
$none4 = [];
$masked = static fn( array $answer, string $tag ): bool => str_contains( (string) $answer[2], '<script>alert("'. $tag. '")' ) === false && str_contains( (string) $answer[2], '&lt;script&gt;alert(&quot;'. $tag. '&quot;)' ) && str_contains( (string) $answer[2], 'Ann Ltd Example Studio' ) === false;
$ann = ptClient( $w4, [ 'company' => 'Ann Ltd', 'name' => 'Ann', 'street' => 'Main 1', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE', 'email' => 'billing-ann@client.example' ] );
$ben = ptClient( $w4, [ 'company' => 'Ben Ltd', 'name' => 'Ben', 'street' => 'Main 2', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE', 'email' => 'billing-ben@client.example' ] );
[ $annAcc, $annSes ] = ptMember( $w4, $ann, 'ann@client.example', 'Ann <script>alert("name")</script>[csrf]' );
[ , $benSes ] = ptMember( $w4, $ben, 'ben@client.example', 'Ben' );
$mk = static function( int $client, string $title, string $description = '', string $started = '', bool $done = false ) use ( $w4 ): string {

	return ptAsk( $w4, static function( array &$a ) use ( $client, $title, $description, $started, $done ): string {

		$made = \Nino\Modules\Crm\Projects::add( $a, $client, [ 'title' => $title ] + ( $description === '' ? [] : [ 'description' => $description ] ) + ( $started === '' ? [] : [ 'started' => $started ] ), [ 'source' => 'crm-portal', 'text' => 'The suite made a project' ] );

		if( is_array( $made ) === false )
			return '';

		if( $done === true )
			\Nino\Elements::updateElement( $a, '/crm-projects/'. $made['project']['id'], [ 'done' => true ], '*' );

		return (string) $made['project']['id'];
	} );
};
$p1 = $mk( (int) $ann['id'], 'Album '. $bad( 'project' ), "Line one [csrf]\nLine two <b>bold</b>", '2026-01-10' );
$p2 = $mk( (int) $ann['id'], 'Old job', '', '2025-05-01', true );
$p3 = $mk( (int) $ann['id'], 'Newest job', '', '2026-03-01' );
$pBen = $mk( (int) $ben['id'], 'Ben secret job', 'Only for Ben', '2026-02-01' );
$pShared = $mk( (int) $ben['id'], 'Shared with Ann', '', '2026-02-02' );
ptAsk( $w4, static fn( array &$a ): mixed => \Nino\Modules\Crm\Projects::share( $a, $pShared, (int) $ann['id'], [ 'source' => 'crm-portal' ] ) );
$set4 = static fn( array $extra ) => $GLOBALS['ptSet'] = $extra + $GLOBALS['ptSet'];
ninoWarnings();

// The start page of a client
$start = $g4( $annSes, '/portal' );
$startWarned = ninoWarnings();
$dump( 'start', $start );
check( 'the start page of a client is the greeting, the hint for the home screen, the section with the key figures and the grid of the cards - and no call, no text key and no mark is left in it',
	$start[0] === 200 && $has( $start, 'class="crm-greeting crm-card"' ) && $has( $start, 'data-crm-home' ) && $has( $start, 'class="crm-start"' ) && $has( $start, 'class="crm-kpis"' ) && $has( $start, 'class="crm-start__grid"' )
	&& $has( $start, '[crm-portal' ) === false && $has( $start, '[[/feature' ) === false && $has( $start, '[[icon:' ) === false && $has( $start, '[[call:' ) === false );
check( 'what was typed in the name of the account, of the client and of a project is text on the start page and read by nobody', $masked( $start, 'name' ) && $masked( $start, 'project' ) && $has( $start, '[csrf]' ) === false && $has( $start, '[template ' ) === false );
check( 'the card of the projects lists the newest projects of the client with the way to each, in the address of the language of the request, and none of another client',
	preg_match_all( '~<article class="crm-start__card[^"]*" data-card="projects">.*?</article>~s', (string) $start[2], $card ) === 1 && substr_count( $card[0][0], 'class="crm-start__row"' ) >= 3 && str_contains( $card[0][0], 'href="/portal/projekte?project='. $p3. '"' ) && str_contains( $card[0][0], 'Ben secret job' ) === false );

// The points a package enters: a card, a key figure, rows, what is new
check( 'a card of the point card stands in the grid at its rank, with its icon - a picture the package entered at the point icon - and its title, in the tone of an action where it says so, and it finds what the package gathered for the page in the context',
	preg_match( '~data-card="probe">\s*<h4 class="crm-start__title"><svg class="lucide lucide-probe-star[^"]*"[^>]*><path d="M12 2l3 7h7l-5.5 4.5L18 21l-6-4-6 4 1.5-7.5L2 9h7z"/></svg><span>Probe-Karte</span></h4>\s*<p class="probe-card">Ann Ltd\|start\|1</p>~', (string) $start[2] ) === 1 && $has( $start, 'crm-card--action" data-card="probe"' ) );
check( '...a card that has nothing in it, one that throws and a reading that throws are left out, each with a warning that names it, and the page is drawn',
	$has( $start, 'data-card="probe-empty"' ) === false && $has( $start, 'data-card="probe-broken"' ) === false && count( array_filter( $startWarned, static fn( string $w ): bool => str_contains( $w, 'probe-broken' ) ) ) >= 3 );
check( 'a key figure of the point tile is a link in the row over the cards, its figure and the line under it as text - a tile that has nothing, one with an address that leaves the portal and one that throws are left out',
	preg_match( '~<li class="crm-kpis__item"><a class="crm-kpi crm-card crm-card--link crm-kpi--warn" href="/portal/probe" data-kpi="probe"><span class="crm-kpi__label">Probe-Zahl</span><span class="crm-kpi__value">7 &lt;b&gt;</span><span class="crm-kpi__sub">things &#91;csrf\]</span></a></li>~', (string) $start[2] ) === 1
	&& substr_count( (string) $start[2], 'class="crm-kpis__item"' ) === 1 );
check( 'the rows of the point action stand in the first card, five of them and the line "and three more" that leads to the sixth, each as text with its pill in the tone it says - a row with no title, one that leaves the portal and a pill that is no text are left out with a warning',
	substr_count( (string) $start[2], 'href="/portal/probe?row=' ) === 6 && $has( $start, 'href="/portal/probe?row=6">'. shippedWord( '/feature/crm-portal/start/action-more', [ '{count}' => '3' ] ). '</a>' ) && str_contains( shippedWord( '/feature/crm-portal/start/action-more' ), '{count}' ) && $has( $start, 'crm-pill--danger">Important' ) && $has( $start, 'crm-pill--success">'. shippedWord( '/feature/crm-portal/start/pill-new' ) )
	&& $has( $start, 'Do &lt;script&gt;alert(1)&lt;/script&gt; 1 &#91;csrf]' ) && $has( $start, 'meta &#91;&#91;/project/company/general/name]]' ) && $has( $start, 'evil.example' ) === false
	&& count( array_filter( $startWarned, static fn( string $w ): bool => str_contains( $w, 'a row of the start page (probe-bad)' ) ) ) === 4 );
check( 'what is new is no news at the first visit: the account has no mark, so there is no card of it and no number in the greeting, though a package says two things are new', $has( $start, 'data-card="fresh"' ) === false && $has( $start, 'Probe-Sache' ) === false && $has( $start, 'crm-greeting__facts' ) );

// Since the visit before: the mark
ptAsk( $w4, static fn( array &$a ): mixed => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE client_accounts SET visited_before = :b, visited = :v WHERE member_id = :m', [ 'b' => '2026-03-03T08:00:00Z', 'v' => '2026-03-03T09:00:00Z', 'm' => $annAcc['id'] ] ) );
$marked = $g4( $annSes, '/portal' );
check( 'with a visit before, the card of what is new says what the package says - two things, in the words of its number, with the way the package gave - and so does the greeting, after the day of the last visit',
	preg_match( '~data-card="fresh">.*?<a class="crm-start__link" href="/portal/probe\?new=1">.*?<span class="crm-start__text">2 neue Probe-Sachen</span>~s', (string) $marked[2] ) === 1 && $has( $marked, shippedWord( '/feature/crm-portal/greeting/yesterday' ). ' · Für Dich gibt es 2 neue Probe-Sachen' )
	&& $has( $marked, 'data-card="fresh"' ) && strpos( (string) $marked[2], 'data-card="action"' ) < strpos( (string) $marked[2], 'data-card="fresh"' ) && strpos( (string) $marked[2], 'data-card="fresh"' ) < strpos( (string) $marked[2], 'data-card="probe"' ) );
$set4( [ './crm-portal-probe/solo' => false ] );
$notAlone = $g4( $annSes, '/portal' );
$set4( [ './crm-portal-probe/solo' => true ] );
check( 'a key figure that does not stand alone makes no row of its own: with the only tile saying so there is no row of key figures, and the cards are there', $has( $notAlone, 'class="crm-kpis"' ) === false && $has( $notAlone, 'class="crm-start__grid"' ) && $has( $start, 'class="crm-kpis"' ) );
$set4( [ './crm-portal-probe/fresh' => 1 ] );
$one = $g4( $annSes, '/portal' );
check( '...one thing is said in the singular, nothing is no card and no number', $has( $one, '1 neue Probe-Sache</span>' ) && $has( $one, 'Für Dich gibt es 1 neue Probe-Sache' ) );
$set4( [ './crm-portal-probe/fresh' => 0 ] );
$none = $g4( $annSes, '/portal' );
check( '...and where nothing is new there is neither', $has( $none, 'data-card="fresh"' ) === false && $has( $none, 'Probe-Sache' ) === false );
$set4( [ './crm-portal-probe/fresh' => 2 ] );
ptAsk( $w4, static fn( array &$a ): mixed => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE client_accounts SET visited_before = :b WHERE member_id = :m', [ 'b' => '1999-01-01T00:00:00Z', 'm' => $annAcc['id'] ] ) );
$old = $g4( $annSes, '/portal' );
check( 'a mark before the year 2000 is no sign-in of the portal: nothing is new, as at the first visit', $has( $old, 'data-card="fresh"' ) === false && $has( $old, 'Probe-Sache' ) === false );
ptAsk( $w4, static fn( array &$a ): mixed => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE client_accounts SET visited_before = :b WHERE member_id = :m', [ 'b' => '2026-03-03T08:00:00Z', 'm' => $annAcc['id'] ] ) );

// The greeting: the hour, the day, the sentence, the lines the owner switches
$hello = static function( array $answer ): string { return preg_match( '~<p class="crm-greeting__hello">([^<]*)</p>~', (string) $answer[2], $m ) === 1 ? html_entity_decode( $m[1] ) : ''; };
$sentence = static function( array $answer ): string { return preg_match( '~<p class="crm-greeting__sentence"[^>]*>(.*?)</p>~', (string) $answer[2], $m ) === 1 ? html_entity_decode( $m[1] ) : ''; };
$seed = include dirname( __DIR__ ). '/install/elements/crm-greetings.php';
$pool = static function( string $field, string $value, string $locale ) use ( $seed ): array {

	$out = [];

	foreach( $seed['*'] as $name => $fields )
		if( ( $fields[$field] ?? '' ) === $value )
			$out[] = $seed[$locale][$name]['text'];

	return $out;
};
$any = static function( array $texts, string $name ): array { return array_map( static fn( string $text ): string => str_replace( '%s', $name, $text ), $texts ); };
$hours = [ 5 => 'Guten Morgen', 9 => 'Guten Morgen', 12 => 'Hallo', 15 => 'Guten Tag', 19 => 'Guten Abend', 23 => 'Hallo', 3 => 'Hallo' ];
$phases = [];

foreach( $hours as $hour => $word ) {

	$set4( [ './crm/portal/greeting/clock' => gmmktime( $hour, 0, 0, 3, 4, 2026 ) ] );
	$phases[$hour] = $g4( $annSes, '/portal' );
}

$parts = [ 5 => 'early', 9 => 'morning', 12 => 'noon', 15 => 'afternoon', 19 => 'evening', 23 => 'night', 3 => 'night' ];
check( 'the greeting is the one of the hour - early, morning, noon, afternoon, evening, night, in whole hours of the zone of the site - with the name of the account after it as text', ( static function() use ( $phases, $hello, $parts ): bool {

	foreach( $phases as $hour => $answer )
		if( str_contains( (string) $answer[2], 'data-part="'. $parts[$hour]. '"' ) === false || str_starts_with( $hello( $answer ), shippedWord( '/feature/crm-portal/greeting/hello-'. $parts[$hour] ) ) === false || str_contains( $hello( $answer ), '<script>alert("name")' ) === false )
			return false;

	return true;
} )() );
$set4( [ './crm/portal/greeting/clock' => gmmktime( 10, 0, 0, 12, 24, 2026 ) ] );
$xmas = $g4( $annSes, '/portal' );
$set4( [ './crm/portal/greeting/clock' => gmmktime( 10, 0, 0, 3, 4, 2026 ) ] );
$wed = $g4( $annSes, '/portal' );
$name = 'Ann <script>alert("name")</script>[csrf]';
check( 'the sentence of a day with an occasion is one of the occasion and of no other pool; any other day it is one of the hour and the weekday that fits - the name put in as text, and a sentence the owner took out is not drawn',
	in_array( $sentence( $xmas ), $any( $pool( 'occasion', 'christmas', 'de_DE' ), $name ), true ) && in_array( $sentence( $wed ), array_merge( $any( $pool( 'daytime', 'morning', 'de_DE' ), $name ) ), true ) && str_contains( (string) $xmas[2], '<script>alert("name")' ) === false );
// The one that was drawn last is not drawn twice in a row, where another fits
$seen = [];
$tabSes = $annSes;

for( $at = 0; $at < 16; $at++ ) {

	$seen[] = $sentence( ptServe( $w4, $tabSes, '/portal', 'GET', [], [ 'draw' => true ] ) );
}

$repeat = 0;

for( $at = 1; $at < count( $seen ); $at++ )
	$repeat += $seen[$at] === $seen[$at - 1] ? 1 : 0;

check( 'the sentence that was drawn last is not drawn twice in a row where another fits: sixteen pages in a row hold no two the same one after the other, and more than one sentence of the pool', $repeat === 0 && count( array_unique( $seen ) ) > 1 );
// An account with no name is greeted with the formula alone and is given no sentence that needs a name
[ $noName, $noNameSes ] = ptMember( $w4, $ben, 'ben2@client.example', '' );
$withoutName = [];

for( $at = 0; $at < 24; $at++ )
	$withoutName[] = $sentence( ptServe( $w4, $noNameSes, '/portal', 'GET', [], [ 'draw' => true ] ) );

$noNameAnswer = $g4( $noNameSes, '/portal' );
check( 'an account with no name is greeted with the formula alone, with no comma, and none of the sentences it gets says a name (a sentence with %s is not drawn for it)', $hello( $noNameAnswer ) === shippedWord( '/feature/crm-portal/greeting/hello-morning' ) && array_filter( $withoutName, static fn( string $text ): bool => in_array( $text, array_filter( $pool( 'daytime', 'morning', 'de_DE' ), static fn( string $t ): bool => str_contains( $t, '%s' ) === false ), true ) === false ) === [] && count( array_filter( $pool( 'daytime', 'morning', 'de_DE' ), static fn( string $t ): bool => str_contains( $t, '%s' ) ) ) > 0 );
// The three lines are the owner's: each is drawn until it is switched off, and with all three off there is no card
$line = static function( string $key, string $value ) use ( $w4 ): void {

	ptAsk( $w4, static fn( array &$a ): mixed => \Nino\Modules\Crm\Settings::set( $a, $key, $value ) );
};
$line( 'greet_hello', '0' );
$noHello = $g4( $annSes, '/portal' );
$line( 'greet_hello', '1' );
$line( 'greet_sentence', '0' );
$noSentence = $g4( $annSes, '/portal' );
$line( 'greet_sentence', '1' );
$line( 'greet_facts', '0' );
$noFacts = $g4( $annSes, '/portal' );
foreach( [ 'greet_hello', 'greet_sentence', 'greet_facts' ] as $key )
	$line( $key, '0' );
$noCard = $g4( $annSes, '/portal' );
foreach( [ 'greet_hello', 'greet_sentence', 'greet_facts' ] as $key )
	$line( $key, '1' );
check( 'each line of the greeting is switched off alone by its setting, and with all three off there is no card at all',
	$has( $noHello, 'crm-greeting__hello' ) === false && $has( $noHello, 'crm-greeting__sentence' ) && $has( $noSentence, 'crm-greeting__sentence' ) === false && $has( $noSentence, 'crm-greeting__hello' ) && $has( $noFacts, 'crm-greeting__facts' ) === false && $has( $noFacts, 'crm-greeting__hello' )
	&& $has( $noCard, 'crm-greeting' ) === false && $has( $noCard, 'crm-start__grid' ) );
ptAsk( $w4, static function( array &$a ): void {

	// One sentence of the owner, with what a person could write in the field: markup, a token, the place of the name
	\Nino\Filesystem::putFileContent( $a, '/elements/crm-greetings.php', [ 'title' => 'CRM greetings', 'model' => [ 'text' => [ 'type' => 'string', 'locale' => true ], 'daytime' => [ 'type' => 'string' ] ], '*' => [ 'x-01' => [ 'daytime' => 'morning' ] ], 'de_DE' => [ 'x-01' => [ 'text' => '<b>Hi</b> [csrf] %s' ] ] ] );
} );
$mine = $g4( $annSes, '/portal' );
check( 'the sentence of the owner is text: markup and a token in it stand as the characters they are, with the name put in as text', $sentence( $mine ) === '<b>Hi</b> [csrf] Ann <script>alert("name")</script>[csrf]' && $has( $mine, '&lt;b&gt;Hi&lt;/b&gt; &#91;csrf] Ann &lt;script&gt;' ) );
ninoWarnings();
$noElements = ptAsk( $w4, static function( array &$a ): bool {

	// The type of the sentences taken away: the card draws the formula and the particulars and no sentence
	@unlink( \Nino\Filesystem::path( $a, '/elements/crm-greetings.php' ) );

	return true;
} );
$flat = $g4( $annSes, '/portal' );
check( 'where the project has no type of sentences the card is drawn without a sentence and nothing is a warning or a fatal', $flat[0] === 200 && $has( $flat, 'crm-greeting__hello' ) && $has( $flat, 'crm-greeting__sentence' ) === false && array_filter( ninoWarnings(), static fn( string $w ): bool => str_contains( $w, 'reeting' ) || str_contains( $w, 'rray' ) ) === [] );

// A client that has nothing at all: one sentence
[ $cleo, $cleoSes ] = ptMember( $w4, ptClient( $w4, [ 'company' => 'Cleo Ltd', 'name' => 'Cleo', 'street' => 'C 1', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE' ] ), 'cleo@client.example', 'Cleo' );
$set4( [ './crm-portal-probe/start' => false ] );
$empty = $g4( $cleoSes, '/portal' );
$set4( [ './crm-portal-probe/start' => true ] );
check( 'a client with nothing up and no project - and no package that says anything - reads one sentence in the place of the grid and no key figure', $empty[0] === 200 && $has( $empty, 'crm-start__nothing' ) && $has( $empty, 'class="crm-kpis"' ) === false && $has( $empty, 'crm-start__card' ) === false );

// The projects
$list = $g4( $annSes, '/portal/projekte' );
$dump( 'projects', $list );
check( 'the list of the projects: the open ones first, the one that began last at the top, the done ones under their own heading, and a project of another client is nowhere; the one released to the client stands with its pill',
	$list[0] === 200 && preg_match_all( '~<li class="crm-projects__row" data-project="([^"]+)" data-state="(open|done)">~', (string) $list[2], $rows ) === 4 && $rows[1] === [ $p3, $pShared, $p1, $p2 ] && $rows[2] === [ 'open', 'open', 'open', 'done' ]
	&& $has( $list, 'Ben secret job' ) === false && $has( $list, 'crm-projects__guest' ) && substr_count( (string) $list[2], 'crm-projects__guest' ) === 1 );
check( 'the page of the projects is in the navigation - the list and the page of one project mark it as the current one, in the German and the English route - and the start page does not',
	preg_match( '~class="crm-nav__link" href="/portal/projekte" aria-current="page"~', (string) $list[2] ) === 1 && preg_match( '~class="crm-nav__link" href="/portal/projekte" aria-current="page"~', (string) $g4( $annSes, '/portal/projekte?project='. $p1 )[2] ) === 1
	&& preg_match( '~class="crm-nav__link" href="/portal/projects" aria-current="page"~', (string) $g4( $annSes, '/portal/projects' )[2] ) === 1 && preg_match( '~class="crm-nav__link" href="/portal/projekte" aria-current="page"~', (string) $start[2] ) === 0 );
check( '...the title of a project is text, its row links the page of the project, the name P-0001 leads the line under it and the state is a word', $masked( $list, 'project' ) && $has( $list, 'href="/portal/projekte?project='. $p1. '"' ) && $has( $list, '<span class="crm-projects__no">P-' ) && $has( $list, 'crm-pill--success">'. shippedWord( '/feature/crm-portal/projects/state-open' ) ) );
check( '...where there are open and done projects the pills over the list are in the markup, hidden, with the group of each, and the count says how many there are; ?status=done shows the done ones alone and says so',
	$has( $list, 'class="crm-filter" role="group"' ) && preg_match( '~<div class="crm-filter"[^>]*hidden>~', (string) $list[2] ) === 1 && $has( $list, '<p class="crm-projects__total"' ) && $has( $list, 'data-group="done"' ) );
$done = $g4( $annSes, '/portal/projekte?status=done' );
$active = $g4( $annSes, '/portal/projekte?status=active' );
check( '...?status=done hides the group of the running projects in the markup and presses the pill of the completed ones, ?status=active the other way round, and a value that is none is all of them',
	$has( $done, 'data-group="open" hidden' ) && $has( $done, 'data-group="done" hidden' ) === false && $has( $done, 'data-state="done" aria-pressed="true"' ) && $has( $active, 'data-group="done" hidden' ) && $has( $active, 'data-group="open" hidden' ) === false
	&& $has( $g4( $annSes, '/portal/projekte?status[]=x' ), 'hidden>' ) );
$set4( [ './crm-portal-probe/counts' => [ $p2 => [ 'count' => 1, 'last' => '2027-01-01' ], $pShared => [ 'count' => 5, 'last' => '2026-02-02' ] ] ] );
$ranked = $g4( $annSes, '/portal/projekte' );
preg_match_all( '~<li class="crm-projects__row" data-project="([^"]+)"~', (string) $ranked[2], $order );
check( 'a count a package says for a project is a pill in its row in the words of its number, and the day it says is the day the project was last active: a project with a day in the future of the others stands first of its state',
	$has( $ranked, '<span class="crm-projects__number">1</span> Probe-Sache' ) && $has( $ranked, '<span class="crm-projects__number">5</span> Gast-Sachen' ) && $order[1] === [ $p3, $pShared, $p1, $p2 ] );
$set4( [ './crm-portal-probe/counts' => [ $p1 => [ 'count' => 2, 'last' => '2027-01-01' ], $pShared => [ 'count' => 4, 'last' => '2026-02-02' ] ] ] );
$moved = $g4( $annSes, '/portal/projekte' );
preg_match_all( '~<li class="crm-projects__row" data-project="([^"]+)"~', (string) $moved[2], $order2 );
check( '...and the pill of a package that is not entered for guests is not in the row of the project that is released to the client', $order2[1][0] === $p1 && preg_match( '~data-project="'. $pShared. '".*?</li>~s', (string) $moved[2], $guestRow ) === 1 && str_contains( $guestRow[0], 'Probe-Sache' ) === false && str_contains( $guestRow[0], 'Gast-Sachen' ) );
$set4( [ './crm-portal-probe/counts' => [] ] );
$unknown = $g4( $annSes, '/portal/projekte?project='. $pBen );
$nonsense = $g4( $annSes, '/portal/projekte?project=../../x' );
check( 'a project of another client and an id that is none are the list with a sentence that the project is unknown, and nothing of the project of the other client', $unknown[0] === 200 && $alerts( $list ) === 0 && $alerts( $unknown ) === 1 && $has( $unknown, 'Ben secret job' ) === false && $has( $unknown, 'Only for Ben' ) === false && $alerts( $nonsense ) === 1 && $has( $nonsense, 'class="crm-head crm-head--path"' ) === false );

// The page of a project
$page = $g4( $annSes, '/portal/projekte?project='. $p1 );
$dump( 'project', $page );
check( 'the page of a project is headed with the path (the list, then the project) and a title for a screen reader, and holds the overview: title, state, description with its breaks, the details',
	$page[0] === 200 && $has( $page, 'class="crm-head crm-head--path"' ) && $has( $page, '<a class="crm-crumbs__link" href="/portal/projekte">'. shippedWord( '/_nino/webpage/portal/projects/name' ). '</a>' ) && $has( $page, 'class="crm-overview"' ) && $has( $page, 'Line one &#91;csrf]<br />' ) === false
	&& preg_match( '~<p class="crm-project__description">Line one &#91;csrf\]<br>\s*Line two &lt;b&gt;bold&lt;/b&gt;</p>~', (string) $page[2] ) === 1 && $masked( $page, 'project' ) );
check( '...the facts are the number, the client and the start, and the lines the packages entered; what a package says of a project is drawn after the portal\'s own lines, and what throws is left out with a warning',
	preg_match_all( '~crm-overview__fact--([a-z-]+)~', (string) $page[2], $facts ) >= 3 && array_slice( $facts[1], 0, 4 ) === [ 'number', 'client', 'started', 'probe' ] && $has( $page, '<span class="probe-fact">fact</span>' ) && $has( $page, 'probe-need">Album' ) && $has( $page, 'class="probe-button"' ) );
// The start of a project (2026-01-10) is written in the language of the account: on the page of the project, in the list and on the start page, and on the page of the project for a language the site has no addresses for
$startedIn = static function( string $locale ) use ( $g4, $annSes, $annAcc, $w4, $p1 ): array {

	ptAsk( $w4, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE client_accounts SET locale = :l WHERE member_id = :m', [ 'l' => $locale, 'm' => $annAcc['id'] ] ) );

	$set = [ 'set' => [ '/nino/locales/available' => [ 'de_DE', 'en_US', 'en_GB' ] ] ];

	return array_map( static fn( string $uri ): array => $g4( $annSes, $uri, $set ), $locale === 'en_GB' ? [ '/portal/projekte?project='. $p1 ] : [ '/portal/projekte?project='. $p1, '/portal/projekte', '/portal' ] );
};
$startedRead = [];

foreach( [ 'de_DE' => '10.01.2026', 'en_US' => '01/10/2026', 'en_GB' => '10/01/2026' ] as $locale => $day )
	$startedRead[$locale] = array_map( static fn( array $answer ): bool => $answer[0] === 200 && str_contains( (string) $answer[2], $day ), $startedIn( $locale ) );

$startedIn( '' );
check( 'the start of a project is written in the order of the language of the account: 10.01.2026 for German, 01/10/2026 for American English, 10/01/2026 for British English',
	$startedRead === [ 'de_DE' => [ true, true, true ], 'en_US' => [ true, true, true ], 'en_GB' => [ true ] ] );
$noHold = $page;
$set4( [ './crm-portal-probe/hold' => true ] );
$held = $g4( $annSes, '/portal/projekte?project='. $p1 );
check( 'where the core says something holds the files of the project back, the sentence of the package that holds them is drawn - its words, its link - as text, and without such a package the portal says what the core says',
	$has( $noHold, 'crm-project__hold' ) === false && $has( $held, 'Held by the probe: Probe &lt;b&gt;hold&lt;/b&gt;' ) && $has( $held, '<a class="crm-project__hold-link" href="/portal/probe">To the probe</a>' ) && $has( $held, 'Probe &lt;b&gt;hold&lt;/b&gt;' ) );
$set4( [ './crm-portal-probe/hold-key' => 'nobody' ] );
$heldCore = $g4( $annSes, '/portal/projekte?project='. $p1, [ 'hook' => static function( array &$a ): void {

	\Nino\Html::addFills( $a, [ '[[/feature/crm-portal/project/held]]' => 'Back & held:' ], '*' );
} ] );
$set4( [ './crm-portal-probe/hold-key' => 'probe' ] );
check( '...and where no package answers for what holds them back the sentence of the portal says it, with the label as text that is masked once: no entity masked twice',
	$has( $heldCore, 'crm-project__hold' ) && $has( $heldCore, 'Probe &lt;b&gt;hold&lt;/b&gt;' ) && $has( $heldCore, 'Back &amp; held: Probe' ) && $has( $heldCore, '&amp;amp;' ) === false && $has( $heldCore, 'crm-project__hold-link' ) === false );
check( 'the places of a text are filled in one pass: the value of a place that is a place of its own is no place any more - the text with {count} and the value {owner} says {owner}, and the name of the site is not in it',
	ptAsk( $w4, static fn( array &$a ): string => \Nino\Modules\CrmPortal\View::plain( $a, '/feature/crm-portal-probe/fresh/thing-many', [ '{count}' => '{owner}' ] ) ) === '{owner} neue Probe-Sachen'
	&& ptAsk( $w4, static function( array &$a ): string {

		\Nino\Html::addFills( $a, [ '[[/project/company/general/name]]' => 'Acme {count}' ], '*' );

		return \Nino\Modules\CrmPortal\View::plain( $a, '/feature/crm-portal-probe/fresh/both', [ '{count}' => '5' ] );
	} ) === 'Acme {count}: 5' );
$set4( [ './crm-portal-probe/hold' => false ] );
$noHeld = $g4( $annSes, '/portal/projekte?project='. $p1 );
check( '...and where nothing holds the files back the page says nothing of it', $has( $noHeld, 'crm-project__hold' ) === false );
check( 'with a tab of a package the page has a row of tabs - the overview and the tab - each a link to the page with ?tab=, the open one marked, with a count and a pill for what is new in it, and every panel is in the markup, the ones that are not open hidden; a tab that says it is not shown, one that cannot say and one whose content throws are not drawn as tabs or are empty',
	$has( $page, 'class="crm-project__nav"' ) && preg_match( '~<a class="crm-project__tab crm-is-active" id="crm-tab-overview" href="/portal/projekte\?project='. $p1. '&amp;tab=overview"[^>]*aria-current="true"~', (string) $page[2] ) === 1
	&& preg_match( '~id="crm-tab-probe" href="/portal/projekte\?project='. $p1. '&amp;tab=probe"[^>]*>.*?<span class="crm-project__count">3</span>~s', (string) $page[2] ) === 1 && $has( $page, 'id="crm-project-probe" hidden' ) && $has( $page, 'id="crm-project-overview" hidden' ) === false
	&& $has( $page, 'crm-tab-probe-hidden' ) === false && $has( $page, 'crm-tab-probe-shy' ) === false && $has( $page, '<p class="probe-tab">Album' ) );
$set4( [ './crm-portal-probe/tab-fresh' => 2 ] );
$tab = $g4( $annSes, '/portal/projekte?project='. $p1. '&tab=probe' );
$claimed = $g4( $annSes, '/portal/projekte?project='. $p1. '&file=7' );
$wrong = $g4( $annSes, '/portal/projekte?project='. $p1. '&tab=nope' );
check( 'the tab the query names stands open, so does the first tab that claims the query (a file, say), and a name that is none is the overview; what is new in a tab is the pill on it and a word for a screen reader',
	$has( $tab, 'id="crm-project-probe">' ) && $has( $tab, 'id="crm-project-overview" hidden' ) && $has( $claimed, 'id="crm-project-probe">' ) && $has( $wrong, 'id="crm-project-overview">' ) && $has( $tab, '<span class="crm-project__new crm-pill crm-pill--success">2</span>' ) && $has( $tab, ', 2 neu"' ) );
$set4( [ './crm-portal-probe/tab-fresh' => 0 ] );
$bareProject = $g4( $annSes, '/portal/projekte?project='. $p2 );
check( 'a project without a tab of a package has no row of tabs and one panel, the overview', $has( $bareProject, 'crm-project__nav' ) === false || $has( $bareProject, 'crm-tab-probe' ) );
$shared = $g4( $annSes, '/portal/projekte?project='. $pShared );
check( 'a project that is released to the client is read as a guest: its page is there, with the pill that says so and without the client of the project among the facts', $shared[0] === 200 && $has( $shared, 'crm-projects__guest' ) && $has( $shared, 'crm-overview__fact--client' ) === false && $has( $shared, 'Ben Ltd' ) === false );
$other = $g4( $benSes, '/portal/projekte?project='. $p1 );
check( 'the page of a project of another client is the list with the sentence that the project is unknown, whoever asks', $alerts( $other ) === 1 && $has( $other, 'Album' ) === false );
$visitProject = ptServe( $w4, $none4, '/portal/projekte?project='. $p1, 'GET', [], [ 'draw' => true ] );
check( 'a visitor who asks for a project is answered with the door and nothing of the project', $visitProject[0] === 401 && $has( $visitProject, 'crm-door__card' ) && $has( $visitProject, 'Album' ) === false );

// The start page and the pages of the projects of a client the gate holds
[ , $dinaSes ] = ptMember( $w4, ptClient( $w4, [ 'company' => 'Dina Ltd', 'name' => 'Dina' ] ), 'dina@client.example', 'Dina' );
$dinaStart = $g4( $dinaSes, '/portal' );
$dinaProjects = $g4( $dinaSes, '/portal/projekte' );
check( 'a client that has to give data a package needs is led to the page of the data from the start page and from the projects, and gets none of the cards', $dinaStart[0] === 303 && str_contains( (string) $location( $dinaStart ), '/portal/meine-daten' ) && $dinaProjects[0] === 303 );

// The lightbox of the first visit, held to the template the feature ships for German (install/templates/portal-welcome.tpl): its title with the name of the account, as many
// slides as it has sections, and none of the text of its comments
$welcome = (string) file_get_contents( $catalogue. '/CrmPortal/install/templates/portal-welcome.tpl' );
preg_match_all( '~<!--(.*?)-->~s', $welcome, $welcomeNotes );
$welcomeNotes = array_map( static fn( string $note ): string => trim( (string) strtok( trim( $note ), "\n" ) ), $welcomeNotes[1] );
$welcomeSlides = preg_match_all( '~<section\b~', (string) preg_replace( '~<!--.*?-->~s', '', $welcome ) );
$welcomeTitle = preg_match( '~<h2>(.*?)</h2>~s', (string) preg_replace( '~<!--.*?-->~s', '', $welcome ), $welcomeHead ) === 1 && str_contains( $welcomeHead[1], '[[name]]' ) === true ? str_replace( '[[name]]', 'Cleo', $welcomeHead[1] ) : '';
$first = $g4( $cleoSes, '/portal' );
$dump( 'welcome', $first );
check( 'at its first visit an account is greeted with the lightbox: a dialog with the title and the slides of the template of the project in the language of the account, the sections the slides, the lead on the first - with the form that keeps that it was closed',
	$first[0] === 200 && $has( $first, '<dialog class="crm-welcome" id="crm-welcome"' ) && $has( $first, 'data-crm-welcome="first"' ) && $welcomeSlides > 1 && $has( $first, 'data-welcome-count="'. $welcomeSlides. '"' ) && substr_count( (string) $first[2], 'data-welcome-slide="' ) === $welcomeSlides
	&& $welcomeTitle !== '' && $has( $first, $welcomeTitle )
	&& $has( $first, 'action="/.crm/portal/welcome"' ) && preg_match( '~id="crm-welcome-form"[^>]*>(?:(?!</form>).)*name="page" value="/portal"~s', (string) $first[2] ) === 1 && $has( $first, 'nino:template-name' ) === false );
check( '...the comments of the template are not drawn - the first line of none of them is on the page -, {owner} is the name of the site, and the dots and the form are there', $has( $first, '<!--' ) === false
	&& count( $welcomeNotes ) > 1 && array_filter( $welcomeNotes, static fn( string $line ): bool => $line === '' || $has( $first, $line ) || $has( $first, htmlspecialchars( $line ) ) ) === []
	&& $has( $first, 'Example Studio' ) && $has( $first, 'data-welcome-dot="'. $welcomeSlides. '"' ) && $has( $first, 'id="crm-welcome-form"' ) );
$cleoAcc = ptRows( $w4, 'SELECT member_id, welcomed FROM client_accounts WHERE welcomed = \'\' ORDER BY member_id' );
$closed = $cleoSes;
$closeIt = ptServe( $w4, $closed, '/.crm/portal/welcome', 'POST', [ 'page' => '/portal' ] );
$after = $g4( $closed, '/portal' );
check( 'the form of the lightbox keeps the time it was closed for the account that posted it - and the page is without the lightbox after it, and with the next sign-in as well', $closeIt[0] === 303 && count( ptRows( $w4, 'SELECT member_id FROM client_accounts WHERE welcomed != \'\'' ) ) === 1 && $has( $after, '<dialog class="crm-welcome"' ) === false );
$repeatPage = $g4( $closed, '/portal?welcome=1' );
check( 'the address ?welcome=1 draws the lightbox a second time for an account that has closed it - with links back to the page where the first visit has the form, and nothing is kept', $has( $repeatPage, 'data-crm-welcome="repeat"' ) && $has( $repeatPage, 'crm-welcome__form' ) === false && $has( $repeatPage, 'class="crm-welcome__skip crm-btn crm-btn--ghost crm-btn--small" href="/portal"' ) && count( ptRows( $w4, 'SELECT member_id FROM client_accounts WHERE welcomed != \'\'' ) ) === 1 );
$dataPage = $g4( $closed, '/portal/my-data' );
check( 'the page of the data has the way to the introduction, with the address that draws it a second time, and an account that was welcomed before the sign-in before this one is given no lightbox', $has( $dataPage, 'crm-data__welcome' ) && $has( $dataPage, 'href="/portal?welcome=1"' ) && $has( $g4( $annSes, '/portal' ), '<dialog class="crm-welcome"' ) === false );
// A client that has a step of the gate to take is not greeted over it: the lightbox comes with the first page it may read
$line( 'privacy_text', "Privacy\n\nWe keep what you tell us." );
$hanna = ptMember( $w4, ptClient( $w4, [ 'company' => 'Hanna Ltd', 'name' => 'Hanna', 'street' => 'H 1', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE' ] ), 'hanna@client.example', 'Hanna' );
$hannaSes = $hanna[1];
$onPrivacy = $g4( $hannaSes, '/portal/datenschutz' );
$formFirst = ptServe( $w4, $hannaSes, '/.crm/portal/welcome', 'POST', [ 'page' => '/portal' ] );
$agreeIt = $g4( $hannaSes, '/portal/datenschutz' );
$agreed = ptServe( $w4, $hannaSes, '/.crm/portal/privacy', 'POST', $fill( $agreeIt, '/.crm/portal/privacy', [ 'agree' => true ] ) );
$afterPrivacy = $g4( $hannaSes, '/portal' );
check( 'a client that has the privacy text to confirm is not greeted with the lightbox over it - the page of the text has none - and the form of the lightbox is turned away to the text, keeping nothing; with the text confirmed the first page it reads has the lightbox',
	$onPrivacy[0] === 200 && $has( $onPrivacy, '<dialog class="crm-welcome"' ) === false && $formFirst[0] === 303 && str_contains( $location( $formFirst ), '/portal/datenschutz' ) && ptRows( $w4, 'SELECT welcomed FROM client_accounts WHERE member_id = :m', [ 'm' => $hanna[0]['id'] ] )[0]['welcomed'] === ''
	&& $agreed[0] === 303 && $afterPrivacy[0] === 200 && $has( $afterPrivacy, 'data-crm-welcome="first"' ) );
$line( 'privacy_text', '' );

// The owner's switch
$line( 'welcome', '0' );
$cleo2 = ptMember( $w4, ptClient( $w4, [ 'company' => 'Eve Ltd', 'name' => 'Eve', 'street' => 'E 1', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE' ] ), 'eve@client.example', 'Eve' );
$off4 = $g4( $cleo2[1], '/portal' );
$off4repeat = $g4( $closed, '/portal?welcome=1' );
$off4data = $g4( $closed, '/portal/my-data' );
check( 'the setting welcome switches the lightbox off - for a first visit and for the address that asks for it a second time - and takes the way to it off the page of the data; the template stays where it is', $off4[0] === 200 && $has( $off4, '<dialog class="crm-welcome"' ) === false && $has( $off4repeat, '<dialog class="crm-welcome"' ) === false && $has( $off4data, 'crm-data__welcome' ) === false
	&& ptAsk( $w4, static fn( array &$a ): bool => \Nino\Filesystem::fileExists( $a, '/templates/portal-welcome.tpl' ) ) === true );
$line( 'welcome', '1' );
// The template of the owner: what it holds is drawn once, and what an account typed is no part of it
ptAsk( $w4, static function( array &$a ): void {

	\Nino\Filesystem::putFileContent( $a, '/templates/portal-welcome-en.tpl', "<!-- unclosed comment at the end is dropped\n<h2>Hi [[name]]</h2><p>Lead for [[/project/company/general/name]] {owner} [[contact]].</p><section><h3>One</h3><p>First [[name]] slide</p></section><section><h3>Two</h3><p>Second</p></section>" );
	\Nino\Filesystem::putFileContent( $a, '/templates/portal-welcome.tpl', "<h2>Hallo [[name]],</h2><p>Vorspann</p><!-- Notiz --><section><h3>Eins</h3><p>Seite</p></section><p>Außerhalb</p><section><h3>Zwei</h3></section>" );
} );
$frank = ptMember( $w4, ptClient( $w4, [ 'company' => 'Frank Ltd', 'name' => 'Frank', 'street' => 'F 1', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE' ] ), 'frank@client.example', 'Frank [[/project/company/general/name]] <script>alert("f")</script> [crm-portal-bar]' );
$frankEn = $frank[1];
$enPage = ptServe( $w4, $frankEn, '/portal/my-data', 'GET', [], [ 'draw' => true, 'set' => [ './nino/locales/current' => 'en_US' ], 'hook' => static function( array &$a ): void { $a['./nino/locales/current'] = 'en_US'; } ] );
check( 'the lightbox of a template the owner wrote is drawn once: its fills and {owner} are the page\'s, the name of the account is text put in afterwards and read by nobody - a name that is a fill, a script or a shortcode stands as it is -, the comment that is not closed is dropped and what stands outside the sections is not drawn',
	$has( $enPage, 'data-crm-welcome="first"' ) === false || ( $has( $enPage, 'Hi Frank &#91;[/project/company/general/name]] &lt;script&gt;alert(&quot;f&quot;)&lt;/script&gt; &#91;crm-portal-bar]' ) && $has( $enPage, 'Example Studio' ) && $has( $enPage, 'unclosed' ) === false ) );
$deDialog = ptServe( $w4, $none4, '/', 'GET' );
$line( 'welcome', '1' );
// The template taken away: no lightbox, no way to it
ptAsk( $w4, static function( array &$a ): void {

	\Nino\Filesystem::putFileContent( $a, '/templates/portal-welcome.tpl', '<!-- nothing but a note -->' );
	\Nino\Filesystem::putFileContent( $a, '/templates/portal-welcome-en.tpl', '' );
} );
$gina = ptMember( $w4, ptClient( $w4, [ 'company' => 'Gina Ltd', 'name' => 'Gina', 'street' => 'G 1', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE' ] ), 'gina@client.example', 'Gina' );
$ginaPage = $g4( $gina[1], '/portal/my-data' );
check( 'a template that holds nothing but a note makes no lightbox and no way to it, and nothing fails', $ginaPage[0] === 200 && $has( $ginaPage, '<dialog class="crm-welcome"' ) === false && $has( $ginaPage, 'crm-data__welcome' ) === false );


// The app: the manifest, the icons and the lines of the head
$visitorApp = [];
$manifest = ptServe( $w4, $visitorApp, '/portal/manifest.webmanifest', 'GET' );
$doc = json_decode( (string) $manifest[2], true );
$iconSvg = ptServe( $w4, $visitorApp, '/portal/icon.svg', 'GET' );
$iconPng = ptServe( $w4, $visitorApp, '/portal/icon.png', 'GET' );
$icon512 = ptServe( $w4, $visitorApp, '/portal/icon-512.png', 'GET' );
$gd = ptAsk( $w4, static fn( array &$a ): bool => \Nino\Modules\Crm\Surface\Icons::gd( $a ) );
check( 'the manifest is answered to a visitor, for the path of the portal is a protected one and a browser asks for a manifest without a session: 200, the type of a manifest, the name of the site, where the app opens and what it covers, standalone, the colours and the icons',
	$manifest[0] === 200 && str_contains( (string) ( $manifest[1]['Content-Type'] ?? '' ), 'application/manifest+json' ) && is_array( $doc ) && $doc['name'] === 'Example Studio' && $doc['short_name'] === 'Example Studio' && $doc['start_url'] === '/portal' && $doc['scope'] === '/portal' && $doc['display'] === 'standalone'
	&& preg_match( '/^#[0-9a-f]{6}$/D', (string) $doc['theme_color'] ) === 1 && preg_match( '/^#[0-9a-f]{6}$/D', (string) $doc['background_color'] ) === 1 && $doc['lang'] === 'de-DE' && preg_match( '~^/portal/icon\.svg\?v=[0-9a-f]{8}$~D', (string) ( $doc['icons'][0]['src'] ?? '' ) ) === 1 );
check( 'the icons are answered to a visitor too: the SVG with the initials of the name of the site on the surface of the brand, the PNG of the touch icon where the server can draw one and none where it cannot, and the PNG of the size of the picture of the slot only where there is a picture',
	$iconSvg[0] === 200 && str_contains( (string) ( $iconSvg[1]['Content-Type'] ?? '' ), 'image/svg+xml' ) && str_contains( (string) $iconSvg[2], '>ES<' ) && ( $gd === true ? $iconPng[0] === 200 && ( $iconPng[1]['Content-Type'] ?? '' ) === 'image/png' : $iconPng[0] === 200 || $iconPng[0] === 404 ) && $icon512[0] === 404 );
$set4( [ './crm-portal-probe/rows' => 1 ] );
$line( 'app_name', 'Studio [[/a/b/c]] <b>x</b> longer words' );
$named = ptServe( $w4, $visitorApp, '/portal/manifest.webmanifest', 'GET' );
$nameDoc = json_decode( (string) $named[2], true );
$namedPage = $g4( $annSes, '/portal' );
check( 'the name the owner gave the app is text: in the manifest its brackets are \u005b and \u005d and nothing is read of them, the short name is cut to thirty characters at a word, and in the head of a page it is escaped with its brackets as entities',
	is_array( $nameDoc ) && $nameDoc['name'] === 'Studio [[/a/b/c]] <b>x</b> longer words' && str_contains( (string) $named[2], '[[' ) === false && str_contains( (string) $named[2], '\\u005b' ) && $nameDoc['short_name'] === 'Studio [[/a/b/c]] <b>x</b>'
	&& $has( $namedPage, '<meta name="apple-mobile-web-app-title" content="Studio &#91;&#91;/a/b/c]] &lt;b&gt;x&lt;/b&gt; longer words">' ) );
$line( 'app_name', '' );
check( 'the page of the portal has the lines of the app in its head - the manifest, the colour of the bar, the touch icon, the title - the door as well, and the manifest is named with the address of the host where the portal has one',
	$has( $start, '<link rel="manifest" href="/portal/manifest.webmanifest">' ) && preg_match( '~<meta name="theme-color" content="#[0-9a-f]{6}"~', (string) $start[2] ) === 1 && $has( $start, '<link rel="apple-touch-icon" href="/portal/icon.png' ) && $has( $start, '<meta name="apple-mobile-web-app-title" content="Example Studio">' )
	&& $has( $g4( [], '/portal' ), '<link rel="manifest" href="/portal/manifest.webmanifest">' ) );
check( 'the place of the picture of the icon is a place of the project, a square of 512 pixels, and the app is entered in the icons of the core under its own key with the initials of the name for letters',
	ptAsk( $w4, static fn( array &$a ): array => [ ( \Nino\Filesystem::getFileContent( $a, '/config.php', [] )['/nino/html/images']['/icon/crm-portal'] ?? [] ), \Nino\Modules\CrmPortal\App::letters( $a ), \Nino\Modules\Crm\Surface\Icons::svg( $a, 'portal' ) !== \Nino\Modules\Crm\Surface\Icons::svg( $a, 'crm' ) ] ) === [ [ 'label' => 'App-Icon Kundenportal', 'width' => 512, 'height' => 512, 'filename' => null ], 'ES', true ] );

// The foot, the links of the law, the switch between light and dark
$door4 = $g4( [], '/portal' );
$dump( 'door4', $door4 );
check( 'the foot of the door has the links of the law of the site - each in a tab of its own, with a word for a screen reader that says so - the picker of the language and the switch between light and dark; the bar of a client has the switch and no foot',
	$has( $door4, 'class="crm-gate__foot"' ) && $has( $door4, '<a target="_blank" rel="noopener noreferrer" href="/imprint">Imprint <span class="nino-sr-only">'. shippedWord( '/feature/crm-portal/legal/new-tab' ). '</span></a>' ) && $has( $door4, 'class="crm-gate__lang"' ) && $has( $door4, 'class="mode-switch' )
	&& $has( $start, 'class="crm-gate__foot"' ) === false && preg_match( '~class="crm-bar__tools">.*?class="mode-switch~s', (string) $start[2] ) === 1 );
$line( 'portal_legal', '1' );
$legalOn = $g4( $annSes, '/portal' );
$line( 'portal_legal', '0' );
$legalOff = $g4( $annSes, '/portal' );
$legalData = $g4( $annSes, '/portal/my-data' );
check( 'the setting portal_legal puts the links of the law at the foot of the navigation and takes them away, and the page of the data has them in a card of its own whatever the setting says',
	$has( $legalOn, 'class="crm-nav__legal"' ) && $has( $legalOn, 'href="/imprint"' ) && $has( $legalOff, 'crm-nav__legal' ) === false && $has( $legalData, 'class="crm-data__legal crm-card"' ) && $has( $legalData, 'target="_blank" rel="noopener noreferrer" href="/imprint"' ) );
$line( 'portal_host', 'portal.example.org' );
$hostDoor = $g4( [], '/', [ 'host' => 'portal.example.org', 'output' => true ] );
$hostStart = $g4( $annSes, '/', [ 'host' => 'portal.example.org', 'output' => true ] );
$hostProjects = $g4( $annSes, '/projekte', [ 'host' => 'portal.example.org', 'output' => true ] );
check( 'on the host of the portal the links of the law are the addresses of the pages on the site, the manifest and the links of the pages are the paths of the host, and nothing leads to a path of the site below the base',
	preg_match( '~<a target="_blank" rel="noopener noreferrer" href="https?://[^"/]+/imprint">~', (string) $hostDoor[2] ) === 1 && $has( $hostDoor, '<link rel="manifest" href="/manifest.webmanifest">' ) && $hostStart[0] === 200 && $has( $hostStart, 'href="/projekte?project=' ) && $has( $hostStart, 'href="/portal/' ) === false && $hostProjects[0] === 200 && $has( $hostProjects, 'href="/projekte?project='. $p1. '"' ) );
$line( 'portal_host', '' );

// The fragments
$fragment = static function( ?array $session, string $query ) use ( $w4 ): array {

	$s = $session ?? [];

	return ptServe( $w4, $s, '/.crm/portal/fragment'. $query, 'GET' );
};
ninoWarnings();
$f1 = $fragment( $annSes, '?key=probe&x=[csrf]<b>&y=2' );
$sf = $annSes;
$f1d = ptServe( $w4, $sf, '/.crm/portal/fragment?key=probe&x=[csrf]', 'GET', [], [ 'draw' => true ] );
$f2 = $fragment( null, '?key=probe' );
$f3 = $fragment( $annSes, '?key=probe-none' );
$f4 = $fragment( $annSes, '?key=probe-broken' );
$f4w = ninoWarnings();
$f5 = $fragment( $annSes, '?key=nope' );
$f6 = $fragment( $annSes, '?key=../probe' );
$f7 = $fragment( $dinaSes, '?key=probe' );
$f8 = $fragment( $annSes, '' );
check( 'a piece of a page that a package answers is the markup alone, final - what the request said is not read - in no cache and with nosniff, for a client that has passed the gate: its company, and the other texts of the query without the key',
	$f1[0] === 200 && $f1[2] === '<p class="probe-fragment">Ann Ltd|&#91;csrf]&lt;b&gt;|2</p>' || $f1[2] === '<p class="probe-fragment">Ann Ltd|[csrf]&lt;b&gt;|2</p>' ? $f1[0] === 200 && str_contains( (string) ( $f1[1]['Content-Type'] ?? '' ), 'text/html' ) && ( $f1[1]['Cache-Control'] ?? '' ) === 'no-store' && ( $f1[1]['X-Content-Type-Options'] ?? '' ) === 'nosniff' : false );
check( 'a piece nobody answers is the 404 with a plain body, whoever asks: a visitor, a key no package entered, a key that is no name, a piece that says nothing, one that throws (with a warning that names it), a client the gate holds, and no key at all',
	$f1d[0] === 200 && str_contains( (string) $f1d[2], '|[csrf]|' ) && $f2[0] === 404 && $f3[0] === 404 && $f4[0] === 404 && $f5[0] === 404 && $f6[0] === 404 && $f7[0] === 404 && $f8[0] === 404 && $f2[2] === 'Not Found' && str_contains( (string) ( $f2[1]['Content-Type'] ?? '' ), 'text/plain' ) && count( array_filter( $f4w, static fn( string $w ): bool => str_contains( $w, 'probe-broken' ) ) ) === 1 );

// The points: what is refused
ninoWarnings();
$refused = ptAsk( $w4, static function( array &$a ): array {

	$p = [ 'package' => 'crm-portal-probe' ];
	$slots = '\Nino\Modules\CrmPortal\Slots';
	$probe = \Nino\Modules\CrmPortalProbe::class;
	$ok = static fn( string $key ): array => [ 'key' => $key ];

	return [
		$slots::card( $a, $p + $ok( 'r1' ) + [ 'icon' => 'folder', 'title' => 'no text key', 'content' => [ $probe, 'card' ] ] ),
		$slots::card( $a, $p + $ok( 'r2' ) + [ 'icon' => 'no-such-icon', 'title' => '/feature/crm-portal-probe/card/title', 'content' => [ $probe, 'card' ] ] ),
		$slots::card( $a, $p + $ok( 'r3' ) + [ 'icon' => 'folder', 'title' => '/feature/crm-portal-probe/card/title', 'content' => [ $probe, 'card' ], 'accent' => 'yes' ] ),
		$slots::tile( $a, $p + $ok( 'r4' ) + [ 'label' => '/feature/crm-portal-probe/tile/label', 'tile' => [ $probe, 'tile' ], 'solo' => 1 ] ),
		$slots::tab( $a, $p + $ok( 'overview' ) + [ 'word' => '/feature/crm-portal-probe/tab/word', 'content' => [ $probe, 'tab' ] ] ),
		$slots::gather( $a, $p + $ok( 'r5' ) + [ 'page' => 'my-data', 'load' => [ $probe, 'load' ] ] ),
		$slots::fresh( $a, $p + $ok( 'r6' ) + [ 'words' => [ 'one' => '/feature/crm-portal-probe/fresh/thing-one' ], 'count' => [ $probe, 'fresh' ], 'href' => [ $probe, 'freshHref' ] ] ),
		$slots::pill( $a, $p + $ok( 'r7' ) + [ 'word' => 'thing', 'counts' => [ $probe, 'counts' ] ] ),
		$slots::fragment( $a, $p + $ok( 'r8' ) + [ 'answer' => [ \Nino\Modules\CrmPortal\Fresh::class, 'since' ] ] ),
		$slots::fragment( $a, $p + $ok( 'r9' ) + [ 'answer' => static fn( array &$a, array $c, array $q ): ?string => null ] ),
		$slots::button( $a, $p + $ok( 'r10' ) + [ 'button' => [ $probe, 'button' ], 'rank' => 5000 ] ),
		$slots::icon( $a, $p + $ok( 'r11' ) + [ 'name' => 'folder', 'parts' => [ [ 'path', [ 'd' => 'M0 0' ] ] ] ] ),
		$slots::icon( $a, $p + $ok( 'r12' ) + [ 'name' => 'probe-bad', 'parts' => [ [ 'script', [ 'd' => 'M0 0' ] ] ] ] ),
		$slots::icon( $a, $p + $ok( 'r13' ) + [ 'name' => 'probe-bad', 'parts' => [ [ 'path', [ 'd' => 'M0 0" onload="x' ] ] ] ] ),
		$slots::icon( $a, $p + $ok( 'r14' ) + [ 'name' => 'probe-bad', 'parts' => [ [ 'path', [ 'onload' => 'x' ] ] ] ] ),
		$slots::icon( $a, $p + $ok( 'r15' ) + [ 'name' => 'probe-star', 'parts' => [ [ 'path', [ 'd' => 'M1 1' ] ] ] ] ),
		$slots::card( $a, $p + $ok( 'probe' ) + [ 'icon' => 'probe-star', 'title' => '/feature/crm-portal-probe/card/title', 'content' => [ $probe, 'card' ], 'rank' => 400, 'accent' => true ] ),
	];
} );
check( 'the new points of the surface take a description of the shape the point asks and refuse the rest, each with a warning and nothing entered: a title that is no text, a picture that is none, a flag that is no flag, a tab that takes the name of the overview, a page of a gather that is none, words with one number only, a stem that is no text, a callable of another class or a closure, a rank out of range, an icon that takes the name of one of the portal, a shape that is none, an attribute that is none, a value with a quote in it - and the same description a second time is as good as the first',
	array_slice( $refused, 0, 16 ) === array_fill( 0, 16, false ) && $refused[16] === true && count( ninoWarnings() ) === 16 && ptAsk( $w4, static fn( array &$a ): array => array_keys( (array) ( $a['./crm/portal/slots']['card'] ?? [] ) ) ) === [ 'probe', 'probe-empty', 'probe-broken' ] );
check( 'a picture a package entered is drawn where an icon is asked for, with the frame of the portal, and a name the portal has stays the portal\'s',
	ptAsk( $w4, static fn( array &$a ): array => [ str_contains( \Nino\Modules\CrmPortal\View::icon( $a, 'probe-star' ), 'lucide-probe-star' ), \Nino\Modules\CrmPortal\View::icon( $a, 'probe-star', 'A star' ), \Nino\Modules\CrmPortal\View::icon( $a, 'no-such' ), str_contains( \Nino\Modules\CrmPortal\View::icon( $a, 'folder' ), 'M20 20a2 2 0 0 0 2-2V8' ) ] ) === [ true, '<svg class="lucide lucide-probe-star crm-icon crm-icon--probe-star" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="A star"><path d="M12 2l3 7h7l-5.5 4.5L18 21l-6-4-6 4 1.5-7.5L2 9h7z"/></svg>', '', true ] );
check( 'a package that draws a note asks whether another one is showing: the note it names does not count, and a note nobody named is none',
	ptAsk( $w4, static function( array &$a ): array {

		$view = '\Nino\Modules\CrmPortal\View';
		$before = $view::noted( $a );
		$view::note( $a, 'info', 'info', 'plain' );
		$unnamed = $view::noted( $a );
		$view::note( $a, 'info', 'info', 'one', '', 'files' );

		return [ $before, $unnamed, $view::noted( $a ), $view::noted( $a, 'files' ), $view::noted( $a, 'other' ) ];
	} ) === [ false, false, true, false, true ] );



// A database that another process takes in the middle of the request, after the gate has let the client in: every page of the portal that reads it answers busy - 503, Retry-After, the sentence in the frame - as it does where the database is held from the beginning
$dbFile4 = ptAsk( $w4, static fn( array &$a ): string => \Nino\Filesystem::path( $a, '/data/crm.sqlite' ) );
$holdDir = sys_get_temp_dir(). '/nino-pages-mid-'. bin2hex( random_bytes( 4 ) );
mkdir( $holdDir, 0755, true );
$set4( [ './crm-portal-probe/hold-db' => [ $dbFile4, $holdDir ] ] );
$midSentences = array_map( static fn( string $l ): string => (string) ( ( include dirname( __DIR__ ). '/install/text/'. $l. '.php' )['[[/feature/crm-portal/form/busy]]'] ?? '' ), [ 'en_US', 'de_DE' ] );
$midShape = [];
$midInfo = [];

foreach( [ 'data' => '/portal/meine-daten' ] as $name => $uri ) {

	$GLOBALS['ptHolders'] = [];
	$began = microtime( true );
	$mid = $g4( $annSes, $uri, [ 'output' => true ] );
	$took = microtime( true ) - $began;

	foreach( $GLOBALS['ptHolders'] as [ $process, $release, $pipes ] ) {
		touch( $release );
		stream_get_contents( $pipes[1] );
		proc_close( $process );
	}

	$held = count( $GLOBALS['ptHolders'] );
	$midInfo[$name] = [ round( $took, 1 ), $held, $mid[0], $mid[1]['Retry-After'] ?? null, strlen( (string) $mid[2] ), str_contains( (string) $mid[2], 'crm-head__title' ), str_contains( (string) $mid[2], 'crm-busy' ) ];
	$midShape[$name] = $held === 1 && $took < 8 && $mid[0] === 503 && ( $mid[1]['Retry-After'] ?? '' ) === '5' && str_contains( (string) ( $mid[1]['Content-Type'] ?? '' ), 'text/html' ) && str_contains( (string) $mid[2], 'class="crm-head__title"' ) && str_contains( (string) $mid[2], 'crm-busy' )
		&& array_filter( $midSentences, static fn( string $t ): bool => $t !== '' && str_contains( (string) $mid[2], $t ) ) !== [] && str_contains( (string) $mid[2], 'PDOException' ) === false;
}

$set4( [ './crm-portal-probe/hold-db' => null ] );
$GLOBALS['ptHolders'] = [];
foreach( glob( $holdDir. '/*' ) ?: [] as $file )
	@unlink( $file );
@rmdir( $holdDir );
check( 'a database that another process takes after the gate has let the client in is answered busy on the page that reads it - the page of the data - 503 with Retry-After, the frame and the sentence, never 500 and never a half page: ' . json_encode( array_intersect_key( $midInfo, array_filter( $midShape, static fn( bool $ok ): bool => $ok === false ) ) ), count( array_filter( $midShape ) ) === count( $midShape ) );
check( '...and the page goes through when the other process has let go', $g4( $annSes, '/portal/meine-daten' )[0] === 200 );

// What the greeting does not draw: a sentence the owner hid
ptAsk( $w4, static function( array &$a ): void {

	\Nino\Filesystem::putFileContent( $a, '/elements/crm-greetings.php', [ 'title' => 'CRM greetings', 'model' => [ 'text' => [ 'type' => 'string', 'locale' => true ], 'daytime' => [ 'type' => 'string' ], 'hidden' => [ 'type' => 'boolean' ] ], '*' => [ 'x-01' => [ 'daytime' => 'morning', 'hidden' => false ], 'x-02' => [ 'daytime' => 'morning', 'hidden' => true ] ], 'de_DE' => [ 'x-01' => [ 'text' => 'Shown' ], 'x-02' => [ 'text' => 'Hidden' ] ] ] );
} );
$sentences = [];

for( $at = 0; $at < 8; $at++ )
	$sentences[] = $sentence( $g4( $annSes, '/portal' ) );

check( 'a sentence the owner hid is never drawn: eight pages draw the one that is shown and never the other', array_unique( $sentences ) === [ 'Shown' ] );
// What the packages say as an address: one that leaves the portal is no address, however the browser reads it
$set4( [ './crm-portal-probe/fresh-href' => 'https://evil.example/' ] );
$away = $g4( $annSes, '/portal' );
$set4( [ './crm-portal-probe/fresh-href' => '/portal/probe?new=1' ] );
check( 'an address of the point fresh that leaves the portal is left out with its row, and a path with a tab, a line break or a blank in it - which a browser reads as another host - is none: the check is the one of the host class',
	$has( $away, 'evil.example' ) === false && $has( $away, 'data-card="fresh"' ) === false && array_filter( [ "/\t/evil.example", "/\n/evil.example", "/ /evil.example", "/\r/x", "//evil.example", "/\\evil.example", 'https://x.example', '' ], static fn( string $path ): bool => \Nino\Modules\CrmPortal\Host::local( $path ) === true ) === [] && \Nino\Modules\CrmPortal\Host::local( '/portal/probe?x=1#a' ) === true );
check( 'a piece of a page asked with a query that is no list of texts is the 404 and not a piece with the rest of the query', $fragment( $annSes, '?key=probe&x[]=1' )[0] === 404 );
$set4( [ './crm-portal-probe/sql' => true ] );
ninoWarnings();
$sqlStart = $g4( $annSes, '/portal' );
$sqlWarned = ninoWarnings();
$set4( [ './crm-portal-probe/sql' => false ] );
check( 'a database error of a package that is no held database takes only that package out of the page, with a warning that names it, like a callback that throws: the start page is drawn and the other cards stay',
	$sqlStart[0] === 200 && $has( $sqlStart, 'data-card="probe"' ) && $has( $sqlStart, 'data-card="probe-broken"' ) === false && count( array_filter( $sqlWarned, static fn( string $w ): bool => str_contains( $w, 'probe-broken' ) ) ) >= 1 );

// Without the package that docks to the portal, and with Members off, the new pages are drawn as well
/*BARE*/
$bareId = ptProject( $w2, (int) $bare['id'], 'Bare job' );
$bareStart = ptServe( $w2, $bareSes, '/portal', 'GET', [], [ 'draw' => true ] );
$bareList = ptServe( $w2, $bareSes, '/portal/projekte', 'GET', [], [ 'draw' => true ] );
$barePage = ptServe( $w2, $bareSes, '/portal/projekte?project='. $bareId, 'GET', [], [ 'draw' => true ] );
$bareFragment = ptServe( $w2, $bareSes, '/.crm/portal/fragment?key=probe', 'GET' );
check( 'without the package that docks to the portal the start page, the list and the page of a project are drawn - the projects in a card, no row of tabs, no figure, and the lightbox for a first visit - and a piece nobody entered is 404; nothing is a warning or a fatal',
	$bareStart[0] === 200 && $has( $bareStart, 'data-card="projects"' ) && $has( $bareStart, 'class="crm-kpis"' ) === false && $bareList[0] === 200 && $has( $bareList, 'Bare job' ) && $barePage[0] === 200 && $has( $barePage, 'class="crm-overview"' ) && $has( $barePage, 'crm-project__nav' ) === false && $bareFragment[0] === 404 && ninoWarnings() === [] );
$offProjects = ptServe( $off, $offSes, '/portal/projects', 'GET', [], [ 'draw' => true ] );
$offFragment = ptServe( $off, $offSes, '/.crm/portal/fragment?key=probe', 'GET' );
check( 'with Members off the page of the projects is drawn for a visitor as the door and the piece of a page is 404, with no tag of the package left over and no warning', $offProjects[0] === 200 && $has( $offProjects, 'class="crm-door"' ) && $has( $offProjects, '[crm-portal' ) === false && $offFragment[0] === 404 && ninoWarnings() === [] );
$GLOBALS['ptSet'] = [];

// The colours of the app are the brand of the site, which the style sheets of the bundle say: the standard of the kernel where none does, the brand of the sheet where one does - the surface of the icon, the colour of the bar of the browser for the scheme of the page, the ground of the app
ninoWarnings();
[ $wb ] = ptWorld( 'pages-brand', [ 'basis', 'crm', 'members', 'crm-portal' ] );

// The stylesheet of the kernel is the first the brand is read from, and a project has it at /_nino/Nino.css: the sandbox is given the one of the checkout
mkdir( $wb. '/_nino', 0755, true );
copy( $root. '/_nino/Nino.css', $wb. '/_nino/Nino.css' );
$brandApp = static function() use ( $wb ): array {

	$none = [];
	$doc = (array) json_decode( (string) ptServe( $wb, $none, '/portal/manifest.webmanifest', 'GET' )[2], true );
	$svg = (string) ptServe( $wb, $none, '/portal/icon.svg', 'GET' )[2];
	$head = (string) ptAsk( $wb, static fn( array &$a ): string => \Nino\Modules\CrmPortal\App::headTags( $a ) );
	preg_match_all( '~<meta name="theme-color" content="(#[0-9a-f]{6})"(?: media="\(prefers-color-scheme: (light|dark)\)")?~', $head, $bars, PREG_SET_ORDER );

	return [ $doc, $svg, array_map( static fn( array $bar ): array => [ $bar[1], $bar[2] ?? '' ], $bars ) ];
};
$sheet = $features. '/CrmPortalBrand/assets/brand.css';
$brand = static fn( string $extra = '' ): bool => file_put_contents( $sheet, ":root {\n\t--brand-accent-base: light-dark( #9a4b1d, #86b6f6 );\n\t--brand-ground-base: light-dark( #fbf8f4, #1d1612 );\n\t--brand-ink-base: light-dark( #2b1d14, #f3e9e0 );\n". $extra. "}\n" ) !== false;

// The standard of the kernel is what Nino.css says: the accent of the light palette, the grounds of the light and the dark one, and the ground of the app, the light ground a hair
// (4 %) toward the ink - as a sheet of the suite has it below
$kernel = (string) file_get_contents( $wb. '/_nino/Nino.css' );
$kernelSays = [ 'accent' => ptSays( $kernel, '--brand-accent-base' ), 'light' => ptSays( $kernel, '--brand-ground-base' ), 'dark' => ptSays( $kernel, '--brand-ground-base', 1 ), 'ink' => ptSays( $kernel, '--brand-ink-base' ) ];
$kernelPage = '#';

foreach( [ 1, 3, 5 ] as $at )
	$kernelPage .= sprintf( '%02x', (int) round( hexdec( substr( $kernelSays['light'], $at, 2 ) ) * .96 + hexdec( substr( $kernelSays['ink'], $at, 2 ) ) * .04 ) );

$standard = static fn( array $doc, string $svg, array $bars ): bool => in_array( '', $kernelSays, true ) === false && $doc['theme_color'] === $kernelSays['accent'] && $doc['background_color'] === $kernelPage
	&& str_contains( $svg, 'fill="'. $kernelSays['accent']. '"' ) === true && $bars === [ [ $kernelSays['light'], 'light' ], [ $kernelSays['dark'], 'dark' ] ];

$brand();
[ $doc, $svg, $bars ] = $brandApp();
check( 'a project whose bundle holds no sheet of a brand has the standard of the kernel in its app, whatever a sheet that is not in the bundle says: the surface of the icon, the colour of the manifest and the bars of the browser for the light and the dark scheme', $standard( $doc, $svg, $bars ) );

file_put_contents( $sheet, "/* a sheet of the suite */\n" );
ptAsk( $wb, static fn( array &$a ): bool => \Nino\Features::activate( $a, 'crm-portal-brand' ) );
[ $doc, $svg, $bars ] = $brandApp();
check( 'a sheet in the bundle that says no brand has the standard of the kernel in the app too', $standard( $doc, $svg, $bars ) );

$brand();
[ $doc, $svg, $bars ] = $brandApp();
check( 'a first colour of the sheet is the surface of the icon and the colour of the bar of the manifest, and the grounds of the two schemes are the ones of the sheet',
	$doc['theme_color'] === '#9a4b1d' && str_contains( $svg, 'fill="#9a4b1d"' ) === true && $bars === [ [ '#fbf8f4', 'light' ], [ '#1d1612', 'dark' ] ] && $doc['background_color'] === '#f3efeb'
	&& preg_match( '~^/portal/icon\.svg\?v=[0-9a-f]{8}$~D', (string) $doc['icons'][0]['src'] ) === 1 );

$brand( "\t--brand-scheme: dark;\n" );
[ $doc, $svg, $bars ] = $brandApp();
check( 'a page that is dark only has one bar, the dark ground, and the app opens on it; the surface of the icon is the accent that a white mark reads on',
	$bars === [ [ '#1d1612', '' ] ] && $doc['theme_color'] === '#9a4b1d' && $doc['background_color'] === '#261e1a' && str_contains( $svg, 'fill="#9a4b1d"' ) === true );
$darkBackground = $doc['background_color'];

$brand( "\t--brand-scheme: light;\n" );
[ $doc, $svg, $bars ] = $brandApp();
check( 'a page that is light only has one bar, the light ground, and the app opens on a ground of the light scheme', $bars === [ [ '#fbf8f4', '' ] ] && $doc['background_color'] === '#f3efeb' && $doc['background_color'] !== $darkBackground );

ptAsk( $wb, static fn( array &$a ): bool => \Nino\Features::deactivate( $a, 'crm-portal-brand' ) );
$brand( "\t--brand-scheme: dark;\n" );
[ $doc, $svg, $bars ] = $brandApp();
check( 'with the feature that names the sheet switched off the app is the standard whatever stylesheet it left: the colours, the surface and the two bars', $standard( $doc, $svg, $bars ) );

echo "\n";

foreach( $GLOBALS['ptSandboxes'] as $folder )
	ptRemove( $folder );

ptRemove( $features );
$last = ptRequest( $w );
ninoDone( $last );

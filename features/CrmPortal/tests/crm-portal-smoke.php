<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-portal-smoke.php		The test of the feature CrmPortal, the server of the portal of the clients: every request goes the way a request of the site goes - the route, the guard of the token, the session of Members, the gate, the
 *													endpoint /crm/api - and ends in the method that answers it, over a project whose features Basis, Crm, Members and CrmPortal are on. The places the package docks to (each field of what it enters, not
 *													the first alone), the accounts of a client and the actions that make and change them, the gate with its steps and the page it names to go on to, the privacy text and the evidence of what a client
 *													agreed to and took back, the message of the owner, the report of a problem, the language of an account, the welcome, the data of the client and the sign-in address, the three mails to the owner
 *													(a visitor's mail: CLIENT, never OWNER - a member of the portal is no account of the workbench), the host of the portal, the deletion of a client and the test phase with what is left behind and what is
 *													not, the card and the list of the clients, the settings and the lines of the status - and Members off, and Members and the portal gone. One pin for each behaviour, over the structure and never the
 *													words. It travels with the feature and runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/CrmPortal/tests/crm-portal-smoke.php
 *	       NINO_ROOT=../nino php features/CrmPortal/tests/crm-portal-smoke.php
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
$worker = in_array( $argv[1] ?? '', [ 'race-worker', 'race-once' ], true );

/*	The features directory of the suite: a folder of its own, made for the run, with copies of the features the package stands on and the package itself - never the folder of the catalogue	*/
$features = $worker === true ? (string) $argv[2] : sys_get_temp_dir(). '/nino-crm-portal-features-'. bin2hex( random_bytes( 6 ) );

if( $worker === false ) {

	mkdir( $features, 0755, true );

	// Whatever ends the run - a fatal error, an exit - the copy of the features goes with it; the projects of the run are the harness's and the suite's to remove at its end
	register_shutdown_function( static function() use ( $features ): void {
		ptRemove( $features );
	} );

	foreach( [ 'Basis', 'Crm', 'Members', 'CrmPortal' ] as $name )
		ptCopy( $catalogue. '/'. $name, $features. '/'. $name );

	// A package of the suite that docks to what the portal offers to other packages
	ptCopy( $catalogue. '/CrmPortal/tests/fixtures/CrmPortalProbe', $features. '/CrmPortalProbe' );

	/*	Holds in the COPY of the code under test, in the folder of this run and never in the catalogue: at a named place a process waits for the file release-<name> of the folder PROBE_SIGNALS, once the file hold-<name> is there - which only a pin makes, in the environment of the one process that is to be held. That way the window between the look at the client and the write is held open on purpose, in a real second process, with no wait of a length of time. A place that is not found is a failure of the suite	*/
	$holds = [
		[ 'Crm/Logbook/Logbook.php', "\t\t\tif( \$client !== null && Db::row( \$appData, 'SELECT id FROM clients WHERE id = :id', [ 'id' => \$client ] ) === null )\n\t\t\t\treturn 'client';\n", 'logbook' ],
		[ 'CrmPortal/Problem/Problem.php', "\t\t\t\$row = Write::asAccount(", 'before-problem', true ],
		[ 'CrmPortal/Mail/Mail.php', "\t\t\t\$taken = \\Nino\\Modules\\Crm\\Mail::deliver( ", 'before-queue', true ],
		[ 'CrmPortal/Profile/Profile.php', "\t\t\tAccounts::forgetCurrent( \$appData );\n", 'after-data' ],
		[ 'CrmPortal/Accounts/Accounts.php', "\t\t\ttry {\n\t\t\t\t\$done = Write::run(", 'before-link', true ],
		[ 'CrmPortal/Accounts/Accounts.php', "\t\t\t\t\t\$told['moved'] = true;\n", 'in-link' ],
		[ 'CrmPortal/Consent/Consent.php', "\t\t\ttry {\n\t\t\t\t\$record = Write::asAccount(", 'before-revoke', true ],
		[ 'CrmPortal/Privacy/Privacy.php', "\t\t\ttry {\n\t\t\t\t\$kept = Write::asAccount(", 'before-privacy', true ],
		[ 'CrmPortal/Message/Message.php', "\t\t\t\ttry {\n\t\t\t\t\t\$written = Db::exec(", 'before-message', true ],
		[ 'CrmPortal/Message/Message.php', "\t\t\t\t// Orders against the removal of the account or of the client: the sum is kept", 'before-dismiss', true ],
		[ 'CrmPortal/Accounts/Accounts.php', "\t\t\ttry {\n\t\t\t\t\$account = Write::run(", 'before-invite', true ],
		[ 'CrmPortal/Language/Language.php', "\t\t\t\$kept = Write::asAccount( ", 'before-language', true ],
		[ 'CrmPortal/Welcome/Welcome.php', "\t\t\t\$kept = Write::asAccount( ", 'before-welcome', true ],
		[ 'CrmPortal/Profile/Profile.php', "\t\t\t\tif( Accounts::holds( Db::pdo( \$appData )", 'before-data-look', true ],
		[ 'CrmPortal/Profile/Profile.php', "\t\t\t\t\$changed = Clients::change( \$appData, (int) \$client['id'], \$input );", 'before-data', true ],
		[ 'CrmPortal/Profile/Profile.php', "\t\t\t\$status = Write::asAccount( \$appData, \$request, (int) \$who[0]['id'], (string) \$who[1]['id'], static function() use ( &\$appData, \$who ): string {\n\n\t\t\t\treturn \\Nino\\Modules\\Members::askChange(", 'before-address', true ],
		[ 'CrmPortal/Profile/Profile.php', "\t\t\t\$status = Write::asAccount( \$appData, \$request, (int) \$who[0]['id'], (string) \$who[1]['id'], static function() use ( &\$appData, \$who ): string {\n\n\t\t\t\treturn \\Nino\\Modules\\Members::confirmChange(", 'before-code', true ],
		[ 'CrmPortal/Profile/Profile.php', "\t\t\t\$forgot = Write::asAccount( ", 'before-devices', true ],
		[ 'CrmPortal/Profile/Profile.php', "\t\t\t\t\ttry {\n\t\t\t\t\t\t\$asked = Write::inAccount( ", 'before-box', true ],
		[ 'CrmPortal/Accounts/Accounts.php', "\t\t\t\t\treturn \$made;\n\t\t\t\t}, static function( mixed \$made )", 'in-invite', true ],
		[ 'CrmPortal/Mail/Mail.php', "\t\t\t\$kept = [];\n\n\t\t\ttry {\n\t\t\t\tDb::transaction(", 'before-catch-up', true ],
		[ 'CrmPortal/Erasure/Erasure.php', "\t\t\t\$gone = \\Nino\\Modules\\Members::removeGroups( \$appData, static fn( string \$each ): bool => \$each === \$group );\n", 'after-remove-groups' ],
		[ 'CrmPortal/Erasure/Erasure.php', "\t\t\t// The file of Members could not be read when the journal was made", 'before-unread', true ],
		[ 'CrmPortal/Erasure/Erasure.php', "\t\t\t\$gone = \\Nino\\Modules\\Members::removeGroups( \$appData, static fn( string \$each ): bool => \$each === \$group );\n", 'before-remove-groups', true ],
	];

	foreach( $holds as $hold ) {

		$file = $features. '/'. $hold[0];
		$text = (string) file_get_contents( $file );
		$before = ( $hold[3] ?? false ) === true;

		// A place that is not found is a failure of the suite, and the suite ends with a status that says so - 1 - after it took its copy away: a run that checked nothing is no green run
		if( substr_count( $text, $hold[1] ) !== 1 ) {
			fwrite( STDERR, "FAIL  - the place of the hold ". $hold[2]. " is not in ". $hold[0]. " exactly once\n" );
			ptRemove( $features );

			exit( 1 );
		}

		$code = "\t\t\t\t\$probeDir = (string) getenv( 'PROBE_SIGNALS' );\n\t\t\t\tif( \$probeDir !== '' && is_file( \$probeDir. '/hold-". $hold[2]. "' ) === true ) {\n\t\t\t\t\ttouch( \$probeDir. '/held-". $hold[2]. "' );\n\t\t\t\t\t\$probeUntil = microtime( true ) + 120;\n\t\t\t\t\twhile( is_file( \$probeDir. '/release-". $hold[2]. "' ) === false && microtime( true ) < \$probeUntil )\n\t\t\t\t\t\tusleep( 200 );\n\t\t\t\t}\n";
		file_put_contents( $file, str_replace( $hold[1], $before === true ? $code. $hold[1] : $hold[1]. $code, $text ) );
	}
}

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-portal-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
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

/*	The mails the transport took, in the order they went: the outbox hands every mail to the transport of the request that delivers it	*/
$GLOBALS['ptMails'] = [];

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
	\Nino\Modules::callModules( $appData, 'init' );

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
function ptWorld( string $name, array $only = [ 'basis', 'crm', 'members', 'crm-portal' ], bool $pages = true ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['ptSandboxes'][] = ninoSandboxDir( $project );

	foreach( $only as $key )
		\Nino\Features::activate( $project, $key );

	$where = ninoSandboxDir( $project );

	// The unit of the package brings the pages of the portal; this suite draws its own pages, so the world has theirs or none
	ptRoutes( $where, $pages === true ? [] : [ '/portal' => '', '/portal/privacy' => '', '/portal/my-data' => '', '/portal/projects' => '' ] );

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
 *	Give the project the routes of the pages of the portal, as the unit of the page part of the package does: an address for each Element-URI
 *
 *	@param		string		$where
 *	@param		array 		$routes				Element-URI => the address; the four pages at /portal, /portal/privacy, /portal/my-data and /portal/projects by default
 *
 *	@return 	void
 */
function ptRoutes( string $where, array $routes = [] ): void {

	$routes = $routes + [ '/portal' => '/portal', '/portal/privacy' => '/portal/privacy', '/portal/my-data' => '/portal/my-data', '/portal/projects' => '/portal/projects' ];
	$a = ptRequest( $where );

	\Nino\Filesystem::mutate( $a, '/config.php', static function( mixed $content ) use ( $routes ): array {

		$content = is_array( $content ) === true ? $content : [];
		$known = is_array( $content['/nino/http/routes'] ?? null ) === true ? $content['/nino/http/routes'] : [];

		// A page has the one address the call gives it: what it had before is taken away
		foreach( $known as $key => $route )
			if( str_starts_with( (string) $key, 'GET:/' ) === true && isset( $routes[(string) ( $route['uri'] ?? '' )] ) === true )
				unset( $known[$key] );

		foreach( $routes as $uri => $address )
			if( $address !== '' )
				$known['GET:/'. $address] = [ 'uri' => $uri, 'body' => '<p>page</p>' ];

		$content['/nino/http/routes'] = $known;

		return $content;
	}, [] );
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
		\Nino\Http::response( $a, $request );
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

/**
 *	The body of a post that was answered 200; [] for any other answer
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$action
 *	@param		mixed			$data
 *	@param		array 		$o
 *
 *	@return 	array
 */
function ptBody( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	[ $status, $body ] = ptPost( $where, $session, $action, $data, $o );

	return $status === 200 && is_array( $body ) === true ? $body : [];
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
 *	Arm a hold: the signal files of an earlier use of the name go, and the file that makes a process wait is made
 *
 *	@param		string		$signals
 *	@param		string		$name
 *
 *	@return 	void
 */
function ptArm( string $signals, string $name ): void {

	foreach( [ 'held-', 'release-' ] as $prefix )
		@unlink( $signals. '/'. $prefix. $name );

	touch( $signals. '/hold-'. $name );
}

/**
 *	The one thing a round of the races names, done through the same requests and calls the portal answers
 *
 *	@param		string		$where
 *	@param		array 		$job									op, client, session, sum, shown and what the op needs
 *	@param		int				$round
 *
 *	@return 	string											What became of it: a word or a status
 */
function ptRaceDo( string $where, array $job, int $round ): string {

	$session = (array) ( $job['session'] ?? [] );
	$client = (array) ( $job['client'] ?? [] );

	return match( $job['op'] ) {
		'message'	=> ptAsk( $where, static function( array &$a ) use ( $client ): string {

			$set = \Nino\Modules\CrmPortal\Message::set( $a, (int) $client['id'], 'The text of the race' );

			return is_array( $set ) === true ? 'ok' : $set;
		} ),
		'invite'	=> ptAsk( $where, static function( array &$a ) use ( $client, $round, $job ): string {

			$made = \Nino\Modules\CrmPortal\Accounts::invite( $a, $client, (string) ( $job['email'] ?? 'race'. $round. '@client.example' ), 'Race', false );

			return is_array( $made ) === true ? 'ok' : $made;
		} ),
		'link'		=> ptAsk( $where, static function( array &$a ) use ( $client, $job ): string {

			$made = \Nino\Modules\CrmPortal\Accounts::linkExisting( $a, (int) $client['id'], (string) $job['member'] );

			return is_array( $made ) === true ? 'ok' : $made;
		} ),
		'dismiss'	=> (string) ptServe( $where, $session, '/.crm/portal/message/dismiss', 'POST', [ 'sha256' => $job['sum'] ] )[0],
		'problem'	=> (string) ptServe( $where, $session, '/.crm/portal/problem', 'POST', [ 'text' => 'A report of the race, long enough' ] )[0],
		'revoke'	=> (string) ptServe( $where, $session, '/.crm/portal/consent/revoke', 'POST', [ 'id' => (string) $job['consent'] ] )[0],
		'locker'	=> ( function() use ( $where, $job ): string {

			// A second connection that holds the whole file - no read, no write of another process - until it is told to let go
			$path = ptAsk( $where, static fn( array &$a ): string => \Nino\Filesystem::path( $a, '/data/crm.sqlite' ) );
			$locking = new \PDO( 'sqlite:'. $path );
			$locking->setAttribute( \PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION );
			$locking->exec( 'BEGIN EXCLUSIVE' );
			touch( (string) $job['signals']. '/held-locker' );
			$until = microtime( true ) + 120;

			while( is_file( (string) $job['signals']. '/release-locker' ) === false && microtime( true ) < $until )
				usleep( 200 );

			$locking->exec( 'ROLLBACK' );

			return 'locked';
		} )(),
		'reader'	=> ( function() use ( $where, $job ): string {

			// A second connection that holds a read transaction of the database until it is told to let go: a writer can begin beside it, but its COMMIT waits for it
			$path = ptAsk( $where, static fn( array &$a ): string => \Nino\Filesystem::path( $a, '/data/crm.sqlite' ) );
			$reading = new \PDO( 'sqlite:'. $path );
			$reading->setAttribute( \PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION );
			$reading->exec( 'BEGIN' );
			$reading->query( 'SELECT COUNT(*) FROM clients' )->fetchColumn();
			touch( (string) $job['signals']. '/held-reader' );
			$until = microtime( true ) + 120;

			while( is_file( (string) $job['signals']. '/release-reader' ) === false && microtime( true ) < $until )
				usleep( 200 );

			$reading->exec( 'ROLLBACK' );

			return 'read';
		} )(),
		'language'	=> (string) ptServe( $where, $session, '/.crm/portal/language', 'POST', [ 'locale' => 'en_US' ] )[0],
		'welcome'	=> (string) ptServe( $where, $session, '/.crm/portal/welcome', 'POST', [] )[0],
		'address'	=> (string) ptServe( $where, $session, '/.crm/portal/address', 'POST', [ 'email' => 'newaddress@client.example' ] )[0],
		'code'		=> (string) ptServe( $where, $session, '/.crm/portal/address/code', 'POST', [ 'code' => (string) ( $job['code'] ?? '123456' ) ] )[0],
		'devices'	=> (string) ptServe( $where, $session, '/.crm/portal/devices', 'POST', [] )[0],
		'box'		=> (string) ptServe( $where, $session, '/.crm/portal/data', 'POST', [ 'company' => 'Box Co', 'street' => 'Box Street 1', 'zip' => '80331', 'city' => 'Boxcity', 'country' => 'DE', 'login' => '1' ] )[0],
		'data'		=> (string) ptServe( $where, $session, '/.crm/portal/data', 'POST', [ 'company' => 'Stale Co', 'street' => 'Stale Street 1', 'zip' => '80331', 'city' => 'Stalecity', 'country' => 'DE' ] )[0],
		'privacy'	=> (string) ptServe( $where, $session, '/.crm/portal/privacy', 'POST', [ 'shown' => $job['shown'], 'agree' => '1' ] )[0],
		'delete'	=> ( function() use ( $where, $job, $client ): string {

			touch( (string) $job['started'] );

			return ptAnswer( $where, (array) $job['admin'], 'crm-clients/delete', [ 'id' => (string) $client['id'], 'confirm' => (string) $client['number'] ] );
		} )(),
	};
}

/**
 *	The second process of the races: it waits for a round, waits for the signal to go, does the one thing the round names - through the same requests the portal answers - and writes what became of it
 *
 *	@param		string		$where								The project
 *	@param		string		$signals							The folder of the signal files
 *
 *	@return 	void
 */
function ptRaceWorker( string $where, string $signals ): void {

	$wait = static function( string $file ) use ( $signals ): bool {

		$until = microtime( true ) + 120;

		while( file_exists( $signals. '/'. $file ) === false ) {

			if( microtime( true ) > $until || file_exists( $signals. '/stop' ) === true )
				return false;

			usleep( 200 );
		}

		return true;
	};

	for( $round = 1; ; $round++ ) {

		if( $wait( 'round-'. $round. '.json' ) === false || $wait( 'go-'. $round ) === false )
			return;

		$job = (array) json_decode( (string) file_get_contents( $signals. '/round-'. $round. '.json' ), true );
		ninoWarnings();

		try {
			$result = ptRaceDo( $where, $job, $round );
		}
		catch( \Throwable $e ) {
			$result = 'exception:'. get_class( $e );
		}

		file_put_contents( $signals. '/result-'. $round. '.json.tmp', json_encode( [ 'result' => $result, 'warnings' => ninoWarnings() ] ) );
		rename( $signals. '/result-'. $round. '.json.tmp', $signals. '/result-'. $round. '.json' );
	}
}

if( $worker === true && $argv[1] === 'race-once' ) {

	// One job and out: the file named by the fifth argument holds it, the result goes beside it
	try {
		$result = ptRaceDo( (string) $argv[3], (array) json_decode( (string) file_get_contents( (string) $argv[5] ), true ), 0 );
	}
	catch( \Throwable $e ) {
		$result = 'exception:'. get_class( $e );
	}

	file_put_contents( (string) $argv[5]. '.result', json_encode( [ 'result' => $result, 'warnings' => ninoWarnings() ] ) );

	exit( 0 );
}

if( $worker === true ) {
	ptRaceWorker( (string) $argv[3], (string) $argv[4] );

	exit( 0 );
}

/*	The world of most of the suite: the project, its two clients and their accounts	*/
echo "\nThe project and the places the package docks to\n";

[ $where, $sessions ] = ptWorld( 'portal' );
$owner = $sessions['crm@example.org'];
$full = $sessions['members@example.org'];

$a = ptRequest( $where );
$warned = ninoWarnings();

check( 'the package is on, with the core and Members, and init raised no warning', \Nino\Modules\Crm::featureOn( $a, 'crm-portal' ) === true && \Nino\Modules\Crm::featureOn( $a, 'members' ) === true && $warned === [] );

$settings = \Nino\Modules\Crm\Register::all( $a, './crm/settings/keys' );
$keys = [ 'portal_message', 'privacy_text', 'consent_social', 'consent_archive', 'portal_legal', 'greet_hello', 'greet_sentence', 'greet_facts', 'welcome', 'app_name', 'portal_host', 'bug_report' ];
$mine = array_intersect_key( $settings, array_flip( $keys ) );
check( 'the settings of the package are the twelve keys it owns, and none of the two moments the package keeps in a table of its own, each with the package, the default and the place the screen shows it', array_keys( $mine ) === $keys
	&& array_unique( array_column( $mine, 'package' ) ) === [ 'crm-portal' ] && array_filter( $mine, static fn( array $one ): bool => is_string( $one['default'] ) === false ) === []
	&& array_column( $mine, 'before', 'key' ) !== [] );
check( '...the host is a host, the others have the rule of the package, and the two moments are no keys of the core\'s table of settings',
	isset( $settings['portal_message_at'] ) === false && isset( $settings['privacy_changed'] ) === false && $mine['portal_host']['host'] === true && $mine['bug_report']['host'] === false
	&& $mine['portal_message']['clean'] === [ \Nino\Modules\CrmPortal\Setup::class, 'clean' ] && $mine['privacy_text']['written'] === [ \Nino\Modules\CrmPortal\Privacy::class, 'written' ]
	&& $mine['portal_message']['written'] === [ \Nino\Modules\CrmPortal\Message::class, 'written' ] );
check( '...and the defaults are the ones of the owner who wants the portal as it was: no text, the switches on, the report of a problem in the bar', array_column( $mine, 'default', 'key' ) === [
	'portal_message' => '', 'privacy_text' => '', 'consent_social' => '', 'consent_archive' => '', 'portal_legal' => '0', 'greet_hello' => '1', 'greet_sentence' => '1', 'greet_facts' => '1',
	'welcome' => '1', 'app_name' => '', 'portal_host' => '', 'bug_report' => 'nav' ] );

$actions = \Nino\Modules\Crm\Api::actions( $a );
$mineActions = array_filter( $actions, static fn( array $one ): bool => $one['package'] === 'crm-portal' );
check( 'the thirteen actions are entered at the endpoint, each named by the key of the package and with its package', array_keys( $mineActions ) === [
	'crm-portal/invite', 'crm-portal/accounts', 'crm-portal/unlinked', 'crm-portal/account-link', 'crm-portal/account-resend', 'crm-portal/account-active', 'crm-portal/account-name', 'crm-portal/account-email',
	'crm-portal/account-forget', 'crm-portal/account-remove', 'crm-portal/message', 'crm-portal/records', 'crm-portal/activity' ] );

$status = array_filter( \Nino\Modules\Crm\Register::all( $a, './crm/status/lines' ), static fn( array $one ): bool => $one['package'] === 'crm-portal' );
check( 'the four lines of the status are entered with their state and, for the one that can be mended, its fix; the line of the accounts is only a hint', array_keys( $status ) === [ 'portal-accounts', 'portal-pages', 'portal-members', 'portal-host' ] && $status['portal-accounts']['hint'] === true && $status['portal-accounts']['fix'] === null
	&& $status['portal-accounts']['state'] === [ \Nino\Modules\CrmPortal\Setup::class, 'stateAccounts' ] && $status['portal-pages']['hint'] === false
	&& array_column( $status, 'rank', 'rank' ) !== [] && $status['portal-members']['fix'] === [ \Nino\Modules\CrmPortal\Setup::class, 'fixMembers' ] && $status['portal-pages']['fix'] === null && $status['portal-host']['fix'] === null
	&& $status['portal-pages']['state'] === [ \Nino\Modules\CrmPortal\Setup::class, 'statePages' ] );

$kinds = \Nino\Modules\Crm\Records::kinds( $a );
check( 'the three kinds of record are entered: the privacy text for a person with no account too, the consent with its two purposes and the revocation that names the consent it takes back, each with the entry of the logbook it writes',
	array_keys( array_intersect_key( $kinds, array_flip( [ 'privacy', 'consent', 'revocation' ] ) ) ) === [ 'privacy', 'consent', 'revocation' ]
	&& $kinds['privacy']['foreign'] === true && $kinds['privacy']['logbook'] === 'privacy-agreed' && $kinds['consent']['purposes'] === [ 'social', 'archive' ] && $kinds['consent']['logbook'] === 'consent-given'
	&& $kinds['revocation']['parent'] === 'consent' && $kinds['revocation']['logbook'] === 'consent-revoked' && $kinds['consent']['foreign'] === false && $kinds['revocation']['foreign'] === false
	&& array_unique( array_column( $kinds, 'package' ) ) === [ 'crm-portal' ] && array_unique( array_column( $kinds, 'thing' ) ) === [ '' ] );
check( '...and the logbook knows the four kinds the package writes, as its own', array_filter( [ 'privacy-agreed', 'consent-given', 'consent-revoked', 'problem-reported' ], static fn( string $kind ): bool => \Nino\Modules\Crm\Logbook::kindOf( $a, 'crm-portal', $kind ) === false ) === [] );

$erasure = \Nino\Modules\Crm\Erasure::entered( $a )['portal'] ?? [];
$wipe = \Nino\Modules\Crm\Wipe::entered( $a )['portal'] ?? [];
check( 'what goes with a client is entered as a step of its own - the count, what it gathers, the rows in the transaction and the accounts after the commit - and the test phase has the same with its leftover and the rows in front of the clients',
	$erasure['package'] === 'crm-portal' && $erasure['count'] === [ \Nino\Modules\CrmPortal\Erasure::class, 'count' ] && $erasure['gather'] === [ \Nino\Modules\CrmPortal\Erasure::class, 'gather' ] && $erasure['rows'] === [ \Nino\Modules\CrmPortal\Erasure::class, 'rows' ]
	&& $erasure['finish'] === [ \Nino\Modules\CrmPortal\Erasure::class, 'finish' ] && $erasure['reason'] === null && $wipe['package'] === 'crm-portal' && $wipe['count'] === true && $wipe['rows_before'] === 'clients'
	&& $wipe['rows'] === [ \Nino\Modules\CrmPortal\Erasure::class, 'rowsAll' ] && $wipe['gather'] === [ \Nino\Modules\CrmPortal\Erasure::class, 'gatherAll' ] && $wipe['leftover'] === [ \Nino\Modules\CrmPortal\Erasure::class, 'leftover' ] );

$routes = $a['/nino/http/routes'];
$posts = [ '/.crm/portal/privacy', '/.crm/portal/data', '/.crm/portal/address', '/.crm/portal/address/code', '/.crm/portal/devices', '/.crm/portal/language', '/.crm/portal/consent/revoke', '/.crm/portal/message/dismiss', '/.crm/portal/problem', '/.crm/portal/welcome' ];
check( 'the forms post to ten routes below /.crm/portal/, each a POST with the uri it is keyed by, and the redirect of the host and the robots file are two routes of GET',
	array_filter( $posts, static fn( string $uri ): bool => ( $routes['POST:/'. $uri]['uri'] ?? null ) !== $uri ) === [] && ( $routes['GET://.crm/portal/host']['uri'] ?? null ) === '/.crm/portal/host' && ( $routes['GET://portal/robots.txt']['uri'] ?? null ) === '/portal/robots.txt' );
check( '...and each has its callback on the response of its route, the sign-in hooks of Members and the hooks of the core their listeners',
	array_filter( $posts, static fn( string $uri ): bool => isset( $a['./nino/callbacks']['/nino/http/response/POST:/'. $uri] ) === false ) === []
	&& isset( $a['./nino/callbacks']['/members/login'], $a['./nino/callbacks']['/members/logout'], $a['./nino/callbacks']['/members/removed'], $a['./nino/callbacks']['/members/changed'], $a['./nino/callbacks']['/members/start'], $a['./nino/callbacks']['/members/language'] )
	&& isset( $a['./nino/callbacks']['/crm/client/added'], $a['./nino/callbacks']['/crm/client/active'], $a['./nino/callbacks']['/crm/client/holds'], $a['./nino/callbacks']['/crm/client/view'], $a['./nino/callbacks']['/crm/clients/view'], $a['./nino/callbacks']['/crm/settings/view'], $a['./nino/callbacks']['/crm/settings/save'], $a['./nino/callbacks']['/crm/settings/changed'] ) );

$tables = array_column( \Nino\Modules\Crm\Db::rows( $a, 'SELECT name FROM sqlite_master WHERE type = \'table\' ORDER BY name' ), 'name' );
check( 'the four tables of the package are in the file of the core, once the database is made, and the core knows no other package\'s tables among them', array_diff( [ 'client_accounts', 'portal_messages', 'portal_dismissals', 'portal_problems' ], $tables ) === []
	&& \Nino\Modules\Crm\Db::orphans( $a ) === [] );


echo "\nThe accounts of a client and the actions that make and change them\n";

$ada = ptClient( $where, [ 'company' => 'Ada Ltd', 'name' => 'Ada', 'email' => 'ada@client.example', 'street' => 'Main 1', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE' ] );
$bob = ptClient( $where, [ 'company' => 'Bob GmbH', 'email' => 'bob@client.example' ] );
check( 'two clients are made: K-0001 and K-0002', $ada['number'] === 'K-0001' && $bob['number'] === 'K-0002' );

$ptMailsBefore = count( $GLOBALS['ptMails'] );
$invited = ptBody( $where, $owner, 'crm-portal/invite', [ 'id' => (string) $ada['id'], 'email' => 'Ada.Member@Client.example', 'name' => 'Ada Member', 'message' => "Welcome\nto the portal" ] );
$adaMember = $invited['account']['id'] ?? '';
check( 'the owner invites an account: it is made in the group of the client, linked, and the invitation is on its way (mailed) - the address is lower case', preg_match( '/^[0-9a-f]{12}$/D', $adaMember ) === 1 && $invited['mailed'] === true
	&& $invited['account']['email'] === 'ada.member@client.example' && $invited['account']['state'] === 'invited' && isset( $invited['link'] ) === false );
check( '...Members has it in the group k-0001, active and never signed in, the row of the package names the client, and the mail went to that address with a link of the invitation',
	ptAsk( $where, static fn( array &$a ): array => (array) \Nino\Modules\Members::account( $a, $adaMember ) ) === [ 'id' => $adaMember, 'email' => 'ada.member@client.example', 'name' => 'Ada Member', 'group' => 'k-0001', 'active' => true, 'created' => ptAsk( $where, static fn( array &$a ): string => (string) \Nino\Modules\Members::account( $a, $adaMember )['created'] ), 'login' => null ]
	&& array_map( 'intval', array_column( ptRows( $where, 'SELECT client_id FROM client_accounts WHERE member_id = :m', [ 'm' => $adaMember ] ), 'client_id' ) ) === [ (int) $ada['id'] ]
	&& count( $GLOBALS['ptMails'] ) === $ptMailsBefore + 1 && $GLOBALS['ptMails'][$ptMailsBefore]['to'] === 'ada.member@client.example' && str_contains( (string) $GLOBALS['ptMails'][$ptMailsBefore]['body'], '/.members/login?t=' ) === true );

check( 'the same address a second time is an account already: 409', ptAnswer( $where, $owner, 'crm-portal/invite', [ 'id' => (string) $ada['id'], 'email' => 'ada.member@client.example' ] ) === '409 crm_portal_taken' );
check( 'a link that is shown and not mailed needs the permission of Members as well: 403 for an account that has the one of the CRM alone, and no account is made',
	ptAnswer( $where, $owner, 'crm-portal/invite', [ 'id' => (string) $ada['id'], 'email' => 'shown@client.example', 'notify' => false ] ) === '403 crm_portal_link_perm'
	&& ptAsk( $where, static fn( array &$a ): int => count( array_filter( \Nino\Modules\Members::accounts( $a ), static fn( array $account ): bool => $account['email'] === 'shown@client.example' ) ) ) === 0 );
$shown = ptBody( $where, $full, 'crm-portal/invite', [ 'id' => (string) $ada['id'], 'email' => 'shown@client.example', 'name' => 'Shown', 'notify' => false ] );
check( '...with it the link is the answer, once, and nobody is mailed', str_contains( (string) ( $shown['link'] ?? '' ), '/.members/login?t=' ) === true && $shown['mailed'] === false && count( $GLOBALS['ptMails'] ) === $ptMailsBefore + 1 );
check( 'an address that is none, a name that is too long, a message that is too long or has a control character, an id that is none and a client that is none are refused with their code and make nothing',
	ptAnswer( $where, $owner, 'crm-portal/invite', [ 'id' => (string) $ada['id'], 'email' => 'no address' ] ) === '400 crm_clients_email'
	&& ptAnswer( $where, $owner, 'crm-portal/invite', [ 'id' => (string) $ada['id'], 'email' => 'long@client.example', 'name' => str_repeat( 'n', 121 ) ] ) === '400 crm_clients_long'
	&& ptAnswer( $where, $owner, 'crm-portal/invite', [ 'id' => (string) $ada['id'], 'email' => 'msg@client.example', 'message' => str_repeat( 'm', 2001 ) ] ) === '400 crm_clients_long'
	&& ptAnswer( $where, $owner, 'crm-portal/invite', [ 'id' => (string) $ada['id'], 'email' => 'msg@client.example', 'message' => "bad\x07" ] ) === '400 crm_clients_format'
	&& ptAnswer( $where, $owner, 'crm-portal/invite', [ 'id' => 'x', 'email' => 'x@client.example' ] ) === '400 crm_clients_id' && ptAnswer( $where, $owner, 'crm-portal/invite', [ 'id' => '99', 'email' => 'x@client.example' ] ) === '404 crm_clients_unknown'
	&& ptAsk( $where, static fn( array &$a ): int => count( \Nino\Modules\Members::accounts( $a ) ) ) === 2 );
check( 'a post without the permission of the CRM is the 403 of the endpoint, and without the token the 403 of the guard: nothing is made', ptAnswer( $where, $sessions['plain@example.org'], 'crm-portal/invite', [ 'id' => (string) $ada['id'], 'email' => 'p@client.example' ] ) === '403 not_allowed'
	&& ptAnswer( $where, $owner, 'crm-portal/invite', [ 'id' => (string) $ada['id'], 'email' => 'p@client.example' ], [ 'token' => '' ] )[0] === '4' && ptAsk( $where, static fn( array &$a ): int => count( \Nino\Modules\Members::accounts( $a ) ) ) === 2 );

$listed = ptBody( $where, $owner, 'crm-portal/accounts', [ 'id' => (string) $ada['id'] ] )['accounts'] ?? [];
check( 'the accounts of the client, in the order they were linked, with their state', array_column( $listed, 'id' )[0] === $adaMember && count( $listed ) === 2 && $listed[0]['state'] === 'invited' && $listed[0]['gone'] === false && $listed[1]['email'] === 'shown@client.example' );

[ $adaAccount, $adaSession ] = [ $listed[0], [] ];
$shownId = $listed[1]['id'];
check( 'switching an account off and on again, renaming it and changing its address are each the one thing: the account as the card draws it, and Members has what was asked',
	( ptBody( $where, $owner, 'crm-portal/account-active', [ 'id' => (string) $ada['id'], 'account' => $shownId, 'active' => false ] )['account']['state'] ?? '' ) === 'off'
	&& ( ptBody( $where, $owner, 'crm-portal/account-active', [ 'id' => (string) $ada['id'], 'account' => $shownId ] )['account']['state'] ?? '' ) === 'invited'
	&& ( ptBody( $where, $owner, 'crm-portal/account-name', [ 'id' => (string) $ada['id'], 'account' => $shownId, 'name' => 'Renamed' ] )['account']['name'] ?? '' ) === 'Renamed'
	&& ptAnswer( $where, $owner, 'crm-portal/account-name', [ 'id' => (string) $ada['id'], 'account' => $shownId, 'name' => str_repeat( 'n', 121 ) ] ) === '400 crm_clients_long' );
check( '...the sign-in address needs the permission of Members too, and is refused for an address that is none or one another account has, and with it changes the address and, where master says so, the client\'s own',
	ptAnswer( $where, $owner, 'crm-portal/account-email', [ 'id' => (string) $ada['id'], 'member' => $shownId, 'email' => 'new@client.example' ] ) === '403 crm_portal_link_perm'
	&& ptAnswer( $where, $full, 'crm-portal/account-email', [ 'id' => (string) $ada['id'], 'member' => $shownId, 'email' => 'nope' ] ) === '400 crm_clients_email'
	&& ptAnswer( $where, $full, 'crm-portal/account-email', [ 'id' => (string) $ada['id'], 'member' => $shownId, 'email' => 'ada.member@client.example' ] ) === '409 crm_portal_taken'
	&& ( ptBody( $where, $full, 'crm-portal/account-email', [ 'id' => (string) $ada['id'], 'member' => $shownId, 'email' => 'New@client.example', 'master' => true ] )['client']['email'] ?? '' ) === 'new@client.example'
	&& ptAsk( $where, static fn( array &$a ): string => (string) \Nino\Modules\Members::account( $a, $shownId )['email'] ) === 'new@client.example' );
check( 'an account is sent its link again: the invitation while it never signed in, never to an account that is off or for a target that is no page of the portal, and shown only with the permission of Members',
	( ptBody( $where, $owner, 'crm-portal/account-resend', [ 'id' => (string) $ada['id'], 'account' => $shownId ] )['kind'] ?? '' ) === 'invite'
	&& ptAnswer( $where, $owner, 'crm-portal/account-resend', [ 'id' => (string) $ada['id'], 'account' => $shownId, 'target' => 'https://evil.example/' ] ) === '400 crm_portal_target'
	&& ptAnswer( $where, $owner, 'crm-portal/account-resend', [ 'id' => (string) $ada['id'], 'account' => $shownId, 'notify' => false ] ) === '403 crm_portal_link_perm'
	&& str_contains( (string) ( ptBody( $where, $full, 'crm-portal/account-resend', [ 'id' => (string) $ada['id'], 'account' => $shownId, 'notify' => false, 'target' => '/portal/projects?project=P-1#top' ] )['link'] ?? '' ), '/.members/login?t=' ) === true );
check( 'what reaches the accounts of the website\'s members besides the clients\' - the list of the accounts no client holds, the link of one to a client and the removal of one - needs the permission of Members as the one of the CRM: the 403 with its code for an account without it',
	( function() use ( $where, $owner, $ada ): bool {
		foreach( [ 'crm-portal/unlinked' => [], 'crm-portal/account-link' => [ 'id' => (string) $ada['id'], 'account' => 'ffffffffffff' ], 'crm-portal/account-remove' => [ 'id' => (string) $ada['id'], 'account' => 'ffffffffffff' ] ] as $action => $data )
			if( str_starts_with( ptAnswer( $where, $owner, $action, $data ), '403 ' ) === false )
				return false;

		return true;
	} )() );
check( 'the accounts that no client holds are listed to be linked: an account made in Members alone, which is linked to the client and moved into its group, and then no other client holds it',
	( function() use ( $where, $owner, $full, $ada, $bob ): bool {
		$loose = ptAsk( $where, static fn( array &$a ): string => (string) \Nino\Modules\Members::add( $a, 'loose@client.example', 'Loose', 'club' )['id'] );
		$unlinked = ptBody( $where, $full, 'crm-portal/unlinked' )['accounts'] ?? [];
		$linked = ptBody( $where, $full, 'crm-portal/account-link', [ 'id' => (string) $bob['id'], 'account' => $loose ] );
		return in_array( $loose, array_column( $unlinked, 'id' ), true ) === true && ( $linked['account']['state'] ?? '' ) === 'invited'
			&& ptAsk( $where, static fn( array &$a ): string => (string) \Nino\Modules\Members::account( $a, $loose )['group'] ) === 'k-0002'
			&& ptAnswer( $where, $full, 'crm-portal/account-link', [ 'id' => (string) $ada['id'], 'account' => $loose ] ) === '409 crm_portal_held'
			&& ptAnswer( $where, $full, 'crm-portal/account-link', [ 'id' => (string) $ada['id'], 'account' => 'ffffffffffff' ] ) === '404 crm_portal_member'
			&& in_array( $loose, array_column( ptBody( $where, $full, 'crm-portal/unlinked' )['accounts'] ?? [], 'id' ), true ) === false;
	} )() );
check( 'an account is signed out of every device, and deleted: its row goes with it, through the hook of Members, and a second deletion is the account that is not there',
	( ptBody( $where, $owner, 'crm-portal/account-forget', [ 'id' => (string) $ada['id'], 'account' => $shownId ] )['forgotten'] ?? false ) === true
	&& ( ptBody( $where, $full, 'crm-portal/account-remove', [ 'id' => (string) $ada['id'], 'account' => $shownId ] )['removed'] ?? false ) === true
	&& ptRows( $where, 'SELECT member_id FROM client_accounts WHERE member_id = :m', [ 'm' => $shownId ] ) === [] && ptAsk( $where, static fn( array &$a ): ?array => \Nino\Modules\Members::account( $a, $shownId ) ) === null
	&& ptAnswer( $where, $full, 'crm-portal/account-remove', [ 'id' => (string) $ada['id'], 'account' => $shownId ] ) === '404 crm_portal_member' );


echo "\nThe gate: the privacy text, the data and the page a client goes on to\n";

[ $gate, $gateSessions ] = ptWorld( 'portal-gate', [ 'basis', 'crm', 'members', 'crm-portal', 'crm-portal-probe' ] );
$gateOwner = $gateSessions['members@example.org'];
$ga = ptClient( $gate, [ 'company' => 'Ada Ltd', 'name' => 'Ada', 'street' => 'Main 1', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE' ] );
$gb = ptClient( $gate, [ 'company' => 'Bob GmbH' ] );

$statusOf = static function( string $where, array $session, string $key ): string {

	[ , $body ] = ptPost( $where, $session, 'crm/status' );

	foreach( (array) ( $body['lines'] ?? [] ) as $line )
		if( ( $line['key'] ?? '' ) === $key )
			return (string) $line['state'];

	return 'none';
};

check( 'the line portal-pages is ok where the project has a route for the start page and the pages of the privacy text and of the data, and portal-members is missing while the base is no protected path of Members',
	$statusOf( $gate, $gateOwner, 'portal-pages' ) === 'ok' && $statusOf( $gate, $gateOwner, 'portal-members' ) === 'missing' && $statusOf( $gate, $gateOwner, 'portal-host' ) === 'ok' );
[ $acw, $acSes ] = ptWorld( 'portal-accounts-line' );
$acOwner = $acSes['admin@example.org'];
$acBefore = $statusOf( $acw, $acOwner, 'portal-accounts' );
$acListed = array_column( (array) ( ptPost( $acw, $acOwner, 'crm/status' )[1]['lines'] ?? [] ), null, 'key' )['portal-accounts'] ?? [];
ptMember( $acw, ptClient( $acw, [ 'company' => 'Count Ltd' ] ), 'count@client.example', 'Count' );
check( 'the line portal-accounts is none while the portal has no account and ok on the next read once one is there: the step of the setup stands as the accounts do, not as the page was when it was made',
	$acBefore === 'none' && ( $acListed['hint'] ?? null ) === true && ( $acListed['state'] ?? null ) === 'none' && $statusOf( $acw, $acOwner, 'portal-accounts' ) === 'ok' && ninoWarnings() === [] );
check( 'its detail is the sentence of the step',
	ptAsk( $acw, static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Setup::stateAccounts( $a )['detail'] === \Nino\Modules\Crm\Surface\Texts::word( $a, 'portal.step-ok' ) ) === true );
ptAsk( $acw, static fn( array &$a ): int => (int) \Nino\Modules\Crm\Db::pdo( $a )->exec( 'DROP TABLE client_accounts' ) );
check( 'a count that throws (the table is gone) is the state error of the line, not none and not an answer that fails: the status is answered', $statusOf( $acw, $acOwner, 'portal-accounts' ) === 'error' && $statusOf( $acw, $acOwner, 'portal-pages' ) === 'ok' );
check( 'its fix writes the base into the protected paths of Members and makes it the start page, and the line is ok then; the fix of a line that has none is refused, and the one without the permission of the CRM is the 403',
	ptAnswer( $gate, $gateSessions['plain@example.org'], 'crm/setup', [ 'key' => 'portal-members' ] ) === '403 not_allowed' && ptAnswer( $gate, $gateOwner, 'crm/setup', [ 'key' => 'portal-pages' ] ) === '409 crm_setup_none'
	&& ptAnswer( $gate, $gateOwner, 'crm/setup', [ 'key' => 'portal-members' ] ) === '200 -' && $statusOf( $gate, $gateOwner, 'portal-members' ) === 'ok'
	&& ptAsk( $gate, static fn( array &$a ): array => [ \Nino\Features::setting( $a, 'members', 'paths', [] ), \Nino\Features::setting( $a, 'members', 'start', '' ) ] ) === [ [ '/portal' ], '/portal' ] );

$clientA = ptMember( $gate, $ga, 'ada@client.example', 'Ada' );
$clientB = ptMember( $gate, $gb, 'bob@client.example', 'Bob' );
[ $adaAcc, $adaSes ] = $clientA;
[ $bobAcc, $bobSes ] = $clientB;
$visitor = [];

$where2 = $gate;
$current = static fn( array $session ): ?string => ptAsk( $gate, static fn( array &$a ): ?string => \Nino\Modules\CrmPortal\Accounts::current( $a )['number'] ?? null, $session );
check( 'a member who signed in is the member of its client - the number of it - and for a visitor there is none', $current( $adaSes ) === 'K-0001' && $current( $bobSes ) === 'K-0002' && $current( $visitor ) === null );
$loose = ptAsk( $gate, static fn( array &$a ): string => (string) \Nino\Modules\Members::add( $a, 'loose@client.example', 'Loose', 'club' )['id'] );
$looseSes = [];
$looseToken = ptAsk( $gate, static fn( array &$a ): string => (string) preg_replace( '~^.*\?t=~', '', (string) \Nino\Modules\Members::link( $a, \Nino\Modules\Members::account( $a, $GLOBALS['ptLoose'] ?? '' ) ?? [], 'login', '', true, false ) ) );
$GLOBALS['ptLoose'] = $loose;
$looseToken = ptAsk( $gate, static fn( array &$a ): string => (string) preg_replace( '~^.*\?t=~', '', (string) \Nino\Modules\Members::link( $a, (array) \Nino\Modules\Members::account( $a, $GLOBALS['ptLoose'] ), 'login', '', true, false ) ) );
ptServe( $gate, $looseSes, '/.members/login?t='. $looseToken );
ptServe( $gate, $looseSes, '/.members/confirm', 'POST', [ 'token' => $looseToken ] );
check( '...and a member that no client holds is signed in and has no client', ptAsk( $gate, static fn( array &$a ): ?string => \Nino\Modules\Members::current( $a )['id'] ?? null, $looseSes ) === $loose && $current( $looseSes ) === null );

$location = static fn( array $answer ): string => (string) ( $answer[1]['Location'] ?? '' );
$get = static function( array $session, string $uri, array $o = [] ) use ( $gate ): array {
	$s = $session;
	return ptServe( $gate, $s, $uri, 'GET', [], $o );
};

// No text, a client whose data are complete and one whose data the probe asks for
check( 'with no privacy text the portal asks for nothing of it: a client whose data are complete reads the start page and the others, a client whose data are not is sent to the page of its data - with the page it wanted as the next, and none for the start page',
	$get( $adaSes, '/portal' )[0] === 200 && $get( $adaSes, '/portal/projects' )[0] === 200 && $get( $bobSes, '/portal' )[0] === 303 && $location( $get( $bobSes, '/portal' ) ) === '/portal/my-data'
	&& $location( $get( $bobSes, '/portal/projects' ) ) === '/portal/my-data?next=%2Fportal%2Fprojects' && $location( $get( $bobSes, '/portal/projects?x=1&y=ab' ) ) === '/portal/my-data?next=%2Fportal%2Fprojects%3Fx%3D1%26y%3Dab'
	&& $get( $bobSes, '/portal/my-data' )[0] === 200 && $get( $bobSes, '/portal/privacy' )[0] === 200 );
check( 'a visitor is not the gate\'s: Members answers it with its login page (401) for every page of the portal, and a member of no client reads the pages as they are',
	$get( $visitor, '/portal' )[0] === 401 && $get( $visitor, '/portal/projects' )[0] === 401 && $get( $looseSes, '/portal' )[0] === 200 && $get( $looseSes, '/portal/projects' )[0] === 200 );
check( 'only a GET of a page of the portal is looked at: the sign-out, the routes of the forms and a page that is no page of the portal are not sent to a step',
	$get( $bobSes, '/.members/logout' )[0] !== 303 || $location( $get( $bobSes, '/.members/logout' ) ) !== '/portal/my-data'
	&& ptServe( $gate, $bobSes, '/.crm/portal/problem', 'POST', [] )[0] !== 599 );

// The privacy text
$set = static fn( array $data ): array => ptBody( $gate, $gateOwner, 'crm/settings-save', $data );
$text = "Line one of the text\nLine two <b>of</b> the text [[/x]]";
$saved = $set( [ 'privacy_text' => $text ] );
check( 'the owner writes the privacy text: it is kept with its line breaks, and the day it changed is kept beside it by the module and never by a post', ( $saved['settings']['privacy_text'] ?? '' ) === $text && ptAsk( $gate, static fn( array &$a ): string => \Nino\Modules\CrmPortal\Message::state( $a, 'privacy_changed' ) ) === gmdate( 'Y-m-d' )
	&& isset( ptBody( $gate, $gateOwner, 'crm/settings-save', [ 'privacy_changed' => '2020-01-01' ] )['settings']['privacy_changed'] ) === false && ptAsk( $gate, static fn( array &$a ): string => \Nino\Modules\CrmPortal\Message::state( $a, 'privacy_changed' ) ) === gmdate( 'Y-m-d' )
	&& ptRows( $gate, 'SELECT COUNT(*) AS n FROM settings WHERE key IN ( \'privacy_changed\', \'portal_message_at\' )' )[0]['n'] === 0 );
check( '...a text that is too long, or has a control character, is refused with its code and nothing is written', ptAnswer( $gate, $gateOwner, 'crm/settings-save', [ 'privacy_text' => str_repeat( 'x', 20001 ) ] ) === '400 crm_portal_privacy_text'
	&& ptAnswer( $gate, $gateOwner, 'crm/settings-save', [ 'privacy_text' => "bad\x07" ] ) === '400 crm_portal_privacy_text' && ptAsk( $gate, static fn( array &$a ): string => \Nino\Modules\CrmPortal\Privacy::text( $a ) ) === $text );
check( 'now every page of the portal but the one of the privacy text is sent there, for a client that has not taken note: with the page it wanted - the data page too, since the text comes first - and the privacy page itself is read',
	$location( $get( $adaSes, '/portal' ) ) === '/portal/privacy' && $location( $get( $adaSes, '/portal/projects?x=1' ) ) === '/portal/privacy?next=%2Fportal%2Fprojects%3Fx%3D1' && $location( $get( $bobSes, '/portal/my-data' ) ) === '/portal/privacy?next=%2Fportal%2Fmy-data'
	&& $get( $adaSes, '/portal/privacy' )[0] === 200 && $get( $adaSes, '/portal/privacy?next=%2Fportal%2Fprojects' )[0] === 200 );
check( '...and the answer of a redirect is no cache\'s', ( $get( $adaSes, '/portal' )[1]['Cache-Control'] ?? '' ) === 'no-store' );

$agree = static function( array &$session, array $post = [], array $o = [] ) use ( $gate ): array {
	$a = ptAsk( $gate, static fn( array &$a ): string => hash( 'sha256', \Nino\Modules\CrmPortal\Privacy::text( $a ) ) );

	return ptServe( $gate, $session, '/.crm/portal/privacy', 'POST', $post + [ 'shown' => $a, 'agree' => '1' ], $o );
};
$records = static fn( string $kind = 'privacy' ): array => ptRows( $gate, 'SELECT * FROM records WHERE kind = :kind ORDER BY id', [ 'kind' => $kind ] );

check( 'a post of the form without the token of the session is the redirect with the state expired, and keeps nothing', $location( $agree( $adaSes, [], [ 'token' => false ] ) ) === '/portal/privacy?state=expired' && $records() === [] );
check( '...a post that carries the hash of another text is the state changed, a box that is not ticked the state unchecked, and neither keeps anything - the page to go on to is carried along',
	$location( $agree( $adaSes, [ 'shown' => str_repeat( 'a', 64 ), 'next' => '/portal/projects' ] ) ) === '/portal/privacy?state=changed&next=%2Fportal%2Fprojects' && $location( $agree( $adaSes, [ 'agree' => '0' ] ) ) === '/portal/privacy?state=unchecked' && $records() === [] );
check( '...a post from a visitor and from a member of no client is the 404 of a stranger', $agree( $visitor )[0] === 404 && $agree( $looseSes )[0] === 404 && $records() === [] );
$bobAnswer = $agree( $bobSes, [ 'next' => '/portal/projects' ] );
check( 'a client that takes note of the text is led on: where the data of the invoice are the next step, to that page with the page it wanted as its next',
	$bobAnswer[0] === 303 && $location( $bobAnswer ) === '/portal/my-data?next=%2Fportal%2Fprojects' );
$adaAnswer = $agree( $adaSes, [ 'next' => '/portal/projects?x=1' ] );
$one = $records();
check( '...and a client with nothing more pending to the page it wanted - and the agreement is a record: the text it was shown, its hash, the account, the time, the address and the browser, and one entry of the logbook',
	$location( $adaAnswer ) === '/portal/projects?x=1' && count( $one ) === 2 && $one[1]['client_id'] == $ga['id'] && $one[1]['origin'] === 'crm-portal' && $one[1]['member_id'] === $adaAcc['id'] && $one[1]['member_email'] === 'ada@client.example' && $one[1]['member_name'] === 'Ada'
	&& $one[1]['shown'] === $text && $one[1]['sha256'] === hash( 'sha256', $text ) && $one[1]['ip'] === '127.0.0.1' && $one[1]['agent'] === 'Smoke/1.0 (Test)' && $one[1]['thing'] === '' && $one[1]['project'] === '' && $one[1]['purpose'] === '' && $one[1]['parent'] === null
	&& preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', (string) $one[1]['at'] ) === 1
	&& array_map( static fn( array $row ): string => $row['source']. '/'. $row['kind'], ptRows( $gate, 'SELECT source, kind FROM logbook WHERE kind = \'privacy-agreed\' ORDER BY id' ) ) === [ 'crm-portal/privacy-agreed', 'crm-portal/privacy-agreed' ] );
$agree( $adaSes );
$agree( $adaSes );
check( 'a post twice - a double click, the back button - is one record', count( $records() ) === 2 );
check( 'the standing of a client: it has agreed to the text of now, since when and by whom; the standing of a list of clients is the same in one question, and a client the list does not know has not',
	ptAsk( $gate, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Privacy::standing( $a, (int) $ga['id'] ) )['agreed'] === true
	&& ptAsk( $gate, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Privacy::standing( $a, (int) $ga['id'] ) )['member_name'] === 'Ada' && ptAsk( $gate, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Privacy::standing( $a, (int) $ga['id'] ) )['origin'] === 'crm-portal'
	&& ptAsk( $gate, static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Privacy::agreed( $a, (int) $gb['id'] ) ) === true
	&& ptAsk( $gate, static fn( array &$a ): array => array_map( static fn( array $one ): bool => $one['agreed'], \Nino\Modules\CrmPortal\Privacy::standings( $a, [ (int) $ga['id'], (int) $gb['id'], 999 ] ) ) ) === [ (int) $ga['id'] => true, (int) $gb['id'] => true, 999 => false ] );

$set( [ 'privacy_text' => $text. ' changed' ] );
check( 'a text that is changed is asked again: the client has not taken note of the text of now, and the gate sends it back to the page', $location( $get( $adaSes, '/portal' ) ) === '/portal/privacy'
	&& ptAsk( $gate, static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Privacy::agreed( $a, (int) $ga['id'] ) ) === false && ptAsk( $gate, static fn( array &$a ): ?array => \Nino\Modules\CrmPortal\Privacy::latest( $a, (int) $ga['id'] ) )['shown'] === $text );
check( 'a post of the form that was drawn for the old text is the state changed, and the new text is agreed to with its own hash', $location( $agree( $adaSes, [ 'shown' => hash( 'sha256', $text ) ] ) ) === '/portal/privacy?state=changed' && count( $records() ) === 2
	&& $agree( $adaSes )[0] === 303 && count( $records() ) === 3 && $get( $adaSes, '/portal' )[0] === 200 );
$set( [ 'privacy_text' => '' ] );
check( 'where the owner keeps no text the portal asks for nothing, and a post of the form is the state invalid and keeps nothing', $get( $adaSes, '/portal' )[0] === 200 && $location( ptServe( $gate, $adaSes, '/.crm/portal/privacy', 'POST', [ 'shown' => hash( 'sha256', '' ), 'agree' => '1' ] ) ) === '/portal/privacy?state=invalid' && count( $records() ) === 3
	&& ptAsk( $gate, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Privacy::standing( $a, (int) $ga['id'] ) ) === [ 'asked' => false, 'agreed' => false, 'at' => '', 'member_name' => '', 'origin' => '' ] );
$set( [ 'privacy_text' => $text ] );
echo "\nThe data of the client, the sign-in address and the mail to the owner\n";

$GLOBALS['ptMails'] = [];
$bobData = [ 'name' => '', 'company' => 'Bob GmbH', 'street' => '', 'zip' => '80331', 'city' => 'Muenchen', 'country' => 'DE', 'phone' => '', 'vat_id' => '' ];
$dataPost = static function( array &$session, array $post, array $o = [] ) use ( $gate ): array {
	return ptServe( $gate, $session, '/.crm/portal/data', 'POST', $post, $o );
};
$clientNow = static fn( int $id ): array => ptAsk( $gate, static fn( array &$a ): array => (array) \Nino\Modules\Crm\Clients::get( $a, $id ) );

check( 'the form of the data posts to the portal: a visitor, a member of no client and a post without the token are answered as they are everywhere - the 404 of a stranger and the redirect with the state expired',
	$dataPost( $visitor, $bobData )[0] === 404 && $dataPost( $looseSes, $bobData )[0] === 404 && $location( $dataPost( $bobSes, $bobData, [ 'token' => false ] ) ) === '/portal/my-data?state=expired' );
check( 'a field the server asks for and the form left empty is the state invalid with the field and the reason: the street, then the pair company and name - and nothing is changed or mailed',
	$location( $dataPost( $bobSes, $bobData + [ 'next' => '/portal/projects' ] ) ) === '/portal/my-data?state=invalid&field=street&why=required&next=%2Fportal%2Fprojects'
	&& $location( $dataPost( $bobSes, [ 'company' => '', 'street' => 'Side 2' ] + $bobData ) ) === '/portal/my-data?state=invalid&field=name&why=name' && $clientNow( (int) $gb['id'] )['street'] === '' && $GLOBALS['ptMails'] === [] );
check( '...a value the model refuses is the state invalid for its field, long or format, and what was typed is kept for the next drawing of the form, once, in the session of the member alone',
	$location( $dataPost( $bobSes, [ 'street' => 'Side 2', 'zip' => str_repeat( '1', 13 ) ] + $bobData ) ) === '/portal/my-data?state=invalid&field=zip&why=long' && $location( $dataPost( $bobSes, [ 'street' => 'Side 2', 'zip' => '!!' ] + $bobData ) ) === '/portal/my-data?state=invalid&field=zip&why=format'
	&& ptAskIn( $gate, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Profile::kept( $a ), $bobSes ) === [ 'form' => [ 'name' => '', 'company' => 'Bob GmbH', 'street' => 'Side 2', 'zip' => '!!', 'city' => 'Muenchen', 'country' => 'DE', 'phone' => '', 'vat_id' => '' ] ]
	&& ptAskIn( $gate, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Profile::kept( $a ), $bobSes ) === [] );

$ownerMails = static fn(): array => array_values( array_filter( $GLOBALS['ptMails'], static fn( array $mail ): bool => $mail['to'] === 'owner@example.org' ) );
$saved = $dataPost( $bobSes, [ 'street' => 'Side 2', 'next' => '/portal/projects' ] + $bobData );
$now = $clientNow( (int) $gb['id'] );
check( 'a form that is whole is saved: the client has the data - and where it was the step that was pending, the member goes on to the page it wanted',
	$location( $saved ) === '/portal/projects' && $now['street'] === 'Side 2' && $now['zip'] === '80331' && $now['city'] === 'Muenchen' && $now['company'] === 'Bob GmbH' && $now['email'] === '' && $get( $bobSes, '/portal/projects' )[0] === 200 );
$mail = $ownerMails()[0] ?? [];
check( 'the owner is told by mail what changed: to the contact address of the company, the reply to the account, the client and the fields as they were and as they are, escaped, and the band of the mails above it',
	count( $ownerMails() ) === 1 && $mail['replyTo'] === 'bob@client.example' && str_contains( (string) $mail['subject'], 'K-0002' ) === true && str_contains( (string) $mail['body'], 'Side 2' ) === true && str_contains( (string) $mail['body'], shippedWord( '/feature/crm-portal/mail-data/field-street' ) ) === true
	&& str_contains( (string) $mail['body'], 'Bob GmbH' ) === true && str_contains( (string) $mail['body'], shippedWord( '/feature/crm-portal/mail-data/empty' ) ) === true && str_contains( (string) $mail['body'], '[[' ) === false && str_contains( (string) $mail['body'], '[mail-head]' ) === false );
check( '...and a form that changes nothing mails nobody', ( function() use ( $dataPost, &$bobSes, $bobData, $ownerMails ): bool {
	$before = count( $ownerMails() );
	$dataPost( $bobSes, [ 'street' => 'Side 2' ] + $bobData );
	return count( $ownerMails() ) === $before;
} )() );
// The division of the client is the owner's: the form of the data is not a place for it, whatever the visitor posts
ptAsk( $gate, static function( array &$a ) use ( $gb ): void {
	\Nino\Elements::save( $a, 'crm-divisions', 'alpha', 'de_DE', [ 'title' => 'Alpha', 'order' => 10 ], [ 'new' => true ] );
	\Nino\Elements::save( $a, 'crm-divisions', 'beta', 'de_DE', [ 'title' => 'Beta', 'order' => 20 ], [ 'new' => true ] );
	\Nino\Modules\Crm\Clients::change( $a, (int) $gb['id'], [ 'division' => 'alpha' ] );
} );
$mailsBefore = count( $ownerMails() );
$posts = [ $dataPost( $bobSes, [ 'street' => 'Side 2', 'division' => 'beta' ] + $bobData ), $dataPost( $bobSes, [ 'street' => 'Side 2', 'division' => '' ] + $bobData ), $dataPost( $bobSes, [ 'street' => 'Side 2', 'division' => 'no-such-division' ] + $bobData ) ];
check( 'a member who posts a division with the form of the data does not change the division of its client - not to another key, not to none, and a key no division has does not make the form invalid - and nobody is mailed',
	$clientNow( (int) $gb['id'] )['division'] === 'alpha' && array_map( static fn( array $post ): bool => str_contains( (string) ( $post[1]['Location'] ?? '' ), 'state=saved' ), $posts ) === [ true, true, true ] && count( $ownerMails() ) === $mailsBefore );
$clientsDivision = ptAsk( $gate, static fn( array &$a ): array => \Nino\Modules\Crm\Db::rows( $a, 'SELECT id, division FROM clients ORDER BY id' ) );
check( 'the division of the other clients is as it was: only the client of the account was written', array_column( $clientsDivision, 'division', 'id' ) === [ (int) $ga['id'] => '', (int) $gb['id'] => 'alpha' ] );
ptAsk( $gate, static fn( array &$a ): mixed => \Nino\Modules\Members::change( $a, $bobAcc['id'], [ 'name' => '' ] ) );
$dataPost( $bobSes, [ 'name' => 'Robert', 'street' => 'Side 2' ] + $bobData );
check( 'the name of the client is the name of an account that has none: an account without a name is given the name the client wrote, and one that has a name keeps it',
	ptAsk( $gate, static fn( array &$a ): string => (string) \Nino\Modules\Members::account( $a, $bobAcc['id'] )['name'] ) === 'Robert' && ( function() use ( $gate, $bobAcc, $bobSes, $dataPost, $bobData ): bool {
		$dataPost( $bobSes, [ 'name' => 'Other', 'street' => 'Side 2' ] + $bobData );
		return ptAsk( $gate, static fn( array &$a ): string => (string) \Nino\Modules\Members::account( $a, $bobAcc['id'] )['name'] ) === 'Robert';
	} )() );

// The sign-in address: two steps, a code to the new address
$GLOBALS['ptMails'] = [];
$addressPost = static fn( array &$session, string $route, array $post, array $o = [] ): array => ptServe( $gate, $session, '/.crm/portal/address'. $route, 'POST', $post, $o );
check( 'a visitor and a member of no client are the 404 of a stranger at the address form, and a post without the token the redirect with the step the form was in', $addressPost( $visitor, '', [ 'email' => 'x@client.example' ] )[0] === 404 && $addressPost( $looseSes, '/code', [ 'code' => '1' ] )[0] === 404
	&& $location( $addressPost( $bobSes, '', [ 'email' => 'x@client.example' ], [ 'token' => false ] ) ) === '/portal/my-data?state=expired&login=change' && $location( $addressPost( $bobSes, '/code', [ 'code' => '1' ], [ 'token' => false ] ) ) === '/portal/my-data?state=expired&login=code' );
check( 'an address that is none is the state invalid with the field login, the address the account has is the state same - and what was typed is kept for the field',
	$location( $addressPost( $bobSes, '', [ 'email' => 'nope' ] ) ) === '/portal/my-data?state=invalid&field=login' && $location( $addressPost( $bobSes, '', [ 'email' => 'bob@client.example' ] ) ) === '/portal/my-data?state=same'
	&& ptAskIn( $gate, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Profile::kept( $a ), $bobSes ) === [ 'email' => 'bob@client.example' ] );

$GLOBALS['ptMails'] = [];
ptFresh( $gate );
ninoWarnings();
$sent = $addressPost( $bobSes, '', [ 'email' => 'Robert@client.example' ] );
$codeMail = array_values( array_filter( $GLOBALS['ptMails'], static fn( array $mail ): bool => $mail['to'] === 'robert@client.example' ) )[0] ?? [];
$code = preg_match( '~>\s*([0-9]{3} [0-9]{3})\s*</p>~', (string) ( $codeMail['body'] ?? '' ), $found ) === 1 ? str_replace( ' ', '', $found[1] ) : '';
check( 'a new address is asked for with the first step: the answer is the second step, and the code goes to the new address - the member is not told whose address it is', $location( $sent ) === '/portal/my-data?login=code' && strlen( $code ) === 6 );
check( '...a wrong code is the state wrong in the second step, a code that is right changes the address - Members says so, the owner is mailed what it was and what it is, and the page says it is changed',
	$location( $addressPost( $bobSes, '/code', [ 'code' => $code === '000000' ? '111111' : '000000' ] ) ) === '/portal/my-data?state=wrong&login=code'
	&& $location( $addressPost( $bobSes, '/code', [ 'code' => $code ] ) ) === '/portal/my-data?state=login-changed' && ptAsk( $gate, static fn( array &$a ): string => (string) \Nino\Modules\Members::account( $a, $bobAcc['id'] )['email'] ) === 'robert@client.example' );
$loginMail = array_values( array_filter( $ownerMails(), static fn( array $mail ): bool => str_contains( (string) $mail['body'], 'bob@client.example' ) === true && str_contains( (string) $mail['body'], 'robert@client.example' ) === true ) );
check( '...the mail to the owner names the address that was and the one that is, in the line of the sign-in address, and its reply goes to the account at its new address', count( $loginMail ) === 1 && $loginMail[0]['replyTo'] === 'robert@client.example' && str_contains( (string) $loginMail[0]['body'], shippedWord( '/feature/crm-portal/mail-data/field-login' ) ) === true );
check( 'the sessions of an account end at the button of the devices, except the one that asks: the answer is the state devices, another session of the account reads signed out',
	( function() use ( $gate, $bobAcc, &$bobSes, $location ): bool {
		$other = $bobSes;
		$answer = ptServe( $gate, $bobSes, '/.crm/portal/devices', 'POST', [] );
		return $location( $answer ) === '/portal/my-data?state=devices' && ptAsk( $gate, static fn( array &$a ): ?array => \Nino\Modules\Members::current( $a ), $bobSes )['id'] === $bobAcc['id']
			&& ptAsk( $gate, static fn( array &$a ): ?array => \Nino\Modules\Members::current( $a ), $other ) === null;
	} )() && ptServe( $gate, $visitor, '/.crm/portal/devices', 'POST', [] )[0] === 404 );

echo "\nThe consents, the message, the report of a problem, the language and the welcome\n";

// The forms of this part are for clients that have taken note of the privacy text of now
$agree( $adaSes );
$agree( $bobSes );

$set( [ 'consent_social' => 'I allow the use of the work for references.' ] );
$member = static fn( array $account, string $email, string $name ): array => [ 'id' => $account['id'], 'email' => $email, 'name' => $name ];
$source = [ 'ip' => '127.0.0.1', 'agent' => 'Smoke/1.0 (Test)' ];
$give = static fn( array $client, array $who, string $purpose, string $project = '' ): array|string => ptAsk( $gate, static function( array &$a ) use ( $client, $who, $purpose, $project, $source ): array|string {

	$pdo = \Nino\Modules\Crm\Db::pdo( $a );
	$pdo->exec( 'BEGIN IMMEDIATE' );
	$kept = \Nino\Modules\CrmPortal\Consent::give( $a, $pdo, $client, $who, $purpose, $project, $source );
	$pdo->exec( is_array( $kept ) === true ? 'COMMIT' : 'ROLLBACK' );

	return $kept;
} );
$adaWho = $member( $adaAcc, 'ada@client.example', 'Ada' );
$project = ptProject( $gate, (int) $ga['id'] );
$given = $give( $ga, $adaWho, 'social', $project );
check( 'a package that asks for a consent keeps it in its own transaction: the record with the sentence of the purpose as it was shown, the purpose and the project - and no thing, the package that asked keeps which of its things it was given with',
	is_array( $given ) === true && $given['kind'] === 'consent' && $given['purpose'] === 'social' && $given['project'] === $project && $given['shown'] === 'I allow the use of the work for references.' && $given['thing'] === '' && $given['thing_id'] === ''
	&& $given['origin'] === 'crm-portal' && $given['member_id'] === $adaAcc['id'] && $given['parent'] === null
	&& array_map( static fn( array $row ): string => $row['source']. '/'. $row['kind'], ptRows( $gate, 'SELECT source, kind FROM logbook WHERE kind = \'consent-given\'' ) ) === [ 'crm-portal/consent-given' ] );
check( '...none where the owner has no sentence for the purpose - the portal offers no box then -, none for a purpose that is none, and a transaction that rolls back takes the record with it',
	$give( $ga, $adaWho, 'archive' ) === 'shown' && $give( $ga, $adaWho, 'other' ) === 'shown' && count( $records( 'consent' ) ) === 1 );
$consents = ptAsk( $gate, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Consent::of( $a, (int) $ga['id'] ) );
check( 'the consents of a client are listed with what became of them, and the one that holds for a project is found - one given for all projects holds for every project',
	count( $consents ) === 1 && $consents[0]['revoked'] === null && ptAsk( $gate, static fn( array &$a ): ?array => \Nino\Modules\CrmPortal\Consent::holding( $a, (int) $ga['id'], 'social', $project ) )['id'] === $given['id']
	&& ptAsk( $gate, static fn( array &$a ): ?array => \Nino\Modules\CrmPortal\Consent::holding( $a, (int) $ga['id'], 'social', 'P-0002' ) ) === null && ptAsk( $gate, static fn( array &$a ): ?array => \Nino\Modules\CrmPortal\Consent::holding( $a, (int) $ga['id'], 'archive', $project ) ) === null );

$figure = static fn( string $id ): mixed => ( array_column( ptAsk( $gate, static fn( array &$a ): array => \Nino\Modules\Crm\Projects::list( $a ) ), null, 'id' )[$id] ?? [] )['consent_social'] ?? 'missing';
$otherProject = ptProject( $gate, (int) $ga['id'], 'Without consent' );
ninoWarnings();
check( 'the rows of the project list carry the figure consent_social: true for the project the client agreed to, false for another project of the same client, and false for the project of a client who agreed to nothing',
	$figure( $project ) === true && $figure( $otherProject ) === false && $figure( ptProject( $gate, (int) $gb['id'] ) ) === false && ninoWarnings() === [] );

$revoke = static fn( array &$session, array $post, array $o = [] ): array => ptServe( $gate, $session, '/.crm/portal/consent/revoke', 'POST', $post, $o );
ptFresh( $gate );
$GLOBALS['ptMails'] = [];
check( 'the button that takes a consent back: a visitor and a member of no client are the 404 of a stranger, a post without the token the state expired, an id that is none, one of another client and one that is not a consent the state invalid - and nothing is kept',
	$revoke( $visitor, [ 'id' => (string) $given['id'] ] )[0] === 404 && $revoke( $looseSes, [ 'id' => (string) $given['id'] ] )[0] === 404 && $location( $revoke( $adaSes, [ 'id' => (string) $given['id'] ], [ 'token' => false ] ) ) === '/portal/my-data?state=expired&consent=1#crm-consents'
	&& $location( $revoke( $adaSes, [ 'id' => 'x' ] ) ) === '/portal/my-data?state=invalid&consent=1#crm-consents' && $location( $revoke( $bobSes, [ 'id' => (string) $given['id'] ] ) ) === '/portal/my-data?state=invalid&consent=1#crm-consents'
	&& $location( $revoke( $adaSes, [ 'id' => (string) $records()[0]['id'] ] ) ) === '/portal/my-data?state=invalid&consent=1#crm-consents' && $records( 'revocation' ) === [] && $GLOBALS['ptMails'] === [] );
$set( [ 'privacy_text' => $text. ' again' ] );
check( 'a client that has not taken note of the privacy text of now is sent to that page first, and the consent is not taken back', $location( $revoke( $adaSes, [ 'id' => (string) $given['id'] ] ) ) === '/portal/privacy' && $records( 'revocation' ) === [] );
$agree( $adaSes );
$taken = $revoke( $adaSes, [ 'id' => (string) $given['id'] ] );
$revocation = $records( 'revocation' );
check( 'a consent is taken back: the record of the revocation names it and holds what it held - the purpose, the project and the sentence -, with the account that took it back, the owner is mailed - once, to the contact address, with the reply to the account - and the answer is the state revoked',
	$location( $taken ) === '/portal/my-data?state=revoked&consent=1#crm-consents' && count( $revocation ) === 1 && (int) $revocation[0]['parent'] === $given['id'] && $revocation[0]['purpose'] === 'social' && $revocation[0]['project'] === $project && $revocation[0]['shown'] === $given['shown']
	&& $revocation[0]['member_id'] === $adaAcc['id'] && $revocation[0]['origin'] === 'crm-portal' && count( $ownerMails() ) === 1 && $ownerMails()[0]['replyTo'] === 'ada@client.example' && str_contains( (string) $ownerMails()[0]['body'], shippedWord( '/feature/crm-portal/mail-consent/purpose-social' ) ) === true
	&& ptAsk( $gate, static fn( array &$a ): string => \Nino\Mail::state( $a, 'crm-portal/revocation-'. $revocation[0]['id'] ) ) === \Nino\Mail::STATE_SENT );
check( '...a second press takes nothing back again, the consent no longer holds, and a revocation deletes nothing - the consent is still there beside it',
	$location( $revoke( $adaSes, [ 'id' => (string) $given['id'] ] ) ) === '/portal/my-data?state=invalid&consent=1#crm-consents' && count( $records( 'revocation' ) ) === 1 && count( $records( 'consent' ) ) === 1
	&& ptAsk( $gate, static fn( array &$a ): ?array => \Nino\Modules\CrmPortal\Consent::holding( $a, (int) $ga['id'], 'social', $project ) ) === null
	&& ptAsk( $gate, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Consent::of( $a, (int) $ga['id'] ) )[0]['revoked']['id'] === $revocation[0]['id'] );
check( 'a consent that was taken back does not mark its project: the figure is false', $figure( $project ) === false );
check( 'the evidence of the portal is read by the owner, newest first, with the text, the address and the browser - and by nobody without the permission of the CRM',
	array_column( ptBody( $gate, $gateOwner, 'crm-portal/records', [ 'id' => (string) $ga['id'] ] )['records'] ?? [], 'kind' ) === array_column( ptRows( $gate, 'SELECT kind FROM records WHERE client_id = :c ORDER BY id DESC', [ 'c' => $ga['id'] ] ), 'kind' ) && count( ptBody( $gate, $gateOwner, 'crm-portal/records', [ 'id' => (string) $ga['id'] ] )['records'] ) === 5 && ptBody( $gate, $gateOwner, 'crm-portal/records', [ 'id' => (string) $ga['id'] ] )['records'][0]['agent'] === 'Smoke/1.0 (Test)'
	&& ptAnswer( $gate, $gateSessions['plain@example.org'], 'crm-portal/records', [ 'id' => (string) $ga['id'] ] ) === '403 not_allowed' && ptAnswer( $gate, $gateOwner, 'crm-portal/records', [ 'id' => '99' ] ) === '404 crm_clients_unknown' );

// The message of the owner
$writeMessage = static fn( int $id, string $text ): array => ptBody( $gate, $gateOwner, 'crm-portal/message', [ 'id' => (string) $id, 'text' => $text ] );
check( 'the owner writes a message to a client: it is kept with the time it was written, an empty text takes it away, and a text that is too long, has a control character or is none is refused - the log line names the client and never the text',
	( $writeMessage( (int) $ga['id'], "Hello Ada\nsecond line" )['message']['text'] ?? '' ) === "Hello Ada\nsecond line" && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', (string) ( ptRows( $gate, 'SELECT written FROM portal_messages' )[0]['written'] ?? '' ) ) === 1
	&& ptAnswer( $gate, $gateOwner, 'crm-portal/message', [ 'id' => (string) $ga['id'], 'text' => str_repeat( 'm', 2001 ) ] ) === '400 crm_clients_long' && ptAnswer( $gate, $gateOwner, 'crm-portal/message', [ 'id' => (string) $ga['id'], 'text' => "a\x07" ] ) === '400 crm_clients_format'
	&& ptAnswer( $gate, $gateOwner, 'crm-portal/message', [ 'id' => (string) $ga['id'], 'text' => 5 ] ) === '400 crm_clients_format' && ptAnswer( $gate, $gateOwner, 'crm-portal/message', [ 'id' => '99', 'text' => 'x' ] ) === '404 crm_clients_unknown'
	&& ptAnswer( $gate, $gateSessions['plain@example.org'], 'crm-portal/message', [ 'id' => (string) $ga['id'], 'text' => 'x' ] ) === '403 not_allowed' );
$all = $set( [ 'portal_message' => 'To everybody' ] );
$stateAt = static fn(): string => ptAsk( $gate, static fn( array &$a ): string => \Nino\Modules\CrmPortal\Message::state( $a, 'message_at' ) );
$allAt = $stateAt();
check( 'the message to every client is a setting, and the time it was written is kept by the module when the text changes - an empty text takes both away, the same text again does not write the time anew',
	preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', $allAt ) === 1 && ( $set( [ 'portal_message' => 'To everybody' ] ) !== [] && $stateAt() === $allAt ) && ptAnswer( $gate, $gateOwner, 'crm/settings-save', [ 'portal_message' => str_repeat( 'm', 2001 ) ] ) === '400 crm_portal_message' );
$messagesOf = static fn( array $client ): array => ptAsk( $gate, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Message::current( $a, $client ) );
$current = $messagesOf( $ga );
check( 'a client reads two messages, the one to everybody first, each named by the sum of its text; a client with no message of its own reads the one to everybody alone',
	array_column( $current, 'text' ) === [ 'To everybody', "Hello Ada\nsecond line" ] && array_column( $current, 'sha256' ) === [ hash( 'sha256', 'To everybody' ), hash( 'sha256', "Hello Ada\nsecond line" ) ] && array_column( $messagesOf( $gb ), 'text' ) === [ 'To everybody' ] );
$dismiss = static fn( array &$session, array $post, array $o = [] ): array => ptServe( $gate, $session, '/.crm/portal/message/dismiss', 'POST', $post, $o );
$dismissed = static fn( string $member ): array => array_column( ptRows( $gate, 'SELECT sha256 FROM portal_dismissals WHERE member_id = :m ORDER BY sha256', [ 'm' => $member ] ), 'sha256' );
$agree( $adaSes );
$agree( $bobSes );
check( 'a member puts a message away for itself: a visitor and a member of no client get the 404, the token the state expired, a sum that is no message of the member now - one of a message of another client among them - keeps no row, and the page it stood on is the answer',
	$dismiss( $visitor, [ 'sha256' => $current[0]['sha256'] ] )[0] === 404 && $dismiss( $looseSes, [ 'sha256' => $current[0]['sha256'] ] )[0] === 404 && $location( $dismiss( $adaSes, [ 'sha256' => $current[0]['sha256'], 'next' => '/portal/projects' ], [ 'token' => false ] ) ) === '/portal/projects?state=message-expired'
	&& $location( $dismiss( $adaSes, [ 'sha256' => str_repeat( 'f', 64 ) ] ) ) === '/portal' && $location( $dismiss( $bobSes, [ 'sha256' => $current[1]['sha256'] ] ) ) === '/portal' && $dismissed( $adaAcc['id'] ) === [] && $dismissed( $bobAcc['id'] ) === [] );
$dismiss( $adaSes, [ 'sha256' => $current[0]['sha256'], 'next' => '/portal/projects?x=1#top' ] );
$dismiss( $adaSes, [ 'sha256' => $current[0]['sha256'] ] );
check( 'the sum of a message that is there is kept once - twice is one row - for the member alone, and nobody else sees a trace of it', $dismissed( $adaAcc['id'] ) === [ $current[0]['sha256'] ] && $dismissed( $bobAcc['id'] ) === [] && $location( $dismiss( $adaSes, [ 'sha256' => $current[0]['sha256'], 'next' => '/portal/projects?x=1#top' ] ) ) === '/portal/projects?x=1#top'
	&& ptAsk( $gate, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Message::dismissed( $a, $adaAcc['id'] ) ) === [ $current[0]['sha256'] ] );


echo "\nThe report of a problem\n";
$agree( $adaSes );
$agree( $bobSes );

$clean = static fn( mixed $posted ): ?string => \Nino\Modules\CrmPortal\Problem::clean( $posted );
check( 'the text of a report is trimmed, ten to two thousand characters of valid UTF-8, with its line breaks and a tab made a blank - and nothing else that is no text: a control character, a separator of lines, a mark of direction, bytes that are no UTF-8, a number, a list',
	$clean( "  The page \r\n\tstays empty  " ) === "The page \n stays empty" && $clean( str_repeat( 'x', 10 ) ) === str_repeat( 'x', 10 ) && $clean( str_repeat( 'x', 2000 ) ) === str_repeat( 'x', 2000 ) && $clean( str_repeat( 'x', 9 ) ) === null && $clean( str_repeat( 'x', 2001 ) ) === null
	&& $clean( "The page\x07 is empty" ) === null && $clean( "The page\u{2028} is empty" ) === null && $clean( "The page\u{202E} is empty" ) === null && $clean( "The page \xFF is empty" ) === null && $clean( 12345678901 ) === null && $clean( [ 'The page is empty' ] ) === null && $clean( null ) === null
	&& $clean( "The page\u{200D} is empty" ) !== null );

ptFresh( $gate );
$GLOBALS['ptMails'] = [];
ninoWarnings();
$report = static fn( array &$session, array $post, array $o = [] ): array => ptServe( $gate, $session, '/.crm/portal/problem', 'POST', $post, $o );
$problems = static fn(): array => ptRows( $gate, 'SELECT * FROM portal_problems ORDER BY id' );
check( 'the form of a report is a post for a member of a client: a visitor and a member of no client are the 404 of a stranger, a post without the token is the redirect to the page with the state problem-expired, a text that is none the state problem-invalid - nothing is kept, nobody is mailed',
	$report( $visitor, [ 'text' => 'The page stays empty' ] )[0] === 404 && $report( $looseSes, [ 'text' => 'The page stays empty' ] )[0] === 404 && $location( $report( $adaSes, [ 'text' => 'The page stays empty', 'page' => '/portal/projects' ], [ 'token' => false ] ) ) === '/portal/projects?state=problem-expired'
	&& $location( $report( $adaSes, [ 'text' => 'short', 'page' => '/portal/projects' ] ) ) === '/portal/projects?state=problem-invalid' && $problems() === [] && $GLOBALS['ptMails'] === [] );
$sentAnswer = $report( $adaSes, [ 'text' => "The list of <b>projects</b> [[/x]]\nstays empty", 'page' => '/portal/projects?x=1&state=sent&language=saved#top' ] );
$rows = $problems();
check( 'a report is kept as it was written - the client and the account the session says, never the post -, the page without the parts a page says once, the browser on one line and the time, the answer is the state problem-sent on the page it was written on, and the line of the logbook says so',
	$location( $sentAnswer ) === '/portal/projects?x=1&state=problem-sent#top' && count( $rows ) === 1 && (int) $rows[0]['client_id'] === (int) $ga['id'] && $rows[0]['member_id'] === $adaAcc['id'] && $rows[0]['text'] === "The list of <b>projects</b> [[/x]]\nstays empty"
	&& $rows[0]['page'] === '/portal/projects?x=1' && $rows[0]['agent'] === 'Smoke/1.0 (Test)' && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', (string) $rows[0]['created'] ) === 1
	&& array_map( static fn( array $row ): string => $row['source']. '/'. $row['kind']. '/'. $row['ref']. '/'. $row['by'], ptRows( $gate, 'SELECT source, kind, ref, by FROM logbook WHERE kind = \'problem-reported\'' ) ) === [ 'crm-portal/problem-reported/'. $rows[0]['id']. '/ada@client.example' ] );
$mail = $ownerMails()[0] ?? [];
check( 'the owner is mailed once, to the contact address with the reply to the account: the text as text with its line breaks as breaks and its brackets as they are, the client, the page as a link, the browser, the button to the card of the client - and the mail is the one of the key of the report in the outbox',
	count( $ownerMails() ) === 1 && $mail['replyTo'] === 'ada@client.example' && str_contains( (string) $mail['subject'], 'K-0001' ) === true && str_contains( (string) $mail['body'], 'The list of &lt;b&gt;projects&lt;/b&gt; [[/x]]<br>stays empty' ) === true && str_contains( (string) $mail['body'], 'Smoke/1.0 (Test)' ) === true
	&& str_contains( (string) $mail['body'], 'https://example.org/portal/projects?x=1' ) === true && str_contains( (string) $mail['body'], 'https://example.org/crm#client-'. $ga['id'] ) === true && str_contains( (string) $mail['body'], '<b>projects</b>' ) === false
	&& ptAsk( $gate, static fn( array &$a ): string => \Nino\Mail::state( $a, 'crm-portal/problem-'. $rows[0]['id'] ) ) === \Nino\Mail::STATE_SENT );
check( 'an account may report five problems an hour: the sixth is the state problem-limit and keeps nothing, and the cap is for the account and not the client - another account of the client reports', ( function() use ( $gate, &$adaSes, $report, $problems, $location ): bool {
	for( $at = 2; $at <= 5; $at++ )
		$report( $adaSes, [ 'text' => 'Another problem of mine '. $at ] );
	$sixth = $report( $adaSes, [ 'text' => 'Another problem of mine 6', 'page' => '/portal' ] );
	return count( $problems() ) === 5 && $location( $sixth ) === '/portal?state=problem-limit';
} )() );
ptAsk( $gate, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE portal_problems SET created = :old', [ 'old' => gmdate( 'Y-m-d\\TH:i:s\\Z', time() - 3601 ) ] ) );
check( '...and an hour later it may report again', $location( $report( $adaSes, [ 'text' => 'Reported an hour later', 'page' => '/portal' ] ) ) === '/portal?state=problem-sent' && count( $problems() ) === 6 );

$set( [ 'bug_report' => 'data' ] );
$beforeData = count( $problems() );
check( 'the setting says where problems are reported: in the data of the client alone the form still posts, and off the route is the 404 of a stranger for everybody, with nothing kept; a value that is none is refused',
	$location( $report( $bobSes, [ 'text' => 'Reported from the data page' ] ) ) === '/portal?state=problem-sent' && count( $problems() ) === $beforeData + 1 && ptAnswer( $gate, $gateOwner, 'crm/settings-save', [ 'bug_report' => 'always' ] ) === '400 crm_portal_bug_report'
	&& $set( [ 'bug_report' => 'off' ] ) !== [] && $report( $bobSes, [ 'text' => 'Reported while it is off' ] )[0] === 404 && count( $problems() ) === $beforeData + 1 );
$set( [ 'bug_report' => 'nav' ] );

check( 'a mail whose word the project lacks is not sent: the report is kept all the same, the client is told it is there, and a warning names the word',
	( function() use ( $gate, $adaSes, $report, $problems ): bool {
		ptAsk( $gate, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE portal_problems SET created = :old', [ 'old' => gmdate( 'Y-m-d\\TH:i:s\\Z', time() - 7200 ) ] ) );
		$kept = [];

		// The word is out of the text of every language, or the kernel shows the one the other language has
		foreach( [ 'de_DE', 'en_US' ] as $locale ) {
			$path = $GLOBALS['ptSandboxes'][1]. '/private/text/'. $locale. '.php';
			$kept[$path] = (array) include $path;
			$mine = $kept[$path];
			unset( $mine['[[/feature/crm-portal/mail-problem/title]]'] );
			file_put_contents( $path, '<?php return '. var_export( $mine, true ). ';' );
		}

		ninoWarnings();
		$before = count( $problems() );
		$answer = $report( $adaSes, [ 'text' => 'The mail has no title word', 'page' => '/portal' ] );
		$warned = ninoWarnings();

		foreach( $kept as $path => $words )
			file_put_contents( $path, '<?php return '. var_export( $words, true ). ';' );

		return count( $problems() ) === $before + 1 && ( $answer[1]['Location'] ?? '' ) === '/portal?state=problem-sent' && count( array_filter( $warned, static fn( string $warning ): bool => str_contains( $warning, 'mail-problem/title' ) === true && str_contains( $warning, 'was not sent' ) === true ) ) === 1;
	} )() );


echo "\nThe language of an account, the welcome and what a member of the portal is to the kernel\n";
$agree( $adaSes );
$agree( $bobSes );

$language = static fn( array &$session, array $post, array $o = [] ): array => ptServe( $gate, $session, '/.crm/portal/language', 'POST', $post, $o );
check( 'the form of the language: a visitor and a member of no client are the 404 of a stranger, a post without the token is the redirect with language=expired, a language that is none of the site\'s - markup, a list, nothing, a language the site has not - is the 400 and writes nothing',
	$language( $visitor, [ 'locale' => 'en_US' ] )[0] === 404 && $language( $looseSes, [ 'locale' => 'en_US' ] )[0] === 404 && $location( $language( $adaSes, [ 'locale' => 'en_US' ], [ 'token' => false ] ) ) === '/portal/my-data?language=expired#crm-language'
	&& $language( $adaSes, [ 'locale' => '<b>en_US</b>' ] )[0] === 400 && $language( $adaSes, [ 'locale' => [ 'en_US' ] ] )[0] === 400 && $language( $adaSes, [] )[0] === 400 && $language( $adaSes, [ 'locale' => 'fr_FR' ] )[0] === 400
	&& ptRows( $gate, 'SELECT locale FROM client_accounts WHERE locale != \'\'' ) === [] );
$saved = $language( $adaSes, [ 'locale' => 'en_US' ] );
check( 'a language that is the site\'s is kept for the account that posted - the answer is the block with language=saved - and for no other account', $location( $saved ) === '/portal/my-data?language=saved#crm-language'
	&& array_column( ptRows( $gate, 'SELECT member_id FROM client_accounts WHERE locale = \'en_US\'' ), 'member_id' ) === [ $adaAcc['id'] ] );
$english = ptServe( $gate, $adaSes, '/portal/projects' );
$german = ptServe( $gate, $bobSes, '/portal/projects' );
check( 'every page of the portal and every answer of its routes is in the language of the account that is signed in - and the pages of the member whose account chose none stay in the one of the request; the language is never written into the session',
	\Nino\Locales::getCurrentLocale( $english[3] ) === 'en_US' && \Nino\Locales::getCurrentLocale( $german[3] ) === 'de_DE' && ptServe( $gate, $adaSes, '/.crm/portal/message/dismiss', 'POST', [ 'sha256' => 'x' ] )[0] === 303
	&& ( ptAsk( $gate, static fn( array &$a ): ?string => \Nino\Runtime::getSessionValue( $a, './nino/locales/current' ), $adaSes ) ?? 'de_DE' ) === 'de_DE' );
check( 'the mail to an account is written in its language: Members asks the portal, and the account that chose none is asked for nothing',
	ptAsk( $gate, static fn( array &$a ): string => \Nino\Modules\Members::mailLocale( $a, $adaAcc['id'] ) ) === 'en_US' && ptAsk( $gate, static fn( array &$a ): string => \Nino\Modules\Members::mailLocale( $a, $bobAcc['id'] ) ) === ''
	&& ptAsk( $gate, static fn( array &$a ): string => \Nino\Modules\CrmPortal\Language::of( $a, $loose ) ) === '' && ptAsk( $gate, static function( array &$a ) use ( $ada, $loose ): array {
		$answered = [];
		$set = \Nino\Modules\CrmPortal\Language::set( $a, $answered, (int) $ada['id'], $loose, 'en_US' );

		return [ $set, $answered['/nino/http/response']['statusCode'] ?? 0 ];
	} ) === [ null, 404 ] );

// The welcome
$due = static fn( string $member ): bool => ptAsk( $gate, static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Welcome::due( $a, $member ) );
$fresh = ptClient( $gate, [ 'company' => 'Carla AG' ] );
[ $carlaAcc, $carlaSes ] = ptMember( $gate, $fresh, 'carla@client.example', 'Carla' );
check( 'the welcome is due for an account on its first sign-in that has not closed it - and not once it signed in a second time, nor for a member that no client holds', $due( $carlaAcc['id'] ) === true && $due( $bobAcc['id'] ) === true && ptAsk( $gate, static function( array &$a ) use ( $bobAcc ): bool { \Nino\Modules\CrmPortal\Accounts::visit( $a, $bobAcc['id'] ); return true; } ) === true && $due( $bobAcc['id'] ) === false && $due( $loose ) === false );
$welcome = static fn( array &$session, array $post, array $o = [] ): array => ptServe( $gate, $session, '/.crm/portal/welcome', 'POST', $post, $o );
$agree( $carlaSes );
check( 'the buttons of the lightbox post to the portal: a visitor and a member of no client get the 404, a post without the token the state expired and keeps nothing, and the time the member closed it is kept for that member alone, once',
	$welcome( $visitor, [] )[0] === 404 && $welcome( $looseSes, [] )[0] === 404 && $location( $welcome( $carlaSes, [ 'page' => '/portal/projects' ], [ 'token' => false ] ) ) === '/portal/projects?state=expired' && $due( $carlaAcc['id'] ) === true
	&& $location( $welcome( $carlaSes, [ 'page' => '/portal/projects' ] ) ) === '/portal/projects' && $due( $carlaAcc['id'] ) === false && ( function() use ( $gate, $carlaAcc, $welcome, &$carlaSes ): bool {
		$first = (string) ptRows( $gate, 'SELECT welcomed FROM client_accounts WHERE member_id = :m', [ 'm' => $carlaAcc['id'] ] )[0]['welcomed'];
		ptAsk( $gate, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE client_accounts SET welcomed = :w WHERE member_id = :m', [ 'w' => '2020-01-01T00:00:00Z', 'm' => $carlaAcc['id'] ] ) );
		$welcome( $carlaSes, [] );
		return preg_match( '/^\d{4}-\d{2}-\d{2}T/', $first ) === 1 && (string) ptRows( $gate, 'SELECT welcomed FROM client_accounts WHERE member_id = :m', [ 'm' => $carlaAcc['id'] ] )[0]['welcomed'] === '2020-01-01T00:00:00Z' && ptRows( $gate, 'SELECT member_id FROM client_accounts WHERE welcomed != \'\' AND member_id != :m', [ 'm' => $carlaAcc['id'] ] ) === [];
	} )() );
$again = ptClient( $gate, [ 'company' => 'Dora AG' ] );
$set( [ 'welcome' => '0' ] );
[ $doraAcc ] = ptMember( $gate, $again, 'dora@client.example', 'Dora' );
check( 'the owner switches the lightbox off in the settings, and it is due for nobody: the switch is a flag, and anything else is refused', $due( $doraAcc['id'] ) === false && ptAnswer( $gate, $gateOwner, 'crm/settings-save', [ 'welcome' => 'yes' ] ) === '400 crm_setting' );
$set( [ 'welcome' => '1' ] );
check( '...and on again it is due for the account that never saw it', $due( $doraAcc['id'] ) === true );

$uid = array_key_first( $adaSes );
$merged = [ $uid => array_replace( (array) $adaSes[$uid], (array) $gateOwner[$uid] ) ];
$mailOf = static function( array $session, string $kind ) use ( $gate ): array {

	return ptAsk( $gate, static function( array &$a ) use ( $kind ): array {

		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_SERVER['REMOTE_ADDR'] = '10.9.8.7';
		ninoCounterSet( $a, 'ratelimit', [] );
		$id = \Nino\Mail::queue( $a, [ 'to' => 'someone@example.org', 'subject' => 'Probe', 'body' => '<p>Probe</p>', 'replyTo' => '' ], $kind, 'crm-portal/probe-'. $kind. '-'. bin2hex( random_bytes( 4 ) ) );
		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

		return [ $id, \Nino\Mail::queueRefused( $a ), \Nino\Auth::getCurrentUser( $a ) !== false ];
	}, $session );
};
[ $ownerId, $ownerWhy, $workbench ] = $mailOf( $adaSes, \Nino\Mail::OWNER );
[ $clientId, $clientWhy ] = $mailOf( $adaSes, \Nino\Mail::CLIENT );
check( 'a member of the portal who is signed in is no account of the workbench: the kernel does not know it - Auth::getCurrentUser() is false - so what the member sets off is a visitor\'s request, and the outbox takes its mail as CLIENT and refuses it as OWNER (queueRefused says session)',
	$workbench === false && $ownerId === '' && $ownerWhy === 'session' && preg_match( '/^[0-9a-f]{16}$/D', $clientId ) === 1 && $clientWhy === '' );
[ $ownerBoth, , $workbenchBoth ] = $mailOf( $merged, \Nino\Mail::OWNER );
check( '...while the owner, signed in to the workbench in the same browser, is the one the kernel knows: the same request with both sessions takes an OWNER mail - the mails the owner sets off at clients are OWNER, the ones the client sets off in the portal are CLIENT', $workbenchBoth === true && preg_match( '/^[0-9a-f]{16}$/D', $ownerBoth ) === 1 );
check( 'a signed-in member as the actor of the portal does not make a signed-in owner: the logbook names the account of the member in the entries the portal writes, and "system" is for what no account did',
	ptAsk( $gate, static fn( array &$a ): string => \Nino\Modules\Crm\Logbook::who( $a ), $adaSes ) === 'system' && ptAsk( $gate, static fn( array &$a ): string => \Nino\Modules\Crm\Logbook::who( $a ), $merged ) === 'members@example.org' );

// The mails of a client count against the cap of its own address, and the key of a mail is its own
ptFresh( $gate );
$GLOBALS['ptMails'] = [];
$capped = [ '/nino/mail/cap' => 2 ];
ptAsk( $gate, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE portal_problems SET created = :old', [ 'old' => gmdate( 'Y-m-d\\TH:i:s\\Z', time() - 7200 ) ] ) );
$before = count( $problems() );
foreach( [ 'First report of the three', 'Second report of the three', 'Third report of the three' ] as $line )
	ptServe( $gate, $adaSes, '/.crm/portal/problem', 'POST', [ 'text' => $line ], [ 'set' => $capped ] );
ninoWarnings();
ptServe( $gate, $bobSes, '/.crm/portal/problem', 'POST', [ 'text' => 'A report from another address' ], [ 'set' => $capped, 'ip' => '10.0.0.5' ] );
check( 'the mails a client sets off count against the cap of mails of its own address, never the cap of the whole site: with a cap of two the third report of an address is kept and told as sent, but its mail is refused - and the report of another address goes out',
	count( $problems() ) === $before + 4 && count( $ownerMails() ) === 3 && str_contains( (string) $ownerMails()[2]['body'], 'A report from another address' ) === true );


echo "\nThe host of the portal\n";
$agree( $adaSes );
$agree( $bobSes );

$hostBefore = ptAnswer( $gate, $gateOwner, 'crm/settings-save', [ 'portal_host' => 'example.org' ] );
check( 'a portal host is a name other than the website\'s own, the CRM\'s and the app\'s: the name of the website, a name with a scheme, a path or a port, and an address of numbers are refused with the code of the setting',
	$hostBefore === '400 crm_portal_host' && ptAnswer( $gate, $gateOwner, 'crm/settings-save', [ 'portal_host' => 'https://portal.example.org' ] ) === '400 crm_portal_host' && ptAnswer( $gate, $gateOwner, 'crm/settings-save', [ 'portal_host' => 'portal.example.org:8443' ] ) === '400 crm_portal_host'
	&& ptAnswer( $gate, $gateOwner, 'crm/settings-save', [ 'portal_host' => '127.0.0.1' ] ) === '400 crm_portal_host' && in_array( ptAnswer( $gate, $gateOwner, 'crm/settings-save', [ 'portal_host' => 'portal.example.org', 'crm_host' => 'portal.example.org' ] ), [ '400 crm_portal_host', '400 crm_crm_host' ], true ) === true );
check( '...and while a page of the portal lies outside the base the host maps, the host is refused with a code that says so, and the line of the status shows it once the host is set',
	( function() use ( $gate, $gateOwner, $statusOf ): bool {
		ptRoutes( $gate, [ '/portal/my-data' => '/my-data-outside' ] );
		$refused = ptAnswer( $gate, $gateOwner, 'crm/settings-save', [ 'portal_host' => 'portal.example.org' ] ) === '409 crm_portal_host_outside' && ptAsk( $gate, static fn( array &$a ): string => \Nino\Modules\Crm\Settings::get( $a, 'portal_host' ) ) === '';
		ptRoutes( $gate );

		return $refused === true && ptAsk( $gate, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Host::outside( $a ) ) === [] && ptAnswer( $gate, $gateOwner, 'crm/settings-save', [ 'portal_host' => 'portal.example.org' ] ) === '200 -'
			&& $statusOf( $gate, $gateOwner, 'portal-host' ) === 'ok';
	} )() );

$ownerSession = $gateOwner;
$hostGet = static function( array $session, string $host, string $uri, string $method = 'GET', array $o = [] ) use ( $gate ): array {
	$s = $session;
	return ptServe( $gate, $s, $uri, $method, [], [ 'host' => $host, 'output' => true ] + $o );
};
$portalHost = 'portal.example.org';
$siteHost = 'example.org';
check( 'on the portal host / is the start page and /projects the page below it: the client reads them where the site would have them at /portal and /portal/projects, and every answer of the host is marked noindex',
	$hostGet( $adaSes, $portalHost, '/' )[0] === 200 && $hostGet( $adaSes, $portalHost, '/projects' )[0] === 200 && $hostGet( $adaSes, $portalHost, '/portal/projects' )[0] === 200 && $hostGet( $adaSes, $portalHost, '/projects' )[1]['X-Robots-Tag'] === 'noindex, nofollow'
	&& $hostGet( $visitor, $portalHost, '/' )[0] === 401 && ( $hostGet( $visitor, $portalHost, '/' )[1]['X-Robots-Tag'] ?? '' ) === 'noindex, nofollow' && $hostGet( $adaSes, $siteHost, '/portal/projects' )[0] === 301 );
check( 'a redirect of the gate is the address on the host: the Location below the base is turned into the path of the host - the page the client wanted stays a page of the pages in its next, which is checked against the base',
	( function() use ( $hostGet, $adaSes, $portalHost, $set, $text, $location, $agree ): bool {
		$set( [ 'privacy_text' => $text. ' on the host' ] );
		$answer = $hostGet( $adaSes, $portalHost, '/projects?x=1' );
		$ok = $answer[0] === 303 && $location( $answer ) === '/privacy?next=%2Fportal%2Fprojects%3Fx%3D1' && $location( $hostGet( $adaSes, $portalHost, '/' ) ) === '/privacy';
		$agree( $adaSes, [], [ 'host' => $portalHost ] );

		return $ok;
	} )() );
check( 'the places of the owner are not on the portal host: the CRM, the workbench and the sign-in of the kernel - in any spelling a web server would read as one of them - answer 404 for any method, as a text in no cache that names nothing of the site',
	( function() use ( $hostGet, $ownerSession, $portalHost ): bool {
		foreach( [ '/crm', '/crm/', '/crm/api', '/crm/todo', '/_admin', '/_admin/', '/_admin/x', '/CRM', '/%63rm', '//crm', '/./crm', '/portal/../crm', '/crm/../crm/api', '/.nino/login', '/.NINO', '/_admin%2fx', '/_ADMIN' ] as $uri )
			foreach( [ 'GET', 'POST' ] as $method ) {
				$answer = $hostGet( $ownerSession, $portalHost, $uri, $method );

				if( $answer[0] !== 404 || ( $answer[1]['Cache-Control'] ?? '' ) !== 'no-store' || $answer[2] !== 'Not Found' || isset( $answer[1]['Location'] ) === true )
					return false;
			}

		return true;
	} )() );

check( 'on the host of the website a GET of a page of the portal is answered 301 with the address on the portal host, the query kept; a post is not moved, and the link of the sign-in to a member of the website stays where it is - the portal moves what is a client\'s only',
	( function() use ( $hostGet, $adaSes, $siteHost, $portalHost, $location ): bool {
		$moved = $hostGet( $adaSes, $siteHost, '/portal/projects?x=1&y=%20z' );
		$login = $hostGet( [], $siteHost, '/.members/login?t=abc' );

		return $moved[0] === 301 && $location( $moved ) === 'https://'. $portalHost. '/projects?x=1&y=%20z' && $hostGet( $adaSes, $siteHost, '/portal' )[0] === 301 && $location( $hostGet( $adaSes, $siteHost, '/portal' ) ) === 'https://'. $portalHost. '/'
			&& $login[0] !== 301 && isset( $login[1]['Location'] ) === false && $hostGet( $adaSes, $siteHost, '/portal/projects', 'POST' )[0] !== 301 && $hostGet( $adaSes, $siteHost, '/' )[0] !== 301;
	} )() );
check( 'a request of another name is neither the portal\'s nor the website\'s: nothing is moved or mapped, and one that names no host at all fails closed for the places of the portal - 404 for the pages, the sign-in, the routes of the forms and the paths a package entered',
	$hostGet( $adaSes, 'other.example.net', '/portal/projects' )[0] === 200 && ( $hostGet( $adaSes, 'other.example.net', '/portal/projects' )[1]['X-Robots-Tag'] ?? '' ) === '' && $hostGet( $adaSes, '', '/portal' )[0] === 404 && $hostGet( $adaSes, '', '/.members/login' )[0] === 404
	&& $hostGet( $adaSes, '', '/.crm/portal/privacy', 'POST' )[0] === 404 && $hostGet( $adaSes, '', '/.files/x' )[0] === 404 && $hostGet( $adaSes, '', '/portal/projects' )[0] === 404 );
check( 'the robots file of the host disallows everything - on the portal host, and only there - and the gate of Members lets it through',
	( function() use ( $hostGet, $visitor, $portalHost, $siteHost ): bool {
		$robots = $hostGet( $visitor, $portalHost, '/robots.txt' );

		return $robots[0] === 200 && $robots[2] === "User-agent: *\nDisallow: /\n" && $hostGet( $visitor, $siteHost, '/portal/robots.txt' )[0] !== 200 && $hostGet( $visitor, 'other.example.net', '/portal/robots.txt' )[0] === 404 && ( $robots[1]['X-Robots-Tag'] ?? '' ) === 'noindex, nofollow';
	} )() );
check( 'the absolute address of a path the portal owns is the portal host\'s, whoever asks and wherever the request came to: the base and below it, the routes of the forms and what a package entered with Slots::owned() - and the sign-in only for a link the portal makes for a client: the sign-in of the website\'s members, the CRM, the workbench and the site itself stay where they are',
	( function() use ( $gate, $portalHost ): bool {
		$urls = ptAsk( $gate, static fn( array &$a ): array => array_map( static fn( string $path ): string => \Nino\Html::absoluteUrl( $a, $path ), [ '/portal', '/portal/projects?x=1', '/.members/login', '/.crm/portal/privacy', '/.files/doc.pdf', '/.review/x', '/portalx', '/crm', '/_admin', '/about', '' ] ) );

		$forClient = ptAsk( $gate, static function( array &$a ): string {

			$a[\Nino\Modules\CrmPortal\Host::LINK] = true;

			return \Nino\Html::absoluteUrl( $a, '/.members/login?t=x' );
		} );

		return array_slice( $urls, 0, 2 ) === [ 'https://'. $portalHost. '/', 'https://'. $portalHost. '/projects?x=1' ] && $urls[2] === 'https://example.org/.members/login' && $forClient === 'https://'. $portalHost. '/.members/login?t=x'
			&& array_slice( $urls, 3, 3 ) === [ 'https://'. $portalHost. '/.crm/portal/privacy', 'https://'. $portalHost. '/.files/doc.pdf', 'https://'. $portalHost. '/.review/x' ]
			&& array_slice( $urls, 6 ) === [ 'https://example.org/portalx', 'https://example.org/crm', 'https://example.org/_admin', 'https://example.org/about', 'https://example.org' ];
	} )() );
check( 'the two listeners of the request - the core\'s, which keeps the places of the owner, and the portal\'s - decide the same in either order: the same status and Location for the same requests',
	( function() use ( $gate, $adaSes, $ownerSession, $portalHost ): bool {
		$requests = [ [ $adaSes, '/' ], [ $adaSes, '/projects' ], [ $ownerSession, '/crm' ], [ $ownerSession, '/_admin' ], [ $ownerSession, '/crm/api' ], [ $adaSes, '/portal/projects' ] ];
		$answers = [];

		foreach( [ false, true ] as $reversed )
			foreach( $requests as [ $session, $uri ] ) {
				$s = $session;
				$hook = static function( array &$a ) use ( $reversed ): void {

					if( $reversed === true )
						$a['./nino/callbacks']['/nino/http/request'][5] = array_reverse( $a['./nino/callbacks']['/nino/http/request'][5] );
				};
				$answer = ptServe( $gate, $s, $uri, 'GET', [], [ 'host' => $portalHost, 'hook' => $hook, 'output' => true ] );
				$answers[(int) $reversed][] = [ $answer[0], (string) ( $answer[1]['Location'] ?? '' ) ];
			}

		return $answers[0] === $answers[1] && $answers[0][0][0] === 200 && $answers[0][2][0] === 404 && $answers[0][3][0] === 404;
	} )() );
check( 'with a CRM host set the owner\'s places answer there and nowhere else, and the portal host is neither: the CRM host does not answer the pages of the portal, the portal host does not answer the CRM',
	( function() use ( $gate, $gateOwner, $adaSes, $portalHost ): bool {
		ptBody( $gate, $gateOwner, 'crm/settings-save', [ 'crm_host' => 'crm.example.org' ] );
		$ok = ptServe( $gate, $adaSes, '/portal/projects', 'GET', [], [ 'host' => 'crm.example.org' ] )[0] === 404 && ptServe( $gate, $adaSes, '/projects', 'GET', [], [ 'host' => $portalHost ] )[0] === 200
			&& ptServe( $gate, $gateOwner, '/crm', 'GET', [], [ 'host' => $portalHost ] )[0] === 404 && ptServe( $gate, $gateOwner, '/crm', 'GET', [], [ 'host' => 'crm.example.org' ] )[0] !== 404;
		ptBody( $gate, $gateOwner, 'crm/settings-save', [ 'crm_host' => '' ], [ 'host' => 'crm.example.org' ] );

		return $ok && ptAsk( $gate, static fn( array &$a ): string => \Nino\Modules\Crm\Settings::get( $a, 'crm_host' ) ) === '';
	} )() );
check( 'the line portal-host of the status says that a page of the portal lies outside the base once the host is set and a page was moved - and is ok again when it is back',
	( function() use ( $gate, $gateOwner, $statusOf ): bool {
		ptRoutes( $gate, [ '/portal/my-data' => '/my-data-outside' ] );
		$error = $statusOf( $gate, $gateOwner, 'portal-host' );
		ptRoutes( $gate );

		return $error === 'error' && $statusOf( $gate, $gateOwner, 'portal-host' ) === 'ok';
	} )() );
ptBody( $gate, $gateOwner, 'crm/settings-save', [ 'portal_host' => '' ] );
check( 'with no portal host nothing is mapped, moved or marked: the pages are where the site has them and carry no noindex', $hostGet( $adaSes, $siteHost, '/portal/projects' )[0] === 200 && ( $hostGet( $adaSes, $siteHost, '/portal/projects' )[1]['X-Robots-Tag'] ?? '' ) === ''
	&& $hostGet( $adaSes, $portalHost, '/projects' )[0] !== 200 && $hostGet( $adaSes, $portalHost, '/portal/robots.txt' )[0] === 404 );

echo "\nThe deletion of a client and the test phase\n";

[ $er, $erSessions ] = ptWorld( 'portal-erase' );
$admin = $erSessions['admin@example.org'];
ptAnswer( $er, $admin, 'crm/setup', [ 'key' => 'portal-members' ] );
$xc = ptClient( $er, [ 'company' => 'Xena Ltd' ] );
$yc = ptClient( $er, [ 'company' => 'Yuri Ltd' ] );
[ $xOne, $xOneSes ] = ptMember( $er, $xc, 'x.one@client.example', 'X One' );
[ $xTwo ] = ptMember( $er, $xc, 'x.two@client.example', 'X Two', false );
[ $yOne, $yOneSes ] = ptMember( $er, $yc, 'y.one@client.example', 'Y One' );
$stray = ptAsk( $er, static fn( array &$a ): string => (string) \Nino\Modules\Members::add( $a, 'x.stray@client.example', 'X Stray', 'k-0001' )['id'] );
$club = ptAsk( $er, static fn( array &$a ): string => (string) \Nino\Modules\Members::add( $a, 'club@client.example', 'Club', 'club' )['id'] );
$year = ptAsk( $er, static fn( array &$a ): string => (string) \Nino\Modules\Members::add( $a, 'year@client.example', 'Year', 'K 2024' )['id'] );
$note = static function( array $client, array $member, string $text ) use ( $er ): void {
	ptAsk( $er, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO portal_dismissals ( member_id, sha256, at ) VALUES ( :m, :s, :t )', [ 'm' => $member['id'], 's' => hash( 'sha256', $text ), 't' => '2026-01-01T00:00:00Z' ] ) );
};
$note( $xc, $xOne, 'one' );
$note( $yc, $yOne, 'two' );
ptBody( $er, $erSessions['crm@example.org'], 'crm-portal/message', [ 'id' => (string) $xc['id'], 'text' => 'Message for Xena' ] );
ptBody( $er, $erSessions['crm@example.org'], 'crm-portal/message', [ 'id' => (string) $yc['id'], 'text' => 'Message for Yuri' ] );
ptServe( $er, $xOneSes, '/.crm/portal/problem', 'POST', [ 'text' => 'Xena reports a problem of hers' ] );
ptFresh( $er );
ptServe( $er, $yOneSes, '/.crm/portal/problem', 'POST', [ 'text' => 'Yuri reports a problem of his' ] );
ptAsk( $er, static function( array &$a ) use ( $xc, $xOne ): void {
	$pdo = \Nino\Modules\Crm\Db::pdo( $a );
	\Nino\Modules\Crm\Settings::set( $a, 'privacy_text', 'The text of Xena' );
	\Nino\Modules\Crm\Records::add( $a, [ 'kind' => 'privacy', 'origin' => 'crm-portal', 'source' => 'crm-portal', 'client_id' => (int) $xc['id'], 'member' => [ 'id' => $xOne['id'], 'email' => 'x.one@client.example', 'name' => 'X One' ], 'shown' => 'The text of Xena' ] );
} );
$mine = static fn( string $table, string $column, int $client ): int => (int) ptRows( $er, 'SELECT COUNT(*) AS n FROM '. $table. ' WHERE '. $column. ' = :c', [ 'c' => $client ] )[0]['n'];

$preview = ptBody( $er, $admin, 'crm-clients/delete-preview', [ 'id' => (string) $xc['id'] ] )['preview'] ?? [];
check( 'the preview of the deletion of a client counts what the portal holds of it - its two accounts and its one report - and names no hold while Members is on', ( $preview['counts']['portal'] ?? 0 ) === 3 && ( $preview['features'] ?? null ) === [] && ( $preview['deletable'] ?? false ) === true );

$tokensOf = static fn( string $member ): int => count( array_filter( (array) ptAsk( $er, static fn( array &$a ): array => (array) \Nino\Filesystem::getFileContent( $a, '/data/members-tokens.php', [] ) ), static fn( mixed $entry ): bool => is_array( $entry ) === true && ( $entry['account'] ?? '' ) === $member ) );
$GLOBALS['ptXTwo'] = $xTwo['id'];
ptFresh( $er );
$yourToken = ptAsk( $er, static fn( array &$a ): string => (string) \Nino\Modules\Members::link( $a, (array) \Nino\Modules\Members::account( $a, $GLOBALS['ptXTwo'] ), 'invite', '', true, false ) );
$beforeToken = $tokensOf( $xTwo['id'] );
check( 'before the deletion the client has what the portal keeps of it: two accounts and a stray one in its group, the rows of its message, its report and its dismissed message, a link that is out - and the other client has its own',
	$mine( 'client_accounts', 'client_id', (int) $xc['id'] ) === 2 && $mine( 'portal_problems', 'client_id', (int) $xc['id'] ) === 1 && $mine( 'portal_messages', 'client_id', (int) $xc['id'] ) === 1 && count( ptRows( $er, 'SELECT * FROM portal_dismissals WHERE member_id = :m', [ 'm' => $xOne['id'] ] ) ) === 1 && $beforeToken >= 1
	&& ptAsk( $er, static fn( array &$a ): string => (string) \Nino\Modules\Members::account( $a, $stray )['group'] ) === 'k-0001' && $mine( 'client_accounts', 'client_id', (int) $yc['id'] ) === 1 );

check( 'the number that is typed has to be the one of the client, exactly: another is 400 and nothing is deleted', ptAnswer( $er, $admin, 'crm-clients/delete', [ 'id' => (string) $xc['id'], 'confirm' => 'k-0001' ] ) === '400 crm_clients_delete_confirm' && $mine( 'client_accounts', 'client_id', (int) $xc['id'] ) === 2 );
$done = ptBody( $er, $admin, 'crm-clients/delete', [ 'id' => (string) $xc['id'], 'confirm' => 'K-0001' ] );
check( 'the client is deleted with what the portal holds of it, and the answer counts it: the accounts and the reports, the accounts of Members that went after the commit among them', ( $done['number'] ?? '' ) === 'K-0001' && ( $done['counts']['portal'] ?? 0 ) >= 3 );
check( '...what is left of the client in the tables of the portal is nothing: no account, no report, no message, no dismissed message of its accounts',
	$mine( 'client_accounts', 'client_id', (int) $xc['id'] ) === 0 && $mine( 'portal_problems', 'client_id', (int) $xc['id'] ) === 0 && $mine( 'portal_messages', 'client_id', (int) $xc['id'] ) === 0
	&& ptRows( $er, 'SELECT * FROM portal_dismissals WHERE member_id IN ( :a, :b )', [ 'a' => $xOne['id'], 'b' => $xTwo['id'] ] ) === [] && ptRows( $er, 'SELECT * FROM records WHERE client_id = :c', [ 'c' => $xc['id'] ] ) === []
	&& ptRows( $er, 'SELECT * FROM logbook WHERE client_id = :c', [ 'c' => $xc['id'] ] ) === [] );
check( '...and in Members: its accounts are gone - the one that signed in, the one that never did and the stray one that only had its group -, so are the links they had out, and the session of the one that was signed in reads signed out',
	array_filter( [ $xOne['id'], $xTwo['id'], $stray ], static fn( string $id ): bool => ptAsk( $er, static fn( array &$a ): ?array => \Nino\Modules\Members::account( $a, $id ) ) !== null ) === [] && $tokensOf( $xTwo['id'] ) === 0
	&& ptAsk( $er, static fn( array &$a ): ?array => \Nino\Modules\Members::current( $a ), $xOneSes ) === null && ptServe( $er, $xOneSes, '/portal', 'GET' )[0] === 401 );
check( '...and the accounts of nobody that is the client\'s stay: the other client with its account, its message, its report and its dismissed message, the member of a club and the one of a page that only looks like a number',
	$mine( 'client_accounts', 'client_id', (int) $yc['id'] ) === 1 && $mine( 'portal_problems', 'client_id', (int) $yc['id'] ) === 1 && $mine( 'portal_messages', 'client_id', (int) $yc['id'] ) === 1 && count( ptRows( $er, 'SELECT * FROM portal_dismissals WHERE member_id = :m', [ 'm' => $yOne['id'] ] ) ) === 1
	&& array_filter( [ $yOne['id'], $club, $year ], static fn( string $id ): bool => ptAsk( $er, static fn( array &$a ): ?array => \Nino\Modules\Members::account( $a, $id ) ) === null ) === [] && ptAsk( $er, static fn( array &$a ): ?array => \Nino\Modules\Members::current( $a ), $yOneSes )['id'] === $yOne['id'] );
$residue = [];
foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $er, \FilesystemIterator::SKIP_DOTS ) ) as $file )
	if( $file->isFile() === true && str_ends_with( (string) $file->getFilename(), '.sqlite' ) === false && str_ends_with( (string) $file->getFilename(), '.sqlite-journal' ) === false ) {

		$bytes = (string) file_get_contents( (string) $file->getPathname() );

		foreach( [ 'x.one@client.example', 'x.two@client.example', 'x.stray@client.example', 'Xena reports a problem', 'Message for Xena' ] as $needle )
			if( str_contains( $bytes, $needle ) === true )
				$residue[] = substr( (string) $file->getPathname(), strlen( $er ) ). ' '. $needle;
	}
check( 'no file of the project holds an address of the client or a word it wrote any more - the accounts, the links and the sign-ins are gone with it', $residue === [] );

echo "\nWhat the portal adds to the card and to the list of the clients\n";

ninoWarnings();
$card = ptBody( $gate, $gateOwner, 'crm-clients/get', [ 'id' => (string) $ga['id'] ] )['client']['packages']['crm-portal'] ?? [];
check( 'the card of a client carries what the portal adds to it under the key of the package: how many accounts it has, how many are on and have signed in, whether Members is on, where it stands with the privacy text, the message of the owner with its time, whether its data are given, and how many consents and reports it holds',
	array_keys( $card ) === [ 'accounts', 'active', 'signed', 'members', 'privacy', 'message', 'ready', 'consents', 'problems' ] && $card['accounts'] === 1 && $card['active'] === 1 && $card['signed'] === 1 && $card['members'] === true && array_keys( $card['privacy'] ) === [ 'asked', 'agreed', 'at', 'member_name', 'changed' ] && preg_match( '/^\d{4}-\d{2}-\d{2}$/D', (string) $card['privacy']['changed'] ) === 1
	&& $card['privacy']['asked'] === true && $card['message']['text'] === "Hello Ada\nsecond line" && preg_match( '/^\d{4}-/', (string) $card['message']['at'] ) === 1 && $card['ready'] === true && $card['consents'] === 1 && $card['problems'] >= 1 && ninoWarnings() === [] );
$list = ptBody( $gate, $gateOwner, 'crm-clients/list' )['clients'] ?? [];
$byId = array_column( $list, null, 'id' );
check( 'the list of the clients carries it for every row, in one question: the accounts, the standing with the privacy text, whether a message waits and whether the data are given - and a client with no account is in it with none',
	count( $list ) === 4 && array_filter( $list, static fn( array $client ): bool => isset( $client['packages']['crm-portal']['accounts'] ) === false ) === [] && $byId[(int) $ga['id']]['packages']['crm-portal']['accounts'] === 1 && $byId[(int) $ga['id']]['packages']['crm-portal']['message'] === true
	&& $byId[(int) $gb['id']]['packages']['crm-portal']['message'] === false && $byId[(int) $gb['id']]['packages']['crm-portal']['ready'] === true && $byId[(int) $fresh['id']]['packages']['crm-portal']['ready'] === false && array_keys( $byId[(int) $ga['id']]['packages']['crm-portal'] ) === [ 'accounts', 'active', 'signed', 'members', 'privacy', 'message', 'ready' ]
	&& ninoWarnings() === [] );
check( 'a client switched off has its accounts switched off with it - the answer says how many - and not on again with it; one whose accounts cannot be switched off stays as it was',
	( function() use ( $gate, $gateOwner, $fresh, $carlaAcc ): bool {
		$off = ptBody( $gate, $gateOwner, 'crm-clients/active', [ 'id' => (string) $fresh['id'], 'active' => false ] );
		$state = ptAsk( $gate, static fn( array &$a ): bool => (bool) \Nino\Modules\Members::account( $a, $carlaAcc['id'] )['active'] );
		$on = ptBody( $gate, $gateOwner, 'crm-clients/active', [ 'id' => (string) $fresh['id'], 'active' => true ] );

		return ( $off['packages']['crm-portal']['switched'] ?? -1 ) === 1 && $off['client']['active'] === false && $state === false && $on['client']['active'] === true && ptAsk( $gate, static fn( array &$a ): bool => (bool) \Nino\Modules\Members::account( $a, $carlaAcc['id'] )['active'] ) === false;
	} )() );
check( 'a client with a first account: the form of the client posts the address with the client, the account is made in its group with the invitation on its way, and a refusal of the account leaves the client made and says why in the answer under the key of the package',
	( function() use ( $gate, $gateOwner, $gateSessions ): bool {
		ptFresh( $gate );
		$made = ptBody( $gate, $gateOwner, 'crm-clients/save', [ 'company' => 'Erika Ltd', 'packages' => [ 'crm-portal' => [ 'email' => 'erika@client.example', 'name' => 'Erika', 'message' => 'Welcome' ] ] ] );
		$taken = ptBody( $gate, $gateOwner, 'crm-clients/save', [ 'company' => 'Frank Ltd', 'packages' => [ 'crm-portal' => [ 'email' => 'erika@client.example' ] ] ] );
		$perm = ptBody( $gate, $gateSessions['crm@example.org'], 'crm-clients/save', [ 'company' => 'Gina Ltd', 'packages' => [ 'crm-portal' => [ 'email' => 'gina@client.example', 'notify' => false ] ] ] );
		$shown = ptBody( $gate, $gateOwner, 'crm-clients/save', [ 'company' => 'Hans Ltd', 'packages' => [ 'crm-portal' => [ 'email' => 'hans@client.example', 'notify' => false ] ] ] );
		$none = ptBody( $gate, $gateOwner, 'crm-clients/save', [ 'company' => 'Ida Ltd' ] );
		$bad = ptBody( $gate, $gateOwner, 'crm-clients/save', [ 'company' => 'Jan Ltd', 'packages' => [ 'crm-portal' => [ 'email' => 'jan@client.example', 'name' => [ 'x' ] ] ] ] );

		return ( $made['packages']['crm-portal']['refused'] ?? 'x' ) === '' && ( $made['packages']['crm-portal']['account']['state'] ?? '' ) === 'invited' && $made['packages']['crm-portal']['mailed'] === true && ( $taken['client']['number'] ?? '' ) !== '' && ( $taken['packages']['crm-portal']['refused'] ?? '' ) === 'taken'
			&& ( $perm['packages']['crm-portal']['refused'] ?? '' ) === 'link_perm' && str_contains( (string) ( $shown['packages']['crm-portal']['link'] ?? '' ), '/.members/login?t=' ) === true && $shown['packages']['crm-portal']['mailed'] === false && ( $none['packages'] ?? [] ) === []
			&& ( $bad['packages']['crm-portal']['refused'] ?? '' ) === 'format' && ptAsk( $gate, static fn( array &$a ): int => count( \Nino\Modules\Members::accounts( $a ) ) ) >= 7;
	} )() );
check( 'no warning of PHP or of the package was raised by what the portal answers for the clients', ninoWarnings() === [] );

echo "\nWhat the portal gives the page /crm: its data, its need on the overview and its part of the settings\n";

ninoWarnings();
$pageData = ptAsk( $gate, static fn( array &$a ): array => \Nino\Modules\Crm\Surface\Data::all( $a )['crm-portal'] ?? [], $gateOwner );
check( 'the page data of the portal say whether the signed-in user may show a link, that Members is on, and the address of each page of the portal',
	array_keys( $pageData ) === [ 'perm', 'members', 'pages' ] && $pageData['perm'] === true && $pageData['members'] === true && array_keys( $pageData['pages'] ) === [ 'start', 'projects', 'data', 'privacy' ]
	&& $pageData['pages']['start'] === '/portal' && ninoWarnings() === [] );
$pageNone = ptAsk( $gate, static fn( array &$a ): array => \Nino\Modules\Crm\Surface\Data::all( $a )['crm-portal'] ?? [], $gateSessions['crm@example.org'] );
check( 'a user who lacks the permission of Members is told so in the page data: no link may be shown to them', ( $pageNone['perm'] ?? null ) === false && ninoWarnings() === [] );
$overview = ptBody( $gate, $gateOwner, 'crm/overview' );
$withoutAccount = array_values( array_filter( $overview['needs'] ?? [], static fn( array $need ): bool => ( $need['kind'] ?? '' ) === 'account' ) );
check( 'the overview names a client that is on and has no account as a need of the kind account, with its number and its title, and counts them under the key of the package',
	count( $withoutAccount ) >= 1 && $withoutAccount[0]['package'] === 'crm-portal' && is_int( $withoutAccount[0]['client_id'] ) === true && $withoutAccount[0]['client_title'] !== '' && $withoutAccount[0]['number'] !== ''
	&& ( $overview['packages']['crm-portal']['without'] ?? -1 ) >= count( $withoutAccount ) && ninoWarnings() === [] );
$fromAccounts = ptAsk( $gate, static fn( array &$a ): array => array_column( \Nino\Modules\Crm\Db::rows( $a, 'SELECT client_id FROM client_accounts' ), 'client_id' ), $gateOwner );
check( 'no client that has an account is named as one without',
	array_intersect( array_column( $withoutAccount, 'client_id' ), array_map( 'intval', $fromAccounts ) ) === [] );
$settingsView = ptBody( $gate, $gateOwner, 'crm/settings-get' )['packages']['crm-portal'] ?? [];
check( 'the settings of the CRM carry the day the privacy text and the message last changed (empty where it never did), next to the pages and the state of Members',
	array_key_exists( 'privacy_changed', $settingsView ) === true && array_key_exists( 'message_at', $settingsView ) === true && array_key_exists( 'pages', $settingsView ) === true && array_key_exists( 'members', $settingsView ) === true && ninoWarnings() === [] );
$words = [ 'de_DE', 'en_US' ];
$keysOf = static fn( string $name ): array => array_keys( ( require __DIR__. '/../Surface/text/'. $name. '.php' ) );
check( 'the two word files of the surface have the same keys, in the same order, and none of them is empty', $keysOf( 'de_DE' ) === $keysOf( 'en_US' ) && $keysOf( 'de_DE' ) !== []
	&& array_filter( array_merge( ...array_map( static fn( string $name ): array => array_values( require __DIR__. '/../Surface/text/'. $name. '.php' ), $words ) ), static fn( mixed $word ): bool => is_string( $word ) === false || $word === '' ) === [] );

echo "\nMembers off, Members gone and the portal itself off or gone\n";

[ $off, $offSessions ] = ptWorld( 'portal-members-off' );
$offAdmin = $offSessions['admin@example.org'];
ptAnswer( $off, $offAdmin, 'crm/setup', [ 'key' => 'portal-members' ] );
$oc = ptClient( $off, [ 'company' => 'Olga Ltd', 'street' => 'Main 1', 'zip' => '10115', 'city' => 'Berlin' ] );
$od = ptClient( $off, [ 'company' => 'Otto Ltd' ] );
[ $oAcc, $oSes ] = ptMember( $off, $oc, 'olga@client.example', 'Olga' );
ptBody( $off, $offAdmin, 'crm-portal/message', [ 'id' => (string) $oc['id'], 'text' => 'A message' ] );
ptServe( $off, $oSes, '/.crm/portal/problem', 'POST', [ 'text' => 'A report before Members went' ] );

/**
 *	Switch a feature off or on the way a hand does in config.php: the feature stays installed, and the other features that need it are not asked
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

ptSwitch( $off, 'members', false );
ninoWarnings();
$offState = ptAsk( $off, static fn( array &$a ): array => [ \Nino\Modules\Crm::featureOn( $a, 'members' ), \Nino\Modules\Crm::featureOn( $a, 'crm-portal' ), \Nino\Modules\CrmPortal\Accounts::current( $a ), \Nino\Modules\CrmPortal\Accounts::actor( $a ), \Nino\Modules\CrmPortal\Accounts::members( $a ) ], $oSes );
check( 'with Members switched off the portal is still on and knows no member: nobody is signed in, no client has an account, and nothing fails - not a fatal error, not a warning', $offState === [ false, true, null, null, [] ] && ninoWarnings() === [] );
$formRoutes = [ '/.crm/portal/privacy', '/.crm/portal/data', '/.crm/portal/address', '/.crm/portal/address/code', '/.crm/portal/devices', '/.crm/portal/language', '/.crm/portal/consent/revoke', '/.crm/portal/message/dismiss', '/.crm/portal/problem', '/.crm/portal/welcome' ];
$statuses = [];
foreach( $formRoutes as $route )
	$statuses[$route] = ptServe( $off, $oSes, $route, 'POST', [ 'text' => 'A report while Members is off', 'agree' => '1', 'locale' => 'en_US' ] )[0];
check( 'every route of the forms answers a member whose Members is off the 404 of a stranger, with a session that was signed in before and with none, and none of them changes a row', array_values( array_unique( $statuses ) ) === [ 404 ] && ptServe( $off, $visitor, '/.crm/portal/problem', 'POST', [ 'text' => 'A report while Members is off' ] )[0] === 404
	&& ptRows( $off, 'SELECT COUNT(*) AS n FROM portal_problems' )[0]['n'] === 1 && ninoWarnings() === [] );
check( 'the pages of the portal are no business of the gate while Members is off - a request answers with the page as the project has it - and the gate redirects nobody',
	ptServe( $off, $oSes, '/portal', 'GET' )[0] === 200 && ptServe( $off, $visitor, '/portal/projects', 'GET' )[0] === 200 && ptServe( $off, $oSes, '/portal/projects', 'GET', [], [ 'host' => 'example.org' ] )[0] === 200 && ninoWarnings() === [] );
$members = [ 'crm-portal/invite' => [ 'id' => (string) $oc['id'], 'email' => 'new@client.example' ], 'crm-portal/unlinked' => [], 'crm-portal/account-link' => [ 'id' => (string) $oc['id'], 'account' => $oAcc['id'] ], 'crm-portal/account-resend' => [ 'id' => (string) $oc['id'], 'account' => $oAcc['id'] ],
	'crm-portal/account-active' => [ 'id' => (string) $oc['id'], 'account' => $oAcc['id'] ], 'crm-portal/account-name' => [ 'id' => (string) $oc['id'], 'account' => $oAcc['id'], 'name' => 'x' ], 'crm-portal/account-forget' => [ 'id' => (string) $oc['id'], 'account' => $oAcc['id'] ],
	'crm-portal/account-remove' => [ 'id' => (string) $oc['id'], 'account' => $oAcc['id'] ] ];
$answers = [];
foreach( $members as $action => $data )
	$answers[$action] = ptAnswer( $off, $offAdmin, $action, $data );
check( 'the actions that make or change an account are the 409 that says Members is not on, one by one - none touches a row - and the address of an account needs Members as much', array_values( array_unique( $answers ) ) === [ '409 crm_portal_members' ]
	&& ptAnswer( $off, $offAdmin, 'crm-portal/account-email', [ 'id' => (string) $oc['id'], 'member' => $oAcc['id'], 'email' => 'x@client.example' ] ) === '409 crm_portal_members' && ptRows( $off, 'SELECT COUNT(*) AS n FROM client_accounts' )[0]['n'] === 1 && ninoWarnings() === [] );
check( 'the actions that need no account still answer: the message, the records and the activity - and the accounts of a client are its rows, named as accounts that are not known (members-off), never as none',
	( ptBody( $off, $offAdmin, 'crm-portal/message', [ 'id' => (string) $oc['id'], 'text' => 'Still there' ] )['message']['text'] ?? '' ) === 'Still there' && isset( ptBody( $off, $offAdmin, 'crm-portal/records', [ 'id' => (string) $oc['id'] ] )['records'] ) === true
	&& count( ptBody( $off, $offAdmin, 'crm-portal/activity' )['rows'] ?? [] ) === 1 && array_column( ptBody( $off, $offAdmin, 'crm-portal/accounts', [ 'id' => (string) $oc['id'] ] )['accounts'] ?? [], 'state' ) === [ 'members-off' ] );
$offCard = ptBody( $off, $offAdmin, 'crm-clients/get', [ 'id' => (string) $oc['id'] ] )['client']['packages']['crm-portal'] ?? [];
$offList = array_column( ptBody( $off, $offAdmin, 'crm-clients/list' )['clients'] ?? [], null, 'id' );
check( 'the card and the list say Members is off - a count of none is not a count of none that is on: the accounts are the rows, none is on or signed in, and members is false', $offCard['accounts'] === 1 && $offCard['active'] === 0 && $offCard['signed'] === 0 && $offCard['members'] === false
	&& $offList[(int) $oc['id']]['packages']['crm-portal']['members'] === false && $offList[(int) $od['id']]['packages']['crm-portal']['accounts'] === 0 && ninoWarnings() === [] );
$previewC = ptBody( $off, $offAdmin, 'crm-clients/delete-preview', [ 'id' => (string) $oc['id'] ] )['preview'] ?? [];
$previewD = ptBody( $off, $offAdmin, 'crm-clients/delete-preview', [ 'id' => (string) $od['id'] ] )['preview'] ?? [];
check( 'a client with an account is held while Members is off - the accounts could not be deleted with it and would be left - with a sentence that says why, and a client with none is not', array_column( $previewC['features'] ?? [], 'key' ) === [ 'crm-portal' ] && ( $previewC['features'][0]['blocks'] ?? false ) === true && ( $previewC['features'][0]['count'] ?? 0 ) === 1
	&& trim( (string) ( $previewC['features'][0]['why'] ?? '' ) ) !== '' && ( $previewC['features'] ?? 1 ) !== [] && ( $previewD['features'] ?? 1 ) === [] );
check( '...the deletion of the first is the 409 of a package that holds the client and changes nothing, the other is deleted', ptAnswer( $off, $offAdmin, 'crm-clients/delete', [ 'id' => (string) $oc['id'], 'confirm' => $oc['number'] ] ) === '409 crm_clients_delete_held' && ptRows( $off, 'SELECT COUNT(*) AS n FROM client_accounts' )[0]['n'] === 1
	&& isset( ptBody( $off, $offAdmin, 'crm-clients/delete', [ 'id' => (string) $od['id'], 'confirm' => $od['number'] ] )['number'] ) === true );
check( 'a client cannot be switched off while its accounts cannot: the answer is the refusal of a package that could not follow, and the client stays as it was', ptAnswer( $off, $offAdmin, 'crm-clients/active', [ 'id' => (string) $oc['id'], 'active' => false ] ) === '500 crm_clients_write'
	&& ptAsk( $off, static fn( array &$a ): bool => (bool) \Nino\Modules\Crm\Clients::get( $a, (int) $oc['id'] )['active'] ) === true );
check( 'the step of the deletion that has accounts to delete is not done while Members cannot be read, one with none is - the one is asked again, the other has nothing to find - and a group a client holds again is left as it is',
	ptAsk( $off, static function( array &$a ): array { $done = []; return [ \Nino\Modules\CrmPortal\Erasure::finish( $a, [ 'group' => 'k-0099', 'members' => [ str_repeat( 'a', 12 ) ] ], $done ), \Nino\Modules\CrmPortal\Erasure::finish( $a, [ 'group' => 'k-0099', 'members' => [] ], $done ), \Nino\Modules\CrmPortal\Erasure::finish( $a, [ 'group' => 'k-0001', 'members' => [ str_repeat( 'a', 12 ) ] ], $done ) ]; } ) === [ false, true, true ]
	&& ptAsk( $off, static function( array &$a ): array { $thrown = ''; try { \Nino\Modules\CrmPortal\Erasure::gatherAll( $a ); } catch( \RuntimeException $e ) { $thrown = $e->getMessage(); } return [ $thrown ]; } ) !== [ '' ] );
ninoWarnings();

// The mails of the portal wait in the outbox of the kernel, and Members has nothing to do with them: where Members is off a client with no account is done when its mails are out; a group that a client holds is no business of the step, mails and rows stay
$offMails = ptAsk( $off, static function( array &$a ): array {

	$keep = static function( string $group, string $key ) use ( &$a ): string {

		\Nino\Mail::queue( $a, [ 'to' => 'owner@example.org', 'subject' => 'Off subject '. $key, 'body' => '<p>Off text 9090</p>', 'replyTo' => '' ], \Nino\Mail::CLIENT, $key );
		\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO portal_state ( name, value ) VALUES ( :n, :v )', [ 'n' => 'mail.'. $group. '.'. $key, 'v' => (string) time() ] );

		return \Nino\Mail::state( $a, $key );
	};
	$gone = $keep( 'k-0099', 'crm-portal/problem-9090' );
	$held = $keep( 'k-0001', 'crm-portal/problem-9091' );
	$done = [];
	$finished = [ \Nino\Modules\CrmPortal\Erasure::finish( $a, [ 'group' => 'k-0099', 'members' => [] ], $done ), \Nino\Modules\CrmPortal\Erasure::finish( $a, [ 'group' => 'k-0001', 'members' => [] ], $done ) ];

	return [ $gone, $held, $finished, \Nino\Mail::state( $a, 'crm-portal/problem-9090' ), \Nino\Mail::state( $a, 'crm-portal/problem-9091' ), array_values( array_filter( array_keys( \Nino\Modules\CrmPortal\Mail::kept( $a ) ), static fn( string $name ): bool => str_contains( $name, 'problem-909' ) ) ) ];
} );
check( 'the step of the deletion takes the mails of a client with no account out of the outbox where Members is off, and leaves the mails and the rows of a group that a client holds',
	$offMails === [ \Nino\Mail::STATE_WAITING, \Nino\Mail::STATE_WAITING, [ true, true ], \Nino\Mail::STATE_UNKNOWN, \Nino\Mail::STATE_WAITING, [ 'mail.k-0001.crm-portal/problem-9091' ] ] );
ptAsk( $off, static function( array &$a ): int {

	\Nino\Mail::withdraw( $a, 'crm-portal/problem-9091' );

	return \Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM portal_state WHERE name LIKE \'mail.%problem-909%\'' );
} );
$wipeWord = ptAsk( $off, static fn( array &$a ): string => \Nino\Modules\Crm\Wipe::word( $a ) );
$wiped = ptAnswer( $off, $offAdmin, 'crm/wipe', [ 'confirm' => $wipeWord ] );
check( 'the test phase ends before anything is deleted while Members cannot be read and the portal holds accounts: the client and its account are as they were, and the run says which step stopped it', $wiped !== '200 -' && ptRows( $off, 'SELECT COUNT(*) AS n FROM clients' )[0]['n'] === 1 && ptRows( $off, 'SELECT COUNT(*) AS n FROM client_accounts' )[0]['n'] === 1 );
ptSwitch( $off, 'members', true );
check( 'once Members is on again the portal knows its accounts as before: the member is signed in, the client has its account, the held client is not held', ptAsk( $off, static fn( array &$a ): ?string => \Nino\Modules\CrmPortal\Accounts::current( $a )['number'] ?? null, $oSes ) === 'K-0001'
	&& ( ptBody( $off, $offAdmin, 'crm-clients/delete-preview', [ 'id' => (string) $oc['id'] ] )['preview']['features'] ?? 1 ) === [] );
ptAsk( $off, static function( array &$a ): bool { \Nino\Modules\Members::add( $a, 'club@client.example', 'Club', 'club' ); \Nino\Modules\Members::add( $a, 'k9@client.example', 'K9', 'k-0009' ); \Nino\Modules\Members::add( $a, 'year@client.example', 'Year', 'K 24' ); return true; } );
$wipedNow = ptAnswer( $off, $offAdmin, 'crm/wipe', [ 'confirm' => $wipeWord ] );
check( 'and the test phase now takes the client and its account - and no account of the website\'s members, whatever its group looks like: not the one of a group that has the shape of the number of a client (k-0009) where no client of that number was, nor a club, nor a group that is too short to be a number', $wipedNow === '200 -' && ptRows( $off, 'SELECT COUNT(*) AS n FROM clients' )[0]['n'] === 0 && ptRows( $off, 'SELECT COUNT(*) AS n FROM client_accounts' )[0]['n'] === 0
	&& array_column( ptAsk( $off, static fn( array &$a ): array => \Nino\Modules\Members::accounts( $a ) ), 'email' ) === [ 'club@client.example', 'k9@client.example', 'year@client.example' ] && ptRows( $off, 'SELECT COUNT(*) AS n FROM portal_problems' )[0]['n'] === 0 && ptRows( $off, 'SELECT COUNT(*) AS n FROM portal_messages' )[0]['n'] === 0 );
ninoWarnings();

// Members gone: the directory of the feature is not there, the portal has a problem and is on for nobody
ninoWarnings();
[ $gone, $goneSessions ] = ptWorld( 'portal-members-gone' );
$goneAdmin = $goneSessions['admin@example.org'];
$gc = ptClient( $gone, [ 'company' => 'Gerda Ltd' ] );
[ $gAcc, $gSes ] = ptMember( $gone, $gc, 'gerda@client.example', 'Gerda' );
$hidden = $features. '-members-hidden';
rename( $features. '/Members', $hidden );
ninoWarnings();
$goneState = ptAsk( $gone, static fn( array &$a ): array => [ \Nino\Modules\Crm::featureOn( $a, 'crm' ), \Nino\Modules\Crm::featureOn( $a, 'members' ), \Nino\Modules\Crm::featureOn( $a, 'crm-portal' ) ], $gSes );
$goneStatuses = [];
foreach( array_merge( $formRoutes, [ '/portal', '/portal/projects', '/.crm/portal/host', '/portal/robots.txt' ] ) as $route )
	foreach( [ 'GET', 'POST' ] as $method )
		$goneStatuses[$method. ' '. $route] = ptServe( $gone, $gSes, $route, $method, [ 'text' => 'A report while Members is gone' ] )[0];
$goneWarnings = ninoWarnings();
check( 'with the directory of Members gone the package has a problem and is on for nobody, the core stays on, and every request - the forms, the pages, the host and the robots file, by GET and by POST - is answered without a fatal error or a thrown exception',
	$goneState === [ true, false, false ] && array_filter( $goneStatuses, static fn( int $status ): bool => $status >= 500 ) === [] && array_filter( $goneWarnings, static fn( string $warning ): bool => str_contains( $warning, 'CrmPortal' ) === true ) === [] );
check( '...the actions of the package are not entered, and the core\'s own go on: the data of the package that is not on keep the deletion of a client and the test phase from going on, with the code that says the package is off',
	ptAnswer( $gone, $goneAdmin, 'crm-portal/accounts', [ 'id' => (string) $gc['id'] ] ) === '404 action' && ptAnswer( $gone, $goneAdmin, 'crm-clients/list' ) === '200 -' && ptAnswer( $gone, $goneAdmin, 'crm-clients/delete', [ 'id' => (string) $gc['id'], 'confirm' => $gc['number'] ] ) === '409 crm_package_off'
	&& ptAnswer( $gone, $goneAdmin, 'crm/wipe', [ 'confirm' => ptAsk( $gone, static fn( array &$a ): string => \Nino\Modules\Crm\Wipe::word( $a ) ) ] ) === '409 crm_package_off' && ptRows( $gone, 'SELECT COUNT(*) AS n FROM client_accounts' )[0]['n'] === 1 );
rename( $hidden, $features. '/Members' );
ninoWarnings();
check( 'with the directory of Members back the portal is on again, with its accounts and its sign-in as they were', ptAsk( $gone, static fn( array &$a ): ?string => \Nino\Modules\CrmPortal\Accounts::current( $a )['number'] ?? null, $gSes ) === 'K-0001' && ptAnswer( $gone, $goneAdmin, 'crm-portal/accounts', [ 'id' => (string) $gc['id'] ] ) === '200 -' );

// The portal off, and gone
ptSwitch( $gone, 'crm-portal', false );
ninoWarnings();
$offStatuses = [];
foreach( array_merge( $formRoutes, [ '/portal', '/portal/projects', '/.crm/portal/host', '/portal/robots.txt' ] ) as $route )
	foreach( [ 'GET', 'POST' ] as $method )
		$offStatuses[$method. ' '. $route] = ptServe( $gone, $gSes, $route, $method, [ 'text' => 'A report while the portal is off' ] )[0];
check( 'with the portal switched off its routes, hooks, actions and settings are not entered, no request is answered by it, and nothing fails: a form post is the 404 of a route that is not there',
	array_filter( $offStatuses, static fn( int $status, string $key ): bool => str_starts_with( $key, 'POST ' ) === true && $status !== 404 && $status !== 403, ARRAY_FILTER_USE_BOTH ) === [] && array_filter( $offStatuses, static fn( int $status ): bool => $status >= 500 ) === [] && ninoWarnings() === []
	&& ptAnswer( $gone, $goneAdmin, 'crm-portal/accounts', [ 'id' => (string) $gc['id'] ] ) === '404 action' && ptAsk( $gone, static fn( array &$a ): bool => \Nino\Modules\Crm\Settings::known( $a, 'privacy_text' ) ) === false );
check( '...its tables are the data of a package that is not on: the deletion of a client says so and deletes nothing, and the rows of the portal stay where they are', ptAnswer( $gone, $goneAdmin, 'crm-clients/delete', [ 'id' => (string) $gc['id'], 'confirm' => $gc['number'] ] ) === '409 crm_package_off'
	&& ptRows( $gone, 'SELECT COUNT(*) AS n FROM client_accounts' )[0]['n'] === 1 && array_column( (array) ptAsk( $gone, static fn( array &$a ): array => (array) \Nino\Modules\Crm\Db::orphans( $a ) ), 'package' ) === [ 'crm-portal' ] );
ptSwitch( $gone, 'crm-portal', true );
rename( $features. '/CrmPortal', $features. '-portal-hidden' );
$removed = ptAnswer( $gone, $goneAdmin, 'crm-clients/delete', [ 'id' => (string) $gc['id'], 'confirm' => $gc['number'] ] );
$removedWarnings = ninoWarnings();
rename( $features. '-portal-hidden', $features. '/CrmPortal' );
check( 'with the package gone from the features directory - the folder is not there - the core says its data is still here and the deletion of the client does not go on, with no fatal error', in_array( $removed, [ '409 crm_package_data', '409 crm_package_off', '409 crm_package_gone' ], true ) === true && ptRows( $gone, 'SELECT COUNT(*) AS n FROM client_accounts' )[0]['n'] === 1 );
ninoWarnings();

echo "\nThe page a client goes on to, the addresses of the pages, and what other packages enter\n";

$onward = static fn( mixed $posted ): string => ptAsk( $gate, static fn( array &$a ): string => \Nino\Modules\CrmPortal\Gate::onward( $a, $posted ) );
$good = [ '/portal', '/portal/projects', '/portal/projects?project=P-1', '/portal/projects?x=1&y=a%20b#top-1', '/portal/my-data#crm-language', '/portal/a-b/c-d' ];
$bad = [ 'https://evil.example/portal', '//evil.example', '/\\evil.example', '/portal/../x', '/portal/./x', '/portal/%2e%2e/x', '/portal/%2fx', '/portalx', '/portal//x', "/portal/x\0", "/portal/x\n", '/portal/a\\b', '/portal#a#b', '/portal#bad frag', '/portal/x?a=<b>', '/portal/x?a b',
	'/other', '', 'portal', 'javascript:alert(1)', str_repeat( 'a', 301 ), '/portal/'. str_repeat( 'a', 300 ), 5, null, [ '/portal' ], true ];
check( 'the page a request names to go on to is a path below the base of the portal with a short query and a place on the page, and nothing else: a host, a scheme, a second slash, a backslash, a dot segment, an encoded character in the path, a control character, a null byte, a page outside the base, a text too long and what is no text are none',
	array_filter( $good, static fn( string $page ): bool => $onward( $page ) !== $page ) === [] && array_filter( $bad, static fn( mixed $page ): bool => $onward( $page ) !== '' ) === [] );
check( 'with no start page the portal has no base, and no page is one to go on to - none is let through for want of something to compare it with', ( function() use ( $gate, $onward ): bool {
	ptRoutes( $gate, [ '/portal' => '' ] );
	$ptRoutesBefore = ptAsk( $gate, static fn( array &$a ): string => \Nino\Modules\CrmPortal\Pages::base( $a ) );
	$ok = $ptRoutesBefore === '' && $onward( '/portal/projects' ) === '' && $onward( '/portal' ) === '';
	ptRoutes( $gate );

	return $ok && $onward( '/portal/projects' ) === '/portal/projects';
} )() );
check( 'a page has the address the project gave it, in the language of the request, and none where it has no route; the base is the address of the start page in the native language; a route with a star or a space in it, a method that is not GET and the uri of another page are no address',
	ptAsk( $gate, static function( array &$a ): array {
		$a['/nino/http/routes']['GET://portal/with space'] = [ 'uri' => '/portal/space', 'body' => 'x' ];
		$a['/nino/http/routes']['GET://portal/star/*'] = [ 'uri' => '/portal/star', 'body' => 'x' ];
		$a['/nino/http/routes']['POST://portal/post'] = [ 'uri' => '/portal/post', 'body' => 'x' ];
		$a['/nino/http/routes']['GET://kunden'] = [ 'uri' => '/portal/de', 'locale' => 'de_DE', 'body' => 'x' ];
		$a['/nino/http/routes']['GET://clients'] = [ 'uri' => '/portal/de', 'locale' => 'en_US', 'body' => 'x' ];

		return array_map( static fn( string $uri ): string => \Nino\Modules\CrmPortal\Pages::address( $a, $uri ), [ '/portal', '/portal/privacy', '/portal/space', '/portal/star', '/portal/post', '/portal/de', '/portal/none', '/other', '/portal/../x' ] ) + [ 9 => \Nino\Modules\CrmPortal\Pages::address( $a, '/portal/de', 'en_US' ), 10 => \Nino\Modules\CrmPortal\Pages::base( $a ) ];
	} ) === [ '/portal', '/portal/privacy', '', '', '', '/kunden', '', '', '', '/clients', '/portal' ] );
check( 'a client with a step pending whose page the project has no route for is not let through, and not sent into the void: the page it asked for answers 404 and says nothing of the portal',
	( function() use ( $gate, $adaSes, $set, $text, $location ): bool {
		$set( [ 'privacy_text' => $text. ' and the page is gone' ] );
		ptRoutes( $gate, [ '/portal/privacy' => '' ] );
		$answer = ptServe( $gate, $adaSes, '/portal', 'GET' );
		$ok = $answer[0] === 404 && $answer[2] === 'Not Found' && ( $answer[1]['Cache-Control'] ?? '' ) === 'no-store' && isset( $answer[1]['Location'] ) === false && ptServe( $gate, $adaSes, '/portal/projects', 'GET' )[0] === 404;
		ptRoutes( $gate );
		$set( [ 'privacy_text' => $text ] );

		return $ok && ptServe( $gate, $adaSes, '/portal', 'GET' )[0] === 200;
	} )() );

// What other packages enter
$probe = ptAsk( $gate, static fn( array &$a ): array => [ \Nino\Modules\Crm::featureOn( $a, 'crm-portal-probe' ), array_column( \Nino\Modules\CrmPortal\Slots::list( $a, 'ready' ), 'key' ), array_column( \Nino\Modules\CrmPortal\Slots::list( $a, 'owned' ), 'key' ), \Nino\Modules\CrmPortal\Slots::find( $a, 'ready', 'invoice' )['package'] ?? '' ] );
check( 'a package that is on enters a condition of the data and the paths of its endpoints in the places of the portal, each with its package and the callable of its own class, and the list says so', $probe === [ true, [ 'invoice' ], [ 'files' ], 'crm-portal-probe' ] );
check( 'an entry that is refused says why in a warning and enters nothing: a point that is none, a package that is none or not on, a key that is none, a field that is none or missing, a callable that is a closure, a method of another package or of no class, a list of paths with a path that is none, and a key another package has with another description', ptAsk( $gate, static function( array &$a ): bool {
	ninoWarnings();
	$ready = [ 'package' => 'crm-portal-probe', 'key' => 'x', 'ready' => [ \Nino\Modules\CrmPortalProbe::class, 'ready' ] ];
	$refused = [
		\Nino\Modules\CrmPortal\Slots::add( $a, 'nothing', $ready ), \Nino\Modules\CrmPortal\Slots::ready( $a, [ 'key' => 'x' ] + array_diff_key( $ready, [ 'package' => 1 ] ) ), \Nino\Modules\CrmPortal\Slots::ready( $a, [ 'package' => 'crm-pdf' ] + $ready ),
		\Nino\Modules\CrmPortal\Slots::ready( $a, [ 'key' => 'Not A Word' ] + $ready ), \Nino\Modules\CrmPortal\Slots::ready( $a, $ready + [ 'more' => 1 ] ), \Nino\Modules\CrmPortal\Slots::ready( $a, array_diff_key( $ready, [ 'ready' => 1 ] ) ),
		\Nino\Modules\CrmPortal\Slots::ready( $a, [ 'ready' => static fn( array &$a, array $client ): bool => true ] + $ready ), \Nino\Modules\CrmPortal\Slots::ready( $a, [ 'ready' => [ \Nino\Modules\CrmPortal\Gate::class, 'pending' ] ] + $ready ),
		\Nino\Modules\CrmPortal\Slots::ready( $a, [ 'ready' => [ 'No\\Such\\Class', 'ready' ] ] + $ready ), \Nino\Modules\CrmPortal\Slots::owned( $a, [ 'prefixes' => [ '/files' , 'x' ] ] + [ 'package' => 'crm-portal-probe', 'key' => 'y' ] ),
		\Nino\Modules\CrmPortal\Slots::owned( $a, [ 'prefixes' => [] ] + [ 'package' => 'crm-portal-probe', 'key' => 'y' ] ), \Nino\Modules\CrmPortal\Slots::owned( $a, [ 'prefixes' => [ '/.a/../b' ] ] + [ 'package' => 'crm-portal-probe', 'key' => 'y' ] ),
		\Nino\Modules\CrmPortal\Slots::ready( $a, [ 'ready' => [ \Nino\Modules\CrmPortalProbe::class, 'callbackActivity' ], 'key' => 'invoice' ] + $ready ),
	];

	return array_filter( $refused, static fn( bool $one ): bool => $one === true ) === [] && count( ninoWarnings() ) === count( $refused ) && array_column( \Nino\Modules\CrmPortal\Slots::list( $a, 'ready' ), 'key' ) === [ 'invoice' ]
		&& \Nino\Modules\CrmPortal\Slots::ready( $a, [ 'key' => 'invoice' ] + $ready ) === true;
} ) === true );
check( 'a condition that does not say yes is not met: one that says no, one that throws and one that answers what is no flag all ask the client for its data - and the last two say why in a warning',
	ptAsk( $gate, static function( array &$a ) use ( $ga ): array {
		ninoWarnings();
		$answers = [];

		foreach( [ 'no' => static fn( array &$a, array $client ): bool => false, 'throws' => static function( array &$a, array $client ): bool { throw new \RuntimeException( 'x' ); }, 'text' => static fn( array &$a, array $client ): string => 'yes', 'yes' => static fn( array &$a, array $client ): bool => true ] as $name => $ready ) {
			$a['./crm/portal/slots']['ready'] = [ $name => [ 'package' => 'crm-portal-probe', 'key' => $name, 'ready' => $ready ] ];
			$answers[$name] = \Nino\Modules\CrmPortal\Slots::dataReady( $a, $ga );
		}

		return [ $answers, count( ninoWarnings() ) ];
	} ) === [ [ 'no' => false, 'throws' => false, 'text' => false, 'yes' => true ], 2 ] );
check( 'a condition that throws a failure of the kernel ends the request: it is no condition that could not be told, and no warning says it',
	ptAsk( $gate, static function( array &$a ) use ( $ga ): array {
		ninoWarnings();
		$a['./crm/portal/slots']['ready'] = [ 'ends' => [ 'package' => 'crm-portal-probe', 'key' => 'ends', 'ready' => static function( array &$a, array $client ): bool { \Nino\Runtime::fail( 'the condition ends the request' ); } ] ];

		try {
			\Nino\Modules\CrmPortal\Slots::dataReady( $a, $ga );
			$ended = '';
		}
		catch( \Nino\Failure $failure ) {
			$ended = $failure->getMessage();
		}

		return [ $ended, ninoWarnings() ];
	} ) === [ 'the condition ends the request', [] ] );

// The activity of the portal
$rows = ptBody( $gate, $gateOwner, 'crm-portal/activity' )['rows'] ?? [];
$times = array_column( $rows, 'at' );
$newestFirst = $times;
rsort( $newestFirst );
$kinds = array_values( array_unique( array_column( $rows, 'kind' ) ) );
sort( $kinds );
check( 'the card of the activity lists the records of the portal and the reports of problems, and what the packages add through the hook - newest first, at most twenty; the rows that are not the shape of the others - a time that is none, a kind that is no slug, no list - are left out and the one that is stays',
	$times === $newestFirst && count( $rows ) <= 20 && count( $rows ) >= 8 && array_diff( $kinds, [ 'consent', 'order', 'privacy', 'problem', 'revocation' ] ) === [] && in_array( 'order', $kinds, true ) === true && count( array_filter( $rows, static fn( array $row ): bool => $row['kind'] === 'order' ) ) === 1 );
$problem = array_values( array_filter( $rows, static fn( array $row ): bool => $row['kind'] === 'problem' ) )[0] ?? [];
$record = array_values( array_filter( $rows, static fn( array $row ): bool => $row['kind'] === 'revocation' ) )[0] ?? [];
check( '...a record of the portal is a line with the client, the account and the object it is about - the project, or the client where it is about none -, a problem has its page and the first words of its text on one line, and none carries an address or a browser',
	$problem !== [] && $problem['object']['type'] === 'problem' && is_string( $problem['object']['page'] ) === true && str_contains( (string) $problem['object']['label'], "\n" ) === false && $record['object']['type'] === 'project' && $record['object']['id'] === $project && $record['account'] === 'Ada' && $record['client_title'] === 'Ada Ltd'
	&& array_filter( $rows, static fn( array $row ): bool => isset( $row['ip'] ) === true || isset( $row['agent'] ) === true || isset( $row['object']['ip'] ) === true ) === [] );
check( 'a problem of two thousand characters is told in a line of a hundred and twenty, with the three dots that say it was cut', ( function() use ( $gate, $adaSes, $gateOwner ): bool {
	ptAsk( $gate, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE portal_problems SET created = :old', [ 'old' => gmdate( 'Y-m-d\\TH:i:s\\Z', time() - 9000 ) ] ) );
	ptFresh( $gate );
	ptServe( $gate, $adaSes, '/.crm/portal/problem', 'POST', [ 'text' => str_repeat( 'abc ', 500 ), 'page' => '/portal' ] );
	$first = array_values( array_filter( ptBody( $gate, $gateOwner, 'crm-portal/activity' )['rows'] ?? [], static fn( array $row ): bool => $row['kind'] === 'problem' ) )[0] ?? [];

	return $first['kind'] === 'problem' && mb_strlen( (string) $first['object']['label'], 'UTF-8' ) === 123 && str_ends_with( (string) $first['object']['label'], '...' ) === true;
} )() );
echo "\nThe places a mutant of the source pointed at\n";

[ $pw, $pwSes ] = ptWorld( 'portal-pins' );
$pwAdmin = $pwSes['admin@example.org'];
$pwPlain = $pwSes['plain@example.org'];
ptAnswer( $pw, $pwAdmin, 'crm/setup', [ 'key' => 'portal-members' ] );
ptAsk( $pw, static fn( array &$a ): bool => \Nino\Modules\Crm\Settings::set( $a, 'privacy_text', 'The text of the pins' ) === true );
$pc1 = ptClient( $pw, [ 'company' => 'Pin One' ] );
$pc2 = ptClient( $pw, [ 'company' => 'Pin Two' ] );
[ $pa1, $ps1 ] = ptMember( $pw, $pc1, 'pin1@client.example', 'Pin One' );
[ $pa2, $ps2 ] = ptMember( $pw, $pc2, 'pin2@client.example', 'Pin Two' );
$pinGet = static function( array $session, string $uri, array $o = [] ) use ( $pw ): array {
	$s = $session;

	return ptServe( $pw, $s, $uri, 'GET', [], $o );
};
$pinMove = static fn( string $from, string $to ): int => ptAsk( $pw, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'ALTER TABLE '. $from. ' RENAME TO '. $to ) );

// A client whose books cannot be read is not let through
$open = $pinGet( $ps1, '/portal' )[0];
$pinMove( 'records', 'records_away' );
$broken = $pinGet( $ps1, '/portal' )[0];
$pinMove( 'records_away', 'records' );
ninoWarnings();
check( 'a client whose records cannot be read is not let through the gate for it: the page is the 404 of the gate, and it is the redirect to the privacy text again once the table is back', $open === 303 && $broken === 404 && $pinGet( $ps1, '/portal' )[0] === 303 );

// The accounts and the records of a client are the manager's
$pinCodes = [];

foreach( [ 'crm-portal/accounts', 'crm-portal/records' ] as $action )
	$pinCodes[] = ptPost( $pw, $pwPlain, $action, [ 'id' => (string) $pc1['id'] ] )[0];

check( 'the list of the accounts of a client and the list of its records are the 403 for an account of the workbench without the permission of the CRM, and the answer for the one that has it', $pinCodes === [ 403, 403 ]
	&& ptPost( $pw, $pwSes['crm@example.org'], 'crm-portal/accounts', [ 'id' => (string) $pc1['id'] ] )[0] === 200 && ptPost( $pw, $pwSes['crm@example.org'], 'crm-portal/records', [ 'id' => (string) $pc1['id'] ] )[0] === 200 );

// The group of an account is the group of its client
$moved = ptAsk( $pw, static fn( array &$a ): mixed => \Nino\Modules\Members::change( $a, $pa2['id'], [ 'group' => 'club' ] ) );
$still = ptAsk( $pw, static fn( array &$a ): ?string => \Nino\Modules\CrmPortal\Accounts::current( $a )['number'] ?? null, $ps2 );
check( 'an account that Members has moved to another group is not the client\'s any more: the row is there and the member reads the pages as a member of no client', is_array( $moved ) === true && $still === null && $pinGet( $ps2, '/portal' )[0] === 200 );
ptAsk( $pw, static fn( array &$a ): mixed => \Nino\Modules\Members::change( $a, $pa2['id'], [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $pc2['number'] ) ] ) );

// The privacy text is the first step of the form of the data as well
$posted = ptServe( $pw, $ps1, '/.crm/portal/data', 'POST', [ 'name' => 'Pin Changed', 'street' => 'Pin Street 1', 'zip' => '12345', 'city' => 'Pinville', 'country' => 'DE' ] );
check( 'a post of the form of the data before the privacy text was agreed to is sent to the privacy page and changes nothing', str_starts_with( (string) ( $posted[1]['Location'] ?? '' ), '/portal/privacy' ) === true && ptRows( $pw, 'SELECT street FROM clients WHERE id = :c', [ 'c' => $pc1['id'] ] )[0]['street'] === (string) ( $pc1['street'] ?? '' ) );

// What the deletion of a client leaves of the portal, step by step
$ghost = str_repeat( 'ab', 6 );
$ghostClient = ptClient( $pw, [ 'company' => 'Pin Ghost' ] );
ptAsk( $pw, static function( array &$a ) use ( $ghost, $ghostClient ): void {
	\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO client_accounts ( client_id, member_id ) VALUES ( :c, :m )', [ 'c' => $ghostClient['id'], 'm' => $ghost ] );
	\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO portal_dismissals ( member_id, sha256, at ) VALUES ( :m, :s, :t )', [ 'm' => $ghost, 's' => hash( 'sha256', 'ghost' ), 't' => '2026-01-01T00:00:00Z' ] );
} );
$ghostDelete = ptAnswer( $pw, $pwAdmin, 'crm-clients/delete', [ 'id' => (string) $ghostClient['id'], 'confirm' => (string) $ghostClient['number'] ] );
check( 'the dismissals of an account that Members does not have are deleted with the client, by the rows of the portal and not by the removal of an account', str_starts_with( $ghostDelete, '200' ) === true && ptRows( $pw, 'SELECT COUNT(*) AS n FROM portal_dismissals WHERE member_id = :m', [ 'm' => $ghost ] )[0]['n'] === 0 );
ptAsk( $pw, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO portal_dismissals ( member_id, sha256, at ) VALUES ( :m, :s, :t )', [ 'm' => $pa1['id'], 's' => hash( 'sha256', 'one' ), 't' => '2026-01-01T00:00:00Z' ] ) );
ptAsk( $pw, static fn( array &$a ): string => \Nino\Modules\Members::remove( $a, $pa1['id'] ) );
check( 'an account that Members removes takes its dismissals with it, whoever removes it', ptRows( $pw, 'SELECT COUNT(*) AS n FROM portal_dismissals WHERE member_id = :m', [ 'm' => $pa1['id'] ] )[0]['n'] === 0 );

// The step of the accounts after the commit
$orphan = ptAsk( $pw, static fn( array &$a ): array => \Nino\Modules\Members::add( $a, 'orphan@client.example', 'Orphan', 'k-0099' ) );
$club = ptAsk( $pw, static fn( array &$a ): array => \Nino\Modules\Members::add( $a, 'clubber@client.example', 'Clubber', 'club' ) );
$gatheredAll = ptAsk( $pw, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Erasure::gatherAll( $a ) );
check( 'the test phase gathers the accounts that belong to a client - one with a row of the portal, one in the group of a client that is there - and no other: not the account of a group that only looks like the number of a client, not a club', in_array( [ $pa2['id'], \Nino\Modules\Crm\Clients::group( (string) $pc2['number'] ) ], $gatheredAll, true ) === true
	&& in_array( $orphan['id'], array_column( $gatheredAll, 0 ), true ) === false && in_array( $club['id'], array_column( $gatheredAll, 0 ), true ) === false );
$leftover = static fn( array $pairs ): array => ptAsk( $pw, static function( array &$a ) use ( $pairs ): array {

	$done = [];
	$result = \Nino\Modules\CrmPortal\Erasure::leftover( $a, $done, $pairs );

	return [ $result, $done['portal'] ?? 0, \Nino\Modules\Members::account( $a, $pairs[0][0] ) !== null ];
} );
check( 'the leftover step takes only what belongs to nobody now: an account whose group a client holds is not touched, one whose group is another than the one that was read is not touched, and the one that fits is deleted',
	$leftover( [ [ $pa2['id'], \Nino\Modules\Crm\Clients::group( (string) $pc2['number'] ) ] ] ) === [ true, 0, true ] && $leftover( [ [ $orphan['id'], 'k-0098' ] ] ) === [ true, 0, true ] && $leftover( [ [ $club['id'], 'club' ] ] ) === [ true, 0, true ]
	&& $leftover( [ [ $orphan['id'], 'k-0099' ] ] ) === [ true, 1, false ] );
$again = ptAsk( $pw, static function( array &$a ): array {

	$done = [];
	$result = \Nino\Modules\CrmPortal\Erasure::leftover( $a, $done, [ [ 'abcdef012345', 'k-0099' ], [ 'zz', 'k-0099' ] ] );

	return [ $result, $done ];
} );
check( 'a gathered list with an entry that is no pair of an id and a group is not done, and deletes nothing', $again === [ false, [] ] );

$victim = ptClient( $pw, [ 'company' => 'Pin Victim' ] );
[ $victimAccount ] = ptMember( $pw, $victim, 'victim@client.example', 'Victim', false );
$victimGroup = \Nino\Modules\Crm\Clients::group( (string) $victim['number'] );
$finish = ptAsk( $pw, static function( array &$a ) use ( $victim, $victimAccount, $victimGroup ): array {

	\Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM client_accounts WHERE client_id = :c', [ 'c' => $victim['id'] ] );
	\Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM clients WHERE id = :c', [ 'c' => $victim['id'] ] );
	$added = 0;
	\Nino\Callbacks::registerCallback( $a, '/members/removed', static function( array &$a, array &$told ) use ( &$added, $victimGroup ): void {

		if( $added++ === 0 )
			\Nino\Modules\Members::add( $a, 'late@client.example', 'Late', $victimGroup );
	} );
	$done = [];
	$first = \Nino\Modules\CrmPortal\Erasure::finish( $a, [ 'group' => $victimGroup, 'members' => [ $victimAccount['id'] ] ], $done );
	$second = \Nino\Modules\CrmPortal\Erasure::finish( $a, [ 'group' => $victimGroup, 'members' => [ $victimAccount['id'] ] ], $done );

	return [ $first, $second, array_column( array_filter( \Nino\Modules\Members::accounts( $a ), static fn( array $account ): bool => $account['group'] === $victimGroup ), 'email' ) ];
} );
check( 'the step after the commit is done only when a second look finds no account of the group: one that appears while the others go keeps it undone, and the next time takes it', $finish === [ false, true, [] ] );

// The portal host
$pinHost = static function( array $session, string $host, string $uri ) use ( $pw ): array {
	$s = $session;

	return ptServe( $pw, $s, $uri, 'GET', [], [ 'host' => $host, 'output' => true ] );
};
ptAnswer( $pw, $pwAdmin, 'crm/settings-save', [ 'portal_host' => 'portal.example.org' ] );
check( 'the website\'s own host is no portal host: a page of the website is not marked noindex, and the portal host has the robots file',
	( $pinHost( [], 'example.org', '/' )[1]['X-Robots-Tag'] ?? '' ) === '' && $pinHost( [], 'portal.example.org', '/robots.txt' )[0] === 200 );
check( 'a path counts as one of the host only if a browser reads it as one: one slash and then a name', \Nino\Modules\CrmPortal\Host::local( '/x' ) === true && \Nino\Modules\CrmPortal\Host::local( '//evil.example' ) === false && \Nino\Modules\CrmPortal\Host::local( '/\\evil.example' ) === false && \Nino\Modules\CrmPortal\Host::local( 'x' ) === false );
ptAnswer( $pw, $pwAdmin, 'crm/settings-save', [ 'portal_host' => '' ] );

// What the fix of the status keeps
ptAsk( $pw, static fn( array &$a ): array => \Nino\Features::saveSettings( $a, 'members', [ 'paths' => [ '/other', '/second' ], 'start' => '/' ] ) );
check( 'the fix of the line portal-members is refused to an account that may not manage Members, and the settings of Members are as they were',
	ptAnswer( $pw, $pwSes['crm@example.org'], 'crm/setup', [ 'key' => 'portal-members' ] ) === '403 crm_setup_denied' && ptAsk( $pw, static fn( array &$a ): mixed => \Nino\Features::setting( $a, 'members', 'paths', [] ) ) === [ '/other', '/second' ] );
ptAnswer( $pw, $pwAdmin, 'crm/setup', [ 'key' => 'portal-members' ] );
check( 'the fix of the line portal-members adds the base to the paths of Members and keeps those that were there', ptAsk( $pw, static fn( array &$a ): mixed => \Nino\Features::setting( $a, 'members', 'paths', [] ) ) === [ '/other', '/second', '/portal' ] );

// A text that is no valid reply address is no reply address
$mailsBefore = count( $GLOBALS['ptMails'] );
ptFresh( $pw );
ptAsk( $pw, static function( array &$a ) use ( $pc2 ): void {

	\Nino\Modules\CrmPortal\Mail::problem( $a, $pc2 + [ 'title' => 'Pin Two' ], [ 'member_name' => 'Evil', 'member_email' => "evil@client.example\r\nBcc: spy@example.net" ], 'A report that is long enough', '/portal', 'Agent', gmdate( 'Y-m-d\TH:i:s\Z' ), 99 );
	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
	$request = ninoVisit( $a, '/portal', 'GET', [ 'REMOTE_ADDR' => '127.0.0.1' ] );

	foreach( \Nino\Http::prepareAfter( $a, $request ) as $work )
		$work();
} );
$lastMail = $GLOBALS['ptMails'][count( $GLOBALS['ptMails'] ) - 1] ?? [];
check( 'the address of a member that is not an address is not the reply-to of the mail to the owner: the mail goes out without one', count( $GLOBALS['ptMails'] ) === $mailsBefore + 1 && ( $lastMail['replyTo'] ?? 'unset' ) === '' );

// The form of the client with an account, while Members is off
ptSwitch( $pw, 'members', false );
$offSave = ptBody( $pw, $pwAdmin, 'crm-clients/save', [ 'company' => 'Pin Off Ltd', 'packages' => [ 'crm-portal' => [ 'email' => 'off@client.example', 'name' => 'Off' ] ] ] );
check( 'a client that is made with an account while Members is off is made, and the answer of the portal says Members is not on', ( $offSave['client']['id'] ?? 0 ) > 0 && ( $offSave['packages']['crm-portal']['refused'] ?? $offSave['answers']['crm-portal']['refused'] ?? '' ) === 'members' );
$offList = ptBody( $pw, $pwAdmin, 'crm-clients/list', [] );
$offRow = array_values( array_filter( (array) ( $offList['clients'] ?? [] ), static fn( array $row ): bool => $row['id'] === ( $offSave['client']['id'] ?? 0 ) ) )[0] ?? [];
check( 'the list of the clients says in its part of the portal that Members is off, and counts no account as on', ( $offRow['packages']['crm-portal']['members'] ?? null ) === false && ( $offRow['packages']['crm-portal']['active'] ?? null ) === 0 );
ptSwitch( $pw, 'members', true );
ninoWarnings();

echo "\nThe pins of the review: the token everywhere, the client that is off, the test phase, the host, the privacy text first\n";

// A world with no page of the portal: the token is looked at all the same
[ $np, $npSes ] = ptWorld( 'portal-nopage', [ 'basis', 'crm', 'members', 'crm-portal' ], false );
$npAdmin = $npSes['admin@example.org'];
$npClient = ptClient( $np, [ 'company' => 'No Page Ltd' ] );
[ $npAcc, $npMember ] = ptMember( $np, $npClient, 'nopage@client.example', 'No Page' );
ptBody( $np, $npAdmin, 'crm-portal/message', [ 'id' => (string) $npClient['id'], 'text' => 'A message with no page' ] );
$npSum = hash( 'sha256', 'A message with no page' );
$npDismiss = ptServe( $np, $npMember, '/.crm/portal/message/dismiss', 'POST', [ 'sha256' => $npSum ], [ 'token' => false ] );
$npWelcome = ptServe( $np, $npMember, '/.crm/portal/welcome', 'POST', [], [ 'token' => false ] );
check( 'with no page of the portal in the project a post without the token of the session writes nothing, whatever the form: the sum of a message is not put away and the welcome is not closed, and the answer is the 404 of a page that is not there',
	[ $npDismiss[0], $npWelcome[0], ptRows( $np, 'SELECT COUNT(*) AS n FROM portal_dismissals' )[0]['n'], ptRows( $np, 'SELECT welcomed FROM client_accounts WHERE member_id = :m', [ 'm' => $npAcc['id'] ] )[0]['welcomed'] ] === [ 404, 404, 0, '' ]
	&& ptServe( $np, $npMember, '/.crm/portal/message/dismiss', 'POST', [ 'sha256' => $npSum ] )[0] === 404 && ptRows( $np, 'SELECT COUNT(*) AS n FROM portal_dismissals' )[0]['n'] === 1 );

// The account of a client that is off reaches nothing, even where Members has it on
$of = ptClient( $pw, [ 'company' => 'Off Ltd', 'name' => 'Off', 'street' => 'Main 1', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE' ] );
[ $ofAcc, $ofSes ] = ptMember( $pw, $of, 'off@client.example', 'Off' );
ptAnswer( $pw, $pwAdmin, 'crm-clients/active', [ 'id' => (string) $of['id'], 'active' => false ] );
ptAsk( $pw, static fn( array &$a ): mixed => \Nino\Modules\Members::change( $a, $ofAcc['id'], [ 'active' => true ] ) );
$ofLink = ptAsk( $pw, static fn( array &$a ): string => (string) \Nino\Modules\Members::link( $a, (array) \Nino\Modules\Members::account( $a, $ofAcc['id'] ), 'send', '', true, false ) );
$ofToken = (string) preg_replace( '~^.*\?t=~', '', $ofLink );
$ofNew = [];
ptServe( $pw, $ofNew, '/.members/login?t='. $ofToken );
ptServe( $pw, $ofNew, '/.members/confirm', 'POST', [ 'token' => $ofToken ] );
$ofSignedIn = ptAsk( $pw, static fn( array &$a ): ?string => \Nino\Modules\Members::current( $a )['id'] ?? null, $ofNew );
$ofCodes = [ 'problem' => ptServe( $pw, $ofNew, '/.crm/portal/problem', 'POST', [ 'text' => 'A report of a client that is off' ] )[0], 'data' => ptServe( $pw, $ofNew, '/.crm/portal/data', 'POST', [ 'street' => 'Other 2', 'zip' => '1', 'city' => 'x', 'country' => 'DE' ] )[0],
	'language' => ptServe( $pw, $ofNew, '/.crm/portal/language', 'POST', [ 'locale' => 'en_US' ] )[0], 'welcome' => ptServe( $pw, $ofNew, '/.crm/portal/welcome', 'POST', [] )[0], 'page' => ptServe( $pw, $ofNew, '/portal', 'GET' )[0], 'projects' => ptServe( $pw, $ofNew, '/portal/projects', 'GET' )[0] ];
check( 'the account of a client that is off, switched on again in Members and signed in, reaches no page and no form of the portal: every one is the 404, nothing is kept or changed - and the client is its own again once it is switched on',
	$ofSignedIn === $ofAcc['id'] && array_values( array_unique( $ofCodes ) ) === [ 404 ] && ptRows( $pw, 'SELECT COUNT(*) AS n FROM portal_problems WHERE client_id = :c', [ 'c' => $of['id'] ] )[0]['n'] === 0
	&& ptRows( $pw, 'SELECT street FROM clients WHERE id = :c', [ 'c' => $of['id'] ] )[0]['street'] === 'Main 1' && ptAsk( $pw, static fn( array &$a ): ?string => \Nino\Modules\CrmPortal\Accounts::current( $a )['number'] ?? null, $ofNew ) === null );
ptAnswer( $pw, $pwAdmin, 'crm-clients/active', [ 'id' => (string) $of['id'], 'active' => true ] );
check( '...and switched on again the same session reads the pages as the client\'s own', ptAsk( $pw, static fn( array &$a ): ?string => \Nino\Modules\CrmPortal\Accounts::current( $a )['number'] ?? null, $ofNew ) === $of['number'] );

// The privacy text first: of the forms only the agreement, the sign-out and the language go through before it
$pf = ptClient( $pw, [ 'company' => 'First Ltd' ] );
[ $pfAcc, $pfSes ] = ptMember( $pw, $pf, 'first@client.example', 'First' );
$pfLocations = [];

foreach( [ '/.crm/portal/problem' => [ 'text' => 'A report before the text was agreed to' ], '/.crm/portal/address' => [ 'email' => 'other@client.example' ], '/.crm/portal/address/code' => [ 'code' => '123456' ], '/.crm/portal/devices' => [], '/.crm/portal/message/dismiss' => [ 'sha256' => str_repeat( 'a', 64 ) ], '/.crm/portal/welcome' => [], '/.crm/portal/data' => [ 'street' => 'S', 'zip' => '1', 'city' => 'c', 'country' => 'DE' ], '/.crm/portal/consent/revoke' => [ 'id' => '1' ] ] as $route => $post ) {

	$answer = ptServe( $pw, $pfSes, $route, 'POST', $post );
	$pfLocations[$route] = str_starts_with( (string) ( $answer[1]['Location'] ?? '' ), '/portal/privacy' ) === true ? 'privacy' : $answer[0];
}

$pfLanguage = ptServe( $pw, $pfSes, '/.crm/portal/language', 'POST', [ 'locale' => 'en_US' ] );
check( 'before the privacy text is confirmed every form of a client but the agreement, the sign-out and the language is sent to the page of the text: the report, the sign-in address and its code, the devices, the message put away, the welcome, the data and the revocation - nothing is kept, mailed or asked',
	array_values( array_unique( $pfLocations ) ) === [ 'privacy' ] && count( $pfLocations ) === 8 && $pfLanguage[0] === 303 && str_starts_with( (string) ( $pfLanguage[1]['Location'] ?? '' ), '/portal/privacy' ) === false
	&& ptRows( $pw, 'SELECT COUNT(*) AS n FROM portal_problems WHERE client_id = :c', [ 'c' => $pf['id'] ] )[0]['n'] === 0 );

// The test phase and the deletion of a client need the permission of Members as well
$wk = [ 'crm-elements@example.org' => [ 'wipe password', [ '/_admin/crm/manage', '/_admin/elements/manage' ] ], 'crm-all@example.org' => [ 'wipe all password', [ '/_admin/crm/manage', '/_admin/elements/manage', '/_admin/members/manage' ] ] ];
[ $wp, $wpSes ] = ptWorld( 'portal-wipe' );
$wpA = ptRequest( $wp );

foreach( $wk as $mail => [ $password, $perms ] )
	\Nino\Auth::insertUser( $wpA, $mail, $password, $perms );

$wpSessions = [];

foreach( $wk as $mail => [ $password ] ) {
	$b = ptRequest( $wp );
	\Nino\Auth::loginUser( $b, $mail, $password );
	$wpSessions[$mail] = $_SESSION;
}

$wpClient = ptClient( $wp, [ 'company' => 'Wipe Ltd' ] );
[ $wpAcc ] = ptMember( $wp, $wpClient, 'wipe@client.example', 'Wipe', false );
$cohort = ptAsk( $wp, static fn( array &$a ): array => \Nino\Modules\Members::add( $a, 'cohort@site.example', 'Cohort', 'k-2024' ) );
$wpWord = ptAsk( $wp, static fn( array &$a ): string => \Nino\Modules\Crm\Wipe::word( $a ) );
$withoutMembers = ptAnswer( $wp, $wpSessions['crm-elements@example.org'], 'crm/wipe', [ 'confirm' => $wpWord ] );
$deleteWithout = ptAnswer( $wp, $wpSessions['crm-elements@example.org'], 'crm-clients/delete', [ 'id' => (string) $wpClient['id'], 'confirm' => (string) $wpClient['number'] ] );
check( 'the test phase and the deletion of a client are refused to an account that may not manage the members of the website, with nothing deleted: the clients, their accounts and the account of the website\'s member in a group that looks like a client\'s are all there',
	str_starts_with( $withoutMembers, '403' ) === true && str_starts_with( $deleteWithout, '403' ) === true && ptRows( $wp, 'SELECT COUNT(*) AS n FROM clients' )[0]['n'] === 1
	&& ptAsk( $wp, static fn( array &$a ): bool => \Nino\Modules\Members::account( $a, $cohort['id'] ) !== null && \Nino\Modules\Members::account( $a, $wpAcc['id'] ) !== null ) === true );
$withMembers = ptAnswer( $wp, $wpSessions['crm-all@example.org'], 'crm/wipe', [ 'confirm' => $wpWord ] );
check( 'with that permission the test phase deletes the clients and the accounts of its clients, and the account of the website\'s member in the group k-2024, which no client ever had, stays',
	$withMembers === '200 -' && ptRows( $wp, 'SELECT COUNT(*) AS n FROM clients' )[0]['n'] === 0 && ptAsk( $wp, static fn( array &$a ): array => array_column( \Nino\Modules\Members::accounts( $a ), 'email' ) ) === [ 'cohort@site.example' ] );

// A file of Members that cannot be read is no file with no account: the gather of the test phase throws - with a row of an account and with none - and the run ends before anything is deleted; a file that is read and holds no account is nothing to gather
$readClient = ptClient( $wp, [ 'company' => 'Read Ltd' ] );
ptAsk( $wp, static function( array &$a ) use ( $readClient, $cohort ): void {

	\Nino\Modules\Members::remove( $a, $cohort['id'] );
	\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO client_accounts ( client_id, member_id ) VALUES ( :c, :m )', [ 'c' => $readClient['id'], 'm' => 'abcabcabcabc' ] );
} );
$gather = static fn(): string => ptAsk( $wp, static function( array &$a ): string {

	try {
		return json_encode( \Nino\Modules\CrmPortal\Erasure::gatherAll( $a ) ) ?: 'no';
	}
	catch( \RuntimeException $e ) {
		return 'throws';
	}
} );
$readable = $gather();
$membersPath = ptAsk( $wp, static fn( array &$a ): string => \Nino\Filesystem::path( $a, '/data/members.php' ) );
$membersText = (string) file_get_contents( $membersPath );
file_put_contents( $membersPath, "<?php return 'broken';\n" );
clearstatcache();
$brokenWithRow = $gather();
ptAsk( $wp, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM client_accounts WHERE member_id = :m', [ 'm' => 'abcabcabcabc' ] ) );
$brokenNoRow = $gather();
file_put_contents( $membersPath, $membersText );
clearstatcache();
check( 'where the file of Members cannot be read the gather of the test phase throws, with a row of an account and with none, and the run ends before anything is deleted; where it is read and holds no account it is nothing to gather - an empty answer is no answer, and no answer is not an empty one',
	$readable === '[]' && $brokenWithRow === 'throws' && $brokenNoRow === 'throws' );
ninoWarnings();

// The deletion of one client where Members cannot be read: the accounts of the client were there, the file gives none, and that is no "done" - the journal stays, and the press that comes after the file is read finishes it
$brokenClient = ptClient( $wp, [ 'company' => 'Broken Ltd' ] );
[ $brokenAcc ] = ptMember( $wp, $brokenClient, 'broken@client.example', 'Broken', false );
$membersFile = ptAsk( $wp, static fn( array &$a ): string => \Nino\Filesystem::path( $a, '/data/members.php' ) );
$savedMembers = (string) file_get_contents( $membersFile );
file_put_contents( $membersFile, "<?php return 'broken';\n" );
clearstatcache();
$brokenAnswer = ptAnswer( $wp, $wpSessions['crm-all@example.org'], 'crm-clients/delete', [ 'id' => (string) $brokenClient['id'], 'confirm' => (string) $brokenClient['number'] ] );
$brokenJournal = (int) ptRows( $wp, 'SELECT COUNT(*) AS n FROM settings WHERE key = :key', [ 'key' => 'erasing.'. $brokenClient['number'] ] )[0]['n'];
file_put_contents( $membersFile, $savedMembers );
clearstatcache();
$stillThere = in_array( $brokenAcc['id'], array_column( ptAsk( $wp, static fn( array &$a ): array => \Nino\Modules\Members::accounts( $a ) ), 'id' ), true );
$finishedAnswer = ptAnswer( $wp, $wpSessions['crm-all@example.org'], 'crm-clients/delete', [ 'number' => (string) $brokenClient['number'], 'confirm' => (string) $brokenClient['number'] ] );
ninoWarnings();
check( 'the deletion of a client while the file of Members cannot be read is not done: the answer is the step that stopped, the journal is kept and the account is in Members after the file is read - and the next press finishes it, the account and the journal are gone',
	$brokenAnswer === '500 crm_clients_delete_step' && $brokenJournal === 1 && $stillThere === true && str_starts_with( $finishedAnswer, '200' ) === true
	&& in_array( $brokenAcc['id'], array_column( ptAsk( $wp, static fn( array &$a ): array => \Nino\Modules\Members::accounts( $a ) ), 'id' ), true ) === false
	&& (int) ptRows( $wp, 'SELECT COUNT(*) AS n FROM settings WHERE key = :key', [ 'key' => 'erasing.'. $brokenClient['number'] ] )[0]['n'] === 0 );

// The file of Members that cannot be read, and the deletion of a client whose group holds an account that has no row - what a process that ended in the middle of an invitation leaves: that is no "done" either, and the account is still there once the file is read; and the press after a press that took the last account of the site away and ended before its journal did is done, since the file is read and holds none
[ $ur, $urSes ] = ptWorld( 'portal-unread' );
$urA = ptRequest( $ur );
\Nino\Auth::insertUser( $urA, 'crm-unread@example.org', 'unread password', [ '/_admin/crm/manage', '/_admin/elements/manage', '/_admin/members/manage' ] );
$urB = ptRequest( $ur );
\Nino\Auth::loginUser( $urB, 'crm-unread@example.org', 'unread password' );
$urAdmin = $_SESSION;
$urFile = ptAsk( $ur, static fn( array &$a ): string => \Nino\Filesystem::path( $a, '/data/members.php' ) );
$urAccounts = static fn(): array => ptAsk( $ur, static fn( array &$a ): array => array_column( \Nino\Modules\Members::accounts( $a ), 'email' ) );
$urJournal = static fn( array $client ): int => (int) ptRows( $ur, 'SELECT COUNT(*) AS n FROM settings WHERE key = :key', [ 'key' => 'erasing.'. $client['number'] ] )[0]['n'];
$urDelete = static fn( array $client, bool $finish = false ): string => ptAnswer( $ur, $urAdmin, 'crm-clients/delete', ( $finish === true ? [ 'number' => (string) $client['number'] ] : [ 'id' => (string) $client['id'] ] ) + [ 'confirm' => (string) $client['number'] ] );

// E2: the account of the group has no row
$urStray = ptClient( $ur, [ 'company' => 'Stray Ltd' ] );
$strayAcc = ptAsk( $ur, static fn( array &$a ): array => \Nino\Modules\Members::add( $a, 'stray@client.example', 'Stray', \Nino\Modules\Crm\Clients::group( (string) $urStray['number'] ) ) );
$urSaved = (string) file_get_contents( $urFile );
file_put_contents( $urFile, "<?php return 'broken';\n" );
clearstatcache();
$strayBroken = $urDelete( $urStray );
$strayJournal = $urJournal( $urStray );
file_put_contents( $urFile, $urSaved );
clearstatcache();
$strayStill = $urAccounts();
$strayFinished = $urDelete( $urStray, true );
check( 'the deletion of a client whose group holds an account with no row, while the file of Members cannot be read, is not done - the step that stopped, the journal is kept - and the account is still in Members once the file is read; the press after that finishes it and the account goes with the group',
	$strayBroken === '500 crm_clients_delete_step' && $strayJournal === 1 && $strayStill === [ 'stray@client.example' ] && str_starts_with( $strayFinished, '200' ) === true && $urAccounts() === [] && $urJournal( $urStray ) === 0 );

// E3: the press that took the last account of the site away and ended before the journal went
$urLast = ptClient( $ur, [ 'company' => 'Last Ltd' ] );
[ $lastAcc ] = ptMember( $ur, $urLast, 'last@client.example', 'Last', false );
$urSaved = (string) file_get_contents( $urFile );
file_put_contents( $urFile, "<?php return 'broken';\n" );
clearstatcache();
$lastBroken = $urDelete( $urLast );
file_put_contents( $urFile, $urSaved );
clearstatcache();
ptAsk( $ur, static fn( array &$a ): string => \Nino\Modules\Members::remove( $a, $lastAcc['id'] ) );
$lastAccounts = $urAccounts();
$lastFinished = $urDelete( $urLast, true );
check( 'the press that comes after one that took the last account of the site away and ended before its journal did - the file is read and holds no account at all - finishes the deletion: 200, the journal is gone',
	$lastBroken === '500 crm_clients_delete_step' && $lastAccounts === [] && str_starts_with( $lastFinished, '200' ) === true && $urJournal( $urLast ) === 0 && ninoWarnings() === [] );

// The two forms that Members never writes - an array without its list of accounts, and an entry that is no account - are a file that cannot be read as well: the deletion of a client is not done and the gather of the test phase throws, and once the file is as Members wrote it the press finishes
foreach( [ 'an array without its list of accounts' => "<?php return [];\n", 'an entry that is no account' => "<?php return [ 'accounts' => [ 'abcabcabcabc' => 'no' ] ];\n" ] as $formName => $formText ) {

	$formClient = ptClient( $ur, [ 'company' => 'Form Ltd' ] );
	$formGood = (string) file_get_contents( $urFile );
	file_put_contents( $urFile, $formText );
	clearstatcache();
	$formDelete = $urDelete( $formClient );
	$formGather = ptAsk( $ur, static function( array &$a ): string {

		try {
			return json_encode( \Nino\Modules\CrmPortal\Erasure::gatherAll( $a ) ) ?: 'no';
		}
		catch( \RuntimeException $e ) {
			return 'throws';
		}
	} );
	$formJournal = $urJournal( $formClient );
	file_put_contents( $urFile, $formGood );
	clearstatcache();
	$formFinished = $urDelete( $formClient, true );
	check( 'a file of Members that is '. $formName. ' is no file with no account: the deletion of a client is the step that stopped with its journal kept, the gather of the test phase throws, and the press after the file is as Members wrote it finishes the deletion',
		[ $formDelete, $formGather, $formJournal, str_starts_with( $formFinished, '200' ), $urJournal( $formClient ), ninoWarnings() === [] ] === [ '500 crm_clients_delete_step', 'throws', 1, true, 0, true ] );
}

// The fix of the line portal-members is no button for an account that may not manage Members, and the line says why
ptAsk( $pw, static fn( array &$a ): array => \Nino\Features::saveSettings( $a, 'members', [ 'paths' => [], 'start' => '/' ] ) );
$statusRows = static fn( array $session ): array => ptBody( $pw, $session, 'crm/status' )['lines'] ?? [];
$fixLine = static fn( array $session ): array => array_values( array_filter( $statusRows( $session ), static fn( array $line ): bool => ( $line['key'] ?? '' ) === 'portal-members' ) )[0] ?? [];
check( 'the line portal-members is red for everybody and offers its fix to an account that may manage Members only: the account of the CRM alone has no button, and the sentence of its line says that the right is the reason',
	( $fixLine( $pwSes['crm@example.org'] )['state'] ?? '' ) === 'missing' && ( $fixLine( $pwSes['crm@example.org'] )['fixable'] ?? true ) === false && ( $fixLine( $pwSes['crm@example.org'] )['detail'] ?? '' ) === shippedWord( 'portal.status-members-perm' ) && shippedWord( 'portal.status-members-perm' ) !== shippedWord( 'portal.status-members-missing' )
	&& ( $fixLine( $pwAdmin )['state'] ?? '' ) === 'missing' && ( $fixLine( $pwAdmin )['fixable'] ?? false ) === true );
check( '...and the press that is made all the same is the refusal the core gives for a fix that lacks a right (403 crm_setup_denied): nothing is written to the settings of Members',
	ptAnswer( $pw, $pwSes['crm@example.org'], 'crm/setup', [ 'key' => 'portal-members' ] ) === '403 crm_setup_denied' && ptAsk( $pw, static fn( array &$a ): mixed => \Nino\Features::setting( $a, 'members', 'paths', [] ) ) === [] );
ptAnswer( $pw, $pwAdmin, 'crm/setup', [ 'key' => 'portal-members' ] );
ptAsk( $pw, static fn( array &$a ): array => \Nino\Features::saveSettings( $a, 'members', [ 'paths' => [ '/other', '/second' ], 'start' => '/' ] ) );
check( 'the row of an account at a client is the row of that account and that client: the account of the other client, an account that has no row and a client that has none are not it',
	ptAsk( $pw, static function( array &$a ) use ( $pc1, $pc2, $pa2 ): array {

		$pdo = \Nino\Modules\Crm\Db::pdo( $a );

		return [ \Nino\Modules\CrmPortal\Accounts::holds( $pdo, (int) $pc2['id'], $pa2['id'] ), \Nino\Modules\CrmPortal\Accounts::holds( $pdo, (int) $pc1['id'], $pa2['id'] ), \Nino\Modules\CrmPortal\Accounts::holds( $pdo, (int) $pc2['id'], 'ffffffffffff' ), \Nino\Modules\CrmPortal\Accounts::holds( $pdo, 99999, $pa2['id'] ),
			\Nino\Modules\CrmPortal\Accounts::there( $pdo, (int) $pc2['id'] ), \Nino\Modules\CrmPortal\Accounts::there( $pdo, 99999 ) ];
	} ) === [ true, false, false, false, true, false ] );

// The mail to the owner about a changed sign-in address has a cap of its own, apart from the mails about the data: six changes of the data are five mails, and the address that is changed after them is still told
$capClient = ptClient( $pw, [ 'company' => 'Cap Ltd', 'street' => 'Cap 0', 'zip' => '80331', 'city' => 'Muenchen', 'country' => 'DE' ] );
[ $capAcc, $capSes ] = ptMember( $pw, $capClient, 'cap@client.example', 'Cap' );
ptServe( $pw, $capSes, '/.crm/portal/privacy', 'POST', [ 'shown' => \Nino\Modules\CrmPortal\Privacy::hash( ptAsk( $pw, static fn( array &$a ): string => \Nino\Modules\CrmPortal\Privacy::text( $a ) ) ), 'agree' => '1' ] );
ptFresh( $pw );
$GLOBALS['ptMails'] = [];

for( $n = 1; $n <= 6; $n++ )
	ptServe( $pw, $capSes, '/.crm/portal/data', 'POST', [ 'company' => 'Cap Ltd', 'street' => 'Cap '. $n, 'zip' => '80331', 'city' => 'Muenchen', 'country' => 'DE' ] );

$dataMails = count( $ownerMails() );
ptFresh( $pw );
$GLOBALS['ptMails'] = [];
ptServe( $pw, $capSes, '/.crm/portal/address', 'POST', [ 'email' => 'cap2@client.example' ] );
$capCode = preg_match( '~>\s*([0-9]{3} [0-9]{3})\s*</p>~', (string) ( array_values( array_filter( $GLOBALS['ptMails'], static fn( array $mail ): bool => $mail['to'] === 'cap2@client.example' ) )[0]['body'] ?? '' ), $capFound ) === 1 ? str_replace( ' ', '', $capFound[1] ) : '';
ptServe( $pw, $capSes, '/.crm/portal/address/code', 'POST', [ 'code' => $capCode ] );
check( 'the data that a member changes six times are five mails to the owner and no more, and the sign-in address that the member changes after that is told all the same: the cap of the one is not the cap of the other',
	$dataMails === 5 && $capCode !== '' && count( array_filter( $ownerMails(), static fn( array $mail ): bool => str_contains( (string) $mail['body'], 'cap@client.example' ) === true && str_contains( (string) $mail['body'], 'cap2@client.example' ) === true ) ) === 1 );

// The write transaction of the portal: a step that answers false is taken back whole and is the answer, a step that throws is taken back and the throwable goes on, and a COMMIT that the database refuses (a key that is deferred to the commit) is taken back as well and tells the step's undo what the step answered
$undone = [];
$ran = ptAsk( $pw, static function( array &$a ) use ( &$undone ): array {

	$put = static fn( \PDO $pdo, string $name ): int|false => $pdo->exec( 'INSERT INTO portal_state ( name, value ) VALUES ( \''. $name. '\', \'x\' )' );
	$undo = static function( mixed $answer ) use ( &$undone ): void {
		$undone[] = $answer;
	};
	$out = [];
	$out['false'] = \Nino\Modules\CrmPortal\Write::run( $a, static function( \PDO $pdo ) use ( $put ): bool {

		$put( $pdo, 'pin-false' );

		return false;
	}, $undo );

	try {
		\Nino\Modules\CrmPortal\Write::run( $a, static function( \PDO $pdo ) use ( $put ): string {

			$put( $pdo, 'pin-throw' );

			throw new \LogicException( 'the step threw' );
		}, $undo );
		$out['throw'] = 'none';
	}
	catch( \LogicException $e ) {
		$out['throw'] = 'thrown';
	}

	try {
		\Nino\Modules\CrmPortal\Write::run( $a, static function( \PDO $pdo ) use ( $put ): string {

			$pdo->exec( 'PRAGMA defer_foreign_keys = ON' );
			$pdo->exec( 'INSERT INTO portal_messages ( client_id, text, written ) VALUES ( 987654, \'x\', \'y\' )' );
			$put( $pdo, 'pin-commit' );

			return 'made';
		}, $undo );
		$out['commit'] = 'none';
	}
	catch( \PDOException $e ) {
		$out['commit'] = 'refused';
	}

	$out['kept'] = \Nino\Modules\CrmPortal\Write::run( $a, static function( \PDO $pdo ) use ( $put ): string {

		$put( $pdo, 'pin-kept' );

		return 'kept';
	}, $undo );
	$out['rows'] = array_column( \Nino\Modules\Crm\Db::rows( $a, 'SELECT name FROM portal_state WHERE name LIKE \'pin-%\' ORDER BY name' ), 'name' );
	$out['message'] = (int) \Nino\Modules\Crm\Db::row( $a, 'SELECT COUNT(*) AS n FROM portal_messages WHERE client_id = 987654' )['n'];

	return $out;
} );
check( 'a step of the write transaction that answers false is taken back whole and is the answer, one that throws is taken back and the throwable goes on, and a COMMIT that the database refuses is taken back with the undo of the step told what it answered: only the step that went through is kept, and the undo of the others is not called',
	$ran === [ 'false' => false, 'throw' => 'thrown', 'commit' => 'refused', 'kept' => 'kept', 'rows' => [ 'pin-kept' ], 'message' => 0 ] && $undone === [ 'made' ] && ninoWarnings() === [] );

// The sign-in of a member of the website is not the portal host's
ptFresh( $pw );
ptAnswer( $pw, $pwAdmin, 'crm/settings-save', [ 'portal_host' => 'portal.example.org' ] );
$club2 = ptAsk( $pw, static fn( array &$a ): array => \Nino\Modules\Members::add( $a, 'club2@site.example', 'Club Two', 'club' ) );
$clubUrl = ptAsk( $pw, static fn( array &$a ): string => (string) \Nino\Modules\Members::link( $a, (array) \Nino\Modules\Members::account( $a, $club2['id'] ), 'send', '', true, false ) );
$clientUrl = ptAsk( $pw, static function( array &$a ) use ( $pa2 ): string {

	$made = \Nino\Modules\CrmPortal\Accounts::resend( $a, (array) \Nino\Modules\CrmPortal\Accounts::accountOf( $a, 2, $pa2['id'] ), false );

	return (string) $made;
} );
check( 'with a portal host set the sign-in link of a member of the website - no client\'s - stays on the website, and the one the portal makes for an account of a client is the portal host\'s', str_starts_with( $clubUrl, 'https://example.org/.members/login?t=' ) === true && str_starts_with( $clientUrl, 'https://portal.example.org/.members/login?t=' ) === true );
ptAnswer( $pw, $pwAdmin, 'crm/settings-save', [ 'portal_host' => '' ] );

// Mails about changed data: a few an hour for an account
ptFresh( $pw );
$limited = [];
ptAsk( $pw, static function( array &$a ) use ( $pc2, &$limited ): void {

	for( $n = 0; $n < 7; $n++ )
		$limited[] = \Nino\Modules\CrmPortal\Mail::dataChanged( $a, $pc2 + [ 'title' => 'Pin Two' ], [ 'city' => [ 'a', 'b' ] ], [ 'id' => 'fedcbafedcba', 'email' => 'cap@client.example', 'name' => 'Cap' ] );
} );
ninoWarnings();
check( 'the mails that tell the owner a client changed its data are five an hour for one account, as the reports are: the sixth and the seventh are refused with the word limit', array_slice( array_map( 'strval', $limited ), 5 ) === [ 'limit', 'limit' ] && (int) $limited[0] >= 0 && (int) $limited[4] >= 0 );

echo "\nThe structure of the source\n";

$sources = [];

foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $catalogue. '/CrmPortal', \FilesystemIterator::SKIP_DOTS ) ) as $file )
	if( str_ends_with( (string) $file->getPathname(), '.php' ) === true && str_contains( (string) $file->getPathname(), '/CrmPortal/tests/' ) === false )
		$sources[substr( (string) $file->getPathname(), strlen( $catalogue. '/CrmPortal/' ) )] = (string) file_get_contents( (string) $file->getPathname() );

$code = static fn( string $text ): string => (string) preg_replace( [ '~/\*.*?\*/~s', '~^\s*//.*$~m', "~'(?:[^'\\\\\\\\]|\\\\\\\\.)*'~s" ], [ '', '', "''" ], $text );
$offending = static function( string $pattern ) use ( $sources, $code ): array {

	$found = [];

	foreach( $sources as $name => $text )
		if( preg_match( $pattern, $code( $text ) ) !== 0 )
			$found[] = $name;

	return $found;
};
$offendingText = static function( string $pattern ) use ( $sources ): array {

	$found = [];

	foreach( $sources as $name => $text )
		if( preg_match( $pattern, (string) preg_replace( [ '~/\*.*?\*/~s', '~^\s*//.*$~m' ], '', $text ) ) !== 0 )
			$found[] = $name;

	return $found;
};
check( 'the source of the package was read: the manifest, the class and the parts', count( $sources ) >= 20 && isset( $sources['CrmPortal.php'], $sources['feature.php'], $sources['Erasure/Erasure.php'] ) );
check( 'no part keeps state in a static property: a property of a class is never static', $offending( '/\b(?:public|protected|private)\s+(?:readonly\s+)?static\s+(?:\??[A-Za-z\\\\]+\s+)?\$|\bstatic\s+(?:\??[A-Za-z\\\\]+\s+)?\$[A-Za-z_]+\s*(?:=|;)/' ) === [] );
check( 'no part opens the database of the CRM itself: no PDO, no SQLite3, no file function on it - only what the core hands out', $offending( '/new\s+\\\\?(?:PDO|SQLite3)\b|\bsqlite:|crm\.sqlite|(?<![:>\w$])(?<!function )(?:fopen|file_get_contents|file_put_contents|copy|rename|unlink|hash_file|finfo_open)\s*\(/' ) === [] );
check( 'no part calls is_callable', $offending( '/\bis_callable\s*\(/' ) === [] );
check( 'no arrow function of the package captures the app data: the body of each is read as tokens, and none names $appData', ( function() use ( $sources ): bool {

	foreach( $sources as $text ) {

		$tokens = token_get_all( $text );

		foreach( $tokens as $at => $token ) {

			if( is_array( $token ) === false || $token[0] !== T_FN )
				continue;

			$depth = 0;

			for( $to = $at + 1; $to < count( $tokens ); $to++ ) {

				$each = $tokens[$to];

				if( is_string( $each ) === true && in_array( $each, [ '(', '[', '{' ], true ) === true )
					$depth++;
				elseif( is_string( $each ) === true && in_array( $each, [ ')', ']', '}' ], true ) === true )
					$depth--;

				if( $depth < 0 || ( $depth === 0 && ( $each === ',' || $each === ';' ) ) )
					break;

				if( is_array( $each ) === true && $each[0] === T_VARIABLE && $each[1] === '$appData' )
					return false;
			}
		}
	}

	return true;
} )() );
check( 'no part names a package that is not a dependency: no Files, Review, Events, Sign, Pdf, Documents, Dates or Workshops', $offendingText( '/\\\\Nino\\\\Modules\\\\Crm(?:Files|Review|Events|Sign|Pdf|Documents|Dates|Workshops)\b|[\'"]crm-(?:files|review|events|sign|pdf|documents|dates|workshops)[\'"]/' ) === [] );
check( 'the mails of the package are the kernel\'s CLIENT mails with a key below the key of the package, never OWNER or SYSTEM, and with no expiry', ( function() use ( $sources ): bool {

	$mail = $sources['Mail/Mail.php'];
	$bare = (string) preg_replace( '~/\*.*?\*/~s', '', $mail );

	return str_contains( $bare, 'Mail::CLIENT' ) === true && str_contains( $bare, 'Mail::OWNER' ) === false && str_contains( $bare, 'Mail::SYSTEM' ) === false && str_contains( $bare, "'expires'" ) === false
		&& substr_count( $bare, "\\Nino\\Modules\\CrmPortal::KEY. '/" ) === 4;
} )() );
check( 'every registration at the core names its package: each call of an add function of the core up to its semicolon holds the package', ( function() use ( $sources, $code ): bool {

	$count = 0;

	foreach( $sources as $text ) {

		$bare = (string) preg_replace( [ '~/\*.*?\*/~s', '~^\s*//.*$~m' ], '', $text );

		if( preg_match_all( '/(?:Erasure|Wipe|Records|Api|Status|Settings|Logbook|Mail|Surface|Db)::add\w*\s*\([^;]*;/s', $bare, $calls ) === 0 )
			continue;

		foreach( $calls[0] as $call ) {

			$count++;

			if( str_contains( $call, 'package' ) === false && str_contains( $call, 'CrmPortal::KEY' ) === false )
				return false;
		}
	}

	return $count >= 12;
} )() );

echo "\nThe writes of the portal against the deletion of a client, in a second process\n";

[ $race, $raceSessions ] = ptWorld( 'portal-race' );
$raceAdmin = $raceSessions['admin@example.org'];
ptAnswer( $race, $raceAdmin, 'crm/setup', [ 'key' => 'portal-members' ] );
ptAsk( $race, static fn( array &$a ): bool => \Nino\Modules\Crm\Settings::set( $a, 'privacy_text', 'The text of the race' ) === true );
$raceShown = \Nino\Modules\CrmPortal\Privacy::hash( 'The text of the race' );
$GLOBALS['raceShownText'] = $raceShown;
$signals = sys_get_temp_dir(). '/nino-crm-portal-signals-'. bin2hex( random_bytes( 6 ) );
mkdir( $signals, 0755, true );
$GLOBALS['ptSandboxes'][] = $signals;
$log = $signals. '/worker.log';
// The transport takes no mail in either process of the races: what a round leaves waiting in the outbox is a mail that nothing took back
$process = proc_open( [ PHP_BINARY, '-d', 'error_reporting=-1', __FILE__, 'race-worker', $features, $race, $signals ], [ 0 => [ 'file', '/dev/null', 'r' ], 1 => [ 'file', $log, 'w' ], 2 => [ 'file', $log, 'a' ] ], $pipes, null, [ 'NINO_ROOT' => $root, 'PATH' => (string) getenv( 'PATH' ), 'PT_HOLD_MAIL' => '1', 'PROBE_SIGNALS' => $signals ] );
check( 'the second process of the races is started', is_resource( $process ) === true );

$ops = [ 'message', 'dismiss', 'problem', 'privacy', 'invite', 'data' ];
$orders = [ 'op first', 'delete first', 'together' ];
$rounds = 252;
$bad = [];
$seen = [];
$until = static function( string $file ) use ( $signals ): ?array {

	$stop = microtime( true ) + 120;

	while( is_file( $signals. '/'. $file ) === false ) {

		if( microtime( true ) > $stop )
			return null;

		usleep( 200 );
	}

	return (array) json_decode( (string) file_get_contents( $signals. '/'. $file ), true );
};
$deleteIt = static fn( array $client, array $o = [] ): string => ptAnswer( $race, $raceAdmin, 'crm-clients/delete', [ 'id' => (string) $client['id'], 'confirm' => (string) $client['number'] ], $o );

putenv( 'PT_HOLD_MAIL=1' );

for( $round = 1; $round <= $rounds; $round++ ) {

	$op = $ops[( $round - 1 ) % count( $ops )];
	$order = $orders[intdiv( $round - 1, count( $ops ) ) % count( $orders )];
	ptFresh( $race );
	$client = ptClient( $race, [ 'company' => 'Race '. $round ] );
	$session = [];
	$sum = '';

	if( in_array( $op, [ 'dismiss', 'problem', 'privacy', 'data' ], true ) === true )
		[ , $session ] = ptMember( $race, $client, 'member'. $round. '@client.example', 'Member '. $round );

	// The forms of the portal are for a client that has taken note of the privacy text; the form of the agreement itself is the thing the round does
	if( in_array( $op, [ 'dismiss', 'problem', 'data' ], true ) === true )
		ptServe( $race, $session, '/.crm/portal/privacy', 'POST', [ 'shown' => $raceShown, 'agree' => '1' ] );

	if( $op === 'dismiss' ) {
		ptBody( $race, $raceSessions['crm@example.org'], 'crm-portal/message', [ 'id' => (string) $client['id'], 'text' => 'Message '. $round ] );
		$sum = hash( 'sha256', 'Message '. $round );
	}

	file_put_contents( $signals. '/round-'. $round. '.json', json_encode( [ 'op' => $op, 'client' => $client + [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $client['number'] ) ], 'session' => $session, 'sum' => $sum, 'shown' => $raceShown ] ) );
	$deleted = '';

	if( $order === 'op first' ) {
		touch( $signals. '/go-'. $round );
		$result = $until( 'result-'. $round. '.json' );
		$deleted = $deleteIt( $client );
	}
	elseif( $order === 'delete first' ) {
		$deleted = $deleteIt( $client );
		touch( $signals. '/go-'. $round );
		$result = $until( 'result-'. $round. '.json' );
	}
	elseif( $op === 'data' ) {

		// The two orders in equal numbers, with signal files: the form is held before the write of the data - the deletion goes first - or after it, before its mail - the deletion goes between the write and the mail
		$together = ( $together ?? 0 ) + 1;
		$place = $together % 2 === 1 ? 'after-data' : 'before-data';
		ptArm( $signals, $place );
		touch( $signals. '/go-'. $round );
		$until( 'held-'. $place );
		$deleted = $deleteIt( $client );
		unlink( $signals. '/hold-'. $place );
		touch( $signals. '/release-'. $place );
		$result = $until( 'result-'. $round. '.json' );
	}
	else {

		// Once the signal is given before the deletion has started its request, once from inside the request that is to delete: the two processes start in either order
		if( $round % 2 === 1 ) {
			touch( $signals. '/go-'. $round );
			$deleted = $deleteIt( $client );
		}
		else
			$deleted = $deleteIt( $client, [ 'hook' => static function() use ( $signals, $round ): void { touch( $signals. '/go-'. $round ); } ] );

		$result = $until( 'result-'. $round. '.json' );
	}

	$answer = (string) ( $result['result'] ?? 'none' );
	$seen[$op. ' / '. $order][$answer] = ( $seen[$op. ' / '. $order][$answer] ?? 0 ) + 1;
	$rows = ptRows( $race, 'SELECT ( SELECT COUNT(*) FROM clients WHERE id = :c ) AS client' .
		', ( SELECT COUNT(*) FROM client_accounts WHERE client_id NOT IN ( SELECT id FROM clients ) ) AS accounts' .
		', ( SELECT COUNT(*) FROM portal_messages WHERE client_id NOT IN ( SELECT id FROM clients ) ) AS messages' .
		', ( SELECT COUNT(*) FROM portal_problems WHERE client_id NOT IN ( SELECT id FROM clients ) ) AS problems' .
		', ( SELECT COUNT(*) FROM portal_dismissals WHERE member_id NOT IN ( SELECT member_id FROM client_accounts ) ) AS dismissals' .
		', ( SELECT COUNT(*) FROM records WHERE client_id NOT IN ( SELECT id FROM clients ) ) AS records' .
		', ( SELECT COUNT(*) FROM logbook WHERE client_id IS NOT NULL AND client_id NOT IN ( SELECT id FROM clients ) ) AS logbook', [ 'c' => $client['id'] ] )[0];
	$left = ptAsk( $race, static function( array &$a ) use ( $client ): int {

		$group = \Nino\Modules\Crm\Clients::group( (string) $client['number'] );

		return count( array_filter( \Nino\Modules\Members::accounts( $a ), static fn( array $account ): bool => $account['group'] === $group ) );
	} );
	$allowed = match( $order ) {
		'op first'		=> [ 'message' => [ 'ok' ], 'invite' => [ 'ok' ], 'dismiss' => [ '303' ], 'problem' => [ '303' ], 'privacy' => [ '303' ], 'data' => [ '303' ] ][$op],
		'delete first'	=> [ 'message' => [ 'unknown' ], 'invite' => [ 'unknown' ], 'dismiss' => [ '404' ], 'problem' => [ '404' ], 'privacy' => [ '404' ], 'data' => [ '404' ] ][$op],
		default				=> [ 'message' => [ 'ok', 'unknown' ], 'invite' => [ 'ok', 'unknown' ], 'dismiss' => [ '303', '404' ], 'problem' => [ '303', '404' ], 'privacy' => [ '303', '404' ], 'data' => [ '303', '404' ] ][$op],
	};

	// A mail of the client that waits in the outbox, or a row that keeps its key, is one that nothing took back
	$mailsLeft = ptAsk( $race, static fn( array &$a ): array => [ \Nino\Mail::queued( $a )['waiting'], count( \Nino\Modules\CrmPortal\Mail::kept( $a ) ) ] );

	if( in_array( $answer, $allowed, true ) === false || ( $result['warnings'] ?? [ 'none' ] ) !== [] || str_starts_with( $deleted, '200' ) === false || (int) $rows['client'] !== 0 || array_sum( array_slice( $rows, 1 ) ) !== 0 || $left !== 0 || $mailsLeft !== [ 0, 0 ] )
		$bad[] = '#'. $round. ' '. $op. ' / '. $order. ': '. $answer. ' '. $deleted. ' '. json_encode( $rows ). ' accounts left '. $left. ' mails and rows left '. json_encode( $mailsLeft ). ' '. json_encode( $result['warnings'] ?? null );
}


putenv( 'PT_HOLD_MAIL' );

// The windows held open: a real second process waits at a place of the copy of the code under test while the first does the other thing
$rw = $race;
$once = static function( array $job, string $hold = '', array $more = [] ) use ( $features, $root, $signals, $rw ): array {

	static $count = 0;
	$count++;
	$file = $signals. '/once-'. $count. '.json';
	file_put_contents( $file, json_encode( $job ) );
	$env = [ 'NINO_ROOT' => $root, 'PATH' => (string) getenv( 'PATH' ), 'PROBE_SIGNALS' => $signals ] + $more;
	$process = proc_open( [ PHP_BINARY, '-d', 'error_reporting=-1', __FILE__, 'race-once', $features, $rw, $signals, $file ], [ 0 => [ 'file', '/dev/null', 'r' ], 1 => [ 'file', $signals. '/once-'. $count. '.log', 'w' ], 2 => [ 'file', $signals. '/once-'. $count. '.log', 'a' ] ], $pipes, null, $env );

	return [ $process, $file ];
};
$gets = static function( string $file ) use ( $signals ): bool {

	$stop = microtime( true ) + 120;

	while( is_file( $file ) === false ) {

		if( microtime( true ) > $stop )
			return false;

		usleep( 200 );
	}

	return true;
};
$finish = static function( array $started ) use ( $gets ): array {

	$gets( $started[1]. '.result' );
	proc_close( $started[0] );

	return (array) json_decode( (string) @file_get_contents( $started[1]. '.result' ), true );
};
$anew = static function( string $name ) use ( $race, $raceSessions, $signals ): array {

	ptFresh( $race );
	$client = ptClient( $race, [ 'company' => 'Hold '. $name ] );
	[ $account, $session ] = ptMember( $race, $client, strtolower( str_replace( ' ', '', $name ) ). '@client.example', $name );
	ptServe( $race, $session, '/.crm/portal/privacy', 'POST', [ 'shown' => $GLOBALS['raceShownText'], 'agree' => '1' ] );

	return [ $client, $account, $session ];
};
$leftOf = static function( array $client, array $emails ) use ( $race ): array {

	return ptAsk( $race, static function( array &$a ) use ( $client, $emails ): array {

		$group = \Nino\Modules\Crm\Clients::group( (string) $client['number'] );
		$accounts = array_filter( \Nino\Modules\Members::accounts( $a ), static fn( array $account ): bool => $account['group'] === $group || in_array( $account['email'], $emails, true ) === true );
		$rows = \Nino\Modules\Crm\Db::row( $a, 'SELECT ( SELECT COUNT(*) FROM clients WHERE id = :c ) AS client, ( SELECT COUNT(*) FROM portal_problems WHERE client_id = :c ) AS problems, ( SELECT COUNT(*) FROM client_accounts WHERE client_id = :c ) AS accounts, ( SELECT COUNT(*) FROM logbook WHERE client_id = :c ) AS logbook', [ 'c' => $client['id'] ] );

		return [ 'members' => array_values( array_column( $accounts, 'email' ) ), 'rows' => array_map( 'intval', (array) $rows ) ];
	} );
};
$none = [ 'members' => [], 'rows' => [ 'client' => 0, 'problems' => 0, 'accounts' => 0, 'logbook' => 0 ] ];
$serial = [];

// A report and the line of its logbook are one transaction: the deletion that comes while the line is being written waits and takes both with the client
[ $hc, $ha, $hs ] = $anew( 'Hold Report' );
ptArm( $signals, 'logbook' );
$worker1 = $once( [ 'op' => 'problem', 'session' => $hs, 'client' => $hc ] );
$gets( $signals. '/held-logbook' );
$delete1 = $once( [ 'op' => 'delete', 'client' => $hc, 'admin' => $raceAdmin, 'started' => $signals. '/started-1' ] );
$gets( $signals. '/started-1' );
unlink( $signals. '/hold-logbook' );
touch( $signals. '/release-logbook' );
$r1 = $finish( $worker1 );
$d1 = $finish( $delete1 );
$serial['report, then deletion'] = [ $r1['result'] ?? '', substr( (string) ( $d1['result'] ?? '' ), 0, 3 ), $leftOf( $hc, [] ) === $none, $r1['warnings'] ?? [ 'none' ] ];
check( 'a report that is held between the look at the client and the line of its logbook, while the client is deleted: the report was first - it is answered, and it goes with the client, so that no row of the report or of the logbook of the client is left', $serial['report, then deletion'] === [ '303', '200', true, [] ] );

[ $hc, $ha, $hs ] = $anew( 'Hold Gone' );
ptArm( $signals, 'before-problem' );
$worker2 = $once( [ 'op' => 'problem', 'session' => $hs, 'client' => $hc ] );
$gets( $signals. '/held-before-problem' );
$deletedFirst = substr( $deleteIt( $hc ), 0, 3 );
unlink( $signals. '/hold-before-problem' );
touch( $signals. '/release-before-problem' );
$r2 = $finish( $worker2 );
check( 'a report that is held before its transaction while the client is deleted: the deletion was first - the report is the 404 of a page that is not there, and nothing of it, not a row of the logbook either, is left of a client that is gone',
	[ $deletedFirst, $r2['result'] ?? '', $leftOf( $hc, [] ) === $none, $r2['warnings'] ?? [ 'none' ] ] === [ '200', '404', true, [] ] );

// The account of Members that is linked to a client and moved into its group: the row, the move and the commit are one step
[ $hc ] = $anew( 'Hold Link' );
$loose = ptAsk( $race, static fn( array &$a ): array => \Nino\Modules\Members::add( $a, 'looselink@site.example', 'Loose Link', 'club' ) );
ptArm( $signals, 'before-link' );
$worker3 = $once( [ 'op' => 'link', 'client' => $hc, 'member' => $loose['id'] ] );
$gets( $signals. '/held-before-link' );
$deletedFirst = substr( $deleteIt( $hc ), 0, 3 );
unlink( $signals. '/hold-before-link' );
touch( $signals. '/release-before-link' );
$r3 = $finish( $worker3 );
check( 'an account that is linked while its client is deleted - the deletion first: the answer is that the client is not there, the account is where it was, in its own group, and no row of the client is left',
	[ $deletedFirst, $r3['result'] ?? '', ptAsk( $race, static fn( array &$a ): string => (string) \Nino\Modules\Members::account( $a, $loose['id'] )['group'] ), ptRows( $race, 'SELECT COUNT(*) AS n FROM client_accounts WHERE member_id = :m', [ 'm' => $loose['id'] ] )[0]['n'] ] === [ '200', 'unknown', 'club', 0 ] );

[ $hc ] = $anew( 'Hold Move' );
$loose2 = ptAsk( $race, static fn( array &$a ): array => \Nino\Modules\Members::add( $a, 'loosemove@site.example', 'Loose Move', 'club' ) );
ptArm( $signals, 'in-link' );
$worker4 = $once( [ 'op' => 'link', 'client' => $hc, 'member' => $loose2['id'] ] );
$gets( $signals. '/held-in-link' );
$delete4 = $once( [ 'op' => 'delete', 'client' => $hc, 'admin' => $raceAdmin, 'started' => $signals. '/started-4' ] );
$gets( $signals. '/started-4' );
unlink( $signals. '/hold-in-link' );
touch( $signals. '/release-in-link' );
$r4 = $finish( $worker4 );
$d4 = $finish( $delete4 );
check( 'an account that is linked while its client is deleted - the link first, held after the move into the group and before the commit: it is linked, and the deletion that waited takes the client, the row and the account with it, so that no account is left in the group of a client that is gone',
	[ $r4['result'] ?? '', substr( (string) ( $d4['result'] ?? '' ), 0, 3 ), $leftOf( $hc, [ 'loosemove@site.example' ] ) === $none ] === [ 'ok', '200', true ] );

// The agreement to the privacy text, the message to a client and the message put away: held after the look at the client or the account, before the write
[ $hc, $ha, $hs ] = $anew( 'Hold Privacy' );
ptServe( $race, $hs, '/.crm/portal/privacy', 'GET' );
ptArm( $signals, 'before-privacy' );
$worker7 = $once( [ 'op' => 'privacy', 'session' => $hs, 'client' => $hc, 'shown' => $raceShown ] );
$gets( $signals. '/held-before-privacy' );
$deletedFirst = substr( $deleteIt( $hc ), 0, 3 );
unlink( $signals. '/hold-before-privacy' );
touch( $signals. '/release-before-privacy' );
$r7 = $finish( $worker7 );
check( 'an agreement to the privacy text that is held while the client is deleted - the deletion first: the answer is the 404 of a page that is not there and no record of the client is left',
	[ $deletedFirst, $r7['result'] ?? '', ptRows( $race, 'SELECT COUNT(*) AS n FROM records WHERE client_id = :c', [ 'c' => $hc['id'] ] )[0]['n'], $r7['warnings'] ?? [ 'none' ] ] === [ '200', '404', 0, [] ] );

[ $hc ] = $anew( 'Hold Message' );
ptArm( $signals, 'before-message' );
$worker8 = $once( [ 'op' => 'message', 'client' => $hc ] );
$gets( $signals. '/held-before-message' );
$deletedFirst = substr( $deleteIt( $hc ), 0, 3 );
unlink( $signals. '/hold-before-message' );
touch( $signals. '/release-before-message' );
$r8 = $finish( $worker8 );
check( 'the message to a client that is written while the client is deleted - the deletion first: the answer is that the client is not there, and no row of a message is left',
	[ $deletedFirst, $r8['result'] ?? '', ptRows( $race, 'SELECT COUNT(*) AS n FROM portal_messages WHERE client_id = :c', [ 'c' => $hc['id'] ] )[0]['n'] ] === [ '200', 'unknown', 0 ] );

[ $hc, $ha, $hs ] = $anew( 'Hold Dismiss' );
ptBody( $race, $raceSessions['crm@example.org'], 'crm-portal/message', [ 'id' => (string) $hc['id'], 'text' => 'A message to put away' ] );
ptArm( $signals, 'before-dismiss' );
$worker9 = $once( [ 'op' => 'dismiss', 'session' => $hs, 'client' => $hc, 'sum' => hash( 'sha256', 'A message to put away' ) ] );
$gets( $signals. '/held-before-dismiss' );
$deletedFirst = substr( $deleteIt( $hc ), 0, 3 );
unlink( $signals. '/hold-before-dismiss' );
touch( $signals. '/release-before-dismiss' );
$r9 = $finish( $worker9 );
check( 'a message that is put away while the client and its account are deleted - the deletion first: the answer is the 404 of a client that is not there, and no sum of a message is kept for an account that is gone',
	[ $deletedFirst, $r9['result'] ?? '', ptRows( $race, 'SELECT COUNT(*) AS n FROM portal_dismissals WHERE member_id = :m', [ 'm' => $ha['id'] ] )[0]['n'] ] === [ '200', '404', 0 ] );

// The invitation: the account is made in Members after the look at the client and before the commit
[ $hc ] = $anew( 'Hold Invite' );
ptArm( $signals, 'before-invite' );
$worker5 = $once( [ 'op' => 'invite', 'client' => $hc + [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $hc['number'] ) ], 'email' => 'invitegone@client.example' ] );
$gets( $signals. '/held-before-invite' );
$deletedFirst = substr( $deleteIt( $hc ), 0, 3 );
unlink( $signals. '/hold-before-invite' );
touch( $signals. '/release-before-invite' );
$r5 = $finish( $worker5 );
check( 'an invitation that is held before its transaction while the client is deleted - the deletion first: the answer is that the client is not there, and no account of Members is made for it, in the group of a client that is gone or anywhere',
	[ $deletedFirst, $r5['result'] ?? '', $leftOf( $hc, [ 'invitegone@client.example' ] ) === $none ] === [ '200', 'unknown', true ] );

[ $hc ] = $anew( 'Hold Invite Two' );
ptArm( $signals, 'in-invite' );
$worker6 = $once( [ 'op' => 'invite', 'client' => $hc + [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $hc['number'] ) ], 'email' => 'invitefirst@client.example' ] );
$gets( $signals. '/held-in-invite' );
$delete6 = $once( [ 'op' => 'delete', 'client' => $hc, 'admin' => $raceAdmin, 'started' => $signals. '/started-6' ] );
$gets( $signals. '/started-6' );
unlink( $signals. '/hold-in-invite' );
touch( $signals. '/release-in-invite' );
$r6 = $finish( $worker6 );
$d6 = $finish( $delete6 );
check( 'an invitation that is held after the account is made and its row written, before the commit, while the client is deleted - the invitation first: the deletion waits and takes the account with it, no account of Members is left',
	[ $r6['result'] ?? '', substr( (string) ( $d6['result'] ?? '' ), 0, 3 ), $leftOf( $hc, [ 'invitefirst@client.example' ] ) === $none ] === [ 'ok', '200', true ] );

// A client that is deleted and replaced: a request that was begun for a client is held, the client is deleted, a new client is made and the request goes on. The id of a client is given once, and nothing of the request is for the new client
$reborn = static function( string $name, string $hold, callable $jobOf ) use ( $once, $gets, $finish, $anew, $deleteIt, $signals, $race ): array {

	[ $client, $account, $session ] = $anew( $name );
	$job = $jobOf( $client, $account, $session );
	ptArm( $signals, $hold );
	$worker = $once( $job );
	$gets( $signals. '/held-'. $hold );
	$deleted = substr( $deleteIt( $client ), 0, 3 );
	$new = ptClient( $race, [ 'company' => 'New of '. $name ] );
	unlink( $signals. '/hold-'. $hold );
	touch( $signals. '/release-'. $hold );

	return [ $finish( $worker ), $new, $client, $account, $deleted ];
};
$rowsOf = static fn( array $new, string $table ): int => (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM '. $table. ' WHERE client_id = :c', [ 'c' => $new['id'] ] )[0]['n'];

[ $r, $new, $old, , $deleted ] = $reborn( 'Reborn Report', 'before-problem', static fn( array $c, array $a, array $s ): array => [ 'op' => 'problem', 'session' => $s, 'client' => $c ] );
check( 'a report that was begun for a client that is deleted and replaced by a new client before it is written is the 404 of a page that is not there, and no report and no line of a logbook is the new client\'s', [ $deleted, $r['result'] ?? '', $rowsOf( $new, 'portal_problems' ), (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM logbook WHERE client_id = :c AND source = \'crm-portal\'', [ 'c' => $new['id'] ] )[0]['n'], $r['warnings'] ?? [ 'none' ] ] === [ '200', '404', 0, 0, [] ] );

[ $r, $new, , , $deleted ] = $reborn( 'Reborn Agree', 'before-privacy', static fn( array $c, array $a, array $s ): array => [ 'op' => 'privacy', 'session' => $s, 'client' => $c, 'shown' => $raceShown ] );
check( 'the agreement to the privacy text that was begun for a client that is deleted and replaced by a new client before it is written is the 404, and no record is the new client\'s', [ $deleted, $r['result'] ?? '', $rowsOf( $new, 'records' ), $r['warnings'] ?? [ 'none' ] ] === [ '200', '404', 0, [] ] );

[ $r, $new, , , $deleted ] = $reborn( 'Reborn Message', 'before-message', static fn( array $c, array $a, array $s ): array => [ 'op' => 'message', 'client' => $c ] );
check( 'the message of the owner that was written for a client that is deleted and replaced by a new client before it is stored is the answer that the client is not there, and no message is the new client\'s', [ $deleted, $r['result'] ?? '', $rowsOf( $new, 'portal_messages' ) ] === [ '200', 'unknown', 0 ] );

[ $r, $new, , $acc, $deleted ] = $reborn( 'Reborn Dismiss', 'before-dismiss', static function( array $c, array $a, array $s ) use ( $race, $raceSessions ): array {

	ptBody( $race, $raceSessions['crm@example.org'], 'crm-portal/message', [ 'id' => (string) $c['id'], 'text' => 'A message of the old client' ] );

	return [ 'op' => 'dismiss', 'session' => $s, 'client' => $c, 'sum' => hash( 'sha256', 'A message of the old client' ) ];
} );
check( 'a message put away by an account of a client that is deleted and replaced by a new client before it is stored is kept for nobody', [ $deleted, ptRows( $race, 'SELECT COUNT(*) AS n FROM portal_dismissals WHERE member_id = :m', [ 'm' => $acc['id'] ] )[0]['n'] ] === [ '200', 0 ] );

$consentOf = static function( array $client, array $account ) use ( $race ): int {

	return (int) ptAsk( $race, static function( array &$a ) use ( $client, $account ): int {

		$made = \Nino\Modules\CrmPortal\Write::run( $a, static function( \PDO $pdo ) use ( &$a, $client, $account ): array|false {

			$given = \Nino\Modules\CrmPortal\Consent::give( $a, $pdo, $client, [ 'id' => $account['id'], 'email' => 'x@client.example', 'name' => 'X' ], 'social', '', [ 'ip' => '127.0.0.1', 'agent' => 'Smoke' ] );

			return is_array( $given ) === true ? $given : false;
		} );

		return is_array( $made ) === true ? (int) $made['id'] : 0;
	} );
};
ptAsk( $race, static fn( array &$a ): bool => \Nino\Modules\Crm\Settings::set( $a, 'consent_social', 'I allow the use of the work for references.' ) === true );
[ $r, $new, , , $deleted ] = $reborn( 'Reborn Revoke', 'before-revoke', static function( array $c, array $a, array $s ) use ( $consentOf ): array {

	return [ 'op' => 'revoke', 'session' => $s, 'client' => $c, 'consent' => $consentOf( $c, $a ) ];
} );
check( 'the revocation of a consent that was begun for a client that is deleted and replaced by a new client before it is written is the 404, and no revocation is the new client\'s', [ $deleted, $r['result'] ?? '', $rowsOf( $new, 'records' ) ] === [ '200', '404', 0 ] );

[ $r, $new, , , $deleted ] = $reborn( 'Reborn Invite', 'before-invite', static fn( array $c, array $a, array $s ): array => [ 'op' => 'invite', 'client' => $c + [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $c['number'] ) ], 'email' => 'reborninvite@client.example' ] );
check( 'an invitation that was begun for a client that is deleted and replaced by a new client before it is made is the answer that the client is not there: no account of Members is made, and no row is the new client\'s',
	[ $deleted, $r['result'] ?? '', $rowsOf( $new, 'client_accounts' ), ptAsk( $race, static fn( array &$a ): array => array_column( array_filter( \Nino\Modules\Members::accounts( $a ), static fn( array $account ): bool => $account['email'] === 'reborninvite@client.example' ), 'email' ) ) ] === [ '200', 'unknown', 0, [] ] );

$looseRe = ptAsk( $race, static fn( array &$a ): array => \Nino\Modules\Members::add( $a, 'looseborn@site.example', 'Loose Born', 'club' ) );
[ $r, $new, , , $deleted ] = $reborn( 'Reborn Link', 'before-link', static fn( array $c, array $a, array $s ): array => [ 'op' => 'link', 'client' => $c, 'member' => $looseRe['id'] ] );
check( 'an account that is linked to a client that is deleted and replaced by a new client before it is linked is the answer that the client is not there, and the account stays in the group it has - the new client has no row of it',
	[ $deleted, $r['result'] ?? '', $rowsOf( $new, 'client_accounts' ), ptAsk( $race, static fn( array &$a ): string => (string) \Nino\Modules\Members::account( $a, $looseRe['id'] )['group'] ) ] === [ '200', 'unknown', 0, 'club' ] );

// A consent is given for the account of the client it was given with: the account of another client is none of it, and nothing is kept
[ $g1, $ga1 ] = $anew( 'Give One' );
[ $g2, $ga2 ] = $anew( 'Give Two' );
$gave = static fn( array $client, array $account ) => ptAsk( $race, static function( array &$a ) use ( $client, $account ): array|string|false {

	return \Nino\Modules\CrmPortal\Write::run( $a, static function( \PDO $pdo ) use ( &$a, $client, $account ): array|string {

		return \Nino\Modules\CrmPortal\Consent::give( $a, $pdo, $client, [ 'id' => $account['id'], 'email' => 'x@client.example', 'name' => 'X' ], 'social', '', [ 'ip' => '127.0.0.1', 'agent' => 'Smoke' ] );
	} );
} );
$givenWrong = $gave( $g1, $ga2 );
$givenRight = $gave( $g1, $ga1 );
check( 'a consent that is given in a transaction of another package is kept for the account of the client and for no other: the account of another client is answered gone and no record is made, the account of the client has its record',
	$givenWrong === 'gone' && is_array( $givenRight ) === true && array_column( ptRows( $race, 'SELECT client_id, COUNT(*) AS n FROM records WHERE kind = \'consent\' AND client_id IN ( :a, :b ) GROUP BY client_id', [ 'a' => $g1['id'], 'b' => $g2['id'] ] ), 'n', 'client_id' ) === [ $g1['id'] => 1 ] );

// What a process that ended between the move of an account into the group of a client and the COMMIT leaves: the account is in the group with no row, listed as unlinked, taken into the client by account-link without a move, and taken away with the group when the client is deleted
[ $hc ] = $anew( 'Leftover' );
$group = \Nino\Modules\Crm\Clients::group( (string) $hc['number'] );
$left1 = ptAsk( $race, static fn( array &$a ): array => \Nino\Modules\Members::add( $a, 'leftover1@site.example', 'Leftover One', $group ) );
$left2 = ptAsk( $race, static fn( array &$a ): array => \Nino\Modules\Members::add( $a, 'leftover2@site.example', 'Leftover Two', $group ) );
$listed = array_column( ptBody( $race, $raceAdmin, 'crm-portal/unlinked' )['accounts'] ?? [], 'id' );
$taken = ptAnswer( $race, $raceAdmin, 'crm-portal/account-link', [ 'id' => (string) $hc['id'], 'account' => $left1['id'] ] );
check( 'an account that is in the group of a client and has no row is listed as unlinked, and account-link takes it into the client where it is without moving it: it has its row and the group it was in',
	in_array( $left1['id'], $listed, true ) === true && in_array( $left2['id'], $listed, true ) === true && $taken === '200 -'
	&& (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM client_accounts WHERE member_id = :m AND client_id = :c', [ 'm' => $left1['id'], 'c' => $hc['id'] ] )[0]['n'] === 1
	&& ptAsk( $race, static fn( array &$a ): string => (string) \Nino\Modules\Members::account( $a, $left1['id'] )['group'] ) === $group );
check( '...and the deletion of the client takes both away with the group, the one with a row and the one with none, so that no account is left in the group of a client that is gone', substr( $deleteIt( $hc ), 0, 3 ) === '200' && $leftOf( $hc, [ 'leftover1@site.example', 'leftover2@site.example' ] ) === $none );

// Two links of one account at once are one after the other: the second one finds the first one's
[ $c1 ] = $anew( 'Link One' );
[ $c2 ] = $anew( 'Link Two' );
$twice = ptAsk( $race, static fn( array &$a ): array => \Nino\Modules\Members::add( $a, 'linktwice@site.example', 'Link Twice', 'club' ) );
ptArm( $signals, 'before-link' );
$first = $once( [ 'op' => 'link', 'client' => $c1, 'member' => $twice['id'] ] );
$gets( $signals. '/held-before-link' );
unlink( $signals. '/hold-before-link' );
$second = $once( [ 'op' => 'link', 'client' => $c2, 'member' => $twice['id'] ] );
$secondDone = $finish( $second );
touch( $signals. '/release-before-link' );
$firstDone = $finish( $first );
check( 'two links of one account to two clients at once are one after the other: the one that came first holds it, the other is told a client holds it already, and the account is in the group of the first and the row is the first\'s',
	[ $secondDone['result'] ?? '', $firstDone['result'] ?? '', ptAsk( $race, static fn( array &$a ): string => (string) \Nino\Modules\Members::account( $a, $twice['id'] )['group'] ), (int) ptRows( $race, 'SELECT client_id FROM client_accounts WHERE member_id = :m', [ 'm' => $twice['id'] ] )[0]['client_id'] ]
		=== [ 'ok', 'held', \Nino\Modules\Crm\Clients::group( (string) $c2['number'] ), (int) $c2['id'] ] );

// Every other write of a member for the account of its client, held before its transaction - for the data, before the look at the row or before the write of the core, which cannot be in a transaction - while the client is deleted: the deletion is first, and the answer is the 404 of a client that is not there
foreach( [ [ 'Language', 'language', 'before-language' ], [ 'Welcome', 'welcome', 'before-welcome' ], [ 'Address', 'address', 'before-address' ], [ 'Code', 'code', 'before-code' ], [ 'Devices', 'devices', 'before-devices' ], [ 'Data Look', 'data', 'before-data-look' ], [ 'Data', 'data', 'before-data' ] ] as [ $label, $op, $hold ] ) {

	[ $hc, , $hs ] = $anew( 'Gone '. $label );
	ptArm( $signals, $hold );
	$worker = $once( [ 'op' => $op, 'session' => $hs, 'client' => $hc ] );
	$gets( $signals. '/held-'. $hold );
	$deletedFirst = substr( $deleteIt( $hc ), 0, 3 );
	unlink( $signals. '/hold-'. $hold );
	touch( $signals. '/release-'. $hold );
	$done = $finish( $worker );
	check( 'a '. $op. ' of a member that is held at '. $hold. ' while its client is deleted: the deletion was first - the answer is the 404 of a client that is not there, nothing of it is left of a client that is gone, and no warning was raised',
		[ $deletedFirst, $done['result'] ?? '', $leftOf( $hc, [] ) === $none, $done['warnings'] ?? [ 'none' ] ] === [ '200', '404', true, [] ] );
}

// The box of the form of the data that asks for a code to the address of the client: the data are saved, and the question for the code is a write for the account in a transaction of its own - held before it while the client is deleted, the answer is the 404 and no code is asked for
$boxClient = ptClient( $race, [ 'company' => 'Hold Box', 'email' => 'boxclient@client.example' ] );
[ , $boxSession ] = ptMember( $race, $boxClient, 'boxmember@client.example', 'Box Member' );
ptServe( $race, $boxSession, '/.crm/portal/privacy', 'POST', [ 'shown' => $GLOBALS['raceShownText'], 'agree' => '1' ] );
ptArm( $signals, 'before-box' );
$boxWorker = $once( [ 'op' => 'box', 'session' => $boxSession, 'client' => $boxClient ] );
$gets( $signals. '/held-before-box' );
$boxDeleted = substr( $deleteIt( $boxClient ), 0, 3 );
unlink( $signals. '/hold-before-box' );
touch( $signals. '/release-before-box' );
$boxDone = $finish( $boxWorker );
check( 'the question for a code that the box of the form of the data asks, held before its transaction while the client is deleted: the data are saved, and the answer is the one of a form that was saved with no second step - 303, not the 404 of a client that is not there - and no warning was raised',
	[ $boxDeleted, $boxDone['result'] ?? '', $boxDone['warnings'] ?? [ 'none' ] ] === [ '200', '303', [] ] );

// ...and where the account is taken out of its client, not the client deleted: the data are saved all the same, and the answer says it - saved, with no second step - and not that the client is not there
$boxTwo = ptClient( $race, [ 'company' => 'Hold Box Two', 'email' => 'boxclient2@client.example' ] );
[ $boxTwoAcc, $boxTwoSession ] = ptMember( $race, $boxTwo, 'boxmember2@client.example', 'Box Member Two' );
ptServe( $race, $boxTwoSession, '/.crm/portal/privacy', 'POST', [ 'shown' => $GLOBALS['raceShownText'], 'agree' => '1' ] );
ptArm( $signals, 'before-box' );
$boxTwoWorker = $once( [ 'op' => 'box', 'session' => $boxTwoSession, 'client' => $boxTwo ] );
$gets( $signals. '/held-before-box' );
$boxTwoRemoved = ptAnswer( $race, $raceAdmin, 'crm-portal/account-remove', [ 'id' => (string) $boxTwo['id'], 'account' => $boxTwoAcc['id'] ] );
unlink( $signals. '/hold-before-box' );
touch( $signals. '/release-before-box' );
$boxTwoDone = $finish( $boxTwoWorker );
check( 'the question for a code that the box asks, held while the account is taken out of its client after the data were saved: the answer is the one of a form that was saved - 303, not the 404 of a client that is not there - and the data are saved',
	[ $boxTwoRemoved, $boxTwoDone['result'] ?? '', ptRows( $race, 'SELECT company FROM clients WHERE id = :c', [ 'c' => $boxTwo['id'] ] )[0]['company'] ?? '', $boxTwoDone['warnings'] ?? [ 'none' ] ] === [ '200 -', '303', 'Box Co', [] ] );

// ...and where the database is held by another process when the code is asked for: the data are saved, and the answer is the one of a form that was saved - 303 - and not an exception
$boxThree = ptClient( $race, [ 'company' => 'Hold Box Three', 'email' => 'boxclient3@client.example' ] );
[ , $boxThreeSession ] = ptMember( $race, $boxThree, 'boxmember3@client.example', 'Box Member Three' );
ptServe( $race, $boxThreeSession, '/.crm/portal/privacy', 'POST', [ 'shown' => $GLOBALS['raceShownText'], 'agree' => '1' ] );
[ $holder ] = $anew( 'Box Holder' );
ptArm( $signals, 'before-box' );
$boxThreeWorker = $once( [ 'op' => 'box', 'session' => $boxThreeSession, 'client' => $boxThree ] );
$gets( $signals. '/held-before-box' );
ptArm( $signals, 'in-invite' );
$holderWorker = $once( [ 'op' => 'invite', 'client' => $holder + [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $holder['number'] ) ], 'email' => 'boxguest@client.example' ] );
$gets( $signals. '/held-in-invite' );
unlink( $signals. '/hold-before-box' );
touch( $signals. '/release-before-box' );
$boxThreeDone = $finish( $boxThreeWorker );
unlink( $signals. '/hold-in-invite' );
touch( $signals. '/release-in-invite' );
$holderDone = $finish( $holderWorker );
check( 'the question for a code that the box asks, while another process holds the database for longer than the connection waits: the data are saved and the answer is the one of a form that was saved - 303, no exception - with no second step',
	[ $boxThreeDone['result'] ?? '', ptRows( $race, 'SELECT company FROM clients WHERE id = :c', [ 'c' => $boxThree['id'] ] )[0]['company'] ?? '', $holderDone['result'] ?? '', $boxThreeDone['warnings'] ?? [ 'none' ] ] === [ '303', 'Box Co', 'ok', [] ] );

// An account that Members loses while its link waits for the transaction is the answer that Members has no such account
[ $hc ] = $anew( 'Link Vanish' );
$vanish = ptAsk( $race, static fn( array &$a ): array => \Nino\Modules\Members::add( $a, 'linkvanish@site.example', 'Link Vanish', 'club' ) );
ptArm( $signals, 'before-link' );
$vanishWorker = $once( [ 'op' => 'link', 'client' => $hc, 'member' => $vanish['id'] ] );
$gets( $signals. '/held-before-link' );
ptAsk( $race, static fn( array &$a ): string => \Nino\Modules\Members::remove( $a, $vanish['id'] ) );
unlink( $signals. '/hold-before-link' );
touch( $signals. '/release-before-link' );
$vanishDone = $finish( $vanishWorker );
check( 'an account that is taken out of Members while its link waits for the write transaction is the answer that Members has no such account, and no row of it is the client\'s',
	[ $vanishDone['result'] ?? '', (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM client_accounts WHERE member_id = :m', [ 'm' => $vanish['id'] ] )[0]['n'] ] === [ 'member', 0 ] );

// An invitation for a client that is gone makes no account of Members at all: the look at the client comes before the account is made, so that no account is made and taken away - which '/members/removed' would tell
[ $ig ] = $anew( 'Invite Gone' );
$deleteIt( $ig );
$igSeen = [];
$igAnswer = ptAsk( $race, static function( array &$a ) use ( $ig, &$igSeen ): string {

	\Nino\Callbacks::registerCallback( $a, '/members/removed', static function( array &$appData, array &$told ) use ( &$igSeen ): void {
		$igSeen[] = (string) ( $told['email'] ?? '' );
	} );
	$made = \Nino\Modules\CrmPortal\Accounts::invite( $a, $ig + [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $ig['number'] ) ], 'invitegone@client.example', 'Invite Gone', false );

	return is_array( $made ) === true ? 'ok' : $made;
} );
check( 'an invitation for a client that is deleted is the answer that the client is not there before any account is made: Members is told of no account that was made and taken away, and none is left',
	[ $igAnswer, $igSeen, ptAsk( $race, static fn( array &$a ): array => array_column( array_filter( \Nino\Modules\Members::accounts( $a ), static fn( array $account ): bool => $account['email'] === 'invitegone@client.example' ), 'email' ) ) ] === [ 'unknown', [], [] ] );

// The same writes, held at the same places, while the account is taken out of its client - the client stays: the account is not the client's by the time the write is made, and the answer is the 404 of an account that is none, with nothing written
foreach( [ [ 'Language', 'language', 'before-language' ], [ 'Welcome', 'welcome', 'before-welcome' ], [ 'Data', 'data', 'before-data-look' ], [ 'Report', 'problem', 'before-problem' ], [ 'Dismiss', 'dismiss', 'before-dismiss' ] ] as [ $label, $op, $hold ] ) {

	[ $hc, $ha, $hs ] = $anew( 'Removed '. $label );
	ptBody( $race, $raceSessions['crm@example.org'], 'crm-portal/message', [ 'id' => (string) $hc['id'], 'text' => 'A message to put away' ] );
	ptArm( $signals, $hold );
	$worker = $once( [ 'op' => $op, 'session' => $hs, 'client' => $hc, 'sum' => hash( 'sha256', 'A message to put away' ) ] );
	$gets( $signals. '/held-'. $hold );
	$removed = ptAnswer( $race, $raceAdmin, 'crm-portal/account-remove', [ 'id' => (string) $hc['id'], 'account' => $ha['id'] ] );
	unlink( $signals. '/hold-'. $hold );
	touch( $signals. '/release-'. $hold );
	$done = $finish( $worker );
	$kept = ptRows( $race, 'SELECT ( SELECT COUNT(*) FROM portal_problems WHERE member_id = :m ) AS problems, ( SELECT COUNT(*) FROM portal_dismissals WHERE member_id = :m ) AS dismissals, ( SELECT company FROM clients WHERE id = :c ) AS company, ( SELECT COUNT(*) FROM client_accounts WHERE member_id = :m ) AS accounts', [ 'm' => $ha['id'], 'c' => $hc['id'] ] )[0];
	check( 'a '. $op. ' of a member that is held at '. $hold. ' while the account is taken out of its client: the answer is the 404 of an account that is none, and nothing is written - no report, no sum, no change of the data of the client that stays',
		[ $removed, $done['result'] ?? '', $kept, $done['warnings'] ?? [ 'none' ] ] === [ '200 -', '404', [ 'problems' => 0, 'dismissals' => 0, 'company' => 'Hold Removed '. $label, 'accounts' => 0 ], [] ] );
}

// The limit of the look before the write of the core: the account that is taken out of its client between the look and Clients::change() still makes the one change of the data that it began - the transaction of the core cannot be joined
[ $hc, $ha, $hs ] = $anew( 'Limit Data' );
ptArm( $signals, 'before-data' );
$limitWorker = $once( [ 'op' => 'data', 'session' => $hs, 'client' => $hc ] );
$gets( $signals. '/held-before-data' );
$limitRemoved = ptAnswer( $race, $raceAdmin, 'crm-portal/account-remove', [ 'id' => (string) $hc['id'], 'account' => $ha['id'] ] );
unlink( $signals. '/hold-before-data' );
touch( $signals. '/release-before-data' );
$limitDone = $finish( $limitWorker );
check( 'the data that a member posts, held between the look at its account and the write of the core while the account is taken out of its client, are written once and the answer is the one of a post that went through: that is the limit of the look, which the docblock of the form says',
	[ $limitRemoved, $limitDone['result'] ?? '', ptRows( $race, 'SELECT company FROM clients WHERE id = :c', [ 'c' => $hc['id'] ] )[0]['company'] ?? '', $limitDone['warnings'] ?? [ 'none' ] ] === [ '200 -', '303', 'Stale Co', [] ] );

// The data of a client are not written to a client that is made after the deletion of the one the member began for
[ $r, $new, , , $deleted ] = $reborn( 'Reborn Data', 'before-data', static fn( array $c, array $a, array $s ): array => [ 'op' => 'data', 'session' => $s, 'client' => $c ] );
check( 'the data that a member posts for a client that is deleted while the post is held and replaced by a new client are the 404, and nothing of them is the data of the new client',
	[ $deleted, $r['result'] ?? '', ptAsk( $race, static fn( array &$a ): array => array_intersect_key( (array) \Nino\Modules\Crm\Clients::get( $a, (int) $new['id'] ), [ 'company' => 1, 'street' => 1, 'city' => 1 ] ) ) ] === [ '200', '404', [ 'company' => 'New of Reborn Data', 'street' => '', 'city' => '' ] ] );

// The cap of the reports is counted in the transaction that writes the report: the sixth report that was begun when there were four is one too many
[ $hc, $ha, $hs ] = $anew( 'Cap Race' );

for( $n = 1; $n <= 4; $n++ )
	ptServe( $race, $hs, '/.crm/portal/problem', 'POST', [ 'text' => 'A report of the cap, number '. $n. ', long enough' ] );

ptArm( $signals, 'before-problem' );
$capWorker = $once( [ 'op' => 'problem', 'session' => $hs, 'client' => $hc ] );
$gets( $signals. '/held-before-problem' );
unlink( $signals. '/hold-before-problem' );
$fifth = ptServe( $race, $hs, '/.crm/portal/problem', 'POST', [ 'text' => 'A report of the cap, number 5, long enough' ] );
touch( $signals. '/release-before-problem' );
$capDone = $finish( $capWorker );
// The mails to the owner that the cap of mails an hour of the kernel refuses are a warning of the core. A kernel that writes a line to the log where the work it was asked to do after a response is dropped - the redirect of a report has no body -
// raises that line here as well. This pin may raise these two and no other
$capWarnings = array_unique( array_map( static fn( string $warning ): string => str_contains( $warning, 'was refused by the cap of mails an hour' ) === true || str_starts_with( $warning, 'Work after the response is dropped for this request' ) === true ? 'cap of mails' : $warning, ninoWarnings() ) );
check( 'two reports of one account at once, the fifth and one that was begun when there were four: one is kept and the other is told the cap is reached, so that five reports are kept and no more',
	[ $fifth[0], $capDone['result'] ?? '', (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM portal_problems WHERE member_id = :m', [ 'm' => $ha['id'] ] )[0]['n'], array_diff( $capWarnings, [ 'cap of mails' ] ), array_diff( (array) ( $capDone['warnings'] ?? [ 'none' ] ), [ 'Crm: the mail about the problem report was refused by the cap of mails an hour' ] ) ] === [ 303, '303', 5, [], [] ] );

// A write transaction that is held open holds the other writers of the CRM: what waits for it longer than the connection waits is answered as a busy database - a deletion, an action of the owner of the portal and every form of the portal with a 503 and Retry-After - and never as "there is none" or as a failure that is nobody's; nothing of it is written, in Members as well, and the one that held the transaction goes on to its end
[ $hc ] = $anew( 'Busy Invite' );
[ $other ] = $anew( 'Busy Other' );
[ $bc, $ba, $bs ] = $anew( 'Busy Forms' );
[ , , $bsGerman ] = $anew( 'Busy German' );
[ $boc, $boa ] = $anew( 'Busy Master' );
[ $brc, $bra ] = $anew( 'Busy Remove' );
$ownerState = static fn(): array => ptAsk( $race, static fn( array &$a ): array => [
	'email' => \Nino\Modules\Members::account( $a, $boa['id'] )['email'] ?? null,
	'client' => \Nino\Modules\Crm\Db::row( $a, 'SELECT email FROM clients WHERE id = :c', [ 'c' => $boc['id'] ] )['email'] ?? null,
	'removable' => \Nino\Modules\Members::account( $a, $bra['id'] )['email'] ?? null,
	'row' => (int) \Nino\Modules\Crm\Db::row( $a, 'SELECT COUNT(*) AS n FROM client_accounts WHERE member_id = :m', [ 'm' => $bra['id'] ] )['n'],
] );
$ownerBefore = $ownerState();
ptAsk( $race, static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Language::of( $a, $ba['id'] ) === '' && \Nino\Modules\Crm\Db::exec( $a, 'UPDATE client_accounts SET locale = :l WHERE member_id = :m', [ 'l' => 'en_US', 'm' => $ba['id'] ] ) === 1 );
// The page that answers says the sentence: the template of the page holds the word, so that a page without it is red here
$busyPageSays = str_contains( (string) file_get_contents( dirname( __DIR__ ). '/install/templates/page-portal-busy.tpl' ), '[[/feature/crm-portal/form/busy]]' );
$busyWords = [ 'en_US' => (string) ( ( include dirname( __DIR__ ). '/install/text/en_US.php' )['[[/feature/crm-portal/form/busy]]'] ?? '' ), 'de_DE' => (string) ( ( include dirname( __DIR__ ). '/install/text/de_DE.php' )['[[/feature/crm-portal/form/busy]]'] ?? '' ) ];
ptBody( $race, $raceSessions['crm@example.org'], 'crm-portal/message', [ 'id' => (string) $bc['id'], 'text' => 'A message to put away while busy' ] );
$bSum = hash( 'sha256', 'A message to put away while busy' );
$bState = static fn(): array => ptAsk( $race, static fn( array &$a ): array => [
	'problems' => (int) \Nino\Modules\Crm\Db::row( $a, 'SELECT COUNT(*) AS n FROM portal_problems WHERE client_id = :c', [ 'c' => $bc['id'] ] )['n'],
	'dismissals' => (int) \Nino\Modules\Crm\Db::row( $a, 'SELECT COUNT(*) AS n FROM portal_dismissals WHERE member_id = :m', [ 'm' => $ba['id'] ] )['n'],
	'row' => \Nino\Modules\Crm\Db::row( $a, 'SELECT locale, welcomed FROM client_accounts WHERE member_id = :m', [ 'm' => $ba['id'] ] ),
	'client' => array_intersect_key( (array) \Nino\Modules\Crm\Clients::get( $a, (int) $bc['id'] ), [ 'company' => 1, 'street' => 1, 'city' => 1 ] ),
	'account' => \Nino\Modules\Members::account( $a, $ba['id'] ),
	'mails' => \Nino\Mail::queued( $a ),
] );
$busyBefore = $bState();
ptArm( $signals, 'in-invite' );
$busyWorker = $once( [ 'op' => 'invite', 'client' => $hc + [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $hc['number'] ) ], 'email' => 'busyguest@client.example' ] );
$gets( $signals. '/held-in-invite' );
$busyAnswer = $deleteIt( $other );
$otherStays = (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM clients WHERE id = :c', [ 'c' => $other['id'] ] )[0]['n'];
$busyApi = [
	ptAnswer( $race, $raceSessions['crm@example.org'], 'crm-portal/message', [ 'id' => (string) $bc['id'], 'text' => 'Another text, while busy' ] ),
	ptAnswer( $race, $raceSessions['crm@example.org'], 'crm-portal/invite', [ 'id' => (string) $bc['id'], 'email' => 'busyapi@client.example', 'name' => 'Busy', 'notify' => true ] ),
];
$busyOwner = [
	ptAnswer( $race, $raceAdmin, 'crm-portal/account-email', [ 'id' => (string) $boc['id'], 'member' => $boa['id'], 'email' => 'busymasternew@client.example', 'master' => true ] ),
	ptAnswer( $race, $raceAdmin, 'crm-portal/account-remove', [ 'id' => (string) $brc['id'], 'account' => $bra['id'] ] ),
];
$ownerAfter = $ownerState();
$busyForms = [];

foreach( [
	[ 'problem', '/.crm/portal/problem', [ 'text' => 'A report that is made while the database is busy' ] ],
	[ 'dismiss', '/.crm/portal/message/dismiss', [ 'sha256' => $bSum ] ],
	[ 'language', '/.crm/portal/language', [ 'locale' => 'en_US' ] ],
	[ 'welcome', '/.crm/portal/welcome', [] ],
	[ 'devices', '/.crm/portal/devices', [] ],
	[ 'address', '/.crm/portal/address', [ 'email' => 'busynew@client.example' ] ],
	[ 'code', '/.crm/portal/address/code', [ 'code' => '123456' ] ],
	[ 'data', '/.crm/portal/data', [ 'company' => 'Busy Co', 'street' => 'Busy Street 1', 'zip' => '80331', 'city' => 'Busycity', 'country' => 'DE' ] ],
] as [ $name, $uri, $post ] ) {

	$session = $bs;
	$answer = ptServe( $race, $session, $uri, 'POST', $post );
	// The answer is the page of the portal that says the words: its body is the template of the page, and the words it shows are the project's, in the language of the request - the account's
	$busyForms[$name] = [ $answer[0], $answer[1]['Retry-After'] ?? '', $answer[2] === '[template /templates/page-portal-busy]' && $busyPageSays && (string) \Nino\Html::resolveTextfill( $answer[3], '/feature/crm-portal/form/busy' ) === $busyWords['en_US'] ];
}

$germanSession = $bsGerman;
$german = ptServe( $race, $germanSession, '/.crm/portal/language', 'POST', [ 'locale' => 'de_DE' ] );
$busyGerman = [ $german[0], $german[2] === '[template /templates/page-portal-busy]' && $busyPageSays && (string) \Nino\Html::resolveTextfill( $german[3], '/feature/crm-portal/form/busy' ) === $busyWords['de_DE'] ];

$busyAfter = $bState();
unlink( $signals. '/hold-in-invite' );
touch( $signals. '/release-in-invite' );
$busyDone = $finish( $busyWorker );
check( 'a deletion of another client that waits for a write transaction of the portal for longer than the connection waits is the 503 crm_busy and deletes nothing, and the transaction that was held is done once it is let go',
	[ $busyAnswer, $otherStays, $busyDone['result'] ?? '', (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM client_accounts WHERE client_id = :c', [ 'c' => $hc['id'] ] )[0]['n'] ] === [ '503 crm_busy', 1, 'ok', 2 ] );
check( 'the message of the owner to a client and an invitation, that wait for such a transaction, are the 503 crm_busy_unsure as the core answers an action that writes - not "the client is not there" and not a failure of the database - and the client has none of them',
	$busyApi === [ '503 crm_busy_unsure', '503 crm_busy_unsure' ] && ptRows( $race, 'SELECT COUNT(*) AS n FROM portal_messages WHERE client_id = :c AND text = :t', [ 'c' => $bc['id'], 't' => 'Another text, while busy' ] )[0]['n'] === 0 );
check( 'the two actions of the owner that write in Members and in the database - the sign-in address with the address of the client, and the removal of an account - that wait for such a transaction are the 503 crm_busy_unsure and have done nothing, in Members as well: the address of the account and of the client are as they were, the account is there and its row',
	$busyOwner === [ '503 crm_busy_unsure', '503 crm_busy_unsure' ] && $ownerAfter === $ownerBefore && $ownerBefore['row'] === 1 && $ownerBefore['removable'] !== null );
check( 'every form of the portal - the report of a problem, the message put away, the language, the welcome, the devices, the sign-in address, its code and the data - that waits for such a transaction is the 503 with Retry-After and the words that the post is to be sent once more, not the 404 of a page that is not there, not an exception',
	array_values( array_unique( array_map( static fn( array $one ): string => json_encode( $one ) ?: '', $busyForms ) ) ) === [ json_encode( [ 503, '5', true ] ) ] && count( $busyForms ) === 8 );
check( '...in the language of the account that posts - the words of the project in English for an account that chose English, in German for the one that chose none - and the two words are said in two languages',
	$busyGerman === [ 503, true ] && $busyWords['en_US'] !== '' && $busyWords['de_DE'] !== '' && $busyWords['en_US'] !== $busyWords['de_DE'] );
check( '...and nothing of them was written: no report, no sum, no language, no welcome, no data, no mail in the outbox, and the account in Members is as it was', $busyAfter === $busyBefore && ninoWarnings() === [] );

// A COMMIT that waits for a reader of the file (journal_mode DELETE: the end of a transaction needs the file to itself) is no "nothing was kept" where the step did its work in Members: the sign-in address that was asked for and the code that was taken, and the devices, are done and the answer says so - 303, as without the reader. A step that writes in the database is taken back whole by it, and the answer says nothing was kept
[ $rc, $ra, $rs ] = $anew( 'Reader Forms' );
ptFresh( $race );
$GLOBALS['ptMails'] = [];
ptServe( $race, $rs, '/.crm/portal/address', 'POST', [ 'email' => 'readernew@client.example' ] );
$readerMail = array_values( array_filter( $GLOBALS['ptMails'], static fn( array $mail ): bool => $mail['to'] === 'readernew@client.example' ) )[0] ?? [];
$readerCode = preg_match( '~>\s*([0-9]{3} [0-9]{3})\s*</p>~', (string) ( $readerMail['body'] ?? '' ), $readerFound ) === 1 ? str_replace( ' ', '', $readerFound[1] ) : '';
$withReader = static function( callable $do ) use ( $once, $gets, $finish, $signals ): mixed {

	@unlink( $signals. '/held-reader' );
	@unlink( $signals. '/release-reader' );
	$reading = $once( [ 'op' => 'reader', 'signals' => $signals ] );
	$gets( $signals. '/held-reader' );
	$done = $do();
	touch( $signals. '/release-reader' );
	$finish( $reading );

	return $done;
};
$readerEpoch = static fn(): mixed => ptAsk( $race, static fn( array &$a ): mixed => \Nino\Filesystem::getFileContent( $a, '/data/members.php', [] )['accounts'][(string) $ra['id']]['epoch'] ?? '' );
$readerEmail = static fn(): string => ptAsk( $race, static fn( array &$a ): string => (string) ( \Nino\Modules\Members::account( $a, $ra['id'] )['email'] ?? '' ) );
$readerLocale = static fn(): string => (string) ptRows( $race, 'SELECT locale FROM client_accounts WHERE member_id = :m', [ 'm' => $ra['id'] ] )[0]['locale'];

$sessionOf = $rs;
$taken = $withReader( static function() use ( $race, &$sessionOf, $readerCode ): array {
	$answer = ptServe( $race, $sessionOf, '/.crm/portal/address/code', 'POST', [ 'code' => $readerCode ] );

	return [ $answer[0], $answer[1]['Location'] ?? '' ];
} );
$emailAfter = $readerEmail();
$takenWarnings = ninoWarnings();
check( 'the code of a new sign-in address taken while a reader holds the file: the address is changed in Members and the answer says so - 303 to the state login-changed - and not that nothing was kept; the mail to the owner that the change makes goes with one warning, that its row could not be written',
	$readerCode !== '' && $taken[0] === 303 && str_contains( $taken[1], 'state=login-changed' ) === true && $emailAfter === 'readernew@client.example' && count( $takenWarnings ) === 1 && str_contains( (string) $takenWarnings[0], 'with no row that names its key' ) === true );

$epochBefore = $readerEpoch();
$forgot = $withReader( static function() use ( $race, &$sessionOf ): array {
	$answer = ptServe( $race, $sessionOf, '/.crm/portal/devices', 'POST', [] );

	return [ $answer[0], $answer[1]['Location'] ?? '' ];
} );
check( 'the devices signed out while a reader holds the file: the sessions of the account have ended in Members, and the answer says so - 303 to the state devices',
	$forgot[0] === 303 && str_contains( $forgot[1], 'state=devices' ) === true && $forgot[1] !== '' && $readerEpoch() !== $epochBefore );

$asked = $withReader( static function() use ( $race, &$sessionOf ): array {
	$answer = ptServe( $race, $sessionOf, '/.crm/portal/address', 'POST', [ 'email' => 'readerother@client.example' ] );

	return [ $answer[0], $answer[1]['Location'] ?? '' ];
} );
check( 'a code asked for to a new sign-in address while a reader holds the file: it is on its way and the answer says so - 303 to the second step',
	$asked[0] === 303 && str_contains( $asked[1], 'login=code' ) === true );

$languageBefore = $readerLocale();
$spoken = $withReader( static function() use ( $race, &$sessionOf ): array {
	$answer = ptServe( $race, $sessionOf, '/.crm/portal/language', 'POST', [ 'locale' => 'en_US' ] );

	return [ $answer[0], $answer[1]['Retry-After'] ?? '' ];
} );
check( 'a form that writes in the database - the language - while a reader holds the file: the COMMIT is refused, nothing is kept and the answer says so - 503 with Retry-After',
	$spoken === [ 503, '5' ] && $readerLocale() === $languageBefore && ninoWarnings() === [] );

// A lock that stops the read that follows the COMMIT of an action is no "nothing was changed": the invitation and the change of the sign-in address have written the account when the mail asks Members for its language, and another
// process that holds the file from then on makes that read throw. A hook of the language of the mail, heard before the package's own, starts a real second process that takes the whole file and holds it; the answer is the 503 crm_busy_unsure
// with Retry-After and what was written stays written. The same file for an action that only reads is the 503 crm_busy
[ $lw, $ls ] = ptWorld( 'portal-aftercommit' );
$lAdmin = $ls['admin@example.org'];
$lFile = ptAsk( $lw, static fn( array &$a ): string => \Nino\Filesystem::path( $a, '/data/crm.sqlite' ) );
is_dir( $signals ) === true || mkdir( $signals, 0755, true );
$lHold = static function( string $name, string $action, array $data, string $hook = '/members/language' ) use ( $lw, $lAdmin, $lFile, $signals ): array {

	$ready = $signals. '/after-'. $name. '-ready';
	$release = $signals. '/after-'. $name. '-release';
	$state = [ 'proc' => null, 'pipes' => [] ];
	$code = '[ , $file, $ready, $release ] = $argv; $p = new PDO( "sqlite:". $file ); $p->exec( "PRAGMA busy_timeout = 20000" ); $p->exec( "BEGIN EXCLUSIVE" ); touch( $ready ); while( is_file( $release ) === false ) usleep( 500 ); $p->exec( "ROLLBACK" );';
	$o = [ 'hook' => static function( array &$a ) use ( $code, $ready, $release, $lFile, $hook, &$state ): void {
		\Nino\Callbacks::registerCallback( $a, $hook, static function( array &$appData, mixed &$ask ) use ( $code, $ready, $release, $lFile, &$state ): void {

			if( $state['proc'] !== null )
				return;

			$state['proc'] = proc_open( [ PHP_BINARY, '-r', $code, $lFile, $ready, $release ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $state['pipes'] );

			for( $until = microtime( true ) + 60; microtime( true ) < $until && is_file( $ready ) === false; )
				usleep( 1000 );
		}, 0 );
	} ];

	try {
		[ $status, $body, , $request ] = ptPost( $lw, $lAdmin, $action, $data, $o );
	}
	finally {
		touch( $release );

		if( $state['proc'] !== null ) {
			stream_get_contents( $state['pipes'][1] );
			proc_close( $state['proc'] );
		}
	}

	return [ $status. ' '. ( is_array( $body ) === true ? (string) ( $body['code'] ?? '-' ) : '-' ), (string) ( $request['/nino/http/response']['header']['Retry-After'] ?? '' ), $state['proc'] !== null ];
};
$lClient = ptClient( $lw, [ 'company' => 'After Co', 'email' => 'after@client.example' ] );
$lInvite = $lHold( 'invite', 'crm-portal/invite', [ 'id' => (string) $lClient['id'], 'email' => 'after.invited@client.example', 'name' => 'After', 'notify' => true ] );
$lInvited = [ count( ptRows( $lw, 'SELECT member_id FROM client_accounts WHERE client_id = :c', [ 'c' => $lClient['id'] ] ) ), count( array_filter( (array) ptAsk( $lw, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Accounts::members( $a ) ), static fn( array $one ): bool => $one['email'] === 'after.invited@client.example' ) ) ];
$lClient2 = ptClient( $lw, [ 'company' => 'After Two', 'email' => 'old.two@client.example' ] );
[ $lAccount2 ] = ptMember( $lw, $lClient2, 'old.two@client.example', 'Two', false );
$lMaster = $lHold( 'master', 'crm-portal/account-email', [ 'id' => (string) $lClient2['id'], 'member' => $lAccount2['id'], 'email' => 'new.two@client.example', 'master' => true ] );
$lKept = [ (string) ptAsk( $lw, static fn( array &$a ): string => (string) ( \Nino\Modules\Crm\Clients::get( $a, (int) $lClient2['id'] )['email'] ?? '' ) ), (string) ptAsk( $lw, static fn( array &$a ): string => (string) ( \Nino\Modules\Members::account( $a, $lAccount2['id'] )['email'] ?? '' ) ) ];
$lClient3 = ptClient( $lw, [ 'company' => 'After Three', 'email' => 'three@client.example' ] );
[ $lAccount3 ] = ptMember( $lw, $lClient3, 'old.three@client.example', 'Three', false );
$lPlain = $lHold( 'plain', 'crm-portal/account-email', [ 'id' => (string) $lClient3['id'], 'member' => $lAccount3['id'], 'email' => 'new.three@client.example' ] );
$lPlainKept = (string) ptAsk( $lw, static fn( array &$a ): string => (string) ( \Nino\Modules\Members::account( $a, $lAccount3['id'] )['email'] ?? '' ) );


// The actions that only read are crm_busy, "nothing was changed". The file is taken at the response hook of the endpoint, before the action runs: a file that is held before the request is answered by the host guard (a plain 503), which never reaches the action
$lRead = [];

foreach( [ 'crm-portal/accounts' => [ 'id' => (string) $lClient['id'] ], 'crm-portal/unlinked' => [], 'crm-portal/records' => [ 'id' => (string) $lClient['id'] ] ] as $action => $data )
	$lRead[$action] = $lHold( 'read-'. basename( $action ), $action, $data, '/nino/http/response/POST://crm/api' );

$lWarned = ninoWarnings();
check( 'the accounts, the unlinked accounts and the records of a client, which only read, are the 503 crm_busy with Retry-After while another process holds the file', array_values( $lRead ) === array_fill( 0, 3, [ '503 crm_busy', '5', true ] ) );
check( 'a held database that stops the read after the COMMIT of an invitation is the 503 crm_busy_unsure with Retry-After - the account and its row are written, and the answer does not say that nothing was changed',
	$lInvite === [ '503 crm_busy_unsure', '5', true ] && $lInvited === [ 1, 1 ] );
check( 'the change of the sign-in address of an account, with and without the address of the client, is the 503 crm_busy_unsure in the same case: the account has the new address, and so has the client where it was asked for',
	$lMaster === [ '503 crm_busy_unsure', '5', true ] && $lKept === [ 'new.two@client.example', 'new.two@client.example' ] && $lPlain === [ '503 crm_busy_unsure', '5', true ] && $lPlainKept === 'new.three@client.example' && $lWarned === [] );

// The link of an account that no client holds writes - the row and the group of the account - so the lock that stops it is the 503 crm_busy_unsure, which does not say that nothing was changed; the file is taken at the response hook of the endpoint, before the action runs
$lLoose = ptAsk( $lw, static fn( array &$a ): string => (string) \Nino\Modules\Members::add( $a, 'link.loose@client.example', 'Link Loose', 'club' )['id'] );
$lLink = $lHold( 'link', 'crm-portal/account-link', [ 'id' => (string) $lClient['id'], 'account' => $lLoose ], '/nino/http/response/POST://crm/api' );
$lLinkRows = count( ptRows( $lw, 'SELECT member_id FROM client_accounts WHERE member_id = :m', [ 'm' => $lLoose ] ) );
check( 'the link of an account to a client while another process holds the file is the 503 crm_busy_unsure with Retry-After - not crm_busy, which is the answer of an action that only reads - and the account is not linked',
	$lLink === [ '503 crm_busy_unsure', '5', true ] && $lLinkRows === 0 );

// The form of the data of the portal: a lock that stops the read after the COMMIT of the change finds the data written, so the answer is the one of a form that was saved - not "the portal has kept nothing of this". The core tells the place
// ('./crm/clients/at'), and a real second process takes the whole file there; what follows the write (the mail to the owner) is not done, and the package says so in a warning
$lClient4 = ptClient( $lw, [ 'company' => 'Form Co', 'email' => 'form@client.example' ] );
[ , $lMemberSession ] = ptMember( $lw, $lClient4, 'form.member@client.example', 'Form', true );
$lReady = $signals. '/form-ready';
$lRelease = $signals. '/form-release';
$lFormProc = [ 'proc' => null, 'pipes' => [] ];
$lFormCode = '[ , $file, $ready, $release ] = $argv; $p = new PDO( "sqlite:". $file ); $p->exec( "PRAGMA busy_timeout = 20000" ); $p->exec( "BEGIN EXCLUSIVE" ); touch( $ready ); while( is_file( $release ) === false ) usleep( 500 ); $p->exec( "ROLLBACK" );';
$lFormAt = static function( string $place ) use ( $lFormCode, $lFile, $lReady, $lRelease, &$lFormProc ): void {

	if( $place !== 'written' || $lFormProc['proc'] !== null )
		return;

	$lFormProc['proc'] = proc_open( [ PHP_BINARY, '-r', $lFormCode, $lFile, $lReady, $lRelease ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $lFormProc['pipes'] );

	for( $until = microtime( true ) + 60; microtime( true ) < $until && is_file( $lReady ) === false; )
		usleep( 1000 );
};
ninoWarnings();

try {
	$lForm = ptServe( $lw, $lMemberSession, '/.crm/portal/data', 'POST', [ 'company' => 'Form Held Co', 'street' => 'Held Street 1', 'zip' => '80331', 'city' => 'Heldcity', 'country' => 'DE' ], [ 'set' => [ './crm/clients/at' => $lFormAt ] ] );
}
finally {
	touch( $lRelease );

	if( $lFormProc['proc'] !== null ) {
		stream_get_contents( $lFormProc['pipes'][1] );
		proc_close( $lFormProc['proc'] );
	}
}

$lFormWarned = ninoWarnings();
$lFormRow = ptRows( $lw, 'SELECT company, city FROM clients WHERE id = :c', [ 'c' => $lClient4['id'] ] )[0] ?? [];
check( 'the form of the data, whose change is committed when a held database stops the read after it, is answered as saved - the redirect with state=saved, not the 503 that says nothing was kept - and the data are what was posted',
	$lFormProc['proc'] !== null && $lForm[0] === 303 && str_contains( (string) ( $lForm[1]['Location'] ?? '' ), 'state=saved' ) === true && $lFormRow === [ 'company' => 'Form Held Co', 'city' => 'Heldcity' ] );
check( '...and the package says in one warning that what follows the write, the mail to the owner, is not made',
	count( $lFormWarned ) === 1 && str_contains( (string) $lFormWarned[0], 'the mail to the owner is not made' ) === true );

// The boundary of the form of the data the other way: a reader of another process that holds the file at the COMMIT of the change makes the COMMIT fail, nothing is written, and the answer is the 503 that says so - not saved. The reader
// is taken at the place before the COMMIT that the core tells ('./crm/clients/at', 'commit')
$lClient5 = ptClient( $lw, [ 'company' => 'Refused Co', 'email' => 'refused@client.example' ] );
[ , $lRefusedSession ] = ptMember( $lw, $lClient5, 'refused.member@client.example', 'Refused', true );
$lRefused = [ 'proc' => null, 'pipes' => [] ];
$lRefusedCode = '[ , $file, $ready, $release ] = $argv; $p = new PDO( "sqlite:". $file ); $p->exec( "BEGIN" ); $p->query( "SELECT COUNT(*) FROM clients" )->fetchAll(); touch( $ready ); while( is_file( $release ) === false ) usleep( 500 ); $p->exec( "ROLLBACK" );';
$lRefusedAt = static function( string $place ) use ( $lRefusedCode, $lFile, $signals, &$lRefused ): void {

	if( $place !== 'commit' || $lRefused['proc'] !== null )
		return;

	$lRefused['proc'] = proc_open( [ PHP_BINARY, '-r', $lRefusedCode, $lFile, $signals. '/refused-ready', $signals. '/refused-release' ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $lRefused['pipes'] );

	for( $until = microtime( true ) + 60; microtime( true ) < $until && is_file( $signals. '/refused-ready' ) === false; )
		usleep( 1000 );
};
ninoWarnings();

try {
	$lRefusedForm = ptServe( $lw, $lRefusedSession, '/.crm/portal/data', 'POST', [ 'company' => 'Refused Changed Co', 'street' => 'Refused Street 1', 'zip' => '80331', 'city' => 'Refusedcity', 'country' => 'DE' ], [ 'set' => [ './crm/clients/at' => $lRefusedAt ] ] );
}
finally {
	touch( $signals. '/refused-release' );

	if( $lRefused['proc'] !== null ) {
		stream_get_contents( $lRefused['pipes'][1] );
		proc_close( $lRefused['proc'] );
	}
}

ninoWarnings();
$lRefusedRow = ptRows( $lw, 'SELECT company FROM clients WHERE id = :c', [ 'c' => $lClient5['id'] ] )[0] ?? [];
check( 'the form of the data whose COMMIT a reader of another process refuses is the 503 with Retry-After - not the redirect with state=saved - and the data are as they were',
	$lRefused['proc'] !== null && $lRefusedForm[0] === 503 && ( $lRefusedForm[1]['Retry-After'] ?? '' ) === '5' && $lRefusedRow === [ 'company' => 'Refused Co' ] );

// A lock that comes after the change is done - while the packages are told of it, before the steps that follow it (the mail to the owner, the next step of the gate) read the database - is answered as saved as well, with a warning,
// and not as a failure. The whole file is taken by a real second process from a listener of the change
$lClient6 = ptClient( $lw, [ 'company' => 'Late Co', 'email' => 'late@client.example' ] );
[ , $lLateSession ] = ptMember( $lw, $lClient6, 'late.member@client.example', 'Late', true );
$lLate = [ 'proc' => null, 'pipes' => [] ];
$lLateHook = static function( array &$a ) use ( $lFormCode, $lFile, $signals, &$lLate ): void {
	\Nino\Callbacks::registerCallback( $a, \Nino\Modules\Crm\Clients::CHANGED, static function( array &$appData, mixed &$told ) use ( $lFormCode, $lFile, $signals, &$lLate ): void {

		if( $lLate['proc'] !== null )
			return;

		$lLate['proc'] = proc_open( [ PHP_BINARY, '-r', $lFormCode, $lFile, $signals. '/late-ready', $signals. '/late-release' ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $lLate['pipes'] );

		for( $until = microtime( true ) + 60; microtime( true ) < $until && is_file( $signals. '/late-ready' ) === false; )
			usleep( 1000 );
	}, 0 );
};
ninoWarnings();

try {
	$lLateForm = ptServe( $lw, $lLateSession, '/.crm/portal/data', 'POST', [ 'company' => 'Late Changed Co', 'street' => 'Late Street 1', 'zip' => '80331', 'city' => 'Latecity', 'country' => 'DE' ], [ 'hook' => $lLateHook ] );
}
finally {
	touch( $signals. '/late-release' );

	if( $lLate['proc'] !== null ) {
		stream_get_contents( $lLate['pipes'][1] );
		proc_close( $lLate['proc'] );
	}
}

$lLateWarned = ninoWarnings();
$lLateRow = ptRows( $lw, 'SELECT company FROM clients WHERE id = :c', [ 'c' => $lClient6['id'] ] )[0] ?? [];
check( 'the form of the data whose change is done when another process takes the file, before the steps that follow it read the database, is answered as saved with one warning - not a failure - and the data are what was posted',
	$lLate['proc'] !== null && $lLateForm[0] === 303 && str_contains( (string) ( $lLateForm[1]['Location'] ?? '' ), 'state=saved' ) === true && $lLateRow === [ 'company' => 'Late Changed Co' ]
	&& count( $lLateWarned ) === 1 && str_contains( (string) $lLateWarned[0], 'held for what follows' ) === true );

// A form whose write transaction is committed when another process takes the file is answered as the form is answered where it was saved - for every route of the portal, not for the data alone: the language is read back after it is written, the next step
// of the gate is looked up after the agreement is kept. Write::run() tells the place after the COMMIT ('./crm-portal/write/at'), and a real second process takes the whole file there; the lock before the first write is still the 503 that says nothing was kept
/**
 *	A second process that takes the whole file of the database and holds it until it is let go: the first closure starts it and waits until it has the file, the second lets it go and tells whether it was started
 *
 *	@param		string		$file
 *	@param		string		$signals
 *	@param		string		$name
 *
 *	@return 	array											[ the closure that takes the file, the closure that lets it go ]
 */
function ptTakeFile( string $file, string $signals, string $name ): array {

	$state = [ 'proc' => null, 'pipes' => [] ];
	$code = '[ , $file, $ready, $release ] = $argv; $p = new PDO( "sqlite:". $file ); $p->exec( "PRAGMA busy_timeout = 20000" ); $p->exec( "BEGIN EXCLUSIVE" ); touch( $ready ); while( is_file( $release ) === false ) usleep( 500 ); $p->exec( "ROLLBACK" );';
	@unlink( $signals. '/'. $name. '-ready' );
	@unlink( $signals. '/'. $name. '-release' );

	$take = static function() use ( $code, $file, $signals, $name, &$state ): void {

		if( $state['proc'] !== null )
			return;

		$state['proc'] = proc_open( [ PHP_BINARY, '-r', $code, $file, $signals. '/'. $name. '-ready', $signals. '/'. $name. '-release' ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $state['pipes'] );

		for( $until = microtime( true ) + 60; microtime( true ) < $until && is_file( $signals. '/'. $name. '-ready' ) === false; )
			usleep( 1000 );
	};

	$let = static function() use ( $signals, $name, &$state ): bool {

		touch( $signals. '/'. $name. '-release' );

		if( $state['proc'] === null )
			return false;

		stream_get_contents( $state['pipes'][1] );
		proc_close( $state['proc'] );

		return true;
	};

	return [ $take, $let ];
}

// Which: a language, the agreement to the privacy text
$kText = 'The text of the held agreement';
ptBody( $lw, $ls['crm@example.org'], 'crm/settings-save', [ 'privacy_text' => $kText ] );
$kClient = ptClient( $lw, [ 'company' => 'Kept Co', 'street' => 'Kept Street 1', 'zip' => '80331', 'city' => 'Keptcity', 'country' => 'DE', 'email' => 'kept@client.example' ] );
[ $kAccount, $kSession ] = ptMember( $lw, $kClient, 'kept.member@client.example', 'Kept', true );
$kPost = static function( string $uri, array $post, string $when ) use ( $lw, &$kSession, $lFile, $signals ): array {

	[ $take, $let ] = ptTakeFile( $lFile, $signals, 'kept-'. $when );
	$o = $when === 'after' ? [ 'set' => [ './crm-portal/write/at' => static function( string $place ) use ( $take ): void {

		if( $place === 'kept' )
			$take();
	} ] ] : [ 'hook' => static function( array &$a ) use ( $take, $uri ): void {
		\Nino\Callbacks::registerCallback( $a, '/nino/http/response/POST:/'. $uri, static function() use ( $take ): void {
			$take();
		}, 0 );
	} ];
	ninoWarnings();

	try {
		$answer = ptServe( $lw, $kSession, $uri, 'POST', $post, $o );
	}
	finally {
		$started = $let();
	}

	return [ $answer, ninoWarnings(), $started ];
};
$kLocale = static fn(): string => (string) ( ptRows( $lw, 'SELECT locale FROM client_accounts WHERE member_id = :m', [ 'm' => $kAccount['id'] ] )[0]['locale'] ?? '' );

// The language: a lock after the COMMIT finds the language written, and the answer is the redirect with language=saved, with one warning
[ $kLang, $kLangWarned, $kLangStarted ] = $kPost( '/.crm/portal/language', [ 'locale' => 'en_US' ], 'after' );
check( 'the form of the language, whose write is committed when a held database stops the read after it, is answered as saved - the redirect with language=saved, not the 503 that says nothing was kept - one warning says that what follows was not done, and the language is in the row',
	$kLangStarted === true && $kLang[0] === 303 && str_contains( (string) ( $kLang[1]['Location'] ?? '' ), 'language=saved' ) === true && count( $kLangWarned ) === 1 && str_contains( (string) $kLangWarned[0], 'the post was kept' ) === true && $kLocale() === 'en_US' );

// The lock before the first write is the other answer: nothing is written - the language of the row stays - and the answer says it is busy
[ $kLangFirst, $kLangFirstWarned, $kLangFirstStarted ] = $kPost( '/.crm/portal/language', [ 'locale' => 'de_DE' ], 'before' );
check( 'the form of the language that meets the held database before it writes is the 503 with Retry-After - the answer that says nothing was kept - and the language is as it was',
	$kLangFirstStarted === true && $kLangFirst[0] === 503 && ( $kLangFirst[1]['Retry-After'] ?? '' ) === '5' && $kLangFirstWarned === [] && $kLocale() === 'en_US' );

// The agreement to the privacy text: the record is written in the transaction, the step of the gate that follows reads the standing and the settings
[ $kPrivacy, $kPrivacyWarned, $kPrivacyStarted ] = $kPost( '/.crm/portal/privacy', [ 'shown' => \Nino\Modules\CrmPortal\Privacy::hash( $kText ), 'agree' => '1' ], 'after' );
$kRecords = static fn(): int => (int) ( ptRows( $lw, 'SELECT COUNT(*) AS n FROM records WHERE client_id = :c AND kind = :k', [ 'c' => $kClient['id'], 'k' => 'privacy' ] )[0]['n'] ?? -1 );
check( 'the form of the privacy text, whose record is committed when a held database stops the read of the next step after it, is answered as agreed - the redirect with state=agreed, not the 503 that says nothing was kept - one warning says that what follows was not done, and the record of the agreement is in the table',
	$kPrivacyStarted === true && $kPrivacy[0] === 303 && str_contains( (string) ( $kPrivacy[1]['Location'] ?? '' ), 'state=agreed' ) === true && count( $kPrivacyWarned ) === 1 && str_contains( (string) $kPrivacyWarned[0], 'the post was kept' ) === true && $kRecords() === 1 );

$kClient2 = ptClient( $lw, [ 'company' => 'Kept Two', 'street' => 'Kept Street 2', 'zip' => '80331', 'city' => 'Keptcity', 'country' => 'DE', 'email' => 'kept2@client.example' ] );
[ , $kSession ] = ptMember( $lw, $kClient2, 'kept2.member@client.example', 'Kept Two', true );
[ $kPrivacyFirst, $kPrivacyFirstWarned, $kPrivacyFirstStarted ] = $kPost( '/.crm/portal/privacy', [ 'shown' => \Nino\Modules\CrmPortal\Privacy::hash( $kText ), 'agree' => '1' ], 'before' );
check( 'the form of the privacy text that meets the held database before it writes is the 503 with Retry-After and no record of the client is written',
	$kPrivacyFirstStarted === true && $kPrivacyFirst[0] === 503 && ( $kPrivacyFirst[1]['Retry-After'] ?? '' ) === '5' && $kPrivacyFirstWarned === [] && (int) ptRows( $lw, 'SELECT COUNT(*) AS n FROM records WHERE client_id = :c', [ 'c' => $kClient2['id'] ] )[0]['n'] === 0 );

// The other routes that write in a transaction of Write::run(): a file that a second process takes after their COMMIT stops no read of theirs that was found (tried at the place with the report and the revocation: the mail they make does not read it there),
// so the place after the COMMIT throws the failure that a held file gives, and the route is answered as the page of its form is where the write is kept. Each answer is the one the route gives with no lock, one warning says that what follows was not done, and the write stands
$kBusy = static function(): \PDOException {

	$e = new \PDOException( 'database is locked' );
	$e->errorInfo = [ 'HY000', 5, 'database is locked' ];

	return $e;
};
$kThrow = [ './crm-portal/write/at' => static function( string $place ) use ( $kBusy ): void {

	if( $place === 'kept' )
		throw $kBusy();
} ];
ptBody( $lw, $ls['crm@example.org'], 'crm/settings-save', [ 'portal_message' => 'A message that is put away', 'consent_social' => 'I allow the use of the work for references.' ] );
$kCases = [];

foreach( [ 'welcome', 'dismiss', 'problem', 'revoke', 'login', 'code', 'devices' ] as $kCase ) {

	$kOwn = ptClient( $lw, [ 'company' => 'Kept '. $kCase, 'street' => 'Kept Street 9', 'zip' => '80331', 'city' => 'Keptcity', 'country' => 'DE', 'email' => $kCase. '.kept@client.example' ] );
	[ $kOwnAccount, $kOwnSession ] = ptMember( $lw, $kOwn, $kCase. '.kept.member@client.example', 'Kept '. $kCase, true );
	ptServe( $lw, $kOwnSession, '/.crm/portal/privacy', 'POST', [ 'shown' => \Nino\Modules\CrmPortal\Privacy::hash( $kText ), 'agree' => '1' ] );
	ptFresh( $lw );
	$kPostData = [ 'welcome' => [], 'problem' => [ 'text' => 'A report that is kept when the file is held' ], 'login' => [ 'email' => 'kept.new@client.example' ], 'devices' => [] ][$kCase] ?? [];

	if( $kCase === 'dismiss' )
		$kPostData = [ 'sha256' => (string) ptAsk( $lw, static fn( array &$a ): string => (string) ( \Nino\Modules\CrmPortal\Message::current( $a, $kOwn )[0]['sha256'] ?? '' ) ) ];

	// The second step of the sign-in address: the code goes to the new address, the one mail the transport takes
	if( $kCase === 'code' ) {
		$GLOBALS['ptLet'] = [ 'kept.code@client.example' ];
		$GLOBALS['ptMails'] = [];
		$GLOBALS['ptHold'] = true;
		ptServe( $lw, $kOwnSession, '/.crm/portal/address', 'POST', [ 'email' => 'kept.code@client.example' ] );
		$kSent = array_values( array_filter( $GLOBALS['ptMails'], static fn( array $mail ): bool => $mail['to'] === 'kept.code@client.example' ) )[0] ?? [];
		$kPostData = [ 'code' => preg_match( '~>\s*([0-9]{3} [0-9]{3})\s*</p>~', (string) ( $kSent['body'] ?? '' ), $kFound ) === 1 ? str_replace( ' ', '', $kFound[1] ) : '' ];
		$GLOBALS['ptHold'] = false;
		$GLOBALS['ptLet'] = [];
		ptFresh( $lw );
	}

	if( $kCase === 'revoke' ) {
		$kGiven = ptAsk( $lw, static function( array &$a ) use ( $kOwn, $kOwnAccount, $kCase ): array|string {

			$pdo = \Nino\Modules\Crm\Db::pdo( $a );
			$pdo->exec( 'BEGIN IMMEDIATE' );
			$made = \Nino\Modules\CrmPortal\Consent::give( $a, $pdo, $kOwn, [ 'id' => $kOwnAccount['id'], 'email' => $kCase. '.kept.member@client.example', 'name' => 'Kept' ], 'social', '', [ 'ip' => '127.0.0.1', 'agent' => 'Smoke/1.0 (Test)' ] );
			$pdo->exec( is_array( $made ) === true ? 'COMMIT' : 'ROLLBACK' );

			return $made;
		} );
		$kPostData = [ 'id' => (string) ( is_array( $kGiven ) === true ? $kGiven['id'] : 0 ) ];
		ptFresh( $lw );
	}

	ninoWarnings();
	$kUri = [ 'welcome' => '/.crm/portal/welcome', 'dismiss' => '/.crm/portal/message/dismiss', 'problem' => '/.crm/portal/problem', 'revoke' => '/.crm/portal/consent/revoke', 'login' => '/.crm/portal/address', 'code' => '/.crm/portal/address/code', 'devices' => '/.crm/portal/devices' ][$kCase];
	$kAnswer = ptServe( $lw, $kOwnSession, $kUri, 'POST', $kPostData, [ 'set' => $kThrow ] );
	$kCases[$kCase] = [ $kAnswer[0], (string) ( $kAnswer[1]['Location'] ?? '' ), count( ninoWarnings() ), $kOwn, $kOwnAccount ];
}

$kWritten = static fn( string $table, string $by, mixed $value ): int => (int) ptRows( $lw, 'SELECT COUNT(*) AS n FROM '. $table. ' WHERE '. $by. ' = :v', [ 'v' => $value ] )[0]['n'];
$kRevocations = (int) ptRows( $lw, 'SELECT COUNT(*) AS n FROM records WHERE client_id = :c AND kind = :k', [ 'c' => $kCases['revoke'][3]['id'], 'k' => 'revocation' ] )[0]['n'];
check( 'the welcome and the message put away, whose write is committed when a held database stops what follows, are answered as the page they came from - the redirect to the start page, not the 503 that says nothing was kept - with one warning each, and the message is put away',
	$kCases['welcome'][0] === 303 && $kCases['welcome'][1] === '/portal' && $kCases['welcome'][2] === 1 && $kCases['dismiss'][0] === 303 && $kCases['dismiss'][1] === '/portal' && $kCases['dismiss'][2] === 1 && $kWritten( 'portal_dismissals', 'member_id', $kCases['dismiss'][4]['id'] ) === 1 );
check( 'the report of a problem and the revocation of a consent, whose write is committed when a held database stops what follows, are answered as sent and as kept with no mail - the redirects with state=problem-sent and state=nomail - with one warning each, and the report and the revocation are in their tables',
	$kCases['problem'][0] === 303 && $kCases['problem'][1] === '/portal?state=problem-sent' && $kCases['problem'][2] === 1 && $kWritten( 'portal_problems', 'client_id', $kCases['problem'][3]['id'] ) === 1
	&& $kCases['revoke'][0] === 303 && str_contains( $kCases['revoke'][1], 'state=nomail' ) === true && $kCases['revoke'][2] === 1 && $kRevocations === 1 );
check( 'the two steps of the sign-in address and the sign-out of the devices, whose step is done when a held database stops what follows, are answered with their own pages - login=code, state=login-changed, state=devices - with one warning each',
	$kCases['login'][0] === 303 && str_contains( $kCases['login'][1], 'login=code' ) === true && $kCases['login'][2] === 1 && $kCases['code'][0] === 303 && str_contains( $kCases['code'][1], 'state=login-changed' ) === true && $kCases['code'][2] === 1 && $kCases['devices'][0] === 303 && str_contains( $kCases['devices'][1], 'state=devices' ) === true && $kCases['devices'][2] === 1 );

// A failure of the database that is no lock is no busy database: the lock of another process is the one that is answered 503 - a table that is gone, a key that is refused, a text that is no failure are not
check( 'only the lock of another process is a busy database: the codes busy and locked of SQLite are, and the extended codes of them (busy recovery, busy snapshot, locked in a shared cache) are the code they extend, a failure of the database with another code - an extended code of another primary code among them -, a failure that is no failure of the database and one that has no code are not', ( static function(): bool {

	$of = static function( int $code ): \PDOException {

		$e = new \PDOException( 'a failure' );
		$e->errorInfo = [ 'HY000', $code, 'a failure' ];

		return $e;
	};

	return \Nino\Modules\CrmPortal\Write::busy( $of( 5 ) ) === true && \Nino\Modules\CrmPortal\Write::busy( $of( 6 ) ) === true && \Nino\Modules\CrmPortal\Write::busy( $of( 1 ) ) === false && \Nino\Modules\CrmPortal\Write::busy( $of( 19 ) ) === false
		&& \Nino\Modules\CrmPortal\Write::busy( $of( 261 ) ) === true && \Nino\Modules\CrmPortal\Write::busy( $of( 517 ) ) === true && \Nino\Modules\CrmPortal\Write::busy( $of( 262 ) ) === true && \Nino\Modules\CrmPortal\Write::busy( $of( 266 ) ) === false && \Nino\Modules\CrmPortal\Write::busy( $of( 1299 ) ) === false
		&& \Nino\Modules\CrmPortal\Write::busy( new \PDOException( 'no code' ) ) === false && \Nino\Modules\CrmPortal\Write::busy( new \LogicException( 'no failure of the database' ) ) === false;
} )() );

[ $nd, $ndSes ] = ptWorld( 'portal-nodb' );
$ndOwner = $ndSes['crm@example.org'];
$ndClient = ptClient( $nd, [ 'company' => 'No Table Ltd', 'street' => 'S 1', 'zip' => '80331', 'city' => 'C', 'country' => 'DE' ] );
[ $ndAcc, $ndMember ] = ptMember( $nd, $ndClient, 'notable@client.example', 'No Table' );
ptAsk( $nd, static fn( array &$a ): int => (int) \Nino\Modules\Crm\Db::pdo( $a )->exec( 'DROP TABLE portal_messages' ) );
ptAsk( $nd, static fn( array &$a ): int => (int) \Nino\Modules\Crm\Db::pdo( $a )->exec( 'DROP TABLE portal_problems' ) );
$ndMessage = ptAnswer( $nd, $ndOwner, 'crm-portal/message', [ 'id' => (string) $ndClient['id'], 'text' => 'A text for a table that is gone' ] );
$ndProblem = ptServe( $nd, $ndMember, '/.crm/portal/problem', 'POST', [ 'text' => 'A report for a table that is gone, long enough' ] );
check( 'a table that is gone is no lock: the message of the owner is the 500 crm_database of the core - not the 503 crm_busy and not "the client is not there" - and the report of a problem is not answered as busy either: it goes on as the failure it is',
	$ndMessage === '500 crm_database' && $ndProblem[0] === 599 && ( $ndProblem[1]['Retry-After'] ?? '' ) === '' && ninoWarnings() === [] );

// The mails that wait in the outbox when a client is deleted or the test phase runs: the three mails to the owner and the notices of Members are taken out, the mails of everybody else are not
echo "\nThe mails of a client that is deleted\n";

/**
 *	A client that has set off every mail the portal and Members keep waiting for it - the changed data, a report, a revocation, a changed sign-in address (the mail to the owner and the notice to the old address) - with a transport that takes none of them
 *
 *	@param		string		$where
 *	@param		array 		$owner				The session of the owner of the CRM
 *	@param		string		$tag					A word that is in every text of the client and no other client's
 *	@param		bool			$address			Whether the member changes its sign-in address, which leaves the notice to the old address and a mail to the owner waiting
 *
 *	@return 	array											client, account, keys (every key that waits for it), needles (texts that are in its mails)
 */
function ptMailClient( string $where, array $owner, string $tag, bool $address = true ): array {

	$title = ucfirst( $tag ). ' Mailworks 7731';
	$fields = [ 'company' => $title, 'street' => ucfirst( $tag ). 'street 1', 'zip' => '80331', 'city' => 'Muenchen', 'country' => 'DE' ];
	$client = ptClient( $where, $fields );
	[ $account, $session ] = ptMember( $where, $client, $tag. '.old@client.example', ucfirst( $tag ) );
	$GLOBALS['ptHold'] = true;
	$GLOBALS['ptLet'] = [];
	$street = ucfirst( $tag ). 'street 4417';

	// Each of the mails is the first of its address in the hour: the cap of the kernel is no part of this
	ptFresh( $where );
	ptServe( $where, $session, '/.crm/portal/data', 'POST', [ 'street' => $street ] + $fields );
	ptFresh( $where );
	ptServe( $where, $session, '/.crm/portal/problem', 'POST', [ 'text' => ucfirst( $tag ). ' problem text 5521 of the portal' ] );

	ptBody( $where, $owner, 'crm/settings-save', [ 'consent_social' => 'I allow the use of the work for references.' ] );
	$given = ptAsk( $where, static function( array &$a ) use ( $client, $account, $tag ): array|string {

		$pdo = \Nino\Modules\Crm\Db::pdo( $a );
		$pdo->exec( 'BEGIN IMMEDIATE' );
		$kept = \Nino\Modules\CrmPortal\Consent::give( $a, $pdo, $client, [ 'id' => $account['id'], 'email' => $tag. '.old@client.example', 'name' => ucfirst( $tag ) ], 'social', '', [ 'ip' => '127.0.0.1', 'agent' => 'Smoke/1.0 (Test)' ] );
		$pdo->exec( is_array( $kept ) === true ? 'COMMIT' : 'ROLLBACK' );

		return $kept;
	} );
	ptFresh( $where );
	ptServe( $where, $session, '/.crm/portal/consent/revoke', 'POST', [ 'id' => (string) ( is_array( $given ) === true ? $given['id'] : 0 ) ] );

	// The sign-in address: the code goes to the new address - the one mail the transport takes - and the address that is changed is told to the owner and to the old address
	if( $address === true ) {

		$GLOBALS['ptLet'] = [ $tag. '.new@client.example' ];
		$GLOBALS['ptMails'] = [];
		ptFresh( $where );
		ptServe( $where, $session, '/.crm/portal/address', 'POST', [ 'email' => $tag. '.new@client.example' ] );
		$sent = array_values( array_filter( $GLOBALS['ptMails'], static fn( array $mail ): bool => $mail['to'] === $tag. '.new@client.example' ) )[0] ?? [];
		$code = preg_match( '~>\s*([0-9]{3} [0-9]{3})\s*</p>~', (string) ( $sent['body'] ?? '' ), $found ) === 1 ? str_replace( ' ', '', $found[1] ) : '';
		$GLOBALS['ptLet'] = [];
		ptFresh( $where );
		ptServe( $where, $session, '/.crm/portal/address/code', 'POST', [ 'code' => $code ] );
	}

	$group = \Nino\Modules\Crm\Clients::group( (string) $client['number'] );
	$keys = ptAsk( $where, static fn( array &$a ): array => array_column( \Nino\Modules\CrmPortal\Mail::kept( $a, $group ), 1 ) );

	if( $address === true )
		$keys[] = 'members/changed-'. $account['id']. '-0';

	return [ 'client' => $client, 'account' => $account, 'session' => $session, 'keys' => $keys, 'needles' => [ $title, $street, ucfirst( $tag ). ' problem text 5521', $tag. '.old@client.example' ] ];
}

/**
 *	The files of the outbox that hold a text: the mails that wait, the texts of the mails of the owner, the notes of the mails that went out and the record of the ones given up on
 *
 *	@param		string		$where
 *	@param		string		$needle
 *
 *	@return 	array											The names of the files, relative to the project
 */
function ptHolding( string $where, string $needle ): array {

	$found = [];

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $where, \FilesystemIterator::SKIP_DOTS ) ) as $file )
		if( $file->isFile() === true && ( str_starts_with( $file->getFilename(), 'mail-' ) === true || str_contains( (string) $file->getPathname(), '/.mail-bodies/' ) === true ) && str_contains( (string) file_get_contents( (string) $file->getPathname() ), $needle ) === true )
			$found[] = substr( (string) $file->getPathname(), strlen( $where ) + 1 );

	return $found;
}

/**
 *	The addresses of the mails that wait in the outbox file
 *
 *	@param		string		$where
 *
 *	@return 	array
 */
function ptWaitingTo( string $where ): array {

	$path = ptAsk( $where, static fn( array &$a ): string => \Nino\Filesystem::path( $a, \Nino\MailQueue::WAITING ) );
	clearstatcache();
	$stored = \Nino\MailQueue::decode( (string) @file_get_contents( $path ) );

	return is_array( $stored ) === true ? array_values( array_column( (array) ( $stored['waiting'] ?? [] ), 'to' ) ) : [];
}

$pmStates = static fn( string $where, array $keys ): array => ptAsk( $where, static fn( array &$a ): array => \Nino\Mail::states( $a, $keys ) );
$pmWaiting = static fn( string $where, array $keys ): array => array_keys( array_filter( $pmStates( $where, $keys ), static fn( string $state ): bool => $state === \Nino\Mail::STATE_WAITING ) );
$pmForeign = static function( string $where, string $key ): string {

	ptFresh( $where );

	return ptAsk( $where, static fn( array &$a ): string => \Nino\Mail::queue( $a, [ 'to' => 'foreign-9981@example.net', 'subject' => 'Foreign subject 9981', 'body' => '<p>Foreign text 9981</p>', 'replyTo' => '' ], \Nino\Mail::CLIENT, $key ) );
};
$pmRows = static fn( string $where ): array => array_keys( ptAsk( $where, static fn( array &$a ): array => \Nino\Modules\CrmPortal\Mail::kept( $a ) ) );
$pmDelete = static fn( string $where, array $owner, array $client ): string => ptAnswer( $where, $owner, 'crm-clients/delete', [ 'id' => (string) $client['id'], 'confirm' => (string) $client['number'] ] );
$pmJournal = static fn( string $where, array $client ): int => (int) ptRows( $where, 'SELECT COUNT(*) AS n FROM settings WHERE key = :key', [ 'key' => 'erasing.'. $client['number'] ] )[0]['n'];

// The transport takes no mail of this part, so that what waits in the outbox is what the deletions are asked about; the last pin of the part gives it back
$GLOBALS['ptHold'] = true;
[ $pm, $pmSes ] = ptWorld( 'portal-mail' );
$pmOwner = $pmSes['admin@example.org'];
$pmAlpha = ptMailClient( $pm, $pmOwner, 'alpha' );
$pmBeta = ptMailClient( $pm, $pmOwner, 'beta' );
$pmForeignId = $pmForeign( $pm, 'other-feature/keep-1' );
$pmBefore = $pmStates( $pm, array_merge( $pmAlpha['keys'], $pmBeta['keys'], [ 'other-feature/keep-1' ] ) );
check( 'a client that changed its data, reported a problem, took a consent back and changed its sign-in address has five mails waiting - the data, the report, the revocation, the address to the owner and the notice to the old address - each under a key of its own, and so has the other client; nobody has the keys of another',
	count( $pmAlpha['keys'] ) === 5 && count( $pmBeta['keys'] ) === 5 && count( array_unique( array_merge( $pmAlpha['keys'], $pmBeta['keys'] ) ) ) === 10 && array_values( array_unique( $pmBefore ) ) === [ \Nino\Mail::STATE_WAITING ] && $pmForeignId !== ''
	&& count( array_filter( $pmAlpha['keys'], static fn( string $key ): bool => str_starts_with( $key, 'crm-portal/' ) === true ) ) === 4 && count( $pmRows( $pm ) ) === 8 );
check( '...and their texts are in the files of the outbox: the client and its data, the report, the old address - the search finds what it looks for',
	array_filter( array_merge( $pmAlpha['needles'], $pmBeta['needles'] ), static fn( string $needle ): bool => ptHolding( $pm, $needle ) === [] ) === [] && ptHolding( $pm, 'Foreign text 9981' ) !== [] );

$pmWaitingBefore = ptAsk( $pm, static fn( array &$a ): int => \Nino\Mail::queued( $a )['waiting'] );
$pmDeleted = $pmDelete( $pm, $pmOwner, $pmAlpha['client'] );
$pmAfter = $pmStates( $pm, array_merge( $pmAlpha['keys'], $pmBeta['keys'], [ 'other-feature/keep-1' ] ) );
check( 'the deletion of a client takes its mails out of the outbox: every key of it - the three mails to the owner and the notice of Members - says nothing is known of the mail, and none of its texts is in a file of the outbox',
	str_starts_with( $pmDeleted, '200' ) === true && array_values( array_unique( array_intersect_key( $pmAfter, array_flip( $pmAlpha['keys'] ) ) ) ) === [ \Nino\Mail::STATE_UNKNOWN ] && array_filter( $pmAlpha['needles'], static fn( string $needle ): bool => ptHolding( $pm, $needle ) !== [] ) === [] );
check( '...and nothing else: the five mails of the other client wait under their keys and with their texts, the mail of another feature waits, the outbox holds six mails where it held eleven, and the rows that keep the keys of the client are gone with it - the five of the other stay',
	array_values( array_unique( array_intersect_key( $pmAfter, array_flip( array_merge( $pmBeta['keys'], [ 'other-feature/keep-1' ] ) ) ) ) ) === [ \Nino\Mail::STATE_WAITING ] && array_filter( array_merge( $pmBeta['needles'], [ 'Foreign text 9981' ] ), static fn( string $needle ): bool => ptHolding( $pm, $needle ) === [] ) === []
	&& $pmWaitingBefore === 11 && ptAsk( $pm, static fn( array &$a ): int => \Nino\Mail::queued( $a )['waiting'] ) === 6 && $pmRows( $pm ) === array_map( static fn( string $key ): string => 'mail.'. \Nino\Modules\Crm\Clients::group( (string) $pmBeta['client']['number'] ). '.'. $key, array_slice( $pmBeta['keys'], 0, 4 ) ) );
ninoWarnings();

// A client that is gone has no mails: the mail of a client that is not there is not made, with no key kept and no warning
ptAsk( $pm, static fn( array &$a ): int|string => \Nino\Modules\CrmPortal\Mail::problem( $a, $pmAlpha['client'], [ 'member_name' => 'Late', 'member_email' => 'late@client.example' ], 'A report that comes after the deletion', '/portal', 'Agent', gmdate( 'Y-m-d\TH:i:s\Z' ), 77 ) );
check( 'a mail for a client that was deleted is not made: nothing is queued under the key of the report, no row keeps a key of the client and nothing is warned of',
	$pmStates( $pm, [ 'crm-portal/problem-77' ] ) === [ 'crm-portal/problem-77' => \Nino\Mail::STATE_UNKNOWN ] && count( $pmRows( $pm ) ) === 4 && ninoWarnings() === [] );

// An outbox that cannot be written: the step is not done, the journal stays, and the press after the repair finishes it
$pmGamma = ptMailClient( $pm, $pmOwner, 'gamma', false );
$pmPath = ptAsk( $pm, static fn( array &$a ): string => \Nino\Filesystem::path( $a, \Nino\MailQueue::WAITING ) );
$pmSha = hash_file( 'sha256', $pmPath );
FaultFs::on( [ 'rename' => static fn( string $to ): bool => basename( $to ) === 'mail-queue.php' ] );
$pmStuck = $pmDelete( $pm, $pmOwner, $pmGamma['client'] );
FaultFs::off();
ninoWarnings();
check( 'the deletion of a client whose mails are those of the portal alone, while the outbox cannot be written, is not done: the answer is the step that stopped, the journal is kept, the mails are in the outbox as they were - byte for byte - and the rows that keep their keys are there',
	$pmStuck === '500 crm_clients_delete_step' && $pmJournal( $pm, $pmGamma['client'] ) === 1 && hash_file( 'sha256', $pmPath ) === $pmSha && count( $pmWaiting( $pm, $pmGamma['keys'] ) ) === 3 && count( $pmRows( $pm ) ) === 7 );
$pmRepaired = ptAnswer( $pm, $pmOwner, 'crm-clients/delete', [ 'number' => (string) $pmGamma['client']['number'], 'confirm' => (string) $pmGamma['client']['number'] ] );
check( '...and the press that comes after the repair finishes it: the mails are out of the outbox with their texts, the rows and the journal are gone, and the other client is as it was',
	str_starts_with( $pmRepaired, '200' ) === true && $pmWaiting( $pm, $pmGamma['keys'] ) === [] && $pmJournal( $pm, $pmGamma['client'] ) === 0 && array_filter( $pmGamma['needles'], static fn( string $needle ): bool => ptHolding( $pm, $needle ) !== [] ) === []
	&& count( $pmRows( $pm ) ) === 4 && count( $pmWaiting( $pm, $pmBeta['keys'] ) ) === 5 );

// An outbox that cannot be read is no empty outbox
$pmDelta = ptMailClient( $pm, $pmOwner, 'delta', false );
// The account is taken out of Members first: with no account of the client the step asks the outbox for the mails of the portal alone
ptAsk( $pm, static fn( array &$a ): string => \Nino\Modules\Members::remove( $a, $pmDelta['account']['id'] ) );
FaultFs::on( [ 'read' => static fn( string $name ): bool => basename( $name ) === 'mail-queue.php' ] );
$pmBlind = $pmDelete( $pm, $pmOwner, $pmDelta['client'] );
FaultFs::off();
ninoWarnings();
check( 'the deletion of a client with no account while the outbox cannot be read is not done either - the mails that wait are not "none" -, the journal stays, and the press after the file is readable finishes it',
	$pmBlind === '500 crm_clients_delete_step' && $pmJournal( $pm, $pmDelta['client'] ) === 1 && count( $pmWaiting( $pm, $pmDelta['keys'] ) ) === 3
	&& str_starts_with( ptAnswer( $pm, $pmOwner, 'crm-clients/delete', [ 'number' => (string) $pmDelta['client']['number'], 'confirm' => (string) $pmDelta['client']['number'] ] ), '200' ) === true && $pmWaiting( $pm, $pmDelta['keys'] ) === [] && $pmJournal( $pm, $pmDelta['client'] ) === 0 );

// A mail that a deliverer holds is not called back: the step waits for the deliverer and not for the mail - it is done in the press after the deliverer is through
[ $ph, $phSes ] = ptWorld( 'portal-mail-held' );
$phOwner = $phSes['admin@example.org'];
$phClient = ptMailClient( $ph, $phOwner, 'eta' );
// The clock of the outbox stands a minute after the mails were refused, so that they are due, in every request that follows
$phAt = time() + 61;
$GLOBALS['ptSet'] = [ './nino/mail/now' => $phAt ];
$phGave = 0;
$phUnwritable = false;
$phHeld = ptAsk( $ph, static function( array &$a ) use ( &$phGave, &$phUnwritable, $phAt ): ?array {

	return \Nino\MailQueue::claim( $a, 'aaaa', $phAt, $phGave, $phUnwritable );
} );
$phPath = ptAsk( $ph, static fn( array &$a ): string => \Nino\Filesystem::path( $a, \Nino\MailQueue::WAITING ) );
clearstatcache();
$phStored = \Nino\MailQueue::decode( (string) @file_get_contents( $phPath ) );
$phHash = is_array( $phHeld ) === true && is_array( $phStored ) === true ? (string) ( array_column( (array) ( $phStored['waiting'] ?? [] ), null, 'id' )[ $phHeld['id'] ]['key'] ?? '' ) : '';
$phKeys = array_values( array_filter( $phClient['keys'], static fn( string $key ): bool => hash( 'sha256', $key ) === $phHash ) );
$phStep = $pmDelete( $ph, $phOwner, $phClient['client'] );
check( 'a mail that a deliverer holds is not called back, and the step says so: the deletion is not done while the key says waiting - the one that is held, and no other of the client\'s -, the journal stays and the rows that keep the keys stay',
	is_array( $phHeld ) === true && count( $phKeys ) === 1 && $phStep === '500 crm_clients_delete_step' && $pmJournal( $ph, $phClient['client'] ) === 1 && $pmWaiting( $ph, $phClient['keys'] ) === $phKeys && count( $pmRows( $ph ) ) === 4 );
ptAsk( $ph, static function( array &$a ) use ( $phHeld, $phAt ): void {
	\Nino\MailQueue::settle( $a, 'aaaa', (string) $phHeld['id'], 'sent', '', $phAt );
} );
$phDone = ptAnswer( $ph, $phOwner, 'crm-clients/delete', [ 'number' => (string) $phClient['client']['number'], 'confirm' => (string) $phClient['client']['number'] ] );
unset( $GLOBALS['ptSet'] );
check( '...and the press after the deliverer is through ends it: the mail went out, which the key says, no other mail of the client is left and no text of it is in a file of the outbox, the journal and the rows are gone',
	str_starts_with( $phDone, '200' ) === true && $pmWaiting( $ph, $phClient['keys'] ) === [] && $pmStates( $ph, $phKeys ) === [ $phKeys[0] => \Nino\Mail::STATE_SENT ] && $pmJournal( $ph, $phClient['client'] ) === 0 && $pmRows( $ph ) === [] );

// The notice alone is what a deliverer holds: the step is not done for it, whatever the rest of the client is
$phTau = ptMailClient( $ph, $phOwner, 'tau' );
ptAsk( $ph, static function( array &$a ) use ( $phTau ): void {
	\Nino\Modules\CrmPortal\Mail::withdraw( $a, array_values( array_filter( $phTau['keys'], static fn( string $key ): bool => str_starts_with( $key, 'crm-portal/' ) === true ) ) );
} );
$phAt2 = time() + 61;
$GLOBALS['ptSet'] = [ './nino/mail/now' => $phAt2 ];
$phTauHeld = ptAsk( $ph, static function( array &$a ) use ( &$phGave, &$phUnwritable, $phAt2 ): ?array {
	return \Nino\MailQueue::claim( $a, 'aaaa', $phAt2, $phGave, $phUnwritable );
} );
$phTauKey = 'members/changed-'. $phTau['account']['id']. '-0';
$phTauStep = $pmDelete( $ph, $phOwner, $phTau['client'] );
check( 'a notice that a deliverer holds keeps the step of the deletion open when it is all the client has waiting: the answer is the step that stopped, the key of the notice says waiting, the journal stays - and the press after the deliverer is through ends it',
	is_array( $phTauHeld ) === true && $phTauHeld['to'] === 'tau.old@client.example' && $phTauStep === '500 crm_clients_delete_step' && $pmWaiting( $ph, [ $phTauKey ] ) === [ $phTauKey ] && $pmJournal( $ph, $phTau['client'] ) === 1
	&& ptAsk( $ph, static function( array &$a ) use ( $phTauHeld, $phAt2 ): bool { \Nino\MailQueue::settle( $a, 'aaaa', (string) $phTauHeld['id'], 'sent', '', $phAt2 ); return true; } ) === true
	&& str_starts_with( ptAnswer( $ph, $phOwner, 'crm-clients/delete', [ 'number' => (string) $phTau['client']['number'], 'confirm' => (string) $phTau['client']['number'] ] ), '200' ) === true && $pmJournal( $ph, $phTau['client'] ) === 0 );

// One key that cannot be taken back does not stop the others: the first of the keys is held, the second is taken out all the same
$phKeys = [ 'crm-portal/problem-9301', 'crm-portal/problem-9302' ];
$phTwo = ptAsk( $ph, static function( array &$a ) use ( $phKeys, &$phGave, &$phUnwritable, $phAt2 ): array {

	foreach( $phKeys as $at => $key )
		\Nino\Mail::queue( $a, [ 'to' => 'two-'. $at. '@example.net', 'subject' => 'Two '. $at, 'body' => '<p>Two '. $at. '</p>', 'replyTo' => '' ], \Nino\Mail::CLIENT, $key );

	$held = \Nino\MailQueue::claim( $a, 'bbbb', $phAt2, $phGave, $phUnwritable );
	$order = is_array( $held ) === true && $held['to'] === 'two-1@example.net' ? array_reverse( $phKeys ) : $phKeys;
	$answer = \Nino\Modules\CrmPortal\Mail::withdraw( $a, $order );
	$states = \Nino\Mail::states( $a, $phKeys );

	if( is_array( $held ) === true )
		\Nino\MailQueue::settle( $a, 'bbbb', (string) $held['id'], 'sent', '', $phAt2 );

	$counts = array_count_values( $states );
	ksort( $counts );

	return [ $answer, $counts ];
} );
check( 'the withdrawal goes on past a key that is held: false for the one that cannot be taken back, the other is out of the outbox - one waits, one is unknown', $phTwo === [ false, [ \Nino\Mail::STATE_UNKNOWN => 1, \Nino\Mail::STATE_WAITING => 1 ] ] );

// The rows of a group are the rows of that group: k-1000 and k-10000 are two groups, and the test phase leaves the rows and the mails of a group that a client holds
$phUps = ptClient( $ph, [ 'company' => 'Upsilon Ltd' ] );
$phUpsGroup = \Nino\Modules\Crm\Clients::group( (string) $phUps['number'] );
$phRows = ptAsk( $ph, static function( array &$a ) use ( $phUpsGroup ): array {

	foreach( [ 'mail.k-1000.crm-portal/problem-9201', 'mail.k-10000.crm-portal/problem-9202', 'mail.'. $phUpsGroup. '.crm-portal/problem-9203' ] as $name )
		\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO portal_state ( name, value ) VALUES ( :n, :v )', [ 'n' => $name, 'v' => (string) time() ] );

	\Nino\Mail::queue( $a, [ 'to' => 'held-9203@example.net', 'subject' => 'Held 9203', 'body' => '<p>Held 9203</p>', 'replyTo' => '' ], \Nino\Mail::CLIENT, 'crm-portal/problem-9203' );
	$first = [ array_keys( \Nino\Modules\CrmPortal\Mail::kept( $a, 'k-1000' ) ), array_keys( \Nino\Modules\CrmPortal\Mail::kept( $a, 'k-10000' ) ) ];
	$done = [];
	$left = \Nino\Modules\CrmPortal\Erasure::leftover( $a, $done, [] );
	$answer = [ $first[0], $first[1], $left, \Nino\Mail::state( $a, 'crm-portal/problem-9203' ), array_keys( \Nino\Modules\CrmPortal\Mail::kept( $a, $phUpsGroup ) ) ];
	\Nino\Mail::withdraw( $a, 'crm-portal/problem-9203' );
	\Nino\Modules\CrmPortal\Mail::forget( $a, array_keys( \Nino\Modules\CrmPortal\Mail::kept( $a ) ) );

	return $answer;
} );
check( 'the rows of a group are asked by the group: k-1000 has its row and not the row of k-10000; the test phase takes no row and no mail of a group that a client holds',
	$phRows === [ [ 'mail.k-1000.crm-portal/problem-9201' ], [ 'mail.k-10000.crm-portal/problem-9202' ], true, \Nino\Mail::STATE_WAITING, [ 'mail.'. $phUpsGroup. '.crm-portal/problem-9203' ] ] );
unset( $GLOBALS['ptSet'] );

// The notice of an account that lives on is not the deletion's: an account that Members moved into another group, or into the group of another client, stays in Members - removeGroups() leaves it - and keeps its notice
foreach( [ 'mu' => 'club', 'nu' => \Nino\Modules\Crm\Clients::group( (string) $pmBeta['client']['number'] ) ] as $tag => $into ) {

	$live = ptMailClient( $pm, $pmOwner, $tag );
	$liveKey = 'members/changed-'. $live['account']['id']. '-0';
	ptAsk( $pm, static fn( array &$a ): mixed => \Nino\Modules\Members::change( $a, (string) $live['account']['id'], [ 'group' => $into ] ) );
	$liveDeleted = $pmDelete( $pm, $pmOwner, $live['client'] );
	check( 'the deletion of a client leaves the notice of an account that Members moved into the group "'. $into. '": the account is there, its notice waits, and the mails of the portal of the client are out',
		str_starts_with( $liveDeleted, '200' ) === true && ( ptAsk( $pm, static fn( array &$a ): ?array => \Nino\Modules\Members::account( $a, (string) $live['account']['id'] ) )['group'] ?? '' ) === $into && $pmWaiting( $pm, $live['keys'] ) === [ $liveKey ]
		&& in_array( $tag. '.old@client.example', ptWaitingTo( $pm ), true ) === true );
}

// An account of the client that has no row of the portal any more is in the group all the same: its notice goes with it
$pmSigma = ptMailClient( $pm, $pmOwner, 'sigma' );
ptAsk( $pm, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM client_accounts WHERE member_id = :m', [ 'm' => $pmSigma['account']['id'] ] ) );
$pmSigmaDeleted = $pmDelete( $pm, $pmOwner, $pmSigma['client'] );
check( 'the notice of an account that is in the group of the client and has no row of the portal goes with the account: it is not among the accounts that were gathered, and it is taken out',
	str_starts_with( $pmSigmaDeleted, '200' ) === true && $pmWaiting( $pm, $pmSigma['keys'] ) === [] && ptAsk( $pm, static fn( array &$a ): bool => \Nino\Modules\Members::account( $a, (string) $pmSigma['account']['id'] ) === null ) === true );

// The first press removes the accounts and cannot take the notice out; the press after it, which finds no account in Members any more, takes it out from the accounts that were gathered
$pmRho = ptMailClient( $pm, $pmOwner, 'rho' );
$pmRhoPath = ptAsk( $pm, static fn( array &$a ): string => \Nino\Filesystem::path( $a, \Nino\MailQueue::WAITING ) );
FaultFs::on( [ 'rename' => static fn( string $to ): bool => basename( $to ) === 'mail-queue.php' ] );
$pmRhoStuck = $pmDelete( $pm, $pmOwner, $pmRho['client'] );
FaultFs::off();
ninoWarnings();
$pmRhoDone = ptAnswer( $pm, $pmOwner, 'crm-clients/delete', [ 'number' => (string) $pmRho['client']['number'], 'confirm' => (string) $pmRho['client']['number'] ] );
check( 'a deletion whose first press removes the accounts and cannot write the outbox is finished by the next press, which asks Members for no account and takes the notice out all the same',
	$pmRhoStuck === '500 crm_clients_delete_step' && str_starts_with( $pmRhoDone, '200' ) === true && $pmWaiting( $pm, $pmRho['keys'] ) === [] && ptAsk( $pm, static fn( array &$a ): bool => \Nino\Modules\Members::account( $a, (string) $pmRho['account']['id'] ) === null ) === true );

// An account of the group of the client that has no row of the portal is asked for by the press after one that was cut off: the first press removes both accounts - the one with a row and the one the owner moved into the group - and cannot write the outbox, the next one takes both notices out
$pmPhi = ptMailClient( $pm, $pmOwner, 'phi' );
$pmChi = ptMailClient( $pm, $pmOwner, 'chi' );
$pmMove = static function( array $into, array $from ) use ( $pm ): void {

	ptAsk( $pm, static function( array &$a ) use ( $into, $from ): void {

		\Nino\Modules\Members::change( $a, (string) $from['account']['id'], [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $into['client']['number'] ) ] );
		\Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM client_accounts WHERE member_id = :m', [ 'm' => $from['account']['id'] ] );
	} );
};
$pmMove( $pmPhi, $pmChi );
$pmPhiKeys = [ 'members/changed-'. $pmPhi['account']['id']. '-0', 'members/changed-'. $pmChi['account']['id']. '-0' ];
FaultFs::on( [ 'rename' => static fn( string $to ): bool => basename( $to ) === 'mail-queue.php' ] );
$pmPhiStuck = $pmDelete( $pm, $pmOwner, $pmPhi['client'] );
FaultFs::off();
ninoWarnings();
$pmPhiHeld = $pmWaiting( $pm, $pmPhiKeys );
$pmPhiDone = ptAnswer( $pm, $pmOwner, 'crm-clients/delete', [ 'number' => (string) $pmPhi['client']['number'], 'confirm' => (string) $pmPhi['client']['number'] ] );
check( 'a deletion whose first press removes the accounts of the group - one with a row of the portal and one without - and cannot write the outbox is finished by the next press, which asks for both: both notices wait after the first press and none after the second',
	$pmPhiStuck === '500 crm_clients_delete_step' && $pmPhiHeld === $pmPhiKeys && str_starts_with( $pmPhiDone, '200' ) === true && $pmWaiting( $pm, $pmPhiKeys ) === [] && $pmJournal( $pm, $pmPhi['client'] ) === 0 );
$pmDelete( $pm, $pmOwner, $pmChi['client'] );
ninoWarnings();

// The test phase takes the mails of every client, and no other mail
[ $pw2, $pw2Ses ] = ptWorld( 'portal-mail-wipe' );
$pw2Owner = $pw2Ses['admin@example.org'];
$pw2Theta = ptMailClient( $pw2, $pw2Owner, 'theta' );
$pw2Iota = ptMailClient( $pw2, $pw2Owner, 'iota' );
$pmForeign( $pw2, 'other-feature/keep-2' );
$pw2Keys = array_merge( $pw2Theta['keys'], $pw2Iota['keys'] );
$pw2Word = ptAsk( $pw2, static fn( array &$a ): string => \Nino\Modules\Crm\Wipe::word( $a ) );
$pw2Wiped = ptAnswer( $pw2, $pw2Owner, 'crm/wipe', [ 'confirm' => $pw2Word ] );
check( 'the test phase takes the mails of every client out of the outbox - the keys of both clients say nothing is known of them and none of their texts is in a file of the outbox - and the mail of another feature waits as it did, with its text; no row that keeps a key is left',
	$pw2Wiped === '200 -' && array_values( array_unique( $pmStates( $pw2, $pw2Keys ) ) ) === [ \Nino\Mail::STATE_UNKNOWN ] && array_filter( array_merge( $pw2Theta['needles'], $pw2Iota['needles'] ), static fn( string $needle ): bool => ptHolding( $pw2, $needle ) !== [] ) === []
	&& $pmWaiting( $pw2, [ 'other-feature/keep-2' ] ) === [ 'other-feature/keep-2' ] && ptHolding( $pw2, 'Foreign text 9981' ) !== [] && ptAsk( $pw2, static fn( array &$a ): int => \Nino\Mail::queued( $a )['waiting'] ) === 1 && $pmRows( $pw2 ) === [] );

$pw2Kappa = ptMailClient( $pw2, $pw2Owner, 'kappa', false );
$pw2Path = ptAsk( $pw2, static fn( array &$a ): string => \Nino\Filesystem::path( $a, \Nino\MailQueue::WAITING ) );
$pw2Sha = hash_file( 'sha256', $pw2Path );
FaultFs::on( [ 'rename' => static fn( string $to ): bool => basename( $to ) === 'mail-queue.php' ] );
$pw2Stuck = ptAnswer( $pw2, $pw2Owner, 'crm/wipe', [ 'confirm' => $pw2Word ] );
FaultFs::off();
ninoWarnings();
$pw2Row = (int) ptRows( $pw2, 'SELECT COUNT(*) AS n FROM settings WHERE key = :key', [ 'key' => 'wiping.run' ] )[0]['n'];
check( 'the test phase while the outbox cannot be written is not done: the run says which step stopped it, its row stays, the mails wait in the outbox byte for byte as they were - and the press after the repair ends it, with the mails out and the row gone',
	$pw2Stuck !== '200 -' && $pw2Row === 1 && hash_file( 'sha256', $pw2Path ) === $pw2Sha && count( $pmWaiting( $pw2, $pw2Kappa['keys'] ) ) === 3 && ptAnswer( $pw2, $pw2Owner, 'crm/wipe', [ 'confirm' => $pw2Word ] ) === '200 -'
	&& $pmWaiting( $pw2, $pw2Kappa['keys'] ) === [] && (int) ptRows( $pw2, 'SELECT COUNT(*) AS n FROM settings WHERE key = :key', [ 'key' => 'wiping.run' ] )[0]['n'] === 0 && $pmRows( $pw2 ) === [] && $pmWaiting( $pw2, [ 'other-feature/keep-2' ] ) === [ 'other-feature/keep-2' ] );

// The same in the test phase: an account in the group of a client that has no row of the portal is gathered with the others, and the press after one that could not write the outbox takes both notices out
$pw2Lambda = ptMailClient( $pw2, $pw2Owner, 'lambda' );
$pw2Nu = ptMailClient( $pw2, $pw2Owner, 'nu2' );
ptAsk( $pw2, static function( array &$a ) use ( $pw2Lambda, $pw2Nu ): void {

	\Nino\Modules\Members::change( $a, (string) $pw2Nu['account']['id'], [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $pw2Lambda['client']['number'] ) ] );
	\Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM client_accounts WHERE member_id = :m', [ 'm' => $pw2Nu['account']['id'] ] );
} );
$pw2LKeys = [ 'members/changed-'. $pw2Lambda['account']['id']. '-0', 'members/changed-'. $pw2Nu['account']['id']. '-0' ];
FaultFs::on( [ 'rename' => static fn( string $to ): bool => basename( $to ) === 'mail-queue.php' ] );
$pw2LStuck = ptAnswer( $pw2, $pw2Owner, 'crm/wipe', [ 'confirm' => $pw2Word ] );
FaultFs::off();
ninoWarnings();
$pw2LHeld = $pmWaiting( $pw2, $pw2LKeys );
$pw2LDone = ptAnswer( $pw2, $pw2Owner, 'crm/wipe', [ 'confirm' => $pw2Word ] );
check( 'the test phase whose first press removes the accounts - with a row of the portal and without - and cannot write the outbox is finished by the next press, which takes both notices out',
	$pw2LStuck !== '200 -' && $pw2LHeld === $pw2LKeys && $pw2LDone === '200 -' && $pmWaiting( $pw2, $pw2LKeys ) === [] && $pmRows( $pw2 ) === [] );

// The test phase is refused while a deletion that kept the ids of a group is open, with Members off or on: the row and the notices stay until the press of the deletion ends it
$pw2Psi = ptMailClient( $pw2, $pw2Owner, 'xi' );
$pw2Omega = ptMailClient( $pw2, $pw2Owner, 'omicron' );
ptAsk( $pw2, static function( array &$a ) use ( $pw2Psi, $pw2Omega ): void {

	\Nino\Modules\Members::change( $a, (string) $pw2Omega['account']['id'], [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $pw2Psi['client']['number'] ) ] );
	\Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM client_accounts WHERE member_id = :m', [ 'm' => $pw2Omega['account']['id'] ] );
} );
$pw2OKeys = [ 'members/changed-'. $pw2Psi['account']['id']. '-0', 'members/changed-'. $pw2Omega['account']['id']. '-0' ];
$pw2OFile = ptAsk( $pw2, static fn( array &$a ): string => \Nino\Filesystem::path( $a, '/data/members.php' ) );
$pw2OText = (string) file_get_contents( $pw2OFile );
file_put_contents( $pw2OFile, "<?php return 'broken';\n" );
clearstatcache();
$pmDelete( $pw2, $pw2Owner, $pw2Psi['client'] );
file_put_contents( $pw2OFile, $pw2OText );
clearstatcache();
$pw2ONumber = (string) $pw2Psi['client']['number'];
FaultFs::on( [ 'rename' => static fn( string $to ): bool => basename( $to ) === 'mail-queue.php' ] );
ptAnswer( $pw2, $pw2Owner, 'crm-clients/delete', [ 'number' => $pw2ONumber, 'confirm' => $pw2ONumber ] );
FaultFs::off();
$pw2ORow = static fn(): int => (int) ptRows( $pw2, 'SELECT COUNT(*) AS n FROM portal_state WHERE name = :name', [ 'name' => 'accounts.'. \Nino\Modules\Crm\Clients::group( $pw2ONumber ) ] )[0]['n'];
$pw2OBefore = [ $pw2ORow(), $pmWaiting( $pw2, $pw2OKeys ) ];
ptSwitch( $pw2, 'members', false );
$pw2OOff = ptAnswer( $pw2, $pw2Owner, 'crm/wipe', [ 'confirm' => $pw2Word ] );
ptSwitch( $pw2, 'members', true );
ninoWarnings();
$pw2OHeld = [ $pw2ORow(), $pmWaiting( $pw2, $pw2OKeys ) ];
ptSwitch( $pw2, 'members', false );
$pw2ODelete = ptAnswer( $pw2, $pw2Owner, 'crm-clients/delete', [ 'number' => $pw2ONumber, 'confirm' => $pw2ONumber ] );
ptSwitch( $pw2, 'members', true );
$pw2OKept = [ $pw2ORow(), $pmWaiting( $pw2, $pw2OKeys ) ];
$pw2OEnd = ptAnswer( $pw2, $pw2Owner, 'crm-clients/delete', [ 'number' => $pw2ONumber, 'confirm' => $pw2ONumber ] );
$pw2OOn = ptAnswer( $pw2, $pw2Owner, 'crm/wipe', [ 'confirm' => $pw2Word ] );
check( 'the test phase while a deletion that kept the ids of a group is open is the 409 of an open deletion with Members off: the row and both notices stay; the press of the deletion with Members off is not done either, the one with Members on takes the notices out and deletes the row, and the test phase after it is done',
	$pw2OBefore === [ 1, $pw2OKeys ] && $pw2OOff === '409 crm_wipe_open' && $pw2OHeld === [ 1, $pw2OKeys ] && str_starts_with( $pw2ODelete, '200' ) === false && $pw2OKept === [ 1, $pw2OKeys ] && str_starts_with( $pw2OEnd, '200' ) === true && $pmWaiting( $pw2, $pw2OKeys ) === [] && $pw2ORow() === 0 && $pw2OOn === '200 -' );
ninoWarnings();

$GLOBALS['ptHold'] = false;

// The confirmation of a new sign-in address while a reader of the file refuses the COMMIT: the address is changed in Members and the answer stands, so the mail to the owner goes on and the row of its key, which went back with the transaction, is written in a transaction of its own once the reader has let go
$GLOBALS['ptHold'] = true;
$bOwnerWaits = static fn(): int => count( array_filter( ptWaitingTo( $race ), static fn( string $to ): bool => $to === 'owner@example.org' ) );
$bAsked = static function( string $name, string $address ) use ( $anew, $race ): array {

	[ $client, $account, $session ] = $anew( $name );
	$GLOBALS['ptLet'] = [ $address ];
	$GLOBALS['ptMails'] = [];
	ptFresh( $race );
	ptServe( $race, $session, '/.crm/portal/address', 'POST', [ 'email' => $address ] );
	$sent = array_values( array_filter( $GLOBALS['ptMails'], static fn( array $mail ): bool => $mail['to'] === $address ) )[0] ?? [];
	$code = preg_match( '~>\s*([0-9]{3} [0-9]{3})\s*</p>~', (string) ( $sent['body'] ?? '' ), $found ) === 1 ? str_replace( ' ', '', $found[1] ) : '';
	$GLOBALS['ptLet'] = [];
	ptFresh( $race );

	return [ $client, $account, $session, $code ];
};
[ $bc, $ba, $bs, $bCode ] = $bAsked( 'Reader Mail', 'readermail.new@client.example' );
$bGroup = \Nino\Modules\Crm\Clients::group( (string) $bc['number'] );
$bRows = static fn(): array => array_values( array_filter( $pmRows( $race ), static fn( string $name ): bool => str_starts_with( $name, 'mail.'. $bGroup. '.' ) ) );
$bOwnerBefore = $bOwnerWaits();
ptArm( $signals, 'before-catch-up' );
@unlink( $signals. '/held-reader' );
@unlink( $signals. '/release-reader' );
$bReading = $once( [ 'op' => 'reader', 'signals' => $signals ] );
$gets( $signals. '/held-reader' );
$bConfirming = $once( [ 'op' => 'code', 'session' => $bs, 'code' => $bCode ], '', [ 'PT_HOLD_MAIL' => '1' ] );
$gets( $signals. '/held-before-catch-up' );

// The COMMIT is refused and the request stands before the catch-up: the row went back with the transaction and the mail is not in the outbox yet
$bRowsHeld = $bRows();
$bOwnerHeld = $bOwnerWaits();
unlink( $signals. '/hold-before-catch-up' );
touch( $signals. '/release-reader' );
$finish( $bReading );
touch( $signals. '/release-before-catch-up' );
$bResult = $finish( $bConfirming );
$bKeys = array_values( array_map( static fn( string $name ): string => (string) substr( $name, strlen( 'mail.'. $bGroup. '.' ) ), $bRows() ) );
check( 'a confirmation whose COMMIT a reader of the file refuses, where the reader lets go before the row is written once more: the address is changed in Members, the answer is the 303 of the confirmation - and no warning is raised',
	$bCode !== '' && ( $bResult['result'] ?? '' ) === '303' && ( $bResult['warnings'] ?? [ 'none' ] ) === [] && ptAsk( $race, static fn( array &$a ): string => (string) ( \Nino\Modules\Members::account( $a, $ba['id'] )['email'] ?? '' ) ) === 'readermail.new@client.example' );
check( '...the mail to the owner goes on: it is not in the outbox while the request waits for the reader, it waits there after it, and its key is in the row of the client that was written in a transaction of its own',
	$bRowsHeld === [] && $bOwnerHeld === $bOwnerBefore && $bOwnerWaits() === $bOwnerBefore + 1 && count( $bKeys ) === 1 && str_starts_with( $bKeys[0], 'crm-portal/data-'. $bc['id']. '-' ) === true && $pmStates( $race, $bKeys ) === [ $bKeys[0] => \Nino\Mail::STATE_WAITING ] );
$bDeleted = substr( $deleteIt( $bc ), 0, 3 );
check( '...and the deletion of the client takes it out with the notice to the old address: nothing of the client waits, no row keeps a key, no text of the client is in a file of the outbox',
	$bDeleted === '200' && $bOwnerWaits() === $bOwnerBefore && $bRows() === [] && $pmStates( $race, $bKeys ) === [ $bKeys[0] => \Nino\Mail::STATE_UNKNOWN ] && ptAsk( $race, static fn( array &$a ): int => \Nino\Mail::queued( $a )['waiting'] ) === 0 && ptHolding( $race, 'Hold Reader Mail' ) === [] );

// ...and where the reader holds on, so that the row cannot be written either: the mail goes without its row and one warning says so, which names no client and no address
[ $dc, $da, $ds, $dCode ] = $bAsked( 'Reader Held', 'readerheld.new@client.example' );
$dGroup = \Nino\Modules\Crm\Clients::group( (string) $dc['number'] );
$dSession = $ds;
ninoWarnings();
$dConfirmed = $withReader( static function() use ( $race, &$dSession, $dCode ): int {
	return ptServe( $race, $dSession, '/.crm/portal/address/code', 'POST', [ 'code' => $dCode ] )[0];
} );
$dWarnings = ninoWarnings();
$dKey = \Nino\Modules\CrmPortal::KEY. '/data-'. $dc['id']. '-'. substr( hash( 'sha256', (string) json_encode( [ [ 'login' => [ 'readerheld@client.example', 'readerheld.new@client.example' ] ], 'readerheld.new@client.example' ] ) ), 0, 16 );
check( 'a confirmation whose COMMIT a reader of the file refuses, and whose row cannot be written afterwards either: the address is changed, the answer is 303, and exactly one warning says that a mail waits with no row - it names no client and no address',
	$dCode !== '' && $dConfirmed === 303 && count( $dWarnings ) === 1 && str_contains( (string) $dWarnings[0], 'with no row that names its key' ) === true && str_contains( (string) $dWarnings[0], (string) $dc['number'] ) === false && str_contains( (string) $dWarnings[0], 'readerheld' ) === false
	&& ptAsk( $race, static fn( array &$a ): string => (string) ( \Nino\Modules\Members::account( $a, $da['id'] )['email'] ?? '' ) ) === 'readerheld.new@client.example' );
check( '...the mail to the owner waits in the outbox under its key and no row keeps the key - the limit the docblock names',
	$pmStates( $race, [ $dKey ] ) === [ $dKey => \Nino\Mail::STATE_WAITING ] && array_values( array_filter( $pmRows( $race ), static fn( string $name ): bool => str_starts_with( $name, 'mail.'. $dGroup. '.' ) ) ) === [] );
$dDeleted = substr( $deleteIt( $dc ), 0, 3 );
check( '...the deletion of that client is done and leaves that one mail where it is and nothing else of the client: the notice to the old address is gone',
	$dDeleted === '200' && $pmWaiting( $race, [ $dKey ] ) === [ $dKey ] && ptAsk( $race, static fn( array &$a ): int => \Nino\Mail::queued( $a )['waiting'] ) === 1 && in_array( 'readerheld@client.example', ptWaitingTo( $race ), true ) === false );
ptAsk( $race, static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Mail::withdraw( $a, [ $dKey ] ) );

// A refusal of the database that is no lock - a trigger that aborts the write of the row of the key - is the failure of a step that writes, and nothing of a step that only looks: the address is changed in Members, the answer is 303 and the mail to the owner goes, with one warning that its row is missing
[ $tc, $ta, $ts, $tCode ] = $bAsked( 'Trigger Mail', 'triggermail.new@client.example' );
$tGroup = \Nino\Modules\Crm\Clients::group( (string) $tc['number'] );
$tOwnerBefore = $bOwnerWaits();
ptAsk( $race, static fn( array &$a ): int|false => \Nino\Modules\Crm\Db::pdo( $a )->exec( "CREATE TRIGGER portal_state_refused BEFORE INSERT ON portal_state BEGIN SELECT RAISE( ABORT, 'refused' ); END" ) );
ninoWarnings();
$tSession = $ts;
$tAnswer = ptServe( $race, $tSession, '/.crm/portal/address/code', 'POST', [ 'code' => $tCode ] );
$tWarnings = ninoWarnings();
$tKey = \Nino\Modules\CrmPortal::KEY. '/data-'. $tc['id']. '-'. substr( hash( 'sha256', (string) json_encode( [ [ 'login' => [ 'triggermail@client.example', 'triggermail.new@client.example' ] ], 'triggermail.new@client.example' ] ) ), 0, 16 );
check( 'a row of a key that the database refuses for no lock, in the confirmation of a new sign-in address: the address is changed in Members and the answer is 303 - the request does not throw -, and exactly one warning says that the mail waits with no row',
	$tCode !== '' && $tAnswer[0] === 303 && count( $tWarnings ) === 1 && str_contains( (string) $tWarnings[0], 'with no row that names its key (the database refused)' ) === true && str_contains( (string) $tWarnings[0], (string) $tc['number'] ) === false
	&& ptAsk( $race, static fn( array &$a ): string => (string) ( \Nino\Modules\Members::account( $a, $ta['id'] )['email'] ?? '' ) ) === 'triggermail.new@client.example' );
check( '...the mail to the owner waits in the outbox under its key, and no row keeps the key',
	$bOwnerWaits() === $tOwnerBefore + 1 && $pmStates( $race, [ $tKey ] ) === [ $tKey => \Nino\Mail::STATE_WAITING ] && array_filter( $pmRows( $race ), static fn( string $name ): bool => str_starts_with( $name, 'mail.'. $tGroup. '.' ) ) === [] );

// ...and in a step that writes the same refusal is its failure: the report is not kept and no mail waits
[ $uc, $ua, $us ] = $anew( 'Trigger Report' );
$uOwnerBefore = $bOwnerWaits();
$uAnswer = ptServe( $race, $us, '/.crm/portal/problem', 'POST', [ 'text' => 'A report while the database refuses the row of the key' ] );
ninoWarnings();
check( 'a row of a key that the database refuses, in a step that writes - the report of a problem -, takes the step back: it is not answered with a redirect, no report is kept and no mail to the owner waits',
	$uAnswer[0] !== 303 && (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM portal_problems WHERE client_id = :c', [ 'c' => $uc['id'] ] )[0]['n'] === 0 && $bOwnerWaits() === $tOwnerBefore + 1 );
// The same refusal in a step that writes, asked of the class directly - no mail of the portal is made in a step that writes by a callback: the step is taken back, it throws, and nothing waits
$wClient = ptClient( $race, [ 'company' => 'Trigger Direct Ltd' ] );
$wGroup = \Nino\Modules\Crm\Clients::group( (string) $wClient['number'] );
$wDirect = ptAsk( $race, static function( array &$a ) use ( $wClient, $wGroup ): array {

	$thrown = '';

	try {
		\Nino\Modules\CrmPortal\Write::run( $a, static function() use ( &$a, $wClient ): bool {

			\Nino\Modules\CrmPortal\Mail::problem( $a, $wClient, [ 'member_name' => 'Direct', 'member_email' => 'direct@client.example' ], 'A report in a step that writes', '/portal', 'Agent', gmdate( 'Y-m-d\TH:i:s\Z' ), 9514 );

			return true;
		} );
	}
	catch( \PDOException $e ) {
		$thrown = 'PDOException';
	}

	return [ $thrown, \Nino\Mail::state( $a, 'crm-portal/problem-9514' ), count( \Nino\Modules\CrmPortal\Mail::kept( $a, $wGroup ) ) ];
} );
check( 'a row of a key that the database refuses, in a step that writes, is the failure of the step: it throws, nothing is queued and no row is left',
	$wDirect === [ 'PDOException', \Nino\Mail::STATE_UNKNOWN, 0 ] );
// The same refusal after a transaction of a step that only looks has ended inside the step that writes: what the inner one was is not what the outer one is - the refusal is still the failure of the step that writes
$wNested = ptAsk( $race, static function( array &$a ) use ( $wClient, $wGroup ): array {

	$thrown = '';

	try {
		\Nino\Modules\CrmPortal\Write::run( $a, static function() use ( &$a, $wClient ): bool {

			\Nino\Modules\CrmPortal\Write::run( $a, static fn(): bool => true, null, false );
			\Nino\Modules\CrmPortal\Mail::problem( $a, $wClient, [ 'member_name' => 'Direct', 'member_email' => 'direct@client.example' ], 'A report after an inner step that only looks', '/portal', 'Agent', gmdate( 'Y-m-d\TH:i:s\Z' ), 9515 );

			return true;
		} );
	}
	catch( \PDOException $e ) {
		$thrown = 'PDOException';
	}

	return [ $thrown, \Nino\Mail::state( $a, 'crm-portal/problem-9515' ), count( \Nino\Modules\CrmPortal\Mail::kept( $a, $wGroup ) ) ];
} );
check( 'a row of a key that the database refuses, in a step that writes that has run a step that only looks inside it, is the failure of the step: it throws, nothing is queued and no row is left',
	$wNested === [ 'PDOException', \Nino\Mail::STATE_UNKNOWN, 0 ] );
$deleteIt( $wClient );
ptAsk( $race, static fn( array &$a ): int|false => \Nino\Modules\Crm\Db::pdo( $a )->exec( 'DROP TRIGGER portal_state_refused' ) );
$deleteIt( $tc );
$deleteIt( $uc );
ptAsk( $race, static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Mail::withdraw( $a, [ $tKey ] ) );
ninoWarnings();

// A transaction of a step that only looks that the database ends itself (a trigger that raises ROLLBACK, as a full disk or an error of the file does) or whose COMMIT a foreign key refuses: the address is changed in Members, so the answer stands and the mail to the owner goes
$cKeyOf = static fn( array $client, string $before, string $after ): string => \Nino\Modules\CrmPortal::KEY. '/data-'. $client['id']. '-'. substr( hash( 'sha256', (string) json_encode( [ [ 'login' => [ $before, $after ] ], $after ] ) ), 0, 16 );
$cRowsOf = static fn( string $group ): array => array_values( array_filter( $pmRows( $race ), static fn( string $name ): bool => str_starts_with( $name, 'mail.'. $group. '.' ) ) );
$cRefusals = [
	'rollback' => [ [ "CREATE TRIGGER portal_state_ended BEFORE INSERT ON portal_state BEGIN SELECT RAISE( ROLLBACK, 'ended' ); END" ], [ 'DROP TRIGGER portal_state_ended' ] ],
	'foreign key' => [ [ 'CREATE TABLE portal_probe_parent ( id INTEGER PRIMARY KEY )', 'CREATE TABLE portal_probe_child ( parent INTEGER REFERENCES portal_probe_parent ( id ) DEFERRABLE INITIALLY DEFERRED )',
		'CREATE TRIGGER portal_state_deferred AFTER INSERT ON portal_state BEGIN INSERT INTO portal_probe_child ( parent ) VALUES ( 99 ); END' ], [ 'DROP TRIGGER portal_state_deferred', 'DROP TABLE portal_probe_child', 'DROP TABLE portal_probe_parent' ] ],
];
$cRun = static fn( array $statements ): mixed => ptAsk( $race, static function( array &$a ) use ( $statements ): void {

	foreach( $statements as $statement )
		\Nino\Modules\Crm\Db::pdo( $a )->exec( $statement );
} );
$cAddress = static fn( array $account ): string => ptAsk( $race, static fn( array &$a ): string => (string) ( \Nino\Modules\Members::account( $a, $account['id'] )['email'] ?? '' ) );

foreach( $cRefusals as $cName => [ $cMake, $cDrop ] ) {

	$cSlug = str_replace( ' ', '', $cName );

	// Where the database keeps refusing, the row cannot be written afterwards either: the mail goes with no row and one warning says so
	[ $xc, $xa, $xs, $xCode ] = $bAsked( 'End Held '. $cName, 'endheld'. $cSlug. '.new@client.example' );
	$xGroup = \Nino\Modules\Crm\Clients::group( (string) $xc['number'] );
	$xOwnerBefore = $bOwnerWaits();
	$cRun( $cMake );
	ninoWarnings();
	$xSession = $xs;
	$xAnswer = ptServe( $race, $xSession, '/.crm/portal/address/code', 'POST', [ 'code' => $xCode ] );
	$xWarnings = ninoWarnings();
	$cRun( $cDrop );
	$xKey = $cKeyOf( $xc, 'endheld'. $cSlug. '@client.example', 'endheld'. $cSlug. '.new@client.example' );
	check( 'a confirmation whose transaction ends in a failure after the step ('. $cName. '), and whose row cannot be written afterwards either: the address is changed in Members and the answer is 303 - the request does not throw - and exactly one warning says that the mail waits with no row, naming no client and no address',
		$xCode !== '' && $xAnswer[0] === 303 && count( $xWarnings ) === 1 && str_contains( (string) $xWarnings[0], 'with no row that names its key (the database refused)' ) === true && str_contains( (string) $xWarnings[0], (string) $xc['number'] ) === false && str_contains( (string) $xWarnings[0], 'endheld' ) === false
		&& $cAddress( $xa ) === 'endheld'. $cSlug. '.new@client.example' );
	check( '...the mail to the owner waits in the outbox under its key, once, and no row keeps the key - the limit the docblock names',
		$bOwnerWaits() === $xOwnerBefore + 1 && $pmStates( $race, [ $xKey ] ) === [ $xKey => \Nino\Mail::STATE_WAITING ] && $cRowsOf( $xGroup ) === [] );
	$xDeleted = substr( $deleteIt( $xc ), 0, 3 );
	check( '...the deletion of that client is done and leaves that one mail where it is and nothing else of the client',
		$xDeleted === '200' && $pmWaiting( $race, [ $xKey ] ) === [ $xKey ] && in_array( 'endheld'. $cSlug. '@client.example', ptWaitingTo( $race ), true ) === false );
	ptAsk( $race, static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Mail::withdraw( $a, [ $xKey ] ) );

	// Where the database lets go before the row is written once more, the row is there and the deletion finds the mail
	[ $yc, $ya, $ys, $yCode ] = $bAsked( 'End Freed '. $cName, 'endfreed'. $cSlug. '.new@client.example' );
	$yGroup = \Nino\Modules\Crm\Clients::group( (string) $yc['number'] );
	$yOwnerBefore = $bOwnerWaits();
	$cRun( $cMake );
	ptArm( $signals, 'before-catch-up' );
	$yConfirming = $once( [ 'op' => 'code', 'session' => $ys, 'code' => $yCode ], '', [ 'PT_HOLD_MAIL' => '1' ] );
	$gets( $signals. '/held-before-catch-up' );
	$cRun( $cDrop );
	unlink( $signals. '/hold-before-catch-up' );
	touch( $signals. '/release-before-catch-up' );
	$yResult = $finish( $yConfirming );
	$yKey = $cKeyOf( $yc, 'endfreed'. $cSlug. '@client.example', 'endfreed'. $cSlug. '.new@client.example' );
	check( 'a confirmation whose transaction ends in a failure after the step ('. $cName. '), where the database lets go before the row is written once more: the address is changed in Members, the answer is 303, no warning is raised, the mail waits and its row names its key',
		$yCode !== '' && ( $yResult['result'] ?? '' ) === '303' && ( $yResult['warnings'] ?? [ 'none' ] ) === [] && $cAddress( $ya ) === 'endfreed'. $cSlug. '.new@client.example'
		&& $bOwnerWaits() === $yOwnerBefore + 1 && $pmStates( $race, [ $yKey ] ) === [ $yKey => \Nino\Mail::STATE_WAITING ] && count( $cRowsOf( $yGroup ) ) === 1 );
	$yDeleted = substr( $deleteIt( $yc ), 0, 3 );
	check( '...and the deletion of the client takes that mail out of the outbox with the notice to the old address',
		$yDeleted === '200' && $bOwnerWaits() === $yOwnerBefore && $pmWaiting( $race, [ $yKey ] ) === [] && $cRowsOf( $yGroup ) === [] && ptHolding( $race, 'End Freed '. $cName ) === [] );
}
ninoWarnings();

// A step that makes a mail to the owner and answers false is taken back whole: the mail is dropped with its row, it is not queued
$vClient = ptClient( $race, [ 'company' => 'Refused Ltd' ] );
$vGroup = \Nino\Modules\Crm\Clients::group( (string) $vClient['number'] );
$vRefused = ptAsk( $race, static function( array &$a ) use ( $vClient, $vGroup ): array {

	$answer = \Nino\Modules\CrmPortal\Write::run( $a, static function() use ( &$a, $vClient ): bool {

		\Nino\Modules\CrmPortal\Mail::problem( $a, $vClient, [ 'member_name' => 'Refused', 'member_email' => 'refused@client.example' ], 'A report of a step that refuses', '/portal', 'Agent', gmdate( 'Y-m-d\TH:i:s\Z' ), 9513 );

		return false;
	} );

	return [ $answer, \Nino\Mail::state( $a, 'crm-portal/problem-9513' ), count( \Nino\Modules\CrmPortal\Mail::kept( $a, $vGroup ) ) ];
} );
check( 'a step that makes a mail to the owner and answers false is the answer false, and nothing waits for it: the key says nothing is known of the mail and no row is left',
	$vRefused === [ false, \Nino\Mail::STATE_UNKNOWN, 0 ] );
$deleteIt( $vClient );

// The key of the mail about changed data is made of what was posted and of what the client was: the same data posted from two states of the client are two changes and two mails, each under a key of its own, and the deletion of the client takes both
[ $nc, $na, $ns ] = $anew( 'Data Twice' );
$nPost = [ 'company' => 'Hold Data Twice', 'street' => 'Twice Street 1', 'zip' => '80331', 'city' => 'Muenchen', 'country' => 'DE' ];
$nGroup = \Nino\Modules\Crm\Clients::group( (string) $nc['number'] );
$nOwnerBefore = $bOwnerWaits();
ptServe( $race, $ns, '/.crm/portal/data', 'POST', $nPost );
ptAsk( $race, static fn( array &$a ): mixed => \Nino\Modules\Crm\Clients::change( $a, (int) $nc['id'], [ 'street' => 'Owner Street 9', 'zip' => '10115', 'city' => 'Berlin' ] + $nPost ) );
ptFresh( $race );
ptServe( $race, $ns, '/.crm/portal/data', 'POST', $nPost );
$nKeys = array_values( array_map( static fn( string $name ): string => (string) substr( $name, strlen( 'mail.'. $nGroup. '.' ) ), array_values( array_filter( $pmRows( $race ), static fn( string $name ): bool => str_starts_with( $name, 'mail.'. $nGroup. '.' ) ) ) ) );
check( 'the same data posted twice from two states of the client - the owner changed the client between the posts - are two mails to the owner under two keys, each waiting with its row',
	$bOwnerWaits() === $nOwnerBefore + 2 && count( $nKeys ) === 2 && count( array_unique( $nKeys ) ) === 2 && $pmWaiting( $race, $nKeys ) === $nKeys );
$nDeleted = substr( $deleteIt( $nc ), 0, 3 );
check( '...and the deletion of the client takes both of them out of the outbox',
	$nDeleted === '200' && $bOwnerWaits() === $nOwnerBefore && $pmWaiting( $race, $nKeys ) === [] && array_filter( $pmRows( $race ), static fn( string $name ): bool => str_starts_with( $name, 'mail.'. $nGroup. '.' ) ) === [] );

// A report of a problem whose COMMIT a reader of the file refuses is a write that is taken back whole: the 503 of a busy portal, no report, no row of a key and no mail to the owner
[ $pc, $pa, $ps ] = $anew( 'Reader Report' );
$pGroup = \Nino\Modules\Crm\Clients::group( (string) $pc['number'] );
$pOwnerBefore = $bOwnerWaits();
ninoWarnings();
$pSession = $ps;
$pAnswer = $withReader( static function() use ( $race, &$pSession ): array {
	$answer = ptServe( $race, $pSession, '/.crm/portal/problem', 'POST', [ 'text' => 'A report while a reader holds the file' ] );

	return [ $answer[0], $answer[1]['Retry-After'] ?? '' ];
} );
check( 'a report of a problem whose COMMIT a reader of the file refuses is the 503 with Retry-After: no report is kept, no row keeps a key, no mail to the owner waits, and no warning was raised',
	$pAnswer === [ 503, '5' ] && (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM portal_problems WHERE client_id = :c', [ 'c' => $pc['id'] ] )[0]['n'] === 0 && array_filter( $pmRows( $race ), static fn( string $name ): bool => str_starts_with( $name, 'mail.'. $pGroup. '.' ) ) === []
	&& $bOwnerWaits() === $pOwnerBefore && ninoWarnings() === [] );
$deleteIt( $pc );

// A transaction of Write inside another: the mails wait for the COMMIT of the one that is outermost. The package runs none inside another; the pins ask the class directly
$fClient = ptClient( $race, [ 'company' => 'Nested Ltd' ] );
$fGroup = \Nino\Modules\Crm\Clients::group( (string) $fClient['number'] );
$fAt = gmdate( 'Y-m-d\TH:i:s\Z' );
$fAccount = [ 'member_name' => 'Nested', 'member_email' => 'nested@client.example' ];
$fOpen = ptAsk( $race, static function( array &$a ) use ( $fClient, $fGroup, $fAt, $fAccount ): array {

	$during = '';

	try {
		\Nino\Modules\CrmPortal\Write::run( $a, static function() use ( &$a, $fClient, $fAt, $fAccount, &$during ): bool {

			\Nino\Modules\CrmPortal\Mail::problem( $a, $fClient, $fAccount, 'A report in a transaction that goes back', '/portal', 'Agent', $fAt, 9511 );

			// The end of a transaction that runs inside the open one does not put the mails of the open one into the outbox
			\Nino\Modules\CrmPortal\Write::run( $a, static fn(): bool => true );
			$during = \Nino\Mail::state( $a, 'crm-portal/problem-9511' );

			throw new \RuntimeException( 'the step goes back' );
		} );
	}
	catch( \RuntimeException $e ) {
	}

	return [ $during, \Nino\Mail::state( $a, 'crm-portal/problem-9511' ), count( \Nino\Modules\CrmPortal\Mail::kept( $a, $fGroup ) ) ];
} );
check( 'a transaction of Write that ends inside another one queues nothing: the mail of the outer one is not in the outbox while it is open, and where it goes back no mail waits and no row is left',
	$fOpen === [ \Nino\Mail::STATE_UNKNOWN, \Nino\Mail::STATE_UNKNOWN, 0 ] );

// The limit the docblock of Write names: the inner transaction goes back and the outer one goes through - the mail of the inner one is queued with the COMMIT of the outer one, and its row went back with the savepoint
$fInner = ptAsk( $race, static function( array &$a ) use ( $fClient, $fGroup, $fAt, $fAccount ): array {

	\Nino\Modules\CrmPortal\Write::run( $a, static function() use ( &$a, $fClient, $fAt, $fAccount ): bool {

		\Nino\Modules\CrmPortal\Write::run( $a, static function() use ( &$a, $fClient, $fAt, $fAccount ): bool {

			\Nino\Modules\CrmPortal\Mail::problem( $a, $fClient, $fAccount, 'A report of an inner transaction that goes back', '/portal', 'Agent', $fAt, 9512 );

			return false;
		} );

		return true;
	} );

	return [ \Nino\Mail::state( $a, 'crm-portal/problem-9512' ), count( \Nino\Modules\CrmPortal\Mail::kept( $a, $fGroup ) ) ];
} );
check( 'an inner transaction of Write that goes back while the outer one goes through leaves its mail in the outbox with no row, as the docblock says',
	$fInner === [ \Nino\Mail::STATE_WAITING, 0 ] );
ptAsk( $race, static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Mail::withdraw( $a, [ 'crm-portal/problem-9512' ] ) );
$deleteIt( $fClient );


// A press that is killed after it took the accounts of the group out of Members - one with a row of the portal, one without - and before it took the notices out: the press after it asks for both
$GLOBALS['ptHold'] = true;
$kMake = static function( string $name ) use ( $bAsked, $race ): array {

	[ $client, $account, $session, $code ] = $bAsked( $name, strtolower( str_replace( ' ', '', $name ) ). '.new@client.example' );
	ptServe( $race, $session, '/.crm/portal/address/code', 'POST', [ 'code' => $code ] );

	return [ 'client' => $client, 'account' => $account ];
};
$kPsi = $kMake( 'Kill Psi' );
$kOmega = $kMake( 'Kill Omega' );
ptAsk( $race, static function( array &$a ) use ( $kPsi, $kOmega ): void {

	\Nino\Modules\Members::change( $a, (string) $kOmega['account']['id'], [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $kPsi['client']['number'] ) ] );
	\Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM client_accounts WHERE member_id = :m', [ 'm' => $kOmega['account']['id'] ] );
} );
$kKeys = [ 'members/changed-'. $kPsi['account']['id']. '-0', 'members/changed-'. $kOmega['account']['id']. '-0' ];
ptArm( $signals, 'after-remove-groups' );
$killed = $once( [ 'op' => 'delete', 'admin' => $raceAdmin, 'client' => $kPsi['client'], 'started' => $signals. '/started-killed' ] );
$gets( $signals. '/held-after-remove-groups' );
proc_terminate( $killed[0], 9 );
proc_close( $killed[0] );
unlink( $signals. '/hold-after-remove-groups' );
$kJournal = (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM settings WHERE key = :key', [ 'key' => 'erasing.'. $kPsi['client']['number'] ] )[0]['n'];
$kLeft = $pmWaiting( $race, $kKeys );
$kAccounts = ptAsk( $race, static fn( array &$a ): array => [ \Nino\Modules\Members::account( $a, (string) $kPsi['account']['id'] ), \Nino\Modules\Members::account( $a, (string) $kOmega['account']['id'] ) ] );
$kDone = ptAnswer( $race, $raceAdmin, 'crm-clients/delete', [ 'number' => (string) $kPsi['client']['number'], 'confirm' => (string) $kPsi['client']['number'] ] );
check( 'a deletion whose process is killed after the accounts of the group went out of Members - one with a row of the portal, one without - is finished by the next press: the journal and both notices are there after the kill, and none after the press',
	$kJournal === 1 && $kLeft === $kKeys && $kAccounts === [ null, null ] && str_starts_with( $kDone, '200' ) === true && $pmWaiting( $race, $kKeys ) === [] && (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM settings WHERE key = :key', [ 'key' => 'erasing.'. $kPsi['client']['number'] ] )[0]['n'] === 0 );
$deleteIt( $kOmega['client'] );
ninoWarnings();

// The file of Members cannot be read when the journal is made and is read by the time the accounts are taken out: the press reads the group before any account goes and keeps what it read, so that the press after a kill asks for the same accounts and takes their notices out
$GLOBALS['ptHold'] = true;
$jPsi = $kMake( 'Unread Psi' );
$jOmega = $kMake( 'Unread Omega' );
ptAsk( $race, static function( array &$a ) use ( $jPsi, $jOmega ): void {

	\Nino\Modules\Members::change( $a, (string) $jOmega['account']['id'], [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $jPsi['client']['number'] ) ] );
	\Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM client_accounts WHERE member_id = :m', [ 'm' => $jOmega['account']['id'] ] );
} );
$jKeys = [ 'members/changed-'. $jPsi['account']['id']. '-0', 'members/changed-'. $jOmega['account']['id']. '-0' ];
$jFile = ptAsk( $race, static fn( array &$a ): string => \Nino\Filesystem::path( $a, '/data/members.php' ) );
$jText = (string) file_get_contents( $jFile );
file_put_contents( $jFile, "<?php return 'broken';\n" );
clearstatcache();
ptArm( $signals, 'before-unread' );
ptArm( $signals, 'after-remove-groups' );
$jKilled = $once( [ 'op' => 'delete', 'admin' => $raceAdmin, 'client' => $jPsi['client'], 'started' => $signals. '/started-unread' ] );
$gets( $signals. '/held-before-unread' );
file_put_contents( $jFile, $jText );
clearstatcache();
unlink( $signals. '/hold-before-unread' );
touch( $signals. '/release-before-unread' );
$gets( $signals. '/held-after-remove-groups' );
proc_terminate( $jKilled[0], 9 );
proc_close( $jKilled[0] );
unlink( $signals. '/hold-after-remove-groups' );
$jLeft = $pmWaiting( $race, $jKeys );
$jJournal = $pmJournal( $race, $jPsi['client'] );
$jRow = (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM portal_state WHERE name = :name', [ 'name' => 'accounts.'. \Nino\Modules\Crm\Clients::group( (string) $jPsi['client']['number'] ) ] )[0]['n'];
$jDone = ptAnswer( $race, $raceAdmin, 'crm-clients/delete', [ 'number' => (string) $jPsi['client']['number'], 'confirm' => (string) $jPsi['client']['number'] ] );
check( 'a deletion whose journal was made while the file of Members could not be read, and whose process is killed after the accounts went out of Members: the journal stays, the press read the group before and kept it, both notices wait - the one of the account with a row and the one of the account without -, and the press after it takes both out and is done, with the journal and the kept ids gone',
	$jLeft === $jKeys && $jJournal === 1 && $jRow === 1 && str_starts_with( $jDone, '200' ) === true && $pmWaiting( $race, $jKeys ) === [] && $pmJournal( $race, $jPsi['client'] ) === 0
	&& (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM portal_state WHERE name = :name', [ 'name' => 'accounts.'. \Nino\Modules\Crm\Clients::group( (string) $jPsi['client']['number'] ) ] )[0]['n'] === 0 );
$deleteIt( $jOmega['client'] );
ninoWarnings();

// The same journal, and a press that fails after the accounts went and not by a kill - the outbox cannot be written -: the press after the repair is the one that takes the notices out, and it says done only then
$GLOBALS['ptHold'] = true;
$hPsi = $kMake( 'Failed Psi' );
$hOmega = $kMake( 'Failed Omega' );
ptAsk( $race, static function( array &$a ) use ( $hPsi, $hOmega ): void {

	\Nino\Modules\Members::change( $a, (string) $hOmega['account']['id'], [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $hPsi['client']['number'] ) ] );
	\Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM client_accounts WHERE member_id = :m', [ 'm' => $hOmega['account']['id'] ] );
} );
$hKeys = [ 'members/changed-'. $hPsi['account']['id']. '-0', 'members/changed-'. $hOmega['account']['id']. '-0' ];
$hFile = ptAsk( $race, static fn( array &$a ): string => \Nino\Filesystem::path( $a, '/data/members.php' ) );
$hText = (string) file_get_contents( $hFile );
$hNumber = (string) $hPsi['client']['number'];
file_put_contents( $hFile, "<?php return 'broken';\n" );
clearstatcache();
$hFirst = $deleteIt( $hPsi['client'] );
file_put_contents( $hFile, $hText );
clearstatcache();
$hMid = [ $pmJournal( $race, $hPsi['client'] ), $pmWaiting( $race, $hKeys ) ];
$hRow = 'accounts.'. \Nino\Modules\Crm\Clients::group( $hNumber );

// A row of kept ids that cannot be read is no row with no ids: the press is not done and takes no account out
ptAsk( $race, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO portal_state ( name, value ) VALUES ( :name, :value )', [ 'name' => $hRow, 'value' => 'not json' ] ) );
$hBad = ptAnswer( $race, $raceAdmin, 'crm-clients/delete', [ 'number' => $hNumber, 'confirm' => $hNumber ] );
$hBadLeft = ptAsk( $race, static fn( array &$a ): array => [ \Nino\Modules\Members::account( $a, (string) $hPsi['account']['id'] ) !== null, \Nino\Modules\Members::account( $a, (string) $hOmega['account']['id'] ) !== null ] );
ptAsk( $race, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM portal_state WHERE name = :name', [ 'name' => $hRow ] ) );
ninoWarnings();
FaultFs::on( [ 'rename' => static fn( string $to ): bool => basename( $to ) === 'mail-queue.php' ] );
$hSecond = ptAnswer( $race, $raceAdmin, 'crm-clients/delete', [ 'number' => $hNumber, 'confirm' => $hNumber ] );
FaultFs::off();
ninoWarnings();
$hStuck = [ $pmJournal( $race, $hPsi['client'] ), $pmWaiting( $race, $hKeys ), ptAsk( $race, static fn( array &$a ): array => [ \Nino\Modules\Members::account( $a, (string) $hPsi['account']['id'] ), \Nino\Modules\Members::account( $a, (string) $hOmega['account']['id'] ) ] ) ];
$hThird = ptAnswer( $race, $raceAdmin, 'crm-clients/delete', [ 'number' => $hNumber, 'confirm' => $hNumber ] );
check( 'a deletion whose journal was made while the file of Members could not be read is not done where the row of the ids that a press kept cannot be read: no account is taken out',
	str_starts_with( $hBad, '200' ) === false && $hBadLeft === [ true, true ] );
check( 'a deletion whose journal was made while the file of Members could not be read is not done while the file is unread; the press that reads it takes the accounts out and cannot write the outbox and is not done either - the journal stays, both notices wait and both accounts are gone -, and the press after the repair takes both notices out and is done',
	str_starts_with( $hFirst, '200' ) === false && $hMid === [ 1, $hKeys ] && str_starts_with( $hSecond, '200' ) === false && $hStuck === [ 1, $hKeys, [ null, null ] ] && str_starts_with( $hThird, '200' ) === true && $pmWaiting( $race, $hKeys ) === [] && $pmJournal( $race, $hPsi['client'] ) === 0
	&& (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM portal_state WHERE name = :name', [ 'name' => 'accounts.'. \Nino\Modules\Crm\Clients::group( $hNumber ) ] )[0]['n'] === 0 );
$deleteIt( $hOmega['client'] );
ninoWarnings();

// The file of Members cannot be read when the journal is made, and between the press reading the group and taking the accounts out the owner links an account of the group with another client: its notice waits on - only the notices of accounts that Members does not have are taken out
$GLOBALS['ptHold'] = true;
$mPsi = $kMake( 'Moved Psi' );
$mOmega = $kMake( 'Moved Omega' );
$mOther = $kMake( 'Moved Other' );
ptAsk( $race, static function( array &$a ) use ( $mPsi, $mOmega ): void {

	\Nino\Modules\Members::change( $a, (string) $mOmega['account']['id'], [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $mPsi['client']['number'] ) ] );
	\Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM client_accounts WHERE member_id = :m', [ 'm' => $mOmega['account']['id'] ] );
} );
$mKeys = [ 'members/changed-'. $mPsi['account']['id']. '-0', 'members/changed-'. $mOmega['account']['id']. '-0' ];
$mFile = ptAsk( $race, static fn( array &$a ): string => \Nino\Filesystem::path( $a, '/data/members.php' ) );
$mText = (string) file_get_contents( $mFile );
file_put_contents( $mFile, "<?php return 'broken';\n" );
clearstatcache();
ptArm( $signals, 'before-unread' );
ptArm( $signals, 'before-remove-groups' );
$mRunning = $once( [ 'op' => 'delete', 'admin' => $raceAdmin, 'client' => $mPsi['client'], 'started' => $signals. '/started-moved' ] );
$gets( $signals. '/held-before-unread' );
file_put_contents( $mFile, $mText );
clearstatcache();
unlink( $signals. '/hold-before-unread' );
touch( $signals. '/release-before-unread' );
$gets( $signals. '/held-before-remove-groups' );
ptAsk( $race, static fn( array &$a ): mixed => \Nino\Modules\Members::change( $a, (string) $mOmega['account']['id'], [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $mOther['client']['number'] ) ] ) );
unlink( $signals. '/hold-before-remove-groups' );
touch( $signals. '/release-before-remove-groups' );
$mResult = $finish( $mRunning );
$mAccounts = ptAsk( $race, static fn( array &$a ): array => [ \Nino\Modules\Members::account( $a, (string) $mPsi['account']['id'] ), (string) ( \Nino\Modules\Members::account( $a, (string) $mOmega['account']['id'] )['group'] ?? '' ) ] );
check( 'a deletion whose journal was made while the file of Members could not be read, where the owner links an account of the group with another client before the accounts are taken out: the deletion is done, the account that was taken out has no notice waiting and the account that lives on - in the group of the other client - keeps its notice',
	str_starts_with( (string) ( $mResult['result'] ?? '' ), '200' ) === true && $mAccounts === [ null, \Nino\Modules\Crm\Clients::group( (string) $mOther['client']['number'] ) ] && $pmWaiting( $race, $mKeys ) === [ $mKeys[1] ] && $pmJournal( $race, $mPsi['client'] ) === 0 );
$deleteIt( $mOther['client'] );
$deleteIt( $mOmega['client'] );
ptAsk( $race, static function( array &$a ) use ( $mKeys ): void {

	foreach( $mKeys as $mKey )
		\Nino\Mail::withdraw( $a, $mKey );
} );
ninoWarnings();

// Members is off while a deletion has something of Members open: the step is not done - the journal stays, the accounts and their notices stay - and the press with Members on ends it
$oGroup = static fn( array $client ): string => \Nino\Modules\Crm\Clients::group( (string) $client['number'] );
$oRow = static fn( array $client ): int => (int) ptRows( $race, 'SELECT COUNT(*) AS n FROM portal_state WHERE name = :name', [ 'name' => 'accounts.'. $oGroup( $client ) ] )[0]['n'];
$oMake = static function( string $tag ) use ( $kMake, $race ): array {

	$psi = $kMake( $tag. ' Psi' );
	$omega = $kMake( $tag. ' Omega' );
	ptAsk( $race, static function( array &$a ) use ( $psi, $omega ): void {

		\Nino\Modules\Members::change( $a, (string) $omega['account']['id'], [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $psi['client']['number'] ) ] );
		\Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM client_accounts WHERE member_id = :m', [ 'm' => $omega['account']['id'] ] );
		\Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM client_accounts WHERE member_id = :m', [ 'm' => $psi['account']['id'] ] );
	} );

	return [ $psi, $omega, [ 'members/changed-'. $psi['account']['id']. '-0', 'members/changed-'. $omega['account']['id']. '-0' ] ];
};
$oPress = static fn( array $client ): string => ptAnswer( $race, $raceAdmin, 'crm-clients/delete', [ 'number' => (string) $client['number'], 'confirm' => (string) $client['number'] ] );
$oFile = ptAsk( $race, static fn( array &$a ): string => \Nino\Filesystem::path( $a, '/data/members.php' ) );

// (a) the journal says that the file of Members could not be read, and an account of the group has no row
$GLOBALS['ptHold'] = true;
[ $aPsi, $aOmega, $aKeys ] = $oMake( 'Off A' );
$oText = (string) file_get_contents( $oFile );
file_put_contents( $oFile, "<?php return 'broken';\n" );
clearstatcache();
$aFirst = $deleteIt( $aPsi['client'] );
file_put_contents( $oFile, $oText );
clearstatcache();
ptSwitch( $race, 'members', false );
$aOff = $oPress( $aPsi['client'] );
ptSwitch( $race, 'members', true );
$aHeld = [ $pmJournal( $race, $aPsi['client'] ), $pmWaiting( $race, $aKeys ), ptAsk( $race, static fn( array &$a ): bool => \Nino\Modules\Members::account( $a, (string) $aOmega['account']['id'] ) !== null ) ];
$aOn = $oPress( $aPsi['client'] );
check( 'a deletion whose journal says that the file of Members could not be read is not done while Members is off: the journal stays, the account of the group with no row is still in Members and its notice waits - and the press with Members on takes both notices out and is done',
	str_starts_with( $aFirst, '200' ) === false && str_starts_with( $aOff, '200' ) === false && $aHeld === [ 1, $aKeys, true ] && str_starts_with( $aOn, '200' ) === true && $pmWaiting( $race, $aKeys ) === [] && $pmJournal( $race, $aPsi['client'] ) === 0 );
$deleteIt( $aOmega['client'] );
ninoWarnings();

// (b) a press kept the ids of the group in a row and took the accounts out, and failed at the outbox
[ $bPsi, $bOmega, $bKeys ] = $oMake( 'Off B' );
$oText = (string) file_get_contents( $oFile );
file_put_contents( $oFile, "<?php return 'broken';\n" );
clearstatcache();
$deleteIt( $bPsi['client'] );
file_put_contents( $oFile, $oText );
clearstatcache();
FaultFs::on( [ 'rename' => static fn( string $to ): bool => basename( $to ) === 'mail-queue.php' ] );
$bStuck = $oPress( $bPsi['client'] );
FaultFs::off();
ptSwitch( $race, 'members', false );
$bOff = $oPress( $bPsi['client'] );
ptSwitch( $race, 'members', true );
$bHeld = [ $pmJournal( $race, $bPsi['client'] ), $oRow( $bPsi['client'] ), $pmWaiting( $race, $bKeys ) ];
$bOn = $oPress( $bPsi['client'] );
check( 'a deletion whose press kept the ids of the group and took the accounts out, and could not write the outbox, is not done while Members is off: the journal and the row stay and both notices wait - and the press with Members on takes the notices out and is done, with the row gone',
	str_starts_with( $bStuck, '200' ) === false && str_starts_with( $bOff, '200' ) === false && $bHeld === [ 1, 1, $bKeys ] && str_starts_with( $bOn, '200' ) === true && $pmWaiting( $race, $bKeys ) === [] && $pmJournal( $race, $bPsi['client'] ) === 0 && $oRow( $bPsi['client'] ) === 0 );
$deleteIt( $bOmega['client'] );
ninoWarnings();

// The step of a deletion with Members off, asked of the class for a group that no client holds: done only where the journal names no account, does not say unread and no row of kept ids names the group - a row that cannot be read is not done
$gGroup = $oGroup( $aPsi['client'] );
$gAsk = static fn( array $journal ): bool => ptAsk( $race, static function( array &$a ) use ( $journal ): bool {

	$done = [];

	return \Nino\Modules\CrmPortal\Erasure::finish( $a, $journal, $done );
} );
$gPut = static fn( string $value ): int => ptAsk( $race, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO portal_state ( name, value ) VALUES ( :name, :value ) ON CONFLICT( name ) DO UPDATE SET value = excluded.value', [ 'name' => 'accounts.'. $gGroup, 'value' => $value ] ) );
ptSwitch( $race, 'members', false );
$gNone = $gAsk( [ 'group' => $gGroup, 'members' => [], 'unread' => 0 ] );
$gUnread = $gAsk( [ 'group' => $gGroup, 'members' => [], 'unread' => 1 ] );
$gMember = $gAsk( [ 'group' => $gGroup, 'members' => [ '0123456789ab' ], 'unread' => 0 ] );
$gPut( '["0123456789ab"]' );
$gRow = $gAsk( [ 'group' => $gGroup, 'members' => [], 'unread' => 0 ] );
$gPut( 'not json' );
$gBad = $gAsk( [ 'group' => $gGroup, 'members' => [], 'unread' => 0 ] );
ptAsk( $race, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM portal_state WHERE name = :name', [ 'name' => 'accounts.'. $gGroup ] ) );
ptSwitch( $race, 'members', true );
check( 'the step of a deletion with Members off is done where nothing of Members can be open, and not where the journal names an account, says that the file was unread, or a row of kept ids names the group - or cannot be read',
	$gNone === true && $gUnread === false && $gMember === false && $gRow === false && $gBad === false );

// A client that holds the group takes the row of the ids away with it: the journal of a deletion that a restore left is no business of the step
$dClient = ptClient( $race, [ 'company' => 'Row Holder Ltd' ] );
$dGroup = $oGroup( $dClient );
ptAsk( $race, static fn( array &$a ): int => \Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO portal_state ( name, value ) VALUES ( :name, :value )', [ 'name' => 'accounts.'. $dGroup, 'value' => '["0123456789ab"]' ] ) );
$dRow = $oRow( $dClient );
$dAnswer = ptAsk( $race, static function( array &$a ) use ( $dGroup ): bool {

	$done = [];

	return \Nino\Modules\CrmPortal\Erasure::finish( $a, [ 'group' => $dGroup, 'members' => [], 'unread' => 0 ], $done );
} );
check( 'the step of a deletion for a group that a client holds is done and takes the row of the kept ids with it',
	$dRow === 1 && $dAnswer === true && $oRow( $dClient ) === 0 );
$deleteIt( $dClient );

// The database is held for longer than the connection waits, in a second process: a mail whose key is kept already is queued, and the look at the client that cannot be made is no "the client is gone"
[ $lc, $la, $ls ] = $anew( 'Locker Mail' );
@unlink( $signals. '/held-locker' );
@unlink( $signals. '/release-locker' );
$locking = $once( [ 'op' => 'locker', 'signals' => $signals ] );
$gets( $signals. '/held-locker' );
ninoWarnings();
$lAnswer = ptAsk( $race, static function( array &$a ) use ( $lc ): string {

	try {
		return (string) \Nino\Modules\CrmPortal\Mail::problem( $a, $lc, [ 'member_name' => 'Lock', 'member_email' => 'lockermail@client.example' ], 'A report while the file is held', '/portal', 'Agent', gmdate( 'Y-m-d\TH:i:s\Z' ), 9401, true );
	}
	catch( \Throwable $e ) {
		return get_class( $e );
	}
} );
touch( $signals. '/release-locker' );
$finish( $locking );
$lState = $pmStates( $race, [ 'crm-portal/problem-9401' ] );
$lWarnings = ninoWarnings();
check( 'a mail whose key is kept is queued while the database is held by another process, and the look at the client that the held file refuses does not take it back',
	$lAnswer === '1' && $lState === [ 'crm-portal/problem-9401' => \Nino\Mail::STATE_WAITING ] );
ptAsk( $race, static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Mail::withdraw( $a, [ 'crm-portal/problem-9401' ] ) );
$GLOBALS['ptHold'] = false;

// The client is deleted after the key of a mail is kept and before the mail is queued: the deletion has nothing to take back, and the request that queues the mail takes it back itself
[ $qc, $qa, $qs ] = $anew( 'Hold Queue' );
ptArm( $signals, 'before-queue' );
$queued1 = $once( [ 'op' => 'problem', 'session' => $qs, 'client' => $qc ], '', [ 'PT_HOLD_MAIL' => '1' ] );
$gets( $signals. '/held-before-queue' );
$problemId = (int) ( ptRows( $race, 'SELECT id FROM portal_problems WHERE client_id = :c', [ 'c' => $qc['id'] ] )[0]['id'] ?? 0 );
$queuedDeleted = substr( $deleteIt( $qc ), 0, 3 );
$keptBefore = array_values( array_filter( $pmRows( $race ), static fn( string $name ): bool => str_starts_with( $name, 'mail.'. \Nino\Modules\Crm\Clients::group( (string) $qc['number'] ). '.' ) ) );
unlink( $signals. '/hold-before-queue' );
touch( $signals. '/release-before-queue' );
$queuedR = $finish( $queued1 );
check( 'a client that is deleted between the key of its report and the mail: the deletion finds nothing of the mail in the outbox and is done, the request that was held makes the mail and takes it back at once - nothing waits under the key, no text of the client is in the outbox, and no warning was raised',
	$problemId > 0 && $queuedDeleted === '200' && $queuedR['result'] === '303' && ( $queuedR['warnings'] ?? [ 'none' ] ) === [] && $keptBefore === [] && $pmStates( $race, [ 'crm-portal/problem-'. $problemId ] ) === [ 'crm-portal/problem-'. $problemId => \Nino\Mail::STATE_UNKNOWN ]
	&& ptAsk( $race, static fn( array &$a ): int => \Nino\Mail::queued( $a )['waiting'] ) === 0 && ptHolding( $race, 'A report of the race, long enough' ) === [] );

touch( $signals. '/stop' );
proc_close( $process );
ksort( $seen );
check( $rounds. ' rounds in which the write of the portal and the deletion of its client run at once, one after the other and the other way round, in two processes with signal files and a transport that takes no mail: every answer is true to one of the orders, the deletion is done, no row of a client that is gone is left (accounts, messages, reports, dismissals, records, logbook), no account of its group is left in Members, no mail of it waits in the outbox and no row keeps the key of one, and no warning was raised - '. json_encode( $seen ), $bad === [] );

if( $bad !== [] )
	echo '  '. implode( "\n  ", array_slice( $bad, 0, 8 ) ). "\n";

$lastWarnings = ninoWarnings();
check( 'no warning of PHP or of the package was raised in the process of the suite since the last pin that looked at the warnings, which the writes of the races and of the held writes are - the second processes are asked for theirs in the pins of each', $lastWarnings === [] );
// What the suite made on the disk goes: the projects, the copy of the features and the signal files - the project of $a is the harness's to take
foreach( $GLOBALS['ptSandboxes'] as $folder )
	if( $folder !== ninoSandboxDir( $a ) )
		ptRemove( $folder );

ptRemove( $features );
ninoDone( $a );

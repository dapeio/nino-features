<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-cache-smoke.php		The page cache of the site and the endpoint of the CRM: what the CRM writes through POST /crm/api - the texts of the company, the elements, what a package keeps - is what the pages of the site show, and
 *												the kernel drops the cache only after a post below /_admin. Every request goes the way a request of the site goes (the route, the guard of the token, the session, the permission, the endpoint) over a
 *												project whose cache is on and holds a page of the site: after an action that went through the cache is empty, the mark of the last drop is a new one and the page the site draws is the new state; after an action
 *												that only reads, and after a post that is turned away before an action is called (no token, no session, no permission of the endpoint, no action, a body that is none, a feature that is off) the page stands, byte for byte,
 *												with the mark it had. An action that was called drops the cache whatever it answers (a refusal after a write is a write), when it ends in an exception, and when php ends in the middle of it (a process of its own, with a
 *												warning); the drop comes after the action, once; one that takes a file does as any other. Which actions are reads is a list the pins read from the table of the endpoint, for the core and for each package of the catalogue
 *												that is there, with the list that is fixed here; and each of them, asked in a project whose base texts are of an older version, leaves every file below private/ and public/ (bytes and time of change) and every row of
 *												crm.sqlite as it was.
 *												One pin for each behaviour, over the structure and never the words. It travels with the feature and runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/Crm/tests/crm-cache-smoke.php
 *	       NINO_ROOT=../nino php features/Crm/tests/crm-cache-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__ );

/**
 *	Copy a folder with what is in it
 *
 *	@param		string		$from
 *	@param		string		$to
 *
 *	@return 	void
 */
function ccCopy( string $from, string $to ): void {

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
function ccRemove( string $folder ): void {

	if( is_dir( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/*	The features directory of the suite: a folder of its own with a copy of the core and the package of the suite, which enters actions that read, write, fail and take a file	*/
$features = sys_get_temp_dir(). '/nino-crm-cache-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features. '/Crm', 0755, true );

foreach( [ 'Crm.php', 'feature.php' ] as $file )
	copy( $source. '/'. $file, $features. '/Crm/'. $file );

foreach( array_diff( (array) scandir( $source ), [ '.', '..', 'tests' ] ) as $folder )
	if( is_dir( $source. '/'. $folder ) === true )
		ccCopy( $source. '/'. $folder, $features. '/Crm/'. $folder );

ccCopy( $source. '/tests/fixtures/CrmProbe', $features. '/CrmProbe' );

// The packages of the catalogue that dock to the endpoint, each with what it stands on: the folders of the catalogue that the core is in, those that are there. A package is looked at where it and its ground are there
$catalogue = dirname( $source );
$packages = [ 'crm-dates' => 'CrmDates', 'crm-documents' => 'CrmDocuments', 'crm-pdf' => 'CrmPdf', 'crm-portal' => 'CrmPortal', 'crm-files' => 'CrmFiles', 'crm-workshops' => 'CrmWorkshops', 'crm-mediareview' => 'CrmMediareview' ];
$ground = [ 'basis' => 'Basis', 'events' => 'Events', 'members' => 'Members', 'pdf' => 'Pdf', 'files' => 'Files' ];
$world = [];

foreach( $ground + $packages as $key => $name )
	if( is_dir( $catalogue. '/'. $name ) === true )
		$world[$key] = $name;

foreach( $world as $name )
	ccCopy( $catalogue. '/'. $name, $features. '/'. $name );

register_shutdown_function( static function() use ( $features ): void {

	foreach( array_merge( [ $features ], (array) ( $GLOBALS['ccSandboxes'] ?? [] ) ) as $folder )
		ccRemove( (string) $folder );
} );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-cache-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

/** The address of the page of the site the suite draws and stores	*/
const CC_PAGE = '/cache-page';

/**
 *	A request of a project that exists, with the page cache on: the app data of a sandbox that is on the disk already, the way a request builds it, with the modules the project lists and the cache among them
 *
 *	@param		string		$sandbox
 *	@param		array 		|null	$session
 *
 *	@return 	array
 */
function ccRequest( string $sandbox, ?array $session = null ): array {

	$_SESSION = $session ?? [];
	$_COOKIE = [];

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
	$appData['/nino/modules']									= array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Cache' ], (array) ( $config['/nino/modules'] ?? [] ) ) ) );
	$appData['/nino/auth/user']								= (array) ( $config['/nino/auth/user'] ?? [] );
	$appData['./nino/test/sandbox']						= $sandbox;
	$appData['./crm-probe/domain']						= true;
	$appData['./crm-probe/page']							= '/portal/files';

	// The cache is on, and the site has one page that shows the name of the company
	$appData['/nino/cache/status']						= true;
	$appData['/nino/cache/ttl']								= 600;
	$appData['/nino/cache/blacklist']					= [];
	$appData['/nino/http/routes']['GET:/'. CC_PAGE]	= [ 'uri' => CC_PAGE, 'locale' => 'de_DE', 'body' => '<p>name=[[/project/company/general/name]]</p>' ];

	\Nino\Html::init( $appData );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Modules::callModules( $appData, 'init' );

	return $appData;
}

/**
 *	One visit of the page of the site, from the first callback to the output: what a visitor gets and what the cache stores of it
 *
 *	@param		string		$where
 *	@param		bool			$store				Whether the output callback runs; false leaves the page rendered and not yet stored
 *
 *	@return 	array											[ the body, the app data of the request, the request - both empty where the cache answered ]
 */
function ccVisit( string $where, bool $store = true ): array {

	// A page the cache answers is the answer, and ends the request in the response phase: it is read the way the cache gives it, and the page is not drawn
	[ $hit, $stored ] = ccAnswer( $where );

	if( $hit === true )
		return [ $stored, [], [] ];

	$a = ccRequest( $where );
	$request = \Nino\request( $a, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => CC_PAGE, 'REMOTE_ADDR' => '127.0.0.1' ] );

	if( $store === true )
		\Nino\Callbacks::doCallbacks( $a, '/nino/http/output', $request );

	return [ (string) ( $request['/nino/http/response']['body'] ?? '' ), $a, $request ];
}

/**
 *	Whether the cache answers a visitor of the page at this moment, and with what: the cache is asked the way the response phase asks it, and it is not run to the end - an answer from the cache ends the request
 *
 *	@param		string		$where
 *
 *	@return 	array											[ whether it answers, the body it answers with ]
 */
function ccAnswer( string $where ): array {

	$a = ccRequest( $where );
	$request = ninoVisit( $a, CC_PAGE );
	$hit = \Nino\Modules\Cache::_prepare( $a, $request );

	return [ $hit, (string) ( $request['/nino/http/response']['body'] ?? '' ) ];
}

/**
 *	How many pages the cache holds
 *
 *	@param		string		$where
 *
 *	@return 	int
 */
function ccStored( string $where ): int {

	return count( (array) glob( $where. '/private/data/cache/*.php' ) );
}

/**
 *	The mark of the last drop of the cache
 *
 *	@param		string		$where
 *
 *	@return 	string										'' where the cache was never dropped
 */
function ccMark( string $where ): string {

	clearstatcache( true, $where. '/private/data/.cache-generation' );

	return trim( (string) @file_get_contents( $where. '/private/data/.cache-generation' ) );
}

/**
 *	The cache with the page of the site in it: dropped, the page drawn and stored, and the state that says so
 *
 *	@param		string		$where
 *
 *	@return 	array											[ the body that was stored, the mark ]
 */
function ccPrime( string $where ): array {

	$a = ccRequest( $where );
	\Nino\Modules\Cache::_invalidate( $a );

	[ $body ] = ccVisit( $where );

	return [ $body, ccMark( $where ) ];
}

/**
 *	Whether the cache stands as a prime left it: the page is in it, the cache answers with the same bytes and no drop came
 *
 *	@param		string		$where
 *	@param		array 		$primed				What ccPrime() answered
 *
 *	@return 	bool
 */
function ccStands( string $where, array $primed ): bool {

	[ $hit, $body ] = ccAnswer( $where );

	return ccStored( $where ) === 1 && $hit === true && $body === $primed[0] && ccMark( $where ) === $primed[1];
}

/**
 *	One post to the endpoint, the way the page makes it. Each is a request of its own, with the session of the account
 *
 *	@param		string		$where
 *	@param		array 		|null	$session
 *	@param		string		$action
 *	@param		mixed			$data
 *	@param		array 		$o						between (a function the probe runs after it wrote and before it answers), token (null: the token of the session; '' none), body (the body as it is), type (the Content-Type), fields and files (what php has read of a form)
 *
 *	@return 	array											[ status, body, the app data of the request ]
 */
function ccPost( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	$a = ccRequest( $where, $session );
	$token = array_key_exists( 'token', $o ) === true ? (string) $o['token'] : \Nino\Csrf::getToken( $a );
	$server = [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => $o['type'] ?? 'application/json' ];

	if( $token !== '' )
		$server['HTTP_X_CSRF_TOKEN'] = $token;

	$a['./crm-probe/between'] = $o['between'] ?? null;
	$request = ninoVisit( $a, '/crm/api', 'POST', $server );
	$request['/nino/http/request']['body'] = array_key_exists( 'body', $o ) === true ? $o['body'] : json_encode( [ 'action' => $action, 'data' => $data ] );

	$posted = $_POST;
	$files = $_FILES;
	$_POST = $o['fields'] ?? [];
	$_FILES = $o['files'] ?? [];

	try {
		\Nino\Http::response( $a, $request );
	}
	catch( \Throwable $e ) {

		// What a request that ends in an exception is to the person: the failure of the server
		$request['/nino/http/response']['statusCode'] = 500;
		$request['/nino/http/response']['body'] = [ 'thrown' => get_class( $e ) ];
	}
	finally {
		$_POST = $posted;
		$_FILES = $files;
	}

	return [ (int) $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['body'] ?? null, $a ];
}

/**
 *	What a project keeps on the disk and in the database of the CRM, as a picture: every file below private/ and public/ with the hash of its bytes and the time of its last change, and every row of every table of crm.sqlite
 *
 *	@param		string		$where
 *
 *	@return 	array											files => path => hash, rows => table => hash of its rows
 */
function ccImage( string $where ): array {

	$files = [];

	foreach( [ 'private', 'public' ] as $top ) {

		if( is_dir( $where. '/'. $top ) === false )
			continue;

		foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $where. '/'. $top, \FilesystemIterator::SKIP_DOTS ) ) as $item ) {

			$path = substr( (string) $item->getPathname(), strlen( $where ) + 1 );

			if( $item->isFile() === false || preg_match( '~^private/data/crm\.sqlite-~', $path ) === 1 )
				continue;

			// The bytes, and the time of the last change of the file: a write that puts the bytes that were there is one all the same. The file of the database is only the second - its bytes move with the journal
			$files[$path] = ( str_starts_with( $path, 'private/data/crm.sqlite' ) === false ? sha1_file( (string) $item->getPathname() ) : '' ). '@'. $item->getMTime();
		}
	}

	ksort( $files );
	$rows = [];

	if( is_file( $where. '/private/data/crm.sqlite' ) === true ) {

		$pdo = new \PDO( 'sqlite:'. $where. '/private/data/crm.sqlite' );
		$pdo->setAttribute( \PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION );

		foreach( $pdo->query( 'SELECT name FROM sqlite_master WHERE type = \'table\' ORDER BY name' )->fetchAll( \PDO::FETCH_COLUMN ) as $table )
			$rows[(string) $table] = sha1( json_encode( $pdo->query( 'SELECT * FROM "'. $table. '" ORDER BY 1, 2' )->fetchAll( \PDO::FETCH_NUM ) ) );

		$pdo = null;
	}

	return [ 'files' => $files, 'rows' => $rows ];
}

/**
 *	Every file of the project is made older than the time it takes to run a request, so that a file that a request writes - with the bytes it had or not - is the one whose time of change is new
 *
 *	@param		string		$where
 *
 *	@return 	void
 */
function ccBackdate( string $where ): void {

	foreach( [ 'private', 'public' ] as $top )
		if( is_dir( $where. '/'. $top ) === true )
			foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $where. '/'. $top, \FilesystemIterator::SKIP_DOTS ) ) as $item )
				if( $item->isFile() === true )
					touch( (string) $item->getPathname(), time() - 300 );

	clearstatcache();
}

/**
 *	What differs between two pictures of ccImage(), by name
 *
 *	@param		array 		$before
 *	@param		array 		$after
 *
 *	@return 	array											The files that are new, gone or changed, and the tables whose rows are not the same
 */
function ccDiffers( array $before, array $after ): array {

	$names = [];

	foreach( array_unique( array_merge( array_keys( $before['files'] ), array_keys( $after['files'] ) ) ) as $path )
		if( ( $before['files'][$path] ?? null ) !== ( $after['files'][$path] ?? null ) )
			$names[] = $path;

	foreach( array_unique( array_merge( array_keys( $before['rows'] ), array_keys( $after['rows'] ) ) ) as $table )
		if( ( $before['rows'][$table] ?? null ) !== ( $after['rows'][$table] ?? null ) )
			$names[] = 'rows of '. $table;

	return $names;
}

/**
 *	Put the version of the base texts that the project last ran for back to an older one, in config.php: the next request that is guarded by the workbench merges the words of the base unit into the texts of the project and writes the version
 *
 *	@param		string		$where
 *
 *	@return 	void
 */
function ccOlder( string $where ): void {

	$a = ccRequest( $where );
	$a['/nino/install/texts'] = '0.0.0';
	\Nino\AppData::writeContentData( $a, [ '/nino/install/texts' ] );
}

/**
 *	Post each action of a list over a project that is at rest, and say which of them is no read: one that does not answer 200 (a read that cannot be run in the world says nothing of what it writes), or leaves the project another picture.
 *	The version of the base texts is put back before each, so that what the guard of the workbench writes at its first request after an update is seen at every one
 *
 *	@param		string		$where
 *	@param		array 		|null	$session
 *	@param		array 		$cases				action => the data
 *
 *	@return 	array											action => what it did: the status, or the names of what changed
 */
function ccReadsWrite( string $where, ?array $session, array $cases ): array {

	$wrote = [];

	foreach( $cases as $action => $data ) {

		ccOlder( $where );
		ccBackdate( $where );
		$before = ccImage( $where );
		[ $status ] = ccPost( $where, $session, $action, $data );
		$changed = ccDiffers( $before, ccImage( $where ) );

		if( $status !== 200 || $changed !== [] )
			$wrote[$action] = $status. ' '. implode( ', ', $changed );
	}

	return $wrote;
}

/*	The process of a request that ends in the middle of its action: the suite itself, started a second time with the sandbox of the parent and the session of the account. Its action writes and raises a warning of php, which the runtime of the kernel
 *	answers with exit() - the kernel's own handler is the one that is set here, as in every request. What it says tells how far it came	*/
if( ( $argv[1] ?? '' ) === 'child' ) {

	set_error_handler( [ \Nino\Runtime::class, 'handleError' ] );
	echo "start\n";
	ccPost( (string) $argv[2], (array) json_decode( (string) getenv( 'CC_SESSION' ), true ), 'crm-probe/write', [ 'what' => 'a line', 'fail' => ( $argv[3] ?? '' ) === 'once' ? false : 'warn' ] );

	// The action went the normal way and dropped: a page that is drawn after that is the new state, and it has to be there when the process ends
	( $argv[3] ?? '' ) === 'once' && ccVisit( (string) $argv[2] );
	echo "end\n";
	exit( 0 );
}

$GLOBALS['ccSandboxes'] = [];

$project = ninoSandbox( 'crm-cache' );
$GLOBALS['ccSandboxes'][] = ninoSandboxDir( $project );
\Nino\Features::activate( $project, 'crm' );
\Nino\Features::activate( $project, 'crm-probe' );
$where = ninoSandboxDir( $project );
$a = ccRequest( $where );
\Nino\Auth::insertUser( $a, 'admin@example.org', 'admin password', [ '/*' ] );
\Nino\Auth::insertUser( $a, 'plain@example.org', 'plain password', [] );
$sessions = [];

foreach( [ 'admin@example.org' => 'admin password', 'plain@example.org' => 'plain password' ] as $mail => $password ) {
	$b = ccRequest( $where );
	\Nino\Auth::loginUser( $b, $mail, $password );
	$sessions[$mail] = $_SESSION;
}

// A project that was set up holds the words of the base unit, which the workbench merges into its texts at the first request it guards after an update: the endpoint asks the kernel directly, so the project has them from a first request of a panel
$b = ccRequest( $where, $sessions['admin@example.org'] );
ninoCall( $b, [ \Nino\Modules\Elements\Admin::class, 'apiTypes' ] );
$_POST = [];
ninoWarnings();
$admin = $sessions['admin@example.org'];
$plain = $sessions['plain@example.org'];

try {

	$a = ccRequest( $where );
	check( 'the cache of the suite is on, among the modules of the request, and the site has a page that shows the company', ( $a['/nino/cache/status'] ?? false ) === true && in_array( '\\Nino\\Modules\\Cache', $a['/nino/modules'], true ) === true );

	// A client for the actions that need one
	[ $status, $client ] = ccPost( $where, $admin, 'crm-clients/save', [ 'name' => 'Ada Example', 'city' => 'Berlin' ] );
	$clientId = (int) ( $client['client']['id'] ?? 0 );
	$number = (string) ( $client['client']['number'] ?? '' );
	check( 'a client is made through the endpoint', $status === 200 && $clientId > 0 && $number !== '' );

	// The page is stored, and the cache answers with it
	$primed = ccPrime( $where );
	check( 'the page of the site is stored: one file in the cache, a mark of the last drop, and the cache answers a visitor with the bytes that were stored', ccStored( $where ) === 1 && $primed[1] !== '' && ccStands( $where, $primed ) );

	/*	What the table of the endpoint says of the actions of the core	*/
	$table = \Nino\Modules\Crm\Api::actions( $a );
	$reads = array_keys( array_filter( $table, static fn( array $action ): bool => $action['package'] === 'crm' && $action['reads'] === true ) );
	sort( $reads );
	$expected = [ 'crm-clients/delete-preview', 'crm-clients/get', 'crm-clients/list', 'crm-logbook/list', 'crm-projects/get', 'crm-projects/list', 'crm-projects/shares', 'crm-tasks/list', 'crm-tasks/open', 'crm/notifications', 'crm/overview',
		'crm/settings-get', 'crm/status', 'elements/get', 'elements/list', 'elements/types', 'text/keys' ];
	check( 'the actions of the core that are reads are the 17 that only read - the lists, the cards, the questions before a deletion and the screens - and the 25 others of its 42 are not', $reads === $expected
		&& count( array_filter( $table, static fn( array $action ): bool => $action['package'] === 'crm' && $action['reads'] === false ) ) === 25 );
	check( 'a package says which of its actions read: the probe of the suite names one of its five, and the others, the one that takes a file among them, are none', array_keys( array_filter( $table, static fn( array $action ): bool => $action['package'] === 'crm-probe' && $action['reads'] === true ) ) === [ 'crm-probe/read' ] );

	/*	An action of the core that writes and went through drops the cache	*/
	$primed = ccPrime( $where );
	[ $status ] = ccPost( $where, $admin, 'text/savebatch', [ 'items' => [ [ 'key' => '/project/company/general/name', 'locale' => 'de_DE', 'value' => 'Studio Neu' ] ] ] );
	check( 'the texts of the company saved through the endpoint (200) drop the cache: no page in it, a new mark, and the cache answers no visitor', $status === 200 && ccStored( $where ) === 0 && ccMark( $where ) !== $primed[1] && ccAnswer( $where )[0] === false );
	[ $body ] = ccVisit( $where );
	check( 'and the page of the site shows the new name', $body !== $primed[0] && str_contains( $body, 'Studio Neu' ) === true );

	$primed = ccPrime( $where );
	[ $status, $made ] = ccPost( $where, $admin, 'elements/save', [ 'type' => 'crm-projects', 'uri' => '', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Album', 'client' => $number ] ] );
	$uri = \Nino\Elements::getElementUriFromUri( (string) ( $made['element']['.uri'] ?? '' ) );
	check( 'an element saved through the endpoint (200) drops the cache', $status === 200 && $uri !== '' && ccStored( $where ) === 0 && ccMark( $where ) !== $primed[1] && ccAnswer( $where )[0] === false );

	foreach( [
		'a client' => [ 'crm-clients/save', [ 'name' => 'Grace Example' ] ],
		'a task' => [ 'crm-tasks/add', [ 'project' => $uri, 'text' => 'Choose the paper' ] ],
		'a line of the logbook' => [ 'crm-logbook/add', [ 'client' => $clientId, 'text' => 'A call' ] ],
		'a switch of the notifications' => [ 'crm/notifications-save', [ 'probe_owner' => '1' ] ],
		'an element that is deleted' => [ 'elements/delete', [ 'type' => 'crm-projects', 'uri' => $uri, 'locale' => 'de_DE' ] ],
	] as $what => [ $action, $data ] ) {
		$primed = ccPrime( $where );
		[ $status ] = ccPost( $where, $admin, $action, $data );
		check( 'any other action of the core that goes through drops the cache: '. $what. ' ('. $action. ' answered '. $status. ')', $status === 200 && ccStored( $where ) === 0 && ccMark( $where ) !== $primed[1] );
	}

	/*	An action that only reads leaves it	*/
	[ , $made ] = ccPost( $where, $admin, 'elements/save', [ 'type' => 'crm-projects', 'uri' => '', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Second', 'client' => $number ] ] );
	$uri = \Nino\Elements::getElementUriFromUri( (string) ( $made['element']['.uri'] ?? '' ) );
	$primed = ccPrime( $where );
	$asked = [];
	$answered = [];

	$cases = [];

	foreach( $expected as $action )
		$cases[$action] = match( $action ) {
			'crm-projects/get', 'crm-projects/shares' => [ 'id' => $uri ],
			'crm-logbook/list' => [ 'client' => $clientId ],
			'crm-tasks/list', 'crm-tasks/open' => [ 'project' => $uri ],
			'elements/get' => [ 'type' => 'crm-projects', 'uri' => $uri, 'locale' => 'de_DE' ],
			'elements/list', 'elements/types' => [ 'type' => 'crm-projects', 'locale' => 'de_DE' ],
			default => [ 'id' => $clientId ],
		};

	foreach( $cases as $action => $data ) {

		[ $status ] = ccPost( $where, $admin, $action, $data );
		$answered[] = $status;

		if( ccStands( $where, $primed ) === false )
			$asked[] = $action. ' '. $status;
	}

	check( 'an action of the core that only reads (all '. count( $expected ). ' of them, '. count( array_filter( $answered, static fn( int $status ): bool => $status === 200 ) ). ' of them answered 200) leaves the cache as it is: the page, the answer of the cache and the mark', $asked === [] && count( array_filter( $answered, static fn( int $status ): bool => $status === 200 ) ) === count( $expected ) );

	// What a read leaves of the project: not a file below private/ or public/ and not a row of the database, over a project whose base texts are of an older version (the guard of the workbench merges them and writes the version at its first request)
	$wrote = ccReadsWrite( $where, $admin, $cases + [ 'crm-probe/read' => [ 'x' => 1 ] ] );
	check( 'an action of the core, and the one of the probe, that is entered as a read writes nothing: no file below private/ or public/ and no row of crm.sqlite is another after it, with the base texts of the project at an older version - and answers 200'. ( $wrote === [] ? '' : ' ['. json_encode( $wrote ). ']' ), $wrote === [] );

	/*	An action that was turned away leaves it: each is posted over a cache that holds the page	*/
	$turned = [
		'no token' => [ 403, $admin, 'crm-clients/save', [ 'name' => 'No token' ], [ 'token' => '' ] ],
		'a wrong token' => [ 403, $admin, 'crm-clients/save', [ 'name' => 'Wrong token' ], [ 'token' => 'wrong' ] ],
		'no session' => [ 401, null, 'crm-clients/save', [ 'name' => 'No session' ], [] ],
		'no permission' => [ 403, $plain, 'crm-clients/save', [ 'name' => 'No permission' ], [] ],
		'an action that is none' => [ 404, $admin, 'crm-clients/nothing', [], [] ],
		'a body that is none' => [ 404, $admin, '', [], [ 'body' => 'not json' ] ],
		'data that is no object' => [ 400, $admin, 'crm-clients/save', 'x', [] ],
		'an action of a package that is not allowed' => [ 403, $plain, 'crm-probe/write', [ 'what' => 'x' ], [] ],
	];

	foreach( $turned as $what => [ $expect, $session, $action, $data, $o ] ) {

		$primed = ccPrime( $where );
		[ $status ] = ccPost( $where, $session, $action, $data, $o );
		check( 'a post that is turned away leaves the cache as it is: '. $what. ' ('. $status. ')', $status === $expect && ccStands( $where, $primed ) );
	}

	/*	An action that was called and answered with a refusal is a write that may have been made: the status says nothing of what stands behind it. Each is posted over a cache that holds the page	*/
	foreach( [
		'a value the action refuses' => [ 400, 'crm-clients/save', [ 'name' => '' ] ],
		'an id that is none' => [ 404, 'crm-tasks/add', [ 'project' => '987654', 'text' => 'x' ] ],
		'an action of a package that says what it did and refuses' => [ 409, 'crm-probe/write', [ 'what' => 'x', 'refuse' => true ] ],
	] as $what => [ $expect, $action, $data ] ) {

		$primed = ccPrime( $where );
		[ $status ] = ccPost( $where, $admin, $action, $data );
		check( 'an action that was called and refused drops the cache all the same: '. $what. ' ('. $status. ')', $status === $expect && ccStored( $where ) === 0 && ccMark( $where ) !== $primed[1] );
	}

	/*	An action of a package: the same rules, and the answers of the server	*/
	$primed = ccPrime( $where );
	[ $status ] = ccPost( $where, $admin, 'crm-probe/read', [ 'x' => 1 ] );
	check( 'an action of a package that reads leaves the cache as it is', $status === 200 && ccStands( $where, $primed ) );

	[ $status ] = ccPost( $where, $admin, 'crm-probe/write', [ 'what' => 'a line' ] );
	check( 'an action of a package that writes and answers 200 drops it', $status === 200 && ccStored( $where ) === 0 && ccMark( $where ) !== $primed[1] );

	$primed = ccPrime( $where );
	[ $status ] = ccPost( $where, $admin, 'crm-probe/open' );
	check( 'an action of a package that says nothing of what it does is a write: it drops the cache after 200 - the package that names no read is on the safe side', $status === 200 && ccStored( $where ) === 0 && ccMark( $where ) !== $primed[1] );

	$primed = ccPrime( $where );
	[ $status, $body ] = ccPost( $where, $admin, 'crm-probe/write', [ 'what' => 'a line', 'fail' => 'server' ] );
	check( 'an action of a package that wrote and failed in the server (500) drops it: what it wrote before is on the site', $status === 500 && ( $body['code'] ?? '' ) === 'crm_probe_failed' && ccStored( $where ) === 0 && ccMark( $where ) !== $primed[1] );

	$primed = ccPrime( $where );
	[ $status ] = ccPost( $where, $admin, 'crm-probe/write', [ 'what' => 'a line', 'fail' => 'throw' ] );
	check( 'an action of a package that ends in an exception drops it', $status === 500 && ccStored( $where ) === 0 && ccMark( $where ) !== $primed[1] );

	/*	The order: the drop comes after the action. A page that a visitor draws while the action is between its write and its answer is not the state the site has after it: it is gone when the action is done	*/
	$primed = ccPrime( $where );
	$a = ccRequest( $where );
	\Nino\Modules\Cache::_invalidate( $a );
	$drawn = 0;
	[ $status ] = ccPost( $where, $admin, 'crm-probe/write', [ 'what' => 'a line' ], [ 'between' => static function() use ( $where, &$drawn ): void {

		$session = $_SESSION;
		ccVisit( $where );
		$drawn = ccStored( $where );
		$_SESSION = $session;
	} ] );
	check( 'a page that was drawn and stored while the action was between its write and its answer (it was stored: '. $drawn. ') is gone when the action is done, and the cache answers no visitor with it', $status === 200 && $drawn === 1 && ccStored( $where ) === 0 && ccAnswer( $where )[0] === false );

	/*	The end of php in the middle of the action: the function of the shutdown drops what the line after the call would have dropped, once. Measured with a process of its own, started with the project and the session of the account	*/
	$primed = ccPrime( $where );
	$run = proc_open( [ PHP_BINARY, '-d', 'error_reporting=-1', __FILE__, 'child', $where ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, null, [ 'NINO_ROOT' => $root, 'CC_SESSION' => json_encode( $admin ), 'PATH' => (string) getenv( 'PATH' ) ] );
	$told = (string) stream_get_contents( $pipes[1] );
	stream_get_contents( $pipes[2] );
	proc_close( $run );
	check( 'an action that wrote and ended php with a warning (the process said "'. trim( str_replace( "\n", ' ', $told ) ). '", and never reached the end) drops the cache from the function of the shutdown: no page in it, a new mark, and the cache answers no visitor',
		str_contains( $told, 'start' ) === true && str_contains( $told, 'end' ) === false && ccStored( $where ) === 0 && ccMark( $where ) !== $primed[1] && ccAnswer( $where )[0] === false );

	// The function of the shutdown drops once: a request whose action went the normal way has dropped, and the end of its process drops nothing more - a page that it drew after the drop is there when it ends
	$primed = ccPrime( $where );
	$run = proc_open( [ PHP_BINARY, '-d', 'error_reporting=-1', __FILE__, 'child', $where, 'once' ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, null, [ 'NINO_ROOT' => $root, 'CC_SESSION' => json_encode( $admin ), 'PATH' => (string) getenv( 'PATH' ) ] );
	$told = (string) stream_get_contents( $pipes[1] );
	stream_get_contents( $pipes[2] );
	proc_close( $run );
	check( 'an action that went the normal way drops once: the page that the same process drew after the drop is still in the cache when the process has ended, under the mark of the drop', str_contains( $told, 'end' ) === true && ccStored( $where ) === 1 && ccMark( $where ) !== $primed[1] );

	$primed = ccPrime( $where );
	[ $status, $body ] = ccPost( $where, $admin, '', [], [ 'body' => '', 'type' => 'multipart/form-data; boundary=x', 'fields' => [ 'action' => 'crm-probe/upload', 'data' => '{"id":"7"}' ], 'files' => [ 'image' => [ 'name' => 'a.png' ] ] ] );
	check( 'an action that takes a file, posted as a form with the file in it, drops the cache after 200', $status === 200 && ( $body['files'] ?? null ) === [ 'image' ] && ccStored( $where ) === 0 && ccMark( $where ) !== $primed[1] );

	$primed = ccPrime( $where );
	[ $status ] = ccPost( $where, $plain, '', [], [ 'body' => '', 'type' => 'multipart/form-data; boundary=x', 'fields' => [ 'action' => 'crm-probe/upload', 'data' => '{}' ], 'files' => [ 'image' => [ 'name' => 'a.png' ] ] ] );
	check( 'and a form that is refused (no permission) leaves it', $status === 403 && ccStands( $where, $primed ) );

	/*	The drop is the kernel's: the mark is taken by the request that drops, and a page that was drawn before the drop is not stored after it	*/
	$a = ccRequest( $where );
	\Nino\Modules\Cache::_invalidate( $a );
	[ , $drawnApp, $drawn ] = ccVisit( $where, false );
	[ $status, , $dropper ] = ccPost( $where, $admin, 'crm-probe/write', [ 'what' => 'a line' ] );
	\Nino\Callbacks::doCallbacks( $drawnApp, '/nino/http/output', $drawn );
	check( 'the request that drops takes the new mark as its own, and a page that was drawn before the drop is not stored after it', $status === 200 && ( $dropper['./nino/cache/generation'] ?? null ) === ccMark( $where ) && ccStored( $where ) === 0 );

	/*	The packages of the catalogue: which of their actions read is a list that is fixed here, and a read of each leaves the cache while a write drops it	*/
	$reads = [
		'crm-dates' => [ 6, [ 'crm-dates/get', 'crm-dates/list' ] ],
		'crm-documents' => [ 20, [ 'crm-documents/figures', 'crm-documents/get', 'crm-documents/items', 'crm-documents/list', 'crm-documents/templates' ] ],
		'crm-pdf' => [ 15, [] ],
		'crm-portal' => [ 13, [ 'crm-portal/accounts', 'crm-portal/activity', 'crm-portal/records', 'crm-portal/unlinked' ] ],
		'crm-files' => [ 25, [ 'crm-files/list', 'crm-files/overview', 'crm-files/project', 'crm-files/read', 'crm-files/share', 'crm-files/tree', 'crm-files/uploads', 'crm-files/zip' ] ],
		'crm-workshops' => [ 29, [ 'crm-workshops/checkin-list', 'crm-workshops/checkin-lookup', 'crm-workshops/cron', 'crm-workshops/invoices', 'crm-workshops/message', 'crm-workshops/messages', 'crm-workshops/settings' ] ],
		'crm-mediareview' => [ 5, [ 'crm-mediareview/approvals', 'crm-mediareview/comments' ] ],
	];

	if( count( array_intersect( array_keys( $packages ), array_keys( $world ) ) ) === count( $packages ) ) {

		$project = ninoSandbox( 'crm-cache-packages' );
		$GLOBALS['ccSandboxes'][] = ninoSandboxDir( $project );

		foreach( [ 'basis', 'events', 'members', 'pdf', 'files', 'crm', 'crm-probe', 'crm-dates', 'crm-pdf', 'crm-documents', 'crm-portal', 'crm-files', 'crm-workshops', 'crm-mediareview' ] as $key )
			\Nino\Features::activate( $project, $key );

		$home = ninoSandboxDir( $project );
		$a = ccRequest( $home );
		\Nino\Auth::insertUser( $a, 'admin@example.org', 'admin password', [ '/*' ] );
		$b = ccRequest( $home );
		\Nino\Auth::loginUser( $b, 'admin@example.org', 'admin password' );
		$owner = $_SESSION;
		$b = ccRequest( $home, $owner );
		ninoCall( $b, [ \Nino\Modules\Elements\Admin::class, 'apiTypes' ] );
		$_POST = [];
		ninoWarnings();
		$table = \Nino\Modules\Crm\Api::actions( $a );

		// The templates of the documents are the ones the line of the status of the package mends
		$a = ccRequest( $home, $owner );
		\Nino\Modules\Crm\Status::fix( $a, 'templates-offer' );

		foreach( $reads as $key => [ $count, $list ] ) {

			$own = array_filter( $table, static fn( array $action ): bool => $action['package'] === $key );
			$named = array_keys( array_filter( $own, static fn( array $action ): bool => $action['reads'] === true ) );
			sort( $named );
			check( 'the package '. $key. ' enters '. $count. ' actions, and the '. count( $list ). ' that only read are the ones this suite lists', count( $own ) === $count && $named === $list );
		}

		[ , $client ] = ccPost( $home, $owner, 'crm-clients/save', [ 'name' => 'Ada Example', 'city' => 'Berlin', 'email' => 'ada@example.org' ] );
		$id = (string) ( $client['client']['id'] ?? 0 );

		// What the actions that read are asked about: a date, a project with a folder, a text file and an audio file in it with a comment, an event that is open with a person and a message
		[ , $date ] = ccPost( $home, $owner, 'crm-dates/save', [ 'client' => $id, 'title' => 'A visit', 'start' => '2030-12-01T10:00', 'end' => '', 'place' => 'Hall' ] );
		[ , $folder ] = ccPost( $home, $owner, 'crm-files/upload-folder', [ 'client' => $id ] );
		$b = ccRequest( $home, $owner );
		$made = \Nino\Modules\Crm\Projects::add( $b, (int) $id, [ 'title' => 'Mix', 'packages' => [ 'crm-files' => [ 'folder' => true ] ] ], [ 'source' => 'crm-files', 'text' => 'Made by the suite' ] );
		$projectId = is_array( $made ) === true ? (string) ( $made['project']['id'] ?? '' ) : '';
		$projectFolder = \Nino\Modules\CrmFiles\Folders::of( $b, $projectId );
		$entries = [];

		foreach( [ 'text' => [ 'note.txt', 'Some words', 'text/plain' ], 'audio' => [ 'mix.mp3', 'ID3 bytes', 'audio/mpeg' ] ] as $kind => [ $name, $bytes, $mime ] ) {

			[ $clean, $ext ] = \Nino\Modules\Files\Store::cleanName( $name );
			$fileId = bin2hex( random_bytes( 6 ) );
			\Nino\Filesystem::forceDir( $b, \Nino\Modules\Files\Store::BYTES );
			file_put_contents( (string) \Nino\Modules\Files\Store::bytes( $b, $fileId, $ext ), $bytes );
			$entries[$kind] = \Nino\Modules\Files\Store::addFile( $b, $fileId, [ 'folder' => $projectFolder, 'name' => $clean, 'ext' => $ext, 'size' => strlen( $bytes ), 'mime' => $mime, 'sha256' => hash( 'sha256', $bytes ),
				'by' => [ 'kind' => 'owner', 'id' => '' ], 'visible' => true, 'final' => false, 'created' => gmdate( \Nino\Modules\Files\Store::TIME, time() - 5 ) ], 0 );
		}

		$audio = is_array( $entries['audio'] ) === true ? (string) $entries['audio']['id'] : '';
		$text = is_array( $entries['text'] ) === true ? (string) $entries['text']['id'] : '';

		$first = class_exists( '\\Nino\\Modules\\CrmMediareview\\Comments' ) === true ? \Nino\Modules\CrmMediareview\Comments::add( $b, $audio, [ 'kind' => 'owner' ], null, 'A first thought' ) : [];

		$event = [ 'title' => 'Course', 'description' => 'Text', 'location' => 'Hall', 'starts_at' => '2030-12-10T18:30', 'ends_at' => '2030-12-10T21:00', 'capacity' => 2, 'signup_until' => '2030-12-09T12:00', 'cancel_until' => '2030-12-08T12:00', 'price_cents' => 3500, 'terms' => 'On time', 'image_alt' => '' ];
		[ , $saved ] = ccPost( $home, $owner, 'crm-workshops/save', $event );
		$uid = (string) ( $saved['event']['uid'] ?? '' );
		ccPost( $home, $owner, 'crm-workshops/state', [ 'uid' => $uid, 'state' => 'open' ] );
		ccPost( $home, $owner, 'crm-workshops/participant-add', [ 'uid' => $uid, 'email' => 'ada@example.org', 'name' => 'Ada Example', 'mail' => false ] );
		$row = \Nino\Modules\Crm\Db::row( $b, 'SELECT * FROM workshop_events WHERE uid = :uid', [ 'uid' => $uid ] );
		$message = is_array( $row ) === true ? \Nino\Modules\CrmWorkshops\Messages::create( $b, $row, [ 'subject' => 'Hello', 'text' => 'See you', 'audience' => 'confirmed', 'key' => 'cache-suite' ], 'admin@example.org', time() ) : [];

		[ , $offer ] = ccPost( $home, $owner, 'crm-documents/save', [ 'category' => 'offer', 'client_id' => (int) $id, 'template_key' => 'offer', 'lines' => [ [ 'title' => 'Mix', 'qty' => '1', 'price' => '100,00' ] ] ] );

		$data = [
			'crm-dates/list' => [], 'crm-dates/get' => [ 'id' => (string) ( $date['date']['id'] ?? '' ) ],
			'crm-documents/list' => [], 'crm-documents/figures' => [], 'crm-documents/items' => [], 'crm-documents/get' => [ 'id' => (int) ( $offer['document']['id'] ?? 0 ) ], 'crm-documents/templates' => [ 'category' => 'offer' ],
			'crm-portal/accounts' => [ 'id' => $id ], 'crm-portal/unlinked' => [], 'crm-portal/records' => [ 'id' => $id ], 'crm-portal/activity' => [],
			'crm-files/tree' => [ 'client' => $id ], 'crm-files/list' => [ 'folder' => $projectFolder ], 'crm-files/read' => [ 'id' => $text ], 'crm-files/zip' => [ 'ids' => [ $text ] ], 'crm-files/project' => [ 'id' => $projectId ],
			'crm-files/overview' => [ 'client' => $id ], 'crm-files/uploads' => [], 'crm-files/share' => [ 'id' => $text ],
			'crm-workshops/messages' => [ 'uid' => $uid ], 'crm-workshops/message' => [ 'uid' => $uid, 'id' => (string) ( $message['message']['uid'] ?? '' ) ], 'crm-workshops/checkin-list' => [ 'uid' => $uid ],
			'crm-workshops/checkin-lookup' => [ 'uid' => $uid, 'email' => 'ada@example.org' ], 'crm-workshops/cron' => [], 'crm-workshops/invoices' => [ 'uid' => $uid ], 'crm-workshops/settings' => [],
			'crm-mediareview/comments' => [ 'file' => $audio ], 'crm-mediareview/approvals' => [ 'project' => $projectId ],
		];
		$entered = array_keys( array_filter( $table, static fn( array $action ): bool => $action['reads'] === true && in_array( $action['package'], array_keys( $packages ), true ) === true ) );
		sort( $entered );
		$listed = array_keys( $data );
		sort( $listed );
		check( 'the world of the suite has a question for each action of the packages that is entered as a read ('. count( $entered ). ')', $entered === $listed );

		$wrote = ccReadsWrite( $home, $owner, $data );
		check( 'an action of a package that is entered as a read writes nothing: it answers 200, and no file below private/ or public/ and no row of crm.sqlite is another after it, with the base texts of the project at an older version'. ( $wrote === [] ? '' : ' ['. json_encode( $wrote ). ']' ), $wrote === [] );

		$pairs = [
			'crm-dates' => [ [ 'crm-dates/list', [] ], [ 'crm-dates/save', [ 'client' => $id, 'title' => 'A visit', 'start' => '2030-12-01T10:00', 'end' => '', 'place' => 'Hall' ] ] ],
			'crm-documents' => [ [ 'crm-documents/figures', [] ], [ 'crm-documents/save', [ 'category' => 'offer', 'client_id' => (int) $id, 'template_key' => 'offer', 'lines' => [ [ 'title' => 'Mix', 'qty' => '1', 'price' => '100,00' ] ] ] ] ],
			'crm-pdf' => [ null, [ 'crm-pdf/block-save', [ 'key' => 'cache-block', 'isNew' => true, 'title' => 'Block', 'html' => '<p>x</p>' ] ] ],
			'crm-portal' => [ [ 'crm-portal/activity', [] ], [ 'crm-portal/message', [ 'id' => $id, 'text' => 'Welcome' ] ] ],
			'crm-files' => [ [ 'crm-files/tree', [] ], [ 'crm-files/upload-folder', [ 'client' => $id ] ] ],
			'crm-workshops' => [ [ 'crm-workshops/cron', [] ], [ 'crm-workshops/get', [ 'uid' => $uid ] ] ],
			'crm-mediareview' => [ [ 'crm-mediareview/comments', [ 'file' => $audio ] ], [ 'crm-mediareview/answer', [ 'file' => $audio, 'text' => 'Thanks', 'notify' => false, 'parent' => is_array( $first ) === true ? (string) ( $first['id'] ?? '' ) : '' ] ] ],
		];

		foreach( $pairs as $key => [ $read, $write ] ) {

			if( $read !== null ) {

				$primed = ccPrime( $home );
				[ $status ] = ccPost( $home, $owner, $read[0], $read[1] );
				check( 'a read of the package '. $key. ' ('. $read[0]. ' answered '. $status. ') leaves the cache as it is', $status === 200 && ccStands( $home, $primed ) );
			}

			if( $write === null )
				continue;

			$primed = ccPrime( $home );

			[ $status ] = ccPost( $home, $owner, $write[0], $write[1] );
			check( 'a write of the package '. $key. ' ('. $write[0]. ' answered '. $status. ') drops it', $status === 200 && ccStored( $home ) === 0 && ccMark( $home ) !== $primed[1] );
		}
	}

	// The cache that is off is dropped too, without a word: nothing is stored where it is off, and a drop of nothing is no failure
	$off = ccRequest( $where, $admin );
	$off['/nino/cache/status'] = false;
	ninoWarnings();
	\Nino\Modules\Cache::_invalidate( $off );
	check( 'a drop where the cache is off raises no warning', ninoWarnings() === [] );
}
catch( \Throwable $e ) {

	if( $e instanceof \Nino\Failure )
		throw $e;

	check( 'the proof ran to its end: it stopped with '. get_class( $e ). ' at line '. $e->getLine(), false );
	fwrite( STDERR, $e->getMessage(). "\n" );
}

$done = []; ninoDone( $done );

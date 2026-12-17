<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-expenses-smoke.php		The test of the feature CrmExpenses, the expenses and the income without an invoice in the CRM: the package is installed on an instance that has none and holds the three tables with their checks, raising the
 *														schema a second time changes nothing, the package that is off enters nothing and has no action and no script, the core that is off lets init() enter nothing, and the panel carries the permission. Then the
 *														rules and the actions - the categories, the amounts that are read as cents and never as a float, what a save checks and what it draws a number for, the two windows and the double save, the cancelling after a
 *														handover, the copy, the suggestions, the list with its filters and its sums, the test phase and the divisions - and the permissions of every action: the permission of the CRM and the one of the package, also
 *														for what only reads. Every request goes the way a request of the site goes - the route, the guard of the token, the session, the permission, the endpoint /crm/api - over a project whose features Basis, Crm and
 *														CrmExpenses are on; a race is a second process of its own, told what to do by files and never by a length of time. One pin for each behaviour, over the structure and never the words. It travels with the feature and
 *														runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/CrmExpenses/tests/crm-expenses-smoke.php
 *	       NINO_ROOT=../nino php features/CrmExpenses/tests/crm-expenses-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__ );
$catalogue = dirname( __DIR__, 2 );

/**
 *	Copy a folder with what is in it
 *
 *	@param		string		$from
 *	@param		string		$to
 *
 *	@return 	void
 */
function ceCopy( string $from, string $to ): void {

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
function ceRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/*	A worker is a run of this file of its own, started by a run of it to be a second process of a project the run made (ceRace()): it takes the features directory of that run and makes none	*/
$worker = ( $argv[1] ?? '' ) === 'worker';

/*	The features directory of the suite: a folder of its own, made for the run, with copies of the features the package stands on and the package itself - never the folder of the catalogue	*/
$features = $worker === true ? (string) $argv[2] : sys_get_temp_dir(). '/nino-crm-expenses-features-'. bin2hex( random_bytes( 6 ) );

if( $worker === false ) {

	mkdir( $features, 0755, true );

	foreach( [ 'Basis', 'Crm', 'CrmExpenses', 'Pdf', 'CrmDocuments' ] as $name )
		ceCopy( $catalogue. '/'. $name, $features. '/'. $name );
}

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-expenses-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );

/*	The day of the suite: an entry may not lie after tomorrow and a copy is paid today, so that the run does not depend on the calendar	*/
const CE_DAY = '2027-03-10';
define( 'NINO_CRM_EXPENSES_DAY', CE_DAY );

require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it, with the session of the account that is signed in
 *
 *	@param		string		$sandbox							The directory of the project
 *	@param		array|null	$session						What the session holds; null for a visitor
 *
 *	@return 	array
 */
function ceRequest( string $sandbox, ?array $session = null ): array {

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
	$appData['./nino/test/sandbox']						= $sandbox;

	\Nino\Html::init( $appData );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Modules::callModules( $appData, 'init' );

	return $appData;
}

const CE_ACCOUNTS = [
	'admin@example.org'		=> [ 'admin password', [ '/*' ] ],
	'plain@example.org'		=> [ 'plain password', [] ],
	'crm@example.org'			=> [ 'crm password', [ '/_admin/crm/manage' ] ],
	'panel@example.org'		=> [ 'panel password', [ '/_admin/crm-expenses/manage' ] ],
	'elements@example.org'	=> [ 'elements password', [ '/_admin/crm/manage', '/_admin/elements/manage' ] ],
	'books@example.org'		=> [ 'books password', [ '/_admin/crm/manage', '/_admin/crm-expenses/manage' ] ],
];

/**
 *	A project with Basis and, where asked, the core and the package switched on, and the accounts of the suite
 *
 *	@param		string		$name
 *	@param		array 		$only					The features to switch on, in order
 *
 *	@return 	array											[ the directory of the project, the sessions of the accounts by their address ]
 */
function ceWorld( string $name, array $only = [ 'basis', 'crm', 'crm-expenses' ] ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['ceSandboxes'][] = ninoSandboxDir( $project );

	foreach( $only as $key )
		\Nino\Features::activate( $project, $key );

	$where = ninoSandboxDir( $project );
	$a = ceRequest( $where );
	$sessions = [];

	foreach( CE_ACCOUNTS as $mail => [ $password, $perms ] )
		\Nino\Auth::insertUser( $a, $mail, $password, $perms );

	foreach( CE_ACCOUNTS as $mail => [ $password ] ) {
		$b = ceRequest( $where );
		\Nino\Auth::loginUser( $b, $mail, $password );
		$sessions[$mail] = $_SESSION;
	}

	ceQuiet( 'the world of the suite, '. $name. ', starts with no warning or notice of PHP' );

	return [ $where, $sessions ];
}

/**
 *	One post to the endpoint, the way the page makes it: the request of the site, the route, the guard of the token, the callbacks of the route. Each is a request of its own, with the session of the account
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$action
 *	@param		mixed			$data
 *	@param		array 		$o						token (null: the token of the session; '' none), body (the body as it is), hook (a function the request is given once its modules have started)
 *
 *	@return 	array											[ status, body, the app data of the request ]
 */
function cePost( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	$a = ceRequest( $where, $session );

	if( isset( $o['hook'] ) === true )
		$o['hook']( $a );

	$token = array_key_exists( 'token', $o ) === true ? (string) $o['token'] : \Nino\Csrf::getToken( $a );
	$server = [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json' ];

	if( $token !== '' )
		$server['HTTP_X_CSRF_TOKEN'] = $token;

	$request = ninoVisit( $a, '/crm/api', 'POST', $server );
	$request['/nino/http/request']['body'] = array_key_exists( 'body', $o ) === true ? $o['body'] : json_encode( [ 'action' => $action, 'data' => $data ] );

	$posted = $_POST;
	$_POST = [];

	try {
		\Nino\Http::response( $a, $request );
	}
	catch( \Throwable $e ) {

		// What a request that ends in an error is to the person: no answer of the package - the pins that expect one say it on their own lines
		$request['/nino/http/response']['statusCode'] = 599;
		$request['/nino/http/response']['body'] = [ 'thrown' => get_class( $e ) ];
	}
	finally {
		$_POST = $posted;
	}

	$body = $request['/nino/http/response']['body'] ?? null;

	return [ (int) $request['/nino/http/response']['statusCode'], is_array( $body ) === true ? json_decode( (string) json_encode( $body ), true ) : $body, $a ];
}

/**
 *	The status and the code of a post: '400 crm_expenses_amount', '200 -' for an answer with none, and the field where the answer names one
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$action
 *	@param		mixed			$data
 *	@param		array 		$o
 *
 *	@return 	string
 */
function ceAnswer( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): string {

	[ $status, $body ] = cePost( $where, $session, $action, $data, $o );

	return $status. ' '. ( is_array( $body ) === true && is_string( $body['code'] ?? null ) === true ? $body['code'] : '-' ). ( is_array( $body ) === true && is_string( $body['field'] ?? null ) === true ? ' '. $body['field'] : '' );
}

/**
 *	The body of a post that was answered 200; [] for any other answer
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$action
 *	@param		mixed			$data
 *
 *	@return 	array
 */
function ceBody( string $where, ?array $session, string $action, mixed $data = [] ): array {

	[ $status, $body ] = cePost( $where, $session, $action, $data );

	return $status === 200 && is_array( $body ) === true ? $body : [];
}

/**
 *	Run a statement over the database of a world
 *
 *	@param		string		$where
 *	@param		string		$sql
 *	@param		array 		$params
 *
 *	@return 	string										'' where the database took it, else the word of its refusal
 */
function ceTry( string $where, string $sql, array $params = [] ): string {

	$a = ceRequest( $where );
	$said = '';

	try {
		\Nino\Modules\Crm\Db::exec( $a, $sql, $params );
	}
	catch( \PDOException $e ) {
		$said = $e->getMessage();
	}
	finally {
		\Nino\Modules\Crm\Db::close( $a );
	}

	return $said;
}

/**
 *	The rows of a query over the database of a world
 *
 *	@param		string		$where
 *	@param		string		$sql
 *
 *	@return 	array
 */
function ceRows( string $where, string $sql ): array {

	$a = ceRequest( $where );
	$rows = \Nino\Modules\Crm\Db::rows( $a, $sql );
	\Nino\Modules\Crm\Db::close( $a );

	return $rows;
}

/**
 *	The values of an entry that the tables accept, with the ones of a test put over them
 *
 *	@param		array 		$over
 *
 *	@return 	array											The columns and their values
 */
function ceEntry( array $over = [] ): array {

	static $number = 0;
	$number++;

	return $over + [ 'kind' => 'expense', 'number' => 'B2027-'. sprintf( '%04d', $number ), 'paid_on' => '2027-03-04', 'year' => 2027, 'amount' => -1250, 'category' => 'other', 'share' => 100, 'subject' => 'Ink', 'created' => '2027-03-04T10:00:00Z', 'updated' => '2027-03-04T10:00:00Z' ];
}

/**
 *	Put a row into a table and say what the database made of it
 *
 *	@param		string		$where
 *	@param		string		$table
 *	@param		array 		$row
 *
 *	@return 	string										'' where it was taken, else the word of the refusal
 */
function ceInsert( string $where, string $table, array $row ): string {

	return ceTry( $where, 'INSERT INTO '. $table. ' ( '. implode( ', ', array_keys( $row ) ). ' ) VALUES ( :'. implode( ', :', array_keys( $row ) ). ' )', $row );
}

/**
 *	The shape of the file: every table, index and its statement, and the versions the file keeps
 *
 *	@param		string		$where
 *
 *	@return 	array
 */
function ceShape( string $where ): array {

	return [ ceRows( $where, 'SELECT type, name, sql FROM sqlite_master ORDER BY type, name' ), ceRows( $where, 'SELECT * FROM schema_versions ORDER BY 1' ) ];
}

/**
 *	Run posts in processes of their own, all started together: each process is a run of this file of its own, up and waiting when the others are, and goes when the word is given - the processes wait for one another by files, and nothing
 *	waits for a length of time that is a guess. A lock of SQLite is a lock of a process, so that only a second process meets what the first holds
 *
 *	@param		string		$features					The features directory of this run
 *	@param		string		$where						The project
 *	@param		array 		$jobs							Each [ session, posts, flags ] with posts a list of [ action, data ] and flags (optional) hold ('insert' or 'update': the process stops inside the transaction of its first write, with the write lock, until
 *																					$signals/release is there) or afterHeld (the process begins its posts when a process that holds has said it does)
 *	@param		callable|null	$between			( string $signals, array $pids ) called once the word to go is given and before the answers are read: what a suite does while the processes run
 *
 *	@return 	array											For each job the list of answers, each [ status, code, replayed, created, id, number, version, subject ]; a job that did not answer as json is its output
 */
function ceRace( string $features, string $where, array $jobs, ?callable $between = null ): array {

	$signals = $where. '/private/signals-'. bin2hex( random_bytes( 4 ) );
	mkdir( $signals, 0755, true );
	$running = [];

	foreach( $jobs as $at => $job ) {

		[ $session, $posts ] = $job;
		$command = [ PHP_BINARY, '-d', 'error_reporting=-1', __FILE__, 'worker', $features, $where, $signals. '/go', $signals. '/up-'. $at ];
		$env = [ 'NINO_ROOT' => (string) $GLOBALS['root'], 'CE_JOB' => (string) json_encode( [ 'session' => $session, 'posts' => $posts, 'flags' => (array) ( $job[2] ?? [] ) ] ), 'PATH' => (string) getenv( 'PATH' ) ];
		$process = proc_open( $command, [ 0 => [ 'pipe', 'r' ], 1 => [ 'pipe', 'w' ], 2 => [ 'file', $signals. '/err-'. $at, 'w' ] ], $pipes, null, $env );
		$running[$at] = [ $process, $pipes ];
	}

	// Every process is up before one goes
	$until = microtime( true ) + 120;

	foreach( array_keys( $jobs ) as $at )
		while( is_file( $signals. '/up-'. $at ) === false && microtime( true ) < $until )
			usleep( 500 );

	touch( $signals. '/go' );
	$answers = [];

	if( $between !== null )
		$between( $signals, array_map( static fn( array $one ): int => (int) ( proc_get_status( $one[0] )['pid'] ?? 0 ), $running ) );

	foreach( $running as $at => [ $process, $pipes ] ) {

		fclose( $pipes[0] );
		$output = (string) stream_get_contents( $pipes[1] );
		fclose( $pipes[1] );
		proc_close( $process );
		$decoded = json_decode( $output, true );
		$answers[$at] = is_array( $decoded ) === true ? (array) $decoded['answers'] : [ $output. (string) @file_get_contents( $signals. '/err-'. $at ) ];
		$GLOBALS['ceRaceWarnings'] = array_merge( (array) ( $GLOBALS['ceRaceWarnings'] ?? [] ), is_array( $decoded ) === true ? (array) $decoded['warnings'] : [ 'no answer' ] );
	}

	return $answers;
}

if( $worker === true ) {

	$job = (array) json_decode( (string) getenv( 'CE_JOB' ), true );
	$answers = [];
	$signals = dirname( (string) $argv[4] );
	$flags = (array) ( $job['flags'] ?? [] );

	// A process that holds stops inside the transaction of its first write, at the insert or at the update: every check is done, the write lock is held, and the row is not written until the suite lets it go. The trigger is of the
	// connection of the request that writes, so that it is put there by the hook of the first post
	$install = null;

	if( isset( $flags['hold'] ) === true )
		$install = static function( array &$appData ) use ( $signals, $flags ): void {

			$connection = \Nino\Modules\Crm\Db::pdo( $appData );
			$stop = static function() use ( $signals ): int {

				touch( $signals. '/held' );

				while( clearstatcache( true ) === null && is_file( $signals. '/release' ) === false )
					usleep( 500 );

				return 0;
			};

			// PDO::sqliteCreateFunction() is deprecated from PHP 8.5; Db::connect() hands out a Pdo\Sqlite, which has createFunction()
			method_exists( $connection, 'createFunction' ) === true ? $connection->createFunction( 'ce_hold', $stop ) : $connection->sqliteCreateFunction( 'ce_hold', $stop );
			$connection->exec( 'CREATE TEMP TRIGGER ce_hold BEFORE '. ( $flags['hold'] === 'update' ? 'UPDATE' : 'INSERT' ). ' ON entries BEGIN SELECT ce_hold(); END' );
		};

	// The request of the first post is built before the word to go is given: the processes are up with the project read
	touch( (string) $argv[5] );

	// A wait that is not answered is given up after a time, so that a run that went wrong is a pin that fell and no run that hangs
	$until = microtime( true ) + 120;

	while( is_file( (string) $argv[4] ) === false && microtime( true ) < $until )
		usleep( 200 );

	if( ( $flags['afterHeld'] ?? false ) === true ) {

		while( clearstatcache( true ) === null && is_file( $signals. '/held' ) === false && microtime( true ) < $until )
			usleep( 200 );

		touch( $signals. '/started-'. getmypid() );
	}

	foreach( (array) $job['posts'] as [ $action, $data ] ) {

		[ $status, $body ] = cePost( (string) $argv[3], (array) $job['session'], (string) $action, $data, $install === null ? [] : [ 'hook' => $install ] );
		$install = null;
		$body = is_array( $body ) === true ? $body : [];
		$answers[] = [ $status, $body['code'] ?? '-', $body['replayed'] ?? false, $body['created'] ?? null, $body['entry']['id'] ?? ( $body['id'] ?? 0 ), $body['entry']['number'] ?? '', $body['entry']['version'] ?? 0, $body['entry']['subject'] ?? '' ];
	}

	echo json_encode( [ 'answers' => $answers, 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

echo "\nThe package and the places it docks to\n";

[ $where, $s ] = ceWorld( 'main' );
$a = ceRequest( $where, $s['admin@example.org'] );
$first = $a;

check( 'the package is on with the core, and its key and permission are what the manifest and the panel say', \Nino\Modules\Crm::featureOn( $a, 'crm-expenses' ) === true && \Nino\Modules\CrmExpenses::KEY === 'crm-expenses'
	&& \Nino\Modules\CrmExpenses::PERM === '/_admin/crm-expenses/manage' && ( (array) include $source. '/feature.php' )['key'] === \Nino\Modules\CrmExpenses::KEY && ( (array) include $source. '/feature.php' )['requires'] === [ 'crm' ] );
$ownActions = array_values( array_filter( array_keys( \Nino\Modules\Crm\Api::actions( $a ) ), static fn( string $action ): bool => str_starts_with( $action, 'crm-expenses/' ) ) );
sort( $ownActions );
check( 'the package enters its schema at version 1 and the actions of the entries, and nothing of the deletion of a client: no step of it', ( \Nino\Modules\Crm\Db::versions( $a )['crm-expenses'] ?? 0 ) === 1
	&& $ownActions === [ 'crm-expenses/delete', 'crm-expenses/duplicate', 'crm-expenses/get', 'crm-expenses/list', 'crm-expenses/restore', 'crm-expenses/save', 'crm-expenses/suggest' ]
	&& array_key_exists( 'expenses', \Nino\Modules\Crm\Erasure::entered( $a ) ) === false );
$wipe = \Nino\Modules\Crm\Wipe::entered( $a )['expenses'] ?? [];
check( 'the test phase has a step of the package that counts the entries and has the permission of the panel', ( $wipe['package'] ?? '' ) === 'crm-expenses' && ( $wipe['count'] ?? null ) === true && ( $wipe['rows'] ?? null ) === [ \Nino\Modules\CrmExpenses\Erasure::class, 'rowsAll' ]
	&& ( $wipe['perm'] ?? null ) === '/_admin/crm-expenses/manage' );
check( 'the numbers are drawn under the category expense-entry of the package, and the division hold is answered by the package', ( \Nino\Modules\Crm\Sequences::categories( $a )['expense-entry'] ?? '' ) === 'crm-expenses'
	&& array_filter( \Nino\Callbacks::registered( $a, '/crm/division/holds' ), static fn( mixed $one ): bool => is_array( $one ) === true && ( $one[0] ?? '' ) === \Nino\Modules\CrmExpenses\Hooks::class ) !== [] );
check( 'init() opens no database: the file of the CRM is not there before a request that asks for it', is_file( $where. '/data/crm.sqlite' ) === false && is_file( $where. '/private/data/crm.sqlite' ) === false
	&& array_filter( (array) glob( $where. '/{,private/}{,data/}crm.sqlite*', GLOB_BRACE ) ) === [] );

$panels = array_filter( \Nino\Admin\Admin::allPanels( $a ), static fn( array $panel ): bool => $panel['perm'] === '/_admin/crm-expenses/manage' );
check( 'the workbench has one panel that carries the permission of the package, and the roles tab offers it', count( $panels ) === 1 && ( array_values( $panels )[0]['class'] ?? '' ) === \Nino\Modules\CrmExpenses\Admin::class
	&& array_values( array_filter( \Nino\Modules\Users\Admin::permOptions( $a ), static fn( array $option ): bool => $option['perm'] === '/_admin/crm-expenses/manage' && $option['offered'] === true && $option['label'] === '/_admin/crm-expenses/nav' ) ) !== [] );
$words = [ 'de_DE' => (array) include $source. '/text/de_DE.php', 'en_US' => (array) include $source. '/text/en_US.php' ];
check( 'the name of the panel and the sentence of its pane are words of both languages of the workbench', array_keys( $words['de_DE'] ) === [ '[[/_admin/crm-expenses/intro]]', '[[/_admin/crm-expenses/nav]]' ] && array_keys( $words['en_US'] ) === array_keys( $words['de_DE'] ) && array_filter( array_merge( $words['de_DE'], $words['en_US'] ), static fn( string $word ): bool => $word === '' ) === [] );
$pane = array_values( $panels )[0] ?? [];
check( 'the pane of the panel is a template and no script: the panel has a template, no asset and no action, and the file of the template is there', ( $pane['template'] ?? '' ) !== '' && ( $pane['assets'] ?? null ) === [] && \Nino\Modules\CrmExpenses\Admin::actions() === [] && is_file( $source. '/templates/panel.tpl' ) === true );
check( 'no warning or notice of PHP was raised by the docking', ninoWarnings() === [] );

echo "\nThe schema, from nothing\n";

$tables = array_column( ceRows( $where, 'SELECT name FROM sqlite_master WHERE type = \'table\' AND name IN ( \'entries\', \'entry_files\', \'handovers\' ) ORDER BY name' ), 'name' );
check( 'on an instance that had no database the first request makes it, with the three tables of the package', $tables === [ 'entries', 'entry_files', 'handovers' ] && array_filter( (array) glob( $where. '/{,private/}{,data/}crm.sqlite', GLOB_BRACE ) ) !== [] );
check( 'the file keeps the version of the package', ( ceRows( $where, 'SELECT version FROM schema_versions WHERE package = \'crm-expenses\'' )[0]['version'] ?? null ) === 1 || ( \Nino\Modules\Crm\Db::versions( ceRequest( $where ) )['crm-expenses'] ?? 0 ) === 1 );

$columns = static fn( string $table ): array => array_column( ceRows( $where, 'PRAGMA table_info( '. $table. ' )' ), 'name' );
check( 'entries has the columns of the schema, and none that names a client or a project', $columns( 'entries' ) === [ 'id', 'kind', 'number', 'paid_on', 'receipt_date', 'year', 'amount', 'category', 'share', 'party', 'subject', 'reference', 'foreign_service', 'division', 'note', 'state', 'version', 'draft_mark', 'created', 'updated' ] );
check( 'entry_files has the columns of the schema', $columns( 'entry_files' ) === [ 'id', 'entry_id', 'path', 'sha256', 'bytes', 'type', 'name', 'created' ] );
check( 'handovers has the columns of the schema', $columns( 'handovers' ) === [ 'id', 'year', 'at', 'by', 'entries', 'income', 'expenses' ] );
$indexes = array_column( ceRows( $where, 'SELECT name FROM sqlite_master WHERE type = \'index\' AND tbl_name IN ( \'entries\', \'entry_files\', \'handovers\' ) AND sql IS NOT NULL ORDER BY name' ), 'name' );
check( 'the indexes of the schema are there: the year with the day, the mark of a draft, the entry of a file and the year of a handover', $indexes === [ 'entries_draft_mark', 'entries_year_paid', 'entry_files_entry', 'handovers_year' ] );

echo "\nThe checks of the tables\n";

check( 'an entry that the tables accept is taken', ceInsert( $where, 'entries', ceEntry() ) === '' );
$one = (int) ( ceRows( $where, 'SELECT id FROM entries LIMIT 1' )[0]['id'] ?? 0 );

foreach( [ 'an amount of 0' => [ 'amount' => 0 ], 'a kind that is none' => [ 'kind' => 'refund' ], 'a share of 101' => [ 'share' => 101 ], 'a share below 0' => [ 'share' => -1 ], 'a state that is none' => [ 'state' => 'deleted' ],
	'a foreign service of 2' => [ 'foreign_service' => 2 ], 'no subject' => [ 'subject' => null ], 'no day of payment' => [ 'paid_on' => null ] ] as $why => $over )
	check( "an entry with $why is refused by the table", ceInsert( $where, 'entries', ceEntry( $over ) ) !== '' );

check( 'the edges are taken: a share of 0 and of 100, a refund, an income, a cancelled entry, a foreign service', ceInsert( $where, 'entries', ceEntry( [ 'share' => 0 ] ) ) === '' && ceInsert( $where, 'entries', ceEntry( [ 'share' => 100, 'amount' => 500 ] ) ) === ''
	&& ceInsert( $where, 'entries', ceEntry( [ 'kind' => 'income', 'category' => 'income' ] ) ) === '' && ceInsert( $where, 'entries', ceEntry( [ 'state' => 'void', 'foreign_service' => 1 ] ) ) === '' );
check( 'a number is given to one entry only', ceInsert( $where, 'entries', ceEntry( [ 'number' => 'B2027-0001' ] ) ) !== '' );
check( 'a mark of a draft is given to one entry only while it is not empty', ceInsert( $where, 'entries', ceEntry( [ 'draft_mark' => 'mark-1' ] ) ) === '' && ceInsert( $where, 'entries', ceEntry( [ 'draft_mark' => 'mark-1' ] ) ) !== ''
	&& ceInsert( $where, 'entries', ceEntry() ) === '' && ceInsert( $where, 'entries', ceEntry() ) === '' );
$defaults = ceRows( $where, 'SELECT receipt_date, party, reference, foreign_service, division, note, state, version, draft_mark FROM entries WHERE id = '. $one )[0] ?? [];
check( 'an entry that names only what it must is active, at version 1, with every other field empty and no foreign service', $defaults === [ 'receipt_date' => '', 'party' => '', 'reference' => '', 'foreign_service' => 0, 'division' => '', 'note' => '', 'state' => 'active', 'version' => 1, 'draft_mark' => '' ] );

$file = static fn( array $over = [] ): array => $over + [ 'entry_id' => $one, 'path' => 'receipts/2027/a.pdf', 'sha256' => str_repeat( 'a', 64 ), 'bytes' => 10, 'type' => 'pdf', 'name' => 'a.pdf', 'created' => '2027-03-04T10:00:00Z' ];
check( 'a file of an entry is taken', ceInsert( $where, 'entry_files', $file() ) === '' );

foreach( [ 'a type that is none' => [ 'type' => 'svg', 'path' => 'x1' ], 'an entry that is not there' => [ 'entry_id' => 999999, 'path' => 'x2' ], 'a path that is there' => [] ] as $why => $over )
	check( "a file with $why is refused by the table", ceInsert( $where, 'entry_files', $file( $over ) ) !== '' );

foreach( [ 'pdf', 'jpg', 'png', 'xml' ] as $type )
	check( "the type $type is taken", ceInsert( $where, 'entry_files', $file( [ 'type' => $type, 'path' => 'receipts/2027/t.'. $type ] ) ) === '' );

check( 'an entry with a file is not deleted, and one without is', ceTry( $where, 'DELETE FROM entries WHERE id = '. $one ) !== '' && ceRows( $where, 'SELECT COUNT(*) AS n FROM entries WHERE id = '. $one )[0]['n'] === 1
	&& ceTry( $where, 'DELETE FROM entries WHERE number = :n', [ 'n' => 'B2027-0002' ] ) === '' );
check( 'a handover is taken, and has no foreign key to an entry', ceInsert( $where, 'handovers', [ 'year' => 2027, 'at' => '2028-01-10T08:00:00Z', 'by' => 'books@example.org', 'entries' => 3, 'income' => 100, 'expenses' => 200 ] ) === ''
	&& ceRows( $where, 'PRAGMA foreign_key_list( handovers )' ) === [] );
check( 'no row of the package names a client or a project: no foreign key leads to the clients', array_filter( [ 'entries', 'entry_files', 'handovers' ], static fn( string $table ): bool => array_filter( ceRows( $where, 'PRAGMA foreign_key_list( '. $table. ' )' ), static fn( array $key ): bool => $key['table'] !== 'entries' ) !== [] ) === [] );
check( 'no warning or notice of PHP was raised by the tables', ninoWarnings() === [] );

echo "\nThe schema raised a second time\n";

$before = ceShape( $where );
$raised = [];

for( $round = 0; $round < 2; $round++ ) {
	$b = ceRequest( $where, $s['admin@example.org'] );
	$raised[] = \Nino\Modules\CrmExpenses::upgrade( $b, '0.0.0' );
	\Nino\Modules\Crm\Db::close( $b );
}

check( 'upgrade() says yes twice, and the file has the same tables, indexes, statements and versions', $raised === [ true, true ] && ceShape( $where ) === $before );
check( 'the rows are as they were', (int) ceRows( $where, 'SELECT COUNT(*) AS n FROM entries' )[0]['n'] > 0 && ceRows( $where, 'SELECT COUNT(*) AS n FROM entries WHERE id = '. $one )[0]['n'] === 1 );

[ $wherePlain, $sPlain ] = ceWorld( 'upgrade', [ 'basis', 'crm', 'crm-expenses' ] );
$c = ceRequest( $wherePlain );
$made = \Nino\Modules\CrmExpenses::upgrade( $c, '0.0.0' );
\Nino\Modules\Crm\Db::close( $c );
check( 'upgrade() on an instance whose database does not exist makes the three tables', $made === true && array_column( ceRows( $wherePlain, 'SELECT name FROM sqlite_master WHERE type = \'table\' AND name IN ( \'entries\', \'entry_files\', \'handovers\' ) ORDER BY name' ), 'name' ) === [ 'entries', 'entry_files', 'handovers' ] );
check( 'no warning or notice of PHP was raised by the upgrades', ninoWarnings() === [] );

echo "\nThe package switched off\n";

[ $whereOff, $sOff ] = ceWorld( 'off', [ 'basis', 'crm' ] );
$off = ceRequest( $whereOff, $sOff['admin@example.org'] );
check( 'with the package not on it is not on: no schema, no action, no script, no panel with its permission, no table', \Nino\Modules\Crm::featureOn( $off, 'crm-expenses' ) === false && array_key_exists( 'crm-expenses', \Nino\Modules\Crm\Db::versions( $off ) ) === false
	&& array_filter( array_keys( \Nino\Modules\Crm\Api::actions( $off ) ), static fn( string $action ): bool => str_starts_with( $action, 'crm-expenses/' ) ) === []
	&& array_filter( \Nino\Modules\Crm\Surface\Scripts::entries( $off ), static fn( array $entry ): bool => str_contains( (string) json_encode( $entry ), 'CrmExpenses' ) ) === []
	&& array_filter( \Nino\Admin\Admin::allPanels( $off ), static fn( array $panel ): bool => $panel['perm'] === '/_admin/crm-expenses/manage' ) === []
	&& array_filter( \Nino\Modules\Crm\Db::rows( $off, 'SELECT name FROM sqlite_master WHERE name IN ( \'entries\', \'entry_files\', \'handovers\' )' ) ) === [] );
[ $status, $body ] = cePost( $whereOff, $sOff['admin@example.org'], 'crm-expenses/list' );
[ $statusOther, $bodyOther ] = cePost( $whereOff, $sOff['admin@example.org'], 'crm-expenses-nonsense/list' );
check( 'an action of the package that is off is none: the answer is the one for a name nobody entered', $status === $statusOther && $body === $bodyOther && $status !== 200 );

echo "\nThe core switched off\n";

[ $whereCore, $sCore ] = ceWorld( 'core', [ 'basis', 'crm', 'crm-expenses' ] );
$configFile = $whereCore. '/private/config.php';
$config = (array) include $configFile;
$listed = $config['/nino/modules'];
$config['/nino/modules'] = array_values( array_diff( array_map( 'strval', (array) $listed ), [ '\\Nino\\Modules\\Crm' ] ) );
$rewritten = count( $config['/nino/modules'] ) === count( $listed ) - 1;
file_put_contents( $configFile, '<?php return '. var_export( $config, true ). ';' );
$noCore = ceRequest( $whereCore );
check( 'with the core off and the package listed, init() enters nothing: no schema, no action, no script, and no file of the database', $rewritten === true && \Nino\Modules\Crm::featureOn( $noCore, 'crm' ) === false
	&& array_key_exists( 'crm-expenses', \Nino\Modules\Crm\Db::versions( $noCore ) ) === false && array_filter( array_keys( \Nino\Modules\Crm\Api::actions( $noCore ) ), static fn( string $action ): bool => str_starts_with( $action, 'crm-expenses/' ) ) === []
	&& array_filter( \Nino\Modules\Crm\Surface\Scripts::entries( $noCore ), static fn( array $entry ): bool => str_contains( (string) json_encode( $entry ), 'CrmExpenses' ) ) === []
	&& array_filter( (array) glob( $whereCore. '/{,private/}{,data/}crm.sqlite*', GLOB_BRACE ) ) === [] );
check( 'no warning or notice of PHP was raised by the core that is off', ninoWarnings() === [] );


/**
 *	A page of the site: the whole way a request takes in the front controller
 *
 *	@param		string		$where
 *	@param		string		$uri
 *	@param		array|null	$session
 *
 *	@return 	array											[ status, body ]
 */
function ceGet( string $where, string $uri, ?array $session = null ): array {

	$a = ceRequest( $where, $session );
	$request = \Nino\request( $a, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1' ] );

	return [ (int) $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['body'] ?? null ];
}

/**
 *	A mark of a draft: 32 hexadecimal digits, a new one at each call
 *
 *	@return 	string
 */
function ceMark(): string {

	static $count = 0;
	$count++;

	return md5( 'mark '. $count );
}

/**
 *	What a save needs, with the fields of a test put over it; a field that is null is not sent
 *
 *	@param		array 		$over
 *
 *	@return 	array
 */
function ceDraft( array $over = [] ): array {

	return array_filter( $over + [ 'kind' => 'expense', 'paid_on' => '2027-03-04', 'amount' => '12,50', 'category' => 'supplies', 'subject' => 'Paper', 'party' => 'Shop' ], static fn( mixed $value ): bool => $value !== null );
}

/**
 *	A save with a mark of its own, the answer in a word: the status, the code and the field
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		array 		$over
 *	@param		string|null	$mark
 *
 *	@return 	string
 */
function ceSave( string $where, ?array $session, array $over = [], ?string $mark = null ): string {

	return ceAnswer( $where, $session, 'crm-expenses/save', ceDraft( $over ) + ( array_key_exists( 'mark', $over ) === true ? [] : [ 'mark' => $mark ?? ceMark() ] ) );
}

/**
 *	The different values of a list, as a list
 *
 *	@param		array 		$values
 *
 *	@return 	array
 */
function ceUnique( array $values ): array {

	return array_values( array_unique( $values ) );
}

/**
 *	A save with a mark of its own, the entry it answers with; [] where it was not made
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		array 		$over
 *	@param		string|null	$mark
 *
 *	@return 	array
 */
function ceMake( string $where, ?array $session, array $over = [], ?string $mark = null ): array {

	return (array) ( ceBody( $where, $session, 'crm-expenses/save', ceDraft( $over ) + [ 'mark' => $mark ?? ceMark() ] )['entry'] ?? [] );
}

/**
 *	The rows of the entries, in the order they were made
 *
 *	@param		string		$where
 *
 *	@return 	array
 */
function ceAll( string $where ): array {

	return ceRows( $where, 'SELECT * FROM entries ORDER BY id' );
}

/**
 *	The number the sequences draw next for a year
 *
 *	@param		string		$where
 *	@param		int				$year
 *
 *	@return 	int												0 for a year that has none yet
 */
function ceNext( string $where, int $year ): int {

	return (int) ( ceRows( $where, 'SELECT next FROM sequences WHERE category = \'expense-entry\' AND year = '. $year )[0]['next'] ?? 0 );
}

/**
 *	The lines of the activity log that say what the package did, as the log holds them
 *
 *	@param		string		$where
 *
 *	@return 	array
 */
function ceLog( string $where ): array {

	$a = ceRequest( $where );

	return array_values( array_filter( array_map( 'strval', \Nino\Modules\Logs\Admin::recentLines( $a, 2000 ) ), static fn( string $line ): bool => preg_match( '/ entry B\d{4}-\d{4}/', $line ) === 1 ) );
}

/**
 *	Quiet: the label says that no warning or notice of PHP was raised
 *
 *	@param		string		$label
 *
 *	@return 	void
 */
function ceQuiet( string $label ): void {

	$raised = ninoWarnings();

	check( $label, $raised === [] );

	if( $raised !== [] )
		echo '        '. json_encode( $raised, JSON_UNESCAPED_SLASHES ). "\n";
}

echo "\nThe categories\n";

$all = \Nino\Modules\CrmExpenses\Categories::all();
$keys = array_column( $all, 'key' );
check( 'the list has a key for each category, once, as a slug, and a kind of each: expense or income', count( $all ) === count( ceUnique( $keys ) ) && array_filter( $keys, static fn( string $key ): bool => preg_match( '/^[a-z]+(?:-[a-z]+)*$/D', $key ) !== 1 ) === []
	&& array_filter( $all, static fn( array $one ): bool => in_array( $one['kind'], [ 'expense', 'income' ], true ) === false ) === [] );
check( 'four categories are income, and they are the last of the list', array_column( array_filter( $all, static fn( array $one ): bool => $one['kind'] === 'income' ), 'key' ) === [ 'income', 'vat-refund', 'asset-sale', 'private-use' ] && array_slice( array_column( $all, 'kind' ), -4 ) === [ 'income', 'income', 'income', 'income' ] );
check( 'only the acquisition of fixed assets does not count, and only the hospitality counts for less than all: 70 percent', array_column( array_filter( $all, static fn( array $one ): bool => $one['counts'] === false ), 'key' ) === [ 'assets' ]
	&& array_column( array_filter( $all, static fn( array $one ): bool => $one['share'] !== 100 ), 'share', 'key' ) === [ 'hospitality' => 70 ] );
check( 'of() gives a category with its key and null for a key that is none, known() is true for a key of that kind and for no other', \Nino\Modules\CrmExpenses\Categories::of( 'hospitality' ) === [ 'key' => 'hospitality', 'kind' => 'expense', 'share' => 70, 'counts' => true ] && \Nino\Modules\CrmExpenses\Categories::of( 'nonsense' ) === null
	&& \Nino\Modules\CrmExpenses\Categories::known( 'expense', 'supplies' ) === true && \Nino\Modules\CrmExpenses\Categories::known( 'income', 'supplies' ) === false && \Nino\Modules\CrmExpenses\Categories::known( 'income', 'income' ) === true && \Nino\Modules\CrmExpenses\Categories::known( 'refund', 'income' ) === false
	&& \Nino\Modules\CrmExpenses\Categories::known( 'expense', '' ) === false );

echo "\nThe money\n";

$cases = json_decode( (string) file_get_contents( __DIR__. '/money-cases.json' ), true );
$money = \Nino\Modules\CrmExpenses\Money::class;
check( 'what a person writes is read as cents, and what is no number is none, 0 and -0 are read as 0', count( $cases['parse'] ) > 30 && array_filter( $cases['parse'], static fn( array $case ): bool => $money::parse( $case[0] ) !== $case[1] ) === [] );
check( 'what a person typed is read after PHP trim() takes off a space, a tab, a line feed, a carriage return, a NUL and a vertical tab - no other blank: a non-breaking space and the spaces of the Unicode kinds are no number', count( $cases['typed'] ) > 15
	&& array_filter( $cases['typed'], static fn( array $case ): bool => $money::parse( trim( $case[0] ) ) !== $case[1] ) === [] );
check( 'cents are written with a comma, and in English with a point', array_filter( $cases['format'], static fn( array $case ): bool => $money::format( $case[0], $case[1] ) !== $case[2] ) === []
	&& array_filter( $cases['formatEnglish'], static fn( array $case ): bool => $money::format( $case[0], $case[1], true ) !== $case[2] ) === [] );
check( 'the part of an amount that counts is amount x share / 100 in whole numbers, half away from zero - also for a refund: -1001 at 70 is -701, 5 at 70 is 4, -5 at 70 is -4', count( $cases['share'] ) > 20
	&& array_filter( $cases['share'], static fn( array $case ): bool => $money::share( $case[0], $case[1] ) !== $case[2] ) === [] && $money::share( -1001, 70 ) === -701 && $money::share( 1001, 70 ) === 701 && $money::share( 5, 70 ) === 4 && $money::share( -5, 70 ) === -4 );
check( 'the largest amount is 10 000 000,00 and the reading takes no more', $money::MAX === 1000000000 && $money::parse( '10000000,00' ) === 1000000000 && $money::parse( '10000000,01' ) === null );

echo "\nThe permissions: the permission of the CRM and the one of the package, for every action\n";

[ $w, $S ] = ceWorld( 'rules' );
$owner = $S['books@example.org'];
$admin = $S['admin@example.org'];
$base = ceMake( $w, $owner, [ 'subject' => 'The seed' ] );
check( 'an account with both permissions makes an entry: 200, number B<year>-<4 digits> of the year of the day, version 1', ( $base['number'] ?? '' ) === 'B2027-0001' && ( $base['version'] ?? 0 ) === 1 );

$ids = [ 'id' => $base['id'] ?? 0, 'version' => 1, 'mark' => ceMark(), 'party' => 'Sh', 'year' => 2027 ];
$sample = [ 'crm-expenses/list' => [ 'year' => 2027 ], 'crm-expenses/get' => [ 'id' => $ids['id'] ], 'crm-expenses/save' => ceDraft( [ 'subject' => 'Not made' ] ) + [ 'mark' => ceMark() ], 'crm-expenses/delete' => [ 'id' => $ids['id'], 'version' => 1 ],
	'crm-expenses/restore' => [ 'id' => $ids['id'], 'version' => 1 ], 'crm-expenses/duplicate' => [ 'id' => $ids['id'], 'mark' => ceMark() ], 'crm-expenses/suggest' => [ 'party' => 'Sh' ] ];
check( 'the suite asks every action of the package: the list of the actions is the list of the suite', array_keys( $sample ) === array_keys( \Nino\Modules\CrmExpenses\Api::actions() ) );

$snapshot = static fn(): array => [ ceAll( $w ), ceRows( $w, 'SELECT * FROM sequences ORDER BY category, year' ), ceRows( $w, 'SELECT * FROM handovers' ) ];
$before = $snapshot();
$denied = [];

foreach( [ 'plain@example.org', 'crm@example.org', 'panel@example.org' ] as $mail )
	foreach( $sample as $action => $data )
		$denied[$mail. ' '. $action] = ceAnswer( $w, $S[$mail], $action, $data );

check( 'an account with no permission, one with the permission of the CRM alone and one with the permission of the package alone are refused 403 not_allowed at every action, the ones that only read included', ceUnique( $denied ) === [ '403 not_allowed' ] && count( $denied ) === 21 );
check( 'and a visitor with no session is refused at every action', ceUnique( array_map( static fn( string $action ): string => substr( ceAnswer( $w, null, $action, $sample[$action] ), 0, 3 ), array_keys( $sample ) ) ) === [ '401' ] );
check( 'a refused request changed no row: the entries, the counters and the handovers are as they were', $snapshot() === $before );
$granted = [];

foreach( [ 'crm-expenses/list', 'crm-expenses/get', 'crm-expenses/suggest' ] as $action )
	$granted[$action] = ceAnswer( $w, $owner, $action, $sample[$action] );

check( 'the account with both permissions is answered at the actions that read, and the account of the administrator too', ceUnique( $granted ) === [ '200 -' ] && ceAnswer( $w, $admin, 'crm-expenses/list', [ 'year' => 2027 ] ) === '200 -' );
check( 'the actions that only read are the ones the endpoint knows as reading: the page cache of the site is not dropped for them', ( static function() use ( $w, $S ): bool {

	$a = ceRequest( $w, $S['books@example.org'] );

	$reading = array_keys( array_filter( \Nino\Modules\Crm\Api::actions( $a ), static fn( array $entry, string $action ): bool => str_starts_with( $action, 'crm-expenses/' ) && $entry['reads'] === true, ARRAY_FILTER_USE_BOTH ) );
	sort( $reading );

	return $reading === [ 'crm-expenses/get', 'crm-expenses/list', 'crm-expenses/suggest' ];
} )() );
ceQuiet( 'no warning or notice of PHP was raised by the permissions' );

echo "\nThe data of the page\n";

$block = static function( ?array $session ) use ( $w ): array {

	[ $status, $body ] = ceGet( $w, '/crm', $session );

	return [ $status, preg_match( '~<script type="application/json" id="crm-data">(.*?)</script>~s', (string) $body, $found ) === 1 ? (array) ( json_decode( $found[1], true )['packages']['crm-expenses'] ?? [ 'none' ] ) : [ 'no block' ] ];
};
[ , $dataCrm ] = $block( $S['crm@example.org'] );
[ , $dataPanel ] = $block( $S['panel@example.org'] );
[ $statusBooks, $dataBooks ] = $block( $owner );
check( 'an account that lacks either permission is given the one word allowed: false - no category, no year, no figure', $dataCrm === [ 'allowed' => false ] && ( $dataPanel['allowed'] ?? false ) === false );
check( 'an account with both is given allowed, the day of the clock, the categories without a title, the years that have entries and the categories used last', $statusBooks === 200 && $dataBooks['allowed'] === true && $dataBooks['today'] === CE_DAY
	&& $dataBooks['categories'] === \Nino\Modules\CrmExpenses\Categories::all() && $dataBooks['years'] === [ 2027 ] && $dataBooks['recent'] === [ 'expense' => [ 'supplies' ], 'income' => [] ] && array_diff( array_keys( $dataBooks ), [ 'allowed', 'today', 'categories', 'years', 'recent' ] ) === [] );
check( 'no amount and no name of an entry is in the data of the page', str_contains( (string) json_encode( $dataBooks ), 'Shop' ) === false && str_contains( (string) json_encode( $dataBooks ), 'Paper' ) === false && str_contains( (string) json_encode( $dataBooks ), '1250' ) === false );
check( 'the data of the same page are not the same for the next account: the account that lacks a permission is told so right after the account that has it', $block( $S['crm@example.org'] )[1] === [ 'allowed' => false ] && $block( $owner )[1]['allowed'] === true );
ceQuiet( 'no warning or notice of PHP was raised by the data of the page' );

echo "\nThe surface: the style sheet, the script and the words\n";

$entered = array_values( array_filter( \Nino\Modules\Crm\Surface\Scripts::entries( $first ), static fn( array $one ): bool => $one['package'] === 'crm-expenses' ) );
check( 'the style sheet and the script of the package are on the list of the page, the style first, each of the package and in its folder, and none was refused', array_column( $entered, 'name' ) === [ 'crm-expenses.css', 'crm-expenses.js' ] && \Nino\Modules\Crm\Surface\Scripts::refused( $first ) === []
	&& array_filter( $entered, static fn( array $one ): bool => str_starts_with( (string) realpath( $one['file'] ), (string) realpath( $one['folder'] ) ) === false || is_file( $one['file'] ) === false ) === [] );
[ $statusPage, $page ] = ceGet( $w, '/crm', $owner );
check( 'the page of the account that holds both permissions loads the style sheet and the script of the package, and a visitor is given none of it', $statusPage === 200 && preg_match( '~<link[^>]+crm-expenses\.css~', (string) $page ) === 1 && preg_match( '~<script[^>]+crm-expenses\.js~', (string) $page ) === 1
	&& str_contains( (string) ceGet( $w, '/crm', null )[1], 'crm-expenses' ) === false );

$surface = [ 'de_DE' => (array) include $source. '/Surface/text/de_DE.php', 'en_US' => (array) include $source. '/Surface/text/en_US.php' ];
check( 'the words of the surface are the same keys in both languages, none is empty and none is the key', array_keys( $surface['de_DE'] ) === array_keys( $surface['en_US'] ) && array_filter( array_merge( $surface['de_DE'], $surface['en_US'] ), static fn( mixed $word, string|int $key ): bool => is_string( $word ) === false || $word === '' || $word === $key, ARRAY_FILTER_USE_BOTH ) === [] );
check( 'a word that has places for values has as many in each language', array_filter( array_keys( $surface['de_DE'] ), static fn( string $key ): bool => substr_count( $surface['de_DE'][$key], '%s' ) !== substr_count( $surface['en_US'][$key] ?? '', '%s' ) ) === [] );
$categoryKeys = array_column( \Nino\Modules\CrmExpenses\Categories::all(), 'key' );
$titles = array_map( static fn( string $key ): string => substr( $key, 4 ), array_filter( array_keys( $surface['de_DE'] ), static fn( string $key ): bool => str_starts_with( $key, 'cat.' ) ) );
check( 'every category of the list has its title among the words of the surface in both languages, a title is the title of a category, and the two languages say it in other words', $categoryKeys !== [] && array_diff( $categoryKeys, $titles ) === [] && array_diff( $titles, $categoryKeys ) === []
	&& array_filter( $categoryKeys, static fn( string $key ): bool => $surface['de_DE']['cat.'. $key] === $surface['en_US']['cat.'. $key] ) === [] );
$sentences = static function( ?array $session ) use ( $w ): array {

	[ , $body ] = ceGet( $w, '/crm', $session );

	return preg_match( '~<script type="application/json" id="crm-data">(.*?)</script>~s', (string) $body, $found ) === 1 ? (array) ( json_decode( $found[1], true )['texts'] ?? [] ) : [];
};
$given = $sentences( $owner );
check( 'the page of the account that is allowed is given every word of the package, the titles of the categories among them, in the language of its session', array_diff_key( $surface['de_DE'], $given ) === [] || array_diff_key( $surface['en_US'], $given ) === [] );
check( '...and the sentence of every category that the list has: no key is what the page shows', array_filter( $categoryKeys, static fn( string $key ): bool => ( $given['cat.'. $key] ?? '' ) === '' ) === [] );
ceQuiet( 'no warning or notice of PHP was raised by the words of the surface' );

[ $wr, $Sr ] = ceWorld( 'recent' );
$or = $Sr['books@example.org'];
$made = [];

foreach( [ 'goods', 'services', 'staff', 'rent', 'telecom', 'travel', 'training' ] as $at => $category )
	$made[$category] = ceMake( $wr, $or, [ 'category' => $category, 'paid_on' => '2026-0'. ( $at + 1 ). '-01' ] );

$made['income'] = ceMake( $wr, $or, [ 'kind' => 'income', 'category' => 'income', 'paid_on' => '2027-01-01' ] );
$made['vat-refund'] = ceMake( $wr, $or, [ 'kind' => 'income', 'category' => 'vat-refund', 'paid_on' => '2027-01-02' ] );

// The times of the rows are given, so that the order of the categories does not depend on the second the suite runs in
foreach( array_values( $made ) as $at => $entry )
	ceTry( $wr, 'UPDATE entries SET updated = :time WHERE id = :id', [ 'time' => sprintf( '2027-03-10T10:00:%02dZ', 10 + $at ), 'id' => $entry['id'] ] );

ceTry( $wr, 'UPDATE entries SET updated = \'2027-03-10T11:00:00Z\' WHERE id = '. $made['goods']['id'] );
[ , $recent ] = ( static function() use ( $wr, $or ): array {

	[ $status, $body ] = ceGet( $wr, '/crm', $or );

	return [ $status, preg_match( '~<script type="application/json" id="crm-data">(.*?)</script>~s', (string) $body, $found ) === 1 ? (array) ( json_decode( $found[1], true )['packages']['crm-expenses'] ?? [] ) : [] ];
} )();
check( 'the page is given the categories used last for each kind - at most five, the one whose entry was written last first - and the years that have entries, newest first', ( $recent['recent'] ?? [] ) === [ 'expense' => [ 'goods', 'training', 'travel', 'telecom', 'rent' ], 'income' => [ 'vat-refund', 'income' ] ] && ( $recent['years'] ?? [] ) === [ 2027, 2026 ] );

echo "\nA save: what it checks\n";

ceAnswer( $w, $admin, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Alpha', 'order' => 10 ] ] );
ceAnswer( $w, $admin, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'beta', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Beta', 'order' => 20 ] ] );
$count = static fn(): int => count( ceAll( $w ) );
$had = $count();
$next = ceNext( $w, 2027 );

$refused = [
	'a mark that is not there' => [ [ 'mark' => null ], '400 crm_expenses_format mark' ], 'a mark of 31 digits' => [ [ 'mark' => substr( ceMark(), 1 ) ], '400 crm_expenses_format mark' ], 'a mark in capitals' => [ [ 'mark' => strtoupper( ceMark() ) ], '400 crm_expenses_format mark' ],
	'a mark that is no hexadecimal' => [ [ 'mark' => str_repeat( 'g', 32 ) ], '400 crm_expenses_format mark' ], 'a mark that is a number' => [ [ 'mark' => 12345 ], '400 crm_expenses_format mark' ],
	'no kind' => [ [ 'kind' => null ], '400 crm_expenses_missing kind' ], 'no day of the payment' => [ [ 'paid_on' => null ], '400 crm_expenses_missing paid_on' ], 'no amount' => [ [ 'amount' => null ], '400 crm_expenses_missing amount' ], 'no category' => [ [ 'category' => null ], '400 crm_expenses_missing category' ],
	'no subject' => [ [ 'subject' => null ], '400 crm_expenses_missing subject' ], 'a subject of blanks' => [ [ 'subject' => " \t " ], '400 crm_expenses_missing subject' ], 'an amount of blanks' => [ [ 'amount' => '   ' ], '400 crm_expenses_missing amount' ],
	'a kind that is none' => [ [ 'kind' => 'refund' ], '400 crm_expenses_kind kind' ], 'a kind that is a list' => [ [ 'kind' => [ 'expense' ] ], '400 crm_expenses_kind kind' ],
	'a category of the other kind' => [ [ 'category' => 'income' ], '400 crm_expenses_category category' ], 'an income with a category of expense' => [ [ 'kind' => 'income', 'category' => 'supplies' ], '400 crm_expenses_category category' ],
	'a category that is none' => [ [ 'category' => 'nonsense' ], '400 crm_expenses_category category' ], 'a category that is a list' => [ [ 'category' => [ 'supplies' ] ], '400 crm_expenses_category category' ], 'a category in capitals' => [ [ 'category' => 'SUPPLIES' ], '400 crm_expenses_category category' ],
	'a day after tomorrow' => [ [ 'paid_on' => '2027-03-12' ], '400 crm_expenses_paid_on paid_on' ], 'a day before the year 2000' => [ [ 'paid_on' => '1999-12-31' ], '400 crm_expenses_paid_on paid_on' ], 'a day that is none' => [ [ 'paid_on' => '2027-02-30' ], '400 crm_expenses_paid_on paid_on' ],
	'a day written another way' => [ [ 'paid_on' => '2027-3-4' ], '400 crm_expenses_paid_on paid_on' ], 'a day with no dashes' => [ [ 'paid_on' => '20270304' ], '400 crm_expenses_paid_on paid_on' ], 'a day with a blank behind it' => [ [ 'paid_on' => '2027-03-04 ' ], '400 crm_expenses_paid_on paid_on' ],
	'a day that is a number' => [ [ 'paid_on' => 20270304 ], '400 crm_expenses_paid_on paid_on' ], 'a receipt day after tomorrow' => [ [ 'receipt_date' => '2027-03-12' ], '400 crm_expenses_receipt_date receipt_date' ], 'a receipt day that is none' => [ [ 'receipt_date' => 'x' ], '400 crm_expenses_receipt_date receipt_date' ],
	'a receipt day that is null' => [ [ 'receipt_date' => 'null' ], '400 crm_expenses_receipt_date receipt_date' ], 'a receipt day before the year 2000' => [ [ 'receipt_date' => '1999-01-01' ], '400 crm_expenses_receipt_date receipt_date' ],
	'a year two years away' => [ [ 'year' => 2025 ], '400 crm_expenses_year year' ], 'a year two years ahead' => [ [ 'year' => 2029 ], '400 crm_expenses_year year' ], 'a year far away' => [ [ 'year' => 2100 ], '400 crm_expenses_year year' ], 'a year that is a word' => [ [ 'year' => 'abc' ], '400 crm_expenses_year year' ],
	'a year of five digits' => [ [ 'year' => '20270' ], '400 crm_expenses_year year' ], 'a year that is a list' => [ [ 'year' => [ 2027 ] ], '400 crm_expenses_year year' ], 'a year that is a decimal' => [ [ 'year' => 2027.5 ], '400 crm_expenses_year year' ], 'a year that is 0' => [ [ 'year' => 0 ], '400 crm_expenses_year year' ],
	'an amount that is a number' => [ [ 'amount' => 12.5 ], '400 crm_expenses_amount amount' ], 'an amount that is a whole number' => [ [ 'amount' => 12 ], '400 crm_expenses_amount amount' ], 'an amount that is a list' => [ [ 'amount' => [ '12' ] ], '400 crm_expenses_amount amount' ],
	'an amount that is true' => [ [ 'amount' => true ], '400 crm_expenses_amount amount' ], 'an amount that is false' => [ [ 'amount' => false ], '400 crm_expenses_amount amount' ], 'an amount of 1e3' => [ [ 'amount' => '1e3' ], '400 crm_expenses_amount amount' ], 'an amount of 0' => [ [ 'amount' => '0' ], '400 crm_expenses_amount amount' ],
	'an amount of 0,00' => [ [ 'amount' => '0,00' ], '400 crm_expenses_amount amount' ], 'an amount of -0' => [ [ 'amount' => '-0' ], '400 crm_expenses_amount amount' ], 'an amount of three decimals' => [ [ 'amount' => '12,345' ], '400 crm_expenses_amount amount' ], 'an amount that is a thousand with a point' => [ [ 'amount' => '1.234' ], '400 crm_expenses_amount amount' ],
	'an amount with a euro sign' => [ [ 'amount' => '€12' ], '400 crm_expenses_amount amount' ], 'an amount with the euro behind it' => [ [ 'amount' => '12 €' ], '400 crm_expenses_amount amount' ], 'an amount with a blank inside' => [ [ 'amount' => '1 000' ], '400 crm_expenses_amount amount' ],
	'an amount with a non-breaking space' => [ [ 'amount' => "12\u{00A0}" ], '400 crm_expenses_amount amount' ], 'an amount with a plus' => [ [ 'amount' => '+5' ], '400 crm_expenses_amount amount' ], 'an amount past the largest' => [ [ 'amount' => '10000000,01' ], '400 crm_expenses_amount amount' ],
	'an amount that is a word' => [ [ 'amount' => 'abc' ], '400 crm_expenses_amount amount' ], 'a party of 121 characters' => [ [ 'party' => str_repeat( 'ä', 121 ) ], '400 crm_expenses_text party' ], 'a subject of 201 characters' => [ [ 'subject' => str_repeat( 'ä', 201 ) ], '400 crm_expenses_text subject' ],
	'a reference of 61 characters' => [ [ 'reference' => str_repeat( 'ä', 61 ) ], '400 crm_expenses_text reference' ], 'a note of 2001 characters' => [ [ 'note' => str_repeat( 'ä', 2001 ) ], '400 crm_expenses_text note' ], 'a bell in the party' => [ [ 'party' => "a\x07b" ], '400 crm_expenses_text party' ],
	'a bell in the subject' => [ [ 'subject' => "a\x07b" ], '400 crm_expenses_text subject' ], 'a bell in the reference' => [ [ 'reference' => "a\x07b" ], '400 crm_expenses_text reference' ], 'a bell in the note' => [ [ 'note' => "a\x07b" ], '400 crm_expenses_text note' ], 'a tab in the note' => [ [ 'note' => "a\tb" ], '400 crm_expenses_text note' ],
	'a NUL in the note' => [ [ 'note' => "a\0b" ], '400 crm_expenses_text note' ], 'a line feed in the subject' => [ [ 'subject' => "a\nb" ], '400 crm_expenses_text subject' ], 'a line feed in the party' => [ [ 'party' => "a\nb" ], '400 crm_expenses_text party' ], 'a subject that is a number' => [ [ 'subject' => 12 ], '400 crm_expenses_text subject' ],
	'a party that is a list' => [ [ 'party' => [ 'x' ] ], '400 crm_expenses_text party' ], 'a foreign service of 2' => [ [ 'foreign_service' => 2 ], '400 crm_expenses_foreign_service foreign_service' ], 'a foreign service that is the text 1' => [ [ 'foreign_service' => '1' ], '400 crm_expenses_foreign_service foreign_service' ],
	'a foreign service that is a word' => [ [ 'foreign_service' => 'yes' ], '400 crm_expenses_foreign_service foreign_service' ], 'a foreign service that is a list' => [ [ 'foreign_service' => [] ], '400 crm_expenses_foreign_service foreign_service' ],
	'a division no division has' => [ [ 'division' => 'gamma' ], '400 crm_expenses_division division' ], 'a division that is a list' => [ [ 'division' => [ 'alpha' ] ], '400 crm_expenses_division division' ],
];

$wrong = [];

foreach( $refused as $why => [ $over, $expected ] ) {

	$answer = ceSave( $w, $owner, $over );

	if( $answer !== $expected )
		$wrong[$why] = $answer;
}

check( 'every post that is wrong in one field is refused with the status, the code and the field that say why - '. count( $refused ). ' of them', $wrong === [] );

if( $wrong !== [] )
	echo '        '. json_encode( $wrong, JSON_UNESCAPED_UNICODE ). "\n";

check( 'a post that is refused writes no row and draws no number', $count() === $had && ceNext( $w, 2027 ) === $next );
check( 'a post that is refused is refused whole: the same post with the one field right is taken', ceSave( $w, $owner, [ 'amount' => 12 ] ) === '400 crm_expenses_amount amount' && ceSave( $w, $owner, [ 'amount' => '12' ] ) === '200 -' );

$took = [
	'an amount with a comma' => [ [ 'amount' => '12,5' ], 'amount', 1250 ], 'an amount with the German groups' => [ [ 'amount' => '1.234,56' ], 'amount', 123456 ], 'an amount with a point' => [ [ 'amount' => '1234.56' ], 'amount', 123456 ], 'an amount cut by blanks' => [ [ 'amount' => " \t12,5\n " ], 'amount', 1250 ],
	'a refund' => [ [ 'amount' => '-3,20' ], 'amount', -320 ], 'the largest amount' => [ [ 'amount' => '10.000.000,00' ], 'amount', 1000000000 ], 'the smallest amount' => [ [ 'amount' => '0,01' ], 'amount', 1 ], 'the smallest refund' => [ [ 'amount' => '-0,01' ], 'amount', -1 ],
	'a payment today' => [ [ 'paid_on' => CE_DAY ], 'year', 2027 ], 'a payment tomorrow' => [ [ 'paid_on' => '2027-03-11' ], 'paid_on', '2027-03-11' ], 'a payment on the first day of the year 2000' => [ [ 'paid_on' => '2000-01-01', 'year' => '' ], 'year', 2000 ],
	'a year that is left empty' => [ [ 'year' => '' ], 'year', 2027 ], 'the year before' => [ [ 'year' => 2026 ], 'year', 2026 ], 'the year after' => [ [ 'year' => '2028' ], 'year', 2028 ], 'a year of the day of the payment in the year before' => [ [ 'paid_on' => '2026-12-31' ], 'year', 2026 ],
	'a receipt day left empty' => [ [ 'receipt_date' => '' ], 'receipt_date', '' ], 'a receipt day' => [ [ 'receipt_date' => '2027-03-01' ], 'receipt_date', '2027-03-01' ], 'a receipt day tomorrow' => [ [ 'receipt_date' => '2027-03-11' ], 'receipt_date', '2027-03-11' ],
	'a party of 120 characters' => [ [ 'party' => str_repeat( 'ä', 120 ) ], 'party', str_repeat( 'ä', 120 ) ], 'a subject of 200 characters' => [ [ 'subject' => str_repeat( 'ä', 200 ) ], 'subject', str_repeat( 'ä', 200 ) ], 'a reference of 60 characters' => [ [ 'reference' => str_repeat( 'ä', 60 ) ], 'reference', str_repeat( 'ä', 60 ) ],
	'a note of 2000 characters' => [ [ 'note' => str_repeat( 'ä', 2000 ) ], 'note', str_repeat( 'ä', 2000 ) ], 'a subject cut by blanks' => [ [ 'subject' => "  Paper \n" ], 'subject', 'Paper' ], 'a note with line feeds' => [ [ 'note' => "one\ntwo" ], 'note', "one\ntwo" ],
	'a note with the line breaks of Windows' => [ [ 'note' => "one\r\ntwo\rthree" ], 'note', "one\ntwo\nthree" ], 'a note that is the word null' => [ [ 'note' => 'null' ], 'note', 'null' ], 'a foreign service that is true' => [ [ 'foreign_service' => true ], 'foreign_service', 1 ], 'a foreign service that is false' => [ [ 'foreign_service' => false ], 'foreign_service', 0 ],
	'a foreign service of 1' => [ [ 'foreign_service' => 1 ], 'foreign_service', 1 ], 'a foreign service of 0' => [ [ 'foreign_service' => 0 ], 'foreign_service', 0 ], 'a division of the CRM' => [ [ 'division' => 'alpha' ], 'division', 'alpha' ], 'no division' => [ [ 'division' => '' ], 'division', '' ],
	'an income' => [ [ 'kind' => 'income', 'category' => 'income' ], 'kind', 'income' ], 'a refund of income' => [ [ 'kind' => 'income', 'category' => 'vat-refund', 'amount' => '-5' ], 'amount', -500 ], 'a category written with blanks around it' => [ [ 'category' => ' supplies ' ], 'category', 'supplies' ],
	'a field that no entry has' => [ [ 'color' => 'red', 'amount' => '1,01' ], 'amount', 101 ],
];
$wrong = [];

foreach( $took as $why => [ $over, $field, $value ] ) {

	$entry = ceMake( $w, $owner, $over );

	if( ( $entry[$field] ?? '*' ) !== $value )
		$wrong[$why] = $entry[$field] ?? 'none';
}

check( 'a post that is right in every field is taken as it is read - '. count( $took ). ' of them: the amounts as cents, the days, the year, the texts cut and counted in characters, the flag and the division', $wrong === [] );

if( $wrong !== [] )
	echo '        '. json_encode( $wrong, JSON_UNESCAPED_UNICODE ). "\n";

$ignored = ceMake( $w, $owner, [ 'state' => 'void', 'number' => 'X-1', 'share' => 5, 'version' => 99, 'draft_mark' => 'zz', 'created' => 'x', 'updated' => 'y', 'id' => null, 'subject' => 'Ignored fields' ] );
$row = ceRows( $w, 'SELECT * FROM entries WHERE id = '. (int) ( $ignored['id'] ?? 0 ) )[0] ?? [];
check( 'a field that the owner does not write is ignored: state, number, share, version, the mark of the draft and the times are the package\'s', ( $row['state'] ?? '' ) === 'active' && ( $row['share'] ?? 0 ) === 100 && ( $row['version'] ?? 0 ) === 1 && preg_match( '/^B2027-\d{4}$/D', (string) ( $row['number'] ?? '' ) ) === 1
	&& ( $row['draft_mark'] ?? '' ) !== 'zz' && str_starts_with( (string) ( $row['created'] ?? '' ), CE_DAY ) === true );
$reply = ceMake( $w, $owner, [ 'subject' => 'Shape' ] );
check( 'the answer is the entry with every field and its version, and no mark of the draft', array_keys( $reply ) === [ 'id', 'number', 'kind', 'paid_on', 'receipt_date', 'year', 'amount', 'category', 'share', 'party', 'subject', 'reference', 'foreign_service', 'division', 'note', 'state', 'version', 'created', 'updated' ]
	&& $reply['state'] === 'active' && $reply['version'] === 1 && $reply['share'] === 100 && is_int( $reply['amount'] ) === true && is_int( $reply['id'] ) === true );
ceQuiet( 'no warning or notice of PHP was raised by the saves' );

echo "\nThe number\n";

[ $w2, $S2 ] = ceWorld( 'numbers' );
$o2 = $S2['books@example.org'];
$one = ceMake( $w2, $o2, [], ceMark() );
$two = ceMake( $w2, $o2, [ 'kind' => 'income', 'category' => 'income' ] );
$next2028 = ceMake( $w2, $o2, [ 'year' => 2028 ] );
$three = ceMake( $w2, $o2 );
check( 'the numbers are B<year>-<4 digits>: one counter for each tax year, for expenses and income alike', [ $one['number'] ?? '', $two['number'] ?? '', $next2028['number'] ?? '', $three['number'] ?? '' ] === [ 'B2027-0001', 'B2027-0002', 'B2028-0001', 'B2027-0003' ] );
$mark = ceMark();
$made = cePost( $w2, $o2, 'crm-expenses/save', ceDraft( [ 'subject' => 'Twice' ] ) + [ 'mark' => $mark ] );
$twice = cePost( $w2, $o2, 'crm-expenses/save', ceDraft( [ 'subject' => 'Twice, said another way' ] ) + [ 'mark' => $mark ] );
check( 'a save that is sent twice is one entry: the second answer is the first entry, marked replayed, with no second row and no number drawn', $made[0] === 200 && $twice[0] === 200 && ( $made[1]['entry']['id'] ?? 0 ) === ( $twice[1]['entry']['id'] ?? -1 ) && ( $made[1]['replayed'] ?? false ) === false
	&& ( $twice[1]['replayed'] ?? false ) === true && ( $twice[1]['entry']['subject'] ?? '' ) === 'Twice' && ceNext( $w2, 2027 ) === 5 && count( ceAll( $w2 ) ) === 5 && count( array_filter( ceLog( $w2 ), static fn( string $line ): bool => str_contains( $line, 'Added expense entry '. ( $made[1]['entry']['number'] ?? '?' ) ) ) ) === 1 );
$other = cePost( $w2, $S2['admin@example.org'], 'crm-expenses/save', ceDraft( [ 'subject' => 'Another account' ] ) + [ 'mark' => $mark ] );
$kind = cePost( $w2, $o2, 'crm-expenses/save', ceDraft( [ 'kind' => 'income', 'category' => 'income' ] ) + [ 'mark' => $mark ] );
check( 'the mark of another account, or of another kind, is no mark of this entry: it makes an entry of its own', ( $other[1]['entry']['id'] ?? 0 ) !== ( $made[1]['entry']['id'] ?? -1 ) && ( $other[1]['replayed'] ?? false ) === false && ( $kind[1]['entry']['id'] ?? 0 ) !== ( $made[1]['entry']['id'] ?? -1 ) && count( ceAll( $w2 ) ) === 7 );
$drawn = ceNext( $w2, 2027 );
cePost( $w2, $o2, 'crm-expenses/save', ceDraft( [ 'amount' => 'abc' ] ) + [ 'mark' => ceMark() ] );
cePost( $w2, $o2, 'crm-expenses/save', ceDraft( [ 'division' => 'nowhere' ] ) + [ 'mark' => ceMark() ] );
check( 'a save that is refused - in a field, or for the division the transaction found out - draws no number: the next save is the next number', ceNext( $w2, 2027 ) === $drawn && ceMake( $w2, $o2 )['number'] === sprintf( 'B2027-%04d', $drawn ) );
[ $status, $body ] = cePost( $w2, $o2, 'crm-expenses/save', ceDraft() + [ 'mark' => ceMark() ], [ 'hook' => static function( array &$appData ): void { \Nino\Modules\Crm\Db::pdo( $appData )->exec( 'CREATE TEMP TRIGGER ce_fail BEFORE INSERT ON entries BEGIN SELECT RAISE( ABORT, \'no\' ); END' ); } ] );
$rolled = ceNext( $w2, 2027 );
check( 'a save that fails after the number was drawn gives the number back: the answer is 500 crm_database, the transaction is rolled back, and the next save has the number', $status === 500 && ( $body['code'] ?? '' ) === 'crm_database' && $rolled === $drawn + 1 && ceMake( $w2, $o2 )['number'] === sprintf( 'B2027-%04d', $drawn + 1 ) );
$deleted = ceMake( $w2, $o2 );
ceBody( $w2, $o2, 'crm-expenses/delete', [ 'id' => $deleted['id'], 'version' => 1 ] );
check( 'the number of an entry that is deleted for good is given to no second entry: the next entry has the next number', ceMake( $w2, $o2 )['number'] === sprintf( 'B2027-%04d', (int) substr( $deleted['number'], -4 ) + 1 ) );
$moved = ceMake( $w2, $o2, [ 'paid_on' => '2027-03-04', 'year' => 2027 ] );
$after = ceBody( $w2, $o2, 'crm-expenses/save', ceDraft( [ 'year' => 2028 ] ) + [ 'id' => $moved['id'], 'version' => 1 ] )['entry'] ?? [];
check( 'the number stays where the tax year of the entry changes: it is a name and no date, and no number of the other year is drawn', ( $after['year'] ?? 0 ) === 2028 && ( $after['number'] ?? '' ) === $moved['number'] && ceNext( $w2, 2028 ) === 2 );
ceQuiet( 'no warning or notice of PHP was raised by the numbers' );

echo "\nA save that changes an entry\n";

[ $w3, $S3 ] = ceWorld( 'change' );
$o3 = $S3['books@example.org'];
$a3 = $S3['admin@example.org'];
ceAnswer( $w3, $a3, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Alpha', 'order' => 10 ] ] );
$e = ceMake( $w3, $o3, [ 'party' => 'Keep', 'note' => 'Noted', 'reference' => 'R-1', 'division' => 'alpha', 'foreign_service' => 1, 'receipt_date' => '2027-03-01', 'category' => 'hospitality', 'subject' => 'First', 'year' => 2026 ] );
check( 'an entry of the category hospitality has the share of 70 percent, copied from the category when it is made', ( $e['share'] ?? 0 ) === 70 );
$required = [ 'kind' => 'expense', 'paid_on' => '2027-03-05', 'amount' => '20', 'category' => 'hospitality', 'subject' => 'Second' ];
$changed = cePost( $w3, $o3, 'crm-expenses/save', $required + [ 'id' => $e['id'], 'version' => 1 ] );
$c = $changed[1]['entry'] ?? [];
check( 'a change that names the version it read is made: the version is one more, the number stays, the fields that were sent are the new ones and the fields that were not sent are what they were', $changed[0] === 200 && ( $c['version'] ?? 0 ) === 2 && ( $c['number'] ?? '' ) === $e['number'] && ( $c['subject'] ?? '' ) === 'Second'
	&& ( $c['amount'] ?? 0 ) === 2000 && ( $c['paid_on'] ?? '' ) === '2027-03-05' && ( $c['party'] ?? '' ) === 'Keep' && ( $c['note'] ?? '' ) === 'Noted' && ( $c['reference'] ?? '' ) === 'R-1' && ( $c['division'] ?? '' ) === 'alpha' && ( $c['foreign_service'] ?? 0 ) === 1 && ( $c['receipt_date'] ?? '' ) === '2027-03-01'
	&& ( $c['year'] ?? 0 ) === 2026 && ( $c['created'] ?? '' ) === $e['created'] && ( $changed[1]['created'] ?? null ) === null );
check( 'the change is one line of the log: "Changed", the kind and the number - no amount and no name', array_values( array_filter( ceLog( $w3 ), static fn( string $line ): bool => str_contains( $line, 'Changed expense entry '. $e['number'] ) ) ) !== []
	&& array_filter( ceLog( $w3 ), static fn( string $line ): bool => str_contains( $line, 'Keep' ) || str_contains( $line, 'Second' ) || str_contains( $line, '20,00' ) || str_contains( $line, '2000' ) ) === [] );
$stale = cePost( $w3, $o3, 'crm-expenses/save', [ 'subject' => 'The other window' ] + $required + [ 'id' => $e['id'], 'version' => 1 ] );
check( 'a change that names an older version - a second window - is refused 409 crm_expenses_changed with the entry that is stored, and writes nothing', $stale[0] === 409 && ( $stale[1]['code'] ?? '' ) === 'crm_expenses_changed' && ( $stale[1]['entry']['subject'] ?? '' ) === 'Second' && ( $stale[1]['entry']['version'] ?? 0 ) === 2
	&& ceRows( $w3, 'SELECT subject, version FROM entries WHERE id = '. $e['id'] ) === [ [ 'subject' => 'Second', 'version' => 2 ] ] );
check( 'a change that names a version that is ahead of the stored one is refused the same way', ceAnswer( $w3, $o3, 'crm-expenses/save', $required + [ 'id' => $e['id'], 'version' => 3 ] ) === '409 crm_expenses_changed' );
check( 'a change of an entry that is not there is 404 crm_expenses_unknown, and a post that names an id that is none is 400 crm_expenses_id', ceAnswer( $w3, $o3, 'crm-expenses/save', $required + [ 'id' => 999999, 'version' => 1 ] ) === '404 crm_expenses_unknown id'
	&& ceUnique( array_map( static fn( mixed $id ): string => ceAnswer( $w3, $o3, 'crm-expenses/save', $required + [ 'id' => $id, 'version' => 1 ] ), [ 0, '0', 'abc', -1, 1.5, [ 1 ], '', '1; DROP TABLE entries', '12345678901' ] ) ) === [ '400 crm_expenses_id id' ] );
check( 'a change that names no version, or one that is none, is 400 crm_expenses_format with the field version', ceUnique( array_map( static fn( mixed $version ): string => ceAnswer( $w3, $o3, 'crm-expenses/save', $required + [ 'id' => $e['id'], 'version' => $version ] ), [ 0, '0', 'abc', -1, 1.5, [ 1 ], '', '1234567890' ] ) ) === [ '400 crm_expenses_format version' ]
	&& ceAnswer( $w3, $o3, 'crm-expenses/save', $required + [ 'id' => $e['id'] ] ) === '400 crm_expenses_format version' );
check( 'a change is checked as a new entry is: the post that is wrong in a field changes nothing', ceAnswer( $w3, $o3, 'crm-expenses/save', [ 'amount' => '1e3' ] + $required + [ 'id' => $e['id'], 'version' => 2 ] ) === '400 crm_expenses_amount amount' && ceAnswer( $w3, $o3, 'crm-expenses/save', [ 'category' => 'income' ] + $required + [ 'id' => $e['id'], 'version' => 2 ] ) === '400 crm_expenses_category category'
	&& ceAnswer( $w3, $o3, 'crm-expenses/save', [ 'subject' => null ] + $required + [ 'id' => $e['id'], 'version' => 2 ] ) === '400 crm_expenses_missing subject' && ceRows( $w3, 'SELECT version FROM entries WHERE id = '. $e['id'] ) === [ [ 'version' => 2 ] ] );
$cleared = ceBody( $w3, $o3, 'crm-expenses/save', $required + [ 'id' => $e['id'], 'version' => 2, 'party' => '', 'note' => '', 'division' => '', 'receipt_date' => '', 'foreign_service' => false ] )['entry'] ?? [];
check( 'a field that is sent empty is emptied: the name, the note, the division, the receipt day and the flag', ( $cleared['party'] ?? '*' ) === '' && ( $cleared['note'] ?? '*' ) === '' && ( $cleared['division'] ?? '*' ) === '' && ( $cleared['receipt_date'] ?? '*' ) === '' && ( $cleared['foreign_service'] ?? '*' ) === 0 && ( $cleared['version'] ?? 0 ) === 3 );
$retax = ceBody( $w3, $o3, 'crm-expenses/save', $required + [ 'id' => $e['id'], 'version' => 3, 'year' => '' ] )['entry'] ?? [];
check( 'a tax year that is sent empty is the year of the day of the payment', ( $retax['year'] ?? 0 ) === 2027 && ( $retax['number'] ?? '' ) === $e['number'] );
$kept = ceBody( $w3, $o3, 'crm-expenses/save', $required + [ 'id' => $e['id'], 'version' => 4, 'year' => 2028 ] )['entry'] ?? [];
$twice = ceBody( $w3, $o3, 'crm-expenses/save', [ 'paid_on' => '2027-03-06' ] + $required + [ 'id' => $e['id'], 'version' => 5 ] )['entry'] ?? [];
check( 'a tax year that is not sent is the one the entry has, as long as it is within a year of the day of the payment', ( $kept['year'] ?? 0 ) === 2028 && ( $twice['year'] ?? 0 ) === 2028 && ceAnswer( $w3, $o3, 'crm-expenses/save', [ 'paid_on' => '2026-03-06' ] + $required + [ 'id' => $e['id'], 'version' => 6 ] ) === '400 crm_expenses_year year' );

// The share: copied from the category when the entry is made and when the category changes, otherwise what the entry has
$s = ceMake( $w3, $o3, [ 'category' => 'other', 'subject' => 'Share' ] );
ceTry( $w3, 'UPDATE entries SET share = 50 WHERE id = '. $s['id'] );
$same = ceBody( $w3, $o3, 'crm-expenses/save', ceDraft( [ 'category' => 'other', 'subject' => 'Share, said twice' ] ) + [ 'id' => $s['id'], 'version' => 1 ] )['entry'] ?? [];
$moved = ceBody( $w3, $o3, 'crm-expenses/save', ceDraft( [ 'category' => 'hospitality', 'subject' => 'Share' ] ) + [ 'id' => $s['id'], 'version' => 2 ] )['entry'] ?? [];
$back = ceBody( $w3, $o3, 'crm-expenses/save', ceDraft( [ 'category' => 'other', 'subject' => 'Share' ] ) + [ 'id' => $s['id'], 'version' => 3 ] )['entry'] ?? [];
check( 'the share stays while the category stays, is the share of the new category where it changes, and is 100 for a category of 100', ( $same['share'] ?? 0 ) === 50 && ( $moved['share'] ?? 0 ) === 70 && ( $back['share'] ?? 0 ) === 100 );
$kindChange = ceBody( $w3, $o3, 'crm-expenses/save', ceDraft( [ 'kind' => 'income', 'category' => 'income', 'subject' => 'Income kind' ] ) + [ 'id' => $s['id'], 'version' => 4 ] )['entry'] ?? [];
check( 'the kind of an entry can change with its category, and the number stays', ( $kindChange['kind'] ?? '' ) === 'income' && ( $kindChange['number'] ?? '' ) === $s['number'] && ceAnswer( $w3, $o3, 'crm-expenses/save', ceDraft( [ 'kind' => 'expense', 'category' => 'income' ] ) + [ 'id' => $s['id'], 'version' => 5 ] ) === '400 crm_expenses_category category' );

// A division that was deleted: the key the entry has stays, one that is no division is refused
$d = ceMake( $w3, $o3, [ 'division' => 'alpha', 'subject' => 'Division' ] );
ceTry( $w3, 'UPDATE entries SET division = \'gone\' WHERE id = '. $d['id'] );
$gone = ceBody( $w3, $o3, 'crm-expenses/save', ceDraft( [ 'division' => 'gone', 'subject' => 'Division, changed' ] ) + [ 'id' => $d['id'], 'version' => 1 ] )['entry'] ?? [];
$omitted = ceBody( $w3, $o3, 'crm-expenses/save', ceDraft( [ 'subject' => 'Division, changed twice' ] ) + [ 'id' => $d['id'], 'version' => 2 ] )['entry'] ?? [];
check( 'an entry whose division was deleted keeps the key while the key is not changed - sent as it is or not sent - and a key that no division has is refused for an entry that is changed to it', ( $gone['division'] ?? '' ) === 'gone' && ( $omitted['division'] ?? '' ) === 'gone'
	&& ceAnswer( $w3, $o3, 'crm-expenses/save', ceDraft( [ 'division' => 'other-gone' ] ) + [ 'id' => $d['id'], 'version' => 3 ] ) === '400 crm_expenses_division division' && ceAnswer( $w3, $o3, 'crm-expenses/save', ceDraft( [ 'division' => 'alpha' ] ) + [ 'id' => $d['id'], 'version' => 3 ] ) === '200 -'
	&& ceAnswer( $w3, $o3, 'crm-expenses/save', ceDraft( [ 'division' => '' ] ) + [ 'id' => $d['id'], 'version' => 4 ] ) === '200 -' );
ceQuiet( 'no warning or notice of PHP was raised by the changes' );

echo "\nDeleting, cancelling and bringing back\n";

[ $w4, $S4 ] = ceWorld( 'delete' );
$o4 = $S4['books@example.org'];
$handover = static fn( int $year, string $at ): string => ceTry( $w4, 'INSERT INTO handovers ( year, at, by, entries, income, expenses ) VALUES ( '. $year. ', :at, \'books@example.org\', 1, 0, 0 )', [ 'at' => $at ] );
$gone = ceMake( $w4, $o4, [ 'subject' => 'Goes' ] );
$deleted = cePost( $w4, $o4, 'crm-expenses/delete', [ 'id' => $gone['id'], 'version' => 1 ] );
check( 'an entry of a year that was not handed over is deleted for good: the answer says deleted, and the row is gone', $deleted[0] === 200 && ( $deleted[1]['deleted'] ?? false ) === true && ( $deleted[1]['voided'] ?? false ) === false && ceRows( $w4, 'SELECT id FROM entries WHERE id = '. $gone['id'] ) === [] );
check( 'it is one line of the log with the number', array_values( array_filter( ceLog( $w4 ), static fn( string $line ): bool => str_contains( $line, 'Deleted entry '. $gone['number'] ) ) ) !== [] );
check( 'an entry that is not there is 404 crm_expenses_unknown, for a delete and for bringing back, and an id that is none is 400', ceAnswer( $w4, $o4, 'crm-expenses/delete', [ 'id' => $gone['id'], 'version' => 1 ] ) === '404 crm_expenses_unknown id' && ceAnswer( $w4, $o4, 'crm-expenses/restore', [ 'id' => $gone['id'], 'version' => 1 ] ) === '404 crm_expenses_unknown id'
	&& ceAnswer( $w4, $o4, 'crm-expenses/delete', [ 'id' => 'x', 'version' => 1 ] ) === '400 crm_expenses_id id' && ceAnswer( $w4, $o4, 'crm-expenses/restore', [ 'id' => 0, 'version' => 1 ] ) === '400 crm_expenses_id id' );
$e = ceMake( $w4, $o4, [ 'subject' => 'Stale' ] );
$stale = cePost( $w4, $o4, 'crm-expenses/delete', [ 'id' => $e['id'], 'version' => 7 ] );
check( 'a delete that names a version that is not the stored one is refused 409 crm_expenses_changed with the stored entry, and the entry stays; a delete that names no version is 400', $stale[0] === 409 && ( $stale[1]['code'] ?? '' ) === 'crm_expenses_changed' && ( $stale[1]['entry']['id'] ?? 0 ) === $e['id'] && count( ceRows( $w4, 'SELECT id FROM entries WHERE id = '. $e['id'] ) ) === 1
	&& ceAnswer( $w4, $o4, 'crm-expenses/delete', [ 'id' => $e['id'] ] ) === '400 crm_expenses_format version' );

// A handover of the year of the entry that came after the entry was made
$h = $handover( 2027, '2027-03-09T23:59:59Z' );
$early = ceMake( $w4, $o4, [ 'subject' => 'Before the handover of the day before' ] );
check( 'a handover that was made before the entry does not keep the entry: it is deleted for good', $h === '' && ( cePost( $w4, $o4, 'crm-expenses/delete', [ 'id' => $early['id'], 'version' => 1 ] )[1]['deleted'] ?? false ) === true );
$late = ceMake( $w4, $o4, [ 'subject' => 'After the handover' ] );
ceTry( $w4, 'DELETE FROM handovers' );
$handover( 2026, '2027-03-11T00:00:00Z' );
check( 'a handover of another year does not keep the entry: it is deleted for good', ( cePost( $w4, $o4, 'crm-expenses/delete', [ 'id' => $late['id'], 'version' => 1 ] )[1]['deleted'] ?? false ) === true );
$late = ceMake( $w4, $o4, [ 'subject' => 'After the handover' ] );
$handover( 2027, '2027-03-11T00:00:00Z' );
$voided = cePost( $w4, $o4, 'crm-expenses/delete', [ 'id' => $late['id'], 'version' => 1 ] );
check( 'a handover of the year of the entry that came after the entry keeps it: it is cancelled, with the version one more, and stays with all its fields', $voided[0] === 200 && ( $voided[1]['voided'] ?? false ) === true && ( $voided[1]['deleted'] ?? false ) === false && ( $voided[1]['entry']['state'] ?? '' ) === 'void'
	&& ( $voided[1]['entry']['version'] ?? 0 ) === 2 && ceRows( $w4, 'SELECT state, version, subject FROM entries WHERE id = '. $late['id'] ) === [ [ 'state' => 'void', 'version' => 2, 'subject' => 'After the handover' ] ] );
check( 'cancelling is one line of the log with the number', array_values( array_filter( ceLog( $w4 ), static fn( string $line ): bool => str_contains( $line, 'Cancelled expense entry '. $late['number'] ) ) ) !== [] );
check( 'a cancelled entry is neither cancelled a second time nor changed: 409 crm_expenses_void', ceAnswer( $w4, $o4, 'crm-expenses/delete', [ 'id' => $late['id'], 'version' => 2 ] ) === '409 crm_expenses_void' && ceAnswer( $w4, $o4, 'crm-expenses/save', ceDraft() + [ 'id' => $late['id'], 'version' => 2 ] ) === '409 crm_expenses_void' );
$equal = ceMake( $w4, $o4, [ 'subject' => 'Handed over in the same second' ] );
ceTry( $w4, 'DELETE FROM handovers' );
$handover( 2027, (string) $equal['created'] );
check( 'a handover made at the very time the entry was made keeps it: it is cancelled', ( cePost( $w4, $o4, 'crm-expenses/delete', [ 'id' => $equal['id'], 'version' => 1 ] )[1]['voided'] ?? false ) === true );
ceTry( $w4, 'DELETE FROM handovers' );
$handover( 2027, '2027-03-11T00:00:00Z' );
check( 'the year of the handover is the tax year of the entry: an entry of the year 2028 made after a handover of 2027 is deleted for good', ( static function() use ( $w4, $o4 ): bool {

	$entry = ceMake( $w4, $o4, [ 'year' => 2028, 'subject' => 'Year after' ] );

	return ( cePost( $w4, $o4, 'crm-expenses/delete', [ 'id' => $entry['id'], 'version' => 1 ] )[1]['deleted'] ?? false ) === true;
} )() );
$back = cePost( $w4, $o4, 'crm-expenses/restore', [ 'id' => $late['id'], 'version' => 2 ] );
check( 'a cancelled entry is brought back: it is active, with the version one more', $back[0] === 200 && ( $back[1]['entry']['state'] ?? '' ) === 'active' && ( $back[1]['entry']['version'] ?? 0 ) === 3 && ( $back[1]['entry']['number'] ?? '' ) === $late['number'] );
check( 'bringing back is one line of the log with the number', array_values( array_filter( ceLog( $w4 ), static fn( string $line ): bool => str_contains( $line, 'Restored expense entry '. $late['number'] ) ) ) !== [] );
check( 'an entry that is not cancelled is not brought back: 409 crm_expenses_active, and a version that is not the stored one is 409 crm_expenses_changed with the stored entry', ceAnswer( $w4, $o4, 'crm-expenses/restore', [ 'id' => $late['id'], 'version' => 3 ] ) === '409 crm_expenses_active'
	&& ceAnswer( $w4, $o4, 'crm-expenses/restore', [ 'id' => $late['id'], 'version' => 2 ] ) === '409 crm_expenses_changed' && ceAnswer( $w4, $o4, 'crm-expenses/restore', [ 'id' => $late['id'] ] ) === '400 crm_expenses_format version' );
check( 'an entry that was brought back can be changed', ceAnswer( $w4, $o4, 'crm-expenses/save', ceDraft( [ 'subject' => 'Back' ] ) + [ 'id' => $late['id'], 'version' => 3 ] ) === '200 -' );

// An entry with files: a row of entry_files is made by hand in this patch
$files = ceMake( $w4, $o4, [ 'subject' => 'With a file' ] );
ceTry( $w4, 'DELETE FROM handovers' );
ceInsert( $w4, 'entry_files', [ 'entry_id' => $files['id'], 'path' => 'receipts/2027/x.pdf', 'sha256' => str_repeat( 'a', 64 ), 'bytes' => 10, 'type' => 'pdf', 'name' => 'x.pdf', 'created' => '2027-03-10T10:00:00Z' ] );
$refusal = cePost( $w4, $o4, 'crm-expenses/delete', [ 'id' => $files['id'], 'version' => 1 ] );
check( 'an entry with files is not deleted for good: 409 crm_expenses_files - no 500 - and the entry and its file stay', $refusal[0] === 409 && ( $refusal[1]['code'] ?? '' ) === 'crm_expenses_files' && count( ceRows( $w4, 'SELECT id FROM entries WHERE id = '. $files['id'] ) ) === 1 && count( ceRows( $w4, 'SELECT id FROM entry_files WHERE entry_id = '. $files['id'] ) ) === 1 );
$handover( 2027, '2027-03-11T00:00:00Z' );
$kept = cePost( $w4, $o4, 'crm-expenses/delete', [ 'id' => $files['id'], 'version' => 1 ] );
check( 'after a handover an entry with files is cancelled, and the files stay with it', ( $kept[1]['voided'] ?? false ) === true && count( ceRows( $w4, 'SELECT id FROM entry_files WHERE entry_id = '. $files['id'] ) ) === 1 );
ceQuiet( 'no warning or notice of PHP was raised by the deletions' );

echo "\nA copy\n";

[ $w5, $S5 ] = ceWorld( 'copy' );
$o5 = $S5['books@example.org'];
ceAnswer( $w5, $S5['admin@example.org'], 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Alpha', 'order' => 10 ] ] );
$source = ceMake( $w5, $o5, [ 'category' => 'hospitality', 'party' => 'Café Ö', 'subject' => 'Lunch', 'reference' => 'RE-7', 'receipt_date' => '2027-01-14', 'paid_on' => '2027-01-15', 'year' => 2026, 'note' => 'N', 'foreign_service' => 1, 'division' => 'alpha', 'amount' => '-10,01' ] );
$mark = ceMark();
$copy = cePost( $w5, $o5, 'crm-expenses/duplicate', [ 'id' => $source['id'], 'mark' => $mark ] );
$c = $copy[1]['entry'] ?? [];
check( 'a copy is a new entry with a number of its own, paid today, in the tax year of today, with no receipt day and no reference, active, at version 1', $copy[0] === 200 && ( $c['id'] ?? 0 ) !== $source['id'] && ( $c['number'] ?? '' ) === 'B2027-0001' && ( $c['paid_on'] ?? '' ) === CE_DAY && ( $c['year'] ?? 0 ) === 2027 && ( $c['receipt_date'] ?? '*' ) === ''
	&& ( $c['reference'] ?? '*' ) === '' && ( $c['state'] ?? '' ) === 'active' && ( $c['version'] ?? 0 ) === 1 && ( $copy[1]['created'] ?? false ) === true );
check( 'and the rest is what the entry had: the kind, the amount, the category, the name, the subject, the note, the flag and the division, with the share of the category', ( $c['kind'] ?? '' ) === 'expense' && ( $c['amount'] ?? 0 ) === -1001 && ( $c['category'] ?? '' ) === 'hospitality' && ( $c['party'] ?? '' ) === 'Café Ö' && ( $c['subject'] ?? '' ) === 'Lunch' && ( $c['note'] ?? '' ) === 'N'
	&& ( $c['foreign_service'] ?? 0 ) === 1 && ( $c['division'] ?? '' ) === 'alpha' && ( $c['share'] ?? 0 ) === 70 );
check( 'the copy is one line of the log with its number and the number it was made from', array_values( array_filter( ceLog( $w5 ), static fn( string $line ): bool => str_contains( $line, 'entry '. ( $c['number'] ?? '?' ) ) && str_contains( $line, $source['number'] ) ) ) !== [] );
$replay = cePost( $w5, $o5, 'crm-expenses/duplicate', [ 'id' => $source['id'], 'mark' => $mark ] );
check( 'a copy that is sent twice is one copy: the second answer is the first, marked replayed, and no row and no number is made', ( $replay[1]['entry']['id'] ?? 0 ) === ( $c['id'] ?? -1 ) && ( $replay[1]['replayed'] ?? false ) === true && ( $replay[1]['created'] ?? true ) === false && count( ceAll( $w5 ) ) === 2 && ceNext( $w5, 2027 ) === 2 );
ceTry( $w5, 'UPDATE entries SET share = 50, state = \'void\', division = \'gone\' WHERE id = '. $source['id'] );
$second = cePost( $w5, $o5, 'crm-expenses/duplicate', [ 'id' => $source['id'], 'mark' => ceMark() ] );
check( 'a cancelled entry is copied as well: the copy is active, has the share of the category and no division where the division is gone', $second[0] === 200 && ( $second[1]['entry']['state'] ?? '' ) === 'active' && ( $second[1]['entry']['share'] ?? 0 ) === 70 && ( $second[1]['entry']['division'] ?? '*' ) === '' && ( $second[1]['entry']['number'] ?? '' ) === 'B2027-0002' );
check( 'an entry that is not there is 404 crm_expenses_unknown, an id that is none is 400, a mark that has no form is 400 crm_expenses_format', ceAnswer( $w5, $o5, 'crm-expenses/duplicate', [ 'id' => 99999, 'mark' => ceMark() ] ) === '404 crm_expenses_unknown id' && ceAnswer( $w5, $o5, 'crm-expenses/duplicate', [ 'id' => 'x', 'mark' => ceMark() ] ) === '400 crm_expenses_id id'
	&& ceAnswer( $w5, $o5, 'crm-expenses/duplicate', [ 'id' => $source['id'] ] ) === '400 crm_expenses_format mark' && ceAnswer( $w5, $o5, 'crm-expenses/duplicate', [ 'id' => $source['id'], 'mark' => 'abc' ] ) === '400 crm_expenses_format mark' && count( ceAll( $w5 ) ) === 3 );
ceQuiet( 'no warning or notice of PHP was raised by the copies' );

echo "\nThe suggestions\n";

[ $w6, $S6 ] = ceWorld( 'suggest' );
$o6 = $S6['books@example.org'];
ceAnswer( $w6, $S6['admin@example.org'], 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Alpha', 'order' => 10 ] ] );
ceMake( $w6, $o6, [ 'party' => 'Bäckerei Müller', 'subject' => 'Rolls', 'category' => 'supplies' ] );
ceMake( $w6, $o6, [ 'party' => 'bäckerei müller', 'subject' => 'Cake', 'category' => 'goods', 'division' => 'alpha' ] );
ceMake( $w6, $o6, [ 'party' => 'Landlord', 'subject' => 'Rent in', 'kind' => 'income', 'category' => 'income', 'division' => 'alpha' ] );

for( $i = 1; $i <= 10; $i++ )
	ceMake( $w6, $o6, [ 'party' => sprintf( 'Zeta %02d', $i ), 'subject' => 'Z' ] );

ceMake( $w6, $o6, [ 'party' => 'Ärztehaus Öl', 'subject' => 'Umlauts', 'category' => 'advice' ] );
ceMake( $w6, $o6, [ 'party' => 'Alpha Zeta', 'subject' => 'Contains the text' ] );
$suggest = static fn( mixed $party ): array => ceBody( $w6, $o6, 'crm-expenses/suggest', [ 'party' => $party ] );
$m = $suggest( 'BÄCKEREI MÜLLER' );
check( 'a name is found without the case of its letters, umlauts included: the category, the subject, the division and the kind of the entry made last with that name', ( $m['match'] ?? [] ) === [ 'category' => 'goods', 'subject' => 'Cake', 'division' => 'alpha', 'kind' => 'expense' ] && ( $m['names'] ?? [] ) === [ 'bäckerei müller' ] );
check( 'a capital umlaut of the stored name is found by its small one: the case of a letter is the case of the mbstring, not of ASCII', ( $suggest( 'ärztehaus öl' )['match']['category'] ?? '' ) === 'advice' && ( $suggest( 'ÄRZTE' )['names'] ?? [] ) === [ 'Ärztehaus Öl' ] );
check( 'the kind and the division of an income come with it', ( $suggest( 'landlord' )['match'] ?? [] ) === [ 'category' => 'income', 'subject' => 'Rent in', 'division' => 'alpha', 'kind' => 'income' ] );
$names = $suggest( ' zeta ' )['names'] ?? [];
check( 'at most 8 names that begin with the text are given, the one used last first, each once; the text is cut by trim()', count( $names ) === 8 && $names[0] === 'Zeta 10' && $names[7] === 'Zeta 03' && in_array( 'Alpha Zeta', $names, true ) === false && array_key_exists( 'match', $suggest( ' zeta ' ) ) === true && $suggest( ' zeta ' )['match'] === null );
check( 'a text that is empty or blanks is no question: the answer is empty', $suggest( '' ) === [ 'match' => null, 'names' => [] ] && $suggest( "  \t " ) === [ 'match' => null, 'names' => [] ] && $suggest( str_repeat( 'a', 121 ) ) === [ 'match' => null, 'names' => [] ] );
check( 'a text with SQL in it, a % and a _ are text: no name begins so, the tables are there and nothing was dropped', ceUnique( array_map( static fn( string $text ): string => (string) json_encode( $suggest( $text ) ), [ "x' OR '1'='1", "'; DROP TABLE entries; --", '%', '_', '%%', 'Z_ta' ] ) ) === [ '{"match":null,"names":[]}' ] && count( ceAll( $w6 ) ) === 15 );
check( 'a name that is no text is 400 crm_expenses_format', ceAnswer( $w6, $o6, 'crm-expenses/suggest', [ 'party' => [ 'a' ] ] ) === '400 crm_expenses_format party' && ceAnswer( $w6, $o6, 'crm-expenses/suggest', [ 'party' => 12 ] ) === '400 crm_expenses_format party' );
check( 'a name that no entry of the package has is not found: nothing of another place is read', $suggest( 'Nobody' ) === [ 'match' => null, 'names' => [] ] );
ceQuiet( 'no warning or notice of PHP was raised by the suggestions' );

echo "\nThe list and its sums\n";

[ $w7, $S7 ] = ceWorld( 'list' );
$o7 = $S7['books@example.org'];
ceAnswer( $w7, $S7['admin@example.org'], 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Alpha', 'order' => 10 ] ] );
$made = [];

foreach( [
	'goods' => [ 'category' => 'goods', 'amount' => '100', 'paid_on' => '2027-03-01', 'party' => 'Alpha GmbH', 'subject' => 'Waren', 'reference' => 'RE-1' ],
	'refund' => [ 'category' => 'hospitality', 'amount' => '-10,01', 'paid_on' => '2027-03-02', 'party' => 'Ärztehaus', 'subject' => 'Äpfel' ],
	'meal' => [ 'category' => 'hospitality', 'amount' => '10,01', 'paid_on' => '2027-03-02', 'party' => 'äpfel hof', 'subject' => 'Essen', 'division' => 'alpha' ],
	'five1' => [ 'category' => 'hospitality', 'amount' => '0,05', 'paid_on' => '2027-03-03', 'subject' => '100% Rabatt' ],
	'five2' => [ 'category' => 'hospitality', 'amount' => '0,05', 'paid_on' => '2027-03-03', 'subject' => 'a_b' ],
	'five3' => [ 'category' => 'hospitality', 'amount' => '0,05', 'paid_on' => '2027-03-03', 'subject' => 'Plain' ],
	'asset' => [ 'category' => 'assets', 'amount' => '5000', 'paid_on' => '2027-03-04', 'subject' => 'Laptop' ],
	'income' => [ 'kind' => 'income', 'category' => 'income', 'amount' => '300', 'paid_on' => '2027-03-05', 'subject' => 'Sale', 'division' => 'alpha' ],
	'refundIn' => [ 'kind' => 'income', 'category' => 'vat-refund', 'amount' => '-10', 'paid_on' => '2027-03-05', 'subject' => 'Back' ],
	'void' => [ 'category' => 'other', 'amount' => '999,99', 'paid_on' => '2027-03-06', 'subject' => 'Cancelled' ],
	'next' => [ 'category' => 'other', 'amount' => '7', 'paid_on' => '2027-03-07', 'year' => 2028, 'subject' => 'Next year' ],
] as $name => $over )
	$made[$name] = ceMake( $w7, $o7, $over );

ceTry( $w7, 'INSERT INTO handovers ( year, at, by, entries, income, expenses ) VALUES ( 2027, \'2027-03-11T00:00:00Z\', \'x\', 0, 0, 0 )' );
ceBody( $w7, $o7, 'crm-expenses/delete', [ 'id' => $made['void']['id'], 'version' => 1 ] );
$list = ceBody( $w7, $o7, 'crm-expenses/list', [ 'year' => 2027 ] );
$rows = (array) ( $list['rows'] ?? [] );
check( 'the list of a year has the entries of that year and no other, with the fields the page shows - and no field more', count( $rows ) === 10 && array_keys( $rows[0] ?? [] ) === [ 'id', 'number', 'kind', 'paid_on', 'year', 'amount', 'category', 'share', 'party', 'subject', 'division', 'state', 'version' ] && array_diff( array_column( $rows, 'subject' ), [ 'Next year' ] ) === array_column( $rows, 'subject' ) );
check( 'the list is by the day of the payment, the newest first, and the newest entry first within a day', array_column( $rows, 'id' ) === array_column( ceRows( $w7, 'SELECT id FROM entries WHERE year = 2027 ORDER BY paid_on DESC, id DESC' ), 'id' ) );
// 10000 - 701 + 701 + 4 + 4 + 4: each entry is rounded and then added (three entries of 5 cents at 70 percent are 12 and not the 11 of their sum)
check( 'the sums are the active entries that count, each entry with its share rounded half away from zero and then added: a refund takes away, the acquisition of assets and the cancelled entry count for nothing', ( $list['sums'] ?? [] ) === [ 'expenses' => 10012, 'income' => 29000, 'count' => 10 ] );
$sums = static fn( array $filter ): array => ceBody( $w7, $o7, 'crm-expenses/list', [ 'year' => 2027 ] + $filter );
check( 'the sums are of the entries that were filtered: by kind, by category, by state, by division', ( $sums( [ 'kind' => 'income' ] )['sums'] ?? [] ) === [ 'expenses' => 0, 'income' => 29000, 'count' => 2 ] && ( $sums( [ 'kind' => 'expense' ] )['sums'] ?? [] ) === [ 'expenses' => 10012, 'income' => 0, 'count' => 8 ]
	&& ( $sums( [ 'category' => 'hospitality' ] )['sums'] ?? [] ) === [ 'expenses' => 12, 'income' => 0, 'count' => 5 ] && ( $sums( [ 'state' => 'void' ] )['sums'] ?? [] ) === [ 'expenses' => 0, 'income' => 0, 'count' => 1 ] && ( $sums( [ 'state' => 'active' ] )['sums'] ?? [] )['count'] === 9
	&& ( $sums( [ 'division' => 'alpha' ] )['sums'] ?? [] ) === [ 'expenses' => 701, 'income' => 30000, 'count' => 2 ] && ( $sums( [ 'category' => 'assets' ] )['sums'] ?? [] ) === [ 'expenses' => 0, 'income' => 0, 'count' => 1 ] );
check( 'a division of "" is the entries with none, and no division in the post is all of them', count( (array) ( $sums( [ 'division' => '' ] )['rows'] ?? [] ) ) === 8 && count( (array) ( $sums( [] )['rows'] ?? [] ) ) === 10 && count( (array) ( $sums( [ 'division' => 'beta' ] )['rows'] ?? [ 1 ] ) ) === 0 );
check( 'another year is another list: its entries and its sums', ( ceBody( $w7, $o7, 'crm-expenses/list', [ 'year' => 2028 ] )['sums'] ?? [] ) === [ 'expenses' => 700, 'income' => 0, 'count' => 1 ] && ( ceBody( $w7, $o7, 'crm-expenses/list', [ 'year' => '2029' ] ) ) === [ 'rows' => [], 'sums' => [ 'expenses' => 0, 'income' => 0, 'count' => 0 ] ] );
check( 'the one function that counts is Entries::sums(): the sums of the list are what it says of the rows - and a row of a category that is none counts for nothing', $list['sums'] === \Nino\Modules\CrmExpenses\Entries::sums( $rows )
	&& \Nino\Modules\CrmExpenses\Entries::sums( [ [ 'kind' => 'expense', 'amount' => 100, 'share' => 100, 'category' => 'nonsense', 'state' => 'active' ], [ 'kind' => 'expense', 'amount' => -1001, 'share' => 70, 'category' => 'hospitality', 'state' => 'active' ] ] ) === [ 'expenses' => -701, 'income' => 0, 'count' => 2 ] );

$found = static fn( string $q ): array => array_column( (array) ( $sums( [ 'q' => $q ] )['rows'] ?? [] ), 'subject' );
check( 'the search finds a text in the name, the subject, the reference and the number, without the case of the letters - also of an umlaut', $found( 'ÄPFEL' ) === [ 'Essen', 'Äpfel' ] && $found( 'alpha gmbh' ) === [ 'Waren' ] && $found( 'rE-1' ) === [ 'Waren' ] && $found( $made['goods']['number'] ) === [ 'Waren' ] && $found( 'ärztehaus' ) === [ 'Äpfel' ] );
check( 'a % and a _ in the search are signs of the text and no wildcards', $found( '%' ) === [ '100% Rabatt' ] && $found( '_' ) === [ 'a_b' ] && $found( '100%' ) === [ '100% Rabatt' ] && $found( 'a_' ) === [ 'a_b' ] );
check( 'SQL in the search is text: nothing is found, nothing is dropped and the answer is 200', $found( "x' OR '1'='1" ) === [] && $found( "'; DROP TABLE entries; --" ) === [] && count( ceAll( $w7 ) ) === 11 );
check( 'a search of blanks is no search: all the entries of the year', count( (array) ( $sums( [ 'q' => '   ' ] )['rows'] ?? [] ) ) === 10 && ( $sums( [ 'q' => 'äpfel', 'kind' => 'income' ] )['rows'] ?? [ 1 ] ) === [] );
$badFilters = [ 'no year' => [ [], '400 crm_expenses_year year' ], 'a year that is a word' => [ [ 'year' => 'abc' ], '400 crm_expenses_year year' ], 'the year 1999' => [ [ 'year' => 1999 ], '400 crm_expenses_year year' ], 'the year 2101' => [ [ 'year' => 2101 ], '400 crm_expenses_year year' ],
	'a year that is a list' => [ [ 'year' => [ 2027 ] ], '400 crm_expenses_year year' ], 'a year that is a decimal' => [ [ 'year' => '2027.5' ], '400 crm_expenses_year year' ], 'a year that is true' => [ [ 'year' => true ], '400 crm_expenses_year year' ], 'a year with SQL' => [ [ 'year' => '2027 OR 1=1' ], '400 crm_expenses_year year' ],
	'a kind that is empty' => [ [ 'year' => 2027, 'kind' => '' ], '400 crm_expenses_filter kind' ], 'a kind that is none' => [ [ 'year' => 2027, 'kind' => 'refund' ], '400 crm_expenses_filter kind' ], 'a category that is none' => [ [ 'year' => 2027, 'category' => 'nonsense' ], '400 crm_expenses_filter category' ],
	'a category that is empty' => [ [ 'year' => 2027, 'category' => '' ], '400 crm_expenses_filter category' ], 'a state that is none' => [ [ 'year' => 2027, 'state' => 'deleted' ], '400 crm_expenses_filter state' ], 'a state that is empty' => [ [ 'year' => 2027, 'state' => '' ], '400 crm_expenses_filter state' ],
	'a state that is a list' => [ [ 'year' => 2027, 'state' => [ 'void' ] ], '400 crm_expenses_filter state' ], 'a division that is a number' => [ [ 'year' => 2027, 'division' => 5 ], '400 crm_expenses_filter division' ], 'a division that is null' => [ [ 'year' => 2027, 'division' => null ], '400 crm_expenses_filter division' ],
	'a search that is a list' => [ [ 'year' => 2027, 'q' => [ 'a' ] ], '400 crm_expenses_filter q' ], 'a search that is null' => [ [ 'year' => 2027, 'q' => null ], '400 crm_expenses_filter q' ], 'a search of 201 characters' => [ [ 'year' => 2027, 'q' => str_repeat( 'a', 201 ) ], '400 crm_expenses_filter q' ] ];
$wrong = [];

foreach( $badFilters as $why => [ $filter, $expected ] )
	if( ceAnswer( $w7, $o7, 'crm-expenses/list', $filter ) !== $expected )
		$wrong[$why] = ceAnswer( $w7, $o7, 'crm-expenses/list', $filter );

check( 'a filter that is none is refused with the code and the field, and an empty choice is no "all"', $wrong === [] );

if( $wrong !== [] )
	echo '        '. json_encode( $wrong ). "\n";

$got = ceBody( $w7, $o7, 'crm-expenses/get', [ 'id' => $made['meal']['id'] ] );
check( 'one entry is got by its id with all its fields and its version, and an entry that is not there is 404', ( $got['entry'] ?? [] ) === $made['meal'] && ceAnswer( $w7, $o7, 'crm-expenses/get', [ 'id' => 99999 ] ) === '404 crm_expenses_unknown id' && ceAnswer( $w7, $o7, 'crm-expenses/get', [ 'id' => '1 OR 1=1' ] ) === '400 crm_expenses_id id' && ceAnswer( $w7, $o7, 'crm-expenses/get', [] ) === '400 crm_expenses_id id' );
ceQuiet( 'no warning or notice of PHP was raised by the list' );

echo "\n10000 entries in a year\n";

[ $w8, $S8 ] = ceWorld( 'big' );
$o8 = $S8['books@example.org'];
$a8 = ceRequest( $w8 );
$expected = [ 'expense' => 0, 'income' => 0 ];
\Nino\Modules\Crm\Db::transaction( $a8, static function( \PDO $pdo ) use ( &$expected ): void {

	$insert = $pdo->prepare( 'INSERT INTO entries ( kind, number, paid_on, year, amount, category, share, party, subject, reference, created, updated ) VALUES ( :kind, :number, :paid_on, 2027, :amount, :category, :share, :party, :subject, :reference, \'2027-03-10T10:00:00Z\', \'2027-03-10T10:00:00Z\' )' );

	for( $i = 1; $i <= 10000; $i++ ) {

		$kind = $i % 5 === 0 ? 'income' : 'expense';
		$hospitality = $i % 3 === 0 && $kind === 'expense';
		$amount = 100 + ( $i * 37 ) % 9973;
		$insert->execute( [ 'kind' => $kind, 'number' => sprintf( 'B2027-%04d', $i ), 'paid_on' => sprintf( '2027-%02d-%02d', 1 + $i % 3, 1 + $i % 9 ), 'amount' => $kind === 'income' ? $amount : $amount, 'category' => $kind === 'income' ? 'income' : ( $hospitality === true ? 'hospitality' : 'other' ),
			'share' => $hospitality === true ? 70 : 100, 'party' => 'Party '. ( $i % 50 ), 'subject' => 'Subject '. $i, 'reference' => 'R'. $i ] );
		$expected[$kind] += $hospitality === true ? intdiv( $amount * 70 + 50, 100 ) : $amount;
	}
} );
\Nino\Modules\Crm\Db::close( $a8 );
$began = microtime( true );
[ $status, $body ] = cePost( $w8, $o8, 'crm-expenses/list', [ 'year' => 2027 ] );
$listTime = microtime( true ) - $began;
$began = microtime( true );
[ $statusQ, $bodyQ ] = cePost( $w8, $o8, 'crm-expenses/list', [ 'year' => 2027, 'q' => 'SUBJECT 99', 'kind' => 'expense' ] );
$searchTime = microtime( true ) - $began;
$began = microtime( true );
cePost( $w8, $o8, 'crm-expenses/list', [ 'year' => 2028 ] );
$emptyTime = microtime( true ) - $began;
echo sprintf( "        10000 entries: the list of the year %.2f s, with a search %.2f s, a year that has none %.2f s (the request, the modules and the answer as json)\n", $listTime, $searchTime, $emptyTime );
check( 'a list of 10000 entries is answered whole, with the sums of the 10000 as the suite counts them on its own', $status === 200 && count( $body['rows'] ?? [] ) === 10000 && ( $body['sums'] ?? [] ) === [ 'expenses' => $expected['expense'], 'income' => $expected['income'], 'count' => 10000 ] );
check( 'and a search over 10000 entries finds what contains the text, in PHP', $statusQ === 200 && count( $bodyQ['rows'] ?? [] ) === count( array_filter( range( 1, 10000 ), static fn( int $i ): bool => $i % 5 !== 0 && str_contains( 'subject '. $i, 'subject 99' ) ) ) );

echo "\nThe test phase\n";

[ $w9, $S9 ] = ceWorld( 'wipe' );
$o9 = $S9['books@example.org'];
$wipeWord = (string) ( ( include $catalogue. '/Crm/text/de_DE.php' )['[[/_admin/crm/wipe/word]]'] ?? '' );
$x = ceMake( $w9, $o9, [ 'subject' => 'Wipe 1' ] );
ceMake( $w9, $o9, [ 'subject' => 'Wipe 2' ] );
ceMake( $w9, $o9, [ 'subject' => 'Wipe 3', 'year' => 2028 ] );
ceInsert( $w9, 'entry_files', [ 'entry_id' => $x['id'], 'path' => 'receipts/2027/w.pdf', 'sha256' => str_repeat( 'b', 64 ), 'bytes' => 3, 'type' => 'pdf', 'name' => 'w.pdf', 'created' => '2027-03-10T10:00:00Z' ] );
ceInsert( $w9, 'handovers', [ 'year' => 2027, 'at' => '2027-03-11T00:00:00Z', 'by' => 'x', 'entries' => 2, 'income' => 0, 'expenses' => 0 ] );
$kept = [ ceAll( $w9 ), ceRows( $w9, 'SELECT * FROM entry_files' ), ceRows( $w9, 'SELECT * FROM handovers' ) ];
check( 'an account with the permission of the CRM and none of the package does not empty the test phase: nothing is deleted', ceAnswer( $w9, $S9['crm@example.org'], 'crm/wipe', [ 'confirm' => $wipeWord ] ) === '403 crm_wipe_perm' && [ ceAll( $w9 ), ceRows( $w9, 'SELECT * FROM entry_files' ), ceRows( $w9, 'SELECT * FROM handovers' ) ] === $kept );
check( 'an account with the permission of the CRM and of the Elements panel and none of the package does not empty the test phase either: 403 crm_wipe_perm, and the entries, the files and the handovers stay', ceAnswer( $w9, $S9['elements@example.org'], 'crm/wipe', [ 'confirm' => $wipeWord ] ) === '403 crm_wipe_perm'
	&& [ ceAll( $w9 ), ceRows( $w9, 'SELECT * FROM entry_files' ), ceRows( $w9, 'SELECT * FROM handovers' ) ] === $kept );
ceTry( $w9, 'INSERT INTO settings ( key, value ) VALUES ( \'wiping.run\', \'{}\' )' );
check( 'while a run of the test phase is open nothing is made, changed, deleted or brought back, or copied: 409 crm_wipe_unfinished, and nothing is written', ceUnique( [ ceSave( $w9, $o9 ), ceAnswer( $w9, $o9, 'crm-expenses/save', ceDraft() + [ 'id' => $x['id'], 'version' => 1 ] ), ceAnswer( $w9, $o9, 'crm-expenses/delete', [ 'id' => $x['id'], 'version' => 1 ] ),
	ceAnswer( $w9, $o9, 'crm-expenses/restore', [ 'id' => $x['id'], 'version' => 1 ] ), ceAnswer( $w9, $o9, 'crm-expenses/duplicate', [ 'id' => $x['id'], 'mark' => ceMark() ] ) ] ) === [ '409 crm_wipe_unfinished' ] && ceAll( $w9 ) === $kept[0] );
ceTry( $w9, 'DELETE FROM settings WHERE key = \'wiping.run\'' );
[ $status, $body ] = cePost( $w9, $S9['admin@example.org'], 'crm/wipe', [ 'confirm' => $wipeWord ] );
check( 'the test phase deletes the files, the entries and the handovers, and counts the entries in the answer', trim( $wipeWord ) !== '' && $status === 200 && ( $body['expenses'] ?? -1 ) === 3 && ceAll( $w9 ) === [] && ceRows( $w9, 'SELECT * FROM entry_files' ) === [] && ceRows( $w9, 'SELECT * FROM handovers' ) === [] );
check( 'the counter of the numbers starts at 1: the first entry after the test phase is B2027-0001', ceMake( $w9, $o9, [ 'subject' => 'After' ] )['number'] === 'B2027-0001' );
check( 'a run after that finds none to count but the one entry that was made after the first run', ( ceBody( $w9, $S9['admin@example.org'], 'crm/wipe', [ 'confirm' => $wipeWord ] )['expenses'] ?? -1 ) === 1 && ceAll( $w9 ) === [] );
ceQuiet( 'no warning or notice of PHP was raised by the test phase' );

echo "\nThe divisions\n";

[ $w10, $S10 ] = ceWorld( 'divisions' );
$o10 = $S10['books@example.org'];
$ad10 = $S10['admin@example.org'];
ceAnswer( $w10, $ad10, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Alpha', 'order' => 10 ] ] );
ceAnswer( $w10, $ad10, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'beta', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Beta', 'order' => 20 ] ] );
$in = ceMake( $w10, $o10, [ 'division' => 'alpha', 'subject' => 'Holds alpha' ] );
$drop = static fn( string $key ): string => ceAnswer( $w10, $ad10, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => $key, 'locale' => 'de_DE' ] );
$held = $drop( 'alpha' );
check( 'a division that an entry names cannot be deleted: the answer is a refusal, and the division is still there', $held !== '200 -' && ( static function() use ( $w10 ): bool { $a = ceRequest( $w10 ); return \Nino\Modules\Crm\Divisions::known( $a, 'alpha' ); } )() === true );
$hold = ( static function() use ( $w10 ): array {

	$a = ceRequest( $w10 );

	return \Nino\Modules\Crm\Divisions::holds( $a, 'alpha' );
} )();
check( 'the hold of the package names the number of the entries that carry the division, with a sentence and a name of the package; and a division no entry carries has no hold of the package', count( $hold ) === 1 && $hold[0]['key'] === 'crm-expenses' && $hold[0]['count'] === 1 && $hold[0]['why'] !== '' && $hold[0]['names'] !== '' && str_starts_with( $hold[0]['why'], 'division-hold' ) === false
	&& ( static function() use ( $w10 ): array { $a = ceRequest( $w10 ); return \Nino\Modules\Crm\Divisions::holds( $a, 'beta' ); } )() === [] );
ceTry( $w10, 'INSERT INTO handovers ( year, at, by, entries, income, expenses ) VALUES ( 2027, \'2027-03-11T00:00:00Z\', \'x\', 0, 0, 0 )' );
ceBody( $w10, $o10, 'crm-expenses/delete', [ 'id' => $in['id'], 'version' => 1 ] );
$onlyVoid = $drop( 'alpha' );
check( 'a cancelled entry holds the division as well: the only entry that names it is cancelled and the division is not deleted', ceRows( $w10, 'SELECT state FROM entries WHERE division = \'alpha\' ORDER BY id' ) === [ [ 'state' => 'void' ] ] && $onlyVoid !== '200 -' );
check( 'a division that no entry carries is deleted', $drop( 'beta' ) === '200 -' );
ceTry( $w10, 'DELETE FROM entries' );
check( 'and so is the division of the entries that were deleted', $drop( 'alpha' ) === '200 -' );
ceQuiet( 'no warning or notice of PHP was raised by the divisions' );

echo "\nTwo processes: the same save, the same change\n";

[ $w11, $S11 ] = ceWorld( 'race' );
$o11 = $S11['books@example.org'];
$a11 = $S11['admin@example.org'];
$hold = static function( string $signals, array $pids ): void {

	$until = microtime( true ) + 30;

	while( is_file( $signals. '/held' ) === false && microtime( true ) < $until )
		usleep( 500 );

	while( glob( $signals. '/started-*' ) === [] && microtime( true ) < $until )
		usleep( 500 );

	// The second process: asleep, and no tick of CPU in a tenth of a second - which is where a process is that waits for the lock
	$state = static function() use ( $pids ): string {

		$stat = (string) @file_get_contents( '/proc/'. $pids[1]. '/stat' );
		$fields = explode( ' ', substr( $stat, (int) strrpos( $stat, ')' ) + 2 ) );

		return $fields[0]. ':'. $fields[11]. ':'. $fields[12];
	};
	$quiet = 0;
	$last = '';

	while( $quiet < 20 && microtime( true ) < $until ) {

		usleep( 5000 );
		$seen = $state();
		$quiet = $seen === $last && str_starts_with( $seen, 'S:' ) === true ? $quiet + 1 : 0;
		$last = $seen;
	}

	touch( $signals. '/release' );
};
$rounds = [];

for( $round = 1; $round <= 3; $round++ ) {

	$mark = ceMark();
	$post = [ 'crm-expenses/save', ceDraft( [ 'subject' => "Race $round" ] ) + [ 'mark' => $mark ] ];
	$answers = ceRace( $features, $w11, [ [ $o11, [ $post ], [ 'hold' => 'insert' ] ], [ $o11, [ $post ], [ 'afterHeld' => true ] ] ], $hold );
	$rounds[$round] = [ $answers[0][0][0] ?? 0, $answers[0][0][3] ?? null, $answers[0][0][5] ?? '', $answers[1][0][0] ?? 0, $answers[1][0][2] ?? null, $answers[1][0][5] ?? '', count( ceRows( $w11, 'SELECT id FROM entries WHERE subject = \'Race '. $round. '\'' ) ), ceNext( $w11, 2027 ) ];
}

$expectedRounds = [];

foreach( [ 1, 2, 3 ] as $round )
	$expectedRounds[$round] = [ 200, true, sprintf( 'B2027-%04d', $round ), 200, true, sprintf( 'B2027-%04d', $round ), 1, $round + 1 ];

check( 'one save sent by two processes at once - the second waits for the lock the first holds at its insert - is one entry: the first made it, the second is answered with it, replayed, and no second number is drawn, in each of three rounds', $rounds === $expectedRounds );

if( $rounds !== $expectedRounds )
	echo '        '. json_encode( $rounds ). "\n";

$target = ceMake( $w11, $o11, [ 'subject' => 'Window' ] );
$windows = [];

for( $round = 1; $round <= 3; $round++ ) {

	$version = (int) ( ceRows( $w11, 'SELECT version FROM entries WHERE id = '. $target['id'] )[0]['version'] ?? 0 );
	$answers = ceRace( $features, $w11, [
		[ $o11, [ [ 'crm-expenses/save', ceDraft( [ 'subject' => "First window $round" ] ) + [ 'id' => $target['id'], 'version' => $version ] ] ], [ 'hold' => 'update' ] ],
		[ $o11, [ [ 'crm-expenses/save', ceDraft( [ 'subject' => "Second window $round" ] ) + [ 'id' => $target['id'], 'version' => $version ] ] ], [ 'afterHeld' => true ] ],
	], $hold );
	$windows[$round] = [ $answers[0][0][0] ?? 0, $answers[0][0][6] ?? 0, $answers[1][0][0] ?? 0, $answers[1][0][1] ?? '', $answers[1][0][6] ?? 0, $answers[1][0][7] ?? '', ceRows( $w11, 'SELECT subject, version FROM entries WHERE id = '. $target['id'] ) ];
}

$expectedWindows = [];

foreach( [ 1, 2, 3 ] as $round )
	$expectedWindows[$round] = [ 200, $round + 1, 409, 'crm_expenses_changed', $round + 1, "First window $round", [ [ 'subject' => "First window $round", 'version' => $round + 1 ] ] ];

check( 'two windows that change one entry from one version at once: the first is made, the second is refused 409 crm_expenses_changed with the entry the first wrote, and nothing of the second is stored, in each of three rounds', $windows === $expectedWindows );

if( $windows !== $expectedWindows )
	echo '        '. json_encode( $windows ). "\n";

// Two processes send the same two hundred marks, each in its own order of rounds: every mark makes one entry, which one process made and the other was told of, and the numbers are the numbers 1 to 200 with no gap
ceTry( $w11, 'DELETE FROM entries' );
ceTry( $w11, 'DELETE FROM sequences' );
$marks = array_map( static fn( int $i ): string => md5( 'loop '. $i ), range( 1, 200 ) );
$posts = array_map( static fn( string $mark ): array => [ 'crm-expenses/save', ceDraft( [ 'subject' => 'Loop' ] ) + [ 'mark' => $mark ] ], $marks );
$answers = ceRace( $features, $w11, [ [ $o11, $posts ], [ $a11, $posts ] ] );
$statuses = array_count_values( array_merge( array_map( static fn( array $one ): int => (int) $one[0], $answers[0] ), array_map( static fn( array $one ): int => (int) $one[0], $answers[1] ) ) );
$numbers = array_column( ceAll( $w11 ), 'number' );
sort( $numbers );
check( 'two processes of two accounts that send the same 200 marks make 400 entries - a mark is of its account - with 400 different numbers and no gap, and no answer is a failure', $statuses === [ 200 => 400 ] && count( $numbers ) === 400 && $numbers === array_map( static fn( int $i ): string => sprintf( 'B2027-%04d', $i ), range( 1, 400 ) ) );
ceTry( $w11, 'DELETE FROM entries' );
ceTry( $w11, 'DELETE FROM sequences' );
$answers = ceRace( $features, $w11, [ [ $o11, $posts ], [ $o11, array_reverse( $posts ) ] ] );
$created = 0;
$replayed = 0;

foreach( array_merge( $answers[0], $answers[1] ) as $one ) {
	$created += $one[2] === false ? 1 : 0;
	$replayed += $one[2] === true ? 1 : 0;
}

$numbers = array_column( ceAll( $w11 ), 'number' );
sort( $numbers );
check( 'two processes of one account that send the same 200 marks, the second in the other order: every mark makes one entry - one process made it and the other was told it was made - with the numbers 1 to 200 and no gap', $created === 200 && $replayed === 200 && count( $numbers ) === 200
	&& $numbers === array_map( static fn( int $i ): string => sprintf( 'B2027-%04d', $i ), range( 1, 200 ) ) && ceNext( $w11, 2027 ) === 201 );
check( 'no process of the races raised a warning or notice of PHP', ( $GLOBALS['ceRaceWarnings'] ?? [] ) === [] );
ceQuiet( 'no warning or notice of PHP was raised by the races in this process' );

echo "\nThe words of the package\n";

// A file of words that has a key which another file has is dropped whole, with a warning (Surface\Texts): the words of this package are none of the words of the core or of another package
$own = [];
$others = [];

foreach( [ 'de_DE', 'en_US' ] as $locale ) {

	$own[$locale] = array_keys( (array) include dirname( __DIR__ ). '/Surface/text/'. $locale. '.php' );

	foreach( (array) glob( $catalogue. '/*/Surface/text/'. $locale. '.php' ) as $file )
		if( str_starts_with( $file, $catalogue. '/CrmExpenses/' ) === false )
			$others[$locale] = array_merge( $others[$locale] ?? [], array_keys( (array) include $file ) );
}

check( 'no key of the words of the package is a key of the words of the core or of another package of the catalogue, in either language', $own['de_DE'] !== [] && array_intersect( $own['de_DE'], $others['de_DE'] ) === [] && array_intersect( $own['en_US'], $others['en_US'] ) === [] && $own['de_DE'] === $own['en_US'] );

[ $wd, $Sd ] = ceWorld( 'documents', [ 'basis', 'crm', 'pdf', 'crm-documents', 'crm-expenses' ] );
[ $status, $page ] = ceGet( $wd, '/crm', $Sd['books@example.org'] );
$texts = preg_match( '~<script type="application/json" id="crm-data">(.*?)</script>~s', (string) $page, $found ) === 1 ? (array) ( json_decode( $found[1], true )['texts'] ?? [] ) : [];
check( 'with the documents package on as well, the page of an account that is allowed has the words of the package - the sentences of its refusals and the words of the hold of a division - and no warning of PHP was raised', $status === 200 && isset( $texts['error.crm_expenses_amount'] ) === true && isset( $texts['expenses.division-hold-why'] ) === true && isset( $texts['division-hold.why'] ) === true && ninoWarnings() === [] );

echo "\nThe package switched off: no action of the entries\n";

$offActions = ceUnique( array_map( static fn( string $action ): string => ceAnswer( $whereOff, $sOff['admin@example.org'], $action, [] ), array_keys( \Nino\Modules\CrmExpenses\Api::actions() ) ) );
check( 'with the package off every action of it is the answer for a name nobody entered, and the page of the CRM has no data of it', count( $offActions ) === 1 && $offActions[0] === ceAnswer( $whereOff, $sOff['admin@example.org'], 'crm-expenses-nonsense/list', [] ) && $offActions[0][0] !== '2' && ( static function() use ( $whereOff, $sOff ): bool { [ $status, $body ] = ceGet( $whereOff, '/crm', $sOff['admin@example.org'] ); return $status === 200 && str_contains( (string) $body, 'id="crm-data"' ) === true && str_contains( (string) $body, 'crm-expenses' ) === false; } )() );

echo "\n";

foreach( (array) ( $GLOBALS['ceSandboxes'] ?? [] ) as $folder )
	ceRemove( $folder );

ceRemove( $features );
ninoDone( $first );

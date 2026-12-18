<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-expenses-smoke.php		The test of the feature CrmExpenses, the expenses and the income without an invoice in the CRM: the package is installed on an instance that has none and holds the three tables with their checks, raising the
 *														schema a second time changes nothing, the package that is off enters nothing and has no action and no script, the core that is off lets init() enter nothing, and the panel carries the permission. Then the
 *														rules and the actions - the categories, the amounts that are read as cents and never as a float, what a save checks and what it draws a number for, the two windows and the double save, the cancelling after a
 *														handover, the copy, the suggestions, the list with its filters and its sums, the test phase and the divisions, the ledger of a tax year and the handover, the journal of a year as a CSV and its overview as a PDF behind their route (the cells, what is counted, what a person typed, the sections of the sheet) - and the permissions of every action: the permission of the CRM and the one of the package, also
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

/*	A worker is a run of this file of its own, started by a run of it to be a second process of a project the run made (ceRace()): it takes the features directory of that run and makes none. A locker is one that holds the database	*/
$worker = in_array( $argv[1] ?? '', [ 'worker', 'locker' ], true );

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
 *	@param		array 		$o						token (null: the token of the session; '' none), body (the body as it is), hook (a function the request is given once its modules have started), post ($_POST: the fields of a multipart post) and files ($_FILES)
 *
 *	@return 	array											[ status, body, the app data of the request, the headers of the answer ]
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
	$uploaded = $_FILES;
	$_POST = (array) ( $o['post'] ?? [] );
	$_FILES = (array) ( $o['files'] ?? [] );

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
		$_FILES = $uploaded;
	}

	$body = $request['/nino/http/response']['body'] ?? null;

	return [ (int) $request['/nino/http/response']['statusCode'], is_array( $body ) === true ? json_decode( (string) json_encode( $body ), true ) : $body, $a, (array) ( $request['/nino/http/response']['header'] ?? [] ) ];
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
 *	@param		array 		$jobs							Each [ session, posts, flags ] with posts a list of [ action, data ] and flags (optional) hold ('insert', 'update' or 'delete': the process stops inside the transaction of its first write, with the write lock, until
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
		$command = [ PHP_BINARY, '-d', 'error_reporting=-1', ...array_merge( ...array_map( static fn( string $setting ): array => [ '-d', $setting ], (array) ( $job[2]['ini'] ?? [] ) ) ), __FILE__, 'worker', $features, $where, $signals. '/go', $signals. '/up-'. $at ];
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

// A process that holds the database locked until the signal file is gone: argv is the features directory, the file of the database, the signal file and, for a lock that lets others read and keeps them from writing, 'write'
if( ( $argv[1] ?? '' ) === 'locker' ) {

	$held = new \PDO( 'sqlite:'. $argv[3] );
	$held->setAttribute( \PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION );
	$held->exec( ( $argv[5] ?? '' ) === 'write' ? 'BEGIN IMMEDIATE' : 'BEGIN EXCLUSIVE' );
	touch( (string) $argv[4] );

	while( clearstatcache( true ) === null && is_file( (string) $argv[4] ) === true )
		usleep( 2000 );

	$held->exec( 'ROLLBACK' );
	exit( 0 );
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
			$connection->exec( 'CREATE TEMP TRIGGER ce_hold BEFORE '. ( [ 'update' => 'UPDATE', 'delete' => 'DELETE' ][$flags['hold']] ?? 'INSERT' ). ' ON entries BEGIN SELECT ce_hold(); END' );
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

	// A job that asks for the page data of the package reads them from the page /crm of a process that has the php limits the job names: post_max_size and upload_max_filesize cannot be changed in a running process
	if( isset( $flags['page'] ) === true ) {

		[ , $page ] = ceGet( (string) $argv[3], '/crm', (array) $job['session'] );
		$answers[] = [ preg_match( '~<script type="application/json" id="crm-data">(.*?)</script>~s', (string) $page, $found ) === 1 ? ( json_decode( $found[1], true )['packages']['crm-expenses']['receipts'] ?? null ) : null ];
		$job['posts'] = [];
	}

	// A job that asks for the package of a year makes the request of the route in this process and says where the ZIP lay: the suite looks whether it is gone once the process has ended, which only the function that the request registered for its end does
	if( isset( $flags['euer'] ) === true ) {

		$package = ceZipGet( (string) $argv[3], (array) $job['session'], (string) $flags['euer'] );
		$answers[] = [ $package['status'], $package['file'], is_file( $package['file'] ) ];
		$job['posts'] = [];
	}

	// A post may carry a third element: file (the path of a file to upload with it) and fresh (the version of the entry is read just before the post, so that two processes meet at the lock and not at a version that is old)
	foreach( (array) $job['posts'] as $post ) {

		[ $action, $data ] = $post;
		$extra = (array) ( $post[2] ?? [] );

		if( ( $extra['fresh'] ?? false ) === true )
			$data['version'] = (int) ( ceRows( (string) $argv[3], 'SELECT version FROM entries WHERE id = '. (int) $data['id'] )[0]['version'] ?? 0 );

		$hook = $install === null ? [] : [ 'hook' => $install ];
		[ $status, $body ] = isset( $extra['file'] ) === true ? ceUpload( (string) $argv[3], (array) $job['session'], (array) $data, (string) $extra['file'], [], $hook ) : cePost( (string) $argv[3], (array) $job['session'], (string) $action, $data, $hook );
		$install = null;
		$body = is_array( $body ) === true ? $body : [];
		$answers[] = [ $status, $body['code'] ?? '-', $body['replayed'] ?? false, $body['created'] ?? null, $body['entry']['id'] ?? ( $body['id'] ?? 0 ), $body['entry']['number'] ?? '', $body['entry']['version'] ?? 0, $body['entry']['subject'] ?? '', $body['file']['id'] ?? 0, count( $body['entry']['files'] ?? [] ) ];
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
	&& $ownActions === [ 'crm-expenses/delete', 'crm-expenses/duplicate', 'crm-expenses/file-add', 'crm-expenses/file-remove', 'crm-expenses/get', 'crm-expenses/handover', 'crm-expenses/list', 'crm-expenses/restore', 'crm-expenses/save', 'crm-expenses/suggest', 'crm-expenses/year' ]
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

$file = static fn( array $over = [] ): array => $over + [ 'entry_id' => $one, 'path' => '/data/crm/receipts/2027/B2027-0001-1.pdf', 'sha256' => str_repeat( 'a', 64 ), 'bytes' => 10, 'type' => 'pdf', 'name' => 'a.pdf', 'created' => '2027-03-04T10:00:00Z' ];
check( 'a file of an entry is taken', ceInsert( $where, 'entry_files', $file() ) === '' );

foreach( [ 'a type that is none' => [ 'type' => 'svg', 'path' => '/data/crm/receipts/2027/B2027-0001-9.svg' ], 'an entry that is not there' => [ 'entry_id' => 999999, 'path' => '/data/crm/receipts/2027/B2027-0001-8.pdf' ], 'a path that is there' => [] ] as $why => $over )
	check( "a file with $why is refused by the table", ceInsert( $where, 'entry_files', $file( $over ) ) !== '' );

foreach( [ 'pdf', 'jpg', 'png', 'xml' ] as $at => $type )
	check( "the type $type is taken", ceInsert( $where, 'entry_files', $file( [ 'type' => $type, 'path' => '/data/crm/receipts/2027/B2027-0001-'. ( $at + 2 ). '.'. $type ] ) ) === '' );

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
 *	The absolute path a virtual path of a world has
 *
 *	@param		string		$where
 *	@param		string		$virtual
 *
 *	@return 	string
 */
function ceAbs( string $where, string $virtual ): string {

	$a = ceRequest( $where );

	return \Nino\Filesystem::path( $a, $virtual );
}

/**
 *	Put a file at a virtual path of a world, with the folders above it
 *
 *	@param		string		$where
 *	@param		string		$virtual
 *	@param		string		$bytes
 *
 *	@return 	string										The absolute path
 */
function ceLay( string $where, string $virtual, string $bytes ): string {

	$file = ceAbs( $where, $virtual );
	is_dir( dirname( $file ) ) === true || mkdir( dirname( $file ), 0755, true );
	file_put_contents( $file, $bytes );

	return $file;
}

/**
 *	A file of the suite in the folder of the run, with the bytes given, for the part of an upload
 *
 *	@param		string		$bytes
 *
 *	@return 	string										The absolute path
 */
function ceTmp( string $bytes ): string {

	$dir = (string) $GLOBALS['features']. '/uploads';
	is_dir( $dir ) === true || mkdir( $dir, 0755, true );
	$file = $dir. '/'. bin2hex( random_bytes( 6 ) );
	file_put_contents( $file, $bytes );

	return $file;
}

/**
 *	The bytes of a PDF, or of a page that begins as one does not
 *
 *	@param		string		$head
 *
 *	@return 	string
 */
function cePdf( string $head = '%PDF-1.4' ): string {

	return $head. "\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n". random_int( 1, 1000000 );
}

/**
 *	The bytes of a picture of the given size and type (png or jpg), made by GD; a different one at each call
 *
 *	@param		string		$type
 *	@param		int				$width
 *	@param		int				$height
 *
 *	@return 	string
 */
function cePicture( string $type = 'png', int $width = 40, int $height = 30 ): string {

	$image = imagecreatetruecolor( $width, $height );
	imagefill( $image, 0, 0, imagecolorallocate( $image, random_int( 0, 255 ), 120, 200 ) );
	ob_start();
	$type === 'png' ? imagepng( $image ) : imagejpeg( $image );

	return (string) ob_get_clean();
}

/**
 *	The head of a PNG that says it has the given size, and nothing behind it: a header a reader takes as it is
 *
 *	@param		int				$width
 *	@param		int				$height
 *
 *	@return 	string
 */
function cePngHead( int $width, int $height ): string {

	$ihdr = pack( 'NNCCCCC', $width, $height, 8, 2, 0, 0, 0 );

	return "\x89PNG\r\n\x1A\n". pack( 'N', 13 ). 'IHDR'. $ihdr. pack( 'N', crc32( 'IHDR'. $ihdr ) ). pack( 'N', 0 ). 'IEND'. pack( 'N', crc32( 'IEND' ) );
}

/**
 *	The head of a JPEG that says it has the given size, and nothing behind it
 *
 *	@param		int				$width
 *	@param		int				$height
 *
 *	@return 	string
 */
function ceJpegHead( int $width, int $height ): string {

	return "\xFF\xD8\xFF\xC0". pack( 'nCnnC', 17, 8, $height, $width, 3 ). "\x01\x22\x00\x02\x11\x01\x03\x11\x01";
}

/**
 *	An upload to the endpoint the way the page makes it: the action and the data (id, version) as the fields of a multipart post, the file as the part file
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		array 		$data					id and version
 *	@param		string|null	$file					The path of the file; null for no part
 *	@param		array 		$part					What differs in $_FILES['file']: name, type, error, size
 *	@param		array 		$o						What cePost() takes
 *
 *	@return 	array											[ status, body, the app data, the headers ]
 */
function ceUpload( string $where, ?array $session, array $data, ?string $file, array $part = [], array $o = [] ): array {

	$files = $file === null ? [] : [ 'file' => $part + [ 'name' => 'invoice.pdf', 'type' => 'application/pdf', 'tmp_name' => $file, 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize( $file ) ] ];

	return cePost( $where, $session, 'crm-expenses/file-add', $data, [ 'body' => '', 'post' => [ 'action' => 'crm-expenses/file-add', 'data' => json_encode( $data ) ], 'files' => $files ] + $o );
}

/**
 *	An upload in a word: the status and the code
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		array 		$entry				The entry that was read: its id and version are sent
 *	@param		string		$bytes				What the file holds
 *	@param		array 		$part
 *
 *	@return 	string
 */
function ceUploaded( string $where, ?array $session, array $entry, string $bytes, array $part = [] ): string {

	[ $status, $body ] = ceUpload( $where, $session, [ 'id' => $entry['id'], 'version' => $entry['version'] ], ceTmp( $bytes ), $part );

	return $status. ' '. ( is_array( $body ) === true && is_string( $body['code'] ?? null ) === true ? $body['code'] : '-' );
}

/**
 *	A file of an entry attached for good, the answer: the entry as it is after it (with the version one more) and the file
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		array 		$entry
 *	@param		string		$bytes
 *	@param		array 		$part
 *
 *	@return 	array											[ status, body ]
 */
function ceAttach( string $where, ?array $session, array $entry, string $bytes, array $part = [] ): array {

	$answer = ceUpload( $where, $session, [ 'id' => $entry['id'], 'version' => $entry['version'] ], ceTmp( $bytes ), $part );

	return [ $answer[0], $answer[1] ];
}

/**
 *	GET of the route of a file: the whole way a request takes in the front controller
 *
 *	@param		string		$where
 *	@param		int|string	$id
 *	@param		array|null	$session
 *	@param		string		$query
 *
 *	@return 	array											[ status, the headers, the bytes of the file or the text of the answer ]
 */
function ceReceipt( string $where, int|string $id, ?array $session, string $query = '' ): array {

	$a = ceRequest( $where, $session );
	$request = \Nino\request( $a, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/crm/receipt/'. $id. $query, 'REMOTE_ADDR' => '127.0.0.1' ] );
	$response = $request['/nino/http/response'];
	$file = $response['file'] ?? null;

	$headers = (array) $response['header'];
	ksort( $headers );

	return [ (int) $response['statusCode'], $headers, is_string( $file ) === true && (int) $response['statusCode'] === 200 ? (string) file_get_contents( $file ) : (string) ( $response['body'] ?? '' ) ];
}

/**
 *	The rows of the files of the entries of a world, with the entries' numbers
 *
 *	@param		string		$where
 *
 *	@return 	array
 */
function ceFiles( string $where ): array {

	return ceRows( $where, 'SELECT entry_files.*, entries.number AS number FROM entry_files JOIN entries ON entries.id = entry_files.entry_id ORDER BY entry_files.id' );
}

/**
 *	The names of the files that lie below the folder of the files of a world, as virtual paths, sorted
 *
 *	@param		string		$where
 *
 *	@return 	array
 */
function ceLying( string $where ): array {

	$root = ceAbs( $where, '/data/crm/receipts' );
	$names = [];

	foreach( glob( $root. '/*/*' ) ?: [] as $file )
		$names[] = substr( $file, strlen( $root ) );

	sort( $names );

	return $names;
}

/**
 *	The session of an account that is signed in to a world: the account signs in anew, as it does after a restore has replaced the files of the project
 *
 *	@param		string		$where
 *	@param		string		$mail
 *
 *	@return 	array											What the session holds
 */
function ceSignIn( string $where, string $mail ): array {

	$a = ceRequest( $where );
	\Nino\Auth::loginUser( $a, $mail, CE_ACCOUNTS[$mail][0] );

	return $_SESSION;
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
check( 'of() gives a category with its key and null for a key that is none, known() is true for a key of that kind and for no other', array_keys( (array) \Nino\Modules\CrmExpenses\Categories::of( 'hospitality' ) ) === [ 'key', 'kind', 'share', 'counts', 'receipt' ] && array_intersect_key( (array) \Nino\Modules\CrmExpenses\Categories::of( 'hospitality' ), [ 'key' => 0, 'kind' => 0, 'share' => 0, 'counts' => 0 ] ) === [ 'key' => 'hospitality', 'kind' => 'expense', 'share' => 70, 'counts' => true ] && \Nino\Modules\CrmExpenses\Categories::of( 'nonsense' ) === null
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
	'crm-expenses/restore' => [ 'id' => $ids['id'], 'version' => 1 ], 'crm-expenses/duplicate' => [ 'id' => $ids['id'], 'mark' => ceMark() ], 'crm-expenses/suggest' => [ 'party' => 'Sh' ],
	'crm-expenses/file-add' => [ 'id' => $ids['id'], 'version' => 1 ], 'crm-expenses/file-remove' => [ 'id' => $ids['id'], 'file' => 1, 'version' => 1 ], 'crm-expenses/year' => [ 'year' => 2027 ], 'crm-expenses/handover' => [ 'year' => 2027 ] ];
check( 'the suite asks every action of the package: the list of the actions is the list of the suite', array_keys( $sample ) === array_keys( \Nino\Modules\CrmExpenses\Api::actions() ) );

$snapshot = static fn(): array => [ ceAll( $w ), ceRows( $w, 'SELECT * FROM sequences ORDER BY category, year' ), ceRows( $w, 'SELECT * FROM handovers' ) ];
$before = $snapshot();
$denied = [];

foreach( [ 'plain@example.org', 'crm@example.org', 'panel@example.org' ] as $mail )
	foreach( $sample as $action => $data )
		$denied[$mail. ' '. $action] = ceAnswer( $w, $S[$mail], $action, $data );

check( 'an account with no permission, one with the permission of the CRM alone and one with the permission of the package alone are refused 403 not_allowed at every action, the ones that only read included', ceUnique( $denied ) === [ '403 not_allowed' ] && count( $denied ) === 3 * count( $sample ) );
check( 'and a visitor with no session is refused at every action', ceUnique( array_map( static fn( string $action ): string => substr( ceAnswer( $w, null, $action, $sample[$action] ), 0, 3 ), array_keys( $sample ) ) ) === [ '401' ] );
check( 'a refused request changed no row: the entries, the counters and the handovers are as they were', $snapshot() === $before );
$granted = [];

foreach( [ 'crm-expenses/list', 'crm-expenses/get', 'crm-expenses/suggest', 'crm-expenses/year' ] as $action )
	$granted[$action] = ceAnswer( $w, $owner, $action, $sample[$action] );

check( 'the account with both permissions is answered at the actions that read, and the account of the administrator too', ceUnique( $granted ) === [ '200 -' ] && ceAnswer( $w, $admin, 'crm-expenses/list', [ 'year' => 2027 ] ) === '200 -' );
check( 'the actions that only read are the ones the endpoint knows as reading: the page cache of the site is not dropped for them', ( static function() use ( $w, $S ): bool {

	$a = ceRequest( $w, $S['books@example.org'] );

	$reading = array_keys( array_filter( \Nino\Modules\Crm\Api::actions( $a ), static fn( array $entry, string $action ): bool => str_starts_with( $action, 'crm-expenses/' ) && $entry['reads'] === true, ARRAY_FILTER_USE_BOTH ) );
	sort( $reading );

	return $reading === [ 'crm-expenses/get', 'crm-expenses/list', 'crm-expenses/suggest', 'crm-expenses/year' ];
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
check( 'an account with both is given allowed, the day of the clock, the categories without a title, the years that have entries, the categories used last and whether the PDF and the zip extension are on', $statusBooks === 200 && $dataBooks['allowed'] === true && $dataBooks['today'] === CE_DAY
	&& $dataBooks['categories'] === \Nino\Modules\CrmExpenses\Categories::all() && $dataBooks['years'] === [ 2027 ] && $dataBooks['recent'] === [ 'expense' => [ 'supplies' ], 'income' => [] ] && array_diff( array_keys( $dataBooks ), [ 'allowed', 'today', 'categories', 'years', 'recent', 'pdf', 'zip', 'receipts' ] ) === [] && is_bool( $dataBooks['pdf'] ) === true && $dataBooks['zip'] === class_exists( '\ZipArchive' ) );
check( 'the data of the page for an account with both permissions carry what the page needs to send a file: the most bytes of one file and how many files an entry takes, and nothing else of the files', array_keys( $dataBooks['receipts'] ?? [] ) === [ 'bytes', 'max' ] && $dataBooks['receipts']['max'] === \Nino\Modules\CrmExpenses\Receipts::MAX
	&& $dataBooks['receipts']['bytes'] === \Nino\Modules\CrmExpenses\Surface::bytes( \Nino\Images::limits() ) && $dataBooks['receipts']['bytes'] > 0 && $dataBooks['receipts']['bytes'] <= \Nino\Images::limits()['bytes'] && array_key_exists( 'receipts', $dataCrm ) === false && array_key_exists( 'receipts', $dataPanel ) === false );
$bytesOf = static fn( string $upload, string $post ): int => \Nino\Modules\CrmExpenses\Surface::bytes( \Nino\Images::_limits( $upload, $post ) );
check( 'the bytes the page sends of one file are what the server takes - and, where php limits a whole request, that limit less the room of the fields: a file as large as post_max_size alone is dropped by php with no field at all', $bytesOf( '2M', '2M' ) === 2 * 1048576 - 65536 && $bytesOf( '8M', '8M' ) === 8 * 1048576 - 65536
	&& $bytesOf( '2M', '8M' ) === 2 * 1048576 && $bytesOf( '8M', '2M' ) === 2 * 1048576 - 65536 && $bytesOf( '16M', '64M' ) === \Nino\Images::MAX_UPLOAD_BYTES );
check( 'where php sets no limit for a request (post_max_size 0) the limit of the server stands as it is, and a limit smaller than the room of the fields is one byte, which refuses every file and divides by nothing', $bytesOf( '8M', '0' ) === \Nino\Images::MAX_UPLOAD_BYTES && $bytesOf( '8M', '32K' ) === 1 && $bytesOf( '0', '0' ) === \Nino\Images::MAX_UPLOAD_BYTES );
$limitedRun = ceRace( $features, $w, [ [ $owner, [], [ 'page' => true, 'ini' => [ 'post_max_size=2M', 'upload_max_filesize=8M' ] ] ] ] );
$limited = (array) ( $limitedRun[0][0][0] ?? [] );
check( 'in a process whose php takes 2 MB for a request and 8 MB for a file the data of the page name the limit of the request less the room of the fields, not the limit of the file: a file as large as the request is dropped by php with no field', ( $limited['bytes'] ?? 0 ) === 2 * 1048576 - 65536 && ( $limited['max'] ?? 0 ) === \Nino\Modules\CrmExpenses\Receipts::MAX );
check( 'no amount and no name of an entry is in the data of the page', str_contains( (string) json_encode( $dataBooks ), 'Shop' ) === false && str_contains( (string) json_encode( $dataBooks ), 'Paper' ) === false && str_contains( (string) json_encode( $dataBooks ), '1250' ) === false );
check( 'the data of the same page are not the same for the next account: the account that lacks a permission is told so right after the account that has it', $block( $S['crm@example.org'] )[1] === [ 'allowed' => false ] && $block( $owner )[1]['allowed'] === true );
ceQuiet( 'no warning or notice of PHP was raised by the data of the page' );

echo "\nThe surface: the style sheet, the script and the words\n";

$entered = array_values( array_filter( \Nino\Modules\Crm\Surface\Scripts::entries( $first ), static fn( array $one ): bool => $one['package'] === 'crm-expenses' ) );
check( 'the style sheet and the script of the package are on the list of the page, the style first, each of the package and in its folder, and none was refused', array_column( $entered, 'name' ) === [ 'crm-expenses.css', 'crm-expenses-files.js', 'crm-expenses.js' ] && \Nino\Modules\Crm\Surface\Scripts::refused( $first ) === []
	&& array_filter( $entered, static fn( array $one ): bool => str_starts_with( (string) realpath( $one['file'] ), (string) realpath( $one['folder'] ) ) === false || is_file( $one['file'] ) === false ) === [] );
[ $statusPage, $page ] = ceGet( $w, '/crm', $owner );
check( 'the page of the account that holds both permissions loads the style sheet and the script of the package, and a visitor is given none of it', $statusPage === 200 && preg_match( '~<link[^>]+crm-expenses\.css~', (string) $page ) === 1 && preg_match( '~<script[^>]+crm-expenses\.js~', (string) $page ) === 1
	&& str_contains( (string) ceGet( $w, '/crm', null )[1], 'crm-expenses' ) === false );

$rulesAt = strpos( (string) $page, 'crm-expenses-files.js' );
$pageAt = strpos( (string) $page, 'crm-expenses.js' );
check( 'the script with the rules of the files comes before the script of the page in the page: the one publishes what the other reads', $rulesAt !== false && $pageAt !== false && $rulesAt < $pageAt );

$surface = [ 'de_DE' => (array) include dirname( __DIR__ ). '/Surface/text/de_DE.php', 'en_US' => (array) include dirname( __DIR__ ). '/Surface/text/en_US.php' ];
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
check( 'the answer is the entry with every field and its version, and no mark of the draft', array_keys( $reply ) === [ 'id', 'number', 'kind', 'paid_on', 'receipt_date', 'year', 'amount', 'category', 'share', 'party', 'subject', 'reference', 'foreign_service', 'division', 'note', 'state', 'version', 'created', 'updated', 'files' ]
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

// An entry with files: the rows of entry_files and the files they name are made by hand here (the uploads are pinned below)
$files = ceMake( $w4, $o4, [ 'subject' => 'With a file' ] );
$other = ceMake( $w4, $o4, [ 'subject' => 'Another with a file' ] );
ceTry( $w4, 'DELETE FROM handovers' );
$fileRow = static function( array $entry, int $n ) use ( $w4 ): string {

	$path = '/data/crm/receipts/2027/'. $entry['number']. '-'. $n. '.pdf';
	ceLay( $w4, $path, '%PDF-1.4 '. $entry['number'] );
	ceInsert( $w4, 'entry_files', [ 'entry_id' => $entry['id'], 'path' => $path, 'sha256' => hash( 'sha256', '%PDF-1.4 '. $entry['number'] ), 'bytes' => 9 + strlen( $entry['number'] ), 'type' => 'pdf', 'name' => 'x.pdf', 'created' => '2027-03-10T10:00:00Z' ] );

	return $path;
};
$gonePath = $fileRow( $files, 1 );
$keptPath = $fileRow( $other, 1 );
$deletedFiles = cePost( $w4, $o4, 'crm-expenses/delete', [ 'id' => $files['id'], 'version' => 1 ] );
check( 'an entry with files is deleted for good with its files: the answer says deleted, and the entry, the rows of its files and the files on the disk are gone - and those of another entry stay', $deletedFiles[0] === 200 && ( $deletedFiles[1]['deleted'] ?? false ) === true
	&& ceRows( $w4, 'SELECT id FROM entries WHERE id = '. $files['id'] ) === [] && ceRows( $w4, 'SELECT id FROM entry_files WHERE entry_id = '. $files['id'] ) === [] && is_file( ceAbs( $w4, $gonePath ) ) === false
	&& count( ceRows( $w4, 'SELECT id FROM entry_files WHERE entry_id = '. $other['id'] ) ) === 1 && is_file( ceAbs( $w4, $keptPath ) ) === true );
check( 'the line of the log for a deleted entry names its number and no file', array_values( array_filter( ceLog( $w4 ), static fn( string $line ): bool => str_contains( $line, 'Deleted entry '. $files['number'] ) ) ) !== [] && array_filter( ceLog( $w4 ), static fn( string $line ): bool => str_contains( $line, '.pdf' ) ) === [] );
$handover( 2027, '2027-03-11T00:00:00Z' );
$kept = cePost( $w4, $o4, 'crm-expenses/delete', [ 'id' => $other['id'], 'version' => 1 ] );
check( 'after a handover an entry with files is cancelled, and the files stay with it: the rows and the file on the disk', ( $kept[1]['voided'] ?? false ) === true && count( ceRows( $w4, 'SELECT id FROM entry_files WHERE entry_id = '. $other['id'] ) ) === 1 && is_file( ceAbs( $w4, $keptPath ) ) === true );
ceQuiet( 'no warning or notice of PHP was raised by the deletions' );

echo "\nA copy\n";

[ $w5, $S5 ] = ceWorld( 'copy' );
$o5 = $S5['books@example.org'];
ceAnswer( $w5, $S5['admin@example.org'], 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Alpha', 'order' => 10 ] ] );
$original = ceMake( $w5, $o5, [ 'category' => 'hospitality', 'party' => 'Café Ö', 'subject' => 'Lunch', 'reference' => 'RE-7', 'receipt_date' => '2027-01-14', 'paid_on' => '2027-01-15', 'year' => 2026, 'note' => 'N', 'foreign_service' => 1, 'division' => 'alpha', 'amount' => '-10,01' ] );
$mark = ceMark();
$copy = cePost( $w5, $o5, 'crm-expenses/duplicate', [ 'id' => $original['id'], 'mark' => $mark ] );
$c = $copy[1]['entry'] ?? [];
check( 'a copy is a new entry with a number of its own, paid today, in the tax year of today, with no receipt day and no reference, active, at version 1', $copy[0] === 200 && ( $c['id'] ?? 0 ) !== $original['id'] && ( $c['number'] ?? '' ) === 'B2027-0001' && ( $c['paid_on'] ?? '' ) === CE_DAY && ( $c['year'] ?? 0 ) === 2027 && ( $c['receipt_date'] ?? '*' ) === ''
	&& ( $c['reference'] ?? '*' ) === '' && ( $c['state'] ?? '' ) === 'active' && ( $c['version'] ?? 0 ) === 1 && ( $copy[1]['created'] ?? false ) === true );
check( 'and the rest is what the entry had: the kind, the amount, the category, the name, the subject, the note, the flag and the division, with the share of the category', ( $c['kind'] ?? '' ) === 'expense' && ( $c['amount'] ?? 0 ) === -1001 && ( $c['category'] ?? '' ) === 'hospitality' && ( $c['party'] ?? '' ) === 'Café Ö' && ( $c['subject'] ?? '' ) === 'Lunch' && ( $c['note'] ?? '' ) === 'N'
	&& ( $c['foreign_service'] ?? 0 ) === 1 && ( $c['division'] ?? '' ) === 'alpha' && ( $c['share'] ?? 0 ) === 70 );
check( 'the copy is one line of the log with its number and the number it was made from', array_values( array_filter( ceLog( $w5 ), static fn( string $line ): bool => str_contains( $line, 'entry '. ( $c['number'] ?? '?' ) ) && str_contains( $line, $original['number'] ) ) ) !== [] );
$replay = cePost( $w5, $o5, 'crm-expenses/duplicate', [ 'id' => $original['id'], 'mark' => $mark ] );
check( 'a copy that is sent twice is one copy: the second answer is the first, marked replayed, and no row and no number is made', ( $replay[1]['entry']['id'] ?? 0 ) === ( $c['id'] ?? -1 ) && ( $replay[1]['replayed'] ?? false ) === true && ( $replay[1]['created'] ?? true ) === false && count( ceAll( $w5 ) ) === 2 && ceNext( $w5, 2027 ) === 2 );
ceTry( $w5, 'UPDATE entries SET share = 50, state = \'void\', division = \'gone\' WHERE id = '. $original['id'] );
$second = cePost( $w5, $o5, 'crm-expenses/duplicate', [ 'id' => $original['id'], 'mark' => ceMark() ] );
check( 'a cancelled entry is copied as well: the copy is active, has the share of the category and no division where the division is gone', $second[0] === 200 && ( $second[1]['entry']['state'] ?? '' ) === 'active' && ( $second[1]['entry']['share'] ?? 0 ) === 70 && ( $second[1]['entry']['division'] ?? '*' ) === '' && ( $second[1]['entry']['number'] ?? '' ) === 'B2027-0002' );
check( 'an entry that is not there is 404 crm_expenses_unknown, an id that is none is 400, a mark that has no form is 400 crm_expenses_format', ceAnswer( $w5, $o5, 'crm-expenses/duplicate', [ 'id' => 99999, 'mark' => ceMark() ] ) === '404 crm_expenses_unknown id' && ceAnswer( $w5, $o5, 'crm-expenses/duplicate', [ 'id' => 'x', 'mark' => ceMark() ] ) === '400 crm_expenses_id id'
	&& ceAnswer( $w5, $o5, 'crm-expenses/duplicate', [ 'id' => $original['id'] ] ) === '400 crm_expenses_format mark' && ceAnswer( $w5, $o5, 'crm-expenses/duplicate', [ 'id' => $original['id'], 'mark' => 'abc' ] ) === '400 crm_expenses_format mark' && count( ceAll( $w5 ) ) === 3 );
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
check( 'the list of a year has the entries of that year and no other, with the fields the page shows - and no field more', count( $rows ) === 10 && array_keys( $rows[0] ?? [] ) === [ 'id', 'number', 'kind', 'paid_on', 'year', 'amount', 'category', 'share', 'party', 'subject', 'division', 'state', 'version', 'files', 'since' ] && array_diff( array_column( $rows, 'subject' ), [ 'Next year' ] ) === array_column( $rows, 'subject' ) );
check( 'the list is by the day of the payment, the newest first, and the newest entry first within a day', array_column( $rows, 'id' ) === array_column( ceRows( $w7, 'SELECT id FROM entries WHERE year = 2027 ORDER BY paid_on DESC, id DESC' ), 'id' ) );
// 10000 - 701 + 701 + 4 + 4 + 4: each entry is rounded and then added (three entries of 5 cents at 70 percent are 12 and not the 11 of their sum)
check( 'the sums are the active entries that count, each entry with its share rounded half away from zero and then added: a refund takes away, the acquisition of assets and the cancelled entry count for nothing', ( $list['sums'] ?? [] ) === [ 'expenses' => 10012, 'income' => 29000, 'count' => 10 ] );
$sums = static fn( array $filter ): array => ceBody( $w7, $o7, 'crm-expenses/list', [ 'year' => 2027 ] + $filter );
check( 'the sums are of the entries that were filtered: by kind, by category, by state, by division', ( $sums( [ 'kind' => 'income' ] )['sums'] ?? [] ) === [ 'expenses' => 0, 'income' => 29000, 'count' => 2 ] && ( $sums( [ 'kind' => 'expense' ] )['sums'] ?? [] ) === [ 'expenses' => 10012, 'income' => 0, 'count' => 8 ]
	&& ( $sums( [ 'category' => 'hospitality' ] )['sums'] ?? [] ) === [ 'expenses' => 12, 'income' => 0, 'count' => 5 ] && ( $sums( [ 'state' => 'void' ] )['sums'] ?? [] ) === [ 'expenses' => 0, 'income' => 0, 'count' => 1 ] && ( $sums( [ 'state' => 'active' ] )['sums'] ?? [] )['count'] === 9
	&& ( $sums( [ 'division' => 'alpha' ] )['sums'] ?? [] ) === [ 'expenses' => 701, 'income' => 30000, 'count' => 2 ] && ( $sums( [ 'category' => 'assets' ] )['sums'] ?? [] ) === [ 'expenses' => 0, 'income' => 0, 'count' => 1 ] );
check( 'a division of "" is the entries with none, and no division in the post is all of them', count( (array) ( $sums( [ 'division' => '' ] )['rows'] ?? [] ) ) === 8 && count( (array) ( $sums( [] )['rows'] ?? [] ) ) === 10 && count( (array) ( $sums( [ 'division' => 'beta' ] )['rows'] ?? [ 1 ] ) ) === 0 );
check( 'another year is another list: its entries and its sums', ( ceBody( $w7, $o7, 'crm-expenses/list', [ 'year' => 2028 ] )['sums'] ?? [] ) === [ 'expenses' => 700, 'income' => 0, 'count' => 1 ] && ( ceBody( $w7, $o7, 'crm-expenses/list', [ 'year' => '2029' ] ) ) === [ 'rows' => [], 'sums' => [ 'expenses' => 0, 'income' => 0, 'count' => 0 ] ] );
check( 'the one function that counts is Ledger::sums(): the sums of the list are what it says of the rows - and a row of a category that is none counts for nothing', $list['sums'] === \Nino\Modules\CrmExpenses\Ledger::sums( $rows )
	&& \Nino\Modules\CrmExpenses\Ledger::sums( [ [ 'kind' => 'expense', 'amount' => 100, 'share' => 100, 'category' => 'nonsense', 'state' => 'active' ], [ 'kind' => 'expense', 'amount' => -1001, 'share' => 70, 'category' => 'hospitality', 'state' => 'active' ] ] ) === [ 'expenses' => -701, 'income' => 0, 'count' => 2 ] );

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
ceInsert( $w9, 'entry_files', [ 'entry_id' => $x['id'], 'path' => '/data/crm/receipts/2027/'. $x['number']. '-1.pdf', 'sha256' => str_repeat( 'b', 64 ), 'bytes' => 3, 'type' => 'pdf', 'name' => 'w.pdf', 'created' => '2027-03-10T10:00:00Z' ] );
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

echo "\nThe attachments: what is taken\n";

[ $w12, $S12 ] = ceWorld( 'files' );
$o12 = $S12['books@example.org'];
$e12 = ceMake( $w12, $o12, [ 'subject' => 'With files' ] );
$year12 = '/data/crm/receipts/2027/';
$limit12 = \Nino\Images::limits()['bytes'];

/*	Every code an answer of this part of the suite had: each is a word in both languages (the last pin of the part)	*/
$codes12 = [];
$word12 = static function( array $answer ) use ( &$codes12 ): string {

	[ $status, $body ] = $answer;
	$code = is_array( $body ) === true && is_string( $body['code'] ?? null ) === true ? $body['code'] : '-';
	$codes12[$code] = true;

	return $status. ' '. $code. ( is_array( $body ) === true && is_string( $body['field'] ?? null ) === true ? ' '. $body['field'] : '' );
};

/*	What a world holds of the files: the rows, the names on the disk and the versions of the entries - what a refused upload must leave as it was	*/
$state12 = static fn(): array => [ ceFiles( $w12 ), ceLying( $w12 ), ceRows( $w12, 'SELECT id, version FROM entries ORDER BY id' ) ];

$entry12 = $e12;
$bytes12 = [ 'pdf' => cePdf(), 'png' => cePicture( 'png' ), 'jpg' => cePicture( 'jpg' ), 'xml' => "\xEF\xBB\xBF \n<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<!-- a comment -->\n<rsm:CrossIndustryInvoice xmlns:rsm=\"urn:example\"><rsm:ID>1</rsm:ID></rsm:CrossIndustryInvoice>" ];
$names12 = [ 'pdf' => 'invoice.pdf', 'png' => 'screenshot.png', 'jpg' => 'photo.jpg', 'xml' => 'invoice.xml' ];
$made12 = [];
$expected12 = [];
$at12 = 0;

foreach( $bytes12 as $type => $bytes ) {

	$at12++;
	[ $status, $body ] = ceAttach( $w12, $o12, $entry12, $bytes, [ 'name' => $names12[$type], 'type' => 'application/octet-stream' ] );
	$made12[$type] = [ $status, $body['file']['type'] ?? '', $body['file']['bytes'] ?? 0, $body['file']['name'] ?? '', $body['entry']['version'] ?? 0, count( $body['entry']['files'] ?? [] ) ];
	$expected12[$type] = [ 200, $type, strlen( $bytes ), $names12[$type], 1 + $at12, $at12 ];
	$entry12 = $body['entry'] ?? $entry12;
}

check( 'a PDF, a PNG, a JPEG and an XML invoice are each taken - what they are is read from their bytes, and not from the type the browser sent - and each answer has the file and the entry with its version one more and its files', $made12 === $expected12 );

$rows12 = ceFiles( $w12 );
check( 'the rows say where each lies - below the folder of the year of the entry, as <number>-<n>.<type> with n counting from 1 - and what it holds: its checksum, its size, its type and the name it came with', array_map( static fn( array $row ): array => [ $row['path'], $row['type'], (int) $row['bytes'], $row['sha256'], $row['name'] ], $rows12 )
	=== array_map( static fn( string $type, int $n ): array => [ $year12. $e12['number']. '-'. $n. '.'. $type, $type, strlen( $bytes12[$type] ), hash( 'sha256', $bytes12[$type] ), $names12[$type] ], array_keys( $bytes12 ), range( 1, 4 ) ) );
check( 'the files are on the disk with the bytes that were sent, and nothing else lies there: no pending file is left behind', array_filter( $rows12, static fn( array $row ): bool => file_get_contents( ceAbs( $w12, $row['path'] ) ) !== $bytes12[$row['type']] ) === []
	&& ceLying( $w12 ) === array_map( static fn( array $row ): string => substr( $row['path'], strlen( '/data/crm/receipts' ) ), $rows12 ) );
$got12 = ceBody( $w12, $o12, 'crm-expenses/get', [ 'id' => $e12['id'] ] )['entry'] ?? [];
$list12 = ceBody( $w12, $o12, 'crm-expenses/list', [ 'year' => 2027 ] )['rows'] ?? [];
check( 'get names the files of the entry - id, type, bytes and name - and list says how many each entry has', ( $got12['files'] ?? [] ) === array_map( static fn( array $row ): array => [ 'id' => (int) $row['id'], 'type' => $row['type'], 'bytes' => (int) $row['bytes'], 'name' => $row['name'] ], $rows12 )
	&& ( $got12['version'] ?? 0 ) === 5 && array_column( $list12, 'files', 'id' ) === [ $e12['id'] => 4 ] && array_keys( $got12['files'][0] ?? [] ) === [ 'id', 'type', 'bytes', 'name' ] );
check( 'the number of the file is the next one that was not given: the files of one entry are numbered 1 to 4 in the order they came', array_column( $rows12, 'path' ) === array_map( static fn( int $n ): string => $year12. $e12['number']. '-'. $n. '.'. array_keys( $bytes12 )[$n - 1], range( 1, 4 ) ) );

$log12 = ceLog( $w12 );
check( 'each file is one line of the log with the number of the entry, and no line names a file', count( array_filter( $log12, static fn( string $line ): bool => str_contains( $line, 'Added a file to entry '. $e12['number'] ) ) ) === 4
	&& array_filter( $log12, static fn( string $line ): bool => array_filter( array_values( $names12 ), static fn( string $name ): bool => str_contains( $line, $name ) ) !== [] ) === [] );
ceQuiet( 'no warning or notice of PHP was raised by the files that were taken' );

echo "\nThe attachments: what is refused\n";

$e2 = ceMake( $w12, $o12, [ 'subject' => 'Refusals' ] );
$before12 = $state12();
$refusals12 = [
	'a text file that is called invoice.pdf' => [ 'hello, this is no invoice', [ 'name' => 'invoice.pdf', 'type' => 'application/pdf' ], '400 crm_expenses_file_type file' ],
	'a page of HTML that is called invoice.pdf' => [ '<html><body><script>alert(1)</script></body></html>', [ 'name' => 'invoice.pdf', 'type' => 'application/pdf' ], '400 crm_expenses_file_type file' ],
	'a PDF mark that is not the first thing in the file' => [ "<!-- -->\n%PDF-1.4\n1 0 obj", [], '400 crm_expenses_file_type file' ],
	'a PDF mark after a line feed' => [ "\n%PDF-1.4\n1 0 obj", [], '400 crm_expenses_file_type file' ],
	'a drawing (SVG)' => [ '<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"><script>alert(1)</script></svg>', [ 'name' => 'a.svg', 'type' => 'image/svg+xml' ], '400 crm_expenses_file_type file' ],
	'a drawing with a declaration and a comment in front' => [ '<?xml version="1.0"?>'. "\n<!-- x -->\n". '<svg:svg xmlns:svg="http://www.w3.org/2000/svg"/>', [], '400 crm_expenses_file_type file' ],
	'a page of XHTML' => [ '<?xml version="1.0"?><html xmlns="http://www.w3.org/1999/xhtml"><body/></html>', [ 'name' => 'a.xml', 'type' => 'text/xml' ], '400 crm_expenses_file_type file' ],
	'an XML file with a DOCTYPE' => [ '<?xml version="1.0"?><!DOCTYPE note SYSTEM "http://example.org/note.dtd"><note/>', [ 'name' => 'a.xml', 'type' => 'text/xml' ], '400 crm_expenses_file_xml file' ],
	'an XML file with an entity' => [ '<?xml version="1.0"?><!DOCTYPE x [ <!ENTITY e "boom"> ]><x>&e;</x>', [ 'name' => 'a.xml' ], '400 crm_expenses_file_xml file' ],
	'an XML file with an entity and a doctype in lower case' => [ '<x><!entity e "boom"></x>', [], '400 crm_expenses_file_xml file' ],
	'an XML file in UTF-16' => [ mb_convert_encoding( '<?xml version="1.0"?><a/>', 'UTF-16LE', 'UTF-8' ), [ 'name' => 'a.xml' ], '400 crm_expenses_file_xml file' ],
	'an XML file that is no UTF-8' => [ "<a>\xE4\xF6\xFC</a>", [ 'name' => 'a.xml' ], '400 crm_expenses_file_xml file' ],
	'a file that starts as a JPEG does and is none' => [ "\xFF\xD8\xFF\xE0 and nothing a decoder reads", [ 'name' => 'a.jpg', 'type' => 'image/jpeg' ], '400 crm_expenses_file_type file' ],
	'a file that starts as a PNG does and is none' => [ "\x89PNG\r\n\x1A\n and nothing a decoder reads", [ 'name' => 'a.png', 'type' => 'image/png' ], '400 crm_expenses_file_type file' ],
	'a PNG that says in its head that it has 36 million pixels' => [ cePngHead( 6000, 6000 ), [ 'name' => 'a.png', 'type' => 'image/png' ], '400 crm_expenses_file_pixels file' ],
	'a JPEG that says in its head that it has 100 million pixels' => [ ceJpegHead( 10000, 10000 ), [ 'name' => 'a.jpg', 'type' => 'image/jpeg' ], '400 crm_expenses_file_pixels file' ],
	'a file with nothing in it' => [ '', [ 'name' => 'a.pdf' ], '400 upload_missing file' ],
	'a file of one byte more than the server takes' => [ cePdf(). str_repeat( 'a', $limit12 ), [ 'name' => 'big.pdf' ], '413 crm_expenses_file_too_large file' ],
];
$said12 = [];

foreach( $refusals12 as $why => [ $bytes, $part, $word ] ) {

	$got = $word12( ceUpload( $w12, $o12, [ 'id' => $e2['id'], 'version' => $e2['version'] ], ceTmp( $bytes ), $part ) );
	$said12[$why] = $got === $word ? true : $got;
}

check( 'every file that is none of the four types is refused at the field with a code of its own - and one that only says it is - and none of them changes a row, a file on the disk or a version: '. implode( '; ', array_keys( array_filter( $said12, static fn( mixed $one ): bool => $one !== true ) ) ), array_filter( $said12, static fn( mixed $one ): bool => $one !== true ) === [] && $state12() === $before12 );
check( 'the mark of a PDF is looked for at the very first byte only: a file with a page in front of it is no PDF, whatever it is called', ceUploaded( $w12, $o12, $e2, "\n%PDF-1.4 x", [ 'name' => 'a.pdf' ] ) === '400 crm_expenses_file_type' && ceUploaded( $w12, $o12, $e2, " %PDF-1.4 x" ) === '400 crm_expenses_file_type' && $state12() === $before12 );
$params12 = ceUpload( $w12, $o12, [ 'id' => $e2['id'], 'version' => $e2['version'] ], ceTmp( cePdf(). str_repeat( 'a', $limit12 ) ) );
check( 'a file over the limit of the server is 413 and names the limit in megabytes, and the picture over the limit of pixels names the megapixels', ( $params12[1]['params'] ?? [] ) === [ \Nino\Images::megabytes( $limit12 ) ] && ( ceUpload( $w12, $o12, [ 'id' => $e2['id'], 'version' => $e2['version'] ], ceTmp( cePngHead( 6000, 6000 ) ) )[1]['params'] ?? [] ) === [ \Nino\Images::MAX_SOURCE_PIXELS / 1000000 ] );

$kind12 = static fn( string $bytes ): array => \Nino\Modules\CrmExpenses\Receipts::kind( ceTmp( $bytes ) );
check( 'an XML file of more than 2 MB is refused, and one of exactly 2 MB is read as XML - the file is never parsed', ( $kind12( '<a>'. str_repeat( 'x', \Nino\Modules\CrmExpenses\Receipts::XML_BYTES - 7 ). '</a>' )['type'] ?? '' ) === 'xml'
	&& ( $kind12( '<a>'. str_repeat( 'x', \Nino\Modules\CrmExpenses\Receipts::XML_BYTES - 6 ). '</a>' )['refused']['code'] ?? '' ) === 'crm_expenses_file_xml' );

$part12 = [ 'name' => 'photo.png', 'type' => 'image/png' ];
[ $status, $body ] = ceAttach( $w12, $o12, $e2, cePdf(), $part12 );
check( 'a PDF that is called photo.png and was sent as image/png is a PDF: the type is the one of the bytes, and so is the end of the name on the disk', $status === 200 && ( $body['file']['type'] ?? '' ) === 'pdf' && str_ends_with( (string) ( ceFiles( $w12 )[4]['path'] ?? '' ), '.pdf' ) && ( $body['file']['name'] ?? '' ) === 'photo.png' );
$e2 = $body['entry'] ?? $e2;

$long12 = "../../etc/passwd\0 \\evil\r\n\u{202E}". str_repeat( 'é', 200 ). '.pdf';
[ $status, $body ] = ceAttach( $w12, $o12, $e2, cePdf(), [ 'name' => $long12 ] );
$stored12 = (string) ( ceFiles( $w12 )[5]['name'] ?? '' );
$e2 = $body['entry'] ?? $e2;
check( 'the name the browser gave is text for display only: cut to 120 characters, with no slash, no backslash, no control character and no null byte in it - and no part of it is in a path on the disk', $status === 200 && $stored12 !== '' && mb_strlen( $stored12 ) <= 120 && preg_match( '/[\p{Cc}\p{Cf}\/\\\\]/u', $stored12 ) !== 1
	&& str_starts_with( $stored12, '....etcpasswd' ) && array_filter( ceLying( $w12 ), static fn( string $name ): bool => preg_match( '~^/2027/B2027-[0-9]{4}-[1-9][0-9]*\.(pdf|jpg|png|xml)$~D', $name ) !== 1 ) === [] && is_dir( dirname( ceAbs( $w12, '/data/crm/receipts' ) ). '/etc' ) === false );

$state12b = $state12();
$bad12 = [
	'an upload that is cut off' => [ [ 'error' => UPLOAD_ERR_PARTIAL ], '400 upload_partial file' ],
	'an upload over the limit that php has' => [ [ 'error' => UPLOAD_ERR_INI_SIZE ], '413 upload_too_large file' ],
	'an upload that php could not store' => [ [ 'error' => UPLOAD_ERR_NO_TMP_DIR ], '500 upload_server file' ],
];

foreach( $bad12 as $why => [ $part, $word ] )
	check( "$why is answered with the word of the kernel and writes nothing", $word12( ceUpload( $w12, $o12, [ 'id' => $e2['id'], 'version' => $e2['version'] ], ceTmp( cePdf() ), $part ) ) === $word && $state12() === $state12b );

check( 'a post with no part file at all is 400 upload_missing and writes nothing', $word12( ceUpload( $w12, $o12, [ 'id' => $e2['id'], 'version' => $e2['version'] ], null ) ) === '400 upload_missing file' && $state12() === $state12b );
check( 'a part file that names a file that is not there is 400 upload_missing too: the path is never read as the browser gave it', $word12( ceUpload( $w12, $o12, [ 'id' => $e2['id'], 'version' => $e2['version'] ], ceTmp( 'x' ), [ 'tmp_name' => '/nonexistent/'. bin2hex( random_bytes( 4 ) ) ] ) ) === '400 upload_missing file'
	&& $word12( ceUpload( $w12, $o12, [ 'id' => $e2['id'], 'version' => $e2['version'] ], ceTmp( 'x' ), [ 'tmp_name' => ceTmp( 'x' ). "\0.pdf" ] ) ) === '400 upload_missing file' && $state12() === $state12b );

echo "\nThe attachments: the entry, the version, the permissions\n";

$state12c = $state12();
check( 'a file for an entry that is not there is 404, for an id that is none is 400, and a post with no version or with a version that is none is 400 - nothing is written', $word12( ceUpload( $w12, $o12, [ 'id' => 999999, 'version' => 1 ], ceTmp( cePdf() ) ) ) === '404 crm_expenses_unknown id'
	&& $word12( ceUpload( $w12, $o12, [ 'id' => 'x', 'version' => 1 ], ceTmp( cePdf() ) ) ) === '400 crm_expenses_id id' && $word12( ceUpload( $w12, $o12, [ 'id' => $e2['id'] ], ceTmp( cePdf() ) ) ) === '400 crm_expenses_format version'
	&& $word12( ceUpload( $w12, $o12, [ 'id' => $e2['id'], 'version' => '1.5' ], ceTmp( cePdf() ) ) ) === '400 crm_expenses_format version' && $state12() === $state12c );
[ $status, $body ] = ceUpload( $w12, $o12, [ 'id' => $e2['id'], 'version' => 1 ], ceTmp( cePdf() ) );
check( 'a window that read the entry before a file was added names an old version: 409 crm_expenses_changed with the entry as it is, its files and its version - and nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'crm_expenses_changed' && ( $body['entry']['version'] ?? 0 ) === $e2['version'] && count( $body['entry']['files'] ?? [] ) === count( $e2['files'] ?? [] )
	&& $state12() === $state12c );
$void12 = ceMake( $w12, $o12, [ 'subject' => 'Cancelled' ] );
ceTry( $w12, 'UPDATE entries SET state = \'void\' WHERE id = '. $void12['id'] );
$state12d = $state12();
check( 'a cancelled entry takes no file: 409 crm_expenses_void, and nothing is written, no pending file included', $word12( ceUpload( $w12, $o12, [ 'id' => $void12['id'], 'version' => 1 ], ceTmp( cePdf() ) ) ) === '409 crm_expenses_void' && $state12() === $state12d );

$sample12 = static fn( string $mail ): array => ceUpload( $w12, $S12[$mail] ?? null, [ 'id' => $e2['id'], 'version' => $e2['version'] ], ceTmp( cePdf() ) );
$refused12 = [];

foreach( [ 'plain@example.org', 'crm@example.org', 'panel@example.org' ] as $mail )
	$refused12[$mail] = $word12( $sample12( $mail ) );

check( 'an account with no permission, one with the permission of the CRM alone and one with the permission of the package alone are refused 403 not_allowed at the upload, and nothing is written', ceUnique( $refused12 ) === [ '403 not_allowed' ] && $state12() === $state12d );
check( 'a visitor with no session is refused 401 and a post with no token 403, and nothing is written', ceUpload( $w12, null, [ 'id' => $e2['id'], 'version' => $e2['version'] ], ceTmp( cePdf() ) )[0] === 401 && ceUpload( $w12, $o12, [ 'id' => $e2['id'], 'version' => $e2['version'] ], ceTmp( cePdf() ), [], [ 'token' => '' ] )[0] === 403 && $state12() === $state12d );
ceQuiet( 'no warning or notice of PHP was raised by the refusals' );

echo "\nThe attachments: five at most, and the numbers of the files\n";

$e5 = ceMake( $w12, $o12, [ 'subject' => 'Five' ] );
$stay12 = [];

for( $i = 1; $i <= 5; $i++ ) {

	$sent = cePdf();
	[ $status, $body ] = ceAttach( $w12, $o12, $e5, $sent, [ 'name' => "n$i.pdf" ] );
	$stay12[$i] = [ $status, $body['file']['id'] ?? 0, $sent ];
	$e5 = $body['entry'] ?? $e5;
}

$before12 = $state12();
check( 'an entry has five files at most: the five are taken, with the version of the entry one more each time', array_column( $stay12, 0 ) === [ 200, 200, 200, 200, 200 ] && $e5['version'] === 6 && count( $e5['files'] ) === 5 );
check( 'the sixth file is refused 409 crm_expenses_file_limit with the number five, and nothing is written - not a row, not a file on the disk, not a version', $word12( ceUpload( $w12, $o12, [ 'id' => $e5['id'], 'version' => $e5['version'] ], ceTmp( cePdf() ) ) ) === '409 crm_expenses_file_limit file'
	&& ( ceUpload( $w12, $o12, [ 'id' => $e5['id'], 'version' => $e5['version'] ], ceTmp( cePdf() ) )[1]['params'] ?? [] ) === [ \Nino\Modules\CrmExpenses\Receipts::MAX ] && $state12() === $before12 );

$five12 = static fn( int $n ): string => $year12. $e5['number']. '-'. $n. '.pdf';
$take12 = static fn( array $entry, int $file ): array => ceBody( $w12, $o12, 'crm-expenses/file-remove', [ 'id' => $entry['id'], 'file' => $file, 'version' => $entry['version'] ] );
$answer12 = $take12( $e5, $stay12[5][1] );
$e5 = $answer12['entry'] ?? $e5;
check( 'a file is taken from an entry: the row, the file on the disk and one number of the list of files go, the version is one more, and the other four are as they were', ( $answer12['removed'] ?? false ) === true && $e5['version'] === 7 && count( $e5['files'] ) === 4 && is_file( ceAbs( $w12, $five12( 5 ) ) ) === false
	&& array_filter( [ 1, 2, 3, 4 ], static fn( int $n ): bool => file_get_contents( ceAbs( $w12, $five12( $n ) ) ) !== $stay12[$n][2] ) === [] && count( array_filter( ceFiles( $w12 ), static fn( array $row ): bool => $row['entry_id'] === $e5['id'] ) ) === 4 );
check( 'the line of the log for it has the number of the entry and no name of a file', count( array_filter( ceLog( $w12 ), static fn( string $line ): bool => str_contains( $line, 'Removed a file from entry '. $e5['number'] ) ) ) === 1 && array_filter( ceLog( $w12 ), static fn( string $line ): bool => str_contains( $line, 'n5.pdf' ) ) === [] );

$new12 = cePdf();
[ $status, $body ] = ceAttach( $w12, $o12, $e5, $new12, [ 'name' => 'replaced.pdf' ] );
$e5 = $body['entry'] ?? $e5;
check( 'after a file was taken the entry takes another: the limit counts files, and the number is the one that was free - the file of the new row is at the name the old one had and holds the new bytes', $status === 200 && file_get_contents( ceAbs( $w12, $five12( 5 ) ) ) === $new12 && count( $e5['files'] ) === 5 );

// Files that lie where a number was given before: a file that a process left when it died before it deleted it, and one that a restored backup brings back
$take12( $e5, (int) end( $e5['files'] )['id'] );
$e5 = ceBody( $w12, $o12, 'crm-expenses/get', [ 'id' => $e5['id'] ] )['entry'];
ceLay( $w12, $year12. $e5['number']. '-5.jpg', 'left behind, a JPEG' );
ceLay( $w12, $year12. $e5['number']. '-6.pdf', 'left behind, a PDF' );
$mine12 = cePdf();
[ $status, $body ] = ceAttach( $w12, $o12, $e5, $mine12, [ 'name' => 'seven.pdf' ] );
$e5 = $body['entry'] ?? $e5;
check( 'a number that has a file on the disk - whatever its type - is given to no second file: the file goes to the next free number, and the files that lay there are as they were', $status === 200 && ( ceFiles( $w12 )[count( ceFiles( $w12 ) ) - 1]['path'] ?? '' ) === $five12( 7 ) && file_get_contents( ceAbs( $w12, $five12( 7 ) ) ) === $mine12
	&& file_get_contents( ceAbs( $w12, $year12. $e5['number']. '-5.jpg' ) ) === 'left behind, a JPEG' && file_get_contents( ceAbs( $w12, $year12. $e5['number']. '-6.pdf' ) ) === 'left behind, a PDF' );

// A row whose file is gone from the disk keeps its number: the next file does not take it, whatever lies at the names below it
$e5 = $take12( $e5, (int) end( $e5['files'] )['id'] )['entry'] ?? $e5;
unlink( ceAbs( $w12, $five12( 3 ) ) );
$rowsBefore = array_column( ceRows( $w12, 'SELECT path FROM entry_files WHERE entry_id = '. $e5['id'] ), 'path' );
[ $status, $body ] = ceAttach( $w12, $o12, $e5, cePdf(), [ 'name' => 'nine.pdf' ] );
$rowsAfter = array_column( ceRows( $w12, 'SELECT path FROM entry_files WHERE entry_id = '. $e5['id'] ), 'path' );
$e5 = $body['entry'] ?? $e5;
check( 'a row whose file is gone from the disk keeps its number: the next file is numbered after the highest number the rows have - not after the first name that is free - and two rows never have one path', $status === 200 && count( $rowsAfter ) === count( $rowsBefore ) + 1 && count( array_unique( $rowsAfter ) ) === count( $rowsAfter )
	&& array_values( array_diff( $rowsAfter, $rowsBefore ) ) === [ $five12( 7 ) ] );

$other12 = ceMake( $w12, $o12, [ 'subject' => 'Another' ] );
[ , $bodyOther ] = ceAttach( $w12, $o12, $other12, cePdf() );
$otherFile = (int) ( $bodyOther['file']['id'] ?? 0 );
$otherEntry = $bodyOther['entry'] ?? $other12;
$state12e = $state12();
$errors12 = [
	'a file that is none' => $word12( cePost( $w12, $o12, 'crm-expenses/file-remove', [ 'id' => $e5['id'], 'file' => 999999, 'version' => $e5['version'] ] ) ),
	'a file of another entry' => $word12( cePost( $w12, $o12, 'crm-expenses/file-remove', [ 'id' => $e5['id'], 'file' => $otherFile, 'version' => $e5['version'] ] ) ),
	'a file with no number' => $word12( cePost( $w12, $o12, 'crm-expenses/file-remove', [ 'id' => $e5['id'], 'version' => $e5['version'] ] ) ),
	'an old version' => $word12( cePost( $w12, $o12, 'crm-expenses/file-remove', [ 'id' => $e5['id'], 'file' => $e5['files'][0]['id'], 'version' => 1 ] ) ),
	'no version' => $word12( cePost( $w12, $o12, 'crm-expenses/file-remove', [ 'id' => $e5['id'], 'file' => $e5['files'][0]['id'] ] ) ),
	'an entry that is not there' => $word12( cePost( $w12, $o12, 'crm-expenses/file-remove', [ 'id' => 999999, 'file' => 1, 'version' => 1 ] ) ),
	'a cancelled entry' => $word12( cePost( $w12, $o12, 'crm-expenses/file-remove', [ 'id' => $void12['id'], 'file' => 1, 'version' => 1 ] ) ),
];
check( 'a file is not taken that is none, that belongs to another entry, with an old version or no version, from an entry that is not there or cancelled: each has its code, and nothing is written - the file of the other entry stays', $errors12 === [ 'a file that is none' => '404 crm_expenses_file_unknown file', 'a file of another entry' => '404 crm_expenses_file_unknown file', 'a file with no number' => '400 crm_expenses_id file',
	'an old version' => '409 crm_expenses_changed', 'no version' => '400 crm_expenses_format version', 'an entry that is not there' => '404 crm_expenses_unknown id', 'a cancelled entry' => '409 crm_expenses_void' ] && $state12() === $state12e );
$denied12 = [];

foreach( [ 'plain@example.org', 'crm@example.org', 'panel@example.org' ] as $mail )
	$denied12[] = $word12( cePost( $w12, $S12[$mail], 'crm-expenses/file-remove', [ 'id' => $e5['id'], 'file' => $e5['files'][0]['id'], 'version' => $e5['version'] ] ) );

check( 'an account without one of the two permissions does not take a file: 403 not_allowed, and nothing is written', ceUnique( $denied12 ) === [ '403 not_allowed' ] && $state12() === $state12e );

echo "\nThe attachments: the entry is deleted, the year is handed over\n";

$del = $e5;
$paths12 = array_map( static fn( array $row ): string => $row['path'], array_filter( ceFiles( $w12 ), static fn( array $row ): bool => $row['entry_id'] === $del['id'] ) );
$deleted = cePost( $w12, $o12, 'crm-expenses/delete', [ 'id' => $del['id'], 'version' => $del['version'] ] );
check( 'an entry that no handover covers is deleted for good with its files: the rows of the files and of the entry and each file on the disk are gone - the stray files that lay at other numbers of it are none of the entry and stay', $deleted[0] === 200 && ( $deleted[1]['deleted'] ?? false ) === true && ceRows( $w12, 'SELECT id FROM entry_files WHERE entry_id = '. $del['id'] ) === []
	&& $paths12 !== [] && array_filter( $paths12, static fn( string $path ): bool => file_exists( ceAbs( $w12, $path ) ) === true ) === [] && is_file( ceAbs( $w12, $year12. $del['number']. '-5.jpg' ) ) === true && ceRows( $w12, 'SELECT id FROM entry_files WHERE entry_id = '. $otherEntry['id'] ) !== [] );
check( 'the line of the log for it names the number and no file', array_filter( ceLog( $w12 ), static fn( string $line ): bool => str_contains( $line, 'Deleted entry '. $del['number'] ) ) !== [] && array_filter( ceLog( $w12 ), static fn( string $line ): bool => str_contains( $line, '.pdf' ) || str_contains( $line, 'replaced' ) ) === [] );

ceTry( $w12, 'DELETE FROM handovers' );
ceTry( $w12, 'INSERT INTO handovers ( year, at, by, entries, income, expenses ) VALUES ( 2027, \'2027-03-09T00:00:00Z\', \'x\', 1, 0, 0 )' );
$e6 = ceMake( $w12, $o12, [ 'subject' => 'After an early handover' ] );
[ , $body ] = ceAttach( $w12, $o12, $e6, cePdf(), [ 'name' => 'six.pdf' ] );
$e6 = $body['entry'] ?? $e6;
$e6b = ceBody( $w12, $o12, 'crm-expenses/file-remove', [ 'id' => $e6['id'], 'file' => $e6['files'][0]['id'], 'version' => $e6['version'] ] );
check( 'a handover that came before the entry was made does not cover it: its file is taken', ( $e6b['removed'] ?? false ) === true && ( $e6b['entry']['files'] ?? [ 1 ] ) === [] );
ceTry( $w12, 'DELETE FROM handovers' );
$e7 = ceMake( $w12, $o12, [ 'subject' => 'To be handed over' ] );
$sevenBytes = cePdf();
[ , $body ] = ceAttach( $w12, $o12, $e7, $sevenBytes, [ 'name' => 'seven.pdf' ] );
$e7 = $body['entry'] ?? $e7;
ceTry( $w12, 'INSERT INTO handovers ( year, at, by, entries, income, expenses ) VALUES ( 2027, \'2027-03-11T00:00:00Z\', \'x\', 1, 0, 0 )' );
$state12f = $state12();
$handed = cePost( $w12, $o12, 'crm-expenses/file-remove', [ 'id' => $e7['id'], 'file' => $e7['files'][0]['id'], 'version' => $e7['version'] ] );
check( 'a handover of the year that came after the entry was made keeps its files: taking one is 409 crm_expenses_handed_over, and the row, the file and the version are as they were', $word12( $handed ) === '409 crm_expenses_handed_over file' && $state12() === $state12f
	&& file_get_contents( ceAbs( $w12, ceFiles( $w12 )[count( ceFiles( $w12 ) ) - 1]['path'] ) ) === $sevenBytes );
[ $status, $body ] = ceAttach( $w12, $o12, $e7, cePdf(), [ 'name' => 'eight.pdf' ] );
$e7 = $body['entry'] ?? $e7;
check( 'a file may still be added to an entry of a year that was handed over, as a change may', $status === 200 && count( $e7['files'] ?? [] ) === 2 );
$voided = cePost( $w12, $o12, 'crm-expenses/delete', [ 'id' => $e7['id'], 'version' => $e7['version'] ] );
check( 'deleting such an entry cancels it, and its files and the rows of them stay: 200 voided, two files on the disk', ( $voided[1]['voided'] ?? false ) === true && count( ceRows( $w12, 'SELECT id FROM entry_files WHERE entry_id = '. $e7['id'] ) ) === 2
	&& array_filter( ceRows( $w12, 'SELECT path FROM entry_files WHERE entry_id = '. $e7['id'] ), static fn( array $row ): bool => is_file( ceAbs( $w12, $row['path'] ) ) === false ) === [] );
ceTry( $w12, 'DELETE FROM handovers' );
ceQuiet( 'no warning or notice of PHP was raised by the numbers, the deletions and the handovers' );

echo "\nThe attachments: the list and the filter\n";

[ $w13, $S13 ] = ceWorld( 'filter' );
$o13 = $S13['books@example.org'];
$expecting = array_values( array_filter( \Nino\Modules\CrmExpenses\Categories::all(), static fn( array $category ): bool => $category['kind'] === 'expense' && $category['receipt'] === true ) )[0]['key'];
$without = array_values( array_filter( \Nino\Modules\CrmExpenses\Categories::all(), static fn( array $category ): bool => $category['kind'] === 'expense' && $category['receipt'] === false ) )[0]['key'];
$incomeKey = array_values( array_filter( \Nino\Modules\CrmExpenses\Categories::all(), static fn( array $category ): bool => $category['kind'] === 'income' && $category['receipt'] === true ) )[0]['key'];
$a13 = ceMake( $w13, $o13, [ 'subject' => 'No file', 'category' => $expecting ] );
$b13 = ceMake( $w13, $o13, [ 'subject' => 'Has a file', 'category' => $expecting ] );
$c13 = ceMake( $w13, $o13, [ 'subject' => 'Expects none', 'category' => $without ] );
$d13 = ceMake( $w13, $o13, [ 'subject' => 'Income, no file', 'kind' => 'income', 'category' => $incomeKey ] );
$f13 = ceMake( $w13, $o13, [ 'subject' => 'Cancelled, no file', 'category' => $expecting ] );
ceTry( $w13, 'UPDATE entries SET state = \'void\' WHERE id = '. $f13['id'] );
ceAttach( $w13, $o13, $b13, cePdf() );
$subjects13 = static fn( array $filter ): array => ( static function() use ( $w13, $o13, $filter ): array { $rows = array_column( ceBody( $w13, $o13, 'crm-expenses/list', [ 'year' => 2027 ] + $filter )['rows'] ?? [], 'subject' ); sort( $rows ); return $rows; } )();
check( 'the filter without a file lists the entries whose category expects a file and that have none - an entry with a file and one whose category expects none are not in it', $subjects13( [ 'files' => 'none' ] ) === [ 'Cancelled, no file', 'Income, no file', 'No file' ] );
check( 'it works with the other filters: the state, the kind', $subjects13( [ 'files' => 'none', 'state' => 'active' ] ) === [ 'Income, no file', 'No file' ] && $subjects13( [ 'files' => 'none', 'kind' => 'expense' ] ) === [ 'Cancelled, no file', 'No file' ] && count( $subjects13( [] ) ) === 5 );
check( 'the sums are of the entries the filter lists, and a list without the filter has the count of files of each entry', ( ceBody( $w13, $o13, 'crm-expenses/list', [ 'year' => 2027, 'files' => 'none' ] )['sums']['count'] ?? 0 ) === 3
	&& ( static function() use ( $w13, $o13 ): array { $counts = array_column( ceBody( $w13, $o13, 'crm-expenses/list', [ 'year' => 2027 ] )['rows'] ?? [], 'files', 'subject' ); ksort( $counts ); return $counts; } )() === [ 'Cancelled, no file' => 0, 'Expects none' => 0, 'Has a file' => 1, 'Income, no file' => 0, 'No file' => 0 ] );
$bad13 = [];

foreach( [ 'all', '', 1, true, null, [ 'none' ], 'NONE' ] as $value )
	$bad13[] = $word12( cePost( $w13, $o13, 'crm-expenses/list', [ 'year' => 2027, 'files' => $value ] ) );

check( 'a value of the filter that is none - another word, an empty one, a number, a flag, null, a list - is 400 crm_expenses_filter with the field files: an empty choice is no filter', ceUnique( $bad13 ) === [ '400 crm_expenses_filter files' ] );
check( 'a category is expected to have a file or not as the list of the code says: every category answers it, and the surface is given it with the others', array_filter( \Nino\Modules\CrmExpenses\Categories::all(), static fn( array $category ): bool => is_bool( $category['receipt'] ) === false ) === []
	&& \Nino\Modules\CrmExpenses\Categories::expecting() === array_column( array_filter( \Nino\Modules\CrmExpenses\Categories::all(), static fn( array $category ): bool => $category['receipt'] === true ), 'key' ) && in_array( $without, \Nino\Modules\CrmExpenses\Categories::expecting(), true ) === false );

echo "\nThe attachments: the route\n";

$rows12 = array_values( array_filter( ceFiles( $w12 ), static fn( array $row ): bool => $row['entry_id'] === $e12['id'] ) );
$id12 = static fn( string $type ): int => (int) array_values( array_filter( $rows12, static fn( array $row ): bool => $row['type'] === $type ) )[0]['id'];
$types12 = [ 'pdf' => [ 'application/pdf', 'inline' ], 'png' => [ 'image/png', 'inline' ], 'jpg' => [ 'image/jpeg', 'inline' ], 'xml' => [ 'application/octet-stream', 'attachment' ] ];
$route12 = [];
$expectedRoute = [];
$headers12 = [];

foreach( $types12 as $type => [ $mime, $how ] ) {

	[ $status, $headers, $body ] = ceReceipt( $w12, $id12( $type ), $o12 );
	[ $statusSaved, $headersSaved ] = ceReceipt( $w12, $id12( $type ), $o12, '?download=1' );
	$n = array_search( $type, array_keys( $bytes12 ), true ) + 1;
	$route12[$type] = [ $status, $body === $bytes12[$type], $headers['Content-Type'] ?? '', $headers['Content-Disposition'] ?? '', $statusSaved, $headersSaved['Content-Disposition'] ?? '' ];
	$headers12[$type] = [ $headers, $headersSaved ];
	$expectedRoute[$type] = [ 200, true, $mime, $how. '; filename="'. $e12['number']. '-'. $n. '.'. $type. '"', 200, 'attachment; filename="'. $e12['number']. '-'. $n. '.'. $type. '"' ];
}

check( 'the route hands out each file to the account that has both permissions: the bytes that were sent, the type of the row (an XML file as application/octet-stream), shown for a PDF and the pictures and saved for the XML file, saved for all with download=1, and under the number of the entry and of the file - never the name of the browser', $route12 === $expectedRoute );
check( 'every answer of it - a file, with or without download=1 - is not stored, never read as another type, and a page that may load nothing and has no origin', array_filter( array_merge( ...array_values( $headers12 ) ), static fn( array $headers ): bool => ( $headers['Cache-Control'] ?? '' ) !== 'private, no-store' || ( $headers['X-Content-Type-Options'] ?? '' ) !== 'nosniff' || ( $headers['Content-Security-Policy'] ?? '' ) !== "default-src 'none'; sandbox" ) === [] );

$pdfId = $id12( 'pdf' );
$unknown12 = ceReceipt( $w12, 999999, $o12 );
$sameAs = [];

foreach( [ 'a visitor' => [ $pdfId, null ], 'an account with the permission of the CRM alone' => [ $pdfId, $S12['crm@example.org'] ], 'an account with the permission of the package alone' => [ $pdfId, $S12['panel@example.org'] ], 'an account with none' => [ $pdfId, $S12['plain@example.org'] ],
	'an id that is not a number' => [ 'abc', $o12 ], 'an id of 0' => [ '0', $o12 ], 'an id with a zero in front' => [ '0'. $pdfId, $o12 ], 'an id with a letter behind it' => [ $pdfId. 'x', $o12 ], 'an id of eleven digits' => [ '12345678901', $o12 ] ] as $who => [ $id, $session ] )
	$sameAs[$who] = ceReceipt( $w12, $id, $session ) === $unknown12;

check( 'the route says the same - 404, with the same headers and the same body - to a visitor, to an account that lacks one of the two permissions, for an id that is none and for a file nobody has: it says nothing of what exists', $unknown12[0] === 404 && array_keys( array_filter( $sameAs, static fn( bool $same ): bool => $same === false ) ) === [] );
check( 'and the 404 has the headers of the route too', ( $unknown12[1]['Content-Security-Policy'] ?? '' ) === "default-src 'none'; sandbox" && ( $unknown12[1]['X-Content-Type-Options'] ?? '' ) === 'nosniff' && ( $unknown12[1]['Cache-Control'] ?? '' ) === 'private, no-store' );
$hostRequest = ceRequest( $w12, $o12 );
check( 'the route is the owner\'s on the host of the CRM and on no other: it is a path of the CRM and it is not one that is shared with the other hosts of the project', \Nino\Modules\Crm\Hosts::page( '/crm/receipt/1' ) === true && \Nino\Modules\Crm\Hosts::shared( $hostRequest, '/crm/receipt/1' ) === false );

$pdfRow = array_values( array_filter( $rows12, static fn( array $row ): bool => $row['type'] === 'pdf' ) )[0];
$pdfFile = ceAbs( $w12, $pdfRow['path'] );
$pdfBytes = (string) file_get_contents( $pdfFile );
file_put_contents( $pdfFile, substr_replace( $pdfBytes, 'X', 12, 1 ) );
$changed12 = ceReceipt( $w12, $pdfId, $o12 );
check( 'a file that was changed by hand is not handed out - same size, one byte other: 409, and nothing of its bytes is in the answer', $changed12[0] === 409 && str_contains( $changed12[2], 'X' ) === false && str_contains( $changed12[2], '%PDF' ) === false && ( $changed12[1]['Content-Security-Policy'] ?? '' ) === "default-src 'none'; sandbox" );
file_put_contents( $pdfFile, $pdfBytes );
check( 'and is handed out when its bytes are the ones of the row', ceReceipt( $w12, $pdfId, $o12 )[0] === 200 );
unlink( $pdfFile );
$missing12 = ceReceipt( $w12, $pdfId, $o12 );
$wordMissing = (string) ( ( include dirname( __DIR__ ). '/Surface/text/de_DE.php' )['error.crm_expenses_file_missing'] ?? '' );
check( 'a file that is not there is 409 with the sentence that says so - the row stands, and no other file is sent', $missing12[0] === 409 && $missing12[2] === $wordMissing && $wordMissing !== '' );
$warnings12 = ninoWarnings();
check( 'and it is a warning of PHP that names the entry', count( array_filter( $warnings12, static fn( mixed $line ): bool => str_contains( (string) json_encode( $line ), $e12['number'] ) ) ) >= 1 );
file_put_contents( $pdfFile, $pdfBytes );
ceTry( $w12, 'INSERT INTO entry_files ( entry_id, path, sha256, bytes, type, name, created ) VALUES ( '. $e12['id']. ', \'receipts/2027/hand.pdf\', :hash, 3, \'pdf\', \'hand.pdf\', \'2027-03-10T10:00:00Z\' )', [ 'hash' => hash( 'sha256', 'hand' ) ] );
$handRow = (int) ceRows( $w12, 'SELECT id FROM entry_files WHERE path = \'receipts/2027/hand.pdf\'' )[0]['id'];
$outside = ceLay( $w12, '/receipts/2027/hand.pdf', 'hand' );
check( 'a row whose path is not one the package writes - made by hand - is not handed out, whatever lies there: 404', ceReceipt( $w12, $handRow, $o12 )[0] === 404 );
ceTry( $w12, 'DELETE FROM entry_files WHERE id = '. $handRow );
unlink( $outside );
$gone12 = $take12( ceBody( $w12, $o12, 'crm-expenses/get', [ 'id' => $e12['id'] ] )['entry'], $id12( 'png' ) );
check( 'a file whose row is gone is a file nobody has: the same 404 as for an id that is none, and the other files of the entry are handed out as before', ( $gone12['removed'] ?? false ) === true && ceReceipt( $w12, $id12( 'png' ), $o12 ) === $unknown12 && ceReceipt( $w12, $id12( 'jpg' ), $o12 )[0] === 200 );
ceQuiet( 'no warning or notice of PHP was raised by the route' );

echo "\nThe attachments: a process that died, a name that is taken\n";

$e8 = ceMake( $w12, $o12, [ 'subject' => 'Died after the commit' ] );
$died12 = cePdf();
$tmp12 = ceTmp( $died12 );
$a8 = ceRequest( $w12, $o12 );
$staged12 = \Nino\Modules\CrmExpenses\Receipts::stage( $a8, $tmp12, $e8['year'], $e8['number'] );
$made8 = $staged12 === null ? [] : \Nino\Modules\CrmExpenses\Entries::addFile( $a8, $e8['id'], $e8['version'], $staged12 + [ 'type' => 'pdf', 'name' => 'died.pdf', 'year' => $e8['year'], 'number' => $e8['number'] ] );
\Nino\Modules\Crm\Db::close( $a8 );
$lying12 = array_values( array_filter( ceLying( $w12 ), static fn( string $name ): bool => str_contains( $name, $e8['number'] ) ) );
check( 'a process that dies between the commit and the name leaves the row and the file under a pending name: the number of the entry, then .pending- and twelve hexadecimal digits - and no file at the name of the row', isset( $made8['path'] ) === true && count( $lying12 ) === 1 && preg_match( '~^/2027/'. $e8['number']. '\.pending-[0-9a-f]{12}$~D', $lying12[0] ) === 1
	&& is_file( ceAbs( $w12, $made8['path'] ) ) === false );
[ $status, , $served ] = ceReceipt( $w12, (int) ( $made8['file']['id'] ?? 0 ), $o12 );
check( 'the first request for such a file gives it its name and hands it out: the bytes are the ones that were sent, the file lies at the name of its row, and no pending file is left', $status === 200 && $served === $died12 && is_file( ceAbs( $w12, (string) ( $made8['path'] ?? '' ) ) ) === true
	&& array_filter( ceLying( $w12 ), static fn( string $name ): bool => str_contains( $name, '.pending-' ) ) === [] );

// A pending file beside a row that is not the file of the row - another hash - gets no name, and the route hands out none of its bytes
$e11 = ceMake( $w12, $o12, [ 'subject' => 'A foreign pending file' ] );
$own11 = cePdf();
$a11b = ceRequest( $w12, $o12 );
$staged11 = \Nino\Modules\CrmExpenses\Receipts::stage( $a11b, ceTmp( $own11 ), $e11['year'], $e11['number'] );
$made11 = $staged11 === null ? [] : \Nino\Modules\CrmExpenses\Entries::addFile( $a11b, $e11['id'], $e11['version'], $staged11 + [ 'type' => 'pdf', 'name' => 'own.pdf', 'year' => $e11['year'], 'number' => $e11['number'] ] );
\Nino\Modules\Crm\Db::close( $a11b );
// The pending file of the row is taken away and another one, with other bytes, lies in its place
unlink( $staged11['pending'] ?? '' );
$foreign11 = ceLay( $w12, '/data/crm/receipts/2027/'. $e11['number']. '.pending-ffffffffffff', 'foreign bytes, not the file of the row' );
$route11 = ceReceipt( $w12, (int) ( $made11['file']['id'] ?? 0 ), $o12 );
ninoWarnings();
check( 'a pending file whose hash is not the one of the row gets no name: the route is 409 and none of its bytes is in the answer, no file lies at the name of the row, and the pending file is left as it was', $route11[0] === 409 && str_contains( $route11[2], 'foreign' ) === false
	&& is_file( ceAbs( $w12, (string) ( $made11['path'] ?? '' ) ) ) === false && is_file( $foreign11 ) === true && file_get_contents( $foreign11 ) === 'foreign bytes, not the file of the row' );
unlink( $foreign11 );

// A file that was staged and never got a row: the process died before the transaction
$pend = static fn( string $hex, string $bytes, int $age ): string => ( static function() use ( $w12, $hex, $bytes, $age ): string { $file = ceLay( $w12, '/data/crm/receipts/2027/B2027-0900.pending-'. $hex, $bytes ); touch( $file, time() - $age ); return $file; } )();
$old12 = $pend( 'aaaaaaaaaaaa', 'staged, old, and no row has it', 7200 );
$young12 = $pend( 'bbbbbbbbbbbb', 'staged, young, and no row has it', 10 );
$known12 = $pend( 'cccccccccccc', $died12, 7200 );
$odd12 = ceLay( $w12, '/data/crm/receipts/2027/notes.txt', 'mine' );
touch( $odd12, time() - 7200 );
$e9 = ceMake( $w12, $o12, [ 'subject' => 'Purges' ] );
ceAttach( $w12, $o12, $e9, cePdf() );
check( 'the next upload deletes what no row waits for and is older than an hour: the old pending file that no row has the hash of is gone, the young one stays - it may be written at this moment - and so does the old one whose hash a row holds, and a file that is no pending file', is_file( $old12 ) === false
	&& is_file( $young12 ) === true && is_file( $known12 ) === true && is_file( $odd12 ) === true );
unlink( $young12 );
unlink( $known12 );
unlink( $odd12 );

$a10 = ceRequest( $w12, $o12 );
$publish = static function( string $path, string $bytes, string $heldBytes ) use ( &$a10, $w12 ): array {

	$hash = hash( 'sha256', $bytes );
	$pending = ceLay( $w12, '/data/crm/receipts/2027/B2027-0901.pending-dddddddddddd', $bytes );
	$final = ceLay( $w12, $path, $heldBytes );
	$answer = \Nino\Modules\CrmExpenses\Receipts::publish( $a10, $path, $pending, $hash );

	return [ $answer, file_get_contents( $final ), is_file( $pending ) ];
};
check( 'a file is never replaced: where another file lies at the name publish() says no, the file at the name is as it was, and the pending file stays', $publish( '/data/crm/receipts/2027/B2027-0901-1.pdf', 'new bytes', 'the file that lies there' ) === [ false, 'the file that lies there', true ] );
unlink( ceAbs( $w12, '/data/crm/receipts/2027/B2027-0901.pending-dddddddddddd' ) );
check( 'where the file at the name is the one with the hash that was stored - another process was first - publish() says yes and takes the pending file away', $publish( '/data/crm/receipts/2027/B2027-0901-2.pdf', 'same bytes', 'same bytes' ) === [ true, 'same bytes', false ] );
check( 'a path that is none is refused by publish() and by settle(): a path the package does not write names no file', \Nino\Modules\CrmExpenses\Receipts::publish( $a10, '/data/crm/pdf/2027/x.pdf', ceLay( $w12, '/data/crm/receipts/2027/B2027-0902.pending-eeeeeeeeeeee', 'x' ), hash( 'sha256', 'x' ) ) === false
	&& \Nino\Modules\CrmExpenses\Receipts::settle( $a10, '/data/crm/receipts/../x.pdf', hash( 'sha256', 'x' ) ) === false && \Nino\Modules\CrmExpenses\Receipts::settle( $a10, '/data/crm/receipts/2027/B2027-0902-1.pdf', 'not a hash' ) === false );
unlink( ceAbs( $w12, '/data/crm/receipts/2027/B2027-0902.pending-eeeeeeeeeeee' ) );
ninoWarnings();
\Nino\Modules\Crm\Db::close( $a10 );

// The name of the file is taken between the check and the link: another file is at the name when the transaction is committed
$taken12 = [];
$occupy12 = static function( array &$a ) use ( &$taken12 ): void {

	$connection = \Nino\Modules\Crm\Db::pdo( $a );
	$take = static function( string $path ) use ( &$a, &$taken12 ): int {

		$file = \Nino\Filesystem::path( $a, $path );
		file_put_contents( $file, 'somebody else' );
		$taken12[] = $file;

		return 0;
	};

	method_exists( $connection, 'createFunction' ) === true ? $connection->createFunction( 'ce_occupy', $take ) : $connection->sqliteCreateFunction( 'ce_occupy', $take );
	$connection->exec( 'CREATE TEMP TRIGGER ce_occupy AFTER INSERT ON entry_files BEGIN SELECT ce_occupy( NEW.path ); END' );
};
$e10 = ceMake( $w12, $o12, [ 'subject' => 'The name is taken' ] );
$taken12bytes = cePdf();
ninoWarnings();
[ $status, $body ] = ceUpload( $w12, $o12, [ 'id' => $e10['id'], 'version' => $e10['version'] ], ceTmp( $taken12bytes ), [ 'name' => 'taken.pdf' ], [ 'hook' => $occupy12 ] );
$warned12 = ninoWarnings();
$row10 = ceFiles( $w12 )[count( ceFiles( $w12 ) ) - 1];
check( 'where the file cannot be given its name the upload is answered as made - the row stands, 200 - and a warning of PHP says that the file has not got its name; the file that lies at the name is not replaced', $status === 200 && ( $body['entry']['files'][0]['name'] ?? '' ) === 'taken.pdf' && $row10['entry_id'] === $e10['id']
	&& count( array_filter( $warned12, static fn( mixed $line ): bool => str_contains( (string) json_encode( $line ), 'has not got its name' ) ) ) === 1 && file_get_contents( ceAbs( $w12, $row10['path'] ) ) === 'somebody else' );
$route10 = ceReceipt( $w12, (int) $row10['id'], $o12 );
ninoWarnings();
check( 'such a row is never handed out as the file of another: the hash of what lies at the name is not the one of the row, 409, and the bytes of neither are in the answer', $route10[0] === 409 && str_contains( $route10[2], 'somebody else' ) === false && str_contains( $route10[2], '%PDF' ) === false );
unlink( ceAbs( $w12, $row10['path'] ) );
$route10b = ceReceipt( $w12, (int) $row10['id'], $o12 );
check( 'and once the name is free the pending file is given it by the first request that finds it, and is handed out', $route10b[0] === 200 && $route10b[2] === $taken12bytes && array_filter( ceLying( $w12 ), static fn( string $name ): bool => str_contains( $name, $e10['number']. '.pending-' ) ) === [] );
ceQuiet( 'no warning or notice of PHP was raised by what was left and what was taken' );

echo "\nTwo processes: the same file, a file and a delete\n";

$race12 = static function( int $files ) use ( $w12, $o12 ): array {

	$entry = ceMake( $w12, $o12, [ 'subject' => 'Race '. random_int( 1, 1000000 ) ] );

	for( $i = 0; $i < $files; $i++ )
		$entry = ceAttach( $w12, $o12, $entry, cePdf() )[1]['entry'] ?? $entry;

	return $entry;
};
$rounds12 = [];

for( $round = 1; $round <= 3; $round++ ) {

	$entry = $race12( 4 );
	$answers = ceRace( $features, $w12, [
		[ $o12, [ [ 'crm-expenses/file-add', [ 'id' => $entry['id'], 'version' => $entry['version'] ], [ 'file' => ceTmp( cePdf() ) ] ] ], [ 'hold' => 'update' ] ],
		[ $o12, [ [ 'crm-expenses/file-add', [ 'id' => $entry['id'], 'version' => $entry['version'] ], [ 'file' => ceTmp( cePdf() ) ] ] ], [ 'afterHeld' => true ] ],
	], $hold );
	$paths = array_column( ceRows( $w12, 'SELECT path FROM entry_files WHERE entry_id = '. $entry['id'] ), 'path' );
	$rounds12[$round] = [ $answers[0][0][0] ?? 0, $answers[0][0][9] ?? 0, $answers[1][0][0] ?? 0, $answers[1][0][1] ?? '', count( $paths ), count( array_unique( $paths ) ), array_filter( $paths, static fn( string $path ): bool => is_file( ceAbs( $w12, $path ) ) === false ),
		array_filter( ceLying( $w12 ), static fn( string $name ): bool => str_contains( $name, $entry['number']. '.pending-' ) ), (int) ceRows( $w12, 'SELECT version FROM entries WHERE id = '. $entry['id'] )[0]['version'] ];
}

$expectedRounds12 = [];

foreach( [ 1, 2, 3 ] as $round )
	$expectedRounds12[$round] = [ 200, 5, 409, 'crm_expenses_changed', 5, 5, [], [], 6 ];

check( 'two uploads to one entry from one version at once - the second waits for the lock the first holds - are one file: the first is made, the second is refused 409 crm_expenses_changed, and the entry has five files with five names, all on the disk, and none under a pending name, in each of three rounds', $rounds12 === $expectedRounds12 );

if( $rounds12 !== $expectedRounds12 )
	echo '        '. json_encode( $rounds12 ). "\n";

$entry = $race12( 2 );
$answers = ceRace( $features, $w12, [
	[ $o12, [ [ 'crm-expenses/delete', [ 'id' => $entry['id'], 'version' => $entry['version'] ] ] ], [ 'hold' => 'delete' ] ],
	[ $o12, [ [ 'crm-expenses/file-add', [ 'id' => $entry['id'], 'version' => $entry['version'] ], [ 'file' => ceTmp( cePdf() ) ] ] ], [ 'afterHeld' => true ] ],
], $hold );
check( 'an upload that meets the delete of its entry is one after the other: the delete is made with the rows and the files, and the upload is 404 - no row, no file at a name and no pending file is left of either', ( $answers[0][0][0] ?? 0 ) === 200 && ( $answers[1][0][0] ?? 0 ) === 404 && ( $answers[1][0][1] ?? '' ) === 'crm_expenses_unknown'
	&& ceRows( $w12, 'SELECT id FROM entry_files WHERE entry_id = '. $entry['id'] ) === [] && array_filter( ceLying( $w12 ), static fn( string $name ): bool => str_contains( $name, $entry['number'] ) ) === [] );

// An upload and the cancelling of the entry: the entry is cancelled when the upload gets the lock, and the upload is refused for that and for no other reason
ceTry( $w12, 'DELETE FROM handovers' );
$entry = $race12( 1 );
ceTry( $w12, 'INSERT INTO handovers ( year, at, by, entries, income, expenses ) VALUES ( 2027, \'2027-03-11T00:00:00Z\', \'x\', 1, 0, 0 )' );
$answers = ceRace( $features, $w12, [
	[ $o12, [ [ 'crm-expenses/delete', [ 'id' => $entry['id'], 'version' => $entry['version'] ] ] ], [ 'hold' => 'update' ] ],
	[ $o12, [ [ 'crm-expenses/file-add', [ 'id' => $entry['id'], 'version' => $entry['version'] ], [ 'file' => ceTmp( cePdf() ) ] ] ], [ 'afterHeld' => true ] ],
], $hold );
ceTry( $w12, 'DELETE FROM handovers' );
check( 'an upload that meets the cancelling of its entry is one after the other: the entry is cancelled and the upload is 409 crm_expenses_void, not a refusal for its version - and the entry has the one file it had, and no pending file lies beside it', ( $answers[0][0][0] ?? 0 ) === 200 && ( $answers[1][0][0] ?? 0 ) === 409 && ( $answers[1][0][1] ?? '' ) === 'crm_expenses_void'
	&& count( ceRows( $w12, 'SELECT id FROM entry_files WHERE entry_id = '. $entry['id'] ) ) === 1 && array_filter( ceLying( $w12 ), static fn( string $name ): bool => str_contains( $name, $entry['number']. '.pending-' ) ) === [] );

// Two processes of one account upload to one entry in a loop of two hundred posts, each reading the version just before it posts
$loop = ceMake( $w12, $o12, [ 'subject' => 'The loop' ] );
$posts = static fn(): array => array_map( static fn( int $i ): array => [ 'crm-expenses/file-add', [ 'id' => $loop['id'], 'version' => 1 ], [ 'file' => ceTmp( cePdf() ), 'fresh' => true ] ], range( 1, 100 ) );
$answers = ceRace( $features, $w12, [ [ $o12, $posts() ], [ $o12, $posts() ] ] );
$statuses12 = array_count_values( array_map( static fn( array $one ): string => $one[0]. ' '. $one[1], array_merge( $answers[0], $answers[1] ) ) );
$paths12 = array_column( ceRows( $w12, 'SELECT path FROM entry_files WHERE entry_id = '. $loop['id'] ), 'path' );
$hashes12 = array_column( ceRows( $w12, 'SELECT sha256 FROM entry_files WHERE entry_id = '. $loop['id'] ), 'sha256' );
check( 'two processes that upload to one entry in a loop of 200 posts make five files at the most: every answer is a 200, a 409 for a version that is old or for the five files - the 200 are the files, no more and no fewer - the five names are five, each file is on the disk with the hash of its row, and no pending file is left', count( $answers[0] ) === 100 && count( $answers[1] ) === 100
	&& array_diff( array_keys( $statuses12 ), [ '200 -', '409 crm_expenses_changed', '409 crm_expenses_file_limit' ] ) === [] && ( $statuses12['200 -'] ?? 0 ) === count( $paths12 ) && count( $paths12 ) === 5 && count( array_unique( $paths12 ) ) === 5 && array_filter( ceRows( $w12, 'SELECT path, sha256 FROM entry_files WHERE entry_id = '. $loop['id'] ), static fn( array $row ): bool => hash_file( 'sha256', ceAbs( $w12, $row['path'] ) ) !== $row['sha256'] ) === []
	&& array_filter( ceLying( $w12 ), static fn( string $name ): bool => str_contains( $name, $loop['number'] ) && str_contains( $name, '.pending-' ) ) === [] && count( $hashes12 ) === 5 );

if( ( $statuses12['200 -'] ?? 0 ) !== 5 )
	echo '        '. json_encode( $statuses12 ). "\n";

check( 'no process of the races of the files raised a warning or notice of PHP', ( $GLOBALS['ceRaceWarnings'] ?? [] ) === [] );

echo "\nThe attachments: the words\n";

$texts12 = [ 'de_DE' => (array) include dirname( __DIR__ ). '/Surface/text/de_DE.php', 'en_US' => (array) include dirname( __DIR__ ). '/Surface/text/en_US.php' ];
$missing = [];

foreach( array_keys( $codes12 ) as $code )
	if( $code !== '-' && ( isset( $texts12['de_DE']['error.'. $code] ) === false || isset( $texts12['en_US']['error.'. $code] ) === false ) && in_array( $code, [ 'not_allowed', 'session', 'csrf' ], true ) === false && str_starts_with( $code, 'upload_' ) === false )
		$missing[] = $code;

check( 'every code the answers of the files had that is a code of the package has a sentence in both languages: '. implode( ', ', $missing ), $missing === [] && array_intersect( [ 'crm_expenses_file_limit', 'crm_expenses_file_type', 'crm_expenses_handed_over', 'crm_expenses_file_unknown' ], array_keys( $codes12 ) ) !== []
	&& array_filter( [ 'file_limit', 'file_missing', 'file_pixels', 'file_too_large', 'file_type', 'file_unknown', 'file_write', 'file_xml', 'handed_over' ], static fn( string $code ): bool => isset( $texts12['de_DE']['error.crm_expenses_'. $code], $texts12['en_US']['error.crm_expenses_'. $code] ) === false ) === [] );
check( 'a sentence of the files that has a place for a number has it in both languages', substr_count( $texts12['de_DE']['error.crm_expenses_file_limit'], '%s' ) === substr_count( $texts12['en_US']['error.crm_expenses_file_limit'], '%s' ) && substr_count( $texts12['de_DE']['error.crm_expenses_file_too_large'], '%s' ) === 1 && substr_count( $texts12['en_US']['error.crm_expenses_file_too_large'], '%s' ) === 1 );
ceQuiet( 'no warning or notice of PHP was raised by the files, in this process' );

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

echo "\nThe attachments: the backup and the restore\n";

[ $wk, $Sk ] = ceWorld( 'keeping' );
$ok = $Sk['books@example.org'];
$bytesA = cePdf();
$bytesB = cePicture( 'png' );
$keep1 = ceMake( $wk, $ok, [ 'subject' => 'Kept one' ] );
$keep1 = (array) ( ceAttach( $wk, $ok, $keep1, $bytesA, [ 'name' => 'a.pdf' ] )[1]['entry'] ?? [] );
$keep2 = ceMake( $wk, $ok, [ 'subject' => 'Kept two' ] );
$keep2 = (array) ( ceAttach( $wk, $ok, $keep2, $bytesB, [ 'name' => 'b.png', 'type' => 'image/png' ] )[1]['entry'] ?? [] );
$keepRows = ceFiles( $wk );
$keepAbs = array_map( static fn( array $row ): string => ceAbs( $wk, (string) $row['path'] ), $keepRows );
$manifestApp = ceRequest( $wk );
$manifest = \Nino\Backup::manifest( $manifestApp );

check( 'the daily backup holds the files of the entries, by the folder the manifest of the package names', count( $keepRows ) === 2 && array_filter( $keepAbs, static fn( string $file ): bool => isset( $manifest[$file] ) === true && str_starts_with( (string) $manifest[$file], ltrim( \Nino\Modules\CrmExpenses\Receipts::DIR, '/' ). '/' ) === true ) === $keepAbs
	&& ( (array) include dirname( __DIR__ ). '/feature.php' )['data'] === [ \Nino\Modules\CrmExpenses\Receipts::DIR ] && ( (array) include dirname( __DIR__ ). '/feature.php' )['answers'] === [ '/nino/admin/restore' ] );

$archiveApp = ceRequest( $wk, $Sk['admin@example.org'] );
$archive = \Nino\Modules\Backups::now( $archiveApp );

check( 'a backup is made of the project with the files', is_string( $archive ) === true && $archive !== '' );

// After the backup: the file of the first entry is taken away and another file lies at its name, a second file is added, the second entry goes with its file, and a third entry is made with a file
$one = $keepRows[0];
$ceFileOf = static fn( array $entry, int $at ): array => (array) ( $entry['files'][$at] ?? [] );
$removed = cePost( $wk, $ok, 'crm-expenses/file-remove', [ 'id' => $keep1['id'], 'file' => $one['id'], 'version' => $keep1['version'] ] );
$keep1 = (array) ( $removed[1]['entry'] ?? [] );
$bytesC = cePdf();
$keep1 = (array) ( ceAttach( $wk, $ok, $keep1, $bytesC )[1]['entry'] ?? [] );
$bytesD = cePdf();
$keep1 = (array) ( ceAttach( $wk, $ok, $keep1, $bytesD )[1]['entry'] ?? [] );
$deleted = ceAnswer( $wk, $ok, 'crm-expenses/delete', [ 'id' => $keep2['id'], 'version' => $keep2['version'] ] );
$keep3 = ceMake( $wk, $ok, [ 'subject' => 'Kept three' ] );
$bytesF = cePdf();
$keep3 = (array) ( ceAttach( $wk, $ok, $keep3, $bytesF )[1]['entry'] ?? [] );
$liveRows = ceFiles( $wk );
$liveAbs = array_column( array_map( static fn( array $row ): array => [ $row['path'], ceAbs( $wk, (string) $row['path'] ) ], $liveRows ), 1, 0 );

check( 'before the restore the first entry has its name given to another file and a file the archive does not have, the second entry is gone and a third has a file', $deleted === '200 -' && count( $liveRows ) === 3 && file_get_contents( $keepAbs[0] ) === $bytesC && is_file( $keepAbs[1] ) === false
	&& array_map( static fn( array $row ): string => (string) $row['number'], $liveRows ) === [ $keep1['number'], $keep1['number'], $keep3['number'] ] );

// The restore of the archive: the database of the archive is the live one afterwards
$notice = null;
$restoreApp = ceRequest( $wk, $Sk['admin@example.org'] );
$restored = \Nino\Modules\Backups\Admin::restore( $restoreApp, (string) $archive, $notice );
ninoWarnings();
$backRows = ceFiles( $wk );
$S2k = [ 'books' => ceSignIn( $wk, 'books@example.org' ) ];
$firstGet = ceReceipt( $wk, $keepRows[0]['id'], $S2k['books'] );
$secondGet = ceReceipt( $wk, $keepRows[1]['id'], $S2k['books'] );
$strayApp = ceRequest( $wk, $S2k['books'] );
$strayLines = \Nino\Modules\CrmExpenses\Status::files( $strayApp );
$laterFiles = array_values( array_filter( $liveAbs, static fn( string $file ): bool => in_array( $file, $keepAbs, true ) === false ) );

check( 'a restore that puts the database of the archive in place brings back the entries and the rows of the files of the archive, and the files with them: the file at the name of the archive is the file of the archive, byte for byte, and the entry that was deleted has its file',
	$restored === true && array_map( static fn( array $row ): array => [ $row['id'], $row['path'], $row['sha256'], $row['number'] ], $backRows ) === array_map( static fn( array $row ): array => [ $row['id'], $row['path'], $row['sha256'], $row['number'] ], $keepRows )
	&& file_get_contents( $keepAbs[0] ) === $bytesA && file_get_contents( $keepAbs[1] ) === $bytesB );
check( 'and the files are handed out by their route with the bytes of the archive', $firstGet[0] === 200 && $firstGet[2] === $bytesA && $secondGet[0] === 200 && $secondGet[2] === $bytesB );
check( 'a file that was made after the backup stays where it is - nobody deletes it - and the status tells it as a file without an entry, with how many', count( $laterFiles ) === 2 && array_filter( $laterFiles, 'is_file' ) === $laterFiles && $strayLines['state'] === 'stray' && $strayLines['files'] === 2 );

// The database stays as it is: another process holds it. A file of the live entry lies at the name of the archive's file
$keptRow = ceFiles( $wk )[0];
$keptEntry = (array) ceRows( $wk, 'SELECT * FROM entries WHERE id = '. (int) $keptRow['entry_id'] )[0];
$removed = cePost( $wk, $ok, 'crm-expenses/file-remove', [ 'id' => $keptEntry['id'], 'file' => $keptRow['id'], 'version' => $keptEntry['version'] ] );
$bytesG = cePdf();
ceAttach( $wk, $ok, (array) ( $removed[1]['entry'] ?? [] ), $bytesG );
$beforeKept = ceFiles( $wk );
$keptAbs = ceAbs( $wk, (string) $beforeKept[count( $beforeKept ) - 1]['path'] );
$lockMark = $wk. '/locked-keeping';
$locker = proc_open( [ PHP_BINARY, __FILE__, 'locker', $features, ceAbs( $wk, \Nino\Modules\Crm\Db::FILE ), $lockMark ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $lockerPipes );

for( $waited = 0; is_file( $lockMark ) === false && $waited < 10000; $waited++ )
	usleep( 1000 );

// A connection of the suite waits one second for the lock another process holds, not the five of a site
$heldRequest = ceRequest( $wk, $Sk['admin@example.org'] );
$heldRequest['./crm/db/wait'] = 1000;
$heldNotice = null;
$held = \Nino\Modules\Backups\Admin::restore( $heldRequest, (string) $archive, $heldNotice );
unlink( $lockMark );
stream_get_contents( $lockerPipes[1] );
stream_get_contents( $lockerPipes[2] );
proc_close( $locker );
ninoWarnings();
$heldDownload = ceReceipt( $wk, $beforeKept[count( $beforeKept ) - 1]['id'], ceSignIn( $wk, 'books@example.org' ) );

check( 'a restore that leaves the database as it is does not write over one file of a live entry: the file at the name the archive has is the live one, byte for byte, the rows are what they were, and the route hands the file out',
	is_array( $held ) === true && basename( (string) $beforeKept[count( $beforeKept ) - 1]['path'] ) === basename( (string) $keepRows[0]['path'] ) && file_get_contents( $keptAbs ) === $bytesG && ceFiles( $wk ) === $beforeKept && $heldDownload[0] === 200 && $heldDownload[2] === $bytesG );

// What the restore gives the callback: the staging of the archive. Where the database is kept the folder of the files goes out of it whole, and nothing else does
$outside = $wk. '/outside-of-the-staging';
mkdir( $outside. '/2003', 0755, true );
file_put_contents( $outside. '/2003/outside.pdf', 'outside' );
file_put_contents( $outside. '/outside.pdf', 'outside' );
$staging = $wk. '/staging-kept';
mkdir( $staging. '/data/crm/receipts/2000', 0755, true );
file_put_contents( $staging. '/data/crm/receipts/2000/B2000-0001-1.pdf', 'x' );
file_put_contents( $staging. '/data/crm/receipts/2000/B2000-0001.pending-0123456789ab', 'y' );
symlink( $outside, $staging. '/data/crm/receipts/2001' );
symlink( $outside. '/outside.pdf', $staging. '/data/crm/receipts/outside.pdf' );
file_put_contents( $staging. '/data/crm.sqlite', 'not a database' );
file_put_contents( $staging. '/data/other.txt', 'z' );
$stageApp = ceRequest( $wk );
$stageArgs = [ 'dataDir' => ceAbs( $wk, '/data' ), 'staging' => $staging ];
$stageThrown = '';

try {
	\Nino\Modules\CrmExpenses\Hooks::callbackRestore( $stageApp, $stageArgs );
}
catch( \RuntimeException $e ) {
	$stageThrown = $e->getMessage();
}

ninoWarnings();

check( 'where the database is kept the folder of the files is taken out of the staging whole - the pending names and the links in it with it, and no link is followed - and nothing else is: what the links lead to is untouched',
	$stageThrown === '' && file_exists( $staging. '/data/crm/receipts' ) === false && is_link( $staging. '/data/crm/receipts' ) === false && is_file( $staging. '/data/other.txt' ) === true && is_file( $outside. '/2003/outside.pdf' ) === true && is_file( $outside. '/outside.pdf' ) === true );

$linked = $wk. '/staging-linked';
mkdir( $linked. '/data/crm', 0755, true );
file_put_contents( $linked. '/data/crm.sqlite', 'not a database' );
symlink( $outside, $linked. '/data/crm/receipts' );
$linkedArgs = [ 'dataDir' => ceAbs( $wk, '/data' ), 'staging' => $linked ];
$linkedApp = ceRequest( $wk );
\Nino\Modules\CrmExpenses\Hooks::callbackRestore( $linkedApp, $linkedArgs );

ninoWarnings();

check( 'a staging whose folder of the files is a link loses the link and nothing it leads to', is_link( $linked. '/data/crm/receipts' ) === false && file_exists( $linked. '/data/crm/receipts' ) === false && is_file( $outside. '/2003/outside.pdf' ) === true );

$above = $wk. '/staging-above';
mkdir( $above. '/data', 0755, true );
file_put_contents( $above. '/data/crm.sqlite', 'not a database' );
mkdir( $outside. '/receipts/2004', 0755, true );
file_put_contents( $outside. '/receipts/2004/B2004-0001-1.pdf', 'outside' );
symlink( $outside, $above. '/data/crm' );
$aboveArgs = [ 'dataDir' => ceAbs( $wk, '/data' ), 'staging' => $above ];
$aboveApp = ceRequest( $wk );
$aboveThrown = '';

try {
	\Nino\Modules\CrmExpenses\Hooks::callbackRestore( $aboveApp, $aboveArgs );
}
catch( \RuntimeException $e ) {
	$aboveThrown = get_class( $e );
}

ninoWarnings();

check( 'a staging in which a link leads out of it above the folder of the files is refused, and nothing outside it is touched', $aboveThrown === \RuntimeException::class && is_file( $outside. '/receipts/2004/B2004-0001-1.pdf' ) === true );
check( 'a restore that does not say where the data is and where the copy lies is refused', ( static function() use ( $aboveApp ): string {
	$args = [ 'dataDir' => '', 'staging' => '' ];

	try {
		\Nino\Modules\CrmExpenses\Hooks::callbackRestore( $aboveApp, $args );
	}
	catch( \RuntimeException $e ) {
		return get_class( $e );
	}

	return '';
} )() === \RuntimeException::class );

check( 'the restore of the package asks the core: with the core off it takes the folder out of the staging, as a database that is kept', ( static function() use ( $wk, $features ): bool {
	$staging = $wk. '/staging-off';
	mkdir( $staging. '/data/crm/receipts/2000', 0755, true );
	file_put_contents( $staging. '/data/crm/receipts/2000/B2000-0001-1.pdf', 'x' );
	$off = [ './nino/uid' => $wk ];
	$args = [ 'dataDir' => ceAbs( $wk, '/data' ), 'staging' => $staging ];
	\Nino\Modules\CrmExpenses\Hooks::callbackRestore( $off, $args );

	return file_exists( $staging. '/data/crm/receipts' ) === false;
} )() );

echo "\nThe attachments: the test phase\n";

[ $wp, $Sp ] = ceWorld( 'wiping-files' );
$op = $Sp['books@example.org'];
$dir = \Nino\Modules\CrmExpenses\Receipts::DIR;
$wipe1 = ceMake( $wp, $op, [ 'subject' => 'Wiped one' ] );
$wipe1 = (array) ( ceAttach( $wp, $op, $wipe1, cePdf() )[1]['entry'] ?? [] );
$wipe2 = ceMake( $wp, $op, [ 'subject' => 'Wiped two' ] );
$wipe2 = (array) ( ceAttach( $wp, $op, $wipe2, cePdf() )[1]['entry'] ?? [] );
$wipe2 = (array) ( ceAttach( $wp, $op, $wipe2, cePicture( 'jpg' ), [ 'name' => 'p.jpg', 'type' => 'image/jpeg' ] )[1]['entry'] ?? [] );
$tracked = array_map( static fn( array $row ): string => ceAbs( $wp, (string) $row['path'] ), ceFiles( $wp ) );
$out = $wp. '/outside-of-the-folder';
mkdir( $out. '/dir', 0755, true );
file_put_contents( $out. '/file.pdf', 'outside' );
file_put_contents( $out. '/dir/inner.pdf', 'outside' );
ceLay( $wp, $dir. '/2027/B2027-0099-1.pdf', 'no entry' );
ceLay( $wp, $dir. '/2027/B2027-0099.pending-0123456789ab', 'no entry' );
ceLay( $wp, $dir. '/2026/note.txt', 'no entry' );
ceLay( $wp, $dir. '/2027/folder/inner.pdf', 'in a folder' );
symlink( $out. '/file.pdf', ceAbs( $wp, $dir ). '/2027/link.pdf' );
symlink( $out. '/dir', ceAbs( $wp, $dir ). '/2025' );
symlink( $out. '/dir', ceAbs( $wp, $dir ). '/2027/dirlink' );
$lyingBefore = ceLying( $wp );

[ $status, $body ] = cePost( $wp, $Sp['admin@example.org'], 'crm/wipe', [ 'confirm' => $wipeWord ] );
$lyingAfter = ceLying( $wp );

check( 'the test phase deletes the files of the entries and every other file in the folders of the years that no entry names, links as the links they are: nothing a link leads to is touched and no folder of a folder is looked into',
	$status === 200 && ( $body['expenses'] ?? -1 ) === 2 && count( $tracked ) === 3 && array_filter( $tracked, 'file_exists' ) === [] && $lyingAfter === [ '/2027/folder' ] && is_file( ceAbs( $wp, $dir. '/2027/folder/inner.pdf' ) ) === true
	&& is_file( $out. '/file.pdf' ) === true && is_file( $out. '/dir/inner.pdf' ) === true && is_link( ceAbs( $wp, $dir ). '/2025' ) === false && count( $lyingBefore ) > count( $lyingAfter ) && ceRows( $wp, 'SELECT * FROM entry_files' ) === [] );

// An entry is made after the test phase, with the number of the first entry of the old run, and a file of the old run is still there: the leftover that runs later takes what no entry names and not what one does
$madeAfter = ceMake( $wp, $op, [ 'subject' => 'Made after' ] );
$oldNumber = (string) $wipe1['number'];
$staleAbs = ceLay( $wp, $dir. '/2027/'. $oldNumber. '-1.pdf', 'file of the old entry' );
$waitingAbs = ceLay( $wp, $dir. '/2027/'. $oldNumber. '.pending-0123456789ab', 'waits for the entry that has the number' );
$strayWaitingAbs = ceLay( $wp, $dir. '/2027/B2027-0777.pending-0123456789ab', 'waits for no entry' );
$bytesNew = cePdf();
$madeAfter = (array) ( ceAttach( $wp, $op, $madeAfter, $bytesNew )[1]['entry'] ?? [] );
$newRow = ceFiles( $wp )[0];
$newAbs = ceAbs( $wp, (string) $newRow['path'] );
$leftApp = ceRequest( $wp, $Sp['admin@example.org'] );
$leftDone = [];
$leftover = \Nino\Modules\CrmExpenses\Hooks::wipeFiles( $leftApp, $leftDone );
$leftSession = ceSignIn( $wp, 'books@example.org' );
$leftRoute = ceReceipt( $wp, $newRow['id'], $leftSession );

check( 'the number of the old run goes to the new entry, and the leftover that runs after the new entry has its file takes the old file at that number and keeps the file of the new entry, the file that waits for an entry that has the number and no row\'s',
	$madeAfter['number'] === $oldNumber && $leftover === true && is_file( $staleAbs ) === false && is_file( $strayWaitingAbs ) === false && is_file( $waitingAbs ) === true && is_file( $newAbs ) === true && basename( $newAbs ) !== basename( $staleAbs ) && $leftRoute[0] === 200 && $leftRoute[2] === $bytesNew && $leftDone === [] );

// The leftover holds the write lock while it reads the rows and takes the files: another process that holds that lock - it may read, it may not write - stops it, and it takes nothing
$heldStray = ceLay( $wp, $dir. '/2027/B2027-0098-1.pdf', 'no entry' );
$lockMark = $wp. '/locked-wiping';
$locker = proc_open( [ PHP_BINARY, __FILE__, 'locker', $features, ceAbs( $wp, \Nino\Modules\Crm\Db::FILE ), $lockMark, 'write' ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $lockerPipes );

for( $waited = 0; is_file( $lockMark ) === false && $waited < 10000; $waited++ )
	usleep( 1000 );

$lockedApp = ceRequest( $wp );
$lockedApp['./crm/db/wait'] = 1000;
$lockedDone = [];
$lockedThrown = '';

try {
	\Nino\Modules\CrmExpenses\Hooks::wipeFiles( $lockedApp, $lockedDone );
}
catch( \PDOException $e ) {
	$lockedThrown = get_class( $e );
}

unlink( $lockMark );
stream_get_contents( $lockerPipes[1] );
stream_get_contents( $lockerPipes[2] );
proc_close( $locker );
ninoWarnings();

check( 'where another process holds the write lock the leftover does not run and takes nothing', $lockedThrown === \PDOException::class && is_file( $heldStray ) === true && is_file( $newAbs ) === true );

// A file the leftover cannot delete: the step is reported as not through, the run stops at the package with the failure, and the next press takes the file
if( posix_getuid() === 0 )
	echo "  --  - run as root: the case of a file the test phase cannot delete was NOT run\n";
else {
	[ $wf, $Sf ] = ceWorld( 'wiping-stuck' );
	$of = $Sf['books@example.org'];
	$stuck = (array) ( ceAttach( $wf, $of, ceMake( $wf, $of, [ 'subject' => 'Stuck' ] ), cePdf() )[1]['entry'] ?? [] );
	$stuckFile = ceAbs( $wf, (string) ceFiles( $wf )[0]['path'] );
	chmod( dirname( $stuckFile ), 0555 );
	[ $stuckStatus, $stuckBody ] = cePost( $wf, $Sf['admin@example.org'], 'crm/wipe', [ 'confirm' => $wipeWord ] );
	chmod( dirname( $stuckFile ), 0755 );
	$stuckLeft = is_file( $stuckFile );
	[ $freedStatus ] = cePost( $wf, $Sf['admin@example.org'], 'crm/wipe', [ 'confirm' => $wipeWord ] );
	ninoWarnings();

	check( 'where a file cannot be deleted the test phase does not say it is through: the run ends with the failure of the step, the file is still there, and the next press takes it', $stuckStatus === 500 && ( $stuckBody['code'] ?? '' ) === 'crm_wipe_step' && $stuckLeft === true && $freedStatus === 200 && is_file( $stuckFile ) === false );
}

echo "\nThe attachments: the status\n";

[ $wx, $Sx ] = ceWorld( 'attachment-state' );
$ox = $Sx['books@example.org'];
$statusOf = static function( ?array $session ) use ( $wx ): array {

	[ $status, $body ] = cePost( $wx, $session, 'crm/status' );

	return $status === 200 ? array_column( array_filter( (array) ( $body['lines'] ?? [] ), static fn( array $line ): bool => str_starts_with( (string) $line['key'], 'expenses-' ) ), null, 'key' ) : [ 'status' => $status ];
};
$empty = $statusOf( $ox );

check( 'the package enters three lines of the status, the folder of the files, the files against the rows and the weight in the backup, the last two as hints, and with no file they are all in order', array_keys( $empty ) === [ 'expenses-dir', 'expenses-files', 'expenses-backup' ] && array_column( $empty, 'hint' ) === [ false, true, true ]
	&& array_column( $empty, 'state' ) === [ 'ok', 'ok', 'ok' ] && array_filter( $empty, static fn( array $line ): bool => is_string( $line['label'] ) === false || $line['label'] === '' || is_string( $line['detail'] ) === false || $line['detail'] === '' ) === [] );

$numbersX = [];
$bytesX = [];

for( $i = 1; $i <= 7; $i++ ) {

	$entry = ceMake( $wx, $ox, [ 'subject' => 'Status '. $i ] );
	$bytesX[$i] = cePdf();
	$entry = (array) ( ceAttach( $wx, $ox, $entry, $bytesX[$i] )[1]['entry'] ?? [] );
	$numbersX[$i] = (string) $entry['number'];
}

$rowsX = ceFiles( $wx );
$absX = array_map( static fn( array $row ): string => ceAbs( $wx, (string) $row['path'] ), $rowsX );
$full = $statusOf( $ox );
$weight = array_sum( array_map( 'filesize', $absX ) );

check( 'with files that are all there the lines are in order, and the line of the backup says how many files and megabytes the files weigh', array_column( $full, 'state' ) === [ 'ok', 'ok', 'ok' ] && $full['expenses-backup']['files'] === 7 && $full['expenses-backup']['megabytes'] === (int) ceil( $weight / 1048576 ) );

\Nino\Backup::$diskFree = 1024;
$short = $statusOf( $ox );
$shortHidden = $statusOf( $Sx['crm@example.org'] );
\Nino\Backup::$diskFree = null;

check( 'where the disk that packs the backup has no room for it the line says so, with what is needed and what is free', $short['expenses-backup']['state'] === 'short' && $short['expenses-backup']['free'] === 0 && $short['expenses-backup']['need'] > 0 );

// A file that is not there and a file that has not the size of its row
unlink( $absX[0] );
file_put_contents( $absX[1], 'x', FILE_APPEND );
$broken = $statusOf( $ox )['expenses-files'];
$brokenHidden = $statusOf( $Sx['crm@example.org'] );

check( 'a file that a row names and that is not there, and one that has not the size of the row, are told with how many and the numbers of their entries', $broken['state'] === 'missing' && $broken['missing'] === 2 && $broken['numbers'] === [ $numbersX[1], $numbersX[2] ] && str_contains( $broken['detail'], $numbersX[1] ) === true && str_contains( $broken['detail'], $numbersX[2] ) === true );

foreach( $absX as $at => $file )
	file_put_contents( $file, $bytesX[$at + 1] );

foreach( $absX as $file )
	unlink( $file );

$seven = $statusOf( $ox )['expenses-files'];

foreach( $absX as $at => $file )
	file_put_contents( $file, $bytesX[$at + 1] );

check( 'of seven files that are missing the status tells how many and the numbers of five entries', $seven['missing'] === 7 && $seven['numbers'] === array_slice( $numbersX, 0, 5 ) && str_contains( $seven['detail'], $numbersX[5] ) === true && str_contains( $seven['detail'], $numbersX[6] ) === false
	&& array_column( $statusOf( $ox ), 'state' ) === [ 'ok', 'ok', 'ok' ] );

// A file that waits under its pending name for its name is given it before the line is read
rename( $absX[2], dirname( $absX[2] ). '/'. $numbersX[3]. '.pending-0123456789ab' );
$settled = $statusOf( $ox )['expenses-files'];

check( 'a file of a row that waits under its pending name is given its name first, and the line is in order', $settled['state'] === 'ok' && is_file( $absX[2] ) === true && file_get_contents( $absX[2] ) === $bytesX[3] && glob( dirname( $absX[2] ). '/*.pending-*' ) === [] );

// Files that no row names: one that lies at a name of an entry, a pending file that waits for nothing and is old, one that is young and one that waits for an entry that has its number
$folderX = ceAbs( $wx, $dir ). '/2027';
$laid = [ 'B2027-0900-1.pdf' => 0, 'B2027-0901.pending-0123456789ab' => 7200, 'B2027-0902.pending-0123456789ab' => 0, $numbersX[4]. '.pending-0123456789ab' => 7200 ];

foreach( $laid as $name => $age ) {
	file_put_contents( $folderX. '/'. $name, 'no row' );
	$age === 0 || touch( $folderX. '/'. $name, time() - $age );
}

mkdir( $folderX. '/folder' );
$strays = $statusOf( $ox )['expenses-files'];
$strayHidden = $statusOf( $Sx['crm@example.org'] );

check( 'files that no row names are counted - a file with the name of an entry and an old pending file of no entry - and a file on its way to a row, a folder and what an entry waits for are not', $strays['state'] === 'stray' && $strays['files'] === 2 && $strays['missing'] === 0 );

unlink( $absX[0] );
$both = $statusOf( $ox )['expenses-files'];
$mixedHidden = $statusOf( $Sx['crm@example.org'] );
file_put_contents( $absX[0], $bytesX[1] );
$wordApp = ceRequest( $wx, $Sx['crm@example.org'] );

check( 'a file that is missing is the worse state, and the line tells the files without an entry after it', $both['state'] === 'missing' && $both['files'] === 2 && $both['missing'] === 1 && str_contains( $both['detail'], explode( '%s', \Nino\Modules\Crm\Surface\Texts::word( $wordApp, 'expenses.detail-files-stray' ) )[0] ) === true );

// An account that has the permission of the CRM and not the one of the package is told the state and no number: not in the sentence and not in a value
$noNumber = static function( array $lines ) use ( $numbersX ): bool {

	$text = (string) json_encode( $lines );

	foreach( $numbersX as $number )
		if( str_contains( $text, $number ) === true )
			return false;

	return array_filter( $lines, static fn( array $line ): bool => array_diff( array_keys( $line ), [ 'key', 'hint', 'fixable', 'state', 'label', 'detail' ] ) !== [] ) === [];
};
$wordOf = static fn( string $key ): string => \Nino\Modules\Crm\Surface\Texts::word( $wordApp, $key );

check( 'an account with the permission of the CRM and none of the package sees the lines as ok or warning with a sentence that has no number, and the same account is told nothing of the entries or the files in any value',
	$noNumber( $shortHidden ) && $noNumber( $brokenHidden ) && $noNumber( $strayHidden ) && $noNumber( $mixedHidden ) && $shortHidden['expenses-backup']['state'] === 'warning' && $brokenHidden['expenses-files']['state'] === 'warning' && $strayHidden['expenses-files']['state'] === 'warning'
	&& $brokenHidden['expenses-files']['detail'] === $wordOf( 'expenses.detail-files-hidden-warning' ) && $shortHidden['expenses-backup']['detail'] === $wordOf( 'expenses.detail-backup-hidden-warning' ) );

foreach( array_keys( $laid ) as $name )
	unlink( $folderX. '/'. $name );

rmdir( $folderX. '/folder' );
$healthy = $statusOf( $Sx['crm@example.org'] );

check( 'and the same account is told ok, in the words that have no number, where all is in order', array_column( $healthy, 'state' ) === [ 'ok', 'ok', 'ok' ] && $noNumber( $healthy ) && $healthy['expenses-files']['detail'] === $wordOf( 'expenses.detail-files-hidden-ok' ) && $healthy['expenses-backup']['detail'] === $wordOf( 'expenses.detail-backup-hidden-ok' ) );

// The folder of the files can be written: something that is no folder at its place, and - where an account may not write - a folder with no right to write
[ $wy, $Sy ] = ceWorld( 'attachment-folder' );
ceLay( $wy, $dir, 'a file where the folder is to be' );
[ , $bodyY ] = cePost( $wy, $Sy['books@example.org'], 'crm/status' );
$dirLine = array_column( array_filter( (array) ( $bodyY['lines'] ?? [] ), static fn( array $line ): bool => $line['key'] === 'expenses-dir' ), null, 'key' )['expenses-dir'] ?? [];

check( 'a file where the folder of the files is to be is told: the folder is not writable', ( $dirLine['state'] ?? '' ) === 'unwritable' && ( $dirLine['hint'] ?? true ) === false );

if( posix_getuid() === 0 )
	echo "  --  - run as root: the case of a folder the account has no right to write was NOT run\n";
else {
	[ $wz, $Sz ] = ceWorld( 'attachment-rights' );
	$pz = ceAttach( $wz, $Sz['books@example.org'], ceMake( $wz, $Sz['books@example.org'], [ 'subject' => 'Folder' ] ), cePdf() );
	$folderZ = ceAbs( $wz, $dir );
	chmod( $folderZ, 0555 );
	[ , $bodyZ ] = cePost( $wz, $Sz['books@example.org'], 'crm/status' );
	chmod( $folderZ, 0755 );
	check( 'a folder that the web server may not write is told: not writable', $pz[0] === 200 && ( array_column( array_filter( (array) ( $bodyZ['lines'] ?? [] ), static fn( array $line ): bool => $line['key'] === 'expenses-dir' ), 'state' )[0] ?? '' ) === 'unwritable' );
}

echo "\nThe ledger of a tax year\n";

$ledgerClass = \Nino\Modules\CrmExpenses\Ledger::class;

/**
 *	The signature of a method as a line: static, the name, each parameter with its type, its reference sign and its default, and the type it returns - what a package that calls into another one has to hold still
 *
 *	@param		string		$class
 *	@param		string		$method
 *
 *	@return 	string
 */
function ceSignature( string $class, string $method ): string {

	$one = new \ReflectionMethod( $class, $method );
	$parts = [];

	foreach( $one->getParameters() as $parameter )
		$parts[] = ( $parameter->hasType() === true ? $parameter->getType(). ' ' : '' ). ( $parameter->isPassedByReference() === true ? '&' : '' ). '$'. $parameter->getName(). ( $parameter->isDefaultValueAvailable() === true ? ' = '. json_encode( $parameter->getDefaultValue() ) : '' );

	return ( $one->isPublic() === true ? 'public ' : '' ). ( $one->isStatic() === true ? 'static ' : '' ). $method. '( '. implode( ', ', $parts ). ' ): '. $one->getReturnType();
}

check( 'the call into the documents is pinned: Figures::ledger() takes the app data by reference, the year or null and the ids, and answers an array - the income of a year is read from its answer', ceSignature( \Nino\Modules\CrmDocuments\Figures::class, 'ledger' ) === 'public static ledger( array &$appData, ?int $year, array $ids = [] ): array' );
check( 'the call into the PDF is pinned: Pdf::compose() takes the app data by reference, the template, the data, the options and whether it is a preview, and answers the bytes of the file as a string', ceSignature( \Nino\Modules\Pdf::class, 'compose' ) === 'public static compose( array &$appData, array $template, array $data, array $options, bool $preview ): string' );
check( 'the one that counts is the ledger: the entries have no sum of their own', method_exists( \Nino\Modules\CrmExpenses\Entries::class, 'sums' ) === false && method_exists( $ledgerClass, 'sums' ) === true && method_exists( $ledgerClass, 'counted' ) === true );

[ $wl, $Sl ] = ceWorld( 'ledger', [ 'basis', 'crm', 'pdf', 'crm-documents', 'crm-expenses' ] );

// The two handovers of the year 2026: the later one is the first row, so that the latest handover is the one of the latest time and not the one of the highest id
$refused = [];

foreach( [ [ '2026-12-20T10:00:00Z', 'books@example.org' ], [ '2026-11-01T00:00:00Z', 'admin@example.org' ] ] as [ $at, $by ] )
	$refused[] = ceInsert( $wl, 'handovers', [ 'year' => 2026, 'at' => $at, 'by' => $by, 'entries' => 30, 'income' => 100, 'expenses' => 200 ] );

$old = '2026-06-01T10:00:00Z';

// Each entry: the number, the kind, the category, the amount in cents, the day it was paid, what else is not the default - share, year, state, foreign, created, updated - and how many files it has
$made = [
	[ 'B2026-0001', 'expense', 'goods', 10000, '2026-01-10', [], 1 ],
	[ 'B2026-0002', 'expense', 'services', 25050, '2026-02-03', [], 1 ],
	[ 'B2026-0003', 'expense', 'goods', -2000, '2026-02-15', [], 1 ],
	[ 'B2026-0004', 'expense', 'hospitality', 3333, '2026-03-01', [ 'share' => 70, 'foreign_service' => 1 ], 1 ],
	[ 'B2026-0005', 'expense', 'hospitality', 3333, '2026-03-02', [ 'share' => 70 ], 1 ],
	[ 'B2026-0006', 'expense', 'hospitality', 3333, '2026-03-03', [ 'share' => 70 ], 1 ],
	[ 'B2026-0007', 'expense', 'assets', 150000, '2026-03-10', [], 1 ],
	[ 'B2026-0008', 'expense', 'other', 5000, '2026-03-11', [ 'state' => 'void', 'foreign_service' => 1 ], 1 ],
	[ 'B2026-0042', 'expense', 'assets', 20000, '2026-03-12', [ 'state' => 'void' ], 1 ],
	[ 'B2026-0043', 'expense', 'other', 3000, '2025-12-29', [ 'state' => 'void' ], 1 ],
	[ 'B2026-0009', 'expense', 'supplies', 4000, '2025-12-30', [], 1 ],
	[ 'B2025-0001', 'expense', 'supplies', 9900, '2026-01-02', [ 'year' => 2025 ], 0 ],
	[ 'B2026-0011', 'expense', 'it', 1999, '2026-04-05', [ 'foreign_service' => 1 ], 1 ],
	[ 'B2026-0012', 'expense', 'it', 4901, '2026-05-05', [ 'foreign_service' => 1 ], 0 ],
	[ 'B2026-0013', 'expense', 'depreciation', 120000, '2026-12-31', [], 0 ],
	[ 'B2026-0014', 'expense', 'mileage', 8750, '2026-11-30', [], 0 ],
	[ 'B2026-0015', 'expense', 'telecom', 3000, '2026-06-05', [], 0 ],
	[ 'B2026-0016', 'expense', 'rent', 60000, '2026-01-31', [], 1 ],
	[ 'B2026-0017', 'expense', 'rent', 60000, '2026-02-28', [], 1 ],
	[ 'B2026-0018', 'expense', 'rent', 60000, '2026-03-31', [], 1 ],
	[ 'B2026-0019', 'expense', 'vat-paid', 45000, '2026-07-10', [], 1 ],
	[ 'B2026-0020', 'expense', 'travel', 12345, '2026-08-01', [], 1 ],
	[ 'B2026-0021', 'expense', 'hospitality', 5, '2026-08-02', [ 'share' => 70 ], 1 ],
	[ 'B2026-0022', 'expense', 'hospitality', -1001, '2026-08-03', [ 'share' => 70 ], 1 ],
	[ 'B2026-0023', 'income', 'income', 30000, '2026-02-20', [], 1 ],
	[ 'B2026-0024', 'income', 'income', 15000, '2026-09-09', [], 0 ],
	[ 'B2026-0025', 'income', 'vat-refund', 8000, '2026-10-01', [], 1 ],
	[ 'B2026-0026', 'income', 'vat-refund', -1000, '2026-10-15', [], 1 ],
	[ 'B2026-0027', 'income', 'private-use', 20000, '2026-12-31', [], 0 ],
	[ 'B2026-0028', 'income', 'asset-sale', 50000, '2026-11-11', [], 1 ],
	[ 'B2026-0029', 'income', 'income', 7777, '2026-09-10', [ 'state' => 'void' ], 0 ],
	[ 'B2026-0030', 'income', 'income', 1000, '2027-01-03', [], 1 ],
	[ 'B2026-0031', 'expense', 'other', 1001, '2026-09-20', [ 'share' => 50 ], 2 ],
	// The entries that are measured against the handovers (the latest at 2026-12-20T10:00:00Z, the earlier at 2026-11-01T00:00:00Z); each has a file, so that none of them is listed as one that lacks it
	[ 'B2026-0032', 'expense', 'supplies', 6000, '2026-11-15', [ 'created' => '2026-11-15T09:00:00Z', 'updated' => '2026-11-15T09:00:00Z' ], 1 ],
	[ 'B2026-0033', 'expense', 'supplies', 700, '2026-12-21', [ 'created' => '2026-12-21T08:00:00Z', 'updated' => '2026-12-21T08:00:00Z' ], 1 ],
	[ 'B2026-0034', 'expense', 'supplies', 800, '2026-12-01', [ 'updated' => '2026-12-22T08:00:00Z' ], 1 ],
	[ 'B2026-0035', 'expense', 'supplies', 900, '2026-12-02', [ 'state' => 'void', 'updated' => '2026-12-22T08:00:00Z' ], 1 ],
	[ 'B2026-0036', 'expense', 'supplies', 1100, '2026-12-20', [ 'created' => '2026-12-20T10:00:00Z', 'updated' => '2026-12-20T10:00:00Z' ], 1 ],
	[ 'B2026-0037', 'expense', 'supplies', 1200, '2026-12-20', [ 'created' => '2026-12-20T10:00:01Z', 'updated' => '2026-12-20T10:00:01Z' ], 1 ],
	[ 'B2026-0038', 'expense', 'supplies', 1300, '2026-12-03', [ 'updated' => '2026-12-20T10:00:00Z' ], 1 ],
	[ 'B2026-0040', 'expense', 'supplies', 1500, '2026-12-23', [ 'state' => 'void', 'created' => '2026-12-23T08:00:00Z', 'updated' => '2026-12-23T08:00:00Z' ], 1 ],
	[ 'B2026-0041', 'expense', 'supplies', 1600, '2026-11-16', [ 'created' => '2026-11-15T09:00:00Z', 'updated' => '2026-12-10T09:00:00Z' ], 1 ],
];

foreach( $made as [ $number, $kind, $category, $amount, $paid, $over, $files ] ) {

	$year = (int) ( $over['year'] ?? ( $number === 'B2026-0009' ? 2026 : substr( $number, 1, 4 ) ) );
	$refused[] = ceInsert( $wl, 'entries', ceEntry( array_merge( [ 'number' => $number, 'kind' => $kind, 'category' => $category, 'amount' => $amount, 'paid_on' => $paid, 'year' => $year, 'subject' => 'Entry '. $number, 'created' => $old, 'updated' => $old ], $over ) ) );
	$id = (int) ceRows( $wl, 'SELECT id FROM entries WHERE number = \''. $number. '\'' )[0]['id'];

	for( $at = 1; $at <= $files; $at++ )
		$refused[] = ceInsert( $wl, 'entry_files', [ 'entry_id' => $id, 'path' => '/data/crm/receipts/'. $year. '/'. $number. '-'. $at. '.pdf', 'sha256' => str_repeat( 'c', 64 ), 'bytes' => 100 + $at, 'type' => 'pdf', 'name' => $number. '-'. $at. '.pdf', 'created' => $old ] );
}

// The invoices, the offer, the draft and the credit notes: rows of the tables of the documents, the way the documents write them - the client is frozen into client_json, the day of the payment is paid_at
$a = ceRequest( $wl, $Sl['books@example.org'] );
$client = \Nino\Modules\Crm\Clients::add( $a, [ 'company' => 'Probe GmbH', 'email' => 'probe@example.org' ] );
\Nino\Modules\Crm\Db::close( $a );
$clientId = (int) ( is_array( $client ) === true ? $client['id'] : 0 );
$documents = [
	// number, category, state, date, paid_at, gross, division
	[ 'INV-2026-001', 'invoice', 'paid', '2026-01-15', '2026-01-20T00:00:00Z', 119000, 'alpha' ],
	[ 'INV-2026-002', 'invoice', 'paid', '2026-03-02', '2026-06-10T00:00:00Z', 59500, '' ],
	[ 'INV-2025-099', 'invoice', 'paid', '2025-12-31', '2026-01-05T00:00:00Z', 23800, '' ],
	[ 'INV-2026-050', 'invoice', 'paid', '2026-12-20', '2027-01-08T00:00:00Z', 11900, '' ],
	[ 'INV-2026-010', 'invoice', 'cancelled', '2026-05-05', '2026-05-20T00:00:00Z', 35700, '' ],
	[ 'INV-2026-020', 'invoice', 'sent', '2026-06-01', null, 47600, '' ],
	[ 'INV-2026-040', 'invoice', 'paid', '2026-12-31', '2026-12-31T23:59:59Z', 5950, '' ],
	[ 'INV-2026-001B', 'invoice', 'paid', '2026-01-01', '2025-12-31T23:30:00Z', 4000, '' ],
	[ '', 'invoice', 'draft', '2026-02-02', '2026-02-02T00:00:00Z', 99999, '' ],
	[ 'OFR-2026-001', 'offer', 'accepted', '2026-04-04', '2026-04-04T00:00:00Z', 77700, '' ],
	[ 'CR-2026-001', 'credit', 'sent', '2026-05-06', null, -35700, '' ],
	[ 'CR-2025-001', 'credit', 'sent', '2025-12-15', null, -1000, '' ],
];

foreach( $documents as [ $number, $category, $state, $date, $paid, $gross, $division ] )
	$refused[] = ceInsert( $wl, 'documents', [ 'category' => $category, 'client_id' => $clientId, 'number' => $number === '' ? null : $number, 'state' => $state, 'date' => $date, 'vat_mode' => 'small_business', 'net' => $gross, 'vat' => 0, 'gross' => $gross, 'client_json' => json_encode( [ 'company' => 'Kunde A' ] ), 'paid_at' => $paid, 'division' => $division, 'created' => $date. 'T08:00:00Z', 'updated' => $date. 'T08:00:00Z' ] );

check( 'the rows of the world are taken by the tables: two handovers, 42 entries of the project, their files, the invoices, the offer, the draft and the credit notes', array_filter( $refused ) === [] && $clientId > 0 && count( ceRows( $wl, 'SELECT id FROM entries' ) ) === 42 && count( ceRows( $wl, 'SELECT id FROM documents' ) ) === 12 );

$al = ceRequest( $wl, $Sl['books@example.org'] );
$year = \Nino\Modules\CrmExpenses\Ledger::year( $al, 2026 );
$ordered = array_column( $year['entries'], 'number' );
ceQuiet( 'no warning or notice of PHP was raised by the ledger' );

check( 'the year has the fields the docblock names, in that order', array_keys( $year ) === [ 'year', 'invoices', 'credits', 'entries', 'income', 'expenses', 'result', 'assets', 'foreign', 'missing', 'shifted', 'handover' ] && $year['year'] === 2026 );

// Entries of the year 2026 by the day of the payment and then the number: B2026-0009 was paid on 2025-12-30 and counts in 2026, B2026-0030 was paid on 2027-01-03 and counts in 2026, B2025-0001 was paid in 2026 and counts in 2025 and is not here
check( 'the entries are the ones that name the year, whatever the day of the payment is, cancelled ones included, by the day of the payment and then the number',
	$ordered === [ 'B2026-0043', 'B2026-0009', 'B2026-0001', 'B2026-0016', 'B2026-0002', 'B2026-0003', 'B2026-0023', 'B2026-0017', 'B2026-0004', 'B2026-0005', 'B2026-0006', 'B2026-0007', 'B2026-0008', 'B2026-0042', 'B2026-0018', 'B2026-0011', 'B2026-0012', 'B2026-0015', 'B2026-0019', 'B2026-0020', 'B2026-0021', 'B2026-0022',
		'B2026-0024', 'B2026-0029', 'B2026-0031', 'B2026-0025', 'B2026-0026', 'B2026-0028', 'B2026-0032', 'B2026-0041', 'B2026-0014', 'B2026-0034', 'B2026-0035', 'B2026-0038', 'B2026-0036', 'B2026-0037', 'B2026-0033', 'B2026-0040', 'B2026-0013', 'B2026-0027', 'B2026-0030' ] );

// What each entry counts for, in cents: 3333 x 70 / 100 = 2333,1 -> 2333 for each of three entries (6999, not 7000 of 9999 x 70 percent); 5 x 70 / 100 = 3,5 -> 4; -1001 x 70 / 100 = -700,7 -> -701; 1001 x 50 / 100 = 500,5 -> 501;
// the assets and the cancelled entries 0; the rest counts with its amount
$counted = array_column( $year['entries'], 'counted', 'number' );
check( 'each entry counts as the rule says: its share rounded half away from zero for the entry, a refund as a negative, 0 for the assets and for a cancelled entry',
	$counted === [ 'B2026-0043' => 0, 'B2026-0009' => 4000, 'B2026-0001' => 10000, 'B2026-0016' => 60000, 'B2026-0002' => 25050, 'B2026-0003' => -2000, 'B2026-0023' => 30000, 'B2026-0017' => 60000, 'B2026-0004' => 2333, 'B2026-0005' => 2333, 'B2026-0006' => 2333, 'B2026-0007' => 0, 'B2026-0008' => 0, 'B2026-0042' => 0, 'B2026-0018' => 60000,
		'B2026-0011' => 1999, 'B2026-0012' => 4901, 'B2026-0015' => 3000, 'B2026-0019' => 45000, 'B2026-0020' => 12345, 'B2026-0021' => 4, 'B2026-0022' => -701, 'B2026-0024' => 15000, 'B2026-0029' => 0, 'B2026-0031' => 501, 'B2026-0025' => 8000, 'B2026-0026' => -1000, 'B2026-0028' => 50000,
		'B2026-0032' => 6000, 'B2026-0041' => 1600, 'B2026-0014' => 8750, 'B2026-0034' => 800, 'B2026-0035' => 0, 'B2026-0038' => 1300, 'B2026-0036' => 1100, 'B2026-0037' => 1200, 'B2026-0033' => 700, 'B2026-0040' => 0, 'B2026-0013' => 120000, 'B2026-0027' => 20000, 'B2026-0030' => 1000 ] );

// The latest handover is at 2026-12-20T10:00:00Z (the row with the lower id: the earlier one is at 2026-11-01). Created after it: new. Created at its second: handed over. Written after it: changed, or voided where it is cancelled; written at its second: as handed over. A cancelled entry that was made after it is new.
$since = array_filter( array_column( $year['entries'], 'since', 'number' ), static fn( string $word ): bool => $word !== '' );
check( 'since is measured against the latest handover of the year: an entry made after it is new, one written after it is changed or voided, and an entry made or written in the second of the handover, or before it, is as it was handed over - also one the earlier handover did not have',
	$since === [ 'B2026-0034' => 'changed', 'B2026-0035' => 'voided', 'B2026-0037' => 'new', 'B2026-0033' => 'new', 'B2026-0040' => 'new' ] );
check( 'an entry made one second after the handover is new and one made in its second is not: the second of a handover belongs to what was handed over', $since['B2026-0037'] === 'new' && array_key_exists( 'B2026-0036', $since ) === false && array_key_exists( 'B2026-0038', $since ) === false );

$byNumber = array_column( $year['entries'], null, 'number' );
check( 'an entry has the fields of the entry as Entries::shape() gives them, then counted, its files and since - and no mark of a draft',
	array_keys( $byNumber['B2026-0031'] ) === [ 'id', 'number', 'kind', 'paid_on', 'receipt_date', 'year', 'amount', 'category', 'share', 'party', 'subject', 'reference', 'foreign_service', 'division', 'note', 'state', 'version', 'created', 'updated', 'counted', 'files', 'since' ] );
check( 'the files of an entry are its rows by id, each with its id, type, bytes, name, path and checksum; an entry with none has an empty list',
	array_column( $byNumber['B2026-0031']['files'], 'name' ) === [ 'B2026-0031-1.pdf', 'B2026-0031-2.pdf' ] && array_keys( $byNumber['B2026-0031']['files'][1] ) === [ 'id', 'type', 'bytes', 'name', 'path', 'sha256' ] && $byNumber['B2026-0031']['files'][1]['bytes'] === 102
	&& $byNumber['B2026-0031']['files'][1]['path'] === '/data/crm/receipts/2026/B2026-0031-2.pdf' && $byNumber['B2026-0012']['files'] === [] && $byNumber['B2026-0031']['files'][0]['id'] < $byNumber['B2026-0031']['files'][1]['id'] );

// The invoices paid in 2026, by the day of the payment and then the number - INV-2026-002 is older than INV-2026-010 and was paid after it. INV-2025-099 was made on 2025-12-31 and paid on 2026-01-05: it counts in 2026. INV-2026-050 was made in 2026 and paid in 2027 and INV-2026-001B was paid at 23:30 UTC on 2025-12-31: not in 2026.
// The cancelled invoice INV-2026-010 counts with its gross. The draft and the offer have a day of payment and count for nothing; the credit notes are not invoices.
check( 'the invoices are the ones paid in the year, by the day of the payment: one made in the year before and paid in this one is in, one made in this year and paid in the next one is out, a cancelled one that was paid is in with its gross, and no offer, draft or credit note is',
	$year['invoices'] === [
		[ 'number' => 'INV-2025-099', 'paid_at' => '2026-01-05', 'date' => '2025-12-31', 'client_title' => 'Kunde A', 'gross' => 23800, 'state' => 'paid', 'division' => '' ],
		[ 'number' => 'INV-2026-001', 'paid_at' => '2026-01-20', 'date' => '2026-01-15', 'client_title' => 'Kunde A', 'gross' => 119000, 'state' => 'paid', 'division' => 'alpha' ],
		[ 'number' => 'INV-2026-010', 'paid_at' => '2026-05-20', 'date' => '2026-05-05', 'client_title' => 'Kunde A', 'gross' => 35700, 'state' => 'cancelled', 'division' => '' ],
		[ 'number' => 'INV-2026-002', 'paid_at' => '2026-06-10', 'date' => '2026-03-02', 'client_title' => 'Kunde A', 'gross' => 59500, 'state' => 'paid', 'division' => '' ],
		[ 'number' => 'INV-2026-040', 'paid_at' => '2026-12-31', 'date' => '2026-12-31', 'client_title' => 'Kunde A', 'gross' => 5950, 'state' => 'paid', 'division' => '' ],
	] );
check( 'the credit notes are the ones dated in the year, with their negative gross, and they count for nothing', $year['credits'] === [ [ 'number' => 'CR-2026-001', 'date' => '2026-05-06', 'client_title' => 'Kunde A', 'gross' => -35700, 'state' => 'sent', 'division' => '' ] ] );

// Expenses of the active entries that count, in the order of the list of the categories; amount is the sum of the amounts, counted the sum of what each counts for
// goods 10000 - 2000 = 8000 (2) · services 25050 (1) · depreciation 120000 (1) · rent 3 x 60000 = 180000 (3) · telecom 3000 (1) · travel 12345 (1) · it 1999 + 4901 = 6900 (2)
// supplies 4000 + 6000 + 700 + 800 + 1100 + 1200 + 1300 + 1600 = 16700 (8; the two cancelled ones are none of it) · vat-paid 45000 (1)
// hospitality: amount 3 x 3333 + 5 - 1001 = 9003, counted 3 x 2333 + 4 - 701 = 6302 (5) · mileage 8750 (1) · other amount 1001, counted 501 (1)
check( 'the expenses are the active entries of the categories that count, one line for each category that has some, in the order of the list: the count, the sum of the amounts and the sum of what they count for',
	$year['expenses']['categories'] === [ 'goods' => [ 'count' => 2, 'amount' => 8000, 'counted' => 8000 ], 'services' => [ 'count' => 1, 'amount' => 25050, 'counted' => 25050 ], 'depreciation' => [ 'count' => 1, 'amount' => 120000, 'counted' => 120000 ], 'rent' => [ 'count' => 3, 'amount' => 180000, 'counted' => 180000 ],
		'telecom' => [ 'count' => 1, 'amount' => 3000, 'counted' => 3000 ], 'travel' => [ 'count' => 1, 'amount' => 12345, 'counted' => 12345 ], 'it' => [ 'count' => 2, 'amount' => 6900, 'counted' => 6900 ], 'supplies' => [ 'count' => 8, 'amount' => 16700, 'counted' => 16700 ],
		'vat-paid' => [ 'count' => 1, 'amount' => 45000, 'counted' => 45000 ], 'hospitality' => [ 'count' => 5, 'amount' => 9003, 'counted' => 6302 ], 'mileage' => [ 'count' => 1, 'amount' => 8750, 'counted' => 8750 ], 'other' => [ 'count' => 1, 'amount' => 1001, 'counted' => 501 ] ] );
// 8000 + 25050 + 120000 + 180000 + 3000 + 12345 + 6900 + 16700 + 45000 + 6302 + 8750 + 501 = 432548 counted; the amounts are the same up to hospitality (9003 for 6302) and other (1001 for 501): 432548 + 2701 + 500 = 435749; 27 entries
check( 'the total of the expenses is the sum of the lines: the count, the amounts and what they count for', $year['expenses']['total'] === [ 'count' => 27, 'amount' => 435749, 'counted' => 432548 ] );

// Income of the entries: income 30000 + 15000 + 1000 = 46000 (3) · vat-refund 8000 - 1000 = 7000 (2) · asset-sale 50000 (1) · private-use 20000 (1): 123000 (7)
// Invoices: 23800 + 119000 + 59500 + 35700 + 5950 = 243950 (5). Together 366950 (12)
check( 'the income has the invoices of the year with their count and sum, the entries of each category of income in the order of the list, and the total of both',
	$year['income'] === [ 'invoices' => [ 'count' => 5, 'amount' => 243950 ], 'categories' => [ 'income' => [ 'count' => 3, 'amount' => 46000, 'counted' => 46000 ], 'vat-refund' => [ 'count' => 2, 'amount' => 7000, 'counted' => 7000 ], 'asset-sale' => [ 'count' => 1, 'amount' => 50000, 'counted' => 50000 ],
		'private-use' => [ 'count' => 1, 'amount' => 20000, 'counted' => 20000 ] ], 'total' => [ 'count' => 12, 'amount' => 366950, 'counted' => 366950 ] ] );
// 366950 - 432548 = -65598: a year may end below nothing
check( 'the result is the income less the expenses, and may be below nothing', $year['result'] === -65598 );
check( 'the assets are listed and not summed into the expenses: the active entries of the category that counts for nothing, with their sum', $year['assets'] === [ 'list' => [ [ 'id' => $byNumber['B2026-0007']['id'], 'number' => 'B2026-0007', 'paid_on' => '2026-03-10', 'party' => '', 'subject' => 'Entry B2026-0007', 'amount' => 150000 ] ], 'sum' => 150000 ] && isset( $year['expenses']['categories']['assets'] ) === false );
// 1999 + 4901 + 3333 (the amount, not the 2333 it counts for) = 10233; the cancelled entry of 5000 that carries the mark is none of it
check( 'the services bought from abroad are counted and summed with their amounts over the active entries that carry the mark, whatever each counts for', $year['foreign'] === [ 'count' => 3, 'sum' => 10233 ] );
check( 'the entries that lack a file are the active ones of a category that expects one: a telecom entry, an IT entry and an income that have none are listed; a depreciation, a mileage and a private use that have none are not, nor is a cancelled entry',
	$year['missing'] === [ [ 'id' => $byNumber['B2026-0012']['id'], 'number' => 'B2026-0012' ], [ 'id' => $byNumber['B2026-0015']['id'], 'number' => 'B2026-0015' ], [ 'id' => $byNumber['B2026-0024']['id'], 'number' => 'B2026-0024' ] ] );
check( 'the entries whose tax year is not the year of their day are listed: paid on 2025-12-30 and counted in 2026, paid on 2027-01-03 and counted in 2026',
	$year['shifted'] === [ [ 'id' => $byNumber['B2026-0009']['id'], 'number' => 'B2026-0009', 'paid_on' => '2025-12-30', 'year' => 2026 ], [ 'id' => $byNumber['B2026-0030']['id'], 'number' => 'B2026-0030', 'paid_on' => '2027-01-03', 'year' => 2026 ] ] );
check( 'the handover is the latest one of the year, the one of the latest time and not the one of the highest id', ( $year['handover']['id'] ?? 0 ) === 1 && ( $year['handover']['at'] ?? '' ) === '2026-12-20T10:00:00Z' && ( $year['handover']['by'] ?? '' ) === 'books@example.org' && array_keys( (array) $year['handover'] ) === [ 'id', 'year', 'at', 'by', 'entries', 'income', 'expenses' ] && $year['handover']['year'] === 2026 );

// The same rows, the other year: B2025-0001 was paid on 2026-01-02 and counts in 2025; the invoice that was paid at 23:30 UTC on 2025-12-31 (the day of a server that is ahead of Germany by an hour is the first of January) is of 2025
$earlier = \Nino\Modules\CrmExpenses\Ledger::year( $al, 2025 );
check( 'a year has its own entries and its own invoices: the entry that names 2025 is there and not in 2026 - whatever its day is - and the invoice paid at 23:30 UTC on the last day of 2025 is of 2025, not of the year of its date',
	array_column( $earlier['entries'], 'number' ) === [ 'B2025-0001' ] && array_column( (array) $earlier['invoices'], 'number' ) === [ 'INV-2026-001B' ] && array_column( $earlier['shifted'], 'number' ) === [ 'B2025-0001' ] && $earlier['handover'] === null
	&& array_filter( array_column( $earlier['entries'], 'since' ), static fn( string $word ): bool => $word !== '' ) === [] && $earlier['credits'] === [ [ 'number' => 'CR-2025-001', 'date' => '2025-12-15', 'client_title' => 'Kunde A', 'gross' => -1000, 'state' => 'sent', 'division' => '' ] ]
	&& $earlier['expenses']['total'] === [ 'count' => 1, 'amount' => 9900, 'counted' => 9900 ] && $earlier['income']['total'] === [ 'count' => 1, 'amount' => 4000, 'counted' => 4000 ] && $earlier['result'] === -5900 );
$none = \Nino\Modules\CrmExpenses\Ledger::year( $al, 2024 );
check( 'a year with nothing has no entries and no invoices - [] and not null - and sums of 0', $none['entries'] === [] && $none['invoices'] === [] && $none['credits'] === [] && $none['income'] === [ 'invoices' => [ 'count' => 0, 'amount' => 0 ], 'categories' => [], 'total' => [ 'count' => 0, 'amount' => 0, 'counted' => 0 ] ]
	&& $none['expenses'] === [ 'categories' => [], 'total' => [ 'count' => 0, 'amount' => 0, 'counted' => 0 ] ] && $none['result'] === 0 && $none['assets'] === [ 'list' => [], 'sum' => 0 ] && $none['foreign'] === [ 'count' => 0, 'sum' => 0 ] && $none['missing'] === [] && $none['shifted'] === [] && $none['handover'] === null );
ceQuiet( 'no warning or notice of PHP was raised by the other years' );

// The cancelled acquisition B2026-0042 (20000) is none of the assets and the cancelled B2026-0043 (paid on 2025-12-29, counted in 2026) is none of the shifted: the lists below name the active ones only
// The list of the page takes its sums from the ledger: the entries of 2026 are 41 (39 and the two cancelled ones B2026-0042 and B2026-0043), the active ones that count are the same ones the year counts (432548 of expense, 123000 of income) - the invoices are no entries and are not in it
$list2026 = ceBody( $wl, $Sl['books@example.org'], 'crm-expenses/list', [ 'year' => 2026 ] );
$listBooks = ceBody( $wl, $Sl['books@example.org'], 'crm-expenses/list', [ 'year' => 2026, 'category' => 'hospitality' ] );
check( 'the sums of the list are the sums of the ledger: all the entries of the year, and - where a filter keeps some - only those', ( $list2026['sums'] ?? [] ) === [ 'expenses' => 432548, 'income' => 123000, 'count' => 41 ] && ( $listBooks['sums'] ?? [] ) === [ 'expenses' => 6302, 'income' => 0, 'count' => 5 ] );
// 5 x 70 / 100 = 3,5 -> 4 and -5 x 70 / 100 = -3,5 -> -4: half a cent goes away from zero for a refund as it does for a payment (a floor of 3,5 + 0,5 would make -3)
check( 'half a cent is rounded away from zero by counted(), for a payment and for a refund alike, and a cancelled entry counts for 0', \Nino\Modules\CrmExpenses\Ledger::counted( [ 'kind' => 'expense', 'amount' => -5, 'share' => 70, 'category' => 'hospitality', 'state' => 'active' ] ) === -4
	&& \Nino\Modules\CrmExpenses\Ledger::counted( [ 'kind' => 'expense', 'amount' => 5, 'share' => 70, 'category' => 'hospitality', 'state' => 'active' ] ) === 4 && \Nino\Modules\CrmExpenses\Ledger::counted( [ 'kind' => 'expense', 'amount' => 5, 'share' => 70, 'category' => 'hospitality', 'state' => 'void' ] ) === 0 );
check( 'the one function that counts a set of entries is Ledger::sums(): the sums of the list are what it says of the rows - and a row of a category that is none counts for nothing',
	$list2026['sums'] === \Nino\Modules\CrmExpenses\Ledger::sums( (array) $list2026['rows'] ) && \Nino\Modules\CrmExpenses\Ledger::sums( [ [ 'kind' => 'expense', 'amount' => 100, 'share' => 100, 'category' => 'nonsense', 'state' => 'active' ], [ 'kind' => 'expense', 'amount' => -1001, 'share' => 70, 'category' => 'hospitality', 'state' => 'active' ] ] ) === [ 'expenses' => -701, 'income' => 0, 'count' => 2 ] );

// Without the package of the documents: the invoices are not there, and the answer says so with null and does not sum them as nothing
[ $wn, $Sn ] = ceWorld( 'ledger-no-documents', [ 'basis', 'crm', 'crm-expenses' ] );
ceInsert( $wn, 'entries', ceEntry( [ 'number' => 'B2026-0001', 'kind' => 'income', 'category' => 'income', 'amount' => 20000, 'year' => 2026, 'paid_on' => '2026-02-02' ] ) );
ceInsert( $wn, 'entries', ceEntry( [ 'number' => 'B2026-0002', 'kind' => 'expense', 'category' => 'supplies', 'amount' => 7500, 'year' => 2026, 'paid_on' => '2026-02-03' ] ) );
$an = ceRequest( $wn, $Sn['books@example.org'] );
$bare = \Nino\Modules\CrmExpenses\Ledger::year( $an, 2026 );
check( 'with the documents off the invoices and the credit notes are null - "not there" is something else than "none" - and the income has no invoices line; the entries are counted',
	$bare['invoices'] === null && $bare['credits'] === null && $bare['income'] === [ 'invoices' => null, 'categories' => [ 'income' => [ 'count' => 1, 'amount' => 20000, 'counted' => 20000 ] ], 'total' => [ 'count' => 1, 'amount' => 20000, 'counted' => 20000 ] ] && $bare['expenses']['total'] === [ 'count' => 1, 'amount' => 7500, 'counted' => 7500 ] && $bare['result'] === 12500 );
ceQuiet( 'no warning or notice of PHP was raised by the ledger of a project without the documents' );

// The documents on in a project and the table empty: [] - not null
[ $we, $Se ] = ceWorld( 'ledger-no-invoices', [ 'basis', 'crm', 'pdf', 'crm-documents', 'crm-expenses' ] );
$ae = ceRequest( $we, $Se['books@example.org'] );
$empty = \Nino\Modules\CrmExpenses\Ledger::year( $ae, 2026 );
check( 'with the documents on and no invoice at all the invoices are an empty list and the income says 0 of them', $empty['invoices'] === [] && $empty['credits'] === [] && $empty['income']['invoices'] === [ 'count' => 0, 'amount' => 0 ] );
ceQuiet( 'no warning or notice of PHP was raised by the ledger of a project without invoices' );

echo "\nThe journal and the overview of a tax year\n";

/**
 *	One GET of the route of the exports, the whole way a request of the site takes
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$name					What follows /crm/euer/
 *
 *	@return 	array											[ status, the headers, the body ]
 */
function ceEuer( string $where, ?array $session, string $name ): array {

	$a = ceRequest( $where, $session );
	$request = \Nino\request( $a, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/crm/euer/'. $name, 'REMOTE_ADDR' => '127.0.0.1' ] );
	$response = $request['/nino/http/response'];
	$headers = (array) ( $response['header'] ?? [] );
	ksort( $headers );

	return [ (int) $response['statusCode'], $headers, (string) ( $response['body'] ?? '' ) ];
}

/**
 *	The cells of a CSV file as a spreadsheet reads them: a semicolon between the cells, CRLF at the end of a line, a cell in quotes where it holds a semicolon, a quote or a line break
 *
 *	@param		string		$bytes				Without the byte order mark
 *
 *	@return 	array											The lines, each a list of cells
 */
function ceCsv( string $bytes ): array {

	$rows = [];
	$row = [];
	$cell = '';
	$quoted = false;
	$length = strlen( $bytes );

	for( $at = 0; $at < $length; $at++ ) {

		$char = $bytes[$at];

		if( $quoted === true ) {

			if( $char !== '"' )
				$cell .= $char;
			elseif( ( $bytes[$at + 1] ?? '' ) === '"' ) {
				$cell .= '"';
				$at++;
			}
			else
				$quoted = false;
		}
		elseif( $char === '"' )
			$quoted = true;
		elseif( $char === ';' ) {
			$row[] = $cell;
			$cell = '';
		}
		elseif( $char === "\r" && ( $bytes[$at + 1] ?? '' ) === "\n" ) {
			$row[] = $cell;
			$rows[] = $row;
			$row = [];
			$cell = '';
			$at++;
		}
		else
			$cell .= $char;
	}

	return $rows;
}

/**
 *	Cents of an amount as the journal writes it: 1234,56 and -12,50
 *
 *	@param		string		$text
 *
 *	@return 	int
 */
function ceCents( string $text ): int {

	[ $whole, $part ] = explode( ',', ltrim( $text, '-' ) ) + [ 1 => '0' ];

	return ( str_starts_with( $text, '-' ) === true ? -1 : 1 ) * ( (int) $whole * 100 + (int) $part );
}

/**
 *	The text of a PDF, its blanks as one, or null where the tool is not there
 *
 *	@param		string		$bytes
 *	@param		int|null	$page					Only this page
 *
 *	@return 	string|null
 */
function cePdfText( string $bytes, ?int $page = null ): ?string {

	if( trim( (string) shell_exec( 'command -v pdftotext 2>/dev/null' ) ) === '' )
		return null;

	$file = ceTmp( $bytes );
	$text = (string) shell_exec( 'pdftotext -q '. ( $page === null ? '' : '-f '. $page. ' -l '. $page. ' ' ). escapeshellarg( $file ). ' - 2>/dev/null' );
	unlink( $file );

	return trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $text ) );
}

/**
 *	The number of pages of a PDF, 0 where the tool is not there
 *
 *	@param		string		$bytes
 *
 *	@return 	int
 */
function cePdfPages( string $bytes ): int {

	if( trim( (string) shell_exec( 'command -v pdfinfo 2>/dev/null' ) ) === '' )
		return 0;

	$file = ceTmp( $bytes );
	$info = (string) shell_exec( 'pdfinfo '. escapeshellarg( $file ). ' 2>/dev/null' );
	unlink( $file );

	return preg_match( '/^Pages:\s+(\d+)/m', $info, $found ) === 1 ? (int) $found[1] : 0;
}

/**
 *	Every row of every table of a world: what a request that may not write has to leave as it found it
 *
 *	@param		string		$where
 *
 *	@return 	string										A hash of the rows
 */
function ceHash( string $where ): string {

	$all = [];

	foreach( ceRows( $where, 'SELECT name FROM sqlite_master WHERE type = \'table\' ORDER BY name' ) as $table )
		$all[$table['name']] = ceRows( $where, 'SELECT * FROM "'. $table['name']. '" ORDER BY 1' );

	return md5( serialize( $all ) );
}

$wordsDe = (array) include $source. '/Surface/text/de_DE.php';
$wordsEn = (array) include $source. '/Surface/text/en_US.php';
$say = static fn( string $key ): string => (string) $wordsDe[$key];
$normal = static fn( string $text ): string => trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $text ) );
$hasPdfText = cePdfText( '%PDF-1.4' ) !== null;

check( 'the call into the PDF that tells what it cannot print is pinned: Pdf::unprintableHtml() takes the html and answers the characters', ceSignature( \Nino\Modules\Pdf::class, 'unprintableHtml' ) === 'public static unprintableHtml( string $html ): array' );

echo "\n  The cells\n";

$csv = \Nino\Modules\CrmExpenses\Csv::class;
check( 'a text that begins with = + - @, a tab or a carriage return is led by an apostrophe; any other text is as it is, and a null byte is dropped', array_map( [ $csv, 'text' ], [ '=1+1', '+1', '-1', '@x', "\tx", "\rx", 'plain', '', 'a=b', "a\0b" ] ) === [ '\'=1+1', '\'+1', '\'-1', '\'@x', "'\tx", "'\rx", 'plain', '', 'a=b', 'ab' ] );
check( 'an amount has the comma, the cents and a minus for a refund, no thousands mark and never an apostrophe', array_map( [ $csv, 'amount' ], [ 123456, 5, 0, -1250, -5, 100000000, 1000 ] ) === [ '1234,56', '0,05', '0,00', '-12,50', '-0,05', '1000000,00', '10,00' ] );
check( 'a line is quoted where a cell holds a semicolon, a quote or a line break, a quote inside doubled, and the file has the byte order mark and ends every line with CRLF',
	$csv::line( [ 'a;b', 'say "x"', "two\nlines", 'plain', '' ] ) === '"a;b";"say ""x""";"two'. "\n". 'lines";plain;' && $csv::file( [ 'one', 'two' ] ) === "\xEF\xBB\xBFone\r\ntwo\r\n" && $csv::day( '2026-03-02' ) === '02.03.2026' && $csv::day( '' ) === '' && $csv::day( 'x' ) === '' );

echo "\n  The right to the route\n";

[ $wx, $Sx ] = ceWorld( 'export-cells', [ 'basis', 'crm', 'pdf', 'crm-documents', 'crm-expenses' ] );
ceAnswer( $wx, $Sx['admin@example.org'], 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Alpha', 'order' => 10 ] ] );

$sessions = [ 'nobody' => null, 'no right at all' => $Sl['plain@example.org'], 'the CRM only' => $Sl['crm@example.org'], 'the package only' => $Sl['panel@example.org'], 'both' => $Sl['books@example.org'], 'everything' => $Sl['admin@example.org'] ];
$rights = [];

foreach( [ '2026.csv', '2026.pdf', '2026.zip', 'x' ] as $name )
	foreach( $sessions as $who => $session )
		$rights[$name][$who] = ceEuer( $wl, $session, $name )[0];

check( 'nobody is told 401 whatever the name is - a visitor learns nothing from an answer - and an account that lacks the permission of the CRM or the one of the package is told 403, before the name is looked at',
	array_map( static fn( array $one ): array => array_intersect_key( $one, [ 'nobody' => 0, 'no right at all' => 0, 'the CRM only' => 0, 'the package only' => 0 ] ), $rights ) === array_fill_keys( [ '2026.csv', '2026.pdf', '2026.zip', 'x' ], [ 'nobody' => 401, 'no right at all' => 403, 'the CRM only' => 403, 'the package only' => 403 ] ) );
check( 'an account with both permissions has the journal, the overview and the package, and one with everything has them too; a name that is no year with csv, pdf or zip is 404 for all', $rights['2026.csv']['both'] === 200 && $rights['2026.csv']['everything'] === 200 && $rights['2026.pdf']['both'] === 200 && $rights['2026.pdf']['everything'] === 200
	&& $rights['2026.zip']['both'] === ( class_exists( '\ZipArchive' ) === true ? 200 : 409 ) && $rights['2026.zip']['everything'] === $rights['2026.zip']['both'] && $rights['x']['both'] === 404 );

$refusals = [];

foreach( [ '2026.csv', '2026.pdf', '2026.zip.zip' ] as $name )
	foreach( [ 'nobody', 'no right at all', 'both' ] as $who ) {
		[ $statusR, $headersR, ] = ceEuer( $wl, $sessions[$who], $name );

		if( $statusR !== 200 )
			$refusals[$name. ' '. $who. ' '. $statusR] = [ $headersR['Cache-Control'] ?? null, $headersR['X-Content-Type-Options'] ?? null ];
	}

check( 'every refusal of the route - 401, 403 and 404 - is never stored by a cache and never read as another type', array_keys( $refusals ) === [ '2026.csv nobody 401', '2026.csv no right at all 403', '2026.pdf nobody 401', '2026.pdf no right at all 403', '2026.zip.zip nobody 401', '2026.zip.zip no right at all 403', '2026.zip.zip both 404' ]
	&& array_unique( array_map( 'json_encode', array_values( $refusals ) ) ) === [ json_encode( [ 'private, no-store', 'nosniff' ] ) ] );

$bad = [];

foreach( [ '', '26.csv', '202.csv', '20260.csv', 'abcd.csv', '2026', '2026.', '2026.CSV', '2026.csv/x', '2026.csv.pdf', '-2026.csv', '2026.csv?x', '../2026.csv', '2026.xml', '2026.ZIP', '2026.zip.zip', '2026.zip/x' ] as $name )
	$bad[$name] = ceEuer( $wl, $Sl['books@example.org'], $name )[0];

check( 'a year is four digits and the ending is csv, pdf or zip, in lower case: any other name is 404, and nothing of it reaches the ledger', array_unique( array_values( array_diff_key( $bad, [ '2026.csv?x' => 0 ] ) ) ) === [ 404 ] && ceEuer( $wl, $Sl['books@example.org'], '2026.csv?x' )[0] === 200 );
check( 'a year that has nothing is still a file: the journal is the head of the columns alone', ( static function() use ( $wl, $Sl ): bool {

	[ $status, , $body ] = ceEuer( $wl, $Sl['books@example.org'], '1999.csv' );

	return $status === 200 && count( ceCsv( substr( $body, 3 ) ) ) === 1;
} )() );
ceQuiet( 'no warning or notice of PHP was raised by the refusals of the route' );

echo "\n  The journal\n";

[ $status, $headers, $body ] = ceEuer( $wl, $Sl['books@example.org'], '2026.csv' );
$lines = ceCsv( substr( $body, 3 ) );
$head = array_shift( $lines );
$columns = array_map( static fn( string $key ): string => $say( 'exp.csv-col-'. $key ), \Nino\Modules\CrmExpenses\Journal::COLUMNS );
check( 'the journal is the file of the tax year: the byte order mark, the columns of the sheet in their order in the words of the language of the page, CRLF at the end of every line and one line for each of the 5 invoices and the 41 entries',
	$status === 200 && str_starts_with( $body, "\xEF\xBB\xBF" ) === true && $head === $columns && count( $columns ) === 17 && count( array_unique( $columns ) ) === 17 && count( $lines ) === 46 && array_unique( array_map( 'count', $lines ) ) === [ 17 ]
	&& substr_count( $body, "\r\n" ) === 47 && substr_count( $body, "\n" ) === 47 && str_ends_with( $body, "\r\n" ) === true );
check( 'the answer is an attachment with the name of the year in ASCII, never stored by a cache and never read as another type',
	$headers['Content-Type'] === 'text/csv; charset=utf-8' && $headers['Content-Disposition'] === 'attachment; filename="EUER-2026-journal.csv"' && $headers['X-Content-Type-Options'] === 'nosniff' && $headers['Cache-Control'] === 'private, no-store' && preg_match( '/^[\x20-\x7e]+$/D', $headers['Content-Disposition'] ) === 1 );

$byNumber = [];

foreach( $lines as $line )
	$byNumber[$line[0]] = $line;

$days = array_map( static fn( array $line ): string => implode( '-', array_reverse( explode( '.', $line[2] ) ) ), $lines );
$sorted = array_map( null, $days, array_column( $lines, 0 ) );
$expect = $sorted;
usort( $expect, static fn( array $one, array $two ): int => $one <=> $two );
check( 'the lines are by the day of the payment and then the number; every day is d.m.Y', $sorted === $expect && array_filter( array_column( $lines, 2 ), static fn( string $day ): bool => preg_match( '/^\d{2}\.\d{2}\.\d{4}$/D', $day ) !== 1 ) === [] && array_filter( array_column( $lines, 3 ), static fn( string $day ): bool => preg_match( '/^\d{2}\.\d{2}\.\d{4}$/D', $day ) !== 1 ) === [] && $lines[0][0] === 'B2026-0043' );
check( 'the numbers are the ones of the ledger: every invoice that was paid in the year and every entry of it, the cancelled ones and the acquisitions too, each once', ( static function() use ( $lines, $al ): bool {

	$ledger = \Nino\Modules\CrmExpenses\Ledger::year( $al, 2026 );
	$numbers = array_merge( array_column( (array) $ledger['invoices'], 'number' ), array_column( $ledger['entries'], 'number' ) );
	$got = array_column( $lines, 0 );
	sort( $numbers );
	sort( $got );

	return $numbers === $got && count( $got ) === count( array_unique( $got ) );
} )() );

// The Gezählt of the income - the invoices and the entries of income - less the Gezählt of the expenses, read out of the file: 366950 - 432548 = -65598, the result the ledger has and the figure that was worked out by hand for it
$income = 0;
$expense = 0;

foreach( $lines as $line ) {

	if( in_array( $line[1], [ $say( 'exp.csv-kind-invoice' ), $say( 'exp.kind-income' ) ], true ) === true )
		$income += ceCents( $line[10] );
	elseif( $line[1] === $say( 'exp.kind-expense' ) )
		$expense += ceCents( $line[10] );
}

$ledger2026 = \Nino\Modules\CrmExpenses\Ledger::year( $al, 2026 );
check( 'the journal is the calculation: the counted column of the income less the one of the expenses is the result of the ledger and the figure worked out by hand - 3669,50 less 4325,48', $income === 366950 && $expense === 432548 && $income - $expense === $ledger2026['result'] && $ledger2026['result'] === -65598 );
check( 'the income of the journal splits as the ledger has it: 5 invoices of 2439,50', array_sum( array_map( static fn( array $line ): int => $line[1] === $say( 'exp.csv-kind-invoice' ) ? ceCents( $line[10] ) : 0, $lines ) ) === 243950
	&& count( array_filter( $lines, static fn( array $line ): bool => $line[1] === $say( 'exp.csv-kind-invoice' ) ) ) === 5 );

$void = $byNumber['B2026-0042'];
$asset = $byNumber['B2026-0007'];
$cancelledInvoice = $byNumber['INV-2026-010'];
$refund = $byNumber['B2026-0022'];
check( 'a cancelled entry and an acquisition stand in the journal with their amount and count for 0; the amount of a refund keeps its minus and the counted column has no sign of its own', [ $void[8], $void[10], $void[15] ] === [ '200,00', '0,00', $say( 'exp.csv-state-void' ) ] && [ $asset[8], $asset[10], $asset[15] ] === [ '1500,00', '0,00', '' ]
	&& [ $refund[8], $refund[9], $refund[10] ] === [ '-10,01', '70', '-7,01' ] );
check( 'a cancelled invoice that was paid counts with its gross and has no state of an entry; an invoice has the kind, the day of the payment and of its date, the year, the client as it was frozen, the gross as the amount, a share of 100 and its division as stored',
	[ $cancelledInvoice[1], $cancelledInvoice[2], $cancelledInvoice[3], $cancelledInvoice[4], $cancelledInvoice[5], $cancelledInvoice[8], $cancelledInvoice[9], $cancelledInvoice[10], $cancelledInvoice[15] ] === [ $say( 'exp.csv-kind-invoice' ), '20.05.2026', '05.05.2026', '2026', 'Kunde A', '357,00', '100', '357,00', '' ]
	&& $byNumber['INV-2026-001'][13] === 'alpha' && $byNumber['INV-2026-002'][13] === '' );
check( 'an entry has its category in the words of the page, the mark of the service from abroad, the names of its files joined by a space and the state against the latest handover: new, changed, cancelled or nothing',
	$byNumber['B2026-0004'][7] === $say( 'cat.hospitality' ) && $byNumber['B2026-0004'][12] === $say( 'exp.yes' ) && $byNumber['B2026-0005'][12] === '' && $byNumber['B2026-0031'][14] === 'B2026-0031-1.pdf B2026-0031-2.pdf' && $byNumber['B2026-0012'][14] === ''
	&& $byNumber['B2026-0033'][15] === $say( 'exp.csv-state-new' ) && $byNumber['B2026-0034'][15] === $say( 'exp.csv-state-changed' ) && $byNumber['B2026-0035'][15] === $say( 'exp.csv-state-void' ) && $byNumber['B2026-0036'][15] === '' && $byNumber['B2026-0001'][15] === ''
	&& count( array_unique( [ $say( 'exp.csv-state-new' ), $say( 'exp.csv-state-changed' ), $say( 'exp.csv-state-void' ) ] ) ) === 3 );
check( 'the day of the invoice of an entry that names none is the day of its payment, and the one it names is its own', $byNumber['B2026-0001'][2] === '10.01.2026' && $byNumber['B2026-0001'][3] === '10.01.2026' && $byNumber['B2026-0001'][4] === '2026' && array_key_exists( 'B2025-0001', $byNumber ) === false );

// The journal says it in the language of the page and the lines are the same
$english = $Sl['books@example.org'];
$english[$wl]['./admin/locale'] = 'en_US';
$linesEn = ceCsv( substr( ceEuer( $wl, $english, '2026.csv' )[2], 3 ) );
$headEn = array_shift( $linesEn );
check( 'the head of the journal is in the language of the request and its lines are the same cells in any language but the words of the kind, the category and the state',
	$headEn === array_map( static fn( string $key ): string => (string) $wordsEn['exp.csv-col-'. $key], \Nino\Modules\CrmExpenses\Journal::COLUMNS ) && $headEn !== $head && count( $linesEn ) === count( $lines )
	&& array_column( $linesEn, 0 ) === array_column( $lines, 0 ) && array_column( $linesEn, 8 ) === array_column( $lines, 8 ) && array_column( $linesEn, 10 ) === array_column( $lines, 10 ) && array_column( $linesEn, 2 ) === array_column( $lines, 2 ) );

$again = ceEuer( $wl, $Sl['books@example.org'], '2026.csv' )[2];
check( 'the same rows give the same bytes: the journal made twice is the same file', $again === $body && hash( 'sha256', $again ) === hash( 'sha256', $body ) );
ceQuiet( 'no warning or notice of PHP was raised by the journal' );

echo "\n  What a person typed\n";

$triggers = [ '=1+1', '+1', '-1', '@x', "\tx", "\rx" ];
$formula = [ 'a;b', 'say "x"', "two\nlines", 'tail' ];

foreach( $triggers as $at => $trigger )
	ceInsert( $wx, 'entries', ceEntry( [ 'number' => 'B2026-1'. sprintf( '%03d', $at ), 'year' => 2026, 'paid_on' => '2026-04-0'. ( $at + 1 ), 'party' => $trigger, 'subject' => $trigger, 'note' => $trigger, 'reference' => $trigger, 'amount' => 1000 + $at ] ) );

foreach( $formula as $at => $text )
	ceInsert( $wx, 'entries', ceEntry( [ 'number' => 'B2026-2'. sprintf( '%03d', $at ), 'year' => 2026, 'paid_on' => '2026-05-0'. ( $at + 1 ), 'party' => $text, 'subject' => $text, 'note' => $text, 'reference' => $text, 'amount' => 2000 + $at ] ) );

ceInsert( $wx, 'entries', ceEntry( [ 'number' => 'B2026-3000', 'year' => 2026, 'paid_on' => '2026-06-01', 'amount' => -1250, 'subject' => 'Refund' ] ) );
ceInsert( $wx, 'entries', ceEntry( [ 'number' => 'B2026-3001', 'year' => 2026, 'paid_on' => '2026-06-02', 'kind' => 'income', 'category' => 'income', 'amount' => -4000, 'subject' => 'Income refund' ] ) );
ceInsert( $wx, 'entries', ceEntry( [ 'number' => 'B2026-3002', 'year' => 2026, 'paid_on' => '2026-06-03', 'division' => 'alpha', 'subject' => 'Of a division' ] ) );
ceInsert( $wx, 'entries', ceEntry( [ 'number' => 'B2026-3003', 'year' => 2026, 'paid_on' => '2026-06-04', 'division' => 'gone', 'subject' => 'Of a division that is gone' ] ) );
$cells = ceCsv( substr( ceEuer( $wx, $Sx['books@example.org'], '2026.csv' )[2], 3 ) );
array_shift( $cells );
$typed = array_column( $cells, null, 0 );

check( 'a text a person typed that begins with = + - @, a tab or a carriage return is led by an apostrophe in the party, the description, the number of the invoice and the note - and the cell is read back as it was typed behind it',
	( static function() use ( $typed, $triggers ): bool {

		foreach( $triggers as $at => $trigger ) {

			$line = $typed['B2026-1'. sprintf( '%03d', $at )] ?? [];

			if( ( $line[5] ?? '' ) !== '\''. $trigger || $line[6] !== '\''. $trigger || $line[11] !== '\''. $trigger || $line[16] !== '\''. $trigger )
				return false;
		}

		return true;
	} )() );
check( 'a text with a semicolon, a quote or a line break is quoted and read back whole, and the lines of the file stay whole', ( static function() use ( $typed, $formula ): bool {

	foreach( $formula as $at => $text ) {

		$line = $typed['B2026-2'. sprintf( '%03d', $at )] ?? [];

		if( $line === [] || $line[5] !== $text || $line[6] !== $text || $line[11] !== $text || $line[16] !== $text || count( $line ) !== 17 )
			return false;
	}

	return true;
} )() );
check( 'an amount is no text: a refund of an expense and of income is -12,50 and -40,00 with no apostrophe, in the amount and in the counted column - and no cell of the file that is no amount begins with a sign or a mark of a formula',
	[ $typed['B2026-3000'][8], $typed['B2026-3000'][10], $typed['B2026-3001'][8], $typed['B2026-3001'][10] ] === [ '-12,50', '-12,50', '-40,00', '-40,00' ] && ( static function() use ( $cells ): bool {

		foreach( $cells as $line )
			foreach( $line as $column => $cell ) {

				if( in_array( $column, [ 8, 10 ], true ) === true ? str_starts_with( $cell, '\'' ) === true || preg_match( '/^-?\d+,\d{2}$/D', $cell ) !== 1 : ( $cell !== '' && str_contains( "=+-@\t\r", $cell[0] ) === true ) )
					return false;
			}

		return true;
	} )() );
check( 'the division is its title in the native language of the site and a key that no division has any more as it was stored', $typed['B2026-3002'][13] === 'Alpha' && $typed['B2026-3003'][13] === 'gone' );
$divisionEn = ceAnswer( $wx, $Sx['admin@example.org'], 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'en_US', 'isNew' => false, 'fields' => [ 'title' => 'Alpha in English', 'order' => 10 ] ] );
$englishX = $Sx['books@example.org'];
$englishX[$wx]['./admin/locale'] = 'en_US';
$typedEn = [];

foreach( ceCsv( substr( ceEuer( $wx, $englishX, '2026.csv' )[2], 3 ) ) as $line )
	$typedEn[$line[0]] = $line;

check( 'the division of a line is its title in the main language of the site, whatever language the request has: a division with a title in another language does not change the cell', $divisionEn === '200 -' && ( $typedEn['B2026-3002'][13] ?? null ) === 'Alpha' && ( $typedEn['B2026-3003'][13] ?? null ) === 'gone'
	&& ( $typedEn['B2026-3002'][13] ?? null ) === $typed['B2026-3002'][13] );
ceQuiet( 'no warning or notice of PHP was raised by what a person typed' );

echo "\n  Nothing is written\n";

$before = ceHash( $wl );
$beforeX = ceHash( $wx );
$sent = [ ceEuer( $wl, $Sl['books@example.org'], '2026.csv' )[0], ceEuer( $wl, $Sl['books@example.org'], '2026.pdf' )[0], ceEuer( $wl, $Sl['books@example.org'], '2025.csv' )[0], ceEuer( $wx, $Sx['books@example.org'], '2026.pdf' )[0], ceEuer( $wl, $Sl['plain@example.org'], '2026.csv' )[0] ];
check( 'a request of the route reads and writes no row of any table: the rows of the world are the same before and after the journal and the overview of two years, and of a world with typed text', $sent === [ 200, 200, 200, 200, 403 ] && ceHash( $wl ) === $before && ceHash( $wx ) === $beforeX );
check( 'the answers of the route name no client, no number and no amount in the log of the workbench: one line that counts', ( static function() use ( $wl ): bool {

	$a = ceRequest( $wl );
	$lines = array_values( array_filter( array_map( 'strval', \Nino\Modules\Logs\Admin::recentLines( $a, 2000 ) ), static fn( string $line ): bool => str_contains( $line, 'Exported the EÜR of' ) ) );

	return count( $lines ) >= 3 && count( array_filter( $lines, static fn( string $line ): bool => preg_match( '/Exported the EÜR of [0-9]{4} as a (csv|pdf|zip)(, [0-9]+ files?(, [0-9]+ left out)?| without the attachments)?$/D', $line ) === 1 ) ) === count( $lines ) && count( array_filter( $lines, static fn( string $line ): bool => str_ends_with( $line, 'as a pdf' ) ) ) >= 1;
} )() );

echo "\n  The overview\n";

[ $statusPdf, $headersPdf, $pdf ] = ceEuer( $wl, $Sl['books@example.org'], '2026.pdf' );
check( 'the overview is a PDF as an attachment with a name in ASCII, never stored by a cache and never read as another type', $statusPdf === 200 && str_starts_with( $pdf, '%PDF-' ) === true && $headersPdf['Content-Type'] === 'application/pdf' && $headersPdf['Content-Disposition'] === 'attachment; filename="EUER-2026-uebersicht.pdf"'
	&& $headersPdf['X-Content-Type-Options'] === 'nosniff' && $headersPdf['Cache-Control'] === 'private, no-store' );
check( 'the same rows and the same day give the same bytes: the overview made twice is the same file', ceEuer( $wl, $Sl['books@example.org'], '2026.pdf' )[2] === $pdf && ceEuer( $wl, $Sl['admin@example.org'], '2026.pdf' )[2] === $pdf );
check( 'nothing is stored by the overview: no template and no file of the PDF is made below /data/pdf or anywhere else in the project', is_dir( ceAbs( $wl, '/data/pdf' ) ) === false || array_diff( scandir( ceAbs( $wl, '/data/pdf' ) ) ?: [], [ '.', '..' ] ) === [] );
ceQuiet( 'no warning or notice of PHP was raised by the overview' );

if( $hasPdfText === false )
	echo "  --  - pdftotext is not on this machine: the structure of the overview was NOT read\n";
else {

	$text = (string) cePdfText( $pdf );
	$order = [];

	foreach( [ 'exp.pdf-income', 'exp.pdf-expenses', 'exp.pdf-result', 'exp.pdf-assets', 'exp.pdf-foreign', 'exp.euer-notes', 'exp.euer-disclaimer' ] as $key )
		$order[$key] = mb_strpos( $text, $normal( $say( $key ) ) );

	$positions = array_values( $order );
	$ascending = $positions;
	sort( $ascending );
	check( 'the sections stand in the order of the sheet - the income, the expenses, the surplus, the acquisitions that are not counted, the services from abroad, the notes - and the sentence that this is no tax review comes after them', in_array( false, $positions, true ) === false && $positions === $ascending && count( array_unique( $positions ) ) === 7 );
	check( 'the title has the year and the sum is there: the income of 3.669,50, the expenses of 4.325,48 and the surplus of -655,98 - the minus is the hyphen - are in the text, and so is the sum of the invoices, 2.439,50',
		str_contains( $text, '2026' ) === true && str_contains( $text, '3.669,50' ) === true && str_contains( $text, '4.325,48' ) === true && str_contains( $text, '-655,98' ) === true && str_contains( $text, '2.439,50' ) === true && str_contains( $text, "\u{2212}" ) === false && str_contains( $text, $normal( $say( 'exp.euer-total' ) ) ) === true );
	check( 'a category without an entry is not in the expenses and the acquisition is: the entry of the acquisition is in the text with its amount, 1.500,00', str_contains( $text, $normal( $say( 'cat.goods' ) ) ) === true && str_contains( $text, $normal( $say( 'cat.staff' ) ) ) === false && str_contains( $text, '1.500,00' ) === true && str_contains( $text, 'B2026-0042' ) === false );
	check( 'the sentence of the small business is there where the documents are on and the owner is a small business', str_contains( $text, $normal( $say( 'exp.pdf-small-business' ) ) ) === true );
	$sinceAccount = ceRequest( $wl, $Sl['books@example.org'] );
	$sinceBy = [];

	foreach( \Nino\Modules\CrmExpenses\Ledger::year( $sinceAccount, 2026 )['entries'] as $entry )
		if( $entry['since'] !== '' )
			$sinceBy[$entry['since']][] = $entry['number'];

	$sinceText = $normal( $text );
	$sinceOk = count( $sinceBy ) === 3;

	foreach( [ 'new', 'changed', 'voided' ] as $kind ) {

		$parts = explode( '%s', $say( 'exp.pdf-since-'. $kind ) );
		$count = count( $sinceBy[$kind] ?? [] );
		$found = preg_match( '/'. preg_quote( $normal( $parts[0] ), '/' ). ' \S+ '. preg_quote( trim( $parts[1] ), '/' ). '(\d+)'. preg_quote( trim( $parts[2] ), '/' ). '(.*?)'. preg_quote( trim( $parts[3] ), '/' ). '/u', $sinceText, $line ) === 1;
		$sinceOk = $sinceOk && $found === true && (int) $line[1] === $count && $count > 0 && array_reduce( $sinceBy[$kind] ?? [], static fn( bool $all, string $number ): bool => $all && str_contains( $line[2], $number ), true );
	}

	check( 'the notes say of each of the three kinds - new, changed, cancelled - how many entries stand after the handover and which, by their numbers, and each kind has its own sentence', $sinceOk === true && count( array_unique( [ $say( 'exp.pdf-since-new' ), $say( 'exp.pdf-since-changed' ), $say( 'exp.pdf-since-voided' ) ] ) ) === 3 );
	check( 'the notes name what lacks an attachment, a different tax year and the entries that came after the handover, by their numbers', str_contains( $text, 'B2026-0012' ) === true && str_contains( $text, 'B2026-0030' ) === true && str_contains( $text, 'B2026-0037' ) === true && str_contains( $text, 'CR-2026-001' ) === true );

	// The particulars of the footer: where the documents are on the footer carries what the owner entered
	$settingsA = ceRequest( $wx, $Sx['books@example.org'] );
	\Nino\Modules\Pdf::install( $settingsA, [], [], [ 'footer' => '<p>Tax [[/site/tax]] IBAN [[/site/iban]]</p>' ] );
	$setTax = \Nino\Modules\Crm\Settings::set( $settingsA, 'tax_id', '12/345/67890' );
	$setMode = \Nino\Modules\Crm\Settings::set( $settingsA, 'vat_mode', 'regular' );
	\Nino\Modules\Crm\Db::close( $settingsA );
	$textX = (string) cePdfText( ceEuer( $wx, $Sx['books@example.org'], '2026.pdf' )[2] );
	check( 'the footer says the tax number the owner entered, and the sentence of the small business is not there once the owner is none', $setTax === true && $setMode === true && str_contains( $textX, '12/345/67890' ) === true && str_contains( $textX, $normal( $say( 'exp.pdf-small-business' ) ) ) === false );

	// The sentence of the arrangement of the English page
	$pdfEn = ceEuer( $wl, $english, '2026.pdf' );
	$textEn = (string) cePdfText( $pdfEn[2] );
	check( 'the overview is in the language of the request, with the sums the same', $pdfEn[0] === 200 && str_contains( $textEn, $normal( (string) $wordsEn['exp.pdf-income'] ) ) === true && str_contains( $textEn, $normal( $say( 'exp.pdf-income' ) ) ) === false && str_contains( $textEn, '3,669.50' ) === true && str_contains( $textEn, '-655.98' ) === true );
}

echo "\n  What the sheet cannot print\n";

ceInsert( $wx, 'entries', ceEntry( [ 'number' => 'B2026-4000', 'year' => 2026, 'paid_on' => '2026-07-01', 'category' => 'assets', 'amount' => 90000, 'party' => 'Shop <b>&</b>', 'subject' => "Laptop \u{1F600}" ] ) );
ceInsert( $wx, 'entries', ceEntry( [ 'number' => 'B2026-4001', 'year' => 2026, 'paid_on' => '2026-07-02', 'category' => 'assets', 'amount' => 11100, 'party' => '<script>alert(1)</script>', 'subject' => 'https://example.org/'. str_repeat( 'abcdefghij', 12 ) ] ) );
$ap = ceRequest( $wx, $Sx['books@example.org'] );
$slot = \Nino\Modules\CrmExpenses\Overview::slot( $ap, \Nino\Modules\CrmExpenses\Ledger::year( $ap, 2026 ), CE_DAY );
$plain = html_entity_decode( (string) preg_replace( '/<[^>]*>/', ' ', $slot['html'] ), ENT_QUOTES, 'UTF-8' );
check( 'a character the PDF does not print is a question mark and is counted - one emoji is one - and a text that is html is text: nothing of it is a tag of the sheet', $slot['replaced'] === 1 && str_contains( $plain, 'Laptop ?' ) === true && str_contains( $slot['html'], '<script' ) === false && str_contains( $slot['html'], '&lt;script&gt;' ) === true
	&& str_contains( $slot['html'], 'Shop &lt;b&gt;&amp;&lt;/b&gt;' ) === true && str_contains( $slot['html'], "\u{1F600}" ) === false );
check( 'a word of more than 60 characters without a blank is cut to 60 in the sheet and the journal has it whole', preg_match( '/\S{61,}/u', $plain ) !== 1 && preg_match( '/\S{60}/u', $plain ) === 1 && ( static function() use ( $wx, $Sx ): bool {

	$long = ceCsv( substr( ceEuer( $wx, $Sx['books@example.org'], '2026.csv' )[2], 3 ) );

	return in_array( 'https://example.org/'. str_repeat( 'abcdefghij', 12 ), array_column( $long, 6 ), true );
} )() );
check( 'the sheet that has an emoji is made and the question mark is counted in the notes - it does not fail', ( static function() use ( $wx, $Sx, $say, $normal, $hasPdfText ): bool {

	[ $status, , $bytes ] = ceEuer( $wx, $Sx['books@example.org'], '2026.pdf' );

	return $status === 200 && str_starts_with( $bytes, '%PDF-' ) === true && ( $hasPdfText === false || str_contains( (string) cePdfText( $bytes ), $normal( sprintf( $say( 'exp.pdf-replaced' ), 1 ) ) ) === true );
} )() );
$an2 = ceRequest( $wl, $Sl['books@example.org'] );
$slotPlain = \Nino\Modules\CrmExpenses\Overview::slot( $an2, \Nino\Modules\CrmExpenses\Ledger::year( $an2, 2026 ), CE_DAY );
check( 'a sheet with nothing it cannot print counts none and has no sentence for it', $slotPlain['replaced'] === 0 && str_contains( $slotPlain['html'], htmlspecialchars( explode( '%s', $say( 'exp.pdf-replaced' ) )[0], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ) ) === false );
$countedYear = \Nino\Modules\CrmExpenses\Ledger::year( $an2, 2026 );
$tables = array_values( array_filter( explode( '<table>', $slotPlain['html'] ), static fn( string $table ): bool => str_contains( $table, '>'. htmlspecialchars( $say( 'exp.euer-col-counted' ), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</th>' ) === true ) );
preg_match_all( '/<tr>(.*?)<\/tr>/s', (string) ( $tables[0] ?? '' ), $trs );
$countedCells = [];

foreach( $trs[1] as $tr )
	if( preg_match_all( '/<td[^>]*>(.*?)<\/td>/s', $tr, $tds ) === 4 )
		$countedCells[] = $tds[1][3];

$expectCounted = array_map( static fn( array $line ): bool => $line['counted'] !== $line['amount'], array_values( $countedYear['expenses']['categories'] ) );
check( 'the column counted of the expenses has a figure only on a line where it differs from the amount, and the last line has the total of what counts', count( $tables ) === 1 && in_array( true, $expectCounted, true ) === true && in_array( false, $expectCounted, true ) === true
	&& count( $countedCells ) === count( $expectCounted ) + 1 && array_map( static fn( string $cell ): bool => $cell !== '', array_slice( $countedCells, 0, -1 ) ) === $expectCounted && end( $countedCells ) !== '' );
ceQuiet( 'no warning or notice of PHP was raised by the sheet with text that is no text of a sheet' );

echo "\n  Without the documents and without the PDF\n";

[ $wp, $Sp ] = ceWorld( 'export-no-documents', [ 'basis', 'crm', 'pdf', 'crm-expenses' ] );
ceInsert( $wp, 'entries', ceEntry( [ 'number' => 'B2026-0001', 'kind' => 'income', 'category' => 'income', 'amount' => 20000, 'year' => 2026, 'paid_on' => '2026-02-02' ] ) );
ceInsert( $wp, 'entries', ceEntry( [ 'number' => 'B2026-0002', 'category' => 'supplies', 'amount' => 7500, 'year' => 2026, 'paid_on' => '2026-02-03' ] ) );
$noDocs = ceEuer( $wp, $Sp['books@example.org'], '2026.pdf' );
$noDocsCsv = ceCsv( substr( ceEuer( $wp, $Sp['books@example.org'], '2026.csv' )[2], 3 ) );
check( 'without the documents the journal has the entries and no invoice, and the overview is made: where the invoices would be it says they are not included, and it has no sum of them', $noDocs[0] === 200 && count( $noDocsCsv ) === 3 && array_slice( array_column( $noDocsCsv, 0 ), 1 ) === [ 'B2026-0001', 'B2026-0002' ]
	&& ( $hasPdfText === false || ( str_contains( (string) cePdfText( $noDocs[2] ), $normal( $say( 'exp.euer-no-invoices' ) ) ) === true && str_contains( (string) cePdfText( $noDocs[2] ), $normal( $say( 'exp.pdf-small-business' ) ) ) === false ) ) );
if( $hasPdfText === true ) {

	$textNoDocs = $normal( (string) cePdfText( $noDocs[2] ) );
	$sentenceNoInvoices = $normal( $say( 'exp.euer-no-invoices' ) );
	check( 'without the documents the income has no line of invoices: with the sentence taken out the name of that line is nowhere in the overview', str_contains( $textNoDocs, $sentenceNoInvoices ) === true && str_contains( str_replace( $sentenceNoInvoices, '', $textNoDocs ), $normal( $say( 'exp.euer-invoices' ) ) ) === false );
}

$handedP = cePost( $wp, $Sp['books@example.org'], 'crm-expenses/handover', [ 'year' => 2026 ] );
$handedText = $hasPdfText === true ? $normal( (string) cePdfText( ceEuer( $wp, $Sp['books@example.org'], '2026.pdf' )[2] ) ) : '';
$sinceNone = explode( '%s', $say( 'exp.pdf-since-none' ) );
check( 'a year that was handed over and has no entry after it says that nothing changed since the handover, with the day of it, and names no entry as new, changed or cancelled', $handedP[0] === 200 && ( $hasPdfText === false || (
	preg_match( '/'. preg_quote( $normal( $sinceNone[0] ), '/' ). ' \S+ '. preg_quote( trim( $sinceNone[1] ), '/' ). '/u', $handedText ) === 1
	&& array_sum( array_map( static fn( string $kind ): int => preg_match( '/'. preg_quote( $normal( explode( '%s', $say( 'exp.pdf-since-'. $kind ) )[0] ), '/' ). ' \S+ '. preg_quote( trim( explode( '%s', $say( 'exp.pdf-since-'. $kind ) )[1] ), '/' ). ' \(/u', $handedText ), [ 'new', 'changed', 'voided' ] ) ) === 0 ) ) );
ceQuiet( 'no warning or notice of PHP was raised by the overview of a project without the documents' );

$noPdf = ceEuer( $wn, $Sn['books@example.org'], '2026.pdf' );
$noPdfCsv = ceEuer( $wn, $Sn['books@example.org'], '2026.csv' );
check( 'without the PDF the overview is 404 with a sentence and the journal is still made, and the data of the page say whether the PDF is on', $noPdf[0] === 404 && $noPdf[2] === $say( 'exp.out-pdf-off' ) && $noPdf[2] !== 'exp.out-pdf-off' && $noPdfCsv[0] === 200 && count( ceCsv( substr( $noPdfCsv[2], 3 ) ) ) === 3
	&& ( static function() use ( $wn, $Sn ): bool { $a = ceRequest( $wn, $Sn['books@example.org'] ); return \Nino\Modules\CrmExpenses\Surface::data( $a )['pdf'] === false; } )()
	&& ( static function() use ( $wl, $Sl ): bool { $a = ceRequest( $wl, $Sl['books@example.org'] ); return \Nino\Modules\CrmExpenses\Surface::data( $a )['pdf'] === true; } )() );
ceQuiet( 'no warning or notice of PHP was raised by the journal of a project without the PDF' );

echo "\n  Many lines\n";

[ $wb, $Sb ] = ceWorld( 'export-many', [ 'basis', 'crm', 'pdf', 'crm-documents', 'crm-expenses' ] );

for( $at = 1; $at <= 60; $at++ )
	ceInsert( $wb, 'entries', ceEntry( [ 'number' => 'B2026-'. sprintf( '%04d', $at ), 'year' => 2026, 'paid_on' => '2026-'. sprintf( '%02d', 1 + $at % 12 ). '-'. sprintf( '%02d', 1 + $at % 28 ), 'category' => 'assets', 'amount' => 100000 + $at * 37, 'party' => 'Supplier number '. $at. ' of the many', 'subject' => 'Machine '. $at. ' with a description that is long enough to run over to a second line of the table' ] ) );

$many = ceEuer( $wb, $Sb['books@example.org'], '2026.pdf' );
$pages = cePdfPages( $many[2] );

if( $pages === 0 || $hasPdfText === false )
	echo "  --  - pdfinfo or pdftotext is not on this machine: the head of the table on the next page was NOT read\n";
else {

	$thead = $normal( $say( 'exp.col-subject' ) );
	$withRows = [];
	$withHead = [];

	for( $page = 1; $page <= $pages; $page++ ) {

		$onPage = (string) cePdfText( $many[2], $page );

		if( preg_match( '/Machine \d+ with/', $onPage ) === 1 )
			$withRows[] = $page;

		if( str_contains( $onPage, $thead ) === true )
			$withHead[] = $page;
	}

	check( 'sixty acquisitions run over to the next page and the head of the table is repeated on each page that has a line of it', $many[0] === 200 && $pages >= 2 && count( $withRows ) >= 2 && array_diff( $withRows, $withHead ) === [] );
}

ceQuiet( 'no warning or notice of PHP was raised by the sheet of many lines' );

echo "\nThe package for the adviser\n";

/**
 *	One GET of the route of the exports for a name that may carry a query: the whole way a request of the site takes, with the path of the ZIP the kernel streams
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$name					What follows /crm/euer/
 *
 *	@return 	array											status, headers, body, file (the path of the ZIP; '' for none) and app (the app data of the request, which remembers the ZIP)
 */
function ceZipGet( string $where, ?array $session, string $name ): array {

	$a = ceRequest( $where, $session );
	$zRequest = \Nino\request( $a, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/crm/euer/'. $name, 'REMOTE_ADDR' => '127.0.0.1' ] );
	$response = $zRequest['/nino/http/response'];
	$headers = (array) ( $response['header'] ?? [] );
	ksort( $headers );

	return [ 'status' => (int) $response['statusCode'], 'headers' => $headers, 'body' => (string) ( $response['body'] ?? '' ), 'file' => (string) ( $response['file'] ?? '' ), 'app' => $a ];
}

/**
 *	What a ZIP holds: the names in their order, the bytes and the way each is stored
 *
 *	@param		string		$file
 *
 *	@return 	array											names, bytes (by name) and methods (by name: ZipArchive::CM_STORE or CM_DEFLATE)
 */
function ceZipOpen( string $file ): array {

	$zip = new \ZipArchive();
	$all = [ 'names' => [], 'bytes' => [], 'methods' => [] ];

	if( $file !== '' && is_file( $file ) === true && $zip->open( $file ) === true ) {

		for( $at = 0; $at < $zip->numFiles; $at++ ) {

			$stat = (array) $zip->statIndex( $at );
			$all['names'][] = (string) $stat['name'];
			$all['bytes'][(string) $stat['name']] = (string) $zip->getFromIndex( $at );
			$all['methods'][(string) $stat['name']] = (int) $stat['comp_method'];
		}

		$zip->close();
	}

	return $all;
}

/**
 *	The package of a year as the route hands it out, read and taken away the way the end of the request takes it
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$name
 *
 *	@return 	array											status, headers, body, file and, of the ZIP, names, bytes, methods
 */
function ceZipTake( string $where, ?array $session, string $name ): array {

	$got = ceZipGet( $where, $session, $name );
	$all = $got['status'] === 200 ? ceZipOpen( $got['file'] ) : [ 'names' => [], 'bytes' => [], 'methods' => [] ];
	$got['gone'] = \Nino\Modules\CrmExpenses\Zip::cleanup( $got['app'] );

	return $got + $all;
}

[ $wz, $Sz ] = ceWorld( 'package', [ 'basis', 'crm', 'pdf', 'crm-documents', 'crm-expenses' ] );
$oz = $Sz['books@example.org'];
$zipDir = ceAbs( $wz, \Nino\Modules\CrmExpenses\Zip::DIRECTORY );
$lyingZ = static fn(): array => is_dir( $zipDir ) === true ? array_values( array_diff( (array) scandir( $zipDir ), [ '.', '..' ] ) ) : [];

// Three entries of the year 2027 - one with a PDF and a photo (one of the files was uploaded under a name that is a path), one that is cancelled after a handover and keeps its PDF, one with no file - and one of 2026 with a PDF
ceAnswer( $wz, $Sz['admin@example.org'], 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Alpha', 'order' => 10 ] ] );
$entryA = ceMake( $wz, $oz, [ 'subject' => 'Paper', 'paid_on' => '2027-03-04', 'division' => 'alpha' ] );
$entryA = (array) ( ceAttach( $wz, $oz, $entryA, cePdf(), [ 'name' => '../../evil.pdf' ] )[1]['entry'] ?? [] );
$entryA = (array) ( ceAttach( $wz, $oz, $entryA, cePicture( 'png' ), [ 'name' => 'photo.png', 'type' => 'image/png' ] )[1]['entry'] ?? [] );
$entryB = ceMake( $wz, $oz, [ 'subject' => 'Cancelled later', 'paid_on' => '2027-03-05' ] );
$entryB = (array) ( ceAttach( $wz, $oz, $entryB, cePdf(), [ 'name' => 'b.pdf' ] )[1]['entry'] ?? [] );
$entryC = ceMake( $wz, $oz, [ 'subject' => 'Without a file', 'paid_on' => '2027-03-06' ] );
$entryOld = ceMake( $wz, $oz, [ 'subject' => 'Of the year before', 'paid_on' => '2026-03-04' ] );
$entryOld = (array) ( ceAttach( $wz, $oz, $entryOld, cePdf(), [ 'name' => 'old.pdf' ] )[1]['entry'] ?? [] );
ceTry( $wz, 'INSERT INTO handovers ( year, at, by, entries, income, expenses ) VALUES ( 2027, \'2027-03-11T00:00:00Z\', \'x\', 3, 0, 0 )' );
$voidedZ = cePost( $wz, $oz, 'crm-expenses/delete', [ 'id' => $entryB['id'], 'version' => $entryB['version'] ] );
$rowsZ = ceRows( $wz, 'SELECT entry_files.*, entries.year AS year, entries.number AS number, entries.state AS state FROM entry_files JOIN entries ON entries.id = entry_files.entry_id ORDER BY entry_files.id' );
$ofYear = array_values( array_filter( $rowsZ, static fn( array $row ): bool => (int) $row['year'] === 2027 ) );
$sizeZ = array_sum( array_column( $ofYear, 'bytes' ) );
check( 'the world of the package has the files of the year 2027 - the PDF and the photo of the first entry and the PDF of the one that was cancelled after the handover - and the PDF of 2026', count( $rowsZ ) === 4 && count( $ofYear ) === 3 && ( $voidedZ[1]['voided'] ?? false ) === true && $sizeZ > 0 );

$zBefore = ceHash( $wz );
$zFull = ceZipTake( $wz, $oz, '2027.zip' );
$zAttached = array_map( static fn( array $row ): string => 'anhaenge/'. basename( (string) $row['path'] ), $ofYear );
check( 'the package of a year is a ZIP with the overview, the journal and a folder of the attachments, and with nothing that says a file is missing', $zFull['status'] === 200 && array_slice( $zFull['names'], 0, 2 ) === [ 'uebersicht.pdf', 'journal.csv' ] && array_slice( $zFull['names'], 2 ) === array_values( array_intersect( $zFull['names'], $zAttached ) )
	&& count( $zFull['names'] ) === 2 + count( $zAttached ) && in_array( 'fehlt.txt', $zFull['names'], true ) === false );
sort( $zAttached );
$zInside = array_slice( $zFull['names'], 2 );
sort( $zInside );
check( 'every file of an entry of the year, the cancelled ones too, is in the ZIP under the last part of its stored path - and no file of another year, and no name that was uploaded', $zInside === $zAttached && in_array( 'anhaenge/'. basename( (string) $rowsZ[3]['path'] ), $zFull['names'], true ) === false
	&& array_filter( $zFull['names'], static fn( string $name ): bool => preg_match( '~^(uebersicht\.pdf|journal\.csv|fehlt\.txt|anhaenge/B[0-9]{4}-[0-9]{4,}-[1-9][0-9]{0,3}\.(pdf|jpg|png|xml))$~D', $name ) !== 1 ) === [] && count( $zFull['names'] ) === count( array_unique( array_map( 'strtolower', $zFull['names'] ) ) ) );
check( 'each attachment in the ZIP is the file of its row: the bytes and the SHA-256 the row holds', ( static function() use ( $ofYear, $zFull ): bool {

	foreach( $ofYear as $row ) {

		$bytes = $zFull['bytes']['anhaenge/'. basename( (string) $row['path'] )] ?? null;

		if( $bytes === null || hash( 'sha256', $bytes ) !== $row['sha256'] || strlen( $bytes ) !== (int) $row['bytes'] )
			return false;
	}

	return true;
} )() );

$zCsv = ceEuer( $wz, $oz, '2027.csv' )[2];
$zPdf = ceEuer( $wz, $oz, '2027.pdf' )[2];
check( 'the journal of the ZIP is the file of the route of the journal, byte by byte - with the division of an entry as its title in the language of the site - and the overview is the one of the route of the overview', ( $zFull['bytes']['journal.csv'] ?? '' ) === $zCsv && $zCsv !== '' && in_array( 'Alpha', array_column( ceCsv( substr( $zCsv, 3 ) ), 13 ), true ) === true && ( $zFull['bytes']['uebersicht.pdf'] ?? '' ) === $zPdf && str_starts_with( $zPdf, '%PDF-' ) === true );
check( 'the journal names the attachments the ZIP has: the names of its column of the attachments are the names under the folder, each once', ( static function() use ( $zCsv, $zInside ): bool {

	$lines = ceCsv( substr( $zCsv, 3 ) );
	array_shift( $lines );
	$named = [];

	foreach( $lines as $line )
		foreach( array_filter( explode( ' ', $line[14] ) ) as $one )
			$named[] = 'anhaenge/'. $one;

	sort( $named );

	return $named === $zInside;
} )() );
check( 'the attachments are stored and not deflated, the journal and the overview are deflated', array_filter( $zInside, static fn( string $name ): bool => $zFull['methods'][$name] !== \ZipArchive::CM_STORE ) === [] && $zFull['methods']['journal.csv'] === \ZipArchive::CM_DEFLATE && $zFull['methods']['uebersicht.pdf'] === \ZipArchive::CM_DEFLATE );
check( 'the answer is the ZIP of the year as an attachment with a name in ASCII, never stored by a cache and never read as another type, and the request takes the ZIP away at its end',
	$zFull['headers']['Content-Type'] === 'application/zip' && $zFull['headers']['Content-Disposition'] === 'attachment; filename="EUER-2027.zip"' && $zFull['headers']['X-Content-Type-Options'] === 'nosniff' && $zFull['headers']['Cache-Control'] === 'private, no-store'
	&& str_starts_with( $zFull['file'], $zipDir. '/'. \Nino\Modules\CrmExpenses\Zip::PREFIX ) === true && preg_match( '/^euer-[0-9a-f]{16}\.zip$/D', basename( $zFull['file'] ) ) === 1 && $zFull['gone'] === 1 && is_file( $zFull['file'] ) === false && $lyingZ() === []
	&& str_starts_with( $zFull['file'], ceAbs( $wz, \Nino\Modules\CrmExpenses\Receipts::DIR ) ) === false );
check( 'the request writes nothing to the database: every row of every table is as it was', ceHash( $wz ) === $zBefore );
ceQuiet( 'no warning or notice of PHP was raised by the package of a year' );

// A file by hand gone and one that is not what its hash says: both are left out and named in fehlt.txt
$zPngRow = $ofYear[1];
$zPdfRowB = $ofYear[2];
$zPngFile = ceAbs( $wz, (string) $zPngRow['path'] );
$zPdfFileB = ceAbs( $wz, (string) $zPdfRowB['path'] );
$zKeptPng = (string) file_get_contents( $zPngFile );
$zKeptPdf = (string) file_get_contents( $zPdfFileB );
unlink( $zPngFile );
file_put_contents( $zPdfFileB, $zKeptPdf. 'tampered' );
$zGap = ceZipTake( $wz, $oz, '2027.zip' );
file_put_contents( $zPngFile, $zKeptPng );
file_put_contents( $zPdfFileB, $zKeptPdf );
$zGapLines = explode( "\r\n", (string) ( $zGap['bytes']['fehlt.txt'] ?? '' ) );
$zOnLine = static fn( array $lines, string $number, string $name ): bool => array_filter( $lines, static fn( string $line ): bool => str_contains( $line, $number ) && str_contains( $line, $name ) ) !== [];
check( 'a file that is gone and one whose bytes are not the ones of its row are not in the ZIP and are named in fehlt.txt - the number of the entry and the name in the ZIP -, and the file that is there is in it', $zGap['status'] === 200 && in_array( 'anhaenge/'. basename( (string) $zPngRow['path'] ), $zGap['names'], true ) === false
	&& in_array( 'anhaenge/'. basename( (string) $zPdfRowB['path'] ), $zGap['names'], true ) === false && in_array( 'anhaenge/'. basename( (string) $ofYear[0]['path'] ), $zGap['names'], true ) === true && count( $zGap['names'] ) === 2 + 1 + 1
	&& $zGap['names'][count( $zGap['names'] ) - 1] === 'fehlt.txt' && $zOnLine( $zGapLines, (string) $zPngRow['number'], basename( (string) $zPngRow['path'] ) ) === true && $zOnLine( $zGapLines, (string) $zPdfRowB['number'], basename( (string) $zPdfRowB['path'] ) ) === true
	&& str_contains( (string) $zGap['bytes']['fehlt.txt'], basename( (string) $ofYear[0]['path'] ) ) === false && count( array_filter( $zGapLines ) ) === 3 );
check( 'with the files put back the ZIP is whole and has no fehlt.txt', in_array( 'fehlt.txt', ceZipTake( $wz, $oz, '2027.zip' )['names'], true ) === false );

// A process that died between the commit and the name left the file under a pending name: it is given its name where its hash is the row's, and goes into the ZIP
$zPending = dirname( $zPdfFileB ). '/'. $zPdfRowB['number']. \Nino\Modules\CrmExpenses\Receipts::PENDING. '0123456789ab';
rename( $zPdfFileB, $zPending );
$zSettled = ceZipTake( $wz, $oz, '2027.zip' );
check( 'a file that lies under its pending name and has the hash of its row is given its name and is in the ZIP, and no file is left out', $zSettled['status'] === 200 && in_array( 'anhaenge/'. basename( (string) $zPdfRowB['path'] ), $zSettled['names'], true ) === true && in_array( 'fehlt.txt', $zSettled['names'], true ) === false
	&& is_file( $zPdfFileB ) === true && is_file( $zPending ) === false );

$zLog = static function( string $where ): array {

	$a = ceRequest( $where );

	return array_values( array_filter( array_map( 'strval', \Nino\Modules\Logs\Admin::recentLines( $a, 2000 ) ), static fn( string $line ): bool => str_contains( $line, 'as a zip' ) ) );
};
$zLogged = array_map( static fn( string $line ): string => (string) preg_replace( '/^.*(Exported the EÜR of)/u', '$1', $line ), $zLog( $wz ) );
check( 'the log has one line for each package that counts the files that went in and the ones that were left out, and names no number, no name and no amount', array_count_values( $zLogged ) === [ 'Exported the EÜR of 2027 as a zip, 3 files' => 3, 'Exported the EÜR of 2027 as a zip, 1 file, 2 left out' => 1 ]
	&& array_filter( $zLogged, static fn( string $line ): bool => preg_match( '/B[0-9]{4}|\.pdf|\.png|\d[.,]\d\d/', $line ) === 1 ) === [] );

// Without the attachments
$zBare = ceZipTake( $wz, $oz, '2027.zip?files=0' );
$zBareLines = explode( "\r\n", (string) ( $zBare['bytes']['fehlt.txt'] ?? '' ) );
check( 'with ?files=0 the ZIP has the overview, the journal and fehlt.txt and no attachment, and fehlt.txt says it and names every file of the year the journal lists', $zBare['status'] === 200 && $zBare['names'] === [ 'uebersicht.pdf', 'journal.csv', 'fehlt.txt' ] && ( $zBare['bytes']['journal.csv'] ?? '' ) === $zCsv
	&& array_filter( $ofYear, static fn( array $row ): bool => $zOnLine( $zBareLines, (string) $row['number'], basename( (string) $row['path'] ) ) === false ) === [] && count( array_filter( $zBareLines ) ) === 1 + count( $ofYear ) && ( $zFull['bytes']['fehlt.txt'] ?? '' ) === '' );
check( 'only the word 0 leaves the attachments out: ?files=1, ?files= and a list are the whole package', ( static function() use ( $wz, $oz, $zInside ): bool {

	foreach( [ '2027.zip?files=1', '2027.zip?files=', '2027.zip?files[]=0', '2027.zip?files=00', '2027.zip?other=0' ] as $name ) {

		$one = ceZipTake( $wz, $oz, $name );

		if( $one['status'] !== 200 || count( $one['names'] ) !== 2 + count( $zInside ) )
			return false;
	}

	return true;
} )() );
check( 'a year with no entry is a package of the journal and the overview alone, and a year with no file has no fehlt.txt', ceZipTake( $wz, $oz, '1999.zip' )['names'] === [ 'uebersicht.pdf', 'journal.csv' ] );

// Without the package of the PDF there is no overview, and the ZIP is made
[ $wnp, $Snp ] = ceWorld( 'package-no-pdf', [ 'basis', 'crm', 'crm-expenses' ] );
$onp = $Snp['books@example.org'];
$entryNp = ceMake( $wnp, $onp, [ 'subject' => 'Paper', 'paid_on' => '2027-03-04' ] );
ceAttach( $wnp, $onp, $entryNp, cePdf(), [ 'name' => 'p.pdf' ] );
$noPdfZip = ceZipTake( $wnp, $onp, '2027.zip' );
check( 'the overview is in the ZIP where the package of the PDF is on and only there: without it the ZIP has the journal and the attachments', $noPdfZip['status'] === 200 && $noPdfZip['names'] === [ 'journal.csv', 'anhaenge/'. $entryNp['number']. '-1.pdf' ] && in_array( 'uebersicht.pdf', $zFull['names'], true ) === true );

// The limit: more files or more bytes than the limit is 413 and nothing is begun; the limit itself is allowed
$zLyingBefore = $lyingZ();
$zipLimits = [ 'files' => count( $ofYear ), 'bytes' => $sizeZ ];
$zLimitWords = [];

foreach( [ 'one file less than the year has' => [ 'filesLimit', count( $ofYear ) - 1 ], 'one byte less than the files weigh' => [ 'bytesLimit', $sizeZ - 1 ] ] as $why => [ $hook, $value ] ) {

	\Nino\Modules\CrmExpenses\Zip::${$hook} = $value;
	$zOver = ceZipGet( $wz, $oz, '2027.zip' );
	$zLimitWords[$why] = [ $zOver['status'], $zOver['file'], $zOver['body'], $lyingZ() === $zLyingBefore ];
	\Nino\Modules\CrmExpenses\Zip::${$hook} = null;
}

check( 'a year with more files than the limit or with more bytes than it is 413 with a sentence that offers the package without the attachments, and no ZIP is begun: nothing lies in the folder of the ZIPs', array_unique( array_column( $zLimitWords, 0 ) ) === [ 413 ] && array_unique( array_column( $zLimitWords, 1 ) ) === [ '' ] && array_unique( array_column( $zLimitWords, 3 ) ) === [ true ]
	&& array_filter( array_column( $zLimitWords, 2 ), static fn( string $body ): bool => str_contains( $body, '/crm/euer/2027.zip?files=0' ) === false || $body === '' ) === [] && $say( 'exp.zip-many' ) !== '' && str_contains( $say( 'exp.zip-many' ), '%s' ) === true );
$zLimitOne = $zLimitWords['one file less than the year has'][2];
check( 'the sentence is the one of the page with the limits and the offer in it', $zLimitOne === sprintf( $say( 'exp.zip-many' ), count( $ofYear ) - 1, intdiv( \Nino\Modules\CrmExpenses\Zip::MAX_BYTES, 1048576 ), '/crm/euer/2027.zip?files=0' ) );
\Nino\Modules\CrmExpenses\Zip::$filesLimit = count( $ofYear );
\Nino\Modules\CrmExpenses\Zip::$bytesLimit = $sizeZ;
$zEdge = ceZipTake( $wz, $oz, '2027.zip' );
\Nino\Modules\CrmExpenses\Zip::$filesLimit = 0;
$zFreeOfFiles = ceZipTake( $wz, $oz, '2027.zip?files=0' );
\Nino\Modules\CrmExpenses\Zip::$filesLimit = null;
\Nino\Modules\CrmExpenses\Zip::$bytesLimit = null;
check( 'a year at the limit is a package, and the package without the attachments has no limit', $zEdge['status'] === 200 && count( $zEdge['names'] ) === 2 + count( $ofYear ) && $zFreeOfFiles['status'] === 200 && $zFreeOfFiles['names'] === [ 'uebersicht.pdf', 'journal.csv', 'fehlt.txt' ] );
check( 'the limits are 1 500 files and 400 MiB, and the constants are what stands when nothing is set', \Nino\Modules\CrmExpenses\Zip::limits() === [ 'files' => 1500, 'bytes' => 419430400 ] );

// A ZIP that cannot be packed: a file is gone when the packing adds it
$zPackBefore = ceHash( $wz );
$zPackLying = $lyingZ();
$zPackMoved = [];
\Nino\Modules\CrmExpenses\Zip::$beforePack = static function( array $files ) use ( &$zPackMoved ): void {

	foreach( array_slice( $files, 0, 1 ) as $path )
		if( rename( $path, $path. '.away' ) === true )
			$zPackMoved[] = $path;
};
$zPackFail = ceZipGet( $wz, $oz, '2027.zip' );
\Nino\Modules\CrmExpenses\Zip::$beforePack = null;

foreach( $zPackMoved as $path )
	rename( $path. '.away', $path );

check( 'a ZIP that cannot be packed is 500 with the sentence of it and no ZIP: nothing lies in the folder of the ZIPs, no file is handed out and the database is as it was', $zPackMoved !== [] && $zPackFail['status'] === 500 && $zPackFail['file'] === '' && $zPackFail['body'] !== '' && str_contains( $zPackFail['body'], $say( 'exp.zip-failed' ) ) === true && $say( 'exp.zip-failed' ) !== '' && $lyingZ() === $zPackLying && ceHash( $wz ) === $zPackBefore );
check( 'and a request after the failure is a ZIP with every file', ceZipTake( $wz, $oz, '2027.zip' )['status'] === 200 );

// The room: the files and a tenth more and the room of the journal and the overview; less is 507 and no ZIP, and the limit goes first
$zNeed = \Nino\Modules\CrmExpenses\Zip::need( $sizeZ );
check( 'the room a ZIP needs is the bytes of its files, a tenth more of them, and the room of the journal and the overview - rounded up', $zNeed === $sizeZ + (int) ceil( $sizeZ / 10 ) + \Nino\Modules\CrmExpenses\Zip::RESERVE && \Nino\Modules\CrmExpenses\Zip::need( 0 ) === \Nino\Modules\CrmExpenses\Zip::RESERVE );
$zRooms = [];

foreach( [ 'one byte too little' => [ $zNeed - 1, '2027.zip' ], 'exactly enough' => [ $zNeed, '2027.zip' ], 'one byte too little without the files' => [ \Nino\Modules\CrmExpenses\Zip::need( 0 ) - 1, '2027.zip?files=0' ], 'enough without the files, though not for them' => [ \Nino\Modules\CrmExpenses\Zip::need( 0 ), '2027.zip?files=0' ] ] as $why => [ $free, $name ] ) {

	\Nino\Backup::$diskFree = $free;
	$one = ceZipTake( $wz, $oz, $name );
	\Nino\Backup::$diskFree = null;
	$zRooms[$why] = [ $one['status'], $lyingZ() === $zLyingBefore, $one['body'] ];
}

check( 'where the disk has less than a ZIP needs the answer is 507 with a sentence and no ZIP is begun: nothing lies in the folder; where it has what is needed the package is made', array_column( $zRooms, 0 ) === [ 507, 200, 507, 200 ] && array_column( $zRooms, 1 ) === [ true, true, true, true ]
	&& $zRooms['one byte too little'][2] === $say( 'exp.zip-room' ) && $say( 'exp.zip-room' ) !== '' );
\Nino\Backup::$diskFree = 0;
\Nino\Modules\CrmExpenses\Zip::$filesLimit = 1;
check( 'a year over the limit is told 413 and not 507 where the disk is full as well', ceZipTake( $wz, $oz, '2027.zip' )['status'] === 413 );
\Nino\Backup::$diskFree = null;
\Nino\Modules\CrmExpenses\Zip::$filesLimit = null;
ceQuiet( 'no warning or notice of PHP was raised by the limits' );

// The name taken twice: a row of the folder of another year that has the name of a file that is in the ZIP is left out and named, never put in beside it
$zTakenRow = $ofYear[0];
$zTwinPath = '/data/crm/receipts/2026/'. basename( (string) $zTakenRow['path'] );
ceLay( $wz, $zTwinPath, $zKeptPdf );
ceInsert( $wz, 'entry_files', [ 'entry_id' => $entryC['id'], 'path' => $zTwinPath, 'sha256' => hash( 'sha256', $zKeptPdf ), 'bytes' => strlen( $zKeptPdf ), 'type' => 'pdf', 'name' => 'twin.pdf', 'created' => '2027-03-06T10:00:00Z' ] );
$zTwice = ceZipTake( $wz, $oz, '2027.zip' );
check( 'two rows with one name never make two files of that name in the ZIP: the later one is left out and named in fehlt.txt, and the file of the first is the one that is in it', $zTwice['status'] === 200 && count( $zTwice['names'] ) === count( array_unique( array_map( 'strtolower', $zTwice['names'] ) ) ) && count( array_filter( $zTwice['names'], static fn( string $name ): bool => $name === 'anhaenge/'. basename( (string) $zTakenRow['path'] ) ) ) === 1
	&& hash( 'sha256', (string) $zTwice['bytes']['anhaenge/'. basename( (string) $zTakenRow['path'] )] ) === $zTakenRow['sha256'] && $zOnLine( explode( "\r\n", (string) ( $zTwice['bytes']['fehlt.txt'] ?? '' ) ), (string) $entryC['number'], basename( $zTwinPath ) ) === true );
ceTry( $wz, 'DELETE FROM entry_files WHERE path = :path', [ 'path' => $zTwinPath ] );
unlink( ceAbs( $wz, $zTwinPath ) );

// An entry whose tax year changed has files in the folders of two years: the number of a file is counted within the entry, so that the last parts of the paths are never the same - the names in the ZIP are
[ $wzm, $Szm ] = ceWorld( 'package-moved', [ 'basis', 'crm', 'crm-expenses' ] );
$ozm = $Szm['books@example.org'];
$zMoved = ceMake( $wzm, $ozm, [ 'subject' => 'Moved', 'paid_on' => '2026-12-30' ] );
$zMoved = (array) ( ceAttach( $wzm, $ozm, $zMoved, cePdf(), [ 'name' => 'one.pdf' ] )[1]['entry'] ?? [] );
$zMoved = (array) ( ceBody( $wzm, $ozm, 'crm-expenses/save', ceDraft( [ 'subject' => 'Moved', 'paid_on' => '2026-12-30', 'year' => 2027 ] ) + [ 'id' => $zMoved['id'], 'version' => $zMoved['version'] ] )['entry'] ?? [] );
$zMoved = (array) ( ceAttach( $wzm, $ozm, $zMoved, cePdf(), [ 'name' => 'two.pdf' ] )[1]['entry'] ?? [] );
$zMovedRows = ceRows( $wzm, 'SELECT path, sha256 FROM entry_files ORDER BY id' );
$zMovedZip = ceZipTake( $wzm, $ozm, '2027.zip' );
check( 'the files of an entry whose tax year changed lie in the folders of two years and have two names: the last parts of their paths differ, and both are in the ZIP of the year the entry has at the end, each with the bytes of its row',
	count( $zMovedRows ) === 2 && dirname( (string) $zMovedRows[0]['path'] ) !== dirname( (string) $zMovedRows[1]['path'] ) && basename( (string) $zMovedRows[0]['path'] ) !== basename( (string) $zMovedRows[1]['path'] ) && $zMovedZip['status'] === 200 && count( $zMovedZip['names'] ) === 3
	&& array_filter( $zMovedRows, static fn( array $row ): bool => hash( 'sha256', (string) ( $zMovedZip['bytes']['anhaenge/'. basename( (string) $row['path'] )] ?? '' ) ) !== $row['sha256'] ) === [] );

// The sweep: the ZIPs of this package that an interrupted request left, and no other ZIP of the folder
$zApp = ceRequest( $wz, $oz );
$zOld = [ 'euer-0000000000000000.zip', 'euer-0000000000000000.zip.a1b2c3', 'documents-0000000000000000.zip', 'files-0000000000000000.zip', 'uploads-0000000000000000.zip', 'final-0000000000000000.zip', 'other.txt' ];
is_dir( $zipDir ) === true || mkdir( $zipDir, 0755, true );

foreach( $zOld as $name ) {
	file_put_contents( $zipDir. '/'. $name, 'x' );
	touch( $zipDir. '/'. $name, time() - 7200 );
}

file_put_contents( $zipDir. '/euer-1111111111111111.zip', 'x' );
touch( $zipDir. '/euer-1111111111111111.zip' );
$zSwept = \Nino\Modules\CrmExpenses\Zip::sweep( $zApp );
$zLeft = $lyingZ();
sort( $zLeft );
check( 'the sweep takes the ZIPs of the package that an interrupted request left, and the file libzip left beside one, once they are old: a fresh one stays, and so do the ZIPs of the documents and of the files and every other file of the folder', $zSwept === 2
	&& $zLeft === [ 'documents-0000000000000000.zip', 'euer-1111111111111111.zip', 'files-0000000000000000.zip', 'final-0000000000000000.zip', 'other.txt', 'uploads-0000000000000000.zip' ] );
touch( $zipDir. '/euer-1111111111111111.zip', time() - 7200 );
$zRequest = ceZipTake( $wz, $oz, '2027.zip' );
$zAfter = $lyingZ();
check( 'the next ZIP that is asked for takes the old ZIPs of the package away and leaves the others', $zRequest['status'] === 200 && in_array( 'euer-1111111111111111.zip', $zAfter, true ) === false && in_array( 'documents-0000000000000000.zip', $zAfter, true ) === true && in_array( 'files-0000000000000000.zip', $zAfter, true ) === true && in_array( 'other.txt', $zAfter, true ) === true );

foreach( array_diff( $zAfter, [] ) as $name )
	unlink( $zipDir. '/'. $name );

// The end of the request takes the ZIP away: a process of its own makes it and is over - the function it registered is the only one that can take the ZIP away
$zEnded = ceRace( $features, $wz, [ [ $oz, [], [ 'euer' => '2027.zip' ] ] ] );
check( 'the ZIP lies on the disk while the request goes on and is gone once the process of the request has ended', ( $zEnded[0][0][0] ?? 0 ) === 200 && ( $zEnded[0][0][2] ?? false ) === true && is_string( $zEnded[0][0][1] ?? null ) === true && str_starts_with( (string) $zEnded[0][0][1], $zipDir ) === true && is_file( (string) $zEnded[0][0][1] ) === false && $lyingZ() === [] );

// The rights: the same as the journal and the overview, whatever the query is
$zRights = [];

foreach( [ '2027.zip', '2027.zip?files=0' ] as $name )
	foreach( [ 'nobody' => null, 'no right at all' => $Sz['plain@example.org'], 'the CRM only' => $Sz['crm@example.org'], 'the package only' => $Sz['panel@example.org'] ] as $who => $session )
		$zRights[$name][$who] = [ ceZipGet( $wz, $session, $name )['status'], $lyingZ() ];

check( 'nobody is told 401 and an account that lacks the permission of the CRM or the one of the package 403, with and without the query, and no ZIP is made for them', array_map( static fn( array $one ): array => array_column( $one, 0 ), $zRights ) === [ '2027.zip' => [ 401, 403, 403, 403 ], '2027.zip?files=0' => [ 401, 403, 403, 403 ] ]
	&& array_filter( array_merge( ...array_values( array_map( static fn( array $one ): array => array_column( $one, 1 ), $zRights ) ) ), static fn( array $lying ): bool => $lying !== [] ) === [] );
check( 'the answers of the refusals are not stored by anything that is shared', ceZipGet( $wz, null, '2027.zip' )['headers']['Cache-Control'] === 'private, no-store' && ceZipGet( $wz, $Sz['crm@example.org'], '2027.zip' )['headers']['X-Content-Type-Options'] === 'nosniff' );

if( class_exists( '\ZipArchive' ) === true )
	echo "  --  - php has the zip extension on this machine: the answer of a server without it (409 and its sentence, no file) was NOT run\n";
else {

	$zNoExt = ceZipGet( $wz, $oz, '2027.zip' );
	check( 'without the zip extension of php the answer is 409 with a sentence and no ZIP is begun', $zNoExt[ 'status' ] === 409 && $zNoExt['body'] === $say( 'exp.out-zip-off' ) && $say( 'exp.out-zip-off' ) !== '' && $lyingZ() === [] );
}

check( 'the sentences of the package are words of both languages, and the two languages say different things', ( static function() use ( $wordsDe, $wordsEn ): bool {

	foreach( [ 'exp.zip-many', 'exp.zip-room', 'exp.zip-failed', 'exp.zip-left-out', 'exp.zip-no-files', 'exp.out-zip', 'exp.out-zip-off', 'exp.out-pdf-off-zip' ] as $key )
		if( is_string( $wordsDe[$key] ?? null ) === false || is_string( $wordsEn[$key] ?? null ) === false || trim( $wordsDe[$key] ) === '' || trim( $wordsEn[$key] ) === '' || $wordsDe[$key] === $wordsEn[$key] )
			return false;

	return array_keys( $wordsDe ) === array_keys( $wordsEn );
} )() );
$englishZ = $Sz['books@example.org'];
$englishZ[$wz]['./admin/locale'] = 'en_US';
$zInEnglish = ceZipTake( $wz, $englishZ, '2027.zip?files=0' );
check( 'fehlt.txt is in the language of the request', str_starts_with( (string) ( $zInEnglish['bytes']['fehlt.txt'] ?? '' ), (string) $wordsEn['exp.zip-no-files'] ) === true && str_starts_with( (string) ( $zBare['bytes']['fehlt.txt'] ?? '' ), (string) $wordsDe['exp.zip-no-files'] ) === true );
ceQuiet( 'no warning or notice of PHP was raised by the package of a year after all of it' );

echo "\nThe figures of a year on the page\n";

$ol = $Sl['books@example.org'];
$figures = ceBody( $wl, $ol, 'crm-expenses/year', [ 'year' => 2026 ] );
check( 'the action year answers the figures of the ledger of the year and no line of an entry: the keys of the ledger less entries, then the number of the entries and how many stand as new, changed or voided', array_keys( $figures ) === [ 'year', 'invoices', 'credits', 'income', 'expenses', 'result', 'assets', 'foreign', 'missing', 'shifted', 'handover', 'count', 'since' ]
	&& array_key_exists( 'entries', $figures ) === false && $figures['year'] === 2026 );
// The numbers are the ones worked out by hand beside the ledger pins above: 366950 of income (243950 of invoices and 123000 of entries) less 432548 of expenses, 41 entries of the year (39 and the two cancelled ones), and the latest handover of 2026-12-20T10:00:00Z has five entries after it
check( 'the figures are those of the year worked out by hand: the result, both totals, the invoices, the assets, the services from abroad and the entries that lack a file', $figures['result'] === -65598 && $figures['income']['total'] === [ 'count' => 12, 'amount' => 366950, 'counted' => 366950 ] && $figures['expenses']['total'] === [ 'count' => 27, 'amount' => 435749, 'counted' => 432548 ]
	&& $figures['income']['invoices'] === [ 'count' => 5, 'amount' => 243950 ] && $figures['assets']['sum'] === 150000 && $figures['foreign'] === [ 'count' => 3, 'sum' => 10233 ] && array_column( $figures['missing'], 'number' ) === [ 'B2026-0012', 'B2026-0015', 'B2026-0024' ] && $figures['count'] === 41 );
check( 'the notes carry the numbers of the entries they name and the year its latest handover, and the entries since it are counted: three new, one changed, one voided', array_column( $figures['shifted'], 'number' ) === [ 'B2026-0009', 'B2026-0030' ] && array_column( $figures['assets']['list'], 'number' ) === [ 'B2026-0007' ] && count( $figures['credits'] ) === 1
	&& ( $figures['handover']['at'] ?? '' ) === '2026-12-20T10:00:00Z' && $figures['since'] === [ 'new' => 3, 'changed' => 1, 'voided' => 1 ] );
$other = ceBody( $wl, $ol, 'crm-expenses/year', [ 'year' => '2025' ] );
check( 'a year that was never handed over has no handover and nothing since; the year may be sent as four digits', $other['handover'] === null && $other['since'] === [ 'new' => 0, 'changed' => 0, 'voided' => 0 ] && $other['count'] === 1 && $other['result'] === -5900 );
$bareFigures = ceBody( $wn, $Sn['books@example.org'], 'crm-expenses/year', [ 'year' => 2026 ] );
check( 'without the documents the invoices are null and not none, and the result is the one of the entries alone: 20000 less 7500', $bareFigures['invoices'] === null && $bareFigures['credits'] === null && $bareFigures['income']['invoices'] === null && $bareFigures['result'] === 12500 );
$badYears = [ 'no year' => [], 'a year that is a word' => [ 'year' => 'abc' ], 'the year 1999' => [ 'year' => 1999 ], 'the year 2101' => [ 'year' => 2101 ], 'a year that is a list' => [ 'year' => [ 2026 ] ], 'a year with SQL' => [ 'year' => '2026 OR 1=1' ] ];
$wrongYears = [];

foreach( [ 'crm-expenses/year', 'crm-expenses/handover' ] as $action )
	foreach( $badYears as $why => $data )
		if( ceAnswer( $wl, $ol, $action, $data ) !== '400 crm_expenses_year year' )
			$wrongYears[$action. ' '. $why] = ceAnswer( $wl, $ol, $action, $data );

check( 'a year that is none is refused with the code and the field at both actions', $wrongYears === [] );

$handoversBefore = ceRows( $wl, 'SELECT * FROM handovers ORDER BY id' );
$sinceList = ceBody( $wl, $ol, 'crm-expenses/list', [ 'year' => 2026 ] );
$sinceOf = array_filter( array_column( $sinceList['rows'], 'since', 'number' ), static fn( string $word ): bool => $word !== '' );
ksort( $sinceOf );
check( 'each row of the list says where it stands against the latest handover: the five entries that were made or written after it, new, changed or voided, and no other', count( $sinceList['rows'] ) === 41 && $sinceOf === [ 'B2026-0033' => 'new', 'B2026-0034' => 'changed', 'B2026-0035' => 'voided', 'B2026-0037' => 'new', 'B2026-0040' => 'new' ]
	&& ( static function() use ( $sinceList, $al ): bool { $one = array_column( $sinceList['rows'], 'since', 'number' ); $two = array_column( \Nino\Modules\CrmExpenses\Ledger::year( $al, 2026 )['entries'], 'since', 'number' ); ksort( $one ); ksort( $two ); return $one === $two; } )() );
$onlySince = ceBody( $wl, $ol, 'crm-expenses/list', [ 'year' => 2026, 'since' => 'any' ] );
check( 'the filter since keeps the rows that stand as new, changed or voided, in the order of the list, with the sums of those rows', array_column( $onlySince['rows'], 'number' ) === [ 'B2026-0040', 'B2026-0033', 'B2026-0037', 'B2026-0035', 'B2026-0034' ] && $onlySince['sums'] === [ 'expenses' => 2700, 'income' => 0, 'count' => 5 ] );
check( 'it goes with the other filters: the active ones are three entries of 700, 1200 and 800, the cancelled ones two', ( ceBody( $wl, $ol, 'crm-expenses/list', [ 'year' => 2026, 'since' => 'any', 'state' => 'active' ] )['sums'] ?? [] ) === [ 'expenses' => 2700, 'income' => 0, 'count' => 3 ]
	&& array_column( ceBody( $wl, $ol, 'crm-expenses/list', [ 'year' => 2026, 'since' => 'any', 'state' => 'void' ] )['rows'] ?? [], 'number' ) === [ 'B2026-0040', 'B2026-0035' ] );
check( 'a year with no handover has no row that stands since one, and the filter keeps none', ceBody( $wl, $ol, 'crm-expenses/list', [ 'year' => 2025, 'since' => 'any' ] ) === [ 'rows' => [], 'sums' => [ 'expenses' => 0, 'income' => 0, 'count' => 0 ] ] && array_column( ceBody( $wl, $ol, 'crm-expenses/list', [ 'year' => 2025 ] )['rows'], 'since' ) === [ '' ] );
$wrongSince = [];

foreach( [ 'empty' => '', 'a word of the ledger' => 'new', 'none' => null, 'true' => true, 'a list' => [ 'any' ] ] as $why => $value )
	if( ceAnswer( $wl, $ol, 'crm-expenses/list', [ 'year' => 2026, 'since' => $value ] ) !== '400 crm_expenses_filter since' )
		$wrongSince[$why] = ceAnswer( $wl, $ol, 'crm-expenses/list', [ 'year' => 2026, 'since' => $value ] );

check( 'a since that is not any is refused, and an empty choice is no all', $wrongSince === [] );
ceQuiet( 'no warning or notice of PHP was raised by the figures and the list since a handover' );

echo "\nThe handover of a year\n";

$logLines = static function( string $where ): array {

	$a = ceRequest( $where );

	return array_values( array_filter( array_map( 'strval', \Nino\Modules\Logs\Admin::recentLines( $a, 2000 ) ), static fn( string $line ): bool => str_contains( $line, 'Handed over' ) ) );
};
$handedOver = static fn( string $where ): array => ceRows( $where, 'SELECT * FROM handovers ORDER BY id' );
$ob = $Sn['books@example.org'];
check( 'no handover is made by asking for the figures or the list', $handedOver( $wn ) === [] && $handoversBefore === $handedOver( $wl ) );
[ $status, $body ] = cePost( $wn, $ob, 'crm-expenses/handover', [ 'year' => 2026 ] );
$row = (array) ( $handedOver( $wn )[0] ?? [] );
// 2 entries, 20000 of income and 7500 of expenses: the rows of the world, worked out by hand
check( 'a handover writes one row with the time of the clock, the account, the number of the entries and the two sums of the year, and answers it', $status === 200 && count( $handedOver( $wn ) ) === 1 && ( $body['handover'] ?? [] ) === [ 'id' => 1, 'year' => 2026, 'at' => (string) $row['at'], 'by' => 'books@example.org', 'entries' => 2, 'income' => 20000, 'expenses' => 7500 ]
	&& preg_match( '/^2027-03-10T\d\d:\d\d:\d\dZ$/D', (string) $row['at'] ) === 1 && array_map( 'strval', $row ) === [ 'id' => '1', 'year' => '2026', 'at' => (string) $row['at'], 'by' => 'books@example.org', 'entries' => '2', 'income' => '20000', 'expenses' => '7500' ] );
$lines = $logLines( $wn );
check( 'the log has one line for it that names the year and the number of the entries and no amount', count( $lines ) === 1 && str_contains( $lines[0], 'Handed over the tax year 2026 with 2 entries' ) === true && preg_match( '/\d[.,]\d\d|20000|7500/', $lines[0] ) === 0 );
$ledgerNow = ceBody( $wn, $ob, 'crm-expenses/year', [ 'year' => 2026 ] );
check( 'the year says the handover it has, with the same figures, and nothing stands since it', ( $ledgerNow['handover'] ?? [] ) === $body['handover'] && $ledgerNow['since'] === [ 'new' => 0, 'changed' => 0, 'voided' => 0 ] );
[ $status2, $body2 ] = cePost( $wn, $ob, 'crm-expenses/handover', [ 'year' => '2026' ] );
check( 'a second handover of the year is made as well - a later one adds what was missed -: its own row, the latest of the year', $status2 === 200 && count( $handedOver( $wn ) ) === 2 && ( $body2['handover']['id'] ?? 0 ) === 2 && ( ceBody( $wn, $ob, 'crm-expenses/year', [ 'year' => 2026 ] )['handover']['id'] ?? 0 ) === 2 );
$kept = $handedOver( $wn );
ceInsert( $wn, 'entries', ceEntry( [ 'number' => 'B2028-0001', 'kind' => 'expense', 'category' => 'supplies', 'amount' => 100, 'year' => 2028, 'paid_on' => '2027-03-10' ] ) );
$refusedYears = [ 'a year with no entry and no invoice' => ceAnswer( $wn, $ob, 'crm-expenses/handover', [ 'year' => 2025 ] ), 'the year of the clock, with none' => ceAnswer( $wn, $ob, 'crm-expenses/handover', [ 'year' => 2027 ] ), 'a year after the one of the clock' => ceAnswer( $wn, $ob, 'crm-expenses/handover', [ 'year' => 2029 ] ),
	'a year after it, with an entry' => ceAnswer( $wn, $ob, 'crm-expenses/handover', [ 'year' => 2028 ] ) ];
check( 'a year that has no entry and no invoice is refused 409 crm_expenses_handover_empty, and a year after the one of the clock 409 crm_expenses_handover_future - one that has an entry as well - and nothing is written', $refusedYears === [ 'a year with no entry and no invoice' => '409 crm_expenses_handover_empty year', 'the year of the clock, with none' => '409 crm_expenses_handover_empty year',
	'a year after the one of the clock' => '409 crm_expenses_handover_future year', 'a year after it, with an entry' => '409 crm_expenses_handover_future year' ] && $handedOver( $wn ) === $kept );
ceTry( $wn, 'INSERT INTO settings ( key, value ) VALUES ( \'wiping.run\', \'{}\' )' );
check( 'while a run of the test phase is open no handover is made: 409 crm_wipe_unfinished, and no row is written', ceAnswer( $wn, $ob, 'crm-expenses/handover', [ 'year' => 2026 ] ) === '409 crm_wipe_unfinished' && $handedOver( $wn ) === $kept );
ceTry( $wn, 'DELETE FROM settings WHERE key = \'wiping.run\'' );
// The year 2025 of the world with the documents: the one entry (9900 of expenses) and the one invoice paid at the end of 2025 (4000) - and 2027: no entry, and the invoice that was paid on 2027-01-08 (11900)
[ $statusA, $bodyA ] = cePost( $wl, $ol, 'crm-expenses/handover', [ 'year' => 2025 ] );
[ $statusB, $bodyB ] = cePost( $wl, $ol, 'crm-expenses/handover', [ 'year' => 2027 ] );
check( 'the invoices of the CRM are read in the transaction of the handover: a year with an entry and an invoice is handed over with the sums of both, and a year with an invoice and no entry is handed over too', $statusA === 200 && array_merge( (array) ( $bodyA['handover'] ?? [] ), [ 'at' => '' ] ) === [ 'id' => 3, 'year' => 2025, 'at' => '', 'by' => 'books@example.org', 'entries' => 1, 'income' => 4000, 'expenses' => 9900 ]
	&& $statusB === 200 && array_merge( (array) ( $bodyB['handover'] ?? [] ), [ 'at' => '' ] ) === [ 'id' => 4, 'year' => 2027, 'at' => '', 'by' => 'books@example.org', 'entries' => 0, 'income' => 11900, 'expenses' => 0 ] && count( ceRows( $wl, 'SELECT id FROM handovers' ) ) === 4 );
check( 'the row has the sums of the ledger of that moment: what the year says of itself afterwards is what the row says', array_map( static fn( string $year ): array => array_intersect_key( (array) ( ceBody( $wl, $ol, 'crm-expenses/year', [ 'year' => $year ] )['handover'] ?? [] ), [ 'entries' => 0, 'income' => 0, 'expenses' => 0 ] ), [ '2025', '2027' ] ) === [ [ 'entries' => 1, 'income' => 4000, 'expenses' => 9900 ], [ 'entries' => 0, 'income' => 11900, 'expenses' => 0 ] ] );
ceQuiet( 'no warning or notice of PHP was raised by the handovers' );

// A handover and a save meet at the lock: the handover waits for the entry that is being made and counts it. Three rounds, each with a new entry of 12,50
[ $wh, $Sh ] = ceWorld( 'handover-race' );
$oh = $Sh['books@example.org'];
ceInsert( $wh, 'entries', ceEntry( [ 'number' => 'B2026-9001', 'kind' => 'income', 'category' => 'income', 'amount' => 20000, 'year' => 2026, 'paid_on' => '2026-02-02' ] ) );
ceInsert( $wh, 'entries', ceEntry( [ 'number' => 'B2026-9002', 'kind' => 'expense', 'category' => 'supplies', 'amount' => 7500, 'year' => 2026, 'paid_on' => '2026-02-03' ] ) );
$raced = [];

for( $round = 1; $round <= 3; $round++ ) {

	$answers = ceRace( $features, $wh, [ [ $oh, [ [ 'crm-expenses/save', ceDraft( [ 'subject' => "Handover race $round", 'paid_on' => '2026-03-03', 'year' => 2026 ] ) + [ 'mark' => ceMark() ] ] ], [ 'hold' => 'insert' ] ], [ $oh, [ [ 'crm-expenses/handover', [ 'year' => 2026 ] ] ], [ 'afterHeld' => true ] ] ], $hold );
	$last = (array) ( ceRows( $wh, 'SELECT * FROM handovers ORDER BY id DESC LIMIT 1' )[0] ?? [] );
	$raced[$round] = [ $answers[0][0][0] ?? 0, $answers[1][0][0] ?? 0, (int) ( $last['entries'] ?? 0 ), (int) ( $last['expenses'] ?? 0 ), count( ceRows( $wh, 'SELECT id FROM handovers' ) ) ];
}

$expectedRaced = [];

foreach( [ 1, 2, 3 ] as $round )
	$expectedRaced[$round] = [ 200, 200, 2 + $round, 7500 + 1250 * $round, $round ];

check( 'a handover that meets a save at the lock waits for it and counts the entry it made: the entries and the expenses of the row are those of the year with the new entry, in each of three rounds', $raced === $expectedRaced );

if( $raced !== $expectedRaced )
	echo '        '. json_encode( $raced ). "\n";

echo "\nThe tax year of an entry that a handover covers\n";

[ $wy, $Sy ] = ceWorld( 'year-handed-over' );
$oy = $Sy['books@example.org'];
$covered = ceMake( $wy, $oy, [ 'subject' => 'Covered', 'paid_on' => '2027-03-04' ] );
[ , $body ] = ceAttach( $wy, $oy, $covered, cePdf(), [ 'name' => 'covered.pdf' ] );
$covered = $body['entry'] ?? $covered;
$coveredFile = (array) ( ceRows( $wy, 'SELECT * FROM entry_files WHERE entry_id = '. $covered['id'] )[0] ?? [] );
ceTry( $wy, 'INSERT INTO handovers ( year, at, by, entries, income, expenses ) VALUES ( 2027, \'2027-03-11T00:00:00Z\', \'x\', 1, 0, 0 )' );
$stateY = static fn(): array => [ ceAll( $wy ), ceRows( $wy, 'SELECT * FROM entry_files' ), ceRows( $wy, 'SELECT * FROM sequences ORDER BY category, year' ) ];
$beforeY = $stateY();
$saveY = static fn( array $entry, array $over ): string => ceAnswer( $wy, $oy, 'crm-expenses/save', ceDraft( $over + [ 'subject' => 'Covered', 'party' => 'Shop', 'paid_on' => $entry['paid_on'] ] ) + [ 'id' => $entry['id'], 'version' => $entry['version'] ] );

check( 'the tax year of an entry that a handover covers is not changed: the year before is 409 crm_expenses_year_handed_over at the field year, and nothing is written', $saveY( $covered, [ 'year' => 2026 ] ) === '409 crm_expenses_year_handed_over year' && $stateY() === $beforeY );
check( 'nor is the year after it', $saveY( $covered, [ 'year' => 2028 ] ) === '409 crm_expenses_year_handed_over year' && $stateY() === $beforeY );
check( 'an empty year is the year of the day of the payment: a day of the year before moves the entry out of its year and is refused as well', $saveY( $covered, [ 'year' => '', 'paid_on' => '2026-12-30' ] ) === '409 crm_expenses_year_handed_over year' && $stateY() === $beforeY );
check( 'a save that names the year the entry has is a change of the entry and is taken, also with a day of the year before: the year stays', ( static function() use ( $wy, $oy, $covered ): bool {

	$kept = ceBody( $wy, $oy, 'crm-expenses/save', ceDraft( [ 'subject' => 'Covered, changed', 'paid_on' => '2026-12-30', 'year' => 2027 ] ) + [ 'id' => $covered['id'], 'version' => $covered['version'] ] );

	return ( $kept['entry']['year'] ?? 0 ) === 2027 && ( $kept['entry']['version'] ?? 0 ) === $covered['version'] + 1;
} )() );
$covered = (array) ( ceBody( $wy, $oy, 'crm-expenses/get', [ 'id' => $covered['id'] ] )['entry'] ?? [] );
$beforeY = $stateY();
$answerY = cePost( $wy, $oy, 'crm-expenses/save', ceDraft( [ 'subject' => 'Covered', 'year' => 2026 ] ) + [ 'id' => $covered['id'], 'version' => $covered['version'] ] );
check( 'the refusal is at the field year, and a request that is refused moves no version', ( $answerY[1]['field'] ?? '' ) === 'year' && $answerY[0] === 409 && $stateY() === $beforeY );
$deletedY = cePost( $wy, $oy, 'crm-expenses/delete', [ 'id' => $covered['id'], 'version' => $covered['version'] ] );
check( 'the delete that follows a refused change of the year cancels the entry and keeps its file: voided, the row of the file, the file on the disk, the year as it was', ( $deletedY[1]['voided'] ?? false ) === true && ( $deletedY[1]['entry']['year'] ?? 0 ) === 2027
	&& ceRows( $wy, 'SELECT id FROM entry_files WHERE id = '. (int) ( $coveredFile['id'] ?? 0 ) ) !== [] && is_file( ceAbs( $wy, (string) ( $coveredFile['path'] ?? '' ) ) ) === true );

ceTry( $wy, 'DELETE FROM handovers' );
ceTry( $wy, 'INSERT INTO handovers ( year, at, by, entries, income, expenses ) VALUES ( 2027, \'2027-03-09T00:00:00Z\', \'x\', 1, 0, 0 )' );
$later = ceMake( $wy, $oy, [ 'subject' => 'Made after the handover', 'paid_on' => '2027-03-04' ] );
check( 'an entry that was made after the handover is not covered by it: its year is changed', ( ceBody( $wy, $oy, 'crm-expenses/save', ceDraft( [ 'subject' => 'Made after the handover', 'year' => 2028 ] ) + [ 'id' => $later['id'], 'version' => $later['version'] ] )['entry']['year'] ?? 0 ) === 2028 );
ceTry( $wy, 'DELETE FROM handovers' );
ceTry( $wy, 'INSERT INTO handovers ( year, at, by, entries, income, expenses ) VALUES ( 2026, \'2027-03-11T00:00:00Z\', \'x\', 1, 0, 0 )' );
$other = ceMake( $wy, $oy, [ 'subject' => 'Another year', 'paid_on' => '2027-03-04' ] );
check( 'a handover of another year does not cover it: the year of an entry of 2027 is changed while only 2026 is handed over', ( ceBody( $wy, $oy, 'crm-expenses/save', ceDraft( [ 'subject' => 'Another year', 'year' => 2026 ] ) + [ 'id' => $other['id'], 'version' => $other['version'] ] )['entry']['year'] ?? 0 ) === 2026 );
$wordsY = [ (array) include $source. '/Surface/text/de_DE.php', (array) include $source. '/Surface/text/en_US.php' ];
check( 'the code of the refusal has its sentence in both languages, and they are two sentences', is_string( $wordsY[0]['error.crm_expenses_year_handed_over'] ?? null ) === true && is_string( $wordsY[1]['error.crm_expenses_year_handed_over'] ?? null ) === true && ( $wordsY[0]['error.crm_expenses_year_handed_over'] ?? '' ) !== ( $wordsY[1]['error.crm_expenses_year_handed_over'] ?? '' ) && trim( (string) $wordsY[0]['error.crm_expenses_year_handed_over'] ) !== '' );
ceQuiet( 'no warning or notice of PHP was raised by the changes of the year' );

echo "\nThe package switched off: no action of the entries\n";

$offActions = ceUnique( array_map( static fn( string $action ): string => ceAnswer( $whereOff, $sOff['admin@example.org'], $action, [] ), array_keys( \Nino\Modules\CrmExpenses\Api::actions() ) ) );
check( 'with the package off every action of it is the answer for a name nobody entered, and the page of the CRM has no data of it', count( $offActions ) === 1 && $offActions[0] === ceAnswer( $whereOff, $sOff['admin@example.org'], 'crm-expenses-nonsense/list', [] ) && $offActions[0][0] !== '2' && ( static function() use ( $whereOff, $sOff ): bool { [ $status, $body ] = ceGet( $whereOff, '/crm', $sOff['admin@example.org'] ); return $status === 200 && str_contains( (string) $body, 'id="crm-data"' ) === true && str_contains( (string) $body, 'crm-expenses' ) === false; } )() );

echo "\n";

foreach( (array) ( $GLOBALS['ceSandboxes'] ?? [] ) as $folder )
	ceRemove( $folder );

ceRemove( $features );
ninoDone( $first );

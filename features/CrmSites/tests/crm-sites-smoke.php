<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-sites-smoke.php		The test of the feature CrmSites, the directory of the websites of the clients in the CRM: every request goes the way a request of the site goes - the route, the guard of the token, the session, the
 *												permission, the endpoint /crm/api - and ends in the method that answers it, over a project whose features Basis, Crm and CrmSites are on. The actions of the directory and what each does and refuses (every field and
 *												its boundary, a post with one field that is none saves nothing, a host that is there already however it is written, the directory that is full, the ids that are none and the ones that are nobody's),
 *												the two permissions (the CRM reads, the CRM and the panel write), the key that is told once and is in no other answer, no other file and no line of the log, the hold of a live website on the deletion of
 *												its client and the rows that go with a client and with the test phase, the parts of the card and of the list of the clients, the domains that run out on the overview - on a day the suite gives
 *												the package -, the data and the words of the page and the package switched off. One pin for each behaviour, over the structure and never the words. It travels with the feature and runs against the
 *												checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/CrmSites/tests/crm-sites-smoke.php
 *	       NINO_ROOT=../nino php features/CrmSites/tests/crm-sites-smoke.php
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
function csCopy( string $from, string $to ): void {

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
function csRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/*	A worker is a run of this file of its own, started by a run of it to be a second process of a project the run made (csRace()): it takes the features directory of that run and makes none	*/
$worker = ( $argv[1] ?? '' ) === 'worker';

/*	The features directory of the suite: a folder of its own, made for the run, with copies of the features the package stands on and the package itself - never the folder of the catalogue	*/
$features = $worker === true ? (string) $argv[2] : sys_get_temp_dir(). '/nino-crm-sites-features-'. bin2hex( random_bytes( 6 ) );

if( $worker === false ) {

	mkdir( $features, 0755, true );

	foreach( [ 'Basis', 'Crm', 'CrmSites' ] as $name )
		csCopy( $catalogue. '/'. $name, $features. '/'. $name );
}

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-sites-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );

/*	The day of the suite: the domains that run out are counted from it, so that the run does not depend on the calendar. The year changes 30 days after it	*/
const CS_DAY = '2027-12-20';
define( 'NINO_CRM_SITES_DAY', CS_DAY );

require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it, with the session of the account that is signed in
 *
 *	@param		string		$sandbox							The directory of the project
 *	@param		array|null	$session						What the session holds; null for a visitor
 *	@param		array 		$set									What the request has before the modules are initialised
 *
 *	@return 	array
 */
function csRequest( string $sandbox, ?array $session = null, array $set = [] ): array {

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
	$appData																	= $set + $appData;

	\Nino\Html::init( $appData );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Modules::callModules( $appData, 'init' );

	return $appData;
}

const CS_ACCOUNTS = [
	'admin@example.org'		=> [ 'admin password', [ '/*' ] ],
	'plain@example.org'		=> [ 'plain password', [] ],
	'crm@example.org'			=> [ 'crm password', [ '/_admin/crm/manage' ] ],
	'sites@example.org'		=> [ 'sites password', [ '/_admin/crm/manage', '/_admin/crm-sites/manage' ] ],
	'panel@example.org'		=> [ 'panel password', [ '/_admin/crm-sites/manage' ] ],
];

/**
 *	A project with Basis, the core and, where asked, the package switched on, and the accounts of the suite
 *
 *	@param		string		$name
 *	@param		array 		$only					The features to switch on, in order
 *
 *	@return 	array											[ the directory of the project, the sessions of the accounts by their address ]
 */
function csWorld( string $name, array $only = [ 'basis', 'crm', 'crm-sites' ] ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['csSandboxes'][] = ninoSandboxDir( $project );

	foreach( $only as $key )
		\Nino\Features::activate( $project, $key );

	$where = ninoSandboxDir( $project );
	$a = csRequest( $where );
	$sessions = [];

	foreach( CS_ACCOUNTS as $mail => [ $password, $perms ] )
		\Nino\Auth::insertUser( $a, $mail, $password, $perms );

	foreach( CS_ACCOUNTS as $mail => [ $password ] ) {
		$b = csRequest( $where );
		\Nino\Auth::loginUser( $b, $mail, $password );
		$sessions[$mail] = $_SESSION;
	}

	check( 'the world of the suite, '. $name. ', starts with no warning or notice of PHP', ninoWarnings() === [] );

	return [ $where, $sessions ];
}

/**
 *	One post to the endpoint, the way the page makes it: the request of the site, the route, the guard of the token, the callbacks of the route. Each is a request of its own, with the session of the account
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$action
 *	@param		mixed			$data
 *	@param		array 		$o						token (null: the token of the session; '' none), body (the body as it is), set (what the request has before the modules start), hook (a function the request is given once its modules have started)
 *
 *	@return 	array											[ status, body, the app data of the request, the headers of the answer ]
 */
function csPost( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	$a = csRequest( $where, $session, (array) ( $o['set'] ?? [] ) );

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

	// What the page reads: the answer as json carries it
	$body = $request['/nino/http/response']['body'] ?? null;
	$body = is_array( $body ) === true ? json_decode( (string) json_encode( $body ), true ) : $body;

	// The codes the suite has seen: each of the package's has its sentence on the surface (the last pin of the suite)
	if( is_array( $body ) === true && is_string( $body['code'] ?? null ) === true )
		$GLOBALS['csCodes'][$body['code']] = true;

	return [ (int) $request['/nino/http/response']['statusCode'], $body, $a, (array) ( $request['/nino/http/response']['header'] ?? [] ) ];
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
 *	@return 	string										'400 crm_sites_host' - the status and the code ('-' for none)
 */
function csAnswer( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): string {

	[ $status, $body ] = csPost( $where, $session, $action, $data, $o );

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
function csBody( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	[ $status, $body ] = csPost( $where, $session, $action, $data, $o );

	return $status === 200 && is_array( $body ) === true ? $body : [];
}

/**
 *	One GET of the site, the way the server hands it over, with the callbacks of the response run
 *
 *	@param		string		$where
 *	@param		string		$uri
 *	@param		array|null	$session
 *
 *	@return 	array											[ status, body, headers, the app data of the request ]
 */
function csGet( string $where, string $uri, ?array $session = null ): array {

	$a = csRequest( $where, $session );
	$kept = $_SERVER;
	$_SERVER = [ 'REMOTE_ADDR' => '127.0.0.1' ] + $_SERVER;

	try {
		$request = \Nino\request( $a, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1' ] );
	}
	finally {
		$_SERVER = $kept;
	}

	return [ (int) $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['body'] ?? null, $request['/nino/http/response']['header'] ?? [], $a ];
}

/**
 *	Make the clients of a world
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		int				$howMany
 *
 *	@return 	array											number (K-0001) => id
 */
function csClients( string $where, array $session, int $howMany = 3 ): array {

	$ids = [];

	foreach( array_slice( [ 'Ada Example', 'Bob Beispiel', 'Carla Aus', 'Dora Dritte' ], 0, $howMany ) as $at => $name ) {
		$number = sprintf( 'K-%04d', $at + 1 );
		$made = csBody( $where, $session, 'crm-clients/save', [ 'name' => $name ] );
		$ids[$number] = (int) ( $made['client']['id'] ?? 0 );

		if( ( $made['client']['number'] ?? '' ) !== $number )
			echo "FAIL  - the client $name has not the number $number\n";
	}

	return $ids;
}

/**
 *	The rows of the table, as the database holds them - the key too: what a pin that compares "nothing changed" reads
 *
 *	@param		string		$where
 *
 *	@return 	array
 */
function csRows( string $where ): array {

	$a = csRequest( $where );
	$rows = \Nino\Modules\Crm\Db::rows( $a, 'SELECT * FROM sites ORDER BY id' );
	\Nino\Modules\Crm\Db::close( $a );

	return $rows;
}

/**
 *	The key the database holds for a website
 *
 *	@param		string		$where
 *	@param		int				$id
 *
 *	@return 	string										'' for none
 */
function csKey( string $where, int $id ): string {

	$a = csRequest( $where );
	$row = \Nino\Modules\Crm\Db::row( $a, 'SELECT status_key FROM sites WHERE id = :id', [ 'id' => $id ] );
	\Nino\Modules\Crm\Db::close( $a );

	return (string) ( $row['status_key'] ?? '' );
}

/**
 *	Run a statement over the database of a world
 *
 *	@param		string		$where
 *	@param		string		$sql
 *	@param		array 		$params
 *
 *	@return 	void
 */
function csExec( string $where, string $sql, array $params = [] ): void {

	$a = csRequest( $where );
	\Nino\Modules\Crm\Db::exec( $a, $sql, $params );
	\Nino\Modules\Crm\Db::close( $a );
}

/**
 *	The text of a file as a person who reads it has it: the bytes, and what the base64 runs in them say - the log of the activity keeps its lines so (stub, base64, stub), and a search for the bytes of a key never finds one there
 *
 *	@param		string		$bytes
 *
 *	@return 	string
 */
function csReadable( string $bytes ): string {

	$text = $bytes;

	if( preg_match_all( '~[A-Za-z0-9+/]{16,}={0,2}~', $bytes, $runs ) > 0 )
		foreach( $runs[0] as $run )
			$text .= "\n". (string) base64_decode( $run, false );

	return $text;
}

/**
 *	Whether a text is in a file below a folder, the files of the database of the CRM left out: they are the one place the key is kept
 *
 *	@param		string		$folder
 *	@param		string		$needle
 *
 *	@return 	array											The paths below the folder that hold it, in the bytes or in what a base64 run of them says
 */
function csFound( string $folder, string $needle ): array {

	$found = [];

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ) ) as $item ) {

		if( $item->isFile() === false || str_starts_with( $item->getFilename(), 'crm.sqlite' ) === true )
			continue;

		if( str_contains( csReadable( (string) file_get_contents( $item->getPathname() ) ), $needle ) === true )
			$found[] = substr( $item->getPathname(), strlen( $folder ) );
	}

	return $found;
}

/**
 *	The files below a folder that hold a text, read as csFound() reads them but with the database too
 *
 *	@param		string		$folder
 *	@param		string		$needle
 *
 *	@return 	array
 */
function csFoundIn( string $folder, string $needle ): array {

	$found = [];

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ) ) as $item )
		if( $item->isFile() === true && str_contains( csReadable( (string) file_get_contents( $item->getPathname() ) ), $needle ) === true )
			$found[] = substr( $item->getPathname(), strlen( $folder ) );

	return $found;
}

/**
 *	A host of a given length: labels of 60 characters and a last one that makes up the rest
 *
 *	@param		int				$length
 *
 *	@return 	string
 */
function csHost( int $length ): string {

	$host = '';

	while( strlen( $host ) + 61 + 3 < $length )
		$host .= str_repeat( 'a', 60 ). '.';

	return $host. str_repeat( 'b', $length - strlen( $host ) - 3 ). '.de';
}

/**
 *	A pin that no warning or notice of PHP was raised since the last one; the ones that were are said, so that a red line shows what raised them
 *
 *	@param		string		$label
 *
 *	@return 	void
 */
function csQuiet( string $label ): void {

	$raised = ninoWarnings();

	check( $label, $raised === [] );

	if( $raised !== [] )
		echo '        '. json_encode( $raised, JSON_UNESCAPED_SLASHES ). "\n";
}

/**
 *	Run posts in processes of their own, all started together: each process is a run of this file of its own, up and waiting when the others are, and goes when the word is given - the processes wait for one another by files, and nothing
 *	waits for a length of time that is a guess. A lock of SQLite is a lock of a process, so that only a second process meets what the first holds
 *
 *	@param		string		$features					The features directory of this run
 *	@param		string		$where						The project
 *	@param		array 		$jobs							Each [ session, posts, flags ] with posts a list of [ action, data ] and flags (optional) hold (the process stops inside the transaction of its first write, with the write lock, until $signals/release is there) or
 *																					afterHeld (the process begins its posts when a process that holds has said it does)
 *	@param		callable|null	$between			( string $signals, array $pids ) called once the word to go is given and before the answers are read: what a suite does while the processes run
 *
 *	@return 	array											For each job the list of answers, 'status code' each; a job that did not answer as json is its output
 */
function csRace( string $features, string $where, array $jobs, ?callable $between = null ): array {

	$signals = $where. '/private/signals-'. bin2hex( random_bytes( 4 ) );
	mkdir( $signals, 0755, true );
	$running = [];

	foreach( $jobs as $at => $job ) {

		[ $session, $posts ] = $job;
		$command = [ PHP_BINARY, '-d', 'error_reporting=-1', __FILE__, 'worker', $features, $where, $signals. '/go', $signals. '/up-'. $at ];
		$env = [ 'NINO_ROOT' => (string) $GLOBALS['root'], 'CS_JOB' => (string) json_encode( [ 'session' => $session, 'posts' => $posts, 'flags' => (array) ( $job[2] ?? [] ) ] ), 'PATH' => (string) getenv( 'PATH' ) ];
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
		$GLOBALS['csRaceWarnings'] = array_merge( (array) ( $GLOBALS['csRaceWarnings'] ?? [] ), is_array( $decoded ) === true ? (array) $decoded['warnings'] : [ 'no answer' ] );
	}

	return $answers;
}

if( $worker === true ) {

	$job = (array) json_decode( (string) getenv( 'CS_JOB' ), true );
	$answers = [];

	$signals = dirname( (string) $argv[4] );
	$flags = (array) ( $job['flags'] ?? [] );

	// A process that holds stops inside the transaction of its first write, at the insert: the count and every check are done, the write lock is held, and the row is not there until the suite lets it go. The trigger is of the
	// connection of the request that writes, so that it is put there by the hook of the first post
	$install = null;

	if( ( $flags['hold'] ?? false ) === true )
		$install = static function( array &$appData ) use ( $signals ): void {

			$connection = \Nino\Modules\Crm\Db::pdo( $appData );
			$stop = static function() use ( $signals ): int {

				touch( $signals. '/held' );

				while( clearstatcache( true ) === null && is_file( $signals. '/release' ) === false )
					usleep( 500 );

				return 0;
			};

			// PDO::sqliteCreateFunction() is deprecated from PHP 8.5; Db::connect() hands out a Pdo\Sqlite, which has createFunction()
			method_exists( $connection, 'createFunction' ) === true ? $connection->createFunction( 'cs_hold', $stop ) : $connection->sqliteCreateFunction( 'cs_hold', $stop );
			$connection->exec( 'CREATE TEMP TRIGGER cs_hold BEFORE INSERT ON sites BEGIN SELECT cs_hold(); END' );
		};

	// The request of the first post is built before the word to go is given: the processes are up with the project read
	touch( (string) $argv[5] );

	while( is_file( (string) $argv[4] ) === false )
		usleep( 200 );

	if( ( $flags['afterHeld'] ?? false ) === true ) {

		while( clearstatcache( true ) === null && is_file( $signals. '/held' ) === false )
			usleep( 200 );

		touch( $signals. '/started-'. getmypid() );
	}

	foreach( (array) $job['posts'] as [ $action, $data ] ) {

		$answers[] = csAnswer( (string) $argv[3], (array) $job['session'], (string) $action, $data, $install === null ? [] : [ 'hook' => $install ] );
		$install = null;
	}

	echo json_encode( [ 'answers' => $answers, 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

$first = null;
$CS = 'crm-sites/';

echo "\nThe package and the places it docks to\n";

[ $where, $s ] = csWorld( 'main' );
$a = csRequest( $where, $s['admin@example.org'] );
$first = $a;

check( 'the package is on with the core', \Nino\Modules\Crm::featureOn( $a, 'crm-sites' ) === true && \Nino\Modules\CrmSites::KEY === 'crm-sites' );
check( 'the six actions are entered under the key of the package', array_values( array_filter( array_keys( \Nino\Modules\Crm\Api::actions( $a ) ), static fn( string $action ): bool => str_starts_with( $action, 'crm-sites/' ) ) ) === [ 'crm-sites/list', 'crm-sites/client', 'crm-sites/save', 'crm-sites/delete', 'crm-sites/key', 'crm-sites/fetch' ] );
$erasure = \Nino\Modules\Crm\Erasure::entered( $a )['sites'] ?? [];
check( 'the deletion of a client has a step of the package with its count and its rows, and the permission of the panel', ( $erasure['package'] ?? '' ) === 'crm-sites' && ( $erasure['count'] ?? null ) === [ \Nino\Modules\CrmSites\Erasure::class, 'count' ] && ( $erasure['rows'] ?? null ) === [ \Nino\Modules\CrmSites\Erasure::class, 'rows' ]
	&& ( $erasure['perm'] ?? null ) === '/_admin/crm-sites/manage' && ( $erasure['reason'] ?? null ) === null );
$wipe = \Nino\Modules\Crm\Wipe::entered( $a )['sites'] ?? [];
check( 'the test phase has a step of the package, in front of the clients, that counts and has the permission of the panel', ( $wipe['package'] ?? '' ) === 'crm-sites' && ( $wipe['count'] ?? null ) === true && ( $wipe['rows'] ?? null ) === [ \Nino\Modules\CrmSites\Erasure::class, 'rowsAll' ]
	&& ( $wipe['rows_before'] ?? null ) === 'clients' && ( $wipe['perm'] ?? null ) === '/_admin/crm-sites/manage' );
check( 'the package listens at the holds of a client, at the card, at the list of the clients and at the overview, each its own method', \Nino\Callbacks::registered( $a, '/crm/client/holds' ) === [ [ \Nino\Modules\CrmSites\Erasure::class, 'callbackHolds' ] ]
	&& \Nino\Callbacks::registered( $a, '/crm/client/view' ) === [ [ \Nino\Modules\CrmSites\Hooks::class, 'callbackClientView' ] ] && \Nino\Callbacks::registered( $a, '/crm/clients/view' ) === [ [ \Nino\Modules\CrmSites\Hooks::class, 'callbackClientsView' ] ]
	&& \Nino\Callbacks::registered( $a, '/crm/overview' ) === [ [ \Nino\Modules\CrmSites\Overview::class, 'callbackOverview' ] ] );
$panels = array_filter( \Nino\Admin\Admin::allPanels( $a ), static fn( array $panel ): bool => $panel['perm'] === '/_admin/crm-sites/manage' );
check( 'the workbench has one panel that carries the permission of the package, and the roles tab offers it', count( $panels ) === 1 && ( array_values( $panels )[0]['class'] ?? '' ) === \Nino\Modules\CrmSites\Admin::class
	&& array_values( array_filter( \Nino\Modules\Users\Admin::permOptions( $a ), static fn( array $option ): bool => $option['perm'] === '/_admin/crm-sites/manage' && $option['offered'] === true && $option['label'] === '/_admin/crm-sites/nav' ) ) !== [] );
$words = [ 'de_DE' => (array) include $source. '/text/de_DE.php', 'en_US' => (array) include $source. '/text/en_US.php' ];
check( 'the name of the panel and the sentence of its pane are words of both languages of the workbench', array_keys( $words['de_DE'] ) === [ '[[/_admin/crm-sites/intro]]', '[[/_admin/crm-sites/nav]]' ] && array_keys( $words['en_US'] ) === array_keys( $words['de_DE'] ) && array_filter( array_merge( $words['de_DE'], $words['en_US'] ), static fn( string $word ): bool => $word === '' ) === [] );
$pane = array_values( $panels )[0] ?? [];
check( 'the pane of the panel is a template and no script: the panel has a template, no asset and no action, and the file of the template is there', ( $pane['template'] ?? '' ) !== '' && ( $pane['assets'] ?? null ) === [] && \Nino\Modules\CrmSites\Admin::actions() === [] && is_file( $source. '/templates/panel.tpl' ) === true );
check( 'the table is in the database with the columns of the schema and a unique index on the host', ( static function() use ( $where ): bool {
	$b = csRequest( $where );
	$columns = array_column( \Nino\Modules\Crm\Db::rows( $b, 'PRAGMA table_info( sites )' ), 'name' );
	$unique = array_filter( \Nino\Modules\Crm\Db::rows( $b, 'PRAGMA index_list( sites )' ), static fn( array $index ): bool => (int) $index['unique'] === 1 && $index['name'] === 'sites_host' );
	\Nino\Modules\Crm\Db::close( $b );

	return $columns === [ 'id', 'client_id', 'host', 'state', 'golive', 'package', 'domain_until', 'note', 'status_key', 'key_set_at', 'created_at', 'updated_at' ] && count( $unique ) === 1;
} )() === true );
csQuiet( 'no warning or notice of PHP was raised by the docking' );

$ids = csClients( $where, $s['admin@example.org'] );
$admin = $s['admin@example.org'];
$owner = $s['sites@example.org'];
$reader = $s['crm@example.org'];

echo "\nMaking, changing and deleting a website\n";

[ $status, $body ] = csPost( $where, $owner, $CS. 'save', [ 'client_id' => $ids['K-0001'], 'host' => 'www.ada.example' ] );
$one = (int) ( $body['site']['id'] ?? 0 );
check( 'a website is made with a client and a host: the state is planned, the rest is empty, the key is none, the times are the second it was made', $status === 200 && ( $body['created'] ?? null ) === true && $one > 0 && ( $body['site'] ?? [] ) === [
	'id' => $one, 'client_id' => $ids['K-0001'], 'host' => 'www.ada.example', 'state' => 'planned', 'golive' => '', 'package' => '', 'domain_until' => '', 'note' => '', 'key_set' => false, 'key_set_at' => '',
	'created_at' => $body['site']['created_at'] ?? '', 'updated_at' => $body['site']['updated_at'] ?? '' ] && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', (string) ( $body['site']['created_at'] ?? '' ) ) === 1 && ( $body['site']['created_at'] ?? '' ) === ( $body['site']['updated_at'] ?? '-' ) );
$row = csRows( $where )[0] ?? [];
check( 'the row holds what the answer says and no key', ( $row['host'] ?? '' ) === 'www.ada.example' && (int) ( $row['client_id'] ?? 0 ) === $ids['K-0001'] && ( $row['status_key'] ?? '-' ) === '' && ( $row['key_set_at'] ?? '-' ) === '' );

[ $status, $body ] = csPost( $where, $owner, $CS. 'save', [ 'client_id' => $ids['K-0002'], 'host' => 'bob.example', 'state' => 'live', 'golive' => '2027-03-01', 'package' => 'Care M', 'domain_until' => '2028-03-01', 'note' => "Two lines\nof note" ] );
$two = (int) ( $body['site']['id'] ?? 0 );
check( 'a website is made with every field', $status === 200 && $two > $one && ( $body['site']['state'] ?? '' ) === 'live' && ( $body['site']['golive'] ?? '' ) === '2027-03-01' && ( $body['site']['package'] ?? '' ) === 'Care M' && ( $body['site']['domain_until'] ?? '' ) === '2028-03-01' && ( $body['site']['note'] ?? '' ) === "Two lines\nof note" );

$before = csRows( $where );
[ $status, $body ] = csPost( $where, $owner, $CS. 'save', [ 'id' => $one, 'state' => 'live', 'note' => 'Went live' ] );
$after = csRows( $where );
check( 'a change writes the fields that are sent and no other, and the time of the change', $status === 200 && ( $body['created'] ?? null ) === false && ( $body['site']['state'] ?? '' ) === 'live' && ( $body['site']['note'] ?? '' ) === 'Went live' && ( $body['site']['host'] ?? '' ) === 'www.ada.example'
	&& $after[0]['host'] === $before[0]['host'] && (int) $after[0]['client_id'] === $ids['K-0001'] && $after[0]['created_at'] === $before[0]['created_at'] && $after[1] === $before[1] );
check( 'a post that names only the website changes nothing and answers it', ( csBody( $where, $owner, $CS. 'save', [ 'id' => $one ] )['site']['note'] ?? '' ) === 'Went live' && csRows( $where ) === $after );
[ $status, $body ] = csPost( $where, $owner, $CS. 'save', [ 'id' => $one, 'client_id' => $ids['K-0003'], 'state' => 'planned', 'golive' => '', 'note' => '' ] );
check( 'a website moves to another client, and fields that are sent empty are emptied', $status === 200 && ( $body['site']['client_id'] ?? 0 ) === $ids['K-0003'] && ( $body['site']['note'] ?? '-' ) === '' && ( $body['site']['state'] ?? '' ) === 'planned' );

$list = csBody( $where, $reader, $CS. 'list' );
check( 'the list has every website by host with its client - id, number, title, division, active - the limit and what the account may do', array_column( $list['sites'] ?? [], 'host' ) === [ 'bob.example', 'www.ada.example' ] && ( $list['limit'] ?? 0 ) === 50 && ( $list['can'] ?? [] ) === [ 'write' => false ]
	&& ( $list['sites'][0]['client'] ?? [] ) === [ 'id' => $ids['K-0002'], 'number' => 'K-0002', 'title' => 'Bob Beispiel', 'division' => '', 'active' => true ] && ( $list['sites'][1]['client']['number'] ?? '' ) === 'K-0003' );
check( 'an account with the permission of the panel is told it may write', ( csBody( $where, $owner, $CS. 'list' )['can'] ?? [] ) === [ 'write' => true ] );
check( 'the client of a website carries nothing but those five fields: no address, no email, no phone, no note', array_keys( $list['sites'][0]['client'] ?? [] ) === [ 'id', 'number', 'title', 'division', 'active' ] );
$mine = csBody( $where, $reader, $CS. 'client', [ 'client_id' => (string) $ids['K-0002'] ] );
check( 'the websites of a client are its own: the client, its websites by host and the limit', ( $mine['client']['number'] ?? '' ) === 'K-0002' && array_column( $mine['sites'] ?? [], 'host' ) === [ 'bob.example' ] && ( $mine['limit'] ?? 0 ) === 50 && ( $mine['can'] ?? [] ) === [ 'write' => false ]
	&& csBody( $where, $reader, $CS. 'client', [ 'client_id' => $ids['K-0003'] ] )['sites'][0]['host'] === 'www.ada.example' );

check( 'a website is deleted, and the answer names it', csBody( $where, $owner, $CS. 'delete', [ 'id' => $two ] ) === [ 'deleted' => $two ] && array_column( csRows( $where ), 'id' ) === [ $one ] );
check( 'a website that is gone is not found: deleted, changed and keyed', csAnswer( $where, $owner, $CS. 'delete', [ 'id' => $two ] ) === '404 crm_sites_unknown' && csAnswer( $where, $owner, $CS. 'save', [ 'id' => $two, 'note' => 'x' ] ) === '404 crm_sites_unknown'
	&& csAnswer( $where, $owner, $CS. 'key', [ 'id' => $two ] ) === '404 crm_sites_unknown' );
check( 'the id of a website that was deleted is given to no website made after it', ( static function() use ( $where, $owner, $ids, $CS, $two ): bool {
	$new = (int) ( csBody( $where, $owner, $CS. 'save', [ 'client_id' => $ids['K-0001'], 'host' => 'later.example' ] )['site']['id'] ?? 0 );
	csBody( $where, $owner, $CS. 'delete', [ 'id' => $new ] );

	return $new > $two;
} )() === true );
csQuiet( 'no warning or notice of PHP was raised by the actions' );

echo "\nEvery field and its boundary\n";

$rows = csRows( $where );
$send = static fn( array $more, ?array $session = null ): string => csAnswer( $where, $session ?? $owner, $CS. 'save', $more );
$new = static fn( array $more ): array => $more + [ 'client_id' => $ids['K-0001'], 'host' => 'field.example' ];

foreach( [ 'a scheme' => 'https://field.example', 'a port' => 'field.example:8080', 'a path' => 'field.example/path', 'one label' => 'localhost', 'an address of numbers' => '10.0.0.1', 'a blank inside' => 'field .example', 'a character that is no ASCII' => 'bücher.example',
	'an empty label' => 'field..example', 'a hyphen first' => '-field.example', 'a hyphen last' => 'field-.example', 'a line break at the end' => "field.example\n", 'two dots at the end' => 'field.example..', 'nothing' => '', 'a last label of digits' => 'field.123', 'an at sign' => 'a@field.example',
	'a label of 64 characters' => str_repeat( 'a', 64 ). '.example', 'a name of 254 characters' => csHost( 254 ) ] as $why => $host )
	check( "a host with $why is refused with 400 crm_sites_host", $send( [ 'host' => $host ] + $new( [] ) ) === '400 crm_sites_host' );

foreach( [ 'a number' => 12, 'a list' => [ 'field.example' ], 'null' => null, 'true' => true ] as $why => $host )
	check( "a host that is $why is refused with 400 crm_sites_host", $send( [ 'host' => $host ] + $new( [] ) ) === '400 crm_sites_host' );

foreach( [ 'a list' => [ 1 ], 'null' => null, 'true' => true, 'a text' => 'Ada' ] as $why => $client )
	check( "a client that is $why is refused with 400 crm_sites_client", $send( [ 'client_id' => $client ] + $new( [] ) ) === '400 crm_sites_client' );

check( 'a post without a host or without a client makes nothing: 400 crm_sites_host, 400 crm_sites_client', $send( [ 'client_id' => $ids['K-0001'] ] ) === '400 crm_sites_host' && $send( [ 'host' => 'field.example' ] ) === '400 crm_sites_client' );
check( 'a name of 253 characters is a host and one of 254 is none', $send( [ 'host' => csHost( 253 ) ] + $new( [] ) ) === '200 -' && csRows( $where )[count( $rows )]['host'] === csHost( 253 ) && strlen( csHost( 253 ) ) === 253 && strlen( csHost( 254 ) ) === 254 );
csBody( $where, $owner, $CS. 'delete', [ 'id' => (int) csRows( $where )[count( $rows )]['id'] ] );
check( 'a host in capitals with blanks at its ends and one dot is kept as a host in lower case without them', csBody( $where, $owner, $CS. 'save', $new( [ 'host' => " Field.EXAMPLE.\t" ] ) )['site']['host'] === 'field.example' );
$three = (int) csRows( $where )[count( $rows )]['id'];

foreach( [ 'planned', 'live', 'ended' ] as $state )
	check( "the state $state is kept", ( csBody( $where, $owner, $CS. 'save', [ 'id' => $three, 'state' => $state ] )['site']['state'] ?? '' ) === $state );

foreach( [ 'Live' => 'Live', 'another word' => 'running', 'nothing' => '', 'a number' => 1, 'a list' => [ 'live' ], 'null' => null ] as $why => $state )
	check( "the state $why is refused with 400 crm_sites_state", $send( [ 'id' => $three, 'state' => $state ] ) === '400 crm_sites_state' );

foreach( [ 'golive' => 'crm_sites_golive', 'domain_until' => 'crm_sites_until' ] as $field => $code ) {

	check( "$field: a day, a leap day and nothing are kept", ( csBody( $where, $owner, $CS. 'save', [ 'id' => $three, $field => '2028-02-29' ] )['site'][$field] ?? '' ) === '2028-02-29' && ( csBody( $where, $owner, $CS. 'save', [ 'id' => $three, $field => '' ] )['site'][$field] ?? '-' ) === '' );

	foreach( [ 'a day that is not there' => '2027-02-29', 'a month that is none' => '2027-13-01', 'no zero in front' => '2027-2-3', 'a time' => '2027-02-03T10:00', 'a day with a blank' => '2027-02-03 ', 'a text' => 'soon', 'a number' => 20270203, 'a list' => [ '2027-02-03' ], 'null' => null ] as $why => $day )
		check( "$field with $why is refused with 400 $code", $send( [ 'id' => $three, $field => $day ] ) === '400 '. $code );
}

check( 'a package of 120 characters is kept and one of 121 is refused with 400 crm_sites_package', ( csBody( $where, $owner, $CS. 'save', [ 'id' => $three, 'package' => str_repeat( 'ä', 120 ) ] )['site']['package'] ?? '' ) === str_repeat( 'ä', 120 )
	&& $send( [ 'id' => $three, 'package' => str_repeat( 'ä', 121 ) ] ) === '400 crm_sites_package' );
check( 'a package is one line: blanks at its ends go, a line break, a control character and a mark that turns the text round are refused', ( csBody( $where, $owner, $CS. 'save', [ 'id' => $three, 'package' => "  Care M \t" ] )['site']['package'] ?? '' ) === 'Care M'
	&& $send( [ 'id' => $three, 'package' => "Care\nM" ] ) === '400 crm_sites_package' && $send( [ 'id' => $three, 'package' => "Care\x00M" ] ) === '400 crm_sites_package' && $send( [ 'id' => $three, 'package' => "Care\u{202E}M" ] ) === '400 crm_sites_package'
	&& $send( [ 'id' => $three, 'package' => 5 ] ) === '400 crm_sites_package' && $send( [ 'id' => $three, 'package' => null ] ) === '400 crm_sites_package' );
check( 'a note of 2000 characters is kept and one of 2001 is refused with 400 crm_sites_note', ( csBody( $where, $owner, $CS. 'save', [ 'id' => $three, 'note' => str_repeat( 'ö', 2000 ) ] )['site']['note'] ?? '' ) === str_repeat( 'ö', 2000 )
	&& $send( [ 'id' => $three, 'note' => str_repeat( 'ö', 2001 ) ] ) === '400 crm_sites_note' );
check( 'a note has line breaks and tabs, and no other control character or mark that turns the text round', ( csBody( $where, $owner, $CS. 'save', [ 'id' => $three, 'note' => "a\r\nb\tc" ] )['site']['note'] ?? '' ) === "a\nb\tc" && $send( [ 'id' => $three, 'note' => "a\x07b" ] ) === '400 crm_sites_note'
	&& $send( [ 'id' => $three, 'note' => "a\u{2066}b" ] ) === '400 crm_sites_note' && $send( [ 'id' => $three, 'note' => [ 'a' ] ] ) === '400 crm_sites_note' );

$stored = csRows( $where );
check( 'a post with one field that is none saves none of the others: the host, the state and the note of the same post are not written, nor is a website made', $send( [ 'id' => $three, 'host' => 'saved.example', 'state' => 'ended', 'note' => "bad\x07" ] ) === '400 crm_sites_note' && csRows( $where ) === $stored
	&& $send( $new( [ 'host' => 'made.example', 'state' => 'live', 'golive' => 'soon' ] ) ) === '400 crm_sites_golive' && csRows( $where ) === $stored );
check( 'a field the package does not write is refused whole, the key and the times among them, and nothing is written', $send( [ 'id' => $three, 'status_key' => str_repeat( 'a', 64 ) ] ) === '400 crm_sites_format' && $send( [ 'id' => $three, 'key_set_at' => '2020-01-01T00:00:00Z' ] ) === '400 crm_sites_format'
	&& $send( [ 'id' => $three, 'created_at' => '2020-01-01T00:00:00Z', 'note' => 'x' ] ) === '400 crm_sites_format' && $send( [ 'id' => $three, 'unknown' => 'x' ] ) === '400 crm_sites_format' && csRows( $where ) === $stored );

foreach( [ 'an id of 0' => 0, 'a negative id' => -1, 'a text' => 'abc', 'a decimal' => '1.5', 'an id of eleven digits' => '12345678901', 'a list' => [ 1 ], 'a boolean' => true ] as $why => $id ) {
	check( "$why is no id: 400 crm_sites_id on a save, a delete and a key", $send( [ 'id' => $id, 'note' => 'x' ] ) === '400 crm_sites_id' && csAnswer( $where, $owner, $CS. 'delete', [ 'id' => $id ] ) === '400 crm_sites_id' && csAnswer( $where, $owner, $CS. 'key', [ 'id' => $id ] ) === '400 crm_sites_id' );
	check( "$why is no id of a client: 400 crm_sites_client on a save and on the websites of a client", $send( [ 'client_id' => $id, 'host' => 'id.example' ] ) === '400 crm_sites_client' && csAnswer( $where, $owner, $CS. 'client', [ 'client_id' => $id ] ) === '400 crm_sites_client' );
}

check( 'a post without an id deletes and keys nothing: 400 crm_sites_id, and the websites of no client are asked for', csAnswer( $where, $owner, $CS. 'delete', [] ) === '400 crm_sites_id' && csAnswer( $where, $owner, $CS. 'key', [] ) === '400 crm_sites_id'
	&& csAnswer( $where, $owner, $CS. 'client', [] ) === '400 crm_sites_client' && csAnswer( $where, $owner, $CS. 'save', 'text' ) === '400 crm_request' && csRows( $where ) === $stored );
check( 'a client that is not there is 404 crm_sites_client_unknown: on a save that makes, on a save that moves - the website stays where it is - and on the websites of a client', $send( $new( [ 'client_id' => 99999, 'host' => 'nobody.example' ] ) ) === '404 crm_sites_client_unknown'
	&& $send( [ 'id' => $three, 'client_id' => 99999 ] ) === '404 crm_sites_client_unknown' && csAnswer( $where, $owner, $CS. 'client', [ 'client_id' => 99999 ] ) === '404 crm_sites_client_unknown' && csRows( $where ) === $stored );
check( 'a website that is not there is 404 crm_sites_unknown, and a save that names it makes nothing', $send( [ 'id' => 99999, 'host' => 'nobody.example' ] ) === '404 crm_sites_unknown' && csRows( $where ) === $stored );
csQuiet( 'no warning or notice of PHP was raised by the posts that are refused' );

echo "\nThe host of another website\n";

csBody( $where, $owner, $CS. 'save', [ 'client_id' => $ids['K-0002'], 'host' => 'taken.example' ] );
$taken = (int) ( csRows( $where )[count( csRows( $where ) ) - 1]['id'] ?? 0 );
$bytes = csRows( $where );
foreach( [ 'the same' => 'taken.example', 'capitals' => 'TAKEN.Example', 'one dot at the end' => 'taken.example.', 'blanks' => "  taken.example\t", 'capitals and a dot' => 'Taken.EXAMPLE.' ] as $why => $host )
	check( "a website with the host written with $why is refused with 409 crm_sites_host_taken, and nothing is written", $send( [ 'client_id' => $ids['K-0001'], 'host' => $host ] ) === '409 crm_sites_host_taken' && csRows( $where ) === $bytes );
check( 'a website cannot be given the host of another, however it is written', $send( [ 'id' => $three, 'host' => 'TAKEN.example.' ] ) === '409 crm_sites_host_taken' && csRows( $where ) === $bytes );
check( 'a website keeps its own host when it is sent with the host it has, in other letters too, and the other fields change', csAnswer( $where, $owner, $CS. 'save', [ 'id' => $taken, 'host' => 'Taken.Example', 'note' => 'same' ] ) === '200 -' && ( csRows( $where )[array_search( $taken, array_column( csRows( $where ), 'id' ) )]['host'] ?? '' ) === 'taken.example' );
csBody( $where, $owner, $CS. 'delete', [ 'id' => $taken ] );
check( 'a host is free to be taken when its website is deleted', $send( [ 'client_id' => $ids['K-0001'], 'host' => 'TAKEN.example' ] ) === '200 -' );
csBody( $where, $owner, $CS. 'delete', [ 'id' => (int) csRows( $where )[count( csRows( $where ) ) - 1]['id'] ] );
check( 'the unique index keeps two rows of one host out of the table whatever way they are written', ( static function() use ( $where ): bool {
	try {
		csExec( $where, 'INSERT INTO sites ( client_id, host, state, created_at, updated_at ) VALUES ( 1, \'field.example\', \'planned\', \'x\', \'x\' )' );
	}
	catch( \PDOException $e ) {
		return true;
	}

	return false;
} )() === true );
ninoWarnings();

echo "\nThe directory that is full\n";

[ $where2, $s2 ] = csWorld( 'full' );
$ids2 = csClients( $where2, $s2['admin@example.org'], 2 );
$owner2 = $s2['sites@example.org'];
$long = [];
for( $i = 1; $i <= 50; $i++ ) {
	$long[$i] = csHost( 200 );
	$long[$i] = substr( $long[$i], 0, 190 ). sprintf( '%03d', $i ). '.de';
}
$made = 0;
foreach( $long as $host )
	$made += csAnswer( $where2, $owner2, $CS. 'save', [ 'client_id' => $ids2['K-0001'], 'host' => $host ] ) === '200 -' ? 1 : 0;
$all = csRows( $where2 );
check( 'the directory holds 50 websites', $made === 50 && count( $all ) === 50 && \Nino\Modules\CrmSites::LIMIT === 50 );
check( 'the 51st is refused with 409 crm_sites_full, and nothing is written', csAnswer( $where2, $owner2, $CS. 'save', [ 'client_id' => $ids2['K-0002'], 'host' => 'fifty-one.example' ] ) === '409 crm_sites_full' && csRows( $where2 ) === $all );
check( 'a website of the full directory is changed and moved all the same', csAnswer( $where2, $owner2, $CS. 'save', [ 'id' => (int) $all[0]['id'], 'client_id' => $ids2['K-0002'], 'note' => 'still works' ] ) === '200 -' );
check( 'the list has all 50 and the limit', count( csBody( $where2, $s2['crm@example.org'], $CS. 'list' )['sites'] ?? [] ) === 50 );
$part = csBody( $where2, $s2['admin@example.org'], 'crm-clients/get', [ 'id' => (string) $ids2['K-0001'] ] )['client']['packages']['crm-sites'] ?? [];
check( 'the card of a client with 49 websites of long hosts has the part of the package within the limit of a part: the count is whole, the list holds what fits and says there is more', ( $part['count'] ?? 0 ) === 49 && ( $part['more'] ?? null ) === true && count( $part['sites'] ?? [] ) > 0 && count( $part['sites'] ?? [] ) < 49
	&& strlen( serialize( $part ) ) <= \Nino\Modules\Crm\Clients::PART_BYTES && ninoWarnings() === [] );
csBody( $where2, $owner2, $CS. 'delete', [ 'id' => (int) $all[1]['id'] ] );
check( 'a website is made where one was deleted', csAnswer( $where2, $owner2, $CS. 'save', [ 'client_id' => $ids2['K-0002'], 'host' => 'fifty-one.example' ] ) === '200 -' && csAnswer( $where2, $owner2, $CS. 'save', [ 'client_id' => $ids2['K-0002'], 'host' => 'fifty-two.example' ] ) === '409 crm_sites_full' );
csQuiet( 'no warning or notice of PHP was raised by the full directory' );

echo "\nWho may do what\n";

$beforeRows = csRows( $where );
$one = (int) $beforeRows[0]['id'];
$writes = [ [ 'save', [ 'id' => $one, 'note' => 'by a reader' ] ], [ 'delete', [ 'id' => $one ] ], [ 'key', [ 'id' => $one ] ] ];
$reads = [ [ 'list', [] ], [ 'client', [ 'client_id' => $ids['K-0001'] ] ] ];

foreach( [ 'a visitor' => [ null, '401 session' ], 'an account with no permission' => [ $s['plain@example.org'], '403 not_allowed' ], 'an account with the permission of the panel alone' => [ $s['panel@example.org'], '403 not_allowed' ] ] as $who => [ $session, $expected ] ) {

	$got = [];
	foreach( array_merge( $reads, $writes ) as [ $action, $data ] )
		$got[$action] = csAnswer( $where, $session, $CS. $action, $data );

	check( "$who is refused every action: $expected", array_unique( array_values( $got ) ) === [ $expected ] );
}

check( 'an account with the permission of the CRM and none of the panel reads: the list and the websites of a client', csAnswer( $where, $reader, $CS. 'list' ) === '200 -' && csAnswer( $where, $reader, $CS. 'client', [ 'client_id' => $ids['K-0001'] ] ) === '200 -' );
$got = [];
foreach( $writes as [ $action, $data ] )
	$got[$action] = csAnswer( $where, $reader, $CS. $action, $data );
check( 'an account with the permission of the CRM and none of the panel is refused to save, delete and make a key: 403 not_allowed - before the post is read, so a post that is none is refused the same - and nothing is written', array_unique( array_values( $got ) ) === [ '403 not_allowed' ]
	&& csAnswer( $where, $reader, $CS. 'save', [ 'host' => 'a' ] ) === '403 not_allowed' && csAnswer( $where, $reader, $CS. 'delete', [] ) === '403 not_allowed' && csAnswer( $where, $reader, $CS. 'key', [ 'id' => 'junk' ] ) === '403 not_allowed' && csRows( $where ) === $beforeRows );
check( 'an account with both permissions writes: save, key and delete', csAnswer( $where, $owner, $CS. 'save', [ 'id' => $one, 'note' => 'by the owner' ] ) === '200 -' && csAnswer( $where, $owner, $CS. 'key', [ 'id' => $one ] ) === '200 -' );
check( 'an account with the permission of everything writes', csAnswer( $where, $admin, $CS. 'save', [ 'id' => $one, 'note' => 'by the admin' ] ) === '200 -' );

$beforeRows = csRows( $where );
foreach( [ 'a token that is none' => 'nonsense', 'no token' => '' ] as $why => $token ) {

	$got = [];
	foreach( array_merge( $reads, $writes ) as [ $action, $data ] )
		$got[$action] = csAnswer( $where, $owner, $CS. $action, $data, [ 'token' => $token ] );

	check( "$why: every action is refused with 403 csrf, and nothing is written", array_unique( array_values( $got ) ) === [ '403 csrf' ] && csRows( $where ) === $beforeRows );
}

check( 'the permission of the panel is not the permission of the CRM: an account that holds the first alone is not a reader', csAnswer( $where, $s['panel@example.org'], 'crm/overview' ) === '403 not_allowed' );
csQuiet( 'no warning or notice of PHP was raised by the refusals' );

echo "\nThe key\n";

[ $where3, $s3 ] = csWorld( 'key' );
$ids3 = csClients( $where3, $s3['admin@example.org'] );
$admin3 = $s3['admin@example.org'];
$owner3 = $s3['sites@example.org'];
$reader3 = $s3['crm@example.org'];
$site = (int) ( csBody( $where3, $owner3, $CS. 'save', [ 'client_id' => $ids3['K-0001'], 'host' => 'key.example', 'state' => 'live' ] )['site']['id'] ?? 0 );
$other = (int) ( csBody( $where3, $owner3, $CS. 'save', [ 'client_id' => $ids3['K-0002'], 'host' => 'other.example' ] )['site']['id'] ?? 0 );

[ $status, $body ] = csPost( $where3, $owner3, $CS. 'key', [ 'id' => $site ] );
$key = (string) ( $body['key'] ?? '' );
check( 'the key is 64 hexadecimal characters, told with the website and the second it was made - and nothing else', $status === 200 && preg_match( '/^[0-9a-f]{64}$/D', $key ) === 1 && array_keys( $body ) === [ 'id', 'key', 'key_set_at' ] && $body['id'] === $site && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', (string) $body['key_set_at'] ) === 1 );
check( 'the database holds the key of that website and of no other', csKey( $where3, $site ) === $key && csKey( $where3, $other ) === '' );

$answers = [
	'the list' => csPost( $where3, $reader3, $CS. 'list' ),
	'the list, of the account that writes' => csPost( $where3, $owner3, $CS. 'list' ),
	'the websites of a client' => csPost( $where3, $reader3, $CS. 'client', [ 'client_id' => $ids3['K-0001'] ] ),
	'a save' => csPost( $where3, $owner3, $CS. 'save', [ 'id' => $site, 'note' => 'after the key' ] ),
	'the card of the client' => csPost( $where3, $admin3, 'crm-clients/get', [ 'id' => (string) $ids3['K-0001'] ] ),
	'the list of the clients' => csPost( $where3, $admin3, 'crm-clients/list' ),
	'the overview' => csPost( $where3, $admin3, 'crm/overview' ),
	'the preview of the deletion of the client' => csPost( $where3, $admin3, 'crm-clients/delete-preview', [ 'id' => (string) $ids3['K-0001'] ] ),
	'the deletion that is held' => csPost( $where3, $admin3, 'crm-clients/delete', [ 'id' => (string) $ids3['K-0001'], 'confirm' => 'K-0001' ] ),
	'a post that makes no key' => csPost( $where3, $reader3, $CS. 'key', [ 'id' => $site ] ),
	'a delete that is refused' => csPost( $where3, $reader3, $CS. 'delete', [ 'id' => $site ] ),
	'a save that is refused for a field' => csPost( $where3, $owner3, $CS. 'save', [ 'id' => $site, 'status_key' => $key ] ),
	'the status of the CRM' => csPost( $where3, $admin3, 'crm/status' ),
	'the logbook' => csPost( $where3, $admin3, 'crm-logbook/list' ),
];

foreach( $answers as $what => [ $status, $body ] )
	check( "$what does not carry the key: no byte of it in the answer, and not the word of the column", str_contains( (string) json_encode( $body ), $key ) === false && str_contains( (string) json_encode( $body ), 'status_key' ) === false && $status > 0 );

$page = csGet( $where3, '/crm', $admin3 );
check( 'the page of the CRM, with its data and its words, does not carry the key', $page[0] === 200 && str_contains( (string) $page[1], $key ) === false && str_contains( (string) $page[1], 'status_key' ) === false );
$listed = array_column( $answers['the list'][1]['sites'] ?? [], null, 'id' );
check( 'the list says for each website whether it has a key and since when: the one that has one, the one that has none', ( $listed[$site]['key_set'] ?? null ) === true && preg_match( '/^\d{4}-\d{2}-\d{2}T/', (string) ( $listed[$site]['key_set_at'] ?? '' ) ) === 1 && ( $listed[$other]['key_set'] ?? null ) === false && ( $listed[$other]['key_set_at'] ?? '-' ) === '' );
check( 'no file of the project holds the key but the database of the CRM: not the configuration, the log of the activity, the session or a cache', csFound( $where3, $key ) === [] );
check( 'the files of the project that are read through base64 are searched too: the log of the activity holds the line of the key, which names the website and not the key', ( static function() use ( $where3, $site ): bool {
	foreach( csFoundIn( $where3, 'Made the key of website '. $site ) as $path )
		if( str_contains( $path, '.logs' ) === true )
			return true;

	return false;
} )() === true );

[ $status, $second ] = csPost( $where3, $owner3, $CS. 'key', [ 'id' => $site ] );
check( 'a second key is another one, told in its own answer, and it replaces the first in the database', $status === 200 && preg_match( '/^[0-9a-f]{64}$/D', (string) ( $second['key'] ?? '' ) ) === 1 && $second['key'] !== $key && csKey( $where3, $site ) === $second['key'] );
check( 'a key made for one website is not made for another: the other has none, and its list entry says so', csKey( $where3, $other ) === '' );
check( 'no file of the project holds the second key either', csFound( $where3, (string) $second['key'] ) === [] );
check( 'an account that may only read is given no key: the key stays what it was', csAnswer( $where3, $reader3, $CS. 'key', [ 'id' => $site ] ) === '403 not_allowed' && csKey( $where3, $site ) === $second['key'] );
csQuiet( 'no warning or notice of PHP was raised by the keys' );

echo "\nA live website holds its client\n";

$preview = csBody( $where3, $admin3, 'crm-clients/delete-preview', [ 'id' => (string) $ids3['K-0001'] ] )['preview'] ?? [];
$hold = array_values( array_filter( (array) ( $preview['features'] ?? [] ), static fn( array $one ): bool => ( $one['key'] ?? '' ) === 'crm-sites' ) )[0] ?? [];
check( 'the preview of the deletion of a client with a live website holds it: the hold of the package blocks, counts the live websites and has the sentence and the label of the surface', ( $hold['blocks'] ?? null ) === true && ( $hold['count'] ?? 0 ) === 1 && ( $hold['label'] ?? '' ) !== '' && ( $hold['why'] ?? '' ) !== ''
	&& ( $preview['counts']['sites'] ?? -1 ) === 1 );
[ $status, $body ] = csPost( $where3, $admin3, 'crm-clients/delete', [ 'id' => (string) $ids3['K-0001'], 'confirm' => 'K-0001' ] );
check( 'a client with a live website is not deleted: 409 crm_clients_delete_held, the client and its website are there', $status === 409 && ( $body['code'] ?? '' ) === 'crm_clients_delete_held' && array_column( csRows( $where3 ), 'host' ) === [ 'key.example', 'other.example' ]
	&& ( csBody( $where3, $admin3, 'crm-clients/get', [ 'id' => (string) $ids3['K-0001'] ] )['client']['number'] ?? '' ) === 'K-0001' );
check( 'a client with a website that is planned is not held: the hold is a live website and no other', ( static function() use ( $where3, $admin3, $ids3 ): bool {
	$p = csBody( $where3, $admin3, 'crm-clients/delete-preview', [ 'id' => (string) $ids3['K-0002'] ] )['preview'] ?? [];

	return array_filter( (array) ( $p['features'] ?? [] ), static fn( array $one ): bool => ( $one['key'] ?? '' ) === 'crm-sites' ) === [] && ( $p['counts']['sites'] ?? -1 ) === 1;
} )() === true );

foreach( [ 'planned', 'ended' ] as $state ) {

	csBody( $where3, $owner3, $CS. 'save', [ 'id' => $site, 'state' => $state ] );
	$p = csBody( $where3, $admin3, 'crm-clients/delete-preview', [ 'id' => (string) $ids3['K-0001'] ] )['preview'] ?? [];
	check( "a website that is $state does not hold its client: the preview has no hold of the package", array_filter( (array) ( $p['features'] ?? [] ), static fn( array $one ): bool => ( $one['key'] ?? '' ) === 'crm-sites' ) === [] );
}

csBody( $where3, $owner3, $CS. 'save', [ 'id' => $site, 'state' => 'live' ] );
check( 'the hold is asked of the state at the time: a website that is made live holds the client', csAnswer( $where3, $admin3, 'crm-clients/delete', [ 'id' => (string) $ids3['K-0001'], 'confirm' => 'K-0001' ] ) === '409 crm_clients_delete_held' );
check( 'a live website of the client goes when it is deleted: the client is not held then', csAnswer( $where3, $owner3, $CS. 'delete', [ 'id' => $site ] ) === '200 -' && ( static function() use ( $where3, $admin3, $ids3 ): bool {
	$p = csBody( $where3, $admin3, 'crm-clients/delete-preview', [ 'id' => (string) $ids3['K-0001'] ] )['preview'] ?? [];

	return array_filter( (array) ( $p['features'] ?? [] ), static fn( array $one ): bool => ( $one['key'] ?? '' ) === 'crm-sites' ) === [];
} )() === true );

echo "\nThe websites go with their client\n";

$a3 = csRequest( $where3 );
foreach( [ 'planned', 'ended' ] as $at => $state )
	csBody( $where3, $owner3, $CS. 'save', [ 'client_id' => $ids3['K-0003'], 'host' => "go-$state.example", 'state' => $state ] );
$preview = csBody( $where3, $admin3, 'crm-clients/delete-preview', [ 'id' => (string) $ids3['K-0003'] ] )['preview'] ?? [];
check( 'the preview counts the websites that go with the client', ( $preview['counts']['sites'] ?? -1 ) === 2 );
check( 'an account with the permission of the CRM and none of the panel does not delete the client: the websites are data of the panel, and nothing is deleted', csAnswer( $where3, $reader3, 'crm-clients/delete', [ 'id' => (string) $ids3['K-0003'], 'confirm' => 'K-0003' ] ) === '403 crm_clients_delete_perm'
	&& count( csRows( $where3 ) ) === 3 && ( csBody( $where3, $admin3, 'crm-clients/get', [ 'id' => (string) $ids3['K-0003'] ] )['client']['number'] ?? '' ) === 'K-0003' );
[ $status, $body ] = csPost( $where3, $admin3, 'crm-clients/delete', [ 'id' => (string) $ids3['K-0003'], 'confirm' => 'K-0003' ] );
check( 'the client is deleted and its planned and ended websites go with it, counted in the answer; the websites of the others stay', $status === 200 && ( $body['counts']['sites'] ?? -1 ) === 2 && array_column( csRows( $where3 ), 'host' ) === [ 'other.example' ] );

$a3 = csRequest( $where3 );
$client = \Nino\Modules\Crm\Clients::get( $a3, $ids3['K-0002'] );
check( 'the rows of the step meet a website that is live under the write lock: the exception goes through the transaction, which takes the rows of the client back - the answer to a hold that came too late', ( static function() use ( $where3, $owner3, $ids3, $client ): bool {
	csBody( $where3, $owner3, 'crm-sites/save', [ 'id' => (int) csRows( $where3 )[0]['id'], 'state' => 'live' ] );
	$b = csRequest( $where3 );
	$thrown = false;

	try {
		\Nino\Modules\Crm\Db::transaction( $b, static function( \PDO $pdo ) use ( &$b, $client ): void {
			\Nino\Modules\CrmSites\Erasure::rows( $b, \Nino\Modules\Crm\Db::runner( $pdo ), $client );
		} );
	}
	catch( \RuntimeException $e ) {
		$thrown = true;
	}

	\Nino\Modules\Crm\Db::close( $b );

	return $thrown === true && count( csRows( $where3 ) ) === 1;
} )() === true );
csQuiet( 'no warning or notice of PHP was raised by the deletions' );

echo "\nThe test phase\n";

[ $where4, $s4 ] = csWorld( 'wipe' );
// The word the test phase asks for, as the text file of the core has it in the language of the accounts of the suite
$wipeWord = (string) ( ( include $catalogue. '/Crm/text/de_DE.php' )['[[/_admin/crm/wipe/word]]'] ?? '' );
$ids4 = csClients( $where4, $s4['admin@example.org'] );
$owner4 = $s4['sites@example.org'];
foreach( [ 'K-0001' => 'live', 'K-0002' => 'planned', 'K-0003' => 'ended' ] as $number => $state )
	csBody( $where4, $owner4, $CS. 'save', [ 'client_id' => $ids4[$number], 'host' => 'wipe-'. strtolower( $state ). '.example', 'state' => $state ] );
$kept = csRows( $where4 );

check( 'an account with the permission of the CRM and none of the panel does not empty the test phase: nothing is deleted', csAnswer( $where4, $s4['crm@example.org'], 'crm/wipe', [ 'confirm' => $wipeWord ] ) === '403 crm_wipe_perm' && csRows( $where4 ) === $kept );
csExec( $where4, 'INSERT INTO settings ( key, value ) VALUES ( \'wiping.run\', \'{}\' )' );
check( 'while a run of the test phase is open no website is made or changed and no key is made: 409 crm_wipe_unfinished, and nothing is written', csAnswer( $where4, $owner4, $CS. 'save', [ 'client_id' => $ids4['K-0001'], 'host' => 'wiping.example' ] ) === '409 crm_wipe_unfinished'
	&& csAnswer( $where4, $owner4, $CS. 'save', [ 'id' => (int) $kept[0]['id'], 'note' => 'wiping' ] ) === '409 crm_wipe_unfinished' && csAnswer( $where4, $owner4, $CS. 'key', [ 'id' => (int) $kept[0]['id'] ] ) === '409 crm_wipe_unfinished' && csRows( $where4 ) === $kept );
csExec( $where4, 'DELETE FROM settings WHERE key = \'wiping.run\'' );
[ $status, $body ] = csPost( $where4, $s4['admin@example.org'], 'crm/wipe', [ 'confirm' => $wipeWord ] );
check( 'the test phase deletes every website, the live one too, and counts them in the answer', trim( $wipeWord ) !== '' && $status === 200 && ( $body['sites'] ?? -1 ) === 3 && csRows( $where4 ) === [] && ( csBody( $where4, $s4['admin@example.org'], 'crm-clients/list' )['clients'] ?? [ 1 ] ) === [] );
check( 'a run after that finds none: the count is 0', ( csBody( $where4, $s4['admin@example.org'], 'crm/wipe', [ 'confirm' => $wipeWord ] )['sites'] ?? -1 ) === 0 );
csQuiet( 'no warning or notice of PHP was raised by the test phase' );

echo "\nThe card and the list of the clients\n";

[ $where5, $s5 ] = csWorld( 'card' );
$ids5 = csClients( $where5, $s5['admin@example.org'] );
$admin5 = $s5['admin@example.org'];
$owner5 = $s5['sites@example.org'];
csBody( $where5, $owner5, $CS. 'save', [ 'client_id' => $ids5['K-0001'], 'host' => 'b.example', 'state' => 'live', 'package' => 'Care', 'note' => 'private note', 'golive' => '2027-01-01', 'domain_until' => '2028-01-01' ] );
csBody( $where5, $owner5, $CS. 'save', [ 'client_id' => $ids5['K-0001'], 'host' => 'a.example', 'state' => 'ended' ] );
csBody( $where5, $owner5, $CS. 'save', [ 'client_id' => $ids5['K-0002'], 'host' => 'c.example', 'state' => 'live' ] );
$card = csBody( $where5, $admin5, 'crm-clients/get', [ 'id' => (string) $ids5['K-0001'] ] )['client']['packages']['crm-sites'] ?? [];
check( 'the card has the count, the live ones, the websites by host with the fields a card shows - no note, no package, no key - and no more', ( $card['count'] ?? 0 ) === 2 && ( $card['live'] ?? 0 ) === 1 && ( $card['more'] ?? null ) === false && array_column( $card['sites'] ?? [], 'host' ) === [ 'a.example', 'b.example' ]
	&& array_keys( $card['sites'][1] ?? [] ) === [ 'id', 'host', 'state', 'golive', 'domain_until', 'key_set_at' ] && ( $card['sites'][1]['golive'] ?? '' ) === '2027-01-01' && str_contains( (string) json_encode( $card ), 'private note' ) === false );
check( 'the card of a client with none has the count 0 and no website', ( csBody( $where5, $admin5, 'crm-clients/get', [ 'id' => (string) $ids5['K-0003'] ] )['client']['packages']['crm-sites'] ?? [] ) === [ 'count' => 0, 'live' => 0, 'sites' => [], 'more' => false ] );
$clients = csBody( $where5, $admin5, 'crm-clients/list' )['clients'] ?? [];
$counts = [];
foreach( $clients as $client )
	$counts[$client['number']] = $client['packages']['crm-sites'] ?? null;
check( 'the list of the clients has the count and the live ones of every client, none of them a website', $counts === [ 'K-0001' => [ 'count' => 2, 'live' => 1 ], 'K-0002' => [ 'count' => 1, 'live' => 1 ], 'K-0003' => [ 'count' => 0, 'live' => 0 ] ] );
csQuiet( 'no warning or notice of PHP was raised by the card and the list' );

echo "\nThe domains that run out\n";

[ $where6, $s6 ] = csWorld( 'overview' );
$ids6 = csClients( $where6, $s6['admin@example.org'] );
$admin6 = $s6['admin@example.org'];
$owner6 = $s6['sites@example.org'];
$needs = static fn(): array => array_values( array_filter( csBody( $where6, $admin6, 'crm/overview' )['needs'] ?? [], static fn( array $need ): bool => ( $need['package'] ?? '' ) === 'crm-sites' ) );
check( 'with no website the overview has no need of the package', $needs() === [] );
$day = static fn( int $days ): string => \Nino\Modules\CrmSites\Clock::after( CS_DAY, $days );
check( 'the clock of the package is the day of the suite, and a day is counted over the end of the year and of a leap year', \Nino\Modules\CrmSites\Clock::today() === CS_DAY && $day( 30 ) === '2028-01-19' && $day( 31 ) === '2028-01-20' && $day( -20 ) === '2027-11-30' && \Nino\Modules\CrmSites\Clock::after( '2028-02-28', 1 ) === '2028-02-29'
	&& \Nino\Modules\CrmSites\Clock::between( CS_DAY, '2028-01-19' ) === 30 && \Nino\Modules\CrmSites\Clock::between( CS_DAY, '2027-12-01' ) === -19 && \Nino\Modules\CrmSites\Clock::between( CS_DAY, CS_DAY ) === 0 );
foreach( [ [ 'in-30', 30, 'live' ], [ 'in-31', 31, 'live' ], [ 'today', 0, 'planned' ], [ 'gone', -400, 'live' ], [ 'ended-gone', -5, 'ended' ], [ 'ended-soon', 3, 'ended' ], [ 'in-10', 10, 'planned' ] ] as [ $name, $offset, $state ] )
	csBody( $where6, $owner6, $CS. 'save', [ 'client_id' => $ids6['K-0001'], 'host' => $name. '.example', 'state' => $state, 'domain_until' => $day( $offset ) ] );
csBody( $where6, $owner6, $CS. 'save', [ 'client_id' => $ids6['K-0002'], 'host' => 'no-date.example', 'state' => 'live' ] );
$need = $needs()[0] ?? [];
check( 'the domains that are paid until a day in the next 30 days or that ran out are one need, the earliest first: today, a day in ten days, in thirty - and the one of 400 days ago first of all', ( $need['kind'] ?? '' ) === 'domains' && ( $need['count'] ?? 0 ) === 4
	&& array_column( $need['items'] ?? [], 'host' ) === [ 'gone.example', 'today.example', 'in-10.example', 'in-30.example' ] && array_column( $need['items'] ?? [], 'left' ) === [ -400, 0, 10, 30 ] && ( $need['days'] ?? 0 ) === 30 );
check( 'the domain in 31 days, the ended ones - past or to come - and the website with no day are not in it, and no need is made of them', count( $needs() ) === 1 && array_filter( $need['items'] ?? [], static fn( array $item ): bool => in_array( $item['host'], [ 'in-31.example', 'ended-gone.example', 'ended-soon.example', 'no-date.example' ], true ) ) === [] );
check( 'an item of the need is the website, its client and its day: id, host, client_id, client_title, until, left - no key, no note', array_keys( $need['items'][1] ?? [] ) === [ 'id', 'host', 'client_id', 'client_title', 'until', 'left' ] && ( $need['items'][1]['client_title'] ?? '' ) === 'Ada Example' && ( $need['items'][1]['until'] ?? '' ) === CS_DAY );
check( 'the overview makes no task of a domain: the tasks of the CRM are none, and nothing but the need was entered', ( static function() use ( $where6 ): bool {
	$b = csRequest( $where6 );
	$tasks = (int) ( \Nino\Modules\Crm\Db::row( $b, 'SELECT COUNT(*) AS n FROM tasks' )['n'] ?? -1 );
	\Nino\Modules\Crm\Db::close( $b );

	return $tasks === 0;
} )() === true );
csBody( $where6, $owner6, $CS. 'save', [ 'id' => (int) $need['items'][0]['id'], 'state' => 'ended' ] );
check( 'a website that is ended leaves the need', array_column( $needs()[0]['items'] ?? [], 'host' ) === [ 'today.example', 'in-10.example', 'in-30.example' ] );
for( $i = 1; $i <= 12; $i++ )
	csBody( $where6, $owner6, $CS. 'save', [ 'client_id' => $ids6['K-0003'], 'host' => "many-$i.example", 'domain_until' => $day( -$i ) ] );
$need = $needs()[0] ?? [];
check( 'the need lists the first ten and counts all', ( $need['count'] ?? 0 ) === 15 && count( $need['items'] ?? [] ) === 10 && ( $need['items'][0]['left'] ?? 0 ) === -12 && ( $need['items'][9]['left'] ?? 0 ) === -3 );
csQuiet( 'no warning or notice of PHP was raised by the overview' );

echo "\nThe data and the words of the page\n";

$page = csGet( $where5, '/crm', $s5['sites@example.org'] );
$page5 = (string) $page[1];
$block = preg_match( '~<script type="application/json" id="crm-data">(.*?)</script>~s', (string) $page[1], $found ) === 1 ? (array) json_decode( $found[1], true ) : [];
check( 'the page of the account that writes carries the data of the package under its key: write and the limit, and nothing of a client or a website', $page[0] === 200 && ( $block['packages']['crm-sites'] ?? [] ) === [ 'write' => true, 'limit' => 50 ] );
$page = csGet( $where5, '/crm', $s5['crm@example.org'] );
$block = preg_match( '~<script type="application/json" id="crm-data">(.*?)</script>~s', (string) $page[1], $found ) === 1 ? (array) json_decode( $found[1], true ) : [];
check( 'the page of an account that only reads has write false, and the words of the package in its language', ( $block['packages']['crm-sites'] ?? [] ) === [ 'write' => false, 'limit' => 50 ] && ( $block['texts']['sites.hold-label'] ?? '' ) !== '' && ( $block['texts']['error.crm_sites_host'] ?? '' ) !== '' );
check( 'the page of a visitor has none of it', str_contains( (string) csGet( $where5, '/crm', null )[1], 'crm-sites' ) === false );
$entered = csRequest( $where5, $s5['sites@example.org'] );
$scripts = array_values( array_filter( \Nino\Modules\Crm\Surface\Scripts::entries( $entered ), static fn( array $one ): bool => $one['package'] === 'crm-sites' ) );
check( 'the style sheet and the script of the package are on the list of the page, the style first, each of the package and in its folder, and none was refused', array_column( $scripts, 'name' ) === [ 'crm-sites.css', 'crm-sites.js' ] && \Nino\Modules\Crm\Surface\Scripts::refused( $entered ) === []
	&& array_filter( $scripts, static fn( array $one ): bool => str_starts_with( (string) realpath( $one['file'] ), (string) realpath( $one['folder'] ) ) === false ) === [] );
check( 'the page of the account that writes names both files, the style and the script, among what it loads', ( static function() use ( $page5 ): bool {
	return preg_match( '~<link[^>]+crm-sites\.css~', $page5 ) === 1 && preg_match( '~<script[^>]+crm-sites\.js~', $page5 ) === 1;
} )() === true );

$texts = [ 'de_DE' => (array) include $source. '/Surface/text/de_DE.php', 'en_US' => (array) include $source. '/Surface/text/en_US.php' ];
check( 'the words of the surface are the same keys in both languages, none empty', array_keys( $texts['de_DE'] ) === array_keys( $texts['en_US'] ) && array_filter( array_merge( $texts['de_DE'], $texts['en_US'] ), static fn( mixed $word ): bool => is_string( $word ) === false || $word === '' ) === [] );
$codes = array_filter( array_keys( (array) ( $GLOBALS['csCodes'] ?? [] ) ), static fn( string $code ): bool => str_starts_with( $code, 'crm_sites_' ) === true );
check( 'every code of the package that the suite saw has its sentence on the surface in both languages: the codes are the ones the actions can answer', count( $codes ) === 13 && array_filter( $codes, static fn( string $code ): bool => isset( $texts['de_DE']['error.'. $code], $texts['en_US']['error.'. $code] ) === false ) === [] );
check( 'the sentences that hold %s say it in both languages: the length of a package and of a note, and the most websites', ( static function() use ( $texts ): bool {
	foreach( [ 'error.crm_sites_package', 'error.crm_sites_note', 'error.crm_sites_full' ] as $key )
		foreach( $texts as $words )
			if( substr_count( $words[$key], '%s' ) !== 1 )
				return false;

	return true;
} )() === true );

echo "\nTwo processes at once\n";

// The websites and the clients of the project are one database for every process: what the processes do to each other is the order the write lock gives them, and each answer is true of the order it was given in
[ $where8, $s8 ] = csWorld( 'race' );
$admin8 = $s8['admin@example.org'];
$owner8 = $s8['sites@example.org'];
$ids8 = csClients( $where8, $admin8, 1 );
$full = true;
$cap = [];

for( $round = 1; $round <= 3; $round++ ) {

	csExec( $where8, 'DELETE FROM sites' );

	for( $i = 1; $i <= 40; $i++ )
		csExec( $where8, 'INSERT INTO sites ( client_id, host, state, created_at, updated_at ) VALUES ( :client, :host, \'planned\', \'x\', \'x\' )', [ 'client' => $ids8['K-0001'], 'host' => "filler-$i.example" ] );

	// Six processes of five saves each ask for the ten places that are left: ten are made, the others are told the directory is full, and no more than 50 rows are there
	$jobs = [];

	for( $w = 1; $w <= 6; $w++ )
		$jobs[] = [ $owner8, array_map( static fn( int $i ): array => [ 'crm-sites/save', [ 'client_id' => $ids8['K-0001'], 'host' => "race-$round-$w-$i.example" ] ], range( 1, 5 ) ) ];

	$answers = array_merge( ...array_values( csRace( $features, $where8, $jobs ) ) );
	$counted = array_count_values( $answers );
	ksort( $counted );
	$cap[$round] = [ $counted, count( csRows( $where8 ) ) ];
	$full = $full && $cap[$round] === [ [ '200 -' => 10, '409 crm_sites_full' => 20 ], 50 ];
}

check( 'six processes that ask for ten places that are left get ten and are told the directory is full for the others: 50 rows, in each of three rounds', $full === true );

// The place that is left is asked for by two processes, and the first holds the write lock between its count and its insert: the second is made to wait for the lock, and what it counts after is the first one's row. A count that is made
// before the lock is asked for says 49 to the second as well, and the directory has 51. The suite lets the first go when the second has been idle - no CPU used, in the wait for the lock - for a tenth of a second, which is
// where a process is that waits for a lock; what each is told does not depend on when that is, only a count made outside of the lock does
$held = [];

for( $round = 1; $round <= 3; $round++ ) {

	csExec( $where8, 'DELETE FROM sites' );

	for( $i = 1; $i <= 49; $i++ )
		csExec( $where8, 'INSERT INTO sites ( client_id, host, state, created_at, updated_at ) VALUES ( :client, :host, \'planned\', \'x\', \'x\' )', [ 'client' => $ids8['K-0001'], 'host' => "held-$i.example" ] );

	$answers = csRace( $features, $where8, [
		[ $owner8, [ [ 'crm-sites/save', [ 'client_id' => $ids8['K-0001'], 'host' => "first-$round.example" ] ] ], [ 'hold' => true ] ],
		[ $owner8, [ [ 'crm-sites/save', [ 'client_id' => $ids8['K-0001'], 'host' => "second-$round.example" ] ] ], [ 'afterHeld' => true ] ],
	], static function( string $signals, array $pids ): void {

		$until = microtime( true ) + 60;

		while( is_file( $signals. '/held' ) === false && microtime( true ) < $until )
			usleep( 500 );

		while( glob( $signals. '/started-*' ) === [] && microtime( true ) < $until )
			usleep( 500 );

		// The second process: asleep, and no tick of CPU in a tenth of a second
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
	} );

	$held[$round] = [ $answers[0], $answers[1], count( csRows( $where8 ) ) ];
}

check( 'the 50th website is made by the process that holds the lock and the process that waits for it is told the directory is full: 50 rows, in each of three rounds', array_filter( $held, static fn( array $one ): bool => $one !== [ [ '200 -' ], [ '409 crm_sites_full' ], 50 ] ) === [] );

// A client is deleted while websites are made for it: for each of two hundred clients one process makes a website and another deletes the client. The save comes before the deletion - and the website goes with the client - or after it - and the
// client is not there. Nothing else is an answer: no 500, no website that names a client that is gone, no client the deletion left standing
$many = [];

for( $i = 1; $i <= 200; $i++ ) {
	$made = csBody( $where8, $admin8, 'crm-clients/save', [ 'name' => "Race $i" ] );
	$many[] = [ (int) ( $made['client']['id'] ?? 0 ), (string) ( $made['client']['number'] ?? '' ) ];
}

// Five blocks of forty clients: the websites a block makes are at most forty, so the limit of the directory is never reached by a process that is ahead of the other, and every answer is one of the two the orders give
$saved = [];
$deleted = [];
$left = 0;

foreach( array_chunk( $many, 40, true ) as $block ) {

	csExec( $where8, 'DELETE FROM sites' );
	$answers = csRace( $features, $where8, [
		[ $admin8, array_map( static fn( array $client, int $i ): array => [ 'crm-sites/save', [ 'client_id' => $client[0], 'host' => "gone-$i.example" ] ], $block, array_keys( $block ) ) ],
		[ $admin8, array_map( static fn( array $client ): array => [ 'crm-clients/delete', [ 'id' => (string) $client[0], 'confirm' => $client[1] ] ], $block ) ],
	] );

	foreach( array_count_values( $answers[0] ) as $answer => $count )
		$saved[$answer] = ( $saved[$answer] ?? 0 ) + $count;

	foreach( array_count_values( $answers[1] ) as $answer => $count )
		$deleted[$answer] = ( $deleted[$answer] ?? 0 ) + $count;

	$left += count( csRows( $where8 ) );
}

ksort( $saved );
check( 'a website made while its client is deleted is made before the deletion, which takes it along, or is refused for a client that is not there: 200 or 404 crm_sites_client_unknown, nothing else, in two hundred rounds', array_diff( array_keys( $saved ), [ '200 -', '404 crm_sites_client_unknown' ] ) === [] && array_sum( $saved ) === 200 );
check( 'and every client is deleted, whatever the order, and no website is left that names one', $deleted === [ '200 -' => 200 ] && $left === 0 );
echo '        ', json_encode( [ $saved, $deleted ] ), "\n";
check( 'no process of the race raised a warning or notice of PHP', ( $GLOBALS['csRaceWarnings'] ?? [] ) === [] );
csQuiet( 'no warning or notice of PHP was raised by the race in this process' );

echo "\nThe package switched off\n";

[ $where7, $s7 ] = csWorld( 'off', [ 'basis', 'crm' ] );
$off = csRequest( $where7, $s7['admin@example.org'] );
check( 'with the package not on it is not on: no action, no step of the deletion or of the test phase, no hook, no panel with its permission, no table', \Nino\Modules\Crm::featureOn( $off, 'crm-sites' ) === false
	&& array_filter( array_keys( \Nino\Modules\Crm\Api::actions( $off ) ), static fn( string $action ): bool => str_starts_with( $action, 'crm-sites/' ) ) === [] && array_key_exists( 'sites', \Nino\Modules\Crm\Erasure::entered( $off ) ) === false
	&& array_key_exists( 'sites', \Nino\Modules\Crm\Wipe::entered( $off ) ) === false && \Nino\Callbacks::registered( $off, '/crm/client/holds' ) === [] && \Nino\Callbacks::registered( $off, '/crm/overview' ) === [] && \Nino\Callbacks::registered( $off, '/crm/client/view' ) === []
	&& array_filter( \Nino\Admin\Admin::allPanels( $off ), static fn( array $panel ): bool => $panel['perm'] === '/_admin/crm-sites/manage' ) === []
	&& array_filter( \Nino\Modules\Crm\Db::rows( $off, 'SELECT name FROM sqlite_master WHERE name = \'sites\'' ) ) === [] );
$ids7 = csClients( $where7, $s7['admin@example.org'], 1 );
$unknown = csAnswer( $where7, $s7['admin@example.org'], 'crm-sites/list' );
check( 'an action of the package that is off is none, and the deletion of a client and the card know nothing of it', $unknown === csAnswer( $where7, $s7['admin@example.org'], 'crm-sites/nonsense' ) && $unknown !== '200 -'
	&& array_key_exists( 'crm-sites', csBody( $where7, $s7['admin@example.org'], 'crm-clients/get', [ 'id' => (string) $ids7['K-0001'] ] )['client']['packages'] ?? [] ) === false
	&& csAnswer( $where7, $s7['admin@example.org'], 'crm-clients/delete', [ 'id' => (string) $ids7['K-0001'], 'confirm' => 'K-0001' ] ) === '200 -' );
csQuiet( 'no warning or notice of PHP was raised by the package that is off' );

echo "\n";

foreach( (array) ( $GLOBALS['csSandboxes'] ?? [] ) as $folder )
	csRemove( $folder );

csRemove( $features );
ninoDone( $first );

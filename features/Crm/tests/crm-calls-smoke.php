<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-calls-smoke.php		The test of what the core takes from the kernel and gives the packages: the guard of the shell asked in one place and the calls the kernel offers - \Nino\Auth::scoped(), \Nino\Http::string(),
 *												\Nino\Activity::record() - in the place of the shell's own (the answers are the same, byte for byte, and the lines of the activity log are the kernel's), a write that asks whether the client is there
 *												asks it under the write lock - with a second process that deletes the client first and one that writes the row first -, an id that a client had is never given to another (a file made at the time of the test, a file raised
 *												from the version before, the highest client deleted, the test phase, the restore of an older copy), Db::transaction() for a package, the backup that lets go of the connections of the request before it
 *												throws, the refusal of a deletion that names the package whose permission is lacking, and the run of a deletion that is repeated where the database is busy. One pin for each behaviour, over the
 *												structure and never the words. It travels with the feature and runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/Crm/tests/crm-calls-smoke.php
 *	       NINO_ROOT=../nino php features/Crm/tests/crm-calls-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__ );

// The word the test phase asks for, as the text file of the core has it in German, the language of the accounts of the suite
define( 'CW_WIPE_WORD', (string) ( ( include __DIR__. '/../text/de_DE.php' )['[[/_admin/crm/wipe/word]]'] ?? '' ) );

/**
 *	Copy a folder with what is in it
 *
 *	@param		string		$from
 *	@param		string		$to
 *
 *	@return 	void
 */
function cwCopy( string $from, string $to ): void {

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
function cwRemove( string $folder ): void {

	if( is_dir( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/*	The features directory of the suite: a folder of its own with a copy of the feature and the package of the suite (tests/fixtures/CrmProbe), never the folder of the catalogue. The processes the suite starts are told it	*/
if( ( $argv[1] ?? '' ) !== '' && str_ends_with( (string) $argv[1], '-worker' ) === true )
	$features = (string) $argv[2];
else {
	$features = sys_get_temp_dir(). '/nino-crm-calls-features-'. bin2hex( random_bytes( 6 ) );
	mkdir( $features, 0755, true );
	mkdir( $features. '/Crm', 0755, true );

	foreach( [ 'Crm.php', 'feature.php' ] as $file )
		copy( $source. '/'. $file, $features. '/Crm/'. $file );

	foreach( array_diff( (array) scandir( $source ), [ '.', '..', 'tests' ] ) as $folder )
		if( is_dir( $source. '/'. $folder ) === true )
			cwCopy( $source. '/'. $folder, $features. '/Crm/'. $folder );

	cwCopy( $source. '/tests/fixtures/CrmProbe', $features. '/CrmProbe' );

	// The folders of this run - the features directory and the sandboxes of its worlds - go with it whichever way it ends: the end of the suite, a pin that fell, an exception that nothing catches. Only these folders: a
	// folder of another run that has the same kind of name is not touched
	register_shutdown_function( static function() use ( $features ): void {

		foreach( array_merge( [ $features ], (array) ( $GLOBALS['cwSandboxes'] ?? [] ) ) as $folder )
			cwRemove( (string) $folder );
	} );

	// A run that ends before it is done, for the pin that looks at what it leaves
	if( ( $argv[1] ?? '' ) === 'leak-probe' ) {
		fwrite( STDOUT, $features. "\n" );
		throw new \RuntimeException( 'the probe ends the run' );
	}
}

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-calls-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it
 *
 *	@param		string		$sandbox
 *	@param		array 		$set									What the request has before the modules are initialised
 *
 *	@return 	array
 */
function cwRequest( string $sandbox, array $set = [] ): array {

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
	$appData['./nino/test/sandbox']						= $sandbox;
	$appData									= $set + $appData;

	\Nino\Html::init( $appData );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Modules::callModules( $appData, 'init' );

	return $appData;
}

/**
 *	A project with the core and the package of the suite switched on, the accounts of the suite and a request over it
 *
 *	@param		string		$name
 *
 *	@return 	array											The app data of the sandbox, the directory, and the app data of a request that initialised the modules
 */
function cwWorld( string $name ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['cwSandboxes'][] = ninoSandboxDir( $project );
	\Nino\Features::activate( $project, 'crm' );
	\Nino\Features::activate( $project, 'crm-probe' );

	$where = ninoSandboxDir( $project );
	$request = cwRequest( $where, [ './crm-probe/domain' => true ] );

	\Nino\Auth::insertUser( $request, 'admin@example.org', 'correct horse battery staple', [ '/*' ] );
	\Nino\Auth::insertUser( $request, 'plain@example.org', 'plain password', [] );
	\Nino\Auth::insertUser( $request, 'crm@example.org', 'crm password', [ '/_admin/crm/manage' ] );
	\Nino\Auth::insertUser( $request, 'elements@example.org', 'elements password', [ '/_admin/crm/manage', '/_admin/elements/manage' ] );
	\Nino\Auth::insertUser( $request, 'scoped@example.org', 'scoped password', [ '/_admin/crm/manage', '/_admin/elements/manage', '/_admin/elements/crm-projects/update/title' ] );
	ninoWarnings();

	return [ $project, $where, $request ];
}

/**
 *	Who is at the endpoint: nobody, or an account of the suite by its address
 *
 *	@param		array 		&$appData
 *	@param		string		$who					'' for nobody
 *
 *	@return 	void
 */
function cwSignIn( array &$appData, string $who ): void {

	$passwords = [ 'admin@example.org' => 'correct horse battery staple', 'plain@example.org' => 'plain password', 'crm@example.org' => 'crm password', 'elements@example.org' => 'elements password', 'scoped@example.org' => 'scoped password' ];

	$_SESSION = [];
	unset( $appData['./nino/auth/current'] );

	if( $who !== '' )
		\Nino\Auth::loginUser( $appData, $who, $passwords[$who] );
}

/**
 *	One post to the endpoint, the way the page makes it: the request of the site, the route, the guard of the token, the callbacks of the route
 *
 *	@param		array 		&$appData
 *	@param		string		$action
 *	@param		mixed			$data
 *	@param		array 		$o						token (null: the token of the session; '' none), body (the body as it is)
 *
 *	@return 	array											[ status, body of the answer, the request ]
 */
function cwPost( array &$appData, string $action, mixed $data = [], array $o = [] ): array {

	$token = array_key_exists( 'token', $o ) === true ? (string) $o['token'] : \Nino\Csrf::getToken( $appData );
	$server = [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json' ];

	if( $token !== '' )
		$server['HTTP_X_CSRF_TOKEN'] = $token;

	$request = ninoVisit( $appData, '/crm/api', 'POST', $server );
	$request['/nino/http/request']['body'] = array_key_exists( 'body', $o ) === true ? $o['body'] : json_encode( [ 'action' => $action, 'data' => $data ] );

	$posted = $_POST;
	$_POST = [];

	try {
		\Nino\Http::response( $appData, $request );
	}
	finally {
		$_POST = $posted;
	}

	return [ (int) $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['body'] ?? null, $request ];
}

/**
 *	The status and the code of a post
 *
 *	@param		array 		&$appData
 *	@param		string		$action
 *	@param		mixed			$data
 *	@param		array 		$o
 *
 *	@return 	string										'400 crm_clients_id' - the status and the code ('-' for none)
 */
function cwAnswer( array &$appData, string $action, mixed $data = [], array $o = [] ): string {

	[ $status, $body ] = cwPost( $appData, $action, $data, $o );

	return $status. ' '. ( is_array( $body ) === true && is_string( $body['code'] ?? null ) === true ? $body['code'] : '-' );
}

/**
 *	The body of a post that went through
 *
 *	@param		array 		&$appData
 *	@param		string		$action
 *	@param		mixed			$data
 *
 *	@return 	array											The body; [] for an answer that is none
 */
function cwBody( array &$appData, string $action, mixed $data = [] ): array {

	[ $status, $body ] = cwPost( $appData, $action, $data );

	return $status === 200 && is_array( $body ) === true ? $body : [];
}

/**
 *	A client made through the endpoint
 *
 *	@param		array 		&$appData
 *	@param		array 		$fields
 *
 *	@return 	int												Its id; 0 where it was not made
 */
function cwClient( array &$appData, array $fields = [ 'name' => 'Ada Example' ] ): int {

	return (int) ( cwBody( $appData, 'crm-clients/save', $fields )['client']['id'] ?? 0 );
}

/**
 *	The count of the rows of a table
 *
 *	@param		array 		&$appData
 *	@param		string		$table
 *	@param		string		$where
 *
 *	@return 	int
 */
function cwCount( array &$appData, string $table, string $where = '1' ): int {

	return (int) \Nino\Modules\Crm\Db::row( $appData, 'SELECT COUNT(*) AS n FROM '. $table. ' WHERE '. $where )['n'];
}

/**
 *	The lines of the activity log the workbench does not write by itself, the newest first
 *
 *	@param		array 		&$appData
 *	@param		int				$limit
 *
 *	@return 	array
 */
function cwLog( array &$appData, int $limit = 5 ): array {

	$lines = array_map( static fn( mixed $line ): string => is_array( $line ) === true ? json_encode( $line ) : (string) $line, \Nino\Modules\Logs\Admin::recentLines( $appData, 500 ) );

	return array_slice( array_values( array_filter( $lines, static fn( string $line ): bool => preg_match( '/  (Login|Backup created|Add Base Texts \d+)$/', $line ) !== 1 ) ), 0, $limit );
}

/**
 *	A world with the clients R1 and R2, a copy of its database, and the client R3 made after the copy: what a restore of the copy takes away
 *
 *	@param		string		$name
 *
 *	@return 	array											The app data of a request, the directory of the project, the live file and the copy
 */
function cwRestoring( string $name ): array {

	[ , $home, $f ] = cwWorld( $name );
	cwSignIn( $f, 'admin@example.org' );
	cwClient( $f, [ 'name' => 'R1' ] );
	cwClient( $f, [ 'name' => 'R2' ] );
	$live = \Nino\Filesystem::path( $f, \Nino\Modules\Crm\Db::FILE );
	$copy = $home. '/copy.sqlite';
	\Nino\Modules\Crm\Db::backup( $live, $copy, \Nino\Modules\Crm\Db::held( $f ) );
	cwClient( $f, [ 'name' => 'R3' ] );

	return [ $f, $home, $live, $copy ];
}

/**
 *	Restore a copy over the live file, the way the callback of the restore does, and begin a request over the file that is there after it
 *
 *	@param		array 		&$f								The request that did the work before; the request after is put in its place
 *	@param		string		$home
 *	@param		string		$live
 *	@param		string		$copy
 *	@param		callable	$prepare					( string $staged ): void, what is done to the copy in the staging before the restore
 *
 *	@return 	string										restored or kept
 */
function cwRestored( array &$f, string $home, string $live, string $copy, ?callable $prepare = null ): string {

	$stage = $home. '/stage-'. bin2hex( random_bytes( 4 ) );
	mkdir( $stage. '/data', 0755, true );
	copy( $copy, $stage. '/data/crm.sqlite' );

	if( $prepare !== null )
		$prepare( $stage. '/data/crm.sqlite' );

	$args = [ 'dataDir' => dirname( $live ), 'staging' => $stage ];
	$answer = \Nino\Modules\Crm::restore( $f, $args );
	\Nino\Modules\Crm\Db::close( $f );
	\Nino\Modules\Crm\Settings::release( $f );
	$f = cwRequest( $home, [ './crm-probe/domain' => true ] );
	cwSignIn( $f, 'admin@example.org' );

	return $answer;
}

/**
 *	A section that stopped with an exception is one pin that fell
 *
 *	@param		string		$section
 *	@param		\Throwable	$error
 *
 *	@return 	void
 */
function cwCrashed( string $section, \Throwable $error ): void {

	if( $error instanceof \Nino\Failure )
		throw $error;

	check( 'the section "'. $section. '" ran to its end: it stopped with '. get_class( $error ). ' at line '. $error->getLine(), false );
	fwrite( STDERR, $error->getMessage(). "\n" );
}

/**
 *	Make the file of a request look like one the version before wrote - no counter of the ids, no column division, the version of the core as it was - with more statements it holds, let go of the connection, and begin a request over it
 *
 *	@param		array 		&$appData
 *	@param		string		$where
 *	@param		array 		$statements
 *
 *	@return 	array											A request that signed the owner in
 */
function cwOlder( array &$appData, string $where, array $statements = [] ): array {

	$pdo = \Nino\Modules\Crm\Db::pdo( $appData );
	$pdo->exec( 'DELETE FROM sequences WHERE category = \'client\' AND year = -1' );
	$pdo->exec( 'ALTER TABLE clients DROP COLUMN division' );
	$pdo->exec( 'ALTER TABLE project_states DROP COLUMN division' );
	$pdo->exec( 'UPDATE schema_versions SET version = 1 WHERE package = \'crm\'' );

	foreach( $statements as $statement )
		$pdo->exec( $statement );

	$pdo = null;
	\Nino\Modules\Crm\Db::close( $appData );
	\Nino\Modules\Crm\Settings::release( $appData );

	$fresh = cwRequest( $where, [ './crm-probe/domain' => true ] );
	cwSignIn( $fresh, 'admin@example.org' );

	return $fresh;
}

/**
 *	Wait until the process that told it is up (the file $signal-up holds its pid) has called the core ($signal-calling) and is asleep in the wait for the lock of the database: SQLite retries by a sleep, so the process is in
 *	the state S with nanosleep as what it waits in (/proc/<pid>/wchan), three times in a row - not for a length of time that is a guess
 *
 *	@param		string		$signal
 *
 *	@return 	string										blocked, timeout (it was not asleep in the wait within eight seconds), noproc (nothing to look at; three seconds were waited)
 */
function cwWaitBlocked( string $signal ): string {

	for( $wait = 0; is_file( $signal. '-calling' ) === false && $wait < 8000; $wait++ )
		usleep( 1000 );

	$pid = (int) @file_get_contents( $signal. '-up' );

	if( $pid < 1 || @file_get_contents( '/proc/'. $pid. '/wchan' ) === false ) {
		usleep( 3000000 );

		return 'noproc';
	}

	$in = 0;

	for( $wait = 0; $wait < 400 && $in < 3; $wait++ ) {
		$stat = (string) @file_get_contents( '/proc/'. $pid. '/stat' );
		$state = substr( (string) ( explode( ') ', $stat )[1] ?? '' ), 0, 1 );
		$in = $state === 'S' && str_contains( (string) @file_get_contents( '/proc/'. $pid. '/wchan' ), 'nanosleep' ) === true && is_file( $signal. '-calling' ) === true ? $in + 1 : 0;
		usleep( 20000 );
	}

	return $in >= 3 ? 'blocked' : 'timeout';
}

/**
 *	Wait for a file that another process makes
 *
 *	@param		string		$file
 *
 *	@return 	bool
 */
function cwWaitFile( string $file ): bool {

	for( $until = microtime( true ) + 120; microtime( true ) < $until && is_file( $file ) === false; ) {
		clearstatcache();
		usleep( 1000 );
	}

	return is_file( $file );
}

/**
 *	A process of the suite that runs one of the workers below
 *
 *	@param		string		$worker
 *	@param		string		$where
 *	@param		array 		$more
 *
 *	@return 	array											The process and its pipes
 */
function cwStart( string $worker, string $where, array $more = [] ): array {

	$process = proc_open( array_merge( [ PHP_BINARY, __FILE__, $worker, $GLOBALS['features'], $where ], $more ), [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, null, [ 'NINO_ROOT' => $GLOBALS['root'] ] + getenv() );

	return [ 'process' => $process, 'pipes' => $pipes ];
}

/**
 *	What a process of the suite said, and the end of it
 *
 *	@param		array 		$run
 *
 *	@return 	string
 */
function cwEnd( array $run ): string {

	$said = (string) stream_get_contents( $run['pipes'][1] );
	stream_get_contents( $run['pipes'][2] );
	proc_close( $run['process'] );

	return trim( $said );
}

/*	The processes of the suite. Each is a request of its own: the app data of the sandbox, an account, and one thing it does with the core, told by files - never by a length of time	*/
if( in_array( $argv[1] ?? '', [ 'hold-worker', 'log-worker', 'delete-worker', 'hold-log-worker', 'lock-worker' ], true ) === true ) {

	$worker = cwRequest( (string) $argv[3], [ './crm-probe/domain' => true ] );
	cwSignIn( $worker, 'admin@example.org' );
	$signal = (string) $argv[4];
	$id = (int) $argv[5];
	$entry = [ 'source' => 'crm-probe', 'kind' => 'probe-happened', 'client_id' => $id, 'data' => [ 'label' => 'raced' ] ];

	// What a restore does while it runs: it holds the lock of the daily backup
	if( $argv[1] === 'lock-worker' ) {

		\Nino\Filesystem::lockFile( $worker, \Nino\Modules\Backups::LOCK_PATH, false );
		touch( $signal. '-held' );

		while( is_file( $signal. '-release' ) === false )
			usleep( 1000 );

		\Nino\Filesystem::unlockFile( $worker, \Nino\Modules\Backups::LOCK_PATH );
		exit( 0 );
	}

	// A writer that holds the write lock with a deletion of the client that is not committed yet: the rows of the client are gone in its transaction
	if( $argv[1] === 'hold-worker' ) {

		$pdo = \Nino\Modules\Crm\Db::pdo( $worker );
		$pdo->exec( 'BEGIN IMMEDIATE' );
		$pdo->exec( 'DELETE FROM logbook WHERE client_id = '. $id );
		$pdo->exec( 'DELETE FROM clients WHERE id = '. $id );
		touch( $signal. '-held' );

		while( is_file( $signal. '-release' ) === false )
			usleep( 1000 );

		$pdo->exec( 'COMMIT' );
		exit( 0 );
	}

	// A package that writes an entry of the logbook in its own transaction and holds the write lock after it, the row not committed yet
	if( $argv[1] === 'hold-log-worker' ) {

		\Nino\Modules\Crm\Db::transaction( $worker, static function() use ( &$worker, $entry, $signal ): void {

			$written = \Nino\Modules\Crm\Logbook::add( $worker, $entry );
			file_put_contents( $signal. '-held', is_array( $written ) === true ? 'row' : (string) $written );

			while( is_file( $signal. '-release' ) === false )
				usleep( 1000 );
		} );

		exit( 0 );
	}

	file_put_contents( $signal. '-up', (string) getmypid() );
	touch( $signal. '-calling' );

	if( $argv[1] === 'log-worker' ) {

		$written = \Nino\Modules\Crm\Logbook::add( $worker, $entry );
		echo is_array( $written ) === true ? 'row' : (string) $written;
		exit( 0 );
	}

	$done = null;
	$deleted = \Nino\Modules\Crm\Clients::delete( $worker, $id, $done );
	echo is_array( $deleted ) === true ? 'deleted' : (string) $deleted;
	exit( 0 );
}

/*	A client made in a process of its own: its id and number, or the word that says why not */
if( ( $argv[1] ?? '' ) === 'add-worker' ) {

	$worker = cwRequest( (string) $argv[3], [ './crm-probe/domain' => true ] );
	$added = \Nino\Modules\Crm\Clients::add( $worker, [ 'name' => 'In between' ] );
	echo is_array( $added ) === true ? $added['id']. ' '. $added['number'] : $added;
	exit( 0 );
}

try {

echo "What the core takes from the kernel\n";

[ $project, $where, $a ] = cwWorld( 'kernel' );
\Nino\Modules\Crm\Values::workbench( $a );
cwSignIn( $a, 'admin@example.org' );

// The data of an action are read from the field of the post the way the shell reads it
check( 'Values::posted() is what the shell reads of the field data of a post, for every shape that field can have: an object, a list, a number, a text that is no json, a nested object, the field missing, and a field that is no text at all', ( static function(): bool {

	$shapes = [ '{"a":1,"b":"x"}', '[1,2]', '7', 'not json', '{"a":{"b":[1,{"c":null}]}}', '', '""', 'null', '{"a":1.0}', "{\"a\":\"\u{e4}\"}", '{"a":' ];
	$same = true;

	foreach( $shapes as $text ) {
		$_POST = [ 'data' => $text ];
		$same = $same && \Nino\Modules\Crm\Values::posted() === \Nino\Admin\Admin::postData();
	}

	foreach( [ [], [ 'data' => [ 'a' => 1 ] ], [ 'data' => 5 ], [ 'data' => null ], [ 'data' => true ] ] as $post ) {
		$_POST = $post;
		$same = $same && \Nino\Modules\Crm\Values::posted() === \Nino\Admin\Admin::postData() && \Nino\Modules\Crm\Values::posted() === [];
	}

	$_POST = [];

	return $same;
} )() );
check( 'Values::string() is what the shell reads of a posted value: a text, a whole number, a decimal, a list, a flag, null and a key that is not there, with and without a default', ( static function(): bool {

	$data = [ 'text' => 'x', 'zero' => 0, 'int' => 7, 'float' => 1.5, 'big' => 12345678901234, 'list' => [ 1 ], 'map' => [ 'a' => 1 ], 'yes' => true, 'no' => false, 'null' => null, 'empty' => '' ];
	$same = true;

	foreach( array_merge( array_keys( $data ), [ 'missing' ] ) as $key )
		foreach( [ [], [ 'dflt' ] ] as $default )
			$same = $same && \Nino\Modules\Crm\Values::string( $data, $key, ...$default ) === \Nino\Admin\Admin::postString( $data, $key, ...$default );

	return $same && \Nino\Modules\Crm\Values::string( $data, 'int' ) === '7' && \Nino\Modules\Crm\Values::string( $data, 'list', 'dflt' ) === 'dflt';
} )() );
check( 'Values::scoped() answers what the shell answers, for an account that holds all, one that was described in detail for the panel and one that holds nothing', ( static function() use ( &$a ): bool {

	$same = true;

	foreach( [ 'admin@example.org', 'scoped@example.org', 'crm@example.org', 'plain@example.org', '' ] as $who ) {
		cwSignIn( $a, $who );

		foreach( [ [ '/_admin/elements/', '/_admin/elements/crm-projects/update/title' ], [ '/_admin/elements/', '/_admin/elements/crm-projects/update/client' ], [ '/_admin/text/', '/_admin/text/update/project/company/general/name' ], [ '', '' ] ] as [ $prefix, $perm ] )
			$same = $same && \Nino\Modules\Crm\Values::scoped( $a, $prefix, $perm ) === \Nino\Admin\Admin::scoped( $a, $prefix, $perm );
	}

	cwSignIn( $a, 'scoped@example.org' );
	$pair = [ \Nino\Modules\Crm\Values::scoped( $a, '/_admin/elements/', '/_admin/elements/crm-projects/update/title' ), \Nino\Modules\Crm\Values::scoped( $a, '/_admin/elements/', '/_admin/elements/crm-projects/update/client' ) ];
	cwSignIn( $a, 'admin@example.org' );

	return $same && $pair === [ true, false ];
} )() );

// What the endpoint answers where it does not let a request in: the bodies, byte for byte
$refused = [];

foreach( [ 'no token' => [ '', 'admin@example.org' ], 'no session' => [ null, '' ], 'no right' => [ null, 'plain@example.org' ] ] as $case => [ $token, $who ] ) {
	cwSignIn( $a, $who );
	$o = $token === null ? [] : [ 'token' => $token ];
	[ $status, $body ] = cwPost( $a, 'crm-clients/list', [], $o );
	$refused[$case] = [ $status, $body ];
}

cwSignIn( $a, 'admin@example.org' );
check( 'the endpoint refuses a request with no token (403 csrf), no session (401 session) and an account without the permission of the CRM (403 not_allowed), with the bodies of the guard of the kernel', $refused['no token'] === [ 403, [ 'error' => 'the session token is no longer valid - reload the page', 'code' => 'csrf' ] ]
	&& $refused['no session'] === [ 401, [ 'error' => 'not logged in', 'code' => 'session' ] ] && $refused['no right'] === [ 403, [ 'error' => 'not allowed', 'code' => 'not_allowed' ] ] );
check( 'a method of an action of a package asks the same guard: an account without the permission of the CRM that the action asks - the one of the panel - is 403 with the sentence not allowed and the code not_allowed', ( static function() use ( &$a ): bool {

	$_POST = [ 'data' => '{}' ];
	cwSignIn( $a, 'plain@example.org' );
	$request = ninoVisit( $a, '/crm/api', 'POST', [ 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_CSRF_TOKEN' => \Nino\Csrf::getToken( $a ) ] );
	$got = \Nino\Modules\Crm\Values::permit( $a, $request, \Nino\Modules\Crm::MANAGE_PERM );
	$answer = [ (int) $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['body'] ?? null ];
	$_POST = [];
	cwSignIn( $a, 'admin@example.org' );

	return $got === false && $answer === [ 403, [ 'error' => 'not allowed', 'code' => 'not_allowed' ] ];
} )() );

// The line of the activity log: the kernel names the actor and cleans the line
check( 'a line of the endpoint is written in the name of the account that is signed in: the line of an action that went through has the address of the account and the sentence the action made', ( static function() use ( &$a ): bool {

	$before = count( cwLog( $a, 200 ) );
	$answer = cwAnswer( $a, 'crm-probe/write', [ 'what' => 'a thing' ] );
	$lines = cwLog( $a, 2 );

	return $answer === '200 -' && count( cwLog( $a, 200 ) ) === $before + 1 && str_contains( $lines[0], 'admin@example.org' ) === true && str_contains( $lines[0], 'The probe wrote a thing' ) === true;
} )() );
check( 'the kernel cleans the line of the action as the core did, and more: a break, a tab, a space that is none (no-break, zero width, a mark that turns the text, a separator of lines) is one blank, a run of blanks is one, the line is cut at 300 characters - counted in characters, not bytes - and a line that is no UTF-8 writes none', ( static function() use ( &$a ): bool {

	$ask = static function( string $what ) use ( &$a ): string {
		$before = count( cwLog( $a, 200 ) );
		$answer = cwAnswer( $a, 'crm-probe/write', [ 'what' => $what ] );
		$lines = cwLog( $a, 1 );

		return $answer === '200 -' && count( cwLog( $a, 200 ) ) === $before + 1 ? (string) preg_replace( '/^.*?admin@example\.org  /', '', $lines[0] ) : '(no line)';
	};

	$cases = [
		"x\ny\r\nz" => 'The probe wrote x y z', "x\t\ty" => 'The probe wrote x y', "x\u{A0}\u{200B}\u{202E}y\u{2028}z" => 'The probe wrote x y z', "x   y" => 'The probe wrote x y',
	];
	$said = [];

	foreach( $cases as $what => $line )
		$said[] = $ask( (string) $what ) === $line;

	$long = $ask( str_repeat( "\u{1F600}", 400 ) );
	$cut = preg_match_all( '/./u', $long ) === 300 && strlen( $long ) > 300;

	return array_filter( $said ) === $said && $cut === true;
} )() );
check( 'a line that no account stands behind is the line of the core: the actor is feature:crm - the line of a package that writes in a request without an account', ( static function() use ( &$a ): bool {

	cwSignIn( $a, '' );
	$before = count( cwLog( $a, 200 ) );
	$written = \Nino\Modules\Crm\Api::record( $a, 'Resumed a thing' );
	$lines = cwLog( $a, 1 );
	cwSignIn( $a, 'admin@example.org' );

	return $written === true && count( cwLog( $a, 200 ) ) === $before + 1 && str_contains( $lines[0], 'feature:crm' ) === true && str_contains( $lines[0], 'admin@example.org' ) === false && str_contains( $lines[0], 'Resumed a thing' ) === true;
} )() );
check( 'a line that is no UTF-8 and one that is empty once cleaned write nothing and say so; where the log is switched off nothing is written and the line is told as not written', ( static function() use ( &$a ): bool {

	$before = count( cwLog( $a, 200 ) );
	$none = [ \Nino\Modules\Crm\Api::record( $a, "bad \xC3\x28 bytes" ), \Nino\Modules\Crm\Api::record( $a, "\u{200B}\u{A0}" ), \Nino\Modules\Crm\Values::log( $a, '' ) ];
	$a['/nino/admin/logs'] = false;
	$off = \Nino\Modules\Crm\Api::record( $a, 'Not written' );
	unset( $a['/nino/admin/logs'] );

	return $none === [ false, false, false ] && $off === false && count( cwLog( $a, 200 ) ) === $before;
} )() );

echo "The guard\n";

[ , $matrixHome, $g ] = cwWorld( 'matrix' );
cwSignIn( $g, 'admin@example.org' );
cwClient( $g, [ 'name' => 'Matrix' ] );
check( 'every action that is entered - the core\'s and the package\'s - is refused to nobody (401 session), to a request with no token (403 csrf) and to an account with no permission of the CRM (403 not_allowed), whatever the action does with its data, and none writes a row; the actions of the panels of the workbench that the endpoint answers (elements/ and text/) are refused to the account that holds the permission of the CRM alone (403 not_allowed)', ( static function() use ( &$g ): bool {

	$tables = static function() use ( &$g ): array {

		$rows = [];

		foreach( [ 'clients', 'logbook', 'tasks', 'project_states', 'project_shares', 'records', 'settings' ] as $table )
			$rows[$table] = cwCount( $g, $table );

		return $rows;
	};
	$before = $tables();
	$wrong = [];
	$actions = array_keys( \Nino\Modules\Crm\Api::actions( $g ) );

	foreach( $actions as $action ) {

		foreach( [ [ '', [], '401 session' ], [ 'admin@example.org', [ 'token' => '' ], '403 csrf' ], [ 'plain@example.org', [], '403 not_allowed' ] ] as [ $who, $o, $expected ] ) {
			cwSignIn( $g, $who );

			if( cwAnswer( $g, (string) $action, [], $o ) !== $expected )
				$wrong[] = $action. ' for '. ( $who === '' ? 'nobody' : $who );
		}

		if( str_starts_with( (string) $action, 'elements/' ) === true || str_starts_with( (string) $action, 'text/' ) === true ) {
			cwSignIn( $g, 'crm@example.org' );

			if( cwAnswer( $g, (string) $action, [ 'type' => 'crm-phases' ] ) !== '403 not_allowed' )
				$wrong[] = $action. ' for the permission of the CRM alone';
		}
	}

	cwSignIn( $g, 'admin@example.org' );

	return $wrong === [] && count( $actions ) > 40 && $tables() === $before;
} )() );

echo "Writes that ask whether the client is there\n";

// A deletion of the client that is not committed holds the write lock: an entry of the logbook that asks for the client waits for it, and where the client is gone then, there is no row
[ $project, $where, $b ] = cwWorld( 'racing' );
cwSignIn( $b, 'admin@example.org' );
$goner = cwClient( $b, [ 'name' => 'Goner' ] );
$stays = cwClient( $b, [ 'name' => 'Stays' ] );
check( 'the clients of the race are there, each with its line in the logbook', $goner > 0 && $stays > 0 && cwCount( $b, 'logbook', 'client_id = '. $goner ) === 1 );

$signal = $where. '/race-deleted';
$holder = cwStart( 'hold-worker', $where, [ $signal, (string) $goner ] );
$held = cwWaitFile( $signal. '-held' );
$writer = cwStart( 'log-worker', $where, [ $signal, (string) $goner ] );
$waited = cwWaitBlocked( $signal );
touch( $signal. '-release' );
$answered = cwEnd( $writer );
cwEnd( $holder );
check( 'a writer that asks for a client while the deletion of it holds the write lock waits for the lock, and finds the client gone: the answer is client and no row of the logbook names it - not the row of a client that is made later', $held === true && in_array( $waited, [ 'blocked', 'noproc' ], true ) && $answered === 'client' && cwCount( $b, 'logbook', 'client_id = '. $goner ) === 0 );

// A package that wrote its row first holds the lock: the deletion of the client waits, and the row goes with the client
$signal = $where. '/race-written';
$holder = cwStart( 'hold-log-worker', $where, [ $signal, (string) $stays ] );
$held = cwWaitFile( $signal. '-held' );
$deleter = cwStart( 'delete-worker', $where, [ $signal, (string) $stays ] );
$waited = cwWaitBlocked( $signal );
touch( $signal. '-release' );
$deleted = cwEnd( $deleter );
cwEnd( $holder );
check( 'a deletion of the client that comes while an entry of the logbook is written in a transaction of a package waits for it and takes the row with the client: the row was written first, the client is gone, nothing names it', file_get_contents( $signal. '-held' ) === 'row' && in_array( $waited, [ 'blocked', 'noproc' ], true ) && $deleted === 'deleted' && \Nino\Modules\Crm\Clients::get( $b, $stays ) === null && cwCount( $b, 'logbook', 'client_id = '. $stays ) === 0 );

check( 'an entry of the logbook for a client that is not there is refused, none for a project that is not there, and the refusals leave the connection as they found it: no transaction is left open, the next entry is written', ( static function() use ( &$b, $goner ): bool {

	$entry = static fn( array $more ): array|string => \Nino\Modules\Crm\Logbook::add( $b, $more + [ 'source' => 'crm-probe', 'kind' => 'probe-happened', 'data' => [ 'label' => 'x' ] ] );
	$client = cwClient( $b, [ 'name' => 'Now' ] );
	$refused = [ $entry( [ 'client_id' => $goner ] ), $entry( [ 'project' => '9999999' ] ), $entry( [ 'client_id' => $client, 'project' => '9999999' ] ) ];
	$written = $entry( [ 'client_id' => $client ] );
	$pdo = \Nino\Modules\Crm\Db::pdo( $b );

	try {
		$pdo->exec( 'BEGIN IMMEDIATE' );
		$free = true;
		$pdo->exec( 'ROLLBACK' );
	}
	catch( \PDOException ) {
		$free = false;
	}

	return $refused === [ 'client', 'project', 'project' ] && is_array( $written ) === true && $free === true;
} )() );

echo "Db::transaction\n";

check( 'a package that writes in Db::transaction() has what it did committed where it returns, and gets what it answered; Logbook::add() and Records::add() write in it and are one with it', ( static function() use ( &$b ): bool {

	$client = cwClient( $b, [ 'name' => 'Boxed' ] );
	$answer = \Nino\Modules\Crm\Db::transaction( $b, static function( \PDO $pdo ) use ( &$b, $client ): string {

		$entry = \Nino\Modules\Crm\Logbook::add( $b, [ 'source' => 'crm-probe', 'kind' => 'probe-happened', 'client_id' => $client, 'data' => [ 'label' => 'in' ] ] );
		$record = \Nino\Modules\Crm\Records::add( $b, [ 'kind' => 'probe-visit', 'client_id' => $client, 'origin' => 'crm-probe', 'member' => [ 'email' => 'm@example.org', 'name' => 'M' ], 'ref' => 'boxed', 'shown' => 'text' ] );
		$pdo->exec( 'UPDATE clients SET notes = \'boxed\' WHERE id = '. $client );

		return is_array( $entry ) === true ? ( is_array( $record ) === true ? 'both' : 'record:'. $record ) : 'entry:'. $entry;
	} );

	return $answer === 'both' && cwCount( $b, 'logbook', 'client_id = '. $client. ' AND kind = \'probe-happened\'' ) === 1 && \Nino\Modules\Crm\Clients::get( $b, $client )['notes'] === 'boxed';
} )() );
check( 'what $work throws takes back everything it wrote - the rows of the core ways too -, goes on as it was thrown, and leaves the connection free; a refusal of a way of the core (no such client) is no throw and takes nothing back', ( static function() use ( &$b ): bool {

	$client = cwClient( $b, [ 'name' => 'Thrown' ] );
	$before = [ cwCount( $b, 'logbook' ), cwCount( $b, 'records' ) ];
	$thrown = '';

	try {
		\Nino\Modules\Crm\Db::transaction( $b, static function( \PDO $pdo ) use ( &$b, $client ): void {
			\Nino\Modules\Crm\Logbook::add( $b, [ 'source' => 'crm-probe', 'kind' => 'probe-happened', 'client_id' => $client, 'data' => [ 'label' => 'lost' ] ] );
			$pdo->exec( 'UPDATE clients SET notes = \'lost\' WHERE id = '. $client );
			throw new \DomainException( 'the work failed' );
		} );
	}
	catch( \DomainException $e ) {
		$thrown = $e->getMessage();
	}

	$kept = \Nino\Modules\Crm\Db::transaction( $b, static function() use ( &$b, $client ): array {
		return [ \Nino\Modules\Crm\Logbook::add( $b, [ 'source' => 'crm-probe', 'kind' => 'probe-happened', 'client_id' => 999999, 'data' => [ 'label' => 'none' ] ] ), \Nino\Modules\Crm\Logbook::add( $b, [ 'source' => 'crm-probe', 'kind' => 'probe-happened', 'client_id' => $client, 'data' => [ 'label' => 'kept' ] ] ) ];
	} );

	return $thrown === 'the work failed' && \Nino\Modules\Crm\Clients::get( $b, $client )['notes'] === '' && cwCount( $b, 'logbook' ) === $before[0] + 1 && $kept[0] === 'client' && is_array( $kept[1] ) === true;
} )() );
check( 'a $work that ends the transaction itself, with COMMIT or with ROLLBACK, is a fault that the call says - it throws a LogicException and does not answer - and the connection is free for the next transaction', ( static function() use ( &$b ): bool {

	$client = cwClient( $b, [ 'name' => 'Ended' ] );
	$said = [];

	foreach( [ 'COMMIT', 'ROLLBACK' ] as $end )
		try {
			\Nino\Modules\Crm\Db::transaction( $b, static function( \PDO $pdo ) use ( $client, $end ): string {
				$pdo->exec( 'UPDATE clients SET notes = \'ended\' WHERE id = '. $client );
				$pdo->exec( $end );

				return 'answered';
			} );
			$said[$end] = 'answered';
		}
		catch( \Throwable $e ) {
			$said[$end] = $e instanceof \LogicException ? 'refused' : get_class( $e );
		}

	return $said === [ 'COMMIT' => 'refused', 'ROLLBACK' => 'refused' ] && \Nino\Modules\Crm\Db::transaction( $b, static fn( \PDO $pdo ): string => 'free' ) === 'free';
} )() );
check( 'a transaction that is open is joined in a savepoint: what the inner $work throws takes back what the inner wrote and nothing else, the outer goes on and commits what it wrote; the transaction that a way of the core begins - Clients::add() - is refused inside one with the exception of SQLite, and the outer is as it was', ( static function() use ( &$b ): bool {

	$client = cwClient( $b, [ 'name' => 'Nested' ] );
	$refused = '';

	\Nino\Modules\Crm\Db::transaction( $b, static function( \PDO $pdo ) use ( &$b, $client, &$refused ): void {

		$pdo->exec( 'UPDATE clients SET notes = \'outer\' WHERE id = '. $client );

		try {
			\Nino\Modules\Crm\Db::transaction( $b, static function( \PDO $inner ) use ( $client ): void {
				$inner->exec( 'UPDATE clients SET city = \'inner\' WHERE id = '. $client );
				throw new \DomainException( 'inner' );
			} );
		}
		catch( \DomainException ) {
		}

		try {
			\Nino\Modules\Crm\Clients::add( $b, [ 'name' => 'Inside' ] );
		}
		catch( \PDOException $e ) {
			$refused = $e->getMessage();
		}

		$pdo->exec( 'UPDATE clients SET street = \'after\' WHERE id = '. $client );
	} );

	$row = \Nino\Modules\Crm\Clients::get( $b, $client );

	return $row['notes'] === 'outer' && $row['city'] === '' && $row['street'] === 'after' && str_contains( $refused, 'within a transaction' ) === true && cwCount( $b, 'clients', 'name = \'Inside\'' ) === 0;
} )() );
check( 'Records::insert() takes the connection of the core and no other: the record is written on it, a connection that is not the core\'s is refused with connection and writes nothing', ( static function() use ( &$b ): bool {

	$client = cwClient( $b, [ 'name' => 'Recorded' ] );
	$input = [ 'kind' => 'probe-visit', 'client_id' => $client, 'origin' => 'crm-probe', 'member' => [ 'email' => 'm@example.org', 'name' => 'M' ], 'ref' => 'inserted', 'shown' => 'text' ];
	$other = new \PDO( 'sqlite::memory:' );
	$foreign = \Nino\Modules\Crm\Records::insert( $b, $other, $input );
	$own = \Nino\Modules\Crm\Db::transaction( $b, static function( \PDO $pdo ) use ( &$b, $input ): array|string { return \Nino\Modules\Crm\Records::insert( $b, $pdo, $input ); } );

	return $foreign === 'connection' && is_array( $own ) === true && cwCount( $b, 'records', 'client_id = '. $client ) === 1;
} )() );

echo "The ids of the clients\n";

[ $project, $where, $c ] = cwWorld( 'ids' );
cwSignIn( $c, 'admin@example.org' );

check( 'a file that is made by this version has its schema, and no row of the counter of the ids until the first client is made; the sequences of the core and of the package of the suite are the clients and the invoices - the counter of the ids is the row of the year -1 of the clients, and no call of Sequences takes a year below 0', ( static function() use ( &$c ): bool {

	$none = \Nino\Modules\Crm\Db::row( $c, 'SELECT next FROM sequences WHERE category = \'client\' AND year = -1' ) === null;
	$refused = 0;

	foreach( [ static fn() => \Nino\Modules\Crm\Sequences::upcoming( $GLOBALS['c'], 'client', -1 ), static fn() => \Nino\Modules\Crm\Sequences::floor( static fn() => 0, 'client', -1, 5 ) ] as $call )
		try {
			$call();
		}
		catch( \InvalidArgumentException ) {
			$refused++;
		}

	return $none === true && $refused === 2 && \Nino\Modules\Crm\Db::versions( $c ) === [ 'crm' => \Nino\Modules\Crm\Db::VERSION, 'crm-probe' => 1 ] && array_keys( \Nino\Modules\Crm\Sequences::categories( $c ) ) === [ 'client', 'probe-invoice' ];
} )() );

$one = cwClient( $c, [ 'name' => 'One' ] );
$two = cwClient( $c, [ 'name' => 'Two' ] );
$three = cwClient( $c, [ 'name' => 'Three' ] );
check( 'the ids of the clients are given one above the other from 1, and the counter is above the last', [ $one, $two, $three ] === [ 1, 2, 3 ] && (int) \Nino\Modules\Crm\Db::row( $c, 'SELECT next FROM sequences WHERE category = \'client\' AND year = -1' )['next'] === 4 );
check( 'the client with the highest id is deleted and the next client is no client of that id: it has the next id, and what the logbook says of the deleted one names nobody', ( static function() use ( &$c, $three ): bool {

	$deleted = cwAnswer( $c, 'crm-clients/delete', [ 'id' => $three, 'confirm' => 'K-0003' ] );
	$new = cwClient( $c, [ 'name' => 'Four' ] );

	return $deleted === '200 -' && $new === 4 && cwCount( $c, 'logbook', 'client_id = '. $three ) === 0;
} )() );
check( 'every client is deleted and the next one still has an id none of them had: the counter is not the highest id there is', ( static function() use ( &$c ): bool {

	foreach( \Nino\Modules\Crm\Clients::list( $c ) as $client )
		if( cwAnswer( $c, 'crm-clients/delete', [ 'id' => $client['id'], 'confirm' => $client['number'] ] ) !== '200 -' )
			return false;

	return cwCount( $c, 'clients' ) === 0 && cwClient( $c, [ 'name' => 'Five' ] ) === 5;
} )() );
check( 'a file that was made by the version before and holds a row of the logbook that names a client that is gone - what a write at the wrong moment would have left - is raised with a counter above that id: the next client is none that row names', ( static function(): bool {

	[ , $home, $d ] = cwWorld( 'raised-logbook' );
	cwSignIn( $d, 'admin@example.org' );
	cwClient( $d, [ 'name' => 'C1' ] );
	cwClient( $d, [ 'name' => 'C2' ] );
	$raised = cwOlder( $d, $home, [ 'INSERT INTO logbook ( client_id, project, at, source, kind, text, data, ref, "by" ) VALUES ( 9, \'\', \'2026-01-01T00:00:00Z\', \'crm-probe\', \'probe-happened\', \'\', \'{}\', \'\', \'\' )' ] );
	$ran = \Nino\Modules\Crm\Db::ensure( $raised );
	$version = (int) \Nino\Modules\Crm\Db::row( $raised, 'SELECT version FROM schema_versions WHERE package = \'crm\'' )['version'];
	$next = (int) \Nino\Modules\Crm\Db::row( $raised, 'SELECT next FROM sequences WHERE category = \'client\' AND year = -1' )['next'];

	return $ran === 1 && $version === \Nino\Modules\Crm\Db::VERSION && $next === 10 && cwClient( $raised, [ 'name' => 'C3' ] ) === 10 && \Nino\Modules\Crm\Db::ensure( $raised ) === 0;
} )() );
check( 'a file with clients that is raised from the version before gets the counter above the highest id and above the highest number that was given: ids 1 to 7 and a counter of the numbers that says 20 - the number of a client that was deleted bounds every id it had - and the first client made has the id 20', ( static function(): bool {

	[ , $home, $d ] = cwWorld( 'raised' );
	cwSignIn( $d, 'admin@example.org' );

	for( $n = 1; $n <= 7; $n++ )
		cwClient( $d, [ 'name' => 'C'. $n ] );

	$raised = cwOlder( $d, $home, [ 'INSERT OR REPLACE INTO sequences ( category, year, next ) VALUES ( \'client\', 0, 20 )' ] );
	$new = cwClient( $raised, [ 'name' => 'After' ] );

	return $new === 20 && (int) \Nino\Modules\Crm\Db::row( $raised, 'SELECT next FROM sequences WHERE category = \'client\' AND year = -1' )['next'] === 21;
} )() );
check( 'a file raised from the version before that has no row of the logbook and no number of a client that was deleted gets the counter above the highest id alone: ids 1 to 7, the first client made has the id 8', ( static function(): bool {

	[ , $home, $d ] = cwWorld( 'raised-plain' );
	cwSignIn( $d, 'admin@example.org' );

	for( $n = 1; $n <= 7; $n++ )
		cwClient( $d, [ 'name' => 'C'. $n ] );

	\Nino\Modules\Crm\Db::exec( $d, 'DELETE FROM logbook' );
	$raised = cwOlder( $d, $home );

	return cwClient( $raised, [ 'name' => 'After' ] ) === 8;
} )() );
check( 'the test phase begins the numbers of the clients anew and leaves their ids: the counter of the ids is the one row of the sequences that stays, the first client after it has the number K-0001 and an id above every id before, and a request that read an id before the run - a second process, asked after the run and after the new client - writes no row for the client that has the number of the one before', ( static function() use ( $where ): bool {

	[ , $home, $e ] = cwWorld( 'wipe-ids' );
	cwSignIn( $e, 'admin@example.org' );
	cwClient( $e, [ 'name' => 'W1' ] );
	$old = cwClient( $e, [ 'name' => 'W2' ] );
	$wiped = cwAnswer( $e, 'crm/wipe', [ 'confirm' => CW_WIPE_WORD ] );
	$kept = (int) ( \Nino\Modules\Crm\Db::row( $e, 'SELECT next FROM sequences WHERE category = \'client\' AND year = -1' )['next'] ?? 0 );
	$next = cwBody( $e, 'crm-clients/save', [ 'name' => 'After the wipe' ] )['client'] ?? [];
	$signal = $home. '/after-wipe';
	$late = cwStart( 'log-worker', $home, [ $signal, (string) $old ] );
	$answered = cwEnd( $late );

	return trim( CW_WIPE_WORD ) !== '' && $wiped === '200 -' && $kept === $old + 1 && ( $next['id'] ?? 0 ) === $old + 1 && ( $next['number'] ?? '' ) === 'K-0001' && cwCount( $e, 'sequences' ) === 1 && $answered === 'client'
		&& cwCount( $e, 'logbook', 'client_id = '. $old ) === 0 && cwCount( $e, 'logbook', 'client_id = '. ( $old + 1 ) ) === 1;
} )() );
check( 'a listener of a hook that throws is caught with one warning and has no answer - null stands in its place, the answers of the others are there - and the name of a hook that is no path of lower case words asks nobody and is an exception', ( static function() use ( &$c ): bool {

	\Nino\Callbacks::registerCallback( $c, '/crm/test/asked', static function( array &$appData, array &$argument ): array { return [ 'said' => 'one' ]; } );
	\Nino\Callbacks::registerCallback( $c, '/crm/test/asked', static function( array &$appData, array &$argument ): array { throw new \DomainException( 'secret words' ); } );
	\Nino\Callbacks::registerCallback( $c, '/crm/test/asked', static function( array &$appData, array &$argument ): array { return [ 'said' => 'three' ]; } );
	ninoWarnings();
	try {
		$answers = \Nino\Modules\Crm\Api::asked( $c, '/crm/test/asked', [ 'said' => '' ] );
	}
	catch( \Throwable ) {
		return false;
	}

	$warned = ninoWarnings();
	$bad = 0;

	foreach( [ '', 'crm/test', '/Crm/Test', '/crm//x', '/crm/x/', "/crm/x\n", '/crm/x y' ] as $hook )
		try {
			\Nino\Modules\Crm\Api::asked( $c, $hook, [] );
		}
		catch( \InvalidArgumentException ) {
			$bad++;
		}

	return $answers === [ [ 'said' => 'one' ], null, [ 'said' => 'three' ] ] && count( $warned ) === 1 && str_contains( $warned[0], 'DomainException' ) === true && str_contains( $warned[0], 'secret' ) === false && $bad === 7;
} )() );
check( 'a listener of a hook that returns a value that is neither null nor an array - false, true, a number, a text, an object - has no answer: null stands in its place with a warning that names the hook and the kind of the value, never the value; a return of null is the argument as the listener left it, an array is the answer, a failure that ends the request is thrown on, and the answers keep the places of the listeners', ( static function() use ( &$c ): bool {

	$values = [ 'false' => [ false, 'boolean' ], 'true' => [ true, 'boolean' ], 'a number' => [ 5, 'integer' ], 'a float' => [ 1.5, 'double' ], 'a text' => [ 'sesame-seed', 'string' ], 'an object' => [ new \ArrayObject( [ 'sesame' => 1 ] ), 'object' ] ];
	$seen = [];

	foreach( $values as $label => [ $value, $kind ] ) {

		$hook = '/crm/test/value-'. substr( md5( $label ), 0, 6 );
		\Nino\Callbacks::registerCallback( $c, $hook, static function( array &$appData, array &$argument ): array { return [ 'said' => 'one' ]; } );
		\Nino\Callbacks::registerCallback( $c, $hook, static function( array &$appData, array &$argument ) use ( $value ): mixed { $argument['said'] = 'changed'; return $value; } );
		\Nino\Callbacks::registerCallback( $c, $hook, static function( array &$appData, array &$argument ): mixed { $argument['said'] = 'by reference'; return null; } );
		\Nino\Callbacks::registerCallback( $c, $hook, static function( array &$appData, array &$argument ): array { return [ 'said' => 'four' ]; } );
		ninoWarnings();
		$answers = \Nino\Modules\Crm\Api::asked( $c, $hook, [ 'said' => '' ] );
		$warned = ninoWarnings();
		$seen[$label] = $answers === [ [ 'said' => 'one' ], null, [ 'said' => 'by reference' ], [ 'said' => 'four' ] ] && count( $warned ) === 1 && str_contains( $warned[0], $hook ) === true && str_contains( $warned[0], $kind ) === true && str_contains( $warned[0], 'sesame' ) === false;
	}

	$hook = '/crm/test/value-failure';
	$later = 0;
	\Nino\Callbacks::registerCallback( $c, $hook, static function( array &$appData, array &$argument ): mixed { throw new \Nino\Failure( 'the request ends', __FILE__, __LINE__ ); } );
	\Nino\Callbacks::registerCallback( $c, $hook, static function( array &$appData, array &$argument ) use ( &$later ): mixed { $later++; return []; } );
	$ended = false;

	try {
		\Nino\Modules\Crm\Api::asked( $c, $hook, [] );
	}
	catch( \Nino\Failure ) {
		$ended = true;
	}

	return array_values( array_unique( $seen ) ) === [ true ] && count( $seen ) === count( $values ) && $ended === true && $later === 0 && ninoWarnings() === [];
} )() );
check( 'the restore of an older copy: the counter of the ids is lifted to the one of the live file, whatever the copy says (a copy of this version brings its own counter, a copy of the version before has none), so that the first client made after it has an id above every id the file had given before - the one of a client that was deleted too - and a screen that still shows a client of before is told that there is none', ( static function(): bool {

	[ , $home, $f ] = cwWorld( 'restored' );
	cwSignIn( $f, 'admin@example.org' );
	cwClient( $f, [ 'name' => 'R1' ] );
	cwClient( $f, [ 'name' => 'R2' ] );
	$live = \Nino\Filesystem::path( $f, \Nino\Modules\Crm\Db::FILE );
	$copies = [ 'this version' => $home. '/copy-this.sqlite', 'the version before' => $home. '/copy-before.sqlite' ];

	foreach( $copies as $path )
		\Nino\Modules\Crm\Db::backup( $live, $path, \Nino\Modules\Crm\Db::held( $f ) );

	// A copy of the version before: its schema says 1, it has no counter and no column division
	$old = new \PDO( 'sqlite:'. $copies['the version before'] );
	$old->exec( 'DELETE FROM sequences WHERE category = \'client\' AND year = -1' );
	$old->exec( 'ALTER TABLE clients DROP COLUMN division' );
	$old->exec( 'ALTER TABLE project_states DROP COLUMN division' );
	$old->exec( 'UPDATE schema_versions SET version = 1 WHERE package = \'crm\'' );
	$old = null;

	// What happens after the copies: two clients more, the second deleted - the counter of the file is at 5
	cwClient( $f, [ 'name' => 'R3' ] );
	$r4 = cwClient( $f, [ 'name' => 'R4' ] );
	cwAnswer( $f, 'crm-clients/delete', [ 'id' => $r4, 'confirm' => 'K-0004' ] );
	$stage = $home. '/stage';
	mkdir( $stage. '/data', 0755, true );
	$results = [];
	$stale = null;

	foreach( $copies as $label => $path ) {

		copy( $path, $stage. '/data/crm.sqlite' );
		$args = [ 'dataDir' => dirname( $live ), 'staging' => $stage ];
		$answer = \Nino\Modules\Crm::restore( $f, $args );
		\Nino\Modules\Crm\Db::close( $f );
		\Nino\Modules\Crm\Settings::release( $f );
		$f = cwRequest( $home, [ './crm-probe/domain' => true ] );
		cwSignIn( $f, 'admin@example.org' );
		$highest = (int) \Nino\Modules\Crm\Db::row( $f, 'SELECT MAX( id ) AS m FROM clients' )['m'];
		$new = cwClient( $f, [ 'name' => 'After '. $label ] );
		$results[$label] = [ $answer, $highest, $new ];

		// The screen that showed R3 before the first restore reads and deletes with what it knows: the id and the number it was shown
		if( $stale === null )
			$stale = [ cwAnswer( $f, 'crm-clients/get', [ 'id' => 3 ] ), cwAnswer( $f, 'crm-clients/delete', [ 'id' => 3, 'confirm' => 'K-0003' ] ), cwBody( $f, 'crm-clients/get', [ 'id' => $new ] )['client']['name'] ?? null ];
		is_file( $stage. '/data/crm.sqlite' ) === true && unlink( $stage. '/data/crm.sqlite' );
	}

	// Before the first restore the file has given the ids 1 to 4 (R4 was deleted); the first restore brings back the copy with R1 and R2 alone, and the client made after it has the id 5. The second restore brings back a copy of
	// the version before with R1 and R2 alone, and the file it replaces has given the ids up to 5: the next client has the id 6
	return $results['this version'] === [ 'restored', 2, 5 ] && $results['the version before'] === [ 'restored', 2, 6 ] && $stale === [ '404 crm_clients_unknown', '404 crm_clients_unknown', 'After this version' ];
} )() );

echo "The counters of the clients at a restore\n";

check( 'the restore of an older copy lifts the counter of the numbers of the clients to the live file\'s, as it does the ids: the client made after it has a number above every number the file had given - the number of the client the restore took away among them -, and a screen that still shows that client makes no project for the one made after the restore', ( static function(): bool {

	[ $f, $home, $live, $copy ] = cwRestoring( 'numbers' );
	$answer = cwRestored( $f, $home, $live, $copy );
	$new = cwBody( $f, 'crm-clients/save', [ 'name' => 'After' ] )['client'] ?? [];
	$stale = cwPost( $f, 'elements/save', [ 'type' => 'crm-projects', 'uri' => '', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'For R3', 'client' => 'K-0003' ] ] );
	$fresh = cwPost( $f, 'elements/save', [ 'type' => 'crm-projects', 'uri' => '', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'For the new one', 'client' => 'K-0004' ] ] );

	return $answer === 'restored' && ( $new['number'] ?? '' ) === 'K-0004' && $stale[0] >= 400 && $fresh[0] === 200 && count( \Nino\Elements::queryElements( $f, '/crm-projects', [], '*', [] ) ) === 1;
} )() );
check( 'the restore onto a live file that holds no table - one that is not there or one that is empty - has nothing to lift the counters to and no gap: the client made after it has the id and the number the copy gives next', ( static function(): bool {

	$out = [];

	foreach( [ 'absent' => null, 'empty' => '' ] as $label => $content ) {

		[ $f, $home, $live, $copy ] = cwRestoring( 'bare-'. $label );
		\Nino\Modules\Crm\Db::close( $f );
		\Nino\Modules\Crm\Settings::release( $f );

		foreach( [ '', '-wal', '-shm', '-journal' ] as $suffix )
			is_file( $live. $suffix ) === true && unlink( $live. $suffix );

		if( $content !== null )
			file_put_contents( $live, $content );

		$f = cwRequest( $home, [ './crm-probe/domain' => true ] );
		cwSignIn( $f, 'admin@example.org' );
		$answer = cwRestored( $f, $home, $live, $copy );
		$new = cwBody( $f, 'crm-clients/save', [ 'name' => 'After' ] )['client'] ?? [];
		$out[$label] = [ $answer, $new['id'] ?? 0, $new['number'] ?? '' ];
	}

	return $out === [ 'absent' => [ 'restored', 3, 'K-0003' ], 'empty' => [ 'restored', 3, 'K-0003' ] ];
} )() );
check( 'a live file that still opens and whose counters cannot be read is raised by a gap: the client made after the restore has an id and a number far above the copy\'s', ( static function(): bool {

	[ $f, $home, $live, $copy ] = cwRestoring( 'gap' );
	\Nino\Modules\Crm\Db::exec( $f, 'DROP TABLE sequences' );
	$answer = cwRestored( $f, $home, $live, $copy );
	$new = cwBody( $f, 'crm-clients/save', [ 'name' => 'After' ] )['client'] ?? [];

	return $answer === 'restored' && ( $new['id'] ?? 0 ) >= 1000000 && (int) substr( (string) ( $new['number'] ?? '' ), 2 ) >= 1000000;
} )() );
check( 'a client that the live file gives between the look and the copy - made by a process of its own while the copy is raised - is found by a second look: the copy is raised to it, and the client made after the restore has an id and a number above the one of that client', ( static function(): bool {

	[ $f, $home, $live, $copy ] = cwRestoring( 'looks' );
	$between = [];
	$f['./crm/restore/at'] = static function( string $place ) use ( $home, &$between ): void {

		if( $place === 'raised' && $between === [] )
			$between[] = cwEnd( cwStart( 'add-worker', $home ) );
	};
	$answer = cwRestored( $f, $home, $live, $copy );
	$new = cwBody( $f, 'crm-clients/save', [ 'name' => 'After' ] )['client'] ?? [];

	return $answer === 'restored' && $between === [ '4 K-0004' ] && ( $new['id'] ?? 0 ) === 5 && ( $new['number'] ?? '' ) === 'K-0005';
} )() );
check( 'a live file that gives an id at every look is in use: the restore says held after five looks, writes nothing into it, and warns', ( static function(): bool {

	[ $f, $home, $live, $copy ] = cwRestoring( 'busy-ids' );
	$gave = 0;
	$f['./crm/restore/at'] = static function( string $place ) use ( $home, &$gave ): void {

		if( $place === 'raised' ) {
			cwEnd( cwStart( 'add-worker', $home ) );
			$gave++;
		}
	};
	ninoWarnings();
	$answer = cwRestored( $f, $home, $live, $copy );
	$warned = ninoWarnings();
	$names = array_column( \Nino\Modules\Crm\Db::rows( $f, 'SELECT name FROM clients ORDER BY id' ), 'name' );

	return $answer === 'kept' && $gave === 5 && $names === [ 'R1', 'R2', 'R3', 'In between', 'In between', 'In between', 'In between', 'In between' ] && count( $warned ) === 1 && str_contains( $warned[0], '(held)' ) === true;
} )() );
check( 'a live file that is no database at all is replaced by the copy, and the copy is raised by the gap as for a live file that cannot be read: the client made after the restore has an id and a number far above the copy\'s', ( static function(): bool {

	[ $f, $home, $live, $copy ] = cwRestoring( 'garbage' );
	\Nino\Modules\Crm\Db::close( $f );
	\Nino\Modules\Crm\Settings::release( $f );
	file_put_contents( $live, str_repeat( 'garbage ', 4096 ) );
	$f = cwRequest( $home, [ './crm-probe/domain' => true ] );
	cwSignIn( $f, 'admin@example.org' );
	$answer = cwRestored( $f, $home, $live, $copy );
	$new = cwBody( $f, 'crm-clients/save', [ 'name' => 'After' ] )['client'] ?? [];

	return $answer === 'restored' && ( $new['id'] ?? 0 ) >= 1000000 && (int) substr( (string) ( $new['number'] ?? '' ), 2 ) >= 1000000;
} )() );
check( 'a copy whose counters cannot be raised is not restored, however the live file is: the answer is kept, the live file is as it was, and the client of before is still there', ( static function(): bool {

	[ $f, $home, $live, $copy ] = cwRestoring( 'no-raise' );
	ninoWarnings();
	$answer = cwRestored( $f, $home, $live, $copy, static function( string $staged ): void {

		$db = new \PDO( 'sqlite:'. $staged );
		$db->exec( 'CREATE TRIGGER no_raise BEFORE INSERT ON sequences BEGIN SELECT RAISE( ABORT, \'no\' ); END' );
	} );
	$warned = ninoWarnings();
	$names = array_column( \Nino\Modules\Crm\Db::rows( $f, 'SELECT name FROM clients ORDER BY id' ), 'name' );

	return $answer === 'kept' && $names === [ 'R1', 'R2', 'R3' ] && count( $warned ) === 1;
} )() );

echo "What the surface answers\n";

check( 'a client is ready where its master data are complete for an invoice, and the card and the list say it the same way: ready is a flag in the answer of crm-clients/get and of each row of crm-clients/list, false for a name alone and true for a name with street, postcode and town', ( static function() use ( &$c ): bool {

	$bare = cwClient( $c, [ 'name' => 'Bare' ] );
	$whole = cwClient( $c, [ 'name' => 'Whole', 'street' => 'Weg 1', 'zip' => '12345', 'city' => 'Berlin', 'country' => 'DE' ] );
	$card = static fn( int $id ): mixed => cwBody( $c, 'crm-clients/get', [ 'id' => $id ] )['client']['ready'] ?? null;
	$rows = array_column( cwBody( $c, 'crm-clients/list' )['clients'] ?? [], 'ready', 'id' );

	return $card( $bare ) === false && $card( $whole ) === true && ( $rows[$bare] ?? null ) === false && ( $rows[$whole] ?? null ) === true && count( array_filter( $rows, 'is_bool' ) ) === count( $rows );
} )() );
check( 'a plain answer of the surface is text, kept by no cache, with the status that was given - and a status that is none (below 100, above 599) is the answer 500 with a warning for the programmer, and never a status the server cannot say', ( static function(): bool {

	$answer = static function( int $status ): array {
		$request = [];
		$warnings = [];
		ninoWarnings();
		\Nino\Modules\Crm\Surface::plain( $request, $status, 'Not Found' );
		$warnings = ninoWarnings();

		return [ $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['header']['Content-Type'], $request['/nino/http/response']['header']['Cache-Control'], $request['/nino/http/response']['body'], count( $warnings ) ];
	};

	return $answer( 404 ) === [ 404, 'text/plain; charset=utf-8', 'no-store', 'Not Found', 0 ] && $answer( 0 )[0] === 500 && $answer( 0 )[3] !== 'Not Found' && $answer( 0 )[4] === 1 && $answer( 600 )[0] === 500 && $answer( -3 )[0] === 500 && $answer( 99 )[0] === 500 && $answer( 599 )[0] === 599 && $answer( 100 )[0] === 100;
} )() );

echo "What a package asks before it writes\n";

check( 'Projects::exists() reads the disk at the time of the call: a project is there once it is made and is gone as soon as another request deleted it - though this request read it before and kept it -, an id that is none and an id nobody has are false, and a type file that cannot be read is no answer but the exception', ( static function() use ( &$c, $where ): bool {

	$made = cwBody( $c, 'elements/save', [ 'type' => 'crm-projects', 'uri' => '', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Album', 'client' => 'K-0005' ] ] );
	$id = \Nino\Elements::getElementUriFromUri( (string) ( $made['element']['.uri'] ?? '' ) );
	$seen = [ $id !== '' && \Nino\Modules\Crm\Projects::get( $c, $id ) !== null, \Nino\Modules\Crm\Projects::exists( $c, $id ) ];
	$other = cwRequest( ninoSandboxDir( $c ), [ './crm-probe/domain' => true ] );
	cwSignIn( $other, 'admin@example.org' );
	$deleted = cwAnswer( $other, 'elements/delete', [ 'type' => 'crm-projects', 'uri' => $id ] );
	$after = [ \Nino\Modules\Crm\Projects::exists( $c, $id ), \Nino\Modules\Crm\Projects::exists( $c, '' ), \Nino\Modules\Crm\Projects::exists( $c, '../x' ), \Nino\Modules\Crm\Projects::exists( $c, '99999999' ) ];

	$file = \Nino\Filesystem::path( $c, '/elements/crm-projects.php' );
	$kept = (string) file_get_contents( $file );
	$thrown = '';
	file_put_contents( $file, '<?php return "unreadable";' );

	try {
		\Nino\Modules\Crm\Projects::exists( $c, '1' );
	}
	catch( \Throwable $e ) {
		$thrown = get_class( $e );
	}

	file_put_contents( $file, $kept );

	return $seen === [ true, true ] && $deleted === '200 -' && $after === [ false, false, false, false ] && $thrown !== '';
} )() );
check( 'Wipe::unfinished() is true of the moment a package writes where it is asked inside Db::transaction(): false while no run is open, true where the row of a run stands, and a run waits for the lock', ( static function() use ( &$c ): bool {

	$ask = static fn(): bool => (bool) \Nino\Modules\Crm\Db::transaction( $c, static fn(): bool => \Nino\Modules\Crm\Wipe::unfinished( $c ) );
	$free = $ask();
	\Nino\Modules\Crm\Db::exec( $c, 'INSERT INTO settings ( key, value ) VALUES ( \'wiping.run\', \'x\' )' );
	$open = $ask();
	$refused = \Nino\Modules\Crm\Clients::add( $c, [ 'name' => 'During the run' ] );
	\Nino\Modules\Crm\Db::exec( $c, 'DELETE FROM settings WHERE key = \'wiping.run\'' );

	return $free === false && $open === true && $refused === 'wiping' && $ask() === false;
} )() );
check( 'Projects::exists() throws wherever nobody knows which projects there are, as elementIds() says null: the type file is not there, answers false, a number, a text, an array without a model, with an empty one, with a bucket that is no list or an element that is none - never "there" and never "gone" - and a file that is no php is the kernel\'s own error; with the list in order it answers true and false', ( static function() use ( &$c ): bool {

	$file = \Nino\Filesystem::path( $c, '/elements/crm-projects.php' );
	$made = cwBody( $c, 'elements/save', [ 'type' => 'crm-projects', 'uri' => '', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Known', 'client' => 'K-0005' ] ] );
	$kept = (string) file_get_contents( $file );
	$id = \Nino\Elements::getElementUriFromUri( (string) ( $made['element']['.uri'] ?? '' ) );
	$forms = [ 'false' => '<?php return false;', 'number' => '<?php return 5;', 'text' => '<?php return \'x\';', 'empty array' => '<?php return [];', 'no model' => '<?php return [ \'title\' => \'Projekte\' ];', 'empty model' => '<?php return [ \'model\' => [], \'*\' => [] ];', 'no bucket for all' => '<?php return [ \'title\' => \'x\', \'model\' => [ \'title\' => [ \'type\' => \'string\' ] ] ];',
		'bucket that is no list' => '<?php return [ \'model\' => [ \'title\' => \'x\' ], \'*\' => \'x\' ];', 'element that is none' => '<?php return [ \'model\' => [ \'title\' => \'x\' ], \'*\' => [ \'00001\' => \'x\' ] ];', 'missing' => null ];
	$results = [];

	foreach( $forms as $form => $code ) {

		if( $code === null )
			rename( $file, $file. '.aside' );
		else
			file_put_contents( $file, $code );

		clearstatcache();
		$fresh = cwRequest( ninoSandboxDir( $c ), [ './crm-probe/domain' => true ] );

		try {
			$results[$form] = [ 'answered', \Nino\Modules\Crm\Projects::exists( $fresh, $id ) ];
		}
		catch( \RuntimeException $e ) {
			$results[$form] = [ 'threw' ];
		}

		if( $code === null )
			rename( $file. '.aside', $file );
		else
			file_put_contents( $file, $kept );

		clearstatcache();
	}

	$bad = [];

	foreach( $results as $form => $result )
		if( $result !== [ 'threw' ] )
			$bad[] = $form;

	file_put_contents( $file, '<?php this is no php {' );
	clearstatcache();
	$syntax = '';

	try {
		\Nino\Modules\Crm\Projects::exists( cwRequest( ninoSandboxDir( $c ), [ './crm-probe/domain' => true ] ), $id );
	}
	catch( \Throwable $e ) {
		$syntax = $e instanceof \RuntimeException ? 'runtime' : get_class( $e );
	}

	file_put_contents( $file, $kept );
	clearstatcache();
	$ok = cwRequest( ninoSandboxDir( $c ), [ './crm-probe/domain' => true ] );

	return $bad === [] && $syntax === 'ParseError' && $id !== '' && \Nino\Modules\Crm\Projects::exists( $ok, $id ) === true && \Nino\Modules\Crm\Projects::exists( $ok, '99999999' ) === false;
} )() );
check( 'Logbook::add() refuses an entry for a project where nobody knows which projects there are - the type file is not there, has no model, answers false, has no bucket for all - answers project and writes no line; where the projects can be read the line is written', ( static function() use ( &$c ): bool {

	$file = \Nino\Filesystem::path( $c, '/elements/crm-projects.php' );
	$kept = (string) file_get_contents( $file );
	preg_match( '/\'(\d{5})\'\s*=>/', $kept, $found );
	$id = (string) ( $found[1] ?? '' );
	$entry = [ 'source' => 'crm-probe', 'kind' => 'probe-happened', 'project' => $id, 'data' => [ 'label' => 'x' ] ];
	$forms = [ 'missing' => null, 'no model' => '<?php return [ \'title\' => \'Projekte\' ];', 'false' => '<?php return false;', 'no bucket for all' => '<?php return [ \'model\' => [ \'title\' => [ \'type\' => \'string\' ] ] ];' ];
	$before = (int) \Nino\Modules\Crm\Db::row( $c, 'SELECT COUNT(*) AS n FROM logbook' )['n'];
	$answers = [];

	foreach( $forms as $form => $code ) {

		if( $code === null )
			rename( $file, $file. '.aside' );
		else
			file_put_contents( $file, $code );

		clearstatcache();
		$fresh = cwRequest( ninoSandboxDir( $c ), [ './crm-probe/domain' => true ] );
		$answers[$form] = \Nino\Modules\Crm\Logbook::add( $fresh, $entry );

		if( $code === null )
			rename( $file. '.aside', $file );
		else
			file_put_contents( $file, $kept );

		clearstatcache();
	}

	$after = (int) \Nino\Modules\Crm\Db::row( $c, 'SELECT COUNT(*) AS n FROM logbook' )['n'];
	$ok = \Nino\Modules\Crm\Logbook::add( cwRequest( ninoSandboxDir( $c ), [ './crm-probe/domain' => true ] ), $entry );

	return $id !== '' && array_values( array_unique( $answers ) ) === [ 'project' ] && $after === $before && is_array( $ok ) === true;
} )() );
check( 'a package that answers denied from the write of its switch is the 403 not_allowed at the switch, as the guard says it, with nothing written; any other text is the 500 crm_notify_write, and a switch that is written is 200', ( static function() use ( &$c ): bool {

	$c['./crm-probe/switch'] = false;
	$c['./crm-probe/switch-denied'] = true;
	[ $status, $body ] = cwPost( $c, 'crm/notifications-save', [ 'probe_owner' => '1' ] );
	$denied = [ $status, $body['code'] ?? '', $body['field'] ?? '', $c['./crm-probe/switch'] ];
	$c['./crm-probe/switch-denied'] = false;
	$c['./crm-probe/switch-fails'] = true;
	$failed = cwAnswer( $c, 'crm/notifications-save', [ 'probe_owner' => '1' ] );
	$c['./crm-probe/switch-fails'] = false;
	$done = cwAnswer( $c, 'crm/notifications-save', [ 'probe_owner' => '1' ] );

	return $denied === [ 403, 'not_allowed', 'probe_owner', false ] && $failed === '500 crm_notify_write' && $done === '200 -' && $c['./crm-probe/switch'] === true;
} )() );

echo "The daily backup\n";

[ $project, $where, $k ] = cwWorld( 'daily' );
$archive = static fn( string $day ): string => ninoSandboxDir( $k ). '/private/.backups/'. $day. '.php';
$today = date( 'Y-m-d' );

check( 'the first request of a day that the guard lets pass makes the archive of the day and the second does not touch it: the file of the first is the file after the second, byte for byte and in its time', ( static function() use ( &$k, $archive, $today ): bool {

	@unlink( $archive( $today ) );
	cwSignIn( $k, 'admin@example.org' );
	$first = cwAnswer( $k, 'crm-clients/list' );
	clearstatcache();
	is_file( $archive( $today ) ) === true && touch( $archive( $today ), time() - 3600 );
	clearstatcache();
	$made = is_file( $archive( $today ) ) === true ? [ sha1_file( $archive( $today ) ), filemtime( $archive( $today ) ), filesize( $archive( $today ) ) ] : null;
	$second = cwAnswer( $k, 'crm-clients/list' );
	clearstatcache();

	return $first === '200 -' && $second === '200 -' && $made !== null && $made === [ sha1_file( $archive( $today ) ), filemtime( $archive( $today ) ), filesize( $archive( $today ) ) ];
} )() );
check( 'a request the guard refuses makes no archive: no token, no session, and an account without the permission of the CRM', ( static function() use ( &$k, $archive, $today ): bool {

	$made = [];

	foreach( [ [ 'admin@example.org', [ 'token' => '' ] ], [ '', [] ], [ 'plain@example.org', [] ] ] as [ $who, $o ] ) {
		@unlink( $archive( $today ) );
		cwSignIn( $k, $who );
		cwAnswer( $k, 'crm-clients/list', [], $o );
		clearstatcache();
		$made[] = is_file( $archive( $today ) );
	}

	cwSignIn( $k, 'admin@example.org' );

	return $made === [ false, false, false ];
} )() );
check( 'a project that switched the backups off gets no archive and no failure', ( static function() use ( &$k, $archive, $today ): bool {

	@unlink( $archive( $today ) );
	$k['/nino/admin/backups'] = false;
	ninoWarnings();
	$answer = cwAnswer( $k, 'crm-clients/list' );
	unset( $k['/nino/admin/backups'] );
	clearstatcache();

	return $answer === '200 -' && is_file( $archive( $today ) ) === false && ninoWarnings() === [];
} )() );
check( 'a restore that holds the lock of the daily backup does not make the request wait: the request is answered at once, no archive is made, and the next request after the restore makes it', ( static function() use ( &$k, $where, $archive, $today ): bool {

	@unlink( $archive( $today ) );
	$signal = $where. '/restoring';
	$holder = cwStart( 'lock-worker', $where, [ $signal, '0' ] );
	$held = cwWaitFile( $signal. '-held' );
	$from = microtime( true );
	$answer = cwAnswer( $k, 'crm-clients/list' );
	$took = microtime( true ) - $from;
	clearstatcache();
	$none = is_file( $archive( $today ) ) === false;
	touch( $signal. '-release' );
	cwEnd( $holder );
	$after = cwAnswer( $k, 'crm-clients/list' );
	clearstatcache();

	return $held === true && $answer === '200 -' && $took < 3.0 && $none === true && $after === '200 -' && is_file( $archive( $today ) ) === true;
} )() );

echo "The backup\n";

check( 'a backup of a file that cannot be copied lets go of the connections of the request before the callback throws - the connection of the core and the reader of the settings -, so that the kernel which packs the file as it lies opens it beside none; a backup that goes through keeps them', ( static function() use ( $where ): bool {

	[ , $home, $g ] = cwWorld( 'backup' );
	cwSignIn( $g, 'admin@example.org' );
	cwClient( $g, [ 'name' => 'Backed' ] );
	\Nino\Modules\Crm\Settings::readOnly( $g, 'seller_name' );
	$staging = $home. '/backup-staging';
	mkdir( $staging, 0755, true );
	$args = [ 'dataDir' => dirname( \Nino\Filesystem::path( $g, \Nino\Modules\Crm\Db::FILE ) ), 'staging' => $staging ];

	\Nino\Modules\Crm::callbackBackup( $g, $args );
	$kept = count( \Nino\Modules\Crm\Db::held( $g ) ) === 2;
	unlink( $staging. '/crm.sqlite' );

	// A file of the copy in its way: the callback throws
	touch( $staging. '/crm.sqlite' );
	$thrown = '';

	try {
		\Nino\Modules\Crm::callbackBackup( $g, $args );
	}
	catch( \PDOException $e ) {
		$thrown = $e->getMessage();
	}

	return $kept === true && $thrown !== '' && \Nino\Modules\Crm\Db::held( $g ) === [] && isset( $g['./crm/db/connections'] ) === false && isset( $g['./crm/settings/reader'] ) === false;
} )() );

echo "The permission of a package that a run asks\n";

[ $project, $where, $h ] = cwWorld( 'perm' );
cwSignIn( $h, 'admin@example.org' );
$lone = cwClient( $h, [ 'name' => 'Lone' ] );

check( 'the refusal of a deletion and of the test phase names the package whose permission the account lacks: an account that holds the CRM and the Elements panel is refused for the package of the suite, one that holds the CRM alone for the core (the Elements panel is the core\'s) and the package, and the first token of the answer is the code that was', ( static function() use ( &$h, $lone ): bool {

	$out = [];

	foreach( [ 'elements@example.org' => 'crm-probe', 'crm@example.org' => 'crm, crm-probe' ] as $who => $named ) {

		cwSignIn( $h, $who );
		[ $status, $body ] = cwPost( $h, 'crm-clients/delete', [ 'id' => $lone, 'confirm' => 'K-0001' ] );
		[ $wiped, $wipeBody ] = cwPost( $h, 'crm/wipe', [ 'confirm' => CW_WIPE_WORD ] );
		$out[] = [ $status, $body['code'] ?? '', $body['params'] ?? [], $wiped, $wipeBody['code'] ?? '', $wipeBody['params'] ?? [] ] === [ 403, 'crm_clients_delete_perm', [ $named ], 403, 'crm_wipe_perm', [ $named ] ];
	}

	cwSignIn( $h, 'admin@example.org' );

	return $out === [ true, true ] && \Nino\Modules\Crm\Clients::get( $h, $lone ) !== null;
} )() );
check( 'the sentence of the refusal has a place for the package in both languages', ( static function() use ( $source ): bool {

	$ok = true;

	foreach( [ 'en_US', 'de_DE' ] as $locale ) {
		$words = (array) include $source. '/text/'. $locale. '.php';
		$ok = $ok && substr_count( (string) ( $words['[[/_admin/error/crm_wipe_perm]]'] ?? '' ), '%s' ) === 1 && substr_count( (string) ( $words['[[/_admin/error/crm_clients_delete_perm]]'] ?? '' ), '%s' ) === 1;
	}

	return $ok;
} )() );
check( 'Wipe::lacking() is the packages whose permission an account lacks, each once, in the order they are asked, and none for an account that holds them all', ( static function() use ( &$h ): bool {

	$out = [];

	foreach( [ 'admin@example.org', 'elements@example.org', 'crm@example.org', 'plain@example.org' ] as $who ) {
		cwSignIn( $h, $who );
		$out[$who] = \Nino\Modules\Crm\Wipe::lacking( $h );
	}

	cwSignIn( $h, 'admin@example.org' );

	return $out === [ 'admin@example.org' => [], 'elements@example.org' => [ 'crm-probe' ], 'crm@example.org' => [ 'crm', 'crm-probe' ], 'plain@example.org' => [ 'crm', 'crm-probe' ] ];
} )() );

echo "A deletion where the database is busy\n";

check( 'a run of the deletion that says busy is asked once more every tenth of a second for as long as the wait is - two seconds - and answers busy then: it is asked at least ten times and at most twenty-five, and a run that stops being busy is the answer of that ask; a run that says anything else is asked once; a file that is held for longer than the connection waits - the exception of the database - is busy where the run has deleted nothing yet, is stopped (and asked once) where it has begun, and is the exception where it is another failure of the database, begun or not', ( static function(): bool {

	$ask = static function( callable $run, callable $untouched ): array {

		$calls = 0;
		$started = microtime( true );

		try {
			$answer = \Nino\Modules\Crm\Erasure::retried( static function() use ( &$calls, $run ): array|string { $calls++; return $run( $calls ); }, $untouched );
		}
		catch( \PDOException $e ) {
			$answer = 'thrown';
		}

		return [ $answer, $calls, microtime( true ) - $started ];
	};
	$failure = static function( int $code ): \PDOException {

		$e = new \PDOException( 'the database failed' );
		$e->errorInfo = [ 'HY000', $code, 'the database failed' ];

		return $e;
	};

	$clean = static fn(): bool => true;
	$begun = static fn(): bool => false;
	$busy = $ask( static fn( int $call ): string => 'busy', $clean );
	$settles = $ask( static fn( int $call ): array|string => $call < 4 ? 'busy' : [ 'number' => 'K-0001' ], $clean );
	$once = [ $ask( static fn( int $call ): string => 'lock', $clean ), $ask( static fn( int $call ): array|string => [ 'number' => 'K-0001' ], $clean ) ];
	$held = [ $ask( static function( int $call ) use ( $failure ): never { throw $failure( 5 ); }, $clean ), $ask( static function( int $call ) use ( $failure ): never { throw $failure( 6 ); }, $clean ),
		$ask( static function( int $call ) use ( $failure ): never { throw $failure( 5 ); }, $begun ), $ask( static function( int $call ) use ( $failure ): never { throw $failure( 6 ); }, $begun ),
		$ask( static function( int $call ) use ( $failure ): never { throw $failure( 1 ); }, $clean ), $ask( static function( int $call ) use ( $failure ): never { throw $failure( 1 ); }, $begun ) ];

	return $busy[0] === 'busy' && $busy[1] >= 10 && $busy[1] <= 25 && $busy[2] >= \Nino\Modules\Crm\Erasure::WAIT / 1000 && $busy[2] < 4.0
		&& $settles[0] === [ 'number' => 'K-0001' ] && $settles[1] === 4 && $once[0][1] === 1 && $once[0][0] === 'lock' && $once[1][1] === 1
		&& $held[0][0] === 'busy' && $held[1][0] === 'busy' && $held[2][0] === 'stopped' && $held[2][1] === 1 && $held[3][0] === 'stopped' && $held[3][1] === 1
		&& $held[4][0] === 'thrown' && $held[4][1] === 1 && $held[5][0] === 'thrown' && $held[5][1] === 1;
} )() );

check( 'a package cannot enter the word stopped as the reason it refuses the deletion of a client with - it is the word of a run that is half done, and a refusal that took its place would be told as "the client is deleted" -: the entry is refused with a warning, and a reason of another word is entered', ( static function(): bool {

	[ , , $e ] = cwWorld( 'reserved' );
	ninoWarnings();
	$spec = [ 'package' => 'crm-probe', 'count' => [ \Nino\Modules\CrmProbe\Domain::class, 'count' ], 'answer' => [ 409, 'a row of the probe is fixed', 'crm_probe_fixed' ] ];
	$refused = \Nino\Modules\Crm\Erasure::add( $e, $spec + [ 'key' => 'stopx', 'reason' => 'stopped' ] );
	$warned = ninoWarnings();
	$entered = \Nino\Modules\Crm\Erasure::add( $e, $spec + [ 'key' => 'stopy', 'reason' => 'probefine' ] );
	ninoWarnings();

	return $refused === false && count( $warned ) === 1 && $entered === true && in_array( 'stopy', array_keys( \Nino\Modules\Crm\Erasure::entered( $e ) ), true ) === true && in_array( 'stopx', array_keys( \Nino\Modules\Crm\Erasure::entered( $e ) ), true ) === false;
} )() );

echo "What the suite leaves\n";

check( 'a run of this suite that ends before it is done - an exception that nothing catches - takes the features directory it made away with it, and touches no folder of another run: a folder of the same kind of name that is there stays', ( static function(): bool {

	$decoy = sys_get_temp_dir(). '/nino-crm-calls-features-'. bin2hex( random_bytes( 6 ) );
	mkdir( $decoy, 0755, true );
	$run = proc_open( [ PHP_BINARY, __FILE__, 'leak-probe' ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, null, [ 'NINO_ROOT' => $GLOBALS['root'] ] + getenv() );
	$said = (string) stream_get_contents( $pipes[1] );
	stream_get_contents( $pipes[2] );
	$code = proc_close( $run );
	$folder = trim( (string) strtok( $said, "\n" ) );
	$gone = str_starts_with( basename( $folder ), 'nino-crm-calls-features-' ) === true && is_dir( $folder ) === false;
	$kept = is_dir( $decoy );
	cwRemove( $decoy );

	return $gone === true && $kept === true && $code !== 0;
} )() );

}
catch( \Throwable $e ) {
	cwCrashed( 'what the core takes from the kernel', $e );
}

foreach( (array) ( $GLOBALS['cwSandboxes'] ?? [] ) as $folder )
	cwRemove( (string) $folder );

cwRemove( $features );

$done = [];
ninoDone( $done );

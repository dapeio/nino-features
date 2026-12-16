<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-exercises-smoke.php		The test of the feature CrmExercises, the exercises of the clients - the part that is the frame of the package: it turns on from nothing over a project whose features Basis, Members, Crm,
 *														Files and CrmPortal are on, enters the element type of the exercises and the whole schema of the package (every table, column, check, index and foreign key), and the actions elements/* of the
 *														endpoint of the CRM serve the type - with the right of the Elements panel, the guard of the two windows and a name of digits that stays text. The checks of the tables hold - what a
 *														row may be, and that a client with rows is not deleted behind the back of the package -, the deletion of a client and the test phase take the rows of the clients and nothing else (the
 *														library, the media with their links and the standard plans stay), the two lines of the status say what they are - the type missing or broken, the folder of the library missing, the
 *														index of Files that cannot be read (never "missing", nothing is made) - and Fix makes one folder and no second, and only for an account that may manage Files. The folder of the library is
 *														in no list of the folders of a client, with CrmFiles on and with it off. Every request goes the way a request of the site goes - the route, the guard of the token, the session, the permission,
 *														the endpoint /crm/api. One pin for each behaviour, over the structure and never the words. It travels with the feature and runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/CrmExercises/tests/crm-exercises-smoke.php
 *	       NINO_ROOT=../nino php features/CrmExercises/tests/crm-exercises-smoke.php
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
function exCopy( string $from, string $to ): void {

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
function exRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/*	The features directory of the suite: a folder of its own, made for the run, with copies of the features the package stands on and the package itself - never the folder of the catalogue	*/
$features = sys_get_temp_dir(). '/nino-crm-exercises-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Crm', 'Files', 'CrmPortal', 'CrmFiles', 'CrmExercises' ] as $name )
	exCopy( $catalogue. '/'. $name, $features. '/'. $name );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-exercises-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

/**	A word the packages ship, as their text file in the language of the project has it - the name of the folder of the library, the word that confirms the test phase; one that is not there or empty ends the run	*/
function exWord( string $file, string $key ): string {

	$word = ( (array) include $file )[$key] ?? null;

	if( is_string( $word ) === false || trim( $word ) === '' )
		throw new \RuntimeException( 'no text for '. $key. ' in '. $file );

	return $word;
}

define( 'EX_FOLDER_NAME', exWord( dirname( __DIR__ ). '/Surface/text/de_DE.php', 'exercises.folder-name' ) );
define( 'EX_FOLDER_NAME_EN', exWord( dirname( __DIR__ ). '/Surface/text/en_US.php', 'exercises.folder-name' ) );
define( 'EX_WIPE_WORD', exWord( dirname( __DIR__, 2 ). '/Crm/text/de_DE.php', '[[/_admin/crm/wipe/word]]' ) );

date_default_timezone_set( 'UTC' );

register_shutdown_function( static function() use ( $features ): void {
	exRemove( $features );
} );

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it, with the session of the account that is signed in
 *
 *	@param		string		$sandbox							The directory of the project
 *	@param		array|null	$session						What the session holds; null for a visitor
 *
 *	@return 	array
 */
function exRequest( string $sandbox, ?array $session = null ): array {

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

const EX_ACCOUNTS = [
	'admin@example.org'		=> [ 'admin password', [ '/*' ] ],
	'plain@example.org'		=> [ 'plain password', [] ],
	'crm@example.org'			=> [ 'crm password', [ '/_admin/crm/manage' ] ],
	'elements@example.org'	=> [ 'elements password', [ '/_admin/crm/manage', '/_admin/elements/manage' ] ],
];

/**
 *	A project with the features the package stands on and the package switched on, and the accounts of the suite
 *
 *	@param		string		$name
 *	@param		array 		$only					The features to switch on, in order
 *
 *	@return 	array											[ the directory of the project, the sessions of the accounts by their address ]
 */
function exWorld( string $name, array $only = [ 'basis', 'members', 'crm', 'files', 'crm-portal', 'crm-exercises' ] ): array {

	$project = ninoSandbox( $name );

	foreach( $only as $key )
		if( \Nino\Features::activate( $project, $key ) !== true )
			echo "FAIL  - the feature $key was not switched on\n";

	$where = ninoSandboxDir( $project );
	$a = exRequest( $where );
	$sessions = [];

	foreach( EX_ACCOUNTS as $mail => [ $password, $perms ] )
		\Nino\Auth::insertUser( $a, $mail, $password, $perms );

	foreach( EX_ACCOUNTS as $mail => [ $password ] ) {
		$b = exRequest( $where );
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
 *	@param		array 		$o						token (null: the token of the session; '' none), hook (a function the request is given once its modules have started)
 *
 *	@return 	array											[ status, body, the app data of the request, the raw json of the body ]
 */
function exPost( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	$a = exRequest( $where, $session );

	if( isset( $o['hook'] ) === true )
		$o['hook']( $a );

	$token = array_key_exists( 'token', $o ) === true ? (string) $o['token'] : \Nino\Csrf::getToken( $a );
	$server = [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json' ];

	if( $token !== '' )
		$server['HTTP_X_CSRF_TOKEN'] = $token;

	$request = ninoVisit( $a, '/crm/api', 'POST', $server );
	$request['/nino/http/request']['body'] = json_encode( [ 'action' => $action, 'data' => $data ] );

	$posted = $_POST;
	$_POST = [];

	try {
		\Nino\Http::response( $a, $request );
	}
	catch( \Throwable $e ) {

		// What a request that ends in an error is to the person: no answer of the package - the pins that expect one say it on their own lines
		$request['/nino/http/response']['statusCode'] = 599;
		$request['/nino/http/response']['body'] = [ 'thrown' => get_class( $e ). ': '. $e->getMessage() ];
	}
	finally {
		$_POST = $posted;
	}

	// What the page reads: the answer as json carries it
	$body = $request['/nino/http/response']['body'] ?? null;
	$json = is_array( $body ) === true ? (string) json_encode( $body ) : '';
	$body = $json !== '' ? json_decode( $json, true ) : $body;

	return [ (int) $request['/nino/http/response']['statusCode'], $body, $a, $json ];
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
 *	@return 	string										'409 elements_changed' - the status and the code ('-' for none)
 */
function exAnswer( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): string {

	[ $status, $body ] = exPost( $where, $session, $action, $data, $o );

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
function exBody( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	[ $status, $body ] = exPost( $where, $session, $action, $data, $o );

	return $status === 200 && is_array( $body ) === true ? $body : [];
}

/**
 *	Rows of the database of the CRM through the connection of the core, in a request of their own; the connection is let go afterwards
 *
 *	@param		string		$where
 *	@param		string		$sql
 *	@param		array 		$params
 *
 *	@return 	array
 */
function exRows( string $where, string $sql, array $params = [] ): array {

	$a = exRequest( $where );
	$rows = \Nino\Modules\Crm\Db::rows( $a, $sql, $params );
	\Nino\Modules\Crm\Db::close( $a );

	return $rows;
}

/**
 *	One statement on the database of the CRM, in a request of its own
 *
 *	@param		string		$where
 *	@param		string		$sql
 *	@param		array 		$params
 *
 *	@return 	string										'ok', or the class of what it threw
 */
function exRun( string $where, string $sql, array $params = [] ): string {

	$a = exRequest( $where );

	try {
		\Nino\Modules\Crm\Db::exec( $a, $sql, $params );
		$answer = 'ok';
	}
	catch( \PDOException $e ) {
		$answer = 'PDOException';
	}

	\Nino\Modules\Crm\Db::close( $a );

	return $answer;
}

/**
 *	The count of a table
 *
 *	@param		string		$where
 *	@param		string		$table
 *	@param		string		$condition
 *
 *	@return 	int
 */
function exCount( string $where, string $table, string $condition = '1' ): int {

	return (int) ( exRows( $where, 'SELECT COUNT(*) AS n FROM '. $table. ' WHERE '. $condition )[0]['n'] ?? -1 );
}


/**
 *	A piece of work in a request of its own, the connection of the core let go afterwards
 *
 *	@param		string		$where
 *	@param		callable	$work					( array &$appData ): mixed
 *
 *	@return 	mixed
 */
function exTx( string $where, callable $work ): mixed {

	$a = exRequest( $where );

	try {
		return $work( $a );
	}
	finally {
		\Nino\Modules\Crm\Db::close( $a );
	}
}

/**
 *	A client made through the endpoint
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		string		$name
 *
 *	@return 	int												Its id
 */
function exClient( string $where, array $session, string $name ): int {

	return (int) ( exBody( $where, $session, 'crm-clients/save', [ 'name' => $name ] )['client']['id'] ?? 0 );
}

/**
 *	The number of a client
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		int				$id
 *
 *	@return 	string										K-0001
 */
function exNumber( string $where, array $session, int $id ): string {

	return (string) ( exBody( $where, $session, 'crm-clients/get', [ 'id' => (string) $id ] )['client']['number'] ?? '' );
}

/**
 *	What a client holds of the package, and what the library holds: a plan, two assignments, the tick of an account on each, and - which belong to no client - a medium with its link, a standard plan with a line
 *
 *	@param		string		$where
 *	@param		int				$client
 *	@param		string		$tag					Tells the rows of the clients apart: the account that ticked
 *	@param		bool			$library			Whether the medium, its link and the standard plan are made as well
 *
 *	@return 	array											The ids of the two assignments
 */
function exSeed( string $where, int $client, string $tag, bool $library = false ): array {

	return exTx( $where, static function( array &$a ) use ( $client, $tag, $library ): array {

		$now = '2026-12-12T10:00:00Z';
		\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO exercise_plans ( client_id, view, text, changed ) VALUES ( :client, \'calendar\', :text, :now )', [ 'client' => $client, 'text' => 'Plan '. $tag, 'now' => $now ] );
		$ids = [];

		foreach( [ [ '00002', '', 'once', 0 ], [ '2', '2026-12-14', 'daily', 3 ] ] as $position => [ $exercise, $day, $rhythm, $times ] ) {
			\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO exercise_items ( client_id, exercise, position, text, day, rhythm, times, mode, created ) VALUES ( :client, :exercise, :position, :text, :day, :rhythm, :times, \'check\', :now )',
				[ 'client' => $client, 'exercise' => $exercise, 'position' => $position, 'text' => 'Item '. $tag, 'day' => $day, 'rhythm' => $rhythm, 'times' => $times, 'now' => $now ] );
			$item = (int) \Nino\Modules\Crm\Db::pdo( $a )->lastInsertId();
			\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO exercise_done ( item, member_id, day, at ) VALUES ( :item, :member, :day, :now )', [ 'item' => $item, 'member' => 'm-'. $tag, 'day' => $day, 'now' => $now ] );
			$ids[] = $item;
		}

		if( $library === true ) {
			\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO exercise_media ( exercise, kind, file, url, label, position, created ) VALUES ( \'00002\', \'link\', \'\', \'https://example.org/scale\', \'Scale\', 0, :now )', [ 'now' => $now ] );
			\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO exercise_shares ( media, token, created ) VALUES ( :media, \'token-one\', :now )', [ 'media' => (int) \Nino\Modules\Crm\Db::pdo( $a )->lastInsertId(), 'now' => $now ] );
			\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO exercise_templates ( title, changed ) VALUES ( \'Standard\', :now )', [ 'now' => $now ] );
			\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO exercise_template_items ( template, exercise, position, day_offset, rhythm, times ) VALUES ( :template, \'00002\', 0, 2, \'weekly\', 4 )', [ 'template' => (int) \Nino\Modules\Crm\Db::pdo( $a )->lastInsertId() ] );
		}

		return $ids;
	} );
}

/**
 *	One line of the status of the CRM, as the endpoint answers it
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		string		$key
 *
 *	@return 	array											The line; [] where there is none
 */
function exLine( string $where, array $session, string $key ): array {

	foreach( exBody( $where, $session, 'crm/status' )['lines'] ?? [] as $line )
		if( ( $line['key'] ?? '' ) === $key )
			return $line;

	return [];
}

/**
 *	The folders of the group of the library, as Files has them
 *
 *	@param		string		$where
 *
 *	@return 	array
 */
function exFolders( string $where ): array {

	return exTx( $where, static fn( array &$a ): array => \Nino\Modules\Files::folders( $a, \Nino\Modules\CrmExercises\Library::GROUP ) );
}

/**
 *	The index of Files, replaced by a text
 *
 *	@param		string		$where
 *	@param		string		$php
 *
 *	@return 	void
 */
function exIndex( string $where, string $php ): void {

	@mkdir( $where. '/private/data', 0755, true );
	file_put_contents( $where. '/private/data/files.php', $php );
}

/**
 *	The structure the schema has to give - the columns of each table in the order of the table (name => [ type, not null, default, key position ]), what the CHECKs, indexes and foreign keys come to in
 *	the pins below. Held here as the one place the test knows the tables from, apart from schema.php
 */
const EX_COLUMNS = [
	'exercise_media' => [ 'id' => [ 'INTEGER', 0, null, 1 ], 'exercise' => [ 'TEXT', 1, null, 0 ], 'kind' => [ 'TEXT', 1, null, 0 ], 'file' => [ 'TEXT', 1, "''", 0 ], 'url' => [ 'TEXT', 1, "''", 0 ], 'label' => [ 'TEXT', 1, "''", 0 ],
		'width' => [ 'INTEGER', 1, '0', 0 ], 'height' => [ 'INTEGER', 1, '0', 0 ], 'position' => [ 'INTEGER', 1, null, 0 ], 'created' => [ 'TEXT', 1, null, 0 ] ],
	'exercise_shares' => [ 'media' => [ 'INTEGER', 0, null, 1 ], 'token' => [ 'TEXT', 1, null, 0 ], 'created' => [ 'TEXT', 1, null, 0 ] ],
	'exercise_plans' => [ 'client_id' => [ 'INTEGER', 0, null, 1 ], 'view' => [ 'TEXT', 1, "'list'", 0 ], 'text' => [ 'TEXT', 1, "''", 0 ], 'changed' => [ 'TEXT', 1, null, 0 ] ],
	'exercise_items' => [ 'id' => [ 'INTEGER', 0, null, 1 ], 'client_id' => [ 'INTEGER', 1, null, 0 ], 'exercise' => [ 'TEXT', 1, null, 0 ], 'position' => [ 'INTEGER', 1, null, 0 ], 'text' => [ 'TEXT', 1, "''", 0 ],
		'day' => [ 'TEXT', 1, "''", 0 ], 'rhythm' => [ 'TEXT', 1, "'once'", 0 ], 'times' => [ 'INTEGER', 1, '0', 0 ], 'mode' => [ 'TEXT', 1, "'check'", 0 ], 'created' => [ 'TEXT', 1, null, 0 ] ],
	'exercise_done' => [ 'item' => [ 'INTEGER', 1, null, 1 ], 'member_id' => [ 'TEXT', 1, null, 2 ], 'day' => [ 'TEXT', 1, null, 3 ], 'at' => [ 'TEXT', 1, null, 0 ] ],
	'exercise_templates' => [ 'id' => [ 'INTEGER', 0, null, 1 ], 'title' => [ 'TEXT', 1, null, 0 ], 'changed' => [ 'TEXT', 1, null, 0 ] ],
	'exercise_template_items' => [ 'id' => [ 'INTEGER', 0, null, 1 ], 'template' => [ 'INTEGER', 1, null, 0 ], 'exercise' => [ 'TEXT', 1, null, 0 ], 'position' => [ 'INTEGER', 1, null, 0 ], 'text' => [ 'TEXT', 1, "''", 0 ],
		'day_offset' => [ 'INTEGER', 0, null, 0 ], 'rhythm' => [ 'TEXT', 1, "'once'", 0 ], 'times' => [ 'INTEGER', 1, '0', 0 ], 'mode' => [ 'TEXT', 1, "'check'", 0 ] ],
];

const EX_INDEXES = [
	'exercise_media_exercise' => 'CREATE INDEX exercise_media_exercise ON exercise_media ( exercise, position, id )',
	'exercise_media_file' => 'CREATE UNIQUE INDEX exercise_media_file ON exercise_media ( file ) WHERE file <> \'\'',
	'exercise_items_client' => 'CREATE INDEX exercise_items_client ON exercise_items ( client_id, position, id )',
	'exercise_items_exercise' => 'CREATE INDEX exercise_items_exercise ON exercise_items ( exercise )',
	'exercise_done_member' => 'CREATE INDEX exercise_done_member ON exercise_done ( member_id )',
	'exercise_template_items_template' => 'CREATE INDEX exercise_template_items_template ON exercise_template_items ( template, position, id )',
];

// Table => [ column, the table it names, the column, what a delete of the other row does ]
const EX_KEYS = [
	'exercise_media' => [], 'exercise_templates' => [],
	'exercise_shares' => [ [ 'media', 'exercise_media', 'id', 'CASCADE' ] ],
	'exercise_plans' => [ [ 'client_id', 'clients', 'id', 'RESTRICT' ] ],
	'exercise_items' => [ [ 'client_id', 'clients', 'id', 'RESTRICT' ] ],
	'exercise_done' => [ [ 'item', 'exercise_items', 'id', 'CASCADE' ] ],
	'exercise_template_items' => [ [ 'template', 'exercise_templates', 'id', 'CASCADE' ] ],
];

const EX_ROUNDS = 200;

/**
 *	A press of Fix of the folder in a process of its own: it says it is ready, waits - polling a file, no time is guessed - for the file go, and writes the status of the answer into a file; it ends without the shutdown of the suite
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		string		$temp
 *	@param		string		$who
 *
 *	@return 	int												The process id
 */
function exPress( string $where, array $session, string $temp, string $who ): int {

	$pid = pcntl_fork();

	if( $pid !== 0 )
		return $pid;

	try {
		[ $status ] = exPost( $where, $session, 'crm/setup', [ 'key' => 'exercises-library' ], [ 'hook' => static function( array &$a ) use ( $temp, $who ): void {

			touch( $temp. '/ready-'. $who );

			while( file_exists( $temp. '/go' ) === false )
				usleep( 200 );
		} ] );
		file_put_contents( $temp. '/out-'. $who, (string) $status );
	}
	catch( \Throwable $e ) {
		file_put_contents( $temp. '/out-'. $who, 'thrown' );
	}

	posix_kill( getmypid(), SIGKILL );
	exit( 0 );
}

/**
 *	Wait for a signal file another process makes
 *
 *	@param		string		$file
 *
 *	@return 	bool
 */
function exWaitFor( string $file ): bool {

	for( $i = 0; $i < 20000 && file_exists( $file ) === false; $i++ )
		usleep( 500 );

	return file_exists( $file );
}

/**
 *	The cases of the package in one world: with CrmFiles on and with it off the same cases run
 *
 *	@param		string		$label
 *	@param		bool			$files					Whether CrmFiles is on
 *
 *	@return 	void
 */
function exCases( string $label, bool $files ): void {

	[ $where, $s ] = exWorld( 'main-'. $label, array_merge( [ 'basis', 'members', 'crm', 'files', 'crm-portal' ], $files === true ? [ 'crm-files' ] : [], [ 'crm-exercises' ] ) );
	$admin = $s['admin@example.org'];
	$cases = static fn( string $text ): string => '['. $label. '] '. $text;

	// --- the package is on, and what it enters --------------------------------------------------------------------------------
	$entered = exTx( $where, static function( array &$a ): array {

		$feature = \Nino\Features::get( $a, 'crm-exercises' );

		return [
			'on' => $feature !== null && $feature['active'] === true && $feature['problems'] === [],
			'types' => \Nino\Modules\Crm\Values::types( $a ), 'own' => \Nino\Modules\Crm\Values::types( $a, 'own' ), 'values' => \Nino\Modules\Crm\Values::types( $a, 'values' ),
			'erasure' => \Nino\Modules\Crm\Erasure::entered( $a )['exercises'] ?? null, 'wipe' => \Nino\Modules\Crm\Wipe::entered( $a )['exercises'] ?? null,
			'keys' => \Nino\Modules\Crm\Erasure::keys( $a ), 'wipeKeys' => \Nino\Modules\Crm\Wipe::keys( $a ),
		];
	} );
	check( $cases( 'the package switches on from nothing, with the core, the portal and Files: the type is the screen of its own, the steps of the deletion and of the test phase are entered under its key and its package' ),
		$entered['on'] === true && in_array( 'crm-exercises', $entered['own'], true ) === true && in_array( 'crm-exercises', $entered['values'], true ) === false
		&& ( $entered['erasure']['package'] ?? '' ) === 'crm-exercises' && ( $entered['wipe']['package'] ?? '' ) === 'crm-exercises' && $entered['wipe']['rows_before'] === 'clients' && $entered['wipe']['count'] === true && in_array( 'exercises', $entered['keys'], true ) === true && in_array( 'exercises', $entered['wipeKeys'], true ) === true );
	check( $cases( 'the element type is a file of the project with the three fields the package reads, numbered' ), ( static function() use ( $where ): bool {

		$type = (array) include $where. '/private/elements/crm-exercises.php';

		return array_keys( (array) $type['model'] ) === [ 'title', 'description', 'hidden' ] && $type['model']['hidden']['type'] === 'boolean' && ( $type['autoincrement'] ?? null ) === 1 && isset( $type['model']['title']['locale'] ) === false;
	} )() );

	// --- the schema ---------------------------------------------------------------------------------------------------------------
	$tables = array_column( exRows( $where, 'SELECT name FROM sqlite_master WHERE type = \'table\' AND name LIKE \'exercise\_%\' ESCAPE \'\\\' ORDER BY name' ), 'name' );
	$expected = array_keys( EX_COLUMNS );
	sort( $expected );
	check( $cases( 'the schema has all seven tables of the package in the first version and no other table beside them' ), $tables === $expected && ( exRows( $where, 'SELECT version FROM schema_versions WHERE package = \'crm-exercises\'' )[0]['version'] ?? 0 ) === 1 );

	foreach( EX_COLUMNS as $table => $columns ) {

		$found = [];

		foreach( exRows( $where, 'SELECT name, type, "notnull" AS nn, dflt_value, pk FROM pragma_table_info(\''. $table. '\') ORDER BY cid' ) as $row )
			$found[$row['name']] = [ $row['type'], (int) $row['nn'], $row['dflt_value'], (int) $row['pk'] ];

		check( $cases( "the table $table has the columns of the schema, in order, with their kind, not null, default and key" ), $found === $columns );

		$keys = array_map( static fn( array $row ): array => [ $row['from'], $row['table'], $row['to'], $row['on_delete'] ], exRows( $where, 'SELECT "from", "table", "to", on_delete FROM pragma_foreign_key_list(\''. $table. '\') ORDER BY id' ) );
		check( $cases( "the table $table has the foreign keys of the schema: the clients restrict, what hangs on an exercise or an assignment goes with it" ), $keys === EX_KEYS[$table] );
	}

	$indexes = [];

	foreach( exRows( $where, 'SELECT name, sql FROM sqlite_master WHERE type = \'index\' AND sql IS NOT NULL AND tbl_name LIKE \'exercise\_%\' ESCAPE \'\\\'' ) as $row )
		$indexes[$row['name']] = trim( (string) preg_replace( '/\s+/', ' ', (string) $row['sql'] ) );

	ksort( $indexes );
	$wanted = EX_INDEXES;
	ksort( $wanted );
	check( $cases( 'the indexes are the ones of the schema, the one on the file of a medium unique and only where it has a file' ), $indexes === $wanted );
	check( $cases( 'the token of a link is unique (an index of its own)' ), exRows( $where, 'SELECT COUNT(*) AS n FROM pragma_index_list(\'exercise_shares\') WHERE "unique" = 1 AND origin = \'u\'' )[0]['n'] === 1 );

	$ada = exClient( $where, $admin, 'Ada Example' );
	$bob = exClient( $where, $admin, 'Bob Beispiel' );
	check( $cases( 'two clients exist for the pins of the tables' ), $ada > 0 && $bob > $ada );
	$now = '2026-12-12T10:00:00Z';
	$run = static fn( string $sql, array $params = [] ): string => exRun( $where, $sql, $params );
	$item = static fn( array $set ): array => $set + [ 'client' => $ada, 'exercise' => '00002', 'position' => 0, 'text' => '', 'day' => '', 'rhythm' => 'once', 'times' => 0, 'mode' => 'check', 'now' => $now ];
	$insertItem = static fn( array $set ): string => $run( 'INSERT INTO exercise_items ( client_id, exercise, position, text, day, rhythm, times, mode, created ) VALUES ( :client, :exercise, :position, :text, :day, :rhythm, :times, :mode, :now )', $item( $set ) );

	check( $cases( 'an assignment without a date is once, a dated one may repeat, and 0 times is endless: these rows are made' ), $insertItem( [] ) === 'ok' && $insertItem( [ 'day' => '2026-12-14', 'rhythm' => 'daily', 'times' => 0 ] ) === 'ok'
		&& $insertItem( [ 'day' => '2026-12-14', 'rhythm' => 'weekly', 'times' => 5, 'mode' => 'permanent' ] ) === 'ok' && $insertItem( [ 'day' => '2026-12-14' ] ) === 'ok' );
	check( $cases( 'CHECK: an assignment that repeats has a day - daily and weekly with none are refused, and so is a kind of rhythm that is none' ), $insertItem( [ 'rhythm' => 'daily' ] ) === 'PDOException' && $insertItem( [ 'rhythm' => 'weekly', 'times' => 3 ] ) === 'PDOException'
		&& $insertItem( [ 'day' => '2026-12-14', 'rhythm' => 'monthly' ] ) === 'PDOException' );
	check( $cases( 'CHECK: the number of times is not negative, and the mode is check or permanent' ), $insertItem( [ 'day' => '2026-12-14', 'rhythm' => 'daily', 'times' => -1 ] ) === 'PDOException' && $insertItem( [ 'mode' => 'maybe' ] ) === 'PDOException' );
	check( $cases( 'CHECK: the view of a plan is list or calendar' ), $run( 'INSERT INTO exercise_plans ( client_id, view, changed ) VALUES ( :client, \'grid\', :now )', [ 'client' => $ada, 'now' => $now ] ) === 'PDOException'
		&& $run( 'INSERT INTO exercise_plans ( client_id, view, changed ) VALUES ( :client, \'calendar\', :now )', [ 'client' => $ada, 'now' => $now ] ) === 'ok' && $run( 'INSERT INTO exercise_plans ( client_id, changed ) VALUES ( :client, :now )', [ 'client' => $bob, 'now' => $now ] ) === 'ok'
		&& exRows( $where, 'SELECT view FROM exercise_plans WHERE client_id = :client', [ 'client' => $bob ] )[0]['view'] === 'list' );
	check( $cases( 'a plan is one row of a client: a second one is refused' ), $run( 'INSERT INTO exercise_plans ( client_id, changed ) VALUES ( :client, :now )', [ 'client' => $ada, 'now' => $now ] ) === 'PDOException' );

	$media = static fn( string $kind, string $file = '' ): string => $run( 'INSERT INTO exercise_media ( exercise, kind, file, position, created ) VALUES ( \'00002\', :kind, :file, 0, :now )', [ 'kind' => $kind, 'file' => $file, 'now' => $now ] );
	check( $cases( 'CHECK: the kind of a medium is image, pdf, video, audio or link' ), $media( 'image', 'aaaaaaaaaaa1' ) === 'ok' && $media( 'pdf', 'aaaaaaaaaaa2' ) === 'ok' && $media( 'video', 'aaaaaaaaaaa3' ) === 'ok' && $media( 'audio', 'aaaaaaaaaaa4' ) === 'ok' && $media( 'link' ) === 'ok'
		&& $media( 'document', 'aaaaaaaaaaa5' ) === 'PDOException' );
	check( $cases( 'a file is one medium at most, links have none and may be many' ), $media( 'pdf', 'aaaaaaaaaaa1' ) === 'PDOException' && $media( 'link' ) === 'ok' && exCount( $where, 'exercise_media', 'file = \'\'' ) === 2 );

	$mediaId = (int) exRows( $where, 'SELECT id FROM exercise_media WHERE file = \'aaaaaaaaaaa1\'' )[0]['id'];
	check( $cases( 'a medium has one link at most, and the token of a link is one of a kind' ), $run( 'INSERT INTO exercise_shares ( media, token, created ) VALUES ( :media, \'t-1\', :now )', [ 'media' => $mediaId, 'now' => $now ] ) === 'ok'
		&& $run( 'INSERT INTO exercise_shares ( media, token, created ) VALUES ( :media, \'t-2\', :now )', [ 'media' => $mediaId, 'now' => $now ] ) === 'PDOException'
		&& $run( 'INSERT INTO exercise_shares ( media, token, created ) VALUES ( :media, \'t-1\', :now )', [ 'media' => $mediaId + 1, 'now' => $now ] ) === 'PDOException' );
	check( $cases( 'the link of a medium goes with the medium' ), $run( 'DELETE FROM exercise_media WHERE id = :id', [ 'id' => $mediaId ] ) === 'ok' && exCount( $where, 'exercise_shares' ) === 0 );

	$template = static fn( array $set ): string => $run( 'INSERT INTO exercise_template_items ( template, exercise, position, day_offset, rhythm, times, mode ) VALUES ( :template, \'00002\', 0, :offset, :rhythm, :times, :mode )', $set + [ 'template' => 1, 'offset' => null, 'rhythm' => 'once', 'times' => 0, 'mode' => 'check' ] );
	$run( 'INSERT INTO exercise_templates ( title, changed ) VALUES ( \'Standard\', :now )', [ 'now' => $now ] );
	check( $cases( 'CHECK of a standard plan: a line without an offset is once, an offset is not negative, rhythm, mode and times are as in a plan' ), $template( [] ) === 'ok' && $template( [ 'offset' => 0, 'rhythm' => 'daily' ] ) === 'ok' && $template( [ 'offset' => 3, 'rhythm' => 'weekly', 'times' => 2 ] ) === 'ok'
		&& $template( [ 'rhythm' => 'daily' ] ) === 'PDOException' && $template( [ 'offset' => -1 ] ) === 'PDOException' && $template( [ 'rhythm' => 'yearly' ] ) === 'PDOException' && $template( [ 'mode' => 'x' ] ) === 'PDOException' && $template( [ 'times' => -1 ] ) === 'PDOException' );
	check( $cases( 'the lines of a standard plan go with the plan; a line of no plan is refused' ), $template( [ 'template' => 99 ] ) === 'PDOException' && $run( 'DELETE FROM exercise_templates WHERE id = 1' ) === 'ok' && exCount( $where, 'exercise_template_items' ) === 0 );

	$first = (int) exRows( $where, 'SELECT id FROM exercise_items ORDER BY id LIMIT 1' )[0]['id'];
	$run( 'INSERT INTO exercise_done ( item, member_id, day, at ) VALUES ( :item, \'m-1\', \'\', :now )', [ 'item' => $first, 'now' => $now ] );
	check( $cases( 'a tick is one row for an assignment, an account and a day; a tick of no assignment is refused' ), $run( 'INSERT INTO exercise_done ( item, member_id, day, at ) VALUES ( :item, \'m-1\', \'\', :now )', [ 'item' => $first, 'now' => $now ] ) === 'PDOException'
		&& $run( 'INSERT INTO exercise_done ( item, member_id, day, at ) VALUES ( :item, \'m-2\', \'\', :now )', [ 'item' => $first, 'now' => $now ] ) === 'ok' && $run( 'INSERT INTO exercise_done ( item, member_id, day, at ) VALUES ( 99999, \'m-1\', \'\', :now )', [ 'now' => $now ] ) === 'PDOException' );
	check( $cases( 'the ticks of an assignment go with it' ), $run( 'DELETE FROM exercise_items WHERE id = :id', [ 'id' => $first ] ) === 'ok' && exCount( $where, 'exercise_done' ) === 0 );
	check( $cases( 'a client with no row in the clients is refused a plan and an assignment' ), $run( 'INSERT INTO exercise_plans ( client_id, changed ) VALUES ( 999, :now )', [ 'now' => $now ] ) === 'PDOException' && $insertItem( [ 'client' => 999 ] ) === 'PDOException' );

	// A client with rows is not deleted behind the back of the package: the step of the deletion takes them, and nothing else does - every row of the core that names the client is cleared by hand, and the key of the package is the one that holds
	$clear = static function( int $client ) use ( $where ): array {

		return exTx( $where, static function( array &$a ) use ( $client ): array {

			$held = \Nino\Modules\Crm\Db::rows( $a, 'SELECT m.name AS tbl, f."from" AS col FROM sqlite_master m, pragma_foreign_key_list( m.name ) f WHERE m.type = \'table\' AND f."table" = \'clients\' ORDER BY m.name' );
			$out = [];

			foreach( $held as $row )
				if( str_starts_with( (string) $row['tbl'], 'exercise_' ) === false ) {
					\Nino\Modules\Crm\Db::exec( $a, 'DELETE FROM '. $row['tbl']. ' WHERE '. $row['col']. ' = :id', [ 'id' => $client ] );
					$out[] = $row['tbl'];
				}

			return $out;
		} );
	};
	$cleared = $clear( $bob );
	check( $cases( 'a client whose other rows are gone is still kept by its plan: the foreign key of the package restricts the deletion until the plan is taken, and then the client goes' ),
		$cleared !== [] && exCount( $where, 'exercise_plans', 'client_id = '. $bob ) === 1 && $run( 'DELETE FROM clients WHERE id = :id', [ 'id' => $bob ] ) === 'PDOException' && exCount( $where, 'clients', 'id = '. $bob ) === 1
		&& $run( 'DELETE FROM exercise_plans WHERE client_id = :id', [ 'id' => $bob ] ) === 'ok' && $run( 'DELETE FROM clients WHERE id = :id', [ 'id' => $bob ] ) === 'ok' && exCount( $where, 'clients', 'id = '. $bob ) === 0 );
	$run( 'DELETE FROM exercise_items' );
	$run( 'DELETE FROM exercise_plans' );
	$run( 'DELETE FROM exercise_media' );
	$run( 'DELETE FROM exercise_templates' );
	check( $cases( 'the tables are empty for the cases of the endpoint' ), exCount( $where, 'exercise_items' ) === 0 && exCount( $where, 'exercise_plans' ) === 0 && exCount( $where, 'exercise_media' ) === 0 );

	// --- the actions elements/* ------------------------------------------------------------------------------------------------------
	$save = static fn( array $session, string $uri, array $fields, array $more = [] ): array => exPost( $where, $session, 'elements/save', [ 'type' => 'crm-exercises', 'uri' => $uri, 'locale' => 'de_DE', 'isNew' => $uri === '' || ( $more['isNew'] ?? false ) === true ] + $more + [ 'fields' => $fields ] );
	[ $status, $body ] = $save( $admin, '', [ 'title' => 'Scales', 'description' => "Up\nand down", 'hidden' => false ] );
	check( $cases( 'the owner makes an exercise with elements/save: 200, the number comes from the type, and the fields are what was sent' ), $status === 200 && ( $body['element']['.uri'] ?? '' ) === '/crm-exercises/00001' && $body['element']['title'] === 'Scales' && $body['element']['hidden'] === false );
	check( $cases( 'the type stores no language: the element lives in the global bucket' ), (array) ( ( (array) include $where. '/private/elements/crm-exercises.php' )['*']['00001'] ?? [] ) !== [] );

	[ $status, $made ] = exPost( $where, $admin, 'elements/save', [ 'type' => 'crm-exercises', 'uri' => '00002', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Hand-named 00002', 'description' => '', 'hidden' => false ] ] );
	[ $status2 ] = exPost( $where, $admin, 'elements/save', [ 'type' => 'crm-exercises', 'uri' => '2', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Hand-named 2', 'description' => '', 'hidden' => true ] ] );
	[ $listed, $list, , $json ] = exPost( $where, $admin, 'elements/list', [ 'type' => 'crm-exercises', 'locale' => 'de_DE' ] );
	$uris = array_column( $list['elements'] ?? [], 'uri' );
	check( $cases( 'a name of digits stays text: 00002 and 2, named by hand, are two exercises, the list gives each uri as a string in the json the browser reads, in the order of the type' ),
		$status === 200 && $status2 === 200 && $uris === [ '00001', '00002', '2' ] && str_contains( $json, '"uri":"00002"' ) === true && str_contains( $json, '"uri":"2"' ) === true && str_contains( $json, '"uri":2' ) === false );
	[ , $one, , $oneJson ] = exPost( $where, $admin, 'elements/get', [ 'type' => 'crm-exercises', 'uri' => '2', 'locale' => 'de_DE' ] );
	[ , $other ] = exPost( $where, $admin, 'elements/get', [ 'type' => 'crm-exercises', 'uri' => '00002', 'locale' => 'de_DE' ] );
	check( $cases( 'elements/get answers the one of the uri it is asked for: 2 is not 00002' ), ( $one['global']['title'] ?? '' ) === 'Hand-named 2' && ( $one['global']['hidden'] ?? null ) === true && ( $other['global']['title'] ?? '' ) === 'Hand-named 00002' && $oneJson !== '' );

	foreach( [ 'elements/list', 'elements/get', 'elements/save', 'elements/delete' ] as $action ) {
		$data = [ 'type' => 'crm-exercises', 'uri' => '00001', 'locale' => 'de_DE', 'fields' => [ 'title' => 'No' ] ];
		check( $cases( "$action without the right of the Elements panel is refused with 403 not_allowed - an account with the right of the CRM alone, one with no right, a visitor" ),
			exAnswer( $where, $s['crm@example.org'], $action, $data ) === '403 not_allowed' && exAnswer( $where, $s['plain@example.org'], $action, $data ) === '403 not_allowed' && exAnswer( $where, null, $action, $data ) === '401 session' );
	}

	check( $cases( 'a request with no token is refused, and the element is as it was' ), exAnswer( $where, $admin, 'elements/save', [ 'type' => 'crm-exercises', 'uri' => '00001', 'locale' => 'de_DE', 'fields' => [ 'title' => 'Tokenless' ] ], [ 'token' => '' ] ) === '403 csrf'
		&& ( exBody( $where, $admin, 'elements/get', [ 'type' => 'crm-exercises', 'uri' => '00001', 'locale' => 'de_DE' ] )['global']['title'] ?? '' ) === 'Scales' );
	check( $cases( 'the actions are for the types that were entered: another type is refused before the kernel is asked' ), exAnswer( $where, $admin, 'elements/list', [ 'type' => 'events', 'locale' => 'de_DE' ] ) === '404 crm_values_type' );

	$read = exBody( $where, $admin, 'elements/get', [ 'type' => 'crm-exercises', 'uri' => '00001', 'locale' => 'de_DE' ] );
	$was = $read['global'] ?? [];
	[ $one ] = $save( $admin, '00001', [ 'title' => 'Window A' ], [ 'was' => $was ] );
	[ $two, $refused ] = $save( $admin, '00001', [ 'title' => 'Window B' ], [ 'was' => $was ] );
	check( $cases( 'two windows: the second save of an exercise that the first one changed is 409 elements_changed with the stored value, and the first one stands' ), $one === 200 && $two === 409 && ( $refused['code'] ?? '' ) === 'elements_changed' && ( $refused['stored']['title'] ?? '' ) === 'Window A'
		&& ( exBody( $where, $admin, 'elements/get', [ 'type' => 'crm-exercises', 'uri' => '00001', 'locale' => 'de_DE' ] )['global']['title'] ?? '' ) === 'Window A' );
	check( $cases( 'two windows: deleting an exercise another window changed since it was read is 409 elements_delete_changed, and it is there' ), exAnswer( $where, $admin, 'elements/delete', [ 'type' => 'crm-exercises', 'uri' => '00001', 'was' => $read ] ) === '409 elements_delete_changed'
		&& ( exBody( $where, $admin, 'elements/get', [ 'type' => 'crm-exercises', 'uri' => '00001', 'locale' => 'de_DE' ] )['global']['title'] ?? '' ) === 'Window A' );
	check( $cases( 'an exercise with no name is refused' ), $save( $admin, '', [ 'title' => '', 'description' => '' ] )[0] === 400 );
	check( $cases( 'elements/delete takes the exercise away and no other: 00001 goes, 2 and 00002 stay' ), exAnswer( $where, $admin, 'elements/delete', [ 'type' => 'crm-exercises', 'uri' => '00001' ] ) === '200 -'
		&& array_column( exBody( $where, $admin, 'elements/list', [ 'type' => 'crm-exercises', 'locale' => 'de_DE' ] )['elements'] ?? [], 'uri' ) === [ '00002', '2' ] );

	// --- the lines of the status --------------------------------------------------------------------------------------------------------
	$type = exLine( $where, $admin, 'exercises-type' );
	$library = exLine( $where, $admin, 'exercises-library' );
	check( $cases( 'the status has the line of the type - whole, with a label and a sentence, nothing to fix - and the line of the folder: missing, and it can be mended' ), ( $type['state'] ?? '' ) === 'ok' && ( $type['fixable'] ?? null ) === false && ( $type['label'] ?? '' ) !== '' && ( $type['detail'] ?? '' ) !== ''
		&& ( $library['state'] ?? '' ) === 'missing' && ( $library['fixable'] ?? null ) === true && ( $library['label'] ?? '' ) !== '' && ( $library['detail'] ?? '' ) !== '' );

	$typeFile = $where. '/private/elements/crm-exercises.php';
	$whole = (string) file_get_contents( $typeFile );

	foreach( [ 'no file' => null, 'a file that is no list' => '<?php return 5;', 'a file with no model' => '<?php return [ \'*\' => [] ];', 'a field of another kind' => '<?php return [ \'model\' => [ \'title\' => [ \'type\' => \'integer\' ], \'description\' => [ \'type\' => \'string\' ], \'hidden\' => [ \'type\' => \'boolean\' ] ] ];',
		'a field that is gone' => '<?php return [ \'model\' => [ \'title\' => [ \'type\' => \'string\' ], \'description\' => [ \'type\' => \'string\' ] ] ];', 'a bucket that is no list' => '<?php return [ \'model\' => [ \'title\' => [ \'type\' => \'string\' ], \'description\' => [ \'type\' => \'string\' ], \'hidden\' => [ \'type\' => \'boolean\' ] ], \'*\' => 5 ];' ] as $what => $text ) {

		$text === null ? unlink( $typeFile ) : file_put_contents( $typeFile, $text );
		$line = exLine( $where, $admin, 'exercises-type' );
		check( $cases( "the type with $what is a line that says so - missing for no file, damaged for the rest - and never ok, and it has no fix" ), ( $line['state'] ?? '' ) === ( $text === null ? 'missing' : 'damaged' ) && ( $line['fixable'] ?? null ) === false && ( $line['detail'] ?? '' ) !== '' );
	}

	file_put_contents( $typeFile, $whole );
	check( $cases( 'the type as the unit made it is whole once it is put back' ), ( exLine( $where, $admin, 'exercises-type' )['state'] ?? '' ) === 'ok' );

	// The index of Files that cannot be read is no index without the folder: nothing is said of the folder and nothing is made
	$none = exFolders( $where );
	exIndex( $where, '<?php return [ \'folders\' => 5 ];' );
	$unreadable = (string) file_get_contents( $where. '/private/data/files.php' );
	$line = exLine( $where, $admin, 'exercises-library' );
	[ $status, $body ] = exPost( $where, $admin, 'crm/setup', [ 'key' => 'exercises-library' ] );
	check( $cases( 'an index of Files that cannot be read is the state unreadable and never missing, it is not mended, and the press of Fix makes no folder and leaves the index as it was' ), $none === [] && ( $line['state'] ?? '' ) === 'unreadable' && ( $line['fixable'] ?? null ) === false
		&& $status === 500 && ( $body['code'] ?? '' ) === 'crm_setup_step' && (string) file_get_contents( $where. '/private/data/files.php' ) === $unreadable );
	check( $cases( 'where the index cannot be read the library has no folder to name, and no folder to list' ), exTx( $where, static fn( array &$a ): bool => \Nino\Modules\CrmExercises\Library::folder( $a ) === null && \Nino\Modules\CrmExercises\Library::folders( $a ) === [] && \Nino\Modules\CrmExercises\Library::folderState( $a ) === 'unreadable' ) );

	// An index that is unreadable in part - a good folder of the group beside an entry parse() leaves out - is no index to take the good folder from
	exIndex( $where, '<?php return '. var_export( [ 'folders' => [
		'bbbbbbbbbbbb' => [ 'group' => 'crm-exercises', 'name' => 'Good', 'upload' => false, 'created' => '2026-12-01T10:00:00Z' ],
		'broken' => [ 'group' => 'crm-exercises', 'name' => 'Bad id', 'upload' => false, 'created' => '2026-12-01T10:00:00Z' ],
	], 'files' => [] ], true ). ';' );
	$partly = exTx( $where, static fn( array &$a ): array => [ \Nino\Modules\CrmExercises\Library::folderState( $a ), \Nino\Modules\CrmExercises\Library::folders( $a ), \Nino\Modules\CrmExercises\Library::folder( $a ) ] );
	check( $cases( 'an index of Files that is unreadable in part gives no folder: the state is unreadable, the list is empty and there is no folder to upload into, though a good folder of the group is in it' ), $partly === [ 'unreadable', [], null ] && ( exLine( $where, $admin, 'exercises-library' )['state'] ?? '' ) === 'unreadable' );
	unlink( $where. '/private/data/files.php' );

	// An account that may not manage Files does not make the folder, and does not see a button for it
	$plainLine = exLine( $where, $s['crm@example.org'], 'exercises-library' );
	check( $cases( 'an account of the CRM that may not manage Files sees the folder missing and no fix' ), ( $plainLine['state'] ?? '' ) === 'missing' && ( $plainLine['fixable'] ?? null ) === false );
	check( $cases( 'the press of Fix by that account is 403 crm_setup_denied, and no folder is made' ), exAnswer( $where, $s['crm@example.org'], 'crm/setup', [ 'key' => 'exercises-library' ] ) === '403 crm_setup_denied' && exFolders( $where ) === [] );
	check( $cases( 'Fix of the line of the type: the line has none' ), exAnswer( $where, $admin, 'crm/setup', [ 'key' => 'exercises-type' ] ) === '409 crm_setup_none' );

	check( $cases( 'Fix of the folder by the owner makes one folder, in the reserved group, named in the language of the project, which is no upload folder' ), exAnswer( $where, $admin, 'crm/setup', [ 'key' => 'exercises-library' ] ) === '200 -' && ( static function() use ( $where ): bool {

		$folders = exFolders( $where );

		return count( $folders ) === 1 && $folders[0]['group'] === 'crm-exercises' && $folders[0]['name'] === EX_FOLDER_NAME && EX_FOLDER_NAME !== EX_FOLDER_NAME_EN && $folders[0]['upload'] === false;
	} )() );
	$line = exLine( $where, $admin, 'exercises-library' );
	check( $cases( 'the line says the folder is there, and offers no fix' ), ( $line['state'] ?? '' ) === 'ok' && ( $line['fixable'] ?? null ) === false );
	check( $cases( 'a second press of Fix makes no second folder: the answer is 200 and the one folder is the one that was' ), ( static function() use ( $where, $admin ): bool {

		$before = exFolders( $where );
		$answer = exAnswer( $where, $admin, 'crm/setup', [ 'key' => 'exercises-library' ] );

		return $answer === '200 -' && exFolders( $where ) === $before && count( $before ) === 1;
	} )() );

	// Two presses of Fix at once, two processes released by one signal file, round after round: one folder, whoever is first
	if( function_exists( 'pcntl_fork' ) === false )
		echo "  --  two presses of Fix at once did not run: no pcntl\n";
	else {

		$lots = [];
		$both = 0;
		$temp = $where. '/race';
		mkdir( $temp, 0755, true );

		for( $round = 0; $round < EX_ROUNDS; $round++ ) {

			@unlink( $where. '/private/data/files.php' );
			@unlink( $temp. '/go' );
			$pids = [];

			foreach( [ 'one', 'two' ] as $who ) {
				@unlink( $temp. '/ready-'. $who );
				@unlink( $temp. '/out-'. $who );
				$pids[$who] = exPress( $where, $admin, $temp, $who );
			}

			foreach( [ 'one', 'two' ] as $who )
				exWaitFor( $temp. '/ready-'. $who );

			touch( $temp. '/go' );

			foreach( $pids as $pid )
				pcntl_waitpid( $pid, $status );

			$answers = [ (string) @file_get_contents( $temp. '/out-one' ), (string) @file_get_contents( $temp. '/out-two' ) ];
			$lots[] = count( exFolders( $where ) );
			$both += $answers === [ '200', '200' ] ? 1 : 0;
		}

		check( $cases( 'two presses of Fix at once, '. EX_ROUNDS. ' rounds of two real processes: every round makes exactly one folder, and both presses are answered 200' ), count( $lots ) === EX_ROUNDS && array_unique( $lots ) === [ 1 ] && $both === EX_ROUNDS );
		@unlink( $where. '/private/data/files.php' );
	}

	// The folder the package uploads into is the oldest of the group, whatever the names say
	exIndex( $where, '<?php return '. var_export( [ 'folders' => [
		'bbbbbbbbbbbb' => [ 'group' => 'crm-exercises', 'name' => 'Alpha', 'upload' => false, 'created' => '2026-12-02T10:00:00Z' ],
		'cccccccccccc' => [ 'group' => 'crm-exercises', 'name' => 'Zeta', 'upload' => false, 'created' => '2026-12-01T10:00:00Z' ],
		'dddddddddddd' => [ 'group' => 'crm-exercises', 'name' => 'Beta', 'upload' => false, 'created' => '2026-12-01T10:00:00Z' ],
		'aaaaaaaaaaaa' => [ 'group' => 'k-0001', 'name' => 'Oldest of all', 'upload' => false, 'created' => '2020-01-01T00:00:00Z' ],
	], 'files' => [] ], true ). ';' );
	$named = exTx( $where, static fn( array &$a ): array => [ ( \Nino\Modules\CrmExercises\Library::folder( $a )['id'] ?? '' ), array_column( \Nino\Modules\CrmExercises\Library::folders( $a ), 'id' ), \Nino\Modules\CrmExercises\Library::folderState( $a ) ] );
	check( $cases( 'the library is every folder of the group and the folder to upload into is the oldest - by the time it was made, then by its id, never by its name, and never a folder of a client' ), $named === [ 'cccccccccccc', [ 'cccccccccccc', 'dddddddddddd', 'bbbbbbbbbbbb' ], 'ok' ] );
	check( $cases( 'with a folder of the group by hand Fix has nothing to make' ), exAnswer( $where, $admin, 'crm/setup', [ 'key' => 'exercises-library' ] ) === '200 -' && count( exFolders( $where ) ) === 3 );
	unlink( $where. '/private/data/files.php' );
	check( $cases( 'with no index at all the folder is missing (there is nothing to read) and Fix makes the index with the one folder' ), ( exLine( $where, $admin, 'exercises-library' )['state'] ?? '' ) === 'missing' && exAnswer( $where, $admin, 'crm/setup', [ 'key' => 'exercises-library' ] ) === '200 -' && count( exFolders( $where ) ) === 1 );

	// --- the folder is in no list of the folders of a client --------------------------------------------------------------------------------------------
	check( $cases( 'the group of the library fits the slug Files wants and is not the form of the groups of the clients' ), \Nino\Modules\CrmExercises\Library::GROUP === 'crm-exercises' && preg_match( \Nino\Modules\Files\Store::GROUP, \Nino\Modules\CrmExercises\Library::GROUP ) === 1 && preg_match( \Nino\Modules\Crm\Clients::GROUP, \Nino\Modules\CrmExercises\Library::GROUP ) === 0 );

	if( $files === true ) {

		$folder = exFolders( $where )[0];
		$made = exPost( $where, $admin, 'crm-files/folder-add', [ 'client' => (string) $ada, 'name' => 'Lessons' ] );
		$lists = [
			'tree' => exPost( $where, $admin, 'crm-files/tree', [] ), 'tree of a client' => exPost( $where, $admin, 'crm-files/tree', [ 'client' => (string) $ada ] ), 'uploads' => exPost( $where, $admin, 'crm-files/uploads', [] ),
			'list' => exPost( $where, $admin, 'crm-files/list', [ 'client' => (string) $ada, 'folder' => $folder['id'] ] ),
			'list of its own' => exPost( $where, $admin, 'crm-files/list', [ 'client' => (string) $ada, 'folder' => (string) ( $made[1]['folder']['id'] ?? '' ) ] ),
		];
		$seen = [];

		foreach( $lists as $name => [ $status, $body, , $json ] )
			$seen[$name] = [ $status, str_contains( $json, $folder['id'] ), str_contains( $json, EX_FOLDER_NAME ) ];

		check( $cases( 'with CrmFiles on a client has its own folder and the lists of CrmFiles show it' ), $made[0] === 200 && str_contains( $lists['tree of a client'][3], 'Lessons' ) === true );
		check( $cases( 'with CrmFiles on no list of the folders of a client holds the folder of the library, its id or its name: the tree, the tree of a client, the uploads' ), $seen['tree'] === [ 200, false, false ] && $seen['tree of a client'] === [ 200, false, false ] && $seen['uploads'] === [ 200, false, false ] );
		check( $cases( 'with CrmFiles on the folder of the library is no folder of a client: asking for its files is 404 crm_files_folder, as for a folder nobody has' ), $seen['list'][0] === 404 && ( $lists['list'][1]['code'] ?? '' ) === 'crm_files_folder' && $seen['list of its own'][0] === 200 );
	}
	else
		check( $cases( 'with CrmFiles off its actions are not there, and the package works all the same' ), exAnswer( $where, $admin, 'crm-files/tree', [] ) !== '200 -' && ( exLine( $where, $admin, 'exercises-library' )['state'] ?? '' ) === 'ok' );

	// --- the deletion of a client and the test phase -----------------------------------------------------------------------------------------
	$cora = exClient( $where, $admin, 'Cora Clara' );
	$dan = exClient( $where, $admin, 'Dan Dorn' );
	$eve = exClient( $where, $admin, 'Eve Ende' );
	$seedC = exSeed( $where, $cora, 'cora', true );
	$seedD = exSeed( $where, $dan, 'dan' );
	$preview = static fn( int $id ): array => exBody( $where, $admin, 'crm-clients/delete-preview', [ 'id' => (string) $id ] )['preview'] ?? [];
	check( $cases( 'the preview of a deletion counts the assignments of the client, each client its own, and none for a client with no plan' ), ( $preview( $cora )['counts']['exercises'] ?? -1 ) === 2 && ( $preview( $dan )['counts']['exercises'] ?? -1 ) === 2 && ( $preview( $eve )['counts']['exercises'] ?? -1 ) === 0 && ( $preview( $cora )['deletable'] ?? false ) === true );

	$order = exTx( $where, static function( array &$a ) use ( $cora ): array {

		$seen = [];
		$run = static function( string $sql, array $params = [] ) use ( &$seen ): int {
			$seen[] = preg_match( '/^DELETE FROM (exercise_[a-z_]+)/', $sql, $found ) === 1 ? $found[1] : $sql;

			return 1;
		};
		\Nino\Modules\CrmExercises\Erasure::rows( $a, $run, [ 'id' => $cora, 'number' => 'K-0004', 'email' => '' ] );
		$one = $seen;
		$seen = [];
		\Nino\Modules\CrmExercises\Erasure::rowsAll( $a, $run );

		return [ $one, $seen ];
	} );
	check( $cases( 'the steps delete the ticks first, then the assignments, then the plan - for one client and for all' ), $order === [ [ 'exercise_done', 'exercise_items', 'exercise_plans' ], [ 'exercise_done', 'exercise_items', 'exercise_plans' ] ] );

	[ $status, $body ] = exPost( $where, $admin, 'crm-clients/delete', [ 'id' => (string) $cora, 'confirm' => exNumber( $where, $admin, $cora ) ] );
	check( $cases( 'deleting a client answers with the number of its assignments that went' ), $status === 200 && ( $body['counts']['exercises'] ?? -1 ) === 2 );
	check( $cases( 'deleting a client takes its ticks, its assignments and its plan - and the rows of the other client stay, whole: its plan, both assignments and both ticks' ),
		exCount( $where, 'exercise_plans', 'client_id = '. $cora ) === 0 && exCount( $where, 'exercise_items', 'client_id = '. $cora ) === 0 && exCount( $where, 'exercise_done', 'member_id = \'m-cora\'' ) === 0
		&& exCount( $where, 'exercise_plans', 'client_id = '. $dan ) === 1 && exCount( $where, 'exercise_items', 'client_id = '. $dan ) === 2 && exCount( $where, 'exercise_done', 'member_id = \'m-dan\'' ) === 2
		&& exCount( $where, 'exercise_plans' ) === 1 && exCount( $where, 'exercise_items' ) === 2 && exCount( $where, 'exercise_done' ) === 2 );
	check( $cases( 'the library, the media, their links and the standard plans of the deleted client\'s package stay: nothing there belongs to a client' ), exCount( $where, 'exercise_media' ) === 1 && exCount( $where, 'exercise_shares' ) === 1 && exCount( $where, 'exercise_templates' ) === 1 && exCount( $where, 'exercise_template_items' ) === 1
		&& array_column( exBody( $where, $admin, 'elements/list', [ 'type' => 'crm-exercises', 'locale' => 'de_DE' ] )['elements'] ?? [], 'uri' ) === [ '00002', '2' ] );
	check( $cases( 'the ticks that name the ids of the deleted client\'s assignments are gone, the ids of the other\'s are there' ), exCount( $where, 'exercise_done', 'item IN ( '. implode( ', ', $seedC ). ' )' ) === 0 && exCount( $where, 'exercise_done', 'item IN ( '. implode( ', ', $seedD ). ' )' ) === 2 );

	[ $status, $body ] = exPost( $where, $admin, 'crm/wipe', [ 'confirm' => EX_WIPE_WORD ] );
	check( $cases( 'the test phase takes the plans, the assignments and the ticks of every client, and counts the assignments' ), $status === 200 && ( $body['exercises'] ?? -1 ) === 2 && exCount( $where, 'exercise_plans' ) === 0 && exCount( $where, 'exercise_items' ) === 0 && exCount( $where, 'exercise_done' ) === 0 && exCount( $where, 'clients' ) === 0 );
	check( $cases( 'the test phase leaves the library, the media with their links and the standard plans, and the folder of Files' ), exCount( $where, 'exercise_media' ) === 1 && exCount( $where, 'exercise_shares' ) === 1 && exCount( $where, 'exercise_templates' ) === 1 && exCount( $where, 'exercise_template_items' ) === 1
		&& array_column( exBody( $where, $admin, 'elements/list', [ 'type' => 'crm-exercises', 'locale' => 'de_DE' ] )['elements'] ?? [], 'uri' ) === [ '00002', '2' ] && count( exFolders( $where ) ) === 1 );
	check( $cases( 'a second run of the test phase finds nothing: the count is 0' ), ( exBody( $where, $admin, 'crm/wipe', [ 'confirm' => EX_WIPE_WORD ] )['exercises'] ?? -1 ) === 0 );
	check( $cases( 'the case ran with no warning or notice of PHP' ), ninoWarnings() === [] );
}

exCases( 'files-off', false );
exCases( 'files-on', true );

$a = exRequest( ninoSandboxDir( ninoSandbox( 'end' ) ) );
ninoDone( $a );

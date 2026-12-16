<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-exercises-templates-smoke.php		The test of the feature CrmExercises, the standard plans on the server, every request the way a request of the site goes: the guards (the permission of the CRM and nothing more, the token, the session), the list and one plan whole in one form of answer, what is checked of
 *																			a title and of every field of a line (the distance in days, the rhythm, the number, the mode, the text, the names of exercises that stay text), the two windows of each way that changes a plan (409 with the plan as it is stored, nothing written), the positions with
 *																			no gap, the most lines, an exercise that is hidden or gone, the library that says which standard plans an exercise is in, the veto of the deletion of an exercise a line names, a type that cannot be read - and plan-apply: the lines copied to the end of
 *																			the plan of a client with the days of a start day (over the turn of the month and of the year, the 29th of February, the clock put forward and back in four zones), the state of the plan and the state of the standard plan asked in their order, a line whose
 *																			exercise is gone left out and named, the most assignments, a run of the test phase that is not finished, the one line of the logbook, a later change of the standard plan that reaches no plan, the standard plans that stay when a client is deleted and in the test phase,
 *																			the actions where Files and where the portal is off, and the deletion of a client against plan-apply in a process of its own, round after round. It travels with the feature and runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/CrmExercises/tests/crm-exercises-templates-smoke.php
 *	       NINO_ROOT=../nino php features/CrmExercises/tests/crm-exercises-templates-smoke.php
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
function tpCopy( string $from, string $to ): void {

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
function tpRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/*	The features directory of the suite: a folder of its own, made for the run, with copies of the features the package stands on and the package itself - never the folder of the catalogue	*/
$features = sys_get_temp_dir(). '/nino-crm-exercises-templates-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Crm', 'Files', 'CrmPortal', 'CrmExercises' ] as $name )
	tpCopy( $catalogue. '/'. $name, $features. '/'. $name );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-exercises-templates-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

register_shutdown_function( static function() use ( $features ): void {
	tpRemove( $features );
} );

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it, with the session of the account that is signed in
 *
 *	@param		string		$sandbox							The directory of the project
 *	@param		array|null	$session						What the session holds; null for a visitor
 *
 *	@return 	array
 */
function tpRequest( string $sandbox, ?array $session = null ): array {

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

const TP_ACCOUNTS = [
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
function tpWorld( string $name, array $only = [ 'basis', 'members', 'crm', 'files', 'crm-portal', 'crm-exercises' ] ): array {

	$project = ninoSandbox( $name );

	foreach( $only as $key )
		if( \Nino\Features::activate( $project, $key ) !== true )
			echo "FAIL  - the feature $key was not switched on\n";

	$where = ninoSandboxDir( $project );
	$a = tpRequest( $where );
	$sessions = [];

	foreach( TP_ACCOUNTS as $mail => [ $password, $perms ] )
		\Nino\Auth::insertUser( $a, $mail, $password, $perms );

	foreach( TP_ACCOUNTS as $mail => [ $password ] ) {
		$b = tpRequest( $where );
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
function tpPost( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	$a = tpRequest( $where, $session );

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
function tpAnswer( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): string {

	[ $status, $body ] = tpPost( $where, $session, $action, $data, $o );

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
function tpBody( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	[ $status, $body ] = tpPost( $where, $session, $action, $data, $o );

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
function tpRows( string $where, string $sql, array $params = [] ): array {

	$a = tpRequest( $where );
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
function tpRun( string $where, string $sql, array $params = [] ): string {

	$a = tpRequest( $where );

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
function tpCount( string $where, string $table, string $condition = '1' ): int {

	return (int) ( tpRows( $where, 'SELECT COUNT(*) AS n FROM '. $table. ' WHERE '. $condition )[0]['n'] ?? -1 );
}


/**
 *	A piece of work in a request of its own, the connection of the core let go afterwards
 *
 *	@param		string		$where
 *	@param		callable	$work					( array &$appData ): mixed
 *
 *	@return 	mixed
 */
function tpTx( string $where, callable $work ): mixed {

	$a = tpRequest( $where );

	try {
		return $work( $a );
	}
	finally {
		\Nino\Modules\Crm\Db::close( $a );
	}
}

/**
 *	One exercise made through the endpoint, with the short name it is to have
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		string		$uri
 *	@param		string		$title
 *	@param		bool			$hidden
 *
 *	@return 	bool
 */
function tpExercise( string $where, array $session, string $uri, string $title, bool $hidden = false ): bool {

	return tpAnswer( $where, $session, 'elements/save', [ 'type' => 'crm-exercises', 'uri' => $uri, 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => $title, 'description' => '', 'hidden' => $hidden ] ] ) === '200 -';
}

/**
 *	A client made through the endpoint, as the answer has it
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		string		$name
 *
 *	@return 	array
 */
function tpClientRow( string $where, array $session, string $name ): array {

	return (array) ( tpBody( $where, $session, 'crm-clients/save', [ 'name' => $name ] )['client'] ?? [] );
}

/**
 *	The assignments of a client as the table has them, in the order of their positions
 *
 *	@param		string		$where
 *	@param		int				$client
 *
 *	@return 	array											id => [ exercise, position ]; the ids are the keys of a list, so a plain list of [ id, exercise, position ]
 */
function tpItems( string $where, int $client ): array {

	return array_map( static fn( array $row ): array => [ (int) $row['id'], (string) $row['exercise'], (int) $row['position'] ], tpRows( $where, 'SELECT id, exercise, position FROM exercise_items WHERE client_id = :c ORDER BY position, id', [ 'c' => $client ] ) );
}

/**
 *	The lines of the logbook the package wrote for a client
 *
 *	@param		string		$where
 *	@param		int				$client
 *
 *	@return 	array
 */
function tpLog( string $where, int $client ): array {

	return array_map( static fn( array $row ): array => [ 'kind' => $row['kind'], 'ref' => $row['ref'], 'by' => $row['by'], 'data' => (array) json_decode( (string) $row['data'], true ) ], tpRows( $where, 'SELECT kind, ref, "by", data FROM logbook WHERE client_id = :c AND source = \'crm-exercises\' ORDER BY id', [ 'c' => $client ] ) );
}

/**
 *	The type file of the exercises, replaced by a text
 *
 *	@param		string		$where
 *	@param		string		$php
 *
 *	@return 	void
 */
function tpType( string $where, string $php ): void {

	file_put_contents( $where. '/private/elements/crm-exercises.php', $php );
	clearstatcache();
}

const TP_ROUNDS = 200;

/**
 *	One action of the plan in a process of its own, released by a signal file like the others of its round: it says it is ready, waits - polling a file, no time is guessed - for the file go, and writes the status and the code of its answer into a file
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		string		$temp
 *	@param		string		$who
 *	@param		string		$action
 *	@param		array 		$data
 *	@param		int				$delay				Microseconds it waits after the signal, so that the two of a round come in either order
 *
 *	@return 	int												The process id
 */
function tpFork( string $where, array $session, string $temp, string $who, string $action, array $data, int $delay = 0 ): int {

	$pid = pcntl_fork();

	if( $pid !== 0 )
		return $pid;

	try {
		[ $status, $body ] = tpPost( $where, $session, $action, $data, [ 'hook' => static function( array &$a ) use ( $temp, $who, $delay ): void {

			touch( $temp. '/ready-'. $who );

			while( file_exists( $temp. '/go' ) === false )
				usleep( 200 );

			usleep( $delay );
		} ] );
		file_put_contents( $temp. '/out-'. $who, json_encode( [ $status, $body['code'] ?? '-', count( $body['items'] ?? [] ) ] ) );
	}
	catch( \Throwable $e ) {
		file_put_contents( $temp. '/out-'. $who, json_encode( [ 0, 'thrown '. get_class( $e ). ': '. $e->getMessage(), 0 ] ) );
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
function tpWaitFor( string $file ): bool {

	for( $i = 0; $i < 20000 && file_exists( $file ) === false; $i++ )
		usleep( 500 );

	return file_exists( $file );
}

// --- Schedule: the one rule of when an assignment is due ----------------------------------------------------------------------------------

/**
 *	Everything the package keeps of the standard plans and of a client, as one text: what a refused write must leave as it was
 *
 *	@param		string		$where
 *	@param		int				$client				0 for none
 *
 *	@return 	string
 */
function tpSnap( string $where, int $client = 0 ): string {

	$c = [ 'c' => $client ];

	return (string) json_encode( [
		tpRows( $where, 'SELECT * FROM exercise_templates ORDER BY id' ),
		tpRows( $where, 'SELECT * FROM exercise_template_items ORDER BY id' ),
		tpRows( $where, 'SELECT * FROM exercise_plans WHERE client_id = :c', $c ),
		tpRows( $where, 'SELECT * FROM exercise_items WHERE client_id = :c ORDER BY id', $c ),
		tpRows( $where, 'SELECT * FROM logbook WHERE client_id = :c ORDER BY id', $c ),
	] );
}

/**
 *	The lines of a standard plan as the table has them, in the order of their positions
 *
 *	@param		string		$where
 *	@param		int				$template
 *
 *	@return 	array											A list of [ exercise, position, day_offset, rhythm, times, mode, text ]
 */
function tpLines( string $where, int $template ): array {

	return array_map( static fn( array $row ): array => [ (string) $row['exercise'], (int) $row['position'], $row['day_offset'] === null ? null : (int) $row['day_offset'], (string) $row['rhythm'], (int) $row['times'], (string) $row['mode'], (string) $row['text'] ],
		tpRows( $where, 'SELECT exercise, position, day_offset, rhythm, times, mode, text FROM exercise_template_items WHERE template = :t ORDER BY position, id', [ 't' => $template ] ) );
}

/**
 *	The assignments of a client as the table has them, in the order of their positions
 *
 *	@param		string		$where
 *	@param		int				$client
 *
 *	@return 	array											A list of [ exercise, position, day, rhythm, times, mode, text ]
 */
function tpAssigned( string $where, int $client ): array {

	return array_map( static fn( array $row ): array => [ (string) $row['exercise'], (int) $row['position'], (string) $row['day'], (string) $row['rhythm'], (int) $row['times'], (string) $row['mode'], (string) $row['text'] ],
		tpRows( $where, 'SELECT exercise, position, day, rhythm, times, mode, text FROM exercise_items WHERE client_id = :c ORDER BY position, id', [ 'c' => $client ] ) );
}

/**
 *	Take a feature out of the modules of a project
 *
 *	@param		string		$where
 *	@param		string		$class
 *
 *	@return 	void
 */
function tpWithout( string $where, string $class ): void {

	$config = (array) include $where. '/private/config.php';
	$config['/nino/modules'] = array_values( array_filter( (array) $config['/nino/modules'], static fn( string $module ): bool => $module !== '\\Nino\\Modules\\'. $class ) );
	file_put_contents( $where. '/private/config.php', '<?php return '. var_export( $config, true ). ';' );
	clearstatcache();
	function_exists( 'opcache_invalidate' ) === true && @opcache_invalidate( $where. '/private/config.php', true );
}

/**
 *	An exercise hidden or shown, by the type file
 *
 *	@param		string		$where
 *	@param		string		$id
 *	@param		bool			$hidden
 *
 *	@return 	void
 */
function tpHide( string $where, string $id, bool $hidden ): void {

	$type = (array) include $where. '/private/elements/crm-exercises.php';
	$type['*'][$id]['hidden'] = $hidden;
	tpType( $where, '<?php return '. var_export( $type, true ). ';' );
}

echo "The standard plans\n";

[ $where, $s ] = tpWorld( 'templates' );
$admin = $s['admin@example.org'];
$crm = $s['crm@example.org'];
$plain = $s['plain@example.org'];

foreach( [ [ '00002', 'Scales [[x]] <b>y</b>', false ], [ '2', 'Two', false ], [ '00007', 'Arpeggio', false ], [ '00009', 'Hidden one', true ], [ '00011', 'Trills', false ] ] as [ $uri, $title, $hidden ] )
	tpExercise( $where, $admin, $uri, $title, $hidden );

$typeFile = (string) file_get_contents( $where. '/private/elements/crm-exercises.php' );
$ada = tpClientRow( $where, $admin, 'Ada Example' );
$bob = tpClientRow( $where, $admin, 'Bob Beispiel' );
$adaId = (int) $ada['id'];
$bobId = (int) $bob['id'];
$post = static fn( string $action, array $data, ?array $session = null ): array => tpPost( $where, $session ?? $crm, 'crm-exercises/'. $action, $data );
$code = static fn( array $answer ): string => $answer[0]. ' '. ( is_array( $answer[1] ) === true && is_string( $answer[1]['code'] ?? null ) === true ? $answer[1]['code'] : '-' );
$make = static fn( string $title ): int => (int) ( $post( 'template-save', [ 'title' => $title ] )[1]['template']['id'] ?? 0 );
$state = static fn( int $template ): string => (string) ( $post( 'templates', [ 'template' => $template ] )[1]['template']['changed'] ?? '' );
$whole = static fn( int $template ): array => (array) ( $post( 'templates', [ 'template' => $template ] )[1] ?? [] );
// A line of a standard plan, saved as a whole
$line = static fn( array $fields = [] ): array => $fields + [ 'text' => '', 'day_offset' => null, 'rhythm' => 'once', 'times' => 0, 'mode' => 'check' ];

// --- the rights and the guards -------------------------------------------------------------------------------------------------------------------

$base = $make( 'Base' );
$baseLine = (int) ( $post( 'template-item-add', [ 'template' => $base, 'was' => $state( $base ), 'exercises' => [ '00002' ] ] )[1]['items'][0]['id'] ?? 0 );
$baseState = $state( $base );
check( 'a standard plan is made and one line is added to it: the plan, its state and the line are there', $base > 0 && $baseLine > 0 && $baseState !== '' && tpLines( $where, $base ) === [ [ '00002', 0, null, 'once', 0, 'check', '' ] ] );

$posts = [
	'templates' => [ 'template' => $base ],
	'template-save' => [ 'title' => 'No' ],
	'template-delete' => [ 'template' => $base, 'was' => $baseState ],
	'template-item-add' => [ 'template' => $base, 'was' => $baseState, 'exercises' => [ '00002' ] ],
	'template-item-save' => [ 'template' => $base, 'was' => $baseState, 'id' => $baseLine ] + $line( [ 'text' => 'No' ] ),
	'template-item-move' => [ 'template' => $base, 'was' => $baseState, 'ids' => [ $baseLine ] ],
	'template-item-remove' => [ 'template' => $base, 'was' => $baseState, 'id' => $baseLine ],
	'plan-apply' => [ 'client' => (string) $adaId, 'was' => '', 'template' => $base, 'template_was' => $baseState, 'start' => '2026-12-14' ],
];
$before = tpSnap( $where, $adaId );
$refused = [ 'plain' => [], 'visitor' => [], 'token' => [] ];

foreach( $posts as $action => $data ) {

	$refused['plain'][] = $code( $post( $action, $data, $plain ) );
	$refused['visitor'][] = tpAnswer( $where, null, 'crm-exercises/'. $action, $data, [ 'token' => '' ] );
	$refused['token'][] = tpAnswer( $where, $crm, 'crm-exercises/'. $action, $data, [ 'token' => '' ] );
}

check( 'every action of the standard plans is refused to an account without the permission of the CRM (403 not_allowed), to a visitor and to a request with no token (403 csrf): all eight, plan-apply with them', array_unique( $refused['plain'] ) === [ '403 not_allowed' ] && count( $refused['plain'] ) === 8 && array_unique( $refused['token'] ) === [ '403 csrf' ]
	&& count( array_unique( $refused['visitor'] ) ) === 1 && in_array( $refused['visitor'][0], [ '403 csrf', '401 session' ], true ) === true );
check( 'a refused request writes nothing: no standard plan or line, no plan, no assignment, no line of the logbook', tpSnap( $where, $adaId ) === $before && tpCount( $where, 'exercise_plans' ) === 0 && tpCount( $where, 'exercise_items' ) === 0 && tpCount( $where, 'logbook', 'source = \'crm-exercises\'' ) === 0 );

$entered = tpTx( $where, static fn( array &$a ): array => \Nino\Modules\Crm\Api::actions( $a ) );
$writes = [ 'template-save', 'template-delete', 'template-item-add', 'template-item-save', 'template-item-move', 'template-item-remove', 'plan-apply' ];
check( 'the actions are entered under the package: crm-exercises/templates is a read (the page cache of the site is not dropped by it), the seven that write are not',
	( $entered['crm-exercises/templates']['reads'] ?? false ) === true && ( $entered['crm-exercises/templates']['package'] ?? '' ) === 'crm-exercises' && count( array_filter( $writes, static fn( string $name ): bool => isset( $entered['crm-exercises/'. $name] ) === true && ( $entered['crm-exercises/'. $name]['reads'] ?? false ) === false && ( $entered['crm-exercises/'. $name]['package'] ?? '' ) === 'crm-exercises' ) ) === 7 );
check( 'an account that has the permission of the CRM and nothing else reads and writes the standard plans: it needs neither the Elements panel nor Files', $code( $post( 'templates', [] ) ) === '200 -' && $code( $post( 'template-save', [ 'title' => 'Crm only' ] ) ) === '200 -' );

// --- the list and the form of the answer ---------------------------------------------------------------------------------------------------------

$list = $post( 'templates', [] );
check( 'the list is every standard plan by title, each with its id, title, state and the number of its lines - and no plan whole', $list[0] === 200 && array_keys( $list[1] ) === [ 'templates' ] && array_column( $list[1]['templates'], 'title' ) === [ 'Base', 'Crm only' ] && array_column( $list[1]['templates'], 'rows' ) === [ 1, 0 ]
	&& array_keys( $list[1]['templates'][0] ) === [ 'id', 'title', 'changed', 'rows' ] && $list[1]['templates'][0]['id'] === $base && $list[1]['templates'][0]['changed'] === $baseState );
$one = $post( 'templates', [ 'template' => (string) $base ] );
check( 'with `template` the answer holds that plan whole as well: the plan and its lines in order, each with the title of its exercise, the distance (null for none), the rhythm, the number, the mode and the flags missing and hidden',
	$one[0] === 200 && array_keys( $one[1] ) === [ 'templates', 'template', 'items' ] && $one[1]['template'] === $list[1]['templates'][0] && $one[1]['items'] === [ [ 'id' => $baseLine, 'exercise' => '00002', 'title' => 'Scales [[x]] <b>y</b>', 'missing' => false, 'hidden' => false, 'text' => '', 'day_offset' => null, 'rhythm' => 'once', 'times' => 0, 'mode' => 'check' ] ]
	&& array_keys( $one[1]['items'][0] ) === [ 'id', 'exercise', 'title', 'missing', 'hidden', 'text', 'day_offset', 'rhythm', 'times', 'mode' ] );
$gone = [ $code( $post( 'templates', [ 'template' => '99999' ] ) ), $code( $post( 'templates', [ 'template' => 'x1' ] ) ), $code( $post( 'templates', [ 'template' => '0' ] ) ), $code( $post( 'templates', [ 'template' => null ] ) ) ];
check( 'a standard plan that is not there is 404 crm_exercises_template, an id that is none is 400 crm_exercises_template_id', array_slice( $gone, 0, 1 ) === [ '404 crm_exercises_template' ] && array_unique( array_slice( $gone, 1 ) ) === [ '400 crm_exercises_template_id' ] );

// --- make, rename, delete ---------------------------------------------------------------------------------------------------------------------------

$before = tpSnap( $where, $adaId );
$bad = [];

foreach( [ 'empty' => [ '', 'crm_exercises_title' ], 'blanks' => [ "  \t ", 'crm_exercises_title' ], 'missing' => [ null, 'crm_exercises_title' ], 'a number' => [ 5, 'crm_exercises_title' ], 'a list' => [ [ 'x' ], 'crm_exercises_title' ], 'a line break' => [ "a\nb", 'crm_exercises_title' ], 'a null byte' => [ "a\0b", 'crm_exercises_title' ], 'a control character' => [ "a\x01b", 'crm_exercises_title' ],
	'DEL' => [ "a\x7Fb", 'crm_exercises_title' ], 'the mark that turns a text' => [ "a\u{202E}b", 'crm_exercises_title' ], 'the line separator' => [ "a\u{2028}b", 'crm_exercises_title' ], '201 letters' => [ str_repeat( 'ä', 201 ), 'crm_exercises_title_long' ] ] as $why => [ $title, $expected ] ) {

	$answer = $code( $post( 'template-save', [ 'title' => $title ] ) );

	if( $answer !== '400 '. $expected )
		$bad[] = $why. ': '. $answer;

	$answer = $code( $post( 'template-save', [ 'template' => $base, 'was' => $baseState, 'title' => $title ] ) );

	if( $answer !== '400 '. $expected )
		$bad[] = 'rename, '. $why. ': '. $answer;
}

check( 'a title is one line of 1 to 200 characters: none, only blanks, no text, a line break, a control character, the marks that turn a text are 400 crm_exercises_title and 201 characters is 400 crm_exercises_title_long - for a new plan and for a rename'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ), $bad === [] && tpSnap( $where, $adaId ) === $before );

[ $status, $made ] = $post( 'template-save', [ 'title' => "  Beginner [[x]] <b>y</b> \t" ] );
$beginner = (int) ( $made['template']['id'] ?? 0 );
check( 'a plan is made with its title as typed apart from the blanks around it - the shortcode and the markup stay text - and the answer is the list and that plan, empty, with a state', $status === 200 && $made['template']['title'] === 'Beginner [[x]] <b>y</b>' && $made['template']['rows'] === 0 && $made['items'] === [] && $made['template']['changed'] !== ''
	&& preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z[0-9a-f]{12}$/D', $made['template']['changed'] ) === 1 && in_array( $beginner, array_column( $made['templates'], 'id' ), true ) === true );
check( 'a title of 200 characters is made, and the same title twice makes two plans', $code( $post( 'template-save', [ 'title' => str_repeat( 'ä', 200 ) ] ) ) === '200 -' && $make( 'Twin' ) > 0 && $make( 'Twin' ) > 0 && tpCount( $where, 'exercise_templates', 'title = \'Twin\'' ) === 2 );

$was = $state( $beginner );
[ $status, $renamed ] = $post( 'template-save', [ 'template' => $beginner, 'was' => $was, 'title' => 'Beginner' ] );
check( 'a plan is renamed with the state the window read: 200, the new title, a new state', $status === 200 && $renamed['template']['title'] === 'Beginner' && $renamed['template']['changed'] !== $was && $state( $beginner ) === $renamed['template']['changed'] );
$snap = tpSnap( $where, $adaId );
$answers = [ $post( 'template-save', [ 'template' => $beginner, 'was' => $was, 'title' => 'Lost' ] ), $post( 'template-save', [ 'template' => $beginner, 'title' => 'Lost' ] ), $post( 'template-save', [ 'template' => 99999, 'was' => '', 'title' => 'Lost' ] ), $post( 'template-save', [ 'template' => 'x', 'was' => '', 'title' => 'Lost' ] ) ];
check( 'a rename with the state of a window that is behind is 409 crm_exercises_template_changed with the plan as it is stored, one with no state is 400 crm_exercises_template_was, a plan that is not there 404 and an id that is none 400 - nothing is written',
	$code( $answers[0] ) === '409 crm_exercises_template_changed' && ( $answers[0][1]['template']['title'] ?? '' ) === 'Beginner' && ( $answers[0][1]['template']['changed'] ?? '' ) === $renamed['template']['changed'] && array_keys( $answers[0][1]['items'] ?? [ 1 ] ) === [] && isset( $answers[0][1]['templates'] ) === true
	&& $code( $answers[1] ) === '400 crm_exercises_template_was' && $code( $answers[2] ) === '404 crm_exercises_template' && $code( $answers[3] ) === '400 crm_exercises_template_id' && tpSnap( $where, $adaId ) === $snap );

$doomed = $make( 'Doomed' );
$doomedLine = (int) ( $post( 'template-item-add', [ 'template' => $doomed, 'was' => $state( $doomed ), 'exercises' => [ '00002', '2' ] ] )[1]['items'][0]['id'] ?? 0 );
$stale = $state( $doomed );
tpRun( $where, 'UPDATE exercise_templates SET changed = :c WHERE id = :id', [ 'c' => '2026-12-12T10:00:00Zaaaaaaaaaaaa', 'id' => $doomed ] );
$before = tpSnap( $where, $adaId );
$answers = [ $code( $post( 'template-delete', [ 'template' => $doomed, 'was' => $stale ] ) ), $code( $post( 'template-delete', [ 'template' => $doomed ] ) ) ];
check( 'deleting a plan with the state of a window that is behind is 409 crm_exercises_template_changed, with no state 400 crm_exercises_template_was: the plan and its lines stay', $answers === [ '409 crm_exercises_template_changed', '400 crm_exercises_template_was' ] && tpSnap( $where, $adaId ) === $before && tpCount( $where, 'exercise_template_items', 'template = '. $doomed ) === 2 );
[ $status, $deleted ] = $post( 'template-delete', [ 'template' => $doomed, 'was' => '2026-12-12T10:00:00Zaaaaaaaaaaaa' ] );
check( 'deleting a plan takes its lines with it and answers with the list alone, without the plan', $status === 200 && array_keys( $deleted ) === [ 'templates' ] && in_array( $doomed, array_column( $deleted['templates'], 'id' ), true ) === false && tpCount( $where, 'exercise_templates', 'id = '. $doomed ) === 0 && tpCount( $where, 'exercise_template_items', 'template = '. $doomed ) === 0
	&& tpCount( $where, 'exercise_template_items', 'template = '. $base ) === 1 );
check( 'a plan that was deleted is 404 crm_exercises_template for every action that names it, and nothing is made', ( static function() use ( $post, $code, $doomed, $doomedLine, $line, $where ): bool {

	$answers = [
		$code( $post( 'templates', [ 'template' => $doomed ] ) ), $code( $post( 'template-save', [ 'template' => $doomed, 'was' => '', 'title' => 'x' ] ) ), $code( $post( 'template-delete', [ 'template' => $doomed, 'was' => '' ] ) ), $code( $post( 'template-item-add', [ 'template' => $doomed, 'was' => '', 'exercises' => [ '00002' ] ] ) ),
		$code( $post( 'template-item-save', [ 'template' => $doomed, 'was' => '', 'id' => $doomedLine ] + $line() ) ), $code( $post( 'template-item-move', [ 'template' => $doomed, 'was' => '', 'ids' => [ $doomedLine ] ] ) ), $code( $post( 'template-item-remove', [ 'template' => $doomed, 'was' => '', 'id' => $doomedLine ] ) ),
	];

	return array_unique( $answers ) === [ '404 crm_exercises_template' ] && tpCount( $where, 'exercise_templates', 'id = '. $doomed ) === 0 && tpCount( $where, 'exercise_template_items', 'template = '. $doomed ) === 0;
} )() );

// --- the lines: add ----------------------------------------------------------------------------------------------------------------------------------

$plan = $make( 'Lines' );
$was = $state( $plan );
[ $status, $added ] = $post( 'template-item-add', [ 'template' => $plan, 'was' => $was, 'exercises' => [ '00002', 2, '00007', '00002' ] ] );
$ids = array_column( $added['items'] ?? [], 'id' );
check( 'exercises are added at the end in the order given - a name may stand twice, 00002 and 2 are two exercises, a name of digits may come as a whole number - each with no text, no distance, the rhythm once and the mode check; the positions are 0 to 3 and the state is new',
	$status === 200 && array_column( $added['items'], 'exercise' ) === [ '00002', '2', '00007', '00002' ] && array_column( $added['items'], 'title' ) === [ 'Scales [[x]] <b>y</b>', 'Two', 'Arpeggio', 'Scales [[x]] <b>y</b>' ] && count( array_unique( $ids ) ) === 4 && $added['template']['rows'] === 4 && $added['template']['changed'] !== $was
	&& tpLines( $where, $plan ) === [ [ '00002', 0, null, 'once', 0, 'check', '' ], [ '2', 1, null, 'once', 0, 'check', '' ], [ '00007', 2, null, 'once', 0, 'check', '' ], [ '00002', 3, null, 'once', 0, 'check', '' ] ] );
$was = $added['template']['changed'];
[ $status, $more ] = $post( 'template-item-add', [ 'template' => $plan, 'was' => $was, 'exercises' => [ '00011' ] ] );
check( 'a second add goes to the end: the old lines keep their ids and their order', $status === 200 && array_column( $more['items'], 'id' ) === array_merge( $ids, [ $more['items'][4]['id'] ] ) && array_column( $more['items'], 'position' ) === [] && array_column( tpLines( $where, $plan ), 1 ) === [ 0, 1, 2, 3, 4 ] );
$was = $more['template']['changed'];
$snap = tpSnap( $where, $adaId );
$bad = [];

foreach( [ 'no exercise' => [ [], '400 crm_exercises_names' ], 'no list' => [ '00002', '400 crm_exercises_names' ], 'a map' => [ [ 'a' => '00002' ], '400 crm_exercises_names' ], 'a name that is no name' => [ [ '../x' ], '400 crm_exercises_names' ], 'an empty name' => [ [ '' ], '400 crm_exercises_names' ], 'a list in the list' => [ [ [ '00002' ] ], '400 crm_exercises_names' ], 'a boolean' => [ [ true ], '400 crm_exercises_names' ],
	'a name that is not there' => [ [ '00002', '77777' ], '404 crm_exercises_unknown' ], 'the other 7' => [ [ '7' ], '404 crm_exercises_unknown' ], 'a hidden exercise' => [ [ '00002', '00009' ], '409 crm_exercises_hidden' ], 'more than 200' => [ array_fill( 0, 201, '00002' ), '400 crm_exercises_names' ] ] as $why => [ $names, $expected ] )
	if( ( $answer = $code( $post( 'template-item-add', [ 'template' => $plan, 'was' => $was, 'exercises' => $names ] ) ) ) !== $expected )
		$bad[] = $why. ': '. $answer;

check( 'what exercises may be added: a list of 1 to 200 names of exercises that are there and not hidden - a name that is no name or no list is 400 crm_exercises_names, one that is not there 404 crm_exercises_unknown, a hidden one 409 crm_exercises_hidden - and nothing is written'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ), $bad === [] && tpSnap( $where, $adaId ) === $snap );

$full = $make( 'Full' );
[ $status, $filled ] = $post( 'template-item-add', [ 'template' => $full, 'was' => $state( $full ), 'exercises' => array_fill( 0, 200, '00002' ) ] );
$snap = tpSnap( $where, $adaId );
check( 'a plan takes 200 lines: one call adds 200, with the positions 0 to 199', $status === 200 && count( $filled['items'] ) === 200 && array_column( tpLines( $where, $full ), 1 ) === range( 0, 199 ) );
check( 'a 201st line is 409 crm_exercises_template_full, whether it is one more or the rest of a call that does not fit - nothing is written', $code( $post( 'template-item-add', [ 'template' => $full, 'was' => $filled['template']['changed'], 'exercises' => [ '2' ] ] ) ) === '409 crm_exercises_template_full' && tpSnap( $where, $adaId ) === $snap && tpCount( $where, 'exercise_template_items', 'template = '. $full ) === 200 );
[ $status, $over ] = $post( 'template-item-add', [ 'template' => $plan, 'was' => $was, 'exercises' => array_fill( 0, 196, '2' ) ] );
check( 'a call that adds 196 to 5 lines does not fit: 409, nothing is written, not even the lines that would have fitted', $status === 409 && tpCount( $where, 'exercise_template_items', 'template = '. $plan ) === 5 );

$stale = $was;
$post( 'template-item-add', [ 'template' => $plan, 'was' => $was, 'exercises' => [ '2' ] ] );
$snap = tpSnap( $where, $adaId );
[ $status, $lost ] = $post( 'template-item-add', [ 'template' => $plan, 'was' => $stale, 'exercises' => [ '2' ] ] );
check( 'a second window that read an older state is 409 crm_exercises_template_changed with the plan as the first left it: six lines, the new state - and its add is not written', $status === 409 && ( $lost['code'] ?? '' ) === 'crm_exercises_template_changed' && count( $lost['items'] ?? [] ) === 6 && $lost['template']['changed'] === $state( $plan ) && tpSnap( $where, $adaId ) === $snap && tpCount( $where, 'exercise_template_items', 'template = '. $plan ) === 6 );
$was = $state( $plan );

// --- the lines: save, move, remove -------------------------------------------------------------------------------------------------------------

$lines = array_column( $whole( $plan )['items'], 'id' );
$item = $lines[1];
$save = static fn( int $template, string $was, int $id, array $fields ): array => $post( 'template-item-save', [ 'template' => $template, 'was' => $was, 'id' => $id ] + $fields );
[ $status, $saved ] = $save( $plan, $was, $item, $line( [ 'text' => "  Slowly\r\nwith both hands  ", 'day_offset' => 7, 'rhythm' => 'weekly', 'times' => 3, 'mode' => 'check' ] ) );
check( 'a line is saved as a whole: its text with the line breaks made \n and the blanks taken off, the distance, the rhythm, the number and the mode - and its exercise stays', $status === 200 && $saved['items'][1]['text'] === "Slowly\nwith both hands" && $saved['items'][1]['day_offset'] === 7 && $saved['items'][1]['rhythm'] === 'weekly' && $saved['items'][1]['times'] === 3 && $saved['items'][1]['exercise'] === '2'
	&& tpLines( $where, $plan )[1] === [ '2', 1, 7, 'weekly', 3, 'check', "Slowly\nwith both hands" ] && $saved['template']['changed'] !== $was && count( $saved['items'] ) === 6 );
$was = $saved['template']['changed'];

$ok = [];

foreach( [ 'a distance of 0' => [ 'day_offset' => 0 ], 'a distance of 3650' => [ 'day_offset' => 3650 ], 'a distance as text' => [ 'day_offset' => '12' ], 'no distance, null' => [ 'day_offset' => null ], 'no distance, empty' => [ 'day_offset' => '' ], 'daily with a distance' => [ 'day_offset' => 1, 'rhythm' => 'daily', 'times' => 999 ], 'permanent' => [ 'mode' => 'permanent' ], 'a text of 1000 characters' => [ 'text' => str_repeat( 'ä', 1000 ) ],
	'the number as text' => [ 'times' => '5' ], 'a text with a shortcode' => [ 'text' => 'a [[b]] <i>c</i>' ] ] as $why => $fields ) {

	$answer = $code( $save( $plan, $was, $item, $line( $fields ) ) );
	$ok[] = $answer === '200 -' ? '' : $why. ': '. $answer;
	$was = $state( $plan );
}

check( 'a line takes a distance of 0 or 3650 days or none, a number from 0 to 999, either mode and a text of 1000 characters - a distance and a number may come as text'. ( array_filter( $ok ) === [] ? '' : ' - '. implode( '; ', array_filter( $ok ) ) ), array_filter( $ok ) === [] && tpLines( $where, $plan )[1][6] === 'a [[b]] <i>c</i>' );

$snap = tpSnap( $where, $adaId );
$bad = [];

foreach( [ 'a distance of 3651' => [ [ 'day_offset' => 3651 ], 'crm_exercises_offset' ], 'a negative distance' => [ [ 'day_offset' => -1 ], 'crm_exercises_offset' ], 'a distance with a sign' => [ [ 'day_offset' => '+1' ], 'crm_exercises_offset' ], 'a distance of 01' => [ [ 'day_offset' => '01' ], 'crm_exercises_offset' ], 'a distance that is a word' => [ [ 'day_offset' => 'soon' ], 'crm_exercises_offset' ],
	'a distance with a blank' => [ [ 'day_offset' => '1 ' ], 'crm_exercises_offset' ], 'a distance of 4 digits too many' => [ [ 'day_offset' => '10000' ], 'crm_exercises_offset' ], 'a distance as a list' => [ [ 'day_offset' => [ 1 ] ], 'crm_exercises_template_field' ], 'a distance as a fraction' => [ [ 'day_offset' => 1.5 ], 'crm_exercises_template_field' ], 'a distance as a boolean' => [ [ 'day_offset' => true ], 'crm_exercises_template_field' ],
	'a rhythm that is none' => [ [ 'rhythm' => 'monthly' ], 'crm_exercises_rhythm' ], 'a rhythm as a number' => [ [ 'rhythm' => 3 ], 'crm_exercises_rhythm' ], 'daily with no distance' => [ [ 'rhythm' => 'daily', 'day_offset' => null ], 'crm_exercises_template_rhythm_day' ], 'weekly with an empty distance' => [ [ 'rhythm' => 'weekly', 'day_offset' => '' ], 'crm_exercises_template_rhythm_day' ],
	'a number of 1000' => [ [ 'times' => 1000 ], 'crm_exercises_times' ], 'a negative number' => [ [ 'times' => -1 ], 'crm_exercises_times' ], 'a number of 007' => [ [ 'times' => '007' ], 'crm_exercises_times' ], 'a fraction as the number' => [ [ 'times' => 1.5 ], 'crm_exercises_template_field' ], 'a mode that is none' => [ [ 'mode' => 'maybe' ], 'crm_exercises_mode' ],
	'a text of 1001 characters' => [ [ 'text' => str_repeat( 'ä', 1001 ) ], 'crm_exercises_text_long' ], 'a text with a control character' => [ [ 'text' => "a\x01b" ], 'crm_exercises_text' ], 'a text with a null byte' => [ [ 'text' => "a\0b" ], 'crm_exercises_text' ], 'a text with the mark that turns a text' => [ [ 'text' => "a\u{202E}b" ], 'crm_exercises_text' ],
	'a text that is no text' => [ [ 'text' => [ 'x' ] ], 'crm_exercises_template_field' ] ] as $why => [ $fields, $expected ] )
	if( ( $answer = $code( $save( $plan, $was, $item, $line( $fields ) ) ) ) !== '400 '. $expected )
		$bad[] = $why. ': '. $answer;

foreach( [ 'text', 'day_offset', 'rhythm', 'times', 'mode' ] as $field ) {

	$fields = $line();
	unset( $fields[$field] );

	if( ( $answer = $code( $save( $plan, $was, $item, $fields ) ) ) !== '400 crm_exercises_template_field' )
		$bad[] = 'no '. $field. ': '. $answer;
}

check( 'every field of a line is checked: the distance (0 to 3650, or none), the rhythm - one that repeats needs a distance -, the number (0 to 999), the mode and the text (1000 characters, no control character) are 400 with a code of their own, a field that is missing is 400 crm_exercises_template_field - nothing is written'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ), $bad === [] && tpSnap( $where, $adaId ) === $snap );

$other = $post( 'template-item-add', [ 'template' => $base, 'was' => $state( $base ), 'exercises' => [ '2' ] ] )[1]['items'][1]['id'] ?? 0;
$snap = tpSnap( $where, $adaId );
$answers = [ $code( $save( $plan, $was, (int) $other, $line() ) ), $code( $save( $plan, $was, 999999, $line() ) ), $code( $save( $plan, $was, 0, $line() ) ), $code( $post( 'template-item-save', [ 'template' => $plan, 'was' => $was, 'id' => 'x' ] + $line() ) ),
	$code( $post( 'template-item-remove', [ 'template' => $plan, 'was' => $was, 'id' => (int) $other ] ) ), $code( $post( 'template-item-remove', [ 'template' => $plan, 'was' => $was, 'id' => 'x' ] ) ) ];
check( 'a line of another plan, or one that is not there, is 404 crm_exercises_template_item - saved or taken out - and an id that is none is 400 crm_exercises_template_item_id; nothing is written', $answers === [ '404 crm_exercises_template_item', '404 crm_exercises_template_item', '400 crm_exercises_template_item_id', '400 crm_exercises_template_item_id', '404 crm_exercises_template_item', '400 crm_exercises_template_item_id' ] && tpSnap( $where, $adaId ) === $snap );
$otherSnap = tpLines( $where, $base );

$answers = [ $code( $save( $plan, $was, $item, $line() + [ 'exercise' => '2' ] ) ), $code( $save( $plan, $state( $plan ), $item, $line() + [ 'exercise' => 2 ] ) ), $code( $save( $plan, $state( $plan ), $item, $line() + [ 'exercise' => '00002' ] ) ), $code( $save( $plan, $state( $plan ), $item, $line() + [ 'exercise' => '../x' ] ) ), $code( $save( $plan, $state( $plan ), $item, $line() + [ 'exercise' => [ '2' ] ] ) ) ];
check( 'the exercise of a line is not changed by saving it: naming its own exercise - as text or as a whole number - is saved, naming another is 400 crm_exercises_template_exercise_fixed, a name that is no name 400 crm_exercises_exercise', $answers === [ '200 -', '200 -', '400 crm_exercises_template_exercise_fixed', '400 crm_exercises_exercise', '400 crm_exercises_exercise' ] && tpLines( $where, $plan )[1][0] === '2' );
$was = $state( $plan );

// A line whose exercise is hidden after the line was made is saved, and one whose exercise is gone too
$hideLater = $make( 'Hide later' );
$hl = $post( 'template-item-add', [ 'template' => $hideLater, 'was' => $state( $hideLater ), 'exercises' => [ '00011', '00007' ] ] )[1];
tpHide( $where, '00011', true );
$typeArray = (array) include $where. '/private/elements/crm-exercises.php';
unset( $typeArray['*']['00007'] );
tpType( $where, '<?php return '. var_export( $typeArray, true ). ';' );
$both = $whole( $hideLater );
check( 'a hidden exercise is shown as hidden and one that is gone from the type as missing, with no title - the plan is read all the same', array_column( $both['items'], 'hidden' ) === [ true, false ] && array_column( $both['items'], 'missing' ) === [ false, true ] && $both['items'][1]['title'] === '' && $both['items'][0]['title'] === 'Trills' );
$hs = $save( $hideLater, $both['template']['changed'], $both['items'][0]['id'], $line( [ 'text' => 'still saved', 'day_offset' => 2 ] ) );
$gs = $save( $hideLater, $hs[1]['template']['changed'] ?? '', $both['items'][1]['id'], $line( [ 'text' => 'saved too' ] ) );
check( 'a line whose exercise is hidden is saved, and so is one whose exercise is gone, and both are taken out: neither keeps a line from being changed', $hs[0] === 200 && $gs[0] === 200 && tpLines( $where, $hideLater )[0][6] === 'still saved' && tpLines( $where, $hideLater )[1][6] === 'saved too'
	&& $code( $post( 'template-item-remove', [ 'template' => $hideLater, 'was' => $gs[1]['template']['changed'], 'id' => $both['items'][1]['id'] ] ) ) === '200 -' && tpCount( $where, 'exercise_template_items', 'template = '. $hideLater ) === 1 );
tpType( $where, $typeFile );

// Move
$ids = array_column( $whole( $plan )['items'], 'id' );
$was = $state( $plan );
$order = [ $ids[3], $ids[0], $ids[5], $ids[1], $ids[4], $ids[2] ];
[ $status, $moved ] = $post( 'template-item-move', [ 'template' => $plan, 'was' => $was, 'ids' => $order ] );
check( 'the lines are put in another order with the ids of all of them: the answer has them in that order, the positions are 0 to 5 and the state is new', $status === 200 && array_column( $moved['items'], 'id' ) === $order && array_map( 'intval', array_column( tpRows( $where, 'SELECT id, position FROM exercise_template_items WHERE template = :t ORDER BY position', [ 't' => $plan ] ), 'id' ) ) === $order && $moved['template']['changed'] !== $was );
$was = $moved['template']['changed'];
$snap = tpSnap( $where, $adaId );
$bad = [];

foreach( [ 'a line missing' => array_slice( $order, 1 ), 'a line twice' => array_merge( array_slice( $order, 1 ), [ $order[1] ] ), 'a line of another plan' => array_merge( array_slice( $order, 1 ), [ (int) $other ] ), 'no list' => 'x', 'a map' => [ 'a' => $order[0] ], 'a zero' => [ 0, 1 ], 'a name' => [ 'a' ], 'a list in the list' => [ [ 1 ] ], 'an empty list' => [] ] as $why => $ids2 )
	if( ( $answer = $code( $post( 'template-item-move', [ 'template' => $plan, 'was' => $was, 'ids' => $ids2 ] ) ) ) !== '400 crm_exercises_template_order' )
		$bad[] = $why. ': '. $answer;

check( 'an order that does not name each line of the plan exactly once - one missing, one twice, one of another plan, no list, an id that is none, none at all for a plan with lines - is 400 crm_exercises_template_order and writes nothing'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ), $bad === [] && tpSnap( $where, $adaId ) === $snap );
$empty = $make( 'Empty' );
check( 'the order of a plan with no line is the empty list', $code( $post( 'template-item-move', [ 'template' => $empty, 'was' => $state( $empty ), 'ids' => [] ] ) ) === '200 -' );

// Remove
$was = $state( $plan );
$gone = $order[2];
[ $status, $removed ] = $post( 'template-item-remove', [ 'template' => $plan, 'was' => $was, 'id' => $gone ] );
check( 'a line is taken out and the positions close up with no gap: 0 to 4, in the order they had; the state is new', $status === 200 && count( $removed['items'] ) === 5 && in_array( $gone, array_column( $removed['items'], 'id' ), true ) === false && array_column( tpLines( $where, $plan ), 1 ) === [ 0, 1, 2, 3, 4 ] && array_column( $removed['items'], 'id' ) === array_values( array_diff( $order, [ $gone ] ) ) && $removed['template']['changed'] !== $was );
check( 'the last line is taken out too, and a plan with no line stays', ( static function() use ( $post, $code, $make, $state, $where ): bool {

	$one = $make( 'One line' );
	$line = $post( 'template-item-add', [ 'template' => $one, 'was' => $state( $one ), 'exercises' => [ '2' ] ] )[1]['items'][0]['id'];

	return $code( $post( 'template-item-remove', [ 'template' => $one, 'was' => $state( $one ), 'id' => $line ] ) ) === '200 -' && tpCount( $where, 'exercise_templates', 'id = '. $one ) === 1 && tpCount( $where, 'exercise_template_items', 'template = '. $one ) === 0;
} )() );

// --- two windows --------------------------------------------------------------------------------------------------------------------------------------

$two = $make( 'Two windows' );
$read = $state( $two );
$next = $post( 'template-item-add', [ 'template' => $two, 'was' => $read, 'exercises' => [ '00002', '2' ] ] )[1];
$first = $next['items'][0]['id'];
$snap = tpSnap( $where, $adaId );
$stale = [
	'template-save' => [ 'template' => $two, 'was' => $read, 'title' => 'Late' ],
	'template-delete' => [ 'template' => $two, 'was' => $read ],
	'template-item-add' => [ 'template' => $two, 'was' => $read, 'exercises' => [ '2' ] ],
	'template-item-save' => [ 'template' => $two, 'was' => $read, 'id' => $first ] + $line( [ 'text' => 'Late' ] ),
	'template-item-move' => [ 'template' => $two, 'was' => $read, 'ids' => array_reverse( array_column( $next['items'], 'id' ) ) ],
	'template-item-remove' => [ 'template' => $two, 'was' => $read, 'id' => $first ],
];
$answers = [];

foreach( $stale as $action => $data )
	$answers[$action] = $post( $action, $data );

check( 'a window that read an older state is refused by each of the six ways that change a plan: 409 crm_exercises_template_changed, nothing is written, and the body is the plan as it is stored - the list, the plan with the new state, its two lines',
	array_values( array_unique( array_map( $code, $answers ) ) ) === [ '409 crm_exercises_template_changed' ] && tpSnap( $where, $adaId ) === $snap && array_values( array_unique( array_map( static fn( array $answer ): string => (string) ( $answer[1]['template']['changed'] ?? '' ), $answers ) ) ) === [ $next['template']['changed'] ] && array_values( array_unique( array_map( static fn( array $answer ): int => count( $answer[1]['items'] ?? [] ), $answers ) ) ) === [ 2 ] );
$fresh = $state( $two );
$changes = [ $post( 'template-save', [ 'template' => $two, 'was' => $fresh, 'title' => 'Renamed' ] ), $post( 'template-item-add', [ 'template' => $two, 'was' => $state( $two ), 'exercises' => [ '2' ] ] ), $post( 'template-item-save', [ 'template' => $two, 'was' => $state( $two ), 'id' => $first ] + $line( [ 'text' => 'x' ] ) ),
	$post( 'template-item-move', [ 'template' => $two, 'was' => $state( $two ), 'ids' => array_reverse( array_column( $whole( $two )['items'], 'id' ) ) ] ), $post( 'template-item-remove', [ 'template' => $two, 'was' => $state( $two ), 'id' => $first ] ) ];
$states = array_map( static fn( array $answer ): string => (string) ( $answer[1]['template']['changed'] ?? '' ), $changes );
check( 'every way that changes a plan gives it a new state, each different from the one before - two writes in one second are two states', array_values( array_unique( array_map( static fn( array $answer ): int => $answer[0], $changes ) ) ) === [ 200 ] && count( array_unique( array_merge( $states, [ $fresh ] ) ) ) === 6 );

// --- the library says which standard plans an exercise is in; an exercise a line names is not deleted -------------------------------------------------

$lib = static function() use ( $where, $admin ): array {

	$by = [];

	foreach( (array) ( tpPost( $where, $admin, 'crm-exercises/library', [] )[1]['exercises'] ?? [] ) as $entry )
		$by['x'. $entry['id']] = $entry;

	return $by;
};
$titles = static fn( array $entry ): array => array_column( $entry['plans'] ?? [], 'title' );
$by = $lib();
check( 'the library names for each exercise the standard plans it is in, each plan once however many lines of it the exercise has, by title, and counts them: Scales is in Base, Full and Lines (two lines of Lines), Two in Base, Lines and the plan of two windows, Arpeggio in Lines, Trills in Hide later and Lines, the hidden one in none',
	$titles( $by['x00002'] ) === [ 'Base', 'Full', 'Lines' ] && $by['x00002']['templates'] === 3 && $titles( $by['x2'] ) === [ 'Base', 'Lines', 'Renamed' ] && $by['x2']['templates'] === 3 && $titles( $by['x00007'] ) === [ 'Lines' ] && $titles( $by['x00011'] ) === [ 'Hide later', 'Lines' ] && $by['x00011']['templates'] === 2
	&& $by['x00009']['plans'] === [] && $by['x00009']['templates'] === 0 && array_keys( $by['x00002']['plans'][0] ) === [ 'id', 'title' ] && $by['x00002']['plans'][0]['id'] === $base && array_keys( $by['x00002'] ) === [ 'id', 'exists', 'media', 'assignments', 'templates', 'plans' ] );
$ghost = tpRun( $where, 'INSERT INTO exercise_template_items ( template, exercise, position ) VALUES ( :t, :e, 9 )', [ 't' => $hideLater, 'e' => '00099' ] );
$by = $lib();
check( 'a line whose exercise is gone from the type is in the library as an exercise that does not exist, with its plans', $ghost === 'ok' && ( $by['x00099']['exists'] ?? true ) === false && $titles( $by['x00099'] ) === [ 'Hide later' ] && $by['x00099']['templates'] === 1 );
tpRun( $where, 'DELETE FROM exercise_template_items WHERE exercise = :e', [ 'e' => '00099' ] );
$beforeRename = $titles( $lib()['x2'] );
$post( 'template-save', [ 'template' => $base, 'was' => $state( $base ), 'title' => 'Zebra' ] );
check( 'a plan that is given another title has it in the library, in its place by title', $titles( $lib()['x2'] ) === [ 'Lines', 'Renamed', 'Zebra' ] && $beforeRename === [ 'Base', 'Lines', 'Renamed' ] );
$post( 'template-save', [ 'template' => $base, 'was' => $state( $base ), 'title' => 'Base' ] );

tpExercise( $where, $admin, '00044', 'Only in a plan' );
$sole = $make( 'Sole' );
[ , $soleAdded ] = $post( 'template-item-add', [ 'template' => $sole, 'was' => $state( $sole ), 'exercises' => [ '00044' ] ] );
$veto = tpPost( $where, $admin, 'elements/delete', [ 'type' => 'crm-exercises', 'uri' => '00044' ] );
check( 'an exercise that only a line of a standard plan names is not deleted: 409 crm_elements_vetoed with a sentence of the package - and it is there', $veto[0] === 409 && ( $veto[1]['code'] ?? '' ) === 'crm_elements_vetoed' && trim( (string) ( $veto[1]['error'] ?? '' ) ) !== '' && in_array( '00044', array_column( tpBody( $where, $admin, 'elements/list', [ 'type' => 'crm-exercises', 'locale' => 'de_DE' ] )['elements'] ?? [], 'uri' ), true ) === true );
$post( 'template-item-remove', [ 'template' => $sole, 'was' => $soleAdded['template']['changed'], 'id' => $soleAdded['items'][0]['id'] ] );
check( 'with the line taken out the exercise is deleted', tpAnswer( $where, $admin, 'elements/delete', [ 'type' => 'crm-exercises', 'uri' => '00044' ] ) === '200 -' );

// --- a type that cannot be read -----------------------------------------------------------------------------------------------------------------------

$snap = tpSnap( $where, $adaId );
$bad = [];

foreach( [ 'broken' => '<?php return 5;', 'no model' => '<?php return [ \'*\' => [ \'00002\' => [ \'title\' => \'x\' ] ] ];' ] as $why => $content ) {

	tpType( $where, $content );
	$was = $state( $plan );
	$answers = [
		'one' => $code( $post( 'templates', [ 'template' => $plan ] ) ), 'save' => $code( $post( 'template-save', [ 'template' => $plan, 'was' => $was, 'title' => 'x' ] ) ), 'new' => $code( $post( 'template-save', [ 'title' => 'x' ] ) ), 'add' => $code( $post( 'template-item-add', [ 'template' => $plan, 'was' => $was, 'exercises' => [ '00002' ] ] ) ),
		'item' => $code( $save( $plan, $was, $item, $line() ) ), 'move' => $code( $post( 'template-item-move', [ 'template' => $plan, 'was' => $was, 'ids' => [] ] ) ), 'remove' => $code( $post( 'template-item-remove', [ 'template' => $plan, 'was' => $was, 'id' => $item ] ) ),
	];

	if( array_values( array_unique( $answers ) ) !== [ '503 crm_exercises_type' ] )
		$bad[] = $why. ' '. implode( ',', $answers );

	// The list names no exercise, and is read all the same; the plan is deleted without reading a line
	if( $code( $post( 'templates', [] ) ) !== '200 -' )
		$bad[] = $why. ' list';
}

tpType( $where, $typeFile );
check( 'a type that is broken or has no model is 503 crm_exercises_type for every action that reads or writes lines - never an empty plan, never "no exercise" - the list of the plans is read all the same, and nothing is written'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ), $bad === [] && tpSnap( $where, $adaId ) === $snap && $code( $post( 'templates', [ 'template' => $plan ] ) ) === '200 -' );

// --- plan-apply ------------------------------------------------------------------------------------------------------------------------------------------

echo "\nA standard plan added to the plan of a client\n";

$state0 = static fn( int $client ): string => (string) ( tpPost( $where, $crm, 'crm-exercises/plan', [ 'client' => $client ] )[1]['plan']['changed'] ?? '' );
$apply = static fn( int $client, int $template, string $start, ?string $was = null, ?string $templateWas = null, ?array $session = null ): array => tpPost( $where, $session ?? $crm, 'crm-exercises/plan-apply', [ 'client' => $client, 'was' => $was ?? $state0( $client ), 'template' => $template, 'template_was' => $templateWas ?? $state( $template ), 'start' => $start ] );
$planOf = static fn( int $client ): array => (array) ( tpPost( $where, $crm, 'crm-exercises/plan', [ 'client' => $client ] )[1] ?? [] );
$lineOf = static fn( array $item ): array => [ $item['exercise'], $item['text'], $item['day'], $item['rhythm'], $item['times'], $item['mode'] ];
$fill = static function( string $title, array $rows ) use ( $post, $make, $state, $line ): int {

	$template = $make( $title );
	$added = $post( 'template-item-add', [ 'template' => $template, 'was' => $state( $template ), 'exercises' => array_column( $rows, 0 ) ] )[1];

	foreach( $rows as $index => [ , $fields ] ) {

		$saved = $post( 'template-item-save', [ 'template' => $template, 'was' => $state( $template ), 'id' => $added['items'][$index]['id'] ] + $line( $fields ) );

		if( $saved[0] !== 200 )
			echo "FAIL  - the line $index of the plan $title was not saved: ". json_encode( $saved[1] ). "\n";
	}

	return $template;
};

$course = $fill( 'Course [[x]] <b>y</b>', [
	[ '00002', [ 'text' => 'Start', 'day_offset' => 0 ] ],
	[ '2', [ 'text' => 'Weekly', 'day_offset' => 7, 'rhythm' => 'weekly', 'times' => 3 ] ],
	[ '00007', [ 'text' => 'Always', 'mode' => 'permanent' ] ],
	[ '00002', [ 'text' => 'Daily [[y]]', 'day_offset' => 14, 'rhythm' => 'daily' ] ],
] );
$post( 'item-add', [ 'client' => $adaId, 'was' => '', 'exercises' => [ '00011' ] ] );
tpPost( $where, $crm, 'crm-exercises/plan-save', [ 'client' => $adaId, 'was' => $state0( $adaId ), 'view' => 'calendar', 'text' => 'Page text' ] );
$adaBefore = $planOf( $adaId );
$courseBefore = tpSnap( $where, 0 );
$logBefore = tpLog( $where, $adaId );
[ $status, $applied ] = $apply( $adaId, $course, '2026-12-28' );

check( 'plan-apply copies the lines to the end of the plan: 200, in their order after the assignment that was there - with the text, the rhythm, the number and the mode as the line has them, the day the start day and the distance make (over the turn of the month and of the year), none where the line has no distance',
	$status === 200 && array_map( $lineOf, $applied['items'] ) === [ [ '00011', '', '', 'once', 0, 'check' ], [ '00002', 'Start', '2026-12-28', 'once', 0, 'check' ], [ '2', 'Weekly', '2027-01-04', 'weekly', 3, 'check' ], [ '00007', 'Always', '', 'once', 0, 'permanent' ], [ '00002', 'Daily [[y]]', '2027-01-11', 'daily', 0, 'check' ] ]
	&& array_column( tpAssigned( $where, $adaId ), 1 ) === [ 0, 1, 2, 3, 4 ] && array_column( $applied['items'], 'title' ) === [ 'Trills', 'Scales [[x]] <b>y</b>', 'Two', 'Arpeggio', 'Scales [[x]] <b>y</b>' ] );
check( 'the answer is the plan in the form of crm-exercises/plan, with its view and its text as they were and a new state, and the lines that were left out: none', array_keys( $applied ) === [ 'client', 'today', 'plan', 'items', 'accounts', 'skipped' ] && $applied['skipped'] === [] && $applied['plan']['view'] === 'calendar' && $applied['plan']['text'] === 'Page text'
	&& $applied['plan']['changed'] !== $adaBefore['plan']['changed'] && array_diff_key( $planOf( $adaId ), [ 'skipped' => 1 ] ) === array_diff_key( $applied, [ 'skipped' => 1 ] ) );
$log = tpLog( $where, $adaId );
check( 'ONE line of the logbook is written for the whole: plan-applied, by the account that did it, with the id of the standard plan as reference and its title - as the data it is, the shortcode and the markup stay text - and the number of assignments made; none of the kind exercise-assigned for the lines',
	count( $log ) === count( $logBefore ) + 1 && $log[count( $log ) - 1] === [ 'kind' => 'plan-applied', 'ref' => (string) $course, 'by' => 'crm@example.org', 'data' => [ 'title' => 'Course [[x]] <b>y</b>', 'rows' => 4 ] ] && array_column( $log, 'kind' ) === [ 'exercise-assigned', 'plan-applied' ] );
$row = tpRows( $where, 'SELECT source, client_id FROM logbook WHERE kind = \'plan-applied\'' );
check( 'the line is the package\'s and the client\'s', $row === [ [ 'source' => 'crm-exercises', 'client_id' => (string) $adaId ] ] || $row === [ [ 'source' => 'crm-exercises', 'client_id' => $adaId ] ] );
$listed = tpBody( $where, $admin, 'crm-logbook/list', [ 'client' => (string) $adaId ] );
check( 'the logbook of the client lists the line with its kind and the title as data, with no sentence of its own', count( array_filter( (array) ( $listed['entries'] ?? [] ), static fn( array $entry ): bool => $entry['kind'] === 'plan-applied' && $entry['source'] === 'crm-exercises' && $entry['text'] === '' && ( $entry['data']['title'] ?? '' ) === 'Course [[x]] <b>y</b>' ) ) === 1 );
check( 'the standard plan is as it was after it was copied: its state, its lines', $courseBefore === tpSnap( $where, 0 ) );

// What is copied is a copy
$assigned = tpAssigned( $where, $adaId );
$first = $whole( $course )['items'][0]['id'];
$post( 'template-item-save', [ 'template' => $course, 'was' => $state( $course ), 'id' => $first ] + $line( [ 'text' => 'Changed in the plan', 'day_offset' => 90, 'rhythm' => 'weekly', 'times' => 9, 'mode' => 'permanent' ] ) );
$post( 'template-item-remove', [ 'template' => $course, 'was' => $state( $course ), 'id' => $whole( $course )['items'][1]['id'] ] );
$post( 'template-save', [ 'template' => $course, 'was' => $state( $course ), 'title' => 'Course, changed' ] );
check( 'a later change of the standard plan - a line saved, one taken out, the title - changes no plan: the assignments of the client are as they were, and the line of the logbook keeps the title it had', tpAssigned( $where, $adaId ) === $assigned && array_slice( tpLog( $where, $adaId ), -1 )[0]['data']['title'] === 'Course [[x]] <b>y</b>' );
[ $status, $twice ] = $apply( $adaId, $course, '2027-03-01' );
check( 'the plan is added once more as it is now: after the five assignments, three more - the positions 5 to 7 - with the days of the new start day (the line that was saved with a distance of 90 days has it)', $status === 200 && count( $twice['items'] ) === 8 && array_column( tpAssigned( $where, $adaId ), 1 ) === range( 0, 7 ) && array_map( $lineOf, array_slice( $twice['items'], 5 ) ) === [ [ '00002', 'Changed in the plan', '2027-05-30', 'weekly', 9, 'permanent' ], [ '00007', 'Always', '', 'once', 0, 'permanent' ], [ '00002', 'Daily [[y]]', '2027-03-15', 'daily', 0, 'check' ] ] );
check( 'and the standard plan is read as it is, with the state the changes gave it, and its lines', $whole( $course )['template']['title'] === 'Course, changed' && count( $whole( $course )['items'] ) === 3 );
check( 'the list is by title, capitals not counting, whatever the order the plans were made in', ( function () use ( $post ) { $t = array_column( $post( 'templates', [] )[1]['templates'] ?? [], 'title' ); $s = $t; usort( $s, 'strcasecmp' ); return count( $t ) > 3 && $t === $s; } )() );

// The days
$dates = $fill( 'Dates', array_map( static fn( int $offset ): array => [ '00002', [ 'day_offset' => $offset ] ], [ 0, 1, 2, 3, 400, 3650 ] ) );
$oracle = static fn( string $start, array $offsets ): array => array_map( static fn( int $offset ): string => ( new \DateTimeImmutable( $start, new \DateTimeZone( 'UTC' ) ) )->modify( '+'. $offset. ' days' )->format( 'Y-m-d' ), $offsets );
$bad = [];
$cases = [ '2026-12-30' => [ '2026-12-30', '2026-12-31', '2027-01-01', '2027-01-02' ], '2027-02-27' => [ '2027-02-27', '2027-02-28', '2027-03-01', '2027-03-02' ], '2028-02-27' => [ '2028-02-27', '2028-02-28', '2028-02-29', '2028-03-01' ], '2000-01-01' => [ '2000-01-01', '2000-01-02', '2000-01-03', '2000-01-04' ] ];

foreach( $cases as $start => $expected ) {

	$client = (int) tpClientRow( $where, $admin, 'Dates '. $start )['id'];
	$days = array_column( ( $apply( $client, $dates, $start )[1]['items'] ?? [] ), 'day' );

	if( $days !== array_merge( $expected, $oracle( $start, [ 400, 3650 ] ) ) )
		$bad[] = $start. ': '. implode( ' ', $days );
}

// 2100 is no leap year, and its last day is the last day of the plan: no distance of 400 days leads from there
$short = $fill( 'Dates short', array_map( static fn( int $offset ): array => [ '00002', [ 'day_offset' => $offset ] ], [ 0, 1, 2, 3 ] ) );
$late = (int) tpClientRow( $where, $admin, 'Dates 2100' )['id'];

if( array_column( ( $apply( $late, $short, '2100-02-27' )[1]['items'] ?? [] ), 'day' ) !== [ '2100-02-27', '2100-02-28', '2100-03-01', '2100-03-02' ] )
	$bad[] = '2100-02-27';

$edge = (int) tpClientRow( $where, $admin, 'Dates edge' )['id'];

if( array_column( ( $apply( $edge, $short, '2100-12-28' )[1]['items'] ?? [] ), 'day' ) !== [ '2100-12-28', '2100-12-29', '2100-12-30', '2100-12-31' ] || $code( $apply( $edge, $short, '2100-12-29' ) ) !== '400 crm_exercises_apply_day' )
	$bad[] = '2100-12-28';

check( 'the days are calendar days from the start day: over the end of a month, of a year, of February in a year with a 29th, in one without and in 2100 (no leap year), from the first and up to the last day of the plan, and for a distance of 400 and of 3650 days'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ), $bad === [] );

$zones = [];

foreach( [ 'UTC', 'Europe/Berlin', 'America/New_York', 'Pacific/Auckland' ] as $zone ) {

	date_default_timezone_set( $zone );
	$shifted = $fill( 'Shifted '. $zone, array_map( static fn( int $offset ): array => [ '2', [ 'day_offset' => $offset ] ], [ 0, 1, 2, 7 ] ) );
	$client = (int) tpClientRow( $where, $admin, 'Zone '. $zone )['id'];
	$put = array_column( ( $apply( $client, $shifted, '2026-03-28' )[1]['items'] ?? [] ), 'day' );
	$back = array_column( ( $apply( $client, $shifted, '2026-10-24' )[1]['items'] ?? [] ), 'day' );
	$south = array_column( ( $apply( $client, $shifted, '2026-09-26' )[1]['items'] ?? [] ), 'day' );

	if( $put !== [ '2026-03-28', '2026-03-29', '2026-03-30', '2026-04-04' ] )
		$zones[] = $zone. ' put forward '. implode( ' ', $put );

	if( array_slice( $back, 4, 4 ) !== [ '2026-10-24', '2026-10-25', '2026-10-26', '2026-10-31' ] || array_slice( $south, 8, 4 ) !== [ '2026-09-26', '2026-09-27', '2026-09-28', '2026-10-03' ] )
		$zones[] = $zone. ' put back or south '. implode( ' ', $back ). ' / '. implode( ' ', $south );
}

date_default_timezone_set( 'UTC' );
check( 'the zone of the server moves no day: with the clock put forward, put back, and in the south the days of a plan are the same, in four zones'. ( $zones === [] ? '' : ' - '. implode( '; ', $zones ) ), $zones === [] );

// --- what plan-apply refuses -----------------------------------------------------------------------------------------------------------------------

$courseStale = $state( $course );
$post( 'template-save', [ 'template' => $course, 'was' => $courseStale, 'title' => 'Course' ] );
$planStale = $state0( $adaId );
tpPost( $where, $crm, 'crm-exercises/plan-save', [ 'client' => $adaId, 'was' => $planStale, 'view' => 'calendar', 'text' => 'Page text 2' ] );
$snap = tpSnap( $where, $adaId );
$tplSnap = tpSnap( $where, 0 );
[ $s1, $b1 ] = $apply( $adaId, $course, '2026-12-28', $planStale );
check( 'a window whose plan is behind is 409 crm_exercises_changed with the plan as it is stored - its new state, its eight assignments - and no list of lines that were left out; nothing is written', $s1 === 409 && ( $b1['code'] ?? '' ) === 'crm_exercises_changed' && ( $b1['plan']['changed'] ?? '' ) === $state0( $adaId ) && count( $b1['items'] ?? [] ) === 8 && isset( $b1['skipped'] ) === false
	&& tpSnap( $where, $adaId ) === $snap && tpSnap( $where, 0 ) === $tplSnap );
[ $s2, $b2 ] = $apply( $adaId, $course, '2026-12-28', null, $courseStale );
check( 'a window that saw other lines of the standard plan than are stored (its state is behind) is 409 crm_exercises_template_changed: the body holds the standard plan as it is stored - `standard`, with the plan and its three lines; nothing is written',
	$s2 === 409 && ( $b2['code'] ?? '' ) === 'crm_exercises_template_changed' && ( $b2['standard']['template']['changed'] ?? '' ) === $state( $course ) && ( $b2['standard']['template']['title'] ?? '' ) === 'Course' && count( $b2['standard']['items'] ?? [] ) === 3 && array_keys( $b2['standard'] ?? [] ) === [ 'template', 'items' ] && tpSnap( $where, $adaId ) === $snap && tpSnap( $where, 0 ) === $tplSnap );
check( 'when both states are behind the plan of the client is asked first: 409 crm_exercises_changed', $code( $apply( $adaId, $course, '2026-12-28', $planStale, $courseStale ) ) === '409 crm_exercises_changed' && tpSnap( $where, $adaId ) === $snap );
check( 'the state of the standard plan is asked before the start day is: a stale state with no start day, where a line has a distance, is 409 crm_exercises_template_changed', $code( $apply( $adaId, $course, '', null, $courseStale ) ) === '409 crm_exercises_template_changed' && tpSnap( $where, $adaId ) === $snap );
check( 'the state of the plan is asked before the data: a stale state with a standard plan that is not there is 409 crm_exercises_changed', $code( tpPost( $where, $crm, 'crm-exercises/plan-apply', [ 'client' => $adaId, 'was' => $planStale, 'template' => 99999, 'template_was' => '', 'start' => '' ] ) ) === '409 crm_exercises_changed' );

$bad = [];

foreach( [ 'no start day' => [ [ 'start' => '' ], '400 crm_exercises_start' ], 'no start sent' => [ [ 'start' => null ], '400 crm_exercises_start' ], 'a day that is no day' => [ [ 'start' => '2026-02-30' ], '400 crm_exercises_start' ], 'a day with no zero' => [ [ 'start' => '2026-2-1' ], '400 crm_exercises_start' ],
	'a day with a line break' => [ [ 'start' => "2026-12-28\n" ], '400 crm_exercises_start' ], 'a day with a blank' => [ [ 'start' => ' 2026-12-28' ], '400 crm_exercises_start' ], 'a day before the first' => [ [ 'start' => '1999-12-31' ], '400 crm_exercises_start' ], 'a day after the last' => [ [ 'start' => '2101-01-01' ], '400 crm_exercises_start' ],
	'a day as a number' => [ [ 'start' => 20261228 ], '400 crm_exercises_start' ], 'a day as a list' => [ [ 'start' => [ '2026-12-28' ] ], '400 crm_exercises_start' ], 'a start day so late that a distance leads beyond the last day' => [ [ 'start' => '2100-12-30' ], '400 crm_exercises_apply_day' ],
	'no state of the plan' => [ [ 'was' => null ], '400 crm_exercises_plan_was' ], 'no state of the standard plan' => [ [ 'template_was' => null ], '400 crm_exercises_template_was' ], 'a state of the standard plan as a number' => [ [ 'template_was' => 5 ], '400 crm_exercises_template_was' ],
	'a standard plan that is none' => [ [ 'template' => 'x' ], '400 crm_exercises_template_id' ], 'no standard plan' => [ [ 'template' => null ], '400 crm_exercises_template_id' ], 'a standard plan that is not there' => [ [ 'template' => 99999 ], '404 crm_exercises_template' ],
	'a client that is none' => [ [ 'client' => 'x' ], '400 crm_exercises_client_id' ], 'a client that is not there' => [ [ 'client' => 99999 ], '404 crm_exercises_client' ] ] as $why => [ $over, $expected ] ) {

	// A value that is null is a key that is not sent
	$data = array_filter( $over + [ 'client' => $adaId, 'was' => $state0( $adaId ), 'template' => $course, 'template_was' => $state( $course ), 'start' => '2026-12-28' ], static fn( mixed $value ): bool => $value !== null );
	$answer = $code( tpPost( $where, $crm, 'crm-exercises/plan-apply', $data ) );

	if( $answer !== $expected )
		$bad[] = $why. ': '. $answer;
}

check( 'what plan-apply is asked: a start day that is no day, or none where a line has a distance, is 400 crm_exercises_start; one that leads a distance beyond the last day of the plan 400 crm_exercises_apply_day; a state that is missing, a standard plan or a client that is none or not there 400 or 404 with a code of its own - and nothing is written'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ),
	$bad === [] && tpSnap( $where, $adaId ) === $snap && tpSnap( $where, 0 ) === $tplSnap );

$emptyPlan = $make( 'Nothing in it' );
$snap = tpSnap( $where, $adaId );
$tplSnap = tpSnap( $where, 0 );
check( 'a standard plan with no line is 400 crm_exercises_template_empty, and nothing is written', $code( $apply( $adaId, $emptyPlan, '2026-12-28' ) ) === '400 crm_exercises_template_empty' && tpSnap( $where, $adaId ) === $snap );

// A start day is needed only where a line has a distance
$plainPlan = $fill( 'Plain', [ [ '00002', [ 'text' => 'one' ] ], [ '2', [ 'text' => 'two', 'mode' => 'permanent' ] ] ] );
$dora = (int) tpClientRow( $where, $admin, 'Dora Plain' )['id'];
[ $statusNo, $withNone ] = $apply( $dora, $plainPlan, '' );
$ella = (int) tpClientRow( $where, $admin, 'Ella Plain' )['id'];
[ $statusSome, $withSome ] = $apply( $ella, $plainPlan, '2026-12-28' );
check( 'where no line has a distance the start day is not needed: with none, and with one, the days stay empty', $statusNo === 200 && $statusSome === 200 && array_column( $withNone['items'], 'day' ) === [ '', '' ] && array_column( $withSome['items'], 'day' ) === [ '', '' ] && array_column( $withNone['items'], 'text' ) === [ 'one', 'two' ] );
$snapElla = tpSnap( $where, $ella );
check( 'but a start day that is given and is no day is refused all the same', $code( $apply( $ella, $plainPlan, '2026-02-30' ) ) === '400 crm_exercises_start' && tpSnap( $where, $ella ) === $snapElla );

// A line whose exercise is gone is left out and named
$ghosts = $fill( 'Ghosts', [ [ '00002', [ 'text' => 'first', 'day_offset' => 0 ] ], [ '2', [ 'text' => 'ghost text', 'day_offset' => 1 ] ], [ '00007', [ 'text' => 'last', 'day_offset' => 2 ] ] ] );
tpRun( $where, 'UPDATE exercise_template_items SET exercise = :e WHERE id = :id', [ 'e' => '00099', 'id' => $whole( $ghosts )['items'][1]['id'] ] );
$fiona = (int) tpClientRow( $where, $admin, 'Fiona Ghost' )['id'];
[ $status, $skipped ] = $apply( $fiona, $ghosts, '2026-12-28' );
check( 'a line whose exercise is gone is left out and named in the answer - its exercise and its text - and the others are copied in their order; the number in the logbook is the number made; the standard plan keeps the line',
	$status === 200 && $skipped['skipped'] === [ [ 'exercise' => '00099', 'text' => 'ghost text' ] ] && array_map( $lineOf, $skipped['items'] ) === [ [ '00002', 'first', '2026-12-28', 'once', 0, 'check' ], [ '00007', 'last', '2026-12-30', 'once', 0, 'check' ] ] && array_column( tpAssigned( $where, $fiona ), 1 ) === [ 0, 1 ]
	&& tpLog( $where, $fiona ) === [ [ 'kind' => 'plan-applied', 'ref' => (string) $ghosts, 'by' => 'crm@example.org', 'data' => [ 'title' => 'Ghosts', 'rows' => 2 ] ] ] && count( tpLines( $where, $ghosts ) ) === 3 );

$vanished = $fill( 'Vanished', [ [ '00002', [ 'text' => 'a' ] ], [ '2', [ 'text' => 'b' ] ] ] );
tpRun( $where, 'UPDATE exercise_template_items SET exercise = :e || id WHERE template = :t', [ 'e' => '0009', 't' => $vanished ] );
$nobody = (int) tpClientRow( $where, $admin, 'Nobody Plan' )['id'];
[ $status, $nothing ] = $apply( $nobody, $vanished, '' );
check( 'a standard plan whose lines are all gone writes nothing: 200, the lines named, no assignment, no plan row, no line of the logbook - the state of the plan is as it was', $status === 200 && count( $nothing['skipped'] ) === 2 && array_column( $nothing['skipped'], 'text' ) === [ 'a', 'b' ] && $nothing['items'] === [] && $nothing['plan']['changed'] === '' && tpCount( $where, 'exercise_plans', 'client_id = '. $nobody ) === 0 && tpCount( $where, 'exercise_items', 'client_id = '. $nobody ) === 0 && tpCount( $where, 'logbook', 'client_id = '. $nobody. ' AND kind = \'plan-applied\'' ) === 0 );

// An exercise that is hidden is copied: the standard plan had it already
$hiddenLater = $fill( 'Hidden later', [ [ '00011', [ 'text' => 'hidden now', 'day_offset' => 1 ] ] ] );
tpHide( $where, '00011', true );
$gina = (int) tpClientRow( $where, $admin, 'Gina Hidden' )['id'];
[ $status, $hiddenAdded ] = $apply( $gina, $hiddenLater, '2026-12-28' );
check( 'a line whose exercise is hidden is copied: the standard plan had it, so the plan has it - shown as hidden', $status === 200 && count( $hiddenAdded['items'] ) === 1 && $hiddenAdded['items'][0]['hidden'] === true && $hiddenAdded['items'][0]['exercise'] === '00011' && $hiddenAdded['items'][0]['day'] === '2026-12-29' && $hiddenAdded['skipped'] === []
	&& $code( $post( 'item-add', [ 'client' => $gina, 'was' => $hiddenAdded['plan']['changed'], 'exercises' => [ '00011' ] ] ) ) === '409 crm_exercises_hidden' );
tpType( $where, $typeFile );

// --- the most assignments ---------------------------------------------------------------------------------------------------------------------------

$cora = (int) tpClientRow( $where, $admin, 'Cora Full' )['id'];
$post( 'item-add', [ 'client' => $cora, 'was' => '', 'exercises' => array_fill( 0, 195, '00002' ) ] );
$six = $fill( 'Six', array_fill( 0, 6, [ '2', [ 'text' => 'six' ] ] ) );
$snap = tpSnap( $where, $cora );
check( 'the most assignments is 200 for the result: 195 and a standard plan of six lines is 400 crm_exercises_apply_full, and nothing is written', $code( $apply( $cora, $six, '2026-12-28' ) ) === '400 crm_exercises_apply_full' && tpSnap( $where, $cora ) === $snap && tpCount( $where, 'exercise_items', 'client_id = '. $cora ) === 195 );
$post( 'template-item-remove', [ 'template' => $six, 'was' => $state( $six ), 'id' => $whole( $six )['items'][0]['id'] ] );
[ $status, $limit ] = $apply( $cora, $six, '' );
check( 'with five lines the result is 200 assignments: they are added, the positions are 0 to 199', $status === 200 && count( $limit['items'] ) === 200 && array_column( tpAssigned( $where, $cora ), 1 ) === range( 0, 199 ) );
check( 'and the 201st is refused', $code( $apply( $cora, $plainPlan, '' ) ) === '400 crm_exercises_apply_full' );

$hana = (int) tpClientRow( $where, $admin, 'Hana Skips' )['id'];
$post( 'item-add', [ 'client' => $hana, 'was' => '', 'exercises' => array_fill( 0, 197, '00002' ) ] );
$four = $fill( 'Four', array_fill( 0, 4, [ '2', [] ] ) );
tpRun( $where, 'UPDATE exercise_template_items SET exercise = :e WHERE id = :id', [ 'e' => '00099', 'id' => $whole( $four )['items'][3]['id'] ] );
[ $status, $kept ] = $apply( $hana, $four, '' );
check( 'the lines that are left out are not counted: 197 and a standard plan of four lines, one of them gone, is 200 assignments and 200 - the line is named', $status === 200 && count( $kept['items'] ) === 200 && count( $kept['skipped'] ) === 1 );

// --- a run of the test phase that is not finished ------------------------------------------------------------------------------------------------

$snap = tpSnap( $where, $adaId );
tpRun( $where, 'INSERT INTO settings ( key, value ) VALUES ( :key, :value )', [ 'key' => \Nino\Modules\Crm\Wipe::JOURNAL, 'value' => '{}' ] );
$during = [ $code( $apply( $adaId, $course, '2026-12-28' ) ), $code( $apply( $adaId, $course, '2026-12-28', $planStale, $courseStale ) ) ];
check( 'while a run of the test phase is not finished nothing is added: 409 crm_exercises_wiping - before the states are asked, so a stale one says it too - and nothing is written', $during === [ '409 crm_exercises_wiping', '409 crm_exercises_wiping' ] && tpSnap( $where, $adaId ) === $snap );
tpRun( $where, 'DELETE FROM settings WHERE key = :key', [ 'key' => \Nino\Modules\Crm\Wipe::JOURNAL ] );
check( 'and when it is finished the plan is added to, after the run', $code( $apply( $adaId, $course, '2026-12-28' ) ) === '200 -' );

// --- a type that cannot be read ------------------------------------------------------------------------------------------------------------------

$snap = tpSnap( $where, $adaId );
$bad = [];

foreach( [ 'broken' => '<?php return 5;', 'no model' => '<?php return [ \'*\' => [ \'00002\' => [ \'title\' => \'x\' ] ] ];' ] as $why => $content ) {

	tpType( $where, $content );
	$answer = $code( $apply( $adaId, $course, '2026-12-28', $state0( $adaId ), $state( $course ) ) );

	if( $answer !== '503 crm_exercises_type' )
		$bad[] = $why. ': '. $answer;
}

unlink( $where. '/private/elements/crm-exercises.php' );
clearstatcache();

if( ( $answer = $code( $apply( $adaId, $course, '2026-12-28', $state0( $adaId ), $state( $course ) ) ) ) !== '503 crm_exercises_type' )
	$bad[] = 'no file: '. $answer;

tpType( $where, $typeFile );
check( 'a type that is broken, has no model or is not there is 503 crm_exercises_type - never "the lines are gone" - and nothing is written'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ), $bad === [] && tpSnap( $where, $adaId ) === $snap );

// --- a client that is deleted, the test phase: the standard plans stay -------------------------------------------------------------------------------

echo "\nThe standard plans and a client that is deleted, the test phase\n";

[ $erase, $es ] = tpWorld( 'templates-erasure' );
$eadmin = $es['admin@example.org'];

foreach( [ [ '00002', 'Scales' ], [ '2', 'Two' ] ] as [ $uri, $title ] )
	tpExercise( $erase, $eadmin, $uri, $title );

$epost = static fn( string $action, array $data ): array => tpPost( $erase, $es['crm@example.org'], 'crm-exercises/'. $action, $data );
$tid = (int) ( $epost( 'template-save', [ 'title' => 'Stays' ] )[1]['template']['id'] ?? 0 );
$epost( 'template-item-add', [ 'template' => $tid, 'was' => (string) ( $epost( 'templates', [ 'template' => $tid ] )[1]['template']['changed'] ?? '' ), 'exercises' => [ '00002', '2' ] ] );
$etpl = tpSnap( $erase, 0 );
$leaver = tpClientRow( $erase, $eadmin, 'Leaver' );
$stayer = tpClientRow( $erase, $eadmin, 'Stayer' );

foreach( [ $leaver, $stayer ] as $c )
	$epost( 'plan-apply', [ 'client' => (int) $c['id'], 'was' => '', 'template' => $tid, 'template_was' => (string) ( $epost( 'templates', [ 'template' => $tid ] )[1]['template']['changed'] ?? '' ), 'start' => '2026-12-28' ] );

$applied = tpCount( $erase, 'exercise_items' ) === 4 && tpCount( $erase, 'logbook', 'kind = \'plan-applied\'' ) === 2;
[ $status, $body ] = tpPost( $erase, $eadmin, 'crm-clients/delete', [ 'id' => (string) $leaver['id'], 'confirm' => (string) $leaver['number'] ] );
check( 'a client with a plan that was made from a standard plan is deleted: its assignments, its plan and its line of the logbook go; the other client keeps its own; the standard plan and its lines stay as they were', $applied === true && $status === 200 && ( $body['counts']['exercises'] ?? -1 ) === 2 && tpCount( $erase, 'exercise_items', 'client_id = '. $leaver['id'] ) === 0 && tpCount( $erase, 'exercise_plans', 'client_id = '. $leaver['id'] ) === 0
	&& tpCount( $erase, 'logbook', 'client_id = '. $leaver['id'] ) === 0 && tpCount( $erase, 'exercise_items', 'client_id = '. $stayer['id'] ) === 2 && tpCount( $erase, 'logbook', 'client_id = '. $stayer['id'] .' AND kind = \'plan-applied\'' ) === 1 && tpSnap( $erase, 0 ) === $etpl );
// The word that confirms the test phase, as the CRM ships it in the language of the project
$wipeWord = (string) ( ( (array) include dirname( __DIR__, 2 ). '/Crm/text/de_DE.php' )['[[/_admin/crm/wipe/word]]'] ?? '' );
[ $status, $body ] = tpPost( $erase, $eadmin, 'crm/wipe', [ 'confirm' => $wipeWord ] );
check( 'the test phase takes the plans and assignments of every client and leaves the standard plans with their lines, and they are there to be added to the plan of a client made after it',
	trim( $wipeWord ) !== '' && $status === 200 && tpCount( $erase, 'exercise_items' ) === 0 && tpCount( $erase, 'exercise_plans' ) === 0 && tpCount( $erase, 'clients' ) === 0 && tpSnap( $erase, 0 ) === $etpl && tpCount( $erase, 'exercise_templates' ) === 1 && tpCount( $erase, 'exercise_template_items' ) === 2 );
$fresh = tpClientRow( $erase, $eadmin, 'Fresh' );
$after = $epost( 'plan-apply', [ 'client' => (int) $fresh['id'], 'was' => '', 'template' => $tid, 'template_was' => (string) ( $epost( 'templates', [ 'template' => $tid ] )[1]['template']['changed'] ?? '' ), 'start' => '2026-12-28' ] );
check( 'after the test phase a standard plan is added to a new client', $after[0] === 200 && count( $after[1]['items'] ?? [] ) === 2 );

// --- the actions where Files is off and where the portal is off -------------------------------------------------------------------------------

foreach( [ 'Files' => 'files', 'CrmPortal' => 'crm-portal' ] as $class => $key ) {

	[ $off, $os ] = tpWorld( 'templates-without-'. $key );
	$oadm = $os['admin@example.org'];
	tpExercise( $off, $oadm, '00002', 'Scales' );
	tpExercise( $off, $oadm, '2', 'Two' );
	$client = tpClientRow( $off, $oadm, 'Hana Holm' );
	tpWithout( $off, $class );
	$on = tpTx( $off, static fn( array &$a ): array => [ \Nino\Modules\Crm::featureOn( $a, 'files' ), \Nino\Modules\Crm::featureOn( $a, 'crm-portal' ), \Nino\Modules\Crm::featureOn( $a, 'crm-exercises' ), array_keys( array_filter( \Nino\Modules\Crm\Api::actions( $a ), static fn( array $action ): bool => $action['package'] === 'crm-exercises' ) ) ] );
	check( "with $key off the package is on and the eight actions of the standard plans are entered ". ( $key === 'files' ? 'while those of the media are not' : 'with the media' ), $on[2] === true && $on[$key === 'files' ? 0 : 1] === false && count( array_intersect( $on[3], [ 'crm-exercises/templates', 'crm-exercises/template-save', 'crm-exercises/template-delete', 'crm-exercises/template-item-add', 'crm-exercises/template-item-save',
		'crm-exercises/template-item-move', 'crm-exercises/template-item-remove', 'crm-exercises/plan-apply' ] ) ) === 8 && in_array( 'crm-exercises/media', $on[3], true ) === ( $key !== 'files' ) );

	$o = static fn( string $action, array $data ): array => tpPost( $off, $oadm, 'crm-exercises/'. $action, $data );
	$o1 = $o( 'template-save', [ 'title' => 'Off' ] )[1];
	$tid = (int) ( $o1['template']['id'] ?? 0 );
	$o2 = $o( 'template-item-add', [ 'template' => $tid, 'was' => $o1['template']['changed'] ?? '', 'exercises' => [ '00002', '2' ] ] )[1];
	$o3 = $o( 'template-item-save', [ 'template' => $tid, 'was' => $o2['template']['changed'] ?? '', 'id' => $o2['items'][0]['id'] ?? 0 ] + $line( [ 'day_offset' => 1 ] ) );
	$o4 = $o( 'template-item-move', [ 'template' => $tid, 'was' => $o3[1]['template']['changed'] ?? '', 'ids' => array_reverse( array_column( $o2['items'] ?? [], 'id' ) ) ] );
	[ $status, $o5 ] = $o( 'plan-apply', [ 'client' => (int) $client['id'], 'was' => '', 'template' => $tid, 'template_was' => $o4[1]['template']['changed'] ?? '', 'start' => '2026-12-28' ] );
	check( "with $key off a standard plan is made, filled, changed, put in order and added to the plan of a client: 200 for each, with the days of the start day", $tid > 0 && $o3[0] === 200 && $o4[0] === 200 && $status === 200 && array_column( $o5['items'] ?? [], 'exercise' ) === [ '2', '00002' ] && array_column( $o5['items'] ?? [], 'day' ) === [ '', '2026-12-29' ] );
	check( "the world without $key ran with no warning or notice of PHP", ninoWarnings() === [] );
}

// --- a client that is deleted while a standard plan is added: two real processes, round after round ------------------------------------------------

if( function_exists( 'pcntl_fork' ) === false )
	echo "  --  the deletion of a client against plan-apply in two processes did not run: no pcntl\n";
else {

	[ $race, $rs ] = tpWorld( 'templates-race' );
	$radm = $rs['admin@example.org'];
	tpExercise( $race, $radm, '00002', 'Scales' );
	tpExercise( $race, $radm, '2', 'Two' );
	$rpost = static fn( string $action, array $data ): array => tpPost( $race, $radm, 'crm-exercises/'. $action, $data );
	$rtid = (int) ( $rpost( 'template-save', [ 'title' => 'Raced' ] )[1]['template']['id'] ?? 0 );
	$rfilled = $rpost( 'template-item-add', [ 'template' => $rtid, 'was' => (string) ( $rpost( 'templates', [ 'template' => $rtid ] )[1]['template']['changed'] ?? '' ), 'exercises' => [ '00002', '2' ] ] )[1];
	$rstate = (string) ( $rfilled['template']['changed'] ?? '' );
	$rsnap = tpSnap( $race, 0 );
	$temp = $race. '/race';
	mkdir( $temp, 0755, true );
	$broken = [];
	$orders = [ 'added' => 0, 'refused' => 0 ];

	for( $round = 1; $round <= TP_ROUNDS; $round++ ) {

		$made = tpClientRow( $race, $radm, 'Raced '. $round );
		$cid = (int) $made['id'];
		@unlink( $temp. '/go' );
		$pids = [];

		// The write and the deletion are released by one signal and each waits a time of its own after it: they come in either order, and at about the same moment
		foreach( [ 'add' => [ 'crm-exercises/plan-apply', [ 'client' => $cid, 'was' => '', 'template' => $rtid, 'template_was' => $rstate, 'start' => '2026-12-28' ] ], 'del' => [ 'crm-clients/delete', [ 'id' => (string) $cid, 'confirm' => (string) $made['number'] ] ] ] as $who => [ $action, $data ] ) {
			@unlink( $temp. '/ready-'. $who );
			@unlink( $temp. '/out-'. $who );
			$pids[$who] = tpFork( $race, $radm, $temp, $who, $action, $data, random_int( 0, 40000 ) );
		}

		foreach( array_keys( $pids ) as $who )
			tpWaitFor( $temp. '/ready-'. $who );

		touch( $temp. '/go' );

		foreach( $pids as $pid )
			pcntl_waitpid( $pid, $status );

		$said = (array) json_decode( (string) @file_get_contents( $temp. '/out-add' ), true );
		$deleted = (array) json_decode( (string) @file_get_contents( $temp. '/out-del' ), true );
		$left = tpRows( $race, 'SELECT ( SELECT COUNT(*) FROM exercise_items WHERE client_id = :c ) + ( SELECT COUNT(*) FROM exercise_plans WHERE client_id = :c ) + ( SELECT COUNT(*) FROM logbook WHERE client_id = :c ) + ( SELECT COUNT(*) FROM clients WHERE id = :c ) AS n', [ 'c' => $cid ] )[0]['n'];

		// Whichever came first: the client and everything of it are gone; the standard plan was added to the plan (200, the two assignments), the deletion took them with the client; or the deletion came first and the answer is the 404 of a client that was gone - or
		// the deletion fell between the commit of the write and the read of its answer, and the answer is 200 with the empty plan of a client that is gone. Never anything else, and the standard plan is not touched
		if( ( $deleted[0] ?? 0 ) !== 200 || (int) $left !== 0 || ( $said !== [ 200, '-', 2 ] && $said !== [ 200, '-', 0 ] && $said !== [ 404, 'crm_exercises_client', 0 ] ) )
			$broken[] = $round. ': delete '. json_encode( $deleted ). ', left '. $left. ', said '. json_encode( $said );
		else
			$orders[$said[0] === 200 ? 'added' : 'refused']++;
	}

	if( $broken !== [] )
		fwrite( STDERR, 'BROKEN '. json_encode( array_slice( $broken, 0, 5 ) ). "\n" );

	echo "  --  the rounds went ". $orders['added']. " times write first and ". $orders['refused']. " times deletion first\n";
	check( TP_ROUNDS. ' rounds of plan-apply against the deletion of the client it is for, each in a process of its own and both released by one signal file: after each, nothing of the client is left - no assignment, no plan, no line of the logbook, no client - and the deletion was 200, and the write was answered with its plan, with the empty plan of a client deleted after its commit, or with the 404 of a client that was gone', $broken === [] && array_sum( $orders ) === TP_ROUNDS );
	check( 'the standard plan is as it was after the rounds: the plan, its state and its lines', tpSnap( $race, 0 ) === $rsnap );
	check( 'the database of the race is whole: no row of any table names a client that is not there', tpRows( $race, 'PRAGMA foreign_key_check' ) === [] && tpRows( $race, 'PRAGMA integrity_check' ) === [ [ 'integrity_check' => 'ok' ] ] );
	check( 'the race ran with no warning or notice of PHP', ninoWarnings() === [] );
}

check( 'the suite ran with no warning or notice of PHP', ninoWarnings() === [] );

$a = tpRequest( ninoSandboxDir( ninoSandbox( 'end' ) ) );
ninoDone( $a );

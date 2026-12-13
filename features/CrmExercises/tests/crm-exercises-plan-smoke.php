<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-exercises-plan-smoke.php		The test of the feature CrmExercises, the plan of a client on the server: Schedule - when an assignment is due, over a table of rhythms, times, days, the clock put forward and back in four zones, the turn of the year and the 29th of February, and the
 *														strict day - and the actions of the plan at the endpoint of the CRM, every request the way a request of the site goes: the guards (the permission of the CRM and nothing more, the token, the session), the answer in one form, the names of exercises that stay
 *														text, what is checked of every field, the two windows of each way that writes (409 with the plan as it is stored, nothing written), the positions with no gap, the most assignments, the stand of each account - worked out against the day of the server, read
 *														for the accounts the portal holds for the client at the time of the answer - and what a change of the rhythm or of the day does to the ticks, the lines of the logbook, the ticks of an account that is deleted, the line of the status for an exercise that is gone, a type that cannot
 *														be read, a run of the test phase that is not finished, the plan where Files and where the portal is off, and the deletion of a client against a write in a process of its own, round after round. It travels with the feature and runs against the checkout
 *														three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/CrmExercises/tests/crm-exercises-plan-smoke.php
 *	       NINO_ROOT=../nino php features/CrmExercises/tests/crm-exercises-plan-smoke.php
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
function pxCopy( string $from, string $to ): void {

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
function pxRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/*	The features directory of the suite: a folder of its own, made for the run, with copies of the features the package stands on and the package itself - never the folder of the catalogue	*/
$features = sys_get_temp_dir(). '/nino-crm-exercises-plan-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Crm', 'Files', 'CrmPortal', 'CrmExercises' ] as $name )
	pxCopy( $catalogue. '/'. $name, $features. '/'. $name );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-exercises-plan-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

register_shutdown_function( static function() use ( $features ): void {
	pxRemove( $features );
} );

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it, with the session of the account that is signed in
 *
 *	@param		string		$sandbox							The directory of the project
 *	@param		array|null	$session						What the session holds; null for a visitor
 *
 *	@return 	array
 */
function pxRequest( string $sandbox, ?array $session = null ): array {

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

const PX_ACCOUNTS = [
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
function pxWorld( string $name, array $only = [ 'basis', 'members', 'crm', 'files', 'crm-portal', 'crm-exercises' ] ): array {

	$project = ninoSandbox( $name );

	foreach( $only as $key )
		if( \Nino\Features::activate( $project, $key ) !== true )
			echo "FAIL  - the feature $key was not switched on\n";

	$where = ninoSandboxDir( $project );
	$a = pxRequest( $where );
	$sessions = [];

	foreach( PX_ACCOUNTS as $mail => [ $password, $perms ] )
		\Nino\Auth::insertUser( $a, $mail, $password, $perms );

	foreach( PX_ACCOUNTS as $mail => [ $password ] ) {
		$b = pxRequest( $where );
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
function pxPost( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	$a = pxRequest( $where, $session );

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
function pxAnswer( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): string {

	[ $status, $body ] = pxPost( $where, $session, $action, $data, $o );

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
function pxBody( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	[ $status, $body ] = pxPost( $where, $session, $action, $data, $o );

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
function pxRows( string $where, string $sql, array $params = [] ): array {

	$a = pxRequest( $where );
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
function pxRun( string $where, string $sql, array $params = [] ): string {

	$a = pxRequest( $where );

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
function pxCount( string $where, string $table, string $condition = '1' ): int {

	return (int) ( pxRows( $where, 'SELECT COUNT(*) AS n FROM '. $table. ' WHERE '. $condition )[0]['n'] ?? -1 );
}


/**
 *	A piece of work in a request of its own, the connection of the core let go afterwards
 *
 *	@param		string		$where
 *	@param		callable	$work					( array &$appData ): mixed
 *
 *	@return 	mixed
 */
function pxTx( string $where, callable $work ): mixed {

	$a = pxRequest( $where );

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
function pxClient( string $where, array $session, string $name ): int {

	return (int) ( pxBody( $where, $session, 'crm-clients/save', [ 'name' => $name ] )['client']['id'] ?? 0 );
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
function pxNumber( string $where, array $session, int $id ): string {

	return (string) ( pxBody( $where, $session, 'crm-clients/get', [ 'id' => (string) $id ] )['client']['number'] ?? '' );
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
function pxExercise( string $where, array $session, string $uri, string $title, bool $hidden = false ): bool {

	return pxAnswer( $where, $session, 'elements/save', [ 'type' => 'crm-exercises', 'uri' => $uri, 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => $title, 'description' => '', 'hidden' => $hidden ] ] ) === '200 -';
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
function pxClientRow( string $where, array $session, string $name ): array {

	return (array) ( pxBody( $where, $session, 'crm-clients/save', [ 'name' => $name ] )['client'] ?? [] );
}

/**
 *	An account of Members in the group of a client, linked to it by the portal
 *
 *	@param		string		$where
 *	@param		array 		$client				As the endpoint has it: id and number
 *	@param		string		$name
 *
 *	@return 	string										The id of the account; '' where it could not be made
 */
function pxMember( string $where, array $client, string $name ): string {

	return pxTx( $where, static function( array &$a ) use ( $client, $name ): string {

		\Nino\Callbacks::registerCallback( $a, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ): void {
			$mail['sent'] = true;
		} );
		$account = \Nino\Modules\Members::add( $a, $name. '@example.org', ucfirst( $name ), \Nino\Modules\CrmPortal\Accounts::group( $client ) );

		if( is_array( $account ) === false )
			return '';

		\Nino\Modules\CrmPortal\Accounts::link( $a, (int) $client['id'], (string) $account['id'] );

		return (string) $account['id'];
	} );
}

/**
 *	A tick of an account, written by hand the way the portal will write it
 *
 *	@param		string		$where
 *	@param		int				$item
 *	@param		string		$member
 *	@param		string		$day
 *
 *	@return 	void
 */
function pxTick( string $where, int $item, string $member, string $day = '' ): void {

	pxTx( $where, static function( array &$a ) use ( $item, $member, $day ): void {
		\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO exercise_done ( item, member_id, day, at ) VALUES ( :item, :member, :day, :at )', [ 'item' => $item, 'member' => $member, 'day' => $day, 'at' => '2026-12-11T08:30:00Z' ] );
	} );
}

/**
 *	The hook of a request that sets the clock of the portal, and the zone where there is one: what "today" is for the server
 *
 *	@param		string		$utc					The moment, in UTC
 *	@param		string|null	$zone				A zone of the site
 *
 *	@return 	callable
 */
function pxAt( string $utc, ?string $zone = null ): callable {

	return static function( array &$a ) use ( $utc, $zone ): void {

		$a[\Nino\Modules\CrmPortal\Greeting::CLOCK] = (new \DateTimeImmutable( $utc, new \DateTimeZone( 'UTC' ) ))->getTimestamp();

		if( $zone !== null )
			\Nino\Callbacks::registerCallback( $a, \Nino\Modules\CrmPortal\Greeting::ZONE, static function( array &$a, array &$ask ) use ( $zone ): void {
				$ask['zone'] = $zone;
			} );
	};
}

/**
 *	Everything the package keeps of a client, as one text: the plan, the assignments, the ticks and the logbook - what a refused write must leave as it was
 *
 *	@param		string		$where
 *	@param		int				$client
 *
 *	@return 	string
 */
function pxSnap( string $where, int $client ): string {

	$c = [ 'c' => $client ];

	return (string) json_encode( [
		pxRows( $where, 'SELECT * FROM exercise_plans WHERE client_id = :c', $c ),
		pxRows( $where, 'SELECT * FROM exercise_items WHERE client_id = :c ORDER BY id', $c ),
		pxRows( $where, 'SELECT d.* FROM exercise_done d JOIN exercise_items i ON i.id = d.item WHERE i.client_id = :c ORDER BY d.item, d.member_id, d.day', $c ),
		pxRows( $where, 'SELECT * FROM logbook WHERE client_id = :c ORDER BY id', $c ),
	] );
}

/**
 *	The assignments of a client as the table has them, in the order of their positions
 *
 *	@param		string		$where
 *	@param		int				$client
 *
 *	@return 	array											id => [ exercise, position ]; the ids are the keys of a list, so a plain list of [ id, exercise, position ]
 */
function pxItems( string $where, int $client ): array {

	return array_map( static fn( array $row ): array => [ (int) $row['id'], (string) $row['exercise'], (int) $row['position'] ], pxRows( $where, 'SELECT id, exercise, position FROM exercise_items WHERE client_id = :c ORDER BY position, id', [ 'c' => $client ] ) );
}

/**
 *	The lines of the logbook the package wrote for a client
 *
 *	@param		string		$where
 *	@param		int				$client
 *
 *	@return 	array
 */
function pxLog( string $where, int $client ): array {

	return array_map( static fn( array $row ): array => [ 'kind' => $row['kind'], 'ref' => $row['ref'], 'by' => $row['by'], 'data' => (array) json_decode( (string) $row['data'], true ) ], pxRows( $where, 'SELECT kind, ref, "by", data FROM logbook WHERE client_id = :c AND source = \'crm-exercises\' ORDER BY id', [ 'c' => $client ] ) );
}

/**
 *	One line of the status of the CRM
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		string		$key
 *
 *	@return 	array											The line; [] where there is none
 */
function pxLine( string $where, array $session, string $key ): array {

	foreach( pxBody( $where, $session, 'crm/status' )['lines'] ?? [] as $line )
		if( ( $line['key'] ?? '' ) === $key )
			return $line;

	return [];
}

/**
 *	The type file of the exercises, replaced by a text
 *
 *	@param		string		$where
 *	@param		string		$php
 *
 *	@return 	void
 */
function pxType( string $where, string $php ): void {

	file_put_contents( $where. '/private/elements/crm-exercises.php', $php );
	clearstatcache();
}

const PX_ROUNDS = 200;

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
function pxFork( string $where, array $session, string $temp, string $who, string $action, array $data, int $delay = 0 ): int {

	$pid = pcntl_fork();

	if( $pid !== 0 )
		return $pid;

	try {
		[ $status, $body ] = pxPost( $where, $session, $action, $data, [ 'hook' => static function( array &$a ) use ( $temp, $who, $delay ): void {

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
function pxWaitFor( string $file ): bool {

	for( $i = 0; $i < 20000 && file_exists( $file ) === false; $i++ )
		usleep( 500 );

	return file_exists( $file );
}

// --- Schedule: the one rule of when an assignment is due ----------------------------------------------------------------------------------

echo "Schedule\n";

$Y = static fn( string $day, string $rhythm = 'once', int $times = 0 ): array => [ 'day' => $day, 'rhythm' => $rhythm, 'times' => $times ];

// [ the assignment, the days and whether it is due, the days and how many occurrences it has had up to them, the ranges and the days in them ]
$table = [
	'once' => [ $Y( '2026-12-14' ), [ '2026-12-13' => false, '2026-12-14' => true, '2026-12-15' => false ], [ '2026-12-13' => 0, '2026-12-14' => 1, '2026-12-31' => 1 ], [ [ '2026-12-10', '2026-12-20', [ '2026-12-14' ] ], [ '2026-12-15', '2026-12-20', [] ], [ '2026-12-01', '2026-12-14', [ '2026-12-14' ] ] ] ],
	'once, times of no meaning' => [ $Y( '2026-12-14', 'once', 5 ), [ '2026-12-14' => true, '2026-12-15' => false ], [ '2026-12-31' => 1 ], [ [ '2026-12-10', '2026-12-20', [ '2026-12-14' ] ] ] ],
	'daily without end' => [ $Y( '2026-12-14', 'daily' ), [ '2026-12-13' => false, '2026-12-14' => true, '2026-12-15' => true, '2027-12-14' => true ], [ '2026-12-13' => 0, '2026-12-14' => 1, '2026-12-20' => 7, '2027-12-14' => 366 ],
		[ [ '2026-12-12', '2026-12-16', [ '2026-12-14', '2026-12-15', '2026-12-16' ] ], [ '2026-12-14', '2026-12-14', [ '2026-12-14' ] ] ] ],
	'daily once' => [ $Y( '2026-12-14', 'daily', 1 ), [ '2026-12-14' => true, '2026-12-15' => false ], [ '2026-12-20' => 1 ], [ [ '2026-12-10', '2026-12-20', [ '2026-12-14' ] ] ] ],
	'daily three times' => [ $Y( '2026-12-14', 'daily', 3 ), [ '2026-12-14' => true, '2026-12-16' => true, '2026-12-17' => false ], [ '2026-12-15' => 2, '2026-12-30' => 3 ], [ [ '2026-12-12', '2026-12-20', [ '2026-12-14', '2026-12-15', '2026-12-16' ] ] ] ],
	'weekly without end' => [ $Y( '2026-12-14', 'weekly' ), [ '2026-12-20' => false, '2026-12-21' => true, '2026-12-22' => false, '2026-12-28' => true, '2027-01-04' => true ], [ '2026-12-20' => 1, '2026-12-21' => 2, '2027-01-04' => 4 ],
		[ [ '2026-12-10', '2027-01-10', [ '2026-12-14', '2026-12-21', '2026-12-28', '2027-01-04' ] ] ] ],
	'weekly once' => [ $Y( '2026-12-14', 'weekly', 1 ), [ '2026-12-14' => true, '2026-12-21' => false ], [ '2027-06-01' => 1 ], [ [ '2026-12-01', '2027-01-31', [ '2026-12-14' ] ] ] ],
	'weekly three times' => [ $Y( '2026-12-14', 'weekly', 3 ), [ '2026-12-28' => true, '2027-01-04' => false ], [ '2027-01-04' => 3 ], [ [ '2026-12-01', '2027-01-31', [ '2026-12-14', '2026-12-21', '2026-12-28' ] ] ] ],
	'no day' => [ $Y( '' ), [ '2026-12-14' => false ], [ '2026-12-14' => 0 ], [ [ '2026-12-01', '2026-12-31', [] ] ] ],
	'weekly over the clock put forward' => [ $Y( '2026-03-22', 'weekly' ), [ '2026-03-28' => false, '2026-03-29' => true, '2026-03-30' => false, '2026-04-05' => true ], [ '2026-04-05' => 3 ], [ [ '2026-03-20', '2026-04-10', [ '2026-03-22', '2026-03-29', '2026-04-05' ] ] ] ],
	'daily over the clock put forward' => [ $Y( '2026-03-28', 'daily', 4 ), [ '2026-03-29' => true ], [ '2026-03-29' => 2, '2026-04-05' => 4 ], [ [ '2026-03-27', '2026-04-05', [ '2026-03-28', '2026-03-29', '2026-03-30', '2026-03-31' ] ] ] ],
	'weekly over the clock put back' => [ $Y( '2026-10-18', 'weekly' ), [ '2026-10-24' => false, '2026-10-25' => true, '2026-11-01' => true ], [ '2026-11-01' => 3 ], [ [ '2026-10-15', '2026-11-05', [ '2026-10-18', '2026-10-25', '2026-11-01' ] ] ] ],
	'daily over the clock put back' => [ $Y( '2026-10-24', 'daily' ), [ '2026-10-25' => true, '2026-10-26' => true ], [ '2026-10-26' => 3 ], [ [ '2026-10-23', '2026-10-27', [ '2026-10-24', '2026-10-25', '2026-10-26', '2026-10-27' ] ] ] ],
	'weekly over the clock of the south' => [ $Y( '2026-09-20', 'weekly' ), [ '2026-09-27' => true, '2026-10-04' => true, '2026-10-03' => false ], [ '2026-10-04' => 3 ], [ [ '2026-09-15', '2026-10-10', [ '2026-09-20', '2026-09-27', '2026-10-04' ] ] ] ],
	'weekly over the turn of the year' => [ $Y( '2026-12-28', 'weekly' ), [ '2027-01-04' => true, '2027-01-03' => false ], [ '2027-01-04' => 2 ], [ [ '2026-12-20', '2027-01-10', [ '2026-12-28', '2027-01-04' ] ] ] ],
	'daily over the turn of the year' => [ $Y( '2026-12-30', 'daily' ), [ '2027-01-01' => true ], [ '2027-01-02' => 4 ], [ [ '2026-12-29', '2027-01-02', [ '2026-12-30', '2026-12-31', '2027-01-01', '2027-01-02' ] ] ] ],
	'once on the 29th of February' => [ $Y( '2028-02-29' ), [ '2028-02-28' => false, '2028-02-29' => true, '2028-03-01' => false ], [ '2028-03-01' => 1 ], [ [ '2028-02-20', '2028-03-10', [ '2028-02-29' ] ] ] ],
	'daily over the 29th of February' => [ $Y( '2028-02-28', 'daily' ), [ '2028-02-29' => true ], [ '2028-03-01' => 3 ], [ [ '2028-02-27', '2028-03-01', [ '2028-02-28', '2028-02-29', '2028-03-01' ] ] ] ],
	'weekly onto the 29th of February' => [ $Y( '2028-02-22', 'weekly' ), [ '2028-02-29' => true, '2028-03-06' => false, '2028-03-07' => true ], [ '2028-03-07' => 3 ], [ [ '2028-02-20', '2028-03-10', [ '2028-02-22', '2028-02-29', '2028-03-07' ] ] ] ],
	'daily over the end of February in a year with no 29th' => [ $Y( '2027-02-27', 'daily' ), [ '2027-03-01' => true ], [ '2027-03-02' => 4 ], [ [ '2027-02-26', '2027-03-02', [ '2027-02-27', '2027-02-28', '2027-03-01', '2027-03-02' ] ] ] ],
	'2100 is no leap year' => [ $Y( '2100-02-27', 'daily' ), [ '2100-02-28' => true, '2100-03-01' => true ], [ '2100-03-01' => 3 ], [ [ '2100-02-26', '2100-03-02', [ '2100-02-27', '2100-02-28', '2100-03-01', '2100-03-02' ] ] ] ],
	'2000 is a leap year' => [ $Y( '2000-02-28', 'daily' ), [ '2000-02-29' => true ], [ '2000-03-01' => 3 ], [ [ '2000-02-27', '2000-03-01', [ '2000-02-28', '2000-02-29', '2000-03-01' ] ] ] ],
	'over a change of month' => [ $Y( '2026-11-28', 'daily' ), [ '2026-12-01' => true ], [ '2026-12-03' => 6 ], [ [ '2026-11-27', '2026-12-03', [ '2026-11-28', '2026-11-29', '2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03' ] ] ] ],
	'a hundred years of days' => [ $Y( '2000-01-01', 'daily' ), [ '2100-12-31' => true ], [ '2100-12-31' => 36890 ], [ [ '2026-12-01', '2026-12-03', [ '2026-12-01', '2026-12-02', '2026-12-03' ] ] ] ],
	'a hundred years of weeks' => [ $Y( '2000-01-01', 'weekly' ), [ '2000-01-08' => true, '2000-01-09' => false ], [ '2100-12-31' => 5270 ], [ [ '2000-01-01', '2000-01-31', [ '2000-01-01', '2000-01-08', '2000-01-15', '2000-01-22', '2000-01-29' ] ] ] ],
];

$wrong = [];

// The rule has no zone: the same answers where the clock is put forward and back, in the north and in the south
foreach( [ 'UTC', 'Europe/Berlin', 'America/New_York', 'Pacific/Auckland' ] as $zone ) {

	date_default_timezone_set( $zone );

	foreach( $table as $name => [ $item, $occurs, $counts, $ranges ] ) {

		foreach( $occurs as $day => $due )
			if( \Nino\Modules\CrmExercises\Schedule::occurs( $item, $day ) !== $due )
				$wrong[] = "$zone $name occurs $day";

		foreach( $counts as $day => $count )
			if( \Nino\Modules\CrmExercises\Schedule::count( $item, $day ) !== $count )
				$wrong[] = "$zone $name count $day";

		foreach( $ranges as [ $from, $to, $days ] )
			if( \Nino\Modules\CrmExercises\Schedule::between( $item, $from, $to ) !== $days )
				$wrong[] = "$zone $name between $from $to";
	}
}

date_default_timezone_set( 'UTC' );
check( 'Schedule: the table of the rhythms - once, daily and weekly, with times 0, 1 and n, before, on and after the first day, over the clock put forward and back in four zones, the turn of the year and the 29th of February - is what a calendar says'. ( $wrong === [] ? '' : ' - '. implode( '; ', array_slice( $wrong, 0, 5 ) ) ), $wrong === [] && count( $table ) === 25 );

// The three ways of asking say the same: a day is due where between() lists it, and count() is the number of due days up to a day - worked out by walking the days
$walked = [];

foreach( $table as $name => [ $item ] ) {

	if( $item['day'] === '' )
		continue;

	$start = new \DateTimeImmutable( $item['day'], new \DateTimeZone( 'UTC' ) );
	$due = 0;

	for( $offset = -3; $offset <= 400; $offset++ ) {

		$at = $start->modify( ( $offset < 0 ? '' : '+' ). $offset. ' days' );
		$text = $at->format( 'Y-m-d' );

		if( $text < \Nino\Modules\CrmExercises\Schedule::FIRST || $text > \Nino\Modules\CrmExercises\Schedule::LAST )
			continue;

		$is = \Nino\Modules\CrmExercises\Schedule::occurs( $item, $text );
		$due += $is === true ? 1 : 0;

		if( \Nino\Modules\CrmExercises\Schedule::count( $item, $text ) !== $due )
			$walked[] = $name. ' count '. $text;

		if( $offset % 40 !== 0 )
			continue;

		// The days of a range of 31 days, found one by one
		$to = min( $at->modify( '+30 days' )->format( 'Y-m-d' ), \Nino\Modules\CrmExercises\Schedule::LAST );
		$found = [];

		for( $walk = $at; $walk->format( 'Y-m-d' ) <= $to; $walk = $walk->modify( '+1 day' ) )
			if( \Nino\Modules\CrmExercises\Schedule::occurs( $item, $walk->format( 'Y-m-d' ) ) === true )
				$found[] = $walk->format( 'Y-m-d' );

		if( \Nino\Modules\CrmExercises\Schedule::between( $item, $text, $to ) !== $found )
			$walked[] = $name. ' between '. $text;
	}
}

check( 'Schedule: count() is the number of days that occurs() says are due up to a day, and between() lists exactly the days that occurs() says are due, for every assignment of the table over 400 days'. ( $walked === [] ? '' : ' - '. implode( '; ', array_slice( $walked, 0, 5 ) ) ), $walked === [] );

$S = \Nino\Modules\CrmExercises\Schedule::class;
$each = $Y( '2026-12-14', 'daily' );
check( 'Schedule: a day is Y-m-d, a day that exists, from 2000-01-01 to 2100-12-31 - 2025-02-29, 2025-2-1, 2101-01-01, 1999-12-31, a day with a blank or a line break after it, 2026-13-01, an empty text and what is no text are none',
	$S::valid( '2000-01-01' ) === true && $S::valid( '2100-12-31' ) === true && $S::valid( '2028-02-29' ) === true && $S::valid( '2025-02-29' ) === false && $S::valid( '2025-2-1' ) === false && $S::valid( '2101-01-01' ) === false && $S::valid( '1999-12-31' ) === false
	&& $S::valid( "2026-12-14 " ) === false && $S::valid( "2026-12-14\n" ) === false && $S::valid( '2026-13-01' ) === false && $S::valid( '2026-00-10' ) === false && $S::valid( '' ) === false && $S::valid( null ) === false && $S::valid( 20261214 ) === false && $S::valid( '2100-02-29' ) === false );
check( 'Schedule: a day that is none is never due and has no occurrences, and an assignment whose own day is none has none',
	$S::occurs( $each, '2025-02-29' ) === false && $S::occurs( $each, '2026-12-1' ) === false && $S::occurs( $each, '2101-01-01' ) === false && $S::count( $each, '2025-02-29' ) === 0 && $S::count( $each, '2101-01-01' ) === 0
	&& $S::occurs( $Y( '2025-02-29', 'daily' ), '2026-12-14' ) === false && $S::between( $Y( '2025-02-29', 'daily' ), '2026-12-14', '2026-12-16' ) === [] && $S::count( $Y( '2025-2-1', 'daily' ), '2026-12-14' ) === 0 );
$year = $Y( '2026-01-01', 'daily' );
check( 'Schedule: between() is one year at most - 366 days, both ends in - and says null, never "no occurrences", for a range that is longer, reversed or has an end that is none',
	count( $S::between( $year, '2026-01-01', '2026-12-31' ) ?? [] ) === 365 && count( $S::between( $year, '2026-01-01', '2027-01-01' ) ?? [] ) === 366 && $S::between( $year, '2026-01-01', '2027-01-02' ) === null && $S::between( $each, '2026-12-14', '2026-12-13' ) === null
	&& $S::between( $each, '2025-02-29', '2026-12-16' ) === null && $S::between( $each, '2026-12-14', '2101-01-01' ) === null && $S::between( $each, '2000-01-01', '2100-12-31' ) === null && $S::between( $each, '2026-12-14', '2026-12-14' ) === [ '2026-12-14' ] );

// --- The plan of a client over the endpoint ---------------------------------------------------------------------------------------------------

echo "\nThe plan of a client\n";

[ $where, $s ] = pxWorld( 'plan' );
$admin = $s['admin@example.org'];
$crm = $s['crm@example.org'];
$plain = $s['plain@example.org'];

foreach( [ [ '00002', 'Scales [[x]] <b>y</b>', false ], [ '2', 'Two', false ], [ '00007', 'Arpeggio', false ], [ '00009', 'Hidden one', true ] ] as [ $uri, $title, $hidden ] )
	pxExercise( $where, $admin, $uri, $title, $hidden );

$scales = (string) ( pxBody( $where, $admin, 'elements/get', [ 'type' => 'crm-exercises', 'uri' => '00002', 'locale' => 'de_DE' ] )['global']['title'] ?? '' );
check( 'four exercises are made: 00002 and 2 are two, one is hidden, and the title of one has a shortcode and markup in it as it was typed', array_column( pxBody( $where, $admin, 'elements/list', [ 'type' => 'crm-exercises', 'locale' => 'de_DE' ] )['elements'] ?? [], 'uri' ) === [ '00002', '2', '00007', '00009' ] && str_contains( $scales, '[[x]]' ) === true );

$ada = pxClientRow( $where, $admin, 'Ada Example' );
$bob = pxClientRow( $where, $admin, 'Bob Beispiel' );
$cora = pxClientRow( $where, $admin, 'Cora Clara' );
$adaId = (int) $ada['id'];
$bobId = (int) $bob['id'];
$coraId = (int) $cora['id'];
$noon = pxAt( '2026-12-12 12:00:00' );
$read = static fn( int $client, ?array $session = null, ?callable $hook = null ): array => pxPost( $where, $session ?? $crm, 'crm-exercises/plan', [ 'client' => (string) $client ], $hook === null ? [] : [ 'hook' => $hook ] );
$write = static fn( string $action, array $data, ?array $session = null ): array => pxPost( $where, $session ?? $crm, 'crm-exercises/'. $action, $data );
$code = static fn( array $answer ): string => $answer[0]. ' '. ( is_array( $answer[1] ) === true && is_string( $answer[1]['code'] ?? null ) === true ? $answer[1]['code'] : '-' );

// --- the rights and the guards -------------------------------------------------------------------------------------------------------------------

$posts = [
	'plan' => [ 'client' => (string) $adaId ],
	'plan-save' => [ 'client' => (string) $adaId, 'was' => '', 'view' => 'calendar', 'text' => 'No' ],
	'item-add' => [ 'client' => (string) $adaId, 'was' => '', 'exercises' => [ '00002' ] ],
	'item-save' => [ 'client' => (string) $adaId, 'was' => '', 'id' => '1', 'text' => 'No', 'day' => '', 'rhythm' => 'once', 'times' => 0, 'mode' => 'check' ],
	'item-move' => [ 'client' => (string) $adaId, 'was' => '', 'ids' => [] ],
	'item-remove' => [ 'client' => (string) $adaId, 'was' => '', 'id' => '1' ],
];
$before = pxSnap( $where, $adaId );
$refused = [ 'plain' => [], 'visitor' => [], 'token' => [] ];

foreach( $posts as $action => $data ) {

	$refused['plain'][] = $code( $write( $action, $data, $plain ) );
	$refused['visitor'][] = pxAnswer( $where, null, 'crm-exercises/'. $action, $data, [ 'token' => '' ] );
	$refused['token'][] = pxAnswer( $where, $crm, 'crm-exercises/'. $action, $data, [ 'token' => '' ] );
}

check( 'every action of the plan is refused to an account without the permission of the CRM (403 not_allowed), to a visitor (a request with no session) and to a request with no token (403 csrf): all six', array_unique( $refused['plain'] ) === [ '403 not_allowed' ] && count( $refused['plain'] ) === 6 && array_unique( $refused['token'] ) === [ '403 csrf' ] && count( array_unique( $refused['visitor'] ) ) === 1 && in_array( $refused['visitor'][0], [ '403 csrf', '401 session' ], true ) === true );
check( 'a refused request writes nothing: no plan, no assignment, no line of the logbook', pxSnap( $where, $adaId ) === $before && pxCount( $where, 'exercise_plans' ) === 0 && pxCount( $where, 'exercise_items' ) === 0 && pxCount( $where, 'logbook', 'source = \'crm-exercises\'' ) === 0 );

$entered = pxTx( $where, static fn( array &$a ): array => \Nino\Modules\Crm\Api::actions( $a ) );
check( 'the actions are entered under the package: the one that reads is a read (the page cache of the site is not dropped by it), the five that write are not', ( $entered['crm-exercises/plan']['reads'] ?? false ) === true && array_filter( array_intersect_key( $entered, array_flip( [ 'crm-exercises/plan-save', 'crm-exercises/item-add', 'crm-exercises/item-save', 'crm-exercises/item-move', 'crm-exercises/item-remove' ] ) ), static fn( array $action ): bool => $action['reads'] === true ) === [] && ( $entered['crm-exercises/item-add']['package'] ?? '' ) === 'crm-exercises' );

check( 'an account that has the permission of the CRM and nothing else reads and writes the plan: it needs neither the Elements panel nor Files', $code( $read( $adaId ) ) === '200 -' );

// --- the client ------------------------------------------------------------------------------------------------------------------------------

check( 'a client that is not there is 404 crm_exercises_client for every action, and an id that is none is 400 crm_exercises_client_id: nothing is made', ( static function() use ( $write, $code, $posts, $where ): bool {

	$gone = [];
	$bad = [];

	foreach( $posts as $action => $data ) {
		$gone[] = $code( $write( $action, [ 'client' => '99999' ] + $data ) );
		$bad[] = $code( $write( $action, [ 'client' => 'x1' ] + $data ) );
		$bad[] = $code( $write( $action, [ 'client' => '0' ] + $data ) );
	}

	return array_unique( $gone ) === [ '404 crm_exercises_client' ] && array_unique( $bad ) === [ '400 crm_exercises_client_id' ] && pxCount( $where, 'exercise_plans' ) === 0 && pxCount( $where, 'exercise_items' ) === 0;
} )() );

// --- the plan of a client who has none ----------------------------------------------------------------------------------------------------------

[ $status, $first, , $json ] = $read( $adaId, null, $noon );
check( 'a client with no plan has one that is empty: view list, no text, no assignments, the state \'\' - and no row is made by reading it', $status === 200 && ( $first['plan'] ?? null ) === [ 'view' => 'list', 'text' => '', 'changed' => '' ] && ( $first['items'] ?? null ) === [] && ( $first['accounts'] ?? null ) === [] && pxCount( $where, 'exercise_plans' ) === 0 );
check( 'the answer is of one form: the client, the day of the server, the plan, the assignments and the accounts', array_keys( $first ) === [ 'client', 'today', 'plan', 'items', 'accounts' ] && $first['client'] === $adaId && $first['today'] === '2026-12-12' );

// --- the page text and the view ------------------------------------------------------------------------------------------------------------------

[ $status, $saved ] = $write( 'plan-save', [ 'client' => $adaId, 'was' => '', 'view' => 'calendar', 'text' => "  Hello\r\nWorld  \n" ] );
check( 'plan-save with the state of a plan that was never written (\'\') makes the row: the view, the text with its line breaks made \n and its blanks taken off, a new state - and the answer is the plan', $status === 200 && $saved['plan']['view'] === 'calendar' && $saved['plan']['text'] === "Hello\nWorld" && $saved['plan']['changed'] !== '' && $saved['items'] === []
	&& pxRows( $where, 'SELECT view, text FROM exercise_plans WHERE client_id = :c', [ 'c' => $adaId ] ) === [ [ 'view' => 'calendar', 'text' => "Hello\nWorld" ] ] );
check( 'the state is a moment and twelve letters or digits, and a read gives the state that was written', preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z[0-9a-f]{12}$/D', (string) ( $saved['plan']['changed'] ?? '' ) ) === 1 && $read( $adaId )[1]['plan'] === $saved['plan'] );
check( 'the logbook is told nothing of a text or a view', pxLog( $where, $adaId ) === [] );
$was = $saved['plan']['changed'];

$bad = [];

foreach( [ [ 'view', 'grid', 'crm_exercises_view' ], [ 'view', 5, 'crm_exercises_view' ], [ 'text', "a\x01b", 'crm_exercises_text' ], [ 'text', "a\x7Fb", 'crm_exercises_text' ], [ 'text', "a\u{85}b", 'crm_exercises_text' ], [ 'text', "a\u{202E}b", 'crm_exercises_text' ], [ 'text', "a\u{2028}b", 'crm_exercises_text' ], [ 'text', "a\0b", 'crm_exercises_text' ], [ 'text', [ 'x' ], 'crm_exercises_text' ],
	[ 'text', str_repeat( 'ä', 2001 ), 'crm_exercises_text_long' ] ] as [ $field, $value, $expected ] )
	if( $code( $write( 'plan-save', array_merge( [ 'client' => $adaId, 'was' => $was, 'view' => 'list', 'text' => '' ], [ $field => $value ] ) ) ) !== '400 '. $expected )
		$bad[] = $field. ' '. substr( json_encode( $value ), 0, 20 );

check( 'a view that is none, a text with a control character beside the line break (the null byte, DEL, a control of the second block, the marks that turn a text around, the separator of lines) or one that is no text is 400, and a text of 2001 characters is 400 crm_exercises_text_long - nothing changed'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ),
	$bad === [] && $read( $adaId )[1]['plan'] === $saved['plan'] && $code( $write( 'plan-save', [ 'client' => $adaId, 'view' => 'list', 'text' => '' ] ) ) === '400 crm_exercises_plan_was' );
[ $status, $long ] = $write( 'plan-save', [ 'client' => $adaId, 'was' => $was, 'view' => 'list', 'text' => str_repeat( 'ä', 2000 ) ] );
check( 'a text of 2000 characters is saved whole, and an empty one clears it', $status === 200 && mb_strlen( $long['plan']['text'] ) === 2000 && $write( 'plan-save', [ 'client' => $adaId, 'was' => $long['plan']['changed'], 'view' => 'calendar', 'text' => '' ] )[1]['plan']['text'] === '' );
$was = $read( $adaId )[1]['plan']['changed'];

// --- assignments: added at the end, as text ------------------------------------------------------------------------------------------------------------

[ $status, $added, , $json ] = $write( 'item-add', [ 'client' => $adaId, 'was' => $was, 'exercises' => [ '00002', 2, '00002' ] ] );
$items = $added['items'] ?? [];
check( 'item-add puts the exercises at the end, one assignment each in the order given - the same exercise twice is two - with no text, no day, once, 0 times, to check off, no ticks and the stand of no account', $status === 200 && count( $items ) === 3 && array_column( $items, 'exercise' ) === [ '00002', '2', '00002' ]
	&& array_unique( array_map( static fn( array $item ): array => [ $item['text'], $item['day'], $item['rhythm'], $item['times'], $item['mode'], $item['ticks'], $item['stand'] ], $items ), SORT_REGULAR ) === [ [ '', '', 'once', 0, 'check', 0, [] ] ] && count( array_unique( array_column( $items, 'id' ) ) ) === 3 );
check( 'a name of digits is text in every answer: 00002 and 2 stay two exercises, the name is a string in the answer - never a number, and never lost as a key', preg_match( '/"exercise":[0-9]/', $json ) === 0 && str_contains( $json, '"exercise":"00002"' ) === true && str_contains( $json, '"exercise":"2"' ) === true && array_column( pxItems( $where, $adaId ), 1 ) === [ '00002', '2', '00002' ]
	&& array_column( $items, 'title' ) === [ $scales, 'Two', $scales ] && array_column( $items, 'missing' ) === [ false, false, false ] && array_column( $items, 'hidden' ) === [ false, false, false ] );
check( 'the plan row, the positions 0, 1, 2 and the new state are what was written, in one step', pxItems( $where, $adaId ) === array_map( static fn( array $item, int $position ): array => [ $item['id'], $item['exercise'], $position ], $items, [ 0, 1, 2 ] ) && $added['plan']['changed'] !== $was && $added['plan']['view'] === 'calendar' );
$log = pxLog( $where, $adaId );
check( 'the logbook has one line for each assignment that was added: its kind, the id of the assignment as its reference, the account that did it, and the title of the exercise as it is - the shortcode and the markup of a title stand there as the data they are', count( $log ) === 3 && array_column( $log, 'kind' ) === [ 'exercise-assigned', 'exercise-assigned', 'exercise-assigned' ]
	&& array_column( $log, 'ref' ) === array_map( 'strval', array_column( $items, 'id' ) ) && array_column( array_column( $log, 'data' ), 'title' ) === [ $scales, 'Two', $scales ] && $log[0]['data']['day'] === '' );
$by = pxRows( $where, 'SELECT "by", source, client_id FROM logbook WHERE kind = \'exercise-assigned\'' );
check( 'the lines are the package\'s and the client\'s, and the account is the one that added', array_unique( array_column( $by, 'source' ) ) === [ 'crm-exercises' ] && array_unique( array_column( $by, 'client_id' ) ) === [ $adaId ] && array_unique( array_column( $by, 'by' ) ) === [ 'crm@example.org' ] );
$was = $added['plan']['changed'];
[ $one, $two, $three ] = array_column( $items, 'id' );

$bad = [];

foreach( [ [], [ '' ], [ '../x' ], [ [ '00002' ] ], 'x', [ 2.5 ], [ true ], [ 'a' => '00002' ], array_fill( 0, 201, '00002' ) ] as $names )
	if( $code( $write( 'item-add', [ 'client' => $adaId, 'was' => $was, 'exercises' => $names ] ) ) !== '400 crm_exercises_names' )
		$bad[] = substr( json_encode( $names ), 0, 20 );

check( 'a list of names that is empty, has a name that is none (an empty text, a path, a list, a decimal, true, a key that is a word) or has more than 200 names is 400 crm_exercises_names - nothing is written'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ), $bad === [] && pxCount( $where, 'exercise_items', 'client_id = '. $adaId ) === 3 && $read( $adaId )[1]['plan']['changed'] === $was && $code( $write( 'item-add', [ 'client' => $adaId, 'was' => $was ] ) ) === '400 crm_exercises_names' );
$before = pxSnap( $where, $adaId );
check( 'an exercise the type has not is 404 crm_exercises_unknown and one that is hidden 409 crm_exercises_hidden: a list with one of them adds none of its exercises, and the state stays', $code( $write( 'item-add', [ 'client' => $adaId, 'was' => $was, 'exercises' => [ '00007', '00099' ] ] ) ) === '404 crm_exercises_unknown'
	&& $code( $write( 'item-add', [ 'client' => $adaId, 'was' => $was, 'exercises' => [ '00007', '00009' ] ] ) ) === '409 crm_exercises_hidden' && $code( $write( 'item-add', [ 'client' => $adaId, 'was' => $was, 'exercises' => [ '1', '00002' ] ] ) ) === '404 crm_exercises_unknown' && pxSnap( $where, $adaId ) === $before );

// --- one assignment changed ---------------------------------------------------------------------------------------------------------------------------

$save = static fn( int $client, string $was, int $id, array $set = [] ): array => $write( 'item-save', array_merge( [ 'client' => $client, 'was' => $was, 'id' => $id, 'text' => '', 'day' => '', 'rhythm' => 'once', 'times' => 0, 'mode' => 'check' ], $set ) );
$state = static fn( int $client ): string => (string) $read( $client )[1]['plan']['changed'];
[ $status, $changed ] = $save( $adaId, $was, (int) $one, [ 'text' => "Slowly [[x]] <i>\r\ntwice</i>", 'day' => '2026-12-08', 'rhythm' => 'daily', 'times' => 5 ] );
$item = $changed['items'][0] ?? [];
check( 'item-save changes the text, the day, the rhythm, the number of times and the mode of one assignment, and of that one only: the text with its line breaks made \n and its shortcode and markup kept as text, the others as they were, the positions as they were', $status === 200 && $item['text'] === "Slowly [[x]] <i>\ntwice</i>" && $item['day'] === '2026-12-08' && $item['rhythm'] === 'daily' && $item['times'] === 5 && $item['mode'] === 'check'
	&& $changed['items'][1]['text'] === '' && $changed['items'][1]['rhythm'] === 'once' && array_column( $changed['items'], 'id' ) === [ $one, $two, $three ] && array_column( pxItems( $where, $adaId ), 2 ) === [ 0, 1, 2 ] && $changed['plan']['changed'] !== $was && pxLog( $where, $adaId ) === $log );
$was = $changed['plan']['changed'];

$bad = [];

foreach( [
	[ [ 'text' => "a\x01b" ], 'text' ], [ [ 'text' => "a\u{202E}b" ], 'text' ], [ [ 'text' => str_repeat( 'ä', 1001 ) ], 'text_long' ], [ [ 'text' => [ 'x' ] ], 'field' ], [ [ 'text' => 5 ], 'field' ],
	[ [ 'day' => '2025-02-29' ], 'day' ], [ [ 'day' => '2025-2-1' ], 'day' ], [ [ 'day' => '2101-01-01' ], 'day' ], [ [ 'day' => '1999-12-31' ], 'day' ], [ [ 'day' => 'tomorrow' ], 'day' ], [ [ 'day' => '2026-12-14 ' ], 'day' ], [ [ 'day' => null ], 'field' ],
	[ [ 'rhythm' => 'monthly' ], 'rhythm' ], [ [ 'rhythm' => 'weekly', 'day' => '' ], 'rhythm_day' ], [ [ 'rhythm' => 'daily', 'day' => '' ], 'rhythm_day' ], [ [ 'rhythm' => [ 'once' ] ], 'field' ],
	[ [ 'times' => -1 ], 'times' ], [ [ 'times' => 1000 ], 'times' ], [ [ 'times' => '1.5' ], 'times' ], [ [ 'times' => 'x' ], 'times' ], [ [ 'times' => ' 5' ], 'times' ], [ [ 'times' => '05' ], 'times' ], [ [ 'times' => 2.5 ], 'field' ],
	[ [ 'mode' => 'maybe' ], 'mode' ], [ [ 'mode' => 1 ], 'mode' ],
	[ [ 'exercise' => '2' ], 'exercise_fixed' ], [ [ 'exercise' => 2 ], 'exercise_fixed' ], [ [ 'exercise' => '../x' ], 'exercise' ], [ [ 'exercise' => [ 'a' ] ], 'exercise' ],
	[ [ 'id' => '0' ], 'item_id' ], [ [ 'id' => 'x' ], 'item_id' ], [ [ 'id' => '' ], 'item_id' ], [ [ 'id' => '99999999' ], 'item' ],
] as [ $set, $why ] )
	if( $code( $save( $adaId, $was, (int) $one, $set ) ) !== ( $why === 'item' ? '404' : '400' ). ' crm_exercises_'. $why )
		$bad[] = json_encode( $set );

foreach( [ 'text', 'day', 'rhythm', 'times', 'mode' ] as $field ) {

	$data = [ 'client' => $adaId, 'was' => $was, 'id' => $one, 'text' => '', 'day' => '', 'rhythm' => 'once', 'times' => 0, 'mode' => 'check' ];
	unset( $data[$field] );

	if( $code( $write( 'item-save', $data ) ) !== '400 crm_exercises_field' )
		$bad[] = 'without '. $field;
}

check( 'item-save refuses what the plan cannot hold, each with a code of its own: a text with a control character or of 1001 characters, a day that is none (2025-02-29, 2025-2-1, 2101-01-01, 1999-12-31, a word, a blank behind it), a rhythm that is none or repeats with no day, a number of times that is not a whole number from 0 to 999, a mode that is none, a field that is missing or of the wrong kind, an id that is none, an exercise other than the assignment\'s'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ),
	$bad === [] && $read( $adaId )[1]['plan']['changed'] === $was && $read( $adaId )[1]['items'][0]['text'] === "Slowly [[x]] <i>\ntwice</i>" );
[ $status, $edges ] = $save( $adaId, $was, (int) $one, [ 'text' => str_repeat( 'ä', 1000 ), 'day' => '2000-01-01', 'rhythm' => 'weekly', 'times' => 999, 'exercise' => '00002' ] );
check( 'a text of 1000 characters, the first day 2000-01-01, 999 times and the name of the exercise it already has are accepted; the last day 2100-12-31 too', $status === 200 && mb_strlen( $edges['items'][0]['text'] ) === 1000 && $edges['items'][0]['times'] === 999 && $save( $adaId, $edges['plan']['changed'], (int) $one, [ 'day' => '2100-12-31', 'rhythm' => 'daily', 'times' => 0 ] )[0] === 200 );
$was = $state( $adaId );

// An exercise that is hidden is not offered, and an assignment that has it keeps it: it is shown as hidden and is changed like any other
pxRun( $where, 'INSERT INTO exercise_items ( client_id, exercise, position, created ) VALUES ( :c, \'00009\', 3, \'2026-12-12T10:00:00Z\' )', [ 'c' => $adaId ] );
$hiddenId = (int) pxRows( $where, 'SELECT id FROM exercise_items WHERE exercise = \'00009\'' )[0]['id'];
$withHidden = $read( $adaId )[1]['items'][3] ?? [];
[ $statusHidden, $hiddenSaved ] = $save( $adaId, $was, $hiddenId, [ 'text' => 'Still mine', 'day' => '2026-12-20', 'rhythm' => 'once' ] );
check( 'an assignment of an exercise that was hidden is shown as hidden with its title, and can be changed - while adding that exercise is refused', $withHidden['hidden'] === true && $withHidden['missing'] === false && $withHidden['title'] === 'Hidden one' && $statusHidden === 200 && ( $hiddenSaved['items'][3]['text'] ?? '' ) === 'Still mine'
	&& $code( $write( 'item-add', [ 'client' => $adaId, 'was' => $hiddenSaved['plan']['changed'], 'exercises' => [ '00009' ] ] ) ) === '409 crm_exercises_hidden' );
$was = $state( $adaId );
// --- an assignment of another client -------------------------------------------------------------------------------------------------------------------

[ , $bobPlan ] = $write( 'item-add', [ 'client' => $bobId, 'was' => '', 'exercises' => [ '2', '00007' ] ] );
$bobItem = (int) $bobPlan['items'][0]['id'];
$bobBefore = pxSnap( $where, $bobId );
$adaBefore = pxSnap( $where, $adaId );
check( 'an assignment of another client is none for this client: item-save and item-remove say 404 crm_exercises_item and item-move 400 crm_exercises_order, and nothing of either client is changed',
	$code( $save( $adaId, $was, $bobItem, [ 'text' => 'Taken' ] ) ) === '404 crm_exercises_item' && $code( $write( 'item-remove', [ 'client' => $adaId, 'was' => $was, 'id' => $bobItem ] ) ) === '404 crm_exercises_item'
	&& $code( $write( 'item-move', [ 'client' => $adaId, 'was' => $was, 'ids' => [ $bobItem, $one, $two, $three, $hiddenId ] ] ) ) === '400 crm_exercises_order' && pxSnap( $where, $bobId ) === $bobBefore && pxSnap( $where, $adaId ) === $adaBefore );
check( 'the assignment of the other client is changed through its own client: the same save is 200', $code( $save( $bobId, $bobPlan['plan']['changed'], $bobItem, [ 'text' => 'Mine' ] ) ) === '200 -' && pxRows( $where, 'SELECT text FROM exercise_items WHERE id = :i', [ 'i' => $bobItem ] ) === [ [ 'text' => 'Mine' ] ] );

// --- the order -----------------------------------------------------------------------------------------------------------------------------------------

$ids = array_column( $read( $adaId )[1]['items'], 'id' );
[ $status, $moved ] = $write( 'item-move', [ 'client' => $adaId, 'was' => $was, 'ids' => [ (string) $ids[3], $ids[1], (string) $ids[0], $ids[2] ] ] );
check( 'item-move puts the assignments in the order of the list - the ids as numbers or as text - and the answer and the table have it: positions 0, 1, 2, 3', $status === 200 && array_column( $moved['items'], 'id' ) === [ $ids[3], $ids[1], $ids[0], $ids[2] ] && pxItems( $where, $adaId ) === [ [ $ids[3], '00009', 0 ], [ $ids[1], '2', 1 ], [ $ids[0], '00002', 2 ], [ $ids[2], '00002', 3 ] ] && $moved['plan']['changed'] !== $was );
$was = $moved['plan']['changed'];
$order = [ $ids[3], $ids[1], $ids[0], $ids[2] ];
$bad = [];

foreach( [ [ 'a list that leaves one out', array_slice( $order, 1 ) ], [ 'a list with an id that is not an assignment', array_merge( array_slice( $order, 1 ), [ 999999 ] ) ], [ 'a list with an id twice', [ $order[0], $order[0], $order[1], $order[2] ] ], [ 'a list with an id of another client', array_merge( array_slice( $order, 1 ), [ $bobItem ] ) ],
	[ 'a list that is empty', [] ], [ 'a list with a name that is none', [ 'x', $order[1], $order[2], $order[3] ] ], [ 'a list with 0', [ 0, $order[1], $order[2], $order[3] ] ], [ 'a text', 'all' ], [ 'a list with 201 ids', range( 1, 201 ) ], [ 'a list with an id as a decimal', [ 1.5, $order[1], $order[2], $order[3] ] ] ] as [ $name, $list ] )
	if( in_array( $code( $write( 'item-move', [ 'client' => $adaId, 'was' => $was, 'ids' => $list ] ) ), [ '400 crm_exercises_order' ], true ) === false )
		$bad[] = $name;

check( 'an order that does not name each assignment of the client exactly once is 400 crm_exercises_order, nothing is moved and the state stays'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ), $bad === [] && array_column( pxItems( $where, $adaId ), 0 ) === $order && $state( $adaId ) === $was );
check( 'the positions stay what they are while a text is saved', array_column( pxItems( $where, $adaId ), 2 ) === [ 0, 1, 2, 3 ] );
check( 'the logbook is told nothing of a change of the text, of the day or of the order', pxLog( $where, $adaId ) === $log );

// --- an assignment taken out ----------------------------------------------------------------------------------------------------------------------------

pxTick( $where, $ids[1], 'm-someone', '' );
pxTick( $where, $ids[1], 'm-someone', '2026-12-12' );
pxTick( $where, $ids[0], 'm-someone', '' );
[ $status, $removed ] = $write( 'item-remove', [ 'client' => $adaId, 'was' => $was, 'id' => (string) $ids[1] ] );
check( 'item-remove takes the assignment out with its ticks, makes the positions run 0, 1, 2 with no gap, and answers the plan; the ticks of the other assignments stay', $status === 200 && array_column( $removed['items'], 'id' ) === [ $ids[3], $ids[0], $ids[2] ] && array_column( pxItems( $where, $adaId ), 2 ) === [ 0, 1, 2 ]
	&& pxCount( $where, 'exercise_done', 'item = '. $ids[1] ) === 0 && pxCount( $where, 'exercise_done', 'item = '. $ids[0] ) === 1 && $removed['plan']['changed'] !== $was );
$log = pxLog( $where, $adaId );
check( 'the logbook has one line for the assignment that was taken out, with its id as reference, the title of its exercise and its day - and no other line is new', count( $log ) === 4 && $log[3]['kind'] === 'exercise-removed' && $log[3]['ref'] === (string) $ids[1] && $log[3]['data'] === [ 'title' => 'Two', 'day' => '' ] && array_column( array_slice( $log, 0, 3 ), 'kind' ) === [ 'exercise-assigned', 'exercise-assigned', 'exercise-assigned' ] );
$was = $removed['plan']['changed'];
check( 'an assignment that is taken out is gone: the same id a second time is 404 crm_exercises_item, and nothing is written', $code( $write( 'item-remove', [ 'client' => $adaId, 'was' => $was, 'id' => $ids[1] ] ) ) === '404 crm_exercises_item' && $state( $adaId ) === $was && count( pxLog( $where, $adaId ) ) === 4 );

// --- two windows ------------------------------------------------------------------------------------------------------------------------------------

$windows = [
	'plan-save' => static fn( array $p, string $was ): array => $write( 'plan-save', [ 'client' => $adaId, 'was' => $was, 'view' => 'list', 'text' => 'Window B' ] ),
	'item-add' => static fn( array $p, string $was ): array => $write( 'item-add', [ 'client' => $adaId, 'was' => $was, 'exercises' => [ '00007' ] ] ),
	'item-save' => static fn( array $p, string $was ): array => $save( $adaId, $was, (int) $p['items'][0]['id'], [ 'text' => 'Window B' ] ),
	'item-move' => static fn( array $p, string $was ): array => $write( 'item-move', [ 'client' => $adaId, 'was' => $was, 'ids' => array_reverse( array_column( $p['items'], 'id' ) ) ] ),
	'item-remove' => static fn( array $p, string $was ): array => $write( 'item-remove', [ 'client' => $adaId, 'was' => $was, 'id' => array_values( array_filter( $p['items'], static fn( array $item ): bool => $item['exercise'] === '00007' ) )[0]['id'] ?? 0 ] ),
];
$lost = [];

foreach( $windows as $name => $make ) {

	// Two windows read the plan; one of them saves; the other saves what it has with the state it read
	$p0 = $read( $adaId )[1];
	$a = $write( 'plan-save', [ 'client' => $adaId, 'was' => $p0['plan']['changed'], 'view' => 'list', 'text' => 'Window A of '. $name ] );
	$snap = pxSnap( $where, $adaId );
	$b = $make( $p0, $p0['plan']['changed'] );
	$stored = $read( $adaId )[1];

	// The window that lost is given the plan as it is stored, in the form of every answer - and nothing of it was written
	$lost[$name] = [ $a[0], $code( $b ), pxSnap( $where, $adaId ) === $snap, ( $b[1]['plan'] ?? null ) === $a[1]['plan'], ( $b[1]['items'] ?? null ) === $stored['items'], array_keys( (array) $b[1] ) === [ 'error', 'code', 'client', 'today', 'plan', 'items', 'accounts' ] ];

	// ...and with the state it is given its save goes through
	$retry = $make( $stored, $stored['plan']['changed'] );
	$lost[$name][] = $retry[0];
}

check( 'two windows that read one state: the first save is 200 and the second is 409 crm_exercises_changed with the plan as the first left it, nothing of the second is written - for plan-save, item-add, item-save, item-move and item-remove each; with the state it was given it saves',
	array_unique( array_values( $lost ), SORT_REGULAR ) === [ [ 200, '409 crm_exercises_changed', true, true, true, true, 200 ] ] && count( $lost ) === 5 );
// The states are never the same twice, in one second and in the same second as another save
$s0 = $state( $adaId );
$w1 = $write( 'plan-save', [ 'client' => $adaId, 'was' => $s0, 'view' => 'list', 'text' => 'one' ] );
$w2 = $write( 'plan-save', [ 'client' => $adaId, 'was' => $w1[1]['plan']['changed'], 'view' => 'list', 'text' => 'two' ] );
$late = $write( 'plan-save', [ 'client' => $adaId, 'was' => $w1[1]['plan']['changed'], 'view' => 'list', 'text' => 'three' ] );
check( 'two saves in one second are two states: the window that holds the state of the first is turned away after the second, and nothing of it is kept', count( array_unique( [ $s0, $w1[1]['plan']['changed'], $w2[1]['plan']['changed'] ] ) ) === 3 && substr( $w1[1]['plan']['changed'], 0, 20 ) !== '' && $code( $late ) === '409 crm_exercises_changed' && $read( $adaId )[1]['plan']['text'] === 'two' );

// A plan that has no row: two windows read the empty state, one makes the plan
$a0 = $read( $coraId )[1]['plan']['changed'];
$wa = $write( 'item-add', [ 'client' => $coraId, 'was' => $a0, 'exercises' => [ '00002' ] ] );
$wb = $write( 'item-add', [ 'client' => $coraId, 'was' => $a0, 'exercises' => [ '2' ] ] );
check( 'two windows that read a plan that was never written: the first makes it, the second is 409 crm_exercises_changed and adds nothing', $a0 === '' && $wa[0] === 200 && $code( $wb ) === '409 crm_exercises_changed' && array_column( (array) ( $wb[1]['items'] ?? [] ), 'exercise' ) === [ '00002' ] && pxItems( $where, $coraId ) !== [] && count( pxItems( $where, $coraId ) ) === 1 );

// --- most assignments ------------------------------------------------------------------------------------------------------------------------------

$dan = pxClientRow( $where, $admin, 'Dan Dorn' );
$danId = (int) $dan['id'];
[ $status, $full ] = $write( 'item-add', [ 'client' => $danId, 'was' => '', 'exercises' => array_fill( 0, 200, '00007' ) ] );
check( 'a client can have 200 assignments: one call adds 200, with the positions 0 to 199 and a line of the logbook for each', $status === 200 && count( $full['items'] ) === 200 && array_column( pxItems( $where, $danId ), 2 ) === range( 0, 199 ) && count( pxLog( $where, $danId ) ) === 200 );
$was = $full['plan']['changed'];
$snap = pxSnap( $where, $danId );
check( 'the 201st is 409 crm_exercises_full, and nothing is written', $code( $write( 'item-add', [ 'client' => $danId, 'was' => $was, 'exercises' => [ '00002' ] ] ) ) === '409 crm_exercises_full' && pxSnap( $where, $danId ) === $snap );
$removedOne = $write( 'item-remove', [ 'client' => $danId, 'was' => $was, 'id' => $full['items'][10]['id'] ] );
check( 'with 199 assignments one more goes in and two do not (none of the two is added), and the positions have no gap', $code( $write( 'item-add', [ 'client' => $danId, 'was' => $removedOne[1]['plan']['changed'], 'exercises' => [ '00002', '2' ] ] ) ) === '409 crm_exercises_full' && array_column( pxItems( $where, $danId ), 2 ) === range( 0, 198 )
	&& $code( $write( 'item-add', [ 'client' => $danId, 'was' => $removedOne[1]['plan']['changed'], 'exercises' => [ '00002' ] ] ) ) === '200 -' && array_column( pxItems( $where, $danId ), 2 ) === range( 0, 199 ) );

// --- the stand of each account ---------------------------------------------------------------------------------------------------------------------

$amy = pxMember( $where, $ada, 'amy' );
$ann = pxMember( $where, $ada, 'ann' );
$ben = pxMember( $where, $bob, 'ben' );
check( 'three accounts are made: two of the first client and one of the second', $amy !== '' && $ann !== '' && $ben !== '' && count( array_unique( [ $amy, $ann, $ben ] ) ) === 3 );

// The plan of the first client is set up for the stand: a daily one with no end, a weekly one, one with no day, one that is once, one that is permanent
$p = $read( $adaId )[1];
$extra = $write( 'item-add', [ 'client' => $adaId, 'was' => $p['plan']['changed'], 'exercises' => [ '2', '00007' ] ] )[1]['items'];
$A = (int) $one;
$C = (int) $three;
$P = (int) $hiddenId;
$D = (int) $extra[count( $extra ) - 2]['id'];
$O = (int) $extra[count( $extra ) - 1]['id'];

foreach( [ [ $A, [ 'day' => '2026-12-08', 'rhythm' => 'daily' ] ], [ $C, [ 'day' => '2026-11-21', 'rhythm' => 'weekly' ] ], [ $P, [ 'day' => '2026-12-08', 'rhythm' => 'daily', 'mode' => 'permanent' ] ], [ $O, [ 'day' => '2026-12-10' ] ], [ $D, [] ] ] as [ $id, $set ] )
	$save( $adaId, $state( $adaId ), $id, $set + [ 'text' => 'Stand '. $id ] );

foreach( [ [ $A, $amy, [ '2026-12-08', '2026-12-10', '2026-12-12', '2026-12-20', '2026-12-07', '' ] ], [ $A, $ann, [ '2026-12-09' ] ], [ $A, $ben, [ '2026-12-08', '2026-12-09', '2026-12-10' ] ], [ $C, $amy, [ '2026-11-21', '2026-11-28', '2026-12-06' ] ], [ $D, $amy, [ '' ] ], [ $O, $amy, [ '2026-12-10' ] ], [ $P, $amy, [ '' ] ] ] as [ $item, $member, $days ] )
	foreach( $days as $day )
		pxTick( $where, $item, $member, $day );

$standOf = static fn( array $plan, int $id ): array => (array) ( array_values( array_filter( $plan['items'], static fn( array $item ): bool => $item['id'] === $id ) )[0] ?? [] );
$entry = static fn( array $stand, string $member ): array => (array) ( array_values( array_filter( (array) $stand['stand'], static fn( array $entry ): bool => $entry['member'] === $member ) )[0] ?? [] );
$at = '2026-12-11T08:30:00Z';
[ $status, $stand ] = $read( $adaId, null, $noon );
$sA = $standOf( $stand, $A );
check( 'the accounts of the client are those the portal lists to the owner, in the order they were linked: the id, the name, the address and the state - and the account of another client is not one of them', $status === 200 && array_column( $stand['accounts'], 'id' ) === [ $amy, $ann ] && array_column( $stand['accounts'], 'email' ) === [ 'amy@example.org', 'ann@example.org' ] && array_column( $stand['accounts'], 'name' ) === [ 'Amy', 'Ann' ]
	&& array_keys( $stand['accounts'][0] ) === [ 'id', 'name', 'email', 'state' ] );
check( 'the stand of a daily assignment: "n of m up to today" with m worked out from the day of the server - the ticks of the day itself count, the one of a day to come and the one of a day before the first are not read, the account of another client with ticks on this assignment is not read - and the last day and moment of what counts',
	$entry( $sA, $amy ) === [ 'member' => $amy, 'whole' => true, 'whole_at' => $at, 'done' => 3, 'due' => 5, 'last_day' => '2026-12-12', 'last_at' => $at ] && $entry( $sA, $ann ) === [ 'member' => $ann, 'whole' => false, 'whole_at' => '', 'done' => 1, 'due' => 5, 'last_day' => '2026-12-09', 'last_at' => $at ] && count( $sA['stand'] ) === 2 );
$sC = $standOf( $stand, $C );
check( 'the stand of a weekly assignment counts the occurrences up to today: 4 are due (21 and 28 November, 5 and 12 December), a tick of a day that is none of them (6 December) is not read', $entry( $sC, $amy )['done'] === 2 && $entry( $sC, $amy )['due'] === 4 && $entry( $sC, $amy )['last_day'] === '2026-11-28' && $entry( $sC, $ann )['done'] === 0 && $entry( $sC, $ann )['last_day'] === '' && $entry( $sC, $ann )['last_at'] === '' );
$sD = $standOf( $stand, $D );
$sO = $standOf( $stand, $O );
check( 'the stand of an assignment with no day is the tick of the whole (done or open), with 0 of 0; one that is once and due is 1 of 1', $entry( $sD, $amy )['whole'] === true && $entry( $sD, $amy )['whole_at'] === $at && $entry( $sD, $ann )['whole'] === false && $entry( $sD, $amy )['done'] === 0 && $entry( $sD, $amy )['due'] === 0 && $entry( $sO, $amy )['done'] === 1 && $entry( $sO, $amy )['due'] === 1 && $entry( $sO, $ann )['done'] === 0 && $entry( $sO, $ann )['due'] === 1 );
$sP = $standOf( $stand, $P );
check( 'an assignment to be shown always (permanent) has no stand, though it has a tick: the stand is null', $sP['mode'] === 'permanent' && $sP['stand'] === null && $sP['ticks'] === 1 );
check( 'the number of ticks of an assignment is what removing it takes with it, of the accounts of the client, any day: the ticks of the account of another client and of an id that is no account of the client are not among them', $sA['ticks'] === 7 && $sC['ticks'] === 3 && $sD['ticks'] === 1 && $sO['ticks'] === 1 );

// The day is the server's: the clock and the zone of the portal, never the clock of the wall and never the browser's day
$bad = [];

foreach( [ [ '2026-12-12 12:00:00', null, '2026-12-12', 5 ], [ '2026-12-12 23:30:00', null, '2026-12-12', 5 ], [ '2026-12-12 23:30:00', 'Europe/Berlin', '2026-12-13', 6 ], [ '2026-12-13 00:30:00', 'America/New_York', '2026-12-12', 5 ], [ '2026-12-07 12:00:00', null, '2026-12-07', 0 ] ] as [ $moment, $zone, $today, $due ] ) {

	$seen = $read( $adaId, null, pxAt( $moment, $zone ) )[1];
	$mine = $entry( $standOf( $seen, $A ), $amy );

	if( $seen['today'] !== $today || $mine['due'] !== $due )
		$bad[] = $moment. ' '. ( $zone ?? 'UTC' ). ' '. $seen['today']. ' '. $mine['due'];
}

check( 'today is the day of the clock and the zone of the portal: 23:30 in UTC is still the 12th and the 13th in Berlin, half past midnight in New York is still the 12th - and the number due follows the day'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ), $bad === [] );

$fay = pxClientRow( $where, $admin, 'Fay Fenn' );
$fayId = (int) $fay['id'];
$faye = pxMember( $where, $fay, 'faye' );
$made = $write( 'item-add', [ 'client' => $fayId, 'was' => '', 'exercises' => [ '00002', '00002' ] ] )[1]['items'];
$spring = (int) $made[0]['id'];
$autumn = (int) $made[1]['id'];
$save( $fayId, $state( $fayId ), $spring, [ 'day' => '2026-03-20', 'rhythm' => 'daily' ] );
$save( $fayId, $state( $fayId ), $autumn, [ 'day' => '2026-10-20', 'rhythm' => 'daily' ] );
$bad = [];

foreach( [
	[ '2026-03-28 22:59:00', '2026-03-28', $spring, 9 ], [ '2026-03-28 23:00:00', '2026-03-29', $spring, 10 ], [ '2026-03-29 21:59:00', '2026-03-29', $spring, 10 ], [ '2026-03-29 22:00:00', '2026-03-30', $spring, 11 ],
	[ '2026-10-24 21:59:00', '2026-10-24', $autumn, 5 ], [ '2026-10-24 22:00:00', '2026-10-25', $autumn, 6 ], [ '2026-10-25 22:59:00', '2026-10-25', $autumn, 6 ], [ '2026-10-25 23:00:00', '2026-10-26', $autumn, 7 ],
] as [ $moment, $today, $item, $due ] ) {

	$seen = $read( $fayId, null, pxAt( $moment, 'Europe/Berlin' ) )[1];
	$mine = $entry( $standOf( $seen, $item ), $faye );

	if( $seen['today'] !== $today || $mine['due'] !== $due )
		$bad[] = $moment. ' '. $seen['today']. ' '. $mine['due'];
}

check( 'the day of the server on the days the clock is put forward (29 March) and back (25 October) in Berlin: midnight is where the zone puts it, the day lasts 23 and 25 hours, and the number due counts days and not hours'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ), $bad === [] );

// --- what a change of the assignment does to the ticks ---------------------------------------------------------------------------------------------------

$ticksOf = static fn( int $id ): int => pxCount( $where, 'exercise_done', 'item = '. $id );
$rows = $ticksOf( $A );
$weekly = $save( $adaId, $state( $adaId ), $A, [ 'day' => '2026-12-08', 'rhythm' => 'weekly', 'text' => 'Stand '. $A ] );
$seen = $read( $adaId, null, $noon )[1];
check( 'a change of the rhythm leaves the ticks where they are and reads only what is an occurrence of the assignment as it is saved: weekly from the 8th is due on the 8th only, so 1 of 1, and the ticks of the 10th and the 12th are kept but not read', $weekly[0] === 200 && $ticksOf( $A ) === $rows && $entry( $standOf( $seen, $A ), $amy )['done'] === 1 && $entry( $standOf( $seen, $A ), $amy )['due'] === 1 && $standOf( $seen, $A )['ticks'] === 7 );
$later = $save( $adaId, $state( $adaId ), $A, [ 'day' => '2026-12-09', 'rhythm' => 'daily', 'text' => 'Stand '. $A ] );
$seen = $read( $adaId, null, $noon )[1];
check( 'a change of the first day does the same: from the 9th the ticks of the 10th and the 12th are read (2 of 4), the one of the 8th stays in the table and is not read', $later[0] === 200 && $ticksOf( $A ) === $rows && $entry( $standOf( $seen, $A ), $amy )['done'] === 2 && $entry( $standOf( $seen, $A ), $amy )['due'] === 4 );
$perm = $save( $adaId, $state( $adaId ), $A, [ 'day' => '2026-12-08', 'rhythm' => 'daily', 'mode' => 'permanent', 'text' => 'Stand '. $A ] );
$backCheck = $save( $adaId, $state( $adaId ), $A, [ 'day' => '2026-12-08', 'rhythm' => 'daily', 'text' => 'Stand '. $A ] );
$seen = $read( $adaId, null, $noon )[1];
check( 'a change to permanent hides the stand and keeps the ticks, and back to check off gives the stand of before: 3 of 5', $perm[0] === 200 && $standOf( $perm[1], $A )['stand'] === null && $standOf( $perm[1], $A )['ticks'] === 7 && $backCheck[0] === 200 && $ticksOf( $A ) === $rows && $entry( $standOf( $seen, $A ), $amy )['done'] === 3 && $entry( $standOf( $seen, $A ), $amy )['due'] === 5 );

$timesN = $save( $adaId, $state( $adaId ), $A, [ 'day' => '2026-12-08', 'rhythm' => 'daily', 'times' => 3, 'text' => 'Stand '. $A ] );
$seen = $read( $adaId, null, $noon )[1];
check( 'an assignment that repeats three times is due three times up to today whatever the day: of its occurrences the 8th, 9th and 10th, the ticks of the 8th and the 10th are read (2 of 3) and the one of the 12th is none of them', $timesN[0] === 200 && $entry( $standOf( $seen, $A ), $amy )['done'] === 2 && $entry( $standOf( $seen, $A ), $amy )['due'] === 3 && $entry( $standOf( $seen, $A ), $amy )['last_day'] === '2026-12-10' );
$save( $adaId, $state( $adaId ), $A, [ 'day' => '2026-12-08', 'rhythm' => 'daily', 'text' => 'Stand '. $A ] );

// --- an account that leaves the client --------------------------------------------------------------------------------------------------------------------

pxRun( $where, 'UPDATE client_accounts SET client_id = :bob WHERE member_id = :ann', [ 'bob' => $bobId, 'ann' => $ann ] );
$seen = $read( $adaId, null, $noon )[1];
check( 'an account that left the client is no account of it: it is not listed, its ticks are not read and not counted, the ticks of the other account stay what they are, and the table still has them', array_column( $seen['accounts'], 'id' ) === [ $amy ] && count( $standOf( $seen, $A )['stand'] ) === 1 && $entry( $standOf( $seen, $A ), $amy )['done'] === 3 && $standOf( $seen, $A )['ticks'] === 6 && pxCount( $where, 'exercise_done', 'member_id = \''. $ann. '\'' ) === 1 );
pxRun( $where, 'UPDATE client_accounts SET client_id = :ada WHERE member_id = :ann', [ 'ada' => $adaId, 'ann' => $ann ] );
check( 'an account that is back with the client has its ticks as it left them', $standOf( $read( $adaId, null, $noon )[1], $A )['ticks'] === 7 );

// --- an account that is deleted ----------------------------------------------------------------------------------------------------------------------------

$anns = pxCount( $where, 'exercise_done', 'member_id = \''. $ann. '\'' );
$amys = pxCount( $where, 'exercise_done', 'member_id = \''. $amy. '\'' );
$gone = pxTx( $where, static fn( array &$a ): string => \Nino\Modules\Members::remove( $a, $ann ) );
check( 'an account that is deleted in Members takes its ticks with it, and only its own: the ticks of the other accounts of the client and of the other client are still in the table', $anns === 1 && $amys > 0 && $gone === 'ok' && pxCount( $where, 'exercise_done', 'member_id = \''. $ann. '\'' ) === 0 && pxCount( $where, 'exercise_done', 'member_id = \''. $amy. '\'' ) === $amys && pxCount( $where, 'exercise_done', 'member_id = \''. $ben. '\'' ) === 3 );
$gone = pxTx( $where, static fn( array &$a ): string => \Nino\Modules\CrmPortal\Accounts::removeAccount( $a, $adaId, $amy ) );
check( 'the same where the owner deletes the account of a client in the portal, which does it inside a transaction of its own: the ticks go with the account', $gone === 'ok' && pxCount( $where, 'exercise_done', 'member_id = \''. $amy. '\'' ) === 0 && pxCount( $where, 'exercise_done', 'member_id = \''. $ben. '\'' ) === 3 && $read( $adaId )[1]['accounts'] === [] );

// --- an exercise that is gone, and a type that cannot be read ---------------------------------------------------------------------------------

check( 'the status counts no assignment of an exercise that is not there where every exercise is', ( pxLine( $where, $admin, 'exercises-missing' )['state'] ?? '' ) === 'ok' && ( pxLine( $where, $admin, 'exercises-missing' )['count'] ?? -1 ) === 0 );
$typeFile = (string) file_get_contents( $where. '/private/elements/crm-exercises.php' );
pxRun( $where, 'INSERT INTO exercise_items ( client_id, exercise, position, created ) VALUES ( :c, \'00099\', 1, \'2026-12-12T10:00:00Z\' )', [ 'c' => $coraId ] );
pxRun( $where, 'INSERT INTO exercise_items ( client_id, exercise, position, created ) VALUES ( :c, \'7\', 2, \'2026-12-12T10:00:00Z\' )', [ 'c' => $bobId ] );
$ghost = (int) pxRows( $where, 'SELECT id FROM exercise_items WHERE exercise = \'00099\'' )[0]['id'];
[ $status, $gonePlan, , $json ] = $read( $coraId );
$ghostItem = $standOf( $gonePlan, $ghost );
check( 'an assignment of an exercise the type has not is no error: it is shown with the name of the exercise, no title and missing, the answer is 200 and the others are as they were', $status === 200 && $ghostItem['exercise'] === '00099' && $ghostItem['title'] === '' && $ghostItem['missing'] === true && $ghostItem['hidden'] === false && count( $gonePlan['items'] ) === 2 && $gonePlan['items'][0]['missing'] === false );
$line = pxLine( $where, $admin, 'exercises-missing' );
check( 'the status line counts them, over all the clients - two here: a hint with no fix, with the number in its sentence', ( $line['state'] ?? '' ) === 'missing' && ( $line['count'] ?? 0 ) === 2 && ( $line['fixable'] ?? true ) === false && ( $line['hint'] ?? false ) === true && str_contains( (string) ( $line['detail'] ?? '' ), '2' ) );
[ $status, $ghostSaved ] = $save( $coraId, $gonePlan['plan']['changed'], $ghost, [ 'text' => 'Edit of a missing exercise' ] );
check( 'an assignment of a missing exercise is changed like any other, and taken out with a line of the logbook that has no title', $status === 200 && $standOf( $ghostSaved, $ghost )['text'] === 'Edit of a missing exercise' && $standOf( $ghostSaved, $ghost )['missing'] === true );
[ $status, $ghostGone ] = $write( 'item-remove', [ 'client' => $coraId, 'was' => $ghostSaved['plan']['changed'], 'id' => $ghost ] );
$last = array_slice( pxLog( $where, $coraId ), -1 )[0] ?? [];
check( 'taking it out is 200, and the line of the logbook has the kind, no title and no day', $status === 200 && count( $ghostGone['items'] ) === 1 && ( $last['kind'] ?? '' ) === 'exercise-removed' && ( $last['data'] ?? [] ) === [ 'title' => '', 'day' => '' ] );
pxRun( $where, 'DELETE FROM exercise_items WHERE exercise = \'7\'' );
check( 'with the assignments gone the status line is as it was: ok, none', ( pxLine( $where, $admin, 'exercises-missing' )['state'] ?? '' ) === 'ok' );

// The exercise of an assignment that is deleted in the type itself - the file of the type is written without it
$typeArray = (array) include $where. '/private/elements/crm-exercises.php';
unset( $typeArray['*']['00007'] );
$typeWithout = '<?php return '. var_export( $typeArray, true ). ';';
pxType( $where, $typeWithout );
$p = $read( $adaId )[1];
$gone7 = array_values( array_filter( $p['items'], static fn( array $item ): bool => $item['exercise'] === '00007' ) );
check( 'an exercise that is deleted from the type shows its assignments as missing, and the status counts them', $typeWithout !== $typeFile && $gone7 !== [] && array_unique( array_column( $gone7, 'missing' ) ) === [ true ] && ( pxLine( $where, $admin, 'exercises-missing' )['state'] ?? '' ) === 'missing' );
pxType( $where, $typeFile );

// A type that cannot be read: nothing is known of the exercises, so nothing is said of the plan and nothing is written
$snaps = [ $adaId => pxSnap( $where, $adaId ), $bobId => pxSnap( $where, $bobId ) ];
$state0 = $state( $adaId );
$bad = [];

foreach( [ 'broken' => '<?php return 5;', 'no model' => '<?php return [ \'*\' => [ \'00002\' => [ \'title\' => \'x\' ] ] ];' ] as $why => $content ) {

	pxType( $where, $content );
	$answers = [
		$code( $read( $adaId ) ), $code( $write( 'plan-save', [ 'client' => $adaId, 'was' => $state0, 'view' => 'list', 'text' => 'x' ] ) ), $code( $write( 'item-add', [ 'client' => $adaId, 'was' => $state0, 'exercises' => [ '00002' ] ] ) ),
		$code( $save( $adaId, $state0, (int) $one, [ 'text' => 'x' ] ) ), $code( $write( 'item-move', [ 'client' => $adaId, 'was' => $state0, 'ids' => [] ] ) ), $code( $write( 'item-remove', [ 'client' => $adaId, 'was' => $state0, 'id' => $one ] ) ),
	];
	$line = pxLine( $where, $admin, 'exercises-missing' );

	if( array_unique( $answers ) !== [ '503 crm_exercises_type' ] || ( $line['state'] ?? '' ) !== 'unreadable' || array_key_exists( 'count', $line ) === true || ( $line['fixable'] ?? true ) !== false || trim( (string) ( $line['detail'] ?? '' ) ) === '' || str_contains( (string) ( $line['detail'] ?? '' ), 'Zuweisungen ohne' ) === true )
		$bad[] = $why. ' '. implode( ',', $answers ). ' '. ( $line['state'] ?? '' );
}

unlink( $where. '/private/elements/crm-exercises.php' );
clearstatcache();
$answers = [ $code( $read( $adaId ) ), $code( $write( 'item-add', [ 'client' => $adaId, 'was' => $state0, 'exercises' => [ '00002' ] ] ) ) ];

if( array_unique( $answers ) !== [ '503 crm_exercises_type' ] || ( pxLine( $where, $admin, 'exercises-missing' )['state'] ?? '' ) !== 'unreadable' )
	$bad[] = 'no file';

pxType( $where, $typeFile );
check( 'a type that is broken, has no model or is not there is 503 crm_exercises_type for every action - never "exercise missing" and never an empty plan - and the status line says it cannot be read and gives no count; nothing was written to either client'. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ),
	$bad === [] && pxSnap( $where, $adaId ) === $snaps[$adaId] && pxSnap( $where, $bobId ) === $snaps[$bobId] && $code( $read( $adaId ) ) === '200 -' && ( pxLine( $where, $admin, 'exercises-missing' )['state'] ?? '' ) === 'ok' );

// --- a run of the test phase that is not finished -------------------------------------------------------------------------------------------------------

pxRun( $where, 'INSERT INTO settings ( key, value ) VALUES ( :key, :value )', [ 'key' => \Nino\Modules\Crm\Wipe::JOURNAL, 'value' => '{}' ] );
$snap = pxSnap( $where, $adaId );
$state0 = $state( $adaId );
$answers = [ $code( $write( 'plan-save', [ 'client' => $adaId, 'was' => $state0, 'view' => 'list', 'text' => 'x' ] ) ), $code( $write( 'item-add', [ 'client' => $adaId, 'was' => $state0, 'exercises' => [ '00002' ] ] ) ), $code( $save( $adaId, $state0, (int) $one, [ 'text' => 'x' ] ) ),
	$code( $write( 'item-move', [ 'client' => $adaId, 'was' => $state0, 'ids' => array_reverse( array_column( $read( $adaId )[1]['items'], 'id' ) ) ] ) ), $code( $write( 'item-remove', [ 'client' => $adaId, 'was' => $state0, 'id' => $one ] ) ) ];
check( 'while a run of the test phase is not finished nothing of the plan is written - 409 crm_exercises_wiping for each of the five - and the plan is read all the same', array_unique( $answers ) === [ '409 crm_exercises_wiping' ] && pxSnap( $where, $adaId ) === $snap && $code( $read( $adaId ) ) === '200 -' );
pxRun( $where, 'DELETE FROM settings WHERE key = :key', [ 'key' => \Nino\Modules\Crm\Wipe::JOURNAL ] );
check( 'and when it is finished the plan is written, after the run', $code( $write( 'plan-save', [ 'client' => $adaId, 'was' => $state0, 'view' => 'list', 'text' => 'after the run' ] ) ) === '200 -' );

// --- what the logbook holds at the end --------------------------------------------------------------------------------------------------------------------

$kinds = array_count_values( array_column( pxLog( $where, $adaId ), 'kind' ) );
check( 'the logbook has the lines of the assignments that were added and taken out, and no line of any other change', ( $kinds['exercise-assigned'] ?? 0 ) === 3 + 1 + 2 && ( $kinds['exercise-removed'] ?? 0 ) === 2 && count( array_filter( pxRows( $where, 'SELECT source FROM logbook WHERE source <> \'crm\' AND source <> \'crm-exercises\'' ) ) ) === 0 );
check( 'the kinds are the package\'s: entered under its key - the three of the owner (the assignments and a standard plan that is added), the two of the client - and no other package has them', ( static function() use ( $where ): bool {

	return pxTx( $where, static fn( array &$a ): bool => \Nino\Modules\Crm\Logbook::kindOf( $a, 'crm-exercises', 'exercise-assigned' ) === true && \Nino\Modules\Crm\Logbook::kindOf( $a, 'crm-exercises', 'exercise-removed' ) === true
		&& \Nino\Modules\Crm\Logbook::kindOf( $a, 'crm-exercises', 'plan-applied' ) === true && \Nino\Modules\Crm\Logbook::kindOf( $a, 'crm-exercises', 'exercise-done' ) === true && \Nino\Modules\Crm\Logbook::kindOf( $a, 'crm-exercises', 'exercise-undone' ) === true );
} )() );
$listed = pxBody( $where, $admin, 'crm-logbook/list', [ 'client' => (string) $adaId ] );
check( 'the lines are listed with the logbook of the client, with the title as data and no sentence of their own: the script of the package says them', count( array_filter( (array) ( $listed['entries'] ?? [] ), static fn( array $entry ): bool => $entry['source'] === 'crm-exercises' && $entry['text'] === '' && isset( $entry['data']['title'] ) ) ) >= 4 && str_contains( (string) json_encode( $listed ), '[[x]]' ) === true );

// --- the deletion of a client and the plan: one after the other ---------------------------------------------------------------------------------------

$gina = pxClientRow( $where, $admin, 'Gina Grau' );
$ginaId = (int) $gina['id'];
$write( 'item-add', [ 'client' => $ginaId, 'was' => '', 'exercises' => [ '00002', '2' ] ] );
$deleted = pxPost( $where, $admin, 'crm-clients/delete', [ 'id' => (string) $ginaId, 'confirm' => (string) $gina['number'] ] );
check( 'the deletion of a client after its plan was written takes the plan, the assignments and their lines of the logbook with it', $deleted[0] === 200 && pxCount( $where, 'exercise_items', 'client_id = '. $ginaId ) === 0 && pxCount( $where, 'exercise_plans', 'client_id = '. $ginaId ) === 0 && pxCount( $where, 'logbook', 'client_id = '. $ginaId ) === 0 );
$answers = [ $code( $write( 'item-add', [ 'client' => $ginaId, 'was' => '', 'exercises' => [ '00002' ] ] ) ), $code( $write( 'plan-save', [ 'client' => $ginaId, 'was' => '', 'view' => 'list', 'text' => 'x' ] ) ), $code( $read( $ginaId ) ) ];
check( 'a write for a client that was deleted before it is 404 crm_exercises_client, and no row of it is made: no plan, no assignment, no line of the logbook', $answers === [ '404 crm_exercises_client', '404 crm_exercises_client', '404 crm_exercises_client' ] && pxCount( $where, 'exercise_items', 'client_id = '. $ginaId ) === 0 && pxCount( $where, 'exercise_plans', 'client_id = '. $ginaId ) === 0 && pxCount( $where, 'logbook', 'client_id = '. $ginaId ) === 0 );
check( 'the plans of the other clients are as they were after the deletion of one', $read( $adaId )[0] === 200 && count( $read( $adaId )[1]['items'] ) > 0 );

// --- the plan where Files is not on, and where the portal is not ----------------------------------------------------------------------------------

/**
 *	A class taken out of the modules of a project: the feature stays installed and its folder where it was, and a request of the project does not start it
 *
 *	@param		string		$where
 *	@param		string		$class				The class, without its namespace
 *
 *	@return 	void
 */
function pxWithout( string $where, string $class ): void {

	$config = (array) include $where. '/private/config.php';
	$config['/nino/modules'] = array_values( array_filter( (array) $config['/nino/modules'], static fn( string $module ): bool => $module !== '\\Nino\\Modules\\'. $class ) );
	file_put_contents( $where. '/private/config.php', '<?php return '. var_export( $config, true ). ';' );
	clearstatcache();
	function_exists( 'opcache_invalidate' ) === true && @opcache_invalidate( $where. '/private/config.php', true );
}

foreach( [ 'Files' => 'files', 'CrmPortal' => 'crm-portal' ] as $class => $key ) {

	[ $off, $os ] = pxWorld( 'plan-without-'. $key );
	$adm = $os['admin@example.org'];
	pxExercise( $off, $adm, '00002', 'Scales' );
	pxExercise( $off, $adm, '2', 'Two' );
	$client = pxClientRow( $off, $adm, 'Hana Holm' );
	$member = pxMember( $off, $client, 'hana' );
	pxWithout( $off, $class );
	$on = pxTx( $off, static fn( array &$a ): array => [ \Nino\Modules\Crm::featureOn( $a, 'files' ), \Nino\Modules\Crm::featureOn( $a, 'crm-portal' ), \Nino\Modules\Crm::featureOn( $a, 'crm-exercises' ), array_keys( array_filter( \Nino\Modules\Crm\Api::actions( $a ), static fn( array $action ): bool => $action['package'] === 'crm-exercises' ) ) ] );
	check( "with $key off the package is on and the six actions of the plan are entered ". ( $key === 'files' ? 'while those of the media are not' : 'with the media' ), $on[2] === true && $on[$key === 'files' ? 0 : 1] === false && count( array_intersect( $on[3], [ 'crm-exercises/plan', 'crm-exercises/plan-save', 'crm-exercises/item-add', 'crm-exercises/item-save', 'crm-exercises/item-move', 'crm-exercises/item-remove' ] ) ) === 6
		&& ( in_array( 'crm-exercises/media', $on[3], true ) === ( $key !== 'files' ) ) );

	$cid = (int) $client['id'];
	$r = static fn( string $action, array $data ): array => pxPost( $off, $adm, 'crm-exercises/'. $action, $data );
	[ $status, $plan ] = $r( 'plan', [ 'client' => $cid ] );
	check( "with $key off the plan is read: 200, empty, today a day". ( $key === 'files' ? '' : ' of the server, no account listed' ), $status === 200 && ( $plan['plan']['changed'] ?? '-' ) === '' && preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', (string) ( $plan['today'] ?? '' ) ) === 1 && ( $key === 'files' || ( $plan['accounts'] ?? null ) === [] ) );
	[ $status, $added ] = $r( 'item-add', [ 'client' => $cid, 'was' => '', 'exercises' => [ '00002', '2' ] ] );
	$items = (array) ( $added['items'] ?? [] );
	check( "with $key off exercises are added: 200, in order, with a line of the logbook for each", $status === 200 && array_column( $items, 'title' ) === [ 'Scales', 'Two' ] && count( pxLog( $off, $cid ) ) === 2 );
	$first = (int) ( $items[0]['id'] ?? 0 );
	$all = [
		pxPost( $off, $adm, 'crm-exercises/item-save', [ 'client' => $cid, 'was' => $added['plan']['changed'], 'id' => $first, 'text' => 'T', 'day' => '2026-12-14', 'rhythm' => 'daily', 'times' => 3, 'mode' => 'check' ] ),
	];
	[ $s2, $moved ] = $r( 'item-move', [ 'client' => $cid, 'was' => $all[0][1]['plan']['changed'] ?? '', 'ids' => array_reverse( array_column( $items, 'id' ) ) ] );
	[ $s3, $savedPlan ] = $r( 'plan-save', [ 'client' => $cid, 'was' => $moved['plan']['changed'] ?? '', 'view' => 'calendar', 'text' => 'Hi' ] );
	[ $s4, $removedItem ] = $r( 'item-remove', [ 'client' => $cid, 'was' => $savedPlan['plan']['changed'] ?? '', 'id' => $first ] );
	check( "with $key off the other four actions work too: save, move, the text of the page, remove", $all[0][0] === 200 && $s2 === 200 && $s3 === 200 && $s4 === 200 && count( (array) ( $removedItem['items'] ?? [] ) ) === 1 && pxCount( $off, 'exercise_items', 'client_id = '. $cid ) === 1 );

	if( $key === 'crm-portal' ) {
		pxTick( $off, (int) ( $removedItem['items'][0]['id'] ?? 0 ), $member, '' );
		check( 'with the portal off no account is listed and no tick is read - the stand of the assignment is the list of no account and the ticks are none: the answer does not fail', ( $after = pxPost( $off, $adm, 'crm-exercises/plan', [ 'client' => $cid ] )[1] ) !== null && ( $after['items'][0]['stand'] ?? null ) === [] && ( $after['items'][0]['ticks'] ?? -1 ) === 0 );
	}

	check( "the world without $key ran with no warning or notice of PHP", ninoWarnings() === [] );
}

// --- a client that is deleted while the plan is written: two real processes, round after round --------------------------------------------------------------------------

if( function_exists( 'pcntl_fork' ) === false )
	echo "  --  the deletion of a client against item-add in two processes did not run: no pcntl\n";
else {

	[ $race, $rs ] = pxWorld( 'plan-race' );
	$adm = $rs['admin@example.org'];
	pxExercise( $race, $adm, '00002', 'Scales' );
	$temp = $race. '/race';
	mkdir( $temp, 0755, true );
	$broken = [];
	$orders = [ 'added' => 0, 'refused' => 0 ];

	for( $round = 1; $round <= PX_ROUNDS; $round++ ) {

		$made = pxClientRow( $race, $adm, 'Raced '. $round );
		$cid = (int) $made['id'];
		@unlink( $temp. '/go' );
		$pids = [];

		// The write and the deletion are released by one signal and each waits a time of its own after it: they come in either order, and at about the same moment
		foreach( [ 'add' => [ 'crm-exercises/item-add', [ 'client' => $cid, 'was' => '', 'exercises' => [ '00002', '00002' ] ] ], 'del' => [ 'crm-clients/delete', [ 'id' => (string) $cid, 'confirm' => (string) $made['number'] ] ] ] as $who => [ $action, $data ] ) {
			@unlink( $temp. '/ready-'. $who );
			@unlink( $temp. '/out-'. $who );
			$pids[$who] = pxFork( $race, $adm, $temp, $who, $action, $data, random_int( 0, 40000 ) );
		}

		foreach( array_keys( $pids ) as $who )
			pxWaitFor( $temp. '/ready-'. $who );

		touch( $temp. '/go' );

		foreach( $pids as $pid )
			pcntl_waitpid( $pid, $status );

		$said = (array) json_decode( (string) @file_get_contents( $temp. '/out-add' ), true );
		$deleted = (array) json_decode( (string) @file_get_contents( $temp. '/out-del' ), true );
		$left = pxRows( $race, 'SELECT ( SELECT COUNT(*) FROM exercise_items WHERE client_id = :c ) + ( SELECT COUNT(*) FROM exercise_plans WHERE client_id = :c ) + ( SELECT COUNT(*) FROM logbook WHERE client_id = :c ) + ( SELECT COUNT(*) FROM clients WHERE id = :c ) AS n', [ 'c' => $cid ] )[0]['n'];

		// Whichever came first: the client and everything of it are gone; the write was answered with the plan it wrote (200, the two assignments), with the 404 of a client that was gone, or - where the deletion fell between
		// the commit of the write and the read of its answer (Items, the third order; seen red in 1 of 12 runs of the suite) - with 200 and the empty plan of a client that is gone. Never anything else
		if( ( $deleted[0] ?? 0 ) !== 200 || (int) $left !== 0 || ( $said !== [ 200, '-', 2 ] && $said !== [ 200, '-', 0 ] && $said !== [ 404, 'crm_exercises_client', 0 ] ) )
			$broken[] = $round. ': delete '. json_encode( $deleted ). ', left '. $left. ', said '. json_encode( $said );
		else
			$orders[$said[0] === 200 ? 'added' : 'refused']++;
	}

	if( $broken !== [] )
		fwrite( STDERR, 'BROKEN '. json_encode( array_slice( $broken, 0, 5 ) ). "\n" );

	echo "  --  the rounds went ". $orders['added']. " times write first and ". $orders['refused']. " times deletion first\n";
	check( PX_ROUNDS. ' rounds of item-add against the deletion of the client it is for, each in a process of its own and both released by one signal file: after each, nothing of the client is left - no assignment, no plan, no line of the logbook, no client - and the deletion was 200, and the write was answered with its plan, with the empty plan of a client deleted after its commit, or with the 404 of a client that was gone', $broken === [] && array_sum( $orders ) === PX_ROUNDS );
	check( 'the database of the race is whole: no row of any table names a client that is not there', pxRows( $race, 'PRAGMA foreign_key_check' ) === [] && pxRows( $race, 'PRAGMA integrity_check' ) === [ [ 'integrity_check' => 'ok' ] ] );
	check( 'the race ran with no warning or notice of PHP', ninoWarnings() === [] );
}

check( 'the suite ran with no warning or notice of PHP', ninoWarnings() === [] );

$a = pxRequest( ninoSandboxDir( ninoSandbox( 'end' ) ) );
ninoDone( $a );

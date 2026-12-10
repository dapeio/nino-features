<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-workshops-project-smoke.php		The test of the project of an event, over a project whose features Crm and CrmWorkshops are on, with Files and the portal where a pin needs them: every request goes the way a request of the site goes and ends in the
 *												method that answers it. The client the projects lie with (the setting), the project made once - by two processes at the same moment, and by one that stops half-way - and found by the proof of the logbook, the releases
 *												matched to the people (the confirmed, those who were ticked off once the event is closed), the closing that matches them, the client that is deleted and the test phase against every press, Files and the portal off,
 *												the title the owner typed, the copy of an event. One pin for each behaviour, over the structure and never the words.
 *
 *	Usage: php features/CrmWorkshops/tests/crm-workshops-project-smoke.php
 *	       NINO_ROOT=../nino php features/CrmWorkshops/tests/crm-workshops-project-smoke.php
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
function wsCopy( string $from, string $to ): void {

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
function wsRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}


/*	The features directory of the suite: a folder of its own, made for the run, with copies of the features the package stands on and the package itself - never the folder of the catalogue	*/
$features = sys_get_temp_dir(). '/nino-crm-workshops-project-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Events', 'Members', 'Files', 'Crm', 'CrmFiles', 'CrmPortal', 'CrmWorkshops' ] as $name )
	wsCopy( $catalogue. '/'. $name, $features. '/'. $name );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-workshops-project-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

/**
 *	The clock of the budget of a hand-over, which a test makes: each look at it is $step seconds later than the one before, so that what a request hands over before its budget of 15 seconds is used does not depend on the machine
 *
 *	@param		float			$step
 *
 *	@return 	\Closure
 */
function wsTick( float $step ): \Closure {

	$seconds = 0.0;

	return static function() use ( &$seconds, $step ): float { return $seconds += $step; };
}

/**
 *	The mails the transport of the suite took, in the order they were delivered: every request that delivers has the transport, and nothing of the suite goes to mail()
 */
$GLOBALS['wsMails'] = [];

/**
 *	The second the clock of the outbox starts at: every request has it unless it is given another, so that what a request queues is as old as the runs of the outbox say, whatever the clock of the machine is
 */
const WS_T0 = 1900000000;

/**
 *	The day the suite counts from: midnight, UTC, of the day before the one it runs on. Every date of a fixture is a number of days from it, so that no check depends on the day of the year the suite runs on, and none on a second or on midnight: a day is far from the next one in every check. It is the day before so that each clock of the suite that sits on it lies in the past of the machine, as the logbook of the CRM wants a line to
 */
define( 'WS_DAY', intdiv( time(), 86400 ) * 86400 - 86400 );

/**
 *	The second the suite hands every function that is given a clock: noon of WS_DAY
 */
define( 'WS_NOW', WS_DAY + 43200 );

/**
 *	A moment of the suite, as the fields and the clock of the site write it
 *
 *	@param		int				$days					Days from WS_DAY
 *	@param		string		$time					HH:MM
 *
 *	@return 	string										2026-12-10T18:30
 */
function wsOn( int $days, string $time = '00:00' ): string {

	return gmdate( 'Y-m-d', WS_DAY + $days * 86400 ). 'T'. $time;
}

/**
 *	A day of the suite, as the logbook writes it
 *
 *	@param		int				$days					Days from WS_DAY
 *
 *	@return 	string										2026-12-10
 */
function wsOnDay( int $days ): string {

	return gmdate( 'Y-m-d', WS_DAY + $days * 86400 );
}

/**
 *	A day of the suite, as the German lines of a document write it
 *
 *	@param		int				$days					Days from WS_DAY
 *
 *	@return 	string										10.12.2026
 */
function wsOnDe( int $days ): string {

	return gmdate( 'd.m.Y', WS_DAY + $days * 86400 );
}

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it, with the session of the account that is signed in
 *
 *	@param		string		$sandbox							The directory of the project
 *	@param		array|null	$session						What the session holds; null for a visitor
 *	@param		array 		$set									What the request has before the modules are initialised
 *
 *	@return 	array
 */
function wsRequest( string $sandbox, ?array $session = null, array $set = [] ): array {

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
	// A request that is not given a clock has the clock of the suite, so that no check reads the clock of the machine
	$appData																	= $set + ( $GLOBALS['wsSet'] ?? [] ) + [ './nino/mail/now' => WS_T0 ] + wsClock( wsOn( 0, '12:00' ) ) + $appData;

	\Nino\Html::init( $appData );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Modules::callModules( $appData, 'init' );

	// The transport of the suite: no mail leaves this machine from here
	\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ): void {
		$mail['sent'] = ( $GLOBALS['wsTransport'] ?? true ) === true;

		if( $mail['sent'] === true )
			$GLOBALS['wsMails'][] = $mail;
	} );

	return $appData;
}

const WS_ACCOUNTS = [
	'admin@example.org'		=> [ 'admin password', [ '/*' ] ],
	'plain@example.org'		=> [ 'plain password', [] ],
	'crm@example.org'			=> [ 'crm password', [ '/_admin/crm/manage' ] ],
];

/**
 *	A project with the core and the package switched on, and the accounts of the suite
 *
 *	@param		string		$name
 *	@param		array 		$only					The features to switch on, in order; the core and the package by default
 *	@param		bool			$base					Whether the workbench has been opened once, as it has on a site: its first guarded request writes the base texts of the kernel ([[/project/mail/address/envelope]] and the rest) into the text files of the project. False is a site that has not been opened since it was set up
 *
 *	@return 	array											[ the directory of the project, the sessions of the accounts by their address ]
 */
function wsWorld( string $name, array $only = [ 'crm', 'crm-workshops' ], bool $base = true ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['wsSandboxes'][] = ninoSandboxDir( $project );

	foreach( $only as $key )
		\Nino\Features::activate( $project, $key );

	$where = ninoSandboxDir( $project );
	$a = wsRequest( $where );
	$sessions = [];

	foreach( WS_ACCOUNTS as $mail => [ $password, $perms ] )
		\Nino\Auth::insertUser( $a, $mail, $password, $perms );

	foreach( WS_ACCOUNTS as $mail => [ $password ] ) {
		$b = wsRequest( $where );
		\Nino\Auth::loginUser( $b, $mail, $password );
		$sessions[$mail] = $_SESSION;
	}

	// The workbench opened by its owner: the guard of the workbench writes the base texts once for the version of the kernel
	if( $base === true ) {
		$b = wsRequest( $where, $sessions['admin@example.org'] );
		$request = ninoVisit( $b, '/_admin/', 'GET' );
		\Nino\Admin\Admin::guard( $b, $request ) === true || exit( "the suite cannot open the workbench of the world {$name}\n" );
	}

	$w = ninoWarnings(); if( $w !== [] ) print_r( $w ); check( 'the world of the suite, '. $name. ', starts with no warning or notice of PHP', $w === [] );

	return [ $where, $sessions ];
}

/**
 *	One post to the endpoint, the way the page makes it: the request of the site, the route, the guard of the token, the callbacks of the route. Each is a request of its own, with the session of the account
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$action
 *	@param		mixed			$data
 *	@param		array 		$o						token (null: the token of the session; '' none), body (the body as it is), set (what the request has before the modules start), hook (a function the request is given once its modules have started), method (POST), files ($_FILES)
 *
 *	@return 	array											[ status, body, the app data of the request ]
 */
function wsPost( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	$a = wsRequest( $where, $session, (array) ( $o['set'] ?? [] ) );

	if( isset( $o['hook'] ) === true )
		$o['hook']( $a );

	$token = array_key_exists( 'token', $o ) === true ? (string) $o['token'] : \Nino\Csrf::getToken( $a );
	$server = [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json' ];

	if( $token !== '' )
		$server['HTTP_X_CSRF_TOKEN'] = $token;

	$keptServer = $_SERVER;
	$_SERVER['REQUEST_METHOD'] = (string) ( $o['method'] ?? 'POST' );
	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
	$_SERVER['REQUEST_TIME'] = time();
	$request = ninoVisit( $a, '/crm/api', (string) ( $o['method'] ?? 'POST' ), $server );
	$request['/nino/http/request']['body'] = array_key_exists( 'body', $o ) === true ? $o['body'] : json_encode( [ 'action' => $action, 'data' => $data ] );

	$posted = $_POST;
	$files = $_FILES;
	$_POST = (array) ( $o['post'] ?? [] );
	$_FILES = (array) ( $o['files'] ?? [] );

	try {
		\Nino\Http::response( $a, $request );
	}
	catch( \Throwable $e ) {

		// What a request that ends in an error is to the person: no answer of the package - the pins that expect one say it on their own lines
		$request['/nino/http/response']['statusCode'] = 599;
		$request['/nino/http/response']['body'] = [ 'thrown' => get_class( $e ), 'message' => $e->getMessage() ];
	}
	finally {
		$_POST = $posted;
		$_FILES = $files;
		$_SERVER = $keptServer;
	}

	// What the page reads: the answer as json carries it
	$body = $request['/nino/http/response']['body'] ?? null;
	$body = is_array( $body ) === true ? json_decode( (string) json_encode( $body ), true ) : $body;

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
 *	@return 	string										'400 crm_workshops_title_missing' - the status and the code ('-' for none)
 */
function wsAnswer( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): string {

	[ $status, $body ] = wsPost( $where, $session, $action, $data, $o );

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
function wsBody( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	[ $status, $body ] = wsPost( $where, $session, $action, $data, $o );

	return $status === 200 && is_array( $body ) === true ? $body : [];
}

/**
 *	One GET of the site, the way the server hands it over, with the callbacks of the response run
 *
 *	@param		string		$where
 *	@param		string		$uri
 *	@param		array|null	$session
 *	@param		array 		$set
 *
 *	@return 	array											[ status, body, headers, the app data of the request ]
 */
function wsGet( string $where, string $uri, ?array $session = null, array $set = [] ): array {

	$a = wsRequest( $where, $session, $set );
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
 *	The rows of a question over the database of the CRM, in a request of its own
 *
 *	@param		string		$where
 *	@param		string		$sql
 *	@param		array 		$params
 *
 *	@return 	array
 */
function wsRows( string $where, string $sql, array $params = [] ): array {

	$a = wsRequest( $where );
	$rows = \Nino\Modules\Crm\Db::rows( $a, $sql, $params );
	\Nino\Modules\Crm\Db::close( $a );

	return $rows;
}

/**
 *	One statement over the database of the CRM, in a request of its own
 *
 *	@param		string		$where
 *	@param		string		$sql
 *	@param		array 		$params
 *
 *	@return 	int
 */
function wsExec( string $where, string $sql, array $params = [] ): int {

	$a = wsRequest( $where );
	$changed = \Nino\Modules\Crm\Db::exec( $a, $sql, $params );
	\Nino\Modules\Crm\Db::close( $a );

	return $changed;
}

/**
 *	The clock of the site: the second the request is given, a wall-clock time of the zone the events are made in (UTC here)
 *
 *	@param		string		$local				2026-11-25T12:00
 *
 *	@return 	array											What a request is given before its modules start
 */
function wsClock( string $local ): array {

	return [ \Nino\Modules\CrmWorkshops::CLOCK => ( new \DateTimeImmutable( $local, new \DateTimeZone( 'UTC' ) ) )->getTimestamp() ];
}

/**
 *	The fields of a good event, with what a test changes
 *
 *	@param		array 		$over
 *
 *	@return 	array
 */
function wsEvent( array $over = [] ): array {

	return $over + [ 'title' => 'Kurs Holz', 'description' => "Erste Zeile\n\nZweiter Absatz", 'location' => 'Werkstatt', 'starts_at' => wsOn( 15, '18:30' ), 'ends_at' => wsOn( 15, '21:00' ), 'capacity' => 2, 'signup_until' => wsOn( 14, '12:00' ), 'cancel_until' => wsOn( 13, '12:00' ), 'price_cents' => 3500, 'terms' => 'Bitte pünktlich', 'image_alt' => '' ];
}

/**
 *	An event made and opened through the actions
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		array 		$over					Fields that differ from wsEvent()
 *	@param		bool			$open					Whether the event is opened
 *
 *	@return 	string										The uid
 */
function wsMake( string $where, array $session, array $over = [], bool $open = true ): string {

	$made = wsBody( $where, $session, 'crm-workshops/save', wsEvent( $over ), [ 'set' => wsClock( wsOn( 0, '12:00' ) ) ] );
	$uid = (string) ( $made['event']['uid'] ?? '' );

	if( $uid !== '' && $open === true )
		wsBody( $where, $session, 'crm-workshops/state', [ 'uid' => $uid, 'state' => 'open' ], [ 'set' => wsClock( wsOn( 0, '12:00' ) ) ] );

	return $uid;
}
/**
 *	Two real processes ask for the last seat at the same moment: each waits at a signal file until the other is at its own, then they ask. The seats counted afterwards are what the pins read
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		string		$code					The php of the process, which has $a (the request) and runs after the signal
 *	@param		int				$count
 *
 *	@return 	array											The exit statuses
 */
function wsTogether( string $where, string $code, int $count = 2 ): array {

	$dir = sys_get_temp_dir(). '/nino-ws-signal-'. bin2hex( random_bytes( 4 ) );
	mkdir( $dir );
	$children = [];

	for( $i = 0; $i < $count; $i++ ) {

		$pid = pcntl_fork();

		if( $pid === 0 ) {

			// A process of its own: it holds no connection of the parent
			$GLOBALS['wsChild'] = $i;
			touch( $dir. '/at-'. $i );

			// The start signal: every process is at its line
			$until = microtime( true ) + 10;

			while( count( glob( $dir. '/at-*' ) ?: [] ) < $count && microtime( true ) < $until )
				usleep( 200 );

			try {
				eval( $code );
				exit( 0 );
			}
			catch( \Throwable $e ) {
				fwrite( STDERR, get_class( $e ). ": ". $e->getMessage(). "\n". $e->getTraceAsString(). "\n" );
				exit( 3 );
			}
		}

		$children[] = $pid;
	}

	$status = [];

	foreach( $children as $pid ) {
		pcntl_waitpid( $pid, $code );
		$status[] = pcntl_wexitstatus( $code );
	}

	foreach( glob( $dir. '/*' ) ?: [] as $file )
		unlink( $file );

	rmdir( $dir );

	return $status;
}
/**
 *	Processes of their own that run each its code at the same moment: every one is at its line before any goes on, the code has the variables it is given and writes its result with wsResult()
 *
 *	@param		array 		$codes				The php of each process
 *	@param		array 		$vars					What the code has: name => value, among them $dir, the folder of the signal files
 *
 *	@return 	array											The result of each process: what it passed to wsResult(), null for a process that died
 */
function wsRace( array $codes, array $vars ): array {

	$dir = sys_get_temp_dir(). '/nino-ws-race-'. bin2hex( random_bytes( 4 ) );
	mkdir( $dir );
	$vars['dir'] = $dir;
	$children = [];

	foreach( array_keys( $codes ) as $i ) {

		$pid = pcntl_fork();

		if( $pid === 0 ) {

			$GLOBALS['wsDir'] = $dir;
			$GLOBALS['wsChild'] = $i;
			extract( $vars );
			touch( $dir. '/at-'. $i );
			$until = microtime( true ) + 10;

			while( count( glob( $dir. '/at-*' ) ?: [] ) < count( $codes ) && microtime( true ) < $until )
				usleep( 200 );

			try {
				eval( $codes[$i] );
				exit( 0 );
			}
			catch( \Throwable $e ) {
				fwrite( STDERR, get_class( $e ). ": ". $e->getMessage(). "\n". $e->getTraceAsString(). "\n" );
				exit( 3 );
			}
		}

		$children[$i] = $pid;
	}

	$results = [];

	foreach( $children as $i => $pid ) {
		pcntl_waitpid( $pid, $code );
		$results[$i] = is_file( $dir. '/result-'. $i ) === true ? json_decode( (string) file_get_contents( $dir. '/result-'. $i ), true ) : null;
	}

	foreach( glob( $dir. '/*' ) ?: [] as $file )
		unlink( $file );

	rmdir( $dir );

	return $results;
}

/**
 *	What a process of wsRace() hands back
 *
 *	@param		mixed			$value
 *
 *	@return 	void
 */
function wsResult( mixed $value ): void {

	file_put_contents( $GLOBALS['wsDir']. '/result-'. $GLOBALS['wsChild'], json_encode( $value ) );
}
/**
 *	A client made for the round of a race
 *
 *	@param		string		$where
 *	@param		array 		$admin
 *	@param		string		$email
 *
 *	@return 	array											The client
 */
function wsClient( string $where, array $admin, string $email ): array {

	$a = wsRequest( $where, $admin );
	$made = \Nino\Modules\Crm\Clients::add( $a, [ 'name' => 'Rennen '. $email, 'email' => $email, 'street' => 'Weg 1', 'zip' => '12345', 'city' => 'Ort', 'country' => 'DE' ] );
	\Nino\Modules\Crm\Db::close( $a );

	return (array) $made;
}


/**
 *	The host of the projects: a client made for the purpose and set in the settings
 *
 *	@param		string		$where
 *	@param		array 		$admin
 *	@param		string		$name
 *
 *	@return 	array											The client (id, number, title)
 */
function wsHost( string $where, array $admin, string $name = 'Workshops' ): array {

	$a = wsRequest( $where, $admin );
	$made = \Nino\Modules\Crm\Clients::add( $a, [ 'name' => $name, 'email' => substr( strtolower( preg_replace( '/[^A-Za-z]/', '', $name ) ), 0, 12 ). bin2hex( random_bytes( 3 ) ). '@example.org', 'street' => 'Weg 1', 'zip' => '12345', 'city' => 'Ort', 'country' => 'DE' ] );
	\Nino\Modules\Crm\Db::close( $a );
	$client = (array) $made;

	return [ 'id' => (int) ( $client['id'] ?? $client['client']['id'] ?? 0 ), 'number' => (string) ( $client['number'] ?? $client['client']['number'] ?? '' ) ];
}

/**
 *	An event with people: each has a client, a confirmed seat and - the first $there of them - the tick of the check-in
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		int				$people
 *	@param		int				$there
 *	@param		string		$title
 *	@param		string		$prefix
 *
 *	@return 	array											[ the uid of the event, the uids of the registrations, the ids of their clients ]
 */
function wsFolk( string $where, array $session, int $people, int $there, string $title = 'Kurs Holz', string $prefix = 'p' ): array {

	$uid = wsMake( $where, $session, [ 'title' => $title, 'capacity' => 40, 'price_cents' => 0 ] );
	$uids = [];
	$clients = [];

	for( $i = 1; $i <= $people; $i++ ) {

		$mail = $prefix. $i. '-'. substr( $uid, 0, 4 ). '@example.org';
		$client = wsClient( $where, $session, $mail );
		$added = wsBody( $where, $session, 'crm-workshops/participant-add', [ 'uid' => $uid, 'email' => $mail, 'name' => 'Person '. $i, 'mail' => false ], [ 'set' => wsClock( wsOn( 0, '12:00' ) ) ] );
		$uids[] = (string) ( $added['added'] ?? '' );
		$clients[] = (int) ( $client['id'] ?? $client['client']['id'] ?? 0 );

		if( $i <= $there )
			wsBody( $where, $session, 'crm-workshops/checkin-set', [ 'uid' => $uid, 'id' => $uids[$i - 1], 'attended' => true ], [ 'set' => wsClock( wsOn( 15, '18:40' ) ) ] );
	}

	return [ $uid, $uids, $clients ];
}

/**
 *	A call of the CRM in a request of its own
 *
 *	@param		string		$where
 *	@param		callable	$call					Takes the app data
 *
 *	@return 	mixed
 */
function wsCrm( string $where, callable $call ): mixed {

	$a = wsRequest( $where );
	$result = $call( $a );
	\Nino\Modules\Crm\Db::close( $a );

	return $result;
}

/**
 *	The clients that hold a project, by id, with the source of the release
 *
 *	@param		string		$where
 *	@param		string		$project
 *
 *	@return 	array											client id => source
 */
function wsHolders( string $where, string $project ): array {

	$out = [];

	foreach( wsCrm( $where, static fn( array &$a ): array => \Nino\Modules\Crm\Projects::sharesOf( $a, $project ) ) as $share )
		$out[(int) $share['client_id']] = (string) $share['source'];

	ksort( $out );

	return $out;
}

/**
 *	How many projects the CRM has
 *
 *	@param		string		$where
 *
 *	@return 	int
 */
function wsProjects( string $where ): int {

	return count( wsCrm( $where, static fn( array &$a ): array => \Nino\Modules\Crm\Projects::list( $a ) ) );
}

$GLOBALS['wsSandboxes'] = [];
$now = wsClock( wsOn( 15, '19:00' ) );
[ $where, $sessions ] = wsWorld( 'project' );
$admin = $sessions['admin@example.org'];
$crm = $sessions['crm@example.org'];
$plain = $sessions['plain@example.org'];

echo "The setting\n";

check( 'the setting of a world that has none is no client: the number is empty, the client does not exist, and a session without the permission of the CRM gets the 403', wsBody( $where, $crm, 'crm-workshops/settings' ) === [ 'client' => '', 'title' => '', 'exists' => false, 'active' => false ] && wsAnswer( $where, $plain, 'crm-workshops/settings' ) === '403 not_allowed' && wsAnswer( $where, $plain, 'crm-workshops/settings-save', [ 'client' => '' ] ) === '403 not_allowed' );

$bad = [];

foreach( [ 'x', 'K-1', 'k-0001', "K-0001\n", 5, [ 'K-0001' ], null, true ] as $value )
	$bad[] = wsAnswer( $where, $crm, 'crm-workshops/settings-save', [ 'client' => $value ] );

check( 'a client that is no number K-0001 and no empty text is the 400 crm_workshops_settings_pick for each of a text, a short number, lower case, a line break, an integer, a list, null and true - and nothing is set', array_unique( $bad ) === [ '400 crm_workshops_settings_pick' ] && wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_host' )[0]['n'] == 0 );
check( 'a number no client has is the 409 crm_workshops_settings_client', wsAnswer( $where, $crm, 'crm-workshops/settings-save', [ 'client' => 'K-9999' ] ) === '409 crm_workshops_settings_client' );

$off = wsHost( $where, $admin, 'Ausgeschaltet' );
wsCrm( $where, static fn( array &$a ) => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE clients SET active = 0 WHERE id = :id', [ 'id' => $off['id'] ] ) );
check( 'a client that is switched off is the 409 crm_workshops_settings_inactive', wsAnswer( $where, $crm, 'crm-workshops/settings-save', [ 'client' => $off['number'] ] ) === '409 crm_workshops_settings_inactive' && wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_host' )[0]['n'] == 0 );

$host = wsHost( $where, $admin );
$saved = wsBody( $where, $crm, 'crm-workshops/settings-save', [ 'client' => $host['number'] ] );
check( 'a client is set with its number: the answer has the number, the title and that it is on, and one row of workshop_host names it', $saved['client'] === $host['number'] && $saved['exists'] === true && $saved['active'] === true && $saved['title'] !== '' && wsRows( $where, 'SELECT client_id FROM workshop_host' )[0]['client_id'] == $host['id'] );
check( '...the same client set a second time is one row still, and reading it gives the same', wsAnswer( $where, $crm, 'crm-workshops/settings-save', [ 'client' => $host['number'] ] ) === '200 -' && wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_host' )[0]['n'] == 1 && wsBody( $where, $crm, 'crm-workshops/settings' )['client'] === $host['number'] );
check( 'a word that is no yes or no is the 400 before anything is asked, for the setting too', wsAnswer( $where, $crm, 'crm-workshops/settings-save', [ 'client' => '', 'mail' => 'no' ] ) === '400 crm_workshops_word_invalid' && wsBody( $where, $crm, 'crm-workshops/settings' )['client'] === $host['number'] );

echo "The project of an event\n";

$draft = wsMake( $where, $crm, [ 'title' => 'Entwurf' ], false );
check( 'an unknown event is the 404, a draft is the 409 crm_workshops_project_state, and neither makes a project', wsAnswer( $where, $crm, 'crm-workshops/project-make', [ 'uid' => 'aaaaaaaaaaaaaaaa' ] ) === '404 crm_workshops_unknown' && wsAnswer( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $draft ] ) === '409 crm_workshops_project_state' && wsAnswer( $where, $crm, 'crm-workshops/project-make', [ 'uid' => [ 'x' ] ] ) === '404 crm_workshops_unknown' && wsProjects( $where ) === 0 );
check( 'a session without the permission of the CRM cannot make or match a project: the 403, and nothing is made', wsAnswer( $where, $plain, 'crm-workshops/project-make', [ 'uid' => $draft ] ) === '403 not_allowed' && wsAnswer( $where, $plain, 'crm-workshops/project-match', [ 'uid' => $draft ] ) === '403 not_allowed' );

[ $uid, $regs, $clients ] = wsFolk( $where, $crm, 3, 2, 'Kurs Holz' );
$card = wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => $uid ], [ 'set' => $now ] )['event'];
check( 'the card of an event offers the project where a client is set: standing with the setting, no project, and that it can be made', $card['project']['project'] === null && $card['project']['can'] === true && $card['project']['setting']['client'] === $host['number'] && $card['project']['people'] === 3 && $card['project']['basis'] === 'confirmed' );
$list = wsBody( $where, $crm, 'crm-workshops/list', [], [ 'set' => $now ] );
check( 'the list of the events carries no project: its rows are the summary', array_filter( array_merge( ...array_map( static fn( array $row ): array => array_keys( $row ), $list['events'] ?? [] ) ), static fn( string $key ): bool => $key === 'project' ) === [] );

$made = wsBody( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $uid ], [ 'set' => $now ] );
$project = (string) ( $made['event']['project']['project']['id'] ?? '' );
check( 'the press makes the project: 200, the id in the card, the title of the event and its day, with the client of the setting, and one project in the CRM', $project !== '' && $made['made'] === 'made' && ( wsCrm( $where, static fn( array &$a ): ?array => \Nino\Modules\Crm\Projects::get( $a, $project ) )['client'] ?? '' ) === $host['number'] && str_starts_with( wsCrm( $where, static fn( array &$a ): ?array => \Nino\Modules\Crm\Projects::get( $a, $project ) )['title'] ?? '', 'Kurs Holz' ) && wsProjects( $where ) === 1 );
check( '...the event names it, the logbook of the CRM has the line under the source of the package and the uid of the event, and every person who counts is released it: three clients, each under the source and the uid', wsRows( $where, 'SELECT project FROM workshop_events WHERE uid = :uid', [ 'uid' => $uid ] )[0]['project'] === $project && count( wsCrm( $where, static fn( array &$a ): array => \Nino\Modules\Crm\Logbook::find( $a, 'crm-workshops', 'project-added', [ 'ref' => $uid ], 10 ) ) ) === 1 && array_values( wsHolders( $where, $project ) ) === [ 'crm-workshops', 'crm-workshops', 'crm-workshops' ] && array_keys( wsHolders( $where, $project ) ) === $clients && $made['ran']['added'] === 3 );
check( 'a second press is the 409 crm_workshops_project_exists and makes no second project', wsAnswer( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $uid ], [ 'set' => $now ] ) === '409 crm_workshops_project_exists' && wsProjects( $where ) === 1 );

echo "The releases\n";

$other = wsHost( $where, $admin, 'Fremd' );
$foreign = wsCrm( $where, static fn( array &$a ) => \Nino\Modules\Crm\Projects::share( $a, $project, $other['id'], [ 'source' => 'manual', 'ref' => 'by-hand' ] ) );
$cancelled = wsBody( $where, $crm, 'crm-workshops/participant-cancel', [ 'uid' => $uid, 'id' => $regs[2], 'mail' => false ], [ 'set' => $now ] );
$standing = wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => $uid ], [ 'set' => $now ] )['event']['project'];
check( 'a person who cancels still holds the release until the match: the card says one to take back, none to add, and one release that is not the package\'s (the one made by hand)', is_array( $foreign ) === true && $standing['to_remove'] === 1 && $standing['to_add'] === 0 && $standing['others'] === 1 && $standing['ours'] === 3 && $standing['shares'] === 4 );
$matched = wsBody( $where, $crm, 'crm-workshops/project-match', [ 'uid' => $uid ], [ 'set' => $now ] );
check( 'the match takes back the release of the person who cancelled and no other: one removed, none added, the release made by hand stays - and the people who count keep theirs', $matched['ran']['removed'] === 1 && $matched['ran']['added'] === 0 && $matched['ran']['kept'] === 2 && wsHolders( $where, $project ) === [ $clients[0] => 'crm-workshops', $clients[1] => 'crm-workshops', $other['id'] => 'manual' ] );
check( '...a second match changes nothing: none added, none removed, and the status line of the logbook has no new line', wsBody( $where, $crm, 'crm-workshops/project-match', [ 'uid' => $uid ], [ 'set' => $now ] )['ran']['added'] === 0 );

// A release is the package's only where both halves are: the source of the package and the uid of this event. A release of the package for another event, and one of another source that names this event's uid, are the owner's
$strayRef = wsHost( $where, $admin, 'Andere Ref' );
$straySource = wsHost( $where, $admin, 'Andere Quelle' );
$strayShares = [
	wsCrm( $where, static fn( array &$a ) => \Nino\Modules\Crm\Projects::share( $a, $project, $strayRef['id'], [ 'source' => 'crm-workshops', 'ref' => 'ffffffffffffffff' ] ) ),
	wsCrm( $where, static fn( array &$a ) => \Nino\Modules\Crm\Projects::share( $a, $project, $straySource['id'], [ 'source' => 'manual', 'ref' => $uid ] ) ),
];
$strayMatch = wsBody( $where, $crm, 'crm-workshops/project-match', [ 'uid' => $uid ], [ 'set' => $now ] );
$strayHolders = wsHolders( $where, $project );
check( 'the match keeps a release of the package that names another event: the source is the package\'s and the uid is not this event\'s, so nothing is taken back and the release stays', is_array( $strayShares[0] ) === true && $strayMatch['ran']['removed'] === 0 && ( $strayHolders[$strayRef['id']] ?? '' ) === 'crm-workshops' );
check( 'the match keeps a release of another source that names the uid of this event: the uid is this event\'s and the source is not the package\'s, so nothing is taken back and the release stays', is_array( $strayShares[1] ) === true && ( $strayHolders[$straySource['id']] ?? '' ) === 'manual' );
wsCrm( $where, static function( array &$a ) use ( $project, $strayRef, $straySource ): void { \Nino\Modules\Crm\Projects::unshare( $a, $project, $strayRef['id'] ); \Nino\Modules\Crm\Projects::unshare( $a, $project, $straySource['id'] ); } );

$cancelAgain = wsBody( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $uid, 'email' => 'late-'. substr( $uid, 0, 4 ). '@example.org', 'name' => 'Spaet', 'mail' => false ], [ 'set' => $now ] );
$lateClient = wsClient( $where, $admin, 'late2-'. substr( $uid, 0, 4 ). '@example.org' );
check( 'a person who is added after the project is made has no release yet: the card says one to add; the match releases it once', wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => $uid ], [ 'set' => $now ] )['event']['project']['to_add'] === 1 && wsBody( $where, $crm, 'crm-workshops/project-match', [ 'uid' => $uid ], [ 'set' => $now ] )['ran']['added'] === 1 );

$small = wsMake( $where, $crm, [ 'title' => 'Zwei Plaetze', 'capacity' => 1, 'price_cents' => 0 ] );
$names = [];

foreach( [ 'one', 'two' ] as $who ) {
	wsClient( $where, $admin, $who. '-'. substr( $small, 0, 4 ). '@example.org' );
	$names[$who] = (string) ( wsBody( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $small, 'email' => $who. '-'. substr( $small, 0, 4 ). '@example.org', 'name' => $who, 'mail' => false ], [ 'set' => $now ] )['added'] ?? '' );
}

$smallMade = wsBody( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $small ], [ 'set' => $now ] );
check( 'a person on the waiting list does not count: of two people for one seat one is released the project, and the card counts one person', $smallMade['ran']['added'] === 1 && $smallMade['event']['project']['people'] === 1 && count( wsHolders( $where, $smallMade['event']['project']['project']['id'] ) ) === 1 );

[ $closing, $closingRegs, $closingClients ] = wsFolk( $where, $crm, 3, 2, 'Abschluss', 'c' );
$closeMade = wsBody( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $closing ], [ 'set' => $now ] );
$closeProject = (string) $closeMade['event']['project']['project']['id'];
$before = wsBody( $where, $crm, 'crm-workshops/invoices', [ 'uid' => $closing ], [ 'set' => wsClock( wsOn( 15, '22:00' ) ) ] );
check( 'the closing question knows what the closing does to the releases: two keep, one loses it, none is new - read before anything is written', $before['project'] === [ 'keep' => 2, 'lose' => 1, 'gain' => 0 ] && count( wsHolders( $where, $closeProject ) ) === 3 );
$closed = wsBody( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $closing, 'ids' => [] ], [ 'set' => wsClock( wsOn( 15, '22:00' ) ) ] );
check( 'the closing is followed by the match: the event is closed, the one who was not there loses the release, the two who were keep it, and the answer says what was matched', $closed['event']['state'] === 'closed' && $closed['matched']['removed'] === 1 && $closed['matched']['added'] === 0 && array_keys( wsHolders( $where, $closeProject ) ) === [ $closingClients[0], $closingClients[1] ] && $closed['event']['project']['basis'] === 'attended' );
check( 'an event that is closed has no question about the project any more: no closing object where the state is closed', wsBody( $where, $crm, 'crm-workshops/invoices', [ 'uid' => $closing ], [ 'set' => wsClock( wsOn( 15, '22:00' ) ) ] )['project'] === null );
check( 'an event without a project closes without a word of the project: the closing object is none and the answer of the closing has no match', wsBody( $where, $crm, 'crm-workshops/invoices', [ 'uid' => wsFolk( $where, $crm, 1, 1, 'Ohne', 'o' )[0] ], [ 'set' => wsClock( wsOn( 15, '22:00' ) ) ] )['project'] === null );

[ $afterwards, $afterRegs, $afterClients ] = wsFolk( $where, $crm, 3, 2, 'Nachher', 'a' );
wsBody( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $afterwards, 'ids' => [] ], [ 'set' => wsClock( wsOn( 15, '22:00' ) ) ] );
$afterMade = wsBody( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $afterwards ], [ 'set' => wsClock( wsOn( 15, '22:00' ) ) ] );
check( 'the project of an event that is closed already is made for those who were there: two released, the third not', $afterMade['made'] === 'made' && $afterMade['ran']['added'] === 2 && array_keys( wsHolders( $where, $afterMade['event']['project']['project']['id'] ) ) === [ $afterClients[0], $afterClients[1] ] );

$cancelledEvent = wsMake( $where, $crm, [ 'title' => 'Abgesagt' ] );
wsBody( $where, $crm, 'crm-workshops/state', [ 'uid' => $cancelledEvent, 'state' => 'cancelled' ], [ 'set' => wsClock( wsOn( 0, '12:00' ) ) ] );
check( 'an event that is cancelled is no event a project is made for: the 409 crm_workshops_project_state', wsAnswer( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $cancelledEvent ] ) === '409 crm_workshops_project_state' );
check( 'the match of an event without a project is the 409 crm_workshops_project_none', wsAnswer( $where, $crm, 'crm-workshops/project-match', [ 'uid' => $cancelledEvent ] ) === '409 crm_workshops_project_none' );

echo "The title\n";

$odd = "<b>\"Kurs\"</b> [x] {{y}}\u{00AD}\u{200B}\u{200D}\u{2060}\u{FEFF} 'z' & \u{202E}rtl";
[ $oddUid ] = wsFolk( $where, $crm, 1, 0, $odd, 'q' );
$oddMade = wsBody( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $oddUid ], [ 'set' => $now ] );
$oddTitle = (string) wsCrm( $where, static fn( array &$a ): ?array => \Nino\Modules\Crm\Projects::get( $a, (string) $oddMade['event']['project']['project']['id'] ) )['title'];
check( 'the title the owner typed goes into the project as text: the characters of markup and of the templates stay as typed, the soft hyphen, the zero-width marks and the byte order mark are gone, and the title is one line of at most 200 characters', str_contains( $oddTitle, '<b>"Kurs"</b> [x] {{y}}' ) && preg_match( '/[\x{00AD}\x{200B}-\x{200F}\x{2060}\x{FEFF}]/u', $oddTitle ) !== 1 && mb_strlen( $oddTitle ) <= 200 && $oddTitle === trim( $oddTitle ) && preg_match( '/[\r\n]/', $oddTitle ) !== 1 );
echo "  # title of the project: ". json_encode( $oddTitle, JSON_UNESCAPED_UNICODE ). "\n";
[ $softUid ] = wsFolk( $where, $crm, 1, 0, "Holz\u{00AD}werk", 's' );
$softMade = wsBody( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $softUid ], [ 'set' => $now ] );
check( 'a title with a soft hyphen in a word makes the project of the word as it is read: "Holz" and "werk" with the hyphen between are one word, Holzwerk, in the project of the CRM', ( $softMade['made'] ?? '' ) === 'made' && str_starts_with( (string) wsCrm( $where, static fn( array &$a ): ?array => \Nino\Modules\Crm\Projects::get( $a, (string) $softMade['event']['project']['project']['id'] ) )['title'], 'Holzwerk,' ) );
$long = str_repeat( 'Lang ', 80 );
[ $longUid ] = wsFolk( $where, $crm, 1, 0, mb_substr( $long, 0, 120 ), 'l' );
$longMade = wsBody( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $longUid ], [ 'set' => $now ] );
check( 'a title of the longest length an event has (120 characters) makes a project: the title and the day are one line the CRM takes', ( $longMade['made'] ?? '' ) === 'made' && mb_strlen( (string) wsCrm( $where, static fn( array &$a ): ?array => \Nino\Modules\Crm\Projects::get( $a, (string) $longMade['event']['project']['project']['id'] ) )['title'] ) <= 200 );

echo "A project that is made twice\n";

$presses = [];

for( $round = 0; $round < 3; $round++ ) {

	[ $race, $raceRegs, $raceClients ] = wsFolk( $where, $crm, 3, 3, 'Doppelt '. $round, 'd'. $round );
	$before = wsProjects( $where );
	$ran = wsRace( [
		0 => '$a = wsRequest( $where ); wsResult( \Nino\Modules\CrmWorkshops\Projects::make( $a, $uid ) );',
		1 => '$a = wsRequest( $where ); wsResult( \Nino\Modules\CrmWorkshops\Projects::make( $a, $uid ) );',
		2 => '$a = wsRequest( $where ); wsResult( \Nino\Modules\CrmWorkshops\Projects::make( $a, $uid ) );',
	], [ 'where' => $where, 'uid' => $race ] );
	$statuses = array_map( static fn( ?array $one ): string => (string) ( $one['status'] ?? 'died' ), $ran );
	sort( $statuses );
	$named = (string) wsRows( $where, 'SELECT project FROM workshop_events WHERE uid = :uid', [ 'uid' => $race ] )[0]['project'];
	$lines = wsCrm( $where, static fn( array &$a ): array => \Nino\Modules\Crm\Logbook::find( $a, 'crm-workshops', 'project-added', [ 'ref' => $race ], 10 ) );
	$presses[] = [ implode( ',', $statuses ), wsProjects( $where ) - $before, count( $lines ), $named !== '' && $named === (string) ( $lines[0]['project'] ?? '' ) ];
}

check( 'three processes that press "make the project" for one event at the same moment make one project, in each of three rounds: one answers made, the others exists, one project is added to the CRM, one line of the logbook names it, and the event names that project', array_unique( array_map( 'json_encode', $presses ) ) === [ json_encode( [ 'exists,exists,made', 1, 1, true ] ) ] );

[ $dying, $dyingRegs, $dyingClients ] = wsFolk( $where, $crm, 2, 2, 'Abbruch', 'x' );
$before = wsProjects( $where );
$died = wsRace( [ 0 => '$a = wsRequest( $where, null, [ \Nino\Modules\CrmWorkshops\Projects::HOLD_KEY => static function(): void { exit( 9 ); } ] ); \Nino\Modules\CrmWorkshops\Projects::make( $a, $uid );' ], [ 'where' => $where, 'uid' => $dying ] );
$stray = wsCrm( $where, static fn( array &$a ): array => \Nino\Modules\Crm\Logbook::find( $a, 'crm-workshops', 'project-added', [ 'ref' => $dying ], 10 ) );
check( 'a process that stops between the project and the line that names it leaves the project and its line of the logbook and no name in the event: one project more, one line, and the event has no project', $died === [ null ] && wsProjects( $where ) === $before + 1 && count( $stray ) === 1 && wsRows( $where, 'SELECT project FROM workshop_events WHERE uid = :uid', [ 'uid' => $dying ] )[0]['project'] === null );
$card = wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => $dying ], [ 'set' => $now ] )['event']['project'];
check( '...the card shows no project, offers to make it, and reading it writes nothing: the event still has no name', $card['project'] === null && $card['can'] === true && wsRows( $where, 'SELECT project FROM workshop_events WHERE uid = :uid', [ 'uid' => $dying ] )[0]['project'] === null );
$taken = wsBody( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $dying ], [ 'set' => $now ] );
check( '...the next press takes the project over: it says adopted, no second project is made, the event names the one that was left, and the people who count are released it', $taken['made'] === 'adopted' && wsProjects( $where ) === $before + 1 && wsRows( $where, 'SELECT project FROM workshop_events WHERE uid = :uid', [ 'uid' => $dying ] )[0]['project'] === (string) $stray[0]['project'] && $taken['ran']['added'] === 2 );

$many = [];

for( $round = 0; $round < 3; $round++ ) {

	[ $pair, $pairRegs, $pairClients ] = wsFolk( $where, $crm, 2, 2, 'Paar '. $round, 'pr'. $round );
	$ran = wsRace( [
		0 => '$a = wsRequest( $where, null, [ \Nino\Modules\CrmWorkshops\Projects::HOLD_KEY => static function(): void { exit( 9 ); } ] ); \Nino\Modules\CrmWorkshops\Projects::make( $a, $uid );',
		1 => 'usleep( 150000 ); $a = wsRequest( $where ); wsResult( \Nino\Modules\CrmWorkshops\Projects::make( $a, $uid ) );',
	], [ 'where' => $where, 'uid' => $pair ] );
	$many[] = [ $ran[0], (string) ( $ran[1]['status'] ?? '' ), count( wsCrm( $where, static fn( array &$a ): array => \Nino\Modules\Crm\Logbook::find( $a, 'crm-workshops', 'project-added', [ 'ref' => $pair ], 10 ) ) ) ];
}

check( 'a process that dies in the middle and one that presses a moment later, three rounds: the second answers made or adopted, never a second project - one line of the logbook for the event each time', array_unique( array_map( static fn( array $r ): string => json_encode( $r[2] ), $many ) ) === [ '1' ] && count( array_filter( array_column( $many, 1 ), static fn( string $status ): bool => in_array( $status, [ 'made', 'adopted' ], true ) ) ) === 3 );

$guard = wsMake( $where, $crm, [ 'title' => 'Sperre', 'price_cents' => 0 ] );
$busy = wsRace( [
	0 => '$a = wsRequest( $where ); wsResult( \Nino\Modules\CrmWorkshops\Locks::held( $a, "event", $uid, static function(): array { usleep( 900000 ); return [ "status" => "held" ]; } ) );',
	1 => 'usleep( 250000 ); $a = wsRequest( $where, null, [ \Nino\Modules\CrmWorkshops\Locks::LIMIT_KEY => 0.1 ] ); wsResult( \Nino\Modules\CrmWorkshops\Projects::make( $a, $uid ) );',
], [ 'where' => $where, 'uid' => $guard ] );
check( 'a press that finds the event locked by another process for longer than its limit answers busy and makes nothing: no project, no name', ( $busy[1]['status'] ?? '' ) === 'busy' && wsRows( $where, 'SELECT project FROM workshop_events WHERE uid = :uid', [ 'uid' => $guard ] )[0]['project'] === null );
$endpoint = wsRace( [
	0 => '$a = wsRequest( $where ); wsResult( \Nino\Modules\CrmWorkshops\Locks::held( $a, "event", $uid, static function(): array { usleep( 900000 ); return [ "status" => "held" ]; } ) );',
	1 => 'usleep( 250000 ); wsResult( [ wsAnswer( $where, $crm, "crm-workshops/project-make", [ "uid" => $uid ], [ "set" => [ \Nino\Modules\CrmWorkshops\Locks::LIMIT_KEY => 0.1 ] ] ), wsAnswer( $where, $crm, "crm-workshops/project-match", [ "uid" => $uid ], [ "set" => [ \Nino\Modules\CrmWorkshops\Locks::LIMIT_KEY => 0.1 ] ] ) ] );',
], [ 'where' => $where, 'uid' => $guard, 'crm' => $crm ] );
check( 'the answer of the endpoint for a lock that was not had is the 409 crm_workshops_busy, for the making and for the match', ( $endpoint[1] ?? [] ) === [ '409 crm_workshops_busy', '409 crm_workshops_busy' ] );

echo "A project the CRM does not show\n";

[ $lost, $lostRegs, $lostClients ] = wsFolk( $where, $crm, 2, 2, 'Verloren', 'v' );
$lostMade = wsBody( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $lost ], [ 'set' => $now ] );
$lostId = (string) $lostMade['event']['project']['project']['id'];
wsCrm( $where, static fn( array &$a ) => \Nino\Modules\Crm\Projects::remove( $a, $lostId ) );
$card = wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => $lost ], [ 'set' => $now ] )['event']['project'];
check( 'a project that was deleted in the CRM is shown as none, with the sentence that it is lost, the press offered - and reading wrote nothing: the event still holds the id', $card['project'] === null && $card['lost'] === true && $card['can'] === true && wsRows( $where, 'SELECT project FROM workshop_events WHERE uid = :uid', [ 'uid' => $lost ] )[0]['project'] === $lostId && wsAnswer( $where, $crm, 'crm-workshops/project-match', [ 'uid' => $lost ] ) === '409 crm_workshops_project_none' && wsRows( $where, 'SELECT project FROM workshop_events WHERE uid = :uid', [ 'uid' => $lost ] )[0]['project'] === $lostId );
$remade = wsBody( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $lost ], [ 'set' => $now ] );
check( '...the press forgets the id where the lock is held and makes a new project: made, a different id, one line of the logbook for each, and both releases are made anew', $remade['made'] === 'made' && $remade['event']['project']['project']['id'] !== $lostId && $remade['ran']['added'] === 2 );

[ $numbers, $numbersRegs, $numbersClients ] = wsFolk( $where, $crm, 1, 1, 'Nummer', 'n' );
$numbersMade = wsBody( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $numbers ], [ 'set' => $now ] );
$numberId = (string) $numbersMade['event']['project']['project']['id'];
wsCrm( $where, static fn( array &$a ) => \Nino\Modules\Crm\Projects::remove( $a, $numberId ) );
$other2 = wsCrm( $where, static fn( array &$a ) => \Nino\Modules\Crm\Projects::add( $a, (int) $host['id'], [ 'title' => 'Fremdes Projekt' ], [ 'source' => 'manual-source', 'text' => 'made by hand', 'ref' => 'x' ] ) );
wsExec( $where, 'UPDATE workshop_events SET project = :project WHERE uid = :uid', [ 'project' => $other2['project']['id'], 'uid' => $numbers ] );
$card = wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => $numbers ], [ 'set' => $now ] )['event']['project'];
check( 'a project that another source made and the event names is not the event\'s: the card shows none (the proof is the line of the logbook of this package), offers to make one, and the match touches no release', is_array( $other2 ) === true && $card['project'] === null && $card['lost'] === true && $card['can'] === true && wsAnswer( $where, $crm, 'crm-workshops/project-match', [ 'uid' => $numbers ] ) === '409 crm_workshops_project_none' );
$before = wsProjects( $where );
$fresh = wsBody( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $numbers ], [ 'set' => $now ] );
check( '...the press forgets the name and makes the project of the event, and leaves the other project as it is: made, one project more, the other one still there with its client', ( $fresh['made'] ?? '' ) === 'made' && wsProjects( $where ) === $before + 1 && $fresh['event']['project']['project']['id'] !== $other2['project']['id'] && wsCrm( $where, static fn( array &$a ): bool => \Nino\Modules\Crm\Projects::exists( $a, (string) $other2['project']['id'] ) ) === true );

echo "The client of the projects\n";

$bystander = wsHost( $where, $admin, 'Zuschauer' );
[ $status, $body ] = wsPost( $where, $admin, 'crm-clients/delete', [ 'id' => (string) $host['id'], 'confirm' => $host['number'] ] );
check( 'the client the projects lie with is not deleted while the setting names it: the 409 crm_workshops_project_client, the client, its projects and the row of the setting are all there', $status === 409 && ( $body['code'] ?? '' ) === 'crm_workshops_project_client' && wsRows( $where, 'SELECT COUNT(*) AS n FROM clients WHERE id = :id', [ 'id' => $host['id'] ] )[0]['n'] == 1 && wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_host' )[0]['n'] == 1 );
$preview = wsBody( $where, $admin, 'crm-clients/delete-preview', [ 'id' => (string) $host['id'] ] )['preview'] ?? [];
check( '...the preview of the deletion lists the hold under the key of the package, and a client that is none of the host has none', ( $preview['counts'][\Nino\Modules\CrmWorkshops\Erasure::HOST] ?? 0 ) === 1 && ( wsBody( $where, $admin, 'crm-clients/delete-preview', [ 'id' => (string) $bystander['id'] ] )['preview']['counts'][\Nino\Modules\CrmWorkshops\Erasure::HOST] ?? 1 ) === 0 );
[ $status ] = wsPost( $where, $admin, 'crm-clients/delete', [ 'id' => (string) $bystander['id'], 'confirm' => $bystander['number'] ] );
check( 'a client that is none of the host is deleted as before: 200', $status === 200 && wsRows( $where, 'SELECT COUNT(*) AS n FROM clients WHERE id = :id', [ 'id' => $bystander['id'] ] )[0]['n'] == 0 );

$emptied = wsBody( $where, $crm, 'crm-workshops/settings-save', [ 'client' => '' ] );
check( 'the owner sets no client: the row is gone, the cards of the events with no project offer none and say that no client is set, and a press of "make" is the 409 crm_workshops_project_off', $emptied['client'] === '' && wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_host' )[0]['n'] == 0 && wsAnswer( $where, $crm, 'crm-workshops/project-make', [ 'uid' => wsMake( $where, $crm, [ 'title' => 'Ohne Kunde' ] ) ] ) === '409 crm_workshops_project_off' );
$withProject = wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => $uid ], [ 'set' => $now ] )['event']['project'];
check( 'an event that has a project keeps its card where no client is set: the project, its people and the match stay - and the card says the setting is none, and offers no second project', $withProject['project'] !== null && $withProject['setting']['client'] === '' && $withProject['can'] === false && wsAnswer( $where, $crm, 'crm-workshops/project-match', [ 'uid' => $uid ], [ 'set' => $now ] ) === '200 -' );
check( 'an event with no project and no client set has no project card: no key project in its answer', array_key_exists( 'project', wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => wsMake( $where, $crm, [ 'title' => 'Ohne Karte' ] ) ] )['event'] ) === false );

[ $status, $body ] = wsPost( $where, $admin, 'crm-clients/delete', [ 'id' => (string) $host['id'], 'confirm' => $host['number'] ] );
$withGone = wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => $uid ], [ 'set' => $now ] )['event']['project'];
check( 'where no client is set the host client is deleted with its projects: 200, and the event whose project went with it shows none and offers to make a new one only where a client is set once more', $status === 200 && $withGone['project'] === null && $withGone['lost'] === true && $withGone['can'] === false );

$host2 = wsHost( $where, $admin, 'Zweiter' );
wsBody( $where, $crm, 'crm-workshops/settings-save', [ 'client' => $host2['number'] ] );
$goneRace = [];

for( $round = 1; $round <= 8; $round++ ) {

	[ $race, $raceRegs, $raceClients ] = wsFolk( $where, $crm, 1, 1, 'Lauf '. $round, 'g'. $round );
	$results = wsRace( [
		0 => '$a = wsRequest( $where ); wsResult( \Nino\Modules\CrmWorkshops\Projects::make( $a, $uid ) );',
		1 => '$a = wsRequest( $where, $admin ); $r = \Nino\Modules\Crm\Clients::delete( $a, (int) $client ); wsResult( [ is_array( $r ) ? "deleted" : $r ] );',
	], [ 'where' => $where, 'admin' => $admin, 'uid' => $race, 'client' => $raceClients[0] ] );
	$named = wsRows( $where, 'SELECT project FROM workshop_events WHERE uid = :uid', [ 'uid' => $race ] )[0]['project'];
	$line = count( wsCrm( $where, static fn( array &$a ): array => \Nino\Modules\Crm\Logbook::find( $a, 'crm-workshops', 'project-added', [ 'ref' => $race ], 10 ) ) );
	$goneRace[] = [ ( $results[0] ?? null ) !== null && ( $results[1] ?? null ) !== null, ( $named === null ) === ( $line === 0 ) || $line === 1, wsRows( $where, 'SELECT COUNT(*) AS n FROM project_shares ps WHERE NOT EXISTS ( SELECT 1 FROM clients c WHERE c.id = ps.client_id )' )[0]['n'] == 0 ];
}

check( 'the press and the deletion of the client of the person at the same moment, eight rounds: both processes end with an answer, the event names a project only where its line is in the logbook, and no release is left for a client that is gone', array_unique( array_map( 'json_encode', array_column( $goneRace, 0 ) ) ) === [ 'true' ] && array_unique( array_map( 'json_encode', array_column( $goneRace, 1 ) ) ) === [ 'true' ] && array_unique( array_map( 'json_encode', array_column( $goneRace, 2 ) ) ) === [ 'true' ] );

$matchRace = [];

for( $round = 1; $round <= 6; $round++ ) {

	[ $race, $raceRegs, $raceClients ] = wsFolk( $where, $crm, 2, 2, 'Abgleich '. $round, 'm'. $round );
	wsBody( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $race ], [ 'set' => $now ] );
	$extra = wsClient( $where, $admin, 'extra'. $round. '-'. substr( $race, 0, 4 ). '@example.org' );
	wsBody( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $race, 'email' => 'extra'. $round. '-'. substr( $race, 0, 4 ). '@example.org', 'name' => 'Extra', 'mail' => false ], [ 'set' => $now ] );
	$results = wsRace( [
		0 => '$a = wsRequest( $where ); wsResult( \Nino\Modules\CrmWorkshops\Projects::match( $a, $uid ) );',
		1 => '$a = wsRequest( $where, $admin ); $r = \Nino\Modules\Crm\Clients::delete( $a, (int) $client ); wsResult( [ is_array( $r ) ? "deleted" : $r ] );',
	], [ 'where' => $where, 'admin' => $admin, 'uid' => $race, 'client' => (int) $extra['id'] ] );
	$project = (string) wsRows( $where, 'SELECT project FROM workshop_events WHERE uid = :uid', [ 'uid' => $race ] )[0]['project'];
	$holders = wsHolders( $where, $project );
	$matchRace[] = [ ( $results[0] ?? null ) !== null && ( $results[1] ?? null ) !== null, array_diff( array_keys( $holders ), array_map( 'intval', array_column( wsRows( $where, 'SELECT id FROM clients' ), 'id' ) ) ) === [] && isset( $holders[$raceClients[0]], $holders[$raceClients[1]] ) ];
}

check( 'the match and the deletion of a client who counts at the same moment, six rounds: both end with an answer, the two people who stay hold the release, and no release is left for a client that is gone', array_unique( array_map( 'json_encode', array_column( $matchRace, 0 ) ) ) === [ 'true' ] && array_unique( array_map( 'json_encode', array_column( $matchRace, 1 ) ) ) === [ 'true' ] );

echo "The test phase\n";

[ $wipeEvent, $wipeRegs, $wipeClients ] = wsFolk( $where, $crm, 2, 2, 'Testphase', 'w' );
$wipeMade = wsBody( $where, $crm, 'crm-workshops/project-make', [ 'uid' => $wipeEvent ], [ 'set' => $now ] );
$aWipe = wsRequest( $where );
$wipeWord = \Nino\Modules\Crm\Wipe::word( $aWipe );
\Nino\Modules\Crm\Db::close( $aWipe );
[ $status ] = wsPost( $where, $admin, 'crm/wipe', [ 'confirm' => $wipeWord ] );
check( 'the test phase is the 200 with a project made: no client, no project, no release, no host row and no name in an event is left', $status === 200 && wsRows( $where, 'SELECT COUNT(*) AS n FROM clients' )[0]['n'] == 0 && wsProjects( $where ) === 0 && wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_host' )[0]['n'] == 0 && wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_events WHERE project IS NOT NULL' )[0]['n'] == 0 && wsRows( $where, 'SELECT COUNT(*) AS n FROM project_shares' )[0]['n'] == 0 );
check( '...the events are the owner\'s and stay, and the cards of them offer no project where no client is set: no key project', wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_events' )[0]['n'] > 0 && array_key_exists( 'project', wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => $wipeEvent ] )['event'] ) === false );

$hostAfter = wsHost( $where, $admin, 'Danach' );
wsBody( $where, $crm, 'crm-workshops/settings-save', [ 'client' => $hostAfter['number'] ] );
$wipes = [];

for( $round = 1; $round <= 3; $round++ ) {

	[ $race, $raceRegs, $raceClients ] = wsFolk( $where, $crm, 2, 2, 'Wipe '. $round, 'x'. $round );
	$aWipe = wsRequest( $where );
	$word = \Nino\Modules\Crm\Wipe::word( $aWipe );
	\Nino\Modules\Crm\Db::close( $aWipe );
	$results = wsRace( [
		0 => '$a = wsRequest( $where ); wsResult( \Nino\Modules\CrmWorkshops\Projects::make( $a, $uid ) );',
		1 => 'wsResult( [ wsPost( $where, $admin, "crm/wipe", [ "confirm" => $word ] )[0] ] );',
	], [ 'where' => $where, 'admin' => $admin, 'uid' => $race, 'word' => $word ] );
	$wipes[] = [ $results[1][0] ?? 0, [ wsProjects( $where ), (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM clients' )[0]['n'], (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_host' )[0]['n'], (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_events WHERE project IS NOT NULL' )[0]['n'] ], $results[0] !== null ];

	$hostAfter = wsHost( $where, $admin, 'Danach '. $round );
	wsBody( $where, $crm, 'crm-workshops/settings-save', [ 'client' => $hostAfter['number'] ] );
}

check( 'the press and the test phase at the same moment, three rounds: the wipe is the 200, the press ends with an answer, and nothing of the project is left - no project, no client, no host row, no name in an event', array_unique( array_column( $wipes, 0 ) ) === [ 200 ] && array_unique( array_map( 'json_encode', array_column( $wipes, 1 ) ) ) === [ '[0,0,0,0]' ] && array_unique( array_column( $wipes, 2 ) ) === [ true ] );

echo "The client that is switched off, the copy of an event\n";

[ $whereI, $sessionsI ] = wsWorld( 'inactive' );
$adminI = $sessionsI['admin@example.org'];
$crmI = $sessionsI['crm@example.org'];
$hostI = wsHost( $whereI, $adminI, 'Spaeter aus' );
wsBody( $whereI, $crmI, 'crm-workshops/settings-save', [ 'client' => $hostI['number'] ] );
[ $eventI ] = wsFolk( $whereI, $crmI, 1, 1, 'Ausgeschaltet', 'i' );
wsCrm( $whereI, static fn( array &$a ) => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE clients SET active = 0 WHERE id = :id', [ 'id' => $hostI['id'] ] ) );
$cardI = wsBody( $whereI, $crmI, 'crm-workshops/get', [ 'uid' => $eventI ] )['event']['project'];
check( 'a host that was switched off after it was set: the card says it is not active and offers no press, the press is the 409 crm_workshops_project_inactive, and the setting says the same', $cardI['setting']['active'] === false && $cardI['can'] === false && wsAnswer( $whereI, $crmI, 'crm-workshops/project-make', [ 'uid' => $eventI ] ) === '409 crm_workshops_project_inactive' && wsBody( $whereI, $crmI, 'crm-workshops/settings' )['active'] === false && wsProjects( $whereI ) === 0 );
wsCrm( $whereI, static fn( array &$a ) => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE clients SET active = 1 WHERE id = :id', [ 'id' => $hostI['id'] ] ) );
$madeI = wsBody( $whereI, $crmI, 'crm-workshops/project-make', [ 'uid' => $eventI ] );
$copy = wsBody( $whereI, $crmI, 'crm-workshops/duplicate', [ 'uid' => $eventI ] );
check( 'the copy of an event that has a project has none: the copy names no project, and the project of the original is still its own - one project in the CRM', ( $madeI['made'] ?? '' ) === 'made' && array_key_exists( 'project', $copy['event']['project'] ?? [] ) === true && $copy['event']['project']['project'] === null && wsRows( $whereI, 'SELECT COUNT(*) AS n FROM workshop_events WHERE project IS NOT NULL' )[0]['n'] == 1 && wsProjects( $whereI ) === 1 );
wsCrm( $whereI, static fn( array &$a ) => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE clients SET active = 0 WHERE id = :id', [ 'id' => $hostI['id'] ] ) );
[ $secondI ] = wsFolk( $whereI, $crmI, 1, 1, 'Noch eins', 'j' );
check( 'a project of a host that is switched off is kept: the card shows it, the match works on it, and the press of "make" for another event is the 409 crm_workshops_project_inactive', wsAnswer( $whereI, $crmI, 'crm-workshops/project-match', [ 'uid' => $eventI ] ) === '200 -' && wsAnswer( $whereI, $crmI, 'crm-workshops/project-make', [ 'uid' => $secondI ] ) === '409 crm_workshops_project_inactive' );

echo "Files and the portal\n";

[ $whereF, $sessionsF ] = wsWorld( 'files', [ 'members', 'files', 'crm', 'crm-files', 'crm-portal', 'crm-workshops' ] );
$adminF = $sessionsF['admin@example.org'];
$crmF = $sessionsF['crm@example.org'];
$hostF = wsHost( $whereF, $adminF, 'Mit Dateien' );
wsBody( $whereF, $crmF, 'crm-workshops/settings-save', [ 'client' => $hostF['number'] ] );
[ $eventF, $regsF, $clientsF ] = wsFolk( $whereF, $crmF, 2, 2, 'Mit Ordner', 'f' );
check( 'with Files on an account that has the permission of the CRM and none of Files cannot make the folder: the 403 crm_workshops_project_files, no project, no name, and no release', wsAnswer( $whereF, $crmF, 'crm-workshops/project-make', [ 'uid' => $eventF ] ) === '403 crm_workshops_project_files' && wsProjects( $whereF ) === 0 && wsRows( $whereF, 'SELECT project FROM workshop_events WHERE uid = :uid', [ 'uid' => $eventF ] )[0]['project'] === null );
$madeF = wsBody( $whereF, $adminF, 'crm-workshops/project-make', [ 'uid' => $eventF ] );
$idF = (string) ( $madeF['event']['project']['project']['id'] ?? '' );
check( 'with Files on the project has its folder, and the card says so: the folder is made, the people reach it, and the card has no word of a folder that is missing', $idF !== '' && wsCrm( $whereF, static fn( array &$a ): string => \Nino\Modules\CrmFiles\Folders::of( $a, $idF ) ) !== '' && $madeF['event']['project']['project']['files'] === true && $madeF['event']['project']['files_on'] === true );
check( '...with the portal on the people have no account yet: the card counts them without a way into the portal, and the releases are made all the same', $madeF['event']['project']['no_account'] === 2 && $madeF['event']['project']['shares'] === 2 && $madeF['ran']['added'] === 2 );
check( 'the answers of the surface carry no key of a word that is missing: every code the project answers has a word in both languages', ( static function(): bool {
	$codes = [ 'exists', 'off', 'state', 'gone', 'inactive', 'files', 'refused', 'type', 'write', 'none', 'client' ];
	$missing = 0;

	foreach( [ 'en_US', 'de_DE' ] as $language ) {
		$words = require dirname( __DIR__ ). '/Surface/text/'. $language. '.php';

		foreach( $codes as $code )
			$missing += isset( $words['error.crm_workshops_project_'. $code] ) === true ? 0 : 1;

		foreach( [ 'pick', 'client', 'inactive' ] as $code )
			$missing += isset( $words['error.crm_workshops_settings_'. $code] ) === true ? 0 : 1;
	}

	return $missing === 0;
} )() );

[ $whereO, $sessionsO ] = wsWorld( 'nofiles', [ 'crm', 'crm-workshops' ] );
$crmO = $sessionsO['crm@example.org'];
$hostO = wsHost( $whereO, $sessionsO['admin@example.org'], 'Ohne Dateien' );
wsBody( $whereO, $crmO, 'crm-workshops/settings-save', [ 'client' => $hostO['number'] ] );
[ $eventO ] = wsFolk( $whereO, $crmO, 2, 2, 'Ohne Ordner', 'o' );
$cardO = wsBody( $whereO, $crmO, 'crm-workshops/get', [ 'uid' => $eventO ] )['event']['project'];
$madeO = wsBody( $whereO, $crmO, 'crm-workshops/project-make', [ 'uid' => $eventO ] );
check( 'without Files and without the portal the project is made all the same: no folder (the card says Files is off before the press and the project has no folder after it), the releases are made, no account is counted, no warning of php', $cardO['files_on'] === false && $madeO['made'] === 'made' && $madeO['event']['project']['project']['files'] === false && $madeO['event']['project']['files_on'] === false && $madeO['event']['project']['no_account'] === 0 && $madeO['ran']['added'] === 2 && ninoWarnings() === [] );
$plainO = wsBody( $whereO, $crmO, 'crm-workshops/project-match', [ 'uid' => $eventO ] );
check( '...the match of such a project changes nothing and answers the 200', $plainO['ran']['added'] === 0 && $plainO['ran']['removed'] === 0 );

[ $refusedEvent ] = wsFolk( $whereO, $crmO, 1, 1, 'Abgelehnt', 'z' );
$refusing = static function( array &$a ): void {
	\Nino\Callbacks::registerCallback( $a, '/crm/project/added', static function( array &$a, mixed &$told ): void { $told['refusal'] = [ 'status' => 403, 'message' => 'no folder', 'code' => 'a_listener_says_no', 'params' => [], 'field' => '' ]; } );
};
$projectsBefore = wsProjects( $whereO );
check( 'a listener of the CRM that refuses the new project takes it back: the 409 crm_workshops_project_refused, no project, no name, no line of the logbook and no release', wsAnswer( $whereO, $crmO, 'crm-workshops/project-make', [ 'uid' => $refusedEvent ], [ 'hook' => $refusing ] ) === '409 crm_workshops_project_refused' && wsProjects( $whereO ) === $projectsBefore && wsRows( $whereO, 'SELECT project FROM workshop_events WHERE uid = :uid', [ 'uid' => $refusedEvent ] )[0]['project'] === null && count( wsCrm( $whereO, static fn( array &$a ): array => \Nino\Modules\Crm\Logbook::find( $a, 'crm-workshops', 'project-added', [ 'ref' => $refusedEvent ], 10 ) ) ) === 0 );
check( '...and the press without the listener makes it: made', ( wsBody( $whereO, $crmO, 'crm-workshops/project-make', [ 'uid' => $refusedEvent ] )['made'] ?? '' ) === 'made' );

ninoWarnings();

foreach( $GLOBALS['wsSandboxes'] as $dir )
	wsRemove( $dir );

wsRemove( $features );
$a = wsRequest( $where );
ninoDone( $a );

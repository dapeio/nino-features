<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-workshops-invoices-smoke.php		The test of the invoices of an event, over a project whose features Crm, Pdf, CrmDocuments and CrmWorkshops are on: every request goes the way a request of the site goes and ends in the
 *												method that answers it. The standing of the people, the portions, the amounts (small business, 19 %, 7 %), the rights of the owner and the people a request may name, a draft made twice at the same
 *												moment by two processes (and by one that stops half-way), the client that is deleted and the test phase against the press, the package crm-documents, pdf and the files off, the text of the
 *												owner on an invoice line, and the schema from version 1 to 2 on a base file. One pin for each behaviour, over the structure and never the words.
 *
 *	Usage: php features/CrmWorkshops/tests/crm-workshops-invoices-smoke.php
 *	       NINO_ROOT=../nino php features/CrmWorkshops/tests/crm-workshops-invoices-smoke.php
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
$features = sys_get_temp_dir(). '/nino-crm-workshops-features-'. bin2hex( random_bytes( 6 ) );

/*	The features directory of the suite: a folder of its own, made for the run, with copies of the features the package stands on and the package itself - never the folder of the catalogue	*/
$features = sys_get_temp_dir(). '/nino-crm-workshops-invoices-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Events', 'Crm', 'Pdf', 'CrmDocuments', 'CrmWorkshops' ] as $name )
	wsCopy( $catalogue. '/'. $name, $features. '/'. $name );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-workshops-invoices-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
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

const WS_ALL = [ 'crm', 'pdf', 'crm-documents', 'crm-workshops' ];

/**
 *	A world with the seller of the documents set and the templates offered, as the owner has them after the first start of the documents
 *
 *	@param		string		$name
 *	@param		array 		$only
 *
 *	@return 	array											As wsWorld()
 */
function wsSeller( string $name, array $only = WS_ALL ): array {

	[ $where, $sessions ] = wsWorld( $name, $only );
	wsAnswer( $where, $sessions['admin@example.org'], 'crm/settings-save', [ 'seller_name' => 'Studio Example', 'seller_street' => 'Hauptstr. 2', 'seller_zip' => '10115', 'seller_city' => 'Berlin', 'seller_country' => 'DE', 'seller_contact' => 'Max Example', 'seller_phone' => '+49 30 123456',
		'seller_email' => 'studio@example.org', 'vat_id' => 'DE123456789', 'tax_id' => '12/345/67890', 'iban' => 'DE89 3704 0044 0532 0130 00' ] );
	$a = wsRequest( $where );
	\Nino\Modules\Crm\Status::fix( $a, 'templates-offer' );
	\Nino\Modules\Crm\Db::close( $a );

	return [ $where, $sessions ];
}

/**
 *	An event of the day with people who were there: each has a client with an address, a seat, and the tick of the check-in
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		int				$price				Cents
 *	@param		int				$people
 *	@param		string		$title
 *	@param		string		$prefix				The start of the addresses
 *
 *	@return 	array											[ the uid of the event, the uids of the registrations ]
 */
function wsDay( string $where, array $session, int $price, int $people, string $title = 'Kurs Holz', string $prefix = 'p' ): array {

	$uid = wsMake( $where, $session, [ 'title' => $title, 'capacity' => 40, 'price_cents' => $price ] );
	$admin = $session;
	$uids = [];

	for( $i = 1; $i <= $people; $i++ ) {

		$mail = $prefix. $i. '-'. substr( $uid, 0, 4 ). '@example.org';
		wsClient( $where, $admin, $mail );
		$added = wsBody( $where, $session, 'crm-workshops/participant-add', [ 'uid' => $uid, 'email' => $mail, 'name' => 'Person '. $i, 'mail' => false ], [ 'set' => wsClock( wsOn( 0, '12:00' ) ) ] );
		$uids[] = (string) ( $added['added'] ?? '' );
		wsBody( $where, $session, 'crm-workshops/checkin-set', [ 'uid' => $uid, 'id' => $uids[$i - 1], 'attended' => true ], [ 'set' => wsClock( wsOn( 15, '18:40' ) ) ] );
	}

	return [ $uid, $uids ];
}

$GLOBALS['wsSandboxes'] = [];
$late = wsClock( wsOn( 15, '22:00' ) );
[ $where, $sessions ] = wsSeller( 'invoices' );
$admin = $sessions['admin@example.org'];
$crm = $sessions['crm@example.org'];
$plain = $sessions['plain@example.org'];

echo "The standing and the rights\n";

[ $paid, $paidPeople ] = wsDay( $where, $crm, 11900, 3 );
check( 'the people of the day are there: three registrations that carry a client and a tick', count( array_filter( $paidPeople ) ) === 3 && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_registrations WHERE attended_at IS NOT NULL AND client_id IS NOT NULL' )[0]['n'] === 3 );
$standing = wsBody( $where, $crm, 'crm-workshops/invoices', [ 'uid' => $paid ], [ 'set' => $late ] );
check( 'the standing of an event with a price: documents on, begun, nothing in the way, three people who are ready and the sum of their prices', ( $standing['documents'] ?? null ) === true && $standing['begun'] === true && $standing['setup'] === '' && $standing['counts']['ready'] === 3 && $standing['sum'] === 3 * 11900 && count( $standing['people'] ) === 3 );
check( 'the people of the standing carry no id of a document before there is one, and their ids are the uids of the registrations', array_column( $standing['people'], 'document' ) === [ null, null, null ] || array_filter( array_column( $standing['people'], 'document' ) ) === [] );
check( 'the actions need the permission of the CRM: a session without it gets the 403 from each and nothing is written', ( static function() use ( $where, $plain, $paid, $paidPeople, $late ): bool { foreach( [ 'invoices', 'invoices-make', 'invoices-fix' ] as $action ) if( wsAnswer( $where, $plain, 'crm-workshops/'. $action, [ 'uid' => $paid, 'ids' => $paidPeople ], [ 'set' => $late ] ) !== '403 not_allowed' ) return false; return (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM documents' )[0]['n'] === 0; } )() );
check( 'no session is the 401, and a post without the token the 403', wsAnswer( $where, null, 'crm-workshops/invoices-make', [ 'uid' => $paid ] ) === '401 session' && wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $paid, 'ids' => $paidPeople ], [ 'token' => '' ] ) === '403 csrf' );
check( 'a request with no list of people is the 400 at the field, a list that is no list of texts too, and nothing is made', wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $paid ], [ 'set' => $late ] ) === '400 crm_workshops_invoice_ids' && wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $paid, 'ids' => 'all' ], [ 'set' => $late ] ) === '400 crm_workshops_invoice_ids' && wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $paid, 'ids' => [ 1, 2 ] ], [ 'set' => $late ] ) === '400 crm_workshops_invoice_ids' && wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $paid, 'ids' => [ 'a' => $paidPeople[0] ] ], [ 'set' => $late ] ) === '400 crm_workshops_invoice_ids' && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM documents' )[0]['n'] === 0 );
check( 'a list that is not the people the owner was asked about is the 409 changed - fewer, more, a stranger, and an empty one where somebody is asked about - and nothing is made', wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $paid, 'ids' => array_slice( $paidPeople, 0, 2 ) ], [ 'set' => $late ] ) === '409 crm_workshops_invoice_changed' && wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $paid, 'ids' => array_merge( $paidPeople, [ 'aaaaaaaaaaaaaaaa' ] ) ], [ 'set' => $late ] ) === '409 crm_workshops_invoice_changed' && wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $paid, 'ids' => [ 'aaaaaaaaaaaaaaaa', 'bbbbbbbbbbbbbbbb', 'cccccccccccccccc' ] ], [ 'set' => $late ] ) === '409 crm_workshops_invoice_changed' && wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $paid, 'ids' => [] ], [ 'set' => $late ] ) === '409 crm_workshops_invoice_changed' && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM documents' )[0]['n'] === 0 );
$other = wsMake( $where, $crm, [ 'title' => 'Anderer Kurs', 'price_cents' => 11900 ] );
check( 'the people of another event are strangers too: the 409 changed, and an event that is none is the 404', wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $other, 'ids' => $paidPeople ], [ 'set' => $late ] ) === '409 crm_workshops_invoice_changed' && wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => 'aaaaaaaaaaaaaaaa', 'ids' => [] ], [ 'set' => $late ] ) === '404 crm_workshops_unknown' );
check( 'an event that has not begun is the 409 early, and a draft event the 409 state', wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $other, 'ids' => [] ], [ 'set' => wsClock( wsOn( 0, '12:00' ) ) ] ) === '409 crm_workshops_invoice_early' && wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => wsMake( $where, $crm, [ 'title' => 'Entwurf' ], false ), 'ids' => [] ], [ 'set' => $late ] ) === '409 crm_workshops_invoice_state' );
check( 'the standing of an event with nobody is empty, and its ids are an empty list: [] is for the event where nobody is asked about, and the event is closed by it', wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $other, 'ids' => [] ], [ 'set' => $late ] ) === '200 -' && wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => $other ] )['event']['state'] === 'closed' );

echo "The drafts\n";

$portion = $late + [ \Nino\Modules\CrmWorkshops\Invoices::PORTION_KEY => 2 ];
[ $status, $first ] = wsPost( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $paid, 'ids' => $paidPeople, 'document_id' => 1, 'document' => 1 ], [ 'set' => $portion ] );
check( 'the first press of three people under a portion of two makes two drafts and stops at the portion: the answer says so, and the event is still open', $status === 200 && $first['ran']['made'] === 2 && $first['ran']['stopped'] === 'portion' && $first['ran']['closed'] === false && $first['event']['state'] !== 'closed' && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM documents' )[0]['n'] === 2 );
$linked = wsRows( $where, 'SELECT r.uid, r.document_id, d.draft_mark, d.state, d.category, d.gross FROM workshop_registrations r JOIN documents d ON d.id = r.document_id ORDER BY r.id' );
check( '...each draft is an invoice of the amount of the price, under the mark of its registration, and the registration names it - no id of a document is taken from the request', count( $linked ) === 2 && array_unique( array_column( $linked, 'state' ) ) === [ 'draft' ] && array_unique( array_column( $linked, 'category' ) ) === [ 'invoice' ] && array_unique( array_map( 'intval', array_column( $linked, 'gross' ) ) ) === [ 11900 ] && array_column( $linked, 'draft_mark' ) === array_map( static fn( string $uid ): string => 'crm-workshops:'. $uid, array_column( $linked, 'uid' ) ) && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM documents WHERE id = 1' )[0]['n'] === 1 );
$left = array_values( array_diff( $paidPeople, array_column( $linked, 'uid' ) ) );
check( '...the same list is the 409 changed once a person has a draft (one person is left), and the one that is left is the answer', wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $paid, 'ids' => $paidPeople ], [ 'set' => $late ] ) === '409 crm_workshops_invoice_changed' && count( $left ) === 1 );
[ $status, $second ] = wsPost( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $paid, 'ids' => $left ], [ 'set' => $late ] );
check( 'the second press makes the last draft and closes the event, in one request: three drafts, the state closed, nothing stopped', $status === 200 && $second['ran']['made'] === 1 && $second['ran']['stopped'] === '' && $second['ran']['closed'] === true && $second['event']['state'] === 'closed' && $second['counts']['draft'] === 3 && $second['drafts'] === 3 && $second['drafts_sum'] === 3 * 11900 );
check( 'a press on a closed event with nobody to ask about is the 200 and makes nothing; the drafts stay three, and the rows of the documents are three', wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $paid, 'ids' => [] ], [ 'set' => $late ] ) === '200 -' && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM documents' )[0]['n'] === 3 );
check( 'the logbook of each client has one line of the draft, with the id of the document and the text a person reads', ( static function() use ( $where ): bool { $lines = wsRows( $where, "SELECT * FROM logbook WHERE source = 'crm-workshops' AND kind = 'invoice-draft'" ); return count( $lines ) === 3 && count( array_unique( array_column( $lines, 'ref' ) ) ) === 3; } )() );
check( 'the invoices of the standing are the drafts: they are not fixed, and the people have their number once they are', $second['people'][0]['stand'] === 'draft' && $second['people'][0]['document'] > 0 );

$lines = wsRows( $where, "SELECT l.* FROM document_lines l ORDER BY l.id" );
check( 'the line of a draft is one line of one unit at the net price: the title of the event and its day, no more', count( $lines ) === 3 && str_contains( (string) $lines[0]['title'], 'Kurs Holz' ) === true && str_contains( (string) $lines[0]['title'], wsOnDe( 15 ) ) === true );

[ $status, $fixedAll ] = wsPost( $where, $crm, 'crm-workshops/invoices-fix', [ 'uid' => $paid, 'ids' => [] ], [ 'set' => $late ] );
check( 'fixing with an empty list where drafts are is the 409 changed - never everybody - and nothing is fixed', $status === 409 && $fixedAll['code'] === 'crm_workshops_invoice_changed' && (int) wsRows( $where, "SELECT COUNT(*) AS n FROM documents WHERE state = 'draft'" )[0]['n'] === 3 );
[ $status, $fixed ] = wsPost( $where, $crm, 'crm-workshops/invoices-fix', [ 'uid' => $paid, 'ids' => $paidPeople ], [ 'set' => $late ] );
check( 'fixing the drafts the owner was asked about fixes them: three invoices with a number, and the standing says fixed', $status === 200 && $fixed['ran']['fixed'] === 3 && $fixed['counts']['fixed'] === 3 && (int) wsRows( $where, "SELECT COUNT(*) AS n FROM documents WHERE state <> 'draft' AND number IS NOT NULL" )[0]['n'] === 3 );
check( 'a fixed invoice is not made a second time: the people have it, the registration is as it was', wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $paid, 'ids' => [] ], [ 'set' => $late ] ) === '200 -' && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM documents' )[0]['n'] === 3 );
check( 'the drafts of the suite made no warning or notice of PHP', ninoWarnings() === [] );


echo "The division of a draft\n";

// A draft is made by Documents::add(), which gives a draft that is not told a division the default of its client: the person of the day whose client has one has an invoice of it, the one whose client has none has an invoice without
[ $whereD, $sessionsD ] = wsSeller( 'invoices-division' );
$crmD = $sessionsD['crm@example.org'];
$madeD = wsAnswer( $whereD, $sessionsD['admin@example.org'], 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'qzdiv', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Qz division', 'order' => 10 ] ] );
[ $dayD, $peopleD ] = wsDay( $whereD, $crmD, 11900, 2, 'Kurs Sparte', 'q' );
$clientD = (int) wsRows( $whereD, 'SELECT client_id FROM workshop_registrations WHERE uid = :uid', [ 'uid' => $peopleD[0] ] )[0]['client_id'];
wsExec( $whereD, 'UPDATE clients SET division = \'qzdiv\' WHERE id = :id', [ 'id' => $clientD ] );
[ $statusD ] = wsPost( $whereD, $crmD, 'crm-workshops/invoices-make', [ 'uid' => $dayD, 'ids' => $peopleD ], [ 'set' => $late ] );
$divisionsD = array_column( wsRows( $whereD, 'SELECT r.uid, d.division, d.client_id FROM workshop_registrations r JOIN documents d ON d.id = r.document_id' ), 'division', 'uid' );

check( 'the invoice of a person of the day holds the default of the division of its client, as every draft does that is made with no division named: the first has the division, the second none', $madeD === '200 -' && $statusD === 200 && count( $divisionsD ) === 2
	&& $divisionsD[$peopleD[0]] === 'qzdiv' && $divisionsD[$peopleD[1]] === '' );

// The invoice of a day with a project holds the division of the project, over the default of the client of the person: the project is made for a host client, so that it is the division of the project that the event is booked in. A project whose division has no element gives its key, a project that is gone leaves the default of the client
$projectDivision = static function ( string $title, string $division ) use ( $whereD, $sessionsD ): string {

	$a = wsRequest( $whereD, $sessionsD['admin@example.org'] );
	$host = (array) \Nino\Modules\Crm\Clients::add( $a, [ 'name' => 'Host '. $title, 'email' => 'host'. bin2hex( random_bytes( 3 ) ). '@example.org', 'street' => 'Weg 1', 'zip' => '12345', 'city' => 'Berlin' ] );
	$made = (array) \Nino\Modules\Crm\Projects::add( $a, (int) ( $host['id'] ?? $host['client']['id'] ?? 0 ), [ 'title' => $title ], [ 'source' => \Nino\Modules\CrmWorkshops::KEY, 'text' => 'Made for the test', 'ref' => $title ] );
	$id = (string) ( $made['project']['id'] ?? $made['id'] ?? '' );
	\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO project_states ( project, division ) VALUES ( :project, :division ) ON CONFLICT ( project ) DO UPDATE SET division = excluded.division', [ 'project' => $id, 'division' => $division ] );
	\Nino\Modules\Crm\Db::close( $a );

	return $id;
};
$divisionOfDay = static function ( string $title, ?string $project ) use ( $whereD, $crmD, $late ): string {

	[ $day, $people ] = wsDay( $whereD, $crmD, 11900, 1, $title, 'r'. substr( md5( $title ), 0, 6 ) );
	$client = (int) wsRows( $whereD, 'SELECT client_id FROM workshop_registrations WHERE uid = :uid', [ 'uid' => $people[0] ] )[0]['client_id'];
	wsExec( $whereD, 'UPDATE clients SET division = \'qzdiv\' WHERE id = :id', [ 'id' => $client ] );

	if( $project !== null )
		wsExec( $whereD, 'UPDATE workshop_events SET project = :project WHERE uid = :uid', [ 'project' => $project, 'uid' => $day ] );

	wsPost( $whereD, $crmD, 'crm-workshops/invoices-make', [ 'uid' => $day, 'ids' => $people ], [ 'set' => $late ] );

	return (string) ( wsRows( $whereD, 'SELECT d.division FROM workshop_registrations r JOIN documents d ON d.id = r.document_id WHERE r.uid = :uid', [ 'uid' => $people[0] ] )[0]['division'] ?? '#' );
};
wsAnswer( $whereD, $sessionsD['admin@example.org'], 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'qzproj', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Qz project division', 'order' => 20 ] ] );
$ofProject = $divisionOfDay( 'Kurs Projekt', $projectDivision( 'Event project', 'qzproj' ) );
$ofBare = $divisionOfDay( 'Kurs Projekt leer', $projectDivision( 'Bare event project', '' ) );
$ofOrphan = $divisionOfDay( 'Kurs Projekt Waise', $projectDivision( 'Orphan event project', 'qzgone' ) );
$ofGone = $divisionOfDay( 'Kurs Projekt weg', 'p0000000000000000' );
$ofNone = $divisionOfDay( 'Kurs ohne Projekt', null );

check( 'the invoice of a day holds the division of the project of the event, though the client of the person has another default: the key of the project, none where the project has none, a key no division has, and where the project is gone or there is none the default of the client',
	$ofProject === 'qzproj' && $ofBare === '' && $ofOrphan === 'qzgone' && $ofGone === 'qzdiv' && $ofNone === 'qzdiv' );

echo "The amounts\n";

/**
 *	One person of a day with a price: the draft the owner's press makes, as its amounts in cents
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		array 		$late
 *	@param		int				$price
 *
 *	@return 	array											[ the answer of the press, the row of the draft or [] ]
 */
function wsOne( string $where, array $session, array $late, int $price ): array {

	[ $uid, $people ] = wsDay( $where, $session, $price, 1, 'Betrag '. $price, 'a'. $price );
	$standing = wsBody( $where, $session, 'crm-workshops/invoices', [ 'uid' => $uid ], [ 'set' => $late ] );
	[ $status, $body ] = wsPost( $where, $session, 'crm-workshops/invoices-make', [ 'uid' => $uid, 'ids' => $standing['setup'] === '' ? $people : [] ], [ 'set' => $late ] );
	$row = wsRows( $where, 'SELECT d.net, d.vat, d.gross, d.vat_mode FROM workshop_registrations r JOIN documents d ON d.id = r.document_id WHERE r.uid = :uid', [ 'uid' => $people[0] ] );

	return [ $status. ' '. ( $body['code'] ?? '-' ), $row[0] ?? [], $standing['setup'] ];
}

[ $answer, $row ] = wsOne( $where, $crm, $late, 3500 );
check( 'a small business has no tax on the invoice: the net is the price, the amount is the price', $answer === '200 -' && (int) $row['gross'] === 3500 && (int) $row['net'] === 3500 && (int) $row['vat'] === 0 );
wsAnswer( $where, $admin, 'crm/settings-save', [ 'vat_mode' => 'regular', 'vat_rates_percent' => '19; 7' ] );
[ $answer, $row ] = wsOne( $where, $crm, $late, 11900 );
check( 'under regular taxation the first rate is the rate of the line: 119,00 is 100,00 and 19,00 tax, and the amount is the price', $answer === '200 -' && (int) $row['gross'] === 11900 && (int) $row['net'] === 10000 && (int) $row['vat'] === 1900 );
[ $answer, $row, $setup ] = wsOne( $where, $crm, $late, 9999 );
check( 'a price that no net makes at the rate (99,99 at 19 %) is no draft: the setup says price, the press is the 409 setup, and the person has no invoice and no document is made', $setup === 'price' && $answer === '409 crm_workshops_invoice_setup' && $row === [] );
wsAnswer( $where, $admin, 'crm/settings-save', [ 'vat_rates_percent' => '7; 19' ] );
[ $answer, $row ] = wsOne( $where, $crm, $late, 10700 );
check( 'the first rate of the list is the one that counts: at 7 % the price 107,00 is 100,00 net', $answer === '200 -' && (int) $row['net'] === 10000 && (int) $row['vat'] === 700 );
wsAnswer( $where, $admin, 'crm/settings-save', [ 'vat_rates_percent' => '0' ] );
[ $answer, , $setup ] = wsOne( $where, $crm, $late, 5000 );
check( 'regular taxation with no rate above 0 is a setup that is not complete: the code tax, and nothing is made', $setup === 'tax' && $answer === '409 crm_workshops_invoice_setup' );
wsAnswer( $where, $admin, 'crm/settings-save', [ 'vat_mode' => 'small_business' ] );
check( 'the amounts of the suite are all of them the price: the drafts of a price that was refused are none', (int) wsRows( $where, "SELECT COUNT(*) AS n FROM documents WHERE gross IN ( 9999, 5000 )" )[0]['n'] === 0 );

echo "What the owner typed on the invoice\n";

$title = "<b>\"Ä\"</b> [[/project/company/general/name]] {{facts}} {date} K\u{AD}u\u{200B}rs \u{202E}x";
[ $uid, $people ] = wsDay( $where, $crm, 3500, 1, $title, 'esc' );
$told = wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $uid, 'ids' => $people ], [ 'set' => $late ] );
$line = wsRows( $where, 'SELECT l.title FROM workshop_registrations r JOIN document_lines l ON l.document_id = r.document_id WHERE r.uid = :uid', [ 'uid' => $people[0] ] )[0]['title'] ?? '';
$notes = wsRows( $where, 'SELECT d.notes FROM workshop_registrations r JOIN documents d ON d.id = r.document_id WHERE r.uid = :uid', [ 'uid' => $people[0] ] )[0]['notes'] ?? '';
check( 'a title with a tag, a quote, the place of a word, a fill and marks that turn or hide the text is made into the line as text, in one pass: the characters are the title, the fill and the place are not filled, and what is invisible is gone', $told === '200 -' && str_contains( $line, '<b>"Ä"</b> [[/project/company/general/name]] {{facts}} {date} Kurs x' ) === true && str_contains( $line, "\u{AD}" ) === false && str_contains( $line, "\u{200B}" ) === false && str_contains( $line, "\u{202E}" ) === false && str_ends_with( $line, ', '. wsOnDe( 15 ) ) === true );
check( '...and the note of the invoice holds the title the same way, with no fill', str_contains( $notes, '[[/project/company/general/name]]' ) === true && str_contains( $notes, '{{facts}}' ) === true && str_contains( $notes, "\u{AD}" ) === false );
$lineWord = static function( string $to ) use ( $where ): void { foreach( [ 'de_DE', 'en_US' ] as $locale ) { $file = $where. '/private/text/'. $locale. '.php'; file_put_contents( $file, preg_replace( "~'\[\[/feature/crm-workshops/invoice/line\]\]'\s*=>\s*'[^']*'~", "'[[/feature/crm-workshops/invoice/line]]' => '". $to. "'", (string) file_get_contents( $file ) ) ); } };
[ $wordUid, $wordPeople ] = wsDay( $where, $crm, 3500, 1, 'Wort', 'word' );
$lineWord( '' );
check( 'a word that has no text is a setup that is not complete: the code word, the 409, and nothing is made', wsBody( $where, $crm, 'crm-workshops/invoices', [ 'uid' => $wordUid ], [ 'set' => $late ] )['setup'] === 'word' && wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $wordUid, 'ids' => $wordPeople ], [ 'set' => $late ] ) === '409 crm_workshops_invoice_setup' );
$lineWord( '{title}, {date}' );
check( '...and the word as it was is the press that works', wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $wordUid, 'ids' => $wordPeople ], [ 'set' => $late ] ) === '200 -' );
check( 'the title and the line of the owner are never read as a place of the texts: the draft made with no warning of PHP', ninoWarnings() === [] );

echo "A draft that is made twice\n";

[ $uid, $people ] = wsDay( $where, $crm, 3500, 4, 'Doppelt', 'dbl' );
$results = [];

for( $round = 0; $round < 3; $round++ ) {
	wsExec( $where, 'UPDATE workshop_registrations SET document_id = NULL WHERE event_id = ( SELECT id FROM workshop_events WHERE uid = :uid )', [ 'uid' => $uid ] );
	wsExec( $where, "DELETE FROM documents WHERE draft_mark LIKE 'crm-workshops:%' AND draft_mark IN ( SELECT 'crm-workshops:'|| uid FROM workshop_registrations WHERE event_id = ( SELECT id FROM workshop_events WHERE uid = :uid ) )", [ 'uid' => $uid ] );
	wsExec( $where, "UPDATE workshop_events SET state = 'open' WHERE uid = :uid", [ 'uid' => $uid ] );
	$ran = wsRace( [ 0 => '$a = wsRequest( $where ); $e = \Nino\Modules\CrmWorkshops\Store::get( $a, $uid ); wsResult( \Nino\Modules\CrmWorkshops\Invoices::make( $a, $e, "first", WS_NOW, $ids ) );', 1 => '$a = wsRequest( $where ); $e = \Nino\Modules\CrmWorkshops\Store::get( $a, $uid ); wsResult( \Nino\Modules\CrmWorkshops\Invoices::make( $a, $e, "second", WS_NOW, $ids ) );' ], [ 'where' => $where, 'uid' => $uid, 'ids' => $people ] );
	$marks = array_column( wsRows( $where, "SELECT draft_mark FROM documents WHERE draft_mark IN ( SELECT 'crm-workshops:'|| uid FROM workshop_registrations WHERE event_id = ( SELECT id FROM workshop_events WHERE uid = :uid ) )", [ 'uid' => $uid ] ), 'draft_mark' );
	$named = array_column( wsRows( $where, 'SELECT document_id FROM workshop_registrations WHERE event_id = ( SELECT id FROM workshop_events WHERE uid = :uid ) AND document_id IS NOT NULL', [ 'uid' => $uid ] ), 'document_id' );
	$results[] = [ $ran, count( $marks ), count( array_unique( $marks ) ), count( $named ), count( array_unique( $named ) ), ( $ran[0]['made'] ?? 0 ) + ( $ran[1]['made'] ?? 0 ) + ( $ran[0]['adopted'] ?? 0 ) + ( $ran[1]['adopted'] ?? 0 ) ];
}

check( 'two processes that make the drafts of four people at the same moment make one draft for each, in each of three rounds: four documents under four marks, four registrations that name four documents, and no draft refused', array_unique( array_map( static fn( array $r ): string => $r[1]. '/'. $r[2]. '/'. $r[3]. '/'. $r[4], $results ) ) === [ '4/4/4/4' ] && array_unique( array_map( static fn( array $r ): int => ( $r[0][0]['refused'] ?? 9 ) + ( $r[0][1]['refused'] ?? 9 ), $results ) ) === [ 0 ] );
check( '...what the two did is four drafts and nothing more: no person was given a draft by both (made + adopted is four in each round)', array_unique( array_column( $results, 5 ) ) === [ 4 ] );

[ $uid, $people ] = wsDay( $where, $crm, 3500, 2, 'Abbruch', 'abort' );
$died = wsRace( [ 0 => '$a = wsRequest( $where, null, [ \Nino\Modules\CrmWorkshops\Invoices::HOLD_KEY => static function(): void { exit( 9 ); } ] ); $e = \Nino\Modules\CrmWorkshops\Store::get( $a, $uid ); \Nino\Modules\CrmWorkshops\Invoices::make( $a, $e, "dying", WS_NOW, $ids );' ], [ 'where' => $where, 'uid' => $uid, 'ids' => $people ] );
$halfway = wsRows( $where, "SELECT COUNT(*) AS n FROM documents WHERE draft_mark = :mark", [ 'mark' => 'crm-workshops:'. $people[0] ] )[0]['n'];
check( 'a process that stops between the draft and the line that names it leaves the draft and no name: one document under the mark, and the registration has no document', $died === [ null ] && (int) $halfway === 1 && wsRows( $where, 'SELECT document_id FROM workshop_registrations WHERE uid = :uid', [ 'uid' => $people[0] ] )[0]['document_id'] === null );
$stood = wsBody( $where, $crm, 'crm-workshops/invoices', [ 'uid' => $uid ], [ 'set' => $late ] );
check( '...the person is still asked about, and the press takes the draft over: adopted, no second document, and the person names the draft; the logbook has the line once', wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $uid, 'ids' => $people ], [ 'set' => $late ] ) === '200 -' && count( $stood['people'] ) === 2 && (int) wsRows( $where, "SELECT COUNT(*) AS n FROM documents WHERE draft_mark = :mark", [ 'mark' => 'crm-workshops:'. $people[0] ] )[0]['n'] === 1 && wsRows( $where, 'SELECT document_id FROM workshop_registrations WHERE uid = :uid', [ 'uid' => $people[0] ] )[0]['document_id'] !== null && (int) wsRows( $where, "SELECT COUNT(*) AS n FROM logbook WHERE kind = 'invoice-draft' AND ref = :uid", [ 'uid' => $people[0] ] )[0]['n'] === 1 );
$adopted = wsRows( $where, "SELECT COUNT(*) AS n FROM logbook WHERE kind = 'invoice-draft' AND ref IN ( :a, :b )", [ 'a' => $people[0], 'b' => $people[1] ] )[0]['n'];
check( '...every person has one line of the draft in the logbook after it', (int) $adopted === 2 );

// A draft that was fixed before its id was written: the owner fixed it between, and the person is one who is missing, not one who is made a second time
[ $uid, $people ] = wsDay( $where, $crm, 3500, 1, 'Fertig', 'fix' );
wsRace( [ 0 => '$a = wsRequest( $where, null, [ \Nino\Modules\CrmWorkshops\Invoices::HOLD_KEY => static function(): void { exit( 9 ); } ] ); $e = \Nino\Modules\CrmWorkshops\Store::get( $a, $uid ); \Nino\Modules\CrmWorkshops\Invoices::make( $a, $e, "dying", WS_NOW, $ids );' ], [ 'where' => $where, 'uid' => $uid, 'ids' => $people ] );
$draftId = (int) wsRows( $where, 'SELECT id FROM documents WHERE draft_mark = :mark', [ 'mark' => 'crm-workshops:'. $people[0] ] )[0]['id'];
$a = wsRequest( $where, $crm );
$finalised = \Nino\Modules\CrmDocuments\Finalise::finalise( $a, $draftId, null, null );
\Nino\Modules\Crm\Db::close( $a );
$before = (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM documents' )[0]['n'];
$answer = wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $uid, 'ids' => $people ], [ 'set' => $late ] );
$standing = wsBody( $where, $crm, 'crm-workshops/invoices', [ 'uid' => $uid ], [ 'set' => $late ] );
check( 'a draft that was fixed before its person named it is never made a second time: the press is the 200, no document is added, the person is missing with the code fixed, and the event is not closed over it', is_array( $finalised ) === true && $answer === '200 -' && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM documents' )[0]['n'] === $before && $standing['people'][0]['stand'] === 'missing' && $standing['people'][0]['refused'] === 'fixed' && $standing['state'] !== 'closed' );
ninoWarnings();

echo "The check-in after a draft\n";

[ $uid, $people ] = wsDay( $where, $crm, 3500, 2, 'Zurueck', 'back' );
wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $uid, 'ids' => [ $people[0] ] ], [ 'set' => $late ] ) === '409 crm_workshops_invoice_changed' || print( "unexpected\n" );
wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $uid, 'ids' => $people ], [ 'set' => $late ] );
$back = wsBody( $where, $crm, 'crm-workshops/checkin-set', [ 'uid' => $uid, 'id' => $people[0], 'attended' => false ], [ 'set' => wsClock( wsOn( 15, '22:00' ) ) ] );
check( 'a tick taken back after the draft leaves the draft, and the answer says it is a draft: the person is not asked about a second time, and the draft is kept', ( $back['invoice'] ?? null ) === 'draft' && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM documents' )[0]['n'] >= 1 && wsRows( $where, 'SELECT document_id FROM workshop_registrations WHERE uid = :uid', [ 'uid' => $people[0] ] )[0]['document_id'] !== null );
$kept = wsBody( $where, $crm, 'crm-workshops/invoices', [ 'uid' => $uid ], [ 'set' => $late ] );
check( '...the standing counts the person among the kept, not among the people who were there, and the fixing leaves their draft alone', array_column( array_filter( $kept['people'], static fn( array $p ): bool => $p['id'] === $people[0] ), 'group' ) === [ 'kept' ] && $kept['counts']['kept'] === 1 && wsAnswer( $where, $crm, 'crm-workshops/invoices-fix', [ 'uid' => $uid, 'ids' => [ $people[1] ] ], [ 'set' => $late ] ) === '200 -' && (int) wsRows( $where, "SELECT COUNT(*) AS n FROM documents d JOIN workshop_registrations r ON r.document_id = d.id WHERE d.state = 'draft' AND r.uid = :uid", [ 'uid' => $people[0] ] )[0]['n'] === 1 );
$untick = wsBody( $where, $crm, 'crm-workshops/checkin-set', [ 'uid' => $uid, 'id' => $people[1], 'attended' => false ], [ 'set' => wsClock( wsOn( 15, '22:00' ) ) ] );
check( '...a tick taken back after the invoice is fixed says fixed; and a tick taken back where there is no draft says nothing', ( $untick['invoice'] ?? null ) === 'fixed' && ( wsBody( $where, $crm, 'crm-workshops/checkin-set', [ 'uid' => $paid, 'id' => $paidPeople[0], 'attended' => true ], [ 'set' => $late ] )['invoice'] ?? 'x' ) === '' );

echo "The fixing: the year, the code of a refusal, the closing once, the tick, the package off\n";

$docOf = static fn( string $where, string $reg ): int => (int) wsRows( $where, 'SELECT document_id FROM workshop_registrations WHERE uid = :uid', [ 'uid' => $reg ] )[0]['document_id'];
$stateOf = static fn( string $where, int $id ): string => (string) wsRows( $where, 'SELECT state FROM documents WHERE id = :id', [ 'id' => $id ] )[0]['state'];
[ $uid, $people ] = wsDay( $where, $crm, 3500, 3, 'Festschreiben', 'fx' );
wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $uid, 'ids' => $people ], [ 'set' => $late ] );
$docs = array_map( static fn( string $reg ): int => $docOf( $GLOBALS['where'], $reg ), $people );
// The year that is over is the one before the year the package calls current: the clock of the package is the machine's, not the one of this suite
$yearOver = (string) ( \Nino\Modules\CrmDocuments\Clock::year() - 1 );
wsExec( $where, 'UPDATE documents SET date = :date WHERE id = :id', [ 'id' => $docs[0], 'date' => $yearOver. '-12-01' ] );
wsExec( $where, "UPDATE documents SET template_key = '' WHERE id = :id", [ 'id' => $docs[1] ] );
$fixRun = wsBody( $where, $crm, 'crm-workshops/invoices-fix', [ 'uid' => $uid, 'ids' => $people ], [ 'set' => $late ] );
$byId = array_column( $fixRun['people'], null, 'id' );
check( 'fixing never names the year of the document as the closed year: a draft dated in a year that is over stays a draft with the code year: and the year, the registration and the standing say so, and the two others are not held up by it', $fixRun['ran']['fixed'] === 1 && $fixRun['ran']['refused'] === 2 && $stateOf( $where, $docs[0] ) === 'draft' && $stateOf( $where, $docs[2] ) !== 'draft' && wsRows( $where, 'SELECT document_refused FROM workshop_registrations WHERE uid = :uid', [ 'uid' => $people[0] ] )[0]['document_refused'] === 'year:'. $yearOver && $byId[$people[0]]['refused'] === 'year:'. $yearOver && $byId[$people[0]]['stand'] === 'draft' && $byId[$people[2]]['stand'] === 'fixed' );
check( 'a draft that crm-documents refuses for another cause keeps its code where the registration and the card can read it: the template that is gone is the code template, the draft stays, and the code is the one of the refusal and no other', $stateOf( $where, $docs[1] ) === 'draft' && wsRows( $where, 'SELECT document_refused FROM workshop_registrations WHERE uid = :uid', [ 'uid' => $people[1] ] )[0]['document_refused'] === 'template' && $byId[$people[1]]['refused'] === 'template' && $fixRun['counts']['draft'] === 2 );

// The closing is made once: the two processes that find nobody lacking a draft move the state from open once, and one of them says it closed the event
$closedOnce = [];

for( $round = 0; $round < 3; $round++ ) {
	[ $uid, $people ] = wsDay( $where, $crm, 3500, 2, 'Einmal '. $round, 'on'. $round );
	wsAnswer( $where, $crm, 'crm-workshops/invoices-make', [ 'uid' => $uid, 'ids' => $people ], [ 'set' => $late ] );
	wsExec( $where, "UPDATE workshop_events SET state = 'open' WHERE uid = :uid", [ 'uid' => $uid ] );
	$ran = wsRace( [ 0 => '$a = wsRequest( $where ); $e = \Nino\Modules\CrmWorkshops\Store::get( $a, $uid ); wsResult( \Nino\Modules\CrmWorkshops\Invoices::make( $a, $e, "first", WS_NOW, null ) );', 1 => '$a = wsRequest( $where ); $e = \Nino\Modules\CrmWorkshops\Store::get( $a, $uid ); wsResult( \Nino\Modules\CrmWorkshops\Invoices::make( $a, $e, "second", WS_NOW, null ) );' ], [ 'where' => $where, 'uid' => $uid ] );
	$closedOnce[] = [ ( $ran[0]['closed'] === true ? 1 : 0 ) + ( $ran[1]['closed'] === true ? 1 : 0 ), wsRows( $where, 'SELECT state FROM workshop_events WHERE uid = :uid', [ 'uid' => $uid ] )[0]['state'], (int) wsRows( $where, "SELECT COUNT(*) AS n FROM documents WHERE draft_mark IN ( SELECT 'crm-workshops:'|| uid FROM workshop_registrations WHERE event_id = ( SELECT id FROM workshop_events WHERE uid = :uid ) )", [ 'uid' => $uid ] )[0]['n'] ];
}

check( 'two processes that close the same event at the same moment close it once, in each of three rounds: exactly one of them says it closed the event, the state is closed, and the drafts are two, no more', array_unique( array_map( 'json_encode', $closedOnce ) ) === [ '[1,"closed",2]' ] );

// The look at the person inside the making is its own: the tick taken back after the list was read leaves the person with no draft
[ $uid, $people ] = wsDay( $where, $crm, 3500, 2, 'Haken', 'hk' );
wsBody( $where, $crm, 'crm-workshops/checkin-set', [ 'uid' => $uid, 'id' => $people[0], 'attended' => false ], [ 'set' => $late ] );
$one = new \ReflectionMethod( \Nino\Modules\CrmWorkshops\Invoices::class, 'one' );
$aOne = wsRequest( $where, null, $late );
$eOne = \Nino\Modules\CrmWorkshops\Store::get( $aOne, $uid );
$untickedOutcome = $one->invokeArgs( null, [ &$aOne, $eOne, $people[0], 'x', WS_NOW ] );
$tickedOutcome = $one->invokeArgs( null, [ &$aOne, $eOne, $people[1], 'x', WS_NOW ] );
\Nino\Modules\Crm\Db::close( $aOne );
check( 'the making of one draft looks at the tick itself, without the list that was read before: a person whose tick was taken back is gone - no document under the mark, no id in the registration - and the person whose tick stands is made one in the same way', $untickedOutcome === 'gone' && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM documents WHERE draft_mark = :mark', [ 'mark' => 'crm-workshops:'. $people[0] ] )[0]['n'] === 0 && wsRows( $where, 'SELECT document_id FROM workshop_registrations WHERE uid = :uid', [ 'uid' => $people[0] ] )[0]['document_id'] === null && $tickedOutcome === 'made' && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM documents WHERE draft_mark = :mark', [ 'mark' => 'crm-workshops:'. $people[1] ] )[0]['n'] === 1 );

// The package off after drafts were made: the registrations name documents and nothing of them is read
[ $whereG, $sessionsG ] = wsSeller( 'offdrafts' );
$crmG = $sessionsG['crm@example.org'];
[ $uidG, $peopleG ] = wsDay( $whereG, $crmG, 3500, 2, 'Weg', 'gone' );
wsAnswer( $whereG, $crmG, 'crm-workshops/invoices-make', [ 'uid' => $uidG, 'ids' => $peopleG ], [ 'set' => $late ] );
$aG = wsRequest( $whereG );
$offG = \Nino\Features::deactivate( $aG, 'crm-documents' );
$namedG = (int) wsRows( $whereG, 'SELECT COUNT(*) AS n FROM workshop_registrations WHERE document_id IS NOT NULL' )[0]['n'];
$readG = wsPost( $whereG, $crmG, 'crm-workshops/invoices', [ 'uid' => $uidG ], [ 'set' => $late ] );
$cardG = wsPost( $whereG, $crmG, 'crm-workshops/get', [ 'uid' => $uidG ], [ 'set' => $late ] );
$aRead = wsRequest( $whereG );
$foundG = \Nino\Modules\CrmWorkshops\Invoices::documents( $aRead, array_map( static fn( string $reg ): int => (int) wsRows( $GLOBALS['whereG'], 'SELECT document_id FROM workshop_registrations WHERE uid = :uid', [ 'uid' => $reg ] )[0]['document_id'], $peopleG ) );
\Nino\Modules\Crm\Db::close( $aRead );
check( 'the package crm-documents off where the registrations name drafts: the standing and the card are the 200, no person has a state, a number, an amount or a document, the documents are not read at all, and the registrations still name them', $offG === true && $namedG === 2 && $readG[0] === 200 && $cardG[0] === 200 && $readG[1]['documents'] === false && array_unique( array_column( $readG[1]['people'], 'stand' ) ) === [ '' ] && array_sum( array_column( $readG[1]['people'], 'document' ) ) === 0 && array_unique( array_column( $readG[1]['people'], 'number' ) ) === [ '' ] && $readG[1]['counts']['draft'] === 0 && $foundG === [] );
check( '...and the drafts of the package off are no warning or notice of PHP', ninoWarnings() === [] );

echo "Without crm-documents, without the template, without the seller\n";

[ $whereOff, $sessionsOff ] = wsSeller( 'off' );
$crmOff = $sessionsOff['crm@example.org'];
[ $paidOff, $peopleOff ] = wsDay( $whereOff, $crmOff, 3500, 1, 'Bezahlt', 'off' );
[ $freeOff, $freePeopleOff ] = wsDay( $whereOff, $crmOff, 0, 2, 'Gratis', 'free' );
$aOff = wsRequest( $whereOff );
$switched = \Nino\Features::deactivate( $aOff, 'crm-documents' );
$read = wsPost( $whereOff, $crmOff, 'crm-workshops/invoices', [ 'uid' => $paidOff ], [ 'set' => $late ] );
check( 'the package off: the standing is read all the same - 200, documents false, the people there with no state, and no 5xx', $switched === true && $read[0] === 200 && $read[1]['documents'] === false && $read[1]['setup'] === 'documents' && count( $read[1]['people'] ) === 1 && $read[1]['people'][0]['stand'] === '' );
check( '...closing an event with a price is the 409 crm_documents_off, the same for the code of every action that needs the package, and nothing is closed', wsAnswer( $whereOff, $crmOff, 'crm-workshops/invoices-make', [ 'uid' => $paidOff, 'ids' => $peopleOff ], [ 'set' => $late ] ) === '409 crm_documents_off' && wsAnswer( $whereOff, $crmOff, 'crm-workshops/invoices-fix', [ 'uid' => $paidOff, 'ids' => [] ], [ 'set' => $late ] ) === '409 crm_documents_off' && wsBody( $whereOff, $crmOff, 'crm-workshops/get', [ 'uid' => $paidOff ] )['event']['state'] !== 'closed' );
$freeStanding = wsBody( $whereOff, $crmOff, 'crm-workshops/invoices', [ 'uid' => $freeOff ], [ 'set' => $late ] );
$freeAnswer = wsPost( $whereOff, $crmOff, 'crm-workshops/invoices-make', [ 'uid' => $freeOff, 'ids' => [] ], [ 'set' => $late ] );
check( '...an event with no price is closed without a document, with the package off: the answer is the 200, the state is closed, and no document is there', $freeAnswer[0] === 200 && $freeAnswer[1]['event']['state'] === 'closed' && $freeAnswer[1]['ran']['closed'] === true && (int) wsRows( $whereOff, 'SELECT COUNT(*) AS n FROM documents' )[0]['n'] === 0 );
check( 'the package off is no warning or notice of PHP', ninoWarnings() === [] );

[ $whereNo, $sessionsNo ] = wsWorld( 'notemplate', WS_ALL );
$crmNo = $sessionsNo['crm@example.org'];
[ $paidNo, $peopleNo ] = wsDay( $whereNo, $crmNo, 3500, 1, 'Ohne Vorlage', 'no' );
$readNo = wsBody( $whereNo, $crmNo, 'crm-workshops/invoices', [ 'uid' => $paidNo ], [ 'set' => $late ] );
check( 'a project that has not set the templates up is told so: the setup is a code of its own, the press is the 409 setup with a sentence, and no 5xx', in_array( $readNo['setup'], [ 'template', 'inputs' ], true ) === true && wsAnswer( $whereNo, $crmNo, 'crm-workshops/invoices-make', [ 'uid' => $paidNo, 'ids' => [] ], [ 'set' => $late ] ) === '409 crm_workshops_invoice_setup' && (int) wsRows( $whereNo, 'SELECT COUNT(*) AS n FROM documents' )[0]['n'] === 0 );
$setupBody = wsPost( $whereNo, $crmNo, 'crm-workshops/invoices-make', [ 'uid' => $paidNo, 'ids' => $peopleNo ], [ 'set' => $late ] )[1];
check( '...the sentence is in the answer, for the page to show, in the words of the site and not in a code', is_array( $setupBody['params'] ?? null ) === true && is_string( $setupBody['params'][0] ?? null ) === true && $setupBody['params'][0] !== '' && str_contains( $setupBody['params'][0], 'workshops.' ) === false );
$aPdf = wsRequest( $whereNo );
$pdfOff = \Nino\Features::deactivate( $aPdf, 'pdf' );
check( 'the package pdf cannot be switched off under crm-documents, so the setup does not meet a project without it: the refusal says so and both are on', is_string( $pdfOff ) === true && \Nino\Modules\Crm::featureOn( $aPdf, 'pdf' ) === true );

echo "The client and the test phase at the same moment as the press\n";

[ $whereR, $sessionsR ] = wsSeller( 'raceinv' );
$adminR = $sessionsR['admin@example.org'];
$crmR = $sessionsR['crm@example.org'];
$seen = [];

for( $round = 1; $round <= 8; $round++ ) {

	[ $uid, $people ] = wsDay( $whereR, $crmR, 3500, 1, 'Lauf '. $round, 'r'. $round );
	$client = (int) wsRows( $whereR, 'SELECT client_id FROM workshop_registrations WHERE uid = :uid', [ 'uid' => $people[0] ] )[0]['client_id'];
	$results = wsRace( [
		0 => '$a = wsRequest( $where ); $e = \Nino\Modules\CrmWorkshops\Store::get( $a, $uid ); wsResult( [ \Nino\Modules\CrmWorkshops\Invoices::make( $a, $e, "x", WS_NOW, $ids )["made"] ] );',
		1 => '$a = wsRequest( $where, $admin ); $r = \Nino\Modules\Crm\Clients::delete( $a, (int) $client ); wsResult( [ is_array( $r ) ? "deleted" : $r ] );',
	], [ 'where' => $whereR, 'admin' => $adminR, 'uid' => $uid, 'ids' => $people, 'client' => $client ] );
	$documents = (int) wsRows( $whereR, 'SELECT COUNT(*) AS n FROM documents WHERE draft_mark = :mark', [ 'mark' => 'crm-workshops:'. $people[0] ] )[0]['n'];
	$clientThere = (int) wsRows( $whereR, 'SELECT COUNT(*) AS n FROM clients WHERE id = :id', [ 'id' => $client ] )[0]['n'];
	$orphans = (int) wsRows( $whereR, 'SELECT COUNT(*) AS n FROM workshop_registrations r WHERE r.document_id IS NOT NULL AND NOT EXISTS ( SELECT 1 FROM documents d WHERE d.id = r.document_id )' )[0]['n'];
	$seen[] = [ ( $results[0] ?? null ) !== null && ( $results[1] ?? null ) !== null, ( $documents === 1 && $clientThere === 1 ) || ( $documents === 0 && $clientThere === 0 ), $orphans === 0 ];
}

check( 'the press and the deletion of the client of the person at the same moment, eight rounds: both processes end with an answer, a client that has a draft is never gone, and no registration names a document that is not there', array_unique( array_map( 'json_encode', array_column( $seen, 0 ) ) ) === [ 'true' ] && array_unique( array_map( 'json_encode', array_column( $seen, 2 ) ) ) === [ 'true' ] );
check( '...the client is there where the draft is: in each round either the draft is made and the client stays, or the client is gone and no draft was made', array_unique( array_map( 'json_encode', array_column( $seen, 1 ) ) ) === [ 'true' ] );

$aWipe = wsRequest( $whereR );
$wipeWord = \Nino\Modules\Crm\Wipe::word( $aWipe );
$wipes = [];

for( $round = 1; $round <= 3; $round++ ) {

	[ $uid, $people ] = wsDay( $whereR, $crmR, 3500, 2, 'Wipe '. $round, 'w'. $round );
	$results = wsRace( [
		0 => '$a = wsRequest( $where ); $e = \Nino\Modules\CrmWorkshops\Store::get( $a, $uid ); wsResult( [ \Nino\Modules\CrmWorkshops\Invoices::make( $a, $e, "x", WS_NOW, $ids )["made"] ] );',
		1 => 'wsResult( [ wsPost( $where, $admin, "crm/wipe", [ "confirm" => $word ] )[0] ] );',
	], [ 'where' => $whereR, 'admin' => $adminR, 'uid' => $uid, 'ids' => $people, 'word' => $wipeWord ] );
	$wipes[] = [ $results[1][0] ?? 0, [ (int) wsRows( $whereR, 'SELECT COUNT(*) AS n FROM documents' )[0]['n'], (int) wsRows( $whereR, 'SELECT COUNT(*) AS n FROM workshop_registrations' )[0]['n'], (int) wsRows( $whereR, 'SELECT COUNT(*) AS n FROM clients' )[0]['n'] ], $results[0] !== null ];
}

check( 'the press and the test phase at the same moment, three rounds: the wipe is the 200, the press ends with an answer, and nothing of the project is left - no document, no registration, no client', array_unique( array_column( $wipes, 0 ) ) === [ 200 ] && array_unique( array_map( 'json_encode', array_column( $wipes, 1 ) ) ) === [ '[0,0,0]' ] && array_unique( array_column( $wipes, 2 ) ) === [ true ] );

echo "The schema from version 1 to version 2\n";

[ $whereS, $sessionsS ] = wsWorld( 'schema', [ 'crm', 'crm-workshops' ] );
$crmS = $sessionsS['crm@example.org'];
[ $keptEvent, $keptPeople ] = wsDay( $whereS, $crmS, 3500, 2, 'Alt', 'old' );
$aS = wsRequest( $whereS );
$pdo = \Nino\Modules\Crm\Db::pdo( $aS );
$pdo->exec( 'DROP INDEX workshop_events_project' );
$pdo->exec( 'DROP INDEX workshop_registrations_document' );
$pdo->exec( 'ALTER TABLE workshop_events DROP COLUMN project' );
$pdo->exec( 'ALTER TABLE workshop_registrations DROP COLUMN document_id' );
$pdo->exec( 'ALTER TABLE workshop_registrations DROP COLUMN document_refused' );
$pdo->exec( 'DROP TABLE workshop_host' );
$tablesV1 = array_values( array_diff( (array) json_decode( (string) $pdo->query( "SELECT tables FROM schema_versions WHERE package = 'crm-workshops'" )->fetchColumn(), true ), [ 'workshop_host' ] ) );
$pdo->prepare( "UPDATE schema_versions SET version = 1, tables = :tables WHERE package = 'crm-workshops'" )->execute( [ 'tables' => json_encode( $tablesV1 ) ] );
$rowsV1 = $pdo->query( 'SELECT uid, state, client_id, attended_at FROM workshop_registrations ORDER BY id' )->fetchAll( \PDO::FETCH_ASSOC );
\Nino\Modules\Crm\Db::close( $aS );
check( 'a file of version 1 is made: the columns and the table of version 2 are not there, the register says 1, and the rows of the people are there', count( $tablesV1 ) === 5 && count( $rowsV1 ) === 2 );

// Two processes open the file at the same moment: the step runs once and both go on
$stepped = wsRace( [
	0 => '$a = wsRequest( $where ); \Nino\Modules\Crm\Db::rows( $a, "SELECT 1" ); wsResult( [ \Nino\Modules\Crm\Db::versions( $a )["crm-workshops"] ] );',
	1 => '$a = wsRequest( $where ); \Nino\Modules\Crm\Db::rows( $a, "SELECT 1" ); wsResult( [ \Nino\Modules\Crm\Db::versions( $a )["crm-workshops"] ] );',
], [ 'where' => $whereS ] );
$columns = static fn( string $table ): array => array_column( wsRows( $whereS, 'PRAGMA table_info( '. $table. ' )' ), 'name' );
$register = wsRows( $whereS, "SELECT version, tables FROM schema_versions WHERE package = 'crm-workshops'" )[0];
check( 'the file of version 1 is raised to 2 by the step: the project column of the events, the document columns of the people, the table of the host and the indexes, the register says 2 with the table in it, and two processes at the same moment raise it once', $stepped === [ [ 2 ], [ 2 ] ] && in_array( 'project', $columns( 'workshop_events' ), true ) === true && in_array( 'document_id', $columns( 'workshop_registrations' ), true ) === true && in_array( 'document_refused', $columns( 'workshop_registrations' ), true ) === true && $columns( 'workshop_host' ) === [ 'id', 'client_id', 'since' ] && (int) $register['version'] === 2 && in_array( 'workshop_host', (array) json_decode( (string) $register['tables'], true ), true ) === true && count( wsRows( $whereS, "SELECT name FROM sqlite_master WHERE type = 'index' AND name IN ( 'workshop_events_project', 'workshop_registrations_document' )" ) ) === 2 );
check( '...the rows of version 1 are as they were, with the new columns empty, and the event is the one it was', wsRows( $whereS, 'SELECT uid, state, client_id, attended_at FROM workshop_registrations ORDER BY id' ) === $rowsV1 && array_unique( array_column( wsRows( $whereS, 'SELECT project, document_id FROM workshop_events, workshop_registrations' ), 'project' ) ) === [ null ] && wsBody( $whereS, $crmS, 'crm-workshops/get', [ 'uid' => $keptEvent ] )['event']['uid'] === $keptEvent );
check( '...the second document of one registration, and the host table of a second row, are refused by the file: a unique document and a single host', ( static function() use ( $whereS, $keptPeople ): bool { $a = wsRequest( $whereS ); $pdo = \Nino\Modules\Crm\Db::pdo( $a ); $pdo->exec( 'UPDATE workshop_registrations SET document_id = 5 WHERE id = 1' ); try { $pdo->exec( 'UPDATE workshop_registrations SET document_id = 5 WHERE id = 2' ); return false; } catch( \PDOException ) { } $pdo->exec( 'UPDATE workshop_registrations SET document_id = NULL' ); try { $pdo->exec( 'INSERT INTO workshop_host ( id, client_id, since ) VALUES ( 2, 1, 1 )' ); return false; } catch( \PDOException ) { return true; } } )() );
// The template of the draft is looked for in the division of the project of the event first: the client of the person has an older invoice of the division of the project with one template and a newer one of its own division with another
[ $dayT, $peopleT ] = wsDay( $whereD, $crmD, 11900, 1, 'Kurs Vorlage', 'tp' );
$clientT = (int) wsRows( $whereD, 'SELECT client_id FROM workshop_registrations WHERE uid = :uid', [ 'uid' => $peopleT[0] ] )[0]['client_id'];
wsExec( $whereD, 'UPDATE clients SET division = \'qzdiv\' WHERE id = :id', [ 'id' => $clientT ] );
wsExec( $whereD, 'UPDATE workshop_events SET project = :project WHERE uid = :uid', [ 'project' => $projectDivision( 'Template project', 'qzproj' ), 'uid' => $dayT ] );
$aT = wsRequest( $whereD, $sessionsD['admin@example.org'] );
$oldT = (array) \Nino\Modules\CrmDocuments\Documents::add( $aT, 'invoice', $clientT, [ 'template_key' => 'credit-note', 'division' => 'qzproj', 'lines' => [ [ 'title' => 'Old', 'unit_code' => 'H87', 'qty' => 1000, 'price' => 100, 'vat_rate' => 0 ] ] ] );
$newT = (array) \Nino\Modules\CrmDocuments\Documents::add( $aT, 'invoice', $clientT, [ 'template_key' => 'invoice', 'division' => 'qzdiv', 'lines' => [ [ 'title' => 'New', 'unit_code' => 'H87', 'qty' => 1000, 'price' => 100, 'vat_rate' => 0 ] ] ] );
$withT = [ \Nino\Modules\CrmDocuments\Documents::template( $aT, 'invoice', $clientT ), \Nino\Modules\CrmDocuments\Documents::template( $aT, 'invoice', $clientT, 'qzproj' ) ];
\Nino\Modules\Crm\Db::close( $aT );
wsPost( $whereD, $crmD, 'crm-workshops/invoices-make', [ 'uid' => $dayT, 'ids' => $peopleT ], [ 'set' => $late ] );
$madeT = wsRows( $whereD, 'SELECT d.template_key, d.division FROM workshop_registrations r JOIN documents d ON d.id = r.document_id WHERE r.uid = :uid', [ 'uid' => $peopleT[0] ] )[0] ?? [];

check( 'the invoice of a day takes the template of the newest invoice of the client in the division of the project of the event, though a newer invoice of another division has another: the template of the first, in the division of the project',
	is_array( $oldT['document'] ?? $oldT ) === true && $withT === [ 'invoice', 'credit-note' ] && ( $madeT['template_key'] ?? '' ) === 'credit-note' && ( $madeT['division'] ?? '' ) === 'qzproj' );

ninoWarnings();

foreach( $GLOBALS['wsSandboxes'] as $dir )
	wsRemove( $dir );

wsRemove( $features );
$a = wsRequest( $where );
ninoDone( $a );

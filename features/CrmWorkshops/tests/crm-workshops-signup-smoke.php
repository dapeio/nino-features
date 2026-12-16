<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-workshops-signup-smoke.php		The public side of CrmWorkshops over real requests, in a project that has the portal: the page of an event (the states, the 404 of a draft and of a uid nobody has, the headers of
 *																		every answer), the first step (the same answer for every address, the counters, the honeypot, the token of the form, the mail of the kind of a visitor with its expiry),
 *																		the second step (what a link shows and changes nothing, a link of another event or run out, a client shown as a first name and an initial, the proof of the privacy policy),
 *																		the cancellation with the move up of the waiting, the mails the visitor sets off, the escaping of what a person typed, the same link finished twice, and the project without the portal.
 *
 *	Usage: php features/CrmWorkshops/tests/crm-workshops-signup-smoke.php
 *	       NINO_ROOT=../nino php features/CrmWorkshops/tests/crm-workshops-signup-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$catalogue = dirname( __DIR__, 2 );

// The words of the feature as its text file has them: a mail of a finished sign-up is found by the start of its subject, the part before the title of the event
$words = include __DIR__. '/../install/text/de_DE.php';
$wordsEn = include __DIR__. '/../install/text/en_US.php';
$inSubject = explode( '{title}', (string) $words['[[/feature/crm-workshops/mail/confirmed-subject]]'] )[0];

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

$features = sys_get_temp_dir(). '/nino-crm-workshops-signup-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Crm', 'CrmPortal', 'CrmWorkshops' ] as $name )
	wsCopy( $catalogue. '/'. $name, $features. '/'. $name );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-workshops-signup-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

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
	$appData['/nino/http/routes']							= (array) ( $config['/nino/http/routes'] ?? $appData['/nino/http/routes'] ?? [] );
	$appData['./nino/test/sandbox']						= $sandbox;
	// A request that is not given a clock has the clock of the suite, so that no check reads the clock of the machine
	$appData																	= $set + ( $GLOBALS['wsSet'] ?? [] ) + [ './nino/mail/now' => WS_T0 ] + wsClock( wsOn( 0, '12:00' ) ) + $appData;

	// The modules of the kernel that draw a page: the scaffold, the bundles, the token, the language picker
	foreach( [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Localepicker', '\\Nino\\Modules\\Navigation' ] as $module )
		if( in_array( $module, $appData['/nino/modules'], true ) === false )
			$appData['/nino/modules'][] = $module;

	\Nino\Html::init( $appData );
	\Nino\Html::addFills( $appData, [ '[[/module/localepicker/menu/title]]' => 'Language', '[[/project/website/general/url]]' => 'example.org' ], '*' );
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
function wsWorld( string $name, array $only = [ 'members', 'crm', 'crm-portal', 'crm-workshops' ], bool $base = true ): array {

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

	// The portal lives where Members keeps its doors: below /portal
	if( in_array( 'members', $only, true ) === true && in_array( 'crm-portal', $only, true ) === true ) {
		$b = wsRequest( $where );
		\Nino\Features::saveSettings( $b, 'members', [ 'paths' => [ '/portal' ], 'start' => '/portal' ] );
	}

	$w = ninoWarnings(); if( $w !== [] ) print_r( $w ); check( 'the world of the suite, '. $name. ', starts with no warning or notice of PHP', $w === [] );

	return [ $where, $sessions ];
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

	return $over + [ 'title' => 'Kurs Holz', 'description' => "Erste Zeile [[/project/company/general/name]] [crm-workshops-action]\n\nZweiter Absatz", 'location' => 'Werkstatt', 'starts_at' => wsOn( 15, '18:30' ), 'ends_at' => wsOn( 15, '21:00' ), 'capacity' => 2, 'signup_until' => wsOn( 14, '12:00' ), 'cancel_until' => wsOn( 13, '12:00' ), 'price_cents' => 3500, 'terms' => 'Bitte pünktlich', 'image_alt' => '' ];
}

/**
 *	Deliver what the outbox holds, as a run of the cron job does: a request of its own with the transport of the suite and the clock of the outbox set
 *
 *	@param		string		$where
 *	@param		int				$at						The second of the outbox clock
 *	@param		int				$limit
 *
 *	@return 	array											The answer of deliverQueued()
 */
function wsDeliver( string $where, int $at, int $limit = 100 ): array {

	$a = wsRequest( $where, null, [ './nino/mail/now' => $at ] );
	$done = \Nino\Mail::deliverQueued( $a, $limit );
	\Nino\Modules\Crm\Db::close( $a );

	return $done;
}


/**
 *	A request of a visitor to a page, the way the server hands it over: with the session of the visitor, a post with its fields and the token of the form
 *
 *	@param		string		$where
 *	@param		string		$method
 *	@param		string		$uri
 *	@param		array 		$fields				What is posted
 *	@param		array 		$o						session (the visitor's, by reference of the caller), set, token (null: the token of the session; '' none), host
 *
 *	@return 	array											[ status, body, headers, the app data of the request, the session after the request ]
 */
function wsVisit( string $where, string $method, string $uri, array $fields = [], array $o = [] ): array {

	$a = wsRequest( $where, $o['session'] ?? [], (array) ( $o['set'] ?? [] ) );
	$token = array_key_exists( 'token', $o ) === true ? (string) $o['token'] : \Nino\Csrf::getToken( $a );
	$server = [ 'REQUEST_METHOD' => $method, 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => (string) ( $o['ip'] ?? '127.0.0.1' ) ] + ( $token === '' ? [] : [ 'HTTP_X_CSRF_TOKEN' => $token ] ) + ( isset( $o['host'] ) === true ? [ 'HTTP_HOST' => $o['host'] ] : [] ) + ( isset( $o['agent'] ) === true ? [ 'HTTP_USER_AGENT' => $o['agent'] ] : [] );
	$kept = [ $_SERVER, $_POST ];
	$_SERVER = $server + $_SERVER;
	$_POST = $fields;

	try {
		$request = \Nino\request( $a, $server );

		// What \Nino\Http::output() does before the answer goes: the callbacks of the output, which add the headers of the page
		\Nino\Callbacks::doCallbacks( $a, '/nino/http/output', $request );
	}
	finally {
		[ $_SERVER, $_POST ] = $kept;
	}

	return [ (int) $request['/nino/http/response']['statusCode'], (string) ( $request['/nino/http/response']['body'] ?? '' ), (array) ( $request['/nino/http/response']['header'] ?? [] ), $a, $_SESSION ];
}

/**
 *	An event made, and opened where wanted
 *
 *	@param		string		$where
 *	@param		array 		$over
 *	@param		string		$state
 *
 *	@return 	string										The uid
 */
function wsMake( string $where, array $over = [], string $state = 'open' ): string {

	$a = wsRequest( $where );
	$event = \Nino\Modules\CrmWorkshops\Store::insert( $a, wsEvent( $over ), 'UTC' );
	\Nino\Modules\Crm\Db::exec( $a, 'UPDATE workshop_events SET state = :state WHERE uid = :uid', [ 'state' => $state, 'uid' => $event['uid'] ] );
	\Nino\Modules\Crm\Db::close( $a );

	return (string) $event['uid'];
}

/**
 *	The first step by a visitor: the page for the token of the form, then the post
 *
 *	@param		string		$where
 *	@param		string		$uid
 *	@param		string		$address
 *	@param		array 		$o
 *
 *	@return 	array											The answer of the post: [ status, body, headers, app data, session ]
 */
function wsAsk( string $where, string $uid, string $address, array $o = [] ): array {

	$o['set'] = ( $o['set'] ?? [] ) + wsClock( wsOn( 0, '12:00' ) ) + [ './crm-workshops/sync' => true ];
	[ , , , , $session ] = wsVisit( $where, 'GET', '/events/'. $uid, [], $o );
	$o['session'] = $session;

	return wsVisit( $where, 'POST', '/events/'. $uid. '/signup', [ 'email' => $address ], $o );
}

/**
 *	The mails of the suite that are in the outbox, delivered: the transport of the suite takes them; the ones taken after $from
 *
 *	@param		string		$where
 *	@param		int				$from
 *
 *	@return 	array
 */
function wsMailsSince( string $where, int $from ): array {

	wsDeliver( $where, WS_T0 + 60 );

	return array_slice( $GLOBALS['wsMails'], $from );
}

/**
 *	What the outbox says of the mails under some keys
 *
 *	@param		string		$where
 *	@param		array 		$keys
 *	@param		int				$at
 *
 *	@return 	array											key => state
 */
function wsStates( string $where, array $keys, int $at ): array {

	$a = wsRequest( $where, null, [ './nino/mail/now' => $at ] );

	return \Nino\Mail::states( $a, $keys );
}

/**
 *	The token of the link in a mail
 *
 *	@param		array 		$mail
 *
 *	@return 	string										'' where there is none
 */
function wsTokenOf( array $mail ): string {

	return preg_match( '~/r/([A-Za-z0-9_-]{43})~', (string) ( $mail['body'] ?? '' ), $found ) === 1 ? $found[1] : '';
}

/**
 *	One post of the owner to /crm/api, with the session of an account that may manage the CRM
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		string		$action
 *	@param		array 		$data
 *	@param		array 		$o						set (what the request has before the modules start)
 *
 *	@return 	array											[ status, the answer as an array ]
 */
function wsOwner( string $where, array $session, string $action, array $data = [], array $o = [] ): array {

	$a = wsRequest( $where, $session, (array) ( $o['set'] ?? [] ) );
	$server = [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => \Nino\Csrf::getToken( $a ) ];
	$kept = $_SERVER;
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
	$_SERVER['REQUEST_TIME'] = time();
	$request = ninoVisit( $a, '/crm/api', 'POST', $server );
	$request['/nino/http/request']['body'] = json_encode( [ 'action' => $action, 'data' => $data ] );

	try {
		\Nino\Http::response( $a, $request );
	}
	finally {
		$_SERVER = $kept;
	}

	$body = $request['/nino/http/response']['body'] ?? null;

	return [ (int) $request['/nino/http/response']['statusCode'], is_array( $body ) === true ? json_decode( (string) json_encode( $body ), true ) : [] ];
}

/**
 *	Processes of their own that run each its code at the same moment: every one is at its line before any goes on, the code has the variables it is given and writes its result with wsResult()
 *
 *	@param		array 		$codes				The php of each process
 *	@param		array 		$vars					What the code has: name => value
 *
 *	@return 	array											The result of each process: what it passed to wsResult(), null for a process that died
 */
function wsRace( array $codes, array $vars ): array {

	$dir = sys_get_temp_dir(). '/nino-ws-race-'. bin2hex( random_bytes( 4 ) );
	mkdir( $dir );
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
				fwrite( STDERR, get_class( $e ). ': '. $e->getMessage(). "\n" );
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
 *	What a process of wsRace() answers
 *
 *	@param		mixed			$value
 *
 *	@return 	void
 */
function wsResult( mixed $value ): void {

	file_put_contents( $GLOBALS['wsDir']. '/result-'. $GLOBALS['wsChild'], json_encode( $value ) );
}

$GLOBALS['wsSandboxes'] = [];

// The kernel lets one visitor set off five mails an hour by default; the limits of the package are what the pins below look at, so the cap of the kernel is out of their way
$GLOBALS['wsSet'] = [ '/nino/mail/cap' => 100 ];
$NOW = wsClock( wsOn( 0, '12:00' ) );

[ $where, $sessions ] = wsWorld( 'public' );
$owner = $sessions['crm@example.org'];

// The text of the privacy policy of the portal: the second step asks the visitor to take note of it
$a = wsRequest( $where );
\Nino\Modules\Crm\Settings::set( $a, 'privacy_text', 'Wir speichern Name und Adresse.' );
\Nino\Modules\Crm\Db::close( $a );

$uid = wsMake( $where );
$draft = wsMake( $where, [ 'title' => 'Entwurf' ], 'draft' );
$other = wsMake( $where, [ 'title' => 'Anderes Event' ] );
$seen = [];

// --- The page of an event ---------------------------------------------------------------------------------------------------

[ $status, $html, $headers ] = wsVisit( $where, 'GET', '/events/'. $uid, [], [ 'set' => $NOW ] );
check( 'the page of an open event is 200 with its title, its form for the address and the seats', $status === 200 && str_contains( $html, 'Kurs Holz' ) === true && str_contains( $html, 'action="/events/'. $uid. '/signup"' ) === true && str_contains( $html, 'name="email"' ) === true );
check( 'the page carries noindex, no-referrer and no-store', ( $headers['X-Robots-Tag'] ?? '' ) === 'noindex, nofollow' && ( $headers['Referrer-Policy'] ?? '' ) === 'no-referrer' && str_contains( (string) ( $headers['Cache-Control'] ?? '' ), 'no-store' ) === true );
check( 'the head has the canonical address of the event, og:url and the description', preg_match( '~<link rel="canonical" href="https://[^"]*/events/'. $uid. '"~', $html ) === 1 && str_contains( $html, 'property="og:url"' ) === true && str_contains( $html, 'name="description"' ) === true );
check( 'the page has each tag of the head - the canonical address, og:url, the description, og:description - exactly once, inside the head', substr_count( $html, '<link rel="canonical"' ) === 1 && substr_count( $html, 'property="og:url"' ) === 1 && substr_count( $html, 'name="description"' ) === 1 && substr_count( $html, 'property="og:description"' ) === 1 && substr_count( (string) strstr( $html, '</head>', true ), 'og:url' ) === 1 );
check( 'the page has the token of the form in a hidden field and no gate of the portal', preg_match( '~<input[^>]*name="_csrf"~', $html ) === 1 && str_contains( $html, 'crm-portal-gate' ) === false );
check( 'no fill, no shortcode and no raw key is left in the page, though the text of the owner holds a fill and a shortcode: they stand as letters', str_contains( $html, '[[' ) === false && str_contains( $html, '[crm-workshops' ) === false && str_contains( $html, 'Your Company' ) === true && substr_count( $html, 'name="email"' ) === 1 );

[ $sd, $bd, $hd ] = wsVisit( $where, 'GET', '/events/'. $draft, [], [ 'set' => $NOW ] );
[ $sn, $bn, $hn ] = wsVisit( $where, 'GET', '/events/'. ( strtr( $draft, 'a', 'b' ) === $draft ? 'aaaaaaaaaaaaaaaa' : strtr( $draft, 'a', 'b' ) ), [], [ 'set' => $NOW ] );
check( 'a draft and a uid nobody has are the same 404, both noindex', $sd === 404 && $sn === 404 && $bd === $bn && ( $hd['X-Robots-Tag'] ?? '' ) === 'noindex, nofollow' && ( $hn['X-Robots-Tag'] ?? '' ) === 'noindex, nofollow' );
check( 'a path that is no event is the 404 of the site', wsVisit( $where, 'GET', '/events/xyz', [], [ 'set' => $NOW ] )[0] === 404 );
check( 'the page below /portal is not there without a host of the portal', wsVisit( $where, 'GET', '/portal/events/'. $uid, [], [ 'set' => $NOW ] )[0] === 404 );

// --- The first step ---------------------------------------------------------------------------------------------------------

$mails = count( $GLOBALS['wsMails'] );
[ $status, , $headers ] = wsAsk( $where, $uid, 'Anna@Example.org' );
check( 'the first step answers 303 to ?state=sent', $status === 303 && str_ends_with( (string) ( $headers['Location'] ?? '' ), '/events/'. $uid. '?state=sent' ) === true );
$rows = wsRows( $where, 'SELECT state, email, email_key FROM workshop_registrations' );
check( 'it made one pending registration with the address as typed and its key in lower case', count( $rows ) === 1 && $rows[0]['state'] === 'pending' && $rows[0]['email_key'] === 'anna@example.org' );
$sent = wsMailsSince( $where, $mails );
check( 'one mail went to the address with a link to the event and a link of 43 characters', count( $sent ) === 1 && $sent[0]['to'] === 'Anna@Example.org' && wsTokenOf( $sent[0] ) !== '' );
$token = wsTokenOf( $sent[0] ?? [] );
$states = wsStates( $where, [ 'crm-workshops/link-'. wsRows( $where, 'SELECT uid FROM workshop_registrations' )[0]['uid']. '-'. $NOW[\Nino\Modules\CrmWorkshops::CLOCK] ], WS_T0 + 60 );
check( 'the mail has the key link-<uid>-<moment> and was delivered', count( $states ) === 1 && reset( $states ) === 'sent' );

$mails = count( $GLOBALS['wsMails'] );
[ $status ] = wsAsk( $where, $uid, 'nobody@example.org', [ 'ip' => '10.0.0.9' ] );
[ $statusBad, , $hb ] = wsAsk( $where, $uid, 'not an address' );
check( 'an address that is none is told so on the page and makes no row', $statusBad === 303 && str_ends_with( (string) ( $hb['Location'] ?? '' ), '?state=invalid' ) === true && count( wsRows( $where, 'SELECT id FROM workshop_registrations' ) ) === 2 );
[ $statusTrap ] = wsVisit( $where, 'POST', '/events/'. $uid. '/signup', [ 'email' => 'bot@example.org', 'homepage' => 'x' ], [ 'set' => $NOW + [ './crm-workshops/sync' => true ], 'session' => wsVisit( $where, 'GET', '/events/'. $uid, [], [ 'set' => $NOW ] )[4] ] );
check( 'a filled honeypot is answered as everybody is and makes no row', $statusTrap === 303 && wsRows( $where, "SELECT id FROM workshop_registrations WHERE email_key = 'bot@example.org'" ) === [] );
[ $noToken ] = wsVisit( $where, 'POST', '/events/'. $uid. '/signup', [ 'email' => 'x@example.org' ], [ 'set' => $NOW + [ './crm-workshops/sync' => true ], 'token' => '' ] );
check( 'a post with no token of the session is 403 and makes no row', $noToken === 403 && wsRows( $where, "SELECT id FROM workshop_registrations WHERE email_key = 'x@example.org'" ) === [] );

// The limit of an address at one event is 3 an hour: the fourth try makes no mail, and the answer is the same
wsMailsSince( $where, 0 );
$mails = count( $GLOBALS['wsMails'] );
$answers = [];
for( $i = 0; $i < 5; $i++ )
	$answers[] = wsAsk( $where, $uid, 'many@example.org', [ 'ip' => '10.1.0.'. ( 20 + $i ), 'set' => [ \Nino\Modules\CrmWorkshops::CLOCK => $NOW[\Nino\Modules\CrmWorkshops::CLOCK] + 10 * ( $i + 1 ) ] ] )[0];
$count = count( wsMailsSince( $where, $mails ) );
check( 'five tries for one address make three mails and five equal answers', $count === 3 && count( array_unique( $answers ) ) === 1 && $answers[0] === 303 );

// --- The second step --------------------------------------------------------------------------------------------------------

$before = wsRows( $where, 'SELECT * FROM workshop_registrations ORDER BY id' );
[ $status, $html, $headers ] = wsVisit( $where, 'GET', '/events/'. $uid. '/r/'. $token, [], [ 'set' => $NOW ] );
check( 'the link shows the form of a person that is no client: the fields, the privacy policy and the terms', $status === 200 && str_contains( $html, 'name="street"' ) === true && str_contains( $html, 'name="privacy"' ) === true && str_contains( $html, 'name="terms"' ) === true );
check( 'the page of a link is canonical to the event, never cached, never sent on', str_contains( $html, 'href="https://example.com/events/'. $uid. '"' ) === true || preg_match( '~rel="canonical" href="[^"?]*/events/'. $uid. '"~', $html ) === 1 );
check( 'opening the link changes nothing', wsRows( $where, 'SELECT * FROM workshop_registrations ORDER BY id' ) === $before );
check( 'a link of another event, one that is none and one nobody has are the page of the event with the sentence, 404 and no data', wsVisit( $where, 'GET', '/events/'. $other. '/r/'. $token, [], [ 'set' => $NOW ] )[0] === 404 && wsVisit( $where, 'GET', '/events/'. $uid. '/r/'. str_repeat( 'A', 43 ), [], [ 'set' => $NOW ] )[0] === 404 && str_contains( wsVisit( $where, 'GET', '/events/'. $other. '/r/'. $token, [], [ 'set' => $NOW ] )[1], 'anna' ) === false );

// The escaping of what a person types: a bracket, a tag, a quote and a fill
// A division of the CRM exists, and the form posts it: the person makes no choice of it
$divisions = wsRequest( $where );
\Nino\Elements::save( $divisions, 'crm-divisions', 'alpha', 'de_DE', [ 'title' => 'Alpha', 'order' => 10 ], [ 'new' => true ] );
\Nino\Modules\Crm\Db::close( $divisions );
$typed = [ 'do' => 'complete', 'name' => 'A[b] <i>"x"</i> {{n}} [[/project/company/general/name]]', 'company' => 'F<b>', 'street' => 'Str 1', 'zip' => '12345', 'city' => 'Ort', 'country' => 'DE', 'terms' => '1', 'division' => 'alpha', 'terms_shown' => hash( 'sha256', 'Bitte pünktlich' ) ];
[ , , , , $session ] = wsVisit( $where, 'GET', '/events/'. $uid. '/r/'. $token, [], [ 'set' => $NOW ] );
[ $status, $html ] = wsVisit( $where, 'POST', '/events/'. $uid. '/r/'. $token, $typed, [ 'set' => $NOW, 'session' => $session ] );
check( 'a form without the box of the privacy policy is shown a second time with what was typed, escaped, and makes no sign-up', $status === 409 && str_contains( $html, 'aria-invalid' ) === true && str_contains( $html, '&lt;i&gt;' ) === true && str_contains( $html, '&#91;b]' ) === true && str_contains( $html, '<i>' ) === false && str_contains( $html, '[[/project' ) === false && wsRows( $where, "SELECT state FROM workshop_registrations WHERE email_key = 'anna@example.org'" )[0]['state'] === 'pending' );
$finish = $typed + [ 'privacy' => '1', 'privacy_shown' => hash( 'sha256', 'Wir speichern Name und Adresse.' ) ];
$pending = static fn(): array => wsRows( $where, "SELECT state, client_id FROM workshop_registrations WHERE email_key = 'anna@example.org'" );
[ $noToken ] = wsVisit( $where, 'POST', '/events/'. $uid. '/r/'. $token, $finish, [ 'set' => $NOW + [ './crm-workshops/sync' => true ], 'session' => $session, 'token' => '' ] );
check( 'the second step with no token of the session is 403: the sign-up stays pending and makes no client', $noToken === 403 && $pending() === [ [ 'state' => 'pending', 'client_id' => null ] ] && wsRows( $where, 'SELECT id FROM clients' ) === [] );
[ $crossed ] = wsVisit( $where, 'POST', '/events/'. $other. '/r/'. $token, $finish, [ 'set' => $NOW + [ './crm-workshops/sync' => true ], 'session' => $session ] );
check( 'the link of one event posted to the address of another event is the 404 and finishes nothing', $crossed === 404 && $pending() === [ [ 'state' => 'pending', 'client_id' => null ] ] && wsRows( $where, 'SELECT id FROM clients' ) === [] );
[ $status, $html ] = wsVisit( $where, 'POST', '/events/'. $uid. '/r/'. $token, $typed + [ 'privacy' => '1', 'privacy_shown' => hash( 'sha256', 'Wir speichern Name und Adresse.' ) ], [ 'set' => $NOW, 'session' => $session, 'ip' => '203.0.113.7', 'agent' => "Mozilla/5.0\t(X11)\n". str_repeat( 'x', 400 ) ] );
$mails = count( $GLOBALS['wsMails'] );
check( 'the form with both boxes finishes the sign-up: 303 to the page with ?state=done', $status === 303 );
$row = wsRows( $where, "SELECT * FROM workshop_registrations WHERE email_key = 'anna@example.org'" )[0] ?? [];
check( 'the registration is confirmed, has a client, the hashes of the texts shown, the time, the address and the browser', ( $row['state'] ?? '' ) === 'confirmed' && (int) ( $row['client_id'] ?? 0 ) > 0 && ( $row['terms_hash'] ?? '' ) === hash( 'sha256', 'Bitte pünktlich' ) && ( $row['privacy_hash'] ?? '' ) === hash( 'sha256', 'Wir speichern Name und Adresse.' ) && (int) ( $row['privacy_at'] ?? 0 ) > 0 && ( $row['ip'] ?? '' ) === '203.0.113.7' && ( $row['agent'] ?? '' ) === 'Mozilla/5.0 (X11) '. str_repeat( 'x', \Nino\Modules\Crm\Records::AGENT - 18 ) );
$a = wsRequest( $where );
$records = \Nino\Modules\Crm\Records::of( $a, (int) $row['client_id'], 'privacy' );
check( 'the proof of the privacy policy is a record of the client: the text shown, the address, the origin of the package', count( $records ) === 1 && $records[0]['shown'] === 'Wir speichern Name und Adresse.' && $records[0]['origin'] === 'crm-workshops' && $records[0]['member_email'] === 'Anna@Example.org' );
$client = \Nino\Modules\Crm\Clients::get( $a, (int) $row['client_id'] );
check( 'the client a sign-up makes has no division, whatever the form posted: the division of a client is the owner\'s', is_array( $client ) === true && $client['division'] === '' && \Nino\Modules\Crm\Divisions::known( $a, 'alpha' ) === true );
check( 'the client has the name as it was typed and the line of the logbook says signed-up', is_array( $client ) === true && $client['name'] === $typed['name'] && \Nino\Modules\Crm\Logbook::find( $a, 'crm-workshops', 'signed-up', [ 'ref' => (string) $row['uid'] ] ) !== [] );
$sent = wsMailsSince( $where, $mails - 0 );
$confirmed = array_values( array_filter( $sent, static fn( array $m ): bool => str_starts_with( (string) $m['subject'], $inSubject ) === true ) );
check( 'one mail of the sign-up went out, with the link to the state and the name as text: the tag is escaped, the bracket is a letter of a finished mail', trim( $inSubject ) !== '' && str_contains( (string) $words['[[/feature/crm-workshops/mail/confirmed-subject]]'], '{title}' ) && count( $confirmed ) === 1 && wsTokenOf( $confirmed[0] ) !== '' && str_contains( $confirmed[0]['body'], '&lt;i&gt;' ) === true && str_contains( $confirmed[0]['body'], '<i>' ) === false );

// The same link finished a second time: nothing new
$registrations = count( wsRows( $where, 'SELECT id FROM workshop_registrations' ) );
$mails = count( $GLOBALS['wsMails'] );
[ $status ] = wsVisit( $where, 'POST', '/events/'. $uid. '/r/'. $token, $typed + [ 'privacy' => '1', 'privacy_shown' => hash( 'sha256', 'Wir speichern Name und Adresse.' ) ], [ 'set' => $NOW, 'session' => $session ] );
check( 'finishing the same link twice makes no second registration, no second client and no second mail', $status === 303 && count( wsRows( $where, 'SELECT id FROM workshop_registrations' ) ) === $registrations && count( wsRows( $where, 'SELECT id FROM clients' ) ) === 1 && wsMailsSince( $where, $mails ) === [] );

// A link that has run out is the same 404 as a link nobody has: asked for at the end of the suite's day, read three days later
$mails = count( $GLOBALS['wsMails'] );
wsAsk( $where, $uid, 'late@example.org' );
$lateToken = wsTokenOf( wsMailsSince( $where, $mails )[0] ?? [] );
[ , , , , $lateSession ] = wsVisit( $where, 'GET', '/events/'. $uid, [], [ 'set' => $NOW ] );
[ $lateStatus ] = wsVisit( $where, 'POST', '/events/'. $uid. '/r/'. $lateToken, $finish, [ 'set' => wsClock( wsOn( 3, '12:00' ) ) + [ './crm-workshops/sync' => true ], 'session' => $lateSession ] );
check( 'a link that has run out is the 404 for a post too: the row stays pending, no client, no mail', $lateStatus === 404 && wsRows( $where, "SELECT state FROM workshop_registrations WHERE email_key = 'late@example.org'" ) === [ [ 'state' => 'pending' ] ] && count( wsRows( $where, 'SELECT id FROM clients' ) ) === 1 && wsMailsSince( $where, count( $GLOBALS['wsMails'] ) ) === [] );
check( 'a link that has run out is the same 404', $lateToken !== '' && wsVisit( $where, 'GET', '/events/'. $uid. '/r/'. $lateToken, [], [ 'set' => wsClock( wsOn( 3, '12:00' ) ) ] )[0] === 404 );

// --- The state, the cancellation, the move up ---------------------------------------------------------------------------------

$stateToken = wsTokenOf( $confirmed[0] );
[ $status, $html ] = wsVisit( $where, 'GET', '/events/'. $uid. '/r/'. $stateToken, [], [ 'set' => $NOW ] );
check( 'the link of the mail shows the state and the cancellation', $status === 200 && str_contains( $html, 'name="do" value="cancel"' ) === true );
[ , , , , $session ] = wsVisit( $where, 'GET', '/events/'. $uid. '/r/'. $stateToken, [], [ 'set' => $NOW ] );
[ $noToken ] = wsVisit( $where, 'POST', '/events/'. $uid. '/r/'. $stateToken, [ 'do' => 'cancel' ], [ 'set' => $NOW + [ './crm-workshops/sync' => true ], 'session' => $session, 'token' => '' ] );
check( 'the cancellation with no token of the session is 403 and cancels nothing', $noToken === 403 && wsRows( $where, "SELECT state FROM workshop_registrations WHERE email_key = 'anna@example.org'" )[0]['state'] === 'confirmed' );
[ $status, , $headers ] = wsVisit( $where, 'POST', '/events/'. $uid. '/r/'. $stateToken, [ 'do' => 'cancel' ], [ 'set' => $NOW, 'session' => $session ] );
check( 'the cancellation is 303 to ?state=cancelled and the registration is cancelled', $status === 303 && str_ends_with( (string) ( $headers['Location'] ?? '' ), '?state=cancelled' ) === true && wsRows( $where, "SELECT state FROM workshop_registrations WHERE email_key = 'anna@example.org'" )[0]['state'] === 'cancelled' );

[ $status, $html ] = wsVisit( $where, 'GET', '/events/'. $uid, [], [ 'set' => wsClock( wsOn( 14, '13:00' ) ) ] );
check( 'past the last day to sign up the page says so and has no form', $status === 200 && str_contains( $html, 'name="email"' ) === false );

// --- The words of the owner on the page -----------------------------------------------------------------------------------

$wordsUid = wsMake( $where, [ 'title' => 'T <i>[[/project/company/general/name]]</i>', 'description' => "Erste <b>Zeile</b> {{x}}\n\nZweite [crm-workshops-action] Zeile", 'location' => 'Ort "<u>"', 'terms' => 'Regeln <s>[x]</s>' ] );
[ $status, $html ] = wsVisit( $where, 'GET', '/events/'. $wordsUid, [], [ 'set' => $NOW ] );
check( 'the title, the paragraphs, the place and the terms of the owner are text: tags are escaped, a bracket is no call, a paragraph is a paragraph of its own', $status === 200 && str_contains( $html, '<b>' ) === false && str_contains( $html, '<u>' ) === false && str_contains( $html, '<s>' ) === false && str_contains( $html, '&lt;b&gt;Zeile&lt;/b&gt;' ) === true && substr_count( $html, 'name="email"' ) === 1 && str_contains( $html, 'T &lt;i&gt;&#91;&#91;/project/company/general/name]]&lt;/i&gt;' ) === true );

// --- The banner ------------------------------------------------------------------------------------------------------------

$bannerUid = wsMake( $where, [ 'title' => 'Mit Bild', 'image_alt' => 'Ein "Bild" <b>[x]</b>' ] );
$a = wsRequest( $where );
$picture = imagecreatetruecolor( 1700, 800 );
imagefill( $picture, 0, 0, imagecolorallocate( $picture, 90, 120, 200 ) );
ob_start();
imagepng( $picture );
$staged = \Nino\Modules\CrmWorkshops\Banner::stage( $a, $bannerUid, (string) ob_get_clean() );
$staged !== false && \Nino\Modules\CrmWorkshops\Banner::publish( $a, $staged );
$staged !== false && \Nino\Modules\Crm\Db::exec( $a, 'UPDATE workshop_events SET image = :image WHERE uid = :uid', [ 'image' => $staged['image'], 'uid' => $bannerUid ] );
\Nino\Modules\Crm\Db::close( $a );
[ $status, $html ] = wsVisit( $where, 'GET', '/events/'. $bannerUid, [], [ 'set' => $NOW ] );
check( 'the banner of an event is drawn with its sizes and its text for those who cannot see it, as text, and is the picture of the sharing', $status === 200 && preg_match( '~<img[^>]*srcset="[^"]+ \d+w[^"]*"[^>]*alt="Ein &quot;Bild&quot; &lt;b&gt;&#91;x]&lt;/b&gt;"~', $html ) === 1 && preg_match( '~<meta property="og:image" content="https://example.org/[^"]+"~', $html ) === 1 );
check( 'the banner is the picture of the sharing once, as og:image and twitter:image, and every tag of the head stands once', substr_count( $html, 'property="og:image"' ) === 1 && substr_count( $html, 'name="twitter:image"' ) === 1 && substr_count( $html, '<link rel="canonical"' ) === 1 && substr_count( $html, 'name="description"' ) === 1 );

// --- The probes of the public side ------------------------------------------------------------------------------------------

// A person that is a client is shown as a first name and an initial and nothing else of what the CRM knows of her
$a = wsRequest( $where, $sessions['admin@example.org'] );
\Nino\Modules\Crm\Clients::add( $a, [ 'name' => 'Karla Mustermann', 'email' => 'karla@example.org', 'street' => 'Geheimweg 7', 'zip' => '12345', 'city' => 'Ort', 'country' => 'DE' ] );
\Nino\Modules\Crm\Db::close( $a );
$mails = count( wsMailsSince( $where, 0 ) ) * 0 + count( $GLOBALS['wsMails'] );
wsAsk( $where, $uid, 'karla@example.org', [ 'ip' => '10.4.0.1' ] );
$karla = wsTokenOf( wsMailsSince( $where, $mails )[0] ?? [] );
[ $status, $html ] = wsVisit( $where, 'GET', '/events/'. $uid. '/r/'. $karla, [], [ 'set' => $NOW ] );
check( 'the page of the link of an address that is a client shows the first name and the initial and nothing else of the client: no surname, no street, no place, no field to type them in', $status === 200 && str_contains( $html, 'Karla M.' ) === true && str_contains( $html, 'Mustermann' ) === false && str_contains( $html, 'Geheimweg' ) === false && str_contains( $html, 'name="street"' ) === false && str_contains( $html, 'karla@example.org' ) === false );

// An address that two clients have: the first client, by the lowest id, is the one shown and the one that signs up; the other is left as it is
$a = wsRequest( $where, $sessions['admin@example.org'] );
$first = \Nino\Modules\Crm\Clients::get( $a, (int) wsRows( $where, "SELECT id FROM clients WHERE email = 'karla@example.org' ORDER BY id" )[0]['id'] );
$second = \Nino\Modules\Crm\Clients::add( $a, [ 'name' => 'Karl Zweitens', 'email' => 'karla@example.org', 'street' => 'Zweiweg 2', 'zip' => '54321', 'city' => 'Anderort', 'country' => 'DE' ] );
\Nino\Modules\Crm\Db::close( $a );
$secondRow = wsRows( $where, "SELECT * FROM clients WHERE name = 'Karl Zweitens'" );
[ $status, $html ] = wsVisit( $where, 'GET', '/events/'. $uid. '/r/'. $karla, [], [ 'set' => $NOW ] );
[ , , , , $session ] = wsVisit( $where, 'GET', '/events/'. $uid. '/r/'. $karla, [], [ 'set' => $NOW ] );
[ $done ] = wsVisit( $where, 'POST', '/events/'. $uid. '/r/'. $karla, [ 'do' => 'complete', 'terms' => '1', 'terms_shown' => hash( 'sha256', 'Bitte pünktlich' ), 'privacy' => '1', 'privacy_shown' => hash( 'sha256', 'Wir speichern Name und Adresse.' ) ], [ 'set' => $NOW, 'session' => $session ] );
$karlaRow = wsRows( $where, "SELECT client_id, state FROM workshop_registrations WHERE email_key = 'karla@example.org'" )[0] ?? [];
check( 'an address of two clients is the first client by the lowest id: the page shows only that first name, the sign-up joins that client, the other is not touched and no client is made', $status === 200 && str_contains( $html, 'Karla M.' ) === true && str_contains( $html, 'Zweitens' ) === false && $done === 303 && ( $karlaRow['state'] ?? '' ) === 'confirmed' && (int) ( $karlaRow['client_id'] ?? 0 ) === (int) $first['id'] && (int) $first['id'] < (int) ( $secondRow[0]['id'] ?? 0 ) && wsRows( $where, "SELECT * FROM clients WHERE name = 'Karl Zweitens'" ) === $secondRow && count( wsRows( $where, "SELECT id FROM clients WHERE email = 'karla@example.org'" ) ) === 2 );
$a = wsRequest( $where );
$karlaRecords = \Nino\Modules\Crm\Records::of( $a, (int) $first['id'], 'privacy' );
check( 'the proof of the privacy policy of a client that signs up has the name of the client where the form had none', count( $karlaRecords ) === 1 && ( $karlaRecords[0]['member_name'] ?? '' ) === 'Karla M.' );

// The limit of a visitor is half the cap of the outbox for confirmations of a network: the first try over it makes no row, and the answer is the same
$perVisitor = \Nino\Mail::CONFIRM_NET_CAP >> 1;
wsMailsSince( $where, 0 );
$mails = count( $GLOBALS['wsMails'] );
$rows = count( wsRows( $where, 'SELECT id FROM workshop_registrations' ) );
$answers = [];

for( $i = 0; $i < $perVisitor + 2; $i++ )
	$answers[] = wsAsk( $where, $uid, 'visitor'. $i. '@example.org', [ 'ip' => '10.5.0.1', 'set' => [ \Nino\Modules\CrmWorkshops::CLOCK => $NOW[\Nino\Modules\CrmWorkshops::CLOCK] + 20 * $i ] ] )[0];

check( 'two tries over the limit from one address of the network make rows and mails only up to the limit, and all answers are equal', count( wsRows( $where, 'SELECT id FROM workshop_registrations' ) ) === $rows + $perVisitor && count( wsMailsSince( $where, $mails ) ) === $perVisitor && $answers === array_fill( 0, $perVisitor + 2, 303 ) );

// The limit of a mailbox is 6 in an hour over all events, and the "+tag" is the same mailbox: three events with three tries each make six mails
$third = wsMake( $where, [ 'title' => 'Dritter' ] );
$mails = count( $GLOBALS['wsMails'] );
$rows = count( wsRows( $where, 'SELECT id FROM workshop_registrations' ) );

foreach( [ $uid, $other, $third ] as $at => $event )
	foreach( [ 'box@example.org', 'box+a@example.org', 'BOX+b@example.org' ] as $n => $address )
		wsAsk( $where, $event, $address, [ 'ip' => '10.6.'. $at. '.'. $n, 'set' => [ \Nino\Modules\CrmWorkshops::CLOCK => $NOW[\Nino\Modules\CrmWorkshops::CLOCK] + 30 * ( $at * 3 + $n ) ] ] );

check( 'nine tries for one mailbox at three events make six mails, no more', count( wsMailsSince( $where, $mails ) ) === 6 );

// Every answer of the page is marked: the page, the 303, the 403, the 404 of a link and the 404 of a draft
$trap = [];
$trap[] = wsVisit( $where, 'GET', '/events/'. $uid, [], [ 'set' => $NOW ] )[2];
$trap[] = wsAsk( $where, $uid, 'marked@example.org', [ 'ip' => '10.7.0.1' ] )[2];
$trap[] = wsVisit( $where, 'POST', '/events/'. $uid. '/signup', [ 'email' => 'x@example.org' ], [ 'set' => $NOW, 'token' => '' ] )[2];
$trap[] = wsVisit( $where, 'GET', '/events/'. $uid. '/r/'. str_repeat( 'B', 43 ), [], [ 'set' => $NOW ] )[2];
$trap[] = wsVisit( $where, 'GET', '/events/'. $draft, [], [ 'set' => $NOW ] )[2];
$trap[] = wsVisit( $where, 'GET', '/events/zzzzzzzzzzzzzzzz', [], [ 'set' => $NOW ] )[2];
check( 'every answer under the path says noindex, whatever its status', array_filter( $trap, static fn( array $headers ): bool => ( $headers['X-Robots-Tag'] ?? '' ) !== 'noindex, nofollow' ) === [] );

// The same link finished by two processes at the same moment: one registration, one client, one mail, one proof
$once = [];
$big = wsMake( $where, [ 'title' => 'Gross', 'capacity' => 50 ] );

for( $round = 0; $round < 4; $round++ ) {

	$address = 'twice'. $round. '@example.org';
	wsMailsSince( $where, 0 );
	$mails = count( $GLOBALS['wsMails'] );
	wsAsk( $where, $big, $address, [ 'ip' => '10.8.0.'. $round ] );
	$link = wsTokenOf( wsMailsSince( $where, $mails )[0] ?? [] );
	[ , , , , $session ] = wsVisit( $where, 'GET', '/events/'. $big. '/r/'. $link, [], [ 'set' => $NOW ] );
	$mails = count( $GLOBALS['wsMails'] );
	$fields = [ 'do' => 'complete', 'name' => 'Zwei '. $round, 'street' => 'Str 1', 'zip' => '12345', 'city' => 'Ort', 'country' => 'DE', 'terms' => '1', 'terms_shown' => hash( 'sha256', 'Bitte pünktlich' ), 'privacy' => '1', 'privacy_shown' => hash( 'sha256', 'Wir speichern Name und Adresse.' ) ];
	$code = '[ $s ] = wsVisit( $where, "POST", "/events/". $big. "/r/". $link, $fields, [ "set" => $NOW, "session" => $session ] ); wsResult( [ $s ] );';
	wsRace( [ $code, $code ], compact( 'where', 'big', 'link', 'fields', 'NOW', 'session' ) );
	$row = wsRows( $where, 'SELECT * FROM workshop_registrations WHERE email_key = :key', [ 'key' => $address ] );
	$a = wsRequest( $where );
	$records = count( \Nino\Modules\Crm\Records::of( $a, (int) ( $row[0]['client_id'] ?? 0 ), 'privacy' ) );
	\Nino\Modules\Crm\Db::close( $a );
	$told = array_filter( wsMailsSince( $where, $mails ), static fn( array $m ): bool => $m['to'] === $address && str_starts_with( (string) $m['subject'], $inSubject ) === true );
	$once[] = count( $row ) === 1 && $row[0]['state'] === 'confirmed' && count( wsRows( $where, 'SELECT id FROM clients WHERE email = :email', [ 'email' => $address ] ) ) === 1 && $records === 1 && count( $told ) === 1;
}

check( 'a link finished by two processes at the same moment makes one registration, one client, one proof and one mail - in each of four rounds', $once === [ true, true, true, true ] );

// A link mail that was not delivered before its link ran out is dropped by the outbox: it is worth nothing then
wsMailsSince( $where, 0 );
$mails = count( $GLOBALS['wsMails'] );
wsAsk( $where, $big, 'late-mail@example.org', [ 'ip' => '10.9.0.1' ] );
$late = wsDeliver( $where, WS_T0 + 172800 + 3600 );
$warned = ninoWarnings();
check( 'a link mail that waits longer than the link lives is not delivered, and the outbox says it lapsed', $late['delivered'] === 0 && count( $GLOBALS['wsMails'] ) === $mails && count( $warned ) === 1 && str_contains( (string) $warned[0], 'lapsed' ) === true );

// --- The owner: the address of an event and a new link --------------------------------------------------------------------

[ , $listed ] = wsOwner( $where, $owner, 'crm-workshops/get', [ 'uid' => $uid ], [ 'set' => $NOW ] );
[ , $listedDraft ] = wsOwner( $where, $owner, 'crm-workshops/get', [ 'uid' => $draft ], [ 'set' => $NOW ] );
check( 'the owner is told the public address of an event that is not a draft, and none for a draft', ( $listed['event']['public_url'] ?? $listed['public_url'] ?? null ) === 'https://example.org/events/'. $uid && ( $listedDraft['event']['public_url'] ?? $listedDraft['public_url'] ?? null ) === '' );
wsAsk( $where, $uid, 'resend@example.org', [ 'ip' => '10.2.0.1' ] );
$pending = wsRows( $where, "SELECT uid FROM workshop_registrations WHERE email_key = 'resend@example.org'" )[0]['uid'] ?? '';
wsMailsSince( $where, 0 );
$mails = count( $GLOBALS['wsMails'] );
[ $status, $answer ] = wsOwner( $where, $owner, 'crm-workshops/participant-resend', [ 'uid' => $uid, 'id' => $pending ], [ 'set' => $NOW + [ './nino/mail/now' => WS_T0 ] ] );
$resent = wsMailsSince( $where, $mails );
check( 'a new link is mailed to a person that has not finished: one mail, a link of 43 characters, the answer says one was queued', $status === 200 && ( $answer['mailed'] ?? null ) === 1 && count( $resent ) === 1 && wsTokenOf( $resent[0] ) !== '' );
[ $status ] = wsOwner( $where, $owner, 'crm-workshops/participant-resend', [ 'uid' => $uid, 'id' => 'nobody' ], [ 'set' => $NOW ] );
check( 'a sign-up that is none is the 404 for a new link', $status === 404 );
[ $status, $answer ] = wsOwner( $where, $owner, 'crm-workshops/participant-resend', [ 'uid' => $uid, 'id' => $pending, 'mail' => 'no' ], [ 'set' => $NOW ] );
check( 'a word that is no yes or no is the 400 for a new link too, and no mail is made', $status === 400 && ( $answer['code'] ?? $answer['error']['code'] ?? '' ) !== '' );

// --- The project with a host of its own for the portal ---------------------------------------------------------------------

[ $hosted ] = wsWorld( 'hosted' );
$a = wsRequest( $hosted );
\Nino\Modules\Crm\Settings::set( $a, 'portal_host', 'portal.example.org' );
\Nino\Modules\Crm\Db::close( $a );
$hostedUid = wsMake( $hosted );
$onPortal = [ 'set' => $NOW, 'host' => 'portal.example.org' ];
$onSite = [ 'set' => $NOW, 'host' => 'example.org' ];
[ $status, $html, $headers ] = wsVisit( $hosted, 'GET', '/events/'. $hostedUid, [], $onPortal );
check( 'on the host of the portal the page of an event is there, noindex, with the canonical address on that host', $status === 200 && str_contains( $html, 'Kurs Holz' ) === true && ( $headers['X-Robots-Tag'] ?? '' ) === 'noindex, nofollow' && str_contains( $html, 'rel="canonical" href="https://portal.example.org/events/'. $hostedUid. '"' ) === true );
[ $status, , $headers ] = wsVisit( $hosted, 'GET', '/events/'. $hostedUid, [], $onSite );
check( 'on the host of the site the address of an event is sent to the host of the portal with a 301', $status === 301 && str_starts_with( (string) ( $headers['Location'] ?? '' ), 'https://portal.example.org/' ) === true && str_ends_with( (string) ( $headers['Location'] ?? '' ), '/events/'. $hostedUid ) === true );
[ $status, , $headers ] = wsVisit( $hosted, 'GET', '/portal/events/'. $hostedUid, [], $onSite );
check( 'on the host of the site the path below /portal is not a page there: it is sent on to the host of the portal', $status === 301 && ( $headers['Location'] ?? '' ) === 'https://portal.example.org/events/'. $hostedUid );
$mails = count( $GLOBALS['wsMails'] );
[ $status ] = wsAsk( $hosted, $hostedUid, 'host@example.org', $onPortal + [ 'ip' => '10.3.0.1' ] );
$sent = wsMailsSince( $hosted, $mails );
check( 'the first step on the host of the portal makes one mail whose link is on that host', $status === 303 && count( $sent ) === 1 && str_contains( (string) $sent[0]['body'], 'https://portal.example.org/' ) === true && wsTokenOf( $sent[0] ) !== '' );

// --- The project without the portal -----------------------------------------------------------------------------------------

[ $bare, $bareSessions ] = wsWorld( 'bare', [ 'crm', 'crm-workshops' ] );
$bareUid = wsMake( $bare );
check( 'without the portal no route of the public side is there: the address of an event is the 404 of the site', wsVisit( $bare, 'GET', '/events/'. $bareUid, [], [ 'set' => $NOW ] )[0] === 404 );
check( 'without the portal no first step is answered', wsVisit( $bare, 'POST', '/events/'. $bareUid. '/signup', [ 'email' => 'a@example.org' ], [ 'set' => $NOW ] )[0] !== 303 && wsRows( $bare, 'SELECT id FROM workshop_registrations' ) === [] );
[ $statusGet, $bareEvent ] = wsOwner( $bare, $bareSessions['crm@example.org'], 'crm-workshops/get', [ 'uid' => $bareUid ], [ 'set' => $NOW ] );
[ $statusResend, $answerResend ] = wsOwner( $bare, $bareSessions['crm@example.org'], 'crm-workshops/participant-resend', [ 'uid' => $bareUid, 'id' => 'x' ], [ 'set' => $NOW ] );
check( 'without the portal the owner is told no public address and the action of a new link is not there', $statusGet === 200 && ( $bareEvent['event']['public_url'] ?? $bareEvent['public_url'] ?? null ) === '' && $statusResend === 404 && ( $answerResend['code'] ?? '' ) === 'action' );

// --- A class behind one router ----------------------------------------------------------------------------------------------

// The mails a sign-up sends to the address a visitor typed, or a link proved, are confirmations to the outbox: they do not count against the five mails an hour a network may set off, but against the cap of their own (\Nino\Mail::CONFIRM_NET_CAP) for the link, the
// confirmation and the cancellation of all its people together. The network of this part has the five of the kind CLIENT spent, so that a mail of that kind would be refused
$GLOBALS['wsSet'] = [ '/nino/mail/cap' => 5 ];
[ $class ] = wsWorld( 'class' );

$classSpend = static function( string $ip ) use ( $class ): bool {

	$_SERVER['REMOTE_ADDR'] = $ip;
	$a = wsRequest( $class );

	for( $i = 0; $i < 5; $i++ )
		\Nino\Mail::queue( $a, [ 'to' => 'fill'. $i. '@example.org', 'subject' => 'Fill', 'body' => 'Fill' ], \Nino\Mail::CLIENT, 'fill/'. str_replace( '.', '-', $ip ). '-'. $i );

	$spent = \Nino\Mail::queue( $a, [ 'to' => 'fill9@example.org', 'subject' => 'Fill', 'body' => 'Fill' ], \Nino\Mail::CLIENT, 'fill/'. str_replace( '.', '-', $ip ). '-9' ) === '' && ( $a['./nino/mail/ratelimited'] ?? false ) === true;
	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
	\Nino\Modules\Crm\Db::close( $a );

	return $spent;
};
$classWaiting = static function() use ( $class ): array {

	$a = wsRequest( $class );
	$state = \Nino\MailQueue::decode( (string) @file_get_contents( \Nino\Filesystem::path( $a, \Nino\MailQueue::WAITING ) ) );
	\Nino\Modules\Crm\Db::close( $a );

	return is_array( $state ) === true ? array_values( (array) ( $state['waiting'] ?? [] ) ) : [];
};
$classMailsTo = static fn( int $from, string $address ): array => array_values( array_filter( wsMailsSince( $GLOBALS['class'], $from ), static fn( array $mail ): bool => $mail['to'] === $address ) );
$classFinish = static function( string $uid, string $token, string $ip ) use ( $class, $NOW ): array {

	$set = [ 'set' => $NOW + [ './crm-workshops/sync' => true ], 'ip' => $ip ];
	[ , , , , $session ] = wsVisit( $class, 'GET', '/events/'. $uid. '/r/'. $token, [], $set );

	return wsVisit( $class, 'POST', '/events/'. $uid. '/r/'. $token, [ 'do' => 'complete', 'name' => 'Person', 'company' => '', 'street' => 'Str 1', 'zip' => '12345', 'city' => 'Ort', 'country' => 'DE', 'terms' => '1', 'terms_shown' => hash( 'sha256', 'Bitte pünktlich' ), 'privacy' => '1', 'privacy_shown' => hash( 'sha256', 'Wir speichern Name und Adresse.' ) ], $set + [ 'session' => $session ] );
};

$GLOBALS['class'] = $class;
$classUid = wsMake( $class, [ 'capacity' => 50 ] );
$router = [ 'ip' => '10.4.0.1' ];
$classSpent = $classSpend( '10.4.0.1' );
check( 'the network of the class has spent its five mails of a visitor: a sixth of the kind CLIENT is refused over the cap', $classSpent === true );

// As many people as the cap allows a network in tries ask for their link first, then all of them finish: each has a link and a confirmation, whatever the order
$classMails = count( $GLOBALS['wsMails'] );
$classAnswers = [];

for( $i = 1; $i <= $perVisitor; $i++ ) {
	$classAnswer = wsAsk( $class, $classUid, sprintf( 'class%02d@example.org', $i ), $router );
	$classAnswers[] = [ $classAnswer[0], $classAnswer[2]['Location'] ?? '' ];
}

$classStored = array_values( array_filter( $classWaiting(), static fn( array $entry ): bool => str_starts_with( (string) $entry['to'], 'class' ) ) );
$classLinks = array_values( array_filter( wsMailsSince( $class, $classMails ), static fn( array $mail ): bool => str_starts_with( $mail['to'], 'class' ) ) );
check( 'the people behind one router, as many as the network has tries, each get a registration and a mail with their link, where the outbox allows a network five mails of a visitor an hour', count( wsRows( $class, 'SELECT id FROM workshop_registrations' ) ) === $perVisitor && count( $classLinks ) === $perVisitor && count( array_unique( array_column( $classLinks, 'to' ) ) ) === $perVisitor && count( array_filter( $classLinks, static fn( array $mail ): bool => wsTokenOf( $mail ) !== '' ) ) === $perVisitor && count( array_unique( $classAnswers, SORT_REGULAR ) ) === 1 );
check( 'the mails of the sign-ups wait in the outbox as mails of the kind CLIENT, which is how it stores a confirmation', count( $classStored ) === $perVisitor && array_unique( array_column( $classStored, 'kind' ) ) === [ 'client' ] );

$classMails = count( $GLOBALS['wsMails'] );
$classDone = [];

foreach( $classLinks as $mail )
	$classDone[] = $classFinish( $classUid, wsTokenOf( $mail ), '10.4.0.1' )[0];

$classConfirmed = wsMailsSince( $class, $classMails );
check( 'the same people finish their sign-ups and each gets the confirmation with the link to the state, so that the link and the confirmation of all of them are the mails of the cap of the network', $classDone === array_fill( 0, $perVisitor, 303 ) && count( wsRows( $class, "SELECT id FROM workshop_registrations WHERE state = 'confirmed'" ) ) === $perVisitor && count( $classConfirmed ) === $perVisitor && count( array_unique( array_column( $classConfirmed, 'to' ) ) ) === $perVisitor && count( array_filter( $classConfirmed, static fn( array $mail ): bool => wsTokenOf( $mail ) !== '' ) ) === $perVisitor && 2 * $perVisitor === \Nino\Mail::CONFIRM_NET_CAP );

$classMails = count( $GLOBALS['wsMails'] );
$classOver = wsAsk( $class, $classUid, sprintf( 'class%02d@example.org', $perVisitor + 1 ), $router );
$classOverNext = wsAsk( $class, $classUid, sprintf( 'class%02d@example.org', $perVisitor + 2 ), $router );
check( 'the first try of that network over its limit makes no registration and no mail, and is answered as the first was - and so is the next one', [ $classOver[0], $classOver[2]['Location'] ?? '' ] === $classAnswers[0] && [ $classOverNext[0], $classOverNext[2]['Location'] ?? '' ] === $classAnswers[0] && wsRows( $class, "SELECT id FROM workshop_registrations WHERE email_key IN ( '". sprintf( 'class%02d@example.org', $perVisitor + 1 ). "', '". sprintf( 'class%02d@example.org', $perVisitor + 2 ). "' )" ) === [] && wsMailsSince( $class, $classMails ) === [] );
wsAsk( $class, $classUid, 'other@example.org', [ 'ip' => '10.4.0.2' ] );
check( 'a network that has not asked yet is not held back by the full one: a registration and a mail', count( wsRows( $class, "SELECT id FROM workshop_registrations WHERE email_key = 'other@example.org'" ) ) === 1 && count( wsMailsSince( $class, $classMails ) ) === 1 );

// The whole life of a sign-up in a network that has spent its mails of the kind CLIENT: the link, the confirmation and the cancellation are mailed
$lifeNet = [ 'ip' => '10.8.0.1' ];
$classSpend( '10.8.0.1' );
$classMails = count( $GLOBALS['wsMails'] );
wsAsk( $class, $classUid, 'life@example.org', $lifeNet );
$classLink = $classMailsTo( $classMails, 'life@example.org' );
check( 'the link of the first step is mailed to a network that has spent its five mails of a visitor', count( $classLink ) === 1 && wsTokenOf( $classLink[0] ) !== '' );

$classMails = count( $GLOBALS['wsMails'] );
[ $classDoneOne ] = $classFinish( $classUid, wsTokenOf( $classLink[0] ?? [] ), '10.8.0.1' );
$classConfirmedOne = $classMailsTo( $classMails, 'life@example.org' );
check( 'the confirmation of the second step is mailed to that network too, with the link to the state of the sign-up', $classDoneOne === 303 && wsRows( $class, "SELECT state FROM workshop_registrations WHERE email_key = 'life@example.org'" ) === [ [ 'state' => 'confirmed' ] ] && count( $classConfirmedOne ) === 1 && wsTokenOf( $classConfirmedOne[0] ) !== '' );

$classMails = count( $GLOBALS['wsMails'] );
$classSet = [ 'set' => $NOW + [ './crm-workshops/sync' => true ] ] + $lifeNet;
[ , , , , $classSession ] = wsVisit( $class, 'GET', '/events/'. $classUid. '/r/'. wsTokenOf( $classConfirmedOne[0] ?? [] ), [], $classSet );
[ $classCancelled ] = wsVisit( $class, 'POST', '/events/'. $classUid. '/r/'. wsTokenOf( $classConfirmedOne[0] ?? [] ), [ 'do' => 'cancel' ], $classSet + [ 'session' => $classSession ] );
check( 'the cancellation by the participant is mailed to that network too', $classCancelled === 303 && wsRows( $class, "SELECT state FROM workshop_registrations WHERE email_key = 'life@example.org'" ) === [ [ 'state' => 'cancelled' ] ] && count( $classMailsTo( $classMails, 'life@example.org' ) ) === 1 );

// The mail to the person who moves up is for another person's address: it is of the kind CLIENT and is not held to the cap of the network for confirmations. The network of this part has used that cap up
$moveUid = wsMake( $class, [ 'title' => 'Nachrücken', 'capacity' => 1 ] );
$moveFolk = [];

foreach( [ 'seat@example.org' => '10.9.1.1', 'wait@example.org' => '10.9.1.2' ] as $address => $ip ) {
	$classMails = count( $GLOBALS['wsMails'] );
	wsAsk( $class, $moveUid, $address, [ 'ip' => $ip ] );
	$moveLink = $classMailsTo( $classMails, $address );
	$classMails = count( $GLOBALS['wsMails'] );
	$classFinish( $moveUid, wsTokenOf( $moveLink[0] ?? [] ), $ip );
	$moveFolk[$address] = $classMailsTo( $classMails, $address )[0] ?? [];
}

$_SERVER['REMOTE_ADDR'] = '10.9.0.1';
$a = wsRequest( $class );

// The mails wait in the outbox for as many places as the cap of a network is large, and a full outbox refuses a mail before the cap is asked: the transport takes them in rounds of ten, so that the cap is what refuses
for( $i = 0; $i < \Nino\Mail::CONFIRM_NET_CAP; $i++ ) {

	\Nino\Mail::queue( $a, [ 'to' => 'burn'. $i. '@example.org', 'subject' => 'Burn', 'body' => 'Burn' ], \Nino\Mail::CONFIRM, 'burn/'. $i );
	$i % 10 === 9 && wsDeliver( $class, WS_T0 + 60 );
}

$burnt = \Nino\Mail::queue( $a, [ 'to' => 'burn99@example.org', 'subject' => 'Burn', 'body' => 'Burn' ], \Nino\Mail::CONFIRM, 'burn/99' ) === '' && ( $a['./nino/mail/ratelimited'] ?? false ) === true;
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
\Nino\Modules\Crm\Db::close( $a );
$moveSet = [ 'set' => $NOW + [ './crm-workshops/sync' => true ], 'ip' => '10.9.0.1' ];
$moveToken = wsTokenOf( $moveFolk['seat@example.org'] );
[ , , , , $moveSession ] = wsVisit( $class, 'GET', '/events/'. $moveUid. '/r/'. $moveToken, [], $moveSet );
$classMails = count( $GLOBALS['wsMails'] );
[ $moveCancelled ] = wsVisit( $class, 'POST', '/events/'. $moveUid. '/r/'. $moveToken, [ 'do' => 'cancel' ], $moveSet + [ 'session' => $moveSession ] );
$moveSent = array_values( array_filter( wsMailsSince( $class, $classMails ), static fn( array $mail ): bool => str_starts_with( $mail['to'], 'burn' ) === false ) );
check( 'the network of the next check has used up its cap for confirmations: one more mail of that kind is refused over the cap', $burnt === true );
check( 'a person who gives the seat back from a network whose cap for confirmations is used up has the cancellation refused by the outbox, and the person who moves up is mailed all the same', $moveCancelled === 303 && wsRows( $class, "SELECT state FROM workshop_registrations WHERE email_key = 'wait@example.org'" ) === [ [ 'state' => 'confirmed' ] ] && array_column( $moveSent, 'to' ) === [ 'wait@example.org' ] );

// --- The line that asks to cancel in time, in the mail of a place -----------------------------------------------------------

/**
 *	A visitor's whole way to a place: the first step, the link of the mail, the second step; the mails of the way are collected
 *
 *	@param		string		$where
 *	@param		string		$uid
 *	@param		string		$address
 *	@param		string		$ip
 *	@param		string		$locale				The language of the page the address is typed on
 *	@param		string		$name				The name the visitor types in the second step
 *
 *	@return 	array											[ the link mail, the mail that comes after the second step, the registration row, the settings of the visitor's requests ]
 */
function wsWay( string $where, string $uid, string $address, string $ip, string $locale, string $name = 'Person' ): array {

	$set = [ 'set' => wsClock( wsOn( 0, '12:00' ) ) + [ './crm-workshops/sync' => true, './nino/locales/current' => $locale ], 'ip' => $ip ];
	wsMailsSince( $where, 0 );
	$from = count( $GLOBALS['wsMails'] );
	wsAsk( $where, $uid, $address, $set );
	$link = wsMailsSince( $where, $from )[0] ?? [];
	$from = count( $GLOBALS['wsMails'] );
	[ , , , , $session ] = wsVisit( $where, 'GET', '/events/'. $uid. '/r/'. wsTokenOf( $link ), [], $set );
	wsVisit( $where, 'POST', '/events/'. $uid. '/r/'. wsTokenOf( $link ), [ 'do' => 'complete', 'name' => $name, 'company' => '', 'street' => 'Str 1', 'zip' => '12345', 'city' => 'Ort', 'country' => 'DE', 'terms' => '1', 'terms_shown' => hash( 'sha256', 'Bitte pünktlich' ), 'privacy' => '1', 'privacy_shown' => hash( 'sha256', 'Wir speichern Name und Adresse.' ) ], $set + [ 'session' => $session ] );

	return [ $link, wsMailsSince( $where, $from )[0] ?? [], wsRows( $where, 'SELECT * FROM workshop_registrations WHERE email_key = :key', [ 'key' => strtolower( $address ) ] )[0] ?? [], $set ];
}

/**
 *	Whether the body of a mail has the sentence that asks to cancel in time, once, with the day in it, and no place of the template left: what a person typed (the $typed pieces, escaped) is cut out before the body is read for a brace or a fill
 *
 *	@param		array 		$mail
 *	@param		string		$sentence			The word of the mail with the day filled in
 *	@param		array 		$typed				What the visitor and the owner typed, as the mail has it
 *
 *	@return 	bool
 */
function wsAsksToCancel( array $mail, string $sentence, array $typed = [] ): bool {

	$body = (string) ( $mail['body'] ?? '' );
	$rest = str_replace( $typed, '', str_replace( $sentence, '', $body ) );

	return $sentence !== '' && substr_count( $body, $sentence ) === 1 && str_contains( $rest, '{' ) === false && str_contains( $rest, '[[' ) === false;
}

// The sentence of a mail of a place (confirmed) or of a move up (promoted) that asks to cancel, as the text file of the language has it, with the day filled in
$askDe = static fn( string $day, string $kind = 'confirmed' ): string => str_replace( '{deadline}', $day, (string) $words['[[/feature/crm-workshops/mail/'. $kind. '-cancel]]'] );
$askEn = static fn( string $day, string $kind = 'confirmed' ): string => str_replace( '{deadline}', $day, (string) $wordsEn['[[/feature/crm-workshops/mail/'. $kind. '-cancel]]'] );
$asksWithDay = array_filter( [ 'confirmed', 'promoted' ], static fn( string $kind ): bool => str_contains( $askDe( '{deadline}', $kind ), '{deadline}' ) && str_contains( $askEn( '{deadline}', $kind ), '{deadline}' ) && $askDe( '', $kind ) !== $askEn( '', $kind ) ) === [ 'confirmed', 'promoted' ];
$dayOf = static fn( string $local, string $locale ): string => \Nino\Components::escape( \Nino\Modules\CrmWorkshops\Display::moment( $local, 'UTC', $locale ) );
$reach = [];

foreach( [ 'de_DE' => $askDe, 'en_US' => $askEn ] as $locale => $sentence ) {

	// A place won at once: the last day to cancel is the one the owner set
	$mailUid = wsMake( $where, [ 'title' => 'Frist '. $locale, 'capacity' => 1 ] );
	[ , $confirmedMail ] = wsWay( $where, $mailUid, 'seat-'. $locale. '@example.org', '10.12.'. strlen( $locale ). '.1', $locale );
	$reach[$locale. '-confirmed'] = wsAsksToCancel( $confirmedMail, $sentence( $dayOf( wsOn( 13, '12:00' ), $locale ) ) );

	// The next one is on the waiting list; the seat is given back, and the mail of the one who moves up has the sentence too
	[ , , $waitRow, $waitSet ] = wsWay( $where, $mailUid, 'wait-'. $locale. '@example.org', '10.12.'. strlen( $locale ). '.2', $locale );
	[ , , , , $seatSession ] = wsVisit( $where, 'GET', '/events/'. $mailUid. '/r/'. wsTokenOf( $confirmedMail ), [], $waitSet );
	$from = count( $GLOBALS['wsMails'] );
	wsVisit( $where, 'POST', '/events/'. $mailUid. '/r/'. wsTokenOf( $confirmedMail ), [ 'do' => 'cancel' ], $waitSet + [ 'session' => $seatSession ] );
	$promoted = array_values( array_filter( wsMailsSince( $where, $from ), static fn( array $mail ): bool => $mail['to'] === 'wait-'. $locale. '@example.org' ) );
	$reach[$locale. '-promoted'] = ( $waitRow['state'] ?? '' ) === 'waiting' && count( $promoted ) === 1 && wsAsksToCancel( $promoted[0], $sentence( $dayOf( wsOn( 13, '12:00' ), $locale ), 'promoted' ) );

	// An event with no last day to cancel: the start of the event is the last day, and the sentence says it
	$openUid = wsMake( $where, [ 'title' => 'Ohne Frist '. $locale, 'cancel_until' => null, 'capacity' => 5 ] );
	[ , $openMail ] = wsWay( $where, $openUid, 'open-'. $locale. '@example.org', '10.12.'. strlen( $locale ). '.3', $locale );
	$reach[$locale. '-start'] = wsAsksToCancel( $openMail, $sentence( $dayOf( wsOn( 15, '18:30' ), $locale ) ) );
}

check( 'the mail of a place won at once says by which day to cancel, with the day in it, and holds no brace - in German and in English', $asksWithDay === true && ( $reach['de_DE-confirmed'] ?? false ) === true && ( $reach['en_US-confirmed'] ?? false ) === true );
check( 'the mail to the person who moves up says by which day to cancel, with the day in it, and holds no brace - in German and in English', ( $reach['de_DE-promoted'] ?? false ) === true && ( $reach['en_US-promoted'] ?? false ) === true );
check( 'an event with no last day to cancel names its start as the day, in both mails', ( $reach['de_DE-start'] ?? false ) === true && ( $reach['en_US-start'] ?? false ) === true );

// An event with no day at all asks nothing: the place of the sentence goes from the template with its line
$bareUid = wsMake( $where, [ 'title' => 'Ohne Tag', 'starts_at' => null, 'ends_at' => null, 'cancel_until' => null, 'signup_until' => null, 'capacity' => 5 ] );
[ , $bareMail ] = wsWay( $where, $bareUid, 'noday@example.org', '10.12.9.1', 'de_DE' );
$bareBody = (string) ( $bareMail['body'] ?? '' );
check( 'a mail of a place for an event with no day at all has no sentence, no brace, and the button follows the facts with no empty line between', str_contains( $bareBody, 'Ohne Tag' ) === true && str_contains( $bareBody, explode( '{deadline}', $askDe( '{deadline}' ) )[0] ) === false && str_contains( $bareBody, '{' ) === false && str_contains( $bareBody, "</div>\n\t<p style=\"margin:0 0 1rem; text-align:center;\">" ) === true );

// What a person typed is text: the title and the place of the event and the name of the visitor hold the places of the template and tags, and the mail has them as they are, escaped, beside one sentence
$trap = '{cancel} {deadline} {facts} {greeting} {detail} <b>x</b>';
$trapEsc = \Nino\Components::escape( $trap );
$trapUid = wsMake( $where, [ 'title' => 'T '. $trap, 'location' => 'O '. $trap, 'capacity' => 5 ] );
$typed = [ 'T '. $trapEsc, 'O '. $trapEsc, 'N '. $trapEsc ];
[ , $trapMail ] = wsWay( $where, $trapUid, 'trap@example.org', '10.12.9.2', 'de_DE', 'N '. $trap );
check( 'the title and the place of an event and the name of a visitor that hold {cancel}, {deadline} and a tag stand in the mail as typed and escaped, beside exactly one sentence', wsAsksToCancel( $trapMail, $askDe( $dayOf( wsOn( 13, '12:00' ), 'de_DE' ) ), $typed ) === true && str_contains( (string) $trapMail['body'], '<b>x</b>' ) === false && str_contains( (string) $trapMail['body'], 'T '. $trapEsc ) === true && str_contains( (string) $trapMail['body'], 'O '. $trapEsc ) === true && str_contains( (string) $trapMail['body'], 'N '. $trapEsc ) === true );

// The owner words the sentence with the name and the title: what the visitor typed in them is escaped in the sentence too
$a = wsRequest( $where );
\Nino\Filesystem::mutate( $a, '/text/de_DE.php', static function( mixed $texts ): array { return array_merge( (array) $texts, [ '[[/feature/crm-workshops/mail/confirmed-cancel]]' => '{name}, sag bitte für {title} bis {deadline} ab.' ] ); } );
\Nino\Modules\Crm\Db::close( $a );
$wordUid = wsMake( $where, [ 'title' => 'Wort <i>w</i> {deadline}', 'capacity' => 5 ] );
[ , $wordMail ] = wsWay( $where, $wordUid, 'word@example.org', '10.12.9.3', 'de_DE', 'Name <b>y</b>' );
check( 'a sentence the owner worded with the name and the title has what the visitor and the owner typed in them as typed and escaped, a place of the template among it left alone', str_contains( (string) $wordMail['body'], 'Name &lt;b&gt;y&lt;/b&gt;, sag bitte für Wort &lt;i&gt;w&lt;/i&gt; {deadline} bis '. $dayOf( wsOn( 13, '12:00' ), 'de_DE' ). ' ab.' ) === true && str_contains( (string) $wordMail['body'], '<b>y</b>' ) === false );

// A person that is made a client has no division, whatever the values name: the division of a client is the owner's
$a = wsRequest( $where );
$person = \Nino\Modules\CrmWorkshops\Persons::make( $a, 'division-person@example.org', [ 'name' => 'Division Person', 'division' => 'alpha' ] );
check( 'Persons::make() makes the client with the division none, also where the values it is handed name a division that exists', is_array( $person ) === true && \Nino\Modules\Crm\Clients::get( $a, (int) $person['id'] )['division'] === '' );
\Nino\Modules\Crm\Db::close( $a );

foreach( $GLOBALS['wsSandboxes'] as $dir )
	wsRemove( $dir );

wsRemove( $features );

ninoDone( $a );

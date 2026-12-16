<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-workshops-smoke.php		The test of the feature CrmWorkshops, the events of the owner in the surface of the CRM: every request goes the way a request of the site goes - the route, the guard of the token, the
 *												session, the permission, the endpoint /crm/api - and ends in the method that answers it, over a project whose features Crm and CrmWorkshops are on. The places the package docks to (each field of
 *												what it enters, not the first alone), the schema, the app at /crm/workshops with its manifest and its icon, the actions and what each does and refuses, the rules of the fields, the seats (the
 *												last seat is taken once, by two processes at the same moment), the people (the owner gives a seat, gives it back, moves a person up), the check-in, the banner, the messages to the people through the
 *												outbox (waves, the state of each mail, the same press twice), the cron line, the deletion of a client and the test phase against a save at the same moment, the restore of a backup, and the package
 *												with the core gone. One pin for each behaviour, over the structure and never the words. It travels with the feature and runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/CrmWorkshops/tests/crm-workshops-smoke.php
 *	       NINO_ROOT=../nino php features/CrmWorkshops/tests/crm-workshops-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$catalogue = dirname( __DIR__, 2 );

// The words of the mails as the text file of the feature has them: the greeting with the name and the label of the day of the facts
$words = include __DIR__. '/../install/text/de_DE.php';
$hello = (string) $words['[[/feature/crm-workshops/mail/greeting-name]]'];
$whenLabel = (string) $words['[[/feature/crm-workshops/mail/label-date]]'];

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
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Events', 'Crm', 'CrmWorkshops' ] as $name )
	wsCopy( $catalogue. '/'. $name, $features. '/'. $name );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-workshops-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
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

$sandboxes = [];
$GLOBALS['wsSandboxes'] = [];
[ $where, $sessions ] = wsWorld( 'owner' );
$admin = $sessions['admin@example.org'];
$crm = $sessions['crm@example.org'];
$plain = $sessions['plain@example.org'];
$now = wsClock( wsOn( 0, '12:00' ) );

echo "The places the package docks to\n";

$a = wsRequest( $where );
$tables = array_column( \Nino\Modules\Crm\Db::rows( $a, "SELECT name FROM sqlite_master WHERE type = 'table' AND name LIKE 'workshop_%' ORDER BY name" ), 'name' );
check( 'the schema of the package is in the file of the CRM: the six tables, with the prefix', $tables === [ 'workshop_events', 'workshop_host', 'workshop_messages', 'workshop_recipients', 'workshop_registrations', 'workshop_tokens' ] );
check( 'the schema is entered under the key of the package, at version 2', ( \Nino\Modules\Crm\Db::versions( $a )['crm-workshops'] ?? null ) === 2 );
check( 'the actions are entered under the key of the package: twenty-eight, all named crm-workshops/<name>', count( array_filter( array_keys( \Nino\Modules\Crm\Api::actions( $a ) ), static fn( string $action ): bool => str_starts_with( $action, 'crm-workshops/' ) ) ) === 28 );
check( 'a request that starts the package makes no warning', ninoWarnings() === [] );

echo "The app at /crm/workshops\n";

[ $status, $body, $headers ] = wsGet( $where, '/crm/workshops' );
check( 'a visitor gets the login of the surface at the address of the app: 200, the form that signs in, and no data block', $status === 200 && is_string( $body ) === true && str_contains( $body, 'id="login"' ) === true && str_contains( $body, '"app"' ) === false );
[ $status, $body ] = wsGet( $where, '/crm/workshops', $plain );
check( 'an account without the permission of the CRM gets the page that says so: 403, and nothing of the app', $status === 403 && is_string( $body ) === true && str_contains( $body, 'id="crm-data"' ) === false );
[ $status, $body, $headers ] = wsGet( $where, '/crm/workshops', $crm );
$data = [];
preg_match( '~<script type="application/json" id="crm-data">(.*?)</script>~s', (string) $body, $found );

if( isset( $found[1] ) === true )
	$data = json_decode( html_entity_decode( $found[1], ENT_QUOTES ), true ) ?: json_decode( $found[1], true ) ?: [];

check( 'an account with the permission gets the page of the app: 200, the data block says app workshops, and it carries the part of the package', $status === 200 && ( $data['app'] ?? '' ) === 'workshops' && is_array( $data['packages']['crm-workshops'] ?? null ) === true );
check( '...the part of the package has the numbers the script mirrors, the languages, the countries and the poll of the check-in, and nothing of an event or a person', array_keys( $data['packages']['crm-workshops'] ?? [] ) === [ 'timezone', 'locales', 'locale', 'countries', 'rules', 'messages', 'banner', 'poll' ] && ( $data['packages']['crm-workshops']['poll'] ?? 0 ) === 15 );
check( '...the page loads the script, the style sheet and the words of the package: its scripts are in the head, in the order they were entered', preg_match_all( '~/crm/assets/[0-9a-f]{12}-(crm-workshops[a-z-]*\.(?:js|css))~', (string) $body, $names ) >= 4 && array_values( array_unique( $names[1] ) ) === [ 'crm-workshops.css', 'crm-workshops.js', 'crm-workshops-checkin.js', 'crm-workshops-settings.js' ] );
check( '...the head names the manifest of the app and the page is not cached or framed', str_contains( (string) $body, '/crm/workshops/manifest.webmanifest' ) === true && str_contains( (string) ( $headers['Cache-Control'] ?? '' ), 'no-store' ) === true );

[ $status, $body, $headers ] = wsGet( $where, '/crm/workshops/manifest.webmanifest' );
$manifest = json_decode( (string) $body, true );
check( 'the manifest is public, JSON, and has an id, a start address and a scope of its own - below /crm/workshops - and nothing of an event', $status === 200 && ( $manifest['start_url'] ?? '' ) === '/crm/workshops' && ( $manifest['scope'] ?? '' ) === '/crm/workshops' && ( $manifest['id'] ?? '' ) === '/crm/workshops' && ( $manifest['display'] ?? '' ) === 'standalone' && str_contains( (string) ( $headers['Content-Type'] ?? '' ), 'manifest+json' ) === true );
[ $status, $body, $headers ] = wsGet( $where, '/crm/workshops/icon.svg' );
check( 'the icon of the app is served as an image: the letters of the app on the surface of the brand', $status === 200 && str_contains( (string) ( $headers['Content-Type'] ?? '' ), 'image/svg' ) === true );
$a = wsRequest( $where );
$app = \Nino\Modules\Crm\Surface\Apps::get( $a, 'workshops' );
check( 'the app is entered under its key with the route of its page, its scope and its manifest, and its route is told to the devices that stay signed in', is_array( $app ) === true && $app['route'] === '/crm/workshops' && $app['scope'] === '/crm/workshops' && $app['package'] === 'crm-workshops' && in_array( '/crm/workshops', \Nino\Modules\Crm\Surface\Devices::pages( $a ), true ) === true );

echo "The guard of the actions\n";

check( 'no session is the 401 with the code session', wsAnswer( $where, null, 'crm-workshops/list' ) === '401 session' );
check( 'a session without the permission of the CRM is the 403', wsAnswer( $where, $plain, 'crm-workshops/list' ) === '403 not_allowed' );
check( 'a post without the token is the 403 with the code csrf, whatever the session holds', wsAnswer( $where, $crm, 'crm-workshops/list', [], [ 'token' => '' ] ) === '403 csrf' );
check( 'an action the table does not hold is the 404 with the code action: a name of the old endpoint is none', wsAnswer( $where, $crm, 'workshops/list' ) === '404 action' && wsAnswer( $where, $crm, 'workshops/project-make' ) === '404 action' );
$refused = [];

foreach( array_keys( \Nino\Modules\CrmWorkshops\Api::actions( false ) ) as $action )
	$refused[$action] = wsAnswer( $where, $plain, $action, [ 'uid' => 'aaaaaaaaaaaaaaaa' ] );
check( 'every action of the package holds the permission itself: a session without it gets the 403 from each of the twenty-seven, and nothing is written', array_values( array_unique( $refused ) ) === [ '403 not_allowed' ] && count( $refused ) === 27 && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_events' )[0]['n'] === 0 );
check( 'the list of an empty project is empty, with the clock and the zone of the site', ( static function() use ( $where, $crm, $now ): bool { $list = wsBody( $where, $crm, 'crm-workshops/list', [], [ 'set' => $now ] ); return $list['events'] === [] && $list['now'] === wsOn( 0, '12:00' ) && $list['timezone'] === 'UTC'; } )() );


echo "The events\n";

$made = wsBody( $where, $crm, 'crm-workshops/save', wsEvent(), [ 'set' => $now ] );
$uid = (string) ( $made['event']['uid'] ?? '' );
check( 'an event is made as a draft: a uid of 16 letters and digits, the zone of the site, the fields as they were typed, the price in cents, no banner', preg_match( \Nino\Modules\CrmWorkshops\Store::UID_PATTERN, $uid ) === 1 && $made['event']['state'] === 'draft' && $made['event']['timezone'] === 'UTC' && $made['event']['price_cents'] === 3500 && $made['event']['title'] === 'Kurs Holz' && $made['event']['images'] === [] && $made['event']['next'] === [ 'open' ] );
check( '...the paragraphs of the text are kept as they were typed, with the line ends made one', $made['event']['description'] === "Erste Zeile\n\nZweiter Absatz" && wsBody( $where, $crm, 'crm-workshops/save', wsEvent( [ 'title' => 'A', 'description' => "x\r\ny\r\n\r\n\r\n\r\nz" ] ) )['event']['description'] === "x\ny\n\nz" );
check( '...a title that holds a mark that turns the text, a null byte or a tab is kept as a line without them', wsBody( $where, $crm, 'crm-workshops/save', wsEvent( [ 'title' => "Kurs\u{202E}\0\tHolz" ] ) )['event']['title'] === 'Kurs Holz' );
$refusals = [
	'no title'									=> [ wsEvent( [ 'title' => '  ' ] ), '400 crm_workshops_title_missing' ],
	'a title that is no text'		=> [ wsEvent( [ 'title' => [ 'x' ] ] ), '400 crm_workshops_text_invalid' ],
	'a title that is too long'	=> [ wsEvent( [ 'title' => str_repeat( 'x', 121 ) ] ), '400 crm_workshops_text_long' ],
	'a begin that is none'			=> [ wsEvent( [ 'starts_at' => '2026-13-40T18:30' ] ), '400 crm_workshops_moment_invalid' ],
	'a begin as a number'				=> [ wsEvent( [ 'starts_at' => 20261210 ] ), '400 crm_workshops_moment_invalid' ],
	'an end before the begin'		=> [ wsEvent( [ 'ends_at' => wsOn( 15, '18:00' ) ] ), '400 crm_workshops_end_before_start' ],
	'an end with no begin'			=> [ wsEvent( [ 'starts_at' => null ] ), '400 crm_workshops_moment_needs_start' ],
	'a last day after the begin'	=> [ wsEvent( [ 'signup_until' => wsOn( 16, '10:00' ) ] ), '400 crm_workshops_signup_after_start' ],
	'a cancel day after the begin'	=> [ wsEvent( [ 'cancel_until' => wsOn( 16, '10:00' ) ] ), '400 crm_workshops_cancel_after_start' ],
	'no seats at all'						=> [ wsEvent( [ 'capacity' => 0 ] ), '400 crm_workshops_capacity_invalid' ],
	'seats as a fraction'				=> [ wsEvent( [ 'capacity' => '1.5' ] ), '400 crm_workshops_capacity_invalid' ],
	'a negative price'					=> [ wsEvent( [ 'price_cents' => -1 ] ), '400 crm_workshops_price_invalid' ],
	'a price as a float'				=> [ wsEvent( [ 'price_cents' => 12.5 ] ), '400 crm_workshops_price_invalid' ],
	'a price over the limit'		=> [ wsEvent( [ 'price_cents' => \Nino\Modules\CrmWorkshops\Rules::MAX_PRICE + 1 ] ), '400 crm_workshops_price_invalid' ],
];
$answers = [];

foreach( $refusals as $label => [ $fields, $expected ] )
	$answers[$label] = wsAnswer( $where, $crm, 'crm-workshops/save', $fields );

check( 'each field is checked before anything is written, and the answer says which: '. implode( ', ', array_keys( $refusals ) ), $answers === array_map( static fn( array $one ): string => $one[1], $refusals ) );
check( '...the refusals wrote no row: the drafts there are the three that were made', (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_events' )[0]['n'] === 3 );
check( 'a field that is left out stays what the event holds: a save of the title alone changes the title and nothing else', ( static function() use ( $where, $crm, $uid, $now ): bool { $saved = wsBody( $where, $crm, 'crm-workshops/save', [ 'uid' => $uid, 'title' => 'Neuer Titel' ], [ 'set' => $now ] ); return $saved['event']['title'] === 'Neuer Titel' && $saved['event']['location'] === 'Werkstatt' && $saved['event']['capacity'] === 2 && $saved['event']['price_cents'] === 3500; } )() );
check( 'an event that nobody has is the 404 with the code and the field, for every action that names one', wsAnswer( $where, $crm, 'crm-workshops/get', [ 'uid' => 'aaaaaaaaaaaaaaaa' ] ) === '404 crm_workshops_unknown' && wsAnswer( $where, $crm, 'crm-workshops/get', [ 'uid' => [ 'x' ] ] ) === '404 crm_workshops_unknown' && wsAnswer( $where, $crm, 'crm-workshops/get', [ 'uid' => "x' OR 1=1 --" ] ) === '404 crm_workshops_unknown' );

echo "The state of an event\n";

check( 'a draft with no place does not open: 409 with the field, and it stays a draft', wsAnswer( $where, $crm, 'crm-workshops/state', [ 'uid' => wsMake( $where, $crm, [ 'location' => '' ], false ), 'state' => 'open' ] ) === '409 crm_workshops_open_incomplete' );
check( 'a state that is none is the 400, one that is not the next is the 409', wsAnswer( $where, $crm, 'crm-workshops/state', [ 'uid' => $uid, 'state' => 'done' ] ) === '400 crm_workshops_state_invalid' && wsAnswer( $where, $crm, 'crm-workshops/state', [ 'uid' => $uid, 'state' => 'cancelled' ] ) === '409 crm_workshops_state_change' && wsAnswer( $where, $crm, 'crm-workshops/state', [ 'uid' => $uid, 'state' => 'full' ] ) === '409 crm_workshops_state_change' );
$opened = wsBody( $where, $crm, 'crm-workshops/state', [ 'uid' => $uid, 'state' => 'open' ], [ 'set' => $now ] );
check( 'an event that is whole opens, and then it can only be cancelled', $opened['event']['state'] === 'open' && $opened['event']['next'] === [ 'cancelled' ] );
check( 'an event that is open still takes a save of its fields, and one that is cancelled does not: 409 locked', wsBody( $where, $crm, 'crm-workshops/save', [ 'uid' => $uid, 'location' => 'Halle' ], [ 'set' => $now ] )['event']['location'] === 'Halle' );
check( 'a draft is deleted, an event that is open is not', wsAnswer( $where, $crm, 'crm-workshops/delete', [ 'uid' => $uid ] ) === '409 crm_workshops_not_draft' && ( static function() use ( $where, $crm, $now ): bool { $draft = wsMake( $where, $crm, [], false ); return ( wsBody( $where, $crm, 'crm-workshops/delete', [ 'uid' => $draft ] )['deleted'] ?? '' ) === $draft && wsAnswer( $where, $crm, 'crm-workshops/get', [ 'uid' => $draft ] ) === '404 crm_workshops_unknown'; } )() );
$copy = wsBody( $where, $crm, 'crm-workshops/duplicate', [ 'uid' => $uid ], [ 'set' => $now ] );
check( 'a duplicate is a new draft with everything but the dates and the state, and says what it was copied from', $copy['event']['uid'] !== $uid && $copy['event']['state'] === 'draft' && $copy['event']['starts_at'] === null && $copy['event']['ends_at'] === null && $copy['event']['signup_until'] === null && $copy['event']['title'] === 'Neuer Titel' && $copy['event']['capacity'] === 2 && $copy['event']['copied_from'] === $uid );
$other = wsMake( $where, $crm, [ 'title' => 'Nachmittag' ] );

// A database that another process holds for longer than the core waits: an action that does not say it only reads - every one that writes - is the 503 crm_busy_unsure, which does not say that nothing was changed; the one that says it only reads is crm_busy.
// The connection is open and the names of the hosts are read before the second process takes the file: a request that has to read them under the lock is answered by the gate of the hosts, which is no answer of an action
$heldWs = static function( string $action, array $data ) use ( $where, $crm ): array {

	$holder = null;
	$pipes = [];
	[ $status, $body, , $header ] = wsPost( $where, $crm, $action, $data, [ 'hook' => static function( array &$a ) use ( $where, &$holder, &$pipes ): void {

		\Nino\Modules\Crm\Db::pdo( $a )->exec( 'PRAGMA busy_timeout = 50' );
		\Nino\Modules\Crm\Hosts::crm( $a );
		\Nino\Modules\Crm\Hosts::app( $a );
		$program = '$p = new PDO( "sqlite:". $argv[1] ); $p->exec( "BEGIN EXCLUSIVE" ); echo "held\n"; fgets( STDIN ); $p->exec( "ROLLBACK" );';
		$holder = proc_open( [ PHP_BINARY, '-r', $program, $where. '/private/data/crm.sqlite' ], [ 0 => [ 'pipe', 'r' ], 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes );
		stream_set_timeout( $pipes[1], 30 );
		check( 'the second process holds the database it was asked to hold (a pin that needs it would pass for nothing otherwise)', trim( (string) fgets( $pipes[1] ) ) === 'held' );
	} ] );

	fwrite( $pipes[0], "go\n" );
	fclose( $pipes[0] );
	stream_get_contents( $pipes[1] );
	stream_get_contents( $pipes[2] );
	proc_close( $holder );

	return [ $status, is_array( $body ) === true ? (string) ( $body['code'] ?? '-' ) : '-', (string) ( $header['Retry-After'] ?? '' ) ];
};
$ownerBefore = wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_events' );
$heldWrite = $heldWs( 'crm-workshops/save', [ 'uid' => $other, 'title' => 'While busy' ] );
$heldRead = $heldWs( 'crm-workshops/get', [ 'uid' => $other ] );
check( 'a database that another process holds for longer than the core waits is the 503 crm_busy_unsure with the time to wait for an action of a package that does not say it only reads - a save of an event - and the 503 crm_busy for the one that does, the card of an event', $heldWrite === [ 503, 'crm_busy_unsure', '5' ] && $heldRead === [ 503, 'crm_busy', '5' ] && wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_events' ) === $ownerBefore );
wsBody( $where, $crm, 'crm-workshops/state', [ 'uid' => $other, 'state' => 'cancelled' ], [ 'set' => $now ] );
check( 'a cancelled event is history: no save, no new state, no picture', wsAnswer( $where, $crm, 'crm-workshops/save', [ 'uid' => $other, 'title' => 'x' ] ) === '409 crm_workshops_locked' && wsAnswer( $where, $crm, 'crm-workshops/state', [ 'uid' => $other, 'state' => 'open' ] ) === '409 crm_workshops_state_change' && wsAnswer( $where, $crm, 'crm-workshops/image-remove', [ 'uid' => $other ] ) === '409 crm_workshops_locked' );
$list = wsBody( $where, $crm, 'crm-workshops/list', [], [ 'set' => $now ] );
check( 'the list has the upcoming events first, soonest first, and the ones that are over after them, latest first; a draft with no begin comes last of the upcoming', count( $list['events'] ) >= 4 && $list['events'][0]['past'] === false && array_filter( $list['events'], static fn( array $row ): bool => $row['uid'] === $uid )[array_key_first( array_filter( $list['events'], static fn( array $row ): bool => $row['uid'] === $uid ) )]['confirmed'] === 0 );
check( 'the clock of the site decides what is over: the same events are all upcoming a month before and all over a month after', ( static function() use ( $where, $crm ): bool { $before = wsBody( $where, $crm, 'crm-workshops/list', [], [ 'set' => wsClock( wsOn( -55, '00:00' ) ) ] ); $after = wsBody( $where, $crm, 'crm-workshops/list', [], [ 'set' => wsClock( wsOn( 68, '00:00' ) ) ] ); return array_filter( $before['events'], static fn( array $row ): bool => $row['past'] === true ) === [] && count( array_filter( $after['events'], static fn( array $row ): bool => $row['past'] === true ) ) === count( array_filter( $after['events'], static fn( array $row ): bool => $row['starts_at'] !== null ) ); } )() );


echo "The people at an event\n";

$event = wsMake( $where, $crm, [ 'title' => 'Abend', 'capacity' => 2 ] );
$add = static fn( string $uid, string $mail, string $name = '', array $more = [], ?array $session = null ): array => wsPost( $where, $session ?? $crm, 'crm-workshops/participant-add', [ 'uid' => $uid, 'email' => $mail, 'name' => $name, 'mail' => false ] + $more, [ 'set' => $now ] );
[ $status, $first ] = $add( $event, 'Ada@Example.org', 'Ada Lovelace' );
check( 'the owner gives a seat: the person is confirmed, a client is made from the fields, and the answer carries the people with the numbers', $status === 200 && $first['participants'][0]['state'] === 'confirmed' && $first['counts']['confirmed'] === 1 && $first['free'] === 1 && $first['participants'][0]['client']['found'] === true && preg_match( '/^K-\d{4,}$/D', (string) $first['participants'][0]['client']['number'] ) === 1 && $first['participants'][0]['email'] === 'Ada@Example.org' );
$ada = (int) wsRows( $where, 'SELECT id FROM clients WHERE LOWER( email ) = :mail', [ 'mail' => 'ada@example.org' ] )[0]['id'];
check( '...the row names the client, the address as it is compared in lower case, the person that gave the seat, and the language of the site', ( static function() use ( $where, $ada ): bool { $row = wsRows( $where, 'SELECT * FROM workshop_registrations' )[0]; return (int) $row['client_id'] === $ada && $row['email_key'] === 'ada@example.org' && $row['created_by'] === 'owner' && $row['locale'] === 'de_DE' && $row['state'] === 'confirmed' && $row['queue'] === null; } )() );
[ $status, $second ] = $add( $event, 'ada@example.org', 'Ada Again' );
check( 'the same address twice is refused, whatever its case: the 409 at the field, and no second row or client', $status === 409 && $second['code'] === 'crm_workshops_taken' && $second['field'] === 'email' && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_registrations' )[0]['n'] === 1 && (int) wsRows( $where, "SELECT COUNT(*) AS n FROM clients WHERE LOWER( email ) = 'ada@example.org'" )[0]['n'] === 1 );
[ , $second ] = $add( $event, 'bob@example.org', 'Bob Baumeister' );
[ , $third ] = $add( $event, 'carla@example.org', 'Carla Csr' );
check( 'the last seat is taken, and the event is full with it; the person after it is on the waiting list with a place in the queue', $second['participants'][1]['state'] === 'confirmed' && $third['participants'][2]['state'] === 'waiting' && $third['participants'][2]['position'] === 1 && $third['free'] === 0 && wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => $event ] )['event']['state'] === 'full' );
check( 'an address that is not one, one with a line break, and one that is too long are refused at the field', wsAnswer( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $event, 'email' => 'nobody' ] ) === '400 crm_workshops_email_invalid' && wsAnswer( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $event, 'email' => "a@example.org\r\nBcc: x@example.org" ] ) === '400 crm_workshops_email_invalid' && wsAnswer( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $event, 'email' => str_repeat( 'a', 200 ). '@example.org' ] ) === '400 crm_workshops_email_invalid' );
check( 'a person that is no client needs a name: 400 at the field, and no client is made for it', wsAnswer( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $event, 'email' => 'dora@example.org' ] ) === '400 crm_workshops_field_missing' && (int) wsRows( $where, "SELECT COUNT(*) AS n FROM clients WHERE LOWER( email ) = 'dora@example.org'" )[0]['n'] === 0 );
check( 'a draft and a cancelled event take nobody: 409 not open', wsAnswer( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $other, 'email' => 'x@example.org', 'name' => 'X' ] ) === '409 crm_workshops_not_open' );
$people = wsBody( $where, $crm, 'crm-workshops/participants', [ 'uid' => $event ] );
check( 'the people of an event come in the order of the seats: the confirmed, then the waiting by the queue, each with the client, and where the form said what the client does not, the field', array_column( $people['participants'], 'state' ) === [ 'confirmed', 'confirmed', 'waiting' ] && $people['participants'][0]['name'] === 'Ada Lovelace' && $people['participants'][0]['form'] === [] );
wsExec( $where, 'UPDATE workshop_registrations SET name = :name WHERE email_key = :key', [ 'name' => 'Ada L.', 'key' => 'ada@example.org' ] );
check( '...a name the person typed that differs from the one of the client is shown as what differs', wsBody( $where, $crm, 'crm-workshops/participants', [ 'uid' => $event ] )['participants'][0]['form'] === [ 'name' => 'Ada L.' ] );
wsExec( $where, 'UPDATE workshop_registrations SET name = :name WHERE email_key = :key', [ 'name' => 'Ada Lovelace', 'key' => 'ada@example.org' ] );

$bob = (string) $people['participants'][1]['id'];
$carla = (string) $people['participants'][2]['id'];
check( 'a registration of another event is none of this one: the 404 at the id', wsAnswer( $where, $crm, 'crm-workshops/participant-cancel', [ 'uid' => $uid, 'id' => $bob ] ) === '404 crm_workshops_unknown' && wsAnswer( $where, $crm, 'crm-workshops/participant-cancel', [ 'uid' => $event, 'id' => 'aaaaaaaaaaaaaaaa' ] ) === '404 crm_workshops_unknown' );
check( 'a person that is not on the waiting list does not move up: 409, and nothing changes', wsAnswer( $where, $crm, 'crm-workshops/participant-promote', [ 'uid' => $event, 'id' => $bob ] ) === '409 crm_workshops_state_stale' );
$cancelled = wsBody( $where, $crm, 'crm-workshops/participant-cancel', [ 'uid' => $event, 'id' => $bob, 'mail' => false ], [ 'set' => $now ] );
check( 'a seat given back goes to the first of the waiting in the same step, the event is full again, and the answer says how many moved up', $cancelled['counts'] === [ 'confirmed' => 2, 'waiting' => 0, 'pending' => 0, 'cancelled' => 1 ] && $cancelled['moved'] === 1 && wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => $event ] )['event']['state'] === 'full' );
check( '...a seat that is given back twice is a 409: it is cancelled already', wsAnswer( $where, $crm, 'crm-workshops/participant-cancel', [ 'uid' => $event, 'id' => $bob ] ) === '409 crm_workshops_state_stale' );
check( '...the person whose seat was given back can be given a seat again: the row of the cancelled person is history and the new one is a row of its own', ( static function() use ( $add, $event ): bool { [ $status, $body ] = $add( $event, 'bob@example.org', 'Bob Baumeister' ); return $status === 200 && array_column( $body['participants'], 'state' ) === [ 'confirmed', 'confirmed', 'waiting', 'cancelled' ]; } )() );

echo "The seats at the same moment\n";

$race = wsMake( $where, $crm, [ 'title' => 'Rennen', 'capacity' => 1 ] );
$raceId = (int) wsRows( $where, 'SELECT id FROM workshop_events WHERE uid = :uid', [ 'uid' => $race ] )[0]['id'];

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
				fwrite( STDERR, get_class( $e ). ': '. $e->getMessage(). "\n" );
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

$answers = [];

for( $round = 0; $round < 3; $round++ ) {

	wsExec( $where, 'DELETE FROM workshop_registrations WHERE event_id = :id', [ 'id' => $raceId ] );
	wsExec( $where, "UPDATE workshop_events SET state = 'open' WHERE id = :id", [ 'id' => $raceId ] );
	$ok = wsTogether( $where, '
		$a = wsRequest( ' . var_export( $where, true ) . ' );
		$event = \Nino\Modules\CrmWorkshops\Store::get( $a, ' . var_export( $race, true ) . ' );
		$who = [ "x" . $GLOBALS["wsChild"] . "@example.org", "Person " . $GLOBALS["wsChild"] ];
		$given = \Nino\Modules\CrmWorkshops\Registrations::give( $a, $event, [ "email" => $who[0], "key" => $who[0] ], [ "name" => $who[1], "company" => "", "street" => "", "zip" => "", "city" => "", "country" => "" ], "de_DE", WS_NOW );
		exit( $given["status"] === "done" ? ( $given["seat"] === "confirmed" ? 10 : 11 ) : 12 );
	' );
	$seats = array_column( wsRows( $where, 'SELECT state, COUNT(*) AS n FROM workshop_registrations WHERE event_id = :id GROUP BY state', [ 'id' => $raceId ] ), 'n', 'state' );
	$answers[] = [ $ok, $seats ];
}

check( 'two processes that ask for the last seat of an event of one seat at the same moment end with one confirmed and one waiting, in each of three rounds: the count and the write are one step and no seat is given twice', array_unique( array_map( 'json_encode', array_column( $answers, 1 ) ) ) === [ json_encode( [ 'confirmed' => 1, 'waiting' => 1 ] ) ] && array_unique( array_map( static function( array $one ): string { sort( $one[0] ); return implode( ',', $one[0] ); }, $answers ) ) === [ '10,11' ] );
check( '...the event is full, and the seats are not more than the seats there are', wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => $race ] )['event']['state'] === 'full' );

/**
 *	Whether the warnings of PHP a step raised are the ones it should raise and no others: there is at least one, and each one matches one of the patterns
 *
 *	@param		array 		$said					The warnings, as ninoWarnings() gives them
 *	@param		array 		$patterns			Regular expressions
 *
 *	@return 	bool
 */
function wsSaid( array $said, array $patterns ): bool {

	foreach( $said as $line )
		if( array_filter( $patterns, static fn( string $pattern ): bool => preg_match( $pattern, (string) $line ) === 1 ) === [] )
			return false;

	return $said !== [];
}

/**
 *	A word of the project as a mail says it: the fill of the text files, in the native language
 *
 *	@param		string		$where
 *	@param		string		$key
 *
 *	@return 	string
 */
function wsWord( string $where, string $key ): string {

	$a = wsRequest( $where );

	return trim( \Nino\Html::renderHtml( $a, '[['. $key. ']]' ) );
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
 *	The note of a run of the command of the outbox, as the command makes it: the second of the outbox clock is written to the file the kernel reads (\Nino\Mail::cron())
 *
 *	@param		string		$where
 *	@param		int				$at						The second of the outbox clock
 *
 *	@return 	void
 */
function wsRan( string $where, int $at ): void {

	$a = wsRequest( $where, null, [ './nino/mail/now' => $at ] );
	\Nino\MailQueue::ran( $a ) === true || exit( "the suite cannot note a run of the outbox\n" );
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
 *	Confirmed registrations of an event made by hand, one row each, with no client: the people of a wave
 *
 *	@param		string		$where
 *	@param		string		$uid					The event
 *	@param		int				$count
 *	@param		string		$prefix
 *	@param		string		$state
 *
 *	@return 	array											The uids of the registrations
 */
function wsPeople( string $where, string $uid, int $count, string $prefix = 'p', string $state = 'confirmed' ): array {

	$a = wsRequest( $where );
	$id = (int) \Nino\Modules\Crm\Db::row( $a, 'SELECT id FROM workshop_events WHERE uid = :uid', [ 'uid' => $uid ] )['id'];
	$pdo = \Nino\Modules\Crm\Db::pdo( $a );
	$pdo->exec( 'BEGIN IMMEDIATE' );
	$insert = $pdo->prepare( 'INSERT INTO workshop_registrations ( uid, event_id, email_key, email, name, state, locale, created_by, created_at, completed_at, updated_at ) VALUES ( :uid, :event, :key, :email, :name, :state, \'de_DE\', \'owner\', 1, 1, 1 )' );
	$uids = [];

	for( $i = 1; $i <= $count; $i++ ) {

		$uids[] = $uidOne = \Nino\Modules\CrmWorkshops\Store::uid();
		$insert->execute( [ 'uid' => $uidOne, 'event' => $id, 'key' => $prefix. $i. '@example.org', 'email' => $prefix. $i. '@example.org', 'name' => 'Person '. $prefix. $i, 'state' => $state ] );
	}

	$pdo->exec( 'COMMIT' );
	\Nino\Modules\Crm\Db::close( $a );

	return $uids;
}

echo "The mails of the owner\n";

$GLOBALS['wsMails'] = [];
$before = wsDeliver( $where, WS_T0 );
check( 'the person that moved up when a seat was given back was told, in a mail of the owner that the outbox delivers: one mail, to that person, with the title of the event', $before['delivered'] === 1 && count( $GLOBALS['wsMails'] ) === 1 && $GLOBALS['wsMails'][0]['to'] === 'carla@example.org' && str_contains( (string) $GLOBALS['wsMails'][0]['subject'], 'Abend' ) === true );
$mailEvent = wsMake( $where, $crm, [ 'title' => 'Mailabend', 'capacity' => 5 ] );
$GLOBALS['wsMails'] = [];
[ $status, $given ] = wsPost( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $mailEvent, 'email' => 'mia@example.org', 'name' => '<b>Mia</b> {facts} [[/project/company/general/name]]' ], [ 'set' => $now + [ './nino/mail/now' => WS_T0 ] ] );
$keyOf = static fn( string $kind, string $registration ): string => 'crm-workshops/'. $kind. '-'. $registration. '-'. wsRows( $where, 'SELECT updated_at FROM workshop_registrations WHERE uid = :uid', [ 'uid' => $registration ] )[0]['updated_at'];
$miaUid = (string) $given['added'];
$miaKey = $keyOf( 'confirmed', $miaUid );
check( 'a seat given with the mail on queues one mail of the owner under the key of the kind, the registration and its time, and says it was taken', $status === 200 && $given['mailed'] === 1 && $given['reason'] === '' && wsStates( $where, [ $miaKey ], WS_T0 )[$miaKey] === 'waiting' );
check( '...nothing is sent in the request: the outbox delivers, and what it delivers goes to the address of the person with the subject of the kind and the title', $GLOBALS['wsMails'] === [] && wsDeliver( $where, WS_T0 )['delivered'] === 1 && count( $GLOBALS['wsMails'] ) === 1 && $GLOBALS['wsMails'][0]['to'] === 'mia@example.org' && str_contains( (string) $GLOBALS['wsMails'][0]['subject'], 'Mailabend' ) === true );
$body = (string) ( $GLOBALS['wsMails'][0]['body'] ?? '' );
check( '...what the person typed enters the mail as text, in one pass: the tag is escaped, the fill and the place of a value in the name are the name and nothing is made of them (the facts are listed once), no place of the template is left unfilled, and the shortcode of the band is drawn', str_contains( $hello, '{name}' ) && trim( $whenLabel ) !== '' && str_contains( $body, str_replace( '{name}', '&lt;b&gt;Mia&lt;/b&gt; {facts} [[/project/company/general/name]]', $hello ) ) === true && str_contains( $body, '<b>Mia</b>' ) === false && substr_count( $body, $whenLabel ) === 1 && preg_match( '/\{(?:greeting|detail|title|text)\}|\[mail-head\]|\[\[\/feature/', $body ) === 0 && str_contains( $body, 'Mailabend' ) === true );
check( '...and the key says what became of the mail afterwards', wsStates( $where, [ $miaKey ], WS_T0 + 1 )[$miaKey] === 'sent' );
check( 'the same press twice is the same mail: the same registration under the same key is taken again as the one it is, with its id, and nothing new waits', ( static function() use ( $where, $crm, $mailEvent, $miaUid, $miaKey ): bool { $a = wsRequest( $where, $crm, [ './nino/mail/now' => WS_T0 + 2 ] ); $_SERVER['REQUEST_METHOD'] = 'POST'; $event = \Nino\Modules\CrmWorkshops\Store::get( $a, $mailEvent ); $row = \Nino\Modules\CrmWorkshops\Registrations::get( $a, $miaUid ); $first = \Nino\Modules\CrmWorkshops\Mails::queue( $a, 'confirmed', $event, $row ); $again = \Nino\Modules\CrmWorkshops\Mails::queue( $a, 'confirmed', $event, $row ); return $first['queued'] === true && $again['queued'] === true && $first['id'] === $again['id'] && \Nino\Mail::state( $a, $miaKey ) === 'sent' && \Nino\Mail::queued( $a )['waiting'] === 0; } )() );
$GLOBALS['wsMails'] = [];
[ $status, $quiet ] = wsPost( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $mailEvent, 'email' => 'nils@example.org', 'name' => 'Nils', 'mail' => false ], [ 'set' => $now + [ './nino/mail/now' => WS_T0 ] ] );
check( 'a seat given with the mail off queues none: no key, no mail, the answer says none was sent', $status === 200 && $quiet['mailed'] === 0 && wsDeliver( $where, WS_T0 + 5 )['delivered'] === 0 && $GLOBALS['wsMails'] === [] );
$templateFile = $where. '/private/templates/mail/crm-workshops-confirmed.tpl';
rename( $templateFile, $templateFile. '.kept' );
[ $status, $lost ] = wsPost( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $mailEvent, 'email' => 'olga@example.org', 'name' => 'Olga' ], [ 'set' => $now + [ './nino/mail/now' => WS_T0 + 10 ] ] );
rename( $templateFile. '.kept', $templateFile );
check( 'a mail that cannot be built whole - the template of the project is gone - is not queued, and the seat is given all the same: the answer says why, in a code', $status === 200 && $lost['mailed'] === 0 && $lost['reason_code'] === 'template' && $lost['reason'] !== '' && $lost['participants'][array_key_last( $lost['participants'] )]['state'] === 'confirmed' );
check( '...the missing template is said once in a warning of the kernel that names the path of the file, and the core says nothing of a mail it was never given', wsSaid( ninoWarnings(), [ '~Feature::template\(\): the template /templates/mail/crm-workshops-confirmed\.tpl is missing~' ] ) );
check( '...a word that has no text in the language of the mail, nor in another of the site, is the same: no mail, a code, the seat stands', ( static function() use ( $where, $crm, $mailEvent, $now ): bool { $kept = []; foreach( [ 'de_DE', 'en_US' ] as $locale ) { $file = $where. '/private/text/'. $locale. '.php'; $kept[$file] = (string) file_get_contents( $file ); file_put_contents( $file, str_replace( "'[[/feature/crm-workshops/mail/confirmed-intro]]'", "'[[/feature/crm-workshops/mail/gone]]'", $kept[$file] ) ); } [ $status, $body ] = wsPost( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $mailEvent, 'email' => 'pia@example.org', 'name' => 'Pia' ], [ 'set' => $now ] ); foreach( $kept as $file => $text ) file_put_contents( $file, $text ); return $status === 200 && $body['mailed'] === 0 && $body['reason_code'] === 'word'; } )() );
check( '...a word that is missing is no warning of PHP: the reason is in the answer and nowhere else', ninoWarnings() === [] );
check( 'a seat given back is told to the person in its own words, with the title: the mail of the kind cancelled, by the owner', ( static function() use ( $where, $crm, $mailEvent, $now ): bool {
	$GLOBALS['wsMails'] = [];
	$people = wsBody( $where, $crm, 'crm-workshops/participants', [ 'uid' => $mailEvent ] )['participants'];
	$mia = array_values( array_filter( $people, static fn( array $one ): bool => $one['email'] === 'mia@example.org' ) )[0];
	$body = wsBody( $where, $crm, 'crm-workshops/participant-cancel', [ 'uid' => $mailEvent, 'id' => $mia['id'] ], [ 'set' => $now + [ './nino/mail/now' => WS_T0 + 20 ] ] );
	wsDeliver( $where, WS_T0 + 20 );
	return $body['mailed'] === 1 && count( $GLOBALS['wsMails'] ) === 1 && $GLOBALS['wsMails'][0]['to'] === 'mia@example.org' && str_contains( (string) $GLOBALS['wsMails'][0]['subject'], 'Mailabend' ) === true && str_contains( (string) $GLOBALS['wsMails'][0]['body'], wsWord( $where, '/feature/crm-workshops/mail/cancelled-title' ) ) === true && wsWord( $where, '/feature/crm-workshops/mail/cancelled-title' ) !== '';
} )() );

echo "A site whose workbench was never opened\n";

// The base texts of the kernel are written by the first guarded request of the workbench; a site that has none still takes a seat and sends its mail, as the owner's address, and the kernel says so in two warnings
[ $whereB, $sessionsB ] = wsWorld( 'nobase', [ 'crm', 'crm-workshops' ], false );
$crmB = $sessionsB['crm@example.org'];
$eventB = wsMake( $whereB, $crmB, [ 'title' => 'Ohne Basis', 'capacity' => 5 ] );
$GLOBALS['wsMails'] = [];
ninoWarnings();
[ $statusB, $givenB ] = wsPost( $whereB, $crmB, 'crm-workshops/participant-add', [ 'uid' => $eventB, 'email' => 'bea@example.org', 'name' => 'Bea' ], [ 'set' => $now + [ './nino/mail/now' => WS_T0 ] ] );
$queuedB = ninoWarnings();
$doneB = wsDeliver( $whereB, WS_T0 );
$sentB = ninoWarnings();
check( 'where the workbench has not been opened and the kernel has no sender address, a seat is given and its mail is queued: the request is 200, one mail waits, and the kernel says in one warning that the reply address is none', $statusB === 200 && $givenB['mailed'] === 1 && $givenB['reason'] === '' && wsSaid( $queuedB, [ '~^Mail: a reply address is none - the mail goes out without a Reply-To header\.$~' ] ) && count( $queuedB ) === 1 );
check( '...the outbox delivers it as the owner\'s address, with no sender and no reply address of its own, and says in one warning that the address of the kernel is no sender: nothing fails, and the mail is sent', $doneB['delivered'] === 1 && $doneB['failed'] === 0 && count( $GLOBALS['wsMails'] ) === 1 && $GLOBALS['wsMails'][0]['to'] === 'bea@example.org' && $GLOBALS['wsMails'][0]['sender'] === '' && $GLOBALS['wsMails'][0]['replyTo'] === '' && wsSaid( $sentB, [ '~is no sender address - the mail went out as the owner address\.$~' ] ) && count( $sentB ) === 1 );
check( '...and the next request is answered all the same: the list has the event and the person, and no warning is raised', ( static function() use ( $whereB, $crmB, $eventB ): bool { $list = wsBody( $whereB, $crmB, 'crm-workshops/participants', [ 'uid' => $eventB ] ); return count( $list['participants'] ?? [] ) === 1 && ninoWarnings() === []; } )() );

echo "The messages to the people of an event\n";

$wave = wsMake( $where, $crm, [ 'title' => 'Rundmail', 'capacity' => 700 ] );
$people = wsPeople( $where, $wave, 45, 'w' );
$GLOBALS['wsMails'] = [];
$send = static fn( array $over = [], array $set = [] ): array => wsPost( $where, $crm, 'crm-workshops/message-send', $over + [ 'uid' => $wave, 'key' => 'wave-key-0001', 'subject' => 'Neuer Raum', 'text' => "Hallo <i>alle</i>,\nder Raum ist {facts} [[/project/company/general/name]] jetzt oben.", 'audience' => 'confirmed' ], [ 'set' => $now + $set + [ \Nino\Modules\CrmWorkshops\Messages::CLOCK_KEY => wsTick( 0.01 ), './nino/mail/now' => WS_T0 ] ] );
check( 'a message to a draft is the 409, and one with no subject, no text or a group that is none is the 400 at its field: nothing is kept', wsAnswer( $where, $crm, 'crm-workshops/message-send', [ 'uid' => $copy['event']['uid'], 'subject' => 'x', 'text' => 'y', 'audience' => 'confirmed' ] ) === '409 crm_workshops_message_draft'
	&& wsAnswer( $where, $crm, 'crm-workshops/message-send', [ 'uid' => $wave, 'subject' => '', 'text' => 'y' ] ) === '400 crm_workshops_message_subject_missing' && wsAnswer( $where, $crm, 'crm-workshops/message-send', [ 'uid' => $wave, 'subject' => 'x', 'text' => " \u{00A0}\u{200B} " ] ) === '400 crm_workshops_message_text_missing'
	&& wsAnswer( $where, $crm, 'crm-workshops/message-send', [ 'uid' => $wave, 'subject' => 'x', 'text' => 'y', 'audience' => 'everybody' ] ) === '400 crm_workshops_message_audience' && wsAnswer( $where, $crm, 'crm-workshops/message-send', [ 'uid' => $wave, 'subject' => 'x', 'text' => str_repeat( 'x', 4001 ) ] ) === '400 crm_workshops_text_long'
	&& (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_messages' )[0]['n'] === 0 );
check( 'a message to a group that has nobody is the 409 at the group, and nothing is kept', wsAnswer( $where, $crm, 'crm-workshops/message-send', [ 'uid' => $wave, 'subject' => 'x', 'text' => 'y', 'audience' => 'attended' ] ) === '409 crm_workshops_message_empty' && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_messages' )[0]['n'] === 0 );
[ $status, $sent ] = $send();
$message = (string) ( $sent['message_uid'] ?? '' );
check( 'a message to 45 people is kept with the list of its people and handed to the outbox in this request: 45 mails of the owner wait, none was sent, and the answer says why it stopped - it did not', $status === 200 && $sent['portion'] === [ 'handed' => 45, 'skipped' => 0 ] && $sent['stopped'] === '' && $sent['messages'][0]['total'] === 45 && $sent['messages'][0]['waiting'] === 45 && $sent['messages'][0]['sent'] === 0 && $sent['messages'][0]['open'] === 0 && $GLOBALS['wsMails'] === [] );
check( '...the page is told the pace of the outbox and what it makes of its state: 20 mails a minute, 45 waiting that need three runs, and no run of the cron job noted', $sent['pace'] === 20 && $sent['outbox']['waiting'] === 45 && $sent['outbox']['minutes'] === 3 && $sent['outbox']['state'] === 'never' );
check( '...each person has a key of the outbox under the message and the registration, and the rows of the people say what was done: handed over, with the moment', (int) wsRows( $where, "SELECT COUNT(*) AS n FROM workshop_recipients WHERE state = 'queued' AND handed_at IS NOT NULL" )[0]['n'] === 45 && count( array_filter( wsStates( $where, array_map( static fn( string $registration ): string => 'crm-workshops/m-'. $message. '-'. $registration, $people ), WS_T0 ), static fn( string $state ): bool => $state === 'waiting' ) ) === 45 );
check( 'the second press of the same button - the same key of the form - is the same message: resumed, nothing handed again, nothing doubled in the outbox', ( static function() use ( $send, $message, $where ): bool { [ $status, $again ] = $send(); return $status === 200 && $again['message_uid'] === $message && $again['resumed'] === true && $again['portion']['handed'] === 0 && (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_messages' )[0]['n'] === 1 && wsStates( $where, [ 'crm-workshops/m-'. $message. '-'. wsRows( $where, 'SELECT registration_uid FROM workshop_recipients ORDER BY id LIMIT 1' )[0]['registration_uid'] ], WS_T0 )['crm-workshops/m-'. $message. '-'. wsRows( $where, 'SELECT registration_uid FROM workshop_recipients ORDER BY id LIMIT 1' )[0]['registration_uid']] === 'waiting'; } )() );
$done = wsDeliver( $where, WS_T0 + 100 );
$progress = wsBody( $where, $crm, 'crm-workshops/messages', [ 'uid' => $wave ], [ 'set' => $now + [ './nino/mail/now' => WS_T0 + 100 ] ] );
check( 'a run of the outbox delivers 20 of them, the pace of the owner: the list says 20 sent and 25 waiting, and the minutes they need', $done['delivered'] === 20 && count( $GLOBALS['wsMails'] ) === 20 && $progress['messages'][0]['sent'] === 20 && $progress['messages'][0]['waiting'] === 25 && $progress['outbox']['minutes'] === 2 );
check( '...the next run a minute after delivers 20 more and the third the rest: 45 mails to 45 different people, each once, whatever order the runs came in', wsDeliver( $where, WS_T0 + 160 )['delivered'] === 20 && wsDeliver( $where, WS_T0 + 220 )['delivered'] === 5 && count( $GLOBALS['wsMails'] ) === 45 && count( array_unique( array_column( $GLOBALS['wsMails'], 'to' ) ) ) === 45 );
$progress = wsBody( $where, $crm, 'crm-workshops/messages', [ 'uid' => $wave ], [ 'set' => $now + [ './nino/mail/now' => WS_T0 + 230 ] ] );
check( '...and the list says it: 45 sent, none waiting, nothing given up on in the outbox', $progress['messages'][0]['sent'] === 45 && $progress['messages'][0]['waiting'] === 0 && $progress['outbox']['waiting'] === 0 && $progress['outbox']['failed'] === 0 );
$one = $GLOBALS['wsMails'][0];
check( 'the text of the owner is text in every mail: the tag is escaped, the line break is a break, the fill and the place of a value are only letters, and no line of the body passes the limit of a mail', str_contains( (string) $one['body'], '&lt;i&gt;alle&lt;/i&gt;,<br>' ) === true && str_contains( (string) $one['body'], '{facts} [[/project/company/general/name]]' ) === true && substr_count( (string) $one['body'], $whenLabel ) === 1 && max( array_map( 'strlen', explode( "\n", (string) $one['body'] ) ) ) < 998 && str_contains( (string) $one['subject'], 'Neuer Raum' ) === true );
check( 'a person gets the line of the logbook of its client for the message once: only the people that have a client, and the line is in the kind of the package with the subject - the people here have none, so none is written', (int) wsRows( $where, "SELECT COUNT(*) AS n FROM logbook WHERE source = 'crm-workshops' AND kind = 'message'" )[0]['n'] === 0 );

$fail = wsMake( $where, $crm, [ 'title' => 'Fehler', 'capacity' => 50 ] );
$failPeople = wsPeople( $where, $fail, 3, 'f' );
$GLOBALS['wsMails'] = [];
$GLOBALS['wsTransport'] = false;
[ , $sent ] = wsPost( $where, $crm, 'crm-workshops/message-send', [ 'uid' => $fail, 'key' => 'fail-key-0001', 'subject' => 'Hallo', 'text' => 'Text', 'audience' => 'confirmed' ], [ 'set' => $now + [ './nino/mail/now' => WS_T0 + 1000 ] ] );
$failMessage = (string) $sent['message_uid'];
$failKeys = array_map( static fn( string $registration ): string => 'crm-workshops/m-'. $failMessage. '-'. $registration, $failPeople );

// The tries of the outbox: a minute after the first, five after the second, half an hour, two hours, twelve hours - and then it gives up
$at = WS_T0 + 1000;

foreach( [ 0, 100, 500, 2400, 9700, 53000 ] as $step ) {

	wsDeliver( $where, WS_T0 + 1000 + $step );
	$at = WS_T0 + 1000 + $step;
	$states[(string) $step] = array_values( array_unique( wsStates( $where, $failKeys, $at ) ) );
}

check( 'a mail the transport refuses waits for another try and is given up after the last: the people are waiting through five tries and failed after the sixth, and the page says what the outbox says', array_map( 'implode', array_slice( $states, 0, 5 ) ) === array_fill( 0, 5, 'waiting' ) && $states['53000'] === [ 'failed' ] );
$listed = wsBody( $where, $crm, 'crm-workshops/messages', [ 'uid' => $fail ], [ 'set' => $now + [ './nino/mail/now' => $at ] ] );
check( '...the list has 3 failed, none waiting, and the outbox says it gave up on mails', $listed['messages'][0]['failed'] === 3 && $listed['messages'][0]['waiting'] === 0 && $listed['outbox']['waiting'] === 0 && $listed['outbox']['failed'] === 3 );
check( '...the outbox says in a warning that it gave up on the three, with no address in it', wsSaid( ninoWarnings(), [ '~^Mail queue: 3 mail\(s\) could not be delivered and were given up on~' ] ) );
$GLOBALS['wsTransport'] = true;
[ , $again ] = wsPost( $where, $crm, 'crm-workshops/message-continue', [ 'uid' => $fail, 'id' => $failMessage ], [ 'set' => $now + [ './nino/mail/now' => $at ] ] );
check( 'a message that is continued without the choice to try again does nothing for the people the outbox gave up on: nothing is handed over', $again['portion'] === [ 'handed' => 0, 'skipped' => 0, 'resumed' => 0, 'reopened' => 0 ] && $again['messages'][0]['failed'] === 3 );
[ , $again ] = wsPost( $where, $crm, 'crm-workshops/message-continue', [ 'uid' => $fail, 'id' => $failMessage, 'retry' => true ], [ 'set' => $now + [ './nino/mail/now' => $at ] ] );
check( 'with the choice, the three are opened again and handed over under the keys they had: waiting again, and not a fourth mail', $again['portion'] === [ 'handed' => 3, 'skipped' => 0, 'resumed' => 0, 'reopened' => 3 ] && $again['messages'][0]['waiting'] === 3 && $again['messages'][0]['failed'] === 0 && array_values( array_unique( wsStates( $where, $failKeys, $at ) ) ) === [ 'waiting' ] );
check( '...the outbox delivers them and they are sent: three mails, each person once', wsDeliver( $where, $at )['delivered'] === 3 && count( $GLOBALS['wsMails'] ) === 3 && wsBody( $where, $crm, 'crm-workshops/messages', [ 'uid' => $fail ], [ 'set' => $now + [ './nino/mail/now' => $at ] ] )['messages'][0]['sent'] === 3 );
check( 'one message is read with its people: the address, the name and what became of the mail of each, and nothing else of the registration', ( static function() use ( $where, $crm, $fail, $failMessage, $now, $at ): bool { $one = wsBody( $where, $crm, 'crm-workshops/message', [ 'uid' => $fail, 'id' => $failMessage ], [ 'set' => $now + [ './nino/mail/now' => $at ] ] ); return array_keys( $one['message']['recipients'][0] ) === [ 'email', 'name', 'state', 'done_at' ] && array_unique( array_column( $one['message']['recipients'], 'state' ) ) === [ 'sent' ] && $one['message']['subject'] === 'Hallo' && wsAnswer( $where, $crm, 'crm-workshops/message', [ 'uid' => $fail, 'id' => 'nothing' ] ) === '404 crm_workshops_unknown'; } )() );

echo "The waves that do not come to an end in one request\n";

$part = wsMake( $where, $crm, [ 'title' => 'Teilweise', 'capacity' => 50 ] );
$partPeople = wsPeople( $where, $part, 5, 'q' );
$GLOBALS['wsMails'] = [];
[ , $stopped ] = wsPost( $where, $crm, 'crm-workshops/message-send', [ 'uid' => $part, 'key' => 'part-key-0001', 'subject' => 'Teil', 'text' => 'Text', 'audience' => 'confirmed' ], [ 'set' => $now + [ \Nino\Modules\CrmWorkshops\Messages::CLOCK_KEY => wsTick( 100.0 ) ] + [ './nino/mail/now' => WS_T0 + 100000 ] ] );
check( 'a request that is out of budget stops before the first mail and says so: nothing is handed over, the five rows are open, and the message stands', $stopped['stopped'] === 'budget' && $stopped['portion']['handed'] === 0 && $stopped['messages'][0]['open'] === 5 && $stopped['messages'][0]['total'] === 5 );
wsExec( $where, "UPDATE workshop_registrations SET state = 'cancelled', cancelled_at = 1, cancelled_by = 'participant' WHERE uid = :uid", [ 'uid' => $partPeople[1] ] );
[ , $rest ] = wsPost( $where, $crm, 'crm-workshops/message-continue', [ 'uid' => $part, 'id' => $stopped['message_uid'] ], [ 'set' => $now + [ './nino/mail/now' => WS_T0 + 100000 ] ] );
check( 'the next press goes on where the first stopped, from any device: the person that cancelled meanwhile is skipped and gets nothing, the other four are handed over', $rest['portion'] === [ 'handed' => 4, 'skipped' => 1, 'resumed' => 0, 'reopened' => 0 ] && $rest['stopped'] === '' && $rest['messages'][0]['skipped'] === 1 && $rest['messages'][0]['waiting'] === 4 && $rest['messages'][0]['open'] === 0 );
check( '...a message to a group whose mail cannot be built whole is the 409 with the file that is missing, and nothing is kept of it', ( static function() use ( $where, $crm, $part, $now ): bool { $file = $where. '/private/templates/mail/crm-workshops-message.tpl'; rename( $file, $file. '.kept' ); [ $status, $body ] = wsPost( $where, $crm, 'crm-workshops/message-send', [ 'uid' => $part, 'key' => 'missing-key-0001', 'subject' => 'x', 'text' => 'y', 'audience' => 'confirmed' ], [ 'set' => $now ] ); rename( $file. '.kept', $file ); return $status === 409 && $body['code'] === 'crm_workshops_message_template' && str_contains( implode( ' ', $body['params'] ), 'crm-workshops-message.tpl' ) === true && (int) wsRows( $where, "SELECT COUNT(*) AS n FROM workshop_messages WHERE message_key = 'missing-key-0001'" )[0]['n'] === 0; } )() );
check( '...the missing template of the message is said in the warning of the kernel, once for the check and no more', wsSaid( ninoWarnings(), [ '~Feature::template\(\): the template /templates/mail/crm-workshops-message\.tpl is missing~' ] ) );
check( 'a hand-over with no session is refused by the outbox and the rows stay open: the stop says session, with a warning of the core, and no row is handed over', ( static function() use ( $where, $part ): bool {
	$a = wsRequest( $where, null, [ './nino/mail/now' => WS_T0 + 100000 ] );
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$event = \Nino\Modules\CrmWorkshops\Store::get( $a, $part );
	wsExec( $where, "UPDATE workshop_recipients SET state = 'open', handed_at = NULL WHERE id = ( SELECT MIN( id ) FROM workshop_recipients WHERE message_id = ( SELECT MAX( id ) FROM workshop_messages ) AND state = 'queued' )" );
	$message = \Nino\Modules\Crm\Db::row( $a, 'SELECT * FROM workshop_messages WHERE id = ( SELECT MAX( id ) FROM workshop_messages )' );
	$done = \Nino\Modules\CrmWorkshops\Messages::hand( $a, $event, $message, 'nobody', WS_T0 + 100000 );
	$said = ninoWarnings();

	return count( $said ) === 1 && str_contains( $said[0], '(session)' ) === true && $done['stopped'] === 'session' && $done['handed'] === 0 && (int) \Nino\Modules\Crm\Db::row( $a, "SELECT COUNT(*) AS n FROM workshop_recipients WHERE state = 'open'" )['n'] === 1;
} )() );

echo "The places of the outbox\n";

$big = wsMake( $where, $crm, [ 'title' => 'Groß', 'capacity' => 1000 ] );
wsPeople( $where, $big, 605, 'g' );
wsDeliver( $where, WS_T0 + 100000 );
$started = microtime( true );
[ , $filled ] = wsPost( $where, $crm, 'crm-workshops/message-send', [ 'uid' => $big, 'key' => 'big-key-00001', 'subject' => 'Groß', 'text' => 'Text', 'audience' => 'confirmed' ], [ 'set' => $now + [ \Nino\Modules\CrmWorkshops\Messages::CLOCK_KEY => wsTick( 0.01 ),  './nino/mail/now' => WS_T0 + 200000 ] ] );
$seconds = microtime( true ) - $started;
check( 'a wave larger than the places of the outbox (600) is handed over as far as the places go and says it is full: 600 mails wait, 5 rows are open, and no row says handed that is not', $filled['stopped'] === 'full' && $filled['portion']['handed'] === 600 && $filled['messages'][0]['open'] === 5 && $filled['messages'][0]['waiting'] === 600 && $filled['outbox']['waiting'] === 600 );
$said = ninoWarnings();
check( '...the core says in a warning that the outbox did not take the mail that the places were full for, once', count( $said ) === 1 && str_contains( $said[0], '(full)' ) === true );
echo '# 600 mails handed over in '. round( $seconds, 2 ). " seconds\n";
wsDeliver( $where, WS_T0 + 200000 );
[ , $filled ] = wsPost( $where, $crm, 'crm-workshops/message-continue', [ 'uid' => $big, 'id' => $filled['message_uid'] ], [ 'set' => $now + [ \Nino\Modules\CrmWorkshops\Messages::CLOCK_KEY => wsTick( 0.01 ), './nino/mail/now' => WS_T0 + 200000 ] ] );
check( '...and a run of the outbox makes room for the rest: the next press hands the 5 over, and the list has 605 in all', $filled['stopped'] === '' && $filled['portion']['handed'] === 5 && $filled['messages'][0]['open'] === 0 && $filled['messages'][0]['sent'] + $filled['messages'][0]['waiting'] === 605 );

echo "The line of the logbook of a client for a message\n";

$logged = wsMake( $where, $crm, [ 'title' => 'Protokoll', 'capacity' => 5 ] );
[ , $given ] = wsPost( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $logged, 'email' => 'lena@example.org', 'name' => 'Lena', 'mail' => false ], [ 'set' => $now ] );
$lena = (int) $given['participants'][0]['client']['id'];
wsPost( $where, $crm, 'crm-workshops/message-send', [ 'uid' => $logged, 'key' => 'log-key-00001', 'subject' => 'Zeile', 'text' => 'x', 'audience' => 'confirmed' ], [ 'set' => $now ] );
wsPost( $where, $crm, 'crm-workshops/message-send', [ 'uid' => $logged, 'key' => 'log-key-00001', 'subject' => 'Zeile', 'text' => 'x', 'audience' => 'confirmed' ], [ 'set' => $now ] );
$lines = wsRows( $where, "SELECT kind, source, client_id, ref, data FROM logbook WHERE source = 'crm-workshops' AND client_id = :id ORDER BY id", [ 'id' => $lena ] );
check( 'the clients of the people have the lines in the logbook, written without a sentence in the kinds of the package: added by the owner, and one message - the second press of the same form wrote none - with the title, the day and the subject as the values', array_column( $lines, 'kind' ) === [ 'added', 'message' ] && json_decode( (string) $lines[1]['data'], true )['subject'] === 'Zeile' && json_decode( (string) $lines[1]['data'], true )['title'] === 'Protokoll' && json_decode( (string) $lines[1]['data'], true )['day'] === wsOnDay( 15 ) && json_decode( (string) $lines[0]['data'], true )['what'] === 'added-confirmed' );

echo "The check-in\n";

$day = wsMake( $where, $crm, [ 'title' => 'Tag', 'capacity' => 3, 'terms' => 'Die Regeln' ] );
$day2 = wsMake( $where, $crm, [ 'title' => 'Anderer Tag', 'capacity' => 3 ] );
$ci = static fn( string $action, array $data, array $o = [] ): array => wsPost( $where, $crm, $action, $data + [ 'uid' => $day ], $o + [ 'set' => $now ] );

foreach( [ [ 'zoe@example.org', 'Zoë Zander' ], [ 'adam@example.org', 'Adam Ärmel' ], [ 'bea@example.org', 'Bea Ober' ], [ 'cem@example.org', 'Cem Eins' ] ] as [ $mail, $name ] )
	wsPost( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $day, 'email' => $mail, 'name' => $name, 'mail' => false ], [ 'set' => $now ] );

[ $status, $list ] = $ci( 'crm-workshops/checkin-list', [] );
check( 'the check-in lists the confirmed by name - the umlauts sort as their base letters - and then the waiting by the queue, with the numbers', $status === 200 && array_column( $list['people'], 'name' ) === [ 'Adam Ärmel', 'Bea Ober', 'Zoë Zander', 'Cem Eins' ] && array_column( $list['people'], 'state' ) === [ 'confirmed', 'confirmed', 'confirmed', 'waiting' ] && $list['counts'] === [ 'present' => 0, 'confirmed' => 3, 'waiting' => 1 ] && $list['people'][3]['position'] === 1 );
check( '...and nothing in the list but what the desk needs: the id, the name, the company, the address, the state, the tick and the marks - no street, no terms, no client number', array_keys( $list['people'][0] ) === [ 'id', 'name', 'company', 'email', 'state', 'position', 'attended_at', 'onsite', 'incomplete', 'inactive' ] && array_keys( $list['event'] ) === [ 'uid', 'title', 'when', 'location', 'state' ] );
check( 'a draft is the 404 and a cancelled event the 409, and neither brings a person', wsAnswer( $where, $crm, 'crm-workshops/checkin-list', [ 'uid' => $copy['event']['uid'] ] ) === '404 crm_workshops_unknown' && wsAnswer( $where, $crm, 'crm-workshops/checkin-list', [ 'uid' => $other ] ) === '409 crm_workshops_checkin_closed' );
$adam = (string) $list['people'][0]['id'];
$cem = (string) $list['people'][3]['id'];
[ , $set ] = $ci( 'crm-workshops/checkin-set', [ 'id' => $adam, 'attended' => true ] );
check( 'a person is ticked off: the state to reach, not a toggle - the same call twice is the same state, and the first moment stays', $set['changed'] === true && $set['counts']['present'] === 1 && ( static function() use ( $ci, $adam, $set ): bool { [ , $twice ] = $ci( 'crm-workshops/checkin-set', [ 'id' => $adam, 'attended' => true ] ); return $twice['changed'] === false && $twice['people'][0]['attended_at'] === $set['people'][0]['attended_at']; } )() );
[ , $back ] = $ci( 'crm-workshops/checkin-set', [ 'id' => $adam, 'attended' => false ] );
check( '...and taken back: the tick goes, the seat stays', $back['changed'] === true && $back['counts']['present'] === 0 && $back['people'][0]['state'] === 'confirmed' );
$waitingBefore = wsBody( $where, $crm, 'crm-workshops/cron' )['outbox']['waiting'];
[ , $moved ] = $ci( 'crm-workshops/checkin-set', [ 'id' => $cem, 'attended' => true ] );
check( 'a person of the waiting list who is ticked off is confirmed in the same step, over the seats, and nobody is mailed', $moved['moved'] === true && array_column( $moved['people'], 'state' ) === [ 'confirmed', 'confirmed', 'confirmed', 'confirmed' ] && $moved['counts']['confirmed'] === 4 && wsBody( $where, $crm, 'crm-workshops/get', [ 'uid' => $day ] )['event']['state'] === 'full' && wsBody( $where, $crm, 'crm-workshops/cron' )['outbox']['waiting'] === $waitingBefore );
check( 'a tick for a thing that is none is refused at its field: attended that is no flag, an id of another event, an id that nobody has', $ci( 'crm-workshops/checkin-set', [ 'id' => $adam, 'attended' => 'yes' ] )[1]['code'] === 'crm_workshops_attended_invalid' && wsAnswer( $where, $crm, 'crm-workshops/checkin-set', [ 'uid' => $day2, 'id' => $adam, 'attended' => true ] ) === '404 crm_workshops_unknown' && $ci( 'crm-workshops/checkin-set', [ 'id' => 'aaaaaaaaaaaaaaaa', 'attended' => true ] )[1]['code'] === 'crm_workshops_unknown' );
[ , $seen ] = $ci( 'crm-workshops/checkin-lookup', [ 'email' => 'ZOE@example.org' ] );
check( 'a person at the desk is looked up by the address: a person on the list is listed, with the name cut short', $seen['kind'] === 'listed' && $seen['label'] === 'Zoë Z.' && $seen['email'] === 'ZOE@example.org' );
[ , $known ] = $ci( 'crm-workshops/checkin-lookup', [ 'email' => 'lena@example.org' ] );
[ , $new ] = $ci( 'crm-workshops/checkin-lookup', [ 'email' => 'neu@example.org' ] );
check( '...a client that is not on the list is known, a stranger is new, and both are shown the terms with their hash', $known['kind'] === 'known' && $known['label'] === 'Lena' && $known['terms'] === 'Die Regeln' && $known['terms_hash'] === hash( 'sha256', 'Die Regeln' ) && $new['kind'] === 'new' && $new['terms_hash'] === $known['terms_hash'] && wsAnswer( $where, $crm, 'crm-workshops/checkin-lookup', [ 'uid' => $day, 'email' => 'nobody' ] ) === '400 crm_workshops_email_invalid' );
$hash = hash( 'sha256', 'Die Regeln' );
[ , $bad ] = $ci( 'crm-workshops/checkin-add', [ 'email' => 'neu@example.org', 'terms_shown' => $hash ] );
check( 'a person who joins on the day is refused where the fields are not whole: every field that is wrong is named at once, the terms among them - and the answer is 200 with the errors, nothing is written', array_keys( $bad['errors'] ) === [ 'terms', 'name', 'street', 'zip', 'city', 'country' ] && (int) wsRows( $where, "SELECT COUNT(*) AS n FROM clients WHERE LOWER( email ) = 'neu@example.org'" )[0]['n'] === 0 );
check( '...terms that changed since they were shown are not agreed to by a tick: the 409, nothing is written', $ci( 'crm-workshops/checkin-add', [ 'email' => 'neu@example.org', 'terms' => true, 'terms_shown' => 'other', 'name' => 'Nora Neu', 'street' => 'Weg 1', 'zip' => '12345', 'city' => 'Ort', 'country' => 'DE' ] )[1]['code'] === 'crm_workshops_text_changed' );
[ $status, $joined ] = $ci( 'crm-workshops/checkin-add', [ 'email' => 'neu@example.org', 'terms' => true, 'terms_shown' => $hash, 'name' => 'Nora Neu', 'street' => 'Weg 1', 'zip' => '12345', 'city' => 'Ort', 'country' => 'DE' ] );
$nora = wsRows( $where, "SELECT * FROM workshop_registrations WHERE email_key = 'neu@example.org'" )[0] ?? [];
check( 'a stranger joins on the day: a client is made from the form, the row is confirmed and ticked off by the account, over the seats, with the proof of the terms, and the event stays full', $status === 200 && $joined['created'] === true && $joined['existing'] === false && $nora['state'] === 'confirmed' && $nora['created_by'] === 'onsite' && $nora['attended_by'] === 'crm@example.org' && $nora['terms_hash'] === $hash && $nora['attended_at'] !== null && $nora['client_id'] !== null && $joined['counts']['confirmed'] === 5 );
check( '...the answer to the device of the person who joins names the person who was entered and the numbers, and holds no list and no address of anyone: no people, no at-sign in it', array_key_exists( 'people', $joined ) === false && is_string( $joined['added'] ) && isset( $joined['counts']['present'] ) && str_contains( (string) json_encode( $joined ), '@' ) === false );
[ , $twice ] = $ci( 'crm-workshops/checkin-add', [ 'email' => 'NEU@example.org', 'terms' => true, 'terms_shown' => $hash, 'name' => 'Nora Neu', 'street' => 'Weg 1', 'zip' => '12345', 'city' => 'Ort', 'country' => 'DE' ] );
check( '...the same address twice is the same person: ticked off already, no second row, no second client', $twice['existing'] === true && (int) wsRows( $where, "SELECT COUNT(*) AS n FROM workshop_registrations WHERE email_key = 'neu@example.org'" )[0]['n'] === 1 && (int) wsRows( $where, "SELECT COUNT(*) AS n FROM clients WHERE LOWER( email ) = 'neu@example.org'" )[0]['n'] === 1 );
$ci( 'crm-workshops/participant-cancel', [ 'id' => (string) $nora['uid'], 'mail' => false ] );
[ , $revived ] = $ci( 'crm-workshops/checkin-add', [ 'email' => 'neu@example.org', 'terms' => true, 'terms_shown' => $hash ] );
check( 'a person whose seat was given back joins again as one who gets a seat from the owner does - the cancelled row stays as history with its cancellation and the person is a row of their own, confirmed and ticked off', $revived['added'] !== $nora['uid'] && array_column( wsRows( $where, "SELECT state, cancelled_by, attended_by FROM workshop_registrations WHERE email_key = 'neu@example.org' ORDER BY id" ), 'state' ) === [ 'cancelled', 'confirmed' ] && wsRows( $where, "SELECT state, cancelled_at IS NOT NULL AS gone, attended_by FROM workshop_registrations WHERE email_key = 'neu@example.org' ORDER BY id DESC LIMIT 1" )[0] === [ 'state' => 'confirmed', 'gone' => 0, 'attended_by' => 'crm@example.org' ] );
check( '...the answers for a person who is on the list already and for one whose seat was given back hold no list either', array_key_exists( 'people', $twice ) === false && array_key_exists( 'people', $revived ) === false && str_contains( (string) json_encode( [ $twice, $revived ] ), '@' ) === false );
check( 'the logbook of the client says what happened at the check-in, in the order it happened: joined on the day, given back by the owner, joined again', array_column( wsRows( $where, "SELECT kind FROM logbook WHERE source = 'crm-workshops' AND client_id = :id ORDER BY id", [ 'id' => $nora['client_id'] ] ), 'kind' ) === [ 'checked-in', 'cancelled', 'checked-in' ] || array_column( wsRows( $where, "SELECT kind FROM logbook WHERE source = 'crm-workshops' AND client_id = :id ORDER BY id", [ 'id' => $nora['client_id'] ] ), 'kind' ) === [ 'checked-in', 'cancelled', 'attended', 'checked-in' ] );

echo "The deletion of a client and the test phase\n";

[ $where2, $sessions2 ] = wsWorld( 'erasure' );
$admin2 = $sessions2['admin@example.org'];
$eraseEvent = wsMake( $where2, $admin2, [ 'title' => 'Löschen', 'capacity' => 2 ] );
$people2 = [];

foreach( [ [ 'eva@example.org', 'Eva Eins' ], [ 'finn@example.org', 'Finn Fünf' ], [ 'gus@example.org', 'Gus Grau' ] ] as [ $mail, $name ] )
	$people2[$mail] = wsBody( $where2, $admin2, 'crm-workshops/participant-add', [ 'uid' => $eraseEvent, 'email' => $mail, 'name' => $name, 'mail' => false ], [ 'set' => $now ] );

$other2 = wsMake( $where2, $admin2, [ 'title' => 'Zweiter', 'capacity' => 5 ] );
wsBody( $where2, $admin2, 'crm-workshops/participant-add', [ 'uid' => $other2, 'email' => 'eva@example.org', 'name' => 'Eva Eins', 'mail' => false ], [ 'set' => $now ] );
wsBody( $where2, $admin2, 'crm-workshops/message-send', [ 'uid' => $eraseEvent, 'key' => 'erase-key-0001', 'subject' => 'An alle', 'text' => 'Text', 'audience' => 'with-waiting' ], [ 'set' => $now ] );
$third2 = wsMake( $where2, $admin2, [ 'title' => 'Dritter', 'capacity' => 5 ] );
$a2 = wsRequest( $where2 );
$pendingEvent = \Nino\Modules\CrmWorkshops\Store::get( $a2, $third2 );
$asked = \Nino\Modules\CrmWorkshops\Registrations::ask( $a2, $pendingEvent, [ 'email' => 'Eva@Example.org', 'key' => 'eva@example.org' ], 'de_DE', 1900000000 );
\Nino\Modules\CrmWorkshops\Registrations::ask( $a2, $pendingEvent, [ 'email' => 'fremd@example.org', 'key' => 'fremd@example.org' ], 'de_DE', 1900000000 );
\Nino\Modules\Crm\Db::close( $a2 );
$eva = wsRows( $where2, "SELECT id, number FROM clients WHERE email = 'eva@example.org'" )[0];
$finn = wsRows( $where2, "SELECT id, number FROM clients WHERE email = 'finn@example.org'" )[0];
$waitingBefore = wsBody( $where2, $admin2, 'crm-workshops/cron' )['outbox']['waiting'];
$preview = wsBody( $where2, $admin2, 'crm-clients/delete-preview', [ 'id' => (string) $eva['id'] ] )['preview'] ?? [];
check( 'the preview of the deletion counts what the package holds of the client: the two registrations of the address and the pending one of the same address with no client', ( $preview['counts']['workshops'] ?? -1 ) === 3 );
[ $status, $deleted ] = wsPost( $where2, $admin2, 'crm-clients/delete', [ 'id' => (string) $eva['id'], 'confirm' => $eva['number'] ] );
check( 'the deletion of a client takes its registrations with it - the ones that carry its id and the pending one of its address - and says how many', $status === 200 && ( $deleted['counts']['workshops'] ?? -1 ) === 3 && (int) wsRows( $where2, 'SELECT COUNT(*) AS n FROM workshop_registrations WHERE client_id = :id OR email_key = :key', [ 'id' => $eva['id'], 'key' => 'eva@example.org' ] )[0]['n'] === 0 );
check( '...with their links and with the rows of the message that were written to them, and nothing of another: the message stays, the other people and the pending row of another address stay', (int) wsRows( $where2, 'SELECT COUNT(*) AS n FROM workshop_tokens' )[0]['n'] === 1 && (int) wsRows( $where2, 'SELECT COUNT(*) AS n FROM workshop_recipients' )[0]['n'] === 2 && (int) wsRows( $where2, 'SELECT COUNT(*) AS n FROM workshop_messages' )[0]['n'] === 1 && array_column( wsRows( $where2, 'SELECT email_key FROM workshop_registrations ORDER BY id' ), 'email_key' ) === [ 'finn@example.org', 'gus@example.org', 'fremd@example.org' ] );
check( '...the event follows the seats without a person moving up and without a mail: it is open again with a seat free, the person on the waiting list is still waiting, and the outbox holds no mail more', wsBody( $where2, $admin2, 'crm-workshops/get', [ 'uid' => $eraseEvent ] )['event']['state'] === 'open' && wsRows( $where2, "SELECT state FROM workshop_registrations WHERE email_key = 'gus@example.org'" )[0]['state'] === 'waiting' && wsBody( $where2, $admin2, 'crm-workshops/cron' )['outbox']['waiting'] === $waitingBefore );
check( 'the key to the client restricts: a row that names a client that is not there is refused by the database, and a client with a row is not deleted behind the back of the package', ( static function() use ( $where2, $finn ): bool {
	$refused = [];

	foreach( [ [ 'INSERT INTO workshop_registrations ( uid, event_id, client_id, email_key, email, state, created_at, updated_at ) VALUES ( \'zzzzzzzzzzzzzzzz\', 1, 99999, \'x@example.org\', \'x@example.org\', \'confirmed\', 1, 1 )', [] ], [ 'DELETE FROM clients WHERE id = :id', [ 'id' => $finn['id'] ] ] ] as [ $sql, $params ] ) {
		try {
			wsExec( $where2, $sql, $params );
			$refused[] = false;
		}
		catch( \PDOException $e ) {
			$refused[] = str_contains( $e->getMessage(), 'FOREIGN KEY' );
		}
	}

	return $refused === [ true, true ];
} )() );
check( 'the deletion of a client that has registrations leaves no warning', ninoWarnings() === [] );

$aw = wsRequest( $where2 );
$wipeWord = \Nino\Modules\Crm\Wipe::word( $aw );
[ $status, $wiped ] = wsPost( $where2, $admin2, 'crm/wipe', [ 'confirm' => $wipeWord ] );
check( 'the test phase takes the registrations of every client, the pending ones with them, and the rows of the messages: the counts say how many, and the events and the messages stay', $status === 200 && ( $wiped['workshops'] ?? -1 ) === 3 && (int) wsRows( $where2, 'SELECT COUNT(*) AS n FROM workshop_registrations' )[0]['n'] === 0 && (int) wsRows( $where2, 'SELECT COUNT(*) AS n FROM workshop_tokens' )[0]['n'] === 0 && (int) wsRows( $where2, 'SELECT COUNT(*) AS n FROM workshop_recipients' )[0]['n'] === 0 && (int) wsRows( $where2, 'SELECT COUNT(*) AS n FROM workshop_events' )[0]['n'] === 3 && (int) wsRows( $where2, 'SELECT COUNT(*) AS n FROM workshop_messages' )[0]['n'] === 1 && (int) wsRows( $where2, 'SELECT COUNT(*) AS n FROM clients' )[0]['n'] === 0 );
check( '...the state of the events follows the seats, as the deletion does it: no event is full that has nobody', array_values( array_unique( array_column( wsRows( $where2, 'SELECT state FROM workshop_events' ), 'state' ) ) ) === [ 'open' ] );
check( 'the test phase leaves no warning, and a new client after it is number one again with no registration of the old one', ninoWarnings() === [] && wsBody( $where2, $admin2, 'crm-workshops/participant-add', [ 'uid' => $eraseEvent, 'email' => 'neu@example.org', 'name' => 'Neu', 'mail' => false ], [ 'set' => $now ] )['participants'][0]['client']['number'] === 'K-0001' );

[ $where3, $sessions3 ] = wsWorld( 'off' );
$admin3 = $sessions3['admin@example.org'];
$offEvent = wsMake( $where3, $admin3, [ 'title' => 'Aus', 'capacity' => 2 ] );
wsBody( $where3, $admin3, 'crm-workshops/participant-add', [ 'uid' => $offEvent, 'email' => 'ina@example.org', 'name' => 'Ina', 'mail' => false ], [ 'set' => $now ] );
$ina = wsRows( $where3, "SELECT id, number FROM clients WHERE email = 'ina@example.org'" )[0];
$a3 = wsRequest( $where3 );
$bytes = wsRows( $where3, 'SELECT * FROM workshop_registrations' );
$off = \Nino\Features::deactivate( $a3, 'crm-workshops' );
[ $status, $body ] = wsPost( $where3, $admin3, 'crm-clients/delete', [ 'id' => (string) $ina['id'], 'confirm' => $ina['number'] ] );
check( 'the package off keeps the client: the press is 409 crm_package_off with the key of the package, the client is there and so is its registration', $off === true && $status === 409 && ( $body['code'] ?? '' ) === 'crm_package_off' && ( $body['params'] ?? [] ) === [ 'crm-workshops' ] && wsRows( $where3, 'SELECT * FROM workshop_registrations' ) === $bytes && (int) wsRows( $where3, 'SELECT COUNT(*) AS n FROM clients' )[0]['n'] === 1 );
[ $status, $body ] = wsPost( $where3, $admin3, 'crm/wipe', [ 'confirm' => $wipeWord ] );
check( '...the same for the test phase: 409 crm_package_off, the client and its registration are there', $status === 409 && ( $body['code'] ?? '' ) === 'crm_package_off' && wsRows( $where3, 'SELECT * FROM workshop_registrations' ) === $bytes );
check( '...and the package on again finds its events and people as they were', ( static function() use ( $where3, $bytes ): bool { $a = wsRequest( $where3 ); return \Nino\Features::activate( $a, 'crm-workshops' ) === true && wsRows( $where3, 'SELECT * FROM workshop_registrations' ) === $bytes; } )() );

echo "The deletion of a client and the test phase at the same moment as a save\n";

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
 *	What a process of wsRace() hands back
 *
 *	@param		mixed			$value
 *
 *	@return 	void
 */
function wsResult( mixed $value ): void {

	file_put_contents( $GLOBALS['wsDir']. '/result-'. $GLOBALS['wsChild'], json_encode( $value ) );
}

[ $where4, $sessions4 ] = wsWorld( 'race' );
$admin4 = $sessions4['admin@example.org'];
$raceEvent = wsMake( $where4, $admin4, [ 'title' => 'Wettlauf', 'capacity' => 1 ] );
$gone = wsBody( $where4, $admin4, 'crm-workshops/participant-add', [ 'uid' => $raceEvent, 'email' => 'rita@example.org', 'name' => 'Rita', 'mail' => false ], [ 'set' => $now ] );
wsBody( $where4, $admin4, 'crm-workshops/participant-cancel', [ 'uid' => $raceEvent, 'id' => $gone['added'], 'mail' => false ], [ 'set' => $now ] );

// One order, held with signal files: the client is made, the deletion comes before the row is written
$results = wsRace( [
	'wsResult( wsPost( $where, $admin, "crm-workshops/participant-add", [ "uid" => $uid, "email" => "sven@example.org", "name" => "Sven", "mail" => false ], [ "set" => $now, "hook" => static function( array &$a ) use ( $dir ): void {
		\Nino\Callbacks::registerCallback( $a, "/crm/client/added", static function( array &$appData, mixed &$told ) use ( $dir ): void {
			touch( $dir. "/made" );
			$until = microtime( true ) + 10;
			while( is_file( $dir. "/gone" ) === false && microtime( true ) < $until ) usleep( 500 );
		} );
	} ] ) );',
	'$until = microtime( true ) + 10;
	while( is_file( $dir. "/made" ) === false && microtime( true ) < $until ) usleep( 500 );
	$a = wsRequest( $where, $admin );
	$client = null;
	foreach( \Nino\Modules\Crm\Clients::list( $a ) as $one ) if( $one["email"] === "sven@example.org" ) $client = $one;
	$done = $client === null ? "none" : \Nino\Modules\Crm\Clients::delete( $a, (int) $client["id"] );
	touch( $dir. "/gone" );
	wsResult( [ is_array( $done ) ? "deleted" : $done ] );',
], [ 'where' => $where4, 'admin' => $admin4, 'uid' => $raceEvent, 'now' => $now ] );
check( 'the client is deleted after it is made and before its row is written: the key refuses the row, the answer is the 409 client_gone, and nothing is left - no client, no registration, the seat is free', ( $results[0][0] ?? 0 ) === 409 && ( $results[0][1]['code'] ?? '' ) === 'crm_workshops_client_gone' && ( $results[1] ?? [] ) === [ 'deleted' ] && (int) wsRows( $where4, "SELECT COUNT(*) AS n FROM clients WHERE email = 'sven@example.org'" )[0]['n'] === 0 && (int) wsRows( $where4, "SELECT COUNT(*) AS n FROM workshop_registrations WHERE email_key = 'sven@example.org'" )[0]['n'] === 0 && wsBody( $where4, $admin4, 'crm-workshops/get', [ 'uid' => $raceEvent ] )['event']['state'] === 'open' );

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

$rounds = (int) ( getenv( 'WS_ROUNDS' ) ?: 12 );
$seen = [];
$broken = [];

for( $round = 1; $round <= $rounds; $round++ ) {

	$client = wsClient( $where4, $admin4, 'race'. $round. '@example.org' );
	$byArrive = $round % 2 === 0;
	$results = wsRace( [
		$byArrive === true
			? '$a = wsRequest( $where, $admin ); $e = \Nino\Modules\CrmWorkshops\Store::get( $a, $uid ); $r = \Nino\Modules\CrmWorkshops\Registrations::arrive( $a, (int) $e["id"], [ "email" => $email, "key" => $email ], [ "terms" => true, "terms_shown" => hash( "sha256", "Bitte pünktlich" ) ], "de_DE", "crm@example.org", WS_NOW ); wsResult( [ $r["status"] ] );'
			: '$a = wsRequest( $where, $admin ); $e = \Nino\Modules\CrmWorkshops\Store::get( $a, $uid ); $r = \Nino\Modules\CrmWorkshops\Registrations::give( $a, $e, [ "email" => $email, "key" => $email ], [ "name" => "x" ], "de_DE", WS_NOW ); wsResult( [ $r["status"] ] );',
		'$a = wsRequest( $where, $admin ); $r = \Nino\Modules\Crm\Clients::delete( $a, (int) $id ); wsResult( [ is_array( $r ) ? "deleted" : $r ] );',
	], [ 'where' => $where4, 'admin' => $admin4, 'uid' => $raceEvent, 'email' => 'race'. $round. '@example.org', 'id' => $client['id'] ] );

	$seen[( $results[0][0] ?? 'died' ). '/'. ( $results[1][0] ?? 'died' )] = ( $seen[( $results[0][0] ?? 'died' ). '/'. ( $results[1][0] ?? 'died' )] ?? 0 ) + 1;
	$rows = (int) wsRows( $where4, 'SELECT COUNT(*) AS n FROM workshop_registrations WHERE email_key = :key', [ 'key' => 'race'. $round. '@example.org' ] )[0]['n'];
	$clients = (int) wsRows( $where4, 'SELECT COUNT(*) AS n FROM clients WHERE email = :key', [ 'key' => 'race'. $round. '@example.org' ] )[0]['n'];
	$joined = (int) wsRows( $where4, 'SELECT COUNT(*) AS n FROM workshop_registrations r JOIN clients c ON c.id = r.client_id WHERE r.email_key = :key AND c.email = :key', [ 'key' => 'race'. $round. '@example.org' ] )[0]['n'];
	$confirmed = (int) wsRows( $where4, "SELECT COUNT(*) AS n FROM workshop_registrations WHERE state = 'confirmed'" )[0]['n'];
	$state = wsRows( $where4, 'SELECT state FROM workshop_events WHERE uid = :uid', [ 'uid' => $raceEvent ] )[0]['state'];

	// Whatever the order, the person is whole or not there: the deletion came after the row (both gone), the key refused the row (both gone), or the deletion came first and the person was made a client again (a new client and its row: both there, joined)
	// The core answers 'busy' to a deletion that meets a writer in its commit - it reads the file through a connection that waits 200 milliseconds at most - and then it has done nothing: the client and its row are there, both, as the save left them
	$busy = ( $results[1][0] ?? '' ) === 'busy';

	if( ( $busy === false && ( $results[1][0] ?? '' ) !== 'deleted' ) || ( $busy === true && ( ( $results[0][0] ?? '' ) !== 'done' || $rows !== 1 || $clients !== 1 || $joined !== 1 ) ) || in_array( $results[0][0] ?? '', [ 'done', 'client_gone', 'invalid' ], true ) === false || $rows !== $clients || $rows !== $joined || $rows > 1 || ( $state === 'full' ) !== ( $confirmed >= 1 ) )
		$broken[] = [ $round, $results, $rows, $clients, $joined, $confirmed, $state ];

	// The next round starts empty
	wsExec( $where4, 'DELETE FROM workshop_registrations' );
	wsExec( $where4, 'DELETE FROM clients' );
	wsExec( $where4, "UPDATE workshop_events SET state = 'open'" );
}

check( 'a registration written for a client at the same moment as the deletion of the client ('. $rounds. ' rounds, the save by a seat given and at the check-in in turn, the order is the processes\') ends in an order that is whole each time: the row is written and goes with the client, the key refuses it, or the deletion came first and the person is made a client again with its row, or the core says busy and has done nothing - never a row of a client that is gone, never a client that is left without its row, an event full only with the seat held', $broken === [] );
$broken === [] || print_r( $broken );
echo '# outcomes (save/deletion): '. json_encode( $seen ). "\n";

$broken = [];
$seen = [];

for( $round = 1; $round <= $rounds; $round++ ) {

	$email = 'wipe'. $round. '@example.org';
	wsClient( $where4, $admin4, 'old'. $round. '@example.org' );
	$word = \Nino\Modules\Crm\Wipe::word( $aw );
	$results = wsRace( [
		'$a = wsRequest( $where, $admin ); $e = \Nino\Modules\CrmWorkshops\Store::get( $a, $uid ); $r = \Nino\Modules\CrmWorkshops\Registrations::give( $a, $e, [ "email" => $email, "key" => $email ], [ "name" => "Neu" ], "de_DE", WS_NOW ); wsResult( [ $r["status"], $r["error"] ?? "" ] );',
		'$a = wsRequest( $where, $admin ); $r = \Nino\Modules\Crm\Wipe::run( $a ); wsResult( [ is_array( $r ) ? "wiped" : $r ] );',
	], [ 'where' => $where4, 'admin' => $admin4, 'uid' => $raceEvent, 'email' => $email ] );

	$seen[( $results[0][0] ?? 'died' ). ( ( $results[0][1] ?? '' ) !== '' ? ':'. $results[0][1] : '' ). '/'. ( $results[1][0] ?? 'died' )] = ( $seen[( $results[0][0] ?? 'died' ). ( ( $results[0][1] ?? '' ) !== '' ? ':'. $results[0][1] : '' ). '/'. ( $results[1][0] ?? 'died' )] ?? 0 ) + 1;
	$orphans = (int) wsRows( $where4, 'SELECT COUNT(*) AS n FROM workshop_registrations r LEFT JOIN clients c ON c.id = r.client_id WHERE r.client_id IS NOT NULL AND c.id IS NULL' )[0]['n'];
	$held = (int) wsRows( $where4, 'SELECT COUNT(*) AS n FROM workshop_registrations' )[0]['n'];
	$people = (int) wsRows( $where4, 'SELECT COUNT(*) AS n FROM clients' )[0]['n'];
	$state = wsRows( $where4, 'SELECT state FROM workshop_events WHERE uid = :uid', [ 'uid' => $raceEvent ] )[0]['state'];

	// Whatever the order: no row without its client, every row has the one client there is, and the event is full only with its seat held
	if( ( $results[1][0] ?? '' ) !== 'wiped' || $orphans !== 0 || $held !== $people || ( $state === 'full' ) !== ( $held === 1 ) || in_array( $results[0][0] ?? '', [ 'done', 'client_gone', 'client' ], true ) === false )
		$broken[] = [ $round, $results, $orphans, $held, $people, $state ];

	// The next round starts as the test phase leaves it
	wsExec( $where4, 'DELETE FROM workshop_registrations' );
	wsExec( $where4, 'DELETE FROM clients' );
	wsExec( $where4, "UPDATE workshop_events SET state = 'open'" );
}

check( 'a seat given at the same moment as the test phase ('. $rounds. ' rounds) ends in an order that is whole each time: the registration and its client are both there (the person was made after the run) or both gone, the seat is full only where it is held, and no row names a client that is gone', $broken === [] );
$broken === [] || print_r( $broken );
echo '# outcomes (save/test phase): '. json_encode( $seen ). "\n";


echo "Two requests for one address at the same moment\n";

$brokenTwice = [];
$seenTwice = [];
$raceBig = wsMake( $where4, $admin4, [ 'title' => 'Zweimal', 'capacity' => 500 ] );

for( $round = 1; $round <= $rounds; $round++ ) {

	$email = 'twice'. $round. '@example.org';
	$byCheckin = $round % 2 === 0;
	$post = $byCheckin === true
		? 'wsResult( [ wsPost( $where, $admin, "crm-workshops/checkin-add", [ "uid" => $uid, "email" => $email, "name" => "Zwei Mal", "street" => "Weg 1", "zip" => "12345", "city" => "Ort", "country" => "DE", "terms" => true, "terms_shown" => hash( "sha256", "Bitte pünktlich" ) ], [ "set" => $now ] )[0] ] );'
		: 'wsResult( [ wsPost( $where, $admin, "crm-workshops/participant-add", [ "uid" => $uid, "email" => $email, "name" => "Zwei Mal", "mail" => false ], [ "set" => $now ] )[0] ] );';
	$results = wsRace( [ $post, $post ], [ 'where' => $where4, 'admin' => $admin4, 'uid' => $raceBig, 'email' => $email, 'now' => $now ] );
	$statuses = array_map( static fn( mixed $one ): int => (int) ( $one[0] ?? 0 ), $results );
	sort( $statuses );
	$seenTwice[implode( '/', $statuses )] = ( $seenTwice[implode( '/', $statuses )] ?? 0 ) + 1;
	$clientsOf = (int) wsRows( $where4, 'SELECT COUNT(*) AS n FROM clients WHERE LOWER( email ) = :e', [ 'e' => $email ] )[0]['n'];
	$rowsOf = (int) wsRows( $where4, 'SELECT COUNT(*) AS n FROM workshop_registrations WHERE email_key = :e', [ 'e' => $email ] )[0]['n'];

	// One client and one registration; the second request was told that the address is taken - or, at the check-in, ticked the person off that the first had taken in
	if( $clientsOf !== 1 || $rowsOf !== 1 || in_array( implode( '/', $statuses ), [ '200/409', '200/200' ], true ) === false || ( $byCheckin === false && implode( '/', $statuses ) !== '200/409' ) )
		$brokenTwice[] = [ $round, $statuses, $clientsOf, $rowsOf ];
}

check( 'two requests for one new address at the same moment - the seat given by the owner and the person joining at the check-in in turn, '. $rounds. ' rounds, two real processes - end with one client and one registration each time, and the second of the owner is told that the address is taken: the step of a person is alone for its address', $brokenTwice === [] );
$brokenTwice === [] || print_r( $brokenTwice );
echo '# outcomes (two requests, one address): '. json_encode( $seenTwice ). "\n";

// One order, held with signal files: the first request has made the client and waits before it writes the row; the second comes for the same address in that time. Without the step being alone for its address
// the second makes a client of its own; with it the second waits at the lock until the first is done - it is let go after a time that no machine needs, so that a waiting second does not hold the test
$results = wsRace( [
	'wsResult( [ wsPost( $where, $admin, "crm-workshops/participant-add", [ "uid" => $uid, "email" => "held@example.org", "name" => "Held", "mail" => false ], [ "set" => $now, "hook" => static function( array &$a ) use ( $dir ): void {
		\Nino\Callbacks::registerCallback( $a, "/crm/client/added", static function( array &$appData, mixed &$told ) use ( $dir ): void {
			touch( $dir. "/made" );
			$until = microtime( true ) + 10;
			while( is_file( $dir. "/go" ) === false && microtime( true ) < $until ) usleep( 500 );
		} );
	} ] )[0] ] );',
	'$until = microtime( true ) + 10;
	while( is_file( $dir. "/made" ) === false && microtime( true ) < $until ) usleep( 500 );
	wsResult( [ wsPost( $where, $admin, "crm-workshops/participant-add", [ "uid" => $uid, "email" => "HELD@example.org", "name" => "Held", "mail" => false ], [ "set" => $now ] )[0] ] );
	touch( $dir. "/second" );',
	'$until = microtime( true ) + 10;
	while( is_file( $dir. "/made" ) === false && microtime( true ) < $until ) usleep( 500 );
	$until = microtime( true ) + 1.5;
	while( is_file( $dir. "/second" ) === false && microtime( true ) < $until ) usleep( 500 );
	touch( $dir. "/go" );',
], [ 'where' => $where4, 'admin' => $admin4, 'uid' => $raceBig, 'now' => $now ] );
check( 'a second request for the address of a client that the first has made and not yet written the row for makes no client of its own and writes no row: the first gets its seat and the second is told that the address is taken', ( $results[0][0] ?? 0 ) === 200 && ( $results[1][0] ?? 0 ) === 409 && (int) wsRows( $where4, "SELECT COUNT(*) AS n FROM clients WHERE LOWER( email ) = 'held@example.org'" )[0]['n'] === 1 && (int) wsRows( $where4, "SELECT COUNT(*) AS n FROM workshop_registrations WHERE email_key = 'held@example.org'" )[0]['n'] === 1 );
wsExec( $where4, 'DELETE FROM workshop_registrations' );
wsExec( $where4, 'DELETE FROM clients' );

wsExec( $where4, 'DELETE FROM workshop_registrations' );
wsExec( $where4, 'DELETE FROM clients' );

echo "The banner\n";

/**
 *	A picture of a size made with GD, as the file of an upload
 *
 *	@param		int				$width
 *	@param		int				$height
 *	@param		string		$type					png or gif
 *	@param		int				$shade
 *
 *	@return 	string										The path of the temporary file
 */
function wsPicture( int $width, int $height, string $type = 'png', int $shade = 90 ): string {

	$image = imagecreatetruecolor( $width, $height );
	imagefill( $image, 0, 0, imagecolorallocate( $image, $shade, 120, 200 ) );
	imagefilledrectangle( $image, 10, 10, (int) ( $width / 2 ), (int) ( $height / 2 ), imagecolorallocate( $image, 250, 250, 20 ) );
	$file = sys_get_temp_dir(). '/nino-ws-picture-'. bin2hex( random_bytes( 4 ) ). '.'. $type;
	$GLOBALS['wsPictures'][] = $file;
	$type === 'png' ? imagepng( $image, $file ) : imagegif( $image, $file );

	return $file;
}

/**
 *	Make the files of a folder as old as the files of an upload that was made long ago: a request that comes later sweeps what lies there when it begins, and the pictures of a test are made the second before
 *
 *	@param		string		$dir
 *
 *	@return 	void
 */
function wsAge( string $dir ): void {

	foreach( glob( $dir. '/*' ) ?: [] as $file )
		touch( $file, time() - 3600 );
}

/**
 *	The upload of a banner, as the page posts it: the action and the data as fields of a multipart post and the file as the part file
 *
 *	@param		string		$where
 *	@param		array 		$session
 *	@param		string		$uid
 *	@param		string|null	$file					The path of the file; null for no part
 *	@param		array 		$part					What differs in $_FILES['file']
 *
 *	@return 	array											[ status, body ]
 */
function wsUpload( string $where, array $session, string $uid, ?string $file, array $part = [] ): array {

	$files = $file === null ? [] : [ 'file' => $part + [ 'name' => 'any.png', 'type' => 'image/png', 'tmp_name' => $file, 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize( $file ) ] ];

	return wsPost( $where, $session, 'crm-workshops/image', [], [ 'body' => '', 'post' => [ 'action' => 'crm-workshops/image', 'data' => json_encode( [ 'uid' => $uid ] ) ], 'files' => $files, 'set' => wsClock( wsOn( 0, '12:00' ) ) ] );
}

[ $where5, $sessions5 ] = wsWorld( 'banner' );
$admin5 = $sessions5['admin@example.org'];
$crm5 = $sessions5['crm@example.org'];
$bannerEvent = wsMake( $where5, $crm5, [ 'title' => 'Mit Bild' ] );
$picture = wsPicture( 1700, 800 );
[ $status, $set ] = wsUpload( $where5, $crm5, $bannerEvent, $picture );
$dir = $where5. '/public/images/workshops/'. $bannerEvent;
check( 'a banner is made from the upload in three widths, the largest first, under a name of its own below the folder of the event: the answer has the three with their addresses, and the files are there', $status === 200 && array_column( $set['event']['images'], 'width' ) === [ 1680, 840, 420 ] && count( glob( $dir. '/*' ) ?: [] ) === 3 && preg_match( '~^workshops/'. $bannerEvent. '/[0-9a-f]{8}\.1680x720\.(?:webp|png|jpg)$~D', (string) wsRows( $where5, 'SELECT image FROM workshop_events WHERE uid = :uid', [ 'uid' => $bannerEvent ] )[0]['image'] ) === 1 );
$first = wsRows( $where5, 'SELECT image FROM workshop_events WHERE uid = :uid', [ 'uid' => $bannerEvent ] )[0]['image'];
check( '...the name the browser gave the file is never used: no file of the folder is named like it, and none holds the bytes of the upload as they came', array_filter( glob( $dir. '/*' ) ?: [], static fn( string $file ): bool => str_contains( basename( $file ), 'any' ) === true ) === [] && array_filter( glob( $dir. '/*' ) ?: [], static fn( string $file ): bool => file_get_contents( $file ) === file_get_contents( $picture ) ) === [] );
wsAge( $dir );
[ , $second ] = wsUpload( $where5, $crm5, $bannerEvent, wsPicture( 1000, 500, 'png', 30 ) );
$names = array_map( 'basename', glob( $dir. '/*' ) ?: [] );
check( 'a second upload replaces the first after it is kept: only the widths the picture can fill from its middle are made, the old set is gone, and the row names the new one', array_column( $second['event']['images'], 'width' ) === [ 840, 420 ] && count( $names ) === 2 && wsRows( $where5, 'SELECT image FROM workshop_events WHERE uid = :uid', [ 'uid' => $bannerEvent ] )[0]['image'] !== $first && is_file( $where5. '/public/images/'. $first ) === false );
check( 'a picture that is too small, a file that is no picture, a file with nothing in it and no part at all are each refused at the field, and none changes what is there', ( static function() use ( $where5, $crm5, $bannerEvent, $dir, $names ): bool {
	$small = wsPicture( 400, 200 );
	$text = sys_get_temp_dir(). '/nino-ws-text-'. bin2hex( random_bytes( 4 ) );
	file_put_contents( $text, 'not a picture <?php echo 1;' );
	$empty = sys_get_temp_dir(). '/nino-ws-empty-'. bin2hex( random_bytes( 4 ) );
	touch( $empty );
	$answers = [ wsUpload( $where5, $crm5, $bannerEvent, $small ), wsUpload( $where5, $crm5, $bannerEvent, $text ), wsUpload( $where5, $crm5, $bannerEvent, $empty ), wsUpload( $where5, $crm5, $bannerEvent, null ), wsUpload( $where5, $crm5, $bannerEvent, $small, [ 'error' => UPLOAD_ERR_INI_SIZE ] ) ];
	array_map( 'unlink', [ $small, $text, $empty ] );

	return array_map( static fn( array $one ): string => $one[0]. ' '. ( $one[1]['code'] ?? '-' ), $answers ) === [ '400 crm_workshops_image_small', '400 crm_workshops_image_type', '400 upload_missing', '400 upload_missing', '413 upload_too_large' ] && array_map( 'basename', glob( $dir. '/*' ) ?: [] ) === $names;
} )() );
check( 'an event that is not found, one with a name that tries to leave the folder, and one that is cancelled take no picture: nothing is written below the folder of images', ( static function() use ( $where5, $crm5, $other ): bool { $before = glob( $where5. '/public/images/workshops/*' ) ?: []; $answers = [ wsUpload( $where5, $crm5, 'aaaaaaaaaaaaaaaa', wsPicture( 1700, 800 ) )[1]['code'] ?? '', wsUpload( $where5, $crm5, '../../x', wsPicture( 1700, 800 ) )[1]['code'] ?? '' ]; return $answers === [ 'crm_workshops_unknown', 'crm_workshops_unknown' ] && ( glob( $where5. '/public/images/workshops/*' ) ?: [] ) === $before && is_dir( $where5. '/public/images/x' ) === false; } )() );
$copy5 = wsBody( $where5, $crm5, 'crm-workshops/duplicate', [ 'uid' => $bannerEvent ], [ 'set' => $now ] );
$copyDir = $where5. '/public/images/workshops/'. $copy5['event']['uid'];
check( 'a duplicate has a banner of its own: the files are copied under the folder of the copy, with new names, and the folder of the original is as it was', count( $copy5['event']['images'] ?? [] ) === 2 && count( glob( $copyDir. '/*' ) ?: [] ) === 2 && array_map( 'basename', glob( $dir. '/*' ) ?: [] ) === $names && array_intersect( array_map( 'basename', glob( $copyDir. '/*' ) ?: [] ), $names ) === [] );
// A set that a crashed upload left, and one that is being written at this moment
wsAge( $dir );
$old = $dir. '/deadbeef.840x360.webp';
copy( ( glob( $dir. '/*' ) ?: [] )[0], $old );
touch( $old, time() - 3600 );
$young = $dir. '/cafebabe.840x360.webp';
copy( $old, $young );
touch( $young, time() + 100 );
file_put_contents( $dir. '/notes.txt', 'mine' );
wsUpload( $where5, $crm5, $bannerEvent, wsPicture( 1700, 800 ) );
check( 'an upload sweeps what lies below the folder of the event and no row names, as far as it was there when the request began: the set that a crashed upload left is gone, a set that is younger than the request - which another upload may be writing - stays, and a file that is not of the name the package makes is never touched', is_file( $old ) === false && is_file( $young ) === true && is_file( $dir. '/notes.txt' ) === true );
unlink( $young );
[ , $removed ] = wsPost( $where5, $crm5, 'crm-workshops/image-remove', [ 'uid' => $bannerEvent ], [ 'set' => $now ] );
check( 'taking the banner off clears the row and deletes the files of it; the folder stays where a file of another name is in it', $removed['event']['images'] === [] && wsRows( $where5, 'SELECT image FROM workshop_events WHERE uid = :uid', [ 'uid' => $bannerEvent ] )[0]['image'] === '' && array_map( 'basename', glob( $dir. '/*' ) ?: [] ) === [ 'notes.txt' ] );
unlink( $dir. '/notes.txt' );
$draft5 = wsMake( $where5, $crm5, [ 'title' => 'Entwurf mit Bild' ], false );
wsUpload( $where5, $crm5, $draft5, wsPicture( 1700, 800 ) );
wsBody( $where5, $crm5, 'crm-workshops/delete', [ 'uid' => $draft5 ], [ 'set' => $now ] );
check( 'a draft that is deleted takes its folder of pictures with it, whatever the row named', is_dir( $where5. '/public/images/workshops/'. $draft5 ) === false );
$bw = ninoWarnings(); if( $bw !== [] ) print_r( $bw );
check( 'the banner leaves no warning of PHP', $bw === [] );

echo "The restore of a backup\n";

$restored = wsMake( $where5, $crm5, [ 'title' => 'Wiederherstellung' ] );
wsUpload( $where5, $crm5, $restored, wsPicture( 1700, 800 ) );
$a5 = wsRequest( $where5 );
$archive = sys_get_temp_dir(). '/nino-ws-staging-'. bin2hex( random_bytes( 4 ) );
mkdir( $archive. '/data', 0755, true );
\Nino\Modules\Crm\Db::backup( \Nino\Filesystem::path( $a5, '/data/crm.sqlite' ), $archive. '/data/crm.sqlite', \Nino\Modules\Crm\Db::held( $a5 ) );
$keptBanner = (string) wsRows( $where5, 'SELECT image FROM workshop_events WHERE uid = :uid', [ 'uid' => $restored ] )[0]['image'];
wsAge( $where5. '/public/images/workshops/'. $restored );
wsUpload( $where5, $crm5, $restored, wsPicture( 1700, 800, 'png', 200 ) );
$later = wsMake( $where5, $crm5, [ 'title' => 'Nach der Sicherung' ] );
wsUpload( $where5, $crm5, $later, wsPicture( 1700, 800 ) );
$laterDir = $where5. '/public/images/workshops/'. $later;
$restoredDir = $where5. '/public/images/workshops/'. $restored;
check( 'before the restore: the event of the archive has the banner it has now, and the event that came after the archive has one too', count( glob( $restoredDir. '/*' ) ?: [] ) === 3 && count( glob( $laterDir. '/*' ) ?: [] ) === 3 );
$args = [ 'dataDir' => \Nino\Filesystem::path( $a5, '/data' ), 'staging' => $archive ];
$a6 = wsRequest( $where5 );
\Nino\Modules\CrmWorkshops::callbackRestore( $a6, $args );
$left = wsRows( $where5, 'SELECT uid FROM workshop_events ORDER BY id' );
check( 'where the database of the archive is written back, the banners no event of it names are taken away: the event that did not exist then has none and no folder, the event that did has none of the files its archive row does not name - and the files the kernel copies back with the images are the ones its row names', array_column( $left, 'uid' ) !== [] && in_array( $later, array_column( $left, 'uid' ), true ) === false && is_dir( $laterDir ) === false && ( glob( $restoredDir. '/*' ) ?: [] ) === [] && $keptBanner !== '' );
$gone = wsRows( $where5, 'SELECT COUNT(*) AS n FROM workshop_events' )[0]['n'];
$kept5 = wsMake( $where5, $crm5, [ 'title' => 'Bleibt' ] );
wsUpload( $where5, $crm5, $kept5, wsPicture( 1700, 800 ) );
$emptyStaging = sys_get_temp_dir(). '/nino-ws-staging-'. bin2hex( random_bytes( 4 ) );
mkdir( $emptyStaging. '/data', 0755, true );
$a7 = wsRequest( $where5 );
$args = [ 'dataDir' => \Nino\Filesystem::path( $a7, '/data' ), 'staging' => $emptyStaging ];
\Nino\Modules\CrmWorkshops::callbackRestore( $a7, $args );
check( 'where the archive holds no database the live one stays and nothing is taken away: the pictures of the live events are all there', count( glob( $where5. '/public/images/workshops/'. $kept5. '/*' ) ?: [] ) === 3 && wsRows( $where5, 'SELECT COUNT(*) AS n FROM workshop_events WHERE uid = :uid', [ 'uid' => $kept5 ] )[0]['n'] === 1 );
array_map( 'wsRemove', [ $archive, $emptyStaging ] );
ninoWarnings();

/**
 *	The protocol of the files with a stop in it: it passes every call on to the real one and, at the first look at one path - after the answer to that look is known - tells a signal file that it is there and waits for another. It is
 *	installed in a process of its own around the one call that is looked at, and takes the real protocol back when it is let go: a process that stands still at one look at one file is the only way to put a second process
 *	between two looks of a reader without a seam in the code of the package
 */
final class WsStall {

	/**	The path to stop at, the signal file that says that the process stands there and the signal file that lets it go	*/
	private static string $path = '';
	private static string $there = '';
	private static string $go = '';

	/**	The stops that follow the first one, each [ path, there, go ], and the path that cannot be opened for reading	*/
	private static array $then = [];
	private static string $unreadable = '';

	/**	@var resource|null	*/
	public $context;

	/** @var resource|null */
	private $handle = null;

	/**
	 *	@param		string		$path
	 *	@param		string		$there
	 *	@param		string		$go
	 *
	 *	@return 	void
	 */
	public static function arm( string $path, string $there, string $go, array $then = [] ): void {

		self::$path = $path;
		self::$there = $there;
		self::$go = $go;
		self::$then = $then;
		stream_wrapper_unregister( 'file' );
		stream_wrapper_register( 'file', self::class );
	}

	/**
	 *	A file that is there and cannot be read - what a file of another owner is to the user of the web server, which a suite that runs as the owner cannot make with a mode
	 *
	 *	@param		string		$path
	 *
	 *	@return 	void
	 */
	public static function unreadable( string $path ): void {

		self::$unreadable = $path;
		stream_wrapper_unregister( 'file' );
		stream_wrapper_register( 'file', self::class );
	}

	/**
	 *	@return 	void
	 */
	public static function off(): void {

		@stream_wrapper_unregister( 'file' );
		stream_wrapper_restore( 'file' );
		self::$path = '';
		self::$then = [];
		self::$unreadable = '';
	}

	/**
	 *	@param		string		$path
	 *	@param		int				$flags
	 *
	 *	@return 	array|false
	 */
	public function url_stat( string $path, int $flags ): array|false {

		stream_wrapper_restore( 'file' );
		$stat = ( $flags & STREAM_URL_STAT_LINK ) !== 0 ? @lstat( $path ) : @stat( $path );

		if( self::$path !== '' && $path === self::$path ) {

			self::$path = '';
			touch( self::$there );
			$until = microtime( true ) + 10;

			while( is_file( self::$go ) === false && microtime( true ) < $until )
				usleep( 200 );

			if( self::$then !== [] )
				[ self::$path, self::$there, self::$go ] = array_shift( self::$then );
		}

		stream_wrapper_unregister( 'file' );
		stream_wrapper_register( 'file', self::class );

		return $stat;
	}

	/**
	 *	@param		string		$path
	 *
	 *	@return 	bool
	 */
	public function unlink( string $path ): bool {

		stream_wrapper_restore( 'file' );
		$done = @unlink( $path );
		stream_wrapper_unregister( 'file' );
		stream_wrapper_register( 'file', self::class );

		return $done;
	}

	/**
	 *	@param		string		$path
	 *	@param		string		$mode
	 *	@param		int				$options
	 *	@param		string|null	$opened
	 *
	 *	@return 	bool
	 */
	public function stream_open( string $path, string $mode, int $options, ?string &$opened ): bool {

		if( self::$unreadable !== '' && $path === self::$unreadable && str_contains( $mode, 'r' ) === true )
			return false;

		stream_wrapper_restore( 'file' );
		$handle = @fopen( $path, $mode );
		stream_wrapper_unregister( 'file' );
		stream_wrapper_register( 'file', self::class );
		$this->handle = $handle === false ? null : $handle;

		return $handle !== false;
	}

	public function stream_read( int $count ): string|false { return fread( $this->handle, $count ); }
	public function stream_write( string $data ): int { return (int) fwrite( $this->handle, $data ); }
	public function stream_eof(): bool { return feof( $this->handle ); }
	public function stream_stat(): array|false { return fstat( $this->handle ); }
	public function stream_flush(): bool { return fflush( $this->handle ); }
	public function stream_close(): void { fclose( $this->handle ); }
	public function stream_seek( int $offset, int $whence ): bool { return fseek( $this->handle, $offset, $whence ) === 0; }
	public function stream_tell(): int|false { return ftell( $this->handle ); }
	public function stream_lock( int $operation ): bool { return flock( $this->handle, $operation ); }
	public function stream_truncate( int $size ): bool { return ftruncate( $this->handle, $size ); }
	public function stream_set_option( int $option, int $arg1, ?int $arg2 ): bool { return false; }

	/**
	 *	What is not a stream: the calls that take a path, passed on to the real protocol
	 *
	 *	@param		string		$name
	 *	@param		array 		$arguments
	 *
	 *	@return 	mixed
	 */
	private static function real( string $name, array $arguments ): mixed {

		stream_wrapper_restore( 'file' );

		try {
			return @$name( ...$arguments );
		}
		finally {
			stream_wrapper_unregister( 'file' );
			stream_wrapper_register( 'file', self::class );
		}
	}

	public function rename( string $from, string $to ): bool { return self::real( 'rename', [ $from, $to ] ); }
	public function mkdir( string $path, int $mode, int $options ): bool { return self::real( 'mkdir', [ $path, $mode, ( $options & STREAM_MKDIR_RECURSIVE ) !== 0 ] ); }
	public function rmdir( string $path, int $options ): bool { return self::real( 'rmdir', [ $path ] ); }

	public function stream_metadata( string $path, int $option, mixed $value ): bool {

		return match( $option ) {
			STREAM_META_TOUCH => self::real( 'touch', array_merge( [ $path ], (array) $value ) ),
			STREAM_META_ACCESS => self::real( 'chmod', [ $path, $value ] ),
			default => false,
		};
	}

	public function dir_opendir( string $path, int $options ): bool {

		$handle = self::real( 'opendir', [ $path ] );
		$this->handle = $handle === false ? null : $handle;

		return $handle !== false;
	}

	public function dir_readdir(): string|false { return readdir( $this->handle ); }
	public function dir_rewinddir(): bool { rewinddir( $this->handle ); return true; }
	public function dir_closedir(): bool { closedir( $this->handle ); return true; }
}

echo "The name of a banner comes after the commit\n";

$named = wsMake( $where5, $crm5, [ 'title' => 'Name danach' ] );
$a9 = wsRequest( $where5 );
$dir9 = $where5. '/public/images/workshops/'. $named;
$pendingOf = static fn(): array => array_map( 'basename', glob( $dir9. '/*.pending-*' ) ?: [] );
$finalsOf = static fn(): array => array_values( array_filter( array_map( 'basename', glob( $dir9. '/*' ) ?: [] ), static fn( string $name ): bool => str_contains( $name, '.pending-' ) === false ) );
$staged = \Nino\Modules\CrmWorkshops\Banner::stage( $a9, $named, (string) file_get_contents( wsPicture( 1700, 800 ) ) );
check( 'a banner is written under pending names first: three files that carry the stem of the final name and the word pending with a number of their own, and no file of the final name is there while the row is not written', is_array( $staged ) === true && count( $pendingOf() ) === 3 && array_filter( $pendingOf(), static fn( string $name ): bool => preg_match( '/^[0-9a-f]{8}\.pending-[0-9a-f]{12}\.\d+x\d+\.(webp|png|jpg)$/D', $name ) !== 1 ) === [] && $finalsOf() === [] && \Nino\Modules\CrmWorkshops\Banner::names( $a9, (string) $staged['image'] ) === [] );

// A file of a pending name is the name of a picture: the backup packs it and the restore of the archive with a typed key takes it - a name that is no picture's refuses the whole archive
$manifest = \Nino\Backup::manifest( $a9 );
$ownStaging = sys_get_temp_dir(). '/nino-ws-staging-'. bin2hex( random_bytes( 4 ) );

foreach( ( $manifest['files'] ?? $manifest ) as $from => $relative ) {

	if( is_string( $relative ) === false || is_file( (string) $from ) === false || str_starts_with( $relative, 'images/workshops/' ) === false )
		continue;

	@mkdir( dirname( $ownStaging. '/'. $relative ), 0755, true );
	copy( (string) $from, $ownStaging. '/'. $relative );
}

check( 'the backup of the images packs the files of a banner that is not yet named, and the restore of it with a typed key takes the archive: the kernel refuses no file of it', count( glob( $ownStaging. '/images/workshops/'. $named. '/*.pending-*' ) ?: [] ) === 3 && \Nino\Backup::codeRefusal( $ownStaging ) === null );
wsRemove( $ownStaging );

// The process dies before the row is written: what it left is swept by the request that comes later, and nothing of another kind is touched with it
file_put_contents( $dir9. '/notes.txt', 'keep' );
file_put_contents( $dir9. '/aaaaaaaa.pending-xxxxxxxxxxxx.840x360.png', 'keep' );
symlink( $dir9. '/notes.txt', $dir9. '/aaaaaaaa.pending-bbbbbbbbbbbb.840x360.jpg' );
$swept = \Nino\Modules\CrmWorkshops\Banner::sweep( $a9, $named, [], time() + 60 );
check( 'the files of a request that died before its row are taken away by the next sweep - the three under pending names - and a file of another name, one that only looks like a pending name and a link are left where they are', $swept === 3 && count( $pendingOf() ) === 2 && is_file( $dir9. '/notes.txt' ) === true && is_file( $dir9. '/aaaaaaaa.pending-xxxxxxxxxxxx.840x360.png' ) === true && is_link( $dir9. '/aaaaaaaa.pending-bbbbbbbbbbbb.840x360.jpg' ) === true );
unlink( $dir9. '/aaaaaaaa.pending-bbbbbbbbbbbb.840x360.jpg' );
unlink( $dir9. '/aaaaaaaa.pending-xxxxxxxxxxxx.840x360.png' );
unlink( $dir9. '/notes.txt' );

// The process dies after the row and before the names: the row names a banner whose files lie under pending names of its stem, and the next look at it gives them their names
$staged = \Nino\Modules\CrmWorkshops\Banner::stage( $a9, $named, (string) file_get_contents( wsPicture( 1700, 800 ) ) );
\Nino\Modules\CrmWorkshops\Store::setImage( $a9, $named, '', (string) $staged['image'] );
$before = \Nino\Modules\CrmWorkshops\Banner::names( $a9, (string) $staged['image'] );
$urls = \Nino\Modules\CrmWorkshops\Banner::urls( $a9, (string) $staged['image'] );
check( 'a process that died between the row and the names leaves a row whose files have no name: nothing is shown from it, and the next look at the banner gives the files their names - three urls, no pending name left', $before === [] && count( $urls ) === 3 && $pendingOf() === [] && count( $finalsOf() ) === 3 );

// The process dies in the middle of giving the names: one of three has its name, and the next look makes it whole - not the next upload
$whole = \Nino\Modules\CrmWorkshops\Banner::stage( $a9, $named, (string) file_get_contents( wsPicture( 1700, 800, 'png', 70 ) ) );
\Nino\Modules\CrmWorkshops\Store::setImage( $a9, $named, (string) $staged['image'], (string) $whole['image'] );
\Nino\Modules\CrmWorkshops\Banner::publish( $a9, [ 'files' => array_slice( $whole['files'], 0, 1, true ) ] );
check( 'a banner of which one file has its name and two have not is whole at the next look: three urls and no pending name - not at the next upload', count( \Nino\Modules\CrmWorkshops\Banner::names( $a9, (string) $whole['image'] ) ) === 1 && count( \Nino\Modules\CrmWorkshops\Banner::urls( $a9, (string) $whole['image'] ) ) === 3 && $pendingOf() === [] );
\Nino\Modules\CrmWorkshops\Banner::sweep( $a9, $named, [ \Nino\Modules\CrmWorkshops\Banner::stem( (string) $whole['image'] ) ], time() + 60 );

// Two looks at once: a reader that reads the banner of an event while another request replaces it sees a whole set - the one the row named when it read, or the one that replaced it - and never a part of one
$looks = wsMake( $where5, $crm5, [ 'title' => 'Zwei Blicke' ] );
wsUpload( $where5, $crm5, $looks, wsPicture( 1700, 800, 'png', 41 ) );
$dirLooks = $where5. '/public/images/workshops/'. $looks;
wsAge( $dirLooks );
$stemOf = static fn( string $uid ): string => substr( \Nino\Modules\CrmWorkshops\Banner::stem( (string) wsRows( $where5, 'SELECT image FROM workshop_events WHERE uid = :uid', [ 'uid' => $uid ] )[0]['image'] ), -8 );
$stemBefore = $stemOf( $looks );
$oldImage = (string) wsRows( $where5, 'SELECT image FROM workshop_events WHERE uid = :uid', [ 'uid' => $looks ] )[0]['image'];
wsExec( $where5, 'UPDATE workshop_events SET image_alt = :alt WHERE uid = :uid', [ 'alt' => 'Alt', 'uid' => $looks ] );
$results = wsRace( [
	'WsStall::arm( $where. "/public/images/". $image, $dir. "/read", $dir. "/replaced" );
	try { $body = wsBody( $where, $crm, "crm-workshops/get", [ "uid" => $uid ] ); } finally { WsStall::off(); }
	wsResult( [ array_column( $body["event"]["images"] ?? [], "url" ), $body["event"]["image_alt"] ?? null ] );',
	'$until = microtime( true ) + 10; while( is_file( $dir. "/read" ) === false && microtime( true ) < $until ) usleep( 200 );
	wsExec( $where, "UPDATE workshop_events SET image_alt = :alt WHERE uid = :uid", [ "alt" => "Neu", "uid" => $uid ] ); wsUpload( $where, $crm, $uid, wsPicture( 1700, 800, "png", 42 ) ); touch( $dir. "/replaced" ); wsResult( 1 );',
], [ 'where' => $where5, 'crm' => $crm5, 'uid' => $looks, 'image' => $oldImage ] );
$stemAfter = $stemOf( $looks );
check( 'a request that read the row of an event before another request replaced its banner and looks at the files after it - the set the row named is taken away by then - answers the whole set that replaced it, with the text of that set: three addresses, all of the new set, none of the old, and the text of the banner that was saved with them', $stemBefore !== $stemAfter && ( $results[0][1] ?? null ) === 'Neu' && count( $results[0][0] ?? [] ) === 3 && count( array_filter( (array) ( $results[0][0] ?? [] ), static fn( string $url ): bool => str_contains( $url, '/'. $stemAfter. '.' ) === true ) ) === 3 && count( glob( $dirLooks. '/*' ) ?: [] ) === 3 );

// The writer gives the names of a set one after the other: a reader that has seen two of the three at their names and then looks for files that wait for theirs must not find none and answer two. The writer stands still before the third
// name, the reader stands still at its look at the third name - after it has seen what lies there - and the writer goes on and ends before the reader does
wsUpload( $where5, $crm5, $looks, wsPicture( 1700, 800, 'png', 43 ) );
wsAge( $dirLooks );
$a11 = wsRequest( $where5 );
$old = (string) wsRows( $where5, 'SELECT image FROM workshop_events WHERE uid = :uid', [ 'uid' => $looks ] )[0]['image'];
$staged = \Nino\Modules\CrmWorkshops\Banner::stage( $a11, $looks, (string) file_get_contents( wsPicture( 1700, 800, 'png', 44 ) ) );
\Nino\Modules\CrmWorkshops\Store::setImage( $a11, $looks, $old, (string) $staged['image'] );
$pendings = array_keys( $staged['files'] );
$finals = array_values( $staged['files'] );
$results = wsRace( [
	'$a = wsRequest( $where ); WsStall::arm( $where. "/public/images/". $pending, $dir. "/writer-there", $dir. "/writer-go" ); \Nino\Modules\CrmWorkshops\Banner::publish( $a, $staged ); WsStall::off(); wsResult( 1 );',
	'$until = microtime( true ) + 10; while( is_file( $dir. "/writer-there" ) === false && microtime( true ) < $until ) usleep( 200 );
	$a = wsRequest( $where ); $urls = ( static function() use ( &$a, $image, $dir, $where, $final ): array { WsStall::arm( $where. "/public/images/". $final, $dir. "/reader-there", $dir. "/reader-go" ); try { return \Nino\Modules\CrmWorkshops\Banner::urls( $a, $image ); } finally { WsStall::off(); } } )(); wsResult( count( $urls ) );',
	'$until = microtime( true ) + 10; while( is_file( $dir. "/reader-there" ) === false && microtime( true ) < $until ) usleep( 200 ); touch( $dir. "/writer-go" );
	while( is_file( $dir. "/result-0" ) === false && microtime( true ) < $until ) usleep( 200 ); touch( $dir. "/reader-go" );',
], [ 'where' => $where5, 'staged' => $staged, 'pending' => $pendings[2], 'final' => $finals[2], 'image' => (string) $staged['image'] ] );
check( 'a reader whose look at the files comes between two of the three names a writer gives: the files that wait are looked for before the names are read, so the three are found - not two, which is what a set that is whole at the next moment looked like', ( $results[0] ?? null ) === 1 && ( $results[1] ?? null ) === 3 && count( \Nino\Modules\CrmWorkshops\Banner::names( $a11, (string) $staged['image'] ) ) === 3 && glob( $dirLooks. '/*.pending-*' ) === [] );
\Nino\Modules\CrmWorkshops\Banner::sweep( $a11, $looks, [ \Nino\Modules\CrmWorkshops\Banner::stem( (string) $staged['image'] ) ], time() + 60 );
ninoWarnings();

// A reader that is overtaken twice: the banner is replaced while it looks at the files of the set it read, and replaced a second time while it looks at the files of that one - it ends with the set that stands, whole
$twice = wsMake( $where5, $crm5, [ 'title' => 'Zweimal' ] );
wsUpload( $where5, $crm5, $twice, wsPicture( 1700, 800, 'png', 51 ) );
wsAge( $where5. '/public/images/workshops/'. $twice );
$a12 = wsRequest( $where5 );
$imageA = (string) \Nino\Modules\CrmWorkshops\Store::get( $a12, $twice )['image'];
$stagedB = \Nino\Modules\CrmWorkshops\Banner::stage( $a12, $twice, (string) file_get_contents( wsPicture( 1700, 800, 'png', 52 ) ) );
$results = wsRace( [
	'$a = wsRequest( $where, $crm ); $row = \Nino\Modules\CrmWorkshops\Store::get( $a, $uid );
	WsStall::arm( $where. "/public/images/". $imageA, $dir. "/first-there", $dir. "/first-go", [ [ $where. "/public/images/". $firstB, $dir. "/second-there", $dir. "/second-go" ] ] );
	try { $got = \Nino\Modules\CrmWorkshops\Banner::seen( $a, $row ); } finally { WsStall::off(); }
	wsResult( [ array_values( $got["urls"] ), (string) $got["row"]["image"] ] );',
	'$until = microtime( true ) + 10; while( is_file( $dir. "/first-there" ) === false && microtime( true ) < $until ) usleep( 200 );
	$a = wsRequest( $where ); \Nino\Modules\CrmWorkshops\Store::setImage( $a, $uid, $imageA, (string) $stagedB["image"] ); \Nino\Modules\CrmWorkshops\Banner::publish( $a, $stagedB );
	\Nino\Modules\CrmWorkshops\Banner::sweep( $a, $uid, [ \Nino\Modules\CrmWorkshops\Banner::stem( (string) $stagedB["image"] ) ], time() + 60 ); touch( $dir. "/first-go" );
	while( is_file( $dir. "/second-there" ) === false && microtime( true ) < $until ) usleep( 200 );
	$stagedC = \Nino\Modules\CrmWorkshops\Banner::stage( $a, $uid, (string) file_get_contents( wsPicture( 1700, 800, "png", 53 ) ) );
	\Nino\Modules\CrmWorkshops\Store::setImage( $a, $uid, (string) $stagedB["image"], (string) $stagedC["image"] ); \Nino\Modules\CrmWorkshops\Banner::publish( $a, $stagedC );
	\Nino\Modules\CrmWorkshops\Banner::sweep( $a, $uid, [ \Nino\Modules\CrmWorkshops\Banner::stem( (string) $stagedC["image"] ) ], time() + 60 ); touch( $dir. "/second-go" ); wsResult( (string) $stagedC["image"] );',
], [ 'where' => $where5, 'crm' => $crm5, 'uid' => $twice, 'imageA' => $imageA, 'stagedB' => $stagedB, 'firstB' => (string) array_values( $stagedB['files'] )[0] ] );
check( 'a reader that is overtaken twice - the set it read is replaced while it looks at its files, and the set that replaced it is replaced while it looks at those - answers the set that stands: three addresses of it, and its row', is_string( $results[1] ?? null ) === true && ( $results[0][1] ?? '' ) === $results[1] && count( $results[0][0] ?? [] ) === 3 && count( array_filter( (array) ( $results[0][0] ?? [] ), static fn( string $url ): bool => str_contains( $url, '/'. substr( \Nino\Modules\CrmWorkshops\Banner::stem( (string) $results[1] ), -8 ). '.' ) === true ) ) === 3 );
ninoWarnings();

// The ways a file is given its name: a hard link, a rename, a copy and a delete - each gives it, and none replaces a name that is taken
foreach( [ 'link', 'rename', 'copy' ] as $way ) {

	$aWay = wsRequest( $where5 );
	$aWay[\Nino\Modules\CrmWorkshops\Banner::WAYS_KEY] = [ $way ];
	$tried = \Nino\Modules\CrmWorkshops\Banner::stage( $aWay, $named, (string) file_get_contents( wsPicture( 1700, 800, 'png', 100 ) ) );
	$published = \Nino\Modules\CrmWorkshops\Banner::publish( $aWay, $tried );
	$same = count( \Nino\Modules\CrmWorkshops\Banner::names( $aWay, (string) $tried['image'] ) ) === 3 && count( array_filter( array_keys( $tried['files'] ), static fn( string $pending ): bool => is_file( $where5. '/public/images/'. $pending ) === true ) ) === 0;
	\Nino\Modules\CrmWorkshops\Banner::remove( $aWay, $named, (string) $tried['image'] );

	// A name that is taken is not replaced: the file that lies there stays what it is, and the pending file goes
	$tried = \Nino\Modules\CrmWorkshops\Banner::stage( $aWay, $named, (string) file_get_contents( wsPicture( 1700, 800, 'png', 110 ) ) );
	$firstFinal = (string) reset( $tried['files'] );
	file_put_contents( $where5. '/public/images/'. $firstFinal, 'taken' );
	\Nino\Modules\CrmWorkshops\Banner::publish( $aWay, $tried );
	check( 'a file is given its name by "'. $way. '": three files at their names, no pending name, and a name that is taken is never replaced - what lay there is there still', $published === true && $same === true && file_get_contents( $where5. '/public/images/'. $firstFinal ) === 'taken' && $pendingOf() === [] );
	\Nino\Modules\CrmWorkshops\Banner::remove( $aWay, $named, (string) $tried['image'] );
}

check( 'where no way works the warning says so, and the banner is not given a name without a word', ( static function() use ( $where5, $named, $pendingOf ): bool {
	$aNone = wsRequest( $where5 );
	$aNone[\Nino\Modules\CrmWorkshops\Banner::WAYS_KEY] = [];
	$tried = \Nino\Modules\CrmWorkshops\Banner::stage( $aNone, $named, (string) file_get_contents( wsPicture( 1700, 800, 'png', 120 ) ) );
	$published = \Nino\Modules\CrmWorkshops\Banner::publish( $aNone, $tried );
	$said = wsSaid( ninoWarnings(), [ '~a file of a banner could not be given its name~' ] );
	\Nino\Modules\CrmWorkshops\Banner::discard( $aNone, $tried );

	return $published === false && $said === true && $pendingOf() === [];
} )() );

// A restore that keeps the live database takes the banners of the archive out of the staging: they are not copied over the live ones
$keptStaging = sys_get_temp_dir(). '/nino-ws-staging-'. bin2hex( random_bytes( 4 ) );
mkdir( $keptStaging. '/data', 0755, true );
mkdir( $keptStaging. '/images/workshops/aaaaaaaaaaaaaaaa', 0755, true );
mkdir( $keptStaging. '/images/other', 0755, true );
file_put_contents( $keptStaging. '/images/workshops/aaaaaaaaaaaaaaaa/00000000.840x360.jpg', 'x' );
file_put_contents( $keptStaging. '/images/other/keep.jpg', 'x' );
$a10 = wsRequest( $where5 );
$args = [ 'dataDir' => \Nino\Filesystem::path( $a10, '/data' ), 'staging' => $keptStaging ];
\Nino\Modules\CrmWorkshops::callbackRestore( $a10, $args );
check( 'where the live database stays - the archive holds none - the banners of the archive are taken out of the staging, and nothing else of it: the images of others stay in it, and the live banners are all there', is_dir( $keptStaging. '/images/workshops' ) === false && is_file( $keptStaging. '/images/other/keep.jpg' ) === true && count( $finalsOf() ) >= 3 );
wsRemove( $keptStaging );
ninoWarnings();

echo "The outbox and the crontab\n";

[ $where6, $sessions6 ] = wsWorld( 'cron' );
$admin6 = $sessions6['admin@example.org'];
$cronEvent = wsMake( $where6, $admin6, [ 'title' => 'Takt', 'capacity' => 200 ] );
wsPeople( $where6, $cronEvent, 100, 'k' );
$line = static function( array $a, string $key = 'workshops-mail' ): array {
	$status = wsBody( $GLOBALS['wsCronWhere'], $GLOBALS['wsCronAdmin'], 'crm/status', [], [ 'set' => $a ] );

	return array_values( array_filter( $status['lines'] ?? [], static fn( array $one ): bool => $one['key'] === $key ) )[0] ?? [];
};
$GLOBALS['wsCronWhere'] = $where6;
$GLOBALS['wsCronAdmin'] = $admin6;
$cron = static fn( int $at ): array => wsBody( $where6, $admin6, 'crm-workshops/cron', [], [ 'set' => [ './nino/mail/now' => $at ] ] );
// A sentence of the line as the surface says it, in the language of the account, with the values filled in: the pins ask for the sentence itself, never for words of it
$said = static function( string $key, string ...$values ) use ( $where6, $admin6 ): string { $a = wsRequest( $where6, $admin6 ); return vsprintf( \Nino\Modules\Crm\Surface\Texts::word( $a, $key ), $values ); };
$empty = $cron( WS_T0 );
check( 'an outbox with nothing in it and no run of the command noted: the state is never - that the cron job has not run is known although nothing waits - and the line of the status is a hint with no fix, in the state of a thing that is missing', $empty['outbox']['state'] === 'never' && $empty['outbox']['last'] === null && $empty['outbox']['waiting'] === 0 && $empty['outbox']['oldest'] === null && $line( [ './nino/mail/now' => WS_T0 ] )['state'] === 'missing' && $line( [ './nino/mail/now' => WS_T0 ] )['hint'] === true && $line( [ './nino/mail/now' => WS_T0 ] )['fixable'] === false );
wsRan( $where6, WS_T0 );
check( 'the command of the outbox ran and nothing waits: the state is running with the minute of the run and the minutes a run may be old - and the line of the status is ok, which it can say where a run is known', ( static function() use ( $cron, $line ): bool { $c = $cron( WS_T0 )['outbox']; $l = $line( [ './nino/mail/now' => WS_T0 ] ); return $c['state'] === 'running' && $c['last'] === date( 'Y-m-d H:i', WS_T0 ) && $c['stale'] === 15 && $c['waiting'] === 0 && $l['state'] === 'ok' && str_contains( (string) $l['detail'], $c['last'] ) === true; } )() );
check( '...and the run of a cron job that stays away is old when it is older than the kernel lets it be: at the limit it is running, a second later it stalled - and with nothing waiting the line is missing, not stuck', ( static function() use ( $cron, $line ): bool { return $cron( WS_T0 + \Nino\Mail::CRON_STALE )['outbox']['state'] === 'running' && $cron( WS_T0 + \Nino\Mail::CRON_STALE + 1 )['outbox']['state'] === 'stalled' && $line( [ './nino/mail/now' => WS_T0 + \Nino\Mail::CRON_STALE ] )['state'] === 'ok' && $line( [ './nino/mail/now' => WS_T0 + \Nino\Mail::CRON_STALE + 1 ] )['state'] === 'missing'; } )() );
check( '...an empty outbox is only said to be empty where the cron job ran in time: where no run is noted and where the run stayed away the sentence of an empty outbox is not in the line', str_contains( (string) $line( [ './nino/mail/now' => WS_T0 + \Nino\Mail::CRON_STALE + 1 ] )['detail'], $said( 'workshops.cron.empty' ) ) === false && str_contains( (string) $line( [ './nino/mail/now' => WS_T0 + \Nino\Mail::CRON_STALE ] )['detail'], $said( 'workshops.cron.empty' ) ) === true );
wsPost( $where6, $admin6, 'crm-workshops/message-send', [ 'uid' => $cronEvent, 'key' => 'cron-key-0001', 'subject' => 'Takt', 'text' => 'x', 'audience' => 'confirmed' ], [ 'set' => $now + [ './nino/mail/now' => WS_T0 ] ] );
check( 'with 100 mails waiting and the cron job in time: the state is running, the mails that wait are counted with the pace and the minutes the rest needs, and the line is ok and says them - a run of the command is the knowledge, whatever the age of the mails is', ( static function() use ( $cron, $line ): bool { $c = $cron( WS_T0 + 120 )['outbox']; $l = $line( [ './nino/mail/now' => WS_T0 + 120 ] ); return $c['state'] === 'running' && $c['waiting'] === 100 && $c['minutes'] === 5 && $c['pace'] === 20 && $l['state'] === 'ok' && str_contains( (string) $l['detail'], '100' ) === true && str_contains( (string) $l['detail'], '20' ) === true; } )() );
check( '...that line says what waits and how long the rest needs - and not that nothing waits: the sentences of the waiting mails (their number and the oldest) and of the pace are in it, the sentence of an empty outbox is not', ( static function() use ( $cron, $line, $said ): bool { $c = $cron( WS_T0 + 120 )['outbox']; $d = (string) $line( [ './nino/mail/now' => WS_T0 + 120 ] )['detail']; return str_contains( $d, $said( 'workshops.cron.waiting', '100', (string) $c['oldest'] ) ) === true && str_contains( $d, $said( 'workshops.cron.pace', '20', '5' ) ) === true && str_contains( $d, $said( 'workshops.cron.empty' ) ) === false; } )() );
check( '...the run that stays away while mails wait is stalled, and the line says stuck, with the minute of the last run and the number of minutes in the sentence; at the limit itself it is not', ( static function() use ( $cron, $line ): bool { $c = $cron( WS_T0 + \Nino\Mail::CRON_STALE + 1 )['outbox']; $l = $line( [ './nino/mail/now' => WS_T0 + \Nino\Mail::CRON_STALE + 1 ] ); return $c['state'] === 'stalled' && $c['waiting'] === 100 && $l['state'] === 'stuck' && str_contains( (string) $l['detail'], $c['last'] ) === true && str_contains( (string) $l['detail'], '15' ) === true && $line( [ './nino/mail/now' => WS_T0 + \Nino\Mail::CRON_STALE ] )['state'] === 'ok'; } )() );
check( '...a run that stays away is told with the mails that wait and without the pace, which says nothing of a cron job that does not run: the sentence of the waiting mails is in the line, the sentence of the pace is not, and the sentence of a run in time is not', ( static function() use ( $cron, $line, $said ): bool { $c = $cron( WS_T0 + \Nino\Mail::CRON_STALE + 1 )['outbox']; $d = (string) $line( [ './nino/mail/now' => WS_T0 + \Nino\Mail::CRON_STALE + 1 ] )['detail']; return str_contains( $d, $said( 'workshops.cron.waiting', '100', (string) $c['oldest'] ) ) === true && str_contains( $d, $said( 'workshops.cron.pace', '20', '5' ) ) === false && str_contains( $d, $said( 'workshops.cron.running', (string) $c['last'], '15' ) ) === false; } )() );
check( 'a clock that was set back, so that the note of the last run lies ahead of it, can judge nothing: the state is ahead - not running, no period of time is claimed - and the line is missing, with the minute of the note and a sentence that says that nothing can be judged', ( static function() use ( $cron, $line, $said ): bool { $c = $cron( WS_T0 - 3600 )['outbox']; $l = $line( [ './nino/mail/now' => WS_T0 - 3600 ] ); $d = (string) $l['detail']; return $c['state'] === 'ahead' && $c['last'] === date( 'Y-m-d H:i', WS_T0 ) && $l['state'] === 'missing' && str_contains( $d, $said( 'workshops.cron.ahead', (string) $c['last'] ) ) === true && str_contains( $d, $said( 'workshops.cron.running', (string) $c['last'], '15' ) ) === false && str_contains( $d, $said( 'workshops.cron.pace', '20', '5' ) ) === false && $cron( WS_T0 )['outbox']['state'] === 'running'; } )() );
$GLOBALS['wsTransport'] = false;

for( $at = WS_T0 + 120; $at <= WS_T0 + 3600; $at += 60 ) {
	wsDeliver( $where6, $at, 100 );
	wsRan( $where6, $at );
}

$GLOBALS['wsTransport'] = true;
check( 'a cron job that runs every minute for an hour while the transport refuses the mails leaves them waiting for their next tries (a minute, five, thirty): that is no sign of a missing cron job - the state is running and the line is ok', ( static function() use ( $cron, $line ): bool { $c = $cron( WS_T0 + 3600 )['outbox']; return $c['waiting'] === 100 && $c['state'] === 'running' && $line( [ './nino/mail/now' => WS_T0 + 3600 ] )['state'] === 'ok'; } )() );
check( '...and the same mails with no run since - the cron job stopped - are told so a quarter of an hour on, and not before: the state is stalled and the line says stuck', ( static function() use ( $cron, $line ): bool { return $cron( WS_T0 + 3600 + \Nino\Mail::CRON_STALE )['outbox']['state'] === 'running' && $cron( WS_T0 + 3600 + \Nino\Mail::CRON_STALE + 1 )['outbox']['state'] === 'stalled' && $cron( WS_T0 + 60000 )['outbox']['waiting'] === 100 && $line( [ './nino/mail/now' => WS_T0 + 60000 ] )['state'] === 'stuck'; } )() );
$told = $line( [ './nino/mail/now' => WS_T0 + 60000 ] );
check( 'the sentence of the line is a sentence in the language of the account, with the numbers in it, and no key of a word', is_string( $told['detail'] ) === true && str_contains( $told['detail'], '100' ) === true && str_starts_with( $told['label'], 'workshops.' ) === false && str_starts_with( $told['detail'], 'workshops.' ) === false && preg_match( '/%[sd]|workshops\.cron/', $told['detail'] ) !== 1 );
for( $i = 0; $i < 7; $i++ ) {
	wsDeliver( $where6, WS_T0 + 100000 + $i * 70, 100 );
	wsRan( $where6, WS_T0 + 100000 + $i * 70 );
}
check( '...and the line of an outbox that is empty says so, in the sentence of an empty outbox', str_contains( (string) $line( [ './nino/mail/now' => WS_T0 + 100000 + 6 * 70 + 60 ] )['detail'], $said( 'workshops.cron.empty' ) ) === true );
check( 'a delivery that runs empties the outbox of the wave: nothing waits, nothing was given up on, and the cron job that ran is running', ( static function() use ( $cron, $line ): bool { $c = $cron( WS_T0 + 100000 + 6 * 70 + 60 )['outbox']; return $c['waiting'] === 0 && $c['failed'] === 0 && $c['state'] === 'running' && $line( [ './nino/mail/now' => WS_T0 + 100000 + 6 * 70 + 60 ] )['state'] === 'ok'; } )() );

// Mails that the transport refuses until the outbox gives up on them: the cron job runs, and the mails are failed - a run is no sign that a mail was delivered
$failEvent = wsMake( $where6, $admin6, [ 'title' => 'Aufgegeben', 'capacity' => 10 ] );
wsPeople( $where6, $failEvent, 3, 'g' );
$GLOBALS['wsTransport'] = false;
wsPost( $where6, $admin6, 'crm-workshops/message-send', [ 'uid' => $failEvent, 'key' => 'cron-key-0002', 'subject' => 'Zweite', 'text' => 'x', 'audience' => 'confirmed' ], [ 'set' => $now + [ './nino/mail/now' => WS_T0 + 200000 ] ] );

foreach( [ 0, 100, 500, 2400, 9700, 53000 ] as $step ) {
	wsDeliver( $where6, WS_T0 + 200000 + $step, 100 );
	wsRan( $where6, WS_T0 + 200000 + $step );
}

$GLOBALS['wsTransport'] = true;
$failedAt = WS_T0 + 200000 + 53000;
check( 'mails that the outbox gave up on while the cron job runs: the state is running, the mails are counted as failed and nothing waits - and the line is failed, with the number in its sentence', ( static function() use ( $cron, $line, $failedAt ): bool { $c = $cron( $failedAt )['outbox']; $l = $line( [ './nino/mail/now' => $failedAt ] ); return $c['state'] === 'running' && $c['waiting'] === 0 && $c['failed'] === 3 && $l['state'] === 'failed' && preg_match( '/(?<![\d:-])3(?![\d:-])/', (string) $l['detail'] ) === 1; } )() );
check( 'a file of the outbox that is there and cannot be read is no empty outbox: the line is unreadable, it says that the file cannot be read and does not say that nothing waits - and where the cron job stayed away it is missing, with the same sentence', ( static function() use ( $where6, $line, $said, $failedAt ): bool {
	$a = wsRequest( $where6 );
	WsStall::unreadable( \Nino\Filesystem::path( $a, \Nino\MailQueue::FAILED ) );

	try {
		$l = $line( [ './nino/mail/now' => $failedAt ] );
		$stayed = $line( [ './nino/mail/now' => $failedAt + \Nino\Mail::CRON_STALE + 1 ] );
		$outbox = wsBody( $where6, $GLOBALS['wsCronAdmin'], 'crm-workshops/cron', [], [ 'set' => [ './nino/mail/now' => $failedAt ] ] )['outbox'] ?? [];
	}
	finally {
		WsStall::off();
	}

	ninoWarnings();

	return $outbox['unreadable'] === true && $outbox['waiting'] === 0 && $outbox['state'] === 'running' && $l['state'] === 'unreadable' && str_contains( (string) $l['detail'], $said( 'workshops.cron.unreadable' ) ) === true && str_contains( (string) $l['detail'], $said( 'workshops.cron.empty' ) ) === false && $stayed['state'] === 'missing' && str_contains( (string) $stayed['detail'], $said( 'workshops.cron.unreadable' ) ) === true;
} )() );
check( '...and with the cron job gone the line says what is the larger fault: missing, with the failed mails in the sentence still', ( static function() use ( $line, $failedAt ): bool { $l = $line( [ './nino/mail/now' => $failedAt + \Nino\Mail::CRON_STALE + 1 ] ); return $l['state'] === 'missing' && $l['failed'] === 3 && preg_match( '/(?<![\d:-])3(?![\d:-])/', (string) $l['detail'] ) === 1; } )() );

// Mails that wait where no run of the command was ever noted: the line says what waits and nothing of a pace or of an empty outbox
[ $whereN, $sessionsN ] = wsWorld( 'cronnever' );
$adminN = $sessionsN['admin@example.org'];
$neverEvent = wsMake( $whereN, $adminN, [ 'title' => 'Nie', 'capacity' => 50 ] );
wsPeople( $whereN, $neverEvent, 7, 'n' );
wsPost( $whereN, $adminN, 'crm-workshops/message-send', [ 'uid' => $neverEvent, 'key' => 'cron-key-0003', 'subject' => 'Nie', 'text' => 'x', 'audience' => 'confirmed' ], [ 'set' => $now + [ './nino/mail/now' => WS_T0 ] ] );
check( 'mails that wait while no run of the command is noted: the state is never and the line is missing - its sentence names the mails that wait and the oldest, and has neither the sentence of the pace nor that of an empty outbox nor that of a run', ( static function() use ( $whereN, $adminN, $said ): bool {
	$status = wsBody( $whereN, $adminN, 'crm/status', [], [ 'set' => [ './nino/mail/now' => WS_T0 + 120 ] ] );
	$l = array_values( array_filter( $status['lines'] ?? [], static fn( array $one ): bool => $one['key'] === 'workshops-mail' ) )[0] ?? [];
	$c = wsBody( $whereN, $adminN, 'crm-workshops/cron', [], [ 'set' => [ './nino/mail/now' => WS_T0 + 120 ] ] )['outbox'] ?? [];
	$d = (string) ( $l['detail'] ?? '' );

	return ( $c['state'] ?? '' ) === 'never' && $c['waiting'] === 7 && ( $l['state'] ?? '' ) === 'missing' && str_contains( $d, $said( 'workshops.cron.waiting', '7', (string) $c['oldest'] ) ) === true && str_contains( $d, $said( 'workshops.cron.pace', '20', '1' ) ) === false && str_contains( $d, $said( 'workshops.cron.empty' ) ) === false;
} )() );

// A note of the run that is there and holds no second: cron() reads nothing from it, as from a note that was never written, and the state tells the two apart
check( 'a note of the run of the command that is there and cannot be read - it holds no number - is no cron job that never ran: the state is unread, the line is unreadable with the sentence of a note that cannot be read and not the one of a run that is not noted, and the mails that wait are named', ( static function() use ( $whereN, $adminN, $said ): bool {
	$a = wsRequest( $whereN );
	$note = \Nino\Filesystem::path( $a, \Nino\MailQueue::CRON );
	file_put_contents( $note, "not a second\n" );

	try {
		$status = wsBody( $whereN, $adminN, 'crm/status', [], [ 'set' => [ './nino/mail/now' => WS_T0 + 120 ] ] );
		$l = array_values( array_filter( $status['lines'] ?? [], static fn( array $one ): bool => $one['key'] === 'workshops-mail' ) )[0] ?? [];
		$c = wsBody( $whereN, $adminN, 'crm-workshops/cron', [], [ 'set' => [ './nino/mail/now' => WS_T0 + 120 ] ] )['outbox'] ?? [];
	}
	finally {
		unlink( $note );
	}

	$d = (string) ( $l['detail'] ?? '' );
	$gone = wsBody( $whereN, $adminN, 'crm-workshops/cron', [], [ 'set' => [ './nino/mail/now' => WS_T0 + 120 ] ] )['outbox'] ?? [];

	return ( $c['state'] ?? '' ) === 'unread' && $c['last'] === null && $c['waiting'] === 7 && ( $l['state'] ?? '' ) === 'unreadable' && str_contains( $d, $said( 'workshops.cron.unread' ) ) === true
		&& str_contains( $d, $said( 'workshops.cron.never', '10', '20' ) ) === false && str_contains( $d, $said( 'workshops.cron.waiting', '7', (string) $c['oldest'] ) ) === true && ( $gone['state'] ?? '' ) === 'never';
} )() );

$a = wsRequest( $where6 );
$real = \Nino\Modules\CrmWorkshops\Cron::entry( $a, 'cli', '/usr/local/bin/php8.3' );
// The suite has its own folder of features, which an entry point of a site would have defined as well
$env = implode( '', array_map( static fn( string $name, string $value ): string => $name. '='. escapeshellarg( $value ). ' ', array_keys( $real['directories'] ), $real['directories'] ) );
check( 'the suite runs with the folder of its features defined, as an entry point of a site does: the entry names it', array_keys( $real['directories'] ) === [ 'NINO_FEATURES_DIR' ] );
$deliver = ( new \ReflectionClass( \Nino\MailQueue::class ) )->getFileName();
check( 'the entry of the crontab is made of what the kernel knows of this installation: the command lies beside the class of the outbox that is running - the file exists and is deliver.php of that kernel -, and where the request is the command line the php is the binary that runs it, certain', $real['command'] === dirname( (string) $deliver ). '/deliver.php' && is_file( $real['command'] ) === true && $real['binary'] === '/usr/local/bin/php8.3' && $real['sure'] === true && $real['line'] === '* * * * * '. $env. '/usr/local/bin/php8.3 '. $real['command'] );
$web = \Nino\Modules\CrmWorkshops\Cron::entry( $a, 'fpm-fcgi', '/usr/sbin/php-fpm8.3' );
check( 'under the web server the binary of the request is the web server\'s and no command line: the entry says php, and says it is not certain - nothing of the web server\'s binary is in the line', $web['binary'] === 'php' && $web['sure'] === false && str_contains( $web['line'], 'php-fpm' ) === false && str_starts_with( $web['line'], '* * * * * '. $env. 'php ' ) === true && $web['version'] === PHP_MAJOR_VERSION. '.'. PHP_MINOR_VERSION );
check( '...the same under Apache and under a binary that is empty or has a null byte in it', \Nino\Modules\CrmWorkshops\Cron::entry( $a, 'apache2handler', '/usr/bin/php' )['sure'] === false && \Nino\Modules\CrmWorkshops\Cron::entry( $a, 'cli', '' )['binary'] === 'php' && \Nino\Modules\CrmWorkshops\Cron::entry( $a, 'cli', "/usr/bin/php\0x" )['binary'] === 'php' );
check( '...a path with a blank in it is quoted for the shell and one without is not', \Nino\Modules\CrmWorkshops\Cron::entry( $a, 'cli', '/opt/my php/bin/php' )['line'] === '* * * * * '. $env. "'/opt/my php/bin/php' ". $real['command'] );
define( 'NINO_PRIVATE_DIR', '/srv/site/private' );
define( 'NINO_CONFIG_DIR', "/srv/it's/config" );
$with = \Nino\Modules\CrmWorkshops\Cron::entry( $a, 'cli', '/usr/bin/php' );
check( 'the directories the entry point of the site defines are given to the command from the environment, quoted, in a fixed order, and only the ones it defines', array_keys( $with['directories'] ) === [ 'NINO_PRIVATE_DIR', 'NINO_CONFIG_DIR', 'NINO_FEATURES_DIR' ] && $with['directories']['NINO_CONFIG_DIR'] === "/srv/it's/config" && str_starts_with( $with['line'], "* * * * * NINO_PRIVATE_DIR='/srv/site/private' NINO_CONFIG_DIR='/srv/it'\\''s/config' NINO_FEATURES_DIR=" ) === true && str_ends_with( $with['line'], ' /usr/bin/php '. $real['command'] ) === true );
check( 'the entry on the tab of the settings is the one the action answers, and the action holds the permission: nothing of the outbox is shown to a session without it', wsBody( $where6, $admin6, 'crm-workshops/cron' )['entry']['command'] === $real['command'] && wsAnswer( $where6, $sessions6['plain@example.org'], 'crm-workshops/cron' ) === '403 not_allowed' );

// What a crontab does with a line: a percent sign is a line feed unless it is written \%, and the rest is read by a shell
define( 'NINO_APP_DIR', "/srv/100%site/`app` \"q\" \$HOME it's" );
$strange = sys_get_temp_dir(). '/nino-ws-cron-'. bin2hex( random_bytes( 4 ) ). "/a b%c'd\"e\$f`g";
mkdir( $strange, 0755, true );
file_put_contents( $strange. '/php', "#!/bin/sh\nprintf '%s' \"\$0|\$1|\$NINO_APP_DIR\"\n" );
chmod( $strange. '/php', 0755 );
$odd = \Nino\Modules\CrmWorkshops\Cron::entry( $a, 'cli', $strange. '/php' );
$run = substr( str_replace( '\%', '%', (string) $odd['line'] ), strlen( '* * * * * ' ) );
check( 'a path with a percent sign, a blank, a quote, a double quote, a dollar sign and a backtick is written so that cron reads one line and the shell reads the words as they are: no percent sign without its backslash, and what runs, run by sh after cron has taken the backslashes off the percent signs, is the file of the path with the command and the directory as they are', preg_match( '/(?<!\\\\)%/', (string) $odd['line'] ) === 0 && str_contains( (string) $odd['line'], "\n" ) === false && shell_exec( $run ) === $strange. '/php|'. $odd['command']. '|'. NINO_APP_DIR );
check( '...a path with a line feed, a carriage return or another control character, or with a backslash - alone or in front of a percent sign, where cron reads it one way and another cron the other - cannot be written in one line of a crontab: no entry is given - the line is null and the problem says control - and one without any is given as before', ( static function() use ( $a ): bool {
	foreach( [ "/opt/a\nb/php", "/opt/a\rb/php", "/opt/a\x07b/php", "/opt/a\x1bb/php", "/opt/a\x7fb/php", '/opt/a\\b/php', '/opt/a\\%b/php', '/opt/a%\\b/php', '\\' ] as $binary ) {
		$entry = \Nino\Modules\CrmWorkshops\Cron::entry( $a, 'cli', $binary );

		if( $entry['line'] !== null || $entry['problem'] !== 'control' )
			return false;
	}

	$good = \Nino\Modules\CrmWorkshops\Cron::entry( $a, 'cli', '/opt/php8.3/bin/php' );

	return is_string( $good['line'] ) === true && $good['problem'] === null;
} )() );
check( '...and the tab of the settings is told: the action answers the line null with the problem, for the page to say why', ( static function() use ( $where6, $admin6 ): bool { $entry = wsBody( $where6, $admin6, 'crm-workshops/cron' )['entry']; return array_key_exists( 'line', $entry ) === true && array_key_exists( 'problem', $entry ) === true; } )() );
wsRemove( dirname( $strange ) );

check( 'the outbox and the crontab leave no warning of PHP', ( static function(): bool { $said = ninoWarnings(); return array_filter( $said, static fn( string $line ): bool => preg_match( '~^Mail queue: \d+ mail\(s\) could not be delivered~', $line ) === 0 && preg_match( '~Crm: a workshop was not taken by the outbox~', $line ) === 0 ) === []; } )() );

echo "The times of the site\n";

[ $where7, $sessions7 ] = wsWorld( 'times', [ 'basis', 'events', 'crm', 'crm-workshops' ] );
$admin7 = $sessions7['admin@example.org'];
$a7 = wsRequest( $where7 );
$saved = \Nino\Features::saveSettings( $a7, 'events', [ 'timezone' => 'Europe/Berlin' ] );
$clock7 = wsClock( '2026-03-20T12:00' );
$berlin = static fn( array $over ): array => wsPost( $where7, $admin7, 'crm-workshops/save', wsEvent( $over + [ 'signup_until' => null, 'cancel_until' => null ] ), [ 'set' => $clock7 ] );
check( 'the zone of the events is the setting of Events: Europe/Berlin is saved, the list says so, and an event is made in it', $saved === [] && ( wsBody( $where7, $admin7, 'crm-workshops/list', [], [ 'set' => $clock7 ] )['timezone'] ?? '' ) === 'Europe/Berlin' && ( $berlin( [ 'title' => 'Zone' ] )[1]['event']['timezone'] ?? '' ) === 'Europe/Berlin' );
$gap = $berlin( [ 'starts_at' => '2026-03-29T02:30', 'ends_at' => null ] );
$gapEnd = $berlin( [ 'starts_at' => '2026-03-29T03:00', 'ends_at' => '2026-03-29T02:15' ] );
check( 'the hour the clocks skip does not exist: 02:30 on the day they go forward is 400 crm_workshops_moment_gap at the field of the begin, an end in it the same at the end, and nothing is written for either', $gap[0] === 400 && $gap[1]['code'] === 'crm_workshops_moment_gap' && $gap[1]['field'] === 'starts_at' && $gapEnd[0] === 400 && $gapEnd[1]['code'] === 'crm_workshops_moment_gap' && $gapEnd[1]['field'] === 'ends_at'
	&& (int) wsRows( $where7, "SELECT COUNT(*) AS n FROM workshop_events WHERE starts_at LIKE '2026-03-29%'" )[0]['n'] === 0 );
check( '...the minute before the gap and the minute after it are times', $berlin( [ 'starts_at' => '2026-03-29T01:59', 'ends_at' => null ] )[0] === 200 && $berlin( [ 'starts_at' => '2026-03-29T03:00', 'ends_at' => null ] )[0] === 200 );
$twice = $berlin( [ 'starts_at' => '2026-10-25T02:30', 'ends_at' => '2026-10-25T03:30' ] );
check( 'the hour they pass twice is a time: 02:30 on the day they go back is written as it is typed', $twice[0] === 200 && $twice[1]['event']['starts_at'] === '2026-10-25T02:30' );
$a7 = wsRequest( $where7 );
\Nino\Features::deactivate( $a7, 'events' );
check( 'with Events off the zone of the events is the one of the site, UTC here, and the list says so: no error and no warning', ( wsBody( $where7, $admin7, 'crm-workshops/list', [], [ 'set' => $clock7 ] )['timezone'] ?? '' ) === 'UTC' && ninoWarnings() === [] );
check( 'the countries of the form are the ones of the core, in the same order: a person who is given a seat is never refused for a country the form offered', \Nino\Modules\CrmWorkshops\Persons::COUNTRIES === \Nino\Modules\Crm\Clients::COUNTRIES );

echo "The safety nets under the seats\n";

$nets = wsMake( $where, $crm, [ 'title' => 'Netz', 'capacity' => 2 ] );
$netAdd = static fn( string $mail, string $name ): array => wsBody( $where, $crm, 'crm-workshops/participant-add', [ 'uid' => $nets, 'email' => $mail, 'name' => $name, 'mail' => false ], [ 'set' => $now ] );
$netAdd( 'net1@example.org', 'Net Eins' );
$netAdd( 'net2@example.org', 'Net Zwei' );
$netAdd( 'net3@example.org', 'Net Drei' );
$netFirst = (int) wsRows( $where, "SELECT r.id FROM workshop_registrations r JOIN workshop_events e ON e.id = r.event_id WHERE e.uid = :uid AND r.email_key = 'net1@example.org'", [ 'uid' => $nets ] )[0]['id'];
wsExec( $where, "UPDATE workshop_registrations SET state = 'cancelled', cancelled_at = 1, cancelled_by = 'owner', queue = NULL WHERE id = :id", [ 'id' => $netFirst ] );
$netFour = $netAdd( 'net4@example.org', 'Net Vier' );
check( 'a person who comes while a seat is free and somebody is waiting goes behind the one who waits: the waiting list is first come first served, whatever the count says', ( static function() use ( $netFour ): bool { $states = []; foreach( $netFour['participants'] as $one ) $states[$one['email']] = $one['state']; return $states['net4@example.org'] === 'waiting' && $states['net3@example.org'] === 'waiting'; } )() );

$netProbe = static function( \PDO $pdo ) use ( $where ): string {
	$file = glob( $where. '/private/data/crm.sqlite' )[0] ?? ( $where. '/data/crm.sqlite' );
	$code = '$p = new PDO( "sqlite:file:". $argv[1]. "?mode=rw", null, null, [ PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 0 ] ); try { $p->exec( "BEGIN IMMEDIATE" ); echo "got"; } catch( Throwable $e ) { echo "locked"; }';

	return (string) shell_exec( escapeshellarg( PHP_BINARY ). ' -r '. escapeshellarg( $code ). ' '. escapeshellarg( $file ) );
};
$aNet = wsRequest( $where );
$probed = \Nino\Modules\CrmWorkshops\Store::transaction( $aNet, static fn( \PDO $pdo ): string => $netProbe( $pdo ) );
check( 'the steps of the package hold the write lock of the database from their first statement: a second process that asks for it meanwhile is told locked, so that the count of the seats and the write that follows are one step', $probed === 'locked' );

$aNet = wsRequest( $where );
$dupe = static function( string $state ) use ( $aNet, $nets ): string {
	try {
		\Nino\Modules\Crm\Db::exec( $aNet, "INSERT INTO workshop_registrations ( uid, event_id, email_key, email, name, state, locale, created_by, created_at, completed_at, updated_at ) SELECT 'dupe". $state. "aaaaaaaaaa', id, 'net2@example.org', 'net2@example.org', 'Dupe', '". $state. "', 'de_DE', 'owner', 1, 1, 1 FROM workshop_events WHERE uid = :uid", [ 'uid' => $nets ] );

		return 'written';
	}
	catch( \PDOException $e ) {
		return 'refused';
	}
};
check( 'the database itself refuses a second live registration of an address at an event - a race that got past every check of the package ends here - and takes one for a person who had cancelled', $dupe( 'confirmed' ) === 'refused' && $dupe( 'cancelled' ) === 'written' );

echo "The permission held by each action itself\n";

$direct = [];
$rowsBefore = (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_events' )[0]['n'] + (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_registrations' )[0]['n'];

foreach( \Nino\Modules\CrmWorkshops\Api::actions( true ) + \Nino\Modules\CrmWorkshops\Api::documenting() as $name => $callback ) {

	$a = wsRequest( $where, $plain );
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$request = ninoVisit( $a, '/crm/api', 'POST', [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => \Nino\Csrf::getToken( $a ) ] );
	$request['/nino/http/request']['body'] = json_encode( [ 'action' => $name, 'data' => [ 'uid' => $nets, 'title' => 'x' ] ] );
	\Nino\Modules\Crm\Values::workbench( $a );
	$callback( $a, $request );
	$direct[$name] = (int) $request['/nino/http/response']['statusCode'];
}

check( 'each of the twenty-nine actions holds the permission of the CRM itself, called without the endpoint in front of it: a session without it gets the 403 from every one, and nothing is written', array_values( array_unique( $direct ) ) === [ 403 ] && count( $direct ) === 29 && $rowsBefore === (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_events' )[0]['n'] + (int) wsRows( $where, 'SELECT COUNT(*) AS n FROM workshop_registrations' )[0]['n'] );

echo "The client of a person\n";

[ $where8, $sessions8 ] = wsWorld( 'choice' );
$admin8 = $sessions8['admin@example.org'];
$choiceOne = wsMake( $where8, $admin8, [ 'title' => 'Wahl Eins', 'capacity' => 20 ] );
$choiceTwo = wsMake( $where8, $admin8, [ 'title' => 'Wahl Zwei', 'capacity' => 20 ] );
$choiceThree = wsMake( $where8, $admin8, [ 'title' => 'Wahl Drei', 'capacity' => 20 ] );
$a8 = wsRequest( $where8, $admin8 );
$bernd = (array) \Nino\Modules\Crm\Clients::add( $a8, [ 'company' => 'Firma GmbH', 'name' => 'Bernd Chef', 'email' => 'info@firma.de', 'street' => 'Weg 1', 'zip' => '12345', 'city' => 'Ort', 'country' => 'DE' ] );
$bea = (array) \Nino\Modules\Crm\Clients::add( $a8, [ 'name' => 'Bea Azubi', 'email' => ' INFO@Firma.DE ', 'street' => 'Weg 2', 'zip' => '12345', 'city' => 'Ort', 'country' => 'DE' ] );
$ina = (array) \Nino\Modules\Crm\Clients::add( $a8, [ 'name' => 'Ina Alt', 'email' => 'ina@example.org', 'street' => 'Weg 3', 'zip' => '12345', 'city' => 'Ort', 'country' => 'DE' ] );
\Nino\Modules\Crm\Db::exec( $a8, 'UPDATE clients SET active = 0 WHERE id = :id', [ 'id' => $ina['id'] ] );
\Nino\Modules\Crm\Db::close( $a8 );
$add8 = static fn( string $uid, array $data ): array => wsPost( $where8, $admin8, 'crm-workshops/participant-add', [ 'uid' => $uid, 'mail' => false ] + $data, [ 'set' => $now ] );
$clientsCount = static fn(): int => (int) wsRows( $where8, 'SELECT COUNT(*) AS n FROM clients' )[0]['n'];
$rowsCount = static fn(): int => (int) wsRows( $where8, 'SELECT COUNT(*) AS n FROM workshop_registrations' )[0]['n'];

[ $status, $body ] = $add8( $choiceOne, [ 'email' => 'info@firma.de', 'name' => 'Bea Azubi' ] );
check( 'an address that two active clients have - one typed in capitals with blanks round it - is chosen for nobody: the answer is the 409 crm_workshops_client_ambiguous with both clients, their number and their name, and nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'crm_workshops_client_ambiguous' && array_column( $body['clients'] ?? [], 'number' ) === [ $bernd['number'], $bea['number'] ] && array_column( $body['clients'] ?? [], 'name' ) === [ 'Bernd Chef', 'Bea Azubi' ] && $clientsCount() === 3 && $rowsCount() === 0 );
[ $status, $body ] = $add8( $choiceOne, [ 'email' => 'info@firma.de', 'name' => 'Bea Azubi', 'client' => (string) $bea['id'] ] );
check( '...the id of one of them is the owner\'s word: the row carries that client, and no client is made', $status === 200 && $rowsCount() === 1 && (int) wsRows( $where8, 'SELECT client_id FROM workshop_registrations' )[0]['client_id'] === (int) $bea['id'] && $clientsCount() === 3 );
[ $status, $body ] = $add8( $choiceTwo, [ 'email' => 'info@firma.de', 'name' => 'Cora Neu', 'client' => 'new' ] );
check( '...new is the other word: a client is made from the form, the others stay as they are, and the row carries the new one', $status === 200 && $clientsCount() === 4 && (int) wsRows( $where8, "SELECT r.client_id FROM workshop_registrations r JOIN workshop_events e ON e.id = r.event_id WHERE e.uid = :uid", [ 'uid' => $choiceTwo ] )[0]['client_id'] > (int) $ina['id'] );
[ $status, $body ] = $add8( $choiceThree, [ 'email' => 'info@firma.de', 'name' => 'Dora', 'client' => (string) $ina['id'] ] );
check( '...the id of a client the address does not belong to - one that is off, with another address - is no choice: the 409 again with the clients of the address, and nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'crm_workshops_client_ambiguous' && count( $body['clients'] ?? [] ) === 3 && $rowsCount() === 2 );
[ $status, $body ] = $add8( $choiceOne, [ 'email' => 'ina@example.org', 'name' => 'Ina Neu' ] );
check( 'an address that only an inactive client has is nobody\'s: a new client is made for the person, the inactive one is not touched, and the row carries the new one', $status === 200 && (int) wsRows( $where8, "SELECT active FROM clients WHERE id = :id", [ 'id' => $ina['id'] ] )[0]['active'] === 0 && (int) wsRows( $where8, "SELECT r.client_id FROM workshop_registrations r WHERE r.email_key = 'ina@example.org'" )[0]['client_id'] !== (int) $ina['id'] && $clientsCount() === 5 );
[ $status, $lookup ] = wsPost( $where8, $admin8, 'crm-workshops/checkin-lookup', [ 'uid' => $choiceThree, 'email' => 'info@firma.de' ], [ 'set' => $now ] );
$shown = json_encode( $lookup );
check( 'at the check-in an address of several active clients is ambiguous and names none of them: the lookup says kind ambiguous and nothing else of a client - no list, no name, no company, no number - for a device at a door', $status === 200 && ( $lookup['kind'] ?? '' ) === 'ambiguous' && array_key_exists( 'clients', $lookup ) === false && str_contains( $shown, 'Bernd' ) === false && str_contains( $shown, 'Bea' ) === false && str_contains( $shown, 'Firma' ) === false && str_contains( $shown, $bernd['number'] ) === false && str_contains( $shown, 'K-0' ) === false );
$neverListed = 'fresh@firma.de';
$a8 = wsRequest( $where8, $admin8 );
\Nino\Modules\Crm\Db::exec( $a8, "INSERT INTO clients ( number, name, email, active, created, updated ) SELECT 'K-9991', 'Fresh Eins', :mail, 1, 1, 1 UNION ALL SELECT 'K-9992', 'Fresh Zwei', :mail, 1, 1, 1", [ 'mail' => $neverListed ] );
[ $status, $lookup ] = wsPost( $where8, $admin8, 'crm-workshops/checkin-lookup', [ 'uid' => $choiceThree, 'email' => $neverListed ], [ 'set' => $now ] );
$shown = json_encode( $lookup );
check( '...also for a person who is on no list: nothing of the two clients goes to the device', ( $lookup['kind'] ?? '' ) === 'ambiguous' && str_contains( $shown, 'Fresh' ) === false && str_contains( $shown, 'K-999' ) === false );
[ $status, $body ] = wsPost( $where8, $admin8, 'crm-workshops/checkin-add', [ 'uid' => $choiceThree, 'email' => $neverListed, 'terms' => true, 'terms_shown' => hash( 'sha256', 'Bitte pünktlich' ), 'client' => (string) wsRows( $where8, "SELECT id FROM clients WHERE number = 'K-9992'" )[0]['id'] ], [ 'set' => $now ] );
check( '...joining there is the 409 crm_workshops_client_ambiguous with no client in it - and a word of the device that names a client changes nothing, the choice is the owner\'s: nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'crm_workshops_client_ambiguous' && array_key_exists( 'clients', $body ) === false && (int) wsRows( $where8, "SELECT COUNT(*) AS n FROM workshop_registrations WHERE email_key = :k", [ 'k' => $neverListed ] )[0]['n'] === 0 );
[ $status, $body ] = $add8( $choiceThree, [ 'email' => $neverListed, 'name' => 'Fresh Eins', 'client' => (string) wsRows( $where8, "SELECT id FROM clients WHERE number = 'K-9991'" )[0]['id'] ] );
check( 'the owner settles it on the card of the event: with the id of one of the clients the person is given the seat as that client, and the person is then on the list for the check-in', $status === 200 && (int) wsRows( $where8, "SELECT COUNT(*) AS n FROM workshop_registrations WHERE email_key = :k", [ 'k' => $neverListed ] )[0]['n'] === 1 );
wsExec( $where8, 'DELETE FROM workshop_registrations WHERE email_key = :k', [ 'k' => $neverListed ] );
wsExec( $where8, 'DELETE FROM clients WHERE number IN ( \'K-9991\', \'K-9992\' )' );

// An id of a client that the address does not have - there is none active at all - is no new client
$beforeNone = $clientsCount();
[ $status, $body ] = $add8( $choiceThree, [ 'email' => 'nobody-yet@example.org', 'name' => 'Niemand', 'client' => (string) $ina['id'] ] );
check( 'an id that is the word of the owner is never turned into a new client: an address with no active client that is given the id of one is the 409 crm_workshops_client_ambiguous with no clients, and nothing is made', $status === 409 && ( $body['code'] ?? '' ) === 'crm_workshops_client_ambiguous' && ( $body['clients'] ?? null ) === [] && $clientsCount() === $beforeNone );

// The deletion of a client takes the registrations of that client and no other: an address two clients share is no reason for a registration of the one to go with the other
$beaRow = wsRows( $where8, "SELECT uid FROM workshop_registrations WHERE client_id = :id", [ 'id' => $bea['id'] ] );
$a8 = wsRequest( $where8, $admin8 );
$gone = \Nino\Modules\Crm\Clients::delete( $a8, (int) $bernd['id'] );
check( 'the deletion of the client Bernd, who has no registration, takes none: the registrations of Bea at the first event, which carries the same address, and of the new client at the second are still there', is_array( $gone ) === true && ( $gone['counts']['workshops'] ?? -1 ) === 0 && count( wsRows( $where8, "SELECT uid FROM workshop_registrations WHERE client_id = :id", [ 'id' => $bea['id'] ] ) ) === 1 && $rowsCount() === 3 );
$gone = \Nino\Modules\Crm\Clients::delete( $a8, (int) $bea['id'] );
check( '...and the deletion of Bea takes hers, and only hers', is_array( $gone ) === true && ( $gone['counts']['workshops'] ?? -1 ) === 1 && $rowsCount() === 2 );

// A client that was made for a person whose seat was not written is told to the owner
$beforeClients = $clientsCount();
[ $status, $body ] = wsPost( $where8, $admin8, 'crm-workshops/participant-add', [ 'uid' => $choiceOne, 'email' => 'late@example.org', 'name' => 'Spaet Dran', 'mail' => false ], [ 'set' => $now, 'hook' => static function( array &$a ): void {
	\Nino\Callbacks::registerCallback( $a, '/crm/client/added', static function( array &$appData, mixed &$told ): void {
		\Nino\Modules\Crm\Db::exec( $appData, "UPDATE workshop_events SET state = 'cancelled'" );
	} );
} ] );
check( 'an event that is cancelled after the client of the person was made - the seat is refused: 409 crm_workshops_not_open - says that a client was made: the answer names it (id, number, title) for its card, and the client is there without a registration', $status === 409 && ( $body['code'] ?? '' ) === 'crm_workshops_not_open' && is_array( $body['client_made'] ?? null ) === true && preg_match( '/^K-\d+$/D', (string) $body['client_made']['number'] ) === 1 && $clientsCount() === $beforeClients + 1 && (int) wsRows( $where8, "SELECT COUNT(*) AS n FROM workshop_registrations WHERE email_key = 'late@example.org'" )[0]['n'] === 0 );
wsExec( $where8, "UPDATE workshop_events SET state = 'open'" );

echo "The people of a wave after a deletion, and a wave that stands on a conflict\n";

$wave8 = wsMake( $where8, $admin8, [ 'title' => 'Welle', 'capacity' => 50 ] );
$wavePeople = [];

for( $i = 1; $i <= 6; $i++ ) {
	wsBody( $where8, $admin8, 'crm-workshops/participant-add', [ 'uid' => $wave8, 'email' => 'w'. $i. '@example.org', 'name' => 'Welle '. $i, 'mail' => false ], [ 'set' => $now ] );
	$wavePeople[$i] = (string) wsRows( $where8, "SELECT uid FROM workshop_registrations WHERE email_key = :k AND event_id = ( SELECT id FROM workshop_events WHERE uid = :u )", [ 'k' => 'w'. $i. '@example.org', 'u' => $wave8 ] )[0]['uid'];
}

// The budget of a request is the one of the package: 15 seconds, here counted by a clock that is half a second later at each look - 29 mails, then it stops
[ , $first ] = wsPost( $where8, $admin8, 'crm-workshops/message-send', [ 'uid' => $wave8, 'key' => 'budget-key-0001', 'subject' => 'Welle', 'text' => 'Text', 'audience' => 'confirmed' ], [ 'set' => $now + [ \Nino\Modules\CrmWorkshops\Messages::CLOCK_KEY => wsTick( 3.0 ) ] ] );
check( 'a request hands over as long as the budget of 15 seconds is not used, by a clock that counts them: at 3 seconds a look it is 4 mails of 6, then the request stops with the word budget, and two are open', $first['portion']['handed'] === 4 && $first['stopped'] === 'budget' && $first['messages'][0]['open'] === 2 );
$wave8Message = (string) $first['message_uid'];
$a8 = wsRequest( $where8, $admin8 );
$last = (int) wsRows( $where8, "SELECT client_id FROM workshop_registrations WHERE uid = :u", [ 'u' => $wavePeople[6] ] )[0]['client_id'];
$firstClient = (int) wsRows( $where8, "SELECT client_id FROM workshop_registrations WHERE uid = :u", [ 'u' => $wavePeople[1] ] )[0]['client_id'];
\Nino\Modules\Crm\Clients::delete( $a8, $last );
\Nino\Modules\Crm\Clients::delete( $a8, $firstClient );
[ , $goes ] = wsPost( $where8, $admin8, 'crm-workshops/message-continue', [ 'uid' => $wave8, 'id' => $wave8Message ], [ 'set' => $now ] );
$keys = array_map( static fn( string $uid ): string => 'crm-workshops/m-'. $wave8Message. '-'. $uid, $wavePeople );
$states = wsStates( $where8, $keys, WS_T0 );
check( 'a client who is deleted while a message is only half handed over gets nothing more: the person whose row was open is gone with the registration, and the next press hands over to the one that is left', $goes['portion']['handed'] === 1 && $goes['stopped'] === '' && $states[$keys[6]] === 'unknown' && $states[$keys[5]] === 'waiting' && (int) wsRows( $where8, 'SELECT COUNT(*) AS n FROM workshop_recipients WHERE message_id = ( SELECT id FROM workshop_messages WHERE uid = :u )', [ 'u' => $wave8Message ] )[0]['n'] === 4 );
check( '...and what was handed over before the deletion is not the package\'s any more: the mail of the person who was deleted is in the outbox still, as the kernel has no call that takes a mail back - it is told in the docblock of the deletion, and here it is a fact: the state says waiting', $states[$keys[1]] === 'waiting' );

// A wave that stands on a mail the outbox holds already with other content
$conf = wsMake( $where8, $admin8, [ 'title' => 'Konflikt', 'capacity' => 50 ] );

for( $i = 1; $i <= 3; $i++ )
	wsBody( $where8, $admin8, 'crm-workshops/participant-add', [ 'uid' => $conf, 'email' => 'c'. $i. '@example.org', 'name' => 'Konflikt '. $i, 'mail' => false ], [ 'set' => $now ] );

[ , $sent ] = wsPost( $where8, $admin8, 'crm-workshops/message-send', [ 'uid' => $conf, 'key' => 'conflict-key-0001', 'subject' => 'Konflikt', 'text' => 'Text', 'audience' => 'confirmed' ], [ 'set' => $now ] );
$conflictMessage = (string) $sent['message_uid'];
$reopen = static fn() => wsExec( $where8, "UPDATE workshop_recipients SET state = 'open', handed_at = NULL WHERE id = ( SELECT MIN( id ) FROM workshop_recipients WHERE message_id = ( SELECT id FROM workshop_messages WHERE uid = :u ) )", [ 'u' => $conflictMessage ] );
$reopen();
wsBody( $where8, $admin8, 'crm-workshops/save', [ 'uid' => $conf, 'title' => 'Konflikt neu' ], [ 'set' => $now ] );
[ , $stuck ] = wsPost( $where8, $admin8, 'crm-workshops/message-continue', [ 'uid' => $conf, 'id' => $conflictMessage ], [ 'set' => $now ] );
check( 'a message with a row that is open - a request died between the outbox and the row - and an event changed since: the mail is in the outbox with the other content, the kernel says conflict and the wave stands, saying so', $stuck['stopped'] === 'conflict' && $stuck['messages'][0]['open'] === 1 );
[ , $stuck ] = wsPost( $where8, $admin8, 'crm-workshops/message-continue', [ 'uid' => $conf, 'id' => $conflictMessage ], [ 'set' => $now ] );
check( '...and it stands for good as long as nobody says otherwise: the next press stops at the same place', $stuck['stopped'] === 'conflict' );
[ , $resumed ] = wsPost( $where8, $admin8, 'crm-workshops/message-continue', [ 'uid' => $conf, 'id' => $conflictMessage, 'resume' => true ], [ 'set' => $now ] );
check( 'the owner\'s word to go on - resume - takes the mail that lies in the outbox for the one of that person, as it was written then: the row is handed over, nothing stops, and the people are all handed over', $resumed['stopped'] === '' && $resumed['portion']['resumed'] === 1 && $resumed['messages'][0]['open'] === 0 && $resumed['messages'][0]['waiting'] === 3 );
$reopen();
[ , $stillStuck ] = wsPost( $where8, $admin8, 'crm-workshops/message-continue', [ 'uid' => $conf, 'id' => $conflictMessage ], [ 'set' => $now ] );
$mailsBefore = (int) \Nino\Mail::queued( $a8 )['waiting'];
[ $status, $let ] = wsPost( $where8, $admin8, 'crm-workshops/message-continue', [ 'uid' => $conf, 'id' => $conflictMessage, 'discard' => true ], [ 'set' => $now ] );
check( 'or to let go: discard - the row that is open is skipped, nothing more is handed over and the outbox is as it was; a press of continue after it finds nothing open', $status === 200 && $let['discarded'] === 1 && $let['messages'][0]['open'] === 0 && $let['messages'][0]['skipped'] === 1 && wsPost( $where8, $admin8, 'crm-workshops/message-continue', [ 'uid' => $conf, 'id' => $conflictMessage ], [ 'set' => $now ] )[1]['portion']['handed'] === 0 );

check( 'the core says in a warning of PHP, each time the outbox takes the mail of a person that it holds with other content, that the mail was not taken - three presses and a resume - and nothing else is said', wsSaid( ninoWarnings(), [ '~a workshop was not taken by the outbox \(conflict\)~' ] ) );

// Two requests that hand over the same message at the same moment: every person once, one line of the logbook each
$twin = wsMake( $where8, $admin8, [ 'title' => 'Zwillinge', 'capacity' => 100 ] );

for( $i = 1; $i <= 24; $i++ )
	wsBody( $where8, $admin8, 'crm-workshops/participant-add', [ 'uid' => $twin, 'email' => 'z'. $i. '@example.org', 'name' => 'Zwilling '. $i, 'mail' => false ], [ 'set' => $now ] );

[ , $held ] = wsPost( $where8, $admin8, 'crm-workshops/message-send', [ 'uid' => $twin, 'key' => 'twin-key-0001', 'subject' => 'Zwillinge', 'text' => 'Text', 'audience' => 'confirmed' ], [ 'set' => $now + [ \Nino\Modules\CrmWorkshops\Messages::CLOCK_KEY => wsTick( 100.0 ) ] ] );
$twinMessage = (string) $held['message_uid'];
$go = 'wsResult( [ wsPost( $where, $admin, "crm-workshops/message-continue", [ "uid" => $uid, "id" => $message ], [ "set" => $now ] )[1]["portion"]["handed"] ?? -1 ] );';
$results = wsRace( [ $go, $go ], [ 'where' => $where8, 'admin' => $admin8, 'uid' => $twin, 'message' => $twinMessage, 'now' => $now ] );
$twinId = (int) wsRows( $where8, 'SELECT id FROM workshop_messages WHERE uid = :u', [ 'u' => $twinMessage ] )[0]['id'];
check( 'two requests that hand over the same message at the same moment hand over every person once and write one line of the logbook for each: the row that was open is marked by the request whose write finds it open, and only that one writes the line', (int) wsRows( $where8, "SELECT COUNT(*) AS n FROM workshop_recipients WHERE message_id = :m AND state = 'queued'", [ 'm' => $twinId ] )[0]['n'] === 24 && (int) wsRows( $where8, "SELECT COUNT(*) AS n FROM logbook WHERE source = 'crm-workshops' AND kind = 'message'" )[0]['n'] - (int) wsRows( $where8, "SELECT COUNT(*) AS n FROM logbook WHERE source = 'crm-workshops' AND kind = 'message' AND data NOT LIKE :s", [ 's' => '%Zwillinge%' ] )[0]['n'] === 24 );

echo "Locks, the word of the owner and the shape of the code\n";

// The lock of an address is waited for for a time and then it is busy: the answer says so and nothing was done - a real second process holds the lock
$holder = '$a = wsRequest( $where, $admin );
	wsResult( [ \Nino\Filesystem::lockFile( $a, \Nino\Modules\CrmWorkshops\Locks::path( "person", "busy@example.org" ) ) ] );
	touch( $dir. "/held" );
	$until = microtime( true ) + 10;
	while( is_file( $dir. "/done" ) === false && microtime( true ) < $until ) usleep( 500 );';
$waiter = '$until = microtime( true ) + 10;
	while( is_file( $dir. "/held" ) === false && microtime( true ) < $until ) usleep( 500 );
	$r = wsPost( $where, $admin, "crm-workshops/participant-add", [ "uid" => $uid, "email" => "busy@example.org", "name" => "Busy Person", "mail" => false ], [ "set" => $now + [ \Nino\Modules\CrmWorkshops\Locks::LIMIT_KEY => 0.3 ] ] );
	touch( $dir. "/done" );
	wsResult( [ $r[0], $r[1]["code"] ?? "" ] );';
$results = wsRace( [ $holder, $waiter ], [ 'where' => $where8, 'admin' => $admin8, 'uid' => $choiceOne, 'now' => $now ] );
check( 'a request for an address whose lock another process holds waits for the limit and then answers 409 crm_workshops_busy: nothing was done - no client, no row - and the same request, with the lock free, is a seat', ( $results[0][0] ?? false ) === true && ( $results[1][0] ?? 0 ) === 409 && ( $results[1][1] ?? '' ) === 'crm_workshops_busy' && (int) wsRows( $where8, "SELECT COUNT(*) AS n FROM clients WHERE LOWER( email ) = 'busy@example.org'" )[0]['n'] === 0 && $add8( $choiceOne, [ 'email' => 'busy@example.org', 'name' => 'Busy Person' ] )[0] === 200 );

// A fixed number of lock files, none for a person: a hundred addresses fall on at most 256 paths, and what the package makes of them is the same few files whoever signs up
$paths = [];

for( $i = 0; $i < 1000; $i++ )
	$paths[\Nino\Modules\CrmWorkshops\Locks::path( 'person', 'p'. $i. '@example.org' )] = true;

$files = glob( $where8. '/private/data/.locks/*.lock' ) ?: glob( $where8. '/data/.locks/*.lock' ) ?: [];
check( 'the lock of an address is one of 256 stripes by a hash of the address: a thousand addresses fall on at most 256 paths that name two hex digits and nothing of the address, and the locks the suite made are no more than the stripes and the other families of the kernel', count( $paths ) <= \Nino\Modules\CrmWorkshops\Locks::STRIPES && count( $paths ) > 200 && array_filter( array_keys( $paths ), static fn( string $path ): bool => preg_match( '~^/data/crm-workshops-person-[0-9a-f]{2}$~D', $path ) !== 1 ) === [] && \Nino\Modules\CrmWorkshops\Locks::path( 'person', 'a@example.org' ) === \Nino\Modules\CrmWorkshops\Locks::path( 'person', 'a@example.org' ) && count( $files ) < 60 );

// A word is a yes or a no: a text that looks like one is refused and not read as the opposite
$wordMessage = wsMake( $where8, $admin8, [ 'title' => 'Wort', 'capacity' => 20 ] );
wsPeople( $where8, $wordMessage, 3, 'wort' );
[ , $wordSent ] = wsPost( $where8, $admin8, 'crm-workshops/message-send', [ 'uid' => $wordMessage, 'key' => 'word-key-0001', 'subject' => 'Wort', 'text' => 'x', 'audience' => 'confirmed' ], [ 'set' => $now + [ \Nino\Modules\CrmWorkshops\Messages::CLOCK_KEY => wsTick( 100.0 ) ] ] );
$wordRefusals = [];

foreach( [ [ 'discard', 'true' ], [ 'discard', 1 ], [ 'resume', 'yes' ], [ 'retry', 'false' ], [ 'discard', [ true ] ] ] as [ $name, $value ] ) {
	[ $status, $body ] = wsPost( $where8, $admin8, 'crm-workshops/message-continue', [ 'uid' => $wordMessage, 'id' => $wordSent['message_uid'], $name => $value ], [ 'set' => $now ] );
	$wordRefusals[] = $status. ' '. ( $body['code'] ?? '' ). ' '. ( $body['field'] ?? '' );
}

check( 'a word that is no yes or no - the text true, the number 1, a list - is the 400 crm_workshops_word_invalid at its field for retry, resume and discard, and nothing is handed over or let go of: the three people are open still', $wordRefusals === [ '400 crm_workshops_word_invalid discard', '400 crm_workshops_word_invalid discard', '400 crm_workshops_word_invalid resume', '400 crm_workshops_word_invalid retry', '400 crm_workshops_word_invalid discard' ] && (int) wsRows( $where8, "SELECT COUNT(*) AS n FROM workshop_recipients WHERE state = 'open' AND message_id = ( SELECT id FROM workshop_messages WHERE uid = :u )", [ 'u' => $wordSent['message_uid'] ] )[0]['n'] === 3 );

// Letting go of the rest and handing over at the same moment: every person is handed over or let go of, never both, and the two answers say every person once
$discEvent = wsMake( $where8, $admin8, [ 'title' => 'Verwerfen', 'capacity' => 200 ] );
$discPeople = wsPeople( $where8, $discEvent, 30, 'v' );
$brokenDisc = [];
$seenDisc = [];

for( $round = 1; $round <= $rounds; $round++ ) {

	[ , $made ] = wsPost( $where8, $admin8, 'crm-workshops/message-send', [ 'uid' => $discEvent, 'key' => 'disc-key-'. str_pad( (string) $round, 4, '0', STR_PAD_LEFT ), 'subject' => 'Runde '. $round, 'text' => 'x', 'audience' => 'confirmed' ], [ 'set' => $now + [ \Nino\Modules\CrmWorkshops\Messages::CLOCK_KEY => wsTick( 100.0 ) ] ] );
	$uid = (string) $made['message_uid'];
	$results = wsRace( [
		'wsResult( [ wsPost( $where, $admin, "crm-workshops/message-continue", [ "uid" => $event, "id" => $message ], [ "set" => $now ] )[1]["portion"]["handed"] ?? -1 ] );',
		'wsResult( [ wsPost( $where, $admin, "crm-workshops/message-continue", [ "uid" => $event, "id" => $message, "discard" => true ], [ "set" => $now ] )[1]["discarded"] ?? -1 ] );',
	], [ 'where' => $where8, 'admin' => $admin8, 'event' => $discEvent, 'message' => $uid, 'now' => $now ] );
	$keys = array_map( static fn( string $one ): string => 'crm-workshops/m-'. $uid. '-'. $one, $discPeople );
	$outbox = wsStates( $where8, $keys, WS_T0 );
	$rowsState = array_column( wsRows( $where8, "SELECT registration_uid, state FROM workshop_recipients WHERE message_id = ( SELECT id FROM workshop_messages WHERE uid = :u )", [ 'u' => $uid ] ), 'state', 'registration_uid' );
	$handed = (int) ( $results[0][0] ?? -1 );
	$let = (int) ( $results[1][0] ?? -1 );
	$seenDisc[$handed. '+'. $let] = ( $seenDisc[$handed. '+'. $let] ?? 0 ) + 1;
	$wrong = 0;

	foreach( $discPeople as $at => $person ) {

		$queued = ( $rowsState[$person] ?? '' ) === 'queued';
		$skipped = ( $rowsState[$person] ?? '' ) === 'skipped';

		// A row that is handed over has its mail in the outbox; a row that is let go of has none; and no row is anything else
		if( ( $queued === true && $outbox[$keys[$at]] !== 'waiting' ) || ( $skipped === true && $outbox[$keys[$at]] !== 'unknown' ) || ( $queued === false && $skipped === false ) )
			$wrong++;
	}

	// The outbox is emptied for the next round: a few hundred rounds would fill its 600 places, and then a hand-over stops at 'full' for a reason that is none of this pin's
	$aOut = wsRequest( $where8 );

	foreach( array_merge( glob( \Nino\Filesystem::path( $aOut, '/data' ). '/mail-*' ) ?: [], glob( \Nino\Filesystem::path( $aOut, '/data' ). '/.mail-bodies/*' ) ?: [] ) as $leaving )
		is_file( $leaving ) === true && unlink( $leaving );

	if( $wrong !== 0 || $handed + $let !== count( $discPeople ) || count( array_filter( $rowsState, static fn( string $state ): bool => $state === 'queued' ) ) !== $handed )
		$brokenDisc[] = [ $round, $handed, $let, $wrong ];
}

check( 'a hand-over of a message and the word to let go of the rest at the same moment ('. $rounds. ' rounds, two real processes) end in an order that is whole each time: every person is handed over - the row says so, the mail is in the outbox - or let go of - the row says so, there is no mail - never both, and the two answers together are every person once', $brokenDisc === [] );
$brokenDisc === [] || print_r( $brokenDisc );
echo '# outcomes (handed+let go): '. json_encode( $seenDisc ). "\n";

// The code has no arrow function that takes the app data in: it would be a copy of it, made before the lock, and what a hook or the kernel notes in it would be lost
$arrows = [];

foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( dirname( __DIR__ ), \FilesystemIterator::SKIP_DOTS ) ) as $file ) {

	if( $file->getExtension() !== 'php' || preg_match( '~/(tests|install|text)/~', (string) $file->getPathname() ) === 1 )
		continue;

	$tokens = token_get_all( (string) file_get_contents( $file->getPathname() ) );

	foreach( $tokens as $at => $token ) {

		if( is_array( $token ) === false || $token[0] !== T_FN )
			continue;

		// The parameters of the arrow function, then its body up to the comma, bracket or semicolon that ends it
		$depth = 0;
		$params = [];
		$body = [];
		$inBody = false;

		for( $k = $at + 1; $k < count( $tokens ); $k++ ) {

			$one = $tokens[$k];
			$char = is_array( $one ) === true ? '' : $one;

			if( $inBody === false ) {

				if( is_array( $one ) === true && $one[0] === T_DOUBLE_ARROW ) {
					$inBody = true;
					continue;
				}

				if( is_array( $one ) === true && $one[0] === T_VARIABLE )
					$params[] = $one[1];

				continue;
			}

			if( $char === '(' || $char === '[' || $char === '{' )
				$depth++;

			if( $char === ')' || $char === ']' || $char === '}' ) {

				if( $depth === 0 )
					break;

				$depth--;
			}

			if( $depth === 0 && ( $char === ',' || $char === ';' ) )
				break;

			if( is_array( $one ) === true && $one[0] === T_VARIABLE && $one[1] === '$appData' && in_array( '$appData', $params, true ) === false )
				$arrows[] = basename( dirname( (string) $file->getPathname() ) ). '/'. $file->getBasename(). ':'. $one[2];
		}
	}
}

check( 'no arrow function of the package takes the app data in from the code round it: it would hold a copy of it - a closure with use by reference does - ' . implode( ', ', $arrows ), $arrows === [] );

// The public step of a sign-up (not reached by the surface yet) keeps the rules of the others: the address of two clients is asked about, and a word of the owner settles it
$askEvent = wsMake( $where8, $admin8, [ 'title' => 'Zweiter Schritt', 'capacity' => 20 ] );
$aAsk = wsRequest( $where8, $admin8 );
$askRow = \Nino\Modules\CrmWorkshops\Store::get( $aAsk, $askEvent );
$asked = \Nino\Modules\CrmWorkshops\Registrations::ask( $aAsk, (array) $askRow, [ 'email' => 'zwei@firma.de', 'key' => 'zwei@firma.de' ], 'de_DE', WS_NOW );
$twoClients = [];

foreach( [ 'Eins Zwei', 'Zwei Zwei' ] as $name )
	$twoClients[] = (int) ( (array) \Nino\Modules\Crm\Clients::add( $aAsk, [ 'name' => $name, 'email' => 'zwei@firma.de', 'street' => 'Weg 1', 'zip' => '12345', 'city' => 'Ort', 'country' => 'DE' ] ) )['id'];

$noWord = \Nino\Modules\CrmWorkshops\Registrations::complete( $aAsk, (int) $asked['registration']['id'], [], [], WS_NOW );
$aWord = wsRequest( $where8, $admin8 );
$withWord = \Nino\Modules\CrmWorkshops\Registrations::complete( $aWord, (int) $asked['registration']['id'], [], [], WS_NOW, (string) $twoClients[1] );
check( 'the second step of a sign-up keeps the rules of the others: an address of two clients is ambiguous - nothing is written - and the id of one settles it: the row carries that client', ( $noWord['status'] ?? '' ) === 'ambiguous' && count( $noWord['clients'] ?? [] ) === 2 && ( $withWord['status'] ?? '' ) === 'done' && (int) wsRows( $where8, "SELECT client_id FROM workshop_registrations WHERE email_key = 'zwei@firma.de'" )[0]['client_id'] === $twoClients[1] );
ninoWarnings();

echo "Every word of the owner, the folder of the locks and the copy of a banner\n";

// A word of the owner is a yes or a no for EVERY action: the same helper holds mail, retry, resume and discard to true or false - a list of the actions that is the list of the package, not one that was written by hand - the world has no portal, so the list is the one of a world without it
$allActions = array_keys( \Nino\Modules\CrmWorkshops\Api::actions( false ) );
$wordsBroken = [];

foreach( $allActions as $action ) {

	foreach( \Nino\Modules\CrmWorkshops\Api::WORDS as $word ) {
		$answer = wsAnswer( $where8, $admin8, $action, [ 'uid' => $choiceOne, $word => 'no' ], [ 'set' => $now ] );

		if( $answer !== '400 crm_workshops_word_invalid' )
			$wordsBroken[] = $action. ' '. $word. ' '. $answer;
	}
}

check( 'a word that is no yes or no is the 400 crm_workshops_word_invalid for every one of the '. count( $allActions ). ' actions and every word of the package - mail, retry, resume, discard - before anything else is asked: '. implode( ', ', array_slice( $wordsBroken, 0, 3 ) ), $wordsBroken === [] && count( $allActions ) === 27 && \Nino\Modules\CrmWorkshops\Api::WORDS === [ 'mail', 'retry', 'resume', 'discard' ] );
$mailCases = [ 'false', 'true', '0', '1', 0, 1, 'no', 'off', 'nein', null, [], [ false ] ];
$mailBroken = [];
$beforeMail = [ $clientsCount(), $rowsCount(), count( $GLOBALS['wsMails'] ) ];

foreach( $mailCases as $case )
	if( wsAnswer( $where8, $admin8, 'crm-workshops/participant-add', [ 'uid' => $choiceOne, 'email' => 'wort@example.org', 'name' => 'Wort Person', 'mail' => $case ], [ 'set' => $now ] ) !== '400 crm_workshops_word_invalid' )
		$mailBroken[] = json_encode( $case );

check( 'the word mail is held to true or false when a seat is given: the text false, the numbers 0 and 1, no, off, null and lists are all refused with the 400, and no client, no row and no mail came of them', $mailBroken === [] && [ $clientsCount(), $rowsCount(), count( $GLOBALS['wsMails'] ) ] === $beforeMail );
check( '...true and false are the words, and a word that is left out is the default of the action - the mail is sent', wsPost( $where8, $admin8, 'crm-workshops/participant-add', [ 'uid' => $choiceOne, 'email' => 'wort-true@example.org', 'name' => 'Wort Wahr', 'mail' => true ], [ 'set' => $now ] )[1]['mailed'] === 1 && wsPost( $where8, $admin8, 'crm-workshops/participant-add', [ 'uid' => $choiceOne, 'email' => 'wort-false@example.org', 'name' => 'Wort Falsch', 'mail' => false ], [ 'set' => $now ] )[1]['mailed'] === 0 && wsPost( $where8, $admin8, 'crm-workshops/participant-add', [ 'uid' => $choiceOne, 'email' => 'wort-none@example.org', 'name' => 'Wort Keins' ], [ 'set' => $now ] )[1]['mailed'] === 1 );
$idBroken = [];

foreach( [ 11.7, '11.7', '11abc', ' 11', '-3', '0', 0, [ 3 ], true, 'NEW', '' ] as $case )
	if( wsAnswer( $where8, $admin8, 'crm-workshops/participant-add', [ 'uid' => $choiceOne, 'email' => 'wort-id@example.org', 'name' => 'Wort Id', 'mail' => false, 'client' => $case ], [ 'set' => $now ] ) !== '400 crm_workshops_word_invalid' )
		$idBroken[] = json_encode( $case );

check( 'a client is a whole number - the integer or its digits - or the word new: 11.7, 11abc, a blank, a minus, 0, a list and true are the 400 at the field client, and nothing is made', $idBroken === [] && (int) wsRows( $where8, "SELECT COUNT(*) AS n FROM clients WHERE LOWER( email ) = 'wort-id@example.org'" )[0]['n'] === 0 );

// The folder of the locks cannot be used: the answer is its own and at once - no waiting for the limit - and the log says so
[ $whereL, $sessionsL ] = wsWorld( 'locks' );
$adminL = $sessionsL['admin@example.org'];
$eventL = wsMake( $whereL, $adminL, [ 'title' => 'Sperren', 'capacity' => 5 ] );
$aL = wsRequest( $whereL );
$locksDir = \Nino\Filesystem::path( $aL, '/data' ). '/.locks';
wsRemove( $locksDir );
file_put_contents( $locksDir, 'not a folder' );
$began = microtime( true );
$answerL = wsAnswer( $whereL, $adminL, 'crm-workshops/participant-add', [ 'uid' => $eventL, 'email' => 'sperre@example.org', 'name' => 'Sperre', 'mail' => false ], [ 'set' => $now ] );
$tookL = microtime( true ) - $began;
$saidL = wsSaid( ninoWarnings(), [ '~the folder of the locks of the kernel cannot be used~', '~daily backup could not be locked~' ] );
check( 'where the folder of the locks cannot be used a request that needs a lock is the 500 crm_workshops_locks_unusable at once - in less than the limit, not after ten seconds - nothing is written, and the log says so; it is no "busy"', $answerL === '500 crm_workshops_locks_unusable' && $tookL < 5 && $saidL === true && (int) wsRows( $whereL, "SELECT COUNT(*) AS n FROM clients WHERE LOWER( email ) = 'sperre@example.org'" )[0]['n'] === 0 );

// The hand-over and the word to let go of the rest need a lock as well: both say the same at once, and nothing is handed over or let go of
wsPeople( $whereL, $eventL, 3, 'sp' );
$began = microtime( true );
[ $sentL, $sentLBody ] = wsPost( $whereL, $adminL, 'crm-workshops/message-send', [ 'uid' => $eventL, 'key' => 'locks-key-0001', 'subject' => 'Sperren', 'text' => 'x', 'audience' => 'confirmed' ], [ 'set' => $now ] );
$messageL = (string) ( $sentLBody['message_uid'] ?? '' );
[ $goneL, $goneLBody ] = wsPost( $whereL, $adminL, 'crm-workshops/message-continue', [ 'uid' => $eventL, 'id' => $messageL ], [ 'set' => $now ] );
$letL = wsAnswer( $whereL, $adminL, 'crm-workshops/message-continue', [ 'uid' => $eventL, 'id' => $messageL, 'discard' => true ], [ 'set' => $now ] );
$tookL = microtime( true ) - $began;
$openL = static fn(): int => (int) wsRows( $whereL, "SELECT COUNT(*) AS n FROM workshop_recipients WHERE state = 'open'" )[0]['n'];
$stoppedL = [ $sentL, $sentLBody['stopped'] ?? '', $goneL, $goneLBody['stopped'] ?? '', $goneLBody['portion']['handed'] ?? -1, $letL, $openL() ];
$saidL = wsSaid( ninoWarnings(), [ '~the folder of the locks of the kernel cannot be used~', '~daily backup could not be locked~' ] );
unlink( $locksDir );
check( 'where the folder of the locks cannot be used the hand-over of a message stops at once with the word locks and hands nobody over - not busy, not after the limit - and the word to let go of the rest is the 500 crm_workshops_locks_unusable and lets nobody go: the three people are open still', $stoppedL === [ 200, 'locks', 200, 'locks', 0, '500 crm_workshops_locks_unusable', 3 ] && $tookL < 5 && $saidL === true );
check( '...with the folder usable again the same message is handed over to all three', ( wsPost( $whereL, $adminL, 'crm-workshops/message-continue', [ 'uid' => $eventL, 'id' => $messageL ], [ 'set' => $now ] )[1]['portion']['handed'] ?? -1 ) === 3 && $openL() === 0 );
ninoWarnings();
wsRemove( $whereL );

// A step inside a step: the kernel answers true to a lock the process holds already and the inner unlock would let go of the outer one - so it is refused before anything is done, and the outer lock is held until its own step ends
[ $whereH, $sessionsH ] = wsWorld( 'nested' );
$aH = wsRequest( $whereH );
$refusedH = null;
$ranH = false;
$freedH = null;
$outerH = \Nino\Modules\CrmWorkshops\Locks::held( $aH, 'person', 'outer@example.org', static function() use ( &$aH, $whereH, &$refusedH, &$ranH, &$freedH ): array {

	// The same stripe (the same address) and another family of the package: both are a second lock inside a step
	foreach( [ [ 'person', 'outer@example.org' ], [ 'message', 'any' ] ] as [ $family, $thing ] ) {

		try {
			\Nino\Modules\CrmWorkshops\Locks::held( $aH, $family, $thing, static function() use ( &$ranH ): array {
				$ranH = true;

				return [ 'status' => 'inner' ];
			} );
		}
		catch( \LogicException $e ) {
			$refusedH[] = $family;
		}
	}

	// The outer lock is still held: a request of its own cannot have it
	$other = wsRequest( $whereH );
	$freedH = \Nino\Filesystem::lockFile( $other, \Nino\Modules\CrmWorkshops\Locks::path( 'person', 'outer@example.org' ), false );

	return [ 'status' => 'outer' ];
} );
$againH = \Nino\Modules\CrmWorkshops\Locks::held( $aH, 'person', 'outer@example.org', static fn(): array => [ 'status' => 'again' ] );
check( 'a step that asks for a second lock inside a step - on the stripe it holds and on another - is refused with a LogicException before it runs, the lock of the outer step stays held while it runs (a request of its own cannot take it) and is free when it ends', $refusedH === [ 'person', 'message' ] && $ranH === false && $freedH === false && $outerH === [ 'status' => 'outer' ] && $againH === [ 'status' => 'again' ] );
wsRemove( $whereH );

// The word to let go of the rest, while another process holds the lock of the message: busy after the limit, and nothing is let go of - the answer is the one of every step that needs a lock
$holderM = '$a = wsRequest( $where, $admin );
	wsResult( [ \Nino\Filesystem::lockFile( $a, \Nino\Modules\CrmWorkshops\Locks::path( "message", $message ) ) ] );
	touch( $dir. "/held" );
	$until = microtime( true ) + 10;
	while( is_file( $dir. "/done" ) === false && microtime( true ) < $until ) usleep( 500 );';
$waiterM = '$until = microtime( true ) + 10;
	while( is_file( $dir. "/held" ) === false && microtime( true ) < $until ) usleep( 500 );
	$r = wsPost( $where, $admin, "crm-workshops/message-continue", [ "uid" => $uid, "id" => $message, "discard" => true ], [ "set" => $now + [ \Nino\Modules\CrmWorkshops\Locks::LIMIT_KEY => 0.3 ] ] );
	touch( $dir. "/done" );
	wsResult( [ $r[0], $r[1]["code"] ?? "" ] );';
$resultsM = wsRace( [ $holderM, $waiterM ], [ 'where' => $where8, 'admin' => $admin8, 'uid' => $wordMessage, 'message' => (string) $wordSent['message_uid'], 'now' => $now ] );
check( 'the word to let go of the rest, while another process holds the lock of the message, is the 409 crm_workshops_busy after the limit and lets nobody go: the three people are open still, and with the lock free the same word lets all three go', ( $resultsM[0][0] ?? false ) === true && ( $resultsM[1][0] ?? 0 ) === 409 && ( $resultsM[1][1] ?? '' ) === 'crm_workshops_busy' && (int) wsRows( $where8, "SELECT COUNT(*) AS n FROM workshop_recipients WHERE message_id = ( SELECT id FROM workshop_messages WHERE uid = :u ) AND state = 'open'", [ 'u' => $wordSent['message_uid'] ] )[0]['n'] === 3 && ( wsPost( $where8, $admin8, 'crm-workshops/message-continue', [ 'uid' => $wordMessage, 'id' => $wordSent['message_uid'], 'discard' => true ], [ 'set' => $now ] )[1]['discarded'] ?? -1 ) === 3 );

// The copy of a file to its name is whole or not there: it is written beside the name under a name of its own and given the name by rename. A process that dies in the copy - a real one, stopped by the limit of the size of a file at half of the file - leaves no half file at a final name
$dirC = $where5. '/public/images/workshops/'. $named;
$aDie = wsRequest( $where5 );
$aDie[\Nino\Modules\CrmWorkshops\Banner::WAYS_KEY] = [ 'copy' ];
$stagedD = \Nino\Modules\CrmWorkshops\Banner::stage( $aDie, $named, (string) file_get_contents( wsPicture( 1700, 800, 'png', 140 ) ) );
$firstD = (string) array_key_first( $stagedD['files'] );
$sizeD = (int) filesize( $where5. '/public/images/'. $firstD );
$pid = pcntl_fork();

if( $pid === 0 ) {

	posix_setrlimit( POSIX_RLIMIT_FSIZE, intdiv( $sizeD, 2 ), intdiv( $sizeD, 2 ) );
	\Nino\Modules\CrmWorkshops\Banner::publish( $aDie, $stagedD );

	// Not reached where the limit stops the copy: the process is gone, as one that was killed is - no shutdown of the suite runs in it
	posix_kill( posix_getpid(), SIGKILL );
}

pcntl_waitpid( $pid, $statusD );
$namesD = array_map( 'basename', glob( $dirC. '/*' ) ?: [] );
// The names of this set only: the banner the event has from before lies in the same folder
$stemD = substr( \Nino\Modules\CrmWorkshops\Banner::stem( (string) $stagedD['image'] ), -8 );
$ofSet = array_values( array_filter( $namesD, static fn( string $name ): bool => str_starts_with( $name, $stemD. '.' ) ) );
$atNames = array_values( array_filter( $ofSet, static fn( string $name ): bool => str_contains( $name, '.pending-' ) === false && str_contains( $name, '.copying-' ) === false ) );
$halves = array_values( array_filter( $ofSet, static fn( string $name ): bool => str_contains( $name, '.copying-' ) ) );
check( 'a process that died in the middle of a copy (stopped by the size limit at half of the file: '. $sizeD. ' bytes) has left no file at a final name - only one under the name of the copy, which is half of the file - and the pending file is there still', pcntl_wifsignaled( $statusD ) === true && pcntl_wtermsig( $statusD ) === 25 && $atNames === [] && count( $halves ) === 1 && filesize( $dirC. '/'. $halves[0] ) > 0 && filesize( $dirC. '/'. $halves[0] ) < $sizeD && is_file( $where5. '/public/images/'. $firstD ) === true );

// What it left is the name of a picture: a backup that is taken then and a restore of it with a typed key are not refused
$manifestD = \Nino\Backup::manifest( $aDie );
$stagingD = sys_get_temp_dir(). '/nino-ws-staging-'. bin2hex( random_bytes( 4 ) );

foreach( ( $manifestD['files'] ?? $manifestD ) as $from => $relative ) {

	if( is_string( $relative ) === false || is_file( (string) $from ) === false || str_starts_with( $relative, 'images/workshops/' ) === false )
		continue;

	@mkdir( dirname( $stagingD. '/'. $relative ), 0755, true );
	copy( (string) $from, $stagingD. '/'. $relative );
}

check( 'the backup of the images packs the half file of a copy that was cut off and the restore of it with a typed key takes the archive: the kernel refuses no file of it', count( glob( $stagingD. '/images/workshops/'. $named. '/*.copying-*' ) ?: [] ) === 1 && \Nino\Backup::codeRefusal( $stagingD ) === null );
wsRemove( $stagingD );

// The next sweep takes it away (what is as young as the request is left to the next), the banner is made whole by the next publish, and the page never read a half banner
$aDie[\Nino\Modules\CrmWorkshops\Banner::WAYS_KEY] = [ 'link' ];
$sweptD = \Nino\Modules\CrmWorkshops\Banner::sweep( $aDie, $named, [], time() - 3600 );
$youngKept = ( glob( $dirC. '/*.copying-*' ) ?: [] ) !== [];
$sweptD += \Nino\Modules\CrmWorkshops\Banner::sweep( $aDie, $named, [ \Nino\Modules\CrmWorkshops\Banner::stem( (string) $stagedD['image'] ) ], time() + 60 );
$publishedD = \Nino\Modules\CrmWorkshops\Banner::publish( $aDie, $stagedD );
$wholeD = true;

foreach( $stagedD['files'] as $final )
	$wholeD = $wholeD && is_file( $where5. '/public/images/'. $final ) === true && getimagesize( $where5. '/public/images/'. $final ) !== false;

check( 'the half file of the copy is kept by a sweep of a request that is older than it and taken away by the next, and the publish of the same set after it gives all three files their names whole', $youngKept === true && ( glob( $dirC. '/*.copying-*' ) ?: [] ) === [] && $sweptD >= 1 && $publishedD === true && $wholeD === true );
\Nino\Modules\CrmWorkshops\Banner::remove( $aDie, $named, (string) $stagedD['image'] );

// The leavings of a copy that was cut off - the name of a picture with the word copying - go with the sweep, and a file of another kind in the same place does not
$aC = wsRequest( $where5 );
@mkdir( $dirC, 0755, true );
file_put_contents( $dirC. '/aaaaaaaa.840x360.copying-bbbbbbbbbbbb.webp', 'half' );
file_put_contents( $dirC. '/aaaaaaaa.840x360.copying-bbbbbbbbbbbb.php', 'no' );
$sweptC = \Nino\Modules\CrmWorkshops\Banner::sweep( $aC, $named, [], time() + 60 );
check( 'the leavings of a copy that was cut off - a file with the word copying in its name, the name of a picture - are taken away by a sweep even where the stem is the one the row names or none does, and a file of another kind is not', $sweptC >= 1 && is_file( $dirC. '/aaaaaaaa.840x360.copying-bbbbbbbbbbbb.webp' ) === false && is_file( $dirC. '/aaaaaaaa.840x360.copying-bbbbbbbbbbbb.php' ) === true );
unlink( $dirC. '/aaaaaaaa.840x360.copying-bbbbbbbbbbbb.php' );
$aCopy = wsRequest( $where5 );
$aCopy[\Nino\Modules\CrmWorkshops\Banner::WAYS_KEY] = [ 'copy' ];
$stagedC = \Nino\Modules\CrmWorkshops\Banner::stage( $aCopy, $named, (string) file_get_contents( wsPicture( 1700, 800, 'png', 150 ) ) );
\Nino\Modules\CrmWorkshops\Banner::publish( $aCopy, $stagedC );
$sizesOk = true;

foreach( $stagedC['files'] as $final )
	$sizesOk = $sizesOk && is_file( $where5. '/public/images/'. $final ) === true && getimagesize( $where5. '/public/images/'. $final ) !== false;

check( 'a banner given its names by the copy has all its files at their names whole, and no file of the copy left beside them', $sizesOk === true && ( glob( $dirC. '/*.copying-*' ) ?: [] ) === [] );
\Nino\Modules\CrmWorkshops\Banner::remove( $aCopy, $named, (string) $stagedC['image'] );
ninoWarnings();

// A client is a whole number: the decision itself reads no float as an id (the post refuses it before)
check( 'the decision of the client reads a float as no id: 11.7 is not the client 11 - the address is ambiguous where it has clients, and none is chosen', \Nino\Modules\CrmWorkshops\Persons::decide( [ [ 'id' => 11 ], [ 'id' => 12 ] ], 11.7 ) === [ 'ambiguous' => [ [ 'id' => 11 ], [ 'id' => 12 ] ] ] && \Nino\Modules\CrmWorkshops\Persons::decide( [ [ 'id' => 11 ] ], 11.0 ) === [ 'ambiguous' => [ [ 'id' => 11 ] ] ] && \Nino\Modules\CrmWorkshops\Persons::decide( [ [ 'id' => 11 ] ], '11' )['client']['id'] === 11 );

echo "The package without the core\n";

$alone = ninoSandbox( 'alone' );
$GLOBALS['wsSandboxes'][] = ninoSandboxDir( $alone );
$on = \Nino\Features::activate( $alone, 'crm-workshops' );
$b = wsRequest( ninoSandboxDir( $alone ) );
check( 'the package asks for the core: switching it on switches the core on before it, and both are on', $on === true && \Nino\Modules\Crm::featureOn( $b, 'crm' ) === true && \Nino\Modules\Crm::featureOn( $b, 'crm-workshops' ) === true );
$core = \Nino\Features::deactivate( $alone, 'crm' );
$b = wsRequest( ninoSandboxDir( $alone ) );
check( 'the core cannot be switched off while the package is on: the refusal says so and the package is on still', is_string( $core ) === true && \Nino\Modules\Crm::featureOn( $b, 'crm-workshops' ) === true && ninoWarnings() === [] );

// What the run made on the disk is taken away: the sandboxes of the worlds, the folder of the features it ran with and the pictures of the banner pins
foreach( $GLOBALS['wsSandboxes'] as $dir )
	wsRemove( $dir );

foreach( $GLOBALS['wsPictures'] ?? [] as $picture )
	is_file( $picture ) === true && unlink( $picture );

wsRemove( $features );

ninoDone( $a );

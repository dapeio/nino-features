<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-portal-greeting-division-smoke.php		The division of a sentence of the greeting, over real requests: the sentences a client is greeted with for its division (those for every division and those of its own, never those of another;
 *																			a client with none only those for every division; a key that no division has any more fits only a client with exactly that key; a value that is no text is never drawn), the page that shows
 *																			neither the key nor the title of the division, the rule for the value at the door of the type (the Elements panel writes through \Nino\Elements::save(): an unknown division is refused and
 *																			nothing is written, a known one and the empty text are taken, a key the sentence has stored already stays valid while the write does not change it), the hold of a division by the sentences that
 *																			name it (409 crm_division_used at the endpoint of the CRM, one hold of the package, fail closed where the type cannot be read) and a project whose type has no such field or that has no division.
 *																			The keys of the divisions in this test are invented: the package knows none.
 *
 *	Usage: php features/CrmPortal/tests/crm-portal-greeting-division-smoke.php
 *	       NINO_ROOT=../nino php features/CrmPortal/tests/crm-portal-greeting-division-smoke.php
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
function ptCopy( string $from, string $to ): void {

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
function ptRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it, with the session of whoever is signed in
 *
 *	@param		string		$sandbox							The directory of the project
 *	@param		array|null	$session						What the session holds; null for a visitor
 *	@param		array 		$set									What the request has before the modules are initialised
 *
 *	@return 	array
 */
function ptRequest( string $sandbox, ?array $session = null, array $set = [] ): array {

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
	$appData																	= $set + ( $GLOBALS['ptSet'] ?? [] ) + $appData;

	// The modules of the kernel that draw a page are on, after the ones the features brought
	foreach( (array) ( $GLOBALS['ptModules'] ?? [] ) as $module )
		if( in_array( $module, $appData['/nino/modules'], true ) === false )
			$appData['/nino/modules'][] = $module;

	\Nino\Html::init( $appData );
	\Nino\Html::addFills( $appData, [ '[[/project/website/general/url]]' => 'example.org', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'Example Studio', '[[/module/localepicker/menu/title]]' => 'Language' ], '*' );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ): void {

		// A mail the suite holds back - in this process ($GLOBALS['ptHold']) or in a process it started (PT_HOLD_MAIL) - is refused by the transport and waits in the outbox for its next attempt; the addresses of $GLOBALS['ptLet'] are taken
		if( ( ( $GLOBALS['ptHold'] ?? false ) === true || getenv( 'PT_HOLD_MAIL' ) === '1' ) && in_array( $mail['to'], (array) ( $GLOBALS['ptLet'] ?? [] ), true ) === false ) {
			$mail['sent'] = false;

			return;
		}

		$GLOBALS['ptMails'][] = $mail;
		$mail['sent'] = true;
	} );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );

	return $appData;
}

const PT_ACCOUNTS = [
	'admin@example.org'		=> [ 'admin password', [ '/*' ] ],
	'crm@example.org'			=> [ 'crm password', [ '/_admin/crm/manage' ] ],
	'plain@example.org'		=> [ 'plain password', [] ],
	'members@example.org'	=> [ 'members password', [ '/_admin/crm/manage', '/_admin/members/manage' ] ],
];

/**
 *	A project with Basis, the core, Members and the package switched on, the accounts of the workbench of the suite and the routes of the four pages the portal names
 *
 *	@param		string		$name
 *	@param		array 		$only					The features to switch on, in order
 *	@param		bool			$pages				Whether the project has the routes of the pages
 *
 *	@return 	array											[ the directory of the project, the sessions of the accounts of the workbench by their address ]
 */
function ptWorld( string $name, array $only = [ 'basis', 'crm', 'members', 'crm-portal' ] ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['ptSandboxes'][] = ninoSandboxDir( $project );

	foreach( $only as $key )
		\Nino\Features::activate( $project, $key );

	$where = ninoSandboxDir( $project );

	$a = ptRequest( $where );
	$sessions = [];

	foreach( PT_ACCOUNTS as $mail => [ $password, $perms ] )
		\Nino\Auth::insertUser( $a, $mail, $password, $perms );

	foreach( PT_ACCOUNTS as $mail => [ $password ] ) {
		$b = ptRequest( $where );
		\Nino\Auth::loginUser( $b, $mail, $password );
		$sessions[$mail] = $_SESSION;
	}

	// The workbench opened by its owner, as a site has it: the guard of the workbench writes the base texts of the kernel ([[/project/mail/address/envelope]] and the rest) once, on its first guarded request
	$b = ptRequest( $where, $sessions['admin@example.org'] );
	$request = ninoVisit( $b, '/_admin/', 'GET' );
	\Nino\Admin\Admin::guard( $b, $request ) === true || exit( "the suite cannot open the workbench of the world ". $name. "\n" );

	check( 'the world of the suite, '. $name. ', starts with no warning or notice of PHP', ninoWarnings() === [] );

	return [ $where, $sessions ];
}

/**
 *	One request of the site, the way the server hands it over: the route, the callbacks of the response - the gate of Members, the gate of the portal, the guard of the token among them -, and the work the outbox leaves for after
 *	the answer. The session of whoever is there goes in, and what the request leaves in it comes out
 *
 *	@param		string		$where
 *	@param		array|null	&$session			Whoever is signed in; changed by the request
 *	@param		string		$uri
 *	@param		string		$method
 *	@param		array 		$post					What the form posts; the token of the session is added unless it holds '_csrf'
 *	@param		array 		$o						set (what the request has before its modules start), host (the Host header), header (more headers), hook (a function the request is given once its modules have started), token (false: none is posted)
 *
 *	@return 	array											[ status, headers, body, the app data of the request ]
 */
function ptServe( string $where, ?array &$session, string $uri, string $method = 'GET', array $post = [], array $o = [] ): array {

	$a = ptRequest( $where, $session, (array) ( $o['set'] ?? [] ) );

	if( isset( $o['hook'] ) === true )
		$o['hook']( $a );

	$_POST = $post + ( $method === 'POST' && ( $o['token'] ?? true ) !== false ? [ '_csrf' => \Nino\Csrf::getToken( $a ) ] : [] );
	$_SERVER['REMOTE_ADDR'] = (string) ( $o['ip'] ?? '127.0.0.1' );
	$_SERVER['REQUEST_METHOD'] = $method;
	$server = [ 'REMOTE_ADDR' => (string) ( $o['ip'] ?? '127.0.0.1' ), 'HTTP_USER_AGENT' => (string) ( $o['agent'] ?? 'Smoke/1.0 (Test)' ) ];

	if( isset( $o['host'] ) === true )
		$server['HTTP_HOST'] = $o['host'];

	$request = ninoVisit( $a, $uri, $method, $server );

	foreach( (array) ( $o['header'] ?? [] ) as $name => $value )
		$request['/nino/http/request']['header'][$name] = $value;

	if( isset( $o['host'] ) === true )
		$request['/nino/http/request']['header']['Host'] = $o['host'];

	try {
		// The fills the kernel puts in before the response (the public path, the favicon), and after it (the uri and the language of the request)
		if( ( $o['draw'] ?? false ) === true )
			\Nino\Html::addFills( $a, \Nino\Html::bootFills( $a ), '*' );

		\Nino\Http::response( $a, $request );

		// The page the visitor reads: what the route answered, drawn the way the kernel draws a body before it goes out (the route of a form has none to draw)
		if( ( $o['draw'] ?? false ) === true ) {
			\Nino\Locales::response( $a, $request );
			\Nino\Html::addFills( $a, \Nino\Html::requestFills( $request, '' ), '*' );
			\Nino\Html::response( $a, $request );
		}
	}
	catch( \Throwable $e ) {
		$request['/nino/http/response']['statusCode'] = 599;
		$request['/nino/http/response']['body'] = 'thrown '. get_class( $e ). ': '. $e->getMessage();
	}

	// What \Nino\Http::output() does with the answer before it goes: the callbacks of the output - the headers a host adds, the Location it turns back - on a request that asks for them
	if( ( $o['output'] ?? false ) === true )
		\Nino\Callbacks::doCallbacks( $a, '/nino/http/output', $request );

	// What \Nino\Http::output() does once the answer is finished: the work the answer left, with the clock of the request
	try {
		foreach( \Nino\Http::prepareAfter( $a, $request ) as $work )
			$work();
	}
	catch( \Throwable $e ) {
		echo 'FAIL  - the work after the answer threw '. get_class( $e ). ': '. $e->getMessage(). "\n";
	}

	$_POST = [];
	$session = $_SESSION;

	return [ (int) $request['/nino/http/response']['statusCode'], (array) ( $request['/nino/http/response']['header'] ?? [] ), $request['/nino/http/response']['body'] ?? null, $a ];
}

/**
 *	A question to the project, asked inside a request of its own: the callable is given the app data and its answer comes back. The connection to the database is let go of after it
 *
 *	@param		string		$where
 *	@param		callable	$ask
 *	@param		array|null	$session
 *	@param		array 		$set
 *
 *	@return 	mixed
 */
function ptAsk( string $where, callable $ask, ?array $session = null, array $set = [] ): mixed {

	$a = ptRequest( $where, $session, $set );
	$answer = $ask( $a );
	\Nino\Modules\Crm\Db::close( $a );

	return $answer;
}

/**
 *	A new window for every cap that a mail of a client counts against: the cap of mails an hour of the address of the visitor, the sign-in counters of Members, the keys of the outbox - which a request of the same
 *	mail would meet ten minutes after it went out - and the states of the mails delivered
 *
 *	@param		string		$where
 *
 *	@return 	void
 */
function ptFresh( string $where ): void {

	ptAsk( $where, static function( array &$a ): void {

		ninoCounterSet( $a, 'ratelimit', [] );
		ninoCounterSet( $a, 'members-tries', [] );
		@unlink( \Nino\Filesystem::path( $a, \Nino\MailQueue::KEYS ) );
		@unlink( \Nino\Filesystem::path( $a, '/data/mail-states.php' ) );
		clearstatcache();
	} );
}

/**
 *	Make a client, as the endpoint does, and answer it
 *
 *	@param		string		$where
 *	@param		array 		$fields
 *
 *	@return 	array											The client as Clients::get() has it
 */

function ptClient( string $where, array $fields = [] ): array {

	return ptAsk( $where, static function( array &$a ) use ( $fields ): array {

		$made = \Nino\Modules\Crm\Clients::add( $a, $fields + [ 'company' => 'Ada Ltd' ] );

		return is_array( $made ) === true ? array_diff_key( $made, [ 'packages' => 1 ] ) : [];
	} );
}

/**
 *	An account of a client in Members, linked as the portal links it, and signed in the way a member does it: the link is asked for and shown, followed, and the button pressed
 *
 *	@param		string		$where
 *	@param		array 		$client				As Clients::get() has it
 *	@param		string		$email
 *	@param		string		$name
 *	@param		bool			$signIn				Whether the member signs in; the session is answered
 *
 *	@return 	array											[ the account as accountsDetailed() has it, the session of the member ]
 */
function ptMember( string $where, array $client, string $email, string $name = '', bool $signIn = true ): array {

	ptFresh( $where );

	$account = ptAsk( $where, static function( array &$a ) use ( $client, $email, $name ): array {

		$made = \Nino\Modules\CrmPortal\Accounts::invite( $a, $client + [ 'group' => \Nino\Modules\Crm\Clients::group( (string) $client['number'] ) ], $email, $name, false );

		return is_array( $made ) === true ? $made : [];
	} );

	$session = [];

	if( $signIn === false || ( $account['link'] ?? '' ) === '' )
		return [ $account['account'] ?? [], $session ];

	$token = (string) preg_replace( '~^.*\?t=~', '', (string) $account['link'] );
	ptServe( $where, $session, '/.members/login?t='. $token );
	ptServe( $where, $session, '/.members/confirm', 'POST', [ 'token' => $token ] );

	return [ $account['account'], $session ];
}

$features = sys_get_temp_dir(). '/nino-crm-portal-greeting-division-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static function() use ( $features ): void {
	ptRemove( $features );
} );

foreach( [ 'Basis', 'Crm', 'Members', 'CrmPortal' ] as $name )
	ptCopy( $catalogue. '/'. $name, $features. '/'. $name );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-portal-greeting-division-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

// The words of the surface of the package in the language of the project, as its text file ships them: the refusals and the hold are held against them
$surfaceWords = (array) require dirname( __DIR__ ). '/Surface/text/de_DE.php';

date_default_timezone_set( 'UTC' );

$GLOBALS['ptMails'] = [];

// The modules of the kernel that draw a page: the scaffold, the bundles, the token, the language picker
$GLOBALS['ptModules'] = [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Localepicker', '\\Nino\\Modules\\Navigation' ];

use Nino\Modules\Crm\Divisions;
use Nino\Modules\CrmPortal\Greeting;

const GX_FILE = '/elements/crm-greetings.php';

/**
 *	One owner request to the endpoint of the CRM, as the surface posts it: the session of the owner, a JSON body and the token of the session in the header
 *
 *	@return 	array											[ status, body ]
 */
function gxApi( string $where, array $owner, string $action, array $data ): array {

	return ptAsk( $where, static function( array &$a ) use ( $action, $data ): array {

		$server = [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => \Nino\Csrf::getToken( $a ) ];
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$request = ninoVisit( $a, '/crm/api', 'POST', $server );
		$request['/nino/http/request']['body'] = json_encode( [ 'action' => $action, 'data' => $data ] );
		$_POST = [];
		\Nino\Http::response( $a, $request );

		return [ (int) $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['body'] ?? null ];
	}, $owner );
}

/**
 *	The status and the code of an answer of the endpoint
 */
function gxCode( array $answer ): string {

	return $answer[0]. ' '. ( is_array( $answer[1] ) === true && is_string( $answer[1]['code'] ?? null ) === true ? $answer[1]['code'] : '-' );
}

/**
 *	The sentences of the greeting as the type file is written here: the type of the unit, with each sentence a name, the text in German and the fields of the sentence beside it; every sentence fits the hour of the suite (nine thirty, a Wednesday of March)
 */
function gxWrite( string $where, array $sentences, bool $field = true ): void {

	ptAsk( $where, static function( array &$a ) use ( $sentences, $field ): void {

		$type = include dirname( __DIR__ ). '/install/crm-greetings.php';
		$file = [ 'title' => $type['title'], 'model' => $type['model'], '*' => [], 'de_DE' => [] ];

		if( $field === false )
			unset( $file['model']['division'] );

		foreach( $sentences as $id => [ $text, $fields ] ) {

			$file['*'][$id] = [ 'daytime' => 'morning' ] + $fields;
			$file['de_DE'][$id] = [ 'text' => $text ];
		}

		\Nino\Filesystem::putFileContent( $a, GX_FILE, $file );
	} );
}

/**
 *	The text of the sentence of a page of the portal, as the person reads it; '' for none
 */
function gxSentence( array $answer ): string {

	return preg_match( '~<p class="crm-greeting__sentence"[^>]*>(.*?)</p>~', (string) $answer[2], $m ) === 1 ? html_entity_decode( $m[1] ) : '';
}

/**
 *	The sentences a client is greeted with over a number of pages, each page of a session of its own (the session keeps the sentence that came last, which is not drawn twice in a row)
 *
 *	@return 	array											the sentences that came, sorted, each once
 */
function gxSeen( string $where, array $session, int $pages = 60 ): array {

	$seen = [];

	for( $at = 0; $at < $pages; $at++ ) {

		$own = $session;
		$seen[gxSentence( ptServe( $where, $own, '/portal', 'GET', [], [ 'draw' => true ] ) )] = true;
	}

	$seen = array_keys( $seen );
	sort( $seen );

	return $seen;
}

echo "\nThe sentences a client is greeted with\n";

$GLOBALS['ptSet'] = [ './crm/portal/greeting/clock' => gmmktime( 9, 30, 0, 3, 4, 2026 ) ];
[ $w, $sessions ] = ptWorld( 'greeting-division', [ 'basis', 'crm', 'members', 'crm-portal' ] );
$owner = $sessions['admin@example.org'];
ptAsk( $w, static fn( array &$a ): mixed => \Nino\Features::saveSettings( $a, 'members', [ 'paths' => [ '/portal' ], 'start' => '/portal' ] ) );

// Two divisions with invented keys, made as the screen of the values makes them
$made = [];

foreach( [ 'alpha' => 10, 'beta' => 20 ] as $key => $order )
	$made[$key] = gxCode( gxApi( $w, $owner, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => $key, 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Qz Sparte '. ucfirst( $key ), 'order' => $order ] ] ) );

check( 'two divisions are made', array_values( $made ) === [ '200 -', '200 -' ] );

$model = (array) ptAsk( $w, static fn( array &$a ): array => \Nino\Elements::getElementModel( $a, Greeting::TYPE ) );

check( 'the type of the sentences has the field division: a text with no choice of its own and a label in both languages - the sentences themselves carry none of it', ( $model['division']['type'] ?? '' ) === 'string' && isset( $model['division']['options'] ) === false
	&& ( $model['division']['label']['en_US'] ?? '' ) !== '' && ( $model['division']['label']['de_DE'] ?? '' ) !== '' && array_filter( (array) ( include dirname( __DIR__ ). '/install/elements/crm-greetings.php' )['*'], static fn( array $fields ): bool => array_key_exists( 'division', $fields ) === true ) === [] );

$ann = ptClient( $w, [ 'company' => 'Ann Ltd', 'name' => 'Ann', 'street' => 'Main 1', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE', 'email' => 'billing-ann@client.example', 'division' => 'alpha' ] );
$ben = ptClient( $w, [ 'company' => 'Ben Ltd', 'name' => 'Ben', 'street' => 'Main 2', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE', 'email' => 'billing-ben@client.example', 'division' => 'beta' ] );
$cleo = ptClient( $w, [ 'company' => 'Cleo Ltd', 'name' => 'Cleo', 'street' => 'Main 3', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE', 'email' => 'billing-cleo@client.example' ] );
$dora = ptClient( $w, [ 'company' => 'Dora Ltd', 'name' => 'Dora', 'street' => 'Main 4', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE', 'email' => 'billing-dora@client.example', 'division' => 'alpha' ] );

check( 'the clients have the divisions the suite gave them', ( $ann['division'] ?? '#' ) === 'alpha' && ( $ben['division'] ?? '#' ) === 'beta' && ( $cleo['division'] ?? '#' ) === '' );

[ , $annSes ] = ptMember( $w, $ann, 'ann@client.example', 'Ann' );
[ , $benSes ] = ptMember( $w, $ben, 'ben@client.example', 'Ben' );
[ , $cleoSes ] = ptMember( $w, $cleo, 'cleo@client.example', 'Cleo' );

// A client whose division is gone from the type of the divisions: the key stays on its row
ptAsk( $w, static fn( array &$a ): mixed => \Nino\Modules\Crm\Db::exec( $a, 'UPDATE clients SET division = :division WHERE id = :id', [ 'division' => 'gone', 'id' => $dora['id'] ] ) );
[ , $doraSes ] = ptMember( $w, $dora, 'dora@client.example', 'Dora' );

gxWrite( $w, [
	'for-all'		=> [ 'Satz fuer alle', [] ],
	'empty'			=> [ 'Satz mit leerem Feld', [ 'division' => '' ] ],
	'null'			=> [ 'Satz mit Null', [ 'division' => null ] ],
	'a'					=> [ 'Satz nur fuer A', [ 'division' => 'alpha' ] ],
	'b'					=> [ 'Satz nur fuer B', [ 'division' => 'beta' ] ],
	'orphan'		=> [ 'Satz einer verlorenen Sparte', [ 'division' => 'gone' ] ],
	'number'		=> [ 'Satz mit Zahl', [ 'division' => 5 ] ],
	'list'			=> [ 'Satz mit Liste', [ 'division' => [ 'alpha' ] ] ],
	'flag'			=> [ 'Satz mit Wahrheit', [ 'division' => false ] ],
	'case'			=> [ 'Satz mit anderer Schreibweise', [ 'division' => 'Alpha' ] ],
] );

$forAll = [ 'Satz fuer alle', 'Satz mit Null', 'Satz mit leerem Feld' ];
sort( $forAll );
$annSeen = gxSeen( $w, $annSes );
$benSeen = gxSeen( $w, $benSes );
$cleoSeen = gxSeen( $w, $cleoSes );
$doraSeen = gxSeen( $w, $doraSes );

$with = static function( string ...$more ) use ( $forAll ): array {

	$all = array_merge( $more, $forAll );
	sort( $all );

	return $all;
};

check( 'a client of a division is greeted with the sentences for every division and those of exactly its division, over many pages - never those of another division, never one of another spelling', $annSeen === $with( 'Satz nur fuer A' ) );
check( '...the same for the other division', $benSeen === $with( 'Satz nur fuer B' ) );
check( 'a client with no division is greeted with the sentences for every division only', $cleoSeen === $forAll );
check( 'a sentence of a key that no division has any more is drawn for a client with exactly that key and for no other; a value that is no text - a number, a list, false - is drawn for nobody', $doraSeen === $with( 'Satz einer verlorenen Sparte' )
	&& array_intersect( [ 'Satz mit Zahl', 'Satz mit Liste', 'Satz mit Wahrheit', 'Satz einer verlorenen Sparte' ], array_merge( $annSeen, $benSeen, $cleoSeen ) ) === [] );

// What the client reads: neither the key nor the title of the division, anywhere on the page
$own = $annSes;
$page = ptServe( $w, $own, '/portal', 'GET', [], [ 'draw' => true ] );
$own = $annSes;
$project = ptServe( $w, $own, '/portal/projekte', 'GET', [], [ 'draw' => true ] );
$others = '';

foreach( [ $page, $project ] as $answer )
	$others .= (string) $answer[2];

check( 'the page of the portal of a client of a division shows neither the key nor the title of the division, in no attribute and no text - on the start page and on the page of the projects', $page[0] === 200 && str_contains( (string) $page[2], 'crm-greeting__sentence' ) && stripos( $others, 'alpha' ) === false && stripos( $others, 'Qz Sparte' ) === false && stripos( $others, 'division' ) === false && stripos( $others, 'sparte' ) === false );

echo "\nA project without the field, and without divisions\n";

// The type as a project has it that took it before the field: the sentences carry none, the divisions of the clients are there
gxWrite( $w, [ 'one' => [ 'Satz eins', [] ], 'two' => [ 'Satz zwei', [] ] ], false );
$old = [ gxSeen( $w, $annSes, 40 ), gxSeen( $w, $cleoSes, 40 ), gxSeen( $w, $doraSes, 40 ) ];

check( 'a type with no field division greets a client of any division - and one with none - with every sentence, as before the field', $old === [ [ 'Satz eins', 'Satz zwei' ], [ 'Satz eins', 'Satz zwei' ], [ 'Satz eins', 'Satz zwei' ] ] );

// An instance with no division at all: the clients have none, the type of the divisions has no element
[ $w2, $sessions2 ] = ptWorld( 'greeting-division-none', [ 'basis', 'crm', 'members', 'crm-portal' ] );
ptAsk( $w2, static fn( array &$a ): mixed => \Nino\Features::saveSettings( $a, 'members', [ 'paths' => [ '/portal' ], 'start' => '/portal' ] ) );
$eve = ptClient( $w2, [ 'company' => 'Eve Ltd', 'name' => 'Eve', 'street' => 'Main 5', 'zip' => '10115', 'city' => 'Berlin', 'country' => 'DE', 'email' => 'billing-eve@client.example' ] );
[ , $eveSes ] = ptMember( $w2, $eve, 'eve@client.example', 'Eve' );
gxWrite( $w2, [ 'one' => [ 'Satz eins', [] ], 'two' => [ 'Satz zwei', [ 'division' => '' ] ] ] );

check( 'an instance with no division draws as before: every sentence, the empty division among them', gxSeen( $w2, $eveSes, 40 ) === [ 'Satz eins', 'Satz zwei' ] && Divisions::list( ptRequest( $w2 ) ) === [] );

echo "\nThe door of the type\n";

gxWrite( $w, [ 'plain' => [ 'Satz schlicht', [] ], 'stored' => [ 'Satz gespeichert', [ 'division' => 'gone' ] ] ] );

/**
 *	A sentence saved by the Elements directly, the way the Elements panel of the workbench writes, with no hook of the CRM before it
 */
function gxDirect( string $where, string $id, array $fields, bool $new = true ): array {

	return ptAsk( $where, static fn( array &$a ): array => \Nino\Elements::save( $a, 'crm-greetings', $id, 'de_DE', $fields + ( $new === true ? [ 'text' => 'Satz '. $id ] : [] ), [ 'new' => $new ] ) );
}

/**
 *	The division a sentence holds as the type file says it; '#' for a sentence that is not there
 */
function gxHeld( string $where, string $id ): string {

	return ptAsk( $where, static function( array &$a ) use ( $id ): string {

		$file = (array) \Nino\Filesystem::getFileContent( $a, GX_FILE, [] );

		return isset( $file['*'][$id] ) === true ? (string) json_encode( $file['*'][$id]['division'] ?? '' ) : '#';
	} );
}

$bad = gxDirect( $w, 'd-bad', [ 'division' => 'nope' ] );
check( 'a division that no division has is refused for a new sentence, nothing is stored, and the refusal is a sentence of the package that names the sentence', $bad['ok'] === false && gxHeld( $w, 'd-bad' ) === '#' && ( $bad['code'] ?? '' ) === 'elements_vetoed'
	&& (string) ( $bad['error'] ?? $bad['message'] ?? '' ) === str_replace( '%s', 'd-bad', (string) ( $surfaceWords['veto.greeting-division'] ?? '' ) ) && str_contains( (string) ( $surfaceWords['veto.greeting-division'] ?? '' ), '%s' ) );
check( 'a division that is there is taken for a new sentence, and the empty text is none', gxDirect( $w, 'd-a', [ 'division' => 'alpha' ] )['ok'] === true && gxHeld( $w, 'd-a' ) === '"alpha"' && gxDirect( $w, 'd-none', [ 'division' => '' ] )['ok'] === true && gxHeld( $w, 'd-none' ) === '""'
	&& gxDirect( $w, 'd-bare', [] )['ok'] === true && gxHeld( $w, 'd-bare' ) === '""' );
check( 'a stored division is changed to another that is there and to none; to one that is not there it is refused and stays', gxDirect( $w, 'd-a', [ 'division' => 'beta' ], false )['ok'] === true && gxHeld( $w, 'd-a' ) === '"beta"' && gxDirect( $w, 'd-a', [ 'division' => 'nope' ], false )['ok'] === false && gxHeld( $w, 'd-a' ) === '"beta"'
	&& gxDirect( $w, 'd-a', [ 'division' => '' ], false )['ok'] === true && gxHeld( $w, 'd-a' ) === '""' );
check( 'a value that is no text is refused as a division - a number, a list - and the sentence stays', gxDirect( $w, 'd-a', [ 'division' => 5 ], false )['ok'] === false && gxDirect( $w, 'd-a', [ 'division' => [ 'alpha' ] ], false )['ok'] === false && gxHeld( $w, 'd-a' ) === '""' );
check( 'the division of a sentence is checked by its exact key: the other spelling of a division that is there is refused', gxDirect( $w, 'd-case', [ 'division' => 'ALPHA' ] )['ok'] === false && gxHeld( $w, 'd-case' ) === '#' );
check( 'a key the sentence has stored already stays valid while the write does not change it - with a title only, with another field, and with the key it has', gxDirect( $w, 'stored', [ 'text' => 'Neuer Text' ], false )['ok'] === true && gxDirect( $w, 'stored', [ 'hidden' => true ], false )['ok'] === true
	&& gxDirect( $w, 'stored', [ 'division' => 'gone' ], false )['ok'] === true && gxHeld( $w, 'stored' ) === '"gone"' );
check( 'a key that is gone is no leave for a second sentence: while one sentence holds it, it is a key that is not there for another', gxDirect( $w, 'copy', [ 'division' => 'gone' ] )['ok'] === false && gxHeld( $w, 'copy' ) === '#' );
check( 'a key that is gone is not changed to another key that is gone, nor to one that is not there at all, and the sentence stays; it is changed to a division that is there', gxDirect( $w, 'stored', [ 'division' => 'other' ], false )['ok'] === false && gxHeld( $w, 'stored' ) === '"gone"'
	&& gxDirect( $w, 'stored', [ 'division' => 'alpha' ], false )['ok'] === true && gxHeld( $w, 'stored' ) === '"alpha"' );
check( 'a write of a sentence in the other language and of another sentence does not ask the division of the sentences it leaves: a sentence of an unknown key stored by hand does not stop them', ( static function() use ( $w ): bool {

	gxWrite( $w, [ 'plain' => [ 'Satz schlicht', [] ], 'lost' => [ 'Satz verloren', [ 'division' => 'gone' ] ] ] );

	return gxDirect( $w, 'plain', [ 'text' => 'Satz anders' ], false )['ok'] === true && gxDirect( $w, 'fresh', [ 'division' => 'alpha' ] )['ok'] === true && gxHeld( $w, 'lost' ) === '"gone"';
} )() );

echo "\nThe hold of a division\n";

gxWrite( $w, [ 'plain' => [ 'Satz schlicht', [] ], 'for-gamma' => [ 'Satz fuer G', [ 'division' => 'alpha' ] ], 'for-gamma-2' => [ 'Satz fuer G zwei', [ 'division' => 'alpha' ] ] ] );
ptAsk( $w, static function( array &$a ): void {

	// A division no client and no project names; the sentences of the suite name it
	\Nino\Elements::save( $a, 'crm-divisions', 'gamma', 'de_DE', [ 'title' => 'Qz Sparte Gamma', 'order' => 30 ], [ 'new' => true ] );
} );
gxDirect( $w, 'for-gamma', [ 'division' => 'gamma' ], false );
gxDirect( $w, 'for-gamma-2', [ 'division' => 'gamma' ], false );
$held = gxApi( $w, $owner, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'gamma', 'locale' => 'de_DE' ] );
$entry = ptAsk( $w, static function( array &$a ): array {

	Divisions::forget( $a );

	return array_values( array_filter( Divisions::holds( $a, 'gamma' ), static fn( array $hold ): bool => $hold['key'] === 'crm-portal' ) )[0] ?? [];
} );

check( 'a division that sentences name is not deleted at the endpoint: 409 crm_division_used', gxCode( $held ) === '409 crm_division_used' );
check( 'the hold of the package is one entry of its key with the count of the sentences and the words of the surface in both parts', ( $entry['count'] ?? 0 ) === 2 && ( $entry['names'] ?? '' ) === ( $surfaceWords['greeting.division-hold-names'] ?? '' ) && ( $entry['why'] ?? '' ) === ( $surfaceWords['greeting.division-hold-why'] ?? '' ) && trim( $entry['names'] ?? '' ) !== '' && trim( $entry['why'] ?? '' ) !== '' );
check( '...and by the Elements directly, as the panel deletes: the element is still there', ptAsk( $w, static fn( array &$a ): bool => \Nino\Elements::remove( $a, 'crm-divisions', 'gamma', [] )['ok'] === true ) === false
	&& ptAsk( $w, static fn( array &$a ): bool => Divisions::known( $a, 'gamma' ) ) === true );

gxDirect( $w, 'for-gamma', [ 'division' => '' ], false );
$once = gxCode( gxApi( $w, $owner, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'gamma', 'locale' => 'de_DE' ] ) );
gxDirect( $w, 'for-gamma-2', [ 'division' => '' ], false );

check( 'the hold counts the sentences that are left: one sentence still holds the division, and the division is deleted once the last lets go of it', $once === '409 crm_division_used' && gxCode( gxApi( $w, $owner, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'gamma', 'locale' => 'de_DE' ] ) ) === '200 -' );

// A type file that is no list holds every division (the core takes the listener that throws for one that did not answer)
ptAsk( $w, static fn( array &$a ): mixed => \Nino\Elements::save( $a, 'crm-divisions', 'delta', 'de_DE', [ 'title' => 'Qz Sparte Delta', 'order' => 40 ], [ 'new' => true ] ) );
$kept = (array) ptAsk( $w, static fn( array &$a ): mixed => \Nino\Filesystem::getFileContent( $a, GX_FILE, [] ) );
ptAsk( $w, static fn( array &$a ): mixed => \Nino\Filesystem::putFileContent( $a, GX_FILE, 5 ) );
$unread = gxCode( gxApi( $w, $owner, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'delta', 'locale' => 'de_DE' ] ) );
ptAsk( $w, static fn( array &$a ): mixed => \Nino\Filesystem::putFileContent( $a, GX_FILE, $kept ) );
ninoWarnings();

check( 'a type of the sentences that is no list holds every division (fail closed): the division is not deleted, and it is deleted once the type can be read', $unread === '409 crm_division_used' && gxCode( gxApi( $w, $owner, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'delta', 'locale' => 'de_DE' ] ) ) === '200 -' );

// No type: no sentence, no hold
ptAsk( $w, static fn( array &$a ): mixed => \Nino\Elements::save( $a, 'crm-divisions', 'omega', 'de_DE', [ 'title' => 'Qz Sparte Omega', 'order' => 50 ], [ 'new' => true ] ) );
ptAsk( $w, static function( array &$a ): void {

	@unlink( \Nino\Filesystem::path( $a, GX_FILE ) );
	clearstatcache();
} );

check( 'where the project has no type of sentences the division is not held by it, and the division is deleted', gxCode( gxApi( $w, $owner, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'omega', 'locale' => 'de_DE' ] ) ) === '200 -' );

// The key of a hold is exact: a key that begins with the key of another division is another key
gxWrite( $w, [ 'one' => [ 'Satz eins', [ 'division' => 'alpha' ] ], 'two' => [ 'Satz zwei', [ 'division' => 'alphabet' ] ], 'three' => [ 'Satz drei', [ 'division' => 'ALPHA' ] ] ] );
$counts = ptAsk( $w, static fn( array &$a ): array => [ Greeting::naming( $a, 'alpha' ), Greeting::naming( $a, 'alphabet' ), Greeting::naming( $a, 'Alpha' ), Greeting::naming( $a, '' ), Greeting::naming( $a, 'none' ) ] );

check( 'the hold counts the sentences that name exactly the key: a key that begins with it, another spelling, the empty text and a key no sentence names are other keys', $counts === [ 1, 1, 0, 0, 0 ] );

// A type with no field: the sentences name no division, and so hold none
gxWrite( $w, [ 'one' => [ 'Satz eins', [] ] ], false );
$none = ptAsk( $w, static function( array &$a ): array {

	Divisions::forget( $a );

	return array_values( array_filter( Divisions::holds( $a, 'alpha' ), static fn( array $hold ): bool => $hold['key'] === 'crm-portal' ) );
} );

check( 'a type that has no field division holds no division: the hold of the package adds nothing', $none === [] );

echo "\n";

ninoDone( ptRequest( $w ) );

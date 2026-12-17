<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-sites-fetch-smoke.php		The test of the status of the websites the CRM fetches (CrmSites: Poll, Answer, Status, Findings and the action crm-sites/fetch), over projects the way a request builds them. The network is the stub of the kernel
 *															(./nino/fetch/stub) and its lookup (./nino/fetch/resolve), nothing else: the stub carries the request to a second project of the suite that has the Sysadmin feature, in this process, and that answers it as a website
 *															does - or it answers what a hostile website would. The clock is the one of the package (./crm-sites/now) and moves as the suite says. What is held: every state a try ends in, the answers that are none (a wrong
 *															line 1, an answer too big, a field over its limit, HTML, another t or host, v 2, a key twice, a control character, a number too big, a nesting too deep), the run that takes one website, the gaps of 120 and 900
 *															seconds on the clock of the suite, a second process that holds the lock or the database, a database that is not touched and a file that is not made, the findings of a website that stays down and of all at once - as
 *															the report of the Sysadmin feature of the CRM instance brings them, with a host too long for a key - the rank of a website that is a CRM itself, the file of the status that holds no key, no sentence of a website and
 *															no website that is gone, the action that fetches one website, and what the lists carry for the surface.
 *															It travels with the feature and runs against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/CrmSites/tests/crm-sites-fetch-smoke.php
 *	       NINO_ROOT=../nino php features/CrmSites/tests/crm-sites-fetch-smoke.php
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
function fxCopy( string $from, string $to ): void {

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
function fxRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/*	A worker is a run of this file of its own, started by a run of it to be a second process of a project the run made: it takes the features directory of that run and makes none	*/
$worker = ( $argv[1] ?? '' ) === 'worker';

/*	The features directory of the suite: a folder of its own, made for the run, with copies of the features the package stands on, the one it brings its findings to, and the package itself - never the folder of the catalogue	*/
$features = $worker === true ? (string) $argv[2] : sys_get_temp_dir(). '/nino-crm-sites-fetch-features-'. bin2hex( random_bytes( 6 ) );

if( $worker === false ) {

	mkdir( $features, 0755, true );

	foreach( [ 'Basis', 'Crm', 'CrmSites', 'Sysadmin' ] as $name )
		fxCopy( $catalogue. '/'. $name, $features. '/'. $name );
}

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-sites-fetch-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );

require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

/*	The time the suite starts at: unix seconds, and a clock it moves itself	*/
const FX_T0 = 1800000000;

/*	The facts of the format, as the answers of the suite carry them	*/
const FX_FACTS = [ 'backupAge', 'logErrors', 'mailFailed', 'locked', 'refused', 'diskFree', 'diskTotal' ];

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it
 *
 *	@param		string		$sandbox							The directory of the project
 *	@param		array|null	$session						What the session holds; null for a visitor
 *	@param		array 		$set									What the request has before the modules are initialised
 *
 *	@return 	array
 */
function fxRequest( string $sandbox, ?array $session = null, array $set = [] ): array {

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

const FX_ACCOUNTS = [
	'admin@example.org'		=> [ 'admin password', [ '/*' ] ],
	'crm@example.org'			=> [ 'crm password', [ '/_admin/crm/manage' ] ],
	'sites@example.org'		=> [ 'sites password', [ '/_admin/crm/manage', '/_admin/crm-sites/manage' ] ],
];

/**
 *	A project with the features switched on and the accounts of the suite
 *
 *	@param		string		$name
 *	@param		array 		$only					The features to switch on, in order
 *
 *	@return 	array											[ the directory of the project, the sessions of the accounts by their address ]
 */
function fxWorld( string $name, array $only = [ 'basis', 'crm', 'crm-sites', 'sysadmin' ] ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['fxSandboxes'][] = ninoSandboxDir( $project );

	foreach( $only as $key )
		\Nino\Features::activate( $project, $key );

	$where = ninoSandboxDir( $project );
	$a = fxRequest( $where );
	$sessions = [];

	foreach( FX_ACCOUNTS as $mail => [ $password, $perms ] )
		\Nino\Auth::insertUser( $a, $mail, $password, $perms );

	foreach( FX_ACCOUNTS as $mail => [ $password ] ) {
		$b = fxRequest( $where );
		\Nino\Auth::loginUser( $b, $mail, $password );
		$sessions[$mail] = $_SESSION;
	}

	check( 'the world of the suite, '. $name. ', starts with no warning or notice of PHP', ninoWarnings() === [] );

	return [ $where, $sessions ];
}

/**
 *	Give a project the key it answers the status with
 *
 *	@param		string		$where
 *
 *	@return 	string										The key, 64 hexadecimal characters
 */
function fxKey( string $where ): string {

	$key = bin2hex( random_bytes( 32 ) );
	$a = fxRequest( $where );
	$config = (array) \Nino\Filesystem::getFileContent( $a, '/config.php', [] );
	$config['/nino/features']['sysadmin']['settings']['statusKey'] = $key;
	$config['/nino/install/completed'] = true;
	\Nino\Filesystem::putFileContent( $a, '/config.php', $config );

	return $key;
}

/**
 *	One post to the endpoint, the way the page makes it
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$action
 *	@param		mixed			$data
 *	@param		array 		$o						token (null: the token of the session; '' none), set (what the request has before the modules start)
 *
 *	@return 	array											[ status, body, the app data of the request, the headers of the answer ]
 */
function fxPost( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	$a = fxRequest( $where, $session, (array) ( $o['set'] ?? [] ) );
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
		$request['/nino/http/response']['statusCode'] = 599;
		$request['/nino/http/response']['body'] = [ 'thrown' => get_class( $e ), 'message' => $e->getMessage() ];
	}
	finally {
		$_POST = $posted;
	}

	$body = $request['/nino/http/response']['body'] ?? null;
	$body = is_array( $body ) === true ? json_decode( (string) json_encode( $body ), true ) : $body;

	if( is_array( $body ) === true && is_string( $body['code'] ?? null ) === true )
		$GLOBALS['fxCodes'][$body['code']] = true;

	return [ (int) $request['/nino/http/response']['statusCode'], $body, $a, (array) ( $request['/nino/http/response']['header'] ?? [] ) ];
}

/**
 *	The status and the code of a post
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$action
 *	@param		mixed			$data
 *	@param		array 		$o
 *
 *	@return 	string										'400 crm_sites_id' - the status and the code ('-' for none)
 */
function fxAnswer( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): string {

	[ $status, $body ] = fxPost( $where, $session, $action, $data, $o );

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
function fxBody( string $where, ?array $session, string $action, mixed $data = [], array $o = [] ): array {

	[ $status, $body ] = fxPost( $where, $session, $action, $data, $o );

	return $status === 200 && is_array( $body ) === true ? $body : [];
}

/**
 *	Make the clients and the websites of a world: one client, and for each host a website that is live and has a key
 *
 *	@param		string		$where
 *	@param		array 		$owner				The session of an account that writes
 *	@param		array 		$hosts				host => state
 *	@param		bool			$keys					Whether each website is given a key
 *
 *	@return 	array											host => id
 */
function fxSites( string $where, array $owner, array $hosts, bool $keys = true ): array {

	static $client = [];

	if( isset( $client[$where] ) === false )
		$client[$where] = (int) ( fxBody( $where, $owner, 'crm-clients/save', [ 'name' => 'Ada Example' ] )['client']['id'] ?? 0 );

	$ids = [];

	foreach( $hosts as $host => $state ) {

		$ids[$host] = (int) ( fxBody( $where, $owner, 'crm-sites/save', [ 'client_id' => $client[$where], 'host' => $host, 'state' => $state ] )['site']['id'] ?? 0 );

		if( $keys === true )
			fxBody( $where, $owner, 'crm-sites/key', [ 'id' => $ids[$host] ] );
	}

	return $ids;
}

/**
 *	The key the database holds for a website
 *
 *	@param		string		$where
 *	@param		int				$id
 *
 *	@return 	string
 */
function fxKeyOf( string $where, int $id ): string {

	$a = fxRequest( $where );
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
function fxExec( string $where, string $sql, array $params = [] ): void {

	$a = fxRequest( $where );
	\Nino\Modules\Crm\Db::exec( $a, $sql, $params );
	\Nino\Modules\Crm\Db::close( $a );
}

/**
 *	The place of a file of the project
 *
 *	@param		string		$where
 *	@param		string		$virtual			A virtual path, /data/...
 *
 *	@return 	string
 */
function fxPath( string $where, string $virtual ): string {

	$a = [ './nino/uid' => $where ];
	\Nino\AppData::prepare( $a );

	foreach( [ 'path' => $where, 'configpath' => $where. '/private', 'contentpath' => $where. '/private', 'publicpath' => $where. '/public' ] as $part => $path )
		$a['./nino/filesystem/'. $part] = $path;

	return \Nino\Filesystem::path( $a, $virtual );
}

/**
 *	The bytes, the time of change and the size of a file of the project, or 'none': what a pin that compares "nothing was written" reads
 *
 *	@param		string		$where
 *	@param		string		$path
 *
 *	@return 	string
 */
function fxStat( string $where, string $path ): string {

	clearstatcache();
	$file = fxPath( $where, $path );

	return is_file( $file ) === true ? md5_file( $file ). ':'. filemtime( $file ). ':'. filesize( $file ) : 'none';
}

/**
 *	The status file of a world, as the package reads it
 *
 *	@param		string		$where
 *
 *	@return 	array											host => entry
 */
function fxFile( string $where ): array {

	$a = fxRequest( $where );

	return \Nino\Modules\CrmSites\Status::read( $a );
}

/**
 *	The text of a file as a person who reads it has it: the bytes, and what the base64 runs in them say
 *
 *	@param		string		$bytes
 *
 *	@return 	string
 */
function fxReadable( string $bytes ): string {

	$text = $bytes;

	if( preg_match_all( '~[A-Za-z0-9+/]{16,}={0,2}~', $bytes, $runs ) > 0 )
		foreach( $runs[0] as $run )
			$text .= "\n". (string) base64_decode( $run, false );

	return $text;
}

/**
 *	The files below a folder that hold a text, the files of the database of the CRM left out: they are the one place the key is kept
 *
 *	@param		string		$folder
 *	@param		string		$needle
 *
 *	@return 	array											The paths below the folder
 */
function fxFound( string $folder, string $needle ): array {

	$found = [];

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ) ) as $item ) {

		if( $item->isFile() === false || str_starts_with( $item->getFilename(), 'crm.sqlite' ) === true )
			continue;

		if( str_contains( fxReadable( (string) file_get_contents( $item->getPathname() ) ), $needle ) === true )
			$found[] = substr( $item->getPathname(), strlen( $folder ) );
	}

	return $found;
}

/**
 *	A host of a given length: labels of 60 characters and a last one that makes up the rest
 *
 *	@param		int				$length
 *
 *	@return 	string
 */
function fxHost( int $length ): string {

	$host = '';

	while( strlen( $host ) + 61 + 3 < $length )
		$host .= str_repeat( 'a', 60 ). '.';

	return $host. str_repeat( 'b', $length - strlen( $host ) - 3 ). '.de';
}

/**
 *	The answer of a website that is a project of the suite, as it goes through \Nino\request(): the request of the CRM is made as a visitor makes it, in this process, and the session and the server variables of the caller are kept
 *
 *	@param		string		$dir									The project that answers
 *	@param		string		$url
 *	@param		array 		$set									What the request of the website has before the modules start
 *
 *	@return 	array											[ status, body ]
 */
function fxAsk( string $dir, string $url, array $set = [] ): array {

	$parts = parse_url( $url );
	parse_str( (string) ( $parts['query'] ?? '' ), $query );
	$t = (int) ( $query['t'] ?? 0 );
	$kept = [ $_SESSION ?? null, $_SERVER ];

	$booted = [ './nino/uid' => $dir ];
	\Nino\AppData::prepare( $booted );

	foreach( [ 'path' => $dir, 'configpath' => $dir. '/private', 'contentpath' => $dir. '/private', 'publicpath' => $dir. '/public' ] as $part => $path )
		$booted['./nino/filesystem/'. $part] = $path;

	\Nino\Filesystem::init( $booted );
	\Nino\AppData::init( $booted );
	$booted['/nino/dir'] = '';
	\Nino\Locales::init( $booted );
	\Nino\Csrf::init( $booted );
	\Nino\Html::init( $booted );
	\Nino\Auth::init( $booted );
	$booted['./sysadmin/now'] = $t;
	$booted['./sysadmin/disk'] = [ 50 * 1073741824, 100 * 1073741824 ];
	$booted['./crm-sites/now'] = $t;
	$booted = $set + $booted;
	\Nino\Features::registerComponents( $booted );
	\Nino\Modules::callModules( $booted, 'init' );

	$request = \Nino\request( $booted, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => (string) $parts['path']. '?'. (string) ( $parts['query'] ?? '' ), 'REMOTE_ADDR' => '203.0.113.9', 'HTTP_HOST' => (string) $parts['host'], 'HTTPS' => 'on' ] );

	[ $_SESSION, $_SERVER ] = $kept;

	return [ (int) $request['/nino/http/response']['statusCode'], (string) ( $request['/nino/http/response']['body'] ?? '' ) ];
}

/**
 *	The body of an answer that is signed as a website signs it
 *
 *	@param		string		$key					64 hexadecimal characters
 *	@param		int				$t						What the signature says the answer is for
 *	@param		string		$rest					The JSON text
 *
 *	@return 	string
 */
function fxSigned( string $key, int $t, string $rest ): string {

	return hash_hmac( 'sha256', 'nino'. "-status-answer\n". $t. "\n". $rest, (string) hex2bin( $key ) ). "\n". $rest;
}

/**
 *	A valid answer of format 1, with what the suite changes of it
 *
 *	@param		string		$host
 *	@param		int				$t
 *	@param		array 		$over
 *
 *	@return 	array
 */
function fxPayload( string $host, int $t, array $over = [] ): array {

	return $over + [ 'v' => 1, 'host' => $host, 't' => $t, 'at' => $t, 'maintenance' => false, 'nino' => '2.0.0-dev', 'php' => '8.3.6', 'rank' => 0, 'findings' => [], 'facts' => array_fill_keys( FX_FACTS, 0 ), 'features' => [ [ 'key' => 'basis', 'version' => '1.2.0' ] ] ];
}

/**
 *	The network of the suite: the stub that answers what a request for a status is answered with, by host, and the lookup of the names. A host with no route is a website that does not answer: status 0. Every request is noted
 *
 *	@param		array 		$routes				host => a function ( url, options, t, host ) that answers in the shape of \Nino\Fetch::get(), or the directory of a project of the suite that answers as a website does
 *	@param		array 		$names				host => the addresses the lookup gives, or false
 *
 *	@return 	array											What a request has before its modules start: the stub and the lookup
 */
function fxNetwork( array $routes, array $names = [] ): array {

	return [
		'./nino/fetch/stub' => static function( string $url, array $options ) use ( $routes ): array {

			$parts = parse_url( $url );
			parse_str( (string) ( $parts['query'] ?? '' ), $query );
			$host = (string) $parts['host'];
			$GLOBALS['fxCalls'][] = [ 'host' => $host, 'url' => $url, 'options' => $options ];
			$route = $routes[$host] ?? null;

			if( is_callable( $route ) === true )
				return $route( $url, $options, (int) ( $query['t'] ?? 0 ), $host );

			if( is_string( $route ) === false )
				return [ 'ok' => false, 'status' => 0, 'body' => '', 'error' => 'the request failed' ];

			[ $status, $body ] = fxAsk( $route, $url );

			// What \Nino\Fetch does with an answer: the body only where the status is 200, and an answer over the limit is an error
			if( strlen( $body ) > (int) $options['maxBytes'] )
				return [ 'ok' => false, 'status' => $status, 'body' => '', 'error' => 'the answer exceeds '. $options['maxBytes']. ' bytes' ];

			return [ 'ok' => $status === 200, 'status' => $status, 'body' => $status === 200 ? $body : '', 'error' => $status === 200 ? '' : 'http '. $status ];
		},
		'./nino/fetch/resolve' => static fn( string $host ): array|false => array_key_exists( $host, $names ) === true ? $names[$host] : [ '93.184.216.34' ],
	];
}

/**
 *	A request of the CRM of a world at a time, with a network: the app data a run or a fetch is made with
 *
 *	@param		string		$where
 *	@param		int				$now
 *	@param		array 		$network			What fxNetwork() made
 *	@param		array 		$more					Anything else the request has before its modules start
 *
 *	@return 	array
 */
function fxAt( string $where, int $now, array $network, array $more = [] ): array {

	return fxRequest( $where, null, [ \Nino\Modules\CrmSites\Clock::NOW => $now, './sysadmin/now' => $now, './sysadmin/disk' => [ 50 * 1073741824, 100 * 1073741824 ] ] + $network + $more );
}

/**
 *	One run of the package at a time: what init() asks for after the response, done at once
 *
 *	@param		string		$where
 *	@param		int				$now
 *	@param		array 		$network
 *	@param		array 		$more
 *
 *	@return 	int												How many requests the stub was asked for in the run
 */
function fxRun( string $where, int $now, array $network, array $more = [] ): int {

	$before = count( (array) ( $GLOBALS['fxCalls'] ?? [] ) );
	$a = fxAt( $where, $now, $network, $more );
	\Nino\Modules\CrmSites\Poll::run( $a );
	\Nino\Modules\Crm\Db::close( $a );

	return count( (array) ( $GLOBALS['fxCalls'] ?? [] ) ) - $before;
}

/**
 *	The findings the report of the Sysadmin feature of the CRM brings at a time, in a language
 *
 *	@param		string		$where
 *	@param		int				$now
 *	@param		string		$locale
 *
 *	@return 	array											key => finding, of the keys of the package
 */
function fxFindings( string $where, int $now, string $locale = 'de_DE' ): array {

	$a = fxAt( $where, $now, [] );
	\Nino\Locales::useLocale( $a, $locale );
	$report = \Nino\Modules\Sysadmin\Report::collect( $a, $locale, $now - 86400, $now, true );
	\Nino\Modules\Crm\Db::close( $a );
	$found = [];

	foreach( $report['findings'] as $finding )
		if( str_starts_with( $finding['key'], 'crm-sites:' ) === true )
			$found[$finding['key']] = $finding;

	return $found;
}

/**
 *	Hold something of a world in a second process until the suite lets go: a lock of the package or the database of the CRM, exclusively. The process is a run of this file of its own, up and holding when this returns
 *
 *	@param		string		$features
 *	@param		string		$where
 *	@param		string		$mode					lock or db
 *
 *	@return 	array											[ the process, its pipes, the folder of the signals ]
 */
function fxHold( string $features, string $where, string $mode ): array {

	$signals = $where. '/private/signals-'. bin2hex( random_bytes( 4 ) );
	mkdir( $signals, 0755, true );
	$command = [ PHP_BINARY, '-d', 'error_reporting=-1', __FILE__, 'worker', $features, $mode, $where, $signals ];
	$process = proc_open( $command, [ 0 => [ 'pipe', 'r' ], 1 => [ 'pipe', 'w' ], 2 => [ 'file', $signals. '/err', 'w' ] ], $pipes, null, [ 'NINO_ROOT' => (string) $GLOBALS['root'], 'PATH' => (string) getenv( 'PATH' ) ] );
	$until = microtime( true ) + 120;

	while( is_file( $signals. '/held' ) === false && microtime( true ) < $until )
		usleep( 500 );

	return [ $process, $pipes, $signals ];
}

/**
 *	Let a second process go and read what it said
 *
 *	@param		array 		$held					What fxHold() made
 *
 *	@return 	string
 */
function fxRelease( array $held ): string {

	[ $process, $pipes, $signals ] = $held;
	touch( $signals. '/release' );
	fclose( $pipes[0] );
	$output = (string) stream_get_contents( $pipes[1] );
	fclose( $pipes[1] );
	proc_close( $process );

	return trim( $output. (string) @file_get_contents( $signals. '/err' ) );
}

/**
 *	Ask for the lock of the run in a process of its own while a second process holds it, and wait for the answer of the first for at most 20 seconds: a side that waits for the lock does not answer before the holder lets go, and is
 *	seen at the end of the 20 seconds and not by a run that hangs. The holder is let go at the end
 *
 *	@param		string		$features
 *	@param		string		$where
 *	@param		string		$kind					run or fetch
 *	@param		int				$now
 *	@param		int				$id						The website for a fetch
 *	@param		array 		$held					What fxHold() made
 *
 *	@return 	array											[ whether it was through in time, what it said ('ran', or the state or the refusal of a fetch), what the holder said, how many requests it made ]
 */
function fxWaiter( string $features, string $where, string $kind, int $now, int $id, array $held ): array {

	$signals = $held[2];
	$process = proc_open( [ PHP_BINARY, '-d', 'error_reporting=-1', __FILE__, 'worker', $features, 'wait-'. $kind, $where, $signals, (string) $now, (string) $id ], [ 0 => [ 'pipe', 'r' ], 1 => [ 'pipe', 'w' ], 2 => [ 'file', $signals. '/err-waiter', 'w' ] ], $pipes, null, [ 'NINO_ROOT' => (string) $GLOBALS['root'], 'PATH' => (string) getenv( 'PATH' ) ] );
	$until = microtime( true ) + 20;

	while( is_file( $signals. '/waiter-done' ) === false && microtime( true ) < $until )
		usleep( 500 );

	$through = is_file( $signals. '/waiter-done' );
	$said = fxRelease( $held );
	fclose( $pipes[0] );
	stream_get_contents( $pipes[1] );
	fclose( $pipes[1] );
	proc_close( $process );

	return [ $through, (string) @file_get_contents( $signals. '/waiter-done' ), $said, count( is_file( $signals. '/calls' ) === true ? (array) file( $signals. '/calls' ) : [] ) ];
}

if( $worker === true ) {

	[ , , , $mode, $where, $signals ] = $argv;

	// The modes: lock holds the lock of the package; db holds the database of the CRM exclusively, with the lock of SQLite that stops a reader; run is a run that is started with the others and counts what it asks of the network
	if( $mode === 'run' ) {

		$counted = static function( string $url, array $options ) use ( $signals ): array {

			file_put_contents( $signals. '/calls', "x\n", FILE_APPEND | LOCK_EX );

			return [ 'ok' => false, 'status' => 0, 'body' => '', 'error' => 'the request failed' ];
		};
		touch( $signals. '/up-'. getmypid() );

		while( is_file( $signals. '/go' ) === false )
			usleep( 200 );

		$a = fxRequest( $where, null, [ \Nino\Modules\CrmSites\Clock::NOW => FX_T0 + 5000, \Nino\Modules\CrmSites\Poll::INLINE => true, './nino/fetch/stub' => $counted, './nino/fetch/resolve' => static fn( string $host ): array => [ '93.184.216.34' ] ] );
		echo json_encode( [ 'warnings' => ninoWarnings() ] );
		exit( 0 );
	}

	// A side that asks for the lock while another process holds it: it reports when it is through, which a side that waits for the lock is not until the holder lets go
	if( $mode === 'wait-run' || $mode === 'wait-fetch' ) {

		$counted = static function( string $url, array $options ) use ( $signals ): array {

			file_put_contents( $signals. '/calls', "x\n", FILE_APPEND | LOCK_EX );

			return [ 'ok' => false, 'status' => 0, 'body' => '', 'error' => 'the request failed' ];
		};
		$a = fxRequest( $where, null, [ \Nino\Modules\CrmSites\Clock::NOW => (int) $argv[6], './nino/fetch/stub' => $counted, './nino/fetch/resolve' => static fn( string $host ): array => [ '93.184.216.34' ] ] );

		if( $mode === 'wait-run' ) {
			\Nino\Modules\CrmSites\Poll::run( $a );
			$result = 'ran';
		}
		else {
			$got = \Nino\Modules\CrmSites\Poll::fetch( $a, (int) $argv[7] );
			$result = is_array( $got ) === true ? (string) $got['state'] : $got;
		}

		file_put_contents( $signals. '/waiter-done', $result );
		exit( 0 );
	}

	$a = fxRequest( $where );

	if( $mode === 'lock' )
		\Nino\Filesystem::lockFile( $a, \Nino\Modules\CrmSites\Poll::LOCK, false ) === true || exit( 3 );
	else
		\Nino\Modules\Crm\Db::pdo( $a )->exec( 'BEGIN EXCLUSIVE' );

	touch( $signals. '/held' );

	while( is_file( $signals. '/release' ) === false )
		usleep( 500 );

	if( $mode === 'db' )
		\Nino\Modules\Crm\Db::pdo( $a )->exec( 'COMMIT' );
	else
		\Nino\Filesystem::unlockFile( $a, \Nino\Modules\CrmSites\Poll::LOCK );

	echo 'done';
	exit( 0 );
}

$CS = 'crm-sites/';
$Poll = \Nino\Modules\CrmSites\Poll::class;
$GLOBALS['fxCalls'] = [];

echo "\nThe clock, and when a request asks for a run\n";

[ $where, $s ] = fxWorld( 'clock' );
$admin = $s['admin@example.org'];
$owner = $s['sites@example.org'];
$reader = $s['crm@example.org'];

$a = fxRequest( $where, null, [ \Nino\Modules\CrmSites\Clock::NOW => FX_T0 ] );
check( 'the clock of the package is the time a suite sets, in whole seconds', \Nino\Modules\CrmSites\Clock::now( $a ) === FX_T0 );
$b = fxRequest( $where );
check( 'the clock of a request that sets none is a unix time', \Nino\Modules\CrmSites\Clock::now( $b ) > 1700000000 );
check( 'a request with the package on and no run before it asks for the work after the response, once', count( (array) ( $a['./nino/http/after'] ?? [] ) ) === 1 );
check( 'the request that is only asked is no read of the database: init looks at the small file and the connection is not opened', ( $a['./crm/db/connections'] ?? [] ) === [] );

$c = fxRequest( $where, null, [ \Nino\Modules\CrmSites\Clock::NOW => FX_T0, \Nino\Modules\CrmSites\Poll::INLINE => true ] + fxNetwork( [] ) );
check( 'with the runtime key of a suite the work is run in init(), and nothing is queued after the response', count( (array) ( $c['./nino/http/after'] ?? [] ) ) === 0 && is_file( fxPath( $where, $Poll::RUN_FILE ) ) === true );
check( 'the file of the time of the last run holds the time and nothing else', ( static function() use ( $where, $Poll ): bool {
	$a = fxRequest( $where );

	return \Nino\Filesystem::getFileContent( $a, $Poll::RUN_FILE, [] ) === [ 'last' => FX_T0 ];
} )() === true );

foreach( [ 119 => 0, 120 => 1 ] as $after => $queued ) {
	$d = fxRequest( $where, null, [ \Nino\Modules\CrmSites\Clock::NOW => FX_T0 + $after ] );
	check( "a request $after seconds after the last run asks for ". ( $queued === 1 ? 'a run' : 'none' ), count( (array) ( $d['./nino/http/after'] ?? [] ) ) === $queued );
}

$e = fxRequest( $where, null, [ \Nino\Modules\CrmSites\Clock::NOW => FX_T0 - 1000 ] );
check( 'a clock that is set back before the last run is no reason to wait: the run is asked for', count( (array) ( $e['./nino/http/after'] ?? [] ) ) === 1 );

[ $whereOff ] = fxWorld( 'off' );
$a0 = fxRequest( $whereOff );
$config = (array) \Nino\Filesystem::getFileContent( $a0, '/config.php', [] );
$config['/nino/modules'] = array_values( array_filter( (array) $config['/nino/modules'], static fn( mixed $module ): bool => $module !== '\\Nino\\Modules\\Crm' ) );
\Nino\Filesystem::putFileContent( $a0, '/config.php', $config );
$off = fxRequest( $whereOff, null, [ \Nino\Modules\CrmSites\Clock::NOW => FX_T0 ] );
check( 'with the core not on - the package is listed, and cannot work without it - nothing is asked for and nothing is listened at: no work after the response, no hook of findings', \Nino\Modules\Crm::featureOn( $off, 'crm' ) === false && in_array( '\\Nino\\Modules\\CrmSites', (array) $off['/nino/modules'], true ) === true
	&& count( (array) ( $off['./nino/http/after'] ?? [] ) ) === 0 && \Nino\Callbacks::registered( $off, '/sysadmin/findings' ) === [] );
check( 'with the package on the hook of the findings of the Sysadmin feature is listened at by the package', \Nino\Callbacks::registered( $a, '/sysadmin/findings' ) === [ [ \Nino\Modules\CrmSites\Findings::class, 'callbackFindings' ] ] );
check( 'no warning or notice of PHP was raised by the clock and the asking', ninoWarnings() === [] );


echo "\nThe states a try ends in\n";

[ $where2, $s2 ] = fxWorld( 'states' );
$owner2 = $s2['sites@example.org'];
$host = 'probe.example.com';
$ids2 = fxSites( $where2, $owner2, [ $host => 'live', 'probe.local' => 'live', 'second.example.com' => 'live' ] );
$id = $ids2[$host];
$clock = FX_T0 + 100000;

/*	The website of the suite that answers as a project with the Sysadmin feature does: the key of the host in the CRM is the one the project answers with	*/
$real = ninoSandbox( 'real-site' );
$GLOBALS['fxSandboxes'][] = $realDir = ninoSandboxDir( $real );

foreach( [ 'basis', 'sysadmin' ] as $feature )
	\Nino\Features::activate( $real, $feature );

fxExec( $where2, 'UPDATE sites SET status_key = :key WHERE id = :id', [ 'key' => fxKey( $realDir ), 'id' => $id ] );
$key = fxKeyOf( $where2, $id );
fxExec( $where2, 'UPDATE sites SET status_key = :key WHERE id <> :id', [ 'key' => $key, 'id' => $id ] );

/*	One fetch of the website at a time of its own, 100 seconds after the one before: the status the package keeps of it	*/
$try = static function( mixed $route, array $names = [], ?string $forHost = null ) use ( &$clock, $where2, $host, $ids2 ): array {

	$clock += 100;
	$forHost ??= $host;
	$a = fxAt( $where2, $clock, fxNetwork( [ $forHost => $route ], $names ) );
	$status = \Nino\Modules\CrmSites\Poll::fetch( $a, $ids2[$forHost] );
	\Nino\Modules\Crm\Db::close( $a );

	return is_array( $status ) === true ? $status : [ 'state' => 'refused: '. $status ];
};

/*	A website that answers what $make makes of the time and the host of the request	*/
$respond = static fn( callable $make ): callable => static fn( string $url, array $options, int $t, string $h ): array => [ 'ok' => true, 'status' => 200, 'body' => $make( $t, $h ), 'error' => '' ];

/*	A website that answers a valid status of format 1, with what a pin changes of it	*/
$good = static fn( array $over = [] ): callable => $respond( static fn( int $t, string $h ): string => fxSigned( $key, $t, (string) json_encode( fxPayload( $h, $t, $over ), JSON_UNESCAPED_SLASHES ) ) );

/*	A website that answers the text of a valid status as $edit changes it, signed all the same	*/
$raw = static fn( callable $edit ): callable => $respond( static fn( int $t, string $h ): string => fxSigned( $key, $t, $edit( (string) json_encode( fxPayload( $h, $t ), JSON_UNESCAPED_SLASHES ), $t, $h ) ) );

/*	What the client of the kernel gives for an answer that is none: ok false, the status and the text of the error	*/
$failed = static fn( int $status, string $text ): callable => static fn(): array => [ 'ok' => false, 'status' => $status, 'body' => '', 'error' => $text ];

$status = $try( $realDir );
check( 'a website that is a project with the Sysadmin feature answers a request of the CRM as the stub carries it, and the state is ok - the answer of the real report, line 1 and all', $status['state'] === 'ok' && $status['rank'] === 0 && $status['maintenance'] === false );
check( 'the versions of the website are the ones of the answer: the version of nino and of php of this process, as the format writes them', $status['nino'] === \Nino\Modules\CrmSites\Answer::version( \Nino\VERSION ) && $status['php'] === \Nino\Modules\CrmSites\Answer::version( PHP_VERSION ) );
check( 'the request the stub got is the one of the format: https, the host, the path of the status, t and the signature of the key - and the limits of the package', ( static function() use ( $key, $host ): bool {
	$call = (array) end( $GLOBALS['fxCalls'] );
	$parts = parse_url( (string) $call['url'] );
	parse_str( (string) $parts['query'], $query );

	return $parts['scheme'] === 'https' && $parts['host'] === $host && $parts['path'] === '/.sysadmin/status' && array_keys( $query ) === [ 't', 's' ] && preg_match( '/^[0-9]{10}$/D', (string) $query['t'] ) === 1
		&& hash_equals( hash_hmac( 'sha256', 'nino'. "-status\n". $host. "\n". $query['t'], (string) hex2bin( $key ) ), (string) $query['s'] )
		&& $call['options'] === [ 'timeout' => 5, 'maxBytes' => 16384, 'addresses' => [ '93.184.216.34' ] ];
} )() === true );

$states = [
	'ok' => $good(),
	'notice' => $good( [ 'rank' => 1, 'findings' => [ [ 'key' => 'disk', 'rank' => 1 ] ] ] ),
	'warning' => $good( [ 'rank' => 2, 'findings' => [ [ 'key' => 'disk', 'rank' => 2 ], [ 'key' => 'form-cap:x', 'rank' => 1 ] ] ] ),
	'error' => $good( [ 'rank' => 3, 'findings' => [ [ 'key' => 'backup-failed', 'rank' => 3 ] ] ] ),
	'maintenance' => $good( [ 'maintenance' => true, 'rank' => 3, 'findings' => [ [ 'key' => 'disk', 'rank' => 3 ] ] ] ),
];

foreach( $states as $state => $route )
	check( "an answer that says $state is the state $state", $try( $route )['state'] === $state );

$got = $try( $good( [ 'nino' => null, 'php' => null, 'facts' => array_fill_keys( FX_FACTS, null ), 'features' => [] ] ) );
check( 'a version that the website cannot tell is null, a fact that cannot be had is null: the answer is valid', $got['state'] === 'ok' && $got['nino'] === null && $got['php'] === null && array_unique( array_values( $got['facts'] ) ) === [ null ] );

$got = $try( $raw( static fn( string $rest ): string => substr( $rest, 0, -1 ). ',"extra":"MARKER-extra","more":[[1]],"findings_text":{"a":"MARKER-text"}}' ) );
check( 'a key the format does not name is read over, however it is made, and what it says is kept nowhere', $got['state'] === 'ok' && fxFound( $where2, 'MARKER' ) === [] && str_contains( (string) json_encode( $got ), 'MARKER' ) === false );

$got = $try( $good( [ 'rank' => 2, 'findings' => [ [ 'key' => 'disk', 'rank' => 2 ] ] ] ) );
$entry = fxFile( $where2 )[$host];
check( 'the file of the status has the entry of the host: its state, the time it began, the times of the tries, the failures in a row, the versions, the rank, the findings with their ranks, the facts, the features, the maintenance switch', array_keys( $entry ) === [ 'live', 'state', 'since', 'first', 'tried', 'success', 'fails', 'detail', 'nino', 'php', 'rank', 'findings', 'facts', 'features', 'maintenance' ]
	&& $entry['state'] === 'warning' && $entry['live'] === true && $entry['fails'] === 0 && $entry['tried'] === $clock && $entry['success'] === $clock && $entry['findings'] === [ [ 'key' => 'disk', 'rank' => 2 ] ] && array_keys( $entry['facts'] ) === FX_FACTS && $entry['features'][0] === [ 'key' => 'basis', 'version' => '1.2.0' ] );
$since = $entry['since'];
$try( $good( [ 'rank' => 2, 'findings' => [ [ 'key' => 'disk', 'rank' => 2 ] ] ] ) );
check( 'the time a state began stays while the state does, and moves when it changes', fxFile( $where2 )[$host]['since'] === $since && $try( $good() )['state'] === 'ok' && fxFile( $where2 )[$host]['since'] === $clock );

echo "\nAn answer that is none\n";

$before = fxFile( $where2 )[$host];
$hostile = [
	'a signature of another key' => [ $respond( static fn( int $t, string $h ): string => fxSigned( bin2hex( random_bytes( 32 ) ), $t, (string) json_encode( fxPayload( $h, $t ) ) ) ), 'invalid' ],
	'a signature of another time' => [ $respond( static fn( int $t, string $h ): string => fxSigned( $key, $t - 1, (string) json_encode( fxPayload( $h, $t - 1 ) ) ) ), 'invalid' ],
	'an old answer: the signed one of the request before' => [ $respond( static fn( int $t, string $h ): string => fxSigned( $key, $t - 100, (string) json_encode( fxPayload( $h, $t - 100 ) ) ) ), 'invalid' ],
	'a text that is altered after it was signed' => [ $respond( static function( int $t, string $h ) use ( $key ): string {
		$body = fxSigned( $key, $t, (string) json_encode( fxPayload( $h, $t ) ) );

		return str_replace( '"rank":0', '"rank":3', $body );
	} ), 'invalid' ],
	'no line feed after line 1' => [ $respond( static fn( int $t, string $h ): string => str_replace( "\n", '', fxSigned( $key, $t, (string) json_encode( fxPayload( $h, $t ) ) ) ) ), 'invalid' ],
	'no signature: the json only' => [ $respond( static fn( int $t, string $h ): string => (string) json_encode( fxPayload( $h, $t ) ) ), 'invalid' ],
	'a page of HTML' => [ $respond( static fn(): string => "<!doctype html>\n<html><body><h1>It works!</h1></body></html>" ), 'invalid' ],
	'a signature in capitals' => [ $respond( static fn( int $t, string $h ): string => strtoupper( substr( fxSigned( $key, $t, (string) json_encode( fxPayload( $h, $t ) ) ), 0, 64 ) ). substr( fxSigned( $key, $t, (string) json_encode( fxPayload( $h, $t ) ) ), 64 ) ), 'invalid' ],
	'nothing' => [ $respond( static fn(): string => '' ), 'invalid' ],
	'a body over the limit that is signed' => [ $respond( static fn( int $t, string $h ): string => fxSigned( $key, $t, (string) json_encode( fxPayload( $h, $t, [ 'x' => str_repeat( 'a', 17000 ) ] ) ) ) ), 'invalid' ],
	'a host that is another' => [ $good( [ 'host' => 'other.example.com' ] ), 'invalid' ],
	'a t that is another, inside a signature that is right' => [ $respond( static fn( int $t, string $h ): string => fxSigned( $key, $t, (string) json_encode( fxPayload( $h, $t, [ 't' => $t + 1 ] ) ) ) ), 'invalid' ],
	'a t that is a text' => [ $respond( static fn( int $t, string $h ): string => fxSigned( $key, $t, (string) json_encode( fxPayload( $h, $t, [ 't' => (string) $t ] ) ) ) ), 'invalid' ],
	'a v that is a text' => [ $good( [ 'v' => '1' ] ), 'invalid' ],
	'a v that is a fraction' => [ $raw( static fn( string $rest ): string => str_replace( '"v":1', '"v":1.0', $rest ) ), 'invalid' ],
	'no v' => [ $raw( static fn( string $rest ): string => str_replace( '"v":1,', '', $rest ) ), 'invalid' ],
	'a v of 2' => [ $good( [ 'v' => 2 ] ), 'unknown-format' ],
	'a v of 0' => [ $good( [ 'v' => 0 ] ), 'unknown-format' ],
	'a v of -1' => [ $good( [ 'v' => -1 ] ), 'unknown-format' ],
	'a v of 2 and no other field' => [ $respond( static fn( int $t ): string => fxSigned( $key, $t, '{"v":2}' ) ), 'unknown-format' ],
	'a key twice' => [ $raw( static fn( string $rest ): string => str_replace( '"rank":0', '"rank":0,"rank":3', $rest ) ), 'invalid' ],
	'a key twice that is a number' => [ $raw( static fn( string $rest ): string => substr( $rest, 0, -1 ). ',"1":1,"1":2}' ), 'invalid' ],
	'a key twice in a finding' => [ $raw( static fn( string $rest ): string => str_replace( '"findings":[]', '"findings":[{"key":"a","key":"b","rank":1}]', $rest ) ), 'invalid' ],
	'a control character in a string' => [ $raw( static fn( string $rest ): string => str_replace( '"2.0.0-dev"', "\"2.0\t0\"", $rest ) ), 'invalid' ],
	'a control character that is written as an escape' => [ $raw( static fn( string $rest ): string => substr( $rest, 0, -1 ). ',"x":"a\u0000b"}' ), 'invalid' ],
	'a line feed after the text' => [ $raw( static fn( string $rest ): string => $rest. "\n" ), 'invalid' ],
	'a number that is too big' => [ $raw( static fn( string $rest, int $t ): string => str_replace( '"at":'. $t, '"at":99999999999999999999', $rest ) ), 'invalid' ],
	'a number that is a fraction' => [ $raw( static fn( string $rest, int $t ): string => str_replace( '"at":'. $t, '"at":1.5', $rest ) ), 'invalid' ],
	'a number with an exponent' => [ $raw( static fn( string $rest, int $t ): string => str_replace( '"at":'. $t, '"at":1e3', $rest ) ), 'invalid' ],
	'a number with a zero in front' => [ $raw( static fn( string $rest ): string => str_replace( '"rank":0', '"rank":00', $rest ) ), 'invalid' ],
	'a nesting that is too deep' => [ $raw( static fn( string $rest ): string => substr( $rest, 0, -1 ). ',"x":[[[[[[[[1]]]]]]]]}' ), 'invalid' ],
	'a text that is no JSON' => [ $respond( static fn( int $t ): string => fxSigned( $key, $t, '{"v":1,' ) ), 'invalid' ],
	'a text with a comma too many' => [ $raw( static fn( string $rest ): string => substr( $rest, 0, -1 ). ',}' ), 'invalid' ],
	'a list in place of the object' => [ $respond( static fn( int $t ): string => fxSigned( $key, $t, '[]' ) ), 'invalid' ],
	'a number in place of the object' => [ $respond( static fn( int $t ): string => fxSigned( $key, $t, '5' ) ), 'invalid' ],
	'a text that is not UTF-8' => [ $raw( static fn( string $rest ): string => substr( $rest, 0, -1 ). ",\"x\":\"\xC3\x28\"}" ), 'invalid' ],
	'a field of the format that is left out' => [ $raw( static fn( string $rest ): string => str_replace( '"maintenance":false,', '', $rest ) ), 'invalid' ],
	'a maintenance that is a number' => [ $good( [ 'maintenance' => 0 ] ), 'invalid' ],
	'a time that is negative' => [ $good( [ 'at' => -1 ] ), 'invalid' ],
	'a version of nino of 33 characters' => [ $good( [ 'nino' => str_repeat( '1', 33 ) ] ), 'invalid' ],
	'a version of nino that is HTML' => [ $good( [ 'nino' => '<b>2.0</b>' ] ), 'invalid' ],
	'a version of php that is empty' => [ $good( [ 'php' => '' ] ), 'invalid' ],
	'a version of php that is a list' => [ $good( [ 'php' => [ '8.3' ] ] ), 'invalid' ],
	'a rank of 4' => [ $good( [ 'rank' => 4 ] ), 'invalid' ],
	'a rank of -1' => [ $good( [ 'rank' => -1 ] ), 'invalid' ],
	'a rank that is a text' => [ $good( [ 'rank' => '3' ] ), 'invalid' ],
	'a finding with a key of 121 characters' => [ $good( [ 'findings' => [ [ 'key' => str_repeat( 'a', 121 ), 'rank' => 1 ] ] ] ), 'invalid' ],
	'a finding with a key in capitals' => [ $good( [ 'findings' => [ [ 'key' => 'Disk', 'rank' => 1 ] ] ] ), 'invalid' ],
	'a finding with a key that has HTML' => [ $good( [ 'findings' => [ [ 'key' => '<script>', 'rank' => 1 ] ] ] ), 'invalid' ],
	'a finding with a rank of 0' => [ $good( [ 'findings' => [ [ 'key' => 'disk', 'rank' => 0 ] ] ] ), 'invalid' ],
	'a finding with a rank of 4' => [ $good( [ 'findings' => [ [ 'key' => 'disk', 'rank' => 4 ] ] ] ), 'invalid' ],
	'a finding with no key' => [ $good( [ 'findings' => [ [ 'rank' => 1 ] ] ] ), 'invalid' ],
	'a finding that is a text' => [ $good( [ 'findings' => [ 'disk' ] ] ), 'invalid' ],
	'51 findings' => [ $good( [ 'findings' => array_fill( 0, 51, [ 'key' => 'disk', 'rank' => 1 ] ) ] ), 'invalid' ],
	'findings that are an object' => [ $raw( static fn( string $rest ): string => str_replace( '"findings":[]', '"findings":{"0":{"key":"disk","rank":1}}', $rest ) ), 'invalid' ],
	'a fact that is left out' => [ $good( [ 'facts' => array_diff_key( array_fill_keys( FX_FACTS, 0 ), [ 'locked' => 1 ] ) ] ), 'invalid' ],
	'a fact that is negative' => [ $good( [ 'facts' => [ 'locked' => -1 ] + array_fill_keys( FX_FACTS, 0 ) ] ), 'invalid' ],
	'a fact that is a fraction' => [ $good( [ 'facts' => [ 'diskFree' => 1.5 ] + array_fill_keys( FX_FACTS, 0 ) ] ), 'invalid' ],
	'a fact that is a text' => [ $good( [ 'facts' => [ 'diskFree' => '5' ] + array_fill_keys( FX_FACTS, 0 ) ] ), 'invalid' ],
	'facts that are a list' => [ $raw( static fn( string $rest ): string => (string) preg_replace( '/"facts":\{[^}]*\}/', '"facts":[]', $rest ) ), 'invalid' ],
	'101 features' => [ $good( [ 'features' => array_fill( 0, 101, [ 'key' => 'basis', 'version' => '1.0.0' ] ) ] ), 'invalid' ],
	'a feature with a key in capitals' => [ $good( [ 'features' => [ [ 'key' => 'Basis', 'version' => '1.0.0' ] ] ] ), 'invalid' ],
	'a feature with a version of 33 characters' => [ $good( [ 'features' => [ [ 'key' => 'basis', 'version' => str_repeat( '1', 33 ) ] ] ] ), 'invalid' ],
	'a feature with no version' => [ $good( [ 'features' => [ [ 'key' => 'basis' ] ] ] ), 'invalid' ],
];

foreach( $hostile as $why => [ $route, $state ] ) {

	$got = $try( $route );
	check( "an answer with $why is $state", $got['state'] === $state && $got['detail'] === '' );
}

$after = fxFile( $where2 )[$host];
check( 'what a try that got no answer leaves of the entry are the versions, the findings and the facts of the last answer, and the time of that answer: the state and the count of failures are what changes', array_diff_key( $after, array_flip( [ 'state', 'since', 'tried', 'fails' ] ) ) === array_diff_key( $before, array_flip( [ 'state', 'since', 'tried', 'fails' ] ) ) && $after['fails'] === count( array_filter( $hostile, static fn( array $case ): bool => true ) ) );
check( 'a status that nothing of an answer that is none has made its way into: the file holds no word of the hostile answers', fxFound( $where2, 'MARKER' ) === [] && fxFound( $where2, '<script>' ) === [] && fxFound( $where2, 'It works' ) === [] );

echo "\nA try that gets no answer\n";

$fetched = count( $GLOBALS['fxCalls'] );
check( 'a website that does not answer is unreachable, with the text of the client as the detail', ( static function() use ( $try ): bool {
	$got = $try( null );

	return $got['state'] === 'unreachable' && $got['detail'] === 'the request failed';
} )() === true );
check( 'the connection, the time and the certificate cannot be told apart by the CRM and are not: status 0 is unreachable, whatever the text - and the text of curl is as good as the one of the stream', $try( $failed( 0, 'Failed to connect to 127.0.0.1 port 1' ) )['state'] === 'unreachable'
	&& $try( $failed( 0, 'SSL certificate problem: self-signed certificate' ) )['state'] === 'unreachable' && $try( $failed( 0, 'http 404' ) )['state'] === 'unreachable' );
check( 'an answer that stopped after the headers - status 200 and no answer - is unreachable and not a status that is none', $try( $failed( 200, 'the answer timed out after 5 seconds' ) )['state'] === 'unreachable' );
$long = $try( $failed( 0, "boom\x00\x1b[31m<b>". str_repeat( 'é', 400 ) ) );
check( 'the detail is one line of printable ASCII of at most 200 characters, whatever the text of the client', $long['state'] === 'unreachable' && strlen( $long['detail'] ) === 200 && preg_match( '/^[\x20-\x7e]+$/D', $long['detail'] ) === 1 );
check( 'a redirect is redirect with the number as the detail, and the address it names is not asked', ( static function() use ( $try, $failed ): bool {
	$calls = count( $GLOBALS['fxCalls'] );
	$got = $try( $failed( 301, 'http 301' ) );

	return $got['state'] === 'redirect' && $got['detail'] === '301' && count( $GLOBALS['fxCalls'] ) === $calls + 1 && $try( $failed( 308, 'http 308' ) )['state'] === 'redirect' && $try( $failed( 300, 'http 300' ) )['state'] === 'redirect' && $try( $failed( 399, 'http 399' ) )['state'] === 'redirect' && $try( $failed( 400, 'http 400' ) )['state'] === 'http';
} )() === true );
check( 'a 404 is invalid: a website with no status, another key or another clock answers so', $try( $failed( 404, 'http 404' ) )['state'] === 'invalid' );
check( 'an answer over the limit is too-big, and so is the 404 that is over it: the state is not told by the status alone where the text says what it is', $try( $failed( 200, 'the answer exceeds 16384 bytes' ) )['state'] === 'too-big' && $try( $failed( 404, 'the answer exceeds 16384 bytes' ) )['state'] === 'too-big' );
check( 'any other status is http, with the number as the detail - whatever the text says: a 503 that says the request failed is no unreachable', ( static function() use ( $try, $failed ): bool {
	$got = $try( $failed( 503, 'the request failed' ) );
	$other = $try( $failed( 403, 'http 403' ) );

	return $got['state'] === 'http' && $got['detail'] === '503' && $other['state'] === 'http' && $other['detail'] === '403';
} )() === true );

$calls = count( $GLOBALS['fxCalls'] );
$got = $try( null, [ $host => false ] );
check( 'a name the system gives no address is no-name, and nothing is asked of it', $got['state'] === 'no-name' && count( $GLOBALS['fxCalls'] ) === $calls );
$got = $try( null, [ $host => [ '10.0.0.5' ] ] );
check( 'a name that gives an address of a private network is not-public, and nothing is asked of it', $got['state'] === 'not-public' && count( $GLOBALS['fxCalls'] ) === $calls );
$got = $try( null, [ $host => [ '93.184.216.34', '10.0.0.5' ] ] );
check( 'a name that gives one address that is not public is not-public, whatever the others are', $got['state'] === 'not-public' && count( $GLOBALS['fxCalls'] ) === $calls );
$got = $try( null, [], 'probe.local' );
check( 'a name that is no name of the public internet is no-name, and nothing is asked of it', $got['state'] === 'no-name' && count( $GLOBALS['fxCalls'] ) === $calls );

$entry = fxFile( $where2 )['probe.local'];
check( 'a try that got no answer counts: the failures in a row and the time of the first try', $entry['fails'] === 1 && $entry['success'] === 0 && $entry['first'] === $entry['tried'] );
$second = 'second.example.com';
$try( $failed( 0, 'x' ), [], $second );
$try( $failed( 0, 'x' ), [], $second );
$entry = fxFile( $where2 )[$second];
check( 'two tries that got no answer are two failures in a row, and the first is the time of the first try', $entry['fails'] === 2 && $entry['first'] < $entry['tried'] && $entry['success'] === 0 );
$try( $good(), [], $second );
$entry = fxFile( $where2 )[$second];
check( 'a try that gets an answer has no failures in a row, and the time of the answer is the time of the try', $entry['fails'] === 0 && $entry['success'] === $entry['tried'] && $entry['success'] === $clock );

echo "\nA run takes one website, on the clock of the suite\n";

[ $where3, $s3 ] = fxWorld( 'runs' );
$owner3 = $s3['sites@example.org'];
$admin3 = $s3['admin@example.org'];
$ids3 = fxSites( $where3, $owner3, [ 'one.example.com' => 'live', 'two.example.com' => 'live', 'three.example.com' => 'live', 'planned.example.com' => 'planned', 'ended.example.com' => 'ended' ] );
$nokey = fxSites( $where3, $owner3, [ 'nokey.example.com' => 'live' ], false );
$routes3 = [];

foreach( $ids3 + $nokey as $name => $siteId ) {
	$siteKey = fxKeyOf( $where3, $siteId );
	$routes3[$name] = static fn( string $url, array $options, int $t, string $h ): array => [ 'ok' => true, 'status' => 200, 'body' => fxSigned( $siteKey, $t, (string) json_encode( fxPayload( $h, $t ), JSON_UNESCAPED_SLASHES ) ), 'error' => '' ];
}

$net3 = fxNetwork( $routes3 );
$T = FX_T0 + 200000;
$hostsOf = static fn( int $from ): array => array_column( array_slice( $GLOBALS['fxCalls'], $from ), 'host' );
$mark = count( $GLOBALS['fxCalls'] );
$crm3 = fxStat( $where3, '/data/crm.sqlite' );

check( 'a run asks one website: the first of those that are live and have a key and were never tried', fxRun( $where3, $T, $net3 ) === 1 && $hostsOf( $mark ) === [ 'one.example.com' ] );
check( 'a run 119 seconds after the one before asks nobody', fxRun( $where3, $T + 119, $net3 ) === 0 );
check( 'a run 120 seconds after the one before asks the website that was never tried', fxRun( $where3, $T + 120, $net3 ) === 1 && end( $GLOBALS['fxCalls'] )['host'] === 'two.example.com' );
check( 'the next run asks the last of the three', fxRun( $where3, $T + 240, $net3 ) === 1 && end( $GLOBALS['fxCalls'] )['host'] === 'three.example.com' );
check( 'a website that is planned or ended, one that is live and has no key are not asked, and a run that finds every website asked less than 900 seconds ago asks nobody', fxRun( $where3, $T + 359, $net3 ) === 0 && fxRun( $where3, $T + 360, $net3 ) === 0 && array_diff( $hostsOf( $mark ), [ 'one.example.com', 'two.example.com', 'three.example.com' ] ) === [] );
$mark2 = count( $GLOBALS['fxCalls'] );
check( 'a website that was asked 899 seconds ago is not asked', fxRun( $where3, $T + 899, $net3 ) === 0 && $hostsOf( $mark2 ) === [] );
check( 'a website is asked anew when 900 seconds have passed: the one that is due is asked, the one tried the longest ago first', fxRun( $where3, $T + 1020, $net3 ) === 1 && $hostsOf( $mark2 ) === [ 'one.example.com' ] );
check( 'and 120 seconds later the next one that is due', fxRun( $where3, $T + 1140, $net3 ) === 1 && end( $GLOBALS['fxCalls'] )['host'] === 'two.example.com' );
$mark3 = count( $GLOBALS['fxCalls'] );
check( 'where all three are due at once a run asks one, the one that was tried the longest ago', fxRun( $where3, $T + 9000, $net3 ) === 1 && $hostsOf( $mark3 ) === [ 'three.example.com' ] && fxRun( $where3, $T + 9120, $net3 ) === 1 && fxRun( $where3, $T + 9240, $net3 ) === 1 && fxRun( $where3, $T + 9360, $net3 ) === 0 );
check( 'the file of the time of the last run is the time of the last run that was made, one that asked nobody too: that is what keeps a request that finds nothing to do from reading the database', ( static function() use ( $where3, $T, $Poll ): bool {
	$a = fxRequest( $where3 );

	return \Nino\Filesystem::getFileContent( $a, $Poll::RUN_FILE, [] ) === [ 'last' => $T + 9360 ];
} )() === true );
check( 'a run writes nothing to the database of the CRM: the file is byte for byte and time for time what it was, and no journal is left beside it', fxStat( $where3, '/data/crm.sqlite' ) === $crm3 && glob( dirname( fxPath( $where3, '/data/crm.sqlite' ) ). '/crm.sqlite-*' ) === [] );
check( 'the file of the status has the three websites that were asked and none of the others', array_keys( fxFile( $where3 ) ) === [ 'one.example.com', 'two.example.com', 'three.example.com' ] );
$queued = fxAt( $where3, $T + 20000, $net3 );
$mark4 = count( $GLOBALS['fxCalls'] );
check( 'the work a request asks for after the response is the run: one piece of work, which asks one website when it is done and none before', count( (array) ( $queued['./nino/http/after'] ?? [] ) ) === 1 && count( $GLOBALS['fxCalls'] ) === $mark4 && ( static function() use ( &$queued ): int { ( $queued['./nino/http/after'][0] )(); return 1; } )() === 1 && count( $GLOBALS['fxCalls'] ) === $mark4 + 1 );
\Nino\Modules\Crm\Db::close( $queued );

echo "\nTwo processes, a lock and a database that is held\n";

// Three processes start together and each asks for the run: each is a request that finds the run due, and the one request that is made is the one of the process that has the lock - the others find the lock taken or the file of the time of the run written
[ $where4, $s4 ] = fxWorld( 'race' );
fxSites( $where4, $s4['sites@example.org'], [ 'a.example.com' => 'live', 'b.example.com' => 'live', 'c.example.com' => 'live', 'd.example.com' => 'live', 'e.example.com' => 'live' ] );
$raced = [];

for( $round = 1; $round <= ninoRounds( 3, 20 ); $round++ ) {

	foreach( [ \Nino\Modules\CrmSites\Poll::RUN_FILE, \Nino\Modules\CrmSites\Status::FILE ] as $gone )
		@unlink( fxPath( $where4, $gone ) );

	$signals = $where4. '/private/signals-'. bin2hex( random_bytes( 4 ) );
	mkdir( $signals, 0755, true );
	$running = [];

	for( $w = 1; $w <= 3; $w++ ) {
		$process = proc_open( [ PHP_BINARY, '-d', 'error_reporting=-1', __FILE__, 'worker', $features, 'run', $where4, $signals ], [ 0 => [ 'pipe', 'r' ], 1 => [ 'pipe', 'w' ], 2 => [ 'file', $signals. '/err-'. $w, 'w' ] ], $pipes, null, [ 'NINO_ROOT' => (string) $root, 'PATH' => (string) getenv( 'PATH' ) ] );
		$running[] = [ $process, $pipes ];
	}

	$until = microtime( true ) + 120;

	while( count( (array) glob( $signals. '/up-*' ) ) < 3 && microtime( true ) < $until )
		usleep( 500 );

	touch( $signals. '/go' );
	$output = [];

	foreach( $running as [ $process, $pipes ] ) {
		fclose( $pipes[0] );
		$output[] = (string) stream_get_contents( $pipes[1] );
		fclose( $pipes[1] );
		proc_close( $process );
	}

	$raced[$round] = [ count( (array) file( $signals. '/calls' ) ), array_filter( $output, static fn( string $one ): bool => $one !== json_encode( [ 'warnings' => [] ] ) ) ];
}

check( 'three processes that ask for the run at once make one request to one website: one request in each of the rounds, and no process raised a warning or notice of PHP', array_filter( $raced, static fn( array $one ): bool => $one !== [ 1, [] ] ) === [] );
echo '        ', json_encode( array_map( static fn( array $one ): int => $one[0], $raced ) ), "\n";

$base = FX_T0 + 300000;
$net4 = fxNetwork( [] );
fxRun( $where4, $base, $net4 );

foreach( [ \Nino\Modules\CrmSites\Poll::RUN_FILE, \Nino\Modules\CrmSites\Status::FILE ] as $gone )
	@unlink( fxPath( $where4, $gone ) );

$held = fxHold( $features, $where4, 'lock' );
$files = [ fxStat( $where4, \Nino\Modules\CrmSites\Poll::RUN_FILE ), fxStat( $where4, \Nino\Modules\CrmSites\Status::FILE ) ];
[ $through, $result, $said, $asked ] = fxWaiter( $features, $where4, 'run', $base, 0, $held );
check( 'a second process that holds the lock of the run: a run does not wait for it, it is through at once and does nothing - no request, no time of the run written, no status written - and the process that held it says it did', $through === true && $result === 'ran' && $said === 'done' && $asked === 0 && $files === [ fxStat( $where4, \Nino\Modules\CrmSites\Poll::RUN_FILE ), fxStat( $where4, \Nino\Modules\CrmSites\Status::FILE ) ] );
check( 'the lock is the process\'s that held it and is free when it let go: the next run at the same time asks a website', fxRun( $where4, $base, $net4 ) === 1 );

$net4 = fxNetwork( [] );
$status = fxStat( $where4, \Nino\Modules\CrmSites\Status::FILE );
$held = fxHold( $features, $where4, 'db' );
$ran = fxRun( $where4, $base + 120, $net4, [ './crm/db/wait' => 300 ] );
$afterwards = fxStat( $where4, \Nino\Modules\CrmSites\Status::FILE );
$freed = ( static function() use ( $where4 ): bool {
	$a = fxRequest( $where4 );
	$got = \Nino\Filesystem::lockFile( $a, \Nino\Modules\CrmSites\Poll::LOCK, false );
	$got === true && \Nino\Filesystem::unlockFile( $a, \Nino\Modules\CrmSites\Poll::LOCK );

	return $got;
} )();
$said = fxRelease( $held );
check( 'a database that a second process holds exclusively: the run sets out - no request, the file of the status as it was, no warning - and the lock of the run is free', $said === 'done' && $ran === 0 && $afterwards === $status && $freed === true && ninoWarnings() === [] );
check( 'a website is not down because the CRM could not read its key: the websites have no failure in a row from that run', array_sum( array_column( fxFile( $where4 ), 'fails' ) ) === 1 );
check( 'the next run, when the database is free, asks the next website', fxRun( $where4, $base + 240, $net4 ) === 1 );

$nodb = fxWorld( 'nodb' )[0];
@unlink( fxPath( $nodb, '/data/crm.sqlite' ) );
$precondition = is_file( fxPath( $nodb, '/data/crm.sqlite' ) ) === false;
$ran = fxRun( $nodb, $base, $net4 );
check( 'a project that has no database of the CRM yet makes none in a run: no request and no file', $precondition === true && $ran === 0 && is_file( fxPath( $nodb, '/data/crm.sqlite' ) ) === false );

echo "\nA website that stays down is a finding of the report\n";

[ $where5, $s5 ] = fxWorld( 'down' );
$owner5 = $s5['sites@example.org'];
$solo = 'solo.example.com';
$ids5 = fxSites( $where5, $owner5, [ $solo => 'live' ] );
$key5 = fxKeyOf( $where5, $ids5[$solo] );
$T5 = FX_T0 + 400000;
$dead = fxNetwork( [] );
$alive = fxNetwork( [ $solo => static fn( string $url, array $options, int $t, string $h ): array => [ 'ok' => true, 'status' => 200, 'body' => fxSigned( $key5, $t, (string) json_encode( fxPayload( $h, $t ), JSON_UNESCAPED_SLASHES ) ), 'error' => '' ] ] );
$words = [ 'de_DE' => (array) include $source. '/Findings/text/de_DE.php', 'en_US' => (array) include $source. '/Findings/text/en_US.php' ];

foreach( [ 0, 900, 1800 ] as $at )
	fxRun( $where5, $T5 + $at, $dead );

check( 'after three tries that got no answer in 1800 seconds the report has no finding of the package: a website is not down for that', fxFindings( $where5, $T5 + 1800 ) === [] && fxFile( $where5 )[$solo]['fails'] === 3 );
check( 'one second short of 2700 seconds since the first try is no finding yet', fxFindings( $where5, $T5 + 2699 ) === [] );
$found = fxFindings( $where5, $T5 + 2700 );
check( 'at 2700 seconds with three failures in a row the report has one finding of the package: the host as its key, rank 3, no event - and none for the network, which is a single website', array_keys( $found ) === [ 'crm-sites:'. $solo ] && $found['crm-sites:'. $solo]['rank'] === 3 && $found['crm-sites:'. $solo]['event'] === false );
check( 'the sentence names the host, in the language of the request, from the words of the package', ( $found['crm-sites:'. $solo]['text'] ?? '' ) === strtr( $words['de_DE']['down'], [ '%host' => $solo, '%minutes' => '45' ] ) && fxFindings( $where5, $T5 + 2700, 'en_US' )['crm-sites:'. $solo]['text'] === strtr( $words['en_US']['down'], [ '%host' => $solo, '%minutes' => '45' ] )
	&& $words['de_DE']['down'] !== $words['en_US']['down'] && array_keys( $words['de_DE'] ) === array_keys( $words['en_US'] ) && array_filter( array_merge( $words['de_DE'], $words['en_US'] ), static fn( string $word ): bool => $word === '' ) === [] );
check( 'an answer ends the failures in a row: the run that gets one at 2700 seconds takes the finding away', fxRun( $where5, $T5 + 2700, $alive ) === 1 && fxFindings( $where5, $T5 + 2700 ) === [] );
foreach( [ 3600, 4500, 5400 ] as $at )
	fxRun( $where5, $T5 + $at, $dead );
check( 'the time is counted from the last answer, not from the first try: three failures in a row after an answer are no finding until 2700 seconds after the answer', fxFindings( $where5, $T5 + 5399 ) === [] && array_keys( fxFindings( $where5, $T5 + 5400 ) ) === [ 'crm-sites:'. $solo ] );

/*	One run at a time with the website answering a status that has what $over changes of a valid one: the state it ends in	*/
$report = static function( string $name, array $over, int $at ) use ( $where5, $solo, $key5 ): string {

	$route = [ $solo => static fn( string $url, array $options, int $t, string $h ): array => [ 'ok' => true, 'status' => 200, 'body' => fxSigned( $key5, $t, (string) json_encode( fxPayload( $h, $t, $over ), JSON_UNESCAPED_SLASHES ) ), 'error' => '' ] ];
	fxRun( $where5, $at, fxNetwork( $route ) );

	return (string) fxFile( $where5 )[$solo]['state'];
};
check( 'a website that reports a warning of its own is a finding of rank 2 with its host as the key', $report( 'warning', [ 'rank' => 2, 'findings' => [ [ 'key' => 'disk', 'rank' => 2 ] ] ], $T5 + 6300 ) === 'warning' && ( fxFindings( $where5, $T5 + 6300 )['crm-sites:'. $solo]['rank'] ?? 0 ) === 2
	&& ( fxFindings( $where5, $T5 + 6300 )['crm-sites:'. $solo]['text'] ?? '' ) === strtr( $words['de_DE']['warning'], [ '%host' => $solo ] ) );
check( 'a website that reports an error of its own is the same finding of rank 2: the CRM reports what it does not run as a warning', $report( 'error', [ 'rank' => 3, 'findings' => [ [ 'key' => 'backup-failed', 'rank' => 3 ] ] ], $T5 + 7200 ) === 'error' && ( fxFindings( $where5, $T5 + 7200 )['crm-sites:'. $solo]['rank'] ?? 0 ) === 2 );
check( 'a website that reports a notice, or maintenance, or nothing is no finding', $report( 'notice', [ 'rank' => 1, 'findings' => [ [ 'key' => 'disk', 'rank' => 1 ] ] ], $T5 + 8100 ) === 'notice' && fxFindings( $where5, $T5 + 8100 ) === []
	&& $report( 'maintenance', [ 'maintenance' => true, 'rank' => 3, 'findings' => [ [ 'key' => 'disk', 'rank' => 3 ] ] ], $T5 + 9000 ) === 'maintenance' && fxFindings( $where5, $T5 + 9000 ) === [] );
check( 'the findings of the packages of the website that are the ones of crm-sites do not count for its rank: a CRM that is asked reports the websites it asks, and a rank that came from them is no rank of its own', $report( 'crm', [ 'rank' => 3, 'findings' => [ [ 'key' => 'crm-sites:other.example.com', 'rank' => 3 ] ] ], $T5 + 9900 ) === 'ok'
	&& fxFile( $where5 )[$solo]['rank'] === 0 && fxFile( $where5 )[$solo]['findings'] === [ [ 'key' => 'crm-sites:other.example.com', 'rank' => 3 ] ] && fxFindings( $where5, $T5 + 9900 ) === [] );
check( 'and the rank of what is left is its rank: the findings of crm-sites next to one of rank 2 are the rank 2', $report( 'mixed', [ 'rank' => 3, 'findings' => [ [ 'key' => 'crm-sites:other.example.com', 'rank' => 3 ], [ 'key' => 'disk', 'rank' => 2 ] ] ], $T5 + 10800 ) === 'warning' && fxFile( $where5 )[$solo]['rank'] === 2 );
check( 'an answer with a rank and no findings has the rank it says: the report of a website that could not work its findings out', $report( 'bare', [ 'rank' => 3, 'findings' => [] ], $T5 + 11700 ) === 'error' );

$report( 'fail', [], $T5 + 12600 );
foreach( [ 13500, 14400, 15300 ] as $at )
	fxRun( $where5, $T5 + $at, $dead );

check( 'before the website is ended it is a finding: down for three tries and 2700 seconds', array_keys( fxFindings( $where5, $T5 + 15300 ) ) === [ 'crm-sites:'. $solo ] );
fxBody( $where5, $owner5, 'crm-sites/save', [ 'id' => $ids5[$solo], 'state' => 'ended' ] );
fxRun( $where5, $T5 + 15420, $dead );
check( 'a website that is ended is no finding, and what it reported stays in the file for the list: the run that has nobody to ask brings the file to the directory', fxFindings( $where5, $T5 + 15420 ) === [] && ( fxFile( $where5 )[$solo]['live'] ?? null ) === false && ( fxFile( $where5 )[$solo]['state'] ?? '' ) === 'unreachable' );
fxBody( $where5, $owner5, 'crm-sites/delete', [ 'id' => $ids5[$solo] ] );
fxRun( $where5, $T5 + 15540, $dead );
check( 'a website that is deleted is gone from the file of the status at the next run', fxFile( $where5 ) === [] );

echo "\nAll websites at once\n";

[ $where6, $s6 ] = fxWorld( 'network' );
$owner6 = $s6['sites@example.org'];
$ids6 = fxSites( $where6, $owner6, [ 'a.example.com' => 'live', 'b.example.com' => 'live' ] );
$T6 = FX_T0 + 500000;

foreach( [ 0, 120, 900, 1020, 1800, 1920 ] as $at )
	fxRun( $where6, $T6 + $at, $dead );

check( 'two websites of which one has been down for 2700 seconds and the other for 2699: the first has its finding of its own, and there is none for the network', array_keys( fxFindings( $where6, $T6 + 2819 ) ) === [ 'crm-sites:a.example.com' ] );
$found = fxFindings( $where6, $T6 + 2820 );
check( 'two websites that are both down are one finding of rank 3, crm-sites:network, in place of one for each', array_keys( $found ) === [ 'crm-sites:network' ] && $found['crm-sites:network']['rank'] === 3 && $found['crm-sites:network']['event'] === false && $found['crm-sites:network']['text'] === $words['de_DE']['network'] && fxFindings( $where6, $T6 + 2820, 'en_US' )['crm-sites:network']['text'] === $words['en_US']['network'] );
$ids6 += fxSites( $where6, $owner6, [ 'c.example.com' => 'live' ] );
$key6 = fxKeyOf( $where6, $ids6['c.example.com'] );
fxRun( $where6, $T6 + 2940, fxNetwork( [ 'c.example.com' => static fn( string $url, array $options, int $t, string $h ): array => [ 'ok' => true, 'status' => 200, 'body' => fxSigned( $key6, $t, (string) json_encode( fxPayload( $h, $t ), JSON_UNESCAPED_SLASHES ) ), 'error' => '' ] ] ) );
check( 'a third website that answers: two of three are down, and each has its own finding, none for the network', array_keys( fxFindings( $where6, $T6 + 2940 ) ) === [ 'crm-sites:a.example.com', 'crm-sites:b.example.com' ] );

echo "\nAll websites down, but not for the network\n";

$combos = [ 'invalid and invalid' => [ 'invalid', 'invalid', false ], 'invalid and unreachable' => [ 'invalid', 'unreachable', false ], 'redirect and not-public' => [ 'redirect', 'not-public', false ], 'unreachable and no-name' => [ 'unreachable', 'no-name', true ], 'unreachable and unreachable' => [ 'unreachable', 'unreachable', true ] ];

foreach( $combos as $why => [ $first, $second, $network ] ) {

	[ $whereN ] = fxWorld( 'kind' );
	$a = fxRequest( $whereN );
	$directory = [ 'n1.example.com' => 'live', 'n2.example.com' => 'live' ];

	foreach( [ 'n1.example.com' => $first, 'n2.example.com' => $second ] as $hostN => $stateN )
		foreach( [ 0, 900, 1800, 2700 ] as $at )
			\Nino\Modules\CrmSites\Status::record( $a, $hostN, true, [ 'state' => $stateN, 'detail' => '' ], $T5 + $at, $directory );

	check( "two websites that are down as $why: ". ( $network === true ? 'one finding for the network' : 'a finding for each host and none for the network' ), array_keys( fxFindings( $whereN, $T5 + 2700 ) ) === ( $network === true ? [ 'crm-sites:network' ] : [ 'crm-sites:n1.example.com', 'crm-sites:n2.example.com' ] ) );
}

echo "\nThe key of a finding and its sentence\n";

[ $where7, $s7 ] = fxWorld( 'long' );
$longs = [ 110 => fxHost( 110 ), 111 => fxHost( 111 ), 253 => fxHost( 253 ) ];
$a = fxRequest( $where7 );
$directory = array_fill_keys( array_merge( array_values( $longs ), [ 'fine.example.com' ] ), 'live' );

foreach( $longs as $host7 )
	foreach( [ 0, 900, 1800 ] as $at ) {
		\Nino\Modules\CrmSites\Status::record( $a, $host7, true, [ 'state' => 'unreachable', 'detail' => '' ], $T5 + $at, $directory );
	}

\Nino\Modules\CrmSites\Status::record( $a, 'fine.example.com', true, [ 'state' => 'ok', 'detail' => '' ], $T5 + 1800, $directory );
$found = fxFindings( $where7, $T5 + 2700 );
$directory['two.example.com'] = 'live';

foreach( [ 0, 2800 ] as $at )
	\Nino\Modules\CrmSites\Status::record( $a, 'two.example.com', true, [ 'state' => 'unreachable', 'detail' => '' ], $T5 + $at, $directory );

check( 'two tries that got no answer in 2800 seconds are no finding: three failures in a row are what it takes, however long the time is', isset( fxFindings( $where7, $T5 + 2800 )['crm-sites:two.example.com'] ) === false && count( fxFindings( $where7, $T5 + 2800 ) ) === 3 );
$short = static fn( string $host ): string => 'crm-sites:'. substr( hash( 'sha256', $host ), 0, 16 );
check( 'a host of 110 characters is the key of the finding as it is: the key is 120 characters, the most the report takes', strlen( 'crm-sites:'. $longs[110] ) === 120 && isset( $found['crm-sites:'. $longs[110]] ) === true );
check( 'a host that makes the key longer than 120 characters is keyed by the first 16 hexadecimal characters of the hash of the host - and the report has the finding, which it would drop with the key as it is', isset( $found[$short( $longs[111] )], $found[$short( $longs[253] )] ) === true && count( $found ) === 3 && isset( $found['crm-sites:'. $longs[111]] ) === false );
check( 'every sentence is there, none empty, none longer than the report takes, and a host that is long is cut in it', array_filter( $found, static fn( array $finding ): bool => $finding['text'] === '' || mb_strlen( $finding['text'] ) > 300 ) === [] && str_contains( $found[$short( $longs[253] )]['text'], substr( $longs[253], 0, 90 ) ) === true && str_contains( $found[$short( $longs[253] )]['text'], $longs[253] ) === false );

echo "\nMaintenance, a warning that lasts and a run that fails\n";

[ $where10 ] = fxWorld( 'lasting' );
$a = fxRequest( $where10 );
$T10 = FX_T0 + 800000;
$names10 = [ 'maint.example.com', 'warn.example.com', 'fine.example.com', 'also.example.com' ];
$directory = array_fill_keys( $names10, 'live' );
$stateOf = static fn( string $state, int $rank, array $findings ): array => [ 'state' => $state, 'detail' => '', 'data' => [ 'maintenance' => $state === 'maintenance', 'nino' => null, 'php' => null, 'rank' => $rank, 'findings' => $findings, 'facts' => array_fill_keys( FX_FACTS, null ), 'features' => [] ] ];
$record = static function( string $host, array $outcome, int $at ) use ( &$a, $directory ): void {
	\Nino\Modules\CrmSites\Status::record( $a, $host, true, $outcome, $at, $directory );
};

foreach( [ 0, 900, 1800, 2700, 3600 ] as $at ) {
	$record( 'maint.example.com', $stateOf( 'maintenance', 3, [ [ 'key' => 'disk', 'rank' => 3 ] ] ), $T10 + $at );
	$record( 'fine.example.com', $stateOf( 'ok', 0, [] ), $T10 + $at );
}

check( 'a website in maintenance is no failure: runs that find it in maintenance for more than 2700 seconds leave the failures in a row at 0 and make no finding', fxFile( $where10 )['maint.example.com']['fails'] === 0 && fxFindings( $where10, $T10 + 3600 ) === [] );

$record( 'warn.example.com', $stateOf( 'warning', 2, [ [ 'key' => 'disk', 'rank' => 2 ] ] ), $T10 );
$record( 'warn.example.com', [ 'state' => 'unreachable', 'detail' => '' ], $T10 + 900 );
$keys = static fn( int $at ): array => array_map( static fn( array $finding ): int => $finding['rank'], array_filter( fxFindings( $where10, $at ), static fn( array $finding ): bool => str_contains( $finding['key'], 'warn.example.com' ) ) );
check( 'a website whose last answer was a warning keeps its finding of rank 2 through a try that got no answer: the report would take it for solved and say it anew when it came back', $keys( $T10 + 900 ) === [ 'crm-sites:warn.example.com' => 2 ] );
$record( 'warn.example.com', [ 'state' => 'unreachable', 'detail' => '' ], $T10 + 1800 );
check( 'and after two failures too: it is the last answer that counts, until three failures and 2700 seconds since it are there', $keys( $T10 + 2699 ) === [ 'crm-sites:warn.example.com' => 2 ] );
$record( 'warn.example.com', [ 'state' => 'unreachable', 'detail' => '' ], $T10 + 2700 );
check( 'with three failures in a row and 2700 seconds since the answer the finding is the one of rank 3, the same key', $keys( $T10 + 2700 ) === [ 'crm-sites:warn.example.com' => 3 ] );
$record( 'warn.example.com', $stateOf( 'ok', 0, [] ), $T10 + 3600 );
check( 'a new answer with no warning takes the finding away', $keys( $T10 + 3600 ) === [] );

$record( 'warn.example.com', $stateOf( 'error', 3, [ [ 'key' => 'backup-failed', 'rank' => 3 ] ] ), $T10 + 4500 );
check( 'a warning that came as an error is the same finding of rank 2, and a failure after it does not take it away', $keys( $T10 + 4500 ) === [ 'crm-sites:warn.example.com' => 2 ] );

// Two websites that both had a warning and are both down: the finding of the network is made in place of the two of rank 3, and the findings of rank 2 stay
[ $where11 ] = fxWorld( 'lasting-network' );
$a = fxRequest( $where11 );
$directory = [ 'w1.example.com' => 'live', 'w2.example.com' => 'live' ];

foreach( [ 'w1.example.com', 'w2.example.com' ] as $host11 ) {
	\Nino\Modules\CrmSites\Status::record( $a, $host11, true, $stateOf( 'warning', 2, [ [ 'key' => 'disk', 'rank' => 2 ] ] ), $T10, $directory );

	foreach( [ 900, 1800, 2700 ] as $at )
		\Nino\Modules\CrmSites\Status::record( $a, $host11, true, [ 'state' => 'unreachable', 'detail' => '' ], $T10 + $at, $directory );
}

$found = fxFindings( $where11, $T10 + 2700 );
check( 'where all websites are down at once the finding of the network stays alone at rank 3, and the findings of rank 2 of the websites whose last answer was a warning stay beside it', array_map( static fn( array $finding ): int => $finding['rank'], $found ) === [ 'crm-sites:network' => 3, 'crm-sites:w1.example.com' => 2, 'crm-sites:w2.example.com' => 2 ] );

// A run whose work throws: the time of the run is written before the work, so that the next request does not run anew within the gap
[ $where12, $s12 ] = fxWorld( 'throws' );
fxSites( $where12, $s12['sites@example.org'], [ 'boom.example.com' => 'live' ] );
$T12 = FX_T0 + 900000;
$throwing = fxNetwork( [ 'boom.example.com' => static function(): array {
	throw new \RuntimeException( 'the network of the suite is out' );
} ] );
ninoWarnings();
$asked = fxRun( $where12, $T12, $throwing );
$raised = ninoWarnings();
check( 'a run whose work throws raises one warning of php and is not thrown out of', $asked === 1 && count( $raised ) === 1 );
$after = fxRequest( $where12, null, [ \Nino\Modules\CrmSites\Clock::NOW => $T12 + 119 ] );
$later = fxRequest( $where12, null, [ \Nino\Modules\CrmSites\Clock::NOW => $T12 + 120 ] );
check( 'and it has written the time of the run: a request 119 seconds later does not ask for another, one at 120 does', \Nino\Filesystem::getFileContent( $after, \Nino\Modules\CrmSites\Poll::RUN_FILE, [] ) === [ 'last' => $T12 ] && count( (array) ( $after['./nino/http/after'] ?? [] ) ) === 0 && count( (array) ( $later['./nino/http/after'] ?? [] ) ) === 1 );
check( 'the lock of the run is free after a run that threw', ( static function() use ( $where12 ): bool {
	$a = fxRequest( $where12 );
	$got = \Nino\Filesystem::lockFile( $a, \Nino\Modules\CrmSites\Poll::LOCK, false );
	$got === true && \Nino\Filesystem::unlockFile( $a, \Nino\Modules\CrmSites\Poll::LOCK );

	return $got;
} )() === true );

echo "\nA CRM that is asked for its status itself\n";

// The website is the CRM: it has a website of its own in its directory, which it asks for its status as it asks every other. The websites it reports of are findings of its report, and its answer carries them; its rank for itself must not come from them
[ $where8, $s8 ] = fxWorld( 'loop' );
$owner8 = $s8['sites@example.org'];
$ids8 = fxSites( $where8, $owner8, [ 'gone.example.com' => 'live', 'self.example.com' => 'planned' ] );
$own8 = fxKey( $where8 );
fxExec( $where8, 'UPDATE sites SET status_key = :key WHERE id = :id', [ 'key' => $own8, 'id' => $ids8['self.example.com'] ] );
$T8 = FX_T0 + 600000;
$gone8 = fxKeyOf( $where8, $ids8['gone.example.com'] );
$up8 = fxNetwork( [ 'gone.example.com' => static fn( string $url, array $options, int $t, string $h ): array => [ 'ok' => true, 'status' => 200, 'body' => fxSigned( $gone8, $t, (string) json_encode( fxPayload( $h, $t ), JSON_UNESCAPED_SLASHES ) ), 'error' => '' ] ] );

foreach( [ 0, 900, 1800 ] as $at )
	fxRun( $where8, $T8 + $at, $dead );

$net8 = fxNetwork( [ 'self.example.com' => $where8 ] );
$at8 = $T8 + 2700;
check( 'the CRM that has a website down has a finding in its report', array_keys( fxFindings( $where8, $at8 ) ) === [ 'crm-sites:gone.example.com' ] );
fxBody( $where8, $owner8, 'crm-sites/save', [ 'id' => $ids8['self.example.com'], 'state' => 'live' ] );
$url8 = \Nino\Modules\CrmSites\Answer::url( 'self.example.com', $own8, $at8 );
[ $status8, $body8 ] = fxAsk( $where8, $url8 );
$said = (array) json_decode( (string) substr( $body8, (int) strpos( $body8, "\n" ) + 1 ), true );
check( 'the answer of that CRM to a signed request has the rank 3 and the finding of the website that is down: what the loop would be made of', $status8 === 200 && ( $said['rank'] ?? 0 ) === 3 && in_array( 'crm-sites:gone.example.com', array_column( (array) ( $said['findings'] ?? [] ), 'key' ), true ) === true );
$a = fxAt( $where8, $at8, $net8 );
$got = \Nino\Modules\CrmSites\Poll::fetch( $a, $ids8['self.example.com'] );
\Nino\Modules\Crm\Db::close( $a );
check( 'the CRM that asks itself is ok: the rank that comes from the websites it asks is not counted, and the finding is shown as the finding it is', is_array( $got ) === true && $got['state'] === 'ok' && $got['rank'] === 0 && $got['findings'] === [ 'crm-sites:gone.example.com' ] );
check( 'and it has no finding of its own for it: the one for the website that is down is the one the report has', array_keys( fxFindings( $where8, $at8 ) ) === [ 'crm-sites:gone.example.com' ] );
fxRun( $where8, $at8, $up8 );
$a = fxAt( $where8, $at8 + 600, $net8 );
$got = \Nino\Modules\CrmSites\Poll::fetch( $a, $ids8['self.example.com'] );
\Nino\Modules\Crm\Db::close( $a );
check( 'when the website is back the CRM that asks itself stays ok and no finding is left: nothing holds a rank in a loop', fxFindings( $where8, $at8 + 600 ) === [] && is_array( $got ) === true && $got['state'] === 'ok' );

echo "\nThe action that fetches one website\n";

[ $where9, $s9 ] = fxWorld( 'action' );
$admin9 = $s9['admin@example.org'];
$owner9 = $s9['sites@example.org'];
$reader9 = $s9['crm@example.org'];
$ids9 = fxSites( $where9, $owner9, [ 'act.example.com' => 'live', 'plan.example.com' => 'planned' ] );
$none9 = fxSites( $where9, $owner9, [ 'nokey.example.com' => 'live' ], false );
$key9 = [ 'act.example.com' => fxKeyOf( $where9, $ids9['act.example.com'] ), 'plan.example.com' => fxKeyOf( $where9, $ids9['plan.example.com'] ) ];
$T9 = FX_T0 + 700000;
$versions = [ 'nino' => '0.0.1', 'php' => '5.6.0' ];

/*	The websites of the action: they answer a status with the versions the pins give them	*/
$net9 = static function( array $over = [] ) use ( $key9 ): array {

	$routes = [];

	foreach( $key9 as $name => $siteKey )
		$routes[$name] = static fn( string $url, array $options, int $t, string $h ): array => [ 'ok' => true, 'status' => 200, 'body' => fxSigned( $siteKey, $t, (string) json_encode( fxPayload( $h, $t, $over ), JSON_UNESCAPED_SLASHES ) ), 'error' => '' ];

	return fxNetwork( $routes );
};
$at9 = static fn( int $at, array $over = [], array $more = [] ): array => [ 'set' => [ \Nino\Modules\CrmSites\Clock::NOW => $at ] + $net9( $over ) + $more ];
$fetch = 'crm-sites/fetch';
$mark = count( $GLOBALS['fxCalls'] );

check( 'an account that holds the permission of the CRM and none of the panel is refused: 403 not_allowed, and nothing is asked of the website', fxAnswer( $where9, $reader9, $fetch, [ 'id' => $ids9['act.example.com'] ], $at9( $T9 ) ) === '403 not_allowed' && count( $GLOBALS['fxCalls'] ) === $mark );
check( 'a post without the token of the session, or with one that is none, is refused: 403 csrf, and nothing is asked', fxAnswer( $where9, $owner9, $fetch, [ 'id' => $ids9['act.example.com'] ], [ 'token' => '' ] + $at9( $T9 ) ) === '403 csrf' && fxAnswer( $where9, $owner9, $fetch, [ 'id' => $ids9['act.example.com'] ], [ 'token' => 'nonsense' ] + $at9( $T9 ) ) === '403 csrf'
	&& count( $GLOBALS['fxCalls'] ) === $mark );
check( 'an id that is none is 400 crm_sites_id, one that is nobody\'s 404 crm_sites_unknown, a website that has no key 409 crm_sites_no_key - and nothing is asked', fxAnswer( $where9, $owner9, $fetch, [ 'id' => 'abc' ], $at9( $T9 ) ) === '400 crm_sites_id' && fxAnswer( $where9, $owner9, $fetch, [ 'id' => 0 ], $at9( $T9 ) ) === '400 crm_sites_id'
	&& fxAnswer( $where9, $owner9, $fetch, [], $at9( $T9 ) ) === '400 crm_sites_id' && fxAnswer( $where9, $owner9, $fetch, [ 'id' => 99999 ], $at9( $T9 ) ) === '404 crm_sites_unknown'
	&& fxAnswer( $where9, $owner9, $fetch, [ 'id' => $none9['nokey.example.com'] ], $at9( $T9 ) ) === '409 crm_sites_no_key' && count( $GLOBALS['fxCalls'] ) === $mark );

[ $status, $body, $a ] = fxPost( $where9, $owner9, $fetch, [ 'id' => $ids9['act.example.com'] ], $at9( $T9, $versions ) );
check( 'a fetch asks the website and answers its id, its new status and the versions of this site - and nothing else', $status === 200 && array_keys( $body ) === [ 'id', 'status', 'own' ] && $body['id'] === $ids9['act.example.com'] && $body['status']['state'] === 'ok' && $body['status']['tried'] === $T9 && $body['own'] === \Nino\Modules\CrmSites\Status::own() );
check( 'it asks with the limit of the package: five seconds, and the size of an answer', ( static function() use ( $mark ): bool {
	$call = (array) end( $GLOBALS['fxCalls'] );

	return count( $GLOBALS['fxCalls'] ) === $mark + 1 && ( $call['options']['timeout'] ?? 0 ) === 5 && ( $call['options']['maxBytes'] ?? 0 ) === 16384;
} )() === true );
check( 'the status the action answers is the one the file keeps', $body['status'] === \Nino\Modules\CrmSites\Status::view( fxFile( $where9 )['act.example.com'] ?? null, \Nino\Modules\CrmSites\Status::own() ) );
check( 'the action is not one of those that only read: the endpoint drops the page cache after it, as after a write; the two lists are', ( \Nino\Modules\Crm\Api::actions( $a )[$fetch]['reads'] ?? null ) === false && ( \Nino\Modules\Crm\Api::actions( $a )['crm-sites/list']['reads'] ?? null ) === true && ( \Nino\Modules\Crm\Api::actions( $a )['crm-sites/client']['reads'] ?? null ) === true );

[ $status, $body, , $headers ] = fxPost( $where9, $owner9, $fetch, [ 'id' => $ids9['act.example.com'] ], $at9( $T9 + 59 ) );
check( 'a website that was asked 59 seconds ago is not asked: 429 crm_sites_fetch_soon, and the time to wait is the time that has to pass', $status === 429 && $body['code'] === 'crm_sites_fetch_soon' && ( $headers['Retry-After'] ?? '' ) === (string) \Nino\Modules\CrmSites\Poll::GAP_FETCH && count( $GLOBALS['fxCalls'] ) === $mark + 1 && fxFile( $where9 )['act.example.com']['tried'] === $T9 );
check( 'at 60 seconds it is asked', fxAnswer( $where9, $owner9, $fetch, [ 'id' => $ids9['act.example.com'] ], $at9( $T9 + 60 ) ) === '200 -' && count( $GLOBALS['fxCalls'] ) === $mark + 2 );
check( 'the gap of 900 seconds of the run is no gap of the action: a website that a run asked 70 seconds ago is asked', fxRun( $where9, $T9 + 1000, $net9() ) === 1 && fxAnswer( $where9, $admin9, $fetch, [ 'id' => $ids9['act.example.com'] ], $at9( $T9 + 1070 ) ) === '200 -' );
check( 'a website that is planned is asked as well - the key is tried before the website goes live - and the file says it is not live: no run asks it and no finding is made of it', fxAnswer( $where9, $owner9, $fetch, [ 'id' => $ids9['plan.example.com'] ], $at9( $T9 + 1100 ) ) === '200 -' && fxFile( $where9 )['plan.example.com']['live'] === false && fxFile( $where9 )['plan.example.com']['state'] === 'ok' );

$held = fxHold( $features, $where9, 'lock' );
[ $through, $result, $said, $asked ] = fxWaiter( $features, $where9, 'fetch', $T9 + 2000, $ids9['act.example.com'], $held );
check( 'while a run or another fetch holds the lock a fetch does not wait for it: it is through at once, refused as busy, and asks nobody', $through === true && $result === 'busy' && $said === 'done' && $asked === 0 );
$status = 0;
$body = [];
$headers = [];

if( $through === true ) {
	$held = fxHold( $features, $where9, 'lock' );
	$mark = count( $GLOBALS['fxCalls'] );
	[ $status, $body, , $headers ] = fxPost( $where9, $owner9, $fetch, [ 'id' => $ids9['act.example.com'] ], $at9( $T9 + 2000 ) );
	$said = fxRelease( $held );
}

check( 'the action answers it so: 503 crm_sites_fetch_busy with the time to wait, and nothing is asked', $said === 'done' && $status === 503 && ( $body['code'] ?? '' ) === 'crm_sites_fetch_busy' && ( $headers['Retry-After'] ?? '' ) === '5' && count( $GLOBALS['fxCalls'] ) === $mark );
check( 'and when the lock is free it is asked', fxAnswer( $where9, $owner9, $fetch, [ 'id' => $ids9['act.example.com'] ], $at9( $T9 + 2000 ) ) === '200 -' );

$held = fxHold( $features, $where9, 'db' );
$mark = count( $GLOBALS['fxCalls'] );
$statusFile = fxStat( $where9, \Nino\Modules\CrmSites\Status::FILE );
[ $dbStatus ] = fxPost( $where9, $owner9, $fetch, [ 'id' => $ids9['act.example.com'] ], $at9( $T9 + 3000, [], [ './crm/db/wait' => 300 ] ) );
$direct = fxAt( $where9, $T9 + 3000, $net9(), [ './crm/db/wait' => 300 ] );
$busy = null;

try {
	\Nino\Modules\CrmSites\Poll::fetch( $direct, $ids9['act.example.com'] );
}
catch( \PDOException $e ) {
	$busy = \Nino\Modules\Crm\Db::occupied( $e );
}

$said = fxRelease( $held );
check( 'while a second process holds the database the key cannot be read: the endpoint answers 503, and the method that reads the key throws the failure of a held database for the endpoint to answer - nothing is asked, nothing is written', $said === 'done' && $dbStatus === 503 && $busy === true
	&& count( $GLOBALS['fxCalls'] ) === $mark && $statusFile === fxStat( $where9, \Nino\Modules\CrmSites\Status::FILE ) );
check( 'the lock of the run is free after it', ( static function() use ( $where9 ): bool {
	$a = fxRequest( $where9 );
	$got = \Nino\Filesystem::lockFile( $a, \Nino\Modules\CrmSites\Poll::LOCK, false );
	$got === true && \Nino\Filesystem::unlockFile( $a, \Nino\Modules\CrmSites\Poll::LOCK );

	return $got;
} )() === true );

echo "\nWhat the lists carry for the surface\n";

$list = fxBody( $where9, $s9['crm@example.org'], 'crm-sites/list' );
$sites9 = array_column( $list['sites'] ?? [], null, 'host' );
$shape = [ 'state', 'since', 'tried', 'success', 'detail', 'nino', 'php', 'rank', 'findings', 'facts', 'maintenance', 'older' ];
check( 'every website in the list has a status of the same shape: the state, when it began, the last try, the last answer, the detail, the versions, the rank, the keys of the findings, the facts, the maintenance switch and whether each version is older than this site\'s - and no key and no feature', count( $sites9 ) === 3
	&& array_filter( $sites9, static fn( array $site ): bool => is_array( $site['status'] ?? null ) === false || array_keys( $site['status'] ) !== $shape ) === [] && array_keys( $list ) === [ 'sites', 'limit', 'can', 'own' ] );
check( 'the list has the versions of this site once', $list['own'] === [ 'nino' => \Nino\Modules\CrmSites\Answer::version( \Nino\VERSION ), 'php' => \Nino\Modules\CrmSites\Answer::version( PHP_VERSION ) ] );
check( 'a website that was never asked has the state never and no time at all, and no version', ( $sites9['nokey.example.com']['status'] ?? [] ) === [ 'state' => 'never', 'since' => 0, 'tried' => 0, 'success' => 0, 'detail' => '', 'nino' => null, 'php' => null, 'rank' => 0, 'findings' => [], 'facts' => array_fill_keys( FX_FACTS, null ), 'maintenance' => false, 'older' => [ 'nino' => false, 'php' => false ] ] );
$one = $sites9['act.example.com']['status'] ?? [];
check( 'a website that was asked has its state, the time of its last try and of its last answer, and the versions it said', ( $one['state'] ?? '' ) === 'ok' && $one['tried'] === $T9 + 2000 && $one['success'] === $one['tried'] && $one['since'] === $T9 && $one['detail'] === '' && $one['nino'] === fxPayload( 'x', 0 )['nino'] && $one['php'] === fxPayload( 'x', 0 )['php'] );
check( 'the client of a website and its status are in the list of the websites of a client as well, with the versions of this site', ( static function() use ( $where9, $s9, $sites9 ): bool {
	$mine = fxBody( $where9, $s9['crm@example.org'], 'crm-sites/client', [ 'client_id' => $sites9['act.example.com']['client_id'] ] );

	return array_keys( $mine ) === [ 'client', 'sites', 'limit', 'can', 'own' ] && array_column( $mine['sites'], 'status', 'host' ) === array_column( $sites9, 'status', 'host' ) && $mine['own'] === \Nino\Modules\CrmSites\Status::own();
} )() === true );

$own = \Nino\Modules\CrmSites\Status::own();
$clock = $T9 + 5000;
$older = static function( array $over ) use ( $where9, $ids9, $net9, &$clock ): array {

	$clock += 100;
	$a = fxAt( $where9, $clock, $net9( $over ) );
	$status = \Nino\Modules\CrmSites\Poll::fetch( $a, $ids9['plan.example.com'] );
	\Nino\Modules\Crm\Db::close( $a );

	return is_array( $status ) === true ? $status['older'] : [];
};
check( 'a version is older than the one of this site when it is, by the comparison of versions: a lower one is, the same one is not, a higher one is not', $older( [ 'nino' => '0.0.1', 'php' => '5.6.0' ] ) === [ 'nino' => true, 'php' => true ] && $older( [ 'nino' => $own['nino'], 'php' => $own['php'] ] ) === [ 'nino' => false, 'php' => false ]
	&& $older( [ 'nino' => '999.0.0', 'php' => '999.0.0' ] ) === [ 'nino' => false, 'php' => false ] && $older( [ 'nino' => '0.0.1', 'php' => '999.0.0' ] ) === [ 'nino' => true, 'php' => false ] );
check( 'a version that is none - null, or one that does not begin with a number - is not older', $older( [ 'nino' => null, 'php' => 'abc' ] ) === [ 'nino' => false, 'php' => false ] );
check( 'a release of the version of this site is not older than it, and a version that carries a suffix of a pre-release is older than the release', ( static function() use ( $older, $own ): bool {
	$release = (string) preg_replace( '/-.*$/', '', (string) $own['nino'] );

	return $older( [ 'nino' => $release ] )['nino'] === false && $older( [ 'nino' => $release. '-dev' ] )['nino'] === ( version_compare( $release. '-dev', (string) $own['nino'] ) < 0 );
} )() === true );

echo "\nThe key, the file of the status and the words\n";

$everything = array_merge( [ $list, fxBody( $where9, $owner9, 'crm-sites/list' ) ], [ $body ?? [] ] );
check( 'no answer of the package carries a key of a website: not the lists, not the answer of the action - and not the word of the column', array_filter( array_keys( $key9 ), static fn( string $name ): bool => str_contains( (string) json_encode( $everything ), $key9[$name] ) === true ) === [] && str_contains( (string) json_encode( $everything ), 'status_key' ) === false );
check( 'no file of the project holds a key but the database of the CRM: not the file of the status, not the file of the time of the run, not the log of the activity.', array_filter( $key9, static fn( string $siteKey ): bool => fxFound( $where9, $siteKey ) !== [] ) === [] );
check( 'the file of the status holds no sentence of a website, only what the format names: the keys of the findings and the features, the numbers, the versions', ( static function() use ( $where9 ): bool {
	$text = (string) file_get_contents( fxPath( $where9, \Nino\Modules\CrmSites\Status::FILE ) );

	return str_contains( $text, 'MARKER' ) === false && str_contains( $text, 'status_key' ) === false && str_contains( $text, 'act.example.com' ) === true;
} )() === true );

$texts = [ 'de_DE' => (array) include $source. '/Surface/text/de_DE.php', 'en_US' => (array) include $source. '/Surface/text/en_US.php' ];
$codes = array_keys( (array) ( $GLOBALS['fxCodes'] ?? [] ) );
check( 'every refusal of the action that was seen has its sentence on the surface in both languages: the three codes of the action', array_intersect( [ 'crm_sites_fetch_busy', 'crm_sites_fetch_soon', 'crm_sites_no_key' ], $codes ) === [ 'crm_sites_fetch_busy', 'crm_sites_fetch_soon', 'crm_sites_no_key' ]
	&& array_filter( array_filter( $codes, static fn( string $code ): bool => str_starts_with( $code, 'crm_sites_' ) === true ), static fn( string $code ): bool => isset( $texts['de_DE']['error.'. $code], $texts['en_US']['error.'. $code] ) === false || $texts['de_DE']['error.'. $code] === $texts['en_US']['error.'. $code] ) === [] );
check( 'no warning or notice of PHP was raised by the fetches, the runs and the findings', ninoWarnings() === [] );

echo "\n";

foreach( (array) ( $GLOBALS['fxSandboxes'] ?? [] ) as $folder )
	fxRemove( $folder );

fxRemove( $features );
ninoDone( $a );

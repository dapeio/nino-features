<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-divisions-smoke.php		The test of the divisions of the core: the element type crm-divisions the unit brings (and brings empty), the column division of clients and of project_states (schema version 3: a file made whole and a file raised from
 *														version 2 have the same columns in the same order), the class Divisions - list(), keys(), known(), title() with the form of a key that no element has, used() and the hook HOLDS - and the two doors of every
 *														rule over an element of the type: the endpoint of the CRM and \Nino\Elements::save() and remove() as the Elements panel of the workbench calls them. The key, the title and the order of a division, the name that
 *														does not change, and the deletion that is refused - with the numbers - while a client, a project, a phase or a package names the division, and refused for a listener that throws or answers in no form. The
 *														division of a client: written and read at the endpoint and by Clients::add() and change(), none and a key that no division has, a key whose element is gone (kept while the request does not send it, valid when it is sent
 *														a second time, refused for another key). The test phase leaves the divisions. The keys of the divisions in this test are invented: the core knows none. One pin for each behaviour, over the structure and never the words. It travels with the feature and runs
 *														against the checkout three levels up, or the one NINO_ROOT names.
 *
 *	Usage: php features/Crm/tests/crm-divisions-smoke.php
 *	       NINO_ROOT=../nino php features/Crm/tests/crm-divisions-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__ );

/**
 *	Copy a folder with what is in it
 *
 *	@param		string		$from
 *	@param		string		$to
 *
 *	@return 	void
 */
function dvCopy( string $from, string $to ): void {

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
function dvRemove( string $folder ): void {

	if( is_dir( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/*	The features directory of the suite: a folder of its own with a copy of the feature, never the folder of the catalogue	*/
$features = sys_get_temp_dir(). '/nino-crm-divisions-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
mkdir( $features. '/Crm', 0755, true );

foreach( [ 'Crm.php', 'feature.php' ] as $file )
	copy( $source. '/'. $file, $features. '/Crm/'. $file );

foreach( array_diff( (array) scandir( $source ), [ '.', '..', 'tests' ] ) as $folder )
	if( is_dir( $source. '/'. $folder ) === true )
		dvCopy( $source. '/'. $folder, $features. '/Crm/'. $folder );

// The folders of this run - the features directory and the sandboxes of its worlds - go with it whichever way it ends: the end of the suite, a pin that fell, an exception that nothing catches
register_shutdown_function( static function() use ( $features ): void {

	foreach( array_merge( [ $features ], (array) ( $GLOBALS['dvSandboxes'] ?? [] ) ) as $folder )
		dvRemove( (string) $folder );
} );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-divisions-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it
 *
 *	@param		string		$sandbox							The directory of the project
 *
 *	@return 	array
 */
function dvRequest( string $sandbox ): array {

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

/**
 *	A project with the core switched on, the owner signed in, and a request over it
 *
 *	@param		string		$name
 *
 *	@return 	array											The directory of the project and the app data of a request that initialised the modules
 */
function dvWorld( string $name ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['dvSandboxes'][] = ninoSandboxDir( $project );
	\Nino\Features::activate( $project, 'crm' );

	$where = ninoSandboxDir( $project );
	$request = dvRequest( $where );

	\Nino\Auth::insertUser( $request, 'admin@example.org', 'correct horse battery staple', [ '/*' ] );
	\Nino\Auth::loginUser( $request, 'admin@example.org', 'correct horse battery staple' );

	// A project that was set up holds the words of the base unit, which the workbench merges into its texts at the first request it guards after an update
	ninoCall( $request, [ \Nino\Modules\Elements\Admin::class, 'apiTypes' ] );
	$_POST = [];
	ninoWarnings();

	return [ $where, $request ];
}

/**
 *	One post to the endpoint, the way the page makes it: the request of the site, the route, the guard of the token, the callbacks of the route
 *
 *	@param		array 		&$appData
 *	@param		string		$action
 *	@param		mixed			$data					What is posted as the data of the action
 *
 *	@return 	array											[ status, body of the answer ]
 */
function dvPost( array &$appData, string $action, mixed $data = [] ): array {

	$request = ninoVisit( $appData, '/crm/api', 'POST', [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => \Nino\Csrf::getToken( $appData ) ] );
	$request['/nino/http/request']['body'] = json_encode( [ 'action' => $action, 'data' => $data ] );

	$posted = $_POST;
	$_POST = [];

	try {
		\Nino\Http::response( $appData, $request );
	}
	finally {
		$_POST = $posted;
	}

	return [ (int) $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['body'] ?? null ];
}

/**
 *	The status and the code of a post
 *
 *	@param		array 		&$appData
 *	@param		string		$action
 *	@param		mixed			$data
 *
 *	@return 	string										'400 crm_division_key' - the status and the code ('-' for none)
 */
function dvAnswer( array &$appData, string $action, mixed $data = [] ): string {

	[ $status, $body ] = dvPost( $appData, $action, $data );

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
function dvBody( array &$appData, string $action, mixed $data = [] ): array {

	[ $status, $body ] = dvPost( $appData, $action, $data );

	return $status === 200 && is_array( $body ) === true ? $body : [];
}

/**
 *	A division made through the endpoint, the way the screen of the values makes it
 *
 *	@param		array 		&$appData
 *	@param		string		$key
 *	@param		string		$title
 *	@param		int				$order
 *
 *	@return 	string										The answer of the save, status and code
 */
function dvMake( array &$appData, string $key, string $title = '', int $order = 10 ): string {

	return dvAnswer( $appData, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => $key, 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => $title === '' ? ucfirst( $key ) : $title, 'order' => $order ] ] );
}

/**
 *	The rows of a table of the database of the sandbox, for a pin that counts
 *
 *	@param		array 		&$appData
 *	@param		string		$table
 *	@param		string		$where
 *
 *	@return 	int
 */
function dvCount( array &$appData, string $table, string $where = '1' ): int {

	return (int) \Nino\Modules\Crm\Db::row( $appData, 'SELECT COUNT(*) AS n FROM '. $table. ' WHERE '. $where )['n'];
}

/**
 *	The columns of a table, in their order, as the file says them: name, type, whether NULL is refused, the default, the key
 *
 *	@param		PDO				$pdo
 *	@param		string		$table
 *
 *	@return 	array
 */
function dvColumns( \PDO $pdo, string $table ): array {

	return array_map( static fn( array $column ): array => [ $column['name'], $column['type'], (int) $column['notnull'], $column['dflt_value'], (int) $column['pk'] ], $pdo->query( 'PRAGMA table_info( "'. $table. '" )' )->fetchAll( \PDO::FETCH_ASSOC ) );
}

/**
 *	A section that stopped with an exception is one pin that fell, said with the section and the kind of the exception, and the run goes on with the next
 *
 *	@param		string		$section
 *	@param		\Throwable	$error
 *
 *	@return 	void
 */
function dvCrashed( string $section, \Throwable $error ): void {

	if( $error instanceof \Nino\Failure )
		throw $error;

	check( 'the section "'. $section. '" ran to its end: it stopped with '. get_class( $error ). ' at line '. $error->getLine(), false );
	fwrite( STDERR, $error->getMessage(). "\n" );
}

/**
 *	The question what names a division, put to listeners of the hook of the suite's own: whatever else listens is set aside for it and put back
 *
 *	@param		array 		&$appData
 *	@param		array 		$listeners
 *	@param		callable	$then
 *
 *	@return 	array											The answer of $then and the warnings it raised
 */
function dvAsk( array &$appData, array $listeners, callable $then ): array {

	$kept = $appData['./nino/callbacks'][\Nino\Modules\Crm\Divisions::HOLDS] ?? null;
	unset( $appData['./nino/callbacks'][\Nino\Modules\Crm\Divisions::HOLDS] );

	foreach( $listeners as $listener )
		\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Divisions::HOLDS, $listener );

	ninoWarnings();

	try {
		$result = $then();
		$said = ninoWarnings();
	}
	finally {
		unset( $appData['./nino/callbacks'][\Nino\Modules\Crm\Divisions::HOLDS] );

		if( $kept !== null )
			$appData['./nino/callbacks'][\Nino\Modules\Crm\Divisions::HOLDS] = $kept;
	}

	return [ $result, $said ];
}

// The tables and the columns
try {

	echo "The schema\n";

	[ $homeNew, $new ] = dvWorld( 'divisions-new' );
	$pdoNew = \Nino\Modules\Crm\Db::pdo( $new );
	$version = (int) $pdoNew->query( 'SELECT version FROM schema_versions WHERE package = \'crm\'' )->fetchColumn();
	$fresh = [ 'clients' => dvColumns( $pdoNew, 'clients' ), 'project_states' => dvColumns( $pdoNew, 'project_states' ) ];

	check( 'a file made whole is at version 3 and has the column division, text, never NULL, empty by default, as the last column of the clients and of the project states', \Nino\Modules\Crm\Db::VERSION === 3 && $version === 3
		&& array_slice( $fresh['clients'], -1 )[0] === [ 'division', 'TEXT', 1, "''", 0 ] && array_slice( $fresh['project_states'], -1 )[0] === [ 'division', 'TEXT', 1, "''", 0 ] );

	// A file as version 2 left it: the register says 2 and the column is not there - the columns of version 2 are the ones before it
	[ $homeOld, $old ] = dvWorld( 'divisions-old' );
	$pdoOld = \Nino\Modules\Crm\Db::pdo( $old );
	$pdoOld->exec( 'INSERT INTO clients ( number, name, created, updated ) VALUES ( \'K-0001\', \'Before\', \'2026-01-01T00:00:00Z\', \'2026-01-01T00:00:00Z\' )' );
	$pdoOld->exec( 'INSERT INTO project_states ( project, phase ) VALUES ( \'00001\', \'mix\' )' );
	$pdoOld->exec( 'ALTER TABLE clients DROP COLUMN division' );
	$pdoOld->exec( 'ALTER TABLE project_states DROP COLUMN division' );
	$pdoOld->exec( 'UPDATE schema_versions SET version = 2 WHERE package = \'crm\'' );
	$without = [ count( dvColumns( $pdoOld, 'clients' ) ), count( dvColumns( $pdoOld, 'project_states' ) ) ];
	$pdoOld = null;
	\Nino\Modules\Crm\Db::close( $old );
	\Nino\Modules\Crm\Settings::release( $old );

	$raised = dvRequest( $homeOld );
	$ran = \Nino\Modules\Crm\Db::ensure( $raised );
	$pdoRaised = \Nino\Modules\Crm\Db::pdo( $raised );
	$lifted = [ 'clients' => dvColumns( $pdoRaised, 'clients' ), 'project_states' => dvColumns( $pdoRaised, 'project_states' ) ];

	check( 'a file raised from version 2 is at version 3 and has the same columns in the same order as a file made whole - names, types, defaults and keys, in the clients and in the project states', $without === [ count( $fresh['clients'] ) - 1, count( $fresh['project_states'] ) - 1 ]
		&& $ran === 1 && (int) $pdoRaised->query( 'SELECT version FROM schema_versions WHERE package = \'crm\'' )->fetchColumn() === 3 && $lifted === $fresh );
	check( 'the rows a file had at version 2 stay and have no division: the row of a client and the row of a project state hold \'\'', (string) $pdoRaised->query( 'SELECT division FROM clients WHERE number = \'K-0001\'' )->fetchColumn() === '' && (string) $pdoRaised->query( 'SELECT phase FROM project_states WHERE project = \'00001\'' )->fetchColumn() === 'mix'
		&& (string) $pdoRaised->query( 'SELECT division FROM project_states WHERE project = \'00001\'' )->fetchColumn() === '' && \Nino\Modules\Crm\Db::ensure( $raised ) === 0 );
	$pdoRaised = null;
	$pdoNew = null;
}
catch( \Throwable $e ) {
	dvCrashed( 'the schema', $e );
}

// The type, empty, and the class without a division
try {

	echo "No division\n";

	[ $home, $a ] = dvWorld( 'divisions-none' );

	check( 'the unit brings the type and no element of it: list() and keys() are empty, no key is known - and \'\' is none, not a division - and a key that is none has no title but the word for it', \Nino\Modules\Crm\Divisions::missing( $a ) === false && file_exists( $home. '/private/elements/crm-divisions.php' ) === true && \Nino\Modules\Crm\Divisions::list( $a ) === []
		&& \Nino\Modules\Crm\Divisions::keys( $a ) === [] && \Nino\Modules\Crm\Divisions::known( $a, 'alpha' ) === false && \Nino\Modules\Crm\Divisions::known( $a, '' ) === false && \Nino\Modules\Crm\Divisions::title( $a, '' ) === '' );
	check( 'the type has no element on its own either: the elements of the type are none and the database names no division', ( dvBody( $a, 'elements/list', [ 'type' => 'crm-divisions' ] )['elements'] ?? null ) === [] && dvCount( $a, 'clients', 'division <> \'\'' ) === 0 && dvCount( $a, 'project_states', 'division <> \'\'' ) === 0 );
	check( 'the values screen has the type before the phases', \Nino\Modules\Crm\Values::types( $a, 'values' ) === [ 'crm-divisions', 'crm-phases' ] && array_column( dvBody( $a, 'elements/types' )['types'] ?? [], 'type' ) === [ 'crm-divisions', 'crm-phases' ] );
	check( 'the phases of the unit have the field division in their type, and no phase of the unit names a division', array_key_exists( 'division', (array) ( ( (array) include $home. '/private/elements/crm-phases.php' )['model'] ?? [] ) ) === true && \Nino\Modules\Crm\Divisions::used( $a, 'alpha' )['phases'] === 0 );
	check( 'a key that is none of the form is named by nothing: used() has no number and no question goes to a listener', ( static function() use ( &$a ): bool {

		$asked = 0;
		[ $used ] = dvAsk( $a, [ static function( array &$appData, mixed &$argument ) use ( &$asked ): void { $asked++; } ], static function() use ( &$a ): array { return \Nino\Modules\Crm\Divisions::used( $a, 'Not A Key' ); } );

		return $used === [ 'clients' => 0, 'projects' => 0, 'phases' => 0, 'other' => 0, 'holds' => [], 'used' => false ] && $asked === 0;
	} )() );
}
catch( \Throwable $e ) {
	dvCrashed( 'no division', $e );
}

// The key, the title and the order, at both doors
try {

	echo "The two doors of a write\n";

	[ $home, $a ] = dvWorld( 'divisions-write' );
	$save = static fn( array &$appData, string $key, array $fields, array $options = [ 'new' => true ], string $locale = 'de_DE' ): array => \Nino\Elements::save( $appData, 'crm-divisions', $key, $locale, $fields, $options );

	foreach( [ 'a capital' => 'Alpha', 'a blank' => 'two words', 'thirty-one characters' => str_repeat( 'a', 31 ), 'a path' => '../x', 'a trailing hyphen' => 'alpha-', 'a digit first' => '1alpha', 'a double hyphen' => 'al--pha' ] as $label => $key )
		check( 'the endpoint refuses a new division with a key that is '. $label. ': 400 crm_division_key at the field uri, and the element is not made', dvAnswer( $a, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => $key, 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'T', 'order' => 1 ] ] ) === '400 crm_division_key'
			&& \Nino\Modules\Crm\Divisions::missing( $a ) === false && \Nino\Modules\Crm\Divisions::keys( $a ) === [] );

	check( 'the Elements panel is refused the same key: the kernel vetoes the insert whatever the account', ( static function() use ( &$a, $save ): bool {

		$both = true;

		foreach( [ 'Alpha', 'two words', str_repeat( 'a', 31 ), 'alpha-', '1alpha', 'al--pha' ] as $key ) {
			$result = [];
			ninoErrors( static function() use ( &$a, $save, $key, &$result ): void { $result = $save( $a, $key, [ 'title' => 'T', 'order' => 1 ] ); } );
			$both = $both && ( $result['ok'] ?? null ) === false;
		}

		\Nino\Modules\Crm\Divisions::forget( $a );

		return $both && \Nino\Modules\Crm\Divisions::keys( $a ) === [];
	} )() );

	foreach( [ 'sixty-one characters' => str_repeat( 't', 61 ), 'a line break' => "a\nb", 'a text of the direction' => "a\u{202E}b" ] as $label => $title )
		check( 'the title of a division of '. $label. ' is refused at both doors: 400 crm_division_title, and a result that is not ok where the Elements panel writes', dvAnswer( $a, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => $title ] ] ) === '400 crm_division_title'
			&& ( static function() use ( &$a, $save, $title ): bool { $result = []; ninoErrors( static function() use ( &$a, $save, $title, &$result ): void { $result = $save( $a, 'alpha', [ 'title' => $title ] ); } ); return ( $result['ok'] ?? null ) === false; } )() );

	check( 'a title that is no text is refused at the endpoint', dvAnswer( $a, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => [ 'a' ] ] ] ) === '400 crm_division_title' );

	foreach( [ 'below 0' => -1, 'a million' => 1000000, 'a text' => '5', 'a decimal' => 1.5 ] as $label => $order )
		check( 'the order of a division that is '. $label. ' is refused at both doors: 400 crm_division_order, and a result that is not ok where the Elements panel writes', dvAnswer( $a, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => 'Alpha', 'order' => $order ] ] ) === '400 crm_division_order'
			&& ( static function() use ( &$a, $save, $order ): bool { $result = []; ninoErrors( static function() use ( &$a, $save, $order, &$result ): void { $result = $save( $a, 'alpha', [ 'title' => 'Alpha', 'order' => $order ] ); } ); return ( $result['ok'] ?? null ) === false; } )() );

	check( 'a division with a key of the form, a title and an order is made at the endpoint, and one is made where the Elements panel writes', dvMake( $a, 'alpha', 'Alpha', 20 ) === '200 -' && ( static function() use ( &$a, $save ): bool {

		$result = $save( $a, 'beta', [ 'title' => 'Beta', 'order' => 10 ] );

		return ( $result['ok'] ?? null ) === true;
	} )() );

	$saved = \Nino\Modules\Crm\Divisions::list( $a );

	check( 'the list has the divisions in the order of the field order, and two of one order by their key; known() and keys() follow it, and the cache of the request was dropped by the writes', array_column( $saved, 'key' ) === [ 'beta', 'alpha' ] && array_column( $saved, 'title' ) === [ 'Beta', 'Alpha' ] && array_column( $saved, 'order' ) === [ 10, 20 ]
		&& \Nino\Modules\Crm\Divisions::keys( $a ) === [ 'beta', 'alpha' ] && \Nino\Modules\Crm\Divisions::known( $a, 'alpha' ) === true && \Nino\Modules\Crm\Divisions::known( $a, 'gamma' ) === false
		&& ( dvMake( $a, 'delta', 'Delta', 10 ) === '200 -' ) && array_column( \Nino\Modules\Crm\Divisions::list( $a ), 'key' ) === [ 'beta', 'delta', 'alpha' ] );

	check( 'the title is the one of the language that is asked for, and a language that has none takes it from another; a division with no title in any language is shown by its key', ( static function() use ( &$a, $save ): bool {

		$save( $a, 'alpha', [ 'title' => 'Alpha english' ], [ 'new' => false ], 'en_US' );
		$de = array_column( \Nino\Modules\Crm\Divisions::list( $a, 'de_DE' ), 'title', 'key' );
		$en = array_column( \Nino\Modules\Crm\Divisions::list( $a, 'en_US' ), 'title', 'key' );

		return $de['alpha'] === 'Alpha' && $en['alpha'] === 'Alpha english' && $en['beta'] === 'Beta' && \Nino\Modules\Crm\Divisions::title( $a, 'alpha', 'en_US' ) === 'Alpha english' && \Nino\Modules\Crm\Divisions::title( $a, 'alpha', 'de_DE' ) === 'Alpha';
	} )() );

	check( 'a write that changes nothing of a division that is there is not asked what it never changed: the order of one that is stored out of range is left, a title of another language is checked', ( static function() use ( &$a, $home ): bool {

		$file = (array) include $home. '/private/elements/crm-divisions.php';
		$file['*']['beta']['order'] = 5000000;
		\Nino\Filesystem::putFileContent( $a, '/elements/crm-divisions.php', $file );
		unset( $a['./nino/elements/cache'] );

		return dvAnswer( $a, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'beta', 'locale' => 'de_DE', 'isNew' => false, 'fields' => [ 'title' => 'Beta, renamed' ] ] ) === '200 -'
			&& dvAnswer( $a, 'elements/save', [ 'type' => 'crm-divisions', 'uri' => 'beta', 'locale' => 'de_DE', 'isNew' => false, 'fields' => [ 'order' => 5000001 ] ] ) === '400 crm_division_order';
	} )() );
}
catch( \Throwable $e ) {
	dvCrashed( 'the two doors of a write', $e );
}

// The name that does not change
try {

	echo "The name of a division\n";

	[ $home, $a ] = dvWorld( 'divisions-name' );
	dvMake( $a, 'alpha', 'Alpha', 10 );

	// The kernel renames an element where a callback of a field of its type changes the uri: a type a hand has given such a callback is the one the veto is for
	$file = (array) include $home. '/private/elements/crm-divisions.php';
	$file['model']['title']['callbacks'] = [ '/test/division/rename' ];
	\Nino\Filesystem::putFileContent( $a, '/elements/crm-divisions.php', $file );
	unset( $a['./nino/elements/cache'] );
	\Nino\Callbacks::registerCallback( $a, '/test/division/rename', static function( array &$appData, mixed &$data ): mixed { if( is_array( $data ) === true && ( $data['title'] ?? '' ) === 'move' ) $data['.uri'] = '/crm-divisions/moved'; return $data; } );

	$result = [];
	ninoErrors( static function() use ( &$a, &$result ): void { $result = \Nino\Elements::save( $a, 'crm-divisions', 'alpha', 'de_DE', [ 'title' => 'move' ], [ 'new' => false ] ); } );
	\Nino\Modules\Crm\Divisions::forget( $a );

	check( 'a write that renames a division is refused: the result is not ok, the element has its name and its title, no element has the new name, and the sentence names the division', ( $result['ok'] ?? null ) === false && \Nino\Modules\Crm\Divisions::keys( $a ) === [ 'alpha' ] && \Nino\Modules\Crm\Divisions::title( $a, 'alpha' ) === 'Alpha'
		&& str_contains( (string) ( $result['error'] ?? '' ), 'alpha' ) === true );

	$result = [];
	ninoErrors( static function() use ( &$a, &$result ): void { $result = \Nino\Elements::save( $a, 'crm-divisions', 'alpha', 'de_DE', [ 'title' => 'Alpha second' ], [ 'new' => false ] ); } );

	check( 'a write that keeps the name goes through on the same type', ( $result['ok'] ?? null ) === true && \Nino\Modules\Crm\Divisions::title( $a, 'alpha' ) === 'Alpha second' );
}
catch( \Throwable $e ) {
	dvCrashed( 'the name of a division', $e );
}

// What names a division, and the deletion
try {

	echo "The deletion\n";

	[ $home, $a ] = dvWorld( 'divisions-delete' );
	dvMake( $a, 'alpha', 'Alpha', 10 );
	dvMake( $a, 'beta', 'Beta', 20 );
	$alone = static function() use ( &$a ): array { return dvAsk( $a, [], static function() use ( &$a ): array { return \Nino\Modules\Crm\Divisions::used( $a, 'alpha' ); } )[0]; };

	check( 'what names a division is counted: no client, no project, no phase and no listener name it at first', $alone() === [ 'clients' => 0, 'projects' => 0, 'phases' => 0, 'other' => 0, 'holds' => [], 'used' => false ] );

	// The two doors of a deletion: the endpoint says why with the numbers, the kernel vetoes where the Elements panel asks
	$refused = static function( array &$appData, string $key ): array {

		[ $status, $body ] = dvPost( $appData, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => $key, 'locale' => 'de_DE' ] );
		$stays = \Nino\Modules\Crm\Divisions::known( $appData, $key );
		$result = [];
		ninoErrors( static function() use ( &$appData, $key, &$result ): void { $result = \Nino\Elements::remove( $appData, 'crm-divisions', $key, [] ); } );
		\Nino\Modules\Crm\Divisions::forget( $appData );

		return [ 'status' => $status, 'code' => is_array( $body ) === true ? ( $body['code'] ?? '-' ) : '-', 'params' => is_array( $body ) === true ? ( $body['params'] ?? null ) : null, 'stays' => $stays === true && \Nino\Modules\Crm\Divisions::known( $appData, $key ) === true,
			'refused' => ( $result['ok'] ?? null ) === false, 'sentence' => (string) ( $result['error'] ?? '' ) ];
	};

	// A client
	$client = (int) ( dvBody( $a, 'crm-clients/save', [ 'name' => 'Ada Example' ] )['client']['id'] ?? 0 );
	\Nino\Modules\Crm\Db::exec( $a, 'UPDATE clients SET division = \'alpha\' WHERE id = :id', [ 'id' => $client ] );
	$one = $refused( $a, 'alpha' );

	check( 'a division a client names is not deleted, at the endpoint (409 crm_division_used with the numbers: clients, projects, phases, entries of packages) and in the kernel, and the sentence names it; another division goes with no number of its own', $client > 0 && $one['status'] === 409 && $one['code'] === 'crm_division_used' && $one['params'] === [ 1, 0, 0, 0 ] && $one['stays'] === true && $one['refused'] === true && str_contains( $one['sentence'], 'alpha' ) === true
		&& \Nino\Modules\Crm\Divisions::used( $a, 'alpha' )['clients'] === 1 && \Nino\Modules\Crm\Divisions::used( $a, 'beta' )['clients'] === 0 );

	// A project: the row of its state
	\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO project_states ( project, division ) VALUES ( \'00001\', \'alpha\' )' );
	$two = $refused( $a, 'alpha' );

	check( 'a division a project names - a row of project_states - is counted with the clients, and is not deleted at either door', $two['status'] === 409 && $two['code'] === 'crm_division_used' && $two['params'] === [ 1, 1, 0, 0 ] && $two['stays'] === true && $two['refused'] === true );

	// A phase: the field division of its element
	$phase = \Nino\Elements::save( $a, 'crm-phases', 'qa', 'de_DE', [ 'title' => 'QA', 'order' => 5, 'division' => 'alpha' ], [ 'new' => true ] );
	$three = $refused( $a, 'alpha' );

	check( 'a phase that names the division is counted too, and a phase that names no division, or another one, is not', ( $phase['ok'] ?? null ) === true && $three['status'] === 409 && $three['params'] === [ 1, 1, 1, 0 ] && $three['stays'] === true && $three['refused'] === true
		&& \Nino\Modules\Crm\Divisions::used( $a, 'beta' )['phases'] === 0 && \Nino\Modules\Crm\Divisions::used( $a, 'alpha' )['used'] === true );

	// Free it, one by one
	\Nino\Modules\Crm\Db::exec( $a, 'UPDATE clients SET division = \'\'' );
	\Nino\Modules\Crm\Db::exec( $a, 'UPDATE project_states SET division = \'\'' );
	$four = $refused( $a, 'alpha' );

	check( 'the numbers follow what is left: a client and a project that were freed are not counted, the phase is', $four['params'] === [ 0, 0, 1, 0 ] );

	\Nino\Elements::remove( $a, 'crm-phases', 'qa', [] );
	\Nino\Modules\Crm\Divisions::forget( $a );

	// A package says so
	$entry = static fn( array $over = [] ): array => $over + [ 'key' => 'alpha-pack', 'count' => 2, 'why' => 'two things name it', 'names' => 'Things' ];
	$listeners = [
		'valid' => static function( array &$appData, mixed &$argument ) use ( $entry ): void { $argument['holds'][] = $entry(); },
		'throws' => static function( array &$appData, mixed &$argument ): mixed { throw new \RuntimeException( 'the probe breaks secretly' ); },
		'five' => static function( array &$appData, mixed &$argument ): mixed { return 5; },
		'false' => static function( array &$appData, mixed &$argument ): mixed { return false; },
		'takes the list' => static function( array &$appData, mixed &$argument ): void { unset( $argument['holds'] ); },
		'not a list' => static function( array &$appData, mixed &$argument ): void { $argument['holds'] = 'all'; },
		'a text as an entry' => static function( array &$appData, mixed &$argument ): void { $argument['holds'][] = 'text'; },
		'a key that is none' => static function( array &$appData, mixed &$argument ) use ( $entry ): void { $argument['holds'][] = $entry( [ 'key' => 'Bad Key' ] ); },
		'a count of 0' => static function( array &$appData, mixed &$argument ) use ( $entry ): void { $argument['holds'][] = $entry( [ 'count' => 0 ] ); },
		'a count that is a text' => static function( array &$appData, mixed &$argument ) use ( $entry ): void { $argument['holds'][] = $entry( [ 'count' => '2' ] ); },
		'an argument that is no array' => static function( array &$appData, mixed &$argument ): mixed { $argument = false; return null; },
		'the key of the core' => static function( array &$appData, mixed &$argument ) use ( $entry ): void { $argument['holds'][] = $entry( [ 'key' => 'crm' ] ); },
	];

	foreach( [ 'valid' => [ 'valid' ], 'one that throws' => [ 'throws' ], 'one that answers 5' => [ 'five' ], 'one that answers false' => [ 'false' ], 'one that takes the list away' => [ 'takes the list' ], 'one that leaves no list' => [ 'not a list' ], 'a text as an entry' => [ 'a text as an entry' ],
		'a key that is none' => [ 'a key that is none' ], 'a count of 0' => [ 'a count of 0' ], 'a count that is a text' => [ 'a count that is a text' ], 'an entry under the key of the core' => [ 'the key of the core' ], 'an argument that is no array' => [ 'an argument that is no array' ] ] as $label => $names ) {

		[ $result ] = dvAsk( $a, array_map( static fn( string $name ): \Closure => $listeners[$name], $names ), static function() use ( &$a, $refused ): array { return $refused( $a, 'alpha' ); } );
		$ok = $label === 'valid';

		check( 'a division a package holds is not deleted at either door - '. $label. ': '. ( $ok === true ? 'the count of the package is the fourth number' : 'it does not answer, so the division is held with the entry of the core, one entry' ), $result['status'] === 409 && $result['code'] === 'crm_division_used' && $result['params'] === [ 0, 0, 0, $ok === true ? 2 : 1 ]
			&& $result['stays'] === true && $result['refused'] === true );
	}

	[ $holds ] = dvAsk( $a, [ $listeners['valid'], $listeners['throws'], $listeners['a count of 0'], static function( array &$appData, mixed &$argument ) use ( $entry ): void { $argument['holds'][] = $entry( [ 'key' => 'beta-pack', 'count' => 1, 'why' => "one\nthing", 'names' => '' ] ); } ], static function() use ( &$a ): array { return \Nino\Modules\Crm\Divisions::holds( $a, 'alpha' ); } );

	check( 'the holds are asked on their own: a listener that does not answer takes nothing from the others, the valid entries are by key, the entry of the core stays last and says one, and a sentence is one line', array_column( $holds, 'key' ) === [ 'alpha-pack', 'beta-pack', 'crm' ] && array_column( $holds, 'count' ) === [ 2, 1, 1 ] && $holds[1]['why'] === 'one thing' && $holds[0]['names'] === 'Things' && $holds[1]['names'] === 'Beta pack' );

	[ $merged ] = dvAsk( $a, [ $listeners['valid'], static function( array &$appData, mixed &$argument ) use ( $entry ): void { $argument['holds'][] = $entry( [ 'count' => 7, 'why' => 'later' ] ); } ], static function() use ( &$a ): array { return \Nino\Modules\Crm\Divisions::holds( $a, 'alpha' ); } );

	check( 'entries of one key are one entry: the greatest count and the first sentence', $merged === [ [ 'key' => 'alpha-pack', 'count' => 7, 'why' => 'two things name it', 'names' => 'Things' ] ] );

	check( 'a listener is told the key of the division in its argument, and a listener that holds nothing leaves the division free', ( static function() use ( &$a ): bool {

		$told = '';
		[ $used ] = dvAsk( $a, [ static function( array &$appData, mixed &$argument ) use ( &$told ): void { $told = (string) $argument['division']; } ], static function() use ( &$a ): array { return \Nino\Modules\Crm\Divisions::used( $a, 'alpha' ); } );

		return $told === 'alpha' && $used['used'] === false;
	} )() );

	// Nothing names it: it goes, at the endpoint; and the other one goes through the kernel
	[ $status, $body ] = dvPost( $a, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE' ] );
	$result = \Nino\Elements::remove( $a, 'crm-divisions', 'beta', [] );
	\Nino\Modules\Crm\Divisions::forget( $a );

	check( 'a division that nothing names is deleted at the endpoint and where the Elements panel deletes, and the list is read anew', $status === 200 && ( $result['ok'] ?? null ) === true && \Nino\Modules\Crm\Divisions::keys( $a ) === [] );

	check( 'a listener of a request that ends it ends the request: the deletion does not swallow the failure of the kernel', ( static function() use ( &$a ): bool {

		dvMake( $a, 'gamma', 'Gamma', 1 );
		$ended = false;

		try {
			dvAsk( $a, [ static function( array &$appData, mixed &$argument ): void { throw new \Nino\Failure( 'the request ends', __FILE__, __LINE__ ); } ], static function() use ( &$a ): array { return \Nino\Modules\Crm\Divisions::holds( $a, 'gamma' ); } );
		}
		catch( \Nino\Failure ) {
			$ended = true;
		}

		return $ended === true;
	} )() );
}
catch( \Throwable $e ) {
	dvCrashed( 'the deletion', $e );
}

// What the request kept of the divisions is dropped by the delete itself
try {

	echo "The list after a delete\n";

	[ $home, $a ] = dvWorld( 'divisions-cache' );
	dvMake( $a, 'alpha', 'Alpha', 10 );
	dvMake( $a, 'beta', 'Beta', 20 );
	$before = \Nino\Modules\Crm\Divisions::keys( $a );
	$status = dvPost( $a, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE' ] )[0];
	$viaEndpoint = \Nino\Modules\Crm\Divisions::keys( $a );
	$result = \Nino\Elements::remove( $a, 'crm-divisions', 'beta', [] );

	check( 'a delete drops the list the request kept, at the endpoint and where the Elements panel deletes: keys() answers without a call of forget() in between', $before === [ 'alpha', 'beta' ] && $status === 200 && $viaEndpoint === [ 'beta' ] && ( $result['ok'] ?? null ) === true && \Nino\Modules\Crm\Divisions::keys( $a ) === [] );
}
catch( \Throwable $e ) {
	dvCrashed( 'the list after a delete', $e );
}

// A database that cannot be read is no leave to delete
try {

	echo "A database that cannot be read\n";

	[ $home, $a ] = dvWorld( 'divisions-unreadable' );
	dvMake( $a, 'alpha', 'Alpha', 10 );
	dvMake( $a, 'beta', 'Beta', 20 );
	$file = \Nino\Filesystem::path( $a, \Nino\Modules\Crm\Db::FILE );
	\Nino\Modules\Crm\Db::close( $a );
	\Nino\Modules\Crm\Settings::release( $a );
	file_put_contents( $file, str_repeat( 'this is no database. ', 200 ) );

	$broken = dvRequest( $home );
	\Nino\Auth::loginUser( $broken, 'admin@example.org', 'correct horse battery staple' );
	ninoWarnings();
	$answer = dvAnswer( $broken, 'elements/delete', [ 'type' => 'crm-divisions', 'uri' => 'alpha', 'locale' => 'de_DE' ] );
	$result = [];
	ninoErrors( static function() use ( &$broken, &$result ): void { $result = \Nino\Elements::remove( $broken, 'crm-divisions', 'beta', [] ); } );
	\Nino\Modules\Crm\Divisions::forget( $broken );

	check( 'where the database cannot be read nothing can say that no client, no project names the division: it is not deleted at the endpoint (the answer is a refusal, not a 200) and not where the Elements panel deletes', $answer === '500 crm_database' && ( $result['ok'] ?? null ) === false
		&& \Nino\Modules\Crm\Divisions::keys( $broken ) === [ 'alpha', 'beta' ] );
}
catch( \Throwable $e ) {
	dvCrashed( 'a database that cannot be read', $e );
}

// A key that is stored and has no element
try {

	echo "A key that no element has\n";

	[ $home, $a ] = dvWorld( 'divisions-orphan' );
	dvMake( $a, 'alpha', 'Alpha', 10 );

	check( 'a key that is stored and has no element is shown as unknown, in the language of the request - never as none, never as another division', \Nino\Modules\Crm\Divisions::title( $a, 'gone' ) === 'Unbekannt (gone)' && \Nino\Modules\Crm\Divisions::known( $a, 'gone' ) === false && \Nino\Modules\Crm\Divisions::title( $a, 'alpha' ) === 'Alpha' );

	$a['./crm/surface/texts/locale'] = 'en_US';
	unset( $a['./crm/surface/texts/words'] );

	check( '...and in English where the request is English', \Nino\Modules\Crm\Divisions::title( $a, 'gone' ) === 'Unknown (gone)' && \Nino\Modules\Crm\Divisions::title( $a, 'gone', 'de_DE' ) === 'Unknown (gone)' );

	unset( $a['./crm/surface/texts/locale'], $a['./crm/surface/texts/words'] );

	check( 'a key with a percent sign in it is a word of the sentence, never the sentence: it is put in as it is', \Nino\Modules\Crm\Divisions::title( $a, 'gone%s%d' ) === 'Unbekannt (gone%s%d)' );
}
catch( \Throwable $e ) {
	dvCrashed( 'a key that no element has', $e );
}

// The division of a client
try {

	echo "The division of a client\n";

	[ $home, $a ] = dvWorld( 'divisions-client' );

	// A project with no division: the answers carry the key as none and the list as empty, and the endpoint takes '' and refuses a key
	$bare = dvBody( $a, 'crm-clients/save', [ 'name' => 'No Division' ] );
	$bareId = (int) ( $bare['client']['id'] ?? 0 );
	$list = dvBody( $a, 'crm-clients/list' );
	$card = dvBody( $a, 'crm-clients/get', [ 'id' => (string) $bareId ] );

	check( 'without an element of the type a client is made with the division none, and the card and the list answer the key as none and divisions as an empty list', ( $bare['client']['division'] ?? null ) === '' && ( $list['divisions'] ?? null ) === [] && ( $list['clients'][0]['division'] ?? null ) === '' && ( $card['divisions'] ?? null ) === [] && ( $card['client']['division'] ?? null ) === '' );
	check( 'without an element of the type a key is refused as a field of the client at the endpoint, on a new client and on one that is made, and what is refused is not written', dvAnswer( $a, 'crm-clients/save', [ 'name' => 'Refused', 'division' => 'alpha' ] ) === '400 crm_clients_division' && dvCount( $a, 'clients' ) === 1
		&& dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $bareId, 'division' => 'alpha' ] ) === '400 crm_clients_division' && dvCount( $a, 'clients', 'division = \'\'' ) === 1 );
	check( 'the key none is a value the endpoint takes where there is no division', dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $bareId, 'division' => '' ] ) === '200 -' );

	dvMake( $a, 'alpha', 'Alpha', 10 );
	dvMake( $a, 'beta', 'Beta', 20 );

	check( 'the division is no field of the master data: it is not in Clients::FIELDS', array_key_exists( 'division', \Nino\Modules\Crm\Clients::FIELDS ) === false );

	// The endpoint, a new client
	$made = dvBody( $a, 'crm-clients/save', [ 'name' => 'Ada Example', 'division' => 'alpha' ] );
	$id = (int) ( $made['client']['id'] ?? 0 );

	check( 'a client made at the endpoint with a division has it: the answer, the row and the card say it', ( $made['client']['division'] ?? null ) === 'alpha' && \Nino\Modules\Crm\Db::row( $a, 'SELECT division FROM clients WHERE id = :id', [ 'id' => $id ] )['division'] === 'alpha'
		&& ( dvBody( $a, 'crm-clients/get', [ 'id' => (string) $id ] )['client']['division'] ?? null ) === 'alpha' );

	$list = dvBody( $a, 'crm-clients/list' );
	$byId = array_column( (array) ( $list['clients'] ?? [] ), 'division', 'id' );

	check( 'the list carries the division of each client and the divisions in the order of their field order, next to the clients', ( $byId[$id] ?? null ) === 'alpha' && ( $byId[$bareId] ?? null ) === ''
		&& ( $list['divisions'] ?? null ) === \Nino\Modules\Crm\Divisions::list( $a ) && array_column( (array) ( $list['divisions'] ?? [] ), 'key' ) === [ 'alpha', 'beta' ] && ( $card['divisions'] ?? null ) === [] );
	check( 'the card carries the divisions too', array_column( (array) ( dvBody( $a, 'crm-clients/get', [ 'id' => (string) $id ] )['divisions'] ?? [] ), 'key' ) === [ 'alpha', 'beta' ] );

	// The endpoint, a client that is there
	check( 'a save that sends another division writes it', dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $id, 'division' => 'beta' ] ) === '200 -' && \Nino\Modules\Crm\Db::row( $a, 'SELECT division FROM clients WHERE id = :id', [ 'id' => $id ] )['division'] === 'beta' );
	check( 'a save that sends no division leaves the one the client has, and the fields it sends are written', dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $id, 'city' => 'Ort' ] ) === '200 -'
		&& \Nino\Modules\Crm\Db::row( $a, 'SELECT division, city FROM clients WHERE id = :id', [ 'id' => $id ] ) === [ 'division' => 'beta', 'city' => 'Ort' ] );
	check( 'a save that sends a division and no field of the master data writes the division', dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $id, 'division' => 'alpha' ] ) === '200 -' && \Nino\Modules\Crm\Db::row( $a, 'SELECT division FROM clients WHERE id = :id', [ 'id' => $id ] )['division'] === 'alpha' );

	$before = \Nino\Modules\Crm\Db::row( $a, 'SELECT * FROM clients WHERE id = :id', [ 'id' => $id ] );
	$refused = [ dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $id, 'division' => 'gamma', 'city' => 'Anderswo' ] ), dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $id, 'division' => 7 ] ), dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $id, 'division' => [ 'alpha' ] ] ),
		dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $id, 'division' => 'Alpha' ] ), dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $id, 'division' => ' alpha' ] ) ];

	check( 'a key that no division has - another letter case and a blank around a key included - and a value that is no text are 400 crm_clients_division at the endpoint, and nothing of the request is written', $refused === array_fill( 0, 5, '400 crm_clients_division' ) && \Nino\Modules\Crm\Db::row( $a, 'SELECT * FROM clients WHERE id = :id', [ 'id' => $id ] ) === $before );
	check( 'a new client with a key that no division has is refused and not made', dvAnswer( $a, 'crm-clients/save', [ 'name' => 'Nobody', 'division' => 'gamma' ] ) === '400 crm_clients_division' && dvCount( $a, 'clients' ) === 2 );
	check( 'the key none sets a client back to none', dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $id, 'division' => '' ] ) === '200 -' && \Nino\Modules\Crm\Db::row( $a, 'SELECT division FROM clients WHERE id = :id', [ 'id' => $id ] )['division'] === '' );

	// The calls a package makes
	$added = \Nino\Modules\Crm\Clients::add( $a, [ 'name' => 'By Package', 'division' => 'beta' ] );
	$pid = (int) ( $added['id'] ?? 0 );

	check( 'Clients::add() takes a division: the client it answers and the row have it', is_array( $added ) === true && $added['division'] === 'beta' && \Nino\Modules\Crm\Db::row( $a, 'SELECT division FROM clients WHERE id = :id', [ 'id' => $pid ] )['division'] === 'beta' );
	check( 'Clients::add() without a division makes the division none', ( \Nino\Modules\Crm\Clients::add( $a, [ 'name' => 'Plain' ] )['division'] ?? null ) === '' );
	check( 'Clients::add() refuses a key that no division has and a value that is no text, and makes no client', \Nino\Modules\Crm\Clients::add( $a, [ 'name' => 'x', 'division' => 'gamma' ] ) === 'format:division' && \Nino\Modules\Crm\Clients::add( $a, [ 'name' => 'x', 'division' => 5 ] ) === 'format:division' && dvCount( $a, 'clients' ) === 4 );

	$changed = \Nino\Modules\Crm\Clients::change( $a, $pid, [ 'division' => 'alpha' ] );

	check( 'Clients::change() writes a division: the client it answers and the row have it, and the master data stay', is_array( $changed ) === true && $changed['division'] === 'alpha' && $changed['name'] === 'By Package' && \Nino\Modules\Crm\Db::row( $a, 'SELECT division FROM clients WHERE id = :id', [ 'id' => $pid ] )['division'] === 'alpha' );
	check( 'Clients::change() with a key that no division has is format:division and writes nothing', \Nino\Modules\Crm\Clients::change( $a, $pid, [ 'division' => 'gamma', 'name' => 'Renamed' ] ) === 'format:division' && \Nino\Modules\Crm\Db::row( $a, 'SELECT division, name FROM clients WHERE id = :id', [ 'id' => $pid ] ) === [ 'division' => 'alpha', 'name' => 'By Package' ] );
	check( 'Clients::change() with the fields and no division keeps the division', is_array( \Nino\Modules\Crm\Clients::change( $a, $pid, [ 'name' => 'Renamed' ] ) ) === true && \Nino\Modules\Crm\Db::row( $a, 'SELECT division, name FROM clients WHERE id = :id', [ 'id' => $pid ] ) === [ 'division' => 'alpha', 'name' => 'Renamed' ] );

	// What the packages are told
	$told = [];
	$listener = static function( array &$appData, mixed &$argument ) use ( &$told ): void { $told[] = $argument['client']['division'] ?? 'missing'; };
	\Nino\Callbacks::registerCallback( $a, \Nino\Modules\Crm\Clients::ADDED, $listener );
	\Nino\Callbacks::registerCallback( $a, \Nino\Modules\Crm\Clients::CHANGED, $listener );
	\Nino\Modules\Crm\Clients::add( $a, [ 'name' => 'Told', 'division' => 'beta' ] );
	\Nino\Modules\Crm\Clients::change( $a, $pid, [ 'division' => 'beta' ] );

	check( 'the hooks ADDED and CHANGED carry the client with its division, and Clients::view() has it', $told === [ 'beta', 'beta' ] && ( \Nino\Modules\Crm\Clients::view( $a, (array) \Nino\Modules\Crm\Clients::get( $a, $pid ) )['division'] ?? null ) === 'beta' );
}
catch( \Throwable $e ) {
	dvCrashed( 'the division of a client', $e );
}

// A division that is stored and has no element, on a client
try {

	echo "A client with a key that no element has\n";

	[ $home, $a ] = dvWorld( 'divisions-client-orphan' );
	dvMake( $a, 'alpha', 'Alpha', 10 );
	dvMake( $a, 'beta', 'Beta', 20 );
	$one = (int) ( dvBody( $a, 'crm-clients/save', [ 'name' => 'Orphan One', 'division' => 'alpha' ] )['client']['id'] ?? 0 );
	$two = (int) ( dvBody( $a, 'crm-clients/save', [ 'name' => 'Orphan Two', 'division' => 'beta' ] )['client']['id'] ?? 0 );

	// The elements go with no veto: the feature was off while the owner deleted them in the Elements panel, a package did not answer - the kernel is asked of the veto of nobody
	$kept = $a['./nino/callbacks']['/nino/elements/delete/crm-divisions'] ?? null;
	unset( $a['./nino/callbacks']['/nino/elements/delete/crm-divisions'] );
	$removed = [ \Nino\Elements::remove( $a, 'crm-divisions', 'alpha', [] ), \Nino\Elements::remove( $a, 'crm-divisions', 'beta', [] ) ];

	if( $kept !== null )
		$a['./nino/callbacks']['/nino/elements/delete/crm-divisions'] = $kept;

	\Nino\Modules\Crm\Divisions::forget( $a );
	dvMake( $a, 'delta', 'Delta', 30 );

	check( 'the elements are gone and the rows still name them', ( $removed[0]['ok'] ?? null ) === true && ( $removed[1]['ok'] ?? null ) === true && \Nino\Modules\Crm\Divisions::keys( $a ) === [ 'delta' ] && dvCount( $a, 'clients', 'division IN ( \'alpha\', \'beta\' )' ) === 2 );
	check( 'a client whose division has no element is saved while the request does not send the division: the key stays and the other fields are written', dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $one, 'city' => 'Ort' ] ) === '200 -' && \Nino\Modules\Crm\Db::row( $a, 'SELECT division, city FROM clients WHERE id = :id', [ 'id' => $one ] ) === [ 'division' => 'alpha', 'city' => 'Ort' ] );
	check( 'the card and the list say the key as it is stored, and the title says unknown', ( dvBody( $a, 'crm-clients/get', [ 'id' => (string) $one ] )['client']['division'] ?? null ) === 'alpha' && \Nino\Modules\Crm\Divisions::title( $a, 'alpha' ) === 'Unbekannt (alpha)' );
	check( 'the key the client has is a valid value when it is sent a second time, at the endpoint and in Clients::change()', dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $one, 'division' => 'alpha', 'city' => 'Anderswo' ] ) === '200 -' && is_array( \Nino\Modules\Crm\Clients::change( $a, $one, [ 'division' => 'alpha' ] ) ) === true
		&& \Nino\Modules\Crm\Db::row( $a, 'SELECT division, city FROM clients WHERE id = :id', [ 'id' => $one ] ) === [ 'division' => 'alpha', 'city' => 'Anderswo' ] );
	check( 'another key that has no element is refused - also one that another client has - and nothing is written', dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $one, 'division' => 'beta', 'city' => 'Nirgends' ] ) === '400 crm_clients_division' && \Nino\Modules\Crm\Clients::change( $a, $one, [ 'division' => 'beta' ] ) === 'format:division'
		&& \Nino\Modules\Crm\Db::row( $a, 'SELECT division, city FROM clients WHERE id = :id', [ 'id' => $one ] ) === [ 'division' => 'alpha', 'city' => 'Anderswo' ] );
	check( 'a new client cannot be given a key that has no element', dvAnswer( $a, 'crm-clients/save', [ 'name' => 'New', 'division' => 'alpha' ] ) === '400 crm_clients_division' && \Nino\Modules\Crm\Clients::add( $a, [ 'name' => 'New', 'division' => 'beta' ] ) === 'format:division' );
	check( 'a key that has an element, and none, are valid for a client with a key that has no element, and the client is as the new key says', dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $one, 'division' => 'delta' ] ) === '200 -' && dvAnswer( $a, 'crm-clients/save', [ 'id' => (string) $two, 'division' => '' ] ) === '200 -'
		&& dvCount( $a, 'clients', 'division = \'delta\'' ) === 1 && dvCount( $a, 'clients', 'division = \'\'' ) === 1 );
}
catch( \Throwable $e ) {
	dvCrashed( 'a client with a key that no element has', $e );
}

// The test phase
try {

	echo "The test phase\n";

	[ $home, $a ] = dvWorld( 'divisions-wipe' );
	dvMake( $a, 'alpha', 'Alpha', 10 );
	$client = (int) ( dvBody( $a, 'crm-clients/save', [ 'name' => 'Ada Example' ] )['client']['id'] ?? 0 );
	\Nino\Modules\Crm\Db::exec( $a, 'UPDATE clients SET division = \'alpha\' WHERE id = :id', [ 'id' => $client ] );
	\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO project_states ( project, division ) VALUES ( \'00001\', \'alpha\' )' );
	$answer = dvAnswer( $a, 'crm/wipe', [ 'confirm' => 'LÖSCHEN' ] );

	check( 'the test phase deletes the clients and the rows of the projects with their division and leaves the divisions: the type file has the element, and no row names it any more', $answer === '200 -' && dvCount( $a, 'clients' ) === 0 && dvCount( $a, 'project_states' ) === 0 && \Nino\Modules\Crm\Divisions::keys( $a ) === [ 'alpha' ]
		&& \Nino\Modules\Crm\Divisions::used( $a, 'alpha' )['used'] === false );
}
catch( \Throwable $e ) {
	dvCrashed( 'the test phase', $e );
}

ninoDone( $a );

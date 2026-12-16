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

// The shipped words the suite compares with: the words of the surface of the core in both languages, the word the test phase asks for in German - the language of the accounts of the suite - and
// the title of a key that no element has, with the key put in for the one placeholder
$surface = [ 'de_DE' => (array) include __DIR__. '/../Surface/text/de_DE.php', 'en_US' => (array) include __DIR__. '/../Surface/text/en_US.php' ];
$wipeWord = (string) ( ( include __DIR__. '/../text/de_DE.php' )['[[/_admin/crm/wipe/word]]'] ?? '' );
$unknown = static fn( string $key, string $locale = 'de_DE' ): string => str_replace( '%s', $key, (string) $surface[$locale]['division.unknown'] );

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
if( str_ends_with( (string) ( $argv[1] ?? '' ), '-worker' ) === true )
	$features = (string) $argv[2];
else {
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
}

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

/**
 *	A project made through the endpoint of the Elements, the way the screen of the projects makes it
 *
 *	@param		array 		&$appData
 *	@param		string		$number								The number of the client (K-0001)
 *	@param		string		$title
 *
 *	@return 	string										The id of the project; '' where it was not made
 */
function dvProject( array &$appData, string $number, string $title = 'Album' ): string {

	$body = dvBody( $appData, 'elements/save', [ 'type' => 'crm-projects', 'uri' => '', 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => $title, 'client' => $number ] ] );

	return \Nino\Elements::getElementUriFromUri( (string) ( $body['element']['.uri'] ?? '' ) );
}

/**
 *	A phase made through the endpoint of the Elements
 *
 *	@param		array 		&$appData
 *	@param		string		$key
 *	@param		string		$division							The division the phase is for; '' for all
 *	@param		int				$order
 *
 *	@return 	string										The answer of the save, status and code
 */
function dvPhase( array &$appData, string $key, string $division, int $order = 50 ): string {

	return dvAnswer( $appData, 'elements/save', [ 'type' => 'crm-phases', 'uri' => $key, 'locale' => 'de_DE', 'isNew' => true, 'fields' => [ 'title' => ucfirst( $key ), 'order' => $order, 'division' => $division ] ] );
}

/**
 *	The row of a project in project_states
 *
 *	@param		array 		&$appData
 *	@param		string		$id
 *
 *	@return 	array|null								phase, favorite and division as the row holds them; null where the project has no row
 */
function dvRow( array &$appData, string $id ): ?array {

	return \Nino\Modules\Crm\Db::row( $appData, 'SELECT phase, favorite, division FROM project_states WHERE project = :project', [ 'project' => $id ] );
}

/**
 *	The elements of the divisions go with no veto: the feature was off while the owner deleted them in the Elements panel, a package did not answer
 *
 *	@param		array 		&$appData
 *	@param		array 		$keys
 *
 *	@return 	void
 */
function dvOrphan( array &$appData, array $keys ): void {

	$kept = $appData['./nino/callbacks']['/nino/elements/delete/crm-divisions'] ?? null;
	unset( $appData['./nino/callbacks']['/nino/elements/delete/crm-divisions'] );

	foreach( $keys as $key )
		\Nino\Elements::remove( $appData, 'crm-divisions', $key, [] );

	if( $kept !== null )
		$appData['./nino/callbacks']['/nino/elements/delete/crm-divisions'] = $kept;

	\Nino\Modules\Crm\Divisions::forget( $appData );
	\Nino\Modules\Crm\Projects::forget( $appData );
}

/*	The processes of the suite: a request of its own over the sandbox, told what to do by files - never by a length of time. Each changes one project for a number of rounds and looks, after each of its own writes, at the row of the project in one read	*/
if( ( $argv[1] ?? '' ) === 'division-worker' ) {

	$worker = dvRequest( (string) $argv[3] );
	$signal = (string) $argv[4];
	$project = (string) $argv[5];
	$kind = (string) $argv[6];
	$rounds = (int) $argv[7];
	$of = [ 'p-alpha' => 'alpha', 'p-beta' => 'beta', '' => '' ];
	$wrong = 0;

	touch( $signal. '-up-'. $kind );

	while( is_file( $signal. '-go' ) === false )
		usleep( 200 );

	for( $round = 0; $round < $rounds; $round++ ) {

		if( $kind === 'division' )
			\Nino\Modules\Crm\Projects::setDivision( $worker, $project, $round % 2 === 0 ? 'beta' : 'alpha' );
		else
			\Nino\Modules\Crm\Projects::setPhase( $worker, $project, $round % 2 === 0 ? 'p-beta' : 'p-alpha' );

		$row = \Nino\Modules\Crm\Db::row( $worker, 'SELECT phase, division FROM project_states WHERE project = :project', [ 'project' => $project ] );

		// A phase of one division in a project of the other is a row that must never be read
		if( $row !== null && $of[(string) $row['phase']] !== '' && $of[(string) $row['phase']] !== (string) $row['division'] && (string) $row['division'] !== '' )
			$wrong++;
	}

	echo $wrong;
	exit( 0 );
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

	check( 'a key that is stored and has no element is shown as unknown, in the language of the request - never as none, never as another division', substr_count( (string) $surface['de_DE']['division.unknown'], '%s' ) === 1 && $unknown( '' ) !== $unknown( '', 'en_US' ) && \Nino\Modules\Crm\Divisions::title( $a, 'gone' ) === $unknown( 'gone' ) && \Nino\Modules\Crm\Divisions::known( $a, 'gone' ) === false && \Nino\Modules\Crm\Divisions::title( $a, 'alpha' ) === 'Alpha' );

	$a['./crm/surface/texts/locale'] = 'en_US';
	unset( $a['./crm/surface/texts/words'] );

	check( '...and in English where the request is English', substr_count( (string) $surface['en_US']['division.unknown'], '%s' ) === 1 && \Nino\Modules\Crm\Divisions::title( $a, 'gone' ) === $unknown( 'gone', 'en_US' ) && \Nino\Modules\Crm\Divisions::title( $a, 'gone', 'de_DE' ) === $unknown( 'gone', 'en_US' ) );

	unset( $a['./crm/surface/texts/locale'], $a['./crm/surface/texts/words'] );

	check( 'a key with a percent sign in it is a word of the sentence, never the sentence: it is put in as it is', \Nino\Modules\Crm\Divisions::title( $a, 'gone%s%d' ) === $unknown( 'gone%s%d' ) );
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
	check( 'the card and the list say the key as it is stored, and the title says unknown', ( dvBody( $a, 'crm-clients/get', [ 'id' => (string) $one ] )['client']['division'] ?? null ) === 'alpha' && \Nino\Modules\Crm\Divisions::title( $a, 'alpha' ) === $unknown( 'alpha' ) );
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

// The division of a new project: the one its client has, taken once, whichever way the project is made
try {

	echo "A new project\n";

	[ $home, $a ] = dvWorld( 'divisions-project-new' );
	dvMake( $a, 'alpha', 'Alpha', 10 );
	dvMake( $a, 'beta', 'Beta', 20 );
	$ada = dvBody( $a, 'crm-clients/save', [ 'name' => 'Ada Example', 'division' => 'alpha' ] )['client'] ?? [];
	$bea = dvBody( $a, 'crm-clients/save', [ 'name' => 'Bea Example' ] )['client'] ?? [];

	// The surface: the element API of the endpoint, as the values screen and the project form call it
	$viaEndpoint = dvProject( $a, (string) $ada['number'], 'By the endpoint' );
	// A package: Projects::add()
	$added = \Nino\Modules\Crm\Projects::add( $a, (int) $ada['id'], [ 'title' => 'By a package' ], [ 'source' => 'crm-probe', 'text' => 'The package made a project' ] );
	$viaPackage = is_array( $added ) === true ? (string) $added['project']['id'] : '';
	// The Elements panel of the workbench: the kernel's own save
	$saved = \Nino\Elements::save( $a, 'crm-projects', '', 'de_DE', [ 'title' => 'By the panel', 'client' => $ada['number'] ], [ 'new' => true ] );
	$viaPanel = \Nino\Elements::getElementUriFromUri( (string) ( $saved['element']['.uri'] ?? '' ) );

	check( 'a project made at the endpoint of the Elements has the division its client has by default, and a row in project_states made with it', $viaEndpoint !== '' && ( dvRow( $a, $viaEndpoint )['division'] ?? null ) === 'alpha' && \Nino\Modules\Crm\Projects::get( $a, $viaEndpoint )['division'] === 'alpha' );
	check( 'a project made by a package through Projects::add() has it too', $viaPackage !== '' && ( dvRow( $a, $viaPackage )['division'] ?? null ) === 'alpha' && \Nino\Modules\Crm\Projects::get( $a, $viaPackage )['division'] === 'alpha' );
	check( 'a project made where the Elements panel of the workbench writes (\\Nino\\Elements::save()) has it too', ( $saved['ok'] ?? null ) === true && $viaPanel !== '' && ( dvRow( $a, $viaPanel )['division'] ?? null ) === 'alpha' && \Nino\Modules\Crm\Projects::get( $a, $viaPanel )['division'] === 'alpha' );

	$none = dvProject( $a, (string) $bea['number'], 'Without' );

	check( 'a client with no default gives a project with no division: the row is made and holds \'\', never NULL', ( dvRow( $a, $none )['division'] ?? null ) === '' && \Nino\Modules\Crm\Projects::get( $a, $none )['division'] === '' && dvCount( $a, 'project_states', 'division IS NULL' ) === 0 );
	check( 'the row made with the project holds no phase and no star', dvRow( $a, $viaEndpoint ) === [ 'phase' => '', 'favorite' => 0, 'division' => 'alpha' ] );

	dvAnswer( $a, 'crm-clients/save', [ 'id' => $ada['id'], 'division' => 'beta' ] );
	dvAnswer( $a, 'crm-clients/save', [ 'id' => $bea['id'], 'division' => 'alpha' ] );

	check( 'a later change of the default of the client changes no project: the projects of Ada stay alpha, the one of Bea stays without', \Nino\Modules\Crm\Clients::get( $a, (int) $ada['id'] )['division'] === 'beta' && \Nino\Modules\Crm\Projects::get( $a, $viaEndpoint )['division'] === 'alpha'
		&& \Nino\Modules\Crm\Projects::get( $a, $viaPackage )['division'] === 'alpha' && \Nino\Modules\Crm\Projects::get( $a, $viaPanel )['division'] === 'alpha' && \Nino\Modules\Crm\Projects::get( $a, $none )['division'] === '' );

	$later = dvProject( $a, (string) $ada['number'], 'After the change' );

	check( 'a project made after the change has the new default', \Nino\Modules\Crm\Projects::get( $a, $later )['division'] === 'beta' );

	// A change of the project that is not its making gives it nothing
	dvBody( $a, 'elements/save', [ 'type' => 'crm-projects', 'uri' => $none, 'locale' => 'de_DE', 'isNew' => false, 'fields' => [ 'title' => 'Without, renamed' ] ] );

	check( 'saving a project a second time leaves its division: the client of Bea has a default by then and the project of Bea is still without', \Nino\Modules\Crm\Projects::get( $a, $none )['division'] === '' && \Nino\Modules\Crm\Projects::get( $a, $none )['title'] === 'Without, renamed' );

	// The row that holds nothing but a division is a row like any other
	\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO project_states ( project, division ) VALUES ( \'99998\', \'alpha\' )' );

	check( 'a row that holds nothing but a division of a project that is gone is a stray, like a row that holds a phase, and sweep() clears it', \Nino\Modules\Crm\Projects::strays( $a ) === [ '99998' ] && \Nino\Modules\Crm\Projects::sweep( $a ) === [ '99998' ] && dvRow( $a, '99998' ) === null );

	check( 'deleting a project takes its row with it, the division with it: at the endpoint', dvAnswer( $a, 'elements/delete', [ 'type' => 'crm-projects', 'uri' => $later, 'locale' => 'de_DE' ] ) === '200 -' && dvRow( $a, $later ) === null );

	$result = \Nino\Elements::remove( $a, 'crm-projects', $viaPanel, [] );

	check( 'and where the Elements panel deletes it', ( $result['ok'] ?? null ) === true && dvRow( $a, $viaPanel ) === null );

	check( 'the projects of a client that is deleted take their rows with them, the divisions with them', ( static function() use ( &$a, $ada, $viaEndpoint, $viaPackage ): bool {

		$answer = dvAnswer( $a, 'crm-clients/delete', [ 'id' => $ada['id'], 'confirm' => $ada['number'] ] );

		return $answer === '200 -' && dvRow( $a, $viaEndpoint ) === null && dvRow( $a, $viaPackage ) === null;
	} )() );

	// The project made while the process dies between the element and the row has no division, and nothing repairs it
	[ $home, $b ] = dvWorld( 'divisions-project-nodb' );
	dvMake( $b, 'alpha', 'Alpha', 10 );
	$cyd = dvBody( $b, 'crm-clients/save', [ 'name' => 'Cyd Example', 'division' => 'alpha' ] )['client'] ?? [];
	$bare = dvProject( $b, (string) $cyd['number'], 'Died in between' );
	\Nino\Modules\Crm\Db::exec( $b, 'DELETE FROM project_states WHERE project = :project', [ 'project' => $bare ] );
	\Nino\Modules\Crm\Projects::forget( $b );

	check( 'a project whose row was never made - the process died between the element and the row - is a project with no division: it reads \'\', can be given one, and is deleted as any other', $bare !== '' && dvRow( $b, $bare ) === null && \Nino\Modules\Crm\Projects::get( $b, $bare )['division'] === ''
		&& dvAnswer( $b, 'crm-projects/division', [ 'id' => $bare, 'division' => 'alpha' ] ) === '200 -' && dvRow( $b, $bare )['division'] === 'alpha'
		&& dvAnswer( $b, 'elements/delete', [ 'type' => 'crm-projects', 'uri' => $bare, 'locale' => 'de_DE' ] ) === '200 -' && dvRow( $b, $bare ) === null );
}
catch( \Throwable $e ) {
	dvCrashed( 'a new project', $e );
}

// The phases of a division, and the division of a project
try {

	echo "The phases of a division\n";

	[ $home, $a ] = dvWorld( 'divisions-phases' );
	dvMake( $a, 'alpha', 'Alpha', 10 );
	dvMake( $a, 'beta', 'Beta', 20 );
	dvPhase( $a, 'p-alpha', 'alpha', 50 );
	dvPhase( $a, 'p-beta', 'beta', 60 );
	dvPhase( $a, 'p-all', '', 70 );

	$ada = dvBody( $a, 'crm-clients/save', [ 'name' => 'Ada Example', 'division' => 'alpha' ] )['client'] ?? [];
	$bea = dvBody( $a, 'crm-clients/save', [ 'name' => 'Bea Example' ] )['client'] ?? [];
	$inAlpha = dvProject( $a, (string) $ada['number'], 'Alpha project' );
	$inNone = dvProject( $a, (string) $bea['number'], 'Project of none' );

	$phases = array_column( \Nino\Modules\Crm\Projects::phases( $a ), 'division', 'key' );

	check( 'phases() and phaseList() carry the division of each phase: the keys of the divisions, \'\' for the phases that are for all - those of the unit among them', $phases['p-alpha'] === 'alpha' && $phases['p-beta'] === 'beta' && $phases['p-all'] === '' && $phases['mix'] === ''
		&& array_column( \Nino\Modules\Crm\Projects::phaseList( $a ), 'division', 'key' ) === $phases && array_keys( \Nino\Modules\Crm\Projects::phaseList( $a )[0] ) === [ 'key', 'title', 'division' ] );

	// The four sentences of the rule
	check( 'a phase of the same division fits: a project of alpha is put into a phase of alpha', dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inAlpha, 'phase' => 'p-alpha' ] ) === '200 -' && \Nino\Modules\Crm\Projects::get( $a, $inAlpha )['phase'] === 'p-alpha' );
	check( 'a phase for all divisions fits a project of any division', dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inAlpha, 'phase' => 'p-all' ] ) === '200 -' && dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inNone, 'phase' => 'p-all' ] ) === '200 -' && dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inAlpha, 'phase' => 'mix' ] ) === '200 -' );
	check( 'a project with no division fits every phase: the project of none is put into a phase of alpha and into one of beta', dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inNone, 'phase' => 'p-alpha' ] ) === '200 -' && dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inNone, 'phase' => 'p-beta' ] ) === '200 -' );

	check( 'a phase of another division does not fit: the endpoint says 400 crm_projects_phase at the field phase, Projects::setPhase() says invalid, and the phase of the project is as it was', dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inAlpha, 'phase' => 'p-beta' ] ) === '400 crm_projects_phase'
		&& \Nino\Modules\Crm\Projects::setPhase( $a, $inAlpha, 'p-beta' ) === 'invalid' && \Nino\Modules\Crm\Projects::get( $a, $inAlpha )['phase'] === 'mix' );
	check( 'a phase that is none, a project that is none, and \'\' for none go as before', dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inAlpha, 'phase' => 'nothing' ] ) === '400 crm_projects_phase' && dvAnswer( $a, 'crm-projects/phase', [ 'id' => '99999', 'phase' => 'mix' ] ) === '404 crm_projects_unknown'
		&& dvAnswer( $a, 'crm-projects/phase', [ 'id' => '99999', 'phase' => 'p-beta' ] ) === '404 crm_projects_unknown' && dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inAlpha, 'phase' => '' ] ) === '200 -' );

	// The phase of a division that has no element fits every project
	dvMake( $a, 'gamma', 'Gamma', 30 );
	dvPhase( $a, 'p-gamma', 'gamma', 80 );
	dvOrphan( $a, [ 'gamma' ] );

	check( 'a phase whose division has no element fits every project: the project of alpha and the one of beta are put into it', \Nino\Modules\Crm\Divisions::known( $a, 'gamma' ) === false && dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inAlpha, 'phase' => 'p-gamma' ] ) === '200 -' && dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inNone, 'phase' => 'p-gamma' ] ) === '200 -'
		&& in_array( 'p-gamma', \Nino\Modules\Crm\Projects::phasesFor( $a, 'beta' ), true ) === true );

	// The division of a project
	dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inNone, 'phase' => 'p-beta' ] );
	$body = dvBody( $a, 'crm-projects/division', [ 'id' => $inNone, 'division' => 'alpha' ] );

	check( 'a project with no division that is in the phase of another is given a division: the phase is taken out in the same call, and the answer says it (phase_cleared)', ( $body['division'] ?? null ) === 'alpha' && ( $body['phase'] ?? null ) === '' && ( $body['phase_cleared'] ?? null ) === true );
	check( '...and the row holds both: the division alpha and no phase; the star stays', dvRow( $a, $inNone ) === [ 'phase' => '', 'favorite' => 0, 'division' => 'alpha' ] );

	dvAnswer( $a, 'crm-projects/favorite', [ 'id' => $inNone, 'on' => true ] );
	dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inNone, 'phase' => 'p-alpha' ] );
	$body = dvBody( $a, 'crm-projects/division', [ 'id' => $inNone, 'division' => 'beta' ] );

	check( 'a project that changes from one division to another and is in a phase of the first has the phase taken out; the star stays', ( $body['phase_cleared'] ?? null ) === true && dvRow( $a, $inNone ) === [ 'phase' => '', 'favorite' => 1, 'division' => 'beta' ] );

	dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inNone, 'phase' => 'p-all' ] );
	$body = dvBody( $a, 'crm-projects/division', [ 'id' => $inNone, 'division' => 'alpha' ] );

	check( 'a project in a phase that fits the new division keeps it: phase_cleared is false', ( $body['phase_cleared'] ?? null ) === false && ( $body['phase'] ?? null ) === 'p-all' && dvRow( $a, $inNone )['phase'] === 'p-all' );

	dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inNone, 'phase' => 'p-alpha' ] );
	$body = dvBody( $a, 'crm-projects/division', [ 'id' => $inNone, 'division' => '' ] );

	check( 'a project that is given none keeps its phase, whatever division the phase is of: none fits every phase', ( $body['phase_cleared'] ?? null ) === false && ( $body['phase'] ?? null ) === 'p-alpha' && ( $body['division'] ?? null ) === '' );

	check( 'a division that no element has, a division that is no text and a project that is none are refused: 400 crm_projects_division at the field division, 400 for no text, 404 crm_projects_unknown - and nothing is written', ( static function() use ( &$a, $inNone ): bool {

		$row = dvRow( $a, $inNone );

		return dvAnswer( $a, 'crm-projects/division', [ 'id' => $inNone, 'division' => 'nothing' ] ) === '400 crm_projects_division' && dvAnswer( $a, 'crm-projects/division', [ 'id' => $inNone, 'division' => [ 'alpha' ] ] ) === '400 crm_projects_division'
			&& dvAnswer( $a, 'crm-projects/division', [ 'id' => $inNone ] ) === '400 crm_projects_division' && dvAnswer( $a, 'crm-projects/division', [ 'id' => '99999', 'division' => 'alpha' ] ) === '404 crm_projects_unknown'
			&& \Nino\Modules\Crm\Projects::setDivision( $a, $inNone, 'nothing' ) === 'invalid' && \Nino\Modules\Crm\Projects::setDivision( $a, '99999', 'alpha' ) === 'unknown' && dvRow( $a, $inNone ) === $row && dvRow( $a, '99999' ) === null;
	} )() );

	$no = \Nino\Modules\Crm\Projects::setDivision( $a, $inNone, 'alpha' );

	check( 'Projects::setDivision() answers the state with the id, the division and phase_cleared', is_array( $no ) === true && $no['id'] === $inNone && $no['division'] === 'alpha' && array_key_exists( 'phase_cleared', $no ) === true && $no['favorite'] === true );

	// Without the right
	check( 'the action is for the owner: a request without a session is 401 and nothing is written', ( static function() use ( &$a, $inNone ): bool {

		$before = dvRow( $a, $inNone );
		$_SESSION = [];
		unset( $a['./nino/auth/current'] );
		$answer = dvAnswer( $a, 'crm-projects/division', [ 'id' => $inNone, 'division' => 'beta' ] );
		\Nino\Auth::loginUser( $a, 'admin@example.org', 'correct horse battery staple' );

		return $answer === '401 session' && dvRow( $a, $inNone ) === $before;
	} )() );

	// A guard that is stale: the write that checked the phase against a division the project has left
	check( 'a phase checked against the division the project had is not put into it once the division is another: the write is refused where the row holds another division', ( static function() use ( &$a, $inNone ): bool {

		dvAnswer( $a, 'crm-projects/phase', [ 'id' => $inNone, 'phase' => '' ] );
		\Nino\Modules\Crm\Projects::setDivision( $a, $inNone, 'beta' );
		$write = new \ReflectionMethod( \Nino\Modules\Crm\Projects::class, 'writePhase' );

		// Seen as alpha, written when it is beta: the phase of alpha is not put into a project of beta
		$stale = $write->invokeArgs( null, [ &$a, $inNone, 'p-alpha', 'alpha' ] );
		$fresh = $write->invokeArgs( null, [ &$a, $inNone, 'p-beta', 'beta' ] );

		return $stale === 'invalid' && is_array( $fresh ) === true && \Nino\Modules\Crm\Projects::get( $a, $inNone )['phase'] === 'p-beta';
	} )() );
}
catch( \Throwable $e ) {
	dvCrashed( 'the phases of a division', $e );
}

// Two processes at one project: one changes its division, the other its phase
try {

	echo "A race of two processes\n";

	[ $home, $a ] = dvWorld( 'divisions-race' );
	dvMake( $a, 'alpha', 'Alpha', 10 );
	dvMake( $a, 'beta', 'Beta', 20 );
	dvPhase( $a, 'p-alpha', 'alpha', 50 );
	dvPhase( $a, 'p-beta', 'beta', 60 );
	$ada = dvBody( $a, 'crm-clients/save', [ 'name' => 'Ada Example', 'division' => 'alpha' ] )['client'] ?? [];
	$project = dvProject( $a, (string) $ada['number'], 'Raced' );
	$rounds = 300;
	$signal = $home. '/race-division';
	$start = static fn( string $kind ): array => ( static function() use ( $home, $signal, $project, $kind, $rounds, $features, $root ): array {

		$process = proc_open( [ PHP_BINARY, __FILE__, 'division-worker', $features, $home, $signal, $project, $kind, (string) $rounds ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, null, [ 'NINO_ROOT' => $root ] + getenv() );

		return [ 'process' => $process, 'pipes' => $pipes ];
	} )();
	$runs = [ 'division' => $start( 'division' ), 'phase' => $start( 'phase' ) ];

	for( $until = microtime( true ) + 120; microtime( true ) < $until && ( is_file( $signal. '-up-division' ) === false || is_file( $signal. '-up-phase' ) === false ); )
		usleep( 1000 );

	touch( $signal. '-go' );
	$said = [];

	foreach( $runs as $kind => $run ) {
		$said[$kind] = trim( (string) stream_get_contents( $run['pipes'][1] ) );
		stream_get_contents( $run['pipes'][2] );
		proc_close( $run['process'] );
	}

	$row = dvRow( $a, $project );
	$of = [ 'p-alpha' => 'alpha', 'p-beta' => 'beta', '' => '' ];

	check( 'a division and a phase changed by two processes at once, '. $rounds. ' rounds each, never leave a phase in a project of the other division: neither process read such a row after a write of its own, and the row at the end is one that fits', $said === [ 'division' => '0', 'phase' => '0' ]
		&& $row !== null && ( $of[(string) $row['phase']] === '' || $of[(string) $row['phase']] === (string) $row['division'] ) );
}
catch( \Throwable $e ) {
	dvCrashed( 'a race of two processes', $e );
}

// A phase changes its division
try {

	echo "A phase that changes its division\n";

	[ $home, $a ] = dvWorld( 'divisions-phase-change' );
	dvMake( $a, 'alpha', 'Alpha', 10 );
	dvMake( $a, 'beta', 'Beta', 20 );
	dvPhase( $a, 'p-all', '', 50 );
	$ada = dvBody( $a, 'crm-clients/save', [ 'name' => 'Ada Example', 'division' => 'alpha' ] )['client'] ?? [];
	$project = dvProject( $a, (string) $ada['number'], 'In the phase' );
	dvAnswer( $a, 'crm-projects/phase', [ 'id' => $project, 'phase' => 'p-all' ] );
	$change = static fn( array &$appData, string $division ): array => \Nino\Elements::save( $appData, 'crm-phases', 'p-all', 'de_DE', [ 'division' => $division ], [ 'new' => false ] );
	$edit = static fn( string $division ): array => [ 'type' => 'crm-phases', 'uri' => 'p-all', 'locale' => 'de_DE', 'isNew' => false, 'fields' => [ 'division' => $division ] ];

	[ $status, $body ] = dvPost( $a, 'elements/save', $edit( 'beta' ) );

	check( 'a phase that projects of another division are in is not changed to a division that does not fit them: 409 crm_phase_division at the endpoint, with the number of those projects', $status === 409 && ( $body['code'] ?? '' ) === 'crm_phase_division' && ( $body['params'] ?? null ) === [ 1 ] );

	$result = [];
	ninoErrors( static function() use ( &$a, $change, &$result ): void { $result = $change( $a, 'beta' ); } );
	\Nino\Modules\Crm\Projects::forget( $a );

	check( 'and where the Elements panel writes: the result is not ok and the sentence names the phase and the number', ( $result['ok'] ?? null ) === false && str_contains( (string) ( $result['error'] ?? '' ), 'p-all' ) === true && str_contains( (string) ( $result['error'] ?? '' ), '1' ) === true
		&& ( \Nino\Modules\Crm\Projects::phases( $a )[array_search( 'p-all', \Nino\Modules\Crm\Projects::phaseKeys( $a ), true )]['division'] ?? 'x' ) === '' );

	check( 'a division that fits is taken at both doors: the division of the project, none, and a division the project is not of where no project of another division is in the phase', dvAnswer( $a, 'elements/save', $edit( 'alpha' ) ) === '200 -' && dvAnswer( $a, 'elements/save', $edit( '' ) ) === '200 -' && ( $change( $a, 'alpha' )['ok'] ?? null ) === true && ( $change( $a, '' )['ok'] ?? null ) === true );

	dvAnswer( $a, 'crm-projects/phase', [ 'id' => $project, 'phase' => '' ] );

	check( 'a phase with no project in it changes to any division', dvAnswer( $a, 'elements/save', $edit( 'beta' ) ) === '200 -' && ( $change( $a, 'alpha' )['ok'] ?? null ) === true );

	check( 'a division that no element has is refused as the division of a phase, at both doors: 400 crm_phase_division_unknown at the field division, and a result that is not ok', dvAnswer( $a, 'elements/save', $edit( 'nothing' ) ) === '400 crm_phase_division_unknown'
		&& ( static function() use ( &$a, $change ): bool { $result = []; ninoErrors( static function() use ( &$a, $change, &$result ): void { $result = $change( $a, 'nothing' ); } ); return ( $result['ok'] ?? null ) === false; } )() );
	check( 'a division that is no text is refused too', dvAnswer( $a, 'elements/save', $edit( '' ) ) === '200 -' && dvAnswer( $a, 'elements/save', [ 'type' => 'crm-phases', 'uri' => 'p-all', 'locale' => 'de_DE', 'isNew' => false, 'fields' => [ 'division' => [ 'alpha' ] ] ] ) === '400 crm_phase_division_unknown' );

	check( 'a new phase is made with a division at both doors, and one that no element has is refused', dvPhase( $a, 'p-new', 'beta', 60 ) === '200 -' && dvPhase( $a, 'p-bad', 'nothing', 61 ) === '400 crm_phase_division_unknown' && ( \Nino\Elements::save( $a, 'crm-phases', 'p-two', 'de_DE', [ 'title' => 'Two', 'order' => 62, 'division' => 'beta' ], [ 'new' => true ] )['ok'] ?? null ) === true
		&& array_column( \Nino\Modules\Crm\Projects::phases( $a ), 'division', 'key' )['p-new'] === 'beta' && in_array( 'p-bad', \Nino\Modules\Crm\Projects::phaseKeys( $a ), true ) === false );

	// A phase of a division whose element is gone: the phase stays savable while the write does not change it
	dvPhase( $a, 'p-old', 'beta', 70 );
	dvAnswer( $a, 'crm-projects/phase', [ 'id' => $project, 'phase' => 'p-old' ] );
	dvAnswer( $a, 'crm-projects/division', [ 'id' => $project, 'division' => 'beta' ] );
	dvOrphan( $a, [ 'beta' ] );

	check( 'a phase whose division has no element is saved while the write leaves the division, is saved with the same key sent a second time, and is refused another key that has no element', dvAnswer( $a, 'elements/save', [ 'type' => 'crm-phases', 'uri' => 'p-old', 'locale' => 'de_DE', 'isNew' => false, 'fields' => [ 'title' => 'Old, renamed' ] ] ) === '200 -'
		&& dvAnswer( $a, 'elements/save', [ 'type' => 'crm-phases', 'uri' => 'p-old', 'locale' => 'de_DE', 'isNew' => false, 'fields' => [ 'division' => 'beta' ] ] ) === '200 -' && dvAnswer( $a, 'elements/save', [ 'type' => 'crm-phases', 'uri' => 'p-old', 'locale' => 'de_DE', 'isNew' => false, 'fields' => [ 'division' => 'other' ] ] ) === '400 crm_phase_division_unknown' );
}
catch( \Throwable $e ) {
	dvCrashed( 'a phase that changes its division', $e );
}

// A project with no division does not hold a phase back from a division
try {

	echo "A phase and the projects with no division\n";

	[ $home, $a ] = dvWorld( 'divisions-phase-none' );
	dvMake( $a, 'alpha', 'Alpha', 10 );
	dvMake( $a, 'beta', 'Beta', 20 );
	dvPhase( $a, 'p-one', '', 50 );
	dvPhase( $a, 'p-two', '', 60 );
	$ada = dvBody( $a, 'crm-clients/save', [ 'name' => 'Ada Example', 'division' => 'alpha' ] )['client'] ?? [];
	$bea = dvBody( $a, 'crm-clients/save', [ 'name' => 'Bea Example', 'division' => 'beta' ] )['client'] ?? [];
	$cyd = dvBody( $a, 'crm-clients/save', [ 'name' => 'Cyd Example' ] )['client'] ?? [];
	$none = dvProject( $a, (string) $cyd['number'], 'None' );
	$other = dvProject( $a, (string) $bea['number'], 'Beta project' );
	dvProject( $a, (string) $ada['number'], 'Alpha project' );
	$edit = static fn( string $key, string $division ): array => [ 'type' => 'crm-phases', 'uri' => $key, 'locale' => 'de_DE', 'isNew' => false, 'fields' => [ 'division' => $division ] ];
	$panel = static fn( array &$appData, string $key, string $division ): array => \Nino\Elements::save( $appData, 'crm-phases', $key, 'de_DE', [ 'division' => $division ], [ 'new' => false ] );

	dvAnswer( $a, 'crm-projects/phase', [ 'id' => $none, 'phase' => 'p-one' ] );

	check( 'a project with no division in a phase does not stop the phase from changing to a division: it goes through at the endpoint and where the Elements panel writes', dvAnswer( $a, 'elements/save', $edit( 'p-one', 'alpha' ) ) === '200 -'
		&& ( $panel( $a, 'p-one', 'beta' )['ok'] ?? null ) === true && dvAnswer( $a, 'elements/save', $edit( 'p-one', 'alpha' ) ) === '200 -' && array_column( \Nino\Modules\Crm\Projects::phases( $a ), 'division', 'key' )['p-one'] === 'alpha' && \Nino\Modules\Crm\Projects::get( $a, $none )['phase'] === 'p-one' );

	dvAnswer( $a, 'crm-projects/phase', [ 'id' => $none, 'phase' => 'p-two' ] );
	dvAnswer( $a, 'crm-projects/phase', [ 'id' => $other, 'phase' => 'p-two' ] );
	[ $status, $body ] = dvPost( $a, 'elements/save', $edit( 'p-two', 'alpha' ) );
	$result = [];
	ninoErrors( static function() use ( &$a, $panel, &$result ): void { $result = $panel( $a, 'p-two', 'alpha' ); } );
	\Nino\Modules\Crm\Projects::forget( $a );

	check( 'where projects of another division are in the phase too, the refusal counts only those: 409 crm_phase_division with 1 - not 2, the project with no division is none of them - at the endpoint, and the sentence of the Elements panel names the number 1 and not 2', $status === 409 && ( $body['code'] ?? '' ) === 'crm_phase_division' && ( $body['params'] ?? null ) === [ 1 ]
		&& ( $result['ok'] ?? null ) === false && substr_count( (string) $surface['de_DE']['veto.phase-division-used'], '%s' ) === 2 && str_contains( (string) ( $result['error'] ?? '' ), vsprintf( (string) $surface['de_DE']['veto.phase-division-used'], [ 'p-two', '1' ] ) ) === true && array_column( \Nino\Modules\Crm\Projects::phases( $a ), 'division', 'key' )['p-two'] === '' );
}
catch( \Throwable $e ) {
	dvCrashed( 'a phase and the projects with no division', $e );
}

// A key that is stored on a project and has no element
try {

	echo "A project with a key that no element has\n";

	[ $home, $a ] = dvWorld( 'divisions-project-orphan' );
	dvMake( $a, 'alpha', 'Alpha', 10 );
	dvMake( $a, 'beta', 'Beta', 20 );
	dvPhase( $a, 'p-alpha', 'alpha', 50 );
	$ada = dvBody( $a, 'crm-clients/save', [ 'name' => 'Ada Example', 'division' => 'alpha' ] )['client'] ?? [];
	$project = dvProject( $a, (string) $ada['number'], 'Orphan' );
	dvAnswer( $a, 'crm-projects/phase', [ 'id' => $project, 'phase' => 'p-alpha' ] );

	// Phases that name a division the deletion of which is refused: the elements go with no veto
	dvOrphan( $a, [ 'alpha' ] );

	$shown = dvBody( $a, 'crm-projects/get', [ 'id' => $project ] );

	check( 'the division of a project whose element is gone is still stored and is read as it is: get(), state(), list() and the answers of the endpoint carry the key, never \'\'', \Nino\Modules\Crm\Projects::get( $a, $project )['division'] === 'alpha' && \Nino\Modules\Crm\Projects::state( $a, $project )['division'] === 'alpha'
		&& array_column( \Nino\Modules\Crm\Projects::list( $a ), 'division', 'id' )[$project] === 'alpha' && ( $shown['project']['division'] ?? null ) === 'alpha' && dvRow( $a, $project )['division'] === 'alpha' );
	check( 'the phase of the project is still its phase: a division that is gone does not take it out', \Nino\Modules\Crm\Projects::get( $a, $project )['phase'] === 'p-alpha' );

	check( 'the project is savable: its phase is changed, its star is set, and the element is saved, while the call does not name another division', dvAnswer( $a, 'crm-projects/phase', [ 'id' => $project, 'phase' => 'mix' ] ) === '200 -' && dvAnswer( $a, 'crm-projects/favorite', [ 'id' => $project, 'on' => true ] ) === '200 -'
		&& dvAnswer( $a, 'elements/save', [ 'type' => 'crm-projects', 'uri' => $project, 'locale' => 'de_DE', 'isNew' => false, 'fields' => [ 'title' => 'Orphan, renamed' ] ] ) === '200 -' && \Nino\Modules\Crm\Projects::get( $a, $project )['division'] === 'alpha' );
	check( 'the key it has is valid when it is sent a second time, and a phase of that key fits it', dvAnswer( $a, 'crm-projects/division', [ 'id' => $project, 'division' => 'alpha' ] ) === '200 -' && \Nino\Modules\Crm\Projects::get( $a, $project )['division'] === 'alpha' );
	check( 'another key that has no element is refused, and a division that is there and none are valid; the project is as the new key says', dvAnswer( $a, 'crm-projects/division', [ 'id' => $project, 'division' => 'other' ] ) === '400 crm_projects_division' && \Nino\Modules\Crm\Projects::get( $a, $project )['division'] === 'alpha'
		&& dvAnswer( $a, 'crm-projects/division', [ 'id' => $project, 'division' => 'beta' ] ) === '200 -' && \Nino\Modules\Crm\Projects::get( $a, $project )['division'] === 'beta' && dvAnswer( $a, 'crm-projects/division', [ 'id' => $project, 'division' => '' ] ) === '200 -' );

	check( 'the list of the projects and the card carry the divisions with them (the head of the answer), and the divisions of the clients list too', array_column( dvBody( $a, 'crm-projects/list' )['divisions'] ?? [], 'key' ) === [ 'beta' ] && array_column( $shown['divisions'] ?? [], 'key' ) === [ 'beta' ] );
}
catch( \Throwable $e ) {
	dvCrashed( 'a project with a key that no element has', $e );
}

// The tasks the app lists: each project with the key of its division, which the switch of the divisions narrows the tabs by
try {

	echo "The projects of the app of the tasks\n";

	[ $home, $a ] = dvWorld( 'divisions-tasks' );
	dvMake( $a, 'alpha', 'Alpha', 10 );
	$ada = dvBody( $a, 'crm-clients/save', [ 'name' => 'Ada Example', 'division' => 'alpha' ] )['client'] ?? [];
	$bea = dvBody( $a, 'crm-clients/save', [ 'name' => 'Bea Example' ] )['client'] ?? [];
	$withDivision = dvProject( $a, (string) $ada['number'], 'Of alpha' );
	$without = dvProject( $a, (string) $bea['number'], 'Of none' );
	$idle = dvProject( $a, (string) $ada['number'], 'Of alpha, no task' );
	dvAnswer( $a, 'crm-tasks/add', [ 'project' => $withDivision, 'text' => 'One task' ] );
	dvAnswer( $a, 'crm-tasks/add', [ 'project' => $without, 'text' => 'Another task' ] );
	\Nino\Modules\Crm\Db::exec( $a, 'UPDATE project_states SET division = \'gone\' WHERE project = :id', [ 'id' => $without ] );
	\Nino\Modules\Crm\Projects::forget( $a );
	$open = dvBody( $a, 'crm-tasks/open' );

	check( 'the projects of the app of the tasks name the division of each - a key no element has too, and none as \'\' - those with open tasks and the others alike', array_column( $open['projects'] ?? [], 'division', 'id' ) === [ $withDivision => 'alpha', $without => 'gone' ] && array_column( $open['others'] ?? [], 'division', 'id' ) === [ $idle => 'alpha' ] );
}
catch( \Throwable $e ) {
	dvCrashed( 'the projects of the app of the tasks', $e );
}

// Without a division
try {

	echo "No division at all\n";

	[ $home, $a ] = dvWorld( 'divisions-project-none' );
	$ada = dvBody( $a, 'crm-clients/save', [ 'name' => 'Ada Example' ] )['client'] ?? [];
	$project = dvProject( $a, (string) $ada['number'], 'Plain' );
	$list = dvBody( $a, 'crm-projects/list' );
	$card = dvBody( $a, 'crm-projects/get', [ 'id' => $project ] );

	check( 'where the owner made no division the answers are as they were besides the two new keys: division \'\' on the project and on the phases, divisions [] at the head', ( $list['divisions'] ?? null ) === [] && ( $card['divisions'] ?? null ) === [] && $list['projects'][0]['division'] === '' && $card['project']['division'] === ''
		&& array_unique( array_column( $list['phases'], 'division' ) ) === [ '' ] && array_keys( $list['phases'][0] ) === [ 'key', 'title', 'division' ] && array_keys( $list ) === [ 'missing', 'native', 'phases', 'divisions', 'projects' ] );
	check( 'a project is put into every phase of the unit, and a division is refused: there is none', dvAnswer( $a, 'crm-projects/phase', [ 'id' => $project, 'phase' => 'recording' ] ) === '200 -' && dvAnswer( $a, 'crm-projects/division', [ 'id' => $project, 'division' => 'alpha' ] ) === '400 crm_projects_division'
		&& dvAnswer( $a, 'crm-projects/division', [ 'id' => $project, 'division' => '' ] ) === '200 -' && \Nino\Modules\Crm\Projects::get( $a, $project )['phase'] === 'recording' );
}
catch( \Throwable $e ) {
	dvCrashed( 'no division at all', $e );
}

// The test phase
try {

	echo "The test phase\n";

	[ $home, $a ] = dvWorld( 'divisions-wipe' );
	dvMake( $a, 'alpha', 'Alpha', 10 );
	$client = (int) ( dvBody( $a, 'crm-clients/save', [ 'name' => 'Ada Example' ] )['client']['id'] ?? 0 );
	\Nino\Modules\Crm\Db::exec( $a, 'UPDATE clients SET division = \'alpha\' WHERE id = :id', [ 'id' => $client ] );
	\Nino\Modules\Crm\Db::exec( $a, 'INSERT INTO project_states ( project, division ) VALUES ( \'00001\', \'alpha\' )' );
	$answer = dvAnswer( $a, 'crm/wipe', [ 'confirm' => $wipeWord ] );

	check( 'the test phase deletes the clients and the rows of the projects with their division and leaves the divisions: the type file has the element, and no row names it any more', trim( $wipeWord ) !== '' && $answer === '200 -' && dvCount( $a, 'clients' ) === 0 && dvCount( $a, 'project_states' ) === 0 && \Nino\Modules\Crm\Divisions::keys( $a ) === [ 'alpha' ]
		&& \Nino\Modules\Crm\Divisions::used( $a, 'alpha' )['used'] === false );
}
catch( \Throwable $e ) {
	dvCrashed( 'the test phase', $e );
}

ninoDone( $a );

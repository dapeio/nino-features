<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-expenses-smoke.php		The test of the feature CrmExpenses, the expenses and the income without an invoice in the CRM, as far as the package goes: the package is installed on an instance that has none and holds the
 *														three tables with their checks, raising the schema a second time changes nothing, the package that is off enters nothing and has no action and no script, the core that is off lets init() enter
 *														nothing, and the panel carries the permission. Every request goes the way a request of the site goes - the route, the guard of the token, the session, the permission, the endpoint /crm/api - over
 *														a project whose features Basis, Crm and CrmExpenses are on. One pin for each behaviour, over the structure and never the words. It travels with the feature and runs against the checkout three levels
 *														up, or the one NINO_ROOT names.
 *
 *	Usage: php features/CrmExpenses/tests/crm-expenses-smoke.php
 *	       NINO_ROOT=../nino php features/CrmExpenses/tests/crm-expenses-smoke.php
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
function ceCopy( string $from, string $to ): void {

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
function ceRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/*	The features directory of the suite: a folder of its own, made for the run, with copies of the features the package stands on and the package itself - never the folder of the catalogue	*/
$features = sys_get_temp_dir(). '/nino-crm-expenses-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Crm', 'CrmExpenses' ] as $name )
	ceCopy( $catalogue. '/'. $name, $features. '/'. $name );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-expenses-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );

require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it, with the session of the account that is signed in
 *
 *	@param		string		$sandbox							The directory of the project
 *	@param		array|null	$session						What the session holds; null for a visitor
 *
 *	@return 	array
 */
function ceRequest( string $sandbox, ?array $session = null ): array {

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

const CE_ACCOUNTS = [
	'admin@example.org'		=> [ 'admin password', [ '/*' ] ],
	'crm@example.org'			=> [ 'crm password', [ '/_admin/crm/manage' ] ],
	'books@example.org'		=> [ 'books password', [ '/_admin/crm/manage', '/_admin/crm-expenses/manage' ] ],
];

/**
 *	A project with Basis and, where asked, the core and the package switched on, and the accounts of the suite
 *
 *	@param		string		$name
 *	@param		array 		$only					The features to switch on, in order
 *
 *	@return 	array											[ the directory of the project, the sessions of the accounts by their address ]
 */
function ceWorld( string $name, array $only = [ 'basis', 'crm', 'crm-expenses' ] ): array {

	$project = ninoSandbox( $name );
	$GLOBALS['ceSandboxes'][] = ninoSandboxDir( $project );

	foreach( $only as $key )
		\Nino\Features::activate( $project, $key );

	$where = ninoSandboxDir( $project );
	$a = ceRequest( $where );
	$sessions = [];

	foreach( CE_ACCOUNTS as $mail => [ $password, $perms ] )
		\Nino\Auth::insertUser( $a, $mail, $password, $perms );

	foreach( CE_ACCOUNTS as $mail => [ $password ] ) {
		$b = ceRequest( $where );
		\Nino\Auth::loginUser( $b, $mail, $password );
		$sessions[$mail] = $_SESSION;
	}

	check( 'the world of the suite, '. $name. ', starts with no warning or notice of PHP', ninoWarnings() === [] );

	return [ $where, $sessions ];
}

/**
 *	One post to the endpoint, the way the page makes it: the request of the site, the route, the guard of the token, the callbacks of the route
 *
 *	@param		string		$where
 *	@param		array|null	$session
 *	@param		string		$action
 *
 *	@return 	array											[ status, body ]
 */
function cePost( string $where, ?array $session, string $action ): array {

	$a = ceRequest( $where, $session );
	$server = [ 'REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => \Nino\Csrf::getToken( $a ) ];

	$request = ninoVisit( $a, '/crm/api', 'POST', $server );
	$request['/nino/http/request']['body'] = json_encode( [ 'action' => $action, 'data' => [] ] );

	$posted = $_POST;
	$_POST = [];

	try {
		\Nino\Http::response( $a, $request );
	}
	finally {
		$_POST = $posted;
	}

	$body = $request['/nino/http/response']['body'] ?? null;

	return [ (int) $request['/nino/http/response']['statusCode'], is_array( $body ) === true ? json_decode( (string) json_encode( $body ), true ) : $body ];
}

/**
 *	Run a statement over the database of a world
 *
 *	@param		string		$where
 *	@param		string		$sql
 *	@param		array 		$params
 *
 *	@return 	string										'' where the database took it, else the word of its refusal
 */
function ceTry( string $where, string $sql, array $params = [] ): string {

	$a = ceRequest( $where );
	$said = '';

	try {
		\Nino\Modules\Crm\Db::exec( $a, $sql, $params );
	}
	catch( \PDOException $e ) {
		$said = $e->getMessage();
	}
	finally {
		\Nino\Modules\Crm\Db::close( $a );
	}

	return $said;
}

/**
 *	The rows of a query over the database of a world
 *
 *	@param		string		$where
 *	@param		string		$sql
 *
 *	@return 	array
 */
function ceRows( string $where, string $sql ): array {

	$a = ceRequest( $where );
	$rows = \Nino\Modules\Crm\Db::rows( $a, $sql );
	\Nino\Modules\Crm\Db::close( $a );

	return $rows;
}

/**
 *	The values of an entry that the tables accept, with the ones of a test put over them
 *
 *	@param		array 		$over
 *
 *	@return 	array											The columns and their values
 */
function ceEntry( array $over = [] ): array {

	static $number = 0;
	$number++;

	return $over + [ 'kind' => 'expense', 'number' => 'B2027-'. sprintf( '%04d', $number ), 'paid_on' => '2027-03-04', 'year' => 2027, 'amount' => -1250, 'category' => 'other', 'share' => 100, 'subject' => 'Ink', 'created' => '2027-03-04T10:00:00Z', 'updated' => '2027-03-04T10:00:00Z' ];
}

/**
 *	Put a row into a table and say what the database made of it
 *
 *	@param		string		$where
 *	@param		string		$table
 *	@param		array 		$row
 *
 *	@return 	string										'' where it was taken, else the word of the refusal
 */
function ceInsert( string $where, string $table, array $row ): string {

	return ceTry( $where, 'INSERT INTO '. $table. ' ( '. implode( ', ', array_keys( $row ) ). ' ) VALUES ( :'. implode( ', :', array_keys( $row ) ). ' )', $row );
}

/**
 *	The shape of the file: every table, index and its statement, and the versions the file keeps
 *
 *	@param		string		$where
 *
 *	@return 	array
 */
function ceShape( string $where ): array {

	return [ ceRows( $where, 'SELECT type, name, sql FROM sqlite_master ORDER BY type, name' ), ceRows( $where, 'SELECT * FROM schema_versions ORDER BY 1' ) ];
}

echo "\nThe package and the places it docks to\n";

[ $where, $s ] = ceWorld( 'main' );
$a = ceRequest( $where, $s['admin@example.org'] );
$first = $a;

check( 'the package is on with the core, and its key and permission are what the manifest and the panel say', \Nino\Modules\Crm::featureOn( $a, 'crm-expenses' ) === true && \Nino\Modules\CrmExpenses::KEY === 'crm-expenses'
	&& \Nino\Modules\CrmExpenses::PERM === '/_admin/crm-expenses/manage' && ( (array) include $source. '/feature.php' )['key'] === \Nino\Modules\CrmExpenses::KEY && ( (array) include $source. '/feature.php' )['requires'] === [ 'crm' ] );
check( 'the package enters its schema at version 1 and nothing else: no action, no step of the deletion or of the test phase, no hook', ( \Nino\Modules\Crm\Db::versions( $a )['crm-expenses'] ?? 0 ) === 1
	&& array_filter( array_keys( \Nino\Modules\Crm\Api::actions( $a ) ), static fn( string $action ): bool => str_starts_with( $action, 'crm-expenses/' ) ) === []
	&& array_filter( \Nino\Modules\Crm\Surface\Scripts::entries( $a ), static fn( array $entry ): bool => str_contains( (string) json_encode( $entry ), 'CrmExpenses' ) ) === []
	&& array_key_exists( 'expenses', \Nino\Modules\Crm\Erasure::entered( $a ) ) === false );
check( 'init() opens no database: the file of the CRM is not there before a request that asks for it', is_file( $where. '/data/crm.sqlite' ) === false && is_file( $where. '/private/data/crm.sqlite' ) === false
	&& array_filter( (array) glob( $where. '/{,private/}{,data/}crm.sqlite*', GLOB_BRACE ) ) === [] );

$panels = array_filter( \Nino\Admin\Admin::allPanels( $a ), static fn( array $panel ): bool => $panel['perm'] === '/_admin/crm-expenses/manage' );
check( 'the workbench has one panel that carries the permission of the package, and the roles tab offers it', count( $panels ) === 1 && ( array_values( $panels )[0]['class'] ?? '' ) === \Nino\Modules\CrmExpenses\Admin::class
	&& array_values( array_filter( \Nino\Modules\Users\Admin::permOptions( $a ), static fn( array $option ): bool => $option['perm'] === '/_admin/crm-expenses/manage' && $option['offered'] === true && $option['label'] === '/_admin/crm-expenses/nav' ) ) !== [] );
$words = [ 'de_DE' => (array) include $source. '/text/de_DE.php', 'en_US' => (array) include $source. '/text/en_US.php' ];
check( 'the name of the panel and the sentence of its pane are words of both languages of the workbench', array_keys( $words['de_DE'] ) === [ '[[/_admin/crm-expenses/intro]]', '[[/_admin/crm-expenses/nav]]' ] && array_keys( $words['en_US'] ) === array_keys( $words['de_DE'] ) && array_filter( array_merge( $words['de_DE'], $words['en_US'] ), static fn( string $word ): bool => $word === '' ) === [] );
$pane = array_values( $panels )[0] ?? [];
check( 'the pane of the panel is a template and no script: the panel has a template, no asset and no action, and the file of the template is there', ( $pane['template'] ?? '' ) !== '' && ( $pane['assets'] ?? null ) === [] && \Nino\Modules\CrmExpenses\Admin::actions() === [] && is_file( $source. '/templates/panel.tpl' ) === true );
check( 'no warning or notice of PHP was raised by the docking', ninoWarnings() === [] );

echo "\nThe schema, from nothing\n";

$tables = array_column( ceRows( $where, 'SELECT name FROM sqlite_master WHERE type = \'table\' AND name IN ( \'entries\', \'entry_files\', \'handovers\' ) ORDER BY name' ), 'name' );
check( 'on an instance that had no database the first request makes it, with the three tables of the package', $tables === [ 'entries', 'entry_files', 'handovers' ] && array_filter( (array) glob( $where. '/{,private/}{,data/}crm.sqlite', GLOB_BRACE ) ) !== [] );
check( 'the file keeps the version of the package', ( ceRows( $where, 'SELECT version FROM schema_versions WHERE package = \'crm-expenses\'' )[0]['version'] ?? null ) === 1 || ( \Nino\Modules\Crm\Db::versions( ceRequest( $where ) )['crm-expenses'] ?? 0 ) === 1 );

$columns = static fn( string $table ): array => array_column( ceRows( $where, 'PRAGMA table_info( '. $table. ' )' ), 'name' );
check( 'entries has the columns of the schema, and none that names a client or a project', $columns( 'entries' ) === [ 'id', 'kind', 'number', 'paid_on', 'receipt_date', 'year', 'amount', 'category', 'share', 'party', 'subject', 'reference', 'foreign_service', 'division', 'note', 'state', 'version', 'draft_mark', 'created', 'updated' ] );
check( 'entry_files has the columns of the schema', $columns( 'entry_files' ) === [ 'id', 'entry_id', 'path', 'sha256', 'bytes', 'type', 'name', 'created' ] );
check( 'handovers has the columns of the schema', $columns( 'handovers' ) === [ 'id', 'year', 'at', 'by', 'entries', 'income', 'expenses' ] );
$indexes = array_column( ceRows( $where, 'SELECT name FROM sqlite_master WHERE type = \'index\' AND tbl_name IN ( \'entries\', \'entry_files\', \'handovers\' ) AND sql IS NOT NULL ORDER BY name' ), 'name' );
check( 'the indexes of the schema are there: the year with the day, the mark of a draft, the entry of a file and the year of a handover', $indexes === [ 'entries_draft_mark', 'entries_year_paid', 'entry_files_entry', 'handovers_year' ] );

echo "\nThe checks of the tables\n";

check( 'an entry that the tables accept is taken', ceInsert( $where, 'entries', ceEntry() ) === '' );
$one = (int) ( ceRows( $where, 'SELECT id FROM entries LIMIT 1' )[0]['id'] ?? 0 );

foreach( [ 'an amount of 0' => [ 'amount' => 0 ], 'a kind that is none' => [ 'kind' => 'refund' ], 'a share of 101' => [ 'share' => 101 ], 'a share below 0' => [ 'share' => -1 ], 'a state that is none' => [ 'state' => 'deleted' ],
	'a foreign service of 2' => [ 'foreign_service' => 2 ], 'no subject' => [ 'subject' => null ], 'no day of payment' => [ 'paid_on' => null ] ] as $why => $over )
	check( "an entry with $why is refused by the table", ceInsert( $where, 'entries', ceEntry( $over ) ) !== '' );

check( 'the edges are taken: a share of 0 and of 100, a refund, an income, a cancelled entry, a foreign service', ceInsert( $where, 'entries', ceEntry( [ 'share' => 0 ] ) ) === '' && ceInsert( $where, 'entries', ceEntry( [ 'share' => 100, 'amount' => 500 ] ) ) === ''
	&& ceInsert( $where, 'entries', ceEntry( [ 'kind' => 'income', 'category' => 'income' ] ) ) === '' && ceInsert( $where, 'entries', ceEntry( [ 'state' => 'void', 'foreign_service' => 1 ] ) ) === '' );
check( 'a number is given to one entry only', ceInsert( $where, 'entries', ceEntry( [ 'number' => 'B2027-0001' ] ) ) !== '' );
check( 'a mark of a draft is given to one entry only while it is not empty', ceInsert( $where, 'entries', ceEntry( [ 'draft_mark' => 'mark-1' ] ) ) === '' && ceInsert( $where, 'entries', ceEntry( [ 'draft_mark' => 'mark-1' ] ) ) !== ''
	&& ceInsert( $where, 'entries', ceEntry() ) === '' && ceInsert( $where, 'entries', ceEntry() ) === '' );
$defaults = ceRows( $where, 'SELECT receipt_date, party, reference, foreign_service, division, note, state, version, draft_mark FROM entries WHERE id = '. $one )[0] ?? [];
check( 'an entry that names only what it must is active, at version 1, with every other field empty and no foreign service', $defaults === [ 'receipt_date' => '', 'party' => '', 'reference' => '', 'foreign_service' => 0, 'division' => '', 'note' => '', 'state' => 'active', 'version' => 1, 'draft_mark' => '' ] );

$file = static fn( array $over = [] ): array => $over + [ 'entry_id' => $one, 'path' => 'receipts/2027/a.pdf', 'sha256' => str_repeat( 'a', 64 ), 'bytes' => 10, 'type' => 'pdf', 'name' => 'a.pdf', 'created' => '2027-03-04T10:00:00Z' ];
check( 'a file of an entry is taken', ceInsert( $where, 'entry_files', $file() ) === '' );

foreach( [ 'a type that is none' => [ 'type' => 'svg', 'path' => 'x1' ], 'an entry that is not there' => [ 'entry_id' => 999999, 'path' => 'x2' ], 'a path that is there' => [] ] as $why => $over )
	check( "a file with $why is refused by the table", ceInsert( $where, 'entry_files', $file( $over ) ) !== '' );

foreach( [ 'pdf', 'jpg', 'png', 'xml' ] as $type )
	check( "the type $type is taken", ceInsert( $where, 'entry_files', $file( [ 'type' => $type, 'path' => 'receipts/2027/t.'. $type ] ) ) === '' );

check( 'an entry with a file is not deleted, and one without is', ceTry( $where, 'DELETE FROM entries WHERE id = '. $one ) !== '' && ceRows( $where, 'SELECT COUNT(*) AS n FROM entries WHERE id = '. $one )[0]['n'] === 1
	&& ceTry( $where, 'DELETE FROM entries WHERE number = :n', [ 'n' => 'B2027-0002' ] ) === '' );
check( 'a handover is taken, and has no foreign key to an entry', ceInsert( $where, 'handovers', [ 'year' => 2027, 'at' => '2028-01-10T08:00:00Z', 'by' => 'books@example.org', 'entries' => 3, 'income' => 100, 'expenses' => 200 ] ) === ''
	&& ceRows( $where, 'PRAGMA foreign_key_list( handovers )' ) === [] );
check( 'no row of the package names a client or a project: no foreign key leads to the clients', array_filter( [ 'entries', 'entry_files', 'handovers' ], static fn( string $table ): bool => array_filter( ceRows( $where, 'PRAGMA foreign_key_list( '. $table. ' )' ), static fn( array $key ): bool => $key['table'] !== 'entries' ) !== [] ) === [] );
check( 'no warning or notice of PHP was raised by the tables', ninoWarnings() === [] );

echo "\nThe schema raised a second time\n";

$before = ceShape( $where );
$raised = [];

for( $round = 0; $round < 2; $round++ ) {
	$b = ceRequest( $where, $s['admin@example.org'] );
	$raised[] = \Nino\Modules\CrmExpenses::upgrade( $b, '0.0.0' );
	\Nino\Modules\Crm\Db::close( $b );
}

check( 'upgrade() says yes twice, and the file has the same tables, indexes, statements and versions', $raised === [ true, true ] && ceShape( $where ) === $before );
check( 'the rows are as they were', (int) ceRows( $where, 'SELECT COUNT(*) AS n FROM entries' )[0]['n'] > 0 && ceRows( $where, 'SELECT COUNT(*) AS n FROM entries WHERE id = '. $one )[0]['n'] === 1 );

[ $wherePlain, $sPlain ] = ceWorld( 'upgrade', [ 'basis', 'crm', 'crm-expenses' ] );
$c = ceRequest( $wherePlain );
$made = \Nino\Modules\CrmExpenses::upgrade( $c, '0.0.0' );
\Nino\Modules\Crm\Db::close( $c );
check( 'upgrade() on an instance whose database does not exist makes the three tables', $made === true && array_column( ceRows( $wherePlain, 'SELECT name FROM sqlite_master WHERE type = \'table\' AND name IN ( \'entries\', \'entry_files\', \'handovers\' ) ORDER BY name' ), 'name' ) === [ 'entries', 'entry_files', 'handovers' ] );
check( 'no warning or notice of PHP was raised by the upgrades', ninoWarnings() === [] );

echo "\nThe package switched off\n";

[ $whereOff, $sOff ] = ceWorld( 'off', [ 'basis', 'crm' ] );
$off = ceRequest( $whereOff, $sOff['admin@example.org'] );
check( 'with the package not on it is not on: no schema, no action, no script, no panel with its permission, no table', \Nino\Modules\Crm::featureOn( $off, 'crm-expenses' ) === false && array_key_exists( 'crm-expenses', \Nino\Modules\Crm\Db::versions( $off ) ) === false
	&& array_filter( array_keys( \Nino\Modules\Crm\Api::actions( $off ) ), static fn( string $action ): bool => str_starts_with( $action, 'crm-expenses/' ) ) === []
	&& array_filter( \Nino\Modules\Crm\Surface\Scripts::entries( $off ), static fn( array $entry ): bool => str_contains( (string) json_encode( $entry ), 'CrmExpenses' ) ) === []
	&& array_filter( \Nino\Admin\Admin::allPanels( $off ), static fn( array $panel ): bool => $panel['perm'] === '/_admin/crm-expenses/manage' ) === []
	&& array_filter( \Nino\Modules\Crm\Db::rows( $off, 'SELECT name FROM sqlite_master WHERE name IN ( \'entries\', \'entry_files\', \'handovers\' )' ) ) === [] );
[ $status, $body ] = cePost( $whereOff, $sOff['admin@example.org'], 'crm-expenses/list' );
[ $statusOther, $bodyOther ] = cePost( $whereOff, $sOff['admin@example.org'], 'crm-expenses-nonsense/list' );
check( 'an action of the package that is off is none: the answer is the one for a name nobody entered', $status === $statusOther && $body === $bodyOther && $status !== 200 );

echo "\nThe core switched off\n";

[ $whereCore, $sCore ] = ceWorld( 'core', [ 'basis', 'crm', 'crm-expenses' ] );
$configFile = $whereCore. '/private/config.php';
$config = (array) include $configFile;
$listed = $config['/nino/modules'];
$config['/nino/modules'] = array_values( array_diff( array_map( 'strval', (array) $listed ), [ '\\Nino\\Modules\\Crm' ] ) );
$rewritten = count( $config['/nino/modules'] ) === count( $listed ) - 1;
file_put_contents( $configFile, '<?php return '. var_export( $config, true ). ';' );
$noCore = ceRequest( $whereCore );
check( 'with the core off and the package listed, init() enters nothing: no schema, no action, no script, and no file of the database', $rewritten === true && \Nino\Modules\Crm::featureOn( $noCore, 'crm' ) === false
	&& array_key_exists( 'crm-expenses', \Nino\Modules\Crm\Db::versions( $noCore ) ) === false && array_filter( array_keys( \Nino\Modules\Crm\Api::actions( $noCore ) ), static fn( string $action ): bool => str_starts_with( $action, 'crm-expenses/' ) ) === []
	&& array_filter( \Nino\Modules\Crm\Surface\Scripts::entries( $noCore ), static fn( array $entry ): bool => str_contains( (string) json_encode( $entry ), 'CrmExpenses' ) ) === []
	&& array_filter( (array) glob( $whereCore. '/{,private/}{,data/}crm.sqlite*', GLOB_BRACE ) ) === [] );
check( 'no warning or notice of PHP was raised by the core that is off', ninoWarnings() === [] );

echo "\n";

foreach( (array) ( $GLOBALS['ceSandboxes'] ?? [] ) as $folder )
	ceRemove( $folder );

ceRemove( $features );
ninoDone( $first );

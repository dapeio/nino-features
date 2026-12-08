<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-files-probes-smoke.php		The package probed from the outside, over real requests: every action of the package with no data and with ids that name nothing (no 5xx, no log of PHP, nothing changed), the same page and the same answers whichever order the
 *																packages of a site are initialised in, the package off and removed with its data in the database (the register names it, the deletion and the test phase refuse and say which package), and a package that holds files that
 *																cannot be trusted - by the actions and by the operations of Files - holds every change.
 *
 *	Usage: php features/CrmFiles/tests/crm-files-probes-smoke.php
 *	       NINO_ROOT=../nino php features/CrmFiles/tests/crm-files-probes-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-files-probes-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'Pdf', 'CrmDocuments', 'CrmFiles', 'CrmPortal', 'CrmMediareview' ] as $name )
	cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

cfCopy( __DIR__. '/fixtures/CrmFilesHold', $features. '/CrmFilesHold' );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-files-probes-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['cfSandboxes'] ?? [] ) as $folder )
		cfRemove( (string) $folder );

	cfRemove( $features );
} );

require __DIR__. '/world.php';

$actionsOf = static fn( array &$web ): array => array_keys( array_filter( \Nino\Modules\Crm\Api::actions( $web ), static fn( array $one ): bool => $one['package'] === 'crm-files' ) );

/**
 *	What a request can change in the package and in Files: the index of Files, its rows of the package and the bytes that are stored
 *
 *	@return 	string										One text that is the same where nothing changed
 */
$state = static function( array &$web, string $where ): string {

	$bytes = (array) glob( $where. '/private/data/files/*' );
	sort( $bytes );

	return json_encode( [ cfIndex( $web ), cfRows( $web, 'SELECT * FROM files_folders ORDER BY project' ), cfRows( $web, 'SELECT * FROM files_downloads ORDER BY project' ), cfRows( $web, 'SELECT * FROM files_closing ORDER BY grp' ), array_map( 'basename', $bytes ) ] ) ?: '';
};

// --- Probe: every action, with nothing and with ids that name nothing --------------------------------------------------------------

echo "Files without the portal: every action with nothing and with ids that name nothing\n";

[ $project, $where ] = cfWorld( 'cf-probes-actions' );
$web = cfRequest( $where );
cfSignIn( $web, 'admin@example.org' );
ninoWarnings();

$ada = cfClient( $web );
$made = cfProject( $web, (int) $ada['id'], 'Probe' );
$folder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $made['project']['id'] );
$song = cfFile( $web, $folder, 'Probe.01.mp3', 'PROBE' );
$text = cfFile( $web, $folder, 'Probe.01.txt', 'PROBE TEXT', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
cfBody( $web, 'crm-files/upload-folder', [ 'client' => (string) $ada['id'] ] );
ninoWarnings();

$actions = $actionsOf( $web );
sort( $actions );
$before = $state( $web, $where );
$sent = 0;
$wrong = [];
$noted = [];

// What an action is sent: no data at all, data that is no map, and every field it may read set to one value that names nothing - an id nobody has, a jump, a null byte, the empty text, numbers, a boolean, lists and a long text
$values = [ 'ffffffffffff', '../x', "a\0b", '', 0, -1, PHP_INT_MAX, 1.5, true, false, [], [ 'x' ], [ 'a' => [ 'b' => 'c' ] ], str_repeat( 'x', 5000 ), '99999', 'k-9999' ];
$fields = [ 'id', 'ids', 'folder', 'client', 'project', 'to', 'name', 'on', 'visible', 'notify', 'text', 'sha', 'final', 'upload', 'index', 'count', 'size' ];
$shapes = [ [], null, 'x', 5, [ [] ] ];

foreach( $values as $value )
	$shapes[] = array_fill_keys( $fields, $value );

foreach( $actions as $action )
	foreach( $shapes as $shape ) {

		$answer = cfPost( $web, $action, $shape );
		$sent++;
		$warned = ninoWarnings();

		if( $answer[0] >= 500 || $warned !== [] || is_array( $answer[1] ) === false )
			$wrong[] = $action. ' ← '. mb_substr( json_encode( $shape ) ?: '?', 0, 60 ). ' → '. $answer[0]. ( $warned !== [] ? ' '. mb_substr( $warned[0], 0, 120 ) : '' );

		// A refusal of the request says what was the matter: a code of the package or of the endpoint, and a sentence - and it is none of the answers of a request that was not let in
		if( $answer[0] !== 200 && ( in_array( $answer[0], [ 400, 404, 409 ], true ) === false || preg_match( '/^crm_[a-z_]+$/D', (string) ( $answer[1]['code'] ?? '' ) ) !== 1 || ( $answer[1]['error'] ?? '' ) === '' || ( $answer[1]['code'] ?? '' ) === 'action' ) )
			$noted[] = $action. ' → '. cfCode( $answer );
	}

check( 'the package enters its 24 actions and no action that is the portal\'s', count( $actions ) === 24 && in_array( 'crm-files/share', $actions, true ) === false );
check( 'each of the '. count( $actions ). ' actions, sent '. $sent. ' requests in all with no data, data that is no map and every field set to a value that names nothing, is answered below 500, with a map, and with nothing said to the log of PHP', $wrong === [] && $sent === count( $actions ) * count( $shapes ) );
check( 'what is refused is a 400, a 404 or a 409 with a code and a sentence of the package or the endpoint: no 401 or 403 of a request that was not let in, no action that is not there', $noted === [] );
check( 'none of it changed anything: not the index of Files, not the folders and the downloads of the package, not a byte in the store', $state( $web, $where ) === $before );

if( $wrong !== [] || $noted !== [] )
	fwrite( STDERR, mb_substr( implode( "\n", array_slice( array_merge( $wrong, $noted ), 0, 8 ) ), 0, 2500 ). "\n" );

// The reads with ids that name something: the answers say what is there, and nothing is changed
$reads = [ 'crm-files/tree' => [], 'crm-files/list' => [ 'folder' => $folder ], 'crm-files/read' => [ 'id' => $text['id'] ], 'crm-files/zip' => [ 'ids' => [ $song['id'], $text['id'] ] ], 'crm-files/project' => [ 'id' => (string) $made['project']['id'] ],
	'crm-files/overview' => [ 'client' => (string) $ada['id'] ], 'crm-files/uploads' => [] ];
$readAnswers = [];

foreach( $reads as $action => $data )
	$readAnswers[$action] = cfAnswer( $web, $action, $data );

check( 'the actions that read answer for what is there with a 200, and change nothing', array_unique( array_values( $readAnswers ) ) === [ '200 -' ] && $state( $web, $where ) === $before && ninoWarnings() === [] );

// --- Probe: the package off and removed, with its data in the database -------------------------------------------------------------

echo "The package off and removed\n";

/**
 *	What the core says of a package that is gone and of a client it holds back
 *
 *	@return 	array											[ the register's rows of the package, the answer of the deletion, the answer of the test phase, whether the client is there ]
 */
$gone = static function( array &$web, string $key, array $client ): array {

	$orphans = array_values( array_filter( \Nino\Modules\Crm\Db::orphans( $web ), static fn( array $one ): bool => $one['package'] === $key ) );
	$delete = cfPost( $web, 'crm-clients/delete', [ 'id' => (string) $client['id'], 'confirm' => $client['number'] ] );
	$wipe = cfPost( $web, 'crm/wipe', [ 'confirm' => \Nino\Modules\Crm\Wipe::word( $web ) ] );

	return [ $orphans, [ $delete[0], $delete[1]['code'] ?? '', $delete[1]['params'] ?? null ], [ $wipe[0], $wipe[1]['code'] ?? '', $wipe[1]['params'] ?? null ], \Nino\Modules\Crm\Clients::get( $web, (int) $client['id'] ) !== null ];
};

[ $project, $where ] = cfWorld( 'cf-probes-off' );
$web = cfRequest( $where );
cfSignIn( $web, 'admin@example.org' );
$client = cfClient( $web );
$made = cfProject( $web, (int) $client['id'], 'Off' );
$folder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $made['project']['id'] );
cfFile( $web, $folder, 'Off.01.mp3', 'OFF' );
cfBody( $web, 'crm-files/download', [ 'id' => (string) $made['project']['id'], 'on' => true ] );
$kept = $state( $web, $where );
ninoWarnings();
check( 'the package is switched off, with a client, a folder, a file and a release of the download in the database', \Nino\Features::deactivate( $web, 'crm-files' ) === true );
$off = cfRequest( $where );
cfSignIn( $off, 'admin@example.org' );
[ $orphans, $delete, $wipe, $there ] = $gone( $off, 'crm-files', $client );
check( '...the register of the core names the package with its three tables, and the deletion and the test phase are 409 crm_package_off with the package named, the client is there, and its folder, its rows and its bytes are as they were',
	count( $orphans ) === 1 && $orphans[0]['installed'] === true && ( static function() use ( $orphans ): array { $tables = $orphans[0]['tables']; sort( $tables ); return $tables; } )() === [ 'files_closing', 'files_downloads', 'files_folders' ] && $delete === [ 409, 'crm_package_off', [ 'crm-files' ] ] && $wipe === [ 409, 'crm_package_off', [ 'crm-files' ] ] && $there === true && \Nino\Modules\Crm\Wipe::run( $off ) === 'orphans' && $state( $off, $where ) === $kept );
cfRemove( $features. '/CrmFiles' );
unset( $off['./nino/features/all'] );
$removed = cfRequest( $where );
cfSignIn( $removed, 'admin@example.org' );
[ $orphans, $delete, $wipe, $there ] = $gone( $removed, 'crm-files', $client );
check( '...removed from the project the data is still the package\'s: the register says it is not installed, and the deletion and the test phase say the data of a package that is gone is there, and delete nothing',
	count( $orphans ) === 1 && $orphans[0]['installed'] === false && $delete[0] === 409 && $delete[1] === 'crm_package_data' && $wipe[0] === 409 && $wipe[1] === 'crm_package_data' && $there === true && \Nino\Modules\Crm\Wipe::run( $removed ) === 'orphans' && $state( $removed, $where ) === $kept );
cfCopy( $source. '/CrmFiles', $features. '/CrmFiles', [ 'tests' ] );
check( 'nothing of this said a thing to the log of PHP, but what the package that is gone says', count( array_filter( ninoWarnings(), static fn( string $one ): bool => str_contains( $one, 'crm-files' ) === false && str_contains( $one, 'CrmFiles' ) === false ) ) === 0 );

[ $project, $where ] = cfWorld( 'cf-probes-off-back' );
$web = cfRequest( $where );
cfSignIn( $web, 'admin@example.org' );
$client = cfClient( $web );
$made = cfProject( $web, (int) $client['id'], 'Back' );
$folder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $made['project']['id'] );
$kept = cfFile( $web, $folder, 'Back.01.mp3', 'BACK' );
\Nino\Features::deactivate( $web, 'crm-files' );
$off = cfRequest( $where );
cfSignIn( $off, 'admin@example.org' );
\Nino\Features::activate( $off, 'crm-files' );
$back = cfRequest( $where );
cfSignIn( $back, 'admin@example.org' );
check( 'switched on, the package has what it kept - the folder of the project and the file in it - and the register names nothing',
	\Nino\Modules\CrmFiles\Folders::of( $back, (string) $made['project']['id'] ) === $folder && count( cfBody( $back, 'crm-files/list', [ 'folder' => $folder ] )['list'] ?? [] ) === 1 && \Nino\Modules\Crm\Db::orphans( $back ) === [] );

// The package that holds files, off, with its data
$mails = [];
[ $project, $where ] = cfWorld( 'cf-probes-off-review', [ 'crm-mediareview' ] );
$web = cfRequest( $where );
cfSignIn( $web, 'admin@example.org' );
cfTransport( $web, $mails );
$client = cfClient( $web );
$made = cfProject( $web, (int) $client['id'], 'Review' );
$folder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $made['project']['id'] );
$track = cfFile( $web, $folder, 'Review.01.mp3', 'REVIEW' );
$member = cfMember( $web, $mails, 'ann', cfGroup( $client ) );
cfSignIn( $web, 'admin@example.org' );
\Nino\Modules\CrmMediareview\Comments::add( $web, $track['id'], [ 'kind' => 'member', 'id' => $member['id'], 'group' => cfGroup( $client ) ], null, 'Kept', '', '' );
check( 'the package that holds files is switched off with a comment in its table, and CRM files goes on', \Nino\Features::deactivate( $web, 'crm-mediareview' ) === true );
$off = cfRequest( $where );
cfSignIn( $off, 'admin@example.org' );
[ $orphans, $delete, $wipe, $there ] = $gone( $off, 'crm-mediareview', $client );
check( '...the register names it, and the deletion and the test phase are 409 crm_package_off with it named; the client, the file and the comment are there',
	count( $orphans ) === 1 && $orphans[0]['installed'] === true && $delete === [ 409, 'crm_package_off', [ 'crm-mediareview' ] ] && $wipe === [ 409, 'crm_package_off', [ 'crm-mediareview' ] ] && $there === true && \Nino\Modules\Files::file( $off, $track['id'] ) !== null && count( cfRows( $off, 'SELECT * FROM media_comments' ) ) === 1 );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- Probe: a package that holds files and cannot be trusted holds every change --------------------------------------------------

echo "The hook of the packages that hold files fails closed\n";

[ $project, $where ] = cfWorld( 'cf-probes-hold', [ 'crm-files-hold' ] );
$web = cfRequest( $where );
cfSignIn( $web, 'admin@example.org' );
$client = cfClient( $web );
$made = cfProject( $web, (int) $client['id'], 'Held' );
$folder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $made['project']['id'] );
$other = \Nino\Modules\Files\Store::addFolder( $web, cfGroup( $client ), 'Other' );
$song = cfFile( $web, $folder, 'Held.01.mp3', 'HELD' );
$text = cfFile( $web, $folder, 'Held.01.txt', 'HELD TEXT', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
$sha = hash( 'sha256', 'HELD TEXT' );
$kept = $state( $web, $where );
ninoWarnings();

// Every change the hook is asked about, by the action of the package and by the operation of Files that the actions call and the panel of Files calls itself: the file that goes, is removed from the server, moves, is written over or is renamed, and the folder that is renamed, moved to another group or deleted
$byAction = [ 'delete' => [ 'crm-files/delete', [ 'id' => $song['id'] ] ], 'remove' => [ 'crm-files/remove', [ 'id' => $song['id'] ] ], 'move' => [ 'crm-files/move', [ 'id' => $song['id'], 'folder' => $other['id'] ] ],
	'change' => [ 'crm-files/change', [ 'id' => $song['id'], 'folder' => $other['id'] ] ], 'write' => [ 'crm-files/write', [ 'id' => $text['id'], 'text' => 'CHANGED', 'sha' => $sha ] ], 'rename' => [ 'crm-files/rename', [ 'id' => $song['id'], 'name' => 'Renamed.01.mp3' ] ],
	'folder-rename' => [ 'crm-files/folder-rename', [ 'id' => $folder, 'name' => 'Renamed' ] ], 'folder-delete' => [ 'crm-files/folder-delete', [ 'id' => $folder ] ] ];
$byFiles = [ 'delete' => static fn( array &$a ): mixed => \Nino\Modules\Files::deleteFile( $a, $song['id'] ), 'remove' => static fn( array &$a ): mixed => \Nino\Modules\Files::removeFile( $a, $song['id'] ), 'move' => static fn( array &$a ): mixed => \Nino\Modules\Files::moveFile( $a, $song['id'], $other['id'] ),
	'write' => static fn( array &$a ): mixed => \Nino\Modules\Files::writeFile( $a, $text['id'], 'CHANGED', $sha ), 'rename' => static fn( array &$a ): mixed => \Nino\Modules\Files::renameFile( $a, $song['id'], 'Renamed.01.mp3' ),
	'folder-rename' => static fn( array &$a ): mixed => \Nino\Modules\Files::renameFolder( $a, $folder, 'Renamed' ), 'folder-move' => static fn( array &$a ): mixed => \Nino\Modules\Files::moveFolder( $a, $folder, 'staff' ), 'folder-delete' => static fn( array &$a ): mixed => \Nino\Modules\Files::deleteFolder( $a, $folder ) ];

foreach( [ 'throw' => 'a package that breaks when it is asked', 'nonsense' => 'a package whose answer is no array', 'loose' => 'a package that says held with a text that is no boolean' ] as $mode => $what ) {

	$web['./cf/hold'] = [ 'mode' => $mode, 'id' => '' ];
	$actionAnswers = [];
	$filesAnswers = [];
	$sentences = [];

	foreach( $byAction as $change => [ $action, $data ] )
		$actionAnswers[$change] = cfAnswer( $web, $action, $data );

	foreach( $byFiles as $change => $call ) {

		$filesAnswers[$change] = $call( $web );
		$sentences[$change] = \Nino\Modules\Files::veto( $web )['why'] ?? '';
	}

	check( $what. ' holds each of the '. count( $byAction ). ' changes of the actions - 409 with the code of the package of files and nothing else - and each of the '. count( $byFiles ). ' operations of Files, with a sentence that says what was the matter, and nothing is changed: no file, no folder, no byte',
		array_unique( array_values( $actionAnswers ) ) === [ '409 crm_files_held' ] && array_unique( array_values( $filesAnswers ) ) === [ 'held' ] && in_array( '', $sentences, true ) === false && $state( $web, $where ) === $kept && ninoWarnings() === [] );
}

// The control: where the package says nothing the same changes are made, so that the probe above is not a request that nothing could change
$web['./cf/hold'] = [ 'mode' => 'none', 'id' => '' ];
check( 'where the package that holds files answers that it holds nothing the same operations are made: the file is renamed, written and moved, and the folder is renamed',
	is_array( \Nino\Modules\Files::renameFile( $web, $song['id'], 'Renamed.01.mp3' ) ) === true && is_array( \Nino\Modules\Files::writeFile( $web, $text['id'], 'CHANGED', $sha ) ) === true && is_array( \Nino\Modules\Files::moveFile( $web, $song['id'], $other['id'] ) ) === true
	&& is_array( \Nino\Modules\Files::renameFolder( $web, $folder, 'Renamed' ) ) === true && $state( $web, $where ) !== $kept );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- Probe: both orders of init() ------------------------------------------------------------------------------------------------

echo "The order the packages are initialised in\n";

$mails = [];
[ $project, $where ] = cfWorld( 'cf-probes-order', [ 'pdf', 'crm-documents', 'crm-portal', 'crm-mediareview', 'crm-files-hold' ] );
$web = cfRequest( $where );
cfSignIn( $web, 'admin@example.org' );
cfTransport( $web, $mails );
$client = cfClient( $web );
$made = cfProject( $web, (int) $client['id'], 'Order' );
$folder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $made['project']['id'] );
$song = cfFile( $web, $folder, 'Order.01.mp3', 'ORDER' );
cfFile( $web, $folder, 'Order.02.mp3', 'ORDER TWO', [ 'kind' => 'owner', 'id' => '' ], false );
$member = cfMember( $web, $mails, 'ann', cfGroup( $client ) );
cfSignIn( $web, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $client['id'], $member['id'] );
cfBody( $web, 'crm-files/download', [ 'id' => (string) $made['project']['id'], 'on' => true ] );
$modules = array_values( (array) $web['/nino/modules'] );
$GLOBALS['cpWhere'] = $where;
$ownerSession = (array) $web['./cf/session'];
$memberSession = (array) $web['./cf/members']['ann'];

/**
 *	What a site is for somebody who looks at it, with the packages initialised in one order: the listeners of every hook, the actions, the routes, the pages of the owner and of a member of the client, the file route and the answers of the actions that read and
 *	of the ones that refuse. The tokens of the session and of the page are taken out; what is left is the same for the same site
 *
 *	@param		array 		$order				The list of the classes of the packages, as '/nino/modules' has it
 *
 *	@return 	array											The facts, by name
 */
$look = static function( array $order ) use ( $where, &$ownerSession, &$memberSession, $folder, $song, $made, $client ): array {

	$a = cfRequest( $where, [ '/nino/modules' => $order ] );
	cfSignIn( $a, 'admin@example.org' );
	$hooks = [];

	foreach( (array) ( $a['./nino/callbacks'] ?? [] ) as $hook => $listeners ) {

		$named = array_map( static fn( mixed $one ): string => is_array( $one ) === true ? ( is_object( $one[0] ?? null ) === true ? get_class( $one[0] ) : (string) ( $one[0] ?? '' ) ). '::'. (string) ( $one[1] ?? '' ) : ( is_string( $one ) === true ? $one : 'closure' ), \Nino\Callbacks::registered( $a, (string) $hook ) );
		sort( $named );
		$hooks[(string) $hook] = $named;
	}

	ksort( $hooks );
	$actions = [];

	foreach( \Nino\Modules\Crm\Api::actions( $a ) as $name => $one )
		$actions[$name] = [ $one['package'], $one['reads'] ?? null, $one['files'] ?? null ];

	ksort( $actions );
	$routes = array_keys( (array) ( $a['/nino/http/routes'] ?? [] ) );
	sort( $routes );
	$answers = [];

	foreach( [ 'crm-files/tree' => [], 'crm-files/list' => [ 'folder' => $folder ], 'crm-files/project' => [ 'id' => (string) $made['project']['id'] ], 'crm-files/overview' => [ 'client' => (string) $client['id'] ], 'crm-files/uploads' => [], 'crm-files/zip' => [ 'ids' => [ $song['id'] ] ],
		'crm-files/delete' => [ 'id' => 'ffffffffffff' ], 'crm-files/folder-make' => [ 'id' => '99999' ], 'crm-mediareview/comments' => [ 'file' => $song['id'] ] ] as $action => $data ) {

		$answer = cfPost( $a, $action, $data );
		$answers[$action] = [ cfCode( $answer ), md5( (string) json_encode( $answer[1] ) ) ];
	}

	$pages = [];
	// What differs from one request to the next and is no matter of the order: the tokens, the nonces and the hashes in the names of the assets, and the sentence of the greeting that the portal picks by chance
	$tokens = [ '~(?<=["\'=])[A-Za-z0-9_+/=-]{32,}(?=["\'&])~', '~[0-9a-f]{12,}~' ];
	$visit = static function( string $name, array &$session, string $uri ) use ( &$pages, $where, $order, $tokens ): void {

		$served = cpServe( $where, $session, $uri, 'GET', [], [ 'set' => [ '/nino/modules' => $order ] ] );
		$body = is_string( $served[2] ) === true ? $served[2] : (string) json_encode( $served[2] );
		// The data block of the page of the owner is a map: the texts and the parts of the packages stand in it in the order the packages were initialised in, and it is the map that is the same
		$body = (string) preg_replace_callback( '~(<script type="application/json" id="crm-data">)(.*?)(</script>)~s', static function( array $found ): string {

			$data = json_decode( $found[2], true );

			if( is_array( $data ) === false )
				return $found[0];

			$sort = static function( array $map ) use ( &$sort ): array {

				if( array_is_list( $map ) === false )
					ksort( $map );

				return array_map( static fn( mixed $one ): mixed => is_array( $one ) === true ? $sort( $one ) : $one, $map );
			};

			return $found[1]. json_encode( $sort( $data ) ). $found[3];
		}, $body );
		$lines = explode( "\n", (string) preg_replace( $tokens, '#', (string) preg_replace( '~<p class="crm-greeting__sentence">.*?</p>~s', '', $body ) ) );
		$assets = array_filter( $lines, static fn( string $line ): bool => str_contains( $line, '/crm/assets/' ) === true );
		$listed = array_values( $assets );
		sort( $listed );
		$pages[$name] = [ $served[0], md5( implode( "\n", array_diff_key( $lines, $assets ) ). "\n". implode( "\n", $listed ) ), strlen( $body ) > 200 ];
	};
	$visit( 'owner /crm', $ownerSession, '/crm' );
	$visit( 'owner /crm/files', $ownerSession, '/crm/files' );
	$visit( 'member /portal', $memberSession, '/portal' );
	$visit( 'member /portal/upload', $memberSession, '/portal/upload' );
	$visit( 'member file', $memberSession, '/.files/'. $song['id'] );
	$visit( 'member file saved', $memberSession, '/.files/'. $song['id']. '?download=1' );
	$visit( 'owner file', $ownerSession, '/.files/'. $song['id'] );

	return [ 'hooks' => $hooks, 'actions' => $actions, 'routes' => $routes, 'answers' => $answers, 'pages' => $pages ];
};

// The orders a site can have: a package is initialised after the ones it requires, and where it requires none of the others - the portal, the documents - before or after the package, as it was switched on
$named = static fn( array $keys ): array => array_map( static fn( string $key ): string => '\\Nino\\Modules\\'. $key, $keys );
$orders = [ 'natural' => $modules, 'portal and documents first' => $named( [ 'Basis', 'Members', 'Crm', 'CrmPortal', 'Pdf', 'CrmDocuments', 'Files', 'CrmFiles', 'CrmMediareview', 'CrmFilesHold' ] ),
	'portal and documents last, the hold before the review' => $named( [ 'Basis', 'Members', 'Crm', 'Files', 'CrmFiles', 'CrmFilesHold', 'CrmMediareview', 'Pdf', 'CrmDocuments', 'CrmPortal' ] ) ];
$sights = [];

foreach( $orders as $what => $order )
	$sights[$what] = $look( $order );

$second = $look( $modules );
$differs = static function( array $one, array $two ): array {

	$found = [];

	foreach( $one as $part => $facts )
		foreach( array_unique( array_merge( array_keys( $facts ), array_keys( $two[$part] ) ) ) as $name )
			if( ( $facts[$name] ?? null ) !== ( $two[$part][$name] ?? null ) )
				$found[] = $part. ' '. $name;

	return $found;
};

check( 'the site looked at twice in the same order is the same site, so that what the orders below are held to is what one request and the next have in common: seven pages, each answered with a 200, among them the page of the upload of the member', $differs( $sights['natural'], $second ) === [] && count( $second['pages'] ) === 7
	&& array_unique( array_column( $second['pages'], 0 ) ) === [ 200 ] && ( $second['pages']['member /portal/upload'][2] ?? false ) === true );

foreach( array_slice( $orders, 1, null, true ) as $what => $order )
	check( 'with the packages initialised in the order "'. $what. '" the site is the same: the same listeners at every hook, the same actions and routes, the same answers of the actions, and the same pages for the owner and for a member of the client - the scripts and the style sheets of the page of the owner are the same ones, each package\'s after its own requirements', $differs( $sights['natural'], $sights[$what] ) === [] );

ninoDone( $web );

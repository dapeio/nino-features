<?php
declare(strict_types=1);

// The test of the feature Role Dashboard, third half: the panel's three endpoints - list, open, save. Who may call them, what open answers, a list that is wrong in any way is refused whole and nothing is written, a stored tile stays savable, a list that was written since it was opened is a conflict that force writes over (also with a real second process), a tile that is replaced is followed where the page is made. php features/RoleDashboard/tests/role-dashboard-panel-smoke.php
$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\RoleDashboard as Store;
use Nino\Modules\Dashboard\Admin as Dashboard;

$appData = ninoSandbox( 'role-dashboard-panel' );
$appData['/nino/install/completed'] = true;
$appData['/nino/dir'] = '';
$appData['/nino/auth/user'] = [];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$appData['/nino/modules'] = [];
$appData['/nino/auth/roles'] = [
	'editor' => [ 'label' => 'Editor', 'perms' => [ '/_admin/rdprobe/open' ] ],
	'team' => [ 'label' => 'Team', 'perms' => [] ],
	'door' => [ 'label' => 'Door', 'perms' => [ '/_admin/elements/manage' ] ],
	'typist' => [ 'label' => 'Typist', 'perms' => [ '/_admin/types/manage', '/_admin/elements/manage' ] ],
	'viewer' => [ 'label' => 'Viewer', 'perms' => [ '/_admin/submissions/view', '/_admin/rdprobe/open' ] ],
];
\Nino\AppData::writeContentData( $appData, [ '/nino/modules', '/nino/locales/available', '/nino/locales/native', '/nino/auth/roles' ] );

$password = 'correct horse battery staple';
$file = ninoSandboxDir( $appData ). '/private'. Store::STORAGE;
$dir = dirname( __DIR__ );

\Nino\Features::activate( $appData, 'role-dashboard' );
$appData['/nino/modules'][] = '\\Nino\\Modules\\Form';
\Nino\Modules::callModules( $appData, 'init' );

// A type of elements, so that the kernel has a tile that another can stand in for
$sandboxDir = ninoSandboxDir( $appData );
@mkdir( $sandboxDir. '/private/elements', 0777, true );
file_put_contents( $sandboxDir. '/private/elements/posts.php', '<?php return '. var_export( [ 'title' => 'Posts', 'model' => [ 'title' => [ 'type' => 'string', 'locale' => true ] ], '*' => [ '*' => [] ] ], true ). ';' );

// Submissions, so that a tile of the kernel has data a person must not get to see without the right
@mkdir( $sandboxDir. '/private/data', 0777, true );
file_put_contents( $sandboxDir. '/private/data/forms.2026-12.php', '<?php return '. var_export( [ [ 'id' => '1000000000000007', 'date' => '2026-12-12 09:00:00', 'form' => 'contact', 'name' => 'Ann Marker', 'email' => 'ann-marker@example.com', 'cat' => 'General', 'message' => 'Marker text', 'ip' => '203.0.113.9' ] ], true ). ';' );

// Tiles for the probes: one that the role may see, one it may not, one that stands in for a tile of the kernel
\Nino\Callbacks::registerCallback( $appData, Dashboard::TILES, static function( array &$appData, array $offered ): array {

	$data = static fn( array &$appData, array $options ): array => [ 'count' => $options['rows'] ?? 1 ];
	$options = [ 'rows' => [ 'label' => 'Rows', 'kind' => 'int', 'default' => 1, 'min' => 0, 'max' => 5 ] ];

	return $offered + [
		'probe:open' => [ 'label' => 'Open', 'kind' => 'stock', 'perm' => '/_admin/rdprobe/open', 'data' => $data, 'options' => $options ],
		'probe:closed' => [ 'label' => 'Closed', 'kind' => 'stock', 'perm' => '/_admin/rdprobe/closed', 'data' => $data, 'options' => $options ],
				'probe:new' => [ 'label' => 'New', 'kind' => 'stock', 'perm' => '/_admin/rdprobe/open', 'data' => $data, 'options' => $options, 'replaces' => 'elements:posts' ],
	];
} );

\Nino\Auth::insertUser( $appData, 'ed@example.org', $password, [], 'editor' );
\Nino\Auth::insertUser( $appData, 'edmanage@example.org', $password, [ '/_admin/role-dashboard/manage' ], 'editor' );
\Nino\Auth::insertUser( $appData, 'edview@example.org', $password, [ '/_admin/role-dashboard/manage', '/_admin/submissions/view' ], 'editor' );
\Nino\Auth::insertUser( $appData, 'edtypes@example.org', $password, [ '/_admin/role-dashboard/manage', '/_admin/types/manage' ], 'editor' );
\Nino\Auth::insertUser( $appData, 'plain@example.org', $password, [ '/_admin/role-dashboard/manage' ], 'team' );
\Nino\Auth::insertUser( $appData, 'edroles@example.org', $password, [ '/_admin/role-dashboard/manage', '/_admin/users/manage' ], 'editor' );

$as = static function( string $mail ) use ( &$appData, $password ): void {
	\Nino\Auth::loginUser( $appData, $mail, $password );
	ninoWarnings();
};
$call = static function( string $action, array $data = [] ) use ( &$appData ): array {
	return ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );
};
$bytes = static function() use ( $file ): ?string {
	clearstatcache( true, $file );
	return is_file( $file ) === true ? (string) file_get_contents( $file ) : null;
};
$tile = static fn( string $name, array $extra = [] ): array => [ 'art' => 'tile', 'tile' => $name ] + $extra;
$note = static fn( string $text = 'A note' ): array => [ 'art' => 'note', 'text' => $text ];
$action = static fn( string $word = 'Go', array $extra = [] ): array => array_merge( [ 'word' => $word, 'panel' => 'elements', 'tab' => null, 'parts' => [] ], $extra );
$actions = static fn( array ...$items ): array => [ 'art' => 'actions', 'items' => $items ];

// --- Who may call it --------------------------------------------------------------------------------------------------------


check( 'a visitor is refused as well', array_diff( [ $call('role-dashboard/list')[0], $call( 'role-dashboard/open', [ 'role' => 'editor' ] )[0], $call( 'role-dashboard/save', [ 'role' => 'editor', 'blocks' => [], 'force' => true ] )[0] ], [ 401, 403 ] ) === [] );

$as( 'ed@example.org' );
check( 'an account without the right is refused by every endpoint of the panel, and nothing is written', ( static function() use ( $call, $bytes, $note ): bool {
	$before = $bytes();
	$answers = [ $call('role-dashboard/list')[0], $call( 'role-dashboard/open', [ 'role' => 'editor' ] )[0], $call( 'role-dashboard/save', [ 'role' => 'editor', 'blocks' => [ $note() ], 'stamp' => '', 'force' => true ] )[0] ];
	return $answers === [ 403, 403, 403 ] && $bytes() === $before;
} )() );

$as( 'edmanage@example.org' );

// --- Open -------------------------------------------------------------------------------------------------------------------

[ $status, $open ] = $call( 'role-dashboard/open', [ 'role' => 'editor' ] );
check( 'open answers the role, its label, its blocks, a stamp, the catalogue with where each comes from, and the limits', $status === 200 && is_array( $open ) === true
	&& array_keys( $open ) === [ 'role', 'label', 'blocks', 'templates', 'stamp', 'catalogue', 'sources', 'limits' ] && $open['role'] === 'editor' && $open['label'] === 'Editor' && $open['blocks'] === []
	&& is_string( $open['stamp'] ) === true && $open['stamp'] !== '' && array_keys( $open['limits'] ) === [ 'blocks', 'actions', 'word', 'note' ] && $open['limits']['blocks'] === Store::MAX_BLOCKS );
$names = array_column( $open['catalogue'] ?? [], 'name' );
check( 'the catalogue has every tile the website declares - the one the role may not see too, as the right is the account\'s - and no right in it', in_array( 'probe:closed', $names, true ) === true && in_array( 'probe:open', $names, true ) === true
	&& array_filter( $open['catalogue'], static fn( array $entry ): bool => array_key_exists( 'perm', $entry ) === true || array_keys( $entry ) !== [ 'name', 'label', 'kind', 'options', 'panel', 'replaces' ] ) === [] );
$panelsOf = \Nino\Admin\Admin::allPanels( $appData );
check( 'every source of the catalogue says where it comes from: the label of its panel, the label of the panel a tab stands in for a tab, nothing for a source that is no panel', ( $open['sources']['types'] ?? null ) === $panelsOf['elements']['label'] && ( $open['sources']['keys'] ?? null ) === $panelsOf[ $panelsOf['keys']['parent'] !== '' ? $panelsOf['keys']['parent'] : 'keys' ]['label'] && ( $open['sources']['probe'] ?? null ) === '' );
check( 'a tile that stands in for a tile of the kernel says so', ( array_values( array_filter( $open['catalogue'], static fn( array $entry ): bool => $entry['name'] === 'probe:new' ) )[0]['replaces'] ?? null ) === 'elements:posts' );

[ $status, $none ] = $call( 'role-dashboard/open', [ 'role' => 'nobody' ] );
check( 'a role the project does not have is a 400 with its own code, at the field role', $status === 400 && ( $none['code'] ?? null ) === 'role_dashboard_role' && ( $none['field'] ?? null ) === 'role' );
check( 'a role that is no text is refused the same', $call( 'role-dashboard/open', [ 'role' => [ 'editor' ] ] )[0] === 400 );

$before = $bytes();
$call('role-dashboard/list');
$call( 'role-dashboard/open', [ 'role' => 'editor' ] );
check( 'list and open change nothing: the file is as it was', $bytes() === $before );

// --- Save: a good list ------------------------------------------------------------------------------------------------------

$good = [ $tile( 'probe:open', [ 'options' => [ 'rows' => 3 ], 'words' => [ 'action' => 'Next' ], 'big' => true ] ), $actions( $action( 'Types', [ 'panel' => 'elements', 'tab' => 'types' ] ) ), $note( 'Hello' ) ];
[ $status, $saved ] = $call( 'role-dashboard/save', [ 'role' => 'editor', 'blocks' => $good, 'stamp' => $open['stamp'] ] );
check( 'a good list is saved: the answer holds the list as stored and the stamp it has', $status === 200 && $saved['role'] === 'editor' && count( $saved['blocks'] ) === 3 && is_string( $saved['stamp'] ) === true && $saved['stamp'] !== $open['stamp'] );
check( 'a large action is stored on the tile as true and nowhere else', ( $saved['blocks'][0]['big'] ?? null ) === true && array_key_exists( 'big', $saved['blocks'][1] ) === false && ( Store::blocks( $appData, 'editor' )[0]['big'] ?? null ) === true );
[ , $reopened ] = $call( 'role-dashboard/open', [ 'role' => 'editor' ] );
check( 'open answers the stamp the save answered with, and the actions with an address for the display', $reopened['stamp'] === $saved['stamp'] && ( $reopened['blocks'][1]['items'][0]['address'] ?? '' ) !== '' );

[ $status ] = $call( 'role-dashboard/save', [ 'role' => 'editor', 'blocks' => [ $tile( 'probe:open', [ 'big' => 'yes' ] ) ], 'stamp' => $saved['stamp'] ] );
check( 'a "big" that is no true or false is refused', $status === 400 );

// --- Save: a wrong list is refused whole, nothing is written -------------------------------------------------------------------

$stamp = $saved['stamp'];
$bad = [
	'a tile the website does not have' => [ [ $note(), $tile( 'nosuch:tile' ) ], 'role_dashboard_tile', 'blocks.1.tile' ],
	'an address to a panel that is not there' => [ [ $actions( $action( 'Go', [ 'panel' => 'nosuchpanel' ] ) ) ], 'role_dashboard_address', 'blocks.0.items.0.address' ],
	'an address to a tab that is not there' => [ [ $actions( $action( 'Go', [ 'panel' => 'elements', 'tab' => 'nosuchtab' ] ) ) ], 'role_dashboard_address', 'blocks.0.items.0.address' ],
	'more blocks than a page holds' => [ array_fill( 0, Store::MAX_BLOCKS + 1, $note() ), 'role_dashboard_blocks', 'blocks' ],
	'more actions than a row holds' => [ [ $actions( ...array_fill( 0, Store::MAX_ACTIONS + 1, $action() ) ) ], 'role_dashboard_items', 'blocks.0.items' ],
	'a word that is too long' => [ [ $tile( 'probe:open', [ 'words' => [ 'action' => str_repeat( 'x', Store::MAX_WORD + 1 ) ] ] ) ], 'role_dashboard_word', 'blocks.0.words.action' ],
	'a word of an action that starts with a slash' => [ [ $actions( $action( '/_admin/x' ) ) ], 'role_dashboard_word', 'blocks.0.items.0.word' ],
	'a note that is too long' => [ [ $note( str_repeat( 'x', Store::MAX_NOTE + 1 ) ) ], 'role_dashboard_note', 'blocks.0.text' ],
	'a block of a kind that is none' => [ [ [ 'art' => 'html', 'text' => 'x' ] ], 'role_dashboard_block', 'blocks.0' ],
	'options that are no map' => [ [ $tile( 'probe:open', [ 'options' => 'x' ] ) ], 'role_dashboard_option', 'blocks.0.options' ],
	'a list that is no list' => [ 'x', 'role_dashboard_blocks', 'blocks' ],
	'a block that is no object' => [ [ 'x' ], 'role_dashboard_block', 'blocks.0' ],
];

foreach( $bad as $why => [ $blocks, $code, $field ] ) {

	$before = $bytes();
	[ $status, $body ] = $call( 'role-dashboard/save', [ 'role' => 'editor', 'blocks' => $blocks, 'stamp' => $stamp, 'force' => true ] );
	check( 'refused whole, nothing written, with the code and the field: '. $why, $status === 400 && ( $body['code'] ?? null ) === $code && ( $body['field'] ?? null ) === $field && $bytes() === $before );
}

$before = $bytes();
[ $status, $nobody ] = $call( 'role-dashboard/save', [ 'role' => 'nobody', 'blocks' => [ $note() ], 'force' => true ] );
check( 'a role that is not there is refused with its own code at the field role, and nothing is written', $status === 400 && ( $nobody['code'] ?? null ) === 'role_dashboard_role' && ( $nobody['field'] ?? null ) === 'role' && $bytes() === $before );
check( 'a good block does not rescue a bad one beside it: the list of the role is as it was', Store::blocks( $appData, 'editor' ) === ( static function() use ( $saved ): array { return $saved['blocks']; } )() );

// --- A tile that is stored stays savable --------------------------------------------------------------------------------------

{
	// The website does not declare a tile that a list holds: the list is written by hand, as an older project has it
	$state = [ 'version' => 1, 'roles' => [ 'team' => [ [ 'art' => 'tile', 'tile' => 'gone:tile', 'options' => [], 'words' => [] ] ] ] ];
	file_put_contents( $file, '<?php return '. var_export( $state, true ). ';' );
	unset( $appData['./nino/filesystem/cache'] );
}
[ , $team ] = $call( 'role-dashboard/open', [ 'role' => 'team' ] );
check( 'a tile of a list that the website does not declare any more is in the list, not in the catalogue', ( $team['blocks'][0]['tile'] ?? null ) === 'gone:tile' && in_array( 'gone:tile', array_column( $team['catalogue'], 'name' ), true ) === false );
[ $status ] = $call( 'role-dashboard/save', [ 'role' => 'team', 'blocks' => [ $tile( 'gone:tile', [ 'words' => [ 'action' => 'Still' ] ] ), $note() ], 'stamp' => $team['stamp'] ] );
check( 'the list is saved with that tile in it: it was stored for that role', $status === 200 );
$before = $bytes();
[ $status, $body ] = $call( 'role-dashboard/save', [ 'role' => 'editor', 'blocks' => [ $tile( 'gone:tile' ) ], 'force' => true ] );
check( 'the same tile in the list of another role is new there: refused', $status === 400 && $body['code'] === 'role_dashboard_tile' && $bytes() === $before );

// --- The stamp --------------------------------------------------------------------------------------------------------------

[ , $first ] = $call( 'role-dashboard/open', [ 'role' => 'editor' ] );
[ $status, $mine ] = $call( 'role-dashboard/save', [ 'role' => 'editor', 'blocks' => [ $note( 'First tab' ) ], 'stamp' => $first['stamp'] ] );
check( 'the first of two saves on one stamp is saved', $status === 200 );

$before = $bytes();
[ $status, $late ] = $call( 'role-dashboard/save', [ 'role' => 'editor', 'blocks' => [ $note( 'Second tab' ) ], 'stamp' => $first['stamp'] ] );
check( 'the second, on the stamp it was opened with, is a conflict: 409 with the code of the change, at the blocks, and nothing is written', $status === 409 && ( $late['code'] ?? null ) === 'role_dashboard_changed' && ( $late['field'] ?? null ) === 'blocks' && $bytes() === $before && Store::blocks( $appData, 'editor' )[0]['text'] === 'First tab' );
check( 'a save with no stamp is a conflict as well, where there is a list', $call( 'role-dashboard/save', [ 'role' => 'editor', 'blocks' => [ $note( 'No stamp' ) ] ] )[0] === 409 && $bytes() === $before );
check( 'a stamp that is no text is no stamp', $call( 'role-dashboard/save', [ 'role' => 'editor', 'blocks' => [ $note( 'No stamp' ) ], 'stamp' => [ 'x' ] ] )[0] === 409 && $bytes() === $before );

[ $status, $forced ] = $call( 'role-dashboard/save', [ 'role' => 'editor', 'blocks' => [ $note( 'Second tab' ) ], 'stamp' => $first['stamp'], 'force' => true ] );
check( 'force writes over what is there, and the answer has the stamp of what it wrote', $status === 200 && Store::blocks( $appData, 'editor' )[0]['text'] === 'Second tab' && $forced['stamp'] === Store::stamp( $appData, 'editor' ) );
check( 'a force that is no true is no force', $call( 'role-dashboard/save', [ 'role' => 'editor', 'blocks' => [ $note( 'Third' ) ], 'stamp' => $first['stamp'], 'force' => 'yes' ] )[0] === 409 );
check( 'a role with no list has a stamp too, and the first list is saved on it', ( static function() use ( &$appData, $call, $note ): bool {
	[ , $fresh ] = $call( 'role-dashboard/open', [ 'role' => 'team' ] );
	$call( 'role-dashboard/save', [ 'role' => 'team', 'blocks' => [], 'stamp' => $fresh['stamp'] ] );
	[ , $empty ] = $call( 'role-dashboard/open', [ 'role' => 'team' ] );
	return $call( 'role-dashboard/save', [ 'role' => 'team', 'blocks' => [ $note() ], 'stamp' => $empty['stamp'] ] )[0] === 200;
} )() );

// --- The stamp, with a real second process -------------------------------------------------------------------------------------

$rounds = ninoRounds( 15, 30 );
$sandbox = ninoSandboxDir( $appData );
$script = $sandbox. '/stamper.php';
file_put_contents( $script, <<<'PHP'
<?php
declare(strict_types=1);

// The second process: for each line it is told, it saves the list it is given on the stamp it is given, and says what came of it
[ , $root, $sandbox ] = $argv;
define( 'NINO_FEATURES_DIR', $sandbox. '/features' );
require $root. '/tests/harness.php';

$appData = [ './nino/uid' => $sandbox ];
\Nino\AppData::prepare( $appData );
$appData['./nino/filesystem/path'] = $sandbox;
$appData['./nino/filesystem/configpath'] = $sandbox. '/private';
$appData['./nino/filesystem/contentpath'] = $sandbox. '/private';
$appData['./nino/filesystem/publicpath'] = $sandbox. '/public';
$appData['/nino/dir'] = '';
$appData['/nino/modules'] = [];
$appData['/nino/auth/roles'] = [ 'editor' => [ 'label' => 'Editor', 'perms' => [] ], 'team' => [ 'label' => 'Team', 'perms' => [] ] ];

echo "ready\n";

while( ( $line = fgets( STDIN ) ) !== false ) {
	[ $base, $text ] = explode( ' ', trim( $line ), 2 );
	$saved = \Nino\Modules\RoleDashboard::save( $appData, 'team', [ [ 'art' => 'note', 'text' => $text ] ], $base );
	echo $saved === true ? 'saved' : $saved, "\n";
}
PHP );
mkdir( $sandbox. '/features', 0755, true );
\Nino\Filesystem::copyDir( $dir, $sandbox. '/features/RoleDashboard' );

$child = proc_open( [ PHP_BINARY, $script, $root, $sandbox ], [ 0 => [ 'pipe', 'r' ], 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes );
$ready = is_resource( $child ) === true ? fgets( $pipes[1] ) : false;
check( 'a second process is started over the same project and says it is ready', $ready !== false && trim( $ready ) === 'ready' );

if( is_resource( $child ) === true ) {

	$outcomes = [];

	for( $round = 1; $round <= $rounds; $round++ ) {

		unset( $appData['./nino/filesystem/cache'] );
		$base = (string) Store::stamp( $appData, 'team' );

		// Both save on the one stamp: the child is told, and this process saves at once
		fwrite( $pipes[0], $base. ' Theirs '. $round. "\n" );
		fflush( $pipes[0] );
		$mine = Store::save( $appData, 'team', [ $note( 'Mine '. $round ) ], $base );
		$theirs = trim( (string) fgets( $pipes[1] ) );
		$outcomes[] = [ $mine === true ? 'saved' : $mine, $theirs ];
	}

	fclose( $pipes[0] );
	fclose( $pipes[1] );
	fclose( $pipes[2] );
	proc_close( $child );

	check( 'of two processes that save on one stamp at the same time exactly one writes, in every round - the other is told the list changed', count( array_filter( $outcomes, static fn( array $pair ): bool => in_array( 'saved', $pair, true ) === true && in_array( Store::REFUSED_CHANGED, $pair, true ) === true ) ) === $rounds );
}

// --- A replaced tile --------------------------------------------------------------------------------------------------------

$as( 'edmanage@example.org' );
[ , $old ] = $call( 'role-dashboard/open', [ 'role' => 'editor' ] );
[ $status ] = $call( 'role-dashboard/save', [ 'role' => 'editor', 'blocks' => [ $tile( 'elements:posts', [ 'options' => [ 'rows' => 2 ] ] ) ], 'stamp' => $old['stamp'] ] );
check( 'a tile that another stands in for is saved as it is: nothing is rewritten in the file', $status === 200 && Store::blocks( $appData, 'editor' )[0]['tile'] === 'elements:posts' );
$page = Store::page( $appData, 'editor' );
check( 'where the page is made the replacing tile stands in its place', array_column( array_column( $page, 'tile' ), 'name' ) === [ 'probe:new' ] );

[ , $big ] = $call( 'role-dashboard/open', [ 'role' => 'editor' ] );
$call( 'role-dashboard/save', [ 'role' => 'editor', 'blocks' => [ $tile( 'probe:open', [ 'big' => true ] ), $tile( 'probe:closed' ), $tile( 'probe:new' ) ], 'stamp' => $big['stamp'] ] );
$page = Store::page( $appData, 'editor' );
check( 'the page marks a tile of a large action as large, and no other', array_column( $page, 'big' ) === [ true ] && ( $page[0]['tile']['name'] ?? '' ) === 'probe:open' );

// --- The preview ---------------------------------------------------------------------------------------------------------------

$preview = static fn( string $role, mixed $blocks, array $extra = [] ): array => $call( 'role-dashboard/preview', [ 'role' => $role, 'blocks' => $blocks ] + $extra );
$submissions = $tile( 'submissions:latest', [ 'options' => [ 'names' => true, 'rows' => 99 ] ] );
$toSubmissions = $actions( $action( 'Inbox', [ 'panel' => 'submissions' ] ), $action( 'Users', [ 'panel' => 'users' ] ) );
$draft = [ $submissions, $tile( 'probe:open' ), $tile( 'probe:closed' ), $note( 'Hello' ), $toSubmissions ];
$marks = [ 'Marker', 'ann-marker', 'example.com', 'Ann', '1000000000000007', '203.0.113' ];
$leaks = static fn( mixed $body ): array => array_values( array_filter( $marks, static fn( string $mark ): bool => str_contains( (string) json_encode( $body ), $mark ) === true ) );

\Nino\Auth::loginUser( $appData, 'ed@example.org', $password );
ninoWarnings();
check( 'an account without the right gets no preview', $call( 'role-dashboard/preview', [ 'role' => 'viewer', 'blocks' => $draft ] )[0] === 403 );

$as( 'edmanage@example.org' );
$before = $bytes();
[ $status, $seen ] = $preview( 'viewer', $draft );
check( 'the preview of a draft answers one entry for each block, in the order of the draft', $status === 200 && array_column( $seen['blocks'], 'art' ) === [ 'tile', 'tile', 'tile', 'note', 'actions' ] );
check( 'the preview writes nothing and makes no file', $bytes() === $before );

// The account sets up the list for the role Viewer, which may read the submissions: the account may not, so it sees none of them
[ $e1, $e2, $e3 ] = [ $seen['blocks'][0], $seen['blocks'][1], $seen['blocks'][2] ];
check( 'a tile the account may not see is a place holder with the title the catalogue gives it - though the role may see it - and has no block', $e1['state'] === 'hidden' && array_key_exists( 'block', $e1 ) === false
	&& $e1['label'] === ( array_values( array_filter( $open['catalogue'], static fn( array $entry ): bool => $entry['name'] === 'submissions:latest' ) )[0]['label'] ?? null ) && $e1['label'] !== '' && $e1['lack'] === [] );
check( 'nothing of a submission is anywhere in the answer, whatever the options of the draft say', $leaks( $seen ) === [] );
check( 'a tile the account may see is drawn with its data, a tile it may not see is a place holder; the role Viewer lacks nothing for the first', $e2['state'] === 'shown' && $e2['block']['tile']['name'] === 'probe:open' && $e2['lack'] === []
	&& $e3['state'] === 'hidden' && $e3['label'] === 'Closed' && array_key_exists( 'block', $e3 ) === false );
check( 'a place holder holds the state, the title and what the role lacks - no name of a tile, no option, no count', array_keys( $e1 ) === [ 'art', 'state', 'lack', 'label' ] );
check( 'a note is shown as it is', $seen['blocks'][3]['block'] === [ 'art' => 'note', 'text' => 'Hello' ] );
check( 'the actions the account may follow are drawn and the one it may not is left out, whatever the role may', count( $seen['blocks'][4]['block']['items'] ) === 1 && $seen['blocks'][4]['block']['items'][0]['word'] === 'Users' && $seen['blocks'][4]['lack'] === [] );

// The same account, another role: what the account sees does not change; only what the role lacks
[ , $other ] = $preview( 'team', $draft );
$what = static fn( array $body ): array => array_map( static fn( array $entry ): array => array_diff_key( $entry, [ 'lack' => 1 ] ), $body['blocks'] );
check( 'what the account sees is the same whichever role the list is for', json_encode( $what( $seen ) ) === json_encode( $what( $other ) ) );
check( 'a role without the right to a screen lacks it: for a tile, the area the tile asks; for an action, the screen of the action', array_column( $other['blocks'][0]['lack'], 'area' ) !== [] && $other['blocks'][0]['lack'][0]['item'] === null
	&& $other['blocks'][1]['lack'] !== [] && $other['blocks'][2]['lack'] !== [] && $other['blocks'][4]['lack'][0]['item'] === 0 && $other['blocks'][3]['lack'] === [] && $leaks( $other ) === [] );
$panelsNow = \Nino\Admin\Admin::allPanels( $appData );
check( 'the area is the label of the panel the role lacks - the rail names it - and the role that holds the right lacks none', $other['blocks'][4]['lack'][0]['area'] === $panelsNow['submissions']['label'] && $other['blocks'][0]['lack'][0]['area'] === $panelsNow['submissions']['label'] && $seen['blocks'][0]['lack'] === [] );

// A role that holds the door of a panel and lacks a tab of it lacks that tab alone
$tabs = array_column( $panelsNow['elements']['tabs'], null, 'addressTab' );
[ , $door ] = $preview( 'door', [ $actions( $action( 'Types', [ 'panel' => 'elements', 'tab' => 'types' ] ), $action( 'Elements', [ 'panel' => 'elements' ] ) ) ] );
check( 'a role that may open a panel and not a tab of it lacks the tab: the one action, named by the label of the tab', count( $door['blocks'][0]['lack'] ) === 1 && $door['blocks'][0]['lack'][0]['item'] === 0 && $door['blocks'][0]['lack'][0]['area'] === $tabs['types']['label'] );

// The tile of a screen that is a tab: the role lacks that tab, and the sentence names the tab by its own label, not the panel it stands in. The question is the role's: the account
// that sets the list up holds the right and sees the tile, the role does not and lacks it; a role that holds it lacks nothing
$as( 'edtypes@example.org' );
$typesTile = $tile( 'types:summary' );
[ , $byAccount ] = $preview( 'team', [ $typesTile ] );
check( 'an account that holds the right to a tab sees the tile of it, and a role that lacks the right lacks it - the right asked is the role\'s, not the account\'s', $byAccount['blocks'][0]['state'] === 'shown' && count( $byAccount['blocks'][0]['lack'] ) === 1 && $byAccount['blocks'][0]['lack'][0]['item'] === null );
check( 'the area of a tile of a tab is the label of the tab, not the label of the panel it stands in', $byAccount['blocks'][0]['lack'][0]['area'] === $panelsNow['types']['label'] && $panelsNow['types']['label'] !== $panelsNow['elements']['label'] );
check( 'a role that holds the right lacks nothing for the tile', $preview( 'typist', [ $typesTile ] )[1]['blocks'][0]['lack'] === [] );
$as( 'edmanage@example.org' );
[ , $roleHolds ] = $preview( 'typist', [ $typesTile ] );
check( 'an account that does not hold the right sees a place holder, and a role that holds it lacks nothing - the role is asked, not the account', $roleHolds['blocks'][0]['state'] === 'hidden' && $roleHolds['blocks'][0]['lack'] === [] );
$as( 'edtypes@example.org' );
[ , $byDoor ] = $preview( 'door', [ $typesTile ] );
check( 'a role that holds the door of the panel and not the tab lacks the tab, by its own label', ( $byDoor['blocks'][0]['lack'][0]['area'] ?? null ) === $panelsNow['types']['label'] );

// A tile that another stands in for: its title and what the role lacks are the ones of the tile that stands in
$as( 'plain@example.org' );
[ , $standing ] = $preview( 'team', [ $tile( 'elements:posts' ) ] );
check( 'a tile that another tile stands in for is a place holder with the title of the one that stands in, and the role lacks what that one asks', ( $standing['blocks'][0]['state'] ?? null ) === 'hidden' && ( $standing['blocks'][0]['label'] ?? null ) === 'New'
	&& ( $standing['blocks'][0]['lack'][0]['area'] ?? null ) === 'New' );
$as( 'edmanage@example.org' );

// The account that may read the submissions sees them: the data was there to be kept back
$as( 'edview@example.org' );
[ , $full ] = $preview( 'team', [ $submissions ] );
check( 'with the right the account sees the tile with its data - so that what was kept back was there', $full['blocks'][0]['state'] === 'shown' && $leaks( $full ) !== [] );

// A list the server refuses is refused as save() refuses it
$as( 'edmanage@example.org' );
[ $status, $body ] = $preview( 'viewer', [ $tile( 'nosuch:tile' ) ] );
check( 'a draft with a tile the website does not have is refused with the code and the field of save()', $status === 400 && $body['code'] === 'role_dashboard_tile' && $body['field'] === 'blocks.0.tile' );
[ $status, $nobody ] = $preview( 'nobody', $draft );
[ $listStatus, $noList ] = $preview( 'viewer', 'x' );
check( 'a role that is not there is refused with its own code at the field role, and a list that is no list with the code of the blocks at the field blocks', $status === 400 && ( $nobody['code'] ?? null ) === 'role_dashboard_role' && ( $nobody['field'] ?? null ) === 'role'
	&& $listStatus === 400 && ( $noList['code'] ?? null ) === 'role_dashboard_blocks' && ( $noList['field'] ?? null ) === 'blocks' && $bytes() === $before );

// A tile that is replaced is previewed as the one that replaces it, under its title
[ , $replaced ] = $preview( 'viewer', [ $tile( 'elements:posts' ) ] );
check( 'a replaced tile is drawn as the tile that replaces it', ( $replaced['blocks'][0]['block']['tile']['name'] ?? null ) === 'probe:new' );

// The way to the roles is told only to an account that may open them
check( 'an account that may not manage accounts gets no way to the roles', $seen['rolesLink'] === false );
$as( 'edroles@example.org' );
check( 'an account that may gets it', $preview( 'viewer', $draft )[1]['rolesLink'] === true );

// --- Templates --------------------------------------------------------------------------------------------------------------
// What the website has is what a template holds: the tiles of the Dashboard's offer, the element types, the screens of the workbench. Nothing is written by asking

$say = static function( string $key, string $locale ) use ( $dir ): string {
	$words = include $dir. '/text/'. $locale. '.php';
	return (string) $words['[[/_admin/role-dashboard/template/action/'. $key. ']]'];
};
$templates = static function() use ( $call ): array {
	$answer = $call( 'role-dashboard/open', [ 'role' => 'editor' ] )[1] ?? [];
	return array_column( $answer['templates'] ?? [], 'blocks', 'id' );
};
$bare = static function( array $blocks ): array {
	foreach( $blocks as $at => $block )
		if( $block['art'] === 'actions' )
			foreach( $block['items'] as $item => $action )
				unset( $blocks[$at]['items'][$item]['address'] );
	return $blocks;
};
$words = static fn( array $blocks ): array => array_merge( [], ...array_map( static fn( array $block ): array => $block['art'] === 'actions' ? array_column( $block['items'], 'word' ) : [], $blocks ) );
$on = static fn( array $blocks ): array => array_merge( [], ...array_map( static fn( array $block ): array => $block['art'] === 'actions' ? array_column( $block['items'], 'panel' ) : [ $block['tile'] ?? $block['art'] ], $blocks ) );

\Nino\Runtime::setSessionValue( $appData, './admin/locale', 'en_US' );
$before = $bytes();
$have = $templates();
check( 'this website has no section of Posts and no type of locations: the template for a blog has only the latest requests, the one for a website the latest requests and the screens it has', array_keys( $have ) === [ 'blog', 'website' ]
	&& $on( $have['blog'] ) === [ 'submissions:latest' ] && $on( $have['website'] ) === [ 'submissions:latest', 'images' ] );
check( 'a template is a list save() takes: every block is of the form it keeps, the screens are in the registry, the tiles in the offer', array_filter( $have, static fn( array $blocks ): bool => Store::problem( $appData, 'editor', $bare( $blocks ) ) !== null ) === [] );
check( 'asking for the templates writes nothing', $bytes() === $before );
[ , $one ] = $call( 'role-dashboard/open', [ 'role' => 'editor' ] );
check( 'the actions of a template come with the address of their screen for the display, as the actions of a list do', ( $one['templates'][1]['blocks'][1]['items'][0]['address'] ?? '' ) !== '' );
check( 'the words of the actions are said in the language of the session', $words( $have['website'] ) === [ $say( 'image', 'en_US' ) ] && $say( 'image', 'en_US' ) !== $say( 'image', 'de_DE' ) );
\Nino\Runtime::setSessionValue( $appData, './admin/locale', 'de_DE' );
check( 'a session in German gets the words in German', $words( $templates()['website'] ) === [ $say( 'image', 'de_DE' ) ] );
$appData['/nino/locales/available'][] = 'fr_FR';
\Nino\Runtime::setSessionValue( $appData, './admin/locale', 'fr_FR' );
check( 'a language the feature has no words for is said in English', $words( $templates()['website'] ) === [ $say( 'image', 'en_US' ) ] );
\Nino\Runtime::setSessionValue( $appData, './admin/locale', 'en_US' );

// A website that has a section of Posts, the type of locations and the builder
$sections = false;
\Nino\Callbacks::registerCallback( $appData, Dashboard::TILES, static function( array &$appData, array $offered ) use ( &$sections ): array { return $sections === false ? $offered : $offered + [
	'posts:news' => [ 'label' => 'News', 'kind' => 'stock', 'perm' => '/_admin/rdprobe/open', 'data' => static fn( array &$appData, array $options ): array => [ 'count' => 1 ], 'options' => [] ],
	'posts:more' => [ 'label' => 'More', 'kind' => 'stock', 'perm' => '/_admin/rdprobe/open', 'data' => static fn( array &$appData, array $options ): array => [ 'count' => 1 ], 'options' => [] ],
]; } );
file_put_contents( $sandboxDir. '/private/elements/locations.php', '<?php return '. var_export( [ 'title' => 'Locations', 'model' => [ 'title' => [ 'type' => 'string', 'locale' => true ] ], '*' => [ '*' => [] ] ], true ). ';' );
$sections = true;
$fuller = $templates();
check( 'the template for a blog has the tile of the first section of Posts with its big action, then the latest requests', ( $fuller['blog'][0]['tile'] ?? '' ) === 'posts:news' && ( $fuller['blog'][0]['big'] ?? false ) === true && ( $fuller['blog'][1]['tile'] ?? '' ) === 'submissions:latest' && count( $fuller['blog'] ) === 2 );
check( 'with the type of locations the template for a website has the action for opening hours: the type list of elements, in the order the words of the template give', $on( $fuller['website'] ) === [ 'submissions:latest', 'elements', 'images' ]
	&& ( $fuller['website'][1]['items'][0]['parts'] ?? null ) === [ 'locations' ] && array_key_exists( 'tab', $fuller['website'][1]['items'][0] ) === true && $fuller['website'][1]['items'][0]['tab'] === null && $fuller['website'][1]['items'][0]['address'] === '#elements/elements/locations' && $words( $fuller['website'] ) === [ $say( 'hours', 'en_US' ), $say( 'image', 'en_US' ) ] );
check( 'a template with the new parts is still a list save() takes', array_filter( $fuller, static fn( array $blocks ): bool => Store::problem( $appData, 'editor', $bare( $blocks ) ) !== null ) === [] );
check( 'a template can be saved as it was offered, address and all, by the account that sets the page up', ( static function() use ( $call, $bare, $fuller ): bool {
	$blocks = $bare( $fuller['website'] );
	return $call( 'role-dashboard/save', [ 'role' => 'team', 'blocks' => $blocks, 'stamp' => $call( 'role-dashboard/open', [ 'role' => 'team' ] )[1]['stamp'] ] )[0] === 200;
} )() );
$call( 'role-dashboard/save', [ 'role' => 'team', 'blocks' => [], 'force' => true ] );

// A website that has none of it: nothing is offered, and no template that is empty
foreach( [ 'locations.php' ] as $gone )
	unlink( $sandboxDir. '/private/elements/'. $gone );
check( 'an element type that is not there is no action: the template falls back to what is', $on( $templates()['website'] ) === [ 'submissions:latest', 'images' ] );

// The tile of the requests is gone with the module of forms: the template for a blog has the section of Posts alone, the one for a website what is left of its actions
$modules = $appData['/nino/modules'];
$appData['/nino/modules'] = array_values( array_filter( $modules, static fn( string $module ): bool => $module !== '\\Nino\\Modules\\Form' ) );
$without = $templates();
check( 'what the website does not have falls out of every template: without the requests the template for a blog is the section alone, the one for a website its actions', $on( $without['blog'] ?? [] ) === [ 'posts:news' ] && $on( $without['website'] ?? [] ) === [ 'images' ] );
$sections = false;
check( 'a template that has nothing left is not offered: with no section of Posts and no requests there is no template for a blog', array_keys( $templates() ) === [ 'website' ] );
$appData['/nino/modules'] = $modules;

$as( 'ed@example.org' );
check( 'an account without the right to set pages up is given no template', $call( 'role-dashboard/open', [ 'role' => 'editor' ] )[0] === 403 );
$as( 'edmanage@example.org' );

// --- The texts --------------------------------------------------------------------------------------------------------------

$en = include $dir. '/text/en_US.php';
$de = include $dir. '/text/de_DE.php';
$codes = [ 'role', 'blocks', 'block', 'tile', 'option', 'word', 'note', 'items', 'address', 'changed', 'stored', 'write' ];
check( 'every code the endpoints answer with has a sentence in both languages, and the two differ', array_filter( $codes, static fn( string $code ): bool => trim( (string) ( $en['[[/_admin/error/role_dashboard_'. $code. ']]'] ?? '' ) ) === '' || trim( (string) ( $de['[[/_admin/error/role_dashboard_'. $code. ']]'] ?? '' ) ) === ''
	|| $en['[[/_admin/error/role_dashboard_'. $code. ']]'] === $de['[[/_admin/error/role_dashboard_'. $code. ']]'] ) === [] );
check( 'both languages have the same keys', array_keys( $en ) === array_keys( $de ) || ( array_diff( array_keys( $en ), array_keys( $de ) ) === [] && array_diff( array_keys( $de ), array_keys( $en ) ) === [] ) );

ninoDone( $appData );

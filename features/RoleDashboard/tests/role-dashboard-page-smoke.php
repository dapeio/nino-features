<?php
declare(strict_types=1);

// The test of the feature Role Dashboard, second half: the page the Dashboard opens with for the role of the account - the view in the answer of the summary, the tiles with the rights of the account, the word of an action, the list of the panel. php features/RoleDashboard/tests/role-dashboard-page-smoke.php
$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\RoleDashboard as Store;
use Nino\Modules\Dashboard\Admin as Dashboard;

$appData = ninoSandbox( 'role-dashboard-page' );
$appData['/nino/install/completed'] = true;
$appData['/nino/dir'] = '';
$appData['/nino/auth/user'] = [];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$appData['/nino/modules'] = [];
$appData['/nino/auth/roles'] = [
	'editor' => [ 'label' => 'Editor', 'perms' => [ '/_admin/rdprobe/open' ] ],
	'team' => [ 'label' => 'Team', 'perms' => [] ],
	'idle' => [ 'label' => 'Idle', 'perms' => [] ],
	'developer' => [ 'label' => 'Developer', 'perms' => [ '/*' ] ],
];
\Nino\AppData::writeContentData( $appData, [ '/nino/modules', '/nino/locales/available', '/nino/locales/native', '/nino/auth/roles' ] );

$password = 'correct horse battery staple';
$file = ninoSandboxDir( $appData ). '/private'. Store::STORAGE;

check( 'activation lists the class, and its init() registers the callback of the views under the name a kernel without views does not need to know', \Nino\Features::activate( $appData, 'role-dashboard' ) === true
	&& in_array( '\\Nino\\Modules\\RoleDashboard', $appData['/nino/modules'], true ) === true );
\Nino\Modules::callModules( $appData, 'init' );
check( 'the callback of the views of the Dashboard is the one of the class', in_array( [ Store::class, 'views' ], \Nino\Callbacks::registered( $appData, Dashboard::VIEWS ), true ) === true );

// Tiles the Dashboard offers for the probes: one that an account of the role editor may see, one that needs a right nobody here holds, and one that counts the rows it is asked for
$declared = static function( array &$appData, array $offered ): array {

	$data = static fn( array &$appData, array $options ): array => [ 'count' => $options['rows'], 'action' => [ 'label' => 'Open it', 'address' => '#role-dashboard' ] ];
	$tiles = [
		'probe:open' => [ 'label' => 'Open', 'kind' => 'stock', 'perm' => '/_admin/rdprobe/open', 'data' => $data, 'options' => [ 'rows' => [ 'label' => 'Rows', 'kind' => 'int', 'default' => 1, 'min' => 0, 'max' => 5 ] ] ],
		'probe:closed' => [ 'label' => 'Closed', 'kind' => 'stock', 'perm' => '/_admin/rdprobe/closed', 'data' => $data, 'options' => [ 'rows' => [ 'label' => 'Rows', 'kind' => 'int', 'default' => 1, 'min' => 0, 'max' => 5 ] ] ],
	];

	foreach( range( 1, 12 ) as $number )
		$tiles['probe:n'. $number] = [ 'label' => 'N'. $number, 'kind' => 'stock', 'perm' => '/_admin/rdprobe/open', 'data' => static fn( array &$appData, array $options ): array => [ 'count' => 1 ] ];

	return $offered + $tiles;
};
\Nino\Callbacks::registerCallback( $appData, Dashboard::TILES, $declared );

\Nino\Auth::insertUser( $appData, 'ed@example.org', $password, [], 'editor' );
\Nino\Auth::insertUser( $appData, 'edmanage@example.org', $password, [ '/_admin/role-dashboard/manage' ], 'editor' );
\Nino\Auth::insertUser( $appData, 'edpanel@example.org', $password, [ '/_admin/elements/manage' ], 'editor' );
\Nino\Auth::insertUser( $appData, 'edtab@example.org', $password, [ '/_admin/elements/manage', '/_admin/types/manage', '/_admin/keys/manage' ], 'editor' );
\Nino\Auth::insertUser( $appData, 'team@example.org', $password, [], 'team' );
\Nino\Auth::insertUser( $appData, 'idle@example.org', $password, [], 'idle' );
\Nino\Auth::insertUser( $appData, 'dev@example.org', $password, [], 'developer' );
\Nino\Auth::insertUser( $appData, 'norole@example.org', $password, [ '/*' ] );

/** The answer of the summary of the Dashboard for an account, as the workbench gives it */
$summary = static function( string $mail ) use ( &$appData, $password ): array {

	\Nino\Auth::loginUser( $appData, $mail, $password );
	ninoWarnings();
	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'dashboard/summary' );

	return $status === 200 && is_array( $body ) === true ? $body : [];
};
/** The names of the tiles on the page of an answer, in order - null where the answer has no page */
$names = static fn( array $body ): ?array => is_array( $body['viewData'][Store::VIEW]['blocks'] ?? null ) === true ? array_map( static fn( array $block ): string => $block['tile']['name'], $body['viewData'][Store::VIEW]['blocks'] ) : null;
/** The blocks of the page of an answer by their kind, in order - null where the answer has no page */
$arts = static fn( array $body ): ?array => is_array( $body['viewData'][Store::VIEW]['blocks'] ?? null ) === true ? array_column( $body['viewData'][Store::VIEW]['blocks'], 'art' ) : null;
/** The page of an answer, the tile of a name */
$tileOf = static function( array $body, string $name ): ?array {
	foreach( $body['viewData'][Store::VIEW]['blocks'] ?? [] as $block )
		if( $block['tile']['name'] === $name )
			return $block['tile'];
	return null;
};
$tile = static fn( string $name, array $extra = [] ): array => [ 'art' => 'tile', 'tile' => $name ] + $extra;

// --- Where there is nothing to show, the Dashboard is as it is ------------------------------------------------------------------

$plain = $summary( 'dev@example.org' );
check( 'no list at all: the account of the role with every right is sent Operations alone, no view of the feature and no data for it', array_column( $plain['views'] ?? [], 'name' ) === [ Dashboard::OPERATIONS ] && array_key_exists( 'viewData', $plain ) === false );

$withoutWord = $summary( 'norole@example.org' );
check( 'an account that has no role has no view either', array_column( $withoutWord['views'] ?? [], 'name' ) === [ Dashboard::OPERATIONS ] );

check( 'a list is saved for the role editor', Store::save( $appData, 'editor', [ $tile( 'probe:open', [ 'options' => [ 'rows' => 3 ] ] ) ] ) === true );
check( 'a role without a list - the role with every right among them, where another role has one - has no view', array_column( $summary( 'dev@example.org' )['views'] ?? [], 'name' ) === [ Dashboard::OPERATIONS ]
	&& array_column( $summary( 'idle@example.org' )['views'] ?? [], 'name' ) === [ Dashboard::OPERATIONS ] && array_column( $summary( 'team@example.org' )['views'] ?? [], 'name' ) === [ Dashboard::OPERATIONS ] );

Store::save( $appData, 'team', [ $tile( 'probe:closed' ), $tile( 'nosuch:tile' ) ] );
$closed = $summary( 'team@example.org' );
check( 'a list of tiles the account may not see, and one the offer does not know, gives no view: the Dashboard is as it is without the feature, and nothing is said in the log', array_column( $closed['views'] ?? [], 'name' ) === [ Dashboard::OPERATIONS ]
	&& array_key_exists( 'viewData', $closed ) === false && ninoWarnings() === [] );

// --- The page: the list of the role, the data of the account ---------------------------------------------------------------------

$body = $summary( 'ed@example.org' );
$page = $body['viewData'][Store::VIEW] ?? [];
check( 'the account of the role with a list has the page as its first view, labelled with the key of the feature\'s own word; Operations follows only where the account runs the website',
	( $body['views'][0] ?? [] ) === [ 'name' => Store::VIEW, 'label' => Store::VIEW_LABEL ] && array_column( $body['views'], 'name' )[0] === Store::VIEW && array_diff( array_keys( $body ), [ 'head', 'views', 'viewData' ] ) === [] );
check( 'the page holds the blocks of the list as { art, tile } with the tile as the Dashboard collects it, the options of the block reaching its data', array_keys( $page ) === [ 'blocks' ]
	&& $names( $body ) === [ 'probe:open' ] && array_keys( $page['blocks'][0] ) === [ 'art', 'tile' ] && $page['blocks'][0]['art'] === 'tile' && $tileOf( $body, 'probe:open' )['count'] === '3' );

$lacking = $tileOf( $body, 'probe:open' );
check( 'an action to a screen the account may not open is dropped by the collector, so that there is no word to put on it', $lacking['action'] === null );

$dir = dirname( __DIR__ );
check( 'the view label is a text key of the feature, in both languages and not empty', ( static function() use ( $dir ): bool {
	$keys = [];
	foreach( [ 'de_DE', 'en_US' ] as $locale )
		$keys[$locale] = array_map( static fn( string $key ): string => trim( $key, '[]' ), array_keys( (array) include $dir. '/text/'. $locale. '.php' ) );
	$values = [ include $dir. '/text/de_DE.php', include $dir. '/text/en_US.php' ];
	return in_array( Store::VIEW_LABEL, $keys['de_DE'], true ) === true && $keys['de_DE'] === $keys['en_US'] && trim( (string) $values[0]['[['. Store::VIEW_LABEL. ']]'] ) !== ''
		&& trim( (string) $values[1]['[['. Store::VIEW_LABEL. ']]'] ) !== '' && $values[0]['[['. Store::VIEW_LABEL. ']]'] !== $values[1]['[['. Store::VIEW_LABEL. ']]'];
} )() );

// The list is the role's, the data the account's: two accounts of one role, one with the right to open the panel
$word = '<b>Go</b> [[/nino/dir]] %s';
$list = [ $tile( 'probe:open', [ 'options' => [ 'rows' => 2 ], 'words' => [ 'action' => $word ] ] ), $tile( 'probe:closed' ), $tile( 'nosuch:tile' ), $tile( 'probe:n1', [ 'words' => [ 'action' => 'Never shown' ] ] ), $tile( 'probe:open', [ 'options' => [ 'rows' => 5 ] ] ) ];
check( 'a list with a tile that stands twice is saved', Store::save( $appData, 'editor', $list ) === true );

$one = $summary( 'ed@example.org' );
$two = $summary( 'edmanage@example.org' );
check( 'both accounts have the same list: the tile they may not see, the tile the offer does not know and the second place of a tile fall out in silence - no gap, no warning - and the rest stands in the order of the list',
	$names( $one ) === [ 'probe:open', 'probe:n1' ] && $names( $two ) === [ 'probe:open', 'probe:n1' ] && ninoWarnings() === [] );
check( 'a tile that stands twice is read once, with the options of its first place', $tileOf( $one, 'probe:open' )['count'] === '2' );
check( 'the word of the block is the label of the action of the account that may open the screen, as the text the administrator wrote - markup and keys stay what they are', ( $tileOf( $two, 'probe:open' )['action']['label'] ?? null ) === $word );
check( 'the account that may not open it has no action, so no word of the block makes one', $tileOf( $one, 'probe:open' )['action'] === null );

check( 'a word is set where the tile has an action only: a tile that has none stays without, whatever word its block holds', array_key_exists( 'action', $tileOf( $two, 'probe:n1' ) ?? [] ) === true && $tileOf( $two, 'probe:n1' )['action'] === null );

// --- Actions and notes: the blocks between the tiles ---------------------------------------------------------------------------

// The screens the probes name are the workbench's own: a panel that no account is refused (users), a panel behind a right (elements) and a tab of it behind a right of its own (types)
$panels = \Nino\Admin\Admin::allPanels( $appData );
check( 'the screens of the probes are as the probes need them: a panel with no right, a panel with a right and a tab of it with another right, and a tab that is a screen of its own',
	$panels['users']['perm'] === '' && $panels['elements']['perm'] !== '' && $panels['types']['parent'] === 'elements' && $panels['types']['perm'] !== '' && $panels['types']['perm'] !== $panels['elements']['perm']
	&& $panels['keys']['parent'] !== '' && $panels['keys']['parent'] !== 'elements' && array_key_exists( 'keys', $panels['elements']['tabs'] ) === false );

$act = static fn( string $word, string $panel, ?string $tab = null, array $parts = [] ): array => [ 'word' => $word, 'panel' => $panel, 'tab' => $tab, 'parts' => $parts ];
$row = static fn( array ...$items ): array => [ 'art' => 'actions', 'items' => $items ];
$note = static fn( string $text ): array => [ 'art' => 'note', 'text' => $text ];
$new = \Nino\AdminAddress::word( 'new' );
/** The words of the actions of the first block of an answer, in order */
$words = static fn( array $body ): array => array_column( $body['viewData'][Store::VIEW]['blocks'][0]['items'] ?? [], 'word' );
/** The address of the action of a word in the first block of an answer */
$addressOf = static function( array $body, string $word ): ?string {
	foreach( $body['viewData'][Store::VIEW]['blocks'][0]['items'] ?? [] as $item )
		if( $item['word'] === $word )
			return $item['address'];
	return null;
};

check( 'a list with actions to screens of every kind is saved', Store::save( $appData, 'editor', [ $row(
	$act( 'Own screen', 'elements', 'elements', [ 'events', $new ] ),
	$act( 'Tab', 'elements', 'types' ),
	$act( 'Panel of a right', 'role-dashboard' ),
	$act( 'No right needed', 'users' ),
	$act( 'A tab is no panel', 'types' ),
	$act( 'Tab of another panel', 'elements', 'keys' ),
), $row( $act( 'No such tab', 'elements', 'nosuch' ), $act( 'No such panel', 'nosuch' ) ) ] ) === true );

$ed 		= $summary( 'ed@example.org' );
$edPanel = $summary( 'edpanel@example.org' );
$edTab 	= $summary( 'edtab@example.org' );
$edDash = $summary( 'edmanage@example.org' );
$none = [ 'A tab is no panel', 'Tab of another panel' ];
check( 'an action to a tab given as a panel and to a tab of another panel (one the account may open) falls out in silence, for each account - no gap, no warning; so does a block of actions to a panel and to a tab that do not exist',
	array_map( static fn( array $body ): array => array_intersect( $none, $words( $body ) ), [ $ed, $edPanel, $edTab, $edDash ] ) === [ [], [], [], [] ] && $arts( $edTab ) === [ 'actions' ] && ninoWarnings() === [] );
check( 'an action to a panel the account may not open falls out; one to a panel that it may open stays', $words( $ed ) === [ 'No right needed' ] && $words( $edDash ) === [ 'Panel of a right', 'No right needed' ] );
check( 'an action to a tab the account has no right to falls out where it has the right of the panel, and stays where it has both', $words( $edPanel ) === [ 'Own screen', 'No right needed' ]
	&& $words( $edTab ) === [ 'Own screen', 'Tab', 'No right needed' ] );
check( 'the address in the data is what \\Nino\\AdminAddress::of() writes for the panel, the tab and the parts - the word of the workbench among them',
	$addressOf( $edTab, 'Own screen' ) === \Nino\AdminAddress::of( 'elements', [ 'events', $new ], 'elements' ) && $addressOf( $edTab, 'Tab' ) === \Nino\AdminAddress::of( 'elements', [], 'types' )
	&& $addressOf( $edTab, 'No right needed' ) === \Nino\AdminAddress::of( 'users' ) && $addressOf( $edTab, 'Own screen' ) !== $addressOf( $edTab, 'Tab' ) );
check( 'an action that names no tab opens the panel as it starts, one that names the panel\'s own screen opens that screen', ( static function() use ( &$appData, $summary, $row, $act ): bool {
	Store::save( $appData, 'editor', [ $row( $act( 'Start', 'users' ), $act( 'Screen', 'users', 'users', [ 'ada' ] ) ) ] );
	$body = $summary( 'ed@example.org' );
	$items = array_column( $body['viewData'][Store::VIEW]['blocks'][0]['items'], 'address', 'word' );
	return $items === [ 'Start' => \Nino\AdminAddress::of( 'users' ), 'Screen' => \Nino\AdminAddress::of( 'users', [ 'ada' ] ) ] && $items['Start'] !== $items['Screen'];
} )() );
check( 'the word of an action is the text the administrator wrote - markup and keys stay what they are', ( static function() use ( &$appData, $summary, $row, $act ): bool {
	$word = '<b>Go</b> [[/nino/dir]]';
	Store::save( $appData, 'editor', [ $row( $act( $word, 'users' ) ) ] );
	return ( $summary( 'ed@example.org' )['viewData'][Store::VIEW]['blocks'][0]['items'][0]['word'] ?? null ) === $word;
} )() );

check( 'a block of actions of which the account may follow none is not there, and a list of nothing else gives no view: the Dashboard is as it is without the feature',
	Store::save( $appData, 'editor', [ $row( $act( 'Panel of a right', 'role-dashboard' ), $act( 'No such panel', 'nosuch' ) ) ] ) === true
	&& array_column( $summary( 'ed@example.org' )['views'] ?? [], 'name' ) === [ Dashboard::OPERATIONS ] && array_key_exists( 'viewData', $summary( 'ed@example.org' ) ) === false );

$text = 'Photos in landscape, please. <b>Questions</b>: call us.';
check( 'a list of nothing but a note gives the page, with the text as it was written', Store::save( $appData, 'editor', [ $note( $text ) ] ) === true
	&& $summary( 'ed@example.org' )['viewData'][Store::VIEW]['blocks'] === [ [ 'art' => 'note', 'text' => $text ] ] );
check( 'a list of tiles the account may not see, an action it may not follow and a note gives the page with the note alone', Store::save( $appData, 'editor', [ $tile( 'probe:closed' ), $row( $act( 'Panel of a right', 'role-dashboard' ) ), $note( 'Kept' ) ] ) === true
	&& $arts( $summary( 'ed@example.org' ) ) === [ 'note' ] );

check( 'the blocks stand in the order of the list, the tiles and the blocks of the other kinds among each other', Store::save( $appData, 'editor', [ $note( 'First' ), $tile( 'probe:n1' ), $row( $act( 'Users', 'users' ) ), $tile( 'probe:n2' ), $note( 'Last' ) ] ) === true
	&& $arts( $summary( 'ed@example.org' ) ) === [ 'note', 'tile', 'actions', 'tile', 'note' ] );

// Twelve blocks, the most a list may hold: all of them are read, in order, inside the time of the collector
$twelve = array_map( static fn( int $number ): array => $tile( 'probe:n'. $number ), range( 1, 12 ) );
check( 'a list of twelve tiles is saved and the page holds twelve tiles in the order of the list, with no tile left out for want of time', Store::save( $appData, 'editor', $twelve ) === true
	&& $names( $summary( 'ed@example.org' ) ) === array_map( static fn( int $number ): string => 'probe:n'. $number, range( 1, 12 ) ) && ninoWarnings() === [] );

// A list that cannot be read is no page
file_put_contents( $file, '<?php return '. var_export( [ 'version' => 7, 'roles' => [ 'editor' => [ $tile( 'probe:open' ) ] ] ], true ). ';' );
unset( $appData['./nino/filesystem/cache'] );
check( 'a file of another version gives no page and no warning', array_column( $summary( 'ed@example.org' )['views'] ?? [], 'name' ) === [ Dashboard::OPERATIONS ] && ninoWarnings() === [] );

// A view of another feature that is there already stays: the Dashboard keeps one
unlink( $file );
unset( $appData['./nino/filesystem/cache'] );
Store::save( $appData, 'editor', [ $tile( 'probe:open' ) ] );
\Nino\Auth::loginUser( $appData, 'ed@example.org', $password );
$handed = [ 'other' => [ 'label' => 'Other', 'data' => [] ] ];
check( 'where another feature has given a view, the callback adds none and asks for no tile', Store::views( $appData, $handed ) === [ 'other' => [ 'label' => 'Other', 'data' => [] ] ] && ninoWarnings() === [] );
$handed = [];
check( 'with none given it adds its own, under the name and with the label of the feature', array_keys( Store::views( $appData, $handed ) ) === [ Store::VIEW ] && $handed[Store::VIEW]['label'] === Store::VIEW_LABEL );

// --- The panel -----------------------------------------------------------------------------------------------------------------

Store::save( $appData, 'idle', [ [ 'art' => 'note', 'text' => 'Idle note' ] ] );
Store::save( $appData, 'team', [ $tile( 'probe:closed' ), $tile( 'probe:open' ) ] );
$panels = \Nino\Admin\Admin::panels( $appData );
check( 'the panel is there while the feature is on, with its actions behind its own permission', isset( $panels['role-dashboard'] ) === true
	&& array_keys( \Nino\Modules\RoleDashboard\Admin::actions() ) === [ 'role-dashboard/list', 'role-dashboard/open', 'role-dashboard/save', 'role-dashboard/preview' ] && \Nino\Modules\RoleDashboard\Admin::perm() === '/_admin/role-dashboard/manage' );

\Nino\Auth::loginUser( $appData, 'ed@example.org', $password );
[ $status ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'role-dashboard/list' );
check( 'an account without the permission is refused', $status === 403 );

\Nino\Auth::loginUser( $appData, 'edmanage@example.org', $password );
[ $status, $answer ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'role-dashboard/list' );
check( 'the panel lists every role in the order of the roles, each with the number of blocks the list holds - a role without a list has none', $status === 200
	&& $answer === [ 'roles' => [ [ 'id' => 'editor', 'label' => 'Editor', 'blocks' => 1 ], [ 'id' => 'team', 'label' => 'Team', 'blocks' => 2 ], [ 'id' => 'idle', 'label' => 'Idle', 'blocks' => 1 ], [ 'id' => 'developer', 'label' => 'Developer', 'blocks' => 0 ] ] ] );

check( 'the panel changes nothing: the file is the bytes it was', ( static function() use ( &$appData, $file ): bool {
	clearstatcache( true, $file );
	$before = (string) file_get_contents( $file );
	ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'role-dashboard/list' );
	clearstatcache( true, $file );
	return (string) file_get_contents( $file ) === $before;
} )() );

ninoDone( $appData );

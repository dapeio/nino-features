<?php
declare(strict_types=1);

/**
 *	Nino features
 *	builder-levels-smoke.php	Contract test for the levels of the Builder - none, content, build, design, develop - against every action of the panel and against a save of each level that builds:
 *
 *														A. the table: every action of \Nino\Modules\Builder\Admin::actions() - the list is read from the code - is asked by an account of each level; the answer is a 403 of the level
 *														   or it is none, as the one rule of the least level of the action says. The rule has a row for every action and for no other, and what is refused or asked wrongly writes
 *														   nothing. The pages are made with the right of the routes too: an account that builds without it makes, copies and removes none
 *														B. the build: an account that holds only the area of the build puts a block in with the variant it chooses, moves, copies and takes out blocks and switches the variant of
 *														   one - each saved -, and no more: an attribute, a source, a look, the call of html, a component put in, a block of its own, marks that no template backs, a block put
 *														   where the head and the foot stand and another variant that was not asked for are each refused with a code of their own, and nothing is written. The content level
 *														   builds nothing, and the design is held to the rule of its own
 *
 *	Usage: php features/Builder/tests/builder-levels-smoke.php
 *				 NINO_ROOT=../nino php features/Builder/tests/builder-levels-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Builder\Library;
use Nino\Modules\Builder\Tree;

function levelsCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => \Nino\Locales::getNativeLocale( $appData ) ];

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** What a request may not touch, by name and hash: the templates, the texts, the blocks, the pictures and the data of the Builder - for "nothing is written" */
function levelsSnapshot( array &$appData ): array {

	$dir = ninoSandboxDir( $appData );
	$list = [];

	foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $file ) {

		$path = substr( (string) $file, strlen( $dir ) );

		if( $file->isFile() === true && preg_match( '#/(templates|text|blocks|images)/|/data/builder/#', $path ) === 1 )
			$list[$path] = hash_file( 'sha256', (string) $file );
	}

	return $list;
}

function levelsFile( array &$appData, string $template ): string {
	return (string) file_get_contents( ninoSandboxDir( $appData ). '/private/templates/'. $template. '.tpl' );
}

/** The position of the top level of a tree whose root has an id, or -1 */
function levelsAt( array $tree, string $id ): int {

	foreach( $tree as $at => $node )
		if( ( $node['a']['id'] ?? null ) === $id )
			return (int) $at;

	return -1;
}

/** A tree as the editor sends it: the texts that follow one another are one text, as the page makes them */
function levelsNormal( array $nodes ): array {

	$out = [];

	foreach( $nodes as $node ) {

		if( is_array( $node['c'] ?? null ) === true )
			$node['c'] = levelsNormal( $node['c'] );

		$last = $out === [] ? null : $out[count( $out ) - 1];

		if( isset( $node['t'] ) === true && isset( $node['n'] ) === false && isset( $node['f'] ) === false && $last !== null && isset( $last['t'] ) === true && isset( $last['n'] ) === false && isset( $last['f'] ) === false )
			$out[count( $out ) - 1] = [ 't' => $last['t']. $node['t'] ];
		else
			$out[] = $node;
	}

	return $out;
}

/** The root of the template of a block and a variant under the id it is put in with: what the dialog puts into a page */
function levelsRoot( array &$appData, string $key, string $variant, string $id ): array {

	$block = Library::block( $appData, $key, $variant );

	return Tree::renamed( $block['tree'][0], \Nino\Components::components( $appData ), $block['id'], $id );
}

// ---------------------------------------------------------------------------------------------------------------------------------
$site = ninoSandbox( 'builder-levels' );
$sandbox = ninoSandboxDir( $site );
$site['./nino/filesystem/path'] = $root;
$site['/nino/html/assets'] = [];
$site['/nino/html/navs'] = [ 'main' ];
$site['/nino/modules'] = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Navigation', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Collections', '\\Nino\\Modules\\Builder' ];
\Nino\Html::init( $site );
\Nino\Features::registerComponents( $site );
\Nino\Modules::callModules( $site, 'init' );

\Nino\Filesystem::putFileContent( $site, '/templates/html-header.tpl', "<header>head</header>\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/html-footer.tpl', "<footer>foot</footer>\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/page-home.tpl', (string) file_get_contents( __DIR__. '/fixtures/pages/page-home.tpl' ) );
$head = static fn( string $id ): string => "[header-wrap id=\"". $id. "\" sticky]\n\t[header-logo]\n[/header-wrap]\n";
\Nino\Filesystem::putFileContent( $site, '/templates/frame-header.tpl', $head( 'header' ) );
\Nino\Filesystem::putFileContent( $site, '/templates/frame-footer.tpl', "[footer-wrap id=\"footer\"]\n[/footer-wrap]\n" );
$site['/nino/http/routes'] = [ 'GET://home' => [ 'uri' => '/home', 'body' => '[template /templates/page-home]' ] ];
// No page /contact: the blocks of the catalogue bring a link to it, and a last state that holds one is taken back as a save of it is
\Nino\Filesystem::putFileContent( $site, '/config.php', [ '/nino/html/navs' => [ 'main' ], '/nino/http/routes' => $site['/nino/http/routes'] ] );

// One account for each level. The pages are made with the right of the routes as well, which the levels that build hold; the account of the build without it is asked beside them
$ROUTES = '/_admin/routes/manage';
$accounts = [
	'none'		=> [],
	'content'	=> [ '/_admin/builder/manage', '/_admin/builder/content/*', $ROUTES ],
	'build'		=> [ '/_admin/builder/manage', '/_admin/builder/build/*', $ROUTES ],
	'design'	=> [ '/_admin/builder/manage', '/_admin/builder/design/*', $ROUTES ],
	'develop'	=> [ '/_admin/builder/manage', '/_admin/builder/design/*', \Nino\Modules\Builder::DEVELOP, $ROUTES ],
];
$levelOf = [ 'none' => 0, 'content' => \Nino\Modules\Builder::LEVEL_CONTENT, 'build' => \Nino\Modules\Builder::LEVEL_BUILD, 'design' => \Nino\Modules\Builder::LEVEL_DESIGN, 'develop' => \Nino\Modules\Builder::LEVEL_DEVELOP ];

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nA. The table\n";

// The least level of each action of the panel, by the rule: the words and the pictures of what stands on a page - the content; the blocks and the pages themselves - the build; the
// components, the sources, the head and the foot and every picture of a block - the design; the notation of a frame - the development. A frame is written with the design and with nothing
// below it, whichever action it is asked through; to keep a block, the door is all the panel asks - the listener of the hook says the rest
$content = \Nino\Modules\Builder::LEVEL_CONTENT;
$build = \Nino\Modules\Builder::LEVEL_BUILD;
$design = \Nino\Modules\Builder::LEVEL_DESIGN;
$develop = \Nino\Modules\Builder::LEVEL_DEVELOP;
$least = [
	'builder/list' => $content, 'builder/open' => $content, 'builder/preview' => $content, 'builder/save' => $content, 'builder/restore' => $content,
	'builder/blocks' => $build, 'builder/block' => $build, 'builder/tile' => $build, 'builder/variant' => $build, 'builder/blockuses' => $build,
	'builder/keys' => $design,
	'builder/upload' => $content, 'builder/unstage' => $content, 'builder/frametexts' => $content, 'builder/frametextssave' => $content,
	'builder/framechoices' => $design, 'builder/frametile' => $design, 'builder/pageframes' => $design, 'builder/pageframetile' => $design, 'builder/scaffold' => $design, 'builder/anchorlinks' => $design,
	'builder/framechoose' => $design, 'builder/framerestore' => $design,
	'builder/create' => $build, 'builder/copyof' => $build, 'builder/duplicate' => $build, 'builder/uses' => $build, 'builder/remove' => $build,
	'builder/frame-list' => $design, 'builder/frame-create' => $design, 'builder/frame-rename' => $design, 'builder/frame-remove' => $design, 'builder/frame-open' => $design, 'builder/frame-preview' => $design,
	'builder/frame-save' => $design, 'builder/frame-restore' => $design, 'builder/frame-blocks' => $design, 'builder/frame-block' => $design, 'builder/frame-tile' => $design, 'builder/frame-keys' => $design,
	'builder/frame-variant' => $design, 'builder/frame-offer' => $design, 'builder/frame-notation' => $develop, 'builder/frame-upload' => $design, 'builder/frame-unstage' => $design,
	'builder/keep' => $content,
	'builder/picture' => $design, 'builder/picture-show' => $design, 'builder/picture-drop' => $design,
];
$actions = array_keys( \Nino\Modules\Builder\Admin::actions() );

check( 'the rule of the least level has a row for every action of the panel and for no other: '. count( $actions ). ' actions, read from the code',
	array_diff( $actions, array_keys( $least ) ) === [] && array_diff( array_keys( $least ), $actions ) === [] );

// What each action is asked with: a request that is wrong where it is allowed - an unknown page, a tree that is none - so that it answers with its own refusal and writes nothing, and the
// right one for each name it needs - a page for the actions of a page, a frame for those of a frame
$asked = [];

foreach( $actions as $action )
	$asked[$action] = match( true ) {
		str_starts_with( $action, 'builder/frame-' ) && in_array( $action, [ 'builder/frame-list', 'builder/frame-create' ], true ) === false => [ 'template' => 'frame-header', 'tree' => 'none', 'texts' => [], 'base' => 'x', 'key' => 'nothing', 'name' => 'x', 'at' => '9', 'look' => [] ],
		in_array( $action, [ 'builder/frametexts', 'builder/frametextssave', 'builder/framechoices', 'builder/frametile', 'builder/framechoose', 'builder/framerestore' ], true ) => [ 'template' => 'frame-header', 'texts' => [], 'base' => 'x', 'key' => 'nothing' ],
		in_array( $action, [ 'builder/uses', 'builder/remove', 'builder/duplicate', 'builder/copyof' ], true ) => [ 'template' => 'page-nothing', 'key' => 'nothing' ],
		default => [ 'template' => 'page-home', 'tree' => 'none', 'texts' => [], 'base' => 'x', 'key' => 'nothing', 'name' => 'x', 'at' => '9', 'look' => [], 'uri' => '/nothing', 'side' => 'header', 'word' => 'nothing' ],
	};

$rows = [];
$before = levelsSnapshot( $site );

foreach( $accounts as $who => $perms ) {

	ninoUser( $site, $who. '@example.com', $perms );

	foreach( $actions as $action ) {

		[ $status, $body ] = levelsCall( $site, $action, $asked[$action] );
		$refused = $status === 403 && ( $body['code'] ?? '' ) === 'builder_level';

		// Without the door nothing is asked of the panel at all: the workbench answers
		if( $who === 'none' )
			$refused = in_array( $status, [ 401, 403 ], true ) === true;

		$rows[$action][$who] = $refused === ( $levelOf[$who] < $least[$action] ) ? '' : $who. ' '. $status. ' '. ( $body['code'] ?? '' );
	}
}

$wrong = [];

foreach( $rows as $action => $row )
	foreach( array_filter( $row ) as $why )
		$wrong[] = $action. ': '. $why;

check( 'each action is a 403 of the level for the account that is below its least level and is none for the account that is not - for the accounts of none, the content, the build, the design and the development: '. count( $actions ) * count( $accounts ). ' answers'. ( $wrong === [] ? '' : ' - '. implode( '; ', $wrong ) ),
	$wrong === [] );

$changed = array_keys( array_diff_assoc( levelsSnapshot( $site ), $before ) + array_diff_assoc( $before, levelsSnapshot( $site ) ) );

check( 'what is refused, and what is allowed and asked wrongly, writes nothing: the templates, the texts, the blocks, the pictures and the data of the Builder are as they were after the whole table'. ( $changed === [] ? '' : ' - '. implode( ', ', $changed ) ), $changed === [] );


// The pages are made with the right of the routes: the account of the build that holds none is refused each of the five actions that make, copy and take away a page - and the one that holds it is not
ninoUser( $site, 'build-no-routes@example.com', [ '/_admin/builder/manage', '/_admin/builder/build/*' ] );
$makers = [ 'builder/create', 'builder/copyof', 'builder/duplicate', 'builder/uses', 'builder/remove' ];
$bare = [];

foreach( $makers as $action ) {

	[ $status, $body ] = levelsCall( $site, $action, $asked[$action] );
	$bare[$action] = $status === 403 && ( $body['code'] ?? '' ) !== 'builder_level';
}

check( 'a page is made, copied and taken away with the right of the routes beside the build: without it each of the five actions is refused - 403 - and with it none is refused for the level', array_filter( $bare, static fn( bool $ok ): bool => $ok === false ) === [] && count( $bare ) === 5 );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nB. The build\n";

// A page of three blocks that were put in by the dialog - two of them with the variant they have - and one that was built by hand, between the calls of the head and the foot
ninoUser( $site, 'design@example.com', $accounts['design'] );
$routed = levelsCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Built', 'en_US' => 'Built' ], 'addresses' => [ 'de_DE' => '/built', 'en_US' => '/built-en' ], 'navs' => [], 'block' => '' ] );
$put = static function( string $key, string $form = '' ) use ( &$site ): string {
	return rtrim( \Nino\Markup::write( Library::block( $site, $key, $form )['tree'], \Nino\Components::containers( $site ) ) );
};
$page = "<!-- nino:template-name Built -->\n[template /templates/html-header]\n". $put( 'split-image-text' ). "\n". $put( 'hero-full', 'plain' ). "\n"
	. "[section-wrap id=\"own\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title text=\"Own\"]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n[template /templates/html-footer]\n";
\Nino\Filesystem::putFileContent( $site, '/templates/page-built.tpl', $page );
\Nino\Images::putSlot( $site, '/template/page-built/split/picture', [ 'label' => 'Picture', 'width' => 1200, 'height' => 900, 'filename' => null ] );
\Nino\Images::putSlot( $site, '/template/page-built/hero/background', [ 'label' => 'Background', 'width' => 1920, 'height' => 1080, 'filename' => null ] );

$marksBuilt = 'block="hero-full" variant="plain"';
check( 'the page of the build is made: it has its route, and the three blocks the build works on are in its template', ( $routed[1]['template'] ?? '' ) === 'page-built' && str_contains( levelsFile( $site, 'page-built' ), $marksBuilt ) === true );

ninoUser( $site, 'builds@example.com', $accounts['build'] );
[ $openStatus, $open ] = levelsCall( $site, 'builder/open', [ 'template' => 'page-built' ] );
$tree = $open['tree'] ?? [];
$registry = \Nino\Components::components( $site );
$pageText = static fn( array &$appData ): string => levelsFile( $appData, 'page-built' );
$original = $pageText( $site );

// What the account of each level is told of a page: the variants the one who builds chooses among, the findings of the register the one who designs reads
$told = [];

foreach( [ 'content', 'build', 'design' ] as $who ) {

	ninoUser( $site, $who. '@example.com', $accounts[$who] );
	[ , $seen ] = levelsCall( $site, 'builder/open', [ 'template' => 'page-built' ] );
	[ , $listed ] = levelsCall( $site, 'builder/list' );
	$told[$who] = [ $seen['level'] ?? 0, isset( $seen['variants'] ), isset( $seen['findings'] ), isset( $seen['links'] ), $listed['create'] ?? null, $listed['frames'] ?? null ];
}

check( 'a page is opened for each level as that level is: the content is told no variants and cannot make a page, the build is told the variants of its blocks and may make a page but is told no findings and no frames, the content and the build are told the pages for a link, and the design is told them all',
	$openStatus === 200 && $told['content'] === [ 1, false, false, true, false, [] ] && $told['build'] === [ 2, true, false, true, true, [] ] && $told['design'][0] === 3 && $told['design'][1] === true && $told['design'][2] === true && $told['design'][3] === true && $told['design'][4] === true && $told['design'][5] !== [] );

ninoUser( $site, 'builds@example.com', $accounts['build'] );
$save = static function( array $with, array $inserted = [], array $more = [] ) use ( &$site, &$open ): array {

	[ , $current ] = levelsCall( $site, 'builder/open', [ 'template' => 'page-built' ] );

	return levelsCall( $site, 'builder/save', array_replace( [ 'template' => 'page-built', 'tree' => $with, 'texts' => [], 'base' => $current['stamp'] ?? '', 'inserted' => $inserted ], $more ) );
};
$at = static fn( array $nodes, string $call ): int => (int) array_key_last( array_filter( $nodes, static fn( array $node ): bool => ( $node['n'] ?? '' ) === 'template' && ( $node['s'] ?? '' ) === $call ) );
$footAt = $at( $tree, '/templates/html-footer' );
$headAt = $at( $tree, '/templates/html-header' );
$gap = [ 't' => "\n" ];

// --- what the build does: it puts a block in with the variant it chooses, moves, copies and takes out blocks and switches a variant - each saved
$block = Library::block( $site, 'hero-full', 'image-compact' );
$put1 = $tree;
array_splice( $put1, $footAt, 0, [ levelsRoot( $site, 'hero-full', 'image-compact', 'second' ), $gap ] );
$brought = [];

foreach( Library::places( $block, 'second', 'page-built' ) as $place )
	if( $place['kind'] === 'text' )
		$brought[$place['key']] = array_map( static fn( array $words ): mixed => $words[$place['name']] ?? null, $block['texts'] );

[ $putStatus, $putBody ] = $save( $put1, [ 'second' => 'hero-full/image-compact' ], [ 'texts' => $brought ] );
$afterPut = $pageText( $site );

$marksSecond = 'id="second" block="hero-full" variant="image-compact"';
check( 'the build puts a block in with the variant it has chosen - saved: 200, the root of the block is in the template before the foot, with the marks of the block and the variant, its words are saved, and the page that was there is as it was',
	$putStatus === 200 && $brought !== [] && array_diff( array_keys( $brought ), array_keys( \Nino\Text::values( $site, '/template/page-built' ) ) ) === [] && str_contains( $afterPut, $marksSecond ) === true && strpos( $afterPut, 'id="second"' ) < strpos( $afterPut, '[template /templates/html-footer]' ) && str_starts_with( $afterPut, substr( $original, 0, strpos( $original, "[section-wrap id=\"own\"]" ) ) ) === true );

[ , $open ] = levelsCall( $site, 'builder/open', [ 'template' => 'page-built' ] );
$tree = $open['tree'];
$moved = $tree;
$splitAt = levelsAt( $tree, 'split' );
$heroAt = levelsAt( $tree, 'hero' );
[ $moved[$splitAt], $moved[$heroAt] ] = [ $tree[$heroAt], $tree[$splitAt] ];
[ $moveStatus ] = $save( $moved );
$afterMove = $pageText( $site );

check( 'the build moves a block - saved: 200, the block that stood after the other stands before it, and nothing else of the template changed',
	$moveStatus === 200 && strpos( $afterMove, 'id="hero"' ) < strpos( $afterMove, 'id="split"' ) && strlen( $afterMove ) === strlen( $afterPut ) );

[ , $open ] = levelsCall( $site, 'builder/open', [ 'template' => 'page-built' ] );
$tree = $open['tree'];
$copied = $tree;
$copyAt = levelsAt( $tree, 'split' );
array_splice( $copied, $copyAt + 1, 0, [ $gap, Tree::renamed( $tree[$copyAt], $registry, 'split', 'split-2' ) ] );
[ $copyStatus ] = $save( $copied );

check( 'the build copies a block that the page has - saved: 200, the copy has the marks of its original and an id of its own, the original is as it was', $copyStatus === 200 && substr_count( $pageText( $site ), 'block="split-image-text"' ) === 2 && str_contains( $pageText( $site ), 'id="split-2" block="split-image-text"' ) === true );

[ , $open ] = levelsCall( $site, 'builder/open', [ 'template' => 'page-built' ] );
$tree = $open['tree'];
$removed = $tree;
$ownAt = levelsAt( $tree, 'own' );
array_splice( $removed, $ownAt - 1, 2 );
[ $removeStatus ] = $save( $removed );

check( 'the build takes a block out - one that was built by hand as well - saved: 200, the block is gone and the calls of the head and the foot are there', $removeStatus === 200 && str_contains( $pageText( $site ), 'id="own"' ) === false && str_contains( $pageText( $site ), '[template /templates/html-header]' ) === true && str_contains( $pageText( $site ), '[template /templates/html-footer]' ) === true );

[ , $open ] = levelsCall( $site, 'builder/open', [ 'template' => 'page-built' ] );
$tree = $open['tree'];
$heroAt = levelsAt( $tree, 'hero' );
[ $variantStatus, $variant ] = levelsCall( $site, 'builder/variant', [ 'template' => 'page-built', 'tree' => $tree, 'at' => (string) $heroAt, 'name' => 'image-compact' ] );
$switched = $tree;
$switched[$heroAt] = $variant['node'] ?? [];
[ $switchStatus ] = $save( $switched, [ 'hero' => $variant['claim'] ?? '' ] );
$afterSwitch = $pageText( $site );

check( 'the build switches the variant of a block - asked for with the action of the variants, saved with the claim it answers: 200, the root has the marks of the new variant under the id it had, and the block is the template of that variant',
	$variantStatus === 200 && $switchStatus === 200 && str_contains( $afterSwitch, 'id="hero" block="hero-full" variant="image-compact"' ) === true && str_contains( $afterSwitch, 'variant="plain"' ) === false );

[ , $open ] = levelsCall( $site, 'builder/open', [ 'template' => 'page-built' ] );
$tree = $open['tree'];
[ $backStatus, $back ] = levelsCall( $site, 'builder/restore', [ 'template' => 'page-built', 'base' => $open['stamp'] ?? '' ] );

$marksBack = 'block="hero-full" variant="plain"';
check( 'the build takes its own last state back - 200: the page is as it was before the switch of the variant', $backStatus === 200 && str_contains( $pageText( $site ), $marksBack ) === true && str_contains( $pageText( $site ), $marksSecond ) === true );


// --- what the build does not do: nothing but what a template of the library says is taken; each try is refused with its own code and writes nothing
[ , $open ] = levelsCall( $site, 'builder/open', [ 'template' => 'page-built' ] );
$tree = $open['tree'];
$heroAt = levelsAt( $tree, 'hero' );
$splitAt = levelsAt( $tree, 'split' );
$footAt = $at( $tree, '/templates/html-footer' );
$headAt = $at( $tree, '/templates/html-header' );
$flatten = static function( array $nodes, callable $change ) use ( &$flatten ): array {

	foreach( $nodes as $at => $node ) {

		if( isset( $node['n'] ) === true )
			$node = $change( $node );

		if( is_array( $node['c'] ?? null ) === true )
			$node['c'] = $flatten( $node['c'], $change );

		$nodes[$at] = $node;
	}

	return $nodes;
};
$inside = static fn( array $nodes, int $at, callable $change ): array => array_replace( $nodes, [ $at => $flatten( [ $nodes[$at] ], $change )[0] ] );
$tries = [];

// an attribute of a block that stands, a source a call reads, a look, a new setting on the root
$tries['an attribute'] = [ $inside( $tree, $heroAt, static fn( array $node ): array => $node['n'] === 'section-wrap' ? array_replace( $node, [ 'a' => array_replace( $node['a'], [ 'ground' => 'alt' ] ) ] ) : $node ), [], 'builder_refused_built' ];
$tries['a source'] = [ $inside( $tree, $heroAt, static fn( array $node ): array => $node['n'] === 'section-title' ? array_replace( $node, [ 's' => '~other' ] ) : $node ), [], 'builder_refused_built' ];
$tries['a look'] = [ $inside( $tree, $splitAt, static fn( array $node ): array => $node['n'] === 'section-col' ? array_replace( $node, [ 'a' => array_replace( $node['a'], [ 'look' => 'card' ] ) ] ) : $node ), [], 'builder_refused_built' ];
$tries['an attribute that is new'] = [ $inside( $tree, $splitAt, static fn( array $node ): array => $node['n'] === 'section-wrap' ? array_replace( $node, [ 'a' => $node['a'] + [ 'sticky' => true ] ] ) : $node ), [], 'builder_refused_built' ];
$tries['an id'] = [ $inside( $tree, $heroAt, static fn( array $node ): array => $node['n'] === 'section-wrap' ? array_replace( $node, [ 'a' => array_replace( $node['a'], [ 'id' => 'renamed' ] ) ] ) : $node ), [], 'builder_refused_built' ];
// the tree of a block: a component taken out, another put in, the call of html
$tries['a component taken out'] = [ $inside( $tree, $heroAt, static fn( array $node ): array => $node['n'] === 'section-col' ? array_replace( $node, [ 'c' => array_values( array_filter( $node['c'], static fn( array $inner ): bool => ( $inner['n'] ?? '' ) !== 'section-subtitle' ) ) ] ) : $node ), [], 'builder_refused_built' ];
$tries['a component put in'] = [ $inside( $tree, $heroAt, static fn( array $node ): array => $node['n'] === 'section-col' ? array_replace( $node, [ 'c' => array_merge( $node['c'], [ [ 'n' => 'button', 's' => '~more', 'a' => [], 'c' => null ] ] ) ] ) : $node ), [], 'builder_refused_built' ];
$tries['the call of html'] = [ $inside( $tree, $heroAt, static fn( array $node ): array => $node['n'] === 'section-col' ? array_replace( $node, [ 'c' => array_merge( $node['c'], [ [ 'n' => 'html', 's' => '', 'a' => [], 'c' => [ [ 't' => '<b>x</b>' ] ] ] ] ) ] ) : $node ), [], 'builder_refused_free' ];
// a block that is none of the library's: made by hand, with a claim of a block whose tree it is not, with marks no template backs, marks of another block
$own = [ 'n' => 'section-wrap', 's' => '', 'a' => [ 'id' => 'mine' ], 'c' => [ [ 't' => "\n" ] ] ];
$tries['a block of its own'] = [ array_merge( array_slice( $tree, 0, $footAt ), [ $own, $gap ], array_slice( $tree, $footAt ) ), [], 'builder_refused_built' ];
$altered = levelsRoot( $site, 'hero-full', 'image-compact', 'third' );
$altered['a']['ground'] = 'alt';
$tries['a block put in that is not its template'] = [ array_merge( array_slice( $tree, 0, $footAt ), [ $altered, $gap ], array_slice( $tree, $footAt ) ), [ 'third' => 'hero-full/image-compact' ], 'builder_refused_built' ];
$tries['marks of a variant without its template'] = [ $inside( $tree, $heroAt, static fn( array $node ): array => $node['n'] === 'section-wrap' ? array_replace( $node, [ 'a' => array_replace( $node['a'], [ 'variant' => 'image-compact' ] ) ] ) : $node ), [ 'hero' => 'hero-full/image-compact' ], 'builder_refused_built' ];
$tries['marks of a block without its template'] = [ $inside( $tree, $heroAt, static fn( array $node ): array => $node['n'] === 'section-wrap' ? array_replace( $node, [ 'a' => array_replace( $node['a'], [ 'block' => 'split-image-text' ] ) ] ) : $node ), [ 'hero' => 'split-image-text/plain' ], 'builder_block' ];
$tries['marks that are no claim'] = [ $inside( $tree, $heroAt, static fn( array $node ): array => $node['n'] === 'section-wrap' ? array_replace( $node, [ 'a' => array_replace( $node['a'], [ 'variant' => 'image-compact' ] ) ] ) : $node ), [], 'builder_refused_built' ];
$tries['a block that is no block of the library'] = [ array_merge( array_slice( $tree, 0, $footAt ), [ levelsRoot( $site, 'hero-full', 'plain', 'third' ), $gap ], array_slice( $tree, $footAt ) ), [ 'third' => 'no-such-block' ], 'builder_block' ];
// the switch of a variant that is not the template of the variant, and one that is another block's
$switchedHero = levelsRoot( $site, 'hero-full', 'image-compact', 'hero' );
$switchedHero['a']['height'] = '10';
$tries['a switch that is not the template'] = [ array_replace( $tree, [ $heroAt => $switchedHero ] ), [ 'hero' => 'hero-full/image-compact' ], 'builder_refused_built' ];
$tries['a switch to the template of another block'] = [ array_replace( $tree, [ $heroAt => levelsRoot( $site, 'split-image-text', '', 'hero' ) ] ), [ 'hero' => 'split-image-text' ], 'builder_refused_built' ];
// where the head and the foot stand, and what stands beside the blocks
$tries['a block before the head'] = [ array_merge( array_slice( $tree, 0, $headAt ), [ levelsRoot( $site, 'hero-full', 'plain', 'third' ), $gap ], array_slice( $tree, $headAt ) ), [ 'third' => 'hero-full/plain' ], 'builder_refused_frame' ];
$tries['the foot taken out'] = [ array_merge( array_slice( $tree, 0, $footAt ), array_slice( $tree, $footAt + 1 ) ), [], 'builder_refused_free' ];
$tries['free markup'] = [ array_merge( array_slice( $tree, 0, $footAt ), [ [ 't' => '<p>free</p>' ], $gap ], array_slice( $tree, $footAt ) ), [], 'builder_refused_free' ];
$tries['the head moved behind a block'] = [ array_merge( array_slice( $tree, 0, $headAt ), array_slice( $tree, $headAt + 1, 3 ), [ $tree[$headAt] ], array_slice( $tree, $headAt + 4 ) ), [], 'builder_refused_frame' ];
$twice = $tree;
array_splice( $twice, $footAt, 0, [ $tree[$splitAt], $gap ] );
$tries['an id twice'] = [ $twice, [], 'builder_refused_ids' ];

$snapshot = levelsSnapshot( $site );
$told = [];

foreach( $tries as $label => [ $with, $inserted, $code ] ) {

	[ $status, $body ] = $save( levelsNormal( $with ), $inserted );
	$told[$label] = $status === 403 && ( $body['code'] ?? '' ) === $code ? '' : $status. ' '. ( $body['code'] ?? '' ). ' for '. $code;
}

$bad = array_filter( $told );

check( 'the build is refused what no template of the library says - '. count( $tries ). ' tries: an attribute, a source, a look, an id, a component taken out or put in, the call of html, a block of its own, a block that is not its template, marks no template backs, a switch that is not the template, a block before the head, the foot taken out, free markup, the head moved, an id twice - 403, each with its code'. ( $bad === [] ? '' : ' - '. json_encode( $bad ) ),
	$bad === [] );

check( 'and nothing of what is refused is written: the template, the texts and the data of the Builder are as they were before the tries', levelsSnapshot( $site ) === $snapshot );


// --- what the build is told and what it is not: the schemas of a block that is put in and the findings of the register are the design's - the answer of the block and the answer of a save have
// the variants and not these
[ , $blockBuild ] = levelsCall( $site, 'builder/block', [ 'key' => 'hero-full', 'variant' => '' ] );
ninoUser( $site, 'design@example.com', $accounts['design'] );
[ , $blockDesign ] = levelsCall( $site, 'builder/block', [ 'key' => 'hero-full', 'variant' => '' ] );
ninoUser( $site, 'builds@example.com', $accounts['build'] );
[ , $openNow ] = levelsCall( $site, 'builder/open', [ 'template' => 'page-built' ] );
[ $savedNow, $savedBody ] = levelsCall( $site, 'builder/save', [ 'template' => 'page-built', 'tree' => $openNow['tree'], 'texts' => [], 'base' => $openNow['stamp'] ?? '', 'inserted' => [] ] );

check( 'the answer of the block has the schemas of its components for the account that designs and none for the account that builds, and the answer of a save has the variants of the page for the one and no findings of the register',
	isset( $blockBuild['tree'] ) === true && isset( $blockBuild['schemas'] ) === false && isset( $blockDesign['schemas'] ) === true && $savedNow === 200 && isset( $savedBody['variants'] ) === true && isset( $savedBody['findings'] ) === false );

// --- the levels beside the build: the content builds nothing - not a block put in, copied, moved or taken out, no variant - and the design is held to the rule of its own, which takes what the build is refused
ninoUser( $site, 'content@example.com', $accounts['content'] );
[ , $open ] = levelsCall( $site, 'builder/open', [ 'template' => 'page-built' ] );
$tree = $open['tree'];
$splitAt = levelsAt( $tree, 'split' );
$heroAt = levelsAt( $tree, 'hero' );
$footAt = $at( $tree, '/templates/html-footer' );
$before = levelsSnapshot( $site );
$putIn = $tree;
array_splice( $putIn, $footAt, 0, [ levelsRoot( $site, 'hero-full', 'plain', 'third' ), $gap ] );
$copyOf = $tree;
array_splice( $copyOf, $splitAt + 1, 0, [ $gap, Tree::renamed( $tree[$splitAt], $registry, 'split', 'split-3' ) ] );
$swapped = $tree;
[ $swapped[$splitAt], $swapped[$heroAt] ] = [ $tree[$heroAt], $tree[$splitAt] ];
$gone = array_merge( array_slice( $tree, 0, $heroAt - 1 ), array_slice( $tree, $heroAt + 1 ) );
$switchTo = levelsCall( $site, 'builder/variant', [ 'template' => 'page-built', 'tree' => $tree, 'at' => (string) $heroAt, 'name' => 'image-compact' ] );
$byContent = [
	'put in'		=> $save( levelsNormal( $putIn ), [ 'third' => 'hero-full/plain' ] ),
	'copied'		=> $save( levelsNormal( $copyOf ) ),
	'moved'			=> $save( $swapped ),
	'taken out'	=> $save( levelsNormal( $gone ) ),
];
$says = array_map( static fn( array $answer ): string => $answer[0]. ' '. ( $answer[1]['code'] ?? '' ), $byContent );

check( 'the content builds nothing: a block put in, one copied, two moved and one taken out are each a 403 of the content, the action of the variants is a 403 of the level, and the page is as it was',
	$says === [ 'put in' => '403 builder_refused_block', 'copied' => '403 builder_refused_block', 'moved' => '403 builder_refused_block', 'taken out' => '403 builder_refused_block' ] && $switchTo[0] === 403 && ( $switchTo[1]['code'] ?? '' ) === 'builder_level' && levelsSnapshot( $site ) === $before );

[ $contentSave ] = $save( $tree, [], [ 'texts' => [ '/template/page-built/hero/title' => [ 'de_DE' => 'Neu' ] ] ] );

check( 'and what the content writes it still writes: the words of the blocks that stand there - 200', $contentSave === 200 && ( \Nino\Text::values( $site, '/template/page-built' )['/template/page-built/hero/title']['de_DE'] ?? '' ) === 'Neu' );

ninoUser( $site, 'design@example.com', $accounts['design'] );
[ , $open ] = levelsCall( $site, 'builder/open', [ 'template' => 'page-built' ] );
$tree = $open['tree'];
$heroAt = levelsAt( $tree, 'hero' );
$regrounded = $inside( $tree, $heroAt, static fn( array $node ): array => $node['n'] === 'section-wrap' ? array_replace( $node, [ 'a' => array_replace( $node['a'], [ 'ground' => 'alt' ] ) ] ) : $node );
[ $designStatus, $designBody ] = $save( $regrounded );

check( 'the design takes the attribute that the build is refused - 200, the ground of the block is written, the findings of the register are told - and is held to the rule of its own', $designStatus === 200 && isset( $designBody['findings'] ) === true && str_contains( $pageText( $site ), 'ground="alt"' ) === true );

// --- the way back trusts the step that a save of these versions wrote and nothing else: the last state that the design kept is not taken back by the build, and neither is one that says an
// earlier version's step - or none - in the key an earlier version used
ninoUser( $site, 'builds@example.com', $accounts['build'] );
$wrote = $pageText( $site );
$last = \Nino\Modules\Builder\Store::previous( $site, 'page-built' );
$keptBy = static function( array $changes ) use ( &$site, $last ): void {

	$file = array_diff_key( $last, [ 'step' => 1, 'level' => 1 ] ) + $changes;
	\Nino\Filesystem::putFileContent( $site, \Nino\Modules\Builder\Store::PREVIOUS. '/page-built.php', $file );
};
$tried = [];

foreach( [ 'the step of the design' => [ 'step' => \Nino\Modules\Builder::LEVEL_DESIGN ], 'the step 2 of an earlier version' => [ 'level' => 2 ], 'no step' => [], 'the step 3 of an earlier version' => [ 'level' => 3 ] ] as $label => $changes ) {

	$keptBy( $changes );
	[ , $open ] = levelsCall( $site, 'builder/open', [ 'template' => 'page-built' ] );
	[ $status, $body ] = levelsCall( $site, 'builder/restore', [ 'template' => 'page-built', 'base' => $open['stamp'] ?? '' ] );
	$tried[$label] = $status === 403 && ( $body['code'] ?? '' ) === 'builder_refused_block' && $pageText( $site ) === $wrote ? '' : $status. ' '. ( $body['code'] ?? '' );
}

check( 'the build does not take back the last state that the design kept, or one that an earlier version kept - with the step 2, the step 3 or none: 403, builder_refused_block, and the template is as it was'. ( array_filter( $tried ) === [] ? '' : ' - '. json_encode( array_filter( $tried ) ) ), array_filter( $tried ) === [] );

// --- a page with the choice of a frame and free markup between two blocks: what stands beside the blocks stays, and a block does not go across it
ninoUser( $site, 'design@example.com', $accounts['design'] );
levelsCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Mixed', 'en_US' => 'Mixed' ], 'addresses' => [ 'de_DE' => '/mixed', 'en_US' => '/mixed-en' ], 'navs' => [], 'block' => '' ] );
\Nino\Filesystem::putFileContent( $site, '/templates/page-mixed.tpl', "<!-- nino:template-name Mixed -->\n[frame /templates/frame-header]\n". $put( 'split-image-text' ). "\n<p>free</p>\n". $put( 'hero-full', 'plain' ). "\n[frame /templates/frame-footer]\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/frame-header-other.tpl', $head( 'other' ) );
ninoUser( $site, 'builds@example.com', $accounts['build'] );
[ , $open ] = levelsCall( $site, 'builder/open', [ 'template' => 'page-mixed' ] );
$tree = $open['tree'];
$splitAt = levelsAt( $tree, 'split' );
$heroAt = levelsAt( $tree, 'hero' );
$freeAt = (int) array_key_first( array_filter( $tree, static fn( array $node ): bool => isset( $node['t'] ) === true && str_contains( $node['t'], '<p>free</p>' ) ) );
$headAt = (int) array_key_first( array_filter( $tree, static fn( array $node ): bool => ( $node['n'] ?? '' ) === 'frame' ) );
$other = $tree;
$other[$headAt]['s'] = '/templates/frame-header-other';
$rewritten = $tree;
$rewritten[$freeAt]['t'] = str_replace( 'free', 'rewritten', $tree[$freeAt]['t'] );
$copied = $tree;
array_splice( $copied, $splitAt + 1, 0, [ $gap, Tree::renamed( $tree[$splitAt], $registry, 'split', 'Not-An-Id' ) ] );
$across = $tree;
[ $across[$splitAt], $across[$heroAt] ] = [ $tree[$heroAt], $tree[$splitAt] ];
$snapshot = levelsSnapshot( $site );
$mixed = [];

foreach( [ 'another head chosen' => [ $other, 'builder_refused_free' ], 'free markup rewritten' => [ $rewritten, 'builder_refused_free' ], 'a copy under an id that is none' => [ levelsNormal( $copied ), 'builder_refused_id' ], 'a block moved across the free markup' => [ $across, 'builder_refused_built' ] ] as $label => [ $with, $code ] ) {

	[ $status, $body ] = levelsCall( $site, 'builder/save', [ 'template' => 'page-mixed', 'tree' => $with, 'texts' => [], 'base' => $open['stamp'] ?? '', 'inserted' => [] ] );
	$mixed[$label] = $status === 403 && ( $body['code'] ?? '' ) === $code ? '' : $status. ' '. ( $body['code'] ?? '' ). ' for '. $code;
}

check( 'the build keeps what stands beside the blocks: another frame chosen and free markup that is written anew are a 403 of the free markup, a copy under an id that is none a 403 of the id, a block moved across the free markup a 403 of the build - and nothing is written'. ( array_filter( $mixed ) === [] ? '' : ' - '. json_encode( array_filter( $mixed ) ) ),
	array_filter( $mixed ) === [] && levelsSnapshot( $site ) === $snapshot );

ninoDone( $site );

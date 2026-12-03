<?php
declare(strict_types=1);

/**
 *	Nino features
 *	builder-links-smoke.php	Contract test for where a link goes, in every step of the Builder - over real requests of the panel:
 *
 *													A. the content and the build change where a link goes, and nothing else of it: the text of the key a link reads, and an address in the call - both
 *													   written to a page of the site or to an address, each held to the one rule for a target - and no other attribute of the call, no source, no window
 *													B. a page that is not there is no target a person writes, in every step; what stands and what a block brings may name one
 *													C. the last state: the content puts back a link text a designer changed
 *													D. the links of a frame stay the design's, also where the key of a link is the words of the button
 *													E. what stands and what a copy of a block holds may name a page that is not there or hold a fill; a text that a link also reads as a caption is the caption's
 *													F. what a block brings may name a page that is not there
 *
 *													One sandbox with the kernel's Basis; the page has a button that reads its target as a text of the page and one that holds it as an address.
 *
 *	Usage: php features/Builder/tests/builder-links-smoke.php
 *				 NINO_ROOT=../nino php features/Builder/tests/builder-links-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

/** One action of the API, as the workbench posts it: [ status, body ] */
function linksCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => \Nino\Locales::getNativeLocale( $appData ) ];

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** A tree with the button that reads the word given as its first word changed */
function linksEdit( array $nodes, string $first, callable $change ): array {

	foreach( $nodes as $at => $node ) {

		if( ( $node['n'] ?? '' ) === 'button' && ( $node['s'] ?? '' ) === $first )
			$nodes[$at] = $change( $node );
		else if( is_array( $node['c'] ?? null ) === true )
			$nodes[$at]['c'] = linksEdit( $node['c'], $first, $change );
	}

	return $nodes;
}

/** The tree with an attribute of a button set */
function linksSet( array $nodes, string $button, string $name, string $value ): array {
	return linksEdit( $nodes, $button, static function( array $node ) use ( $name, $value ): array {
		$node['a'][$name] = $value;
		return $node;
	} );
}

/** The tree with the address of every title set to a page the site has not */
function linksTitle( array $nodes ): array {

	foreach( $nodes as $at => $node ) {

		if( ( $node['n'] ?? '' ) === 'section-title' )
			$nodes[$at]['a']['href'] = 'page:/gone';
		else if( is_array( $node['c'] ?? null ) === true )
			$nodes[$at]['c'] = linksTitle( $node['c'] );
	}

	return $nodes;
}

/** A node with the address of every button in it another */
function linksRetarget( array $node, string $to ): array {

	if( ( $node['n'] ?? '' ) === 'button' )
		$node['a']['href'] = $to;
	else if( is_array( $node['c'] ?? null ) === true )
		foreach( $node['c'] as $at => $child )
			$node['c'][$at] = linksRetarget( $child, $to );

	return $node;
}

/** The words of a key in the language of the site */
function linksText( array &$appData, string $key ): string {
	return (string) ( \Nino\Text::values( $appData, dirname( $key, 2 ) )[$key]['de_DE'] ?? '' );
}

$site = ninoSandbox( 'builder-links' );
$sandbox = ninoSandboxDir( $site );
$file = $sandbox. '/private/templates/page-home.tpl';

$site['./nino/filesystem/path'] = $root;
$site['/nino/html/assets'] = [];
$site['/nino/html/navs'] = [ 'main' ];
$site['/nino/modules'] = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Navigation', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Collections', '\\Nino\\Modules\\Builder' ];
\Nino\Html::init( $site );
\Nino\Features::registerComponents( $site );
\Nino\Modules::callModules( $site, 'init' );

\Nino\Filesystem::putFileContent( $site, '/templates/html-header.tpl', "<header>head</header>\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/html-footer.tpl', "<footer>foot</footer>\n" );
$page = "[template /templates/html-header]\n"
	. "[section-wrap id=\"top\" block=\"hero-full\" ground=\"dark\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title ~title tag=\"h1\"]\n"
	. "\t\t\t[button ~button href=\"~link\"]\n"
	. "\t\t\t[button ~second href=\"page:/home\" target=\"self\" tone=\"primary\"]\n"
	. "\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n[template /templates/html-footer]\n";
\Nino\Filesystem::putFileContent( $site, '/templates/page-home.tpl', $page );
\Nino\Filesystem::putFileContent( $site, '/templates/page-contact.tpl', "[template /templates/html-header]\n[template /templates/html-footer]\n" );
$routes = [ 'GET://home' => [ 'uri' => '/home', 'body' => '[template /templates/page-home]' ], 'GET://contact' => [ 'uri' => '/contact', 'body' => '[template /templates/page-contact]' ] ];
$site['/nino/http/routes'] = $routes;
\Nino\Filesystem::putFileContent( $site, '/config.php', [ '/nino/html/navs' => [ 'main' ], '/nino/http/routes' => $routes ] );

$words = [ '/template/page-home/top/title' => 'Titel', '/template/page-home/top/button' => 'Los', '/template/page-home/top/second' => 'Zwei', '/template/page-home/top/link' => 'page:/home' ];
$put = static function() use ( &$site, $words, $page ): void {

	foreach( [ 'de_DE', 'en_US' ] as $locale )
		\Nino\Filesystem::putFileContent( $site, '/text/'. $locale. '.php', array_combine( array_map( static fn( string $key ): string => '[['. $key. ']]', array_keys( $words ) ), array_values( $words ) ) );

	\Nino\Filesystem::putFileContent( $site, '/templates/page-home.tpl', $page );
};
$put();

$key = '/template/page-home/top/link';
$accounts = [
	'content'	=> [ '/_admin/builder/manage', '/_admin/builder/content/*' ],
	'build'		=> [ '/_admin/builder/manage', '/_admin/builder/build/*' ],
	'design'	=> [ '/_admin/builder/manage', '/_admin/builder/design/*' ],
];
$refusal = [ 'content' => 'builder_refused_block', 'build' => 'builder_refused_built' ];

/** A save of the page as the account is, with the tree and the words given: [ status, code ] */
$save = static function( callable $tree, array $texts ) use ( &$site ): array {

	[ , $open ] = linksCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
	[ $status, $body ] = linksCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $tree( $open['tree'] ), 'texts' => $texts, 'base' => $open['stamp'] ?? '' ] );

	return [ $status, $body['code'] ?? '' ];
};
$same = static fn( array $tree ): array => $tree;

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nA. The content and the build change where a link goes\n";

$results = [];

foreach( [ 'content', 'build' ] as $who ) {

	ninoUser( $site, $who. '@example.com', $accounts[$who] );

	// the target is the text of the key the link reads: a page of the site, an address
	$put();
	$page1 = $save( $same, [ $key => [ 'de_DE' => 'page:/contact' ] ] );
	$results[$who]['key page'] = $page1 === [ 200, '' ] && linksText( $site, $key ) === 'page:/contact' && (string) file_get_contents( $file ) === $page;

	$put();
	$results[$who]['key address'] = $save( $same, [ $key => [ 'de_DE' => 'https://example.org/x' ] ] ) === [ 200, '' ] && linksText( $site, $key ) === 'https://example.org/x';

	// the target is the address the call holds: the file holds the new address and nothing else is different
	$put();
	$results[$who]['literal'] = $save( static fn( array $tree ): array => linksSet( $tree, '~second', 'href', 'page:/contact' ), [] ) === [ 200, '' ]
		&& (string) file_get_contents( $file ) === str_replace( '~second href="page:/home"', '~second href="page:/contact"', $page );

	$put();
	$results[$who]['literal address'] = $save( static fn( array $tree ): array => linksSet( $tree, '~second', 'href', '/contact#form' ), [] ) === [ 200, '' ]
		&& (string) file_get_contents( $file ) === str_replace( '~second href="page:/home"', '~second href="/contact#form"', $page );

	// the target and another attribute of the call - the look of the button - in one save: the page may not be changed like that
	$put();
	$both = $save( static fn( array $tree ): array => linksSet( linksSet( $tree, '~second', 'href', 'page:/contact' ), '~second', 'tone', 'quiet' ), [] );
	$results[$who]['both'] = $both === [ 403, $refusal[$who] ] && (string) file_get_contents( $file ) === $page;

	// the window a link opens in is no part of where it goes: the call has one, and it is another
	$put();
	$window = $save( static fn( array $tree ): array => linksSet( $tree, '~second', 'target', 'blank' ), [] );
	$results[$who]['window'] = $window === [ 403, $refusal[$who] ] && (string) file_get_contents( $file ) === $page;

	// a call that reads its target from a text of the page and then holds an address, or the other way round, changes the source: the design's
	$put();
	$toKey = $save( static fn( array $tree ): array => linksSet( $tree, '~second', 'href', '~link' ), [] );
	$put();
	$toLiteral = $save( static fn( array $tree ): array => linksSet( $tree, '~button', 'href', 'page:/contact' ), [] );
	$results[$who]['source'] = $toKey === [ 403, $refusal[$who] ] && $toLiteral === [ 403, $refusal[$who] ] && (string) file_get_contents( $file ) === $page;

	// the address is held to the size of a text
	$put();
	$long = $save( static fn( array $tree ): array => linksSet( $tree, '~second', 'href', 'https://example.org/'. str_repeat( 'a', \Nino\Modules\Builder\Store::MAX_LENGTH ) ), [] );
	$results[$who]['long'] = $long === [ 400, 'builder_text' ] && (string) file_get_contents( $file ) === $page;

	// a page the step may not change is refused as such, whatever the size of the address in it
	$put();
	$longBoth = $save( static fn( array $tree ): array => linksSet( linksSet( $tree, '~second', 'href', 'https://example.org/'. str_repeat( 'a', \Nino\Modules\Builder\Store::MAX_LENGTH ) ), '~second', 'tone', 'quiet' ), [] );
	$results[$who]['long both'] = $longBoth === [ 403, $refusal[$who] ] && (string) file_get_contents( $file ) === $page;

	// the refusal of a fixed text that holds the start of a fill comes before the size of an address as well
	$texted = str_replace( '[button ~button href="~link"]', '[button text="Hallo" href="page:/home"]', $page );
	\Nino\Filesystem::putFileContent( $site, '/templates/page-home.tpl', $texted );
	$longFill = $save( static fn( array $tree ): array => linksEdit( linksSet( $tree, '~second', 'href', 'https://example.org/'. str_repeat( 'a', \Nino\Modules\Builder\Store::MAX_LENGTH ) ), '', static function( array $node ): array {
		$node['a']['text'] = '[[/_nino/webpage/contact/uri]]';
		return $node;
	} ), [] );
	$results[$who]['long fill'] = $longFill === [ 403, 'builder_refused_value' ] && (string) file_get_contents( $file ) === $texted;

	// the start of a fill is no address: it is no change of where a link goes
	$put();
	$fill = $save( static fn( array $tree ): array => linksSet( $tree, '~second', 'href', '[[/_nino/webpage/contact/uri]]' ), [] );
	$results[$who]['fill'] = $fill === [ 403, $refusal[$who] ] && (string) file_get_contents( $file ) === $page;

	// a target that runs a script or leaves the site without saying so is none - as the text of the key and as the address
	$put();
	$scripts = [
		$save( $same, [ $key => [ 'de_DE' => 'javascript:alert(1)' ] ] ),
		$save( $same, [ $key => [ 'de_DE' => 'java&#115;cript:alert(1)' ] ] ),
		$save( $same, [ $key => [ 'de_DE' => '//example.org' ] ] ),
		$save( static fn( array $tree ): array => linksSet( $tree, '~second', 'href', 'javascript:alert(1)' ), [] ),
		$save( static fn( array $tree ): array => linksSet( $tree, '~second', 'href', 'data:text/html,x' ), [] ),
	];
	$results[$who]['script'] = array_unique( $scripts, SORT_REGULAR ) === [ [ 403, 'builder_refused_link' ] ] && (string) file_get_contents( $file ) === $page && linksText( $site, $key ) === 'page:/home';

	// a page that is not there is none
	$missing = [
		$save( $same, [ $key => [ 'de_DE' => 'page:/nothing' ] ] ),
		$save( static fn( array $tree ): array => linksSet( $tree, '~second', 'href', 'page:/nothing' ), [] ),
	];
	$results[$who]['missing'] = array_unique( $missing, SORT_REGULAR ) === [ [ 403, 'builder_refused_link' ] ] && (string) file_get_contents( $file ) === $page && linksText( $site, $key ) === 'page:/home';

	// a text of another key than the page's own is no link's target
	$put();
	$results[$who]['foreign'] = $save( $same, [ '/template/page-contact/top/link' => [ 'de_DE' => 'page:/home' ] ] )[0] === 403;
}

foreach( [ 'content', 'build' ] as $who ) {

	$what = $results[$who];

	check( "the {$who} step changes where a link goes: the text of the key the link reads is a page of the site or an address - 200 and the words hold it - and so is the address a call holds - 200 and the template has that line changed and no other",
		$what['key page'] === true && $what['key address'] === true && $what['literal'] === true && $what['literal address'] === true );
	check( "the {$who} step changes where a link goes and nothing else of it: the target together with another attribute, the window of the link, and a target that is read from the other place (a text for an address, an address for a text) are each 403 of the step, and nothing is written",
		$what['both'] === true && $what['window'] === true && $what['source'] === true );
	check( "the {$who} step is held to the one rule for a target: an address that runs a script (also written as entities), one that leaves the site without saying so, and a page that the site has not - as the text of a key and as an address - are 403 builder_refused_link, and nothing is written; a text of another page is 403",
		$what['script'] === true && $what['missing'] === true && $what['foreign'] === true );
	check( "the {$who} step holds an address that it writes to the size of a text - 400 builder_text, as the text of a key is - and the start of a fill is 403 of the step, and nothing is written",
		$what['long'] === true && $what['fill'] === true );
	check( "the {$who} step refuses a page it may not change before it looks at the size of an address: a target over the size of a text together with another attribute is 403 of the step, and nothing is written",
		$what['long both'] === true );
	check( "the {$who} step refuses the start of a fill in a fixed text before it looks at the size of an address: 403 builder_refused_value, and nothing is written",
		$what['long fill'] === true );
}

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nB. A page that is not there\n";

$put();
ninoUser( $site, 'design@example.com', $accounts['design'] );

// a person who designs is held to the same rule for the text of a key: a page that is not there is none
$design = [
	$save( $same, [ $key => [ 'de_DE' => 'page:/nothing' ] ] ),
	$save( static fn( array $tree ): array => linksSet( $tree, '~second', 'href', 'page:/nothing' ), [] ),
	$save( $same, [ $key => [ 'de_DE' => 'page:/contact' ] ] ),
];

check( 'a person who designs is held to it as well: a page that is not there is 403 builder_refused_link as the text of a key and as an address, and a page of the site is taken',
	$design === [ [ 403, 'builder_refused_link' ], [ 403, 'builder_refused_link' ], [ 200, '' ] ] && linksText( $site, $key ) === 'page:/contact' );

// what stands is kept: a target that names a page that has been taken away stays as it is, and the words of another key are saved beside it
$put();
\Nino\Text::put( $site, [ $key => [ 'de_DE' => 'page:/gone', 'en_US' => 'page:/gone' ] ] );
$kept = [];

foreach( [ 'content', 'build', 'design' ] as $who ) {

	ninoUser( $site, $who. '-kept@example.com', $accounts[$who] );
	$kept[$who] = $save( $same, [ '/template/page-home/top/title' => [ 'de_DE' => 'Titel '. $who ], $key => [ 'de_DE' => 'page:/gone' ] ] );
}

check( 'what stands is kept in every step: the target of a link that names a page the site has not any more is sent back as it is with the words of the title and is taken - 200 - and the title is written',
	array_values( array_unique( $kept, SORT_REGULAR ) ) === [ [ 200, '' ] ] && linksText( $site, $key ) === 'page:/gone' && linksText( $site, '/template/page-home/top/title' ) === 'Titel design' );

// what stands is kept where the call holds the address: the words of the title are saved beside it
$stale = str_replace( '~second href="page:/home"', '~second href="page:/gone"', $page );
$standing = [];

foreach( [ 'content', 'build', 'design' ] as $who ) {

	$put();
	\Nino\Filesystem::putFileContent( $site, '/templates/page-home.tpl', $stale );
	ninoUser( $site, $who. '-stands@example.com', $accounts[$who] );
	$standing[$who] = $save( $same, [ '/template/page-home/top/title' => [ 'de_DE' => 'Titel '. $who ] ] ) === [ 200, '' ] && linksText( $site, '/template/page-home/top/title' ) === 'Titel '. $who && (string) file_get_contents( $file ) === $stale;
}

check( 'what stands is kept in every step where the call holds the address: a page whose button goes to a page the site has not any more takes the words of the title - 200 - and the template is as it was',
	$standing === [ 'content' => true, 'build' => true, 'design' => true ] );

// a target a person types names a page that exists: the design refuses page:/gone where the page holds no such target
$put();
ninoUser( $site, 'design-types@example.com', $accounts['design'] );
$typed = $save( static fn( array $tree ): array => linksSet( $tree, '~second', 'href', 'page:/gone' ), [] );

check( 'a person who designs types a target that names a page the site has not, and the page holds no such target: 403 builder_refused_link, and nothing is written',
	$typed === [ 403, 'builder_refused_link' ] && (string) file_get_contents( $file ) === $page );

// a block whose call holds the address of a page the site has not: put in by the build and by the design, and by the design with the address changed
@mkdir( $sandbox. '/private/blocks/stale/text', 0755, true );
file_put_contents( $sandbox. '/private/blocks/stale/block.tpl', "[section-wrap id=\"stale\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[button ~go href=\"page:/gone\"]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n" );
file_put_contents( $sandbox. '/private/blocks/stale/block.json', json_encode( [ 'name' => [ 'en_US' => 'Stale', 'de_DE' => 'Alt' ], 'description' => [ 'en_US' => 'Stale', 'de_DE' => 'Alt' ], 'category' => 'content', 'rank' => 900 ] ). "\n" );
file_put_contents( $sandbox. '/private/blocks/stale/text/de_DE.json', "{\"go\":\"Los\"}\n" );
file_put_contents( $sandbox. '/private/blocks/stale/text/en_US.json', "{\"go\":\"Go\"}\n" );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );

$putIn = static function( string $who, ?string $to, ?callable $also = null, array $claims = [ 'stale' => 'stale' ] ) use ( &$site, $accounts, $put ): array {

	$put();
	ninoUser( $site, $who. '-puts@example.com', $accounts[$who] );
	[ , $open ] = linksCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
	[ , $block ] = linksCall( $site, 'builder/block', [ 'key' => 'stale' ] );
	$tree = $open['tree'];
	$last = (int) array_key_last( array_filter( $tree, static fn( array $node ): bool => ( $node['n'] ?? '' ) === 'template' ) );
	array_splice( $tree, $last, 0, [ $to === null ? $block['tree'][0] ?? [] : linksRetarget( $block['tree'][0] ?? [], $to ), [ 't' => "\n" ] ] );

	if( $also !== null )
		$tree = $also( $tree );

	[ $status, $body ] = linksCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $tree, 'texts' => [ '/template/page-home/stale/go' => [ 'de_DE' => 'Los' ] ], 'inserted' => $claims, 'base' => $open['stamp'] ?? '' ] );

	return [ $status, $body['code'] ?? '' ];
};

// a block that is claimed lets a target through only inside the block that came of the claim: a claim with no block in the tree, and a block put in whose own button goes to a page, free no target
// that a person types elsewhere
$put();
ninoUser( $site, 'design-claims@example.com', $accounts['design'] );
$typeGone = static fn( array $tree ): array => linksSet( $tree, '~second', 'href', 'page:/gone' );
[ , $open ] = linksCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
[ $ghostStatus, $ghostBody ] = linksCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $typeGone( $open['tree'] ), 'texts' => [], 'inserted' => [ 'ghost' => 'stale' ], 'base' => $open['stamp'] ?? '' ] );
$elsewhere = $putIn( 'design', 'page:/home', $typeGone );

check( 'a person who designs claims a block that is not in the tree, or puts one in whose button goes to a page of the site, and types the target of that block into another button: 403 builder_refused_link, and nothing is written',
	[ $ghostStatus, $ghostBody['code'] ?? '' ] === [ 403, 'builder_refused_link' ] && $elsewhere === [ 403, 'builder_refused_link' ] && (string) file_get_contents( $file ) === $page );

// a claim frees the targets of the calls its template has inside the root that came of it, and no other: a person who gives a nested element, or the old root of the page, the id of a claim
// does not free the target of a button that stands there. A block put in as it is frees the target of its own button once, and a second one typed beside it is held
$claimed = static function( callable $edit, array $claims ) use ( &$site, $put ): array {

	$put();
	[ , $open ] = linksCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
	[ $status, $body ] = linksCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $edit( $open['tree'] ), 'texts' => [], 'inserted' => $claims, 'base' => $open['stamp'] ?? '' ] );

	return [ $status, $body['code'] ?? '' ];
};
$mark = static function( array $nodes, string $call, string $name, string $value ) use ( &$mark ): array {

	foreach( $nodes as $at => $node ) {

		if( ( $node['n'] ?? '' ) === $call )
			$nodes[$at]['a'][$name] = $value;
		else if( is_array( $node['c'] ?? null ) === true )
			$nodes[$at]['c'] = $mark( $node['c'], $call, $name, $value );
	}

	return $nodes;
};
$nested = $claimed( static fn( array $tree ): array => linksSet( $mark( $tree, 'section-col', 'id', 'ghost' ), '~second', 'href', 'page:/gone' ), [ 'ghost' => 'stale' ] );
$remarked = $claimed( static fn( array $tree ): array => linksSet( $mark( $tree, 'section-wrap', 'block', 'stale' ), '~second', 'href', 'page:/gone' ), [ 'top' => 'stale' ] );
$twice = $putIn( 'design', null, $typeGone );

check( 'a claim frees the targets of its own template only: a nested element of the page that is given the id of a claim frees no target of the button that stands in it - 403 builder_refused_link, and nothing is written',
	$nested === [ 403, 'builder_refused_link' ] && (string) file_get_contents( $file ) === $page );
check( 'a claim frees the targets of its own template only: the old root of the page marked as the block of a claim frees no target of the button that stands in it - 403 builder_refused_link, and nothing is written',
	$remarked === [ 403, 'builder_refused_link' ] && (string) file_get_contents( $file ) === $page );
check( 'a claim frees the targets of its own template only: a block put in as it is frees the target of its own button, and the same target typed in another button beside it is 403 builder_refused_link',
	$twice === [ 403, 'builder_refused_link' ] && (string) file_get_contents( $file ) === $page );

// the same in a frame: the root of the frame given another block under its old id is how a block comes in there, and the button that stood in it keeps no right to a target a person types
@mkdir( $sandbox. '/private/blocks/kopf/text', 0755, true );
file_put_contents( $sandbox. '/private/blocks/kopf/block.tpl', "[header-wrap id=\"kopf\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[button ~go href=\"page:/gone\"]\n\t\t[/section-col]\n\t[/section-row]\n[/header-wrap]\n" );
file_put_contents( $sandbox. '/private/blocks/kopf/block.json', json_encode( [ 'name' => [ 'en_US' => 'Head', 'de_DE' => 'Kopf' ], 'description' => [ 'en_US' => 'Head', 'de_DE' => 'Kopf' ], 'category' => 'header', 'rank' => 901 ] ). "\n" );
file_put_contents( $sandbox. '/private/blocks/kopf/text/de_DE.json', "{\"go\":\"Los\"}\n" );
file_put_contents( $sandbox. '/private/blocks/kopf/text/en_US.json', "{\"go\":\"Go\"}\n" );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
$put();
\Nino\Filesystem::putFileContent( $site, '/templates/frame-header.tpl', "[header-wrap id=\"hd\"]\n\t[button ~hb href=\"page:/home\"]\n[/header-wrap]\n" );
\Nino\Text::put( $site, [ '/template/frame-header/hd/hb' => [ 'de_DE' => 'Los' ] ] );
ninoUser( $site, 'design-frame@example.com', $accounts['design'] );
$headFile = $sandbox. '/private/templates/frame-header.tpl';
$headBefore = (string) file_get_contents( $headFile );
[ , $opened ] = linksCall( $site, 'builder/frame-open', [ 'template' => 'frame-header' ] );
[ $headStatus, $headBody ] = linksCall( $site, 'builder/frame-save', [ 'template' => 'frame-header', 'tree' => linksSet( $mark( $opened['tree'] ?? [], 'header-wrap', 'block', 'kopf' ), '~hb', 'href', 'page:/gone' ), 'texts' => [], 'inserted' => [ 'hd' => 'kopf' ], 'base' => $opened['stamp'] ?? '' ] );

check( 'a frame whose old root is marked as a block of the project and whose old button is given a target of that block: 403 builder_refused_link, and the frame is as it was',
	$opened !== [] && [ $headStatus, $headBody['code'] ?? '' ] === [ 403, 'builder_refused_link' ] && (string) file_get_contents( $headFile ) === $headBefore );
$put();

// what a person typed is held to the call and the attribute of what stands: the page holds the target in a button, and it is typed into the href of a title
\Nino\Filesystem::putFileContent( $site, '/templates/page-home.tpl', $stale );
$title = $save( 'linksTitle', [] );

check( 'what stands frees a target for the same attribute of the same call only: the target of a button that goes to a page the site has not, typed into the href of a title, is 403 builder_refused_link',
	$title === [ 403, 'builder_refused_link' ] );

// what the rule allows, not what it is meant to: the design takes a typed target that equals one the page already holds at the same call and the same attribute - the steps below refuse the
// same edit. Measured with page:/gone typed into the button that reads a key where the other button holds page:/gone
\Nino\Filesystem::putFileContent( $site, '/templates/page-home.tpl', $stale );
$equal = $save( static fn( array $tree ): array => linksSet( $tree, '~button', 'href', 'page:/gone' ), [] );

check( 'the design takes a typed target that equals a stale one the page holds at the same call and the same attribute - 200',
	$equal === [ 200, '' ] && str_contains( (string) file_get_contents( $file ), '~button href="page:/gone"' ) );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nC. The last state\n";

$put();
ninoUser( $site, 'designs@example.com', $accounts['design'] );
[ $designed ] = $save( $same, [ $key => [ 'de_DE' => 'page:/contact' ] ] );
ninoUser( $site, 'content-back@example.com', $accounts['content'] );
[ , $open ] = linksCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
[ $back, $restored ] = linksCall( $site, 'builder/restore', [ 'template' => 'page-home', 'base' => $open['stamp'] ?? '' ] );

check( 'the content step puts back the last state of a page, and with it the target of a link that a designer changed - 200 and the words are the ones before the change',
	$designed === 200 && $back === 200 && ( $restored['restored'] ?? false ) === true && linksText( $site, $key ) === 'page:/home' );

// a last state that an earlier version kept - no step - brings back the address of a page the site has not got: the design puts it back as the content and the build do; one that
// brings back the start of a fill is refused by the design's rule of its own
$stale = str_replace( '~second href="page:/home"', '~second href="page:/gone"', $page );
$lastBack = [];

foreach( [ 'stale' => $stale, 'fill' => str_replace( '~second href="page:/home"', '~second href="[[/_nino/webpage/contact/uri]]"', $page ), 'script' => str_replace( '~second href="page:/home"', '~second href="javascript:alert(1)"', $page ) ] as $label => $source )
	foreach( [ 'content', 'build', 'design' ] as $who ) {

		$put();
		$kept = \Nino\Modules\Builder\Store::state( $site, 'page-home' );
		\Nino\Filesystem::putFileContent( $site, \Nino\Modules\Builder\Store::PREVIOUS. '/page-home.php', [ 'saved' => 1, 'source' => $source ] + $kept );
		ninoUser( $site, $who. '-'. $label. '-back@example.com', $accounts[$who] );
		[ , $open ] = linksCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
		[ $status, $body ] = linksCall( $site, 'builder/restore', [ 'template' => 'page-home', 'base' => $open['stamp'] ?? '' ] );
		$lastBack[$label][$who] = $status. ' '. ( $body['code'] ?? '' ). ( (string) file_get_contents( $file ) === ( $status === 200 ? $source : $page ) ? '' : ' file' );
	}

$lastWant = [ 'stale' => [ 'content' => '200 ', 'build' => '200 ', 'design' => '200 ' ], 'fill' => [ 'content' => '403 builder_refused_block', 'build' => '403 builder_refused_block', 'design' => '403 builder_refused_value' ], 'script' => [ 'content' => '403 builder_refused_link', 'build' => '403 builder_refused_link', 'design' => '403 builder_refused_link' ] ];

check( 'the last state of an earlier version brings back the address of a page the site has not got, and every step puts it back - 200 and the template holds it; one that brings back the start of a fill or an address that runs a script is 403 of every step (the fill is builder_refused_value on the design), and the page is as it was'. ( $lastBack === $lastWant ? '' : ' - '. json_encode( $lastBack ) ),
	$lastBack === $lastWant );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nD. The links of a frame\n";

$put();
\Nino\Filesystem::putFileContent( $site, '/templates/frame-header.tpl', "[header-wrap id=\"header\"]\n\t[button ~go href=\"~link\"]\n[/header-wrap]\n" );
\Nino\Text::put( $site, [ '/template/frame-header/header/go' => [ 'de_DE' => 'Los' ], '/template/frame-header/header/link' => [ 'de_DE' => 'page:/home' ] ] );
ninoUser( $site, 'frames@example.com', $accounts['content'] );
$frame = \Nino\Modules\Builder\Store::state( $site, 'frame-header' );
$before = (string) file_get_contents( $sandbox. '/private/templates/frame-header.tpl' );
[ $frameStatus, $frameBody ] = linksCall( $site, 'builder/frametextssave', [ 'template' => 'frame-header', 'texts' => [ '/template/frame-header/header/link' => [ 'de_DE' => 'page:/contact' ] ], 'base' => $frame === null ? '' : \Nino\Modules\Builder\Store::stamp( $frame ) ] );
[ $listStatus, $listed ] = linksCall( $site, 'builder/frametexts', [ 'template' => 'frame-header' ] );

check( 'the texts of a frame do not offer the text a link of the frame reads, and the content step does not write it there: 403 builder_refused_source, and the target of the link is as it was',
	$frame !== null && $frameStatus === 403 && ( $frameBody['code'] ?? '' ) === 'builder_refused_source' && $listStatus === 200 && array_column( (array) ( $listed['texts'] ?? [] ), 'key' ) === [ '/template/frame-header/header/go' ]
	&& linksText( $site, '/template/frame-header/header/link' ) === 'page:/home' && (string) file_get_contents( $sandbox. '/private/templates/frame-header.tpl' ) === $before );

// a frame whose button reads one key as its words and as its target: the key is the link's, and the content step does not write it, as the design's only
\Nino\Filesystem::putFileContent( $site, '/templates/frame-header.tpl', "[header-wrap id=\"header\"]\n\t[button ~link href=\"~link\"]\n[/header-wrap]\n" );
\Nino\Text::put( $site, [ '/template/frame-header/header/link' => [ 'de_DE' => 'page:/home' ] ] );
$frame = \Nino\Modules\Builder\Store::state( $site, 'frame-header' );
$both = [];

foreach( [ 'page:/contact', 'https://evil.example/' ] as $word )
	$both[] = linksCall( $site, 'builder/frametextssave', [ 'template' => 'frame-header', 'texts' => [ '/template/frame-header/header/link' => [ 'de_DE' => $word ] ], 'base' => \Nino\Modules\Builder\Store::stamp( $frame ) ] );
[ , $listedBoth ] = linksCall( $site, 'builder/frametexts', [ 'template' => 'frame-header' ] );

check( 'a frame key that a link of the frame reads too - the words and the target of one button - is not offered to the content step and not written by it: 403 builder_refused_source for a page and for an address, and the key is as it was',
	$frame !== null && array_column( $both, 0 ) === [ 403, 403 ] && ( $both[0][1]['code'] ?? '' ) === 'builder_refused_source' && ( $both[1][1]['code'] ?? '' ) === 'builder_refused_source'
	&& ( $listedBoth['texts'] ?? null ) === [] && linksText( $site, '/template/frame-header/header/link' ) === 'page:/home' );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nE. What stands is copied and kept; a text that a link also reads\n";

$registry = \Nino\Components::components( $site );
$two = static fn( string $button ): string => "[template /templates/html-header]\n[section-wrap id=\"two\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t". $button. "\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n[template /templates/html-footer]\n";

/** The page of the block two with the button given and the words, and a save that copies the block with the words of the original under the new keys, or with the button changed */
$copy = static function( string $button, array $words, ?callable $change, string $who = 'build' ) use ( &$site, $two, $registry, $accounts ): array {

	foreach( [ 'de_DE', 'en_US' ] as $locale )
		\Nino\Filesystem::putFileContent( $site, '/text/'. $locale. '.php', [ '[[/template/page-home/two/tb]]' => 'TB' ] );

	\Nino\Filesystem::putFileContent( $site, '/templates/page-home.tpl', $two( $button ) );
	\Nino\Text::put( $site, [ '/template/page-home/two/tb' => [ 'de_DE' => 'TB' ] ] + array_map( static fn( string $word ): array => [ 'de_DE' => $word ], $words ) );
	ninoUser( $site, $who. '-copies@example.com', $accounts[$who] );
	[ , $open ] = linksCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
	$tree = $open['tree'];
	$at = 0;

	foreach( $tree as $i => $node )
		if( ( $node['a']['id'] ?? '' ) === 'two' )
			$at = $i;

	$new = \Nino\Modules\Builder\Tree::renamed( $tree[$at], $registry, 'two', 'two-2' );
	$new = $change === null ? $new : $change( $new );
	array_splice( $tree, $at + 1, 0, [ [ 't' => "\n" ], $new ] );
	$texts = [ '/template/page-home/two-2/tb' => [ 'de_DE' => 'TB' ] ];

	foreach( $words as $key => $word )
		$texts[str_replace( '/two/', '/two-2/', $key )] = [ 'de_DE' => $word ];

	[ $status, $body ] = linksCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $tree, 'texts' => $texts, 'base' => $open['stamp'] ?? '' ] );

	return [ $status, $body['code'] ?? '' ];
};
$gone = $copy( '[button ~tb href="page:/gone"]', [], null );
$fill = $copy( '[button ~tb href="[[/_nino/webpage/contact/uri]]"]', [], null );
$keyed = $copy( '[button ~tb href="~tl"]', [ '/template/page-home/two/tl' => 'page:/gone' ], null );
$changed = $copy( '[button ~tb href="page:/gone"]', [], static fn( array $node ): array => linksRetarget( $node, 'page:/nothing' ) );
$changedFill = $copy( '[button ~tb href="page:/gone"]', [], static fn( array $node ): array => linksRetarget( $node, '[[/_nino/webpage/contact/uri]]' ) );

check( 'the build copies a block whose literal target names a page the site has not any more, or holds a fill - 200 as it is without the step - and a copy whose target is another is 403 builder_refused_built',
	$gone === [ 200, '' ] && $fill === [ 200, '' ] && $changed === [ 403, 'builder_refused_built' ] && $changedFill === [ 403, 'builder_refused_built' ] );
check( 'the build copies a block whose link reads a text that names a page the site has not - the words of the original under the keys of the copy - 200',
	$keyed === [ 200, '' ] );

$designedGone = $copy( '[button ~tb href="page:/gone"]', [], null, 'design' );
$designedNothing = $copy( '[button ~tb href="page:/gone"]', [], static fn( array $node ): array => linksRetarget( $node, 'page:/nothing' ), 'design' );
$designedContact = $copy( '[button ~tb href="page:/gone"]', [], static fn( array $node ): array => linksRetarget( $node, 'page:/contact' ), 'design' );

check( 'the design copies a block whose literal target names a page the site has not any more - 200 -, and a copy whose target a person changes goes to a page that is there: 403 builder_refused_link for one that is not, 200 for one that is',
	$designedGone === [ 200, '' ] && $designedNothing === [ 403, 'builder_refused_link' ] && $designedContact === [ 200, '' ] );

// a text that a link of the page reads and a picture shows as its caption is the caption's: the content step does not write it
$caption = "[template /templates/html-header]\n[section-wrap id=\"top\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[image ~pic caption=\"~cap\" alt=\"~alt\"]\n\t\t\t[button ~b href=\"~cap\"]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n[template /templates/html-footer]\n";
\Nino\Filesystem::putFileContent( $site, '/templates/page-home.tpl', $caption );
\Nino\Text::put( $site, [ '/template/page-home/top/cap' => [ 'de_DE' => 'Unterschrift' ], '/template/page-home/top/alt' => [ 'de_DE' => 'Alt' ], '/template/page-home/top/b' => [ 'de_DE' => 'B' ] ] );
ninoUser( $site, 'captions@example.com', $accounts['content'] );
$read = $save( $same, [ '/template/page-home/top/cap' => [ 'de_DE' => 'Eine neue Unterschrift' ] ] );
$alt = $save( $same, [ '/template/page-home/top/alt' => [ 'de_DE' => 'Ein neuer Alt' ] ] );

check( 'a text that a link also reads as the caption of a picture is not a link target for the content step: 403 builder_key, and the caption is as it was - the alt of the picture is written',
	$read === [ 403, 'builder_key' ] && linksText( $site, '/template/page-home/top/cap' ) === 'Unterschrift' && $alt === [ 200, '' ] && linksText( $site, '/template/page-home/top/alt' ) === 'Ein neuer Alt' );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nF. What a block brings\n";

check( 'what a block brings is kept where its call holds the address: the build and the design put in a block whose button goes to a page the site has not - 200 -, and the design with the address changed to such a page is 403 builder_refused_link',
	$putIn( 'build', null ) === [ 200, '' ] && $putIn( 'design', null ) === [ 200, '' ] && $putIn( 'design', 'page:/nothing' ) === [ 403, 'builder_refused_link' ] );

// the block of the library puts a link to a page in the site that has no such page yet
$put();
$site['/nino/http/routes'] = [ 'GET://home' => $routes['GET://home'] ];
\Nino\Filesystem::putFileContent( $site, '/config.php', [ '/nino/html/navs' => [ 'main' ], '/nino/http/routes' => $site['/nino/http/routes'] ] );
ninoUser( $site, 'builds-block@example.com', $accounts['build'] );
[ , $open ] = linksCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
[ $blockStatus, $block ] = linksCall( $site, 'builder/block', [ 'key' => 'hero-full' ] );
$tree = $open['tree'];
$last = (int) array_key_last( array_filter( $tree, static fn( array $node ): bool => ( $node['n'] ?? '' ) === 'template' ) );
array_splice( $tree, $last, 0, [ $block['tree'][0] ?? [], [ 't' => "\n" ] ] );
$brought = [];

foreach( (array) ( $block['slots'] ?? [] ) as $slot )
	if( in_array( $slot['kind'], [ 'text', 'link' ], true ) === true )
		foreach( (array) ( $block['texts'] ?? [] ) as $locale => $held )
			$brought['/template/page-home/'. ( $slot['scope'] === '' ? $block['id'] : $block['id']. '-'. $slot['scope'] ). '/'. $slot['word']][$locale] = $held[$slot['name']] ?? '';

[ $blockSaved ] = linksCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $tree, 'texts' => $brought, 'inserted' => [ $block['id'] => 'hero-full' ], 'base' => $open['stamp'] ?? '' ] );
$gone = array_filter( $brought, static fn( array $held, string $at ): bool => str_contains( implode( ' ', $held ), 'page:/' ), ARRAY_FILTER_USE_BOTH );

check( 'what a block brings is kept: the build puts in a block whose link goes to a page that the site has not - 200 - and the words of the link are written as the block has them',
	$blockStatus === 200 && $gone !== [] && $blockSaved === 200 && array_filter( array_keys( $gone ), static fn( string $at ): bool => linksText( $site, $at ) !== '' ) !== [] );

$site['/nino/http/routes'] = $routes;
\Nino\Filesystem::putFileContent( $site, '/config.php', [ '/nino/html/navs' => [ 'main' ], '/nino/http/routes' => $routes ] );

ninoDone( $site );

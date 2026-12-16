<?php
declare(strict_types=1);

/**
 *	Nino features
 *	loops-smoke.php	Where a loop may stand. Three rules over the whole catalogue: (a) every container that holds its own children as nodes and
 *									is no loop itself - a place only they name - offers 'loop' too, so that a loop can fill it; (b) every component that is
 *									a loop (through) lets itself in where a loop is offered, or says why it does not; (c) a slider, tabs and an accordion
 *									that are filled from a loop over the example type draw one child for each round, with what each needs of its own:
 *									a distinct id, a label, one shared name and the first one open. The drawn cases of posts and events in a container close
 *									the rules: both stand where a loop is offered, and draw one child per post and per date.
 *
 *									Reads features/ only, against the kernel NINO_ROOT names (default: ../nino).
 *
 *	Usage: php tests/loops-smoke.php
 *	       NINO_ROOT=/path/to/nino php tests/loops-smoke.php
 */

$repo = dirname( __DIR__ );
$root = getenv( 'NINO_ROOT' ) ?: dirname( $repo ). '/nino';
$root = realpath( $root ) ?: $root;

if( is_file( $root. '/tests/harness.php' ) === false ) {
	fwrite( STDERR, 'No Nino checkout with tests/harness.php at '. $root. ' - clone https://github.com/dapeio/nino beside this repository or set NINO_ROOT'. "\n" );
	exit( 2 );
}

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $repo. '/features' );
require $root. '/tests/harness.php';

/*	The containers of rule (a) that offer no loop, and why. A name on this list that is no container of that kind, or that offers a loop, fails the
	test, so the list cannot outlive what it was for	*/
const LOOPS_CONTAINERS_WITHOUT_LOOP = [
	'collection-table' => 'its children are the columns of the table, which name its head and its cells; a round of a loop is a row, and the table draws the rows itself',
];

/*	The loops (through) of rule (b) that name no 'loop' in their 'in', and why. The same rule holds for the list	*/
const LOOPS_WITHOUT_LOOP_PLACE = [
	'posts-entry'       => 'the page of one post: a single page, no part of a container',
	'search-results'    => 'the list of hits of the search page: a single page, no part of a container',
	'collection-filter' => 'the buttons around loops, not a loop of rounds itself: it holds loops, and the loop below it stands where its container offers a loop',
];

// Every component of the catalogue as its file declares it: name => schema
$declared = [];

foreach( (array) glob( NINO_FEATURES_DIR. '/*/components/*/component.php' ) as $file )
	$declared[basename( dirname( (string) $file ) )] = (array) require $file;

// Which components name a container in their 'in'
$named = [];

foreach( $declared as $name => $schema )
	foreach( (array) ( $schema['in'] ?? [] ) as $place )
		$named[(string) $place][] = $name;

echo "Containers of their own children\n";
$containers = [];

foreach( $declared as $name => $schema )
	if( ( $schema['children'] ?? '' ) === 'nodes' && ( $schema['through'] ?? false ) !== true && isset( $named[$name] ) === true )
		$containers[] = $name;

sort( $containers );
check( 'the containers that hold children of their own are the accordion, the slider, the tabs and the table of the collections', $containers === [ 'accordion', 'collection-table', 'slider', 'tabs' ] );

$missing = [];

foreach( $containers as $name )
	if( in_array( 'loop', (array) ( $declared[$name]['offers'] ?? [] ), true ) === false && isset( LOOPS_CONTAINERS_WITHOUT_LOOP[$name] ) === false )
		$missing[] = $name;

check( 'every such container offers a loop, but those on the list of reasons: '. implode( ', ', $missing ), $missing === [] );

$stale = [];

foreach( array_keys( LOOPS_CONTAINERS_WITHOUT_LOOP ) as $name )
	if( in_array( $name, $containers, true ) === false || in_array( 'loop', (array) ( $declared[$name]['offers'] ?? [] ), true ) === true )
		$stale[] = $name;

check( 'every name on the list of containers without a loop is such a container that offers none: '. implode( ', ', $stale ), $stale === [] );

echo "\nLoops\n";
$loops = [];

foreach( $declared as $name => $schema )
	if( ( $schema['through'] ?? false ) === true && ( $schema['children'] ?? '' ) === 'nodes' )
		$loops[] = $name;

sort( $loops );
check( 'the loops of the catalogue are the collection, its filter, the events, the posts, the post of a page and the hits of a search', $loops === [ 'collection', 'collection-filter', 'events', 'posts', 'posts-entry', 'search-results' ] );

$missing = [];

foreach( $loops as $name )
	if( in_array( 'loop', (array) ( $declared[$name]['in'] ?? [] ), true ) === false && isset( LOOPS_WITHOUT_LOOP_PLACE[$name] ) === false )
		$missing[] = $name;

check( 'every loop names the place loop in its in, but those on the list of reasons: '. implode( ', ', $missing ), $missing === [] );

$stale = [];

foreach( array_keys( LOOPS_WITHOUT_LOOP_PLACE ) as $name )
	if( in_array( $name, $loops, true ) === false || in_array( 'loop', (array) ( $declared[$name]['in'] ?? [] ), true ) === true )
		$stale[] = $name;

check( 'every name on the list of loops without that place is a loop that names none: '. implode( ', ', $stale ), $stale === [] );
check( 'posts and events name the place loop', in_array( 'loop', (array) ( $declared['posts']['in'] ?? [] ), true ) === true && in_array( 'loop', (array) ( $declared['events']['in'] ?? [] ), true ) === true );

// A project with every feature the drawings need
$appData = ninoSandbox( 'loops' );
$appData['./nino/filesystem/path'] = $root;
$on = true;

foreach( [ 'basis', 'collections', 'slider', 'tabs', 'posts', 'events' ] as $key )
	$on = \Nino\Features::activate( $appData, $key ) === true && $on;

check( 'the features of the drawings are switched on', $on === true );

// A section of posts, three of them published: the section file is what the list reads
\Nino\Filesystem::putFileContent( $appData, \Nino\Modules\Posts\Sections::PATH, [ 'sections' => [ 'blog' => [ 'type' => '/posts', 'path' => 'blog' ] ] ] );

foreach( [ 'one', 'two', 'three' ] as $slug )
	\Nino\Elements::insertElement( $appData, '/posts/'. $slug, [ 'title' => 'Post '. $slug, 'date' => date( 'Y-m-d', time() - 86400 * 20 ) ], 'de_DE' );

// Four dates, every one of them upcoming whenever the test runs
foreach( [ 'one', 'two', 'three', 'four' ] as $at => $slug )
	\Nino\Elements::insertElement( $appData, '/events/'. $slug, [ 'title' => 'Date '. $slug, 'start' => date( 'Y-m-d', time() + 86400 * ( 10 + $at ) ). 'T10:00' ], 'de_DE' );

unset( $appData['./nino/elements/cache'] );
$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
\Nino\Html::init( $appData );
\Nino\Features::registerComponents( $appData );
\Nino\Modules::callModules( $appData, 'init' );
\Nino\Features::registerParts( $appData );
ninoWarnings();

// By reference: the page is drawn from the app data as it is when it is drawn. Every drawing is a request of its own, so the count of the request starts at nothing
$draw = static function( string $source ) use ( &$appData ): string {
	unset( $appData['./nino/components/count'] );
	return trim( \Nino\Html::renderSource( $appData, $source, [ 'template' => 'page-home' ] + \Nino\Html::context( $appData ) ) );
};
$checked = static function( string $source ) use ( &$appData ): array {
	$found = \Nino\Components::check( $appData, \Nino\Html::tree( $appData, '[section-wrap][section-row][section-col]'. $source. '[/section-col][/section-row][/section-wrap]' ) );
	return array_values( array_unique( array_column( array_merge( [], ...array_values( $found ) ), 'code' ) ) );
};
$sections = static fn( string $html ): array => preg_match_all( '/<section id="([^"]*)"/', $html, $found ) === false ? [] : $found[1];
$slides = static fn( string $html ): array => preg_match_all( '/<div id="([^"]*)" class="slide"/', $html, $found ) === false ? [] : $found[1];

echo "\nA container filled from a loop of six\n";
$slider = $draw( '[slider][collection /_placeholder limit="6"][slide][text .title][/slide][/collection][/slider]' );
check( 'a slider draws six slides, each with an id of its own', count( $slides( $slider ) ) === 6 && count( array_unique( $slides( $slider ) ) ) === 6 && str_contains( $slider, 'slider--still' ) === false );
$tabs = $draw( '[tabs][collection /_placeholder limit="6"][tab title=".title"][text .text][/tab][/collection][/tabs]' );
preg_match_all( '/<a class="tabs-tab" href="#([^"]*)" id="[^"]*-tab">([^<]+)<\/a>/', $tabs, $labels );
check( 'tabs draw six fields with six distinct ids and six labels that point to them', count( $sections( $tabs ) ) === 6 && count( array_unique( $sections( $tabs ) ) ) === 6 && $labels[1] === $sections( $tabs ) && count( array_unique( $labels[2] ) ) === 6 );
$accordion = $draw( '[accordion open="first"][collection /_placeholder limit="6"][accordion-item title=".title"][text .text /][/accordion-item][/collection][/accordion]' );
preg_match_all( '/<details class="accordion-item"( name="[^"]*")?( open)?>/', $accordion, $entries, PREG_SET_ORDER );
check( 'an accordion draws six entries that share one name, and only the first is open', count( $entries ) === 6 && count( array_unique( array_column( $entries, 1 ) ) ) === 1 && ( $entries[0][1] ?? '' ) !== ''
	&& array_map( static fn( array $found ): bool => ( $found[2] ?? '' ) === ' open', $entries ) === [ true, false, false, false, false, false ] );
check( 'none of the three draws a warning', ninoWarnings() === [] );

echo "\nPosts and events in a container\n";
check( 'a tool offers posts and events in a slider, in tabs and in an accordion', array_diff( [ 'posts', 'events' ], \Nino\Components::allowed( $appData, 'slider' ) ) === [] && array_diff( [ 'posts', 'events' ], \Nino\Components::allowed( $appData, 'tabs' ) ) === []
	&& array_diff( [ 'posts', 'events' ], \Nino\Components::allowed( $appData, 'accordion' ) ) === [] );
check( 'the register passes posts in a slider with slides, events in tabs with tabs, and posts in an accordion with entries',
	$checked( '[slider][posts limit="3"][slide][text .title][/slide][/posts][/slider]' ) === [] && $checked( '[tabs][events scope="all" limit="3"][tab title=".title"][text .title][/tab][/events][/tabs]' ) === []
	&& $checked( '[accordion][posts][accordion-item title=".title"][text .title /][/accordion-item][/posts][/accordion]' ) === [] );
check( 'something that is no slide is still refused in the posts of a slider', $checked( '[slider][posts limit="3"][text .title][/posts][/slider]' ) === [ 'place' ] );

$posts = $draw( '[slider][posts section="blog" limit="3"][slide][text .title][/slide][/posts][/slider]' );
check( 'posts in a slider draw one slide for each post, with three distinct ids', count( $slides( $posts ) ) === 3 && count( array_unique( $slides( $posts ) ) ) === 3 && str_contains( $posts, 'Post one' ) === true && str_contains( $posts, 'Post three' ) === true );
$events = $draw( '[tabs][events scope="all" limit="4"][tab title=".title"][text .title][/tab][/events][/tabs]' );
preg_match_all( '/<a class="tabs-tab" href="#([^"]*)" id="[^"]*-tab">([^<]+)<\/a>/', $events, $dates );
check( 'events in tabs draw one field and one label for each date, with four distinct ids', count( $sections( $events ) ) === 4 && count( array_unique( $sections( $events ) ) ) === 4 && $dates[1] === $sections( $events ) && count( $dates[2] ) === 4 && str_contains( $events, 'Date one' ) === true );
$open = $draw( '[accordion open="first"][posts section="blog" limit="3"][accordion-item title=".title"][text .title /][/accordion-item][/posts][/accordion]' );
preg_match_all( '/<details class="accordion-item"( name="[^"]*")?( open)?>/', $open, $kept, PREG_SET_ORDER );
check( 'posts in an accordion draw one entry for each post, and the first of them is open', count( $kept ) === 3 && array_map( static fn( array $found ): bool => ( $found[2] ?? '' ) === ' open', $kept ) === [ true, false, false ] );
check( 'none of them draws a warning', ninoWarnings() === [] );

ninoDone( $appData );

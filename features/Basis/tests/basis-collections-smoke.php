<?php
declare(strict_types=1);

/**
 *	Nino features
 *	basis-collections-smoke.php	Contract test for the loop, the list and the filter of Basis, and the table of Basis over a loop, as
 *												components of the register that draw over the elements of a type:
 *
 *													A. the folders: two schemas read and accepted, each as clean as validate() makes it, the places they offer,
 *													   the group, its standard part, the renderers, the manifest; where a loop stands decides what it holds
 *													B. the loop: three elements as cards in a row, as a list and as a table of Basis; the loop in a page, a flow and a
 *													   row; sort, limit, offset and query against [elements] - the same elements in the same order -; loops in
 *													   loops, where the inner element wins; a list with nothing in it and the text for it
 *													C. what every component draws: the classes of each look and option, computed from the schema; the
 *													   table of Basis over a loop - heading, scope, caption, the box that scrolls -; the filter, what it marks and the
 *													   order of its buttons
 *													D. the contract of group, part and token, and the rule of mixing (T3) for the part
 *													E. what must never be read: a field, a text, a title and a value that spell a call, a fill, a quote, a null
 *													   byte, a megabyte; a query, a sort and a type of elements that are none; the lang of each field; the
 *													   fields of an element in the attributes of a button and the picture of an image field
 *													F. the script of the filter, run over the kernel's stand-in of a page, in basis-collections-js-smoke.js
 *													G. words, activation, sizes, and the cost of a loop of a thousand elements - what the register costs it
												H. the demo of the group: read without a note, and drawn over the type of example elements the kernel brings
 *													I. the blocks over elements - a list, a table and a row of logos -: listed with Basis as their origin, valid, drawn;
 *													   the row of logos over a type of a project - a picture is its image, the name its alt text, an address a link only by an allowed scheme
 *
 *												Runs against an isolated sandbox directory. The kernel is the checkout's own; Basis is the feature this
 *												file sits in, which the kernel reads from the directory it is told (NINO_FEATURES_DIR) and registers as it
 *												does for a project that has it switched on.
 *
 *	Usage: php features/Basis/tests/basis-collections-smoke.php
 *				 NINO_ROOT=../nino php features/Basis/tests/basis-collections-smoke.php
 */

require __DIR__. '/prepare.php';

require $root. '/tests/harness.php';
require __DIR__. '/support.php';

$featureDir	= basisUnderTest();
$sandboxes	= [];

// The words of Basis, read from its own files: what a page draws is compared with them (G holds that none of the filter's is empty)
$shippedDe	= (array) include $featureDir. '/install/text/de_DE.php';
$shippedEn	= (array) include $featureDir. '/install/text/en_US.php';
// The word that names a table without a caption is one of them
$basisDe		= $shippedDe;

// What this suite holds besides the loop - the loop, the component collection, is a component of Basis as they are
const COLLECTION_COMPONENTS = [ 'collection-list', 'collection-filter' ];

// A hostile text: a call, a template and a fill that mean something to the site, a tag that would run, a quote, a null byte
const COLLECTION_HOSTILE = "[template /templates/evil] [[/project/company/general/name]] [[title]] \"><script>alert(1)</script> '\" onload=\"x \0 [csrf] [/collection]";

/**
 *	A type of elements, written the way the kernel keeps it: its model, the fields every language shares and the ones of each language
 *
 *	@param		array 		&$appData			(reference) A project
 *	@param		string		$type					The name of the type, services
 *	@param		array			$model
 *	@param		array			$global				name => fields of the bucket '*'
 *	@param		array			$locales			locale => name => fields
 *
 *	@return 	void
 */
function collectionType( array &$appData, string $type, array $model, array $global, array $locales ): void {

	$data = [ 'model' => $model, '*' => [ '*' => [] ] + $global ] + $locales;

	\Nino\Filesystem::putFileContent( $appData, '/elements/'. $type. '.php', $data );
}

/**
 *	A project with Basis switched on, a type of seven elements - three of them in a category of their own - a second
 *	type for loops in loops, and the words of the feature: as \Nino\init() registers it, the components are read from the folders
 *
 *	@param		string		$locale
 *	@param		array 		$extra				More of the elements of services, name => [ 'global' => fields, locale => fields ]
 *
 *	@return 	array											$appData
 */
function collectionSite( string $locale = 'de_DE', array $extra = [] ): array {

	global $root, $featureDir, $sandboxes;

	$appData = ninoSandbox( 'basis-collection' );
	$sandboxes[] = ninoSandboxDir( $appData );
	$appData['./nino/locales/current'] = $locale;

	// The root of the site is the checkout: the standard parts of Basis are files of the kernel below it
	$appData['./nino/filesystem/path'] = $root;
	$appData['/nino/modules'] = [ '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Elements' ];

	$services = [
		's1' => [ 'Holz', 'Bau', 30, '2026-03-01', true ],
		's2' => [ 'Stein', 'Bau', 10, '2026-01-01', true ],
		's3' => [ 'Glas', 'Fenster', 20, '2026-02-01', false ],
		's4' => [ 'Ziegel', 'Bau', 20, '2026-04-01', true ],
		's5' => [ 'Farbe', 'Maler', 5, '2026-05-01', false ],
		's6' => [ 'Stahl', 'Metall', 50, '2026-06-01', true ],
		's7' => [ 'Zink', 'Metall', 20, '2026-07-01', false ],
	];

	$global = [];
	$german = [];
	$english = [];

	foreach( $services as $name => [ $title, $category, $price, $date, $featured ] ) {

		$global[$name] = [ 'category' => $category, 'price' => $price, 'date' => $date, 'featured' => $featured ];
		$german[$name] = [ 'title' => $title, 'summary' => 'Text von '. $title ];
		$english[$name] = [ 'title' => $title. ' (en)', 'summary' => 'Text of '. $title ];
	}

	// An element that exists in German only: the page in English shows it all the same, as [elements] does
	$global['s8'] = [ 'category' => 'Bau', 'price' => 15, 'date' => '2026-08-01', 'featured' => false ];
	$german['s8'] = [ 'title' => 'Nur deutsch', 'summary' => 'Kein englischer Text' ];

	foreach( $extra as $name => $fields ) {

		$global[$name] = $fields['global'] ?? [];
		$german[$name] = $fields['de_DE'] ?? [];
		$english[$name] = $fields['en_US'] ?? [];
	}

	collectionType( $appData, 'services', [
		'title'			=> [ 'type' => 'string', 'locale' => true ],
		'summary'		=> [ 'type' => 'string', 'locale' => true ],
		'category'	=> [ 'type' => 'string' ],
		'price'			=> [ 'type' => 'double' ],
		'date'			=> [ 'type' => 'string' ],
		'featured'	=> [ 'type' => 'boolean' ],
	], $global, [ 'de_DE' => $german, 'en_US' => $english ] );

	collectionType( $appData, 'tags', [ 'title' => [ 'type' => 'string', 'locale' => true ] ], [ 't1' => [], 't2' => [] ], [
		'de_DE' => [ 't1' => [ 'title' => 'Neu' ], 't2' => [ 'title' => 'Beliebt' ] ],
		'en_US' => [ 't1' => [ 'title' => 'New' ], 't2' => [ 'title' => 'Popular' ] ],
	] );

	// What the site says: the words of Basis, as an activation puts them into the Text panel, and two of the page
	foreach( [ 'de_DE', 'en_US' ] as $language ) {

		$fills = [ '/template/page-x/hero/price' => $language === 'de_DE' ? 'Preis' : 'Price', '/template/page-x/hero/name' => $language === 'de_DE' ? 'Name' : 'Name', '/template/page-x/hero/all' => $language === 'de_DE' ? 'Alles zeigen' : 'Show everything' ];

		// The words of Basis: those of the filter, and the one a table is named by where it has no caption
		foreach( (array) include $featureDir. '/install/text/'. $language. '.php' as $key => $text )
			$fills[trim( (string) $key, '[]' )] = $text;

		\Nino\Html::addFills( $appData, $fills, $language );
	}

	\Nino\Html::addFills( $appData, [ '/project/company/general/name' => 'COMPANYNAME' ], '*' );
	\Nino\Filesystem::putFileContent( $appData, '/templates/evil.tpl', 'TEMPLATE-WAS-READ' );

	// As \Nino\init() does it: the components first, then the standard parts, then the modules
	\Nino\Html::init( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Features::registerParts( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Modules\Elements::init( $appData );

	return $appData;
}

/**
 *	A source drawn the way a page is, in the template page-x
 *
 *	@param		array 		&$appData			(reference) A project of collectionSite()
 *	@param		string		$source				html+
 *	@param		array			$context			More of the context the nodes are drawn in
 *
 *	@return 	string
 */
function collectionDraw( array &$appData, string $source, array $context = [] ): string {

	$notes = [];

	return \Nino\Components::render( $appData, \Nino\Markup::parse( $source, \Nino\Components::containers( $appData ), $notes ), $context + [ 'template' => 'page-x' ] );
}

/**
 *	The names of the elements a drawing shows, in the order it shows them: the text of what draws .slug
 *
 *	@param		string		$html
 *
 *	@return 	array
 */
function collectionSlugs( string $html ): array {

	preg_match_all( '/(?:<i>|class="text">)([^<]*)</', $html, $found );

	return $found[1];
}

/**
 *	The elements [elements] and a collection draw for the same arguments, as the names they have
 *
 *	@param		array 		&$appData			(reference) A project of collectionSite()
 *	@param		string		$arguments		What stands after the type: sort="title" limit="2"
 *
 *	@return 	array											[ [ the slugs [elements] drew ], [ the slugs the collection drew ] ]
 */
function collectionBoth( array &$appData, string $arguments ): array {

	return [
		collectionSlugs( \Nino\Html::renderHtml( $appData, '[elements /services '. $arguments. ']<i>[[.slug]]</i>[/elements]' ) ),
		collectionSlugs( collectionDraw( $appData, '[collection /services '. $arguments. '][text .slug][/collection]' ) ),
	];
}

/**
 *	The classes a call writes, worked out of the schema: the name, then for each choice that is a class and is not its default
 *	name--attribute-value, for each bool that is on name--attribute, and the look as name--look-word
 *
 *	@param		string		$name
 *	@param		array			$schema
 *	@param		array			$given				attribute => the word written, for a bool true; 'look' => the look
 *
 *	@return 	string
 */
function collectionClasses( string $name, array $schema, array $given ): string {

	$class = $name;

	foreach( $schema['attributes'] as $attribute => $declared ) {

		if( $declared['class'] !== true || isset( $given[$attribute] ) === false )
			continue;

		if( $declared['type'] === 'bool' )
			$class .= ' '. $name. '--'. $attribute;
		else if( $given[$attribute] !== $declared['default'] )
			$class .= ' '. $name. '--'. $attribute. '-'. $given[$attribute];
	}

	if( isset( $given['look'] ) === true && $given['look'] !== 'regular' && in_array( $given['look'], $schema['looks'], true ) === true )
		$class .= ' '. $name. '--look-'. $given['look'];

	return $class;
}

/**	The classes of the first element a drawing writes	*/
function collectionFirstClass( string $html ): string {
	return preg_match( '/class="([^"]*)"/', $html, $found ) === 1 ? $found[1] : '';
}

/**	The text of a tag's own attribute in a drawing, '' where it is not there	*/
function collectionAttribute( string $html, string $name ): string {
	return preg_match( '/\s'. preg_quote( $name, '/' ). '="([^"]*)"/', $html, $found ) === 1 ? $found[1] : '';
}


/**
 *	The order of the buttons a drawing says, as the script reads it: the list in data-order of the first box
 *
 *	@param		string		$html
 *
 *	@return 	array											The values; [] where the box says none
 */
function collectionOrder( string $html ): array {
	return preg_match( '/data-order="([^"]*)"/', $html, $found ) === 1 ? (array) json_decode( html_entity_decode( $found[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' ), true ) : [];
}

/**
 *	What a browser makes of a drawing: the names of the elements and of the attributes it would find in it, so that a quote that
 *	stays in an attribute value is no attribute and a tag that is escaped is no element
 *
 *	@param		string		$html
 *
 *	@return 	array											[ [ element names ], [ attribute names ] ]
 */
function collectionDom( string $html ): array {

	$document = new \DOMDocument();
	$used = libxml_use_internal_errors( true );
	$document->loadHTML( '<?xml encoding="utf-8"?><body>'. $html. '</body>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_PARSEHUGE );
	libxml_clear_errors();
	libxml_use_internal_errors( $used );

	$elements = [];
	$attributes = [];

	foreach( $document->getElementsByTagName( '*' ) as $element ) {

		$elements[$element->nodeName] = true;

		foreach( $element->attributes ?? [] as $attribute )
			$attributes[$attribute->nodeName] = true;
	}

	return [ array_keys( $elements ), array_keys( $attributes ) ];
}

// --- A. The folders -----------------------------------------------------------------------------------

echo "A. The folders of the feature: schemas, group, part, manifest\n";

$read = \Nino\Features::readComponents( $featureDir, 'basis' );
check( 'the folders are read and nothing is refused: no component, no group and no standard part - and the group collection is one of them', is_array( $read ) === true && $read['rejected'] === [] && isset( $read['groups']['collection'] ) === true && $read['groups']['collection']['part'] === true );

$read['components'] = array_filter( $read['components'], static fn( array $clean ): bool => $clean['group'] === 'collection' );
$have = array_keys( $read['components'] );
sort( $have );
$names = COLLECTION_COMPONENTS;
sort( $names );
check( 'two components in one group, collection, and every one names it', $have === $names && array_unique( array_column( $read['components'], 'group' ) ) === [ 'collection' ] );

$unstable = [];
foreach( $read['components'] as $name => $clean )
	if( \Nino\Components::validate( $name, $clean ) !== $clean )
		$unstable[] = $name;
check( 'validate() accepts every clean schema as it is, unchanged'. ( $unstable === [] ? '' : ' - '. implode( ', ', $unstable ) ), $unstable === [] );

$appData = collectionSite();
$schemas = \Nino\Components::components( $appData );
check( 'switched on, the register holds the two - and the twenty-nine of Basis beside them, the loop collection among them -, and the group', count( $schemas ) === 31 && array_diff( COLLECTION_COMPONENTS, array_keys( $schemas ) ) === []
	&& array_diff( array_keys( \Nino\Components::groups( $appData ) ), [ 'accordion', 'button', 'footer', 'header', 'icon', 'image', 'locale', 'loop', 'quote', 'section', 'table', 'text', 'collection' ] ) === [] && count( \Nino\Components::groups( $appData ) ) === 13 );

check( 'collection-table is gone: collection-table and collection-col are registered nowhere, and the table, its row and its cell are the ones of Basis', array_intersect( [ 'collection-table', 'collection-col' ], array_keys( $schemas ) ) === []
	&& array_intersect( [ 'table', 'table-row', 'table-cell' ], array_keys( $schemas ) ) === [ 'table', 'table-row', 'table-cell' ] && ( $appData[\Nino\Components::OWNERS]['names']['table-cell'] ?? '' ) === 'basis' );
check( 'each of the two names an icon of the workbench for the tree of a tool, and they are told apart', ( static function() use ( $schemas ): bool {

	$icons = array_map( static fn( string $name ): string => (string) ( $schemas[$name]['icon'] ?? '' ), COLLECTION_COMPONENTS );

	return count( array_unique( $icons ) ) === count( COLLECTION_COMPONENTS ) && array_diff( $icons, \Nino\Components::ICONS ) === [];
} )() );

$allowed = static function( string $parent ) use ( &$appData ): array {

	$list = \Nino\Components::allowed( $appData, $parent );
	sort( $list );

	return $list;
};
check( 'allowed(): the filter holds the two loops and the table of Basis', $allowed( 'collection-filter' ) === [ 'collection', 'collection-list', 'table' ] );

// Where a loop may stand, and what it offers its children: where it stands decides what they are - columns in a row, a flow in a column, sections in a page
check( 'collection stands in the page, a flow, a row and a filter; the list in a flow and a filter; the filter in the page, a flow and a row',
	$schemas['collection']['in'] === [ 'page', 'flow', 'section-row', 'loop', 'collection-filter' ] && $schemas['collection-list']['in'] === [ 'flow', 'collection-filter' ]
	&& $schemas['collection-filter']['in'] === [ 'page', 'flow', 'section-row' ] );
check( 'asked with no place to stand in, a collection offers what its places say: columns, the components of a flow and sections', in_array( 'section-col', \Nino\Components::allowed( $appData, 'collection' ), true ) === true
	&& in_array( 'text', \Nino\Components::allowed( $appData, 'collection' ), true ) === true && in_array( 'section-wrap', \Nino\Components::allowed( $appData, 'collection' ), true ) === true );

// Where a loop stands decides what it may hold: it draws no element of its own, so what is in it is what the place holds
$through = static function( string $parent, string $container ) use ( &$appData ): array {

	$list = \Nino\Components::allowed( $appData, $parent, $container );
	sort( $list );

	return $list;
};
check( 'what puts no box round what it holds is through: the loop and the filter say so, and the list - which draws a ul - does not',
	( $schemas['collection']['through'] ?? false ) === true && ( $schemas['collection-filter']['through'] ?? false ) === true
	&& array_filter( [ 'collection-list' ], static fn( string $name ): bool => ( $schemas[$name]['through'] ?? false ) !== false ) === [] );
check( 'a collection in a row holds what a row holds, in a flow what a flow holds and in the page what the page holds - and not what its places say together',
	$through( 'collection', 'section-row' ) === $allowed( 'section-row' ) && $through( 'collection', 'flow' ) === $allowed( 'flow' ) && $through( 'collection', 'page' ) === $allowed( 'page' ) && $through( 'collection', '' ) === $allowed( 'collection' )
	&& in_array( 'section-col', $through( 'collection', 'section-row' ), true ) === true && in_array( 'text', $through( 'collection', 'section-row' ), true ) === false && in_array( 'section-wrap', $through( 'collection', 'section-row' ), true ) === false
	&& in_array( 'text', $through( 'collection', 'flow' ), true ) === true && in_array( 'section-col', $through( 'collection', 'flow' ), true ) === false
	&& in_array( 'section-wrap', $through( 'collection', 'page' ), true ) === true && in_array( 'text', $through( 'collection', 'page' ), true ) === false );
check( 'the list takes no notice of where it stands: what it holds is its own', $through( 'collection-list', 'section-row' ) === $allowed( 'collection-list' ) );

// The filter is through and offers no place of its own: what the register offers in it is a loop that names it and that could stand where the filter stands - the
// loop in a row, the three of them in a column - and the columns of a row stand in the loop below it, which checks without a finding
$offered = static function( array $path ) use ( &$appData ): array {

	$list = array_keys( array_filter( \Nino\Components::offer( $appData, $path, [] ), static fn( mixed $answer ): bool => $answer === true ) );
	sort( $list );

	return $list;
};
$filtered = \Nino\Markup::parse( '[section-wrap][section-row][collection-filter by=".title"][collection /_placeholder][section-col][text .title][/section-col][/collection][/collection-filter][/section-row][/section-wrap]', \Nino\Components::containers( $appData ) );
check( 'in a filter stands a loop that names it and nothing else, by the place the filter stands at: the loop in a row, the loop, the list and the table in a column; a loop in it holds the columns of the row, and a filter stands in no filter',
	$offered( [ 'section-wrap', 'section-row', 'collection-filter' ] ) === [ 'collection' ]
	&& $offered( [ 'section-wrap', 'section-row', 'section-col', 'collection-filter' ] ) === [ 'collection', 'collection-list', 'table' ]
	&& in_array( 'section-col', $offered( [ 'section-wrap', 'section-row', 'collection-filter', 'collection' ] ), true ) === true
	&& in_array( 'collection-filter', $offered( [ 'section-wrap', 'section-row', 'collection-filter', 'collection' ] ), true ) === false
	&& \Nino\Components::check( $appData, $filtered ) === [] );

$containers = array_values( array_intersect( array_keys( array_filter( \Nino\Components::containers( $appData ) ) ), array_merge( [ 'collection' ], COLLECTION_COMPONENTS ) ) );
sort( $containers );
check( 'the containers of the feature are the loops: the collection, its filter and the list', $containers === [ 'collection', 'collection-filter', 'collection-list' ] );

$renderers = array_keys( (array) $appData[\Nino\Components::RENDERERS] );
check( 'every one of the two has a renderer, and each of them is a method of the class of Basis, as the renderer of the loop collection is', count( array_intersect( $renderers, COLLECTION_COMPONENTS ) ) === 2
	&& in_array( 'collection', $renderers, true ) === true && is_callable( [ '\\Nino\\Modules\\Basis', 'componentCollection' ] ) === true
	&& array_filter( COLLECTION_COMPONENTS, static fn( string $name ): bool => is_callable( [ '\\Nino\\Modules\\Basis', 'component'. str_replace( ' ', '', ucwords( str_replace( '-', ' ', $name ) ) ) ] ) === false ) === [] );
check( 'a loop has its children as nodes: the register draws nothing of them', array_values( array_filter( array_merge( [ 'collection' ], COLLECTION_COMPONENTS ), static fn( string $name ): bool => ( $schemas[$name]['children'] ?? '' ) === 'nodes' ) ) === [ 'collection', 'collection-list', 'collection-filter' ] );

$manifestWarnings = ninoWarnings();
$manifest = \Nino\Features::manifest( $featureDir );
check( 'the manifest validates with no warning: key basis, no requirement, the kernel with the register, the script of the filter among its assets, a file that is there',
	is_array( $manifest ) === true && ninoWarnings() === [] && $manifestWarnings === [] && $manifest['key'] === 'basis' && $manifest['requires'] === [] && $manifest['nino'] === '^2.0'
	&& in_array( '/features/Basis/assets/collection-filter.js', $manifest['assets'], true ) === true && is_file( $featureDir. '/assets/collection-filter.js' ) === true && \Nino\Features::satisfies( $manifest['nino'] ) === true );
check( 'the manifest names no component and no stack: those are the folders\'', is_array( $manifest ) === true && ( $manifest['components'] ?? [] ) === [] && ( $manifest['stacks'] ?? [] ) === [] );
$all = \Nino\Features::all( $appData );
check( 'Basis is listed with its class the module of its directory and no problem, and holds the folders of the list and the filter', isset( $all['basis'] ) === true && $all['basis']['module'] === '\\Nino\\Modules\\Basis'
	&& $all['basis']['problems'] === [] && array_filter( COLLECTION_COMPONENTS, static fn( string $name ): bool => is_dir( $featureDir. '/components/'. $name ) === false ) === [] );

// --- B. The loop -----------------------------------------------------------------------------------------

echo "\nB. The loop: cards, list, table, and what [elements] draws\n";

$ignored = ninoWarnings();

$cards = '[section-wrap][section-row][collection /services sort="title" limit="3"]'
	. '[section-col look="card" size="100 m:33"][section-title .title tag="h3"][text .summary][/section-col][/collection][/section-row][/section-wrap]';
$html = collectionDraw( $appData, $cards );
preg_match_all( '/<div class="(section-col[^"]*)"><h3 class="section-title">([^<]*)<\/h3><div class="text">([^<]*)<\/div><\/div>/', $html, $found );
check( 'three elements as cards in one row: three section-col with look card, each with the title and the summary of its element, in the order of the sort',
	count( $found[0] ) === 3 && $found[2] === [ 'Farbe', 'Glas', 'Holz' ] && $found[3] === [ 'Text von Farbe', 'Text von Glas', 'Text von Holz' ]
	&& $found[1] === array_fill( 0, 3, 'section-col section-col--m-size-33 section-col--look-card' ) );
check( 'the cards stand directly in the row - nothing of the collection is drawn around them', str_contains( $html, '<div class="section-row"><div class="section-col' ) === true && substr_count( $html, 'collection' ) === 0 );

[ $viaElements, $viaCollection ] = collectionBoth( $appData, '' );
check( 'the same elements in the same order as [elements] with no argument, the one that exists in German only among them', $viaElements === $viaCollection && count( $viaCollection ) === 8 && in_array( 's8', $viaCollection, true ) === true );

$arguments = [ 'sort="title"', 'sort="-price"', 'sort="price,-date"', 'sort="category,title" limit="4"', 'sort="date" limit="3" offset="2"', 'sort="-date" offset="5"', 'query="category=Bau" sort="price,title"', 'query="category=Metall&featured=1"',
	'query="featured=1" sort="-price" limit="2" offset="1"', 'query="category=%au"', 'query="title=%e%" sort="title"', 'query="category=Gibtsnicht"', 'limit="2"', 'offset="20"' ];
$same = [];
foreach( $arguments as $one ) {

	[ $viaElements, $viaCollection ] = collectionBoth( $appData, $one );

	if( $viaElements !== $viaCollection )
		$same[] = $one. ' [elements]: '. implode( ',', $viaElements ). ' collection: '. implode( ',', $viaCollection );
}
check( 'sort, limit, offset and query give the elements [elements] gives, in the order it gives them - '. count( $arguments ). ' calls'. ( $same === [] ? '' : ': '. implode( ' | ', $same ) ), $same === [] );
check( 'and they are not all the same list: a sort, a limit, an offset and a query each change it', count( array_unique( array_map( static fn( string $one ): string => implode( ',', collectionBoth( $appData, $one )[1] ), $arguments ) ) ) >= 12 );

$appData = collectionSite( 'en_US' );
$arguments = [ 'sort="title"', 'sort="-title" limit="3"', 'query="category=Bau" sort="title"' ];
$same = [];
foreach( $arguments as $one )
	if( collectionBoth( $appData, $one )[0] !== collectionBoth( $appData, $one )[1] )
		$same[] = $one;
check( 'in English too, where a title is taken from German for the one element that has none, the sort follows what is drawn as [elements] has it', $same === [] && collectionBoth( $appData, 'sort="title"' )[1] !== [] );
check( 'a field of the element in the language of the page: the English title, and the German one where there is no other', str_contains( collectionDraw( $appData, '[collection /services query="category=Metall" sort="title"][text .title][/collection]' ), '>Stahl (en)<' ) === true
	&& str_contains( collectionDraw( $appData, '[collection /services query="category=Bau" sort="title"][text .title][/collection]' ), '>Nur deutsch<' ) === true );
$appData = collectionSite();

// where a loop stands: the page, a flow and a row
$page = collectionDraw( $appData, '[collection /services limit="2" sort="title"][section-wrap][section-row][section-col][section-title .title][/section-col][/section-row][/section-wrap][/collection]' );
check( 'in the page it draws a whole section for each element', substr_count( $page, '<section class="section-wrap">' ) === 2 && $page === collectionDraw( $appData, '[collection /services limit="2" sort="title"][section-wrap][section-row][section-col][section-title .title][/section-col][/section-row][/section-wrap][/collection]' )
	&& preg_match_all( '/<h2 class="section-title">([^<]*)</', $page, $found ) === 2 && $found[1] === [ 'Farbe', 'Glas' ] );
$flow = collectionDraw( $appData, '[section-wrap][section-row][section-col][collection /services limit="2" sort="title"][text .title][button .title href="/x"][/collection][/section-col][/section-row][/section-wrap]' );
check( 'in a flow - in a column - it draws the components of a flow, one after the other, with nothing round them', substr_count( $flow, '<div class="text">' ) === 2 && substr_count( $flow, 'class="button"' ) === 2
	&& str_contains( $flow, '<div class="section-col"><div class="text">Farbe</div><a class="button" href="/x">Farbe</a><div class="text">Glas</div>' ) === true );

// the same elements, drawn as a list and as a table
$list = collectionDraw( $appData, '[collection-list /services sort="title" limit="3"][text .title][/collection-list]' );
check( 'three elements as a list: a ul, one li for each, the children of the call in it, in the order of the sort', $list === '<ul class="collection-list"><li class="collection-list-row"><div class="text">Farbe</div></li><li class="collection-list-row"><div class="text">Glas</div></li><li class="collection-list-row"><div class="text">Holz</div></li></ul>' );
$table = collectionDraw( $appData, '[table caption="Dienste" rowhead][table-row][table-cell text="Name"][table-cell text="Preis"][/table-row][collection /services sort="title" limit="3"][table-row][table-cell .title][table-cell .price][/table-row][/collection][/table]' );
check( 'three elements as a table: a caption, one heading row, a row for each, the first cell of each a row heading and the price cell at the end', $table
	=== '<div class="table-wrap" role="region" aria-labelledby="table-1" tabindex="0"><table class="table"><caption class="table-caption" id="table-1">Dienste</caption>'
	. '<thead><tr class="table-row"><th class="table-cell" scope="col">Name</th><th class="table-cell" scope="col">Preis</th></tr></thead><tbody>'
	. '<tr class="table-row"><th class="table-cell" scope="row">Farbe</th><td class="table-cell table-cell--number">5</td></tr>'
	. '<tr class="table-row"><th class="table-cell" scope="row">Glas</th><td class="table-cell table-cell--number">20</td></tr>'
	. '<tr class="table-row"><th class="table-cell" scope="row">Holz</th><td class="table-cell table-cell--number">30</td></tr></tbody></table></div>' );
foreach( [ 'collection-list', 'table' ] as $loop ) {

	$same = [];

	foreach( [ 'sort="-price,title" limit="3"', 'query="category=Bau" sort="date"', 'sort="title" offset="3" limit="2"' ] as $one ) {

		$source = $loop === 'table' ? '[table head="off"][collection /services '. $one. '][table-row][table-cell .slug][/table-row][/collection][/table]' : '[collection-list /services '. $one. '][text .slug][/collection-list]';

		if( preg_match_all( '/(?:class="text">|<td class="table-cell">)([^<]*)</', collectionDraw( $appData, $source ), $drawn ) === 0 || $drawn[1] !== collectionBoth( $appData, $one )[0] )
			$same[] = $one;
	}

	check( $loop. ': the same elements in the same order as [elements] for sort, limit, offset and query'. ( $same === [] ? '' : ' - '. implode( ' | ', $same ) ), $same === [] );
}

// loops in loops: the inner element is the one of the inner loop, and the outer one is back when the inner one is done
$nested = collectionDraw( $appData, '[collection-list /services sort="title" limit="2"][text .title][collection-list /tags sort="title"][text .title][text .slug][/collection-list][text .slug][/collection-list]' );
preg_match_all( '/class="text">([^<]*)</', $nested, $found );
check( 'a loop in a loop: the inner element wins inside it - the title and the name of the tag - and the outer element is back after it', $found[1] === [ 'Farbe', 'Beliebt', 't2', 'Neu', 't1', 's5', 'Glas', 'Beliebt', 't2', 'Neu', 't1', 's3' ]
	&& substr_count( $nested, '<ul class="collection-list">' ) === 3 );
$nested = collectionDraw( $appData, '[collection /tags sort="title"][text .title][collection /services limit="1" sort="title"][text .title][/collection][text .title][/collection]' );
preg_match_all( '/class="text">([^<]*)</', $nested, $found );
check( 'the same with the loops the other way round: the inner title wins, the outer one is the one drawn after it, and nothing is drawn around the loops', $found[1] === [ 'Beliebt', 'Farbe', 'Beliebt', 'Neu', 'Farbe', 'Neu' ] && str_contains( $nested, 'collection' ) === false );

// a loop with no element: nothing, or the text of the call
check( 'a list with no element draws nothing - no ul, no table, no cell - and the text of the call where it has one, as a paragraph, in a collection and in a list; in a table it is no paragraph, since a tbody holds rows',
	collectionDraw( $appData, '[collection /services query="category=Gibtsnicht"][text .title][/collection]' ) === ''
	&& collectionDraw( $appData, '[collection-list /services query="category=Gibtsnicht"][text .title][/collection-list]' ) === ''
	&& collectionDraw( $appData, '[table head="off"][collection /services query="category=Gibtsnicht"][table-row][table-cell .title][/table-row][/collection][/table]' ) === ''
	&& collectionDraw( $appData, '[collection /services query="category=Gibtsnicht" empty="Nichts da"][text .title][/collection]' ) === '<p class="collection-empty">Nichts da</p>'
	&& collectionDraw( $appData, '[collection-list /services query="category=Gibtsnicht" empty="Nichts da"][text .title][/collection-list]' ) === '<p class="collection-empty">Nichts da</p>'
	&& collectionDraw( $appData, '[table head="off"][collection /services query="category=Gibtsnicht" empty="Nichts da"][table-row][table-cell .title][/table-row][/collection][/table]' ) === ''
	&& str_contains( collectionDraw( $appData, '[collection /services query="category=Bau" empty="Nichts da"][text .title][/collection]' ), 'Nichts da' ) === false );
\Nino\Html::addFills( $appData, [ '/template/page-x/hero/none' => 'Keine Dienste' ], 'de_DE' );
check( 'the text of an empty list is a text like any other: a key, a ~name of the section and a plain text', collectionDraw( $appData, '[collection /nothing empty="/template/page-x/hero/none"][text .title][/collection]' ) === '<p class="collection-empty">Keine Dienste</p>'
	&& collectionDraw( $appData, '[collection /nothing empty="~none"][text .title][/collection]', [ 'scope' => 'hero' ] ) === '<p class="collection-empty">Keine Dienste</p>' );
$ignored = ninoWarnings();

// a collection that holds nothing, and one that has no type
check( 'a collection with nothing in it draws nothing, and so does one with no type', collectionDraw( $appData, '[collection /services][/collection]' ) === '' && collectionDraw( $appData, '[collection][text .title][/collection]' ) === '' );
check( 'a cell outside a table is nothing', collectionDraw( $appData, '[table-cell .title]' ) === '' && collectionDraw( $appData, '[collection-list /services][table-cell .title][/collection-list]' ) === '<ul class="collection-list">'. str_repeat( '<li class="collection-list-row"></li>', 8 ). '</ul>' );

// --- C. What every component draws ---------------------------------------------------------------------------

echo "\nC. What every component draws\n";

$wrong = [];
foreach( $schemas['collection-list']['looks'] as $look ) {

	$drawn = collectionFirstClass( collectionDraw( $appData, '[collection-list /services limit="1" look="'. $look. '"][text .title][/collection-list]' ) );

	if( $drawn !== collectionClasses( 'collection-list', $schemas['collection-list'], [ 'look' => $look ] ) )
		$wrong[] = $look;
}
check( 'the list writes the class of each of its looks, worked out of the schema, and the regular one has none'. ( $wrong === [] ? '' : ' - '. implode( ', ', $wrong ) ), $wrong === [] && $schemas['collection-list']['looks'] === [ 'regular', 'check', 'numbered', 'plain' ]
	&& collectionFirstClass( collectionDraw( $appData, '[collection-list /services limit="1" look="nonsense"][text .title][/collection-list]' ) ) === 'collection-list' );
check( 'a numbered list is an ol and every other one a ul', str_starts_with( collectionDraw( $appData, '[collection-list /services limit="1" look="numbered"][text .title][/collection-list]' ), '<ol class="collection-list collection-list--look-numbered">' ) === true
	&& str_ends_with( collectionDraw( $appData, '[collection-list /services limit="1" look="numbered"][text .title][/collection-list]' ), '</ol>' ) === true
	&& str_starts_with( collectionDraw( $appData, '[collection-list /services limit="1" look="check"][text .title][/collection-list]' ), '<ul ' ) === true );

// the table
$notitles = collectionDraw( $appData, '[table head="off"][collection /services limit="1"][table-row][table-cell .title][table-cell .price][/table-row][/collection][/table]' );
check( 'a table with no head row and no caption, and its box is a region a keyboard can reach, named by the word of the feature', str_contains( $notitles, '<thead' ) === false && str_contains( $notitles, '<caption' ) === false
	&& str_starts_with( $notitles, '<div class="table-wrap" role="region" aria-label="'. $basisDe['[[/feature/basis/table/label]]']. '" tabindex="0"><table class="table"><tbody>' ) === true && trim( (string) ( $basisDe['[[/feature/basis/table/label]]'] ?? '' ) ) !== '' );
$cells = collectionDraw( $appData, '[table][table-row][table-cell text="Name"][table-cell text="Leer"][table-cell text="Kategorie"][/table-row][collection /services limit="2" sort="title"][table-row][table-cell .title][table-cell .nofield][table-cell .category][/table-row][/collection][/table]' );
check( 'a cell of a field the type has none of is an empty cell, so that every row has as many cells as the head has', substr_count( $cells, '<tr class="table-row">' ) === 3
	&& substr_count( $cells, '<td class="table-cell"></td>' ) === 2 && preg_match_all( '/<tr class="table-row">((?:<t[dh][^>]*>[^<]*<\/t[dh]>){3})<\/tr>/', $cells ) === 3 );
$in = collectionDraw( $appData, '[table head="off"][collection /services limit="1" sort="title"][table-row]text between[table-cell .id] [text .title][table-cell .slug][table-cell .uri][/table-row][/collection][/table]' );
check( 'the cells are the calls of table-cell and nothing else: what stands between them is not drawn, and .id, .slug and .uri are cells too', str_contains( $in, 'between' ) === false && str_contains( $in, 'class="text"' ) === false
	&& str_contains( $in, '<td class="table-cell table-cell--number">0</td><td class="table-cell">s5</td><td class="table-cell">/services/s5</td>' ) === true );
$heads = collectionDraw( $appData, '[table][table-row][table-cell ~name][table-cell /template/page-x/hero/price][table-cell text="Datum"][/table-row][collection /services limit="1"][table-row][table-cell .title][table-cell .price][table-cell .date][/table-row][/collection][/table]', [ 'scope' => 'hero' ] );
check( 'the head of a table is cells of a ~name of the section, a key or a fixed text', str_contains( $heads, '<thead><tr class="table-row"><th class="table-cell" scope="col">Name</th><th class="table-cell" scope="col">Preis</th><th class="table-cell" scope="col">Datum</th></tr></thead>' ) === true );
$cells = collectionDraw( $appData, '[table head="off"][collection /services limit="1" sort="title"][table-row][table-cell .featured][table-cell .price][table-cell .title][/table-row][/collection][/table]' );
check( 'a cell is the field as [elements] writes it by its type: a boolean, a number and a text', str_contains( $cells, '<td class="table-cell"></td><td class="table-cell table-cell--number">5</td><td class="table-cell">Farbe</td>' ) === true );

// the loop is a column of the cell too: a text with a token of the element
$tokens = collectionDraw( $appData, '[collection-list /services limit="1" sort="title"][html]<b>[[title]]</b> [[category]] [[.id]][/html][/collection-list]' );
check( 'the tokens of the element - [[title]], [[category]], [[.id]] - are read by what the loop draws, as in [elements]', str_contains( $tokens, 'Farbe Maler 0' ) === true );

// the filter
$filtered = collectionDraw( $appData, '[collection-filter by=".category"][collection-list /services sort="title"][text .title][/collection-list][/collection-filter]' );
preg_match_all( '/data-collection-value="([^"]*)"><div class="text">([^<]*)</', $filtered, $found );
check( 'a filter holds what it filters in a box with its words - the name of the buttons, what the status says, the name of the row of buttons - and marks each row with the value of the field, beside its title',
	str_starts_with( $filtered, '<div class="collection-filter" data-collection-filter data-all="'. $shippedDe['[[/feature/basis/filter/all]]']. '" data-shown="'. $shippedDe['[[/feature/basis/filter/shown]]']. '" data-label="'. $shippedDe['[[/feature/basis/filter/label]]']. '" data-order="&#91;&quot;Bau&quot;,&quot;Fenster&quot;,&quot;Maler&quot;,&quot;Metall&quot;]"><ul class="collection-list">' ) === true && str_ends_with( $filtered, '</ul></div>' ) === true
	&& substr_count( $filtered, '<li class="collection-list-row" data-collection-value=' ) === 8
	&& array_combine( $found[2], $found[1] ) === [ 'Farbe' => 'Maler', 'Glas' => 'Fenster', 'Holz' => 'Bau', 'Nur deutsch' => 'Bau', 'Stahl' => 'Metall', 'Stein' => 'Bau', 'Ziegel' => 'Bau', 'Zink' => 'Metall' ] );
check( 'the box has an attribute the script finds it by and the words it needs, in the language of the page', collectionAttribute( $filtered, 'data-all' ) === $shippedDe['[[/feature/basis/filter/all]]'] && collectionAttribute( $filtered, 'data-label' ) === $shippedDe['[[/feature/basis/filter/label]]']
	&& $shippedDe['[[/feature/basis/filter/all]]'] !== $shippedEn['[[/feature/basis/filter/all]]']
	&& str_contains( collectionDraw( collectionSite( 'en_US' ), '[collection-filter by="category"][collection-list /services][text .slug][/collection-list][/collection-filter]' ), 'data-all="'. $shippedEn['[[/feature/basis/filter/all]]']. '" data-shown="'. $shippedEn['[[/feature/basis/filter/shown]]']. '" data-label="'. $shippedEn['[[/feature/basis/filter/label]]']. '"' ) === true );
check( 'the label of the first button is the call\'s own where it says one', str_contains( collectionDraw( $appData, '[collection-filter by=".category" all="Alles"][collection-list /services][text .slug][/collection-list][/collection-filter]' ), 'data-all="Alles"' ) === true );
check( 'the label of the first button is a text: a ~name of the section reads its key in the language of the page, and a key written out too',
	collectionAttribute( collectionDraw( $appData, '[collection-filter by=".category" all="~all"][collection-list /services][text .slug][/collection-list][/collection-filter]', [ 'scope' => 'hero' ] ), 'data-all' ) === 'Alles zeigen'
	&& collectionAttribute( collectionDraw( collectionSite( 'en_US' ), '[collection-filter by=".category" all="~all"][collection-list /services][text .slug][/collection-list][/collection-filter]', [ 'scope' => 'hero' ] ), 'data-all' ) === 'Show everything'
	&& collectionAttribute( collectionDraw( $appData, '[collection-filter by=".category" all="/template/page-x/hero/all"][collection-list /services][text .slug][/collection-list][/collection-filter]' ), 'data-all' ) === 'Alles zeigen' );
check( 'a ~name that no section has is no label: the box is drawn bare, as for a filter with no label at all', str_contains( collectionDraw( $appData, '[collection-filter by=".category" all="~none"][collection-list /services][text .slug][/collection-list][/collection-filter]', [ 'scope' => 'hero' ] ), 'data-all="~none"' ) === false );

$cardsFiltered = collectionDraw( $appData, '[section-wrap][section-row][collection-filter by=".category"][collection /services sort="title" limit="2"][section-col look="card"][section-title .title][/section-col][/collection][/collection-filter][/section-row][/section-wrap]' );
check( 'cards in a row are filtered too: each card is in a box that carries its value, and the box of the filter is the only other thing in the row',
	preg_match_all( '/<div class="collection-item" data-collection-value="([^"]*)"><div class="section-col section-col--look-card">/', $cardsFiltered, $found ) === 2 && $found[1] === [ 'Maler', 'Fenster' ]
	&& str_starts_with( $cardsFiltered, '<section class="section-wrap"><div class="section-row"><div class="collection-filter" data-collection-filter ' ) === true );
check( 'a collection no filter asks for is drawn bare, and a table is filtered by its rows', str_contains( collectionDraw( $appData, '[collection /services limit="1"][text .title][/collection]' ), 'collection-item' ) === false
	&& substr_count( collectionDraw( $appData, '[collection-filter by=".category"][table head="off"][collection /services limit="3"][table-row][table-cell .title][/table-row][/collection][/table][/collection-filter]' ), '<tr data-collection-value="' ) === 3 );

$nested = collectionDraw( $appData, '[collection-filter by=".category"][collection-list /services limit="1" sort="title"][text .title][collection-list /tags][text .title][/collection-list][/collection-list][/collection-filter]' );
check( 'only the loops a filter holds directly are marked: a loop in one of their rows is the rows of its own type, and has no category', substr_count( $nested, 'data-collection-value=' ) === 1 );
$inner = collectionDraw( $appData, '[collection-filter by=".category"][collection-filter by=".title"][collection-list /tags][text .slug][/collection-list][/collection-filter][/collection-filter]' );
check( 'filters in filters: the nearest one asks, the one above it asks nothing of the loop below the other', preg_match_all( '/data-collection-value="([^"]*)"/', $inner, $found ) === 2 && $found[1] === [ 'Neu', 'Beliebt' ] && substr_count( $inner, 'data-collection-filter' ) === 2 );

// the order of the buttons: the sort of the kernel in the language of the page, whatever order the rows stand in
$ordered = collectionSite( 'de_DE', [
	'z1' => [ 'global' => [ 'category' => 'Zebra', 'price' => 12, 'date' => '2026-10-01', 'featured' => false ], 'de_DE' => [ 'title' => 'Aaa' ] ],
	'z2' => [ 'global' => [ 'category' => 'Ärzte', 'price' => 9, 'date' => '2026-10-02', 'featured' => false ], 'de_DE' => [ 'title' => 'Bbb' ] ],
] );
$drawn = collectionDraw( $ordered, '[collection-filter by=".category"][collection-list /services sort="-title"][text .title][/collection-list][/collection-filter]' );
preg_match_all( '/data-collection-value="([^"]*)"/', $drawn, $found );
$standing = array_values( array_unique( array_map( static fn( string $value ): string => html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), $found[1] ) ) );
$rows = array_map( static fn( string $value ): array => [ 'value' => $value ], $standing );
$kernel = array_column( \Nino\Elements::sortElements( $rows, 'value', 'de_DE' ), 'value' );
check( 'the buttons of a filter stand in the order the kernel sorts the values in, whatever order the rows stand in: what sortElements() answers for the language of the page', collectionOrder( $drawn ) === $kernel && $standing !== $kernel && count( $kernel ) === 6 );

if( extension_loaded( 'intl' ) === true )
	check( 'with intl a letter with an umlaut stands with its letter, Ärzte before Bau and Zebra last', collectionOrder( $drawn ) === [ 'Ärzte', 'Bau', 'Fenster', 'Maler', 'Metall', 'Zebra' ] );
else {

	echo "  --  - intl is not available here: the order of Ärzte before Zebra was NOT checked\n";
	check( 'without intl the values are sorted by their bytes, Ärzte after Zebra', collectionOrder( $drawn ) === [ 'Bau', 'Fenster', 'Maler', 'Metall', 'Zebra', 'Ärzte' ] );
}

check( 'two numbers are compared as numbers: 9 before 10, whatever the rows say', collectionOrder( collectionDraw( $ordered, '[collection-filter by=".price"][collection-list /services sort="-title"][text .title][/collection-list][/collection-filter]' ) ) === [ '5', '9', '10', '12', '15', '20', '30', '50' ] );
check( 'a filter that holds a table and a collection of cards says one order for both', collectionOrder( collectionDraw( $ordered, '[section-wrap][section-row][collection-filter by=".category"][collection /services sort="-title" limit="3"][section-col][text .title][/section-col][/collection][table head="off"][collection /services sort="title"][table-row][table-cell .title][/table-row][/collection][/table][/collection-filter][/section-row][/section-wrap]' ) ) === $kernel );
check( 'a filter that holds only a collection says the order of the values of its rounds: the list the filter reads is the one the loop of Basis marked', collectionOrder( collectionDraw( $ordered, '[collection-filter by=".category"][collection /services sort="-title"][text .title][/collection][/collection-filter]' ) ) === $kernel && $kernel !== [] );
$inner = collectionDraw( $ordered, '[collection-filter by=".category"][collection-list /services sort="title"][text .slug][/collection-list][collection-filter by=".price"][collection-list /services sort="-title"][text .slug][/collection-list][/collection-filter][collection-list /tags][text .slug][/collection-list][/collection-filter]' );
preg_match_all( '/data-order="([^"]*)"/', $inner, $found );
$orders = array_map( static fn( string $order ): array => (array) json_decode( html_entity_decode( $order, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), true ), $found[1] );
check( 'filters in filters each say their own order: the outer one the values of its own loops, the inner one those of its own - whichever of them is drawn first', count( $orders ) === 2 && $orders[0] === $kernel && $orders[1] === [ '5', '9', '10', '12', '15', '20', '30', '50' ] );

$ignored = ninoWarnings();
$noWords = collectionSite();
unset( $noWords['./nino/html/fills']['de_DE']['[[/feature/basis/filter/shown]]'] );
$bare = collectionDraw( $noWords, '[collection-filter by=".category"][collection-list /services limit="1" sort="title"][text .title][/collection-list][/collection-filter]' );
check( 'a filter with a word missing draws what it holds and no box: a button with no name is worse than none', str_contains( $bare, 'data-collection-filter' ) === false && str_contains( $bare, '<ul class="collection-list">' ) === true );
$none = [];
foreach( [ 'by=""', 'by="../x"', 'by="a b"', 'by=".1x"', 'by="ca\\"x"', 'by="[[title]]"', '' ] as $by )
	if( str_contains( collectionDraw( $appData, '[collection-filter '. $by. '][collection-list /services limit="1"][text .title][/collection-list][/collection-filter]' ), 'data-collection-filter' ) === true )
		$none[] = $by;
check( 'a filter that names no field - none, a path, a space, a leading digit, a quote, a fill - is no filter, and its children are drawn'. ( $none === [] ? '' : ' - '. implode( ' | ', $none ) ), $none === []
	&& str_contains( collectionDraw( $appData, '[collection-filter by="../x"][collection-list /services limit="1"][text .title][/collection-list][/collection-filter]' ), '<ul class="collection-list">' ) === true );
check( 'a filter with nothing in it is nothing, and a filter with a loop that has no element too', collectionDraw( $appData, '[collection-filter by=".category"][/collection-filter]' ) === ''
	&& collectionDraw( $appData, '[collection-filter by=".category"][collection-list /services query="category=Gibtsnicht"][text .title][/collection-list][/collection-filter]' ) === '' );

// --- D. group, part and token ----------------------------------------------------------------------

echo "\nD. The contract of group, part and token\n";

$ninoCss = (string) file_get_contents( $root. '/_nino/Nino.css' );
preg_match_all( '/^\s*(--(?:brand|page)-[a-z0-9-]+)\s*:/m', $ninoCss, $tokens );
$declaredTokens = array_unique( $tokens[1] );
$declared = $read['groups']['collection'];
$css = (string) file_get_contents( $featureDir. '/groups/collection/part/part.css' );
$problems = [];

if( $declared['part'] !== true || \Nino\Components::partProblems( $css, COLLECTION_COMPONENTS ) !== [] )
	$problems[] = 'the part breaks the rule of mixing: '. implode( '; ', \Nino\Components::partProblems( $css, COLLECTION_COMPONENTS ) );

if( is_array( $declared['label'] ) === false || isset( $declared['label']['de_DE'], $declared['label']['en_US'] ) === false )
	$problems[] = 'no name in both languages';

$per = [];
$plain = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
$firstRoot = preg_match( '/^\s*:root\s*\{([^}]*)\}/', $plain, $found ) === 1 ? $found[1] : '';

if( str_starts_with( ltrim( $plain ), ':root' ) === false )
	$problems[] = 'the part does not begin with :root';

foreach( $declared['tokens'] as $key => $groupToken ) {

	[ $component, $tokenName ] = explode( '.', $key );
	$per[$component] = ( $per[$component] ?? 0 ) + 1;

	if( in_array( $component, COLLECTION_COMPONENTS, true ) === false || $groupToken['token'] !== '--'. $component. '-'. $tokenName || in_array( $groupToken['kind'] ?? null, \Nino\Components::KINDS, true ) === false )
		$problems[] = $key. ': not a token of a component of the group, not its custom property, or not of a kind';

	// the default the kernel reports is the line the part sets in its first :root
	if( isset( $groupToken['default'] ) === false || preg_match( '/(?:^|[\s;])'. preg_quote( $groupToken['token'], '/' ). ':\s*'. preg_quote( (string) $groupToken['default'], '/' ). '\s*;/', $firstRoot ) !== 1 )
		$problems[] = $key. ': the default the kernel reports is not what the part sets';

	if( isset( $groupToken['label']['de_DE'], $groupToken['label']['en_US'] ) === false )
		$problems[] = $key. ': no label in both languages';

	if( preg_match_all( '/var\(\s*(--(?:brand|page)-[a-z0-9-]+)/', (string) ( $groupToken['default'] ?? '' ), $used ) > 0 )
		foreach( $used[1] as $usedToken )
			if( in_array( $usedToken, $declaredTokens, true ) === false )
				$problems[] = $key. ': the default reads '. $usedToken. ', which Nino.css does not set';
}

foreach( $per as $component => $count )
	if( $count > \Nino\Components::TOKENS )
		$problems[] = $component. ': more than '. \Nino\Components::TOKENS. ' tokens';

// what the part reads of the brand and of the page is set in Nino.css
preg_match_all( '/var\(\s*(--(?:brand|page)-[a-z0-9-]+)/', $css, $reads );

foreach( array_unique( $reads[1] ) as $token )
	if( in_array( $token, $declaredTokens, true ) === false )
		$problems[] = 'the part reads '. $token. ', which Nino.css does not set';

// every token the part sets is a token of its own components, and every token of the group is one the part sets
preg_match_all( '/(?:^|[\s;{])(--[a-z0-9-]+)\s*:/m', $firstRoot, $sets );
$groupTokens = array_column( $declared['tokens'], 'token' );

if( array_diff( $sets[1], $groupTokens ) !== [] || array_diff( $groupTokens, $sets[1] ) !== [] )
	$problems[] = 'the tokens of :root and the tokens of the group are not the same list';

check( 'the group: a name in both languages, tokens of its components with their custom property, a kind and a label in both, the default the kernel reports set in the part, at most the limit for a component, a part that keeps the rule of mixing and reads only what Nino.css sets'
	. ( $problems === [] ? '' : ' - '. implode( '; ', array_slice( $problems, 0, 4 ) ) ), $problems === [] && count( $declared['tokens'] ) === 5 );

// Mutations of the rule, in the suite: the check has to see a foreign class, a foreign token and an important - and an unknown key of a token, a component with more tokens than the limit
check( 'T3 sees a class that is no component of the group\'s, one of another feature\'s, a token that is none of the brand, the page or the group\'s - read or set -, an important, an @import and a url()',
	\Nino\Components::partProblems( $css. "\n.card { color: red; }", COLLECTION_COMPONENTS ) !== [] && \Nino\Components::partProblems( $css. "\n.section-col { color: red; }", COLLECTION_COMPONENTS ) !== []
	&& \Nino\Components::partProblems( $css. "\n.collection-list { color: var(--foreign-ink); }", COLLECTION_COMPONENTS ) !== [] && \Nino\Components::partProblems( $css. "\n.collection-list { --section-wrap-space: 1px; }", COLLECTION_COMPONENTS ) !== []
	&& \Nino\Components::partProblems( $css. "\n.collection-list { color: red !important; }", COLLECTION_COMPONENTS ) !== [] && \Nino\Components::partProblems( "@import 'x.css';\n". $css, COLLECTION_COMPONENTS ) !== []
	&& \Nino\Components::partProblems( $css. "\n.collection-list { background: url(x.png); }", COLLECTION_COMPONENTS ) !== [] && \Nino\Components::partProblems( $css. "\nbutton { color: red; }", COLLECTION_COMPONENTS ) !== [] );
$group = include $featureDir. '/groups/collection/group.php';
$six = $group;
$six['tokens']['collection-list.gap']['nope'] = 'x';
$seven = $group;
for( $more = 0; $more <= \Nino\Components::TOKENS; $more++ )
	$seven['tokens']['collection-list.more'. $more] = [ 'token' => '--collection-list-more'. $more, 'label' => 'x', 'kind' => 'space' ];
check( 'an unknown key of a token is refused, and so is a component with more tokens than the limit, and a token of a component that is in no such group', is_string( \Nino\Components::validateGroup( 'collection', $six, COLLECTION_COMPONENTS ) ) === true
	&& is_string( \Nino\Components::validateGroup( 'collection', $seven, COLLECTION_COMPONENTS ) ) === true && is_string( \Nino\Components::validateGroup( 'collection', $group, [ 'collection' ] ) ) === true
	&& is_array( \Nino\Components::validateGroup( 'collection', $group, COLLECTION_COMPONENTS ) ) === true );

// the tokens that let the rows flow into columns: their kinds, grid and options, the standard in the first :root rule, and the one rule that reads them
$cssBare = (string) preg_replace( '~/\*.*?\*/~s', '', $css );
$flat = static fn( string $text ): string => trim( (string) preg_replace( '/\s+/', ' ', $text ) );
$columns = $declared['tokens']['collection-list.columns'] ?? [];
$display = $declared['tokens']['collection-list.display'] ?? [];
check( 'the columns of a list are a number of one to two in steps of one, its flow a choice of the flex list and the block list, each labelled in both languages and with the standard the part sets in :root',
	( $columns['kind'] ?? '' ) === 'number' && [ $columns['min'] ?? null, $columns['max'] ?? null, $columns['step'] ?? null ] === [ 1, 2, 1 ] && ( $display['kind'] ?? '' ) === 'choice' && array_keys( $display['options'] ?? [] ) === [ 'flex', 'block' ]
	&& isset( $columns['label']['de_DE'], $columns['label']['en_US'], $display['label']['de_DE'], $display['label']['en_US'] ) === true
	&& str_contains( $flat( $firstRoot ), '--collection-list-columns: 1;' ) === true && str_contains( $flat( $firstRoot ), '--collection-list-display: flex;' ) === true
	&& count( array_filter( $display['options'] ?? [], static fn( array $option ): bool => isset( $option['de_DE'], $option['en_US'] ) === false ) ) === 0 );
preg_match( '/@media \(min-width: 768px\) \{(.*?)\n\}/s', $cssBare, $wide );
$wideBody = $flat( $wide[1] ?? '' );
$rowsGate = '@container style( --collection-list-display: block ) {';
$rowsAt = strpos( $wideBody, $rowsGate );
$listRule = $rowsAt === false ? '' : substr( $wideBody, 0, $rowsAt );
$rowsRule = $rowsAt === false ? '' : trim( substr( $wideBody, $rowsAt + strlen( $rowsGate ) ) );
// The column gap is worked out, not read: the expression is evaluated with the row gap, the space of the page and each count of columns, and has to give the row gap for one column and the space of the page for two
$gapOf = static function( int $count ) use ( $listRule ): ?float {
	if( preg_match( '/column-gap:\s*calc\(([^;]*)\);/', $listRule, $found ) !== 1 )
		return null;
	$sum = strtr( $found[1], [ 'var(--collection-list-columns)' => (string) $count, 'var(--collection-list-gap)' => '10', 'var(--page-space-5)' => '50' ] );
	return preg_match( '/^[\d\s().+*\/-]+$/', $sum ) === 1 ? (float) eval( 'return '. $sum. ';' ) : null;
};
check( 'from 768 px the list reads the flow as its display and the columns as its column count; the gap between columns is the row gap for one column and the space of the page for two; a row is kept whole and keeps the row gap below it only where the flow is the block',
	preg_match( '/^\.collection-list \{[^}]*display: var\(--collection-list-display\);[^}]*column-count: var\(--collection-list-columns\);[^}]*column-gap: calc\([^;]*\);[^}]*\}\s*$/', $listRule ) === 1
	&& $gapOf( 1 ) === 10.0 && $gapOf( 2 ) === 50.0
	&& preg_match( '/^\.collection-list-row \{[^}]*break-inside:\s*[a-z-]+;[^}]*margin-block-end: var\(--collection-list-gap\);[^}]*\} \}$/', $rowsRule ) === 1
	&& preg_match( '/@container[^{]*\{[^{}]*\.collection-list-row[^}]*break-inside/', $wideBody ) === 1 && preg_match( '/^[^@]*break-inside/', $wideBody ) === 0 );

// the part in the bundle
$bundle = $appData['/nino/html/assets']['/.cache/style.css'] ?? [];
check( 'the standard part is in the style bundle, once, as a file of the feature that is there', count( array_keys( $bundle, '/features/Basis/groups/collection/part/part.css', true ) ) === 1
	&& is_file( \Nino\Filesystem::path( $appData, '/features/Basis/groups/collection/part/part.css' ) ) === true );
$scripts = $appData['/nino/html/assets']['/.cache/script.js'] ?? [];
check( 'and the script of the filter is in the script bundle, once', count( array_keys( $scripts, '/features/Basis/assets/collection-filter.js', true ) ) === 1 );

$asked = new \ArrayObject();
$themed = ninoSandbox( 'basis-collection-theme' );
$sandboxes[] = ninoSandboxDir( $themed );
$themed['/nino/modules'] = [ '\\Nino\\Modules\\Basis' ];
\Nino\Callbacks::registerCallback( $themed, \Nino\Components::PARTS, static function( array &$appData, array $answer ) use ( $asked ): array {
	$asked[] = $answer;
	return $answer['group'] === 'collection' ? [ 'css' => '' ] + $answer : $answer;
} );
\Nino\Features::registerComponents( $themed );
\Nino\Features::registerParts( $themed );
check( 'a theme is asked for the part - the group, the feature and the file - and may take it away', array_values( array_filter( $asked->getArrayCopy(), static fn( array $answer ): bool => $answer['group'] === 'collection' ) ) === [ [ 'group' => 'collection', 'feature' => 'basis', 'css' => '/features/Basis/groups/collection/part/part.css' ] ]
	&& in_array( '/features/Basis/groups/collection/part/part.css', $themed['/nino/html/assets']['/.cache/style.css'] ?? [], true ) === false );

// the stylesheet's own rules: widths the catalogue answers to, and what a hidden row stays
// the one width the part asks for is a threshold of the catalogue (640, 768, 1024, 1280 px, min-width), and no other width is asked
preg_match_all( '/@media\s*([^{]*)\{/', $css, $queries );
$asked768 = array_values( array_filter( array_map( 'trim', $queries[1] ), static fn( string $query ): bool => $query !== 'print' ) );
check( 'the part asks for no width of the page but one threshold of the catalogue, from a width, and the print', count( $queries[1] ) === 2 && in_array( 'print', array_map( 'trim', $queries[1] ), true ) === true
	&& count( $asked768 ) === 1 && preg_match( '/^\(min-width:\s*(640|768|1024|1280)px\)$/', $asked768[0] ) === 1 );
check( 'a row the filter hides stays hidden: the row of a list sets no display of its own, and the box of a loop is the part of the loop in Basis (basis-smoke.php), the row of a table the part of the table (basis-table-smoke.php)', preg_match( '/\.collection-item/', $css ) === 0 && preg_match( '/\.collection-empty/', $css ) === 0
	&& preg_match( '/\.collection-list-row\s*\{[^}]*display\s*:/', $css ) === 0 && preg_match( '/table/', $css ) === 0 );
// A ring of the focus is 2 CSS px at least (WCAG 2.2 SC 2.4.13) and a target 24 px at least (SC 2.5.8), each read from what the rule says: the width of an outline of a style that draws, and a length of px or rem
$ruleOf = static fn( string $selector ): string => preg_match( '/(?:^|\})\s*'. preg_quote( $selector, '/' ). '\s*\{([^}]*)\}/', $css, $found ) === 1 ? $found[1] : '';
$lengthOf = static fn( string $value ): float => preg_match( '/^(\d*\.?\d+)(px|rem)$/', trim( $value ), $found ) === 1 ? (float) $found[1] * ( $found[2] === 'rem' ? 16 : 1 ) : 0.0;
$ringOf = static fn( string $body ): float => preg_match( '/(?:^|[\s;])outline:\s*(\S+)\s+(?:solid|dashed|dotted|double|groove|ridge|inset|outset)\s/', $body, $found ) === 1 ? $lengthOf( $found[1] ) : 0.0;
check( 'the buttons have a ring for the keyboard and a size above 24 px', $ringOf( $ruleOf( '.collection-filter-button:focus-visible' ) ) >= 2
	&& preg_match( '/(?:^|[\s;])min-height:\s*([^;]+);/', $ruleOf( '.collection-filter-button' ), $height ) === 1 && $lengthOf( $height[1] ) >= 24 );

// --- E. What must never be read ------------------------------------------------------------------------------

echo "\nE. What must never be read\n";

$ignored = ninoWarnings();
$big = str_repeat( 'Lorem ipsum [x] ', 65536 );
$hostile = collectionSite( 'de_DE', [ 'h1' => [
	'global'	=> [ 'category' => COLLECTION_HOSTILE, 'price' => 1, 'date' => '2026-12-01', 'featured' => true ],
	'de_DE'		=> [ 'title' => COLLECTION_HOSTILE, 'summary' => $big ],
] ] );
$one = 'query="date=2026-12-01"';

$least = [ 'cards' => 1000000, 'list' => 2000000, 'table' => 1000000, 'filter' => 1000 ];
foreach( [
	'cards'	=> '[collection /services '. $one. '][section-col look="card"][section-title .title][text .summary][/section-col][/collection]',
	'list'	=> '[collection-list /services '. $one. '][text .title][text .summary][html][[title]] [[category]] [[summary]][/html][/collection-list]',
	'table'	=> '[table][table-row][table-cell text="Titel"][table-cell][table-cell][/table-row][collection /services '. $one. '][table-row][table-cell .title][table-cell .summary][table-cell .category][/table-row][/collection][/table]',
	'filter'	=> '[collection-filter by=".category"][collection-list /services][text .title][/collection-list][/collection-filter]',
] as $label => $source ) {

	$drawn = collectionDraw( $hostile, $source );
	$text = str_replace( [ '&#91;', '&#93;', '&lt;', '&gt;', '&quot;', '&#039;' ], [ '[', ']', '<', '>', '"', "'" ], $drawn );

	check( $label. ': a field that spells a template, a fill, a token, a tag, a quote, a call, a null byte and a megabyte is text - nothing is read, nothing runs, the megabyte is there',
		str_contains( $drawn, 'TEMPLATE-WAS-READ' ) === false && str_contains( $drawn, 'COMPANYNAME' ) === false && str_contains( $drawn, '<script' ) === false && str_contains( $drawn, "\0" ) === false
		&& array_intersect( collectionDom( $drawn )[0], [ 'script', 'input', 'img' ] ) === [] && in_array( 'onload', collectionDom( $drawn )[1], true ) === false && substr_count( $text, 'alert(1)' ) >= 1 && substr_count( $text, '[template /templates/evil]' ) >= 1 && substr_count( $text, '[[/project/company/general/name]]' ) >= 1
		&& strlen( $drawn ) > $least[$label] );
}

$drawn = collectionDraw( $hostile, '[collection-filter by=".category"][collection-list /services '. $one. '][text .title][/collection-list][/collection-filter]' );
check( 'the value that marks a row is an attribute that nothing leaves: the quote, the angle brackets and the brackets of a call are entities, and the null byte is gone', preg_match( '/data-collection-value="([^"]*)"/', $drawn, $found ) === 1
	&& str_contains( $found[1], '&quot;&gt;&lt;script&gt;' ) === true && str_contains( $found[1], '[' ) === false && str_contains( $found[1], ']' ) === true && str_contains( $drawn, '"><script' ) === false && str_contains( $drawn, "\0" ) === false );
preg_match( '/data-collection-value="([^"]*)"/', $drawn, $first );
check( 'the order of the buttons is as safe as the values: the same text in a list that the script reads, no quote and no bracket of it left in the attribute, the null byte gone', collectionOrder( $drawn ) === [ html_entity_decode( $first[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ]
	&& preg_match( '/data-order="([^"]*)"/', $drawn, $order ) === 1 && str_contains( $order[1], '[' ) === false && str_contains( $order[1], "\0" ) === false && in_array( 'onload', collectionDom( $drawn )[1], true ) === false );
$longValue = collectionSite( 'de_DE', [ 'h2' => [ 'global' => [ 'category' => str_repeat( 'ä', 500 ). '<b>x</b>', 'price' => 1, 'date' => '2026-12-02', 'featured' => true ], 'de_DE' => [ 'title' => 'Lang' ] ] ] );
preg_match( '/data-collection-value="([^"]*)"/', collectionDraw( $longValue, '[collection-filter by=".category"][collection-list /services query="date=2026-12-02"][text .title][/collection-list][/collection-filter]' ), $found );
check( 'a value of the field that is long is cut at 120 characters', mb_strlen( html_entity_decode( $found[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) === 120 && str_contains( $found[1], '<' ) === false );

// what the call itself says: the text of an empty list, the caption of a table, the text of a cell of its head and the label of a filter
$source = '[collection-list /nothing empty="'. addcslashes( COLLECTION_HOSTILE, '"\\' ). '"][text .title][/collection-list]'
	. '[table caption="'. addcslashes( COLLECTION_HOSTILE, '"\\' ). '"][table-row][table-cell text="'. addcslashes( COLLECTION_HOSTILE, '"\\' ). '"][/table-row][collection /services '. $one. '][table-row][table-cell .title][/table-row][/collection][/table]'
	. '[collection-filter by=".category" all="'. addcslashes( COLLECTION_HOSTILE, '"\\' ). '"][collection-list /services][text .title][/collection-list][/collection-filter]';
$drawn = collectionDraw( $hostile, $source );
check( 'the text of an empty list, a caption, a cell of the head of a table and the label of a filter are text: no call of them is read, no tag or quote of them is one - the fill of the site in them is the site\'s own word, put in as in any attribute',
	str_contains( $drawn, 'TEMPLATE-WAS-READ' ) === false && str_contains( $drawn, '<script' ) === false && str_contains( $drawn, "\0" ) === false && str_contains( $drawn, '<input' ) === false
	&& array_intersect( collectionDom( $drawn )[0], [ 'script', 'input', 'img' ] ) === [] && in_array( 'onload', collectionDom( $drawn )[1], true ) === false && substr_count( $drawn, '&lt;script&gt;alert(1)&lt;/script&gt;' ) >= 4 && substr_count( $drawn, 'COMPANYNAME' ) >= 4 );
check( 'and the text of a key that holds them is text as well', str_contains( collectionDraw( $hostile, '[collection /nothing empty="/template/page-x/hero/evil"][text .title][/collection]' ), '<script' ) === false );

// a query, a sort and a type of elements that are none
$ignored = ninoWarnings();
$unsorted = collectionBoth( $appData, '' )[1];
check( 'a query whose field is none that is a field - or that is read as something else - selects nothing: a field the type has none of, a quote, a slash, an empty key, no =, a tab, a tag',
	collectionSlugs( collectionDraw( $appData, '[collection /services query="nofield=1"][text .slug][/collection]' ) ) === []
	&& collectionDraw( $appData, '[collection /services query="category=Bau&x\\"y=1"][text .slug][/collection]' ) === '' && collectionDraw( $appData, '[collection /services query="category=Bau&../x=1"][text .slug][/collection]' ) === ''
	&& collectionDraw( $appData, '[collection /services query="=1"][text .slug][/collection]' ) === '' && collectionDraw( $appData, '[collection /services query="category"][text .slug][/collection]' ) === ''
	&& collectionDraw( $appData, '[collection /services query="category=Bau&"][text .slug][/collection]' ) === '' && collectionDraw( $appData, "[collection /services query=\"category=Bau\t\"][text .slug][/collection]" ) === ''
	&& collectionDraw( $appData, '[collection /services query="<script>=1"][text .slug][/collection]' ) === '' && collectionDraw( $appData, '[collection /services query="category=Bau&[[/x/y/z/w]]=1"][text .slug][/collection]' ) === '' );
check( '...and a query that cannot be read never selects more than it was written to: the field a pair is dropped for is never one that narrows', collectionDraw( $appData, '[collection /services query="featured=1&nofield"][text .slug][/collection]' ) === ''
	&& collectionSlugs( collectionDraw( $appData, '[collection /services query="category=Bau" sort="title"][text .slug][/collection]' ) ) !== [] );
check( 'a query of a thousand characters or more is none, and one below it is read', collectionDraw( $appData, '[collection /services query="'. str_repeat( 'category=Bau&', 80 ). 'category=Bau"][text .slug][/collection]' ) === ''
	&& collectionSlugs( collectionDraw( $appData, '[collection /services query="'. str_repeat( 'category=Bau&', 5 ). 'category=Bau"][text .slug][/collection]' ) ) !== [] );
check( 'a sort that holds a character a field has none of is no sort - not a failure: the elements come as they are -, and a field that does not exist sorts nothing',
	collectionSlugs( collectionDraw( $appData, '[collection /services sort="title; DROP"][text .slug][/collection]' ) ) === $unsorted && collectionSlugs( collectionDraw( $appData, '[collection /services sort="../../x"][text .slug][/collection]' ) ) === $unsorted
	&& collectionSlugs( collectionDraw( $appData, '[collection /services sort="<script>"][text .slug][/collection]' ) ) === $unsorted
	&& collectionSlugs( collectionDraw( $appData, "[collection /services sort=\"title\t\"][text .slug][/collection]" ) ) === $unsorted && collectionSlugs( collectionDraw( $appData, '[collection /services sort="title"][text .slug][/collection]' ) ) !== $unsorted && collectionSlugs( collectionDraw( $appData, '[collection /services sort="__proto__,constructor"][text .slug][/collection]' ) ) === $unsorted
	&& collectionSlugs( collectionDraw( $appData, '[collection /services sort="nofield"][text .slug][/collection]' ) ) === $unsorted && collectionSlugs( collectionDraw( $appData, '[collection /services sort="'. str_repeat( 'a', 300 ). '"][text .slug][/collection]' ) ) === $unsorted
	&& collectionSlugs( collectionDraw( $appData, '[collection /services sort="-price,title"][text .slug][/collection]' ) ) === collectionBoth( $appData, 'sort="-price,title"' )[0] );

$ignored = ninoWarnings();
$none = [];
foreach( [ '/../../private/config', '/services/../tags', '/services/..', '/..', '/services/', 'services', '/Services', '/services/s1', '//services', '/services%2f..', '/[[/x/y/z/w]]', '/'. str_repeat( 'a', 100 ), '/1services', '/.hidden', '\\services', "/services\0" ] as $uri )
	foreach( [ 'collection' => '[collection '. $uri. '][text .slug][/collection]', 'collection-list' => '[collection-list '. $uri. '][text .slug][/collection-list]', 'table' => '[table head="off"][collection '. $uri. '][table-row][table-cell .slug][/table-row][/collection][/table]' ] as $loop => $source )
		if( preg_match( '/<(?:li|tr|td|p|div)\b/', collectionDraw( $appData, $source ) ) === 1 )
			$none[] = $loop. ' '. $uri;
check( 'a type of elements that is none - a way up, a way in, an element, no slash, a capital, a fill, a null byte - draws no element: where the call is no call, the page shows what is written'. ( $none === [] ? '' : ' - '. implode( ' | ', $none ) ), $none === [] );
$late = ninoWarnings();
check( '...and the type file is never asked for - the kernel has no notice to say - while the loop says, once for each of the calls, that the type is none', count( array_filter( $late, static fn( string $note ): bool => str_contains( $note, 'Invalid element php file' ) ) ) === 0
	&& count( array_filter( $late, static fn( string $note ): bool => str_starts_with( $note, 'Elements: the type of elements' ) ) ) >= 1 );
check( 'a limit and an offset that are no numbers, or are out of bounds, are the default or the bound', count( collectionSlugs( collectionDraw( $appData, '[collection /services limit="abc"][text .slug][/collection]' ) ) ) === 8
	&& count( collectionSlugs( collectionDraw( $appData, '[collection /services limit="-3"][text .slug][/collection]' ) ) ) === 8 && count( collectionSlugs( collectionDraw( $appData, '[collection /services limit="99999999999"][text .slug][/collection]' ) ) ) === 8
	&& count( collectionSlugs( collectionDraw( $appData, '[collection /services offset="-3"][text .slug][/collection]' ) ) ) === 8 && count( collectionSlugs( collectionDraw( $appData, '[collection /services offset="2" limit="1"][text .slug][/collection]' ) ) ) === 1 );

// the pieces of a loop drawn where there is no loop: no element, no field
check( 'the fields of a loop are read where there is a loop and nowhere else: a .field outside draws nothing', collectionDraw( $appData, '[text .title]' ) === '' && collectionDraw( $appData, '[collection-list /services limit="1"][text .nofield][/collection-list]' ) === '<ul class="collection-list"><li class="collection-list-row"></li></ul>' );

// a table in a loop: its headings are drawn with no element, and a column reads the field of its own type and not the one of the loop round it
$inLoop = collectionDraw( $appData, '[collection-list /services limit="1" sort="title"][table][table-row][table-cell text="Name"][table-cell text="Kategorie"][/table-row][collection /tags sort="title"][table-row][table-cell .title][table-cell .category][/table-row][/collection][/table][/collection-list]' );
check( 'a table inside a loop has its headings as headings, and a column of a field the inner type has none of is empty, whatever the outer element holds', str_contains( $inLoop, '<thead><tr class="table-row"><th class="table-cell" scope="col">Name</th><th class="table-cell" scope="col">Kategorie</th></tr></thead>' ) === true
	&& str_contains( $inLoop, '<td class="table-cell">Beliebt</td><td class="table-cell"></td>' ) === true && str_contains( $inLoop, 'Maler' ) === false );
$outer = collectionDraw( $appData, '[collection-filter by=".category"][collection-filter by="../x"][collection-list /tags][text .slug][/collection-list][/collection-filter][/collection-filter]' );
check( 'a filter that names no field takes the loops below it from the filter above it: they are marked by no one', str_contains( $outer, 'data-collection-value' ) === false && substr_count( $outer, 'data-collection-filter' ) === 1 );
$limits = [ 'limit' => 10000, 'offset' => 1000000 ];
$bounded = [];
foreach( [ 'collection', 'collection-list' ] as $name )
	foreach( $limits as $attribute => $max )
		if( $schemas[$name]['attributes'][$attribute]['min'] !== 0 || $schemas[$name]['attributes'][$attribute]['max'] !== $max )
			$bounded[] = $name. ' '. $attribute;
check( 'limit and offset are whole numbers from 0, a limit up to 10000 and an offset up to a million, on each of the two loops'. ( $bounded === [] ? '' : ' - '. implode( ', ', $bounded ) ), $bounded === [] );

// an id in a loop: no component of a loop carries one - it would stand once for each element - and a ~name there reads the section round the loop
\Nino\Html::addFills( $appData, [ '/template/page-x/card/title' => 'TITLE-OF-THE-CARD', '/template/page-x/outer/title' => 'TITLE-OUTSIDE', '/template/page-x/top/title' => 'TITLE-OUTSIDE' ], 'de_DE' );
$ids = collectionDraw( $appData, '[section-row][collection /services limit="3"][section-col id="card" look="card"][section-title ~title][/section-col][/collection][/section-row]', [ 'scope' => 'outer' ] );
check( 'a component with an id in a loop is drawn with none, for each element, and its ~name reads the section outside the loop', substr_count( $ids, ' id=' ) === 0 && substr_count( $ids, 'TITLE-OUTSIDE' ) === 3 && str_contains( $ids, 'TITLE-OF-THE-CARD' ) === false );
$ids = collectionDraw( $appData, '[section-wrap id="top"][section-row][collection-list /services limit="2"][collection /tags][section-col id="deep" size="50"][section-title ~title id="deeper"][/section-col][/collection][/collection-list][/section-row][/section-wrap]', [ 'scope' => 'outer' ] );
check( 'in loops in loops no id is left, at any depth - and the id of what stands outside every loop is still its own', substr_count( $ids, ' id="' ) === 1 && str_contains( $ids, '<section id="top"' ) === true && substr_count( $ids, 'TITLE-OUTSIDE' ) === 4 );
check( 'a loop that holds a section-wrap with an id draws no id either, and nor does a column three levels down', substr_count( collectionDraw( $appData, '[collection /services limit="2"][section-wrap id="s"][section-row][section-col][text .title][/section-col][/section-row][/section-wrap][/collection]' ), ' id=' ) === 0
	&& substr_count( collectionDraw( $appData, '[collection /services limit="2"][section-wrap][section-row][section-col id="c"][text .title][/section-col][/section-row][/section-wrap][/collection]' ), ' id=' ) === 0 );

// the token that tells a loop which field a filter asks for is no textfill: no text of a page reads it
$leak = collectionDraw( $appData, '[collection-filter by=".category"][html]X[[.filter]]Y[/html][collection-list /services limit="1"][text .title][/collection-list][/collection-filter]' );
check( 'what a filter tells the loops below it is read by no textfill: a page that writes the token or its key gets text', str_contains( $leak, 'category' ) === false && str_contains( $leak, 'X[[.filter]]Y' ) === true );

// lang: only a field that is per language can be a text of another language, and only where the element took one
$lang = collectionSite( 'en_US', [ 'm1' => [ 'global' => [ 'category' => 'Mix', 'price' => 5, 'date' => '2026-09-01', 'featured' => false ], 'de_DE' => [ 'title' => 'Mix de', 'summary' => 'Zusammenfassung' ], 'en_US' => [ 'title' => 'Mix en' ] ] ] );
$cells = collectionDraw( $lang, '[table head="off"][collection /services query="category=Mix"][table-row][table-cell .category][table-cell .price][table-cell .summary][/table-row][/collection][/table]' );
check( 'a cell has a lang where its field is per language and the element took text from another one - and the number and the category of the element have none', str_contains( $cells, '<td class="table-cell">Mix</td><td class="table-cell table-cell--number">5</td><td class="table-cell" lang="de-DE">Zusammenfassung</td>' ) === true );
check( 'an element with all its text in the language of the page has no lang on any cell', str_contains( collectionDraw( $lang, '[table head="off"][collection /services query="category=Metall"][table-row][table-cell .title][table-cell .price][/table-row][/collection][/table]' ), 'lang=' ) === false );

// lang for each field: the title is English and the summary German on the page in English - the title has no lang, the summary has
$mixed = collectionDraw( $lang, '[table head="off"][collection /services query="category=Mix"][table-row][table-cell .title][table-cell .summary][table-cell .category][/table-row][/collection][/table]' );
check( 'an English title and a German summary on the page in English: the title has no lang, the summary lang="de-DE", the category none', str_contains( $mixed, '<td class="table-cell">Mix en</td><td class="table-cell" lang="de-DE">Zusammenfassung</td><td class="table-cell">Mix</td>' ) === true
	&& substr_count( $mixed, 'lang=' ) === 1 );
$only = collectionDraw( $lang, '[table head="off"][collection /services query="category=Bau" sort="title"][table-row][table-cell .title][table-cell .summary][/table-row][/collection][/table]' );
check( 'an element that exists in German only has the lang on both of its cells, and the elements beside it on none', str_contains( $only, '<td class="table-cell" lang="de-DE">Nur deutsch</td><td class="table-cell" lang="de-DE">Kein englischer Text</td>' ) === true && substr_count( $only, 'lang=' ) === 2 );
// lang of a row: the element as a whole - what is not the page's language in every text it has
$rows = collectionDraw( $lang, '[collection-list /services query="category=Bau" sort="title"][text .title][/collection-list]' );
check( 'a row of a list has the lang of the element where all its text is from another language: the element in German only has it, the elements in the language of the page have none',
	str_contains( $rows, '<li class="collection-list-row" lang="de-DE"><div class="text">Nur deutsch</div></li>' ) === true && substr_count( $rows, 'lang=' ) === 1 && substr_count( $rows, '<li class="collection-list-row"><div class="text">' ) === 3 );
check( 'an element with one field of its own language and another from the other has no lang on its row - the cells name the language of each field -, and the page in German and a loop that draws no row have none',
	str_contains( collectionDraw( $lang, '[collection-list /services query="category=Mix"][text .title][/collection-list]' ), 'lang=' ) === false
	&& str_contains( collectionDraw( $appData, '[collection-list /services][text .title][/collection-list]' ), 'lang=' ) === false
	&& str_contains( collectionDraw( $lang, '[collection /services query="category=Bau"][text .title][/collection]' ), 'lang=' ) === false
	&& str_contains( collectionDraw( $lang, '[collection-filter by=".category"][collection /services query="category=Bau"][text .title][/collection][/collection-filter]' ), 'lang=' ) === false
	&& str_contains( collectionDraw( $lang, '[collection-filter by=".category"][collection-list /services query="category=Bau" sort="title"][text .title][/collection-list][/collection-filter]' ), '<li class="collection-list-row" lang="de-DE" data-collection-value="Bau">' ) === true );
$langOf = new ReflectionMethod( \Nino\Modules\Elements::class, '_lang' );
$model = [ 'title' => [ 'locale' => true ], 'summary' => [ 'locale' => true ], 'price' => [] ];
check( 'a row has a lang only where one language gave all the text: two languages, a field with no text of its own and no field taken give none',
	$langOf->invoke( null, [ 'title' => 'a', 'summary' => 'b', '.langs' => [ 'title' => 'de-DE', 'summary' => 'fr-FR' ] ], $model ) === ''
	&& $langOf->invoke( null, [ 'title' => 'a', 'summary' => '', '.langs' => [ 'title' => 'de-DE' ] ], $model ) === 'de-DE'
	&& $langOf->invoke( null, [ 'title' => 'a', 'summary' => 'b', '.langs' => [] ], $model ) === '' );
check( 'on the page in German the same elements have no lang at all', str_contains( collectionDraw( $appData, '[table head="off"][collection /services query="category=Mix"][table-row][table-cell .title][table-cell .summary][/table-row][/collection][/table]' ), 'lang=' ) === false
	&& str_contains( collectionDraw( $appData, '[table head="off"][collection /services][table-row][table-cell .title][table-cell .summary][/table-row][/collection][/table]' ), 'lang=' ) === false );

// what a user of the feature writes: the fields of the element in the attributes of what it holds, and the picture of an image field
$buttons = collectionDraw( $appData, '[collection /services sort="title" limit="2"][button href="/leistungen/[[.slug]]" text="Mehr zu [[title]]"][/collection]' );
check( 'a button in a collection has the slug of its element in its link and the title in its text, one for each element', $buttons === '<a class="button" href="/leistungen/s5">Mehr zu Farbe</a><a class="button" href="/leistungen/s3">Mehr zu Glas</a>' );
$spelled = collectionDraw( $hostile, '[collection /services '. $one. '][button href="/x/[[title]]" text="Mehr zu [[title]]"][button href="[[category]]" text="[[category]]"][/collection]' );
[ $spelledElements, $spelledAttributes ] = collectionDom( $spelled );
$spelledText = str_replace( [ '&#91;', '&lt;', '&gt;', '&quot;', '&#039;' ], [ '[', '<', '>', '"', "'" ], $spelled );
check( 'a field that spells a call, a fill, a tag, a quote and a null byte is text in the link and the text of a button: nothing is read, no element and no attribute comes of it',
	array_diff( $spelledElements, [ 'html', 'body', 'a', 'span' ] ) === [] && array_diff( $spelledAttributes, [ 'class', 'href' ] ) === [] && str_contains( $spelled, 'TEMPLATE-WAS-READ' ) === false && str_contains( $spelled, 'COMPANYNAME' ) === false
	&& str_contains( $spelled, "\0" ) === false && substr_count( $spelledText, '[template /templates/evil]' ) >= 2 && substr_count( $spelledText, 'alert(1)' ) >= 3 );
$scheme = collectionSite( 'de_DE', [ 'j1' => [ 'global' => [ 'category' => 'javascript:alert(1)', 'price' => 1, 'date' => '2026-12-03', 'featured' => true ], 'de_DE' => [ 'title' => 'J' ] ] ] );
check( 'a field that is a script address is no link: the button is drawn without one', collectionDraw( $scheme, '[collection /services query="date=2026-12-03"][button href="[[category]]" text="Go"][/collection]' ) === '<span class="button">Go</span>' );

$pictures = collectionSite();
collectionType( $pictures, 'team', [ 'title' => [ 'type' => 'string', 'locale' => true ], 'photo' => [ 'type' => 'image', 'alt' => 'photoAlt' ], 'photoAlt' => [ 'type' => 'string', 'locale' => true ] ],
	[ 't1' => [ 'photo' => 'elements/team/anna.jpg' ], 't2' => [ 'photo' => '' ], 't3' => [ 'photo' => '../private/key.jpg' ], 't4' => [ 'photo' => '/etc/passwd' ] ],
	[ 'de_DE' => [ 't1' => [ 'title' => 'Anna', 'photoAlt' => 'Anna "A" <b>' ], 't2' => [ 'title' => 'Ben' ], 't3' => [ 'title' => 'Cem' ], 't4' => [ 'title' => 'Dora' ] ] ] );
$team = collectionDraw( $pictures, '[collection /team sort="title"][image .photo][/collection]' );
check( 'an image of the field of each element in a collection: the file the field holds, the alt text of the field the model names - escaped - and nothing for an element with no file, one that climbs and one that is absolute',
	$team === '<figure class="image"><img src="/public/images/elements/team/anna.jpg" alt="Anna &quot;A&quot; &lt;b&gt;" loading="lazy" decoding="async"></figure>' );
check( 'the same in a list, and with the title of the element as the alt text of the call', collectionDraw( $pictures, '[collection-list /team sort="title" limit="1"][image .photo alt="[[title]]"][/collection-list]' )
	=== '<ul class="collection-list"><li class="collection-list-row"><figure class="image"><img src="/public/images/elements/team/anna.jpg" alt="Anna" loading="lazy" decoding="async"></figure></li></ul>' );

// a cell writes a value as the formatters of the kernel do, in the language of the page
$schemaAs = $schemas['table-cell']['attributes']['as'];
check( 'the formatters of the kernel are the options of as: the empty word and each of them by name', $schemaAs['class'] === false && $schemaAs['default'] === '' && array_diff( [ '', 'number', 'currency', 'percent', 'date', 'date-long', 'datetime', 'time' ], $schemaAs['options'] ) === [] );
$formats = [];
foreach( [ 'de_DE', 'en_US' ] as $language ) {

	$site = collectionSite( $language );
	$cell = static fn( string $source ): string => collectionDraw( $site, $source );
	$formats[$language] = [ $cell( '[table head="off"][collection /services query="category=Maler"][table-row][table-cell .price as="currency"][/table-row][/collection][/table]' ), \Nino\Format::currency( $site, 5 ), $cell( '[table head="off"][collection /services query="category=Maler"][table-row][table-cell .date as="date"][/table-row][/collection][/table]' ), \Nino\Format::date( $site, '2026-05-01' ) ];
}
check( 'a cell with as writes the price and the date as the language of the page does - German and English differ - and a price is a number, set to the right', $formats['de_DE'][1] !== $formats['en_US'][1] && $formats['de_DE'][3] !== $formats['en_US'][3]
	&& str_contains( $formats['de_DE'][0], '<td class="table-cell table-cell--number">'. htmlspecialchars( (string) $formats['de_DE'][1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</td>' ) === true
	&& str_contains( $formats['en_US'][0], '>'. htmlspecialchars( (string) $formats['en_US'][1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</td>' ) === true
	&& str_contains( $formats['de_DE'][2], '>'. $formats['de_DE'][3]. '</td>' ) === true && str_contains( $formats['en_US'][2], '>'. $formats['en_US'][3]. '</td>' ) === true );
check( 'a value the formatter cannot read, and a formatter nobody has, show the value as it is', str_contains( collectionDraw( $appData, '[table head="off"][collection /services query="category=Maler"][table-row][table-cell .title as="number"][table-cell .price as="nonsense"][/table-row][/collection][/table]' ), '<td class="table-cell">Farbe</td><td class="table-cell table-cell--number">5</td>' ) === true );

// the budget of a request: the rounds of all the loops together
$reflection = new \ReflectionClassConstant( '\\Nino\\Modules\\Elements', 'ROUNDS' );
$many = collectionSite();
$rows = [];
for( $i = 0; $i < 30; $i++ )
	$rows['r'. $i] = [ 'title' => 'R'. $i ];
collectionType( $many, 'many', [ 'title' => [ 'type' => 'string', 'locale' => true ] ], [ 'r0' => [] ] + array_map( static fn( array $row ): array => [], $rows ), [ 'de_DE' => $rows ] );
$ignored = ninoWarnings();
collectionDraw( $many, '[collection /services][text .slug][/collection]' );
check( 'a request below the budget draws every round and says nothing', ( $many['./nino/loop/rounds'] ?? 0 ) === 8 && ninoWarnings() === [] && $reflection->getValue() === 20000 );
$deep = collectionDraw( $many, '[collection-list /many][collection-list /many][collection-list /many][text .slug][/collection-list][/collection-list][/collection-list]' );
$said = ninoWarnings();
check( 'three loops of 30 inside each other would be 27930 rounds: they draw 20000 rounds, no more, and say so once as a warning', $many['./nino/loop/rounds'] === 20000 && count( $said ) === 1 && str_contains( $said[0], '20000' ) === true );
check( '...the budget is that of the outermost loop: a loop beside it draws its rounds, and the warning is not said twice', substr_count( collectionDraw( $many, '[collection /many][text .slug][/collection]' ), '<div class="text">' ) === 30 && ninoWarnings() === [] && strlen( $deep ) > 1000 );
$noisy = collectionSite();
collectionType( $noisy, 'many', [ 'title' => [ 'type' => 'string', 'locale' => true ] ], [ 'r0' => [] ] + array_map( static fn( array $row ): array => [], $rows ), [ 'de_DE' => $rows ] );
for( $i = 0; $i < 25; $i++ )
	collectionDraw( $noisy, '[collection /many sort="t'. $i. '!" limit="1"][text .slug][/collection]' );
$ignored = ninoWarnings();
collectionDraw( $noisy, '[collection-list /many][collection-list /many][collection-list /many][text .slug][/collection-list][/collection-list][/collection-list]' );
$said = ninoWarnings();
check( '...and a request that has said its twenty things still says that a loop ran out of rounds', count( $said ) === 1 && str_contains( $said[0], '20000' ) === true );

// one budget for all the loops inside each other, whichever of the three components they are: 150 x 150 would be 22500 rounds - the
// 150 rounds of the outer loop are counted with the ones inside it, so 19850 are left for the innermost
$bigRows = [];
for( $i = 0; $i < 150; $i++ )
	$bigRows['b'. $i] = [ 'title' => 'B'. $i ];
$mixed = [];
foreach( [
	'a collection with a list in it' => [ '[collection /big][collection-list /big][text .slug][/collection-list][/collection]', '<li class="collection-list-row">' ],
	'a list with a collection in it' => [ '[collection-list /big][collection /big][text .slug][/collection][/collection-list]', '<div class="text">' ],
	'a collection with a table in it' => [ '[collection /big][table head="off"][collection /big][table-row][table-cell .slug][/table-row][/collection][/table][/collection]', '<tr class="table-row">' ],
] as $what => [ $source, $inner ] ) {

	$big = collectionSite();
	collectionType( $big, 'big', [ 'title' => [ 'type' => 'string', 'locale' => true ] ], array_map( static fn( array $row ): array => [], $bigRows ), [ 'de_DE' => $bigRows ] );
	$ignored = ninoWarnings();
	$drawn = substr_count( collectionDraw( $big, $source ), $inner );
	$said = ninoWarnings();
	$mixed[$what] = [ $drawn, $big['./nino/loop/rounds'] ?? null, count( $said ), count( $said ) === 1 && str_contains( $said[0], '20000' ) === true ];
}
check( 'loops of the three components inside each other have one budget: 150 x 150 would be 22500 rounds, they draw 20000 rounds with the outer ones, 19850 of the innermost, and say so once - '. json_encode( $mixed ),
	array_filter( $mixed, static fn( array $result ): bool => $result[0] === 19850 && $result[1] === 20000 && $result[3] === true ) === $mixed );

// what a loop that draws less than it was written to says: once for each place, and at most twenty things
$notes = collectionSite();
$ignored = ninoWarnings();
foreach( [ '[collection /services/x][text .slug][/collection]', '[collection /services/x][text .slug][/collection]', '[collection /services query="a"][text .slug][/collection]', '[collection /services sort="a;b"][text .slug][/collection]', '[collection /services sort="a;b"][text .slug][/collection]' ] as $source )
	collectionDraw( $notes, $source );
$said = ninoWarnings();
check( 'a type that is none, a query that cannot be read and a sort that is not one are said in the log - once for each place, not for each call', count( $said ) === 3 && str_contains( $said[0], 'the type of elements "/services/x"' ) === true && str_contains( $said[1], 'query "a"' ) === true && str_contains( $said[2], 'sort "a;b"' ) === true );
for( $i = 0; $i < 30; $i++ )
	collectionDraw( $notes, '[collection /services sort="a;'. $i. '"][text .slug][/collection]' );
check( 'and at most twenty things in a request', count( ninoWarnings() ) === 17 );
$notes = collectionSite();
$ignored = ninoWarnings();
collectionDraw( $notes, '[collection /services sort="ä;'. str_repeat( 'x', 200 ). '"][text .slug][/collection]' );
$said = ninoWarnings();
check( 'what a note shows of a value is printable and short', count( $said ) === 1 && str_contains( $said[0], 'sort "??;x' ) === true && strlen( $said[0] ) < 260 && preg_match( '/[^\x20-\x7E]/', $said[0] ) === 0 );

// a table without a caption is drawn and says nothing; with one the box is named by it
$tables = collectionSite();
$ignored = ninoWarnings();
$one = collectionDraw( $tables, '[table head="off"][collection /services limit="1"][table-row][table-cell .title][/table-row][/collection][/table]' );
collectionDraw( $tables, '[table head="off"][collection /services limit="1"][table-row][table-cell .title][/table-row][/collection][/table]' );
$said = ninoWarnings();
$two = collectionDraw( $tables, '[table caption="A" head="off"][collection /services limit="1"][table-row][table-cell .title][/table-row][/collection][/table][table caption="B" head="off"][collection /services limit="1"][table-row][table-cell .title][/table-row][/collection][/table]' );
preg_match_all( '/aria-labelledby="([^"]*)"[^>]*><table class="table"><caption class="table-caption" id="([^"]*)">/', $two, $found );
check( 'a table with no caption has the word of the feature for a name and nothing is said; with a caption the box is named by it, and two tables have two ids', str_contains( $one, 'aria-label="'. $basisDe['[[/feature/basis/table/label]]']. '"' ) === true && $said === []
	&& count( $found[1] ) === 2 && $found[1] === $found[2] && $found[1][0] !== $found[1][1] );

// the text of an empty list and the caption are what the register hands over: no bracket of them is changed
check( 'a text with brackets in it is shown as it is written', collectionDraw( $appData, '[collection /nothing empty="a [b] c"][text .slug][/collection]' ) === '<p class="collection-empty">a [b] c</p>'
	&& str_contains( collectionDraw( $appData, '[table caption="a [b] c" head="off"][collection /services limit="1"][table-row][table-cell .title][/table-row][/collection][/table]' ), '<caption class="table-caption" id="table-' ) === true );
$ignored = ninoWarnings();

// the part: a long value is a button that wraps and never wider than its row, a row keeps its marker where a reset takes it, and paper shows every row
check( 'a button wraps a long word and is never wider than its row; a row of a list takes the marker of its list', preg_match( '/\.collection-filter-button\s*\{[^}]*max-width:\s*100%;[^}]*overflow-wrap:\s*anywhere;[^}]*text-align:\s*start/', $css ) === 1
	&& preg_match( '/\.collection-list-row\s*\{[^}]*list-style:\s*inherit/', $css ) === 1 );
preg_match( '/@media print\s*\{(.*)\}\s*$/s', $css, $print );
check( 'on paper every row is shown - the row of a list that a filter hides too - and the buttons and the status are not', isset( $print[1] ) === true && preg_match( '/\.collection-item/', $print[1] ) === 0
	&& preg_match( '/\.collection-list-row\[hidden\]\s*\{\s*display:\s*list-item/', $print[1] ) === 1
	&& preg_match( '/\.collection-filter-nav,\s*\.collection-filter-status\s*\{\s*display:\s*none/', $print[1] ) === 1 );

// --- F. The script of the filter ---------------------------------------------------------------------------------

echo "\nF. The script of the filter\n";

$script = (string) file_get_contents( $featureDir. '/assets/collection-filter.js' );
check( 'the script is small and asks nothing of the network or the page\'s markup: no request, no eval, no markup written, no storage, no dependency', strlen( $script ) < 4096
	&& preg_match( '/\b(?:fetch|XMLHttpRequest|eval|localStorage|sessionStorage|document\.write|importScripts|WebSocket|sendBeacon)\b|innerHTML|outerHTML|insertAdjacentHTML|new Function|require\(|import\s/', $script ) === 0 );
check( 'the script uses let and const and no var, and its row of buttons is a group and no landmark', preg_match( '/\bvar\b/', $script ) === 0 && preg_match( '/createElement\( \'nav\' \)/', $script ) === 0 && str_contains( $script, "'role', 'group'" ) === true );
check( 'it makes a button of a name that is text, says the state with aria-pressed and the count in a status, and hides rows with the attribute hidden', str_contains( $script, 'textContent' ) === true && str_contains( $script, 'aria-pressed' ) === true
	&& str_contains( $script, "'role', 'status'" ) === true && str_contains( $script, '.hidden' ) === true && str_contains( $script, 'data-collection-value' ) === true );

$node = function_exists( 'shell_exec' ) === true ? trim( (string) @shell_exec( 'command -v node 2>/dev/null' ) ) : '';

if( $node === '' || function_exists( 'exec' ) === false )
	echo "  --  - node is not available here: basis-collections-js-smoke.js was NOT run\n";
else {

	$output = [];
	$exit = 1;
	exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( __DIR__. '/basis-collections-js-smoke.js' ). ' 2>&1', $output, $exit );
	check( 'basis-collections-js-smoke.js passes - '. ( $output === [] ? 'no output' : end( $output ) ), $exit === 0 );
}

// --- G. Words, activation, sizes, cost -----------------------------------------------------------------------

echo "\nG. Words, activation, sizes and the cost of a loop\n";

$isFilter = static fn( string $key ): bool => str_starts_with( $key, '[[/feature/basis/filter/' );
$wordsDe = array_filter( $shippedDe, $isFilter, ARRAY_FILTER_USE_KEY );
$wordsEn = array_filter( $shippedEn, $isFilter, ARRAY_FILTER_USE_KEY );
check( 'the words of the filter are the same three keys in both languages, each of the form /feature/basis/filter/<name>, and no key is empty', array_keys( $wordsDe ) === array_keys( $wordsEn ) && count( $wordsDe ) === 3
	&& array_filter( array_keys( $wordsDe ), static fn( string $key ): bool => preg_match( '#^\[\[/feature/basis/filter/[a-z]+\]\]$#D', $key ) !== 1 ) === [] && array_filter( array_merge( $wordsDe, $wordsEn ), static fn( string $text ): bool => trim( $text ) === '' ) === []
	&& $wordsDe !== $wordsEn && str_contains( $wordsDe['[[/feature/basis/filter/shown]]'], '{shown}' ) === true && str_contains( $wordsDe['[[/feature/basis/filter/shown]]'], '{total}' ) === true
	&& str_contains( $wordsEn['[[/feature/basis/filter/shown]]'], '{shown}' ) === true && str_contains( $wordsEn['[[/feature/basis/filter/shown]]'], '{total}' ) === true );

$active = ninoSandbox( 'basis-collection-activate' );
$sandboxes[] = ninoSandboxDir( $active );
$active['/nino/modules'] = [];
\Nino\AppData::writeContentData( $active, [ '/nino/modules', '/nino/locales/available', '/nino/locales/native' ] );
$activated = \Nino\Features::activate( $active, 'basis' );
$de = \Nino\Filesystem::getFileContent( $active, '/text/de_DE.php', [] );
check( 'activation lists the class, records the version, and puts the words of the filter into the text of both languages', $activated === true && in_array( '\\Nino\\Modules\\Basis', $active['/nino/modules'], true ) === true
	&& \Nino\Features::get( $active, 'basis' )['installed'] === ( include $featureDir. '/feature.php' )['version'] && ( $de['[[/feature/basis/filter/all]]'] ?? '' ) === $shippedDe['[[/feature/basis/filter/all]]']
	&& count( array_filter( array_keys( (array) $de ), static fn( mixed $key ): bool => str_starts_with( (string) $key, '[[/feature/basis/' ) ) ) === count( $shippedDe ) && $shippedDe !== []
	&& ( \Nino\Filesystem::getFileContent( $active, '/text/en_US.php', [] )['[[/feature/basis/filter/all]]'] ?? '' ) === $shippedEn['[[/feature/basis/filter/all]]'] );
$ignored = ninoWarnings();

// sizes
$partBytes = strlen( $css );
check( 'sizes: the part below 6 KB, the script below 4 KB', $partBytes < 6144 && strlen( $script ) < 4096 );

// the cost of a loop
$thousand = 1000;
$data = [ 'model' => [ 'title' => [ 'type' => 'string', 'locale' => true ], 'summary' => [ 'type' => 'string', 'locale' => true ], 'category' => [ 'type' => 'string' ] ], '*' => [ '*' => [] ], 'de_DE' => [] ];
for( $i = 0; $i < $thousand; $i++ ) {
	$data['*']['e'. $i] = [ 'category' => 'c'. ( $i % 7 ) ];
	$data['de_DE']['e'. $i] = [ 'title' => 'Title '. $i, 'summary' => 'Summary of the element '. $i ];
}
$busy = collectionSite();
\Nino\Filesystem::putFileContent( $busy, '/elements/many.php', $data );

$median = static function( callable $run, int $rounds = 5 ): float {

	$times = [];

	for( $round = 0; $round < $rounds; $round++ ) {

		$started = hrtime( true );
		$run();
		$times[] = ( hrtime( true ) - $started ) / 1e6;
	}

	sort( $times );

	return $times[intdiv( $rounds, 2 )];
};

$kids = '[section-col look="card" size="100 m:33"][section-title .title tag="h3"][text .summary][/section-col]';
$notes = [];
$children = \Nino\Markup::parse( $kids, \Nino\Components::containers( $busy ), $notes );
$elements = \Nino\Modules\Elements::queryLoop( $busy, [ '/many', 'sort' => 'title' ], true );
$model = \Nino\Elements::getElementModel( $busy, '/many' );
$loop = '';
$whole = $median( static function() use ( &$busy, &$loop ): void {
	$loop = collectionDraw( $busy, '[collection /many sort="title"]'. '[section-col look="card" size="100 m:33"][section-title .title tag="h3"][text .summary][/section-col]'. '[/collection]' );
} );
$alone = $median( static function() use ( &$busy, $children, $elements, $model ): void {

	foreach( $elements as $index => $element )
		\Nino\Components::render( $busy, $children, [ 'template' => 'page-x', 'element' => [ 'uri' => '/many', 'id' => $index, 'element' => $element, 'model' => $model ], 'fills' => array_map( 'strval', \Nino\Modules\Elements::fills( $element, $model, $index ) ) ] );
} );
$asking = $median( static function() use ( &$busy ): void {
	\Nino\Modules\Elements::queryLoop( $busy, [ '/many', 'sort' => 'title' ], true );
} );
$viaElements = $median( static function() use ( &$busy ): void {
	\Nino\Html::renderHtml( $busy, '[elements /many sort="title"]<div class="card"><h3>[[title]]</h3><p>[[summary]]</p></div>[/elements]' );
} );

echo sprintf( "  ..  - 1000 elements as cards: %.1f ms for the loop, %.1f ms for the children alone, %.1f ms for the query alone, %.1f ms for [elements] with markup of its own\n", $whole, $alone, $asking, $viaElements );

check( 'a thousand elements as cards: all of them drawn, in a time a page can bear - and each one costs what drawing its children costs, with the query and the fields on top, not more than twice', substr_count( $loop, 'section-col--look-card' ) === $thousand
	&& $whole < 1500 && $whole <= 2 * $alone + $asking + 25 );

// what the register costs a loop: the table of the fills, read again by every drawing that reads a key
$fills = [];

for( $i = 0; $i < 5000; $i++ )
	$fills['/template/x/k'. $i] = 'text '. $i;

\Nino\Html::addFills( $busy, $fills, 'de_DE' );
$plainRound = $median( static function() use ( &$busy ): void {
	collectionDraw( $busy, '[collection /many sort="title"][section-col look="card"][section-title .title][text .summary][/section-col][/collection]' );
}, 3 );
$keyedRound = $median( static function() use ( &$busy ): void {
	collectionDraw( $busy, '[collection /many sort="title"][section-col look="card"][section-title .title][text .summary][text /template/x/k5][/section-col][/collection]' );
}, 3 );
$reads = $median( static function() use ( &$busy ): void {

	for( $i = 0; $i < 1000; $i++ )
		\Nino\Html::getFills( $busy );
}, 3 );
echo sprintf( "  ..  - a table of 5000 fills: %.1f ms for a thousand rounds that read no key, %.1f ms where each reads one (%.0f us a round), %.1f ms for a thousand reads of the table\n", $plainRound, $keyedRound, ( $keyedRound - $plainRound ) / $thousand * 1000, $reads );
// A measurement and no assertion: the table of the fills is the register's to read, and the day it keeps it between two drawings this line says so

// --- H. The demo ------------------------------------------------------------------------------------------

echo "\nH. The demo of the group\n";

$demoSite = collectionSite( 'en_US' );
$demoGroups = \Nino\Components::groups( $demoSite );
$demoType = array_key_first( \Nino\Elements::PLACEHOLDERS );
$demoElements = count( \Nino\Elements::PLACEHOLDERS[$demoType]['*'] ) - 1;
$demoSource = (string) ( $demoGroups['collection']['demo'] ?? '' );
$demoNotes = [];
$demoNodes = \Nino\Markup::parse( $demoSource, \Nino\Components::containers( $demoSite ), $demoNotes );
check( 'the group has a demo, it is read as html+ without a note and keeps the rule of its file: components of Basis, the type of example elements and the fields of its model',
	$demoSource !== '' && $demoNotes === [] && \Nino\Components::demoProblem( $demoSource, array_keys( \Nino\Components::components( $demoSite ) ), \Nino\Components::containers( $demoSite ) ) === null
	&& strlen( $demoSource ) < \Nino\Components::TEMPLATE_LENGTH / 4 && \Nino\Features::componentProblems( $demoSite, 'basis' ) === [] );

$demoCalls = [];
$demoWalk = static function( array $nodes ) use ( &$demoWalk, &$demoCalls ): void {

	foreach( $nodes as $node )
		if( isset( $node['n'] ) === true ) {

			$demoCalls[] = $node;
			$demoWalk( is_array( $node['c'] ?? null ) === true ? $node['c'] : [] );
		}
};
$demoWalk( $demoNodes );
$demoLoops = array_values( array_filter( $demoCalls, static fn( array $call ): bool => $call['s'] === $demoType ) );
$demoFields = array_values( array_filter( $demoCalls, static fn( array $call ): bool => $call['n'] === 'table-cell' && $call['s'] !== '' ) );
$demoLists = array_values( array_filter( $demoCalls, static fn( array $call ): bool => $call['n'] === 'collection-list' ) );
check( '...it calls a table of Basis first, with a collection of the type, so that the top of the picture shows it, then lists - the first with no look and so in the standard look - and a filter around one of them, the table with at least three columns and at most four, and nothing of the project\'s',
	array_column( $demoLoops, 'n' )[0] === 'collection' && array_unique( array_slice( array_column( $demoLoops, 'n' ), 1 ) ) === [ 'collection-list' ] && count( $demoLists ) >= 2 && ( $demoLists[0]['a']['look'] ?? '' ) === ''
	&& array_search( 'table', array_column( $demoCalls, 'n' ), true ) < array_search( 'collection-list', array_column( $demoCalls, 'n' ), true ) && in_array( 'collection-filter', array_column( $demoCalls, 'n' ), true ) === true && count( $demoFields ) >= 3 && count( $demoFields ) <= 4
	&& array_filter( $demoCalls, static fn( array $call ): bool => $call['s'] !== '' && $call['s'] !== $demoType && $call['s'][0] !== '.' ) === [] );

$demoHtml = \Nino\Html::renderSource( $demoSite, $demoSource );
$demoRows = array_sum( array_map( static fn( array $call ): int => (int) ( $call['a']['limit'] ?? 0 ) > 0 ? min( (int) $call['a']['limit'], $demoElements ) : $demoElements, $demoLists ) );
check( 'drawn, it has one row of each list for each element of the type it names - the limit of the call at most -, the head and the three first rows of the table, a heading for each column and no bracket left in the page',
	substr_count( $demoHtml, '<li class="collection-list-row"' ) === $demoRows && substr_count( $demoHtml, '<tr class="table-row"' ) === 4 && $demoElements === 6
	&& substr_count( $demoHtml, '<th' ) >= count( $demoFields ) && str_contains( $demoHtml, '[' ) === false && str_contains( $demoHtml, '[[' ) === false && ninoWarnings() === [] );
check( '...the price is the last column of the table, which is the one the look of the price list sets at the end of the row', $demoFields !== [] && end( $demoFields )['s'] === '.price' );
check( '...whatever types the project has: with none of its own the demo is drawn the same',
	( static function() use ( $demoSite, $demoSource, $demoHtml ): bool {

		foreach( glob( \Nino\Filesystem::path( $demoSite, '/elements' ). '/*.php' ) ?: [] as $file )
			unlink( $file );

		$demoSite['./nino/elements/cache'] = [];

		// The id of a caption counts the tables of the request
		$plain = static fn( string $html ): string => (string) preg_replace( '/table-\d+/', 'table-N', $html );

		return $plain( \Nino\Html::renderSource( $demoSite, $demoSource ) ) === $plain( $demoHtml );
	} )() );

// --- I. The blocks ----------------------------------------------------------------------------------------

echo "\nI. The blocks\n";

$blockSite = collectionSite( 'en_US' );
$blockKeys = [ 'list-over-elements', 'table-over-elements', 'logo-row' ];
$blockAll = \Nino\Blocks::all( $blockSite );
$blockManifest = (array) require $featureDir. '/feature.php';
check( 'Basis brings a list, a table and a row of logos over elements as blocks: all are listed with Basis as their origin and its name as the label, can be put in, and none of its folders is refused',
	array_diff( $blockKeys, array_keys( $blockAll ) ) === [] && array_unique( array_column( array_intersect_key( $blockAll, array_flip( $blockKeys ) ), 'origin' ) ) === [ 'basis' ]
	&& array_unique( array_map( 'json_encode', array_column( array_intersect_key( $blockAll, array_flip( $blockKeys ) ), 'label' ) ) ) === [ json_encode( $blockManifest['name'] ) ]
	&& array_column( array_intersect_key( $blockAll, array_flip( $blockKeys ) ), 'missing' ) === [ [], [], [] ]
	&& array_filter( array_keys( \Nino\Blocks::rejected( $blockSite ) ), static fn( string $where ): bool => str_starts_with( $where, 'basis/' ) ) === [] );

$blockDrawn = [];
$blockWalk = static function( array $nodes, string $type ) use ( &$blockWalk ): ?array {

	foreach( $nodes as $node )
		if( isset( $node['n'] ) === true && ( $node['s'] === $type || ( $found = $blockWalk( (array) ( $node['c'] ?? [] ), $type ) ) !== null ) )
			return $node['s'] === $type ? $node : $found;

	return null;
};

foreach( $blockKeys as $blockKey ) {

	$block = \Nino\Blocks::get( $blockSite, $blockKey );
	$fills = [];

	foreach( (array) ( $block['slots'] ?? [] ) as $slot )
		$fills['/template/page-x/'. $block['id']. '/'. substr( (string) $slot['source'], 1 )] = (string) $block['texts']['en_US'][$slot['name']];

	\Nino\Html::addFills( $blockSite, $fills, 'en_US' );
	$blockDrawn[$blockKey] = $block === null ? '' : collectionDraw( $blockSite, (string) $block['source'] );
	check( 'the block "'. $blockKey. '" is a section whose loop reads the type of example elements, and the register finds nothing against its template',
		$block !== null && $block['wrap'] === 'section-wrap' && ( $blockWalk( $block['tree'], $demoType )['s'] ?? '' ) === $demoType && \Nino\Components::check( $blockSite, $block['tree'] ) === [] );
}

check( 'drawn, the list has one row and the table one row for each element of the type, and a head with one heading for each of its four columns, and no bracket is left in either',
	substr_count( $blockDrawn['list-over-elements'], '<li class="collection-list-row"' ) === $demoElements && substr_count( $blockDrawn['table-over-elements'], '<tr class="table-row"' ) === $demoElements + 1
	&& preg_match_all( '#<th class="table-cell[^"]*" scope="col">[^<]+</th>#', $blockDrawn['table-over-elements'] ) === 4
	&& str_contains( $blockDrawn['list-over-elements']. $blockDrawn['table-over-elements'], '[' ) === false && ninoWarnings() === [] );

// the row of logos: drawn over the example elements it has a picture and a link for each, and over a type of the project - the three fields a
// type needs for it are named by the manual - the picture is the image of the element, the name is its alt text as text and the address a link only
// where its scheme is one the kernel lets through
$logoBlock = \Nino\Blocks::get( $blockSite, 'logo-row' );
$logoSource = (string) ( $logoBlock['source'] ?? '' );
check( 'the row of logos is a loop of a picture with the title of the element as its alt text and the link of the element as its address, below a headline, in a section of the category trust',
	( $logoBlock['category'] ?? '' ) === 'trust' && preg_match( '#\[image /nino/placeholder/mark alt="\.title" href="\.link"[^\]]*\]#', $logoSource ) === 1
	&& str_contains( $logoSource, '[section-title ~title' ) === true && substr_count( $logoSource, '[collection '. $demoType ) === 1 );
check( 'drawn over the example elements, it has one picture for each element, linked, and the alt text of each is the title of its element',
	substr_count( $blockDrawn['logo-row'], '<img ' ) === $demoElements && substr_count( $blockDrawn['logo-row'], '<a href="#">' ) === $demoElements
	&& preg_match_all( '/alt="([^"]*)"/', $blockDrawn['logo-row'], $logoAlts ) === $demoElements
	&& array_diff( array_map( 'html_entity_decode', $logoAlts[1] ), array_column( array_slice( \Nino\Elements::PLACEHOLDERS[$demoType]['*'], 1 ), 'title' ) ) === [] );

$logos = collectionSite( 'en_US' );
collectionType( $logos, 'logo', [ 'name' => [ 'type' => 'string' ], 'image' => [ 'type' => 'image', 'alt' => 'name' ], 'url' => [ 'type' => 'string' ] ],
	[ 'a' => [ 'name' => COLLECTION_HOSTILE, 'image' => 'elements/logo/a.png', 'url' => 'https://example.org/a' ], 'b' => [ 'name' => 'Beta', 'image' => 'elements/logo/b.png', 'url' => 'javascript:alert(1)' ],
		'c' => [ 'name' => 'Gamma', 'image' => 'elements/logo/c.png', 'url' => '' ], 'd' => [ 'name' => 'Delta', 'image' => 'elements/logo/d.png', 'url' => "data:text/html,<script>1</script>" ] ], [] );
$logoRow = collectionDraw( $logos, str_replace( [ $demoType, '/nino/placeholder/mark', '.title', '.link' ], [ '/logo', '.image', '.name', '.url' ], $logoSource ) );
[ $logoElements, $logoAttributes ] = collectionDom( $logoRow );
check( 'over a type of the project the row is the pictures of its elements: the name is the alt text as text - what spells a call, a tag or a quote is read as none - and no element or attribute comes of it that the picture and its link do not have',
	substr_count( $logoRow, '<img ' ) === 4 && array_diff( $logoElements, [ 'html', 'body', 'section', 'div', 'figure', 'img', 'a' ] ) === [] && array_diff( $logoAttributes, [ 'id', 'class', 'src', 'alt', 'href', 'loading', 'decoding' ] ) === []
	&& str_contains( $logoRow, '<script' ) === false && str_contains( $logoRow, "\0" ) === false && str_contains( $logoRow, 'onload="' ) === false
	&& str_contains( str_replace( [ '&#91;', '&lt;', '&gt;', '&quot;', '&#039;' ], [ '[', '<', '>', '"', "'" ], $logoRow ), '[template /templates/evil]' ) === true );
check( 'an address is a link only by a scheme the kernel lets through: https is one, a script address and a data address are none, an element with no address is a picture alone',
	substr_count( $logoRow, '<a ' ) === 1 && str_contains( $logoRow, 'href="https://example.org/a"' ) === true && str_contains( $logoRow, 'javascript:' ) === false && str_contains( $logoRow, 'data:text' ) === false );

foreach( $sandboxes as $sandbox )
	if( is_dir( $sandbox ) === true )
		\Nino\Filesystem::removeDir( $sandbox );

ninoDone( $appData );

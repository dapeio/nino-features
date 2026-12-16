<?php
declare(strict_types=1);

/**
 *	Nino features
 *	docs-smoke.php	The documents of this repository that a person reads - README.md, README.de.md, AGENTS.md and every document below docs/, among them the guide for
 *									the author of a theme in English and in German - held to what a reader depends on, by what they do and not by what they say. Nothing the
 *									guides say is written here: the key, the version, the parts, the looks and the blocks of the example are read from the example, the rows of a
 *									table from the table, and no number of rows, files or features is counted:
 *
 *										A. every relative link and every anchor lands on a file and a heading (an address on the web is not this test's to answer for); the two guides link
 *										   each other, and each README the guide of its language
 *										B. the two guides are one guide: the same levels of headings, the same fenced blocks and tables with the same rows in each section, and the same bytes
 *										   in every block that is a file
 *										C. the example theme of the guide, written from the file blocks of each language into a folder of this run's own, is the same folder, is a theme by
 *										   \Nino\Packages::check() over the register of the components of every feature of this repository, is read as an entry of the catalogue, is
 *										   taken by the build of the working theme with no value left out, and is packed as the file the guide names
 *										D. each sentence of the checker that the guide quotes is the sentence the checker gives for the example with the change of its row, under the code
 *										   of the row; the change is made on what the sentence names, so that the example can be written anew without a line here
 *										E. each call of the table of classes is drawn by the kernel with the classes the guide names, the example being the working theme of a project
 *										F. the numbers, the lists and the places in the tables of the guide are the constants of the code, and the page tokens are those of the kernel
 *										G. each word of the workbench that the guide writes in bold is a text of the workbench in the language of the guide
 *
 *									Runs against the checkout beside this repository (../nino) or the one NINO_ROOT names, over its tests/harness.php.
 *
 *	Usage: php tests/docs-smoke.php
 *	       NINO_ROOT=/path/to/nino php tests/docs-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 2 ). '/nino';
$root = realpath( $root ) ?: $root;

if( is_file( $root. '/tests/harness.php' ) === false ) {
	fwrite( STDERR, 'No Nino checkout with tests/harness.php at '. $root. ' - clone https://github.com/dapeio/nino beside this repository or set NINO_ROOT'. "\n" );
	exit( 2 );
}

$repo = dirname( __DIR__ );

// A directory of this run's own - and, defined before the kernel loads, a copy of the features of this repository in it (without their tests, and without the install unit
// of Theme, which would place the theme Nino in the project of the sandbox below), so that nothing is written below this repository's own features/
$work = sys_get_temp_dir(). '/nino-docs-smoke-'. uniqid();
mkdir( $work, 0700, true );

// Registered at once and needing nothing of the kernel: a run that ends below leaves no folder behind
register_shutdown_function( static function() use ( $work ): void {

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $work, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? @rmdir( $item->getPathname() ) : @unlink( $item->getPathname() );

	@rmdir( $work );
} );

/**
 *	A tree copied, without the names that are skipped at any depth
 */
function docsCopy( string $from, string $to, array $skip = [] ): void {

	mkdir( $to, 0755, true );

	foreach( scandir( $from ) ?: [] as $entry ) {

		if( $entry === '.' || $entry === '..' || in_array( $entry, $skip, true ) === true )
			continue;

		if( is_dir( $from. '/'. $entry ) === true )
			docsCopy( $from. '/'. $entry, $to. '/'. $entry, $skip );
		else
			copy( $from. '/'. $entry, $to. '/'. $entry );
}	}

docsCopy( $repo. '/features', $work. '/features', [ 'tests' ] );

foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $work. '/features/Theme/install', \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
	$item->isDir() === true ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );

rmdir( $work. '/features/Theme/install' );

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $work. '/features' );
require $root. '/tests/harness.php';

if( class_exists( '\Nino\Packages' ) === false || class_exists( '\Nino\Archive' ) === false || \Nino\Catalogue::FORMAT !== 2 ) {
	fwrite( STDERR, 'The Nino checkout at '. $root. ' ('. \Nino\VERSION. ') has no packages and no catalogue of format 2 - the guide describes the build that needs the Nino that reads them'. "\n" );
	exit( 2 );
}

require $repo. '/bin/packages.php';
require_once NINO_FEATURES_DIR. '/Design/Brand/Brand.php';
require_once NINO_FEATURES_DIR. '/Design/Palette/Palette.php';

use Nino\Modules\Theme;
use Nino\Modules\Theme\States;

// A picture the kernel takes as the preview of a theme
$webp = (string) base64_decode( 'UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==' );


// --- Helpers -----------------------------------------------------------------

/**
 *	The text of a document without its fenced blocks: a link or a heading inside one is code, no link and no heading
 */
function docsProse( string $markdown ): string {
	return (string) preg_replace( '/^```.*?^```[^\n]*$/ms', '', $markdown );
}

/**
 *	The headings of a document as the anchors a link names: lower case, everything but letters, digits, spaces, hyphens and underscores dropped, a space a hyphen,
 *	and a number behind one that stands twice
 */
function docsAnchors( string $markdown ): array {

	$found = [];

	preg_match_all( '/^#{1,6}[ \t]+(.+?)[ \t]*$/m', docsProse( $markdown ), $headings );

	foreach( $headings[1] as $heading ) {

		$slug = str_replace( ' ', '-', (string) preg_replace( '/[^\p{L}\p{N} _-]/u', '', mb_strtolower( $heading, 'UTF-8' ) ) );
		$name = $slug;

		for( $twin = 1; in_array( $name, $found, true ) === true; $twin++ )
			$name = $slug. '-'. $twin;

		$found[] = $name;
	}

	return $found;
}

/**
 *	The relative links of a document that land on no file or on no heading, and how many relative links it has
 *
 *	@param		string		$file					The document
 *
 *	@return 	array										[ the links that miss, the number of relative links ]
 */
function docsDeadLinks( string $file ): array {

	preg_match_all( '/\]\(([^)\s]+)\)/', docsProse( (string) file_get_contents( $file ) ), $links );

	$dead		= [];
	$count	= 0;

	foreach( array_unique( $links[1] ) as $link ) {

		// An address of the web is not this test's to answer for
		if( preg_match( '#^[a-z][a-z0-9+.-]*:#i', $link ) === 1 )
			continue;

		$count++;
		[ $path, $anchor ] = array_pad( explode( '#', $link, 2 ), 2, '' );
		$target = $path === '' ? $file : dirname( $file ). '/'. $path;

		if( is_file( $target ) === false || ( $anchor !== '' && in_array( $anchor, docsAnchors( (string) file_get_contents( $target ) ), true ) === false ) )
			$dead[] = $link;
	}

	return [ $dead, $count ];
}

/**
 *	The relative links of a document, as they stand
 */
function docsLinks( string $markdown ): array {

	preg_match_all( '/\]\(([^)\s]+)\)/', docsProse( $markdown ), $links );

	return array_values( array_filter( array_unique( $links[1] ), static fn( string $link ): bool => preg_match( '#^[a-z][a-z0-9+.-]*:#i', $link ) !== 1 ) );
}

/**
 *	What a guide is made of, for the comparison of two of them: the levels of its headings, and for each section - the part below a heading of the second level - its fenced
 *	blocks (language, the path its marker names where it has one, the bytes) and its tables (the number of rows of each)
 *
 *	@return 	array											[ 'levels' => [ ... ], 'sections' => [ [ 'blocks' => [ ... ], 'tables' => [ ... ] ], ... ] ]
 */
function docsShape( string $markdown ): array {

	preg_match_all( '/^(#{1,6})[ \t]+/m', docsProse( $markdown ), $heads );

	$shape = [ 'levels' => array_map( 'strlen', $heads[1] ), 'sections' => [] ];

	// The parts between the headings of the second level, the head of the document first
	foreach( (array) preg_split( '/^(?=## )/m', $markdown ) as $part ) {

		preg_match_all( '/(?:^<!-- file: ([^\n]+) -->\n)?^```(\w*)\n(.*?)\n```$/ms', (string) $part, $blocks, PREG_SET_ORDER );

		$rows = [];
		$open = false;

		foreach( explode( "\n", docsProse( (string) $part ) ) as $line ) {

			if( str_starts_with( $line, '|' ) === true ) {
				$open === true ? $rows[count( $rows ) - 1]++ : $rows[] = 1;
				$open = true;
			}
			else
				$open = false;
		}

		$shape['sections'][] = [
			'blocks'	=> array_map( static fn( array $block ): array => [ $block[2], $block[1], $block[3] ], $blocks ),
			'tables'	=> $rows,
		];
	}

	return $shape;
}

/**
 *	Whether two shapes are one guide: the same levels, the same number of blocks and tables in each section, and the same bytes in a block that is a file - the blocks
 *	with a marker, and those of the languages of files - in the same order; a tree of a folder is the language's own
 *
 *	@return 	string										'' for one guide, else what differs
 */
function docsDiffer( array $one, array $other ): string {

	if( $one['levels'] !== $other['levels'] )
		return 'the levels of the headings';

	if( count( $one['sections'] ) !== count( $other['sections'] ) )
		return 'the number of sections';

	foreach( $one['sections'] as $number => $section ) {

		$twin = $other['sections'][$number];

		if( count( $section['blocks'] ) !== count( $twin['blocks'] ) )
			return 'the number of blocks in section '. $number;

		if( $section['tables'] !== $twin['tables'] )
			return 'the tables of section '. $number;

		foreach( $section['blocks'] as $index => $block )
			if( ( in_array( $block[0], [ 'json', 'css', 'sh' ], true ) === true || $block[1] !== '' ) && $block !== $twin['blocks'][$index] )
				return 'block '. ( $index + 1 ). ' of section '. $number;
	}

	return '';
}

/**
 *	The example theme of a guide: path => bytes, from the blocks that name a file by the marker before them
 */
function docsExample( string $markdown ): array {

	preg_match_all( '/^<!-- file: ([^\n]+) -->\n```\w*\n(.*?)\n```$/ms', $markdown, $blocks, PREG_SET_ORDER );

	$files = [];

	foreach( $blocks as $block )
		$files[$block[1]] = $block[2];

	return $files;
}

/**
 *	The tables of a guide that a marker names (<!-- table: name --> on the line before the table): name => [ rows, each a list of the cells as they are written ]
 *	without the head row and the line of dashes. A table twice named is one list of rows
 */
function docsTables( string $markdown ): array {

	$tables	= [];
	$name		= null;
	$rows		= 0;

	foreach( explode( "\n", docsProse( $markdown ) ) as $previous => $line ) {

		if( preg_match( '/^<!-- table: ([a-z-]+) -->$/', $line, $found ) === 1 ) {
			$name = $found[1];
			$rows = 0;
			continue;
		}

		if( $name !== null && str_starts_with( $line, '|' ) === true ) {

			// The head and the dashes are the first two lines
			if( ++$rows > 2 )
				$tables[$name][] = array_map( 'trim', explode( '|', substr( $line, 1, -1 ) ) );

			continue;
		}

		$name = null;
	}

	return $tables;
}

/**
 *	The words in backticks of a cell
 */
function docsSpans( string $cell ): array {

	preg_match_all( '/`([^`]+)`/', $cell, $words );

	return $words[1];
}

/**
 *	The value of a constant a guide names as Class::NAME or Class::NAME['key']['key']: the classes of the kernel and of the features a guide speaks of
 *
 *	@return 	mixed											null where the name is none
 */
function docsConstant( string $spec ): mixed {

	static $classes = [
		'Packages'		=> '\Nino\Packages',
		'Blocks'			=> '\Nino\Blocks',
		'Components'	=> '\Nino\Components',
		'Brand'				=> '\Nino\Modules\Design\Brand',
		'Palette'			=> '\Nino\Modules\Design\Palette',
		'States'			=> '\Nino\Modules\Theme\States',
	];

	if( preg_match( "/^(\w+)::(\w+)((?:\['\w+'\])*)$/", $spec, $found ) !== 1 || isset( $classes[$found[1]] ) === false || class_exists( $classes[$found[1]] ) === false )
		return null;

	try {
		$value = ( new \ReflectionClassConstant( $classes[$found[1]], $found[2] ) )->getValue();
	}
	catch( \ReflectionException ) {
		return null;
	}

	preg_match_all( "/\['(\w+)'\]/", $found[3], $keys );

	foreach( $keys[1] as $key )
		$value = is_array( $value ) === true ? ( $value[$key] ?? null ) : null;

	return $value;
}

/**
 *	The rows of the tables of constants of a guide that are not what the code says: the number in the third cell is the number of the constant in the second, and the words in
 *	backticks are its words (the values of a list, the keys of a map), in their order
 *
 *	@return 	array											[ the rows that are wrong, the number of rows looked at ]
 */
function docsConstants( string $markdown ): array {

	$wrong	= [];
	$count	= 0;

	foreach( docsTables( $markdown )['constants'] ?? [] as $row ) {

		$count++;
		$spec		= docsSpans( $row[1] ?? '' )[0] ?? '';
		$value	= docsConstant( $spec );
		$cell		= $row[2] ?? '';

		if( is_int( $value ) === true ? preg_match( '/^\d+$/', $cell ) !== 1 || (int) $cell !== $value : ( is_array( $value ) === false || docsSpans( $cell ) !== array_map( 'strval', array_is_list( $value ) === true ? $value : array_keys( $value ) ) ) )
			$wrong[] = $spec;
	}

	return [ $wrong, $count ];
}

/**
 *	The words of a language that the workbench says: the texts of the features of this repository and of the kernel's workbench in that language, the labels of the tokens of the
 *	page, and the labels of the components, the groups and their choices
 *
 *	@return 	array											text => true
 */
function docsWords( string $locale ): array {

	global $root;

	$words = [];
	$take = static function( mixed $node ) use ( &$take, &$words, $locale ): void {

		if( is_array( $node ) === false )
			return;

		if( is_string( $node[$locale] ?? null ) === true )
			$words[$node[$locale]] = true;

		foreach( $node as $child )
			$take( $child );
	};

	foreach( array_merge( glob( NINO_FEATURES_DIR. '/*/text/'. $locale. '.php' ) ?: [], [ $root. '/_admin/text/'. $locale. '.php' ] ) as $file )
		foreach( (array) ( is_file( $file ) === true ? require $file : [] ) as $text )
			if( is_string( $text ) === true )
				$words[$text] = true;

	$take( \Nino\Components::PAGE );

	foreach( array_merge( glob( NINO_FEATURES_DIR. '/*/components/*/component.php' ) ?: [], glob( NINO_FEATURES_DIR. '/*/groups/*/group.php' ) ?: [] ) as $file )
		$take( require $file );

	return $words;
}

/**
 *	The words of the workbench a guide writes in bold, and the ones of them that no text of the workbench has in the language of the guide
 *
 *	@return 	array											[ the bold words that are no text, the number of bold words ]
 */
function docsBold( string $markdown, array $words ): array {

	$found	= [];
	$count	= 0;

	// The line that names the language is no word of the workbench: a label in bold and the link to the guide of the other language, a document beside it
	foreach( explode( "\n", docsProse( $markdown ) ) as $line ) {

		if( preg_match( '/^\*\*[^*]+:\*\*[^*]*\]\([^)\/:#]+\.md\)[^*]*$/', $line ) === 1 )
			continue;

		preg_match_all( '/\*\*([^*]+)\*\*/', $line, $bold );

		foreach( $bold[1] as $word ) {
			$count++;

			if( isset( $words[$word] ) === false )
				$found[] = $word;
		}
	}

	return [ array_values( array_unique( $found ) ), $count ];
}

/**
 *	The tree of the project as a harness run reads it: the features of the repository on, so that the register holds every component and every group there is
 */
function docsStart( array &$appData ): void {

	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Features::registerParts( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
}

/**
 *	The classes of the first element a call of a component draws
 */
function docsClasses( array &$appData, string $call ): string {

	$notes = [];
	$html = \Nino\Components::render( $appData, \Nino\Markup::parse( $call, \Nino\Components::containers( $appData ), $notes ), [ 'template' => 'page-docs' ] );

	return preg_match( '/^<[a-z0-9]+ [^>]*?class="([^"]*)"/', $html, $found ) === 1 ? $found[1] : '';
}

echo "Checkout: $root (Nino ". \Nino\VERSION. ")\nWork:     $work\n\n";


// --- A. Links and anchors ------------------------------------------------------

echo "README.md, README.de.md, AGENTS.md and docs/ - every relative link and anchor lands\n";

$documents = array_merge( [ $repo. '/README.md', $repo. '/README.de.md', $repo. '/AGENTS.md' ], glob( $repo. '/docs/*.md' ) ?: [] );

foreach( $documents as $document ) {

	[ $dead, $count ] = docsDeadLinks( $document );

	check( 'every relative link of '. substr( $document, strlen( $repo ) + 1 ). ' lands on a file and a heading'. ( $dead === [] ? '' : ' - not '. implode( ', ', $dead ) ), $count > 0 && $dead === [] );
}

$english	= (string) file_get_contents( $repo. '/docs/themes.md' );
$german		= (string) file_get_contents( $repo. '/docs/themes.de.md' );

check( 'the two guides are among the documents and link each other, each README links the guide of its language, and AGENTS.md links the guide',
	in_array( $repo. '/docs/themes.md', $documents, true ) === true && in_array( $repo. '/docs/themes.de.md', $documents, true ) === true
	&& in_array( 'themes.de.md', docsLinks( $english ), true ) === true && in_array( 'themes.md', docsLinks( $german ), true ) === true
	&& in_array( 'docs/themes.md', docsLinks( (string) file_get_contents( $repo. '/README.md' ) ), true ) === true
	&& in_array( 'docs/themes.de.md', docsLinks( (string) file_get_contents( $repo. '/README.de.md' ) ), true ) === true
	&& in_array( 'docs/themes.md', docsLinks( (string) file_get_contents( $repo. '/AGENTS.md' ) ), true ) === true );

// The detector itself: a link to a file that is not there, one to a heading that is not there, one inside a fenced block - which is code - and the ones that land
mkdir( $work. '/links' );
file_put_contents( $work. '/links/a.md', "# Top\n\n[gone](missing.md) [none](#nowhere) [far](b.md#real) [near](#top) [web](https://example.org/x#y)\n\n```md\n[code](hidden.md)\n```\n" );
file_put_contents( $work. '/links/b.md', "# B\n\n## Real\n\n## Real\n" );

[ $dead, $count ] = docsDeadLinks( $work. '/links/a.md' );

check( 'a link to a missing file and one to a missing heading are found, a link in a fenced block is no link, a web address is not asked, and a heading that stands twice has a second anchor',
	$dead === [ 'missing.md', '#nowhere' ] && $count === 4 && docsAnchors( "## Real\n\n## Real\n" ) === [ 'real', 'real-1' ] );

echo "\n";


// --- B. One guide in two languages ---------------------------------------------

echo "docs/themes.md and docs/themes.de.md - one guide\n";

$shapes	= [ docsShape( $english ), docsShape( $german ) ];
$differ	= docsDiffer( $shapes[0], $shapes[1] );

check( 'the two guides have the same levels of headings, the same fenced blocks and tables in every section, and the same bytes in every block that is a file'. ( $differ === '' ? '' : ' - they differ in '. $differ ), $differ === '' );

$example = docsExample( $english );

// What the checks below know of the example they read from its own files - its key and version, its parts and its blocks -, so that an example that is written anew needs no line here
$exampleTheme		= (array) json_decode( $example['theme.json'] ?? '', true );
$exampleKey			= (string) ( $exampleTheme['key'] ?? '' );
$exampleVersion	= (string) ( $exampleTheme['version'] ?? '' );
$exampleParts		= array_values( array_filter( array_map( static fn( string $path ): string => preg_match( '#^parts/([a-z0-9-]+)/part\.json$#', $path, $found ) === 1 ? $found[1] : '', array_keys( $example ) ) ) );
$exampleBlocks	= array_values( array_filter( array_map( static fn( string $path ): string => preg_match( '#^blocks/([a-z0-9-]+)/block\.json$#', $path, $found ) === 1 ? $found[1] : '', array_keys( $example ) ) ) );

check( 'the guide holds the example theme in file blocks that name their files: a theme.json with a key and a version, and at least one part',
	preg_match( '/^[a-z][a-z0-9-]*$/', $exampleKey ) === 1 && $exampleVersion !== '' && $exampleParts !== [] );

// The detector: a heading of another level, a byte of a file block changed, a block added, a row added to a table - each made of the guide as it stands, whatever it says
$doctored = [
	'a heading of another level'		=> (string) preg_replace( '/^## /m', '### ', $english, 1 ),
	'a changed byte in a file block'	=> (string) preg_replace( '/^(<!-- file: [^\n]+ -->\n```\w*\n)/m', '$1x', $english, 1 ),
	'one block more'								=> $english. "\n```sh\nls\n```\n",
	'a row more in a table'					=> (string) preg_replace( '/^(<!-- table: [a-z-]+ -->\n\|[^\n]*\n\|[^\n]*\n)/m', "$1| `row` | - |\n", $english, 1 ),
];

$missed = [];

foreach( $doctored as $what => $text )
	if( $text === $english || docsDiffer( $shapes[0], docsShape( $text ) ) === '' )
		$missed[] = $what;

check( 'the comparison finds a heading of another level, a changed byte in a file block, a block more and a row more in a table'. ( $missed === [] ? '' : ' - not '. implode( ', ', $missed ) ), $missed === [] );

echo "\n";


// --- C. The example theme ---------------------------------------------------------

echo "The example theme of the guide - a theme to the checker, the catalogue and the build\n";

check( 'the English and the German guide hold the same example theme, file for file', $example === docsExample( $german ) && $example !== [] );

$tree = $work. '/'. $exampleKey;

foreach( $example as $path => $bytes ) {
	@mkdir( dirname( $tree. '/'. $path ), 0755, true );
	file_put_contents( $tree. '/'. $path, $bytes );
}

$treeGerman = $work. '/'. $exampleKey. '-de';

foreach( docsExample( $german ) as $path => $bytes ) {
	@mkdir( dirname( $treeGerman. '/'. $path ), 0755, true );
	file_put_contents( $treeGerman. '/'. $path, $bytes );
}

/** The files below a folder: path below it => bytes */
$filesOf = static function( string $dir ): array {

	$found = [];

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) ) as $file )
		$found[ substr( (string) $file->getPathname(), strlen( $dir ) + 1 ) ] = (string) file_get_contents( (string) $file->getPathname() );

	ksort( $found, SORT_STRING );

	return $found;
};

check( 'the folder written from the German guide is the folder written from the English one', $filesOf( $treeGerman ) === $filesOf( $tree ) );

// The folder drawn in the guide names every file the blocks write, and the picture the blocks cannot hold
preg_match( '/^```text\n('. preg_quote( $exampleKey, '/' ). '\/.*?)\n```$/ms', $english, $drawn );
$missing = array_values( array_filter( array_merge( [ 'preview.webp' ], array_keys( $example ) ), static fn( string $path ): bool => str_contains( $drawn[1] ?? '', basename( $path ) ) === false ) );

check( 'the tree of the folder in the guide names every file of the example and the picture'. ( $missing === [] ? '' : ' - not '. implode( ', ', $missing ) ), $missing === [] && isset( $drawn[1] ) === true );

// The register of the components of every feature of this repository, as bin/catalogue.php reads a package: the in-process answer of the one checker
[ $features, $problems ] = readFeatures( NINO_FEATURES_DIR );
[ $register, $found ] = packageRegister( $features );

check( 'every feature of this repository is read and registers its components without a problem', $problems === [] && $found === [] && $features !== [] );

$files = $filesOf( $tree );

check( '\Nino\Packages::check() takes the example theme: it is a theme', \Nino\Packages::check( $register, 'theme', $files ) === null );

[ $entry, $lines ] = packageEntry( $register, 'theme', $exampleKey, $files + [ 'preview.webp' => $webp ], $features );

$entryParts		= array_keys( (array) ( $entry['parts'] ?? [] ) );
$entryBlocks	= array_values( (array) ( $entry['blocks'] ?? [] ) );
$entryNeeds		= array_values( (array) ( $entry['requires']['features'] ?? [] ) );
$ownParts			= $exampleParts;
$ownBlocks		= $exampleBlocks;
sort( $entryParts );
sort( $entryBlocks );
sort( $ownParts );
sort( $ownBlocks );
sort( $entryNeeds );

// What a theme requires: the feature Theme, and the feature that brings the group of each part but the one of the page, as the register of the components says
$ownNeeds = [ 'theme' ];

foreach( $exampleParts as $name )
	if( $name !== 'page' )
		$ownNeeds[] = (string) ( \Nino\Components::groups( $register )[$name]['feature'] ?? '?' );

$ownNeeds = array_values( array_unique( $ownNeeds ) );
sort( $ownNeeds );

check( 'the catalogue reads it as an entry: no problem, the version of its theme.json, the parts and the blocks its folders hold, and as what it requires the feature Theme and the features of the groups of its parts',
	$lines === [] && ( $entry['version'] ?? '' ) === $exampleVersion && $entryParts === $ownParts && $entryBlocks === $ownBlocks
	&& $entryNeeds === $ownNeeds && count( $ownNeeds ) > 1 && array_diff( $entryNeeds, array_keys( $features ) ) === [] );

// The same theme as the working theme of a project: Basis, Design and Theme on, as theme-smoke has them
$app = ninoSandbox( 'docs' );

foreach( [ 'basis', 'design', 'theme' ] as $key )
	\Nino\Features::activate( $app, $key );

$app['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $app, '/config.php', [] )['/nino/modules'] ?? [] );
docsStart( $app );

$put = Theme::write( $app, $files, Theme::stamp( $app ) );
docsStart( $app );
$report = Theme::report( $app );

// Stumbling point: the options of the attributes of components of other features (Forms, Hours, Social) read the locales and the file system of a project that has these
// modules on, and warn in a sandbox that has none; they are no word of this guide, so what the build recorded is read and set aside, and the check at the end holds the drawing alone
ninoWarnings();

check( 'the build of the working theme takes it whole: no problem, no part without a group or at rest, and no value left out', $put['problem'] === null && array_key_exists( 'problem', $report ) === true && $report['problem'] === null && ( $report['dropped'] ?? [ 'x' ] ) === [] && ( $report['absent'] ?? [ 'x' ] ) === []
	&& ( $report['resting'] ?? [ 'x' ] ) === [] && ( $report['suggestion']['color-1'] ?? '' ) === ( $exampleTheme['brand']['color-1'] ?? null ) && is_file( ninoSandboxDir( $app ). '/private/assets/theme.css' ) === true );

// The part of the example the checks below change: the first part that declares a look - its group, the component and the word of that look, the first token the part sets, and the
// look that has a file of css. All of it is read from the example, none of it is named here
$probe = [ 'group' => '', 'path' => '', 'component' => '', 'word' => '', 'token' => '', 'file' => '' ];

foreach( $exampleParts as $name ) {

	$data = (array) json_decode( $files['parts/'. $name. '/part.json'], true );

	if( (array) ( $data['looks'] ?? [] ) === [] || (array) ( $data['tokens'] ?? [] ) === [] )
		continue;

	$component = (string) array_key_first( $data['looks'] );
	$probe = [ 'group' => $name, 'path' => 'parts/'. $name. '/part.json', 'component' => $component, 'word' => (string) array_key_first( (array) $data['looks'][$component] ), 'token' => (string) array_key_first( $data['tokens'] ), 'file' => '' ];

	foreach( (array) $data['looks'] as $of => $looks )
		foreach( array_keys( (array) $looks ) as $word )
			if( $probe['file'] === '' && isset( $files['parts/'. $name. '/looks/'. $of. '.'. $word. '.css'] ) === true )
				$probe['file'] = 'parts/'. $name. '/looks/'. $of. '.'. $word. '.css';

	break;
}

check( 'the example has a part that sets a token and declares a look with a file of css: what the checks of the checker and of the build change', $probe['path'] !== '' && $probe['file'] !== '' );

// What the guide says of the values of a look: the build writes them as a rule of the class of the look, in front of its css, and a share is a share of the default of the token,
// not of the value the part gives it. Held for every value a look of the example sets; where it is a share, the part is given a share of this suite's own for the same token,
// another than the look's, so that a rule written of the value of the part would show whatever the example sets
$overlaid = $files;
$looked = [ 'values' => 0, 'shares' => 0 ];

foreach( $exampleParts as $name ) {

	$data = (array) json_decode( $files['parts/'. $name. '/part.json'], true );

	foreach( (array) ( $data['looks'] ?? [] ) as $looks )
		foreach( (array) $looks as $look )
			foreach( (array) ( $look['tokens'] ?? [] ) as $tokenKey => $value )
				if( preg_match( '/^\d+%$/', (string) $value ) === 1 )
					$data['tokens'][$tokenKey] = (string) $value === '120%' ? '130%' : '120%';

	$overlaid['parts/'. $name. '/part.json'] = (string) json_encode( $data );
}

$laid = Theme::write( $app, $overlaid, Theme::stamp( $app ) );
docsStart( $app );
$sheet = (string) file_get_contents( ninoSandboxDir( $app ). '/private/assets/theme.css' );
$unwritten = $laid['problem'] === null ? [] : [ 'the build: '. (string) ( $laid['problem']['code'] ?? '?' ) ];

foreach( $exampleParts as $name ) {

	$data = (array) json_decode( $overlaid['parts/'. $name. '/part.json'], true );

	foreach( (array) ( $data['looks'] ?? [] ) as $component => $looks ) {
		foreach( (array) $looks as $word => $look ) {
			foreach( (array) ( $look['tokens'] ?? [] ) as $tokenKey => $value ) {

				$token	= (array) ( \Nino\Components::groups( $app )[$name]['tokens'][$tokenKey] ?? [] );
				$rule		= $token === [] ? '' : '.'. $component. '--look-'. $word. ' {'. "\n\t". $token['token']. ': '. \Nino\Components::written( $token, (string) $value ). ';';
				$css		= trim( (string) ( $files['parts/'. $name. '/looks/'. $component. '.'. $word. '.css'] ?? '' ) );
				$own		= $css === '' ? '' : substr( $css, 0, (int) strpos( $css, ':' ) + 1 );
				$ofPart	= isset( $data['tokens'][$tokenKey] ) === true ? $token['token']. ': '. \Nino\Components::written( $token, (string) $data['tokens'][$tokenKey] ). ';' : '';
				$looked['values']++;
				$looked['shares'] += $ofPart !== '' && preg_match( '/^\d+%$/', (string) $value ) === 1 ? 1 : 0;

				if( $token === [] || str_contains( $sheet, $rule ) === false || ( $ofPart !== '' && str_contains( $sheet, $ofPart ) === false )
					|| ( $own !== '' && ( str_contains( $sheet, $own ) === false || strpos( $sheet, $rule ) > strpos( $sheet, $own ) ) )
					|| str_contains( $sheet, '/* look '. $component. '.'. $word. ' */' ) === false || strpos( $sheet, '/* look '. $component. '.'. $word. ' */' ) > strpos( $sheet, $rule ) )
					$unwritten[] = $component. '.'. $word. ' '. $tokenKey;
			}
		}
	}
}

Theme::write( $app, $files, Theme::stamp( $app ) );
docsStart( $app );

check( 'the build writes each value of a look of the example as a rule of its class, a share of the default of the token and not of the value of the part, in front of the css of the look - values: '. $looked['values']. ', shares over a share of the part: '. $looked['shares']. ( $unwritten === [] ? '' : ' - NOT: '. implode( ', ', $unwritten ) ),
	$unwritten === [] && $looked['values'] > 0 );

// What the guide says the build does with a value the kind of a token does not take: the checker lets it pass, the build leaves it out
$other = $files;
$other[$probe['path']] = (string) json_encode( [ 'tokens' => [ $probe['token'] => 'sparkling' ] ] + (array) json_decode( $files[$probe['path']], true ) );
$kept = \Nino\Packages::check( $register, 'theme', $other );
$second = Theme::write( $app, $other, Theme::stamp( $app ) );
docsStart( $app );
$left = array_map( static fn( array $drop ): string => $drop['part']. ' '. $drop['token']. ' '. $drop['why'], (array) ( Theme::report( $app )['dropped'] ?? [] ) );
Theme::write( $app, $files, Theme::stamp( $app ) );
docsStart( $app );

check( 'a value that its token does not take passes the checker and is left out by the build, which names it', $kept === null && $second['problem'] === null && $left === [ $probe['group']. ' '. $probe['token']. ' value' ] );

// What the guide says the checker lets pass
$passes = [
	'a look that is declared and has no file'								=> static function( array $set ) use ( $probe ): array { unset( $set[$probe['file']] ); return $set; },
	'a class in theme.css that no component of the project has'	=> static function( array $set ): array { $set['theme.css'] .= "\n.gallery-grid { gap: 0; }"; return $set; },
	'a part of a group the project does not have'							=> static function( array $set ): array { $set['parts/gibtsnicht/part.json'] = '{ "contract": "gibtsnicht@^1.0", "tokens": { "box.pad": "120%" } }'; return $set; },
];
$refused = [];

foreach( $passes as $label => $change )
	if( \Nino\Packages::check( $register, 'theme', $change( $files ) ) !== null )
		$refused[] = $label;

check( 'the checker takes a look that is declared and has no file, a class in theme.css that no component has, and a part of a group the project does not have, as the guide says'. ( $refused === [] ? '' : ' - not '. implode( ', ', $refused ) ), $refused === [] );

// The file of the theme: the name the guide gives is the name Theme packs it under
$packed = Theme::pack( $app, ninoSandboxDir( $app ). '/private'. Theme::CURRENT );

check( 'the working theme is packed as the file the guide names, <key>-<version>.tar.gz', $packed['problem'] === null && $packed['file'] === $exampleKey. '-'. $exampleVersion. '.tar.gz' && str_contains( $english, '`<key>-<version>.tar.gz`' ) === true && str_contains( $german, '`<key>-<version>.tar.gz`' ) === true );

echo "\n";


// --- D. The sentences of the checker ---------------------------------------------------

echo "The sentences of the checker that the guide quotes - the example with one change\n";

/**
 *	A json file of a set of files, changed by a function
 */
$json = static function( array $set, string $path, callable $change ): array {
	$set[$path] = (string) json_encode( $change( (array) json_decode( $set[$path] ?? '', true ) ) );
	return $set;
};

// A token of a component of a group the example has no part of: what a look of the example may not set
$foreign = '';

foreach( \Nino\Components::groups( $app ) as $name => $group )
	foreach( array_keys( (array) ( $group['tokens'] ?? [] ) ) as $tokenKey )
		if( $foreign === '' && in_array( $name, $exampleParts, true ) === false && str_contains( (string) $tokenKey, '.' ) === true )
			$foreign = (string) $tokenKey;

// The change of the example that each code of the checker stands for. What a change is made on - the file, the key, the token, the look, the component, the block - is what the
// sentence of the row names: $path is the path the sentence begins with, $named are its words in double quotes, in their order. The sentence itself is asked of the checker
$changes = [
	'missing'					=> static function( array $set ): array { unset( $set['theme.json'] ); return $set; },
	'not-allowed'			=> static fn( array $set, string $path ): array => $set + [ $path => 'x' ],
	'file-version'		=> static fn( array $set, string $path ): array => $json( $set, $path, static fn( array $data ): array => [ 'version' => '1.0' ] + $data ),
	'part-key'				=> static fn( array $set, string $path, array $named ): array => $json( $set, $path, static fn( array $data ): array => $data + [ (string) ( $named[0] ?? '' ) => 'tint' ] ),
	'part-token'			=> static fn( array $set, string $path, array $named ): array => $json( $set, $path, static function( array $data ) use ( $named ): array { $data['tokens'][(string) ( $named[0] ?? '' )] = 'calc( 1px )'; return $data; } ),
	'looks'						=> static fn( array $set, string $path, array $named ): array => $json( $set, $path, static function( array $data ) use ( $named ): array {
		$component = (string) ( $named[0] ?? '' );
		$data['looks'][$component][(string) array_key_first( (array) ( $data['looks'][$component] ?? [ 'none' => [] ] ) )]['ground'] = 'pink';
		return $data;
	} ),
	'look-token'			=> static fn( array $set, string $path, array $named ): array => $json( $set, $path, static function( array $data ) use ( $named, $foreign ): array { $data['looks'][(string) ( $named[1] ?? '' )][(string) ( $named[0] ?? '' )]['tokens'] = [ $foreign => '0' ]; return $data; } ),
	'look-file'				=> static fn( array $set, string $path ): array => $set + [ $path => '.'. str_replace( '.', '--look-', basename( $path, '.css' ) ). ' { color: red; }' ],
	'page-css'				=> static fn( array $set, string $path ): array => $set + [ $path => '.'. $probe['component']. ' { color: red; }' ],
	'css'							=> static function( array $set, string $path ): array { $set[$path] = ( $set[$path] ?? '' ). "\n". '.'. str_replace( '.', '--look-', basename( $path, '.css' ) ). ' { color: red !important; }'; return $set; },
	'theme-css'				=> static function( array $set, string $path ): array { $set[$path] = ( $set[$path] ?? '' ). "\np { color: red; }"; return $set; },
	'block'						=> static function( array $set, string $path, array $named, string $sentence ): array {

		// The texts of the block in the first language that the sentence does not name are the ones that are gone
		foreach( array_keys( $set ) as $file ) {
			if( preg_match( '#^'. preg_quote( $path, '#' ). '/text/([a-z]{2}_[A-Z]{2})\.json$#', $file, $found ) === 1 && str_contains( $sentence, $found[1] ) === false ) {
				unset( $set[$file] );
				break;
			}
		}

		return $set;
	},
	'group-feature'		=> static fn( array $set, string $path, array $named ): array => $json( $set, $path, static fn( array $data ): array => [ 'contract' => (string) ( $named[0] ?? '' ). '@^1.0' ] + $data ),
];

/**
 *	The rows of the table of the sentences of a guide: code => sentence
 */
$quotedIn = static function( string $guide ): array {

	$quoted = [];

	foreach( docsTables( $guide )['refusals'] ?? [] as $row )
		$quoted[docsSpans( $row[0] )[0] ?? '?'] = docsSpans( $row[1] ?? '' )[0] ?? '';

	return $quoted;
};

$quoted		= $quotedIn( $english );
$unknown	= array_values( array_diff( array_keys( $quoted ), array_keys( $changes ) ) );
$drifted	= [];

foreach( $quoted as $code => $sentence ) {

	if( isset( $changes[$code] ) === false )
		continue;

	preg_match_all( '/"([^"]+)"/', $sentence, $named );
	$path			= preg_match( '#^([A-Za-z0-9_./-]+): #', $sentence, $found ) === 1 ? $found[1] : '';
	$problem	= \Nino\Packages::check( $register, 'theme', $changes[$code]( $files, $path, $named[1], $sentence ) );

	if( $problem === null || (string) $problem['code'] !== $code || \Nino\Packages::why( $problem ) !== $sentence )
		$drifted[] = $code. ( $problem === null ? ' (taken)' : ' ('. (string) $problem['code']. ': '. \Nino\Packages::why( $problem ). ')' );
}

$unquoted = array_values( array_diff( array_keys( $changes ), array_keys( $quoted ) ) );

check( 'the table of the guide has a row for each code this suite has a change of the example for, and no other'. ( $unknown === [] && $unquoted === [] ? '' : ' - NOT: '. implode( ', ', array_merge( $unknown, $unquoted ) ) ), $unknown === [] && $unquoted === [] && $foreign !== '' );
check( 'the English guide quotes for each code the sentence the checker gives for the example with the change of the row, under that code'. ( $drifted === [] ? '' : ' - NOT: '. implode( '; ', $drifted ) ), $drifted === [] );
check( 'the German guide quotes the same codes with the same sentences, in the same order', $quotedIn( $german ) === $quoted && count( docsTables( $german )['refusals'] ?? [] ) === count( $quoted ) && count( docsTables( $english )['refusals'] ?? [] ) === count( $quoted ) );

echo "\n";


// --- E. The classes the kernel writes ---------------------------------------------------

echo "The classes of the table - drawn by the kernel, the example being the working theme\n";

foreach( [ 'English' => $english, 'German' => $german ] as $language => $guide ) {

	$rows		= docsTables( $guide )['classes'] ?? [];
	$wrong	= [];

	foreach( $rows as $row )
		if( docsClasses( $app, docsSpans( $row[0] )[0] ?? '' ) !== ( docsSpans( $row[1] ?? '' )[0] ?? '?' ) )
			$wrong[] = $row[0];

	check( 'each call of the table of the '. $language. ' guide is drawn with the classes the guide names, '. count( $rows ). ' of them'. ( $wrong === [] ? '' : ' - NOT: '. implode( ', ', $wrong ) ), $wrong === [] && $rows !== [] );
}

// A project whose working theme has no look of that name draws the class of no look: the component of the table is the one that carries the look, and a call to it that names the
// look of another group is drawn plain
check( 'a call that names a look the theme has not is drawn in the standard look, and the plain look is the one the word regular names', docsClasses( $app, '[section-wrap id="a" look="nothing"]' ) === docsClasses( $app, '[section-wrap id="a"]' )
	&& docsClasses( $app, '[section-wrap id="a" look="regular"]' ) === 'section-wrap' );
check( 'none of it was a warning', ninoWarnings() === [] );

echo "\n";


// --- F. The tables against the code ------------------------------------------------------

echo "The tables of the guide - held to the constants of the code\n";

foreach( [ 'English' => $english, 'German' => $german ] as $language => $guide ) {

	[ $wrong, $count ] = docsConstants( $guide );

	check( 'the numbers and the lists in the tables of constants of the '. $language. ' guide are the constants named beside them, '. $count. ' rows'. ( $wrong === [] ? '' : ' - NOT: '. implode( ', ', $wrong ) ), $wrong === [] && $count > 0 );

	// The tokens of the page: the names, the kinds and the defaults
	$names	= [];
	$off		= [];

	foreach( docsTables( $guide )['page'] ?? [] as $row ) {

		$token	= '--page-'. ( docsSpans( $row[0] )[0] ?? '' );
		$names[]	= $token;

		if( ( docsSpans( $row[1] )[0] ?? '' ) !== ( \Nino\Components::PAGE[$token]['kind'] ?? 'none' ) || ( docsSpans( $row[2] )[0] ?? '' ) !== ( \Nino\Components::PAGE[$token]['value'] ?? 'none' ) )
			$off[] = $token;
	}

	check( 'the table of the tokens of the page of the '. $language. ' guide has every token of the kernel in its order, with its kind and its default'. ( $off === [] ? '' : ' - NOT: '. implode( ', ', $off ) ), $off === [] && $names === array_keys( \Nino\Components::PAGE ) );

	// What each feature requires
	$requires	= [];
	$off			= [];

	foreach( docsTables( $guide )['requires'] ?? [] as $row ) {

		$key = docsSpans( $row[0] )[0] ?? '';
		$requires[] = $key;
		$says = docsSpans( $row[1] ?? '' );
		$has = array_values( (array) ( $features[$key]['requires'] ?? [ 'none' ] ) );
		sort( $says );
		sort( $has );

		if( $says !== $has )
			$off[] = $key;
	}

	check( 'the table of the features of the '. $language. ' guide names what the manifest of each requires'. ( $off === [] ? '' : ' - NOT: '. implode( ', ', $off ) ), $off === [] && $requires !== [] );

	// The places of a theme: the constants of Theme and of the kernel, and the shipped theme where the guide says
	$places	= [];

	foreach( docsTables( $guide )['places'] ?? [] as $row )
		$places[] = docsSpans( $row[1] ?? '' )[0] ?? '';

	$ought = [ 'private'. Theme::CURRENT. '/', 'private'. Theme::OWN. '/<key>/', 'private'. Theme::STATES. '/', ltrim( \Nino\Packages::ROOT, '/' ). '/'. \Nino\Packages::FOLDERS['theme']. '/<key>/', 'features/Theme'. Theme::SHIPPED. '/', '<key>-<version>.tar.gz' ];

	check( 'the places of a theme in the table of the '. $language. ' guide are the paths of the code'. ( array_diff( $ought, $places ) === [] ? '' : ' - not '. implode( ', ', array_diff( $ought, $places ) ) ), array_values( array_diff( $ought, $places ) ) === [] && count( $places ) === count( $ought ) );
}

check( 'the shipped theme is where the guide says: a theme.json in the folder of the feature Theme', is_file( $repo. '/features/Theme'. Theme::SHIPPED. '/theme.json' ) === true );

echo "\n";


// --- G. The words of the workbench ----------------------------------------------------------

echo "The words of the workbench in bold - each is a text of the workbench in the language of the guide\n";

foreach( [ 'English' => [ $english, 'en_US' ], 'German' => [ $german, 'de_DE' ] ] as $language => [ $guide, $locale ] ) {

	$words = docsWords( $locale );
	[ $unsaid, $count ] = docsBold( $guide, $words );

	check( 'every word in bold in the '. $language. ' guide is a text of the workbench, '. $count. ' of them'. ( $unsaid === [] ? '' : ' - NOT: '. implode( ' | ', $unsaid ) ), $unsaid === [] && $count > 0 );
}

// The detector: a word that no text has, and a word that has one - the first text of the workbench that a line in bold can hold, read from its files
$said = (string) array_key_first( array_filter( docsWords( 'en_US' ), static fn( bool $yes, string|int $text ): bool => preg_match( '/^[^*\n]*[^*\s][^*\n]*$/', (string) $text ) === 1, ARRAY_FILTER_USE_BOTH ) );
[ $found ] = docsBold( "A **". $said. "** and a **Wholly invented word**.\n**Language:** English · [Deutsch](guide.de.md)\n```\n**Hidden**\n```\n", docsWords( 'en_US' ) );

check( 'a bold word that is no text of the workbench is found, a text of it is not, the line of the language is no word and a block of code holds none', $said !== '' && $found === [ 'Wholly invented word' ] );

echo "\n";

$none = [];
ninoDone( $none );

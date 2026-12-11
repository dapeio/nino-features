<?php
declare(strict_types=1);

/**
 *	Nino features
 *	docs-smoke.php	The documents of this repository that a person reads - README.md, README.de.md, AGENTS.md and every document below docs/, among them the guide for
 *									the author of a theme in English and in German - held to what a reader depends on, by what they do and not by what they say:
 *
 *										A. every relative link and every anchor lands on a file and a heading (an address on the web is not this test's to answer for); the two guides link
 *										   each other, and each README the guide of its language
 *										B. the two guides are one guide: the same levels of headings, the same fenced blocks and tables with the same rows in each section, and the same bytes
 *										   in every block that is a file
 *										C. the example theme of the guide, written from the file blocks of each language into a folder of this run's own, is the same folder, is a theme by
 *										   \Nino\Packages::check() over the register of the components of every feature of this repository, is read as an entry of the catalogue, is
 *										   taken by the build of the working theme with no value left out, and is packed as the file the guide names
 *										D. each sentence of the checker that the guide quotes is the sentence the checker gives for the example with one change, under the code it gives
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

	// The line that names the language is no word of the workbench
	foreach( explode( "\n", docsProse( $markdown ) ) as $line ) {

		if( preg_match( '/^\*\*(Language|Sprache):\*\*/', $line ) === 1 )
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

check( 'the guide holds the example theme in file blocks that name their files - theme.json, theme.css, the parts of the page and of the section with the CSS of two looks, and a block with a variant',
	array_keys( $example ) === [ 'theme.json', 'parts/page/part.json', 'parts/section/part.json', 'parts/section/looks/section-wrap.band.css', 'parts/section/looks/section-wrap.frame.css', 'theme.css',
		'blocks/stone-intro/block.json', 'blocks/stone-intro/block.tpl', 'blocks/stone-intro/variants/wide.tpl', 'blocks/stone-intro/text/en_US.json', 'blocks/stone-intro/text/de_DE.json' ] );

// The detector: a heading dropped, a byte of a file block changed, a block added, a row added to a table
$doctored = [
	'a heading of another level'		=> str_replace( "\n## Theme backups\n", "\n### Theme backups\n", $english ),
	'a changed byte in a file block'	=> str_replace( '"version": "1.0.0"', '"version": "1.0.1"', $english ),
	'one block more'								=> $english. "\n```sh\nls\n```\n",
	'a row more in a table'					=> str_replace( "| `basis` | - |", "| `basis` | - |\n| `row` | - |", $english ),
];

$missed = [];

foreach( $doctored as $what => $text )
	if( $text === $english || docsDiffer( $shapes[0], docsShape( $text ) ) === '' )
		$missed[] = $what;

check( 'the comparison finds a heading of another level, a changed byte in a file block, a block more and a row more in a table'. ( $missed === [] ? '' : ' - not '. implode( ', ', $missed ) ), $missed === [] );

echo "\n";


// --- C. The example theme ---------------------------------------------------------

echo "The example theme of the guide - a theme to the checker, the catalogue and the build\n";

check( 'the English and the German guide hold the same example theme, file for file', $example === docsExample( $german ) && count( $example ) === 11 );

$tree = $work. '/sandstone';

foreach( $example as $path => $bytes ) {
	@mkdir( dirname( $tree. '/'. $path ), 0755, true );
	file_put_contents( $tree. '/'. $path, $bytes );
}

$treeGerman = $work. '/sandstone-de';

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
preg_match( '/^```text\n(sandstone\/.*?)\n```$/ms', $english, $drawn );
$missing = array_values( array_filter( array_merge( [ 'preview.webp' ], array_keys( $example ) ), static fn( string $path ): bool => str_contains( $drawn[1] ?? '', basename( $path ) ) === false ) );

check( 'the tree of the folder in the guide names every file of the example and the picture'. ( $missing === [] ? '' : ' - not '. implode( ', ', $missing ) ), $missing === [] && isset( $drawn[1] ) === true );

// The register of the components of every feature of this repository, as bin/catalogue.php reads a package: the in-process answer of the one checker
[ $features, $problems ] = readFeatures( NINO_FEATURES_DIR );
[ $register, $found ] = packageRegister( $features );

check( 'every feature of this repository is read and registers its components without a problem', $problems === [] && $found === [] && count( $features ) > 40 );

$files = $filesOf( $tree );

check( '\Nino\Packages::check() takes the example theme: it is a theme', \Nino\Packages::check( $register, 'theme', $files ) === null );

[ $entry, $lines ] = packageEntry( $register, 'theme', 'sandstone', $files + [ 'preview.webp' => $webp ], $features );

check( 'the catalogue reads it as an entry: no problem, the version of its theme.json, the parts the guide shows, the one block, and the features a theme of Basis parts needs',
	$lines === [] && ( $entry['version'] ?? '' ) === '1.0.0' && array_keys( $entry['parts'] ?? [] ) === [ 'page', 'section' ] && ( $entry['blocks'] ?? [] ) === [ 'stone-intro' ]
	&& ( $entry['requires']['features'] ?? [] ) === [ 'basis', 'theme' ] );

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
	&& ( $report['resting'] ?? [ 'x' ] ) === [] && ( $report['suggestion']['color-1'] ?? '' ) === '#a8542b' && is_file( ninoSandboxDir( $app ). '/private/assets/theme.css' ) === true );

// What the guide says of the values of a look: the build writes them as a rule of the class of the look, in front of its css, and a share is a share of the default of the token,
// not of the value the part gives it (the part has 120 %, the look 150 %)
$sheet = (string) file_get_contents( ninoSandboxDir( $app ). '/private/assets/theme.css' );
$space = (array) ( \Nino\Components::groups( $app )['section']['tokens']['section-wrap.space'] ?? [] );
$rule = $space === [] ? '' : '.section-wrap--look-frame {'. "\n\t". $space['token']. ': '. \Nino\Components::written( $space, '150%' ). ';';

check( 'the build writes the value of the look frame as a rule of its class, a share of the default of the token and not of the 120 % of the part, in front of the css of the look',
	$space !== [] && str_contains( $sheet, $rule ) === true && str_contains( $sheet, $space['token']. ': '. \Nino\Components::written( $space, '120%' ). ';' ) === true && str_contains( $sheet, \Nino\Components::written( $space, '120%' ). ' ) * 1.5' ) === false
	&& strpos( $sheet, $rule ) < strpos( $sheet, '.section-wrap--look-frame { border:' ) && strpos( $sheet, '/* look section-wrap.frame */' ) < strpos( $sheet, $rule ) );

// What the guide says the build does with a value the kind of a token does not take: the checker lets it pass, the build leaves it out
$other = $files;
$other['parts/section/part.json'] = (string) json_encode( [ 'tokens' => [ 'section-title.transform' => 'sparkling' ] ] + (array) json_decode( $files['parts/section/part.json'], true ) );
$kept = \Nino\Packages::check( $register, 'theme', $other );
$second = Theme::write( $app, $other, Theme::stamp( $app ) );
docsStart( $app );
$left = array_map( static fn( array $drop ): string => $drop['part']. ' '. $drop['token']. ' '. $drop['why'], (array) ( Theme::report( $app )['dropped'] ?? [] ) );
Theme::write( $app, $files, Theme::stamp( $app ) );
docsStart( $app );

check( 'a value that its token does not take passes the checker and is left out by the build, which names it', $kept === null && $second['problem'] === null && $left === [ 'section section-title.transform value' ] );

// What the guide says the checker lets pass
$passes = [
	'a look that is declared and has no file'								=> static function( array $set ): array { unset( $set['parts/section/looks/section-wrap.frame.css'] ); return $set; },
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

check( 'the working theme is packed as the file the guide names, <key>-<version>.tar.gz', $packed['problem'] === null && $packed['file'] === 'sandstone-1.0.0.tar.gz' && str_contains( $english, '`<key>-<version>.tar.gz`' ) === true && str_contains( $german, '`<key>-<version>.tar.gz`' ) === true );

echo "\n";


// --- D. The sentences of the checker ---------------------------------------------------

echo "The sentences of the checker that the guide quotes - the example with one change\n";

/**
 *	A json file of the example, changed by a function
 */
$json = static fn( string $path, callable $change ): Closure => static function( array $set ) use ( $path, $change ): array {
	$set[$path] = (string) json_encode( $change( (array) json_decode( $set[$path], true ) ) );
	return $set;
};

// The change of the example that each code of the checker has in the table of the guide; the sentence is asked of the checker, never written here
$mutants = [
	'missing'					=> static function( array $set ): array { unset( $set['theme.json'] ); return $set; },
	'not-allowed'			=> static fn( array $set ): array => $set + [ 'notes.txt' => 'x' ],
	'file-version'		=> $json( 'theme.json', static fn( array $data ): array => [ 'version' => '1.0' ] + $data ),
	'part-key'				=> $json( 'parts/section/part.json', static fn( array $data ): array => $data + [ 'ground' => 'tint' ] ),
	'part-token'			=> $json( 'parts/section/part.json', static function( array $data ): array { $data['tokens']['section-wrap.space'] = 'calc( 1px )'; return $data; } ),
	'looks'						=> $json( 'parts/section/part.json', static function( array $data ): array { $data['looks']['section-wrap']['band']['ground'] = 'pink'; return $data; } ),
	'look-token'			=> $json( 'parts/section/part.json', static function( array $data ): array { $data['looks']['section-wrap']['frame']['tokens'] = [ 'button.radius' => '0' ]; return $data; } ),
	'look-file'				=> static fn( array $set ): array => $set + [ 'parts/section/looks/section-wrap.ghost.css' => '.section-wrap--look-ghost { color: red; }' ],
	'page-css'				=> static fn( array $set ): array => $set + [ 'parts/page/part.css' => '.section-wrap { color: red; }' ],
	'css'							=> static function( array $set ): array { $set['parts/section/looks/section-wrap.band.css'] .= "\n.section-wrap--look-band { color: red !important; }"; return $set; },
	'theme-css'				=> static function( array $set ): array { $set['theme.css'] .= "\np { color: red; }"; return $set; },
	'block'						=> static function( array $set ): array { unset( $set['blocks/stone-intro/text/de_DE.json'] ); return $set; },
	'group-feature'		=> $json( 'parts/section/part.json', static fn( array $data ): array => [ 'contract' => 'design@^1.0' ] + $data ),
];

$expected = [];

foreach( $mutants as $code => $change ) {
	$problem = \Nino\Packages::check( $register, 'theme', $change( $files ) );
	$expected[$code] = $problem === null ? [ '', '' ] : [ (string) $problem['code'], \Nino\Packages::why( $problem ) ];
}

$wrongCode = array_keys( array_filter( $expected, static fn( array $answer, string $code ): bool => $answer[0] !== $code, ARRAY_FILTER_USE_BOTH ) );

check( 'each change of the example is refused by the checker under the code of its row'. ( $wrongCode === [] ? '' : ' - NOT: '. implode( ', ', $wrongCode ) ), $wrongCode === [] && count( $expected ) === 13 );

foreach( [ 'English' => $english, 'German' => $german ] as $language => $guide ) {

	$rows		= docsTables( $guide )['refusals'] ?? [];
	$quoted	= [];

	foreach( $rows as $row )
		$quoted[docsSpans( $row[0] )[0] ?? '?'] = docsSpans( $row[1] ?? '' )[0] ?? '';

	$drifted = [];

	foreach( $expected as $code => [ , $sentence ] )
		if( ( $quoted[$code] ?? null ) !== $sentence )
			$drifted[] = $code;

	check( 'the '. $language. ' guide quotes for each code the sentence the checker gives, and only these codes'. ( $drifted === [] ? '' : ' - NOT: '. implode( ', ', $drifted ) ), $drifted === [] && array_keys( $quoted ) === array_keys( $expected ) && count( $rows ) === count( $quoted ) );
}

echo "\n";


// --- E. The classes the kernel writes ---------------------------------------------------

echo "The classes of the table - drawn by the kernel, the example being the working theme\n";

foreach( [ 'English' => $english, 'German' => $german ] as $language => $guide ) {

	$rows		= docsTables( $guide )['classes'] ?? [];
	$wrong	= [];

	foreach( $rows as $row )
		if( docsClasses( $app, docsSpans( $row[0] )[0] ?? '' ) !== ( docsSpans( $row[1] ?? '' )[0] ?? '?' ) )
			$wrong[] = $row[0];

	check( 'each call of the table of the '. $language. ' guide is drawn with the classes the guide names, '. count( $rows ). ' of them'. ( $wrong === [] ? '' : ' - NOT: '. implode( ', ', $wrong ) ), $wrong === [] && count( $rows ) === 8 );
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

	check( 'the numbers and the lists in the tables of constants of the '. $language. ' guide are the constants named beside them, '. $count. ' rows'. ( $wrong === [] ? '' : ' - NOT: '. implode( ', ', $wrong ) ), $wrong === [] && $count === 29 );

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

	check( 'the table of the features of the '. $language. ' guide names what the manifest of each requires'. ( $off === [] ? '' : ' - NOT: '. implode( ', ', $off ) ), $off === [] && count( $requires ) === 6 );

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

	check( 'every word in bold in the '. $language. ' guide is a text of the workbench, '. $count. ' of them'. ( $unsaid === [] ? '' : ' - NOT: '. implode( ' | ', $unsaid ) ), $unsaid === [] && $count > 30 );
}

// The detector: a word that no text has, and a word that has one
[ $found ] = docsBold( "A **Convert this website** and a **Wholly invented word**.\n**Language:** English\n```\n**Hidden**\n```\n", docsWords( 'en_US' ) );

check( 'a bold word that is no text of the workbench is found, a text of it is not, the line of the language is no word and a block of code holds none', $found === [ 'Wholly invented word' ] );

echo "\n";

$none = [];
ninoDone( $none );

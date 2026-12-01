<?php
declare(strict_types=1);

/**
 *	Nino features
 *	docs-smoke.php	The documents of this repository that a person reads - README.md, README.de.md and the guide for the author of a theme in docs/, English and
 *									German - held to what a reader depends on, by what they do and not by what they say:
 *
 *										A. every relative link and every anchor of them lands on a file and a heading (an address on the web is not this test's to answer for)
 *										B. the two guides are one guide: the same levels of headings, the same number of fenced blocks and of tables with the same rows in each section,
 *										   and a block that is a file - json, css, shell - the same bytes in both
 *										C. the example theme of the guide, written from its blocks into a tree of this run's own, is read by bin/catalogue.php and built by bin/build.php,
 *										   from the English guide and from the German one alike; the commands of the guide run; with each fault that the guide names a rule for it is
 *										   refused, with the sentence the guide quotes; and what the guide says the build does not know, it does not know
 *										D. docs/ stands beside the packages and goes into none: a build of the tree with it holds the same archives, and no archive holds a file of it
 *
 *										E. the sentences the guides quote - of the editor, of the build, of the upload - are read from the guides and held to the words of the Themes panel and to what the
 *										   build says; the example theme draws every variant it declares; the lists and limits in the tables of the guides are those of the code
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

// A directory of this run's own for the trees, the keys and the output - and, defined before the kernel loads, the features directory, so that nothing is written below this repository's own features/
$work = sys_get_temp_dir(). '/nino-docs-smoke-'. uniqid();
mkdir( $work. '/project-features', 0700, true );

// Registered at once and needing nothing of the kernel: a run that ends below, on a kernel that cannot read packages, leaves no folder behind
register_shutdown_function( static function() use ( $work ): void {

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $work, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? @rmdir( $item->getPathname() ) : @unlink( $item->getPathname() );

	@rmdir( $work );
} );

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $work. '/project-features' );
require $root. '/tests/harness.php';

if( class_exists( '\Nino\Packages' ) === false || class_exists( '\Nino\Archive' ) === false || \Nino\Catalogue::FORMAT !== 2 ) {
	fwrite( STDERR, 'The Nino checkout at '. $root. ' ('. \Nino\VERSION. ') has no packages and no catalogue of format 2 - the guide describes the build that needs the Nino that reads them'. "\n" );
	exit( 2 );
}

$repo = dirname( __DIR__ );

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
 *	What a guide is made of, for the comparison of two of them: the levels of its headings, and for each section - the part below a heading of the second level - its fenced
 *	blocks (language, the path its marker names where it has one, the bytes) and its tables (the number of rows of each)
 *
 *	@param		string		$markdown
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
 *	of the languages of files, and any block with a marker - in the same order; a tree or a command line is the language's own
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
 *	Run a script with this php - the status first, then stdout and stderr
 *
 *	@param		string		$script
 *	@param		array			$args
 *	@param		string		$cwd						Where it runs
 *
 *	@return 	array
 */
function docsRun( string $script, array $args, string $cwd ): array {

	global $work;

	$command = escapeshellarg( PHP_BINARY ). ' '. escapeshellarg( $script );

	foreach( $args as $arg )
		$command .= ' '. escapeshellarg( (string) $arg );

	$errors		= $work. '/stderr-'. bin2hex( random_bytes( 4 ) );
	$process	= proc_open( $command, [ 1 => [ 'pipe', 'w' ], 2 => [ 'file', $errors, 'w' ] ], $pipes, $cwd );

	if( is_resource( $process ) === false )
		return [ -1, '', 'proc_open failed' ];

	$stdout = (string) stream_get_contents( $pipes[1] );
	fclose( $pipes[1] );
	$status = proc_close( $process );
	$stderr = (string) @file_get_contents( $errors );
	@unlink( $errors );

	return [ $status, $stdout, $stderr ];
}

/**
 *	A tree copied, without the names of the top level that are skipped
 */
function docsCopy( string $from, string $to, array $skip = [] ): void {

	mkdir( $to, 0755, true );

	foreach( scandir( $from ) ?: [] as $entry ) {

		if( $entry === '.' || $entry === '..' || in_array( $entry, $skip, true ) === true )
			continue;

		if( is_dir( $from. '/'. $entry ) === true )
			docsCopy( $from. '/'. $entry, $to. '/'. $entry );
		else
			copy( $from. '/'. $entry, $to. '/'. $entry );
	}
}

/**
 *	The files below a folder: path below it => bytes
 */
function docsFiles( string $dir ): array {

	$found = [];

	if( is_dir( $dir ) === false )
		return $found;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) ) as $file )
		$found[ substr( (string) $file->getPathname(), strlen( $dir ) + 1 ) ] = (string) file_get_contents( (string) $file->getPathname() );

	ksort( $found, SORT_STRING );

	return $found;
}

/**
 *	What a guide quotes of the words that refuse a broken rule of a theme's CSS: the sentences of the editor, those of the build and the one of the upload
 *
 *	@param		string		$markdown				A guide
 *	@param		string		$locale					'en_US' or 'de_DE'
 *
 *	@return 	array											[ 'editor' => [ ... ], 'build' => [ ... ], 'upload' => '...' ]; empty where the paragraph is not found
 */
function docsQuoted( string $markdown, string $locale ): array {

	$pattern = $locale === 'en_US'
		? '/the editor says so at the field, for example: (.+?)\. The build says it in English with the path of the file, for example: (.+?)\. The upload says the same sentence for every fault of a `part\.css`: (.+)$/m'
		: '/sagt es der Editor am Feld, etwa: (.+?)\. Der Bau sagt es auf Englisch mit dem Pfad der Datei, etwa: (.+?)\. Das Hochladen sagt für jeden Fehler eines `part\.css` denselben Satz: (.+)$/m';

	if( preg_match( $pattern, $markdown, $found ) !== 1 )
		return [];

	return [ 'editor' => explode( '; ', $found[1] ), 'build' => explode( '; ', $found[2] ), 'upload' => rtrim( $found[3], '.' ) ];
}

/**
 *	The sentence a text of the panel gives with its param put in, without the full stop at its end - what the guide quotes
 *
 *	@param		array			$texts				The words of the panel of one language
 *	@param		string		$key					The key of the text, without the brackets
 *	@param		string		$param				What stands where the %s is
 *
 *	@return 	string										'' where the panel has no such text
 */
function docsSay( array $texts, string $key, string $param ): string {

	return isset( $texts['[['. $key. ']]'] ) === true && is_string( $texts['[['. $key. ']]'] ) === true ? rtrim( sprintf( $texts['[['. $key. ']]'], $param ), '.' ) : '';
}

/**
 *	The words of a list in backticks that stand in the row of a table that begins with a cell, after a marker
 *
 *	@return 	array											The words, in order; empty where the row is not found
 */
function docsRowWords( string $markdown, string $cell, string $marker ): array {

	if( preg_match( '/^\| '. preg_quote( $cell, '/' ). ' \| .*?'. preg_quote( $marker, '/' ). '(.*?) \|$/m', $markdown, $row ) !== 1 )
		return [];

	preg_match_all( '/`([^`]+)`/', $row[1], $words );

	return $words[1];
}

/**
 *	The example theme of a guide: path => bytes, from the blocks that name a file by the marker before them
 */
function docsExample( string $markdown ): array {

	preg_match_all( '/^<!-- file: ([^\n]+) -->\n```\w*\n(.*?)\n```$/ms', $markdown, $blocks, PREG_SET_ORDER );

	$files = [];

	foreach( $blocks as $block )
		$files[$block[1]] = $block[2]. "\n";

	return $files;
}

/**
 *	The tree bin/build.php and bin/catalogue.php read, below a directory: the scripts beside it, the two features a theme of Basis parts needs and, where files are
 *	given, the theme of the guide as the folder themes/sandstein/ with its picture
 */
function docsTree( string $dest, array $example ): void {

	global $repo, $webp;

	docsCopy( $repo. '/bin', $dest. '/bin', [ 'check.sh', 'release.sh' ] );
	docsCopy( $repo. '/features/Basis', $dest. '/features/Basis', [ 'tests' ] );
	docsCopy( $repo. '/features/Themes', $dest. '/features/Themes', [ 'tests' ] );
	mkdir( $dest. '/applications' );

	foreach( $example as $path => $bytes ) {
		@mkdir( dirname( $dest. '/themes/sandstein/'. $path ), 0755, true );
		file_put_contents( $dest. '/themes/sandstein/'. $path, $bytes );
	}

	file_put_contents( $dest. '/themes/sandstein/preview.webp', $webp );
}

echo "Checkout: $root (Nino ". \Nino\VERSION. ")\nWork:     $work\n\n";


// --- A. Links and anchors ------------------------------------------------------

echo "README.md, README.de.md and docs/ - every relative link and anchor lands\n";

$documents = array_merge( [ $repo. '/README.md', $repo. '/README.de.md' ], glob( $repo. '/docs/*.md' ) ?: [] );

foreach( $documents as $document ) {

	[ $dead, $count ] = docsDeadLinks( $document );

	check( 'every relative link of '. substr( $document, strlen( $repo ) + 1 ). ' lands on a file and a heading'. ( $dead === [] ? '' : ' - not '. implode( ', ', $dead ) ), $count > 0 && $dead === [] );
}

check( 'the guides are among them, and each links the other', in_array( $repo. '/docs/themes.md', $documents, true ) === true && in_array( $repo. '/docs/themes.de.md', $documents, true ) === true
	&& str_contains( (string) file_get_contents( $repo. '/docs/themes.md' ), '](themes.de.md)' ) === true && str_contains( (string) file_get_contents( $repo. '/docs/themes.de.md' ), '](themes.md)' ) === true );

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

$english	= (string) file_get_contents( $repo. '/docs/themes.md' );
$german		= (string) file_get_contents( $repo. '/docs/themes.de.md' );
$shapes		= [ docsShape( $english ), docsShape( $german ) ];
$differ		= docsDiffer( $shapes[0], $shapes[1] );

check( 'the two guides have the same levels of headings, the same fenced blocks and tables in every section, and the same bytes in every block that is a file'. ( $differ === '' ? '' : ' - they differ in '. $differ ), $differ === '' );
check( 'the guide is a whole: fifteen sections, the example theme in six blocks that name their file, a tree and a shell block', count( $shapes[0]['sections'] ) === 16 && array_sum( array_map( static fn( array $section ): int => count( $section['blocks'] ), $shapes[0]['sections'] ) ) === 8
	&& array_keys( docsExample( $english ) ) === [ 'theme.json', 'theme.css', 'parts/section/part.json', 'parts/section/part.css', 'parts/page/part.json', 'parts/button/part.json' ] );

// The detector: a heading dropped, a byte of a file block changed, a block added, a row added to a table
$doctored = [
	'a heading of another level'		=> str_replace( "\n## Into the catalogue\n", "\n### Into the catalogue\n", $english ),
	'a changed byte in a file block'	=> str_replace( '"version": "1.0.0"', '"version": "1.0.1"', $english ),
	'one block more'								=> $english. "\n```sh\nls\n```\n",
	'a row more in a table'					=> str_replace( "| any other file |", "| a row |\n| any other file |", $english ),
];

$missed = [];

foreach( $doctored as $what => $text )
	if( $text === $english || docsDiffer( $shapes[0], docsShape( $text ) ) === '' )
		$missed[] = $what;

check( 'the comparison finds a heading of another level, a changed byte in a file block, a block more and a row more in a table'. ( $missed === [] ? '' : ' - not '. implode( ', ', $missed ) ), $missed === [] );

echo "\n";


// --- C. The example theme ---------------------------------------------------------

echo "The example theme of the guide - read and built by the scripts of the catalogue\n";

$example = docsExample( $english );

check( 'the English and the German guide hold the same example theme, file for file', $example === docsExample( $german ) && count( $example ) === 6 );

$tree = $work. '/tree';
docsTree( $tree, $example );

[ $status, $stdout, $stderr ] = docsRun( $tree. '/bin/catalogue.php', [ $root ], $tree );
$entry = [];

foreach( (array) ( json_decode( $stdout, true )['packages'] ?? [] ) as $package )
	if( ( $package['kind'] ?? '' ) === 'theme' && ( $package['key'] ?? '' ) === 'sandstein' )
		$entry = $package;

check( 'bin/catalogue.php accepts the example theme and lists it with the parts the guide gives it, and says nothing on stderr',
	$status === 0 && $stderr === '' && ( $entry['version'] ?? '' ) === '1.0.0' && array_keys( $entry['parts'] ?? [] ) === [ 'button', 'page', 'section' ] && ( $entry['requires']['features'] ?? [] ) === [ 'basis', 'themes' ] );

// The same from the German guide: the tree is the same bytes
$tree2 = $work. '/tree-de';
docsTree( $tree2, docsExample( $german ) );

check( 'the folder written from the German guide is the folder written from the English one', docsFiles( $tree2. '/themes' ) === docsFiles( $tree. '/themes' ) );

// The commands of the guide, as they stand in its shell block, run in the tree with the paths of this run: the key is made here, where the guide makes it with openssl
preg_match( '/^```sh\n(.*?)\n```$/ms', $english, $shell );

$key = openssl_pkey_new( [ 'private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1' ] );
openssl_pkey_export( $key, $privatePem );
file_put_contents( $tree. '/rehearsal-key.pem', $privatePem );
chmod( $tree. '/rehearsal-key.pem', 0600 );

$commands	= array_values( array_filter( explode( "\n", $shell[1] ?? '' ), static fn( string $line ): bool => str_starts_with( $line, 'php bin/' ) === true ) );
$ran			= [];

foreach( $commands as $command ) {

	$args = str_getcsv( substr( $command, strlen( 'php ' ) ), ' ' );
	$args = array_map( static fn( string $arg ): string => $arg === '../nino' ? $GLOBALS['root'] : ( $arg === '/tmp/rehearsal' ? $GLOBALS['work']. '/rehearsal' : $arg ), $args );
	$script = array_shift( $args );
	$ran[] = docsRun( $tree. '/'. $script, $args, $tree );
}

$built = docsFiles( $work. '/rehearsal' );

check( 'the commands of the guide run: bin/catalogue.php prints the entry, bin/build.php writes the archive theme-sandstein-1.0.0.tar.gz of the theme, its picture beside it and the signed index',
	count( $commands ) === 2 && array_column( $ran, 0 ) === [ 0, 0 ] && array_keys( $built ) === [ 'catalogue.json', 'catalogue.json.sig', 'feature-basis-1.0.0.tar.gz', 'feature-themes-1.0.0.tar.gz', 'theme-sandstein-1.0.0.tar.gz', 'theme-sandstein-1.0.0.webp' ] && $built['theme-sandstein-1.0.0.webp'] === $webp );

$files = \Nino\Archive::read( $built['theme-sandstein-1.0.0.tar.gz'] ?? '', 'sandstein', \Nino\Packages::LIMITS['theme']['files'], \Nino\Packages::LIMITS['theme']['bytes'], \Nino\Packages::LIMITS['theme']['bytes'] );

check( 'the archive holds the files of the guide and the picture, and nothing else', is_array( $files ) === true && $files === docsFiles( $tree. '/themes/sandstein' ) && array_keys( $files ) === [ 'parts/button/part.json', 'parts/page/part.json', 'parts/section/part.css', 'parts/section/part.json', 'preview.webp', 'theme.css', 'theme.json' ] );

/**
 *	A copy of the tree with one change made to it, read by bin/catalogue.php
 *
 *	@param		callable	$change				( string $tree ): void
 *
 *	@return 	array											[ status, stderr ]
 */
$refusal = static function( callable $change ) use ( $tree, $work ): array {

	static $count = 0;

	$copy = $work. '/case-'. ++$count;

	docsCopy( $tree, $copy );
	$change( $copy );

	[ $status, , $stderr ] = docsRun( $copy. '/bin/catalogue.php', [ $GLOBALS['root'] ], $copy );

	\Nino\Filesystem::removeDir( $copy );

	return [ $status, $stderr ];
};

$theme		= '/themes/sandstein';
$append		= static fn( string $file, string $css ): Closure => static function( string $tree ) use ( $theme, $file, $css ): void { file_put_contents( $tree. $theme. '/'. $file, $css, FILE_APPEND ); };
$section	= static function( string $tree, callable $change ) use ( $theme ): void {
	$path = $tree. $theme. '/parts/section/part.json';
	file_put_contents( $path, json_encode( $change( json_decode( (string) file_get_contents( $path ), true ) ), JSON_UNESCAPED_SLASHES ) );
};

// The sentences the guide quotes are read from the guide - in both languages - and held to the words of the panel and of the build, so that a quote that drifts from them is red
$quotedEnglish	= docsQuoted( $english, 'en_US' );
$quotedGerman		= docsQuoted( $german, 'de_DE' );
$panelTexts			= [ 'en_US' => (array) require $repo. '/features/Themes/text/en_US.php', 'de_DE' => (array) require $repo. '/features/Themes/text/de_DE.php' ];
$unsaid				= [];

// Each quote under the key of its own text, in the language of the guide, with the param the guide shows
foreach( [ 'en_US' => $quotedEnglish, 'de_DE' => $quotedGerman ] as $locale => $quoted ) {

	$expected = [
		$quoted['editor'][0] ?? 'none'	=> docsSay( $panelTexts[$locale], '/_admin/themes/rule/important', '' ),
		$quoted['editor'][1] ?? 'none'	=> docsSay( $panelTexts[$locale], '/_admin/themes/rule/class-foreign', 'button' ),
		( $quoted['upload'] ?? 'none' )	=> docsSay( $panelTexts[$locale], '/_admin/error/themes_upload_package_css', 'parts/section/part.css' ),
	];

	foreach( $expected as $sentence => $said )
		if( $said === '' || $said !== (string) $sentence )
			$unsaid[] = $locale. ': '. $sentence;
}

check( 'the sentences of the editor and of the upload that the guide quotes are the texts of the Themes panel under their own keys, in the language of the guide, with the params the guide shows'. ( $unsaid === [] ? '' : ' - NOT: '. implode( ' | ', $unsaid ) ), $unsaid === [] && count( $quotedEnglish['editor'] ?? [] ) === 2 && count( $quotedGerman['editor'] ?? [] ) === 2 );
check( 'both guides quote the same sentences of the build, two of them', ( $quotedEnglish['build'] ?? [] ) === ( $quotedGerman['build'] ?? [ 'none' ] ) && count( $quotedEnglish['build'] ?? [] ) === 2 );

$important	= $quotedEnglish['build'][0] ?? '?';
$reads			= $quotedEnglish['build'][1] ?? '?';
preg_match( '/\| any other file \| refused by the build with its path \((.+?)\);/', $english, $foreignFile );
$notAFile		= $foreignFile[1] ?? '?';

// What the guide names a rule for, each with the sentence the guide gives or the words of its table
$faults = [
	[ '!important in a part.css'										, 'themes/sandstein/parts/section/part.css'	, $important																				, $append( 'parts/section/part.css', ".section-title { color: red !important; }\n" ) ],
	[ 'a class of another group in a part.css'		, 'themes/sandstein/parts/section/part.css'	, 'meets the class .button, which is no class of its own components'	, $append( 'parts/section/part.css', ".button { color: red; }\n" ) ],
	[ 'a token of another group read by a part.css'	, 'themes/sandstein/parts/section/part.css'	, $reads	, $append( 'parts/section/part.css', ".section-title { padding: var(--button-radius); }\n" ) ],
	[ 'a key of a part.json that is none'					, 'themes/sandstein/parts/section/part.json'	, '"colours" is no key of a part - there are contract, ladders, knobs, variants, standard, values'	, static fn( string $tree ) => $section( $tree, static fn( array $json ): array => $json + [ 'colours' => [ 'a' => 1 ] ] ) ],
	[ 'a ladder of four steps'										, 'themes/sandstein/parts/section/part.json'	, '"ladder" is a list of 5 steps'																			, static fn( string $tree ) => $section( $tree, static function( array $json ): array { $json['ladders']['section-wrap.space'] = array_slice( $json['ladders']['section-wrap.space'], 0, 4 ); return $json; } ) ],
	[ 'a step of a ladder that is no length'		, 'themes/sandstein/parts/section/part.json'	, 'a step of the ladder is a value of css of at most 120 characters'		, static fn( string $tree ) => $section( $tree, static function( array $json ): array { $json['ladders']['section-wrap.space'][0] = 'url(x.png)'; return $json; } ) ],
	[ 'a value that is no step from -2 to 2'		, 'themes/sandstein/parts/section/part.json'	, '"values" is a map of at most 64 knobs of the part'											, static fn( string $tree ) => $section( $tree, static function( array $json ): array { $json['values']['section-wrap.space'] = 3; return $json; } ) ],
	[ 'a part.css for the page'										, 'themes/sandstein/parts/page'							, 'the page has no stylesheet: its part is part.json alone'							, static fn( string $tree ) => file_put_contents( $tree. $theme. '/parts/page/part.css', ".section-wrap { color: red; }\n" ) ],
	[ 'an element selector in theme.css'					, 'themes/sandstein/theme.css'							, 'meets more than classes'																	, $append( 'theme.css', "p { color: red; }\n" ) ],
	[ 'a token of the page set by theme.css'			, 'themes/sandstein/theme.css'							, 'sets --page-radius, which is no token of its own components'				, $append( 'theme.css', ":root { --page-radius: 0; }\n" ) ],
	[ 'a file that is no file of a theme'					, 'themes/sandstein'													, $notAFile																, static fn( string $tree ) => file_put_contents( $tree. $theme. '/notes.txt', 'x' ) ],
	[ 'a theme without a picture'									, 'themes/sandstein'													, 'has no preview.webp'																	, static fn( string $tree ) => unlink( $tree. $theme. '/preview.webp' ) ],
	[ 'a group no feature brings'								, 'themes/sandstein/parts/gibtsnicht'						, 'no feature of this repository brings the group'										, static function( string $tree ) use ( $theme ): void { mkdir( $tree. $theme. '/parts/gibtsnicht' ); file_put_contents( $tree. $theme. '/parts/gibtsnicht/part.json', '{ "contract": "gibtsnicht@^1.0" }' ); } ],
];

$wrong = [];

foreach( $faults as [ $label, $named, $sentence, $change ] ) {

	[ $status, $stderr ] = $refusal( $change );

	if( $status !== 1 || str_contains( $stderr, $named ) === false || str_contains( $stderr, $sentence ) === false )
		$wrong[] = $label. ' ('. ( $status === 1 ? trim( $stderr ) : 'status '. $status ). ')';
}

check( 'each fault that the guide names a rule for is refused by bin/catalogue.php with the path of the file and the sentence - '. count( $faults ). ' of them'. ( $wrong === [] ? '' : ' - NOT: '. implode( ' | ', $wrong ) ), $wrong === [] && count( $faults ) >= 4 );

// What the guide says the build does not know: a description of more than 240 characters and a key of the brand that is none pass, and so does a rule written for the class a variant has not
$passes = [
	'a description of 300 characters'					=> static function( string $tree ) use ( $theme ): void { $path = $tree. $theme. '/theme.json'; $json = json_decode( (string) file_get_contents( $path ), true ); $json['description']['en_US'] = str_repeat( 'x', 300 ); file_put_contents( $path, json_encode( $json ) ); },
	'a key of the brand that is none'						=> static function( string $tree ) use ( $theme ): void { $path = $tree. $theme. '/theme.json'; $json = json_decode( (string) file_get_contents( $path ), true ); $json['brand']['colour-1'] = '#ffffff'; file_put_contents( $path, json_encode( $json ) ); },
	'a rule for .section-wrap--band, which no variant has'	=> $append( 'parts/section/part.css', ".section-wrap--band { color: red; }\n" ),
];

$accepted = [];

foreach( $passes as $label => $change ) {

	[ $status ] = $refusal( $change );

	if( $status === 0 )
		$accepted[] = $label;
}

check( 'the build accepts a description of 300 characters, a key of the brand that is none and a rule for .section-wrap--band, as the guide says it does', array_keys( $passes ) === $accepted );

// The form of the class is the guide's and the kernel's (Components::render() adds <component>--variant-<name>); it is not drawn here, because a bare register of the features answers "is no component that is registered" and only a project with the hook of the themes knows a variant that a theme brings
// The look a variant promises is drawn: each variant the example declares has its rule, for the class a variant has, <component>--variant-<name>, of a component of the group
$declared	= (array) ( json_decode( $example['parts/section/part.json'], true )['variants'] ?? [] );
$undrawn	= [];

foreach( $declared as $component => $names )
	foreach( array_keys( (array) $names ) as $name )
		if( is_dir( $repo. '/features/Basis/components/'. $component ) === false || preg_match( '/\.'. preg_quote( $component, '/' ). '--variant-'. preg_quote( (string) $name, '/' ). '(?![a-z0-9-])/', $example['parts/section/part.css'] ) !== 1 )
			$undrawn[] = $component. '--variant-'. $name;

check( 'every variant the example theme declares is drawn by a rule for <component>--variant-<name>, of a component Basis has'. ( $undrawn === [] ? '' : ' - NOT: '. implode( ', ', $undrawn ) ), $undrawn === [] && $declared !== [] );

echo "\n";


// --- The tables of the guide against the code ----------------------------------------

echo "The tables of the guide - held to the lists of the code\n";

require_once $repo. '/features/Themes/Store/Store.php';
require_once $repo. '/features/Themes/Brand/Brand.php';
require_once $repo. '/features/Themes/Palette/Palette.php';
require_once $repo. '/features/Themes/Mix/Mix.php';

$words	= static fn( array $list ): array => array_map( 'strval', $list );
$brandCode = array_merge( \Nino\Modules\Themes\Brand::KEYS, \Nino\Modules\Themes\Brand::MODES, array_keys( \Nino\Modules\Themes\Palette::TONES ), [ '#rrggbb' ] );
$sets		= static function( array $list ): array { $list = array_map( 'strval', $list ); sort( $list ); return $list; };
$rows		= [
	'the reserved keys'							=> [ docsRowWords( $english, '`key`', 'not one of ' ), docsRowWords( $german, '`key`', 'keiner von ' ), \Nino\Modules\Themes\Store::RESERVED ],
	'the keys, tones and modes of the brand'	=> [ docsRowWords( $english, '`brand`', '' ), docsRowWords( $german, '`brand`', '' ), $brandCode ],
];

$off = [];

// As equal sets: a word the code does not have is as wrong as a word it has that the guide leaves out
foreach( $rows as $what => [ $one, $other, $code ] )
	if( $sets( $one ) !== $sets( $code ) || $sets( $other ) !== $sets( $code ) )
		$off[] = $what;

check( 'the reserved keys, and the keys, the tones and the modes of the brand in the table of theme.json are the lists of the code, as sets, in both guides'. ( $off === [] ? '' : ' - NOT: '. implode( ', ', $off ) ), $off === [] );

$basis = array_map( 'basename', glob( $repo. '/features/Basis/groups/*', GLOB_ONLYDIR ) ?: [] );

preg_match( '/Basis brings (.+?); some other/', $english, $groupsEnglish );
preg_match( '/Basis bringt (.+?); andere/', $german, $groupsGerman );
preg_match_all( '/`([a-z]+)`/', $groupsEnglish[1] ?? '', $listedEnglish );
preg_match_all( '/`([a-z]+)`/', $groupsGerman[1] ?? '', $listedGerman );

check( 'the groups the guide says Basis brings are the groups of Basis, in both guides, and `form` is a group of Forms', $listedEnglish[1] === $basis && $listedGerman[1] === $basis && $basis !== [] && is_dir( $repo. '/features/Forms/groups/form' ) === true );

$limits = \Nino\Packages::LIMITS['theme'];
$fits		= [
	$english	=> [ $limits['files']. ' files', ( $limits['bytes'] / 1048576 ). ' MB unpacked', \Nino\Packages::MAX_PARTS. ' parts', ( \Nino\Packages::MAX_JSON / 1024 ). ' KB and '. \Nino\Packages::DEPTH. ' levels', ( \Nino\Packages::MAX_PREVIEW / 1024 ). ' KB and '. \Nino\Blocks::MAX_SIDE, '| `theme.css` | optional; up to '. ( \Nino\Packages::MAX_CSS / 1024 ). ' KB |', '| `parts/<group>/part.css` | optional; up to '. ( \Nino\Packages::MAX_CSS / 1024 ). ' KB;', 'picture up to '. ( \Nino\Blocks::MAX_PICTURE / 1024 ). ' KB', 'UTF-8 text up to '. ( \Nino\Packages::MAX_TEXT / 1024 ). ' KB', 'the archive at most '. ( \Nino\Catalogue::ARCHIVE_BYTES['theme'] / 1048576 ). ' MB', 'description of up to '. \Nino\Blocks::MAX_DESCRIPTION. ' characters', 'a name of up to '. \Nino\Blocks::MAX_NAME. ' characters on upload and up to '. \Nino\Modules\Themes\Mix::NAME_LENGTH. ' in the field' ],
	$german		=> [ $limits['files']. ' Dateien', ( $limits['bytes'] / 1048576 ). ' MB entpackt', \Nino\Packages::MAX_PARTS. ' Teile', ( \Nino\Packages::MAX_JSON / 1024 ). ' KB und '. \Nino\Packages::DEPTH. ' Ebenen', ( \Nino\Packages::MAX_PREVIEW / 1024 ). ' KB und '. \Nino\Blocks::MAX_SIDE, '| `theme.css` | optional; bis '. ( \Nino\Packages::MAX_CSS / 1024 ). ' KB |', '| `parts/<group>/part.css` | optional; bis '. ( \Nino\Packages::MAX_CSS / 1024 ). ' KB;', 'ein Bild bis '. ( \Nino\Blocks::MAX_PICTURE / 1024 ). ' KB', 'UTF-8-Text bis '. ( \Nino\Packages::MAX_TEXT / 1024 ). ' KB', 'das Archiv höchstens '. ( \Nino\Catalogue::ARCHIVE_BYTES['theme'] / 1048576 ). ' MB', 'Beschreibung bis '. \Nino\Blocks::MAX_DESCRIPTION. ' Zeichen', 'Namen bis '. \Nino\Blocks::MAX_NAME. ' Zeichen beim Hochladen, bis '. \Nino\Modules\Themes\Mix::NAME_LENGTH. ' im Feld' ],
];

$wrongLimits = [];

foreach( $fits as $guide => $needles )
	foreach( $needles as $needle )
		if( str_contains( $guide, $needle ) === false )
			$wrongLimits[] = $needle;

check( 'the limits of the files, the parts, the JSON, the picture and the words of a theme in the guides are the constants of the kernel and of the Themes feature'. ( $wrongLimits === [] ? '' : ' - NOT: '. implode( ' | ', $wrongLimits ) ), $wrongLimits === [] );

// "optional to install": the kernel installs a theme without a picture
$none = [];
$bare = \Nino\Packages::check( $none, 'theme', [ 'theme.json' => '{ "key": "bare", "version": "1.0.0", "name": "Bare", "description": "Bare" }' ] );

check( 'the kernel takes a theme without a preview.webp, as the table of the guide says: the catalogue is what asks for one', $bare === null );

echo "\n";


// --- D. docs/ and the packages -------------------------------------------------------

echo "docs/ beside the packages\n";

docsCopy( $repo. '/docs', $tree. '/docs' );
file_put_contents( $tree. '/README.md', (string) file_get_contents( $repo. '/README.md' ) );

[ $status, , $stderr ] = docsRun( $tree. '/bin/build.php', [ $root, $work. '/with-docs', '--base-url', 'https://catalogue.test/packages', '--key', $tree. '/rehearsal-key.pem' ], $tree );

$with		= docsFiles( $work. '/with-docs' );
$inside	= [];
$looked	= 0;

foreach( (array) ( json_decode( $with['catalogue.json'] ?? '', true )['packages'] ?? [] ) as $package ) {

	$bytes		= $with[$package['kind']. '-'. $package['key']. '-'. $package['version']. '.tar.gz'] ?? '';
	$limits		= \Nino\Packages::LIMITS[$package['kind']];
	$entries	= \Nino\Archive::read( $bytes, $package['directory'] ?? $package['key'], $limits['files'], $limits['bytes'], $limits['bytes'] );

	$looked += is_array( $entries ) === true ? 1 : 0;

	foreach( is_array( $entries ) === true ? array_keys( $entries ) : [ $package['key'] ] as $path )
		if( str_starts_with( $path, 'docs/' ) === true || str_ends_with( $path, 'themes.md' ) === true || str_ends_with( $path, 'themes.de.md' ) === true || $path === 'README.md' )
			$inside[] = $path;
}

check( 'a build of the tree with docs/ and a README.md in its root writes the archives of the tree without them - none holds a file of docs/ - and says nothing on stderr',
	$status === 0 && $stderr === '' && $inside === [] && $looked === 3 && array_keys( $with ) === array_keys( $built ) && $with['theme-sandstein-1.0.0.tar.gz'] === $built['theme-sandstein-1.0.0.tar.gz'] );

echo "\n";

$none = [];
ninoDone( $none );

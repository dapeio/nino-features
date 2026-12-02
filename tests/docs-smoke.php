<?php
declare(strict_types=1);

/**
 *	Nino features
 *	docs-smoke.php	The documents of this repository that a person reads - README.md, README.de.md and every document below docs/ - held to what a reader
 *									depends on, by what they do and not by what they say: every relative link and every anchor of them lands on a file and a heading (an
 *									address on the web is not this test's to answer for)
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

// A directory of this run's own for the documents of the detector - and, defined before the kernel loads, the features directory, so that nothing is written below this repository's own features/
$work = sys_get_temp_dir(). '/nino-docs-smoke-'. uniqid();
mkdir( $work. '/project-features', 0700, true );

// Registered at once and needing nothing of the kernel: a run that ends below, on an early exit, leaves no folder behind
register_shutdown_function( static function() use ( $work ): void {

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $work, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? @rmdir( $item->getPathname() ) : @unlink( $item->getPathname() );

	@rmdir( $work );
} );

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $work. '/project-features' );
require $root. '/tests/harness.php';

$repo = dirname( __DIR__ );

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

// --- A. Links and anchors ------------------------------------------------------

echo "README.md, README.de.md and docs/ - every relative link and anchor lands\n";

$documents = array_merge( [ $repo. '/README.md', $repo. '/README.de.md' ], glob( $repo. '/docs/*.md' ) ?: [] );

foreach( $documents as $document ) {

	[ $dead, $count ] = docsDeadLinks( $document );

	check( 'every relative link of '. substr( $document, strlen( $repo ) + 1 ). ' lands on a file and a heading'. ( $dead === [] ? '' : ' - not '. implode( ', ', $dead ) ), $count > 0 && $dead === [] );
}

// The detector itself: a link to a file that is not there, one to a heading that is not there, one inside a fenced block - which is code - and the ones that land
mkdir( $work. '/links' );
file_put_contents( $work. '/links/a.md', "# Top\n\n[gone](missing.md) [none](#nowhere) [far](b.md#real) [near](#top) [web](https://example.org/x#y)\n\n```md\n[code](hidden.md)\n```\n" );
file_put_contents( $work. '/links/b.md', "# B\n\n## Real\n\n## Real\n" );

[ $dead, $count ] = docsDeadLinks( $work. '/links/a.md' );

check( 'a link to a missing file and one to a missing heading are found, a link in a fenced block is no link, a web address is not asked, and a heading that stands twice has a second anchor',
	$dead === [ 'missing.md', '#nowhere' ] && $count === 4 && docsAnchors( "## Real\n\n## Real\n" ) === [ 'real', 'real-1' ] );

echo "\n";

$none = [];
ninoDone( $none );

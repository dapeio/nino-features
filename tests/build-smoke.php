<?php
declare(strict_types=1);

/**
 *	Nino features
 *	build-smoke.php	Contract test for bin/build.php, the publishing tool, and for the catalogue of format 2 it builds. A tree of this run's own -
 *									two features (copies of Basis and of Collections) and an application - is built into a directory with a key of this run's own, and then what has to hold:
 *
 *										A. the index: the kernel reads every entry; kind and requires are what the files say, not what anybody wrote down; the archive
 *										   and the signature are the bytes the entry names; the kernel's reader gives back the files the archives were built from
 *										B. a second run gives the same bytes and writes nothing; what no entry names is removed; a catalogue of another format
 *										   is not built over
 *										C. what the build refuses, with the path of the file and before a file is written: a feature with a file the reader of the kernel
 *										   refuses, one that does not validate, one under a category the kernel does not name; an application that breaks a rule; the usage
 *										D. from the built directory to a project: Catalogue::install() of a feature through the stub of the client
 *										E. the files of a block of a theme: block.tpl, the templates of its variants by their names, the texts and the pictures, and a theme with such a block read as a package
 *
 *									Runs against the checkout beside this repository (../nino) or the one NINO_ROOT names, over its tests/harness.php.
 *
 *	Usage: php tests/build-smoke.php
 *	       NINO_ROOT=/path/to/nino php tests/build-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 2 ). '/nino';
$root = realpath( $root ) ?: $root;

if( is_file( $root. '/tests/harness.php' ) === false ) {
	fwrite( STDERR, 'No Nino checkout with tests/harness.php at '. $root. ' - clone https://github.com/dapeio/nino beside this repository or set NINO_ROOT'. "\n" );
	exit( 2 );
}

// A directory of this run's own for everything: keys, trees, output directories - and, defined before the kernel loads, the features directory an
// installation through \Nino\Catalogue lands in, so nothing ever writes into this repository's own features/
$work = sys_get_temp_dir(). '/nino-build-smoke-'. uniqid();
mkdir( $work. '/project-features', 0700, true );

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $work. '/project-features' );
require $root. '/tests/harness.php';

if( class_exists( '\Nino\Packages' ) === false || class_exists( '\Nino\Archive' ) === false || \Nino\Catalogue::FORMAT !== 2 ) {
	fwrite( STDERR, 'The Nino checkout at '. $root. ' ('. \Nino\VERSION. ') has no packages and no catalogue of format 2 - bin/build.php needs the Nino that reads them'. "\n" );
	exit( 2 );
}

register_shutdown_function( static fn() => \Nino\Filesystem::removeDir( $work ) );

$repo			= dirname( __DIR__ );
$baseUrl	= 'https://catalogue.test/packages';


// --- Helpers -----------------------------------------------------------------

/**
 *	Run a script with this php - stdout and stderr apart, the exit status first
 */
function runScript( string $script, array $args ): array {

	global $work;

	$command = escapeshellarg( PHP_BINARY ). ' '. escapeshellarg( $script );
	foreach( $args as $arg )
		$command .= ' '. escapeshellarg( (string) $arg );

	$errors		= $work. '/stderr-'. bin2hex( random_bytes( 4 ) );
	$process	= proc_open( $command, [ 1 => [ 'pipe', 'w' ], 2 => [ 'file', $errors, 'w' ] ], $pipes );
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
function copyTree( string $from, string $to, array $skip = [] ): void {

	mkdir( $to, 0755, true );

	foreach( scandir( $from ) ?: [] as $entry ) {

		if( $entry === '.' || $entry === '..' || in_array( $entry, $skip, true ) === true )
			continue;

		if( is_dir( $from. '/'. $entry ) === true )
			copyTree( $from. '/'. $entry, $to. '/'. $entry );
		else
			copy( $from. '/'. $entry, $to. '/'. $entry );
	}
}

/**
 *	The files below a folder: path below it => bytes
 */
function filesOf( string $dir ): array {

	$found = [];

	if( is_dir( $dir ) === false )
		return $found;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) ) as $file )
		$found[ substr( (string) $file->getPathname(), strlen( $dir ) + 1 ) ] = (string) file_get_contents( (string) $file->getPathname() );

	ksort( $found, SORT_STRING );

	return $found;
}

/**
 *	The sha256 of every file of a directory, by name
 */
function digestsOf( string $dir ): array {

	return array_map( static fn( string $bytes ): string => hash( 'sha256', $bytes ), filesOf( $dir ) );
}

/**
 *	The tree bin/build.php reads, below a directory: the tool beside it, two features and an application. The tool locates features/ beside its own bin/,
 *	so the copy is what it reads
 */
function makeTree( string $dest ): void {

	global $repo;

	copyTree( $repo. '/bin', $dest. '/bin', [ 'check.sh', 'release.php' ] );
	copyTree( $repo. '/features/Basis', $dest. '/features/Basis', [ 'tests' ] );
	copyTree( $repo. '/features/Collections', $dest. '/features/Collections', [ 'tests' ] );
	// What a feature tells the tests of the catalogue lies in its tests/, which no archive carries: this one is there to be left out
	mkdir( $dest. '/features/Collections/tests' );
	copy( $repo. '/features/Hello/tests/catalogue.php', $dest. '/features/Collections/tests/catalogue.php' );

	mkdir( $dest. '/applications', 0755, true );
	file_put_contents( $dest. '/applications/website.php', "<?php\nreturn [ 'key' => 'website', 'name' => [ 'de_DE' => 'Webseite', 'en_US' => 'Website' ], 'description' => [ 'de_DE' => 'Eine Seite', 'en_US' => 'A site' ],\n\t'features' => [ ". "'basis', ". "'collections' ], 'next' => '/_admin/#dashboard', 'start' => null, 'menu' => null ];\n" );
}

/**
 *	Build a tree into a directory, signed
 */
function buildTree( string $tree, string $out ): array {

	global $root, $baseUrl, $work;

	return runScript( $tree. '/bin/build.php', [ $root, $out, '--base-url', $baseUrl, '--key', $work. '/catalogue-key.pem' ] );
}

/**
 *	One entry of the document as the build wrote it, by its kind and key
 */
function entryOf( array $document, string $kind, string $key ): array {

	foreach( $document['packages'] ?? [] as $entry )
		if( $entry['kind'] === $kind && $entry['key'] === $key )
			return $entry;

	return [];
}


// --- This run's key and tree -------------------------------------------------

$keypair = openssl_pkey_new( [ 'private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1' ] );
openssl_pkey_export( $keypair, $privatePem );
$publicPem = openssl_pkey_get_details( $keypair )['key'];

file_put_contents( $work. '/catalogue-key.pem', $privatePem );
chmod( $work. '/catalogue-key.pem', 0600 );

$tree	= $work. '/tree';
$out	= $work. '/out';
makeTree( $tree );

echo "Checkout: $root (Nino ". \Nino\VERSION. ")\nWork:     $work\n\n";


// --- A. The index --------------------------------------------------------------

echo "bin/build.php - two features into a catalogue of format 2\n";

[ $status, $stdout, $stderr ] = buildTree( $tree, $out );

$expected = [ 'catalogue.json', 'catalogue.json.sig', 'feature-basis-'. ( include $repo. '/features/Basis/feature.php' )['version']. '.tar.gz', 'feature-collections-'. ( include $repo. '/features/Collections/feature.php' )['version']. '.tar.gz' ];

check( 'the build of the tree succeeds, says nothing on stderr, and writes one archive per package, the index and its signature', $status === 0 && $stderr === '' && array_keys( filesOf( $out ) ) === $expected );

$json			= (string) @file_get_contents( $out. '/catalogue.json' );
$document	= (array) json_decode( $json, true );
$parsed		= \Nino\Catalogue::parse( $json );
$parsed		= is_array( $parsed ) === true ? $parsed : [ 'packages' => [], 'unreadable' => [ $parsed ], 'applications' => [] ];
$feature	= entryOf( $document, 'feature', 'collections' );

check( 'the kernel reads the index whole - every entry, none left out, in the order of their keys - and the signature holds over its bytes',
	$parsed['unreadable'] === [] && array_map( static fn( array $entry ): string => $entry['kind']. ':'. $entry['key'], $parsed['packages'] ) === [ 'feature:basis', 'feature:collections' ]
	&& array_column( $parsed['applications'], 'key' ) === [ 'website' ] && \Nino\Catalogue::verify( $json, (string) file_get_contents( $out. '/catalogue.json.sig' ), $publicPem ) === true );

check( 'a feature requires what its manifest says and has no picture, no parts and no blocks',
	$feature['requires'] === [ 'nino' => '^2.0', 'php' => [], 'features' => [ 'basis' ] ] && $feature['directory'] === 'Collections' && isset( $feature['preview'] ) === false && isset( $feature['parts'] ) === false && isset( $feature['blocks'] ) === false );

// the bytes each entry names, and what the reader of the kernel makes of the archive
$wrong = [];

foreach( [ [ entryOf( $document, 'feature', 'basis' ), 'features/Basis' ], [ $feature, 'features/Collections' ] ] as [ $entry, $folder ] ) {

	$name		= $entry['kind']. '-'. $entry['key']. '-'. $entry['version'];
	$bytes	= (string) @file_get_contents( $out. '/'. $name. '.tar.gz' );
	$files	= \Nino\Archive::read( $bytes, $entry['directory'], \Nino\Packages::LIMITS['feature']['files'], \Nino\Packages::LIMITS['feature']['bytes'], \Nino\Packages::LIMITS['feature']['bytes'] );
	$from		= array_filter( filesOf( $tree. '/'. $folder ), static fn( string $path ): bool => explode( '/', $path )[0] !== 'tests', ARRAY_FILTER_USE_KEY );

	if( $entry['archive'] !== $baseUrl. '/'. $name. '.tar.gz' || $entry['sha256'] !== hash( 'sha256', $bytes ) || $entry['size'] !== strlen( $bytes ) || is_array( $files ) === false || $files !== $from )
		$wrong[] = $name;
}

check( 'the archive and the digest an entry names are the bytes in the directory, and the reader of the kernel gives back the files of the folder each archive was built from, the tests of a feature not among them'. ( $wrong === [] ? '' : ' - NOT: '. implode( ', ', $wrong ) ),
	$wrong === [] );

echo "\n";


// --- B. A second run, what nothing names, another format -----------------------

echo "bin/build.php - a second run, and what lies in the directory\n";

$before		= digestsOf( $out );
$modified	= array_map( 'filemtime', glob( $out. '/*' ) ?: [] );

file_put_contents( $out. '/theme-gone-1.0.0.tar.gz', 'x' );
file_put_contents( $out. '/theme-gone-1.0.0.webp', 'x' );

[ $status, $stdout, $stderr ] = buildTree( $tree, $out );

check( 'a second run builds every archive again to the same bytes and writes nothing - the index and its signature stay as they were, none of them is said to be built, wrote or signed',
	$status === 0 && $stderr === '' && digestsOf( $out ) === $before && preg_match( '/^(built|wrote|signed) /m', $stdout ) === 0 && array_map( 'filemtime', glob( $out. '/*' ) ?: [] ) === $modified );
check( 'an archive and a picture that no entry names are removed: the directory holds what the catalogue lists', array_keys( filesOf( $out ) ) === $expected );

$other = $work. '/other';
mkdir( $other );
file_put_contents( $other. '/catalogue.json', json_encode( [ 'format' => 1, 'generated' => '2026-01-01T00:00:00Z', 'packages' => [] ] ) );
[ $status, , $stderr ] = buildTree( $tree, $other );
check( 'a catalogue of another format in the directory is not built over, and nothing is written beside it', $status === 1 && str_contains( $stderr, 'is not a format 2 catalogue' ) === true && array_keys( filesOf( $other ) ) === [ 'catalogue.json' ] );

echo "\n";


// --- C. What the build refuses -------------------------------------------------

echo "bin/build.php - what stops the build, with the path of the file\n";

/**
 *	A copy of the tree with one change made to it, built into a directory of its own
 *
 *	@param		callable	$change				( string $tree ): void
 *
 *	@return 	array											[ status, stderr, what was written ]
 */
$refusal = static function( callable $change ) use ( $tree, $work ): array {

	static $count = 0;

	$copy	= $work. '/case-'. ++$count;
	$into	= $copy. '-out';

	copyTree( $tree, $copy );
	$change( $copy );

	[ $status, , $stderr ] = buildTree( $copy, $into );

	\Nino\Filesystem::removeDir( $copy );

	return [ $status, $stderr, filesOf( $into ) ];
};

$cases = [
	[ 'an application that names a feature nobody has'	, 'website'																, static function( string $tree ): void { file_put_contents( $tree. '/applications/website.php', str_replace( "'collections'", "'nobody'", (string) file_get_contents( $tree. '/applications/website.php' ) ) ); } ],
	[ 'an application that lists a feature before the feature it requires'	, 'applications/website.php'		, static function( string $tree ): void { file_put_contents( $tree. '/applications/website.php', str_replace( "'basis', 'collections'", "'collections', 'basis'", (string) file_get_contents( $tree. '/applications/website.php' ) ) ); } ],
	[ 'a feature with a file the reader of the kernel refuses'	, 'features/Collections/.hidden.php'				, static function( string $tree ): void { file_put_contents( $tree. '/features/Collections/.hidden.php', '<?php' ); } ],
	[ 'a feature that does not validate'			, 'features/Broken'														, static function( string $tree ): void { mkdir( $tree. '/features/Broken' ); file_put_contents( $tree. '/features/Broken/feature.php', "<?php\nreturn 'not a manifest';\n" ); file_put_contents( $tree. '/features/Broken/Broken.php', "<?php\nnamespace Nino\\Modules { class Broken {} }\n" ); } ],
];

$notRefused = [];

foreach( $cases as [ $name, $path, $change ] ) {

	[ $status, $stderr, $written ] = $refusal( $change );

	if( $status !== 1 || str_contains( $stderr, $path ) === false || $written !== [] )
		$notRefused[] = $name. ' ('. $status. ( str_contains( $stderr, $path ) === true ? '' : ', no path' ). ( $written === [] ? '' : ', wrote '. implode( ' ', array_keys( $written ) ) ). ')';
}

// The categories are the kernel's own list, never a list of this repository: a feature is built under a category the kernel names - the last of them, and business where it has it -
// and refused under one it does not, with a sentence that lists the kernel's
$under = static fn( string $category ): callable => static function( string $tree ) use ( $category ): void {

	$file = $tree. '/features/Collections/feature.php';

	file_put_contents( $file, (string) preg_replace( "/'category'(\\s*)=>(\\s*)'[a-z-]+'/", "'category'\$1=>\$2'". $category. "'", (string) file_get_contents( $file ), 1 ) );
};
$named = \Nino\Features::CATEGORIES;
$known = [];

foreach( [ end( $named ), 'business', 'not-a-category' ] as $category ) {

	[ $status, $stderr, $written ] = $refusal( $under( $category ) );
	$expected = in_array( $category, $named, true ) === true;

	$known[] = $expected === true ? ( $status === 0 && $written !== [] ) : ( $status === 1 && str_contains( $stderr, 'features/Collections' ) === true && str_contains( $stderr, implode( ', ', $named ) ) === true && $written === [] );
}

check( 'a feature is filed under the categories the kernel names - whichever the kernel has, business among them or not - and under no other, and the refusal lists the kernel\'s'. ( $known === [ true, true, true ] ? '' : ' - '. json_encode( $known ) ), $known === [ true, true, true ] );

check( 'each of '. count( $cases ). ' cases stops the build with exit 1 and a sentence that names the file - '. implode( '; ', array_column( $cases, 0 ) ). ' - and no file is written, not an archive and not the index'. ( $notRefused === [] ? '' : ' - NOT: '. implode( ', ', $notRefused ) ), $notRefused === [] );

[ $status, , $stderr ] = runScript( $tree. '/bin/build.php', [] );
$usage = $status === 2 && str_contains( $stderr, 'Usage: php bin/build.php' ) === true;
[ $status, , $stderr ] = runScript( $tree. '/bin/build.php', [ $work. '/nowhere', $work. '/usage-out' ] );
$usage = $usage && $status === 2 && str_contains( $stderr, 'No Nino checkout' ) === true;
[ $status, , $stderr ] = runScript( $tree. '/bin/build.php', [ $root, $work. '/usage-out', '--base-url', 'http://catalogue.test/packages' ] );
$usage = $usage && $status === 2 && str_contains( $stderr, 'https' ) === true;

$bare = $work. '/bare';
mkdir( $bare. '/_nino', 0755, true );
file_put_contents( $bare. '/_nino/Nino.php', "<?php\nnamespace Nino { const VERSION = '1.1.0'; final class Features {} }\n" );
[ $status, , $stderr ] = runScript( $tree. '/bin/build.php', [ $bare, $work. '/usage-out' ] );
[ $previewStatus, , $previewError ] = runScript( $tree. '/bin/catalogue.php', [ $bare ] );

check( 'what is not a build is a usage error, exit 2, before anything is created: no arguments, no Nino checkout, a base url that is not https, and a checkout that predates the packages - for the build and for the preview',
	$usage === true && $status === 2 && $previewStatus === 2 && str_contains( $stderr, 'catalogue format 2' ) === true && str_contains( $previewError, 'catalogue format 2' ) === true && is_dir( $work. '/usage-out' ) === false );

[ $status, $stdout, $stderr ] = runScript( $tree. '/bin/catalogue.php', [ $root ] );
$preview = (array) json_decode( $stdout, true );

check( 'the preview lists what the build would: the same entries without archive, digest and picture, the applications above them',
	$status === 0 && $stderr === '' && array_map( static fn( array $entry ): array => array_diff_key( $entry, [ 'archive' => 1, 'sha256' => 1, 'size' => 1, 'released' => 1, 'preview' => 1 ] ), $document['packages'] ) === $preview['packages'] && $preview['applications'] === $document['applications'] );

echo "\n";

// --- D. From the built directory to a project -------------------------------------

echo "\\Nino\\Catalogue - the built feature installed through the client's stub\n";

$appData = ninoSandbox( 'build' );
$appData['/nino/modules']					= [ '\\Nino\\Modules\\Basis' ];

// Basis, the folder below the features/ of the project, is there before the feature that requires it
copyTree( $repo. '/features/Basis', NINO_FEATURES_DIR. '/Basis', [ 'tests' ] );
$appData['/nino/catalogue/url']		= $baseUrl. '/catalogue.json';
$appData['/nino/catalogue/key']		= $publicPem;

\Nino\Features::registerComponents( $appData );

$served = [];

$appData['./nino/fetch/stub'] = static function( string $url, array $options ) use ( $baseUrl, $out, &$served ): array {

	$served[] = $url;
	$file = $out. '/'. substr( $url, strlen( $baseUrl ) + 1 );

	if( str_starts_with( $url, $baseUrl. '/' ) === false || is_file( $file ) === false )
		return [ 'ok' => false, 'status' => 404, 'error' => 'http 404' ];

	return [ 'ok' => true, 'status' => 200, 'body' => (string) file_get_contents( $file ) ];
};

$installed	= \Nino\Catalogue::install( $appData, 'feature', 'collections', ( include $repo. '/features/Collections/feature.php' )['version'] );
$placed			= array_map( static fn( array $one ): string => $one['kind']. ':'. $one['key']. '@'. $one['version'], (array) ( $appData['./nino/catalogue/placed'] ?? [] ) );

check( 'the feature installs through the stub of the client, with nothing else to bring: Basis is in the project already',
	$installed === true && $placed === [ 'feature:collections@'. ( include $repo. '/features/Collections/feature.php' )['version'] ] && is_file( NINO_FEATURES_DIR. '/Collections/feature.php' ) === true );

check( 'what lies in the project is the feature the build read: the files of the folder, without its tests',
	filesOf( NINO_FEATURES_DIR. '/Collections' ) === array_filter( filesOf( $tree. '/features/Collections' ), static fn( string $path ): bool => explode( '/', $path )[0] !== 'tests', ARRAY_FILTER_USE_KEY ) );

echo "\nE. The files of a block of a theme\n";

// A block of a theme is read with the templates of its variants: variants/<name>.tpl is a file of it - sorted by name apart from block.tpl - and what lies deeper or is no template is none
require_once dirname( __DIR__ ). '/bin/packages.php';

$sorted = packageBlocks( [
	'blocks/probe/block.json'							=> '{}',
	'blocks/probe/block.tpl'							=> '[section-wrap id="probe"]',
	'blocks/probe/variants/short.tpl'			=> '[section-wrap id="probe" height="60"]',
	'blocks/probe/variants/plain.tpl'			=> '[section-wrap id="probe" picture="off"]',
	'blocks/probe/variants/deeper/x.tpl'	=> 'x',
	'blocks/probe/variants/note.txt'			=> 'x',
	'blocks/probe/text/en_US.json'				=> '{}',
	'blocks/probe/images/one.svg'					=> '<svg/>',
	'blocks/other/block.tpl'							=> '[section-wrap id="other"]',
] );

check( 'a block of a theme is sorted into its parts with the templates of its variants by their names: block.tpl, variants/<name>.tpl, the texts and the pictures, and nothing that lies deeper in variants/ or is no template',
	array_keys( $sorted ) === [ 'other', 'probe' ] && ( $sorted['probe']['variants'] ?? [] ) === [ 'short' => '[section-wrap id="probe" height="60"]', 'plain' => '[section-wrap id="probe" picture="off"]' ] && ( $sorted['probe']['tpl'] ?? '' ) === '[section-wrap id="probe"]'
	&& array_keys( $sorted['probe']['texts'] ?? [] ) === [ 'en_US' ] && array_keys( $sorted['probe']['pictures'] ?? [] ) === [ 'one.svg' ] && isset( $sorted['other']['variants'] ) === false );

// A theme that carries a block with a variant is read with the template of the variant: valid where block.json names it, a problem line where it does not, and one where the template calls
// the components of a feature that the repository does not have
[ $repoFeatures ] = readFeatures( dirname( __DIR__ ). '/features' );
[ $register ] = packageRegister( $repoFeatures );

// A feature whose token of the page is refused is a problem of the build, as a refused component is: the line names the feature and the token
mkdir( NINO_FEATURES_DIR. '/Badpage', 0755, true );
file_put_contents( NINO_FEATURES_DIR. '/Badpage/feature.php', '<?php return '. var_export( [ 'key' => 'badpage', 'name' => 'Badpage', 'description' => 'A refused token of the page.', 'category' => 'system', 'version' => '1.0.0', 'nino' => '^2.0', 'page' => [ 'tone' => [ 'kind' => 'nothing', 'label' => 'Tone', 'value' => '1' ] ] ], true ). ';' );
file_put_contents( NINO_FEATURES_DIR. '/Badpage/Badpage.php', "<?php\nnamespace Nino\\Modules {\n\tclass Badpage {\n\t}\n}\n" );
[ $badFeatures ] = readFeatures( NINO_FEATURES_DIR );
[ , $badRegister ] = packageRegister( array_intersect_key( $badFeatures, [ 'badpage' => 1 ] ) );
check( 'a feature with a refused token of the page is a problem of the register of the build, naming the feature and the token', count( $badRegister ) === 1 && str_contains( $badRegister[0], 'badpage' ) === true && str_contains( $badRegister[0], 'tone' ) === true );
$words = static fn( string $word ): array => [ 'de_DE' => $word, 'en_US' => $word ];
$image = imagecreatetruecolor( 8, 8 );
ob_start();
imagewebp( $image );
$webp = (string) ob_get_clean();
$wrap = static fn( string $attributes, string $more ): string => "[section-wrap id=\"probe\"". $attributes. "]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title ~title]\n". $more. "\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]";
$theme = static fn( array $json, string $variant ): array => [
	'theme.json'							=> json_encode( [ 'key' => 'probe', 'version' => '1.0.0', 'name' => $words( 'Probe' ), 'description' => $words( 'Probe' ), 'brand' => [] ] ),
	'parts/page/part.json'		=> json_encode( [ 'contract' => 'kernel@^2.0', 'tokens' => [ 'radius' => '150%' ] ] ),
	'preview.webp'						=> $webp,
	'blocks/probe/block.json'	=> json_encode( [ 'name' => $words( 'Probe' ), 'description' => $words( 'Probe' ), 'category' => 'content', 'rank' => 5, 'images' => [], 'label' => $words( 'Form' ) ] + $json ),
	'blocks/probe/block.tpl'	=> $wrap( '', '' ),
	'blocks/probe/variants/short.tpl' => $variant,
	'blocks/probe/text/de_DE.json'		=> '{"title":"T"}',
	'blocks/probe/text/en_US.json'		=> '{"title":"T"}',
];
$named = [ 'variants' => [ 'short' => [ 'label' => $words( 'Short' ) ] ] ];
$aboutBlock = static fn( array $problems ): array => array_values( array_filter( $problems, static fn( string $line ): bool => str_contains( $line, 'blocks/probe' ) === true ) );
[ , $valid ] = packageEntry( $register, 'theme', 'probe', $theme( $named, $wrap( ' height="60"', '' ) ), $repoFeatures );
[ , $unnamed ] = packageEntry( $register, 'theme', 'probe', $theme( [], $wrap( ' height="60"', '' ) ), $repoFeatures );

// Which features are off is the kernel's to see from the folder of the features it has: the case where a feature lacks is read in a process of its own, over the folder of this repository's features
file_put_contents( $work. '/lacking.ser', serialize( $theme( $named, $wrap( '', "\t\t\t[copy text=\"x\"]\n" ) ) ) );
file_put_contents( $work. '/lacking.php', "<?php\ndefine( 'NINO_FEATURES_DIR', ". var_export( dirname( __DIR__ ). '/features', true ). " );\nrequire ". var_export( $root. '/tests/harness.php', true ). ";\nrequire ". var_export( dirname( __DIR__ ). '/bin/packages.php', true ). ";\n"
	. "[ \$all ] = readFeatures( NINO_FEATURES_DIR );\n\$less = array_diff_key( \$all, [ 'copy' => 1 ] );\n[ \$register ] = packageRegister( \$less );\n"
	. "[ , \$problems ] = packageEntry( \$register, 'theme', 'probe', unserialize( (string) file_get_contents( ". var_export( $work. '/lacking.ser', true ). " ), [ 'allowed_classes' => false ] ), \$less );\necho json_encode( \$problems );\n" );
$lacking = (array) json_decode( (string) shell_exec( 'env -u TMPDIR '. escapeshellarg( PHP_BINARY ). ' '. escapeshellarg( $work. '/lacking.php' ). ' 2>/dev/null' ), true );

check( 'a theme with a block that has a variant is read with the template of the variant: nothing against the block where block.json names it, a problem line for a template that block.json does not name, and one for a variant that calls the components of a feature the repository does not have',
	$aboutBlock( $valid ) === [] && count( $aboutBlock( $unnamed ) ) === 1 && str_contains( $aboutBlock( $unnamed )[0], 'variants/short.tpl is the template of no variant' ) === true
	&& count( $aboutBlock( $lacking ) ) === 1 && str_contains( $aboutBlock( $lacking )[0], 'blocks/probe/variants/short.tpl: calls components of the features copy, which this repository does not have' ) === true );

// Which fonts a theme names are fonts of a repository is the feature Design's to say: a stack of the system is none, and without the feature the repository cannot tell.
// The process of its own has the features of this repository, among them the feature Theme that a theme requires, so that the entry is built and its fonts can be read
$branded = $theme( $named, $wrap( ' height="60"', '' ) );
$branded['theme.json'] = json_encode( [ 'key' => 'probe', 'version' => '1.0.0', 'name' => $words( 'Probe' ), 'description' => $words( 'Probe' ), 'brand' => [ 'font-title' => 'system-serif', 'font-text' => 'Inter', 'font-button' => 'system-mono', 'font-mono' => 'Zeta' ] ] );
file_put_contents( $work. '/branded.ser', serialize( $branded ) );
file_put_contents( $work. '/branded.php', "<?php\ndefine( 'NINO_FEATURES_DIR', ". var_export( dirname( __DIR__ ). '/features', true ). " );\nrequire ". var_export( $root. '/tests/harness.php', true ). ";\nrequire ". var_export( dirname( __DIR__ ). '/bin/packages.php', true ). ";\n"
	. "[ \$all ] = readFeatures( NINO_FEATURES_DIR );\n[ \$register ] = packageRegister( \$all );\n"
	. "[ \$entry, \$problems ] = packageEntry( \$register, 'theme', 'probe', unserialize( (string) file_get_contents( ". var_export( $work. '/branded.ser', true ). " ), [ 'allowed_classes' => false ] ), \$all );\necho json_encode( [ \$entry['requires']['fonts'] ?? null, \$problems ] );\n" );
$withDesign = (array) json_decode( (string) shell_exec( 'env -u TMPDIR '. escapeshellarg( PHP_BINARY ). ' '. escapeshellarg( $work. '/branded.php' ). ' 2>/dev/null' ), true );
[ , $withoutDesign ] = packageEntry( $register, 'theme', 'probe', $branded, $repoFeatures );

check( 'a theme that names a font of the system and fonts of a repository, the mono font among them, requires only the others where the feature Design is there, and is a problem line where it is not',
	( $withDesign[0] ?? null ) === [ 'Inter', 'Zeta' ] && ( $withDesign[1] ?? null ) === []
	&& count( array_filter( $withoutDesign, static fn( string $line ): bool => str_contains( $line, 'names the font "system-serif" and this repository has no feature Design' ) ) ) === 1 );

echo "\n";

ninoDone( $appData );

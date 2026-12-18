<?php
declare(strict_types=1);
/**
 *	Nino features
 *	release-smoke.php		bin/release.php end to end: a keypair per run and --quick,
 *											three runs from a copy of the repository that stands where
 *											a server keeps it - repos/nino-features beside repos/nino,
 *											keys/ and public/ beside repos/ -, so a run is given no
 *											place and nothing of the environment. The first builds
 *											every feature into public/features and a catalogue that
 *											verifies and parses, the second changes no byte, the third
 *											after a version bump of Hello replaces its archive and
 *											leaves every other one as it was; a file the directory
 *											holds that the build does not write stays. The copy carries
 *											applications/ too, and the catalogue lists them. Before
 *											them: what a run without a key, without public/ or with an
 *											option it does not have is told, and a run with every place
 *											named.
 *
 *	Usage: NINO_ROOT=/path/to/nino php tests/release-smoke.php    (harness only)
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__ ). '/nino';
if( is_file( $root. '/tests/harness.php' ) === false ) {
	fwrite( STDERR, 'No Nino checkout with tests/harness.php at '. $root. " - clone https://github.com/dapeio/nino beside this repository or set NINO_ROOT\n" );
	exit( 2 );
}

$work = sys_get_temp_dir(). '/nino-release-smoke-'. uniqid();
mkdir( $work. '/features', 0700, true );

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $work. '/features' );
require $root. '/tests/harness.php';

register_shutdown_function( static fn() => \Nino\Filesystem::removeDir( $work ) );

$repo = dirname( __DIR__ );
$home = $work. '/home';
$copy = $home. '/repos/nino-features';

// The script builds where the server keeps its served directory, two folders
// above the repository, so it runs from a copy that stands in a home of its own
// A relative NINO_ROOT (the CI passes NINO_ROOT=nino) would point nowhere
// from inside the home, so the link takes the resolved path
$kernel = realpath( $root );
if( $kernel === false ) {
	fwrite( STDERR, 'The Nino checkout at '. $root. " does not resolve to a path\n" );
	exit( 2 );
}
mkdir( $copy, 0700, true );
symlink( $kernel, $home. '/repos/nino' );
foreach( [ 'bin', 'features', 'applications' ] as $directory )
	shell_exec( 'cp -R '. escapeshellarg( $repo. '/'. $directory ). ' '. escapeshellarg( $copy. '/' ) );

/**
 *	Run the copy's script with nothing of the environment but the path; [ status, stdout, stderr ]
 */
function runRelease( string $copy, array $args ): array {

	$descriptors = [ 0 => [ 'file', '/dev/null', 'r' ], 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ];
	$process = proc_open( array_merge( [ PHP_BINARY, $copy. '/bin/release.php' ], $args ), $descriptors, $pipes, null, [ 'PATH' => (string) getenv( 'PATH' ), 'HOME' => (string) getenv( 'HOME' ) ] );
	$stdout = (string) stream_get_contents( $pipes[1] );
	$stderr = (string) stream_get_contents( $pipes[2] );
	fclose( $pipes[1] );
	fclose( $pipes[2] );

	return [ proc_close( $process ), $stdout, $stderr ];
}

/**
 *	@return 	array										relative path => sha256, every file below a directory
 */
function listing( string $directory ): array {

	$files = [];
	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $directory, \FilesystemIterator::SKIP_DOTS ) ) as $file )
		$files[ substr( (string) $file->getPathname(), strlen( $directory ) + 1 ) ] = hash_file( 'sha256', (string) $file->getPathname() );
	ksort( $files );

	return $files;
}

$keypair = openssl_pkey_new( [ 'private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1' ] );
openssl_pkey_export( $keypair, $privateKey );
$publicKey = openssl_pkey_get_details( $keypair )['key'];

// public/features of the home is the served directory
$target = $home. '/public/features';

$directories = array_filter( scandir( $repo. '/features' ) ?: [], static fn( string $entry ): bool => $entry[0] !== '.' && is_dir( $repo. '/features/'. $entry ) === true );

echo "bin/release.php - what a run needs\n";

[ $status, $stdout, $stderr ] = runRelease( $copy, [ '--quick' ] );
check( 'without a key it ends with 2 and names the place of the key', $status === 2 && str_contains( $stderr, $home. '/keys/catalogue-key.pem' ) === true && is_dir( $home. '/public' ) === false );

mkdir( $home. '/keys', 0700 );
file_put_contents( $home. '/keys/catalogue-key.pem', $privateKey );

[ $status, $stdout, $stderr ] = runRelease( $copy, [ '--quick' ] );
check( 'without public/ it ends with 2, names the directory and makes none', $status === 2 && str_contains( $stderr, $home. '/public' ) === true && is_dir( $home. '/public' ) === false );

mkdir( $home. '/public' );

[ $status, $stdout, $stderr ] = runRelease( $copy, [ '--quick', '--dry-run' ] );
check( 'an option it does not have is refused', $status === 2 && is_dir( $target ) === false );

[ $status, $stdout, $stderr ] = runRelease( $copy, [ '--quick', '--nino', $work. '/no-nino' ] );
check( 'a checkout that is none is refused', $status === 2 && str_contains( $stderr, $work. '/no-nino' ) === true && is_dir( $target ) === false );

mkdir( $work. '/elsewhere' );
file_put_contents( $work. '/other-key.pem', $privateKey );
[ $status, $stdout, $stderr ] = runRelease( $copy, [ '--quick', '--nino='. $root, '--out', $work. '/elsewhere', '--key', $work. '/other-key.pem', '--base-url', 'https://catalogue.test/own' ] );
$json = (string) @file_get_contents( $work. '/elsewhere/catalogue.json' );
check( 'with every place named it builds there, for the address it was given', $status === 0 && is_dir( $target ) === false && str_contains( $json, '"https://catalogue.test/own/feature-hello-' ) === true && \Nino\Catalogue::verify( $json, (string) @file_get_contents( $work. '/elsewhere/catalogue.json.sig' ), $publicKey ) === true );

echo "\nbin/release.php - the first release\n";

[ $status, $stdout, $stderr ] = runRelease( $copy, [ '--quick' ] );
check( 'the release succeeds', $status === 0 && str_contains( $stdout, 'release: building into '. $target ) === true );

$archives	= glob( $target. '/*.tar.gz' ) ?: [];
$json			= (string) @file_get_contents( $target. '/catalogue.json' );
$parsed		= \Nino\Catalogue::parse( $json );
check( 'public/features holds one archive per feature directory', count( $archives ) === count( $directories ) );
check( 'the catalogue verifies with the public key', \Nino\Catalogue::verify( $json, (string) @file_get_contents( $target. '/catalogue.json.sig' ), $publicKey ) === true );
$listed	= array_column( json_decode( $json, true )['applications'] ?? [], 'key' );
$written	= array_map( static fn( string $file ): string => basename( $file, '.php' ), glob( $repo. '/applications/*.php' ) ?: [] );
sort( $listed );
sort( $written );
check( 'it lists the applications of the repository', $listed === $written && $listed !== [] );
check( 'every archive is named below the address the catalogue is served from', is_array( $parsed ) === true && array_filter( $parsed['packages'], static fn( array $entry ): bool => str_starts_with( $entry['archive'], 'https://features.getnino.de/' ) === false ) === [] );
check( 'the kernel parses it, one entry per feature', is_array( $parsed ) === true && count( $parsed['packages'] ) === count( $directories ) );
check( 'and every entry names an archive that is there, with its digest', is_array( $parsed ) === true && array_filter( $parsed['packages'], fn( array $entry ): bool => is_file( $target. '/'. basename( $entry['archive'] ) ) === false || hash_file( 'sha256', $target. '/'. basename( $entry['archive'] ) ) !== $entry['sha256'] ) === [] );

$first = listing( $target );

echo "\nbin/release.php - a second release, nothing changed\n";

[ $status ] = runRelease( $copy, [ '--quick' ] );
check( 'the release succeeds', $status === 0 );
check( 'not a byte of the directory changed, no file added or removed', listing( $target ) === $first );

file_put_contents( $target. '/left-over.txt', 'not the build\'s' );
[ $status ] = runRelease( $copy, [ '--quick' ] );
check( 'a file the directory holds that the build does not write stays', $status === 0 && is_file( $target. '/left-over.txt' ) === true );
unlink( $target. '/left-over.txt' );

echo "\nbin/release.php - after a version bump of Hello\n";

$manifest = $copy. '/features/Hello/feature.php';
$source = (string) file_get_contents( $manifest );
preg_match( "/'version'\t+=> '(\d+\.\d+\.)(\d+)'/", $source, $version );
$old = $version[1]. $version[2];
$new = $version[1]. ( (int) $version[2] + 1 );
file_put_contents( $manifest, str_replace( "'". $old. "'", "'". $new. "'", $source ) );

[ $status ] = runRelease( $copy, [ '--quick' ] );
$second = listing( $target );
check( 'the release succeeds', $status === 0 );
check( 'feature-hello-'. $old. ' is replaced by feature-hello-'. $new, isset( $first['feature-hello-'. $old. '.tar.gz'] ) === true && isset( $second['feature-hello-'. $old. '.tar.gz'] ) === false && isset( $second['feature-hello-'. $new. '.tar.gz'] ) === true );
check( 'every other archive is byte for byte what it was', array_diff_key( array_filter( $second, static fn( string $file ): bool => str_ends_with( $file, '.tar.gz' ) === true, ARRAY_FILTER_USE_KEY ), [ 'feature-hello-'. $new. '.tar.gz' => 1 ] ) === array_diff_key( array_filter( $first, static fn( string $file ): bool => str_ends_with( $file, '.tar.gz' ) === true, ARRAY_FILTER_USE_KEY ), [ 'feature-hello-'. $old. '.tar.gz' => 1 ] ) );

$json = (string) @file_get_contents( $target. '/catalogue.json' );
check( 'the catalogue names the new version and still verifies', str_contains( $json, 'feature-hello-'. $new. '.tar.gz' ) === true && str_contains( $json, 'feature-hello-'. $old. '.tar.gz' ) === false && \Nino\Catalogue::verify( $json, (string) @file_get_contents( $target. '/catalogue.json.sig' ), $publicKey ) === true );

echo "\n";

$appData = [];
ninoDone( $appData );

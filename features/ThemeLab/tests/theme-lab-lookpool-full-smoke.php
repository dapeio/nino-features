<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-lookpool-full-smoke.php		Contract test for the file of the pool when both folders of the look pool are full: the delivered folder holds the most entries the pool lists and the own folder
 *																			the most it lists, each within the files of a theme and together above them - through the real action of the panel, in a copy of the feature
 *
 *																			A. the file is made, and the kernel reads back with the limits of the writer the files of both folders and of the blocks
 *																			B. a folder with one entry more than the pool lists is no file, the delivered one and the own one
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-lookpool-full-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-lookpool-full-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

/** Copy a folder with everything in it */
function fullCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( (array) scandir( $from ) as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $from. '/'. $name ) === true ? fullCopy( $from. '/'. $name, $to. '/'. $name ) : copy( $from. '/'. $name, $to. '/'. $name );
}

/** Remove a folder this test made */
function fullRemove( string $dir ): void {

	foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false ? fullRemove( $dir. '/'. $name ) : unlink( $dir. '/'. $name );

	@rmdir( $dir );
}

/** The files of a folder, path below it => bytes */
function fullFilesOf( string $base ): array {

	$files = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true )
			$files[substr( $file->getPathname(), strlen( $base ) + 1 )] = (string) file_get_contents( $file->getPathname() );

	ksort( $files );

	return $files;
}

/** An entry put in a folder: path below it => bytes */
function fullPut( string $dir, array $files ): void {

	foreach( $files as $path => $bytes ) {

		$file = $dir. '/'. $path;
		is_dir( dirname( $file ) ) === true || mkdir( dirname( $file ), 0777, true );
		file_put_contents( $file, $bytes );
	}
}

// The features directory of this run: the pool of blocks is the one the feature delivers, the pool of looks is the one the suite makes below. The suite never writes in the checkout
$features = sys_get_temp_dir(). '/nino-theme-lab-lookpool-full-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => fullRemove( $features ) );

foreach( [ 'Basis', 'Design', 'Theme', 'Builder', 'ThemeLab' ] as $name ) {
	fullCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );
	fullRemove( $features. '/'. $name. '/tests' );
}

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

use Nino\Modules\ThemeLab\LookPool;

/** The next request: the register is read anew and the modules start */
function fullRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Navigation' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** The file of the pool, as the panel asks for it */
function fullDownload( array &$appData ): array {

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'locale' => 'en_US' ], 'theme-lab/pool-download' );

	return [ $status, is_string( $body ) === true ? $body : json_decode( (string) json_encode( $body ), true ) ];
}

$appData = ninoSandbox( 'theme-lab-lookpool-full' );
$dir = ninoSandboxDir( $appData );

foreach( [ '/private', '/public', '/private/templates', '/private/text', '/private/assets' ] as $sub )
	is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0755, true );

\Nino\Filesystem::putFileContent( $appData, '/config.php', [
	'/nino/error/display'			=> true,
	'/nino/locales/native'		=> $appData['/nino/locales/native'],
	'/nino/locales/available'	=> $appData['/nino/locales/available'],
] );
$appData['/nino/auth/roles'] = \Nino\Modules\Users\Roles::defaults( $appData );

foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] as $key )
	if( \Nino\Features::activate( $appData, $key ) !== true )
		throw new \RuntimeException( 'cannot switch on '. $key );

fullRestart( $appData );
ninoUser( $appData, 'maker@example.com' );

$own = $dir. '/private/data/theme-lab/pool-looks';
$delivered = $features. '/ThemeLab/pool-looks';

// The entries the feature delivers that the lab on these features takes as entries: the folders of a full pool are made of them, in the form and the mix of the delivered entries
$real = [];

foreach( (array) scandir( $delivered ) as $key ) {

	if( $key === '.' || $key === '..' || is_dir( $delivered. '/'. $key ) === false )
		continue;

	$folder = fullFilesOf( $delivered. '/'. $key );
	$found = LookPool::analyse( $appData, $key, $folder );

	// An addition has the key mod-<component>-<word> and no other: it is not copied under the keys of a full folder, which are the ones of looks
	if( $found['reason'] === '' && $found['kind'] === 'look' )
		$real[$key] = $folder;
}

ksort( $real );
$real = array_values( $real );
fullRemove( $delivered );

$files = static function( array $folders ): int { return array_sum( array_map( 'count', $folders ) ); };
echo "A. Both folders full\n";
check( 'the delivered entries a full pool is made of are many and of the form of the delivered ones: one part.json and a css or none, 1 to 2 files each', count( $real ) >= 100 && min( array_map( 'count', $real ) ) >= 1 && max( array_map( 'count', $real ) ) <= 2 );

// The pool of the entries as the feature delivers them (1.74 files for an entry), and the pool of the entries that all have a css, which are the most files and folders the pools can have
$round = static function( string $what, array $real ) use ( &$appData, $own, $delivered, $features, $files ): void {

	$ratio = $files( $real ) / max( 1, count( $real ) );
	fullRemove( $delivered );
	fullRemove( $own );

	$made = [ 'delivered' => [], 'own' => [] ];

	for( $i = 0; $i < LookPool::DELIVERED_MOST; $i++ ) {
		$made['delivered']['d'. sprintf( '%03d', $i )] = $real[$i % count( $real )];
		fullPut( $delivered. '/d'. sprintf( '%03d', $i ), $real[$i % count( $real )] );
	}

	for( $i = 0; $i < LookPool::MOST; $i++ ) {
		$made['own']['o'. sprintf( '%03d', $i )] = $real[( 3 * $i + 1 ) % count( $real )];
		fullPut( $own. '/o'. sprintf( '%03d', $i ), $real[( 3 * $i + 1 ) % count( $real )] );
	}

	$limit = \Nino\Packages::LIMITS[\Nino\Packages::THEME]['files'];
	echo "  --  ". $what. ": ". count( $made['delivered'] ). " delivered entries of ". $files( $made['delivered'] ). " files and ". count( $made['own'] ). " own ones of ". $files( $made['own'] ). " files, ". round( $ratio, 2 ). " files for an entry\n";
	check( $what. ': each folder is within the files of a theme and both together are above them', $files( $made['delivered'] ) <= $limit && $files( $made['own'] ) <= $limit && $files( $made['delivered'] ) + $files( $made['own'] ) > $limit );

	$started = microtime( true );
	[ $status, $bytes ] = fullDownload( $appData );
	$seconds = round( microtime( true ) - $started, 1 );
	$back = is_string( $bytes ) === true ? \Nino\Archive::read( $bytes, 'ThemeLab', \Nino\Modules\ThemeLab\BlockPool::fileEntries(), \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS[\Nino\Packages::THEME]['bytes'] ) : null;
	check( $what. ': a pool with the most entries in both folders is a file: 200'. ( $status === 200 ? '' : ' - '. json_encode( $bytes ) ), $status === 200 && is_array( $back ) === true );

	$expected = [];

	foreach( $made['delivered'] + $made['own'] as $key => $folder )
		foreach( $folder as $path => $content )
			$expected['pool-looks/'. $key. '/'. $path] = $content;

	$looks = [];
	$blocks = [];

	foreach( is_array( $back ) === true ? $back : [] as $path => $content )
		str_starts_with( (string) $path, 'pool-looks/' ) === true ? $looks[$path] = $content : $blocks[$path] = $content;

	ksort( $expected );
	ksort( $looks );
	ksort( $blocks );
	$blockFiles = [];

	foreach( (array) scandir( $features. '/ThemeLab/pool' ) as $key )
		foreach( $key !== '.' && $key !== '..' && is_dir( $features. '/ThemeLab/pool/'. $key ) === true ? fullFilesOf( $features. '/ThemeLab/pool/'. $key ) : [] as $path => $content )
			$blockFiles['pool/'. $key. '/'. $path] = $content;

	check( $what. ': the kernel reads back with the entries of the writer every entry of both folders, byte for byte', $looks === $expected && count( $looks ) === $files( $made['delivered'] ) + $files( $made['own'] ) );
	ksort( $blockFiles );
	check( $what. ': the files of the blocks of the pool are with them: the file is the files of the folders pool/ and pool-looks/ and nothing else', count( $blockFiles ) > 0 && $blocks === $blockFiles );

	// What the archive has to hold: the files, the folders they stand in, and the folder of the feature
	$folders = [];

	foreach( array_keys( is_array( $back ) === true ? $back : [] ) as $path )
		for( $up = dirname( (string) $path ); $up !== '.'; $up = dirname( $up ) )
			$folders[$up] = true;

	$entries = count( (array) $back ) + count( $folders ) + 1;
	echo "  --  ". $what. ", the file: ". strlen( (string) $bytes ). " bytes, ". $entries. " entries of the archive of ". \Nino\Modules\ThemeLab\BlockPool::fileEntries(). ", made and read back in ". $seconds. " s\n";
};

$round( 'delivered mix', $real );
$round( 'css in every entry', array_values( array_filter( $real, static fn( array $folder ): bool => count( $folder ) === 2 ) ) );

echo "\nB. One entry more than the pool lists\n";

fullPut( $delivered. '/d'. LookPool::DELIVERED_MOST, $real[0] );
[ $status, $large ] = fullDownload( $appData );
check( 'a delivered folder of one entry more than the pool lists is no file: 409 theme-lab_pool_large', $status === 409 && ( $large['code'] ?? '' ) === 'theme-lab_pool_large' );
fullRemove( $delivered. '/d'. LookPool::DELIVERED_MOST );

fullPut( $own. '/o'. LookPool::MOST, $real[0] );
[ $status, $large ] = fullDownload( $appData );
check( 'an own folder of one entry more than the pool lists is no file: 409 theme-lab_pool_large', $status === 409 && ( $large['code'] ?? '' ) === 'theme-lab_pool_large' );
fullRemove( $own. '/o'. LookPool::MOST );

[ $status ] = fullDownload( $appData );
check( 'and both folders at the most they list are a file: 200', $status === 200 );

ninoDone( $appData );

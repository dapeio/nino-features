<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-pool-backup-smoke.php		Contract test for the own block pool of the lab in a backup and a restore of the kernel: a backup carries the folder of the pool, a restore puts back exactly the pool the
 *																		backup had - the feature on or off - and sweeps what was made after it, with no callback of the feature; through the real actions of the panel of the lab and of
 *																		the backups
 *
 *																		A. a backup with a pool in it: a block that is copied after it and a block that is changed after it are gone at a restore, the block that was in it is as it was, byte for
 *																		   byte, the delivered pool of the feature is not touched, and the register of the blocks of the project has none of it
 *																		B. a backup with no pool: the pool is empty after the restore - no block listed, no folder of a block left - though a block was copied after it
 *																		C. the same two with the feature switched off when the backup is made and when it is restored: the folder is carried and swept all the same
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-pool-backup-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-pool-backup-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

/** Copy a folder with everything in it */
function backCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( (array) scandir( $from ) as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $from. '/'. $name ) === true ? backCopy( $from. '/'. $name, $to. '/'. $name ) : copy( $from. '/'. $name, $to. '/'. $name );
}

/** Remove a folder this test made */
function backRemove( string $dir ): void {

	foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false ? backRemove( $dir. '/'. $name ) : unlink( $dir. '/'. $name );

	@rmdir( $dir );
}

// The features directory of this run: the features the lab asks for, with a delivered pool of one block in it
$features = sys_get_temp_dir(). '/nino-theme-lab-pool-backup-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => backRemove( $features ) );

foreach( [ 'Basis', 'Design', 'Theme', 'Builder', 'ThemeLab' ] as $name ) {
	backCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );
	backRemove( $features. '/'. $name. '/tests' );
}

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;

/** The next request: the register is read anew and the modules start */
function backRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Navigation' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of the panel of the lab, as the workbench sends it */
function backCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => 'en_US' ];
	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, 'theme-lab/'. $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** The files of a folder, path below it => bytes, the entries with a dot before their name left out */
function backFilesOf( string $base ): array {

	$files = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true )
			$files[substr( $file->getPathname(), strlen( $base ) + 1 )] = (string) file_get_contents( $file->getPathname() );

	ksort( $files );

	return $files;
}

/** A block put in a folder: path below it => bytes */
function backPut( string $dir, array $files ): void {

	foreach( $files as $path => $bytes ) {

		$file = $dir. '/'. $path;
		is_dir( dirname( $file ) ) === true || mkdir( dirname( $file ), 0777, true );
		file_put_contents( $file, $bytes );
	}
}

/** The names in a folder, the ones with a dot included */
function backNames( string $dir ): array {
	return array_values( array_diff( is_dir( $dir ) === true ? (array) scandir( $dir ) : [], [ '.', '..' ] ) );
}

/** The keys of the blocks the own pool lists */
function backListed( array &$appData ): array {

	[ , $list ] = backCall( $appData, 'pool-list' );

	return array_values( array_map( static fn( array $row ): string => $row['key'], array_filter( $list['blocks'] ?? [], static fn( array $row ): bool => $row['source']['key'] === 'pool' && $row['own'] === true ) ) );
}

/** A restore of a backup, as the panel of the backups does it; the files the restore may sweep are older than the second it is made in */
function backRestore( array &$appData, string $id ): int {

	$sandbox = ninoSandboxDir( $appData );

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $sandbox, \FilesystemIterator::SKIP_DOTS ) ) as $file )
		if( $file->isFile() === true && $file->isLink() === false )
			touch( $file->getPathname(), time() - 10 );

	clearstatcache();
	\Nino\Backup::$second = time() + 100;
	$restored = ninoCall( $appData, [ \Nino\Modules\Backups\Admin::class, 'apiRestore' ], [ 'date' => $id ] );
	\Nino\Backup::$second = null;
	unset( $appData['./nino/filesystem/cache'] );
	clearstatcache();
	\Nino\Auth::loginUser( $appData, 'maker@example.com', 'correct horse battery staple' );

	return $restored[0];
}

$appData = ninoSandbox( 'theme-lab-pool-backup' );
$dir = ninoSandboxDir( $appData );
mkdir( $dir. '/private', 0755, true );
mkdir( $dir. '/public', 0755, true );

foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
	is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

\Nino\Filesystem::putFileContent( $appData, '/config.php', [
	'/nino/error/display'			=> true,
	'/nino/auth/maxtries'			=> 5,
	'/nino/auth/cooldown'			=> 3600,
	'/nino/locales/native'		=> $appData['/nino/locales/native'],
	'/nino/locales/available'	=> $appData['/nino/locales/available'],
] );
$appData['/nino/auth/roles'] = \Nino\Modules\Users\Roles::defaults( $appData );

foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] as $key )
	if( \Nino\Features::activate( $appData, $key ) !== true )
		throw new \RuntimeException( 'cannot switch on '. $key );

backRestart( $appData );
ninoUser( $appData, 'maker@example.com' );

$own = $dir. '/private/data/theme-lab/pool';
$delivered = $features. '/ThemeLab/pool';
$heroFull = backFilesOf( $features. '/Basis/blocks/hero-full' );
$headerLine = backFilesOf( $features. '/Basis/blocks/header-line' );

// The delivered pool: one block. The blocks of the working theme that are copied into the own pool come from the delivered one
backPut( $delivered. '/del-header', $headerLine );
backPut( $delivered. '/del-hero', $heroFull );

$working = static function() use ( &$appData ): array { return Theme::current( $appData )['files']; };
$take = static function( string $block ) use ( &$appData ): array {
	[ $status, $body ] = backCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'stamp' => Theme::stamp( $appData ) ] );

	return [ $status, (string) ( $body['as'] ?? '' ) ];
};

[ , $asHero ] = $take( 'del-hero' );
[ , $asHeader ] = $take( 'del-header' );
check( 'the working theme has the two blocks of the delivered pool to copy into the own one', $asHero === 'del-hero' && $asHeader === 'del-header' );

$copy = static function( string $block ) use ( &$appData ): int {
	[ $status ] = backCall( $appData, 'pool-copy', [ 'block' => $block, 'stamp' => Theme::stamp( $appData ), 'over' => true ] );

	return $status;
};
$makeBackup = static function() use ( &$appData ): string {
	$id = \Nino\Modules\Backups::now( $appData );

	return is_string( $id ) === true ? $id : '';
};
$deliveredTree = backFilesOf( $delivered );
$registerBefore = array_keys( \Nino\Blocks::all( $appData ) );

check( 'the manifest names the folder of the own pool under data, and no callback of the feature takes part in a backup or a restore', ( include $features. '/ThemeLab/feature.php' )['data'] === [ '/data/theme-lab' ]
	&& array_filter( array_merge( \Nino\Callbacks::registered( $appData, '/nino/admin/restore' ), \Nino\Callbacks::registered( $appData, '/nino/admin/backup' ) ), static fn( array $callback ): bool => str_starts_with( ltrim( (string) $callback[0], '\\' ), 'Nino\\Modules\\ThemeLab' ) === true ) === [] );

echo "A. A backup with a pool, the feature on\n";

check( 'a block is copied into the own pool', $copy( 'del-hero' ) === 200 && backNames( $own ) === [ 'del-hero' ] );
backPut( $own. '/del-hero', [
	'parts/section/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'looks' => [ 'section-wrap' => [ 'band' => [ 'label' => [ 'de_DE' => 'Band', 'en_US' => 'Band' ] ] ] ] ] ),
	'parts/section/looks/section-wrap.band.css' => ".section-wrap--look-band { padding: 0; }\n",
] );
$kept = backFilesOf( $own. '/del-hero' );
$id = $makeBackup();
check( 'the backup is made, and its archive has the files of the block of the pool', $id !== '' && $kept !== [] );

// After the backup: a block more, and the block that was in it is changed
check( 'a second block is copied after it, and the first one is replaced by another', $copy( 'del-header' ) === 200 && $copy( 'del-hero' ) === 200 );
file_put_contents( $own. '/del-hero/block.tpl', "changed after the backup\n" );
file_put_contents( $own. '/del-hero/after.txt', 'made after the backup' );
check( 'the own pool has the second block and the changed one: it is not what the backup has', backNames( $own ) === [ 'del-header', 'del-hero' ] && backFilesOf( $own. '/del-hero' ) !== $kept );

$status = backRestore( $appData, $id );
backRestart( $appData );
check( 'the restore is made: 200', $status === 200 );
check( 'the block that was copied after the backup is gone: no folder of it, nothing of it in the list', backNames( $own ) === [ 'del-hero' ] && backListed( $appData ) === [ 'del-hero' ] );
check( 'the block that was in the backup is what it was, byte for byte, and what was made in it after the backup is gone', backFilesOf( $own. '/del-hero' ) === $kept );
check( 'the looks of the block are in the backup as the other files are: the folder parts/ is what it was, byte for byte', isset( $kept['parts/section/part.json'], $kept['parts/section/looks/section-wrap.band.css'] ) === true && ( backFilesOf( $own. '/del-hero' )['parts/section/looks/section-wrap.band.css'] ?? '' ) === ".section-wrap--look-band { padding: 0; }\n" );
check( 'the delivered pool of the feature is not touched by it, and no block of the pool is a block of the project', backFilesOf( $delivered ) === $deliveredTree && array_keys( \Nino\Blocks::all( $appData ) ) === $registerBefore );
check( 'it ended without a warning', ninoWarnings() === [] );

echo "\nB. A backup with no pool, the feature on\n";

backRemove( $own );
check( 'the own pool is empty and has no folder', is_dir( $own ) === false && backListed( $appData ) === [] );
$id = $makeBackup();
check( 'a backup of a project with no own pool is made', $id !== '' );
check( 'a block is copied after it', $copy( 'del-hero' ) === 200 && $copy( 'del-header' ) === 200 && backNames( $own ) === [ 'del-header', 'del-hero' ] );
$status = backRestore( $appData, $id );
backRestart( $appData );
check( 'the restore is made, and the own pool is empty after it: no block listed, no folder of a block left', $status === 200 && backListed( $appData ) === [] && array_diff( backNames( $own ), [] ) === [] );
check( 'the delivered pool is all that the list has, and it is untouched', backFilesOf( $delivered ) === $deliveredTree );
check( 'it ended without a warning', ninoWarnings() === [] );

echo "\nC. The feature switched off\n";

// A backup made while the feature is off carries its pool, and a restore made while it is off puts back that pool and sweeps the blocks of a later one
check( 'a block is copied and the feature is switched off', $copy( 'del-hero' ) === 200 && \Nino\Features::deactivate( $appData, 'theme-lab' ) === true );
backRestart( $appData );
$kept = backFilesOf( $own. '/del-hero' );
$id = $makeBackup();
check( 'a backup is made with the feature off: it is made', $id !== '' && $kept !== [] );
check( 'the feature is switched on, a block is copied, and the feature is switched off once more', \Nino\Features::activate( $appData, 'theme-lab' ) === true && ( backRestart( $appData ) ?? true ) === true && $copy( 'del-header' ) === 200 && backNames( $own ) === [ 'del-header', 'del-hero' ]
	&& \Nino\Features::deactivate( $appData, 'theme-lab' ) === true );
$status = backRestore( $appData, $id );
backRestart( $appData );
check( 'a restore with the feature off puts the pool of the backup back: the block of the backup is as it was and the one made after it is gone', $status === 200 && backNames( $own ) === [ 'del-hero' ] && backFilesOf( $own. '/del-hero' ) === $kept );

// The feature is off after the restore, as it was in the backup: it is switched on to read the list
check( 'the feature is switched on and lists the block of the backup only', \Nino\Features::activate( $appData, 'theme-lab' ) === true && ( backRestart( $appData ) ?? true ) === true && backListed( $appData ) === [ 'del-hero' ] );

// A backup of an empty pool made with the feature off
backRemove( $own );
check( 'the feature is switched off with no pool', \Nino\Features::deactivate( $appData, 'theme-lab' ) === true );
backRestart( $appData );
$id = $makeBackup();
check( 'a backup is made with the feature off and no pool', $id !== '' && is_dir( $own ) === false );
check( 'the feature is switched on, a block is copied, and the feature is switched off', \Nino\Features::activate( $appData, 'theme-lab' ) === true && ( backRestart( $appData ) ?? true ) === true && $copy( 'del-header' ) === 200 && backNames( $own ) === [ 'del-header' ]
	&& \Nino\Features::deactivate( $appData, 'theme-lab' ) === true );
$status = backRestore( $appData, $id );
backRestart( $appData );
check( 'a restore with the feature off of the backup with no pool empties the pool: no folder of a block is left', $status === 200 && backNames( $own ) === [] );
check( '...and the list of the feature, switched on, has no own block', \Nino\Features::activate( $appData, 'theme-lab' ) === true && ( backRestart( $appData ) ?? true ) === true && backListed( $appData ) === [] );
check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $appData );

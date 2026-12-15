<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-pool-own-smoke.php		Contract test for the own block pool of the lab: a block of the working theme copied into it, a block of any source duplicated into it, a block of it removed, and the whole pool as one
 *																	file, through the real actions of the panel
 *
 *																	A. copying: the folder of the block as it is in the working theme, a key the pool holds asks first - the block that is replaced, the own or the delivered one - and is replaced whole,
 *																	   the looks a block names that no schema has are told and not copied, a block the kernel refuses is not written, the stamp, the key, nothing is written without the question
 *																	B. duplicating: the first free key of the delivered and the own pool, the names of the request, the source, a root id that is its own in every template of the block, from a theme as
 *																	   from the pool, a source or a block that is none
 *																	C. removing: only a block of the own pool, a delivered one is refused, a delivered block of the same key is the block of the pool once more, a key that is no key is refused
 *																	D. the limits: 200 blocks in the own pool and the files of a theme in it, a write that is cut off leaves nothing a reader sees and the next write sweeps it, a block that was moved
 *																	   aside is put back
 *																	E. the file: the delivered pool with the own blocks over it - an own block of a key is the block with its own files only -, as pool/<block>/ in an archive the kernel reads back, a block the kernel refuses and a pool over a limit are no file
 *																	F. paths and rights: a key of a request is never a path, a link is no folder of the pool, an account that has no right of the lab is 403 for each of the four
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-pool-own-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-pool-own-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

/** Copy a folder with everything in it */
function ownCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( (array) scandir( $from ) as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $from. '/'. $name ) === true ? ownCopy( $from. '/'. $name, $to. '/'. $name ) : copy( $from. '/'. $name, $to. '/'. $name );
}

/** Remove a folder this test made */
function ownRemove( string $dir ): void {

	foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false ? ownRemove( $dir. '/'. $name ) : unlink( $dir. '/'. $name );

	@rmdir( $dir );
}

// The features directory of this run: the features the lab asks for, and the one whose block needs a feature that stays off - the delivered pool is made in it
$features = sys_get_temp_dir(). '/nino-theme-lab-pool-own-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => ownRemove( $features ) );

foreach( [ 'Basis', 'Design', 'Theme', 'Builder', 'ThemeLab', 'Countdown', 'Compare' ] as $name ) {
	ownCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );
	ownRemove( $features. '/'. $name. '/tests' );
}

// The delivered pool of this run is the one the suite makes: a pool the checkout delivers is held by theme-lab-pool-delivered-smoke.php
ownRemove( $features. '/ThemeLab/pool' );
ownRemove( $features. '/ThemeLab/pool-looks' );

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;
use Nino\Modules\ThemeLab\BlockPool;

/** The next request: the register is read anew and the modules start */
function ownRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Navigation' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of a panel, as the workbench sends it; the body of an answer that is no json (the file) is as it is */
function ownCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => 'en_US' ];
	[ $status, $body, $request ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, 'theme-lab/'. $action );

	return [ $status, is_string( $body ) === true ? $body : json_decode( (string) json_encode( $body ), true ), $request ];
}

/** The files of a folder, relative path => md5 (what the kernel keeps on its own is left out) */
function ownTree( string $base ): array {

	$tree = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && preg_match( '~/\\.locks/|/\\.logs/|^/private/config\\.php$|^/private/data/cache/|/live/report\\.php$|/\\.[a-z]+-[a-z0-9-]+/~', substr( $file->getPathname(), strlen( $base ) ) ) !== 1 )
			$tree[substr( $file->getPathname(), strlen( $base ) )] = md5_file( $file->getPathname() );

	ksort( $tree );

	return $tree;
}

/** The files of a block folder, path below its folder => bytes */
function ownFilesOf( string $base ): array {

	$files = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true )
			$files[substr( $file->getPathname(), strlen( $base ) + 1 )] = (string) file_get_contents( $file->getPathname() );

	ksort( $files );

	return $files;
}

/** What the kernel reads back of the file of the pool: the files of one folder of the feature, pool or pool-looks - path below it => bytes; null where the kernel reads no file */
function ownRead( mixed $bytes, string $folder ): ?array {

	$all = is_string( $bytes ) === true ? \Nino\Archive::read( $bytes, 'ThemeLab', \Nino\Modules\ThemeLab\BlockPool::fileEntries(), \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS[\Nino\Packages::THEME]['bytes'] ) : null;

	if( is_array( $all ) === false )
		return null;

	$files = [];

	foreach( $all as $path => $content )
		if( str_starts_with( (string) $path, $folder. '/' ) === true )
			$files[substr( (string) $path, strlen( $folder ) + 1 )] = $content;

	return $files;
}

/** A block put in a folder: path below it => bytes */
function ownPut( string $dir, array $files ): void {

	foreach( $files as $path => $bytes ) {

		$file = $dir. '/'. $path;
		is_dir( dirname( $file ) ) === true || mkdir( dirname( $file ), 0777, true );
		file_put_contents( $file, $bytes );
	}
}

/** The names in a folder, the ones with a dot included */
function ownNames( string $dir ): array {
	return array_values( array_diff( is_dir( $dir ) === true ? (array) scandir( $dir ) : [], [ '.', '..' ] ) );
}

$appData = ninoSandbox( 'theme-lab-pool-own' );
$dir = ninoSandboxDir( $appData );

foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
	is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] as $key )
	if( \Nino\Features::activate( $appData, $key ) !== true )
		throw new \RuntimeException( 'cannot switch on '. $key );

ownRestart( $appData );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

$own = $dir. '/private/data/theme-lab/pool';
$delivered = $features. '/ThemeLab/pool';
$version = (string) \Nino\Features::get( $appData, 'theme-lab' )['version'];
$heroFull = ownFilesOf( $features. '/Basis/blocks/hero-full' );

// A block with a standard form and hidden forms: image-compact is the standard, block.tpl and plain are left out of the choice of a page. Every file that is compared with $heroFull below carries them
$heroJson = (array) json_decode( $heroFull['block.json'], true );
$heroJson['standard'] = 'image-compact';
$heroJson['hidden'] = true;
$heroJson['variants']['plain']['hidden'] = true;
$heroJson['unlisted'] = true;
$heroFull['block.json'] = (string) json_encode( $heroJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
$headerLine = ownFilesOf( $features. '/Basis/blocks/header-line' );
$launch = ownFilesOf( $features. '/Countdown/blocks/countdown-launch' );

// The delivered pool: a header, a block of a feature that is off, and a block with two templates to duplicate
ownPut( $delivered. '/del-header', $headerLine );
ownPut( $delivered. '/hero-launch', $launch );
ownPut( $delivered. '/del-hero', $heroFull );

// Blocks of the working theme to copy: they come into it as the pool gives them
ownPut( $own. '/seed-hero', $heroFull );
ownPut( $own. '/seed-looks', [ 'block.tpl' => str_replace( 'ground="dark"', 'ground="dark" look="band"', $heroFull['block.tpl'] ) ] + $heroFull );

$working = static function() use ( &$appData ): array { return Theme::current( $appData )['files']; };
$folder = static function( string $key ) use ( $working ): array {

	$out = [];

	foreach( $working() as $path => $bytes )
		if( str_starts_with( $path, 'blocks/'. $key. '/' ) === true )
			$out[substr( $path, strlen( 'blocks/'. $key. '/' ) )] = $bytes;

	return $out;
};

foreach( [ 'seed-hero', 'seed-looks' ] as $key )
	ownCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $key, 'stamp' => Theme::stamp( $appData ) ] );

[ , $taken ] = ownCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'del-header', 'stamp' => Theme::stamp( $appData ) ] );
ownRemove( $own );

check( 'a block of the pool that is unlisted is taken as a new block and stays unlisted: the key is in its block.json, and the kernel lists it so', ( (array) json_decode( $folder( 'seed-hero' )['block.json'] ?? '', true ) )['unlisted'] === true && ( \Nino\Blocks::all( $appData )['seed-hero']['unlisted'] ?? null ) === true );
check( 'the working theme has the three blocks the pool takes are copied from, and the own pool is empty', $folder( 'seed-hero' ) !== [] && $folder( 'seed-looks' ) !== [] && ( $taken['as'] ?? '' ) === 'del-header' && $folder( 'del-header' ) !== [] && is_dir( $own ) === false );
check( 'the manifest keeps the folder of the own pool in the data of the project and no callback of a restore', ( include $features. '/ThemeLab/feature.php' )['data'] === [ '/data/theme-lab' ] && array_key_exists( 'answers', include $features. '/ThemeLab/feature.php' ) === false );

echo "A. Copying a block of the working theme into the own pool\n";

$before = ownTree( $dir );
[ $status, $body ] = ownCall( $appData, 'pool-copy', [ 'block' => 'seed-hero', 'stamp' => 'not the stamp' ] );
check( 'a stamp that is not the working theme\'s is 409 theme-lab_changed and nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_changed' && ownTree( $dir ) === $before && is_dir( $own ) === false );
[ $status, $body ] = ownCall( $appData, 'pool-copy', [ 'block' => 'nothing-of-that', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a block the working theme has not is 404 with the code theme-lab_take_block', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_take_block' && ( $body['field'] ?? '' ) === 'block' && ownTree( $dir ) === $before );

[ $status, $body ] = ownCall( $appData, 'pool-copy', [ 'block' => 'seed-hero', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a block the pool has not is copied with no question: 200, the key, and nothing replaced', $status === 200 && ( $body['key'] ?? '' ) === 'seed-hero' && ( $body['replaced'] ?? null ) === false && ( $body['looks'] ?? null ) === [] );
check( '...the own pool has every file of the block, byte for byte as the working theme has it, and nothing with a dot before it', ownFilesOf( $own. '/seed-hero' ) === $folder( 'seed-hero' ) && ownNames( $own ) === [ 'seed-hero' ] );
$copied = (array) json_decode( (string) ( ownFilesOf( $own. '/seed-hero' )['block.json'] ?? '' ), true );
check( '...the standard form and the hidden forms of block.json are in the copy: image-compact is the standard, block.tpl and plain are hidden', ( $copied['standard'] ?? null ) === 'image-compact' && ( $copied['hidden'] ?? null ) === true && ( $copied['variants']['plain']['hidden'] ?? null ) === true && array_key_exists( 'hidden', $copied['variants']['image-compact'] ?? [] ) === false );
check( '...the block is unlisted in the copy, as it is in the working theme', ( $copied['unlisted'] ?? null ) === true );
check( '...the working theme is as it was, and the block of the pool is no block of the project', $folder( 'seed-hero' ) !== [] && array_key_exists( 'seed-hero', \Nino\Blocks::all( $appData ) ) === true && ( \Nino\Blocks::all( $appData )['seed-hero']['origin'] ?? '' ) === 'theme' );
[ , $list ] = ownCall( $appData, 'pool-list' );
$row = array_values( array_filter( $list['blocks'], static fn( array $one ): bool => $one['source']['kind'] === 'pool' && $one['key'] === 'seed-hero' ) )[0] ?? [];
check( '...the list has it as an own block of the pool that covers no delivered one, and the delivered ones as delivered', ( $row['own'] ?? null ) === true && ( $row['covers'] ?? null ) === false && ( $row['reason'] ?? 'x' ) === ''
	&& array_column( array_filter( $list['blocks'], static fn( array $one ): bool => $one['source']['kind'] === 'pool' && $one['own'] === false ), 'key' ) === [ 'del-header', 'del-hero', 'hero-launch' ] );

// What stands in the pool under the key is replaced whole: a file of it that the new block has not is gone
ownPut( $own. '/seed-hero', [ 'block.tpl' => "[section-wrap id=\"stale\"]\n[/section-wrap]\n", 'variants/stale.tpl' => "x\n" ] );
$stale = ownTree( $dir );
[ $status, $body ] = ownCall( $appData, 'pool-copy', [ 'block' => 'seed-hero', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a key the own pool holds asks first: 409 theme-lab_pool_ask with the block that would be replaced - an own one, with its name - and nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_pool_ask'
	&& ( $body['held'] ?? null ) === [ 'own' => true, 'name' => json_decode( $folder( 'seed-hero' )['block.json'], true )['name']['de_DE'] ] && ( $body['key'] ?? '' ) === 'seed-hero' && ownTree( $dir ) === $stale );
[ $status, $body ] = ownCall( $appData, 'pool-copy', [ 'block' => 'seed-hero', 'stamp' => Theme::stamp( $appData ), 'over' => true ] );
check( 'with over it is replaced: 200, and the folder is the block of the working theme and nothing of what stood there - not the file it has no more', $status === 200 && ( $body['replaced'] ?? null ) === true && ownFilesOf( $own. '/seed-hero' ) === $folder( 'seed-hero' )
	&& ownNames( $own ) === [ 'seed-hero' ] && ownNames( $own. '/seed-hero/variants' ) === [ 'image-compact.tpl', 'plain.tpl' ] );

$deliveredBefore = ownFilesOf( $delivered. '/del-header' );
[ $status, $body ] = ownCall( $appData, 'pool-copy', [ 'block' => 'del-header', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a key only the delivered pool holds asks as well, and says that the block is a delivered one', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_pool_ask' && ( $body['held'] ?? null ) === [ 'own' => false, 'name' => json_decode( $headerLine['block.json'], true )['name']['de_DE'] ]
	&& is_dir( $own. '/del-header' ) === false );
[ $status ] = ownCall( $appData, 'pool-copy', [ 'block' => 'del-header', 'stamp' => Theme::stamp( $appData ), 'over' => true ] );
[ , $list ] = ownCall( $appData, 'pool-list' );
$row = array_values( array_filter( $list['blocks'], static fn( array $one ): bool => $one['source']['kind'] === 'pool' && $one['key'] === 'del-header' ) )[0] ?? [];
check( 'with over the own block is the one the pool lists, and it covers the delivered one - which is not touched', $status === 200 && ownFilesOf( $own. '/del-header' ) === $folder( 'del-header' ) && ( $row['own'] ?? null ) === true && ( $row['covers'] ?? null ) === true
	&& ownFilesOf( $delivered. '/del-header' ) === $deliveredBefore );

$before = ownTree( $dir );
[ $status, $body ] = ownCall( $appData, 'pool-copy', [ 'block' => 'seed-looks', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a block that names a look no schema has asks, with the look, though no key is held: it is told that the look stays behind, and nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_pool_ask' && array_key_exists( 'held', $body ) === true && $body['held'] === null
	&& ( $body['looks'] ?? [] ) === [ [ 'component' => 'section-wrap', 'look' => 'band' ] ] && ownTree( $dir ) === $before );
[ $status, $body ] = ownCall( $appData, 'pool-copy', [ 'block' => 'seed-looks', 'stamp' => Theme::stamp( $appData ), 'over' => true ] );
check( '...with over it is copied all the same: the folder of the block, and not a file of the look - the looks of the theme are reported and not copied', $status === 200 && ( $body['replaced'] ?? null ) === false && ownFilesOf( $own. '/seed-looks' ) === $folder( 'seed-looks' )
	&& array_filter( array_keys( ownFilesOf( $own. '/seed-looks' ) ), static fn( string $path ): bool => str_starts_with( $path, 'parts/' ) === true ) === [] );
$one = ownFilesOf( $own. '/seed-hero' );
check( 'a block with no look of its own and a key the pool has not is no question: seed-hero named no look', array_filter( array_keys( $one ), static fn( string $path ): bool => str_contains( $path, 'look' ) === true ) === [] );

// A block the kernel refuses is not written: the file is made bad on the disk, as nothing of the lab writes it
$bad = $dir. '/private/data/theme/current/blocks/seed-hero/block.tpl';
file_put_contents( $bad, "[section-wrap]\n[/section-wrap]" );
$before = ownTree( $dir );
[ $status, $body ] = ownCall( $appData, 'pool-copy', [ 'block' => 'seed-hero', 'stamp' => Theme::stamp( $appData ), 'over' => true ] );
check( 'a block the kernel does not read is refused with its reason - 400 theme-lab_block_invalid - and what stood in the pool is as it was', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_invalid' && ( $body['params'][0] ?? '' ) !== '' && ownTree( $dir ) === $before );
file_put_contents( $bad, $heroFull['block.tpl'] );
check( 'none of it ended in a warning', ninoWarnings() === [] );

echo "\nB. Duplicating a block into the own pool\n";

$ids = static function( array $files ): array {

	$out = [];

	foreach( $files as $path => $bytes )
		if( $path === 'block.tpl' || str_starts_with( $path, 'variants/' ) === true )
			$out[$path] = preg_match( '/^\[[a-z-]+ id="([a-z0-9-]+)"/', $bytes, $found ) === 1 ? $found[1] : '';

	return $out;
};
$before = ownTree( $dir );
[ $status, $body ] = ownCall( $appData, 'pool-duplicate', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'del-hero', 'names' => [ 'en_US' => 'My hero', 'de_DE' => 'Mein Hero' ] ] );
$made = ownFilesOf( $own. '/del-hero-2' );
$json = (array) json_decode( (string) ( $made['block.json'] ?? '' ), true );
check( 'a block of the pool is duplicated under the first free key - del-hero-2 - with the names of the request, 200', $status === 200 && ( $body['key'] ?? '' ) === 'del-hero-2' && ( $body['from'] ?? '' ) === 'del-hero' && ( $json['name'] ?? [] ) == [ 'en_US' => 'My hero', 'de_DE' => 'Mein Hero' ] );
check( '...the source is the pool: this feature, its name and its version', ( $json['source'] ?? [] ) === [ 'theme' => 'theme-lab', 'name' => [ 'en_US' => 'Block pool', 'de_DE' => 'Blockpool' ], 'version' => $version ] && \Nino\Packages::sourceValid( $json['source'] ) === true );
check( '...it is unlisted as the original is', ( $json['unlisted'] ?? null ) === true );
check( '...it keeps the standard form and the hidden forms of the original', ( $json['standard'] ?? null ) === 'image-compact' && ( $json['hidden'] ?? null ) === true && ( $json['variants']['plain']['hidden'] ?? null ) === true && array_key_exists( 'hidden', $json['variants']['image-compact'] ?? [] ) === false );
$originalId = (string) ( \Nino\Blocks::validate( $appData, 'del-hero', Theme::blockParts( $heroFull ) )['id'] ?? '' );
check( '...it has the files of the original and a root id of its own - the same in block.tpl and in each variant, and not the one of the original - and the original is as it was', array_keys( $made ) === array_keys( $heroFull )
	&& array_keys( $ids( $made ) ) === [ 'block.tpl', 'variants/image-compact.tpl', 'variants/plain.tpl' ] && count( array_unique( $ids( $made ) ) ) === 1 && array_values( $ids( $made ) )[0] !== $originalId && array_values( $ids( $made ) )[0] !== ''
	&& $originalId === 'hero' && ownFilesOf( $delivered. '/del-hero' ) === $heroFull );
check( '...it is a block the kernel reads, with the id the files say, and its texts are the original\'s', is_array( \Nino\Blocks::validate( $appData, 'del-hero-2', Theme::blockParts( $made ) ) ) === true && \Nino\Blocks::validate( $appData, 'del-hero-2', Theme::blockParts( $made ) )['id'] === array_values( $ids( $made ) )[0]
	&& $made['text/en_US.json'] === $heroFull['text/en_US.json'] );

[ , $secondMade ] = ownCall( $appData, 'pool-duplicate', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'del-hero', 'names' => [ 'en_US' => 'Another hero' ] ] );
$second = ownFilesOf( $own. '/del-hero-3' );
check( 'the same block a second time is del-hero-3 and has a root id of its own: the keys of two duplicates make one id, and the pool tells them apart', ( $secondMade['key'] ?? '' ) === 'del-hero-3'
	&& count( array_unique( array_merge( array_values( $ids( $made ) ), array_values( $ids( $second ) ), [ $originalId ] ) ) ) === 3 && count( array_unique( $ids( $second ) ) ) === 1 );

[ , $third ] = ownCall( $appData, 'pool-duplicate', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'del-hero-2', 'names' => [ 'en_US' => 'Third' ] ] );
check( 'a duplicate of a duplicate takes the next free key behind its own: del-hero-2-2', ( $third['key'] ?? '' ) === 'del-hero-2-2' && is_dir( $own. '/del-hero-2-2' ) === true );

// A key the delivered pool holds is not free, though the own pool has none of that key
ownPut( $delivered. '/zz-block', $heroFull );
ownPut( $delivered. '/zz-block-2', $heroFull );
[ , $fromDelivered ] = ownCall( $appData, 'pool-duplicate', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'zz-block', 'names' => [ 'en_US' => 'Free' ] ] );
check( 'the free key is looked for in the delivered pool as well: zz-block-2 is a delivered block, so the duplicate is zz-block-3', ( $fromDelivered['key'] ?? '' ) === 'zz-block-3' && is_dir( $own. '/zz-block-3' ) === true && is_dir( $own. '/zz-block-2' ) === false );
ownRemove( $delivered. '/zz-block' );
ownRemove( $delivered. '/zz-block-2' );
ownRemove( $own. '/zz-block-3' );

// A block of a feature that is off that the kernel refuses for want of its schema is duplicated all the same
ownPut( $delivered. '/cmp-off', ownFilesOf( $features. '/Compare/blocks/compare-before-after' ) );
[ $offStatus, $offBody ] = ownCall( $appData, 'pool-duplicate', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'cmp-off', 'names' => [ 'en_US' => 'Off' ] ] );
check( 'a block that calls a component of a feature that is off is duplicated: 200, and the copy is in the own pool', $offStatus === 200 && ( $offBody['key'] ?? '' ) === 'cmp-off-2' && is_file( $own. '/cmp-off-2/block.tpl' ) === true );
ownRemove( $delivered. '/cmp-off' );
ownRemove( $own. '/cmp-off-2' );

// A component of a feature that is not installed is the case of a feature that is off - and a fault that the kernel names first, with the same component in the template, is still a fault
$gadgetFiles = [ 'block.json' => "{\n\t\"name\": { \"en_US\": \"Gadget\" },\n\t\"description\": { \"en_US\": \"A block with a component nobody has.\" },\n\t\"category\": \"content\",\n\t\"rank\": 50,\n\t\"images\": {}\n}\n", 'block.tpl' => "[section-wrap id=\"gadget-copy\"]\n\t[gadget size=\"~x\"]\n[/section-wrap]", 'text/en_US.json' => "{\n\t\"x\": \"One\"\n}\n" ];
ownPut( $delivered. '/gadget-copy', $gadgetFiles );
[ $status, $body ] = ownCall( $appData, 'pool-duplicate', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'gadget-copy', 'names' => [ 'en_US' => 'Gadget copy' ] ] );
check( 'a block that calls a component of a feature that is not installed is duplicated: 200, and the copy is in the own pool', $status === 200 && ( $body['key'] ?? '' ) === 'gadget-copy-2' && is_file( $own. '/gadget-copy-2/block.tpl' ) === true );
ownRemove( $delivered. '/gadget-copy' );
ownRemove( $own. '/gadget-copy-2' );
$faulty = [ 'block.json' => str_replace( '"name": { "en_US": "Gadget" }', '"name": { "en_US": "Gadget", "de_DE": "Dings" }', $gadgetFiles['block.json'] ) ] + $gadgetFiles;
$faultRead = \Nino\Blocks::validate( $appData, 'gadget-fault', Theme::blockParts( $faulty ) );
ownPut( $delivered. '/gadget-fault', $faulty );
[ $status, $body ] = ownCall( $appData, 'pool-duplicate', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'gadget-fault', 'names' => [ 'en_US' => 'Gadget fault' ] ] );
check( 'a block with that component and another fault, which the kernel names first - '. ( is_string( $faultRead ) === true ? substr( $faultRead, 0, 60 ) : 'valid' ). ' - is refused when it is duplicated: 400 invalid, and no copy', is_string( $faultRead ) === true && str_contains( $faultRead, 'unknown (gadget)' ) === false && $status === 400 && is_dir( $own. '/gadget-fault-2' ) === false );
ownRemove( $delivered. '/gadget-fault' );
ownPut( $own. '/gadget-fault', $faulty );
[ $status, $body ] = ownCall( $appData, 'pool-download' );
check( '...and it stops the file of the pool: 400 theme-lab_block_invalid naming the block', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_invalid' && str_starts_with( (string) ( $body['params'][0] ?? '' ), 'gadget-fault: ' ) === true );
ownRemove( $own. '/gadget-fault' );

$long = str_repeat( 'a', 38 ). '-b';
ownPut( $own. '/'. $long, $heroFull );
[ , $cut ] = ownCall( $appData, 'pool-duplicate', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $long, 'names' => [ 'en_US' => 'Long' ] ] );
check( 'a key that has no room for the number is cut so that the key fits: at most as long as a key may be', strlen( (string) ( $cut['key'] ?? '' ) ) <= 40 && str_ends_with( (string) ( $cut['key'] ?? '' ), '-2' ) === true && is_dir( $own. '/'. ( $cut['key'] ?? 'x' ) ) === true );

// From a theme: the source is the theme
$shippedDir = $features. '/Theme/install/data/theme/start';
$themeFiles = ownFilesOf( $shippedDir );
$info = json_decode( $themeFiles['theme.json'], true );
$info['key'] = 'second';
$info['version'] = '9.0.0';
$info['name'] = [ 'de_DE' => 'Quelle second', 'en_US' => 'Source second' ];
$themeFiles['theme.json'] = (string) json_encode( $info, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
ownPut( $dir. '/private/data/theme/own/second', $themeFiles );
ownPut( $dir. '/private/data/theme/own/second/blocks/theme-hero', $heroFull );
[ $status, $body ] = ownCall( $appData, 'pool-duplicate', [ 'kind' => 'own', 'key' => 'second', 'block' => 'theme-hero', 'names' => [ 'en_US' => 'From a theme' ] ] );
$fromTheme = (array) json_decode( (string) ( ownFilesOf( $own. '/theme-hero-2' )['block.json'] ?? '' ), true );
[ , $list ] = ownCall( $appData, 'pool-list' );
$themeRow = array_values( array_filter( $list['blocks'], static fn( array $one ): bool => $one['source']['kind'] === 'own' && $one['source']['key'] === 'second' && $one['key'] === 'theme-hero' ) )[0] ?? [];
$poolRow = array_values( array_filter( $list['blocks'], static fn( array $one ): bool => $one['source']['kind'] === 'pool' && $one['key'] === 'del-hero' ) )[0] ?? [];
check( 'the list says of a block that its block.json leaves out of the choice of the pages that it is unlisted - of the pool and of a theme - and of one that is offered that it is not', ( $themeRow['unlisted'] ?? null ) === true && ( $poolRow['unlisted'] ?? null ) === true
	&& ( $themeRow['forms'][0]['hidden'] ?? null ) === true && array_filter( $list['blocks'], static fn( array $one ): bool => in_array( $one['key'], [ 'del-header', 'hero-launch' ], true ) === true && $one['unlisted'] !== false ) === [] );
check( 'a block of a theme is duplicated as well - every tile has the button - and its source is that theme: its key, its name and its version', $status === 200 && ( $body['key'] ?? '' ) === 'theme-hero-2'
	&& ( $fromTheme['source'] ?? [] ) === [ 'theme' => 'second', 'name' => [ 'de_DE' => 'Quelle second', 'en_US' => 'Source second' ], 'version' => '9.0.0' ] && ( $fromTheme['unlisted'] ?? null ) === true );

$before = ownTree( $dir );
foreach( [
	'no names'								=> [ [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'del-hero', 'names' => [] ], 400, 'theme-lab_pool_names' ],
	'names that are blank'		=> [ [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'del-hero', 'names' => [ 'en_US' => '   ' ] ], 400, 'theme-lab_pool_names' ],
	'a name with a tag'				=> [ [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'del-hero', 'names' => [ 'en_US' => 'A <b>name</b>' ] ], 400, 'theme-lab_block_invalid' ],
	'a block that is not there'	=> [ [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'not-there', 'names' => [ 'en_US' => 'x' ] ], 404, 'theme-lab_take_block' ],
	'a theme that is not there'	=> [ [ 'kind' => 'own', 'key' => 'nothing', 'block' => 'theme-hero', 'names' => [ 'en_US' => 'x' ] ], 404, 'theme-lab_take_block' ],
] as $what => [ $data, $wanted, $code ] ) {
	[ $status, $body ] = ownCall( $appData, 'pool-duplicate', $data );
	check( 'duplicating '. $what. ' is '. $wanted. ' '. $code. ' and writes nothing', $status === $wanted && ( $body['code'] ?? '' ) === $code && ownTree( $dir ) === $before );
}

check( 'none of it ended in a warning', ninoWarnings() === [] );

echo "\nC. Removing a block of the own pool\n";

$deliveredTree = ownTree( $delivered );
[ $status, $body ] = ownCall( $appData, 'pool-remove', [ 'block' => 'del-header' ] );
check( 'an own block that covers a delivered one is removed, and the answer says that the delivered one is shown once more', $status === 200 && ( $body['key'] ?? '' ) === 'del-header' && ( $body['shown'] ?? null ) === true && is_dir( $own. '/del-header' ) === false );
[ , $list ] = ownCall( $appData, 'pool-list' );
$row = array_values( array_filter( $list['blocks'], static fn( array $one ): bool => $one['source']['kind'] === 'pool' && $one['key'] === 'del-header' ) )[0] ?? [];
check( '...the list has the delivered block of the key once more, as a delivered one, and the folder of the feature is as it was', ( $row['own'] ?? null ) === false && ( $row['covers'] ?? null ) === false && ownTree( $delivered ) === $deliveredTree );

[ $status, $body ] = ownCall( $appData, 'pool-remove', [ 'block' => 'seed-looks' ] );
check( 'an own block no delivered block has the key of is removed, and nothing is shown in its place', $status === 200 && ( $body['shown'] ?? null ) === false && is_dir( $own. '/seed-looks' ) === false && ownNames( $own ) !== [] && array_filter( ownNames( $own ), static fn( string $name ): bool => $name[0] === '.' ) === [] );

$before = ownTree( $dir );
[ $status, $body ] = ownCall( $appData, 'pool-remove', [ 'block' => 'del-header' ] );
check( 'a block that is only delivered is not removed: 409 theme-lab_pool_own, and the folder of the feature is as it was', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_pool_own' && ownTree( $dir ) === $before && ownTree( $delivered ) === $deliveredTree );
[ $status, $body ] = ownCall( $appData, 'pool-remove', [ 'block' => 'not-there' ] );
check( 'a block that is nowhere is 404 theme-lab_take_block', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_take_block' && ownTree( $dir ) === $before );
check( 'none of it ended in a warning', ninoWarnings() === [] );

echo "\nD. The limits and what a write that was cut off leaves\n";

// A write that was cut off: the folder that is made, the folder that was moved aside and the folder that was taken away
$aside = ownFilesOf( $own. '/seed-hero' );
ownPut( $own. '/.work-seed-hero', [ 'block.json' => '{}' ] );
ownPut( $own. '/.gone-other', [ 'block.json' => '{}' ] );
ownPut( $own. '/.old-lost-block', $heroFull );
ownPut( $own. '/.old-seed-hero', [ 'block.json' => '{}' ] );
[ , $list ] = ownCall( $appData, 'pool-list' );
check( 'what a cut-off write leaves - a folder with a dot before the key - is no block of the pool: the list has none of them', array_filter( $list['blocks'], static fn( array $one ): bool => str_starts_with( $one['key'], '.' ) === true || $one['key'] === 'lost-block' ) === [] );
[ $status ] = ownCall( $appData, 'pool-copy', [ 'block' => 'seed-hero', 'stamp' => Theme::stamp( $appData ), 'over' => true ] );
check( 'the next write removes the rests - and puts back the block that was moved aside and whose key has no block, and removes the one that was moved aside where the key has its block back', $status === 200 && ownNames( $own ) === ownNames( $own )
	&& array_filter( ownNames( $own ), static fn( string $name ): bool => $name[0] === '.' ) === [] && ownFilesOf( $own. '/lost-block' ) === $heroFull && ownFilesOf( $own. '/seed-hero' ) === $aside );

// The limit of blocks: 200
ownRemove( $own );
ownPut( $own. '/seed-hero', $heroFull );

for( $i = 1; $i < BlockPool::MOST; $i++ )
	ownPut( $own. '/filler-'. $i, [ 'block.json' => '{}' ] );

$full = ownTree( $dir );
[ $status, $body ] = ownCall( $appData, 'pool-copy', [ 'block' => 'del-header', 'stamp' => Theme::stamp( $appData ), 'over' => true ] );
check( 'an own pool of 200 blocks takes no 201st: 409 theme-lab_pool_full with the limits, and nothing is written', count( ownNames( $own ) ) === BlockPool::MOST && $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_pool_full' && ( $body['params'][0] ?? 0 ) === BlockPool::MOST && ownTree( $dir ) === $full );
[ $status ] = ownCall( $appData, 'pool-duplicate', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'del-hero', 'names' => [ 'en_US' => 'x' ] ] );
check( '...a duplicate is refused the same way', $status === 409 && ownTree( $dir ) === $full );
[ $status ] = ownCall( $appData, 'pool-copy', [ 'block' => 'seed-hero', 'stamp' => Theme::stamp( $appData ), 'over' => true ] );
check( '...and a block that replaces one of the 200 is no 201st: it is written', $status === 200 && count( ownNames( $own ) ) === BlockPool::MOST );
ownRemove( $own );

// The files of a theme in the own pool
for( $i = 1; $i <= 170; $i++ )
	ownPut( $own. '/files-'. $i, $heroFull );

$many = ownTree( $dir );
[ $status, $body ] = ownCall( $appData, 'pool-copy', [ 'block' => 'seed-hero', 'stamp' => Theme::stamp( $appData ) ] );
check( 'an own pool with the files of a theme - 1000 - takes no block that would be left out of the list by it: 409 theme-lab_pool_full, nothing is written', count( array_filter( ownTree( $own ), static fn(): bool => true ) ) === 170 * count( $heroFull ) && $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_pool_full' && ownTree( $dir ) === $many );
ownRemove( $own );
check( 'none of it ended in a warning', ninoWarnings() === [] );

echo "\nE. The file\n";

ownPut( $own. '/seed-hero', $heroFull );
ownPut( $own. '/del-header', [ 'block.json' => (string) json_encode( array_replace( (array) json_decode( $headerLine['block.json'], true ), [ 'name' => [ 'en_US' => 'Own header', 'de_DE' => 'Eigener Kopf' ] ] ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ] + $headerLine );
$deliveredTree = ownTree( $delivered );
[ $status, $bytes, $request ] = ownCall( $appData, 'pool-download' );
$header = $request['/nino/http/response']['header'] ?? [];
$read = ownRead( $bytes, 'pool' );
check( 'the pool is the answer as a file: gzip, an attachment named theme-lab-pool-<version>-<date>.tar.gz', $status === 200 && is_string( $bytes ) === true && ( $header['Content-Type'] ?? '' ) === 'application/gzip'
	&& preg_match( '/^attachment; filename="?theme-lab-pool-'. preg_quote( $version, '/' ). '-\d{4}-\d{2}-\d{2}\.tar\.gz"?$/', (string) ( $header['Content-Disposition'] ?? '' ) ) === 1 );
$expect = [];

foreach( [ 'del-hero' => $heroFull, 'hero-launch' => $launch, 'seed-hero' => $heroFull ] as $key => $files )
	foreach( $files as $path => $content )
		$expect[$key. '/'. $path] = $content;

check( 'the kernel reads it back as the folder pool with every block of both pools: the delivered ones, the own ones, and the own one of a key that both have in place of the delivered one - the whole pool', is_array( $read ) === true
	&& array_keys( array_filter( $read, static fn( string $path ): bool => str_starts_with( $path, 'del-header/' ), ARRAY_FILTER_USE_KEY ) ) === array_map( static fn( string $path ): string => 'del-header/'. $path, array_keys( $headerLine ) )
	&& json_decode( $read['del-header/block.json'], true )['name']['en_US'] === 'Own header' && array_diff_key( $read, array_flip( array_filter( array_keys( $read ), static fn( string $path ): bool => str_starts_with( $path, 'del-header/' ) ) ) ) == $expect );
$packed = is_array( $read ) === true ? (array) json_decode( (string) ( $read['del-hero/block.json'] ?? '' ), true ) : [];
check( '...the standard form and the hidden forms of a block are in the file', ( $packed['standard'] ?? null ) === 'image-compact' && ( $packed['hidden'] ?? null ) === true && ( $packed['variants']['plain']['hidden'] ?? null ) === true && array_key_exists( 'hidden', $packed['variants']['image-compact'] ?? [] ) === false );
$off = \Nino\Blocks::validate( $appData, 'hero-launch', Theme::blockParts( $launch ) );
check( 'a block that needs a feature that is off - the countdown - is valid to the kernel with that feature in missing, and it is in the file all the same: no instance with a feature off loses it', is_array( $off ) === true && ( $off['missing'] ?? [] ) === [ 'countdown' ]
	&& is_array( $read ) === true && isset( $read['hero-launch/block.tpl'] ) === true );
// A block of a feature that is off that the kernel refuses only for want of its schema: the attributes of a component it does not have are not read
$compare = ownFilesOf( $features. '/Compare/blocks/compare-before-after' );
$refused = \Nino\Blocks::validate( $appData, 'compare-off', Theme::blockParts( $compare ) );
ownPut( $own. '/compare-off', $compare );
[ $status, $withOff, ] = ownCall( $appData, 'pool-download' );
$readOff = ownRead( $withOff, 'pool' );
check( 'a block the kernel refuses only because the feature of its component is off - '. ( is_string( $refused ) === true ? substr( $refused, 0, 60 ) : 'valid' ). ' - is in the file: no refusal, and its files are packed', $status === 200 && is_array( $readOff ) === true && isset( $readOff['compare-off/block.tpl'] ) === true );
ownRemove( $own. '/compare-off' );
// A component no feature of the project brings - the feature is not installed, and the kernel knows nothing of its name - is the same case as a feature that is off: the file packs the block
$gadget = [ 'block.json' => "{\n\t\"name\": { \"en_US\": \"Gadget\" },\n\t\"description\": { \"en_US\": \"A block with a component nobody has.\" },\n\t\"category\": \"content\",\n\t\"rank\": 50,\n\t\"images\": {}\n}\n", 'block.tpl' => "[section-wrap id=\"gadget-block\"]\n\t[gadget size=\"~x\"]\n[/section-wrap]", 'text/en_US.json' => "{\n\t\"x\": \"One\"\n}\n" ];
$unknown = \Nino\Blocks::validate( $appData, 'gadget-block', Theme::blockParts( $gadget ) );
ownPut( $own. '/gadget-block', $gadget );
[ $status, $withUnknown ] = ownCall( $appData, 'pool-download' );
$readUnknown = ownRead( $withUnknown, 'pool' );
check( 'a block that calls a component of a feature that is not installed - '. ( is_string( $unknown ) === true ? substr( $unknown, 0, 60 ) : 'valid' ). ' - is in the file: no refusal, and its files are packed', is_string( $unknown ) === true && str_contains( $unknown, 'unknown (gadget)' ) === true && $status === 200 && is_array( $readUnknown ) === true && isset( $readUnknown['gadget-block/block.tpl'] ) === true );
ownRemove( $own. '/gadget-block' );
check( '...the folder of the feature and the own pool are as they were: a download changes nothing', ownTree( $delivered ) === $deliveredTree );
[ , $second ] = ownCall( $appData, 'pool-download' );
check( 'the same pool is the same bytes', $second === $bytes );

// An own block that covers a delivered one is the block whole: the file has the files of the own block and none of the delivered one that it lacks
$reduced = $heroFull;
unset( $reduced['variants/plain.tpl'] );
$reducedJson = (array) json_decode( $heroFull['block.json'], true );
unset( $reducedJson['variants']['plain'] );
$reduced['block.json'] = (string) json_encode( $reducedJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
ownPut( $own. '/del-hero', $reduced );
[ $status, $covered ] = ownCall( $appData, 'pool-download' );
$readCovered = ownRead( $covered, 'pool' );
$ofCovered = [];

foreach( is_array( $readCovered ) === true ? $readCovered : [] as $path => $content )
	if( str_starts_with( $path, 'del-hero/' ) === true )
		$ofCovered[substr( $path, 9 )] = $content;

ksort( $ofCovered );
check( 'an own block that covers a delivered one of its key is in the file with its own files only: no variant of the delivered block that it lacks, and the folder of the feature is as it was', $status === 200 && $ofCovered === $reduced && ownTree( $delivered ) === $deliveredTree );
ownRemove( $own. '/del-hero' );

// A block the kernel refuses is no file: the file would leave it out of the repository
ownPut( $own. '/bad-one', [ 'block.json' => $heroFull['block.json'], 'block.tpl' => "[section-wrap]\n[/section-wrap]", 'text/en_US.json' => $heroFull['text/en_US.json'] ] );
[ $status, $body ] = ownCall( $appData, 'pool-download' );
check( 'a block the kernel does not read stops the file: 400 theme-lab_block_invalid with the key and the reason, and no bytes', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_invalid' && str_starts_with( (string) ( $body['params'][0] ?? '' ), 'bad-one: ' ) === true && is_string( $body ) === false );
ownRemove( $own. '/bad-one' );

// A block whose folder cannot be read is a fault of the pool, and no file leaves it out
ownPut( $own. '/too-big', $heroFull + [ 'images/big.webp' => str_repeat( 'x', \Nino\Blocks::MAX_PICTURE + 1 ) ] );
[ $status, $body ] = ownCall( $appData, 'pool-download' );
check( 'a block with a picture over the limit of a picture cannot be read: no file, and the answer names the block', $status === 400 && str_starts_with( (string) ( $body['params'][0] ?? '' ), 'too-big: ' ) === true );
ownRemove( $own. '/too-big' );

// A folder that is no block is none
ownPut( $own. '/notes', [ 'readme.txt' => 'x' ] );
[ , $withNotes ] = ownCall( $appData, 'pool-download' );
check( 'a folder with no block.json is no block and is not in the file', $withNotes === $bytes );
ownRemove( $own. '/notes' );

// The limit of the files of a theme: 1000, the delivered and the own pool together
ownRemove( $own );
ownRemove( $delivered );

for( $i = 1; $i <= 100; $i++ ) {
	ownPut( $delivered. '/d-'. $i, $heroFull );
	ownPut( $own. '/o-'. $i, $heroFull );
}

[ $status, $body ] = ownCall( $appData, 'pool-download' );
$perBlock = count( $heroFull );
check( 'a pool of more than 1000 files is no file, though each of the pools is within it: 409 theme-lab_pool_large with the limits', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_pool_large' && 200 * $perBlock > 1000 && ( $body['params'] ?? [] ) === [ BlockPool::MOST, 1000, 16 ] );

ownRemove( $own );
ownRemove( $delivered );

for( $i = 1; $i <= 100; $i++ )
	ownPut( $delivered. '/d-'. $i, $heroFull );

[ $status, $bytes ] = ownCall( $appData, 'pool-download' );
check( 'the same pool without the own blocks is a file: 1000 files is within the limit - the delivered pool alone', 100 * $perBlock <= 1000 && $status === 200 && is_string( $bytes ) === true );
ownRemove( $delivered );

[ $status, $bytes ] = ownCall( $appData, 'pool-download' );
$empty = ownRead( $bytes, 'pool' );
check( 'a pool with no block is the file of an empty folder pool: the file that empties the folder of the repository', $status === 200 && $empty === [] );
check( 'none of it ended in a warning', ninoWarnings() === [] );

echo "\nF. Paths and rights\n";

ownPut( $delivered. '/del-header', $headerLine );
ownPut( $own. '/seed-hero', $heroFull );
mkdir( $dir. '/outside', 0777, true );
file_put_contents( $dir. '/outside/keep.txt', 'keep' );
ownPut( $dir. '/outside/linked', $heroFull );
$before = ownTree( $dir );

foreach( [ '..', '.', '../outside', 'a/b', 'a\\b', '.hidden', '.work-x', '', 'UPPER', str_repeat( 'a', 41 ), 'seed-hero/../x' ] as $key ) {

	$said = [];

	foreach( [
		'pool-copy'				=> [ 'block' => $key, 'stamp' => Theme::stamp( $appData ), 'over' => true ],
		'pool-duplicate'	=> [ 'kind' => 'pool', 'key' => 'pool', 'block' => $key, 'names' => [ 'en_US' => 'x' ] ],
		'pool-remove'			=> [ 'block' => $key ],
	] as $action => $data ) {
		[ $status ] = ownCall( $appData, $action, $data );
		$said[] = $status;
	}

	check( 'the key "'. addcslashes( $key, "\0..\37" ). '" is no block for the copy, the duplicate and the removal: 400 each, and nothing in the project changes', $said === [ 400, 400, 400 ] && ownTree( $dir ) === $before && is_file( $dir. '/outside/keep.txt' ) === true );
}

[ $status ] = ownCall( $appData, 'pool-duplicate', [ 'kind' => '../outside', 'key' => 'linked', 'block' => 'seed-hero', 'names' => [ 'en_US' => 'x' ] ] );
[ $other ] = ownCall( $appData, 'pool-duplicate', [ 'kind' => 'own', 'key' => '../../../outside', 'block' => 'linked', 'names' => [ 'en_US' => 'x' ] ] );
check( 'the source of a duplicate is looked for in the list of the sources: a path in its kind or key finds nothing - 404 - and writes nothing', $status === 404 && $other === 404 && ownTree( $dir ) === $before );

// A link in the own pool is no block: the folder it points to is not read, not replaced, not removed, and what it points at is not touched
symlink( $dir. '/outside/linked', $own. '/linked-block' );
symlink( $dir. '/outside', $own. '/linked-folder' );
$tree = ownTree( $dir. '/outside' );
[ $status ] = ownCall( $appData, 'pool-remove', [ 'block' => 'linked-block' ] );
[ , $list ] = ownCall( $appData, 'pool-list' );
check( 'a link in the own pool is not listed as a block, and removing it is 404: what it points to is not touched', $status === 404 && array_filter( $list['blocks'], static fn( array $one ): bool => str_starts_with( $one['key'], 'linked' ) === true ) === [] && ownTree( $dir. '/outside' ) === $tree && is_link( $own. '/linked-block' ) === true );
Theme::write( $appData, [ 'blocks/linked-block/block.json' => $heroFull['block.json'], 'blocks/linked-block/block.tpl' => $heroFull['block.tpl'], 'blocks/linked-block/text/en_US.json' => $heroFull['text/en_US.json'], 'blocks/linked-block/text/de_DE.json' => $heroFull['text/de_DE.json'], 'blocks/linked-block/variants/image-compact.tpl' => $heroFull['variants/image-compact.tpl'], 'blocks/linked-block/variants/plain.tpl' => $heroFull['variants/plain.tpl'] ], Theme::stamp( $appData ) );
[ $status ] = ownCall( $appData, 'pool-copy', [ 'block' => 'linked-block', 'stamp' => Theme::stamp( $appData ), 'over' => true ] );
check( 'a block copied under a key that is a link is written as a folder in its place, and what the link pointed to is as it was', $status === 200 && ownTree( $dir. '/outside' ) === $tree && is_link( $own. '/linked-block' ) === false && ownFilesOf( $own. '/linked-block' ) === $folder( 'linked-block' ) );

// A folder of the pool that is a link is no pool
ownRemove( $own. '/linked-block' );
unlink( $own. '/linked-folder' );
$keep = $own. '-kept';
rename( $own, $keep );
symlink( $dir. '/outside', $own );
$tree = ownTree( $dir. '/outside' );
[ $status ] = ownCall( $appData, 'pool-copy', [ 'block' => 'seed-hero', 'stamp' => Theme::stamp( $appData ) ] );
check( 'where the folder of the own pool is a link nothing is written through it: the copy is refused, and what it points to is as it was', $status >= 400 && ownTree( $dir. '/outside' ) === $tree );
unlink( $own );
rename( $keep, $own );

echo "\nG. A block that brings looks\n";

$classic = ownFilesOf( __DIR__. '/fixtures/pool/seven-forms-header' );
$classicParts = array_filter( $classic, static fn( string $path ): bool => str_starts_with( $path, 'parts/' ), ARRAY_FILTER_USE_KEY );
ownRemove( $own );
ownPut( $own. '/looks-src', $classic );
[ $status, $body ] = ownCall( $appData, 'pool-duplicate', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'looks-src', 'names' => [ 'en_US' => 'Looks' ] ] );
$twin = ownFilesOf( $own. '/'. ( $body['key'] ?? 'none' ) );
check( 'a block with looks is duplicated with its looks: the copy has every file below parts/ the original has, byte for byte', $status === 200 && ( $body['key'] ?? '' ) === 'looks-src-2' && count( $classicParts ) === 10
	&& array_filter( $twin, static fn( string $path ): bool => str_starts_with( $path, 'parts/' ), ARRAY_FILTER_USE_KEY ) === $classicParts );
[ $status, $bytes ] = ownCall( $appData, 'pool-download' );
$read = ownRead( $bytes, 'pool' );
check( 'the file of the pool has the looks of the block: each file below parts/ of both blocks, in the form of a theme', $status === 200 && is_array( $read ) === true && array_filter( $read, static fn( string $path ): bool => str_starts_with( $path, 'looks-src/parts/' ), ARRAY_FILTER_USE_KEY ) !== []
	&& count( array_filter( $read, static fn( string $path ): bool => str_contains( $path, '/parts/' ) === true, ARRAY_FILTER_USE_KEY ) ) === 2 * count( $classicParts ) );

// A look the kernel refuses stops the file, with the block and the reason
ownPut( $own. '/looks-src', [ 'parts/header/looks/header-wrap.pill-menu.css' => "body { color: red; }\n" ] );
$before = ownTree( $dir );
[ $status, $body ] = ownCall( $appData, 'pool-download' );
check( 'a block whose look the kernel refuses stops the file: 400 theme-lab_block_invalid, with the block and the reason', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_invalid' && str_contains( (string) ( $body['params'][0] ?? '' ), 'looks-src: ' ) === true && str_contains( (string) ( $body['params'][0] ?? '' ), 'pill-menu' ) === true && ownTree( $dir ) === $before );
ownRemove( $own. '/looks-src' );
ownRemove( $own. '/looks-src-2' );
check( 'it ended without a warning after the looks', ninoWarnings() === [] );

// An account that builds and has no right of the lab
ninoUser( $appData, 'theme-only@example.com', [ Theme::PERM ] );
$before = ownTree( $dir );
$denied = [];

foreach( [
	'pool-copy'				=> [ 'block' => 'seed-hero', 'stamp' => Theme::stamp( $appData ), 'over' => true ],
	'pool-duplicate'	=> [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'del-header', 'names' => [ 'en_US' => 'x' ] ],
	'pool-remove'			=> [ 'block' => 'seed-hero' ],
	'pool-download'		=> [],
] as $action => $data ) {
	[ $status ] = ownCall( $appData, $action, $data );
	$denied[$action] = $status;
}

check( 'with the right of Theme alone the copy, the duplicate, the removal and the file are 403 and nothing is written', array_filter( $denied, static fn( int $status ): bool => $status !== 403 ) === [] && count( $denied ) === 4 && ownTree( $dir ) === $before );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

check( 'the activity log has a line for each of the four, in English, naming the block', array_map( static fn( string $action ): string => \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/'. $action, [ 'block' => 'x', 'kind' => 'own', 'key' => 'second' ] ), [ 'pool-copy', 'pool-duplicate', 'pool-remove', 'pool-download' ] )
	=== [ 'Copy block "x" to the block pool', 'Duplicate block "x" of the theme "second" in the block pool', 'Remove block "x" from the block pool', 'Download the block pool' ] );
check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $appData );

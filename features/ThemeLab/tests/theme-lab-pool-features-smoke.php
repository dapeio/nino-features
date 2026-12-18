<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-pool-features-smoke.php		Contract test for the blocks that features bring, as the block pool of the lab offers them: listed with the pool, drawn as a tile, taken into the working theme and - a block of the header
 *																			or the footer - made the standard form there, through the real actions of the panel and real requests of the website
 *
 *																			A. the offer: every block in the folder blocks/ of every installed feature, on or off, of every category, each told by its source and by its feature; the key several features bring is
 *																			   the block of the one the register takes it from; at most MOST blocks are listed and the others are counted; the sources and the blocks of the pool are the pool's
 *																			B. the picture of a tile: the block drawn as the pool draws its blocks, and a key or a source that is none refused
 *																			C. taking a block: a copy in the working theme under the key of the block, which only the feature holds, with its source in block.json and the name of the block, soft; the register lists the copy
 *																			   as a block of the theme and refuses the feature's block by its rank rule, and the block stays offered; a key the project, the working theme or a refused block holds is numbered; the same block
 *																			   taken a second time is a second copy, a form of a block the working theme has joins it as a variant; a block of a feature that is off is taken as well; the key requires of block.json is kept; the looks in parts/ are offered after the block is taken and taken one by one, and parts/ is copied nowhere
 *																			D. the copy is the header of the website after "standard form": the page shows its markup in a header; the footer the same; a block of the working theme that has the key of a
 *																			   feature's block displaces it in the register and the feature's block is still offered; the looks the working theme has are no more offered after a second take
 *																			   a page that carries a form of a block of a feature, with only the first form imported, opens in the Builder, tells the form as unknown and is saved
 *																			E. a feature that is off: its blocks are offered, and the ones that call a component of it are told as missing
 *																			E2. a block of a feature that requires a feature this run does not have: it is listed, its forms that call a component of that feature rest, and the others are drawn and taken
 *																			F. the right: every action asks for it and nothing is written without it
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-pool-features-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-pool-features-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

/** Copy a folder with everything in it */
function pfCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( (array) scandir( $from ) as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $from. '/'. $name ) === true ? pfCopy( $from. '/'. $name, $to. '/'. $name ) : copy( $from. '/'. $name, $to. '/'. $name );
}

/** Remove a folder this test made */
function pfRemove( string $dir ): void {

	foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false ? pfRemove( $dir. '/'. $name ) : unlink( $dir. '/'. $name );

	@rmdir( $dir );
}

// The features directory of this run: the features the lab asks for, the Menu, which brings a header and calls its own component, the Slider, which stays off, and the Hours, which are on and bring a block that requires a feature this run does not have
$features = sys_get_temp_dir(). '/nino-theme-lab-pool-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => pfRemove( $features ) );

foreach( [ 'Basis', 'Design', 'Theme', 'Builder', 'ThemeLab', 'Menu', 'Slider', 'Hours' ] as $name ) {
	pfCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );
	pfRemove( $features. '/'. $name. '/tests' );
}

// The delivered pool of this run is none: what the pool holds is held by the suites of the pool
pfRemove( $features. '/ThemeLab/pool' );

/** A feature of this run that brings blocks: its manifest, its class and the blocks, key => the files of the block, path below the folder => bytes */
function pfFeature( string $features, string $dir, string $key, array $requires, array $blocks ): void {

	mkdir( $features. '/'. $dir. '/blocks', 0755, true );
	file_put_contents( $features. '/'. $dir. '/feature.php', "<?php\nreturn [ 'key' => '". $key. "', 'name' => [ 'en_US' => 'Fixture ". $key. "', 'de_DE' => 'Testfeature ". $key. "' ], 'description' => [ 'en_US' => 'Brings blocks.', 'de_DE' => 'Bringt Blöcke.' ],\n"
		. "\t'manual' => [ 'shortcodes' => [], 'markup' => [], 'routes' => [], 'panel' => [], 'callbacks' => [], 'install' => [] ], 'category' => 'system', 'version' => '1.0.0', 'requires' => ". var_export( $requires, true ). ", 'nino' => '^2.0' ];\n" );
	file_put_contents( $features. '/'. $dir. '/'. $dir. '.php', "<?php\ndeclare(strict_types=1);\n\nnamespace Nino\\Modules {\n\n\tclass ". $dir. " {\n\t}\n}\n" );

	foreach( $blocks as $block => $files )
		foreach( $files as $path => $bytes ) {
			is_dir( dirname( $features. '/'. $dir. '/blocks/'. $block. '/'. $path ) ) === true || mkdir( dirname( $features. '/'. $dir. '/blocks/'. $block. '/'. $path ), 0755, true );
			file_put_contents( $features. '/'. $dir. '/blocks/'. $block. '/'. $path, $bytes );
		}
}

// Two features that are off bring blocks of their own: a block with looks in parts/, a block that names a feature in requires, and the same key twice - the feature that requires the other stands first in the folder and does not have it
$plain = [];

foreach( glob( $features. '/Basis/blocks/*/block.json' ) ?: [] as $json )
	if( $plain === [] && ( (array) json_decode( (string) file_get_contents( $json ), true ) )['category'] === 'content' )
		$plain = pfFilesOf( dirname( $json ) );

$needs = $plain;
$needs['block.json'] = (string) json_encode( [ 'requires' => [ 'basis' ] ] + (array) json_decode( $plain['block.json'], true ) );
$dup = static fn( string $name ): array => [ 'block.json' => (string) json_encode( [ 'name' => [ 'en_US' => $name, 'de_DE' => $name ] ] + (array) json_decode( $plain['block.json'], true ) ) ] + $plain;
// A block of a page that has a second form besides block.tpl, which a page can carry before anything is imported
$formOf = (string) array_key_first( (array) ( (array) json_decode( $plain['block.json'], true ) )['variants'] );

pfFeature( $features, 'Pffix', 'pf-fixture', [ 'basis' ], [ 'fx-form' => $plain, 'fx-parts' => pfFilesOf( __DIR__. '/fixtures/pool/seven-forms-header' ), 'fx-requires' => $needs, 'fx-dup' => $dup( 'Held by the feature that is required' ) ] );
pfFeature( $features, 'Pfa', 'pf-a', [ 'pf-fixture' ], [ 'fx-dup' => $dup( 'Given way by the feature that requires' ) ] );

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;

/** The next request: the register is read anew and the modules start */
function pfRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Navigation' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of a panel, as the workbench sends it */
function pfCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => 'en_US' ];
	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, 'theme-lab/'. $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** The whole answer to a request of the website */
function pfAnswer( array &$appData, string $uri ): array {

	$request = [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1' ];
	\Nino\Http::request( $appData, $request );
	\Nino\Http::response( $appData, $request );
	\Nino\Html::response( $appData, $request );

	return $request['/nino/http/response'];
}

/** The files of a folder, relative path => md5 (what the kernel keeps on its own is left out) */
function pfTree( string $base ): array {

	$tree = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && preg_match( '~/\\.|^/private/config\\.php$|^/private/data/cache/|/live/report\\.php$~', substr( $file->getPathname(), strlen( $base ) ) ) !== 1 )
			$tree[substr( $file->getPathname(), strlen( $base ) )] = md5_file( $file->getPathname() );

	ksort( $tree );

	return $tree;
}

/** The files of a block of a feature, path below its folder => bytes */
function pfFilesOf( string $base ): array {

	$files = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true )
			$files[substr( $file->getPathname(), strlen( $base ) + 1 )] = (string) file_get_contents( $file->getPathname() );

	ksort( $files );

	return $files;
}

$appData = ninoSandbox( 'theme-lab-pool-features' );
$dir = ninoSandboxDir( $appData );

foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
	is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab', 'menu', 'hours', 'pf-fixture', 'pf-a' ] as $key )
	if( \Nino\Features::activate( $appData, $key ) !== true )
		throw new \RuntimeException( 'cannot switch on '. $key );

pfRestart( $appData );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

// A page of the website: its scaffold - the project's own html-header and html-footer - draws the frames in [[header]] and [[footer]]
\Nino\Filesystem::putFileContent( $appData, '/templates/html-header.tpl', "<html><body>[[header]]\n" );
\Nino\Filesystem::putFileContent( $appData, '/templates/html-footer.tpl', "[[footer]]</body></html>\n" );
\Nino\Filesystem::putFileContent( $appData, '/templates/page-pf.tpl', "<!-- nino:template-name Pf -->\n[template /templates/html-header]\n<p>Page words</p>\n[template /templates/html-footer]\n" );
$appData['/nino/http/routes']['GET://pf'] = [ 'uri' => '/pf', 'body' => '[template /templates/page-pf]', 'navs' => [ 'main' => 98 ] ];
\Nino\AppData::writeContentData( $appData, [ '/nino/http/routes' ] );

$working = static function() use ( &$appData ): array { return Theme::current( $appData )['files']; };
$rowsOf = static function( array $list, string $kind ): array {

	$rows = [];

	foreach( $list['blocks'] ?? [] as $row )
		if( ( $row['source']['kind'] ?? '' ) === $kind )
			$rows[$row['key']] = $row;

	return $rows;
};

echo "A. The offer\n";

// What the folders hold: every block folder of every feature of this run, by key, with the keys of the features that bring it
$brought = [];
$manifests = [];

foreach( glob( $features. '/*/feature.php' ) ?: [] as $file ) {

	$manifest = include $file;
	$manifests[$manifest['key']] = $manifest;

	foreach( glob( dirname( $file ). '/blocks/*/block.json' ) ?: [] as $json )
		$brought[basename( dirname( $json ) )][] = $manifest['key'];
}

ksort( $brought );

$before = pfTree( $dir );
[ $status, $list ] = pfCall( $appData, 'pool-list' );
$offered = $rowsOf( $list, 'features' );
$sources = array_column( $list['sources'] ?? [], null, 'key' );
ksort( $offered );
check( 'every block in a folder blocks/ of every feature is offered, by key, whatever its category and whether its feature is on or off, each told by its source', $status === 200 && array_keys( $offered ) === array_keys( $brought )
	&& array_unique( array_column( array_column( $offered, 'source' ), 'key' ) ) === [ 'features' ] && array_filter( $offered, static fn( array $row ): bool => $row['own'] !== false || $row['covers'] !== false ) === [] );
check( '...the offer has blocks of the page and of the header and the footer', array_unique( array_column( $offered, 'side' ) ) !== [] && array_diff( [ 'page', 'header', 'footer' ], array_column( $offered, 'side' ) ) === [] );
check( '...each row says its feature: the key and the name the feature has', array_filter( $offered, static fn( array $row ): bool => in_array( $row['feature']['key'] ?? '', $brought[$row['key']], true ) === false || in_array( $row['feature']['name'] ?? '', $manifests[$row['feature']['key']]['name'], true ) === false || $row['feature']['name'] === '' ) === [] );
check( '...the key two features bring is listed once, as the block of the one the register takes it from: the feature that is required, though the other stands first in the folder', count( $brought['fx-dup'] ?? [] ) === 2 && ( $offered['fx-dup']['feature']['key'] ?? '' ) === \Nino\Features::winner( $appData, $brought['fx-dup'] ) && ( $offered['fx-dup']['feature']['key'] ?? '' ) === 'pf-fixture'
	&& count( array_filter( $list['blocks'], static fn( array $row ): bool => $row['key'] === 'fx-dup' ) ) === 1 );
check( 'the source of the blocks of the features is among the sources, after the pool and before the themes, with the name in the language and as many blocks as it has rows', array_keys( $sources ) === [ 'pool', 'features', 'nino' ] && ( $sources['features']['kind'] ?? '' ) === 'features' && ( $sources['features']['count'] ?? -1 ) === count( $offered )
	&& ( $sources['features']['more'] ?? -1 ) === 0 && ( $sources['features']['failed'] ?? null ) === false && ( $sources['features']['name'] ?? '' ) !== '' && $sources['features']['name'] !== $sources['pool']['name'] && ( $sources['features']['version'] ?? '' ) === ( $sources['pool']['version'] ?? 'x' ) );
check( 'the pool is the pool\'s: no block of it is of the features', $rowsOf( $list, 'pool' ) === [] && ( $sources['pool']['count'] ?? -1 ) === 0 );
check( 'looking changed nothing on the disk of the project', pfTree( $dir ) === $before && \Nino\Modules\Theme\States::ids( $appData ) === [] );
$origins = array_map( static fn( array $block ): string => $block['origin'], array_intersect_key( \Nino\Blocks::all( $appData ), $offered ) );
check( 'a block of a feature that is on is listed by the register as the block of the feature the offer names, the key two features bring included', $origins !== [] && array_filter( $origins, static fn( string $origin, string $key ): bool => $origin !== $offered[$key]['feature']['key'], ARRAY_FILTER_USE_BOTH ) === [] && isset( $origins['fx-dup'] ) === true );

// A block of a feature that is off is offered and says which feature it needs that is off: the ones that call a component of it
$offWith = array_filter( $offered, static fn( array $row ): bool => ( $row['feature']['key'] ?? '' ) === 'slider' );
$needsOff = array_filter( $offWith, static fn( array $row ): bool => array_filter( (array) ( $row['forms'] ?? [] ), static fn( array $form ): bool => in_array( 'slider', array_column( (array) ( $form['missing'] ?? [] ), 'key' ), true ) === true ) !== [] );
check( 'the blocks of the Slider, which is off, are offered, and the one that calls its component says that its form needs it', \Nino\Features::get( $appData, 'slider' )['active'] === false && $offWith !== [] && $needsOff !== [] && array_filter( $offWith, static fn( array $row ): bool => $row['reason'] !== '' ) === [] );

// More blocks than the pool lists: the features that bring them are read to the most the pool reads, and the others are counted
pfFeature( $features, 'Pfmany', 'pf-many', [ 'basis' ], [] );

for( $at = 0; $at < ThemeLab\BlockPool::MOST + 5; $at++ )
	foreach( [ 'block.json' => (string) json_encode( [ 'name' => [ 'en_US' => 'Many', 'de_DE' => 'Viele' ], 'category' => 'content', 'rank' => 1, 'images' => new \stdClass() ] ), 'block.tpl' => $plain['block.tpl'] ] as $name => $bytes ) {
		is_dir( $features. '/Pfmany/blocks/many-'. $at ) === true || mkdir( $features. '/Pfmany/blocks/many-'. $at, 0755, true );
		file_put_contents( $features. '/Pfmany/blocks/many-'. $at. '/'. $name, $bytes );
	}

unset( $appData['./nino/features/all'] );
[ , $many ] = pfCall( $appData, 'pool-list' );
$manySource = array_column( $many['sources'] ?? [], null, 'key' )['features'] ?? [];
check( 'blocks beyond the most the pool reads are not listed and are counted: MOST rows and the others in more, the same as the pool says it', ( $manySource['count'] ?? -1 ) === ThemeLab\BlockPool::MOST && count( $rowsOf( $many, 'features' ) ) === ThemeLab\BlockPool::MOST
	&& ( $manySource['more'] ?? -1 ) === count( $brought ) + ThemeLab\BlockPool::MOST + 5 - ThemeLab\BlockPool::MOST );
pfRemove( $features. '/Pfmany' );
unset( $appData['./nino/features/all'] );

echo "\nB. The picture of a tile\n";

[ $status, $tile ] = pfCall( $appData, 'pool-tile', [ 'kind' => 'features', 'key' => 'features', 'block' => 'menu-header', 'variant' => '', 'token' => '' ] );
check( 'a block of a feature has a tile like a block of the pool: a draft with a token', $status === 200 && ( $tile['state'] ?? '' ) === 'ok' && is_string( $tile['token'] ?? null ) === true && $tile['token'] !== '' );
$pageBlock = (string) array_key_first( array_filter( $offered, static fn( array $row ): bool => $row['side'] === 'page' && $row['reason'] === '' && array_filter( (array) ( $row['forms'] ?? [] ), static fn( array $form ): bool => ( $form['missing'] ?? [] ) !== [] ) === [] ) );
[ $status, $page ] = pfCall( $appData, 'pool-tile', [ 'kind' => 'features', 'key' => 'features', 'block' => $pageBlock, 'variant' => '' ] );
check( 'a block of a page has a tile as well: the folder is read, whatever the category', $pageBlock !== '' && $status === 200 && ( $page['state'] ?? '' ) === 'ok' && is_string( $page['token'] ?? null ) === true );
$needsSlider = (string) array_key_first( $needsOff );
[ $status, $off ] = pfCall( $appData, 'pool-tile', [ 'kind' => 'features', 'key' => 'features', 'block' => $needsSlider, 'variant' => (string) ( array_column( (array) ( $needsOff[$needsSlider]['forms'] ?? [] ), 'key' )[0] ?? '' ) ] );
check( 'a block that calls a component of a feature that is off has no draft: the answer says off', $status === 200 && $off === [ 'state' => 'off' ] );
[ $status, $none ] = pfCall( $appData, 'pool-tile', [ 'kind' => 'features', 'key' => 'features', 'block' => 'nothing-of-that', 'variant' => '' ] );
check( 'a block no feature brings is no block of the features: 404, theme-lab_take_block', $status === 404 && ( $none['code'] ?? '' ) === 'theme-lab_take_block' );
[ $status, $none ] = pfCall( $appData, 'pool-tile', [ 'kind' => 'features', 'key' => 'pool', 'block' => 'menu-header', 'variant' => '' ] );
check( 'a key of the source that is none: 404', $status === 404 && ( $none['code'] ?? '' ) === 'theme-lab_take_block' );
[ $status, $none ] = pfCall( $appData, 'pool-tile', [ 'kind' => 'features', 'key' => 'features', 'block' => '../menu-header', 'variant' => '' ] );
check( 'a key of a block that is a path is no block: 400', $status === 400 && pfTree( $dir ) === $before );

echo "\nC. Taking a block\n";

$stamp = Theme::stamp( $appData );
[ $status, $taken ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'menu-header', 'stamp' => $stamp ] );
$copy = (string) ( $taken['as'] ?? '' );
$files = array_filter( $working(), static fn( string $path ): bool => str_starts_with( $path, 'blocks/'. $copy. '/' ), ARRAY_FILTER_USE_KEY );
$origin = pfFilesOf( $features. '/Menu/blocks/menu-header' );
check( 'a block of a feature is taken, with no form named: 200, soft - no state is kept -, under the key of the block, which only the feature holds', $status === 200 && $copy === 'menu-header' && \Nino\Modules\Theme\States::ids( $appData ) === [] );
$inside = array_combine( array_map( static fn( string $path ): string => substr( $path, strlen( 'blocks/'. $copy. '/' ) ), array_keys( $files ) ), $files );
ksort( $inside );
check( '...the copy has the files of the block, byte for byte but for block.json, which says where the copy comes from', array_map( static fn( string $bytes ): mixed => json_decode( $bytes, true ) ?? $bytes, array_diff_key( $inside, [ 'block.json' => 1 ] ) ) === array_map( static fn( string $bytes ): mixed => json_decode( $bytes, true ) ?? $bytes, array_diff_key( $origin, [ 'block.json' => 1 ] ) ) && array_keys( $inside ) === array_keys( $origin )
	&& ( json_decode( $inside['block.json'] ?? '', true )['source']['theme'] ?? '' ) === 'theme-lab' && ( json_decode( $inside['block.json'] ?? '', true )['category'] ?? '' ) === 'header' );
$all = \Nino\Blocks::all( $appData );
check( '...block.json names the block of the features as the source: the name of that source, in both languages, and the version of the lab', ( json_decode( $inside['block.json'] ?? '', true )['source']['name'] ?? [] ) === [ 'en_US' => 'Blocks of features', 'de_DE' => 'Blöcke der Features' ]
	&& ( json_decode( $inside['block.json'] ?? '', true )['source']['version'] ?? '' ) === \Nino\Features::get( $appData, 'theme-lab' )['version'] );
check( '...the register lists the copy as the block of the theme under that key, and the block of the feature is refused by the rank rule of the kernel', ( $all[$copy]['origin'] ?? '' ) === 'theme' && ( $all[$copy]['category'] ?? '' ) === 'header' && ( $all[$copy]['side'] ?? '' ) === 'header' && ( $all[$copy]['missing'] ?? [ 'x' ] ) === []
	&& preg_match( '~^the key is the one of the block of "theme" already$~D', (string) ( \Nino\Blocks::rejected( $appData )['menu/'. $copy] ?? '' ) ) === 1 );
$nameOf = static fn( string $bytes ): mixed => ( json_decode( $bytes, true ) ?? [] )['name'] ?? null;
check( '...the copy has the name of the block of the feature, with no number: the only block that holds the name is the one the copy displaces', $nameOf( (string) ( $inside['block.json'] ?? '' ) ) !== null && $nameOf( (string) ( $inside['block.json'] ?? '' ) ) === $nameOf( (string) ( $origin['block.json'] ?? '' ) )
	&& ( $all[$copy]['name'] ?? null ) === $nameOf( (string) ( $origin['block.json'] ?? '' ) ) );
[ , $offeredAfter ] = pfCall( $appData, 'pool-list' );
check( '...the block of the feature is offered all the same, with its feature', ( $rowsOf( $offeredAfter, 'features' )[$copy]['feature']['key'] ?? '' ) === 'menu' && array_keys( $rowsOf( $offeredAfter, 'features' ) ) === array_keys( $offered ) );
[ , $listed ] = pfCall( $appData, 'block-list' );
check( '...the lab lists the copy among the blocks of the working theme', in_array( $copy, array_column( $listed['blocks'] ?? [], 'key' ), true ) === true );

[ $status, $second ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'menu-header', 'stamp' => Theme::stamp( $appData ) ] );
check( 'the same block taken a second time, with no form named, is a second copy under the next free key, since the working theme holds the key', $status === 200 && ( $second['as'] ?? '' ) === 'menu-header-2' && isset( $working()['blocks/menu-header-2/block.tpl'] ) === true && isset( $working()['blocks/menu-header/block.tpl'] ) === true );

// Forms: the working theme has a block of the key, so that the form of the feature's block joins it as a variant, under the next free name, and makes no copy
[ $status, $forms ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'menu-header', 'forms' => [ '' ], 'stamp' => Theme::stamp( $appData ) ] );
$formsCopy = array_filter( $working(), static fn( string $path ): bool => str_starts_with( $path, 'blocks/menu-header-3/' ), ARRAY_FILTER_USE_KEY );
$joinedAs = (string) ( $forms['forms'][0]['as'] ?? '' );
check( 'the form of a block of a feature that is named by \'\' joins the block of the working theme that has its key: a variant under the name the answer says, no copy under another key', $status === 200 && ( $forms['as'] ?? '' ) === 'menu-header' && ( $forms['joined'] ?? null ) === true && $joinedAs !== '' && count( $forms['forms'] ?? [] ) === 1
	&& isset( $working()['blocks/menu-header/variants/'. $joinedAs. '.tpl'] ) === true && $formsCopy === [] );
// The window of the lab sends the forms it ticks: a block of a feature taken by its forms keeps its key as well, and a second take of a form joins it as a variant, with no second copy
[ $status, $lineFirst ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'header-line', 'forms' => [ '' ], 'stamp' => Theme::stamp( $appData ) ] );
[ $joinedStatus, $lineSecond ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'header-line', 'forms' => [ '' ], 'stamp' => Theme::stamp( $appData ) ] );
check( 'a block of a feature taken by its forms keeps its key, and the second take of its form joins that block as a variant: no key with a number', $status === 200 && ( $lineFirst['as'] ?? '' ) === 'header-line' && ( $lineFirst['joined'] ?? null ) === false && $joinedStatus === 200 && ( $lineSecond['as'] ?? '' ) === 'header-line'
	&& ( $lineSecond['joined'] ?? null ) === true && isset( $working()['blocks/header-line/variants/'. ( $lineSecond['forms'][0]['as'] ?? '-' ). '.tpl'] ) === true && array_filter( array_keys( $working() ), static fn( string $path ): bool => str_starts_with( $path, 'blocks/header-line-' ) === true ) === [] );
[ $status, $none ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'menu-header', 'forms' => [ 'slim' ], 'stamp' => Theme::stamp( $appData ) ] );
[ $emptyStatus, $empty ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'menu-header', 'forms' => [], 'stamp' => Theme::stamp( $appData ) ] );
check( 'a form the block of the feature has not is 404 theme-lab_block_variant_unknown and an empty list of forms 400 theme-lab_block_forms, and nothing is written', $status === 404 && ( $none['code'] ?? '' ) === 'theme-lab_block_variant_unknown' && $emptyStatus === 400 && ( $empty['code'] ?? '' ) === 'theme-lab_block_forms'
	&& isset( $working()['blocks/menu-header-3/block.tpl'] ) === false );

[ $status, $kept ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'menu-header', 'stamp' => $stamp ] );
check( 'a stamp that is not the working theme\'s is 409 theme-lab_changed', $status === 409 && ( $kept['code'] ?? '' ) === 'theme-lab_changed' );
[ $status, $kept ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'nothing-of-that', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a block no feature brings is 404 theme-lab_take_block, and nothing is written', $status === 404 && ( $kept['code'] ?? '' ) === 'theme-lab_take_block' && array_filter( array_keys( $working() ), static fn( string $path ): bool => str_contains( $path, 'nothing-of-that' ) === true ) === [] );
[ $status, $pageTaken ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => $pageBlock, 'stamp' => Theme::stamp( $appData ) ] );
check( 'a block of a page is taken like one of a frame: 200, soft, a copy with the files of the block - under its key, which two features hold and the one the register takes it from lists', $status === 200 && ( $pageTaken['as'] ?? '' ) === $pageBlock && count( $brought[$pageBlock] ?? [] ) === 2 && isset( $working()['blocks/'. $pageTaken['as']. '/block.tpl'] ) === true && \Nino\Modules\Theme\States::ids( $appData ) === [] );

// Duplicate: a block of the features into the own pool, under a key the pool and the register hold none of
$ownPool = $dir. '/private/data/theme-lab/pool';
[ $status, $made ] = pfCall( $appData, 'pool-duplicate', [ 'kind' => 'features', 'key' => 'features', 'block' => 'header-line', 'names' => [ 'en_US' => 'My line', 'de_DE' => 'Meine Zeile' ] ] );
$dupKey = (string) ( $made['key'] ?? '' );
$dup = pfFilesOf( $ownPool. '/'. $dupKey );
$dupJson = (array) json_decode( $dup['block.json'] ?? '', true );
check( 'a block of the features is duplicated into the own pool: 200, a key of its own, the files of the block there with the names the request gave and the block of the features as the source', $status === 200 && $dupKey !== '' && $dupKey !== 'header-line' && isset( $dup['block.tpl'] ) === true
	&& ( $dupJson['name'] ?? [] ) === [ 'de_DE' => 'Meine Zeile', 'en_US' => 'My line' ] && ( $dupJson['source']['name'] ?? [] ) === [ 'en_US' => 'Blocks of features', 'de_DE' => 'Blöcke der Features' ] );
[ , $list ] = pfCall( $appData, 'pool-list' );
check( '...the pool lists it as an own block, and the blocks of the features are as they were', ( $rowsOf( $list, 'pool' )[$dupKey]['own'] ?? null ) === true && array_keys( $rowsOf( $list, 'features' ) ) === array_keys( $offered ) );
[ $status, $none ] = pfCall( $appData, 'pool-duplicate', [ 'kind' => 'features', 'key' => 'pool', 'block' => 'header-line', 'names' => [ 'en_US' => 'X' ] ] );
check( 'a source that is none duplicates nothing: 404', $status === 404 && ( $none['code'] ?? '' ) === 'theme-lab_take_block' );

echo "\nC2. A block of a feature that is off, one that names a feature in requires, one that is displaced by its copy, one that brings looks\n";

// A block of a feature that is off is taken as every block is: the copy is a block of the theme that rests
[ $status, $rested ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => $needsSlider, 'stamp' => Theme::stamp( $appData ) ] );
$restKey = (string) ( $rested['as'] ?? '' );
$all = \Nino\Blocks::all( $appData );
check( 'a block of a feature that is off is taken like any other: 200, soft, a copy with the files of the block, which the register lists as a block of the theme that needs the feature', $status === 200 && $restKey !== '' && isset( $working()['blocks/'. $restKey. '/block.tpl'] ) === true && \Nino\Modules\Theme\States::ids( $appData ) === []
	&& ( $all[$restKey]['origin'] ?? '' ) === 'theme' && in_array( 'slider', (array) ( $all[$restKey]['missing'] ?? [] ), true ) === true );

// The key two features bring is taken from the feature the offer names
[ $status, $dupTaken ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'fx-dup', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a block that two features bring is taken from the one the offer names: the copy is named after its block, not after the other one', $status === 200 && str_starts_with( (string) ( json_decode( (string) ( $working()['blocks/'. ( $dupTaken['as'] ?? '-' ). '/block.json'] ?? '' ), true )['name']['en_US'] ?? '' ), json_decode( pfFilesOf( $features. '/Pffix/blocks/fx-dup' )['block.json'], true )['name']['en_US'] ) === true );

// requires of block.json stays in the copy, whole block and forms alike
[ $formsStatus, $keptForms ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'fx-requires', 'forms' => [ '' ], 'stamp' => Theme::stamp( $appData ) ] );
[ $status, $kept ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'fx-requires', 'stamp' => Theme::stamp( $appData ) ] );
$requiresOf = static fn( string $block ): mixed => ( json_decode( (string) ( $working()['blocks/'. $block. '/block.json'] ?? '' ), true ) ?? [] )['requires'] ?? null;
check( 'the key requires of the block.json of a block of a feature is in the copy, taken whole and taken by its forms', $status === 200 && $formsStatus === 200 && ( json_decode( $needs['block.json'], true )['requires'] ?? [] ) !== [] && $requiresOf( (string) $kept['as'] ) === json_decode( $needs['block.json'], true )['requires']
	&& $requiresOf( (string) $keptForms['as'] ) === json_decode( $needs['block.json'], true )['requires'] && $kept['as'] !== $keptForms['as'] );

// Looks in parts/: the block is taken without them, and they are offered after it, to take one by one
$parts = pfFilesOf( __DIR__. '/fixtures/pool/seven-forms-header' );
[ $status, $withParts ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'fx-parts', 'stamp' => Theme::stamp( $appData ) ] );
$partsAs = (string) ( $withParts['as'] ?? '' );
$looks = array_combine( array_map( static fn( array $look ): string => $look['component']. '.'. $look['look'], (array) ( $withParts['looks'] ?? [] ) ), (array) ( $withParts['looks'] ?? [] ) );
$partJson = (array) json_decode( $parts['parts/header/part.json'], true );
$copied = array_map( static fn( string $path ): string => substr( $path, strlen( 'blocks/'. $partsAs. '/' ) ), array_keys( array_filter( $working(), static fn( string $path ): bool => str_starts_with( $path, 'blocks/'. $partsAs. '/' ), ARRAY_FILTER_USE_KEY ) ) );
$below = array_values( array_filter( array_keys( $parts ), static fn( string $path ): bool => str_starts_with( $path, 'parts/' ) === false ) );
sort( $copied );
sort( $below );
check( 'a block that has parts/ is taken without them: the copy has the other files of the block below blocks/<key>/, no file of parts/ - and the working theme has none of them either', $status === 200 && $partsAs !== '' && $below !== [] && $copied === $below && array_filter( array_keys( $parts ), static fn( string $path ): bool => str_starts_with( $path, 'parts/' ) === true ) !== []
	&& array_filter( array_keys( $working() ), static fn( string $path ): bool => str_contains( $path, '/parts/' ) === true || ( str_starts_with( $path, 'parts/header/looks/' ) === true && isset( $parts[$path] ) === true ) ) === [] );
$fetchable = array_filter( (array) ( $withParts['looks'] ?? [] ), static fn( array $one ): bool => $one['fetch'] === true );
check( '...the answer offers the looks of its parts, each with its group, and none that the working theme has', $fetchable !== [] && array_filter( $fetchable, static fn( array $one ): bool => isset( $partJson['looks'][$one['component']][$one['look']] ) === false || $one['group'] !== 'header' ) === []
	&& array_filter( (array) $withParts['looks'], static fn( array $one ): bool => ( $one['have'] ?? false ) === true ) === [] );

// The forms of a block that has parts/: the copy is made of the forms that are named, and parts/ is no file of it; the looks that are offered are those the templates of the forms name
[ $status, $formsTaken ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'fx-parts', 'forms' => [ 'floating' ], 'stamp' => Theme::stamp( $appData ) ] );
$formsAs = (string) ( $formsTaken['as'] ?? '' );
$formsLooks = (array) ( $formsTaken['looks'] ?? [] );
check( 'taking a form of a block that has parts/ puts that form to the copy the working theme has, as a variant with no file of parts/, and offers the looks its template names and no other of the block\'s parts', $status === 200 && $formsAs === $partsAs && ( $formsTaken['joined'] ?? null ) === true && count( $formsLooks ) > 0 && count( $formsLooks ) < count( $fetchable ) && array_filter( $formsLooks, static fn( array $look ): bool => $look['named'] !== true ) === []
	&& array_filter( array_keys( $working() ), static fn( string $path ): bool => str_starts_with( $path, 'blocks/'. $formsAs. '/parts/' ) === true ) === [] && isset( $working()['blocks/'. $formsAs. '/variants/'. ( $formsTaken['forms'][0]['as'] ?? '-' ). '.tpl'] ) === true );

$one = (array) reset( $fetchable );
$path = 'parts/'. $one['group']. '/looks/'. $one['component']. '.'. $one['look']. '.css';
[ $status, $tookLook ] = pfCall( $appData, 'take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'fx-parts', 'group' => $one['group'], 'component' => $one['component'], 'look' => $one['look'], 'stamp' => Theme::stamp( $appData ) ] );
$themePart = (array) json_decode( (string) ( $working()['parts/'. $one['group']. '/part.json'] ?? '' ), true );
check( 'a look of the block is taken into the working theme by its words: its css and its entry in part.json, soft, with the blocks of the features as its source', $status === 200 && ( $working()[$path] ?? '' ) === $parts[$path] && isset( $themePart['looks'][$one['component']][$one['look']] ) === true
	&& ( $themePart['looks'][$one['component']][$one['look']]['source']['theme'] ?? '' ) === 'theme-lab' && ( $tookLook['taken']['source']['key'] ?? '' ) === 'features' && \Nino\Modules\Theme\States::ids( $appData ) === [] );
check( '...the look says its source as the list names it: the name of the source of the blocks of the features, in part.json in both languages and in the answer in the language of the session, and not the name of the pool', ( $sources['features']['name'] ?? '' ) !== '' && ( $tookLook['taken']['source']['name'] ?? '' ) === $sources['features']['name']
	&& ( $themePart['looks'][$one['component']][$one['look']]['source']['name'] ?? [] ) === ThemeLab\BlockPool::featuresSource( $appData )['name'] && ( $themePart['looks'][$one['component']][$one['look']]['source']['name'] ?? [] ) !== ThemeLab\BlockPool::source( $appData )['name'] );

[ $status, $none ] = pfCall( $appData, 'take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'nothing-of-that', 'group' => $one['group'], 'component' => $one['component'], 'look' => $one['look'], 'stamp' => Theme::stamp( $appData ) ] );
[ $otherStatus ] = pfCall( $appData, 'take', [ 'kind' => 'features', 'key' => 'pool', 'block' => 'fx-parts', 'group' => $one['group'], 'component' => $one['component'], 'look' => 'nothing-of-that', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a look of a block no feature brings, and a look the block does not bring, are refused', $status >= 400 && $otherStatus >= 400 );

echo "\nD. The copy is the header of the website\n";

[ $status, $made ] = pfCall( $appData, 'variant-standard', [ 'key' => $copy, 'variant' => '', 'stamp' => Theme::stamp( $appData ) ] );
$info = (array) json_decode( $working()['theme.json'] ?? '', true );
$tpl = (string) file_get_contents( $dir. '/private/templates/frame-header.tpl' );
check( 'the copy is made the standard form: theme.json names it as the header and the template of the header is its block.tpl', $status === 200 && ( $info['frames']['header'] ?? '' ) === $copy && $tpl === ( $working()['blocks/'. $copy. '/block.tpl'] ?? null ) && str_contains( $tpl, '[menu]' ) === true );

\Nino\Blocks::forget( $appData );
$page = pfAnswer( $appData, '/pf' );
$html = (string) ( $page['body'] ?? '' );
check( 'the website draws the header of the copy: the header of the block, with its root id, its logo and no header of the theme', preg_match( '~<body><header id="menu-header" class="header-wrap header-wrap--sticky">.*<a class="header-logo".*</header>~s', $html ) === 1 );

[ , $second ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'footer-columns', 'stamp' => Theme::stamp( $appData ) ] );
$foot = (string) ( $second['as'] ?? '' );
pfCall( $appData, 'variant-standard', [ 'key' => $foot, 'variant' => '', 'stamp' => Theme::stamp( $appData ) ] );
\Nino\Blocks::forget( $appData );
$html = (string) ( pfAnswer( $appData, '/pf' )['body'] ?? '' );
check( 'a footer of a feature the same: taken and made the standard form, the website draws a footer with its markup', $foot === 'footer-columns' && preg_match( '~<footer[^>]*>.*footer-legal~s', $html ) === 1 && ( (array) json_decode( $working()['theme.json'] ?? '', true ) )['frames']['footer'] === $foot );

echo "\nD2. A block that the working theme has a copy of under its own key, and the looks of a block that was taken\n";

// What an import leaves behind: a block of the working theme of the key of the feature's block, which displaces it in the register. The block stays offered: the offer is read from the folders
$stamp = Theme::stamp( $appData );
Theme::write( $appData, array_combine( array_map( static fn( string $path ): string => 'blocks/fx-requires/'. $path, array_keys( $needs ) ), array_values( $needs ) ), $stamp );
\Nino\Blocks::forget( $appData );
[ , $listed ] = pfCall( $appData, 'pool-list' );
check( 'a block of the working theme that has the key of a block of a feature displaces it in the register, and the block of the feature is offered all the same, with its feature', ( \Nino\Blocks::all( $appData )['fx-requires']['origin'] ?? '' ) === 'theme' && array_keys( $rowsOf( $listed, 'features' ) ) === array_keys( $offered )
	&& ( $rowsOf( $listed, 'features' )['fx-requires']['feature']['key'] ?? '' ) === 'pf-fixture' );
[ $status, $retaken ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'fx-requires', 'stamp' => Theme::stamp( $appData ) ] );
check( '...and it can be taken once more', $status === 200 && ( $retaken['as'] ?? '' ) !== '' && isset( $working()['blocks/'. $retaken['as']. '/block.tpl'] ) === true );

pfRestart( $appData );
[ , $second ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'fx-parts', 'stamp' => Theme::stamp( $appData ) ] );
$secondLooks = array_combine( array_map( static fn( array $look ): string => $look['component']. '.'. $look['look'], (array) ( $second['looks'] ?? [] ) ), (array) ( $second['looks'] ?? [] ) );
check( 'the block taken once more does not offer the look the working theme has already, and offers the others', isset( $secondLooks[$one['component']. '.'. $one['look']] ) === false && count( $secondLooks ) === count( $looks ) - 1);

echo "\nD3. A page that carries the second form of a block, with only the first form imported\n";

\Nino\Filesystem::putFileContent( $appData, '/templates/page-fx.tpl', str_replace( '[template /templates/html-footer]', '', "<!-- nino:template-name Fx -->\n[template /templates/html-header]\n" ). preg_replace( '~^\[section-wrap id="[^"]*"~', '[section-wrap id="fx" block="fx-form" variant="'. $formOf. '"', trim( $plain['block.tpl'] ) ). "\n[template /templates/html-footer]\n" );
$appData['/nino/http/routes']['GET://fx'] = [ 'uri' => '/fx', 'body' => '[template /templates/page-fx]', 'navs' => [ 'main' => 97 ] ];
\Nino\AppData::writeContentData( $appData, [ '/nino/http/routes' ] );
pfRestart( $appData );
[ $status, $formTaken ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'fx-form', 'forms' => [ '' ], 'stamp' => Theme::stamp( $appData ) ] );
check( 'the first form of a block of a feature that has two is taken by itself: the block keeps its key, and the working theme has no variant of it', $status === 200 && ( $formTaken['as'] ?? '' ) === 'fx-form' && isset( $working()['blocks/fx-form/block.tpl'] ) === true && array_filter( array_keys( $working() ), static fn( string $path ): bool => str_starts_with( $path, 'blocks/fx-form/variants/' ) === true ) === [] );

ninoUser( $appData, 'builder@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*' ] );
[ $status, $open ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'template' => 'page-fx', 'locale' => 'en_US' ], 'builder/open' );
$told = array_values( array_filter( (array) ( $open['variants'] ?? [] ), static fn( array $entry ): bool => ( $entry['key'] ?? '' ) === 'fx-form' ) );
check( 'the page opens in the Builder, and it tells the block of the page and the form it carries, which the working theme does not have, as one that is unknown', $status === 200 && count( $told ) === 1 && ( $told[0]['state'] ?? '' ) === 'block' && ( $told[0]['current'] ?? '' ) === $formOf && ( $told[0]['unknown'] ?? false ) === true );
[ $status, $saved ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'template' => 'page-fx', 'locale' => 'en_US', 'tree' => $open['tree'] ?? [], 'texts' => [], 'base' => $open['stamp'] ?? '' ], 'builder/save' );
check( '...and it is saved as it is: 200, and the section still carries the form it was made with', $status === 200 && str_contains( (string) \Nino\Filesystem::getFileContent( $appData, '/templates/page-fx.tpl', '' ), 'variant="'. $formOf. '"' ) === true );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

echo "\nE. A feature that is off\n";

\Nino\Features::deactivate( $appData, 'menu' );
\Nino\Blocks::forget( $appData );

// The components of the feature that went off are not registered in the next request
foreach( [ \Nino\Components::REGISTRY, \Nino\Components::OWNERS, \Nino\Components::GROUPS, './nino/features/listed', './nino/features/all', './nino/blocks/state', './nino/blocks/absent' ] as $held )
	unset( $appData[$held] );

pfRestart( $appData );
[ , $list ] = pfCall( $appData, 'pool-list' );
$menuOff = $rowsOf( $list, 'features' );
check( 'the block of a feature that went off is offered, as every other block is', array_keys( $menuOff ) === array_keys( $offered ) && ( $menuOff['menu-header']['feature']['key'] ?? '' ) === 'menu' && ( $menuOff['menu-header']['reason'] ?? 'x' ) === '' );
check( '...its form says that it needs the feature, and the other blocks of the features that are on are as they were', array_unique( array_column( array_column( array_column( (array) ( $menuOff['menu-header']['forms'] ?? [] ), 'missing' ), 0 ), 'key' ) ) === [ 'menu' ]
	&& array_filter( $menuOff, static fn( array $row, string $key ): bool => $key !== 'menu-header' && $row['feature']['key'] !== 'slider' && $row['forms'] !== ( $offered[$key]['forms'] ), ARRAY_FILTER_USE_BOTH ) === [] );

echo "\nE2. A block of a feature that requires a feature that was never switched on\n";

// The Hours are on, and the feature their block requires has no folder in this run: the block is listed, a form that calls a component of that feature rests - its tile says off, the list says what it
// misses - and a form that calls none is drawn and taken. Which blocks these are is read from the folders: the block of a feature of this run whose block.json requires a feature this run does not have
$strayed = [];

foreach( array_keys( $offered ) as $key ) {

	$json = (array) json_decode( (string) @file_get_contents( (string) ( glob( $features. '/*/blocks/'. $key. '/block.json' )[0] ?? '' ) ), true );

	if( array_diff( (array) ( $json['requires'] ?? [] ), array_keys( $manifests ) ) !== [] )
		$strayed[$key] = $json;
}

check( 'a block of a feature that is on requires a feature that is not in this run, so there is one to rest', $strayed !== [] );

$containers = array_keys( \Nino\Components::containers( $appData ) );

foreach( $strayed as $key => $json ) {

	$base = dirname( (string) glob( $features. '/*/blocks/'. $key. '/block.json' )[0] );
	$forms = [ '' => (string) file_get_contents( $base. '/block.tpl' ) ];

	foreach( array_keys( (array) ( $json['variants'] ?? [] ) ) as $form )
		$forms[(string) $form] = (string) file_get_contents( $base. '/variants/'. $form. '.tpl' );

	// The forms that call a name no component of this run answers to are the ones that rest
	$rest = [];

	foreach( $forms as $form => $source ) {
		preg_match_all( '/\[([a-z][a-z0-9-]*)(?=[\s\]])/', $source, $called );
		$rest[(string) $form] = array_diff( array_unique( $called[1] ), $containers ) !== [];
	}

	$told = array_column( (array) ( $rowsOf( $list, 'features' )[$key]['forms'] ?? [] ), null, 'key' );
	$wrong = [];

	foreach( $rest as $form => $rests ) {

		[ $tileStatus, $tile ] = pfCall( $appData, 'pool-tile', [ 'kind' => 'features', 'key' => 'features', 'block' => $key, 'variant' => (string) $form, 'token' => '' ] );

		if( $tileStatus !== 200 || ( $tile['state'] ?? '' ) !== ( $rests === true ? 'off' : 'ok' ) || ( ( $told[(string) $form]['missing'] ?? null ) !== [] ) !== $rests )
			$wrong[] = '"'. $form. '" '. json_encode( [ $tileStatus, $tile['state'] ?? null, $told[(string) $form]['missing'] ?? null ] );
	}

	check( $key. ' is listed without a reason, and a form that calls a component of the feature that is not there says that it misses it and has a tile that says off, while the others miss nothing and are drawn'. ( $wrong !== [] ? ' - NOT: '. implode( ', ', $wrong ) : '' ),
		( $rowsOf( $list, 'features' )[$key]['reason'] ?? 'x' ) === '' && $wrong === [] && in_array( true, $rest, true ) === true && in_array( false, $rest, true ) === true
		&& array_diff( array_unique( array_column( array_merge( ...array_column( $told, 'missing' ) ), 'key' ) ), (array) $json['requires'] ) === [] );

	// The whole block is taken with the key requires as block.json says it; a form that calls nothing of the missing feature is taken on its own
	$free = (string) array_search( false, $rest, true );
	[ $wholeStatus, $whole ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => $key, 'stamp' => Theme::stamp( $appData ) ] );
	[ $formStatus, $one ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => $key, 'forms' => [ $free ], 'stamp' => Theme::stamp( $appData ) ] );
	$requiresOf = static fn( string $as ): mixed => ( json_decode( (string) ( $working()['blocks/'. $as. '/block.json'] ?? '' ), true ) ?? [] )['requires'] ?? null;
	check( $key. ' is taken whole, and a form that calls nothing of the feature that is not there is taken on its own: the working theme keeps the key requires in both', $wholeStatus === 200 && $formStatus === 200
		&& $requiresOf( (string) ( $whole['as'] ?? '' ) ) === $json['requires'] && $requiresOf( (string) ( $one['as'] ?? '' ) ) === $json['requires'] );
}

echo "\nF. The right\n";

$before = pfTree( $dir );
$refused = [];

foreach( [ 'pool-list' => [], 'pool-tile' => [ 'kind' => 'features', 'key' => 'features', 'block' => 'header-line', 'variant' => '' ], 'pool-take' => [ 'kind' => 'features', 'key' => 'features', 'block' => 'header-line', 'stamp' => Theme::stamp( $appData ) ] ] as $action => $data ) {

	$other = $appData;
	ninoUser( $other, 'nobody@example.com', [ '/_admin/keys/manage' ] );
	$out = $appData;
	$out['./nino/auth/current'] = null;
	$refused[$action] = [ pfCall( $out, $action, $data )[0], pfCall( $other, $action, $data )[0] ];
}

check( 'SAFETY: every action asks for the right of the lab - 401 without an account, 403 with the rights of another panel - and nothing is written', array_filter( $refused, static fn( array $answer ): bool => $answer !== [ 401, 403 ] ) === [] && pfTree( $dir ) === $before );

$warned = ninoWarnings();
// The kernel says it once for the block that two features bring; the blocks of a feature that a copy in the theme displaces are the theme's by intent and are not said
$expected = [];

foreach( [ [ 'fx-dup', 'pf-a', 'pf-fixture' ] ] as [ $key, $of, $by ] )
	$expected[] = 'Blocks: block "'. $key. '" of "'. $of. '": the key is the one of the block of "'. $by. '" already - not listed';

sort( $expected );
$warned = array_map( 'strval', $warned );
sort( $warned );
check( 'it ended with no warning but the one the register gives for a key that two features hold, and none for a block of a feature that its copy in the theme displaces', $warned === $expected );

ninoDone( $appData );

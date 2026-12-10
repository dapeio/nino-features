<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-pool-smoke.php		Contract test for the block pool of the lab: the blocks of the project's own pool, of the pool the feature delivers and of every theme, in one list, as the picture of a tile
 *															and as a copy in the working theme, through the real actions of the panel and real requests of the website
 *
 *															A. the pool as a source: the own blocks and the delivered ones, the own one over the delivered one of its key, the blocks of the pool listed first with the themes behind them, the
 *															   same key in the pool and in two themes as three rows, a block the kernel does not read with its reason, looking changes nothing, the right, and no block of the pool among
 *															   the blocks the project has - the register, the list of the Builder, the blocks of the project
 *															B. the picture of a tile: the draft of one block with its source and key, a block that needs a feature that is off, one the kernel does not read, a key that is none or a
 *															   source that is none, the token that renews the draft that is its own, the page that is drawn - the block alone, in the stylesheet of the working theme and without the
 *															   scripts of the site - for the account that has the token and for nobody else
 *															C. taking a block of the pool: a copy in the working theme with the source in block.json, soft, the key it has where the key is taken, the refusals and what they write
 *															D. the words: every key the lab's script asks for about the pool is in both languages with the same number of places
 *															F. a key in both pools is the own block whole; a block of the pool with the key of a block of a feature leaves the register, the list of the Builder and its picture as they are
 *															G. a key of a request - of a block or of a source - is never a path: no picture, no take, nothing written
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-pool-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-pool-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

/** Copy a folder with everything in it */
function poolCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( (array) scandir( $from ) as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $from. '/'. $name ) === true ? poolCopy( $from. '/'. $name, $to. '/'. $name ) : copy( $from. '/'. $name, $to. '/'. $name );
}

/** Remove a folder this test made */
function poolRemove( string $dir ): void {

	foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false ? poolRemove( $dir. '/'. $name ) : unlink( $dir. '/'. $name );

	@rmdir( $dir );
}

// The features directory of this run: the features the lab asks for and the one whose block needs a feature that stays off - the delivered pool is made in it
$features = sys_get_temp_dir(). '/nino-theme-lab-pool-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => poolRemove( $features ) );

foreach( [ 'Basis', 'Design', 'Theme', 'Builder', 'ThemeLab', 'Countdown' ] as $name ) {
	poolCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );
	poolRemove( $features. '/'. $name. '/tests' );
}

// The delivered pool of this run is the one the suite makes: a pool the checkout delivers is held by theme-lab-pool-delivered-smoke.php
poolRemove( $features. '/ThemeLab/pool' );

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;
use Nino\Preview;

/** The next request: the register is read anew and the modules start */
function poolRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Navigation' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of a panel, as the workbench sends it */
function poolCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => 'en_US' ];
	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, str_contains( $action, '/' ) === true ? $action : 'theme-lab/'. $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** The whole answer to a request of the website, with the draft the session holds */
function poolAnswer( array &$appData, string $uri ): array {

	$request = [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1' ];
	\Nino\Http::request( $appData, $request );
	\Nino\Http::response( $appData, $request );
	\Nino\Html::response( $appData, $request );

	return $request['/nino/http/response'];
}

/** The files of a folder, relative path => md5 (what the kernel keeps on its own is left out) */
function poolTree( string $base ): array {

	$tree = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && preg_match( '~/\\.|^/private/config\\.php$|^/private/data/cache/|/live/report\\.php$~', substr( $file->getPathname(), strlen( $base ) ) ) !== 1 )
			$tree[substr( $file->getPathname(), strlen( $base ) )] = md5_file( $file->getPathname() );

	ksort( $tree );

	return $tree;
}

/** The files of a block of a feature, path below its folder => bytes */
function poolFilesOf( string $base ): array {

	$files = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true )
			$files[substr( $file->getPathname(), strlen( $base ) + 1 )] = (string) file_get_contents( $file->getPathname() );

	ksort( $files );

	return $files;
}

/** A block put in a folder: path below it => bytes */
function poolPut( string $dir, array $files ): void {

	foreach( $files as $path => $bytes ) {

		$file = $dir. '/'. $path;
		is_dir( dirname( $file ) ) === true || mkdir( dirname( $file ), 0777, true );
		file_put_contents( $file, $bytes );
	}
}

$sentences = [ 'en_US' => (array) include dirname( __DIR__ ). '/text/en_US.php', 'de_DE' => (array) include dirname( __DIR__ ). '/text/de_DE.php' ];
$appData = ninoSandbox( 'theme-lab-pool' );
$dir = ninoSandboxDir( $appData );

foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
	is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] as $key )
	if( \Nino\Features::activate( $appData, $key ) !== true )
		throw new \RuntimeException( 'cannot switch on '. $key );

poolRestart( $appData );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

// The blocks the pool has: the own ones in the data of the project, the delivered ones in the folder of the feature. The key both is in both, and the own one is the one that counts
$heroFull = poolFilesOf( $features. '/Basis/blocks/hero-full' );
$headerLine = poolFilesOf( $features. '/Basis/blocks/header-line' );
$launch = poolFilesOf( $features. '/Countdown/blocks/countdown-launch' );
$brokenBlock = [ 'block.json' => $heroFull['block.json'], 'block.tpl' => "[section-wrap]\n[/section-wrap]", 'text/en_US.json' => $heroFull['text/en_US.json'], 'text/de_DE.json' => $heroFull['text/de_DE.json'] ];
$ownJson = (array) json_decode( $headerLine['block.json'], true );
$ownJson['name'] = [ 'de_DE' => 'Eigener Kopf', 'en_US' => 'Own header' ];

poolPut( $dir. '/private/data/theme-lab/pool/mine-hero', $heroFull );
poolPut( $dir. '/private/data/theme-lab/pool/bad-one', $brokenBlock );
poolPut( $dir. '/private/data/theme-lab/pool/both', [ 'block.json' => (string) json_encode( $ownJson, JSON_PRETTY_PRINT ) ] + $headerLine );
poolPut( $features. '/ThemeLab/pool/both', $headerLine );
poolPut( $features. '/ThemeLab/pool/del-header', $headerLine );
poolPut( $features. '/ThemeLab/pool/hero-launch', $launch );

// Two themes that have a block of the key the pool has: the same key is three rows
$shippedDir = $features. '/Theme/install/data/theme/start';
$ownTheme = static function( string $key, array $blocks ) use ( $dir, $shippedDir ): void {

	$files = poolFilesOf( $shippedDir );
	$info = json_decode( $files['theme.json'], true );
	$info['key'] = $key;
	$info['version'] = '9.0.0';
	$info['name'] = [ 'de_DE' => 'Quelle '. $key, 'en_US' => 'Source '. $key ];
	$files['theme.json'] = (string) json_encode( $info, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";

	foreach( $files + $blocks as $path => $bytes )
		poolPut( $dir. '/private/data/theme/own/'. $key, [ $path => $blocks[$path] ?? $bytes ] );
};
$under = static function( string $key, array $files ): array {
	$out = [];

	foreach( $files as $path => $bytes )
		$out['blocks/'. $key. '/'. $path] = $bytes;

	return $out;
};

$ownTheme( 'second', $under( 'mine-hero', $heroFull ) );
$ownTheme( 'third', $under( 'mine-hero', $heroFull ) );

$working = static function() use ( &$appData ): array { return Theme::current( $appData )['files']; };
$folder = static function( string $key ) use ( $working ): array {
	return array_filter( $working(), static fn( string $path ): bool => str_starts_with( $path, 'blocks/'. $key. '/' ), ARRAY_FILTER_USE_KEY );
};

echo "A. The pool as a source\n";

$before = poolTree( $dir );
[ $status, $list ] = poolCall( $appData, 'pool-list' );
$sources = array_column( $list['sources'] ?? [], null, 'key' );
$rows = [];

foreach( $list['blocks'] ?? [] as $row )
	$rows[$row['source']['key']][$row['key']] = $row;

check( 'one request lists the pool first and each theme after it, the working theme not among them, with the name in the language of the session and the version of the feature for the pool', $status === 200
	&& array_column( $list['sources'] ?? [], 'key' ) === [ 'pool', 'nino', 'second', 'third' ] && array_column( $list['sources'], 'kind' ) === [ 'pool', 'shipped', 'own', 'own' ] && $sources['pool']['name'] === 'Blockpool'
	&& $sources['pool']['version'] === \Nino\Features::get( $appData, 'theme-lab' )['version'] && $sources['second']['name'] === 'Quelle second' );
check( 'the blocks of the pool are the own ones and the delivered ones by key, each said to be the project\'s own or the feature\'s; the key both is in both and the own block is the one that is listed', array_keys( $rows['pool'] ?? [] ) === [ 'bad-one', 'both', 'del-header', 'hero-launch', 'mine-hero' ]
	&& $rows['pool']['mine-hero']['own'] === true && $rows['pool']['bad-one']['own'] === true && $rows['pool']['del-header']['own'] === false && $rows['pool']['both']['own'] === true && $rows['pool']['both']['names']['en_US'] === 'Own header'
	&& $sources['pool']['count'] === 5 && $sources['pool']['more'] === 0 && $sources['pool']['failed'] === false );
check( 'a block has its names in every language, its category, its side and the number of its variants', $rows['pool']['mine-hero']['names'] === [ 'de_DE' => 'Hero mit Vollbild', 'en_US' => 'Hero, full screen' ] && $rows['pool']['mine-hero']['category'] === 'intro' && $rows['pool']['mine-hero']['side'] === 'page'
	&& $rows['pool']['mine-hero']['variants'] === 2 && $rows['pool']['del-header']['side'] === 'header' && $rows['pool']['del-header']['variants'] === 0 );
check( 'a block the kernel does not read has its reason and no other one has', $rows['pool']['bad-one']['reason'] !== '' && count( array_filter( $rows['pool'], static fn( array $row ): bool => $row['reason'] !== '' ) ) === 1 );
check( 'the same key in the pool and in two themes is three rows of three sources, each with its source', $rows['pool']['mine-hero']['source'] === [ 'kind' => 'pool', 'key' => 'pool' ] && $rows['second']['mine-hero']['source'] === [ 'kind' => 'own', 'key' => 'second' ]
	&& $rows['third']['mine-hero']['source'] === [ 'kind' => 'own', 'key' => 'third' ] && $rows['second']['mine-hero']['own'] === false );
check( 'looking changed nothing on the disk of the project', poolTree( $dir ) === $before && \Nino\Modules\Theme\States::ids( $appData ) === [] );

// An account that builds: what the Builder offers to put in a page, and the picture it draws of a block, are what the project has - the pool is none of it
ninoUser( $appData, 'keeper@example.com', [ '/*' ] );
$all = \Nino\Blocks::all( $appData );
[ $offerStatus, $offered ] = poolCall( $appData, 'builder/blocks', [ 'template' => 'page-home' ] );
[ $ownStatus ] = poolCall( $appData, 'builder/tile', [ 'template' => 'page-home', 'key' => 'hero-full' ] );
[ $poolStatus ] = poolCall( $appData, 'builder/tile', [ 'template' => 'page-home', 'key' => 'mine-hero' ] );
[ $deliveredStatus ] = poolCall( $appData, 'builder/tile', [ 'template' => 'page-home', 'key' => 'del-header' ] );
check( 'the Builder offers the blocks of the project - a block of a feature is among them - and draws one: 200', $offerStatus === 200 && str_contains( (string) json_encode( $offered ), 'hero-full' ) === true && $ownStatus === 200 );
check( 'no block of the pool is a block of the project: not among the blocks the kernel lists, not offered by the Builder, not drawn by its tile - 404 -, not in the folders of the working theme or of the project', array_intersect( array_keys( $all ), [ 'mine-hero', 'bad-one', 'both', 'del-header', 'hero-launch' ] ) === []
	&& str_contains( (string) json_encode( $offered ), 'mine-hero' ) === false && str_contains( (string) json_encode( $offered ), 'del-header' ) === false && $poolStatus === 404 && $deliveredStatus === 404 && $folder( 'mine-hero' ) === [] && is_dir( $dir. '/private/blocks' ) === false );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

ninoUser( $appData, 'theme-only@example.com', [ Theme::PERM ] );
[ $listStatus ] = poolCall( $appData, 'pool-list' );
[ $tileStatus ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero' ] );
[ $takeStatus ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero', 'stamp' => Theme::stamp( $appData ) ] );
check( 'with the right of Theme alone the list, the picture and the take are 403 and nothing is written', $listStatus === 403 && $tileStatus === 403 && $takeStatus === 403 && poolTree( $dir ) === $before );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

echo "\nB. The picture of a tile\n";

[ $status, $tile ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero' ] );
check( 'a block of the pool has a draft: the token, the query that asks for it, the time it holds for and the address of the page it is drawn on', $status === 200 && ( $tile['state'] ?? '' ) === 'ok' && preg_match( Preview::TOKEN, (string) ( $tile['token'] ?? '' ) ) === 1
	&& $tile['query'] === Preview::QUERY. '='. $tile['token'] && $tile['ttl'] === Preview::TTL && str_starts_with( (string) ( $tile['address'] ?? '' ), '/' ) === true );

$page = poolAnswer( $appData, (string) $tile['address']. '?'. $tile['query'] );
check( 'the page is the block alone: its root is in it once, drawn in the stylesheet of the working theme, with no trace of the editor in it and no script of the site', $page['statusCode'] === 200 && substr_count( (string) $page['body'], '<section ' ) === 1 && str_contains( (string) $page['body'], 'id="hero"' ) === true
	&& str_contains( (string) $page['body'], '<!--nino:' ) === false && str_contains( (string) $page['body'], '<script' ) === false );

[ , $renewed ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero', 'token' => $tile['token'] ] );
check( 'asked a second time with the token it has, the draft is the same one renewed and no second one is kept', ( $renewed['token'] ?? '' ) === $tile['token'] );

[ , $other ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'own', 'key' => 'second', 'block' => 'mine-hero' ] );
[ , $third ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'own', 'key' => 'third', 'block' => 'mine-hero' ] );
check( 'the same key of two other sources has a draft of its own each', ( $other['state'] ?? '' ) === 'ok' && ( $third['state'] ?? '' ) === 'ok' && count( array_unique( [ $tile['token'], $other['token'], $third['token'] ] ) ) === 3 );

[ , $header ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'del-header' ] );
$headerPage = poolAnswer( $appData, (string) $header['address']. '?'. $header['query'] );
check( 'a block of the side header is drawn at the top of its page, with the place of a page under it: the delivered one as the own one is', ( $header['state'] ?? '' ) === 'ok' && $headerPage['statusCode'] === 200 && str_contains( (string) $headerPage['body'], '<header id="header"' ) === true && strpos( (string) $headerPage['body'], '<header' ) < strpos( (string) $headerPage['body'], 'theme-lab-place' ) );

[ $status, $off ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'hero-launch' ] );
check( 'a block that needs a feature that is off has no draft: the answer says off', $status === 200 && $off === [ 'state' => 'off' ] );
[ $status, $refused ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'bad-one' ] );
check( 'a block the kernel does not read has no draft: the answer says refused and why', $status === 200 && ( $refused['state'] ?? '' ) === 'refused' && ( $refused['reason'] ?? '' ) === $rows['pool']['bad-one']['reason'] );

// A block that brings looks: its parts are read and checked, and its tile is drawn with the looks the working theme has not
$classic = poolFilesOf( dirname( __DIR__, 2 ). '/ThemeLab/pool/classic-header' );
$ownLooks = $dir. '/private/data/theme-lab/pool';
$partJson = (array) json_decode( $classic['parts/header/part.json'], true );
poolPut( $ownLooks. '/look-header', $classic );
poolPut( $ownLooks. '/look-broken', array_merge( $classic, [ 'parts/header/looks/header-wrap.pill-menu.css' => "body { color: red; }\n" ] ) );
poolPut( $ownLooks. '/look-extra', array_merge( $classic, [ 'parts/header/part.json' => (string) json_encode( $partJson + [ 'tokens' => [ 'header-nav' => [ 'align' => 'center' ] ] ] ) ] ) );
poolPut( $ownLooks. '/look-stray', array_merge( $classic, [ 'parts/header/part.css' => "a { color: red; }\n" ] ) );

[ , $list ] = poolCall( $appData, 'pool-list' );
$lookRows = [];

foreach( $list['blocks'] ?? [] as $row )
	if( $row['source']['key'] === 'pool' )
		$lookRows[$row['key']] = $row;

check( 'the limit of looks the lab holds is the limit of the kernel: the private constant MAX_LOOKS of Packages', ( new \ReflectionClassConstant( \Nino\Packages::class, 'MAX_LOOKS' ) )->getValue() === \Nino\Modules\ThemeLab\BlockPool::MAX_LOOKS );
check( 'a block with looks is listed with no reason, and the files of its parts do not make it a block the kernel refuses', ( $lookRows['look-header']['reason'] ?? 'not listed' ) === '' && $lookRows['look-header']['variants'] === 6 );
check( 'a look whose css the kernel refuses is the reason of the block, and so is a part.json that holds more than the contract and the looks', str_contains( (string) ( $lookRows['look-broken']['reason'] ?? '' ), 'pill-menu' ) === true
	&& str_contains( (string) ( $lookRows['look-extra']['reason'] ?? '' ), 'parts/header/part.json' ) === true );
check( 'a file of a part that is none of the contract and the looks - a part.css - is not read: the block has no reason, and the files the pool reads of it have none', ( $lookRows['look-stray']['reason'] ?? 'not listed' ) === '' && isset( \Nino\Modules\ThemeLab\BlockPool::block( $appData, 'look-stray' )['folder']['parts/header/part.css'] ) === false );

$treeLooks = poolTree( $dir );
[ , $tileLooks ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header' ] );
unset( $appData['./nino/template/swapped'] );
$lookPage = poolAnswer( $appData, (string) ( $tileLooks['address'] ?? '/' ). '?'. ( $tileLooks['query'] ?? '' ) );
check( 'the tile of a block with looks is drawn with them: the working theme has none of them, and the page has the css of its looks, which the stylesheet of the working theme has not', ( $tileLooks['state'] ?? '' ) === 'ok' && $lookPage['statusCode'] === 200
	&& str_contains( (string) $lookPage['body'], 'header-wrap--look-pill-menu' ) === true && str_contains( (string) $lookPage['body'], 'header-wrap--look-side-rail' ) === true && poolTree( $dir ) === $treeLooks );
check( '...the working theme is not changed by drawing it', array_filter( array_keys( $working() ), static fn( string $path ): bool => str_contains( $path, 'pill-menu' ) === true ) === [] );

// A part holds at most 8 looks of a component: the theme's looks and the block's together may be more. The looks of the working theme this part of the suite sets, and puts back
$headerPart = (string) ( $working()['parts/header/part.json'] ?? '' );
$setHeaderLooks = static function( array $names, array $css = [] ) use ( &$appData, $working, $headerPart ): void {

	$json = (array) json_decode( $headerPart, true );
	$files = [ 'parts/header/part.json' => $headerPart ];

	foreach( array_keys( $working() ) as $path )
		if( preg_match( '#^parts/header/looks/header-wrap\.(?!bar\.)#', $path ) === 1 )
			$files[$path] = null;

	foreach( $names as $name ) {
		$json['looks']['header-wrap'][$name] = [ 'label' => [ 'de_DE' => $name, 'en_US' => $name ] ];
		$files['parts/header/looks/header-wrap.'. $name. '.css'] = $css[$name] ?? '.header-wrap--look-'. $name. " { margin: 0; }\n";
	}

	$files['parts/header/part.json'] = (string) json_encode( $json );
	Theme::write( $appData, $files, Theme::stamp( $appData ) );
};
$lookClasses = [ 'floating', 'line', 'overlay', 'pill-menu', 'side-rail', 'stacked', 'top-bar' ];
$drawn = static function( string $block ) use ( &$appData, $lookClasses ): array {

	[ , $answer ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $block ] );
	unset( $appData['./nino/template/swapped'] );
	$answerPage = ( $answer['state'] ?? '' ) === 'ok' ? poolAnswer( $appData, (string) $answer['address']. '?'. $answer['query'] ) : [ 'body' => '' ];

	return [ $answer, (string) $answerPage['body'], array_values( array_filter( $lookClasses, static fn( string $look ): bool => str_contains( (string) $answerPage['body'], 'header-wrap--look-'. $look ) === true ) ) ];
};

$setHeaderLooks( [ 'extra' ] );
[ $roomTile, $roomBody, $roomDrawn ] = $drawn( 'look-header' );
check( 'a theme that has two looks of the component and a block that brings seven would hold nine: the tile is drawn with as many looks of the block as fit - six - and the look of block.tpl is one of them', ( $roomTile['state'] ?? '' ) === 'ok' && ( $roomTile['cut'] ?? false ) === true && count( $roomDrawn ) === 6 && in_array( 'line', $roomDrawn, true ) === true && in_array( 'top-bar', $roomDrawn, true ) === false );
$setHeaderLooks( [ 'e1', 'e2', 'e3', 'e4', 'e5', 'e6', 'e7' ] );
[ $fullTile, , $fullDrawn ] = $drawn( 'look-header' );
check( 'a theme that holds eight looks of the component has no room for the looks of the block: the block is still a block - the tile is drawn, in the standard look, and says that the looks were left off', ( $fullTile['state'] ?? '' ) === 'ok' && ( $fullTile['cut'] ?? false ) === true && $fullDrawn === [] );

$setHeaderLooks( [ 'e1', 'e2', 'e3', 'e4', 'e5', 'e6' ] );
[ $lastTile, , $lastDrawn ] = $drawn( 'look-header' );
check( 'where one place is left the look block.tpl names takes it, whatever the order of the looks of the block: the tile is drawn with that one', ( $lastTile['state'] ?? '' ) === 'ok' && $lastDrawn === [ 'line' ] );

// The look of the working theme is the one the tile draws where the block brings one of the same name: it is what is left after the take
poolPut( $ownLooks. '/look-same', array_merge( $classic, [ 'parts/header/looks/header-wrap.line.css' => ".header-wrap--look-line { border-top: 9px solid #123456; }\n" ] ) );
$setHeaderLooks( [ 'line' ], [ 'line' => ".header-wrap--look-line { border-top: 3px solid #654321; }\n" ] );
[ $sameTile, $sameBody ] = $drawn( 'look-same' );
check( 'a look of the same name in the working theme is the one that is drawn: the css of the theme is in the page and the css of the block is not', ( $sameTile['state'] ?? '' ) === 'ok' && str_contains( $sameBody, '654321' ) === true && str_contains( $sameBody, '123456' ) === false );
$setHeaderLooks( [] );
check( '...and the working theme has the looks it had', ( $working()['parts/header/part.json'] ?? '' ) === $headerPart && array_filter( array_keys( $working() ), static fn( string $path ): bool => preg_match( '#^parts/header/looks/header-wrap\.(?!bar\.)#', $path ) === 1 ) === [] );

foreach( [ 'look-broken', 'look-extra' ] as $name ) {
	[ , $refusedTile ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $name ] );
	[ $refusedStatus ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $name, 'stamp' => Theme::stamp( $appData ) ] );
	check( 'the block '. $name. ' has no draft - the answer says refused and why - and cannot be taken', ( $refusedTile['state'] ?? '' ) === 'refused' && ( $refusedTile['reason'] ?? '' ) === $lookRows[$name]['reason'] && $refusedStatus === 400 && $folder( $name ) === [] );
}

foreach( [ [ 'pool', 'pool', 'nothing-of-that', 404 ], [ 'pool', 'pool', '../x', 400 ], [ 'own', 'nothing', 'mine-hero', 404 ], [ 'nonsense', 'second', 'mine-hero', 404 ], [ 'pool', 'other', 'mine-hero', 404 ] ] as [ $kind, $key, $block, $wanted ] ) {
	[ $status, $body ] = poolCall( $appData, 'pool-tile', [ 'kind' => $kind, 'key' => $key, 'block' => $block ] );
	check( 'a picture of '. $kind. ':'. $key. ' '. $block. ' is refused with '. $wanted. ' and makes no draft', $status === $wanted && isset( $body['token'] ) === false );
}

[ $status ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero', 'locale' => 'xx_XX' ] );
check( 'a language the website does not have is 400', $status === 400 );

// The session keeps the newest 48 pictures: the draft of the first goes when the 49th is asked for
$kept = [];

for( $i = 0; $i < 49; $i++ ) {
	[ , $one ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero' ] );
	$kept[] = $one;
}

unset( $appData['./nino/template/swapped'] );
$newest = poolAnswer( $appData, (string) $kept[48]['address']. '?'. $kept[48]['query'] );
unset( $appData['./nino/template/swapped'] );
$second = poolAnswer( $appData, (string) $kept[1]['address']. '?'. $kept[1]['query'] );

// A draft that is asked for with its token is the newest of the session: after one new draft it is still drawn, where it was the oldest of the others before
[ , $renewedOldest ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero', 'token' => $kept[1]['token'] ] );
poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero' ] );
unset( $appData['./nino/template/swapped'] );
$renewedPage = poolAnswer( $appData, (string) $kept[1]['address']. '?'. $kept[1]['query'] );

// The one that is not held is asked last: an answer of the website that is none leaves the next one none as well
unset( $appData['./nino/template/swapped'] );
$oldest = poolAnswer( $appData, (string) $kept[0]['address']. '?'. $kept[0]['query'] );
check( 'a session keeps the newest 48 pictures: with the 49th the first draft is gone - its address is the page any visitor has - and the 48 after it are drawn', count( array_unique( array_column( $kept, 'token' ) ) ) === 49 && str_contains( (string) $oldest['body'], 'id="hero"' ) === false && str_contains( (string) $newest['body'], 'id="hero"' ) === true && str_contains( (string) $second['body'], 'id="hero"' ) === true );
check( 'a draft that is asked for with its token is the newest of the session: it is the same one, and one new draft later it is still drawn', ( $renewedOldest['token'] ?? '' ) === $kept[1]['token'] && str_contains( (string) $renewedPage['body'], 'id="hero"' ) === true );

[ , $tile ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero' ] );

// The draft is the one of an account that has the right, and nobody else's
\Nino\Auth::logoutUser( $appData );
unset( $appData['./nino/template/swapped'] );
$seen = poolAnswer( $appData, (string) $tile['address']. '?'. $tile['query'] );
check( 'a visitor who has the token does not see the picture: the page is the one that any visitor has', (string) $seen['body'] === (string) poolAnswer( $appData, '/' )['body'] && str_contains( (string) $seen['body'], 'section-wrap--height-100' ) === false );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

echo "\nC2. A block that brings looks\n";

// The picture above laid the looks on the register of this process; a request of its own starts with the register of the theme
poolRestart( $appData );
[ $takeStatus, $takenLooks ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header', 'stamp' => Theme::stamp( $appData ) ] );
$offered = [];

foreach( (array) ( $takenLooks['looks'] ?? [] ) as $one )
	$offered[$one['component']. '.'. $one['look']] = $one;

ksort( $offered );
check( 'taking it copies its files below blocks/<key>/ and no part: the working theme has no file below parts/ from it', $takeStatus === 200 && ( $takenLooks['as'] ?? '' ) === 'look-header' && array_keys( $folder( 'look-header' ) ) !== []
	&& array_filter( array_keys( $folder( 'look-header' ) ), static fn( string $path ): bool => str_contains( $path, '/parts/' ) === true ) === [] && array_filter( array_keys( $working() ), static fn( string $path ): bool => str_starts_with( $path, 'parts/header/looks/header-wrap.pill-menu' ) === true ) === [] );
check( '...and the answer offers every look the block brings, to fetch: the ones its templates name are named, the two of the menu are not', count( $offered ) === 9 && array_filter( $offered, static fn( array $one ): bool => $one['fetch'] !== true ) === []
	&& array_keys( array_filter( $offered, static fn( array $one ): bool => $one['named'] !== true ) ) === [ 'header-nav.fade', 'header-nav.pill' ] && ( $offered['header-wrap.pill-menu']['group'] ?? '' ) === 'header' );

$path = 'parts/header/looks/header-wrap.pill-menu.css';
$partCss = $working()['parts/header/part.css'] ?? null;
$stampNow = static fn(): string => Theme::stamp( $appData );
[ $lookStatus, $lookBody ] = poolCall( $appData, 'take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header', 'group' => 'header', 'component' => 'header-wrap', 'look' => 'pill-menu', 'stamp' => $stampNow() ] );
$themeJson = (array) json_decode( (string) ( $working()['parts/header/part.json'] ?? '' ), true );
check( 'a look of the block is taken into the working theme: its css, and its entry in part.json with the source of the pool', $lookStatus === 200 && ( $working()[$path] ?? '' ) === $classic[$path] && ( $themeJson['looks']['header-wrap']['pill-menu']['label']['en_US'] ?? '' ) !== ''
	&& ( $themeJson['looks']['header-wrap']['pill-menu']['source']['theme'] ?? '' ) === 'theme-lab' );
check( '...it is soft: no state is saved; and the look it did not take is not there', ( $working()['parts/header/looks/header-wrap.side-rail.css'] ?? null ) === null );

$before = $working()[$path] ?? '';
[ $againStatus, $againBody ] = poolCall( $appData, 'take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header', 'group' => 'header', 'component' => 'header-wrap', 'look' => 'pill-menu', 'stamp' => $stampNow() ] );
check( 'a look the working theme has is not replaced: 409, and the files are what they were', $againStatus === 409 && ( $working()[$path] ?? '' ) === $before );
file_put_contents( $dir. '/unused', '' );
$wrapped = $working();
[ $changedStatus ] = poolCall( $appData, 'take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header', 'group' => 'header', 'component' => 'header-wrap', 'look' => 'side-rail', 'stamp' => 'not the stamp' ] );
check( 'a stamp that is not the working theme\'s is 409 and nothing is taken', $changedStatus === 409 && $working() === $wrapped );
[ $replaceStatus ] = poolCall( $appData, 'take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header', 'group' => 'header', 'component' => 'header-wrap', 'look' => 'pill-menu', 'how' => 'replace', 'stamp' => $stampNow() ] );
check( 'with how = replace the look is taken over the one the theme has', $replaceStatus === 200 );
[ $missingStatus ] = poolCall( $appData, 'take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header', 'group' => 'header', 'component' => 'header-wrap', 'look' => 'nothing-of-that', 'stamp' => $stampNow() ] );
[ $hardStatus, $hardBody ] = poolCall( $appData, 'take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header', 'group' => 'header', 'hard' => true, 'stamp' => $stampNow() ] );
[ $noBlockStatus ] = poolCall( $appData, 'take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'nothing-of-that', 'group' => 'header', 'component' => 'header-wrap', 'look' => 'side-rail', 'stamp' => $stampNow() ] );
check( 'a look the block does not bring, a part of a block of the pool and a block the pool has not are refused, and the working theme has no look that was not asked for', $missingStatus >= 400 && $hardStatus === 409 && ( $hardBody['code'] ?? '' ) === 'theme-lab_take_path' && $noBlockStatus >= 400 && ( $working()['parts/header/looks/header-wrap.side-rail.css'] ?? null ) === null && ( $working()['parts/header/part.css'] ?? null ) === $partCss );

poolRestart( $appData );
[ , $secondTake ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header', 'stamp' => $stampNow() ] );
$haves = [];

foreach( (array) ( $secondTake['looks'] ?? [] ) as $one )
	$haves[$one['component']. '.'. $one['look']] = [ $one['have'], $one['fetch'] ];

check( 'taking the block once more offers the same looks, and says of the one the theme has taken that it has it and that there is nothing to fetch', ( $haves['header-wrap.pill-menu'] ?? [] ) === [ true, false ] && ( $haves['header-wrap.side-rail'] ?? [] ) === [ false, true ] && count( $haves ) === 9 );

$setHeaderLooks( [ 'extra' ] );
poolRestart( $appData );
[ , $roomTake ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header', 'stamp' => $stampNow() ] );
$rooms = [];

foreach( (array) ( $roomTake['looks'] ?? [] ) as $one )
	if( $one['fetch'] === true )
		$rooms[$one['component']] = [ $one['room'], $one['limit'] ];

check( 'the offer says how many looks of a component the part of the working theme can still take, and the limit: bar and one more look of the theme leave six of eight for the header, the menu has all eight', ( $rooms['header-wrap'] ?? [] ) === [ 6, 8 ] && ( $rooms['header-nav'] ?? [] ) === [ 8, 8 ] );
$setHeaderLooks( [ 'e1', 'e2', 'e3', 'e4', 'e5', 'e6', 'e7' ] );
poolRestart( $appData );
[ $fullStatus, $fullTake ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header', 'stamp' => $stampNow() ] );
check( 'a part of the working theme that holds eight looks of the component is no reason to refuse the block: it is taken, and the offer says that no room is left for the looks of the header', $fullStatus === 200 && ( $fullTake['as'] ?? '' ) !== ''
	&& array_values( array_unique( array_map( static fn( array $one ): int => $one['room'], array_filter( (array) ( $fullTake['looks'] ?? [] ), static fn( array $one ): bool => $one['component'] === 'header-wrap' && $one['fetch'] === true ) ) ) ) === [ 0 ] );
$setHeaderLooks( [] );

echo "\nC. Taking a block of the pool\n";

$idsBefore = \Nino\Modules\Theme\States::ids( $appData );
$treeBefore = poolTree( $dir );
[ $status, $body ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero', 'stamp' => 'not the stamp' ] );
check( 'a stamp that is not the working theme\'s is refused: 409 and the code theme-lab_changed, nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_changed' && poolTree( $dir ) === $treeBefore );
[ $status, $body ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'nothing-of-that', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a block the pool has not is 404 with the code theme-lab_take_block, and nothing is written', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_take_block' && ( $body['field'] ?? '' ) === 'block' && poolTree( $dir ) === $treeBefore );
[ $status, $body ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'other', 'block' => 'mine-hero', 'stamp' => Theme::stamp( $appData ) ] );
check( 'the pool has one key: any other is 404 as well', $status === 404 && poolTree( $dir ) === $treeBefore );
[ $status, $body ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'bad-one', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a block the kernel does not read is refused by the take and nothing is written', $status >= 400 && poolTree( $dir ) === $treeBefore && $folder( 'bad-one' ) === [] );

[ $status, $taken ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero', 'stamp' => Theme::stamp( $appData ) ] );
$copy = $folder( 'mine-hero' );
$copyJson = (array) json_decode( (string) ( $copy['blocks/mine-hero/block.json'] ?? '' ), true );
check( 'a block of the pool is taken: 200, the key the copy has, the stamp that is new, and the folder of the working theme has every file of the block', $status === 200 && ( $taken['as'] ?? '' ) === 'mine-hero' && $taken['stamp'] === Theme::stamp( $appData )
	&& array_keys( $copy ) === array_map( static fn( string $path ): string => 'blocks/mine-hero/'. $path, array_keys( $heroFull ) ) && $copy['blocks/mine-hero/block.tpl'] === $heroFull['block.tpl'] && $copy['blocks/mine-hero/variants/plain.tpl'] === $heroFull['variants/plain.tpl'] );
check( '...the source is in block.json: this feature, the name of the pool and the version of the feature', ( $copyJson['source']['theme'] ?? '' ) === 'theme-lab' && ( $copyJson['source']['name']['en_US'] ?? '' ) === 'Block pool' && ( $copyJson['source']['name']['de_DE'] ?? '' ) === 'Blockpool'
	&& ( $copyJson['source']['version'] ?? '' ) === $sources['pool']['version'] );
check( '...it is soft: no state of the theme is saved, and the answer names the source and the block, and the looks the block names that the working theme has not - a block with no parts has none to fetch', \Nino\Modules\Theme\States::ids( $appData ) === $idsBefore && ( $taken['taken']['block'] ?? '' ) === 'mine-hero'
	&& ( $taken['taken']['source']['key'] ?? '' ) === 'pool' && ( $taken['taken']['source']['name'] ?? '' ) === 'Blockpool' && array_filter( (array) $taken['looks'], static fn( array $one ): bool => $one['fetch'] === true ) === [] );
check( '...the pool is as it was: a copy is a copy', poolFilesOf( $dir. '/private/data/theme-lab/pool/mine-hero' ) === $heroFull );

[ , $second ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero', 'stamp' => Theme::stamp( $appData ) ] );
[ , $fromTheme ] = poolCall( $appData, 'pool-take', [ 'kind' => 'own', 'key' => 'second', 'block' => 'mine-hero', 'stamp' => Theme::stamp( $appData ) ] );
check( 'the same key a second time is taken as mine-hero-2 and from a theme as mine-hero-3: the working theme has the three, the key the first one has stays', ( $second['as'] ?? '' ) === 'mine-hero-2' && ( $fromTheme['as'] ?? '' ) === 'mine-hero-3' && $folder( 'mine-hero-2' ) !== [] && $folder( 'mine-hero-3' ) !== []
	&& ( $folder( 'mine-hero' )['blocks/mine-hero/block.tpl'] ?? '' ) === $heroFull['block.tpl'] );

[ , $both ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'both', 'stamp' => Theme::stamp( $appData ) ] );
$bothJson = (array) json_decode( (string) ( $folder( 'both' )['blocks/both/block.json'] ?? '' ), true );
check( 'a key the own pool and the delivered pool both have is taken from the own one', ( $both['as'] ?? '' ) === 'both' && ( $bothJson['name']['en_US'] ?? '' ) === 'Own header' );
[ , $delivered ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'del-header', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a delivered block is taken as the own one is', ( $delivered['as'] ?? '' ) === 'del-header' && ( $folder( 'del-header' )['blocks/del-header/block.tpl'] ?? '' ) === $headerLine['block.tpl'] );

check( 'what the take wrote is a block of the theme the kernel lists, and the pool is still no block of the project', ( \Nino\Blocks::all( $appData )['mine-hero']['origin'] ?? '' ) === 'theme' && array_key_exists( 'hero-launch', \Nino\Blocks::all( $appData ) ) === false );

echo "\nE. Folders that are no blocks, links and limits\n";

$poolDir = $dir. '/private/data/theme-lab/pool';
$keysOf = static function() use ( &$appData ): array {
	[ , $list ] = poolCall( $appData, 'pool-list' );

	return array_keys( array_column( array_filter( $list['blocks'] ?? [], static fn( array $row ): bool => $row['source']['key'] === 'pool' ), null, 'key' ) );
};
$outside = $dir. '/outside';
is_dir( $outside. '/variants' ) === true || mkdir( $outside. '/variants', 0777, true );
file_put_contents( $outside. '/secret.png', 'outside' );
file_put_contents( $outside. '/variants/secret.tpl', 'outside' );

// A folder with a dot, a name that is no key and a link to a folder are no blocks of the pool, whatever they hold
poolPut( $poolDir. '/.dotted', $heroFull );
poolPut( $poolDir. '/Not_A_Key', $heroFull );
poolPut( $poolDir. '/long-'. str_repeat( 'a', 80 ), $heroFull );
symlink( $poolDir. '/mine-hero', $poolDir. '/linked-block' );
$listed = $keysOf();
check( 'a folder with a dot, one whose name is no key, one with a name that is too long and a link to a block are not blocks of the pool', array_intersect( [ '.dotted', 'Not_A_Key', 'linked-block' ], $listed ) === [] && array_filter( $listed, static fn( string $key ): bool => str_starts_with( $key, 'long-' ) ) === [] && in_array( 'mine-hero', $listed, true ) === true );
[ $status ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'linked-block' ] );
[ $takeStatus ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'linked-block', 'stamp' => Theme::stamp( $appData ) ] );
check( '...nor can one be asked for or taken by that name: 404', $status === 404 && $takeStatus === 404 );

// A link inside the folder of a block - a file or a folder - is not read: what it points to is not a file of the block
is_dir( $outside. '/imgs' ) === true || mkdir( $outside. '/imgs', 0777, true );
file_put_contents( $outside. '/imgs/secret.png', 'outside' );
poolPut( $poolDir. '/link-inside', $heroFull );
poolPut( $poolDir. '/link-folder', $heroFull );
mkdir( $poolDir. '/link-inside/images', 0777, true );
symlink( $outside. '/secret.png', $poolDir. '/link-inside/images/secret.png' );
symlink( $outside. '/variants/secret.tpl', $poolDir. '/link-inside/variants/extra.tpl' );
symlink( $outside. '/imgs', $poolDir. '/link-folder/images' );
$filesOf = static function( string $key ) use ( &$appData ): array { return array_keys( \Nino\Modules\ThemeLab\BlockPool::block( $appData, $key )['folder'] ?? [] ); };
check( 'a link inside the folder of a block - to a file, or to a folder - is not read: the block has the files that are in it and none of what the links point to', $filesOf( 'link-inside' ) === array_keys( $heroFull ) && $filesOf( 'link-folder' ) === array_keys( $heroFull ) );
[ , $linkTaken ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'link-inside', 'stamp' => Theme::stamp( $appData ) ] );
[ , $folderTaken ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'link-folder', 'stamp' => Theme::stamp( $appData ) ] );
$copied = $folder( (string) ( $linkTaken['as'] ?? 'none' ) ) + $folder( (string) ( $folderTaken['as'] ?? 'none' ) );
check( '...and the copy has none of it either', ( $linkTaken['as'] ?? '' ) === 'link-inside' && ( $folderTaken['as'] ?? '' ) === 'link-folder' && count( $copied ) === 2 * count( $heroFull ) && array_filter( $copied, static fn( string $bytes ): bool => $bytes === 'outside' ) === [] );

// A block with a file larger than a picture of a block, with more files than a theme may have or with more bytes is not read: it is none of the blocks of the pool
poolPut( $poolDir. '/big-file', $heroFull + [ 'images/big.png' => str_repeat( 'x', \Nino\Blocks::MAX_PICTURE + 1 ) ] );
$many = $heroFull;

for( $i = 0; $i < \Nino\Packages::LIMITS[\Nino\Packages::THEME]['files'] + 1; $i++ )
	$many['images/s'. $i. '.png'] = 'x';

poolPut( $poolDir. '/many-files', $many );
$heavy = $heroFull;

for( $i = 0; $i < 33; $i++ )
	$heavy['images/h'. $i. '.png'] = str_repeat( 'x', \Nino\Blocks::MAX_PICTURE );

poolPut( $poolDir. '/many-bytes', $heavy );
$treeNow = poolTree( $dir );
$listed = $keysOf();
check( 'a block with a file that is larger than a picture of a block, one with more files than a theme may have and one with more bytes are not listed - and the blocks after them are', array_intersect( [ 'big-file', 'many-files', 'many-bytes' ], $listed ) === [] && array_diff( [ 'mine-hero', 'link-inside', 'del-header' ], $listed ) === [] );
$answers = [];

foreach( [ 'big-file', 'many-files', 'many-bytes' ] as $name )
	$answers[$name] = [ poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $name ] )[0], poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $name, 'stamp' => Theme::stamp( $appData ) ] )[0] ];

check( '...and are neither drawn nor taken: 404 for each, and nothing is written', array_filter( $answers, static fn( array $one ): bool => $one !== [ 404, 404 ] ) === [] && poolTree( $dir ) === $treeNow );

// The limits count over the whole reading: two blocks of 6 MiB fit, a third that passes the limit only together with them is not listed, and a small one after it is
$cumulative = [ 'zz-cum-a', 'zz-cum-b', 'zz-cum-c' ];

foreach( $cumulative as $name ) {

	$heavy = $heroFull;

	for( $i = 0; $i < 12; $i++ )
		$heavy['images/c'. $i. '.png'] = str_repeat( 'x', \Nino\Blocks::MAX_PICTURE );

	poolPut( $poolDir. '/'. $name, $heavy );
}

poolPut( $poolDir. '/zz-cum-d', $heroFull );
$listed = $keysOf();
check( 'the limits of a theme count the files and bytes of the whole reading: of three blocks of six MiB the first two are listed, the third is not, and a small block after them is', array_values( array_intersect( [ 'zz-cum-a', 'zz-cum-b', 'zz-cum-c', 'zz-cum-d' ], $listed ) ) === [ 'zz-cum-a', 'zz-cum-b', 'zz-cum-d' ] );

foreach( [ 'zz-cum-a', 'zz-cum-b', 'zz-cum-c', 'zz-cum-d' ] as $name )
	\Nino\Filesystem::removeDir( $poolDir. '/'. $name );

// A theme whose folder of blocks is a link has no block to take
$ownTheme( 'linked', [] );
\Nino\Filesystem::removeDir( $dir. '/private/data/theme/own/linked/blocks' );
symlink( $dir. '/private/data/theme/own/second/blocks', $dir. '/private/data/theme/own/linked/blocks' );
[ $status ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'own', 'key' => 'linked', 'block' => 'mine-hero' ] );
[ $takeStatus ] = poolCall( $appData, 'pool-take', [ 'kind' => 'own', 'key' => 'linked', 'block' => 'mine-hero', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a theme whose folder blocks is a link has no block to draw or to take: 404 for both', $status === 404 && $takeStatus === 404 );

// The version of the pool is the one of the feature
\Nino\Features::get( $appData, 'theme-lab' );
$appData['./nino/features/all']['theme-lab']['version'] = '7.3.1';
[ , $list ] = poolCall( $appData, 'pool-list' );
[ , $versioned ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'del-header', 'stamp' => Theme::stamp( $appData ) ] );
$versionedJson = (array) json_decode( (string) ( $folder( (string) ( $versioned['as'] ?? 'none' ) )['blocks/'. ( $versioned['as'] ?? 'none' ). '/block.json'] ?? '' ), true );
check( 'the version of the pool is the version of the feature, in the list and in the source of a block that is taken', array_column( $list['sources'] ?? [], 'version', 'key' )['pool'] === '7.3.1' && ( $versionedJson['source']['version'] ?? '' ) === '7.3.1' && ( $versioned['taken']['source']['version'] ?? '' ) === '7.3.1' );
unset( $appData['./nino/features/all'] );

check( 'it ended without a warning', ninoWarnings() === [] );

echo "\nD. The words\n";

$script = (string) file_get_contents( dirname( __DIR__ ). '/assets/admin-pool.js' ). (string) file_get_contents( dirname( __DIR__ ). '/assets/admin-blocks.js' );
preg_match_all( "~word\\(\\s*'([a-z0-9/-]+)'~", $script, $found );
$wanted = array_values( array_unique( array_merge( [ 'pool/view/3', 'pool/view/4', 'pool/view/table' ], array_filter( $found[1], static fn( string $key ): bool => ( str_starts_with( $key, 'pool/' ) === true || str_starts_with( $key, 'blocks/view' ) === true ) && str_ends_with( $key, '/' ) === false ) ) ) );
$missing = [];
$places = [];

foreach( $wanted as $key )
	foreach( [ 'en_US', 'de_DE' ] as $locale )
		if( isset( $sentences[$locale]['[[/_admin/theme-lab/'. $key. ']]'] ) === false )
			$missing[] = $locale. ' '. $key;
		else
			$places[$key][$locale] = preg_match_all( '/%[sd]/', $sentences[$locale]['[[/_admin/theme-lab/'. $key. ']]'] );

check( 'every word the script asks for about the pool and its views is a sentence of both languages', $wanted !== [] && $missing === [] );
check( '...and has the same number of places in both languages', array_filter( $places, static fn( array $one ): bool => $one['en_US'] !== $one['de_DE'] ) === [] );
check( 'the words of the dialog that took a block from a theme are gone in both languages, and the three that say what was taken are not', array_filter( [ 'en_US', 'de_DE' ], static fn( string $locale ): bool => array_intersect( array_map( static fn( string $end ): string => '[[/_admin/theme-lab/take/block'. $end. ']]', [ '', '/message', '/option', '/variants', '/variants/one', '/none', '/missing' ] ), array_keys( $sentences[$locale] ) ) !== [] ) === []
	&& array_filter( [ 'en_US', 'de_DE' ], static fn( string $locale ): bool => isset( $sentences[$locale]['[[/_admin/theme-lab/take/block/taken]]'], $sentences[$locale]['[[/_admin/theme-lab/take/block/taken/as]]'], $sentences[$locale]['[[/_admin/theme-lab/take/block/named]]'] ) === false ) === [] );

echo "\nF. The same key in the own pool and in the delivered one, and the register of the blocks\n";

// The own block of a key is the block, whole: no file of the delivered block of that key is added to it - in the list, in the copy that is taken, in the picture
$reduced = $heroFull;
unset( $reduced['variants/plain.tpl'] );
$reducedJson = (array) json_decode( $heroFull['block.json'], true );
unset( $reducedJson['variants']['plain'] );
$reduced['block.json'] = (string) json_encode( $reducedJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
poolPut( $features. '/ThemeLab/pool/merge-me', $heroFull );
poolPut( $poolDir. '/merge-me', $reduced );
[ , $list ] = poolCall( $appData, 'pool-list' );
$merged = array_column( array_filter( $list['blocks'] ?? [], static fn( array $row ): bool => $row['source']['key'] === 'pool' ), null, 'key' )['merge-me'] ?? [];
[ , $mergedTaken ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'merge-me', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a key both pools have is the own block with the files it has: the list says one variant and the copy that is taken has the files of the own block and none of the delivered one that it lacks',
	( $merged['own'] ?? null ) === true && ( $merged['variants'] ?? null ) === 1 && ( $mergedTaken['as'] ?? '' ) === 'merge-me'
	&& array_keys( $folder( 'merge-me' ) ) === array_map( static fn( string $path ): string => 'blocks/merge-me/'. $path, array_keys( $reduced ) ) && isset( $folder( 'merge-me' )['blocks/merge-me/variants/plain.tpl'] ) === false );

// A block of the pool of a key that a feature or the project has is no block of the project: the register, the Builder's list and its picture are as they are with no pool
ninoUser( $appData, 'keeper@example.com', [ '/*' ] );
\Nino\Blocks::forget( $appData );
$registerBefore = (string) json_encode( \Nino\Blocks::all( $appData ) );
[ , $offeredBefore ] = poolCall( $appData, 'builder/blocks', [ 'template' => 'page-home' ] );
$named = static function( array $files, string $name ): array {
	$json = (array) json_decode( $files['block.json'], true );
	$json['name'] = [ 'de_DE' => $name, 'en_US' => $name ];

	return [ 'block.json' => (string) json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ] + $files;
};
poolPut( $poolDir. '/hero-full', $named( $heroFull, 'Shadow of the pool, own' ) );
poolPut( $features. '/ThemeLab/pool/header-line', $named( $headerLine, 'Shadow of the pool, delivered' ) );
\Nino\Blocks::forget( $appData );
[ , $offeredAfter ] = poolCall( $appData, 'builder/blocks', [ 'template' => 'page-home' ] );
[ $tileStatus ] = poolCall( $appData, 'builder/tile', [ 'template' => 'page-home', 'key' => 'hero-full' ] );
check( 'a block of the own pool and one of the delivered pool with the key of a block of a feature leave the register as it is, byte for byte: the block of the feature is the block', (string) json_encode( \Nino\Blocks::all( $appData ) ) === $registerBefore
	&& str_contains( $registerBefore, 'Shadow of the pool' ) === false );
check( '...the Builder offers the same blocks, none of the pool - not by the name of the shadow - and draws the block of the feature: 200', $offeredAfter === $offeredBefore && str_contains( (string) json_encode( $offeredAfter ), 'Shadow of the pool' ) === false && $tileStatus === 200 );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );
[ , $list ] = poolCall( $appData, 'pool-list' );
$shadows = array_column( array_filter( $list['blocks'] ?? [], static fn( array $row ): bool => $row['source']['key'] === 'pool' && in_array( $row['key'], [ 'hero-full', 'header-line' ], true ) ), null, 'key' );
check( '...and the pool lists both, as blocks of the pool', array_keys( $shadows ) === [ 'header-line', 'hero-full' ] && $shadows['hero-full']['own'] === true && $shadows['header-line']['own'] === false && $shadows['hero-full']['names']['en_US'] === 'Shadow of the pool, own' );

echo "\nG. A key of a request is never a path\n";

// A block that is a folder beside the pool and one below a folder of it: a key that is a path would find them
poolPut( $dir. '/private/data/theme-lab/sibling-block', $heroFull );
poolPut( $dir. '/private/data/theme-lab/pool/folder/inner-block', $heroFull );
poolPut( $features. '/ThemeLab/sibling-block', $heroFull );
$ownTheme( 'decoy-theme', $under( 'mine-hero', $heroFull ) );
$treeNow = poolTree( $dir );
$stamp = Theme::stamp( $appData );
$answers = [];

foreach( [ '..', '.', '../outside', '../sibling-block', 'folder/inner-block', '../../ThemeLab/sibling-block', 'a/b', 'a\\b', '.hidden', '.work-x', '', 'UPPER', str_repeat( 'a', 41 ), 'mine-hero/../x', "mine-hero\0", '/mine-hero', 'mine-hero/' ] as $block ) {

	foreach( [ [ 'pool', 'pool' ], [ 'own', 'second' ] ] as [ $kind, $key ] ) {

		[ $tileStatus, $tileBody ] = poolCall( $appData, 'pool-tile', [ 'kind' => $kind, 'key' => $key, 'block' => $block ] );
		[ $takeStatus ] = poolCall( $appData, 'pool-take', [ 'kind' => $kind, 'key' => $key, 'block' => $block, 'stamp' => $stamp ] );
		$answers[$kind. ' '. addcslashes( $block, "\0..\37" )] = [ $tileStatus, $takeStatus, isset( $tileBody['token'] ) ];
	}
}

check( 'a block key that is a path, a dot, a name with a dot before it or with a capital, a key that is too long or none is no block of the pool or of a theme: 400 or 404 for the picture and for the take, no draft, nothing written', array_filter( $answers, static fn( array $one ): bool => in_array( $one[0], [ 400, 404 ], true ) === false || in_array( $one[1], [ 400, 404 ], true ) === false || $one[2] === true ) === [] && poolTree( $dir ) === $treeNow );
$answers = [];

foreach( [ [ '..', 'second' ], [ '.', 'second' ], [ 'own', '..' ], [ 'own', '.' ], [ 'own', 'second/..' ], [ 'own', '../second' ], [ 'own', '../own/decoy-theme' ], [ 'own', 'second/../decoy-theme' ], [ '../own', 'decoy-theme' ], [ 'own', 'a/b' ], [ 'own', '../../private' ], [ 'own', '' ], [ '../own', 'second' ], [ 'own/', 'second' ], [ 'pool', '../pool' ], [ 'pool', 'pool/..' ], [ 'shipped', '../own/second' ] ] as [ $kind, $key ] ) {

	[ $tileStatus, $tileBody ] = poolCall( $appData, 'pool-tile', [ 'kind' => $kind, 'key' => $key, 'block' => 'mine-hero' ] );
	[ $takeStatus, $takeBody ] = poolCall( $appData, 'pool-take', [ 'kind' => $kind, 'key' => $key, 'block' => 'mine-hero', 'stamp' => $stamp ] );
	$answers[$kind. '|'. $key] = [ $tileStatus, $takeStatus. ' '. ( $takeBody['code'] ?? '' ), isset( $tileBody['token'] ) ];
}

check( 'a source that is a path - in its kind or in its key - is none of the sources: 404 for the picture, and for the take the 404 of a block the pool has not or the 409 theme_source of a source that is none, no draft, nothing written', array_filter( $answers, static fn( array $one ): bool => $one[0] !== 404 || in_array( $one[1], [ '404 theme-lab_take_block', '409 theme_source' ], true ) === false || $one[2] === true ) === [] && poolTree( $dir ) === $treeNow );
check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $appData );

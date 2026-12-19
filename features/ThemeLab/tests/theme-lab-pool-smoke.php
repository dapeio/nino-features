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
 *															B1. the tile of a block of the working theme - the kind and the key working - and of the demo of a group: the working theme as it is stored, a form of a block, what is off, the right, and the one budget of drafts
 *															   the lab and the window of the pool share
 *															C. taking a block of the pool: a copy in the working theme with the source in block.json, soft, the key it has where the key is taken, the refusals and what they write
 *															D. the words: every key the lab's script asks for about the pool is in both languages with the same number of places
 *															F. a key in both pools is the own block whole; a block of the pool with the key of a block of a feature leaves the register, the list of the Builder and its picture as they are
 *															G. a key of a request - of a block or of a source - is never a path: no picture, no take, nothing written
 *															H. the forms of a block - block.tpl and each variant: the list names them with their labels, the picture is drawn of one of them, with its own style where the room for styles is short,
 *															   and says off for the form that needs a feature that is off and for that form alone; a variant that is none of the block's is refused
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

foreach( [ 'Basis', 'Design', 'Theme', 'Builder', 'ThemeLab', 'Countdown', 'Posts' ] as $name ) {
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

foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab', 'posts' ] as $key )
	if( \Nino\Features::activate( $appData, $key ) !== true )
		throw new \RuntimeException( 'cannot switch on '. $key );

poolRestart( $appData );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

// The blocks the pool has: the own ones in the data of the project, the delivered ones in the folder of the feature. The key both is in both, and the own one is the one that counts
$heroFull = poolFilesOf( $features. '/Basis/blocks/hero-full' );

// The block of the pool that has a standard form and hidden forms: image-compact is the standard, block.tpl and plain are left out of the choice of a page
$heroJson = (array) json_decode( $heroFull['block.json'], true );
$heroJson['standard'] = 'image-compact';
$heroJson['hidden'] = true;
$heroJson['rank'] = 42;
$heroJson['variants']['plain']['hidden'] = true;
$heroFull['block.json'] = (string) json_encode( $heroJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
$headerLine = poolFilesOf( $features. '/Basis/blocks/header-line' );
$launch = poolFilesOf( $features. '/Countdown/blocks/countdown-launch' );
// A block the kernel refuses is listed all the same, and its description is cut to what the list sends (the kernel reads a description up to the same limit, so no block it reads is cut)
$brokenJson = $heroJson;
$brokenJson['description'] = [ 'en_US' => str_repeat( 'long ', 100 ) ];
$brokenBlock = [ 'block.json' => (string) json_encode( $brokenJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n", 'block.tpl' => "[section-wrap]\n[/section-wrap]", 'text/en_US.json' => $heroFull['text/en_US.json'], 'text/de_DE.json' => $heroFull['text/de_DE.json'] ];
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

check( 'one request lists the pool first, the blocks of the features after it and each theme after them, the working theme not among them, with the name in the language of the session and the version of the feature for the pool', $status === 200
	&& array_column( $list['sources'] ?? [], 'key' ) === [ 'pool', 'features', 'nino', 'second', 'third' ] && array_column( $list['sources'], 'kind' ) === [ 'pool', 'features', 'shipped', 'own', 'own' ] && $sources['pool']['name'] === 'Blockpool'
	&& $sources['pool']['version'] === \Nino\Features::get( $appData, 'theme-lab' )['version'] && $sources['second']['name'] === 'Quelle second' );
check( 'the blocks of the pool are the own ones and the delivered ones by key, each said to be the project\'s own or the feature\'s; the key both is in both and the own block is the one that is listed', array_keys( $rows['pool'] ?? [] ) === [ 'bad-one', 'both', 'del-header', 'hero-launch', 'mine-hero' ]
	&& $rows['pool']['mine-hero']['own'] === true && $rows['pool']['bad-one']['own'] === true && $rows['pool']['del-header']['own'] === false && $rows['pool']['both']['own'] === true && $rows['pool']['both']['names']['en_US'] === 'Own header'
	&& $sources['pool']['count'] === 5 && $sources['pool']['more'] === 0 && $sources['pool']['failed'] === false );
check( 'a block has its names in every language, its category, its side and the number of its variants', $rows['pool']['mine-hero']['names'] === [ 'de_DE' => 'Hero mit Vollbild', 'en_US' => 'Hero, full screen' ] && $rows['pool']['mine-hero']['category'] === 'intro' && $rows['pool']['mine-hero']['side'] === 'page'
	&& $rows['pool']['mine-hero']['variants'] === 2 && $rows['pool']['del-header']['side'] === 'header' && $rows['pool']['del-header']['variants'] === 0 );
check( 'a block has its descriptions in every language as block.json writes them, of a pool and of a theme alike; one that is longer than the list sends is cut to BlockPool::MAX_DESCRIPTION, and every block has the map', is_array( $heroJson['description'] ?? null ) === true && $heroJson['description'] !== [] && $rows['pool']['mine-hero']['descriptions'] === $heroJson['description']
	&& $rows['second']['mine-hero']['descriptions'] === $heroJson['description'] && $rows['pool']['bad-one']['descriptions'] === [ 'en_US' => mb_substr( $brokenJson['description']['en_US'], 0, \Nino\Modules\ThemeLab\BlockPool::MAX_DESCRIPTION ) ]
	&& array_filter( $rows['pool'], static fn( array $row ): bool => is_array( $row['descriptions'] ?? null ) === false ) === [] );
check( 'a block of the pool has the rank block.json gives it, 0 to 999, and a block the kernel does not read has 999; the same block in a theme has 999, as Theme::sourceBlocks() does not tell the rank', $rows['pool']['mine-hero']['rank'] === 42 && $rows['pool']['del-header']['rank'] === 10
	&& $rows['pool']['bad-one']['rank'] === 999 && $rows['second']['mine-hero']['rank'] === 999 && $rows['third']['mine-hero']['rank'] === 999 );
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
check( 'on a theme website the Builder offers no block of a feature - the Basis included - and says that they are imported, and it still draws the picture of one: 200', $offerStatus === 200 && in_array( 'hero-full', array_column( $offered['blocks'] ?? [], 'key' ), true ) === false
	&& array_diff( array_column( $offered['blocks'] ?? [], 'source' ), [ 'project', 'theme' ] ) === [] && ( $offered['note'] ?? '' ) === 'import' && $ownStatus === 200 );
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

check( 'the place of the page of a tile has no hint in it and collapses: the page gives an empty place no height and no padding, so that the form of a footer fills the picture', preg_match( '~<main class="theme-lab-place"[^>]*></main>~', (string) $headerPage['body'] ) === 1
	&& str_contains( (string) $headerPage['body'], 'main.theme-lab-place:empty{min-height:0;padding:0}' ) === true );

[ $status, $off ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'hero-launch' ] );
check( 'a block that needs a feature that is off has no draft: the answer says off', $status === 200 && $off === [ 'state' => 'off' ] );
[ $status, $refused ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'bad-one' ] );
check( 'a block the kernel does not read has no draft: the answer says refused and why', $status === 200 && ( $refused['state'] ?? '' ) === 'refused' && ( $refused['reason'] ?? '' ) === $rows['pool']['bad-one']['reason'] );

// A block that brings looks: its parts are read and checked, and its tile is drawn with the looks the working theme has not. The block is the fixture of a header with seven forms and nine looks
$classic = poolFilesOf( __DIR__. '/fixtures/pool/seven-forms-header' );
$ownLooks = $dir. '/private/data/theme-lab/pool';
$partJson = (array) json_decode( $classic['parts/header/part.json'], true );
poolPut( $ownLooks. '/look-header', $classic );
poolPut( $ownLooks. '/look-broken', array_merge( $classic, [ 'parts/header/looks/header-wrap.pill-menu.css' => "body { color: red; }\n" ] ) );
poolPut( $ownLooks. '/look-extra', array_merge( $classic, [ 'parts/header/part.json' => (string) json_encode( $partJson + [ 'tokens' => [ 'header-nav' => [ 'align' => 'center' ] ] ] ) ] ) );
poolPut( $ownLooks. '/look-stray', array_merge( $classic, [ 'parts/header/part.css' => "a { color: red; }\n" ] ) );
// A key of part.json that the kernel itself reads - the tokens, here none - is still no key of the part of a block: the pool holds the contract, the looks and the additions
// A file of a look that part.json does not name is no look of the block
poolPut( $ownLooks. '/look-ghost', array_merge( $classic, [ 'parts/header/looks/header-wrap.ghost.css' => ".header-wrap--look-ghost { margin: 0; }\n" ] ) );
poolPut( $ownLooks. '/look-values', array_merge( $classic, [ 'parts/header/part.json' => (string) json_encode( $partJson + [ 'tokens' => [] ] ) ] ) );
// The additions of a part: the part of a block holds them beside its looks
poolPut( $ownLooks. '/look-mods', array_merge( $classic, [ 'parts/header/part.json' => (string) json_encode( $partJson + [ 'mods' => [ 'header-wrap' => [ 'dense' => [ 'tokens' => [ 'header-wrap.pad' => '1rem' ] ] ] ] ] ) ] ) );

[ , $list ] = poolCall( $appData, 'pool-list' );
$lookRows = [];

foreach( $list['blocks'] ?? [] as $row )
	if( $row['source']['key'] === 'pool' )
		$lookRows[$row['key']] = $row;

check( 'the limit of looks the lab holds is the limit of the kernel: the private constant MAX_LOOKS of Packages', ( new \ReflectionClassConstant( \Nino\Packages::class, 'MAX_LOOKS' ) )->getValue() === \Nino\Modules\ThemeLab\BlockPool::MAX_LOOKS );
check( 'a block with looks is listed with no reason, and the files of its parts do not make it a block the kernel refuses', ( $lookRows['look-header']['reason'] ?? 'not listed' ) === '' && $lookRows['look-header']['variants'] === 6 );
check( 'a look whose css the kernel refuses is the reason of the block, and so is a part.json that holds more than the contract, the looks and the additions', str_contains( (string) ( $lookRows['look-broken']['reason'] ?? '' ), 'pill-menu' ) === true
	&& str_contains( (string) ( $lookRows['look-extra']['reason'] ?? '' ), 'parts/header/part.json' ) === true );
check( 'a part.json that holds a key the kernel reads as well - tokens - is refused by the pool all the same: the reason names the part.json', str_starts_with( (string) ( $lookRows['look-values']['reason'] ?? '' ), 'parts/header/part.json: ' ) === true );
check( 'a part.json that holds additions is a part of a block: the block is listed with no reason', ( $lookRows['look-mods']['reason'] ?? 'not listed' ) === '' );
check( 'a look file that the part.json of its part does not name is the reason of the block, with the file', str_contains( (string) ( $lookRows['look-ghost']['reason'] ?? '' ), 'header-wrap.ghost.css' ) === true );
check( 'a file of a part that is none of the contract and the looks - a part.css - is not read: the block has no reason, and the files the pool reads of it have none', ( $lookRows['look-stray']['reason'] ?? 'not listed' ) === '' && isset( \Nino\Modules\ThemeLab\BlockPool::block( $appData, 'look-stray' )['folder']['parts/header/part.css'] ) === false );

$treeLooks = poolTree( $dir );
[ , $tileLooks ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header' ] );
unset( $appData['./nino/template/swapped'] );
$lookPage = poolAnswer( $appData, (string) ( $tileLooks['address'] ?? '/' ). '?'. ( $tileLooks['query'] ?? '' ) );
check( 'the tile of a block with looks is drawn with them: the working theme has none of them, and the page has the css of its looks, which the stylesheet of the working theme has not', ( $tileLooks['state'] ?? '' ) === 'ok' && $lookPage['statusCode'] === 200
	&& str_contains( (string) $lookPage['body'], 'header-wrap--look-pill-menu' ) === true && str_contains( (string) $lookPage['body'], 'header-wrap--look-side-rail' ) === true && poolTree( $dir ) === $treeLooks );
check( '...the working theme is not changed by drawing it', array_filter( array_keys( $working() ), static fn( string $path ): bool => str_contains( $path, 'pill-menu' ) === true ) === [] );

// A block with additions: the tile is drawn with the additions the working theme lacks, as it is with the looks, and the working theme is not changed by drawing it
$band = poolFilesOf( __DIR__. '/fixtures/pool/mods-band' );
poolPut( $ownLooks. '/mods-band', $band );
$treeBand = poolTree( $dir );
[ , $bandTile ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mods-band' ] );
unset( $appData['./nino/template/swapped'] );
$bandPage = ( $bandTile['state'] ?? '' ) === 'ok' ? poolAnswer( $appData, (string) $bandTile['address']. '?'. $bandTile['query'] ) : [ 'body' => '', 'statusCode' => 0 ];
$bandMods = (array) ( (array) json_decode( $band['parts/section/part.json'], true ) )['mods'];
$bandRules = [];

foreach( $bandMods as $component => $words )
	foreach( array_keys( $words ) as $word )
		$bandRules[] = '.'. $component. '--mod-'. $word. ' {';

check( 'the tile of a block that brings additions is drawn with them: the page has the rule of each addition, which the stylesheet of the working theme has not, and drawing changes nothing on the disk', ( $bandTile['state'] ?? '' ) === 'ok' && $bandPage['statusCode'] === 200 && $bandRules !== []
	&& array_filter( $bandRules, static fn( string $rule ): bool => str_contains( (string) $bandPage['body'], $rule ) === false ) === [] && poolTree( $dir ) === $treeBand );
poolRemove( $ownLooks. '/mods-band' );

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

echo "\nB1. The tiles of the working theme and of the demo of a group, and the drafts they share with the window of the pool\n";

// A block that only the working theme has - the delivered original of the theme and the pool have none of that key - with a form of its own
$stampOf = static fn(): string => Theme::stamp( $appData );
[ $made ] = poolCall( $appData, 'block-make', [ 'name' => 'Lab probe', 'category' => 'content', 'stamp' => $stampOf() ] );
[ $formed ] = poolCall( $appData, 'variant-make', [ 'key' => 'lab-probe', 'label' => 'Wide form', 'form' => 'Plain form', 'stamp' => $stampOf() ] );
check( 'the fixture has a block that only the working theme has, with a variant', $made === 200 && $formed === 200 && isset( $working()['blocks/lab-probe/variants/wide-form.tpl'] ) === true );
[ , $listed ] = poolCall( $appData, 'pool-list' );
check( 'the working theme is no source of the list - the delivered original of it is, and the sources of the project are the others - and no source has the block the working theme made', in_array( 'nino', array_column( $listed['sources'] ?? [], 'key' ), true ) === true && in_array( 'working', array_column( $listed['sources'] ?? [], 'key' ), true ) === false
	&& array_filter( $listed['blocks'] ?? [], static fn( array $row ): bool => $row['key'] === 'lab-probe' ) === [] );
[ $status, $original ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'shipped', 'key' => 'nino', 'block' => 'lab-probe' ] );
check( 'the delivered original of the working theme has no tile for that block: 404, theme-lab_take_block', $status === 404 && ( $original['code'] ?? '' ) === 'theme-lab_take_block' );

// A request of the website that holds a draft leaves the draft held in the process: the next request starts without it, as a new request of a visitor does
$drawn = static function( string $query ) use ( &$appData ): array {

	unset( $appData['./nino/template/swapped'], $appData['./nino/preview/held'] );

	return poolAnswer( $appData, '/?'. $query );
};
$treeWorking = poolTree( $dir );
$stampBefore = $stampOf();
[ $status, $lab ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'working', 'key' => 'working', 'block' => 'lab-probe' ] );
check( 'a block of the working theme has a draft: the kind working and the key working name the working theme - the token, the query, the time, the address and the stamp it was drawn on', $status === 200 && ( $lab['state'] ?? '' ) === 'ok' && preg_match( Preview::TOKEN, (string) ( $lab['token'] ?? '' ) ) === 1
	&& $lab['query'] === Preview::QUERY. '='. $lab['token'] && $lab['ttl'] === Preview::TTL && str_starts_with( (string) ( $lab['address'] ?? '' ), '/' ) === true && ( $lab['stamp'] ?? '' ) === $stampBefore && ( $lab['cut'] ?? null ) === false );
$labPage = $drawn( $lab['query'] );
check( 'the page is the block alone, drawn in the stylesheet of the working theme: its root is in it once, no trace of the editor, no script of the site', $labPage['statusCode'] === 200 && substr_count( (string) $labPage['body'], 'id="lab-probe"' ) === 1 && str_contains( (string) $labPage['body'], '<!--nino:' ) === false && str_contains( (string) $labPage['body'], '<script' ) === false );
check( 'it wrote nothing: the files of the project and the stamp of the working theme are as they were', poolTree( $dir ) === $treeWorking && $stampOf() === $stampBefore );

$heldOf = static function( string $token ) use ( &$appData ): ?array {

	$request = [ '/nino/http/request' => [ 'query' => [ Preview::QUERY => $token ] ] ];

	return Preview::held( $appData, $request, 'theme-lab-tile', ThemeLab::PERM );
};
$held = $heldOf( $lab['token'] );
check( 'the draft is of the kind of the tiles of the pool, and holds the sheet and no files: the looks of the block are the working theme\'s own', $held !== null && is_string( $held['data']['source'] ?? null ) === true && array_key_exists( 'files', $held['data'] ) === false && array_key_exists( 'demo', $held['data'] ) === false );

[ , $renewedLab ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'working', 'key' => 'working', 'block' => 'lab-probe', 'token' => $lab['token'] ] );
check( 'asked for a second time with its token it is the same draft, renewed', ( $renewedLab['token'] ?? '' ) === $lab['token'] );

[ $status, $form ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'working', 'key' => 'working', 'block' => 'lab-probe', 'variant' => 'wide-form' ] );
[ $unknownStatus, $unknown ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'working', 'key' => 'working', 'block' => 'lab-probe', 'variant' => 'none-of-them' ] );
check( 'a form of the block has a draft of its own, and a form it has not is 404, theme-lab_block_variant_unknown', $status === 200 && ( $form['state'] ?? '' ) === 'ok' && $form['token'] !== $lab['token'] && $unknownStatus === 404 && ( $unknown['code'] ?? '' ) === 'theme-lab_block_variant_unknown' );

// The block as the working theme stores it, not as it was delivered: the footer of the theme without its legal line
$footer = (string) $working()['blocks/start-footer/block.tpl'];
Theme::write( $appData, [ 'blocks/start-footer/block.tpl' => str_replace( "\t[footer-legal]\n", '', $footer ) ], $stampOf() );
[ , $stored ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'working', 'key' => 'working', 'block' => 'start-footer' ] );
[ , $delivered ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'shipped', 'key' => 'nino', 'block' => 'start-footer' ] );
$storedPage = $drawn( $stored['query'] );
$deliveredPage = $drawn( $delivered['query'] );
check( 'a block of the working theme is drawn as the working theme stores it - the one the delivered original has is not - and the footer is at the foot of its page', str_contains( (string) $footer, '[footer-legal]' ) === true && str_contains( (string) $storedPage['body'], 'footer-legal' ) === false && str_contains( (string) $deliveredPage['body'], 'footer-legal' ) === true
	&& strpos( (string) $storedPage['body'], 'theme-lab-place' ) < strpos( (string) $storedPage['body'], '<footer' ) );

foreach( [ [ 'working', 'nino' ], [ 'working', '' ], [ 'working', 'pool' ], [ 'working', '..' ], [ 'own', 'working' ], [ 'shipped', 'working' ], [ 'pool', 'working' ], [ 'features', 'working' ] ] as [ $kind, $key ] ) {
	[ $status, $body ] = poolCall( $appData, 'pool-tile', [ 'kind' => $kind, 'key' => $key, 'block' => 'lab-probe' ] );
	$no[$kind. '|'. $key] = $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_take_block' && isset( $body['token'] ) === false;
}

[ $absent ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'working', 'key' => 'working', 'block' => 'nothing-of-that' ] );
[ $path ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'working', 'key' => 'working', 'block' => '../blocks/lab-probe' ] );
check( 'only the key working names the working theme, and only with the kind working; a block it has not and a key that is a path are 404 and 400', array_filter( $no ) === $no && $absent === 404 && $path === 400 );

// A block of the working theme that needs a feature that is off has no draft, and says off: the kernel lists it with what it misses
$offFiles = [];

foreach( $launch as $path => $bytes )
	$offFiles['blocks/launch-copy/'. $path] = $bytes;

$offWritten = Theme::write( $appData, $offFiles, $stampOf() );
[ $status, $offTile ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'working', 'key' => 'working', 'block' => 'launch-copy' ] );
check( 'a block of the working theme that needs a feature that is off has no draft: the answer says off, as for a block of the pool', $offWritten['problem'] === null && $status === 200 && $offTile === [ 'state' => 'off' ] );

// The demo of a group: the page the lab shows for it, in the stylesheet of the working theme
$demoDrafts = [];

foreach( [ 'button', 'header', 'footer', 'section', 'page' ] as $group ) {

	[ $status, $demo ] = poolCall( $appData, 'demo-tile', [ 'group' => $group ] );
	$token = (string) ( $demo['token'] ?? '' );
	$demoHeld = $heldOf( $token );
	$demoDrafts[$group] = [ $status, $demo['state'] ?? '', $demo['address'] ?? '', $demo['stamp'] ?? '', $demoHeld['data'] ?? null ];
}

check( 'the demo of a group has a draft: the token, the query, the time and the address of the start page, and the stamp - for a group that has a demo, and for the page', array_filter( $demoDrafts, static fn( array $one ): bool => $one[0] !== 200 || $one[1] !== 'ok' || $one[2] !== '/' || $one[3] !== Theme::stamp( $appData ) ) === [] );
check( 'the draft holds the demo that is drawn and whether it is the page, and no files: the group of the draft is the server\'s and the page has the demo of the sections', $demoDrafts['button'][4] === [ 'demo' => 'button', 'page' => false ] && $demoDrafts['section'][4] === [ 'demo' => 'section', 'page' => false ] && $demoDrafts['page'][4] === [ 'demo' => 'section', 'page' => true ] );

[ , $buttons ] = poolCall( $appData, 'demo-tile', [ 'group' => 'button' ] );
$demoPage = $drawn( $buttons['query'] );
check( 'the demo is drawn as the lookpool draws it: a page of its own with the components of the group, in the stylesheet of the working theme and without the scripts of the site, kept and indexed by nobody', $demoPage['statusCode'] === 200 && str_contains( (string) $demoPage['body'], '<title>Preview</title>' ) === true
	&& str_contains( (string) $demoPage['body'], 'class="button' ) === true && str_contains( (string) $demoPage['body'], '<script' ) === false && ( $demoPage['header']['Cache-Control'] ?? '' ) === 'no-store' && ( $demoPage['header']['X-Robots-Tag'] ?? '' ) === 'noindex' );
[ , $renewedDemo ] = poolCall( $appData, 'demo-tile', [ 'group' => 'button', 'token' => $buttons['token'] ] );
check( 'a demo asked for a second time with its token is the same draft, renewed', ( $renewedDemo['token'] ?? '' ) === $buttons['token'] );

$none = [];

foreach( [ 'nothing-of-that', '', 'UPPER', '../section', 'section/../button', str_repeat( 'a', 41 ), 'pool' ] as $group ) {
	[ $status, $body ] = poolCall( $appData, 'demo-tile', [ 'group' => $group ] );
	$none[$group] = $status === 200 && $body === [ 'state' => 'demo' ];
}

check( 'a group that has no demo, one that is none and a key that is a path have no draft: state demo, no token', array_filter( $none ) === $none );

// The drafts are held for an account with the right of the lab, and for nobody else
ninoUser( $appData, 'theme-only@example.com', [ Theme::PERM ] );
$denied = [ poolCall( $appData, 'demo-tile', [ 'group' => 'button' ] )[0], poolCall( $appData, 'pool-tile', [ 'kind' => 'working', 'key' => 'working', 'block' => 'lab-probe' ] )[0] ];
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );
check( 'with the right of Theme alone neither the tile of the working theme nor the demo of a group is made: 403', $denied === [ 403, 403 ] );

// One budget, one order: the window of the pool and the lists of the lab ask for drafts of one kind. The newest 192 of them are held, whatever they are the picture of
$asks = [
	'lab'		=> [ 'pool-tile', [ 'kind' => 'working', 'key' => 'working', 'block' => 'lab-probe' ] ],
	'pool'	=> [ 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero' ] ],
	'demo'	=> [ 'demo-tile', [ 'group' => 'button' ] ],
];
$issue = static function( string $of, int $count ) use ( &$appData, $asks ): array {

	$out = [];

	for( $i = 0; $i < $count; $i++ ) {
		[ , $one ] = poolCall( $appData, $asks[$of][0], $asks[$of][1] );
		$out[] = $one;
	}

	return $out;
};
$alive = static function( array $drafts ) use ( $heldOf ): int {

	return count( array_filter( $drafts, static fn( array $one ): bool => $heldOf( $one['token'] ) !== null ) );
};

// A list of the lab of 96 tiles, the window on top of it with its first page of 96, and its second: the 96 of the lab are the oldest and are the ones that go. Measured the same way with a list of 24: the 24 go
$labList = $issue( 'lab', 96 );
$onePage = $issue( 'pool', 96 );
$beforePaging = [ $alive( $labList ), $alive( $onePage ) ];
$twoPages = $issue( 'pool', 96 );
check( 'the lab and the window share the newest 192 drafts: a list of 96 and the first page of the window of 96 are all held, the second page of the window takes the 96 of the lab and no draft of the window', $beforePaging === [ 96, 96 ] && [ $alive( $labList ), $alive( $onePage ), $alive( $twoPages ) ] === [ 0, 96, 96 ] );

// A draft that is asked for with its token is the newest, whoever asked for it: a tile of the lab that is asked for once more before the window pages on stays, the one of the window next to it is the one that goes
$labAgain = $issue( 'lab', 1 )[0];
[ , $labRenewed ] = poolCall( $appData, 'pool-tile', $asks['lab'][1] + [ 'token' => $labAgain['token'] ] );
$issue( 'pool', 191 );
check( 'a tile of the lab that is asked for with its token is the newest of the 192: it is held after 191 drafts of the window, and the one drafted before it is not', ( $labRenewed['token'] ?? '' ) === $labAgain['token'] && $alive( [ $labAgain ] ) === 1 && $alive( $twoPages ) === 0 );
$issue( 'pool', 1 );
check( '...and it is the oldest after one more: the 193rd draft after it takes it, as the first of the window\'s goes in the suite above', $alive( [ $labAgain ] ) === 0 );

// A tile of the lab whose draft is gone is asked for with its token and gets a new draft: another token, a picture that is drawn
[ , $gone ] = poolCall( $appData, 'pool-tile', $asks['lab'][1] + [ 'token' => $labList[0]['token'] ] );
$remade = $drawn( (string) ( $gone['query'] ?? '' ) );
check( 'a token that the session does not hold any more is not renewed: the answer is a new draft, drawn', ( $gone['state'] ?? '' ) === 'ok' && $gone['token'] !== $labList[0]['token'] && substr_count( (string) $remade['body'], 'id="lab-probe"' ) === 1 );

// The demo is a draft of the same kind: it is the newest, and one more is the 193rd of those after it
$demoFirst = $issue( 'demo', 1 )[0];
$issue( 'lab', 191 );
$heldAfter = $alive( [ $demoFirst ] );
$issue( 'lab', 1 );
check( 'the demo of a group counts in the same 192: held with 191 drafts of the lab after it, gone with the 192nd', $heldAfter === 1 && $alive( [ $demoFirst ] ) === 0 );

echo "\nH. The forms of a block: in the list, and one picture for each\n";

/** The forms a list has of a block of a source, [ key => label ] in their order, in the language of the session */
$formsOf = static function( string $locale, string $source, string $block ) use ( &$appData ): ?array {

	\Nino\Runtime::setSessionValue( $appData, './admin/locale', $locale );
	[ , $answer ] = poolCall( $appData, 'pool-list' );

	foreach( $answer['blocks'] ?? [] as $row )
		if( $row['source']['key'] === $source && $row['key'] === $block )
			return [ 'keys' => array_column( (array) ( $row['forms'] ?? [] ), 'key' ), 'labels' => array_column( (array) ( $row['forms'] ?? [] ), 'label' ), 'shape' => array_map( static fn( array $form ): array => array_keys( $form ), (array) ( $row['forms'] ?? [] ) ) ];

	return null;
};

$classicWords = [
	'en_US' => [ 'Bar with a rule', 'Floating', 'Pill menu', 'Stacked', 'With a contact strip', 'Menu over the page', 'Side rail' ],
	'de_DE' => [ 'Leiste mit Linie', 'Schwebend', 'Menü als Pille', 'Gestapelt', 'Mit Kontaktzeile', 'Menü über der Seite', 'Seitenleiste' ],
];
$classicKeys = [ '', 'floating', 'pill-menu', 'stacked', 'top-bar', 'overlay', 'side-rail' ];

foreach( [ 'en_US', 'de_DE' ] as $locale ) {

	$forms = $formsOf( $locale, 'pool', 'look-header' );
	check( 'the list gives a block of the pool every form it has, in the order of block.json - block.tpl first, with the key \'\' - and the label of each in the language of the session: '. $locale,
		$forms !== null && $forms['keys'] === $classicKeys && $forms['labels'] === $classicWords[$locale] && array_unique( $forms['shape'], SORT_REGULAR ) === [ [ 'key', 'label', 'standard', 'hidden', 'missing', 'loop' ] ] );
}

// What block.json says of the standard form and of the hidden forms is in the list for each form: the pool lists a hidden form all the same (it is no choice of a page, and still a picture of the pool)
$flagsOf = static function( string $source, string $block ) use ( &$appData ): array {

	[ , $answer ] = poolCall( $appData, 'pool-list' );

	foreach( $answer['blocks'] ?? [] as $row )
		if( $row['source']['key'] === $source && $row['key'] === $block )
			return array_column( (array) ( $row['forms'] ?? [] ), null, 'key' );

	return [];
};
$flags = $flagsOf( 'pool', 'mine-hero' );
check( 'a block of the pool with a standard form and hidden forms says it for each form: image-compact is the standard, block.tpl and plain are hidden, and all three are listed',
	array_keys( $flags ) === [ '', 'image-compact', 'plain' ] && array_column( $flags, 'standard' ) === [ false, true, false ] && array_column( $flags, 'hidden' ) === [ true, false, true ] );
$flags = $flagsOf( 'second', 'mine-hero' );
check( '...a block of a theme says it the same way: image-compact is the standard form, block.tpl and plain are hidden', array_keys( $flags ) === [ '', 'image-compact', 'plain' ] && array_column( $flags, 'standard' ) === [ false, true, false ] && array_column( $flags, 'hidden' ) === [ true, false, true ] );
$flags = $flagsOf( 'pool', 'look-header' );
check( '...and a block that has none of the two keys has block.tpl as its standard form and no hidden form',
	array_column( $flags, 'standard', 'key' ) === array_replace( array_fill_keys( $classicKeys, false ), [ '' => true ] ) && in_array( true, array_column( $flags, 'hidden' ), true ) === false );
$flags = $flagsOf( 'pool', 'bad-one' );
check( '...a block the kernel refuses has the one form block.tpl, which is the standard form and not hidden', array_keys( $flags ) === [ '' ] && $flags['']['standard'] === true && $flags['']['hidden'] === false );

$heroWords = [ 'en_US' => [ 'Full height', 'Compact', 'No picture' ], 'de_DE' => [ 'Volle Höhe', 'Kompakt', 'Ohne Bild' ] ];

foreach( [ 'en_US', 'de_DE' ] as $locale ) {

	$forms = $formsOf( $locale, 'second', 'mine-hero' );
	check( 'a block of a theme has its forms in the same way, the label of block.tpl among them: '. $locale, $forms !== null && $forms['keys'] === [ '', 'image-compact', 'plain' ] && $forms['labels'] === $heroWords[$locale] );
}

$forms = $formsOf( 'de_DE', 'pool', 'del-header' );
check( 'a block with no variants has the one form block.tpl, labelled with the name of the block; one the kernel refuses has that one form as well, whatever block.json says of variants', $forms !== null && $forms['keys'] === [ '' ] && $forms['labels'] === [ $rows['pool']['del-header']['names']['de_DE'] ]
	&& ( $formsOf( 'de_DE', 'pool', 'bad-one' )['keys'] ?? null ) === [ '' ] && $rows['pool']['bad-one']['variants'] === 2 );

// Two forms of a block are two pictures: each has a draft of its own, the page of each is the block drawn in that form, and the working theme is as it was
$setHeaderLooks( [] );
$formTile = static function( string $kind, string $key, string $block, string $variant ) use ( &$appData ): array {

	[ $status, $answer ] = poolCall( $appData, 'pool-tile', [ 'kind' => $kind, 'key' => $key, 'block' => $block, 'variant' => $variant ] );
	unset( $appData['./nino/template/swapped'] );
	$page = ( $answer['state'] ?? '' ) === 'ok' ? poolAnswer( $appData, (string) $answer['address']. '?'. $answer['query'] ) : [ 'body' => '' ];

	return [ $status, $answer, (string) $page['body'] ];
};
$classicLook = static fn( string $variant ): string => $variant === '' ? 'line' : $variant;
$treeForms = poolTree( $dir );
$formAnswers = [];

foreach( $classicKeys as $variant )
	$formAnswers[$variant] = $formTile( 'pool', 'pool', 'look-header', $variant );

check( 'every form of a block has a picture: 200, the state ok and a token of its own for each', array_filter( $formAnswers, static fn( array $one ): bool => $one[0] !== 200 || ( $one[1]['state'] ?? '' ) !== 'ok' ) === [] && count( array_unique( array_column( array_column( $formAnswers, 1 ), 'token' ) ) ) === 7 );
$wears = static fn( string $body, string $look ): bool => preg_match( '~<header[^>]* class="[^"]*\bheader-wrap--look-'. preg_quote( $look, '~' ). '[ "]~', $body ) === 1;
check( '...and each is the block drawn in that form: the header of its page has the style the template of the form names and the style of no other form', array_filter( $formAnswers, static fn( array $one, string $variant ): bool => array_filter( $classicKeys, static fn( string $other ): bool => $wears( $one[2], $classicLook( $other ) ) === ( $other === $variant ) ) !== $classicKeys, ARRAY_FILTER_USE_BOTH ) === [] );
[ , $noVariant ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header' ] );
unset( $appData['./nino/template/swapped'] );
check( '...the form named by \'\' is block.tpl: its page is the page of a request that names no variant', ( $noVariant['state'] ?? '' ) === 'ok' && (string) poolAnswer( $appData, (string) $noVariant['address']. '?'. $noVariant['query'] )['body'] === $formAnswers[''][2] );
check( '...and the theme as it was: drawing writes nothing', poolTree( $dir ) === $treeForms && array_filter( array_keys( $working() ), static fn( string $path ): bool => str_contains( $path, 'header-wrap.stacked' ) === true ) === [] );

// A theme that has three looks of its own of the component, made as the lab makes them - saved by the screen: with bar that is four of eight, and the block brings seven. Each form is drawn with its own look
$headerJson = (array) json_decode( $headerPart, true );
$ownFiles = [];

foreach( [ 'one', 'two', 'three' ] as $word ) {
	$headerJson['looks']['header-wrap'][$word] = [ 'label' => [ 'de_DE' => $word, 'en_US' => $word ] ];
	$ownFiles['parts/header/looks/header-wrap.'. $word. '.css'] = '.header-wrap--look-'. $word. " { margin: 0; }\n";
}

[ $saveStatus ] = poolCall( $appData, 'save', [ 'stamp' => Theme::stamp( $appData ), 'files' => [ 'parts/header/part.json' => (string) json_encode( $headerJson ) ] + $ownFiles ] );
$crowded = [];

foreach( $classicKeys as $variant )
	$crowded[$variant] = $formTile( 'pool', 'pool', 'look-header', $variant );

check( 'a theme with three looks of its own of header-wrap, saved by the lab, leaves room for four of the seven the block brings: the pictures say that looks were left off', $saveStatus === 200 && count( array_filter( $working(), static fn( string $path ): bool => preg_match( '#^parts/header/looks/header-wrap\.(one|two|three)\.css$#D', $path ) === 1, ARRAY_FILTER_USE_KEY ) ) === 3
	&& array_filter( $crowded, static fn( array $one ): bool => ( $one[1]['cut'] ?? false ) !== true ) === [] );
check( '...and each form is drawn with its own look, though the room is short: the look the template of the form names comes first', array_filter( $crowded, static fn( array $one, string $variant ): bool => ( $one[1]['state'] ?? '' ) !== 'ok' || $wears( $one[2], $classicLook( $variant ) ) === false || count( array_filter( $classicKeys, static fn( string $other ): bool => str_contains( $one[2], 'header-wrap--look-'. $classicLook( $other ) ) ) ) !== 4 , ARRAY_FILTER_USE_BOTH ) === [] );
$setHeaderLooks( [] );

// A variant that is none of the variants of the block is no form: 404 and the words of the variant, no draft, nothing written
$treeForms = poolTree( $dir );
$badForms = [];

foreach( [ [ 'pool', 'pool', 'look-header' ], [ 'own', 'second', 'mine-hero' ], [ 'pool', 'pool', 'del-header' ], [ 'pool', 'pool', 'bad-one' ] ] as [ $kind, $key, $block ] )
	foreach( [ '..', '.x', '.hidden', 'a/b', 'a\\b', 'nope', 'Plain', 'floating/..', '../floating', str_repeat( 'a', 70 ) ] as $variant ) {

		[ $status, $answer ] = poolCall( $appData, 'pool-tile', [ 'kind' => $kind, 'key' => $key, 'block' => $block, 'variant' => $variant ] );

		if( $status !== 404 || ( $answer['code'] ?? '' ) !== 'theme-lab_block_variant_unknown' || ( $answer['field'] ?? '' ) !== 'variant' || isset( $answer['token'] ) === true )
			$badForms[$kind. ' '. $block. ' '. $variant] = [ $status, $answer['code'] ?? '' ];
	}

check( 'a variant that is a path, a name with a dot before it, a name the block has not or a name of another block is 404 with the code theme-lab_block_variant_unknown at the field variant, for the pool and for a theme, and for a block that has no variants or that the kernel refuses: no draft, nothing written', $badForms === [] && poolTree( $dir ) === $treeForms );
check( '...a form of one block is no form of another: the variant of look-header asked of mine-hero is 404', poolCall( $appData, 'pool-tile', [ 'kind' => 'own', 'key' => 'second', 'block' => 'mine-hero', 'variant' => 'floating' ] )[0] === 404 );

// A block the kernel refuses has the one form block.tpl, whatever block.json says of variants: a block of a theme, and a block of the pool whose parts are faulty though the kernel reads the block
$ownTheme( 'refused', $under( 'refused-hero', $brokenBlock ) );
[ , $refusedList ] = poolCall( $appData, 'pool-list' );
$refusedForms = static function( string $source, string $block ) use ( $refusedList ): ?array {

	foreach( $refusedList['blocks'] ?? [] as $row )
		if( $row['source']['key'] === $source && $row['key'] === $block )
			return [ 'keys' => array_column( (array) ( $row['forms'] ?? [] ), 'key' ), 'reason' => $row['reason'] ];

	return null;
};
$themeRefused = $refusedForms( 'refused', 'refused-hero' );
$partsRefused = $refusedForms( 'pool', 'look-broken' );
[ $faultyStatus, $faulty ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-broken', 'variant' => 'floating' ] );
check( 'a block of a theme that the kernel refuses has one form, block.tpl, though its block.json names variants', $themeRefused !== null && $themeRefused['reason'] !== '' && $themeRefused['keys'] === [ '' ] && count( (array) json_decode( $brokenBlock['block.json'], true )['variants'] ) === 2 );
check( 'a block of the pool that the kernel reads and whose parts are faulty has one form as well, and a variant of it is 404 theme-lab_block_variant_unknown for the picture', $partsRefused !== null && $partsRefused['reason'] !== '' && $partsRefused['keys'] === [ '' ]
	&& ( $refusedForms( 'pool', 'look-header' )['keys'] ?? [] ) === $classicKeys && $faultyStatus === 404 && ( $faulty['code'] ?? '' ) === 'theme-lab_block_variant_unknown' );
[ , $long ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header', 'variant' => str_repeat( 'a', 70 ) ] );
check( 'the name of the variant in the sentence of a refusal is cut to 40 characters', ( $long['code'] ?? '' ) === 'theme-lab_block_variant_unknown' && ( $long['params'] ?? [] ) === [ str_repeat( 'a', 40 ) ] );

// A form that needs a feature that is off has no picture - and it is that form alone: the others of the block are drawn. A theme's block is held to the same
$countdown = '[countdown to="2030-06-01 12:00" look="big"]';
$formOff = $heroFull;
$formOff['variants/plain.tpl'] = str_replace( '[section-subtitle ~subtitle]', '[section-subtitle ~subtitle]'. "\n\t\t\t". $countdown, $heroFull['variants/plain.tpl'] );
$baseOffJson = (array) json_decode( $launch['block.json'], true );
$baseOffJson['label'] = [ 'de_DE' => 'Mit Zähler', 'en_US' => 'With a counter' ];
$baseOffJson['variants'] = [ 'calm' => [ 'label' => [ 'de_DE' => 'Ruhig', 'en_US' => 'Calm' ] ] ];
$formOffBase = [ 'block.json' => (string) json_encode( $baseOffJson, JSON_UNESCAPED_UNICODE ), 'variants/calm.tpl' => "[section-wrap id=\"launch-calm\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title ~title tag=\"h2\"]\n\t\t\t[text ~text]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]" ] + $launch;
poolPut( $ownLooks. '/form-off', $formOff );
poolPut( $ownLooks. '/form-off-base', $formOffBase );
$ownTheme( 'forms', $under( 'form-off', $formOff ) + $under( 'form-off-base', $formOffBase ) );
$states = [];

foreach( [ [ 'pool', 'pool' ], [ 'own', 'forms' ] ] as [ $kind, $key ] ) {

	foreach( [ 'form-off' => [ '', 'image-compact', 'plain' ], 'form-off-base' => [ '', 'calm' ] ] as $block => $variants )
		foreach( $variants as $variant )
			$states[$kind. ' '. $block. ' '. $variant] = ( poolCall( $appData, 'pool-tile', [ 'kind' => $kind, 'key' => $key, 'block' => $block, 'variant' => $variant ] )[1]['state'] ?? '' );
}

check( 'a variant whose template needs a feature that is off says off for itself alone - block.tpl and the other variant are drawn - and block.tpl that needs one says off while the variant that needs none is drawn, for the pool and for a theme alike', $states === [
	'pool form-off ' => 'ok', 'pool form-off image-compact' => 'ok', 'pool form-off plain' => 'off', 'pool form-off-base ' => 'off', 'pool form-off-base calm' => 'ok',
	'own form-off ' => 'ok', 'own form-off image-compact' => 'ok', 'own form-off plain' => 'off', 'own form-off-base ' => 'off', 'own form-off-base calm' => 'ok',
] );

// What the list says of each form - the features it needs that are off, and whether it loops over elements - comes from the answer that makes the tile say off, for the pool and for a theme alike. The checks
// are in a function of their own: their names are theirs
( static function() use ( &$appData, $features, $ownLooks, $ownTheme, $under ): void {

	$listed = static function( string $source, string $block, string &$reason = '' ) use ( &$appData ): array {

		foreach( poolCall( $appData, 'pool-list' )[1]['blocks'] ?? [] as $row )
			if( $row['source']['key'] === $source && $row['key'] === $block ) {

				$reason = (string) $row['reason'];

				return array_column( (array) $row['forms'], null, 'key' );
			}

		$reason = 'not listed';

		return [];
	};
	$agree = [];
	$seenOff = 0;
	$seenOn = 0;

	foreach( [ [ 'pool', 'pool' ], [ 'own', 'forms' ] ] as [ $kind, $key ] )
		foreach( [ 'form-off', 'form-off-base' ] as $block )
			foreach( $listed( $key, $block ) as $form => $told ) {

				$off = ( poolCall( $appData, 'pool-tile', [ 'kind' => $kind, 'key' => $key, 'block' => $block, 'variant' => (string) $form ] )[1]['state'] ?? '' ) === 'off';
				$off === true ? $seenOff++ : $seenOn++;

				if( ( $told['missing'] !== [] ) !== $off )
					$agree[] = $kind. ' '. $block. ' "'. $form. '"';
			}

	check( 'the list says of each form that it misses a feature exactly where the tile says off, for a block of the pool and for a block of a theme'. ( $agree !== [] ? ': '. implode( ', ', $agree ) : '' ), $agree === [] && $seenOff > 0 && $seenOn > 0 );

	// The feature a form misses is told by its key and by its name in the language of the session, as the features of the project have it: the one whose folder holds the component the form calls
	$owner = '';

	foreach( \Nino\Features::all( $appData ) as $name => $feature )
		if( is_dir( $feature['dir']. '/components/countdown' ) === true )
			$owner = (string) $name;

	$says = [];
	$session = \Nino\Admin\Admin::sessionLocale( $appData );

	foreach( [ 'en_US', 'de_DE' ] as $locale ) {

		\Nino\Runtime::setSessionValue( $appData, './admin/locale', $locale );
		$says[$locale] = array_values( array_filter( array_column( $listed( 'pool', 'form-off' ), 'missing' ), static fn( array $missing ): bool => $missing !== [] ) );
	}

	\Nino\Runtime::setSessionValue( $appData, './admin/locale', $session );
	$name = static fn( string $locale ): string => \Nino\Features::localized( \Nino\Features::all( $appData )[$owner]['name'] ?? '', $locale );
	check( 'a form that misses a feature says its key and its name in the language of the session, taken from the features of the project: one form of the block says it, the others say none',
		$owner !== '' && $name( 'en_US' ) !== '' && $name( 'de_DE' ) !== '' && $says['en_US'] === [ [ [ 'key' => $owner, 'name' => $name( 'en_US' ) ] ] ] && $says['de_DE'] === [ [ [ 'key' => $owner, 'name' => $name( 'de_DE' ) ] ] ] );

	// Whether a form loops: the blocks of this check call a component that is 'through' without the attributes of a loop (posts), one that has the attributes and is not 'through' (collection-list), the filter of a
	// collection - 'through' as well, and no loop - or nothing of them. What each form is expected to say is read from the register, for the components its template calls
	$list = poolFilesOf( $features. '/Basis/blocks/list-over-elements' );
	$plain = "[section-wrap id=\"list\" ground=\"base\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title ~title tag=\"h2\" size=\"m\"]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]";
	$filtered = "[section-wrap id=\"filter\" ground=\"base\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title ~title tag=\"h2\" size=\"m\"]\n\t\t[/section-col]\n\t[/section-row]\n\t[section-row]\n\t\t[collection-filter][/collection-filter]\n\t[/section-row]\n[/section-wrap]";
	$single = (array) json_decode( $list['block.json'], true );
	unset( $single['variants'], $single['label'] );
	$single = [ 'block.json' => (string) json_encode( $single ), 'variants/offset.tpl' => '' ];
	$blocks = [
		'loop-through'	=> poolFilesOf( $features. '/Posts/blocks/posts-list' ),
		'loop-attrs'		=> $list,
		'loop-some'			=> [ 'block.tpl' => $plain ] + $list,
		'loop-filter'		=> [ 'block.tpl' => $filtered ] + array_diff_key( $single, [ 'variants/offset.tpl' => 1 ] ) + $list,
		'loop-none'			=> [ 'block.tpl' => $plain ] + array_diff_key( $single, [ 'variants/offset.tpl' => 1 ] ) + $list,
	];

	// The files of a block without variants hold no variants/
	foreach( [ 'loop-filter', 'loop-none' ] as $block )
		$blocks[$block] = array_filter( $blocks[$block], static fn( string $path ): bool => str_starts_with( $path, 'variants/' ) === false, ARRAY_FILTER_USE_KEY );

	foreach( $blocks as $block => $files )
		poolPut( $ownLooks. '/'. $block, $files );

	$ownTheme( 'loops', array_merge( ...array_map( static fn( string $block ): array => $under( $block, $blocks[$block] ), array_keys( $blocks ) ) ) );
	$registry = \Nino\Components::components( $appData );

	// Whether a component is a loop by what the register says of it: 'through', or the nodes it holds and the attributes of a loop; the filter is none
	$loops = static fn( string $name ): bool => $name !== 'collection-filter' && ( ( $registry[$name]['through'] ?? false ) === true
		|| ( ( $registry[$name]['children'] ?? '' ) === 'nodes' && array_diff( [ 'sort', 'limit', 'offset', 'query' ], array_keys( (array) ( $registry[$name]['attributes'] ?? [] ) ) ) === [] ) );
	$wrong = [];
	$kinds = [];
	$reason = '';

	foreach( [ 'pool', 'loops' ] as $key )
		foreach( $blocks as $block => $files ) {

			$forms = [ '' => $files['block.tpl'] ];

			foreach( array_keys( (array) ( ( (array) json_decode( $files['block.json'], true ) )['variants'] ?? [] ) ) as $variant )
				$forms[(string) $variant] = $files['variants/'. $variant. '.tpl'];

			$told = $listed( $key, $block, $reason );

			if( $reason !== '' )
				$wrong[] = $key. ' '. $block. ' is refused: '. $reason;

			if( array_keys( $told ) !== array_map( 'strval', array_keys( $forms ) ) )
				$wrong[] = $key. ' '. $block. ' has not the forms of its files';

			foreach( $forms as $form => $text ) {

				preg_match_all( '/\[([a-z][a-z0-9-]*)(?=[\s\]])/', $text, $found );
				$calls = array_values( array_intersect( array_unique( $found[1] ), array_keys( $registry ) ) );
				$expected = array_filter( $calls, $loops ) !== [];
				$kinds[] = [
					$expected,
					array_filter( $calls, static fn( string $call ): bool => $call !== 'collection-filter' && ( $registry[$call]['through'] ?? false ) === true && isset( $registry[$call]['attributes']['sort'] ) === false ) !== [],
					array_filter( $calls, static fn( string $call ): bool => ( $registry[$call]['through'] ?? false ) !== true && $loops( $call ) === true ) !== [],
					in_array( 'collection-filter', $calls, true ),
				];

				if( ( $told[(string) $form]['loop'] ?? null ) !== $expected )
					$wrong[] = $key. ' '. $block. ' "'. $form. '"';
			}
		}

	check( 'the list says of each form whether its template loops over elements, as the register knows the components it calls - posts (through, not the four attributes) and collection-list (the four, not through) do, the filter of a collection alone does not -, for the pool and for a theme'. ( $wrong !== [] ? ': '. implode( ', ', $wrong ) : '' ),
		$wrong === [] && in_array( [ true, true, false, false ], $kinds, true ) === true && in_array( [ true, false, true, false ], $kinds, true ) === true && in_array( [ false, false, false, true ], $kinds, true ) === true && in_array( [ false, false, false, false ], $kinds, true ) === true );
	check( 'the form is told, not the block: a block whose block.tpl has no loop and whose variant has one says false for the one and true for the other', ( $listed( 'pool', 'loop-some' )['']['loop'] ?? null ) === false && count( array_filter( $listed( 'pool', 'loop-some' ), static fn( array $form ): bool => $form['loop'] === true ) ) > 0 );

	// A block the kernel refuses has the one form block.tpl, which misses no feature and loops over nothing
	$refused = [];

	foreach( [ [ 'pool', 'look-broken' ], [ 'refused', 'refused-hero' ] ] as [ $key, $block ] )
		$refused[] = array_map( static fn( array $form ): array => [ $form['key'], $form['missing'], $form['loop'] ], array_values( $listed( $key, $block ) ) );

	check( 'a block that the kernel refuses has one form that misses no feature and does not loop, for the pool and for a theme', $refused === [ [ [ '', [], false ] ], [ [ '', [], false ] ] ] );
} )();

echo "\nB2. The drafts a session keeps\n";

// The session keeps the newest 192 pictures - two pages of 96 tiles -: the draft of the first goes when the 193rd is asked for
$kept = [];

for( $i = 0; $i < 193; $i++ ) {
	[ , $one ] = poolCall( $appData, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero' ] );
	$kept[] = $one;
}

unset( $appData['./nino/template/swapped'] );
$newest = poolAnswer( $appData, (string) $kept[192]['address']. '?'. $kept[192]['query'] );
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
check( 'a session keeps the newest 192 pictures: with the 193rd the first draft is gone - its address is the page any visitor has - and the 192 after it are drawn', count( array_unique( array_column( $kept, 'token' ) ) ) === 193 && str_contains( (string) $oldest['body'], 'id="hero"' ) === false && str_contains( (string) $newest['body'], 'id="hero"' ) === true && str_contains( (string) $second['body'], 'id="hero"' ) === true );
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
[ $secondStatus, $secondBody ] = poolCall( $appData, 'take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'look-header', 'group' => 'header', 'component' => 'header-wrap', 'look' => 'pill-menu', 'stamp' => $stampNow() ] );
check( 'a look the working theme has is not replaced: 409, and the files are what they were', $secondStatus === 409 && ( $working()[$path] ?? '' ) === $before );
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

echo "\nC3. A block that brings additions\n";

// The part of a block may hold additions - words of the kernel that set tokens and have no label, no css and no ground -, and taking the block puts them into the working theme beside the looks of its parts: a template that calls the word has the tokens of it
$modsOf = static fn(): array => (array) ( ( (array) json_decode( (string) ( $working()['parts/section/part.json'] ?? '' ), true ) )['mods'] ?? [] );
poolPut( $dir. '/private/data/theme-lab/pool/mods-band', $band );
poolRestart( $appData );
[ , $bandList ] = poolCall( $appData, 'pool-list' );
$bandRow = array_values( array_filter( $bandList['blocks'] ?? [], static fn( array $row ): bool => $row['key'] === 'mods-band' ) )[0] ?? [];
check( 'a block whose part holds additions is listed with no reason: the pool reads the contract, the looks and the additions of a part', ( $bandRow['reason'] ?? 'not listed' ) === '' && ( $bandRow['variants'] ?? 0 ) === 1 );

$stampBand = static fn(): string => Theme::stamp( $appData );
$sorted = static function( array $mods ): array {

	foreach( $mods as &$words )
		ksort( $words );

	ksort( $mods );

	return $mods;
};
$bandFiles = static fn( array $mods ): array => array_filter( array_keys( $working() ), static fn( string $path ): bool => array_filter( array_keys( $mods ), static fn( string $component ): bool => array_filter( array_keys( $mods[$component] ), static fn( string $word ): bool => $path === 'parts/section/looks/'. $component. '.'. $word. '.css' ) !== [] ) !== [] );
$before = $modsOf();
[ $bandStatus, $bandTaken ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mods-band', 'forms' => [ 'band' ], 'stamp' => $stampBand() ] );
check( 'a block taken with some of its forms - as a new block - brings its additions into the part of the working theme: the tokens of the part of the block, each under its component and word, and nothing else of them', $bandStatus === 200 && ( $bandTaken['as'] ?? '' ) === 'mods-band'
	&& array_diff_key( $bandMods, $before ) !== [] && $sorted( $modsOf() ) === $sorted( $before + $bandMods ) );
$imagePart = (array) json_decode( (string) ( $working()['parts/image/part.json'] ?? '' ), true );
check( 'an addition of a group the working theme has no part of makes the part: it has the contract of the part of the block and the addition', ( $imagePart['contract'] ?? '' ) === ( (array) json_decode( $band['parts/image/part.json'], true ) )['contract'] && ( $imagePart['mods'] ?? [] ) === ( (array) json_decode( $band['parts/image/part.json'], true ) )['mods'] );
check( '...an addition is no look: the answer offers none of them to fetch, and the part has no css file of it', array_filter( (array) ( $bandTaken['looks'] ?? [] ), static fn( array $one ): bool => isset( $bandMods[$one['component']][$one['look']] ) === true ) === []
	&& $bandFiles( $bandMods ) === [] );

// The working theme's own value of an addition is the theme's: a second take of the block puts the forms to the block and leaves the tokens the theme has; an addition the theme lacks comes
$kept = $bandMods;
$kept['section-wrap']['slim']['tokens'] = [ 'section-wrap.space' => '10%' ];
$theme = (array) json_decode( (string) $working()['parts/section/part.json'], true );
$theme['mods'] = [ 'section-wrap' => $kept['section-wrap'] ];
Theme::write( $appData, [ 'parts/section/part.json' => (string) json_encode( $theme ) ], $stampBand() );
poolRestart( $appData );
[ $joinStatus, $joined ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mods-band', 'forms' => [ '' ], 'stamp' => $stampBand() ] );
check( 'a form put to the block the working theme has brings the additions the theme lacks and keeps the ones it has with its own tokens', $joinStatus === 200 && ( $joined['joined'] ?? false ) === true && ( $modsOf()['section-wrap'] ?? [] ) === $kept['section-wrap'] && ( $modsOf()['section-col'] ?? [] ) === $bandMods['section-col'] );

// A word is an addition or a look of a component, never both: where the working theme has the word as a look, the kernel would refuse the part, and the block does not put it
$theme = (array) json_decode( (string) $working()['parts/section/part.json'], true );
unset( $theme['mods']['section-col'] );
$theme['looks']['section-col']['shadow'] = [ 'label' => [ 'de_DE' => 'Schatten', 'en_US' => 'Shadow' ], 'tokens' => [ 'section-col.line' => '100%' ] ];
Theme::write( $appData, [ 'parts/section/part.json' => (string) json_encode( $theme ) ], $stampBand() );
poolRestart( $appData );
[ $lookStatus ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mods-band', 'stamp' => $stampBand() ] );
check( 'a word the working theme has as a look of the component is not put as an addition: the take is 200, the look stays and the part has no such addition', $lookStatus === 200 && isset( $modsOf()['section-col']['shadow'] ) === false
	&& isset( ( (array) json_decode( (string) $working()['parts/section/part.json'], true ) )['looks']['section-col']['shadow'] ) === true );

// The whole block taken as a copy brings them as well
$theme = (array) json_decode( (string) $working()['parts/section/part.json'], true );
unset( $theme['mods'], $theme['looks']['section-col']['shadow'] );

if( ( $theme['looks']['section-col'] ?? null ) === [] )
	unset( $theme['looks']['section-col'] );

Theme::write( $appData, [ 'parts/section/part.json' => (string) json_encode( $theme ) ], $stampBand() );
poolRestart( $appData );
[ $wholeStatus, $whole ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mods-band', 'stamp' => $stampBand() ] );
check( 'the whole block taken as a copy of the block the theme has brings its additions into the part: the key of the copy is another and the part has every addition of the block', $wholeStatus === 200 && ( $whole['as'] ?? 'mods-band' ) !== 'mods-band' && $sorted( $modsOf() ) === $sorted( $bandMods ) );

// Copying a block of the working theme into the own pool: the additions its templates call go with it, as the part of the block, and the copy is no question - an addition is no style that stays behind
poolRestart( $appData );
$copyKey = (string) ( $whole['as'] ?? '' );
[ $copyStatus, $copied ] = poolCall( $appData, 'pool-copy', [ 'block' => $copyKey, 'stamp' => $stampBand() ] );
$copyFolder = \Nino\Modules\ThemeLab\BlockPool::block( $appData, $copyKey )['folder'] ?? [];
$copyPart = (array) json_decode( (string) ( $copyFolder['parts/section/part.json'] ?? '' ), true );
check( 'a block of the working theme that calls additions is copied into the own pool with no question, and the copy holds the additions as the part of the block: the tokens of the theme, no more', $copyStatus === 200 && ( $copied['looks'] ?? null ) === []
	&& $sorted( (array) ( $copyPart['mods'] ?? [] ) ) === $sorted( $bandMods ) && isset( $copyFolder['parts/image/part.json'] ) === false && \Nino\Modules\ThemeLab\BlockPool::partsProblem( $appData, $copyKey, $copyFolder ) === '' );
poolRemove( $dir. '/private/data/theme-lab/pool/'. $copyKey );

// A block of another theme that calls additions: the theme holds their tokens in its own parts, not in the folder of the block, and taking the block - some of its forms, or all of it - brings the ones its templates
// call and no others. The working theme has none of them first
$resetMods = static function() use ( &$appData, $working, $stampBand ): void {

	$theme = (array) json_decode( (string) $working()['parts/section/part.json'], true );
	unset( $theme['mods'] );
	Theme::write( $appData, [ 'parts/section/part.json' => (string) json_encode( $theme ) ], $stampBand() );
};
$resetMods();
$sourcePart = (array) json_decode( poolFilesOf( $shippedDir )['parts/section/part.json'], true );
$sourcePart['mods'] = $bandMods;
$sourcePart['mods']['section-wrap']['tall'] = [ 'tokens' => [ 'section-wrap.space' => '90%' ] ];
$ownTheme( 'fourth', $under( 'mods-band', array_filter( $band, static fn( string $path ): bool => str_starts_with( $path, 'parts/' ) === false, ARRAY_FILTER_USE_KEY ) ) + [ 'parts/section/part.json' => (string) json_encode( $sourcePart ) ] );
poolRestart( $appData );
[ $fromStatus, $fromTaken ] = poolCall( $appData, 'pool-take', [ 'kind' => 'own', 'key' => 'fourth', 'block' => 'mods-band', 'forms' => [ '' ], 'stamp' => $stampBand() ] );
check( 'forms of a block of another theme that calls additions bring the tokens of the parts of that theme: each addition a template of the block calls, and none it does not', $fromStatus === 200 && ( $fromTaken['as'] ?? '' ) === 'mods-band'
	&& $sorted( $modsOf() ) === $sorted( $bandMods ) && isset( $modsOf()['section-wrap']['tall'] ) === false );
$resetMods();
poolRestart( $appData );
[ $fromWhole, $fromAll ] = poolCall( $appData, 'pool-take', [ 'kind' => 'own', 'key' => 'fourth', 'block' => 'mods-band', 'stamp' => $stampBand() ] );
check( 'the whole block of another theme taken as a copy brings them as well', $fromWhole === 200 && ( $fromAll['as'] ?? 'mods-band' ) !== 'mods-band' && $sorted( $modsOf() ) === $sorted( $bandMods ) && isset( $modsOf()['section-wrap']['tall'] ) === false );
$resetMods();
poolRemove( $dir. '/private/data/theme/own/fourth' );

poolRemove( $dir. '/private/data/theme-lab/pool/mods-band' );
poolRestart( $appData );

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
check( 'a block of the pool is taken with no form named: 200, the key the copy has, the stamp that is new, and the folder of the working theme has every file of the block', $status === 200 && ( $taken['as'] ?? '' ) === 'mine-hero' && $taken['stamp'] === Theme::stamp( $appData )
	&& array_keys( $copy ) === array_map( static fn( string $path ): string => 'blocks/mine-hero/'. $path, array_keys( $heroFull ) ) && $copy['blocks/mine-hero/block.tpl'] === $heroFull['block.tpl'] && $copy['blocks/mine-hero/variants/plain.tpl'] === $heroFull['variants/plain.tpl'] );
check( '...the source is in block.json: this feature, the name of the pool and the version of the feature', ( $copyJson['source']['theme'] ?? '' ) === 'theme-lab' && ( $copyJson['source']['name']['en_US'] ?? '' ) === 'Block pool' && ( $copyJson['source']['name']['de_DE'] ?? '' ) === 'Blockpool'
	&& ( $copyJson['source']['version'] ?? '' ) === $sources['pool']['version'] );
check( '...it is soft: no state of the theme is saved, and the answer names the source and the block, and the looks the block names that the working theme has not - a block with no parts has none to fetch', \Nino\Modules\Theme\States::ids( $appData ) === $idsBefore && ( $taken['taken']['block'] ?? '' ) === 'mine-hero'
	&& ( $taken['taken']['source']['key'] ?? '' ) === 'pool' && ( $taken['taken']['source']['name'] ?? '' ) === 'Blockpool' && array_filter( (array) $taken['looks'], static fn( array $one ): bool => $one['fetch'] === true ) === [] );
check( '...the pool is as it was: a copy is a copy', poolFilesOf( $dir. '/private/data/theme-lab/pool/mine-hero' ) === $heroFull );
check( '...the standard form and the hidden forms are in the block.json of the copy as the pool has them, and the kernel reads them so', ( $copyJson['standard'] ?? null ) === 'image-compact' && ( $copyJson['hidden'] ?? null ) === true && ( $copyJson['variants']['plain']['hidden'] ?? null ) === true && array_key_exists( 'hidden', $copyJson['variants']['image-compact'] ) === false
	&& ( \Nino\Blocks::all( $appData )['mine-hero']['standard'] ?? null ) === 'image-compact' && ( \Nino\Blocks::all( $appData )['mine-hero']['hidden'] ?? null ) === true && ( \Nino\Blocks::all( $appData )['mine-hero']['variants']['plain']['hidden'] ?? null ) === true );

[ , $second ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'mine-hero', 'stamp' => Theme::stamp( $appData ) ] );
[ , $fromTheme ] = poolCall( $appData, 'pool-take', [ 'kind' => 'own', 'key' => 'second', 'block' => 'mine-hero', 'stamp' => Theme::stamp( $appData ) ] );
check( 'with no form named, the same key a second time is taken as mine-hero-2 and from a theme as mine-hero-3: the working theme has the three, the key the first one has stays', ( $second['as'] ?? '' ) === 'mine-hero-2' && ( $fromTheme['as'] ?? '' ) === 'mine-hero-3' && $folder( 'mine-hero-2' ) !== [] && $folder( 'mine-hero-3' ) !== []
	&& ( $folder( 'mine-hero' )['blocks/mine-hero/block.tpl'] ?? '' ) === $heroFull['block.tpl'] );
$fromThemeJson = (array) json_decode( (string) ( $folder( 'mine-hero-3' )['blocks/mine-hero-3/block.json'] ?? '' ), true );
check( '...a block taken from a theme has the standard form and the hidden forms of that theme\'s block.json too', ( $fromThemeJson['standard'] ?? null ) === 'image-compact' && ( $fromThemeJson['hidden'] ?? null ) === true && ( $fromThemeJson['variants']['plain']['hidden'] ?? null ) === true );

[ , $both ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'both', 'stamp' => Theme::stamp( $appData ) ] );
$bothJson = (array) json_decode( (string) ( $folder( 'both' )['blocks/both/block.json'] ?? '' ), true );
check( 'a key the own pool and the delivered pool both have is taken from the own one', ( $both['as'] ?? '' ) === 'both' && ( $bothJson['name']['en_US'] ?? '' ) === 'Own header' );
[ , $delivered ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'del-header', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a delivered block is taken as the own one is', ( $delivered['as'] ?? '' ) === 'del-header' && ( $folder( 'del-header' )['blocks/del-header/block.tpl'] ?? '' ) === $headerLine['block.tpl'] );

check( 'what the take wrote is a block of the theme the kernel lists, and the pool is still no block of the project', ( \Nino\Blocks::all( $appData )['mine-hero']['origin'] ?? '' ) === 'theme' && array_key_exists( 'hero-launch', \Nino\Blocks::all( $appData ) ) === false );

echo "\nC3. Taking forms of a block\n";

// The block of the pool with a base form and six variants that has few texts: the variants of it are put to a block of the working theme that has fewer
$pickTpl = static fn( string $extra = '' ): string => "[section-wrap id=\"pick\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title ~title tag=\"h2\"]\n". $extra. "\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]";
$pickJson = [ 'name' => [ 'de_DE' => 'Auswahl', 'en_US' => 'Pick' ], 'description' => [ 'de_DE' => 'Ein Block zum Auswählen.', 'en_US' => 'A block to pick from.' ], 'category' => 'content', 'rank' => 10, 'images' => [],
	'label' => [ 'de_DE' => 'Basis', 'en_US' => 'Base' ], 'variants' => [ 'more' => [ 'label' => [ 'de_DE' => 'Mehr', 'en_US' => 'More' ] ] ] ];
$pickFiles = [ 'block.tpl' => $pickTpl(), 'variants/more.tpl' => $pickTpl( "\t\t\t[text ~note]\n" ), 'text/en_US.json' => "{\n\t\"title\": \"A title\",\n\t\"note\": \"A note\"\n}\n", 'text/de_DE.json' => "{\n\t\"title\": \"Ein Titel\",\n\t\"note\": \"Eine Notiz\"\n}\n" ];

foreach( [ 'extra-1', 'extra-2', 'extra-3', 'extra-4' ] as $extra ) {
	$pickJson['variants'][$extra] = [ 'label' => [ 'de_DE' => 'Extra '. substr( $extra, -1 ), 'en_US' => 'Extra '. substr( $extra, -1 ) ] ];
	$pickFiles['variants/'. $extra. '.tpl'] = $pickTpl( "\t\t\t[text ~note]\n" );
}

$pickFiles['block.json'] = (string) json_encode( $pickJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ). "\n";
ksort( $pickFiles );
poolPut( $ownLooks. '/pick', $pickFiles );
poolPut( $ownLooks. '/pick-hero', $heroFull );
poolPut( $ownLooks. '/look-forms', $classic );
$ownTheme( 'pickers', $under( 'pick', $pickFiles ) + $under( 'theme-hero', $heroFull ) );
$take = static function( string $kind, string $key, string $block, mixed $forms ) use ( &$appData, $stampNow ): array {

	poolRestart( $appData );
	[ $status, $answer ] = poolCall( $appData, 'pool-take', [ 'kind' => $kind, 'key' => $key, 'block' => $block, 'forms' => $forms, 'stamp' => $stampNow() ] );

	return [ $status, $answer ];
};
$pairs = static fn( array $answer ): array => array_column( (array) ( $answer['forms'] ?? [] ), 'as', 'form' );
$meta = static fn( string $block ): array => (array) json_decode( (string) ( $working()['blocks/'. $block. '/block.json'] ?? '' ), true );
$variantsOf = static fn( string $block ): array => array_values( array_map( static fn( string $path ): string => substr( $path, strlen( 'blocks/'. $block. '/variants/' ), -4 ), array_filter( array_keys( $working() ), static fn( string $path ): bool => str_starts_with( $path, 'blocks/'. $block. '/variants/' ) ) ) );

// A block the working theme has not, and a part of its forms: block.tpl, the forms named and the texts, and no other form
[ $status, $partial ] = $take( 'pool', 'pool', 'pick-hero', [ 'plain' ] );
$partialJson = $meta( 'pick-hero' );
check( 'forms of a block the working theme has not: the copy has block.tpl, the form that was named and every text, and not the other forms', $status === 200 && ( $partial['as'] ?? '' ) === 'pick-hero' && ( $partial['joined'] ?? null ) === false
	&& array_keys( $folder( 'pick-hero' ) ) === array_map( static fn( string $path ): string => 'blocks/pick-hero/'. $path, [ 'block.json', 'block.tpl', 'text/de_DE.json', 'text/en_US.json', 'variants/plain.tpl' ] ) && $folder( 'pick-hero' )['blocks/pick-hero/variants/plain.tpl'] === $heroFull['variants/plain.tpl'] );
check( '...block.json names that form alone, the standard form that was not taken is block.tpl - the base is offered, no more hidden -, and the form that was hidden stays hidden; the kernel reads it so', array_keys( (array) ( $partialJson['variants'] ?? [] ) ) === [ 'plain' ] && ( $partialJson['standard'] ?? null ) === ''
	&& array_key_exists( 'hidden', $partialJson ) === false && ( $partialJson['variants']['plain']['hidden'] ?? null ) === true && array_keys( \Nino\Blocks::all( $appData )['pick-hero']['variants'] ?? [] ) === [ 'plain' ] && ( \Nino\Blocks::all( $appData )['pick-hero']['hidden'] ?? null ) === false );
check( '...the answer says each form of the request with the key it has, and the source is in block.json', $pairs( $partial ) === [ 'plain' => 'plain' ] && ( $partialJson['source']['theme'] ?? '' ) === 'theme-lab' );

// The same from a theme, with the standard form among them: it stays the standard form
[ $status, $fromTheme ] = $take( 'own', 'pickers', 'theme-hero', [ 'image-compact', '' ] );
$themeJson = $meta( 'theme-hero' );
check( 'forms of a block of a theme are taken the same way: the standard form that was taken stays the standard form, block.tpl stays hidden, and the source of block.json is the theme', $status === 200 && ( $fromTheme['as'] ?? '' ) === 'theme-hero' && array_keys( (array) ( $themeJson['variants'] ?? [] ) ) === [ 'image-compact' ] && ( $themeJson['standard'] ?? null ) === 'image-compact'
	&& ( $themeJson['hidden'] ?? null ) === true && $pairs( $fromTheme ) === [ 'image-compact' => 'image-compact', '' => '' ] && ( $themeJson['source']['theme'] ?? '' ) === 'pickers' && array_key_exists( 'variants/plain.tpl', array_flip( array_map( static fn( string $path ): string => substr( $path, strlen( 'blocks/theme-hero/' ) ), array_keys( $folder( 'theme-hero' ) ) ) ) ) === false );

// A block of a theme that the working theme has: the forms of the pool block and of a theme block of that key come to it, and the form whose key is taken - image-compact, which mine-hero has - is given the next key
[ $status, $heroJoined ] = $take( 'own', 'second', 'mine-hero', [ 'image-compact', '' ] );
check( 'forms of a block the working theme has are put to it whatever the source: image-compact, which the block has, is image-compact-2, and block.tpl is a variant that has the label of the base form of the source and a number, as that label is one the block has', $status === 200 && ( $heroJoined['as'] ?? '' ) === 'mine-hero' && $pairs( $heroJoined ) === [ 'image-compact' => 'image-compact-2', '' => 'full-height-2' ]
	&& array_keys( (array) ( $meta( 'mine-hero' )['variants'] ?? [] ) ) === [ 'image-compact', 'plain', 'image-compact-2', 'full-height-2' ] && ( $meta( 'mine-hero' )['variants']['image-compact-2']['label']['de_DE'] ?? '' ) === 'Kompakt 2' && ( $meta( 'mine-hero' )['standard'] ?? null ) === 'image-compact' );

// Every form of a block named is the block taken whole: the same files and the same block.json but for the name the copy is given
poolPut( $ownLooks. '/all-hero', $heroFull );
$wholeTake = $take( 'pool', 'pool', 'all-hero', [ '', 'image-compact', 'plain' ] )[1];
[ , $noForms ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'all-hero', 'stamp' => $stampNow() ] );
$unname = static fn( string $block ): array => array_combine( array_map( static fn( string $path ): string => substr( $path, strlen( 'blocks/'. $block. '/' ) ), array_keys( $folder( $block ) ) ), array_map( static fn( string $bytes ): mixed => json_decode( $bytes, true ) ?? $bytes, $folder( $block ) ) );
$wholeFiles = $unname( 'all-hero' );
$noFormsFiles = $unname( 'all-hero-2' );
unset( $wholeFiles['block.json']['name'], $noFormsFiles['block.json']['name'] );
check( 'every form of a block named is the block taken whole: the same files and the same block.json - the standard form, the hidden forms - as a take that names none', ( $wholeTake['as'] ?? '' ) === 'all-hero' && ( $noForms['as'] ?? '' ) === 'all-hero-2' && $wholeFiles === $noFormsFiles && array_keys( $wholeFiles ) === array_keys( $heroFull ) );

// A block the working theme has: the forms come to it, and nothing else of it changes
$working1 = static fn( string $path ): string => (string) ( $working()['blocks/pick/'. $path] ?? '' );
$mineJson = [ 'name' => $pickJson['name'], 'description' => $pickJson['description'], 'category' => 'content', 'rank' => 10, 'images' => [] ];
[ $writeStatus ] = [ Theme::write( $appData, [ 'blocks/pick/block.json' => (string) json_encode( $mineJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ). "\n", 'blocks/pick/block.tpl' => $pickTpl( "\t\t\t[section-subtitle ~subtitle]\n" ), 'blocks/pick/text/en_US.json' => "{\n\t\"title\": \"Mine\",\n\t\"subtitle\": \"My line\"\n}\n", 'blocks/pick/text/de_DE.json' => "{\n\t\"title\": \"Meins\",\n\t\"subtitle\": \"Meine Zeile\"\n}\n" ], $stampNow() )['problem'] ];
$baseTpl = $working1( 'block.tpl' );
$other = $folder( 'pick-hero' );
$treeJoined = poolTree( $dir );
[ $status, $joined ] = $take( 'pool', 'pool', 'pick', [ 'more' ] );
$joinedJson = $meta( 'pick' );
check( 'forms of a block the working theme has: it is 200, the key is the key the block has - no copy with a number - and the block has the form as a variant', $writeStatus === null && $status === 200 && ( $joined['as'] ?? '' ) === 'pick' && ( $joined['joined'] ?? null ) === true && $folder( 'pick-2' ) === [] && $variantsOf( 'pick' ) === [ 'more' ] && $pairs( $joined ) === [ 'more' => 'more' ] );
check( '...block.tpl, the other forms and the name of the block are as they were; the form has the label of the source and the block, which had none, has the label of the base form - its name', $working1( 'block.tpl' ) === $baseTpl && $joinedJson['name'] === $pickJson['name'] && $joinedJson['variants'] === [ 'more' => [ 'label' => [ 'de_DE' => 'Mehr', 'en_US' => 'More' ] ] ]
	&& $joinedJson['label'] === $pickJson['name'] && array_key_exists( 'source', $joinedJson ) === false );
check( '...the texts of the block are kept - Mine stays - and the one the form reads and the block has not is added in each language, with the words of the source', ( json_decode( $working1( 'text/en_US.json' ), true ) ?? [] ) === [ 'title' => 'Mine', 'subtitle' => 'My line', 'note' => 'A note' ]
	&& ( json_decode( $working1( 'text/de_DE.json' ), true ) ?? [] ) === [ 'title' => 'Meins', 'subtitle' => 'Meine Zeile', 'note' => 'Eine Notiz' ] );
check( '...the root of the form has the id of the root of the block, and it is a block the kernel lists with the variant', ( \Nino\Blocks::all( $appData )['pick']['variants']['more']['label']['en_US'] ?? '' ) === 'More' && $working1( 'variants/more.tpl' ) !== '' && ( \Nino\Modules\ThemeLab\Sheet::idOf( $appData, $working1( 'variants/more.tpl' ) ) ) === 'pick' );
check( '...it is one change, soft: no state is saved, and the pool and the block of another key are as they were', \Nino\Modules\Theme\States::ids( $appData ) === $idsBefore && poolFilesOf( $ownLooks. '/pick' ) === array_replace( $pickFiles, [] ) && $folder( 'pick-hero' ) === $other );

// A block whose root has another id: the form is put there with the id of the working block
$otherRoot = str_replace( 'id="pick"', 'id="pick-mine"', $working1( 'block.tpl' ) );
Theme::write( $appData, [ 'blocks/pick/block.tpl' => $otherRoot, 'blocks/pick/variants/more.tpl' => str_replace( 'id="pick"', 'id="pick-mine"', $working1( 'variants/more.tpl' ) ) ], $stampNow() );
[ $status, $rooted ] = $take( 'pool', 'pool', 'pick', [ 'extra-1' ] );
check( 'a block whose root has another id than the root of the source: the template of the form has the id of the root of the block', $status === 200 && \Nino\Modules\ThemeLab\Sheet::idOf( $appData, $working1( 'variants/extra-1.tpl' ) ) === 'pick-mine' && $pairs( $rooted ) === [ 'extra-1' => 'extra-1' ] );

// A form whose key the block has is put under the next key that is free, and so is block.tpl, which a block has once
[ $status, $second ] = $take( 'pool', 'pool', 'pick', [ 'more' ] );
$secondJson = $meta( 'pick' );
check( 'a form whose key the block has is taken as the next key that is free: more is more-2, with the label More 2 in each language, and the answer says so', $status === 200 && $pairs( $second ) === [ 'more' => 'more-2' ] && ( $secondJson['variants']['more-2']['label'] ?? [] ) === [ 'de_DE' => 'Mehr 2', 'en_US' => 'More 2' ]
	&& ( $secondJson['variants']['more']['label']['en_US'] ?? '' ) === 'More' && $folder( 'pick-2' ) === [] );
[ $status, $base ] = $take( 'pool', 'pool', 'pick', [ '' ] );
$baseJson = $meta( 'pick' );
check( 'block.tpl of a block the working theme has is a variant with the label of the base form of the source: Base is the key base, the template is the base template with the id of the block', $status === 200 && $pairs( $base ) === [ '' => 'base' ] && ( $baseJson['variants']['base']['label'] ?? [] ) === [ 'de_DE' => 'Basis', 'en_US' => 'Base' ]
	&& $working1( 'variants/base.tpl' ) === str_replace( 'id="pick"', 'id="pick-mine"', $pickFiles['block.tpl'] ) && $working1( 'block.tpl' ) === $otherRoot );
[ $status, $baseTwice ] = $take( 'pool', 'pool', 'pick', [ '' ] );
$twiceJson = $meta( 'pick' );
check( '...a second time it is base-2, labelled Base 2: the next name that is free', $status === 200 && $pairs( $baseTwice ) === [ '' => 'base-2' ] && ( $twiceJson['variants']['base-2']['label'] ?? [] ) === [ 'de_DE' => 'Basis 2', 'en_US' => 'Base 2' ] && array_keys( $twiceJson['variants'] ) === [ 'more', 'extra-1', 'more-2', 'base', 'base-2' ] );

// A block that has one form and no label shows block.tpl under its name: the base form of the source, which has that name too, is told from it by a number. A hidden form stays hidden, and the picture slots of the source are added
$bareTpl = static fn( string $extra = '' ): string => str_replace( 'id="pick"', 'id="bare"', $pickTpl( $extra ) );
$bareText = [ 'text/en_US.json' => "{\n\t\"title\": \"A title\",\n\t\"note\": \"A note\"\n}\n", 'text/de_DE.json' => "{\n\t\"title\": \"Ein Titel\",\n\t\"note\": \"Eine Notiz\"\n}\n" ];
$bareName = [ 'de_DE' => 'Kahl', 'en_US' => 'Bare' ];
$bareJson = [ 'name' => $bareName, 'description' => $pickJson['description'], 'category' => 'content', 'rank' => 10, 'images' => [ 'background' => $heroJson['images']['background'] ],
	'variants' => [ 'shy' => [ 'label' => [ 'de_DE' => 'Scheu', 'en_US' => 'Shy' ], 'hidden' => true ] ], 'label' => [ 'de_DE' => 'Kahl', 'en_US' => 'Bare' ] ];
poolPut( $ownLooks. '/bare', [ 'block.json' => (string) json_encode( $bareJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n", 'block.tpl' => $bareTpl(), 'variants/shy.tpl' => str_replace( '[section-wrap id="bare"', '[section-wrap id="bare" image="~background"', $bareTpl( "\t\t\t[text ~note]\n" ) ) ] + $bareText );
$bareMine = [ 'name' => $bareName, 'description' => $pickJson['description'], 'category' => 'content', 'rank' => 10, 'images' => [] ];
[ $bareWritten ] = [ Theme::write( $appData, [ 'blocks/bare/block.json' => (string) json_encode( $bareMine, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ). "\n", 'blocks/bare/block.tpl' => $bareTpl(), 'blocks/bare/text/en_US.json' => "{\n\t\"title\": \"A title\"\n}\n", 'blocks/bare/text/de_DE.json' => "{\n\t\"title\": \"Ein Titel\"\n}\n" ], $stampNow() )['problem'] ?? null ];
[ $status, $bareBase ] = $take( 'pool', 'pool', 'bare', [ '' ] );
$bareJsonNow = $meta( 'bare' );
$bareKey = $pairs( $bareBase )[''] ?? '';
check( 'block.tpl put to a block that has no label is told from the base form that the block shows under its name: the label has a number in each language, and the key has it too', $bareWritten === null && $status === 200 && $bareKey !== '' && ( $bareJsonNow['variants'][$bareKey]['label'] ?? [] ) === [ 'de_DE' => 'Kahl 2', 'en_US' => 'Bare 2' ] && str_ends_with( $bareKey, '-2' ) );
[ $status, $bareShy ] = $take( 'pool', 'pool', 'bare', [ 'shy' ] );
$bareShyJson = $meta( 'bare' );
check( 'a form that the source hides is hidden in the block it is put to, and the form that is not hidden has no mark', $status === 200 && ( $bareShyJson['variants']['shy']['hidden'] ?? false ) === true && array_key_exists( 'hidden', $bareShyJson['variants'][$bareKey] ) === false );
check( 'the picture slots of the source that the block has not are added to it, as the slot of the source says it', ( $bareShyJson['images']['background'] ?? null ) === $bareJson['images']['background'] );

// A form that reads a name under an id inside the block - the text a-name, the slot a-portrait - is put to a block that has none of them: the names are the ones the kernel reads of the source, with the id before them
$innerTpl = static fn( string $inside = '' ): string => "[section-wrap id=\"inner\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title ~title tag=\"h2\"]\n\t\t[/section-col]\n". $inside. "\t[/section-row]\n[/section-wrap]";
$innerCard = "\t\t[section-col id=\"inner-a\"]\n\t\t\t[image ~portrait ratio=\"1-1\" decorative]\n\t\t\t[section-title ~name tag=\"h3\"]\n\t\t[/section-col]\n";
$innerJson = [ 'name' => [ 'de_DE' => 'Innen', 'en_US' => 'Inner' ], 'description' => $pickJson['description'], 'category' => 'content', 'rank' => 10, 'images' => [ 'a-portrait' => $heroJson['images']['background'] ],
	'label' => [ 'de_DE' => 'Innen', 'en_US' => 'Inner' ], 'variants' => [ 'card' => [ 'label' => [ 'de_DE' => 'Karte', 'en_US' => 'Card' ] ] ] ];
poolPut( $ownLooks. '/inner', [ 'block.json' => (string) json_encode( $innerJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n", 'block.tpl' => $innerTpl(), 'variants/card.tpl' => $innerTpl( $innerCard ),
	'text/en_US.json' => "{\n\t\"title\": \"A title\",\n\t\"a-name\": \"A name\"\n}\n", 'text/de_DE.json' => "{\n\t\"title\": \"Ein Titel\",\n\t\"a-name\": \"Ein Name\"\n}\n" ] );
$innerMine = [ 'name' => $innerJson['name'], 'description' => $pickJson['description'], 'category' => 'content', 'rank' => 10, 'images' => [] ];
[ $innerWritten ] = [ Theme::write( $appData, [ 'blocks/inner/block.json' => (string) json_encode( $innerMine, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ). "\n", 'blocks/inner/block.tpl' => $innerTpl(), 'blocks/inner/text/en_US.json' => "{\n\t\"title\": \"Mine\"\n}\n", 'blocks/inner/text/de_DE.json' => "{\n\t\"title\": \"Meins\"\n}\n" ], $stampNow() )['problem'] ?? null ];
[ $status, $inner ] = $take( 'pool', 'pool', 'inner', [ 'card' ] );
$innerNow = $meta( 'inner' );
check( 'a form that reads a text and a picture under an id inside the block is put to a block that has neither: it is 200 and joined, the text a-name is added in each language and the slot a-portrait with it', $innerWritten === null && $status === 200 && ( $inner['joined'] ?? null ) === true && $pairs( $inner ) === [ 'card' => 'card' ]
	&& ( json_decode( (string) ( $working()['blocks/inner/text/en_US.json'] ?? '' ), true ) ?? [] ) === [ 'title' => 'Mine', 'a-name' => 'A name' ] && ( json_decode( (string) ( $working()['blocks/inner/text/de_DE.json'] ?? '' ), true ) ?? [] ) === [ 'title' => 'Meins', 'a-name' => 'Ein Name' ]
	&& ( $innerNow['images']['a-portrait'] ?? null ) === $innerJson['images']['a-portrait'] );

// The same block when the working theme has none: block.tpl alone comes with the texts and the slots that block.tpl reads, and the form with what it reads too
$innerFiles = poolFilesOf( $ownLooks. '/inner' );
poolPut( $ownLooks. '/inner-two', $innerFiles );
[ $status, $innerBase ] = $take( 'pool', 'pool', 'inner-two', [ '' ] );
$twoJson = $meta( 'inner-two' );
check( 'block.tpl of a block of the pool that the working theme has not is taken alone: the texts and the slots that only the other form reads are left out, as the kernel refuses a name that no template reads', $status === 200 && ( $innerBase['joined'] ?? null ) === false && array_keys( $twoJson['images'] ?? [] ) === []
	&& ( json_decode( (string) ( $working()['blocks/inner-two/text/en_US.json'] ?? '' ), true ) ?? [] ) === [ 'title' => 'A title' ] && ( $twoJson['variants'] ?? [] ) === [] );
check( '...and the answer names the source the block came from, the pool with its version, as a block taken whole does', ( $innerBase['taken']['source']['key'] ?? '' ) === 'pool' && ( $innerBase['taken']['source']['name'] ?? '' ) === 'Blockpool' && ( $innerBase['taken']['source']['version'] ?? '' ) === $sources['pool']['version'] );
[ $status, $innerCardTwo ] = $take( 'pool', 'pool', 'inner-two', [ 'card' ] );
$twoNow = $meta( 'inner-two' );
check( '...and the form that reads them is put to it afterwards: the text and the slot come with it', $status === 200 && ( $innerCardTwo['joined'] ?? null ) === true && array_keys( $twoNow['images'] ?? [] ) === [ 'a-portrait' ]
	&& ( json_decode( (string) ( $working()['blocks/inner-two/text/en_US.json'] ?? '' ), true ) ?? [] ) === [ 'title' => 'A title', 'a-name' => 'A name' ] );

// The most variants a block has: all or nothing
$treeFull = $working();
[ $status, $most ] = $take( 'pool', 'pool', 'pick', [ 'extra-2', 'extra-3', 'extra-4', 'more' ] );
check( 'forms that would make a block have more variants than the kernel takes are refused with 409 theme-lab_block_variant_most and the most: none of them is written, though the first of them would fit', $status === 409 && ( $most['code'] ?? '' ) === 'theme-lab_block_variant_most' && ( $most['params'] ?? [] ) === [ \Nino\Blocks::MAX_VARIANTS ] && $working() === $treeFull );
[ $status, $fits ] = $take( 'pool', 'pool', 'pick', [ 'extra-2', 'extra-3', 'extra-4' ] );
check( '...as many as the block may have are taken: eight variants, and the kernel reads the block', $status === 200 && count( $meta( 'pick' )['variants'] ) === \Nino\Blocks::MAX_VARIANTS && count( \Nino\Blocks::all( $appData )['pick']['variants'] ) === \Nino\Blocks::MAX_VARIANTS );
$treeFull = $working();
[ $status, $over ] = $take( 'pool', 'pool', 'pick', [ 'more' ] );
check( '...and one more is refused as well', $status === 409 && ( $over['code'] ?? '' ) === 'theme-lab_block_variant_most' && $working() === $treeFull );

// What the request may name
$treeBefore = poolTree( $dir );
$refusals = [];

foreach( [ 'a form the block has not' => [ 'nope' ], 'a path' => [ '../more' ], 'one of two that is none' => [ 'more', 'none-such' ], 'the name of another block\'s form' => [ 'floating' ] ] as $what => $forms ) {

	[ $status, $body ] = $take( 'pool', 'pool', 'pick', $forms );
	$refusals[$what] = [ $status, $body['code'] ?? '', $body['field'] ?? '' ];
}

check( 'a form the block has not is 404 theme-lab_block_variant_unknown at the field forms, though the other forms of the request are there, and nothing is written', array_filter( $refusals, static fn( array $one ): bool => $one !== [ 404, 'theme-lab_block_variant_unknown', 'forms' ] ) === [] && poolTree( $dir ) === $treeBefore && $working() === $treeFull );
$refusals = [];

foreach( [ 'an empty list' => [], 'a text' => 'more', 'a map' => [ 'a' => 'more' ], 'a number in the list' => [ 3 ], 'a list in the list' => [ [ 'more' ] ], 'null' => null, 'too many' => array_fill( 0, 12, 'more' ) ] as $what => $forms ) {

	[ $status, $body ] = $take( 'pool', 'pool', 'pick', $forms );
	$refusals[$what] = [ $status, $body['code'] ?? '', $body['field'] ?? '' ];
}

check( 'a list of forms that is empty or is no list of names is 400 theme-lab_block_forms at the field forms, and nothing is written', array_filter( $refusals, static fn( array $one ): bool => $one !== [ 400, 'theme-lab_block_forms', 'forms' ] ) === [] && $working() === $treeFull );
[ $status, $body ] = $take( 'pool', 'pool', 'nothing-of-that', [ '' ] );
[ $stale, $staleBody ] = poolCall( $appData, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'pick', 'forms' => [ 'extra-1' ], 'stamp' => 'not the stamp' ] );
check( 'a block the source has not is 404 theme-lab_take_block, and a stamp that is not the working theme\'s is 409 theme-lab_changed, with forms as without them', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_take_block' && $stale === 409 && ( $staleBody['code'] ?? '' ) === 'theme-lab_changed' && $working() === $treeFull );
[ $status, $body ] = $take( 'pool', 'pool', 'bad-one', [ '' ] );
check( 'a block the kernel does not read is refused with forms as it is without them', $status >= 400 && $folder( 'bad-one' ) === [] );
ninoUser( $appData, 'theme-only@example.com', [ Theme::PERM ] );
[ $status ] = $take( 'pool', 'pool', 'pick', [ 'extra-1' ] );
check( 'SAFETY: with the right of Theme alone forms are not taken: 403 and nothing is written', $status === 403 && $working() === $treeFull );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

// The looks a take offers are those of the forms that were taken
[ $status, $whole ] = $take( 'pool', 'pool', 'look-forms', [ 'floating', 'pill-menu' ] );
$offerOf = static fn( array $answer ): array => array_map( static fn( array $one ): string => $one['component']. '.'. $one['look'], (array) ( $answer['looks'] ?? [] ) );
$wholeOffer = $offerOf( $whole );
sort( $wholeOffer );
check( 'forms of a block that brings looks: the looks offered are those the templates of the forms name - the base form is not among them, and the looks the parts bring and no form names are not offered', $status === 200 && $wholeOffer === [ 'header-wrap.floating', 'header-wrap.pill-menu' ] );
[ $status, $joinedLooks ] = $take( 'pool', 'pool', 'look-forms', [ 'stacked' ] );
$joinedOffer = $offerOf( $joinedLooks );
check( '...and those of the form that is put to a block the theme has are the form\'s alone: the looks of the forms it has are not offered a second time', $status === 200 && ( $joinedLooks['joined'] ?? null ) === true && $joinedOffer === [ 'header-wrap.stacked' ] );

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

$script = (string) file_get_contents( dirname( __DIR__ ). '/assets/admin-pool.js' ). (string) file_get_contents( dirname( __DIR__ ). '/assets/admin-blocks.js' ). (string) file_get_contents( dirname( __DIR__ ). '/assets/admin.js' );
preg_match_all( "~word\\(\\s*'([a-z0-9/-]+)'~", $script, $found );
// The words the descriptions of the two pools name in a table - 'lookpool/title' - and the words of the errors of a request that is asked for with the key of a sentence
preg_match_all( "~'((?:look)?pool/[a-z0-9/-]+)'~", $script, $tabled );
preg_match_all( "~'/_admin/theme-lab/(error/(?:look)?pool[a-z0-9/-]*)'~", $script, $errors );
$wanted = array_values( array_unique( array_merge( [ 'pool/view/3', 'pool/view/4', 'pool/view/table' ], $errors[1], array_filter( array_merge( $found[1], $tabled[1] ), static fn( string $key ): bool => ( str_starts_with( $key, 'pool/' ) === true || str_starts_with( $key, 'lookpool/' ) === true || str_starts_with( $key, 'looks/pool' ) === true || str_starts_with( $key, 'blocks/view' ) === true ) && str_ends_with( $key, '/' ) === false ) ) ) );
$missing = [];
$places = [];

foreach( $wanted as $key )
	foreach( [ 'en_US', 'de_DE' ] as $locale )
		if( isset( $sentences[$locale]['[[/_admin/theme-lab/'. $key. ']]'] ) === false )
			$missing[] = $locale. ' '. $key;
		else
			$places[$key][$locale] = preg_match_all( '/%[sd]/', $sentences[$locale]['[[/_admin/theme-lab/'. $key. ']]'] );

check( 'every word the script asks for about the pools - the block pool, the look pool - and their views is a sentence of both languages', $wanted !== [] && $missing === [] && in_array( 'lookpool/title', $wanted, true ) === true && in_array( 'error/lookpool/take', $wanted, true ) === true && in_array( 'looks/pool', $wanted, true ) === true );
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

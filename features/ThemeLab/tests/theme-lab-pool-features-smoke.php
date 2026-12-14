<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-pool-features-smoke.php		Contract test for the blocks of the header and the footer that features bring, as the block pool of the lab offers them: listed with the pool, drawn as a tile, taken into the working theme
 *																			and made the standard form there, through the real actions of the panel and real requests of the website
 *
 *																			A. the offer: the blocks of the register of a feature that is on, of the category header or footer - no block of a page, no block of a feature that is off, none of the working theme -,
 *																			   each told by its source; the sources and the blocks of the pool are the pool's as they were
 *																			B. the picture of a tile: the block drawn as the pool draws its blocks, and a key or a source that is none refused
 *																			C. taking a block: a copy in the working theme under a key the register does not hold, with its source in block.json, soft; the same block taken a second time is a second copy;
 *																			   the register lists the feature's block and the copy side by side
 *																			D. the copy is the header of the website after "standard form": the page shows its markup in a header; the footer the same
 *																			E. the right: every action asks for it and nothing is written without it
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

// The features directory of this run: the features the lab asks for and the Menu, which brings a header and calls its own component
$features = sys_get_temp_dir(). '/nino-theme-lab-pool-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => pfRemove( $features ) );

foreach( [ 'Basis', 'Design', 'Theme', 'Builder', 'ThemeLab', 'Menu' ] as $name ) {
	pfCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );
	pfRemove( $features. '/'. $name. '/tests' );
}

// The delivered pool of this run is none: what the pool holds is held by the suites of the pool
pfRemove( $features. '/ThemeLab/pool' );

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

foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab', 'menu' ] as $key )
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

$before = pfTree( $dir );
[ $status, $list ] = pfCall( $appData, 'pool-list' );
$offered = $rowsOf( $list, 'features' );
check( 'the blocks of the header and the footer of the features that are on are offered, by key, each told by its source, and no block of a page', $status === 200 && array_keys( $offered ) === [ 'footer-columns', 'header-line', 'menu-header' ]
	&& array_unique( array_column( array_column( $offered, 'source' ), 'key' ) ) === [ 'features' ] && array_column( $offered, 'side', 'key' ) === [ 'footer-columns' => 'footer', 'header-line' => 'header', 'menu-header' => 'header' ]
	&& array_filter( $offered, static fn( array $row ): bool => $row['reason'] !== '' || $row['own'] !== false || $row['covers'] !== false ) === [] );
check( 'the names are the blocks\' own, in both languages', ( $offered['menu-header']['names']['de_DE'] ?? '' ) === 'Kopfbereich mit Menü und Panels' && ( $offered['header-line']['names']['en_US'] ?? '' ) === 'Header in one line' );
check( 'the pool is as it was: no source of the features among its sources, no block of the pool of them', array_column( $list['sources'] ?? [], 'key' ) === [ 'pool', 'nino' ] && $rowsOf( $list, 'pool' ) === [] && ( array_column( $list['sources'], 'count', 'key' )['pool'] ?? -1 ) === 0 );
check( 'looking changed nothing on the disk of the project', pfTree( $dir ) === $before && \Nino\Modules\Theme\States::ids( $appData ) === [] );
$origins = array_map( static fn( array $block ): string => $block['origin'], array_intersect_key( \Nino\Blocks::all( $appData ), $offered ) );
ksort( $origins );
check( 'the register holds the three blocks, each of its feature', $origins === [ 'footer-columns' => 'basis', 'header-line' => 'basis', 'menu-header' => 'menu' ] );

echo "\nB. The picture of a tile\n";

[ $status, $tile ] = pfCall( $appData, 'pool-tile', [ 'kind' => 'features', 'key' => 'features', 'block' => 'menu-header', 'variant' => '', 'token' => '' ] );
check( 'a block of a feature has a tile like a block of the pool: a draft with a token', $status === 200 && ( $tile['state'] ?? '' ) === 'ok' && is_string( $tile['token'] ?? null ) === true && $tile['token'] !== '' );
[ $status, $none ] = pfCall( $appData, 'pool-tile', [ 'kind' => 'features', 'key' => 'features', 'block' => 'hero-full', 'variant' => '' ] );
check( 'a block of a page is no block of the features: 404, theme-lab_take_block', $status === 404 && ( $none['code'] ?? '' ) === 'theme-lab_take_block' );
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
check( 'a block of a feature is taken, with no form named: 200, soft - no state is kept -, under a key the register does not hold, since the register holds the feature\'s', $status === 200 && $copy === 'menu-header-2' && \Nino\Modules\Theme\States::ids( $appData ) === [] && $copy !== 'menu-header' );
$inside = array_combine( array_map( static fn( string $path ): string => substr( $path, strlen( 'blocks/'. $copy. '/' ) ), array_keys( $files ) ), $files );
ksort( $inside );
check( '...the copy has the files of the block, byte for byte but for block.json, which says where the copy comes from', array_map( static fn( string $bytes ): mixed => json_decode( $bytes, true ) ?? $bytes, array_diff_key( $inside, [ 'block.json' => 1 ] ) ) === array_map( static fn( string $bytes ): mixed => json_decode( $bytes, true ) ?? $bytes, array_diff_key( $origin, [ 'block.json' => 1 ] ) ) && array_keys( $inside ) === array_keys( $origin )
	&& ( json_decode( $inside['block.json'] ?? '', true )['source']['theme'] ?? '' ) === 'theme-lab' && ( json_decode( $inside['block.json'] ?? '', true )['category'] ?? '' ) === 'header' );
$all = \Nino\Blocks::all( $appData );
check( '...block.json names the block of the features as the source: the name of that source, in both languages, and the version of the lab', ( json_decode( $inside['block.json'] ?? '', true )['source']['name'] ?? [] ) === [ 'en_US' => 'Blocks of features', 'de_DE' => 'Blöcke der Features' ]
	&& ( json_decode( $inside['block.json'] ?? '', true )['source']['version'] ?? '' ) === \Nino\Features::get( $appData, 'theme-lab' )['version'] );
check( '...the register lists the feature\'s block as it was and the copy as a block of the theme, the two side by side', ( $all['menu-header']['origin'] ?? '' ) === 'menu' && ( $all[$copy]['origin'] ?? '' ) === 'theme' && ( $all[$copy]['category'] ?? '' ) === 'header' && ( $all[$copy]['side'] ?? '' ) === 'header' && ( $all[$copy]['missing'] ?? [ 'x' ] ) === [] );
[ , $listed ] = pfCall( $appData, 'block-list' );
check( '...the lab lists the copy among the blocks of the working theme', in_array( $copy, array_column( $listed['blocks'] ?? [], 'key' ), true ) === true );

[ $status, $second ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'menu-header', 'stamp' => Theme::stamp( $appData ) ] );
check( 'the same block taken a second time, with no form named, is a second copy under the next free key', $status === 200 && ( $second['as'] ?? '' ) === 'menu-header-3' && isset( $working()['blocks/menu-header-3/block.tpl'] ) === true && isset( $working()['blocks/menu-header-2/block.tpl'] ) === true );

// Forms: a block of a feature has one form, block.tpl, and the register holds its key, so that the forms are never put to a block of the working theme: they make a copy, under a key that is free
[ $status, $forms ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'menu-header', 'forms' => [ '' ], 'stamp' => Theme::stamp( $appData ) ] );
$formsCopy = array_filter( $working(), static fn( string $path ): bool => str_starts_with( $path, 'blocks/menu-header-4/' ), ARRAY_FILTER_USE_KEY );
check( 'the form of a block of a feature that is named by \'\' makes the same copy as a take that names none: the next key that is free, every file of the block, the form said with the key it has', $status === 200 && ( $forms['as'] ?? '' ) === 'menu-header-4' && ( $forms['joined'] ?? null ) === false && ( $forms['forms'] ?? [] ) === [ [ 'form' => '', 'as' => '' ] ]
	&& array_map( static fn( string $path ): string => substr( $path, strlen( 'blocks/menu-header-4/' ) ), array_keys( $formsCopy ) ) === array_keys( $inside ) );
[ $status, $none ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'menu-header', 'forms' => [ 'slim' ], 'stamp' => Theme::stamp( $appData ) ] );
[ $emptyStatus, $empty ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'menu-header', 'forms' => [], 'stamp' => Theme::stamp( $appData ) ] );
check( 'a form the block of the feature has not is 404 theme-lab_block_variant_unknown and an empty list of forms 400 theme-lab_block_forms, and nothing is written', $status === 404 && ( $none['code'] ?? '' ) === 'theme-lab_block_variant_unknown' && $emptyStatus === 400 && ( $empty['code'] ?? '' ) === 'theme-lab_block_forms'
	&& isset( $working()['blocks/menu-header-5/block.tpl'] ) === false );

[ $status, $kept ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'menu-header', 'stamp' => $stamp ] );
check( 'a stamp that is not the working theme\'s is 409 theme-lab_changed', $status === 409 && ( $kept['code'] ?? '' ) === 'theme-lab_changed' );
[ $status, $kept ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'page-header', 'stamp' => Theme::stamp( $appData ) ] );
check( 'a block that is none of the features\' blocks of the header and the footer is 404 theme-lab_take_block, and nothing is written', $status === 404 && ( $kept['code'] ?? '' ) === 'theme-lab_take_block' && isset( $working()['blocks/page-header-2/block.tpl'] ) === false && isset( $working()['blocks/page-header/block.tpl'] ) === false );

// Duplicate: a block of the features into the own pool, under a key the pool and the register hold none of
$ownPool = $dir. '/private/data/theme-lab/pool';
[ $status, $made ] = pfCall( $appData, 'pool-duplicate', [ 'kind' => 'features', 'key' => 'features', 'block' => 'header-line', 'names' => [ 'en_US' => 'My line', 'de_DE' => 'Meine Zeile' ] ] );
$dupKey = (string) ( $made['key'] ?? '' );
$dup = pfFilesOf( $ownPool. '/'. $dupKey );
$dupJson = (array) json_decode( $dup['block.json'] ?? '', true );
check( 'a block of the features is duplicated into the own pool: 200, a key of its own, the files of the block there with the names the request gave and the block of the features as the source', $status === 200 && $dupKey !== '' && $dupKey !== 'header-line' && isset( $dup['block.tpl'] ) === true
	&& ( $dupJson['name'] ?? [] ) === [ 'de_DE' => 'Meine Zeile', 'en_US' => 'My line' ] && ( $dupJson['source']['name'] ?? [] ) === [ 'en_US' => 'Blocks of features', 'de_DE' => 'Blöcke der Features' ] );
[ , $list ] = pfCall( $appData, 'pool-list' );
check( '...the pool lists it as an own block, and the blocks of the features are as they were', ( $rowsOf( $list, 'pool' )[$dupKey]['own'] ?? null ) === true && array_keys( $rowsOf( $list, 'features' ) ) === [ 'footer-columns', 'header-line', 'menu-header' ] );
[ $status, $none ] = pfCall( $appData, 'pool-duplicate', [ 'kind' => 'features', 'key' => 'pool', 'block' => 'header-line', 'names' => [ 'en_US' => 'X' ] ] );
check( 'a source that is none duplicates nothing: 404', $status === 404 && ( $none['code'] ?? '' ) === 'theme-lab_take_block' );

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
check( 'a footer of a feature the same: taken and made the standard form, the website draws a footer with its markup', $foot === 'footer-columns-2' && preg_match( '~<footer[^>]*>.*footer-legal~s', $html ) === 1 && ( (array) json_decode( $working()['theme.json'] ?? '', true ) )['frames']['footer'] === $foot );

echo "\nE. A feature that is off\n";

\Nino\Features::deactivate( $appData, 'menu' );
\Nino\Blocks::forget( $appData );
[ , $list ] = pfCall( $appData, 'pool-list' );
check( 'the block of a feature that is off is not offered, the others are', array_keys( $rowsOf( $list, 'features' ) ) === [ 'footer-columns', 'header-line' ] );
[ $status, $off ] = pfCall( $appData, 'pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => 'menu-header', 'stamp' => Theme::stamp( $appData ) ] );
check( '...and cannot be taken: 404 theme-lab_take_block', $status === 404 && ( $off['code'] ?? '' ) === 'theme-lab_take_block' );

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

check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $appData );

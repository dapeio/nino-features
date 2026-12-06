<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-catalogue-smoke.php		Contract test for the feature ThemeCatalogue over the features of this catalogue: the list of the themes, the picture of one, and the activation of
 *															one through the real actions of the panel
 *
 *															A. the feature: the manifest, the right, the panel in the registry with its twelve actions
 *															B. the list: the three origins - the delivered theme, an installed package, two themes of the project, one with a picture -, each with its
 *															   name in the language of the session, key, version, licence and whether it has a picture; the working theme by key and version, the first of own,
 *															   installed and delivered; the list changes nothing on the disk
 *															C. the picture: the bytes of the preview as a data address, none for a theme without one, for a file that is no picture, for a theme that is not there
 *															D. the activation: the state made, the working theme replaced by the theme of the card, the report with what rests and what the pages name that the
 *															   new theme lacks - blocks and variants a page of the project carries the marks of, and looks that a page of the project writes; a theme that vanished
 *															   between the list and the click is refused with its words; a working theme that moved is refused; a failed refusal leaves nothing
 *															E. a website that is no theme website: the list shows, an activation is refused with the code the script turns into its hint, and nothing is written
 *															F. every action asks for the right of the panel, the right of Theme does not open it, and the tick of the maintenance mode asks the right of the module
 *
 *	Usage: php features/ThemeCatalogue/tests/theme-catalogue-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeCatalogue/tests/theme-catalogue-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeCatalogue;

$words = static fn( string $de, string $en ): array => [ 'de_DE' => $de, 'en_US' => $en ];
$json = static fn( array $data ): string => json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";

// The smallest WebP the kernel takes as the picture of a theme
$webp = (string) base64_decode( 'UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==' );

/**
 *	A theme of the smallest form - theme.json and nothing else - or with a block of the key hero-probe that has the variant image-compact and not plain
 *
 *	@param		string		$key
 *	@param		string		$version
 *	@param		string		$license
 *	@param		bool			$block				Whether the theme has the block hero-probe
 *	@param		string|null								$picture			The bytes of its preview.webp, null for none
 *
 *	@return 	array											path => bytes
 */
function catTheme( string $key, string $version, string $license, bool $block = false, ?string $picture = null ): array {

	global $json, $words;

	$files = [ 'theme.json' => \Nino\Modules\Theme\Store::form( 'theme.json', $json( [ 'key' => $key, 'version' => $version, 'name' => $words( 'Probe '. $key. ' (de)', 'Probe '. $key. ' (en)' ), 'description' => $words( 'Ein Theme zum Prüfen.', 'A theme to test.' ), 'license' => $license ] ) ) ];

	if( $picture !== null )
		$files['preview.webp'] = $picture;

	if( $block === true ) {

		$from = NINO_FEATURES_DIR. '/Basis/blocks/hero-full';
		$meta = (array) json_decode( (string) file_get_contents( $from. '/block.json' ), true );
		unset( $meta['variants']['plain'] );
		$meta['source'] = [ 'theme' => 'nino', 'name' => 'Nino', 'version' => '1.0.0' ];
		$tpl = (string) file_get_contents( $from. '/block.tpl' );

		$files['blocks/hero-probe/block.json'] = \Nino\Modules\Theme\Store::form( 'blocks/hero-probe/block.json', $json( $meta ) );
		$files['blocks/hero-probe/block.tpl'] = $tpl;
		$files['blocks/hero-probe/variants/image-compact.tpl'] = (string) file_get_contents( $from. '/variants/image-compact.tpl' );
		$files['blocks/hero-probe/text/de_DE.json'] = (string) file_get_contents( $from. '/text/de_DE.json' );
		$files['blocks/hero-probe/text/en_US.json'] = (string) file_get_contents( $from. '/text/en_US.json' );
	}

	ksort( $files, SORT_STRING );

	return $files;
}

/** Put the files of a theme into the themes of the project, as a folder */
function catOwn( string $sandbox, string $key, array $files ): void {

	foreach( $files as $path => $bytes ) {
		is_dir( dirname( $sandbox. '/private/data/theme/own/'. $key. '/'. $path ) ) === true || mkdir( dirname( $sandbox. '/private/data/theme/own/'. $key. '/'. $path ), 0755, true );
		file_put_contents( $sandbox. '/private/data/theme/own/'. $key. '/'. $path, $bytes );
	}
}

/** The files of a folder, relative path => md5, none where there is no folder; what the kernel keeps on its own - the hidden folders (locks, logs, backups, sessions) and the register - is left out */
function catTree( string $base ): array {

	$tree = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && preg_match( '~/\\.|^/private/config\\.php$~', substr( $file->getPathname(), strlen( $base ) ) ) !== 1 )
			$tree[substr( $file->getPathname(), strlen( $base ) )] = md5_file( $file->getPathname() );

	ksort( $tree );

	return $tree;
}

/** The next request: the register is read anew and the modules start */
function catRestart( array &$appData ): void {

	$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
	unset( $appData['/nino/html/assets']['/.cache/style.css'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of the panel, as the workbench sends it */
function catCall( array &$appData, string $action, array $data = [] ): array {

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, 'theme-catalogue/'. $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/**
 *	A project with the features switched on and a signed-in account that holds the right of the panel
 *
 *	@param		bool			$withPage			Whether the project has a page of its own - then it is no theme website
 *
 *	@return 	array											$appData
 */
$project = static function( bool $withPage ): array {

	$appData = ninoSandbox( 'theme-catalogue' );
	$dir = ninoSandboxDir( $appData );

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

	if( $withPage === true ) {
		$appData['/nino/http/routes']['GET://'] = [ 'uri' => '/start', 'body' => '[template /templates/page-start]', 'navs' => [ 'main' => 1 ] ];
		\Nino\AppData::writeContentData( $appData, [ '/nino/http/routes' ] );
	}

	foreach( [ 'basis', 'design', 'theme', 'theme-catalogue', 'builder' ] as $key )
		if( \Nino\Features::activate( $appData, $key ) !== true )
			throw new \RuntimeException( 'cannot switch on '. $key );

	catRestart( $appData );
	ninoUser( $appData, 'maker@example.com', [ ThemeCatalogue::PERM ] );

	return $appData;
};

echo "\nA. The feature\n";

$manifest = \Nino\Features::manifest( dirname( __DIR__ ) );
check( 'the manifest validates and is written for this kernel: the key theme-catalogue, Theme required and nothing else, no data of its own, no setting', is_array( $manifest ) === true && $manifest['key'] === 'theme-catalogue'
	&& \Nino\Features::satisfies( (string) $manifest['nino'] ) === true && $manifest['requires'] === [ 'theme' ] && $manifest['data'] === [] && $manifest['settings'] === [] );
check( 'the right of the panel is /_admin/theme-catalogue/manage', ThemeCatalogue::PERM === '/_admin/theme-catalogue/manage' && \Nino\Modules\ThemeCatalogue\Admin::perm() === ThemeCatalogue::PERM );

$appData = $project( false );
$sandbox = ninoSandboxDir( $appData );
$panel = \Nino\Admin\Admin::panels( $appData )['theme-catalogue'] ?? [];
check( 'the panel is in the registry with the right of its own, and it has the twelve actions and no other', ( $panel['perm'] ?? '' ) === ThemeCatalogue::PERM
	&& array_keys( \Nino\Modules\ThemeCatalogue\Admin::actions() ) === [ 'theme-catalogue/list', 'theme-catalogue/picture', 'theme-catalogue/activate', 'theme-catalogue/upload-check', 'theme-catalogue/upload-drop', 'theme-catalogue/upload', 'theme-catalogue/download', 'theme-catalogue/delete',
		'theme-catalogue/offers', 'theme-catalogue/install', 'theme-catalogue/remove', 'theme-catalogue/offer-picture' ] );
check( 'the project is a theme website with the delivered theme as its working theme, and the features started without a warning', Theme::isTheme( $appData ) === true && ( Theme::current( $appData )['theme']['key'] ?? '' ) === 'nino' && ninoWarnings() === [] );

echo "\nB. The list\n";

// An installed package, and two themes of the project, one of them with a picture; one of them has the key of the delivered theme and another version
check( 'a theme is installed the way an installed package is placed', \Nino\Packages::place( $appData, 'theme', 'probe-pack', catTheme( 'probe-pack', '3.0.0', 'CC-BY-4.0' ) ) === true );
catOwn( $sandbox, 'probe-a', catTheme( 'probe-a', '1.2.0', 'MIT', false, $webp ) );
catOwn( $sandbox, 'probe-b', catTheme( 'probe-b', '2.0.0', 'MIT', true ) );

$before = catTree( $sandbox );
[ $status, $list ] = catCall( $appData, 'list' );
$keys = array_map( static fn( array $theme ): string => $theme['kind']. ':'. $theme['key'], (array) ( $list['stock'] ?? [] ) );
$by = static fn( string $name ): array => array_values( array_filter( (array) ( $list['stock'] ?? [] ), static fn( array $theme ): bool => $theme['kind']. ':'. $theme['key'] === $name ) )[0] ?? [];

check( 'the list answers the delivered theme first, then the installed one, then the themes of the project by key', $status === 200 && $keys === [ 'shipped:nino', 'installed:probe-pack', 'own:probe-a', 'own:probe-b' ] );
check( 'each theme has its name in the language of the session (the native one, German), key, version and licence', ( $by( 'shipped:nino' )['name'] ?? '' ) === 'Nino' && ( $by( 'installed:probe-pack' )['name'] ?? '' ) === 'Probe probe-pack (de)'
	&& ( $by( 'own:probe-a' )['version'] ?? '' ) === '1.2.0' && ( $by( 'own:probe-a' )['license'] ?? '' ) === 'MIT' && ( $by( 'installed:probe-pack' )['license'] ?? '' ) === 'CC-BY-4.0' && ( $by( 'shipped:nino' )['version'] ?? '' ) === '1.1.0' );
check( 'the origin is the kind of the source: shipped, installed (the screen says Catalogue) and own', ( $by( 'shipped:nino' )['kind'] ?? '' ) === 'shipped' && ( $by( 'installed:probe-pack' )['kind'] ?? '' ) === 'installed' && ( $by( 'own:probe-b' )['kind'] ?? '' ) === 'own' );
check( 'whether a theme has a picture: the delivered one has its preview.webp and so has the one of the project with a preview.webp, the others have none', ( $by( 'own:probe-a' )['picture'] ?? null ) === true && ( $by( 'own:probe-b' )['picture'] ?? null ) === false
	&& ( $by( 'shipped:nino' )['picture'] ?? null ) === true && ( $by( 'installed:probe-pack' )['picture'] ?? null ) === false );
check( 'the answer says it is a theme website, carries the stamp of the working theme, how many states stay and the maintenance mode', ( $list['website'] ?? null ) === true && ( $list['stamp'] ?? '' ) === Theme::stamp( $appData )
	&& ( $list['keep'] ?? 0 ) === \Nino\Modules\Theme\States::KEEP && ( $list['mode'] ?? [] ) === [ 'on' => false, 'may' => false ] );
check( 'the working theme is the delivered one: it has the key and the version of the working theme, and no other card is marked', array_keys( array_filter( array_column( (array) ( $list['stock'] ?? [] ), 'working', null ) ) ) === [ 0 ] );
check( 'looking changed nothing on the disk of the project', catTree( $sandbox ) === $before && ninoWarnings() === [] );

// The working flag, by key and version: of two themes with the key and the version of the working theme the one of the project wins, then an installed one, then the delivered one
catOwn( $sandbox, 'nino', catTheme( 'nino', '1.1.0', 'MIT' ) );
\Nino\Packages::place( $appData, 'theme', 'nino', catTheme( 'nino', '1.1.0', 'MIT' ) );
[ , $list ] = catCall( $appData, 'list' );
check( 'a theme of the project that has the key and the version of the working theme is the working one and the delivered and the installed one are not', array_map( static fn( array $theme ): string => $theme['kind']. ':'. $theme['key']. ( $theme['working'] === true ? '*' : '' ), $list['stock'] )
	=== [ 'shipped:nino', 'installed:nino', 'installed:probe-pack', 'own:nino*', 'own:probe-a', 'own:probe-b' ] );
@unlink( $sandbox. '/private/data/theme/own/nino/theme.json' );
\Nino\Filesystem::removeDir( $sandbox. '/private/data/theme/own/nino' );
[ , $list ] = catCall( $appData, 'list' );
check( 'without it the installed one is the working one, and the delivered one is not', array_map( static fn( array $theme ): string => $theme['kind']. ':'. $theme['key']. ( $theme['working'] === true ? '*' : '' ), $list['stock'] )
	=== [ 'shipped:nino', 'installed:nino*', 'installed:probe-pack', 'own:probe-a', 'own:probe-b' ] );
\Nino\Packages::remove( $appData, 'theme', 'nino' );
catOwn( $sandbox, 'nino', catTheme( 'nino', '9.9.9', 'MIT' ) );
[ , $list ] = catCall( $appData, 'list' );
check( 'another version of the same key is no match: the delivered theme is the working one', array_map( static fn( array $theme ): string => $theme['kind']. ':'. $theme['key']. ( $theme['working'] === true ? '*' : '' ), $list['stock'] )
	=== [ 'shipped:nino*', 'installed:probe-pack', 'own:nino', 'own:probe-a', 'own:probe-b' ] );
\Nino\Filesystem::removeDir( $sandbox. '/private/data/theme/own/nino' );

echo "\nC. The picture\n";

[ $status, $picture ] = catCall( $appData, 'picture', [ 'kind' => 'own', 'key' => 'probe-a' ] );
check( 'the picture of a theme is the data address of its preview.webp: the bytes are the file', $status === 200 && ( $picture['picture'] ?? '' ) === 'data:image/webp;base64,'. base64_encode( $webp )
	&& base64_decode( substr( (string) $picture['picture'], strlen( 'data:image/webp;base64,' ) ), true ) === (string) file_get_contents( $sandbox. '/private/data/theme/own/probe-a/preview.webp' ) );
check( 'a theme without a picture answers none', catCall( $appData, 'picture', [ 'kind' => 'own', 'key' => 'probe-b' ] ) === [ 200, [ 'picture' => null ] ] && catCall( $appData, 'picture', [ 'kind' => 'installed', 'key' => 'probe-pack' ] ) === [ 200, [ 'picture' => null ] ] );
check( 'the delivered theme answers its picture: the data address of the preview.webp of the delivery', catCall( $appData, 'picture', [ 'kind' => 'shipped', 'key' => 'nino' ] ) === [ 200, [ 'picture' => 'data:image/webp;base64,'. base64_encode( (string) file_get_contents( dirname( __DIR__, 2 ). '/Theme/install/data/theme/start/preview.webp' ) ) ] ] );
check( 'so does a theme that is not there, a kind that is none and a key that is no name of a folder', catCall( $appData, 'picture', [ 'kind' => 'own', 'key' => 'gone' ] ) === [ 200, [ 'picture' => null ] ]
	&& catCall( $appData, 'picture', [ 'kind' => 'theme', 'key' => 'probe-a' ] ) === [ 200, [ 'picture' => null ] ] && catCall( $appData, 'picture', [ 'kind' => 'own', 'key' => '../probe-a' ] ) === [ 200, [ 'picture' => null ] ]
	&& catCall( $appData, 'picture', [] ) === [ 200, [ 'picture' => null ] ] );

// A file that a hand put into the folder of a theme of the project is no picture of a theme: bytes that are no WebP, and a file over the limit of a package, are none
file_put_contents( $sandbox. '/private/data/theme/own/probe-b/preview.webp', 'not a picture' );
[ , $listBad ] = catCall( $appData, 'list' );
check( 'a preview.webp that is no WebP is none, and the list says the theme has no picture', catCall( $appData, 'picture', [ 'kind' => 'own', 'key' => 'probe-b' ] ) === [ 200, [ 'picture' => null ] ] && ( $listBad['stock'][3]['picture'] ?? null ) === false );
file_put_contents( $sandbox. '/private/data/theme/own/probe-b/preview.webp', $webp. str_repeat( "\0", \Nino\Packages::MAX_PREVIEW ) );
[ , $list ] = catCall( $appData, 'list' );
check( 'one over the limit of a package is none, and the list says the theme has no picture', catCall( $appData, 'picture', [ 'kind' => 'own', 'key' => 'probe-b' ] ) === [ 200, [ 'picture' => null ] ] && ( $list['stock'][3]['picture'] ?? null ) === false );
@unlink( $sandbox. '/private/data/theme/own/probe-b/preview.webp' );

echo "\nD. The activation\n";

// What a page of the project names: two blocks of a theme, one with a variant that the theme that is activated has not got, and a block it has; and the looks of the delivered theme, a look of the section and one of the header, which the theme that is activated has not
\Nino\Filesystem::putFileContent( $appData, '/templates/page-uses.tpl', "[template /templates/html-header]\n[section-wrap id=\"one\" block=\"hero-band\" look=\"band\"]\n[/section-wrap]\n[section-wrap id=\"two\" block=\"hero-probe\" variant=\"plain\"]\n[/section-wrap]\n[section-wrap id=\"three\" block=\"hero-probe\" variant=\"image-compact\"]\n[/section-wrap]\n[section-wrap id=\"four\" block=\"hero-probe\" look=\"band\"]\n[/section-wrap]\n[template /templates/html-footer]\n" );
\Nino\Filesystem::putFileContent( $appData, '/templates/frame-header-uses.tpl', "[header-wrap id=\"head\" block=\"hero-band\" look=\"bar\"]\n[/header-wrap]\n" );

// The delivered theme is built, so that its looks are those of the components
Theme::build( $appData, true );

$read = Theme::current( $appData );
$statesBefore = count( Theme::states( $appData ) );
check( 'before the activation the working theme is the delivered one, with its block hero-band', isset( $read['files']['blocks/hero-band/block.json'] ) === true && isset( \Nino\Blocks::all( $appData )['hero-band'] ) === true
	&& $statesBefore === 0 );

[ $status, $done ] = catCall( $appData, 'activate', [ 'kind' => 'own', 'key' => 'probe-b', 'stamp' => $list['stamp'] ] );
check( 'the activation of a theme of the project is made: the answer names the theme, built', $status === 200 && ( $done['activated'] ?? [] ) === [ 'key' => 'probe-b', 'name' => 'Probe probe-b (de)', 'version' => '2.0.0' ] && ( $done['built'] ?? null ) === true );

$states = Theme::states( $appData );
check( 'a state of the website was made first, for the activation, and the answer names it', count( $states ) === 1 && ( $done['state'] ?? '' ) === $states[0]['id'] && $states[0]['occasion'] === 'activate' && $states[0]['detail'] === 'probe-b' && $states[0]['theme']['key'] === 'nino' );

$current = Theme::current( $appData );
check( 'the working theme is the theme of the card: its files replaced those of the delivered one - the block hero-band is gone, hero-probe is there - and its theme.json says where it came from',
	( $current['theme']['key'] ?? '' ) === 'probe-b' && ( $current['theme']['source']['theme'] ?? '' ) === 'probe-b' && ( $current['theme']['source']['version'] ?? '' ) === '2.0.0' && isset( $current['files']['blocks/hero-probe/block.json'] ) === true
	&& isset( $current['files']['blocks/hero-band/block.json'] ) === false && is_dir( $sandbox. '/private/data/theme/current' ) === true && isset( \Nino\Blocks::all( $appData )['hero-probe'] ) === true );
check( 'the report says what the pages name that the new theme lacks: the block hero-band, named by a page and by a header, and the variant plain of hero-probe - not the block hero-probe itself, which the theme has, nor its variant image-compact',
	( $done['unmet']['blocks'] ?? [] ) === [ [ 'block' => 'hero-band', 'variant' => '', 'pages' => 1, 'frames' => 1 ], [ 'block' => 'hero-probe', 'variant' => 'plain', 'pages' => 1, 'frames' => 0 ] ] );
check( 'and the looks the pages write that the new theme has not, from the same page and header: the bar of the header and the band of the section - once for a page that writes it twice',
	( $done['unmet']['looks'] ?? [] ) === [ [ 'component' => 'header-wrap', 'look' => 'bar', 'pages' => 0, 'frames' => 1 ], [ 'component' => 'section-wrap', 'look' => 'band', 'pages' => 1, 'frames' => 0 ] ] );
check( 'no block of the theme is rejected by the kernel: the report names none', ( $done['rejected'] ?? null ) === [] );
check( 'the parts that rest, and the maintenance mode that was not asked for, are in the answer, and the mode the bar is told', ( $done['resting'] ?? null ) === [] && array_key_exists( 'maintenance', $done ) === true && $done['maintenance'] === null && ( $done['mode'] ?? [] ) === [ 'on' => false, 'may' => false ]
	&& ( $done['more'] ?? [] ) === [ 'resting' => 0, 'rejected' => 0, 'blocks' => 2, 'looks' => 2 ] );
check( 'the activation was made without a warning', ninoWarnings() === [] );

[ , $listNow ] = catCall( $appData, 'list' );
check( 'the list after it has the new theme as the working one and the delivered theme is not', array_values( array_map( static fn( array $theme ): string => $theme['key'], array_filter( $listNow['stock'], static fn( array $theme ): bool => $theme['working'] === true ) ) ) === [ 'probe-b' ] && $listNow['stamp'] !== $list['stamp'] );

// A working theme that moved since the list was read: refused, nothing is changed and no state is made
$stamp = $listNow['stamp'];
\Nino\Filesystem::putFileContent( $appData, '/data/theme/current/theme.css', "/* by hand */\n" );
$treeMoved = catTree( $sandbox. '/private/data/theme' );
[ $status, $changed ] = catCall( $appData, 'activate', [ 'kind' => 'shipped', 'key' => 'nino', 'stamp' => $stamp ] );
check( 'a stamp that is not the working theme\'s is refused with the code theme_changed and its words, with the mode, and nothing is written', $status === 409 && ( $changed['code'] ?? '' ) === 'theme_changed' && ( $changed['mode'] ?? [] ) === [ 'on' => false, 'may' => false ]
	&& catTree( $sandbox. '/private/data/theme' ) === $treeMoved && count( Theme::states( $appData ) ) === 1 );
[ , $listNow ] = catCall( $appData, 'list' );

// A theme that vanished between the list and the click: 409 with the code source and its words, and the list is the way to see it is gone
$gone = catTheme( 'probe-gone', '1.0.0', 'MIT' );
catOwn( $sandbox, 'probe-gone', $gone );
[ , $listGone ] = catCall( $appData, 'list' );
\Nino\Filesystem::removeDir( $sandbox. '/private/data/theme/own/probe-gone' );
$treeGone = catTree( $sandbox. '/private/data/theme' );
[ $status, $vanished ] = catCall( $appData, 'activate', [ 'kind' => 'own', 'key' => 'probe-gone', 'stamp' => $listGone['stamp'] ] );
check( 'a theme that was taken away after the list was drawn is refused with 409 and the code theme_source, the key in its words, nothing written and no state made', $status === 409 && ( $vanished['code'] ?? '' ) === 'theme_source'
	&& ( $vanished['params'] ?? [] ) === [ 'probe-gone' ] && catTree( $sandbox. '/private/data/theme' ) === $treeGone && count( Theme::states( $appData ) ) === 1 );
[ , $listAfter ] = catCall( $appData, 'list' );
check( 'the list the screen draws anew does not have it', in_array( 'own:probe-gone', array_map( static fn( array $theme ): string => $theme['kind']. ':'. $theme['key'], $listAfter['stock'] ), true ) === false && count( $listAfter['stock'] ) === count( $listGone['stock'] ) - 1 );
[ $status, $nothing ] = catCall( $appData, 'activate', [ 'kind' => 'theme', 'key' => 'nino', 'stamp' => $listAfter['stamp'] ] );
check( 'a kind that is none is no theme either', $status === 409 && ( $nothing['code'] ?? '' ) === 'theme_source' );

// The blocks of the theme that the kernel does not list are in the answer of an activation, shaped, cut and counted by Theme, which the catalogue asks.
// A theme whose block the kernel rejects cannot be placed by an activation - the files of a theme are checked before they are -, so the report is given the line as the build makes it
$told = \Nino\Modules\Theme\Admin::activated( $appData, [ 'source' => [ 'key' => 'x', 'name' => 'X', 'version' => '1.0.0' ], 'state' => '', 'maintenance' => false, 'unmet' => [ 'blocks' => [], 'looks' => [] ],
	'report' => [ 'problem' => null, 'resting' => [], 'rejected' => [ [ 'block' => 'hero-odd', 'why' => 'a file the kernel does not know' ], [ 'block' => 7, 'why' => 'no block' ] ] ] ] );
check( 'a block of the theme that the kernel does not list is named in the answer with its reason and counted; a line that is none is left out', $told['rejected'] === [ [ 'block' => 'hero-odd', 'why' => 'a file the kernel does not know' ] ] && $told['more']['rejected'] === 1 );

echo "\nE. A website that is no theme website\n";

$app = $project( true );
$dir = ninoSandboxDir( $app );
catOwn( $dir, 'probe-a', catTheme( 'probe-a', '1.2.0', 'MIT', false, $webp ) );
$treeBare = catTree( $dir );
[ $status, $bare ] = catCall( $app, 'list' );
check( 'the list shows the themes and says the website is no theme website: the delivered theme and the one of the project, none of them the working one', $status === 200 && ( $bare['website'] ?? null ) === false
	&& array_map( static fn( array $theme ): string => $theme['kind']. ':'. $theme['key'], $bare['stock'] ) === [ 'shipped:nino', 'own:probe-a' ] && array_filter( array_column( $bare['stock'], 'working' ) ) === [] );
[ $status, $refused ] = catCall( $app, 'activate', [ 'kind' => 'own', 'key' => 'probe-a', 'stamp' => $bare['stamp'] ] );
check( 'an activation is refused with 409 and the code theme-catalogue_no_theme, which the script turns into the hint; nothing is written, no working theme, no state', $status === 409 && ( $refused['code'] ?? '' ) === 'theme-catalogue_no_theme'
	&& catTree( $dir ) === $treeBare && Theme::isTheme( $app ) === false && is_dir( $dir. '/private/data/theme/current' ) === false && Theme::states( $app ) === [] );
check( 'the picture of its themes is there to be asked for', ( catCall( $app, 'picture', [ 'kind' => 'own', 'key' => 'probe-a' ] )[1]['picture'] ?? '' ) === 'data:image/webp;base64,'. base64_encode( $webp ) );

echo "\nF. The right\n";

$app = $project( false );
$dir = ninoSandboxDir( $app );
catOwn( $dir, 'probe-a', catTheme( 'probe-a', '1.2.0', 'MIT', false, $webp ) );
$treeRight = catTree( $dir );

foreach( [ 'the right of Theme alone' => [ Theme::PERM ], 'no right' => [] ] as $label => $perms ) {

	ninoUser( $app, 'other-'. md5( $label ). '@example.com', $perms );
	$denied = [];

	foreach( [ 'list' => [], 'picture' => [ 'kind' => 'own', 'key' => 'probe-a' ], 'activate' => [ 'kind' => 'own', 'key' => 'probe-a', 'stamp' => Theme::stamp( $app ) ] ] as $action => $data ) {
		[ $status, $body ] = catCall( $app, $action, $data );
		$denied[$action] = $status === 403 && ( $body['code'] ?? '' ) === 'not_allowed';
	}

	check( 'with '. $label. ' every action is refused with 403 and writes nothing', array_filter( $denied ) === $denied && count( $denied ) === 3 && catTree( $dir ) === $treeRight && Theme::states( $app ) === [] );
}

ninoUser( $app, 'maker2@example.com', [ ThemeCatalogue::PERM ] );
[ $status, $body ] = catCall( $app, 'activate', [ 'kind' => 'own', 'key' => 'probe-a', 'stamp' => Theme::stamp( $app ), 'maintenance' => true ] );
check( 'the tick of the maintenance mode is refused with 403 for an account that has not the right of the module Maintenance, and nothing is written', $status === 403 && ( $body['code'] ?? '' ) === 'not_allowed' && catTree( $dir ) === $treeRight && Theme::states( $app ) === [] );

ninoUser( $app, 'maker3@example.com', [ ThemeCatalogue::PERM ] );
[ $status, $body ] = catCall( $app, 'activate', [ 'kind' => 'own', 'key' => 'probe-a', 'stamp' => Theme::stamp( $app ) ] );
check( 'with the right of the panel alone an activation is made, without the right of Theme and without the right of the module Maintenance', $status === 200 && ( $body['activated']['key'] ?? '' ) === 'probe-a' && ( Theme::current( $app )['theme']['key'] ?? '' ) === 'probe-a' && count( Theme::states( $app ) ) === 1 );

echo "\nG. The script\n";

$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );

if( $node === '' )
	echo "  --  - node is not available here: theme-catalogue-js-smoke.js was NOT run\n";
else {
	$exit = 1;
	$output = [];

	exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( __DIR__. '/theme-catalogue-js-smoke.js' ). ' 2>&1', $output, $exit );
	check( 'theme-catalogue-js-smoke.js passes - '. ( $output === [] ? 'no output' : end( $output ) ), $exit === 0 );
}

ninoDone( $appData );

<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-alone-smoke.php	Contract test for the feature Theme with the two features it requires and nothing beside them: a project with Basis, Design and Theme on and no
 *												Builder, Theme-Katalog or Theme-Lab, and what the feature does there - the working theme is built, put into the bundle and into the
 *												register of the looks and the blocks, and a project that is no theme website is left alone
 *
 *												A. the feature with what it requires: Basis and Design, nothing else is listed or loaded
 *												B. a project that is no theme website: nothing of the feature is registered, no stylesheet is in the bundle
 *												C. a theme website: the first request of the workbench builds, the stylesheet is in the bundle in the layer of the theme and under the stylesheets of the project,
 *												   the looks of the theme are those of the components, the blocks of the theme are the blocks of the project, the brand of the theme is the suggestion of Design
 *												D. the panel is in the registry, and says the theme and the report of the build
 *
 *	Usage: php features/Theme/tests/theme-alone-smoke.php
 *				 NINO_ROOT=../nino php features/Theme/tests/theme-alone-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

/** Copy a folder with everything in it */
function aloneCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( (array) scandir( $from ) as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $from. '/'. $name ) === true ? aloneCopy( $from. '/'. $name, $to. '/'. $name ) : copy( $from. '/'. $name, $to. '/'. $name );
}

/** Remove a folder this test made */
function aloneRemove( string $dir ): void {

	foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false ? aloneRemove( $dir. '/'. $name ) : unlink( $dir. '/'. $name );

	@rmdir( $dir );
}

// The features directory of this run: the three features and no other, as they are here
$features = sys_get_temp_dir(). '/nino-theme-alone-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => aloneRemove( $features ) );

foreach( [ 'Basis', 'Design', 'Theme' ] as $name ) {
	aloneCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );
	aloneRemove( $features. '/'. $name. '/tests' );
}

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;

/** The next request: the register is read anew and the modules start */
function aloneRestart( array &$appData ): void {

	$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
	// The next request starts with the bundle of the register: what the request before added is not in it
	unset( $appData['/nino/html/assets']['/.cache/style.css'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** The delivered bundle of the site as text */
function aloneBundle( array &$appData ): string {

	\Nino\Modules\Assets::doShortcode( $appData, [ '/.cache/style.css' ] );

	return (string) file_get_contents( \Nino\Filesystem::path( $appData, '/.cache/style.css' ) );
}

echo "\nA. The feature with what it requires\n";

check( 'the features directory of the run holds Basis, Design and Theme and nothing else', array_values( array_diff( (array) scandir( $features ), [ '.', '..' ] ) ) === [ 'Basis', 'Design', 'Theme' ] );

$manifest = \Nino\Features::manifest( $features. '/Theme' );
check( 'Theme requires Basis and Design and nothing more: no Builder, no catalogue of themes, no lab', is_array( $manifest ) === true && $manifest['requires'] === [ 'basis', 'design' ] );

/** A project of this run, with the three features switched on */
$project = static function( bool $withPage ): array {

	$appData = ninoSandbox( 'theme-alone' );
	$dir = ninoSandboxDir( $appData );

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

	// A page of the project: the unit of Theme, which is for a project that has none, places nothing
	if( $withPage === true ) {
		$appData['/nino/http/routes']['GET://'] = [ 'uri' => '/start', 'body' => '[template /templates/page-start]', 'navs' => [ 'main' => 1 ] ];
		\Nino\AppData::writeContentData( $appData, [ '/nino/http/routes' ] );
	}

	foreach( [ 'basis', 'design', 'theme' ] as $key )
		if( \Nino\Features::activate( $appData, $key ) !== true )
			throw new \RuntimeException( 'cannot switch on '. $key );

	aloneRestart( $appData );

	return $appData;
};

$appData = $project( true );
check( 'the three features are the ones that are on, in the order of what they require', array_keys( array_filter( \Nino\Features::all( $appData ), static fn( array $feature ): bool => $feature['active'] === true ) ) === [ 'basis', 'design', 'theme' ] );

echo "\nB. A project that is no theme website\n";

$sandbox = ninoSandboxDir( $appData );
// The five hooks of the feature, by the method that answers each
$hooks = [ \Nino\Components::LOOKS => 'looks', \Nino\Blocks::HOOK => 'blocks', \Nino\Modules\Design::SUGGESTION => 'suggestion', \Nino\Modules\Design::ROLES => 'roles', '/nino/http/request' => 'request' ];
$mine = static fn( array &$appData ): array => array_keys( array_filter( $hooks, static fn( string $method, string $hook ): bool => in_array( [ Theme::class, $method ], \Nino\Callbacks::registered( $appData, $hook ), true ), ARRAY_FILTER_USE_BOTH ) );

check( 'a project with a page has no working theme: the unit placed nothing, and the project is no theme website', Theme::isTheme( $appData ) === false && is_dir( $sandbox. '/private/data/theme/current' ) === false && is_file( $sandbox. '/private/templates/page-home.tpl' ) === false );
check( 'init registers none of the five hooks there, the stylesheet is not in the bundle, and the looks of the components are the schema\'s', $mine( $appData ) === []
	&& in_array( Theme::SHEET, \Nino\Html::getAssets( $appData, '/.cache/style.css' ), true ) === false && array_key_exists( 'bar', \Nino\Components::looks( $appData, 'header-wrap' )['looks'] ) === false && \Nino\Blocks::get( $appData, 'hero-band' ) === null );
check( 'a request of the workbench there builds nothing and writes nothing', ( function() use ( &$appData, $sandbox ): bool {

	ninoUser( $appData, 'maker@example.com', [ Theme::PERM ] );
	ninoVisit( $appData, '/_admin' );

	return is_file( $sandbox. '/private/assets/theme.css' ) === false && is_dir( $sandbox. '/private/data/theme/live' ) === false;
} )() );
check( 'nobody answers what roles of the brand are painted there, so Design says null: the own css of the project may paint any', \Nino\Callbacks::registered( $appData, \Nino\Modules\Design::ROLES ) === [] && \Nino\Modules\Design::roles( $appData ) === null );
check( 'it started without a warning', ninoWarnings() === [] );

echo "\nC. A theme website\n";

$appData = $project( false );
$sandbox = ninoSandboxDir( $appData );

check( 'a project with no page has the working theme: the theme Nino is the one the unit placed, the website is a theme website, and nothing is built before a request', Theme::isTheme( $appData ) === true && is_file( $sandbox. '/private/data/theme/current/theme.json' ) === true
	&& is_file( $sandbox. '/private/assets/theme.css' ) === false && is_file( $sandbox. '/private/data/theme/live/looks.php' ) === false );
check( 'init registers the five hooks, and the stylesheet is not in the bundle where it is not there', $mine( $appData ) === array_keys( $hooks ) && in_array( Theme::SHEET, \Nino\Html::getAssets( $appData, '/.cache/style.css' ), true ) === false );

// The first request of the workbench by a signed-in account builds, and the next one finds the stylesheet in the bundle
ninoUser( $appData, 'maker@example.com', [ Theme::PERM ] );
ninoVisit( $appData, '/_admin' );
check( 'the first request of the workbench built the stylesheet, the looks and the report, from the stamp of the folder', is_file( $sandbox. '/private/assets/theme.css' ) === true && is_file( $sandbox. '/private/data/theme/live/looks.php' ) === true
	&& ( Theme::report( $appData )['stamp'] ?? '' ) === Theme::stamp( $appData ) && Theme::report( $appData )['problem'] === null && Theme::report( $appData )['theme']['key'] === 'nino'
	&& in_array( Theme::SHEET, \Nino\Html::getAssets( $appData, '/.cache/style.css' ), true ) === true );

check( 'the theme Nino answers the roles of the brand it paints with the empty list: Design says [], and neither the second colour nor a gradient is offered for it', \Nino\Modules\Design::roles( $appData ) === [] );

check( 'the same request had Design build the stylesheet of the brand with the suggestion of the theme Nino: the three system fonts and both schemes, which a new website has without anyone saving the Design panel', is_file( $sandbox. '/private/assets/brand.css' ) === true
	&& str_contains( (string) file_get_contents( $sandbox. '/private/assets/brand.css' ), '--brand-scheme: light dark;' ) === true && str_contains( (string) file_get_contents( $sandbox. '/private/assets/brand.css' ), '--brand-font-title: system-ui' ) === true );

aloneRestart( $appData );
$css = aloneBundle( $appData );
$assets = \Nino\Html::getAssets( $appData, '/.cache/style.css' );
check( 'the stylesheet is the last of the bundle, behind style.css and brand.css', array_slice( $assets, -1 ) === [ Theme::SHEET ] && array_search( '/assets/style.css', $assets, true ) < array_search( Theme::SHEET, $assets, true ) );
check( 'it is in the layer of the theme, which the layer order of the bundle puts under the layer of the project: the rule of the bar is there, and the layer order names the theme before the project',
	preg_match( '/@layer nino\.theme\s*\{[^@]*?\.header-wrap--look-bar/s', $css ) === 1 && ( $order = strpos( $css, '@layer nino.reset' ) ) !== false && strpos( $css, 'nino.theme', $order ) < strpos( $css, 'project', $order ) );
check( 'it starts without a warning', ninoWarnings() === [] );

$looks = \Nino\Components::looks( $appData, 'header-wrap' );
check( 'the looks of the theme are the looks of the component, with their labels, and the standard is the schema\'s', isset( $looks['looks']['bar'] ) === true && $looks['looks']['bar'] === [ 'de_DE' => 'Balken in der Markenfarbe', 'en_US' => 'Bar in the brand colour' ]
	&& $looks['standard'] === 'regular' && array_key_exists( 'regular', $looks['looks'] ) === true && isset( \Nino\Components::looks( $appData, 'footer-wrap' )['looks']['dark'] ) === true && isset( \Nino\Components::looks( $appData, 'section-wrap' )['looks']['band'] ) === true );

$blocks = \Nino\Blocks::all( $appData );
check( 'the blocks of the working theme are blocks of the project: hero-band stands in the list with the origin theme and is not rejected', isset( $blocks['hero-band'] ) === true && $blocks['hero-band']['origin'] === 'theme' && $blocks['hero-band']['looks'] === [ 'section-wrap' => [ 'band' ] ]
	&& \Nino\Blocks::rejected( $appData ) === [] && \Nino\Blocks::get( $appData, 'hero-band' )['label'] === 'Nino' );

check( 'the brand of the theme is the suggestion of Design, and Design does not warn of it', \Nino\Modules\Design::suggestion( $appData ) === [ 'tone' => 'neutral', 'mode' => 'auto', 'font-title' => 'system-sans', 'font-text' => 'system-sans', 'font-button' => 'system-sans' ] && ninoWarnings() === [] );

echo "\nD. The panel\n";

$panel = \Nino\Admin\Admin::panels( $appData )['theme'] ?? [];
check( 'the panel is in the registry of a project with the three features, with the right of its own', ( $panel['perm'] ?? '' ) === '/_admin/theme/manage' );

[ $status, $open ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );
$open = json_decode( (string) json_encode( $open ), true );
check( 'it opens with the theme Nino and the report of the build, which left nothing out', $status === 200 && $open['theme']['key'] === 'nino' && $open['theme']['version'] === '1.1.0' && $open['theme']['source'] === null && $open['report']['problem'] === null
	&& $open['report']['resting'] === [] && $open['report']['dropped'] === [] && $open['report']['skipped'] === [] && $open['report']['foreign'] === false && $open['report']['brand'] === null && $open['report']['built'] > 0 );

ninoDone( $appData );

<?php
declare(strict_types=1);

/**
 *	Nino features
 *	design-alone-smoke.php	Contract test for the feature Design with nothing beside it: a project with no other feature switched on, and what the feature
 *													does there - it is switched on without another, it sets the values, builds the stylesheet and puts it into the bundle
 *
 *													A. the feature on its own: nothing is required, nothing else is listed or loaded
 *													B. the values, the build and the bundle: a colour, a font of the project and the three sizes reach the delivered bundle
 *													C. the panel: it is in the registry, opens, saves the values and builds the stylesheet, and previews a draft that only the one with its token sees
 *													D. the tab Fonts: it is in the pane under the right of the panel, shows the fonts of the project and the state of the repository without asking it,
 *													   keeps a folder that was put there by hand, and finds nothing to install before a list was loaded
 *													E. the tab Own CSS: it is a tab of the panel for the account that holds its right, it saves the stylesheet of the project, which stands in the bundle before the stylesheet of the brand,
 *													   and it previews a draft of it
 *
 *	Usage: php features/Design/tests/design-alone-smoke.php
 *				 NINO_ROOT=../nino php features/Design/tests/design-alone-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Design;

$dir = dirname( __DIR__ );
$appData = ninoSandbox( 'design-alone' );
$sandbox = ninoSandboxDir( $appData );

echo "\nA. The feature on its own\n";

$manifest = \Nino\Features::manifest( $dir );
check( 'it requires nothing', is_array( $manifest ) === true && $manifest['requires'] === [] );
check( 'it is switched on in a project that has no other feature, and nothing else is switched on with it', \Nino\Features::activate( $appData, 'design' ) === true );

$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
check( 'the project lists the one module', $appData['/nino/modules'] === [ '\\Nino\\Modules\\Design' ] );

// The stylesheet of the kernel and the one of the project, as the setup of a project puts them into the bundle
mkdir( $sandbox. '/_nino', 0755, true );
copy( $root. '/_nino/Nino.css', $sandbox. '/_nino/Nino.css' );
\Nino\Filesystem::putFileContent( $appData, '/assets/style.css', ".site { margin: 0; }\n" );
$appData['/nino/html/assets']['/.cache/style.css'] = [ '/_nino/Nino.css', '/assets/style.css' ];
\Nino\Html::init( $appData );
\Nino\Modules::callModules( $appData, 'init' );
check( 'it starts without a warning', ninoWarnings() === [] );

echo "\nB. The values, the build and the bundle\n";

$bundle = static function() use ( &$appData ): string {

	\Nino\Modules\Assets::doShortcode( $appData, [ '/.cache/style.css' ] );

	return (string) file_get_contents( \Nino\Filesystem::path( $appData, '/.cache/style.css' ) );
};
$last = static fn( string $css, string $token ): ?string => preg_match_all( '/'. preg_quote( $token, '/' ). ':\s*([^;]+);/', $css, $found ) > 0 ? trim( end( $found[1] ) ) : null;
// The value the kernel's Nino.css gives a token, the one the bundle has where the brand writes none
$reset = static fn( string $token ): ?string => $last( (string) file_get_contents( $root. '/_nino/Nino.css' ), $token );

check( 'with nothing set there is no value, no stylesheet of the brand and no file', Design::values( $appData ) === [] && Design::suggestion( $appData ) === [] && Design::build( $appData ) === true && is_file( $sandbox. '/private/assets/brand.css' ) === false
	&& \Nino\Html::getAssets( $appData, '/.cache/style.css' ) === [ '/_nino/Nino.css', '/assets/style.css' ] && $reset( '--brand-scale-size' ) !== null && $last( $bundle(), '--brand-scale-size' ) === $reset( '--brand-scale-size' ) );

// A font of the project, as the folder of public/fonts/ holds it
\Nino\Filesystem::putFileContent( $appData, '/fonts/lora/font.json', [ 'name' => 'Lora', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 400, 'style' => 'normal', 'file' => 'lora-400.woff2' ] ] ] );
file_put_contents( $sandbox. '/public/fonts/lora/lora-400.woff2', 'wOF2' );

check( 'the values are set: a colour, a font of the project and the three sizes', Design::restore( $appData, [ 'color-1' => '#9a4b1d', 'font-title' => 'lora', 'size' => 'large', 'text' => 'small', 'space' => 'large' ] ) === true
	&& Design::values( $appData ) === [ 'color-1' => '#9a4b1d', 'font-title' => 'lora', 'size' => 'large', 'text' => 'small', 'space' => 'large' ] && is_file( $sandbox. '/private/assets/brand.css' ) === true );

// The next request: the project reads the register, and the stylesheet is in the bundle behind the project's own
$appData['/nino/html/assets']['/.cache/style.css'] = [ '/_nino/Nino.css', '/assets/style.css' ];
\Nino\Modules::callModules( $appData, 'init' );
$css = $bundle();
check( 'the stylesheet of the brand is the last of the bundle and in the layer of the project', \Nino\Html::getAssets( $appData, '/.cache/style.css' ) === [ '/_nino/Nino.css', '/assets/style.css', '/assets/brand.css' ] && strpos( $css, '.site { margin: 0; }' ) < strpos( $css, '--brand-color-1: #9a4b1d;' ) && substr_count( $css, '@layer project {' ) === 2 );
check( 'the bundle has the colour, the stack of the font with its face, and the three factors', $last( $css, '--brand-color-1' ) === '#9a4b1d' && $last( $css, '--brand-font-title' ) === '"Lora", Georgia, serif'
	&& str_contains( $css, 'src: url("'. \Nino\Filesystem::url( $appData, '/fonts' ). '/lora/lora-400.woff2")' ) === true
	&& $last( $css, '--brand-scale-size' ) === '1.125' && $last( $css, '--brand-scale-text' ) === '0.9' && $last( $css, '--brand-scale-space' ) === '1.25' );

check( 'a change reaches the bundle, and taking every value back takes the stylesheet out of it', Design::restore( $appData, [ 'color-1' => '#112233', 'size' => 'small' ] ) === true && $last( $bundle(), '--brand-color-1' ) === '#112233' && $last( $bundle(), '--brand-scale-size' ) === '0.9375'
	&& Design::restore( $appData, [] ) === true && is_file( $sandbox. '/private/assets/brand.css' ) === false && $reset( '--brand-color-1' ) !== null && $reset( '--brand-color-1' ) !== '#112233' && $last( $bundle(), '--brand-color-1' ) === $reset( '--brand-color-1' ) );
check( 'nothing of it was a warning', ninoWarnings() === [] );

echo "\nC. The panel, the save and the preview\n";

ninoUser( $appData, 'maker@example.com', [ Design::PERM ] );
$call = static function( string $action, array $data = [] ) use ( &$appData ): array {

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );

	return [ $status, is_array( $body ) === true ? json_decode( (string) json_encode( $body ), true ) : $body ];
};

check( 'the panel is in the registry of a project that has no other feature, with the right of its own', ( \Nino\Admin\Admin::panels( $appData )['design']['perm'] ?? '' ) === '/_admin/design/manage' );

// The project sets a colour and a size, and the next request puts the stylesheet into the bundle
Design::restore( $appData, [ 'color-1' => '#112233', 'size' => 'small' ] );
$appData['/nino/html/assets']['/.cache/style.css'] = [ '/_nino/Nino.css', '/assets/style.css' ];
\Nino\Modules::callModules( $appData, 'init' );

[ $status, $open ] = $call( 'design/open' );
check( 'it opens with the values the project set - the colour, the font, the three sizes - the stamp of them, the suggestion of nobody and the fonts there are, the project\'s own among them',
	$status === 200 && $open['values'] === [ 'color-1' => '#112233', 'size' => 'small' ] && $open['stamp'] === Design::stamp( Design::values( $appData ) ) && $open['suggested'] === [] && in_array( 'lora', array_column( $open['fonts'], 'key' ), true ) === true );

[ $status, $saved ] = $call( 'design/save', [ 'values' => [ 'color-1' => '#9a4b1d', 'font-title' => 'lora', 'text' => 'large' ], 'base' => $open['stamp'] ] );
check( 'it saves: the values are written, the stylesheet is built and its colour, its font and its factor are in the delivered bundle', $status === 200 && $saved['values'] === [ 'color-1' => '#9a4b1d', 'font-title' => 'lora', 'text' => 'large' ]
	&& Design::values( $appData ) === $saved['values'] && $last( $bundle(), '--brand-color-1' ) === '#9a4b1d' && $last( $bundle(), '--brand-scale-text' ) === '1.1' && $reset( '--brand-scale-size' ) !== null && $last( $bundle(), '--brand-scale-size' ) === $reset( '--brand-scale-size' ) );

[ , $draft ] = $call( 'design/preview', [ 'values' => [ 'color-1' => '#445566', 'space' => 'small' ] ] );
ninoVisit( $appData, '/?'. \Nino\Preview::QUERY. '='. $draft['token'] );
$drawn = (string) \Nino\Modules\Assets::doShortcode( $appData, [ '/.cache/style.css' ] );
check( 'it previews: the page that asks with the token has the draft in the bundle of its request, and the delivered bundle keeps what is saved', str_contains( $drawn, '<style data-nino-design-preview>' ) === true && $last( $drawn, '--brand-color-1' ) === '#445566' && $last( $drawn, '--brand-scale-space' ) === '0.8'
	&& $last( $bundle(), '--brand-color-1' ) === '#9a4b1d' && Design::values( $appData )['color-1'] === '#9a4b1d' );
ninoVisit( $appData, '/' );
check( 'and the page that asks without it has the link', str_contains( (string) \Nino\Modules\Assets::doShortcode( $appData, [ '/.cache/style.css' ] ), '<link rel="stylesheet"' ) === true );
check( 'nothing of it was a warning', ninoWarnings() === [] );

echo "\nD. The tab Fonts\n";

$tabs = \Nino\Admin\Admin::panels( $appData )['design']['tabs'] ?? [];
check( 'the pane has the tab of the fonts under the right of the panel, and the tab of the settings that the manifest asks for', array_keys( $tabs ) === [ 'design-fonts', 'design-css', 'design-settings' ] && $tabs['design-fonts']['perm'] === Design::PERM
	&& \Nino\Features::setting( $appData, 'design', 'fontsUrl' ) === 'https://webfonts.getnino.dev/webfonts.json' && \Nino\Features::setting( $appData, 'design', 'fontsKey' ) === '' );

$asked = 0;
$appData['./nino/fetch/stub'] = static function() use ( &$asked ): array {
	$asked++;
	return [ 'ok' => false, 'status' => 404, 'body' => '', 'error' => 'http 404' ];
};

[ $status, $fonts ] = $call( 'design/fonts' );
check( 'the tab shows the font of the project - a folder of its own, not installed from a repository - and the state of the repository, and asks nobody for it',
	$status === 200 && array_column( $fonts['installed'], 'key' ) === [ 'lora' ] && $fonts['installed'][0]['made'] === false && $fonts['installed'][0]['used'] === [ 'font-title' ] && $fonts['repository']['state'] === 'ready' && $fonts['available'] === null && $asked === 0 );

Design::restore( $appData, [ 'font-text' => 'lora' ] );
[ , $fonts ] = $call( 'design/fonts' );
[ $removeStatus, $removed ] = $call( 'design/fonts-remove', [ 'slug' => 'lora' ] );
check( 'the font the brand names is shown as used, and what was put into public/fonts/ by hand is not deleted from here', $fonts['installed'][0]['used'] === [ 'font-text' ] && $removeStatus === 409 && $removed['code'] === 'design_fonts_handmade' && is_file( $sandbox. '/public/fonts/lora/lora-400.woff2' ) === true );
[ $installStatus, $installed ] = $call( 'design/fonts-install', [ 'slug' => 'lora' ] );
check( 'nothing is installed before a list was loaded: 404, and no request was made', $installStatus === 404 && $installed['code'] === 'design_fonts_unknown' && $asked === 0 );

// The values the panel saved in C, which the tab of the fonts changed in D
Design::restore( $appData, [ 'color-1' => '#9a4b1d', 'font-title' => 'lora', 'text' => 'large' ] );

echo "\nE. The tab Own CSS\n";

$sheet = $sandbox. '/private/assets/style.css';
ninoUser( $appData, 'css-only@example.com', [ Design::CSS_PERM ] );
$panels = \Nino\Admin\Admin::visiblePanels( $appData );

check( 'the tab is in the registry of a project that has no other feature, with the right of its own, and the account that holds that right alone is shown the panel with the tab and nothing of the panel\'s own screen',
	( \Nino\Admin\Admin::panels( $appData )['design']['tabs']['design-css']['perm'] ?? '' ) === '/_admin/design/css' && array_keys( $panels['design']['tabs'] ?? [] ) === [ 'design-css' ] && ( $panels['design']['own'] ?? true ) === false );

[ $status, $read ] = $call( 'design/css' );
[ $denied ] = $call( 'design/open' );
[ $status2, $stored ] = $call( 'design/css-save', [ 'css' => ".site { margin: 1px; }\n", 'base' => $read['stamp'] ] );
$appData['/nino/html/assets']['/.cache/style.css'] = [ '/_nino/Nino.css', '/assets/style.css' ];
\Nino\Modules::callModules( $appData, 'init' );
$css = $bundle();

check( 'it reads the file as it is, saves the text on the stamp it was read with, and the bundle has the text of the project before the stylesheet of the brand, which the values of the panel set and the tab leaves as it is',
	$status === 200 && $read['css'] === ".site { margin: 0; }\n" && $status2 === 200 && $stored['saved'] === true && file_get_contents( $sheet ) === ".site { margin: 1px; }\n" && $denied === 403
	&& strpos( $css, '.site { margin: 1px; }' ) < strpos( $css, '--brand-color-1: #9a4b1d;' ) && str_contains( $css, '.site { margin: 0; }' ) === false && $last( $css, '--brand-color-1' ) === '#9a4b1d' );

[ , $draft ] = $call( 'design/css-preview', [ 'css' => ".typed { margin: 2px; }\n" ] );
ninoVisit( $appData, '/?'. \Nino\Preview::QUERY. '='. $draft['token'] );
$drawn = (string) \Nino\Modules\Assets::doShortcode( $appData, [ '/.cache/style.css' ] );

check( 'it previews: the page that asks with the token has the typed text in the bundle of its request, the stylesheet of the brand behind it, and the delivered bundle keeps what is saved',
	str_contains( $drawn, '<style data-nino-design-preview>' ) === true && str_contains( $drawn, '.typed { margin: 2px; }' ) === true && str_contains( $drawn, '.site { margin: 1px; }' ) === false && strpos( $drawn, '.typed' ) < strpos( $drawn, '--brand-color-1: #9a4b1d;' )
	&& str_contains( $bundle(), '.typed' ) === false && file_get_contents( $sheet ) === ".site { margin: 1px; }\n" );
check( 'nothing of it was a warning', ninoWarnings() === [] );

ninoDone( $appData );

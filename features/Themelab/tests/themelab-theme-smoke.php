<?php
declare(strict_types=1);

/**
 *	Nino features
 *	themelab-theme-smoke.php	Contract test for the tab of the theme in use in Themelab - what it says of the theme that is applied and whether the account is shown the way to its package:
 *
 *										A. the name, the version and the origin of the theme in use: an own theme, one that comes with Themes, an uploaded one, a package that was put in place
 *										   by another way, a folder of the project and an own theme whose folder is gone
 *										B. the way to the panel that makes the package: told to the account that holds the right of that panel and to no other, and to none where no theme is in use
 *
 *	Usage: php features/Themelab/tests/themelab-theme-smoke.php
 *				 NINO_ROOT=../nino php features/Themelab/tests/themelab-theme-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

/** A request of the panel: JSON in, the answer as an array */
function tmCall( array &$appData, string $action, array $data = [] ): array {

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data + [ 'locale' => \Nino\Locales::getNativeLocale( $appData ) ], $action );

	return [ $status, is_string( $body ) === true ? $body : json_decode( (string) json_encode( $body ), true ) ];
}

/** A site with the themes and Themelab, and an account that holds both rights */
function tmSite(): array {

	global $root;

	$site = ninoSandbox( 'themelab-theme' );
	$site['./nino/filesystem/path'] = $root;
	$site['/nino/html/assets'] = [ '/.cache/style.css' => [ '/_nino/Nino.css' ], '/.cache/script.js' => [ '/_nino/Nino.js' ] ];
	$site['/nino/html/navs'] = [ 'main' ];
	$site['/nino/modules'] = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Navigation', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Collections', '\\Nino\\Modules\\Builder', '\\Nino\\Modules\\Themes', '\\Nino\\Modules\\Themelab' ];
	\Nino\Html::init( $site );
	\Nino\Features::registerComponents( $site );
	\Nino\Features::registerParts( $site );
	\Nino\Features::registerAssets( $site );
	\Nino\Modules::callModules( $site, 'init' );
	\Nino\Filesystem::putFileContent( $site, '/config.php', [ '/nino/html/navs' => [ 'main' ] ] );

	foreach( [ 'de_DE', 'en_US' ] as $locale )
		\Nino\Filesystem::putFileContent( $site, '/text/'. $locale. '.php', [] );

	ninoUser( $site, 'owner@example.com', [ \Nino\Modules\Themes::PERM, \Nino\Modules\Themelab::PERM ] );

	return $site;
}

/** A theme of one part, as the files of a package: the part is the one of the fixture of the themes */
function tmTheme( string $key, string $version ): array {

	$fixture = dirname( __DIR__, 2 ). '/Themes/tests/fixtures/themes/craft-probe';

	return [
		'theme.json'							=> json_encode( [ 'key' => $key, 'version' => $version, 'name' => [ 'de_DE' => 'Probe '. $key, 'en_US' => 'Probe '. $key ], 'description' => 'One part.' ] ),
		'parts/button/part.json'	=> (string) file_get_contents( $fixture. '/parts/button/part.json' ),
		'parts/button/part.css'		=> (string) file_get_contents( $fixture. '/parts/button/part.css' ),
	];
}

/** The tab of the theme, as the panel asks for it, for whoever is signed in */
function tmInfo( array &$site ): array {
	return tmCall( $site, 'themelab/list', [ 'tab' => 'info' ] )[1];
}

/** The theme of the website, as Themes applies it */
function tmApply( array &$site, string $theme ): int {

	$data = [ 'theme' => $theme ];

	if( str_starts_with( $theme, 'own:' ) === true )
		$data['base'] = (string) ( array_column( tmCall( $site, 'themes/list' )[1]['themes'], 'stamp', 'key' )[$theme] ?? '' );

	return tmCall( $site, 'themes/apply', $data )[0];
}

echo "\nA. What the tab says of the theme in use\n";

$site = tmSite();
$sandbox = ninoSandboxDir( $site );
$limits = \Nino\Packages::LIMITS[\Nino\Packages::THEME];

check( 'where no theme is applied, the tab has none: no name, and no way to a package', tmInfo( $site )['theme'] === null && tmInfo( $site )['themesAt'] === false );

// an own theme, with a version of its own in its folder
[ $made ] = tmCall( $site, 'themes/save-as', [ 'mix' => [ 'name' => 'Boxed', 'css' => '', 'parts' => new stdClass() ] ] );
$ownJson = json_decode( (string) file_get_contents( $sandbox. '/private/themes/boxed/theme.json' ), true );
$ownJson['version'] = '2.3.4';
file_put_contents( $sandbox. '/private/themes/boxed/theme.json', json_encode( $ownJson ) );
unset( $site['./nino/themes/own'] );
$applied = tmApply( $site, 'own:boxed' );
$theme = tmInfo( $site )['theme'];

check( 'an own theme that is applied is named by its name and not by its key, has the version its folder says, and is an own theme',
	$made === 200 && $applied === 200 && ( $theme['key'] ?? '' ) === 'own:boxed' && ( $theme['name'] ?? '' ) === 'Boxed' && ( $theme['version'] ?? '' ) === '2.3.4' && ( $theme['origin'] ?? '' ) === 'own' );

$shipped = tmApply( $site, 'nino' );
$theme = tmInfo( $site )['theme'];

check( 'the theme that comes with Themes says so, with its version and the name it has in each language', $shipped === 200 && ( $theme['key'] ?? '' ) === 'nino' && ( $theme['version'] ?? '' ) !== '' && ( $theme['origin'] ?? '' ) === 'shipped' && is_array( $theme['name'] ?? null ) === true );

// a package that was put in place from the panel is an uploaded one; the same files put there by hand are an installed package that nobody uploaded
$packed = \Nino\Archive::write( 'uploaded-one', tmTheme( 'uploaded-one', '1.4.0' ), 3 * $limits['files'], \Nino\Blocks::MAX_PICTURE, $limits['bytes'] );
$tmp = $sandbox. '/upload-'. bin2hex( random_bytes( 4 ) ). '.tmp';
file_put_contents( $tmp, (string) $packed );
$_SESSION = [];
$_FILES['file'] = [ 'name' => 'theme.tar.gz', 'type' => 'application/gzip', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen( (string) $packed ) ];
[ $checked, $held ] = tmCall( $site, 'themes/upload-check' );
unset( $_FILES['file'] );
@unlink( $tmp );
[ $installed ] = tmCall( $site, 'themes/upload', [ 'id' => $held['id'] ?? '' ] );
$uploaded = tmApply( $site, 'uploaded-one' );
$theme = tmInfo( $site )['theme'];

check( 'a theme that was uploaded says so, with the version of its package', $checked === 200 && $installed === 200 && $uploaded === 200 && ( $theme['key'] ?? '' ) === 'uploaded-one' && ( $theme['version'] ?? '' ) === '1.4.0' && ( $theme['origin'] ?? '' ) === 'uploaded' );

foreach( tmTheme( 'by-hand', '0.9.0' ) as $path => $bytes ) {
	@mkdir( dirname( $sandbox. '/private/packages/themes/by-hand/'. $path ), 0755, true );
	file_put_contents( $sandbox. '/private/packages/themes/by-hand/'. $path, $bytes );
}

unset( $site['./nino/themes/read'] );
$byHand = tmApply( $site, 'by-hand' );
$theme = tmInfo( $site )['theme'];

check( 'a package that stands in the folder of the packages and was not uploaded is one of the catalogue', $byHand === 200 && ( $theme['key'] ?? '' ) === 'by-hand' && ( $theme['version'] ?? '' ) === '0.9.0' && ( $theme['origin'] ?? '' ) === 'catalogue' );

$hook = $sandbox. '/hook-themes';

foreach( tmTheme( 'from-hook', '3.0.0' ) as $path => $bytes ) {
	@mkdir( dirname( $hook. '/from-hook/'. $path ), 0755, true );
	file_put_contents( $hook. '/from-hook/'. $path, $bytes );
}

\Nino\Callbacks::registerCallback( $site, \Nino\Modules\Themes\Reader::ROOTS, static function( array &$appData, array $roots ) use ( $hook ): array { return array_merge( $roots, [ $hook ] ); } );
unset( $site['./nino/themes/read'] );
$fromHook = tmApply( $site, 'from-hook' );
$theme = tmInfo( $site )['theme'];

check( 'a theme from a folder that the project hands over says so', $fromHook === 200 && ( $theme['key'] ?? '' ) === 'from-hook' && ( $theme['version'] ?? '' ) === '3.0.0' && ( $theme['origin'] ?? '' ) === 'project' );

// an own theme is applied, then its folder is taken away by hand: the key is its name, and there is no version, no origin and no package to make
tmApply( $site, 'own:boxed' );

foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $sandbox. '/private/themes/boxed', FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) as $file )
	$file->isDir() === true ? rmdir( (string) $file ) : unlink( (string) $file );

rmdir( $sandbox. '/private/themes/boxed' );
unset( $site['./nino/themes/own'] );
$theme = tmInfo( $site )['theme'];

check( 'an own theme whose folder is gone keeps its key as its name, and says no version and no origin', ( $theme['key'] ?? '' ) === 'own:boxed' && ( $theme['name'] ?? '' ) === 'own:boxed' && ( $theme['version'] ?? 'x' ) === '' && ( $theme['origin'] ?? 'x' ) === '' );

echo "\nB. The way to the panel that makes the package\n";

tmApply( $site, 'nino' );
ninoUser( $site, 'themer@example.com', [ \Nino\Modules\Themes::PERM, \Nino\Modules\Themelab::PERM ] );
$with = tmInfo( $site );
ninoUser( $site, 'labonly@example.com', [ \Nino\Modules\Themelab::PERM ] );
$without = tmInfo( $site );

check( 'the tab says whether the account holds the right of the panel Themes, where the package is made: it does for the one that holds it, and does not for the one that has only the right of Themelab - who is told the same theme',
	( $with['themesAt'] ?? null ) === true && ( $without['themesAt'] ?? null ) === false && ( $without['theme']['key'] ?? '' ) === 'nino' && ( $with['theme']['key'] ?? '' ) === 'nino' );

// where the origin is not shown it is not looked up - for an uploaded package that reads every file of it: the list of the blocks answers the theme without one, and the key is what the editor asks for
$listBlocks = tmCall( $site, 'themelab/list', [ 'tab' => 'blocks' ] )[1]['theme'] ?? [];

check( 'the list of the blocks names the theme in use and leaves its origin out, where the tab of the theme says it; the key of the theme in use is told without looking at its files',
	( $listBlocks['key'] ?? '' ) === 'nino' && ( $listBlocks['origin'] ?? 'x' ) === '' && ( tmInfo( $site )['theme']['origin'] ?? '' ) === 'shipped' && \Nino\Modules\Themelab\Sheet::themeKey( $site ) === 'nino' && ( \Nino\Modules\Themelab\Sheet::theme( $site, false )['origin'] ?? 'x' ) === '' );

ninoDone( $site );

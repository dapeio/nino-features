<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-unit-smoke.php	Contract test for the install unit of the feature Theme: the start pages of a new website and the theme Nino as its working theme
 *
 *												A. a project with no page: the five templates, the three routes with their menus, the words, the picture place and the picture, and the working
 *												   theme - the folder of the unit as it is, a theme that the kernel takes and that builds without a thing left out; the first request of the
 *												   workbench builds the stylesheet, and so does the one visitor's request where there is no workbench request before it
 *												B. a project that has a page: the unit places nothing, no template, no route, no word and no folder of a theme
 *												C. the unit applied twice changes nothing: no file, no route, no word
 *												D. a working theme of its own where the project has no page: the delivery of the unit is removed and the folder is as it was, byte for byte - the files
 *												   of the project, what no part of a theme names, and a theme.json that makes it no theme, which the report names
 *												E. the delivery: it is a folder the site never reads, and it becomes the working theme whole - where the project has none, or a folder with
 *												   no theme.json - or is removed where the project has a working theme, a theme that lacks parts of Nino included; by a request of a visitor too
 *
 *	Usage: php features/Theme/tests/theme-unit-smoke.php
 *				 NINO_ROOT=../nino php features/Theme/tests/theme-unit-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

/** Copy a folder with everything in it */
function unitCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( (array) scandir( $from ) as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $from. '/'. $name ) === true ? unitCopy( $from. '/'. $name, $to. '/'. $name ) : copy( $from. '/'. $name, $to. '/'. $name );
}

/** Remove a folder this test made */
function unitRemove( string $dir ): void {

	foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false ? unitRemove( $dir. '/'. $name ) : unlink( $dir. '/'. $name );

	@rmdir( $dir );
}

/**
 *	The files below a folder, path => bytes, all of them but the ones a request leaves of itself (the caches of the bundle, the locks)
 *
 *	@param		string		$dir
 *	@param		string		$below
 *
 *	@return 	array
 */
function unitTree( string $dir, string $below = '' ): array {

	$found = [];

	foreach( is_dir( $dir. $below ) === true ? (array) scandir( $dir. $below ) : [] as $name ) {

		if( $name === '.' || $name === '..' || $name === '.cache' || str_ends_with( $name, '.lock' ) === true )
			continue;

		$path = ltrim( $below. '/'. $name, '/' );

		if( is_dir( $dir. '/'. $path ) === true )
			$found += unitTree( $dir, '/'. $path );
		else
			$found[$path] = (string) file_get_contents( $dir. '/'. $path );
	}

	ksort( $found, SORT_STRING );

	return $found;
}

// The features directory of this run: Basis, Design and Theme as they are here, install unit and all
$features = sys_get_temp_dir(). '/nino-theme-unit-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => unitRemove( $features ) );

foreach( [ 'Basis', 'Design', 'Theme' ] as $name ) {
	unitCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );
	unitRemove( $features. '/'. $name. '/tests' );
}

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;

$unit = $features. '/Theme/install';
$shipped = unitTree( $unit. '/data/theme/start' );

/** The next request: the register is read anew and the modules start */
function unitRestart( array &$appData ): void {

	$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/**
 *	A project with the folders of a project, and the three features of this run switched on, in the order the application Website has them
 *
 *	@param		callable|null	$before			Called with the folder of the sandbox and its app data before any feature is switched on
 *
 *	@return 	array											$appData
 */
$project = static function( ?callable $before = null ): array {

	$appData = ninoSandbox( 'theme-unit' );
	$dir = ninoSandboxDir( $appData );

	foreach( [ '/private/templates', '/private/text', '/private/assets', '/public/images' ] as $sub )
		is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

	if( $before !== null )
		$before( $dir, $appData );

	return $appData;
};

/** Switch the three features on: basis and design, and then the one whose unit is under test */
$switchOn = static function( array &$appData, ?array &$report = null ): void {

	foreach( [ 'basis', 'design' ] as $key )
		if( \Nino\Features::activate( $appData, $key ) !== true )
			throw new \RuntimeException( 'cannot switch on '. $key );

	if( \Nino\Features::activate( $appData, 'theme', [], $report ) !== true )
		throw new \RuntimeException( 'cannot switch on theme' );

	unitRestart( $appData );
};

/** The routes of the project as they are stored */
$routes = static fn( array &$appData ): array => (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/http/routes'] ?? [] );

echo "\nA. A project with no page\n";

$appData = $project();
$sandbox = ninoSandboxDir( $appData );
$report = [];
$switchOn( $appData, $report );
$private = $sandbox. '/private';

$templates = [ 'page-home.tpl', 'page-contact.tpl', 'page-404.tpl' ];
check( 'the three templates of the unit are the project\'s, byte for byte, and the unit lays no header and no footer: the theme builds them', array_filter( $templates, static fn( string $name ): bool => is_file( $private. '/templates/'. $name ) === false || file_get_contents( $private. '/templates/'. $name ) !== file_get_contents( $unit. '/templates/'. $name ) ) === []
	&& is_file( $private. '/templates/frame-header.tpl' ) === false && is_file( $private. '/templates/frame-footer.tpl' ) === false && is_file( $unit. '/templates/frame-header.tpl' ) === false );

$placed = $routes( $appData );
check( 'the three routes are there with the menus the start page and the contact page stand in, and the page for an address that is not there answers 404 and is in none',
	array_keys( array_filter( $placed, static fn( array $route, string $key ): bool => str_starts_with( $key, 'GET://' ), ARRAY_FILTER_USE_BOTH ) ) === [ 'GET://', 'GET://contact', 'GET://404' ]
	&& $placed['GET://']['uri'] === '/home' && $placed['GET://']['navs'] === [ 'main' => 1, 'footer' => 1 ] && $placed['GET://contact']['uri'] === '/contact' && $placed['GET://contact']['navs'] === [ 'main' => 2, 'footer' => 2 ]
	&& $placed['GET://404']['uri'] === '/404' && $placed['GET://404']['statusCode'] === 404 && isset( $placed['GET://404']['navs'] ) === false );

$words = [];

foreach( [ 'de_DE', 'en_US' ] as $locale )
	$words[$locale] = (array) ( is_file( $private. '/text/'. $locale. '.php' ) === true ? include $private. '/text/'. $locale. '.php' : [] );

// The words the unit delivers, which the project's words are compared with
$delivered = [];

foreach( [ 'de_DE', 'en_US' ] as $locale )
	$delivered[$locale] = (array) include $unit. '/text/'. $locale. '.php';

check( 'the words of the pages are there in both languages: the title of the start page, and the name of each page - the address of each in the words for every language',
	trim( $delivered['de_DE']['[[/template/page-home/hero/title]]'] ?? '' ) !== '' && $delivered['de_DE']['[[/template/page-home/hero/title]]'] !== ( $delivered['en_US']['[[/template/page-home/hero/title]]'] ?? '' ) && trim( $delivered['de_DE']['[[/_nino/webpage/contact/name]]'] ?? '' ) !== ''
	&& ( $words['de_DE']['[[/template/page-home/hero/title]]'] ?? '' ) === $delivered['de_DE']['[[/template/page-home/hero/title]]'] && ( $words['en_US']['[[/template/page-home/hero/title]]'] ?? '' ) !== '' && ( $words['de_DE']['[[/_nino/webpage/contact/name]]'] ?? '' ) === $delivered['de_DE']['[[/_nino/webpage/contact/name]]']
	&& ( $words['en_US']['[[/_nino/webpage/404/name]]'] ?? '' ) !== '' && ( (array) include $private. '/text/global.php' )['[[/_nino/webpage/home/uri]]'] === '/' );
check( 'the picture of the title area is a place of the Images panel and its file is there', is_file( $sandbox. '/public/images/template/page-home/hero/background.svg' ) === true );

check( 'the working theme is there: the delivery of the unit as it is, every file byte for byte, the delivery is gone, and the website is a theme website', unitTree( $private. '/data/theme/current' ) === $shipped && count( $shipped ) === 22 && isset( $shipped['preview.webp'] ) === true && Theme::isTheme( $appData ) === true
	&& file_exists( $private. '/data/theme/start' ) === false );

$current = Theme::current( $appData );
check( 'the kernel takes the folder as a theme, with no path left out and no fault, and its theme.json is the theme Nino, version 1.1.0, with its brand and no source', $current['problem'] === null && $current['skipped'] === [] && $current['theme']['key'] === 'nino'
	&& $current['theme']['license'] === 'MIT' && $current['theme']['version'] === '1.1.0' && $current['theme']['name'] === 'Nino' && array_key_exists( 'source', $current['theme'] ) === false && \Nino\Packages::check( $appData, \Nino\Packages::THEME, $current['files'] ) === null && \Nino\Modules\Design\Brand::suggestion( $current['theme']['brand'] )['font-title'] === 'system-sans' );

check( 'nothing is built by the activation, and nothing of the folder is in the bundle before a build', is_file( $private. '/assets/theme.css' ) === false && is_file( $private. '/data/theme/live/looks.php' ) === false && is_file( $private. '/data/theme/live/report.php' ) === false
	&& in_array( Theme::SHEET, \Nino\Html::getAssets( $appData, '/.cache/style.css' ), true ) === false );

// The first request of the workbench by a signed-in account builds
ninoUser( $appData, 'maker@example.com', [ Theme::PERM ] );
ninoVisit( $appData, '/_admin' );
$report = Theme::report( $appData );
check( 'the first request of the workbench built: the stylesheet with its head, the looks of the three parts and the report of the folder as it is - nothing resting, left out or passed over',
	is_file( $private. '/assets/theme.css' ) === true && \Nino\Modules\Theme\Compiler::isOwn( (string) file_get_contents( $private. '/assets/theme.css' ) ) === true && array_keys( (array) include $private. '/data/theme/live/looks.php' ) === [ 'footer-wrap', 'header-wrap', 'section-wrap' ]
	&& $report['stamp'] === Theme::stamp( $appData ) && $report['problem'] === null && $report['resting'] === [] && $report['dropped'] === [] && $report['absent'] === [] && $report['skipped'] === [] && $report['foreign'] === false && $report['brand'] === null );

$css = (string) file_get_contents( $private. '/assets/theme.css' );
// The stylesheet of a theme with no token in a look is the css of its files and nothing more: the body is made here from the files of the delivery alone - the css
// of each part, then the css of each look under its mark, by group, component and look, then the theme.css - so that it follows any change of the theme Nino
$sections = [ 'part' => [], 'look' => [] ];

foreach( $shipped as $path => $bytes )
	if( trim( $bytes ) === '' )
		continue;
	else if( preg_match( '#^parts/([a-z0-9-]+)/part\.css$#', $path, $found ) === 1 )
		$sections['part'][$found[1]] = '/* part '. $found[1]. " */\n". trim( $bytes );
	else if( preg_match( '#^parts/([a-z0-9-]+)/looks/([a-z0-9-]+)\.([a-z0-9-]+)\.css$#', $path, $found ) === 1 )
		$sections['look'][$found[1]][$found[2]][$found[3]] = '/* look '. $found[2]. '.'. $found[3]. " */\n". trim( $bytes );

ksort( $sections['part'], SORT_STRING );
ksort( $sections['look'], SORT_STRING );
$body = array_values( $sections['part'] );

foreach( $sections['look'] as $components ) {

	ksort( $components, SORT_STRING );

	foreach( $components as $looks ) {
		ksort( $looks, SORT_STRING );
		array_push( $body, ...array_values( $looks ) );
	}
}

if( trim( $shipped['theme.css'] ?? '' ) !== '' )
	$body[] = "/* theme.css */\n". trim( $shipped['theme.css'] );

check( 'the stylesheet of the theme Nino, which sets no token, is the css of its files and no byte more: below the head, the css of each part and each look under its mark, in their order',
	\Nino\Modules\Theme\Compiler::isOwn( $css ) === true && substr( $css, strpos( $css, "\n" ) + 1 ) === implode( "\n\n", $body ). "\n" );
check( 'the stylesheet has the css of the three looks, the part of the header and the rule below the title in the name the section has it, and no token of a value',
	str_contains( $css, '.header-wrap--look-bar' ) === true && str_contains( $css, '/* look footer-wrap.dark */' ) === true && str_contains( $css, '.section-wrap--look-band' ) === true && str_contains( $css, '.header-logo' ) === true
	&& str_contains( $css, 'var(--section-title-rule)' ) === true && str_contains( $css, 'x-rule' ) === false && str_contains( $css, ':root' ) === false && str_contains( $css, '--variant' ) === false );

// The bar and the dark surface stand on a ground of the kernel, which sets the colour tokens of a title and a subtitle on them: the theme Nino has no rule of its own for them, and says the grounds in the looks it adds
$tokenRules = preg_match_all( '/^([^\/\n][^{\n]*)\{([^}\n]*--section-(?:sub)?title-colour[^}\n]*)\}$/m', $css, $found, PREG_SET_ORDER );
$looksOfUnit = (array) include $private. '/data/theme/live/looks.php';
check( 'the stylesheet has no rule that sets the colour tokens of the title and the subtitle, and the looks say the ground of each: the bar stands on primary and the dark surface of the footer on dark, the band on none',
	$tokenRules === 0 && ( $looksOfUnit['header-wrap']['grounds'] ?? null ) === [ 'bar' => 'primary' ] && ( $looksOfUnit['footer-wrap']['grounds'] ?? null ) === [ 'dark' => 'dark' ] && array_key_exists( 'grounds', $looksOfUnit['section-wrap'] ) === false
	&& \Nino\Components::looks( $appData, 'header-wrap' )['grounds'] === [ 'bar' => 'primary' ] && \Nino\Components::looks( $appData, 'footer-wrap' )['grounds'] === [ 'dark' => 'dark' ] && \Nino\Components::looks( $appData, 'section-wrap' )['grounds'] === [] );

// The one visitor's request where there is no request of the workbench before it: it builds the stylesheet once, and a second one finds it
$other = $project();
$otherDir = ninoSandboxDir( $other );
$switchOn( $other );
check( 'a project with the unit applied and no stylesheet: the working theme is there, nothing is built', Theme::isTheme( $other ) === true && is_file( $otherDir. '/private/assets/theme.css' ) === false );

ninoVisit( $other, '/' );
$sheetFile = $otherDir. '/private/assets/theme.css';
$files = [ $sheetFile, $otherDir. '/private/data/theme/live/looks.php', $otherDir. '/private/data/theme/live/report.php' ];
$seen = array_map( static fn( string $file ): array => is_file( $file ) === true ? [ filesize( $file ), filemtime( $file ), md5_file( $file ) ] : [], $files );
check( 'the request of a visitor built the stylesheet, the looks and the report once, from the folder, and the stylesheet is in the bundle of the request', $seen[0] !== [] && $seen[1] !== [] && $seen[2] !== [] && Theme::report( $other )['stamp'] === Theme::stamp( $other )
	&& in_array( Theme::SHEET, \Nino\Html::getAssets( $other, '/.cache/style.css' ), true ) === true );

clearstatcache();
ninoVisit( $other, '/' );
ninoVisit( $other, '/contact' );
clearstatcache();
check( 'the next requests of visitors write nothing: not one of the three files is changed', array_map( static fn( string $file ): array => [ filesize( $file ), filemtime( $file ), md5_file( $file ) ], $files ) === $seen );
check( 'it started without a warning', ninoWarnings() === [] );

echo "\nB. A project that has a page\n";

$withPage = $project( static function( string $dir, array &$appData ): void {

	$appData['/nino/http/routes']['GET://'] = [ 'uri' => '/start', 'body' => '[template /templates/page-start]', 'navs' => [ 'main' => 1 ] ];
	\Nino\AppData::writeContentData( $appData, [ '/nino/http/routes' ] );
	file_put_contents( $dir. '/private/templates/page-start.tpl', '<main><h1>Our start</h1></main>' );
} );
$pageDir = ninoSandboxDir( $withPage );
$before = unitTree( $pageDir );
$report = [];

foreach( [ 'basis', 'design' ] as $key )
	\Nino\Features::activate( $withPage, $key );

$baseline = unitTree( $pageDir );
check( 'the unit of Theme places nothing: no template, no route, no word, no picture, no folder of a theme', \Nino\Features::activate( $withPage, 'theme', [], $report ) === true && ( $report['skipped'] ?? '' ) === 'pages' );
$after = unitTree( $pageDir );
$moved = array_keys( array_diff_assoc( $after, $baseline ) + array_diff_assoc( $baseline, $after ) );
check( 'what changed in the project is the record of the feature and nothing of the unit', array_filter( $moved, static fn( string $path ): bool => str_starts_with( $path, 'private/templates/' ) === true || str_starts_with( $path, 'private/text/' ) === true || str_starts_with( $path, 'private/data/theme' ) === true
	|| str_starts_with( $path, 'public/' ) === true ) === [] && is_file( $pageDir. '/private/templates/page-home.tpl' ) === false && array_keys( array_filter( $routes( $withPage ), static fn( array $route, string $key ): bool => str_starts_with( $key, 'GET://' ), ARRAY_FILTER_USE_BOTH ) ) === [ 'GET://' ]
	&& $routes( $withPage )['GET://']['uri'] === '/start' && is_dir( $pageDir. '/private/data/theme/current' ) === false );
unitRestart( $withPage );
check( 'the project is no theme website and a visitor\'s request builds nothing', Theme::isTheme( $withPage ) === false && ( ninoVisit( $withPage, '/' ) !== [] ) && is_file( $pageDir. '/private/assets/theme.css' ) === false && is_dir( $pageDir. '/private/data/theme/live' ) === false );

echo "\nC. The unit applied twice\n";

// The project of A, which a request of the workbench built: the unit is applied a second time, as an update of the feature applies it
$state = unitTree( $sandbox );
$routesBefore = $routes( $appData );
$again = [];
check( 'the unit is applied to a project that has it already', \Nino\Features::activate( $appData, 'theme', [], $again ) === true );
clearstatcache();
$moved = array_keys( array_diff_assoc( unitTree( $sandbox ), $state ) + array_diff_assoc( $state, unitTree( $sandbox ) ) );
check( 'not a file of the project is another: the templates, the words, the picture, the folder of the working theme and what was built from it are what they were, and the routes with their menus',
	array_values( array_filter( $moved, static fn( string $path ): bool => str_starts_with( $path, 'private/templates/' ) === true || str_starts_with( $path, 'private/text/' ) === true || str_starts_with( $path, 'private/data/theme' ) === true || str_starts_with( $path, 'private/assets/' ) === true
	|| str_starts_with( $path, 'public/' ) === true ) ) === [] && $routes( $appData ) === $routesBefore && unitTree( $private. '/data/theme/current' ) === $shipped );

// The first application made pages: the second is the one of a project that has them, and the project's own changes of its working theme are its own
$part = json_decode( (string) file_get_contents( $private. '/data/theme/current/parts/section/part.json' ), true );
$part['tokens'] = [ 'section-title.rule' => '2px' ];
$mineBytes = \Nino\Modules\Theme\Store::form( 'parts/section/part.json', (string) json_encode( $part ) );
file_put_contents( $private. '/data/theme/current/parts/section/part.json', $mineBytes );
unlink( $private. '/data/theme/current/parts/footer/looks/footer-wrap.dark.css' );
$third = [];
check( 'applied a second time after the project changed a file of its working theme and took another out, the unit is left out for the pages the first application made, and touches neither', \Nino\Features::activate( $appData, 'theme', [], $third ) === true && ( $third['skipped'] ?? '' ) === 'pages'
	&& file_get_contents( $private. '/data/theme/current/parts/section/part.json' ) === $mineBytes && is_file( $private. '/data/theme/current/parts/footer/looks/footer-wrap.dark.css' ) === false );
check( 'the report of the second application says the same: it was left out for the pages', ( $again['skipped'] ?? '' ) === 'pages' );

echo "\nD. A working theme of its own where the project has no page\n";

$hand = $project( static function( string $dir ): void {

	// The theme of the project: a theme.json of its own with no part, a note, and a folder of git - which a person who keeps the theme in git has there
	mkdir( $dir. '/private/data/theme/current/.git', 0777, true );
	file_put_contents( $dir. '/private/data/theme/current/theme.json', "{\n    \"key\": \"mine\",\n    \"version\": \"0.3.0\",\n    \"name\": \"Mine\",\n    \"description\": \"My own theme.\"\n}\n" );
	file_put_contents( $dir. '/private/data/theme/current/notes.md', "my notes\n" );
	file_put_contents( $dir. '/private/data/theme/current/.git/HEAD', "ref: refs/heads/main\n" );
} );
$handDir = ninoSandboxDir( $hand );
$mine = unitTree( $handDir. '/private/data/theme/current' );
$switchOn( $hand );
$now = unitTree( $handDir. '/private/data/theme/current' );
check( 'the working theme of the project is as it was, every file byte for byte, and not a file of the theme Nino is in it; the delivery is gone', $now === $mine && file_exists( $handDir. '/private/data/theme/start' ) === false
	&& is_file( $handDir. '/private/templates/page-home.tpl' ) === true );
check( 'a note and the folder of git are where they were, with the bytes they had', $now['notes.md'] === $mine['notes.md'] && $now['.git/HEAD'] === $mine['.git/HEAD'] );

$read = Theme::current( $hand );
check( 'the folder is a theme of the key the project gave it, with no part of the unit in it, and what no part of a theme names is named and never touched', $read['problem'] === null && $read['theme']['key'] === 'mine' && isset( $read['files']['parts/header/part.json'] ) === false
	&& $read['skipped'] !== [] && array_diff( $read['skipped'], [ '.git', '.git/HEAD', 'notes.md' ] ) === [] && in_array( 'notes.md', $read['skipped'], true ) === true );

ninoUser( $hand, 'maker@example.com', [ Theme::PERM ] );
ninoVisit( $hand, '/_admin' );
check( 'the first request of the workbench builds it: no look of the unit is among the looks of the project, and the report names the paths that are no part of a theme', is_file( $handDir. '/private/assets/theme.css' ) === true && (array) ( include $handDir. '/private/data/theme/live/looks.php' ) === []
	&& Theme::report( $hand )['theme']['key'] === 'mine' && Theme::report( $hand )['problem'] === null && array_diff( Theme::report( $hand )['skipped'], [ '.git', '.git/HEAD', 'notes.md' ] ) === [] && Theme::report( $hand )['skipped'] !== [] );
check( 'nothing the project had there was written by the build', unitTree( $handDir. '/private/data/theme/current' ) === $now );

// A folder whose theme.json is no theme: it has a theme.json, so it is the project's and not touched, and the report names the file; nothing is built, and the website has no stylesheet of the theme
$broken = $project( static function( string $dir ): void {

	mkdir( $dir. '/private/data/theme/current', 0777, true );
	file_put_contents( $dir. '/private/data/theme/current/theme.json', "{ \"key\": \"mine\" }\n" );
} );
$brokenDir = ninoSandboxDir( $broken );
$switchOn( $broken );
check( 'a theme.json that lacks the name and the version is kept as it is, the folder holds nothing but it, the delivery is gone, and the folder is no theme', file_get_contents( $brokenDir. '/private/data/theme/current/theme.json' ) === "{ \"key\": \"mine\" }\n"
	&& array_keys( unitTree( $brokenDir. '/private/data/theme/current' ) ) === [ 'theme.json' ] && file_exists( $brokenDir. '/private/data/theme/start' ) === false && Theme::current( $broken )['problem'] !== null && Theme::current( $broken )['problem']['path'] === 'theme.json' );

ninoUser( $broken, 'maker@example.com', [ Theme::PERM ] );
ninoVisit( $broken, '/_admin' );
$report = Theme::report( $broken );
check( 'the first request of the workbench is refused by the folder: the report names theme.json, there is no stylesheet and no looks, and the website is as it is without a theme', is_file( $brokenDir. '/private/assets/theme.css' ) === false && is_file( $brokenDir. '/private/data/theme/live/looks.php' ) === false
	&& ( $report['problem']['path'] ?? '' ) === 'theme.json' && $report['stamp'] === Theme::stamp( $broken ) && ( $report['built'] ?? null ) === null );

$after = unitTree( $brokenDir. '/private/data/theme/live' );
ninoVisit( $broken, '/' );
ninoVisit( $broken, '/' );
check( 'a visitor\'s request after it writes nothing: the folder that was refused is not built a second time for a stylesheet that is not there', unitTree( $brokenDir. '/private/data/theme/live' ) === $after && is_file( $brokenDir. '/private/assets/theme.css' ) === false );
check( 'nothing of it was a warning', ninoWarnings() === [] );

echo "\nE. The delivery\n";

// A new project, the unit applied and no request after it: the theme Nino is a delivery in a folder of its own, no theme of the project yet
$fresh = $project();
$freshDir = ninoSandboxDir( $fresh );

foreach( [ 'basis', 'design', 'theme' ] as $key )
	\Nino\Features::activate( $fresh, $key );

check( 'the unit puts the theme Nino as a delivery into data/theme/start, byte for byte, and the project has no working theme yet', unitTree( $freshDir. '/private/data/theme/start' ) === $shipped && file_exists( $freshDir. '/private/data/theme/current' ) === false && Theme::isTheme( $fresh ) === false );

// The first request of a visitor of the new site: the stylesheet is not there, the site is to get the theme Nino built
unitRestart( $fresh );
check( 'the request that begins takes the delivery: the working theme is the theme Nino whole, the delivery is gone, and the stylesheet is not built yet', unitTree( $freshDir. '/private/data/theme/current' ) === $shipped && file_exists( $freshDir. '/private/data/theme/start' ) === false
	&& Theme::isTheme( $fresh ) === true && is_file( $freshDir. '/private/assets/theme.css' ) === false );
ninoVisit( $fresh, '/' );
check( 'the request of the visitor builds it: the stylesheet of the theme Nino is there and in the bundle, and the folder of the working theme is as it was', is_file( $freshDir. '/private/assets/theme.css' ) === true && in_array( Theme::SHEET, \Nino\Html::getAssets( $fresh, '/.cache/style.css' ), true ) === true
	&& unitTree( $freshDir. '/private/data/theme/current' ) === $shipped && Theme::report( $fresh )['problem'] === null );

// A build that no request of this process began with takes it as well: every writer and every build passes the one lock
$built = $project();
$builtDir = ninoSandboxDir( $built );

foreach( [ 'basis', 'design', 'theme' ] as $key )
	\Nino\Features::activate( $built, $key );

\Nino\Features::registerComponents( $built );
$delivered = unitTree( $builtDir. '/private/data/theme/start' ) === $shipped && file_exists( $builtDir. '/private/data/theme/current' ) === false;
$answer = Theme::build( $built, true );
check( 'a build takes the delivery before it reads the working theme: the theme Nino is built whole and the delivery is gone', $delivered === true && $answer['problem'] === null && $answer['built'] === true && unitTree( $builtDir. '/private/data/theme/current' ) === $shipped
	&& file_exists( $builtDir. '/private/data/theme/start' ) === false && is_file( $builtDir. '/private/assets/theme.css' ) === true );

// The delivery is no part of the working theme: neither the stamp nor the files that are read name it
$stamp = Theme::stamp( $built );
mkdir( $builtDir. '/private/data/theme/start/parts/other', 0777, true );
file_put_contents( $builtDir. '/private/data/theme/start/parts/other/part.css', ".other { color: red; }\n" );
file_put_contents( $builtDir. '/private/data/theme/start/theme.json', '{ "key": "start" }' );
$read = Theme::current( $built );
check( 'a delivery that is there is in no stamp and in no list of the files of the working theme', Theme::stamp( $built ) === $stamp && $read['files'] === Theme::current( $built )['files'] && array_filter( array_keys( $read['files'] ), static fn( string $path ): bool => str_contains( $path, 'other' ) === true ) === []
	&& array_filter( $read['skipped'], static fn( string $path ): bool => str_contains( $path, 'start' ) === true ) === [] && $read['theme']['key'] === 'nino' );
unitRestart( $built );
check( 'and the next request removes it, with the working theme not touched', file_exists( $builtDir. '/private/data/theme/start' ) === false && unitTree( $builtDir. '/private/data/theme/current' ) === $shipped );

// The project of a theme of its own that has no footer and no blocks: the unit applied a second time - the feature off, the routes of the pages gone, the feature on - leaves it as it is
$other = [ 'parts/header/part.css' => ".header-logo { gap: 4px; }\n", 'parts/section/part.css' => ".section-wrap { margin: 0; }\n", 'theme.json' => "{\n    \"key\": \"other\",\n    \"version\": \"1.0.0\",\n    \"name\": \"Other\",\n    \"description\": \"Another theme.\"\n}\n" ];
$own = $project( static function( string $dir ) use ( $other ): void {

	foreach( $other as $path => $bytes ) {

		is_dir( dirname( $dir. '/private/data/theme/current/'. $path ) ) === true || mkdir( dirname( $dir. '/private/data/theme/current/'. $path ), 0777, true );
		file_put_contents( $dir. '/private/data/theme/current/'. $path, $bytes );
	}
} );
$ownDir = ninoSandboxDir( $own );
$switchOn( $own );
$kept = unitTree( $ownDir. '/private/data/theme/current' );
\Nino\Features::deactivate( $own, 'theme' );

$routesNow = $routes( $own );

foreach( array_keys( array_filter( $routesNow, static fn( array $route, string $key ): bool => str_starts_with( $key, 'GET://' ), ARRAY_FILTER_USE_BOTH ) ) as $key )
	unset( $own['/nino/http/routes'][$key] );

\Nino\AppData::writeContentData( $own, [ '/nino/http/routes' ] );
$second = [];
\Nino\Features::activate( $own, 'theme', [], $second );
check( 'the unit is applied a second time to a project without pages: the delivery of the theme Nino is there beside the working theme of the project', ( $second['skipped'] ?? '' ) !== 'pages' && unitTree( $ownDir. '/private/data/theme/start' ) === $shipped );
unitRestart( $own );
check( 'the working theme of the project is byte for byte what it was - no file of the theme Nino in it, no footer, no block - and the delivery is gone', unitTree( $ownDir. '/private/data/theme/current' ) === $kept && $kept === $other
	&& file_exists( $ownDir. '/private/data/theme/start' ) === false );

// A folder with anything in it and no theme.json is the project's and is never overwritten: it stays byte for byte and the delivery goes
$bare = $project( static function( string $dir ): void {

	mkdir( $dir. '/private/data/theme/current/parts/section', 0777, true );
	mkdir( $dir. '/private/data/theme/current/.git', 0777, true );
	file_put_contents( $dir. '/private/data/theme/current/stale.txt', "what a hand left\n" );
	file_put_contents( $dir. '/private/data/theme/current/.git/HEAD', "ref: refs/heads/main\n" );
	file_put_contents( $dir. '/private/data/theme/current/parts/section/part.css', ".section-wrap { color: red; }\n" );
} );
$bareDir = ninoSandboxDir( $bare );
$bareBefore = unitTree( $bareDir. '/private/data/theme/current' );
$switchOn( $bare );
check( 'a folder of the working theme with files in it and no theme.json is left as it is, byte for byte, and the delivery is gone', $bareBefore !== [] && unitTree( $bareDir. '/private/data/theme/current' ) === $bareBefore && file_exists( $bareDir. '/private/data/theme/start' ) === false
	&& glob( $bareDir. '/private/data/theme/*.old' ) === [] && Theme::isTheme( $bare ) === false );

// A folder that is empty gives its place to the delivery
$empty = $project( static function( string $dir ): void {
	mkdir( $dir. '/private/data/theme/current', 0777, true );
} );
$emptyDir = ninoSandboxDir( $empty );
$switchOn( $empty );
check( 'an empty folder of the working theme is the theme Nino whole, and the delivery is gone', unitTree( $emptyDir. '/private/data/theme/current' ) === $shipped && file_exists( $emptyDir. '/private/data/theme/start' ) === false && Theme::isTheme( $empty ) === true );
check( 'it started without a warning', ninoWarnings() === [] );

ninoDone( $appData );

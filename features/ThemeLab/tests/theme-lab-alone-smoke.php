<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-alone-smoke.php		Contract test for the feature ThemeLab with what it requires and nothing beside it: a project with Basis, Design, Theme and Builder and the lab on and no
 *															other feature, and what the feature does there - lists the working theme, takes a draft, draws the page and the demo of a group with it - and what it does not
 *															do once it is switched off
 *
 *															A. the feature with what it requires: Basis, Theme, Builder and Design; nothing else is listed or loaded
 *															B. the list, the draft and the demo where no other feature is: a token draws the changed file over the working theme and a visitor is not given it; the
 *															   area Blocks: a block is made, opened and drawn alone on a page of its own for the account that has the token
 *															C. off without effect: the pages of the website - the home page, the contact page and the page that is not found, in both languages, with the nonce of
 *															   the script and the token of a form fixed - are the same bytes with the feature on and off, and the
 *															   tree of the project is the same but for private/config.php
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-alone-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-alone-smoke.php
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

// The features directory of this run: the five features and no other, as they are here
$features = sys_get_temp_dir(). '/nino-theme-lab-alone-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => aloneRemove( $features ) );

foreach( [ 'Basis', 'Design', 'Theme', 'Builder', 'ThemeLab' ] as $name ) {
	aloneCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );
	aloneRemove( $features. '/'. $name. '/tests' );
}

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';
require $root. '/_admin/install/Install.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;
use Nino\Preview;

/** The next request: the register is read anew and the modules start */
function aloneRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** The project booted the way a request boots it, the token of the form and the nonce of the script block fixed at their source and the year of the footer the clock's of the test */
function aloneBoot( string $sandbox, string $locale ): array {

	$_SESSION = [];

	$appData = [ './nino/uid' => $sandbox ];
	\Nino\AppData::prepare( $appData );

	$appData['./nino/filesystem/path']				= $sandbox;
	$appData['./nino/filesystem/configpath']	= $sandbox. '/private';
	$appData['./nino/filesystem/contentpath']	= $sandbox. '/private';
	$appData['./nino/filesystem/publicpath']	= $sandbox. '/public';
	$appData['./nino/test/sandbox']						= $sandbox;

	\Nino\Filesystem::init( $appData );
	\Nino\AppData::init( $appData );
	$appData['/nino/dir'] = '';
	\Nino\Locales::init( $appData );
	\Nino\Csrf::init( $appData );
	\Nino\Html::init( $appData );
	\Nino\Auth::init( $appData );

	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );

	$appData['./nino/locales/current'] = $locale;

	\Nino\Callbacks::registerCallback( $appData, '/nino/http/response', static function( array &$appData, array &$request ): void {
		\Nino\Html::addFills( $appData, [ '/nino/date/year' => '2026' ], '*' );
	} );

	\Nino\Runtime::setSessionValue( $appData, './nino/csrf/token', str_repeat( 'c', 64 ) );
	$appData['./nino/jstext/nonce'] = str_repeat( 'a', 32 );

	return $appData;
}

/**
 *	Every file below the folders put into the past: the visits that settle a project write theme.css a second ahead (the compiler) and brand.css in the current second, so that
 *	the bundle holds files that are too young to be trusted and is built once more when that second has passed (\Nino\Modules\Assets) - the stylesheet's ?v= changes once, with
 *	the same content. What is old stays as it is, and the next visit builds the bundle that stays
 */
function aloneBackdate( array $folders ): void {

	foreach( $folders as $folder )
		if( is_dir( $folder ) === true )
			foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file )
				if( $file->isFile() === true )
					touch( $file->getPathname(), time() - 10 );
}

/** A visitor's request of the project: [ status, body ] */
function aloneVisit( string $sandbox, string $locale, string $uri ): array {

	$appData = aloneBoot( $sandbox, $locale );
	$request = \Nino\request( $appData, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'example.com', 'HTTPS' => 'on' ] );

	return [ (int) ( $request['/nino/http/response']['statusCode'] ?? 0 ), (string) ( $request['/nino/http/response']['body'] ?? '' ) ];
}

/** The files of the project, relative path => md5, but for private/config.php */
function aloneTree( string $base ): array {

	$tree = [];

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) as $file )
		if( $file->isFile() === true && substr( $file->getPathname(), strlen( $base ) ) !== '/private/config.php' )
			$tree[substr( $file->getPathname(), strlen( $base ) )] = md5_file( $file->getPathname() );

	ksort( $tree );

	return $tree;
}

/** One call of an action of the panel */
function aloneCall( array &$appData, string $action, array $data = [] ): array {

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, 'theme-lab/'. $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}


/** The whole answer to a request of the website, with the draft the session holds: the request, the response of the route and the drawing of the page */
function aloneAnswer( array &$appData, string $uri ): array {

	$request = [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1' ];
	\Nino\Http::request( $appData, $request );
	\Nino\Http::response( $appData, $request );
	\Nino\Html::response( $appData, $request );

	return $request['/nino/http/response'];
}

echo "\nA. The feature with what it requires\n";

check( 'the features directory of the run holds Basis, Design, Theme, Builder and the lab and nothing else', array_values( array_diff( (array) scandir( $features ), [ '.', '..' ] ) ) === [ 'Basis', 'Builder', 'Design', 'Theme', 'ThemeLab' ] );

$manifest = \Nino\Features::manifest( $features. '/ThemeLab' );
check( 'the lab requires Basis, Theme, Builder and Design and nothing more: no catalogue', is_array( $manifest ) === true && $manifest['requires'] === [ 'basis', 'theme', 'builder', 'design' ] );

$appData = ninoSandbox( 'theme-lab-alone' );
$sandbox = ninoSandboxDir( $appData );

foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
	is_dir( $sandbox. $sub ) === true || mkdir( $sandbox. $sub, 0777, true );

foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] as $key )
	if( \Nino\Features::activate( $appData, $key ) !== true )
		throw new \RuntimeException( 'cannot switch on '. $key );

aloneRestart( $appData );
$on = array_keys( array_filter( \Nino\Features::all( $appData ), static fn( array $feature ): bool => $feature['active'] === true ) );
sort( $on );
check( 'the five features are the ones that are on, and no other', $on === [ 'basis', 'builder', 'design', 'theme', 'theme-lab' ] );

echo "\nB. The list, the draft and the demo\n";

ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );
[ $status, $list ] = aloneCall( $appData, 'list' );
check( 'the list names the working theme, the delivered one, on a website that is a theme website', $status === 200 && $list['website'] === true && $list['theme']['key'] === 'nino' && $list['stamp'] === Theme::stamp( $appData ) );

$css = ".alone-probe { margin: 41px; }\n";
[ $status, $made ] = aloneCall( $appData, 'preview', [ 'stamp' => $list['stamp'], 'files' => [ 'theme.css' => $css ] ] );
check( 'a draft is taken: the token and the query that asks for it', $status === 200 && preg_match( Preview::TOKEN, (string) ( $made['token'] ?? '' ) ) === 1 && $made['query'] === Preview::QUERY. '='. $made['token'] );

$plain = aloneAnswer( $appData, '/' );
ninoVisit( $appData, '/?'. Preview::QUERY. '='. $made['token'] );
$drawn = (string) \Nino\Modules\Assets::doShortcode( $appData, [ '/.cache/style.css' ] );
ninoVisit( $appData, '/' );
$live = (string) \Nino\Modules\Assets::doShortcode( $appData, [ '/.cache/style.css' ] );
check( 'the bundle of a request with the token has the draft in a style element of its own, and the bundle of one without it has not', str_contains( $drawn, '<style data-nino-theme-preview>' ) === true && str_contains( $drawn, 'alone-probe' ) === true && str_contains( $live, 'alone-probe' ) === false );

$demoKey = array_column( $list['demos'], 'key' )[0] ?? '';
$demo = aloneAnswer( $appData, '/?'. ThemeLab::DEMO. '='. $demoKey. '&'. Preview::QUERY. '='. $made['token'] );
check( 'the demo of a group is a page of its own with the draft in it, and with no token it is the start page', $demoKey !== '' && $demo['statusCode'] === 200 && str_contains( (string) $demo['body'], '<title>Preview</title>' ) === true && str_contains( (string) $demo['body'], 'alone-probe' ) === true
	&& (string) aloneAnswer( $appData, '/?'. ThemeLab::DEMO. '='. $demoKey )['body'] === (string) $plain['body'] );

// The area Blocks with the features this lab requires and no catalogue: a block is made, opened and drawn alone on a page of its own, for the account that holds the token only
[ $status, $blockMade ] = aloneCall( $appData, 'block-make', [ 'name' => 'Alone block', 'category' => 'content', 'locale' => 'de_DE', 'stamp' => $list['stamp'] ] );
check( 'a block is made with Basis, Design, Theme, Builder and the lab alone: 200 and the key, the folder is in the working theme', $status === 200 && ( $blockMade['key'] ?? '' ) === 'alone-block' && isset( Theme::current( $appData )['files']['blocks/alone-block/block.tpl'] ) === true );
[ , $open ] = aloneCall( $appData, 'block-open', [ 'key' => 'alone-block', 'locale' => 'de_DE' ] );
[ $status, $blockDraft ] = aloneCall( $appData, 'block-preview', [ 'key' => 'alone-block', 'locale' => 'de_DE', 'tree' => $open['tree'], 'stamp' => $open['stamp'] ] );
$alone = $status === 200 ? aloneAnswer( $appData, (string) $blockDraft['address']. '?'. $blockDraft['query'] ) : [ 'statusCode' => 0, 'body' => '' ];
check( 'the block is drawn alone on a page of its own for the account that has the token: the root of the block is in it and no other section of the page', $status === 200 && $alone['statusCode'] === 200 && str_contains( (string) $alone['body'], 'id="alone-block"' ) === true
	&& substr_count( (string) $alone['body'], 'class="section-wrap"' ) === 1 );
// The place the footer of a block stands under: the editor's preview draws it with its hint, as a tall place that the footer stands at the foot of
unset( $appData['./nino/template/swapped'] );
[ $status, $footMade ] = aloneCall( $appData, 'block-make', [ 'name' => 'Alone foot', 'category' => 'footer', 'side' => 'footer', 'locale' => 'de_DE', 'stamp' => $open['stamp'] ] );
[ , $footOpen ] = aloneCall( $appData, 'block-open', [ 'key' => 'alone-foot', 'locale' => 'de_DE' ] );
[ $footStatus, $footDraft ] = aloneCall( $appData, 'block-preview', [ 'key' => 'alone-foot', 'locale' => 'de_DE', 'tree' => $footOpen['tree'] ?? [], 'stamp' => $footOpen['stamp'] ?? '', 'hint' => 'Page content' ] );
$footPage = $footStatus === 200 ? aloneAnswer( $appData, (string) $footDraft['address']. '?'. $footDraft['query'] ) : [ 'statusCode' => 0, 'body' => '' ];
check( 'the preview of a footer in the editor has its hint in the place above it, and the place is tall: the footer stands at the foot of the preview', $status === 200 && $footStatus === 200 && $footPage['statusCode'] === 200 && preg_match( '~<main class="theme-lab-place"[^>]*>Page content</main>~', (string) $footPage['body'] ) === 1
	&& str_contains( (string) $footPage['body'], 'main.theme-lab-place{min-height:40vh;' ) === true );

check( 'the draft of a block is no write: the block has the files it was made with', array_keys( array_filter( Theme::current( $appData )['files'], static fn( string $path ): bool => str_starts_with( $path, 'blocks/alone-block/' ) === true, ARRAY_FILTER_USE_KEY ) ) === [ 'blocks/alone-block/block.json', 'blocks/alone-block/block.tpl', 'blocks/alone-block/text/de_DE.json', 'blocks/alone-block/text/en_US.json' ] );

// The next request: the halves of the page that the drawing of the block alone put in place of the frame are the request's own
unset( $appData['./nino/template/swapped'] );
\Nino\Auth::logoutUser( $appData );
check( 'a visitor with the token has neither the draft, nor the demo, nor the block alone', str_contains( (string) aloneAnswer( $appData, (string) $blockDraft['address']. '?'. $blockDraft['query'] )['body'], 'id="alone-block"' ) === false && str_contains( (string) aloneAnswer( $appData, '/?'. Preview::QUERY. '='. $made['token'] )['body'], 'alone-probe' ) === false && (string) aloneAnswer( $appData, '/?'. ThemeLab::DEMO. '='. $demoKey. '&'. Preview::QUERY. '='. $made['token'] )['body'] === (string) aloneAnswer( $appData, '/' )['body'] );
check( 'it ended without a warning', ninoWarnings() === [] );

echo "\nC. Off without effect\n";

$app = ninoSandbox( 'theme-lab-alone-e8' );
$dir = ninoSandboxDir( $app );
$locales = [ 'de_DE', 'en_US' ];
$app['/nino/dir']								= '';
$app['/nino/locales/available']	= $locales;
$app['/nino/html/navs']					= \Nino\AppData::DEFAULTS['/nino/html/navs'];
$app['/nino/modules']						= [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf' ];

foreach( [ '/private/templates', '/public/images', '/private/text', '/private/assets' ] as $sub )
	mkdir( $dir. $sub, 0777, true );

\Nino\Filesystem::putFileContent( $app, '/config.php', [ '/nino/locales/native' => $locales[0], '/nino/locales/available' => $locales ] );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
[ $status ] = ninoCall( $app, [ \Nino\Install\Setup::class, 'apiApply' ], [ 'locales' => $locales, 'native' => $locales[0], 'modules' => [] ] );

foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] as $key )
	if( \Nino\Features::activate( $app, $key ) !== true )
		throw new \RuntimeException( 'cannot switch on '. $key );

aloneRestart( $app );
ninoUser( $app, 'maker@example.com', [ ThemeLab::PERM, Theme::PERM ] );

// The first visits settle what a first visit settles (the bundle, the stylesheet of the theme); then the files they wrote and the features copy are put into the past, so that the
// bundle is built once more where it has to be, and the measure is the visit after the second one
$cases = [];

foreach( [ 'de_DE', 'en_US' ] as $locale )
	foreach( [ '/', '/contact', '/404' ] as $uri ) {
		aloneVisit( $dir, $locale, $uri );
		$cases[$locale. ' '. $uri] = null;
	}

aloneBackdate( [ $dir. '/private/assets', $dir. '/public/.cache', $features ] );

foreach( array_keys( $cases ) as $label ) {
	aloneVisit( $dir, explode( ' ', $label )[0], explode( ' ', $label )[1] );
	$cases[$label] = aloneVisit( $dir, explode( ' ', $label )[0], explode( ' ', $label )[1] );
}

$before = aloneTree( $dir );
check( 'the website is a theme website and its pages are there: the home page and the contact page answer 200 and the other 404', Theme::isTheme( $app ) === true && ( function() use ( $cases ): bool {
	foreach( [ 'de_DE', 'en_US' ] as $locale )
		if( $cases[$locale. ' /'][0] !== 200 || $cases[$locale. ' /contact'][0] !== 200 || $cases[$locale. ' /404'][0] !== 404 || strlen( $cases[$locale. ' /'][1] ) < 1000 )
			return false;

	return true;
} )() );
check( 'the pages of a visit are the same bytes on a second visit: the measure is settled', ( function() use ( $dir, $cases ): bool {
	foreach( $cases as $label => $case )
		if( aloneVisit( $dir, explode( ' ', $label )[0], explode( ' ', $label )[1] ) !== $case )
			return false;

	return true;
} )() && aloneTree( $dir ) === $before );

check( 'the feature is switched off', \Nino\Features::deactivate( $app, 'theme-lab' ) === true );
aloneRestart( $app );

$same = [];

foreach( $cases as $label => $case )
	$same[$label] = aloneVisit( $dir, explode( ' ', $label )[0], explode( ' ', $label )[1] ) === $case;

check( 'every page of the website is byte for byte the same with the feature off: '. implode( ', ', array_keys( $same ) ), array_filter( $same ) === $same && count( $same ) === 6 );
check( 'and the tree of the project is the same but for private/config.php: nothing was written, nothing was removed', aloneTree( $dir ) === $before );
check( 'the panel is gone with the feature: its actions are not in the registry', isset( \Nino\Admin\Admin::panels( $app )['theme-lab'] ) === false );
check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $appData );

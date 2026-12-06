<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-catalogue-alone-smoke.php	Contract test for the feature ThemeCatalogue with what it requires and nothing beside it: a project with Basis, Design, Theme and the catalogue
 *																	on and no Builder, no lab and no other feature, and what the feature does there - lists the themes, activates one, shows a theme file and keeps it, downloads and deletes one - and
 *																	what it does not do once it is switched off
 *
 *																	A. the feature with what it requires: Theme, and through Theme Basis and Design; nothing else is listed or loaded
 *																	B. the list and an activation where the other features are not: the report names what the pages lack that the theme has not, and no block is
 *																	   named where nothing answers the hook
 *																	C. off without effect (E8): the pages of the website - the home page, the contact page and the page that is not found, in both languages, with
 *																	   the nonce of the script and the token of a form fixed - are the same bytes with the feature on and off, and the tree of the project is
 *																	   the same but for private/config.php
 *																	D. a project whose kernel has no Features panel (a second process on a copy of the kernel without _admin/Nino/Modules/Features): the panel opens and lists the themes,
 *																	   says that nobody may place, and refuses the actions on the net with 403 - the right of that panel is one nobody holds there, whatever the account's rights say
 *
 *	Usage: php features/ThemeCatalogue/tests/theme-catalogue-alone-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeCatalogue/tests/theme-catalogue-alone-smoke.php
 */

// The second process of D: the panel in a project whose kernel has no Features panel. It prints one line of JSON, what each action answered
if( ( $argv[1] ?? '' ) === '--without-features' ) {

	$root = (string) getenv( 'NINO_ROOT' );
	define( 'NINO_FEATURES_DIR', $root. '/features' );
	require $root. '/tests/harness.php';

	$appData = ninoSandbox( 'theme-catalogue-no-features-panel' );
	$sandbox = ninoSandboxDir( $appData );

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( $sandbox. $sub ) === true || mkdir( $sandbox. $sub, 0777, true );

	foreach( [ 'basis', 'design', 'theme', 'theme-catalogue' ] as $key )
		if( \Nino\Features::activate( $appData, $key ) !== true )
			throw new \RuntimeException( 'cannot switch on '. $key );

	$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );

	// The right of the Features panel is held by name: where that panel is not, it is no right to place anything
	ninoUser( $appData, 'maker@example.com', [ \Nino\Modules\ThemeCatalogue::PERM, '/_admin/features/manage' ] );
	$answers = [ 'panel' => class_exists( '\\Nino\\Modules\\Features\\Admin' ) ];

	foreach( [ 'list', 'offers', 'offer-picture', 'install', 'remove' ] as $action ) {

		try {
			[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'key' => 'x' ], 'theme-catalogue/'. $action );
			$answers[$action] = [ 'status' => $status, 'code' => $body['code'] ?? null, 'catalogue' => $body['catalogue'] ?? null, 'stock' => array_column( (array) ( $body['stock'] ?? [] ), 'key' ) ];
		}
		catch( \Throwable $e ) {
			$answers[$action] = [ 'thrown' => get_class( $e ). ': '. $e->getMessage() ];
		}
	}

	echo json_encode( $answers + [ 'warnings' => ninoWarnings() ] ), "\n";
	exit( 0 );
}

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

// The features directory of this run: the four features and no other, as they are here
$features = sys_get_temp_dir(). '/nino-theme-catalogue-alone-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => aloneRemove( $features ) );

foreach( [ 'Basis', 'Design', 'Theme', 'ThemeCatalogue' ] as $name ) {
	aloneCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );
	aloneRemove( $features. '/'. $name. '/tests' );
}

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';
require $root. '/_admin/install/Install.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeCatalogue;

/** The next request: the register is read anew and the modules start */
function aloneRestart( array &$appData ): void {

	$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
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

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, 'theme-catalogue/'. $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

echo "\nA. The feature with what it requires\n";

check( 'the features directory of the run holds Basis, Design, Theme and the catalogue and nothing else', array_values( array_diff( (array) scandir( $features ), [ '.', '..' ] ) ) === [ 'Basis', 'Design', 'Theme', 'ThemeCatalogue' ] );

$manifest = \Nino\Features::manifest( $features. '/ThemeCatalogue' );
check( 'the catalogue requires Theme and nothing more: no Builder, no lab', is_array( $manifest ) === true && $manifest['requires'] === [ 'theme' ] );

$appData = ninoSandbox( 'theme-catalogue-alone' );
$sandbox = ninoSandboxDir( $appData );

foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
	is_dir( $sandbox. $sub ) === true || mkdir( $sandbox. $sub, 0777, true );

foreach( [ 'basis', 'design', 'theme', 'theme-catalogue' ] as $key )
	if( \Nino\Features::activate( $appData, $key ) !== true )
		throw new \RuntimeException( 'cannot switch on '. $key );

aloneRestart( $appData );
check( 'the four features are the ones that are on, in the order of what they require', array_keys( array_filter( \Nino\Features::all( $appData ), static fn( array $feature ): bool => $feature['active'] === true ) ) === [ 'basis', 'design', 'theme', 'theme-catalogue' ] );

echo "\nB. The list and an activation\n";

ninoUser( $appData, 'maker@example.com', [ ThemeCatalogue::PERM ] );
[ $status, $list ] = aloneCall( $appData, 'list' );
check( 'the list has the delivered theme, which is the working one, on a website that is a theme website', $status === 200 && $list['website'] === true && count( $list['stock'] ) === 1 && $list['stock'][0]['key'] === 'nino' && $list['stock'][0]['working'] === true );

// A page of the project that names a block and a look nobody answers for: nothing is named in the report, and the activation is made
\Nino\Filesystem::putFileContent( $appData, '/templates/page-uses.tpl', "[template /templates/html-header]\n[section-wrap id=\"one\" block=\"hero-band\"]\n[/section-wrap]\n[template /templates/html-footer]\n" );

$own = $sandbox. '/private/data/theme/own/bare';
mkdir( $own, 0755, true );
file_put_contents( $own. '/theme.json', json_encode( [ 'key' => 'bare', 'version' => '1.0.0', 'name' => 'Bare', 'description' => 'x', 'license' => 'MIT' ], JSON_PRETTY_PRINT ). "\n" );
[ , $list ] = aloneCall( $appData, 'list' );
check( 'a theme of the project is listed after it', array_column( $list['stock'], 'key' ) === [ 'nino', 'bare' ] );
[ $status, $done ] = aloneCall( $appData, 'activate', [ 'kind' => 'own', 'key' => 'bare', 'stamp' => $list['stamp'] ] );
check( 'the activation is made, and where nothing answers the hook the report names no block and no look - the finder is the one of a feature that is not here', $status === 200 && $done['activated']['key'] === 'bare' && $done['unmet'] === [ 'blocks' => [], 'looks' => [] ] && $done['built'] === true );
check( 'it ended without a warning', ninoWarnings() === [] );

// A theme file is shown and kept, downloaded and deleted where no other feature is: the actions need Theme and the kernel and nothing beside them
$files = [ 'theme.json' => \Nino\Modules\Theme\Store::form( 'theme.json', json_encode( [ 'key' => 'filed', 'version' => '1.0.0', 'name' => [ 'de_DE' => 'Abgelegt', 'en_US' => 'Filed' ], 'description' => [ 'de_DE' => 'x', 'en_US' => 'x' ], 'license' => 'MIT' ], JSON_PRETTY_PRINT ). "\n" ) ];
$bytes = \Nino\Archive::write( 'filed', $files, \Nino\Packages::entries( \Nino\Packages::THEME ), \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS[\Nino\Packages::THEME]['bytes'], 0 );
$tmp = $sandbox. '/upload.tmp';
file_put_contents( $tmp, $bytes );
$_FILES['file'] = [ 'name' => 'filed.tar.gz', 'type' => 'application/gzip', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen( (string) $bytes ) ];
[ $status, $check ] = aloneCall( $appData, 'upload-check' );
unset( $_FILES['file'] );
check( 'a theme file is shown: its key, its name in the language of the session, a free key', $status === 200 && $check['theme']['key'] === 'filed' && $check['theme']['name'] === 'Abgelegt' && $check['theme']['taken'] === null );
[ $status, $kept ] = aloneCall( $appData, 'upload', [ 'id' => $check['id'] ] );
check( '...and kept in the own themes, with no stage left', $status === 200 && $kept['key'] === 'filed' && is_file( $sandbox. '/private/data/theme/own/filed/theme.json' ) === true && glob( $sandbox. '/private/data/theme/.upload-*' ) === [] );
[ $status, , $request ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'key' => 'filed' ], 'theme-catalogue/download' );
check( 'it is downloaded as the file of the theme', $status === 200 && ( $request['/nino/http/response']['body'] ?? '' ) === $bytes && ( $request['/nino/http/response']['header']['Content-Disposition'] ?? '' ) === 'attachment; filename="filed-1.0.0.tar.gz"' );
[ $status, $done ] = aloneCall( $appData, 'delete', [ 'key' => 'bare' ] );
check( 'the working theme is not deleted', $status === 409 && $done['code'] === 'theme_working' && is_dir( $own ) === true );
[ $status, ] = aloneCall( $appData, 'delete', [ 'key' => 'filed' ] );
check( 'the theme that was kept is deleted', $status === 200 && file_exists( $sandbox. '/private/data/theme/own/filed' ) === false && ninoWarnings() === [] );

echo "\nC. Off without effect\n";

// The website as it was: the working theme the unit placed
$app = ninoSandbox( 'theme-catalogue-alone-e8' );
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

foreach( [ 'basis', 'design', 'theme', 'theme-catalogue' ] as $key )
	if( \Nino\Features::activate( $app, $key ) !== true )
		throw new \RuntimeException( 'cannot switch on '. $key );

aloneRestart( $app );
ninoUser( $app, 'maker@example.com', [ ThemeCatalogue::PERM, Theme::PERM ] );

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

check( 'the feature is switched off', \Nino\Features::deactivate( $app, 'theme-catalogue' ) === true );
aloneRestart( $app );

$same = [];
$bytes = [];

foreach( $cases as $label => $case ) {
	$seen = aloneVisit( $dir, explode( ' ', $label )[0], explode( ' ', $label )[1] );
	$same[$label] = $seen === $case;
	$bytes[$label] = strlen( $seen[1] ). ' / '. strlen( $case[1] );
}

check( 'every page of the website is byte for byte the same with the feature off: '. implode( ', ', array_keys( $same ) ), array_filter( $same ) === $same && count( $same ) === 6 );
check( 'and the tree of the project is the same but for private/config.php: nothing was written, nothing was removed', aloneTree( $dir ) === $before );
check( 'the panel is gone with the feature: its actions are not in the registry', isset( \Nino\Admin\Admin::panels( $app )['theme-catalogue'] ) === false );
check( 'it ended without a warning', ninoWarnings() === [] );

echo "\nD. A kernel without the Features panel\n";

// A copy of the kernel with what the harness needs of it, without the panel of the features, and the four features beside it
$kernel = sys_get_temp_dir(). '/nino-theme-catalogue-no-features-panel-'. bin2hex( random_bytes( 6 ) );
mkdir( $kernel. '/tests', 0755, true );
register_shutdown_function( static fn() => aloneRemove( $kernel ) );

foreach( [ '_nino', '_admin' ] as $folder )
	aloneCopy( $root. '/'. $folder, $kernel. '/'. $folder );

copy( $root. '/tests/harness.php', $kernel. '/tests/harness.php' );
aloneRemove( $kernel. '/_admin/Nino/Modules/Features' );
aloneCopy( $features, $kernel. '/features' );

// The process gets the environment of this one but for TMPDIR, and the root of the copy
$env = array_diff_key( (array) getenv(), [ 'TMPDIR' => true, 'NINO_ROOT' => true ] ) + [ 'NINO_ROOT' => $kernel ];
$child = proc_open( [ PHP_BINARY, __FILE__, '--without-features' ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, null, $env );
$said = is_resource( $child ) === true ? (string) stream_get_contents( $pipes[1] ) : '';
$failed = is_resource( $child ) === true ? (string) stream_get_contents( $pipes[2] ) : '';

if( is_resource( $child ) === true )
	proc_close( $child );

$answers = (array) json_decode( trim( $said ), true );
check( 'the copy of the kernel has no Features panel, and the process that ran there said what each action answered', is_dir( $kernel. '/_admin/Nino/Modules/Features' ) === false && ( $answers['panel'] ?? null ) === false && $failed === '' );
check( 'the panel opens: the list answers 200 with the delivered theme, and says that nobody may place', ( $answers['list']['status'] ?? 0 ) === 200 && ( $answers['list']['stock'] ?? [] ) === [ 'nino' ] && ( $answers['list']['catalogue'] ?? null ) === false );
check( 'the actions on the net are refused with 403 and the code not_allowed, an install and a removal included', array_map( static fn( string $action ): array => [ $answers[$action]['status'] ?? 0, $answers[$action]['code'] ?? '' ], [ 'offers', 'offer-picture', 'install', 'remove' ] ) === array_fill( 0, 4, [ 403, 'not_allowed' ] ) );
check( 'and nothing in the process was thrown or warned', array_filter( $answers, static fn( mixed $answer ): bool => is_array( $answer ) === true && isset( $answer['thrown'] ) === true ) === [] && ( $answers['warnings'] ?? null ) === [] );

ninoDone( $appData );

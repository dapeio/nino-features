<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-pages-smoke.php	Test of the start pages of the feature Theme with real requests: a project is set up by the steps of the setup wizard - Setup::apiApply,
 *													the account, the application's features one after the other through the Applications step (\Nino\Applications::place(), against an
 *													index of this run's own, signed and served by the stub of the client, made of the folders of Basis, Design and this feature), and
 *													Finish::apiComplete - and the pages are drawn by requests.
 *
 *														A. an application that provides the start page (Basis, Design and Theme): the pages of the unit are the project's, the wizard writes
 *														   no page of its own beside them, and the pages are drawn byte for byte as the Basis fixtures (fixtures/basis/starter/drawn/) hold
 *														   them - the only differences those of the way the project was set up, named in the test: the version of the bundles, and the list of
 *														   languages in the footer where the project has one language
 *														B. one language, German and English in one project each, and the words of a language the project does not have are not written
 *														C. switched on later, in a project that has the starter pages of the kernel: nothing is replaced, nothing is added twice, no menu
 *														   is rebuilt, the pages draw as they did - and where the project lacks a page, that page and no other is added
 *														D. switched off and removed: templates, words, routes and menus stay, and the pages draw as they did
 *														E. the conversion of a project the wizard made: a site nobody touched, words of the project in two languages, a project without a contact page,
 *														   pages and templates of others - Builder, Members, names that only begin like the three -, blocks of the project, the backup (refused,
 *														   busy, tried once more, made before the maintenance mode), a second conversion, the rights, a stop in the middle and the run that ends it
 *
 *	Usage: php features/Theme/tests/theme-pages-smoke.php
 *	       NINO_ROOT=../nino php features/Theme/tests/theme-pages-smoke.php
 */

// The helper process of the test of the backup that is busy: it holds a lock of the project until it is told to let go
if( ( $argv[1] ?? '' ) === '--hold' ) {

	[ , , $lock, $ready, $release ] = $argv;
	$handle = fopen( $lock, 'c' );
	flock( $handle, LOCK_EX );
	touch( $ready );

	while( is_file( $release ) === false )
		usleep( 1000 );

	exit( 0 );
}

$root		= realpath( getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 ) ) ?: ( getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 ) );
$here		= dirname( __DIR__ );
$source	= dirname( $here );

if( is_file( $root. '/tests/harness.php' ) === false ) {
	fwrite( STDERR, 'No Nino checkout with tests/harness.php at '. $root. ' - set NINO_ROOT to one'. "\n" );
	exit( 2 );
}

if( is_file( $source. '/Basis/feature.php' ) === false || is_file( $source. '/Basis/tests/fixtures/basis/starter/drawn/home.de_DE.html' ) === false ) {
	fwrite( STDERR, 'No features/Basis with its tests beside this feature: the pages are made of its components and compared with its fixtures'. "\n" );
	exit( 2 );
}

// The features directory of this run: what the wizard places lands here and nowhere in the repository
$work = sys_get_temp_dir(). '/nino-theme-pages-smoke-'. bin2hex( random_bytes( 6 ) );
mkdir( $work. '/project-features', 0700, true );
define( 'NINO_FEATURES_DIR', $work. '/project-features' );

require $root. '/tests/harness.php';
require $root. '/_admin/install/Install.php';

register_shutdown_function( static fn() => \Nino\Filesystem::removeDir( $work ) );

$fixtures = $source. '/Basis/tests/fixtures/basis/starter';
$unitDir	= $here. '/install';

// --- The index: Basis and this feature as the folders are, signed with a key of this run's own ----------------------

$keypair = openssl_pkey_new( [ 'private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1' ] );
openssl_pkey_export( $keypair, $privateKey );
$publicKey = openssl_pkey_get_details( $keypair )['key'];

/**
 *	A folder as a tar.gz: the one directory, the files in the order of their names, the tests of a feature and the marks of a run of check.sh left out
 *
 *	@param		string		$base					The folder
 *
 *	@return 	string
 */
function wsArchive( string $base ): string {

	$folder = basename( $base );
	$entries = [ $folder. '/' => null ];

	$walk = static function( string $dir, string $prefix ) use ( &$walk, &$entries, $base ): void {

		$names = array_diff( scandir( $dir ) ?: [], [ '.', '..' ] );
		sort( $names, SORT_STRING );

		foreach( $names as $name ) {

			if( ( $dir === $base && $name === 'tests' ) || $name === '.check-sh-mark' )
				continue;

			if( is_dir( $dir. '/'. $name ) === true ) {
				$entries[$prefix. $name. '/'] = null;
				$walk( $dir. '/'. $name, $prefix. $name. '/' );
			}
			else
				$entries[$prefix. $name] = (string) file_get_contents( $dir. '/'. $name );
		}
	};

	$walk( $base, $folder. '/' );
	$out = '';

	foreach( $entries as $name => $content ) {

		$header  = str_pad( $name, 100, "\0" ). "0000644\0". "0000000\0". "0000000\0";
		$header .= str_pad( decoct( $content === null ? 0 : strlen( $content ) ), 11, '0', STR_PAD_LEFT ). "\0". str_pad( decoct( 1700000000 ), 11, '0', STR_PAD_LEFT ). "\0";
		$header .= '        '. ( $content === null ? '5' : '0' ). str_pad( '', 100, "\0" ). "ustar\0". '00';
		$header  = str_pad( $header, 512, "\0" );
		$sum = 0;

		for( $i = 0; $i < 512; $i++ )
			$sum += ord( $header[$i] );

		$header = substr( $header, 0, 148 ). str_pad( decoct( $sum ), 6, '0', STR_PAD_LEFT ). "\0 ". substr( $header, 156 );
		$out .= $header. ( $content === null ? '' : str_pad( $content, (int) ( ceil( strlen( $content ) / 512 ) * 512 ), "\0" ) );
	}

	return gzencode( $out. str_repeat( "\0", 1024 ), 6 );
}

$remote = [];
$entries = [];

foreach( [ 'Basis', 'Design', basename( $here ) ] as $folder ) {

	$manifest = (array) ( static fn( string $path ): mixed => include $path )( $source. '/'. $folder. '/feature.php' );
	$bytes = wsArchive( $source. '/'. $folder );
	$url = 'https://catalogue.test/features/'. $manifest['key']. '-'. $manifest['version']. '.tar.gz';
	$remote[$url] = $bytes;
	$entries[] = [ 'key' => $manifest['key'], 'name' => $manifest['name'], 'description' => $manifest['description'], 'category' => $manifest['category'], 'version' => $manifest['version'],
		'nino' => $manifest['nino'], 'php' => [ 'ext' => [] ], 'requires' => $manifest['requires'] ?? [], 'directory' => $folder, 'archive' => $url, 'sha256' => hash( 'sha256', $bytes ), 'size' => strlen( $bytes ), 'released' => '2026-11-13' ];
}

// The application of the run: what the application Website says of the start page and of these two features
$application = [ 'key' => 'start', 'name' => [ 'en_US' => 'Start', 'de_DE' => 'Start' ], 'description' => [ 'en_US' => 'A start', 'de_DE' => 'Ein Start' ], 'features' => [ 'basis', 'design', 'theme' ], 'next' => null, 'start' => 'own' ];
$json = ninoCatalogue( $entries, [ $application ] );
openssl_sign( $json, $signature, $privateKey, OPENSSL_ALGO_SHA256 );
$remote[\Nino\Catalogue::DEFAULT_URL] = $json;
$remote[\Nino\Catalogue::DEFAULT_URL. '.sig'] = base64_encode( $signature );

// --- A project, the wizard's steps, the pages drawn ----------------------------------------------------------------

/**
 *	A project the way the wizard has it after its second step: the features directory empty, the languages the project has, the setup applied
 *
 *	@param		array 		$locales			The languages of the project, the first one native
 *
 *	@return 	array										$appData
 */
$project = static function( array $locales ) use ( &$remote, $publicKey ): array {

	foreach( glob( NINO_FEATURES_DIR. '/*', GLOB_ONLYDIR ) ?: [] as $featureDir )
		\Nino\Filesystem::removeDir( $featureDir );

	$app = ninoSandbox( 'theme-pages' );
	$dir = ninoSandboxDir( $app );
	$app['/nino/dir']								= '';
	$app['/nino/locales/available']	= $locales;
	$app['/nino/html/navs']					= \Nino\AppData::DEFAULTS['/nino/html/navs'];
	$app['/nino/modules']						= [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf' ];

	foreach( [ '/private/templates', '/public/images', '/private/text', '/private/assets' ] as $sub )
		mkdir( $dir. $sub, 0777, true );

	\Nino\Filesystem::putFileContent( $app, '/config.php', [ '/nino/locales/native' => $locales[0], '/nino/locales/available' => $locales ] );
	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

	[ $status ] = ninoCall( $app, [ \Nino\Install\Setup::class, 'apiApply' ], [ 'locales' => $locales, 'native' => $locales[0], 'modules' => [] ] );

	if( $status !== 200 )
		throw new \RuntimeException( 'Setup::apiApply: '. $status );

	[ $status ] = ninoCall( $app, [ \Nino\Install\Accounts::class, 'apiCreate' ], [ 'mail' => 'owner@example.com', 'pw' => 'a long enough password' ] );

	if( $status !== 200 )
		throw new \RuntimeException( 'Accounts::apiCreate: '. $status );

	$app[ \Nino\Install\Applications::KEY_OVERRIDE ] = $publicKey;
	$app['./nino/fetch/stub'] = static function( string $url, array $options ) use ( &$remote ): array {
		return isset( $remote[$url] ) === false ? [ 'ok' => false, 'status' => 404, 'error' => 'http 404' ] : [ 'ok' => true, 'status' => 200, 'body' => $remote[$url] ];
	};

	return $app;
};

/**
 *	The two last steps of the wizard: the application's features one after the other, then the end. A request of its own each - the list of the features is read again
 *
 *	@param		array 		&$app
 *	@param		array 		$keys					The applications chosen; none for the way without one
 *
 *	@return 	array										[ status of the end, its answer, the answers of the features ]
 */
function wsWizard( array &$app, array $keys ): array {

	$call = static function( string $action, array $data ) use ( &$app ): array {
		return ninoCall( $app, [ \Nino\Install\Install::class, 'handlePost' ], $data, $action );
	};

	$placed = [];

	if( $keys !== [] ) {

		$call( 'applications/list', [] );
		[ , $plan ] = $call( 'applications/plan', [ 'applications' => $keys ] );

		foreach( (array) ( $plan['features'] ?? [] ) as $feature ) {
			[ $status, $body ] = $call( 'applications/apply', [ 'applications' => $keys, 'feature' => $feature['key'] ] );
			$placed[$feature['key']] = [ $status, $body ];
		}

		unset( $app['./nino/features/all'] );
	}

	[ $status, $body ] = ninoCall( $app, [ \Nino\Install\Finish::class, 'apiComplete' ], [ 'password' => 'a brand new dev password', 'applications' => $keys ] );

	return [ $status, (array) $body, $placed ];
}

/**
 *	What the test of Basis writes into its site besides the starter pages, so that the pages are drawn with the same company, the same page 'blank' at
 *	/new-webpage and the same menu positions: the data of the step "personal data" and one route
 *
 *	@param		array 		&$app
 *	@param		array 		$locales
 *
 *	@return 	void
 */
function wsTestData( array &$app, array $locales ): void {

	global $fixtures;

	$routes = \Nino\AppData::stored( $app, '/nino/http/routes', [] );
	$routes['GET://new-webpage'] = [ 'uri' => '/blank', 'body' => '[template /templates/page-blank]', 'navs' => [ 'main' => 4, 'footer' => 4 ] ];
	$app['/nino/http/routes'] = $routes;
	\Nino\AppData::writeContentData( $app, [ '/nino/http/routes' ] );
	\Nino\Features::mergeText( $app, '/text/global.php', [ '[[/_nino/webpage/blank/uri]]' => '/new-webpage' ] );

	$manifest = (array) include $fixtures. '/pages/blank/manifest.php';

	foreach( $locales as $locale ) {

		$meta = [];

		foreach( [ 'name', 'title', 'description' ] as $field )
			$meta['[[/_nino/webpage/blank/'. $field. ']]'] = \Nino\Text::sanitizeValue( \Nino\Features::localized( $manifest['suggest'][$field] ?? '', $locale ), 'plain' );

		\Nino\Features::mergeText( $app, '/text/'. $locale. '.php', $meta );
	}

	$company = [
		'[[/project/company/general/name]]'					=> 'Muster & Söhne GmbH',
		'[[/project/company/general/description]]'	=> 'Probe-Beschreibung für N107.',
		'[[/project/company/contact/email]]'				=> 'kontakt@example.com',
		'[[/project/company/contact/phone]]'				=> '+49 30 000000',
		'[[/project/company/contact/address]]'			=> "Musterstraße 1\n10115 Berlin",
		'[[/project/company/contact/country]]'			=> 'DE',
		'[[/project/website/general/url]]'					=> 'example.com',
		'[[/project/website/general/author]]'				=> 'N107',
	];

	foreach( $company as $key => $value )
		$company[$key] = \Nino\Text::sanitizeValue( $value, 'plain' );

	\Nino\Features::mergeText( $app, '/text/global.php', $company, true );
}

/**
 *	The project booted the way a request boots it: the site, its features and their components, the token of the form and the nonce of the script block
 *	fixed at their source and the year of the footer the clock's of the test
 *
 *	@param		string		$sandbox
 *	@param		string		$locale
 *
 *	@return 	array										$appData
 */
function wsBoot( string $sandbox, string $locale ): array {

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
 *	A visitor's request of the project
 *
 *	@param		string		$sandbox
 *	@param		string		$locale
 *	@param		string		$uri
 *
 *	@return 	array										[ status, body ]
 */
function wsVisit( string $sandbox, string $locale, string $uri ): array {

	$appData = wsBoot( $sandbox, $locale );
	$request = \Nino\request( $appData, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'example.com', 'HTTPS' => 'on' ] );

	return [ (int) ( $request['/nino/http/response']['statusCode'] ?? 0 ), (string) ( $request['/nino/http/response']['body'] ?? '' ) ];
}

/**
 *	The words a page of the project draws in a language that the suite did not write itself: every fill of the language and of no language after a request of the
 *	start page, but for the data of the company - the words of no language, as wsTestData() writes them - and the page 'blank' (wsTestData()), the keys of the
 *	blacklist of the texts (no words an editor translates: the language of the page, the addresses), the addresses and the fills the kernel sets while it draws (/nino/: the language
 *	tag, the folder of the public files, the address of the request). The Basis fixtures were drawn with the words as they were
 *	delivered then, so a page is compared with them with these words taken out (wsSame())
 *
 *	@param		string		$sandbox
 *	@param		string		$locale
 *
 *	@return 	array										The words, each with the forms a page writes it in: as it is, escaped for HTML and escaped in a JSON string, with and without
 *																	the escapes of the characters that are no ASCII
 */
function wsDelivered( string $sandbox, string $locale ): array {

	$appData = wsBoot( $sandbox, $locale );
	\Nino\request( $appData, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'example.com', 'HTTPS' => 'on' ] );

	$forms = [];
	$global = (array) \Nino\Filesystem::getFileContent( $appData, '/text/global.php', [] );
	$blacklist = \Nino\Text::blacklist( $appData );

	foreach( \Nino\Html::getFills( $appData, $locale ) + \Nino\Html::getFills( $appData, '*' ) as $key => $value ) {

		if( is_string( $value ) === false || preg_match( '/\p{L}/u', $value ) !== 1 || ( $global[$key] ?? null ) === $value || isset( $blacklist[trim( (string) $key, '[]' )] ) === true || str_starts_with( (string) $key, '[[/nino/' ) === true || str_starts_with( (string) $key, '[[/_nino/webpage/blank/' ) === true || str_ends_with( (string) $key, '/uri]]' ) === true )
			continue;

		foreach( [ $value, htmlspecialchars( $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ), substr( (string) json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), 1, -1 ), substr( (string) json_encode( $value ), 1, -1 ) ] as $form )
			if( $form !== '' )
				$forms[$form] = "\x00";
	}

	return $forms;
}

/**
 *	Whether a part of a page of the project is the part of a fixture: byte for byte, but for the delivered words (wsDelivered()) - each place the project draws one
 *	of them holds some text in the fixture, with no markup in it, and every other byte is the same
 *
 *	@param		string		$body					The part of the page the project drew
 *	@param		string		$fixture				The part of the fixture
 *	@param		array 		$words					wsDelivered() of the language of the page
 *
 *	@return 	bool
 */
function wsSame( string $body, string $fixture, array $words ): bool {

	if( $body === $fixture )
		return true;

	$pattern = '~^'. implode( '[^<>"]+?', array_map( static fn( string $piece ): string => preg_quote( $piece, '~' ), explode( "\x00", strtr( $body, $words ) ) ) ). '$~su';

	return preg_match( $pattern, $fixture ) === 1;
}

/**
 *	The pages the fixtures hold, as the project draws them: file name => body
 *
 *	@param		string		$sandbox
 *	@param		array 		$locales
 *
 *	@return 	array
 */
function wsPages( string $sandbox, array $locales ): array {

	$pages = [];

	foreach( [ 'home' => '/', 'contact' => '/contact', '404' => '/404', 'blank' => '/new-webpage' ] as $page => $uri )
		foreach( $locales as $locale )
			$pages[$page. '.'. $locale. '.html'] = wsVisit( $sandbox, $locale, $uri )[1];

	return $pages;
}

/**
 *	A page without the stamps that name the files of a bundle - the version of the style sheet and of the script, which is made of their paths, sizes and times, and the
 *	stamp of the favicons, the time of their files: how the project was set up is not what the page says
 *
 *	@param		string		$body
 *
 *	@return 	string
 */
function wsStamps( string $body ): string {
	return (string) preg_replace( '/\?v=[0-9a-f]+/', '?v=STAMP', $body );
}

/**
 *	The header of a page, from its opening tag to its closing tag
 *
 *	@param		string		$page
 *
 *	@return 	string
 */
function wsHeaderOf( string $page ): string {
	return preg_match( '#<header\b.*?</header>#s', $page, $found ) === 1 ? $found[0] : '';
}

/**
 *	A page with its header taken out, so that the rest of it is compared byte for byte
 *
 *	@param		string		$page
 *
 *	@return 	string
 */
function wsWithoutHeader( string $page ): string {
	return (string) preg_replace( '#<header\b.*?</header>#s', '<header/>', $page, 1 );
}

/**
 *	The parts of the footer of a page that the footer of the theme Nino has in common with the footer of the Basis fixtures: the menu, and the line of the legal pages. The fixtures draw the
 *	footer as a row of columns (section-row), which is no place for a menu in a block - a block of a footer has its columns in footer-col -, so the two footers are compared by what they say
 *
 *	@param		string		$page
 *
 *	@return 	string
 */
function wsFooterParts( string $page ): string {

	preg_match( '#<nav class="footer-nav".*?</nav>#s', $page, $nav );
	preg_match( '#<div class="footer-legal">.*?</footer>#s', $page, $legal );

	return ( $nav[0] ?? '' ). ( $legal[0] ?? '' );
}

/**
 *	A page with its header and its footer taken out, so that the rest of it is compared byte for byte
 *
 *	@param		string		$page
 *
 *	@return 	string
 */
function wsWithoutFrames( string $page ): string {
	return (string) preg_replace( '#<footer\b.*?</footer>#s', '<footer/>', wsWithoutHeader( $page ), 1 );
}

/**
 *	The header the delivered pages hold, made of the header of a fixture page: the Basis fixtures draw the header as a row of three columns, the
 *	delivered header holds the logo, the menu and header-actions with the button straight in header-wrap, with the same logo, menu and button
 *
 *	@param		string		$fixture		A page of the Basis fixtures
 *
 *	@return 	string
 */
function wsDirectHeader( string $fixture ): string {
	$header = wsHeaderOf( $fixture );

	if( preg_match( '#^(<header\b[^>]*>).*?(<a class="header-logo".*?</a>).*?(<nav class="header-nav".*?</nav>).*?(<a class="button.*?</a>)#s', $header, $found ) !== 1 )
		return '';

	return $found[1]. '<div class="header-wrap-inner">'. $found[2]. $found[3]. "<div class=\"header-actions\">\n\t\t". $found[4]. "\n\t</div>\n\t\n\t\n\t\n</div></header>";
}

/**
 *	The routes of a project as config.php keeps them
 *
 *	@param		array 		&$app
 *
 *	@return 	array
 */
function wsRoutes( array &$app ): array {
	return (array) ( \Nino\Filesystem::getFileContent( $app, '/config.php', [] )['/nino/http/routes'] ?? [] );
}

/**
 *	The routes that are pages: a GET route that renders a templates/page-*.tpl, the legal pages and the page of the test (wsTestData) not among them
 *
 *	@param		array 		$routes
 *
 *	@return 	array										The keys
 */
function wsPageRoutes( array $routes ): array {

	return array_keys( array_filter( $routes, static fn( mixed $route, string $key ): bool => str_starts_with( $key, 'GET://' ) === true && is_array( $route ) === true
		&& preg_match( '~^\[template /templates/page-~', (string) ( $route['body'] ?? '' ) ) === 1 && str_contains( (string) $route['body'], 'page-legal-' ) === false && $key !== 'GET://new-webpage', ARRAY_FILTER_USE_BOTH ) );
}

/**
 *	The bytes of every file of a directory: relative path => md5
 *
 *	@param		string		$base
 *
 *	@return 	array
 */
function wsTree( string $base ): array {

	$tree = [];

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {

		$path = substr( $file->getPathname(), strlen( $base ) );

		// What a request leaves behind - the kept trees of the templates, the bundles - is no file of the project
		if( $file->isFile() === true && str_starts_with( $path, '/private/data/' ) === false && str_starts_with( $path, '/public/.cache/' ) === false )
			$tree[$path] = md5_file( $file->getPathname() );
	}

	ksort( $tree );

	return $tree;
}

/**
 *	The files of a folder, relative path => md5, none where there is no folder
 *
 *	@param		string		$base
 *
 *	@return 	array
 */
function wsFolder( string $base ): array {

	$tree = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true )
			$tree[substr( $file->getPathname(), strlen( $base ) )] = md5_file( $file->getPathname() );

	ksort( $tree );

	return $tree;
}

$locales = [ 'de_DE', 'en_US' ];
$unitTheme = wsFolder( $unitDir. '/data/theme/start' );

// --- A. The application provides the start page ------------------------------------------------------------------

echo "The application provides the start page, in two languages\n";

$app = $project( $locales );
$dir = ninoSandboxDir( $app );
[ $status, , $placed ] = wsWizard( $app, [ 'start' ] );

check( 'Basis, Design and Theme are placed and switched on, one after the other, and the end of the wizard answers 200', $status === 200 && array_keys( $placed ) === [ 'basis', 'design', 'theme' ]
	&& array_filter( $placed, static fn( array $result ): bool => $result[0] !== 200 || ( $result[1]['placed'] ?? false ) !== true || ( $result[1]['activated'] ?? false ) !== true ) === [] );

$routes = wsRoutes( $app );
$unit = (array) include $unitDir. '/manifest.php';
$projectTemplates = array_map( static fn( string $name ): string => (string) file_get_contents( $dir. '/private/templates/'. $name ), $unit['templates'] );

check( 'the pages are the unit\'s: its three routes and no other page route, its three templates byte for byte - the wizard wrote no page of its own beside them, and neither the wizard nor the unit wrote a header or a footer: the theme builds them',
	wsPageRoutes( $routes ) === [ 'GET://', 'GET://contact', 'GET://404' ] && array_map( static fn( string $key ): array => array_diff_key( $routes[$key], [ 'navs' => 1 ] ), [ 'GET://', 'GET://contact', 'GET://404' ] ) === array_map( static fn( string $key ): array => array_diff_key( $unit['routes'][$key], [ 'navs' => 1 ] ), [ 'GET://', 'GET://contact', 'GET://404' ] )
	&& $projectTemplates === array_map( static fn( string $name ): string => (string) file_get_contents( $unitDir. '/templates/'. $name ), $unit['templates'] )
	&& is_file( $dir. '/private/templates/frame-header.tpl' ) === false && is_file( $dir. '/private/templates/frame-footer.tpl' ) === false );

check( 'the end of the wizard leaves the theme Nino as a delivery, the folder of the unit byte for byte, and no working theme', $unitTheme !== [] && wsFolder( $dir. '/private/data/theme/start' ) === $unitTheme && file_exists( $dir. '/private/data/theme/current' ) === false );
wsVisit( $dir, 'en', '/' );
check( 'the first request of a visitor makes it the working theme of the project: the folder of the unit, every file byte for byte, not a file of it missing, the delivery is gone and the request built the stylesheet of the theme', wsFolder( $dir. '/private/data/theme/current' ) === $unitTheme && file_exists( $dir. '/private/data/theme/start' ) === false && is_file( $dir. '/private/assets/theme.css' ) === true );

// The header and the footer are built by the build of that request, from the blocks of the theme, in the languages of the project
$blockOf = static fn( string $name ): string => (string) file_get_contents( $unitDir. '/data/theme/start/blocks/'. $name. '/block.tpl' );
$headerWords = [];

foreach( $locales as $locale )
	$headerWords[$locale] = (string) ( json_decode( (string) file_get_contents( $unitDir. '/data/theme/start/blocks/start-header/text/'. $locale. '.json' ), true )['button'] ?? '' );

$frameMap = (array) include $dir. '/private/data/theme/live/frames.php';
check( 'the same request built the header and the footer from the blocks of the theme: frame-header.tpl and frame-footer.tpl are block.tpl of start-header and start-footer byte for byte, the button of the header and its link are words of both languages under the keys the template reads, and the map names the build\'s files',
	(string) file_get_contents( $dir. '/private/templates/frame-header.tpl' ) === $blockOf( 'start-header' ) && (string) file_get_contents( $dir. '/private/templates/frame-footer.tpl' ) === $blockOf( 'start-footer' )
	&& trim( $headerWords['de_DE'] ) !== '' && trim( $headerWords['en_US'] ) !== '' && $headerWords['de_DE'] !== $headerWords['en_US']
	&& array_filter( $headerWords, function( string $word, string $locale ) use ( &$app ): bool { return ( \Nino\Filesystem::getFileContent( $app, '/text/'. $locale. '.php', [] )['[[/template/frame-header/header/button]]'] ?? '' ) !== $word
		|| ( \Nino\Filesystem::getFileContent( $app, '/text/'. $locale. '.php', [] )['[[/template/frame-header/header/link]]'] ?? '' ) !== 'page:/contact'; }, ARRAY_FILTER_USE_BOTH ) === []
	&& $frameMap['files'] === [ 'frame-footer-start-footer.tpl', 'frame-footer.tpl', 'frame-header-start-header.tpl', 'frame-header.tpl' ] && $frameMap['header']['standard'] === [ 'block' => 'start-header', 'variant' => '', 'own' => true ] );

check( 'the unit ran before the end of the wizard and in the languages the project has: the 404 page it brings is the one that answers, and the words of its pages are in both languages\' files',
	( $routes['GET://404']['statusCode'] ?? 0 ) === 404 && isset( \Nino\Filesystem::getFileContent( $app, '/text/de_DE.php', [] )['[[/_nino/webpage/home/name]]'], \Nino\Filesystem::getFileContent( $app, '/text/en_US.php', [] )['[[/_nino/webpage/home/name]]'] ) === true );

check( 'the menus are the routes\': Start and Contact in the main menu and the footer menu, in this order, the 404 page in none - and the menus the project has are what they were',
	array_map( static fn( string $key ): array => $routes[$key]['navs'] ?? [], [ 'GET://', 'GET://contact', 'GET://404' ] ) === [ [ 'main' => 1, 'footer' => 1 ], [ 'main' => 2, 'footer' => 2 ], [] ]
	&& ( \Nino\Filesystem::getFileContent( $app, '/config.php', [] )['/nino/html/navs'] ?? [] ) === [ 'main', 'footer', 'legal' ] );

check( 'the picture place of the title area is there with its placeholder - the drawing of the fixtures - as the start page asks for it',
	( \Nino\Filesystem::getFileContent( $app, '/config.php', [] )['/nino/html/images']['/template/page-home/hero/background']['filename'] ?? '' ) === 'template/page-home/hero/background.svg'
	&& md5_file( $dir. '/public/images/template/page-home/hero/background.svg' ) === md5_file( $fixtures. '/pages/home/images/template/page-home/hero/background.svg' ) );
check( 'the addresses the templates link to by name are fills of the project in every language and are no words an editor translates: on the blacklist of the texts',
	( \Nino\Filesystem::getFileContent( $app, '/text/global.php', [] )['[[/_nino/webpage/contact/uri]]'] ?? '' ) === '/contact' && ( \Nino\Filesystem::getFileContent( $app, '/text/global.php', [] )['[[/_nino/webpage/home/uri]]'] ?? '' ) === '/'
	&& array_diff( [ '/_nino/webpage/home/uri', '/_nino/webpage/contact/uri', '/_nino/webpage/404/uri' ], (array) \Nino\Filesystem::getFileContent( $app, '/text/blacklist.php', [] ) ) === [] );

wsTestData( $app, $locales );
$drawn = wsPages( $dir, $locales );
$delivered = array_combine( $locales, array_map( static fn( string $locale ): array => wsDelivered( $dir, $locale ), $locales ) );
$ignored = ninoWarnings();

// The pages of the fixtures are the pages of the project, byte for byte - no stamp of a bundle is compared, and no delivered word (wsSame()), and nothing else is left out
$differing = [];

// but for the header, which the project draws in direct form (logo, menu and header-actions straight in header-wrap) where the fixtures draw a row of columns
foreach( $drawn as $name => $body ) {

	$fixture = (string) file_get_contents( $fixtures. '/drawn/'. $name );
	$words = $delivered[explode( '.', $name )[1]];

	if( wsSame( wsWithoutFrames( wsStamps( $body ) ), wsWithoutFrames( wsStamps( $fixture ) ), $words ) === false || wsSame( wsStamps( wsHeaderOf( $body ) ), wsStamps( wsDirectHeader( $fixture ) ), $words ) === false || wsDirectHeader( $fixture ) === ''
		|| wsSame( wsFooterParts( wsStamps( $body ) ), wsFooterParts( wsStamps( $fixture ) ), $words ) === false || wsFooterParts( $body ) === '' )
		$differing[] = $name;
}

check( 'the starter pages in both languages are drawn byte for byte as the fixtures hold them, but for the stamps of the bundles, the delivered words, the header in direct form and the footer, whose menu and legal line are the fixtures\''. ( $differing === [] ? '' : ' - '. implode( ', ', $differing ) ), $differing === [] && count( $drawn ) === 8 );

[ $statusHome, $home ] = wsVisit( $dir, 'de_DE', '/' );
[ $statusNone, $none ] = wsVisit( $dir, 'de_DE', '/gibt-es-nicht' );
check( 'one header, one footer, one h1 and the menus of the routes on the start page; a page that is not there is the page of the unit with the status 404',
	$statusHome === 200 && substr_count( $home, '<header' ) === 1 && substr_count( $home, '<footer' ) === 1 && substr_count( $home, '<h1' ) === 1 && substr_count( $home, 'class="header-nav-list"' ) === 1 && substr_count( $home, 'class="footer-nav"' ) === 1
	&& substr_count( $home, 'aria-current="page"' ) === 2 && $statusNone === 404 && trim( (string) ( ( include $unitDir. '/text/de_DE.php' )['[[/template/page-404/hero/title]]'] ?? '' ) ) !== '' && str_contains( $none, htmlspecialchars( (string) ( include $unitDir. '/text/de_DE.php' )['[[/template/page-404/hero/title]]'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ) ) === true && substr_count( $none, '<header' ) === 1 );

$booted = wsBoot( $dir, 'de_DE' );
$findings = array_filter( \Nino\Modules\Legal::check( $booted ), static fn( array $finding ): bool => $finding['kind'] === 'nav' );
check( 'the imprint and the privacy policy are reached from the footer: the legal check has no finding of a page nobody links to', $findings === [] && wsVisit( $dir, 'de_DE', '/impressum' )[0] === 200 && wsVisit( $dir, 'en_US', '/privacy' )[0] === 200 );

// An entry in one menu only: the header draws the main menu and the footer the footer menu, and neither draws the other
$menus = $project( [ 'de_DE' ] );
$menuDir = ninoSandboxDir( $menus );
wsWizard( $menus, [ 'start' ] );
$menuRoutes = wsRoutes( $menus );
$menuRoutes['GET://nur-haupt'] = [ 'uri' => '/nur-haupt', 'body' => '[template /templates/page-blank]', 'navs' => [ 'main' => 7 ] ];
$menuRoutes['GET://nur-fuss'] = [ 'uri' => '/nur-fuss', 'body' => '[template /templates/page-blank]', 'navs' => [ 'footer' => 7 ] ];
$menus['/nino/http/routes'] = $menuRoutes;
\Nino\AppData::writeContentData( $menus, [ '/nino/http/routes' ] );
\Nino\Features::mergeText( $menus, '/text/de_DE.php', [ '[[/_nino/webpage/nur-haupt/name]]' => 'Nur Hauptmenue', '[[/_nino/webpage/nur-fuss/name]]' => 'Nur Fussmenue' ] );
$menuPage = wsVisit( $menuDir, 'de_DE', '/' )[1];
preg_match( '#<nav class="header-nav".*?</nav>#s', $menuPage, $headerNav );
preg_match( '#<nav class="footer-nav".*?</nav>#s', $menuPage, $footerNav );

check( 'the header draws the main menu and the footer the footer menu: an entry in the main menu only is in the header and not in the footer, an entry in the footer menu only is in the footer and not in the header',
	str_contains( $headerNav[0] ?? '', 'Nur Hauptmenue' ) === true && str_contains( $headerNav[0] ?? '', 'Nur Fussmenue' ) === false && str_contains( $footerNav[0] ?? '', 'Nur Fussmenue' ) === true && str_contains( $footerNav[0] ?? '', 'Nur Hauptmenue' ) === false );

// The bundle of the site: the standard parts of Basis and none of the rules of the starter site of the kernel, which an application that provides the start page does not have
$built = wsBoot( $menuDir, 'de_DE' );
$built['./nino/filesystem/path'] = $root;
\Nino\Modules\Assets::doShortcode( $built, [ '/.cache/style.css' ] );
$bundle = (string) @file_get_contents( \Nino\Filesystem::path( $built, '/.cache/style.css' ) );
check( 'the style bundle of a site whose start page the application provides holds the standard parts of Basis and no rule of the starter site of the kernel: no .site-header, .site-nav, .site-footer, .footer-cols, .hero or .brand',
	str_contains( $bundle, '.header-wrap' ) === true && array_filter( [ '.site-header', '.site-nav', '.site-footer', '.footer-cols', '.hero', '.brand' ], static fn( string $selector ): bool => str_contains( $bundle, $selector ) === true ) === [] );

// --- B. One language ----------------------------------------------------------------------------------------------

echo "\nOne language\n";

foreach( [ 'de_DE', 'en_US' ] as $one ) {

	$app = $project( [ $one ] );
	$dir = ninoSandboxDir( $app );
	[ $status ] = wsWizard( $app, [ 'start' ] );
	wsTestData( $app, [ $one ] );
	$drawn = wsPages( $dir, [ $one ] );
	$words = wsDelivered( $dir, $one );
	$ignored = ninoWarnings();
	$other = $one === 'de_DE' ? 'en_US' : 'de_DE';

	// What a project of one language does not have is the list of the languages in the footer: a footer-legal-locales without it
	$differing = [];

	foreach( $drawn as $name => $body ) {

		$expected = wsStamps( (string) file_get_contents( $fixtures. '/drawn/'. $name ) );
		$expected = (string) preg_replace( '#<ul class="footer-legal-locales">.*?</ul>#s', '', $expected );

		if( wsSame( wsWithoutFrames( wsStamps( $body ) ), wsWithoutFrames( $expected ), $words ) === false || wsSame( wsStamps( wsHeaderOf( $body ) ), wsStamps( wsDirectHeader( $expected ) ), $words ) === false || wsDirectHeader( $expected ) === ''
			|| wsSame( wsFooterParts( wsStamps( $body ) ), wsFooterParts( $expected ), $words ) === false || wsFooterParts( $body ) === '' )
			$differing[] = $name;
	}

	check( $one. ': the pages are drawn as the fixtures hold them, but for the stamps of the bundles, the delivered words, the header in direct form, the footer and the list of languages, which a project with one language does not have'. ( $differing === [] ? '' : ' - '. implode( ', ', $differing ) ),
		$status === 200 && $differing === [] && count( $drawn ) === 4 && str_contains( $drawn['home.'. $one. '.html'], 'footer-legal-locales' ) === false );

	$text = \Nino\Filesystem::getFileContent( $app, '/text/'. $one. '.php', [] );
	check( $one. ': the words of the pages are written for this language, and no file is written for the other: '. $other, isset( $text['[[/template/page-home/hero/title]]'], $text['[[/_nino/webpage/404/description]]'] ) === true
		&& \Nino\Filesystem::fileExists( $app, '/text/'. $other. '.php' ) === false );
}

// --- C. Switched on later --------------------------------------------------------------------------------------------

echo "\nSwitched on later\n";

/**
 *	What a project is made of, apart from what an activation records of itself: every file below it but the kept trees and the bundles, and config.php without the list of the modules and the record of the features
 *
 *	@param		array 		&$app
 *
 *	@return 	array
 */
function wsProject( array &$app ): array {

	$dir = ninoSandboxDir( $app );
	$tree = wsTree( $dir );
	unset( $tree['/private/config.php'] );
	$config = \Nino\Filesystem::getFileContent( $app, '/config.php', [] );
	unset( $config['/nino/modules'], $config['/nino/features'] );

	return [ $tree, $config ];
}

/**
 *	The version the manifest of the feature names - the one the catalogue of the suite is built at, so that an install asks for what is there
 *
 *	@return 	string
 */
function wsThemeVersion(): string {

	$manifest = include dirname( __DIR__ ). '/feature.php';

	return (string) ( is_array( $manifest ) === true ? ( $manifest['version'] ?? '' ) : '' );
}

/**
 *	Basis switched on as the Features panel does it, then a snapshot of the project, then the feature Theme installed and switched on - so that what is compared is what the feature did and what Basis brings is not
 *
 *	@param		array 		&$app
 *	@param		string		$dir
 *	@param		array 		$uris				The addresses drawn before and after
 *
 *	@return 	array										[ result of the activation, its report, project before, project after, pages before, pages after ]
 */
function wsSwitchOn( array &$app, string $dir, array $uris ): array {

	\Nino\Applications::place( $app, \Nino\Catalogue::fetch( $app ), 'basis' );
	\Nino\Applications::place( $app, \Nino\Catalogue::fetch( $app ), 'design' );
	unset( $app['./nino/features/all'] );
	$before = wsProject( $app );
	$visitsBefore = [];

	foreach( $uris as $uri )
		$visitsBefore[$uri] = wsVisit( $dir, 'de_DE', $uri );

	\Nino\Catalogue::install( $app, \Nino\Packages::FEATURE, 'theme', wsThemeVersion() );
	$report = null;
	$result = \Nino\Features::activate( $app, 'theme', [], $report );
	unset( $app['./nino/features/all'] );
	$visitsAfter = [];

	foreach( $uris as $uri )
		$visitsAfter[$uri] = wsVisit( $dir, 'de_DE', $uri );

	return [ $result, $report, $before, wsProject( $app ), array_map( 'wsStamps', array_column( $visitsBefore, 1 ) ), array_map( 'wsStamps', array_column( $visitsAfter, 1 ) ), array_column( $visitsBefore, 0 ) === array_column( $visitsAfter, 0 ) ];
}

// The project has the starter pages of the kernel
$app = $project( $locales );
$dir = ninoSandboxDir( $app );
wsWizard( $app, [] );
wsTestData( $app, $locales );
$htmlHome = (string) file_get_contents( $dir. '/private/templates/page-home.tpl' );
[ $result, $report, $projectBefore, $projectAfter, $pagesBefore, $pagesAfter, $sameStatus ] = wsSwitchOn( $app, $dir, [ '/', '/contact', '/404', '/impressum' ] );
$ignored = ninoWarnings();

check( 'the project has the starter pages of the kernel: html, no component of Basis in them', str_contains( $htmlHome, 'section-wrap' ) === false && wsPageRoutes( wsRoutes( $app ) ) === [ 'GET://', 'GET://contact', 'GET://404' ] );
check( 'the feature Theme is switched on in a project that has pages, and the unit places nothing: no route, template, word, picture place or file - the project and the pages it draws are what they were, and the report says it was left out',
	$result === true && $projectBefore === $projectAfter && $pagesBefore === $pagesAfter && $sameStatus === true && ( $report['skipped'] ?? '' ) === 'pages' && array_sum( array_column( array_filter( (array) $report, 'is_array' ), 'added' ) ) === 0
	&& in_array( '\\Nino\\Modules\\Theme', (array) ( \Nino\Filesystem::getFileContent( $app, '/config.php', [] )['/nino/modules'] ?? [] ), true ) === true );

check( 'a project that has pages gets no working theme from the unit: there is no folder of a theme', is_dir( $dir. '/private/data/theme' ) === false );

// A project with pages of its own under other keys, a menu of its own and no header and no footer
$app = $project( [ 'de_DE' ] );
$dir = ninoSandboxDir( $app );
$routes = \Nino\AppData::stored( $app, '/nino/http/routes', [] );
$routes['GET://'] = [ 'uri' => '/start', 'body' => '[template /templates/page-start]', 'navs' => [ 'main' => 1 ] ];
$routes['GET://kontakt'] = [ 'uri' => '/kontakt', 'body' => '[template /templates/page-kontakt]', 'navs' => [ 'main' => 2 ] ];
$routes['GET://ueber'] = [ 'uri' => '/ueber', 'body' => '[template /templates/page-ueber]', 'navs' => [ 'main' => 3 ] ];
$app['/nino/http/routes'] = $routes;
\Nino\AppData::writeContentData( $app, [ '/nino/http/routes' ] );

foreach( [ 'start' => 'Meine Startseite', 'kontakt' => 'Mein Kontakt', 'ueber' => 'Über uns' ] as $name => $title ) {
	file_put_contents( $dir. '/private/templates/page-'. $name. '.tpl', '[template /templates/html-header]<main><h1>'. $title. '</h1></main>[template /templates/html-footer]' );
	\Nino\Features::mergeText( $app, '/text/de_DE.php', [ '[[/_nino/webpage/'. $name. '/name]]' => $title, '[[/_nino/webpage/'. $name. '/title]]' => $title, '[[/_nino/webpage/'. $name. '/description]]' => $title ] );
	\Nino\Features::mergeText( $app, '/text/global.php', [ '[[/_nino/webpage/'. $name. '/uri]]' => $name === 'start' ? '/' : '/'. $name ] );
}

wsWizard( $app, [] );
$ownBefore = wsRoutes( $app );
[ $result, $report, $projectBefore, $projectAfter, $pagesBefore, $pagesAfter ] = wsSwitchOn( $app, $dir, [ '/', '/kontakt', '/ueber' ] );
$ignored = ninoWarnings();

check( 'a project with pages of its own under other keys and a menu of its own is left as it is: the routes, the menus and their order, the templates, the words, the picture places and the pages drawn are what they were - no second contact page in the menu, no header over the pages',
	$result === true && $projectBefore === $projectAfter && wsRoutes( $app ) === $ownBefore && $pagesBefore === $pagesAfter && ( $report['skipped'] ?? '' ) === 'pages'
	&& is_file( $dir. '/private/templates/frame-header.tpl' ) === false && substr_count( implode( '', $pagesAfter ), '<header' ) === 0 );

// The project had a start of a site, and the page it deleted does not come back while it has others
$app = $project( $locales );
$dir = ninoSandboxDir( $app );
wsWizard( $app, [ 'start' ] );
\Nino\Filesystem::mutate( $app, '/config.php', static function( array $content ): array {
	unset( $content['/nino/http/routes']['GET://contact'] );
	return $content;
} );
$app['/nino/http/routes'] = wsRoutes( $app );
\Nino\Features::activate( $app, 'theme', [], $report, true );
\Nino\Features::deactivate( $app, 'theme' );
\Nino\Features::activate( $app, 'theme' );
unset( $app['./nino/features/all'] );
[ $statusPanel, $bodyPanel ] = array_slice( ninoCall( $app, [ \Nino\Modules\Features\Admin::class, 'apiReapply' ], [ 'key' => 'theme' ] ), 0, 2 );

check( 'a project that has deleted its contact page keeps it deleted - switched on a second time, off and on, and applied from the panel - and the panel says that nothing was placed because the project has pages',
	isset( wsRoutes( $app )['GET://contact'] ) === false && isset( wsRoutes( $app )['GET://'] ) === true && ( $report['skipped'] ?? '' ) === 'pages' && ( $bodyPanel['applied']['skipped'] ?? '' ) === 'pages' && $statusPanel === 200 );

// A project without a page: the whole start of a site, as the wizard writes it
$app = $project( $locales );
$dir = ninoSandboxDir( $app );
$none = wsRoutes( $app );
ninoCall( $app, [ \Nino\Install\Install::class, 'handlePost' ], [], 'applications/list' );
\Nino\Applications::place( $app, \Nino\Catalogue::fetch( $app ), 'basis' );
\Nino\Applications::place( $app, \Nino\Catalogue::fetch( $app ), 'design' );
unset( $app['./nino/features/all'] );
\Nino\Catalogue::install( $app, \Nino\Packages::FEATURE, 'theme', wsThemeVersion() );
$report = null;
$result = \Nino\Features::activate( $app, 'theme', [], $report );
unset( $app['./nino/features/all'] );
[ $statusHome, $home ] = wsVisit( $dir, 'de_DE', '/' );

check( 'a project without a page, which has switched the feature on in the Features panel, has the whole start of a site: its three routes, its three templates, the picture place, and the start page is drawn from components under one header, built by the first request',
	$result === true && wsPageRoutes( wsRoutes( $app ) ) === [ 'GET://', 'GET://contact', 'GET://404' ] && wsPageRoutes( $none ) === [] && ( $report['skipped'] ?? '' ) === '' && $report['routes']['added'] === 3 && $report['templates']['added'] === 3
	&& isset( \Nino\Filesystem::getFileContent( $app, '/config.php', [] )['/nino/html/images']['/template/page-home/hero/background'] ) === true && $statusHome === 200 && substr_count( $home, '<header' ) === 1 && substr_count( $home, 'class="header-nav-list"' ) === 1 );

check( 'a project without a page gets the working theme with the pages: the folder of the unit, byte for byte', wsFolder( $dir. '/private/data/theme/current' ) === $unitTheme );

// A project that has only a 404 page - what an application that provides a start page and brings none leaves behind - has not begun a site: the whole start is placed, the 404 page it has stays the project's
$app = $project( $locales );
$dir = ninoSandboxDir( $app );
file_put_contents( $dir. '/private/templates/page-404.tpl', '<main><h1>Mein 404</h1></main>' );
\Nino\Filesystem::mutate( $app, '/config.php', static function( array $content ): array {
	$content['/nino/http/routes']['GET://404'] = [ 'uri' => '/404', 'body' => '[template /templates/page-404]', 'statusCode' => 404 ];
	return $content;
} );
$app['/nino/http/routes'] = wsRoutes( $app );
ninoCall( $app, [ \Nino\Install\Install::class, 'handlePost' ], [], 'applications/list' );
\Nino\Applications::place( $app, \Nino\Catalogue::fetch( $app ), 'basis' );
\Nino\Applications::place( $app, \Nino\Catalogue::fetch( $app ), 'design' );
unset( $app['./nino/features/all'] );
\Nino\Catalogue::install( $app, \Nino\Packages::FEATURE, 'theme', wsThemeVersion() );
$report = null;
$result = \Nino\Features::activate( $app, 'theme', [], $report );
unset( $app['./nino/features/all'] );
$routesOnly404 = wsRoutes( $app );
[ $statusStart, $start ] = wsVisit( $dir, 'de_DE', '/' );

check( 'a project that has only a 404 page gets the whole start of a site in the Features panel - the start page and the contact page, the header and the footer - and its own 404 page, route and template, stays as it is',
	$result === true && ( $report['skipped'] ?? '' ) === '' && isset( $routesOnly404['GET://'], $routesOnly404['GET://contact'] ) === true && ( $routesOnly404['GET://404']['body'] ?? '' ) === '[template /templates/page-404]'
	&& (string) file_get_contents( $dir. '/private/templates/page-404.tpl' ) === '<main><h1>Mein 404</h1></main>' && $statusStart === 200 && substr_count( $start, '<header' ) === 1 && substr_count( $start, '<footer' ) === 1 );

// --- D. Switched off and removed --------------------------------------------------------------------------------------

echo "\nSwitched off and removed\n";

$app = $project( $locales );
$dir = ninoSandboxDir( $app );
wsWizard( $app, [ 'start' ] );
wsTestData( $app, $locales );
$visitsOn = [];

foreach( $locales as $locale )
	foreach( [ '/', '/contact', '/404' ] as $uri )
		$visitsOn[$locale. ' '. $uri] = wsVisit( $dir, $locale, $uri );

$treeOn = wsTree( $dir );
$refused = \Nino\Features::deactivate( $app, 'basis' );
$off = \Nino\Features::deactivate( $app, 'theme' );
$modules = (array) ( \Nino\Filesystem::getFileContent( $app, '/config.php', [] )['/nino/modules'] ?? [] );
$redrawn = [];

foreach( $visitsOn as $label => [ $statusOn, $bodyOn ] ) {

	[ $locale, $uri ] = explode( ' ', $label );
	[ $statusOff, $bodyOff ] = wsVisit( $dir, $locale, $uri );

	if( $statusOff !== $statusOn || wsStamps( $bodyOff ) !== wsStamps( $bodyOn ) )
		$redrawn[] = $label;
}

$treeOff = wsTree( $dir );
check( 'Basis is not switched off while the feature Theme is on, and the feature Theme is: its class leaves the list of modules and nothing else changes - not a template, not a word, not a route, not a picture', is_string( $refused ) === true
	&& $off === true && in_array( '\\Nino\\Modules\\Theme', $modules, true ) === false && in_array( '\\Nino\\Modules\\Basis', $modules, true ) === true
	&& array_diff_key( $treeOn, $treeOff, [ '/private/config.php' => 1 ] ) === [] && array_diff_key( $treeOff, $treeOn ) === [] && array_diff( $treeOn, $treeOff ) === [ '/private/config.php' => $treeOn['/private/config.php'] ] );
check( 'the pages are drawn as they were, in both languages, with the feature off'. ( $redrawn === [] ? '' : ' - '. implode( ', ', $redrawn ) ), $redrawn === [] );

$removed = \Nino\Features::remove( $app, 'theme' );
$routesRemoved = wsRoutes( $app );
$redrawn = [];

foreach( $visitsOn as $label => [ $statusOn, $bodyOn ] ) {

	[ $locale, $uri ] = explode( ' ', $label );
	[ $statusGone, $bodyGone ] = wsVisit( $dir, $locale, $uri );

	if( $statusGone !== $statusOn || wsStamps( $bodyGone ) !== wsStamps( $bodyOn ) )
		$redrawn[] = $label;
}

check( 'removed, its folder is gone and the pages stay the project\'s: templates, words, routes with their menus and the picture place are still there, and the pages are drawn as they were',
	$removed === true && is_dir( NINO_FEATURES_DIR. '/Theme' ) === false && wsPageRoutes( $routesRemoved ) === [ 'GET://', 'GET://contact', 'GET://404' ] && ( $routesRemoved['GET://contact']['navs'] ?? [] ) === [ 'main' => 2, 'footer' => 2 ]
	&& wsTree( $dir ) === $treeOff && $redrawn === [] );

check( 'the working theme stays with the pages when the feature is off and when it is removed: the folder of the unit, byte for byte', wsFolder( $dir. '/private/data/theme/current' ) === $unitTheme );

// --- E. The conversion --------------------------------------------------------------------------------------------------

echo "\nThe conversion of a website the wizard made\n";

/**
 *	A project the wizard made without an application - the starter pages, the header and the footer of the kernel - with Basis, Design and Theme switched on in the Features panel,
 *	started as the next request starts, with a signed-in account that holds the right of the panel and the right of the maintenance mode
 *
 *	@param		array 		$locales			The languages of the project, the first one native
 *
 *	@return 	array										$appData
 */
$wizardSite = static function( array $locales ) use ( $project ): array {

	$app = $project( $locales );
	wsWizard( $app, [] );

	// The starter pages of the wizard are in the menus main and footer; a project made before the kernel put them there has none, and the conversion puts them in
	\Nino\Filesystem::mutate( $app, '/config.php', static function( array $content ): array {
		unset( $content['/nino/http/routes']['GET://']['navs'], $content['/nino/http/routes']['GET://contact']['navs'] );
		return $content;
	} );
	\Nino\Applications::place( $app, \Nino\Catalogue::fetch( $app ), 'basis' );
	\Nino\Applications::place( $app, \Nino\Catalogue::fetch( $app ), 'design' );
	unset( $app['./nino/features/all'] );
	\Nino\Catalogue::install( $app, \Nino\Packages::FEATURE, 'theme', wsThemeVersion() );
	\Nino\Features::activate( $app, 'theme' );
	unset( $app['./nino/features/all'] );

	$app = wsBoot( ninoSandboxDir( $app ), $locales[0] );
	ninoUser( $app, 'themer@example.com', [ \Nino\Modules\Theme::PERM, \Nino\Modules\Maintenance\Admin::MANAGE_PERM, \Nino\Modules\Backups\Admin::MANAGE_PERM ] );
	wsAction( $app, 'theme/open' );

	return $app;
};

/**
 *	An action of the panel as the workbench posts it
 *
 *	@param		array 		&$app
 *	@param		string		$action
 *	@param		array 		$data
 *
 *	@return 	array										[ status, the answer as an array ]
 */
function wsAction( array &$app, string $action, array $data = [] ): array {

	[ $status, $body ] = ninoCall( $app, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );

	return [ $status, is_array( $body ) === true ? json_decode( (string) json_encode( $body ), true ) : $body ];
}

/**
 *	How many lines of the activity log of the workbench hold a text
 *
 *	@param		array 		&$app
 *	@param		string		$text
 *
 *	@return 	int
 */
function wsLogged( array &$app, string $text ): int {
	return count( array_filter( array_map( static fn( mixed $line ): string => is_array( $line ) === true ? implode( ' ', array_map( 'strval', $line ) ) : (string) $line, \Nino\Modules\Logs\Admin::recentLines( $app, 500 ) ), static fn( string $line ): bool => str_contains( $line, $text ) === true ) );
}

/**
 *	The words of a project: the file of each language and global.php, as arrays
 *
 *	@param		array 		&$app
 *
 *	@return 	array
 */
function wsWords( array &$app ): array {

	$words = [];

	foreach( [ 'de_DE', 'en_US', 'global' ] as $file )
		$words[$file] = (array) \Nino\Filesystem::getFileContent( $app, '/text/'. $file. '.php', [] );

	return $words;
}

/**
 *	The templates of a project, name => bytes
 *
 *	@param		string		$dir					The folder of the project
 *
 *	@return 	array
 */
function wsTemplates( string $dir ): array {

	$found = [];

	foreach( glob( $dir. '/private/templates/*.tpl' ) ?: [] as $file )
		$found[basename( $file )] = (string) file_get_contents( $file );

	ksort( $found );

	return $found;
}

/**
 *	The files of a folder, relative path => bytes
 *
 *	@param		string		$base
 *
 *	@return 	array
 */
function wsBytes( string $base ): array {

	$found = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true )
			$found[substr( $file->getPathname(), strlen( $base ) + 1 )] = (string) file_get_contents( $file->getPathname() );

	ksort( $found );

	return $found;
}

$unitFiles = (array) include $unitDir. '/manifest.php';
$five = array_map( static fn( string $file ): string => basename( $file, '.tpl' ), $unitFiles['templates'] );
$unitTemplates = [];
// What the conversion replaces of a project the wizard made: the templates of the unit and the header and the footer the theme brings its own of
$replaced = array_merge( $five, [ 'frame-header', 'frame-footer' ] );

foreach( $unitFiles['templates'] as $file )
	$unitTemplates[$file] = (string) file_get_contents( $unitDir. '/templates/'. $file );

ksort( $unitTemplates );

/**
 *	The templates a conversion puts into before/: the ones of the unit and the header and the footer of the project, by their file names
 *
 *	@param		array		$unit
 *
 *	@return 	array
 */
function wsBefore( array $unit ): array {

	$all = $unit + [ 'frame-header.tpl' => '', 'frame-footer.tpl' => '' ];
	ksort( $all );

	return $all;
}

/**
 *	What is left of a set of templates or words when what the build writes for the header and the footer is taken out: the names that begin with frame- and the keys of them
 *
 *	@param		array		$set
 *
 *	@return 	array
 */
function wsPlain( array $set ): array {
	return array_filter( $set, static fn( string $key ): bool => str_starts_with( $key, 'frame-' ) === false && str_starts_with( $key, '[[/template/frame-' ) === false, ARRAY_FILTER_USE_KEY );
}

/**
 *	Whether every word that was there is there as it was - the conversion adds the words of the frames the theme brings, and nothing else
 *
 *	@param		array		$was
 *	@param		array		$after
 *
 *	@return 	bool
 */
function wsKeeps( array $was, array $after ): bool {

	foreach( $was as $file => $keys )
		if( array_intersect_key( $after[$file] ?? [], $keys ) !== $keys || array_filter( array_keys( array_diff_key( $after[$file] ?? [], $keys ) ), static fn( string $key ): bool => str_starts_with( $key, '[[/template/frame-' ) === false ) !== [] )
			return false;

	return true;
}

/**
 *	The files of a project a request can change - without the backups and the logs, which every action writes
 *
 *	@param		string		$dir
 *
 *	@return 	array
 */
function wsKept( string $dir ): array {
	return array_filter( wsTree( $dir ), static fn( string $path ): bool => str_starts_with( $path, '/private/.backups/' ) === false && str_starts_with( $path, '/private/.logs/' ) === false, ARRAY_FILTER_USE_KEY );
}

/**
 *	The files of the working theme, with the theme.json told apart: the conversion adds the source to it, as the switch of the theme does
 *
 *	@param		string		$dir
 *
 *	@return 	array										[ the files without theme.json, the theme.json as an array ]
 */
function wsCurrent( string $dir ): array {

	$files = wsFolder( $dir. '/private/data/theme/current' );
	unset( $files['/theme.json'] );

	return [ $files, (array) json_decode( (string) @file_get_contents( $dir. '/private/data/theme/current/theme.json' ), true ) ];
}

// --- E1. A site the wizard made and nobody touched

$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$wasTree = wsKept( $dir );
$wasRoutes = wsRoutes( $app );
$wasWords = wsWords( $app );
$wasTemplates = wsTemplates( $dir );
$wasStyle = (string) file_get_contents( $dir. '/private/assets/style.css' );
$wasConfig = (string) file_get_contents( $dir. '/private/config.php' );
$wasHome = wsVisit( $dir, 'de_DE', '/' );
$wasBefore = [ 'style.css' => $wasStyle ];

foreach( $replaced as $name )
	$wasBefore['templates/'. $name. '.tpl'] = $wasTemplates[$name. '.tpl'];

ksort( $wasBefore );

check( 'a project the wizard made, with the three features switched on, is no theme website: no working theme, three templates of the wizard, a style.css with rules', is_dir( $dir. '/private/data/theme/current' ) === false && count( array_intersect_key( $wasTemplates, $unitTemplates ) ) === 3
	&& array_intersect_key( $wasTemplates, $unitTemplates ) !== $unitTemplates && strlen( $wasStyle ) > 1000 );

[ $status, $open ] = wsAction( $app, 'theme/open' );
check( 'the panel offers the conversion: what is replaced is the three templates of the unit, the rules of style.css are named, and it says what the mode is', $status === 200 && $open['theme'] === null && $open['convert'] === [ 'replaces' => $replaced, 'absent' => [], 'style' => true, 'stopped' => null ] && $open['mode'] === [ 'on' => false, 'may' => true, 'design' => false ] );

[ $status, $done ] = wsAction( $app, 'theme/convert', [ 'maintenance' => false ] );
$tree = wsKept( $dir );
$changed = array_keys( array_filter( $tree, static fn( string $md5, string $path ): bool => ( $wasTree[$path] ?? null ) !== $md5, ARRAY_FILTER_USE_BOTH ) );
sort( $changed );
$expected = array_merge( [ '/private/assets/brand.css', '/private/assets/style.css', '/private/assets/theme.css', '/private/config.php', '/private/templates/frame-header.tpl', '/private/templates/frame-footer.tpl', '/private/templates/frame-header-start-header.tpl', '/private/templates/frame-footer-start-footer.tpl', '/private/text/de_DE.php', '/private/text/en_US.php' ], array_map( static fn( string $name ): string => '/private/templates/'. $name. '.tpl', $five ) );
sort( $expected );

check( 'the conversion answers 200: a backup of the kernel, the three templates replaced, style.css set aside, no block, a state saved, built', $status === 200 && $done['converted'] === true && preg_match( '/^\d{4}-\d\d-\d\d-\d{6}-manual$/', $done['backup'] ) === 1 && $done['replaced'] === $replaced && $done['absent'] === []
	&& $done['style'] === true && $done['blocks'] === [ 'moved' => [], 'kept' => [], 'left' => [] ] && $done['built'] === true && $done['maintenance'] === null && $done['lacking'] === [] );
check( 'the conversion that was made writes one line into the activity log', wsLogged( $app, 'Convert the website to a theme website' ) === 1 && wsLogged( $app, 'The conversion to a theme website stopped' ) === 0 );
check( 'the files of the project that changed are the three templates, style.css and config.php (the menus) - and brand.css and theme.css, which the builds write; no file is gone, no other is new, no image, no other template', $changed === $expected
	&& array_diff_key( $wasTree, $tree ) === [] );
check( 'the words are what they were, byte for byte: every key in both languages and in global.php', wsKeeps( $wasWords, wsWords( $app ) ) && (string) file_get_contents( $dir. '/private/text/de_DE.php' ) !== '' );
check( 'the three templates are the unit\'s, byte for byte; every other template is what it was', array_intersect_key( wsTemplates( $dir ), $unitTemplates ) === $unitTemplates && wsPlain( array_diff_key( wsTemplates( $dir ), $unitTemplates ) ) === wsPlain( array_diff_key( $wasTemplates, $unitTemplates ) ) );
check( 'style.css is empty, and what was replaced is in before/ byte for byte: the three templates of the wizard and the style.css with its rules', (string) file_get_contents( $dir. '/private/assets/style.css' ) === '' && wsBytes( $dir. '/private/data/theme/before' ) === $wasBefore );

ksort( $wasRoutes );
$routes = wsRoutes( $app );
ksort( $routes );
check( 'the routes are what they were, but for the menus of the start page and the contact page: both are in the main menu and the footer menu when it is done, after the ones the menus had (none), and the 404 page is in none',
	array_diff_key( $routes, [ 'GET://' => 1, 'GET://contact' => 1 ] ) === array_diff_key( $wasRoutes, [ 'GET://' => 1, 'GET://contact' => 1 ] ) && ( $routes['GET://']['navs'] ?? [] ) === [ 'main' => 1, 'footer' => 1 ] && ( $routes['GET://contact']['navs'] ?? [] ) === [ 'main' => 2, 'footer' => 2 ]
	&& array_diff_key( $routes['GET://'], [ 'navs' => 1 ] ) === $wasRoutes['GET://'] && array_diff_key( $routes['GET://contact'], [ 'navs' => 1 ] ) === $wasRoutes['GET://contact'] );
check( 'the working theme is the theme Nino, the folder of the unit byte for byte, and no delivery is left; the picture place and its picture are the project\'s', wsCurrent( $dir )[0] === array_diff_key( $unitTheme, [ '/theme.json' => 1 ] ) && ( wsCurrent( $dir )[1]['key'] ?? '' ) === 'nino' && ( wsCurrent( $dir )[1]['source']['theme'] ?? '' ) === 'nino' && file_exists( $dir. '/private/data/theme/start' ) === false
	&& ( \Nino\Filesystem::getFileContent( $app, '/config.php', [] )['/nino/html/images']['/template/page-home/hero/background']['filename'] ?? '' ) === 'template/page-home/hero/background.svg' );

$states = \Nino\Modules\Theme::states( $app );
check( 'a state of the project is saved first - it is the one entry of every hard change - and says what it is for and which backup it follows; the backup is there', count( $states ) === 1 && $states[0]['occasion'] === 'convert' && $states[0]['detail'] === $done['backup'] && $states[0]['theme'] === null && is_file( \Nino\Modules\Backups::dir( $app ). '/'. $done['backup']. '.php' ) === true );

$home = wsVisit( $dir, 'de_DE', '/' );
check( 'the start page is drawn from the components of Basis under one header, and the old rules are not in the bundle', $home[0] === 200 && substr_count( $home[1], '<header' ) === 1 && str_contains( $home[1], 'header-wrap' ) === true && str_contains( $wasHome[1], 'header-wrap' ) === false && str_contains( $home[1], 'site-header' ) === false );

// A second conversion is not offered and is refused
$idsBefore = array_column( \Nino\Modules\Theme::states( $app ), 'id' );
$backupsBefore = glob( \Nino\Modules\Backups::dir( $app ). '/*.php' ) ?: [];
$treeBefore = wsKept( $dir );
$configBefore = (string) file_get_contents( $dir. '/private/config.php' );
[ $status, $open ] = wsAction( $app, 'theme/open' );
[ $statusSecond, $second ] = wsAction( $app, 'theme/convert', [ 'maintenance' => false ] );
check( 'a second conversion is not offered by the panel and is refused with 409 and its code: no backup is made, no state saved, nothing is touched', $status === 200 && $open['theme'] !== null && isset( $open['convert'] ) === false && $statusSecond === 409 && $second['code'] === 'theme_converted'
	&& array_column( \Nino\Modules\Theme::states( $app ), 'id' ) === $idsBefore && ( glob( \Nino\Modules\Backups::dir( $app ). '/*.php' ) ?: [] ) === $backupsBefore && wsKept( $dir ) === $treeBefore && (string) file_get_contents( $dir. '/private/config.php' ) === $configBefore );

// --- E2. The words of the project, in two languages

$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$own = [];

foreach( $locales as $locale )
	foreach( \Nino\Filesystem::getFileContent( $app, '/text/'. $locale. '.php', [] ) as $key => $text )
		if( str_starts_with( $key, '[[/template/page-' ) === true || str_starts_with( $key, '[[/template/frame-' ) === true || str_starts_with( $key, '[[/_nino/webpage/home/' ) === true || str_starts_with( $key, '[[/_nino/webpage/contact/' ) === true || str_starts_with( $key, '[[/_nino/webpage/404/' ) === true )
			$own[$locale][$key] = 'Mein Wort "'. $locale. '" für '. $key. ' – größer & Maß „fix“ ’s';

\Nino\Features::mergeText( $app, '/text/de_DE.php', $own['de_DE'], true );
\Nino\Features::mergeText( $app, '/text/en_US.php', $own['en_US'], true );
$wasWords = wsWords( $app );

[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
$words = wsWords( $app );
$page = wsVisit( $dir, 'de_DE', '/' )[1];
check( 'a project with words of its own in every key of the three templates and of its pages, in two languages: the conversion keeps every one, byte for byte - both files and global.php are what they were', $status === 200 && count( $own['de_DE'] ) >= 16 && wsKeeps( $wasWords, $words ) && $done['texts'] === 0
	&& str_contains( $page, 'Mein Wort &quot;de_DE&quot; für [[/template/page-home/hero/title]]' ) === false );
check( '...and the page says them: the title of the start page the project wrote is the title of the page', str_contains( html_entity_decode( $page ), 'Mein Wort "de_DE" für [[/_nino/webpage/home/title]] – größer & Maß „fix“ ’s' ) === true );

// A key that is missing is laid, in the words of the unit - and only that key, in the language the project has
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$key = '[[/template/page-404/hero/button]]';
$ownKey = '[[/template/page-404/hero/title]]';
\Nino\Filesystem::mutate( $app, '/text/en_US.php', static function( array $content ) use ( $key, $ownKey ): array {
	unset( $content[$key] );
	$content[$ownKey] = 'A word of the project, not the one of the unit';
	return $content;
} );
$wasWords = wsWords( $app );
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
$words = wsWords( $app );
$unitEnglish = (array) include $unitDir. '/text/en_US.php';
check( 'a word the templates need and the project lacks is laid in the language it lacks it, with the words of the unit - and no other word is written, not the one of the project that stands next to it: the answer counts it', $status === 200 && $done['texts'] === 1 && ( $words['en_US'][$key] ?? null ) === $unitEnglish[$key] && $words['en_US'][$ownKey] === 'A word of the project, not the one of the unit' && wsPlain( array_diff_key( $words['en_US'], [ $key => 1 ] ) ) === wsPlain( $wasWords['en_US'] ) && wsPlain( $words['de_DE'] ) === wsPlain( $wasWords['de_DE'] ) && $words['global'] === $wasWords['global'] );

// --- E3. A project without a contact page

$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
\Nino\Filesystem::mutate( $app, '/config.php', static function( array $content ): array {
	unset( $content['/nino/http/routes']['GET://contact'] );
	return $content;
} );
unlink( $dir. '/private/templates/page-contact.tpl' );

foreach( [ 'de_DE', 'en_US', 'global' ] as $file )
	\Nino\Filesystem::mutate( $app, '/text/'. $file. '.php', static function( array $content ): array {
		return array_filter( $content, static fn( string $key ): bool => str_contains( $key, '/page-contact/' ) === false && str_contains( $key, '/webpage/contact/' ) === false, ARRAY_FILTER_USE_KEY );
	} );

$app['/nino/http/routes'] = wsRoutes( $app );
$wasWords = wsWords( $app );
[ $status, $done ] = wsAction( $app, 'theme/open' );
$offered = $done['convert'];
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
$routes = wsRoutes( $app );
$words = wsWords( $app );
check( 'a project without its contact page: the dialog names two templates and the one that is not there, the conversion replaces two and lays no third', $offered['replaces'] === array_values( array_diff( $replaced, [ 'page-contact' ] ) ) && $offered['absent'] === [ 'page-contact' ] && $status === 200 && $done['replaced'] === $offered['replaces'] && $done['absent'] === [ 'page-contact' ]
	&& is_file( $dir. '/private/templates/page-contact.tpl' ) === false && is_file( $dir. '/private/data/theme/before/templates/page-contact.tpl' ) === false );
check( 'it makes no route, no menu entry and no word for it, and the start page is put into the menus', isset( $routes['GET://contact'] ) === false && ( $routes['GET://']['navs'] ?? [] ) === [ 'main' => 1, 'footer' => 1 ] && wsKeeps( $wasWords, $words ) && $done['menus'] === [ [ 'uri' => '/home', 'menus' => [ 'main', 'footer' ] ] ] && wsVisit( $dir, 'de_DE', '/' )[0] === 200 );

// --- E4. What others made stays: pages of the project, templates of other features, names that only begin like the three

$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$others = [
	'page-members-login.tpl'	=> (string) file_get_contents( $source. '/Members/install/templates/page-members-login.tpl' ),
	'page-members-confirm.tpl'	=> (string) file_get_contents( $source. '/Members/install/templates/page-members-confirm.tpl' ),
	'page-ueber.tpl'				=> '[template /templates/html-header]<main><h1>Über uns</h1><p>Von Hand.</p></main>[template /templates/html-footer]',
	'page-home-extra.tpl'		=> '<main>Eine Seite, deren Vorlage wie die Startseite beginnt.</main>',
	'frame-header-slim.tpl'		=> '<header>Ein schlanker Kopf</header>',
	'page-contact-old.tpl'		=> '<main>Der alte Kontakt</main>',
];
ksort( $others );

foreach( $others as $name => $bytes )
	file_put_contents( $dir. '/private/templates/'. $name, $bytes );

\Nino\Filesystem::mutate( $app, '/config.php', static function( array $content ): array {
	$content['/nino/http/routes']['GET://ueber'] = [ 'uri' => '/ueber', 'body' => '[template /templates/page-ueber]', 'navs' => [ 'main' => 3 ] ];
	$content['/nino/http/routes']['GET://extra'] = [ 'uri' => '/extra', 'body' => '[template /templates/page-home-extra]', 'navs' => [ 'footer' => 4 ] ];
	return $content;
} );
$app['/nino/http/routes'] = wsRoutes( $app );
$wasRoutes = wsRoutes( $app );
\Nino\Features::mergeText( $app, '/text/de_DE.php', [ '[[/_nino/webpage/ueber/name]]' => 'Über uns', '[[/_nino/webpage/ueber/title]]' => 'Über uns', '[[/_nino/webpage/extra/name]]' => 'Extra', '[[/_nino/webpage/extra/title]]' => 'Extra' ] );
\Nino\Features::mergeText( $app, '/text/en_US.php', [ '[[/_nino/webpage/ueber/name]]' => 'About us', '[[/_nino/webpage/ueber/title]]' => 'About us', '[[/_nino/webpage/extra/name]]' => 'Extra', '[[/_nino/webpage/extra/title]]' => 'Extra' ] );
$wasWords = wsWords( $app );

[ $status, $done ] = wsAction( $app, 'theme/open' );
$offered = $done['convert'];
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
$routes = wsRoutes( $app );
$left = array_intersect_key( wsTemplates( $dir ), $others ) + [ 'frame-header-slim.tpl' => (string) @file_get_contents( $dir. '/private/templates/frame-header-slim.tpl' ) ];
ksort( $left );
check( 'pages and templates that are not the three stay as they were, byte for byte: the templates of Members, a page of the project, and the names that only begin like the three - the list is the unit\'s, never a prefix', $status === 200 && $offered['replaces'] === $replaced && $done['replaced'] === $replaced && $left === $others
	&& array_keys( wsBytes( $dir. '/private/data/theme/before/templates' ) ) === array_keys( wsBefore( $unitTemplates ) ) );
check( '...their routes and their menus are what they were, and so are the words of every page - the page of the project keeps its place in the main menu, the start page and the contact page come after it', $routes['GET://ueber'] === $wasRoutes['GET://ueber'] && $routes['GET://extra'] === $wasRoutes['GET://extra']
	&& ( $routes['GET://']['navs'] ?? [] ) === [ 'main' => 4, 'footer' => 5 ] && ( $routes['GET://contact']['navs'] ?? [] ) === [ 'main' => 5, 'footer' => 6 ] && wsKeeps( $wasWords, wsWords( $app ) ) );

// A page that is in one of the menus already stays where it is in it and is put into the other
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
\Nino\Filesystem::mutate( $app, '/config.php', static function( array $content ): array {
	$content['/nino/http/routes']['GET://']['navs'] = [ 'main' => 9 ];
	$content['/nino/http/routes']['GET://contact']['navs'] = [ 'main' => 7, 'footer' => 8 ];
	return $content;
} );
$app['/nino/http/routes'] = wsRoutes( $app );
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
$routes = wsRoutes( $app );
check( 'a page that is in the main menu is put into the footer menu only, at the end of it, and keeps its place in the main menu; a page that is in both is not touched', $status === 200 && ( $routes['GET://']['navs'] ?? [] ) === [ 'main' => 9, 'footer' => 9 ] && ( $routes['GET://contact']['navs'] ?? [] ) === [ 'main' => 7, 'footer' => 8 ]
	&& $done['menus'] === [ [ 'uri' => '/home', 'menus' => [ 'footer' ] ] ] );

// --- E5. The blocks of the project

$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$textBlock = static fn( string $name ): string => (string) file_get_contents( $source. '/Basis/blocks/text-narrow/'. $name );
$blocks = [
	'my-text/block.json'		=> $textBlock( 'block.json' ),
	'my-text/block.tpl'			=> $textBlock( 'block.tpl' ),
	'my-text/text/de_DE.json'	=> $textBlock( 'text/de_DE.json' ),
	'my-text/text/en_US.json'	=> $textBlock( 'text/en_US.json' ),
	'hero-band/block.json'	=> $textBlock( 'block.json' ),
	'hero-band/block.tpl'		=> $textBlock( 'block.tpl' ),
	'broken/block.json'			=> '{"category": "nowhere"}',
	'broken/block.tpl'			=> '<p>kaputt</p>',
	'noted/block.json'			=> $textBlock( 'block.json' ),
	'noted/block.tpl'				=> $textBlock( 'block.tpl' ),
	'noted/notes.txt'				=> "Eine Notiz im Ordner\n",
];

ksort( $blocks );

foreach( $blocks as $path => $bytes ) {
	is_dir( dirname( $dir. '/private/blocks/'. $path ) ) === true || mkdir( dirname( $dir. '/private/blocks/'. $path ), 0755, true );
	file_put_contents( $dir. '/private/blocks/'. $path, $bytes );
}

[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
$kept = array_column( $done['blocks']['kept'], null, 'key' );
$movedFiles = wsBytes( $dir. '/private/data/theme/current/blocks/my-text' );
$sameFiles = array_keys( $movedFiles ) === [ 'block.json', 'block.tpl', 'text/de_DE.json', 'text/en_US.json' ] && $movedFiles['block.tpl'] === $blocks['my-text/block.tpl'];

// The working theme writes its json files in one form (the store of the theme does), so a moved json file is the same content, not the same bytes
foreach( [ 'block.json', 'text/de_DE.json', 'text/en_US.json' ] as $name )
	$sameFiles = $sameFiles && json_decode( $movedFiles[$name] ?? '', true ) === json_decode( $blocks['my-text/'. $name], true );

check( 'a block of the project that is a block of a theme moves into the working theme: every file of it, with the same content, and it is gone from private/blocks - it is in the answer', $status === 200 && $done['blocks']['moved'] === [ 'my-text' ] && $done['blocks']['left'] === []
	&& $sameFiles === true && file_exists( $dir. '/private/blocks/my-text' ) === false );
check( 'a block whose key the theme Nino ships stays in private/blocks, as it was, and the answer names it; so does one the check of a theme does not take, with its reason, and one with a file that no form of a theme names',
	array_keys( $kept ) === [ 'broken', 'hero-band', 'noted' ] && $kept['hero-band']['why'] === 'shipped' && $kept['noted']['why'] === 'files' && $kept['broken']['why'] !== '' && $kept['broken']['why'] !== 'shipped' && $kept['broken']['why'] !== 'files'
	&& wsBytes( $dir. '/private/blocks' ) === array_filter( $blocks, static fn( string $path ): bool => str_starts_with( $path, 'my-text/' ) === false, ARRAY_FILTER_USE_KEY )
	&& wsBytes( $dir. '/private/data/theme/current/blocks/hero-band' ) !== [] && wsBytes( $dir. '/private/data/theme/current/blocks/hero-band' )['block.tpl'] !== $blocks['hero-band/block.tpl'] );

// --- E6. The backup

// Refused: nothing is changed, whatever was asked for - the backups are switched off here, one of the codes the backup answers with
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$wasTree = wsKept( $dir );
$wasConfig = (string) file_get_contents( $dir. '/private/config.php' );
$wasBackups = glob( \Nino\Modules\Backups::dir( $app ). '/*.php' ) ?: [];
$app['/nino/admin/backups'] = false;
[ $status, $done ] = wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
check( 'a backup that is refused stops the conversion with its code and one sentence, and nothing is changed: no template, no word, no menu, no theme, no state, no copy, no maintenance mode - not where the dialog asked for it',
	$status === 409 && $done['code'] === 'theme_backup' && $done['params'] === [ 'backups_off' ] && wsKept( $dir ) === $wasTree && (string) file_get_contents( $dir. '/private/config.php' ) === $wasConfig && file_exists( $dir. '/private/data/theme' ) === false
	&& \Nino\Modules\Theme::maintenanceOn( $app ) === false && ( glob( \Nino\Modules\Backups::dir( $app ). '/*.php' ) ?: [] ) === $wasBackups );
$app['/nino/admin/backups'] = true;

// Busy: the lock of the backups is held by a process of its own. The backup is tried once more, then the conversion is refused in the words of that, and nothing is changed
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$wasTree = wsKept( $dir );
$wasConfig = (string) file_get_contents( $dir. '/private/config.php' );
$lockFile = \Nino\Filesystem::path( $app, '/data' ). '/.locks/'. sha1( \Nino\Filesystem::lockKey( $app, '/_admin/backup-daily' ) ). '.lock';
$signals = $work. '/signals';
is_dir( $signals ) === true || mkdir( $signals, 0700, true );
$holder = proc_open( [ PHP_BINARY, __FILE__, '--hold', $lockFile, $signals. '/held-backup', $signals. '/let-go-backup' ], [ [ 'file', '/dev/null', 'r' ], [ 'file', '/dev/null', 'w' ], [ 'file', '/dev/null', 'w' ] ], $pipes );

for( $wait = 0; $wait < 200000 && is_file( $signals. '/held-backup' ) === false; $wait++ )
	usleep( 100 );

$tries = 0;
$app['./nino/theme/convert/pause'] = static function() use ( &$tries ): void {
	$tries++;
};
[ $status, $done ] = wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
check( 'a backup that finds the lock of the backups taken is tried once more after a pause, and then the conversion is refused with its own words: nothing is changed', $tries === 1 && $status === 409 && $done['code'] === 'theme_backup_busy' && wsKept( $dir ) === $wasTree && (string) file_get_contents( $dir. '/private/config.php' ) === $wasConfig
	&& file_exists( $dir. '/private/data/theme' ) === false && \Nino\Modules\Theme::maintenanceOn( $app ) === false );

// The process lets go in the pause: the second try makes the backup, and the conversion goes on
$app['./nino/theme/convert/pause'] = static function() use ( &$tries, $holder, $signals ): void {

	$tries++;
	touch( $signals. '/let-go-backup' );
	proc_close( $holder );
};
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
check( 'a backup that is busy for the first try only does not stop the conversion', $tries === 2 && $status === 200 && $done['converted'] === true && preg_match( '/-manual$/', $done['backup'] ) === 1 );

// The mode is switched on after the backup and not before: the backup holds the project with the mode off, so no restore of it puts the mode in. The conversion is restored from that backup
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$wasTemplates = wsTemplates( $dir );
$wasStyle = (string) file_get_contents( $dir. '/private/assets/style.css' );
[ $status, $done ] = wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
$config = \Nino\Filesystem::getFileContent( $app, '/config.php', [] );
check( 'with the tick of the dialog the website is in the maintenance mode when the conversion is done, and the answer says so', $status === 200 && $done['maintenance'] === true && $done['mode']['on'] === true && ( $config['/nino/maintenance/status'] ?? null ) === true );
$beforeRestore = ninoWarnings();
[ $status ] = ninoCall( $app, [ \Nino\Modules\Backups\Admin::class, 'apiRestore' ], [ 'date' => $done['backup'] ] );
$restoreWarnings = ninoWarnings();
\Nino\Auth::loginUser( $app, 'themer@example.com', 'correct horse battery staple' );
unset( $app['./nino/filesystem/cache'] );
clearstatcache();
$config = \Nino\Filesystem::getFileContent( $app, '/config.php', [] );
check( 'the backup the conversion made holds the website as it was: restored, the maintenance mode is off, and the templates and style.css are the wizard\'s', $status === 200 && ( $config['/nino/maintenance/status'] ?? false ) !== true && array_intersect_key( wsTemplates( $dir ), $wasTemplates ) === $wasTemplates && (string) file_get_contents( $dir. '/private/assets/style.css' ) === $wasStyle );

// --- E7. The rights

$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$wasTree = wsKept( $dir );
$wasConfig = (string) file_get_contents( $dir. '/private/config.php' );
ninoUser( $app, 'nobody@example.com', [] );
wsAction( $app, 'theme/open' );
$wasTree = wsKept( $dir );
$wasConfig = (string) file_get_contents( $dir. '/private/config.php' );
$wasBackups = glob( \Nino\Modules\Backups::dir( $app ). '/*.php' ) ?: [];
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
check( 'an account without the right of the panel is refused with 403, and nothing is changed: no backup, no state, no template', $status === 403 && wsKept( $dir ) === $wasTree && (string) file_get_contents( $dir. '/private/config.php' ) === $wasConfig && ( glob( \Nino\Modules\Backups::dir( $app ). '/*.php' ) ?: [] ) === $wasBackups && file_exists( $dir. '/private/data/theme' ) === false );
ninoUser( $app, 'panel@example.com', [ \Nino\Modules\Theme::PERM ] );
wsAction( $app, 'theme/open' );
$wasTree = wsKept( $dir );
[ $status, $done ] = wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
check( 'with the right of the panel and not the one of the maintenance mode, the tick of the dialog is refused with 403 before anything is done', $status === 403 && $done['code'] === 'not_allowed' && wsKept( $dir ) === $wasTree && ( glob( \Nino\Modules\Backups::dir( $app ). '/*.php' ) ?: [] ) === $wasBackups && file_exists( $dir. '/private/data/theme' ) === false );
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
check( '...and without the tick the conversion runs', $status === 200 && $done['maintenance'] === null && $done['mode']['may'] === false );

// --- E8. A stop in the middle, and the run that ends it

// A file of the project that cannot be written before anything of the project was changed: the copy in before/ - a folder is where the file is to be made
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$wasTree = wsKept( $dir );
$wasSettings = \Nino\Filesystem::getFileContent( $app, '/config.php', [] );
unset( $wasSettings['/nino/maintenance/status'] );
mkdir( $dir. '/private/data/theme/before/templates/page-home.tpl', 0755, true );
[ $status, $done ] = wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
$config = \Nino\Filesystem::getFileContent( $app, '/config.php', [] );
unset( $config['/nino/maintenance/status'] );
check( 'a file that cannot be written before a file of the project was changed is refused with its path: nothing of the project is changed, the state that was saved for it is taken away, and the maintenance mode is not on', $status === 500 && $done['code'] === 'theme_laid' && $done['params'] === [ 'data/theme/before/templates/page-home.tpl' ]
	&& array_diff_key( wsKept( $dir ), [ '/private/config.php' => 1 ] ) === array_diff_key( $wasTree, [ '/private/config.php' => 1 ] ) && $config === $wasSettings && \Nino\Modules\Theme::states( $app ) === [] && \Nino\Modules\Theme::maintenanceOn( $app ) === false && is_file( $dir. '/private/data/theme/current/theme.json' ) === false );
rmdir( $dir. '/private/data/theme/before/templates/page-home.tpl' );

// A stop after the first file of the project was changed: a folder is where the working theme is to write its theme.json
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$wasTemplates = wsTemplates( $dir );
$wasStyle = (string) file_get_contents( $dir. '/private/assets/style.css' );
mkdir( $dir. '/private/data/theme/current/theme.json', 0755, true );
[ $status, $done ] = wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
[ $statusOpen, $open ] = wsAction( $app, 'theme/open' );
check( 'a stop after the files of the project were changed is told as one: the code of what stopped it and the file with it - the panel words them, no English sentence of the log goes into its words - and the backup that holds the project as it was', $status === 500 && $done['code'] === 'theme_convert_stopped' && $done['params'][0] === 'write' && preg_match( '/-manual$/', $done['params'][1] ) === 1 && str_contains( $done['params'][2], 'theme.json' ) === true && str_contains( implode( ' ', $done['params'] ), 'cannot be written' ) === false
	&& is_file( \Nino\Modules\Backups::dir( $app ). '/'. $done['params'][1]. '.php' ) === true );
check( 'what it leaves is what the files say: the templates of the unit are laid and style.css is empty, the originals are in before/, a state of the project was saved and the maintenance mode is on - and the panel says that the website is no theme website and offers the conversion',
	array_intersect_key( wsTemplates( $dir ), $unitTemplates ) === $unitTemplates && (string) file_get_contents( $dir. '/private/assets/style.css' ) === '' && (string) file_get_contents( $dir. '/private/data/theme/before/style.css' ) === $wasStyle
	&& count( \Nino\Modules\Theme::states( $app ) ) === 1 && \Nino\Modules\Theme::maintenanceOn( $app ) === true && $statusOpen === 200 && $open['theme'] === null && $open['convert']['replaces'] === $replaced );
$first = $done['params'][1];
check( 'the panel does not say that nothing began: the offer names the conversion that stopped and the first backup, which is in the folder of the backups, and its style is the one of before/', $open['convert']['stopped'] === [ 'backup' => $first, 'there' => true ] && $open['convert']['style'] === true );
$backups = glob( \Nino\Modules\Backups::dir( $app ). '/*.php' ) ?: [];

// The run that ends it: the first copy in before/ is the project's own and is not written over by the templates that were laid
rmdir( $dir. '/private/data/theme/current/theme.json' );
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
$ended = $done;
check( 'a run that ends a stopped conversion makes no backup: the archive it names is the first one, the folder of the backups is what it was, and the answer says that it is the first', $status === 200 && $ended['backup'] === $first && $ended['backupKind'] === 'first' && ( glob( \Nino\Modules\Backups::dir( $app ). '/*.php' ) ?: [] ) === $backups && count( \Nino\Modules\Theme::states( $app ) ) === 2 );
check( 'the conversion run a second time ends where the first stopped: the working theme is the theme Nino, and before/ still holds the templates and the style.css of the wizard, not the ones the first run laid', $status === 200 && $done['converted'] === true && $done['before'] === [] && $done['replaced'] === $replaced
	&& array_intersect_key( wsTemplates( $dir ), $unitTemplates ) === $unitTemplates && wsBytes( $dir. '/private/data/theme/before/templates' ) === array_intersect_key( $wasTemplates, wsBefore( $unitTemplates ) )
	&& (string) file_get_contents( $dir. '/private/data/theme/before/style.css' ) === $wasStyle && wsCurrent( $dir )[0] === array_diff_key( $unitTheme, [ '/theme.json' => 1 ] ) );

check( 'none of it was a warning, but the notes of the restore - the files the conversion made are not in the archive and stay - and the notes of the kernel on the blocks it does not list, which the report of the conversion asks for', array_filter( $beforeRestore, static fn( string $warning ): bool => preg_match( '/^Blocks: block ".*" of "(project|theme)": .* - not listed$/D', $warning ) !== 1 ) === [] && $restoreWarnings !== [] && array_filter( $restoreWarnings, static fn( string $warning ): bool => str_starts_with( $warning, 'Restore: ' ) === false ) === [] && ninoWarnings() === [] );

// --- E9. A conversion that stopped and is ended; what is refused, and what is not read

$relogin = static function( string $dir ): array {

	$app = wsBoot( $dir, 'de_DE' );
	\Nino\Auth::loginUser( $app, 'themer@example.com', 'correct horse battery staple' );

	return $app;
};

// The run that ends a conversion takes no backup, so the archive it names is the one that holds the website as it was: restored, the mode is off and the templates are the wizard's
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$wasTemplates = wsTemplates( $dir );
mkdir( $dir. '/private/data/theme/current/theme.json', 0755, true );
[ $status, $stopped ] = wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
$stoppedLines = [ wsLogged( $app, 'The conversion to a theme website stopped: ' ), wsLogged( $app, 'Convert the website to a theme website' ) ];
rmdir( $dir. '/private/data/theme/current/theme.json' );
[ $status, $ended ] = wsAction( $app, 'theme/convert', [] );
check( 'a conversion that stopped after it changed a file writes a line into the activity log that says so and names the backup, and no line that says it was made', $stoppedLines === [ 1, 0 ] && wsLogged( $app, '(backup '. $stopped['params'][1]. ')' ) === 1 );
$beforeRestore = ninoWarnings();
[ $statusRestore ] = ninoCall( $app, [ \Nino\Modules\Backups\Admin::class, 'apiRestore' ], [ 'date' => $ended['backup'] ] );
$restoreWarnings = ninoWarnings();
$app = $relogin( $dir );
unset( $app['./nino/filesystem/cache'] );
clearstatcache();
$config = \Nino\Filesystem::getFileContent( $app, '/config.php', [] );
check( 'the backup a run that ends a stopped conversion names is the first one: restored, the maintenance mode is off, the templates are the wizard\'s', $ended['backup'] === $stopped['params'][1] && $ended['backupKind'] === 'first' && $statusRestore === 200
	&& ( $config['/nino/maintenance/status'] ?? false ) !== true && array_intersect_key( wsTemplates( $dir ), $wasTemplates ) === $wasTemplates );
check( '...the notes of that restore are the ones of files the conversion made', $beforeRestore === [] && array_filter( $restoreWarnings, static fn( string $warning ): bool => str_starts_with( $warning, 'Restore: ' ) === false ) === [] );

// A conversion that stopped and whose first archive is gone: with the maintenance mode on no backup is made - it would hold the mode - and nothing is changed; the offer says the archive is gone
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
mkdir( $dir. '/private/data/theme/current/theme.json', 0755, true );
[ $status, $stopped ] = wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
rmdir( $dir. '/private/data/theme/current/theme.json' );
unlink( \Nino\Modules\Backups::dir( $app ). '/'. $stopped['params'][1]. '.php' );
$wasTree = wsKept( $dir );
$wasBackups = glob( \Nino\Modules\Backups::dir( $app ). '/*.php' ) ?: [];
[ , $open ] = wsAction( $app, 'theme/open' );
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
check( 'where the first archive of a stopped conversion is gone, the offer says so, and the mode that is on keeps the run from making a backup: refused with 409, nothing changed, no archive made', $open['convert']['stopped'] === [ 'backup' => $stopped['params'][1], 'there' => false ]
	&& $status === 409 && $done['code'] === 'theme_convert_mode' && wsKept( $dir ) === $wasTree && ( glob( \Nino\Modules\Backups::dir( $app ). '/*.php' ) ?: [] ) === $wasBackups );
\Nino\Modules\Theme::maintenance( $app, false );
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
check( '...with the mode off a backup is made and the answer says that it holds what the stop left', $status === 200 && $done['backupKind'] === 'late' && $done['converted'] === true );

// A first conversion with the maintenance mode on: a backup made then would hold the mode, and a restore of it would bring the maintenance page back. It is refused before any backup, nothing is changed
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
\Nino\Modules\Theme::maintenance( $app, true );
$wasTree = wsKept( $dir );
$wasBackups = glob( \Nino\Modules\Backups::dir( $app ). '/*.php' ) ?: [];
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
check( 'a first conversion with the maintenance mode on is refused with 409 and the code theme_convert_mode_on: no backup is made, no file is written, no state is saved, the mode stays on', $status === 409 && $done['code'] === 'theme_convert_mode_on' && wsKept( $dir ) === $wasTree
	&& ( glob( \Nino\Modules\Backups::dir( $app ). '/*.php' ) ?: [] ) === $wasBackups && \Nino\Modules\Theme\States::ids( $app ) === [] && \Nino\Modules\Theme::maintenanceOn( $app ) === true && \Nino\Modules\Theme::working( $app ) === false );
\Nino\Modules\Theme::maintenance( $app, false );
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
check( '...with the mode off the same website is converted', $status === 200 && $done['converted'] === true && $done['backupKind'] === 'new' );

// A process that is killed in the middle of the templates leaves what the files say, and the panel says it: no theme website, the conversion that stopped and the backup that holds the old one
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$wasTemplates = wsTemplates( $dir );
$wasStyle = (string) file_get_contents( $dir. '/private/assets/style.css' );
$pid = pcntl_fork();

if( $pid === 0 ) {

	$laid = 0;
	$app['./nino/theme/convert/after'] = static function() use ( &$laid ): void {

		if( ++$laid === 3 )
			posix_kill( getmypid(), SIGKILL );
	};

	wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
	posix_kill( getmypid(), SIGKILL );
}

pcntl_waitpid( $pid, $status );
clearstatcache();
$app = $relogin( $dir );
[ , $open ] = wsAction( $app, 'theme/open' );
$laidNow = array_keys( array_filter( $unitTemplates, static fn( string $bytes, string $file ): bool => ( wsTemplates( $dir )[$file] ?? '' ) === $bytes, ARRAY_FILTER_USE_BOTH ) );
$archives = glob( \Nino\Modules\Backups::dir( $app ). '/*-manual.php' ) ?: [];
check( 'a conversion killed after the third template leaves three templates of the unit, the rest the wizard\'s, style.css empty, the originals in before/ and the mode on', pcntl_wifsignaled( $status ) === true && count( $laidNow ) === 3 && (string) file_get_contents( $dir. '/private/assets/style.css' ) === ''
	&& (string) file_get_contents( $dir. '/private/data/theme/before/style.css' ) === $wasStyle && is_file( $dir. '/private/data/theme/current/theme.json' ) === false && \Nino\Modules\Theme::maintenanceOn( $app ) === true );
check( '...and the panel says what is true: no theme website, a conversion that stopped, the first backup - there - and the rules of the old style.css that wait in before/', $open['theme'] === null && count( $archives ) === 1 && $open['convert']['stopped'] === [ 'backup' => basename( $archives[0], '.php' ), 'there' => true ] && $open['convert']['style'] === true );
$firstArchive = basename( $archives[0], '.php' );
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
check( 'the run that ends it takes no backup and names the first: the other templates are laid, before/ is still the wizard\'s', $status === 200 && $done['backup'] === $firstArchive && $done['backupKind'] === 'first' && ( glob( \Nino\Modules\Backups::dir( $app ). '/*-manual.php' ) ?: [] ) === $archives
	&& array_intersect_key( wsTemplates( $dir ), $unitTemplates ) === $unitTemplates && wsBytes( $dir. '/private/data/theme/before/templates' ) === array_intersect_key( $wasTemplates, wsBefore( $unitTemplates ) ) );

// The copies in before/ never follow a link out of the project
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$outside = $work. '/outside-before';
is_dir( $outside ) === true || mkdir( $outside, 0755, true );
mkdir( $dir. '/private/data/theme', 0755, true );
symlink( $outside, $dir. '/private/data/theme/before' );
$wasTree = wsKept( $dir );
[ $status, $done ] = wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
check( 'before/ that is a link is refused with the code laid and its path: nothing is written outside the project, no file of the project is changed, no state is left and the mode is off', ( $status === 409 || $status === 500 ) && $done['code'] === 'theme_laid' && $done['params'] === [ 'data/theme/before' ]
	&& wsBytes( $outside ) === [] && array_diff_key( wsKept( $dir ), [ '/private/config.php' => 1 ] ) === array_diff_key( $wasTree, [ '/private/config.php' => 1 ] ) && \Nino\Modules\Theme::states( $app ) === [] && \Nino\Modules\Theme::maintenanceOn( $app ) === false );
check( '...the answer names the backup that was made before', is_string( $done['backup'] ?? null ) === true && preg_match( '/-manual$/', $done['backup'] ) === 1 );

// The blocks that stay are named: a folder that is a link, a key that is no key of a block
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$block = static fn( string $name ): string => (string) file_get_contents( $source. '/Basis/blocks/text-narrow/'. $name );
$target = $work. '/outside-block';
is_dir( $target ) === true || mkdir( $target, 0755, true );
file_put_contents( $target. '/block.json', $block( 'block.json' ) );
file_put_contents( $target. '/block.tpl', $block( 'block.tpl' ) );
is_dir( $dir. '/private/blocks' ) === true || mkdir( $dir. '/private/blocks', 0755, true );
symlink( $target, $dir. '/private/blocks/linkdir' );

foreach( [ 'blöck', 'with space', 'Upper' ] as $key ) {

	mkdir( $dir. '/private/blocks/'. $key, 0755, true );
	file_put_contents( $dir. '/private/blocks/'. $key. '/block.json', $block( 'block.json' ) );
	file_put_contents( $dir. '/private/blocks/'. $key. '/block.tpl', $block( 'block.tpl' ) );
}

[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
$kept = array_column( $done['blocks']['kept'] ?? [], 'why', 'key' );
check( 'a block folder that is a link is named with its own reason and not read; keys that are no keys of a block are named with the reason key and not files', $status === 200 && ( $kept['linkdir'] ?? '' ) === 'link' && ( $kept['blöck'] ?? '' ) === 'key' && ( $kept['with space'] ?? '' ) === 'key' && ( $kept['Upper'] ?? '' ) === 'key'
	&& $done['blocks']['moved'] === [] && is_link( $dir. '/private/blocks/linkdir' ) === true && array_keys( wsBytes( $target ) ) === [ 'block.json', 'block.tpl' ] && file_exists( $dir. '/private/data/theme/current/blocks/linkdir' ) === false );

// A conversion that is refused after its backup says which backup was made
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$lockFile = \Nino\Filesystem::path( $app, '/data' ). '/.locks/'. sha1( \Nino\Filesystem::lockKey( $app, \Nino\Modules\Theme::LOCK ) ). '.lock';
$holder = proc_open( [ PHP_BINARY, __FILE__, '--hold', $lockFile, $signals. '/held-theme', $signals. '/let-go-theme' ], [ [ 'file', '/dev/null', 'r' ], [ 'file', '/dev/null', 'w' ], [ 'file', '/dev/null', 'w' ] ], $pipes );

for( $wait = 0; $wait < 200000 && is_file( $signals. '/held-theme' ) === false; $wait++ )
	usleep( 100 );

[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
touch( $signals. '/let-go-theme' );
proc_close( $holder );
check( 'a conversion that finds the working theme locked by another process is refused after its backup, and the answer names the backup that was made', $status === 409 && $done['code'] === 'theme_busy' && preg_match( '/-manual$/', (string) ( $done['backup'] ?? '' ) ) === 1
	&& is_file( \Nino\Modules\Backups::dir( $app ). '/'. $done['backup']. '.php' ) === true && \Nino\Modules\Theme::isTheme( $app ) === false );

// Two conversions at once, two processes: one converts, the other is refused with 409 and makes no backup of its own
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
$wasBackups = glob( \Nino\Modules\Backups::dir( $app ). '/*-manual.php' ) ?: [];
[ $near, $far ] = (array) stream_socket_pair( STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP );
$go = $signals. '/go-both';
@unlink( $go );
$pid = pcntl_fork();

if( $pid === 0 ) {

	fclose( $near );

	while( is_file( $go ) === false )
		usleep( 100 );

	[ $childStatus, $childBody ] = wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
	fwrite( $far, json_encode( [ $childStatus, $childBody['code'] ?? 'ok' ] ). "\n" );
	posix_kill( getmypid(), SIGKILL );
}

fclose( $far );
touch( $go );

[ $status, $done ] = wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
$theirs = (array) json_decode( (string) fgets( $near ), true );
pcntl_waitpid( $pid, $exit );
unlink( $go );
clearstatcache();
$app = $relogin( $dir );
$answers = [ [ $status, $done['code'] ?? 'ok' ], $theirs ];
sort( $answers );
check( 'two conversions at once: one is done (200) and the other is refused with 409 theme_converted, and the project holds one state and one new backup only', $answers === [ [ 200, 'ok' ], [ 409, 'theme_converted' ] ] && \Nino\Modules\Theme::isTheme( $app ) === true && count( \Nino\Modules\Theme::states( $app ) ) === 1
	&& count( array_diff( glob( \Nino\Modules\Backups::dir( $app ). '/*-manual.php' ) ?: [], $wasBackups ) ) === 1 );

// A refusal at the copy step is no change: the copies this run made are taken away, so the panel does not say that a conversion began, and the run that follows is a normal first one
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
mkdir( $dir. '/private/data/theme/before/templates/page-contact.tpl', 0755, true );
$wasBefore = wsBytes( $dir. '/private/data/theme/before' );
[ $status, $refused ] = wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
[ , $open ] = wsAction( $app, 'theme/open' );
check( 'a refusal at the copy step, after the first copy was made, leaves before/ as it was and says it is no conversion that stopped: the offer has no stopped, no state is left, the mode is off', $status === 500 && $refused['code'] === 'theme_laid' && $refused['params'] === [ 'data/theme/before/templates/page-contact.tpl' ]
	&& wsBytes( $dir. '/private/data/theme/before' ) === $wasBefore && is_file( $dir. '/private/data/theme/before/templates/page-home.tpl' ) === false && $open['convert']['stopped'] === null && \Nino\Modules\Theme::states( $app ) === [] && \Nino\Modules\Theme::maintenanceOn( $app ) === false );
rmdir( $dir. '/private/data/theme/before/templates/page-contact.tpl' );
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
check( '...and the run that follows makes its first backup as any run does, with the words of one', $status === 200 && $done['backupKind'] === 'new' && $done['converted'] === true );

// A state of another occasion that follows the state of a conversion ends the question: the youngest state says what is begun
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
mkdir( $dir. '/private/data/theme/current/theme.json', 0755, true );
wsAction( $app, 'theme/convert', [] );
rmdir( $dir. '/private/data/theme/current/theme.json' );
[ , $open ] = wsAction( $app, 'theme/open' );
$stoppedOffer = $open['convert']['stopped'];
\Nino\Modules\Theme\Store::under( $app, static fn(): array => \Nino\Modules\Theme\States::save( $app, 'activate', 'other' ) );
[ , $open ] = wsAction( $app, 'theme/open' );
check( 'a conversion that stopped is named by its state, and where the youngest state is of another occasion - as the pruning of the states leaves it - by the copies in before/, with no backup to name', $stoppedOffer !== null && $stoppedOffer['backup'] !== '' && $open['convert']['stopped'] === [ 'backup' => '', 'there' => false ] );

// A website that shows a theme is converted, even where the theme.json was taken away by hand
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
wsAction( $app, 'theme/convert', [] );
unlink( $dir. '/private/data/theme/current/theme.json' );
$wasBackups = glob( \Nino\Modules\Backups::dir( $app ). '/*-manual.php' ) ?: [];
$wasStates = count( \Nino\Modules\Theme::states( $app ) );
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
check( 'a conversion where the theme.json was taken away by hand and the website still shows its theme is refused with 409 theme_converted: no backup, no state', $status === 409 && $done['code'] === 'theme_converted' && ( glob( \Nino\Modules\Backups::dir( $app ). '/*-manual.php' ) ?: [] ) === $wasBackups
	&& count( \Nino\Modules\Theme::states( $app ) ) === $wasStates );

// The folders the copies go to are not links: data/theme, and before/templates, as before/ is
foreach( [ 'data/theme' => null, 'data/theme/before/templates' => 'before' ] as $name => $parent ) {

	$app = $wizardSite( $locales );
	$dir = ninoSandboxDir( $app );
	$outside = $work. '/outside-'. str_replace( '/', '-', $name );
	is_dir( $outside ) === true || mkdir( $outside, 0755, true );

	if( $parent === null ) {
		is_dir( $dir. '/private/data' ) === true || mkdir( $dir. '/private/data', 0755, true );
		symlink( $outside, $dir. '/private/'. $name );
	}
	else {
		mkdir( $dir. '/private/data/theme/before', 0755, true );
		symlink( $outside, $dir. '/private/'. $name );
	}

	$wasTemplates = wsTemplates( $dir );
	[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
	check( 'where '. $name. ' is a link the conversion is refused with the code laid and its path, and no copy and no file of the project is written: nothing outside, the templates are the wizard\'s', ( $status === 409 || $status === 500 ) && $done['code'] === 'theme_laid' && $done['params'] === [ $name ]
		&& array_keys( wsBytes( $outside ) ) === [] && array_intersect_key( wsTemplates( $dir ), $wasTemplates ) === $wasTemplates && (string) file_get_contents( $dir. '/private/assets/style.css' ) !== '' );
}

// A late backup that is refused afterwards says what it holds
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
mkdir( $dir. '/private/data/theme/current/theme.json', 0755, true );
[ $status, $stopped ] = wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
rmdir( $dir. '/private/data/theme/current/theme.json' );
unlink( \Nino\Modules\Backups::dir( $app ). '/'. $stopped['params'][1]. '.php' );
\Nino\Modules\Theme::maintenance( $app, false );
$lockFile = \Nino\Filesystem::path( $app, '/data' ). '/.locks/'. sha1( \Nino\Filesystem::lockKey( $app, \Nino\Modules\Theme::LOCK ) ). '.lock';
@unlink( $signals. '/held-late' );
@unlink( $signals. '/let-go-late' );
$holder = proc_open( [ PHP_BINARY, __FILE__, '--hold', $lockFile, $signals. '/held-late', $signals. '/let-go-late' ], [ [ 'file', '/dev/null', 'r' ], [ 'file', '/dev/null', 'w' ], [ 'file', '/dev/null', 'w' ] ], $pipes );

for( $wait = 0; $wait < 200000 && is_file( $signals. '/held-late' ) === false; $wait++ )
	usleep( 100 );

[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
touch( $signals. '/let-go-late' );
proc_close( $holder );
check( 'a conversion refused after a late backup names the backup and says that it is a late one', $status === 409 && $done['code'] === 'theme_busy' && preg_match( '/-manual$/', (string) ( $done['backup'] ?? '' ) ) === 1 && ( $done['backupKind'] ?? '' ) === 'late' );

// The state of a conversion that is not ended is not deleted, and where it is gone anyway the copies in before/ keep the conversion known
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
mkdir( $dir. '/private/data/theme/current/theme.json', 0755, true );
[ $status, $stopped ] = wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
rmdir( $dir. '/private/data/theme/current/theme.json' );
$stateId = \Nino\Modules\Theme::states( $app )[0]['id'];
[ $status, $done ] = wsAction( $app, 'theme/state-delete', [ 'id' => $stateId ] );
check( 'the state of a conversion that stopped is refused when it is to be deleted: 409 theme_convert_open, and it is still there', $status === 409 && $done['code'] === 'theme_convert_open' && \Nino\Modules\Theme::states( $app )[0]['id'] === $stateId );
\Nino\Modules\Theme\Store::under( $app, static fn(): array => [ \Nino\Modules\Theme\States::remove( $app, $stateId ) ] );
$wasBackups = glob( \Nino\Modules\Backups::dir( $app ). '/*-manual.php' ) ?: [];
$wasTree = wsKept( $dir );
[ , $open ] = wsAction( $app, 'theme/open' );
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
check( 'where the state is gone, the copies in before/ keep the conversion known - with no backup to name - and with the mode on the run is refused with convert_mode: no backup is made, nothing is changed', $open['convert']['stopped'] === [ 'backup' => '', 'there' => false ] && $status === 409 && $done['code'] === 'theme_convert_mode'
	&& ( glob( \Nino\Modules\Backups::dir( $app ). '/*-manual.php' ) ?: [] ) === $wasBackups && wsKept( $dir ) === $wasTree );
\Nino\Modules\Theme::maintenance( $app, false );
[ $status, $done ] = wsAction( $app, 'theme/convert', [] );
check( '...with the mode off the backup is made and worded as the one that holds what the stop left', $status === 200 && $done['backupKind'] === 'late' );

// A conversion that stopped before the copy: the rules are in style.css still, and the dialog says so
$app = $wizardSite( $locales );
$dir = ninoSandboxDir( $app );
mkdir( $dir. '/private/data/theme/current/theme.json', 0755, true );
wsAction( $app, 'theme/convert', [ 'maintenance' => true ] );
rmdir( $dir. '/private/data/theme/current/theme.json' );
unlink( $dir. '/private/data/theme/before/style.css' );
file_put_contents( $dir. '/private/assets/style.css', '.rule { color: red; }' );
[ , $open ] = wsAction( $app, 'theme/open' );
check( 'where a run stopped before the copy of style.css, the offer says the rules are in the style.css of the project', $open['convert']['stopped'] !== null && $open['convert']['style'] === true );

// Without a state that names the conversion, the copies in before/ say that one began: style.css alone, one template alone, or nothing
foreach( glob( $dir. '/private/data/theme/states/*' ) ?: [] as $stateDir )
	\Nino\Filesystem::removeDir( $stateDir );
$beforeDir = $dir. '/private/data/theme/before';
\Nino\Filesystem::removeDir( $beforeDir );
$began = [ 'backup' => '', 'state' => '', 'there' => false ];
check( 'with nothing in before/ and no state of the conversion, none began', \Nino\Modules\Theme\Convert::begun( $app ) === null );
mkdir( $beforeDir, 0755, true );
file_put_contents( $beforeDir. '/style.css', '.rule { color: red; }' );
check( 'a style.css alone in before/ says that a conversion began', \Nino\Modules\Theme\Convert::begun( $app ) === $began );
unlink( $beforeDir. '/style.css' );
mkdir( $beforeDir. '/templates', 0755, true );
file_put_contents( $beforeDir. '/templates/x.tpl', 'x' );
check( 'a template alone in before/ says that a conversion began', \Nino\Modules\Theme\Convert::begun( $app ) === $began );
unlink( $beforeDir. '/templates/x.tpl' );
check( 'a folder of templates without a template says none began', \Nino\Modules\Theme\Convert::begun( $app ) === null );

// Nino runs on musl on the server of its owner: what only the glibc knows is not used, in any file of the feature but its tests
$glibc = [];

foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( dirname( __DIR__ ), \FilesystemIterator::SKIP_DOTS ) ) as $file )
	if( $file->getExtension() === 'php' && str_contains( $file->getPathname(), '/tests/' ) === false && preg_match( '#GLOB_BRACE|strptime\(|setlocale\(|//TRANSLIT#', (string) file_get_contents( $file->getPathname() ) ) === 1 )
		$glibc[] = $file->getPathname();

check( 'nothing of the glibc alone is in the code of the feature: no GLOB_BRACE, no strptime(, no setlocale(, no //TRANSLIT', $glibc === [] );

$ignored = ninoWarnings();

$empty = [];
ninoDone( $empty );

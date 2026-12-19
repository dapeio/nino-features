<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-portal-head-smoke.php		The tags in the head of a page of the portal, over real requests: a package asks for the canonical address, the description and the picture of the sharing with Chrome::head(), and the head of the
 *													frame draws them. Where nothing was asked for the head is as it is without the call; every kind is drawn once with its two tags; a value is text - a bracket, a quote, a tag, a fill and a line break
 *													do not open a call or a tag -; an address that is no http(s) address is not drawn; a second request in the same process carries nothing of the first.
 *
 *	Usage: php features/CrmPortal/tests/crm-portal-head-smoke.php
 *	       NINO_ROOT=../nino php features/CrmPortal/tests/crm-portal-head-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$catalogue = dirname( __DIR__, 2 );


/**
 *	Copy a folder with what is in it
 *
 *	@param		string		$from
 *	@param		string		$to
 *
 *	@return 	void
 */
function ptCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $from, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::SELF_FIRST ) as $item ) {

		$target = $to. '/'. substr( (string) $item->getPathname(), strlen( $from ) + 1 );

		if( $item->isDir() === true )
			mkdir( $target, 0755, true );
		else {
			copy( (string) $item->getPathname(), $target );

			// A file of a bundle that is as new as the bundle is "racy": its stamp has its content in it until the next second, and the stamp in the address of the bundle changes between two requests of the same page. The copies are as old as they have to be to have a steady one
			touch( $target, 1700000000 );
		}
	}
}

/**
 *	Take a folder of the suite away with what is in it
 *
 *	@param		string		$folder
 *
 *	@return 	void
 */
function ptRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? rmdir( (string) $item->getPathname() ) : unlink( (string) $item->getPathname() );

	rmdir( $folder );
}

/**
 *	A request of a project that exists: the app data of a sandbox that is on the disk already, the way a request builds it, with the session of whoever is signed in
 *
 *	@param		string		$sandbox							The directory of the project
 *	@param		array|null	$session						What the session holds; null for a visitor
 *	@param		array 		$set									What the request has before the modules are initialised
 *
 *	@return 	array
 */
function ptRequest( string $sandbox, ?array $session = null, array $set = [] ): array {

	$_SESSION = $session ?? [];

	$appData = [ './nino/uid' => $sandbox ];
	\Nino\AppData::prepare( $appData );
	$appData['./nino/filesystem/path']				= $sandbox;
	$appData['./nino/filesystem/configpath']	= $sandbox. '/private';
	$appData['./nino/filesystem/contentpath']	= $sandbox. '/private';
	$appData['./nino/filesystem/publicpath']	= $sandbox. '/public';
	$appData['./nino/locales/current']				= 'de_DE';
	$appData['/nino/locales/native']					= 'de_DE';
	$appData['/nino/locales/available']				= [ 'de_DE', 'en_US' ];
	$appData['/nino/dir']											= '';
	$config																		= (array) \Nino\Filesystem::getFileContent( $appData, '/config.php', [] );
	$appData['/nino/modules']									= (array) ( $config['/nino/modules'] ?? [] );
	$appData['/nino/auth/user']								= (array) ( $config['/nino/auth/user'] ?? [] );
	$appData['/nino/features']								= (array) ( $config['/nino/features'] ?? [] );
	$appData['/nino/http/routes']							= (array) ( $config['/nino/http/routes'] ?? $appData['/nino/http/routes'] ?? [] );
	$appData['./nino/test/sandbox']						= $sandbox;
	$appData																	= $set + ( $GLOBALS['ptSet'] ?? [] ) + $appData;

	// The modules of the kernel that draw a page are on, after the ones the features brought
	foreach( (array) ( $GLOBALS['ptModules'] ?? [] ) as $module )
		if( in_array( $module, $appData['/nino/modules'], true ) === false )
			$appData['/nino/modules'][] = $module;

	\Nino\Html::init( $appData );
	\Nino\Html::addFills( $appData, [ '[[/project/website/general/url]]' => 'example.org', '[[/project/company/contact/email]]' => 'owner@example.org', '[[/project/company/general/name]]' => 'Example Studio', '[[/module/localepicker/menu/title]]' => 'Language', '[[/_nino/webpage/portal/probe/name]]' => 'Probe', '[[/_nino/webpage/portal/dotfail/name]]' => 'Dotfail', '[[/_nino/webpage/portal/hidden/name]]' => 'Hidden' ], '*' );
	\Nino\Csrf::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Callbacks::registerCallback( $appData, \Nino\Mail::TRANSPORT, static function( array &$appData, array &$mail ): void {

		$GLOBALS['ptMails'][] = $mail;
		$mail['sent'] = true;
	} );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );

	return $appData;
}

/**
 *	A question to the project, asked inside a request of its own: the callable is given the app data and its answer comes back
 *
 *	@param		string		$where
 *	@param		callable	$ask
 *
 *	@return 	mixed
 */
function ptAsk( string $where, callable $ask ): mixed {

	$a = ptRequest( $where );

	return $ask( $a );
}

$features = sys_get_temp_dir(). '/nino-crm-portal-head-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static function() use ( $features ): void {
	ptRemove( $features );
} );

foreach( [ 'Basis', 'Crm', 'Members', 'CrmPortal' ] as $name )
	ptCopy( $catalogue. '/'. $name, $features. '/'. $name );

// The copy of the package gets one more style in its list, for the role brand, so that a request can show the bar of the browser of that role (no sheet: the row needs no file)
$chromeCopy = (string) file_get_contents( $features. '/CrmPortal/Chrome/Chrome.php' );
$chromeProbe = str_replace( "'standard' => [ 'sheet' => false, 'bar' => 'page' ],", "'standard' => [ 'sheet' => false, 'bar' => 'page' ],\n\t\t\t'probe-brand' => [ 'sheet' => false, 'bar' => 'brand' ],", $chromeCopy );
$chromeProbe !== $chromeCopy || exit( "crm-portal-head-smoke.php cannot put its row into the list of the styles\n" );
file_put_contents( $features. '/CrmPortal/Chrome/Chrome.php', $chromeProbe );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-portal-head-smoke.php names its own features directory: NINO_FEATURES_DIR is defined already\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

date_default_timezone_set( 'UTC' );

$GLOBALS['ptMails'] = [];

// The modules of the kernel that draw a page: the scaffold, the bundles, the token, the language picker
$GLOBALS['ptModules'] = [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Localepicker', '\\Nino\\Modules\\Navigation' ];

/**
 *	A page of the portal for a visitor, drawn the way the kernel draws it; $ask is given the app data before the request is made, as a package is when its route runs
 *
 *	@param		string		$where
 *	@param		string		$uri
 *	@param		callable|null	$ask
 *	@param		array|null	$session				The session of an earlier request, which this request carries
 *
 *	@return 	array											[ status, body ]
 */
function hdPage( string $where, string $uri, ?callable $ask = null, ?array $session = null ): array {

	$a = ptRequest( $where, $session );

	if( $ask !== null )
		$ask( $a );

	$request = \Nino\request( $a, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'Smoke/1.0 (Test)' ] );

	return [ (int) $request['/nino/http/response']['statusCode'], (string) ( $request['/nino/http/response']['body'] ?? '' ) ];
}

/**
 *	The part of a page from its first tag to the end of the head
 *
 *	@param		string		$html
 *
 *	@return 	string
 */
function hdHead( string $html ): string {

	return (string) strstr( (string) strstr( $html, '<head>', true ) === '' ? $html : $html, '</head>', true );
}

/**
 *	A page with what changes with every request - the tokens - left out, so that two answers can be compared byte for byte
 *
 *	@param		string		$html
 *
 *	@return 	string
 */
function hdSteady( string $html ): string {

	return (string) preg_replace( '~(?<=["=])[A-Za-z0-9_-]{32,}(?=["&])~', 'TOKEN', $html );
}

$project = ninoSandbox( 'portal-head' );
$GLOBALS['ptSandboxes'][] = ninoSandboxDir( $project );

foreach( [ 'basis', 'crm', 'members', 'crm-portal' ] as $key )
	\Nino\Features::activate( $project, $key );

$where = ninoSandboxDir( $project );
$pages = [ '/portal', '/portal/datenschutz', '/portal/projekte', '/portal/meine-daten' ];
$esc = static fn( string $text ): string => strtr( htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ), [ '[' => '&#91;' ] );
$tagsOf = static fn( string $html ): int => preg_match_all( '~<link rel="canonical"|property="og:|name="twitter:|name="description"~', $html );

// --- Nothing asked for -------------------------------------------------------------------------------------------------------

$plain = [];

foreach( $pages as $uri ) {

	[ $status, $html ] = hdPage( $where, $uri );
	$plain[$uri] = $html;
	check( 'the page '. $uri. ' of the portal is drawn with its frame and no tag of the sharing', in_array( $status, [ 200, 303 ], true ) === true && str_contains( $html, '</head>' ) === true && $tagsOf( $html ) === 0 );
}

// The frame without the call: the head of the same page as the frame of a project that never had a place for it draws it
$frame = ptAsk( $where, static fn( array &$a ): string => \Nino\Filesystem::path( $a, '/templates/portal-header.tpl' ) );
$source = (string) file_get_contents( $frame );
check( 'the frame of the portal calls the tags right before the end of the head', substr_count( $source, "\t[template /templates/portal/call-tags]</head>" ) === 1 );
file_put_contents( $frame, str_replace( "\t[template /templates/portal/call-tags]</head>", "\t</head>", $source ) );
clearstatcache();

foreach( $pages as $uri )
	check( 'with nothing asked for the page '. $uri. ' is byte for byte the page of a frame without the call', hdSteady( hdPage( $where, $uri )[1] ) === hdSteady( $plain[$uri] ) );

file_put_contents( $frame, $source );
clearstatcache();

// --- Every kind, once, in its place -------------------------------------------------------------------------------------------

$all = static function( array &$a ): void {

	\Nino\Modules\CrmPortal\Chrome::head( $a, 'image', 'https://example.org/banner.png' );
	\Nino\Modules\CrmPortal\Chrome::head( $a, 'description', 'A short text' );
	\Nino\Modules\CrmPortal\Chrome::head( $a, 'canonical', 'https://example.org/events/abc?x=1&y=2' );
};

foreach( $pages as $uri ) {

	[ , $html ] = hdPage( $where, $uri, $all );
	$head = hdHead( $html );
	check( 'the page '. $uri. ' has the six tags once each, in the head, in the order of the kinds: the canonical address, the description and the picture', substr_count( $html, '<link rel="canonical"' ) === 1 && substr_count( $html, 'property="og:url"' ) === 1 && substr_count( $html, 'name="description"' ) === 1 && substr_count( $html, 'property="og:description"' ) === 1 && substr_count( $html, 'property="og:image"' ) === 1 && substr_count( $html, 'name="twitter:image"' ) === 1 && str_ends_with( $head, '<link rel="canonical" href="https://example.org/events/abc?x=1&amp;y=2"><meta property="og:url" content="https://example.org/events/abc?x=1&amp;y=2"><meta name="description" content="A short text"><meta property="og:description" content="A short text"><meta property="og:image" content="https://example.org/banner.png"><meta name="twitter:image" content="https://example.org/banner.png">' ) );
}

$only = [ 'canonical' => '<link rel="canonical"', 'description' => '<meta name="description"', 'image' => '<meta property="og:image"' ];

foreach( $only as $kind => $needle ) {

	$value = $kind === 'description' ? 'Only a text' : 'https://example.org/only-'. $kind;
	$html = hdPage( $where, '/portal/datenschutz', static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Chrome::head( $a, $kind, $value ) )[1];
	check( 'a request that asks for the kind '. $kind. ' only draws its two tags', substr_count( $html, $needle ) === 1 && $tagsOf( $html ) === 2 && substr_count( $html, $value ) === 2 );
}

check( 'a kind taken back with an empty value is not drawn, and the others stay', $tagsOf( hdPage( $where, '/portal/datenschutz', static function( array &$a ): void {

	\Nino\Modules\CrmPortal\Chrome::head( $a, 'canonical', 'https://example.org/one' );
	\Nino\Modules\CrmPortal\Chrome::head( $a, 'description', 'Text' );
	\Nino\Modules\CrmPortal\Chrome::head( $a, 'canonical', '' );
} )[1] ) === 2 );
check( 'a later value of a kind replaces the earlier one', substr_count( hdPage( $where, '/portal/datenschutz', static function( array &$a ): void {

	\Nino\Modules\CrmPortal\Chrome::head( $a, 'description', 'First' );
	\Nino\Modules\CrmPortal\Chrome::head( $a, 'description', 'Second' );
} )[1], 'content="Second"' ) === 2 );

// --- A value is text -------------------------------------------------------------------------------------------------------------

$text = "A \"quote\" <b>tag</b> [x] [[/project/company/general/name]] {{n}} ]] [crm-portal-bar] [template /templates/portal/call-bar]\nline two";
$address = 'https://example.org/a"b<c>[d]{{e}}[[/project/company/general/name]]?q=[crm-portal-bar]&r=1';
$html = hdPage( $where, '/portal/datenschutz', static function( array &$a ) use ( $text, $address ): void {

	\Nino\Modules\CrmPortal\Chrome::head( $a, 'description', $text );
	\Nino\Modules\CrmPortal\Chrome::head( $a, 'canonical', $address );
	\Nino\Modules\CrmPortal\Chrome::head( $a, 'image', $address );
} )[1];
check( 'a description with a quote, a tag, a bracket, a fill, a double brace, a shortcode and a line break arrives as that text, twice, and opens nothing', substr_count( $html, 'content="'. $esc( $text ). '"' ) === 2 );
check( 'an address with a quote, a tag, a bracket, a fill and a shortcode arrives as that text in the three places it is drawn and opens nothing', substr_count( $html, $esc( $address ) ) === 4 && substr_count( $html, 'class="crm-nav' ) === substr_count( hdPage( $where, '/portal/datenschutz' )[1], 'class="crm-nav' ) );
check( 'what a value holds is no tag of the page: the head has no element but the six', $tagsOf( $html ) === 6 && substr_count( hdHead( $html ), '<b>' ) === 0 );

// --- An address is an http(s) address ---------------------------------------------------------------------------------------

$refused = [ 'javascript:alert(1)', 'JaVaScRiPt:alert(1)', 'data:text/html,<b>', '//example.org/x', '/relative', 'ftp://example.org/x', ' https://example.org/x', "https://example.org/x\nSet-Cookie: a=b", "https://example.org/\x00x", 'https://', 'example.org', "https://example.org/\x7fx", "https://example.org/x\x7f", "https://example.org/\x1bx", "https://example.org/\x1b[31mx", "https://example.org/\x00\x1b\x7f" ];

foreach( [ 'canonical', 'image' ] as $kind ) {

	$answers = [];
	$html = hdPage( $where, '/portal/datenschutz', static function( array &$a ) use ( $kind, $refused, &$answers ): void {

		foreach( $refused as $value )
			$answers[] = \Nino\Modules\CrmPortal\Chrome::head( $a, $kind, $value );
	} )[1];
	check( 'the kind '. $kind. ' refuses every address that is no http(s) address, answers false and draws nothing', in_array( true, $answers, true ) === false && count( $answers ) === count( $refused ) && $tagsOf( $html ) === 0 && str_contains( $html, 'javascript:' ) === false );
}

$answers = [];
$html = hdPage( $where, '/portal/datenschutz', static function( array &$a ) use ( &$answers ): void {

	\Nino\Modules\CrmPortal\Chrome::head( $a, 'canonical', 'https://example.org/kept' );
	$answers = [ \Nino\Modules\CrmPortal\Chrome::head( $a, 'canonical', 'javascript:alert(1)' ), \Nino\Modules\CrmPortal\Chrome::head( $a, 'og', 'https://example.org/x' ), \Nino\Modules\CrmPortal\Chrome::head( $a, 'canonical', 'HTTP://example.org/upper' ) === true ];
} )[1];
check( 'a refused address leaves the value held before it, an unknown kind is refused and the scheme is read in any case', $answers === [ false, false, true ] && str_contains( $html, 'href="HTTP://example.org/upper"' ) === true && $tagsOf( $html ) === 2 );
check( 'a description that reads like an address is text and is drawn as it is', substr_count( hdPage( $where, '/portal/datenschutz', static fn( array &$a ): bool => \Nino\Modules\CrmPortal\Chrome::head( $a, 'description', 'javascript:alert(1)' ) )[1], 'content="javascript:alert(1)"' ) === 2 );

// --- Nothing is carried over ------------------------------------------------------------------------------------------------

hdPage( $where, '/portal/datenschutz', $all );
$after = hdPage( $where, '/portal/datenschutz' )[1];
check( 'a request after one that asked for every kind, in the same process, draws no tag and is the page that nothing was asked for', $tagsOf( $after ) === 0 && hdSteady( $after ) === hdSteady( $plain['/portal/datenschutz'] ) );

// The session of the first request goes with the second: what a request asked for is held by that request only
hdPage( $where, '/portal/datenschutz', $all );
$session = $_SESSION;
[ , $next ] = hdPage( $where, '/portal/projekte', null, $session );
check( 'a request that carries the session of one that asked for every kind draws no tag on another page and is the page that nothing was asked for', $tagsOf( $next ) === 0 && hdSteady( $next ) === hdSteady( $plain['/portal/projekte'] ) );

// --- A style changes the bundle and nothing of the markup ------------------------------------------------------------------

$styleStore = static fn( string $value ): mixed => ptAsk( $where, static function( array &$a ) use ( $value ): mixed {

	$stored = \Nino\Modules\Crm\Settings::set( $a, 'portal_style', $value );
	\Nino\Modules\Crm\Db::close( $a );

	return $stored;
} );
$bundleOf = static fn( string $html ): string => (string) preg_replace( '~(/\.cache/crm-portal\.css\?v=)[0-9a-f]+~', '$1V', $html );
$addressOf = static fn( string $html ): string => preg_match( '~/\.cache/crm-portal\.css\?v=([0-9a-f]+)~', $html, $address ) === 1 ? $address[1] : '';
$barless = static fn( string $html ): string => (string) preg_replace( '~<meta name="theme-color"[^>]*>~', '', $html );
$barsOf = static fn( string $html ): array => preg_match_all( '~<meta name="theme-color" content="(#[0-9a-f]{6})"~', $html, $found ) > 0 ? $found[1] : [];
$colours = ptAsk( $where, static fn( array &$a ): array => \Nino\Modules\Crm\Surface\Icons::colours( $a ) );
$styled = [];
$bars = [];

foreach( \Nino\Modules\CrmPortal\Chrome::STYLES as $key => $style ) {

	$styleStore( $key );
	$styled[$key] = true;
	$want = \Nino\Modules\CrmPortal\Chrome::STYLES[$key]['bar'] === 'brand' ? [ $colours['brand'], $colours['brand'] ] : [ $colours['light'], $colours['dark'] ];
	$bars[$key] = true;

	foreach( $pages as $uri ) {

		$html = hdPage( $where, $uri )[1];
		$styled[$key] = $styled[$key] && $addressOf( $plain[$uri] ) !== '' && hdSteady( $barless( $bundleOf( $html ) ) ) === hdSteady( $barless( $bundleOf( $plain[$uri] ) ) )
			&& ( $style['sheet'] === true ? $addressOf( $html ) !== $addressOf( $plain[$uri] ) : $addressOf( $html ) === $addressOf( $plain[$uri] ) );
		$bars[$key] = $bars[$key] && $barsOf( $html ) === $want;
	}
}

check( 'a style leaves the page as it is but the address of the bundle, and only where it has a sheet, and the bar of the browser', $styled !== [] && in_array( false, $styled, true ) === false );
check( 'the head of a page of each style draws the bar of the browser in the role of the style: the grounds of the page for the role page and the brand in both schemes for the role brand, and a style of each role is in the list',
	$bars !== [] && in_array( false, $bars, true ) === false && array_values( array_unique( array_column( \Nino\Modules\CrmPortal\Chrome::STYLES, 'bar' ) ) ) === [ 'page', 'brand' ] && $colours['brand'] !== $colours['light'] );
$styleStore( \Nino\Modules\CrmPortal\Chrome::STYLE_STANDARD );

ninoDone( ptRequest( $where ) );

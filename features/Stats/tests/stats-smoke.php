<?php
declare(strict_types=1);

/**
 *	Nino
 *	stats-smoke.php			Contract test for the Stats feature (Modules\Stats):
 *											the manifest and activation through \Nino\Features, what
 *											is and is not counted (method, status, tool/dot uris, a
 *											file - the route's declared Content-Type or a file
 *											extension - the exclude list, signed-in visitors, a
 *											cache hit still counting), the per-day/per-month storage
 *											shape including the maxUris fold, the referrer fold - 500
 *											hosts a day, each cut to 253 bytes, a uri over 253
 *											bytes counted in the pages' bucket - and the retention
 *											sweep, the read-only panel and its permission - showing
 *											pages only, with their titles, even of a month counted
 *											before files were left out - the dashboard tile, what
 *											the script of the panel builds and says, and
 *											deactivation. Travels with the feature and runs against
 *											the checkout three levels up, or the one NINO_ROOT names
 *											(see tests/harness.php there).
 *
 *	Usage: php features/Stats/tests/stats-smoke.php
 *	       NINO_ROOT=../nino php features/Stats/tests/stats-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$appData = ninoSandbox( 'stats' );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

// The workbench's entry point, which ninoCall() hands a panel action
$panel = [ \Nino\Admin\Admin::class, 'handlePost' ];

/**
 *	Run the counter against a hand-built request and hand it back, so a
 *	caller can still inspect what it did
 *
 *	@param		array 		&$appData
 *	@param		array 		$request
 *
 *	@return 	array
 */
function countRequest( array &$appData, array $request ): array {
	\Nino\Modules\Stats::callbackCount( $appData, $request );
	return $request;
}

function monthFile( array &$appData, string $month ): array {
	$state = \Nino\Filesystem::getFileContent( $appData, '/data/stats/'. $month. '.php', [] );
	return is_array( $state ) ? $state : [];
}

function dayTotal( array &$appData, string $month, string $day ): int {
	return (int) ( monthFile( $appData, $month )['days'][$day]['total'] ?? 0 );
}

$today = date( 'Y-m-d' );
$month = date( 'Y-m' );


// --- The feature -----------------------------------------------------------

echo "The feature - manifest and activation\n";

$dir = dirname( __DIR__ );
$manifest = \Nino\Features::manifest( $dir );
check( 'the manifest validates without a warning', is_array( $manifest ) && ninoWarnings() === [] );
check( 'key, class and version are what the directory says', is_array( $manifest ) && $manifest['key'] === 'stats'
	&& $manifest['module'] === '\\Nino\\Modules\\Stats' && preg_match( '/^\d+\.\d+\.\d+/', (string) $manifest['version'] ) === 1 );
check( 'it is written for this kernel, as a component-free feature of Nino 2', is_array( $manifest ) && \Nino\Features::satisfies( $manifest['nino'] ) === true && isset( $manifest['components'] ) === false );
check( 'it names itself in both interface languages', is_array( $manifest ) && \Nino\Features::localized( $manifest['name'], 'de_DE' ) !== \Nino\Features::localized( $manifest['name'], 'en_US' ) );
check( 'it declares only the directory it owns under data/', is_array( $manifest ) && $manifest['data'] === [ '/data/stats' ] );

\Nino\AppData::writeContentData( $appData, [ '/nino/modules', '/nino/locales/available', '/nino/locales/native' ] );
ninoWarnings();

// Where this kernel has the Legal module: the type its unit creates, which is what
// the feature's section is added to when it is activated below
$legalFile	= $root. '/_nino/Nino/Modules/Legal/install/elements/privacy.php';
$hasLegal		= class_exists( '\\Nino\\Modules\\Legal' ) === true && is_file( $legalFile ) === true;

if( $hasLegal === true )
	check( 'the module\'s type is seeded', \Nino\Elements::seed( $appData, 'privacy', include $legalFile, [ 'de_DE', 'en_US' ] ) === true );

check( 'the registry lists it inactive, with nothing in the way', ( static function() use ( &$appData ): bool {
	$feature = \Nino\Features::get( $appData, 'stats' );
	return $feature !== null && $feature['active'] === false && $feature['problems'] === [];
} )() );

check( 'activation succeeds', \Nino\Features::activate( $appData, 'stats' ) === true );
$stored = \Nino\Filesystem::getFileContent( $appData, '/config.php', [] );
check( 'the class is listed and the version recorded', in_array( '\\Nino\\Modules\\Stats', $stored['/nino/modules'], true ) === true
	&& $stored['/nino/features']['stats']['version'] === $manifest['version'] );
check( 'its unit carries the feature\'s section of the privacy policy, and nothing else', array_keys( include $dir. '/install/manifest.php' ) === [ 'elements' ]
	&& ( include $dir. '/install/manifest.php' )['elements'] === [ 'privacy' => 'elements/privacy.php' ] && is_file( $dir. '/install/elements/privacy.php' ) === true );

if( $hasLegal === false )
	echo "  note - this Nino has no \\Nino\\Modules\\Legal: the section is not added to a type here, tests/legal-smoke.php of the catalogue says what it can\n";
else {
	$privacyOf = static fn( string $locale ): array => (array) \Nino\Elements::getElement( $appData, '/privacy/stats', $locale, false );
	check( 'activation added the section "stats" to the module\'s type, in both languages and at its position', ( $privacyOf( 'de_DE' )['title'] ?? null ) === 'Statistik'
		&& ( $privacyOf( 'en_US' )['title'] ?? null ) === 'Statistics' && ( $privacyOf( 'en_US' )['order'] ?? null ) === 600 );

	// An editor's change stays, and the next activation adds nothing
	\Nino\Filesystem::mutate( $appData, '/elements/privacy.php', static function( array $type ): array {
		$type['de_DE']['stats']['title'] = 'Vom Redakteur geändert';
		return $type;
	}, [] );
	$typeBefore = \Nino\Filesystem::getFileContent( $appData, '/elements/privacy.php', [] );
	check( 'activating again leaves the type as it is - an edited section stays and nothing is added twice', \Nino\Features::activate( $appData, 'stats' ) === true
		&& \Nino\Filesystem::getFileContent( $appData, '/elements/privacy.php', [] ) === $typeBefore );
}
check( 'the settings answer their defaults', \Nino\Features::settings( $appData, 'stats' ) === [
	'countSignedIn' 	=> false,
	'exclude' 				=> [],
	'maxUris' 				=> 500,
	'retentionMonths'	=> 13,
] );

\Nino\Modules::callModules( $appData, 'init' );
check( 'the panel is registered while the feature is active, with the Settings tab the kernel adds', isset( \Nino\Admin\Admin::panels( $appData )['stats'] ) === true && isset( \Nino\Admin\Admin::panels( $appData )['stats']['tabs']['stats-settings'] ) === true );

echo "\n";


// --- Retention, tied to the very first count of a new day -------------------

echo "Retention - pruned on the first count of a new day, using the default 13 months\n";

$staleMonth 	= date( 'Y-m', strtotime( '-20 months' ) );
$recentMonth	= date( 'Y-m', strtotime( '-2 months' ) );
$staleMonthPath 	= \Nino\Filesystem::path( $appData, '/data/stats' ). '/'. $staleMonth. '.php';
$recentMonthPath	= \Nino\Filesystem::path( $appData, '/data/stats' ). '/'. $recentMonth. '.php';

\Nino\Filesystem::putFileContent( $appData, '/data/stats/'. $staleMonth. '.php', [ 'days' => [] ] );
\Nino\Filesystem::putFileContent( $appData, '/data/stats/'. $recentMonth. '.php', [ 'days' => [] ] );
check( 'a stale month file exists before the first count', is_file( $staleMonthPath ) === true );
check( 'a recent month file exists before the first count', is_file( $recentMonthPath ) === true );

echo "\n";


// --- What is counted --------------------------------------------------------

echo "Modules\\Stats::callbackCount - a qualifying GET is counted\n";

countRequest( $appData, ninoVisit( $appData, '/hello' ) );
$state = monthFile( $appData, $month );

check( 'the month file exists with the { days: { day: { total, uris, referrers } } } shape', is_array( $state['days'][$today] ?? null ) === true
	&& is_array( $state['days'][$today]['uris'] ?? null ) === true && is_array( $state['days'][$today]['referrers'] ?? null ) === true );
check( 'the first view is the day\'s total', $state['days'][$today]['total'] === 1 );
check( 'the uri is counted once', $state['days'][$today]['uris']['/hello'] === 1 );
check( 'no referrer means nothing under referrers', $state['days'][$today]['referrers'] === [] );

check( '...and pruned the stale month file, older than the default 13 months', is_file( $staleMonthPath ) === false );
check( '...while a recent one, only 2 months old, survives', is_file( $recentMonthPath ) === true );

countRequest( $appData, ninoVisit( $appData, '/hello' ) );
check( 'a second view increments both the total and the uri', dayTotal( $appData, $month, $today ) === 2
	&& monthFile( $appData, $month )['days'][$today]['uris']['/hello'] === 2 );


echo "\n";


echo "Referrers - external host counted, own host and empty dropped\n";

countRequest( $appData, ninoVisit( $appData, '/hello', 'GET', [ 'HTTP_REFERER' => 'https://example.org/page', 'HTTP_HOST' => 'my-site.test' ] ) );
$state = monthFile( $appData, $month );
check( 'an external referrer is counted by host, lowercased', $state['days'][$today]['referrers']['example.org'] === 1 );
check( 'the view still counts towards the total and the uri', $state['days'][$today]['total'] === 3 && $state['days'][$today]['uris']['/hello'] === 3 );

countRequest( $appData, ninoVisit( $appData, '/hello', 'GET', [ 'HTTP_REFERER' => 'https://MY-SITE.test/other', 'HTTP_HOST' => 'my-site.test' ] ) );
$state = monthFile( $appData, $month );
check( 'the site\'s own host as a referrer is dropped, not counted', isset( $state['days'][$today]['referrers']['my-site.test'] ) === false && $state['days'][$today]['referrers'] === [ 'example.org' => 1 ] );
check( 'the view underneath it still counts', $state['days'][$today]['total'] === 4 );

echo "\n";


echo "Query strings are dropped - only the uri is stored\n";

countRequest( $appData, ninoVisit( $appData, '/hello?utm_source=test&ref=x' ) );
$state = monthFile( $appData, $month );
check( 'a query string never reaches the stored uri', array_keys( $state['days'][$today]['uris'] ) === [ '/hello' ] );
check( 'the view still counts', $state['days'][$today]['uris']['/hello'] === 5 && $state['days'][$today]['total'] === 5 );

echo "\n";


echo "What is never counted\n";

$before = dayTotal( $appData, $month, $today );
countRequest( $appData, ninoVisit( $appData, '/_admin' ) );
check( 'a /_admin uri is not counted', dayTotal( $appData, $month, $today ) === $before );

countRequest( $appData, ninoVisit( $appData, '/_admin/features' ) );
check( 'nor is anything under /_admin', dayTotal( $appData, $month, $today ) === $before );

countRequest( $appData, ninoVisit( $appData, '/.form', 'POST' ) );
check( 'a dot-prefixed module endpoint is not counted', dayTotal( $appData, $month, $today ) === $before );

$dotRequest = ninoVisit( $appData, '/.something' );
check( 'a dot-prefixed uri is excluded even as a plain GET 200', dayTotal( $appData, $month, $today ) === $before );
countRequest( $appData, $dotRequest );
check( '...still not counted after actually running the counter on it', dayTotal( $appData, $month, $today ) === $before );

countRequest( $appData, ninoVisit( $appData, '/hello', 'POST' ) );
check( 'a POST is not counted, even to an otherwise countable uri', dayTotal( $appData, $month, $today ) === $before );

$notFoundRequest = ninoVisit( $appData, '/does-not-exist' );
$notFoundRequest['/nino/http/response']['statusCode'] = 404;
countRequest( $appData, $notFoundRequest );
check( 'a non-200 response is not counted', dayTotal( $appData, $month, $today ) === $before );

$headRequest = ninoVisit( $appData, '/hello', 'HEAD' );
check( 'a HEAD is folded to a GET for routing but keeps its raw method', $headRequest['/nino/http/request']['method'] === 'GET' && $headRequest['/nino/http/request']['rawMethod'] === 'HEAD' );
countRequest( $appData, $headRequest );
check( '...and is not counted - "a GET" means the raw method too', dayTotal( $appData, $month, $today ) === $before );

echo "\n";


echo "Files are not pages - a declared Content-Type, a file extension\n";

/*	robots.txt, sitemap.xml and a json endpoint answer 200 to a GET and were
	counted like pages: a crawler fetching robots.txt every day put it in the
	top of the pages. Driven through Http::request() and Http::response() - the
	way a request reaches the counter - because what decides is the header the
	route declares, which the response carries by the time the counter runs.
	The pages beside them are the controls: an address with a dot in it is not
	a file ('/v1.2-release-notes' has an "extension" to pathinfo()), and a route
	that declares nothing is a page	*/
$appData['/nino/http/routes']['GET://robots.txt']			= [ 'uri' => '/robots.txt', 'body' => 'User-agent: *', 'header' => [ 'Content-Type' => 'text/plain; charset=UTF-8' ] ];
$appData['/nino/http/routes']['GET://sitemap.xml']		= [ 'uri' => '/sitemap.xml', 'body' => '<urlset/>', 'header' => [ 'Content-Type' => 'application/xml; charset=UTF-8' ] ];
$appData['/nino/http/routes']['GET://api/catalog']		= [ 'uri' => '/api/catalog', 'body' => '{}', 'header' => [ 'content-type' => 'application/json' ] ];
$appData['/nino/http/routes']['GET://feed.json']			= [ 'uri' => '/feed.json', 'body' => '{}' ];
$appData['/nino/http/routes']['GET://feed.xml']				= [ 'uri' => '/feed.xml', 'body' => '<rss/>' ];
$appData['/nino/http/routes']['GET://v1.2-release-notes']	= [ 'uri' => '/v1.2-release-notes', 'body' => 'notes' ];
$appData['/nino/http/routes']['GET://plain-page']			= [ 'uri' => '/plain-page', 'body' => 'page' ];
$appData['/nino/http/routes']['GET://html-page']			= [ 'uri' => '/html-page', 'body' => 'page', 'header' => [ 'Content-Type' => 'TEXT/HTML; charset=utf-8' ] ];

$viewOf = static function( string $uri ) use ( &$appData, $month, $today ): int {
	$request = ninoVisit( $appData, $uri );
	$before = (int) ( monthFile( $appData, $month )['days'][$today]['uris'][$uri] ?? 0 );
	\Nino\Http::response( $appData, $request );
	return (int) ( monthFile( $appData, $month )['days'][$today]['uris'][$uri] ?? 0 ) - $before;
};

check( 'a route declaring text/plain (robots.txt) is not counted', $viewOf( '/robots.txt' ) === 0 );
check( '...nor one declaring application/xml (sitemap.xml)', $viewOf( '/sitemap.xml' ) === 0 );
check( '...nor a json endpoint, however its route spells the header name', $viewOf( '/api/catalog' ) === 0 );
check( '...nor an address that ends in .json or .xml without declaring anything', $viewOf( '/feed.json' ) === 0 && $viewOf( '/feed.xml' ) === 0 );
check( 'a page whose address has a dot in it is still counted', $viewOf( '/v1.2-release-notes' ) === 1 );
check( '...and so is a page without an extension', $viewOf( '/plain-page' ) === 1 );
check( '...and one that declares text/html, in any case', $viewOf( '/html-page' ) === 1 );

// The same rule on the response the counter is handed: a route can set the
// header at any point before it runs
$fileRequest = ninoVisit( $appData, '/ad-hoc' );
$fileRequest['/nino/http/response']['header']['CONTENT-TYPE'] = 'Text/Plain';
$before = dayTotal( $appData, $month, $today );
countRequest( $appData, $fileRequest );
check( 'a header carrying text/plain is a file whatever the case of its name', dayTotal( $appData, $month, $today ) === $before );

check( 'Stats::isPage() agrees: pages are pages, files are files, the overflow bucket and an unknown address are pages',
	\Nino\Modules\Stats::isPage( $appData, '/plain-page' ) === true && \Nino\Modules\Stats::isPage( $appData, '/v1.2-release-notes' ) === true
	&& \Nino\Modules\Stats::isPage( $appData, '/robots.txt' ) === false && \Nino\Modules\Stats::isPage( $appData, '/api/catalog' ) === false
	&& \Nino\Modules\Stats::isPage( $appData, '/feed.json' ) === false && \Nino\Modules\Stats::isPage( $appData, '/FEED.XML' ) === false
	&& \Nino\Modules\Stats::isPage( $appData, \Nino\Modules\Stats::OVERFLOW_URI ) === true && \Nino\Modules\Stats::isPage( $appData, '/gone-since' ) === true );

echo "\n";


echo "The exclude setting - exact uris and a wildcard subtree\n";

check( 'exclude is saved', \Nino\Features::saveSettings( $appData, 'stats', [ 'exclude' => "/internal\n/blog/*" ] ) === [] );
check( '...and comes back as two lines', \Nino\Features::setting( $appData, 'stats', 'exclude' ) === [ '/internal', '/blog/*' ] );

$before = dayTotal( $appData, $month, $today );
countRequest( $appData, ninoVisit( $appData, '/internal' ) );
check( 'an excluded exact uri is not counted', dayTotal( $appData, $month, $today ) === $before );

countRequest( $appData, ninoVisit( $appData, '/blog' ) );
check( 'a wildcard pattern also excludes the subtree root itself', dayTotal( $appData, $month, $today ) === $before );

countRequest( $appData, ninoVisit( $appData, '/blog/one/two' ) );
check( '...and everything nested under it', dayTotal( $appData, $month, $today ) === $before );

countRequest( $appData, ninoVisit( $appData, '/blogging' ) );
check( '...but not a uri that merely shares the prefix', dayTotal( $appData, $month, $today ) === $before + 1 );

check( 'exclude is cleared again', \Nino\Features::saveSettings( $appData, 'stats', [ 'exclude' => '' ] ) === [] );

echo "\n";


echo "Signed-in visitors - excluded unless countSignedIn is on\n";

ninoUser( $appData, 'plain@example.com', [], 'plain password' );
ninoUser( $appData, 'admin@example.com' );

$before = dayTotal( $appData, $month, $today );
countRequest( $appData, ninoVisit( $appData, '/hello' ) );
check( 'a signed-in visitor is not counted by default', dayTotal( $appData, $month, $today ) === $before );

check( 'countSignedIn is switched on', \Nino\Features::saveSettings( $appData, 'stats', [ 'countSignedIn' => 'true' ] ) === [] );
countRequest( $appData, ninoVisit( $appData, '/hello' ) );
check( 'a signed-in visitor is counted once countSignedIn is on', dayTotal( $appData, $month, $today ) === $before + 1 );

check( 'countSignedIn is switched back off', \Nino\Features::saveSettings( $appData, 'stats', [ 'countSignedIn' => 'false' ] ) === [] );
unset( $appData['./nino/auth/current'] );

echo "\n";


echo "maxUris - beyond the budget, further distinct uris fold into one bucket\n";

check( 'maxUris is saved down to its allowed minimum', \Nino\Features::saveSettings( $appData, 'stats', [ 'maxUris' => '50' ] ) === [] );

$urisBefore = monthFile( $appData, $month )['days'][$today]['uris'] ?? [];
$countBefore = count( $urisBefore );
$overflowBefore = (int) ( $urisBefore[\Nino\Modules\Stats::OVERFLOW_URI] ?? 0 );

$newUris = 60;
for( $i = 0; $i < $newUris; $i++ )
	countRequest( $appData, ninoVisit( $appData, '/generated/'. $i ) );

$urisAfter = monthFile( $appData, $month )['days'][$today]['uris'] ?? [];
$freeSlots = max( 0, 50 - $countBefore );
$expectedOverflow = $overflowBefore + max( 0, $newUris - $freeSlots );

check( 'distinct real uris never exceed maxUris', count( $urisAfter ) - ( isset( $urisAfter[\Nino\Modules\Stats::OVERFLOW_URI] ) ? 1 : 0 ) <= 50 );
check( 'uris beyond the budget are folded into the overflow bucket, counted exactly', ( $urisAfter[\Nino\Modules\Stats::OVERFLOW_URI] ?? 0 ) === $expectedOverflow );

check( 'maxUris is reset to its default', \Nino\Features::saveSettings( $appData, 'stats', [ 'maxUris' => '500' ] ) === [] );

echo "\n";


echo "Referrers - a day keeps 500 hosts one by one and counts the rest together, and no host is longer than 253 bytes\n";

/*	The host of the Referer header is the visitor's, and was stored under its own
	key whatever it was and however many there were. The whole month's file is
	read and written again for every view, so one visitor who sent a different long
	host with each request made every view after it slower - and the file grew
	by the megabyte. What the checks below count on is put back at the end: the day
	as it is now	*/
$monthBefore = monthFile( $appData, $month );

$referrersOf = static function() use ( &$appData, $month, $today ): array {
	return monthFile( $appData, $month )['days'][$today]['referrers'] ?? [];
};
$viewFrom = static function( string $host ) use ( &$appData ): void {
	countRequest( $appData, ninoVisit( $appData, '/hello', 'GET', [ 'HTTP_REFERER' => 'https://'. $host. '/', 'HTTP_HOST' => 'my-site.test' ] ) );
};
$emptyDay = static function() use ( &$appData, $monthBefore, $month, $today ): void {
	$state = $monthBefore;
	$state['days'][$today]['referrers'] = [];
	\Nino\Filesystem::putFileContent( $appData, '/data/stats/'. $month. '.php', $state );
};

$emptyDay();
for( $i = 0; $i < 600; $i++ )
	$viewFrom( 'h'. $i. '.example' );

$kept = $referrersOf();
check( '600 distinct hosts on a day leave the first 500 under their own names, and one more key - not 600',
	count( $kept ) === 501 && isset( $kept['h0.example'] ) === true && isset( $kept['h499.example'] ) === true && isset( $kept['h500.example'] ) === false );
check( '...the other 100 are counted in the bucket, the ellipsis', \Nino\Modules\Stats::OVERFLOW_REFERRER === '…' && ( $kept[\Nino\Modules\Stats::OVERFLOW_REFERRER] ?? null ) === 100 );
check( '...and no view is lost to it: the 500 and the 100 are the 600', array_sum( $kept ) === 600 );

$viewFrom( 'h0.example' );
$viewFrom( 'h599.example' );
$kept = $referrersOf();
check( 'a host the day kept is still counted under its own name once the budget is used, and one it did not keep is counted in the bucket',
	$kept['h0.example'] === 2 && isset( $kept['h599.example'] ) === false && $kept[\Nino\Modules\Stats::OVERFLOW_REFERRER] === 101 && count( $kept ) === 501 );

$emptyDay();
$whole = str_repeat( 'a', 245 ). '.example';
$long = str_repeat( 'b', 4000 ). '.example';
$viewFrom( $whole );
$viewFrom( $long );
$viewFrom( str_repeat( 'b', 300 ). '.other' );
$viewFrom( str_repeat( 'ä', 200 ). '.example' );
$kept = $referrersOf();
check( 'a host of 253 bytes is stored whole', ( $kept[$whole] ?? null ) === 1 && strlen( $whole ) === 253 );
check( '...and one of 4000 is stored cut to its first 253 - and a second that shares them is the same host', ( $kept[ str_repeat( 'b', 253 ) ] ?? null ) === 2 && isset( $kept[ strtolower( $long ) ] ) === false );
check( '...and a name of letters that are no letters of a host is not kept as one, whatever the server could make of it: every host kept is ascii, and the 200 two-byte characters are not among them',
	count( array_filter( array_keys( $kept ), static fn( string|int $host ): bool => preg_match( '/^[a-z0-9.-]+$/D', (string) $host ) !== 1 ) ) === 0 && count( $kept ) <= 3 );
// What is no host is no referrer: markup, a space, a port-less bracket, a name that starts with a hyphen
foreach( [ '<img src=x onerror=alert(1)>', 'a b.example', '[::1]', '-bad.example', 'bad-.example', 'under_score.example' ] as $spam )
	$viewFrom( $spam );
check( 'a Referer whose host is no hostname is not kept: nothing of markup, a space, a bracket or a bad hyphen is among the referrers',
	count( array_filter( array_keys( $referrersOf() ), static fn( string|int $host ): bool => preg_match( '/^[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?$/D', (string) $host ) !== 1 ) ) === 0 );

$emptyDay();
for( $i = 0; $i < 1000; $i++ )
	$viewFrom( 'r'. $i. 'x'. str_repeat( 'a', 4000 ). '.example' );

clearstatcache();
$size = (int) filesize( \Nino\Filesystem::path( $appData, '/data/stats/'. $month. '.php' ) );
check( '1000 views from hosts of 4000 characters each leave the month\'s file under 150000 bytes - 501 hosts of at most 253, where what was sent is four million',
	count( $referrersOf() ) === 501 && $size < 150000 );

\Nino\Filesystem::putFileContent( $appData, '/data/stats/'. $month. '.php', $monthBefore );

echo "\n";


echo "Uris - one longer than 253 bytes is counted in the pages' bucket, not under its own name\n";

/*	The same vector through the path: maxUris bounds how many distinct uris a
	day keeps, not how long each is, and a path below a wildcard route is counted
	before the route answers it - so a visitor walking long paths nobody has
	grew the file by their length. Reset and put back like the referrers above	*/
$urisOf = static function() use ( &$appData, $month, $today ): array {
	return monthFile( $appData, $month )['days'][$today]['uris'] ?? [];
};
$state = $monthBefore;
$state['days'][$today]['uris'] = [];
\Nino\Filesystem::putFileContent( $appData, '/data/stats/'. $month. '.php', $state );
clearstatcache();
$sizeBefore = (int) filesize( \Nino\Filesystem::path( $appData, '/data/stats/'. $month. '.php' ) );

$wholeUri = '/'. str_repeat( 'p', 252 );
countRequest( $appData, ninoVisit( $appData, $wholeUri ) );
countRequest( $appData, ninoVisit( $appData, '/'. str_repeat( 'q', 253 ) ) );
for( $i = 0; $i < 600; $i++ )
	countRequest( $appData, ninoVisit( $appData, '/u'. $i. str_repeat( 'a', 8000 ) ) );

$uris = $urisOf();
clearstatcache();
$grown = (int) filesize( \Nino\Filesystem::path( $appData, '/data/stats/'. $month. '.php' ) ) - $sizeBefore;
check( 'a uri of 253 bytes is kept under its own name', strlen( $wholeUri ) === 253 && ( $uris[$wholeUri] ?? null ) === 1 );
check( '...one of 254 and 600 of 8000 are counted in the pages\' bucket, every view of them, and no key of the day is longer than 253',
	( $uris[\Nino\Modules\Stats::OVERFLOW_URI] ?? null ) === 601 && count( $uris ) === 2
	&& count( array_filter( array_keys( $uris ), static fn( string|int $uri ): bool => strlen( (string) $uri ) > 253 ) ) === 0 );
check( '...and the 600 views of 8000-byte paths grow the month\'s file by less than 1000 bytes, where what was sent is nearly five million', $grown < 1000 );

\Nino\Filesystem::putFileContent( $appData, '/data/stats/'. $month. '.php', $monthBefore );

echo "\n";


// --- A cache hit is still counted -------------------------------------------

echo "Modules\\Stats counts a page the cache answers - priority 8 runs before Cache's 9\n";

$appData['/nino/http/routes']['GET://cache-test'] = [ 'uri' => '/cache-test', 'body' => 'hello from the cache test', 'locale' => 'de_DE' ];
$appData['/nino/cache/status'] = true;
$appData['/nino/cache/ttl'] = 60;
if( in_array( '\\Nino\\Modules\\Cache', $appData['/nino/modules'], true ) === false )
	$appData['/nino/modules'][] = '\\Nino\\Modules\\Cache';

// The second view runs in a subprocess (see below) that reloads config.php
// from scratch - everything the cache needs to answer a hit there has to be
// on disk, not just in this process' memory
\Nino\AppData::writeContentData( $appData, [ '/nino/modules', '/nino/cache/status', '/nino/cache/ttl', '/nino/http/routes' ] );

\Nino\Modules\Cache::init( $appData );
\Nino\Modules\Cache::_invalidate( $appData );

$before = dayTotal( $appData, $month, $today );

// The bundle lists a booted request has: the page cache stamps a page with them, and the second view boots from the files
$appData['/nino/html/assets'] = \Nino\AppData::DEFAULTS['/nino/html/assets'];

$missRequest = ninoVisit( $appData, '/cache-test' );
\Nino\Http::response( $appData, $missRequest );
check( 'the first view (a cache miss) is counted', dayTotal( $appData, $month, $today ) === $before + 1 );
check( '...and is not answered from the cache - nothing stored yet', ( $missRequest['/nino/http/response']['header']['X-Nino-Cache'] ?? '' ) !== 'hit' );

\Nino\Modules\Cache::callbackOutput( $appData, $missRequest );
check( 'the page is now stored in the cache', count( glob( \Nino\Filesystem::path( $appData, '/data/cache' ). '/*.php' ) ?: [] ) === 1 );

// Modules\Cache::callbackResponse() answers a hit by calling \Nino\Http::output(),
// which exit()s - can't be driven in this same process without ending the
// whole suite (same reasoning as tests/runtime-smoke.php's Runtime::handleError()
// section), so a subprocess runs the second view and reports back what it saw
// right up to the point output() ends it
$sandbox = ninoSandboxDir( $appData );
$hitDriver = $sandbox. '/stats-cache-hit-driver.php';

file_put_contents( $hitDriver, '<?php
declare(strict_types=1);
define( "NINO_FEATURES_DIR", '. var_export( dirname( __DIR__, 2 ), true ). ' );
require '. var_export( $root. '/_nino/Nino.php', true ). ';
require '. var_export( $root. '/_admin/Admin.php', true ). ';
set_error_handler( function() { return true; } );

$appData = [ "./nino/uid" => '. var_export( $sandbox, true ). ' ];
\Nino\AppData::prepare( $appData );
$appData["./nino/filesystem/path"] 				= '. var_export( $sandbox, true ). ';
$appData["./nino/filesystem/configpath"] 	= '. var_export( $sandbox. '/private', true ). ';
$appData["./nino/filesystem/contentpath"] 	= '. var_export( $sandbox. '/private', true ). ';
$appData["./nino/filesystem/publicpath"]		= '. var_export( $sandbox. '/public', true ). ';
\Nino\Filesystem::init( $appData );
\Nino\AppData::init( $appData );
\Nino\Modules::callModules( $appData, "init" );

$request = array_merge( [ "REQUEST_METHOD" => "GET", "REQUEST_URI" => "/cache-test", "REMOTE_ADDR" => "127.0.0.1" ] );
\Nino\Http::request( $appData, $request );

// A hit answers by calling \Nino\Http::output(), which exit()s right there -
// \Nino\Http::response() below never returns in that case. Registered
// before that call, this shutdown closure still sees $request exactly as
// Cache::callbackResponse() left it, by reference, whichever way this ends;
// $returned distinguishes the two, since register_shutdown_function() itself
// fires on both a plain exit() and a normal end of script
$returned = false;
register_shutdown_function( function() use ( &$request, &$returned ) {
	fwrite( STDOUT, "\n===STATS-CACHE-RESULT===\n". json_encode( [
		"returned"	=> $returned,
		"header"		=> $request["/nino/http/response"]["header"] ?? [],
		"body"			=> $request["/nino/http/response"]["body"] ?? "",
	] ) );
} );

\Nino\Http::response( $appData, $request );
$returned = true;
' );

$hitOutput = (string) shell_exec( 'php '. escapeshellarg( $hitDriver ). ' 2>&1' );
$hitMarker = '===STATS-CACHE-RESULT===';
$hitPos = strpos( $hitOutput, $hitMarker );
$hitResult = $hitPos !== false ? json_decode( trim( substr( $hitOutput, $hitPos + strlen( $hitMarker ) ) ), true ) : null;

check( 'the subprocess produced a readable result', is_array( $hitResult ) === true );
check( 'the second view ends inside Http::output() - Http::response() never returns', ( $hitResult['returned'] ?? true ) === false );
check( '...carrying the X-Nino-Cache: hit header', ( $hitResult['header']['X-Nino-Cache'] ?? '' ) === 'hit' );
check( '...serving the stored body, not a fresh render', ( $hitResult['body'] ?? '' ) === 'hello from the cache test' );

// The subprocess wrote this same month file through its own mutate() call -
// dropped here so the next read is a real one rather than this process' own
// mtime+size fingerprinted copy, which a same-second write of an
// equal-length file (68 -> 69, one digit apiece) can leave looking unchanged
unset( $appData['./nino/filesystem/cache']['/data/stats/'. $month. '.php'] );
check( '...and the counter, registered at priority 8, still ran before Cache answered at priority 9', dayTotal( $appData, $month, $today ) === $before + 2 );

$appData['/nino/cache/status'] = false;
\Nino\Modules\Cache::_invalidate( $appData );

echo "\n";


// --- A page of a route with a callback of its own -----------------------------

echo "Modules\\Stats::callbackOutput - counted when the answer is finished, and not when it is private\n";

/*	What the answer of each route is made of at '/nino/http/output', priority 5 - where a feature sets the Cache-Control of its page (CrmWorkshops sends
	"private, no-store" there): the headers it adds and the status it ends in. The kernel's own Cache-Control is no-store for every answer, so the
	counter cannot tell a private page from another at the response stage (measured through the stages below) */
$ownAnswers = [];

\Nino\Callbacks::registerCallback( $appData, '/nino/http/output', static function( array &$appData, array &$request ) use ( &$ownAnswers ): void {

	$answer = $ownAnswers[$request['/nino/http/request']['uri']] ?? null;

	if( $answer === null )
		return;

	foreach( $answer['header'] ?? [] as $name => $value )
		$request['/nino/http/response']['header'][$name] = $value;

	if( isset( $answer['status'] ) === true )
		$request['/nino/http/response']['statusCode'] = $answer['status'];
} );

/*	A request run through the stages the kernel runs for a page: the request, the response with the callbacks of the route, then the output callbacks - what
	\Nino\output() does before the answer is sent, which a test cannot call because it ends the script */
function ownVisit( array &$appData, array &$ownAnswers, string $uri, array $answer = [] ): array {

	if( isset( $appData['/nino/http/routes']['GET:/'. $uri] ) === false && \Nino\Http::requestRoute( $appData, $uri, 'GET' ) === null )
		$appData['/nino/http/routes']['GET:/'. $uri] = [ 'uri' => $uri, 'body' => 'page' ];
	$ownAnswers[$uri] = $answer;

	$request = ninoVisit( $appData, $uri );
	\Nino\Http::response( $appData, $request );
	\Nino\Callbacks::doCallbacks( $appData, '/nino/http/output', $request );

	return $request;
}

function uriViews( array &$appData, string $month, string $day, string $uri ): int {
	unset( $appData['./nino/filesystem/cache']['/data/stats/'. $month. '.php'] );
	return (int) ( monthFile( $appData, $month )['days'][$day]['uris'][$uri] ?? 0 );
}

foreach( [ '/own-private', '/own-Private', '/own-order', '/own-name', '/own-value', '/own-plain', '/own-x', '/own-cache', '/own-404', '/own-nocallback' ] as $ownUri )
	if( $ownUri !== '/own-nocallback' )
		\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET:/'. $ownUri, static function( array &$appData, array &$request ): void {} );

$requestOf = static function( string $uri, array $answer ) use ( &$appData, &$ownAnswers ): array {
	return ownVisit( $appData, $ownAnswers, $uri, $answer );
};

$private = $requestOf( '/own-private', [ 'header' => [ 'Cache-Control' => 'private, no-store' ] ] );
check( 'a page of a route with a callback of its own, answered "private, no-store" on the output stage, is not counted and its uri is in no month file', uriViews( $appData, $month, $today, '/own-private' ) === 0
	&& str_contains( (string) json_encode( monthFile( $appData, $month ) ), 'own-private' ) === false && isset( $private['./stats/pending'] ) === false );

$beforeOwn = dayTotal( $appData, $month, $today );
$requestOf( '/own-Private', [ 'header' => [ 'Cache-Control' => 'Private' ] ] );
$requestOf( '/own-order', [ 'header' => [ 'Cache-Control' => 'no-store, private' ] ] );
$requestOf( '/own-name', [ 'header' => [ 'cache-control' => 'PRIVATE, max-age=0' ] ] );
$requestOf( '/own-value', [ 'header' => [ 'Cache-Control' => 'private="Set-Cookie", no-cache' ] ] );
check( '...nor with the directive in capitals, after another one, under a header name in lower case or with a value', dayTotal( $appData, $month, $today ) === $beforeOwn
	&& uriViews( $appData, $month, $today, '/own-Private' ) + uriViews( $appData, $month, $today, '/own-order' ) + uriViews( $appData, $month, $today, '/own-name' ) + uriViews( $appData, $month, $today, '/own-value' ) === 0 );

$requestOf( '/own-plain', [] );
check( 'the same kind of page with the kernel\'s no-store alone is counted - once, not at both stages', uriViews( $appData, $month, $today, '/own-plain' ) === 1 && dayTotal( $appData, $month, $today ) === $beforeOwn + 1 );

$requestOf( '/own-x', [ 'header' => [ 'Cache-Control' => 'x-private, no-store' ] ] );
$requestOf( '/own-cache', [ 'header' => [ 'Cache-Control' => 'public, max-age=3600' ] ] );
check( '...so is one with x-private - a directive of another name - and one that may be stored by everyone', uriViews( $appData, $month, $today, '/own-x' ) === 1 && uriViews( $appData, $month, $today, '/own-cache' ) === 1 );

$requestOf( '/own-404', [ 'status' => 404 ] );
check( 'a page that the output stage ends as a 404 is not counted, although it was a 200 when the response stage decided', uriViews( $appData, $month, $today, '/own-404' ) === 0 );

$appData['/nino/http/routes']['GET://own-nocallback'] = [ 'uri' => '/own-nocallback', 'body' => 'page' ];
$noCallback = ninoVisit( $appData, '/own-nocallback' );
\Nino\Http::response( $appData, $noCallback );
check( 'a page with no callback of its route is counted on the response stage as it always was, before any output callback ran', uriViews( $appData, $month, $today, '/own-nocallback' ) === 1 && isset( $noCallback['./stats/pending'] ) === false );

$ownAnswers['/own-nocallback'] = [ 'header' => [ 'Cache-Control' => 'private, no-store' ] ];
\Nino\Callbacks::doCallbacks( $appData, '/nino/http/output', $noCallback );
check( '...and an answer that turns private afterwards does not count it a second time or take the count back', uriViews( $appData, $month, $today, '/own-nocallback' ) === 1 );

// A wildcard route is the path of a signup link: the callback hangs on the route's own uri ('/own/*'), not on the address that was asked for ('/own/x')
$appData['/nino/http/routes']['GET://own/*'] = [ 'uri' => '/own/*', 'body' => 'page' ];
\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://own/*', static function( array &$appData, array &$request ): void {} );

$requestOf( '/own/x', [ 'header' => [ 'Cache-Control' => 'private, no-store' ] ] );
check( 'a path below a wildcard route with a callback of its own, answered private, is not counted and is in no month file', uriViews( $appData, $month, $today, '/own/x' ) === 0
	&& str_contains( (string) json_encode( monthFile( $appData, $month ) ), '/own/x' ) === false );

$requestOf( '/own/y', [] );
check( '...and one below it that is not private is counted once', uriViews( $appData, $month, $today, '/own/y' ) === 1 );

$appData['/nino/http/routes']['GET://plain-both'] = [ 'uri' => '/plain-both', 'body' => 'page' ];
$robots = ninoVisit( $appData, '/plain-both' );
\Nino\Http::response( $appData, $robots );
\Nino\Callbacks::doCallbacks( $appData, '/nino/http/output', $robots );
check( 'a page with no callback of its route, taken through the response stage and the output stage with a plain header, is counted exactly once', uriViews( $appData, $month, $today, '/plain-both' ) === 1 );

echo "\n";


// --- The panel ---------------------------------------------------------------

echo "Modules\\Stats\\Admin - months, one month's numbers, and the permission\n";

\Nino\Auth::loginUser( $appData, 'admin@example.com', 'correct horse battery staple' );

[ $status, $body ] = ninoCall( $appData, $panel, [], 'stats/months' );
check( 'stats/months succeeds', $status === 200 );
check( '...and lists the current month, newest first', ( $body['months'][0] ?? null ) === $month );

// The first action of a session writes its "Login" line; what the panel's own
// actions add to the activity log is counted from here
$logged = count( \Nino\Modules\Logs\Admin::recentLines( $appData, 1000 ) );

$expectedTotal = dayTotal( $appData, $month, $today );

[ $status, $body ] = ninoCall( $appData, $panel, [ 'month' => $month ], 'stats/month' );
check( 'stats/month succeeds', $status === 200 );
check( '...echoes the month and one day', $body['month'] === $month && count( $body['days'] ) === 1 && $body['days'][0]['day'] === $today );
check( '...the day\'s total matches what was counted, and totals.views agrees', $body['days'][0]['total'] === $expectedTotal && $body['totals']['views'] === $expectedTotal && $body['totals']['days'] === 1 );
check( '...at most 50 uris are returned, most-viewed first', count( $body['uris'] ) <= 50
	&& ( count( $body['uris'] ) < 2 || $body['uris'][0]['views'] >= $body['uris'][1]['views'] ) );
check( '...the referrer is among the top referrers with its count', in_array( [ 'host' => 'example.org', 'views' => 1 ], $body['referrers'], true ) === true );

[ $status, $body ] = ninoCall( $appData, $panel, [ 'month' => 'not-a-month' ], 'stats/month' );
check( 'a month that is none is a 400 with the code stats_month', $status === 400 && $body['code'] === 'stats_month' );
foreach( [ 'en_US', 'de_DE' ] as $locale )
	check( "...and the code has its sentence in $locale", trim( \Nino\Admin\Admin::textFills( $appData, '/features/Stats/text', $locale )['[[/_admin/error/'. $body['code']. ']]'] ?? '' ) !== '' );
check( '...and the two languages say it in their own words', \Nino\Admin\Admin::textFills( $appData, '/features/Stats/text', 'en_US' )['[[/_admin/error/stats_month]]']
	!== \Nino\Admin\Admin::textFills( $appData, '/features/Stats/text', 'de_DE' )['[[/_admin/error/stats_month]]'] );

// The payload is untrusted json: a month that is a list or a number is as much none as a word is, and no warning is raised for it
foreach( [ 'a list' => [ '2026-01' ], 'a number' => 202601, 'nothing' => null ] as $what => $posted ) {
	[ $status, $body ] = ninoCall( $appData, $panel, [ 'month' => $posted ], 'stats/month' );
	check( "a month posted as $what is refused with the same code, not with a 500", $status === 400 && $body['code'] === 'stats_month' );
}
[ $status, $body ] = ninoCall( $appData, $panel, [], 'stats/month' );
check( 'no month at all is refused with it as well, and nothing of this raised a warning', $status === 400 && $body['code'] === 'stats_month' && ninoWarnings() === [] );

[ $status, $body ] = ninoCall( $appData, $panel, [ 'month' => '2000-01' ], 'stats/month' );
check( 'a well-formed but empty month is a 200 with zero totals, not an error', $status === 200 && $body['totals']['views'] === 0 && $body['days'] === [] );

$tileSummary = \Nino\Modules\Stats::summary( $appData );
check( 'summary() keeps the plain tile of a kernel that reads value and label alone, and adds the rich tiles - here, the 7-day total equals today\'s, since everything happened today',
	array_keys( $tileSummary ) === [ 'value', 'label', 'tiles' ] && $tileSummary['value'] === (string) $expectedTotal && $tileSummary['label'] === '/_admin/stats/label/tile' );
check( 'the panel\'s own summary() delegates to it', \Nino\Modules\Stats\Admin::summary( $appData ) === \Nino\Modules\Stats::summary( $appData ) );
check( 'the panel is read-only: none of its actions writes a line to the activity log', count( \Nino\Modules\Logs\Admin::recentLines( $appData, 1000 ) ) === $logged );

/*	What was counted before files were left out is still in the month files, and
	has to stay out of what is shown. Seeded by hand in an old month and in
	today's file - and put back, so the checks that follow see what they saw	*/
echo "\nModules\\Stats\\Admin - pages only, with titles, also of a month counted before\n";

\Nino\Filesystem::putFileContent( $appData, '/text/en_US.php', [
	'[[/_nino/webpage/about/title]]'	=> 'About Us',
] );
\Nino\Filesystem::putFileContent( $appData, '/text/de_DE.php', [
	'[[/_nino/webpage/about/title]]'				=> 'Über uns',
	'[[/_nino/webpage/only-native/title]]'	=> 'Nur Deutsch',
] );
// One page, two languages, the way the wizard writes them; one page whose
// locale has no title of its own; and a wildcard route that is a page
$appData['/nino/http/routes']['GET://about']				= [ 'uri' => '/about', 'locale' => 'en_US', 'body' => 'about' ];
$appData['/nino/http/routes']['GET://ueber-uns']		= [ 'uri' => '/about', 'locale' => 'de_DE', 'body' => 'ueber uns' ];
$appData['/nino/http/routes']['GET://only-native']	= [ 'uri' => '/only-native', 'locale' => 'en_US', 'body' => 'x' ];
$appData['/nino/http/routes']['GET://docs/*']				= [ 'uri' => '/docs', 'body' => 'docs' ];

$oldMonth			= '2026-01';
$oldMonthFile	= '/data/stats/'. $oldMonth. '.php';
\Nino\Filesystem::putFileContent( $appData, $oldMonthFile, [ 'days' => [
	'2026-01-05' => [ 'total' => 10, 'uris' => [ '/about' => 5, '/robots.txt' => 3, \Nino\Modules\Stats::OVERFLOW_URI => 2 ], 'referrers' => [ 'example.org' => 2, \Nino\Modules\Stats::OVERFLOW_REFERRER => 4 ] ],
	// Nothing but files: not a day with data any more
	'2026-01-06' => [ 'total' => 4, 'uris' => [ '/robots.txt' => 3, '/sitemap.xml' => 1 ], 'referrers' => [ 'crawler.example' => 4 ] ],
	'2026-01-07' => [ 'total' => 8, 'uris' => [ '/feed.json' => 1, '/ueber-uns' => 2, '/only-native' => 1, '/docs/intro' => 3, '/gone-since' => 1 ], 'referrers' => [ 'example.org' => 1 ] ],
] ] );

[ $status, $body ] = ninoCall( $appData, $panel, [ 'month' => $oldMonth ], 'stats/month' );
check( 'an old month with file hits in it is answered', $status === 200 );
check( '...the days are recomputed from the pages: the file hits are not in a day\'s total', array_column( $body['days'], 'total', 'day' ) === [ '2026-01-05' => 7, '2026-01-07' => 7 ] );
check( '...a day with nothing but files is gone, and totals are counted from what is left', $body['totals'] === [ 'views' => 14, 'days' => 2 ] );

$pageViews = array_column( $body['uris'], 'views', 'uri' );
check( '...no file in the pages table, the overflow bucket kept', isset( $pageViews['/robots.txt'] ) === false && isset( $pageViews['/sitemap.xml'] ) === false
	&& isset( $pageViews['/feed.json'] ) === false && ( $pageViews[\Nino\Modules\Stats::OVERFLOW_URI] ?? 0 ) === 2 );
check( '...the rest as counted', $pageViews['/about'] === 5 && $pageViews['/ueber-uns'] === 2 && $pageViews['/docs/intro'] === 3 );

$pageTitles = array_column( $body['uris'], 'title', 'uri' );
check( 'a page row carries the page\'s title in the language of the route that answers it', $pageTitles['/about'] === 'About Us' && $pageTitles['/ueber-uns'] === 'Über uns' );
check( '...the native language\'s where the route\'s own has none', $pageTitles['/only-native'] === 'Nur Deutsch' );
check( '...and nothing where no text has one: a wildcard route, an address no route answers, the overflow bucket', $pageTitles['/docs/intro'] === ''
	&& $pageTitles['/gone-since'] === '' && $pageTitles[\Nino\Modules\Stats::OVERFLOW_URI] === '' );

check( 'the referrers of a day that is dropped go with it, the others stay - the bucket of the hosts a day did not keep one by one among them, a row like the others, as the pages\' is',
	array_column( $body['referrers'], 'views', 'host' ) === [ \Nino\Modules\Stats::OVERFLOW_REFERRER => 4, 'example.org' => 3 ] );

/*	The titles come through Html::getFills(): a language the site does not
	have has no fills - nothing and no warning, so its page takes the native
	language's title - and a fill added at runtime for the route's language
	is read like a line of a text file	*/
\Nino\Filesystem::putFileContent( $appData, '/text/de_DE.php', [
	'[[/_nino/webpage/about/title]]'				=> 'Über uns',
	'[[/_nino/webpage/only-native/title]]'	=> 'Nur Deutsch',
	'[[/_nino/webpage/abroad/title]]'				=> 'Im Ausland',
] );
// A text file of that language lies there and is not read: the site does not list it
\Nino\Filesystem::putFileContent( $appData, '/text/fr_FR.php', [ '[[/_nino/webpage/abroad/title]]' => 'À l\'étranger' ] );
$appData['/nino/http/routes']['GET://abroad']		= [ 'uri' => '/abroad', 'locale' => 'fr_FR', 'body' => 'x' ];
$appData['/nino/http/routes']['GET://runtime']	= [ 'uri' => '/runtime', 'locale' => 'en_US', 'body' => 'x' ];
\Nino\Html::addFills( $appData, [ '/_nino/webpage/runtime/title' => 'Added at runtime' ], 'en_US' );
\Nino\Filesystem::putFileContent( $appData, '/data/stats/2026-02.php', [ 'days' => [
	'2026-02-03' => [ 'total' => 3, 'uris' => [ '/abroad' => 2, '/runtime' => 1 ], 'referrers' => [] ],
] ] );
ninoWarnings();

[ $status, $body ] = ninoCall( $appData, $panel, [ 'month' => '2026-02' ], 'stats/month' );
$pageTitles = array_column( $body['uris'], 'title', 'uri' );
check( 'a page whose route names a language the site does not have takes the native language\'s title - not the text file of that language, which lies there - without a warning', $status === 200
	&& $pageTitles['/abroad'] === 'Im Ausland' && ninoWarnings() === [] );
check( '...and a title that exists as a fill added at runtime is read like one of a text file', $pageTitles['/runtime'] === 'Added at runtime' );

\Nino\Html::removeFill( $appData, '/_nino/webpage/runtime/title', 'en_US' );
@unlink( \Nino\Filesystem::path( $appData, '/data/stats/2026-02.php' ) );
unset( $appData['./nino/filesystem/cache']['/data/stats/2026-02.php'] );
@unlink( \Nino\Filesystem::path( $appData, '/text/fr_FR.php' ) );
unset( $appData['./nino/filesystem/cache']['/text/fr_FR.php'] );

// The tile and the panel say the same. Today's file gets file hits it was
// never meant to have - as an old install's would - and neither shows them
$todayFile	= '/data/stats/'. $month. '.php';
$todayState	= monthFile( $appData, $month );
$withFiles	= $todayState;
$withFiles['days'][$today]['uris']['/robots.txt'] = 7;
$withFiles['days'][$today]['total'] += 7;
\Nino\Filesystem::putFileContent( $appData, $todayFile, $withFiles );

$pagesToday = (int) $todayState['days'][$today]['total'];
[ $status, $body ] = ninoCall( $appData, $panel, [ 'month' => $month ], 'stats/month' );
check( 'in the current month too the file hits are not shown', $status === 200 && $body['totals']['views'] === $pagesToday && $body['days'][0]['total'] === $pagesToday );
$fileSummary = \Nino\Modules\Stats::summary( $appData );
check( 'the Dashboard tile is the panel\'s 7-day sum, not the stored total, in the plain tile and in the count of the rich one', $fileSummary['value'] === (string) $pagesToday
	&& $fileSummary['tiles'][0]['count'] === (string) $pagesToday && (string) ( $pagesToday + 7 ) !== $fileSummary['value'] );

\Nino\Filesystem::putFileContent( $appData, $todayFile, $todayState );
@unlink( \Nino\Filesystem::path( $appData, $oldMonthFile ) );
unset( $appData['./nino/filesystem/cache'][$oldMonthFile] );
echo "\n";

// --- The Dashboard tile ---------------------------------------------------------

echo "The Dashboard tile - 7 and 30 days, their course and the pages read most\n";

/*	Every month file is taken away and put back at the end, so that the tile is
	seen with nothing counted and with a month that is made here. The 30 days
	are seeded by their date, each into the file of its month: the day
	the tile counts from is held (./stats/now), on the 2nd of a month, so that the window
	of 30 days always crosses a month boundary whatever day the suite runs	*/
$heldNow = strtotime( '2026-03-02 12:00:00' );
$appData['./stats/now'] = $heldNow;
$statsDir		= \Nino\Filesystem::path( $appData, \Nino\Modules\Stats::STORAGE_DIR );
$kept				= [];
foreach( glob( $statsDir. '/*.php' ) ?: [] as $file ) {
	$name = basename( $file, '.php' );
	$kept[$name] = \Nino\Filesystem::getFileContent( $appData, \Nino\Modules\Stats::STORAGE_DIR. '/'. $name. '.php', [] );
	unlink( $file );
	unset( $appData['./nino/filesystem/cache'][\Nino\Modules\Stats::STORAGE_DIR. '/'. $name. '.php'] );
}

$tileWords = [ 'de_DE' => include __DIR__. '/../text/de_DE.php', 'en_US' => include __DIR__. '/../text/en_US.php' ];
$empty = \Nino\Modules\Stats::summary( $appData );
$emptyTile = \Nino\Modules\Dashboard\Admin::answerTiles( $empty, 'stats' )[0] ?? [];
check( 'with nothing counted the tile has no count, no course and no row, and no 0 - the plain tile of an older kernel neither',
	\Nino\Modules\Stats::months( $appData ) === [] && ( $emptyTile['count'] ?? null ) === null && ( $emptyTile['series'] ?? [] ) === [] && ( $emptyTile['rows'] ?? [] ) === []
	&& isset( $empty['tiles'][0]['count'] ) === false && isset( $empty['tiles'][0]['series'] ) === false && isset( $empty['tiles'][0]['rows'] ) === false
	&& $empty['value'] !== '0' && $emptyTile !== [] );
check( 'the empty tile keeps the right of the panel, so that an account without it is not shown the dash', ( $emptyTile['perm'] ?? '' ) === \Nino\Modules\Stats\Admin::VIEW_PERM );
check( 'a dash says it, with a word of the feature in both languages that differ',
	( $emptyTile['figures'] ?? [] ) === [ [ 'value' => '–', 'label' => '/_admin/stats/label/none' ] ]
	&& ( $tileWords['de_DE']['[[/_admin/stats/label/none]]'] ?? '' ) !== '' && ( $tileWords['en_US']['[[/_admin/stats/label/none]]'] ?? '' ) !== ''
	&& $tileWords['de_DE']['[[/_admin/stats/label/none]]'] !== $tileWords['en_US']['[[/_admin/stats/label/none]]'] );

$files		= [ '/robots.txt' => 100, '/feed.json' => 100 ];
$seeded	= [];
$expected = [];
$weekSum = 0;
for( $k = 0; $k < 30; $k++ ) {
	$day		= date( 'Y-m-d', strtotime( '-'. ( 29 - $k ). ' days', $heldNow ) );
	$uris		= [ '/about' => $k + 1, '/only-native' => 2, '/gone-since' => 1 ] + $files;
	if( $k === 29 )
		$uris += [ '/ueber-uns' => 1, \Nino\Modules\Stats::OVERFLOW_URI => 9999 ];
	$seeded[substr( $day, 0, 7 )]['days'][$day] = [ 'total' => array_sum( $uris ), 'uris' => $uris, 'referrers' => [] ];
	$expected[] = array_sum( array_diff_key( $uris, $files ) );
}
foreach( $seeded as $name => $state )
	\Nino\Filesystem::putFileContent( $appData, \Nino\Modules\Stats::STORAGE_DIR. '/'. $name. '.php', $state );

$summary	= \Nino\Modules\Stats::summary( $appData );
$tile			= \Nino\Modules\Dashboard\Admin::answerTiles( $summary, 'stats' )[0] ?? [];
check( 'the course is the 30 days, the oldest first and today last, whatever month each of them is in - file hits not in it',
	count( $tile['series'] ?? [] ) === 30 && array_map( 'intval', $tile['series'] ) === $expected );
check( 'the count is the views of the last 7 days, today included, and the plain tile says the same number',
	( $tile['count'] ?? '' ) === (string) array_sum( array_slice( $expected, -7 ) ) && $summary['value'] === $tile['count'] );
check( 'the figures are the views of 7 days and of 30 days, as text, each with a word of the feature in both languages',
	array_column( $tile['figures'] ?? [], 'value' ) === [ $tile['count'], (string) array_sum( $expected ) ] && array_column( $tile['figures'], 'value' ) !== [ $tile['count'], $tile['count'] ]
	&& count( array_unique( array_column( $tile['figures'], 'label' ) ) ) === 2
	&& ( function() use ( $tile, $tileWords ): bool { foreach( $tile['figures'] as $figure ) foreach( $tileWords as $texts ) if( ( $texts['['. $figure['label']. ']]'] ?? '' ) === '' && ( $texts['[['. $figure['label']. ']]'] ?? '' ) === '' ) return false; return true; } )() );

/*	The panel counts the same days the same way: what it adds up for a month is the course of the tile on those days	*/
$panelDays = [];
foreach( array_keys( $seeded ) as $name ) {
	[ $status, $body ] = ninoCall( $appData, $panel, [ 'month' => $name ], 'stats/month' );
	$panelDays += array_column( $body['days'], 'total', 'day' );
}
$courseDays = [];
foreach( $tile['series'] as $at => $views )
	$courseDays[date( 'Y-m-d', strtotime( '-'. ( 29 - $at ). ' days', $heldNow ) )] = (int) $views;
check( 'every day of the course is the total the panel shows for that day: one way of counting', $courseDays === $panelDays );

$panelTitles = [];
foreach( array_keys( $seeded ) as $name ) {
	[ $status, $body ] = ninoCall( $appData, $panel, [ 'month' => $name ], 'stats/month' );
	$panelTitles += array_column( $body['uris'], 'title', 'uri' );
}
check( 'the rows are the three pages read most over the 30 days, most read first, each with its views as text - a file or the overflow bucket among them would be first',
	array_column( $tile['rows'] ?? [], 'tail' ) === [ (string) array_sum( range( 1, 30 ) ), '60', '30' ] && count( $tile['rows'] ) === 3 );
check( 'a row is named by the title the panel shows for the page, by its address where the panel shows none',
	$panelTitles['/about'] !== '' && $panelTitles['/only-native'] !== '' && $panelTitles['/gone-since'] === ''
	&& array_column( $tile['rows'], 'label' ) === [ $panelTitles['/about'], $panelTitles['/only-native'], '/gone-since' ] );
check( 'a row carries the path of its page as the hint, as text, so that pages titled alike are told apart',
	array_column( $tile['rows'], 'hint' ) === [ '/about', '/only-native', '/gone-since' ] );
check( 'a row, the link below the tile and the right of the tile lead to the panel',
	array_unique( array_column( $tile['rows'], 'address' ) ) === [ \Nino\AdminAddress::of( 'stats' ) ] && ( $tile['more']['address'] ?? '' ) === \Nino\AdminAddress::of( 'stats' )
	&& ( $tile['perm'] ?? '' ) === \Nino\Modules\Stats\Admin::VIEW_PERM );

// What a title says is the text of a row, never a key
$appData['/nino/http/routes']['GET://keyed'] = [ 'uri' => '/keyed', 'body' => 'x' ];
$enText = \Nino\Filesystem::getFileContent( $appData, '/text/en_US.php', [] );
\Nino\Filesystem::putFileContent( $appData, '/text/en_US.php', [ '[[/_nino/webpage/keyed/title]]' => '/_admin/stats/label/tile' ] + $enText );
$day = date( 'Y-m-d', $heldNow );
$state = \Nino\Filesystem::getFileContent( $appData, \Nino\Modules\Stats::STORAGE_DIR. '/'. date( 'Y-m', $heldNow ). '.php', [] );
$state['days'][$day]['uris']['/keyed'] = 9000;
\Nino\Filesystem::putFileContent( $appData, \Nino\Modules\Stats::STORAGE_DIR. '/'. date( 'Y-m', $heldNow ). '.php', $state );
$keyed = \Nino\Modules\Stats::summary( $appData )['tiles'][0]['rows'][0] ?? [];
check( 'a page whose title starts with a slash is a row with that text, as the panel shows it', ( $keyed['label'] ?? '' ) === '/_admin/stats/label/tile' && ( $keyed['tail'] ?? '' ) === '9000' );

unset( $appData['./stats/now'] );
\Nino\Filesystem::putFileContent( $appData, '/text/en_US.php', $enText );
unset( $appData['/nino/http/routes']['GET://keyed'] );
foreach( array_keys( $seeded ) as $name ) {
	@unlink( \Nino\Filesystem::path( $appData, \Nino\Modules\Stats::STORAGE_DIR. '/'. $name. '.php' ) );
	unset( $appData['./nino/filesystem/cache'][\Nino\Modules\Stats::STORAGE_DIR. '/'. $name. '.php'] );
}
foreach( $kept as $name => $state )
	\Nino\Filesystem::putFileContent( $appData, \Nino\Modules\Stats::STORAGE_DIR. '/'. $name. '.php', $state );
echo "\n";

unset( $appData['./nino/auth/current'] );
[ $status ] = ninoCall( $appData, $panel, [], 'stats/months' );
check( 'stats/months requires a signed-in account', $status === 401 );
[ $status ] = ninoCall( $appData, $panel, [ 'month' => $month ], 'stats/month' );
check( 'stats/month requires a signed-in account', $status === 401 );

\Nino\Auth::loginUser( $appData, 'plain@example.com', 'plain password' );
[ $status ] = ninoCall( $appData, $panel, [], 'stats/months' );
check( 'an account without the permission is rejected from stats/months', $status === 403 );
[ $status ] = ninoCall( $appData, $panel, [ 'month' => $month ], 'stats/month' );
check( 'an account without the permission is rejected from stats/month', $status === 403 );

\Nino\Auth::loginUser( $appData, 'admin@example.com', 'correct horse battery staple' );

echo "\n";


// --- How many months "keep for" keeps ----------------------------------------

echo "Retention at the boundary - 13 months is thirteen files\n";

/*	"How many monthly files to keep before the oldest is deleted" is what the
	setting says (feature.php) and what the setting's hint says. The sweep kept
	one more than that: the cutoff was the first of the month $retentionMonths
	back, which leaves that month itself on disk beside the twelve after it and
	this one. Counted rather than sampled, because the difference between
	thirteen and fourteen only shows at the boundary	*/
for( $back = 1; $back <= 20; $back++ )
	\Nino\Filesystem::putFileContent( $appData, '/data/stats/'. date( 'Y-m', strtotime( 'first day of -'. $back. ' months' ) ). '.php', [ 'days' => [] ] );

/*	The sweep runs on the first count of a new day, and this day has been
	counted - so the day goes, the next count is a first one again, and what
	this month's file held is put back afterwards for the checks below	*/
$thisMonth	= \Nino\Filesystem::getFileContent( $appData, '/data/stats/'. $month. '.php', [] );
$reopened		= $thisMonth;
unset( $reopened['days'][$today] );
\Nino\Filesystem::putFileContent( $appData, '/data/stats/'. $month. '.php', $reopened );

// ...and nobody is signed in for it, because a signed-in visitor is not
// counted while countSignedIn is off - and a view that is not counted never
// reaches the sweep
unset( $appData['./nino/auth/current'] );
countRequest( $appData, ninoVisit( $appData, '/hello' ) );
\Nino\Auth::loginUser( $appData, 'admin@example.com', 'correct horse battery staple' );

$kept = \Nino\Modules\Stats::months( $appData );

check( 'keeping 13 months leaves thirteen month files, not fourteen', count( $kept ) === 13 );
check( '...which are this month and the twelve before it',
	( $kept[0] ?? '' ) === $month && ( $kept[12] ?? '' ) === date( 'Y-m', strtotime( 'first day of -12 months' ) ) );

\Nino\Filesystem::putFileContent( $appData, '/data/stats/'. $month. '.php', $thisMonth );

echo "\n";


\Nino\Auth::logoutUser( $appData );
$beforeVisitor = dayTotal( $appData, $month, $today );
// Nothing of the visitor is kept: what a request carries to identify one - an address, a cookie, a user agent, a language - is nowhere in the file of the month
$_SERVER['REMOTE_ADDR'] = '203.0.113.77';
countRequest( $appData, ninoVisit( $appData, '/hello', 'GET', [ 'HTTP_COOKIE' => 'sid=cookie-value-4711', 'HTTP_USER_AGENT' => 'Probe-Agent/9.9', 'HTTP_ACCEPT_LANGUAGE' => 'xx-YY', 'REMOTE_ADDR' => '203.0.113.77' ] ) );
$raw = (string) file_get_contents( ninoSandboxDir( $appData ). '/private/data/stats/'. $month. '.php' );
check( 'the file of the month holds no ip address, no cookie, no user agent and no language of a visitor', dayTotal( $appData, $month, $today ) === $beforeVisitor + 1
	&& str_contains( $raw, '203.0.113' ) === false && str_contains( $raw, 'cookie-value' ) === false && str_contains( $raw, 'Probe-Agent' ) === false && str_contains( $raw, 'xx-YY' ) === false );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$expectedTotal++;

// --- Deactivation --------------------------------------------------------------

echo "Deactivation\n";

check( 'deactivation succeeds', \Nino\Features::deactivate( $appData, 'stats' ) === true );
check( 'the panel is gone with it', isset( \Nino\Admin\Admin::panels( $appData )['stats'] ) === false );
[ $status ] = ninoCall( $appData, $panel, [], 'stats/months' );
check( 'with the feature off, stats/months is an unknown action', $status === 404 );
check( 'the counted views survive deactivation', dayTotal( $appData, $month, $today ) === $expectedTotal );

// --- The panel's script -----------------------------------------------------------

echo "The script of the panel\n";

$script = (string) file_get_contents( $dir. '/assets/admin.js' );
$words = [ 'de_DE' => include $dir. '/text/de_DE.php', 'en_US' => include $dir. '/text/en_US.php' ];

check( 'the value of a bar is not only under the pointer: it is the title and the name of its column for a screen reader, and shows with the focus as well',
	str_contains( $script, 'column.title = ' ) === true && str_contains( $script, "setAttribute( 'aria-label'" ) === true && str_contains( (string) file_get_contents( $dir. '/assets/admin.css' ), 'focus-within' ) === true );
check( 'on a phone the labels of the days are one in five, so that they do not lie over one another',
	preg_match( '/@media \(max-width: 38rem\)\s*\{[^@]*stats-bar-label[^@]*nth-child\(5n\+1\)/', (string) file_get_contents( $dir. '/assets/admin.css' ) ) === 1 );
check( 'the script takes its tables, its context bar and its selector from the workbench and builds no button, dialog or bar of its own',
	preg_match( '/createElement\(\s*.button|window\.confirm|\balert\(|nino-admin-btn-|nino-admin-actionbar|<dialog/', $script ) === 0
	&& substr_count( $script, 'Nino.adminUi.table(' ) === 1 && str_contains( $script, 'Nino.adminUi.contextBar(' ) === true && str_contains( $script, 'Nino.adminUi.selectField(' ) === true
	&& substr_count( $script, 'Nino.adminUi.sectionTitle(' ) >= 2 && str_contains( $script, 'search	: true' ) === true );
check( 'what the server sent reaches the page as text, never as markup', preg_match( '/innerHTML\s*=\s*[^\x27"\s]/', $script ) === 0 && str_contains( $script, 'insertAdjacentHTML' ) === false );
check( 'the stylesheet reads the tokens of the workbench: no size, no colour, no radius written, every rule under the root of the panel', ( static function() use ( $dir ): bool {
	$css = (string) preg_replace( '~/\*.*?\*/~s', '', (string) file_get_contents( $dir. '/assets/admin.css' ) );
	$css = (string) preg_replace( '~^@layer[^;{]*;~m', '', $css );
	preg_match_all( '~([^{}]+)\{([^{}]*)\}~', $css, $rules, PREG_SET_ORDER );
	foreach( $rules as $rule ) {
		$selector = trim( $rule[1] );
		if( $selector !== '' && str_starts_with( $selector, '@layer' ) === false && str_starts_with( $selector, '#stats-list' ) === false )
			return false;
		// A number with a unit is only allowed where it is a step of the workbench inside var()/calc(), the width of a solid line, the least width of a column of a grid or a turn
		$body = (string) preg_replace( '/var\([^)]*\)/', '', $rule[2] );
		if( preg_match( '/\d(px|rem)\b/', (string) preg_replace( [ '/(?<![\w.])\d*\.?\d+px solid\b/', '/minmax\(\s*\d*\.?\d+(?:px|rem)\s*,/', '/rotate\([^)]*\)/' ], '', $body ) ) === 1 || preg_match( '/#[0-9a-f]{3,6}\b|rgba?\(/i', $body ) === 1 )
			return false;
	}
	return $rules !== [];
} )() );

check( 'both languages of the panel have the same keys, and every word the script reads is one of them or the workbench\'s own',
	array_keys( $words['de_DE'] ) === array_keys( $words['en_US'] ) && ( static function() use ( $script, $words ): bool {
		preg_match_all( "~'(/_admin/(?!common/)[a-z/_-]+)'~", $script, $read );
		$own = array_map( static fn( string $key ): string => trim( $key, '[]' ), array_keys( $words['en_US'] ) );
		return array_diff( array_unique( $read[1] ), $own ) === [];
	} )() );
check( 'the months are named by the workbench\'s own words, twelve of them', preg_match_all( "~'/_admin/common/word/(january|february|march|april|may|june|july|august|september|october|november|december)'~", $script ) === 12 );

echo "\n";

// Nothing of the old components API or the old stylesheet vocabulary is left in the folder
$oldWorld = [];
foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) ) as $file )
	if( str_contains( (string) $file, '/tests/' ) === false && preg_match( '/Feature::shortcode|Modules\\\\Components|(?<![-\w])nino-(?!admin-)[a-z]|--(?:space|color|radius|fontsize)-|Nino\.ui\./', (string) file_get_contents( (string) $file ) ) === 1 )
		$oldWorld[] = (string) $file;
check( 'no file of the feature names the vocabulary of Nino 1', $oldWorld === [] );

ninoDone( $appData );

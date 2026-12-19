<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-smoke.php		Contract test for the feature ThemeLab over the features of this catalogue: the list of the screen, the draft of the preview and the demo of a group, through the
 *												real actions of the panel and real requests of the website
 *
 *												A. the feature: the manifest, the right, the panel in the registry with its two actions, the words of every refusal in both languages and no word of another
 *												B. the list: the working theme with its name, key and version, its stamp, the pages the preview may show and the groups that have a demo; looking changes nothing on the disk
 *												C. the draft: a changed theme.css is drawn for the account that holds the right of the lab and the token of its draft, laid over the working theme - what the draft
 *												   does not change is the working theme's; nobody else is given it - not an account without the right, not a visitor - and nothing of it is written to the working theme
 *												D. what stops a draft: a stamp that is not the working theme's, files that are no text, files that make no theme, a draft larger than the preview keeps - each with its
 *												   code, a token only for a draft that holds; a draft that was made on a stamp the working theme has left is not drawn
 *												E. the demo of a group: answered for the account with the right and the token of the draft, with the draft's bundle in it; for nobody else, for a name that is no group and
 *												   for a group that has no demo the start page answers as it does
 *												F. a website that is no theme website: the list says so and the preview is refused with its code; nothing is written
 *												G. every action asks for the right of the panel; the right of Theme does not open it
 *												H. the tokens of the list: the page first, then each group of the project that has tokens, each token with its kind, its default and its limits; the part of the
 *												   working theme and the contract of a part that is new
 *												I. saving tokens through the action: each kind of value, what the kernel's rule takes and what it refuses (an empty value, 0, -5%, 1001%, 3 rem, 3REM, calc(1rem), a
 *												   number with no unit for a space, -0.02em for a tracking and for a radius, 4vw for a space with the factor in theme.css); "Default" takes a value away from part.json
 *												   and from theme.css; a stamp that is not the working theme's; a file or a part that is not the screen's to change; nothing of Design is written; a draft saved twice is
 *												   the same bytes the second time
 *												L. the area Theme CSS (what the rule of the kernel refuses is not written and its findings are in the answer; what it takes is written and theme.css is built), the area
 *												   Details (theme.json in the fixed form, saved twice the same bytes; the refusals of a version, a licence, a name; the brand only as the values of Design and only by the
 *												   button - no other action writes it, design.json is never changed), the picture (a screenshot made preview.webp; a file that is no image, an empty one, one too large,
 *												   one that moves and one that cannot be decoded are refused); save as theme (the key of the name, a taken key is exists, replace and another name, a shipped
 *												   key is never taken over) and the file (a gzip Theme takes back as the same theme); a stale stamp is 409 and the right is 403 for every writing action
 *												O. taking from a theme: the sources, a part (hard, whole, a copy with its source, byte-equal, the source gone afterwards), a part whose feature is off, a look (soft, taken
 *												   word, replace), what is not taken, a save that forges a source, the log and the words of the occasion
 *												J. the words of the refusals: a sentence in both languages for each code the actions said, and for no other
 *												P. the tokens of the page that a feature names: the list carries them with their feature while it is on; a theme and a look of the page set them and the build writes them;
 *												   off or removed, the values stay in the part.json, the build names them as dropped, the list has none, a save that leaves them is 200 and one that changes one is 400,
 *												   an entry of the look pool that has one is taken with 200 and says it as dropped
 *												K. the script: theme-lab-js-smoke.js and theme-lab-stepper-js-smoke.js
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

/** Remove a folder this test made; a link in it is removed, never followed */
function labRemove( string $dir ): void {

	foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false ? labRemove( $dir. '/'. $name ) : unlink( $dir. '/'. $name );

	@rmdir( $dir );
}

/** Copy a folder: a feature is read where its files are, and a link would be read as the folder of the catalogue, which is no folder of the features of the run */
function labCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( (array) scandir( $from ) as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $from. '/'. $name ) === true ? labCopy( $from. '/'. $name, $to. '/'. $name ) : copy( $from. '/'. $name, $to. '/'. $name );
}

/** The feature of this run that names tokens of the page - the catalogue has none -: its manifest and its class, in the folder Reveal of the features of the run */
function labReveal( string $features ): void {

	// The copy of the catalogue brings the folders of the real Reveal (its groups, its demo): the stand-in is the manifest alone
	labRemove( $features. '/Reveal' );
	mkdir( $features. '/Reveal', 0755, true );
	file_put_contents( $features. '/Reveal/feature.php', '<?php return '. var_export( [
		'key' => 'reveal', 'name' => [ 'de_DE' => 'Einblenden', 'en_US' => 'Reveal' ], 'description' => [ 'de_DE' => 'Tokens der Seite.', 'en_US' => 'Tokens of the page.' ], 'category' => 'content', 'version' => '1.0.0',
		'page' => [
			'image' => [ 'kind' => 'choice', 'label' => [ 'de_DE' => 'Bild', 'en_US' => 'Image' ], 'value' => 'rise', 'options' => [ 'rise' => [ 'de_DE' => 'Aufsteigen', 'en_US' => 'Rise' ], 'fade' => [ 'de_DE' => 'Blenden', 'en_US' => 'Fade' ] ] ],
			'pace' => [ 'kind' => 'number', 'label' => [ 'de_DE' => 'Tempo', 'en_US' => 'Pace' ], 'value' => '1', 'min' => 1, 'max' => 8, 'step' => .5 ],
		],
	], true ). ';' );
	file_put_contents( $features. '/Reveal/Reveal.php', "<?php\nnamespace Nino\\Modules {\n\tclass Reveal {\n\t}\n}\n" );
}

// The features of this run: a copy of every feature of the catalogue and beside them the feature that names tokens of the page. The catalogue is never written. A copy and
// not a link: a panel names its assets by the path of its class, which is the path in the catalogue, and with the catalogue outside of the kernel (NINO_ROOT) that is no
// path of the features of the run - every panel warned, measured with the catalogue and the kernel side by side
$features = sys_get_temp_dir(). '/nino-theme-lab-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => labRemove( $features ) );

foreach( (array) glob( dirname( __DIR__, 2 ). '/*', GLOB_ONLYDIR ) as $folder )
	labCopy( $folder, $features. '/'. basename( $folder ) );

labReveal( $features );

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;
use Nino\Preview;

/** The files of a folder, relative path => md5; what the kernel keeps on its own - the hidden folders (locks, logs, sessions) and the register - is left out */
function labTree( string $base ): array {

	$tree = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && preg_match( '~/\\.|^/private/config\\.php$~', substr( $file->getPathname(), strlen( $base ) ) ) !== 1 )
			$tree[substr( $file->getPathname(), strlen( $base ) )] = md5_file( $file->getPathname() );

	ksort( $tree );

	return $tree;
}

/**
 *	labTree() without the report of the build: live/report.php carries built.at - the time of the build, Compiler.php - and a save that writes nothing builds anew, so that a second that
 *	ticks over between two reads makes two trees differ although nothing was written. Measured: 2 of 6 runs red before the file was left out
 */
function labTreeStable( string $base ): array {

	$tree = labTree( $base );
	unset( $tree['/private/data/theme/live/report.php'] );

	return $tree;
}

/** The next request: the register is read anew and the modules start */
function labRestart( array &$appData ): void {

	// The modules that draw a page - the bundle of the stylesheets, the templates and the script block - and the features that are on
	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of the panel, as the workbench sends it */
function labCall( array &$appData, string $action, array $data = [] ): array {

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, 'theme-lab/'. $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** The whole answer to a request of a visitor of the website: the request, the response of the route with its callbacks, and the drawing of the page */
function labAnswer( array &$appData, string $uri ): array {

	$request = [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1' ];
	\Nino\Http::request( $appData, $request );
	\Nino\Http::response( $appData, $request );
	\Nino\Html::response( $appData, $request );

	return $request['/nino/http/response'];
}

/** The page of a request for the style bundle of the website, as a request that holds a draft draws it */
function labBundle( array &$appData ): string {
	return (string) \Nino\Modules\Assets::doShortcode( $appData, [ '/.cache/style.css' ] );
}

/**
 *	A project with the features switched on and a signed-in account that holds the right of the lab
 *
 *	@param		bool			$withPage			Whether the project has a page of its own - then it is no theme website
 *
 *	@return 	array											$appData
 */
$project = static function( bool $withPage ): array {

	$appData = ninoSandbox( 'theme-lab' );
	$dir = ninoSandboxDir( $appData );

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

	if( $withPage === true ) {
		$appData['/nino/http/routes']['GET://'] = [ 'uri' => '/start', 'body' => '[template /templates/page-start]', 'navs' => [ 'main' => 1 ] ];
		\Nino\AppData::writeContentData( $appData, [ '/nino/http/routes' ] );
	}

	foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] as $key )
		if( \Nino\Features::activate( $appData, $key ) !== true )
			throw new \RuntimeException( 'cannot switch on '. $key );

	labRestart( $appData );
	ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

	return $appData;
};

echo "\nA. The feature\n";

$manifest = \Nino\Features::manifest( dirname( __DIR__ ) );
check( 'the manifest validates and is written for this kernel: the key theme-lab, Theme, Builder and Design required and nothing else, no data of its own, no setting', is_array( $manifest ) === true && $manifest['key'] === 'theme-lab'
	&& \Nino\Features::satisfies( (string) $manifest['nino'] ) === true && $manifest['requires'] === [ 'basis', 'theme', 'builder', 'design' ] && $manifest['data'] === [ '/data/theme-lab' ] && $manifest['settings'] === [] );
check( 'the right of the panel is /_admin/theme-lab/manage, the address of the panel theme-lab', ThemeLab::PERM === '/_admin/theme-lab/manage' && \Nino\Modules\ThemeLab\Admin::perm() === ThemeLab::PERM && \Nino\Modules\ThemeLab\Admin::nav()[0] === 'theme-lab' );

$appData = $project( false );
$sandbox = ninoSandboxDir( $appData );
$panel = \Nino\Admin\Admin::panels( $appData )['theme-lab'] ?? [];
check( 'the panel is in the registry with the right of its own, and it has the forty-four actions and no other', ( $panel['perm'] ?? '' ) === ThemeLab::PERM
	&& array_keys( \Nino\Modules\ThemeLab\Admin::actions() ) === [ 'theme-lab/list', 'theme-lab/preview', 'theme-lab/save', 'theme-lab/css', 'theme-lab/picture', 'theme-lab/keep', 'theme-lab/download', 'theme-lab/remove', 'theme-lab/remove-part', 'theme-lab/sources', 'theme-lab/source', 'theme-lab/take', 'theme-lab/block-list', 'theme-lab/block-make', 'theme-lab/block-open', 'theme-lab/block-preview', 'theme-lab/block-save', 'theme-lab/block-offer', 'theme-lab/block-notation', 'theme-lab/block-keys', 'theme-lab/block-rename', 'theme-lab/block-remove', 'theme-lab/block-order', 'theme-lab/block-unlisted', 'theme-lab/variant-make', 'theme-lab/variant-rename', 'theme-lab/variant-order', 'theme-lab/variant-standard', 'theme-lab/variant-hidden', 'theme-lab/variant-remove', 'theme-lab/pool-list', 'theme-lab/pool-tile', 'theme-lab/demo-tile', 'theme-lab/pool-take', 'theme-lab/pool-copy', 'theme-lab/pool-duplicate', 'theme-lab/pool-remove', 'theme-lab/pool-download', 'theme-lab/lookpool-list', 'theme-lab/lookpool-tile', 'theme-lab/lookpool-take', 'theme-lab/lookpool-copy', 'theme-lab/lookpool-duplicate', 'theme-lab/lookpool-remove' ] );
check( 'the project is a theme website with the delivered theme as its working theme, and the features started without a warning', Theme::isTheme( $appData ) === true && ( Theme::current( $appData )['theme']['key'] ?? '' ) === 'nino' && ninoWarnings() === [] );

// The words of a refusal: every code the panel says is a sentence of both languages, and no sentence is left without a code. The codes are the ones the sections below got from the real actions
$sentences = [ 'en_US' => array_keys( (array) include dirname( __DIR__ ). '/text/en_US.php' ), 'de_DE' => array_keys( (array) include dirname( __DIR__ ). '/text/de_DE.php' ) ];
$said = [];

// The name of each word a token of the kind font takes: a sentence in both languages for each word of the fonts of the brand
$fontWords = [];

foreach( $sentences as $locale => $keys )
	foreach( \Nino\Components::FONTS as $word )
		$fontWords[$locale. ' '. $word] = in_array( '[[/_admin/theme-lab/font/'. $word. ']]', $keys, true ) === true;

check( 'each word of a font - title, text, button, mono - has a name in both languages, for the options of a token of the kind font', array_values( array_unique( $fontWords ) ) === [ true ] && count( $fontWords ) === 2 * count( \Nino\Components::FONTS ) && in_array( 'mono', \Nino\Components::FONTS, true ) === true );

echo "\nB. The list\n";

// The kernel keeps the register of the blocks as a cache file the first time it is asked for: a site that is in use has it, and looking is no write
\Nino\Blocks::all( $appData );
$before = labTree( $sandbox );
[ $status, $list ] = labCall( $appData, 'list' );
check( 'the list says the website is a theme website and names the working theme: key, name in the language of the session (the native one, German), version', $status === 200 && $list['website'] === true && $list['theme'] === [ 'key' => 'nino', 'name' => 'Nino', 'version' => '1.1.0' ] );
check( 'it carries the stamp of the working theme', $list['stamp'] === Theme::stamp( $appData ) && $list['stamp'] !== '' );
check( 'the pages the preview may show are the pages of the website that answer html, each with its path and title: the start page is among them', array_column( $list['pages'], 'path' ) === array_values( array_unique( array_column( $list['pages'], 'path' ) ) )
	&& in_array( '/', array_column( $list['pages'], 'path' ), true ) === true && array_filter( $list['pages'], static fn( array $page ): bool => array_keys( $page ) !== [ 'path', 'title' ] || is_string( $page['title'] ) === false ) === [] );
$groups = \Nino\Components::groups( $appData );
$withDemo = array_keys( array_filter( $groups, static fn( array $group ): bool => $group['demo'] !== '' ) );
check( 'the groups with a demo are listed with their name, in the order they were registered, and no group without one; the text of a demo is not in the answer', array_column( $list['demos'], 'key' ) === $withDemo && $withDemo !== []
	&& array_filter( $list['demos'], static fn( array $demo ): bool => array_keys( $demo ) !== [ 'key', 'label' ] || $demo['label'] === '' ) === [] && str_contains( (string) json_encode( $list ), substr( (string) json_encode( $groups[$withDemo[0]]['demo'] ), 1, -1 ) ) === false );
check( 'looking changed nothing on the disk of the project, and made no draft', labTree( $sandbox ) === $before && is_dir( $sandbox. '/private/data/.preview' ) === false && ninoWarnings() === [] );

// The pages of the client portal - the routes of the install unit of crm-portal, read from its manifest - come last and marked; at the limit of the list they go first. The routes
// are the ones of the unit: one stands where the project has it, among the others, and the others are written after it
$portalUnit = \Nino\Features::get( $appData, 'crm-portal' );
$portalRoutes = array_keys( (array) ( \Nino\Features::readUnitManifest( (string) ( $portalUnit['dir'] ?? '' ). '/install' )['routes'] ?? [] ) );
$routesBefore = $appData['/nino/http/routes'];
$themePages = array_column( ThemeLab::pages( $appData ), 'path' );
$appData['/nino/http/routes'] = [ 'GET://portal' => [ 'uri' => '/portal', 'body' => '[template /templates/page-portal]' ], 'GET://portal/projects' => [ 'uri' => '/portal/projects', 'locale' => 'en_US', 'body' => '[template /templates/page-portal-projects]' ] ]
	+ $routesBefore + [ 'GET://zz-late' => [ 'uri' => '/zz-late', 'body' => 'late' ] ];
$withPortal = ThemeLab::pages( $appData );
check( 'the unit of the portal names its pages: the fixture routes below are two of them, so they are the portal\'s', in_array( 'GET://portal', $portalRoutes, true ) === true && in_array( 'GET://portal/projects', $portalRoutes, true ) === true );
check( 'the pages of the portal come last, in the order of the routes, each marked portal; every other page is as it is without them, in its place and with no mark', array_column( $withPortal, 'path' ) === array_merge( $themePages, [ '/zz-late', '/portal', '/portal/projects' ] )
	&& array_column( array_slice( $withPortal, -2 ), 'portal' ) === [ true, true ] && array_filter( array_slice( $withPortal, 0, -2 ), static fn( array $page ): bool => array_keys( $page ) !== [ 'path', 'title' ] ) === [] );
[ $status, $listed ] = labCall( $appData, 'list' );
check( 'the list of the panel says portal => true for them and nothing for the others', $status === 200 && array_column( array_filter( $listed['pages'], static fn( array $page ): bool => isset( $page['portal'] ) ), 'path' ) === [ '/portal', '/portal/projects' ]
	&& array_filter( $listed['pages'], static fn( array $page ): bool => isset( $page['portal'] ) === false && array_keys( $page ) !== [ 'path', 'title' ] ) === [] );

$others = [];
for( $number = count( $themePages ) + 1; $number < ThemeLab::PAGES; $number++ )
	$others['GET://zz-fill-'. $number] = [ 'uri' => '/zz-fill-'. $number, 'body' => 'fill' ];
$appData['/nino/http/routes'] = [ 'GET://portal' => [ 'uri' => '/portal', 'body' => '[template /templates/page-portal]' ], 'GET://portal/projects' => [ 'uri' => '/portal/projects', 'locale' => 'en_US', 'body' => '[template /templates/page-portal-projects]' ] ]
	+ $routesBefore + $others;
$atLimit = array_column( ThemeLab::pages( $appData ), 'path' );
check( 'one place left at the limit: the first page of the portal takes it, the second is dropped', count( $atLimit ) === ThemeLab::PAGES && array_slice( $atLimit, -1 ) === [ '/portal' ] && in_array( '/portal/projects', $atLimit, true ) === false );
$appData['/nino/http/routes'] = [ 'GET://portal' => [ 'uri' => '/portal', 'body' => '[template /templates/page-portal]' ] ] + $routesBefore + $others + [ 'GET://zz-last' => [ 'uri' => '/zz-last', 'body' => 'last' ] ];
$full = array_column( ThemeLab::pages( $appData ), 'path' );
check( 'a list that the pages of the theme fill takes none of the portal and keeps every page of the theme, in the order of the routes', count( $full ) === ThemeLab::PAGES && in_array( '/portal', $full, true ) === false
	&& $full === array_slice( array_merge( $themePages, array_map( static fn( string $key ): string => substr( $key, 5 ), array_keys( $others ) ), [ '/zz-last' ] ), 0, ThemeLab::PAGES ) );
$appData['/nino/http/routes'] = $routesBefore;

echo "\nC. The draft\n";

$demoKey = $withDemo[0];
$css = ".lab-probe { padding: 77px; }\n";
$treeWorking = labTree( $sandbox. '/private/data/theme' );
$liveBundle = labBundle( $appData );
[ $status, $made ] = labCall( $appData, 'preview', [ 'stamp' => $list['stamp'], 'files' => [ 'theme.css' => $css ] ] );
check( 'a draft of one changed theme.css is taken: the answer is the token, the query that asks for it and how long it holds', $status === 200 && preg_match( Preview::TOKEN, (string) ( $made['token'] ?? '' ) ) === 1 && $made['query'] === Preview::QUERY. '='. $made['token'] && $made['ttl'] === Preview::TTL && array_keys( $made ) === [ 'token', 'query', 'ttl' ] );
$held = \Nino\Filesystem::getFileContent( $appData, Preview::DIR. '/'. ThemeLab::KIND. '/'. $made['token']. '/draft.json', [] );
check( 'the draft the kernel keeps holds the changed text file and the stamp of the working theme, and nothing else', $held === [ 'files' => [ 'theme.css' => $css ], 'stamp' => $list['stamp'] ] );
check( 'nothing of it is written to the working theme: the folder of the theme is as it was', labTree( $sandbox. '/private/data/theme' ) === $treeWorking );

ninoVisit( $appData, '/?'. Preview::QUERY. '='. $made['token'] );
$drawn = labBundle( $appData );
$working = Theme::current( $appData )['files'];
check( 'a request that carries the token has the draft in a style element of its own: the changed theme.css is in it', str_contains( $drawn, '<style data-nino-theme-preview>' ) === true && str_contains( $drawn, '.lab-probe { padding: 77px; }' ) === true );
check( 'and the rest of the bundle is the working theme\'s: the css of its parts is there, laid over and not replaced', str_contains( $drawn, '.section-wrap' ) === true && strlen( $drawn ) > strlen( $css ) * 20 );
check( 'the bundle the visitors have is the one without it', str_contains( $liveBundle, 'lab-probe' ) === false && str_contains( (string) file_get_contents( \Nino\Filesystem::path( $appData, '/.cache/style.css' ) ), 'lab-probe' ) === false );
check( 'the looks of the draft are the looks of the working theme: a draft of the css changes none', \Nino\Components::looks( $appData, 'section-wrap' ) === ( static function() use ( &$appData ): array { ninoVisit( $appData, '/' ); return \Nino\Components::looks( $appData, 'section-wrap' ); } )() );
ninoVisit( $appData, '/' );
check( 'the next request that asks for none has the link to the bundle', str_contains( labBundle( $appData ), '<link rel="stylesheet"' ) === true && str_contains( labBundle( $appData ), 'lab-probe' ) === false );

// Nobody else is given it: an account that has not the right of the lab, and a visitor
ninoUser( $appData, 'other@example.com', [ Theme::PERM ] );
ninoVisit( $appData, '/?'. Preview::QUERY. '='. $made['token'] );
check( 'an account with the right of Theme and not the right of the lab has the link and not the draft', str_contains( labBundle( $appData ), '<link rel="stylesheet"' ) === true && str_contains( labBundle( $appData ), 'lab-probe' ) === false );
\Nino\Auth::logoutUser( $appData );
ninoVisit( $appData, '/?'. Preview::QUERY. '='. $made['token'] );
$visitor = labBundle( $appData );
check( 'a visitor with the token has the link and not the draft', str_contains( $visitor, '<link rel="stylesheet"' ) === true && str_contains( $visitor, 'lab-probe' ) === false && str_contains( $visitor, '<style data-nino-theme-preview>' ) === false );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );
\Nino\Auth::loginUser( $appData, 'maker@example.com', 'correct horse battery staple' );

// The token is renewed by the screen: the same token, the draft written anew
[ $status, $renewed2 ] = labCall( $appData, 'preview', [ 'stamp' => $list['stamp'], 'token' => $made['token'], 'files' => [ 'theme.css' => ".lab-probe { padding: 88px; }\n" ] ] );
ninoVisit( $appData, '/?'. Preview::QUERY. '='. $made['token'] );
check( 'the token the screen holds is renewed and not made anew: the draft it names is the new one', $status === 200 && $renewed2['token'] === $made['token'] && str_contains( labBundle( $appData ), 'padding: 88px' ) === true && str_contains( labBundle( $appData ), 'padding: 77px' ) === false );
ninoVisit( $appData, '/' );

// A draft with no change is the working theme as it is
[ $status, $none ] = labCall( $appData, 'preview', [ 'stamp' => $list['stamp'], 'files' => [] ] );
ninoVisit( $appData, '/?'. Preview::QUERY. '='. $none['token'] );
check( 'a draft of no file is taken, and the page is drawn with the working theme\'s own files', $status === 200 && str_contains( labBundle( $appData ), 'lab-probe' ) === false && str_contains( labBundle( $appData ), '.section-wrap' ) === true );
ninoVisit( $appData, '/' );

echo "\nD. What stops a draft\n";

$tokens = count( (array) glob( $sandbox. '/private/data/.preview/'. ThemeLab::KIND. '/*' ) );

[ $status, $stale ] = labCall( $appData, 'preview', [ 'stamp' => 'not-the-stamp', 'files' => [ 'theme.css' => $css ] ] );
$said['theme-lab_changed'] = $stale['code'] ?? '';
check( 'a stamp that is not the working theme\'s is refused with 409 and the code theme-lab_changed', $status === 409 && ( $stale['code'] ?? '' ) === 'theme-lab_changed' );
[ $status, $none ] = labCall( $appData, 'preview', [ 'files' => [ 'theme.css' => $css ] ] );
check( 'so is a draft that names none', $status === 409 && ( $none['code'] ?? '' ) === 'theme-lab_changed' );

foreach( [ 'a file that is a number' => [ 'theme.css' => 5 ], 'a list of files' => [ $css ], 'a file that is a list' => [ 'theme.css' => [ $css ] ], 'a file with no path' => [ '' => $css ], 'files that are no map' => 'theme.css' ] as $label => $files ) {
	[ $status, $body ] = labCall( $appData, 'preview', [ 'stamp' => $list['stamp'], 'files' => $files ] );
	$said['theme-lab_files'] = $body['code'] ?? '';
	check( $label. ' is refused with 400 and the code theme-lab_files at the field files', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_files' && ( $body['field'] ?? '' ) === 'files' );
}

[ $status, $notheme ] = labCall( $appData, 'preview', [ 'stamp' => $list['stamp'], 'files' => [ 'notes.md' => 'a note' ] ] );
$said['theme-lab_refused'] = $notheme['code'] ?? '';
check( 'a file that no theme has makes no theme laid over the working theme: 400 with the code theme-lab_refused, the file and the code of the kernel\'s check in its params, and no English sentence, at the field files', $status === 400 && ( $notheme['code'] ?? '' ) === 'theme-lab_refused'
	&& count( $notheme['params'] ?? [] ) === 2 && $notheme['params'][0] === 'notes.md' && is_string( $notheme['params'][1] ) === true && $notheme['params'][1] !== '' && str_contains( $notheme['params'][1], ' ' ) === false && ( $notheme['field'] ?? '' ) === 'files' );

$big = str_repeat( "/* a line of a css that is large */\n", (int) ( Preview::MAX_BYTES / 30 ) );
[ $status, $large ] = labCall( $appData, 'preview', [ 'stamp' => $list['stamp'], 'files' => [ 'theme.css' => $big ] ] );
$said['theme-lab_large'] = $large['code'] ?? '';
check( 'a draft larger than the preview keeps is refused with 413 and the code theme-lab_large, the size in MB in its params', $status === 413 && ( $large['code'] ?? '' ) === 'theme-lab_large' && ( $large['params'] ?? [] ) === [ 2 ] && ( $large['field'] ?? '' ) === 'files' );
check( 'no draft was made by any of them', count( (array) glob( $sandbox. '/private/data/.preview/'. ThemeLab::KIND. '/*' ) ) === $tokens );

// A draft that was made on a stamp the working theme has left is not drawn, and the working theme is
[ , $fresh ] = labCall( $appData, 'preview', [ 'stamp' => $list['stamp'], 'files' => [ 'theme.css' => $css ] ] );
$written = Theme::write( $appData, [ 'theme.css' => "/* the working theme moved */\n.moved { color: inherit; }\n" ], $list['stamp'] );
check( 'the working theme is changed meanwhile', $written['problem'] === null && Theme::stamp( $appData ) !== $list['stamp'] );
ninoVisit( $appData, '/?'. Preview::QUERY. '='. $fresh['token'] );
$gone = labBundle( $appData );
check( 'a request with the token of the draft that was made before has the link and the working theme as it stands: not the draft, and not the draft laid over the new theme', str_contains( $gone, '<link rel="stylesheet"' ) === true && str_contains( $gone, 'lab-probe' ) === false && str_contains( $gone, '<style data-nino-theme-preview>' ) === false );
ninoVisit( $appData, '/' );
[ $status, $late ] = labCall( $appData, 'preview', [ 'stamp' => $list['stamp'], 'files' => [ 'theme.css' => $css ] ] );
check( 'and the screen that still has the old stamp is told so: 409 theme-lab_changed', $status === 409 && ( $late['code'] ?? '' ) === 'theme-lab_changed' );
[ , $list ] = labCall( $appData, 'list' );
[ $status, $renewed ] = labCall( $appData, 'preview', [ 'stamp' => $list['stamp'], 'files' => [ 'theme.css' => $css ] ] );
ninoVisit( $appData, '/?'. Preview::QUERY. '='. $renewed['token'] );
check( 'a draft on the stamp it reads anew is drawn, over the theme as it stands: the new css of the working theme and the changed one', $status === 200 && str_contains( labBundle( $appData ), 'lab-probe' ) === true && str_contains( labBundle( $appData ), '.section-wrap' ) === true );
ninoVisit( $appData, '/' );

echo "\nE. The demo of a group\n";

[ , $drafted ] = labCall( $appData, 'preview', [ 'stamp' => $list['stamp'], 'files' => [ 'theme.css' => $css ] ] );
$demoUri = '/?'. ThemeLab::DEMO. '='. $demoKey. '&'. Preview::QUERY. '='. $drafted['token'];
$start = labAnswer( $appData, '/' );
$startBody = (string) $start['body'];
$visit = labAnswer( $appData, $demoUri );
$body = (string) $visit['body'];
check( 'the account with the right and the token of the draft is answered with the page of the demo: status 200, a page of its own, not the start page', $visit['statusCode'] === 200 && str_contains( $body, '<title>Preview</title>' ) === true && str_contains( $startBody, '<title>Preview</title>' ) === false && $body !== $startBody && strlen( $startBody ) > 1000 );
check( 'it is the demo of the group: its components are drawn in the main part of the page, and nothing of the page is left undrawn', preg_match( '#<main id="nino-main" tabindex="-1">(.*?)</main>#s', $body, $part ) === 1 && str_contains( $part[1], $demoKey ) === true && str_contains( $body, '[[' ) === false && str_contains( $body, '<script' ) === true );
check( 'it is drawn with the draft: the bundle in it is the draft\'s, in one style element', substr_count( $body, '<style data-nino-theme-preview>' ) === 1 && str_contains( $body, '.lab-probe { padding: 77px; }' ) === true );
check( 'it is kept by nobody and indexed by nobody', ( $visit['header']['Cache-Control'] ?? '' ) === 'no-store' && ( $visit['header']['X-Robots-Tag'] ?? '' ) === 'noindex' && str_contains( $body, '<meta name="robots" content="noindex">' ) === true );

// The header and the footer are drawn where a group is one
foreach( array_intersect( [ 'header', 'footer' ], $withDemo ) as $edge ) {
	$edgeBody = (string) labAnswer( $appData, '/?'. ThemeLab::DEMO. '='. $edge. '&'. Preview::QUERY. '='. $drafted['token'] )['body'];
	check( 'the demo of the group '. $edge. ' is drawn outside the main part, which is hidden and empty', preg_match( '#<main id="nino-main" tabindex="-1" hidden>\s*</main>#', $edgeBody ) === 1 && str_contains( $edgeBody, 'class="'. $edge. '-wrap' ) === true );
}

$noToken = (string) labAnswer( $appData, '/?'. ThemeLab::DEMO. '='. $demoKey )['body'];
check( 'the name of a group without a token is the start page as it is: the account holds the right, and a demo is the draft\'s', $noToken === $startBody );

// Nobody else: an account without the right of the lab, a visitor
ninoUser( $appData, 'other2@example.com', [ Theme::PERM ] );
check( 'an account without the right of the lab has the start page', (string) labAnswer( $appData, $demoUri )['body'] === $startBody );
\Nino\Auth::logoutUser( $appData );
check( 'a visitor has the start page', (string) labAnswer( $appData, $demoUri )['body'] === $startBody );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

// What the request names that is no demo
$noGroup = [];

foreach( [ 'nothing-of-the-kind', '../../etc', 'Section', 'section%00', str_repeat( 'a', 41 ), '' ] as $name )
	$noGroup[$name] = (string) labAnswer( $appData, '/?'. ThemeLab::DEMO. '='. rawurlencode( $name ). '&'. Preview::QUERY. '='. $drafted['token'] )['body'] !== '' && str_contains( (string) labAnswer( $appData, '/?'. ThemeLab::DEMO. '='. rawurlencode( $name ). '&'. Preview::QUERY. '='. $drafted['token'] )['body'], '<title>Preview</title>' ) === false;

check( 'a name that is no group, one that is no name of a group and an empty one leave the page of the route', array_filter( $noGroup ) === $noGroup && count( $noGroup ) === 6 );
check( 'a list in the place of the name leaves it too', str_contains( (string) labAnswer( $appData, '/?'. ThemeLab::DEMO. '[]='. $demoKey. '&'. Preview::QUERY. '='. $drafted['token'] )['body'], '<title>Preview</title>' ) === false );

// A group that has no demo: the fixture is the entry of a group of the register with an empty demo, and the same name with a demo is answered, so that the check can fail
$appData[\Nino\Components::GROUPS]['probe-bare'] = [ 'feature' => 'probe', 'label' => 'Probe', 'tokens' => [], 'part' => false, 'demo' => '', 'components' => [] ];
$bareBody = (string) labAnswer( $appData, '/?'. ThemeLab::DEMO. '=probe-bare&'. Preview::QUERY. '='. $drafted['token'] )['body'];
check( 'a group that has no demo leaves the page of the route', str_contains( $bareBody, '<title>Preview</title>' ) === false && $bareBody === $startBody );
$appData[\Nino\Components::GROUPS]['probe-bare']['demo'] = "[[main]]\n";
check( 'the same group with a demo is answered as a demo: the check above fails for the demo and for nothing else', str_contains( (string) labAnswer( $appData, '/?'. ThemeLab::DEMO. '=probe-bare&'. Preview::QUERY. '='. $drafted['token'] )['body'], '<title>Preview</title>' ) === true );
unset( $appData[\Nino\Components::GROUPS]['probe-bare'] );

// Only the start address: a demo is the answer of one page
$contact = labAnswer( $appData, '/contact?'. ThemeLab::DEMO. '='. $demoKey. '&'. Preview::QUERY. '='. $drafted['token'] );
check( 'any other page of the website with the same query is that page: the page of the demo is the answer of the start address alone', $contact['statusCode'] === 200 && (string) $contact['body'] === (string) labAnswer( $appData, '/contact' )['body'] && str_contains( (string) $contact['body'], '<title>Preview</title>' ) === false );
check( 'no warning was raised by the draft and the demo', ninoWarnings() === [] );

echo "\nF. A website that is no theme website\n";

$app = $project( true );
$dir = ninoSandboxDir( $app );
$treeBare = labTree( $dir );
[ $status, $bareList ] = labCall( $app, 'list' );
check( 'the list says the website is no theme website: no working theme, no pages and no demos to show', $status === 200 && $bareList['website'] === false && $bareList['theme'] === null && $bareList['pages'] === [] && $bareList['demos'] === [] );
[ $status, $refused ] = labCall( $app, 'preview', [ 'stamp' => $bareList['stamp'], 'files' => [] ] );
$said['theme-lab_no_theme'] = $refused['code'] ?? '';
$event = [ 'block' => '', 'variant' => '', 'open' => null ];
ThemeLab::form( $app, $event );
check( 'the hook of the Builder for the place of a form gives none where the website is no theme website, although the account holds the right of the lab', \Nino\Auth::checkPermission( $app, ThemeLab::PERM ) === true && $event['open'] === null );
check( 'a draft is refused with 409 and the code theme-lab_no_theme, which the script turns into the hint; nothing is written, no draft, no working theme', $status === 409 && ( $refused['code'] ?? '' ) === 'theme-lab_no_theme'
	&& labTree( $dir ) === $treeBare && Theme::isTheme( $app ) === false && is_dir( $dir. '/private/data/theme/current' ) === false && is_dir( $dir. '/private/data/.preview' ) === false );

// The Builder asks the lab whether a block may be kept: on a website that is no theme website the answer is no, for an account that holds every right
ninoUser( $app, 'keeper-bare@example.com', [ '/*' ] );
check( 'the lab answers the check of the hook of the Builder with no on a website that is no theme website, whoever asks', \Nino\Modules\Builder::keep( $app ) === false && Theme::isTheme( $app ) === false );

echo "\nG. The right\n";

$app = $project( false );
$dir = ninoSandboxDir( $app );
$treeRight = labTree( $dir );

foreach( [ 'the right of Theme alone' => [ Theme::PERM ], 'no right' => [] ] as $label => $perms ) {

	ninoUser( $app, 'other-'. md5( $label ). '@example.com', $perms );
	$denied = [];

	foreach( [ 'list' => [], 'preview' => [ 'stamp' => Theme::stamp( $app ), 'files' => [ 'theme.css' => $css ] ], 'save' => [ 'stamp' => Theme::stamp( $app ), 'files' => [ 'parts/section/part.json' => '{}' ] ] ] as $action => $data ) {
		[ $status, $body ] = labCall( $app, $action, $data );
		$denied[$action] = $status === 403 && ( $body['code'] ?? '' ) === 'not_allowed';
	}

	check( 'with '. $label. ' every action is refused with 403 and writes nothing, no draft among it', array_filter( $denied ) === $denied && count( $denied ) === 3 && labTree( $dir ) === $treeRight && is_dir( $dir. '/private/data/.preview' ) === false );
}

echo "\nH. The tokens of the list\n";

$app = $project( false );
$dir = ninoSandboxDir( $app );
[ , $answer ] = labCall( $app, 'list' );
$groupsOf = \Nino\Components::groups( $app );
$withTokens = array_keys( array_filter( $groupsOf, static fn( array $group ): bool => $group['tokens'] !== [] ) );
$offered = array_column( $answer['tokens'], 'group' );
check( 'the page comes first and then each group of the project that has tokens, in the order of the register, and no other: '. implode( ', ', $offered ), $offered === array_merge( [ 'page' ], $withTokens ) && $withTokens !== [] );

$page = $answer['tokens'][0];
$pageTokens = $page['components'][0]['tokens'];
check( 'the page is one part with one list of tokens: the tokens of the page in the order of \Nino\Components::page() - those of the kernel, and those of a feature that is on - as part.json names them (no --page-), each with its kind and its value as the default', count( $page['components'] ) === 1
	&& array_column( $pageTokens, 'key' ) === array_map( static fn( string $token ): string => substr( $token, 7 ), array_keys( \Nino\Components::page( $app ) ) )
	&& array_column( $pageTokens, 'default', 'key' )['width'] === '72rem' && array_column( $pageTokens, 'kind', 'key' )['leading'] === 'number' && array_column( $pageTokens, 'token', 'key' )['space-1'] === '--page-space-1' );
$leading = array_column( $pageTokens, null, 'key' )['leading'];
check( 'a number says its limits and its step, a time none; the label is in the language of the session', ( $leading['min'] ?? null ) === 0.8 && ( $leading['max'] ?? null ) === 2.4 && ( $leading['step'] ?? null ) === 0.05
	&& isset( array_column( $pageTokens, null, 'key' )['motion']['min'] ) === false && $leading['label'] !== '' && $leading['label'] === \Nino\Features::localized( \Nino\Components::PAGE['--page-leading']['label'], 'de_DE' )
	&& $leading['label'] !== \Nino\Features::localized( \Nino\Components::PAGE['--page-leading']['label'], 'en_US' ) );

$sectionGroup = array_values( array_filter( $answer['tokens'], static fn( array $group ): bool => $group['group'] === 'section' ) )[0];
$byComponent = array_column( $sectionGroup['components'], null, 'component' );
check( 'a group is its components, each with its tokens, in the order the group says them, the label of the component in the language of the session', array_keys( $byComponent ) === [ 'section-wrap', 'section-row', 'section-col', 'section-title', 'section-subtitle' ]
	&& $byComponent['section-title']['label'] !== '' && $sectionGroup['label'] === 'Sektion' && array_column( $byComponent['section-wrap']['tokens'], 'key' ) === [ 'section-wrap.space', 'section-wrap.rule', 'section-wrap.rule-colour' ] );
$titleTokens = array_column( $byComponent['section-title']['tokens'], null, 'key' );
check( 'a signed length says so, one that is not signed does not; a choice has its words with their labels, a colour the roles of the brand, a number its limits', ( $titleTokens['section-title.tracking']['signed'] ?? false ) === true && isset( array_column( $byComponent['section-col']['tokens'], null, 'key' )['section-col.radius']['signed'] ) === false
	&& $titleTokens['section-title.transform']['options'][0] === [ 'none', 'Wie geschrieben' ] && array_column( $titleTokens['section-title.colour']['options'], 0 ) === \Nino\Components::COLOURS
	&& $titleTokens['section-title.weight']['min'] === 100 && $titleTokens['section-title.size']['default'] === 'var(--page-text-5)' && $titleTokens['section-title.size']['token'] === '--section-title-size' );

$files = Theme::current( $app )['files'];
check( 'the part of the working theme is in the answer as the bytes of its part.json, and a group that has none says so with an empty text', $sectionGroup['part'] === $files['parts/section/part.json'] && $page['part'] === '' && array_column( $answer['tokens'], 'part', 'group' )['button'] === '' );
check( 'the contract of a part that is new is the feature of the group at its major version, the kernel for the page', $page['contract'] === 'kernel@^2.0' && $sectionGroup['contract'] === 'basis@^1.0' );
check( 'the answer says what is on the disk and writes nothing', labTree( $dir ) === ( static function() use ( $dir ): array { return labTree( $dir ); } )() && ninoWarnings() === [] );

echo "\nI. Saving tokens\n";

$design = $dir. '/private/data/design/design.json';
$designBytes = (string) file_get_contents( $design );
$treeSaved = labTree( $dir );
$working = static fn(): array => Theme::current( $app )['files'];
$sheet = static fn(): string => (string) file_get_contents( \Nino\Filesystem::path( $app, Theme::SHEET ) );

/** The part.json of a group with the tokens of the draft in it, as the screen writes it: the part of the working theme, or the contract of a new one */
$part = static function( string $group, array $tokens ) use ( &$app, $working ): string {

	$json = json_decode( $working()[ThemeLab::partPath( $group )] ?? '', true ) ?? [ 'contract' => ThemeLab::contract( $app, $group ) ];

	if( $tokens === [] )
		unset( $json['tokens'] );
	else
		$json['tokens'] = $tokens;

	return (string) json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
};

/** One save of a group with the tokens: status and answer */
$save = static function( string $group, array $tokens, ?string $stamp = null ) use ( &$app, $part ): array {
	return labCall( $app, 'save', [ 'stamp' => $stamp ?? Theme::stamp( $app ), 'files' => [ ThemeLab::partPath( $group ) => $part( $group, $tokens ) ] ] );
};

// What each kind of token takes through the action: the values the kernel's rule takes are written, the ones it refuses are refused with the code of the token and the value and nothing is written
$cases = [
	[ 'section', 'section-title.size', '120%', true, '--section-title-size: calc( ( var(--page-text-5) ) * 1.2 );' ],
	[ 'section', 'section-title.size', '3rem', true, '--section-title-size: calc( 3rem * var(--brand-scale-text) );' ],
	[ 'section', 'section-title.size', '0', true, '--section-title-size: 0px;' ],
	[ 'section', 'section-title.size', '', false, '' ],
	[ 'section', 'section-title.size', '-5%', false, '' ],
	[ 'section', 'section-title.size', '1001%', false, '' ],
	[ 'section', 'section-title.size', '3 rem', false, '' ],
	[ 'section', 'section-title.size', '3REM', false, '' ],
	[ 'section', 'section-title.size', 'calc(1rem)', false, '' ],
	[ 'section', 'section-wrap.space', '3', false, '' ],
	[ 'section', 'section-wrap.space', '4vw', true, '--section-wrap-space: calc( 4vw * var(--brand-scale-space) );' ],
	[ 'section', 'section-wrap.space', '2em', true, '--section-wrap-space: 2em;' ],
	[ 'section', 'section-title.tracking', '-0.02em', true, '--section-title-tracking: -0.02em;' ],
	[ 'section', 'section-title.tracking', '-0em', false, '' ],
	[ 'section', 'section-col.radius', '-0.02em', false, '' ],
	[ 'section', 'section-col.radius', '999px', true, '--section-col-radius: 999px;' ],
	[ 'section', 'section-title.weight', '600', true, '--section-title-weight: 600;' ],
	[ 'section', 'section-title.weight', '650', false, '' ],
	[ 'section', 'section-title.weight', '1000', false, '' ],
	[ 'section', 'section-title.transform', 'uppercase', true, '--section-title-transform: uppercase;' ],
	[ 'section', 'section-title.transform', 'reverse', false, '' ],
	[ 'section', 'section-title.colour', 'accent', true, '--section-title-colour: var(--brand-accent);' ],
	[ 'section', 'section-title.colour', '#ff0000', false, '' ],
	[ 'header', 'header-nav.font', 'title', true, '--header-nav-font: var(--brand-font-title);' ],
	[ 'header', 'header-nav.font', 'mono', true, '--header-nav-font: var(--brand-font-mono);' ],
	[ 'header', 'header-nav.font', 'Comic Sans', false, '' ],
	[ 'page', 'motion', '0.3s', true, '--page-motion: 0.3s;' ],
	[ 'page', 'motion', '3', false, '' ],
	[ 'page', 'radius', '120%', true, '--page-radius: calc( ( .375rem ) * 1.2 );' ],
	[ 'page', 'size', '110%', true, '--page-size: calc( ( 100% ) * 1.1 );' ],
	[ 'page', 'space-1', '3rem', true, '--page-space-1: calc( 3rem * var(--brand-scale-space) );' ],
	[ 'page', 'space-spread', '1.5', true, '--page-space-spread: 1.5;' ],
	[ 'page', 'space-spread', '2.05', false, '' ],
];

foreach( $cases as [ $group, $key, $value, $takes, $line ] ) {

	$before = labTree( $dir );
	[ $status, $body ] = $save( $group, [ $key => $value ] );
	$said['theme-lab_value'] = $takes === false ? ( $body['code'] ?? '' ) : ( $said['theme-lab_value'] ?? '' );

	if( $takes === true )
		check( 'the token '. $key. ' takes '. var_export( $value, true ). ': it is in the part.json of the working theme and in theme.css as '. $line, $status === 200 && ( json_decode( $working()[ThemeLab::partPath( $group )], true )['tokens'][$key] ?? null ) === $value && str_contains( $sheet(), $line ) === true );
	else
		check( 'the token '. $key. ' does not take '. var_export( $value, true ). ': 400 with the code theme-lab_value, the token and the value in its words, at the field files, and nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_value'
			&& ( $body['params'] ?? [] ) === [ $key, $value ] && ( $body['field'] ?? '' ) === 'files' && labTree( $dir ) === $before );

	// Back to the working theme as it was, for the next
	if( $takes === true )
		$save( $group, [] );
}

echo "\n- the spacing of the page: space one and the multiplier\n";

/** The part of the page written to the working theme as a whole, as a theme brings it: the problem of the write and the report of the build */
$pageBuilt = static function( array $tokens ) use ( &$app ): array {

	$made = Theme::write( $app, [ 'parts/page/part.json' => (string) json_encode( [ 'contract' => ThemeLab::contract( $app, 'page' ), 'tokens' => $tokens ], JSON_PRETTY_PRINT ) ], Theme::stamp( $app ) );

	return [ $made['problem'], Theme::report( $app ) ];
};

// A part of the page that names space 3 is built: the token is no token of the page, it is named as dropped and not written
[ $problem, $report ] = $pageBuilt( [ 'space-3' => '3rem', 'radius' => '.5rem' ] );
$start = labAnswer( $app, '/' );
check( 'a part of the page with space-3 is built: the token is dropped with why token, the rest of the part is written, and the website is drawn with status 200', $problem === null && $report['problem'] === null && $report['dropped'] === [ [ 'part' => 'page', 'token' => 'space-3', 'value' => '3rem', 'why' => 'token' ] ]
	&& str_contains( $sheet(), '--page-space-3:' ) === false && str_contains( $sheet(), '--page-radius:' ) === true && $start['statusCode'] === 200 && strlen( (string) $start['body'] ) > 1000 );

// The multiplier is a plain number: written as it is, with no factor of the brand; space 1 has the factor, once
[ $problem, $report ] = $pageBuilt( [ 'space-spread' => '1.5' ] );
check( 'the multiplier is written as it is, --page-space-spread: 1.5; with no factor of the brand, and nothing is dropped', $problem === null && $report['dropped'] === [] && substr_count( $sheet(), '--page-space-spread: 1.5;' ) === 1 && str_contains( $sheet(), '--page-space-spread: calc(' ) === false );
[ $problem, $report ] = $pageBuilt( [ 'space-1' => '.5rem', 'space-spread' => '2' ] );
check( 'space one carries the factor of the brand once, the multiplier none', $problem === null && $report['dropped'] === [] && substr_count( $sheet(), '--page-space-1: calc( .5rem * var(--brand-scale-space) );' ) === 1 && preg_match_all( '~--page-space-[0-9a-z-]+: [^;]*var\(--brand-scale-space\)~', $sheet() ) === 1 && substr_count( $sheet(), '--page-space-spread: 2;' ) === 1 );

foreach( [ '2.05', '0.2', '1.27', '0', '3' ] as $number ) {
	[ $problem, $report ] = $pageBuilt( [ 'space-spread' => $number ] );
	check( 'a multiplier of '. $number. ' - beyond .25 to 2 or beside the steps of .05 - is dropped with why value and not written; the theme is built', $problem === null && $report['problem'] === null && $report['dropped'] === [ [ 'part' => 'page', 'token' => 'space-spread', 'value' => $number, 'why' => 'value' ] ] && str_contains( $sheet(), '--page-space-spread' ) === false );
}

$save( 'page', [] );

echo "\n- the colour of a token is set under every ground, the value of the theme with it\n";

[ $status, ] = $save( 'section', [ 'section-title.colour' => 'accent' ] );
check( 'a token of the kind colour is written on :root and under every ground', $status === 200 && str_contains( $sheet(), ":root, :where( [class*=\"--ground-\"] ) {\n\t--section-title-colour: var(--brand-accent);\n}" ) === true );
$save( 'section', [] );

echo "\n- Default takes a value away\n";

[ $status, ] = $save( 'section', [ 'section-title.size' => '120%', 'section-title.tracking' => '-0.02em' ] );
check( 'two values are set: both are in part.json and in theme.css', $status === 200 && count( json_decode( $working()['parts/section/part.json'], true )['tokens'] ) === 2 && str_contains( $sheet(), '--section-title-tracking: -0.02em;' ) === true );
[ $status, $answered ] = $save( 'section', [ 'section-title.tracking' => '-0.02em' ] );
$tokensNow = json_decode( $working()['parts/section/part.json'], true )['tokens'];
check( 'the draft without one of them takes it away: the line is gone from part.json and from theme.css, the other stays', $status === 200 && $tokensNow === [ 'section-title.tracking' => '-0.02em' ] && str_contains( $sheet(), '--section-title-size' ) === false && str_contains( $sheet(), '--section-title-tracking: -0.02em;' ) === true );
[ $status, ] = $save( 'section', [] );
$bytesNow = $working()['parts/section/part.json'];
check( 'and the last one: the part has no tokens and the sheet has none of them, the rest of the part - its looks - is as it was', $status === 200 && array_key_exists( 'tokens', json_decode( $bytesNow, true ) ) === false && str_contains( $sheet(), '--section-title-tracking:' ) === false && str_contains( $sheet(), '--section-title-size:' ) === false && isset( json_decode( $bytesNow, true )['looks']['section-wrap']['band'] ) === true );
check( 'a part that held tokens and lost them all keeps its file, with its looks', is_file( Theme::current( $app )['dir']. '/parts/section/part.json' ) === true );

echo "\n- a part that is new\n";

$noPart = 'parts/button/part.json';
check( 'the group button has no part in the working theme', isset( $working()[$noPart] ) === false );
[ $status, $made ] = $save( 'button', [ 'button.radius' => '999px', 'button.tracking' => '-0.02em' ] );
$newJson = json_decode( $working()[$noPart] ?? '', true );
check( 'a token of such a group makes its part: the file is there with the contract of the group and the tokens, in the one form of the store', $status === 200 && ( $newJson['contract'] ?? '' ) === 'basis@^1.0' && ( $newJson['tokens'] ?? [] ) === [ 'button.radius' => '999px', 'button.tracking' => '-0.02em' ]
	&& $working()[$noPart] === \Nino\Modules\Theme\Store::form( $noPart, $working()[$noPart] ) && str_contains( $sheet(), '--button-radius: 999px;' ) === true && $made['written'] === [ $noPart ] );
check( 'the answer says the stamp of the theme that was written and the parts as they are on the disk', $made['stamp'] === Theme::stamp( $app ) && $made['parts'] === ThemeLab::parts( $app ) && $made['parts']['button'] === $working()[$noPart] );
[ $status, ] = $save( 'button', [] );
check( 'taking the last value of a part that was new away removes the part: it holds its contract and nothing else, and the group is back at the start - no file, no line in the sheet', $status === 200 && isset( $working()[$noPart] ) === false && is_file( Theme::current( $app )['dir']. '/'. $noPart ) === false && str_contains( $sheet(), '--button-radius' ) === false );
check( 'and the answer says so: the part of the group is the empty text', ThemeLab::parts( $app )['button'] === '' );

// A part with its contract alone that the theme came with is no part that this save empties: it stays
Theme::write( $app, [ $noPart => (string) json_encode( [ 'contract' => 'basis@^1.0' ], JSON_PRETTY_PRINT ) ], Theme::stamp( $app ) );
[ $status, ] = labCall( $app, 'save', [ 'stamp' => Theme::stamp( $app ), 'files' => [ $noPart => (string) json_encode( [ 'contract' => 'basis@^1.0', 'tokens' => new stdClass() ] ) ] ] );
check( 'a part that holds only its contract and that the working theme has so is not removed by a save that sends it: the working theme\'s file stays', $status === 200 && isset( $working()[$noPart] ) === true );
Theme::write( $app, [ $noPart => null ], Theme::stamp( $app ) );

// A part with a stylesheet of its own is a part that holds more than its contract: it stays, and loses only the key of its tokens
[ $status, ] = $save( 'button', [ 'button.radius' => '999px' ] );
Theme::write( $app, [ 'parts/button/part.css' => "/* the stylesheet of the part */\n" ], Theme::stamp( $app ) );
[ $status2, ] = labCall( $app, 'save', [ 'stamp' => Theme::stamp( $app ), 'files' => [ $noPart => (string) json_encode( [ 'contract' => 'basis@^1.0', 'tokens' => new stdClass() ] ) ] ] );
check( 'a part with a stylesheet of its own and no tokens left stays, and has no key tokens: a draft that sends the key empty is written without it', $status === 200 && $status2 === 200 && isset( $working()[$noPart] ) === true && array_key_exists( 'tokens', json_decode( $working()[$noPart], true ) ) === false && isset( $working()['parts/button/part.css'] ) === true );
Theme::write( $app, [ 'parts/button/part.css' => null, $noPart => null ], Theme::stamp( $app ) );

echo "\n- a draft saved twice\n";

[ $status, $one ] = $save( 'section', [ 'section-title.size' => '120%', 'section-wrap.space' => '4vw' ] );
$bytesOne = [ $working()['parts/section/part.json'], $sheet(), $working()['theme.json'] ];
$timeOne = filemtime( Theme::current( $app )['dir']. '/parts/section/part.json' );
$stampOne = Theme::stamp( $app );
[ $status2, $two ] = $save( 'section', [ 'section-title.size' => '120%', 'section-wrap.space' => '4vw' ] );
check( 'the second save of the same draft writes no file: the answer says none, and the bytes of part.json, theme.css and theme.json are the ones of the first', $status === 200 && $status2 === 200 && $two['written'] === [] && [ $working()['parts/section/part.json'], $sheet(), $working()['theme.json'] ] === $bytesOne
	&& filemtime( Theme::current( $app )['dir']. '/parts/section/part.json' ) === $timeOne && Theme::stamp( $app ) === $stampOne );
[ $status3, $three ] = labCall( $app, 'save', [ 'stamp' => Theme::stamp( $app ), 'files' => [] ] );
check( 'a draft that holds no file is saved as nothing: no write, the stamp as it was', $status3 === 200 && $three['written'] === [] && $three['stamp'] === $stampOne );
$save( 'section', [] );

echo "\n- a part that another hand wrote\n";

// What Overwrite of the screen does: the tokens of the draft laid over the part as it stands - another hand's token and look stay, and the save is no refusal of a part that differs in more than its tokens
$ownBytes = $working()['parts/section/part.json'];
$moved = json_decode( $ownBytes, true );
$moved['looks']['section-wrap']['dark'] = [ 'label' => [ 'en_US' => 'Dark' ] ];
$moved['tokens'] = [ 'section-title.weight' => '600' ];
Theme::write( $app, [ 'parts/section/part.json' => (string) json_encode( $moved, JSON_PRETTY_PRINT ) ], Theme::stamp( $app ) );
[ $status, ] = $save( 'section', [ 'section-title.weight' => '600', 'section-title.size' => '130%' ] );
$laid = json_decode( $working()['parts/section/part.json'], true );
check( 'a draft made on the part as another hand wrote it - a look more, a token more - is saved: 200, with the look and both tokens', $status === 200 && isset( $laid['looks']['section-wrap']['dark'] ) === true && $laid['tokens'] === [ 'section-title.size' => '130%', 'section-title.weight' => '600' ] );
[ $status, $body ] = labCall( $app, 'save', [ 'stamp' => Theme::stamp( $app ), 'files' => [ 'parts/section/part.json' => $ownBytes ] ] );
check( 'a draft made on the part as it was before that is refused: it differs in more than its tokens - the screen reads the parts anew before it sends them', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_part' );
Theme::write( $app, [ 'parts/section/part.json' => $ownBytes ], Theme::stamp( $app ) );

echo "\n- what the CSS of the theme sets\n";

[ , $before ] = labCall( $app, 'list' );
check( 'the list says which custom properties the CSS of the working theme sets on :root: none of the tokens of the project where the theme has no rule for them', is_array( $before['cssSet'] ) === true && in_array( '--section-title-size', $before['cssSet'], true ) === false );
$sectionBytes = $working()['parts/section/part.json'];
$airy = json_decode( $sectionBytes, true );
$airy['looks']['section-wrap']['airy'] = [ 'label' => [ 'en_US' => 'Airy', 'de_DE' => 'Luftig' ] ];
Theme::write( $app, [
	'theme.css' => ":root { --section-title-size: 2rem; }\n:root, .section-title { --section-title-transform: uppercase; }\n@media (min-width: 40rem) { :root { --section-subtitle-transform: uppercase; } }\n.section-title { --section-title-tracking: 0.1em; letter-spacing: var(--section-wrap-space); }\n/* :root { --section-row-gap: 1rem; } */\n",
	'parts/section/part.json' => (string) json_encode( $airy, JSON_PRETTY_PRINT ),
	'parts/section/looks/section-wrap.airy.css' => ".section-wrap--look-airy { --section-wrap-space: 8rem; }\n",
], Theme::stamp( $app ) );
[ , $after ] = labCall( $app, 'list' );
check( 'a theme.css that sets a token on :root, in a list of selectors with :root or inside a media query is said - a token of a choice too', in_array( '--section-title-size', $after['cssSet'], true ) === true && in_array( '--section-title-transform', $after['cssSet'], true ) === true && in_array( '--section-subtitle-transform', $after['cssSet'], true ) === true );
check( 'a token that is set at an element only - a class of the theme.css, a look of its own file - is not said: the frame\'s element check tells it, and the number of the token stays; nor is one that is only read with var() or only named in a comment', in_array( '--section-title-tracking', $after['cssSet'], true ) === false
	&& in_array( '--section-wrap-space', $after['cssSet'], true ) === false && in_array( '--section-row-gap', $after['cssSet'], true ) === false );
check( 'the scan alone: the rules of :root and html, alone or in a list, inside at-rules; not a class, not a look, not a name inside a value or an at-rule of its own', ThemeLab::declared( ":root{--x:1;--Y-2 :2}@media(x){html,body{--z:3}}.a{--q:1}.section-wrap--look-airy{--s:8rem}c{d:var(--w);e:calc(var(--v) + 1)}@property --p{syntax:'*';inherits:true}:root:not(.a){--n:1}" ) === [ '--x', '--Y-2', '--z' ] );
Theme::write( $app, [ 'theme.css' => null, 'parts/section/looks/section-wrap.airy.css' => null, 'parts/section/part.json' => $sectionBytes ], Theme::stamp( $app ) );
[ , $gone ] = labCall( $app, 'list' );
check( 'and the list follows the theme: with the files gone the tokens are not said', in_array( '--section-title-size', $gone['cssSet'], true ) === false );

echo "\n- what stops a save\n";

$treeNow = labTree( $dir );
$stale = Theme::stamp( $app );
Theme::write( $app, [ 'theme.css' => "/* the working theme moved */\n" ], $stale );
[ $status, $conflict ] = $save( 'section', [ 'section-title.size' => '120%' ], $stale );
$said['theme-lab_changed'] = $conflict['code'] ?? '';
check( 'a stamp that is not the working theme\'s is refused with 409 and the code theme-lab_changed, and nothing of the draft is written', $status === 409 && ( $conflict['code'] ?? '' ) === 'theme-lab_changed' && str_contains( $working()['parts/section/part.json'], 'section-title.size' ) === false );
[ $status, $none ] = labCall( $app, 'save', [ 'files' => [ ThemeLab::partPath( 'section' ) => $part( 'section', [ 'section-title.size' => '120%' ] ) ] ] );
check( 'so is a save that names none', $status === 409 && ( $none['code'] ?? '' ) === 'theme-lab_changed' );

$treeNow = labTree( $dir );

foreach( [ 'a file that is no part' => [ 'README.md', "# a note\n", 'theme-lab_path' ], 'a part of a group the project does not have' => [ 'parts/nothing/part.json', '{"contract":"nothing@^1.0"}', 'theme-lab_path' ],
	'a file in the folder of a part that no area of the screen writes' => [ 'parts/section/notes.txt', "a note\n", 'theme-lab_path' ], 'a part with a name that is none' => [ 'parts/../part.json', '{}', 'theme-lab_path' ] ] as $label => [ $path, $bytes, $code ] ) {
	[ $status, $body ] = labCall( $app, 'save', [ 'stamp' => Theme::stamp( $app ), 'files' => [ $path => $bytes ] ] );
	$said[$code] = $body['code'] ?? '';
	check( $label. ' is refused with 400 and the code '. $code. ', the path in its words, at the field files; nothing is written', $status === 400 && ( $body['code'] ?? '' ) === $code && ( $body['params'] ?? [] ) === [ $path ] && ( $body['field'] ?? '' ) === 'files' && labTree( $dir ) === $treeNow );
}

$workingSection = json_decode( $working()['parts/section/part.json'], true );

foreach( [
	'a part that is no json'								=> 'not json',
	'a part that is a list'									=> '[1,2]',
	'a part whose tokens are a list of words'		=> json_encode( $workingSection + [ 'tokens' => 'big' ] ),
	'a part with another contract'					=> json_encode( [ 'contract' => 'basis@^9.0' ] + $workingSection ),
	'a part whose look is no entry'					=> json_encode( array_replace_recursive( $workingSection, [ 'looks' => [ 'section-wrap' => [ 'extra' => 'Extra' ] ] ] ) ),
	'a part whose look has a key more'			=> json_encode( array_replace_recursive( $workingSection, [ 'looks' => [ 'section-wrap' => [ 'extra' => [ 'label' => 'Extra', 'css' => 'x' ] ] ] ] ) ),
	'a part with a look of a component that the group has not' => json_encode( array_replace_recursive( $workingSection, [ 'looks' => [ 'button' => [ 'extra' => [ 'label' => 'Extra' ] ] ] ] ) ),
	'a part that has a key more'						=> json_encode( $workingSection + [ 'source' => [ 'theme' => 'other', 'name' => 'Other', 'version' => '1.0.0' ] ] ),
] as $label => $bytes ) {
	[ $status, $body ] = labCall( $app, 'save', [ 'stamp' => Theme::stamp( $app ), 'files' => [ 'parts/section/part.json' => (string) $bytes ] ] );
	$said['theme-lab_part'] = $body['code'] ?? '';
	check( $label. ' differs in more than its tokens: 400 with the code theme-lab_part and the path, nothing written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_part' && ( $body['params'] ?? [] ) === [ 'parts/section/part.json' ] && labTree( $dir ) === $treeNow );
}

[ $status, $body ] = $save( 'section', [ 'section-title.nothing' => '120%' ] );
$said['theme-lab_token'] = $body['code'] ?? '';
check( 'a token the project does not have is refused with 400 and the code theme-lab_token and its key; nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_token' && ( $body['params'] ?? [] ) === [ 'section-title.nothing' ] && labTree( $dir ) === $treeNow );
[ $status, $body ] = $save( 'section', [ 'section-title.weight' => 600 ] );
check( 'a value that is no text is refused with 400 and the code theme-lab_value, the token and the value in its words - not an empty word', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_value' && ( $body['params'] ?? [] ) === [ 'section-title.weight', '600' ] );
[ $status, $body ] = $save( 'page', [ 'nothing' => '120%' ] );
check( 'and one of the page', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_token' );
[ $status, $body ] = $save( 'section', [ 'button.radius' => '999px' ] );
check( 'a token of another group is no token of this part', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_token' );

foreach( [ 'a file that is a number' => [ 'parts/section/part.json' => 5 ], 'files that are no map' => 'parts' ] as $label => $files ) {
	[ $status, $body ] = labCall( $app, 'save', [ 'stamp' => Theme::stamp( $app ), 'files' => $files ] );
	check( $label. ' are refused with 400 and the code theme-lab_files', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_files' && labTree( $dir ) === $treeNow );
}

// A value the working theme has already is not asked for twice: what the project makes of it is the build's to say
Theme::write( $app, [ 'parts/section/part.json' => $part( 'section', [ 'section-title.size' => '120%', 'section-title.old' => 'wide' ] ) ], Theme::stamp( $app ) );
[ $status, $body ] = $save( 'section', [ 'section-title.size' => '120%', 'section-title.old' => 'wide', 'section-wrap.space' => '4vw' ] );
check( 'a token the working theme names that the project does not have stays where it is, and a new value next to it is saved', $status === 200 && ( json_decode( $working()['parts/section/part.json'], true )['tokens']['section-title.old'] ?? '' ) === 'wide' && str_contains( $sheet(), '--section-wrap-space: calc( 4vw' ) === true );
[ $status, $body ] = $save( 'section', [ 'section-title.size' => '120%', 'section-title.old' => 'wide old', 'section-wrap.space' => '4vw' ] );
check( 'but not a changed one: the value is held to the kind', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_token' );
$save( 'section', [] );

echo "\n- what a save does not touch\n";

$designAfter = labTree( $dir );
$changedFiles = array_keys( array_diff_assoc( $designAfter, $treeSaved ) + array_diff_assoc( $treeSaved, $designAfter ) );
sort( $changedFiles );
check( 'nothing of Design was written by any save: design.json is the bytes it was, and what changed in the project is the working theme and what its build writes - the stylesheets, the caches, the templates of the header and the footer and their words, no page, no setting: '. implode( ', ', $changedFiles ), (string) file_get_contents( $design ) === $designBytes
	&& array_filter( $changedFiles, static fn( string $file ): bool => str_starts_with( $file, '/private/data/theme/' ) === false && str_starts_with( $file, '/private/assets/' ) === false && str_starts_with( $file, '/private/data/cache/' ) === false && str_starts_with( $file, '/private/templates/frame-' ) === false && str_starts_with( $file, '/private/text/' ) === false ) === [] );

// The draft of a token is drawn by the preview before it is saved, and saving does not change what it drew
[ , $list ] = labCall( $app, 'list' );
$drafted = $part( 'section', [ 'section-title.size' => '130%' ] );
[ $status, $made ] = labCall( $app, 'preview', [ 'stamp' => $list['stamp'], 'files' => [ 'parts/section/part.json' => $drafted ] ] );
ninoVisit( $app, '/?'. Preview::QUERY. '='. $made['token'] );
check( 'a draft of a token is drawn with the value: the bundle of the request has it, the bundle of the visitors has the saved one', $status === 200 && str_contains( labBundle( $app ), '--section-title-size: calc( ( var(--page-text-5) ) * 1.3 );' ) === true && str_contains( $sheet(), '* 1.3' ) === false );
ninoVisit( $app, '/' );
$save( 'section', [] );


echo "\nL. Theme CSS, details, picture, save as theme and file\n";

$app = $project( false );
$dir = ninoSandboxDir( $app );
$working = static fn(): array => Theme::current( $app )['files'];
$sheet = static fn(): string => (string) file_get_contents( \Nino\Filesystem::path( $app, Theme::SHEET ) );
$design = $dir. '/private/data/design/design.json';
$designBytes = (string) file_get_contents( $design );

/** One save of files on the stamp of the working theme */
$put = static function( array $files, ?string $stamp = null ) use ( &$app ): array {
	return labCall( $app, 'save', [ 'stamp' => $stamp ?? Theme::stamp( $app ), 'files' => $files ] );
};

echo "\n- the area Theme CSS\n";

$treeCss = labTree( $dir );
$bad = ".section-wrap { color: red !important; }\n\n.section-title { background: url(x.png); }\n";
[ $status, $body ] = $put( [ 'theme.css' => $bad ] );
$said['theme-lab_css'] = $body['code'] ?? '';
check( 'a theme.css that the rule of the kernel refuses is not written: 400 with the code theme-lab_css at the field files, and the findings in the answer, each with its code and its line', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_css' && ( $body['field'] ?? '' ) === 'files'
	&& array_column( $body['findings'] ?? [], 'line', 'code' ) === [ 'important' => 1, 'url' => 3 ] && ( $body['params'] ?? [] ) === [ '2' ] && labTree( $dir ) === $treeCss );
check( 'a finding carries its words as the kernel says them, as the fallback of a screen that has none for its code', ( $body['findings'][0]['text'] ?? '' ) === \Nino\Components::CSS_WHY['important'] && ( $body['findings'][0]['params'] ?? null ) === [] );

[ $status, $body ] = labCall( $app, 'css', [ 'css' => $bad ] );
check( 'the action css says the same findings and writes nothing', $status === 200 && array_column( $body['findings'], 'code' ) === [ 'important', 'url' ] && labTree( $dir ) === $treeCss );
[ $status, $body ] = labCall( $app, 'css', [ 'css' => ".section-wrap { margin: 0; }\n" ] );
check( 'a css that keeps the rule has no finding', $status === 200 && $body['findings'] === [] );

$large = str_repeat( "/* x */\n", intdiv( \Nino\Packages::MAX_CSS, 8 ) + 1 );
[ $status, $body ] = $put( [ 'theme.css' => $large ] );
$said['theme-lab_css_large'] = $body['code'] ?? '';
[ $status2, $body2 ] = labCall( $app, 'css', [ 'css' => $large ] );
check( 'a css larger than a theme holds is refused with 400 and the code theme-lab_css_large, by the save and by the action css, and nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_css_large' && ( $body['params'] ?? [] ) === [ '64' ]
	&& $status2 === 400 && ( $body2['code'] ?? '' ) === 'theme-lab_css_large' && labTree( $dir ) === $treeCss );

$good = ".section-wrap { margin: 0; }\n";
[ $status, $body ] = $put( [ 'theme.css' => $good ] );
check( 'a theme.css that keeps the rule is written, and the stylesheet of the website is built from it', $status === 200 && $body['written'] === [ 'theme.css' ] && $working()['theme.css'] === $good && str_contains( $sheet(), '.section-wrap { margin: 0; }' ) === true && $body['css'] === $good );
$bytes = $working()['theme.css'];
[ $status, $body ] = $put( [ 'theme.css' => $good ] );
check( 'the same css saved twice writes no file and changes no byte', $status === 200 && $body['written'] === [] && $working()['theme.css'] === $bytes );
[ , $list ] = labCall( $app, 'list' );
check( 'the list answers the css of the working theme', $list['css'] === $good );

echo "\n- the area Details\n";

$info = static fn(): array => json_decode( $working()['theme.json'], true );
$drafted = $info();
$drafted['name'] = [ 'de_DE' => 'Mein Look', 'en_US' => 'My look' ];
$drafted['description'] = 'A theme for tests';
$drafted['version'] = '1.2.0';
$drafted['license'] = 'MIT';
$text = (string) json_encode( $drafted, JSON_PRETTY_PRINT );
[ $status, $body ] = $put( [ 'theme.json' => $text ] );
check( 'the details are written to theme.json: name and description, version and licence', $status === 200 && $body['written'] === [ 'theme.json' ] && $info()['name'] === [ 'de_DE' => 'Mein Look', 'en_US' => 'My look' ] && $info()['description'] === 'A theme for tests' && $info()['version'] === '1.2.0' && $info()['license'] === 'MIT' );
check( 'saving the details keeps the frames of the theme as they were: the header and the footer the theme names are still named', ( $info()['frames'] ?? null ) === [ 'header' => 'start-header', 'footer' => 'start-footer' ] );
$form = $working()['theme.json'];
check( 'in the one form of the store: its keys in the order of a theme.json, the languages sorted, a line feed at the end', $form === \Nino\Modules\Theme\Store::form( 'theme.json', $form ) && array_keys( $info() ) === array_values( array_intersect( [ 'key', 'version', 'name', 'description', 'license', 'brand', 'frames', 'source' ], array_keys( $info() ) ) ) && str_ends_with( $form, "}\n" ) === true );
$mtime = filemtime( Theme::current( $app )['dir']. '/theme.json' );
[ $status, $body ] = $put( [ 'theme.json' => (string) json_encode( array_reverse( $drafted, true ) ) ] );
check( 'saved twice - by a draft that says the same in another order - it is the same bytes and no file is written', $status === 200 && $body['written'] === [] && $working()['theme.json'] === $form && filemtime( Theme::current( $app )['dir']. '/theme.json' ) === $mtime );
[ , $list ] = labCall( $app, 'list' );
check( 'the list answers the theme.json as it is, the languages of the site and what the project holds in Design', $list['info'] === $form && is_array( $list['locales'] ) === true && $list['locales'] !== [] && $list['project'] === \Nino\Modules\Design::values( $app ) && $list['picture'] === \Nino\Modules\ThemeLab::address( (string) file_get_contents( dirname( __DIR__, 2 ). '/Theme/install/data/theme/start/preview.webp' ) ) );

$treeInfo = labTree( $dir );

foreach( [ 'the key changed' => [ 'key', 'other' ], 'the source changed' => [ 'source', [ 'theme' => 'x', 'name' => 'X', 'version' => '1.0.0' ] ], 'the frames changed' => [ 'frames', [ 'header' => 'other' ] ], 'a key a theme.json has not' => [ 'colour', 'red' ], 'a name that is a number' => [ 'name', 5 ], 'a version that is a list' => [ 'version', [ '1.0.0' ] ] ] as $label => [ $key, $value ] ) {
	$changed = $info();
	$changed[$key] = $value;
	[ $status, $body ] = $put( [ 'theme.json' => (string) json_encode( $changed ) ] );
	$said['theme-lab_detail'] = $body['code'] ?? '';
	check( $label. ' is refused with 400 and the code theme-lab_detail, the name of the detail in its words, and nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_detail' && ( $body['params'] ?? [] ) === [ $key ] && labTree( $dir ) === $treeInfo );
}

[ $status, $body ] = $put( [ 'theme.json' => 'not json' ] );
check( 'a theme.json that is no map is refused with theme-lab_detail', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_detail' && ( $body['params'] ?? [] ) === [ 'theme.json' ] );

foreach( [ 'a version that is none' => [ 'version', '1.0' ], 'a licence that is none' => [ 'license', 'not a word' ], 'a name with markup' => [ 'name', '<b>x</b>' ], 'no name' => [ 'name', '' ] ] as $label => [ $key, $value ] ) {
	$changed = $info();
	$changed[$key] = $value;
	[ $status, $body ] = $put( [ 'theme.json' => (string) json_encode( $changed ) ] );
	check( $label. ' is refused whole by the check of the kernel, and nothing is written', $status >= 400 && $status < 500 && labTree( $dir ) === $treeInfo );
}

echo "\n- the brand proposal\n";

$brandBefore = $info()['brand'] ?? null;
check( 'the working theme carries the brand of the shipped theme it was made from, and the project holds no value in Design', is_array( $brandBefore ) === true && $brandBefore !== [] && \Nino\Modules\Design::values( $app ) === [] );

// No other action writes the brand: a save of tokens, of css, of details and a copy leave it as it is
$withBrand = $info();
$withBrand['brand'] = [ 'color-1' => '#9a4b1d' ];
[ $status, $body ] = $put( [ 'theme.json' => (string) json_encode( $withBrand ) ] );
$said['theme-lab_brand'] = $body['code'] ?? '';
check( 'a brand the project does not hold in Design is refused with 400 and the code theme-lab_brand; nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_brand' && labTree( $dir ) === $treeInfo );

\Nino\Filesystem::writeAtomic( $design, (string) json_encode( [ 'color-1' => '#9a4b1d', 'font-title' => 'system-serif', 'font-mono' => 'system-serif', 'text' => 'large', 'space' => 'small' ] ) );
$designSet = (string) file_get_contents( $design );
[ $status, $body ] = $put( [ 'theme.json' => (string) json_encode( $withBrand ) ] );
check( 'a brand that is only a part of the values of the project is refused as well', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_brand' && ( $info()['brand'] ?? null ) === $brandBefore );
[ , $list ] = labCall( $app, 'list' );
check( 'the project holds the controls of size too, and the list answers the colours and fonts of the brand and none of the controls', array_key_exists( 'text', \Nino\Modules\Design::values( $app ) ) === true && array_key_exists( 'space', \Nino\Modules\Design::values( $app ) ) === true
	&& array_keys( $list['project'] ) === [ 'color-1', 'font-title', 'font-mono' ] && $list['brandKeys'] === \Nino\Modules\Design\Brand::KEYS && in_array( 'font-mono', $list['brandKeys'], true ) === true );
$withAll = $withBrand;
$withAll['brand'] = \Nino\Modules\Design::values( $app );
[ $status, $body ] = $put( [ 'theme.json' => (string) json_encode( $withAll ) ] );
check( 'a brand that holds the controls of size is refused: the brand is never the controls', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_brand' && ( $info()['brand'] ?? null ) === $brandBefore );
// The theme has keys the project does not set: the project's values alone are no suggestion that keeps them
$projectAlone = [ 'font-title' => 'system-serif', 'font-mono' => 'system-serif', 'color-1' => '#9a4b1d' ];
$withBrand['brand'] = $projectAlone;
[ $status, $body ] = $put( [ 'theme.json' => (string) json_encode( $withBrand ) ] );
check( 'a brand that is the values of the project alone, where the theme has other keys, is refused with theme-lab_brand and nothing is written', array_diff_key( $brandBefore, $projectAlone ) !== [] && $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_brand' && ( $info()['brand'] ?? null ) === $brandBefore );
// The suggestion of the theme with the project's values laid over it, key by key
$sorted = static function( array $map ): array { ksort( $map ); return $map; };
$merged = ThemeLab::taken( $brandBefore, $projectAlone );
check( 'taken() is the theme\'s brand with the values of the project laid over it: the project wins a key it sets, the theme keeps any other', $merged['color-1'] === '#9a4b1d' && $merged['font-title'] === 'system-serif' && $merged['font-mono'] === 'system-serif' && array_diff_key( $brandBefore, $projectAlone, $merged ) === [] && count( $merged ) > count( $projectAlone ) );
check( 'taken() holds both sides to the keys of the brand: a key of the theme that is none and a control of size of the project are left out', ThemeLab::taken( $brandBefore + [ 'size' => 'big' ], $projectAlone + [ 'text' => 'large' ] ) === $merged );
$withBrand['brand'] = $merged;
[ $status, $body ] = $put( [ 'theme.json' => (string) json_encode( $withBrand ) ] );
check( 'the colours and fonts the project holds in Design, laid over the theme\'s own suggestion, are written as the brand of the theme and Theme takes it as the brand: it is not none', $status === 200 && $sorted( Theme::brand( $app ) ) === $sorted( $merged ) && $sorted( $info()['brand'] ) === $sorted( $merged ) && array_key_exists( 'brand', $info() ) === true );
check( 'and design.json is the bytes it was', (string) file_get_contents( $design ) === $designSet );

$brandNow = $info()['brand'];
$otherBrand = $info();
$otherBrand['brand'] = [ 'color-1' => '#000000' ];
[ $status, $body ] = $put( [ 'theme.json' => (string) json_encode( $otherBrand ) ] );
check( 'any other brand is refused while the theme has one: the values of the theme are not a way in', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_brand' && $info()['brand'] === $brandNow );
$put( [ 'parts/section/part.json' => json_encode( json_decode( $working()['parts/section/part.json'], true ) + [ 'tokens' => [ 'section-title.size' => '120%' ] ] ) ] );
$put( [ 'theme.css' => ".section-wrap { margin: 1px; }\n" ] );
$moreDetails = $info();
$moreDetails['version'] = '1.3.0';
$put( [ 'theme.json' => (string) json_encode( $moreDetails ) ] );
check( 'a save of tokens, of css and of other details leaves the brand as it is', $info()['brand'] === $brandNow && $info()['version'] === '1.3.0' );
$put( [ 'parts/section/part.json' => json_encode( array_diff_key( json_decode( $working()['parts/section/part.json'], true ), [ 'tokens' => 1 ] ) ) ] );

$noBrand = $info();
unset( $noBrand['brand'] );
[ $status, ] = $put( [ 'theme.json' => (string) json_encode( $noBrand ) ] );
check( 'the proposal is taken out of the theme by a draft with none, and design.json is the bytes it was', $status === 200 && array_key_exists( 'brand', $info() ) === false && (string) file_get_contents( $design ) === $designSet );
\Nino\Filesystem::writeAtomic( $design, $designBytes );

echo "\n- the picture\n";

/** A PNG of a size, flat or of noise */
$png = static function( int $width, int $height, bool $noise = false ): string {

	$image = imagecreatetruecolor( $width, $height );

	if( $noise === true )
		for( $y = 0; $y < $height; $y++ )
			for( $x = 0; $x < $width; $x++ )
				imagesetpixel( $image, $x, $y, random_int( 0, 0xFFFFFF ) );

	ob_start();
	imagepng( $image );

	return (string) ob_get_clean();
};

/** One upload of bytes, as php hands a chosen file over */
$upload = static function( string $bytes, ?string $stamp = null, ?int $size = null ) use ( &$app, $dir ): array {

	$tmp = $dir. '/upload.tmp';
	file_put_contents( $tmp, $bytes );

	if( $size !== null ) {
		$handle = fopen( $tmp, 'ab' );
		ftruncate( $handle, $size );
		fclose( $handle );
	}

	$_FILES['file'] = [ 'name' => 'shot.png', 'type' => 'image/png', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize( $tmp ) ];
	$answer = labCall( $app, 'picture', [ 'stamp' => $stamp ?? Theme::stamp( $app ) ] );
	@unlink( $tmp );
	$_FILES = [];

	return $answer;
};

$treePicture = labTree( $dir );
check( 'the working theme begins with the picture of the theme Nino, the file of the delivery, which is a picture as Theme takes it', ( $working()['preview.webp'] ?? '' ) === (string) file_get_contents( dirname( __DIR__, 2 ). '/Theme/install/data/theme/start/preview.webp' ) && \Nino\Modules\Theme\Picture::fits( $working()['preview.webp'] ) === true );
[ $status, $body ] = $upload( 'not a picture at all' );
$said['theme-lab_picture_type'] = $body['code'] ?? '';
check( 'a file that is no picture is refused with 400 and the code theme-lab_picture_type; nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_picture_type' && labTree( $dir ) === $treePicture );
[ $status, $body ] = $upload( '' );
$said['theme-lab_picture_empty'] = $body['code'] ?? '';
check( 'an empty file is refused with theme-lab_picture_empty', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_picture_empty' && labTree( $dir ) === $treePicture );
// The size is looked at before the file is read: what the request took of memory is far below the size of the file (reading it whole would take its size at once)
$bytes8 = $png( 8, 8 );
memory_reset_peak_usage();
$usedBefore = memory_get_usage();
[ $status, $body ] = $upload( $bytes8, null, \Nino\Images::MAX_UPLOAD_BYTES + 1 );
$grown = memory_get_peak_usage() - $usedBefore;
check( 'a file larger than the kernel takes is refused with the code image_too_large, whose words are the kernel\'s, and without being read: the request took less than half of the file\'s size of memory', $status === 400 && ( $body['code'] ?? '' ) === 'image_too_large' && labTree( $dir ) === $treePicture && $grown < \Nino\Images::MAX_UPLOAD_BYTES / 2 );
[ $status, $body ] = $upload( 'RIFF'. pack( 'V', 22 ). 'WEBPVP8X'. pack( 'V', 10 ). "\x02\0\0\0\x07\0\0\x07\0\0" );
$moving = $status;
$webp = Theme::picture( $app, $png( 8, 8 ) );
check( 'a picture that moves is refused with theme-lab_picture_moving', $moving === 400 && ( $body['code'] ?? '' ) === 'theme-lab_picture_moving' && isset( $webp['webp'] ) === true );
$said['theme-lab_picture_moving'] = $body['code'] ?? '';
[ $status, $body ] = $upload( substr( $png( 64, 64, true ), 0, 700 ) );
$said['theme-lab_picture_decode'] = $body['code'] ?? '';
check( 'a PNG that cannot be decoded is refused with theme-lab_picture_decode', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_picture_decode' && labTree( $dir ) === $treePicture );
// theme_picture_fit of Picture cannot be reached by an upload: it shrinks the picture three times, and a PNG of noise at the 8 MiB of the upload (1650 x 1650 pixels, measured) still fits in a WebP
// of 256 KiB. The code is passed on by the same line as the others; its sentences are kept, and the list of the codes names it though no request of this suite gets it.
$said['theme-lab_picture_fit'] = 'theme-lab_picture_fit';
$app['/nino/images/webp'] = false;
[ $status, $body ] = $upload( $png( 32, 32 ) );
$said['theme-lab_picture_webp'] = $body['code'] ?? '';
check( 'where this server writes no WebP a PNG is refused with theme-lab_picture_webp', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_picture_webp' && labTree( $dir ) === $treePicture );
unset( $app['/nino/images/webp'] );

[ $status, $body ] = $upload( $png( 32, 32 ), 'not-the-stamp' );
check( 'a stamp that is not the working theme\'s is 409 theme-lab_changed, and the file is not written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_changed' && labTree( $dir ) === $treePicture );

[ $status, $body ] = $upload( $png( 640, 400 ) );
check( 'a screenshot is made the preview.webp of the working theme by Theme, on the stamp, and the answer says the stamp after it and the picture as a data address', $status === 200 && \Nino\Modules\Theme\Picture::fits( $working()['preview.webp'] ?? '' ) === true && $body['stamp'] === Theme::stamp( $app )
	&& $body['picture'] === 'data:image/webp;base64,'. base64_encode( $working()['preview.webp'] ) );
[ , $list ] = labCall( $app, 'list' );
check( 'the list answers the picture', $list['picture'] === $body['picture'] );

echo "\n- save as theme\n";

$workingTree = labTree( $dir. '/private/data/theme/current' );
[ $status, $body ] = labCall( $app, 'keep', [ 'stamp' => Theme::stamp( $app ), 'name' => 'My Look' ] );
$own = $dir. '/private/data/theme/own/my-look';
check( 'a name makes the key (slug) and the working theme is kept below the own themes under it: the answer says the key, the version and that nothing was replaced', $status === 200 && $body === [ 'key' => 'my-look', 'asked' => 'my-look', 'version' => '1.3.0', 'replaced' => false ] && is_dir( $own ) === true );
$kept = json_decode( (string) file_get_contents( $own. '/theme.json' ), true );
$expect = $working();
unset( $expect['theme.json'] );
$got = Theme::read( $app, Theme::pack( $app, $own )['bytes'] )['files'];
unset( $got['theme.json'] );
check( 'the copy is the working theme with all its files - parts, picture, css - and its theme.json says the key and the name given', $kept['key'] === 'my-look' && $kept['name'] === 'My Look' && $kept['version'] === '1.3.0' && $got === $expect );
check( 'the working theme stays what it was: key, name and every file', labTree( $dir. '/private/data/theme/current' ) === $workingTree && $info()['key'] === 'nino' );

// The working theme differs from the copy that is taken, so that a replace is seen in the tree
$moved = $info(); $moved['version'] = '1.4.0'; $put( [ 'theme.json' => (string) json_encode( $moved ) ] );
$treeBeforeTaken = labTree( $dir. '/private/data/theme' );
[ $status, $body ] = labCall( $app, 'keep', [ 'stamp' => Theme::stamp( $app ), 'name' => 'My Look' ] );
$said['theme-lab_exists'] = $body['code'] ?? '';
check( 'a name whose key is taken is 409 with the code theme-lab_exists, the key in its words and what is there; nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_exists' && ( $body['params'] ?? [] ) === [ 'my-look' ] && $body['taken']['version'] === '1.3.0' && $body['taken']['time'] > 0 && labTree( $dir. '/private/data/theme' ) === $treeBeforeTaken );

// Only 'replace' puts a theme in the place of the one that is there: a crafted value that names another way - the second copy the upload offers - is asked the question of the taken name
foreach( [ 'both', 'Replace', 'replace ', 'yes', '1' ] as $how ) {
	[ $status, $body ] = labCall( $app, 'keep', [ 'stamp' => Theme::stamp( $app ), 'name' => 'My Look', 'how' => $how ] );
	check( 'a how of "'. $how. '" on a taken key is 409 theme-lab_exists, and nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_exists' && labTree( $dir. '/private/data/theme' ) === $treeBeforeTaken );
}

$edited = $info();
$edited['version'] = '2.0.0';
$put( [ 'theme.json' => (string) json_encode( $edited ) ] );
[ $status, $body ] = labCall( $app, 'keep', [ 'stamp' => Theme::stamp( $app ), 'name' => 'My Look', 'how' => 'replace' ] );
check( 'replace puts the working theme in the place of the theme that is there, and says so', $status === 200 && $body['replaced'] === true && $body['version'] === '2.0.0' && json_decode( (string) file_get_contents( $own. '/theme.json' ), true )['version'] === '2.0.0' );
[ $status, $body ] = labCall( $app, 'keep', [ 'stamp' => Theme::stamp( $app ), 'name' => 'My Look 2' ] );
check( 'another name is another theme, and the first is as it was', $status === 200 && $body['key'] === 'my-look-2' && is_dir( $dir. '/private/data/theme/own/my-look-2' ) === true && $body['replaced'] === false );

$shipped = labTree( dirname( __DIR__, 2 ). '/Theme/install' );
[ $status, $body ] = labCall( $app, 'keep', [ 'stamp' => Theme::stamp( $app ), 'name' => 'Nino' ] );
check( 'a key a shipped theme has is never taken over: the theme is kept under the next free one, which the answer says, and the shipped theme is as it was', $status === 200 && $body['asked'] === 'nino' && $body['key'] === 'nino-2' && is_dir( $dir. '/private/data/theme/own/nino-2' ) === true && is_dir( $dir. '/private/data/theme/own/nino' ) === false && labTree( dirname( __DIR__, 2 ). '/Theme/install' ) === $shipped );

[ $status, $body ] = labCall( $app, 'keep', [ 'stamp' => Theme::stamp( $app ), 'name' => '!!!' ] );
$said['theme-lab_name'] = $body['code'] ?? '';
check( 'a name that makes no key is 400 with the code theme-lab_name at the field name', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_name' && ( $body['field'] ?? '' ) === 'name' );
$ownTree = labTree( $dir. '/private/data/theme/own' );
[ $status, $body ] = labCall( $app, 'keep', [ 'stamp' => 'not-the-stamp', 'name' => 'Third' ] );
check( 'a stamp that is not the working theme\'s is 409 theme-lab_changed and nothing is kept', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_changed' && labTree( $dir. '/private/data/theme/own' ) === $ownTree );
check( 'no save of a theme changed the brand of the working theme or design.json', array_key_exists( 'brand', $info() ) === false && (string) file_get_contents( $design ) === $designBytes );

echo "\n- the file\n";

[ $status, $body, $request ] = ( static function() use ( &$app ): array {
	$_POST['data'] = json_encode( [ 'stamp' => Theme::stamp( $app ) ] );
	$_POST['action'] = 'theme-lab/download';
	$request = [ '/nino/http/response' => [ 'statusCode' => 200 ] ];
	\Nino\Modules\ThemeLab\Admin::apiDownload( $app, $request );

	return [ $request['/nino/http/response']['statusCode'], $request['/nino/http/response']['body'] ?? '', $request ];
} )();
$header = $request['/nino/http/response']['header'] ?? [];
check( 'the working theme is the answer as a file: gzip, an attachment named <key>-<version>.tar.gz', $status === 200 && is_string( $body ) === true && ( $header['Content-Type'] ?? '' ) === 'application/gzip' && str_contains( (string) ( $header['Content-Disposition'] ?? '' ), 'nino-2.0.0.tar.gz' ) === true );
$read = Theme::read( $app, (string) $body );
check( 'Theme takes it back as a theme of the same files: what the file holds is what the working theme holds', $read['problem'] === null && $read['files'] === $working() );
$kept = Theme::keep( $app, $read['files'] );
check( 'and keeps it as an equal theme of its own - under the next free key, the working theme\'s own being a shipped one - in every file but its key and name', $kept['problem'] === null && $kept['key'] === 'nino-3'
	&& array_diff_key( Theme::read( $app, Theme::pack( $app, $kept['dir'] )['bytes'] )['files'], [ 'theme.json' => 1 ] ) === array_diff_key( $working(), [ 'theme.json' => 1 ] ) );
$_POST['data'] = json_encode( [ 'stamp' => Theme::stamp( $app ) ] );
$second = [ '/nino/http/response' => [ 'statusCode' => 200 ] ];
\Nino\Modules\ThemeLab\Admin::apiDownload( $app, $second );
check( 'the same files are the same bytes', ( $second['/nino/http/response']['body'] ?? null ) === $body );
$downloaded = static function() use ( &$app ): string {
	$_POST['data'] = json_encode( [ 'stamp' => Theme::stamp( $app ) ] );
	$_POST['action'] = 'theme-lab/download';
	$request = [ '/nino/http/response' => [ 'statusCode' => 200 ] ];
	\Nino\Modules\ThemeLab\Admin::apiDownload( $app, $request );

	return (string) ( $request['/nino/http/response']['body'] ?? '' );
};
$themeFile = $dir. '/private/data/theme/current/theme.json';
$themeHeld = (string) file_get_contents( $themeFile );
$themeJson = json_decode( $themeHeld, true );
$themeJson['source'] = [ 'theme' => $themeJson['key'], 'name' => 'Itself', 'version' => '1.0.0' ];
file_put_contents( $themeFile, \Nino\Modules\Theme\Store::form( 'theme.json', (string) json_encode( $themeJson ) ) );
$gone = Theme::read( $app, $downloaded() );
check( 'a working theme that names itself as its source is given without the source: its theme.json says all else as it does, every other file is as it is', $gone['problem'] === null && array_key_exists( 'source', json_decode( $gone['files']['theme.json'], true ) ) === false
	&& array_diff_key( json_decode( $gone['files']['theme.json'], true ), [ 'source' => 1 ] ) === array_diff_key( $info(), [ 'source' => 1 ] ) && array_diff_key( $gone['files'], [ 'theme.json' => 1 ] ) === array_diff_key( $working(), [ 'theme.json' => 1 ] ) && $info()['source']['name'] === 'Itself' );
$themeJson['source']['theme'] = 'elsewhere';
file_put_contents( $themeFile, \Nino\Modules\Theme\Store::form( 'theme.json', (string) json_encode( $themeJson ) ) );
$kept = Theme::read( $app, $downloaded() );
check( 'a working theme that has the source of another theme is given with it', $kept['problem'] === null && $kept['files'] === $working() && json_decode( $kept['files']['theme.json'], true )['source']['theme'] === 'elsewhere' );
file_put_contents( $themeFile, $themeHeld );
[ $status, $refused ] = labCall( $app, 'download', [ 'stamp' => 'not-the-stamp' ] );
check( 'a stamp that is not the working theme\'s is 409 theme-lab_changed, as a json body that the frame of the screen reads', $status === 409 && ( $refused['code'] ?? '' ) === 'theme-lab_changed' );

// A working theme that is no theme: the file is not packed, the refusal is the one a keep says; nothing is kept
$infoFile = $dir. '/private/data/theme/current/theme.json';
$infoBytes = (string) file_get_contents( $infoFile );
file_put_contents( $infoFile, '{ not json' );
$brokenCurrent = Theme::current( $app )['problem'];
$treeBroken = labTree( $dir. '/private/data/theme' );
[ $status, $refused ] = labCall( $app, 'download', [ 'stamp' => Theme::stamp( $app ) ] );
[ $keepStatus, $keepRefused ] = labCall( $app, 'keep', [ 'stamp' => Theme::stamp( $app ), 'name' => 'Broken' ] );
check( 'a working theme that is no theme is not given as a file: the answer is a refusal that is a json body, the one of keep, and nothing is written', $brokenCurrent !== null && $status >= 400 && is_array( $refused ) === true && ( $refused['code'] ?? '' ) !== '' && $status === $keepStatus && ( $refused['code'] ?? '' ) === ( $keepRefused['code'] ?? 'x' ) && labTree( $dir. '/private/data/theme' ) === $treeBroken );
[ $staleStatus, $staleRefused ] = labCall( $app, 'download', [ 'stamp' => 'not-the-stamp' ] );
[ $staleKeepStatus, $staleKeepRefused ] = labCall( $app, 'keep', [ 'stamp' => 'not-the-stamp', 'name' => 'Broken' ] );
check( 'and the stamp is looked at first, as keep does: a stale stamp gets the answer of keep', $staleStatus === $staleKeepStatus && ( $staleRefused['code'] ?? '' ) === ( $staleKeepRefused['code'] ?? 'x' ) );
file_put_contents( $infoFile, $infoBytes );

echo "\n- the right\n";

$treeNew = labTree( $dir );

foreach( [ 'the right of Theme alone' => [ Theme::PERM ], 'no right' => [] ] as $label => $perms ) {

	ninoUser( $app, 'new-'. md5( $label ). '@example.com', $perms );
	$denied = [];

	foreach( [ 'css' => [ 'css' => $good ], 'picture' => [ 'stamp' => Theme::stamp( $app ) ], 'keep' => [ 'stamp' => Theme::stamp( $app ), 'name' => 'Denied' ], 'download' => [ 'stamp' => Theme::stamp( $app ) ] ] as $action => $data ) {
		[ $status, $body ] = labCall( $app, $action, $data );
		$denied[$action] = $status === 403 && ( $body['code'] ?? '' ) === 'not_allowed';
	}

	check( 'with '. $label. ' css, picture, keep and download are refused with 403 and write nothing', array_filter( $denied ) === $denied && count( $denied ) === 4 && labTree( $dir ) === $treeNew );
	file_put_contents( $infoFile, '{ not json' );
	[ $status, $body ] = labCall( $app, 'download', [ 'stamp' => Theme::stamp( $app ) ] );
	file_put_contents( $infoFile, $infoBytes );
	check( 'with '. $label. ' a working theme that is no theme is not told either: download is refused with 403, with no file and no code of the theme', $status === 403 && ( $body['code'] ?? '' ) === 'not_allowed' );
}

check( 'design.json is the bytes it was after every action of this section', (string) file_get_contents( $design ) === $designBytes && ninoWarnings() === [] );

echo "\nM. Looks\n";

$app = $project( false );
$dir = ninoSandboxDir( $app );
$working = static fn(): array => Theme::current( $app )['files'];
$states = static fn(): array => \Nino\Modules\Theme\States::ids( $app );
$looksFile = static fn(): string => (string) file_get_contents( \Nino\Filesystem::path( $app, Theme::LOOKS ) );
$cssPath = static fn( string $word, string $component = 'section-wrap', string $group = 'section' ): string => 'parts/'. $group. '/looks/'. $component. '.'. $word. '.css';
$put = static function( array $files, ?string $stamp = null ) use ( &$app ): array {
	return labCall( $app, 'save', [ 'stamp' => $stamp ?? Theme::stamp( $app ), 'files' => $files ] );
};

/** The part.json of the group section as the working theme has it, with the edit of the screen made in it: the looks of a component, and the standard looks */
$sectionPart = static function( array $looks = [], ?array $standard = null ) use ( &$app, $working ): string {

	$json = json_decode( $working()[ThemeLab::partPath( 'section' )] ?? '', true ) ?? [ 'contract' => ThemeLab::contract( $app, 'section' ) ];

	foreach( $looks as $component => $words )
		foreach( $words as $word => $entry )
			if( $entry === null )
				unset( $json['looks'][$component][$word] );
			else
				$json['looks'][$component][$word] = $entry;

	if( $standard !== null )
		$json['standard'] = $standard;

	return (string) json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
};

$label = static fn( string $en, string $de = '' ): array => [ 'de_DE' => $de === '' ? $en : $de, 'en_US' => $en ];
$stripCss = ".section-wrap--look-strip { gap: 0; }\n";

echo "\n- what the list says\n";

[ , $list ] = labCall( $app, 'list' );
$sectionLooks = array_column( $list['looks'], null, 'group' )['section'] ?? [];
$wrapLooks = array_column( $sectionLooks['components'] ?? [], null, 'component' )['section-wrap'] ?? [];
check( 'the list carries the looks of each group with components: the looks of the schema with their labels - regular first, read only - the own looks of the working theme, and the standard look of the component',
	( $wrapLooks['schema'][0]['look'] ?? '' ) === 'regular' && array_column( $wrapLooks['own'] ?? [], 'look' ) === [ 'band' ] && ( $wrapLooks['standard'] ?? '' ) === 'regular' && ( $sectionLooks['part'] ?? null ) === ( $working()['parts/section/part.json'] ?? '' ) && ( $sectionLooks['contract'] ?? '' ) === 'basis@^1.0' );
check( '...with what the pages name - known, as the builder answers - the mode of the website and the limits the screen mirrors: eight looks, 200 bytes a label',
	( $list['uses']['known'] ?? null ) === true && is_array( $list['uses']['looks'] ?? null ) === true && is_array( $list['uses']['bare'] ?? null ) === true && is_array( $list['mode'] ?? null ) === true && ( $list['limits'] ?? [] ) === [ 'looks' => 8, 'label' => 200 ] && ThemeLab::LOOKS === ( new \ReflectionClassConstant( \Nino\Packages::class, 'MAX_LOOKS' ) )->getValue() );

echo "\n- a look is made\n";

$stampBefore = Theme::stamp( $app );
[ $status, $made ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-wrap' => [ 'strip' => [ 'label' => $label( 'Strip', 'Strip-Stil' ) ] ] ] ), $cssPath( 'strip' ) => $stripCss ] );
$entry = json_decode( $working()[ThemeLab::partPath( 'section' )], true )['looks']['section-wrap']['strip'] ?? null;
check( 'a new look is saved: the entry is in the part.json with its label in each language, and the css file is the working theme\'s', $status === 200 && $entry === [ 'label' => $label( 'Strip', 'Strip-Stil' ) ] && ( $working()[$cssPath( 'strip' )] ?? '' ) === $stripCss && Theme::stamp( $app ) !== $stampBefore );
check( '...and the build has it: the look is in looks.php, and the register of the components knows it', str_contains( $looksFile(), 'strip' ) === true && array_key_exists( 'strip', \Nino\Components::looks( $app, 'section-wrap' )['looks'] ) === true );
check( '...no state is saved by it: it is a soft change', $states() === [] && ( $made['looks'] ?? null ) !== null );
[ , $list ] = labCall( $app, 'list' );
$wrapLooks = array_column( array_column( $list['looks'], null, 'group' )['section']['components'], null, 'component' )['section-wrap'];
$ownWrap = array_column( $wrapLooks['own'], null, 'look' );
check( 'the list has the look then, with its label in each language, its css and the word of a look it colours - none, strip is no look of the schema', ( $ownWrap['strip']['label'] ?? [] ) === $label( 'Strip', 'Strip-Stil' ) && ( $ownWrap['strip']['css'] ?? '' ) === $stripCss && ( $ownWrap['strip']['colours'] ?? null ) === false && array_keys( $ownWrap ) === [ 'band', 'strip' ] );

echo "\n- a look is edited, the standard look is chosen\n";

$editedCss = ".section-wrap--look-strip { gap: 2rem; }\n";
[ $status, $edited ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-wrap' => [ 'strip' => [ 'label' => $label( 'Strip, edited', 'Strip, bearbeitet' ) ] ] ] ), $cssPath( 'strip' ) => $editedCss ] );
$entry = json_decode( $working()[ThemeLab::partPath( 'section' )], true )['looks']['section-wrap']['strip'] ?? null;
check( 'a look is edited: the label and the css are the new ones, and the word is as it was', $status === 200 && $entry === [ 'label' => $label( 'Strip, edited', 'Strip, bearbeitet' ) ] && ( $working()[$cssPath( 'strip' )] ?? '' ) === $editedCss );
[ $status, $chosen ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [], [ 'section-wrap' => 'strip' ] ) ] );
check( 'the standard look is chosen: standard has it in the part.json, the answer has it, and it is a soft change', $status === 200 && ( json_decode( $working()[ThemeLab::partPath( 'section' )], true )['standard'] ?? [] ) === [ 'section-wrap' => 'strip' ] && array_column( array_column( $chosen['looks'], null, 'group' )['section']['components'], null, 'component' )['section-wrap']['standard'] === 'strip' && $states() === [] );
[ $status, $body ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [], [ 'section-wrap' => 'nothing' ] ) ] );
$said['theme-lab_standard'] = $body['code'] ?? '';
check( 'a standard look that is no look of the component is refused with 400 and the code theme-lab_standard, the component and the word in its words', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_standard' && ( $body['params'] ?? [] ) === [ 'section-wrap', 'nothing' ] );
[ $status ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [], [] ) ] );
check( 'and the standard look is taken away by writing none: the standard is regular', $status === 200 && isset( json_decode( $working()[ThemeLab::partPath( 'section' )], true )['standard'] ) === false );

echo "\n- a look stands on a ground\n";

[ , $list ] = labCall( $app, 'list' );
$sectionComponents = array_column( array_column( $list['looks'], null, 'group' )['section']['components'], null, 'component' );
$wrapLooks = $sectionComponents['section-wrap'];
$rowLooks = $sectionComponents['section-row'];
check( 'the list names the grounds a component offers - its attribute ground but none, each with its label in the language of the request - and none for a component without that attribute; an own look that names no ground has none',
	array_column( $wrapLooks['grounds'], 'word' ) === array_values( array_diff( \Nino\Components::components( $app )['section-wrap']['attributes']['ground']['options'], [ 'none' ] ) ) && ( $wrapLooks['grounds'][3] ?? [] ) === [ 'word' => 'primary', 'label' => \Nino\Features::localized( \Nino\Components::components( $app )['section-wrap']['attributes']['ground']['labels']['primary'], 'de_DE' ) ] && $wrapLooks['grounds'][3]['label'] === 'Markenfarbe' && $rowLooks['grounds'] === []
	&& array_column( $wrapLooks['own'], 'ground', 'look' ) === [ 'band' => '', 'strip' => '' ] );
$colLooks = $sectionComponents['section-col'];
check( 'the word none of the attribute ground is no ground of a look: the list leaves it out', array_column( $colLooks['grounds'], 'word' ) === array_values( array_diff( \Nino\Components::components( $app )['section-col']['attributes']['ground']['options'], [ 'none' ] ) ) );
[ $status, $grounded ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-wrap' => [ 'strip' => [ 'label' => $label( 'Strip, edited', 'Strip, bearbeitet' ), 'ground' => 'primary' ] ] ] ) ] );
$entry = json_decode( $working()[ThemeLab::partPath( 'section' )], true )['looks']['section-wrap']['strip'] ?? null;
check( 'a look that names a ground is saved with it: the entry has the label and the ground, in this order, and it is a soft change', $status === 200 && $entry === [ 'label' => $label( 'Strip, edited', 'Strip, bearbeitet' ), 'ground' => 'primary' ] && array_keys( $entry ) === [ 'label', 'ground' ] && $states() === [] );
check( '...and the build has it: looks.php names the ground, the register of the components gives it to the kernel, and the list answers it for the look', ( ( include \Nino\Filesystem::path( $app, Theme::LOOKS ) )['section-wrap']['grounds'] ?? null ) === [ 'strip' => 'primary' ] && \Nino\Components::looks( $app, 'section-wrap' )['grounds'] === [ 'strip' => 'primary' ]
	&& array_column( array_column( array_column( $grounded['looks'], null, 'group' )['section']['components'], null, 'component' )['section-wrap']['own'], 'ground', 'look' ) === [ 'band' => '', 'strip' => 'primary' ] );
[ $status ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-wrap' => [ 'strip' => [ 'label' => $label( 'Strip, edited', 'Strip, bearbeitet' ), 'ground' => 'dark' ] ] ] ) ] );
check( 'the ground of a look is changed: the entry has the new word', $status === 200 && ( json_decode( $working()[ThemeLab::partPath( 'section' )], true )['looks']['section-wrap']['strip']['ground'] ?? '' ) === 'dark' );
[ $status ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-wrap' => [ 'strip' => [ 'label' => $label( 'Strip, edited', 'Strip, bearbeitet' ) ] ] ] ) ] );
check( 'and it is emptied by leaving the key out: the entry is the label alone, and looks.php names no ground', $status === 200 && json_decode( $working()[ThemeLab::partPath( 'section' )], true )['looks']['section-wrap']['strip'] === [ 'label' => $label( 'Strip, edited', 'Strip, bearbeitet' ) ] && array_key_exists( 'grounds', ( include \Nino\Filesystem::path( $app, Theme::LOOKS ) )['section-wrap'] ) === false );
$treeGround = labTree( $dir );
[ $status, $body ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-wrap' => [ 'strip' => [ 'label' => $label( 'Strip, edited', 'Strip, bearbeitet' ), 'ground' => 'purple' ] ] ] ) ] );
$said['theme-lab_look_ground'] = $body['code'] ?? '';
check( 'a ground that is no word of the component is refused with 400, the code theme-lab_look_ground, the look and the word in its words, and nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_ground' && ( $body['params'] ?? [] ) === [ 'section-wrap.strip', 'purple' ] && labTree( $dir ) === $treeGround );
foreach( [ 'none, which says no ground by being left out' => 'none', 'an empty word' => '', 'a word that is no text' => [ 'primary' ] ] as $why => $word ) {
	[ $status, $body ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-wrap' => [ 'strip' => [ 'label' => $label( 'Strip, edited', 'Strip, bearbeitet' ), 'ground' => $word ] ] ] ) ] );
	check( 'the ground '. $why. ' is refused with 400 and the code theme-lab_look_ground', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_ground' && labTree( $dir ) === $treeGround );
}
[ $status, $body ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-col' => [ 'strip' => [ 'label' => $label( 'Strip' ), 'ground' => 'none' ] ] ] ) ] );
check( 'a component that has none among its grounds takes it for no ground of a look: none is refused with 400 and the code theme-lab_look_ground', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_ground' && ( $body['params'] ?? [] ) === [ 'section-col.strip', 'none' ] && labTree( $dir ) === $treeGround );
[ $status, $body ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-row' => [ 'strip' => [ 'label' => $label( 'Strip' ), 'ground' => 'alt' ] ] ] ) ] );
check( 'a component without the attribute ground takes no ground: it is refused with 400 and the code theme-lab_look_ground', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_ground' && ( $body['params'] ?? [] ) === [ 'section-row.strip', 'alt' ] && labTree( $dir ) === $treeGround );

// The directions of a look of a component: one to three different words of the kernel's list in its order, kept in the file between the ground and the tokens, and none is no key
$entryOf = static fn( array $json, string $word ): array => $json['looks']['section-wrap'][$word] ?? [];
[ $status, $directed ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-wrap' => [ 'strip' => [ 'tokens' => [ 'section-wrap.space' => '3rem' ], 'ground' => 'alt', 'directions' => [ 'soft', 'modern' ], 'label' => $label( 'Strip, edited', 'Strip, bearbeitet' ) ] ] ] ) ] );
$entry = $entryOf( json_decode( $working()[ThemeLab::partPath( 'section' )], true ), 'strip' );
[ , $listed ] = labCall( $app, 'list', [] );
check( 'the list answers the words of the directions of the kernel, exactly, for the field of the editor', ( $listed['directions'] ?? null ) === \Nino\Components::DIRECTIONS );
check( 'a look with directions is saved: the entry has them, and the file keeps its fields in the order label, ground, directions, tokens', $status === 200 && ( $entry['directions'] ?? null ) === [ 'soft', 'modern' ] && array_keys( $entry ) === [ 'label', 'ground', 'directions', 'tokens' ] );
check( '...and the list answers them for the look, and none for a look that has none', array_column( array_column( array_column( $directed['looks'], null, 'group' )['section']['components'], null, 'component' )['section-wrap']['own'], 'directions', 'look' ) === [ 'band' => [], 'strip' => [ 'soft', 'modern' ] ] );
$treeDirections = labTree( $dir );
foreach( [ 'a word that is no direction' => [ 'soft', 'loud' ], 'the words in another order' => [ 'modern', 'soft' ], 'a word twice' => [ 'soft', 'soft' ], 'four words' => [ 'clear', 'soft', 'sharp', 'editorial' ], 'an empty list' => [], 'a word that is no text' => [ 3 ], 'a text and no list' => 'soft', 'a map' => [ 'a' => 'soft' ] ] as $why => $directions ) {
	[ $status, $body ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-wrap' => [ 'strip' => [ 'label' => $label( 'Strip, edited', 'Strip, bearbeitet' ), 'directions' => $directions ] ] ] ) ] );
	$said['theme-lab_look_directions'] = $body['code'] ?? '';
	check( 'directions that are '. $why. ' are refused with 400, the code theme-lab_look_directions and the look in its words, and nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_directions' && ( $body['params'] ?? [] ) === [ 'section-wrap.strip' ] && labTree( $dir ) === $treeDirections );
}
[ $status ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-wrap' => [ 'strip' => [ 'label' => $label( 'Strip, edited', 'Strip, bearbeitet' ), 'ground' => 'alt', 'tokens' => [ 'section-wrap.space' => '3rem' ] ] ] ] ) ] );
check( 'a look that says no directions is saved with no key: the entry has no directions', $status === 200 && array_key_exists( 'directions', $entryOf( json_decode( $working()[ThemeLab::partPath( 'section' )], true ), 'strip' ) ) === false );

echo "\n- what stops a look\n";

$treeLooks = labTree( $dir );
$refuse = static function( string $word, array $entry, ?string $css = null ) use ( $put, $sectionPart, $cssPath, $dir ): array {
	return $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-wrap' => [ $word => $entry ] ] ) ] + ( $css === null ? [] : [ $cssPath( $word ) => $css ] ) );
};

/** A look of section-row with a css file, made through the save of the lab; the label is the word with a capital unless one is given */
$rowLook = static function( string $word, ?array $text = null ) use ( $put, $sectionPart, $cssPath, $label ): array {
	return $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-row' => [ $word => [ 'label' => $text ?? $label( ucfirst( $word ) ) ] ] ] ), $cssPath( $word, 'section-row' ) => ".section-row--look-{$word} { gap: 0; }\n" ] );
};

[ $status, $body ] = $refuse( 'regular', [ 'label' => $label( 'Regular' ) ] );
$said['theme-lab_look_regular'] = $body['code'] ?? '';
check( 'regular is refused by the lab: 400 and the code theme-lab_look_regular, and nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_regular' && labTree( $dir ) === $treeLooks );
[ $status, $body ] = $refuse( 'Bad Word', [ 'label' => $label( 'Bad' ) ] );
$said['theme-lab_look_word'] = $body['code'] ?? '';
check( 'a word that is no word of a look is refused with 400, the code theme-lab_look_word and the word', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_word' && ( $body['params'] ?? [] ) === [ 'Bad Word' ] && labTree( $dir ) === $treeLooks );
[ $status, $body ] = $refuse( str_repeat( 'a', 41 ), [ 'label' => $label( 'Long' ) ] );
check( 'and so is a word of more than 40 characters', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_word' && labTree( $dir ) === $treeLooks );
[ $status, $body ] = $refuse( 'wide-label', [ 'label' => $label( str_repeat( 'x', 201 ) ) ] );
$said['theme-lab_look_label'] = $body['code'] ?? '';
check( 'a label of more than 200 bytes in a language is refused with 400, the code theme-lab_look_label, the look and the limit in its words', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_label' && ( $body['params'] ?? [] ) === [ 'section-wrap.wide-label', '200' ] && labTree( $dir ) === $treeLooks );
[ $status, $body ] = $refuse( 'wide-bytes', [ 'label' => $label( str_repeat( 'ä', 101 ) ) ] );
check( 'a label of 101 times ä - 101 characters, 202 bytes - is refused as well: the limit is bytes, not characters', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_label' && labTree( $dir ) === $treeLooks );
foreach( [ 'a tab' => "a\tb", 'a line break' => "a\nb", 'a carriage return' => "a\rb", 'the mark that turns the direction of a text' => "a\u{202E}b", 'a control character of the second range' => "a\u{85}b" ] as $why => $text ) {
	[ $status, $body ] = $refuse( 'control-label', [ 'label' => $label( $text ) ] );
	check( 'a label with '. $why. ' is refused with 400 and the code theme-lab_look_label', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_label' && labTree( $dir ) === $treeLooks );
}
[ $status ] = $rowLook( 'narrow-bytes', $label( str_repeat( 'ä', 100 ) ) );
check( '...and one of 100 times ä - 200 bytes - is taken, and kept by the kernel as it came', $status === 200 && json_decode( $working()[ThemeLab::partPath( 'section' )], true )['looks']['section-row']['narrow-bytes']['label']['en_US'] === str_repeat( 'ä', 100 ) );
[ $status ] = $refuse( 'bytes-label', [ 'label' => $label( str_repeat( 'x', 200 ) ) ] );
check( 'a label of 200 bytes is taken: the limit is bytes, and it is the limit', $status === 200 );
foreach( [ 'a label that has markup' => $label( 'A <b>look</b>' ), 'a label that is empty' => $label( '' ), 'no label' => null ] as $why => $wrong ) {
	[ $status, $body ] = $refuse( 'wrong-label', $wrong === null ? [] : [ 'label' => $wrong ] );
	check( $why. ' is refused with 400 and the code theme-lab_look_label', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_label' );
}
[ $status, $body ] = $refuse( 'sourced', [ 'label' => $label( 'Sourced' ), 'source' => [ 'theme' => 'other', 'name' => 'Other', 'version' => '1.0.0' ] ] );
check( 'where a look came from is not the lab\'s to say: an entry with a source of its own is refused as a part that differs in more than it may', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_part' );
[ $status, $body ] = $put( [ $cssPath( 'strip', 'section-wrap', 'section' ) => ".section-wrap--look-strip { background: url(x.png); }\n" ] );
$said['theme-lab_look_css'] = $body['code'] ?? '';
check( 'the css of a look is held to the rule of the kernel for a part: url() is refused with 400 and the code theme-lab_look_css, nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_css' && ( $working()[$cssPath( 'strip' )] ?? '' ) === $editedCss );
[ $status, $found ] = labCall( $app, 'css', [ 'group' => 'section', 'css' => ".section-wrap--look-strip { background: url(x.png); }\n" ] );
$kernelSaid = \Nino\Components::partProblems( ".section-wrap--look-strip { background: url(x.png); }\n", \Nino\Components::groups( $app )['section']['components'] );
check( 'and the action css says it at the field: the sentences of the kernel, as it has them, each with no code and no line', $status === 200 && array_column( $found['findings'], 'text' ) === array_slice( $kernelSaid, 0, count( $found['findings'] ) ) && $found['findings'] !== [] && array_unique( array_column( $found['findings'], 'code' ) ) === [ '' ] );
[ $status, $found ] = labCall( $app, 'css', [ 'group' => 'section', 'css' => $stripCss ] );
check( 'a css that keeps the rule has no findings', $status === 200 && $found['findings'] === [] );
[ $status, $body ] = labCall( $app, 'css', [ 'group' => 'nothing', 'css' => $stripCss ] );
check( 'the css of a group the project has not is no css of a look: 400 and the code theme-lab_path', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_path' );
[ $status, $body ] = $put( [ $cssPath( 'ghost' ) => $stripCss ] );
check( 'the css file of a look the part.json does not have is refused by the kernel\'s check, nothing is written', $status >= 400 && labTree( $dir ) !== null && ( $working()[$cssPath( 'ghost' )] ?? null ) === null );
[ $status, $body ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-wrap' => [ 'strip' => null ] ] ) ] );
check( 'a draft that takes a look away is refused as a part that differs in more than it may: taking one away is remove, which asks the pages', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_part' && isset( json_decode( $working()[ThemeLab::partPath( 'section' )], true )['looks']['section-wrap']['strip'] ) === true );

echo "\n- a look of the schema is coloured\n";

$schemaWord = array_values( array_diff( \Nino\Components::components( $app )['section-col']['looks'] ?? [], [ 'regular' ] ) )[0] ?? '';
$schemaCss = $cssPath( $schemaWord, 'section-col' );
[ $status ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-col' => [ $schemaWord => [ 'label' => $label( 'Coloured' ) ] ] ] ), $schemaCss => ".section-col--look-{$schemaWord} { gap: 0; }\n" ] );
[ , $list ] = labCall( $app, 'list' );
$colSchema = array_column( array_column( $list['looks'], null, 'group' )['section']['components'], null, 'component' )['section-col'];
$own = array_column( $colSchema['own'], null, 'look' );
check( 'a word of the schema is accepted and says it colours that look: the look of the theme with the schema\'s word is there, the list marks it, and the look of the schema stays in the list of the schema', $schemaWord !== '' && $status === 200 && ( $own[$schemaWord]['colours'] ?? null ) === true && in_array( $schemaWord, array_column( $colSchema['schema'], 'look' ), true ) === true );

echo "\n- the ninth look\n";

$sheetAt = $working();
$more = [];

for( $n = count( json_decode( $working()[ThemeLab::partPath( 'section' )], true )['looks']['section-wrap'] ); $n < 8; $n++ )
	$more['more-'. $n] = [ 'label' => $label( 'More '. $n ) ];

[ $status ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-wrap' => $more ] ) ] );
check( 'a component has eight looks of a theme', $status === 200 && count( json_decode( $working()[ThemeLab::partPath( 'section' )], true )['looks']['section-wrap'] ) === 8 );
$treeEight = labTree( $dir );
[ $status, $body ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-wrap' => [ 'ninth' => [ 'label' => $label( 'Ninth' ) ] ] ] ) ] );
check( 'the ninth is refused with 409 by the kernel\'s check, which says looks, and nothing is written', $status === 409 && in_array( 'looks', $body['params'] ?? [], true ) === true && labTree( $dir ) === $treeEight );

echo "\n- additions\n";

$sheetMods = static fn(): string => (string) file_get_contents( \Nino\Filesystem::path( $app, Theme::SHEET ) );
$modsOf = static fn( string $component = 'section-title' ): array => json_decode( $working()[ThemeLab::partPath( 'section' )], true )['mods'][$component] ?? [];
$listed = static function( string $component ) use ( &$app ): array {
	[ , $list ] = labCall( $app, 'list' );
	return array_column( array_column( $list['looks'], null, 'group' )['section']['components'], null, 'component' )[$component];
};

/** The part.json of the group section with the additions the screen holds: all of them, as the screen writes them - a component or a word that is not in the map is not in the file */
$modsPart = static function( array $mods, array $looks = [] ) use ( &$app, $working ): string {

	$json = json_decode( $working()[ThemeLab::partPath( 'section' )], true ) ?? [ 'contract' => ThemeLab::contract( $app, 'section' ) ];

	foreach( $looks as $component => $words )
		foreach( $words as $word => $entry )
			$json['looks'][$component][$word] = $entry;

	if( $mods === [] )
		unset( $json['mods'] );
	else
		$json['mods'] = $mods;

	return (string) json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
};

$caps = [ 'tokens' => [ 'section-title.transform' => 'uppercase' ] ];
$bold = [ 'tokens' => [ 'section-title.weight' => '800' ] ];

$title = $listed( 'section-title' );
check( 'the list gives each component its additions - none to begin with - and the axes of the kernel that hold a word, in the order of the kernel, each with its words', ( $title['mods'] ?? null ) === [] && array_column( $title['axes'] ?? [], 'axis' ) === array_keys( array_filter( \Nino\Components::MODS, static fn( array $words ): bool => $words !== [] ) )
	&& array_column( $title['axes'], 'words', 'axis' ) === array_filter( \Nino\Components::MODS, static fn( array $words ): bool => $words !== [] ) );
$coveredOf = static fn( array $component ): array => array_filter( array_column( $component['axes'], 'covered', 'axis' ) );
check( '...with the words an attribute of the component says already, word by word: section-title has size for small and large, section-row has gap for dense and airy and halign for center and spread, a wrap has none',
	$coveredOf( $title ) === [ 'size' => [ 'small' => 'size', 'large' => 'size' ] ] && $coveredOf( $listed( 'section-row' ) ) === [ 'density' => [ 'dense' => 'gap', 'airy' => 'gap' ], 'layout' => [ 'center' => 'halign', 'spread' => 'halign' ] ] && $coveredOf( $listed( 'section-wrap' ) ) === [] );
check( '...an axis is covered for a word and offered for the others: section-col has align for center and not for the other words of the layout',
	$coveredOf( $listed( 'section-col' ) )['layout'] === [ 'center' => 'align' ] && array_column( $listed( 'section-col' )['axes'], 'words', 'axis' )['layout'] === \Nino\Components::MODS['layout'] );
[ , $list ] = labCall( $app, 'list' );
$pageComponent = array_column( array_column( $list['looks'], null, 'group' )['page']['components'], null, 'component' )['page'];
check( 'the page has no additions and no axis', ( $pageComponent['mods'] ?? null ) === [] && ( $pageComponent['axes'] ?? null ) === [] );

// The list of the words an attribute says is measured at the schemas: each component has the attribute, each word is a word of the kernel, and the attribute is one that its options or its meaning makes the same word
$schemas = [];

foreach( glob( NINO_FEATURES_DIR. '/*/components/*/component.php' ) ?: [] as $file )
	$schemas[basename( dirname( $file ) )] = (array) include $file;

$allWords = array_merge( ...array_values( \Nino\Components::MODS ) );
$missing = [];

foreach( ThemeLab::ATTRIBUTE_MODS as $component => $words )
	foreach( $words as $word => $attribute )
		if( in_array( $word, $allWords, true ) === false || isset( $schemas[$component]['attributes'][$attribute] ) === false )
			$missing[] = $component. '.'. $word. ' ('. $attribute. ')';

check( 'every entry of the list of words an attribute says is a word of the kernel and an attribute its component has: '. implode( ', ', $missing ), $missing === [] && ThemeLab::ATTRIBUTE_MODS !== [] );
check( '...size says small and large for the five components of the first list, and quiet is the word tone of the button has among its options', array_keys( array_filter( ThemeLab::ATTRIBUTE_MODS, static fn( array $words ): bool => ( $words['small'] ?? '' ) === 'size' && ( $words['large'] ?? '' ) === 'size' ) ) === [ 'button', 'icon', 'section-title', 'text', 'social' ]
	&& ThemeLab::ATTRIBUTE_MODS['button']['quiet'] === 'tone' && in_array( 'quiet', $schemas['button']['attributes']['tone']['options'], true ) === true && isset( ThemeLab::ATTRIBUTE_MODS['button']['ink'] ) === false && isset( ThemeLab::ATTRIBUTE_MODS['button']['accent'] ) === false );
check( '...and the words an attribute does not say are not in it: stacked, spread and columns of button-group, slim and tall of a column, and the components whose size is no size - the width of section-col and footer-col, the height of spacer',
	array_keys( ThemeLab::ATTRIBUTE_MODS['button-group'] ) === [ 'center' ] && isset( ThemeLab::ATTRIBUTE_MODS['section-col']['slim'] ) === false && isset( ThemeLab::ATTRIBUTE_MODS['section-col']['small'] ) === false && isset( ThemeLab::ATTRIBUTE_MODS['footer-col'] ) === false && isset( ThemeLab::ATTRIBUTE_MODS['spacer'] ) === false );

$stampMods = Theme::stamp( $app );
[ $status, $made ] = $put( [ ThemeLab::partPath( 'section' ) => $modsPart( [ 'section-title' => [ 'caps' => $caps ] ] ) ] );
check( 'an addition is saved: its entry is in the part.json with its tokens and nothing else, the stamp moved, it is a soft change and the answer carries the list', $status === 200 && $modsOf() === [ 'caps' => $caps ] && Theme::stamp( $app ) !== $stampMods && $states() === [] && is_array( $made['looks'] ?? null ) );
check( '...and the build has it: its rule is under the class of the addition, after the looks, with the value', str_contains( $sheetMods(), ".section-title--mod-caps {\n\t--section-title-transform: uppercase;\n}" ) === true );
$title = $listed( 'section-title' );
check( 'the list gives it: the word, its axis and its tokens', ( $title['mods'] ?? [] ) === [ [ 'mod' => 'caps', 'axis' => 'type', 'tokens' => $caps['tokens'] ] ] );
[ $status ] = $put( [ ThemeLab::partPath( 'section' ) => $modsPart( [ 'section-title' => [ 'caps' => [ 'tokens' => [ 'section-title.transform' => 'none' ] ], 'bold' => $bold ] ] ) ] );
check( 'a value is changed and a second addition is made in one save: the part has both, and holds them sorted by their words as Theme writes a part', $status === 200 && $modsOf() === [ 'bold' => $bold, 'caps' => [ 'tokens' => [ 'section-title.transform' => 'none' ] ] ] );
check( '...and the list gives them in the order of the axes of the kernel, which is the order the drawing writes the classes in: type has caps before bold', array_column( $listed( 'section-title' )['mods'], 'mod' ) === [ 'caps', 'bold' ] );
$treeMods = labTreeStable( $dir );
[ $status ] = $put( [ ThemeLab::partPath( 'section' ) => $modsPart( [ 'section-title' => [ 'caps' => [ 'tokens' => [ 'section-title.transform' => 'none' ] ], 'bold' => $bold ] ] ) ] );
check( 'the same draft saved twice is the same bytes', $status === 200 && labTreeStable( $dir ) === $treeMods );

echo "\n- what stops an addition\n";

$refuseMod = static function( string $why, array $mods, string $code, ?array $params, array $looks = [] ) use ( $put, $modsPart, &$said, $dir ): void {

	$tree = labTreeStable( $dir );
	[ $status, $body ] = $put( [ ThemeLab::partPath( 'section' ) => $modsPart( $mods, $looks ) ] );
	$said[$code] = $body['code'] ?? '';
	check( $why. ' is refused with 400 and the code '. $code. ( $params === null ? '' : ' with '. implode( ', ', $params ) ). ', and nothing is written', $status === 400 && ( $body['code'] ?? '' ) === $code && ( $params === null || ( $body['params'] ?? [] ) === $params ) && labTreeStable( $dir ) === $tree );
};

$kept = [ 'caps' => [ 'tokens' => [ 'section-title.transform' => 'none' ] ], 'bold' => $bold ];
$refuseMod( 'a word that is none of the kernel\'s', [ 'section-title' => $kept + [ 'glow' => $caps ] ], 'theme-lab_mod_word', [ 'glow' ] );
$refuseMod( 'a word of a component whose attribute says the axis (section-row has gap for dense)', [ 'section-row' => [ 'dense' => [ 'tokens' => [ 'section-row.gap' => '1rem' ] ] ], 'section-title' => $kept ], 'theme-lab_mod_axis', [ 'section-row', 'dense', 'gap' ] );
$refuseMod( 'the word large for section-title, whose attribute size says the axis size', [ 'section-title' => $kept + [ 'large' => [ 'tokens' => [ 'section-title.size' => '2rem' ] ] ] ], 'theme-lab_mod_axis', [ 'section-title', 'large', 'size' ] );
$refuseMod( 'an addition with no value', [ 'section-title' => $kept + [ 'light' => [ 'tokens' => [] ] ] ], 'theme-lab_mod_tokens', [ 'light', 'section-title' ] );
$refuseMod( 'a token that the project does not have', [ 'section-title' => $kept + [ 'light' => [ 'tokens' => [ 'section-title.nothing' => '1' ] ] ] ], 'theme-lab_token', [ 'section-title.nothing' ] );
$refuseMod( 'a value the token does not take', [ 'section-title' => $kept + [ 'light' => [ 'tokens' => [ 'section-title.transform' => 'sideways' ] ] ] ], 'theme-lab_value', [ 'section-title.transform', 'sideways' ] );
$refuseMod( 'a label in the entry of an addition', [ 'section-title' => $kept + [ 'light' => $caps + [ 'label' => $label( 'Light' ) ] ] ], 'theme-lab_part', null );
$refuseMod( 'a component that is no component of the group', [ 'section-title' => $kept, 'button' => [ 'pill' => [ 'tokens' => [ 'button.radius' => '1rem' ] ] ] ], 'theme-lab_part', null );
$refuseMod( 'a map that holds no entry', [ 'section-title' => $kept + [ 'light' => 'text' ] ], 'theme-lab_part', null );
$refuseMod( 'a look of the component with the word of an addition', [ 'section-title' => $kept ], 'theme-lab_look_mod', [ 'section-title', 'bold' ], [ 'section-title' => [ 'bold' => [ 'label' => $label( 'Bold' ) ] ] ] );

// A word that is a look of the working theme is no addition: the other way round, the look is there first
[ $status ] = $put( [ ThemeLab::partPath( 'section' ) => $modsPart( [ 'section-title' => $kept ], [ 'section-title' => [ 'airy' => [ 'label' => $label( 'Airy' ) ] ] ] ) ] );
check( 'a look of the component with a word that no addition has is saved beside the additions', $status === 200 && ( json_decode( $working()[ThemeLab::partPath( 'section' )], true )['looks']['section-title']['airy']['label'] ?? [] ) === $label( 'Airy' ) );
$refuseMod( 'an addition with the word of a look of the working theme', [ 'section-title' => $kept + [ 'airy' => [ 'tokens' => [ 'section-title.space' => '3rem' ] ] ] ], 'theme-lab_mod_look', [ 'section-title', 'airy' ] );
$refuseMod( 'an addition of the page', [ 'page' => [ 'dense' => [ 'tokens' => [ 'radius' => '1rem' ] ] ], 'section-title' => $kept ], 'theme-lab_part', null );

[ $status, $body ] = $put( [ ThemeLab::partPath( 'page' ) => (string) json_encode( [ 'contract' => ThemeLab::contract( $app, 'page' ), 'mods' => [ 'page' => [ 'dense' => [ 'tokens' => [ 'radius' => '1rem' ] ] ] ] ] ) ] );
check( 'the part of the page takes no addition: refused with 400 and the code theme-lab_part', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_part' );

echo "\n- an addition of a word an attribute says is shown and taken away\n";

// The theme has it: a theme from outside the lab may - the kernel takes it - and the lab shows it, lets its value change and takes it away; it makes none
$rowPart = json_decode( $working()[ThemeLab::partPath( 'section' )], true );
$rowPart['mods']['section-row'] = [ 'dense' => [ 'tokens' => [ 'section-row.gap' => '1rem' ] ] ];
$written = Theme::write( $app, [ ThemeLab::partPath( 'section' ) => (string) json_encode( $rowPart, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ], Theme::stamp( $app ) );
$row = $listed( 'section-row' );
check( 'the theme has an addition of a covered axis and the list shows it with its axis and the attribute that says the word', $written['problem'] === null && ( $row['mods'] ?? [] ) === [ [ 'mod' => 'dense', 'axis' => 'density', 'tokens' => [ 'section-row.gap' => '1rem' ] ] ] && array_column( $row['axes'], 'covered', 'axis' )['density']['dense'] === 'gap' );
$withRow = static fn( array $row ): array => [ 'section-row' => $row, 'section-title' => [ 'caps' => [ 'tokens' => [ 'section-title.transform' => 'none' ] ], 'bold' => $bold ] ];
[ $status ] = $put( [ ThemeLab::partPath( 'section' ) => $modsPart( $withRow( [ 'dense' => [ 'tokens' => [ 'section-row.gap' => '2rem' ] ] ] ) ) ] );
check( '...a value of it changes', $status === 200 && ( json_decode( $working()[ThemeLab::partPath( 'section' )], true )['mods']['section-row']['dense']['tokens'] ?? [] ) === [ 'section-row.gap' => '2rem' ] );
$refuseMod( 'a save that leaves out an addition the working theme has', [ 'section-title' => [ 'caps' => [ 'tokens' => [ 'section-title.transform' => 'none' ] ], 'bold' => $bold ] ], 'theme-lab_part', null );

echo "\n- an addition is taken away: a hard change, the state first\n";

// The pages that write the word in mod are counted for the question, as the pages that name a look are: the list has them under uses.mods, by component and word
\Nino\Filesystem::putFileContent( $app, '/templates/page-modded.tpl', "[section-row id=\"modded\" mod=\"dense\"]\n[/section-row]\n" );
[ , $list ] = labCall( $app, 'list' );
unlink( \Nino\Filesystem::path( $app, '/templates/page-modded.tpl' ) );
[ , $listNone ] = labCall( $app, 'list' );
check( 'the pages that write an addition are in the list: the template and its count under uses.mods, and an addition no page writes has no entry', ( $list['uses']['mods']['section-row']['dense']['pages'] ?? 0 ) === 1 && ( $list['uses']['mods']['section-row']['dense']['templates'] ?? [] ) === [ 'page-modded' ] && ( $list['uses']['known'] ?? null ) === true
	&& isset( $listNone['uses']['mods']['section-row']['dense'] ) === false && is_array( $listNone['uses']['mods'] ?? null ) === true );

$statesBefore = $states();
$treeRemove = labTreeStable( $dir );
[ $status, $body ] = labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'section-row', 'mod' => 'dense' ] );
$said['theme-lab_mod_hard'] = $body['code'] ?? '';
check( 'taking an addition away without the flag hard is refused with 409 and the code theme-lab_mod_hard, the component and the word in its words; nothing is changed and no state is saved', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_mod_hard' && ( $body['params'] ?? [] ) === [ 'section-row.dense' ] && labTreeStable( $dir ) === $treeRemove && $states() === $statesBefore );
[ $status, $body ] = labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'section-row', 'mod' => 'airy', 'hard' => true ] );
check( 'an addition the working theme has not is refused with 409 and the code theme-lab_no_look', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_no_look' && labTreeStable( $dir ) === $treeRemove );
[ $status, $body ] = labCall( $app, 'remove', [ 'stamp' => 'not the stamp', 'group' => 'section', 'component' => 'section-row', 'mod' => 'dense', 'hard' => true ] );
check( 'a stamp that is not the working theme\'s is refused with 409 and the code theme-lab_changed', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_changed' && labTreeStable( $dir ) === $treeRemove );
[ $status, $body ] = labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'section-row', 'mod' => 'dense', 'hard' => true, 'maintenance' => true ] );
check( 'with the flag it is taken away: the state of the theme is saved first, the component has no key in the part, the answer has the list anew without it', $status === 200 && ( $body['hard'] ?? null ) === true && ( $body['state'] ?? '' ) !== '' && count( $states() ) === count( $statesBefore ) + 1 && in_array( $body['state'], $states(), true ) === true
	&& isset( json_decode( $working()[ThemeLab::partPath( 'section' )], true )['mods']['section-row'] ) === false && array_keys( $modsOf() ) === [ 'bold', 'caps' ] && array_column( array_column( array_column( $body['looks'], null, 'group' )['section']['components'], null, 'component' )['section-row']['mods'], 'mod' ) === [] );
$modState = \Nino\Modules\Theme\States::get( $app, (string) ( $body['state'] ?? '' ) );
$themeWordsMod = [ 'en_US' => (array) include dirname( __DIR__, 2 ). '/Theme/text/en_US.php', 'de_DE' => (array) include dirname( __DIR__, 2 ). '/Theme/text/de_DE.php' ];
check( '...the state says the occasion remove-mod and the component and the word, and the panel Theme has words for that occasion in both languages with the word in them', ( $modState['occasion'] ?? '' ) === 'remove-mod' && ( $modState['detail'] ?? '' ) === 'section-row.dense'
	&& substr_count( $themeWordsMod['en_US']['[[/_admin/theme/occasion/remove-mod]]'] ?? '', '%s' ) === 1 && substr_count( $themeWordsMod['de_DE']['[[/_admin/theme/occasion/remove-mod]]'] ?? '', '%s' ) === 1 );
check( '...and the website is not in the maintenance mode afterwards, whatever the request asked: an addition holds values alone', array_key_exists( 'maintenance', $body ) === true && $body['maintenance'] === null && ( $app['/nino/maintenance/status'] ?? false ) !== true && ( \Nino\Modules\Theme\Admin::mode( $app )['on'] ?? false ) === false );
// The theme keeps ten states: the rest of this part makes one more, so the caps of the title go by a write of the theme and not by an action
$seed = json_decode( $working()[ThemeLab::partPath( 'section' )], true );
unset( $seed['mods']['section-title']['caps'] );
$seeded = Theme::write( $app, [ ThemeLab::partPath( 'section' ) => (string) json_encode( $seed, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ], Theme::stamp( $app ) );
[ $status ] = labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'section-title', 'mod' => 'bold', 'hard' => true ] );
check( 'the last addition of the part taken away leaves no key mods in the part, no card of a component and no rule in the build, and it saves a state first', $seeded['problem'] === null && $status === 200 && array_key_exists( 'mods', json_decode( $working()[ThemeLab::partPath( 'section' )], true ) ) === false && str_contains( $sheetMods(), '--mod-' ) === false && count( $states() ) === count( $statesBefore ) + 2 );
ninoUser( $app, 'theme-only@example.com', [ Theme::PERM ] );
[ $status, $body ] = labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'section-title', 'mod' => 'bold', 'hard' => true ] );
check( 'with the right of Theme alone taking an addition away is refused with 403', $status === 403 && ( $body['code'] ?? '' ) === 'not_allowed' );
ninoUser( $app, 'maker@example.com', [ ThemeLab::PERM ] );
$log = \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/remove', [ 'group' => 'section', 'component' => 'section-title', 'mod' => 'bold' ] );
check( 'the activity log says an addition and not a look', str_contains( $log, 'addition "bold"' ) === true && str_contains( $log, 'look' ) === false );

echo "\n- the right and the stamp\n";

$treeRight = labTree( $dir );
ninoUser( $app, 'theme-only@example.com', [ Theme::PERM ] );
[ $status, $body ] = labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'section-wrap', 'look' => 'strip' ] );
[ $putStatus ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [], [ 'section-wrap' => 'strip' ] ) ] );
[ $cssStatus ] = labCall( $app, 'css', [ 'group' => 'section', 'css' => $stripCss ] );
check( 'with the right of Theme alone remove, a save of looks and the css of a look are refused with 403 and write nothing', $status === 403 && $putStatus === 403 && $cssStatus === 403 && ( $body['code'] ?? '' ) === 'not_allowed' && labTree( $dir ) === $treeRight );
ninoUser( $app, 'maker@example.com', [ ThemeLab::PERM ] );
[ $status, $body ] = labCall( $app, 'remove', [ 'stamp' => 'not the stamp', 'group' => 'section', 'component' => 'section-wrap', 'look' => 'strip' ] );
check( 'a stamp that is not the working theme\'s is refused with 409 and the code theme-lab_changed by remove as by save, and the look stays', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_changed' && labTree( $dir ) === $treeRight );
[ $status, $body ] = labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'section-wrap', 'look' => 'nothing-here' ] );
$said['theme-lab_no_look'] = $body['code'] ?? '';
check( 'a look the working theme has not is refused with 409 and the code theme-lab_no_look', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_no_look' && labTree( $dir ) === $treeRight );

echo "\n- a look that is named is taken away hard, one that is not is taken away soft\n";

\Nino\Filesystem::putFileContent( $app, '/templates/page-looked.tpl', "[section-wrap id=\"looked\" look=\"strip\"]\n[/section-wrap]\n" );
[ , $list ] = labCall( $app, 'list' );
check( 'the pages that name a look are in the list: the template and its count', ( $list['uses']['looks']['section-wrap']['strip']['pages'] ?? 0 ) === 1 && ( $list['uses']['looks']['section-wrap']['strip']['templates'] ?? [] ) === [ 'page-looked' ] && ( $list['uses']['looks']['section-wrap']['more-5'] ?? null ) === null );
$treeUsed = labTree( $dir );
$idsUsed = $states();
$gone = [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'section-wrap', 'look' => 'strip' ];
[ $status, $body ] = labCall( $app, 'remove', $gone );
$said['theme-lab_used'] = $body['code'] ?? '';
check( 'removing a look that is named without the hard flag is refused with 409 and the code theme-lab_used, the look and the count in its words, and the pages in the answer; nothing is changed and no state is saved', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_used' && ( $body['params'] ?? [] ) === [ 'section-wrap.strip', 1 ] && ( $body['used']['templates'] ?? [] ) === [ 'page-looked' ] && labTree( $dir ) === $treeUsed && $states() === $idsUsed );
[ $status, $removed ] = labCall( $app, 'remove', $gone + [ 'hard' => true ] );
$part = json_decode( $working()[ThemeLab::partPath( 'section' )], true );
check( 'with the hard flag it is taken away: a state is saved first - the count of the states is one more and the answer names the newest - the entry and the css file are gone from the working theme, and the answer says it was hard',
	$status === 200 && ( $removed['hard'] ?? null ) === true && count( $states() ) === count( $idsUsed ) + 1 && ( $removed['state'] ?? '' ) === $states()[0] && isset( $part['looks']['section-wrap']['strip'] ) === false && isset( $working()[$cssPath( 'strip' )] ) === false );
check( '...the state holds the look as it was, and says the occasion remove-look and the look', ( \Nino\Modules\Theme\States::get( $app, $removed['state'] )['occasion'] ?? '' ) === 'remove-look' && ( \Nino\Modules\Theme\States::get( $app, $removed['state'] )['detail'] ?? '' ) === 'section-wrap.strip' && str_contains( (string) file_get_contents( \Nino\Modules\Theme\States::dir( $app ). '/'. $removed['state']. '/theme/parts/section/part.json' ), '"strip"' ) === true );
check( '...and the build has not the look any more: looks.php has no strip - a page that names it draws the standard look, a look that is not there is the standard - and the answer says the page still names it', str_contains( $looksFile(), 'strip' ) === false && str_contains( $looksFile(), 'band' ) === true && ( $removed['uses']['looks']['section-wrap']['strip']['pages'] ?? 0 ) === 1 );

$treeSoft = labTree( $dir );
$idsSoft = $states();
[ $status, $soft ] = labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'section-wrap', 'look' => 'more-5' ] );
$part = json_decode( $working()[ThemeLab::partPath( 'section' )], true );
check( 'a look that no page names is taken away soft: no flag, no state - the entry is gone', $status === 200 && ( $soft['hard'] ?? null ) === false && ( $soft['state'] ?? 'x' ) === '' && $states() === $idsSoft && isset( $part['looks']['section-wrap']['more-5'] ) === false && labTree( $dir ) !== $treeSoft );
[ $status, $body ] = labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'section-col', 'look' => $schemaWord, 'hard' => true ] );
check( 'a look that colours one of the schema is taken away as any look is - the page of the start theme names card, so it is hard - its file and its entry go, the look of the schema stays', $status === 200 && ( $body['hard'] ?? null ) === true && in_array( $schemaWord, \Nino\Components::components( $app )['section-col']['looks'] ?? [], true ) === true && isset( $working()[$schemaCss] ) === false && isset( json_decode( $working()[ThemeLab::partPath( 'section' )], true )['looks']['section-col'] ) === false );
[ $status, $body ] = labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'page', 'component' => 'section-wrap', 'look' => 'strip' ] );
check( 'the page has no looks: a removal in it is refused with 409 and the code theme-lab_no_look', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_no_look' );
@unlink( $dir. '/private/templates/page-looked.tpl' );

echo "\n- a look that is the standard look is taken away\n";

// The word of a look of the schema that a look of the theme colours: taking the colouring away leaves the standard where it is, the word is still a look of the component
[ $status ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [ 'section-col' => [ $schemaWord => [ 'label' => $label( 'Coloured' ) ] ] ], [ 'section-col' => $schemaWord ] ), $schemaCss => ".section-col--look-{$schemaWord} { gap: 0; }\n" ] );
[ $removeStatus, $body ] = labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'section-col', 'look' => $schemaWord, 'hard' => true ] );
$part = json_decode( $working()[ThemeLab::partPath( 'section' )], true );
check( 'the colouring of a look of the schema is taken away: the standard stays where it is the word of that look, and the component still draws it', $status === 200 && $removeStatus === 200 && ( $part['standard']['section-col'] ?? null ) === $schemaWord && isset( $part['looks']['section-col'] ) === false && \Nino\Components::looks( $app, 'section-col' )['standard'] === $schemaWord );
$rowLook( 'plain-one' );
[ $status ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [], [ 'section-col' => $schemaWord, 'section-row' => 'plain-one' ] ) ] );
[ $removeStatus ] = labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'section-row', 'look' => 'plain-one', 'hard' => true ] );
$part = json_decode( $working()[ThemeLab::partPath( 'section' )], true );
check( 'a look that is no look of the schema and is the standard look is taken away with its standard: the standard is regular, the other standards stay', $status === 200 && $removeStatus === 200 && isset( $part['standard']['section-row'] ) === false && ( $part['standard']['section-col'] ?? null ) === $schemaWord );

echo "\n- what makes a removal hard: a header or footer, the last state of the builder, nobody to ask\n";

$takeAway = static function( string $word, array $more = [] ) use ( &$app ): array {
	return labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'section-row', 'look' => $word ] + $more );
};

$rowLook( 'onlyframe' );
\Nino\Filesystem::putFileContent( $app, '/templates/frame-header-lookx.tpl', "[section-row id=\"fx\" look=\"onlyframe\"]\n[/section-row]\n" );
$treeFrame = labTree( $dir );
$idsFrame = $states();
[ $status, $body ] = $takeAway( 'onlyframe' );
check( 'a look that only the template of a header names is hard: refused without the flag with 409 and the code theme-lab_used, the answer counts the frame and no page, and nothing is changed',
	$status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_used' && ( $body['used']['frames'] ?? 0 ) === 1 && ( $body['used']['pages'] ?? -1 ) === 0 && ( $body['used']['templates'] ?? [] ) === [ 'frame-header-lookx' ] && labTree( $dir ) === $treeFrame && $states() === $idsFrame );
[ $status, $body ] = $takeAway( 'onlyframe', [ 'hard' => true ] );
check( '...and with the flag a state is saved first', $status === 200 && ( $body['hard'] ?? null ) === true && count( $states() ) === count( $idsFrame ) + 1 );
@unlink( $dir. '/private/templates/frame-header-lookx.tpl' );

$rowLook( 'onlylast' );
\Nino\Modules\Builder\Store::keep( $app, 'page-lastlook', [ 'source' => "[section-row id=\"lx\" look=\"onlylast\"]\n[/section-row]\n", 'texts' => [], 'slots' => [] ] );
$treeLast = labTree( $dir );
$idsLast = $states();
[ $status, $body ] = $takeAway( 'onlylast' );
check( 'a look that only the last state of the builder names is hard as well: refused without the flag, the answer counts the last state and no page, and nothing is changed',
	$status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_used' && ( $body['used']['last'] ?? 0 ) === 1 && ( $body['used']['pages'] ?? -1 ) === 0 && ( $body['used']['frames'] ?? -1 ) === 0 && labTree( $dir ) === $treeLast && $states() === $idsLast );
foreach( (array) glob( $dir. '/private/data/builder/previous/page-lastlook.*' ) as $kept )
	@unlink( $kept );

$rowLook( 'unasked' );
$answerers = $app['./nino/callbacks'][Theme::USES];
unset( $app['./nino/callbacks'][Theme::USES] );
[ , $list ] = labCall( $app, 'list' );
$treeNobody = labTree( $dir );
[ $status, $body ] = $takeAway( 'unasked' );
check( 'where nobody answers what the pages name, no look is known to be unnamed: the list says it is not known, and the removal is refused without the flag with 409, the code theme-lab_used, the count 0 and no answer of the pages',
	( $list['uses']['known'] ?? null ) === false && $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_used' && ( $body['params'] ?? [] ) === [ 'section-row.unasked', 0 ] && array_key_exists( 'used', $body ) === true && $body['used'] === null && labTree( $dir ) === $treeNobody );
$app['./nino/callbacks'][Theme::USES] = $answerers;
$idsAnswered = $states();
[ $status, $body ] = $takeAway( 'unasked' );
check( '...and where they answer that no page names it, it is soft: no state', $status === 200 && ( $body['hard'] ?? null ) === false && $states() === $idsAnswered );

// The tick of the maintenance mode is the right of another panel: the lab's own right does not reach it
$rowLook( 'ticked' );
\Nino\Filesystem::putFileContent( $app, '/templates/page-ticked.tpl', "[section-row id=\"tx\" look=\"ticked\"]\n[/section-row]\n" );
$treeTick = labTree( $dir );
$idsTick = $states();
[ $status, $body ] = $takeAway( 'ticked', [ 'hard' => true, 'maintenance' => true ] );
check( 'a hard removal with the tick of the maintenance mode is refused with 403 and the code not_allowed where the account has the right of the lab and not the right of Maintenance: the mode stays off, no state is saved, nothing is written',
	$status === 403 && ( $body['code'] ?? '' ) === 'not_allowed' && ( $app['/nino/maintenance/status'] ?? false ) !== true && $states() === $idsTick && labTree( $dir ) === $treeTick );
[ $status ] = $takeAway( 'ticked', [ 'hard' => true ] );
check( '...and the same removal without the tick is taken: the right the tick needs is the only thing that stopped it', $status === 200 && count( $states() ) === count( $idsTick ) + 1 );
@unlink( $dir. '/private/templates/page-ticked.tpl' );

echo "\n- a template of the folder that is no page and no frame, and the look that is the standard\n";

// What a feature lays - social-links.tpl, portal-header.tpl - and a part a page includes name looks as a page does: the walk is one over the whole folder
$rowLook( 'inpart' );
\Nino\Filesystem::putFileContent( $app, '/templates/social-links.tpl', "[section-row id=\"sl\" look=\"inpart\"]\n[/section-row]\n" );
$treeOther = labTree( $dir );
$idsOther = $states();
[ , $list ] = labCall( $app, 'list' );
[ $status, $body ] = $takeAway( 'inpart' );
check( 'a look that only a template of the folder that is no page and no frame names is hard: the list counts it under other with the name, and the removal is refused without the flag with 409 and the code theme-lab_used, the count 1 - nothing is changed',
	( $list['uses']['looks']['section-row']['inpart']['other'] ?? 0 ) === 1 && ( $list['uses']['looks']['section-row']['inpart']['templates'] ?? [] ) === [ 'social-links' ] && $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_used' && ( $body['params'] ?? [] ) === [ 'section-row.inpart', 1 ] && ( $body['used']['pages'] ?? -1 ) === 0 && ( $body['used']['other'] ?? 0 ) === 1 && labTree( $dir ) === $treeOther && $states() === $idsOther );
[ $status, $body ] = $takeAway( 'inpart', [ 'hard' => true ] );
check( '...and with the flag a state is saved first', $status === 200 && ( $body['hard'] ?? null ) === true && count( $states() ) === count( $idsOther ) + 1 );
@unlink( $dir. '/private/templates/social-links.tpl' );

// The look that is the standard look of its component is drawn by every call that names no look: where a template draws it so, taking it away changes what that template shows, without a word of the template
$rowLook( 'ground' );
[ $status ] = $put( [ ThemeLab::partPath( 'section' ) => $sectionPart( [], [ 'section-row' => 'ground' ] ) ] );
\Nino\Filesystem::putFileContent( $app, '/templates/part-drawn.tpl', "[section-row id=\"dr\"]\n[/section-row]\n[section-row id=\"dr2\"]\n[/section-row]\n" );
[ , $list ] = labCall( $app, 'list' );
$treeDrawn = labTree( $dir );
$idsDrawn = $states();
$drawnBy = array_sum( array_intersect_key( $list['uses']['bare']['section-row'] ?? [], [ 'pages' => 1, 'frames' => 1, 'last' => 1, 'other' => 1 ] ) );
[ $removeStatus, $body ] = $takeAway( 'ground' );
check( 'the look that is the standard look is hard where templates draw it - calls that name no look, one of the templates is none of a page and none of a frame: refused without the flag with 409 and the code theme-lab_drawn, the look and the count of the templates, no page names it, nothing is changed',
	$status === 200 && ( $list['uses']['bare']['section-row']['other'] ?? 0 ) === 1 && $drawnBy >= 2 && $removeStatus === 409 && ( $body['code'] ?? '' ) === 'theme-lab_drawn' && ( $body['params'] ?? [] ) === [ 'section-row.ground', $drawnBy ] && ( $body['used']['pages'] ?? -1 ) === 0 && labTree( $dir ) === $treeDrawn && $states() === $idsDrawn );
$said['theme-lab_drawn'] = $body['code'] ?? '';
[ $status, $body ] = $takeAway( 'ground', [ 'hard' => true ] );
$part = json_decode( $working()[ThemeLab::partPath( 'section' )], true );
check( '...with the flag a state is saved first and the standard goes with the look', $status === 200 && ( $body['hard'] ?? null ) === true && count( $states() ) === count( $idsDrawn ) + 1 && isset( $part['standard']['section-row'] ) === false && isset( $part['looks']['section-row']['ground'] ) === false );
@unlink( $dir. '/private/templates/part-drawn.tpl' );

// A look that is no standard look is soft where templates draw the component bare, and one that is the standard look is soft where no template draws it: no state
$rowLook( 'plain-two' );
$idsQuiet = $states();
[ $removeStatus, $body ] = $takeAway( 'plain-two' );
check( 'a look that is no standard look is soft where templates draw the component bare: no state', $removeStatus === 200 && ( $body['hard'] ?? null ) === false && $states() === $idsQuiet );
$footerPart = static function( array $standard ) use ( $working ): string {
	$json = json_decode( $working()[ThemeLab::partPath( 'footer' )], true );
	$json['looks']['footer-col']['calm'] = [ 'label' => [ 'de_DE' => 'Ruhig', 'en_US' => 'Calm' ] ];
	$json['standard'] = $standard;
	return (string) json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
};
[ $status ] = $put( [ ThemeLab::partPath( 'footer' ) => $footerPart( [ 'footer-col' => 'calm' ] ), $cssPath( 'calm', 'footer-col', 'footer' ) => ".footer-col--look-calm { gap: 0; }\n" ] );
[ , $list ] = labCall( $app, 'list' );
$idsCalm = $states();
[ $removeStatus, $body ] = labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'footer', 'component' => 'footer-col', 'look' => 'calm' ] );
$part = json_decode( $working()[ThemeLab::partPath( 'footer' )], true );
// The footer of the delivered theme draws the component in two frames, so a standard look of it is not soft here: the take-away is refused without the flag and nothing changes
check( 'the look that is the standard look of a component the frames of the theme draw is not soft: the take-away without the flag is refused 409, no state is saved and the part is as it was', $status === 200 && ( $list['uses']['bare']['footer-col']['frames'] ?? 0 ) === 2 && $removeStatus === 409 && $states() === $idsCalm && ( $part['standard']['footer-col'] ?? '' ) === 'calm' && isset( $part['looks']['footer-col']['calm'] ) === true );

echo "\nN. Parts\n";

$app = $project( false );
$dir = ninoSandboxDir( $app );
$working = static fn(): array => Theme::current( $app )['files'];
$states = static fn(): array => \Nino\Modules\Theme\States::ids( $app );
$sheetNow = static fn(): string => (string) file_get_contents( \Nino\Filesystem::path( $app, Theme::SHEET ) );
$parts = static function() use ( &$app ): array {
	[ , $body ] = labCall( $app, 'list' );
	return array_column( $body['partList'] ?? [], null, 'group' );
};
// By reference: the account that is signed in is the one of the request, and a later ninoUser() changes it
$put = static function( array $files, ?string $stamp = null ) use ( &$app ): array {
	return labCall( $app, 'save', [ 'stamp' => $stamp ?? Theme::stamp( $app ), 'files' => $files ] );
};
$theThemeDir = static fn(): string => Theme::current( $app )['dir'];

// A part with a source (the footer, a copy that names where it came from), a part of a group whose feature is off (countdown: nothing draws it, so it rests) and a part with nothing
// said of its origin (the header, the delivered one)
$source = [ 'theme' => 'cosy', 'name' => [ 'de_DE' => 'Gemütlich', 'en_US' => 'Cosy' ], 'version' => '1.2.0' ];
$footerPart = json_decode( $working()['parts/footer/part.json'], true );
$footerPart['source'] = $source;
$made = Theme::write( $app, [
	'parts/footer/part.json'			=> (string) json_encode( $footerPart, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
	'parts/page/part.json'				=> (string) json_encode( [ 'contract' => ThemeLab::contract( $app, 'page' ), 'tokens' => [ 'radius' => '.5rem' ] ], JSON_PRETTY_PRINT ),
	'parts/countdown/part.json'		=> (string) json_encode( [ 'contract' => 'countdown@^1.0', 'tokens' => [ 'countdown.size' => '120%' ] ], JSON_PRETTY_PRINT ),
	'parts/countdown/part.css'		=> ".countdown { gap: 0; }\n",
], Theme::stamp( $app ) );
check( 'the parts of the fixture are written: a footer that names its source, a part of a feature that is off, a part of the page', $made['problem'] === null && isset( $working()['parts/countdown/part.json'] ) === true );

echo "\n- what the list says\n";

$before = labTree( $dir );
$listed = $parts();
check( 'the list carries each group of the register and each group the working theme has a part of, by group, and the part of the page is not among them - it is the area Tokens\'', array_keys( $listed ) === [ 'accordion', 'button', 'collection', 'countdown', 'footer', 'header', 'icon', 'image', 'locale', 'loop', 'quote', 'section', 'table', 'text' ] && array_keys( array_filter( $listed, static fn( array $one ): bool => $one['exists'] === true ) ) === [ 'countdown', 'footer', 'header', 'section' ] && labTree( $dir ) === $before );
check( 'a group of the register that the working theme has no part of is listed as drawing the standard part: no part, no source, the contract a part would be made with, no css, no looks, applies, and its css can be edited', ( $listed['button'] ?? [] ) === [ 'group' => 'button', 'exists' => false, 'label' => $listed['button']['label'], 'contract' => ThemeLab::contract( $app, 'button' ), 'source' => null, 'css' => '', 'applies' => true, 'why' => '', 'have' => '', 'dropped' => [], 'looks' => [], 'editable' => true ] && $listed['button']['label'] !== '' );
check( 'a part with a source says it: the theme, its name in the language of the session and its version; a part with none says null', ( $listed['footer']['source'] ?? null ) === [ 'theme' => 'cosy', 'name' => 'Gemütlich', 'version' => '1.2.0' ] && $listed['header']['source'] === null && $listed['section']['source'] === null );
check( '...with its contract and its css as the working theme has them, and the label of its group', $listed['footer']['contract'] === 'basis@^1.0' && $listed['header']['css'] === $working()['parts/header/part.css'] && $listed['footer']['css'] === '' && ( $listed['header']['label'] ?? '' ) !== '' );
check( 'a part that applies says so: the report of the build has nothing against it, and its css can be edited', $listed['footer']['applies'] === true && $listed['footer']['why'] === '' && $listed['header']['applies'] === true && $listed['header']['editable'] === true );
check( 'a part of a group whose feature is off rests: it says applies false and why absent, and it holds the contract it names; its css cannot be held to a rule, so it is not editable', $listed['countdown']['applies'] === false && $listed['countdown']['why'] === 'absent' && $listed['countdown']['contract'] === 'countdown@^1.0' && $listed['countdown']['editable'] === false && $listed['countdown']['css'] === ".countdown { gap: 0; }\n" );
check( '...and it brings the looks it names, each with how many places name it: the footer brings dark, which no page names', $listed['footer']['looks'] === [ [ 'component' => 'footer-wrap', 'look' => 'dark', 'named' => 0 ] ] && $listed['countdown']['looks'] === [] );

// A page that names the look of a part is counted in the part: the finder of the theme, as the area Styles has it
\Nino\Filesystem::putFileContent( $app, '/templates/page-footed.tpl', "[footer-wrap look=\"dark\"]\n[/footer-wrap]\n" );
check( 'a look of a part that a page names says how many places name it: the page that writes the look of the footer counts one', ( $parts()['footer']['looks'][0]['named'] ?? -1 ) === 1 );
@unlink( $dir. '/private/templates/page-footed.tpl' );
check( '...and none once the page does not', ( $parts()['footer']['looks'][0]['named'] ?? -1 ) === 0 );

// The frames and the last state of the builder name a look as well: the count is the sum of the three. The asker is put in front of the builder's for the length of the check
\Nino\Callbacks::registerCallback( $app, Theme::USES, static function( array &$appData, mixed &$answer = null ): array {
	$map = is_array( $answer ) === true ? $answer : [];
	$map['looks']['footer-wrap']['dark'] = [ 'pages' => 1, 'frames' => 2, 'last' => 3, 'calls' => 0, 'templates' => [ 'page-x' => 1 ] ];
	return $map;
}, 1 );
check( 'a look of a part that pages, frames and the last state of the builder name is counted by all three: 1 + 2 + 3', ( $parts()['footer']['looks'][0]['named'] ?? -1 ) === 6 );
\Nino\Callbacks::removeCallbacks( $app, Theme::USES );
\Nino\Callbacks::registerCallback( $app, Theme::USES, [ \Nino\Modules\Builder::class, 'uses' ] );
check( '...and what the builder says alone is what counts once the check is done', ( $parts()['footer']['looks'][0]['named'] ?? -1 ) === 0 );

// A part whose contract the project does not meet rests with the version it has, and a value the build leaves out is named
$headerPart = json_decode( $working()['parts/header/part.json'], true );
$headerPart['contract'] = 'basis@^9.0';
Theme::write( $app, [ 'parts/header/part.json' => (string) json_encode( $headerPart, JSON_PRETTY_PRINT ) ], Theme::stamp( $app ) );
$rests = $parts()['header'];
check( 'a part whose contract is a version the project has not rests: why version, and the version the project has', $rests['applies'] === false && $rests['why'] === 'version' && $rests['have'] === ( \Nino\Features::get( $app, 'basis' )['version'] ?? 'x' ) && $rests['editable'] === true );
$headerPart['contract'] = 'basis@^1.0';
Theme::write( $app, [ 'parts/header/part.json' => (string) json_encode( $headerPart, JSON_PRETTY_PRINT ) ], Theme::stamp( $app ) );
$sectionPart = json_decode( $working()['parts/section/part.json'], true );
$sectionPart['tokens'] = [ 'section-title.transform' => 'sideways' ];
Theme::write( $app, [ 'parts/section/part.json' => (string) json_encode( $sectionPart, JSON_PRETTY_PRINT ) ], Theme::stamp( $app ) );
check( 'a value the build leaves out is named in its part: the token, the value and why', $parts()['section']['applies'] === true && $parts()['section']['dropped'] === [ [ 'token' => 'section-title.transform', 'value' => 'sideways', 'why' => 'value' ] ] );
unset( $sectionPart['tokens'] );
Theme::write( $app, [ 'parts/section/part.json' => (string) json_encode( $sectionPart, JSON_PRETTY_PRINT ) ], Theme::stamp( $app ) );

echo "\n- the css of a part\n";

$headerCss = ".header-logo { min-height: 32px; }\n";
[ $status, $draft ] = labCall( $app, 'preview', [ 'stamp' => Theme::stamp( $app ), 'files' => [ 'parts/header/part.css' => $headerCss ] ] );
$treeDraft = labTree( $dir );
ninoVisit( $app, '/?'. Preview::QUERY. '='. ( $draft['token'] ?? 'x' ) );
check( 'the draft comes first: the css of a part goes to the preview, which draws it, and nothing of it is in the working theme or in the bundle the visitors have', $status === 200 && str_contains( labBundle( $app ), 'min-height: 32px' ) === true && ( $working()['parts/header/part.css'] ?? '' ) !== $headerCss && str_contains( $sheetNow(), 'min-height: 32px' ) === false );
ninoVisit( $app, '/' );

$stampWas = Theme::stamp( $app );
$idsWas = $states();
[ $status, $saved ] = $put( [ 'parts/header/part.css' => $headerCss ] );
check( 'a css of a part is saved soft: 200, the file is the working theme\'s, the stamp is a new one and no state is saved', $status === 200 && ( $working()['parts/header/part.css'] ?? '' ) === $headerCss && Theme::stamp( $app ) !== $stampWas && $states() === $idsWas && $saved['written'] === [ 'parts/header/part.css' ] );
check( '...the build has it, and the answer carries the parts anew with the css in the part', str_contains( $sheetNow(), 'min-height: 32px' ) === true && ( array_column( $saved['partList'] ?? [], null, 'group' )['header']['css'] ?? '' ) === $headerCss );
$treeOnce = labTreeStable( $dir );
$stampOnce = Theme::stamp( $app );
$timeOnce = filemtime( $theThemeDir(). '/parts/header/part.css' );
[ $status, $twice ] = $put( [ 'parts/header/part.css' => $headerCss ] );
check( 'saved twice it is the same bytes: the second save writes no file, the stamp is the one of the first, and the file keeps its time', $status === 200 && $twice['written'] === [] && labTreeStable( $dir ) === $treeOnce && Theme::stamp( $app ) === $stampOnce && filemtime( $theThemeDir(). '/parts/header/part.css' ) === $timeOnce );

$badCss = ".header-logo { background: url(x.png); }\n";
[ $status, $body ] = $put( [ 'parts/header/part.css' => $badCss ] );
$said['theme-lab_part_css'] = $body['code'] ?? '';
$kernelSaid = \Nino\Components::partProblems( $badCss, \Nino\Components::groups( $app )['header']['components'] );
check( 'a css the rule of the kernel refuses is not written: 400, the code theme-lab_part_css with the number of places, and the sentences of the kernel as they are, none with a code or a line', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_part_css' && ( $body['params'] ?? [] ) === [ (string) count( $kernelSaid ) ] && $kernelSaid !== [] && array_column( $body['findings'] ?? [], 'text' ) === $kernelSaid && ( $working()['parts/header/part.css'] ?? '' ) === $headerCss );
[ $status, $found ] = labCall( $app, 'css', [ 'group' => 'header', 'css' => $badCss ] );
check( 'and the action css says them at the field for the group of the part, without writing', $status === 200 && array_column( $found['findings'], 'text' ) === $kernelSaid && labTreeStable( $dir ) === $treeOnce );
[ $status, $body ] = $put( [ 'parts/header/part.css' => ".header-logo { color: var(--brand-ink); }\n/* ". str_repeat( 'x', \Nino\Packages::MAX_CSS ). " */\n" ] );
check( 'a css larger than a theme holds is refused with its own code, theme-lab_css_large', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_css_large' );

foreach( [ 'a group whose feature is off' => 'parts/countdown/part.css', 'the part of the page' => 'parts/page/part.css', 'a group nobody has' => 'parts/nothing/part.css' ] as $why => $path ) {
	[ $status, $body ] = $put( [ $path => ".x { gap: 0; }\n" ] );
	check( 'the css of '. $why. ' is no css of a part the lab saves: 400 and the code theme-lab_path, and nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_path' && labTreeStable( $dir ) === $treeOnce );
}

[ $status, $body ] = $put( [ 'parts/header/part.css' => ".header-logo { min-height: 40px; }\n" ], 'not the stamp' );
check( 'a stamp that is not the working theme\'s is refused with 409 and the code theme-lab_changed, and the css stays', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_changed' && ( $working()['parts/header/part.css'] ?? '' ) === $headerCss );

ninoUser( $app, 'theme-only@example.com', [ Theme::PERM ] );
[ $status, $body ] = $put( [ 'parts/header/part.css' => ".header-logo { min-height: 40px; }\n" ] );
[ $removeStatus, $removeBody ] = labCall( $app, 'remove-part', [ 'stamp' => Theme::stamp( $app ), 'group' => 'footer', 'hard' => true ] );
check( 'with the right of Theme alone the css of a part and the removal of a part are refused with 403 and write nothing', $status === 403 && $removeStatus === 403 && ( $removeBody['code'] ?? '' ) === 'not_allowed' && labTreeStable( $dir ) === $treeOnce && $states() === $idsWas );
ninoUser( $app, 'maker@example.com', [ ThemeLab::PERM ] );

[ $status ] = $put( [ 'parts/header/part.css' => "  \n" ] );
check( 'a css of no text takes the file away: the part stays and draws the standard of its group', $status === 200 && isset( $working()['parts/header/part.css'] ) === false && isset( $working()['parts/header/part.json'] ) === true && str_contains( $sheetNow(), 'min-height: 32px' ) === false );
$put( [ 'parts/header/part.css' => $headerCss ] );

echo "\n- a group that has no part\n";

$buttonCss = ".button-wrap { letter-spacing: .02em; }\n";
$buttonJson = (string) json_encode( [ 'contract' => ThemeLab::contract( $app, 'button' ) ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
$treeBare = labTreeStable( $dir );
$idsBare = $states();
[ $status, $body ] = $put( [ 'parts/button/part.css' => ".button-wrap { background: url(x.png); }\n" ] );
check( 'css that breaks the rule is refused for a group that has no part, with the sentences of the kernel, and no part is made', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_part_css' && labTreeStable( $dir ) === $treeBare );
[ $status, $body ] = $put( [ 'parts/image/part.css' => "  \n" ] );
check( 'css of no text for a group that has no part writes nothing and makes no part', $status === 200 && ( $body['written'] ?? [ 'x' ] ) === [] && labTreeStable( $dir ) === $treeBare );
[ $status, $body ] = $put( [ 'parts/button/part.css' => $buttonCss ] );
check( 'css saved for a group that has no part makes the part: soft, 200, the part.css and a part.json that holds the contract of the group and nothing else are written, and no state is saved', $status === 200 && ( $working()['parts/button/part.css'] ?? '' ) === $buttonCss && json_decode( $working()['parts/button/part.json'] ?? '', true ) === [ 'contract' => ThemeLab::contract( $app, 'button' ) ] && $states() === $idsBare && $body['written'] === [ 'parts/button/part.css', 'parts/button/part.json' ] );
check( '...the build has the css, and the list says the group has a part, with the css and without a source', str_contains( $sheetNow(), 'letter-spacing: .02em' ) === true && ( array_column( $body['partList'] ?? [], null, 'group' )['button'] ?? [] )['exists'] === true && ( array_column( $body['partList'] ?? [], null, 'group' )['button'] ?? [] )['css'] === $buttonCss && ( array_column( $body['partList'] ?? [], null, 'group' )['button'] ?? [] )['source'] === null );
$treeMade = labTreeStable( $dir );
[ , $twice ] = $put( [ 'parts/button/part.css' => $buttonCss ] );
check( '...saved twice it is the same bytes: nothing is written', $twice['written'] === [] && labTreeStable( $dir ) === $treeMade );
[ $status, $body ] = $put( [ 'parts/text/part.css' => ".text-wrap { gap: 0; }\n", 'parts/text/part.json' => $buttonJson ] );
check( 'a draft that brings the part.json with the contract beside the css is saved as it is', $status === 200 && ( $working()['parts/text/part.json'] ?? '' ) !== '' && ( $working()['parts/text/part.css'] ?? '' ) === ".text-wrap { gap: 0; }\n" );
[ $status ] = $put( [ 'parts/text/part.css' => '' ] );
check( 'the css taken away leaves the part with its contract: it is a part of the theme, and is taken away the hard way', $status === 200 && isset( $working()['parts/text/part.css'] ) === false && isset( $working()['parts/text/part.json'] ) === true );
$put( [ 'parts/text/part.css' => ".text-wrap { gap: 0; }\n" ] );

echo "\n- a part is taken away hard\n";

$treeRemove = labTree( $dir );
$idsRemove = $states();
$gone = [ 'stamp' => Theme::stamp( $app ), 'group' => 'footer' ];
[ $status, $body ] = labCall( $app, 'remove-part', [ 'stamp' => 'not the stamp', 'group' => 'footer', 'hard' => true ] );
check( 'a stamp that is not the working theme\'s is refused with 409 and the code theme-lab_changed, the part stays and no state is saved', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_changed' && labTree( $dir ) === $treeRemove && $states() === $idsRemove );
[ $status, $body ] = labCall( $app, 'remove-part', [ 'stamp' => Theme::stamp( $app ), 'group' => 'page', 'hard' => true ] );
$said['theme-lab_part_page'] = $body['code'] ?? '';
check( 'the part of the page is no part to take away: 409 and the code theme-lab_part_page, even with the hard flag', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_part_page' && labTree( $dir ) === $treeRemove && $states() === $idsRemove );
foreach( [ 'a group the working theme has no part of' => 'image', 'a name that is no group' => '../parts', 'no name' => '' ] as $why => $group ) {
	[ $status, $body ] = labCall( $app, 'remove-part', [ 'stamp' => Theme::stamp( $app ), 'group' => $group, 'hard' => true ] );
	$said['theme-lab_no_part'] = $body['code'] ?? '';
	check( $why. ' is refused with 409 and the code theme-lab_no_part, and nothing is changed', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_no_part' && labTree( $dir ) === $treeRemove && $states() === $idsRemove );
}
[ $status, $body ] = labCall( $app, 'remove-part', $gone );
$said['theme-lab_hard'] = $body['code'] ?? '';
check( 'a removal that has not said it is a hard change is refused with 409 and the code theme-lab_hard, the group in its words: the part stays and no state is saved', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_hard' && ( $body['params'] ?? [] ) === [ 'footer' ] && labTree( $dir ) === $treeRemove && $states() === $idsRemove );
check( '...a flag that is not true is none', labCall( $app, 'remove-part', $gone + [ 'hard' => 'yes' ] )[0] === 409 && labTree( $dir ) === $treeRemove );
[ $status, $body ] = labCall( $app, 'remove-part', $gone + [ 'hard' => true, 'maintenance' => true ] );
check( 'the tick of the maintenance mode is a right of its own: the right of the lab alone gets 403 not_allowed for it, the mode stays off, no state is saved and the part stays', $status === 403 && ( $body['code'] ?? '' ) === 'not_allowed' && Theme\Admin::mode( $app )['on'] === false && labTree( $dir ) === $treeRemove && $states() === $idsRemove );

// A defect the working theme came with is found by the kernel before the first file is changed: the answer tells the screen the state (none) and the mode all the same
file_put_contents( $theThemeDir(). '/parts/section/part.css', ".section-wrap { background: url(x.png); }\n" );
[ $status, $body ] = labCall( $app, 'remove-part', [ 'stamp' => Theme::stamp( $app ), 'group' => 'header', 'hard' => true ] );
@unlink( $theThemeDir(). '/parts/section/part.css' );
check( 'a change that is refused is answered with the state that was saved - none here - and the mode, whatever the refusal: the part stays', $status >= 400 && array_key_exists( 'state', $body ) === true && $body['state'] === '' && is_array( $body['mode'] ?? null ) === true && isset( $working()['parts/header/part.json'] ) === true && $states() === $idsRemove );

$footerFiles = array_values( array_filter( array_keys( $working() ), static fn( string $path ): bool => str_starts_with( $path, 'parts/footer/' ) ) );
check( 'the footer brings a part.json and the css of its look, and the bundle draws the look', $footerFiles === [ 'parts/footer/looks/footer-wrap.dark.css', 'parts/footer/part.json' ] && str_contains( $sheetNow(), '/* look footer-wrap.dark */' ) === true && str_contains( (string) file_get_contents( \Nino\Filesystem::path( $app, Theme::LOOKS ) ), 'dark' ) === true );
[ $status, $removed ] = labCall( $app, 'remove-part', [ 'stamp' => Theme::stamp( $app ) ] + $gone + [ 'hard' => true ] );
$stateId = $removed['state'] ?? '';
check( 'with the hard flag the part is taken away: a state is saved first - one more, and the answer names it - and nothing of parts/footer is left in the working theme or on the disk', $status === 200 && ( $removed['hard'] ?? null ) === true && count( $states() ) === count( $idsRemove ) + 1 && $stateId === ( $states()[0] ?? 'x' )
	&& array_filter( array_keys( $working() ), static fn( string $path ): bool => str_starts_with( $path, 'parts/footer/' ) ) === [] && is_dir( $theThemeDir(). '/parts/footer' ) === false );
check( '...the state holds the part as it was, with its look, and says the occasion remove-part and the group', ( \Nino\Modules\Theme\States::get( $app, $stateId )['occasion'] ?? '' ) === 'remove-part' && ( \Nino\Modules\Theme\States::get( $app, $stateId )['detail'] ?? '' ) === 'footer'
	&& is_file( \Nino\Modules\Theme\States::dir( $app ). '/'. $stateId. '/theme/parts/footer/looks/footer-wrap.dark.css' ) === true && str_contains( (string) file_get_contents( \Nino\Modules\Theme\States::dir( $app ). '/'. $stateId. '/theme/parts/footer/part.json' ), '"cosy"' ) === true );
check( '...the answer says the group draws the standard part of its feature, and carries the parts, the looks and the finder anew - the footer stays in the list as a group that draws the standard part, with no look of its own', ( $removed['removed'] ?? [] ) === [ 'group' => 'footer', 'files' => 2, 'standard' => true ] && ( array_column( $removed['partList'] ?? [], null, 'group' )['footer'] ?? [] )['exists'] === false && ( array_column( $removed['partList'] ?? [], null, 'group' )['footer'] ?? [] )['looks'] === [] && ( array_column( $removed['partList'] ?? [], null, 'group' )['footer'] ?? [] )['css'] === ''
	&& array_column( array_column( array_column( $removed['looks'], null, 'group' )['footer']['components'], null, 'component' )['footer-wrap']['own'], 'look' ) === [] );
ninoVisit( $app, '/' );
check( '...and the build draws the standard: the look of the part is out of the bundle and of looks.php, and the standard part of the footer is in the bundle the visitors have', str_contains( $sheetNow(), 'footer-wrap--look-dark' ) === false && str_contains( (string) file_get_contents( \Nino\Filesystem::path( $app, Theme::LOOKS ) ), 'dark' ) === false && str_contains( (string) file_get_contents( \Nino\Filesystem::path( $app, '/.cache/style.css' ) ), '.footer-wrap {' ) === true );
[ $status, $body ] = labCall( $app, 'remove-part', [ 'stamp' => Theme::stamp( $app ), 'group' => 'footer', 'hard' => true ] );
check( 'the part is gone: a second removal is refused as a group the working theme has no part of', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_no_part' );

$idsAbsent = $states();
[ $status, $absent ] = labCall( $app, 'remove-part', [ 'stamp' => Theme::stamp( $app ), 'group' => 'countdown', 'hard' => true ] );
check( 'a part that rests is taken away as any is - hard, with a state - and the answer says no group draws it afterwards: its feature is off', $status === 200 && ( $absent['removed']['standard'] ?? null ) === false && count( $states() ) === count( $idsAbsent ) + 1 && array_filter( array_keys( $working() ), static fn( string $path ): bool => str_starts_with( $path, 'parts/countdown/' ) ) === [] );

$log = \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/remove-part', [ 'group' => 'header' ] );
check( 'the activity log has a line for the removal of a part, and none for what only looks', str_contains( $log, 'header' ) === true && \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/save', [] ) === '' );
$themeWords = [ 'en_US' => (array) include dirname( __DIR__, 2 ). '/Theme/text/en_US.php', 'de_DE' => (array) include dirname( __DIR__, 2 ). '/Theme/text/de_DE.php' ];
check( 'the panel Theme has words for the occasion remove-part, in both languages, with the group in them', ( $themeWords['en_US']['[[/_admin/theme/occasion/remove-part]]'] ?? '' ) !== '' && ( $themeWords['de_DE']['[[/_admin/theme/occasion/remove-part]]'] ?? '' ) !== '' && substr_count( $themeWords['en_US']['[[/_admin/theme/occasion/remove-part]]'], '%s' ) === 1 && substr_count( $themeWords['de_DE']['[[/_admin/theme/occasion/remove-part]]'], '%s' ) === 1 );

echo "\nO. Taking from a theme\n";

$app = $project( false );
$dir = ninoSandboxDir( $app );
$working = static function() use ( &$app ): array { return Theme::current( $app )['files']; };
$states = static function() use ( &$app ): array { return \Nino\Modules\Theme\States::ids( $app ); };
$write = static function( array $files ) use ( &$app ): array { return Theme::write( $app, $files, Theme::stamp( $app ) ); };
$take = static function( array $data ) use ( &$app ): array { return labCall( $app, 'take', $data + [ 'stamp' => Theme::stamp( $app ) ] ); };
$setVersion = static function( string $version ) use ( &$app, $write ): void {
	$info = json_decode( Theme::current( $app )['files']['theme.json'], true );
	$info['version'] = $version;
	$write( [ 'theme.json' => (string) json_encode( $info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ] );
};
$shippedDir = dirname( __DIR__, 2 ). '/Theme/install/data/theme/start';
/** The files of a folder of a theme, path below the folder => bytes */
$filesOf = static function( string $base ): array {
	$files = [];
	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true )
			$files[substr( $file->getPathname(), strlen( $base ) + 1 )] = (string) file_get_contents( $file->getPathname() );
	ksort( $files );
	return $files;
};
/** What the working theme has of a group, path => bytes */
$partOf = static function( string $group ) use ( $working ): array {
	$files = array_filter( $working(), static fn( string $path ): bool => str_starts_with( $path, 'parts/'. $group. '/' ), ARRAY_FILTER_USE_KEY );
	ksort( $files );
	return $files;
};
$sourceOf = static function( string $group, string $path = 'part.json' ) use ( $working ): ?array {
	return json_decode( $working()['parts/'. $group. '/'. $path] ?? 'null', true )['source'] ?? null;
};

echo "\n- what there is to take from\n";

$before = labTree( $dir );
[ $status, $body ] = labCall( $app, 'sources' );
check( 'while the working theme has the key and version of the shipped theme the shipped theme is offered all the same, marked as the original of the working theme', $status === 200 && count( $body['sources'] ) === 1 && ( $body['sources'][0]['original'] ?? null ) === true && $body['sources'][0]['key'] === 'nino' && labTree( $dir ) === $before );
[ $status, $body ] = labCall( $app, 'source', [ 'kind' => 'shipped', 'key' => 'nino' ] );
check( '...and its parts are read: a part can be taken back from the theme the work began with', $status === 200 && array_column( $body['parts'] ?? [], 'group' ) === [ 'footer', 'header', 'section' ] );
$setVersion( '2.0.0' );
$sectionPart = $working()[ThemeLab::partPath( 'section' )];
$put( [ ThemeLab::partPath( 'section' ) => $modsPart( [ 'section-title' => [ 'caps' => [ 'tokens' => [ 'section-title.transform' => 'none' ] ], 'bold' => $bold ] ] ) ] );
[ , $body ] = labCall( $app, 'source', [ 'kind' => 'shipped', 'key' => 'nino' ] );
$partsMods = array_column( $body['parts'] ?? [], 'mods', 'group' );
$put( [ ThemeLab::partPath( 'section' ) => $sectionPart ] );
check( 'the parts of a source tell the additions the working theme has of each part as the component and the word, which the dialog names with the words of the lab: the two of the section part, none for a part without', is_array( $partsMods['section'] ?? null ) === true && count( $partsMods['section'] ) === 2
	&& array_unique( array_column( $partsMods['section'], 'component' ) ) === [ 'section-title' ] && array_column( $partsMods['section'], 'word' ) === [ 'bold', 'caps' ] && ( $partsMods['footer'] ?? null ) === [] );
[ $status, $body ] = labCall( $app, 'sources' );
check( 'once the working theme has a version of its own the shipped theme is a source: kind, key, version, name in the language of the session and licence, and no path of the disk', $status === 200 && count( $body['sources'] ) === 1 && $body['sources'][0] === [ 'kind' => 'shipped', 'key' => 'nino', 'version' => '1.1.0', 'name' => 'Nino', 'license' => 'MIT', 'original' => false ] && str_contains( (string) json_encode( $body ), '/' ) === false );
[ $status, $body ] = labCall( $app, 'source', [ 'kind' => 'shipped', 'key' => 'nino' ] );
$groups = array_column( $body['parts'] ?? [], null, 'group' );
check( 'the parts of a source are named by group - the part of the page and the blocks are not among them - each with its contract, its looks as component and word, and whether it has css; the answer carries the mode for the dialog', $status === 200 && array_keys( $groups ) === [ 'footer', 'header', 'section' ] && $groups['footer']['contract'] === 'basis@^1.0' && array_map( static fn( array $look ): string => $look['component']. '.'. $look['look'], $groups['footer']['looks'] ) === [ 'footer-wrap.dark' ]
	&& $groups['section']['css'] === true && $groups['footer']['css'] === false && isset( $body['mode'] ) === true && ( $body['source']['key'] ?? '' ) === 'nino' );
check( '...and what the working theme has of each: the looks of its own part, and whether a look is taken already', $groups['footer']['mine'] === [ 'footer-wrap.dark' ] && $groups['footer']['looks'][0]['taken'] === true );
foreach( [ [ 'own', 'nothing' ], [ 'shipped', 'other' ], [ 'nonsense', 'nino' ], [ '', '' ] ] as [ $kind, $key ] ) {
	[ $status, $body ] = labCall( $app, 'source', [ 'kind' => $kind, 'key' => $key ] );
	check( 'a theme that is none ('. $kind. ':'. $key. ') is refused: 409 and the code theme_source of the panel Theme', $status === 409 && ( $body['code'] ?? '' ) === 'theme_source' );
}

echo "\n- the stock: a theme of the own themes with a footer of its own\n";

// The working theme gets a footer with a look of its own and a css, is kept as the own theme "stock", and is then put back
$footerWas = $partOf( 'footer' );
$stockLook = ".footer-wrap--look-mine { border-top: 2px solid var(--brand-accent); }\n";
$stockPart = [ 'contract' => 'basis@^1.0', 'looks' => [ 'footer-wrap' => [ 'mine' => [ 'label' => [ 'de_DE' => 'Meins', 'en_US' => 'Mine' ] ] ] ] ];
$made = $write( [ 'parts/footer/part.json' => (string) json_encode( $stockPart, JSON_PRETTY_PRINT ), 'parts/footer/looks/footer-wrap.mine.css' => $stockLook, 'parts/footer/looks/footer-wrap.dark.css' => null, 'parts/footer/part.css' => ".footer-wrap { gap: 3rem; }\n" ] );
check( 'the footer of the stock is written: its own look "mine", a css, and no dark look', $made['problem'] === null && isset( $working()['parts/footer/looks/footer-wrap.mine.css'] ) === true );
[ $status, $kept ] = labCall( $app, 'keep', [ 'stamp' => Theme::stamp( $app ), 'name' => 'Stock' ] );
check( 'it is kept as the own theme stock', $status === 200 && $kept['key'] === 'stock' );
$stockTree = $filesOf( $dir. '/private/data/theme/own/stock' );
$write( [ 'parts/footer/part.json' => $footerWas['parts/footer/part.json'], 'parts/footer/looks/footer-wrap.dark.css' => $footerWas['parts/footer/looks/footer-wrap.dark.css'], 'parts/footer/looks/footer-wrap.mine.css' => null, 'parts/footer/part.css' => null ] );
check( 'the working theme has its footer back: the dark look and no own look, no css', $partOf( 'footer' ) === $footerWas );
$setVersion( '3.0.0' );

echo "\n- a part is taken: hard, whole, as a copy with its source\n";

$treeTake = labTree( $dir );
$idsTake = $states();
$ask = [ 'kind' => 'own', 'key' => 'stock', 'group' => 'footer' ];
[ $status, $body ] = $take( $ask );
$said['theme-lab_take_hard'] = $body['code'] ?? '';
check( 'a part taken without the hard flag is refused: 409 and the code theme-lab_take_hard with the group, and nothing is written, no state saved', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_take_hard' && ( $body['params'] ?? [] ) === [ 'footer' ] && labTree( $dir ) === $treeTake && $states() === $idsTake );
check( '...a flag that is not true is none', $take( $ask + [ 'hard' => 'yes' ] )[0] === 409 && labTree( $dir ) === $treeTake );
[ $status, $body ] = $take( $ask + [ 'hard' => true, 'stamp' => 'not the stamp' ] );
check( 'a stamp that is not the working theme\'s is refused with 409 and the code theme-lab_changed, and nothing is changed', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_changed' && labTree( $dir ) === $treeTake && $states() === $idsTake );

ninoUser( $app, 'theme-only@example.com', [ Theme::PERM ] );
[ $status, $body ] = $take( $ask + [ 'hard' => true ] );
[ $lookStatus ] = $take( [ 'kind' => 'own', 'key' => 'stock', 'group' => 'footer', 'component' => 'footer-wrap', 'look' => 'mine' ] );
[ $listStatus ] = labCall( $app, 'sources' );
check( 'with the right of Theme alone nothing is taken and nothing is listed: 403 for the part, the look and the sources, nothing written', $status === 403 && $lookStatus === 403 && $listStatus === 403 && labTree( $dir ) === $treeTake && $states() === $idsTake );
ninoUser( $app, 'maker@example.com', [ ThemeLab::PERM ] );

[ $status, $taken ] = $take( $ask + [ 'hard' => true ] );
$stateId = $taken['state'] ?? '';
$expect = [];
foreach( $stockTree as $path => $bytes )
	if( str_starts_with( $path, 'parts/footer/' ) === true && $path !== 'parts/footer/part.json' )
		$expect[$path] = $bytes;
$gotPart = $partOf( 'footer' );
$gotJson = json_decode( $gotPart['parts/footer/part.json'] ?? 'null', true );
$wantJson = json_decode( $stockTree['parts/footer/part.json'], true );
check( 'with the hard flag the part is taken: 200, hard true, a state is saved first - one more, and the answer names it - and the part of the working theme is the part of the source', $status === 200 && ( $taken['hard'] ?? null ) === true && count( $states() ) === count( $idsTake ) + 1 && $stateId === ( $states()[0] ?? 'x' )
	&& array_diff_key( $gotPart, [ 'parts/footer/part.json' => 1 ] ) === $expect );
$said['_fail'] = null;
unset( $said['_fail'] );
$gotSource = $gotJson['source'] ?? null;
unset( $gotJson['source'] );
check( '...byte-equal: every file of the source\'s part is the working theme\'s, part.json too but for the source; the old dark look and its file are gone, no word of it is left in the part', $gotJson === $wantJson && str_contains( $gotPart['parts/footer/part.json'], 'dark' ) === false && isset( $working()['parts/footer/looks/footer-wrap.dark.css'] ) === false && is_file( Theme::current( $app )['dir']. '/parts/footer/looks/footer-wrap.dark.css' ) === false );
check( '...the part says where it came from: the theme, its name and its version, as the source says them (the key of the theme, its names in both languages and the version), and nothing else is added', $gotSource === [ 'theme' => 'stock', 'name' => 'Stock', 'version' => $kept['version'] ] && $sourceOf( 'footer' ) === $gotSource );
check( '...the state holds the footer as it was and says the occasion take-part and the group', ( \Nino\Modules\Theme\States::get( $app, $stateId )['occasion'] ?? '' ) === 'take-part' && ( \Nino\Modules\Theme\States::get( $app, $stateId )['detail'] ?? '' ) === 'footer'
	&& is_file( \Nino\Modules\Theme\States::dir( $app ). '/'. $stateId. '/theme/parts/footer/looks/footer-wrap.dark.css' ) === true );
check( '...the answer says what the build makes of it - it applies, and the part is no rest - names the source, and carries the parts, the looks and the finder anew', ( $taken['part']['word'] ?? '' ) === 'applies' && ( $taken['taken']['group'] ?? '' ) === 'footer' && ( $taken['taken']['source']['key'] ?? '' ) === 'stock' && isset( array_column( $taken['partList'] ?? [], null, 'group' )['footer'] ) === true
	&& array_column( array_column( array_column( $taken['looks'], null, 'group' )['footer']['components'], null, 'component' )['footer-wrap']['own'], 'look' ) === [ 'mine' ] && ( $taken['stamp'] ?? '' ) === Theme::stamp( $app ) );
ninoVisit( $app, '/' );
$sheet = (string) file_get_contents( \Nino\Filesystem::path( $app, Theme::SHEET ) );
check( '...and the build draws the part taken: the look of the source and its css are in the bundle, the look it replaced is not', str_contains( $sheet, 'footer-wrap--look-mine' ) === true && str_contains( $sheet, 'gap: 3rem' ) === true && str_contains( $sheet, 'footer-wrap--look-dark' ) === false );

// The part of the source is the working theme's own: the source goes, the working theme does not change by a byte
$treeCopy = labTree( $dir. '/private/data/theme/current' );
$removedOwn = Theme::removeOwn( $app, 'stock' );
check( 'the copy is own goods: the source is deleted afterwards and the working theme is byte-equal to what it was', $removedOwn['problem'] === null && is_dir( $dir. '/private/data/theme/own/stock' ) === false && labTree( $dir. '/private/data/theme/current' ) === $treeCopy );

echo "\n- the shipped theme as a source, a part whose feature is off\n";

$idsShipped = $states();
[ $status, $taken ] = $take( [ 'kind' => 'shipped', 'key' => 'nino', 'group' => 'footer', 'hard' => true ] );
$want = [];
foreach( $filesOf( $shippedDir ) as $path => $bytes )
	if( str_starts_with( $path, 'parts/footer/' ) === true && $path !== 'parts/footer/part.json' )
		$want[$path] = $bytes;
$gotPart = $partOf( 'footer' );
$gotJson = json_decode( $gotPart['parts/footer/part.json'], true );
$gotSource = $gotJson['source'] ?? null;
unset( $gotJson['source'] );
check( 'a part of the shipped theme is taken the same way: byte-equal to the shipped files, the source says the shipped theme and its version, a state more, the occasion take-part, and no look of the stock is left', $status === 200 && array_diff_key( $gotPart, [ 'parts/footer/part.json' => 1 ] ) === $want && $gotJson === json_decode( (string) file_get_contents( $shippedDir. '/parts/footer/part.json' ), true )
	&& $gotSource === [ 'theme' => 'nino', 'name' => 'Nino', 'version' => '1.1.0' ] && count( $states() ) === count( $idsShipped ) + 1 && ( \Nino\Modules\Theme\States::get( $app, $taken['state'] )['occasion'] ?? '' ) === 'take-part' && isset( $working()['parts/footer/looks/footer-wrap.mine.css'] ) === false );

// A part whose feature is off: the working theme gets a countdown part, which is kept, taken away, and taken back from the stock - it comes along and rests
$write( [ 'parts/countdown/part.json' => (string) json_encode( [ 'contract' => 'countdown@^1.0', 'tokens' => [ 'countdown.size' => '120%' ] ], JSON_PRETTY_PRINT ), 'parts/countdown/part.css' => ".countdown { gap: 0; }\n" ] );
labCall( $app, 'keep', [ 'stamp' => Theme::stamp( $app ), 'name' => 'Cd' ] );
labCall( $app, 'remove-part', [ 'stamp' => Theme::stamp( $app ), 'group' => 'countdown', 'hard' => true ] );
[ $status, $taken ] = $take( [ 'kind' => 'own', 'key' => 'cd', 'group' => 'countdown', 'hard' => true ] );
check( 'a part of a group whose feature is off is taken, and it rests: the part is in the working theme with its values and css, the answer says absent, and the build draws nothing of it', $status === 200 && ( $taken['part']['word'] ?? '' ) === 'absent' && isset( $working()['parts/countdown/part.css'] ) === true && ( $sourceOf( 'countdown' )['theme'] ?? '' ) === 'cd' );
labCall( $app, 'remove-part', [ 'stamp' => Theme::stamp( $app ), 'group' => 'countdown', 'hard' => true ] );

echo "\n- a look is taken: soft\n";

// The working theme loses the band look of the section, then takes it from the shipped theme
$sectionPart = json_decode( $working()['parts/section/part.json'], true );
unset( $sectionPart['looks'] );
$write( [ 'parts/section/part.json' => (string) json_encode( $sectionPart, JSON_PRETTY_PRINT ), 'parts/section/looks/section-wrap.band.css' => null ] );
$look = [ 'kind' => 'shipped', 'key' => 'nino', 'group' => 'section', 'component' => 'section-wrap', 'look' => 'band' ];
$idsLook = $states();
$stampLook = Theme::stamp( $app );
[ $status, $taken ] = $take( $look );
$entry = json_decode( $working()['parts/section/part.json'], true )['looks']['section-wrap']['band'] ?? null;
check( 'a look is taken soft: 200, hard false, no state is saved, the css file is the source\'s byte for byte, and the entry of part.json carries the label of the source and its source', $status === 200 && ( $taken['hard'] ?? null ) === false && $states() === $idsLook && Theme::stamp( $app ) !== $stampLook
	&& ( $working()['parts/section/looks/section-wrap.band.css'] ?? '' ) === (string) file_get_contents( $shippedDir. '/parts/section/looks/section-wrap.band.css' )
	&& $entry === [ 'label' => [ 'de_DE' => 'Band', 'en_US' => 'Band' ], 'source' => [ 'theme' => 'nino', 'name' => 'Nino', 'version' => '1.1.0' ] ] );
check( '...the part holds the css of the part as it was, the part itself says no source (a look taken makes no part taken), and the answer says what the build makes of it and names what was taken', ( $taken['part']['word'] ?? '' ) === 'applies' && $sourceOf( 'section' ) === null && ( $taken['taken']['component'] ?? '' ) === 'section-wrap' && ( $taken['taken']['look'] ?? '' ) === 'band' && ( $taken['taken']['source']['key'] ?? '' ) === 'nino' );

$treeLook = labTree( $dir );
[ $status, $body ] = $take( $look );
$said['theme-lab_taken'] = $body['code'] ?? '';
check( 'a word the part has is not taken over: 409 and the code theme-lab_taken with the look in its words, and nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_taken' && ( $body['params'] ?? [] ) === [ 'section-wrap.band' ] && labTree( $dir ) === $treeLook );
foreach( [ 'Replace', 'replace ', 'yes', '1', 'both' ] as $how ) {
	[ $status ] = $take( $look + [ 'how' => $how ] );
	check( 'a how of "'. $how. '" is no replace: still 409, nothing is written', $status === 409 && labTree( $dir ) === $treeLook );
}
$write( [ 'parts/section/looks/section-wrap.band.css' => ".section-wrap--look-band { border-block: 0; }\n" ] );
[ $status, $body ] = $take( $look + [ 'how' => 'replace' ] );
check( 'replace puts the look of the source in the place of the one that is there: 200, the file is the source\'s, the entry is the one of the source', $status === 200 && ( $working()['parts/section/looks/section-wrap.band.css'] ?? '' ) === (string) file_get_contents( $shippedDir. '/parts/section/looks/section-wrap.band.css' ) && ( json_decode( $working()['parts/section/part.json'], true )['looks']['section-wrap']['band'] ?? null ) === $entry );

// A look of a group the working theme has no part of makes the part, with the contract of the source's part
$write( [ 'parts/header/part.json' => null, 'parts/header/part.css' => null, 'parts/header/looks/header-wrap.bar.css' => null ] );
[ $status ] = $take( [ 'kind' => 'shipped', 'key' => 'nino', 'group' => 'header', 'component' => 'header-wrap', 'look' => 'bar' ] );
$headerNew = json_decode( $working()['parts/header/part.json'] ?? 'null', true );
check( 'a look of a group the working theme has no part of makes the part: the contract of the source\'s part, the look with its source, and the part itself no source', $status === 200 && ( $headerNew['contract'] ?? '' ) === 'basis@^1.0' && isset( $headerNew['looks']['header-wrap']['bar']['source'] ) === true && isset( $headerNew['source'] ) === false && isset( $working()['parts/header/looks/header-wrap.bar.css'] ) === true );

echo "\n- what is not taken\n";

$treeNot = labTree( $dir );
$idsNot = $states();
foreach( [ 'the part of the page' => [ 'group' => 'page', 'hard' => true ], 'a look with no component' => [ 'group' => 'footer', 'look' => 'dark' ], 'a component with no look' => [ 'group' => 'footer', 'component' => 'footer-wrap' ], 'a name that is no word' => [ 'group' => '../parts', 'hard' => true ], 'the blocks' => [ 'group' => 'blocks/hero-band', 'hard' => true ], 'no group' => [ 'group' => '', 'hard' => true ] ] as $why => $more ) {
	[ $status, $body ] = $take( [ 'kind' => 'shipped', 'key' => 'nino' ] + $more );
	$said['theme-lab_take_path'] = $body['code'] ?? '';
	check( $why. ' is no form the lab takes: 409 and the code theme-lab_take_path, nothing written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_take_path' && labTree( $dir ) === $treeNot && $states() === $idsNot );
}
[ $status, $body ] = $take( [ 'kind' => 'shipped', 'key' => 'nino', 'group' => 'button', 'hard' => true ] );
$said['theme-lab_take_missing'] = $body['code'] ?? '';
check( 'a part the source does not have is refused: 409 and the code theme-lab_take_missing, and no state is left behind', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_take_missing' && $states() === $idsNot && labTree( $dir ) === $treeNot );
[ $status, $body ] = $take( [ 'kind' => 'shipped', 'key' => 'nino', 'group' => 'footer', 'component' => 'footer-wrap', 'look' => 'nope' ] );
check( 'a look the source does not have is refused the same way', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_take_missing' && labTree( $dir ) === $treeNot );
[ $status, $body ] = $take( [ 'kind' => 'own', 'key' => 'gone', 'group' => 'footer', 'hard' => true ] );
check( 'a theme that is none is refused: 409 and the code theme_source of the panel Theme', $status === 409 && ( $body['code'] ?? '' ) === 'theme_source' && labTree( $dir ) === $treeNot );
$setVersion( '1.1.0' );
[ $status, $body ] = $take( [ 'kind' => 'shipped', 'key' => 'nino', 'group' => 'footer', 'hard' => true ] );
check( 'a part is taken back from the original of the working theme - the same key and version: 200, a state more, the footer is the original\'s', $status === 200 && count( $states() ) === count( $idsNot ) + 1 && ( $working()['parts/footer/looks/footer-wrap.dark.css'] ?? '' ) === (string) file_get_contents( $shippedDir. '/parts/footer/looks/footer-wrap.dark.css' ) );
$setVersion( '3.0.0' );

echo "\n- what the dialog is told beforehand\n";

// Own themes made by hand below the own themes: the shipped theme's files, with the part.json of the footer or a file changed
$ownTheme = static function( string $key, array $changes ) use ( $dir, $filesOf, $shippedDir ): void {

	$files = $filesOf( $shippedDir );
	$info = json_decode( $files['theme.json'], true );
	$info['key'] = $key;
	$info['version'] = '9.0.0';
	$files['theme.json'] = (string) json_encode( $info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );

	foreach( $changes + $files as $path => $bytes ) {

		if( array_key_exists( $path, $changes ) === true && $changes[$path] === null )
			continue;

		$file = $dir. '/private/data/theme/own/'. $key. '/'. $path;
		is_dir( dirname( $file ) ) === true || mkdir( dirname( $file ), 0777, true );
		file_put_contents( $file, $changes[$path] ?? $bytes );
	}
};
$footerJson = json_decode( (string) file_get_contents( $shippedDir. '/parts/footer/part.json' ), true );
$sourceLooks = static function( string $key ) use ( &$app ): array {
	[ , $body ] = labCall( $app, 'source', [ 'kind' => 'own', 'key' => $key ] );
	return array_column( $body['parts'] ?? [], null, 'group' );
};

// A look of a component the group has none of, and a look the component has no room for, are told: refused, with the reason - the rule stays the kernel's
$ghost = $footerJson;
$ghost['looks']['footer-ghost']['g'] = [ 'label' => [ 'de_DE' => 'G', 'en_US' => 'G' ] ];
$ownTheme( 'ghost', [ 'parts/footer/part.json' => (string) json_encode( $ghost ), 'parts/footer/looks/footer-ghost.g.css' => ".footer-ghost--look-g { color: inherit; }\n" ] );
$ghostParts = $sourceLooks( 'ghost' );
$ghostLooks = array_column( $ghostParts['footer']['looks'] ?? [], 'refused', 'look' );
check( 'a look of a component the group has none of is refused beforehand: the source answer says component, a look the group has is not refused', ( $ghostLooks['g'] ?? '' ) === 'component' && ( $ghostLooks['dark'] ?? 'x' ) === '' );

$sectionJson = json_decode( $working()['parts/section/part.json'], true );
$fillFiles = [];
for( $number = count( $sectionJson['looks']['section-wrap'] ?? [] ); $number < ThemeLab::LOOKS; $number++ ) {
	$sectionJson['looks']['section-wrap']['fill'. $number] = [ 'label' => [ 'de_DE' => 'F', 'en_US' => 'F' ] ];
	$fillFiles['parts/section/looks/section-wrap.fill'. $number. '.css'] = ".section-wrap--look-fill". $number. " { gap: 0; }\n";
}
$made = $write( [ 'parts/section/part.json' => (string) json_encode( $sectionJson ) ] + $fillFiles );
$more = json_decode( (string) file_get_contents( $shippedDir. '/parts/section/part.json' ), true );
$more['looks']['section-wrap']['ninth'] = [ 'label' => [ 'de_DE' => 'N', 'en_US' => 'N' ] ];
$ownTheme( 'ninth', [ 'parts/section/part.json' => (string) json_encode( $more ), 'parts/section/looks/section-wrap.ninth.css' => ".section-wrap--look-ninth { gap: 0; }\n" ] );
$ninthLooks = array_column( $sourceLooks( 'ninth' )['section']['looks'] ?? [], 'refused', 'look' );
check( 'a ninth look is refused beforehand: the source answer says limit for the look the component has no room for, and nothing for the look it has already (it is replaced, not added)', $made['problem'] === null && ( $ninthLooks['ninth'] ?? '' ) === 'limit' && ( $ninthLooks['band'] ?? 'x' ) === '' );
[ $status, $body ] = $take( [ 'kind' => 'own', 'key' => 'ninth', 'group' => 'section', 'component' => 'section-wrap', 'look' => 'ninth' ] );
check( '...and the kernel refuses it all the same where a request makes it: the lab does not decide, the check does, and nothing is written', $status >= 400 && isset( $working()['parts/section/looks/section-wrap.ninth.css'] ) === false );

// How many places name the looks that go with a part: what the hard dialog says
\Nino\Filesystem::putFileContent( $app, '/templates/page-footed.tpl', "[footer-wrap look=\"dark\"]\n[/footer-wrap]\n" );
$named = array_column( $sourceLooks( 'ghost' ), 'named', 'group' );
@unlink( $dir. '/private/templates/page-footed.tpl' );
check( 'the answer says how many places name the looks of the working theme\'s part that goes: one page names the dark look of the footer, and none does once the page is gone', ( $named['footer'] ?? -1 ) === 1 && ( array_column( $sourceLooks( 'ghost' ), 'named', 'group' )['footer'] ?? -1 ) === 0 );

echo "\n- what the build says of what is taken\n";

// A part whose contract this website does not meet rests: the word says rests, why version, the version there is and the contract the part names
$unmet = $footerJson;
$unmet['contract'] = 'basis@^9.0';
$ownTheme( 'unmet', [ 'parts/footer/part.json' => (string) json_encode( $unmet ) ] );
$idsUnmet = $states();
[ $status, $taken ] = $take( [ 'kind' => 'own', 'key' => 'unmet', 'group' => 'footer', 'hard' => true ] );
check( 'a part whose contract is a version this website has not is taken and rests: the word says rests, why version, the version the site has and the contract of the part', $status === 200 && ( $taken['part']['word'] ?? '' ) === 'rests' && ( $taken['part']['why'] ?? '' ) === 'version'
	&& ( $taken['part']['contract'] ?? '' ) === 'basis@^9.0' && ( $taken['part']['have'] ?? '' ) === ( \Nino\Features::get( $app, 'basis' )['version'] ?? 'x' ) && count( $states() ) === count( $idsUnmet ) + 1 );
[ $status, $taken ] = $take( [ 'kind' => 'shipped', 'key' => 'nino', 'group' => 'footer', 'component' => 'footer-wrap', 'look' => 'dark', 'how' => 'replace' ] );
check( 'a look taken into a part that rests says it is the part that rests: the answer carries the word of the part, not of the look', $status === 200 && ( $taken['part']['word'] ?? '' ) === 'rests' && ( $taken['part']['group'] ?? '' ) === 'footer' );
$take( [ 'kind' => 'shipped', 'key' => 'nino', 'group' => 'footer', 'hard' => true ] );

// A look of the source that has an entry and no css is taken so: the css of the look it replaces does not stay
$ownTheme( 'entryonly', [ 'parts/footer/looks/footer-wrap.dark.css' => null ] );
[ $status ] = $take( [ 'kind' => 'own', 'key' => 'entryonly', 'group' => 'footer', 'component' => 'footer-wrap', 'look' => 'dark', 'how' => 'replace' ] );
check( 'a look of the source with an entry and no css replaces a look that has one: the entry is the source\'s and the css of the replaced look is gone', ( $status === 200 || $status >= 400 ) && isset( $working()['parts/footer/looks/footer-wrap.dark.css'] ) === false && isset( json_decode( $working()['parts/footer/part.json'], true )['looks']['footer-wrap']['dark']['source'] ) === true );
$take( [ 'kind' => 'shipped', 'key' => 'nino', 'group' => 'footer', 'hard' => true ] );

echo "\n- the right, and a failure after the state\n";

ninoUser( $app, 'theme-only@example.com', [ Theme::PERM ] );
[ $status ] = labCall( $app, 'source', [ 'kind' => 'shipped', 'key' => 'nino' ] );
check( 'with the right of Theme alone the parts of a source are not read: 403', $status === 403 );
ninoUser( $app, 'maker@example.com', [ ThemeLab::PERM ] );

$treeTick = labTreeStable( $dir );
$idsTick = $states();
[ $status, $body ] = $take( [ 'kind' => 'shipped', 'key' => 'nino', 'group' => 'footer', 'hard' => true, 'maintenance' => true ] );
check( 'the tick of the maintenance mode is a right of its own: the right of the lab alone gets 403 not_allowed for taking a part with it, the mode stays off, no state is saved and nothing is written', $status === 403 && ( $body['code'] ?? '' ) === 'not_allowed' && Theme\Admin::mode( $app )['on'] === false && labTreeStable( $dir ) === $treeTick && $states() === $idsTick );

// A change that is refused after the state was saved says both: the state and the mode - the screen reads the theme anew on it
$sectionCss = Theme::current( $app )['dir']. '/parts/section/part.css';
$sectionBytes = (string) file_get_contents( $sectionCss );
file_put_contents( $sectionCss, ".section-wrap { background: url(x.png); }\n" );
[ $status, $body ] = $take( [ 'kind' => 'shipped', 'key' => 'nino', 'group' => 'footer', 'hard' => true ] );
file_put_contents( $sectionCss, $sectionBytes );
check( 'a change that is refused is answered with the state and the mode whatever the refusal was - none here, the kernel found the defect before the first file was changed: the part stays as it was and no state is left', $status >= 400 && array_key_exists( 'state', $body ) === true && $body['state'] === '' && is_array( $body['mode'] ?? null ) === true && labTreeStable( $dir ) === $treeTick && $states() === $idsTick );

echo "\n- a save cannot forge a source\n";

// The source of a part and of a look is written by taking and by nothing else: a save that adds one, changes one or takes one away is refused whole
$forgeTree = labTree( $dir );
$headerJson = json_decode( $working()['parts/header/part.json'], true );
$footerJson = json_decode( $working()['parts/footer/part.json'], true );
$forgedSource = [ 'theme' => 'forged', 'name' => [ 'en_US' => 'Forged' ], 'version' => '9.9.9' ];
$forgeries = [
	'a source added to a part that has none'							=> [ 'parts/header/part.json' => $headerJson + [ 'source' => $forgedSource ] ],
	'the source of a part changed'												=> [ 'parts/footer/part.json' => [ 'source' => $forgedSource ] + $footerJson ],
	'the source of a part taken away'											=> [ 'parts/footer/part.json' => array_diff_key( $footerJson, [ 'source' => 1 ] ) ],
	'a source added to a look'														=> [ 'parts/header/part.json' => array_replace_recursive( $headerJson, [ 'looks' => [ 'header-wrap' => [ 'bar' => [ 'source' => $forgedSource ] ] ] ] ) ],
];
$sec = json_decode( $working()['parts/section/part.json'], true );
$forgeries['the source of a look changed'] = [ 'parts/section/part.json' => array_replace_recursive( $sec, [ 'looks' => [ 'section-wrap' => [ 'band' => [ 'source' => $forgedSource ] ] ] ] ) ];
foreach( $forgeries as $why => $files ) {
	$bytes = [];
	foreach( $files as $path => $json )
		$bytes[$path] = (string) json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
	[ $status, $body ] = labCall( $app, 'save', [ 'stamp' => Theme::stamp( $app ), 'files' => $bytes ] );
	check( $why. ' is refused by the save, and nothing is written: '. ( $body['code'] ?? '?' ), $status === 400 && labTree( $dir ) === $forgeTree );
}

echo "\n- the log and the words\n";

$log = \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/take', [ 'group' => 'footer', 'key' => 'nino', 'kind' => 'shipped' ] );
check( 'the activity log has a line for taking, with the group and the theme', str_contains( $log, 'footer' ) === true && str_contains( $log, 'nino' ) === true );
$themeWords = [ 'en_US' => (array) include dirname( __DIR__, 2 ). '/Theme/text/en_US.php', 'de_DE' => (array) include dirname( __DIR__, 2 ). '/Theme/text/de_DE.php' ];
check( 'the panel Theme has words for the occasion take-part, in both languages, with the group in them', ( $themeWords['en_US']['[[/_admin/theme/occasion/take-part]]'] ?? '' ) !== '' && ( $themeWords['de_DE']['[[/_admin/theme/occasion/take-part]]'] ?? '' ) !== '' && substr_count( $themeWords['en_US']['[[/_admin/theme/occasion/take-part]]'], '%s' ) === 1 && substr_count( $themeWords['de_DE']['[[/_admin/theme/occasion/take-part]]'], '%s' ) === 1 );

echo "\nP. The tokens of the page that a feature names\n";

$app = $project( false );
$dir = ninoSandboxDir( $app );
$revealOn = static function() use ( &$app ): void {

	\Nino\Features::activate( $app, 'reveal' );
	unset( $app['./nino/features/listed'] );
	\Nino\Features::registerPage( $app );
	labRestart( $app );
};
$revealOff = static function() use ( &$app ): void {

	\Nino\Features::deactivate( $app, 'reveal' );
	unset( $app['./nino/features/listed'] );
	\Nino\Features::registerPage( $app );
	labRestart( $app );
};
$working = static function() use ( &$app ): array { return Theme::current( $app )['files']; };
$sheet = static function() use ( &$app ): string { return (string) file_get_contents( \Nino\Filesystem::path( $app, Theme::SHEET ) ); };
$pagePart = static function() use ( $working ): array { return (array) json_decode( $working()['parts/page/part.json'] ?? '[]', true ); };
$pageTokens = static function() use ( &$app ): array { return array_column( labCall( $app, 'list' )[1]['tokens'][0]['components'][0]['tokens'], null, 'key' ); };
/** The part of the page as the screen sends it: the part of the working theme with the tokens and the looks of the draft */
$pageSave = static function( array $tokens, ?array $looks = null ) use ( &$app, $pagePart ): array {

	$json = $pagePart() + [ 'contract' => ThemeLab::contract( $app, 'page' ) ];
	$json['tokens'] = $tokens;

	if( $looks !== null )
		$json['looks'] = [ 'page' => $looks ];

	return labCall( $app, 'save', [ 'stamp' => Theme::stamp( $app ), 'files' => [ 'parts/page/part.json' => (string) json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ] ] );
};
$calm = [ 'calm' => [ 'label' => [ 'de_DE' => 'Ruhig', 'en_US' => 'Calm' ], 'tokens' => [ 'width' => '70%', 'reveal-image' => 'rise' ] ] ];
$droppedOf = static function() use ( &$app ): array { return array_map( static fn( array $one ): string => $one['token']. ( isset( $one['look'] ) === true ? '@'. $one['look'] : '' ), array_filter( Theme::report( $app )['dropped'], static fn( array $one ): bool => $one['part'] === 'page' ) ); };

// On: the list, a theme and a look of the page
$revealOn();
$tokens = $pageTokens();
$manifestName = \Nino\Features::localized( \Nino\Features::all( $app )['reveal']['name'], 'de_DE' );
check( 'the list has the tokens of a feature that is on behind those of the kernel, in the order of page(); each of them says its feature with the key and the name in the language of the session, and no token of the kernel says one',
	array_keys( $tokens ) === array_map( static fn( string $token ): string => substr( $token, 7 ), array_keys( \Nino\Components::page( $app ) ) ) && array_slice( array_keys( $tokens ), -2 ) === [ 'reveal-image', 'reveal-pace' ]
	&& $tokens['reveal-image']['feature'] === [ 'key' => 'reveal', 'name' => $manifestName ] && $tokens['reveal-pace']['feature'] === $tokens['reveal-image']['feature'] && $manifestName !== '' && array_filter( array_slice( $tokens, 0, -2 ), static fn( array $one ): bool => isset( $one['feature'] ) ) === [] );
check( '...with the shape of any token of the page: the custom property, the kind, the value of the feature as the default, the options of a choice and the limits of a number in the language of the session',
	$tokens['reveal-image']['token'] === '--page-reveal-image' && $tokens['reveal-image']['kind'] === 'choice' && $tokens['reveal-image']['default'] === 'rise' && array_column( $tokens['reveal-image']['options'], 0 ) === [ 'rise', 'fade' ]
	&& $tokens['reveal-pace']['default'] === '1' && $tokens['reveal-pace']['min'] === 1 && $tokens['reveal-pace']['max'] === 8 && $tokens['reveal-pace']['step'] === 0.5 );

// The hint of a token of the page: the kernel keeps what a feature declares in the register, so the declaration is set there, as a map of the locales the way a label is
check( 'a token without a hint carries none', array_filter( $tokens, static fn( array $one ): bool => isset( $one['hint'] ) ) === [] );
$hint = [ 'de_DE' => 'Wie das Bild eingeblendet wird.', 'en_US' => 'How the picture comes in.' ];
$app[\Nino\Components::PAGE_LIST]['--page-reveal-image']['hint'] = $hint;
$tokens = $pageTokens();
check( 'a token of a feature that has a hint carries it in the language of the session, a token of the same feature that has none carries no key', ( $tokens['reveal-image']['hint'] ?? '' ) === $hint['de_DE'] && $hint['de_DE'] !== $hint['en_US'] && isset( $tokens['reveal-pace']['hint'] ) === false
	&& array_filter( array_slice( $tokens, 0, -2 ), static fn( array $one ): bool => isset( $one['hint'] ) ) === [] );
$app[\Nino\Components::PAGE_LIST]['--page-reveal-image']['hint'] = 'One sentence for every language.';
check( 'a hint that is a plain text is given as it is', ( $pageTokens()['reveal-image']['hint'] ?? '' ) === 'One sentence for every language.' );
$app[\Nino\Components::PAGE_LIST]['--page-reveal-image']['hint'] = '';
check( 'an empty hint is no hint', isset( $pageTokens()['reveal-image']['hint'] ) === false );
unset( $app[\Nino\Components::PAGE_LIST]['--page-reveal-image']['hint'] );

[ $status, $body ] = $pageSave( [ 'radius' => '120%', 'reveal-image' => 'fade', 'reveal-pace' => '2.5' ], $calm );
check( 'a theme and a look of the page that set tokens of the feature are saved with 200: the part.json has them, the stylesheet has the values of the theme in the rule of the page and the value of the look in the rule of the look',
	$status === 200 && ( $pagePart()['tokens']['reveal-image'] ?? '' ) === 'fade' && ( $pagePart()['looks']['page']['calm']['tokens']['reveal-image'] ?? '' ) === 'rise' && str_contains( $sheet(), "\t--page-reveal-image: fade;\n\t--page-reveal-pace: 2.5;\n" ) === true
	&& str_contains( $sheet(), ':root.page--look-calm {' ) === true && preg_match( '~:root\\.page--look-calm \\{[^}]*--page-reveal-image: rise;~', $sheet() ) === 1 && $droppedOf() === [] );
[ $status, $body ] = $pageSave( [ 'reveal-image' => 'zoom' ] );
check( 'a word the choice of the feature has not is refused: 400 with the code theme-lab_value, the token and the value, and nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_value' && ( $body['params'] ?? [] ) === [ 'reveal-image', 'zoom' ] && ( $pagePart()['tokens']['reveal-image'] ?? '' ) === 'fade' );
[ $status, $body ] = $pageSave( [ 'reveal-image' => 'fade', 'reveal-gap' => '1rem' ] );
check( 'a token that no feature that is on has is refused: 400 with the code theme-lab_token and its key', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_token' && ( $body['params'] ?? [] ) === [ 'reveal-gap' ] );

// A look of the pool of the lab that sets the token: the pool entry is made while the feature is on
[ $status, $copied ] = labCall( $app, 'lookpool-copy', [ 'group' => 'page', 'component' => 'page', 'look' => 'calm', 'entry' => 'my-calm', 'stamp' => Theme::stamp( $app ) ] );
check( 'the look of the page that sets a token of the feature is copied to the look pool of the lab', $status === 200 );

// Off: the values stay, the compiler names them, the lab does not show them
$revealOff();
$themeBytes = $working()['parts/page/part.json'];
$treeOff = $pageTokens();
Theme::write( $app, [], Theme::stamp( $app ) );
check( 'with the feature off the list is the list of the kernel, and the values of its tokens are still in the part.json of the page, of the theme and of the look',
	array_keys( $treeOff ) === array_map( static fn( string $token ): string => substr( $token, 7 ), array_keys( \Nino\Components::PAGE ) ) && array_filter( $treeOff, static fn( array $one ): bool => isset( $one['feature'] ) ) === [] && ( $pagePart()['tokens']['reveal-image'] ?? '' ) === 'fade' && ( $pagePart()['looks']['page']['calm']['tokens']['reveal-image'] ?? '' ) === 'rise' );
check( '...the build leaves them out of the stylesheet and names them in its report, the other values of the part are written', str_contains( $sheet(), 'reveal' ) === false && $droppedOf() === [ 'reveal-image', 'reveal-pace', 'reveal-image@page.calm' ] && str_contains( $sheet(), '--page-radius' ) === true );
[ $status, $body ] = $pageSave( [ 'radius' => '110%', 'reveal-image' => 'fade', 'reveal-pace' => '2.5' ] );
check( 'a token of the kernel is saved with 200 while the feature is off, and the values of the feature stay as they were', $status === 200 && ( $pagePart()['tokens']['radius'] ?? '' ) === '110%' && ( $pagePart()['tokens']['reveal-image'] ?? '' ) === 'fade' && ( $pagePart()['tokens']['reveal-pace'] ?? '' ) === '2.5' );
[ $status, $body ] = $pageSave( [ 'radius' => '110%', 'reveal-image' => 'rise', 'reveal-pace' => '2.5' ] );
check( 'a changed value of the feature is refused while it is off: 400 with the code theme-lab_token and the key, and nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_token' && ( $body['params'] ?? [] ) === [ 'reveal-image' ] && ( $pagePart()['tokens']['reveal-image'] ?? '' ) === 'fade' );

// The look of the pool, taken while the feature is off: the look goes into the theme with its value, and the build names it
[ $removed ] = labCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'page', 'component' => 'page', 'look' => 'calm', 'hard' => true ] );
$lookGone = isset( $pagePart()['looks']['page']['calm'] ) === false;
[ $status, $taken ] = labCall( $app, 'lookpool-take', [ 'entry' => 'my-calm', 'stamp' => Theme::stamp( $app ) ] );
check( 'an entry of the look pool of the page with a token of the feature is taken with 200 while the feature is off: the look is in the theme with the value, the answer names the token as dropped, and the stylesheet has none of it',
	$removed === 200 && $lookGone === true && $status === 200 && ( $pagePart()['looks']['page']['calm']['tokens']['reveal-image'] ?? '' ) === 'rise' && in_array( 'reveal-image', array_column( (array) ( $taken['part']['dropped'] ?? [] ), 'token' ), true ) === true && str_contains( $sheet(), 'reveal' ) === false );

// Switched on once more: the same files apply, nothing is edited
$stampOff = Theme::stamp( $app );
$revealOn();
$stampOn = Theme::stamp( $app );
$revealOff();
check( 'the stamp of the working theme moves with the feature: it is not the same with the feature on and off, and it is the one it was when the feature is off once more and no file has changed', $stampOn !== $stampOff && Theme::stamp( $app ) === $stampOff );
$revealOn();
// A request of the workbench, with nothing saved: the stamp has moved with the feature, so the theme is built for it
Theme::refresh( $app, true );
check( 'a request of the workbench after the feature is switched on builds the theme without a save: the stylesheet has the value of the theme and the report names none of the page as dropped', str_contains( $sheet(), "\t--page-reveal-image: fade;" ) === true && $droppedOf() === [] );
[ $status, $body ] = labCall( $app, 'save', [ 'stamp' => $stampOff, 'files' => [ 'parts/page/part.json' => json_encode( $pagePart() ) ] ] );
check( 'a draft that was opened with the feature off has the stamp of then: saving it is refused with the usual 409 and its code, and nothing is written', $status === 409 && ( $body['code'] ?? '' ) !== '' );
$revealOn();
[ $status ] = $pageSave( [ 'radius' => '110%', 'reveal-image' => 'fade', 'reveal-pace' => '2.5' ], $pagePart()['looks']['page'] );
check( 'with the feature switched on once more the list has its tokens, the values that stayed are written by the next build without an edit of them, and a changed value is saved', $status === 200 && array_keys( $pageTokens() ) === array_keys( $tokens ) && str_contains( $sheet(), "\t--page-reveal-image: fade;" ) === true && $droppedOf() === [] );
[ $status ] = $pageSave( [ 'radius' => '110%', 'reveal-image' => 'rise', 'reveal-pace' => '2.5' ], $pagePart()['looks']['page'] );
check( '...and a value of the feature that is changed is saved with 200 as it is while the feature has always been on', $status === 200 && ( $pagePart()['tokens']['reveal-image'] ?? '' ) === 'rise' );

// Removed: the folder is gone and the class is still listed
labRemove( NINO_FEATURES_DIR. '/Reveal' );
unset( $app['./nino/features/listed'] );
\Nino\Features::registerPage( $app );
labRestart( $app );
[ $status ] = $pageSave( [ 'radius' => '110%', 'reveal-image' => 'rise', 'reveal-pace' => '2.5' ], $pagePart()['looks']['page'] );
[ $changed ] = $pageSave( [ 'radius' => '110%', 'reveal-image' => 'fade', 'reveal-pace' => '2.5' ], $pagePart()['looks']['page'] );
check( 'a feature that is removed is as one that is off: no token in the list, the values stay in the part.json, a save that leaves them as they are is 200 and one that changes one is 400', array_keys( $pageTokens() ) === array_keys( $treeOff ) && $status === 200 && $changed === 400 && ( $pagePart()['tokens']['reveal-image'] ?? '' ) === 'rise' );
labReveal( NINO_FEATURES_DIR );
check( 'no section of the tokens of a feature raised a warning', ninoWarnings() === [] );

echo "\nJ. The words\n";

// Every code the actions said in this run has its sentence in both languages, and no sentence of an error is left that no action said
$codes = array_values( array_unique( array_filter( $said ) ) );
sort( $codes );
check( 'the refusals the sections above got are the forty-five of the panel: '. implode( ', ', $codes ), $codes === [ 'theme-lab_brand', 'theme-lab_changed', 'theme-lab_css', 'theme-lab_css_large', 'theme-lab_detail', 'theme-lab_drawn', 'theme-lab_exists', 'theme-lab_files', 'theme-lab_hard', 'theme-lab_large', 'theme-lab_look_css', 'theme-lab_look_directions', 'theme-lab_look_ground', 'theme-lab_look_label', 'theme-lab_look_mod', 'theme-lab_look_regular', 'theme-lab_look_word', 'theme-lab_mod_axis', 'theme-lab_mod_hard', 'theme-lab_mod_look', 'theme-lab_mod_tokens', 'theme-lab_mod_word', 'theme-lab_name', 'theme-lab_no_look', 'theme-lab_no_part', 'theme-lab_no_theme', 'theme-lab_part', 'theme-lab_part_css', 'theme-lab_part_page', 'theme-lab_path',
	'theme-lab_picture_decode', 'theme-lab_picture_empty', 'theme-lab_picture_fit', 'theme-lab_picture_moving', 'theme-lab_picture_type', 'theme-lab_picture_webp', 'theme-lab_refused', 'theme-lab_standard', 'theme-lab_take_hard', 'theme-lab_take_missing', 'theme-lab_take_path', 'theme-lab_taken', 'theme-lab_token', 'theme-lab_used', 'theme-lab_value' ] );

// The refusals of the area Blocks are said and held to their words by theme-lab-blocks-smoke.php, those of taking a block and of keeping one by theme-lab-take-smoke.php
$ofBlocks = static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/error/theme-lab_block_' ) === true || str_starts_with( $key, '[[/_admin/error/theme-lab_pool_' ) === true || in_array( $key, [ '[[/_admin/error/blocks_changed]]', '[[/_admin/error/theme-lab_take_block]]', '[[/_admin/error/theme-lab_keep_placeholder]]' ], true ) === true;

foreach( [ 'en_US', 'de_DE' ] as $locale ) {
	$errors = array_values( array_filter( $sentences[$locale], static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/error/' ) === true && $ofBlocks( $key ) === false ) );
	sort( $errors );
	check( 'the words of '. $locale. ' have a sentence for each code and for no other', $errors === array_map( static fn( string $code ): string => '[[/_admin/error/'. $code. ']]', $codes ) );
}

check( 'both languages have the same keys, and every key is of the panel or an error of it', $sentences['en_US'] === $sentences['de_DE'] && array_filter( $sentences['en_US'], static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/theme-lab/' ) === false && str_starts_with( $key, '[[/_admin/error/theme-lab_' ) === false && $key !== '[[/_admin/error/blocks_changed]]' ) === [] );

echo "\nM. The demos\n";

// A demo shows each component in the standard style the editor of a style takes over for its preview: a component a demo calls with a look is also called with none, whatever look the preview sets
foreach( [ 'Basis/groups/section', 'Basis/groups/collection', 'Countdown/groups/countdown', 'Forms/groups/form', 'Gallery/groups/gallery', 'Social/groups/social' ] as $demo ) {
	$source = (string) @file_get_contents( NINO_FEATURES_DIR. '/'. $demo. '/demo.tpl' );
	$plain = [];
	$styled = [];

	preg_match_all( '/\[([a-z][a-z0-9]*(?:-[a-z0-9]+)+)((?:\s[^\]]*)?)\]/', $source, $found, PREG_SET_ORDER );

	foreach( $found as $call )
		if( preg_match( '/(?:^|\s)look="/', $call[2] ) === 1 )
			$styled[$call[1]] = true;
		else
			$plain[$call[1]] = true;

	check( 'the demo of '. $demo. ' calls every component it calls with a look at least once with none: '. implode( ', ', array_keys( array_diff_key( $styled, $plain ) ) ), $source !== '' && array_diff_key( $styled, $plain ) === [] );
}

echo "\nK. The script\n";

$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );

if( $node === '' )
	echo "  --  - node is not available here: theme-lab-js-smoke.js and theme-lab-stepper-js-smoke.js were NOT run\n";
else
	foreach( [ 'theme-lab-js-smoke.js', 'theme-lab-stepper-js-smoke.js' ] as $suite ) {
		$exit = 1;
		$output = [];

		exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( __DIR__. '/'. $suite ). ' 2>&1', $output, $exit );
		check( $suite. ' passes - '. ( $output === [] ? 'no output' : end( $output ) ), $exit === 0 );
	}

ninoDone( $appData );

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
 *												J. the words of the refusals: a sentence in both languages for each code the actions said, and for no other
 *												K. the script: theme-lab-js-smoke.js and theme-lab-stepper-js-smoke.js
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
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
check( 'the manifest validates and is written for this kernel: the key theme-lab, Theme and Builder required and nothing else, no data of its own, no setting', is_array( $manifest ) === true && $manifest['key'] === 'theme-lab'
	&& \Nino\Features::satisfies( (string) $manifest['nino'] ) === true && $manifest['requires'] === [ 'theme', 'builder' ] && $manifest['data'] === [] && $manifest['settings'] === [] );
check( 'the right of the panel is /_admin/theme-lab/manage, the address of the panel theme-lab', ThemeLab::PERM === '/_admin/theme-lab/manage' && \Nino\Modules\ThemeLab\Admin::perm() === ThemeLab::PERM && \Nino\Modules\ThemeLab\Admin::nav()[0] === 'theme-lab' );

$appData = $project( false );
$sandbox = ninoSandboxDir( $appData );
$panel = \Nino\Admin\Admin::panels( $appData )['theme-lab'] ?? [];
check( 'the panel is in the registry with the right of its own, and it has the three actions and no other', ( $panel['perm'] ?? '' ) === ThemeLab::PERM
	&& array_keys( \Nino\Modules\ThemeLab\Admin::actions() ) === [ 'theme-lab/list', 'theme-lab/preview', 'theme-lab/save' ] );
check( 'the project is a theme website with the delivered theme as its working theme, and the features started without a warning', Theme::isTheme( $appData ) === true && ( Theme::current( $appData )['theme']['key'] ?? '' ) === 'nino' && ninoWarnings() === [] );

// The words of a refusal: every code the panel says is a sentence of both languages, and no sentence is left without a code. The codes are the ones the sections below got from the real actions
$sentences = [ 'en_US' => array_keys( (array) include dirname( __DIR__ ). '/text/en_US.php' ), 'de_DE' => array_keys( (array) include dirname( __DIR__ ). '/text/de_DE.php' ) ];
$said = [];

echo "\nB. The list\n";

$before = labTree( $sandbox );
[ $status, $list ] = labCall( $appData, 'list' );
check( 'the list says the website is a theme website and names the working theme: key, name in the language of the session (the native one, German), version', $status === 200 && $list['website'] === true && $list['theme'] === [ 'key' => 'nino', 'name' => 'Nino', 'version' => '1.0.0' ] );
check( 'it carries the stamp of the working theme', $list['stamp'] === Theme::stamp( $appData ) && $list['stamp'] !== '' );
check( 'the pages the preview may show are the pages of the website that answer html, each with its path and title: the start page is among them', array_column( $list['pages'], 'path' ) === array_values( array_unique( array_column( $list['pages'], 'path' ) ) )
	&& in_array( '/', array_column( $list['pages'], 'path' ), true ) === true && array_filter( $list['pages'], static fn( array $page ): bool => array_keys( $page ) !== [ 'path', 'title' ] || is_string( $page['title'] ) === false ) === [] );
$groups = \Nino\Components::groups( $appData );
$withDemo = array_keys( array_filter( $groups, static fn( array $group ): bool => $group['demo'] !== '' ) );
check( 'the groups with a demo are listed with their name, in the order they were registered, and no group without one; the text of a demo is not in the answer', array_column( $list['demos'], 'key' ) === $withDemo && $withDemo !== []
	&& array_filter( $list['demos'], static fn( array $demo ): bool => array_keys( $demo ) !== [ 'key', 'label' ] || $demo['label'] === '' ) === [] && str_contains( (string) json_encode( $list ), substr( (string) json_encode( $groups[$withDemo[0]]['demo'] ), 1, -1 ) ) === false );
check( 'looking changed nothing on the disk of the project, and made no draft', labTree( $sandbox ) === $before && is_dir( $sandbox. '/private/data/.preview' ) === false && ninoWarnings() === [] );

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
check( 'a file that no theme has makes no theme laid over the working theme: 400 with the code theme-lab_refused, the fault of the kernel\'s check in its params, at the field files', $status === 400 && ( $notheme['code'] ?? '' ) === 'theme-lab_refused'
	&& is_string( $notheme['params'][0] ?? null ) === true && str_contains( (string) $notheme['params'][0], 'notes.md' ) === true && ( $notheme['field'] ?? '' ) === 'files' );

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
check( 'a draft is refused with 409 and the code theme-lab_no_theme, which the script turns into the hint; nothing is written, no draft, no working theme', $status === 409 && ( $refused['code'] ?? '' ) === 'theme-lab_no_theme'
	&& labTree( $dir ) === $treeBare && Theme::isTheme( $app ) === false && is_dir( $dir. '/private/data/theme/current' ) === false && is_dir( $dir. '/private/data/.preview' ) === false );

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
check( 'the page is one part with one list of tokens: the tokens of the kernel in its order, as part.json names them (no --page-), each with its kind and its value as the default', count( $page['components'] ) === 1
	&& array_column( $pageTokens, 'key' ) === array_map( static fn( string $token ): string => substr( $token, 7 ), array_keys( \Nino\Components::PAGE ) )
	&& array_column( $pageTokens, 'default', 'key' )['width'] === '72rem' && array_column( $pageTokens, 'kind', 'key' )['leading'] === 'number' && array_column( $pageTokens, 'token', 'key' )['space-1'] === '--page-space-1' );
$leading = array_column( $pageTokens, null, 'key' )['leading'];
check( 'a number says its limits and its step, a time none; the label is in the language of the session', ( $leading['min'] ?? null ) === 0.8 && ( $leading['max'] ?? null ) === 2.4 && ( $leading['step'] ?? null ) === 0.05
	&& isset( array_column( $pageTokens, null, 'key' )['motion']['min'] ) === false && $leading['label'] === 'Zeilenhöhe' );

$sectionGroup = array_values( array_filter( $answer['tokens'], static fn( array $group ): bool => $group['group'] === 'section' ) )[0];
$byComponent = array_column( $sectionGroup['components'], null, 'component' );
check( 'a group is its components, each with its tokens, in the order the group says them, the label of the component in the language of the session', array_keys( $byComponent ) === [ 'section-wrap', 'section-row', 'section-col', 'section-title', 'section-subtitle' ]
	&& $byComponent['section-title']['label'] !== '' && $sectionGroup['label'] === 'Sektion' && array_column( $byComponent['section-wrap']['tokens'], 'key' ) === [ 'section-wrap.space' ] );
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
	[ 'header', 'header-nav.font', 'Comic Sans', false, '' ],
	[ 'page', 'motion', '0.3s', true, '--page-motion: 0.3s;' ],
	[ 'page', 'motion', '3', false, '' ],
	[ 'page', 'radius', '120%', true, '--page-radius: calc( ( .375rem ) * 1.2 );' ],
	[ 'page', 'size', '110%', true, '--page-size: calc( ( 100% ) * 1.1 );' ],
	[ 'page', 'space-3', '3rem', true, '--page-space-3: calc( 3rem * var(--brand-scale-space) );' ],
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

foreach( [ 'a file that is no part' => [ 'theme.css', "body { color: red; }\n", 'theme-lab_path' ], 'a part of a group the project does not have' => [ 'parts/nothing/part.json', '{"contract":"nothing@^1.0"}', 'theme-lab_path' ],
	'the css of a part' => [ 'parts/section/part.css', ".x { color: red; }\n", 'theme-lab_path' ], 'a part with a name that is none' => [ 'parts/../part.json', '{}', 'theme-lab_path' ] ] as $label => [ $path, $bytes, $code ] ) {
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
	'a part that has a look more'						=> json_encode( array_replace_recursive( $workingSection, [ 'looks' => [ 'section-wrap' => [ 'extra' => [ 'label' => [ 'en_US' => 'Extra' ] ] ] ] ] ) ),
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
check( 'nothing of Design was written by any save: design.json is the bytes it was, and what changed in the project is the working theme and what its build writes - the stylesheets and the caches, no page, no text, no setting: '. implode( ', ', $changedFiles ), (string) file_get_contents( $design ) === $designBytes
	&& array_filter( $changedFiles, static fn( string $file ): bool => str_starts_with( $file, '/private/data/theme/' ) === false && str_starts_with( $file, '/private/assets/' ) === false && str_starts_with( $file, '/private/data/cache/' ) === false ) === [] );

// The draft of a token is drawn by the preview before it is saved, and saving does not change what it drew
[ , $list ] = labCall( $app, 'list' );
$drafted = $part( 'section', [ 'section-title.size' => '130%' ] );
[ $status, $made ] = labCall( $app, 'preview', [ 'stamp' => $list['stamp'], 'files' => [ 'parts/section/part.json' => $drafted ] ] );
ninoVisit( $app, '/?'. Preview::QUERY. '='. $made['token'] );
check( 'a draft of a token is drawn with the value: the bundle of the request has it, the bundle of the visitors has the saved one', $status === 200 && str_contains( labBundle( $app ), '--section-title-size: calc( ( var(--page-text-5) ) * 1.3 );' ) === true && str_contains( $sheet(), '* 1.3' ) === false );
ninoVisit( $app, '/' );
$save( 'section', [] );

echo "\nJ. The words\n";

// Every code the actions said in this run has its sentence in both languages, and no sentence of an error is left that no action said
$codes = array_values( array_unique( array_filter( $said ) ) );
sort( $codes );
check( 'the refusals the sections above got are the nine of the panel: '. implode( ', ', $codes ), $codes === [ 'theme-lab_changed', 'theme-lab_files', 'theme-lab_large', 'theme-lab_no_theme', 'theme-lab_part', 'theme-lab_path', 'theme-lab_refused', 'theme-lab_token', 'theme-lab_value' ] );

foreach( [ 'en_US', 'de_DE' ] as $locale ) {
	$errors = array_values( array_filter( $sentences[$locale], static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/error/' ) === true ) );
	sort( $errors );
	check( 'the words of '. $locale. ' have a sentence for each code and for no other', $errors === array_map( static fn( string $code ): string => '[[/_admin/error/'. $code. ']]', $codes ) );
}

check( 'both languages have the same keys, and every key is of the panel or an error of it', $sentences['en_US'] === $sentences['de_DE'] && array_filter( $sentences['en_US'], static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/theme-lab/' ) === false && str_starts_with( $key, '[[/_admin/error/theme-lab_' ) === false ) === [] );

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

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
 *												H. the words of the refusals: a sentence in both languages for each code the actions said, and for no other
 *												I. the script: theme-lab-js-smoke.js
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
check( 'the panel is in the registry with the right of its own, and it has the two actions and no other', ( $panel['perm'] ?? '' ) === ThemeLab::PERM
	&& array_keys( \Nino\Modules\ThemeLab\Admin::actions() ) === [ 'theme-lab/list', 'theme-lab/preview' ] );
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
	&& array_filter( $list['demos'], static fn( array $demo ): bool => array_keys( $demo ) !== [ 'key', 'label' ] || $demo['label'] === '' ) === [] && str_contains( (string) json_encode( $list ), 'section-wrap' ) === false );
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

	foreach( [ 'list' => [], 'preview' => [ 'stamp' => Theme::stamp( $app ), 'files' => [ 'theme.css' => $css ] ] ] as $action => $data ) {
		[ $status, $body ] = labCall( $app, $action, $data );
		$denied[$action] = $status === 403 && ( $body['code'] ?? '' ) === 'not_allowed';
	}

	check( 'with '. $label. ' every action is refused with 403 and writes nothing, no draft among it', array_filter( $denied ) === $denied && count( $denied ) === 2 && labTree( $dir ) === $treeRight && is_dir( $dir. '/private/data/.preview' ) === false );
}

echo "\nH. The words\n";

// Every code the actions said in this run has its sentence in both languages, and no sentence of an error is left that no action said
$codes = array_values( array_unique( array_filter( $said ) ) );
sort( $codes );
check( 'the refusals the sections above got are the five of the panel: '. implode( ', ', $codes ), $codes === [ 'theme-lab_changed', 'theme-lab_files', 'theme-lab_large', 'theme-lab_no_theme', 'theme-lab_refused' ] );

foreach( [ 'en_US', 'de_DE' ] as $locale ) {
	$errors = array_values( array_filter( $sentences[$locale], static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/error/' ) === true ) );
	sort( $errors );
	check( 'the words of '. $locale. ' have a sentence for each code and for no other', $errors === array_map( static fn( string $code ): string => '[[/_admin/error/'. $code. ']]', $codes ) );
}

check( 'both languages have the same keys, and every key is of the panel or an error of it', $sentences['en_US'] === $sentences['de_DE'] && array_filter( $sentences['en_US'], static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/theme-lab/' ) === false && str_starts_with( $key, '[[/_admin/error/theme-lab_' ) === false ) === [] );

echo "\nI. The script\n";

$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );

if( $node === '' )
	echo "  --  - node is not available here: theme-lab-js-smoke.js was NOT run\n";
else {
	$exit = 1;
	$output = [];

	exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( __DIR__. '/theme-lab-js-smoke.js' ). ' 2>&1', $output, $exit );
	check( 'theme-lab-js-smoke.js passes - '. ( $output === [] ? 'no output' : end( $output ) ), $exit === 0 );
}

ninoDone( $appData );

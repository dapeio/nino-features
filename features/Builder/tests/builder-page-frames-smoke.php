<?php
declare(strict_types=1);

/**
 *	Nino features
 *	builder-page-frames-smoke.php	Contract test for the frames a page chooses - "Frames of this page": the header and the footer of a page are the standard frame of each, a form of the theme, or none:
 *
 *												A. what the page offers: the choice it has, the standard frame and none where no theme answers, whether the scaffold of the site carries the place for the choice, and a picture of each frame
 *												B. the round trip: header "landing" and no footer, saved - the text of the page has the two calls and nothing else of it is changed, the page that is drawn has that header and no footer -,
 *												   and the last state brings the text back to the byte; a page that calls the scaffold itself is written with the calls of the frames at the first change
 *												C. who and what: the call is the server's - a word of a frame of the site, the standard one or none, and no other template, no path, no capital, no attribute - and the step of the content
 *												   changes none of it; no token, no right, no frame
 *												D. a new page calls its frame where the scaffold carries the place, and the scaffold of an older site is turned by the one call that is in it
 *												E. the head first and the foot last, the choice of a page with one call of the scaffold and one of a frame, the side that cannot be chosen, the frame that is missing, the call that is a call, the scaffold that is kept
 *												F. the look of the page: what a page offers of the looks the theme brings - none without one, the hidden ones left out and the hidden one it has kept -, [page look="..."] written as a line of its own behind
 *												   the head, changed in its place and taken out for the standard look, only a word the theme has, the right of the design, a call of another form kept to the byte, and the class the page that is drawn carries
 *												G. the forms of the theme: "Standard (Block · Form)", the forms that are not hidden, none; the hidden form a page has chosen stays, a word nobody has is missing, a word that is written is the word,
 *												   the old addresses of the frames are none, the words the pages choose are counted, and the place of a form in the Lab is told by the hook of the Lab and by none else
 *
 *	Usage: php features/Builder/tests/builder-page-frames-smoke.php
 *				 NINO_ROOT=../nino php features/Builder/tests/builder-page-frames-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Builder\Store;

function pfCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => \Nino\Locales::getNativeLocale( $appData ) ];

	return ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );
}

function pfSnapshot( array &$appData ): array {

	$dir = ninoSandboxDir( $appData );
	$list = [];

	foreach( [ 'private/templates', 'private/text' ] as $sub ) {

		if( is_dir( $dir. '/'. $sub ) === false )
			continue;

		foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir. '/'. $sub, FilesystemIterator::SKIP_DOTS ) ) as $file )
			if( $file->isFile() === true )
				$list[substr( (string) $file, strlen( $dir ) )] = hash_file( 'sha256', (string) $file );
	}

	return $list;
}

$site = ninoSandbox( 'page-frames' );
$sandbox = ninoSandboxDir( $site );
$site['./nino/filesystem/path'] = $root;
$site['/nino/html/assets'] = [];
$site['/nino/html/navs'] = [ 'main' ];
$site['/nino/modules'] = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Navigation', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Builder' ];
\Nino\Html::init( $site );
\Nino\Features::registerComponents( $site );
\Nino\Modules::callModules( $site, 'init' );

$put = static function( array &$site, string $name, string $source ): void { \Nino\Filesystem::putFileContent( $site, '/templates/'. $name. '.tpl', $source ); };
$file = static fn( string $name ): string => (string) @file_get_contents( ninoSandboxDir( $site ). '/private/templates/'. $name. '.tpl' );

$put( $site, 'html-header', "<!doctype html>\n<html><body>\n[[header]]\n<main>\n" );
$put( $site, 'html-footer', "</main>\n[[footer]]\n</body></html>\n" );
$put( $site, 'frame-header', "[header-wrap id=\"std-head\"]\n[header-logo]\n[/header-wrap]\n" );
$put( $site, 'frame-header-landing', "[header-wrap id=\"landing-head\"]\n[header-logo]\n[/header-wrap]\n" );
$put( $site, 'frame-footer', "[footer-wrap id=\"std-foot\"]\n[/footer-wrap]\n" );
$put( $site, 'frame-footer-klein', "[footer-wrap id=\"small-foot\"]\n[/footer-wrap]\n" );
$home = "[frame /templates/frame-header]\n[section-wrap id=\"x\"]\n\t[section-row]\n\t[/section-row]\n[/section-wrap]\n[frame /templates/frame-footer]\n";
$put( $site, 'page-home', $home );
$put( $site, 'page-old', "[template /templates/html-header]\n[section-wrap id=\"y\"]\n\t[section-row]\n\t[/section-row]\n[/section-wrap]\n[template /templates/html-footer]\n" );
foreach( [ 'de_DE', 'en_US' ] as $language )
	\Nino\Filesystem::putFileContent( $site, '/text/'. $language. '.php', [ '[[/_nino/webpage/name]]' => 'Site' ] );
\Nino\Filesystem::putFileContent( $site, '/config.php', [ '/nino/html/navs' => [ 'main' ] ] );
$site['/nino/http/routes'] = [ 'GET://home' => [ 'uri' => '/home', 'body' => '[template /templates/page-home]' ], 'GET://old' => [ 'uri' => '/old-page', 'body' => '[template /templates/page-old]' ] ];

ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nA. What the page offers\n";

$before = pfSnapshot( $site );
[ $status, $offer ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
[ $oldStatus, $oldOffer ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-old' ] );

check( 'a page offers, for the header and for the footer, the choice it has and, where no theme answers for the forms, only the standard one and none - and says that the scaffold carries the place; a page that calls the scaffold itself has the standard one',
	$status === 200 && ( $offer['sides']['header']['current'] ?? '' ) === 'default' && ( $offer['sides']['header']['options'] ?? [] ) === [ 'default', 'none' ] && ( $offer['sides']['footer']['options'] ?? [] ) === [ 'default', 'none' ]
	&& ( $offer['sides']['footer']['framed'] ?? false ) === true && $oldStatus === 200 && ( $oldOffer['sides']['header']['current'] ?? '' ) === 'default' && pfSnapshot( $site ) === $before );

[ $tileStatus, $tile ] = pfCall( $site, 'builder/pageframetile', [ 'template' => 'page-home', 'side' => 'header', 'word' => 'landing' ] );
[ $tileDefault ] = pfCall( $site, 'builder/pageframetile', [ 'template' => 'page-home', 'side' => 'footer', 'word' => 'default' ] );
$badTiles = array_map( static fn( array $ask ): int => pfCall( $GLOBALS['site'], 'builder/pageframetile', [ 'template' => 'page-home' ] + $ask )[0], [
	[ 'side' => 'header', 'word' => 'none' ], [ 'side' => 'header', 'word' => 'klein' ], [ 'side' => 'footer', 'word' => 'landing' ], [ 'side' => 'header', 'word' => '../x' ], [ 'side' => 'header', 'word' => 'X' ],
	[ 'side' => 'body', 'word' => 'default' ], [ 'side' => '', 'word' => '' ], [ 'side' => 'header', 'word' => str_repeat( 'a', 41 ) ] ] );

check( 'the picture of a frame of the page is its tile - a token, a query and the address - for the standard frame and for a named one, and for no word that is none, that is the frame of another side, a path or a capital',
	$tileStatus === 200 && is_string( $tile['token'] ?? null ) && $tile['token'] !== '' && isset( $tile['query'], $tile['ttl'], $tile['address'] ) && $tileDefault === 200 && array_filter( $badTiles, static fn( int $code ): bool => in_array( $code, [ 400, 404 ], true ) === false ) === [] && pfSnapshot( $site ) === $before );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nB. The round trip\n";

[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$call = static function( string $side, string $word ): array { return [ 'n' => 'frame', 's' => '/templates/frame-'. $side. ( $word === 'default' ? '' : '-'. $word ), 'a' => [], 'c' => null ]; };
$choose = static function( array $tree, string $header, string $footer ) use ( $call ): array {

	foreach( $tree as $at => $node )
		if( ( $node['n'] ?? '' ) === 'frame' )
			$tree[$at] = $call( str_contains( (string) $node['s'], 'footer' ) ? 'footer' : 'header', str_contains( (string) $node['s'], 'footer' ) ? $footer : $header );

	return $tree;
};
$was = $file( 'page-home' );
[ $saved ] = pfCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $choose( $open['tree'], 'landing', 'none' ), 'texts' => $open['texts'], 'base' => $open['stamp'] ] );
$now = $file( 'page-home' );
$changed = array_values( array_diff( explode( "\n", $now ), explode( "\n", $was ) ) );
$drawn = \Nino\Html::renderSource( $site, $now );

check( 'the choice is saved with the page: the text has the call of the header with the word and the call of the footer for none, and every other line of it is as it was',
	$saved === 200 && $changed === [ '[frame /templates/frame-header-landing]', '[frame /templates/frame-footer-none]' ] && str_replace( [ '[frame /templates/frame-header-landing]', '[frame /templates/frame-footer-none]' ], [ '[frame /templates/frame-header]', '[frame /templates/frame-footer]' ], $now ) === $was );

check( 'the page that is drawn has the header that was chosen - not the standard one - and no footer, the scaffold stays',
	str_contains( $drawn, 'landing-head' ) === true && str_contains( $drawn, 'std-head' ) === false && str_contains( $drawn, 'std-foot' ) === false && str_contains( $drawn, 'small-foot' ) === false && str_contains( $drawn, '</body>' ) === true );

[ , $chosen ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );

check( 'what the page has chosen is what it offers as its choice - the word of the header, none for the footer',
	( $chosen['sides']['header']['current'] ?? '' ) === 'landing' && ( $chosen['sides']['footer']['current'] ?? '' ) === 'none' );

[ , $again ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
[ $back ] = pfCall( $site, 'builder/restore', [ 'template' => 'page-home', 'base' => $again['stamp'] ] );

check( 'the last state brings the text of the page back to the byte', $back === 200 && $file( 'page-home' ) === $was );

[ , $oldOpen ] = pfCall( $site, 'builder/open', [ 'template' => 'page-old' ] );
$oldWas = $file( 'page-old' );
$swap = static function( array $tree, string $header ) use ( $call ): array {

	foreach( $tree as $at => $node )
		if( ( $node['n'] ?? '' ) === 'template' && ( $node['s'] ?? '' ) === '/templates/html-header' )
			$tree[$at] = $call( 'header', $header );

	return $tree;
};
[ $oldSaved ] = pfCall( $site, 'builder/save', [ 'template' => 'page-old', 'tree' => $swap( $oldOpen['tree'], 'landing' ), 'texts' => $oldOpen['texts'], 'base' => $oldOpen['stamp'] ] );
$oldNow = $file( 'page-old' );

check( 'a page that calls the scaffold itself is read as the standard frame and is written with the call of the frame at the first change - that call and nothing else of the page',
	$oldSaved === 200 && str_replace( '[frame /templates/frame-header-landing]', '[template /templates/html-header]', $oldNow ) === $oldWas );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nC. Who and what\n";

[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$base = $open['stamp'];
$hand = static function( array $header ) use ( $open ): array {

	$tree = $open['tree'];

	foreach( $tree as $at => $node )
		if( ( $node['n'] ?? '' ) === 'frame' && str_contains( (string) $node['s'], 'header' ) )
			$tree[$at] = $header;

	return $tree;
};
$snapshot = pfSnapshot( $site );
$ask = static fn( array $header ): int => pfCall( $GLOBALS['site'], 'builder/save', [ 'template' => 'page-home', 'tree' => $hand( $header ), 'texts' => $GLOBALS['open']['texts'], 'base' => $GLOBALS['base'] ] )[0];
$refused = [
	'another template'				=> $ask( [ 'n' => 'frame', 's' => '/templates/page-home', 'a' => [], 'c' => null ] ),
	'a path'									=> $ask( [ 'n' => 'frame', 's' => '/templates/frame-header-../x', 'a' => [], 'c' => null ] ),
	'another folder'					=> $ask( [ 'n' => 'frame', 's' => '/other/frame-header', 'a' => [], 'c' => null ] ),
	'a capital'								=> $ask( [ 'n' => 'frame', 's' => '/templates/frame-header-Landing', 'a' => [], 'c' => null ] ),
	'a word nobody has'				=> $ask( [ 'n' => 'frame', 's' => '/templates/frame-header-nobody', 'a' => [], 'c' => null ] ),
	'a word of the footer'		=> $ask( [ 'n' => 'frame', 's' => '/templates/frame-header-klein', 'a' => [], 'c' => null ] ),
	'a word that is too long'	=> $ask( [ 'n' => 'frame', 's' => '/templates/frame-header-'. str_repeat( 'a', 41 ), 'a' => [], 'c' => null ] ),
	'default as a word'				=> $ask( [ 'n' => 'frame', 's' => '/templates/frame-header-default', 'a' => [], 'c' => null ] ),
	'an attribute'						=> $ask( [ 'n' => 'frame', 's' => '/templates/frame-header', 'a' => [ 'x' => 'y' ], 'c' => null ] ),
	'a call with content'			=> $ask( [ 'n' => 'frame', 's' => '/templates/frame-header', 'a' => [], 'c' => [ [ 't' => 'x' ] ] ] ),
	'the scaffold as the call'=> $ask( [ 'n' => 'template', 's' => '/templates/page-home', 'a' => [], 'c' => null ] ),
];

check( 'the call is the server\'s to hold to the form: another template, a path, another folder, a capital, a word nobody has or of the other side, a word too long, default, an attribute and a content are refused - 403 - and nothing is written',
	array_filter( $refused, static fn( int $code ): bool => $code !== 403 ) === [] && pfSnapshot( $site ) === $snapshot );

$accepted = [ $ask( $call( 'header', 'none' ) ) ];
[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$base = $open['stamp'];
$accepted[] = $ask( $call( 'header', 'landing' ) );
[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$base = $open['stamp'];
[ $restoredBack ] = pfCall( $site, 'builder/restore', [ 'template' => 'page-home', 'base' => $base ] );

check( 'none, the standard frame and a word of the site are taken', $accepted === [ 200, 200 ] && $restoredBack === 200 && $file( 'page-home' ) !== $was );

ninoUser( $site, 'writer@example.com', [ '/_admin/builder/manage', '/_admin/builder/content/edit' ] );
[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$base = $open['stamp'];
$snapshot = pfSnapshot( $site );
$beforeContent = $file( 'page-home' );
$content = [
	pfCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $hand( $call( 'header', 'landing' ) ), 'texts' => $open['texts'], 'base' => $base ] )[0],
	pfCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $hand( $call( 'header', 'default' ) ), 'texts' => $open['texts'], 'base' => $base ] )[0],
	pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] )[0],
	pfCall( $site, 'builder/pageframetile', [ 'template' => 'page-home', 'side' => 'header', 'word' => 'default' ] )[0],
	pfCall( $site, 'builder/scaffold', [ 'side' => 'header' ] )[0],
];
[ $sameSave ] = pfCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $open['tree'], 'texts' => $open['texts'], 'base' => $base ] );

check( 'the step of the content changes no call of the frame - however the request is made - and has no choice, no picture and no scaffold to turn: 403 each, nothing is written; the page as it is saves',
	$content === [ 403, 403, 403, 403, 403 ] && $sameSave === 200 && $file( 'page-home' ) === $beforeContent );

ninoUser( $site, 'other@example.com', [ '/_admin/other/manage' ] );
$other = [ pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] )[0], pfCall( $site, 'builder/scaffold', [ 'side' => 'header' ] )[0] ];
ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
$snapshot = pfSnapshot( $site );
$untokened = [];

foreach( [ 'builder/pageframes' => [ 'template' => 'page-home' ], 'builder/pageframetile' => [ 'template' => 'page-home', 'side' => 'header', 'word' => 'default' ], 'builder/scaffold' => [ 'side' => 'header' ] ] as $action => $data ) {

	$_POST['data'] = json_encode( $data + [ 'locale' => \Nino\Locales::getNativeLocale( $site ) ] );
	$_POST['action'] = $action;
	$request = [ '/nino/http/response' => [ 'statusCode' => 403 ] ];
	\Nino\Admin\Admin::handlePost( $site, $request );
	$untokened[$action] = $request['/nino/http/response']['statusCode'];
}

[ $notAPage ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'frame-header' ] );
[ $noPage ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-nothing' ] );

check( 'an account with the right of another panel only, a request without the token of the session, a frame for a page and a page that is not there are refused - and nothing is written',
	$other === [ 403, 403 ] && array_unique( array_values( $untokened ) ) === [ 403 ] && in_array( $notAPage, [ 400, 403, 404 ], true ) === true && in_array( $noPage, [ 404, 400 ], true ) === true && pfSnapshot( $site ) === $snapshot );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nD. A new page and an older scaffold\n";

$page = [ 'names' => [ 'de_DE' => 'Neu', 'en_US' => 'New' ], 'addresses' => [ 'de_DE' => '/neu', 'en_US' => '/new' ], 'navs' => [ 'main' ], 'block' => 'hero-full' ];
[ $made ] = pfCall( $site, 'builder/create', $page );
$new = $file( 'page-neu' );

check( 'a new page calls its frame - the standard header and the standard footer - where the scaffold carries the place for it',
	$made === 200 && str_contains( $new, '[frame /templates/frame-header]' ) === true && str_contains( $new, '[frame /templates/frame-footer]' ) === true && str_contains( $new, '[template /templates/html-header]' ) === false );

$put( $site, 'html-header', "<!doctype html>\n<html><body>\n[template /templates/frame-header]\n<main>\n" );
$put( $site, 'html-footer', "</main>\n[template /templates/frame-footer]\n[template /templates/frame-footer]\n</body></html>\n" );
unset( $site['./nino/html/cache'] );
[ , $older ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
[ $made2 ] = pfCall( $site, 'builder/create', [ 'addresses' => [ 'de_DE' => '/alt', 'en_US' => '/old' ], 'names' => [ 'de_DE' => 'Alt', 'en_US' => 'Old' ] ] + $page );
$oldPage = $file( 'page-alt' );
$twice = pfCall( $site, 'builder/scaffold', [ 'side' => 'footer' ] );
$snapshot = pfSnapshot( $site );
[ $turned ] = pfCall( $site, 'builder/scaffold', [ 'side' => 'header' ] );
$header = $file( 'html-header' );
[ $again ] = pfCall( $site, 'builder/scaffold', [ 'side' => 'header' ] );
unset( $site['./nino/html/cache'] );
[ , $newer ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
[ $badSide ] = pfCall( $site, 'builder/scaffold', [ 'side' => 'body' ] );

check( 'the scaffold of an older site says that the choice has no place in it, and a new page calls the scaffold as before; the call of the scaffold that is in it exactly once is turned to [[header]] - that call and nothing else - and a scaffold that has the call twice, one that is turned and a side that is none are refused and left as they are',
	( $older['sides']['header']['framed'] ?? true ) === false && $made2 === 200 && str_contains( $oldPage, '[template /templates/html-header]' ) === true && $twice[0] === 409 && $turned === 200 && $header === "<!doctype html>\n<html><body>\n[[header]]\n<main>\n"
	&& $again === 409 && $badSide === 400 && ( $newer['sides']['header']['framed'] ?? false ) === true && ( $newer['sides']['footer']['framed'] ?? true ) === false );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nE. Head and foot, the choice of an older page, the scaffold turned with a way back, what the page cannot choose\n";

$body = "[section-wrap id=\"z\"]\n\t[section-row]\n\t[/section-row]\n[/section-wrap]\n";
$put( $site, 'page-bare', $body );
$site['/nino/http/routes']['GET://bare'] = [ 'uri' => '/bare', 'body' => '[template /templates/page-bare]' ];
$put( $site, 'page-mixed', "[template /templates/html-header]\n". $body. "[frame /templates/frame-footer-klein]\n" );
$put( $site, 'page-mixed2', "[frame /templates/frame-header-landing]\n". $body. "[template /templates/html-footer]\n" );
$put( $site, 'page-attr', "[template /templates/html-header class=\"x\"]\n". $body. "[frame /templates/frame-footer]\n" );
$put( $site, 'page-gone', "[frame /templates/frame-header-gone]\n". $body. "[frame /templates/frame-footer-gone]\n" );
[ , $bare ] = pfCall( $site, 'builder/open', [ 'template' => 'page-bare' ] );
$bareSave = static fn( array $tree ): int => pfCall( $GLOBALS['site'], 'builder/save', [ 'template' => 'page-bare', 'tree' => $tree, 'texts' => $GLOBALS['bare']['texts'], 'base' => $GLOBALS['bare']['stamp'] ] )[0];
$upside = $bareSave( array_merge( [ $call( 'footer', 'klein' ) ], $bare['tree'], [ $call( 'header', 'landing' ) ] ) );
$upsideText = $file( 'page-bare' );
[ , $home ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$homeText = $file( 'page-home' );
$plain = array_values( array_filter( $home['tree'], static fn( array $node ): bool => ( $node['n'] ?? '' ) !== 'frame' ) );
$swapped = pfCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => array_merge( [ $call( 'footer', 'default' ) ], $plain, [ $call( 'header', 'default' ) ] ), 'texts' => $home['texts'], 'base' => $home['stamp'] ] )[0];
$inPlace = $bareSave( array_merge( [ $call( 'header', 'landing' ) ], $bare['tree'], [ $call( 'footer', 'klein' ) ] ) );
$bareText = $file( 'page-bare' );

check( 'the head put in goes first and the foot put in goes last, each as its own side: a page that has none takes both in their place and is refused the foot at the top and the head at the bottom - 403 where the page had none, 400 where it had them - with nothing written',
	$inPlace === 200 && $swapped === 400 && $upside === 403 && $upsideText === $body && $file( 'page-home' ) === $homeText && str_starts_with( $bareText, '[frame /templates/frame-header-landing]' ) === true && str_ends_with( $bareText, '[frame /templates/frame-footer-klein]' ) === true );

[ , $mixed ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-mixed' ] );
[ , $mixed2 ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-mixed2' ] );

check( 'a page with the call of the scaffold on one side and the call of a frame on the other reports the choice of each side as it is - the standard one for the scaffold, the word for the frame',
	[ $mixed['sides']['header']['current'] ?? null, $mixed['sides']['footer']['current'] ?? null ] === [ 'default', 'klein' ] && [ $mixed2['sides']['header']['current'] ?? null, $mixed2['sides']['footer']['current'] ?? null ] === [ 'landing', 'default' ] );

[ , $attr ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-attr' ] );
[ , $gone ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-gone' ] );

check( 'a page that calls the scaffold with an attribute has that side locked - the choice is not offered for it - and the other side is not; a frame of the page that is not there is reported as missing and is not offered as a choice',
	( $attr['sides']['header']['locked'] ?? false ) === true && ( $attr['sides']['footer']['locked'] ?? true ) === false && ( $mixed['sides']['header']['locked'] ?? true ) === false
	&& ( $gone['sides']['header']['missing'] ?? false ) === true && ( $gone['sides']['footer']['missing'] ?? false ) === true && ( $gone['sides']['header']['current'] ?? '' ) === 'gone'
	&& in_array( 'gone', $gone['sides']['header']['options'] ?? [ 'gone' ], true ) === false && ( $mixed['sides']['footer']['missing'] ?? true ) === false && ( $offer['sides']['header']['missing'] ?? true ) === false );

$old = "<!doctype html>\n<html><body>\n[template /templates/frame-header]\n<main>\n";
$put( $site, 'html-header', "<!-- [template /templates/frame-header] -->\n<!doctype html>\n<html><body>\n<main>\n" );
unset( $site['./nino/html/cache'] );
$onlyComment = pfCall( $site, 'builder/scaffold', [ 'side' => 'header' ] )[0];
$put( $site, 'html-header', "<!doctype html>\n<html><body>\n[template /templates/frame-header x=\"1\"]\n<main>\n" );
unset( $site['./nino/html/cache'] );
$otherSpelling = pfCall( $site, 'builder/scaffold', [ 'side' => 'header' ] )[0];
$put( $site, 'html-header', "<!doctype html>\n<html><body>\n\\[template /templates/frame-header]\n<main>\n" );
unset( $site['./nino/html/cache'] );
$escaped = pfCall( $site, 'builder/scaffold', [ 'side' => 'header' ] )[0];
$source = "<!-- [template /templates/frame-header] -->\n<!doctype html>\n<html><body>\n<!-- [template /templates/frame-header] -->\n[template /templates/frame-header]\n<main>\n";
$put( $site, 'html-header', $source );
unset( $site['./nino/html/cache'] );
[ $turned, $answer ] = pfCall( $site, 'builder/scaffold', [ 'side' => 'header' ] );
$kept = ninoSandboxDir( $site ). '/private/data/builder/scaffold/html-header.tpl';

check( 'the scaffold is turned at the one call that is a call - a call in a comment or written as text is none and a call in another spelling is refused with 409 - and the text that was turned away from is kept in a file that the answer names',
	$onlyComment === 409 && $otherSpelling === 409 && $escaped === 409 && $turned === 200 && $file( 'html-header' ) === str_replace( "\n[template /templates/frame-header]\n<main>", "\n[[header]]\n<main>", $source )
	&& ( $answer['kept'] ?? '' ) === 'private/data/builder/scaffold/html-header.tpl' && is_file( $kept ) === true && file_get_contents( $kept ) === $source );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nF. The look of the page\n";

$put( $site, 'html-header', "<!doctype html>\n<html><body>\n[[header]]\n<main>\n" );
$put( $site, 'html-footer', "</main>\n[[footer]]\n</body></html>\n" );
unset( $site['./nino/html/cache'] );
$site['/nino/http/routes']['GET://home'] = [ 'uri' => '/home', 'body' => '[template /templates/page-home]' ];
$site['/nino/http/routes']['GET://old'] = [ 'uri' => '/old-page', 'body' => '[template /templates/page-old]' ];
$put( $site, 'page-headless', "[section-wrap id=\"h\"]\n\t[section-row]\n\t[/section-row]\n[/section-wrap]\n" );
$site['/nino/http/routes']['GET://headless'] = [ 'uri' => '/headless', 'body' => '[template /templates/page-headless]' ];
$put( $site, 'page-home', "[frame /templates/frame-header]\n[section-wrap id=\"x\"]\n\t[section-row]\n\t[/section-row]\n[/section-wrap]\n[frame /templates/frame-footer]\n" );

// What the theme says of the page: the callback of the kernel is asked for the name page, and whoever answers - here the test - brings the looks
$theme = [ 'looks' => [], 'standard' => 'regular', 'labels' => [], 'hidden' => [] ];
\Nino\Callbacks::registerCallback( $site, \Nino\Components::LOOKS, static function( array &$appData, array $asked ) use ( &$theme ): array {
	return ( $asked['name'] ?? '' ) === 'page' && $theme['looks'] !== [] ? $theme + $asked : $asked;
} );

$designer = [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ];
$withLook = static function( array $tree, string $word ) use ( $site ): array {

	$call = [ 'n' => 'page', 's' => '', 'a' => [ 'look' => $word ], 'c' => null ];
	$at = array_key_first( array_filter( $tree, static fn( array $node ): bool => ( $node['n'] ?? '' ) === 'frame' ) );

	return array_merge( array_slice( $tree, 0, $at + 1 ), [ [ 't' => "\n" ], $call ], array_slice( $tree, $at + 1 ) );
};
// The standard look: the call goes and takes the line break behind it, so that the text is what it was before the call was put in
$withoutLook = static function( array $tree ): array {

	foreach( $tree as $at => $node )
		if( ( $node['n'] ?? '' ) === 'page' ) {

			array_splice( $tree, $at, 2 );

			return $tree;
		}

	return $tree;
};
$send = static fn( array $tree, array $open, string $template = 'page-home' ): int => pfCall( $GLOBALS['site'], 'builder/save', [ 'template' => $template, 'tree' => $tree, 'texts' => $open['texts'], 'base' => $open['stamp'] ] )[0];
$lines = static fn( string $text ): array => array_values( array_filter( explode( "\n", $text ), static fn( string $line ): bool => str_starts_with( $line, '[page' ) ) );

ninoUser( $site, 'designer@example.com', $designer );
$was = $file( 'page-home' );
[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
[ , $none ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
$snapshot = pfSnapshot( $site );
$noHearer = $send( $withLook( $open['tree'], 'narrow' ), $open );

check( 'a site whose theme brings no look of the page offers none - the answer has no look to choose, and a line that names one is refused, and nothing is written',
	array_key_exists( 'look', $none ) === true && $none['look'] === null && $noHearer === 403 && $file( 'page-home' ) === $was && pfSnapshot( $site ) === $snapshot );

$theme = [ 'looks' => [ 'narrow', 'dark', 'wide' ], 'standard' => 'regular', 'labels' => [ 'narrow' => [ 'de_DE' => 'Schmal', 'en_US' => 'Narrow' ], 'dark' => 'Dark' ], 'hidden' => [ 'dark' ] ];
[ , $offer ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
[ , $bare ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-headless' ] );

check( 'a page offers the standard look, the looks of the theme that are not hidden - in the order of the theme - and the words they are called by; it has chosen none, nothing is missing and the call can be written; a page that calls no head has none to choose',
	( $offer['look']['standard'] ?? '' ) === 'regular' && ( $offer['look']['options'] ?? [] ) === [ 'narrow', 'wide' ] && ( $offer['look']['labels'] ?? [] ) === [ 'narrow' => [ 'de_DE' => 'Schmal', 'en_US' => 'Narrow' ] ]
	&& array_key_exists( 'current', $offer['look'] ?? [] ) === true && $offer['look']['current'] === null && $offer['look']['missing'] === false && $offer['look']['locked'] === false && array_key_exists( 'look', $bare ) === true && $bare['look'] === null
	&& array_key_exists( 'hidden', $offer['look'] ?? [] ) === false );

// An account that holds the right to see what is hidden is offered every look, in the order of the theme, and the answer names the hidden ones; the one without it has no such name in its answer
ninoUser( $site, 'designer-sees@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage', '/_admin/builder/hidden' ] );
[ , $seesOffer ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
ninoUser( $site, 'designer@example.com', $designer );

check( 'an account that sees what is hidden is offered the look the theme hides, in the order of the theme, and the answer says which looks are hidden - the labels name the hidden look as well',
	( $seesOffer['look']['options'] ?? [] ) === [ 'narrow', 'dark', 'wide' ] && ( $seesOffer['look']['hidden'] ?? [] ) === [ 'dark' ] && ( $seesOffer['look']['labels'] ?? [] ) === [ 'narrow' => [ 'de_DE' => 'Schmal', 'en_US' => 'Narrow' ], 'dark' => 'Dark' ] && ( $seesOffer['look']['standard'] ?? '' ) === 'regular' && ( $seesOffer['look']['locked'] ?? true ) === false );

// The line goes behind the head, on a line of its own, and nothing else of the page changes
[ $wrote ] = pfCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $withLook( $open['tree'], 'narrow' ), 'texts' => $open['texts'], 'base' => $open['stamp'] ] );
$text = $file( 'page-home' );

check( 'the choice is saved with the page: one line, [page look="narrow"], on a line of its own right behind the call of the head, and every other line of the page is as it was',
	$wrote === 200 && $lines( $text ) === [ '[page look="narrow"]' ] && str_starts_with( $text, "[frame /templates/frame-header]\n[page look=\"narrow\"]\n" ) === true && str_replace( "[page look=\"narrow\"]\n", '', $text ) === $was );

[ , $chosen ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
$request = static function( string $source ) use ( &$site ): string {

	$app = $site;
	$call = ninoVisit( $app, '/home' );
	$call['/nino/http/response']['body'] = $source;
	\Nino\Html::response( $app, $call );

	return (string) $call['/nino/http/response']['body'];
};
unset( $site['./nino/html/cache'] );
$narrow = $request( '[template /templates/page-home]' );
$other = $request( '[template /templates/page-old]' );

check( 'what the page has chosen is what it offers as its choice, and the page that is drawn carries the class of the look on its <html> - exactly once - where a page that chose none carries none',
	( $chosen['look']['current'] ?? '' ) === 'narrow' && substr_count( $narrow, 'page--look-narrow' ) === 1 && str_contains( $narrow, '<html class="page--look-narrow">' ) === true && str_contains( $other, 'page--look-' ) === false );

[ , $reopened ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$swapped = array_map( static fn( array $node ): array => ( $node['n'] ?? '' ) === 'page' ? [ 'n' => 'page', 's' => '', 'a' => [ 'look' => 'wide' ], 'c' => null ] : $node, $reopened['tree'] );
[ $changed ] = pfCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $swapped, 'texts' => $reopened['texts'], 'base' => $reopened['stamp'] ] );
$text = $file( 'page-home' );

check( 'another look takes the place of the call that is there - one line, never two, and the rest of the page is as it was',
	$changed === 200 && $lines( $text ) === [ '[page look="wide"]' ] && str_replace( "[page look=\"wide\"]\n", '', $text ) === $was );

[ , $reopened ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
[ $standard ] = pfCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $withoutLook( $reopened['tree'] ), 'texts' => $reopened['texts'], 'base' => $reopened['stamp'] ] );
unset( $site['./nino/html/cache'] );

check( 'the standard look takes the line out: the text of the page is the one it was before the choice, to the byte, and the page that is drawn has no class of a look',
	$standard === 200 && $file( 'page-home' ) === $was && str_contains( $request( '[template /templates/page-home]' ), 'page--look-' ) === false );

// Only a word of the looks of the theme is written, in the one form the kernel reads
[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$snapshot = pfSnapshot( $site );
$form = static fn( array $call ): array => array_merge( array_slice( $open['tree'], 0, 1 ), [ [ 't' => "\n" ], $call ], array_slice( $open['tree'], 1 ) );
$refusedLooks = [
	'a word the theme has not'		=> $send( $form( [ 'n' => 'page', 's' => '', 'a' => [ 'look' => 'nobody' ], 'c' => null ] ), $open ),
	'regular'											=> $send( $form( [ 'n' => 'page', 's' => '', 'a' => [ 'look' => 'regular' ], 'c' => null ] ), $open ),
	'a capital'										=> $send( $form( [ 'n' => 'page', 's' => '', 'a' => [ 'look' => 'Narrow' ], 'c' => null ] ), $open ),
	'a quote'											=> $send( $form( [ 'n' => 'page', 's' => '', 'a' => [ 'look' => 'a"b' ], 'c' => null ] ), $open ),
	'a second attribute'					=> $send( $form( [ 'n' => 'page', 's' => '', 'a' => [ 'look' => 'narrow', 'x' => 'y' ], 'c' => null ] ), $open ),
	'a flag'											=> $send( $form( [ 'n' => 'page', 's' => '', 'a' => [ 'look' => 'narrow', 'y' => true ], 'c' => null ] ), $open ),
	'no attribute'								=> $send( $form( [ 'n' => 'page', 's' => '', 'a' => [], 'c' => null ] ), $open ),
	'a source'										=> $send( $form( [ 'n' => 'page', 's' => '/narrow', 'a' => [ 'look' => 'narrow' ], 'c' => null ] ), $open ),
	'a content'										=> $send( $form( [ 'n' => 'page', 's' => '', 'a' => [ 'look' => 'narrow' ], 'c' => [ [ 't' => 'x' ] ] ] ), $open ),
	'two calls'										=> $send( array_merge( array_slice( $open['tree'], 0, 1 ), [ [ 't' => "\n" ], [ 'n' => 'page', 's' => '', 'a' => [ 'look' => 'narrow' ], 'c' => null ], [ 't' => "\n" ], [ 'n' => 'page', 's' => '', 'a' => [ 'look' => 'wide' ], 'c' => null ] ], array_slice( $open['tree'], 1 ) ), $open ),
];
[ , $refusal ] = pfCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $form( [ 'n' => 'page', 's' => '', 'a' => [ 'look' => 'nobody' ], 'c' => null ] ), 'texts' => $open['texts'], 'base' => $open['stamp'] ] );

check( 'only a word of the looks of the theme is written, in the form of the kernel: a word that is not one, regular, a capital, a quote, a second attribute, a flag, none, a source, a content and a second call are refused - 403, with the code of the page style - and nothing is written',
	array_filter( $refusedLooks, static fn( int $code ): bool => $code !== 403 ) === [] && ( $refusal['code'] ?? '' ) === 'builder_refused_page' && $file( 'page-home' ) === $was && pfSnapshot( $site ) === $snapshot );

// A look that is hidden is not offered, and a page that has it keeps it, as its choice
[ $hiddenSaved ] = pfCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $withLook( $open['tree'], 'dark' ), 'texts' => $open['texts'], 'base' => $open['stamp'] ] );
[ , $hidden ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
$theme['hidden'] = [ 'dark', 'narrow' ];
[ , $hiddenToo ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );

check( 'a look the theme hides is no choice of a page that has none, and the page that has it keeps it as its current choice among the others - and a theme that hides every look but offers none leaves the page with its choice',
	$hiddenSaved === 200 && ( $hidden['look']['current'] ?? '' ) === 'dark' && ( $hidden['look']['options'] ?? [] ) === [ 'narrow', 'wide', 'dark' ] && ( $hidden['look']['missing'] ?? true ) === false
	&& ( $hiddenToo['look']['options'] ?? [] ) === [ 'wide', 'dark' ] );

// A look the theme has not is said as missing and the page draws the standard look
$theme = [ 'looks' => [ 'narrow', 'wide' ], 'standard' => 'regular', 'labels' => [], 'hidden' => [] ];
unset( $site['./nino/html/cache'] );
[ , $gone ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );

check( 'a look the theme has not any more is said as missing - the page draws the standard look - and is not among the choices',
	( $gone['look']['missing'] ?? false ) === true && ( $gone['look']['current'] ?? '' ) === 'dark' && in_array( 'dark', $gone['look']['options'] ?? [ 'dark' ], true ) === false && str_contains( $request( '[template /templates/page-home]' ), 'page--look-' ) === false );

[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
[ $takenOut ] = pfCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $withoutLook( $open['tree'] ), 'texts' => $open['texts'], 'base' => $open['stamp'] ] );

check( 'a call whose look is gone is taken out like any other: the standard look removes it, the page is saved without it', $takenOut === 200 && $lines( $file( 'page-home' ) ) === [] );

// The one who builds and the one who writes the content change no line of it - none put in, none taken out, none changed - by any save of the whole tree
$put( $site, 'page-home', "[frame /templates/frame-header]\n[page look=\"narrow\"]\n[section-wrap id=\"x\"]\n\t[section-row]\n\t[/section-row]\n[/section-wrap]\n[frame /templates/frame-footer]\n" );
$with = $file( 'page-home' );
$counted = \Nino\Modules\Builder::uses( $site );

check( 'the pages that choose a look of the page are counted for whoever asks what the pages use, as the pages that name a look of a component are: the look, and how many pages choose it',
	( $counted['looks']['page']['narrow']['pages'] ?? 0 ) === 1 && isset( $counted['looks']['page']['wide'] ) === false );

$rights = [];

foreach( [ 'content' => [ '/_admin/builder/manage', '/_admin/builder/content/*' ], 'build' => [ '/_admin/builder/manage', '/_admin/builder/build/*', '/_admin/routes/manage' ] ] as $step => $perms ) {

	ninoUser( $site, $step. '-look@example.com', $perms );
	[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
	$without = $withoutLook( $open['tree'] );
	$changed = array_map( static fn( array $node ): array => ( $node['n'] ?? '' ) === 'page' ? [ 'n' => 'page', 's' => '', 'a' => [ 'look' => 'wide' ], 'c' => null ] : $node, $open['tree'] );
	[ , $offers ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
	$rights[$step] = [ $send( $without, $open ), $send( $changed, $open ), $send( $open['tree'], $open ) ];
	$rights[$step][] = $offers === [] ? 0 : 1;
}

ninoUser( $site, 'designer@example.com', $designer );
$put( $site, 'page-home', $was );
[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$rights['add'] = [];

foreach( [ 'content' => [ '/_admin/builder/manage', '/_admin/builder/content/*' ], 'build' => [ '/_admin/builder/manage', '/_admin/builder/build/*', '/_admin/routes/manage' ] ] as $step => $perms ) {

	ninoUser( $site, $step. '-look@example.com', $perms );
	[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
	$rights['add'][$step] = $send( $withLook( $open['tree'], 'narrow' ), $open );
}

check( 'the line is the design\'s: an account that builds and one that writes the content are refused - 403 - the line put in, the line taken out and the line changed, by the save of the whole tree, and the page as it is saves - nothing of the page is written by the refusals',
	$rights['content'] === [ 403, 403, 200, 1 ] && $rights['build'] === [ 403, 403, 200, 1 ] && $rights['add'] === [ 'content' => 403, 'build' => 403 ] && $file( 'page-home' ) === $was );

ninoUser( $site, 'designer@example.com', $designer );

// regular is the look of the page itself: a page that says it is not missing, and where the standard look of the theme is another it is a choice of its own, which stays as it is
$plain = "[frame /templates/frame-header]\n[page look=\"regular\"]\n[section-wrap id=\"x\"]\n\t[section-row]\n\t[/section-row]\n[/section-wrap]\n[frame /templates/frame-footer]\n";
$put( $site, 'page-home', $plain );
[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
[ , $regular ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
$theme['standard'] = 'wide';
[ , $other ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
$kept = $send( $open['tree'], $open );
$theme['standard'] = 'regular';

check( 'a page that says regular has not chosen a look that is missing: where the standard look is regular it is the standard, where the theme has another it is a choice of its own among the others; the call is kept to the byte by a save that changes nothing',
	( $regular['look']['current'] ?? '' ) === 'regular' && ( $regular['look']['missing'] ?? true ) === false && ( $regular['look']['options'] ?? [] ) === [ 'narrow', 'wide' ]
	&& ( $other['look']['current'] ?? '' ) === 'regular' && ( $other['look']['missing'] ?? true ) === false && ( $other['look']['options'] ?? [] ) === [ 'narrow', 'wide', 'regular' ] && $kept === 200 && $file( 'page-home' ) === $plain );

// A call of page that is no choice - one the kernel reads as it is written - is a piece of the page like every call that has no schema: kept to the byte, and the choice is not offered over it
$hand = "[frame /templates/frame-header]\n[page look=\"narrow\" y]\n[section-wrap id=\"x\"]\n\t[section-row]\n\t[/section-row]\n[/section-wrap]\n[frame /templates/frame-footer]\n";
$put( $site, 'page-home', $hand );
[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
[ , $handOffer ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
$dropped = $send( $withoutLook( $open['tree'] ), $open );
$same = $send( $open['tree'], $open );

check( 'a call of page of another form - [page look="narrow" y] - is kept to the byte by the save of the page, cannot be taken out, and the choice of a look is said to be locked for the page',
	$same === 200 && $file( 'page-home' ) === $hand && $dropped === 403 && ( $handOffer['look']['locked'] ?? false ) === true && ( $handOffer['look']['current'] ?? '' ) === '' );

$put( $site, 'page-home', $was );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nG. The forms of the theme\n";

$locale = \Nino\Locales::getNativeLocale( $site );
$label = static fn( string $de, string $en ): array => [ 'de_DE' => $de, 'en_US' => $en ];
$said = static fn( string $de, string $en ): string => $locale === 'en_US' ? $en : $de;
$put( $site, 'frame-header-slim', "[header-wrap id=\"slim-head\"]\n[header-logo]\n[/header-wrap]\n" );
$put( $site, 'frame-header-secret', "[header-wrap id=\"secret-head\"]\n[header-logo]\n[/header-wrap]\n" );
$put( $site, 'page-home', $was );

[ , $noTheme ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
[ , $noList ] = pfCall( $site, 'builder/list' );

// What the theme says of the frames, the way the hook of the frames answers it: the standard form of each side and the forms of the blocks of the category
$answer = [ 'header' => [ 'standard' => [ 'word' => '', 'block' => 'ft-head', 'variant' => '', 'label' => $label( 'Kopf · Voll', 'Head · Full' ), 'hidden' => false, 'own' => true ],
	'forms' => [
		[ 'word' => 'slim', 'block' => 'ft-head', 'variant' => 'slim', 'label' => $label( 'Kopf · Schlank', 'Head · Slim' ), 'hidden' => false ],
		[ 'word' => 'secret', 'block' => 'ft-head', 'variant' => 'secret', 'label' => $label( 'Kopf · Geheim', 'Head · Secret' ), 'hidden' => true ],
		[ 'word' => 'landing', 'block' => 'ft-head', 'variant' => 'landing', 'label' => $label( 'Kopf · Landung', 'Head · Landing' ), 'hidden' => false ],
	] ], 'footer' => [ 'standard' => null, 'forms' => [] ] ];
$theme = [ 'on' => true, 'answer' => $answer ];
\Nino\Callbacks::registerCallback( $site, \Nino\Modules\Builder::FRAMES, static function( array &$appData, array $asked ) use ( &$theme ): array {
	return $theme['on'] === true ? $theme['answer'] + $asked : $asked;
} );

[ , $forms ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
$header = $forms['sides']['header'] ?? [];

check( 'where a theme answers, the header offers the standard form with its name - "Block · Form" - then each form that is not hidden in the order of the theme, then none; the footer, for which the theme has no form, the standard one and none',
	( $header['options'] ?? [] ) === [ 'default', 'slim', 'landing', 'none' ] && ( $header['standard'] ?? '' ) === $said( 'Kopf · Voll', 'Head · Full' ) && ( $header['labels'] ?? [] ) === [ 'slim' => $said( 'Kopf · Schlank', 'Head · Slim' ), 'landing' => $said( 'Kopf · Landung', 'Head · Landing' ) ]
	&& ( $header['current'] ?? '' ) === 'default' && ( $header['missing'] ?? true ) === false && ( $forms['sides']['footer']['options'] ?? [] ) === [ 'default', 'none' ] && array_key_exists( 'standard', $forms['sides']['footer'] ?? [] ) === true && $forms['sides']['footer']['standard'] === null );

ninoUser( $site, 'designer-sees@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage', '/_admin/builder/hidden' ] );
[ , $seesForms ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
ninoUser( $site, 'designer@example.com', $designer );

check( 'an account that sees what is hidden is offered the form the theme hides, in its place among the others, and the answer says which forms are hidden; the one that does not has none of them and no such name in its answer',
	( $seesForms['sides']['header']['options'] ?? [] ) === [ 'default', 'slim', 'secret', 'landing', 'none' ] && ( $seesForms['sides']['header']['hidden'] ?? [] ) === [ 'secret' ] && ( $seesForms['sides']['footer']['hidden'] ?? null ) === []
	&& array_key_exists( 'hidden', $header ) === false && array_key_exists( 'hidden', $forms['sides']['footer'] ?? [] ) === false && in_array( 'secret', $header['options'] ?? [], true ) === false );

check( 'the answers of a site without a theme are the standard form and none, with no name for the standard form and no form',
	( $noTheme['sides']['header']['options'] ?? [] ) === [ 'default', 'none' ] && array_key_exists( 'standard', $noTheme['sides']['header'] ?? [] ) === true && $noTheme['sides']['header']['standard'] === null && ( $noTheme['sides']['header']['labels'] ?? [] ) === [] );

// The word is written, and the page that is drawn has the form, where the page next to it has the standard one
[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
[ $slim ] = pfCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $choose( $open['tree'], 'slim', 'default' ), 'texts' => $open['texts'], 'base' => $open['stamp'] ] );
$slimText = $file( 'page-home' );
$changed = array_values( array_diff( explode( "\n", $slimText ), explode( "\n", $was ) ) );
$drawnSlim = \Nino\Html::renderSource( $site, $slimText );
$put( $site, 'page-next', $was );
$drawnNext = \Nino\Html::renderSource( $site, $file( 'page-next' ) );
[ , $chosen ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );

check( 'the choice of a form writes its word - [frame /templates/frame-header-slim] and nothing else of the page changes - and the page is drawn with that form, where the page next to it keeps the standard one',
	$slim === 200 && $changed === [ '[frame /templates/frame-header-slim]' ] && str_contains( $drawnSlim, 'slim-head' ) === true && str_contains( $drawnSlim, 'std-head' ) === false && str_contains( $drawnNext, 'std-head' ) === true && str_contains( $drawnNext, 'slim-head' ) === false
	&& ( $chosen['sides']['header']['current'] ?? '' ) === 'slim' );

// A form the theme hides is not offered to a page that has none, and the page that has it keeps it
$put( $site, 'page-home', str_replace( 'frame-header]', 'frame-header-secret]', $was ) );
[ , $secret ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
$put( $site, 'page-home', $was );

check( 'a form the theme hides is not among the choices - and the page that has chosen it keeps it, as its choice among the others, and it is not missing',
	in_array( 'secret', $header['options'] ?? [ 'secret' ], true ) === false && ( $secret['sides']['header']['current'] ?? '' ) === 'secret' && in_array( 'secret', $secret['sides']['header']['options'] ?? [], true ) === true && ( $secret['sides']['header']['missing'] ?? true ) === false
	&& ( $secret['sides']['header']['labels']['secret'] ?? '' ) === $said( 'Kopf · Geheim', 'Head · Secret' ) );

// A word that neither the theme nor the site has is missing; a word of a template written by hand, which the theme does not name, is a choice of its own that stays
$answer['header']['forms'] = array_values( array_filter( $answer['header']['forms'], static fn( array $form ): bool => $form['word'] !== 'landing' ) );
$theme['answer'] = $answer;
$put( $site, 'page-hand', str_replace( 'frame-header]', 'frame-header-landing]', $was ) );
$put( $site, 'page-lost', str_replace( 'frame-header]', 'frame-header-lost]', $was ) );
[ , $hand ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-hand' ] );
[ , $lost ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-lost' ] );

check( 'a word that neither the theme nor a template of the site has is said as missing and is no choice; a word the theme does not name but a template of the site has is the choice of that page, and is not missing',
	( $lost['sides']['header']['missing'] ?? false ) === true && in_array( 'lost', $lost['sides']['header']['options'] ?? [ 'lost' ], true ) === false && ( $hand['sides']['header']['missing'] ?? true ) === false && ( $hand['sides']['header']['current'] ?? '' ) === 'landing'
	&& in_array( 'landing', $hand['sides']['header']['options'] ?? [], true ) === true );

// A word is refused where neither the theme nor the site has it
[ , $open ] = pfCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$snapshot = pfSnapshot( $site );
[ $nobody ] = pfCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $choose( $open['tree'], 'lost', 'default' ), 'texts' => $open['texts'], 'base' => $open['stamp'] ] );
$untouched = pfSnapshot( $site ) === $snapshot;
[ $known ] = pfCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $choose( $open['tree'], 'none', 'default' ), 'texts' => $open['texts'], 'base' => $open['stamp'] ] );
$put( $site, 'page-home', $was );

check( 'the call of a word nobody has is refused, 403, and nothing is written; none is taken', $nobody === 403 && $untouched === true && $known === 200 );

// What the pages choose is counted for whoever asks: the side, the word, how many pages - a page once
$put( $site, 'page-hand', str_replace( 'frame-header]', 'frame-header-slim]', $was ) );
$put( $site, 'page-lost', str_replace( 'frame-header]', 'frame-header-slim]', $was ). "[frame /templates/frame-header-slim]\n" );
$put( $site, 'page-none', str_replace( 'frame-header]', 'frame-header-none]', $was ) );
$counted = \Nino\Modules\Builder::uses( $site );
$args = [];
$viaHook = \Nino\Callbacks::doCallbacks( $site, '/theme/uses', $args );

check( 'the answer to the hook of the uses carries the words of the forms the pages choose - the side, the word, how many pages, a page once - and neither the standard form nor none',
	( $counted['words']['header']['slim'] ?? 0 ) === 2 && ( $viaHook['words'] ?? null ) === ( $counted['words'] ?? 1 ) && array_diff_key( $counted['words']['header'] ?? [], [ 'slim' => 1, 'landing' => 1, 'gone' => 1 ] ) === [] );

// The addresses of the old tab of the frames are none
$old = [ 'builder/frame-list', 'builder/frame-open', 'builder/frame-save', 'builder/frame-notation', 'builder/frame-create', 'builder/frame-rename', 'builder/frame-remove', 'builder/frame'. 'texts', 'builder/frame'. 'textssave', 'builder/framechoices', 'builder/frame'. 'choose', 'builder/framerestore', 'builder/frametile' ];

check( 'the addresses of the tab of the header and the footer and of the named frames are none: each is answered 404, for the account that has the design',
	array_map( static fn( string $action ): int => pfCall( $GLOBALS['site'], $action, [ 'template' => 'page-home', 'side' => 'header', 'word' => 'slim' ] )[0], $old ) === array_fill( 0, count( $old ), 404 ) );

// The place of a form in the Lab is the one of the hook: where nobody has one, the list says so and the page has none; with a listener, the form of the page
$nothing = [ $noList['form'] ?? null, array_key_exists( 'open', $header ) === true ? $header['open'] : 'x' ];
$asked = [];
\Nino\Callbacks::registerCallback( $site, \Nino\Modules\Builder::FORM, static function( array &$appData, array $event ) use ( &$asked ): array {

	$asked[] = $event['block']. '/'. $event['variant'];

	return $event['block'] === '' ? [ 'open' => [ 'panel' => 'lab', 'parts' => [] ] ] + $event : [ 'open' => [ 'panel' => 'lab', 'parts' => array_values( array_filter( [ $event['block'], $event['variant'] ] ) ) ] ] + $event;
} );
$put( $site, 'page-home', str_replace( 'frame-header]', 'frame-header-slim]', $was ) );
[ , $listed ] = pfCall( $site, 'builder/list' );
[ , $with ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
$put( $site, 'page-home', $was );
[ , $std ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
$put( $site, 'page-home', str_replace( 'frame-header]', 'frame-header-none]', $was ) );
[ , $nothingChosen ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
$put( $site, 'page-home', $was );

check( 'the way into the Lab is the hook of the form and no name of it: with no listener the list says false and the choice of a page has no place; with one, the list says true, the form of the word is the place of the header - the form of the standard one for the standard - and none has none',
	$nothing === [ false, null ] && ( $listed['form'] ?? false ) === true && ( $with['sides']['header']['open'] ?? null ) === [ 'panel' => 'lab', 'parts' => [ 'ft-head', 'slim' ] ] && ( $std['sides']['header']['open'] ?? null ) === [ 'panel' => 'lab', 'parts' => [ 'ft-head' ] ]
	&& array_key_exists( 'open', $nothingChosen['sides']['header'] ?? [] ) === true && $nothingChosen['sides']['header']['open'] === null && array_key_exists( 'open', $with['sides']['footer'] ?? [] ) === true && $with['sides']['footer']['open'] === null );

// A theme that is gone takes the forms with it: the choice is the standard form and none, and a page that has a word says it is missing
$theme['on'] = false;
[ , $gone ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-lost' ] );

check( 'when the theme gives no answer any more, the page offers the standard form and none, and the form it has chosen is a choice of its own as long as a template of the site has it',
	( $gone['sides']['header']['options'] ?? [] ) === [ 'default', 'slim', 'none' ] && array_key_exists( 'standard', $gone['sides']['header'] ?? [] ) === true && $gone['sides']['header']['standard'] === null && ( $gone['sides']['header']['missing'] ?? true ) === false );

// The name of the standard form only where the file of the site is the build's own: where the hook says it is not, the standard frame is "Standard" and nothing else
$theme['on'] = true;
$foreign = $answer;
$foreign['header']['standard']['own'] = false;
$theme['answer'] = $foreign;
[ , $notOwn ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
$theme['answer'] = $answer;

check( 'where the standard frame is none the build wrote - the hook says own is false - the dialog names no form for it: the standard one stays "Standard" and the forms are offered as they were',
	array_key_exists( 'standard', $notOwn['sides']['header'] ?? [] ) === true && $notOwn['sides']['header']['standard'] === null && ( $notOwn['sides']['header']['options'] ?? [] ) === [ 'default', 'slim', 'none' ] );

// A word of the answer that is no word of a frame is no choice
$odd = $answer;
$odd['header']['forms'] = array_merge( $odd['header']['forms'], array_map( static fn( string $word ): array => [ 'word' => $word, 'block' => 'ft-head', 'variant' => 'x', 'label' => $label( $word, $word ), 'hidden' => false ], [ 'Big', 'a_b', '../x', 'a--b', '-a', 'a b', '' ] ) );
$theme['answer'] = $odd;
[ , $words ] = pfCall( $site, 'builder/pageframes', [ 'template' => 'page-home' ] );
$theme['answer'] = $answer;

check( 'a word of the answer of the hook that is no word of a frame - a capital, an underscore, a path, two dashes, a dash at the start, a space, none at all - is not offered',
	( $words['sides']['header']['options'] ?? [] ) === [ 'default', 'slim', 'none' ] && array_keys( $words['sides']['header']['labels'] ?? [] ) === [ 'slim' ] );

// The place a listener names is held to its form: a panel of a word, at most eight parts, each a text of one to 120 characters
$named = null;
\Nino\Callbacks::registerCallback( $site, \Nino\Modules\Builder::FORM, static function( array &$appData, array $event ) use ( &$named ): array {
	return $named === null ? $event : [ 'open' => $named ] + $event;
} );
$put( $site, 'page-home', str_replace( 'frame-header]', 'frame-header-slim]', $was ) );
$placeFor = static function( mixed $open ) use ( &$named, $site ): mixed {

	$named = $open;
	[ , $answer ] = pfCall( $GLOBALS['site'], 'builder/pageframes', [ 'template' => 'page-home' ] );

	return array_key_exists( 'open', $answer['sides']['header'] ?? [] ) === true ? $answer['sides']['header']['open'] : 'none-key';
};
$good = [ 'panel' => 'lab', 'parts' => [ 'blocks', 'ft-head', 'slim' ] ];
$places = [
	'good'						=> $placeFor( $good ),
	'a capital'				=> $placeFor( [ 'panel' => 'Lab' ] + $good ),
	'a space'					=> $placeFor( [ 'panel' => 'la b' ] + $good ),
	'a dot'						=> $placeFor( [ 'panel' => '../lab' ] + $good ),
	'no panel'				=> $placeFor( [ 'parts' => $good['parts'] ] ),
	'a panel that is a number' => $placeFor( [ 'panel' => 7 ] + $good ),
	'parts that are none'	=> $placeFor( [ 'parts' => 'blocks' ] + $good ),
	'an empty part'		=> $placeFor( [ 'parts' => [ 'blocks', '' ] ] + $good ),
	'a part that is no text' => $placeFor( [ 'parts' => [ 'blocks', 5 ] ] + $good ),
	'a part too long'	=> $placeFor( [ 'parts' => [ 'blocks', str_repeat( 'a', 121 ) ] ] + $good ),
	'nine parts'			=> $placeFor( [ 'parts' => array_fill( 0, 9, 'a' ) ] + $good ),
	'eight parts'			=> $placeFor( [ 'parts' => array_fill( 0, 8, str_repeat( 'a', 120 ) ) ] + $good ),
];
$put( $site, 'page-home', $was );
$named = null;

check( 'the place a listener names is taken as it is where the panel is a word and the parts are one to eight texts of one to 120 characters - and is none for a panel with a capital, a space, a dot, none or a number, and for parts that are none, empty, no text, too long or too many',
	$places['good'] === $good && $places['eight parts'] === [ 'panel' => 'lab', 'parts' => array_fill( 0, 8, str_repeat( 'a', 120 ) ) ]
	&& array_filter( array_diff_key( $places, [ 'good' => 1, 'eight parts' => 1 ] ), static fn( mixed $open ): bool => $open !== null ) === [] );


ninoDone( $site );

<?php
declare(strict_types=1);

/**
 *	Nino features
 *	builder-frames-whole-smoke.php	Contract test for the choice of a block for a frame that holds no block: the frame of free HTML - the standard header and footer of the wizard - is replaced as a whole
 *
 *															A. the standard header of the wizard is given a block: the file is the block, no piece of the free HTML stands in it, the list says it is a block, the site shows it
 *															B. the way back brings the file and the words back, to the byte; the footer is the same
 *															C. the account that designs is told what goes and may do it; an account that does not design is refused as it was
 *															D. a frame with no component at all, and an empty one, are replaced as a whole too; a frame that holds a block is replaced as it was, and the block that was put in may be chosen for a second time
 *															E. a block with a picture of its own is on the site after it was put in place of free HTML
 *
 *	Usage: php features/Builder/tests/builder-frames-whole-smoke.php
 *				 NINO_ROOT=../nino php features/Builder/tests/builder-frames-whole-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Builder\Store;

function wholeCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => \Nino\Locales::getNativeLocale( $appData ) ];

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** The row of a frame in the list of the frames, with the stamp the next request names */
function wholeRow( array &$appData, string $key ): array {

	[ , $list ] = wholeCall( $appData, 'builder/frame-list' );

	return (array) ( array_column( $list['frames'] ?? [], null, 'key' )[$key] ?? [] );
}

function wholeFile( array &$appData, string $template ): string {
	return (string) @file_get_contents( ninoSandboxDir( $appData ). '/private/templates/'. $template. '.tpl' );
}

/** The words the project holds for the two standard frames, key by key in every language - the files of the words keep the order the writer gives them, and the words are what is compared */
function wholeWords( array &$appData ): array {

	$words = \Nino\Text::values( $appData, '/template/frame-header' ) + \Nino\Text::values( $appData, '/template/frame-footer' );
	ksort( $words );

	return array_map( static function( array $values ): array { ksort( $values ); return $values; }, $words );
}

$site = ninoSandbox( 'frames-whole' );
$sandbox = ninoSandboxDir( $site );
$site['./nino/filesystem/path'] = $root;
$site['/nino/html/assets'] = [];
$site['/nino/html/navs'] = [ 'main' ];
$site['/nino/modules'] = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Navigation', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Builder' ];
\Nino\Html::init( $site );
\Nino\Features::registerComponents( $site );
\Nino\Modules::callModules( $site, 'init' );

// The frames of the wizard as it writes them, with the words it writes for them
$library = $root. '/_admin/install/library/frame';

foreach( [ 'frame-header', 'frame-footer' ] as $name )
	\Nino\Filesystem::putFileContent( $site, '/templates/'. $name. '.tpl', (string) file_get_contents( $library. '/templates/'. $name. '.tpl' ) );

foreach( [ 'de_DE', 'en_US' ] as $locale )
	\Nino\Filesystem::putFileContent( $site, '/text/'. $locale. '.php', (array) require $library. '/text/'. $locale. '.php' );

// A third language of the website, with words of its own for the two frames
\Nino\Filesystem::putFileContent( $site, '/text/fr_FR.php', [
	'[[/template/frame-header/header/button]]'			=> 'FR Contact us',
	'[[/template/frame-header/navigation/label]]'	=> 'FR Main navigation',
	'[[/template/frame-header/navigation/menu]]'	=> 'FR Menu',
	'[[/template/frame-footer/navigation/label]]'	=> 'FR Footer navigation',
] );
\Nino\Filesystem::putFileContent( $site, '/templates/html-header.tpl', "<!doctype html>\n<html><body>\n[[header]]\n<main>\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/html-footer.tpl', "</main>\n[[footer]]\n</body></html>\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/page-home.tpl', "<!-- nino:template-name Home -->\n[template /templates/html-header]\n<p>HOME</p>\n[template /templates/html-footer]\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/page-other.tpl', "<!-- nino:template-name Other -->\n[template /templates/html-header]\n<p>OTHER</p>\n[template /templates/html-footer]\n" );
\Nino\Filesystem::putFileContent( $site, '/config.php', [ '/nino/html/navs' => [ 'main' ] ] );
$site['/nino/http/routes'] = [ 'GET://home' => [ 'uri' => '/home', 'body' => '[template /templates/page-home]' ], 'GET://other' => [ 'uri' => '/other', 'body' => '[template /templates/page-other]' ] ];

$page = static function( string $template ): string {

	// The drawn frames are kept for the length of a request: a page that is drawn after a change is drawn as a new request draws it
	unset( $GLOBALS['site']['./nino/html/cache'] );

	return \Nino\Html::renderSource( $GLOBALS['site'], '[template /templates/'. $template. ']' );
};
$LAB = \Nino\Modules\Builder::DEVELOP;
$develop = [ '/_admin/builder/manage', '/_admin/builder/design/*', $LAB ];
$design = [ '/_admin/builder/manage', '/_admin/builder/design/*' ];
ninoUser( $site, 'lab@example.com', $develop );

$headerBefore = wholeFile( $site, 'frame-header' );
$footerBefore = wholeFile( $site, 'frame-footer' );
$wordsBefore = wholeWords( $site );
$filesBefore = array_map( static fn( string $locale ): string => (string) file_get_contents( $sandbox. '/private/text/'. $locale. '.php' ), [ 'de_DE' => 'de_DE', 'en_US' => 'en_US', 'fr_FR' => 'fr_FR' ] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nA. The standard header is given a block\n";

$row = wholeRow( $site, 'header' );
[ $chose, $body ] = wholeCall( $site, 'builder/framechoose', [ 'template' => 'frame-header', 'key' => 'header-line', 'base' => $row['stamp'] ?? '' ] );
$file = wholeFile( $site, 'frame-header' );
$block = \Nino\Modules\Builder\Library::block( $site, 'header-line', '', 'header' );
$after = wholeRow( $site, 'header' );

check( 'the standard header of the wizard is replaced by the block - 200 - and the file is the block and nothing of the free HTML: the root of the block on the id the frame has, no tag of the old header, no call of its links',
	$chose === 200 && ( $body['saved'] ?? false ) === true && str_starts_with( $file, '[header-wrap id="header"' ) === true && $file === rtrim( \Nino\Markup::write( $block['tree'], \Nino\Components::containers( $site ) ) ). "\n"
	&& str_contains( $file, 'site-header' ) === false && str_contains( $file, '<nav' ) === false && str_contains( $file, '[link' ) === false );

check( 'the list says of the header that it is a block - it has the pencil and can be kept as a block, it is no free HTML - and offers the way back',
	( $after['block'] ?? null ) === true && ( $after['editor'] ?? null ) === true && ( $after['free'] ?? null ) === false && ( $after['undo'] ?? null ) === true && ( $row['free'] ?? null ) === true && ( $row['editor'] ?? null ) === false );

$words = \Nino\Text::values( $site, '/template/frame-header' );

check( 'the words of the old header are gone with it, in every language of the website - the third language too - and the words of the block are the frame\'s under the id of the block: the words of the navigation are none, the button is the block\'s, and a language the block has no words in has none of the old words',
	isset( $words['/template/frame-header/navigation/label'] ) === false && isset( $words['/template/frame-header/navigation/menu'] ) === false && isset( $words['/template/frame-header/header/button'] ) === true && ( $words['/template/frame-header/header/button']['en_US'] ?? '' ) !== 'Contact us'
	&& array_filter( $words, static fn( array $values ): bool => str_starts_with( (string) ( $values['fr_FR'] ?? '' ), 'FR ' ) === true ) === [] && ( $words['/template/frame-header/header/button']['fr_FR'] ?? null ) === '' );

$home = $page( 'page-home' );
$other = $page( 'page-other' );

check( 'every page that draws the standard header draws the block: the header with the id of the block stands on both pages and the header of the wizard on none',
	str_contains( $home, 'id="header"' ) === true && str_contains( $other, 'id="header"' ) === true && str_contains( $home, 'site-header' ) === false && str_contains( $other, 'site-header' ) === false && str_contains( $home, 'HOME' ) === true );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nB. The way back\n";

[ $back ] = wholeCall( $site, 'builder/framerestore', [ 'template' => 'frame-header', 'base' => $after['stamp'] ?? '' ] );
$restored = wholeRow( $site, 'header' );

check( 'the way back of the list brings the free HTML back: the file is the one of the wizard to the byte, the words - in all three languages - are the same words as before - the files of the words hold them in the order the writer gives them - and the list says free HTML once more',
	$back === 200 && wholeFile( $site, 'frame-header' ) === $headerBefore && wholeWords( $site ) === $wordsBefore && ( $restored['free'] ?? null ) === true && ( $restored['editor'] ?? null ) === false && str_contains( $page( 'page-home' ), 'site-header' ) === true );
check( 'the way back puts the words that went with the free HTML back where they stood: the file of every language - the third too - is the one before the choice, to the byte',
	$back === 200 && array_map( static fn( string $locale ): string => (string) file_get_contents( $sandbox. '/private/text/'. $locale. '.php' ), [ 'de_DE' => 'de_DE', 'en_US' => 'en_US', 'fr_FR' => 'fr_FR' ] ) === $filesBefore );

$footRow = wholeRow( $site, 'footer' );
[ $footChose ] = wholeCall( $site, 'builder/framechoose', [ 'template' => 'frame-footer', 'key' => 'footer-columns', 'base' => $footRow['stamp'] ?? '' ] );
$footFile = wholeFile( $site, 'frame-footer' );
$footAfter = wholeRow( $site, 'footer' );
$footPage = $page( 'page-home' );
[ $footBack ] = wholeCall( $site, 'builder/framerestore', [ 'template' => 'frame-footer', 'base' => $footAfter['stamp'] ?? '' ] );

check( 'the standard footer of the wizard is replaced as a whole as well, the list says it is a block, the site shows it, and the way back brings the file back to the byte and the same words back',
	$footChose === 200 && str_starts_with( $footFile, '[footer-wrap id="footer"' ) === true && str_contains( $footFile, 'site-footer' ) === false && ( $footAfter['block'] ?? null ) === true && ( $footAfter['free'] ?? null ) === false && str_contains( $footPage, 'site-footer' ) === false
	&& $footBack === 200 && wholeFile( $site, 'frame-footer' ) === $footerBefore && wholeWords( $site ) === $wordsBefore);

// the dialog of the blocks of a footer says of each block whether it brings links to the legal pages - the block of the catalogue with the legal links does, a block without does not - and a header has no such word
// the blocks a footer is offered carry no guess of what links they bring: the question of the footer says it for every block
[ , $footChoices ] = wholeCall( $site, 'builder/framechoices', [ 'template' => 'frame-footer' ] );

check( 'the blocks a footer is offered say nothing of whether they bring links to the legal pages: no entry has a word for it',
	( $footChoices['blocks'] ?? [] ) !== [] && array_filter( $footChoices['blocks'], static fn( array $entry ): bool => array_key_exists( 'legal', $entry ) === true ) === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nC. Who may\n";

ninoUser( $site, 'designer@example.com', $design );
$designRow = wholeRow( $site, 'header' );
[ $designChose ] = wholeCall( $site, 'builder/framechoose', [ 'template' => 'frame-header', 'key' => 'header-line', 'base' => $designRow['stamp'] ?? '' ] );
$designAfter = wholeRow( $site, 'header' );
[ $designBack ] = wholeCall( $site, 'builder/framerestore', [ 'template' => 'frame-header', 'base' => $designAfter['stamp'] ?? '' ] );

check( 'the account that designs is told that the frame holds what it may not write - the list says "locked" of the standard header of free HTML - and may replace it: 200, and the way back brings the file back to the byte and the same words back',
	( $designRow['locked'] ?? null ) === true && $designChose === 200 && ( $designAfter['block'] ?? null ) === true && $designBack === 200 && wholeFile( $site, 'frame-header' ) === $headerBefore && wholeWords( $site ) === $wordsBefore );

ninoUser( $site, 'content@example.com', [ '/_admin/builder/manage', '/_admin/builder/content/*' ] );
$stamp = $designRow['stamp'] ?? '';
$content = [ wholeCall( $site, 'builder/framechoose', [ 'template' => 'frame-header', 'key' => 'header-line', 'base' => $stamp ] )[0], wholeCall( $site, 'builder/framerestore', [ 'template' => 'frame-header', 'base' => $stamp ] )[0] ];

check( 'an account that does not design is refused as it was - 403 - and nothing is written', $content === [ 403, 403 ] && wholeFile( $site, 'frame-header' ) === $headerBefore && wholeWords( $site ) === $wordsBefore );

ninoUser( $site, 'lab@example.com', $develop );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nD. Frames that hold no block, and frames that hold one\n";

\Nino\Filesystem::putFileContent( $site, '/templates/frame-header-text.tpl', "<header>Only text</header>\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/frame-header-leer.tpl', "\n" );
[ $textChose ] = wholeCall( $site, 'builder/framechoose', [ 'template' => 'frame-header-text', 'key' => 'header-line', 'base' => wholeRow( $site, 'header-text' )['stamp'] ?? '' ] );
[ $emptyChose ] = wholeCall( $site, 'builder/framechoose', [ 'template' => 'frame-header-leer', 'key' => 'header-line', 'base' => wholeRow( $site, 'header-leer' )['stamp'] ?? '' ] );

check( 'a frame with no component - free text only - and an empty frame are replaced as a whole: 200, and the file is the block',
	$textChose === 200 && str_starts_with( wholeFile( $site, 'frame-header-text' ), '[header-wrap id="header"' ) === true && str_contains( wholeFile( $site, 'frame-header-text' ), 'Only text' ) === false && $emptyChose === 200 && str_starts_with( wholeFile( $site, 'frame-header-leer' ), '[header-wrap id="header"' ) === true );

// a frame that holds a block on its top level has the block replaced and what stands round it stays, as it was
\Nino\Filesystem::putFileContent( $site, '/templates/frame-header-rund.tpl', "<!-- before -->\n[header-wrap id=\"rund\"]\n\t[header-logo]\n[/header-wrap]\n<!-- after -->\n" );
[ $roundChose ] = wholeCall( $site, 'builder/framechoose', [ 'template' => 'frame-header-rund', 'key' => 'header-line', 'base' => wholeRow( $site, 'header-rund' )['stamp'] ?? '' ] );
$round = wholeFile( $site, 'frame-header-rund' );

check( 'a frame that holds a block on its top level has the block replaced as it was: what stands round the block stays where it stood',
	$roundChose === 200 && str_starts_with( $round, "<!-- before -->\n[header-wrap id=\"header\"" ) === true && str_ends_with( $round, "<!-- after -->\n" ) === true );

// a frame that was made of a block by this choice is chosen for a second time
$standard = wholeRow( $site, 'header' );
wholeCall( $site, 'builder/framechoose', [ 'template' => 'frame-header', 'key' => 'header-line', 'base' => $standard['stamp'] ?? '' ] );
[ $second ] = wholeCall( $site, 'builder/framechoose', [ 'template' => 'frame-header', 'key' => 'header-line', 'base' => wholeRow( $site, 'header' )['stamp'] ?? '' ] );

check( 'the header that was made a block by the choice is chosen for a second time: 200, the id of the root is the one it has', $second === 200 && str_starts_with( wholeFile( $site, 'frame-header' ), '[header-wrap id="header"' ) === true );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nE. A block with a picture of its own\n";

if( function_exists( 'imagecreatetruecolor' ) === false ) {

	echo "  note  - gd is not there: the check about the picture of a block is left out\n";
	ninoDone( $site );
}

$image = imagecreatetruecolor( 120, 90 );
imagefill( $image, 0, 0, (int) imagecolorallocate( $image, 200, 30, 30 ) );
ob_start();
imagepng( $image );
$png = (string) ob_get_clean();

@mkdir( $sandbox. '/private/blocks/kopf-bild/text', 0755, true );
@mkdir( $sandbox. '/private/blocks/kopf-bild/images', 0755, true );
file_put_contents( $sandbox. '/private/blocks/kopf-bild/block.tpl', "[header-wrap id=\"header\"]\n\t[section-row]\n\t\t[section-col size=\"auto\"]\n\t\t\t[image ~bild]\n\t\t[/section-col]\n\t[/section-row]\n[/header-wrap]\n" );
file_put_contents( $sandbox. '/private/blocks/kopf-bild/block.json', json_encode( [ 'name' => [ 'en_US' => 'Kopf Bild', 'de_DE' => 'Kopf Bild' ], 'description' => [ 'en_US' => 'Kopf Bild', 'de_DE' => 'Kopf Bild' ], 'category' => 'header', 'rank' => 900, 'images' => [ 'bild' => [ 'placeholder' => '/nino/placeholder/landscape', 'width' => 800, 'height' => 600, 'label' => [ 'en_US' => 'bild', 'de_DE' => 'bild' ] ] ] ], JSON_PRETTY_PRINT ). "\n" );
file_put_contents( $sandbox. '/private/blocks/kopf-bild/text/de_DE.json', "{}\n" );
file_put_contents( $sandbox. '/private/blocks/kopf-bild/text/en_US.json', "{}\n" );
file_put_contents( $sandbox. '/private/blocks/kopf-bild/images/bild.png', $png );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );

\Nino\Filesystem::putFileContent( $site, '/templates/frame-header-frei.tpl', $headerBefore );
\Nino\Filesystem::putFileContent( $site, '/templates/page-frei.tpl', "[frame /templates/frame-header-frei]\n<p>FREI</p>\n[template /templates/html-footer]\n" );
[ $pictured ] = wholeCall( $site, 'builder/framechoose', [ 'template' => 'frame-header-frei', 'key' => 'kopf-bild', 'base' => wholeRow( $site, 'header-frei' )['stamp'] ?? '' ] );
$slot = (array) ( \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/html/images']['/template/frame-header-frei/header/bild'] ?? [] );
preg_match_all( '#<img[^>]*\ssrc="([^"]+)"#', $page( 'page-frei' ), $drawn );

check( 'a block with a picture of its own that takes the place of the free HTML has its picture on the site: the slot has the file made of the picture, the file is there, and a page that draws the header has the image',
	$pictured === 200 && preg_match( '#^template/frame-header-frei/header/bild\.s[0-9a-f]{12}\.800x600\.(?:webp|png|jpg)$#D', (string) ( $slot['filename'] ?? '' ) ) === 1 && is_file( $sandbox. '/public/images/'. $slot['filename'] ) === true
	&& count( $drawn[1] ) === 1 && str_contains( $drawn[1][0], 'template/frame-header-frei/header/bild' ) === true );

// the same block with a picture chosen four times for a frame of free HTML: the first choice is the one the way back undoes, the others change nothing - the free HTML is back after it
\Nino\Filesystem::putFileContent( $site, '/templates/frame-header-viermal.tpl', $headerBefore );
$answers = [];

for( $round = 0; $round < 4; $round++ )
	$answers[] = wholeCall( $site, 'builder/framechoose', [ 'template' => 'frame-header-viermal', 'key' => 'kopf-bild', 'base' => wholeRow( $site, 'header-viermal' )['stamp'] ?? '' ] );

[ $fourBack ] = wholeCall( $site, 'builder/framerestore', [ 'template' => 'frame-header-viermal', 'base' => wholeRow( $site, 'header-viermal' )['stamp'] ?? '' ] );

check( 'a block that is chosen four times in a row for a frame of free HTML changes it once - the others answer changed false - and the way back brings the free HTML back to the byte',
	array_column( $answers, 0 ) === [ 200, 200, 200, 200 ] && array_column( array_column( $answers, 1 ), 'changed' ) === [ true, false, false, false ] && $fourBack === 200 && wholeFile( $site, 'frame-header-viermal' ) === $headerBefore );

ninoDone( $site );

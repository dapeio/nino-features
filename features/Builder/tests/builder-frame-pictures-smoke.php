<?php
declare(strict_types=1);

/**
 *	Nino features
 *	builder-frame-pictures-smoke.php	Contract test for the picture a block has of its own, on the way a block comes in that is left: a new page that begins with a block
 *
 *															A. a new page that begins with a block that has a picture of its own has the picture: a slot, the file; with a block that has none the placeholder
 *															B. a page that is refused after the picture of its block was made leaves no file and no slot
 *
 *	Usage: php features/Builder/tests/builder-frame-pictures-smoke.php
 *				 NINO_ROOT=../nino php features/Builder/tests/builder-frame-pictures-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Builder\Store;

function fpCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => \Nino\Locales::getNativeLocale( $appData ) ];

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** The pictures below public/images of the project, by their path: for "no file is left" */
function fpFiles( array &$appData ): array {

	$dir = ninoSandboxDir( $appData ). '/public/images';
	$list = [];

	if( is_dir( $dir ) === false )
		return $list;

	foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $file )
		if( $file->isFile() === true )
			$list[] = substr( (string) $file, strlen( $dir ) + 1 );

	sort( $list );

	return $list;
}

$site = ninoSandbox( 'frame-pictures' );
$sandbox = ninoSandboxDir( $site );
$site['./nino/filesystem/path'] = $root;
$site['/nino/html/assets'] = [];
$site['/nino/html/navs'] = [ 'main' ];
$site['/nino/modules'] = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Navigation', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Builder' ];
\Nino\Html::init( $site );
\Nino\Features::registerComponents( $site );
\Nino\Modules::callModules( $site, 'init' );

if( function_exists( 'imagecreatetruecolor' ) === false ) {

	echo "  note  - gd is not there: the checks about the pictures of a block are left out\n";
	ninoDone( $site );
}

$picture = static function( int $red ): string {

	$image = imagecreatetruecolor( 120, 90 );
	imagefill( $image, 0, 0, (int) imagecolorallocate( $image, $red, 30, 30 ) );
	ob_start();
	imagepng( $image );

	return (string) ob_get_clean();
};

$put = static function( array &$site, string $name, string $source ): void { \Nino\Filesystem::putFileContent( $site, '/templates/'. $name. '.tpl', $source ); };
$head = "[header-wrap id=\"header\"]\n\t[header-logo]\n[/header-wrap]\n";

$put( $site, 'html-header', "<!doctype html>\n<html><body>\n[[header]]\n<main>\n" );
$put( $site, 'html-footer', "</main>\n[[footer]]\n</body></html>\n" );
$put( $site, 'frame-header', $head );
$put( $site, 'frame-footer', "[footer-wrap id=\"footer\"]\n[/footer-wrap]\n" );
$put( $site, 'page-home', "<!-- nino:template-name Home -->\n[template /templates/html-header]\n[template /templates/html-footer]\n" );
\Nino\Filesystem::putFileContent( $site, '/text/de_DE.php', [ '[[/template/frame-header/header/button]]' => 'Kontakt' ] );
\Nino\Filesystem::putFileContent( $site, '/text/en_US.php', [ '[[/template/frame-header/header/button]]' => 'Contact' ] );
$site['/nino/http/routes'] = [ 'GET://home' => [ 'uri' => '/home', 'body' => '[template /templates/page-home]' ] ];
\Nino\Filesystem::putFileContent( $site, '/config.php', [ '/nino/html/navs' => [ 'main' ], '/nino/http/routes' => $site['/nino/http/routes'] ] );

// A block of the project that has a picture of its own, as a block of the project is on disk: its tree, its words, its place for a picture and the picture
$made = [
	'seite-bild'	=> [ 'content', "[section-wrap id=\"galerie\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[image ~bild]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n" ],
];

foreach( $made as $key => [ $category, $tpl ] ) {

	@mkdir( $sandbox. '/private/blocks/'. $key. '/text', 0755, true );
	@mkdir( $sandbox. '/private/blocks/'. $key. '/images', 0755, true );
	file_put_contents( $sandbox. '/private/blocks/'. $key. '/block.tpl', $tpl );
	file_put_contents( $sandbox. '/private/blocks/'. $key. '/block.json', json_encode( [ 'name' => [ 'en_US' => $key, 'de_DE' => $key ], 'description' => [ 'en_US' => $key, 'de_DE' => $key ], 'category' => $category, 'rank' => 900, 'images' => [ 'bild' => [ 'placeholder' => '/nino/placeholder/landscape', 'width' => 800, 'height' => 600, 'label' => [ 'en_US' => 'bild', 'de_DE' => 'bild' ] ] ] ], JSON_PRETTY_PRINT ). "\n" );
	file_put_contents( $sandbox. '/private/blocks/'. $key. '/text/de_DE.json', "{}\n" );
	file_put_contents( $sandbox. '/private/blocks/'. $key. '/text/en_US.json', "{}\n" );
	file_put_contents( $sandbox. '/private/blocks/'. $key. '/images/bild.png', $picture( 200 ) );
}

\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
ninoUser( $site, 'lab@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
$slotOf = static fn( string $template, string $id = 'header' ): array => (array) ( \Nino\Filesystem::getFileContent( $GLOBALS['site'], '/config.php', [] )['/nino/html/images']['/template/'. $template. '/'. $id. '/bild'] ?? [] );
$real = static fn( array $slot ): bool => is_string( $slot['filename'] ?? null ) === true && is_file( $GLOBALS['sandbox']. '/public/images/'. $slot['filename'] ) === true;

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nA. A new page\n";

$page = [ 'names' => [ 'de_DE' => 'Galerie', 'en_US' => 'Gallery' ], 'addresses' => [ 'de_DE' => '/galerie', 'en_US' => '/gallery' ], 'navs' => [ 'main' ] ];
[ $pageStatus ] = fpCall( $site, 'builder/create', $page + [ 'block' => 'seite-bild' ] );
$pageSlot = $slotOf( 'page-galerie', 'galerie' );
[ $plainPageStatus ] = fpCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Held', 'en_US' => 'Hero' ], 'addresses' => [ 'de_DE' => '/held', 'en_US' => '/hero' ], 'navs' => [ 'main' ], 'block' => 'hero-full' ] );
$heroSlot = (array) ( \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/html/images']['/template/page-held/hero/background'] ?? [] );

check( 'a page that begins with a block that has a picture of its own has the picture: the slot has the file made of it, which is there',
	$pageStatus === 200 && preg_match( '#^template/page-galerie/galerie/bild\.s[0-9a-f]{12}\.800x600\.(?:webp|png|jpg)$#D', (string) ( $pageSlot['filename'] ?? '' ) ) === 1 && $real( $pageSlot ) === true );

check( 'a page that begins with a block of the catalogue that has none has the placeholder as it did: the file of the slot\'s name',
	$plainPageStatus === 200 && ( $heroSlot['filename'] ?? '' ) === 'template/page-held/hero/background.svg' && $real( $heroSlot ) === true );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nB. A page that is refused\n";

// a page that is refused after the picture of its block was made leaves no file and no slot: the words of the block cannot be written - a folder stands where the file of the words of a language
// is - and the page is refused with the picture staged
@mkdir( $sandbox. '/private/blocks/seite-text/text', 0755, true );
@mkdir( $sandbox. '/private/blocks/seite-text/images', 0755, true );
file_put_contents( $sandbox. '/private/blocks/seite-text/block.tpl', "[section-wrap id=\"wort\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[image ~bild]\n\t\t\t[text ~absatz]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n" );
file_put_contents( $sandbox. '/private/blocks/seite-text/block.json', (string) file_get_contents( $sandbox. '/private/blocks/seite-bild/block.json' ) );
file_put_contents( $sandbox. '/private/blocks/seite-text/text/de_DE.json', "{\"absatz\": \"Hallo\"}\n" );
file_put_contents( $sandbox. '/private/blocks/seite-text/text/en_US.json', "{\"absatz\": \"Hello\"}\n" );
file_put_contents( $sandbox. '/private/blocks/seite-text/images/bild.png', $picture( 90 ) );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
$wordsFile = $sandbox. '/private/text/de_DE.php';
rename( $wordsFile, $wordsFile. '.kept' );
mkdir( $wordsFile );
$filesBefore = fpFiles( $site );
$routesBefore = \Nino\Filesystem::getFileContent( $site, '/config.php', [] );
[ $refusedPage ] = fpCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Wort', 'en_US' => 'Word' ], 'addresses' => [ 'de_DE' => '/wort', 'en_US' => '/word' ], 'navs' => [ 'main' ], 'block' => 'seite-text' ] );
$routesAfter = \Nino\Filesystem::getFileContent( $site, '/config.php', [] );
rmdir( $wordsFile );
rename( $wordsFile. '.kept', $wordsFile );

check( 'a page that is refused after the picture of its block was made - the words cannot be written - leaves nothing of it: no file below public/images, no slot, no template',
	$refusedPage === 500 && fpFiles( $site ) === $filesBefore && ( $routesAfter['/nino/html/images'] ?? [] ) === ( $routesBefore['/nino/html/images'] ?? [] ) && is_file( $sandbox. '/private/templates/page-wort.tpl' ) === false );

ninoDone( $site );

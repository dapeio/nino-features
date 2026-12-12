<?php
declare(strict_types=1);

/**
 *	Nino features
 *	builder-frame-pictures-smoke.php	Contract test for the picture a block has of its own, on every way a block comes in: a new header or footer, a block chosen for a frame, a new page
 *
 *															A. a header and a footer made of a block that has a picture of its own have the picture: a slot, the file, the public page draws it
 *															B. a block chosen for a frame that has the place already replaces it, and the way back brings the old picture back
 *															C. a new page that begins with a block has the picture of the block, and with a block that has none the placeholder
 *															D. a frame that is refused leaves no file and no slot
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

/** The row of a frame in the list of the frames */
function fpRow( array &$appData, string $key ): array {

	[ , $list ] = fpCall( $appData, 'builder/frame-list' );

	return (array) ( array_column( $list['frames'] ?? [], null, 'key' )[$key] ?? [] );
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

/** The pictures a page draws that has the two frames, as the address of each and whether the file behind it is there */
function fpDrawn( array &$appData, string $head, string $foot ): array {

	\Nino\Filesystem::putFileContent( $appData, '/templates/page-zeigt-'. $head. '.tpl', "[frame /templates/". $head. "]\n<p>PAGE</p>\n[frame /templates/". $foot. "]\n" );
	// A frame that was drawn is kept for the length of a request: a page that is drawn after a change is drawn as a new request draws it
	unset( $appData['./nino/html/cache'] );
	$html = \Nino\Html::renderSource( $appData, '[template /templates/page-zeigt-'. $head. ']' );
	preg_match_all( '#<img[^>]*\ssrc="([^"]+)"#', $html, $found );
	$out = [];

	foreach( $found[1] as $src )
		$out[$src] = is_file( ninoSandboxDir( $appData ). preg_replace( '#^/public/#', '/public/', (string) parse_url( $src, PHP_URL_PATH ) ) );

	return $out;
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

// A header and a footer of the project that have a picture of their own, as a block of the project is on disk: its tree, its words, its place for a picture and the picture
$made = [
	'kopf-bild'		=> [ 'header', "[header-wrap id=\"header\"]\n\t[section-row]\n\t\t[section-col size=\"auto\"]\n\t\t\t[image ~bild]\n\t\t[/section-col]\n\t[/section-row]\n[/header-wrap]\n" ],
	'fuss-bild'		=> [ 'footer', "[footer-wrap id=\"footer\"]\n\t[section-row]\n\t\t[section-col size=\"auto\"]\n\t\t\t[image ~bild]\n\t\t[/section-col]\n\t[/section-row]\n[/footer-wrap]\n" ],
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
ninoUser( $site, 'lab@example.com', [ \Nino\Modules\Builder::DEVELOP, '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
$names = [ 'de_DE' => 'Bildkopf', 'en_US' => 'Picture head' ];
$slotOf = static fn( string $template, string $id = 'header' ): array => (array) ( \Nino\Filesystem::getFileContent( $GLOBALS['site'], '/config.php', [] )['/nino/html/images']['/template/'. $template. '/'. $id. '/bild'] ?? [] );
$real = static fn( array $slot ): bool => is_string( $slot['filename'] ?? null ) === true && is_file( $GLOBALS['sandbox']. '/public/images/'. $slot['filename'] ) === true;

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nA. A new header and a new footer\n";

[ $headStatus, $headMade ] = fpCall( $site, 'builder/frame-create', [ 'side' => 'header', 'word' => 'bildkopf', 'name' => $names, 'block' => 'kopf-bild' ] );
$headSlot = $slotOf( 'frame-header-bildkopf' );

[ $footStatus ] = fpCall( $site, 'builder/frame-create', [ 'side' => 'footer', 'word' => 'bildfuss', 'name' => [ 'de_DE' => 'Bildfuss', 'en_US' => 'Picture foot' ], 'block' => 'fuss-bild' ] );
$footSlot = $slotOf( 'frame-footer-bildfuss', 'footer' );
$drawn = fpDrawn( $site, 'frame-header-bildkopf', 'frame-footer-bildfuss' );

check( 'a header that is made of a block that has a picture of its own has the picture: the place is a slot of the frame with the file that was made of the picture of the block, in the size of the place, and the file is there',
	$headStatus === 200 && ( $headMade['key'] ?? '' ) === 'header-bildkopf' && preg_match( '#^template/frame-header-bildkopf/header/bild\.s[0-9a-f]{12}\.800x600\.(?:webp|png|jpg)$#D', (string) ( $headSlot['filename'] ?? '' ) ) === 1 && $real( $headSlot ) === true && ( $headSlot['width'] ?? 0 ) === 800 );

check( 'a footer that is made of a block that has a picture of its own has the picture as well',
	$footStatus === 200 && preg_match( '#^template/frame-footer-bildfuss/footer/bild\.s[0-9a-f]{12}\.800x600\.(?:webp|png|jpg)$#D', (string) ( $footSlot['filename'] ?? '' ) ) === 1 && $real( $footSlot ) === true );

check( 'a page that has the new header and the new footer draws the picture of each block: an image with the address of the file, and the file is there',
	count( array_filter( array_keys( $drawn ), static fn( string $src ): bool => str_contains( $src, 'frame-header-bildkopf/header/bild' ) ) ) === 1 && count( array_filter( array_keys( $drawn ), static fn( string $src ): bool => str_contains( $src, 'frame-footer-bildfuss/footer/bild' ) ) ) === 1 && in_array( false, $drawn, true ) === false );

// a block of a header that has none of its own: the placeholder of the kernel, as the page has it
unlink( $sandbox. '/private/blocks/kopf-bild/images/bild.png' );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
[ $plainStatus ] = fpCall( $site, 'builder/frame-create', [ 'side' => 'header', 'word' => 'ohnebild', 'name' => 'Ohne Bild', 'block' => 'kopf-bild' ] );
$plainSlot = $slotOf( 'frame-header-ohnebild' );

check( 'a header that is made of a block that has no picture of its own for the place has the placeholder of the kernel: a file of the slot\'s name, which is there',
	$plainStatus === 200 && ( $plainSlot['filename'] ?? '' ) === 'template/frame-header-ohnebild/header/bild.svg' && $real( $plainSlot ) === true );

file_put_contents( $sandbox. '/private/blocks/kopf-bild/images/bild.png', $picture( 200 ) );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nB. A block that is chosen for a frame\n";

// A frame of a block that has the id of the block's root: the standard case - the root of every header of the catalogue is "header"
[ , $list ] = fpCall( $site, 'builder/frame-list' );
$row = array_column( $list['frames'] ?? [], null, 'key' )['header'] ?? [];
[ , $listLine ] = fpCall( $site, 'builder/frame-create', [ 'side' => 'header', 'word' => 'zeile', 'name' => 'Zeile', 'block' => 'header-line' ] );
[ , $list ] = fpCall( $site, 'builder/frame-list' );
$base = (string) ( array_column( $list['frames'] ?? [], null, 'key' )['header-zeile']['stamp'] ?? '' );
[ $chose ] = fpCall( $site, 'builder/framechoose', [ 'template' => 'frame-header-zeile', 'key' => 'kopf-bild', 'base' => $base ] );
$first = $slotOf( 'frame-header-zeile' );

check( 'a block with a picture of its own that is chosen for a frame whose root has the id of the block - the case of every header - gives the frame the picture: the slot has the file, which is there, where it had no file before',
	$chose === 200 && preg_match( '#^template/frame-header-zeile/header/bild\.s[0-9a-f]{12}\.800x600\.(?:webp|png|jpg)$#D', (string) ( $first['filename'] ?? '' ) ) === 1 && $real( $first ) === true );

// the same block chosen a second time changes nothing: the answer says so, no file is made, and the last state - the frame before the first choice - is left as it is
$kept = Store::previous( $site, 'frame-header-zeile' );
$beforeFiles = fpFiles( $site );
$stampThen = (string) ( fpRow( $site, 'header-zeile' )['stamp'] ?? '' );
[ $sameStatus, $sameBody ] = fpCall( $site, 'builder/framechoose', [ 'template' => 'frame-header-zeile', 'key' => 'kopf-bild', 'base' => $stampThen ] );

check( 'the same block chosen a second time for the frame is no change - 200 with changed false - the files below public/images are the same and the last state is the one the first choice kept',
	$sameStatus === 200 && ( $sameBody['changed'] ?? null ) === false && fpFiles( $site ) === $beforeFiles && Store::previous( $site, 'frame-header-zeile' ) === $kept && ( $kept['saved'] ?? 0 ) > 0 );

// the block has a second picture, and is chosen once more for the frame that has the place: the place is replaced
file_put_contents( $sandbox. '/private/blocks/kopf-bild/images/bild.png', $picture( 30 ) );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
[ , $list ] = fpCall( $site, 'builder/frame-list' );
$base = (string) ( array_column( $list['frames'] ?? [], null, 'key' )['header-zeile']['stamp'] ?? '' );
[ $twice ] = fpCall( $site, 'builder/framechoose', [ 'template' => 'frame-header-zeile', 'key' => 'kopf-bild', 'base' => $base ] );
$second = $slotOf( 'frame-header-zeile' );

check( 'a block that is chosen for a frame that has the place already replaces it: the slot has the file of the picture the block has at that time, and not the one the frame had',
	$twice === 200 && ( $second['filename'] ?? '' ) !== ( $first['filename'] ?? '' ) && $real( $second ) === true && $real( $first ) === true );

[ , $list ] = fpCall( $site, 'builder/frame-list' );
$row = array_column( $list['frames'] ?? [], null, 'key' )['header-zeile'] ?? [];
[ $back ] = fpCall( $site, 'builder/framerestore', [ 'template' => 'frame-header-zeile', 'base' => (string) ( $row['stamp'] ?? '' ) ] );
$restored = $slotOf( 'frame-header-zeile' );

check( 'the way back of the list brings the old place back with the old picture: the slot is the first one back, and its file is there',
	$back === 200 && ( $restored['filename'] ?? '' ) === ( $first['filename'] ?? '-' ) && $real( $restored ) === true );

// a block that has no picture of its own for the place gives the frame the placeholder of the kernel, in a file of the slot's name
unlink( $sandbox. '/private/blocks/kopf-bild/images/bild.png' );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
[ , $list ] = fpCall( $site, 'builder/frame-list' );
[ $bare ] = fpCall( $site, 'builder/framechoose', [ 'template' => 'frame-header-zeile', 'key' => 'kopf-bild', 'base' => (string) ( array_column( $list['frames'] ?? [], null, 'key' )['header-zeile']['stamp'] ?? '' ) ] );
$placeholder = $slotOf( 'frame-header-zeile' );

check( 'a block that has no picture of its own for the place and is chosen for a frame gives it the placeholder of the kernel: a file of the slot\'s name, which is there',
	$bare === 200 && ( $placeholder['filename'] ?? '' ) === 'template/frame-header-zeile/header/bild.svg' && $real( $placeholder ) === true );

// the editor of the frame replaces the block of the frame by another, under the id the frame has - the fifth way a block comes in - and the picture of the block comes with it
file_put_contents( $sandbox. '/private/blocks/kopf-bild/images/bild.png', $picture( 200 ) );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
fpCall( $site, 'builder/frame-create', [ 'side' => 'header', 'word' => 'editor', 'name' => 'Editor', 'block' => 'header-line' ] );
[ , $opened ] = fpCall( $site, 'builder/frame-open', [ 'template' => 'frame-header-editor' ] );
[ , $chosenBlock ] = fpCall( $site, 'builder/frame-block', [ 'template' => 'frame-header-editor', 'key' => 'kopf-bild' ] );
$edited = [ $chosenBlock['tree'][0], [ 't' => "\n" ] ];
[ $editorStatus ] = fpCall( $site, 'builder/frame-save', [ 'template' => 'frame-header-editor', 'tree' => $edited, 'texts' => [], 'inserted' => [ (string) $chosenBlock['id'] => 'kopf-bild' ], 'base' => $opened['stamp'] ] );
$editorSlot = $slotOf( 'frame-header-editor' );
$editorDrawn = fpDrawn( $site, 'frame-header-editor', 'frame-footer' );

check( 'the editor of a frame that replaces the block of the frame by a block with a picture of its own gives the frame the picture: the slot has the file made of it, the file is there, and a page that has the frame draws the image',
	$editorStatus === 200 && preg_match( '#^template/frame-header-editor/header/bild\.s[0-9a-f]{12}\.800x600\.(?:webp|png|jpg)$#D', (string) ( $editorSlot['filename'] ?? '' ) ) === 1 && $real( $editorSlot ) === true
	&& count( array_filter( array_keys( $editorDrawn ), static fn( string $src ): bool => str_contains( $src, 'frame-header-editor/header/bild' ) ) ) === 1 && in_array( false, $editorDrawn, true ) === false );

// the editor of a frame replaces the block by the same block: it is no replacement, and the picture a person gave the place stays
fpCall( $site, 'builder/frame-create', [ 'side' => 'header', 'word' => 'person', 'name' => 'Person', 'block' => 'kopf-bild' ] );
$bytes = $picture( 20 );
$tmp = (string) tempnam( sys_get_temp_dir(), 'nino-up-' );
file_put_contents( $tmp, $bytes );
$_FILES['file'] = [ 'name' => 'a.png', 'type' => 'image/png', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen( $bytes ) ];
$placeUri = '/template/frame-header-person/header/bild';
[ $uploadStatus, $uploaded ] = fpCall( $site, 'builder/frame-upload', [ 'template' => 'frame-header-person', 'uri' => $placeUri, 'width' => 800, 'height' => 600 ] );
unset( $_FILES['file'] );
[ , $personOpen ] = fpCall( $site, 'builder/frame-open', [ 'template' => 'frame-header-person' ] );
[ $givenStatus ] = fpCall( $site, 'builder/frame-save', [ 'template' => 'frame-header-person', 'tree' => $personOpen['tree'], 'texts' => [], 'pictures' => [ $placeUri => [ 'label' => 'bild', 'width' => 800, 'height' => 600, 'file' => (string) ( $uploaded['file'] ?? '' ) ] ], 'base' => $personOpen['stamp'] ] );
$given = $slotOf( 'frame-header-person' );
[ , $personOpen ] = fpCall( $site, 'builder/frame-open', [ 'template' => 'frame-header-person' ] );
[ , $sameBlock ] = fpCall( $site, 'builder/frame-block', [ 'template' => 'frame-header-person', 'key' => 'kopf-bild' ] );
[ $sameStatus ] = fpCall( $site, 'builder/frame-save', [ 'template' => 'frame-header-person', 'tree' => [ $sameBlock['tree'][0], [ 't' => "\n" ] ], 'texts' => [], 'inserted' => [ (string) $sameBlock['id'] => 'kopf-bild' ], 'base' => $personOpen['stamp'] ] );
$kept = $slotOf( 'frame-header-person' );
$keptDrawn = fpDrawn( $site, 'frame-header-person', 'frame-footer' );

check( 'a frame whose block is replaced by the same block in its editor keeps the picture a person gave the place: the slot has the file the person made, which is there, and the page that has the frame draws it',
	$uploadStatus === 200 && $givenStatus === 200 && ( $given['filename'] ?? '' ) === ( $uploaded['file'] ?? '-' ) && $sameStatus === 200 && ( $kept['filename'] ?? '' ) === ( $uploaded['file'] ?? '-' ) && $real( $kept ) === true
	&& count( array_filter( array_keys( $keptDrawn ), static fn( string $src ): bool => str_contains( $src, (string) $uploaded['file'] ) ) ) === 1 );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nC. A new page\n";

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
echo "\nD. A frame that is refused\n";

// the template of the frame cannot be written - a folder stands where its file would - and the frame is refused after the picture was made: no file is left, no slot, no word
mkdir( $sandbox. '/private/templates/frame-header-blockiert.tpl' );
$before = fpFiles( $site );
$slotsBefore = \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/html/images'] ?? [];
[ $refused ] = fpCall( $site, 'builder/frame-create', [ 'side' => 'header', 'word' => 'blockiert', 'name' => 'Blockiert', 'block' => 'kopf-bild' ] );
$after = fpFiles( $site );
$slotsAfter = \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/html/images'] ?? [];
rmdir( $sandbox. '/private/templates/frame-header-blockiert.tpl' );

check( 'a frame that is refused after its picture was made leaves nothing of it: the answer is 500, no file is below public/images that was not there, and no slot of the frame is in the project',
	$refused === 500 && $after === $before && $slotsAfter === $slotsBefore );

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

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nC. A variant of the block of a frame\n";

// A header of the project with a variant that reads the same place for a picture: the picture a person gave the frame stays where the variant is put in place of the form of block.tpl - the root is
// not a new block, and its slot is not made anew. The request carries no word and no slot: nothing in it hides what the server does with the slot
$tplOf = static fn( string $attributes ): string => "[header-wrap id=\"header\"". $attributes. "]\n\t[section-row]\n\t\t[section-col size=\"auto\"]\n\t\t\t[image ~bild]\n\t\t[/section-col]\n\t[/section-row]\n[/header-wrap]\n";
@mkdir( $sandbox. '/private/blocks/kopf-var/text', 0755, true );
@mkdir( $sandbox. '/private/blocks/kopf-var/images', 0755, true );
@mkdir( $sandbox. '/private/blocks/kopf-var/variants', 0755, true );
file_put_contents( $sandbox. '/private/blocks/kopf-var/block.tpl', $tplOf( '' ) );
file_put_contents( $sandbox. '/private/blocks/kopf-var/variants/schmal.tpl', $tplOf( ' sticky' ) );
file_put_contents( $sandbox. '/private/blocks/kopf-var/block.json', json_encode( [ 'name' => [ 'en_US' => 'Var head', 'de_DE' => 'Var Kopf' ], 'description' => [ 'en_US' => 'Var head', 'de_DE' => 'Var Kopf' ], 'category' => 'header', 'rank' => 900, 'images' => [ 'bild' => [ 'placeholder' => '/nino/placeholder/landscape', 'width' => 800, 'height' => 600, 'label' => [ 'en_US' => 'bild', 'de_DE' => 'bild' ] ] ],
	'label' => [ 'en_US' => 'Plain', 'de_DE' => 'Schlicht' ], 'variants' => [ 'schmal' => [ 'label' => [ 'en_US' => 'Narrow', 'de_DE' => 'Schmal' ] ] ] ], JSON_PRETTY_PRINT ). "\n" );
file_put_contents( $sandbox. '/private/blocks/kopf-var/text/de_DE.json', "{}\n" );
file_put_contents( $sandbox. '/private/blocks/kopf-var/text/en_US.json', "{}\n" );
file_put_contents( $sandbox. '/private/blocks/kopf-var/images/bild.png', $picture( 200 ) );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
ninoUser( $site, 'lab@example.com', [ \Nino\Modules\Builder::DEVELOP, '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
[ , $frameList ] = fpCall( $site, 'builder/frame-list' );
$chosenBase = (string) ( array_column( $frameList['frames'] ?? [], null, 'key' )['header']['stamp'] ?? '' );
[ $chosenVar ] = fpCall( $site, 'builder/framechoose', [ 'template' => 'frame-header', 'key' => 'kopf-var', 'base' => $chosenBase ] );
$given = $picture( 60 );
$ownFile = \Nino\Modules\Builder\Pictures::stage( $site, '/template/frame-header/header/bild', $given, 800, 600 );
\Nino\Images::putSlot( $site, '/template/frame-header/header/bild', [ 'label' => 'bild', 'width' => 800, 'height' => 600, 'filename' => $ownFile ] );
$before = $slotOf( 'frame-header' );
[ , $opened ] = fpCall( $site, 'builder/frame-open', [ 'template' => 'frame-header' ] );
$rootAt = (string) array_key_first( array_filter( $opened['tree'], static fn( array $node ): bool => isset( $node['n'] ) === true ) );
[ $switchStatus, $switched ] = fpCall( $site, 'builder/frame-variant', [ 'template' => 'frame-header', 'tree' => $opened['tree'], 'at' => $rootAt, 'name' => 'schmal', 'texts' => [], 'slots' => [], 'pictures' => [] ] );
$treeNarrow = $opened['tree'];
$treeNarrow[(int) $rootAt] = $switched['node'] ?? [];
[ $narrowStatus ] = fpCall( $site, 'builder/frame-save', [ 'template' => 'frame-header', 'tree' => $treeNarrow, 'texts' => [], 'inserted' => [ 'header' => 'kopf-var/schmal' ], 'base' => $opened['stamp'] ] );
$after = $slotOf( 'frame-header' );
$narrowRoot = '[header-wrap id="header" block="kopf-var" variant="schmal" sticky]';

check( 'a frame whose block is put in as another variant keeps the picture it was given: the slot has the file it had, and that file is not the picture of the block - the root is put in place and no new block - and the frame carries the marks of the variant',
	$chosenVar === 200 && $ownFile !== false && ( $before['filename'] ?? '' ) === $ownFile && $switchStatus === 200 && $narrowStatus === 200 && ( $after['filename'] ?? '' ) === $ownFile && $real( $after ) === true
	&& str_contains( (string) file_get_contents( $sandbox. '/private/templates/frame-header.tpl' ), $narrowRoot ) === true );

// the frames of the head and the foot hide no form: a variant that block.json hides is listed with the others and is a form the frame is switched to
file_put_contents( $sandbox. '/private/blocks/kopf-var/block.json', json_encode( [ 'name' => [ 'en_US' => 'Var head', 'de_DE' => 'Var Kopf' ], 'description' => [ 'en_US' => 'Var head', 'de_DE' => 'Var Kopf' ], 'category' => 'header', 'rank' => 900, 'images' => [ 'bild' => [ 'placeholder' => '/nino/placeholder/landscape', 'width' => 800, 'height' => 600, 'label' => [ 'en_US' => 'Picture', 'de_DE' => 'Bild' ] ] ],
	'label' => [ 'en_US' => 'Plain', 'de_DE' => 'Schlicht' ], 'variants' => [ 'schmal' => [ 'label' => [ 'en_US' => 'Narrow', 'de_DE' => 'Schmal' ], 'hidden' => true ] ] ], JSON_PRETTY_PRINT ). "\n" );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
[ $hiddenStatus ] = fpCall( $site, 'builder/frame-variant', [ 'template' => 'frame-header', 'tree' => $opened['tree'], 'at' => $rootAt, 'name' => 'schmal', 'texts' => [], 'slots' => [], 'pictures' => [] ] );
[ , $hiddenOpen ] = fpCall( $site, 'builder/frame-open', [ 'template' => 'frame-header' ] );
[ , $hiddenBlocks ] = fpCall( $site, 'builder/frame-blocks', [ 'template' => 'frame-header' ] );
$hiddenForms = array_column( $hiddenBlocks['blocks'] ?? [], 'variants', 'key' )['kopf-var'] ?? [];

check( 'a frame is switched to a variant that block.json hides, 200, and the frame blocks list it',
	$hiddenStatus === 200 && array_column( $hiddenForms, 0 ) === [ '', 'schmal' ] && is_array( $hiddenOpen ) === true );

// a frame lists the forms of its block as block.json has them - the standard form is not put first - and its bar lists a hidden form beside the others
file_put_contents( $sandbox. '/private/blocks/kopf-var/variants/breit.tpl', $tplOf( ' sticky' ) );
file_put_contents( $sandbox. '/private/blocks/kopf-var/block.json', json_encode( [ 'name' => [ 'en_US' => 'Var head', 'de_DE' => 'Var Kopf' ], 'description' => [ 'en_US' => 'Var head', 'de_DE' => 'Var Kopf' ], 'category' => 'header', 'rank' => 900, 'images' => [ 'bild' => [ 'placeholder' => '/nino/placeholder/landscape', 'width' => 800, 'height' => 600, 'label' => [ 'en_US' => 'Picture', 'de_DE' => 'Bild' ] ] ],
	'label' => [ 'en_US' => 'Plain', 'de_DE' => 'Schlicht' ], 'standard' => 'schmal', 'variants' => [ 'schmal' => [ 'label' => [ 'en_US' => 'Narrow', 'de_DE' => 'Schmal' ] ], 'breit' => [ 'label' => [ 'en_US' => 'Wide', 'de_DE' => 'Breit' ], 'hidden' => true ] ] ], JSON_PRETTY_PRINT ). "\n" );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
[ , $orderBlocks ] = fpCall( $site, 'builder/frame-blocks', [ 'template' => 'frame-header' ] );
[ , $orderChoices ] = fpCall( $site, 'builder/framechoices', [ 'template' => 'frame-header' ] );
[ , $orderOpen ] = fpCall( $site, 'builder/frame-open', [ 'template' => 'frame-header' ] );
$orderOf = static fn( array $answer ): array => array_column( array_column( $answer['blocks'] ?? [], 'variants', 'key' )['kopf-var'] ?? [], 0 );
$barOf = array_column( array_filter( $orderOpen['variants'] ?? [], static fn( array $entry ): bool => ( $entry['key'] ?? '' ) === 'kopf-var' ), 'items' )[0] ?? [];

check( 'the lists of the frames keep the order of block.json, the standard form not first, and the bar of a frame lists the hidden form',
	$orderOf( $orderBlocks ) === [ '', 'schmal', 'breit' ] && $orderOf( $orderChoices ) === [ '', 'schmal', 'breit' ] && array_column( $barOf, 0 ) === [ '', 'schmal', 'breit' ] );

ninoDone( $site );

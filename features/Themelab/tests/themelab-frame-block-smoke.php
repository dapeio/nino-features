<?php
declare(strict_types=1);

/**
 *	Nino features
 *	themelab-frame-block-smoke.php	Contract test for the blocks of a header and of a footer among the blocks of Themelab - listed like the blocks of a page, worked on where they are the project's:
 *
 *												E. the block among the blocks of the project: listed - the own ones, and the ones of a theme and of the features, which are only looked at -, copied, its details changed,
 *												   taken away, handed out in a package and taken in by a second site; its picture is drawn like the picture of a block of a page
 *												F. a header and a footer begin here: the blocks of Basis and of the project copied, a new one made from the dialog of a new block, offered to the frame of its side, and what a request may not ask
 *
 *	Usage: php features/Themelab/tests/themelab-frame-block-smoke.php
 *				 NINO_ROOT=../nino php features/Themelab/tests/themelab-frame-block-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

function fbCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => \Nino\Locales::getNativeLocale( $appData ) ];

	return ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );
}

function fbFile( string $path ): string {
	return is_file( $path ) === true ? (string) file_get_contents( $path ) : '';
}

/** What the project keeps, by name and hash: for "nothing else is written" */
function fbSnapshot( array &$appData ): array {

	$dir = ninoSandboxDir( $appData );
	$list = [];

	foreach( [ 'private/templates', 'private/text', 'private/blocks', 'private/data/builder' ] as $sub ) {

		if( is_dir( $dir. '/'. $sub ) === false )
			continue;

		foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir. '/'. $sub, FilesystemIterator::SKIP_DOTS ) ) as $file )
			if( $file->isFile() === true )
				$list[substr( (string) $file, strlen( $dir ) )] = hash_file( 'sha256', (string) $file );
	}

	return $list;
}

/** A frame as the kernel reads it, written the one way: the markup and the words under the frame's template, for comparing */
function fbShape( array &$appData, string $template ): array {

	$dir = ninoSandboxDir( $appData );
	$nodes = \Nino\Modules\Builder\Tree::read( $appData, fbFile( $dir. '/private/templates/'. $template. '.tpl' ) );
	$words = [];

	foreach( [ 'de_DE', 'en_US' ] as $locale ) {

		$fills = is_file( $dir. '/private/text/'. $locale. '.php' ) === true ? (array) ( include $dir. '/private/text/'. $locale. '.php' ) : [];

		foreach( $fills as $key => $text )
			if( str_starts_with( (string) $key, '[[/template/'. $template. '/' ) === true )
				$words[$locale][substr( (string) $key, strlen( '[[/template/'. $template ) )] = $text;

		ksort( $words[$locale] );
	}

	return [ \Nino\Markup::write( $nodes, \Nino\Components::containers( $appData ) ), $words ];
}

$site = ninoSandbox( 'themelab-frame-block' );
$sandbox = ninoSandboxDir( $site );
$site['./nino/filesystem/path'] = $root;
$site['/nino/html/assets'] = [];
$site['/nino/html/navs'] = [ 'main' ];
$site['/nino/modules'] = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Navigation', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Collections', '\\Nino\\Modules\\Builder', '\\Nino\\Modules\\Themelab' ];
\Nino\Html::init( $site );
\Nino\Features::registerComponents( $site );
\Nino\Modules::callModules( $site, 'init' );

$header = "[header-wrap id=\"header\" sticky]\n\t[header-logo]\n\t[header-nav menu=\"main\"]\n\t[header-actions]\n\t\t[button ~button href=\"page:/contact\" size=\"s\"]\n\t[/header-actions]\n[/header-wrap]\n";
\Nino\Filesystem::putFileContent( $site, '/templates/html-header.tpl', "<header>head</header>\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/frame-header.tpl', $header );
\Nino\Filesystem::putFileContent( $site, '/templates/frame-footer.tpl', "[footer-wrap id=\"footer\"]\n[/footer-wrap]\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/page-home.tpl', "<!-- nino:template-name Home -->\n[template /templates/html-header]\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/page-contact.tpl', "<!-- nino:template-name Contact -->\n[template /templates/html-header]\n" );
\Nino\Filesystem::putFileContent( $site, '/text/de_DE.php', [ '[[/template/frame-header/header/button]]' => 'Schreib uns' ] );
\Nino\Filesystem::putFileContent( $site, '/text/en_US.php', [ '[[/template/frame-header/header/button]]' => 'Write to us' ] );
\Nino\Filesystem::putFileContent( $site, '/config.php', [ '/nino/html/navs' => [ 'main' ] ] );
$site['/nino/http/routes'] = [ 'GET://home' => [ 'uri' => '/home', 'body' => '[template /templates/page-home]' ], 'GET://contact' => [ 'uri' => '/contact', 'body' => '[template /templates/page-contact]' ] ];

ninoUser( $site, 'lab@example.com', [ \Nino\Modules\Themelab::PERM, '/_admin/builder/manage', '/_admin/builder/design/*' ] );
$names = [ 'de_DE' => 'Mein Kopf', 'en_US' => 'My head' ];
$about = [ 'de_DE' => 'Kopf der Website', 'en_US' => 'Head of the site' ];


// the block of a header the project has of its own: the frame kept as a block
[ $status, $made ] = fbCall( $site, 'builder/keep', [ 'template' => 'frame-header', 'key' => 'mein-kopf', 'name' => $names, 'description' => $about ] );
[ , $madeFoot ] = fbCall( $site, 'builder/keep', [ 'template' => 'frame-footer', 'key' => 'mein-fuss', 'name' => [ 'de_DE' => 'Mein Fuss', 'en_US' => 'My foot' ], 'description' => $about ] );
unset( $site['./nino/blocks/state'] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nE. The block among the blocks of the project\n";

\Nino\Filesystem::putFileContent( $site, '/templates/frame-header.tpl', $header );
$listAs = static function( array &$site ): array {
	[ $status, $body ] = fbCall( $site, 'themelab/list', [ 'tab' => 'blocks' ] );
	return [ $status, array_column( $body['blocks'] ?? [], null, 'key' ), $body['counts'] ?? [] ];
};
[ $listStatus, $rows, $counts ] = $listAs( $site );

check( 'the list of the own blocks has the block of a frame - the category of its side, marked as a frame - and the tab of the theme counts the own blocks of the frames besides the blocks and the frames',
	$listStatus === 200 && ( $rows['mein-kopf']['frame'] ?? false ) === true && ( $rows['mein-kopf']['category'] ?? '' ) === 'header' && ( $rows['mein-kopf']['group'] ?? '' ) === 'header' && ( $counts['frameBlocks'] ?? 0 ) === count( array_filter( $rows, static fn( array $row ): bool => ( $row['frame'] ?? false ) === true && ( $row['own'] ?? false ) === true ) ) && ( $counts['frameBlocks'] ?? 0 ) >= 2 && ( $counts['blocks'] ?? -1 ) === 0 );

[ $copied, $copy ] = fbCall( $site, 'themelab/duplicate', [ 'key' => 'mein-kopf', 'name' => [ 'de_DE' => 'Mein Kopf Kopie', 'en_US' => 'My head copy' ] ] );
unset( $site['./nino/blocks/state'] );
$copyKey = (string) ( $copy['key'] ?? '' );
$copyTpl = fbFile( $sandbox. '/private/blocks/'. $copyKey. '/block.tpl' );

check( 'a block of a frame is copied as the files it is - the root keeps the id the frame stands on, the words and the category are the first block\'s - and the copy has the name it was given',
	$copied === 200 && $copyKey !== '' && str_starts_with( $copyTpl, '[header-wrap id="header"' ) === true && fbFile( $sandbox. '/private/blocks/'. $copyKey. '/text/de_DE.json' ) === fbFile( $sandbox. '/private/blocks/mein-kopf/text/de_DE.json' )
	&& ( \Nino\Blocks::all( $site )[$copyKey]['category'] ?? '' ) === 'header' && ( \Nino\Blocks::all( $site )[$copyKey]['name']['en_US'] ?? '' ) === 'My head copy' );

[ $renamed ] = fbCall( $site, 'themelab/rename', [ 'key' => 'mein-kopf', 'name' => [ 'de_DE' => 'Kopf der Seite', 'en_US' => 'Page head' ], 'description' => [ 'en_US' => 'Page head block' ], 'category' => 'content', 'rank' => 3 ] );
unset( $site['./nino/blocks/state'] );
$after = \Nino\Blocks::all( $site )['mein-kopf'] ?? [];

check( 'the details of the block of a frame are changed in the list - the name, the description, the rank - and its category stays the category of its side, whatever the request says',
	$renamed === 200 && ( $after['name']['en_US'] ?? '' ) === 'Page head' && ( $after['category'] ?? '' ) === 'header' && ( $after['rank'] ?? 0 ) === 3 && ( $after['side'] ?? '' ) === 'header' );

// the package of it, taken in by a second site
[ $exported, $bytes ] = fbCall( $site, 'themelab/export', [ 'keys' => [ 'mein-kopf' ], 'key' => 'koepfe', 'version' => '1.0.0', 'name' => 'Koepfe', 'description' => 'Ein Kopf.' ] );
$files = is_string( $bytes ) === true ? \Nino\Archive::read( $bytes, 'koepfe', 400, \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS[\Nino\Packages::BLOCKS]['bytes'] ) : 'none';

$other = ninoSandbox( 'themelab-frame-block-b' );
$otherDir = ninoSandboxDir( $other );
$other['./nino/filesystem/path'] = $root;
$other['/nino/html/assets'] = [];
$other['/nino/html/navs'] = [ 'main' ];
$other['/nino/modules'] = $site['/nino/modules'];
\Nino\Html::init( $other );
\Nino\Features::registerComponents( $other );
\Nino\Modules::callModules( $other, 'init' );
\Nino\Filesystem::putFileContent( $other, '/templates/frame-header.tpl', "[header-wrap id=\"header\"]\n[/header-wrap]\n" );
\Nino\Filesystem::putFileContent( $other, '/templates/page-contact.tpl', "<!-- nino:template-name Contact -->\n" );
foreach( [ 'de_DE', 'en_US' ] as $language )
	\Nino\Filesystem::putFileContent( $other, '/text/'. $language. '.php', [ '[[/template/page-contact/x]]' => 'x' ] );
$other['/nino/http/routes'] = [ 'GET://contact' => [ 'uri' => '/contact', 'body' => '[template /templates/page-contact]' ] ];
ninoUser( $other, 'lab@example.com', [ \Nino\Modules\Themelab::PERM, '/_admin/builder/manage', '/_admin/builder/design/*' ] );

$tmp = $otherDir. '/upload.tmp';
file_put_contents( $tmp, (string) $bytes );
$_FILES['file'] = [ 'name' => 'koepfe.tar.gz', 'type' => 'application/gzip', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen( (string) $bytes ) ];
[ $checked ] = fbCall( $other, 'themelab/import-check' );
unset( $_FILES['file'] );
$id = (string) ( $_SESSION[\Nino\Modules\Themelab\Package::SESSION]['id'] ?? '' );
[ $imported, $report ] = fbCall( $other, 'themelab/import', [ 'id' => $id, 'items' => [ 'mein-kopf' => [ 'take' => true ] ] ] );
unset( $other['./nino/blocks/state'] );
$taken = \Nino\Blocks::all( $other )['mein-kopf'] ?? [];

check( 'a block of a frame goes out in a package and comes in at a second site as the block it was - in the category of its side, the root with the id of the frame - and is offered there for the header',
	$exported === 200 && is_array( $files ) === true && isset( $files['mein-kopf/block.tpl'] ) === true && $checked === 200 && $imported === 200 && ( $taken['side'] ?? '' ) === 'header' && ( $taken['category'] ?? '' ) === 'header'
	&& str_starts_with( fbFile( $otherDir. '/private/blocks/mein-kopf/block.tpl' ), '[header-wrap id="header"' ) === true && in_array( 'mein-kopf', array_column( fbCall( $other, 'builder/framechoices', [ 'template' => 'frame-header' ] )[1]['blocks'] ?? [], 'key' ), true ) === true );

[ $dropped ] = fbCall( $site, 'themelab/remove', [ 'key' => $copyKey ] );
unset( $site['./nino/blocks/state'] );

check( 'the block of a frame is taken away from the list like any block of the project, and the blocks beside it stay',
	$dropped === 200 && isset( \Nino\Blocks::all( $site )[$copyKey] ) === false && isset( \Nino\Blocks::all( $site )['mein-kopf'] ) === true && is_dir( $sandbox. '/private/blocks/'. $copyKey ) === false );



// the blocks of a header and of a footer that the project does not own are listed as the blocks of a page are: looked at, not worked on, each with where it comes from; and their picture is drawn
[ , $listed ] = fbCall( $site, 'themelab/list', [ 'tab' => 'blocks' ] );
$all = array_column( $listed['blocks'] ?? [], null, 'key' );
$foreign = array_filter( $all, static fn( array $row ): bool => ( $row['frame'] ?? false ) === true && ( $row['own'] ?? true ) === false );
$footers = array_filter( $foreign, static fn( array $row ): bool => ( $row['category'] ?? '' ) === 'footer' );
[ $tileHead, $tile ] = fbCall( $site, 'themelab/tile', [ 'key' => 'header-line' ] );
[ $tileFoot ] = fbCall( $site, 'themelab/tile', [ 'key' => array_key_first( $footers ) ?? 'x' ] );
[ $tileNone ] = fbCall( $site, 'themelab/tile', [ 'key' => 'nope' ] );
[ $tilePath ] = fbCall( $site, 'themelab/tile', [ 'key' => '../../x' ] );
$frameBlockKeys = array_keys( array_filter( $all, static fn( array $row ): bool => ( $row['frame'] ?? false ) === true ) );
[ $openForeign ] = fbCall( $site, 'themelab/open', [ 'key' => 'header-line' ] );

check( 'the blocks of a header and of a footer the project does not own stand in the list beside the own ones, marked as frames, each with its origin and none of them to work on; the picture of one - of a header or of a footer - is drawn as the picture of a block of a page is, and a key that is none or a path has none',
	isset( $all['header-line'] ) === true && ( $all['header-line']['own'] ?? true ) === false && ( $all['header-line']['openable'] ?? true ) === false && ( $all['header-line']['category'] ?? '' ) === 'header' && $footers !== [] && ( $all['mein-kopf']['own'] ?? false ) === true && ( $all['mein-kopf']['openable'] ?? false ) === true
	&& $tileHead === 200 && ( $tile['token'] ?? '' ) !== '' && $tileFoot === 200 && $tileNone === 404 && $tilePath === 404 && $frameBlockKeys !== [] && $openForeign === 404 );

[ , $info ] = fbCall( $site, 'themelab/list', [ 'tab' => 'info' ] );
ninoUser( $site, 'labonly@example.com', [ \Nino\Modules\Themelab::PERM ] );
[ , $infoLab ] = fbCall( $site, 'themelab/list', [ 'tab' => 'info' ] );

check( 'the way from Themelab to the frames of the site is shown to the account that holds the right of the pages and designs - the list says where they are written - and to no other; the tab of the frames is none: asked for, the list is the list of the blocks',
	( $info['framesAt'] ?? false ) === true && ( $infoLab['framesAt'] ?? true ) === false && isset( $info['frames'] ) === false && fbCall( $site, 'themelab/list', [ 'tab' => 'frames' ] )[1]['tab'] === 'blocks' );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nF. A header and a footer begin in Themelab\n";

// a block of a header or of a footer of any source is copied as the files it is: the block of Basis too, which the project does not own
[ $copiedBase, $copyBase ] = fbCall( $site, 'themelab/duplicate', [ 'key' => 'header-line', 'name' => [ 'de_DE' => 'Kopf Basis', 'en_US' => 'Head base' ] ] );
unset( $site['./nino/blocks/state'] );
$baseKey = (string) ( $copyBase['key'] ?? '' );
$baseDir = ninoSandboxDir( $site ). '/private/blocks/'. $baseKey;
$origin = dirname( __DIR__, 2 ). '/Basis/blocks/header-line';
$baseBlock = \Nino\Blocks::all( $site )[$baseKey] ?? [];

check( 'the block of a header that Basis brings is copied as the block of the project it makes: the template and the words are the files of the first, the root keeps the id the frame stands on, the category is its side, its rank is the one of a new block - not the 10 of the block it is made of, which would put it among the blocks of Basis in a list by rank - and the copy is the project\'s',
	$copiedBase === 200 && $baseKey !== '' && trim( fbFile( $baseDir. '/block.tpl' ) ) === trim( fbFile( $origin. '/block.tpl' ) ) && str_starts_with( fbFile( $baseDir. '/block.tpl' ), '[header-wrap id="header"' ) === true && json_decode( fbFile( $baseDir. '/text/de_DE.json' ), true ) === json_decode( fbFile( $origin. '/text/de_DE.json' ), true )
	&& ( $baseBlock['category'] ?? '' ) === 'header' && ( $baseBlock['side'] ?? '' ) === 'header' && ( $baseBlock['rank'] ?? 0 ) === \Nino\Modules\Builder\Custom::RANK && ( $baseBlock['origin'] ?? '' ) === 'project' && ( $baseBlock['name']['en_US'] ?? '' ) === 'Head base' );

[ $copiedFoot, $copyFoot ] = fbCall( $site, 'themelab/duplicate', [ 'key' => 'footer-columns', 'name' => [ 'de_DE' => 'Fuss Basis', 'en_US' => 'Foot base' ] ] );
unset( $site['./nino/blocks/state'] );

check( 'the block of a footer that Basis brings is copied too; a key that is no block of a header or of a footer - a block of a page, none, a path - is 404 and writes nothing',
	$copiedFoot === 200 && str_starts_with( fbFile( ninoSandboxDir( $site ). '/private/blocks/'. ( $copyFoot['key'] ?? 'x' ). '/block.tpl' ), '[footer-wrap id="footer"' ) === true
	&& fbCall( $site, 'themelab/duplicate', [ 'key' => 'no-such-block', 'name' => [ 'de_DE' => 'Nichts', 'en_US' => 'None' ] ] )[0] === 404 && fbCall( $site, 'themelab/duplicate', [ 'key' => '../header-line', 'name' => [ 'de_DE' => 'Pfad', 'en_US' => 'Path' ] ] )[0] === 404 );

// a new header and a new footer are made in the dialog of a new block: the category names the side, and what it begins with is the copy of a block of that side
$before = fbSnapshot( $site );
[ $newHead, $made ] = fbCall( $site, 'themelab/create', [ 'name' => [ 'de_DE' => 'Neuer Kopf', 'en_US' => 'New head' ], 'category' => 'header', 'from' => 'header-line' ] );
[ $newFoot, $madeFoot ] = fbCall( $site, 'themelab/create', [ 'name' => [ 'de_DE' => 'Neuer Fuss', 'en_US' => 'New foot' ], 'category' => 'footer', 'from' => 'footer-columns' ] );
unset( $site['./nino/blocks/state'] );
$headKey = (string) ( $made['key'] ?? '' );
$footKey = (string) ( $madeFoot['key'] ?? '' );
$listed = \Nino\Blocks::all( $site );

check( 'a new header is the copy of a header and a new footer the copy of a footer: their template is the first block\'s, the root keeps its id, the category is the side, and the kernel lists them as blocks of the project of that side',
	$newHead === 200 && $newFoot === 200 && trim( fbFile( ninoSandboxDir( $site ). '/private/blocks/'. $headKey. '/block.tpl' ) ) === trim( fbFile( $origin. '/block.tpl' ) ) && str_starts_with( fbFile( ninoSandboxDir( $site ). '/private/blocks/'. $footKey. '/block.tpl' ), '[footer-wrap id="footer"' ) === true
	&& ( $listed[$headKey]['side'] ?? '' ) === 'header' && ( $listed[$footKey]['side'] ?? '' ) === 'footer' && ( $listed[$headKey]['origin'] ?? '' ) === 'project' && fbSnapshot( $site ) !== $before );

// the block is offered to the frame of its side, and opens in the editor
ninoUser( $site, 'designer@example.com', [ \Nino\Modules\Themelab::PERM, '/_admin/builder/manage', '/_admin/builder/design/*' ] );
[ , $choicesHead ] = fbCall( $site, 'builder/framechoices', [ 'template' => 'frame-header' ] );
[ , $choicesFoot ] = fbCall( $site, 'builder/framechoices', [ 'template' => 'frame-footer' ] );
[ $opened, $sheet ] = fbCall( $site, 'themelab/open', [ 'key' => $headKey ] );

check( 'a new header is offered to the frame of a header and not to the frame of a footer, a new footer the other way round, and a new header opens in the editor as the block of a header it is',
	in_array( $headKey, array_column( $choicesHead['blocks'] ?? [], 'key' ), true ) === true && in_array( $headKey, array_column( $choicesFoot['blocks'] ?? [], 'key' ), true ) === false
	&& in_array( $footKey, array_column( $choicesFoot['blocks'] ?? [], 'key' ), true ) === true && in_array( $footKey, array_column( $choicesHead['blocks'] ?? [], 'key' ), true ) === false && $opened === 200 && ( $sheet['side'] ?? '' ) === 'header' );

// what a request may not ask: a header or a footer that begins with nothing, a copy of the wrong side, a category of a page that begins with a header
$write = fbSnapshot( $site );
$refuse = static function( array $data ) use ( &$site ): array {
	[ $status, $body ] = fbCall( $site, 'themelab/create', $data + [ 'name' => [ 'de_DE' => 'Probe', 'en_US' => 'Try' ] ] );
	return [ $status, $body['code'] ?? '' ];
};

check( 'a new header or footer with no block to begin with is 400 and says so, a block of the wrong side - a page, the other of header and footer - is 400 and says that, a category of a page that begins with a header is the same 400, a block that is none is 404, and nothing is written',
	$refuse( [ 'category' => 'header', 'from' => '' ] ) === [ 400, 'themelab_from' ] && $refuse( [ 'category' => 'footer', 'from' => '' ] ) === [ 400, 'themelab_from' ] && $refuse( [ 'category' => 'header', 'from' => 'hero-full' ] ) === [ 400, 'themelab_from_side' ]
	&& $refuse( [ 'category' => 'header', 'from' => 'footer-columns' ] ) === [ 400, 'themelab_from_side' ] && $refuse( [ 'category' => 'content', 'from' => 'header-line' ] ) === [ 400, 'themelab_from_side' ] && $refuse( [ 'category' => 'header', 'from' => 'no-such-block' ] )[0] === 404
	&& $refuse( [ 'category' => 'header', 'from' => '../header-line' ] )[0] === 404 && fbSnapshot( $site ) === $write );

// the list gives what the dialog begins with: the blocks of the pages and of the headers and footers, each with its side
[ , $info ] = fbCall( $site, 'themelab/list', [ 'tab' => 'blocks' ] );
$library = array_column( $info['library'] ?? [], 'side', 'key' );

check( 'the list answers the blocks a new block may begin with: those of the pages with the side page and those of a header and of a footer with theirs, and the categories of a header and of a footer',
	( $library['header-line'] ?? '' ) === 'header' && ( $library['footer-columns'] ?? '' ) === 'footer' && ( $library['hero-full'] ?? '' ) === 'page' && ( $library[$headKey] ?? '' ) === 'header' && ( $info['frameCategories'] ?? [] ) === [ 'header', 'footer' ] );

echo "\nG. A header and a footer that a theme brings are copied with what they hold\n";

// the blocks a theme brings come by the hook of the kernel, as Themes hands them over: a header with a picture of its own, in a folder of its own that is no folder of the project
$themeDir = $sandbox. '/theme-blocks';
$zeder = $themeDir. '/kopf-zeder';
@mkdir( $zeder. '/images', 0755, true );
@mkdir( $zeder. '/text', 0755, true );
$basis = dirname( __DIR__, 2 ). '/Basis/blocks/header-line';
$meta = json_decode( fbFile( $basis. '/block.json' ), true );
$meta['name'] = [ 'de_DE' => 'Kopf mit Zier', 'en_US' => 'Head with ornament' ];
$meta['images'] = [ 'zier' => [ 'placeholder' => '/nino/placeholder/landscape', 'width' => 200, 'height' => 80, 'label' => [ 'de_DE' => 'Zier', 'en_US' => 'Ornament' ] ] ];
file_put_contents( $zeder. '/block.json', json_encode( $meta ) );
file_put_contents( $zeder. '/block.tpl', str_replace( '[header-logo]', '[image ~zier ratio="4-3"]', fbFile( $basis. '/block.tpl' ) ) );

foreach( [ 'de_DE', 'en_US' ] as $locale )
	copy( $basis. '/text/'. $locale. '.json', $zeder. '/text/'. $locale. '.json' );

$picture = (string) base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==' );
file_put_contents( $zeder. '/images/zier.png', $picture );
\Nino\Callbacks::registerCallback( $site, \Nino\Blocks::HOOK, static function( array &$appData, array $roots ) use ( $themeDir ): array { return array_merge( $roots, [ [ 'dir' => $themeDir, 'origin' => 'zeder-probe', 'label' => 'Zeder' ] ] ); } );
unset( $site['./nino/blocks/state'] );
$theirs = \Nino\Blocks::all( $site )['kopf-zeder'] ?? [];

check( 'the fixture is a header of another source with a picture of its own: the kernel lists it with the origin of the theme, the side header and the picture of its slot',
	( $theirs['origin'] ?? '' ) === 'zeder-probe' && ( $theirs['side'] ?? '' ) === 'header' && ( $theirs['pictures'] ?? [] ) === [ 'zier' => 'images/zier.png' ] );

// the copy of it carries the files of the first - the picture too -, and so does the new header that begins with it
[ $dupStatus, $dup ] = fbCall( $site, 'themelab/duplicate', [ 'key' => 'kopf-zeder', 'name' => [ 'de_DE' => 'Zier Kopie', 'en_US' => 'Ornament copy' ] ] );
[ $newStatus, $new ] = fbCall( $site, 'themelab/create', [ 'name' => [ 'de_DE' => 'Zier Neu', 'en_US' => 'Ornament new' ], 'category' => 'header', 'from' => 'kopf-zeder' ] );
unset( $site['./nino/blocks/state'] );
$all = \Nino\Blocks::all( $site );
$shape = static function( string $key ) use ( $sandbox, $all ): array {

	$block = $all[$key] ?? [];
	$dir = $sandbox. '/private/blocks/'. $key;

	return [ $block['origin'] ?? '', $block['side'] ?? '', $block['rank'] ?? 0, array_keys( (array) ( $block['images'] ?? [] ) ), (array) ( $block['pictures'] ?? [] ), str_starts_with( fbFile( $dir. '/block.tpl' ), '[header-wrap id="header"' ), fbFile( $dir. '/images/zier.png' ) !== '' ];
};
$expected = [ 'project', 'header', \Nino\Modules\Builder\Custom::RANK, [ 'zier' ], [ 'zier' => 'images/zier.png' ], true, true ];

check( 'the copy of the header of another source has its files - the template with the root on the id of the frame, the slot of the picture and the picture itself - is a block of the project of the side header, and is ranked as a new block is',
	$dupStatus === 200 && $shape( (string) ( $dup['key'] ?? 'x' ) ) === $expected );
check( 'a new header that begins with the header of another source is the same: the picture, the slot, the root on the id of the frame, the rank',
	$newStatus === 200 && $shape( (string) ( $new['key'] ?? 'x' ) ) === $expected );

// what is copied is held to the rule of the kernel: a picture that is no picture of its type is refused with its sentence, and no file is made
file_put_contents( $zeder. '/images/zier.png', 'this is no png' );
$before = fbSnapshot( $site );
[ $badStatus, $bad ] = fbCall( $site, 'themelab/duplicate', [ 'key' => 'kopf-zeder', 'name' => [ 'de_DE' => 'Zier Schlecht', 'en_US' => 'Ornament bad' ] ] );
[ $badNew, $badNewBody ] = fbCall( $site, 'themelab/create', [ 'name' => [ 'de_DE' => 'Zier Schlecht Neu', 'en_US' => 'Ornament bad new' ], 'category' => 'header', 'from' => 'kopf-zeder' ] );
file_put_contents( $zeder. '/images/zier.png', $picture );

check( 'a header of another source whose picture the kernel would not take is not copied - the copy and the new header are 400 themelab_invalid, the sentence names the picture the kernel found fault with, and nothing is written',
	$badStatus === 400 && ( $bad['code'] ?? '' ) === 'themelab_invalid' && $badNew === 400 && ( $badNewBody['code'] ?? '' ) === 'themelab_invalid'
	&& str_contains( (string) ( $bad['params'][0] ?? '' ), 'zier.png' ) === true && str_contains( (string) ( $badNewBody['params'][0] ?? '' ), 'zier.png' ) === true && fbSnapshot( $site ) === $before );

// a block that is not there or cannot be read is said at the field of the form that named it
[ $gone, $goneBody ] = fbCall( $site, 'themelab/create', [ 'name' => [ 'de_DE' => 'Nirgends', 'en_US' => 'Nowhere' ], 'category' => 'header', 'from' => 'gibt-es-nicht' ] );
[ $goneKey, $goneKeyBody ] = fbCall( $site, 'themelab/duplicate', [ 'key' => 'gibt-es-nicht', 'name' => [ 'de_DE' => 'Nirgends', 'en_US' => 'Nowhere' ] ] );

check( 'a new header or footer that begins with a block that is none is 404 with the code and the field of the form - from - and a copy of a block that is none keeps its code and its field - key',
	$gone === 404 && ( $goneBody['code'] ?? '' ) === 'themelab_from_unknown' && ( $goneBody['field'] ?? '' ) === 'from' && $goneKey === 404 && ( $goneKeyBody['code'] ?? '' ) === 'themelab_unknown' && ( $goneKeyBody['field'] ?? '' ) === 'key' );

// a block the kernel lists and cannot read - its template calls a component of a feature that is off - is said at the field of the form too: the block a new one begins with is "from"
$dark = $sandbox. '/private/blocks/menu-kopf-probe';
@mkdir( $dark. '/text', 0755, true );
$darkMeta = json_decode( fbFile( $basis. '/block.json' ), true );
$darkMeta['name'] = [ 'de_DE' => 'Kopf mit Menü', 'en_US' => 'Head with menu' ];
file_put_contents( $dark. '/block.json', json_encode( $darkMeta ) );
file_put_contents( $dark. '/block.tpl', "[header-wrap id=\"header\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[menu]\n\t\t[/section-col]\n\t[/section-row]\n[/header-wrap]\n" );

foreach( [ 'de_DE', 'en_US' ] as $locale )
	file_put_contents( $dark. '/text/'. $locale. '.json', '{}' );

unset( $site['./nino/blocks/state'] );
$listedDark = \Nino\Blocks::all( $site )['menu-kopf-probe'] ?? [];
$beforeDark = fbSnapshot( $site );
[ $darkNew, $darkNewBody ] = fbCall( $site, 'themelab/create', [ 'name' => [ 'de_DE' => 'Dunkel Neu', 'en_US' => 'Dark new' ], 'category' => 'header', 'from' => 'menu-kopf-probe' ] );
[ $darkDup, $darkDupBody ] = fbCall( $site, 'themelab/duplicate', [ 'key' => 'menu-kopf-probe', 'name' => [ 'de_DE' => 'Dunkel Kopie', 'en_US' => 'Dark copy' ] ] );

check( 'a header that the kernel lists and cannot read is listed with what it lacks, a new header that begins with it is 404 themelab_from_unknown at the field from, a copy of it is 404 themelab_unknown at the field key, and nothing is written',
	( $listedDark['missing'] ?? [] ) !== [] && ( $listedDark['side'] ?? '' ) === 'header' && $darkNew === 404 && ( $darkNewBody['code'] ?? '' ) === 'themelab_from_unknown' && ( $darkNewBody['field'] ?? '' ) === 'from'
	&& $darkDup === 404 && ( $darkDupBody['code'] ?? '' ) === 'themelab_unknown' && ( $darkDupBody['field'] ?? '' ) === 'key' && fbSnapshot( $site ) === $beforeDark );

echo "\nH. A header and a footer kept as a block - this panel answers the hook of the Builder\n";

// The Builder asks whoever answers /builder/keep: this panel says yes to the account that holds its right, and does what the Builder asks of it - the checks that are this panel's: the names, one in each language, the key a block has already, the right
$shown = [];

foreach( [ 'a designer' => [ '/_admin/builder/manage', '/_admin/builder/design/*' ], 'this panel alone' => [ \Nino\Modules\Themelab::PERM ], 'both' => [ \Nino\Modules\Themelab::PERM, '/_admin/builder/manage', '/_admin/builder/design/*' ] ] as $who => $perms ) {

	ninoUser( $site, 'hook'. count( $shown ). '@example.com', $perms );
	$shown[$who] = \Nino\Modules\Builder::keep( $site );
}

ninoUser( $site, 'plain-designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*' ] );
$beforeKeep = fbSnapshot( $site );
[ $designerKeep ] = fbCall( $site, 'builder/keep', [ 'template' => 'frame-header', 'key' => 'ohne-recht', 'name' => [ 'de_DE' => 'Ohne Recht', 'en_US' => 'Without right' ], 'description' => [] ] );
ninoUser( $site, 'panel@example.com', [ \Nino\Modules\Themelab::PERM ] );
[ $panelKeep ] = fbCall( $site, 'builder/keep', [ 'template' => 'frame-header', 'key' => 'ohne-tuer', 'name' => [ 'de_DE' => 'Ohne Tür', 'en_US' => 'Without door' ], 'description' => [] ] );
// the door of the Builder is asked before this panel's checks are: an account that has no door is told 403 and not what is wrong with a key it names
[ $panelTaken ] = fbCall( $site, 'builder/keep', [ 'template' => 'frame-header', 'key' => 'header-line', 'name' => [ 'de_DE' => 'Doppelt', 'en_US' => 'Twice' ], 'description' => [] ] );
ninoUser( $site, 'lab@example.com', [ \Nino\Modules\Themelab::PERM, '/_admin/builder/manage', '/_admin/builder/design/*' ] );
$sameNames = array_map( 'strval', (array) ( \Nino\Blocks::all( $site )['header-line']['name'] ?? [] ) );
$asked = [
	'a key a block has'			=> fbCall( $site, 'builder/keep', [ 'template' => 'frame-header', 'key' => 'header-line', 'name' => [ 'de_DE' => 'Neu A', 'en_US' => 'New A' ], 'description' => [] ] ),
	'names a block has'			=> fbCall( $site, 'builder/keep', [ 'template' => 'frame-header', 'key' => 'noch-ein-kopf', 'name' => $sameNames, 'description' => [] ] ),
	'markup in a name'			=> fbCall( $site, 'builder/keep', [ 'template' => 'frame-header', 'key' => 'noch-ein-kopf', 'name' => [ 'de_DE' => '<b>x</b>', 'en_US' => 'x' ], 'description' => [] ] ),
	'no name'								=> fbCall( $site, 'builder/keep', [ 'template' => 'frame-header', 'key' => 'noch-ein-kopf', 'name' => [], 'description' => [] ] ),
];

check( 'this panel answers the hook of the Builder: it says yes to the account that holds its right - alone or with the rights of the Builder - and no to the one that designs; the one that designs is 403 and so is the one that holds this right and no door of the Builder, and nothing is written',
	$shown === [ 'a designer' => false, 'this panel alone' => true, 'both' => true ] && $designerKeep === 403 && $panelKeep === 403 && $panelTaken === 403 && fbSnapshot( $site ) === $beforeKeep );

check( 'the checks that are this panel\'s stand when a frame is kept through the Builder: a key that a block has is 409 themelab_taken at the field key, names that a block has are 409 themelab_name_taken, markup in a name and no name are 400 themelab_name - and nothing is written',
	$asked['a key a block has'][0] === 409 && ( $asked['a key a block has'][1]['code'] ?? '' ) === 'themelab_taken' && ( $asked['a key a block has'][1]['field'] ?? '' ) === 'key' && $asked['names a block has'][0] === 409 && ( $asked['names a block has'][1]['code'] ?? '' ) === 'themelab_name_taken'
	&& $asked['markup in a name'][0] === 400 && ( $asked['markup in a name'][1]['code'] ?? '' ) === 'themelab_name' && $asked['no name'][0] === 400 && ( $asked['no name'][1]['code'] ?? '' ) === 'themelab_name' && fbSnapshot( $site ) === $beforeKeep );

// the action of this panel for the same thing is the same answer: it writes the block the Builder's action writes through the hook, with the same checks
[ $direct, $directBody ] = fbCall( $site, 'themelab/adopt', [ 'template' => 'frame-footer', 'key' => 'fuss-direkt', 'name' => [ 'de_DE' => 'Fuss direkt', 'en_US' => 'Foot direct' ], 'description' => [] ] );
[ $directTaken ] = fbCall( $site, 'themelab/adopt', [ 'template' => 'frame-footer', 'key' => 'fuss-direkt', 'name' => [ 'de_DE' => 'Fuss zwei', 'en_US' => 'Foot two' ], 'description' => [] ] );

check( 'the action themelab/adopt of this panel is the answer it gives the hook, asked of it directly: the block is written - the files of an own block - and a key that a block has is 409',
	$direct === 200 && ( $directBody['key'] ?? '' ) === 'fuss-direkt' && is_file( $sandbox. '/private/blocks/fuss-direkt/block.json' ) === true && $directTaken === 409 );

ninoDone( $site );

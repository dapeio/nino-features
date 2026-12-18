<?php
declare(strict_types=1);

/**
 *	Nino features
 *	builder-source-smoke.php	Contract test for what the Builder adds to a page that is opened as blocks: where a content comes from, the pictures, the blocks of the
 *														project and the pages that are made:
 *
 *														A. the source of a content: each kind is taken, what is none is refused and nothing is written, the words of another place are never written,
 *														   the texts are found by name or by text, and a template that is not read says the line
 *														B. the pictures: an upload is made at once and given to its slot by the save, never the file of another slot, what nobody gets is taken away
 *														C. the blocks of the project: made only where the kernel takes them, only below private/blocks/, never over another, taken away only if they are the project's
 *														D. a new page: the template, the routes, the menu entry and the words in one step - and nothing where one of them is refused
 *														E. a link that reads a text, F. what the panel offers and what the content step writes
 *														G. a page copied and taken away: the right and the names the actions hold to, what a page that is taken leaves of the Builder's own, what a new page
 *														   does not write over, the copy and what it is answered with
 *
 *														One sandbox with the kernel's Basis and the collections; the pages are written into it as the starter site has them.
 *
 *	Usage: php features/Builder/tests/builder-source-smoke.php
 *				 NINO_ROOT=../nino php features/Builder/tests/builder-source-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';
require __DIR__. '/fixtures/keeper.php';

use Nino\Modules\Builder\Tree;

$feature = dirname( __DIR__ );
$numbers = [];

/** One action of the API, as the workbench posts it: [ status, body ] */
function sourceCall( array &$appData, string $action, array $data = [] ): array {

	// A call is made in a language: the native one unless it names another - or null, which names none
	$data += [ 'locale' => \Nino\Locales::getNativeLocale( $appData ) ];

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );

	return [ $status, $body ];
}

/** Everything the Builder may write, by name: what is in the files of the project and the pictures - for "nothing is written" */
function sourceSnapshot( array &$appData ): array {

	$dir = ninoSandboxDir( $appData );
	$list = [];

	foreach( [ 'private/templates', 'private/text', 'private/blocks', 'private/data/builder', 'public/images' ] as $sub ) {

		if( is_dir( $dir. '/'. $sub ) === false )
			continue;

		foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir. '/'. $sub, FilesystemIterator::SKIP_DOTS ) ) as $file )
			if( $file->isFile() === true )
				$list[substr( (string) $file, strlen( $dir ) )] = hash_file( 'sha256', (string) $file );
	}

	$list['config'] = is_file( $dir. '/private/config.php' ) === true ? hash_file( 'sha256', $dir. '/private/config.php' ) : '';

	return $list;
}

/** The position of the first node a test says yes to, depth first - '2.1.1' - or null */
function sourceFind( array $nodes, callable $test, string $prefix = '' ): ?string {

	foreach( $nodes as $at => $node ) {

		$here = $prefix === '' ? (string) $at : $prefix. '.'. $at;

		if( $test( $node ) === true )
			return $here;

		if( is_array( $node['c'] ?? null ) === true && ( $found = sourceFind( $node['c'], $test, $here ) ) !== null )
			return $found;
	}

	return null;
}

/** A tree with the node at a position changed: $change gets the node and answers the one that takes its place */
function sourceEdit( array $nodes, string $position, callable $change ): array {

	$parts = explode( '.', $position );
	$index = (int) array_shift( $parts );

	if( $parts === [] )
		$nodes[$index] = $change( $nodes[$index] );
	else
		$nodes[$index]['c'] = sourceEdit( $nodes[$index]['c'], implode( '.', $parts ), $change );

	return $nodes;
}

/** A call of the tree by what it is: its name and, where given, what it reads */
function sourceAt( array $tree, string $name, ?string $read = null ): string {
	return sourceFind( $tree, static fn( array $node ): bool => ( $node['n'] ?? '' ) === $name && ( $read === null || ( $node['s'] ?? '' ) === $read ) ) ?? '';
}

/** A call with another first word and other attributes, its keys in the order a reading of a template has them */
function sourceWith( array $node, ?string $source = null, array $attributes = [] ): array {
	return array_replace( $node, $source === null ? [] : [ 's' => $source ], $attributes === [] ? [] : [ 'a' => array_replace( (array) $node['a'], $attributes ) ] );
}

/** The page as the same project draws it in another request: what a request builds, built again */
function sourceFresh( array $old ): array {

	$new = [ './nino/uid' => $old['./nino/uid'] ];
	\Nino\AppData::prepare( $new );

	foreach( [ './nino/filesystem/path', './nino/filesystem/configpath', './nino/filesystem/contentpath', './nino/filesystem/publicpath', './nino/locales/current', '/nino/locales/native', '/nino/locales/available', '/nino/dir', '/nino/install/texts', './nino/test/sandbox', '/nino/auth/user', './nino/auth/current' ] as $key )
		if( isset( $old[$key] ) === true )
			$new[$key] = $old[$key];

	$config = \Nino\Filesystem::getFileContent( $old, '/config.php', [] );
	$new['/nino/http/routes'] = $config['/nino/http/routes'] ?? [];
	$new['/nino/html/navs'] = $old['/nino/html/navs'] ?? [];
	$new['/nino/html/assets'] = [];
	$new['/nino/modules'] = $old['/nino/modules'];
	\Nino\Html::init( $new );
	\Nino\Features::registerComponents( $new );
	\Nino\Modules::callModules( $new, 'init' );

	return $new;
}

/** The bytes of a small picture, and the upload of it as php hands it to a request */
function sourceUpload( string $kind = 'png', int $width = 64, int $height = 48 ): void {

	$image = imagecreatetruecolor( $width, $height );
	imagefill( $image, 0, 0, (int) imagecolorallocate( $image, 200, 30, 30 ) );
	ob_start();
	$kind === 'png' ? imagepng( $image ) : imagejpeg( $image );
	$bytes = (string) ob_get_clean();
	$path = (string) tempnam( sys_get_temp_dir(), 'nino-up-' );
	file_put_contents( $path, $kind === 'bytes' ? 'no picture' : $bytes );
	$_FILES['file'] = [ 'name' => 'a.png', 'type' => 'image/png', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => strlen( $bytes ) ];
}

// ---------------------------------------------------------------------------------------------------------------------------------
$site = ninoSandbox( 'builder-source' );
$sandbox = ninoSandboxDir( $site );

$site['./nino/filesystem/path'] = $root;
$site['/nino/html/assets'] = [];
$site['/nino/html/navs'] = [ 'main' ];
$site['/nino/modules'] = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Navigation', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Collections', '\\Nino\\Modules\\Builder' ];
\Nino\Html::init( $site );
\Nino\Features::registerComponents( $site );
\Nino\Modules::callModules( $site, 'init' );

// What keeps a block in this suite: the answerer of the hook, for the account that holds the right of the probe
builderKeeper( $site, '/_admin/probe/keep' );

foreach( [ 'page-home', 'page-contact' ] as $name )
	\Nino\Filesystem::putFileContent( $site, '/templates/'. $name. '.tpl', (string) file_get_contents( __DIR__. '/fixtures/pages/'. $name. '.tpl' ) );

\Nino\Filesystem::putFileContent( $site, '/templates/html-header.tpl', "<header>head</header>\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/html-footer.tpl', "<footer>foot</footer>\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/page-loop.tpl', "<!-- nino:template-name Loop -->\n[template /templates/html-header]\n[section-wrap id=\"list\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[image ~picture alt=\"A map\"]\n\t\t\t[collection /_placeholder]\n\t\t\t\t[section-title .title]\n\t\t\t[/collection]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n[template /templates/html-footer]\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/page-texts.tpl', "<!-- nino:template-name Texts -->\n[template /templates/html-header]\n[section-wrap id=\"faq\"]\n\t[accordion id=\"list\"]\n\t\t[accordion-item id=\"q-1\" title=\"~question\"]\n\t\t\t[text ~answer]\n\t\t[/accordion-item]\n\t[/accordion]\n\t[icon name=\"clock\" label=\"~tag\"]\n\t[icon name=\"check\" label=\"/template/page-home/hero/title\"]\n\t[image ~shot caption=\"~cap\"]\n\t[button ~go href=\"~cap\"]\n[/section-wrap]\n[template /templates/html-footer]\n" );

$home = [ '/template/page-home/hero/title' => 'Willkommen', '/template/page-home/hero/subtitle' => 'Dein erster Eindruck', '/template/page-home/start/title' => 'Was Du findest', '/template/page-home/start/text' => 'Karten', '/template/page-home/start-1/title' => 'Eins', '/template/page-home/start-1/text' => 'Erstens', '/template/page-home/start-2/title' => 'Zwei', '/template/page-home/start-2/text' => 'Zweitens', '/template/page-home/start-3/title' => 'Drei', '/template/page-home/start-3/text' => 'Drittens', '/project/company/general/name' => 'Muster GmbH' ];

foreach( [ 'de_DE', 'en_US' ] as $locale )
	\Nino\Filesystem::putFileContent( $site, '/text/'. $locale. '.php', array_combine( array_map( static fn( string $key ): string => '[['. $key. ']]', array_keys( $home ) ), array_map( static fn( string $text ): string => $locale === 'de_DE' ? $text : $text. ' (en)', $home ) ) );

$site['/nino/html/images']['/template/page-home/hero/background'] = [ 'label' => 'Hero', 'width' => 1920, 'height' => 1080, 'filename' => 'template/page-home/hero/background.svg' ];
$site['/nino/html/images']['/template/page-loop/list/picture'] = [ 'label' => 'Picture', 'width' => 640, 'height' => 480, 'filename' => null ];
\Nino\Images::restore( $site, 'template/page-home/hero/background.svg', '<svg xmlns="http://www.w3.org/2000/svg"><!-- the original --></svg>' );
// The pages the links of the blocks go to: a page of the site is one the site has
$site['/nino/http/routes'] = [ 'GET://contact' => [ 'uri' => '/contact', 'body' => '[template /templates/page-contact]' ], 'GET://home' => [ 'uri' => '/home', 'body' => '[template /templates/page-home]' ], 'GET://loop' => [ 'uri' => '/loop', 'body' => '[template /templates/page-loop]' ], 'GET://texts' => [ 'uri' => '/texts', 'body' => '[template /templates/page-texts]' ] ];
\Nino\Filesystem::putFileContent( $site, '/config.php', [ '/nino/html/images' => $site['/nino/html/images'], '/nino/html/navs' => [ 'main' ], '/nino/http/routes' => $site['/nino/http/routes'] ] );

ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );

$registry = \Nino\Components::components( $site );
[ , $open ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$tree = $open['tree'];
$title = sourceAt( $tree, 'section-title', '~title' );
$button = sourceAt( $tree, 'button' );
$background = sourceAt( $tree, 'section-wrap', '' );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nA. The source of a content\n";

$base = (string) file_get_contents( $sandbox. '/private/templates/page-home.tpl' );
$changed = sourceEdit( sourceEdit( sourceEdit( $tree, $title, static fn( array $node ): array => sourceWith( $node, '~claim' ) ), $button, static fn( array $node ): array => sourceWith( $node, '/project/company/general/name', [ 'href' => 'page:/contact' ] ) ), $background, static fn( array $node ): array => $node );
[ $status, $saved ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $changed, 'texts' => [ '/template/page-home/hero/claim' => [ 'de_DE' => 'Brot, das Zeit bekommt' ] ], 'base' => $open['stamp'] ] );
$after = (string) file_get_contents( $sandbox. '/private/templates/page-home.tpl' );
$words = \Nino\Text::values( $site, '/template/page-home' )['/template/page-home/hero/claim'] ?? [];

check( 'a new text is a source of the page, a key of the project is one that stays where it is: the template says ~claim and the key of the project, the words are in the language of the view and empty in the other, and nothing else changed', $status === 200 && substr_count( $after, "\n" ) === substr_count( $base, "\n" ) && str_contains( $after, '[section-title ~claim' ) && str_contains( $after, '[button /project/company/general/name' )
	&& ( $words['de_DE'] ?? null ) === 'Brot, das Zeit bekommt' && ( $words['en_US'] ?? '' ) === '' );

ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
[ , $open ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$tree = $open['tree'];
$title = sourceAt( $tree, 'section-title', '~claim' );
$snapshot = sourceSnapshot( $site );

$tries = [
	'a key of two words'			=> static fn( array $node ): array => sourceWith( $node, '/project/name' ),
	'a key of five words'			=> static fn( array $node ): array => sourceWith( $node, '/a/b/c/d/e' ),
	'a name with capitals'		=> static fn( array $node ): array => sourceWith( $node, '~Claim' ),
	'a field outside a loop'	=> static fn( array $node ): array => sourceWith( $node, '.title' ),
	'a page that is none'			=> static fn( array $node ): array => sourceWith( $node, null, [ 'href' => 'page:/a b' ] ),
	'a script as an address'	=> static fn( array $node ): array => sourceWith( $node, null, [ 'href' => 'javascript:alert(1)' ] ),
	'a script in entities'		=> static fn( array $node ): array => sourceWith( $node, null, [ 'href' => 'java&#115;cript:alert(1)' ] ),
	'a page the site has not'	=> static fn( array $node ): array => sourceWith( $node, null, [ 'href' => 'page:/nope' ] ),
	'a page that climbs'			=> static fn( array $node ): array => sourceWith( $node, null, [ 'href' => 'page:/contact/../home' ] ),
	'a text of the project that is none'	=> static fn( array $node ): array => sourceWith( $node, '/project/no/such/text' ),
	'a text of a page that is none'	=> static fn( array $node ): array => sourceWith( $node, '/template/page-zweite/a/x' ),
];
$refused = [];

foreach( $tries as $name => $change ) {

	$host = $name === 'a page that is none' || str_contains( $name, 'script' ) || str_contains( $name, 'page' ) ? $button : $title;
	$put = sourceEdit( $tree, $host, static fn( array $node ): array => $change( $node ) );

	foreach( [ 'builder/save', 'builder/preview' ] as $action )
		$refused[$name. ' '. $action] = sourceCall( $site, $action, [ 'template' => 'page-home', 'tree' => $put, 'texts' => [], 'base' => $open['stamp'] ] )[0];
}

check( 'a source that is none is refused as a save and as a draft, with 403, and nothing is written: a key of the wrong form, a name with capitals, a field outside a loop, a page of the site that is none, a script as an address, a text the site has not', array_values( array_unique( $refused ) ) === [ 403 ] && sourceSnapshot( $site ) === $snapshot );

[ , $loop ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-loop' ] );

// a picture of another place is a slot the site has: a slot that is none is refused like a text that is none, and one the site has is not
$pictures = [];

foreach( [ 'a slot of another page that is none' => '/template/page-home/hero/nothing', 'a slot of a page that is none' => '/template/page-zweite/a/picture' ] as $label => $slot )
	$pictures[$label] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-loop', 'tree' => sourceEdit( $loop['tree'], sourceAt( $loop['tree'], 'image', '~picture' ), static fn( array $node ): array => sourceWith( $node, $slot ) ), 'texts' => [], 'base' => $loop['stamp'] ] );

$has = sourceCall( $site, 'builder/preview', [ 'template' => 'page-loop', 'tree' => sourceEdit( $loop['tree'], sourceAt( $loop['tree'], 'image', '~picture' ), static fn( array $node ): array => sourceWith( $node, '/template/page-home/hero/background' ) ), 'texts' => [], 'base' => $loop['stamp'] ] );

check( 'a picture of another place that the site has not is refused with the code of the source - 403 - and the slot of another page that it has is not refused for that', array_column( $pictures, 0 ) === [ 403, 403 ] && ( $pictures['a slot of another page that is none'][1]['code'] ?? '' ) === 'builder_refused_source' && ( $has[1]['code'] ?? '' ) !== 'builder_refused_source' );

$field = sourceAt( $loop['tree'], 'section-title', '.title' );
$put = static fn( string $written ): int => sourceCall( $site, 'builder/preview', [ 'template' => 'page-loop', 'tree' => sourceEdit( $loop['tree'], $field, static fn( array $node ): array => sourceWith( $node, $written ) ), 'texts' => [], 'base' => $loop['stamp'] ] )[0];

check( 'a field of the element is a source in a loop and only a field the type has - a field the type has not, and the field of a picture where a text is read, are refused - and a field outside a loop is refused', $field !== '' && $put( '.date' ) === 200 && $put( '.slug' ) === 200 && $put( '.nope' ) === 403 && $put( '.photo' ) === 403 );

$fills = [ sourceWith( [ 'n' => 'image', 's' => '~picture', 'a' => [ 'alt' => 'A map' ], 'c' => null ], null, [ 'alt' => '[[/project/company/general/name]]' ] ), sourceWith( [ 'n' => 'image', 's' => '~picture', 'a' => [ 'alt' => 'A map' ], 'c' => null ], '~picture', [ 'alt' => '[[x]]' ] ) ];
$image = sourceAt( $loop['tree'], 'image', '~picture' );
$put = static fn( array $with ): int => sourceCall( $site, 'builder/preview', [ 'template' => 'page-loop', 'tree' => sourceEdit( $loop['tree'], $image, static fn( array $node ): array => $with ), 'texts' => [], 'base' => $loop['stamp'] ] )[0];

check( 'the start of a fill is no value of a picture and no text of a call: a text that holds one is refused with 403', $put( $fills[0] ) === 403 && sourceCall( $site, 'builder/preview', [ 'template' => 'page-loop', 'tree' => sourceEdit( $loop['tree'], sourceAt( $loop['tree'], 'section-title', '.title' ), static fn( array $node ): array => sourceWith( $node, null, [ 'text' => '[[/project/company/general/name]]' ] ) ), 'texts' => [], 'base' => $loop['stamp'] ] )[0] === 403 );

// what a loop shows is a type of elements the project has: a type it has is taken, a type it has not is refused
\Nino\Elements::insertElementType( $site, '/services', [ 'title' => [ 'type' => 'string' ] ] );
$collection = sourceAt( $loop['tree'], 'collection', '/_placeholder' );
$shows = static fn( string $type ): int => sourceCall( $site, 'builder/preview', [ 'template' => 'page-loop', 'tree' => sourceEdit( $loop['tree'], $collection, static fn( array $node ): array => sourceWith( $node, $type ) ), 'texts' => [], 'base' => $loop['stamp'] ] )[0];

// An account that may not read the elements - the door of the Elements panel - is offered no type and names none in a loop that is new, as a draft and as a save: a loop draws its
// elements for every visitor, and the projects of the CRM stood on a public page after an account of the builder alone chose them. Nothing is written for it
\Nino\Elements::insertElementType( $site, '/secrets', [ 'title' => [ 'type' => 'string' ] ] );
\Nino\Elements::insertElement( $site, '/secrets/one', [ 'title' => 'Geheimprojekt' ] );
$closed = sourceSnapshot( $site );
[ , $offered ] = sourceCall( $site, 'builder/keys', [ 'kind' => 'types' ] );
$named = sourceEdit( $loop['tree'], $collection, static fn( array $node ): array => sourceWith( $node, '/secrets' ) );
[ $savedClosed ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-loop', 'tree' => $named, 'texts' => [], 'base' => $loop['stamp'] ] );

check( 'an account without the door of the Elements panel is offered no type, and a loop it names a type in is refused with 403 as a draft and as a save - the example type of the kernel is taken - and nothing is written',
	$offered['types'] === [] && $shows( '/secrets' ) === 403 && $shows( '/services' ) === 403 && $savedClosed === 403 && $shows( '/_placeholder' ) === 200
	&& sourceSnapshot( $site ) === $closed && str_contains( (string) file_get_contents( $sandbox. '/private/templates/page-loop.tpl' ), '/secrets' ) === false );

ninoUser( $site, 'typed@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage', '/_admin/elements/manage' ] );
// The draft is asked as the account that is signed in now: the arrow function holds the data of the site as it was made
$shows = static fn( string $type ): int => sourceCall( $site, 'builder/preview', [ 'template' => 'page-loop', 'tree' => sourceEdit( $loop['tree'], $collection, static fn( array $node ): array => sourceWith( $node, $type ) ), 'texts' => [], 'base' => $loop['stamp'] ] )[0];
check( 'the search of a source in a language the request does not name, or the site does not have, is refused', sourceCall( $site, 'builder/keys', [ 'template' => 'page-home', 'kind' => 'text', 'locale' => null ] )[0] === 400 && sourceCall( $site, 'builder/keys', [ 'template' => 'page-home', 'kind' => 'text', 'locale' => 'xx_XX' ] )[0] === 400 );
[ , $types ] = sourceCall( $site, 'builder/keys', [ 'kind' => 'types' ] );

check( 'a loop shows a type of elements the project has: its types are listed with their titles - the example type of the kernel is none of them - a type it has is taken and a type it has not is refused', $shows( '/services' ) === 200 && $shows( '/nope' ) === 403 && $shows( '/../x' ) === 403 && array_column( $types['types'], 'type' ) === [ '/secrets', '/services' ] );

// A loop that is given another type, and the fields its children read that the type has under other names: the panel writes the new names into the children of that loop and into no
// other, and the page is saved as it was sent. A name that stays where the type lacks the field is no obstacle - it was there before -, and a name that is written new is held to the type
\Nino\Elements::insertElementType( $site, '/team', [ 'name' => [ 'type' => 'string' ], 'bio' => [ 'type' => 'string' ], 'photo' => [ 'type' => 'image', 'width' => 10, 'height' => 10 ], 'url' => [ 'type' => 'string' ] ] );
\Nino\Filesystem::putFileContent( $site, '/templates/page-remap.tpl', "<!-- nino:template-name Remap -->\n[template /templates/html-header]\n[section-wrap id=\"list\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[collection /_placeholder]\n\t\t\t\t[image .image alt=\".title\"]\n\t\t\t\t[section-title .title]\n\t\t\t[/collection]\n\t\t[/section-col]\n[/section-row]\n[/section-wrap]\n[template /templates/html-footer]\n" );
$site['/nino/http/routes']['GET://remap'] = [ 'uri' => '/remap', 'body' => '[template /templates/page-remap]' ];
\Nino\Filesystem::putFileContent( $site, '/config.php', [ '/nino/html/images' => $site['/nino/html/images'], '/nino/html/navs' => [ 'main' ], '/nino/http/routes' => $site['/nino/http/routes'] ] );
$remapped = [];
$call = static fn( string $name, string $field, array $attributes = [] ): array => [ 'n' => $name, 's' => $field, 'a' => $attributes, 'c' => null ];
$gap = [ 't' => "\n\t\t\t\t" ];

// first the type changes and another loop is added, with every field of the first as it was; then the fields of the first loop are the new type's
foreach( [ 'the type is changed and a loop of another type is added' => false, 'the fields of the first loop are those of its new type' => true ] as $label => $renamed ) {

	[ , $page ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-remap' ] );
	$sent = sourceEdit( $page['tree'], sourceAt( $page['tree'], 'section-col' ), static function( array $node ) use ( $renamed, $call, $gap ): array {

		$at = array_keys( array_filter( $node['c'], static fn( array $held ): bool => ( $held['n'] ?? '' ) === 'collection' ) )[0];

		if( $renamed === false ) {
			$node['c'][$at]['s'] = '/team';
			array_splice( $node['c'], $at + 1, 0, [ [ 't' => "\n\t\t\t" ], [ 'n' => 'collection', 's' => '/services', 'a' => [], 'c' => [ $gap, $call( 'text', '.title' ), [ 't' => "\n\t\t\t" ] ] ] ] );

			return $node;
		}

		$node['c'][$at]['c'] = [ $gap, $call( 'image', '.photo', [ 'alt' => '.name' ] ), $gap, $call( 'section-title', '.name' ), [ 't' => "\n\t\t\t" ] ];

		return $node;
	} );
	[ $previewed ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-remap', 'tree' => $sent, 'texts' => [], 'base' => $page['stamp'] ] );
	[ $saved ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-remap', 'tree' => $sent, 'texts' => [], 'base' => $page['stamp'] ] );
	$stored = (string) file_get_contents( $sandbox. '/private/templates/page-remap.tpl' );
	$remapped[$label] = [ $previewed, $saved, str_contains( $stored, '[collection /team' ), str_contains( $stored, '[image .photo' ) && str_contains( $stored, 'alt=".name"' ) && str_contains( $stored, '[section-title .name]' ), str_contains( $stored, '[text .title]' ) && str_contains( $stored, '[collection /services' ) ];
}

check( 'a loop that is given another type is saved with 200 as it stands, the fields of the new type are written into it - a picture field into a picture, a text field into the address of a text - and the loop beside it keeps its own: '. json_encode( $remapped ),
	$remapped === [ 'the type is changed and a loop of another type is added' => [ 200, 200, true, false, true ], 'the fields of the first loop are those of its new type' => [ 200, 200, true, true, true ] ] );

// What a page holds stays the page's: an account without the door of the Elements panel changes the field a loop that stands there shows, and the loop keeps its type
ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
[ , $page ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-remap' ] );
$bio = sourceEdit( $page['tree'], sourceAt( $page['tree'], 'section-title', '.name' ), static fn( array $node ): array => sourceWith( $node, '.bio' ) );
[ $kept ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-remap', 'tree' => $bio, 'texts' => [], 'base' => $page['stamp'] ] );
$stored = (string) file_get_contents( $sandbox. '/private/templates/page-remap.tpl' );

check( 'an account without the door of the Elements panel changes a field of a loop the page holds, 200, and the loop keeps its type', $kept === 200 && str_contains( $stored, '[section-title .bio]' ) && str_contains( $stored, '[collection /team' ) );

// A restore is held to the same rule as a save: a last state whose loops the page loops already is put back by an account without the door of the Elements panel; a last state that brings
// back a loop which an account with the door took off the page - kept by a save of the same step - is not, and nothing is written. Measured: the loop stood on the public page after Restore
[ , $page ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-remap' ] );
[ $ownBack ] = sourceCall( $site, 'builder/restore', [ 'template' => 'page-remap', 'base' => $page['stamp'] ] );
ninoUser( $site, 'typed@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage', '/_admin/elements/manage' ] );
[ , $page ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-remap' ] );
$unlooped = sourceEdit( $page['tree'], sourceAt( $page['tree'], 'section-col' ), static function( array $node ): array {

	$at = array_keys( array_filter( $node['c'], static fn( array $held ): bool => ( $held['n'] ?? '' ) === 'collection' && ( $held['s'] ?? '' ) === '/services' ) )[0];
	array_splice( $node['c'], $at - 1, 2 );

	return $node;
} );
[ $taken ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-remap', 'tree' => $unlooped, 'texts' => [], 'base' => $page['stamp'] ] );
ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
[ , $page ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-remap' ] );
$closed = sourceSnapshot( $site );
[ $backStatus, $back ] = sourceCall( $site, 'builder/restore', [ 'template' => 'page-remap', 'base' => $page['stamp'] ] );
$refused = [ $ownBack, $taken, $page['unback'] ?? null, $backStatus, $back['code'] ?? null, sourceSnapshot( $site ) === $closed, str_contains( (string) file_get_contents( $sandbox. '/private/templates/page-remap.tpl' ), '[collection /services' ) ];
ninoUser( $site, 'typed@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage', '/_admin/elements/manage' ] );
[ , $page ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-remap' ] );
[ $typedBack ] = sourceCall( $site, 'builder/restore', [ 'template' => 'page-remap', 'base' => $page['stamp'] ] );

check( 'a restore brings back no loop the page does not hold for an account without the door of the Elements panel - its own last state is put back (200), one with a loop an admin took off is refused with 403 and the code of the source, the screen is told so, and nothing is written - and an account with the door puts it back: '. json_encode( $refused ),
	$refused === [ 200, 200, 'builder_refused_source', 403, 'builder_refused_source', true, false ] && $typedBack === 200 && str_contains( (string) file_get_contents( $sandbox. '/private/templates/page-remap.tpl' ), '[collection /services' ) );

// The same at the build step: an account of the build with the door takes the block that holds the loops off the page, and an account of the build without it may not put it back
ninoUser( $site, 'builder@example.com', [ '/_admin/builder/manage', '/_admin/builder/build/*', '/_admin/routes/manage', '/_admin/elements/manage' ] );
[ , $page ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-remap' ] );
$unblocked = [];

foreach( $page['tree'] as $node ) {

	if( ( $node['a']['id'] ?? '' ) === 'list' ) {

		if( $unblocked !== [] && isset( end( $unblocked )['t'] ) === true )
			array_pop( $unblocked );

		continue;
	}

	$unblocked[] = $node;
}

[ $taken ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-remap', 'tree' => $unblocked, 'texts' => [], 'base' => $page['stamp'] ] );
ninoUser( $site, 'build@example.com', [ '/_admin/builder/manage', '/_admin/builder/build/*', '/_admin/routes/manage' ] );
[ , $page ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-remap' ] );
$closed = sourceSnapshot( $site );
[ $backStatus, $back ] = sourceCall( $site, 'builder/restore', [ 'template' => 'page-remap', 'base' => $page['stamp'] ] );
$refused = [ $taken, $page['unback'] ?? null, $backStatus, $back['code'] ?? null, sourceSnapshot( $site ) === $closed, str_contains( (string) file_get_contents( $sandbox. '/private/templates/page-remap.tpl' ), '[collection /team' ) ];
ninoUser( $site, 'builder@example.com', [ '/_admin/builder/manage', '/_admin/builder/build/*', '/_admin/routes/manage', '/_admin/elements/manage' ] );
[ , $page ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-remap' ] );
[ $builderBack ] = sourceCall( $site, 'builder/restore', [ 'template' => 'page-remap', 'base' => $page['stamp'] ] );
ninoUser( $site, 'typed@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage', '/_admin/elements/manage' ] );

check( 'at the build step a restore brings back no block with a loop for an account without the door of the Elements panel - 403 with the code of the source, the screen is told so, nothing is written - and an account of the build with the door puts it back: '. json_encode( $refused ),
	$refused === [ 200, 'builder_refused_source', 403, 'builder_refused_source', true, false ] && $builderBack === 200 && str_contains( (string) file_get_contents( $sandbox. '/private/templates/page-remap.tpl' ), '[collection /team' ) );

// A table is a call that holds nodes and has a text for its first word: its ~name is a text and no type of elements. The page builder gives each new table the text ~table, and a table
// of rows, of a loop of rows or of nothing but its text is saved as it was sent - a loop is the call that has no source of its own, and its first word is its type
$column = sourceAt( $loop['tree'], 'section-col' );
$cell = static fn( string $field ): array => [ 'n' => 'table-cell', 's' => $field, 'a' => [], 'c' => null ];
$row = static fn( array $cells ): array => [ 'n' => 'table-row', 's' => '', 'a' => [], 'c' => $cells ];
$tables = [
	'a table of a text' => [ [ 'n' => 'table', 's' => '~table', 'a' => [], 'c' => [] ], '[table ~table][/table]' ],
	'a table of rows' => [ [ 'n' => 'table', 's' => '', 'a' => [], 'c' => [ $row( [ $cell( '' ), $cell( '' ) ] ) ] ], '[table-row][table-cell][table-cell][/table-row]' ],
	'a table of a loop of rows' => [ [ 'n' => 'table', 's' => '~table', 'a' => [], 'c' => [ [ 'n' => 'collection', 's' => '/_placeholder', 'a' => [], 'c' => [ $row( [ $cell( '.title' ), $cell( '.text' ) ] ) ] ] ] ], '[collection /_placeholder][table-row][table-cell .title][table-cell .text][/table-row][/collection][/table]' ],
];
$saved = [];

foreach( $tables as $label => [ $table, $written ] ) {

	$withTable = sourceEdit( $loop['tree'], $column, static function( array $node ) use ( $table ): array { $node['c'][] = $table; return $node; } );
	[ $status ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-loop', 'tree' => $withTable, 'texts' => [], 'base' => $loop['stamp'] ] );
	[ $saveStatus, $answer ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-loop', 'tree' => $withTable, 'texts' => [ '/template/page-loop/list/table' => [ 'de_DE' => 'A | B' ] ], 'base' => $loop['stamp'] ] );
	$stored = (string) file_get_contents( $sandbox. '/private/templates/page-loop.tpl' );
	$saved[$label] = [ $status, $saveStatus, str_contains( $stored, $written ) === true && str_contains( $stored, '[/table]' ) === true ];
	[ , $loop ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-loop' ] );
}

check( 'a table with a text, with rows and with a loop of rows is previewed and saved as it was sent, 200 each - a call that holds nodes is a loop only where it has no source of its own'. ( $saved === array_fill_keys( array_keys( $tables ), [ 200, 200, true ] ) ? '' : ' - '. json_encode( $saved ) ),
	$saved === array_fill_keys( array_keys( $tables ), [ 200, 200, true ] ) );

// the one who designs chooses every source without the development, and a source that is chosen gives no right to write markup in the same request; the one who may only write the
// content chooses none, whatever the source: the type of a loop, the field of an element and a text are refused for it - and nothing is written
$choose = static fn( array $tree, string $type, array $more = [] ): array => sourceEdit( sourceEdit( $tree, $collection, static fn( array $node ): array => sourceWith( $node, $type ) ), $field, static fn( array $node ): array => sourceWith( $node, '.title' ) ) + $more;
$ask = static function( array $tree ) use ( &$site, &$loop ): int {
	return sourceCall( $site, 'builder/preview', [ 'template' => 'page-loop', 'tree' => $tree, 'texts' => [], 'base' => $loop['stamp'] ] )[0];
};
$withMarkup = static function( array $tree ) use ( $collection ): array {
	$tree[(int) explode( '.', $collection )[0]]['c'][] = [ 'n' => 'html', 's' => '', 'a' => [], 'c' => [ [ 't' => '<b>x</b>' ] ] ];
	return $tree;
};
$designs = [ $ask( $choose( $loop['tree'], '/services' ) ), $ask( $withMarkup( $choose( $loop['tree'], '/services' ) ) ) ];

ninoUser( $site, 'content@example.com', [ '/_admin/builder/manage', '/_admin/builder/content/*' ] );
$beforeContent = sourceSnapshot( $site );
$content = [ $ask( $choose( $loop['tree'], '/services' ) ), $ask( sourceEdit( $loop['tree'], $field, static fn( array $node ): array => sourceWith( $node, '.date' ) ) ), $ask( sourceEdit( $loop['tree'], $field, static fn( array $node ): array => sourceWith( $node, '~other' ) ) ) ];
$registryNow = \Nino\Components::components( $site );
$flags = array_map( static fn( array $schema ): bool => $schema['loop'], \Nino\Modules\Builder\Tree::schemas( $site, [], $registryNow, [ 'collection', 'collection-list', 'table', 'collection-filter' ] ) );

check( 'the design chooses the type of a loop and a field of its elements without the development - and a request that chooses a source and writes markup is a 403 - while the content step is refused each source, and nothing is written for it',
	$designs === [ 200, 403 ] && $content === [ 403, 403, 403 ] && sourceSnapshot( $site ) === $beforeContent );
$through = array_map( static fn( array $schema ): bool => ( $schema['through'] ?? null ) === true, \Nino\Modules\Builder\Tree::schemas( $site, [], $registryNow, [ 'collection', 'collection-list', 'section-col' ] ) );
check( 'the schema tells which components pass what they hold through to the container around them: the collection does, the list and the column do not',
	$through === [ 'collection' => true, 'collection-list' => false, 'section-col' => false ] );
check( 'a loop is a component that holds nodes and says which elements by its sort, its window and its query: the collection and the list are loops, and the filter and the table, which hold one, are none',
	$flags === [ 'collection' => true, 'collection-list' => true, 'table' => false, 'collection-filter' => false ] );

ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
$snapshot = sourceSnapshot( $site );

$text = [ '/template/page-contact/hero/title' => [ 'de_DE' => 'Fremd' ], '/project/company/general/name' => [ 'de_DE' => 'Gekapert' ] ];
$status = [ sourceCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $tree, 'texts' => [ '/project/company/general/name' => [ 'de_DE' => 'Gekapert' ] ], 'base' => $open['stamp'] ] )[0], sourceCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $tree, 'texts' => [ '/template/page-contact/hero/title' => [ 'de_DE' => 'Fremd' ] ], 'base' => $open['stamp'] ] )[0] ];

check( 'the words of a key that is not the page\'s - a key of the project, a key of another page - are never written, whatever the request says: 403 and nothing is written', $status === [ 403, 403 ] && sourceSnapshot( $site ) === $snapshot && ( \Nino\Text::values( $site, '/project/company/general' )['/project/company/general/name']['de_DE'] ?? '' ) === 'Muster GmbH' );

[ $status, $found ] = sourceCall( $site, 'builder/keys', [ 'template' => 'page-home', 'kind' => 'text', 'query' => '' ] );
[ , $byText ] = sourceCall( $site, 'builder/keys', [ 'template' => 'page-home', 'kind' => 'text', 'query' => 'erstens' ] );
[ , $byName ] = sourceCall( $site, 'builder/keys', [ 'template' => 'page-home', 'kind' => 'text', 'query' => 'name' ] );
$keys = array_column( $found['entries'] ?? [], 'key' );

check( 'the texts are found by name or by text, with no search put in: the keys of the page stand first, the keys of other places are in the list, and what a search names is what it finds', $status === 200 && $keys !== [] && str_starts_with( $keys[0], '/template/page-home/' ) && in_array( '/project/company/general/name', $keys, true ) === true
	&& array_column( $byText['entries'], 'key' ) === [ '/template/page-home/start-1/text' ] && in_array( '/project/company/general/name', array_column( $byName['entries'], 'key' ), true ) === true );

ninoUser( $site, 'content@example.com', [ '/_admin/builder/manage', '/_admin/builder/content/*' ] );

check( 'the choice of a source is for the one who designs: the one who may change the content gets 403 from the search and from the fields of a type', sourceCall( $site, 'builder/keys', [ 'template' => 'page-home', 'kind' => 'text' ] )[0] === 403 && sourceCall( $site, 'builder/keys', [ 'kind' => 'fields', 'type' => '/_placeholder' ] )[0] === 403 );

ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
[ , $fields ] = sourceCall( $site, 'builder/keys', [ 'kind' => 'fields', 'type' => '/_placeholder' ] );

check( 'the fields of the elements of a type are the fields of its model and the three every element has', array_keys( $fields['fields'] ) === [ 'id', 'uri', 'slug', 'title', 'text', 'image', 'date', 'price', 'link' ] && sourceCall( $site, 'builder/keys', [ 'kind' => 'fields', 'type' => '/../x' ] )[1]['fields'] === [] );

// the alt of a picture is read as a text of its own - a designer writes it - and an address from a text that runs a script is not written
$image = sourceAt( $loop['tree'], 'image', '~picture' );
$alt = sourceEdit( $loop['tree'], $image, static fn( array $node ): array => sourceWith( $node, null, [ 'alt' => '~alt' ] ) );
[ $okStatus ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-loop', 'tree' => $alt, 'texts' => [ '/template/page-loop/list/alt' => [ 'de_DE' => 'Eine Karte', 'en_US' => 'A map' ] ], 'base' => $loop['stamp'] ] );
$altWords = \Nino\Text::values( $site, '/template/page-loop' )['/template/page-loop/list/alt'] ?? [];

check( 'the alt of a picture is a source like a text: a new key of the page, saved as plain text in each language', $okStatus === 200 && $altWords === [ 'de_DE' => 'Eine Karte', 'en_US' => 'A map' ] );

// F9: a template that is not read as it stands says where
\Nino\Filesystem::putFileContent( $site, '/templates/page-broken.tpl', "[template /templates/html-header]\n[section-wrap id=\"x\"]\n\t[section-row]\n[/section-wrap]\n" );
[ $status, $broken ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-broken' ] );

check( 'a template whose reading stops says the line where it does - the block that is not closed stands in line 3 - as a 409 with the name of the page, and nothing is changed', $status === 409 && ( $broken['code'] ?? '' ) === 'builder_unreadable' && ( $broken['params'][0] ?? '' ) === 'page-broken' && ( $broken['params'][1] ?? 0 ) === 3 );

// ...and the page it is said of is called by its name where it has one, and by its frame's name for a frame
$homeSource = (string) file_get_contents( $sandbox. '/private/templates/page-home.tpl' );
$homeUri = (string) ( array_values( array_filter( \Nino\Pages::all( $site ), static fn( array $page ): bool => $page['template'] === 'page-home' ) )[0]['uri'] ?? '' );
foreach( [ 'de_DE' => 'Startseite', 'en_US' => 'Start page' ] as $language => $name ) {

	$texts = \Nino\Filesystem::getFileContent( $site, '/text/'. $language. '.php', [] );
	$texts['[[/_nino/webpage'. $homeUri. '/name]]'] = $name;
	\Nino\Filesystem::putFileContent( $site, '/text/'. $language. '.php', $texts );
}
\Nino\Filesystem::putFileContent( $site, '/templates/page-home.tpl', "[template /templates/html-header]\n[section-wrap id=\"x\"]\n\t[section-row]\n[/section-wrap]\n" );
[ , $named ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$homeNames = array_column( array_filter( \Nino\Pages::all( $site ), static fn( array $page ): bool => $page['template'] === 'page-home' ), 'names' );
\Nino\Filesystem::putFileContent( $site, '/templates/page-home.tpl', $homeSource );
ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );

check( 'the sentence of a template that cannot be read names the page by the name it has in the language of the view and never by the file',
	$homeNames !== [] && ( $named['params'][0] ?? '' ) === ( $homeNames[0][\Nino\Admin\Admin::contentLocale( $site )] ?? '' ) && ( $named['params'][0] ?? '' ) !== 'page-home' );


// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nB. The pictures\n";

// The pictures are made with gd, as the pictures of the kernel's own suites are: a php without it leaves this part out and says so
if( function_exists( 'imagecreatetruecolor' ) === false )
	echo "  note  - gd is not there: the part about the pictures is left out\n";
else {


	$uri = '/template/page-loop/list/picture';
	$slotOf = static function( string $at ) use ( &$site ): array {
		$config = \Nino\Filesystem::getFileContent( $site, '/config.php', [] );
		return (array) ( $config['/nino/html/images'][$at] ?? [] );
	};
	$path = static fn( string $file ): string => \Nino\Filesystem::path( $site, '/images/'. $file );

	[ , $loop ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-loop' ] );
	$snapshot = sourceSnapshot( $site );
	sourceUpload();
	[ $status, $up ] = sourceCall( $site, 'builder/upload', [ 'template' => 'page-loop', 'uri' => $uri ] );
	$first = (string) ( $up['file'] ?? '' );
	$after = sourceSnapshot( $site );

	check( 'a picture is made at once under a name of its own - the slot, the mark of an upload, the size the slot has - and nothing else is written: not the slot, not the template, not a word', $status === 200 && \Nino\Modules\Builder\Pictures::isStaged( $uri, $first ) === true && is_file( $path( $first ) ) === true
		&& array_diff_assoc( $snapshot, $after ) === [] && count( array_diff_key( $after, $snapshot ) ) === 1 && $slotOf( $uri )['filename'] === null && str_contains( (string) ( $up['url'] ?? '' ), $first ) );

	[ $status, $draft ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-loop', 'tree' => $loop['tree'], 'texts' => [], 'pictures' => [ $uri => [ 'file' => $first ] ] ] );
	$request = sourceFresh( $site );
	ninoVisit( $request, '/?'. ( $draft['query'] ?? 'none' ) );
	$drawn = \Nino\Html::renderHtml( $request, '[template /templates/page-loop]' );

	check( 'the draft draws the picture that is chosen and not saved, and the slot of the project has none', $status === 200 && str_contains( $drawn, $first ) === true && $slotOf( $uri )['filename'] === null );

	[ $status ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-loop', 'tree' => $loop['tree'], 'texts' => [], 'pictures' => [ $uri => [ 'file' => $first ] ], 'base' => $loop['stamp'] ] );

	check( 'a save gives the file to the slot', $status === 200 && $slotOf( $uri )['filename'] === $first && is_file( $path( $first ) ) === true );

	// the next picture replaces it, and the one before stays one save - then it goes; the one that is the slot's is never taken away
	$files = [ $first ];

	foreach( [ 1, 2 ] as $round ) {

		[ , $loop ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-loop' ] );
		sourceUpload( 'jpeg' );
		$next = (string) sourceCall( $site, 'builder/upload', [ 'template' => 'page-loop', 'uri' => $uri ] )[1]['file'];
		$files[] = $next;
		sourceCall( $site, 'builder/save', [ 'template' => 'page-loop', 'tree' => $loop['tree'], 'texts' => [], 'pictures' => [ $uri => [ 'file' => $next ] ], 'base' => $loop['stamp'] ] );

		if( $round === 1 )
			$middle = [ is_file( $path( $files[0] ) ), is_file( $path( $files[1] ) ) ];
	}

	check( 'a picture that is replaced stays one save and is taken away with the next, and the file of the slot is there', $middle === [ true, true ] && is_file( $path( $files[0] ) ) === false && is_file( $path( $files[1] ) ) === true && $slotOf( $uri )['filename'] === $files[2] && is_file( $path( $files[2] ) ) === true );

	// what is not the page's: another page's slot, the file of another slot, a file that is no upload's, bytes that are no picture
	[ , $loop ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-loop' ] );
	$snapshot = sourceSnapshot( $site );
	sourceUpload();
	$strange = [ sourceCall( $site, 'builder/upload', [ 'template' => 'page-loop', 'uri' => '/template/page-home/hero/background', 'width' => 100, 'height' => 100 ] )[0], sourceCall( $site, 'builder/upload', [ 'template' => 'page-loop', 'uri' => '/project/logo', 'width' => 100, 'height' => 100 ] )[0] ];
	sourceUpload( 'bytes' );
	$strange[] = sourceCall( $site, 'builder/upload', [ 'template' => 'page-loop', 'uri' => $uri ] )[0];

	check( 'a picture is made for a slot of the page and for nothing else - a slot of another page and a slot outside the namespaces are 403, bytes that are no picture 400 - and nothing is made', $strange === [ 403, 403, 400 ] && sourceSnapshot( $site ) === $snapshot );

	[ , $home ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
	sourceUpload();
	$other = (string) sourceCall( $site, 'builder/upload', [ 'template' => 'page-home', 'uri' => '/template/page-home/hero/background' ] )[1]['file'];
	$snapshot = sourceSnapshot( $site );
	$give = static fn( string $file ): int => sourceCall( $site, 'builder/save', [ 'template' => 'page-loop', 'tree' => $loop['tree'], 'texts' => [], 'pictures' => [ $uri => [ 'file' => $file ] ], 'base' => $loop['stamp'] ] )[0];

	check( 'a slot is given the file that was made for it and no other: the file of another slot, a file of the project that no upload made and a name that is none are 403, and nothing is written', [ $give( $other ), $give( 'template/page-home/hero/background.svg' ), $give( '../config.php' ) ] === [ 403, 403, 403 ] && sourceSnapshot( $site ) === $snapshot );

	// what nobody is given is taken away: by the one who gives it up, and after a day - and what a slot reads is never
	$unstaged = sourceCall( $site, 'builder/unstage', [ 'template' => 'page-loop', 'files' => [ $other, $files[2], 'template/page-loop/list/x.s123456789abc.1x1.png' ] ] )[1]['removed'] ?? -1;
	$mine = $path( $other ) !== '' && is_file( $path( $other ) );
	$removed = sourceCall( $site, 'builder/unstage', [ 'template' => 'page-home', 'files' => [ $other ] ] )[1]['removed'] ?? -1;
	sourceUpload();
	$old = (string) sourceCall( $site, 'builder/upload', [ 'template' => 'page-loop', 'uri' => $uri ] )[1]['file'];
	sourceUpload();
	$young = (string) sourceCall( $site, 'builder/upload', [ 'template' => 'page-loop', 'uri' => $uri ] )[1]['file'];
	touch( $path( $old ), time() - 2 * \Nino\Modules\Builder\Pictures::TTL );
	sourceCall( $site, 'builder/open', [ 'template' => 'page-loop' ] );

	check( 'what nobody is given is taken away - by the one who gives it up, never for another page, never what a slot reads - and when a page is opened after a day', $unstaged === 0 && $mine === true && $removed === 1 && is_file( $path( $other ) ) === false && is_file( $path( $old ) ) === false && is_file( $path( $young ) ) === true && is_file( $path( $files[2] ) ) === true );

	// a slot of another page that the page reads is read and no more: a request that names it with a size and a file would make it the page's - it is 403, and the slot stays as it is
	$strange = '/template/page-home/hero/background';
	$kept = $slotOf( $strange );
	$foreign = sourceEdit( $loop['tree'], sourceAt( $loop['tree'], 'image', '~picture' ), static fn( array $node ): array => sourceWith( $node, $strange ) );
	$snapshot = sourceSnapshot( $site );

	check( 'a slot of another page is read by the page and never written by it: naming it among the pictures of the request is 403, nothing is written, and the slot has its file',
		sourceCall( $site, 'builder/save', [ 'template' => 'page-loop', 'tree' => $foreign, 'texts' => [], 'pictures' => [ $strange => [ 'label' => 'Mine', 'width' => 10, 'height' => 10 ] ], 'base' => $loop['stamp'] ] )[0] === 403 && sourceSnapshot( $site ) === $snapshot && $slotOf( $strange ) === $kept && $kept['filename'] !== null );

	// a picture that was made and is gone - taken away after a day, or by hand - is told as it is, and the page is not saved with a slot that has no file
	sourceUpload();
	$lost = (string) sourceCall( $site, 'builder/upload', [ 'template' => 'page-loop', 'uri' => $uri ] )[1]['file'];
	unlink( $path( $lost ) );
	$snapshot = sourceSnapshot( $site );
	[ $status, $answer ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-loop', 'tree' => $loop['tree'], 'texts' => [], 'pictures' => [ $uri => [ 'file' => $lost ] ], 'base' => $loop['stamp'] ] );

	check( 'a file that was made for a slot and is gone is no file to give: the save is a 409 that says the picture is gone, and nothing is written', $status === 409 && ( $answer['code'] ?? '' ) === 'builder_picture_gone' && sourceSnapshot( $site ) === $snapshot );

	// a slot that is new is made by the save, with its label and its size, where a source reads it - and none for what nothing reads
	sourceUpload();
	$photoFile = (string) ( sourceCall( $site, 'builder/upload', [ 'template' => 'page-loop', 'uri' => '/template/page-loop/list/photo', 'width' => 800, 'height' => 600 ] )[1]['file'] ?? '' );
	$image = sourceAt( $loop['tree'], 'image', '~picture' );
	$photo = sourceEdit( $loop['tree'], $image, static fn( array $node ): array => sourceWith( $node, '~photo' ) );
	[ $status ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-loop', 'tree' => $photo, 'texts' => [], 'pictures' => [ '/template/page-loop/list/photo' => [ 'label' => 'Photo', 'width' => 800, 'height' => 600, 'file' => $photoFile ], '/template/page-loop/list/ghost' => [ 'label' => 'Ghost', 'width' => 10, 'height' => 10 ] ], 'base' => $loop['stamp'] ] );
	$new = $slotOf( '/template/page-loop/list/photo' );

	check( 'a new slot is made by the save with the label, the size and the file of the request where a source of the page reads it - a slot nothing reads is not made - and the slot that is no longer read goes', $status === 200 && ( $new['label'] ?? '' ) === 'Photo' && ( $new['width'] ?? 0 ) === 800 && ( $new['filename'] ?? '' ) === $photoFile
		&& $slotOf( '/template/page-loop/list/ghost' ) === [] && $slotOf( $uri ) === [] );

	// the one who changes the content exchanges a picture and its alt: the way is the same - made at once, given by the save - and needs no step of the design
	ninoUser( $site, 'content@example.com', [ '/_admin/builder/manage', '/_admin/builder/content/*' ] );
	[ , $loop ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-loop' ] );
	sourceUpload();
	[ $made, $up ] = sourceCall( $site, 'builder/upload', [ 'template' => 'page-loop', 'uri' => '/template/page-loop/list/photo' ] );
	[ $saved ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-loop', 'tree' => $loop['tree'], 'texts' => [ '/template/page-loop/list/alt' => [ 'de_DE' => 'Eine neue Karte' ] ], 'pictures' => [ '/template/page-loop/list/photo' => [ 'file' => (string) ( $up['file'] ?? '' ) ] ], 'base' => $loop['stamp'] ] );

	check( 'the one who changes the content exchanges the picture of a slot of the page and its alt text: the picture is made, given by the save and read back, the alt text is the new one - and the way needs no right of the design', $made === 200 && $saved === 200 && $slotOf( '/template/page-loop/list/photo' )['filename'] === ( $up['file'] ?? '' ) && ( \Nino\Text::values( $site, '/template/page-loop' )['/template/page-loop/list/alt']['de_DE'] ?? '' ) === 'Eine neue Karte' );
	ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
}

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nC. The blocks of the project\n";

ninoUser( $site, 'designer-blocks@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage', '/_admin/probe/keep' ] );
[ , $home ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$cards = (string) array_search( 'start', array_map( static fn( array $node ): string => (string) ( $node['a']['id'] ?? '' ), $home['tree'] ), true );
$hero = (string) array_search( 'hero', array_map( static fn( array $node ): string => (string) ( $node['a']['id'] ?? '' ), $home['tree'] ), true );
$mine = static fn( array $with = [] ): array => $with + [ 'template' => 'page-home', 'tree' => $home['tree'], 'at' => $cards, 'key' => 'karten', 'name' => 'Vier Karten', 'description' => 'Eine Zeile über vier Karten', 'category' => 'content', 'texts' => $home['texts'], 'pictures' => [] ];
$before = sourceSnapshot( $site );
[ $status, $made ] = sourceCall( $site, 'builder/keep', $mine() );
$after = sourceSnapshot( $site );
unset( $site['./nino/blocks/state'] );
$folder = $sandbox. '/private/blocks/karten';
$meta = json_decode( (string) @file_get_contents( $folder. '/block.json' ), true );
$kernel = \Nino\Blocks::get( $site, 'karten' );
$added = array_keys( array_diff_key( $after, $before ) );
sort( $added );

check( 'a block of the page is a block of the project: its three kinds of files below private/blocks/ and nothing outside it, the kernel lists it as the project\'s own and reads its tree and the words of the page in each language back',
	$status === 200 && ( $made['key'] ?? '' ) === 'karten' && $added === array_map( static fn( string $file ): string => '/private/blocks/karten/'. $file, [ 'block.json', 'block.tpl', 'text/de_DE.json', 'text/en_US.json' ] ) && array_diff_assoc( $before, $after ) === []
	&& ( $meta['name']['de_DE'] ?? '' ) === 'Vier Karten' && $meta['category'] === 'content' && ( $kernel['origin'] ?? '' ) === 'project' && $kernel['id'] === 'start' && $kernel['texts']['de_DE']['title'] === 'Was Du findest' && $kernel['texts']['en_US']['1-text'] === 'Erstens (en)'
	&& scandir( $sandbox. '/private/blocks' ) === [ '.', '..', 'karten' ] );

[ , $listed ] = sourceCall( $site, 'builder/blocks' );
$entries = array_column( $listed['blocks'], null, 'key' );
[ $status, $block ] = sourceCall( $site, 'builder/block', [ 'key' => 'karten' ] );

check( 'it is in the dialog with the origin of the project, may be taken away there and is put in like any block: its tree and its words; a block of Basis is not the project\'s',
	( $entries['karten']['own'] ?? false ) === true && $entries['karten']['origin']['kind'] === 'project' && ( $entries['hero-full']['own'] ?? true ) === false && $status === 200 && $block['id'] === 'start' && count( $block['slots'] ) === 8 );

// the way to keep a block of a page as a block of the project: the list says it is open to the account that the answerer allows - and the preview of a page says nothing of the blocks that are built like one
[ , $now ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
[ , $seen ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-home', 'tree' => $now['tree'], 'texts' => [], 'look' => null, 'page' => '' ] );
ninoUser( $site, 'designer-plain@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
[ , $plain ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-home', 'tree' => $now['tree'], 'texts' => [], 'look' => null, 'page' => '' ] );
[ , $list ] = sourceCall( $site, 'builder/list' );
ninoUser( $site, 'designer-blocks@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage', '/_admin/probe/keep' ] );
[ , $listed ] = sourceCall( $site, 'builder/list' );

check( 'the list says the way to keep a block of a page is open to the account that the answerer of the hook allows and to no other, and the preview of a page has no word of the blocks that are built like one of the project',
	( $listed['keep'] ?? false ) === true && ( $list['keep'] ?? true ) === false && isset( $seen['own'] ) === false && isset( $plain['own'] ) === false && isset( $listed['bridge'] ) === false );


// what is not made: free markup, what is not the block's own, a key that is taken or no key, a name, a category, a place that is no block, the account that may not design
[ , $contact ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-contact' ] );
$details = (string) array_search( 'details', array_map( static fn( array $node ): string => (string) ( $node['a']['id'] ?? '' ), $contact['tree'] ), true );
$before = sourceSnapshot( $site );
$tries = [
	'free markup'				=> [ 'tree' => sourceEdit( $home['tree'], $cards. '.'. sourceAt( $home['tree'][(int) $cards]['c'], 'section-col', '' ), static fn( array $node ): array => array_replace( $node, [ 'c' => array_merge( [ [ 't' => "\n\t\t\t<p>free</p>\n\t\t\t" ] ], array_slice( $node['c'], 1 ) ) ] ) ), 'key' => 'formular' ],
	'a script as the target of a link'	=> [ 'tree' => sourceEdit( $home['tree'], $cards. '.'. sourceFind( $home['tree'][(int) $cards]['c'], static fn( array $node ): bool => ( $node['a']['href'] ?? '' ) === 'page:/contact' ) , static fn( array $node ): array => sourceWith( $node, null, [ 'href' => 'javascript:alert(1)' ] ) ), 'key' => 'ziel' ],
	'a script in entities as a target'	=> [ 'tree' => sourceEdit( $home['tree'], $cards. '.'. sourceFind( $home['tree'][(int) $cards]['c'], static fn( array $node ): bool => ( $node['a']['href'] ?? '' ) === 'page:/contact' ) , static fn( array $node ): array => sourceWith( $node, null, [ 'href' => '&#106;avascript:alert(1)' ] ) ), 'key' => 'ziel' ],
	'a link to a host without a scheme'	=> [ 'tree' => sourceEdit( $home['tree'], $cards. '.'. sourceFind( $home['tree'][(int) $cards]['c'], static fn( array $node ): bool => ( $node['a']['href'] ?? '' ) === 'page:/contact' ) , static fn( array $node ): array => sourceWith( $node, null, [ 'href' => '//evil.example' ] ) ), 'key' => 'ziel' ],
	'a script as the text of a link'	=> [ 'tree' => sourceEdit( $home['tree'], $cards. '.'. sourceFind( $home['tree'][(int) $cards]['c'], static fn( array $node ): bool => ( $node['a']['href'] ?? '' ) === 'page:/contact' ) , static fn( array $node ): array => sourceWith( $node, null, [ 'href' => '~title' ] ) ), 'texts' => [ '/template/page-home/start-3/title' => [ 'de_DE' => 'java&#115;cript:alert(1)', 'en_US' => 'Three' ] ] + $home['texts'], 'key' => 'ziel' ],
	'a value the register refuses'	=> [ 'tree' => sourceEdit( $home['tree'], $cards. '.'. sourceAt( $home['tree'][(int) $cards]['c'], 'section-title', '~title' ), static fn( array $node ): array => sourceWith( $node, null, [ 'tag' => 'h9' ] ) ), 'key' => 'kaputt-neu' ],
	'free markup of a form'		=> [ 'template' => 'page-contact', 'tree' => $contact['tree'], 'at' => $details, 'texts' => $contact['texts'], 'key' => 'formular' ],
	'a foreign source'	=> [ 'at' => $hero, 'key' => 'kopf' ],
	'a key that is taken'	=> [ 'key' => 'karten' ],
	'a key of Basis'		=> [ 'key' => 'hero-full' ],
	'a path'						=> [ 'key' => '../karten' ],
	'a folder'					=> [ 'key' => 'a/b' ],
	'capitals'					=> [ 'key' => 'Karten2' ],
	'no key'						=> [ 'key' => '' ],
	'a name with markup'	=> [ 'key' => 'neu', 'name' => 'Eine <b>Zeile</b>' ],
	'the category of a frame'	=> [ 'key' => 'neu', 'category' => 'frame' ],
	'no block at the place'		=> [ 'key' => 'neu', 'at' => '0' ],
	'a place that is none'		=> [ 'key' => 'neu', 'at' => '99' ],
];
$answers = [];
$private = scandir( $sandbox. '/private' );

foreach( $tries as $name => $with )
	$answers[$name] = sourceCall( $site, 'builder/keep', $mine( $with ) );

$statuses = array_map( static fn( array $answer ): int => $answer[0], $answers );

check( 'what is not a block is not made, and nothing is written for it: free markup, a text or a picture of another place, a key that is taken - the project\'s and the kernel\'s - or is no slug, a name with markup, a category that is no one, a place that is no block',
	array_values( array_unique( $statuses ) ) !== [] && array_diff( $statuses, [ 400, 404, 409 ] ) === [] && sourceSnapshot( $site ) === $before && scandir( $sandbox. '/private/blocks' ) === [ '.', '..', 'karten' ] && scandir( $sandbox. '/private' ) === $private && ( $answers['free markup'][1]['code'] ?? '' ) === 'builder_own_locked' && ( $answers['a foreign source'][1]['code'] ?? '' ) === 'builder_own_foreign' && ( $answers['a value the register refuses'][1]['code'] ?? '' ) === 'builder_own_invalid' && array_unique( [ $answers['a script as the target of a link'][1]['code'] ?? '', $answers['a script in entities as a target'][1]['code'] ?? '', $answers['a link to a host without a scheme'][1]['code'] ?? '', $answers['a script as the text of a link'][1]['code'] ?? '' ] ) === [ 'builder_own_address' ] );

ninoUser( $site, 'content@example.com', [ '/_admin/builder/manage', '/_admin/builder/content/*' ] );
$before = sourceSnapshot( $site );

check( 'only the one who holds the right to keep a block makes a block of the project from a page: the one who changes the content - and the one who designs without that right - gets 403 and nothing is written', sourceCall( $site, 'builder/keep', $mine( [ 'key' => 'neu' ] ) )[0] === 403 && ( ninoUser( $site, 'designer0@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*' ] ) || true ) && sourceCall( $site, 'builder/keep', $mine( [ 'key' => 'neu' ] ) )[0] === 403 && array_diff_key( sourceSnapshot( $site ), [ 'config' => 1 ] ) === array_diff_key( $before, [ 'config' => 1 ] ) );

// the right to keep a block alone reads no page: the page is opened by the door and the step of the Builder, and a hand-made tree names no page that the account may not open
ninoUser( $site, 'blocks-alone@example.com', [ '/_admin/probe/keep' ] );
$before = sourceSnapshot( $site );
[ $alone, $leak ] = sourceCall( $site, 'builder/keep', $mine( [ 'key' => 'leck' ] ) );

check( 'a block of a page is not taken over by an account that holds the right to keep a block and no right of the Builder: 403, no block is written and no text of the page is read',
	$alone === 403 && is_dir( $sandbox. '/private/blocks/leck' ) === false && array_diff_key( sourceSnapshot( $site ), [ 'config' => 1 ] ) === array_diff_key( $before, [ 'config' => 1 ] ) && str_contains( json_encode( $leak ), 'Karten' ) === false );


ninoUser( $site, 'designer-blocks2@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage', '/_admin/probe/keep' ] );

// a block is taken away only where it is the project's and listed: not one of Basis, not a path, not a folder that holds what is no block
mkdir( $sandbox. '/private/blocks/kaputt', 0755 );
file_put_contents( $sandbox. '/private/blocks/kaputt/block.json', '{' );
$kernelFile = ( \Nino\Features::get( $site, 'basis' )['dir'] ?? '' ). '/blocks/hero-full/block.json';
$before = sourceSnapshot( $site );
$homeBefore = (string) file_get_contents( $sandbox. '/private/templates/page-home.tpl' );
$refused = array_map( static fn( string $key ): int => \Nino\Modules\Builder\Custom::drop( $site, $key )['failure'][0] ?? 0, [ 'hero-full', '../blocks/karten', 'kaputt', 'nothing', '' ] );
$status = \Nino\Modules\Builder\Custom::drop( $site, 'karten' ) === null ? 200 : 0;
unset( $site['./nino/blocks/state'] );

check( 'a block of the project is taken away and no other: not one of Basis, not a path, not a folder the kernel does not list; the page that has the block keeps its copy',
	$refused === [ 404, 404, 404, 404, 404 ] && is_file( $kernelFile ) === true && is_file( $sandbox. '/private/blocks/kaputt/block.json' ) === true && $status === 200 && file_exists( $sandbox. '/private/blocks/karten' ) === false
	&& \Nino\Blocks::get( $site, 'karten' ) === null && $homeBefore === (string) file_get_contents( $sandbox. '/private/templates/page-home.tpl' ) && array_keys( array_diff_key( $before, sourceSnapshot( $site ) ) ) !== [] );


// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nD. A new page\n";

$page = [ 'names' => [ 'de_DE' => 'Über uns', 'en_US' => 'About us' ], 'addresses' => [ 'de_DE' => '/ueber-uns', 'en_US' => '/about-us' ], 'navs' => [ 'main' ], 'block' => 'hero-full' ];

ninoUser( $site, 'only-design@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*' ] );
$before = sourceSnapshot( $site );
$design = sourceCall( $site, 'builder/create', $page )[0];
ninoUser( $site, 'only-routes@example.com', [ '/_admin/builder/manage', '/_admin/builder/content/*', '/_admin/routes/manage' ] );
$before = sourceSnapshot( $site );
$routes = sourceCall( $site, 'builder/create', $page )[0];
[ , $list ] = sourceCall( $site, 'builder/list' );

check( 'a page is made by the one who may design and may write routes, both: the step of the design alone and the right of the routes with the content alone are 403, nothing is written, and the list does not offer it to them', $design === 403 && $routes === 403 && sourceSnapshot( $site ) === $before && $list['create'] === false );

ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
[ , $list ] = sourceCall( $site, 'builder/list' );
$before = sourceSnapshot( $site );
[ $status, $made ] = sourceCall( $site, 'builder/create', $page );
$config = \Nino\Filesystem::getFileContent( $site, '/config.php', [] );
$routes = $config['/nino/http/routes'] ?? [];
$words = \Nino\Text::values( $site, '/template/page-ueber-uns' );
$source = (string) @file_get_contents( $sandbox. '/private/templates/page-ueber-uns.tpl' );
$site['/nino/http/routes'] = $routes;
unset( $site['./nino/blocks/state'] );
[ $opened, $open ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-ueber-uns' ] );
[ , $pages ] = sourceCall( $site, 'builder/list' );

check( 'the template, the route of each language with its menu entry, the name in each language and the words and the picture of the first block are made in one call - the page is in the list, opens as a block between the calls of the frame, and is read back by the kernel as the page it is',
	$list['create'] === true && $list['navs'] === [ 'main' ] && $status === 200 && $made === [ 'template' => 'page-ueber-uns', 'slug' => 'ueber-uns' ] && ( $routes['GET://ueber-uns']['locale'] ?? '' ) === 'de_DE' && ( $routes['GET://about-us']['locale'] ?? '' ) === 'en_US' && isset( $routes['GET://about-us']['navs']['main'] )
	&& str_starts_with( $source, "<!-- nino:template-name Über uns -->\n[template /templates/html-header]\n[section-wrap id=\"hero\"" ) && str_ends_with( $source, "[template /templates/html-footer]\n" )
	&& ( $words['/template/page-ueber-uns/hero/title']['de_DE'] ?? '' ) !== '' && ( $words['/template/page-ueber-uns/hero/title']['en_US'] ?? '' ) !== '' && is_file( $sandbox. '/public/images/template/page-ueber-uns/hero/background.svg' ) && ( $config['/nino/html/images']['/template/page-ueber-uns/hero/background']['filename'] ?? '' ) !== ''
	&& $opened === 200 && array_column( $pages['pages'], 'name', 'template' )['page-ueber-uns'] === 'Über uns' && sourceFind( $open['tree'], static fn( array $node ): bool => ( $node['a']['id'] ?? '' ) === 'hero' ) !== null );

check( 'the list says of the page that was made which menus it is in, how many blocks it has, that it has its name and address in every language and when it was written - and offers the menus to an account that may not make a page', ( static function() use ( $pages, &$site ): bool {

	$row = array_column( $pages['pages'], null, 'template' )['page-ueber-uns'] ?? [];
	ninoUser( $site, 'reader@example.com', [ '/_admin/builder/manage', '/_admin/builder/content/*' ] );
	$reader = sourceCall( $site, 'builder/list' )[1];
	ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );

	// A page that a module puts in a menu at run time - no route of its own names the menu - is in it as well
	$was = $site['/nino/html/navroutes'] ?? null;
	$site['/nino/html/navroutes'] = [ '/home' => [ 'main' => 1 ] ];
	$home = array_column( sourceCall( $site, 'builder/list' )[1]['pages'], null, 'template' )['page-home'] ?? [];
	$site['/nino/html/navroutes'] = $was ?? [];

	return ( $home['navs'] ?? null ) === [ 'main' ] && ( $row['navs'] ?? null ) === [ 'main' ] && ( $row['blocks'] ?? null ) === 1 && ( $row['complete'] ?? null ) === true && ( $row['saved'] ?? 0 ) > 0 && $reader['create'] === false && $reader['navs'] === [ 'main' ];
} )() );

// what the request cannot say: the source of the template, a name of a template, a block that is not offered
$before = sourceSnapshot( $site );
$second = [ 'names' => [ 'de_DE' => 'Kontakt', 'en_US' => 'Contact' ], 'addresses' => [ 'de_DE' => '/kontakt-neu', 'en_US' => '/contact-new' ], 'navs' => [], 'block' => '' ];
$hostile = [ sourceCall( $site, 'builder/create', [ 'block' => '../hero-full' ] + $second )[0], sourceCall( $site, 'builder/create', [ 'block' => 'nothing' ] + $second )[0] ];
$guarded = sourceSnapshot( $site ) === $before;
[ $status, $made ] = sourceCall( $site, 'builder/create', [ 'source' => '<script>alert(1)</script>', 'template' => 'page-evil', 'tree' => [ [ 't' => '<script>' ] ] ] + [ 'names' => [ 'de_DE' => 'Kon[template /templates/x] takt --> <b>', 'en_US' => 'Contact' ] ] + $second );
$lines = explode( "\n", (string) @file_get_contents( $sandbox. '/private/templates/page-kontakt-neu.tpl' ) );

check( 'the template of a page is made by the server from the calls the other pages have and a block that is offered: a block that is none is 403 and nothing is written, and a source, a name of a template or a tree in the request are not read - a page without a block is the two calls of the frame',
	$hostile === [ 403, 403 ] && $guarded === true && $status === 200 && $made['template'] === 'page-kontakt-neu' && count( $lines ) === 4 && str_starts_with( $lines[0], '<!-- nino:template-name ' ) && str_ends_with( $lines[0], ' -->' ) && str_contains( $lines[0], '[' ) === false
	&& array_slice( $lines, 1 ) === [ '[template /templates/html-header]', '[template /templates/html-footer]', '' ] && file_exists( $sandbox. '/private/templates/page-evil.tpl' ) === false );

// what the kernel refuses is said at the field, and nothing is left: the words and the picture of the block were made first and are taken back
$before = sourceSnapshot( $site );
$wordsBefore = \Nino\Text::values( $site, '/template/page-team' );
$site['/nino/http/routes']['GET://impressum'] = [ 'uri' => '/legal-imprint', 'body' => '[template /templates/page-legal-imprint]' ];
// a block of the project that carries a script as the target of a link is no start of a page - whether the kernel takes it as a block or not
mkdir( $sandbox. '/private/blocks/boese/text', 0755, true );
file_put_contents( $sandbox. '/private/blocks/boese/block.json', json_encode( [ 'name' => [ 'en_US' => 'Evil' ], 'description' => [ 'en_US' => 'Evil' ], 'category' => 'content', 'rank' => 900 ] ) );
file_put_contents( $sandbox. '/private/blocks/boese/block.tpl', "[section-wrap id=\"boese\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[button ~go href=\"~link\"]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n" );
file_put_contents( $sandbox. '/private/blocks/boese/text/en_US.json', json_encode( [ 'go' => 'Go', 'link' => 'java&#115;cript:alert(1)' ] ) );
unset( $site['./nino/blocks/state'] );
$evil = \Nino\Blocks::get( $site, 'boese' ) !== null;
$before = sourceSnapshot( $site );
$start = sourceCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Böse', 'en_US' => 'Evil' ], 'addresses' => [ 'de_DE' => '/boese', 'en_US' => '/evil' ], 'navs' => [], 'block' => 'boese' ] )[0];
$stays = sourceSnapshot( $site ) === $before;
$answers = [
	'an address of a page the module routes' => sourceCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Team', 'en_US' => 'Team' ], 'addresses' => [ 'de_DE' => '/Impressum', 'en_US' => '/team-en' ], 'navs' => [], 'block' => 'hero-full' ] ),
	'an address that is taken'		=> sourceCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Team', 'en_US' => 'Team' ], 'addresses' => [ 'de_DE' => '/team', 'en_US' => '/about-us' ], 'navs' => [], 'block' => 'hero-full' ] ),
	'an address of the system'		=> sourceCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Team', 'en_US' => 'Team' ], 'addresses' => [ 'de_DE' => '/team', 'en_US' => '/_admin/team' ], 'navs' => [], 'block' => 'hero-full' ] ),
	'a name that is missing'			=> sourceCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Team', 'en_US' => ' ' ], 'addresses' => [ 'de_DE' => '/team', 'en_US' => '/team-en' ], 'navs' => [], 'block' => 'hero-full' ] ),
	'a page that is there'				=> sourceCall( $site, 'builder/create', $page ),
];
$told = array_map( static fn( array $answer ): array => [ $answer[0], $answer[1]['code'] ?? '', $answer[1]['field'] ?? '' ], $answers );
$folders = glob( $sandbox. '/public/images/template/page-team*' ) ?: [];

check( 'what the kernel refuses is said at the field it is about - an address that is taken is a 400 at the address of the language, an address of the system a 409, a name that is missing a 400 at the name, a page that is there a 400 - and nothing is left of the page: no word, no picture, no file, no folder of the pictures, no route',
	$told['an address of a page the module routes'] === [ 409, 'builder_page_http_uri_taken', 'httpUri-de_DE' ] && $told['an address that is taken'] === [ 400, 'builder_page_duplicate_http_uri', 'httpUri-en_US' ] && $told['an address of the system'][0] === 409 && $told['an address of the system'][2] === 'httpUri-en_US' && $told['a name that is missing'] === [ 400, 'builder_page_missing_name', 'name-en_US' ] && $told['a page that is there'][0] === 400
	&& sourceSnapshot( $site ) === $before && $folders === [] && $start === 403 && $stays === true && \Nino\Text::values( $site, '/template/page-team' ) === $wordsBefore && ( \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/html/images']['/template/page-team/hero/background'] ?? null ) === null );


// A page whose words cannot be written is no page: the lock file of a language cannot be opened - a folder is in its place - and the answer is 500 with no word, no file and no picture left
$lock = $sandbox. '/private/data/.locks/'. sha1( \Nino\Filesystem::lockKey( $site, '/text/en_US.php' ) ). '.lock';
@mkdir( dirname( $lock ), 0755, true );
@unlink( $lock );
mkdir( $lock );

// A block of the project with a picture of its own: the picture is made as a file before the words are written, and goes with the page that is not made
$folder = $sandbox. '/private/blocks/mit-bild';
$meta = json_decode( (string) file_get_contents( NINO_FEATURES_DIR. '/Basis/blocks/split-image-text/block.json' ), true );
$meta['name'] = [ 'de_DE' => 'Mit Bild', 'en_US' => 'With picture' ];
unset( $meta['variants'] );
@mkdir( $folder. '/text', 0755, true );
@mkdir( $folder. '/images', 0755, true );
file_put_contents( $folder. '/block.json', json_encode( $meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n" );
file_put_contents( $folder. '/block.tpl', str_replace( 'id="split"', 'id="mit-bild"', (string) file_get_contents( NINO_FEATURES_DIR. '/Basis/blocks/split-image-text/block.tpl' ) ) );

foreach( [ 'text/de_DE.json', 'text/en_US.json' ] as $part )
	copy( NINO_FEATURES_DIR. '/Basis/blocks/split-image-text/'. $part, $folder. '/'. $part );

$picture = imagecreatetruecolor( 120, 90 );
imagefill( $picture, 0, 0, (int) imagecolorallocate( $picture, 200, 30, 30 ) );
imagepng( $picture, $folder. '/images/picture.png' );
unset( $site['./nino/blocks/state'] );
\Nino\Blocks::forget( $site );

$before = sourceSnapshot( $site );
[ $failStatus, $failBody ] = sourceCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Neu', 'en_US' => 'New' ], 'addresses' => [ 'de_DE' => '/neu', 'en_US' => '/new' ], 'navs' => [ 'main' ], 'block' => 'mit-bild' ] );
rmdir( $lock );

check( 'a page whose words could not be written is answered 500 builder_write and leaves no key, no template and no picture: what the files held is what they hold',
	$failStatus === 500 && ( $failBody['code'] ?? '' ) === 'builder_write' && sourceSnapshot( $site ) === $before && \Nino\Text::values( $site, '/template/page-neu' ) === [] && ( glob( $sandbox. '/public/images/template/page-neu*' ) ?: [] ) === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nE. A link that reads a text\n";

// the type of example elements of the kernel is a type a loop may name - the blocks of Collections loop it - and a name like it that is none is not
check( 'a loop may name the type of example elements the kernel brings, as a block that is put in does, and no other name that is no type of the project',
	\Nino\Modules\Builder\Tree::sourced( $site, (string) array_key_first( \Nino\Elements::PLACEHOLDERS ), 'type', true, '', null ) === true
	&& \Nino\Modules\Builder\Tree::sourced( $site, '/_nothing', 'type', true, '', null ) === false && \Nino\Modules\Builder\Tree::sourced( $site, '/no-such-type', 'type', true, '', null ) === false );

// what a block brings may name a page the site has not yet - the contact page of the blocks of Basis - and a target a person sets names one that is there
check( 'a page that is not there is a target a block may bring and none a person sets, and a script is neither', \Nino\Modules\Builder\Tree::linkTarget( $site, 'page:/no-such-page', false ) === true
	&& \Nino\Modules\Builder\Tree::linkTarget( $site, 'page:/no-such-page' ) === false && \Nino\Modules\Builder\Tree::linkTarget( $site, 'javascript:alert(1)', false ) === false );

[ , $open ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$third = sourceFind( $open['tree'], static fn( array $node ): bool => ( $node['n'] ?? '' ) === 'section-title' && ( $node['a']['href'] ?? '' ) === 'page:/contact' );
$linked = sourceEdit( $open['tree'], $third, static fn( array $node ): array => sourceWith( $node, null, [ 'href' => '~title' ] ) );
$key = '/template/page-home/start-3/title';
$before = sourceSnapshot( $site );
$one = [ sourceCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $linked, 'texts' => [ $key => [ 'de_DE' => 'javascript:alert(1)' ] ], 'base' => $open['stamp'] ] )[0], sourceCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $linked, 'texts' => [ $key => [ 'de_DE' => 'java&#115;cript:alert(1)' ] ], 'base' => $open['stamp'] ] )[0] ];

check( 'a link that reads the text of its own call takes no target that runs a script: in one step - the link and the text together, the text with entities - it is 403 and nothing is written', $one === [ 403, 403 ] && sourceSnapshot( $site ) === $before );

[ $status ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $linked, 'texts' => [], 'base' => $open['stamp'] ] );
[ , $linked ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
ninoUser( $site, 'content@example.com', [ '/_admin/builder/manage', '/_admin/builder/content/*' ] );
$before = sourceSnapshot( $site );
$two = [ sourceCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $linked['tree'], 'texts' => [ $key => [ 'de_DE' => 'javascript:alert(1)' ] ], 'base' => $linked['stamp'] ] )[0], sourceCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $linked['tree'], 'texts' => [ $key => [ 'de_DE' => '&#x6A;avascript:alert(1)' ] ], 'base' => $linked['stamp'] ] )[0] ];

check( 'and in two steps: the one who designs sets the link on the title - which is taken, the words being no target that runs a script - and the one who changes the content writes the title afterwards: 403, and the title stays', $status === 200 && $two === [ 403, 403 ] && sourceSnapshot( $site ) === $before );
ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );


// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nF. What the panel offers, and what the content step writes\n";

// a block that carries a script as the target of a link, in an attribute or in a text, is not offered: not in the dialog, not as a block, not put in, not the start of a page
$bad = static function( string $name, string $tpl, array $words ) use ( $sandbox ): void {

	mkdir( $sandbox. '/private/blocks/'. $name. '/text', 0755, true );
	file_put_contents( $sandbox. '/private/blocks/'. $name. '/block.json', json_encode( [ 'name' => [ 'en_US' => $name ], 'description' => [ 'en_US' => $name ], 'category' => 'content', 'rank' => 901 ] ) );
	file_put_contents( $sandbox. '/private/blocks/'. $name. '/block.tpl', $tpl );
	file_put_contents( $sandbox. '/private/blocks/'. $name. '/text/en_US.json', json_encode( $words ) );
};
$bad( 'alt-evil', "[section-wrap id=\"alt-evil\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[button ~go href=\"javascript:alert(1)\"]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n", [ 'go' => 'Go' ] );
unset( $site['./nino/blocks/state'] );
ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
[ , $open ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
ninoUser( $site, 'content@example.com', [ '/_admin/builder/manage', '/_admin/builder/content/*' ] );
ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
$before = sourceSnapshot( $site );
[ , $offered ] = sourceCall( $site, 'builder/blocks' );
$asked = [ sourceCall( $site, 'builder/block', [ 'key' => 'alt-evil' ] )[0], sourceCall( $site, 'builder/block', [ 'key' => 'hero-full' ] )[0] ];
$made = sourceCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Alt', 'en_US' => 'Alt' ], 'addresses' => [ 'de_DE' => '/alt-de', 'en_US' => '/alt-en' ], 'navs' => [], 'block' => 'alt-evil' ] )[0];
$kept = sourceSnapshot( $site ) === $before;
ninoUser( $site, 'content@example.com', [ '/_admin/builder/manage', '/_admin/builder/content/*' ] );
$before = sourceSnapshot( $site );
$put = sourceCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $open['tree'], 'texts' => [], 'inserted' => [ 'alt-evil' => 'alt-evil' ], 'base' => $open['stamp'] ] )[0];

check( 'a block that carries a script as the target of a link is not offered: it is not in the dialog, it is not a block to put in, it is no start of a page, and naming it in a save is 403 - and nothing is written',
	in_array( 'alt-evil', array_column( (array) ( $offered['blocks'] ?? [] ), 'key' ), true ) === false && in_array( 'hero-full', array_column( (array) ( $offered['blocks'] ?? [] ), 'key' ), true ) === true
	&& $asked === [ 404, 200 ] && $made === 403 && $put === 403 && $kept === true && sourceSnapshot( $site ) === $before );

// the target of a link: with the anchor or the query of a page that is there, as the kernel draws the address, or none
$rule = [ 'page:/contact#anker', 'page:/contact?q=1', 'page:/contact', 'page:/Contact', 'page:/contact/', 'page:/nothing#a', 'page:/contact/../home' ];

check( 'the target of a page is the address as the kernel draws it - lower case, without a slash at the end - with an anchor or a query behind it, and a page that is there',
	array_map( static fn( string $target ): bool => Tree::linkTarget( $site, $target ), $rule ) === [ true, true, true, false, false, false, false ] );

// the last state is a save of its own step: where it brings back an address that runs a script, it is not put back
ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
[ , $open ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$kept = (string) file_get_contents( $sandbox. '/private/templates/page-home.tpl' );
\Nino\Modules\Builder\Store::keep( $site, 'page-home', [ 'source' => str_replace( 'page:/contact', 'javascript:alert(1)', $kept ), 'texts' => [], 'slots' => [] ] );
$before = sourceSnapshot( $site );
[ $status, $told ] = sourceCall( $site, 'builder/restore', [ 'template' => 'page-home', 'base' => $open['stamp'] ] );

check( 'the last state is held to the rule for a link like a save of its step: it brings back no address that runs a script - 403, and the page is as it was', $status === 403 && ( $told['code'] ?? '' ) === 'builder_refused_link' && sourceSnapshot( $site ) === $before );

// a last state that says no step - as every state of an earlier version does - is held to the rule of the account: an address that runs a script is not put back by the design either
\Nino\Filesystem::putFileContent( $site, \Nino\Modules\Builder\Store::PREVIOUS. '/page-home.php', [ 'saved' => 1, 'source' => str_replace( 'page:/contact', 'javascript:alert(1)', $kept ), 'texts' => [], 'slots' => [] ] );
$before = sourceSnapshot( $site );
[ $status, $told ] = sourceCall( $site, 'builder/restore', [ 'template' => 'page-home', 'base' => $open['stamp'] ] );

check( 'the last state of an earlier version brings back no address that runs a script - 403 builder_refused_link of the design, and the page is as it was', $status === 403 && ( $told['code'] ?? '' ) === 'builder_refused_link' && sourceSnapshot( $site ) === $before );

// the content step writes the text attributes of a call of the page: the alt of a picture and its caption
[ , $loop ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-loop' ] );
$image = sourceAt( $loop['tree'], 'image' );
$caption = sourceEdit( $loop['tree'], $image, static fn( array $node ): array => sourceWith( $node, null, [ 'alt' => '~alt', 'caption' => '~cap' ] ) );
$both = [ '/template/page-loop/list/alt' => [ 'de_DE' => 'Karte' ], '/template/page-loop/list/cap' => [ 'de_DE' => 'Unterschrift' ] ];
[ $designed ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-loop', 'tree' => $caption, 'texts' => $both, 'base' => $loop['stamp'] ] );
ninoUser( $site, 'content@example.com', [ '/_admin/builder/manage', '/_admin/builder/content/*' ] );
[ , $loop ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-loop' ] );
$before = sourceSnapshot( $site );
$step = static fn( array $texts ): int => sourceCall( $site, 'builder/save', [ 'template' => 'page-loop', 'tree' => $loop['tree'], 'texts' => $texts, 'base' => $loop['stamp'] ] )[0];
$foreign = [ $step( [ '/template/page-home/hero/title' => [ 'de_DE' => 'Fremd' ] ] ), $step( [ '/template/frame-header/header/name' => [ 'de_DE' => 'Fremd' ] ] ) ];
$same = sourceSnapshot( $site ) === $before;
$allowed = $step( [ '/template/page-loop/list/cap' => [ 'de_DE' => 'Neu' ] ] );
[ , $loop ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-loop' ] );
$step = static fn( array $texts ): int => sourceCall( $site, 'builder/save', [ 'template' => 'page-loop', 'tree' => $loop['tree'], 'texts' => $texts, 'base' => $loop['stamp'] ] )[0];
$allowedBoth = $step( [ '/template/page-loop/list/cap' => [ 'de_DE' => 'Neu zwei' ], '/template/page-loop/list/alt' => [ 'de_DE' => 'Neue Karte' ] ] );
$words = \Nino\Text::values( $site, '/template/page-loop' );

check( 'the content step writes the alt and the caption of a picture of the page - 200, alone or together, and the words are the ones written - and a key of another page or of the head of the theme is 403 builder_key and nothing is written',
	$designed === 200 && $foreign === [ 403, 403 ] && $same === true && $allowed === 200 && $allowedBoth === 200 && $words['/template/page-loop/list/alt']['de_DE'] === 'Neue Karte' && $words['/template/page-loop/list/cap']['de_DE'] === 'Neu zwei' );

// every text attribute of a call of the page: the title of an entry and the label of an icon, written by the content step and by the build, and shown escaped on the page
\Nino\Text::put( $site, [ '/template/page-texts/q-1/question' => [ 'de_DE' => 'Frage' ], '/template/page-texts/q-1/answer' => [ 'de_DE' => 'Antwort' ], '/template/page-texts/faq/tag' => [ 'de_DE' => 'Uhr' ], '/template/page-texts/faq/cap' => [ 'de_DE' => 'Unterschrift' ], '/template/page-texts/faq/go' => [ 'de_DE' => 'Los' ] ] );
$question = '/template/page-texts/q-1/question';
$tag = '/template/page-texts/faq/tag';
$cap = '/template/page-texts/faq/cap';
$texts = static function() use ( &$site ): array {

	$now = \Nino\Text::values( $site, '/template/page-texts' );

	return [ $now['/template/page-texts/q-1/question']['de_DE'] ?? '', $now['/template/page-texts/faq/tag']['de_DE'] ?? '', $now['/template/page-texts/faq/cap']['de_DE'] ?? '' ];
};
$onPage = static function() use ( &$site ): string {

	$app = $site;
	$call = ninoVisit( $app, '/texts' );
	unset( $app['./nino/html/cache'] );
	$call['/nino/http/response']['body'] = '[template /templates/page-texts]';
	\Nino\Html::response( $app, $call );

	return (string) $call['/nino/http/response']['body'];
};
$account = [ 'content' => [ '/_admin/builder/manage', '/_admin/builder/content/*' ], 'build' => [ '/_admin/builder/manage', '/_admin/builder/build/*' ] ];
$wrote = [];
$kept = [];

foreach( $account as $level => $perms ) {

	ninoUser( $site, $level. '-texts@example.com', $perms );
	$write = static function( array $texts ) use ( &$site ): int {

		[ , $open ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-texts' ] );

		return sourceCall( $site, 'builder/save', [ 'template' => 'page-texts', 'tree' => $open['tree'], 'texts' => $texts, 'base' => $open['stamp'] ] )[0];
	};
	$before = sourceSnapshot( $site );
	$kept[$level] = [ $write( [ '/template/page-texts/q-1/answer' => [ 'de_DE' => 'Ohne Recht' ], '/template/page-home/hero/title' => [ 'de_DE' => 'Fremd' ] ] ), $write( [ '/template/page-home/hero/title' => [ 'de_DE' => 'Fremd' ] ] ), $write( [ '/template/frame-header/header/name' => [ 'de_DE' => 'Fremd' ] ] ), $write( [ $cap => [ 'de_DE' => 'Mixed '. $level ] ] ) ];
	$kept[$level][] = sourceSnapshot( $site ) === $before;
	$wrote[$level] = [ $write( [ $question => [ 'de_DE' => 'Frage '. $level ] ] ) ];
	$wrote[$level][] = $write( [ $tag => [ 'de_DE' => 'Uhr '. $level ] ] );
	$wrote[$level][] = $texts();
}

check( 'the content step and the build write the title of an entry and the label of an icon of the page - 200, the words are the ones written -, and no key of another page or of the head of the theme, no text that a link reads as its target as well, is written: 403 builder_key and nothing is written',
	$wrote === [ 'content' => [ 200, 200, [ 'Frage content', 'Uhr content', 'Unterschrift' ] ], 'build' => [ 200, 200, [ 'Frage build', 'Uhr build', 'Unterschrift' ] ] ]
	&& $kept === [ 'content' => [ 403, 403, 403, 403, true ], 'build' => [ 403, 403, 403, 403, true ] ] );

$evil = '"><script>alert(1)</script>';
ninoUser( $site, 'content-texts@example.com', $account['content'] );
[ , $texty ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-texts' ] );
$put = sourceCall( $site, 'builder/save', [ 'template' => 'page-texts', 'tree' => $texty['tree'], 'texts' => [ $question => [ 'de_DE' => $evil ], $tag => [ 'de_DE' => $evil ] ], 'base' => $texty['stamp'] ] )[0];
$page = $onPage();

check( 'a script that the content step writes as the title of an entry and the label of an icon is escaped on the page: the title and the aria-label carry the quote and the bracket as entities and the page has no script of it',
	$put === 200 && str_contains( $page, '<script>alert(1)' ) === false && str_contains( $page, '<h3 class="accordion-item-title">&quot;&gt;alert(1)</h3>' ) === true && str_contains( $page, 'aria-label="&quot;&gt;alert(1)"' ) === true );

// the same text that a link reads as its target is the one that designs: 200, and the link goes where the text says
ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
[ , $texty ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-texts' ] );
$mixed = sourceCall( $site, 'builder/save', [ 'template' => 'page-texts', 'tree' => $texty['tree'], 'texts' => [ $cap => [ 'de_DE' => 'page:/home' ] ], 'base' => $texty['stamp'] ] )[0];

check( 'a text that a link reads as its target as well is written by the design: 200', $mixed === 200 );

// the text a link reads is where the link goes: the content step writes it, a good target being the only one it takes
[ , $home ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
$target = ( sourceCall( $site, 'builder/save', [ 'template' => 'page-home', 'tree' => $home['tree'], 'texts' => [ '/template/page-home/start-3/title' => [ 'de_DE' => 'page:/home' ] ], 'base' => $home['stamp'] ] )[0] );

check( 'the text a link reads is written by the content step where it is a good target: 200 and the words are the target', $target === 200 && ( \Nino\Text::values( $site, '/template/page-home' )['/template/page-home/start-3/title']['de_DE'] ?? '' ) === 'page:/home' );
ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );


// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nG. A page copied and taken away\n";

/** The drafts of one kind as the kernel keeps them: the token of each and the template it is a draft of */
$drafts = static function( string $kind ) use ( $sandbox ): array {

	$list = [];

	foreach( (array) glob( $sandbox. '/private/data/.preview/'. $kind. '/*', GLOB_ONLYDIR ) as $folder ) {

		$draft = json_decode( (string) @file_get_contents( $folder. '/draft.json' ), true );
		$list[basename( (string) $folder )] = is_array( $draft ) === true ? (string) ( $draft['template'] ?? '' ) : '';
	}

	return $list;
};

ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );

$kept = [ 'names' => [ 'de_DE' => 'Gehalten', 'en_US' => 'Kept' ], 'addresses' => [ 'de_DE' => '/gehalten', 'en_US' => '/kept' ], 'navs' => [ 'main' ], 'block' => 'hero-full' ];
[ $status, $made ] = sourceCall( $site, 'builder/create', $kept );
$template = (string) ( $made['template'] ?? '' );

// a page whose template reads a word of the first one, so that the word stays where the page is taken away
\Nino\Filesystem::putFileContent( $site, '/templates/page-reader.tpl', "<!-- nino:template-name Reader -->\n[section-title text=\"[[/template/". $template. "/hero/title]]\"]\n" );
$site['/nino/http/routes']['GET://reader'] = [ 'uri' => '/reader', 'body' => '[template /templates/page-reader]' ];
$config = \Nino\Filesystem::getFileContent( $site, '/config.php', [] );
$config['/nino/http/routes'] = $site['/nino/http/routes'] + (array) ( $config['/nino/http/routes'] ?? [] );
\Nino\Filesystem::putFileContent( $site, '/config.php', $config );
$site['/nino/http/routes'] = $config['/nino/http/routes'];
unset( $site['./nino/filesystem/cache'] );

// the Builder keeps a last state and the drafts of its previews for the page - and for another page, which stay
[ , $open ] = sourceCall( $site, 'builder/open', [ 'template' => $template ] );
[ , $homeOpen ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-home' ] );
\Nino\Modules\Builder\Store::keep( $site, $template, \Nino\Modules\Builder\Store::state( $site, $template ) );
\Nino\Modules\Builder\Store::keep( $site, 'page-home', \Nino\Modules\Builder\Store::state( $site, 'page-home' ) );
sourceCall( $site, 'builder/preview', [ 'template' => $template, 'tree' => $open['tree'], 'texts' => [] ] );
sourceCall( $site, 'builder/preview', [ 'template' => 'page-home', 'tree' => $homeOpen['tree'], 'texts' => [] ] );
sourceCall( $site, 'builder/tile', [ 'template' => $template, 'key' => 'hero-full' ] );
$previous = $sandbox. '/private/data/builder/previous';

// who may ask, and which names: nothing is read or written for an account that holds the step of the design alone, or the right of the routes with the content, or for a name that
// is no page - a frame, a path, a name with a capital, a byte that is none, a name too long
$every = [
	'builder/copyof'		=> [ 'template' => $template ],
	'builder/duplicate'	=> [ 'from' => $template, 'names' => [ 'de_DE' => 'X', 'en_US' => 'X' ], 'addresses' => [ 'de_DE' => '/x-de', 'en_US' => '/x-en' ], 'navs' => [] ],
	'builder/uses'			=> [ 'template' => $template ],
	'builder/remove'		=> [ 'template' => $template ],
];
$answers = [];
$same = true;

foreach( [ [ 'only-design@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*' ] ], [ 'only-routes@example.com', [ '/_admin/builder/manage', '/_admin/builder/content/*', '/_admin/routes/manage' ] ] ] as [ $mail, $rights ] ) {

	ninoUser( $site, $mail, $rights );
	$before = sourceSnapshot( $site );

	foreach( $every as $action => $data )
		$answers[$mail. ' '. $action] = sourceCall( $site, $action, $data )[0];

	$same = $same && sourceSnapshot( $site ) === $before;
}

ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );

check( 'the four actions need the step of the design and the right of the routes, both: with the one alone each is 403 and nothing is written', array_unique( array_values( $answers ) ) === [ 403 ] && count( $answers ) === 8 && $same === true && is_file( $previous. '/'. $template. '.php' ) === true );

$hostile = [ 'frame-header', '../config', 'page-Kept', "page-kept\0", 'page-'. str_repeat( 'a', 120 ), 'html-header', '', 'page-', 'mail-owner' ];
$answers = [];
$before = sourceSnapshot( $site );

foreach( $hostile as $name )
	foreach( [ 'builder/copyof' => 'template', 'builder/uses' => 'template', 'builder/remove' => 'template', 'builder/duplicate' => 'from' ] as $action => $field )
		$answers[] = sourceCall( $site, $action, [ $field => $name ] + $every['builder/duplicate'] )[0];

check( 'a name that is no page - a frame, a path, a capital, a byte that is none, a name too long, a template of another kind - is refused by each of the four with 4xx, and nothing is written: the frame is there, the files are as they were', array_filter( $answers, static fn( int $status ): bool => $status < 400 || $status > 499 ) === [] && sourceSnapshot( $site ) === $before );

// what asking costs: nothing is written, and the answer names who reads what stays and who links
$before = sourceSnapshot( $site );
[ $status, $asked ] = sourceCall( $site, 'builder/uses', [ 'template' => $template ] );
$readers = array_merge( ...array_column( (array) ( $asked['kept'] ?? [] ), 'by' ) );

check( 'what taking a page away would do is asked without writing anything: the page by name and address, the words that stay with who reads them, who links to it - a list each, and the reader here is the template that was written to read it', $status === 200 && $asked['template'] === $template && $asked['name'] === 'Gehalten' && $asked['path'] === '/gehalten' && $asked['remnant'] === false
	&& $asked['linked'] === [] && $readers !== [] && array_filter( $readers, static fn( mixed $by ): bool => str_contains( (string) $by, 'page-reader' ) === true ) !== [] && sourceSnapshot( $site ) === $before );

// the two pages the kernel never takes away are refused with the kernel's own code, in the kernel's words, and are told apart in the list
$config = \Nino\Filesystem::getFileContent( $site, '/config.php', [] );
\Nino\Filesystem::putFileContent( $site, '/templates/page-start.tpl', "<!-- nino:template-name Start -->\n[template /templates/html-header]\n[template /templates/html-footer]\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/page-missing.tpl', "<!-- nino:template-name Missing -->\n[template /templates/html-header]\n[template /templates/html-footer]\n" );
$config['/nino/http/routes']['GET://'] = [ 'uri' => '/start', 'body' => '[template /templates/page-start]' ];
$config['/nino/http/routes']['GET://404'] = [ 'uri' => '/404', 'body' => '[template /templates/page-missing]', 'statusCode' => 404 ];
\Nino\Filesystem::putFileContent( $site, '/templates/page-maintenance.tpl', "<!-- nino:template-name Maintenance -->\n[template /templates/html-header]\n[template /templates/html-footer]\n" );
$config['/nino/http/routes']['GET://maintenance'] = [ 'uri' => '/maintenance', 'body' => '[template /templates/page-maintenance]' ];
\Nino\Filesystem::putFileContent( $site, '/config.php', $config );
$site['/nino/http/routes'] = $config['/nino/http/routes'];
$before = sourceSnapshot( $site );
$refusals = [ 'page-start' => sourceCall( $site, 'builder/remove', [ 'template' => 'page-start' ] ), 'page-missing' => sourceCall( $site, 'builder/uses', [ 'template' => 'page-missing' ] ), 'page-maintenance' => sourceCall( $site, 'builder/remove', [ 'template' => 'page-maintenance' ] ) ];
$locked = array_column( sourceCall( $site, 'builder/list' )[1]['pages'], 'locked', 'template' );

check( 'the start page, the page of the status 404 and a page the kernel draws by itself are refused with 409 and the code of the kernel - for the deletion and for the question - and nothing is written; the list says which they are, and no other page',
	$refusals['page-start'][0] === 409 && $refusals['page-start'][1]['code'] === 'routes_remove_home' && $refusals['page-missing'][0] === 409 && $refusals['page-missing'][1]['code'] === 'routes_remove_not_found' && $refusals['page-maintenance'][0] === 409 && $refusals['page-maintenance'][1]['code'] === 'routes_remove_runtime' && sourceSnapshot( $site ) === $before
	&& $locked['page-start'] === 'home' && $locked['page-missing'] === 'not-found' && $locked['page-maintenance'] === 'runtime' && $locked['page-home'] === '' && $locked[$template] === '' );

// the page at the address /: what the form of its copy starts from is free - its Element-URI is a name that is taken too - and is sent as it stands
[ $status, $home ] = sourceCall( $site, 'builder/copyof', [ 'template' => 'page-start' ] );
[ $made ] = sourceCall( $site, 'builder/duplicate', [ 'from' => 'page-start', 'names' => [ 'de_DE' => 'Start Kopie', 'en_US' => 'Start copy' ], 'addresses' => $home['addresses'], 'navs' => $home['navs'] ] );
$uris = array_map( static fn( array $each ): string => $each['uri'], \Nino\Pages::all( $site ) );

check( 'the copy of the page at the address / is made from the form as the server proposed it: the proposal is no address and no Element-URI that a page has, and sent as it stands it is a page',
	$status === 200 && $made === 200 && in_array( '/start-2', $uris, true ) === true && array_intersect( array_map( 'strtolower', $home['addresses'] ), [ '/start', '/' ] ) === [] );

// what the form of a copy starts from: the names with the word of a copy behind them, an address for each language that no page has and no other language of the form has, the menus
sourceCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Zwei', 'en_US' => 'Two' ], 'addresses' => [ 'de_DE' => '/zwei-de', 'en_US' => '/kept-2' ], 'navs' => [], 'block' => '' ] );
[ $status, $start ] = sourceCall( $site, 'builder/copyof', [ 'template' => $template ] );
$used = [];

foreach( \Nino\Pages::all( $site ) as $each )
	foreach( $each['addresses'] as $address )
		$used[strtolower( rtrim( (string) $address, '/' ) )] = true;

$proposed = array_map( static fn( string $address ): string => strtolower( rtrim( $address, '/' ) ), (array) ( $start['addresses'] ?? [] ) );

check( 'the form of a copy starts from the page: a name in each language that begins with the name of the page and says more, the next address for each language that no page has - the one after the one that is taken - and that is not the address of another language of the form, the menus of the page, and the page named for the view',
	$status === 200 && array_keys( (array) $start['names'] ) === [ 'de_DE', 'en_US' ] && str_starts_with( $start['names']['de_DE'], 'Gehalten' ) && $start['names']['de_DE'] !== 'Gehalten' && str_starts_with( $start['names']['en_US'], 'Kept' ) && $start['names']['en_US'] !== 'Kept'
	&& count( $proposed ) === 2 && count( array_unique( $proposed ) ) === 2 && array_intersect_key( array_flip( $proposed ), $used ) === [] && $start['addresses']['en_US'] === '/kept-3' && $start['navs'] === [ 'main' ] && $start['label'] === 'Gehalten' && $start['template'] === $template );

// the copy: the kernel makes it, the answer names the template of the new page, and the words and the picture of the first are the ones of the copy as well
$copy = [ 'from' => $template, 'names' => [ 'de_DE' => 'Kopie', 'en_US' => 'Copy' ], 'addresses' => [ 'de_DE' => '/kopie', 'en_US' => '/copy' ], 'navs' => [ 'main' ] ];
$words = \Nino\Text::values( $site, '/template/'. $template );
[ $status, $made ] = sourceCall( $site, 'builder/duplicate', $copy );
$config = \Nino\Filesystem::getFileContent( $site, '/config.php', [] );
$site['/nino/http/routes'] = $config['/nino/http/routes'];
$copied = \Nino\Text::values( $site, '/template/page-kopie' );
[ , $listing ] = sourceCall( $site, 'builder/list' );

check( 'a page is copied by the kernel: the answer names the template and the word of the new page and counts what was copied, the copy has the words of the first - each key of the first once, in both languages - and a route for each language and the menu, the list has it, and the page it was made from is as it was',
	$status === 200 && $made['template'] === 'page-kopie' && $made['slug'] === 'kopie' && ( $made['copied']['texts'] ?? 0 ) === count( $words ) && count( $words ) > 0 && array_values( array_map( static fn( array $each ): array => array_keys( $each ), $copied ) ) === array_values( array_map( static fn( array $each ): array => array_keys( $each ), $words ) )
	&& isset( $config['/nino/http/routes']['GET://copy']['navs']['main'] ) === true && in_array( 'page-kopie', array_column( $listing['pages'], 'template' ), true ) === true && \Nino\Text::values( $site, '/template/'. $template ) === $words );

// the page that is taken away: the kernel takes its template, routes, words and pictures - what another page reads stays - and the Builder takes its last state and its drafts, and nobody else's
// a page whose name begins with the name of the page that is taken away - and a link that leads out of the folder of the drafts - is not the page: its last state and its
// drafts are not touched
$neighbour = $template. '-x';
\Nino\Modules\Builder\Store::keep( $site, $neighbour, [ 'source' => '', 'texts' => [], 'slots' => [] ] );
$token = str_repeat( 'a', 32 );
mkdir( $sandbox. '/private/data/.preview/builder/'. $token, 0755, true );
file_put_contents( $sandbox. '/private/data/.preview/builder/'. $token. '/draft.json', json_encode( [ 'template' => $neighbour ] ) );
$other = file_get_contents( $previous. '/page-home.php' );
$have = [ $drafts( 'builder' ), $drafts( 'builder-tile' ) ];
[ $status, $gone ] = sourceCall( $site, 'builder/remove', [ 'template' => $template ] );

check( 'a page is taken away whole with its last state and the drafts of its previews - of the page and of its tiles - and the last state and the drafts of the other page stay; the answer counts what the kernel took and what stays because another page reads it',
	$status === 200 && $gone['template'] === $template && $gone['kept'] > 0 && $gone['texts'] > 0 && is_file( $sandbox. '/private/templates/'. $template. '.tpl' ) === false && is_file( $previous. '/'. $template. '.php' ) === false && \Nino\Modules\Builder\Store::previous( $site, $template ) === null
	&& in_array( $template, $have[0], true ) === true && in_array( $template, $have[1], true ) === true && in_array( $template, $drafts( 'builder' ), true ) === false && in_array( $template, $drafts( 'builder-tile' ), true ) === false
	&& array_diff( $have[0], [ $template ] ) === $drafts( 'builder' ) && array_diff( $have[1], [ $template ] ) === $drafts( 'builder-tile' ) && file_get_contents( $previous. '/page-home.php' ) === $other && in_array( 'page-home', $drafts( 'builder' ), true ) === true
	&& is_file( $previous. '/'. $neighbour. '.php' ) === true && ( $drafts( 'builder' )[$token] ?? '' ) === $neighbour );

// the kind of a draft that is a link leads out of the folder of the drafts: the drafts there are not the Builder's to take away
mkdir( $sandbox. '/outside/'. $token, 0755, true );
file_put_contents( $sandbox. '/outside/'. $token. '/draft.json', json_encode( [ 'template' => 'page-linked' ] ) );
rename( $sandbox. '/private/data/.preview/builder-tile', $sandbox. '/private/data/.preview/builder-tile-moved' );
symlink( $sandbox. '/outside', $sandbox. '/private/data/.preview/builder-tile' );
\Nino\Modules\Builder\Store::forget( $site, 'page-linked' );

check( 'the drafts below a kind that is a link are left where they are', is_file( $sandbox. '/outside/'. $token. '/draft.json' ) === true );

// the listener: a name outside the rule for the name of a page touches nothing - not a frame, not a file below data/builder that a path would reach, not a draft of a frame
\Nino\Modules\Builder\Store::keep( $site, 'frame-header', \Nino\Modules\Builder\Store::state( $site, 'frame-header' ) ?? [ 'source' => '', 'texts' => [], 'slots' => [] ] );
file_put_contents( $sandbox. '/private/data/builder/outside.php', '<?php return [];' );
file_put_contents( $previous. '/page-Mixed.php', '<?php return [];' );
$before = [ glob( $sandbox. '/private/data/builder/*' ), glob( $previous. '/*' ), $drafts( 'builder' ), $drafts( 'builder-tile' ) ];

foreach( [ 'frame-header', '../outside', '../previous/page-home', 'page-Mixed', 'page-home/../page-home', "page-home\0", '', 'page-', str_repeat( 'page-a', 40 ) ] as $name ) {
	$event = [ 'template' => $name ];
	\Nino\Modules\Builder::removed( $site, $event );
}

foreach( [ [], [ 'template' => 7 ], [ 'template' => [ 'page-home' ] ] ] as $event )
	\Nino\Modules\Builder::removed( $site, $event );

check( 'the listener of the removal touches nothing for a name outside the rule for the name of a page - a frame, a path, a capital, a byte that is none, a name too long, no name at all: the files and the drafts are what they were',
	$before === [ glob( $sandbox. '/private/data/builder/*' ), glob( $previous. '/*' ), $drafts( 'builder' ), $drafts( 'builder-tile' ) ] && is_file( $sandbox. '/private/data/builder/outside.php' ) === true && is_file( $previous. '/frame-header.php' ) === true && is_file( $previous. '/page-home.php' ) === true );

// a new page of a name that something stands under - the words another page reads stayed - takes the next word, and the words that stayed are not written over; a copy takes the same way
$stayed = \Nino\Text::values( $site, '/template/'. $template );

/** What stays of the page under its name, as the files hold it: the raw words of each language, the formats, the slots and the bytes of the pictures */
$held = static function() use ( &$site, $sandbox, $template ): array {

	unset( $site['./nino/filesystem/cache'] );
	$own = static fn( array $list ): array => array_filter( $list, static fn( mixed $key ): bool => str_contains( (string) $key, '/template/'. $template. '/' ), ARRAY_FILTER_USE_KEY );
	$kept = [];

	foreach( [ 'de_DE', 'en_US' ] as $locale )
		$kept[$locale] = $own( (array) require $sandbox. '/private/text/'. $locale. '.php' );

	$meta = $sandbox. '/private/text/meta.php';
	$kept['meta'] = is_file( $meta ) === true ? $own( (array) require $meta ) : [];
	$kept['slots'] = $own( (array) \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/html/images'] );
	$kept['files'] = array_map( 'hash_file', array_fill( 0, count( $files = glob( $sandbox. '/public/images/template/'. $template. '/*/*' ) ?: [] ), 'sha256' ), $files );

	return $kept;
};
$snapshot = $held();
[ $status, $again ] = sourceCall( $site, 'builder/create', $kept );
$after = \Nino\Text::values( $site, '/template/'. $template );
$bytes = $held();
$next = (string) ( $again['template'] ?? '' );
sourceCall( $site, 'builder/remove', [ 'template' => $next ] );
[ $copyStatus, $second ] = sourceCall( $site, 'builder/duplicate', [ 'from' => 'page-kopie', 'addresses' => [ 'de_DE' => '/gehalten', 'en_US' => '/kept' ] ] + $copy );

check( 'a page that is made under the name of words that stayed takes the next free word - the template, the word and the Element-URI with it - and the words that stayed are the same to the byte; the copy of a page onto the same name takes the one after that',
	$stayed !== [] && $status === 200 && $next === $template. '-2' && ( $again['slug'] ?? '' ) === substr( $next, 5 ) && $after === $stayed && $bytes === $snapshot && $bytes['de_DE'] !== [] && is_file( $sandbox. '/private/templates/'. $next. '.tpl' ) === true
	&& $copyStatus === 200 && ( $second['template'] ?? '' ) === $template. '-2' && $held() === $snapshot );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nH. Writers that run beside a save and beside a page that is made\n";

/** A second process on this sandbox, in the background: what it does is named by the first word (see fixtures/second.php) */
$beside = static function( string $what, string ...$arguments ) use ( $sandbox, $root ): void {
	exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( PHP_BINARY ). ' '. escapeshellarg( __DIR__. '/fixtures/second.php' ). ' '. escapeshellarg( $sandbox ). ' '. $what. ' '. implode( ' ', array_map( 'escapeshellarg', $arguments ) ). ' > /dev/null 2>&1 &' );
};

/** Wait for a file, a fixed number of rounds and no longer: whether it is there is what is asked, not how long it took */
$await = static function( callable $there, int $rounds ): bool {

	for( $round = 0; $round < $rounds && $there() === false; $round++ )
		usleep( 10000 );

	return $there();
};

/** Arm a file that a request reads: the first line of it runs the hook of that name, which is the test's and runs where the request is */
$plant = static function( string $file, string $name ) use ( &$site ): void {
	file_put_contents( $file, (string) preg_replace( '/^<\?php/', '<?php ( $GLOBALS[\'ninoHook\'][\''. $name. '\'] ?? static fn() => null )();', (string) file_get_contents( $file ), 1 ) );
	unset( $site['./nino/filesystem/cache'] );
};

/** Whether the request that runs the hook is inside a function of the Builder or the kernel */
$inside = static fn( string $function ): bool => in_array( $function, array_map( static fn( array $frame ): string => ( $frame['class'] ?? '' ). '::'. $frame['function'], debug_backtrace() ), true );

ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
sourceCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Wettlauf', 'en_US' => 'Race' ], 'addresses' => [ 'de_DE' => '/wettlauf', 'en_US' => '/race' ], 'navs' => [], 'block' => 'hero-full' ] );
$site['/nino/http/routes'] = \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/http/routes'];
$t = 'page-wettlauf';
[ , $open ] = sourceCall( $site, 'builder/open', [ 'template' => $t ] );
$title = '/template/'. $t. '/hero/title';
$edit = [ $title => [ 'de_DE' => 'Geändert' ] ];
$state = \Nino\Modules\Builder\Store::state( $site, $t );
\Nino\Modules\Builder\Store::keep( $site, $t, $state );

// the page is taken away by another request while a save reads its last state: the removal waits for the save - it is one of the writers of config.php - and is done
// when the save is, so nothing of the page is written back after it: no word, no last state, no slot, no picture
$fired = false;
$GLOBALS['ninoHook']['commit'] = static function() use ( &$fired, $inside, $beside, $await, $sandbox, $t ): void {

	if( $fired === true || $inside( 'Nino\\Modules\\Builder\\Store::commit' ) === false )
		return;

	$fired = true;
	$beside( 'remove', $t );
	$await( static fn(): bool => is_file( $sandbox. '/second.done' ), 60 );
};
$plant( $sandbox. '/private/data/builder/previous/'. $t. '.php', 'commit' );
[ $status ] = sourceCall( $site, 'builder/save', [ 'template' => $t, 'tree' => $open['tree'], 'texts' => $edit, 'base' => $open['stamp'] ] );
$done = $await( static fn(): bool => is_file( $sandbox. '/second.done' ), 600 );
unset( $site['./nino/filesystem/cache'] );
$routes = array_filter( (array) \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/http/routes'], static fn( mixed $route ): bool => str_contains( (string) ( $route['body'] ?? '' ), $t. ']' ) );

check( 'a page that another request takes away while it is saved stays away: the save is 200, the removal is done after it, and nothing of the page is written back - no template, no route, no word, no last state, no slot, no picture',
	$fired === true && $status === 200 && $done === true && is_file( $sandbox. '/private/templates/'. $t. '.tpl' ) === false && $routes === [] && \Nino\Text::values( $site, '/template/'. $t ) === []
	&& is_file( $sandbox. '/private/data/builder/previous/'. $t. '.php' ) === false && array_filter( array_keys( (array) \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/html/images'] ), static fn( string $uri ): bool => str_contains( $uri, $t ) ) === []
	&& ( glob( $sandbox. '/public/images/template/'. $t. '/*/*' ) ?: [] ) === [] );

// a save of a page that was taken away before it began, from a state it read before, writes nothing and says why
$site['/nino/http/routes'] = \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/http/routes'];
$before = sourceSnapshot( $site );
$target = $state;
$target['texts'][$title]['de_DE'] = 'Zu spät';
$answer = \Nino\Modules\Builder\Store::commit( $site, $t, $state, $target, null );

check( 'a save of a page that is gone writes nothing: the answer says the page is gone and the files are what they were - no word, no last state', $answer === 'gone' && sourceSnapshot( $site ) === $before && \Nino\Text::values( $site, '/template/'. $t ) === [] );

// other writers while a save is in the step of the words: a word of another page, the template from another tab - which is why the save fails - and a route. What they wrote
// is theirs: the save puts back what it wrote and nothing of theirs, and the route waits for the lock and is written when the save is done
sourceCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Fremdlauf', 'en_US' => 'Foreign' ], 'addresses' => [ 'de_DE' => '/fremdlauf', 'en_US' => '/foreign-page' ], 'navs' => [], 'block' => 'hero-full' ] );
$site['/nino/http/routes'] = \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/http/routes'];
$t = 'page-fremdlauf';
[ , $open ] = sourceCall( $site, 'builder/open', [ 'template' => $t ] );
$title = '/template/'. $t. '/hero/title';
$was = \Nino\Text::values( $site, '/template/'. $t )[$title];
$marker = $sandbox. '/foreign.marker';
$fired = false;
$GLOBALS['ninoHook']['words'] = static function() use ( &$fired, $inside, $beside, $await, $marker, $t ): void {

	if( $fired === true || $inside( 'Nino\\Text::put' ) === false )
		return;

	$fired = true;
	$beside( 'foreign', $t, $marker );
	$await( static fn(): bool => is_file( $marker ), 300 );
};
$plant( $sandbox. '/private/text/de_DE.php', 'words' );
$state = \Nino\Modules\Builder\Store::state( $site, $t );
$target = $state;
$target['texts'][$title]['de_DE'] = 'Nur deutsch';
$target['source'] .= "<!-- ours -->\n";
$status = \Nino\Modules\Builder\Store::commit( $site, $t, $state, $target, null );
$await( static fn(): bool => str_contains( (string) file_get_contents( $sandbox. '/private/config.php' ), '/foreign\'' ), 600 );
unset( $site['./nino/filesystem/cache'] );
$config = \Nino\Filesystem::getFileContent( $site, '/config.php', [] );

check( 'what another writer wrote while a save was under way stays theirs when the save fails: their word of another page, their line in the template and their route are there, and the word the save wrote is the one it was',
	$fired === true && $status === 'changed' && ( \Nino\Text::values( $site, '/template/page-home' )['/template/page-home/hero/title']['en_US'] ?? '' ) === 'Written by somebody else'
	&& str_contains( (string) file_get_contents( $sandbox. '/private/templates/'. $t. '.tpl' ), 'other tab' ) === true && isset( $config['/nino/http/routes']['GET://foreign'] ) === true && \Nino\Text::values( $site, '/template/'. $t )[$title] === $was );

// two pages made at the same moment under the same address, round after round: one of them is made - whole: template, words, slot, picture and route - and the other
// is refused at the address, whichever is first
$rounds = 6;
$start = microtime( true ) + 1.0;
$procs = [];

foreach( [ 'A', 'B' ] as $who )
	$procs[$who] = proc_open( [ PHP_BINARY, __DIR__. '/fixtures/second.php', $sandbox, 'racer', (string) $start, (string) $rounds, $who, 'hero-full' ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes[$who], null, [ 'NINO_ROOT' => $root ] + $_ENV );

$told = [];

foreach( $procs as $who => $proc ) {
	$told[$who] = (array) json_decode( (string) stream_get_contents( $pipes[$who][1] ), true );
	proc_close( $proc );
}

unset( $site['./nino/filesystem/cache'] );
$config = \Nino\Filesystem::getFileContent( $site, '/config.php', [] );
$whole = [];

for( $round = 1; $round <= $rounds; $round++ ) {

	$made = array_values( array_filter( [ $told['A'][$round] ?? '', $told['B'][$round] ?? '' ], static fn( mixed $answer ): bool => str_starts_with( (string) $answer, 'page-' ) ) );
	$lost = array_values( array_filter( [ $told['A'][$round] ?? '', $told['B'][$round] ?? '' ], static fn( mixed $answer ): bool => str_starts_with( (string) $answer, 'page-' ) === false ) );
	$name = 'page-race-'. $round;
	$file = (string) ( $config['/nino/html/images']['/template/'. $name. '/hero/background']['filename'] ?? '' );
	$whole[] = $made === [ $name ] && count( $lost ) === 1 && is_file( $sandbox. '/private/templates/'. $name. '.tpl' ) === true && \Nino\Text::values( $site, '/template/'. $name ) !== [] && $file !== '' && is_file( $sandbox. '/public/images/'. $file ) === true
		&& count( array_filter( (array) $config['/nino/http/routes'], static fn( mixed $route ): bool => str_contains( (string) ( $route['body'] ?? '' ), $name. ']' ) ) ) === 2;
}

check( 'two pages made at the same moment under one address, '. $rounds. ' rounds with two processes: in each round one is made whole and the other is refused', array_filter( $whole, static fn( bool $ok ): bool => $ok === false ) === [] && count( $whole ) === $rounds );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nH. The variants of a block\n";

// A page with three blocks of the catalogue that have variants - as the dialog puts them in: the root of a template with the marks of its block - and two roots that are none of those:
// one that was built by hand and one whose block the project has not
$put = static function( string $key, string $form = '' ) use ( &$site ): string {

	$block = \Nino\Modules\Builder\Library::block( $site, $key, $form );

	return $block === null ? '' : rtrim( \Nino\Markup::write( $block['tree'], \Nino\Components::containers( $site ) ) );
};
$vSource = static fn( string $split, string $hero, string $list ): string => "<!-- nino:template-name Variants -->\n[template /templates/html-header]\n". $split. "\n". $hero. "\n". $list
	. "\n[section-wrap id=\"own\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title text=\"Own\"]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]"
	. "\n[section-wrap id=\"gone\" block=\"vanished\" variant=\"wide\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title text=\"Gone\"]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]"
	. "\n[section-wrap id=\"odd\" block=\"hero-full\" variant=\"nonsense\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title text=\"Odd\"]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]"
	. "\n[section-wrap id=\"badkey\" block=\"Bad Key\" variant=\"x y\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title text=\"Bad\"]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n[template /templates/html-footer]\n";

// The page has a route, as a page that is saved must have: it is made by the Builder, and its template is written over
ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
$routed = sourceCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Variants', 'en_US' => 'Variants' ], 'addresses' => [ 'de_DE' => '/variants', 'en_US' => '/variants-en' ], 'navs' => [], 'block' => '' ] );
\Nino\Filesystem::putFileContent( $site, '/templates/page-variants.tpl', $vSource( $put( 'split-image-text' ), $put( 'hero-full' ), $put( 'list-over-elements' ) ) );
$site['/nino/html/images']['/template/page-variants/split/picture'] = [ 'label' => 'Picture', 'width' => 1200, 'height' => 900, 'filename' => null ];
$site['/nino/html/images']['/template/page-variants/hero/background'] = [ 'label' => 'Background', 'width' => 1920, 'height' => 1080, 'filename' => null ];
// the slots are kept in the file of the project, as a save reads them: a save of this page gives the page its words and its pictures, and answers 500 for a slot that only the memory has
$kept = \Nino\Filesystem::getFileContent( $site, '/config.php', [] );
$kept['/nino/html/images'] = $site['/nino/html/images'];
\Nino\Filesystem::putFileContent( $site, '/config.php', $kept );

ninoUser( $site, 'variants-design@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*' ] );
[ $status, $variantsOpen ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-variants' ] );
$vTree = $variantsOpen['tree'] ?? [];
$atOf = static function( array $tree, string $id ): string {
	foreach( $tree as $at => $node )
		if( ( $node['a']['id'] ?? '' ) === $id )
			return (string) $at;
	return '';
};
$splitAt = $atOf( $vTree, 'split' );
$heroAt = $atOf( $vTree, 'hero' );
$listAt = $atOf( $vTree, 'list' );
$ownAt = $atOf( $vTree, 'own' );
$goneAt = $atOf( $vTree, 'gone' );
$oddAt = $atOf( $vTree, 'odd' );
$badAt = $atOf( $vTree, 'badkey' );
$told = [];

foreach( $variantsOpen['variants'] ?? [] as $entry )
	$told[$entry['at']] = $entry;

check( 'the pages of the variants have a route', $routed[0] === 200 && ( $routed[1]['template'] ?? '' ) === 'page-variants' );

check( 'the open answer of the one who designs tells each block of the page by the marks of its root - the place, the block of the catalogue, its name, the variant it has and the forms it has, the template first - a root without marks as its own layout, and one whose block the project has not as that, with its key',
	$status === 200 && $splitAt !== '' && $heroAt !== '' && $listAt !== '' && $ownAt !== '' && $goneAt !== '' && $oddAt !== '' && $badAt !== '' && count( $told ) === 7
	&& array_intersect_key( $told[(int) $splitAt], [ 'state' => 1, 'key' => 1, 'current' => 1, 'items' => 1 ] ) === [ 'state' => 'block', 'key' => 'split-image-text', 'current' => '', 'items' => [ [ '', $told[(int) $splitAt]['items'][0][1], [] ], [ 'image-right', $told[(int) $splitAt]['items'][1][1], [] ] ] ]
	&& array_column( $told[(int) $heroAt]['items'], 0 ) === [ '', 'image-compact', 'plain' ] && array_column( $told[(int) $listAt]['items'], 0 ) === [ '', 'offset', 'tinted' ] && $told[(int) $heroAt]['current'] === ''
	&& isset( $told[(int) $splitAt]['name']['de_DE'], $told[(int) $splitAt]['name']['en_US'], $told[(int) $splitAt]['items'][0][1]['de_DE'], $told[(int) $splitAt]['items'][1][1]['en_US'] ) === true
	&& $told[(int) $ownAt] === [ 'at' => (int) $ownAt, 'state' => 'own' ] && $told[(int) $goneAt] === [ 'at' => (int) $goneAt, 'state' => 'gone', 'key' => 'vanished' ]
	&& ( $told[(int) $oddAt]['unknown'] ?? false ) === true && $told[(int) $oddAt]['current'] === 'nonsense' && isset( $told[(int) $heroAt]['unknown'] ) === false && $told[(int) $badAt]['state'] === 'gone' );

$choose = static function( array $tree, string $at, string $name, array $more = [] ) use ( &$site ): array {
	return sourceCall( $site, 'builder/variant', [ 'template' => 'page-variants', 'tree' => $tree, 'at' => $at, 'name' => $name ] + $more );
};
$flat = static function( array $nodes ) use ( &$flat ): array {

	$out = [];

	foreach( $nodes as $node ) {
		$out[] = isset( $node['n'] ) === true ? [ $node['n'], $node['s'] ?? '', $node['a'] ?? [], is_array( $node['c'] ?? null ) === true ? $flat( $node['c'] ) : null ] : [ 't', $node['t'] ?? '' ];
	}

	return $out;
};
$template = static function( string $key, string $variant, string $id ) use ( &$site ): array {

	$block = \Nino\Modules\Builder\Library::block( $site, $key, $variant );

	return \Nino\Modules\Builder\Tree::renamed( $block['tree'][0], \Nino\Components::components( $site ), $block['id'], $id );
};
$before = sourceSnapshot( $site );
[ $setStatus, $set ] = $choose( $vTree, $splitAt, 'image-right' );
$treeRight = $vTree;
$treeRight[(int) $splitAt] = $set['node'] ?? [];
[ $backStatus, $backSet ] = $choose( $treeRight, $splitAt, '' );
[ , $previewRight ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-variants', 'tree' => $treeRight, 'texts' => [], 'inserted' => [ 'split' => 'split-image-text/image-right' ] ] );
$rightNow = array_column( array_filter( $previewRight['variants'] ?? [], static fn( array $entry ): bool => $entry['key'] === 'split-image-text' ), 'current' );

check( 'a variant is set by the server from the marks of the root: the root of the template of the variant, under the id the root has and with the marks of the block and the variant - the row of the picture has reverse - the draft that comes of it is told as that variant, the form of block.tpl gives back the tree the page began with, and nothing is written',
	$setStatus === 200 && ( $set['node']['a']['block'] ?? '' ) === 'split-image-text' && ( $set['node']['a']['variant'] ?? '' ) === 'image-right' && ( $set['node']['c'][1]['a']['reverse'] ?? '' ) === 'on' && $flat( [ $set['node'] ] ) === $flat( [ $template( 'split-image-text', 'image-right', 'split' ) ] )
	&& ( $set['variant'] ?? '' ) === 'image-right' && ( $set['claim'] ?? '' ) === 'split-image-text/image-right' && $rightNow === [ 'image-right' ] && $backStatus === 200 && $flat( [ $backSet['node'] ?? [] ] ) === $flat( [ $vTree[(int) $splitAt] ] ) && ( $backSet['claim'] ?? '' ) === 'split-image-text'
	&& ( $set['lost'] ?? null ) === [] && sourceSnapshot( $site ) === $before );

// the root keeps the id it has, whatever the template calls its own: a block with the number of a copy keeps it, and every id inside that begins with the id of the root begins with the same
$numbered = $vTree;
$numbered[(int) $splitAt]['a']['id'] = 'split-2';
[ $numberedStatus, $numberedSet ] = $choose( $numbered, $splitAt, 'image-right' );

check( 'a variant is put in under the id the root has: the root of a copy, split-2, stays split-2 - the template names its root split - and carries the marks of the variant',
	$numberedStatus === 200 && ( $numberedSet['node']['a']['id'] ?? '' ) === 'split-2' && $flat( [ $numberedSet['node'] ?? [] ] ) === $flat( [ $template( 'split-image-text', 'image-right', 'split-2' ) ] ) && ( $numberedSet['node']['a']['variant'] ?? '' ) === 'image-right' );

// the draft that comes of a variant is held to the rule of the step: a tree that holds markup the one who designs may not write is refused with the markup's own code, whatever the variant
$withMarkup = $vTree;
$withMarkup[(int) $listAt]['c'][] = [ 'n' => 'html', 's' => '', 'a' => [], 'c' => [ [ 't' => '<b>x</b>' ] ] ];
[ $markupStatus, $markupBody ] = $choose( $withMarkup, $splitAt, 'image-right' );

check( 'a variant that is asked for in a draft that holds markup the step may not write is refused by the rule of the draft - 403, the code of the markup - and gives no tree', $markupStatus === 403 && ( $markupBody['code'] ?? '' ) === 'builder_refused_html' && isset( $markupBody['node'] ) === false );

// every form of every block of the page that has some can be set and is told by its marks
$all = [];

foreach( $variantsOpen['variants'] ?? [] as $entry )
	foreach( $entry['items'] ?? [] as [ $name ] ) {
		[ $one, $made ] = $choose( $vTree, (string) $entry['at'], $name );
		$made = $made['node'] ?? [];
		$copy = $vTree;
		$copy[(int) $entry['at']] = $made;
		[ , $answer ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-variants', 'tree' => $copy, 'texts' => [], 'inserted' => [ (string) $made['a']['id'] => $entry['key']. ( $name === '' ? '' : '/'. $name ) ] ] );
		$now = array_values( array_filter( $answer['variants'] ?? [], static fn( array $other ): bool => $other['at'] === $entry['at'] ) );
		$marked = $name === '' ? isset( $made['a']['variant'] ) === false : ( $made['a']['variant'] ?? '' ) === $name;
		$all[$entry['key']. ' '. $name] = $one === 200 && ( $now[0]['current'] ?? null ) === $name && ( $made['a']['id'] ?? '' ) === ( $vTree[(int) $entry['at']]['a']['id'] ?? '' ) && ( $made['a']['block'] ?? '' ) === $entry['key'] && $marked === true;
	}

check( 'each form of each block of the page - the picture at either side, the hero in three, the list on three grounds - is set and is the variant that is told for the draft afterwards: '. count( $all ). ' of them', count( $all ) === 8 && array_filter( $all, static fn( bool $ok ): bool => $ok === false ) === [] );

// what a request names is the place of the block and the name of the variant, and nothing else: another block or a key of the catalogue it brings is not read
[ $other ] = $choose( $vTree, $splitAt, 'image-right', [ 'key' => 'hero-full', 'block' => 'hero-full', 'variant' => 'plain', 'origin' => 'hero-full' ] );
[ , $same ] = $choose( $vTree, $splitAt, 'image-right', [ 'key' => 'hero-full', 'block' => 'hero-full' ] );

check( 'a request that brings the key of a block or a block of its own is answered as one that does not: the block and its variants are the marks of the root\'s and the catalogue\'s', $other === 200 && ( $same['node'] ?? null ) === ( $set['node'] ?? 0 ) );

$tries = [
	'a name no block has'							=> [ $splitAt, 'upside-down', 403, 'builder_variant' ],
	'a variant of another block'		=> [ $splitAt, 'image-compact', 403, 'builder_variant' ],
	'a name that is no word'				=> [ $splitAt, 'image-right"] [html]', 403, 'builder_variant' ],
	'a root without marks'					=> [ $ownAt, 'image-right', 403, 'builder_variant_own' ],
	'a block the project has not'		=> [ $goneAt, 'wide', 403, 'builder_variant_gone' ],
	'a call that is no block'				=> [ (string) array_key_first( array_filter( $vTree, static fn( array $node ): bool => ( $node['n'] ?? '' ) === 'template' ) ), 'image-right', 403, '' ],
	'a place that is none'					=> [ '99', 'image-right', 400, 'builder_place' ],
	'a place that is no number'			=> [ 'root', 'image-right', 400, 'builder_place' ],
	'a place with a sign'						=> [ '-1', 'image-right', 400, 'builder_place' ],
];
$answers = [];

foreach( $tries as $label => [ $place, $name, $code, $why ] ) {
	[ $one, $body ] = $choose( $vTree, $place, $name );
	$answers[$label] = $one === $code && ( $why === '' || ( $body['code'] ?? '' ) === $why ) && isset( $body['node'] ) === false;
}

check( 'a name no block has, the variant of another block, a name that is no word, a root without marks, a block the project has not, a call that is no block and a place that is none are refused - 403 for the block and its name with the code that says which, 400 for the place - and nothing is written',
	array_filter( $answers, static fn( bool $ok ): bool => $ok === false ) === [] && count( $answers ) === 9 && sourceSnapshot( $site ) === $before );

// the page that is left as it is: a root whose block the project has not is saved as it stands and keeps its marks, the root without marks gets none, and a switch of another block does not touch them
$retext = static function( array $node, string $text ) use ( &$retext ): array {

	if( ( $node['n'] ?? '' ) === 'section-title' ) {
		$node['a']['text'] = $text;
		return $node;
	}

	foreach( $node['c'] ?? [] as $at => $inner )
		if( isset( $inner['n'] ) === true && ( $changed = $retext( $inner, $text ) ) !== $inner ) {
			$node['c'][$at] = $changed;
			return $node;
		}

	return $node;
};
$edited = $vTree;
$edited[(int) $ownAt] = $retext( $vTree[(int) $ownAt], 'Own x' );
$edited[(int) $goneAt] = $retext( $vTree[(int) $goneAt], 'Gone x' );
[ $stay ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-variants', 'tree' => $edited, 'texts' => [], 'base' => $variantsOpen['stamp'] ] );
$staySource = (string) file_get_contents( $sandbox. '/private/templates/page-variants.tpl' );

check( 'a page with a root that names a block the project has not and one without marks is saved: what was changed in them is written, the marks of the one are kept to the letter, the other gets none, and the blocks that carry marks are as they were',
	$stay === 200 && str_contains( $staySource, "[section-wrap id=\"gone\" block=\"vanished\" variant=\"wide\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title text=\"Gone x\"]" ) === true && str_contains( $staySource, "[section-wrap id=\"own\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title text=\"Own x\"]" ) === true
	&& str_contains( $staySource, $put( 'split-image-text' ) ) === true && str_contains( $staySource, $put( 'hero-full' ) ) === true && str_contains( $staySource, $put( 'list-over-elements' ) ) === true );
sourceCall( $site, 'builder/restore', [ 'template' => 'page-variants' ] );
$staySource = (string) file_get_contents( $sandbox. '/private/templates/page-variants.tpl' );

// a block that was rebuilt by hand - a row put in, a call taken out, a component of another name - keeps what its marks say: the marks are not told from the form, and the choice can still be set
$rebuilt = [
	'a row put in'					=> static function( array $node ): array { $node['c'][] = [ 'n' => 'section-row', 's' => '', 'a' => [], 'c' => [] ]; return $node; },
	'the row taken out'			=> static function( array $node ): array { $node['c'] = [ $node['c'][0] ]; return $node; },
	'the row set by hand'		=> static function( array $node ): array { $node['c'][1]['a']['gap'] = '4'; return $node; },
	'the ground of the root'	=> static function( array $node ): array { $node['a']['ground'] = 'dark'; return $node; },
];
$kept = [];

foreach( $rebuilt as $label => $make ) {
	$tree = $vTree;
	$tree[(int) $splitAt] = $make( $tree[(int) $splitAt] );
	$answer = sourceCall( $site, 'builder/preview', [ 'template' => 'page-variants', 'tree' => $tree, 'texts' => [] ] )[1]['variants'] ?? [];
	$entry = array_values( array_filter( $answer, static fn( array $one ): bool => $one['key'] === 'split-image-text' ) );
	[ $reset, $replaced ] = $choose( $tree, $splitAt, 'image-right' );
	$kept[$label] = count( $entry ) === 1 && $entry[0]['current'] === '' && $reset === 200 && $flat( [ $replaced['node'] ?? [] ] ) === $flat( [ $template( 'split-image-text', 'image-right', 'split' ) ] );
}

check( 'a block that was rebuilt by hand - a row put in or taken out, the row set by hand, the ground of the root - is still the block and variant its marks say, and a variant that is set replaces what stands under the root',
	array_filter( $kept, static fn( bool $ok ): bool => $ok === false ) === [] && count( $kept ) === 4 );

// the source of the page laid out afresh - spaces for tabs, the root on one line - tells the same blocks: nothing is told from the way the source is written
$reindented = str_replace( "\t", '  ', (string) file_get_contents( $sandbox. '/private/templates/page-variants.tpl' ) );
\Nino\Filesystem::putFileContent( $site, '/templates/page-variants.tpl', $reindented );
[ , $reOpen ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-variants' ] );
$kinds = array_map( static fn( array $entry ): array => array_intersect_key( $entry, [ 'state' => 1, 'key' => 1, 'current' => 1 ] ), $reOpen['variants'] ?? [] );

check( 'a page whose source was laid out afresh by hand - the tabs are spaces - is told the same: the same blocks, the same variants',
	$reindented !== $staySource && count( $kinds ) === 7 && array_column( $kinds, 'key' ) === array_column( $variantsOpen['variants'], 'key' ) && array_column( $kinds, 'current' ) === array_column( $variantsOpen['variants'], 'current' ) );
\Nino\Filesystem::putFileContent( $site, '/templates/page-variants.tpl', $staySource );

// the rights: the content step has no choice of variants, in no answer, and every action that sets one is a 403 for it
ninoUser( $site, 'variants-content@example.com', [ '/_admin/builder/manage', '/_admin/builder/content/*' ] );
$before = sourceSnapshot( $site );
[ , $contentOpen ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-variants' ] );
[ , $contentPreview ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-variants', 'tree' => $vTree, 'texts' => [] ] );
[ $contentStatus, $contentBody ] = $choose( $vTree, $splitAt, 'image-right' );
$contentMarks = sourceCall( $site, 'builder/blockuses' );
[ $contentSwitched ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-variants', 'tree' => $treeRight, 'texts' => [], 'inserted' => [ 'split' => 'split-image-text/image-right' ], 'base' => $contentOpen['stamp'] ?? '' ] );
[ $contentMarked ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-variants', 'tree' => $treeRight, 'texts' => [], 'base' => $contentOpen['stamp'] ?? '' ] );

check( 'the one who may only write the content is told of no variants - not in the open answer, not in a preview - and is refused by the action that sets one and the one that finds where the blocks are used: 403, the level - and a save that changes the marks of a root is refused as a change of the build; nothing is written',
	isset( $contentOpen['variants'] ) === false && isset( $contentPreview['variants'] ) === false && $contentStatus === 403 && ( $contentBody['code'] ?? '' ) === 'builder_level' && $contentMarks[0] === 403 && $contentSwitched === 403 && $contentMarked === 403 && sourceSnapshot( $site ) === $before );

// the title of a type of elements that a loop of the page shows is told to every step, and no other title: the one who only writes the content reads "Services" where the loop says /services
\Nino\Elements::insertElementType( $site, '/unused-type', [ 'title' => [ 'type' => 'string' ] ] );
\Nino\Filesystem::putFileContent( $site, '/templates/page-typed.tpl', "<!-- nino:template-name Typed -->\n[template /templates/html-header]\n[section-wrap id=\"typed\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[collection /services]\n\t\t\t\t[section-title .title]\n\t\t\t[/collection]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n[template /templates/html-footer]\n" );
$summary = array_column( \Nino\Modules\Elements\Types::summaries( $site ), 'title', 'uri' );
[ , $typedContent ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-typed' ] );
[ , $plainContent ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-home' ] );

check( 'the answer of an opened page tells the one who may only write the content the title of the type its loop shows - and the title of no type the page does not show',
	( $typedContent['titles'] ?? null ) === [ '/services' => (string) $summary['services'] ] && $summary['services'] !== '' && ( $plainContent['titles'] ?? null ) === [] );

ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );

// the tile of the dialog is one for each block and offers its forms: the template first, and each variant that can be put in
[ , $listed ] = sourceCall( $site, 'builder/blocks' );
$tiles = array_map( static fn( array $forms ): array => array_column( $forms, 0 ), array_column( $listed['blocks'] ?? [], 'variants', 'key' ) );
$keys = array_column( $listed['blocks'] ?? [], 'key' );
// the blocks whose block.json names no variants: their tiles offer no forms
$plain = array_filter( $tiles, static fn( string $key ): bool => ( \Nino\Blocks::all( $site )[$key]['variants'] ?? [] ) === [], ARRAY_FILTER_USE_KEY );
$labelled = array_column( $listed['blocks'] ?? [], 'variants', 'key' )['hero-full'] ?? [];

check( 'the dialog lists one tile for each block - a block with variants is not listed once for each - and the tile has the forms of its block, the template first, none where the block has none, each with a label in both languages',
	count( $keys ) === count( array_unique( $keys ) ) && ( $tiles['split-image-text'] ?? [] ) === [ '', 'image-right' ] && ( $tiles['hero-full'] ?? [] ) === [ '', 'image-compact', 'plain' ] && ( $tiles['list-over-elements'] ?? [] ) === [ '', 'offset', 'tinted' ]
	&& $plain !== [] && array_filter( $plain, static fn( array $names ): bool => $names !== [] ) === [] && count( $labelled ) === 3 && array_filter( $labelled, static fn( array $form ): bool => ( $form[1]['de_DE'] ?? '' ) === '' || ( $form[1]['en_US'] ?? '' ) === '' ) === [] );

// a variant whose template needs a feature that is off is the only one that is grey: it is listed with the keys of the features it lacks - in the dialog and in the choice of the block that has it -, the
// form of block.tpl and the other variants can be put in, and the grey one is none that can be set
$greyWrap = static fn( string $more ): string => "[section-wrap id=\"greyed\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title ~title]\n". $more. "\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]";
$greyWrote = \Nino\Modules\Builder\Custom::write( $site, 'greyed', [
	'json'			=> json_encode( [ 'name' => $words = [ 'en_US' => 'Greyed', 'de_DE' => 'Grau' ], 'description' => $words, 'category' => 'content', 'rank' => 95, 'images' => new \stdClass(), 'label' => [ 'en_US' => 'Plain', 'de_DE' => 'Schlicht' ],
		'variants' => [ 'off' => [ 'label' => [ 'en_US' => 'Copy', 'de_DE' => 'Kopie' ] ], 'on' => [ 'label' => [ 'en_US' => 'Wide', 'de_DE' => 'Breit' ] ] ] ] ). "\n",
	'tpl'				=> $greyWrap( '' ),
	'variants'	=> [ 'off' => $greyWrap( "\t\t\t[copy text=\"x\"]\n" ), 'on' => str_replace( '[section-wrap id="greyed"]', '[section-wrap id="greyed" ground="alt"]', $greyWrap( '' ) ) ],
	'texts'			=> [ 'en_US' => "{\"title\": \"T\"}\n", 'de_DE' => "{\"title\": \"T\"}\n" ],
] );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
$greyed = \Nino\Blocks::all( $site )['greyed'] ?? [];
$greyForms = \Nino\Modules\Builder\Library::forms( $site, 'greyed', $greyed );
[ , $greyListed ] = sourceCall( $site, 'builder/blocks' );
$greyTile = array_column( $greyListed['blocks'] ?? [], 'variants', 'key' )['greyed'] ?? [];
$greyRoot = \Nino\Modules\Builder\Library::block( $site, 'greyed', '' )['tree'][0] ?? [];
$greyTree = $vTree;
$greyTree[(int) $splitAt] = $greyRoot;
[ , $greyPreview ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-variants', 'tree' => $greyTree, 'texts' => [], 'inserted' => [ 'greyed' => 'greyed' ] ] );
$greyShown = array_values( array_filter( $greyPreview['variants'] ?? [], static fn( array $entry ): bool => ( $entry['key'] ?? '' ) === 'greyed' ) );
[ $greySet, $greyBody ] = $choose( $greyTree, $splitAt, 'off' );
[ $greyOn ] = $choose( $greyTree, $splitAt, 'on' );

check( 'a variant that needs a feature that is off is the only one that is grey: listed with the keys of the features it lacks - in the tile of the dialog and in the forms the page tells of the block - not one that can be put in or set (403, the code of a variant), while the form of block.tpl and the other variant are',
	isset( $greyWrote['key'] ) === true && array_column( $greyForms, 0 ) === [ '', 'off', 'on' ] && array_column( $greyForms, 2 ) === [ [], [ 'copy' ], [] ] && array_column( $greyTile, 0 ) === [ '', 'off', 'on' ] && array_column( $greyTile, 2 ) === [ [], [ 'copy' ], [] ]
	&& \Nino\Modules\Builder\Library::block( $site, 'greyed', 'off' ) === null && \Nino\Modules\Builder\Library::block( $site, 'greyed', 'on' ) !== null
	&& count( $greyShown ) === 1 && array_column( $greyShown[0]['items'], 2 ) === [ [], [ 'copy' ], [] ] && $greySet === 403 && ( $greyBody['code'] ?? '' ) === 'builder_variant' && $greyOn === 200 );
\Nino\Modules\Builder\Custom::drop( $site, 'greyed' );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );

// the same where block.tpl needs the feature that is off: only that form is grey, the block is offered with the variant that needs none
$headWrote = \Nino\Modules\Builder\Custom::write( $site, 'greyhead', [
	'json'			=> json_encode( [ 'name' => $words = [ 'en_US' => 'Grey head', 'de_DE' => 'Grauer Kopf' ], 'description' => $words, 'category' => 'content', 'rank' => 96, 'images' => new \stdClass(), 'label' => [ 'en_US' => 'Copy', 'de_DE' => 'Kopie' ],
		'variants' => [ 'on' => [ 'label' => [ 'en_US' => 'Wide', 'de_DE' => 'Breit' ] ] ] ] ). "\n",
	'tpl'				=> str_replace( 'greyed', 'greyhead', $greyWrap( "\t\t\t[copy text=\"x\"]\n" ) ),
	'variants'	=> [ 'on' => str_replace( 'greyed', 'greyhead', $greyWrap( '' ) ) ],
	'texts'			=> [ 'en_US' => "{\"title\": \"T\"}\n", 'de_DE' => "{\"title\": \"T\"}\n" ],
] );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
ninoWarnings();
[ $headListStatus, $headListed ] = sourceCall( $site, 'builder/blocks' );
$headWarned = ninoWarnings();
$headEntry = array_column( $headListed['blocks'] ?? [], null, 'key' )['greyhead'] ?? [];
// the variant is put in for real: a page of its own, the block saved with its marks and the words it reads
sourceCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Grey head', 'en_US' => 'Grey head' ], 'addresses' => [ 'de_DE' => '/greyhead', 'en_US' => '/greyhead-en' ], 'navs' => [], 'block' => '' ] );
[ , $headOpen ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-greyhead' ] );
$headNode = \Nino\Modules\Builder\Library::block( $site, 'greyhead', 'on' );
$headTree = $headOpen['tree'] ?? [];
$footAt = count( $headTree );
foreach( $headTree as $at => $node )
	if( ( $node['n'] ?? '' ) === 'template' && str_contains( (string) ( $node['s'] ?? '' ), 'footer' ) === true )
		$footAt = (int) $at;
array_splice( $headTree, $footAt, 0, [ $headNode['tree'][0] ?? [] ] );
[ $headSaved, $headSave ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-greyhead', 'tree' => $headTree, 'texts' => [ '/template/page-greyhead/greyhead/title' => [ 'de_DE' => (string) ( $headNode['texts']['de_DE']['title'] ?? '' ), 'en_US' => (string) ( $headNode['texts']['en_US']['title'] ?? '' ) ] ], 'inserted' => [ (string) ( $headNode['id'] ?? '' ) => 'greyhead/on' ], 'pictures' => [], 'base' => $headOpen['stamp'] ?? '' ] );
$headWritten = (string) @file_get_contents( $sandbox. '/private/templates/page-greyhead.tpl' );
$headMarks = 'block="greyhead" variant="on"';
$headWarned = array_merge( $headWarned, ninoWarnings() );
check( 'a block whose block.tpl needs a feature that is off is grey only in that form: the tile offers it with the variant that needs none, block.tpl listed with the features it lacks, and only the variant can be put in',
	isset( $headWrote['key'] ) === true && array_key_exists( 'off', $headEntry ) === true && $headEntry['off'] === null && array_column( $headEntry['variants'] ?? [], 0 ) === [ '', 'on' ] && array_column( $headEntry['variants'] ?? [], 2 ) === [ [ 'copy' ], [] ]
	&& \Nino\Modules\Builder\Library::block( $site, 'greyhead', '' ) === null && \Nino\Modules\Builder\Library::block( $site, 'greyhead', 'on' ) !== null
	&& $headListStatus === 200 && $headWarned === [] && ( $headNode['texts']['en_US']['title'] ?? '' ) === 'T' && $headSaved === 200 && str_contains( $headWritten, $headMarks ) === true
	&& ( \Nino\Text::values( $site, '/template/page-greyhead' )['/template/page-greyhead/greyhead/title']['en_US'] ?? '' ) === 'T' );
\Nino\Modules\Builder\Custom::drop( $site, 'greyhead' );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );

// a block of three forms - block.tpl, B that is the standard form, C that is hidden - is offered without C and with B first, and a section that has C keeps C in its choice while no other section can change to it; a block
// that is left with one form to choose offers that one
$formWrap = static fn( string $id, string $more ): string => "[section-wrap id=\"". $id. "\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title ~title]\n". $more. "\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]";
$formText = [ 'en_US' => "{\"title\": \"T\"}\n", 'de_DE' => "{\"title\": \"T\"}\n" ];
$formName = static fn( string $name ): array => [ 'en_US' => $name, 'de_DE' => $name ];
$formWrote = \Nino\Modules\Builder\Custom::write( $site, 'tripled', [
	'json'			=> json_encode( [ 'name' => $formName( 'Tripled' ), 'description' => $formName( 'Tripled' ), 'category' => 'content', 'rank' => 95, 'images' => new \stdClass(), 'label' => $formName( 'Base' ), 'standard' => 'bee',
		'variants' => [ 'cee' => [ 'label' => $formName( 'Cee' ), 'hidden' => true ], 'bee' => [ 'label' => $formName( 'Bee' ) ] ] ] ). "\n",
	'tpl'				=> $formWrap( 'tripled', '' ),
	'variants'	=> [ 'cee' => $formWrap( 'tripled', "\t\t\t[section-title ~title]\n" ), 'bee' => $formWrap( 'tripled', "\t\t\t[section-title ~title]\n\t\t\t[section-title ~title]\n" ) ],
	'texts'			=> $formText,
] );
$soloWrote = \Nino\Modules\Builder\Custom::write( $site, 'solo', [
	'json'			=> json_encode( [ 'name' => $formName( 'Solo' ), 'description' => $formName( 'Solo' ), 'category' => 'content', 'rank' => 96, 'images' => new \stdClass(), 'label' => $formName( 'Base' ), 'standard' => 'bee', 'hidden' => true,
		'variants' => [ 'bee' => [ 'label' => $formName( 'Bee' ) ] ] ] ). "\n",
	'tpl'				=> $formWrap( 'solo', '' ),
	'variants'	=> [ 'bee' => $formWrap( 'solo', "\t\t\t[section-title ~title]\n" ) ],
	'texts'			=> $formText,
] );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
[ , $formsListed ] = sourceCall( $site, 'builder/blocks' );
$formsOffered = array_column( $formsListed['blocks'] ?? [], 'variants', 'key' );
$formsTree = static function( string $form ) use ( &$site, $vTree, $splitAt ): array {

	$tree = $vTree;
	$tree[(int) $splitAt] = \Nino\Modules\Builder\Library::block( $site, 'tripled', $form )['tree'][0] ?? [];

	return $tree;
};
// A form that block.json hides is kept by the section that has it, and a section is what the saved page has: the account that does not see what is hidden is held to the page as it is saved, so the page is
// saved with the form on it before the section is asked about
$onForm = static function( string $form ) use ( &$site, $formsTree ): array {

	$tree = $formsTree( $form );

	\Nino\Filesystem::putFileContent( $site, '/templates/page-variants.tpl', (string) ( \Nino\Modules\Builder\Tree::canonical( $site, $tree )[0] ?? '' ) );

	return $tree;
};
$formsShown = static function( string $form ) use ( &$site, $onForm ): array {

	[ , $preview ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-variants', 'tree' => $onForm( $form ), 'texts' => [], 'inserted' => [ 'tripled' => 'tripled'. ( $form === '' ? '' : '/'. $form ) ] ] );

	return array_values( array_filter( $preview['variants'] ?? [], static fn( array $entry ): bool => ( $entry['key'] ?? '' ) === 'tripled' ) );
};
$onBase = $formsShown( '' );
$onCee = $formsShown( 'cee' );
[ $toCee, $toCeeBody ] = $choose( $onForm( '' ), $splitAt, 'cee' );
[ $toBee ] = $choose( $onForm( '' ), $splitAt, 'bee' );
[ $toBeeFromCee ] = $choose( $onForm( 'cee' ), $splitAt, 'bee' );
[ $toBase ] = $choose( $onForm( 'cee' ), $splitAt, '' );
[ $toSame ] = $choose( $onForm( 'cee' ), $splitAt, 'cee' );
$beeRoot = \Nino\Modules\Builder\Library::block( $site, 'tripled', 'bee' )['tree'][0]['a'] ?? [];

// block.tpl hidden: a section that has it keeps it in its choice, behind the standard form, and no other section is set to it
\Nino\Modules\Builder\Custom::drop( $site, 'tripled' );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
$formBase = \Nino\Modules\Builder\Custom::write( $site, 'tripled', [
	'json'			=> json_encode( [ 'name' => $formName( 'Tripled' ), 'description' => $formName( 'Tripled' ), 'category' => 'content', 'rank' => 95, 'images' => new \stdClass(), 'label' => $formName( 'Base' ), 'standard' => 'bee', 'hidden' => true,
		'variants' => [ 'cee' => [ 'label' => $formName( 'Cee' ) ], 'bee' => [ 'label' => $formName( 'Bee' ) ] ] ] ). "\n",
	'tpl'				=> $formWrap( 'tripled', '' ),
	'variants'	=> [ 'cee' => $formWrap( 'tripled', "\t\t\t[section-title ~title]\n" ), 'bee' => $formWrap( 'tripled', "\t\t\t[section-title ~title]\n\t\t\t[section-title ~title]\n" ) ],
	'texts'			=> $formText,
] );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
$baseHidden = $formsShown( '' );
$baseHiddenOffered = array_column( ( sourceCall( $site, 'builder/blocks' )[1]['blocks'] ?? [] ), 'variants', 'key' )['tripled'] ?? [];
[ $beeToBase ] = $choose( $onForm( 'bee' ), $splitAt, '' );
[ $baseToBase ] = $choose( $onForm( '' ), $splitAt, '' );
[ $ceeToBase, $ceeToBaseBody ] = $choose( $onForm( 'cee' ), $splitAt, '' );

check( 'a block whose block.tpl is hidden: the dialog offers bee and cee, a section that has block.tpl keeps it in its choice - bee, block.tpl, cee - and the section of another form is refused the switch to it (403, the code of a variant)',
	isset( $formBase['key'] ) === true && array_column( $baseHiddenOffered, 0 ) === [ 'bee', 'cee' ] && count( $baseHidden ) === 1 && array_column( $baseHidden[0]['items'], 0 ) === [ 'bee', '', 'cee' ] && $baseHidden[0]['current'] === ''
	&& $beeToBase === 403 && $ceeToBase === 403 && ( $ceeToBaseBody['code'] ?? '' ) === 'builder_variant' && $baseToBase === 200 );

check( 'a block of three forms, bee the standard and cee hidden, is offered as bee first and the form of block.tpl - none for cee - and a block left with one visible form offers that one; a section that has cee keeps it in its choice, behind the standard form and block.tpl, and no section can be set to it (403, the code of a variant) - the section that has it is set to bee and to block.tpl, and to cee',
	isset( $formWrote['key'] ) === true && isset( $soloWrote['key'] ) === true && array_column( $formsOffered['tripled'] ?? [], 0 ) === [ 'bee', '' ] && array_column( $formsOffered['solo'] ?? [], 0 ) === [ 'bee' ]
	&& count( $onBase ) === 1 && array_column( $onBase[0]['items'], 0 ) === [ 'bee', '' ] && count( $onCee ) === 1 && array_column( $onCee[0]['items'], 0 ) === [ 'bee', '', 'cee' ] && $onCee[0]['current'] === 'cee'
	&& $toCee === 403 && ( $toCeeBody['code'] ?? '' ) === 'builder_variant' && $toBee === 200 && $toBeeFromCee === 200 && $toBase === 200 && $toSame === 200
	&& ( $beeRoot['block'] ?? '' ) === 'tripled' && ( $beeRoot['variant'] ?? '' ) === 'bee' );
\Nino\Filesystem::putFileContent( $site, '/templates/page-variants.tpl', $staySource );

// what block.json leaves out of the choice - a block that is unlisted, a form that is hidden - is offered to an account that holds the right to see it, with a mark, and to no other; the server holds the same line where a block is
// put in, a tile is drawn and a page is made, and what a saved page has stays with every account. 'tucked' is unlisted and has a hidden variant, 'shy' is listed and has one, 'tripled' has block.tpl hidden and bee as its
// standard form, 'fall' and 'fallh' have a standard form that needs a feature which is off (block.tpl is shown for the one and hidden for the other), 'hdr' is an unlisted block of a header
$hideWrite = static function( string $key, array $json, array $forms ) use ( &$site, $formName, $formWrap, $formText ): array {

	$variants = [];

	foreach( $forms as $name => $more )
		$variants[$name] = [ 'label' => $formName( ucfirst( $name ) ) ] + ( $more[1] ?? [] );

	return \Nino\Modules\Builder\Custom::write( $site, $key, [
		'json'			=> json_encode( [ 'name' => $formName( ucfirst( $key ) ), 'description' => $formName( ucfirst( $key ) ), 'category' => 'content', 'rank' => 97, 'images' => new \stdClass() ] + ( $forms === [] ? [] : [ 'label' => $formName( 'Base' ) ] ) + $json
			+ ( $forms === [] ? [] : [ 'variants' => $variants ] ) ). "\n",
		'tpl'				=> $formWrap( $key, '' ),
		'variants'	=> array_map( static fn( array $more ): string => $formWrap( $key, $more[0] ), $forms ),
		'texts'			=> $formText,
	] );
};
$title = "\t\t\t[section-title ~title]\n";
$formWrote = \Nino\Modules\Builder\Custom::write( $site, 'tripled', [
	'json'			=> json_encode( [ 'name' => $formName( 'Tripled' ), 'description' => $formName( 'Tripled' ), 'category' => 'content', 'rank' => 95, 'images' => new \stdClass(), 'label' => $formName( 'Base' ), 'standard' => 'bee', 'hidden' => true,
		'variants' => [ 'cee' => [ 'label' => $formName( 'Cee' ) ], 'bee' => [ 'label' => $formName( 'Bee' ) ] ] ] ). "\n",
	'tpl'				=> $formWrap( 'tripled', '' ),
	'variants'	=> [ 'cee' => $formWrap( 'tripled', $title ), 'bee' => $formWrap( 'tripled', $title. $title ) ],
	'texts'			=> $formText,
] );
$tuckedWrote = $hideWrite( 'tucked', [ 'unlisted' => true ], [ 'wide' => [ $title ], 'secret' => [ $title. $title, [ 'hidden' => true ] ] ] );
$shyWrote = $hideWrite( 'shy', [], [ 'open' => [ $title ], 'secret' => [ $title. $title, [ 'hidden' => true ] ] ] );
$offWrap = static fn( string $key ): string => str_replace( '[section-title ~title]', '[section-title ~title]'. "\n\t\t\t".'[copy text="x"]', $formWrap( $key, $title ) );

foreach( [ 'fall' => [], 'fallh' => [ 'hidden' => true ] ] as $key => $more )
	\Nino\Modules\Builder\Custom::write( $site, $key, [
		'json'			=> json_encode( [ 'name' => $formName( ucfirst( $key ) ), 'description' => $formName( ucfirst( $key ) ), 'category' => 'content', 'rank' => 97, 'images' => new \stdClass(), 'label' => $formName( 'Base' ), 'standard' => 'fx',
			'variants' => [ 'fx' => [ 'label' => $formName( 'Fx' ) ] ] ] + $more ). "\n",
		'tpl'				=> $formWrap( $key, '' ),
		'variants'	=> [ 'fx' => $offWrap( $key ) ],
		'texts'			=> $formText,
	] );

$hdrWrote = \Nino\Modules\Builder\Custom::write( $site, 'hdr', [
	'json'			=> json_encode( [ 'name' => $formName( 'Hdr' ), 'description' => $formName( 'Hdr' ), 'category' => 'header', 'rank' => 5, 'images' => new \stdClass(), 'unlisted' => true ] ). "\n",
	'tpl'				=> "[header-wrap id=\"hdr\"]\n\t[header-logo]\n[/header-wrap]",
	'texts'			=> [ 'en_US' => "{}\n", 'de_DE' => "{}\n" ],
] );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
$treeWith = static function( string $key, string $form ) use ( &$site, $vTree, $splitAt ): array {

	$tree = $vTree;
	$tree[(int) $splitAt] = \Nino\Modules\Builder\Library::block( $site, $key, $form )['tree'][0] ?? [];

	return $tree;
};
// the page as it is saved, with the section of a form in it: the way a page has what it has
$savedWith = static function( array $tree ) use ( &$site, $staySource ): void {
	\Nino\Filesystem::putFileContent( $site, '/templates/page-variants.tpl', $tree === [] ? $staySource : (string) ( \Nino\Modules\Builder\Tree::canonical( $site, $tree )[0] ?? '' ) );
};
// the words of a block put in, as a save carries them
$wordsOf = static function( string $key, string $form ) use ( &$site ): array {

	$block = \Nino\Modules\Builder\Library::block( $site, $key, $form );
	$texts = [];

	foreach( \Nino\Modules\Builder\Library::places( (array) $block, (string) ( $block['id'] ?? '' ), 'page-variants' ) as $place )
		if( $place['kind'] !== 'image' )
			foreach( [ 'de_DE', 'en_US' ] as $locale )
				$texts[$place['key']][$locale] = (string) ( $block['texts'][$locale][$place['name']] ?? '' );

	return $texts;
};
$claimOf = static fn( string $key, string $form ): array => [ $key => $key. ( $form === '' ? '' : '/'. $form ) ];
$sceneOf = static function( int $round ) use ( &$site, $treeWith, $savedWith, $wordsOf, $claimOf, $choose, $splitAt, $staySource ): array {

	$scene = [];
	// a save keeps the words of the section it puts in under the page: the words are what the page had before, when the scene is over
	$wordsKept = [ 'de_DE' => \Nino\Filesystem::getFileContent( $site, '/text/de_DE.php', [] ), 'en_US' => \Nino\Filesystem::getFileContent( $site, '/text/en_US.php', [] ) ];
	$draft = static fn( string $key, string $form ): array => sourceCall( $site, 'builder/preview', [ 'template' => 'page-variants', 'tree' => $treeWith( $key, $form ), 'texts' => [], 'inserted' => $claimOf( $key, $form ) ] );
	$answer = static fn( array $call ): array => [ $call[0], $call[1]['code'] ?? '' ];
	$save = static function( string $key, string $form ) use ( &$site, $treeWith, $wordsOf, $claimOf ): array {

		[ , $open ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-variants' ] );

		return sourceCall( $site, 'builder/save', [ 'template' => 'page-variants', 'tree' => $treeWith( $key, $form ), 'texts' => $wordsOf( $key, $form ), 'inserted' => $claimOf( $key, $form ), 'base' => $open['stamp'] ?? '' ] );
	};
	$forms = static fn( array $list ): array => array_map( static fn( array $form ): string => $form[0]. ( ( $form[3] ?? false ) === true ? '!' : '' ), $list );

	$savedWith( [] );
	[ , $listed ] = sourceCall( $site, 'builder/blocks' );
	$entries = array_column( $listed['blocks'] ?? [], null, 'key' );
	$scene['listed'] = [ isset( $entries['tucked'] ), $entries['tucked']['unlisted'] ?? null, $forms( $entries['tripled']['variants'] ?? [] ), isset( $entries['tripled']['unlisted'] ), $forms( $entries['shy']['variants'] ?? [] ), isset( $entries['shy']['unlisted'] ) ];
	$scene['header'] = isset( array_column( \Nino\Modules\Builder\Library::all( $site, 'header', \Nino\Modules\Builder::sees( $site ) )['blocks'], null, 'key' )['hdr'] );
	$scene['block'] = [ sourceCall( $site, 'builder/block', [ 'key' => 'tucked' ] )[0], sourceCall( $site, 'builder/block', [ 'key' => 'tripled' ] )[0], sourceCall( $site, 'builder/block', [ 'key' => 'tripled', 'variant' => 'bee' ] )[0],
		sourceCall( $site, 'builder/block', [ 'key' => 'shy', 'variant' => 'secret' ] )[0], sourceCall( $site, 'builder/block', [ 'key' => 'shy', 'variant' => 'open' ] )[0] ];
	$scene['tile'] = [ sourceCall( $site, 'builder/tile', [ 'template' => 'page-variants', 'key' => 'tucked' ] )[0], sourceCall( $site, 'builder/tile', [ 'template' => 'page-variants', 'key' => 'tripled' ] )[0],
		sourceCall( $site, 'builder/tile', [ 'template' => 'page-variants', 'key' => 'tripled', 'variant' => 'bee' ] )[0], sourceCall( $site, 'builder/tile', [ 'template' => 'page-variants', 'key' => 'shy', 'variant' => 'secret' ] )[0] ];
	$scene['claim'] = array_map( $answer, [ $draft( 'tucked', '' ), $draft( 'tripled', '' ), $draft( 'tripled', 'bee' ), $draft( 'shy', 'secret' ), $draft( 'shy', 'open' ) ] );
	$scene['save'] = array_map( $answer, [ $save( 'tucked', '' ), $save( 'shy', 'secret' ), $save( 'shy', 'open' ) ] );
	$savedWith( [] );

	// a section of bee changes to block.tpl, which is hidden: the account that sees what is hidden may, the other is refused with the code of a variant
	$scene['switch'] = $answer( $choose( $treeWith( 'tripled', 'bee' ), $splitAt, '' ) );

	// the page has the unlisted block already: the account that does not see it changes the section to a form that is not hidden - and is refused the hidden one - and puts the block in nowhere else
	$savedWith( $treeWith( 'tucked', '' ) );
	$scene['has'] = [ $answer( $choose( $treeWith( 'tucked', '' ), $splitAt, 'wide' ) ), $answer( $choose( $treeWith( 'tucked', '' ), $splitAt, 'secret' ) ), $answer( $draft( 'tucked', 'wide' ) ), $answer( $save( 'tucked', 'wide' ) ) ];
	// a copy of the section - another id, the form of the section - changes its form before the page is saved: the page has the block, and a copy is allowed to every account
	$copied = $treeWith( 'tucked', '' );
	$copy = $copied[(int) $splitAt];
	$copy['a']['id'] = 'tucked-2';
	array_splice( $copied, (int) $splitAt + 1, 0, [ $copy ] );
	$scene['copy'] = [ $answer( $choose( $copied, (string) ( (int) $splitAt + 1 ), 'wide' ) ), $answer( $choose( $copied, (string) ( (int) $splitAt + 1 ), 'secret' ) ) ];
	$savedWith( [] );
	$scene['hasnot'] = $answer( $draft( 'tucked', 'wide' ) );

	// a root of another block at the id is not taken over by the claim of an unlisted block, though the page carries that block elsewhere: the page has shy at the id and tucked in another root
	$both = $treeWith( 'shy', '' );
	$tuckedRoot = $treeWith( 'tucked', '' )[(int) $splitAt];
	array_splice( $both, (int) $splitAt + 1, 0, [ $tuckedRoot ] );
	$savedWith( $both );
	$moved = $both;
	$moved[(int) $splitAt] = $treeWith( 'tucked', 'wide' )[(int) $splitAt];
	$moved[(int) $splitAt]['a']['id'] = 'shy';
	$scene['other'] = $answer( sourceCall( $site, 'builder/preview', [ 'template' => 'page-variants', 'tree' => $moved, 'texts' => [], 'inserted' => [ 'shy' => 'tucked/wide' ] ] ) );

	// a section that says in the tree it has the hidden form, which the saved page has not: the switch to it is the claim, and it is refused
	$savedWith( $treeWith( 'shy', '' ) );
	$scene['forged'] = $answer( $choose( $treeWith( 'shy', 'secret' ), $splitAt, 'secret' ) );
	[ , $open ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-variants' ] );
	[ , $preview ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-variants', 'tree' => $treeWith( 'shy', '' ), 'texts' => [] ] );
	$held = static fn( array $answer ): array => $forms( array_values( array_filter( $answer['variants'] ?? [], static fn( array $entry ): bool => ( $entry['key'] ?? '' ) === 'shy' ) )[0]['items'] ?? [] );
	[ , $kept ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-variants', 'tree' => $treeWith( 'shy', '' ), 'texts' => [], 'base' => $open['stamp'] ?? '' ] );
	$scene['section'] = [ $held( $open ), $held( $preview ), $held( $kept ) ];
	$savedWith( [] );

	// a new page starts with the standard form; where that needs a feature that is off it is block.tpl, as far as that is offered
	$scene['create'] = [];

	foreach( [ 'tucked', 'tripled', 'fall', 'fallh' ] as $key ) {

		[ $status, $made ] = sourceCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Neu '. $key, 'en_US' => 'New '. $key ], 'addresses' => [ 'de_DE' => '/neu-'. $key. '-'. $round, 'en_US' => '/new-'. $key. '-'. $round ], 'navs' => [], 'block' => $key ] );
		$source = isset( $made['template'] ) === true ? (string) @file_get_contents( ninoSandboxDir( $site ). '/private/templates/'. $made['template']. '.tpl' ) : '';
		$scene['create'][$key] = [ $status, $made['code'] ?? '', str_contains( $source, 'variant="bee"' ), str_contains( $source, 'block="'. $key. '"' ), str_contains( $source, 'variant="fx"' ) ];
	}

	// the header: what a block of the header says of unlisted counts for no account, and a header that is changed to it is no claim of a page
	$frame = "[header-wrap id=\"old-head\"]\n[/header-wrap]\n";
	\Nino\Filesystem::putFileContent( $site, '/templates/frame-header.tpl', $frame );
	$state = \Nino\Modules\Builder\Store::state( $site, 'frame-header' );
	$headBlock = \Nino\Modules\Builder\Library::block( $site, 'hdr', '', 'header' );
	$prepared = $state === null || $headBlock === null ? [ 'failure' => [ 0, '', 'none' ] ] : \Nino\Modules\Builder\Store::prepare( $site, 'frame-header', $state, $headBlock['tree'], [], [], [ 'hdr' => 'hdr' ], \Nino\Modules\Builder::level( $site ), [], \Nino\Modules\Builder::sees( $site ) );
	$scene['frame'] = $prepared['failure'][2] ?? 'ok';

	foreach( $wordsKept as $locale => $words )
		\Nino\Filesystem::putFileContent( $site, '/text/'. $locale. '.php', $words );

	return $scene;
};
ninoUser( $site, 'designer-plain@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
$plainScene = $sceneOf( 0 );
ninoUser( $site, 'designer-sees@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage', '/_admin/builder/hidden' ] );
$seesScene = $sceneOf( 1 );
ninoUser( $site, 'builder-sees@example.com', [ '/_admin/builder/manage', '/_admin/builder/build/edit', '/_admin/routes/manage', '/_admin/builder/hidden' ] );
$buildForms = [];

foreach( [ 'build-plain' => [], 'build-sees' => [ '/_admin/builder/hidden' ] ] as $who => $more ) {

	ninoUser( $site, $who. '@example.com', array_merge( [ '/_admin/builder/manage', '/_admin/builder/build/edit', '/_admin/routes/manage' ], $more ) );
	$savedWith( $treeWith( 'shy', '' ) );
	[ , $buildOpen ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-variants' ] );
	$buildForms[$who] = array_map( static fn( array $form ): string => $form[0]. ( ( $form[3] ?? false ) === true ? '!' : '' ), array_values( array_filter( $buildOpen['variants'] ?? [], static fn( array $entry ): bool => ( $entry['key'] ?? '' ) === 'shy' ) )[0]['items'] ?? [] );
}

ninoUser( $site, 'builder-sees@example.com', [ '/_admin/builder/manage', '/_admin/builder/build/edit', '/_admin/routes/manage', '/_admin/builder/hidden' ] );
$buildSees = [ sourceCall( $site, 'builder/block', [ 'key' => 'tucked' ] )[0], sourceCall( $site, 'builder/pageframes', [ 'template' => 'page-variants' ] )[0] ];
\Nino\Filesystem::putFileContent( $site, '/templates/page-variants.tpl', $staySource );

check( 'an account without the right to see what is hidden is not offered a block that block.json marks unlisted, and the forms of a block are the visible ones, with no mark in the answer: the list has no tucked, bee and cee for the block whose block.tpl is hidden, open for the block with a hidden variant, and no mark on any - and a block of the header is listed whatever it says of unlisted',
	$tuckedWrote['key'] === 'tucked' && $shyWrote['key'] === 'shy' && $hdrWrote['key'] === 'hdr' && $plainScene['listed'] === [ false, null, [ 'bee', 'cee' ], false, [ '', 'open' ], false ] && $plainScene['header'] === true );
check( 'an account without the right is refused what is left out of the choice where a block is put in: block, tile, a draft or a save that claims it and a new page - 403, the code of a block - for the unlisted block, for the hidden form of block.tpl and for a hidden variant, and takes what is offered - bee, the standard form, which a new page has though block.tpl is hidden',
	$plainScene['block'] === [ 403, 403, 200, 403, 200 ] && $plainScene['tile'] === [ 403, 403, 200, 403 ] && $plainScene['claim'] === [ [ 403, 'builder_block' ], [ 403, 'builder_block' ], [ 200, '' ], [ 403, 'builder_block' ], [ 200, '' ] ]
	&& $plainScene['save'] === [ [ 403, 'builder_block' ], [ 403, 'builder_block' ], [ 200, '' ] ] && $plainScene['switch'] === [ 403, 'builder_variant' ]
	&& $plainScene['create']['tucked'] === [ 403, 'builder_block', false, false, false ] && $plainScene['create']['tripled'] === [ 200, '', true, true, false ] );
check( 'an account that holds the right is offered the block that is unlisted, marked, and every form of a block, the hidden one marked: the list has tucked with unlisted, the forms bee, block.tpl and cee - block.tpl alone marked - and the hidden variant of shy - and it puts in what is left out: block, tile, a draft and a save that claim it, a change of a section to the form that is hidden and a new page, whose form is the standard form',
	$seesScene['listed'] === [ true, true, [ 'bee', '!', 'cee' ], false, [ '', 'open', 'secret!' ], false ] && $seesScene['block'] === [ 200, 200, 200, 200, 200 ] && $seesScene['tile'] === [ 200, 200, 200, 200 ]
	&& $seesScene['claim'] === [ [ 200, '' ], [ 200, '' ], [ 200, '' ], [ 200, '' ], [ 200, '' ] ] && $seesScene['save'] === [ [ 200, '' ], [ 200, '' ], [ 200, '' ] ] && $seesScene['switch'] === [ 200, '' ]
	&& $seesScene['create']['tucked'] === [ 200, '', false, true, false ] && $seesScene['create']['tripled'] === [ 200, '', true, true, false ] && $seesScene['header'] === true );
check( 'the forms told at a section to the account that builds - the open answer of the build step has no design in it - are the visible ones, and with the right all of them, the hidden one marked',
	$buildForms === [ 'build-plain' => [ '', 'open' ], 'build-sees' => [ '', 'open', 'secret!' ] ] );
check( 'the right gives no step: an account that builds and holds it is told the block that is left out and is refused the header and the footer - the design - as one that builds without it',
	$buildSees === [ 200, 403 ] );
check( 'a page that has an unlisted block lets every account change the section to a form of the block that is not hidden - the switch, a draft and a save are taken - and not to a hidden one (403, the code of a variant); the block is put in nowhere else (403), and a root that is another block at the id is no claim of the page',
	$plainScene['has'] === [ [ 200, '' ], [ 403, 'builder_variant' ], [ 200, '' ], [ 200, '' ] ] && $plainScene['hasnot'] === [ 403, 'builder_block' ] && $plainScene['other'] === [ 403, 'builder_block' ] && $seesScene['has'] === [ [ 200, '' ], [ 200, '' ], [ 200, '' ], [ 200, '' ] ] );
check( 'a copy of the section of an unlisted block, before the page is saved, changes to a form that is not hidden for every account - not to the hidden one - and the same block on a page that does not carry it is refused',
	$plainScene['copy'] === [ [ 200, '' ], [ 403, 'builder_variant' ] ] && $seesScene['copy'] === [ [ 200, '' ], [ 200, '' ] ] && $plainScene['hasnot'] === [ 403, 'builder_block' ] );
check( 'a section that says in its tree it has a hidden form that the saved page has not does not change to it: the switch is refused for the account that does not see what is hidden, and taken for the one that does',
	$plainScene['forged'] === [ 403, 'builder_block' ] && $seesScene['forged'] === [ 200, '' ] );
check( 'the forms told at a section - in the answer that opens the page, in the one of a draft and in the one of a save - are the visible ones for the account that does not see what is hidden, and all of them, the hidden one marked, for the one that does',
	$plainScene['section'] === [ [ '', 'open' ], [ '', 'open' ], [ '', 'open' ] ] && $seesScene['section'] === [ [ '', 'open', 'secret!' ], [ '', 'open', 'secret!' ], [ '', 'open', 'secret!' ] ] );
check( 'a new page whose standard form needs a feature that is off has block.tpl, where block.tpl is offered - 200 for a block that shows it - and where block.tpl is hidden it is refused for the account that does not see what is hidden (403, the code of a block) and made for the one that does',
	$plainScene['create']['fall'] === [ 200, '', false, true, false ] && $plainScene['create']['fallh'] === [ 403, 'builder_block', false, false, false ] && $seesScene['create']['fall'] === [ 200, '', false, true, false ] && $seesScene['create']['fallh'] === [ 200, '', false, true, false ] );
check( 'what a block of the header says of unlisted counts for no account: the header is changed to it with the claim of its block and no page is told it is not offered',
	$plainScene['frame'] !== 'builder_block' && $seesScene['frame'] !== 'builder_block' );

foreach( [ 'tucked', 'shy', 'fall', 'fallh', 'hdr' ] as $dropped )
	\Nino\Modules\Builder\Custom::drop( $site, $dropped );
\Nino\Modules\Builder\Custom::drop( $site, 'tripled' );
\Nino\Modules\Builder\Custom::drop( $site, 'solo' );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );

// a block that is put in is a template with the marks of its block: block.tpl without a variant, a variant with its name, and what is none of them is no block
$firsts = [];

foreach( [ 'hero-full', 'split-image-text', 'list-over-elements' ] as $key ) {

	$catalogue = \Nino\Blocks::get( $site, $key );
	$form = \Nino\Modules\Builder\Library::block( $site, $key, '' );
	$names = array_keys( $catalogue['variants'] );
	$one = \Nino\Modules\Builder\Library::block( $site, $key, $names[0] );
	$firsts[$key] = $form !== null && $one !== null && $form['tree'][0]['a']['block'] === $key && isset( $form['tree'][0]['a']['variant'] ) === false && $one['tree'][0]['a']['block'] === $key && $one['tree'][0]['a']['variant'] === $names[0]
		&& json_encode( \Nino\Modules\Builder\Tree::unmarked( $form['tree'][0] ) ) !== json_encode( \Nino\Modules\Builder\Tree::unmarked( $one['tree'][0] ) ) && \Nino\Modules\Builder\Library::block( $site, $key, 'nothing' ) === null && \Nino\Modules\Builder\Library::block( $site, $key, '', 'header' ) === null;
}

check( 'a block that is put in has the marks of its block at its root - the key, and the name of the variant where the template is one of variants/ - and the template of a variant is another tree than block.tpl; a variant a block has not and a side it is not of give none', array_values( $firsts ) === [ true, true, true ] );

// the server holds the roots that were put in to the marks they say: a root with other marks than the key and the variant that were claimed is refused
[ $good ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-variants', 'tree' => $treeRight, 'texts' => [], 'inserted' => [ 'split' => 'split-image-text/image-right' ] ] );
[ $askedOther ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-variants', 'tree' => $treeRight, 'texts' => [], 'inserted' => [ 'split' => 'split-image-text' ] ] );
[ $askedGone ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-variants', 'tree' => $treeRight, 'texts' => [], 'inserted' => [ 'split' => 'split-image-text/upside-down' ] ] );
[ $askedBlock ] = sourceCall( $site, 'builder/preview', [ 'template' => 'page-variants', 'tree' => $treeRight, 'texts' => [], 'inserted' => [ 'split' => 'hero-full/image-right' ] ] );

check( 'a block that was put in is held to what was claimed: the key and the variant must be the marks of the root - the right claim is taken, a claim of the form of block.tpl, of a variant that is none and of another block is 403',
	$good === 200 && $askedOther === 403 && $askedGone === 403 && $askedBlock === 403 );

// --- a block of the project whose variants read other texts and other pictures: what stays, what comes and what goes with a variant that is put in place of another
$varied = [
	'json'		=> json_encode( [ 'name' => [ 'en_US' => 'Varied', 'de_DE' => 'Vielfalt' ], 'description' => [ 'en_US' => 'Two forms', 'de_DE' => 'Zwei Formen' ], 'category' => 'content', 'rank' => 90,
		'images' => [ 'one' => [ 'placeholder' => '/nino/placeholder/landscape', 'width' => 800, 'height' => 600, 'label' => [ 'en_US' => 'First picture', 'de_DE' => 'Erstes Bild' ] ], 'two' => [ 'placeholder' => '/nino/placeholder/landscape', 'width' => 400, 'height' => 300, 'label' => [ 'en_US' => 'Second picture', 'de_DE' => 'Zweites Bild' ] ] ],
		'label' => [ 'en_US' => 'With a text', 'de_DE' => 'Mit Text' ], 'variants' => [ 'bare' => [ 'label' => [ 'en_US' => 'With a line', 'de_DE' => 'Mit Zeile' ] ] ] ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ). "\n",
	'tpl'			=> "[section-wrap id=\"varied\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title ~title]\n\t\t\t[text ~text]\n\t\t\t[image ~one ratio=\"4-3\" alt=\"~alt\"]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]",
	'variants'	=> [ 'bare' => "[section-wrap id=\"varied\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title ~title]\n\t\t\t[section-subtitle ~line]\n\t\t\t[image ~two ratio=\"4-3\" alt=\"~alt\"]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]" ],
	'texts'		=> [
		'en_US' => json_encode( [ 'title' => 'A title', 'text' => 'The text', 'line' => 'The line', 'alt' => 'A picture' ], JSON_PRETTY_PRINT ). "\n",
		'de_DE' => json_encode( [ 'title' => 'Ein Titel', 'text' => 'Der Text', 'line' => 'Die Zeile', 'alt' => 'Ein Bild' ], JSON_PRETTY_PRINT ). "\n",
	],
];
$routedToo = sourceCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Varied', 'en_US' => 'Varied' ], 'addresses' => [ 'de_DE' => '/varied', 'en_US' => '/varied-en' ], 'navs' => [], 'block' => '' ] );
$wrote = \Nino\Modules\Builder\Custom::write( $site, 'varied', $varied );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
$projectBlock = \Nino\Blocks::get( $site, 'varied' );
$vFolder = $sandbox. '/private/blocks/varied';

check( 'a block of the project with a variant is written with the template of the variant - variants/<name>.tpl - and read by the kernel with both forms; and a block that is written over keeps the folder variants/ of the old block, or has the templates it is given',
	isset( $wrote['key'] ) === true && is_file( $vFolder. '/variants/bare.tpl' ) === true && is_array( $projectBlock ) === true && array_keys( $projectBlock['variants'] ) === [ 'bare' ] && \Nino\Modules\Builder\Custom::variants( $vFolder ) === [ 'bare' => $varied['variants']['bare'] ]
	&& ( static function() use ( &$site, $varied, $vFolder ): bool {

		$kept = \Nino\Modules\Builder\Custom::replace( $site, 'varied', array_diff_key( $varied, [ 'variants' => 1 ] ) );
		\Nino\Blocks::forget( $site );
		$new = $varied['variants']['bare']. "\n";
		$given = \Nino\Modules\Builder\Custom::replace( $site, 'varied', [ 'variants' => [ 'bare' => $new ] ] + $varied );

		$left = array_values( array_filter( (array) scandir( dirname( $vFolder ) ), static fn( $entry ): bool => str_starts_with( (string) $entry, '.old-' ) === true ) );

		return isset( $kept['key'] ) === true && isset( $given['key'] ) === true && \Nino\Modules\Builder\Custom::variants( $vFolder ) === [ 'bare' => $new ] && $left === [];
	} )() );

// a block that names the features it needs keeps them where it is written over with a block.json that names none, and takes the ones the new block.json names
$needs = $varied;
$needs['json'] = json_encode( json_decode( $varied['json'], true ) + [ 'requires' => [ 'slider' ] ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ). "\n";
$needFolder = $sandbox. '/private/blocks/needy';
$needWrote = \Nino\Modules\Builder\Custom::write( $site, 'needy', $needs );
$needRequires = static function() use ( $needFolder ): mixed { return ( json_decode( (string) @file_get_contents( $needFolder. '/block.json' ), true ) ?? [] )['requires'] ?? null; };
\Nino\Blocks::forget( $site );
$needAt = $needRequires();
$needOver = \Nino\Modules\Builder\Custom::replace( $site, 'needy', array_diff_key( $varied, [ 'variants' => 1 ] ) );
$needKept = $needRequires();
\Nino\Blocks::forget( $site );
$needOwn = \Nino\Modules\Builder\Custom::replace( $site, 'needy', [ 'json' => json_encode( json_decode( $varied['json'], true ) + [ 'requires' => [ 'basis' ] ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ). "\n" ] + array_diff_key( $varied, [ 'variants' => 1 ] ) );
$needTaken = $needRequires();

check( 'a block of the project that is written over with a block.json without requires keeps the features it needs, and the requires of the new block.json are the ones that stand',
	isset( $needWrote['key'] ) === true && $needAt === [ 'slider' ] && isset( $needOver['key'] ) === true && $needKept === [ 'slider' ] && isset( $needOwn['key'] ) === true && $needTaken === [ 'basis' ] );

// the page that has the block in its first form: the words and the pictures it reads, in both languages, and a slot for its picture
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
\Nino\Filesystem::putFileContent( $site, '/templates/page-varied.tpl', "<!-- nino:template-name Varied -->\n[template /templates/html-header]\n". rtrim( \Nino\Markup::write( \Nino\Modules\Builder\Library::block( $site, 'varied', '' )['tree'], \Nino\Components::containers( $site ) ) ). "\n[template /templates/html-footer]\n" );
\Nino\Text::put( $site, [
	'/template/page-varied/varied/title' => [ 'de_DE' => 'Mein Titel', 'en_US' => 'My title' ],
	'/template/page-varied/varied/text' => [ 'de_DE' => 'Mein Text', 'en_US' => 'My text' ],
	'/template/page-varied/varied/alt' => [ 'de_DE' => 'Mein Bild', 'en_US' => 'My picture' ],
] );
\Nino\Images::putSlot( $site, '/template/page-varied/varied/one', [ 'label' => 'First picture', 'width' => 800, 'height' => 600 ] );
[ , $variedOpen ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-varied' ] );
$variedAt = $atOf( $variedOpen['tree'] ?? [], 'varied' );
$wordsNow = $variedOpen['texts'] ?? [];
[ $toStatus, $to ] = sourceCall( $site, 'builder/variant', [ 'template' => 'page-varied', 'tree' => $variedOpen['tree'], 'at' => $variedAt, 'name' => 'bare', 'texts' => $wordsNow, 'slots' => [], 'pictures' => [] ] );
$lostKeys = array_column( $to['lost'] ?? [], 'kind', 'key' );
$sorted = static function( array $map ): array {
	ksort( $map );
	return $map;
};

check( 'a variant that reads other words and other pictures is asked for: the answer says which texts and pictures the new template reads and the page has not - the words of the block in every language, the place of the picture - and which the page has and it does not read: they are lost, named by kind, key and what they say',
	$toStatus === 200 && ( $to['claim'] ?? '' ) === 'varied/bare' && $lostKeys === [ '/template/page-varied/varied/text' => 'text', '/template/page-varied/varied/one' => 'image' ] && array_keys( $to['texts'] ?? [] ) === [ '/template/page-varied/varied/line' ]
	&& $sorted( $to['texts']['/template/page-varied/varied/line'] ?? [] ) === [ 'de_DE' => 'Die Zeile', 'en_US' => 'The line' ] && array_keys( $to['pictures'] ?? [] ) === [ '/template/page-varied/varied/two' ] && ( $to['lost'][0]['label'] ?? '' ) !== '' );
$handTree = $variedOpen['tree'];
$handTree[(int) $variedAt]['a']['ground'] = 'alt';
[ $handStatus, $hand ] = sourceCall( $site, 'builder/variant', [ 'template' => 'page-varied', 'tree' => $handTree, 'at' => $variedAt, 'name' => 'bare', 'texts' => $wordsNow, 'slots' => [], 'pictures' => [] ] );
$indent = static function( array $nodes ) use ( &$indent ): array {
	foreach( $nodes as $at => $node ) {
		if( isset( $node['t'] ) === true && trim( (string) $node['t'] ) === '' )
			$nodes[$at]['t'] = str_replace( "\t", '  ', (string) $node['t'] );
		if( is_array( $node['c'] ?? null ) === true )
			$nodes[$at]['c'] = $indent( $node['c'] );
	}
	return $nodes;
};
$indentTree = $variedOpen['tree'];
$indentTree[(int) $variedAt] = $indent( [ $indentTree[(int) $variedAt] ] )[0];
[ $indentStatus, $indented ] = sourceCall( $site, 'builder/variant', [ 'template' => 'page-varied', 'tree' => $indentTree, 'at' => $variedAt, 'name' => 'bare', 'texts' => $wordsNow, 'slots' => [], 'pictures' => [] ] );
check( 'a block that was changed below its root - by hand or by the one who designs - is not its template: the answer of the switch says so first, as what is lost with it, and a block as its template is has no such entry - nor one that is only indented otherwise',
	$handStatus === 200 && ( $hand['lost'][0]['kind'] ?? '' ) === 'layout' && in_array( 'layout', array_column( $to['lost'] ?? [], 'kind' ), true ) === false
	&& $indentStatus === 200 && $indentTree !== $variedOpen['tree'] && in_array( 'layout', array_column( $indented['lost'] ?? [], 'kind' ), true ) === false );

// ... and put in place, saved: the id of the root stays, the words both read stay in every language, the new word and the new place come, and what is not read is gone
$treeBare = $variedOpen['tree'];
$treeBare[(int) $variedAt] = $to['node'];
$bareTexts = $wordsNow + array_map( static fn( array $words ): array => $words, $to['texts'] ?? [] );
[ $bareStatus, $bareSaved ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-varied', 'tree' => $treeBare, 'texts' => $bareTexts, 'inserted' => [ 'varied' => 'varied/bare' ], 'pictures' => [], 'base' => $variedOpen['stamp'] ] );
$bareWords = \Nino\Text::values( $site, '/template/page-varied' );
$bareConfig = \Nino\Modules\Builder\Store::state( $site, 'page-varied' )['slots'] ?? [];
$bareSource = (string) file_get_contents( $sandbox. '/private/templates/page-varied.tpl' );
$slotsBare = array_keys( $bareConfig );
sort( $slotsBare );

check( 'a variant that is put in place of another and saved: the root keeps its id, the marks of the variant are in the source, the words both read stay in every language, the word and the picture place the new variant reads are made - the place with the placeholder as its file - and the text and the place of the picture it does not read are gone',
	$bareStatus === 200 && str_contains( $bareSource, '[section-wrap id="varied" block="varied" variant="bare"]' ) === true && $sorted( $bareWords['/template/page-varied/varied/title'] ?? [] ) === [ 'de_DE' => 'Mein Titel', 'en_US' => 'My title' ] && $sorted( $bareWords['/template/page-varied/varied/alt'] ?? [] ) === [ 'de_DE' => 'Mein Bild', 'en_US' => 'My picture' ]
	&& $sorted( $bareWords['/template/page-varied/varied/line'] ?? [] ) === [ 'de_DE' => 'Die Zeile', 'en_US' => 'The line' ] && isset( $bareWords['/template/page-varied/varied/text'] ) === false
	&& $slotsBare === [ '/template/page-varied/varied/two' ] && is_file( $sandbox. '/public/images/'. (string) ( $bareConfig['/template/page-varied/varied/two']['filename'] ?? '-' ) ) === true );

// ... and back, in one more step: the form of block.tpl brings the text back, as the block has it, and keeps the title that the page has been given, and the first picture place comes back
[ , $bareOpen ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-varied' ] );
$myTitle = [ 'de_DE' => 'Neuer Titel', 'en_US' => 'New title' ];
$backTexts = array_replace( $bareOpen['texts'], [ '/template/page-varied/varied/title' => $myTitle ] );
[ , $from ] = sourceCall( $site, 'builder/variant', [ 'template' => 'page-varied', 'tree' => $bareOpen['tree'], 'at' => $atOf( $bareOpen['tree'], 'varied' ), 'name' => '', 'texts' => $backTexts, 'slots' => [], 'pictures' => [] ] );
$treeBack = $bareOpen['tree'];
$treeBack[(int) $atOf( $bareOpen['tree'], 'varied' )] = $from['node'];
[ $backSaved ] = sourceCall( $site, 'builder/save', [ 'template' => 'page-varied', 'tree' => $treeBack, 'texts' => $backTexts + $from['texts'], 'inserted' => [ 'varied' => 'varied' ], 'pictures' => [], 'base' => $bareOpen['stamp'] ] );
$backWords = \Nino\Text::values( $site, '/template/page-varied' );
$backConfig = \Nino\Modules\Builder\Store::state( $site, 'page-varied' )['slots'] ?? [];
$slotsBack = array_keys( $backConfig );
sort( $slotsBack );
$backSource = (string) file_get_contents( $sandbox. '/private/templates/page-varied.tpl' );

check( 'and back to the form of block.tpl in one more step: the text it reads comes as the block has it, the title the page was given stays in both languages, the first place of a picture is made once more and the second is gone, and the root has the marks of block.tpl only',
	$backSaved === 200 && str_contains( $backSource, '[section-wrap id="varied" block="varied"]' ) === true && $sorted( $backWords['/template/page-varied/varied/text'] ?? [] ) === [ 'de_DE' => '<p>Der Text</p>', 'en_US' => '<p>The text</p>' ] && $sorted( $backWords['/template/page-varied/varied/title'] ?? [] ) === $sorted( $myTitle )
	&& isset( $backWords['/template/page-varied/varied/line'] ) === false && $slotsBack === [ '/template/page-varied/varied/one' ] );

// --- where the blocks are used: the page templates and the templates of a header or a footer that carry the marks, and the last state of each
\Nino\Filesystem::putFileContent( $site, '/templates/frame-header-marked.tpl', "[header-wrap id=\"marked\" block=\"header-line\"]\n\t[header-actions]\n\t[/header-actions]\n[/header-wrap]\n" );
$uses = \Nino\Modules\Builder\Library::uses( $site );
[ $usesStatus, $usesBody ] = sourceCall( $site, 'builder/blockuses' );
$live = [ 'live' => true, 'last' => false ];
$in = static fn( string $block, string $variant, string $name ): array => $uses[$block][$variant]['templates'][$name] ?? [];
$on = static fn( string $block, string $variant, string $name ): bool => ( $uses[$block][$variant]['templates'][$name]['live'] ?? false ) === true;

check( 'the finder counts for each block and variant the page templates and the templates of a header or a footer of the project whose roots carry its marks - the form of block.tpl under the name \'\' - and the templates whose last state only has them, and the action answers the same to the one who designs',
	$on( 'split-image-text', '', 'page-variants' ) && $on( 'hero-full', '', 'page-variants' ) && $on( 'list-over-elements', '', 'page-variants' ) && $in( 'header-line', '', 'frame-header-marked' ) === $live
	&& ( $uses['header-line'][''] ?? [] )['frames'] === 1 && ( $uses['header-line'][''] ?? [] )['pages'] === 0 && ( $uses['split-image-text'][''] ?? [] )['pages'] >= 1 && ( $uses['split-image-text'][''] ?? [] )['frames'] === 0
	&& $in( 'varied', '', 'page-varied' ) === $live && ( $uses['varied'][''] ?? [] )['pages'] === 1 && $in( 'varied', 'bare', 'page-varied' ) === [ 'live' => false, 'last' => true ] && ( $uses['varied']['bare'] ?? [] )['pages'] === 0 && ( $uses['varied']['bare'] ?? [] )['last'] === 1
	&& $on( 'vanished', 'wide', 'page-variants' ) && $on( 'hero-full', 'nonsense', 'page-variants' ) && isset( $uses['Bad Key'] ) === false && array_filter( $uses, static fn( array $variants ): bool => isset( $variants['x y'] ) === true ) === [] && $usesStatus === 200 && ( $usesBody['uses'] ?? null ) === $uses );

// the looks the pages and the frames name: a call of a component with a look, at any depth, counted once for a template; a look that is no word of a look is counted nowhere
\Nino\Filesystem::putFileContent( $site, '/templates/page-looked.tpl', "[template /templates/html-header]\n[section-wrap id=\"looked\" look=\"band\"]\n\t[section-row look=\"band\"]\n\t[/section-row]\n[/section-wrap]\n[section-wrap id=\"looked-two\" look=\"band\"]\n[/section-wrap]\n[section-wrap id=\"looked-bad\" look=\"Bad Look\"]\n[/section-wrap]\n[template /templates/html-footer]\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/frame-header-looked.tpl', "[header-wrap id=\"looked-head\" look=\"bar\"]\n[/header-wrap]\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/part-teaser.tpl', "[section-col id=\"teaser\" look=\"tease\"]\n[button id=\"teaser-go\"]\n[/button]\n[/section-col]\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/page-narrow.tpl', "[frame /templates/frame-header]\n[page look=\"narrow\"]\n[section-wrap id=\"narrow-one\"]\n[/section-wrap]\n[frame /templates/frame-footer]\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/page-narrow-too.tpl', "[frame /templates/frame-header]\n[page look=\"narrow\"]\n[page look=\"Bad Look\"]\n[frame /templates/frame-footer]\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/page-wide.tpl', "[frame /templates/frame-header]\n[page look=\"wide\"]\n[frame /templates/frame-footer]\n" );
$looks = \Nino\Modules\Builder\Library::looks( $site );
check( 'the finder counts for each component and look the page templates and the templates of a header or a footer that write it: once for a template, however often it is written, at any depth, and not a look that is no word - with the names of the templates, as they stand and in the last state',
	( $looks['looks']['section-wrap']['band'] ?? [] ) === [ 'pages' => 1, 'frames' => 0, 'last' => 0, 'other' => 0, 'templates' => [ 'page-looked' => [ 'live' => true, 'last' => false ] ] ]
	&& ( $looks['looks']['section-row']['band'] ?? [] ) === [ 'pages' => 1, 'frames' => 0, 'last' => 0, 'other' => 0, 'templates' => [ 'page-looked' => [ 'live' => true, 'last' => false ] ] ]
	&& ( $looks['looks']['header-wrap']['bar'] ?? [] ) === [ 'pages' => 0, 'frames' => 1, 'last' => 0, 'other' => 0, 'templates' => [ 'frame-header-looked' => [ 'live' => true, 'last' => false ] ] ]
	&& isset( $looks['looks']['section-wrap']['Bad Look'] ) === false && array_keys( $looks ) === [ 'looks', 'bare', 'mods' ] && ( $looks['looks']['section-wrap'] ?? [] ) === array_intersect_key( $looks['looks']['section-wrap'] ?? [], [ 'band' => 1, 'regular' => 1 ] ) );

check( 'the finder counts the looks of the page as it counts those of a component: the templates that call [page look="..."], once for a template, under the component page - and a call of the page that names no look, or one that is no word, is counted nowhere',
	( $looks['looks']['page']['narrow'] ?? [] ) === [ 'pages' => 2, 'frames' => 0, 'last' => 0, 'other' => 0, 'templates' => [ 'page-narrow' => [ 'live' => true, 'last' => false ], 'page-narrow-too' => [ 'live' => true, 'last' => false ] ] ]
	&& ( $looks['looks']['page']['wide'] ?? [] )['pages'] === 1 && array_keys( $looks['looks']['page'] ?? [] ) === [ 'narrow', 'wide' ] && isset( $looks['bare']['page'] ) === false );

check( 'the finder counts for each component the calls that name no look - the templates that write it bare, the counts of the pages and the frames, the templates that only the last state of the builder has, and the calls themselves - and counts no template that names a look',
	( $looks['bare']['header-wrap']['templates']['frame-header-marked'] ?? [] ) === [ 'live' => true, 'last' => false ] && isset( $looks['bare']['header-wrap']['templates']['frame-header-looked'] ) === false && ( $looks['bare']['header-wrap']['frames'] ?? -1 ) >= 1
	&& ( $looks['bare']['section-subtitle']['templates']['page-varied'] ?? [] ) === [ 'live' => false, 'last' => true ] && ( $looks['bare']['section-subtitle']['last'] ?? -1 ) === 1
	&& ( $looks['bare']['button']['calls'] ?? 0 ) >= ( $looks['bare']['button']['pages'] ?? 99 ) && isset( $looks['bare']['section-wrap']['templates']['page-looked'] ) === false && array_filter( $looks['bare'], static fn( array $entry ): bool => array_keys( $entry ) !== [ 'pages', 'frames', 'last', 'other', 'templates', 'calls' ] ) === [] );

// the answer to the hook of what the pages use, which a feature asks that must say what a change would leave without: the finder's own maps under 'blocks', 'looks' and 'bare', and what an asker before it said is kept
$asking = [];
$usesAnswer = \Nino\Callbacks::doCallbacks( $site, '/theme/uses', $asking );
check( 'the Builder answers the hook \'/theme/uses\' with what the finders count, under \'blocks\', \'looks\', \'bare\', \'mods\' and \'words\' and nothing else', is_array( $usesAnswer ) === true && ( $usesAnswer['blocks'] ?? null ) === $uses && ( $usesAnswer['looks'] ?? null ) === $looks['looks'] && ( $usesAnswer['bare'] ?? null ) === $looks['bare'] && array_keys( $usesAnswer ) === [ 'blocks', 'looks', 'bare', 'mods', 'words' ] );
$earlier = [ 'blocks' => [ 'ghost' => [ '' => [ 'pages' => 4, 'frames' => 0 ] ], 'hero-full' => [ '' => [ 'pages' => 99, 'frames' => 99 ] ] ], 'looks' => [ 'section-wrap' => [ 'fancy' => [ 'pages' => 1, 'frames' => 0 ], 'band' => [ 'pages' => 77, 'frames' => 0 ] ] ], 'bare' => [ 'ghost-box' => [ 'pages' => 5 ] ], 'other' => [ 'x' => 1 ] ];
$merged = \Nino\Modules\Builder::uses( $site, $earlier );
check( '...and keeps what an asker before it answered: its blocks, looks and bare calls stay beside the finder\'s, its entry stands where both name the same one, and what it answered under another key stays', ( $merged['blocks']['ghost'][''] ?? [] ) === [ 'pages' => 4, 'frames' => 0 ] && ( $merged['blocks']['hero-full'][''] ?? [] )['pages'] === 99
	&& isset( $merged['blocks']['split-image-text'][''] ) === true && ( $merged['looks']['section-wrap']['fancy'] ?? [] ) === [ 'pages' => 1, 'frames' => 0 ] && ( $merged['looks']['section-wrap']['band'] ?? [] )['pages'] === 77 && ( $merged['looks']['header-wrap']['bar'] ?? [] ) === [ 'pages' => 0, 'frames' => 1, 'last' => 0, 'other' => 0, 'templates' => [ 'frame-header-looked' => [ 'live' => true, 'last' => false ] ] ]
	&& ( $merged['bare']['ghost-box'] ?? [] ) === [ 'pages' => 5 ] && ( $merged['bare']['button']['calls'] ?? 0 ) > 0 && ( $merged['other'] ?? [] ) === [ 'x' => 1 ] );

check( 'the finder reads every template of the folder: one that is no page and no frame - what a feature laid, a part a page includes - counts under \'other\' with its name and has no last state, the finder of the blocks does not read it; the calls it makes without a look are counted under \'bare\' the same way',
	( $looks['looks']['section-col']['tease'] ?? [] ) === [ 'pages' => 0, 'frames' => 0, 'last' => 0, 'other' => 1, 'templates' => [ 'part-teaser' => [ 'live' => true, 'last' => false ] ] ]
	&& ( $looks['bare']['button']['templates']['part-teaser'] ?? [] ) === [ 'live' => true, 'last' => false ] && ( $looks['bare']['button']['other'] ?? 0 ) === 1 && ( $looks['bare']['button']['calls'] ?? 0 ) >= 1
	&& str_contains( (string) json_encode( \Nino\Modules\Builder\Library::uses( $site ) ), 'part-teaser' ) === false );
@unlink( $sandbox. '/private/templates/page-looked.tpl' );
@unlink( $sandbox. '/private/templates/frame-header-looked.tpl' );
@unlink( $sandbox. '/private/templates/part-teaser.tpl' );
@unlink( $sandbox. '/private/templates/frame-header-marked.tpl' );
$droppedVaried = \Nino\Modules\Builder\Custom::drop( $site, 'varied' );
check( 'a block of the project that has variants is taken away whole: the answer is no failure and its folder, variants/ with it, is gone', $droppedVaried === null && file_exists( $vFolder ) === false );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );


// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nI. The seam for a second panel\n";

// the two steps of saving a block as a block of the library are public and each is its own: the parts from the tree of a block - nothing written -, and the parts held to the one rule of the
// kernel and written - nothing written for what it refuses
ninoUser( $site, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*', '/_admin/routes/manage' ] );
\Nino\Filesystem::putFileContent( $site, '/templates/page-seam.tpl', "<!-- nino:template-name Seam -->\n[template /templates/html-header]\n[section-wrap id=\"seam\"]\n\t[section-row]\n\t\t[section-col]\n\t\t\t[section-title ~title tag=\"h2\"]\n\t\t\t[text ~text]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n[template /templates/html-footer]\n" );
\Nino\Text::put( $site, [ '/template/page-seam/seam/title' => [ 'de_DE' => 'Eine Naht', 'en_US' => 'A seam' ], '/template/page-seam/seam/text' => [ 'de_DE' => 'Zwei Seiten', 'en_US' => 'Two sides' ] ] );
[ , $seamOpen ] = sourceCall( $site, 'builder/open', [ 'template' => 'page-seam' ] );
$seamState = \Nino\Modules\Builder\Store::state( $site, 'page-seam' );
$seamAt = (string) array_search( 'seam', array_map( static fn( array $node ): string => (string) ( $node['a']['id'] ?? '' ), $seamOpen['tree'] ), true );
$seamInput = [ 'at' => $seamAt, 'key' => 'seam-karten', 'name' => 'Naht', 'description' => 'Eine Naht', 'category' => 'content', 'texts' => [], 'pictures' => [] ];
$beforeSeam = sourceSnapshot( $site );
$seamParts = \Nino\Modules\Builder\Custom::parts( $site, 'page-seam', $seamState, $seamOpen['tree'], $seamInput );
$meta = json_decode( (string) ( $seamParts['parts']['json'] ?? '' ), true );
unset( $site['./nino/blocks/state'] );

check( 'the parts of a block come from the tree of a block and nothing is written: the details of block.json in each language, the template with the id of the root, the words of each language - and a key, a name or a category that is none, or a place that is no block, is refused with its own code',
	( $seamParts['key'] ?? '' ) === 'seam-karten' && ( $meta['name']['de_DE'] ?? '' ) === 'Naht' && ( $meta['category'] ?? '' ) === 'content' && str_starts_with( (string) $seamParts['parts']['tpl'], '[section-wrap id="seam"' ) && isset( $seamParts['parts']['texts']['de_DE'], $seamParts['parts']['texts']['en_US'] ) === true
	&& sourceSnapshot( $site ) === $beforeSeam && isset( \Nino\Blocks::all( $site )['seam-karten'] ) === false
	&& ( \Nino\Modules\Builder\Custom::parts( $site, 'page-seam', $seamState, $seamOpen['tree'], [ 'key' => 'Bad Key' ] + $seamInput )['failure'][2] ?? '' ) === 'builder_own_key'
	&& ( \Nino\Modules\Builder\Custom::parts( $site, 'page-seam', $seamState, $seamOpen['tree'], [ 'category' => 'frame' ] + $seamInput )['failure'][2] ?? '' ) === 'builder_own_category'
	&& ( \Nino\Modules\Builder\Custom::parts( $site, 'page-seam', $seamState, $seamOpen['tree'], [ 'at' => '999' ] + $seamInput )['failure'][2] ?? '' ) === 'builder_own_block' );

// a block of a page that was put in carries the marks of the block it was: the block made of it is a block of its own, and its template carries none
$markedTree = $seamOpen['tree'];
$markedTree[(int) $seamAt] = \Nino\Modules\Builder\Tree::marked( $markedTree[(int) $seamAt], \Nino\Components::components( $site ), 'hero-full', 'plain' );
$fromMarked = \Nino\Modules\Builder\Custom::parts( $site, 'page-seam', $seamState, $markedTree, $seamInput );
$validated = isset( $fromMarked['parts'] ) === true ? \Nino\Blocks::validate( $site, 'seam-karten', $fromMarked['parts'] ) : 'no parts';

check( 'the block made of a block of a page that carries marks has none in its template - the marks are the page\'s, a block that carries them is refused by the kernel - and is the block the page has, with the id of its root',
	isset( $fromMarked['parts'] ) === true && str_contains( (string) $fromMarked['parts']['tpl'], 'block=' ) === false && str_contains( (string) $fromMarked['parts']['tpl'], 'variant=' ) === false && str_starts_with( (string) $fromMarked['parts']['tpl'], '[section-wrap id="seam"' ) && is_array( $validated ) === true );

$bad = $seamParts['parts'];
$bad['tpl'] = "[nothing-like-this-call]\n";
$beforeWrite = sourceSnapshot( $site );
$refusedWrite = \Nino\Modules\Builder\Custom::write( $site, 'seam-bad', $bad );
$seamWritten = \Nino\Modules\Builder\Custom::write( $site, 'seam-karten', $seamParts['parts'] );
unset( $site['./nino/blocks/state'] );
$again = \Nino\Modules\Builder\Custom::write( $site, 'seam-karten', $seamParts['parts'] );

check( 'the parts are held to the rule of the kernel and written as a block of the project in the second step: what Blocks::validate() refuses is not written and nothing is left of it, a good block is listed by the kernel as the project\'s own, a key that is taken is refused with 409 and a key that is none with 400',
	( $refusedWrite['failure'][2] ?? '' ) === 'builder_own_invalid' && is_dir( $sandbox. '/private/blocks/seam-bad' ) === false && $seamWritten === [ 'key' => 'seam-karten' ] && ( \Nino\Blocks::all( $site )['seam-karten']['origin'] ?? '' ) === 'project'
	&& ( $again['failure'][0] ?? 0 ) === 409 && ( \Nino\Modules\Builder\Custom::write( $site, 'Bad Key', $seamParts['parts'] )['failure'][0] ?? 0 ) === 400 && array_keys( array_diff_key( sourceSnapshot( $site ), $beforeWrite ) ) !== [] );

// the public drawer: the right is the caller's and has no default - a call that says no draws nothing - and a draft of one block is a source with one call
$source = "[section-wrap id=\"seam\"]\n\t[section-title text=\"Naht\"]\n[/section-wrap]\n";
$draft = [ 'template' => 'block-draft', 'source' => $source, 'fills' => [], 'locale' => 'en_US', 'slots' => [] ];
$drawn = [];

foreach( [ 'no right' => [ $draft, false ], 'two blocks' => [ [ 'source' => $source. $source ] + $draft, true ], 'free markup' => [ [ 'source' => $source. "<b>x</b>\n" ] + $draft, true ], 'no call' => [ [ 'source' => "\n" ] + $draft, true ], 'one block' => [ $draft, true ] ] as $label => [ $given, $allowed ] ) {

	$appData = $site;
	unset( $appData['./nino/preview/trace'] );
	$request = [];
	$answer = \Nino\Modules\Builder::drawBlock( $appData, $request, $given, $allowed );
	$drawn[$label] = [ $answer, isset( $request['/nino/http/response']['locale'] ), ( $appData['./nino/preview/trace'] ?? false ) === true ];
}

// the general drawer, which the draft of a page is drawn by, has the same right as a parameter
$appData = $site;
unset( $appData['./nino/preview/trace'] );
$request = [];
$drawn['general, no right'] = [ \Nino\Modules\Builder::draw( $appData, $request, $draft, false, true ), isset( $request['/nino/http/response']['locale'] ), ( $appData['./nino/preview/trace'] ?? false ) === true ];

check( 'the drawer of the draft of one block draws it with the trace only where the caller says the account may have it - and a source of two blocks, of free markup or of no call is not drawn: nothing of the language or the trace is set for any of them',
	$drawn['one block'] === [ true, true, true ] && array_filter( $drawn, static fn( array $result, string $label ): bool => $label !== 'one block' && $result !== [ false, false, false ], ARRAY_FILTER_USE_BOTH ) === [] );

// A choice whose options a method answered says so to the screen (a stray value of it is a thing that is gone); a static choice, whose words the schema keeps under labels, does not
$listed = array_map( static fn( array $attribute ): bool => ( $attribute['listed'] ?? null ) === true, [ 'a method' => \Nino\Modules\Builder\Tree::schema( $site, $registryNow, 'icon' )['attributes']['name'], 'a menu' => \Nino\Modules\Builder\Tree::schema( $site, $registryNow, 'header-nav' )['attributes']['menu'], 'static labels' => \Nino\Modules\Builder\Tree::schema( $site, $registryNow, 'image' )['attributes']['ratio'], 'static labels of a button' => \Nino\Modules\Builder\Tree::schema( $site, $registryNow, 'button' )['attributes']['size'] ] );

check( 'the schema of a component says of each choice whether a method listed its options: the icon and the menu of a navigation are listed, the ratio of an image and the size of a button, which carry their words as labels, are not',
	$listed === [ 'a method' => true, 'a menu' => true, 'static labels' => false, 'static labels of a button' => false ] );

ninoDone( $site );

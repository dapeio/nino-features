<?php
declare(strict_types=1);

/**
 *	Nino features
 *	builder-alone-smoke.php	Contract test for the Builder with nothing beside the Basis: a sandbox with the two features and no other that has to do with blocks, and what the Builder does there
 *
 *													A. a page is made, a block is put in and the page is saved - the way of a project that has the Builder and no other feature of the panels
 *													B. the design is the last step: no right beyond it is there - the permission /_admin/builder/develop gives nothing, a blanket of the panel, of the workbench and of the site
 *													   is the design, and the roles tab offers the three steps and no other; no address of the header and the footer is there
 *													C. keeping a block as a block of the project is the answer of whoever answers the hook /builder/keep: with nobody the way is not offered and the action answers with a code
 *													   of its own; with an answerer the way is offered to the account it allows, the action writes the block and a page stays as it is
 *													D. the dialog Insert block is the whole list of the blocks of a page where nobody answers the hook /builder/offer
 *													E. the pictures a person chooses for the places of a block of the project are put aside by the Builder, for the session and the block they were made for
 *
 *	Usage: php features/Builder/tests/builder-alone-smoke.php
 *				 NINO_ROOT=../nino php features/Builder/tests/builder-alone-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';
require __DIR__. '/fixtures/keeper.php';

use Nino\Modules\Builder\Staged;
use Nino\Modules\Builder\Tree;

function aloneCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => \Nino\Locales::getNativeLocale( $appData ) ];

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** The lines of the log of the day, as the log file holds them */
function aloneLog( string $sandbox ): array {

	$path = $sandbox. '/private/.logs/'. date( 'Y-m-d' ). '.php';

	if( is_file( $path ) === false )
		return [];

	$prefix = "<?php http_response_code(403); exit; return '";
	$decoded = base64_decode( substr( (string) file_get_contents( $path ), strlen( $prefix ), -strlen( "';\n" ) ) );

	return $decoded === '' ? [] : explode( "\n", $decoded );
}

/** What the project keeps of its pages, headers, footers and blocks, by name and hash: for "nothing is written" */
function aloneSnapshot( array &$appData ): array {

	$dir = ninoSandboxDir( $appData ). '/private';
	$list = [];

	foreach( [ '/templates', '/text', '/blocks', '/data/builder' ] as $sub )
		if( is_dir( $dir. $sub ) === true )
			foreach( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir. $sub, FilesystemIterator::SKIP_DOTS ) ) as $file )
				if( $file->isFile() === true )
					$list[substr( (string) $file, strlen( $dir ) )] = hash_file( 'sha256', (string) $file );

	return $list;
}

/** A block of the Basis as a block of the project: its folder below private/blocks/, with a name of its own and the key for the id of its root */
function aloneBlock( string $sandbox, string $key ): void {

	$folder = $sandbox. '/private/blocks/'. $key;
	$from = NINO_FEATURES_DIR. '/Basis/blocks/split-image-text';
	$meta = json_decode( (string) file_get_contents( $from. '/block.json' ), true );
	$meta['name'] = [ 'de_DE' => 'Mein '. $key, 'en_US' => 'My '. $key ];
	unset( $meta['variants'] );
	@mkdir( $folder. '/text', 0755, true );
	file_put_contents( $folder. '/block.json', json_encode( $meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n" );
	file_put_contents( $folder. '/block.tpl', str_replace( 'id="split"', 'id="'. $key. '"', (string) file_get_contents( $from. '/block.tpl' ) ) );

	foreach( [ 'text/de_DE.json', 'text/en_US.json' ] as $part )
		copy( $from. '/'. $part, $folder. '/'. $part );
}

/** The bytes of a small picture of a kind, and the upload of it as php hands it to a request */
function aloneUpload( string $kind = 'png' ): void {

	$image = imagecreatetruecolor( 64, 48 );
	imagefill( $image, 0, 0, (int) imagecolorallocate( $image, 200, 30, 30 ) );
	ob_start();
	$kind === 'gif' ? imagegif( $image ) : imagepng( $image );
	$bytes = (string) ob_get_clean();
	$path = (string) tempnam( sys_get_temp_dir(), 'nino-up-' );
	file_put_contents( $path, $kind === 'empty' ? '' : $bytes );
	$_FILES['file'] = [ 'name' => 'a.'. $kind, 'type' => 'image/'. $kind, 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => $kind === 'empty' ? 0 : strlen( $bytes ) ];
}

$site = ninoSandbox( 'builder-alone' );
$sandbox = ninoSandboxDir( $site );
$site['./nino/filesystem/path'] = $root;
$site['/nino/html/assets'] = [];
$site['/nino/html/navs'] = [ 'main' ];
$site['/nino/modules'] = [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Navigation', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Builder' ];
\Nino\Html::init( $site );
\Nino\Features::registerComponents( $site );
\Nino\Modules::callModules( $site, 'init' );

$head = "[header-wrap id=\"header\" sticky]\n\t[header-logo]\n\t[header-actions]\n\t[/header-actions]\n[/header-wrap]\n";
\Nino\Filesystem::putFileContent( $site, '/templates/html-header.tpl', "<header>head</header>\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/html-footer.tpl', "<footer>foot</footer>\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/frame-header.tpl', $head );
\Nino\Filesystem::putFileContent( $site, '/templates/frame-footer.tpl', "[footer-wrap id=\"footer\"]\n[/footer-wrap]\n" );
\Nino\Filesystem::putFileContent( $site, '/templates/page-home.tpl', "<!-- nino:template-name Home -->\n[template /templates/html-header]\n[template /templates/html-footer]\n" );
foreach( [ 'de_DE', 'en_US' ] as $locale )
	\Nino\Filesystem::putFileContent( $site, '/text/'. $locale. '.php', [ '[[/template/frame-header/header/title]]' => $locale === 'de_DE' ? 'Titel' : 'Title' ] );

\Nino\Filesystem::putFileContent( $site, '/config.php', [ '/nino/html/navs' => [ 'main' ] ] );
$site['/nino/http/routes'] = [ 'GET://home' => [ 'uri' => '/home', 'body' => '[template /templates/page-home]' ] ];

$DESIGN = [ '/_admin/builder/manage', '/_admin/builder/design/*' ];

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nA. A page, a block, a save\n";

ninoUser( $site, 'maker@example.com', array_merge( $DESIGN, [ '/_admin/routes/manage' ] ) );
[ $made, $page ] = aloneCall( $site, 'builder/create', [ 'names' => [ 'de_DE' => 'Über uns', 'en_US' => 'About us' ], 'addresses' => [ 'de_DE' => '/ueber-uns', 'en_US' => '/about-us' ], 'navs' => [ 'main' ], 'block' => 'hero-full' ] );
$template = (string) ( $page['template'] ?? '' );
[ $opened, $open ] = aloneCall( $site, 'builder/open', [ 'template' => $template ] );
[ $blockStatus, $block ] = aloneCall( $site, 'builder/block', [ 'key' => 'text-narrow' ] );

// The block as the dialog puts it in: its tree before the call of the footer, and its words under the keys of its id
$tree = $open['tree'] ?? [];
$last = (int) array_key_last( array_filter( $tree, static fn( array $node ): bool => ( $node['n'] ?? '' ) === 'template' ) );
array_splice( $tree, $last, 0, [ $block['tree'][0] ?? [], [ 't' => "\n" ] ] );
$texts = [];

foreach( (array) ( $block['slots'] ?? [] ) as $slot )
	if( $slot['kind'] === 'text' )
		foreach( (array) ( $block['texts'] ?? [] ) as $locale => $words )
			$texts['/template/'. $template. '/'. ( $slot['scope'] === '' ? $block['id'] : $block['id']. '-'. $slot['scope'] ). '/'. $slot['word']][$locale] = $words[$slot['name']];

[ $saved ] = aloneCall( $site, 'builder/save', [ 'template' => $template, 'tree' => $tree, 'texts' => $texts, 'inserted' => [ $block['id'] => 'text-narrow' ], 'base' => $open['stamp'] ?? '' ] );
[ , $reopened ] = aloneCall( $site, 'builder/open', [ 'template' => $template ] );
$source = (string) @file_get_contents( $sandbox. '/private/templates/'. $template. '.tpl' );

check( 'with the Basis and the Builder alone a page is made - its template, its route, its first block -, a block is put in between the calls of the frame and the page is saved: the template has both blocks and the words of the new one are written',
	$made === 200 && $opened === 200 && $blockStatus === 200 && $saved === 200 && str_contains( $source, 'id="hero"' ) === true && str_contains( $source, 'id="'. ( $block['id'] ?? '-' ). '"' ) === true
	&& count( array_filter( $reopened['tree'] ?? [], static fn( array $node ): bool => isset( $node['n'] ) === true && $node['n'] !== 'template' ) ) === 2 && array_diff( array_keys( $texts ), array_keys( \Nino\Text::values( $site, '/template/'. $template ) ) ) === [] && $texts !== [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nB. No step beyond the design\n";

$levels = [];
$whoFor = [
	'design'								=> [ $DESIGN, \Nino\Modules\Builder::LEVEL_DESIGN ],
	'design and develop'		=> [ array_merge( $DESIGN, [ '/_admin/builder/develop' ] ), \Nino\Modules\Builder::LEVEL_DESIGN ],
	'door and develop'			=> [ [ '/_admin/builder/manage', '/_admin/builder/develop' ], \Nino\Modules\Builder::LEVEL_CONTENT ],
	'blanket of the panel'	=> [ [ '/_admin/builder/*' ], \Nino\Modules\Builder::LEVEL_DESIGN ],
	'blanket of the workbench' => [ [ '/_admin/*' ], \Nino\Modules\Builder::LEVEL_DESIGN ],
	'blanket of the site'		=> [ [ '/*' ], \Nino\Modules\Builder::LEVEL_DESIGN ],
	'door'									=> [ [ '/_admin/builder/manage' ], \Nino\Modules\Builder::LEVEL_CONTENT ],
];
$gone = [ 'builder/frame-list', 'builder/frame-open', 'builder/frame-save', 'builder/frame-notation', 'builder/frame'. 'texts', 'builder/frame'. 'textssave', 'builder/framechoices', 'builder/frame'. 'choose', 'builder/framerestore', 'builder/frametile' ];

foreach( $whoFor as $who => [ $perms, $level ] ) {

	ninoUser( $site, 'level'. count( $levels ). '@example.com', $perms );
	$levels[$who] = [ \Nino\Modules\Builder::level( $site ) === $level, array_map( static fn( string $action ): int => aloneCall( $site, $action, [ 'template' => 'frame-header' ] )[0], $gone ) === array_fill( 0, count( $gone ), 404 ) ];
}

check( 'the design is the last step, whoever holds what: the permission /_admin/builder/develop gives no step - with the design it is the design, with the door alone the content -, a blanket of the panel, of the workbench or of the site is the design, and no address of the header and the footer is answered, 404, to any of them',
	array_filter( $levels, static fn( array $row ): bool => $row !== [ true, true ] ) === [] && defined( '\\Nino\\Modules\\Builder::DEVELOP' ) === false && defined( '\\Nino\\Modules\\Builder::LEVEL_DEVELOP' ) === false );

if( class_exists( '\\Nino\\Modules\\Users\\Admin' ) === true && method_exists( '\\Nino\\Modules\\Users\\Admin', 'scopeOptions' ) === true ) {

	$mine = array_values( array_filter( \Nino\Modules\Users\Admin::scopeOptions( $site ), static fn( array $scope ): bool => $scope['scope'] === \Nino\Modules\Builder::SCOPE ) );
	$offered = array_merge( ...array_map( static fn( array $area ): array => array_column( $area['actions'], 'perm' ), $mine[0]['areas'] ?? [] ) );

	check( 'the roles tab offers the three steps of the Builder and no right beyond the design',
		count( $mine ) === 1 && in_array( '/_admin/builder/content/edit', $offered, true ) === true && in_array( '/_admin/builder/build/edit', $offered, true ) === true && in_array( '/_admin/builder/design/edit', $offered, true ) === true
		&& array_filter( $offered, static fn( string $perm ): bool => str_contains( $perm, 'develop' ) === true ) === [] );
}

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nC. Keeping a block\n";

$everything = [ '/*' ];
ninoUser( $site, 'everything@example.com', $everything );
[ , $list ] = aloneCall( $site, 'builder/list' );
[ , $preview ] = aloneCall( $site, 'builder/preview', [ 'template' => $template, 'tree' => $reopened['tree'] ?? [], 'texts' => [], 'look' => null, 'page' => '' ] );
$before = aloneSnapshot( $site );
$none = [
	'page'	=> aloneCall( $site, 'builder/keep', [ 'template' => $template, 'tree' => $reopened['tree'] ?? [], 'at' => '2', 'key' => 'karten', 'name' => 'Karten', 'description' => 'x', 'category' => 'content', 'texts' => [], 'pictures' => [] ] ),
	'second'	=> aloneCall( $site, 'builder/keep', [ 'template' => $template, 'tree' => $reopened['tree'] ?? [], 'at' => '2', 'key' => 'karten-zwei', 'name' => 'Karten zwei', 'description' => 'x', 'category' => 'content', 'texts' => [], 'pictures' => [] ] ),
];

check( 'where nobody answers the hook there is no way to keep a block: the account with every right is not offered it - the list of the pages says so - and the action answers 404 with a code of its own, and writes nothing',
	\Nino\Callbacks::registered( $site, \Nino\Modules\Builder::KEEP ) === [] && \Nino\Modules\Builder::keep( $site ) === false && ( $list['keep'] ?? null ) === false && isset( $preview['own'] ) === false
	&& array_values( array_unique( array_map( static fn( array $answer ): int => $answer[0], $none ) ) ) === [ 404 ] && array_values( array_unique( array_map( static fn( array $answer ): string => (string) ( $answer[1]['code'] ?? '' ), $none ) ) ) === [ 'builder_keep_none' ]
	&& aloneSnapshot( $site ) === $before );

$words = require dirname( __DIR__ ). '/text/en_US.php';
$german = require dirname( __DIR__ ). '/text/de_DE.php';

check( 'the code of the refusal has a sentence of the Builder in both languages: the answer is told to a person in words',
	( $words['[[/_admin/error/builder_keep_none]]'] ?? '' ) !== '' && ( $german['[[/_admin/error/builder_keep_none]]'] ?? '' ) !== '' );

// An answerer: the Builder asks it, and the account that holds the right it answers for is offered the way
$KEEP = '/_admin/probe/keep';
builderKeeper( $site, $KEEP );

// A listener that only notes that it was asked to keep a block and does not answer: it stands before the answerer of the suite, so that a request has to go past it
$asked = 0;
\Nino\Callbacks::registerCallback( $site, \Nino\Modules\Builder::KEEP, static function( array &$appData, array &$event ) use ( &$asked ): void {

	if( $event['check'] === false )
		$asked++;
}, 4 );
ninoUser( $site, 'designer@example.com', $DESIGN );
[ , $plainList ] = aloneCall( $site, 'builder/list' );
$keepPayload = static fn( string $key ): array => [ 'template' => $template, 'tree' => $reopened['tree'] ?? [], 'at' => (string) array_search( (string) ( $block['id'] ?? '' ), array_map( static fn( array $node ): string => (string) ( $node['a']['id'] ?? '' ), $reopened['tree'] ?? [] ), true ), 'key' => $key, 'name' => ucfirst( $key ), 'description' => 'x', 'category' => 'content', 'texts' => $reopened['texts'] ?? [], 'pictures' => [] ];
$plainKeep = aloneCall( $site, 'builder/keep', $keepPayload( 'schmal' ) );
$plainBefore = aloneSnapshot( $site );
ninoUser( $site, 'keeper@example.com', array_merge( $DESIGN, [ $KEEP ] ) );
[ , $keepList ] = aloneCall( $site, 'builder/list' );
$keepBuilder = \Nino\Modules\Builder::keep( $site );

check( 'with an answerer the way is offered to the account it allows and to no other: the list of the pages says keep for the one that holds its right - and no for the one that designs - and the account that is not allowed is refused by the answerer, 403, with nothing written',
	$keepBuilder === true && ( $keepList['keep'] ?? null ) === true && ( $plainList['keep'] ?? null ) === false && $plainKeep[0] === 403 && aloneSnapshot( $site ) === $plainBefore );

$pageBefore = (string) file_get_contents( $sandbox. '/private/templates/'. $template. '.tpl' );
$at = (string) array_search( (string) ( $block['id'] ?? '' ), array_map( static fn( array $node ): string => (string) ( $node['a']['id'] ?? '' ), $reopened['tree'] ?? [] ), true );
[ $keptPage, $page ] = aloneCall( $site, 'builder/keep', [ 'template' => $template, 'tree' => $reopened['tree'] ?? [], 'at' => $at, 'key' => 'schmal', 'name' => 'Schmal', 'description' => 'Eine schmale Zeile', 'category' => 'content', 'texts' => $reopened['texts'] ?? [], 'pictures' => [] ] );
[ $keptFrame ] = aloneCall( $site, 'builder/keep', [ 'template' => 'frame-header', 'key' => 'mein-kopf', 'name' => [ 'de_DE' => 'Kopf', 'en_US' => 'Head' ], 'description' => 'x' ] );
unset( $site['./nino/blocks/state'] );
$listed = \Nino\Blocks::all( $site );

check( 'the action keep writes what the answerer has it write: the block of a page is a block of the project - the files of an own block, listed by the kernel with the origin project - and the page stays as it was; a header or a footer is no page to keep a block of, and nothing is written for it',
	$keptPage === 200 && ( $page['key'] ?? '' ) === 'schmal' && $keptFrame >= 400 && is_file( $sandbox. '/private/blocks/schmal/block.json' ) === true && is_dir( $sandbox. '/private/blocks/mein-kopf' ) === false
	&& ( $listed['schmal']['origin'] ?? '' ) === 'project' && isset( $listed['mein-kopf'] ) === false && $pageBefore === (string) file_get_contents( $sandbox. '/private/templates/'. $template. '.tpl' ) );

$lines = array_map( static fn( string $line ): string => (string) preg_replace( '/^.*?(keeper@example\.com)\s*/', '$1 ', $line ), array_values( array_filter( aloneLog( $sandbox ), static fn( string $line ): bool => str_contains( $line, ' Keep ' ) === true ) ) );

check( 'keeping a block is a line of the log, with the account and what was kept: the key of the block of a page',
	$lines === [ 'keeper@example.com Keep Block schmal' ] );

// The door of the action is the Builder's and is asked before any listener: an account that holds the right of the answerer and no door of the panel is 403 and no listener is called
ninoUser( $site, 'door-less@example.com', [ $KEEP ] );
$calledBefore = $asked;
$before = aloneSnapshot( $site );
[ $noDoor ] = aloneCall( $site, 'builder/keep', $keepPayload( 'ohne-tuer' ) );
$calledNoDoor = $asked;
$untouched = aloneSnapshot( $site ) === $before;
ninoUser( $site, 'keeper@example.com', array_merge( $DESIGN, [ $KEEP ] ) );
[ $withDoor ] = aloneCall( $site, 'builder/keep', $keepPayload( 'mit-tuer' ) );

check( 'the door of the panel is asked before a listener is: the account that holds the right of the answerer and no door is 403 and no listener was called, nothing is written - with the door the listeners are called, the one that does not answer is passed by and the answerer after it writes the block',
	$noDoor === 403 && $calledNoDoor === $calledBefore && $untouched === true && $withDoor === 200 && $asked === $calledBefore + 1 && is_file( $sandbox. '/private/blocks/mit-tuer/block.json' ) === true );

// What a listener may do wrong is no yes: one that throws, one that answers with no array - neither allows nor writes - while \Nino\Failure ends the request as it does anywhere
$isolated = static function( array $site, callable $listener ): array {

	unset( $site['./nino/callbacks'][\Nino\Modules\Builder::KEEP] );
	\Nino\Callbacks::registerCallback( $site, \Nino\Modules\Builder::KEEP, $listener );

	return $site;
};
$yes = static function( array &$appData, array &$event ): void { $event['allowed'] = true; $event['answered'] = true; };
$wrongs = [
	'one that throws'			=> static function( array &$appData, array &$event ): void { throw new \RuntimeException( 'broken' ); },
	'one with no array'		=> static function( array &$appData, array &$event ): string { return 'yes'; },
];
$verdicts = [];
$before = aloneSnapshot( $site );

foreach( $wrongs as $label => $listener ) {

	$probe = $isolated( $site, $listener );
	ninoUser( $probe, 'wrong@example.com', array_merge( $DESIGN, [ $KEEP ] ) );
	[ $status, $body ] = aloneCall( $probe, 'builder/keep', $keepPayload( 'falsch' ) );
	$verdicts[$label] = [ \Nino\Modules\Builder::keep( $probe ), $status, $body['code'] ?? '', count( ninoWarnings() ) === 2 ];
}

$thrown = null;

try {
	\Nino\Modules\Builder::listen( $site, static function( array &$appData, array &$event ): void { throw new \Nino\Failure( 'ended', __FILE__, __LINE__ ); }, [ 'check' => true, 'allowed' => false ] );
}
catch( \Nino\Failure $failure ) {
	$thrown = $failure;
}

check( 'a listener that throws or answers with no array is no yes and writes nothing - the way is not offered, the action says that nobody keeps a block, each with a warning for the listener - and a Failure of a listener is thrown on',
	$verdicts === [ 'one that throws' => [ false, 404, 'builder_keep_none', true ], 'one with no array' => [ false, 404, 'builder_keep_none', true ] ] && $thrown instanceof \Nino\Failure && aloneSnapshot( $site ) === $before );

check( 'a listener that answers yes is the only thing that makes the way open: the same isolated site with the listener that allows has the way', \Nino\Modules\Builder::keep( $isolated( $site, $yes ) ) === true );

// a block that is taken: the answerer's own rules and the Builder's own rules both stand - a key a block has is refused, 409, and nothing is written
$before = aloneSnapshot( $site );
[ $taken ] = aloneCall( $site, 'builder/keep', $keepPayload( 'schmal' ) );
[ $untokened ] = ( static function( array &$site ): array {

	$_POST['data'] = json_encode( [ 'template' => 'page-home', 'key' => 'ohne-token', 'name' => 'K', 'locale' => 'de_DE' ] );
	$_POST['action'] = 'builder/keep';
	$request = [ '/nino/http/response' => [ 'statusCode' => 403 ] ];
	\Nino\Admin\Admin::handlePost( $site, $request );

	return [ $request['/nino/http/response']['statusCode'] ];
} )( $site );

check( 'a key that a block has is refused - 409 - and a request without the token of the session too - 403 - and nothing is written for either',
	$taken === 409 && $untokened === 403 && aloneSnapshot( $site ) === $before );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nD. The dialog Insert block with nobody answering OFFER\n";

ninoUser( $site, 'designer@example.com', $DESIGN );
[ $listed, $dialog ] = aloneCall( $site, 'builder/blocks' );
$register = array_keys( array_filter( \Nino\Blocks::all( $site ), static fn( array $block ): bool => $block['side'] === \Nino\Modules\Builder\Library::PAGE && ( $block['unlisted'] ?? false ) !== true ) );

check( 'with the Basis and the Builder alone nobody answers OFFER, and the dialog is the whole list of the blocks of a page, in the order of the register, with no note',
	\Nino\Callbacks::registered( $site, \Nino\Modules\Builder::OFFER ) === [] && $listed === 200 && $register !== [] && array_column( $dialog['blocks'] ?? [], 'key' ) === $register && array_key_exists( 'note', $dialog ) === false );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nE. The pictures that are put aside\n";

if( function_exists( 'imagecreatetruecolor' ) === false ) {

	echo "  note  - gd is not there: the checks about the pictures are left out\n";
	ninoDone( $site );
}

aloneBlock( $sandbox, 'bildblock' );
aloneBlock( $sandbox, 'anderer' );
\Nino\Blocks::forget( $site );
unset( $site['./nino/blocks/state'] );
ninoUser( $site, 'designer@example.com', $DESIGN );

aloneUpload();
[ $putStatus, $put ] = aloneCall( $site, 'builder/picture', [ 'key' => 'bildblock', 'name' => 'picture' ] );
$token = (string) ( $put['file'] ?? '' );
$stagedFile = Staged::dir( $site ). $token;
[ $showStatus, $shown ] = aloneCall( $site, 'builder/picture-show', [ 'key' => 'bildblock', 'file' => $token ] );
[ $otherStatus, $other ] = aloneCall( $site, 'builder/picture-show', [ 'key' => 'anderer', 'file' => $token ] );
[ $noneStatus, $none ] = aloneCall( $site, 'builder/picture-show', [ 'key' => 'bildblock', 'file' => 'nothing' ] );
[ $goneStatus ] = aloneCall( $site, 'builder/picture-show', [ 'key' => 'bildblock', 'file' => str_repeat( 'a', 32 ). '.png' ] );

check( 'a picture for the place of a block of the project is put aside: the answer is the name and the kind, the file stands below data/.preview/builder-picture/, the editor is given it as an address of data - and a name that is none, one of a file that is gone and one of another block are refused',
	$putStatus === 200 && preg_match( Staged::TOKEN, $token ) === 1 && in_array( $put['type'] ?? '', [ 'png', 'webp', 'jpg' ], true ) === true && str_ends_with( $token, '.'. ( $put['type'] ?? '-' ) ) === true && is_file( $stagedFile ) === true && str_contains( $stagedFile, '/data/.preview/builder-picture/' ) === true
	&& $showStatus === 200 && preg_match( '#^data:image/(?:png|webp|jpeg);base64,#', (string) ( $shown['url'] ?? '' ) ) === 1 && base64_decode( (string) substr( (string) $shown['url'], (int) strpos( (string) $shown['url'], ',' ) + 1 ) ) === (string) file_get_contents( $stagedFile )
	&& $otherStatus === 403 && ( $other['code'] ?? '' ) === 'builder_stage_file' && $noneStatus === 400 && ( $none['code'] ?? '' ) === 'builder_stage_file' && $goneStatus === 403 );

// files that exist and are no name of what was put aside: one beside the folder, one in it - the name is checked and no file is read for them
@mkdir( Staged::dir( $site ), 0755, true );
file_put_contents( Staged::dir( $site ). '../secret.png', 'outside' );
file_put_contents( Staged::dir( $site ). 'plain.txt', 'inside' );
$unnamed = [ Staged::read( $site, '../secret.png' ), Staged::read( $site, 'plain.txt' ), Staged::read( $site, strtoupper( $token ) ) ];
unlink( Staged::dir( $site ). '../secret.png' );
unlink( Staged::dir( $site ). 'plain.txt' );
check( 'a guest reads what was put aside for a block and lets go of it - the way a feature that saves the block does: held for the block it was made for and for none other, the bytes are the file\'s, and after letting go there is no file and no note',
	Staged::holds( 'bildblock', $token ) === true && Staged::holds( 'anderer', $token ) === false && Staged::holds( 'bildblock', '../x' ) === false && Staged::read( $site, $token ) === (string) file_get_contents( $stagedFile ) && Staged::read( $site, '../x' ) === null && $unnamed === [ null, null, null ]
	&& ( ( static function() use ( &$site, $token ): bool { Staged::letGo( $site, $token ); return true; } )() ) === true && is_file( $stagedFile ) === false && Staged::holds( 'bildblock', $token ) === false && Staged::read( $site, $token ) === null );

aloneUpload();
[ , $second ] = aloneCall( $site, 'builder/picture', [ 'key' => 'bildblock', 'name' => 'picture' ] );
$secondFile = (string) ( $second['file'] ?? '' );
[ , $foreign ] = aloneCall( $site, 'builder/picture-drop', [ 'key' => 'anderer', 'files' => [ $secondFile ] ] );
$stillThere = is_file( Staged::dir( $site ). $secondFile );
[ , $dropped ] = aloneCall( $site, 'builder/picture-drop', [ 'key' => 'bildblock', 'files' => [ $secondFile, 'nothing', 5 ] ] );

check( 'the pictures that are not wanted are let go of for the block they were made for and for no other: the request of another block drops none and leaves the file, the one of the block drops it - a name that is none or no name is no file',
	( $foreign['dropped'] ?? -1 ) === 0 && $stillThere === true && ( $dropped['dropped'] ?? -1 ) === 1 && is_file( Staged::dir( $site ). $secondFile ) === false );

aloneUpload();
[ , $third ] = aloneCall( $site, 'builder/picture', [ 'key' => 'bildblock', 'name' => 'picture' ] );
$old = Staged::dir( $site ). (string) ( $third['file'] ?? '' );
touch( $old, time() - 4000 );
aloneCall( $site, 'builder/picture-drop', [ 'key' => 'bildblock', 'files' => [] ] );

check( 'what was put aside and nobody took is gone within the hour: the next action that puts a picture aside or asks for one takes a file that is older away', is_file( $old ) === false );

$refused = [];
aloneUpload();
$refused['a block of the Basis'] = aloneCall( $site, 'builder/picture', [ 'key' => 'hero-full', 'name' => 'picture' ] );
$refused['a path'] = aloneCall( $site, 'builder/picture', [ 'key' => '../bildblock', 'name' => 'picture' ] );
$refused['no key'] = aloneCall( $site, 'builder/picture', [ 'name' => 'picture' ] );
aloneUpload( 'gif' );
$refused['a gif'] = aloneCall( $site, 'builder/picture', [ 'key' => 'bildblock', 'name' => 'picture' ] );
aloneUpload( 'empty' );
$refused['no bytes'] = aloneCall( $site, 'builder/picture', [ 'key' => 'bildblock', 'name' => 'picture' ] );
unset( $_FILES['file'] );
$refused['no file'] = aloneCall( $site, 'builder/picture', [ 'key' => 'bildblock', 'name' => 'picture' ] );

check( 'what is no picture for a block of the project is refused and nothing is put aside: a block of the Basis, a path and no key - 404; a gif - 400, a file with no bytes - 400, none at all - 400',
	array_map( static fn( array $answer ): int => $answer[0], $refused ) === [ 'a block of the Basis' => 404, 'a path' => 404, 'no key' => 404, 'a gif' => 400, 'no bytes' => 400, 'no file' => 400 ]
	&& ( $refused['a block of the Basis'][1]['code'] ?? '' ) === 'builder_stage_unknown' && ( $refused['a gif'][1]['code'] ?? '' ) === 'builder_stage_type' && ( $refused['no bytes'][1]['code'] ?? '' ) === 'builder_stage_empty'
	&& (array) glob( Staged::dir( $site ). '*' ) === [] );

aloneUpload();
$levels = [];

foreach( [ 'content' => [ '/_admin/builder/manage', '/_admin/builder/content/*' ], 'no door' => [ '/_admin/other/manage' ], 'nobody' => [] ] as $who => $perms ) {

	ninoUser( $site, 'pic-'. str_replace( ' ', '', $who ). '@example.com', $perms );
	$levels[$who] = [ aloneCall( $site, 'builder/picture', [ 'key' => 'bildblock', 'name' => 'picture' ] )[0], aloneCall( $site, 'builder/picture-show', [ 'key' => 'bildblock', 'file' => str_repeat( 'a', 32 ). '.png' ] )[0], aloneCall( $site, 'builder/picture-drop', [ 'key' => 'bildblock', 'files' => [] ] )[0] ];
}

check( 'the door and the step of the design hold the three actions: the content step, an account with another right and an account with none are 403 for each, and put nothing aside',
	array_unique( array_merge( ...array_values( $levels ) ) ) === [ 403 ] && (array) glob( Staged::dir( $site ). '*' ) === [] );

ninoUser( $site, 'designer@example.com', $DESIGN );
aloneUpload();
[ , $logged ] = aloneCall( $site, 'builder/picture', [ 'key' => 'bildblock', 'name' => 'picture' ] );
$logLines = array_values( array_filter( aloneLog( $sandbox ), static fn( string $line ): bool => str_contains( $line, 'Upload Block Picture' ) === true ) );

check( 'putting a picture aside is a line of the log with the account and the block - one for each of the four that were put aside, and none for a picture that was refused',
	count( $logLines ) === 4 && array_filter( $logLines, static fn( string $line ): bool => preg_match( '/designer@example\.com\s+Upload Block Picture bildblock$/', $line ) !== 1 ) === [] );

ninoDone( $site );

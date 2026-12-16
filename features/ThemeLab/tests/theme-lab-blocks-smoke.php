<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-blocks-smoke.php		Contract test for the area Blocks of the panel of the lab: the list of the blocks of the working theme, making, the sheet of the editor, saving, renaming and removing one,
 *												through the real actions of the panel and real requests of the website
 *
 *												A. the actions, their lines in the activity log and the words of every refusal in both languages
 *												B. the list: the blocks of the working theme by side, what names them, the unknown where nobody answers, the hint for a block of a feature that a block of the theme hides, the
 *												   looks of a block of the theme in the finder of the looks; looking changes nothing
 *												C. making: the key of the name and its limits, the id of the root cut to its length and told apart from the others, a taken key and a taken name refused, a key that only a
 *												   feature holds made on the word over, a header and a footer, nothing written for a refusal
 *												D. the sheet: open, the preview of the block alone on the page of its own, the draft only for the account with the right
 *												E. saving: block.json keeps its label, variants, source and rank; the words; a picture that was put aside lands in images/; the stamp; the details alone
 *												F. renaming: the files move, a block that is named is not renamed, the keys that are taken
 *												G. removing: unused is soft, used is hard - refused without the flag, with it a state is kept first and the pages stay as they are and draw -, where nobody answers it is hard
 *												G2. the block of the website: renaming carries frames of theme.json, taking it away is hard - refused without the flag, with it a state first - and removes the entry and the template, a template of the project's own stays, pages that
 *												   choose a form by its word make it hard
 *												G3. ordering the blocks of a place: the rank of each written in the order that is sent - the list of the lab, the register of the kernel and the dialog of a page of the Builder follow it -, only the blocks of that place, each once, nothing written for a list that is none
 *												H. the right: every action asks for it and writes nothing without it; a stale stamp is 409 for each
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-blocks-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-blocks-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Builder\Staged;
use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;

/** The files of a folder, relative path => md5; what the kernel keeps on its own - the hidden folders (locks, logs, sessions) and the register - is left out */
function blkTree( string $base ): array {

	$tree = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && preg_match( '~/\\.|^/private/config\\.php$|^/private/data/cache/~', substr( $file->getPathname(), strlen( $base ) ) ) !== 1 )
			$tree[substr( $file->getPathname(), strlen( $base ) )] = md5_file( $file->getPathname() );

	ksort( $tree );

	return $tree;
}

/** The next request: the register is read anew and the modules start */
function blkRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of the area, as the workbench sends it: the language of the session and the stamp of the working theme where the request names none */
function blkCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => 'de_DE' ];

	if( in_array( $action, [ 'block-make', 'block-rename', 'block-remove', 'block-order', 'block-unlisted' ], true ) === true )
		$data += [ 'stamp' => Theme::stamp( $appData ) ];

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, 'theme-lab/'. $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** The whole answer to a request of a visitor of the website */
function blkAnswer( array &$appData, string $uri ): array {

	$request = [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1' ];
	\Nino\Http::request( $appData, $request );
	\Nino\Http::response( $appData, $request );
	\Nino\Html::response( $appData, $request );

	return $request['/nino/http/response'];
}

$project = static function(): array {

	$appData = ninoSandbox( 'theme-lab-blocks' );
	$dir = ninoSandboxDir( $appData );

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

	foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] as $key )
		if( \Nino\Features::activate( $appData, $key ) !== true )
			throw new \RuntimeException( 'cannot switch on '. $key );

	blkRestart( $appData );
	ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

	return $appData;
};

$sentences = [ 'en_US' => (array) include dirname( __DIR__ ). '/text/en_US.php', 'de_DE' => (array) include dirname( __DIR__ ). '/text/de_DE.php' ];
$said = [];

echo "\nA. The actions\n";

$app = $project();
$dir = ninoSandboxDir( $app );
$working = static function() use ( &$app ): array {
	return Theme::current( $app )['files'];
};
$states = static function() use ( &$app ): array {
	return \Nino\Modules\Theme\States::ids( $app );
};
$folder = static function( string $key ) use ( $working ): array {
	return array_keys( array_filter( $working(), static fn( string $path ): bool => str_starts_with( $path, 'blocks/'. $key. '/' ), ARRAY_FILTER_USE_KEY ) );
};
$blockActions = array_filter( array_keys( \Nino\Modules\ThemeLab\Admin::actions() ), static fn( string $action ): bool => str_starts_with( $action, 'theme-lab/block-' ) === true );
check( 'the panel has the twelve actions of the area, each a call of the class Block and none that is called keep', array_values( $blockActions ) === [ 'theme-lab/block-list', 'theme-lab/block-make', 'theme-lab/block-open', 'theme-lab/block-preview', 'theme-lab/block-save', 'theme-lab/block-offer', 'theme-lab/block-notation', 'theme-lab/block-keys', 'theme-lab/block-rename', 'theme-lab/block-remove', 'theme-lab/block-order', 'theme-lab/block-unlisted' ]
	&& array_filter( $blockActions, static fn( string $action ): bool => str_contains( $action, 'keep' ) === true ) === [] );
check( 'the activity log has a line for ordering the blocks of a place, with the place', str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/block-order', [ 'place' => 'footer' ] ), 'footer' ) === true );
check( 'the activity log has a line for making, saving, renaming and removing, each with the key', str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/block-make', [ 'name' => 'Big Hero' ] ), 'big-hero' ) === true
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/block-save', [ 'key' => 'big-hero' ] ), 'big-hero' ) === true
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/block-rename', [ 'key' => 'big-hero', 'to' => 'huge-hero' ] ), 'huge-hero' ) === true
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/block-remove', [ 'key' => 'big-hero' ] ), 'big-hero' ) === true );

echo "\nB. The list\n";

\Nino\Blocks::all( $app );
$before = blkTree( $dir );
[ $status, $list ] = blkCall( $app, 'block-list' );
$keys = array_column( $list['blocks'], 'key' );
check( 'the list has the blocks of the working theme and none of a feature: the delivered theme has its header and footer blocks and hero-band, a block of the page, with its name, its category and its rank', $status === 200 && $keys === [ 'start-footer', 'start-header', 'hero-band' ]
	&& $list['blocks'][2]['side'] === 'page' && $list['blocks'][2]['category'] === 'intro' && $list['blocks'][2]['rank'] === 30 && $list['blocks'][2]['name'] === 'Hero mit Band' && $list['blocks'][2]['names']['en_US'] === 'Hero with a band' && $list['blocks'][2]['state'] === 'ok' && array_column( $list['blocks'], 'side' ) === [ 'footer', 'header', 'page' ] );
check( 'it carries the stamp of the working theme, what a new block is made with and the finder: the block is named by no page', $list['stamp'] === Theme::stamp( $app ) && ( $list['blockMeta']['limits']['key'] ?? 0 ) === 40 && ( $list['blockMeta']['limits']['id'] ?? 0 ) === 32
	&& in_array( 'content', $list['blockMeta']['categories'] ?? [], true ) === true && ( $list['uses']['known'] ?? null ) === true && array_key_exists( 'hero-band', $list['uses']['blocks'] ?? [] ) === false );
check( 'looking changed nothing on the disk of the project', blkTree( $dir ) === $before && ninoWarnings() === [] );
check( 'a block of the theme that names a look is a place of the look in the finder of the looks: the band of section-wrap is named by blocks/hero-band', ( $list['uses']['looks']['section-wrap']['band']['other'] ?? 0 ) === 1 && ( $list['uses']['looks']['section-wrap']['band']['templates'] ?? [] ) === [ 'blocks/hero-band' ] );

// A block of a feature that has a block of the theme with its key: the kernel lists the one of the theme and hides the other
$featureKey = '';

foreach( \Nino\Blocks::all( $app ) as $key => $block )
	if( $block['origin'] !== 'theme' && $block['origin'] !== 'project' ) {
		$featureKey = (string) $key;
		break;
	}

$featureKey = $featureKey === '' ? 'hero-full' : $featureKey;
$featureHolds = \Nino\Blocks::all( $app )[$featureKey] ?? null;
check( 'the fixture has a block of a feature to hide: '. $featureKey, is_array( $featureHolds ) === true && $featureHolds['origin'] !== 'theme' );

[ $status, $made ] = blkCall( $app, 'block-make', [ 'name' => 'Hero Full', 'category' => 'intro' ] );
check( 'a key that only a feature holds is made on the word over, and the answer lists the block of the feature that is hidden - no, not before: the first answer is 409, the code theme-lab_block_hides, and nothing is written',
	$featureKey !== 'hero-full' || ( $status === 409 && ( $made['code'] ?? '' ) === 'theme-lab_block_hides' && ( $made['hides'][0]['origin'] ?? '' ) === $featureHolds['origin'] && ( $made['key'] ?? '' ) === 'hero-full' && $folder( 'hero-full' ) === [] ) );
$said['theme-lab_block_hides'] = $made['code'] ?? '';
$treeHides = blkTree( $dir );
[ $status, $made ] = blkCall( $app, 'block-make', [ 'name' => 'Hero Full', 'category' => 'intro', 'over' => true ] );
check( 'with over the block is made: 200, the key, the feature block it hides in the answer', $status === 200 && ( $made['key'] ?? '' ) === 'hero-full' && count( $made['hides'] ?? [] ) === 1 && $folder( 'hero-full' ) !== [] );
[ , $list ] = blkCall( $app, 'block-list' );
$entry = array_values( array_filter( $list['blocks'], static fn( array $block ): bool => $block['key'] === 'hero-full' ) )[0] ?? [];
check( 'the list gives the block of the theme the hint: the block of the feature it hides, by its label', count( $entry['hides'] ?? [] ) === 1 && is_string( $entry['hides'][0]['label'] ?? null ) === true && $entry['hides'][0]['label'] !== '' );

echo "\nC. Making\n";

$app = $project();
$dir = ninoSandboxDir( $app );
$tree = blkTree( $dir );
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => 'Studio Banner', 'category' => 'intro' ] );
$files = $folder( 'studio-banner' );
check( 'a block is made from a name: the key is the name in the form of a key, the folder has block.json, block.tpl and the words of both languages', $status === 200 && ( $body['key'] ?? '' ) === 'studio-banner' && $files === [ 'blocks/studio-banner/block.json', 'blocks/studio-banner/block.tpl', 'blocks/studio-banner/text/de_DE.json', 'blocks/studio-banner/text/en_US.json' ] );
$meta = json_decode( $working()['blocks/studio-banner/block.json'] ?? '', true );
check( 'block.json has the name for each language, the category and the rank of a block of the own', ( $meta['name'] ?? [] ) === [ 'de_DE' => 'Studio Banner', 'en_US' => 'Studio Banner' ] && ( $meta['category'] ?? '' ) === 'intro' && ( $meta['rank'] ?? 0 ) === \Nino\Modules\Builder\Custom::RANK );
check( 'the root has the id of the key, and the kernel lists the block with the origin theme', str_contains( $working()['blocks/studio-banner/block.tpl'] ?? '', 'id="studio-banner"' ) === true && ( \Nino\Blocks::all( $app )['studio-banner']['origin'] ?? '' ) === 'theme' && ( \Nino\Blocks::all( $app )['studio-banner']['side'] ?? '' ) === 'page' );
check( 'the list has it with the state ok and, where no page names it, the count 0 - not unknown', ( function() use ( &$app ): bool { [ , $list ] = blkCall( $app, 'block-list' ); $at = array_search( 'studio-banner', array_column( $list['blocks'], 'key' ), true ); return $at !== false && $list['blocks'][$at]['state'] === 'ok' && ( $list['uses']['known'] ?? null ) === true; } )() );
check( 'making wrote the working theme and nothing else: no file of the project outside the theme and what its build lays - the stylesheets, the header and footer templates and their texts -, no block of the project', array_filter( array_diff_assoc( blkTree( $dir ), $tree ), static fn( string $path ): bool => str_starts_with( $path, '/private/data/theme/' ) === false && str_starts_with( $path, '/private/assets/' ) === false && str_starts_with( $path, '/private/templates/frame-' ) === false && str_starts_with( $path, '/private/text/' ) === false, ARRAY_FILTER_USE_KEY ) === [] && is_dir( $dir. '/private/blocks' ) === false );

// The key is cut to forty characters, and the id of the root to thirty-two; two blocks whose ids would be the same are told apart
$long = 'Alpha beta gamma delta epsilon zeta eta theta iota kappa lambda';
$long2 = 'Alpha beta gamma delta epsilon zeta two';
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => $long, 'category' => 'content' ] );
$cut = (string) ( $body['key'] ?? '' );
check( 'a long name makes a key of at most forty characters in the kernel\'s form, and the root has an id of at most thirty-two', $status === 200 && strlen( $cut ) <= 40 && strlen( $cut ) > 32 && preg_match( \Nino\Components::NAME, $cut ) === 1 && $cut === substr( \Nino\Modules\ThemeLab\Sheet::keyOf( $long ), 0, 40 ) );
preg_match( '/id="([^"]+)"/', $working()['blocks/'. $cut. '/block.tpl'] ?? '', $found );
$firstId = (string) ( $found[1] ?? '' );
check( 'the id is the key cut to thirty-two characters', $firstId === rtrim( substr( $cut, 0, 32 ), '-' ) && strlen( $firstId ) <= 32 );
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => $long2, 'category' => 'content' ] );
$second = (string) ( $body['key'] ?? '' );
preg_match( '/id="([^"]+)"/', $working()['blocks/'. $second. '/block.tpl'] ?? '', $found );
check( 'a second block whose key is cut to the same id has an id of its own: the stem and -b, still at most thirty-two characters', $status === 200 && $second !== $cut && ( $found[1] ?? '' ) !== $firstId && strlen( (string) ( $found[1] ?? '' ) ) <= 32 && str_ends_with( (string) ( $found[1] ?? '' ), '-b' ) === true );

// The id of the root of a block of a page does not end in -<number>: saving takes that off the root, and the block would be another one after its first save
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => 'Digit Block 7', 'category' => 'content' ] );
$digitKey = (string) ( $body['key'] ?? '' );
preg_match( '/id="([^"]+)"/', $working()['blocks/'. $digitKey. '/block.tpl'] ?? '', $found );
[ , $digitOpen ] = blkCall( $app, 'block-open', [ 'key' => $digitKey ] );
[ $saveStatus, $digitSaved ] = blkCall( $app, 'block-save', [ 'key' => $digitKey, 'tree' => $digitOpen['tree'], 'texts' => $digitOpen['texts'], 'base' => $digitOpen['stamp'] ] );
$rootOf = static fn( array $tree ): string => (string) ( array_values( array_filter( $tree, static fn( $node ): bool => isset( $node['n'] ) && $node['n'] === 'section-wrap' ) )[0]['a']['id'] ?? '' );
check( 'a key that ends in a number makes a root id that does not, and the root of the block keeps that id through its first save, in the file and in the answer', $status === 200 && $digitKey === 'digit-block-7' && ( $found[1] ?? '' ) === 'digit-block' && $saveStatus === 200 && $rootOf( $digitSaved['tree'] ) === 'digit-block' && str_contains( $working()['blocks/'. $digitKey. '/block.tpl'] ?? '', 'id="digit-block"' ) === true );

// A key that ends in more than one number: saving takes off every -<number>, so the id is cut the same way
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => 'Preise 3+1', 'category' => 'content' ] );
$manyKey = (string) ( $body['key'] ?? '' );
preg_match( '/id="([^"]+)"/', $working()['blocks/'. $manyKey. '/block.tpl'] ?? '', $found );
[ , $manyOpen ] = blkCall( $app, 'block-open', [ 'key' => $manyKey ] );
[ $saveStatus, $manySaved ] = blkCall( $app, 'block-save', [ 'key' => $manyKey, 'tree' => $manyOpen['tree'], 'texts' => $manyOpen['texts'], 'base' => $manyOpen['stamp'] ] );
check( 'a key that ends in two numbers makes a root id that ends in none, and the root keeps it through its first save', $status === 200 && $manyKey === 'preise-3-1' && ( $found[1] ?? '' ) === 'preise' && $saveStatus === 200 && $rootOf( $manySaved['tree'] ) === 'preise' );

[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => 'Studio  Banner', 'category' => 'intro' ] );
$said['theme-lab_block_taken'] = $body['code'] ?? '';
check( 'a key the working theme holds is refused: 409, the code theme-lab_block_taken, nothing written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_taken' );
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => 'studio-banner', 'category' => 'intro', 'over' => true ] );
check( '...the word over does not open it', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_taken' );
mkdir( $dir. '/private/blocks/mine/text', 0777, true );
\Nino\Filesystem::putFileContent( $app, '/blocks/mine/block.json', json_encode( [ 'name' => [ 'de_DE' => 'Meins', 'en_US' => 'Mine' ], 'description' => [ 'de_DE' => 'Meins', 'en_US' => 'Mine' ], 'category' => 'content', 'rank' => 5 ] ) );
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => 'Mine', 'category' => 'content' ] );
check( 'a key a block of the project holds is refused as well: theme-lab_block_taken', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_taken' && $folder( 'mine' ) === [] );
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => 'Something else', 'category' => 'content', 'locale' => 'de_DE' ] );
$tree = blkTree( $dir );
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => 'Another', 'category' => 'nothing' ] );
$said['theme-lab_block_category'] = $body['code'] ?? '';
check( 'a category the kernel does not know is refused with 400 and the code theme-lab_block_category', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_category' && blkTree( $dir ) === $tree );
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => '   ', 'category' => 'content' ] );
$said['theme-lab_block_name'] = $body['code'] ?? '';
check( 'no name is refused with 400 and the code theme-lab_block_name', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_name' );
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => 'Bad <b>name</b>', 'category' => 'content' ] );
check( 'a name with markup is refused as well', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_name' );
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => '!!!', 'category' => 'content' ] );
$said['theme-lab_block_key'] = $body['code'] ?? '';
check( 'a name that makes no key is refused with 400 and the code theme-lab_block_key', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_key' );
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => 'Hero mit Band', 'category' => 'content' ] );
$said['theme-lab_block_name_taken'] = $body['code'] ?? '';
check( 'a name another block has is refused: 409, the code theme-lab_block_name_taken, and the key it would make is none that is taken', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_name_taken' && $folder( 'hero-mit-band' ) === [] );
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => '9 lives', 'category' => 'content' ] );
check( 'a name that begins with a digit makes a key that begins with a letter', $status === 200 && preg_match( '/^[a-z]/', (string) ( $body['key'] ?? '' ) ) === 1 );
[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => 'Nobody', 'category' => 'content', 'locale' => 'xx_XX' ] );
$said['theme-lab_block_language'] = $body['code'] ?? '';
check( 'a language the website has no texts in is refused: 400, theme-lab_block_language', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_language' );

foreach( [ 'header' => 'header-wrap', 'footer' => 'footer-wrap' ] as $side => $wrap ) {

	[ $status, $body ] = blkCall( $app, 'block-make', [ 'name' => 'Own '. $side, 'category' => $side, 'side' => $side ] );
	check( 'a block of the '. $side. ' is made: the root is a '. $wrap. ' and the kernel lists it on that side', $status === 200 && str_contains( $working()['blocks/own-'. $side. '/block.tpl'] ?? '', '['. $wrap. ' ' ) === true && ( \Nino\Blocks::all( $app )['own-'. $side]['side'] ?? '' ) === $side );
}

[ $status, $list ] = blkCall( $app, 'block-list' );
$sides = [];

foreach( $list['blocks'] as $block )
	$sides[$block['side']][] = $block['key'];

check( 'the list tells the sides: the blocks of the header and of the footer are of their sides, the others of the page', ( $sides['header'] ?? [] ) === [ 'start-header', 'own-header' ] && ( $sides['footer'] ?? [] ) === [ 'start-footer', 'own-footer' ] && in_array( 'studio-banner', $sides['page'] ?? [], true ) === true && in_array( 'hero-band', $sides['page'] ?? [], true ) === true );

echo "\nD. The sheet\n";

[ $status, $open ] = blkCall( $app, 'block-open', [ 'key' => 'studio-banner' ] );
check( 'a block of the working theme is opened for the editor: the tree with the root of the key, the stamp of the working theme, the side and the schemas', $status === 200 && $open['key'] === 'studio-banner' && $open['side'] === 'page' && $open['stamp'] === Theme::stamp( $app ) && is_array( $open['tree'] ) === true && is_array( $open['schemas'] ?? null ) === true );
[ $status, $body ] = blkCall( $app, 'block-open', [ 'key' => 'hero-full-nothing' ] );
$said['theme-lab_block_unknown'] = $body['code'] ?? '';
check( 'a key the working theme does not hold is 404 with the code theme-lab_block_unknown', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_block_unknown' );
$treeFeature = blkTree( $dir );
$refused = [];

foreach( [ 'block-open' => [], 'block-preview' => [ 'tree' => $open['tree'], 'stamp' => $open['stamp'] ], 'block-save' => [ 'base' => $open['stamp'], 'details' => [ 'rank' => 1 ] ] ] as $action => $data ) {
	[ $status, $body ] = blkCall( $app, $action, [ 'key' => 'split-image-text' ] + $data );
	$refused[$action] = $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_block_unknown';
}

check( 'a block of a feature is no block of the working theme: it is not opened, not drawn and not saved, each 404 with the code theme-lab_block_unknown, and nothing is written', isset( \Nino\Blocks::all( $app )['split-image-text'] ) === true && array_filter( $refused ) === $refused && count( $refused ) === 3 && blkTree( $dir ) === $treeFeature );
$draftsBefore = $app['./nino/theme/drafts'] ?? [];
[ $status, $preview ] = blkCall( $app, 'block-preview', [ 'key' => 'studio-banner', 'tree' => $open['tree'], 'stamp' => $open['stamp'], 'texts' => $open['texts'], 'name' => $open['name'] ] );
check( 'the preview of the block alone answers with the address of the page of its own and a token, and the working theme has no draft in it', $status === 200 && is_string( $preview['address'] ?? null ) === true && is_string( $preview['token'] ?? null ) === true && $preview['token'] !== '' && Theme::stamp( $app ) === $open['stamp'] );

echo "\nE. Saving\n";

// A block with what the editor does not touch: a label, a variant, a source and a rank of its own
$fix = $working()['blocks/studio-banner/block.json'];
$meta = json_decode( $fix, true );
$meta['label'] = [ 'de_DE' => 'Etikett', 'en_US' => 'Tag' ];
$meta['rank'] = 77;
$meta['requires'] = [ 'rating' ];
$meta['source'] = [ 'theme' => 'other', 'name' => 'Other', 'version' => '2.0.0' ];
$meta['variants'] = [ 'dark' => [ 'label' => [ 'de_DE' => 'Dunkel', 'en_US' => 'Dark' ] ] ];
$put = Theme::write( $app, [ 'blocks/studio-banner/block.json' => json_encode( $meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n", 'blocks/studio-banner/variants/dark.tpl' => str_replace( 'ground="base"', 'ground="dark" look="band"', $working()['blocks/studio-banner/block.tpl'] ) ], Theme::stamp( $app ) );
check( 'the fixture is a block with a label, a rank of 77, a source and a variant', $put['problem'] === null && is_string( \Nino\Blocks::all( $app )['studio-banner']['variants']['dark']['label']['en_US'] ?? null ) === true );
[ , $list ] = blkCall( $app, 'block-list' );
check( 'a look that only the variant of a block of the theme names is a place of the look in the finder as well: the band is named by blocks/hero-band and by blocks/studio-banner, two places', ( $list['uses']['looks']['section-wrap']['band']['other'] ?? 0 ) === 2 && ( $list['uses']['looks']['section-wrap']['band']['templates'] ?? [] ) === [ 'blocks/hero-band', 'blocks/studio-banner' ] );
$treeLook = blkTree( $dir );
[ $status, $body ] = blkCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'section-wrap', 'look' => 'band' ] );
check( 'a look that blocks of the theme name is not taken away unasked: 409, the code theme-lab_used, the two blocks as the places, nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_used' && ( $body['used']['other'] ?? 0 ) === 2 && ( $body['used']['templates'] ?? [] ) === [ 'blocks/hero-band', 'blocks/studio-banner' ] && blkTree( $dir ) === $treeLook );
[ , $open ] = blkCall( $app, 'block-open', [ 'key' => 'studio-banner' ] );
$tree = $open['tree'];

// A title in the column
$fill = static function( array $nodes ) use ( &$fill ): ?array {

	foreach( $nodes as $at => $node ) {

		if( ( $node['n'] ?? '' ) === 'section-col' ) {
			$nodes[$at]['c'] = [ [ 'n' => 'section-title', 's' => '~heading', 'a' => [ 'tag' => 'h2' ], 'c' => null ] ];
			return $nodes;
		}

		if( is_array( $node['c'] ?? null ) === true && ( $inner = $fill( $node['c'] ) ) !== null ) {
			$nodes[$at]['c'] = $inner;
			return $nodes;
		}
	}

	return null;
};
$filled = $fill( $tree );
check( 'the sheet has a column to put a component in', $filled !== null );
$tree = $filled ?? $tree;
$words = [ '/template/'. $open['template']. '/studio-banner/heading' => [ 'de_DE' => 'Studio Worte', 'en_US' => 'Studio words' ] ];
$details = [ 'names' => [ 'de_DE' => 'Studio Banner', 'en_US' => 'Studio Banner' ], 'category' => 'intro', 'rank' => 77 ];
[ $status, $saved ] = blkCall( $app, 'block-save', [ 'key' => 'studio-banner', 'tree' => $tree, 'texts' => $words, 'base' => $open['stamp'], 'details' => $details ] );
check( 'the block is saved: 200, the stamp of the working theme after the write, and the sheet', $status === 200 && ( $saved['saved'] ?? false ) === true && $saved['stamp'] === Theme::stamp( $app ) && $saved['stamp'] !== $open['stamp'] );
$after = json_decode( $working()['blocks/studio-banner/block.json'] ?? '', true );
check( 'block.json keeps the label, the variants, the source and the rank it had', ( $after['label'] ?? [] ) === $meta['label'] && ( $after['variants'] ?? [] ) === $meta['variants'] && ( $after['source'] ?? [] ) === $meta['source'] && ( $after['rank'] ?? 0 ) === 77 );
check( 'the variant template is as it was and the kernel still lists the block with it', ( $working()['blocks/studio-banner/variants/dark.tpl'] ?? '' ) !== '' && isset( \Nino\Blocks::all( $app )['studio-banner']['variants']['dark'] ) === true );
check( 'the template and the words were written through Theme: the working theme has the section-title and its words in both languages, and no block of the project was made', str_contains( $working()['blocks/studio-banner/block.tpl'] ?? '', '[section-title ~heading' ) === true && ( json_decode( $working()['blocks/studio-banner/text/en_US.json'] ?? '', true )['heading'] ?? '' ) === 'Studio words'
	&& ( json_decode( $working()['blocks/studio-banner/text/de_DE.json'] ?? '', true )['heading'] ?? '' ) === 'Studio Worte' && is_dir( $dir. '/private/blocks/studio-banner' ) === false );

// A stale stamp is the conflict of the editor
$treeStale = blkTree( $dir );
[ $status, $body ] = blkCall( $app, 'block-save', [ 'key' => 'studio-banner', 'tree' => $tree, 'texts' => $words, 'base' => $open['stamp'], 'details' => $details ] );
$said['blocks_changed'] = $body['code'] ?? '';
check( 'a save on a stamp the working theme has left is 409 with the code blocks_changed, and writes nothing', $status === 409 && ( $body['code'] ?? '' ) === 'blocks_changed' && blkTree( $dir ) === $treeStale );
[ $status, $body ] = blkCall( $app, 'block-save', [ 'key' => 'studio-banner', 'tree' => $tree, 'texts' => $words, 'base' => $open['stamp'], 'details' => $details, 'force' => true ] );
check( 'the word force writes over it', $status === 200 && ( $body['saved'] ?? false ) === true );
[ $status, $body ] = blkCall( $app, 'block-save', [ 'key' => 'studio-banner', 'tree' => $tree, 'texts' => $words, 'base' => Theme::stamp( $app ) ] );
$after = json_decode( $working()['blocks/studio-banner/block.json'] ?? '', true );
check( 'a save that brings no details keeps the names, the category and the rank block.json has', $status === 200 && ( $after['rank'] ?? 0 ) === 77 && ( $after['category'] ?? '' ) === 'intro' && ( $after['name'] ?? [] ) === [ 'de_DE' => 'Studio Banner', 'en_US' => 'Studio Banner' ] );
check( 'a save of the tree keeps the features block.json requires, with the label, the variants and the source', ( $after['requires'] ?? null ) === [ 'rating' ] && ( $after['label'] ?? null ) === $meta['label'] && ( $after['variants'] ?? null ) === $meta['variants'] && ( $after['source'] ?? null ) === $meta['source'] );

// The details alone
[ $status, $body ] = blkCall( $app, 'block-save', [ 'key' => 'studio-banner', 'base' => Theme::stamp( $app ), 'details' => [ 'names' => [ 'de_DE' => 'Neu', 'en_US' => 'New' ], 'descriptions' => [ 'de_DE' => 'Eine Beschreibung', 'en_US' => 'A description' ], 'category' => 'content', 'rank' => 12 ] ] );
$after = json_decode( $working()['blocks/studio-banner/block.json'] ?? '', true );
check( 'the details alone - no tree - change the names, the descriptions, the category and the rank of block.json and leave the template, the label, the variants and the source', $status === 200 && $after['name'] === [ 'de_DE' => 'Neu', 'en_US' => 'New' ] && $after['description']['en_US'] === 'A description' && $after['category'] === 'content' && $after['rank'] === 12
	&& $after['label'] === $meta['label'] && $after['variants'] === $meta['variants'] && $after['source'] === $meta['source'] );
[ $status, $body ] = blkCall( $app, 'block-save', [ 'key' => 'studio-banner', 'base' => Theme::stamp( $app ), 'details' => [ 'names' => [ 'de_DE' => 'Hero mit Band', 'en_US' => 'New' ] ] ] );
check( 'a name another block has is refused in a save, the code theme-lab_block_name_taken', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_name_taken' );
[ $status, $body ] = blkCall( $app, 'block-save', [ 'key' => 'studio-banner', 'base' => Theme::stamp( $app ), 'details' => [ 'rank' => 1000 ] ] );
$said['theme-lab_block_rank'] = $body['code'] ?? '';
check( 'a rank outside 0 to 999 is refused: 400, theme-lab_block_rank', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_rank' );
[ $status, $body ] = blkCall( $app, 'block-save', [ 'key' => 'hero-full-nothing', 'base' => Theme::stamp( $app ), 'details' => [ 'rank' => 1 ] ] );
check( 'a key the working theme does not hold is 404 in a save', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_block_unknown' );

// A picture that was put aside for the block lands in images/
if( function_exists( 'imagecreatetruecolor' ) === false )
	echo "  note  - gd is not there: the checks about the pictures of a block are left out\n";
else {

	$image = imagecreatetruecolor( 120, 90 );
	imagefill( $image, 0, 0, (int) imagecolorallocate( $image, 200, 30, 30 ) );
	ob_start();
	imagepng( $image );
	$png = (string) ob_get_clean();

	// A block with a picture slot: the markup of a block of the basis that reads a picture, written as a block of the theme
	[ , $made ] = blkCall( $app, 'block-make', [ 'name' => 'With picture', 'category' => 'content' ] );
	$basis = NINO_FEATURES_DIR. '/Basis/blocks/split-image-text';
	$picMeta = json_decode( (string) file_get_contents( $basis. '/block.json' ), true );
	$picMeta['name'] = [ 'de_DE' => 'Mit Bild', 'en_US' => 'With picture' ];
	unset( $picMeta['variants'] );
	$files = [ 'blocks/with-picture/block.json' => json_encode( $picMeta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n", 'blocks/with-picture/block.tpl' => str_replace( 'id="split"', 'id="with-picture"', (string) file_get_contents( $basis. '/block.tpl' ) ) ];

	foreach( [ 'de_DE', 'en_US' ] as $locale )
		$files['blocks/with-picture/text/'. $locale. '.json'] = (string) file_get_contents( $basis. '/text/'. $locale. '.json' );

	$put = Theme::write( $app, $files, Theme::stamp( $app ) );
	check( 'the fixture is a block with a picture slot that the kernel takes', $put['problem'] === null && ( \Nino\Blocks::all( $app )['with-picture']['origin'] ?? '' ) === 'theme' && array_keys( \Nino\Blocks::all( $app )['with-picture']['images'] ?? [] ) !== [] );
	$slot = (string) array_key_first( \Nino\Blocks::all( $app )['with-picture']['images'] );
	[ , $open ] = blkCall( $app, 'block-open', [ 'key' => 'with-picture' ] );
	$token = Staged::put( $app, 'with-picture', $png, 'png' );
	$stampBefore = Theme::stamp( $app );
	[ $status, $body ] = blkCall( $app, 'block-save', [ 'key' => 'with-picture', 'tree' => $open['tree'], 'base' => $open['stamp'], 'own' => [ $slot => $token ] ] );
	check( 'a picture put aside for the block is the picture of its place after the save: images/'. $slot. '.png in the working theme, byte for byte', $status === 200 && ( $working()['blocks/with-picture/images/'. $slot. '.png'] ?? '' ) === $png && Theme::stamp( $app ) !== $stampBefore );
	check( 'the file that was put aside is let go of', is_file( Staged::dir( $app ). $token ) === false && Staged::holds( 'with-picture', $token ) === false );
	[ , $again ] = blkCall( $app, 'block-open', [ 'key' => 'with-picture' ] );
	[ $status, $body ] = blkCall( $app, 'block-save', [ 'key' => 'with-picture', 'tree' => $again['tree'], 'base' => $again['stamp'] ] );
	check( 'a save of the tree that brings no picture keeps the picture the place has: images/'. $slot. '.png is there byte for byte', $status === 200 && ( $working()['blocks/with-picture/images/'. $slot. '.png'] ?? '' ) === $png );
	$place = json_decode( $working()['blocks/with-picture/block.json'] ?? '', true )['images'][$slot] ?? [];
	[ , $again ] = blkCall( $app, 'block-open', [ 'key' => 'with-picture' ] );
	[ $status, $body ] = blkCall( $app, 'block-save', [ 'key' => 'with-picture', 'tree' => $again['tree'], 'base' => $again['stamp'], 'details' => [ 'images' => [ $slot => [ 'placeholder' => (string) ( $place['placeholder'] ?? '' ), 'width' => 321, 'height' => 123, 'label' => [ 'de_DE' => 'Neues Bild', 'en_US' => 'New picture' ] ] ] ] ] );
	$stored = json_decode( $working()['blocks/with-picture/block.json'] ?? '', true )['images'][$slot] ?? [];
	check( 'a label and a size of a place sent with a save of the tree are stored in block.json', $status === 200 && ( $stored['width'] ?? 0 ) === 321 && ( $stored['height'] ?? 0 ) === 123 && ( $stored['label']['en_US'] ?? '' ) === 'New picture' && ( $stored['label']['de_DE'] ?? '' ) === 'Neues Bild' );
	$token = Staged::put( $app, 'studio-banner', $png, 'png' );
	[ $status, $body ] = blkCall( $app, 'block-open', [ 'key' => 'with-picture' ] );
	[ $status, $body ] = blkCall( $app, 'block-save', [ 'key' => 'with-picture', 'tree' => $body['tree'], 'base' => $body['stamp'], 'own' => [ $slot => $token ] ] );
	$said['theme-lab_block_picture_own'] = $body['code'] ?? '';
	check( 'a picture that was put aside for another block is refused: 403, theme-lab_block_picture_own', $status === 403 && ( $body['code'] ?? '' ) === 'theme-lab_block_picture_own' );
}

echo "\nF. Renaming\n";

$app = $project();
$dir = ninoSandboxDir( $app );
blkCall( $app, 'block-make', [ 'name' => 'Rename me', 'category' => 'content' ] );
blkCall( $app, 'block-make', [ 'name' => 'Other block', 'category' => 'content' ] );
$was = $folder( 'rename-me' );
$bytes = $working()['blocks/rename-me/block.tpl'] ?? '';
[ $status, $body ] = blkCall( $app, 'block-rename', [ 'key' => 'rename-me', 'to' => 'renamed' ] );
check( 'a block that no template names is renamed: the files are under the new key with the same bytes, none is left under the old one', $status === 200 && ( $body['key'] ?? '' ) === 'renamed' && $folder( 'rename-me' ) === [] && array_map( static fn( string $path ): string => str_replace( 'blocks/renamed/', 'blocks/rename-me/', $path ), $folder( 'renamed' ) ) === $was && ( $working()['blocks/renamed/block.tpl'] ?? '' ) === $bytes );
check( 'the kernel lists the block under the new key', isset( \Nino\Blocks::all( $app )['renamed'] ) === true && isset( \Nino\Blocks::all( $app )['rename-me'] ) === false );
[ $status, $body ] = blkCall( $app, 'block-rename', [ 'key' => 'renamed', 'to' => 'other-block' ] );
check( 'a key the working theme holds is refused: 409, theme-lab_block_taken', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_taken' && $folder( 'renamed' ) !== [] );
[ $status, $body ] = blkCall( $app, 'block-rename', [ 'key' => 'renamed', 'to' => 'Not A Key' ] );
check( 'a key that is none is refused: 400, theme-lab_block_key', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_key' );
[ $status, $body ] = blkCall( $app, 'block-rename', [ 'key' => 'nothing-here', 'to' => 'somewhere' ] );
check( 'a block the working theme has no folder of is 404', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_block_unknown' );

$featureKey = 'hero-full';
$featureHeld = isset( \Nino\Blocks::all( $app )[$featureKey] ) === true;
[ $status, $body ] = blkCall( $app, 'block-rename', [ 'key' => 'renamed', 'to' => $featureKey ] );
check( 'a key only a feature holds is not taken without over: 409, theme-lab_block_hides', $featureHeld === false || ( $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_hides' && $folder( 'renamed' ) !== [] ) );
[ $status, $body ] = blkCall( $app, 'block-rename', [ 'key' => 'renamed', 'to' => $featureKey, 'over' => true ] );
check( '...and with over it is', $featureHeld === false || ( $status === 200 && $folder( $featureKey ) !== [] && $folder( 'renamed' ) === [] ) );

// A block a page names is not renamed
blkCall( $app, 'block-make', [ 'name' => 'Named one', 'category' => 'content' ] );
$source = "<!-- nino:template-name Probe -->\n[template /templates/html-header]\n[section-wrap id=\"named-one\" block=\"named-one\" ground=\"base\"]\n\t[section-row width=\"narrow\"]\n\t\t[section-col]\n\t\t\t<p>Page words</p>\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n[template /templates/html-footer]\n";
\Nino\Filesystem::putFileContent( $app, '/templates/page-probe.tpl', $source );
$app['/nino/http/routes']['GET://probe'] = [ 'uri' => '/probe', 'body' => '[template /templates/page-probe]', 'navs' => [ 'main' => 99 ] ];
\Nino\AppData::writeContentData( $app, [ '/nino/http/routes' ] );
$treeNamed = blkTree( $dir );
[ $status, $body ] = blkCall( $app, 'block-rename', [ 'key' => 'named-one', 'to' => 'named-two' ] );
$said['theme-lab_block_used'] = $body['code'] ?? '';
check( 'a block a page names is not renamed: 409, the code theme-lab_block_used, the count and the page in the answer, nothing written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_used' && ( $body['used']['pages'] ?? 0 ) === 1 && ( $body['used']['templates'] ?? [] ) === [ 'page-probe' ] && blkTree( $dir ) === $treeNamed );

echo "\nG. Removing\n";

blkCall( $app, 'block-make', [ 'name' => 'Short lived', 'category' => 'content' ] );
$idsBefore = $states();
[ $status, $body ] = blkCall( $app, 'block-remove', [ 'key' => 'short-lived' ] );
check( 'a block no template names is taken away soft: 200, no state is kept, the folder is gone', $status === 200 && ( $body['hard'] ?? null ) === false && ( $body['state'] ?? 'x' ) === '' && $folder( 'short-lived' ) === [] && $states() === $idsBefore && isset( \Nino\Blocks::all( $app )['short-lived'] ) === false );
check( 'the answer has the list and the stamp of the working theme as they are', ( $body['stamp'] ?? '' ) === Theme::stamp( $app ) && in_array( 'short-lived', array_column( $body['blocks'] ?? [], 'key' ), true ) === false );

$treeUsed = blkTree( $dir );
$idsUsed = $states();
[ $status, $body ] = blkCall( $app, 'block-remove', [ 'key' => 'named-one' ] );
check( 'a block a page names is hard: without the flag it is refused with 409 and the code theme-lab_block_used, the answer says which page, and nothing is changed - no state, no file', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_used' && ( $body['used']['pages'] ?? 0 ) === 1 && ( $body['used']['templates'] ?? [] ) === [ 'page-probe' ] && blkTree( $dir ) === $treeUsed && $states() === $idsUsed );
$page = file_get_contents( $dir. '/private/templates/page-probe.tpl' );
[ $status, $body ] = blkCall( $app, 'block-remove', [ 'key' => 'named-one', 'hard' => true ] );
$stateName = (string) ( $body['state'] ?? '' );
check( 'with the flag a state is kept first: 200, hard, the state in the answer, one more state than before, the folder is gone', $status === 200 && ( $body['hard'] ?? null ) === true && ( $body['state'] ?? '' ) !== '' && count( $states() ) === count( $idsUsed ) + 1 && in_array( $body['state'], $states(), true ) === true && $folder( 'named-one' ) === [] );
check( 'the page that names the block is as it was and still renders: 200, with its words', file_get_contents( $dir. '/private/templates/page-probe.tpl' ) === $page && ( function() use ( &$app ): bool { $answer = blkAnswer( $app, '/probe' ); return (int) ( $answer['status'] ?? 200 ) === 200 && str_contains( (string) ( $answer['body'] ?? '' ), 'Page words' ); } )() );
$kept = \Nino\Modules\Theme\States::get( $app, $stateName );
check( 'the state is named by the occasion remove-block with the key', ( $kept['occasion'] ?? '' ) === 'remove-block' && ( $kept['detail'] ?? '' ) === 'named-one' );
[ $status, $body ] = blkCall( $app, 'block-remove', [ 'key' => 'named-one', 'hard' => true ] );
check( 'a block that is gone is 404', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_block_unknown' );

// Where nobody answers what the pages name, no block is known to be unnamed
blkCall( $app, 'block-make', [ 'name' => 'Unasked', 'category' => 'content' ] );
$answerers = $app['./nino/callbacks'][Theme::USES];
unset( $app['./nino/callbacks'][Theme::USES] );
[ , $list ] = blkCall( $app, 'block-list' );
$treeNobody = blkTree( $dir );
[ $status, $body ] = blkCall( $app, 'block-remove', [ 'key' => 'unasked' ] );
check( 'where nobody answers the list says it is not known, and a block is not taken away as an unnamed one: hard, 409, theme-lab_block_used, the count 0 and no answer of the pages', ( $list['uses']['known'] ?? null ) === false && $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_used' && ( $body['params'] ?? [] ) === [ 'unasked', 0 ] && array_key_exists( 'used', $body ) === true && $body['used'] === null && blkTree( $dir ) === $treeNobody );
$app['./nino/callbacks'][Theme::USES] = $answerers;

// The tick of the maintenance mode is the right of another panel: the right of the lab does not reach it
blkCall( $app, 'block-make', [ 'name' => 'Ticked', 'category' => 'content' ] );
\Nino\Filesystem::putFileContent( $app, '/templates/page-ticked.tpl', str_replace( [ 'named-one', 'Probe' ], [ 'ticked', 'Ticked' ], $source ) );
$treeTick = blkTree( $dir );
$idsTick = $states();
[ $status, $body ] = blkCall( $app, 'block-remove', [ 'key' => 'ticked', 'hard' => true, 'maintenance' => true ] );
check( 'the tick of the maintenance mode for a hard removal needs the right of the maintenance: the right of the lab alone gets 403 not_allowed for it, the mode stays off, no state is kept and the block stays', $status === 403 && ( $body['code'] ?? '' ) === 'not_allowed' && ( $app['/nino/maintenance/status'] ?? false ) !== true && $states() === $idsTick && blkTree( $dir ) === $treeTick );

[ $status, $body ] = blkCall( $app, 'block-remove', [ 'key' => 'unasked', 'maintenance' => true ] );
check( 'the maintenance tick is for a hard change only: a block no page names is taken away soft, whatever the tick says', $status === 200 && ( $body['hard'] ?? null ) === false && array_key_exists( 'maintenance', $body ) === true && $body['maintenance'] === null );

echo "\nG2. The block of the website: renamed and taken away\n";

$app = $project();
$dir = ninoSandboxDir( $app );
$templates = $dir. '/private/templates';
$named = static function() use ( $working ): array {
	return (array) ( json_decode( $working()['theme.json'] ?? '', true )['frames'] ?? [] );
};

blkCall( $app, 'block-make', [ 'name' => 'Top strip', 'category' => 'header', 'side' => 'header' ] );
blkCall( $app, 'block-make', [ 'name' => 'Bottom strip', 'category' => 'footer', 'side' => 'footer' ] );
blkCall( $app, 'variant-standard', [ 'key' => 'top-strip', 'variant' => '', 'locale' => 'de_DE', 'stamp' => Theme::stamp( $app ) ] );
check( 'the block that is the header of the website is named by theme.json', $named()['header'] === 'top-strip' && ThemeLab::frames( $app )['header']['block'] === 'top-strip' && ThemeLab::frames( $app )['header']['found'] === true );
$ids = $states();
[ $status, $body ] = blkCall( $app, 'block-rename', [ 'key' => 'top-strip', 'to' => 'top-bar' ] );
check( 'a block that is the header of the website is renamed soft and the website follows in the same write: theme.json names the new key, the template of the header is the source of the block, no state is kept', $status === 200 && $named()['header'] === 'top-bar' && $named()['footer'] === 'start-footer'
	&& (string) file_get_contents( $templates. '/frame-header.tpl' ) === ( $working()['blocks/top-bar/block.tpl'] ?? null ) && $states() === $ids && ( $body['frames']['header']['block'] ?? '' ) === 'top-bar' && ( $body['frames']['header']['found'] ?? null ) === true );
[ $status, $body ] = blkCall( $app, 'block-rename', [ 'key' => 'bottom-strip', 'to' => 'bottom-bar' ] );
check( 'a block that is not named by theme.json leaves it as it is', $status === 200 && $named() === [ 'header' => 'top-bar', 'footer' => 'start-footer' ] );

// The footer the project wrote: the standard form of a footer block is asked for first
file_put_contents( $templates. '/frame-footer.tpl', '<footer>Meiner</footer>' );
$mapFile = $dir. '/private/data/theme/live/frames.php';
$map = (array) include $mapFile;
$map['files'] = array_values( array_diff( $map['files'], [ 'frame-footer.tpl' ] ) );
file_put_contents( $mapFile, '<?php return '. var_export( $map, true ). ';' );
$tree = blkTree( $dir );
[ $status, $body ] = blkCall( $app, 'variant-standard', [ 'key' => 'bottom-bar', 'variant' => '', 'stamp' => Theme::stamp( $app ) ] );
$said['theme-lab_block_frame_foreign'] = $body['code'] ?? '';
check( 'where the footer is the project\'s own the standard form of a footer block is refused until it is confirmed: 409, theme-lab_block_frame_foreign, nothing written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_frame_foreign' && blkTree( $dir ) === $tree && ThemeLab::frames( $app )['footer']['foreign'] === true );
check( 'the block of the footer that theme.json names is not the website\'s: the footer is the project\'s - the lab says so, and the file stays through a rename of the block it names', ( function() use ( &$app, $named, $templates ): bool {

	[ $status ] = blkCall( $app, 'block-rename', [ 'key' => 'start-footer', 'to' => 'start-foot' ] );

	return $status === 200 && $named()['footer'] === 'start-foot' && (string) file_get_contents( $templates. '/frame-footer.tpl' ) === '<footer>Meiner</footer>' && ThemeLab::frames( $app )['footer']['foreign'] === true;
} )() );

// Taking it away: the website has none after it, so the change is hard - refused until the request says it knows, then a state first
$ids = $states();
$tree = blkTree( $dir );
[ $status, $body ] = blkCall( $app, 'block-remove', [ 'key' => 'top-bar' ] );
$said['theme-lab_block_frame'] = $body['code'] ?? '';
check( 'a block that is the header of the website and no page chooses is refused without the word hard: 409, theme-lab_block_frame with the key, no count of templates as the reason, nothing written, no state', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_frame' && ( $body['params'] ?? [] ) === [ 'top-bar' ]
	&& blkTree( $dir ) === $tree && $states() === $ids && $named()['header'] === 'top-bar' );
[ $status, $body ] = blkCall( $app, 'block-unlisted', [ 'key' => 'top-bar', 'unlisted' => true ] );
$said['theme-lab_block_unlisted_side'] = $body['code'] ?? '';
check( 'a block of the header is not hidden: 409, theme-lab_block_unlisted_side at the key, nothing written, no state', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_unlisted_side' && ( $body['field'] ?? '' ) === 'key' && blkTree( $dir ) === $tree && $states() === $ids );
[ $status, $body ] = blkCall( $app, 'block-remove', [ 'key' => 'top-bar', 'hard' => true ] );
check( 'with the word hard a state is kept first and theme.json names no header in the same change: the footer stays, the template of the header is gone, the lab says the website has none', $status === 200 && ( $body['hard'] ?? null ) === true && ( $body['state'] ?? '' ) !== '' && count( $states() ) === count( $ids ) + 1
	&& array_key_exists( 'header', $named() ) === false && $named()['footer'] === 'start-foot' && is_file( $templates. '/frame-header.tpl' ) === false
	&& ( $body['frames']['header'] ?? [] ) === [ 'block' => '', 'found' => false, 'form' => '', 'foreign' => false ] && ThemeLab::frames( $app )['header']['block'] === '' );

// A block that pages choose forms of by their words is hard
blkCall( $app, 'block-make', [ 'name' => 'Wide strip', 'category' => 'header', 'side' => 'header' ] );
blkCall( $app, 'variant-standard', [ 'key' => 'wide-strip', 'variant' => '', 'stamp' => Theme::stamp( $app ) ] );
$word = '';
foreach( \Nino\Modules\Theme\Frames::map( $app )['header']['words'] as $found => $form )
	if( $form['block'] === 'wide-strip' )
		$word = (string) $found;

$wordsOn = true;
\Nino\Callbacks::registerCallback( $app, Theme::USES, static function( array &$appData, mixed &$answer = null ) use ( &$wordsOn, &$word ): array {

	$answer = is_array( $answer ) === true ? $answer : [];

	return $wordsOn === false ? $answer : array_replace( $answer, [ 'words' => [ 'header' => [ $word => [ 'pages' => 4 ] ] ] ] );
} );
$tree = blkTree( $dir );
[ $status, $body ] = blkCall( $app, 'block-remove', [ 'key' => 'wide-strip' ] );
check( 'a block of which pages choose a form by its word is hard: 409, theme-lab_block_used with the number of the pages, nothing written', $word !== '' && $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_used' && ( $body['params'] ?? [] ) === [ 'wide-strip', 4 ] && ( $body['used']['words'] ?? 0 ) === 4 && blkTree( $dir ) === $tree );
[ $status, $body ] = blkCall( $app, 'block-remove', [ 'key' => 'wide-strip', 'hard' => true ] );
check( 'with the word a state is kept first and theme.json stops naming the block in the same change', $status === 200 && ( $body['hard'] ?? null ) === true && ( $body['state'] ?? '' ) !== '' && array_key_exists( 'header', $named() ) === false && is_file( $templates. '/frame-header.tpl' ) === false );
$wordsOn = false;

echo "\nG3. Ordering the blocks of a place\n";

$app = $project();
$dir = ninoSandboxDir( $app );
$rankOf = static function( string $key ) use ( $working ): mixed {
	return ( json_decode( $working()['blocks/'. $key. '/block.json'] ?? '', true ) ?? [] )['rank'] ?? null;
};
$keysOf = static function( array $list, string $side ): array {
	return array_values( array_column( array_filter( $list, static fn( array $block ): bool => $block['side'] === $side ), 'key' ) );
};
$pageFrames = static function() use ( &$app ): array {

	ninoUser( $app, 'keeper@example.com', [ '/*' ] );
	[ , $offer ] = ninoCall( $app, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'template' => 'page-home', 'locale' => 'de_DE' ], 'builder/pageframes' );
	ninoUser( $app, 'maker@example.com', [ ThemeLab::PERM ] );

	return array_values( array_filter( $offer['sides']['header']['options'] ?? [], static fn( string $word ): bool => in_array( $word, [ 'default', 'none' ], true ) === false ) );
};

foreach( [ 'Alpha head', 'Zeta head' ] as $name )
	blkCall( $app, 'block-make', [ 'name' => $name, 'side' => 'header' ] );

blkCall( $app, 'block-make', [ 'name' => 'Second foot', 'side' => 'footer' ] );
[ , $list ] = blkCall( $app, 'block-list' );
check( 'the fixture has three blocks of the header - the delivered one has rank 10, the two made ones the rank of a block of the own, 900 - and two of the footer, in the order of the kernel: by rank, then by key',
	$keysOf( $list['blocks'], 'header' ) === [ 'start-header', 'alpha-head', 'zeta-head' ] && $rankOf( 'start-header' ) === 10 && $rankOf( 'alpha-head' ) === 900 && $rankOf( 'zeta-head' ) === 900
	&& $keysOf( $list['blocks'], 'footer' ) === [ 'start-footer', 'second-foot' ] );

$words = $pageFrames();
check( 'the dialog of a page of the Builder offers the forms of the header in that order as well', $words === [ 'start-header', 'alpha-head', 'zeta-head' ] );

$before = blkTree( $dir );
$footerBefore = [ $working()['blocks/start-footer/block.json'], $working()['blocks/second-foot/block.json'], $working()['blocks/hero-band/block.json'] ];
$stamp = Theme::stamp( $app );
[ $status, $body ] = blkCall( $app, 'block-order', [ 'place' => 'header', 'order' => [ 'zeta-head', 'alpha-head', 'start-header' ], 'stamp' => $stamp ] );
check( 'the order of the header is written: 200, the place and the order in the answer, and the rank of each block is 10, 20, 30 in that order', $status === 200 && ( $body['place'] ?? '' ) === 'header' && ( $body['order'] ?? [] ) === [ 'zeta-head', 'alpha-head', 'start-header' ]
	&& $rankOf( 'zeta-head' ) === 10 && $rankOf( 'alpha-head' ) === 20 && $rankOf( 'start-header' ) === 30 );
check( 'the answer carries the screen as every write does: the new stamp and the list in the new order', ( $body['stamp'] ?? '' ) === Theme::stamp( $app ) && $body['stamp'] !== $stamp && $keysOf( $body['blocks'] ?? [], 'header' ) === [ 'zeta-head', 'alpha-head', 'start-header' ] );
\Nino\Blocks::forget( $app );
check( 'the kernel lists the blocks of the header in that order, and the dialog of a page of the Builder offers its forms in it: rank orders both', array_keys( array_filter( \Nino\Blocks::all( $app ), static fn( array $block ): bool => $block['side'] === 'header' && $block['origin'] === 'theme' ) ) === [ 'zeta-head', 'alpha-head', 'start-header' ]
	&& $pageFrames() === [ 'zeta-head', 'alpha-head', 'start-header' ] );
check( 'only the header was written: the blocks of the footer and of the page are as they were, byte for byte, and no state was kept - the change is soft', [ $working()['blocks/start-footer/block.json'], $working()['blocks/second-foot/block.json'], $working()['blocks/hero-band/block.json'] ] === $footerBefore && $states() === [] );

$tree = blkTree( $dir );
$stamp = Theme::stamp( $app );
[ $status, $body ] = blkCall( $app, 'block-order', [ 'place' => 'header', 'order' => [ 'zeta-head', 'alpha-head', 'start-header' ], 'stamp' => $stamp ] );
check( 'the order a second time is 200 and writes nothing: no file of the project changed, the stamp is the same', $status === 200 && blkTree( $dir ) === $tree && Theme::stamp( $app ) === $stamp );

[ $status, $body ] = blkCall( $app, 'block-order', [ 'place' => 'footer', 'order' => [ 'second-foot', 'start-footer' ], 'stamp' => Theme::stamp( $app ) ] );
check( 'the footer is ordered the same way, and the header keeps the order it has', $status === 200 && $rankOf( 'second-foot' ) === 10 && $rankOf( 'start-footer' ) === 20 && $keysOf( $body['blocks'] ?? [], 'footer' ) === [ 'second-foot', 'start-footer' ]
	&& $rankOf( 'zeta-head' ) === 10 && $rankOf( 'alpha-head' ) === 20 && $rankOf( 'start-header' ) === 30 );

// A rank that is not a multiple of ten and one that is the same as another one's: the order is what is written
foreach( [ 'zeta-head' => 7, 'alpha-head' => 7, 'start-header' => 7 ] as $key => $rank )
	Theme::write( $app, [ 'blocks/'. $key. '/block.json' => (string) json_encode( [ 'rank' => $rank ] + (array) json_decode( $working()['blocks/'. $key. '/block.json'], true ) ) ], Theme::stamp( $app ) );

[ $status ] = blkCall( $app, 'block-order', [ 'place' => 'header', 'order' => [ 'start-header', 'zeta-head', 'alpha-head' ], 'stamp' => Theme::stamp( $app ) ] );
check( 'where the blocks had the same rank the order is written for all of them, none left with the old one', $status === 200 && [ $rankOf( 'start-header' ), $rankOf( 'zeta-head' ), $rankOf( 'alpha-head' ) ] === [ 10, 20, 30 ] );

// What is refused: nothing is written, 400, the code and the field
$tree = blkTree( $dir );
$refusals = [
	'a block left out'												=> [ 'header', [ 'start-header', 'zeta-head' ], 'order' ],
	'a block twice'														=> [ 'header', [ 'start-header', 'zeta-head', 'zeta-head' ], 'order' ],
	'a block twice for another'								=> [ 'header', [ 'start-header', 'zeta-head', 'start-header' ], 'order' ],
	'a block of the footer'										=> [ 'header', [ 'start-header', 'zeta-head', 'alpha-head', 'start-footer' ], 'order' ],
	'a block of the footer for one of the header'	=> [ 'header', [ 'start-header', 'zeta-head', 'start-footer' ], 'order' ],
	'a block of the page'											=> [ 'header', [ 'start-header', 'zeta-head', 'hero-band' ], 'order' ],
	'a key that is none'											=> [ 'header', [ 'start-header', 'zeta-head', 'nothing' ], 'order' ],
	'a path'																	=> [ 'header', [ 'start-header', 'zeta-head', '../start-footer' ], 'order' ],
	'the blocks of the other place'						=> [ 'header', [ 'start-footer', 'second-foot' ], 'order' ],
	'no blocks'																=> [ 'header', [], 'order' ],
	'a text for the list'											=> [ 'header', 'start-header', 'order' ],
	'a list that holds no keys'								=> [ 'header', [ 1, 2, 3 ], 'order' ],
	'a place that is the page'								=> [ 'page', [ 'hero-band' ], 'place' ],
	'a place that is none'										=> [ '', [ 'start-header', 'zeta-head', 'alpha-head' ], 'place' ],
	'a place that is a path'									=> [ '../header', [ 'start-header', 'zeta-head', 'alpha-head' ], 'place' ],
];
$refused = [];

foreach( $refusals as $label => [ $place, $order, $field ] ) {
	[ $status, $body ] = blkCall( $app, 'block-order', [ 'place' => $place, 'order' => $order ] );
	$refused[$label] = $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_order' && ( $body['field'] ?? '' ) === $field;
	$said['theme-lab_block_order'] = $body['code'] ?? '';
}

check( 'a list that leaves a block of the place out, names one twice, one of another place or none, is no list, and a place that is no header or footer is none: 400, theme-lab_block_order, the field, for each', array_filter( $refused ) === $refused );
ninoWarnings();
[ $status, $body ] = blkCall( $app, 'block-order', [ 'place' => 'header', 'order' => [ [ 'start-header' ], 'zeta-head', 'alpha-head' ] ] );
check( 'a list that holds something that is no key is 400 with no warning', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_order' && ninoWarnings() === [] );
check( '...and nothing was written for any of them', blkTree( $dir ) === $tree && [ $rankOf( 'start-header' ), $rankOf( 'zeta-head' ), $rankOf( 'alpha-head' ) ] === [ 10, 20, 30 ] );

// A place has at most 99 blocks in an order: the rank of the hundredth would be 1000
$many = [ 'start-header', 'zeta-head', 'alpha-head' ];

for( $i = 0; count( $many ) < 100; $i++ ) {
	[ $made ] = blkCall( $app, 'block-make', [ 'name' => 'Many head '. chr( 97 + intdiv( $i, 26 ) ). chr( 97 + $i % 26 ), 'side' => 'header' ] );
	$made === 200 && $many[] = 'many-head-'. chr( 97 + intdiv( $i, 26 ) ). chr( 97 + $i % 26 );
}

$tree = blkTree( $dir );
[ $status, $body ] = blkCall( $app, 'block-order', [ 'place' => 'header', 'order' => $many ] );
$said['theme-lab_block_order_most'] = $body['code'] ?? '';
check( 'a place of 100 blocks cannot be ordered: 400, theme-lab_block_order_most, nothing written', count( $many ) === 100 && $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_order_most' && blkTree( $dir ) === $tree );
blkCall( $app, 'block-remove', [ 'key' => array_pop( $many ) ] );
[ $status ] = blkCall( $app, 'block-order', [ 'place' => 'header', 'order' => $many ] );
check( 'a place of 99 can: the last rank is 990', $status === 200 && $rankOf( $many[98] ) === 990 );
$tree = blkTree( $dir );

[ $status, $body ] = blkCall( $app, 'block-order', [ 'place' => 'header', 'order' => [ 'alpha-head', 'zeta-head', 'start-header' ], 'stamp' => 'f00f' ] );
check( 'on a stamp the working theme has left it is 409, theme-lab_changed, and nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_changed' && blkTree( $dir ) === $tree );

echo "\nH. The right\n";

blkCall( $app, 'block-make', [ 'name' => 'Guarded', 'category' => 'content' ] );
$treeRight = blkTree( $dir );
$stamp = Theme::stamp( $app );

foreach( [ 'the right of Theme alone' => [ Theme::PERM ], 'no right' => [] ] as $label => $perms ) {

	ninoUser( $app, 'other-'. md5( $label ). '@example.com', $perms );
	$denied = [];

	foreach( [ 'block-list' => [], 'block-make' => [ 'name' => 'Intruder', 'category' => 'content', 'stamp' => $stamp ], 'block-open' => [ 'key' => 'guarded' ], 'block-preview' => [ 'key' => 'guarded', 'stamp' => $stamp ], 'block-save' => [ 'key' => 'guarded', 'base' => $stamp, 'details' => [ 'rank' => 1 ] ],
		'block-offer' => [ 'tree' => [] ], 'block-notation' => [ 'tree' => [] ], 'block-keys' => [ 'tree' => [] ], 'block-rename' => [ 'key' => 'guarded', 'to' => 'moved', 'stamp' => $stamp ], 'block-remove' => [ 'key' => 'guarded', 'stamp' => $stamp, 'hard' => true ],
		'block-order' => [ 'place' => 'header', 'order' => [ 'start-header' ], 'stamp' => $stamp ], 'block-unlisted' => [ 'key' => 'guarded', 'unlisted' => true, 'stamp' => $stamp ] ] as $action => $data ) {
		[ $status, $body ] = blkCall( $app, $action, $data );
		$denied[$action] = $status === 403 && ( $body['code'] ?? '' ) === 'not_allowed';
	}

	check( 'with '. $label. ' every action of the area is refused with 403 and writes nothing, no draft among it', array_filter( $denied ) === $denied && count( $denied ) === 12 && blkTree( $dir ) === $treeRight && is_dir( $dir. '/private/data/.preview' ) === false );
}

ninoUser( $app, 'maker@example.com', [ ThemeLab::PERM ] );
$stale = 'f00f';

foreach( [ 'block-make' => [ 'name' => 'Stale one', 'category' => 'content' ], 'block-unlisted' => [ 'key' => 'guarded', 'unlisted' => true ], 'block-rename' => [ 'key' => 'guarded', 'to' => 'moved' ], 'block-remove' => [ 'key' => 'guarded', 'hard' => true ], 'block-order' => [ 'place' => 'header', 'order' => [ 'start-header' ] ] ] as $action => $data ) {
	[ $status, $body ] = blkCall( $app, $action, $data + [ 'stamp' => $stale ] );
	$said['theme-lab_changed'] = $body['code'] ?? '';
	check( 'on a stamp the working theme has left '. $action. ' is 409 with the code theme-lab_changed and writes nothing', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_changed' && blkTree( $dir ) === $treeRight );
}

echo "\nI. The words\n";

$codes = array_values( array_unique( array_filter( $said ) ) );
sort( $codes );
$own = array_values( array_filter( $codes, static fn( string $code ): bool => str_starts_with( $code, 'theme-lab_block_' ) === true || $code === 'blocks_changed' ) );
$more = [ 'theme-lab_block_invalid', 'theme-lab_block_shell', 'theme-lab_block_tree', 'theme-lab_block_refused', 'theme-lab_block_preview', 'theme-lab_block_description', 'theme-lab_block_picture_label', 'theme-lab_block_picture_place', 'theme-lab_block_picture_name', 'theme-lab_block_place_twice', 'theme-lab_block_place', 'theme-lab_block_forms', 'theme-lab_block_requires_most' ];
$expected = $own;

foreach( $more as $code )
	$expected[] = $code;

sort( $expected );
$inWords = [];

foreach( [ 'en_US', 'de_DE' ] as $locale ) {

	$has = array_values( array_filter( array_keys( $sentences[$locale] ), static fn( string $key ): bool => ( str_starts_with( $key, '[[/_admin/error/theme-lab_block_' ) === true && str_starts_with( $key, '[[/_admin/error/theme-lab_block_variant_' ) === false ) || $key === '[[/_admin/error/blocks_changed]]' ) );
	$has = array_map( static fn( string $key ): string => substr( $key, strlen( '[[/_admin/error/' ), -2 ), $has );
	sort( $has );
	$inWords[$locale] = $has;
	check( 'the words of '. $locale. ' have a sentence for each code of the area, the ones this run got and the ones that need a sheet or a picture to be got, and for no other', $has === array_values( array_unique( $expected ) ) );
}

check( 'every sentence is a text in both languages, and a sentence with a parameter has the same number of them in both', ( function() use ( $sentences, $inWords ): bool {

	foreach( $inWords['en_US'] as $code ) {

		$key = '[[/_admin/error/'. $code. ']]';

		if( is_string( $sentences['en_US'][$key] ?? null ) === false || is_string( $sentences['de_DE'][$key] ?? null ) === false || $sentences['en_US'][$key] === '' || $sentences['de_DE'][$key] === '' || preg_match_all( '/%[sd]/', $sentences['en_US'][$key] ) !== preg_match_all( '/%[sd]/', $sentences['de_DE'][$key] ) )
			return false;
	}

	return true;
} )() );

ninoDone( $app );

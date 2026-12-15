<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-variants-smoke.php		Contract test for the variants of a block in the panel of the lab: making, ordering, renaming and removing them, and the sheet each template of a block is in the editor of the
 *												Builder, through the real actions of the panel and real requests of the website
 *
 *												A. the actions, their lines in the activity log and the words of every refusal in both languages
 *												B. making: empty and as a copy of block.tpl or of a variant, the key of the label, the label of block.tpl the first variant asks for, the ninth refused, a taken key refused, a block of
 *												   a header with a template of a header, nothing written for a refusal
 *												C. the order: it is the order of block.json, and a list that is none of the block's variants is refused
 *												D. renaming: the label of a variant that a page carries, the key of one that none does; block.tpl has a label and no key
 *												E. one sheet for each template: each opens with its own tree and saves its own file; a text that two templates read has one value; saving one template keeps the texts and the
 *												   pictures that only another template reads; what no template reads goes; the union of the block is held to the kernel's limits; a template with two roots or of another side
 *												   is no sheet; a template that needs a feature that is off is greyed and no sheet
 *												F. removing: unused is soft and takes the texts and pictures only it read, used is hard - refused without the flag, with it a state is kept first, the files and the entry are gone,
 *												   the pages stay and draw, the block bar of the Builder says the variant is none of the block's -, where nobody answers it is hard, the last variant takes the label with it
 *												F3. the standard form of a block of the header or the footer is the header or the footer of the website: theme.json and the template are written in the same request, a template
 *												   of the project's own is replaced only with the word of the one who asks and after a backup, a block of a page leaves the website alone, pages that choose a form by its word
 *												   keep it from being renamed or taken away soft
 *												G. the right: every action asks for it and writes nothing without it; a stale stamp is 409 for each
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-variants-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-variants-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;

/** The files of a folder, relative path => md5; what the kernel keeps on its own - the hidden folders (locks, logs, sessions) and the register - is left out */
function varTree( string $base ): array {

	$tree = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && preg_match( '~/\\.|^/private/config\\.php$|^/private/data/cache/~', substr( $file->getPathname(), strlen( $base ) ) ) !== 1 )
			$tree[substr( $file->getPathname(), strlen( $base ) )] = md5_file( $file->getPathname() );

	ksort( $tree );

	return $tree;
}

/** The next request: the register is read anew and the modules start */
function varRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/**
 *	What the kernel kept of the blocks is dropped after a write that the test makes itself (the actions of the panel do that for theirs): the kernel takes a file for the one it read where its
 *	second and its size are the same, and a run is fast enough for two writes to fall into one second
 */
function varFresh( array &$appData ): void {

	@unlink( \Nino\Filesystem::path( $appData, \Nino\Blocks::CACHE ) );
	\Nino\Blocks::forget( $appData );
}

/** One action of the panel, as the workbench sends it: the language of the session, and the stamp of the working theme where the action writes and the request names none */
function varCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => 'de_DE' ];

	if( in_array( $action, [ 'block-make', 'variant-make', 'variant-rename', 'variant-order', 'variant-standard', 'variant-hidden', 'variant-remove', 'block-unlisted' ], true ) === true )
		$data += [ 'stamp' => Theme::stamp( $appData ) ];

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, 'theme-lab/'. $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** The whole answer to a request of a visitor of the website */
function varAnswer( array &$appData, string $uri ): array {

	$request = [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1' ];
	\Nino\Http::request( $appData, $request );
	\Nino\Http::response( $appData, $request );
	\Nino\Html::response( $appData, $request );

	return $request['/nino/http/response'];
}

/** A picture of a colour, as the bytes of a png */
function varPicture( int $red ): string {

	$image = imagecreatetruecolor( 120, 90 );
	imagefill( $image, 0, 0, (int) imagecolorallocate( $image, $red, 30, 30 ) );
	ob_start();
	imagepng( $image );

	return (string) ob_get_clean();
}

/** The text of a template of the block "Preise": three columns, each with a title and a text, an intro and the words and pictures the template is given */
function varTemplate( array $reads ): string {

	$out = "[section-wrap id=\"preise\" ground=\"base\"]\n\t[section-row gap=\"3\"]\n\t\t[section-col]\n";

	foreach( $reads['texts'] as $name )
		$out .= "\t\t\t[text ~". $name. "]\n";

	foreach( $reads['images'] as $name )
		$out .= "\t\t\t[image ~". $name. " ratio=\"4-3\" alt=\"~alt-". $name. "\"]\n";

	return $out. "\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n";
}

/** The node of a tree that holds the source $word, found anywhere below; the tree without it where $drop is true */
function varFind( array $nodes, string $word ): ?array {

	foreach( $nodes as $node )
		if( is_array( $node ) === true && isset( $node['n'] ) === true ) {

			if( ( $node['s'] ?? '' ) === $word )
				return $node;

			if( is_array( $node['c'] ?? null ) === true && ( $found = varFind( $node['c'], $word ) ) !== null )
				return $found;
		}

	return null;
}

function varDrop( array $nodes, string $word ): array {

	$out = [];

	foreach( $nodes as $node ) {

		if( is_array( $node ) === true && isset( $node['n'] ) === true && ( $node['s'] ?? '' ) === $word )
			continue;

		if( is_array( $node ) === true && is_array( $node['c'] ?? null ) === true )
			$node['c'] = varDrop( $node['c'], $word );

		// Two texts in a row are one text in a tree
		if( isset( $node['t'] ) === true && $out !== [] && isset( $out[count( $out ) - 1]['t'] ) === true )
			$out[count( $out ) - 1]['t'] .= $node['t'];
		else
			$out[] = $node;
	}

	return $out;
}

/** The tree with a text called $word added to the column of the template, after its last call */
function varAdd( array $nodes, string $word, array $call = [] ): array {

	foreach( $nodes as $index => $node )
		if( is_array( $node ) === true && isset( $node['n'] ) === true && is_array( $node['c'] ?? null ) === true ) {

			if( $node['n'] === 'section-col' ) {

				$tail = array_pop( $node['c'] );
				$node['c'][] = [ 't' => "\n\t\t\t" ];
				$node['c'][] = $call === [] ? [ 'n' => 'text', 's' => $word, 'a' => [], 'c' => null ] : [ 'n' => 'image', 's' => $word, 'a' => $call, 'c' => null ];
				$node['c'][] = $tail;
			}
			else
				$node['c'] = varAdd( $node['c'], $word, $call );

			$nodes[$index] = $node;
		}

	return $nodes;
}

$project = static function(): array {

	$appData = ninoSandbox( 'theme-lab-variants' );
	$dir = ninoSandboxDir( $appData );

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

	foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] as $key )
		if( \Nino\Features::activate( $appData, $key ) !== true )
			throw new \RuntimeException( 'cannot switch on '. $key );

	varRestart( $appData );
	ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

	return $appData;
};

/** The block "Preise" of the fixture: block.tpl, "Drei" with three texts and a picture; "vier" reads a fourth text and no picture, "drei-eins" an extra text and a picture of its own */
$fixture = static function( array &$app, bool $pictures = true ): array {

	$names = [ 'de_DE' => 'Preise', 'en_US' => 'Prices' ];
	$meta = [ 'name' => $names, 'description' => $names, 'category' => 'offer', 'rank' => 20,
		'images' => [
			'picture' => [ 'placeholder' => '/nino/placeholder/landscape', 'width' => 1200, 'height' => 900, 'label' => [ 'de_DE' => 'Bild', 'en_US' => 'Picture' ] ],
			'side' => [ 'placeholder' => '/nino/placeholder/landscape', 'width' => 600, 'height' => 400, 'label' => [ 'de_DE' => 'Seitenbild', 'en_US' => 'Side picture' ] ],
		],
		'label' => [ 'de_DE' => 'Drei', 'en_US' => 'Three' ],
		'variants' => [ 'vier' => [ 'label' => [ 'de_DE' => 'Vier', 'en_US' => 'Four' ] ], 'drei-eins' => [ 'label' => [ 'de_DE' => 'Drei plus eins', 'en_US' => 'Three plus one' ] ] ],
	];
	$words = [ 'intro' => 'Intro', 'one' => 'One', 'two' => 'Two', 'three' => 'Three', 'four' => 'Four', 'extra' => 'Extra', 'alt-picture' => 'A picture', 'alt-side' => 'A side picture' ];
	$flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
	$files = [
		'blocks/preise/block.json' => json_encode( $meta, $flags ). "\n",
		'blocks/preise/block.tpl' => varTemplate( [ 'texts' => [ 'intro', 'one', 'two', 'three' ], 'images' => [ 'picture' ] ] ),
		'blocks/preise/variants/vier.tpl' => varTemplate( [ 'texts' => [ 'intro', 'one', 'two', 'three', 'four' ], 'images' => [] ] ),
		'blocks/preise/variants/drei-eins.tpl' => varTemplate( [ 'texts' => [ 'intro', 'one', 'two', 'three', 'extra' ], 'images' => [ 'side' ] ] ),
	];

	foreach( [ 'de_DE', 'en_US' ] as $locale )
		$files['blocks/preise/text/'. $locale. '.json'] = json_encode( array_map( static fn( string $text ): string => $text. ( $locale === 'de_DE' ? ' de' : '' ), $words ), $flags ). "\n";

	if( $pictures === true ) {
		$files['blocks/preise/images/picture.png'] = varPicture( 200 );
		$files['blocks/preise/images/side.png'] = varPicture( 20 );
	}

	return Theme::write( $app, $files, Theme::stamp( $app ) );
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
$meta = static function( string $key ) use ( $working ): array {
	return (array) json_decode( $working()['blocks/'. $key. '/block.json'] ?? '', true );
};
$folder = static function( string $key ) use ( $working ): array {
	return array_keys( array_filter( $working(), static fn( string $path ): bool => str_starts_with( $path, 'blocks/'. $key. '/' ), ARRAY_FILTER_USE_KEY ) );
};
$variantActions = array_values( array_filter( array_keys( \Nino\Modules\ThemeLab\Admin::actions() ), static fn( string $action ): bool => str_starts_with( $action, 'theme-lab/variant-' ) === true ) );
check( 'the panel has the six actions of the variants, each a call of the class Block', $variantActions === [ 'theme-lab/variant-make', 'theme-lab/variant-rename', 'theme-lab/variant-order', 'theme-lab/variant-standard', 'theme-lab/variant-hidden', 'theme-lab/variant-remove' ] );
check( 'the activity log has a line for each, with the key of the block and the variant where the request names it', str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/variant-make', [ 'key' => 'preise', 'label' => 'Vier Spalten' ] ), 'vier-spalten' ) === true
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/variant-rename', [ 'key' => 'preise', 'variant' => 'vier' ] ), 'preise' ) === true
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/variant-order', [ 'key' => 'preise' ] ), 'preise' ) === true
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/variant-standard', [ 'key' => 'preise', 'variant' => 'vier' ] ), 'vier' ) === true
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/variant-hidden', [ 'key' => 'preise', 'variant' => 'vier', 'hidden' => true ] ), 'Hide' ) === true
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/variant-remove', [ 'key' => 'preise', 'variant' => 'vier' ] ), 'vier' ) === true );
check( 'the activity log has a line for hiding and for showing a block, with its key', str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/block-unlisted', [ 'key' => 'preise', 'unlisted' => true ] ), 'Hide block "preise"' ) === true
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/block-unlisted', [ 'key' => 'preise', 'unlisted' => false ] ), 'Show block "preise"' ) === true );

// The panel sends the language with each of them: a request without it is refused, and nothing is written
$tree = varTree( $dir );
foreach( [ 'variant-make' => [ 'key' => 'preise', 'label' => 'Quiet' ], 'variant-rename' => [ 'key' => 'preise', 'variant' => '', 'label' => 'Quiet' ], 'variant-order' => [ 'key' => 'preise', 'order' => [] ], 'variant-standard' => [ 'key' => 'preise', 'variant' => 'vier' ], 'variant-hidden' => [ 'key' => 'preise', 'variant' => 'vier', 'hidden' => true ], 'variant-remove' => [ 'key' => 'preise', 'variant' => 'vier', 'hard' => true ], 'block-unlisted' => [ 'key' => 'preise', 'unlisted' => true ] ] as $action => $data ) {
	[ $status, $body ] = ninoCall( $app, [ \Nino\Admin\Admin::class, 'handlePost' ], $data + [ 'stamp' => Theme::stamp( $app ) ], 'theme-lab/'. $action );
	check( $action. ' without the language of the request is refused: 400, theme-lab_block_language, nothing written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_language' && varTree( $dir ) === $tree );
}

echo "\nB. Making\n";

$app = $project();
$dir = ninoSandboxDir( $app );
varCall( $app, 'block-make', [ 'name' => 'Preise', 'category' => 'offer' ] );
$tree = varTree( $dir );
[ $status, $body ] = varCall( $app, 'variant-make', [ 'key' => 'preise', 'label' => 'Vier Spalten' ] );
$said['theme-lab_block_variant_label'] = '';
check( 'the first variant of a block asks for the label of block.tpl: without it 400, the code theme-lab_block_variant_label at the field form, and nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_label' && ( $body['field'] ?? '' ) === 'form' && varTree( $dir ) === $tree );
$said['theme-lab_block_variant_label'] = $body['code'] ?? '';
$stampBefore = Theme::stamp( $app );
[ $status, $body ] = varCall( $app, 'variant-make', [ 'key' => 'preise', 'label' => 'Vier Spalten', 'form' => 'Drei Spalten' ] );
check( 'a variant is made empty: 200, the key of the label, the file variants/<key>.tpl with a root of the side of the block, a row and a column - and the kernel lists the block with it', $status === 200 && ( $body['variant'] ?? '' ) === 'vier-spalten'
	&& str_starts_with( $working()['blocks/preise/variants/vier-spalten.tpl'] ?? '', '[section-wrap id="preise"' ) === true && array_keys( \Nino\Blocks::all( $app )['preise']['variants'] ?? [] ) === [ 'vier-spalten' ] );
check( 'block.json has the label of block.tpl and the variant with its label in each language, and nothing else of it changed', ( $meta( 'preise' )['label'] ?? [] ) === [ 'de_DE' => 'Drei Spalten', 'en_US' => 'Drei Spalten' ] && ( $meta( 'preise' )['variants']['vier-spalten']['label'] ?? [] ) === [ 'de_DE' => 'Vier Spalten', 'en_US' => 'Vier Spalten' ]
	&& ( $meta( 'preise' )['category'] ?? '' ) === 'offer' && ( $meta( 'preise' )['name'] ?? [] ) === [ 'de_DE' => 'Preise', 'en_US' => 'Preise' ] && is_string( $body['stamp'] ?? null ) === true && $body['stamp'] !== $stampBefore );
check( 'the answer has the list with the forms of the block: block.tpl under its label, then the variant', ( function() use ( $body ): bool {

	$entries = array_values( array_filter( $body['blocks'] ?? [], static fn( array $entry ): bool => $entry['key'] === 'preise' ) );
	$forms = $entries[0]['forms'] ?? [];

	return count( $forms ) === 2 && $forms[0]['name'] === '' && $forms[0]['label'] === 'Drei Spalten' && $forms[1]['name'] === 'vier-spalten' && $forms[1]['label'] === 'Vier Spalten' && $forms[1]['missing'] === [] && ( $entries[0]['variants'] ?? 0 ) === 1;
} )() );

// As a copy of block.tpl and of a variant: the template is the bytes of the source
[ $status, $body ] = varCall( $app, 'variant-make', [ 'key' => 'preise', 'label' => 'Kopie', 'from' => '' ] );
check( 'a variant as a copy of block.tpl has the template of block.tpl, byte for byte; the label of block.tpl is kept - a form that is given for it is left out', $status === 200 && ( $working()['blocks/preise/variants/kopie.tpl'] ?? null ) === ( $working()['blocks/preise/block.tpl'] ?? '' ) );
[ $status, $body ] = varCall( $app, 'variant-make', [ 'key' => 'preise', 'label' => 'Kopie der Kopie', 'from' => 'vier-spalten', 'form' => 'Ignoriert' ] );
check( 'a variant as a copy of a variant has that template, and block.tpl keeps its label', $status === 200 && ( $working()['blocks/preise/variants/kopie-der-kopie.tpl'] ?? null ) === ( $working()['blocks/preise/variants/vier-spalten.tpl'] ?? '' ) && ( $meta( 'preise' )['label']['en_US'] ?? '' ) === 'Drei Spalten' );
check( 'the variants are in the order they were made in block.json', array_keys( $meta( 'preise' )['variants'] ) === [ 'vier-spalten', 'kopie', 'kopie-der-kopie' ] && array_keys( \Nino\Blocks::all( $app )['preise']['variants'] ) === [ 'vier-spalten', 'kopie', 'kopie-der-kopie' ] );

// A label that does not begin with a letter makes a key that does
[ $status, $body ] = varCall( $app, 'variant-make', [ 'key' => 'preise', 'label' => '3+1' ] );
check( 'a label that begins with a digit makes a key that begins with a letter: variant-3-1', $status === 200 && ( $body['variant'] ?? '' ) === 'variant-3-1' && isset( \Nino\Blocks::all( $app )['preise']['variants']['variant-3-1'] ) === true );

$tree = varTree( $dir );
[ $status, $body ] = varCall( $app, 'variant-make', [ 'key' => 'preise', 'label' => 'Vier  Spalten' ] );
$said['theme-lab_block_variant_taken'] = $body['code'] ?? '';
check( 'a label whose key the block has is refused: 409, theme-lab_block_variant_taken, nothing written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_taken' && ( $body['params'] ?? [] ) === [ 'vier-spalten' ] && varTree( $dir ) === $tree );
[ $status, $body ] = varCall( $app, 'variant-make', [ 'key' => 'preise', 'label' => '!!!' ] );
$said['theme-lab_block_variant_key'] = $body['code'] ?? '';
check( 'a label that makes no key is refused: 400, theme-lab_block_variant_key', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_key' && varTree( $dir ) === $tree );
[ $status, $body ] = varCall( $app, 'variant-make', [ 'key' => 'preise', 'label' => '<b>Fett</b>' ] );
check( 'a label with markup is refused: 400, theme-lab_block_variant_label', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_label' && varTree( $dir ) === $tree );
[ $status, $body ] = varCall( $app, 'variant-make', [ 'key' => 'preise', 'label' => 'Nirgends', 'from' => 'nirgends' ] );
$said['theme-lab_block_variant_unknown'] = $body['code'] ?? '';
check( 'a template to copy that the block has not is 404, theme-lab_block_variant_unknown', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_unknown' && varTree( $dir ) === $tree );
[ $status, $body ] = varCall( $app, 'variant-make', [ 'key' => 'hero-full-nothing', 'label' => 'Nirgends' ] );
check( 'a key the working theme has no block of is 404, theme-lab_block_unknown', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_block_unknown' && varTree( $dir ) === $tree );

// Up to eight
foreach( [ 'Fuenf', 'Sechs', 'Sieben', 'Acht' ] as $label )
	[ $status, $body ] = varCall( $app, 'variant-make', [ 'key' => 'preise', 'label' => $label ] );

check( 'a block has eight variants: the last one asked is made', $status === 200 && count( $meta( 'preise' )['variants'] ) === 8 && count( \Nino\Blocks::all( $app )['preise']['variants'] ) === 8 );
$tree = varTree( $dir );
[ $status, $body ] = varCall( $app, 'variant-make', [ 'key' => 'preise', 'label' => 'Neun' ] );
$said['theme-lab_block_variant_most'] = $body['code'] ?? '';
check( 'the ninth is refused: 409, theme-lab_block_variant_most with the number eight, nothing written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_most' && ( $body['params'] ?? [] ) === [ 8 ] && varTree( $dir ) === $tree && $folder( 'preise-neun' ) === [] );

// A header: the variant is a template of the side of the block
varCall( $app, 'block-make', [ 'name' => 'Top strip', 'category' => 'header', 'side' => 'header' ] );
[ $status, $body ] = varCall( $app, 'variant-make', [ 'key' => 'top-strip', 'label' => 'Quiet', 'form' => 'Loud' ] );
check( 'a variant of the block of a header is a template with the root of a header, and the kernel lists it on the side of the block', $status === 200 && str_starts_with( $working()['blocks/top-strip/variants/quiet.tpl'] ?? '', '[header-wrap id="top-strip"' ) === true && ( \Nino\Blocks::all( $app )['top-strip']['side'] ?? '' ) === 'header' && isset( \Nino\Blocks::all( $app )['top-strip']['variants']['quiet'] ) === true );

// The first variant begins as a copy of block.tpl, with the label that block.tpl is offered under
varCall( $app, 'block-make', [ 'name' => 'First copy', 'category' => 'offer' ] );
[ $status, $body ] = varCall( $app, 'variant-make', [ 'key' => 'first-copy', 'label' => 'Wide', 'form' => 'Narrow', 'from' => '' ] );
check( 'the first variant of a block as a copy of block.tpl: 200, its template is the template of block.tpl, and block.tpl has the label asked for', $status === 200 && ( $working()['blocks/first-copy/variants/wide.tpl'] ?? null ) === ( $working()['blocks/first-copy/block.tpl'] ?? '' ) && ( $meta( 'first-copy' )['label']['en_US'] ?? '' ) === 'Narrow' );

echo "\nC. The order\n";

$names = array_keys( $meta( 'preise' )['variants'] );
$order = $names;
$first = array_shift( $order );
$order[] = $first;
[ $status, $body ] = varCall( $app, 'variant-order', [ 'key' => 'preise', 'order' => $order ] );
check( 'the order is the order of block.json and of the kernel: the first variant is the last one', $status === 200 && array_keys( $meta( 'preise' )['variants'] ) === $order && array_keys( \Nino\Blocks::all( $app )['preise']['variants'] ) === $order );
check( 'the labels and the templates went with their names', ( $meta( 'preise' )['variants'][$first]['label']['de_DE'] ?? '' ) === 'Vier Spalten' && isset( $working()['blocks/preise/variants/'. $first. '.tpl'] ) === true );
check( 'the answer is the list in that order', ( function() use ( $body, $order ): bool {

	$entries = array_values( array_filter( $body['blocks'] ?? [], static fn( array $entry ): bool => $entry['key'] === 'preise' ) );

	return array_slice( array_column( $entries[0]['forms'], 'name' ), 1 ) === $order;
} )() );
$tree = varTree( $dir );
$refusals = [];

foreach( [ 'one missing' => array_slice( $order, 1 ), 'one twice' => array_merge( array_slice( $order, 1 ), [ $order[1] ] ), 'a stranger' => array_merge( array_slice( $order, 1 ), [ 'nirgends' ] ), 'not a list of words' => [ [ 'x' ] ], 'no list' => 'x' ] as $label => $list ) {
	[ $status, $body ] = varCall( $app, 'variant-order', [ 'key' => 'preise', 'order' => $list ] );
	$refusals[$label] = $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_order';
	$said['theme-lab_block_variant_order'] = $body['code'] ?? '';
}

check( 'a list that is not the variants of the block once each is refused: 400, theme-lab_block_variant_order, nothing is written - '. implode( ', ', array_keys( $refusals ) ), array_filter( $refusals ) === $refusals && varTree( $dir ) === $tree );


echo "\nD. Renaming\n";

$app = $project();
$dir = ninoSandboxDir( $app );
check( 'the fixture is the block Preise with block.tpl and two variants, which the kernel takes', $fixture( $app )['problem'] === null && array_keys( \Nino\Blocks::all( $app )['preise']['variants'] ?? [] ) === [ 'vier', 'drei-eins' ] );
varFresh( $app );

// A page that carries the variant "vier": its marks name the block and the variant
$page = static function( string $name, string $variant ): string {
	return "<!-- nino:template-name ". $name. " -->\n[template /templates/html-header]\n[section-wrap id=\"preise\" block=\"preise\" variant=\"". $variant. "\" ground=\"base\"]\n\t[section-row gap=\"3\"]\n\t\t[section-col]\n\t\t\t<p>Page words ". $name. "</p>\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n[template /templates/html-footer]\n";
};
\Nino\Filesystem::putFileContent( $app, '/templates/page-vier.tpl', $page( 'Vier', 'vier' ) );
$app['/nino/http/routes']['GET://vier'] = [ 'uri' => '/vier', 'body' => '[template /templates/page-vier]', 'navs' => [ 'main' => 98 ] ];
\Nino\AppData::writeContentData( $app, [ '/nino/http/routes' ] );
[ , $list ] = varCall( $app, 'block-list' );
check( 'the finder counts the forms by themselves: the page names "vier", block.tpl and "drei-eins" are named by none, and the block by one', ( $list['uses']['forms']['preise']['vier']['pages'] ?? 0 ) === 1 && isset( $list['uses']['forms']['preise'][''] ) === false && isset( $list['uses']['forms']['preise']['drei-eins'] ) === false && ( $list['uses']['blocks']['preise']['pages'] ?? 0 ) === 1 );
$tree = varTree( $dir );
[ $status, $body ] = varCall( $app, 'variant-rename', [ 'key' => 'preise', 'variant' => 'vier', 'to' => 'four' ] );
$said['theme-lab_block_variant_used'] = $body['code'] ?? '';
check( 'the key of a variant that a page carries is not changed: 409, theme-lab_block_variant_used with the count and the page, nothing written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_used' && ( $body['params'] ?? [] ) === [ 'vier', 1 ] && ( $body['used']['templates'] ?? [] ) === [ 'page-vier' ] && varTree( $dir ) === $tree );
[ $status, $body ] = varCall( $app, 'variant-rename', [ 'key' => 'preise', 'variant' => 'vier', 'label' => [ 'de_DE' => 'Vier Spalten', 'en_US' => 'Four columns' ] ] );
check( 'its label is changed: 200, in each language, the key and the template as they are', $status === 200 && ( $meta( 'preise' )['variants']['vier']['label'] ?? [] ) === [ 'de_DE' => 'Vier Spalten', 'en_US' => 'Four columns' ] && array_keys( $meta( 'preise' )['variants'] ) === [ 'vier', 'drei-eins' ] && isset( $working()['blocks/preise/variants/vier.tpl'] ) === true );
[ $status, $body ] = varCall( $app, 'variant-rename', [ 'key' => 'preise', 'variant' => 'drei-eins', 'to' => 'three-one', 'label' => 'Three and one' ] );
check( 'the key of a variant no page carries is changed with its label: the file moved and none is left under the old name, the order kept, the kernel lists it', $status === 200 && ( $body['variant'] ?? '' ) === 'three-one' && isset( $working()['blocks/preise/variants/three-one.tpl'] ) === true && isset( $working()['blocks/preise/variants/drei-eins.tpl'] ) === false
	&& array_keys( $meta( 'preise' )['variants'] ) === [ 'vier', 'three-one' ] && ( $meta( 'preise' )['variants']['three-one']['label']['en_US'] ?? '' ) === 'Three and one' && array_keys( \Nino\Blocks::all( $app )['preise']['variants'] ) === [ 'vier', 'three-one' ] );
check( 'the words and the picture of the variant are the block\'s and stay where they are', isset( $working()['blocks/preise/images/side.png'] ) === true && ( json_decode( $working()['blocks/preise/text/en_US.json'], true )['extra'] ?? '' ) === 'Extra' );
$tree = varTree( $dir );
[ $status, $body ] = varCall( $app, 'variant-rename', [ 'key' => 'preise', 'variant' => 'three-one', 'to' => 'vier' ] );
check( 'a key the block has is refused: 409, theme-lab_block_variant_taken', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_taken' && varTree( $dir ) === $tree );
[ $status, $body ] = varCall( $app, 'variant-rename', [ 'key' => 'preise', 'variant' => 'three-one', 'to' => 'Not A Key' ] );
check( 'a key that is none is refused: 400, theme-lab_block_variant_key', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_key' && varTree( $dir ) === $tree );
[ $status, $body ] = varCall( $app, 'variant-rename', [ 'key' => 'preise', 'variant' => 'nirgends', 'to' => 'x' ] );
check( 'a variant the block has not is 404, theme-lab_block_variant_unknown', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_unknown' && varTree( $dir ) === $tree );
[ $status, $body ] = varCall( $app, 'variant-rename', [ 'key' => 'preise', 'variant' => 'three-one', 'label' => '' ] );
check( 'no label is refused: 400, theme-lab_block_variant_label', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_label' && varTree( $dir ) === $tree );
[ $status, $body ] = varCall( $app, 'variant-rename', [ 'key' => 'preise', 'variant' => '', 'label' => [ 'de_DE' => 'Drei Spalten', 'en_US' => 'Three columns' ] ] );
check( 'block.tpl has a label to change and no key: the label of block.json is the new one', $status === 200 && ( $meta( 'preise' )['label'] ?? [] ) === [ 'de_DE' => 'Drei Spalten', 'en_US' => 'Three columns' ] && ( $body['variant'] ?? 'x' ) === '' );
[ $status, $body ] = varCall( $app, 'variant-rename', [ 'key' => 'preise', 'variant' => '', 'to' => 'anders' ] );
check( 'block.tpl is not given a key: 400, theme-lab_block_variant_key', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_key' );
$stateIds = $states();
check( 'a change of the label or of the key is soft: no state was kept', $stateIds === [] );

// Where nobody answers what the pages name, no variant is known to be unnamed
$answerers = $app['./nino/callbacks'][Theme::USES];
unset( $app['./nino/callbacks'][Theme::USES] );
$tree = varTree( $dir );
[ $status, $body ] = varCall( $app, 'variant-rename', [ 'key' => 'preise', 'variant' => 'three-one', 'to' => 'trois' ] );
check( 'where nobody answers a key is not changed: 409, theme-lab_block_variant_used with the count 0, and the answer says it has no list of the pages', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_used' && ( $body['params'] ?? [] ) === [ 'three-one', 0 ] && array_key_exists( 'used', $body ) === true && $body['used'] === null && varTree( $dir ) === $tree );
$app['./nino/callbacks'][Theme::USES] = $answerers;


echo "\nE. One sheet for each template\n";

$app = $project();
$dir = ninoSandboxDir( $app );
check( 'the fixture is the block Preise with its two variants and the words and pictures they share', $fixture( $app )['problem'] === null && array_keys( \Nino\Blocks::all( $app )['preise']['variants'] ?? [] ) === [ 'vier', 'drei-eins' ] );
varFresh( $app );
$texts = static function( string $locale = 'en_US' ) use ( $working ): array {
	return (array) json_decode( $working()['blocks/preise/text/'. $locale. '.json'] ?? '', true );
};
$images = static function() use ( $meta ): array {
	return array_keys( (array) ( $meta( 'preise' )['images'] ?? [] ) );
};
$pictures = static function() use ( $working ): array {
	return array_values( array_filter( array_keys( $working() ), static fn( string $path ): bool => str_starts_with( $path, 'blocks/preise/images/' ) === true ) );
};

// Each template opens as a sheet of its own
[ $status, $three ] = varCall( $app, 'block-open', [ 'key' => 'preise' ] );
[ $status4, $four ] = varCall( $app, 'block-open', [ 'key' => 'preise', 'variant' => 'vier' ] );
[ $status3, $plus ] = varCall( $app, 'block-open', [ 'key' => 'preise', 'variant' => 'drei-eins' ] );
check( 'block.tpl and each variant open as a sheet: 200, the name of the template in the answer, the stamp of the working theme', $status === 200 && $status4 === 200 && $status3 === 200 && ( $three['form'] ?? 'x' ) === '' && ( $four['form'] ?? '' ) === 'vier' && ( $plus['form'] ?? '' ) === 'drei-eins' && $four['stamp'] === $three['stamp'] );
check( 'each sheet has the tree of its own template: the fourth text is in the sheet of "vier" and in no other, the extra text in the sheet of "drei-eins" only', varFind( $four['tree'], '~four' ) !== null && varFind( $three['tree'], '~four' ) === null && varFind( $plus['tree'], '~four' ) === null
	&& varFind( $plus['tree'], '~extra' ) !== null && varFind( $three['tree'], '~extra' ) === null && varFind( $four['tree'], '~extra' ) === null );
$keyOf = static function( array $open, string $name ): string {
	return '/template/'. $open['template']. '/preise/'. $name;
};
check( 'the words of a sheet are those its template reads - and one text that two templates read is one text with one value in both sheets', isset( $four['texts'][$keyOf( $four, 'four' )] ) === true && isset( $three['texts'][$keyOf( $three, 'four' )] ) === false
	&& $four['texts'][$keyOf( $four, 'intro' )] === $three['texts'][$keyOf( $three, 'intro' )] && $three['texts'][$keyOf( $three, 'intro' )]['en_US'] === 'Intro' && $plus['texts'][$keyOf( $plus, 'intro' )] === $three['texts'][$keyOf( $three, 'intro' )] );
check( 'the picture slots of a sheet are those its template reads: the sheet of "vier" has none, "drei-eins" has the side slot, block.tpl the picture', $four['slots'] === [] && count( $plus['slots'] ) === 1 && str_ends_with( $plus['slots'][0], '/side' ) === true && count( $three['slots'] ) === 1 && str_ends_with( $three['slots'][0], '/picture' ) === true );

check( 'each sheet is told the names the other templates of the block read, and none of its own that no other reads: a new text or picture of a sheet is called by none of them', in_array( 'four', $three['taken'], true ) === true && in_array( 'extra', $three['taken'], true ) === true && in_array( 'side', $three['taken'], true ) === true && in_array( 'picture', $three['taken'], true ) === false
	&& in_array( 'extra', $four['taken'], true ) === true && in_array( 'picture', $four['taken'], true ) === true && in_array( 'four', $four['taken'], true ) === false && in_array( 'four', $plus['taken'], true ) === true && in_array( 'extra', $plus['taken'], true ) === false );

// Saving block.tpl keeps the words and the places that only a variant reads
$was = $working();
$sentence = [ $keyOf( $three, 'intro' ) => [ 'de_DE' => 'Neue Einleitung', 'en_US' => 'New intro' ] ];
[ $status, $saved ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'tree' => $three['tree'], 'texts' => $three['texts'] + [], 'base' => $three['stamp'] ] );
check( 'block.tpl is saved as it is: 200, and the words and pictures that only the variants read are as they were - the fourth text, the extra text, the side picture and its slot', $status === 200 && ( $saved['saved'] ?? false ) === true && $texts() == json_decode( $was['blocks/preise/text/en_US.json'], true )
	&& $images() === [ 'picture', 'side' ] && ( $working()['blocks/preise/images/side.png'] ?? '' ) === ( $was['blocks/preise/images/side.png'] ?? 'x' ) && ( $working()['blocks/preise/variants/vier.tpl'] ?? '' ) === $was['blocks/preise/variants/vier.tpl'] );
$edited = $three['texts'];
$edited[$keyOf( $three, 'intro' )] = [ 'de_DE' => 'Neue Einleitung', 'en_US' => 'New intro' ];
[ $status, $saved ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'tree' => $three['tree'], 'texts' => $edited, 'base' => $saved['stamp'] ] );
check( 'a shared text changed in the sheet of block.tpl is one text: the file has one value, for both languages, and the other texts - those of the variants too - are as they were', $status === 200 && $texts()['intro'] === 'New intro' && $texts( 'de_DE' )['intro'] === 'Neue Einleitung' && array_diff_key( $texts(), [ "intro" => 1 ] ) == array_diff_key( json_decode( $was['blocks/preise/text/en_US.json'], true ), [ 'intro' => 1 ] ) && count( $texts() ) === 8 );

// ...and the sheet of a variant shows that one value
[ , $four ] = varCall( $app, 'block-open', [ 'key' => 'preise', 'variant' => 'vier' ] );
check( 'the sheet of the variant has the new value of the shared text', $four['texts'][$keyOf( $four, 'intro' )]['en_US'] === 'New intro' && $four['texts'][$keyOf( $four, 'intro' )]['de_DE'] === 'Neue Einleitung' );

// Saving a variant: only its file and what only it read
$was = $working();
$edited = $four['texts'];
$edited[$keyOf( $four, 'one' )] = [ 'de_DE' => 'Eins', 'en_US' => 'First' ];
$tree = varDrop( $four['tree'], '~four' );
[ $status, $saved ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'variant' => 'vier', 'tree' => $tree, 'texts' => $edited, 'base' => $four['stamp'] ] );
check( 'the variant is saved: 200, and the file of its template is the new one, without the fourth text', $status === 200 && ( $saved['saved'] ?? false ) === true && ( $saved['form'] ?? '' ) === 'vier' && str_contains( $working()['blocks/preise/variants/vier.tpl'], '~four' ) === false && str_contains( $working()['blocks/preise/variants/vier.tpl'], '~intro' ) === true );
check( 'block.tpl and the other variant are the files they were, byte for byte', ( $working()['blocks/preise/block.tpl'] ?? '' ) === $was['blocks/preise/block.tpl'] && ( $working()['blocks/preise/variants/drei-eins.tpl'] ?? '' ) === $was['blocks/preise/variants/drei-eins.tpl'] );
check( 'the text that only the variant read is gone from both languages; the text that only the other variant reads - the extra one - and the texts the other templates read stay, and the shared text has the value of the sheet', array_key_exists( 'four', $texts() ) === false && array_key_exists( 'four', $texts( 'de_DE' ) ) === false && ( $texts()['extra'] ?? '' ) === 'Extra' && ( $texts( 'de_DE' )['extra'] ?? '' ) === 'Extra de'
	&& $texts()['one'] === 'First' && $texts( 'de_DE' )['one'] === 'Eins' && ( $texts()['alt-picture'] ?? '' ) === 'A picture' && ( $texts()['alt-side'] ?? '' ) === 'A side picture' && array_keys( $texts() ) === array_keys( $texts( 'de_DE' ) ) );
check( 'the places of the pictures and the pictures of the other templates stay: the slots picture and side, both files as they were', $images() === [ 'picture', 'side' ] && $pictures() === [ 'blocks/preise/images/picture.png', 'blocks/preise/images/side.png' ] && ( $working()['blocks/preise/images/picture.png'] ?? '' ) === $was['blocks/preise/images/picture.png'] && ( $working()['blocks/preise/images/side.png'] ?? '' ) === $was['blocks/preise/images/side.png'] );
check( 'block.json keeps the label, the order and the labels of the variants, and the kernel lists the block with them', ( $meta( 'preise' )['label'] ?? [] ) === [ 'de_DE' => 'Drei', 'en_US' => 'Three' ] && array_keys( $meta( 'preise' )['variants'] ) === [ 'vier', 'drei-eins' ] && ( $meta( 'preise' )['variants']['vier']['label']['en_US'] ?? '' ) === 'Four' && isset( \Nino\Blocks::all( $app )['preise']['variants']['vier'] ) === true );

// A picture only a variant reads goes with the place when no template reads the place
[ , $plus ] = varCall( $app, 'block-open', [ 'key' => 'preise', 'variant' => 'drei-eins' ] );
$was = $working();
$tree = varDrop( $plus['tree'], '~side' );
$tree = varDrop( $tree, 'alt-side' );
[ $status, $saved ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'variant' => 'drei-eins', 'tree' => $tree, 'texts' => $plus['texts'], 'base' => $plus['stamp'] ] );
check( 'a variant that reads its picture no more takes the place and the file of the picture with it: no slot "side", no images/side.png - the picture of block.tpl stays', $status === 200 && $images() === [ 'picture' ] && $pictures() === [ 'blocks/preise/images/picture.png' ] && isset( \Nino\Blocks::all( $app )['preise']['images']['picture'] ) === true );
check( '...and the text of its alt that only it read goes, the extra text stays', array_key_exists( 'alt-side', $texts() ) === false && ( $texts()['extra'] ?? '' ) === 'Extra' && ( $texts()['alt-picture'] ?? '' ) === 'A picture' );

// The union of the block is held to the kernel's limits: the texts one sheet brings beside those only another template reads
[ , $four ] = varCall( $app, 'block-open', [ 'key' => 'preise', 'variant' => 'vier' ] );
$tree = $four['tree'];
$added = $four['texts'];

foreach( range( 1, 54 ) as $number ) {

	$word = sprintf( 'more-%02d', $number );
	$added[$keyOf( $four, $word )] = [ 'de_DE' => 'Mehr '. $number, 'en_US' => 'More '. $number ];
	$tree = varAdd( $tree, '~'. $word );
}

// The sheet of "vier" reads 58 texts after the earlier saves, the other templates 2 more of their own - the extra text and the alt of the picture: 60
$tree60 = $tree;
$tooMany = $added;
$tooMany[$keyOf( $four, 'one-more' )] = [ 'de_DE' => 'Noch eins', 'en_US' => 'One more' ];
$treeFiles = varTree( $dir );
[ $status, $body ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'variant' => 'vier', 'tree' => varAdd( $tree60, '~one-more' ), 'texts' => $tooMany, 'base' => $four['stamp'] ] );
check( 'a sheet that makes the block read more than 60 texts together with the texts only the other templates read is refused with the sentence of the kernel: 400, theme-lab_block_invalid, nothing written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_invalid' && str_contains( (string) ( $body['params'][0] ?? '' ), 'more than 60 texts' ) === true && varTree( $dir ) === $treeFiles );
$said['theme-lab_block_invalid'] = $body['code'] ?? '';
[ $status, $body ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'variant' => 'vier', 'tree' => $tree60, 'texts' => $added, 'base' => $four['stamp'] ] );
check( 'with one text fewer it is saved: the block has 60 texts in each language', $status === 200 && count( $texts() ) === 60 && count( $texts( 'de_DE' ) ) === 60 );

// A variant with a text and a picture place of its own, which no other template reads: the sheet of the variant saves them, and the sheet of block.tpl keeps them
$app = $project();
$dir = ninoSandboxDir( $app );
$fixture( $app );
varFresh( $app );
[ , $four ] = varCall( $app, 'block-open', [ 'key' => 'preise', 'variant' => 'vier' ] );
$mine = $four['texts'];
$mine[$keyOf( $four, 'note' )] = [ 'de_DE' => 'Notiz', 'en_US' => 'Note' ];
$mine[$keyOf( $four, 'alt-gallery' )] = [ 'de_DE' => 'Galerie', 'en_US' => 'Gallery' ];
$tree = varAdd( varAdd( $four['tree'], '~note' ), '~gallery', [ 'ratio' => '4-3', 'alt' => '~alt-gallery' ] );
[ $status, $saved ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'variant' => 'vier', 'tree' => $tree, 'texts' => $mine, 'base' => $four['stamp'] ] );
check( 'a variant that reads a text and a picture place no other template reads is saved: 200, the text is in both languages, the place is a slot of the block, and the template has them', $status === 200 && ( $texts()['note'] ?? '' ) === 'Note' && ( $texts( 'de_DE' )['note'] ?? '' ) === 'Notiz' && ( $texts()['alt-gallery'] ?? '' ) === 'Gallery' && in_array( 'gallery', $images(), true ) === true
	&& str_contains( $working()['blocks/preise/variants/vier.tpl'] ?? '', '~gallery' ) === true && isset( \Nino\Blocks::all( $app )['preise']['images']['gallery'] ) === true );
[ , $three ] = varCall( $app, 'block-open', [ 'key' => 'preise' ] );
[ $status, $saved ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'tree' => $three['tree'], 'texts' => $three['texts'], 'base' => $three['stamp'] ] );
check( 'the sheet of block.tpl keeps them: 200, the text, its alt and the slot of the picture are as they were', $status === 200 && ( $texts()['note'] ?? '' ) === 'Note' && ( $texts()['alt-gallery'] ?? '' ) === 'Gallery' && in_array( 'gallery', $images(), true ) === true );

// A tree with two roots, or with the root of another side, is no sheet
[ , $three ] = varCall( $app, 'block-open', [ 'key' => 'preise' ] );
$root = array_values( array_filter( $three['tree'], static fn( array $node ): bool => ( $node['n'] ?? '' ) === 'section-wrap' ) )[0];
$two = array_merge( $three['tree'], [ $root, [ 't' => "\n" ] ] );
$treeFiles = varTree( $dir );
[ $status, $body ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'variant' => 'drei-eins', 'tree' => $two, 'texts' => $three['texts'], 'base' => $three['stamp'] ] );
check( 'a template with two roots is no sheet: 400, theme-lab_block_tree, nothing written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_block_tree' && varTree( $dir ) === $treeFiles );
$said['theme-lab_block_tree'] = $body['code'] ?? '';
$other = array_map( static fn( array $node ): array => ( $node['n'] ?? '' ) === 'section-wrap' ? [ 'n' => 'header-wrap', 's' => '', 'a' => [ 'id' => 'preise' ], 'c' => $node['c'] ] : $node, $three['tree'] );
[ $status, $body ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'variant' => 'vier', 'tree' => $other, 'texts' => $three['texts'], 'base' => $three['stamp'] ] );
check( 'a template with the root of another side is no sheet: 400, nothing written', $status === 400 && in_array( $body['code'] ?? '', [ 'theme-lab_block_tree', 'theme-lab_block_invalid' ], true ) === true && varTree( $dir ) === $treeFiles );

// A template that calls a component of a feature that is off makes only its variant grey
$app = $project();
$dir = ninoSandboxDir( $app );
$fixture( $app );
varFresh( $app );
$grey = varTemplate( [ 'texts' => [ 'intro', 'one', 'two', 'three', 'four' ], 'images' => [] ] );
$grey = str_replace( "\t\t[/section-col]", "\t\t\t[countdown to=\"2099-01-01\"]\n\t\t[/section-col]", $grey );
$done = Theme::write( $app, [ 'blocks/preise/variants/vier.tpl' => $grey ], Theme::stamp( $app ) );
varFresh( $app );
[ , $list ] = varCall( $app, 'block-list' );
$entry = array_values( array_filter( $list['blocks'], static fn( array $one ): bool => $one['key'] === 'preise' ) )[0] ?? [];
$formState = array_column( (array) ( $entry['forms'] ?? [] ), 'missing', 'name' );
check( 'the template that needs a feature that is off is listed with the key of the feature, the others are not: the block is not grey', $done['problem'] === null && ( $formState['vier'] ?? [] ) === [ 'countdown' ] && ( $formState[''] ?? 'x' ) === [] && ( $formState['drei-eins'] ?? 'x' ) === [] && ( $entry['state'] ?? '' ) === 'ok' );
[ $status, $body ] = varCall( $app, 'block-open', [ 'key' => 'preise', 'variant' => 'vier' ] );
$said['theme-lab_block_variant_off'] = $body['code'] ?? '';
check( 'the grey variant opens no sheet: 409, theme-lab_block_variant_off with the template and the feature, nothing is offered to edit', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_off' && ( $body['params'] ?? [] ) === [ 'vier', 'countdown' ] && isset( $body['tree'] ) === false );
[ $status, $body ] = varCall( $app, 'block-open', [ 'key' => 'preise', 'variant' => 'drei-eins' ] );
check( 'the other variants open as they did', $status === 200 && isset( $body['tree'] ) === true );
$was = $working();
$edit = $body;
[ $status, $saved ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'variant' => 'drei-eins', 'tree' => $edit['tree'], 'texts' => $edit['texts'], 'base' => $edit['stamp'] ] );
check( 'saving a template keeps the words the grey template reads: the sheet of "drei-eins" is saved, the template of "vier" is the file it was, and its text "four", which nothing else reads, is there', $status === 200 && ( $texts()['four'] ?? '' ) === 'Four' && ( $working()['blocks/preise/variants/vier.tpl'] ?? '' ) === $grey );

echo "\nF. Removing\n";

$app = $project();
$dir = ninoSandboxDir( $app );
check( 'the fixture is the block Preise with its two variants', $fixture( $app )['problem'] === null );
varFresh( $app );

// Unused: soft
$before = $states();
[ $status, $body ] = varCall( $app, 'variant-remove', [ 'key' => 'preise', 'variant' => 'drei-eins' ] );
check( 'a variant no template names is taken away soft: 200, hard false, no state is kept, the file and the entry of block.json are gone, the order of the others is kept', $status === 200 && ( $body['hard'] ?? null ) === false && ( $body['state'] ?? 'x' ) === '' && $states() === $before && isset( $working()['blocks/preise/variants/drei-eins.tpl'] ) === false
	&& array_keys( $meta( 'preise' )['variants'] ) === [ 'vier' ] && array_keys( \Nino\Blocks::all( $app )['preise']['variants'] ) === [ 'vier' ] );
check( 'the words and the picture only it read go with it - extra, the alt of the side picture, the slot side and its file - and the others stay', array_key_exists( 'extra', json_decode( $working()['blocks/preise/text/en_US.json'], true ) ) === false && array_key_exists( 'alt-side', json_decode( $working()['blocks/preise/text/de_DE.json'], true ) ) === false
	&& array_keys( $meta( 'preise' )['images'] ) === [ 'picture' ] && isset( $working()['blocks/preise/images/side.png'] ) === false && isset( $working()['blocks/preise/images/picture.png'] ) === true && ( json_decode( $working()['blocks/preise/text/en_US.json'], true )['four'] ?? '' ) === 'Four' );
[ $status, $body ] = varCall( $app, 'variant-remove', [ 'key' => 'preise', 'variant' => 'drei-eins' ] );
check( 'a variant that is gone is 404, theme-lab_block_variant_unknown', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_unknown' );
[ $status, $body ] = varCall( $app, 'variant-remove', [ 'key' => 'preise', 'variant' => '' ] );
check( 'block.tpl is not a variant to take away: 404, theme-lab_block_variant_unknown, the template is there', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_unknown' && isset( $working()['blocks/preise/block.tpl'] ) === true );

// Used: hard
$page = static function( string $name, string $variant ): string {
	return "<!-- nino:template-name ". $name. " -->\n[template /templates/html-header]\n[section-wrap id=\"preise\" block=\"preise\" variant=\"". $variant. "\" ground=\"base\"]\n\t[section-row gap=\"3\"]\n\t\t[section-col]\n\t\t\t<p>Page words ". $name. "</p>\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n[template /templates/html-footer]\n";
};
\Nino\Filesystem::putFileContent( $app, '/templates/page-vier.tpl', $page( 'Vier', 'vier' ) );
$app['/nino/http/routes']['GET://vier'] = [ 'uri' => '/vier', 'body' => '[template /templates/page-vier]', 'navs' => [ 'main' => 98 ] ];
\Nino\AppData::writeContentData( $app, [ '/nino/http/routes' ] );
$tree = varTree( $dir );
$before = $states();
[ $status, $body ] = varCall( $app, 'variant-remove', [ 'key' => 'preise', 'variant' => 'vier' ] );
$said['theme-lab_block_variant_used'] = $body['code'] ?? '';
check( 'a variant a page carries is hard: without the flag it is refused with 409, theme-lab_block_variant_used, the count 1 and the page in the answer, nothing changed - no state, no file', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_used' && ( $body['params'] ?? [] ) === [ 'vier', 1 ] && ( $body['used']['templates'] ?? [] ) === [ 'page-vier' ] && varTree( $dir ) === $tree && $states() === $before );
$render = varAnswer( $app, '/vier' );
$pageSource = file_get_contents( $dir. '/private/templates/page-vier.tpl' );
$stampBefore = Theme::stamp( $app );
[ $status, $body ] = varCall( $app, 'variant-remove', [ 'key' => 'preise', 'variant' => 'vier', 'hard' => true ] );
$kept = \Nino\Modules\Theme\States::get( $app, (string) ( $body['state'] ?? '' ) );
check( 'with the flag a state is kept first: 200, hard, one more state, named by the occasion remove-variant with the block and the variant, the template and the entry are gone, the stamp is a new one', $status === 200 && ( $body['hard'] ?? null ) === true && count( $states() ) === count( $before ) + 1 && ( $kept['occasion'] ?? '' ) === 'remove-variant' && ( $kept['detail'] ?? '' ) === 'preise/vier'
	&& isset( $working()['blocks/preise/variants/vier.tpl'] ) === false && ( $meta( 'preise' )['variants'] ?? [] ) === [] && isset( $meta( 'preise' )['label'] ) === false && Theme::stamp( $app ) !== $stampBefore );
check( 'the last variant takes the label of block.tpl with it, and the kernel lists the block with no variant', isset( $meta( 'preise' )['variants'] ) === false && ( \Nino\Blocks::all( $app )['preise']['variants'] ?? [] ) === [] );
$after = varAnswer( $app, '/vier' );
check( 'the page that names the variant is as it was and still draws: its template is the same file, the answer is 200 with its words', file_get_contents( $dir. '/private/templates/page-vier.tpl' ) === $pageSource && (int) ( $render['status'] ?? 200 ) === 200 && (int) ( $after['status'] ?? 200 ) === 200 && str_contains( (string) ( $after['body'] ?? '' ), 'Page words Vier' ) === true );

// The block bar of the Builder for that page says the variant is none of the block's
ninoUser( $app, 'builder@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*' ] );
[ $status, $open ] = ninoCall( $app, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'template' => 'page-vier', 'locale' => 'de_DE' ], 'builder/open' );
$bar = array_values( array_filter( (array) ( $open['variants'] ?? [] ), static fn( array $one ): bool => ( $one['key'] ?? '' ) === 'preise' ) )[0] ?? [];
check( 'the page that carries the removed variant is opened by the Builder, whose block bar knows the block, holds the name of the variant and says it is none of the block\'s', $status === 200 && ( $bar['state'] ?? '' ) === 'block' && ( $bar['current'] ?? '' ) === 'vier' && ( $bar['unknown'] ?? false ) === true && in_array( 'vier', array_column( (array) ( $bar['items'] ?? [] ), 0 ), true ) === false );
ninoUser( $app, 'maker@example.com', [ ThemeLab::PERM ] );

// The tick of the maintenance mode
$fixture( $app );
varFresh( $app );
[ , $list ] = varCall( $app, 'block-list' );
$tree = varTree( $dir );
$before = $states();
[ $status, $body ] = varCall( $app, 'variant-remove', [ 'key' => 'preise', 'variant' => 'vier', 'hard' => true, 'maintenance' => true ] );
check( 'the tick of the maintenance mode needs the right of the maintenance: the right of the lab alone gets 403 not_allowed for it, no state is kept, the variant stays', $status === 403 && ( $body['code'] ?? '' ) === 'not_allowed' && ( $app['/nino/maintenance/status'] ?? false ) !== true && $states() === $before && isset( $working()['blocks/preise/variants/vier.tpl'] ) === true );

// Where nobody answers what the pages name
$answerers = $app['./nino/callbacks'][Theme::USES];
unset( $app['./nino/callbacks'][Theme::USES] );
$tree = varTree( $dir );
[ $status, $body ] = varCall( $app, 'variant-remove', [ 'key' => 'preise', 'variant' => 'vier' ] );
check( 'where nobody answers a variant is not taken away as an unnamed one: hard, 409, theme-lab_block_variant_used with the count 0 and no answer of the pages', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_used' && ( $body['params'] ?? [] ) === [ 'vier', 0 ] && array_key_exists( 'used', $body ) === true && $body['used'] === null && varTree( $dir ) === $tree );
$app['./nino/callbacks'][Theme::USES] = $answerers;

echo "\nF2. The standard form and the hidden forms\n";

$app = $project();
$dir = ninoSandboxDir( $app );
check( 'the fixture is the block Preise with block.tpl and two variants', $fixture( $app )['problem'] === null );
varFresh( $app );
$formsOf = static function( array &$app ): array {

	[ , $list ] = varCall( $app, 'block-list' );
	$entries = array_values( array_filter( $list['blocks'] ?? [], static fn( array $entry ): bool => $entry['key'] === 'preise' ) );

	return $entries[0]['forms'] ?? [];
};
$flags = static function( array $forms ): array {
	return array_map( static fn( array $form ): string => ( $form['name'] === '' ? '-' : $form['name'] ). ( $form['standard'] === true ? '*' : '' ). ( $form['concealed'] === true ? '~' : '' ), $forms );
};
check( 'a block that names no standard form has block.tpl as it, and no form is hidden: the list marks it', $flags( $formsOf( $app ) ) === [ '-*', 'vier', 'drei-eins' ] && isset( $meta( 'preise' )['standard'] ) === false );

// Set as standard
$before = $states();
[ $status, $body ] = varCall( $app, 'variant-standard', [ 'key' => 'preise', 'variant' => 'vier' ] );
check( 'a variant is made the standard form: 200, soft - no state is kept -, block.json names it, the answer names the variant and the list marks it', $status === 200 && ( $body['variant'] ?? '' ) === 'vier' && ( $meta( 'preise' )['standard'] ?? '' ) === 'vier' && $states() === $before
	&& $flags( array_values( array_filter( $body['blocks'] ?? [], static fn( array $entry ): bool => $entry['key'] === 'preise' ) )[0]['forms'] ) === [ '-', 'vier*', 'drei-eins' ] );
check( 'the kernel takes the file: it lists the block with its standard form', ( \Nino\Blocks::all( $app )['preise']['standard'] ?? '' ) === 'vier' );

// Hide
[ $status, $body ] = varCall( $app, 'variant-hidden', [ 'key' => 'preise', 'variant' => 'drei-eins', 'hidden' => true ] );
check( 'a variant is hidden: 200, the entry of the variant carries hidden, the answer says so, no state is kept, and the label stays', $status === 200 && ( $body['hidden'] ?? null ) === true && ( $meta( 'preise' )['variants']['drei-eins']['hidden'] ?? null ) === true && $states() === $before && ( $meta( 'preise' )['variants']['drei-eins']['label']['en_US'] ?? '' ) === 'Three plus one'
	&& $flags( $formsOf( $app ) ) === [ '-', 'vier*', 'drei-eins~' ] );
[ $status, $body ] = varCall( $app, 'variant-hidden', [ 'key' => 'preise', 'variant' => '', 'hidden' => true ] );
check( 'block.tpl is hidden with the key at the top of block.json', $status === 200 && ( $meta( 'preise' )['hidden'] ?? null ) === true && $flags( $formsOf( $app ) ) === [ '-~', 'vier*', 'drei-eins~' ] );
[ $status, $body ] = varCall( $app, 'variant-hidden', [ 'key' => 'preise', 'variant' => '', 'hidden' => false ] );
check( 'and shown: the key is gone, not set to false', $status === 200 && array_key_exists( 'hidden', $meta( 'preise' ) ) === false && $flags( $formsOf( $app ) ) === [ '-', 'vier*', 'drei-eins~' ] );
[ $status, $body ] = varCall( $app, 'variant-hidden', [ 'key' => 'preise', 'variant' => 'drei-eins', 'hidden' => false ] );
check( 'a variant that is shown has no key hidden', $status === 200 && array_key_exists( 'hidden', $meta( 'preise' )['variants']['drei-eins'] ) === false );

// The standard form is never hidden
$tree = varTree( $dir );
[ $status, $body ] = varCall( $app, 'variant-hidden', [ 'key' => 'preise', 'variant' => 'vier', 'hidden' => true ] );
$said['theme-lab_block_variant_standard'] = $body['code'] ?? '';
check( 'the standard form is not hidden: 409, theme-lab_block_variant_standard, nothing written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_standard' && varTree( $dir ) === $tree );
[ $status, $body ] = varCall( $app, 'variant-hidden', [ 'key' => 'preise', 'variant' => 'nirgends', 'hidden' => true ] );
check( 'a form the block has not is 404, theme-lab_block_variant_unknown', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_unknown' && varTree( $dir ) === $tree );

// A hidden form that is made the standard is shown in the same write
varCall( $app, 'variant-hidden', [ 'key' => 'preise', 'variant' => 'drei-eins', 'hidden' => true ] );
[ $status, $body ] = varCall( $app, 'variant-standard', [ 'key' => 'preise', 'variant' => 'drei-eins' ] );
check( 'a hidden form made the standard form is shown in the same write', $status === 200 && ( $meta( 'preise' )['standard'] ?? '' ) === 'drei-eins' && array_key_exists( 'hidden', $meta( 'preise' )['variants']['drei-eins'] ) === false );
[ $status, $body ] = varCall( $app, 'variant-standard', [ 'key' => 'preise', 'variant' => 'nirgends' ] );
check( 'a form the block has not is 404, theme-lab_block_variant_unknown', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_unknown' );

// Carried through: renaming
[ $status, $body ] = varCall( $app, 'variant-rename', [ 'key' => 'preise', 'variant' => 'drei-eins', 'to' => 'three-one' ] );
check( 'renaming the standard form moves the standard with it', $status === 200 && ( $meta( 'preise' )['standard'] ?? '' ) === 'three-one' && isset( $meta( 'preise' )['variants']['three-one'] ) === true );
varCall( $app, 'variant-hidden', [ 'key' => 'preise', 'variant' => 'vier', 'hidden' => true ] );
[ $status, $body ] = varCall( $app, 'variant-rename', [ 'key' => 'preise', 'variant' => 'vier', 'to' => 'four' ] );
check( 'renaming a hidden form keeps it hidden and leaves the standard where it is', $status === 200 && ( $meta( 'preise' )['variants']['four']['hidden'] ?? null ) === true && ( $meta( 'preise' )['standard'] ?? '' ) === 'three-one' );
[ $status, $body ] = varCall( $app, 'variant-rename', [ 'key' => 'preise', 'variant' => 'four', 'label' => 'Quattro' ] );
check( 'renaming the label of a hidden form keeps it hidden', $status === 200 && ( $meta( 'preise' )['variants']['four']['hidden'] ?? null ) === true );

// Carried through: saving a sheet
[ $status, $three ] = varCall( $app, 'block-open', [ 'key' => 'preise' ] );
[ $status, $saved ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'tree' => $three['tree'], 'texts' => $three['texts'], 'base' => $three['stamp'] ] );
check( 'saving the sheet of block.tpl keeps the standard form and the hidden forms', $status === 200 && ( $meta( 'preise' )['standard'] ?? '' ) === 'three-one' && ( $meta( 'preise' )['variants']['four']['hidden'] ?? null ) === true && array_keys( $meta( 'preise' )['variants'] ) === [ 'four', 'three-one' ] );
[ $status, $four ] = varCall( $app, 'block-open', [ 'key' => 'preise', 'variant' => 'four' ] );
[ $status, $saved ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'variant' => 'four', 'tree' => $four['tree'], 'texts' => $four['texts'], 'base' => $four['stamp'] ] );
check( 'saving the sheet of a variant keeps them too', $status === 200 && ( $meta( 'preise' )['standard'] ?? '' ) === 'three-one' && ( $meta( 'preise' )['variants']['four']['hidden'] ?? null ) === true );

// Carried through: removing
[ $status, $body ] = varCall( $app, 'variant-remove', [ 'key' => 'preise', 'variant' => 'three-one' ] );
check( 'removing the standard form makes block.tpl the standard form in the same write: no key standard is left', $status === 200 && array_key_exists( 'standard', $meta( 'preise' ) ) === false && array_keys( $meta( 'preise' )['variants'] ) === [ 'four' ] && $flags( $formsOf( $app ) ) === [ '-*', 'four~' ] );
[ $status, $body ] = varCall( $app, 'variant-remove', [ 'key' => 'preise', 'variant' => 'four' ] );
check( 'the last variant takes standard and hidden with it', $status === 200 && array_intersect( [ 'variants', 'label', 'standard' ], array_keys( $meta( 'preise' ) ) ) === [] && ( \Nino\Blocks::all( $app )['preise']['variants'] ?? [] ) === [] );

// block.tpl as the standard form: no key
$fixture( $app );
varFresh( $app );
varCall( $app, 'variant-standard', [ 'key' => 'preise', 'variant' => 'vier' ] );
varCall( $app, 'variant-hidden', [ 'key' => 'preise', 'variant' => '', 'hidden' => true ] );
check( 'block.json keeps its keys in the order of the store: the standard form and the hidden mark stand after the variants', array_values( array_intersect( array_keys( $meta( 'preise' ) ), [ 'label', 'variants', 'standard', 'hidden' ] ) ) === [ 'label', 'variants', 'standard', 'hidden' ] );
check( 'the store writes the standard form and the hidden mark after the variants and before the source', array_keys( (array) json_decode( \Nino\Modules\Theme\Store::form( 'blocks/x/block.json', (string) json_encode( [ 'source' => [ 'theme' => 'a' ], 'hidden' => true, 'standard' => 'b', 'variants' => [ 'b' => [ 'hidden' => true ] ], 'name' => 'X' ] ) ), true ) ) === [ 'name', 'variants', 'standard', 'hidden', 'source' ] );
[ $status, $body ] = varCall( $app, 'variant-standard', [ 'key' => 'preise', 'variant' => '' ] );
$fixture( $app );
varFresh( $app );
varCall( $app, 'variant-standard', [ 'key' => 'preise', 'variant' => 'vier' ] );
varCall( $app, 'variant-hidden', [ 'key' => 'preise', 'variant' => '', 'hidden' => true ] );
[ $status, $body ] = varCall( $app, 'variant-remove', [ 'key' => 'preise', 'variant' => 'vier' ] );
check( 'removing the standard form while block.tpl is hidden succeeds and leaves block.tpl the standard form and shown: no key standard, no key hidden', $status === 200 && array_key_exists( 'standard', $meta( 'preise' ) ) === false && array_key_exists( 'hidden', $meta( 'preise' ) ) === false && array_keys( $meta( 'preise' )['variants'] ) === [ 'drei-eins' ] );
$fixture( $app );
varFresh( $app );
varCall( $app, 'variant-standard', [ 'key' => 'preise', 'variant' => 'vier' ] );
varCall( $app, 'variant-hidden', [ 'key' => 'preise', 'variant' => '', 'hidden' => true ] );
[ $status, $body ] = varCall( $app, 'variant-standard', [ 'key' => 'preise', 'variant' => '' ] );
check( 'block.tpl made the standard form drops the key standard, and is shown', $status === 200 && array_key_exists( 'standard', $meta( 'preise' ) ) === false && array_key_exists( 'hidden', $meta( 'preise' ) ) === false );

echo "\nE5. Hiding a block\n";

$fixture( $app );
varFresh( $app );
$before = $states();
$forms = $meta( 'preise' )['variants'];
[ $status, $body ] = varCall( $app, 'block-unlisted', [ 'key' => 'preise', 'unlisted' => true ] );
check( 'a block is hidden: 200, block.json has "unlisted": true, the answer says so, no state is kept, and the forms, the label and the standard form stay', $status === 200 && ( $body['unlisted'] ?? null ) === true && ( $meta( 'preise' )['unlisted'] ?? null ) === true && $states() === $before
	&& $meta( 'preise' )['variants'] === $forms && ( $meta( 'preise' )['label']['en_US'] ?? '' ) === 'Three' && array_key_exists( 'hidden', $meta( 'preise' ) ) === false );
check( 'the kernel lists the hidden block with its forms, none of them hidden, and the list of the lab says it', ( \Nino\Blocks::all( $app )['preise']['unlisted'] ?? null ) === true && array_keys( \Nino\Blocks::all( $app )['preise']['variants'] ) === [ 'vier', 'drei-eins' ]
	&& ( array_values( array_filter( $body['blocks'] ?? [], static fn( array $entry ): bool => $entry['key'] === 'preise' ) )[0]['unlisted'] ?? null ) === true
	&& array_filter( $body['blocks'] ?? [], static fn( array $entry ): bool => $entry['key'] !== 'preise' && $entry['unlisted'] !== false ) === [] );

// What the block keeps when the lab writes it
varCall( $app, 'variant-hidden', [ 'key' => 'preise', 'variant' => 'vier', 'hidden' => true ] );
[ $status, $open ] = varCall( $app, 'block-open', [ 'key' => 'preise' ] );
[ $status, $saved ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'tree' => $open['tree'], 'texts' => $open['texts'], 'base' => $open['stamp'] ] );
check( 'saving the sheet keeps the block hidden: block.json has the key after it', $status === 200 && ( $meta( 'preise' )['unlisted'] ?? null ) === true && ( $meta( 'preise' )['variants']['vier']['hidden'] ?? null ) === true );
[ $status, $body ] = varCall( $app, 'block-save', [ 'key' => 'preise', 'details' => [ 'rank' => 25 ], 'base' => Theme::stamp( $app ) ] );
check( 'saving the details alone keeps it too', ( $meta( 'preise' )['unlisted'] ?? null ) === true );
varCall( $app, 'variant-rename', [ 'key' => 'preise', 'variant' => 'vier', 'to' => 'four' ] );
varCall( $app, 'variant-standard', [ 'key' => 'preise', 'variant' => 'drei-eins' ] );
varCall( $app, 'variant-order', [ 'key' => 'preise', 'order' => [ 'drei-eins', 'four' ] ] );
varCall( $app, 'variant-remove', [ 'key' => 'preise', 'variant' => 'four' ] );
check( 'making a form the standard, ordering, renaming and removing forms keep the block hidden', ( $meta( 'preise' )['unlisted'] ?? null ) === true );
[ $status, $body ] = varCall( $app, 'block-rename', [ 'key' => 'preise', 'to' => 'tarife', 'stamp' => Theme::stamp( $app ) ] );
check( 'renaming the block keeps it hidden', $status === 200 && ( $meta( 'tarife' )['unlisted'] ?? null ) === true );
varCall( $app, 'block-rename', [ 'key' => 'tarife', 'to' => 'preise', 'stamp' => Theme::stamp( $app ) ] );

// Kept as an own theme, the block is as it is in the working theme: hidden
[ $status, $kept ] = varCall( $app, 'keep', [ 'stamp' => Theme::stamp( $app ), 'name' => 'Hidden probe' ] );
$keptJson = (array) json_decode( (string) @file_get_contents( $dir. '/private/data/theme/own/'. ( $kept['key'] ?? 'none' ). '/blocks/preise/block.json' ), true );
check( 'the working theme kept as an own theme carries the key of the hidden block in its block.json', $status === 200 && ( $keptJson['unlisted'] ?? null ) === true );

// Shown: the key is gone, not set to false
[ $status, $body ] = varCall( $app, 'block-unlisted', [ 'key' => 'preise', 'unlisted' => false ] );
check( 'a block that is shown has no key unlisted: 200, the answer says so, and the kernel lists it as offered', $status === 200 && ( $body['unlisted'] ?? null ) === false && array_key_exists( 'unlisted', $meta( 'preise' ) ) === false && ( \Nino\Blocks::all( $app )['preise']['unlisted'] ?? null ) === false );
[ $status, $body ] = varCall( $app, 'block-unlisted', [ 'key' => 'preise' ] );
check( 'a request that does not say true shows the block', $status === 200 && array_key_exists( 'unlisted', $meta( 'preise' ) ) === false );

// Refusals: nothing is written
$tree = varTree( $dir );
[ $status, $body ] = varCall( $app, 'block-unlisted', [ 'key' => 'nirgends', 'unlisted' => true ] );
check( 'a block the working theme has not is 404, theme-lab_block_unknown', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_block_unknown' && varTree( $dir ) === $tree );
[ $status, $body ] = varCall( $app, 'block-unlisted', [ 'key' => 'preise', 'unlisted' => true, 'stamp' => 'f00f' ] );
check( 'on a stamp the working theme has left it is 409, theme-lab_changed, nothing written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_changed' && varTree( $dir ) === $tree );

echo "\nF3. The standard form of a block of the header or the footer is the header or the footer of the website\n";

$app = $project();
$dir = ninoSandboxDir( $app );
$templates = $dir. '/private/templates';
$named = static function() use ( $working ): array {
	return (array) ( json_decode( $working()['theme.json'] ?? '', true )['frames'] ?? [] );
};
$frames = static function() use ( &$app ): array {
	return ThemeLab::frames( $app );
};
$owned = static function() use ( &$app ): array {
	return \Nino\Modules\Theme\Frames::map( $app )['files'];
};

// A project that was a website before it had a theme: its footer is a file of its own, which no build wrote
file_put_contents( $templates. '/frame-footer.tpl', '<footer>Meiner</footer>' );
varCall( $app, 'block-make', [ 'name' => 'Top strip', 'category' => 'header', 'side' => 'header' ] );
varCall( $app, 'variant-make', [ 'key' => 'top-strip', 'label' => 'Quiet', 'form' => 'Loud' ] );
varCall( $app, 'block-make', [ 'name' => 'Preise', 'category' => 'offer' ] );
varCall( $app, 'variant-make', [ 'key' => 'preise', 'label' => 'Vier', 'form' => 'Drei' ] );
varCall( $app, 'block-make', [ 'name' => 'Bottom strip', 'category' => 'footer', 'side' => 'footer' ] );
varFresh( $app );

check( 'the theme names a header and a footer, the build wrote the header and the footer of the project is its own: the lab says so for each side', $named() === [ 'header' => 'start-header', 'footer' => 'start-footer' ]
	&& $frames()['header'] === [ 'block' => 'start-header', 'found' => true, 'form' => '', 'foreign' => false ] && $frames()['footer'] === [ 'block' => 'start-footer', 'found' => true, 'form' => '', 'foreign' => true ]
	&& in_array( 'frame-header.tpl', $owned(), true ) === true && in_array( 'frame-footer.tpl', $owned(), true ) === false );
check( 'the list of the lab has what the website shows: the same map', ( function() use ( &$app, $frames ): bool { [ , $list ] = varCall( $app, 'block-list' ); return ( $list['frames'] ?? null ) === $frames(); } )() );

// A form of a block of the header: the standard form of the block and the header of the website in one write
$before = $states();
[ $status, $body ] = varCall( $app, 'variant-standard', [ 'key' => 'top-strip', 'variant' => 'quiet' ] );
check( 'a variant of a block of the header is made the standard form: 200, soft - no state, no backup -, block.json names it and theme.json names the block as the header, the footer stays', $status === 200 && ( $meta( 'top-strip' )['standard'] ?? '' ) === 'quiet' && $named() === [ 'header' => 'top-strip', 'footer' => 'start-footer' ]
	&& $states() === $before && array_key_exists( 'backup', $body ) === false );
check( 'the build wrote the template of the header from that form, byte for byte, and the answer says what the website shows', (string) file_get_contents( $templates. '/frame-header.tpl' ) === ( $working()['blocks/top-strip/variants/quiet.tpl'] ?? null )
	&& ( $body['frames']['header'] ?? [] ) === [ 'block' => 'top-strip', 'found' => true, 'form' => 'quiet', 'foreign' => false ] && ( $body['frames']['footer']['foreign'] ?? null ) === true );
check( 'the footer of the project that is its own is not touched by it', (string) file_get_contents( $templates. '/frame-footer.tpl' ) === '<footer>Meiner</footer>' );

// block.tpl of the same block: the same header - the standard form changes
[ $status, $body ] = varCall( $app, 'variant-standard', [ 'key' => 'top-strip', 'variant' => '' ] );
check( 'block.tpl made the standard form: the header of the website is the template of block.tpl and the key standard is gone', $status === 200 && array_key_exists( 'standard', $meta( 'top-strip' ) ) === false && $named()['header'] === 'top-strip'
	&& (string) file_get_contents( $templates. '/frame-header.tpl' ) === ( $working()['blocks/top-strip/block.tpl'] ?? null ) );

// A form of a block of another category is the standard form and nothing more
$ofFrames = static function() use ( $dir ): array {
	return array_filter( varTree( $dir ), static fn( string $path ): bool => str_starts_with( $path, '/private/templates/' ) === true, ARRAY_FILTER_USE_KEY );
};
$framesBefore = $ofFrames();
[ $status, $body ] = varCall( $app, 'variant-standard', [ 'key' => 'preise', 'variant' => 'vier' ] );
check( 'a variant of a block of a page is made the standard form: theme.json and the templates of the frames stay as they were', $status === 200 && ( $meta( 'preise' )['standard'] ?? '' ) === 'vier' && $named() === [ 'header' => 'top-strip', 'footer' => 'start-footer' ]
	&& $ofFrames() === $framesBefore );

// The footer the project wrote: asked first, backed up, then replaced
$tree = varTree( $dir );
$backups = glob( $dir. '/private/.backups/*' ) ?: [];
[ $status, $body ] = varCall( $app, 'variant-standard', [ 'key' => 'bottom-strip', 'variant' => '' ] );
$said['theme-lab_block_frame_foreign'] = $body['code'] ?? '';
check( 'the standard form of a footer block where the project has a footer of its own: 409, theme-lab_block_frame_foreign, the side in the answer, nothing written and no backup', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_frame_foreign' && ( $body['side'] ?? '' ) === 'footer'
	&& varTree( $dir ) === $tree && ( glob( $dir. '/private/.backups/*' ) ?: [] ) === $backups && $named()['footer'] === 'start-footer' );
[ $status, $body ] = varCall( $app, 'variant-standard', [ 'key' => 'bottom-strip', 'variant' => '', 'adopt' => true ] );
check( 'with adopt the backup of the project is made first and says its name, the footer of the block is the footer of the website and the file of the project is gone', $status === 200 && is_string( $body['backup'] ?? null ) === true && $body['backup'] !== '' && count( glob( $dir. '/private/.backups/*' ) ?: [] ) === count( $backups ) + 1
	&& $named()['footer'] === 'bottom-strip' && (string) file_get_contents( $templates. '/frame-footer.tpl' ) === ( $working()['blocks/bottom-strip/block.tpl'] ?? null ) && in_array( 'frame-footer.tpl', $owned(), true ) === true && ( $body['frames']['footer']['foreign'] ?? null ) === false );
$backups = glob( $dir. '/private/.backups/*' ) ?: [];
[ $status, $body ] = varCall( $app, 'variant-standard', [ 'key' => 'bottom-strip', 'variant' => '', 'adopt' => true ] );
check( 'the footer is the build\'s: the same request a second time makes no backup and says none', $status === 200 && array_key_exists( 'backup', $body ) === false && ( glob( $dir. '/private/.backups/*' ) ?: [] ) === $backups );

// The screen of the lab (the action list) says what the website shows, as the list of the blocks does
check( 'the list of the whole lab has what the website shows: frames, the same map', ( function() use ( &$app, $frames ): bool { [ $status, $list ] = varCall( $app, 'list' ); return $status === 200 && ( $list['frames'] ?? null ) === $frames() && ( $list['frames']['footer']['block'] ?? '' ) === 'bottom-strip'; } )() );

// The footer of the project again, and the write of the working theme refused after the stamp was found right - another writer holds the lock, as one that saves while the backup is made does. Nothing is
// taken over and no backup is made: the write comes first, and the file stays the project's
file_put_contents( $templates. '/frame-footer.tpl', '<footer>Wieder meiner</footer>' );
$mapFile = $dir. '/private/data/theme/live/frames.php';
$map = (array) include $mapFile;
$map['files'] = array_values( array_diff( $map['files'], [ 'frame-footer.tpl' ] ) );
file_put_contents( $mapFile, '<?php return '. var_export( $map, true ). ';' );
varFresh( $app );
$tree = varTree( $dir );
$backups = glob( $dir. '/private/.backups/*' ) ?: [];
$mapBytes = (string) file_get_contents( $mapFile );
$lockFile = \Nino\Filesystem::path( $app, '/data' ). '/.locks/'. sha1( \Nino\Filesystem::lockKey( $app, Theme::LOCK ) ). '.lock';
$holder = fopen( $lockFile, 'c' );
flock( $holder, LOCK_EX );
[ $status, $body ] = varCall( $app, 'variant-standard', [ 'key' => 'bottom-strip', 'variant' => '', 'adopt' => true ] );
flock( $holder, LOCK_UN );
fclose( $holder );
check( 'a write that is refused with adopt: the refusal says busy, theme.json and the map are as they were, the template is the project\'s and not the build\'s, no backup is made', $status >= 400 && ( $body['code'] ?? '' ) === 'theme_busy' && varTree( $dir ) === $tree
	&& ( glob( $dir. '/private/.backups/*' ) ?: [] ) === $backups && (string) file_get_contents( $mapFile ) === $mapBytes && in_array( 'frame-footer.tpl', $owned(), true ) === false
	&& (string) file_get_contents( $templates. '/frame-footer.tpl' ) === '<footer>Wieder meiner</footer>' );

// The maintenance mode: the backup is refused, so nothing is written before it
$app['/nino/maintenance/status'] = true;
[ $status, $body ] = varCall( $app, 'variant-standard', [ 'key' => 'bottom-strip', 'variant' => '', 'adopt' => true ] );
$app['/nino/maintenance/status'] = false;
check( 'in the maintenance mode the takeover is refused with theme_frames_mode and nothing changes: no file, no backup, the template stays the project\'s', $status >= 400 && ( $body['code'] ?? '' ) === 'theme_frames_mode' && varTree( $dir ) === $tree
	&& ( glob( $dir. '/private/.backups/*' ) ?: [] ) === $backups && in_array( 'frame-footer.tpl', $owned(), true ) === false );
[ $status, $body ] = varCall( $app, 'variant-standard', [ 'key' => 'bottom-strip', 'variant' => '', 'adopt' => true ] );
check( 'and with the mode off the same request takes it over: backup, the template is the build\'s from the form', $status === 200 && ( $body['backup'] ?? '' ) !== '' && in_array( 'frame-footer.tpl', $owned(), true ) === true
	&& (string) file_get_contents( $templates. '/frame-footer.tpl' ) === ( $working()['blocks/bottom-strip/block.tpl'] ?? null ) );

// What pages choose: the words of the hook. A form a page chooses is named by it, and taking it away is hard
varCall( $app, 'variant-standard', [ 'key' => 'top-strip', 'variant' => 'quiet' ] );
$word = '';
foreach( \Nino\Modules\Theme\Frames::map( $app )['header']['words'] as $found => $form )
	if( $form['block'] === 'top-strip' && $form['variant'] === 'quiet' )
		$word = (string) $found;

$wordsOn = true;
\Nino\Callbacks::registerCallback( $app, Theme::USES, static function( array &$appData, mixed &$answer = null ) use ( &$wordsOn, &$word ): array {

	$answer = is_array( $answer ) === true ? $answer : [];

	return $wordsOn === false ? $answer : array_replace( $answer, [ 'words' => [ 'header' => [ $word => 2, 'nobody' => 5 ], 'footer' => [ 'default' => 3 ] ] ] );
} );
[ , $list ] = varCall( $app, 'block-list' );
check( 'the pages that choose the word of a form name it: the entry of the form and the one of its block count them as words, and a word the map has not names nothing here', $word !== '' && ( $list['uses']['forms']['top-strip']['quiet']['words'] ?? 0 ) === 2 && ( $list['uses']['blocks']['top-strip']['words'] ?? 0 ) === 2
	&& ( $list['uses']['forms']['top-strip']['']['words'] ?? 0 ) === 0 && ( $list['uses']['blocks']['bottom-strip']['words'] ?? 0 ) === 0 && ThemeLab::tally( $list['uses']['forms']['top-strip']['quiet'] ) === 2 );
$tree = varTree( $dir );
[ $status, $body ] = varCall( $app, 'variant-remove', [ 'key' => 'top-strip', 'variant' => 'quiet' ] );
check( 'a form that pages choose is not taken away without the word: 409, theme-lab_block_variant_used with the number of the pages, nothing written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_used' && ( $body['params'] ?? [] ) === [ 'quiet', 2 ] && varTree( $dir ) === $tree );
[ $status, $body ] = varCall( $app, 'variant-rename', [ 'key' => 'top-strip', 'variant' => 'quiet', 'to' => 'calm' ] );
check( 'nor is its key changed: 409, theme-lab_block_variant_used', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_variant_used' && varTree( $dir ) === $tree );
[ $status, $body ] = varCall( $app, 'block-rename', [ 'key' => 'top-strip', 'to' => 'top-bar', 'stamp' => Theme::stamp( $app ) ] );
check( 'nor the key of its block: 409, theme-lab_block_used - the word of the form is made of it', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_used' && varTree( $dir ) === $tree );
[ $status, $body ] = varCall( $app, 'variant-remove', [ 'key' => 'top-strip', 'variant' => 'quiet', 'hard' => true ] );
check( 'with the word a state is kept first, and the standard form that goes leaves block.tpl as the standard form - the header of the website is its template', $status === 200 && ( $body['hard'] ?? null ) === true && ( $body['state'] ?? '' ) !== '' && array_key_exists( 'standard', $meta( 'top-strip' ) ) === false
	&& (string) file_get_contents( $templates. '/frame-header.tpl' ) === ( $working()['blocks/top-strip/block.tpl'] ?? null ) && $named()['header'] === 'top-strip' );
$wordsOn = false;

echo "\nG. The right\n";

$tree = varTree( $dir );
$stamp = Theme::stamp( $app );

foreach( [ 'the right of Theme alone' => [ Theme::PERM ], 'no right' => [] ] as $label => $perms ) {

	ninoUser( $app, 'other-'. md5( $label ). '@example.com', $perms );
	$denied = [];

	foreach( [ 'variant-make' => [ 'key' => 'preise', 'label' => 'Intruder' ], 'variant-rename' => [ 'key' => 'preise', 'variant' => 'vier', 'label' => 'Moved' ], 'variant-order' => [ 'key' => 'preise', 'order' => [ 'drei-eins', 'vier' ] ],
		'variant-standard' => [ 'key' => 'preise', 'variant' => 'vier' ], 'variant-hidden' => [ 'key' => 'preise', 'variant' => 'vier', 'hidden' => true ], 'variant-remove' => [ 'key' => 'preise', 'variant' => 'vier', 'hard' => true ], 'block-unlisted' => [ 'key' => 'preise', 'unlisted' => true ], 'block-open' => [ 'key' => 'preise', 'variant' => 'vier' ], 'block-save' => [ 'key' => 'preise', 'variant' => 'vier', 'base' => $stamp ] ] as $action => $data ) {
		[ $status, $body ] = varCall( $app, $action, $data + [ 'stamp' => $stamp ] );
		$denied[$action] = $status === 403 && ( $body['code'] ?? '' ) === 'not_allowed';
	}

	check( 'with '. $label. ' every action of the variants is refused with 403 and writes nothing', array_filter( $denied ) === $denied && count( $denied ) === 9 && varTree( $dir ) === $tree );
}

ninoUser( $app, 'maker@example.com', [ ThemeLab::PERM ] );

foreach( [ 'variant-make' => [ 'key' => 'preise', 'label' => 'Late' ], 'variant-rename' => [ 'key' => 'preise', 'variant' => 'vier', 'label' => 'Moved' ], 'variant-order' => [ 'key' => 'preise', 'order' => [ 'drei-eins', 'vier' ] ], 'variant-standard' => [ 'key' => 'preise', 'variant' => 'vier' ], 'variant-hidden' => [ 'key' => 'preise', 'variant' => 'vier', 'hidden' => true ], 'variant-remove' => [ 'key' => 'preise', 'variant' => 'drei-eins', 'hard' => true ] ] as $action => $data ) {
	[ $status, $body ] = varCall( $app, $action, [ 'stamp' => 'f00f' ] + $data );
	$said['theme-lab_changed'] = $body['code'] ?? '';
	check( 'on a stamp the working theme has left '. $action. ' is 409 with the code theme-lab_changed and writes nothing', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_changed' && varTree( $dir ) === $tree );
}

echo "\nH. The words\n";

$codes = array_values( array_unique( array_filter( $said ) ) );
sort( $codes );
$own = array_values( array_filter( $codes, static fn( string $code ): bool => str_starts_with( $code, 'theme-lab_block_variant_' ) === true ) );
$expected = [ 'theme-lab_block_variant_key', 'theme-lab_block_variant_label', 'theme-lab_block_variant_most', 'theme-lab_block_variant_off', 'theme-lab_block_variant_order', 'theme-lab_block_variant_standard', 'theme-lab_block_variant_taken', 'theme-lab_block_variant_unknown', 'theme-lab_block_variant_used' ];
check( 'the refusals the suite saw are the variant codes the lab sends: '. implode( ', ', $own ), $own === $expected );

foreach( [ 'en_US', 'de_DE' ] as $locale ) {

	$has = array_values( array_filter( array_keys( $sentences[$locale] ), static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/error/theme-lab_block_variant_' ) === true ) );
	$has = array_map( static fn( string $key ): string => substr( $key, strlen( '[[/_admin/error/' ), -2 ), $has );
	sort( $has );
	check( 'every code has its sentence in '. $locale. ', and every sentence its code: '. count( $has ), $has === $own );
}

check( 'the sentences of the variants are the same ones in both languages by their keys, and none is empty', ( function() use ( $sentences ): bool {

	$keys = fn( string $locale ): array => array_values( array_filter( array_keys( $sentences[$locale] ), static fn( string $key ): bool => str_contains( $key, '/theme-lab/blocks/variants/' ) === true || str_contains( $key, 'theme-lab_block_variant_' ) === true ) );

	if( $keys( 'en_US' ) !== $keys( 'de_DE' ) || $keys( 'en_US' ) === [] )
		return false;

	foreach( [ 'en_US', 'de_DE' ] as $locale )
		foreach( $keys( $locale ) as $key )
			if( trim( (string) $sentences[$locale][$key] ) === '' )
				return false;

	return true;
} )() );
check( 'the occasion remove-variant has its word in both languages', isset( ( (array) include dirname( __DIR__, 2 ). '/Theme/text/en_US.php' )['[[/_admin/theme/occasion/remove-variant]]'] ) === true && isset( ( (array) include dirname( __DIR__, 2 ). '/Theme/text/de_DE.php' )['[[/_admin/theme/occasion/remove-variant]]'] ) === true );

ninoDone( $app );

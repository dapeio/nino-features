<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-pool-delivered-smoke.php		Contract test for the blocks the feature delivers in pool/<block>/: every one is a block to \Nino\Blocks::validate() with every feature of the catalogue switched on, the list of
 *																				the pool says the same of it, it is no block of the project, and the folder holds nothing else. The folder is not there while the maintainer has put no block in it:
 *																				the suite then says so and holds what it can - the check itself, with a block that is valid and two that are not
 *
 *																				A. the check: a block of a feature is valid, a block that names no place and one whose block.json says nothing are not
 *																				B. the folder pool/ of the feature: what is in it, and each block of it - valid, listed without a reason, not in the register of the blocks of the project
 *																				C. the looks of each block that has a parts/ folder: its part.json holds the contract and the looks, each look file belongs to a look it names, no part.css
 *																				D. the pool as a whole: its keys, the category, the look of the root and the forms of each block, the contact strip of the heads, the same word with the same bytes in every block,
 *																				   the looks of the earlier pool with the bytes of the fixture, the looks each template names, the empty column of the lite description foot, the class of the look in each rule
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-pool-delivered-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-pool-delivered-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$kernel = $root;

// The run of the part "the folder features/Rating/ is not there" is a second process of this file: the features directory is a constant of a process, and the other run points it at a copy that has no Rating
$withoutRating = (string) getenv( 'NINO_THEME_LAB_WITHOUT_RATING' );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $withoutRating !== '' ? $withoutRating : dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;

/** The next request: the register is read anew and the modules start */
function dlvRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Navigation' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of the panel, the body as an array */
function dlvCall( array &$appData, string $action, array $data = [] ): array {

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data + [ 'locale' => 'en_US' ], 'theme-lab/'. $action );

	return [ $status, (array) json_decode( (string) json_encode( $body ), true ) ];
}

/** The block.json of a block of the working theme, decoded */
function dlvWorkingJson( array &$appData, string $block ): array {

	return (array) json_decode( (string) ( Theme::current( $appData )['files']['blocks/'. $block. '/block.json'] ?? '' ), true );
}

/** Put a block of the pool into the working theme as a block of its own that has no key requires and only some of its forms, as a person who made it by hand has it */
function dlvOwnBlock( array &$appData, string $pool, string $block, array $keep, array $requires = [] ): bool {

	$files = dlvFilesOf( $pool. '/'. $block );
	$json = (array) json_decode( (string) $files['block.json'], true );
	$json['variants'] = array_intersect_key( (array) $json['variants'], array_flip( $keep ) );
	unset( $json['requires'] );

	// The kernel refuses a text or a picture slot that no template of the block reads: only what block.tpl and the forms that are kept read stays
	$read = \Nino\Blocks::validate( $appData, $block, Theme::blockParts( $files ) );
	$reads = [];

	foreach( is_array( $read ) === true ? array_merge( [ $read ], array_intersect_key( $read['variants'], array_flip( $keep ) ) ) : [] as $one )
		foreach( $one['slots'] as $slot )
			$reads[(string) $slot['name']] = true;

	$json['images'] = array_intersect_key( (array) $json['images'], $reads );

	if( $requires !== [] )
		$json['requires'] = $requires;

	$put = [ 'blocks/'. $block. '/block.json' => (string) json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n", 'blocks/'. $block. '/block.tpl' => $files['block.tpl'] ];

	foreach( $keep as $form )
		$put['blocks/'. $block. '/variants/'. $form. '.tpl'] = $files['variants/'. $form. '.tpl'];

	foreach( $files as $path => $bytes )
		if( str_starts_with( $path, 'text/' ) === true )
			$put['blocks/'. $block. '/'. $path] = (string) json_encode( array_intersect_key( (array) json_decode( $bytes, true ), $reads ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n";

	$w = Theme::write( $appData, $put, Theme::stamp( $appData ) );
	return $w['problem'] === null;
}

/** A fresh instance with the features of the keys on and a person who may use the lab */
function dlvInstance( string $name, array $keys ): array {

	$app = ninoSandbox( $name );

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( ninoSandboxDir( $app ). $sub ) === true || mkdir( ninoSandboxDir( $app ). $sub, 0777, true );

	foreach( $keys as $key )
		\Nino\Features::activate( $app, $key );

	dlvRestart( $app );
	ninoUser( $app, 'maker@example.com', [ ThemeLab::PERM ] );

	return $app;
}

/** Copy a folder with its files; a link is none */
function dlvCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( (array) scandir( $from ) as $name )
		if( $name !== '.' && $name !== '..' && is_link( $from. '/'. $name ) === false )
			is_dir( $from. '/'. $name ) === true ? dlvCopy( $from. '/'. $name, $to. '/'. $name ) : copy( $from. '/'. $name, $to. '/'. $name );
}

/** Remove a folder this test made */
function dlvRemove( string $dir ): void {

	foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false ? dlvRemove( $dir. '/'. $name ) : unlink( $dir. '/'. $name );

	@rmdir( $dir );
}

// The second process: a features directory that has no folder of Rating. The blocks that name Rating in requires are still listed and still drawn in their other forms, can be imported whole and form by form,
// and only the form that calls the component rests - with a feature that is installed and off it is the same
if( $withoutRating !== '' ) {

	$gone = ninoSandbox( 'theme-lab-pool-delivered-gone' );
	$goneDir = ninoSandboxDir( $gone );

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( $goneDir. $sub ) === true || mkdir( $goneDir. $sub, 0777, true );

	check( 'in this run the catalogue has no feature Rating', is_dir( NINO_FEATURES_DIR. '/Rating' ) === false && isset( \Nino\Features::all( $gone )['rating'] ) === false );

	foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] as $key )
		\Nino\Features::activate( $gone, $key );

	dlvRestart( $gone );
	ninoUser( $gone, 'maker@example.com', [ ThemeLab::PERM ] );
	[ $status, $answer ] = ninoCall( $gone, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'locale' => 'en_US' ], 'theme-lab/pool-list' );
	$rows = [];

	foreach( json_decode( (string) json_encode( $answer ), true )['blocks'] ?? [] as $row )
		if( $row['source']['key'] === 'pool' )
			$rows[$row['key']] = $row;

	foreach( [ 'hero-split' => [ 'image-left', 'image-full', 'trust-line' ], 'testimonials' => [ 'single', 'portrait' ] ] as $block => $older ) {

		$forms = array_column( (array) ( $rows[$block]['forms'] ?? [] ), 'key' );
		check( $block. ' is listed without a reason and has its older forms and the form rating', $status === 200 && ( $rows[$block]['reason'] ?? 'none' ) === '' && $forms === array_merge( [ '' ], $older, [ 'rating' ] ) );

		foreach( array_merge( [ '' ], $older ) as $form ) {

			[ $tileStatus, $tile ] = ninoCall( $gone, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'locale' => 'en_US', 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'variant' => $form, 'token' => '' ], 'theme-lab/pool-tile' );
			$tile = json_decode( (string) json_encode( $tile ), true );
			check( $block. ': the tile of the form "'. $form. '" is drawn', $tileStatus === 200 && ( $tile['state'] ?? '' ) === 'ok' );
		}

		[ $tileStatus, $tile ] = ninoCall( $gone, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'locale' => 'en_US', 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'variant' => 'rating', 'token' => '' ], 'theme-lab/pool-tile' );
		$tile = json_decode( (string) json_encode( $tile ), true );
		check( $block. ': only the tile of the form rating says off, with no sentence of the kernel', $tileStatus === 200 && ( $tile['state'] ?? '' ) === 'off' && isset( $tile['reason'] ) === false );

		[ $takeStatus, $taken ] = ninoCall( $gone, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'locale' => 'en_US', 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'stamp' => Theme::stamp( $gone ) ], 'theme-lab/pool-take' );
		check( $block. ' is imported whole, and the working theme has it with the key requires', $takeStatus === 200 && ( (array) json_decode( (string) ( Theme::current( $gone )['files']['blocks/'. $block. '/block.json'] ?? '' ), true ) )['requires'] === [ 'rating' ] );

		[ $takeStatus ] = ninoCall( $gone, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'locale' => 'en_US', 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'forms' => [ $older[0] ], 'stamp' => Theme::stamp( $gone ) ], 'theme-lab/pool-take' );
		check( $block. ': an older form is imported on its own', $takeStatus === 200 );
	}

	// A block of the working theme that has no requires and gets the form rating: the feature is joined to it, so that the block is read without the folder of Rating and only the form rests
	$fresh = dlvInstance( 'theme-lab-pool-delivered-gone-own', [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] );

	foreach( [ 'hero-split' => 'image-left', 'testimonials' => 'portrait' ] as $block => $older ) {

		$made = dlvOwnBlock( $fresh, NINO_FEATURES_DIR. '/ThemeLab/pool', $block, [ $older ] );
		[ $takeStatus ] = dlvCall( $fresh, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'forms' => [ 'rating' ], 'stamp' => Theme::stamp( $fresh ) ] );
		$row = \Nino\Blocks::all( $fresh )[$block] ?? [];
		check( $block. ': the form rating put to a block that has no requires brings the feature, and without the folder of Rating the block is read, its form '. $older. ' stays and only rating rests', $made === true && $takeStatus === 200 && dlvWorkingJson( $fresh, $block )['requires'] === [ 'rating' ] && ( $row['variants'][$older]['missing'] ?? null ) === [] && ( $row['variants']['rating']['missing'] ?? null ) === [ 'rating' ] );
	}

	\Nino\Filesystem::removeDir( ninoSandboxDir( $fresh ) );
	\Nino\Filesystem::removeDir( $goneDir );
	check( 'the second process ended without a warning', ninoWarnings() === [] );
	ninoDone( $gone );
}

/** The files of a folder, path below it => bytes; a link is none */
function dlvFilesOf( string $base ): array {

	$files = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && $file->isLink() === false )
			$files[substr( $file->getPathname(), strlen( $base ) + 1 )] = (string) file_get_contents( $file->getPathname() );

	ksort( $files );

	return $files;
}

/** Every node of a tree of \Nino\Markup::parse(), depth first */
function dlvNodes( array $nodes ): array {

	$out = [];

	foreach( $nodes as $node )
		if( isset( $node['n'] ) === true ) {
			$out[] = $node;
			$out = array_merge( $out, dlvNodes( (array) ( $node['c'] ?? [] ) ) );
		}

	return $out;
}

/** The attributes of the calls of a tree of \Nino\Markup::parse() that a component outside of $base carries: [ block path, component, attribute, value ] of each value that starts with / or . - the inside of a loop over a collection keeps its .field values. A value that starts with ~ is a text name and is allowed: the kernel reads it for a call that has no schema (a feature that is off) as a text of the block, so the block rests and is not refused */
function dlvForeignSources( array $nodes, array $base, bool $loop = false ): array {

	$out = [];

	foreach( $nodes as $node )
		if( isset( $node['n'] ) === true ) {

			if( in_array( $node['n'], $base, true ) === false )
				foreach( (array) ( $node['a'] ?? [] ) as $attribute => $value )
					if( is_string( $value ) === true && $value !== '' && strpos( '/.', $value[0] ) !== false && ( $loop === false || $value[0] !== '.' ) )
						$out[] = $node['n']. ' '. $attribute. '="'. $value. '"';

			$out = array_merge( $out, dlvForeignSources( (array) ( $node['c'] ?? [] ), $base, $loop || in_array( $node['n'], [ 'collection', 'collection-list' ], true ) ) );
		}

	return $out;
}

/** The selectors of the rules of a stylesheet, the rules inside an @media included: comments are cut, a prelude is split at the commas outside of brackets */
function dlvSelectors( string $css ): array {

	$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	$out = [];
	$prelude = '';

	for( $i = 0, $length = strlen( $css ); $i < $length; $i++ )
		if( $css[$i] === '{' ) {

			$head = trim( $prelude );
			$prelude = '';

			if( $head !== '' && $head[0] !== '@' ) {

				$depth = 0;
				$selector = '';

				foreach( str_split( $head ) as $char ) {

					$depth += $char === '(' || $char === '[' ? 1 : ( $char === ')' || $char === ']' ? -1 : 0 );

					if( $char === ',' && $depth === 0 ) {
						$out[] = trim( $selector );
						$selector = '';
					}
					else
						$selector .= $char;
				}

				$out[] = trim( $selector );
			}
		}
		elseif( $css[$i] === '}' || $css[$i] === ';' )
			$prelude = '';
		else
			$prelude .= $css[$i];

	return $out;
}

/** What the kernel says of the files of a block: '' where it reads them, its reason where it does not */
function dlvReason( array &$appData, string $key, array $files ): string {

	$read = \Nino\Blocks::validate( $appData, $key, Theme::blockParts( $files ) );

	return is_string( $read ) === true ? $read : '';
}

$appData = ninoSandbox( 'theme-lab-pool-delivered' );
$dir = ninoSandboxDir( $appData );

foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
	is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

// Every feature of the catalogue is on: a block of the pool may call the component of any of them
$off = [];

foreach( array_keys( \Nino\Features::all( $appData ) ) as $key )
	if( ( $result = \Nino\Features::activate( $appData, $key ) ) !== true )
		$off[$key] = (string) $result;

dlvRestart( $appData );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

echo "A. The check\n";

$heroFull = dlvFilesOf( dirname( __DIR__, 2 ). '/Basis/blocks/hero-full' );
check( 'the features of the lab are on, and so is every other one the catalogue has that this kernel runs', array_diff( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ], array_keys( \Nino\Features::all( $appData ) ) ) === [] && array_intersect( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ], array_keys( $off ) ) === [] );
check( 'a block of a feature is valid to the check', $heroFull !== [] && dlvReason( $appData, 'hero-full', $heroFull ) === '' );
check( 'a block that names no place is not', dlvReason( $appData, 'no-place', [ 'block.tpl' => "[section-wrap]\n[/section-wrap]" ] + $heroFull ) !== '' );
check( 'a block whose block.json says nothing is not', dlvReason( $appData, 'empty-json', [ 'block.json' => '{}' ] + $heroFull ) !== '' );

echo "\nB. The blocks the feature delivers\n";

$pool = dirname( __DIR__, 2 ). '/ThemeLab/pool';
$names = is_dir( $pool ) === true ? array_values( array_diff( (array) scandir( $pool ), [ '.', '..' ] ) ) : [];
$names = array_values( array_filter( $names, static fn( string $name ): bool => $name[0] !== '.' ) );

if( $names === [] )
	echo "  --  the feature delivers no block yet: features/ThemeLab/pool/ is ". ( is_dir( $pool ) === true ? 'empty' : 'not there' ). ", so there is none to hold to the kernel\n";

check( 'the folder holds folders of blocks and nothing else: no file, no link, and a name that is a key', array_filter( $names, static fn( string $name ): bool => is_dir( $pool. '/'. $name ) === false || is_link( $pool. '/'. $name ) === true || preg_match( '/^[a-z][a-z0-9-]*$/D', $name ) !== 1 ) === [] );

[ $status, $list ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'locale' => 'en_US' ], 'theme-lab/pool-list' );
$list = json_decode( (string) json_encode( $list ), true );
$rows = [];

foreach( $list['blocks'] ?? [] as $row )
	if( $row['source']['key'] === 'pool' )
		$rows[$row['key']] = $row;

$invalid = [];
$unlisted = [];

foreach( $names as $name ) {

	$files = dlvFilesOf( $pool. '/'. $name );
	$reason = isset( $files['block.json'] ) === true ? dlvReason( $appData, $name, $files ) : 'no block.json';

	if( $reason !== '' )
		$invalid[$name] = $reason;

	if( ( $rows[$name]['reason'] ?? 'not listed' ) !== '' )
		$unlisted[$name] = (string) ( $rows[$name]['reason'] ?? 'not listed' );
}

// The places the register reads blocks from are the project, the working theme and the features that bring a folder blocks/: this feature has none, and nothing else is a place
$origins = array_values( array_unique( array_column( \Nino\Blocks::all( $appData ), 'origin' ) ) );
$places = array_merge( [ 'project', 'theme' ], array_keys( array_filter( \Nino\Features::all( $appData ), static fn( array $feature ): bool => is_dir( $feature['dir']. '/blocks' ) === true ) ) );

// What block.json says of the standard form and of the hidden forms is what the list says of each form of a delivered block: a block that says nothing has block.tpl as its standard form and no hidden form
$told = [];

foreach( $names as $name ) {

	$json = (array) json_decode( (string) ( dlvFilesOf( $pool. '/'. $name )['block.json'] ?? '' ), true );
	$expect = [ '' => [ 'standard' => (string) ( $json['standard'] ?? '' ) === '', 'hidden' => ( $json['hidden'] ?? false ) === true ] ];

	foreach( (array) ( $json['variants'] ?? [] ) as $variant => $entry )
		$expect[(string) $variant] = [ 'standard' => (string) ( $json['standard'] ?? '' ) === (string) $variant, 'hidden' => ( $entry['hidden'] ?? false ) === true ];

	$forms = array_column( (array) ( $rows[$name]['forms'] ?? [] ), null, 'key' );

	if( array_keys( $forms ) !== array_keys( $expect ) || array_filter( $forms, static fn( array $form ): bool => array_diff_key( $form, [ 'key' => 1, 'label' => 1, 'standard' => 1, 'hidden' => 1 ] ) !== [] || array_keys( $form ) !== [ 'key', 'label', 'standard', 'hidden' ] ) !== [] )
		$told[$name] = 'forms';
	else
		foreach( $expect as $key => $flags )
			if( $forms[$key]['standard'] !== $flags['standard'] || $forms[$key]['hidden'] !== $flags['hidden'] )
				$told[$name] = $key;
}

check( 'the list says of each form of a delivered block whether it is the standard form and whether it is hidden, as its block.json does'. ( $told !== [] ? ': '. json_encode( $told ) : '' ), $names !== [] && $told === [] && array_filter( $names, static fn( string $name ): bool => ( $rows[$name]['forms'][0]['key'] ?? null ) !== '' ) === [] );
check( 'every block the feature delivers - '. count( $names ). ' - is a block to the kernel'. ( $invalid !== [] ? ': '. json_encode( $invalid ) : '' ), $status === 200 && $invalid === [] );
check( 'the list of the pool has each of them, as the feature\'s and with no reason, and no other block of the pool is listed', $unlisted === [] && array_diff( array_keys( array_filter( $rows, static fn( array $row ): bool => $row['own'] === false ) ), $names ) === [] );
check( 'no block the feature delivers is unlisted: none has the key in its block.json, and the list says of each that it is offered', $names !== [] && array_filter( $names, static fn( string $name ): bool => array_key_exists( 'unlisted', (array) json_decode( (string) ( dlvFilesOf( $pool. '/'. $name )['block.json'] ?? '' ), true ) ) === true || ( $rows[$name]['unlisted'] ?? null ) !== false ) === [] );
check( 'none of them is a block of the register of the project: it reads no place that is not the project, the working theme or a feature with a folder of blocks, and the folder pool/ is none', array_diff( $origins, $places ) === [] && in_array( 'theme-lab', $origins, true ) === false );
echo "\nC. The looks the delivered blocks bring\n";

$withParts = array_values( array_filter( $names, static fn( string $name ): bool => array_filter( array_keys( dlvFilesOf( $pool. '/'. $name ) ), static fn( string $path ): bool => str_starts_with( $path, 'parts/' ) === true ) !== [] ) );

if( $withParts === [] )
	echo "  --  no block the feature delivers brings parts/, so there is no look to hold to its part.json\n";

foreach( $withParts as $name ) {

	$files = dlvFilesOf( $pool. '/'. $name );
	$named = [];
	$extra = [];
	$stray = [];

	foreach( $files as $path => $bytes )
		if( preg_match( '#^parts/([a-z-]+)/part\.json$#D', $path, $found ) === 1 ) {

			$json = (array) json_decode( $bytes, true );

			if( array_diff( array_keys( $json ), [ 'contract', 'looks' ] ) !== [] )
				$extra[] = $path;

			foreach( (array) ( $json['looks'] ?? [] ) as $component => $looks )
				foreach( array_keys( (array) $looks ) as $look )
					$named['parts/'. $found[1]. '/looks/'. $component. '.'. $look. '.css'] = true;
		}

	foreach( array_keys( $files ) as $path )
		if( str_starts_with( $path, 'parts/' ) === true && str_ends_with( $path, '/part.json' ) === false && isset( $named[$path] ) === false )
			$stray[] = $path;

	check( $name. ': a part.json holds the contract and the looks and no more, and the list of the pool has no reason for the block with its looks', $extra === [] && ( $rows[$name]['reason'] ?? 'not listed' ) === '' );
	check( $name. ': every look file belongs to a look the part.json of its part names, and no part.css is delivered'. ( $stray !== [] ? ': '. json_encode( $stray ) : '' ), $stray === [] && array_filter( array_keys( $files ), static fn( string $path ): bool => str_ends_with( $path, '/part.css' ) === true ) === [] );
}

echo "\nD. The pool as a whole\n";

$fixtures = __DIR__. '/fixtures/pool';
$expect = [
	'header-bar' => [ 'header', 'header-wrap', 'line', true ], 'header-floating' => [ 'header', 'header-wrap', 'floating', true ], 'header-stacked' => [ 'header', 'header-wrap', 'stacked', true ],
	'header-overlay' => [ 'header', 'header-wrap', 'overlay', true ], 'header-pill' => [ 'header', 'header-wrap', 'pill-menu', true ], 'header-rail' => [ 'header', 'header-wrap', 'side-rail', true ],
	'footer-brand' => [ 'footer', 'footer-wrap', 'brand-contact', true ], 'footer-description' => [ 'footer', 'footer-wrap', 'description', true ], 'footer-centred' => [ 'footer', 'footer-wrap', 'centred', true ],
	'footer-sitemap' => [ 'footer', 'footer-wrap', 'sitemap', true ], 'footer-statement' => [ 'footer', 'footer-wrap', 'statement', true ], 'footer-panels' => [ 'footer', 'footer-wrap', 'two-panels', true ],
	'footer-row' => [ 'footer', 'footer-wrap', 'legal-row', false ], 'footer-bar' => [ 'footer', 'footer-wrap', 'bar', false ],
	'footer-cta' => [ 'footer', 'footer-wrap', 'centred', true ], 'footer-newsletter' => [ 'footer', 'footer-wrap', 'bar', true ],
];
// The blocks of pages: key => [ category, the names of its variants in the order of block.json ]; the root of every form is a section wrap whose id is the key
$pages = [
	'hero-split' => [ 'intro', [ 'image-left', 'image-full', 'trust-line', 'rating' ] ],
	'hero-form' => [ 'intro', [ 'on-image' ] ],
	'cta-band' => [ 'action', [ 'split', 'on-image', 'card' ] ],
	'services-cards' => [ 'offer', [ 'icons-3', 'icons-4', 'wide-2', 'list' ] ],
	'testimonials' => [ 'trust', [ 'single', 'portrait', 'rating' ] ],
	'stats-row' => [ 'trust', [ 'beside-text' ] ],
	'contact-split' => [ 'contact', [ 'form-left', 'map', 'details' ] ],
	'feature-rows' => [ 'content', [ 'three-rows', 'checklist' ] ],
	'steps' => [ 'content', [ 'four', 'stacked' ] ],
	'about-story' => [ 'content', [ 'two-pictures', 'figures' ] ],
	'team-grid' => [ 'content', [ 'cols-4', 'round', 'contact' ] ],
	'logo-band' => [ 'trust', [ 'grid', 'title-left' ] ],
	'faq' => [ 'content', [ 'side', 'contact' ] ],
	'icon-features' => [ 'offer', [ 'cols-4', 'beside', 'bar' ] ],
	'pricing-cards' => [ 'offer', [ 'two', 'list' ] ],
	'newsletter-band' => [ 'action', [ 'picture' ] ],
	'location-hours' => [ 'contact', [ 'map-top', 'no-map' ] ],
	'usp-bar' => [ 'trust', [ 'lines' ] ],
	'page-header-image' => [ 'intro', [ 'surface', 'slim' ] ],
	'hero-video' => [ 'intro', [ 'below' ] ],
	'posts-teaser' => [ 'content', [ 'list' ] ],
	'gallery-teaser' => [ 'content', [ 'mosaic' ] ],
	'jobs-list' => [ 'content', [ 'cards' ] ],
	'testimonial-slider' => [ 'trust', [ 'cards' ] ],
	'logo-slider' => [ 'trust', [ 'title-left' ] ],
	'stats-counter' => [ 'trust', [ 'beside-text' ] ],
	'tabs-content' => [ 'offer', [ 'beside', 'pictures' ] ],
	'slider-split' => [ 'content', [ 'top' ] ],
	'compare-split' => [ 'trust', [ 'wide', 'two' ] ],
	'events-teaser' => [ 'content', [ 'list', 'beside' ] ],
	'hero-slides' => [ 'intro', [ 'beside' ] ],
];
$containers = \Nino\Components::containers( $appData );
$parse = static fn( string $source ): array => \Nino\Markup::parse( $source, $containers );
$folders = [];

foreach( $names as $name )
	$folders[$name] = dlvFilesOf( $pool. '/'. $name );

$told = [];
$rootLooks = [];

foreach( $expect as $name => [ $category, $root, $look, $lite ] ) {

	$json = (array) json_decode( $folders[$name]['block.json'] ?? '', true );
	$forms = array_keys( (array) ( $json['variants'] ?? [] ) );

	if( ( $json['category'] ?? null ) !== $category )
		$told[$name] = 'category '. json_encode( $json['category'] ?? null );
	elseif( $forms !== ( $lite === true ? [ 'lite' ] : [] ) || array_keys( array_filter( $folders[$name] ?? [], static fn( string $path ): bool => str_starts_with( $path, 'variants/' ) === true, ARRAY_FILTER_USE_KEY ) ) !== ( $lite === true ? [ 'variants/lite.tpl' ] : [] ) )
		$told[$name] = 'forms '. json_encode( $forms );

	foreach( array_merge( [ 'block.tpl' ], $lite === true ? [ 'variants/lite.tpl' ] : [] ) as $path ) {

		$wrap = array_values( array_filter( $parse( $folders[$name][$path] ?? '' ), static fn( array $node ): bool => isset( $node['n'] ) === true ) );
		$rootLooks[$name. ':'. $path] = count( $wrap ) === 1 && $wrap[0]['n'] === $root && ( $wrap[0]['a']['id'] ?? '' ) === $category && ( $wrap[0]['a']['look'] ?? '' ) === $look;
	}
}

$listed = array_merge( array_keys( $expect ), array_keys( $pages ) );
check( 'the pool holds the sixteen blocks of heads and feet, the blocks of pages, and no other'. ( array_diff( $names, $listed ) !== [] ? ': '. json_encode( array_values( array_diff( $names, $listed ) ) ) : '' ), count( $names ) === 16 + count( $pages ) && array_diff( $names, $listed ) === [] && array_diff( $listed, $names ) === [] );
check( 'each block has its category and its forms: the standard form, and Lite where it has contact details to leave out'. ( $told !== [] ? ': '. json_encode( $told ) : '' ), $told === [] && count( $expect ) === 16 );
check( 'the root of each form of each block is the header or footer wrap with the look of its block'. ( array_filter( $rootLooks ) !== $rootLooks ? ': '. json_encode( array_keys( array_filter( $rootLooks, static fn( bool $ok ): bool => $ok === false ) ) ) : '' ), count( $rootLooks ) === 30 && array_filter( $rootLooks ) === $rootLooks );
$pageTold = [];

foreach( $pages as $name => [ $category, $variants ] ) {

	$json = (array) json_decode( $folders[$name]['block.json'] ?? '', true );
	$forms = array_keys( (array) ( $json['variants'] ?? [] ) );

	if( ( $json['category'] ?? null ) !== $category )
		$pageTold[$name] = 'category '. json_encode( $json['category'] ?? null );
	elseif( $forms !== $variants )
		$pageTold[$name] = 'forms '. json_encode( $forms );

	foreach( array_merge( [ 'block.tpl' ], array_map( static fn( string $form ): string => 'variants/'. $form. '.tpl', $variants ) ) as $path ) {

		$wrap = array_values( array_filter( $parse( $folders[$name][$path] ?? '' ), static fn( array $node ): bool => isset( $node['n'] ) === true ) );

		if( count( $wrap ) !== 1 || $wrap[0]['n'] !== 'section-wrap' || ( $wrap[0]['a']['id'] ?? '' ) !== $name )
			$pageTold[$name. ':'. $path] = 'root';
	}
}

check( 'each block of pages has its category and its forms, and the root of each form is a section wrap with the key as its id'. ( $pageTold !== [] ? ': '. json_encode( $pageTold ) : '' ), $pageTold === [] );
check( 'no key of the pool is a key of the register of the blocks', array_intersect( $names, array_keys( \Nino\Blocks::all( $appData ) ) ) === [] );

// The contact strip: the base form of a head has exactly one header-actions with the look strip and exactly one button, the lite form has no header-actions
$strips = [];

foreach( array_filter( $expect, static fn( array $row ): bool => $row[0] === 'header' ) as $name => $row ) {

	$base = dlvNodes( $parse( $folders[$name]['block.tpl'] ?? '' ) );
	$lite = dlvNodes( $parse( $folders[$name]['variants/lite.tpl'] ?? '' ) );
	$strip = array_filter( $base, static fn( array $node ): bool => $node['n'] === 'header-actions' && ( $node['a']['look'] ?? '' ) === 'strip' );
	$buttons = array_filter( $base, static fn( array $node ): bool => $node['n'] === 'button' );

	if( count( $strip ) !== 1 )
		$strips[$name] = 'strips '. count( $strip );
	elseif( count( $buttons ) !== 1 )
		$strips[$name] = 'buttons '. count( $buttons );
	elseif( array_filter( $lite, static fn( array $node ): bool => $node['n'] === 'header-actions' ) !== [] )
		$strips[$name] = 'lite has header-actions';
}

check( 'the base form of each head has one header-actions with the look strip and one button, its lite form has no header-actions'. ( $strips !== [] ? ': '. json_encode( $strips ) : '' ), $strips === [] && count( array_filter( $expect, static fn( array $row ): bool => $row[0] === 'header' ) ) === 6 );

// A source attribute of a component of a feature other than the base that starts with / or . is read only where that feature is on: with the feature off it makes the whole block refused, not off, and the tile
// shows a sentence of the kernel and no note that the block needs a feature. A ~name is read as a text of the block with or without the feature, so it is allowed (the sandbox at the end of this file holds that).
// Inside a loop over a collection a call reads .field and the loop reads /_placeholder, which leaves the block off
$base = \Nino\Features::componentNames( NINO_FEATURES_DIR. '/Basis' );
$sources = [];
$calls = 0;

foreach( $folders as $name => $folder )
	foreach( array_filter( $folder, static fn( string $path ): bool => $path === 'block.tpl' || str_starts_with( $path, 'variants/' ) === true, ARRAY_FILTER_USE_KEY ) as $path => $bytes ) {

		$calls += count( array_filter( dlvNodes( $parse( $bytes ) ), static fn( array $node ): bool => in_array( $node['n'], $base, true ) === false ) );

		foreach( dlvForeignSources( $parse( $bytes ), $base ) as $found )
			$sources[] = $name. '/'. $path. ': '. $found;
	}

check( 'no component of a feature other than the base carries a value that starts with / or . in a template of the pool, but a .field inside a loop over a collection'. ( $sources !== [] ? ': '. json_encode( array_slice( $sources, 0, 5 ) ) : '' ), $sources === [] && $base !== [] && in_array( 'section-wrap', $base, true ) === true && $calls >= 10 );

// The lite form of a head or a foot leaves the contact details of the project out: it reads nothing under /project/company/contact/
$contact = [];
$lites = 0;

foreach( array_keys( $expect ) as $name )
	if( isset( $folders[$name]['variants/lite.tpl'] ) === true ) {

		$lites++;

		foreach( dlvNodes( $parse( $folders[$name]['variants/lite.tpl'] ) ) as $node )
			foreach( array_merge( [ (string) ( $node['s'] ?? '' ) ], array_filter( array_values( (array) ( $node['a'] ?? [] ) ), 'is_string' ) ) as $value )
				if( str_contains( $value, '/project/company/contact/' ) === true )
					$contact[] = $name. ': '. $node['n']. ' '. $value;
	}

check( 'the lite form of each head and foot reads nothing under /project/company/contact/'. ( $contact !== [] ? ': '. json_encode( $contact ) : '' ), $contact === [] && $lites === count( array_filter( $expect, static fn( array $row ): bool => $row[3] === true ) ) && $lites >= 1 );

// The same word is the same bytes in every block: a look file that several blocks bring is one text, and the part.json of each says one entry for it
$files = [];
$entries = [];

foreach( $folders as $name => $folder )
	foreach( $folder as $path => $bytes )
		if( preg_match( '#^parts/([a-z-]+)/looks/([a-z-]+)\.([a-z-]+)\.css$#D', $path, $found ) === 1 ) {

			$files[$path][$name] = $bytes;
			$entries[$path][$name] = json_encode( ( (array) json_decode( $folder['parts/'. $found[1]. '/part.json'] ?? '', true ) )['looks'][$found[2]][$found[3]] ?? null );
		}

$shared = array_filter( $files, static fn( array $blocks ): bool => count( $blocks ) > 1 );
$differ = array_keys( array_filter( $shared, static fn( array $blocks ): bool => count( array_unique( $blocks ) ) > 1 ) );
$entryDiffer = array_keys( array_filter( $shared, static fn( array $blocks ): bool => false ) );

foreach( array_keys( $shared ) as $path )
	if( count( array_unique( $entries[$path] ) ) > 1 || in_array( 'null', $entries[$path], true ) === true )
		$entryDiffer[] = $path;

check( 'a look that several blocks bring has the same bytes in each of them, and the strip is in the six heads'. ( $differ !== [] ? ': '. json_encode( $differ ) : '' ), $differ === [] && count( $files['parts/header/looks/header-actions.strip.css'] ?? [] ) === 6 );
check( 'a look that several blocks bring has the same entry in the part.json of each of them'. ( $entryDiffer !== [] ? ': '. json_encode( $entryDiffer ) : '' ), $entryDiffer === [] && $shared !== [] );

// A look a block brings that the look pool has under the same name is that look: the bytes of its file and its entry are the ones of the look pool, so taking it from either place gives one result
$poolLooks = dirname( $pool ). '/pool-looks';
$poolDiffer = [];
$comparedFiles = 0;
$comparedEntries = 0;
$words = [];

foreach( $folders as $name => $folder )
	foreach( $folder as $path => $bytes ) {

		if( preg_match( '#^parts/([a-z-]+)/part\.json$#D', $path, $found ) === 1 )
			foreach( (array) ( ( (array) json_decode( $bytes, true ) )['looks'] ?? [] ) as $component => $looks )
				foreach( (array) $looks as $word => $entry ) {

					$words[$component][$word] = true;
					$base = $poolLooks. '/'. $component. '-'. $word. '/parts/'. $found[1];

					if( is_dir( $poolLooks. '/'. $component. '-'. $word ) === false )
						continue;

					$comparedEntries++;

					if( $entry !== ( ( (array) json_decode( (string) @file_get_contents( $base. '/part.json' ), true ) )['looks'][$component][$word] ?? null ) )
						$poolDiffer[] = $name. ': '. $component. '.'. $word. ' entry';
				}

		if( preg_match( '#^parts/([a-z-]+)/looks/([a-z-]+)\.([a-z-]+)\.css$#D', $path, $found ) === 1 && is_dir( $poolLooks. '/'. $found[2]. '-'. $found[3] ) === true ) {

			$comparedFiles++;

			if( $bytes !== @file_get_contents( $poolLooks. '/'. $found[2]. '-'. $found[3]. '/parts/'. $found[1]. '/looks/'. $found[2]. '.'. $found[3]. '.css' ) )
				$poolDiffer[] = $name. ': '. $found[2]. '.'. $found[3]. ' css';
		}
	}

check( 'a look that a block brings and the look pool has has the bytes of the look pool and its entry'. ( $poolDiffer !== [] ? ': '. json_encode( $poolDiffer ) : '' ), $poolDiffer === [] && $comparedFiles >= 1 && $comparedEntries >= $comparedFiles );

// A theme holds at most MAX_LOOKS looks of a component, so the blocks of the pool together bring no more words of a component than that
$most = array_map( 'count', $words );
arsort( $most );
check( 'the blocks of the pool together bring at most '. \Nino\Modules\ThemeLab\BlockPool::MAX_LOOKS. ' words of each component'. ( max( $most ?: [ 0 ] ) > \Nino\Modules\ThemeLab\BlockPool::MAX_LOOKS ? ': '. json_encode( array_filter( $most, static fn( int $count ): bool => $count > \Nino\Modules\ThemeLab\BlockPool::MAX_LOOKS ) ) : '' ), $words !== [] && max( $most ) <= \Nino\Modules\ThemeLab\BlockPool::MAX_LOOKS );

// The blocks of pages share a short list of looks; one more look needs the word of the owner of the pool. Heads and feet are not held to it
$budget = [
	'section-col' => [ 'outline', 'shadow', 'feature', 'stat' ], 'section-row' => [ 'ruled' ], 'section-subtitle' => [ 'kicker' ], 'image' => [ 'round' ], 'section-wrap' => [ 'slim' ],
	'accordion' => [ 'boxed' ], 'icon' => [ 'circle' ], 'tabs' => [ 'pills' ], 'slider' => [ 'cards' ], 'counter' => [ 'tile' ],
];
$beyond = [];

foreach( array_intersect_key( $folders, $pages ) as $name => $folder )
	foreach( $folder as $path => $bytes )
		if( preg_match( '#^parts/[a-z-]+/part\.json$#D', $path ) === 1 )
			foreach( (array) ( ( (array) json_decode( $bytes, true ) )['looks'] ?? [] ) as $component => $looks )
				foreach( array_keys( (array) $looks ) as $word )
					if( in_array( (string) $word, $budget[$component] ?? [], true ) === false )
						$beyond[] = $name. ': '. $component. '.'. $word;

check( 'a block of pages brings only looks of the budget of the pool'. ( $beyond !== [] ? ': '. json_encode( $beyond ) : '' ), $beyond === [] && count( array_intersect_key( $folders, $pages ) ) === count( $pages ) );

// The looks of the forms the earlier pool had keep their bytes and their entries (the fixtures hold that pool): a theme that has one of them from there shows the new block right
$wanted = [];

foreach( [ 'header-bar' => 'line', 'header-floating' => 'floating', 'header-stacked' => 'stacked', 'header-overlay' => 'overlay', 'header-pill' => 'pill-menu', 'header-rail' => 'side-rail' ] as $name => $look )
	$wanted[] = [ $name, 'header', 'header-wrap', $look ];

foreach( [ 'fade', 'pill' ] as $look )
	$wanted[] = [ 'header-bar', 'header', 'header-nav', $look ];

foreach( [ 'footer-brand' => 'brand-contact', 'footer-description' => 'description', 'footer-centred' => 'centred', 'footer-sitemap' => 'sitemap', 'footer-statement' => 'statement', 'footer-panels' => 'two-panels', 'footer-row' => 'legal-row' ] as $name => $look )
	$wanted[] = [ $name, 'footer', 'footer-wrap', $look ];

$old = [ 'header' => dlvFilesOf( $fixtures. '/seven-forms-header' ), 'footer' => dlvFilesOf( $fixtures. '/seven-forms-footer' ) ];
$oldJson = [ 'header' => (array) json_decode( $old['header']['parts/header/part.json'] ?? '', true ), 'footer' => (array) json_decode( $old['footer']['parts/footer/part.json'] ?? '', true ) ];
$wrong = [];

foreach( $wanted as [ $name, $group, $component, $look ] ) {

	$path = 'parts/'. $group. '/looks/'. $component. '.'. $look. '.css';
	$own = (array) json_decode( $folders[$name]['parts/'. $group. '/part.json'] ?? '', true );

	if( isset( $old[$group][$path] ) === false || ( $folders[$name][$path] ?? null ) !== $old[$group][$path] )
		$wrong[] = $name. ': '. $path;
	elseif( ( $own['looks'][$component][$look] ?? 'own' ) !== ( $oldJson[$group]['looks'][$component][$look] ?? 'fixture' ) )
		$wrong[] = $name. ': entry '. $component. '.'. $look;
}

check( 'the looks of the forms the earlier pool had have the bytes and the part.json entry of the fixture, the grounds of statement and two-panels included'. ( $wrong !== [] ? ': '. json_encode( $wrong ) : '' ), $wrong === [] && count( $wanted ) === 15 && ( $oldJson['footer']['looks']['footer-wrap']['statement']['ground'] ?? '' ) === 'dark' && ( $oldJson['footer']['looks']['footer-wrap']['two-panels']['ground'] ?? '' ) === 'dark' );

// Each look a template names is a look the block brings in its own part.json or one the component has of its own
$named = [];
$checked = 0;

foreach( $folders as $name => $folder ) {

	$own = [];

	foreach( $folder as $path => $bytes )
		if( preg_match( '#^parts/[a-z-]+/part\.json$#D', $path ) === 1 )
			foreach( (array) ( ( (array) json_decode( $bytes, true ) )['looks'] ?? [] ) as $component => $words )
				foreach( array_keys( (array) $words ) as $look )
					$own[$component][] = (string) $look;

	foreach( array_filter( $folder, static fn( string $path ): bool => $path === 'block.tpl' || str_starts_with( $path, 'variants/' ) === true, ARRAY_FILTER_USE_KEY ) as $path => $bytes )
		foreach( dlvNodes( $parse( $bytes ) ) as $node )
			if( isset( $node['a']['look'] ) === true ) {

				$checked++;

				if( in_array( (string) $node['a']['look'], array_merge( $own[$node['n']] ?? [], array_keys( \Nino\Components::looks( $appData, $node['n'] )['looks'] ) ), true ) === false )
					$named[] = $name. '/'. $path. ': '. $node['n']. ' look="'. $node['a']['look']. '"';
			}
}

check( 'each look that a template of the pool names is one the block brings or one the component has'. ( $named !== [] ? ': '. json_encode( $named ) : '' ), $named === [] && $checked >= 26 );

// Each look a block of pages brings in a part.json is named by one of its templates: a block brings what it uses and nothing else. Heads and feet bring looks to choose from
$unused = [];

foreach( array_intersect_key( $folders, $pages ) as $name => $folder ) {

	$used = [];

	foreach( array_filter( $folder, static fn( string $path ): bool => $path === 'block.tpl' || str_starts_with( $path, 'variants/' ) === true, ARRAY_FILTER_USE_KEY ) as $bytes )
		foreach( dlvNodes( $parse( $bytes ) ) as $node )
			if( isset( $node['a']['look'] ) === true )
				$used[$node['n']][(string) $node['a']['look']] = true;

	foreach( $folder as $path => $bytes )
		if( preg_match( '#^parts/[a-z-]+/part\.json$#D', $path ) === 1 )
			foreach( (array) ( ( (array) json_decode( $bytes, true ) )['looks'] ?? [] ) as $component => $words )
				foreach( array_keys( (array) $words ) as $look )
					if( isset( $used[$component][(string) $look] ) === false )
						$unused[] = $name. ': '. $component. '.'. $look;
}

check( 'each look a block of the pool brings is named by one of its templates'. ( $unused !== [] ? ': '. json_encode( $unused ) : '' ), $unused === [] );

// The blocks of logos keep a heading: the title of the first template is a section-title with the tag h2, so the block has an h2 of its own
$headed = [];

foreach( [ 'logo-band', 'logo-slider' ] as $name ) {

	$found = array_values( array_filter( dlvNodes( $parse( $folders[$name]['block.tpl'] ?? '' ) ), static fn( array $node ): bool => $node['n'] === 'section-title' && ( $node['a']['tag'] ?? '' ) === 'h2' && isset( $node['a']['look'] ) === false ) );

	if( count( $found ) !== 1 )
		$headed[] = $name;
}

check( 'the blocks of logos keep their heading: one section-title with the tag h2 and no look in block.tpl'. ( $headed !== [] ? ': '. json_encode( $headed ) : '' ), $headed === [] );

// The line above a title is a subtitle in the look kicker: no template of the pool sets a title in the look eyebrow, and the folder of that look is not in the pool of looks
$eyebrows = [];

foreach( $folders as $name => $folder )
	foreach( array_filter( $folder, static fn( string $path ): bool => $path === 'block.tpl' || str_starts_with( $path, 'variants/' ) === true, ARRAY_FILTER_USE_KEY ) as $path => $bytes )
		foreach( dlvNodes( $parse( $bytes ) ) as $node )
			if( ( $node['a']['look'] ?? '' ) === 'eyebrow' )
				$eyebrows[] = $name. '/'. $path. ': '. $node['n'];

check( 'no template of the pool names the look eyebrow, and the folder of the look pool has no entry of it'. ( $eyebrows !== [] ? ': '. json_encode( $eyebrows ) : '' ), $eyebrows === [] && is_dir( dirname( __DIR__ ). '/pool-looks/section-title-eyebrow' ) === false );

// The blocks of testimonials draw each quotation with the quote component, with its name and role as places of the block and the portrait of the one-portrait form as the image of the quote; the looks that quoted a column or a text are not in the pool, nor in the part of a block
$quoted = [];
$asked = [ 'testimonials' => [ 'block.tpl' => 3, 'variants/single.tpl' => 1, 'variants/portrait.tpl' => 1, 'variants/rating.tpl' => 3 ], 'testimonial-slider' => [ 'block.tpl' => 6, 'variants/cards.tpl' => 6 ] ];

foreach( $asked as $name => $paths )
	foreach( $paths as $path => $count ) {

		$nodes = dlvNodes( $parse( $folders[$name][$path] ?? '' ) );
		$quotes = array_values( array_filter( $nodes, static fn( array $node ): bool => $node['n'] === 'quote' ) );
		$image = $path === 'variants/portrait.tpl' ? '~portrait' : null;

		if( count( $quotes ) !== $count || count( array_filter( $nodes, static fn( array $node ): bool => $node['n'] === 'text' || ( $node['a']['look'] ?? '' ) === 'quote' ) ) !== 0 )
			$quoted[] = $name. '/'. $path. ': '. count( $quotes ). ' quotes';

		foreach( $quotes as $node )
			if( ( $node['s'] ?? '' ) !== '~quote' || ( $node['a']['name'] ?? '' ) !== '~name' || ( $node['a']['role'] ?? '' ) !== '~role' || ( $node['a']['image'] ?? null ) !== $image )
				$quoted[] = $name. '/'. $path. ': a quote with '. json_encode( [ $node['s'] ?? null, $node['a'] ?? null ] );
	}

foreach( [ 'testimonials', 'testimonial-slider' ] as $name )
	foreach( $folders[$name] as $path => $bytes )
		if( str_starts_with( $path, 'parts/' ) === true && str_contains( $bytes, '"quote"' ) === true )
			$quoted[] = $name. '/'. $path. ': a look of quote';

// The forms with a rating: the testimonials have a rating of five stars before each quote and none inside one, the hero has one rating after the button group in the column of the text, and neither says a number of votes
$rated = [];
$ratingsIn = static function( array $nodes ) use ( &$ratingsIn ): array {

	$found = [];
	$list = array_values( array_filter( $nodes, static fn( array $node ): bool => isset( $node['n'] ) === true ) );

	foreach( $list as $at => $node ) {

		if( $node['n'] === 'rating' )
			$found[] = [ 'next' => $list[$at + 1]['n'] ?? '', 'previous' => $list[$at - 1]['n'] ?? '', 'inside' => false, 'attributes' => $node['a'] ?? [] ];

		foreach( $ratingsIn( (array) ( $node['c'] ?? [] ) ) as $inner )
			$found[] = [ 'inside' => $node['n'] === 'quote' ] + $inner;
	}

	return $found;
};

foreach( [ 'testimonials' => 'quote', 'hero-split' => 'button-group' ] as $name => $beside ) {

	$ratings = $ratingsIn( $parse( $folders[$name]['variants/rating.tpl'] ?? '' ) );

	if( count( $ratings ) !== ( $name === 'testimonials' ? 3 : 1 ) || count( $ratingsIn( $parse( $folders[$name]['block.tpl'] ?? '' ) ) ) !== 0 )
		$rated[] = $name. ': '. count( $ratings ). ' ratings';

	foreach( $ratings as $rating )
		if( ( $name === 'testimonials' ? $rating['next'] : $rating['previous'] ) !== $beside || $rating['inside'] === true || isset( $rating['attributes']['count'] ) === true
			|| ( $name === 'testimonials' && ( ( $rating['attributes']['score'] ?? '' ) !== '5' || ( $rating['attributes']['show'] ?? '' ) !== 'stars' ) )
			|| ( $name === 'hero-split' && ( preg_match( '/^[0-4](\\.\\d)?$|^5$/D', (string) ( $rating['attributes']['score'] ?? '' ) ) !== 1 ) ) )
			$rated[] = $name. ': a rating with '. json_encode( $rating );
}

check( 'the form rating of the testimonials has the stars before each quote and not inside it, the one of the hero has the rating below the button group, and none names a number of votes'. ( $rated !== [] ? ': '. json_encode( $rated ) : '' ), $rated === [] );

// The looks of the pool of looks that name the word quote: only the form of the quote component, none of a column or a text
$quoteLooks = [];

foreach( glob( dirname( $pool ). '/pool-looks/*/parts/*/part.json' ) ?: [] as $file )
	foreach( (array) ( ( (array) json_decode( (string) file_get_contents( $file ), true ) )['looks'] ?? [] ) as $component => $words )
		foreach( array_keys( (array) $words ) as $word )
			if( str_contains( (string) $word, 'quote' ) === true || $component === 'quote' )
				$quoteLooks[] = $component. '.'. $word;

check( 'the blocks of testimonials draw each quotation with the quote component, name, role and portrait as its places, and bring no look for it; the pool of looks has the bar form of the component and no look of the word quote for a column or a text'. ( $quoted !== [] ? ': '. json_encode( $quoted ) : '' ), $quoted === [] && is_dir( $pool. '/testimonials/parts' ) === false && $quoteLooks === [ 'quote.bar' ] );

// The lite form of the description foot ends with an empty column: footer.css counts .footer-col:last-child as the column of the contact details, and without it that rule would meet the menu
$cols = array_values( array_filter( (array) ( $parse( $folders['footer-description']['variants/lite.tpl'] ?? '' )[0]['c'] ?? [] ), static fn( array $node ): bool => ( $node['n'] ?? '' ) === 'footer-col' ) );
$last = end( $cols );

check( 'the lite form of the foot with the description ends its columns with an empty one, after the column of the menu', count( $cols ) === 4 && is_array( $last ) === true && array_filter( (array) ( $last['c'] ?? [] ), static fn( array $node ): bool => isset( $node['n'] ) === true || trim( (string) ( $node['t'] ?? '' ) ) !== '' ) === [] && array_filter( (array) ( $cols[2]['c'] ?? [] ), static fn( array $node ): bool => ( $node['n'] ?? '' ) === 'footer-nav' ) !== [] );

// Every rule of the css of a look starts with the class of that look: the kernel does not ask it of the look of a component, and a rule that starts otherwise meets the forms of other looks
$loose = [];
$read = 0;

foreach( $folders as $name => $folder )
	foreach( $folder as $path => $bytes )
		if( preg_match( '#^parts/[a-z-]+/looks/([a-z-]+)\.([a-z-]+)\.css$#D', $path, $found ) === 1 ) {

			$selectors = dlvSelectors( $bytes );
			$read += count( $selectors );

			foreach( $selectors as $selector ) {

				$own = '\.'. preg_quote( $found[1], '/' ). '--look-'. preg_quote( $found[2], '/' ). '(?![a-z0-9-])';

				// A rule names the class of its own look, and starts with it, with the class of its component (.header-nav.header-nav--look-fade) or with the class of a look (the head a strip is meant for)
				$start = '\.(?:'. preg_quote( $found[1], '/' ). '(?![a-z0-9-])|[a-z][a-z0-9-]*--look-[a-z][a-z0-9-]*(?![a-z0-9-]))';

				if( preg_match( '/'. $own. '/', $selector ) !== 1 || preg_match( '/^'. $start. '/', $selector ) !== 1 )
					$loose[] = $name. '/'. $path. ': '. $selector;
			}
		}

check( 'every rule of the css of a look starts with the class of its look'. ( $loose !== [] ? ': '. json_encode( array_slice( $loose, 0, 5 ) ) : '' ), $loose === [] && $read > 100 );

// A project whose Tabs, Slider, Compare and Events were never switched on has only the features of the lab on: a block of the pool that calls a component of one of them rests, it is not refused. A fresh sandbox, because the register of a
// request keeps the schemas of a feature that was switched off in it, so switching Tabs off in the sandbox above would leave the block valid
$quiet = ninoSandbox( 'theme-lab-pool-delivered-quiet' );

foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
	is_dir( ninoSandboxDir( $quiet ). $sub ) === true || mkdir( ninoSandboxDir( $quiet ). $sub, 0777, true );

foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] as $key )
	\Nino\Features::activate( $quiet, $key );

dlvRestart( $quiet );
ninoUser( $quiet, 'maker@example.com', [ ThemeLab::PERM ] );
[ $status, $answer ] = ninoCall( $quiet, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'locale' => 'en_US' ], 'theme-lab/pool-list' );
$answer = json_decode( (string) json_encode( $answer ), true );
$refused = [];
$seen = 0;

foreach( $answer['blocks'] ?? [] as $row )
	if( $row['source']['key'] === 'pool' && in_array( $row['key'], $names, true ) === true ) {

		$seen++;

		if( $row['reason'] !== '' )
			$refused[$row['key']] = $row['reason'];
	}

check( 'with only the features of the lab on, no block of the pool is refused'. ( $refused !== [] ? ': '. json_encode( $refused ) : '' ), $status === 200 && $refused === [] && $seen === count( $names ) );

foreach( [ 'tabs-content' => [ 'Tabs', 'beside' ], 'slider-split' => [ 'Slider', 'top' ], 'compare-split' => [ 'Compare', 'wide' ], 'events-teaser' => [ 'Events', 'list' ], 'hero-slides' => [ 'Slider', 'beside' ], 'hero-split' => [ 'Rating', 'rating' ], 'testimonials' => [ 'Rating', 'rating' ] ] as $block => [ $feature, $variant ] ) {

	[ $tileStatus, $tile ] = ninoCall( $quiet, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'locale' => 'en_US', 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'variant' => $variant, 'token' => '' ], 'theme-lab/pool-tile' );
	$tile = json_decode( (string) json_encode( $tile ), true );
	check( 'with '. $feature. ' never switched on, '. $block. ' rests: the tile of its form '. $variant. ' says off and has no sentence of the kernel', $tileStatus === 200 && ( $tile['state'] ?? '' ) === 'off' && isset( $tile['reason'] ) === false );
}

\Nino\Filesystem::removeDir( ninoSandboxDir( $quiet ) );

// A form taken from the pool brings the features its block requires: into a theme that has no such block, into a block that has no requires, and not for a form that needs none
$every = array_keys( \Nino\Features::all( $appData ) );
$work = dlvInstance( 'theme-lab-pool-delivered-take', $every );
[ $takeStatus ] = dlvCall( $work, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'hero-split', 'forms' => [ 'rating' ], 'stamp' => Theme::stamp( $work ) ] );
check( 'the form rating taken into a theme that has no hero-split makes the block with requires and the form', $takeStatus === 200 && dlvWorkingJson( $work, 'hero-split' )['requires'] === [ 'rating' ] && array_key_exists( 'rating', dlvWorkingJson( $work, 'hero-split' )['variants'] ) === true );

$made = dlvOwnBlock( $work, $pool, 'testimonials', [ 'single' ] );
[ $olderStatus ] = dlvCall( $work, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'testimonials', 'forms' => [ 'portrait' ], 'stamp' => Theme::stamp( $work ) ] );
check( 'a form that needs no feature put to a block that has no requires leaves it without', $made === true && $olderStatus === 200 && array_key_exists( 'requires', dlvWorkingJson( $work, 'testimonials' ) ) === false );
[ $ratedStatus ] = dlvCall( $work, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'testimonials', 'forms' => [ 'rating' ], 'stamp' => Theme::stamp( $work ) ] );
check( 'the form rating put to it brings the feature: requires is rating, and the kernel reads the block with its three forms', $ratedStatus === 200 && dlvWorkingJson( $work, 'testimonials' )['requires'] === [ 'rating' ] && array_keys( \Nino\Blocks::all( $work )['testimonials']['variants'] ) === [ 'single', 'portrait', 'rating' ] );
[ $twiceStatus ] = dlvCall( $work, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'testimonials', 'forms' => [ 'rating' ], 'stamp' => Theme::stamp( $work ) ] );
check( 'the form rating taken a second time names the feature once, as the kernel takes it', $twiceStatus === 200 && dlvWorkingJson( $work, 'testimonials' )['requires'] === [ 'rating' ] );

[ $duplicateStatus, $duplicate ] = dlvCall( $work, 'pool-duplicate', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'testimonials', 'names' => [ 'en_US' => 'Quotes with stars', 'de_DE' => 'Zitate mit Sternen' ], 'stamp' => Theme::stamp( $work ) ] );
$copied = (array) json_decode( (string) @file_get_contents( ninoSandboxDir( $work ). '/private/data/theme-lab/pool/'. ( $duplicate['key'] ?? 'none' ). '/block.json' ), true );
check( 'a block of the pool duplicated into the own pool keeps requires', $duplicateStatus === 200 && ( $copied['requires'] ?? null ) === [ 'rating' ] && array_key_exists( 'rating', (array) ( $copied['variants'] ?? [] ) ) === true );
\Nino\Filesystem::removeDir( ninoSandboxDir( $work ) );

// A block that already names as many features as the kernel takes does not get a ninth from a form: nothing is written
$full = dlvInstance( 'theme-lab-pool-delivered-most', $every );
$eight = array_map( static fn( int $number ): string => 'absent-'. $number, range( 1, 8 ) );
$made = dlvOwnBlock( $full, $pool, 'testimonials', [ 'single' ], $eight );
$before = Theme::current( $full )['files'];
[ $mostStatus, $most ] = dlvCall( $full, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'testimonials', 'forms' => [ 'rating' ], 'stamp' => Theme::stamp( $full ) ] );
check( 'a form that would bring a ninth feature to a block is refused with 409 theme-lab_block_requires_most and the most, and nothing is written', $made === true && $mostStatus === 409 && ( $most['code'] ?? '' ) === 'theme-lab_block_requires_most' && ( $most['params'] ?? [] ) === [ 8 ] && Theme::current( $full )['files'] === $before );
\Nino\Filesystem::removeDir( ninoSandboxDir( $full ) );

// The folder features/Rating/ is not there: a second process of this file runs on a copy of the features that has no Rating (the run above has the feature installed, on and off)
$copy = sys_get_temp_dir(). '/nino-theme-lab-pool-delivered-'. bin2hex( random_bytes( 6 ) );
register_shutdown_function( static fn() => dlvRemove( $copy ) );

foreach( [ 'Basis', 'Design', 'Theme', 'Builder', 'ThemeLab' ] as $feature ) {

	dlvCopy( NINO_FEATURES_DIR. '/'. $feature, $copy. '/'. $feature );
	dlvRemove( $copy. '/'. $feature. '/tests' );
}

$child = proc_open( [ PHP_BINARY, __FILE__ ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, null, [ 'NINO_ROOT' => $kernel, 'NINO_THEME_LAB_WITHOUT_RATING' => $copy ] + getenv() );
$output = is_resource( $child ) === true ? (string) stream_get_contents( $pipes[1] ). (string) stream_get_contents( $pipes[2] ) : '';
$code = is_resource( $child ) === true ? proc_close( $child ) : -1;
$failed = array_values( array_filter( explode( "\n", $output ), static fn( string $line ): bool => str_starts_with( $line, 'FAIL' ) === true ) );
check( 'without the folder of the feature Rating the blocks that name it in requires are listed, drawn in their older forms and imported, and only their form rating rests'. ( $failed !== [] ? ': '. json_encode( $failed ) : '' ), $code === 0 && $failed === [] && preg_match( '/^(\d+) checks, 0 failed/m', $output, $found ) === 1 && (int) $found[1] >= 14 );

check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $appData );

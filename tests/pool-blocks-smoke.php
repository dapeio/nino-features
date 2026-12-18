<?php
declare(strict_types=1);

/**
 *	Nino features
 *	pool-blocks-smoke.php		Every block of the catalogue held to the rules of the block pool: the folders features/<Feature>/blocks/<block>/ and the folder features/ThemeLab/pool/<block>/ are read alike, with no list of keys,
 *													so that the suite is the same before and after a block moves from one to the other. Each block is a block to \Nino\Blocks::validate() with every feature on and its parts pass
 *													\Nino\Modules\ThemeLab\BlockPool::partsProblem(); its part.json holds the contract, the looks and the additions and no more; it speaks every language of the lab, has a category and the forms its block.json names, a root of its own that is one wrap of the side its category says, calls
 *													no component of another feature with a source that starts with / or ., and a head or a foot that reads the contact details of the project has a form that leaves them out. Its requires are exactly the
 *													features whose components its templates call, the feature it stands in and Basis left out. No key is twice in the catalogue.
 *
 *													The rules over several blocks go over all of them, whichever folder holds a block: a look or an addition that several blocks bring is the same bytes and the same entry in each, and the one the look pool
 *													(features/ThemeLab/pool-looks/) has under the same name; the blocks together bring at most \Nino\Modules\ThemeLab\BlockPool::MAX_LOOKS words of a component, because a theme holds no more and
 *													importing the blocks of two features must not fill it past the limit of the kernel; each look and each addition a template names is one its block brings or the component has, each one a block of
 *													pages brings is named, and each rule of the css of a look starts with the class of that look.
 *
 *													What holds only for the blocks of the lab (their id, the look at the root of a head or a foot, the list of the pool, the forms that rest without the feature of a component) stays in
 *													features/ThemeLab/tests/theme-lab-pool-delivered-smoke.php.
 *
 *													Reads features/ only, against the kernel NINO_ROOT names (default: ../nino).
 *
 *	Usage: php tests/pool-blocks-smoke.php
 *	       NINO_ROOT=/path/to/nino php tests/pool-blocks-smoke.php
 */

$repo = dirname( __DIR__ );
$root = getenv( 'NINO_ROOT' ) ?: dirname( $repo ). '/nino';
$root = realpath( $root ) ?: $root;

if( is_file( $root. '/tests/harness.php' ) === false ) {
	fwrite( STDERR, 'No Nino checkout with tests/harness.php at '. $root. ' - clone https://github.com/dapeio/nino beside this repository or set NINO_ROOT'. "\n" );
	exit( 2 );
}

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $repo. '/features' );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab\BlockPool;

/** The next request: the register is read anew and the modules start */
function pbsRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Navigation' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** The files of a folder, path below it => bytes; a link is none */
function pbsFilesOf( string $base ): array {

	$files = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && $file->isLink() === false )
			$files[substr( $file->getPathname(), strlen( $base ) + 1 )] = (string) file_get_contents( $file->getPathname() );

	ksort( $files );

	return $files;
}

/** Every node of a tree of \Nino\Markup::parse(), depth first */
function pbsNodes( array $nodes ): array {

	$out = [];

	foreach( $nodes as $node )
		if( isset( $node['n'] ) === true ) {
			$out[] = $node;
			$out = array_merge( $out, pbsNodes( (array) ( $node['c'] ?? [] ) ) );
		}

	return $out;
}

/** The attributes of the calls of a tree of \Nino\Markup::parse() that a component outside of $base carries: [ block path, component, attribute, value ] of each value that starts with / or . - the inside of a loop over a collection keeps its .field values. A value that starts with ~ is a text name and is allowed: the kernel reads it for a call that has no schema (a feature that is off) as a text of the block, so the block rests and is not refused */
function pbsForeignSources( array $nodes, array $base, bool $loop = false ): array {

	$out = [];

	foreach( $nodes as $node )
		if( isset( $node['n'] ) === true ) {

			if( in_array( $node['n'], $base, true ) === false )
				foreach( (array) ( $node['a'] ?? [] ) as $attribute => $value )
					if( is_string( $value ) === true && $value !== '' && strpos( '/.', $value[0] ) !== false && ( $loop === false || $value[0] !== '.' ) )
						$out[] = $node['n']. ' '. $attribute. '="'. $value. '"';

			$out = array_merge( $out, pbsForeignSources( (array) ( $node['c'] ?? [] ), $base, $loop || in_array( $node['n'], [ 'collection', 'collection-list' ], true ) ) );
		}

	return $out;
}

/** The selectors of the rules of a stylesheet, the rules inside an @media included: comments are cut, a prelude is split at the commas outside of brackets */
function pbsSelectors( string $css ): array {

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
function pbsReason( array &$appData, string $key, array $files ): string {

	$read = \Nino\Blocks::validate( $appData, $key, Theme::blockParts( $files ) );

	return is_string( $read ) === true ? $read : '';
}

$appData = ninoSandbox( 'pool-blocks' );
$dir = ninoSandboxDir( $appData );

foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
	is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

// Every feature of the catalogue is on: a block may call the component of any of them
$off = [];

foreach( array_keys( \Nino\Features::all( $appData ) ) as $key )
	if( ( $result = \Nino\Features::activate( $appData, $key ) ) !== true )
		$off[$key] = (string) $result;

pbsRestart( $appData );

echo "A. The blocks of the catalogue\n";

// Every folder of a block, wherever it lies: the blocks/ of each feature and the pool of the lab. A block is read by its folder: the key is the name of the folder, and the feature a block stands in is the
// one whose folder holds blocks/ - the pool has none, so a block of the pool may call the components of every feature but Basis and names each of them in requires
$owners = [];

foreach( \Nino\Features::all( $appData ) as $key => $feature )
	$owners[basename( (string) $feature['dir'] )] = (string) $key;

$blocks = [];

foreach( array_merge( glob( NINO_FEATURES_DIR. '/*/blocks/*', GLOB_ONLYDIR ) ?: [], glob( NINO_FEATURES_DIR. '/ThemeLab/pool/*', GLOB_ONLYDIR ) ?: [] ) as $folder )
	if( is_link( $folder ) === false ) {

		$pool = basename( dirname( $folder ) ) === 'pool';
		$feature = basename( dirname( $folder, 2 ) );
		$tag = $feature. '/'. basename( dirname( $folder ) ). '/'. basename( $folder );
		$files = pbsFilesOf( $folder );
		$blocks[$tag] = [
			'key'			=> basename( $folder ),
			'tag'			=> $tag,
			'pool'		=> $pool,
			'own'			=> $pool === true ? '' : ( $owners[$feature] ?? '' ),
			'files'		=> $files,
			'json'		=> (array) json_decode( (string) ( $files['block.json'] ?? '' ), true ),
		];
	}

ksort( $blocks );

if( array_filter( $blocks, static fn( array $block ): bool => $block['pool'] === true ) === [] )
	echo "  --  the feature ThemeLab delivers no block in pool/, so only the blocks of the features are read\n";

check( 'every feature of the catalogue is on, so that a block may call the component of any of them'. ( $off !== [] ? ': '. json_encode( $off ) : '' ), $off === [] && $owners !== [] );
check( 'the catalogue has blocks, and each is a folder with a block.json'. ( array_filter( $blocks, static fn( array $block ): bool => isset( $block['files']['block.json'] ) === false ) !== [] ? ': '. json_encode( array_keys( array_filter( $blocks, static fn( array $block ): bool => isset( $block['files']['block.json'] ) === false ) ) ) : '' ), $blocks !== [] && array_filter( $blocks, static fn( array $block ): bool => isset( $block['files']['block.json'] ) === false ) === [] );

$keys = array_count_values( array_column( $blocks, 'key' ) );
$twice = array_keys( array_filter( $keys, static fn( int $count ): bool => $count > 1 ) );
check( 'no key of a block is the key of another block of the catalogue, in a feature or in the pool'. ( $twice !== [] ? ': '. json_encode( $twice ) : '' ), $twice === [] );

echo "\nB. Each block\n";

// What the kernel says of each block: it validates with every feature on, and the looks and additions of its parts pass the checker of a theme
$invalid = [];

foreach( $blocks as $tag => $block )
	if( ( $reason = isset( $block['files']['block.json'] ) === true ? pbsReason( $appData, $block['key'], $block['files'] ) : 'no block.json' ) !== '' )
		$invalid[$tag] = $reason;
	elseif( ( $reason = BlockPool::partsProblem( $appData, $block['key'], $block['files'] ) ) !== '' )
		$invalid[$tag] = $reason;

check( 'every block of the catalogue - '. count( $blocks ). ' - is a block to the kernel and its parts pass the checker'. ( $invalid !== [] ? ': '. json_encode( array_slice( $invalid, 0, 5 ) ) : '' ), $blocks !== [] && $invalid === [] );

// The lab speaks the languages of its own text/: a block has its texts in each of them, and its name, its description and every label it gives - of the block, of a form, of a picture - in each, none
// empty. The kernel asks for en_US alone, so a block without a language is read and drawn in the other: only this rule sees it
$locales = array_map( static fn( string $file ): string => basename( $file, '.php' ), glob( NINO_FEATURES_DIR. '/ThemeLab/text/*.php' ) ?: [] );
sort( $locales );
$spoken = static fn( mixed $map ): bool => is_array( $map ) === true && array_diff( $locales, array_keys( $map ) ) === [] && array_filter( array_intersect_key( $map, array_flip( $locales ) ), static fn( mixed $text ): bool => is_string( $text ) === false || trim( $text ) === '' ) === [];
$mute = [];

foreach( $blocks as $tag => $block ) {

	$json = $block['json'];
	$texts = array_map( static fn( string $path ): string => basename( $path, '.json' ), array_values( array_filter( array_keys( $block['files'] ), static fn( string $path ): bool => str_starts_with( $path, 'text/' ) === true ) ) );
	sort( $texts );
	$labels = array_merge( [ 'name' => $json['name'] ?? null, 'description' => $json['description'] ?? null ], array_key_exists( 'label', $json ) === true ? [ 'label' => $json['label'] ] : [] );

	foreach( (array) ( $json['variants'] ?? [] ) as $form => $entry )
		if( is_array( $entry ) === true && array_key_exists( 'label', $entry ) === true )
			$labels['variants/'. $form] = $entry['label'];

	foreach( (array) ( $json['images'] ?? [] ) as $slot => $entry )
		if( is_array( $entry ) === true && array_key_exists( 'label', $entry ) === true )
			$labels['images/'. $slot] = $entry['label'];

	if( $texts !== $locales )
		$mute[$tag][] = 'text/ '. implode( ', ', $texts );

	foreach( $labels as $where => $map )
		if( $spoken( $map ) === false )
			$mute[$tag][] = $where;
}

check( 'every block has its texts, its name, its description and each label in each language of the lab'. ( $mute !== [] ? ': '. json_encode( array_slice( $mute, 0, 5 ) ) : '' ), $blocks !== [] && $locales !== [] && in_array( 'en_US', $locales, true ) === true && $mute === [] );

// Nothing below names a block, a form, a look or a number of them: what a block is - a head, a foot or a block of pages, its forms, the looks it brings, the features it requires - is read from its own
// block.json, its templates and its parts
$containers = \Nino\Components::containers( $appData );
$parse = static fn( string $source ): array => \Nino\Markup::parse( $source, $containers );
$wraps = \Nino\Blocks::wraps( $appData );

/** The templates of a block, path => source: block.tpl and the files of variants/ */
$templates = static fn( array $block ): array => array_filter( $block['files'], static fn( string $path ): bool => $path === 'block.tpl' || str_starts_with( $path, 'variants/' ) === true, ARRAY_FILTER_USE_KEY );

/** The side of a page a block stands on, by its category: header, footer, or page for every other */
$sideOf = static fn( array $block ): string => in_array( (string) ( $block['json']['category'] ?? '' ), [ 'header', 'footer' ], true ) === true ? (string) $block['json']['category'] : 'page';

/** The looks the parts of a block name: component => the words */
$looksOf = static function( array $block ): array {

	$own = [];

	foreach( $block['files'] as $path => $bytes )
		if( preg_match( '#^parts/[a-z-]+/part\.json$#D', $path ) === 1 )
			foreach( (array) ( ( (array) json_decode( $bytes, true ) )['looks'] ?? [] ) as $component => $words )
				foreach( array_keys( (array) $words ) as $look )
					$own[(string) $component][] = (string) $look;

	return $own;
};

/** The additions the parts of a block name: component => the words */
$modsOf = static function( array $block ): array {

	$own = [];

	foreach( $block['files'] as $path => $bytes )
		if( preg_match( '#^parts/[a-z-]+/part\.json$#D', $path ) === 1 )
			foreach( (array) ( ( (array) json_decode( $bytes, true ) )['mods'] ?? [] ) as $component => $words )
				foreach( array_keys( (array) $words ) as $word )
					$own[(string) $component][] = (string) $word;

	return $own;
};

// The category is one the kernel files a block under, and block.json names the files of variants/ and no other
$told = [];

foreach( $blocks as $tag => $block ) {

	$files = array_keys( array_filter( $block['files'], static fn( string $path ): bool => str_starts_with( $path, 'variants/' ) === true, ARRAY_FILTER_USE_KEY ) );
	$forms = array_map( static fn( string $form ): string => 'variants/'. $form. '.tpl', array_map( 'strval', array_keys( (array) ( $block['json']['variants'] ?? [] ) ) ) );
	sort( $files );
	sort( $forms );

	if( in_array( $block['json']['category'] ?? null, \Nino\Blocks::CATEGORIES, true ) === false )
		$told[$tag] = 'category '. json_encode( $block['json']['category'] ?? null );
	elseif( $files !== $forms || isset( $block['files']['block.tpl'] ) === false )
		$told[$tag] = 'forms '. json_encode( [ $files, $forms ] );
}

check( 'each block has a category of the kernel, a block.tpl and, for each form its block.json names, the template of that form and no other'. ( $told !== [] ? ': '. json_encode( array_slice( $told, 0, 5 ) ) : '' ), $told === [] && $blocks !== [] );

// The root of every form: one component, a wrap of the side the category says - the wrap of the header or of the footer, or of a page - with an id that is not empty. What the id is, for a block of the lab,
// the lab's own suite holds
$roots = [];

foreach( $blocks as $tag => $block ) {

	$side = $sideOf( $block );

	foreach( $templates( $block ) as $path => $source ) {

		$wrap = array_values( array_filter( $parse( $source ), static fn( array $node ): bool => isset( $node['n'] ) === true ) );

		if( count( $wrap ) !== 1 || ( $wraps[$wrap[0]['n']] ?? '' ) !== $side || trim( (string) ( $wrap[0]['a']['id'] ?? '' ) ) === '' )
			$roots[] = $tag. '/'. $path;
	}
}

check( 'the root of each form of each block is one wrap of the side its category says, with an id'. ( $roots !== [] ? ': '. json_encode( array_slice( $roots, 0, 8 ) ) : '' ), $roots === [] && $wraps !== [] && $blocks !== [] );

// A source attribute of a component of a feature other than the base that starts with / or . is read only where that feature is on: with the feature off it makes the whole block refused, not off, and the tile
// shows a sentence of the kernel and no note that the block needs a feature. A ~name is read as a text of the block with or without the feature, so it is allowed. Inside a loop over a collection a call reads
// .field and the loop reads /_placeholder, which leaves the block off
$base = \Nino\Features::componentNames( NINO_FEATURES_DIR. '/Basis' );
$sources = [];
$calls = 0;

foreach( $blocks as $tag => $block )
	foreach( $templates( $block ) as $path => $bytes ) {

		$calls += count( pbsNodes( $parse( $bytes ) ) );

		foreach( pbsForeignSources( $parse( $bytes ), $base ) as $found )
			$sources[] = $tag. '/'. $path. ': '. $found;
	}

// The names of the base are components of the register, so that the rule tells the base from the other features; and it went over the calls of the templates
check( 'no component of a feature other than the base carries a value that starts with / or . in a template of a block, but a .field inside a loop over a collection'. ( $sources !== [] ? ': '. json_encode( array_slice( $sources, 0, 5 ) ) : '' ), $sources === [] && $base !== [] && array_diff( $base, array_keys( $containers ) ) === [] && $calls > 0 );

// A head or a foot whose standard form reads the contact details of the project - anything under /project/company/contact/ - has a form that leaves them out: one that reads none of them
$reads = static function( string $source ) use ( $parse ): array {

	$found = [];

	foreach( pbsNodes( $parse( $source ) ) as $node )
		foreach( array_merge( [ (string) ( $node['s'] ?? '' ) ], array_filter( array_values( (array) ( $node['a'] ?? [] ) ), 'is_string' ) ) as $value )
			if( str_contains( $value, '/project/company/contact/' ) === true )
				$found[] = $node['n']. ' '. $value;

	return $found;
};
$contact = [];
$reading = 0;

foreach( $blocks as $tag => $block ) {

	$forms = [ '' => (string) ( $block['files']['block.tpl'] ?? '' ) ];

	foreach( array_keys( (array) ( $block['json']['variants'] ?? [] ) ) as $form )
		$forms[(string) $form] = (string) ( $block['files']['variants/'. $form. '.tpl'] ?? '' );

	if( $sideOf( $block ) === 'page' || $reads( $forms[''] ) === [] )
		continue;

	$reading++;

	if( array_filter( array_diff_key( $forms, [ '' => true ] ), static fn( string $source ): bool => $reads( $source ) === [] ) === [] )
		$contact[] = $tag;
}

if( $reading === 0 )
	echo "  --  no head and no foot reads the contact details in its standard form, so there is none to leave them out of\n";

check( 'a head or a foot whose standard form reads the contact details of the project has a form that reads none of them'. ( $contact !== [] ? ': '. json_encode( $contact ) : '' ), $contact === [] );

// requires: the features whose components the templates of a block call, the feature the block stands in and Basis left out - for a block of the pool of the lab no feature is left out but Basis - are the
// features its block.json names. A feature a block calls without naming it is a form the kernel refuses where the feature is not there; a feature it names and does not call is one a site would have to install for nothing
$owner = [];

foreach( \Nino\Features::all( $appData ) as $key => $feature )
	foreach( \Nino\Features::componentNames( (string) $feature['dir'] ) as $component )
		$owner[$component][] = (string) $key;

$needs = [];

foreach( $blocks as $tag => $block ) {

	$called = [];

	foreach( $templates( $block ) as $source )
		foreach( pbsNodes( $parse( $source ) ) as $node )
			foreach( $owner[$node['n']] ?? [] as $feature )
				$called[$feature] = true;

	$called = array_values( array_diff( array_keys( $called ), [ 'basis', $block['own'] ] ) );
	$named = (array) ( $block['json']['requires'] ?? [] );
	sort( $called );
	sort( $named );

	if( $called !== $named )
		$needs[$tag] = [ 'calls' => $called, 'requires' => $named ];
}

check( 'the requires of each block are the features whose components its templates call, without its own feature and without basis'. ( $needs !== [] ? ': '. json_encode( array_slice( $needs, 0, 5 ) ) : '' ), $needs === [] && $owner !== [] && $blocks !== [] );

echo "\nC. The looks and the additions the blocks bring\n";

// The parts of a block: its part.json holds the contract, the looks and the additions and no more, each look file belongs to a look a part.json names, and no part.css is brought
$extra = [];
$stray = [];
$withParts = 0;

foreach( $blocks as $tag => $block ) {

	$named = [];
	$withParts += array_filter( array_keys( $block['files'] ), static fn( string $path ): bool => str_starts_with( $path, 'parts/' ) === true ) !== [] ? 1 : 0;

	foreach( $block['files'] as $path => $bytes )
		if( preg_match( '#^parts/([a-z-]+)/part\.json$#D', $path, $found ) === 1 ) {

			if( array_diff( array_keys( (array) json_decode( $bytes, true ) ), [ 'contract', 'looks', 'mods' ] ) !== [] )
				$extra[] = $tag. '/'. $path;

			foreach( (array) ( ( (array) json_decode( $bytes, true ) )['looks'] ?? [] ) as $component => $looks )
				foreach( array_keys( (array) $looks ) as $look )
					$named['parts/'. $found[1]. '/looks/'. $component. '.'. $look. '.css'] = true;
		}

	foreach( array_keys( $block['files'] ) as $path )
		if( str_starts_with( $path, 'parts/' ) === true && str_ends_with( $path, '/part.json' ) === false && ( isset( $named[$path] ) === false || str_ends_with( $path, '/part.css' ) === true ) )
			$stray[] = $tag. '/'. $path;
}

if( $withParts === 0 )
	echo "  --  no block brings parts/, so there is no look to hold to its part.json\n";

check( 'a part.json of a block holds the contract, the looks and the additions and no more'. ( $extra !== [] ? ': '. json_encode( array_slice( $extra, 0, 5 ) ) : '' ), $extra === [] );
check( 'every look file of a block belongs to a look the part.json of its part names, and no part.css is brought'. ( $stray !== [] ? ': '. json_encode( array_slice( $stray, 0, 5 ) ) : '' ), $stray === [] );

// The files of a look and the entry of it in the part.json: the same word is the same bytes in every block that brings it, and the part.json of each says one entry for it
$files = [];
$entries = [];

foreach( $blocks as $tag => $block )
	foreach( $block['files'] as $path => $bytes )
		if( preg_match( '#^parts/([a-z-]+)/looks/([a-z-]+)\.([a-z-]+)\.css$#D', $path, $found ) === 1 ) {

			$files[$path][$tag] = $bytes;
			$entries[$path][$tag] = json_encode( ( (array) json_decode( $block['files']['parts/'. $found[1]. '/part.json'] ?? '', true ) )['looks'][$found[2]][$found[3]] ?? null );
		}

$shared = array_filter( $files, static fn( array $brought ): bool => count( $brought ) > 1 );
$differ = array_keys( array_filter( $shared, static fn( array $brought ): bool => count( array_unique( $brought ) ) > 1 ) );
$entryDiffer = [];

foreach( array_keys( $shared ) as $path )
	if( count( array_unique( $entries[$path] ) ) > 1 || in_array( 'null', $entries[$path], true ) === true )
		$entryDiffer[] = $path;

if( $shared === [] )
	echo "  --  no look file is brought by more than one block, so there is none to compare between blocks\n";

check( 'a look that several blocks bring has the same bytes in each of them'. ( $differ !== [] ? ': '. json_encode( $differ ) : '' ), $differ === [] );
check( 'a look that several blocks bring has the same entry in the part.json of each of them'. ( $entryDiffer !== [] ? ': '. json_encode( $entryDiffer ) : '' ), $entryDiffer === [] );

// The same holds for an addition: the entry of a word of a component is one in every block that brings it
$modEntries = [];

foreach( $blocks as $tag => $block )
	foreach( $block['files'] as $path => $bytes )
		if( preg_match( '#^parts/([a-z-]+)/part\.json$#D', $path ) === 1 )
			foreach( (array) ( ( (array) json_decode( $bytes, true ) )['mods'] ?? [] ) as $component => $words )
				foreach( (array) $words as $word => $entry )
					$modEntries[$component. '.'. $word][$tag] = json_encode( $entry );

$modDiffer = array_keys( array_filter( $modEntries, static fn( array $brought ): bool => count( array_unique( $brought ) ) > 1 ) );

if( array_filter( $modEntries, static fn( array $brought ): bool => count( $brought ) > 1 ) === [] )
	echo "  --  no addition is brought by more than one block, so there is none to compare between blocks\n";

check( 'an addition that several blocks bring has the same entry in the part.json of each of them'. ( $modDiffer !== [] ? ': '. json_encode( $modDiffer ) : '' ), $modDiffer === [] );
$modFiles = [];

foreach( $blocks as $tag => $block )
	foreach( array_keys( $block['files'] ) as $path )
		if( preg_match( '#^parts/[a-z-]+/looks/([a-z-]+)\.([a-z-]+)\.css$#D', $path, $found ) === 1 && in_array( $found[2], $modsOf( $block )[$found[1]] ?? [], true ) === true )
			$modFiles[] = $tag. '/'. $path;

check( 'an addition has tokens and nothing else in the part.json of a block, and no css file: no label, no ground'. ( $modFiles !== [] ? ': '. json_encode( $modFiles ) : '' ), array_filter( $modEntries, static fn( array $brought ): bool => array_filter( $brought, static fn( string $entry ): bool => array_keys( (array) json_decode( $entry, true ) ) !== [ 'tokens' ] ) !== [] ) === [] && $modFiles === [] );

// A look a block brings that the look pool has under the same name is that look: the bytes of its file and its entry are the ones of the look pool, so taking it from either place gives one result
$poolLooks = NINO_FEATURES_DIR. '/ThemeLab/pool-looks';
$poolDiffer = [];
$comparedFiles = 0;
$comparedEntries = 0;
$words = [];

foreach( $blocks as $tag => $block )
	foreach( $block['files'] as $path => $bytes ) {

		if( preg_match( '#^parts/([a-z-]+)/part\.json$#D', $path, $found ) === 1 )
			foreach( (array) ( ( (array) json_decode( $bytes, true ) )['looks'] ?? [] ) as $component => $looks )
				foreach( (array) $looks as $word => $entry ) {

					$words[$component][$word] = true;
					$from = $poolLooks. '/'. $component. '-'. $word. '/parts/'. $found[1];

					if( is_dir( $poolLooks. '/'. $component. '-'. $word ) === false )
						continue;

					$comparedEntries++;

					if( $entry !== ( ( (array) json_decode( (string) @file_get_contents( $from. '/part.json' ), true ) )['looks'][$component][$word] ?? null ) )
						$poolDiffer[] = $tag. ': '. $component. '.'. $word. ' entry';
				}

		if( preg_match( '#^parts/([a-z-]+)/looks/([a-z-]+)\.([a-z-]+)\.css$#D', $path, $found ) === 1 && is_dir( $poolLooks. '/'. $found[2]. '-'. $found[3] ) === true ) {

			$comparedFiles++;

			if( $bytes !== @file_get_contents( $poolLooks. '/'. $found[2]. '-'. $found[3]. '/parts/'. $found[1]. '/looks/'. $found[2]. '.'. $found[3]. '.css' ) )
				$poolDiffer[] = $tag. ': '. $found[2]. '.'. $found[3]. ' css';
		}
	}

// An addition a block brings that the look pool has under the same name (mod-<component>-<word>) is that addition: the tokens are the ones of the look pool
$comparedMods = 0;

foreach( $blocks as $tag => $block )
	foreach( $block['files'] as $path => $bytes )
		if( preg_match( '#^parts/([a-z-]+)/part\.json$#D', $path, $found ) === 1 )
			foreach( (array) ( ( (array) json_decode( $bytes, true ) )['mods'] ?? [] ) as $component => $mods )
				foreach( (array) $mods as $word => $entry ) {

					$from = $poolLooks. '/mod-'. $component. '-'. $word. '/parts/'. $found[1];

					if( is_dir( $poolLooks. '/mod-'. $component. '-'. $word ) === false )
						continue;

					$comparedMods++;

					if( $entry !== ( ( (array) json_decode( (string) @file_get_contents( $from. '/part.json' ), true ) )['mods'][$component][$word] ?? null ) )
						$poolDiffer[] = $tag. ': '. $component. '.'. $word. ' addition';
				}

if( $comparedMods === 0 )
	echo "  --  no addition a block brings is one the look pool has under the same name, so there is none to compare with the look pool\n";

if( $comparedEntries === 0 )
	echo "  --  no look a block brings is one the look pool has under the same name, so there is none to compare with the look pool\n";

check( 'a look or an addition that a block brings and the look pool has has the bytes of the look pool and its entry'. ( $poolDiffer !== [] ? ': '. json_encode( array_slice( $poolDiffer, 0, 5 ) ) : '' ), $poolDiffer === [] && $comparedEntries >= $comparedFiles );

// A theme holds at most MAX_LOOKS looks of a component, so the blocks of the catalogue together bring no more words of a component than that: the import of the blocks of two features must not fill a theme past
// the limit of the kernel, whichever folder holds the blocks
$most = array_map( 'count', $words );
arsort( $most );
check( 'the blocks of the catalogue together bring at most '. BlockPool::MAX_LOOKS. ' words of each component'. ( max( $most ?: [ 0 ] ) > BlockPool::MAX_LOOKS ? ': '. json_encode( array_filter( $most, static fn( int $count ): bool => $count > BlockPool::MAX_LOOKS ) ) : '' ), $most !== [] && max( $most ) <= BlockPool::MAX_LOOKS );

// Each look a template names is a look the block brings in its own part.json or one the component has of its own
$named = [];

foreach( $blocks as $tag => $block ) {

	$own = $looksOf( $block );

	foreach( $templates( $block ) as $path => $bytes )
		foreach( pbsNodes( $parse( $bytes ) ) as $node )
			if( isset( $node['a']['look'] ) === true && in_array( (string) $node['a']['look'], array_merge( $own[$node['n']] ?? [], array_keys( \Nino\Components::looks( $appData, $node['n'] )['looks'] ) ), true ) === false )
				$named[] = $tag. '/'. $path. ': '. $node['n']. ' look="'. $node['a']['look']. '"';
}

check( 'each look that a template of a block names is one the block brings or one the component has'. ( $named !== [] ? ': '. json_encode( array_slice( $named, 0, 5 ) ) : '' ), $named === [] );

// Each addition a template names is one the block brings in its own part.json: a block calls nothing it does not carry (the word is not a look of the component beside)
$namedMods = [];

foreach( $blocks as $tag => $block ) {

	$own = $modsOf( $block );

	foreach( $templates( $block ) as $path => $bytes )
		foreach( pbsNodes( $parse( $bytes ) ) as $node )
			foreach( isset( $node['a']['mod'] ) === true ? preg_split( '/\s+/', trim( (string) $node['a']['mod'] ) ) : [] as $word )
				if( in_array( $word, $own[$node['n']] ?? [], true ) === false )
					$namedMods[] = $tag. '/'. $path. ': '. $node['n']. ' mod="'. $word. '"';
}

check( 'each addition that a template of a block names is one the block brings'. ( $namedMods !== [] ? ': '. json_encode( array_slice( $namedMods, 0, 5 ) ) : '' ), $namedMods === [] );

// Each look a block of pages brings in a part.json is named by one of its templates: a block brings what it uses and nothing else. Heads and feet bring looks to choose from
$unused = [];

foreach( $blocks as $tag => $block ) {

	if( $sideOf( $block ) !== 'page' )
		continue;

	$used = [];

	foreach( $templates( $block ) as $bytes )
		foreach( pbsNodes( $parse( $bytes ) ) as $node )
			if( isset( $node['a']['look'] ) === true )
				$used[$node['n']][(string) $node['a']['look']] = true;

	foreach( $looksOf( $block ) as $component => $looks )
		foreach( $looks as $look )
			if( isset( $used[$component][$look] ) === false )
				$unused[] = $tag. ': '. $component. '.'. $look;
}

check( 'each look a block of pages brings is named by one of its templates'. ( $unused !== [] ? ': '. json_encode( array_slice( $unused, 0, 5 ) ) : '' ), $unused === [] );

// Each addition a block of pages brings is named by one of its templates
$unusedMods = [];

foreach( $blocks as $tag => $block ) {

	if( $sideOf( $block ) !== 'page' )
		continue;

	$used = [];

	foreach( $templates( $block ) as $bytes )
		foreach( pbsNodes( $parse( $bytes ) ) as $node )
			foreach( isset( $node['a']['mod'] ) === true ? preg_split( '/\s+/', trim( (string) $node['a']['mod'] ) ) : [] as $word )
				$used[$node['n']][$word] = true;

	foreach( $modsOf( $block ) as $component => $mods )
		foreach( $mods as $word )
			if( isset( $used[$component][$word] ) === false )
				$unusedMods[] = $tag. ': '. $component. '.'. $word;
}

check( 'each addition a block of pages brings is named by one of its templates'. ( $unusedMods !== [] ? ': '. json_encode( array_slice( $unusedMods, 0, 5 ) ) : '' ), $unusedMods === [] );

// Every rule of the css of a look starts with the class of that look: the kernel does not ask it of the look of a component, and a rule that starts otherwise meets the forms of other looks
$loose = [];

foreach( $blocks as $tag => $block )
	foreach( $block['files'] as $path => $bytes )
		if( preg_match( '#^parts/[a-z-]+/looks/([a-z-]+)\.([a-z-]+)\.css$#D', $path, $found ) === 1 )
			foreach( pbsSelectors( $bytes ) as $selector ) {

				$own = '\.'. preg_quote( $found[1], '/' ). '--look-'. preg_quote( $found[2], '/' ). '(?![a-z0-9-])';

				// A rule names the class of its own look, and starts with it, with the class of its component (.header-nav.header-nav--look-fade) or with the class of a look (the head a strip is meant for)
				$start = '\.(?:'. preg_quote( $found[1], '/' ). '(?![a-z0-9-])|[a-z][a-z0-9-]*--look-[a-z][a-z0-9-]*(?![a-z0-9-]))';

				if( preg_match( '/'. $own. '/', $selector ) !== 1 || preg_match( '/^'. $start. '/', $selector ) !== 1 )
					$loose[] = $tag. '/'. $path. ': '. $selector;
			}

check( 'every rule of the css of a look starts with the class of its look'. ( $loose !== [] ? ': '. json_encode( array_slice( $loose, 0, 5 ) ) : '' ), $loose === [] );

check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $appData );

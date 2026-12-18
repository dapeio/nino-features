<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-pool-delivered-smoke.php		Contract test for the blocks the feature delivers in pool/<block>/: every one is a block to \Nino\Blocks::validate() with every feature of the catalogue switched on, the list of
 *																				the pool says the same of it, it is no block of the project, and the folder holds nothing else. The folder is not there while the maintainer has put no block in it:
 *																				the suite then says so and holds what it can - the check itself, with a block that is valid and two that are not
 *
 *																				Nothing here names a block, a form or a look of the pool, or counts them: every rule goes over what the folder holds and reads what it needs of a block from the block's
 *																				own block.json, templates and parts, so that a block more, a form more, another look or another css is no line of this suite
 *
 *																				A. the check: a block of a feature is valid, a block that names no place and one whose block.json says nothing are not
 *																				B. the folder pool/ of the feature: what is in it, and each block of it - valid, listed without a reason, in each language of the lab, not in the register of the blocks of the project
 *																				C. the looks of each block that has a parts/ folder: its part.json holds the contract and the looks, each look file belongs to a look it names, no part.css
 *																				D. the pool as a whole: the category and the forms of each block, the root of each form, the form of a head or a foot without the contact details, the same word with the same bytes in every
 *																				   block and in the look pool, the looks each template names and each block of pages uses, the class of the look in each rule
 *																				E. a project that has the features of the lab alone: the forms that rest and the ones that are drawn; a form that brings the feature its block requires, shown on the
 *																				   first block of the pool that has such a form; and the same without the folders of the other features, in a second process
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-pool-delivered-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-pool-delivered-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$kernel = $root;

// The run of the part "the folders of the other features are not there" is a second process of this file: the features directory is a constant of a process, and the other run points it at a copy that
// holds the features of the lab and no other
$bare = (string) getenv( 'NINO_THEME_LAB_POOL_BARE' );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $bare !== '' ? $bare : dirname( __DIR__, 2 ) );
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

// The second process: a features directory that holds the features of the lab and no other. A block of the pool that names in requires a feature whose folder is not there is still listed and still
// drawn in the forms that call no component of it, can be imported whole and form by form, and only a form that calls such a component rests - with a feature that is installed and off it is the same.
// Which blocks these are, which forms they have and which of the forms call what, is read from the pool
if( $bare !== '' ) {

	$gone = ninoSandbox( 'theme-lab-pool-delivered-bare' );
	$goneDir = ninoSandboxDir( $gone );
	$lab = [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ];

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( $goneDir. $sub ) === true || mkdir( $goneDir. $sub, 0777, true );

	check( 'in this run the catalogue has the features of the lab and no other, and the block pool with its blocks', array_diff( array_keys( \Nino\Features::all( $gone ) ), $lab ) === [] && array_diff( $lab, array_keys( \Nino\Features::all( $gone ) ) ) === []
		&& glob( NINO_FEATURES_DIR. '/ThemeLab/pool/*/block.json' ) !== [] );

	foreach( $lab as $key )
		\Nino\Features::activate( $gone, $key );

	dlvRestart( $gone );
	ninoUser( $gone, 'maker@example.com', [ ThemeLab::PERM ] );
	[ $status, $answer ] = ninoCall( $gone, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'locale' => 'en_US' ], 'theme-lab/pool-list' );
	$rows = [];

	foreach( json_decode( (string) json_encode( $answer ), true )['blocks'] ?? [] as $row )
		if( $row['source']['key'] === 'pool' )
			$rows[$row['key']] = $row;

	// The blocks that name in requires a feature this run has not, each with its files and what its block.json says
	$pool = NINO_FEATURES_DIR. '/ThemeLab/pool';
	$needy = [];

	foreach( is_dir( $pool ) === true ? array_diff( (array) scandir( $pool ), [ '.', '..' ] ) : [] as $block ) {

		$files = dlvFilesOf( $pool. '/'. $block );
		$json = (array) json_decode( (string) ( $files['block.json'] ?? '' ), true );

		if( array_diff( (array) ( $json['requires'] ?? [] ), $lab ) !== [] )
			$needy[(string) $block] = [ $files, $json ];
	}

	if( $needy === [] )
		echo "  --  no block of the pool names in requires a feature that is none of the lab, so there is none to draw without the folder of its feature\n";

	foreach( $needy as $block => [ $files, $json ] ) {

		$forms = dlvForms( $files );
		$keys = array_map( 'strval', array_keys( $forms ) );
		$rests = array_values( array_filter( $keys, static fn( string $form ): bool => dlvAbsent( $gone, $forms[$form] ) !== [] ) );
		$stays = array_values( array_diff( $keys, $rests, [ '' ] ) );

		check( $block. ' is listed without a reason and has the forms of its block.json', $status === 200 && ( $rows[$block]['reason'] ?? 'none' ) === '' && array_column( (array) ( $rows[$block]['forms'] ?? [] ), 'key' ) === $keys );

		$wrong = [];

		foreach( $keys as $form ) {

			[ $tileStatus, $tile ] = ninoCall( $gone, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'locale' => 'en_US', 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'variant' => $form, 'token' => '' ], 'theme-lab/pool-tile' );
			$tile = json_decode( (string) json_encode( $tile ), true );

			if( $tileStatus !== 200 || ( $tile['state'] ?? '' ) !== ( in_array( $form, $rests, true ) === true ? 'off' : 'ok' ) || ( in_array( $form, $rests, true ) === true && isset( $tile['reason'] ) === true ) )
				$wrong[] = '"'. $form. '" '. json_encode( [ $tileStatus, $tile['state'] ?? null ] );
		}

		check( $block. ': the tile of each form that calls no component of a feature that is gone is drawn, and only the tile of a form that calls one says off, with no sentence of the kernel'. ( $wrong !== [] ? ': '. implode( ', ', $wrong ) : '' ), $wrong === [] );

		[ $takeStatus, $taken ] = ninoCall( $gone, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'locale' => 'en_US', 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'stamp' => Theme::stamp( $gone ) ], 'theme-lab/pool-take' );
		check( $block. ' is imported whole, and the working theme has it with the key requires as its block.json says it', $takeStatus === 200 && ( dlvWorkingJson( $gone, $block )['requires'] ?? null ) === $json['requires'] );

		if( $stays !== [] ) {
			[ $takeStatus ] = ninoCall( $gone, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'locale' => 'en_US', 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'forms' => [ $stays[0] ], 'stamp' => Theme::stamp( $gone ) ], 'theme-lab/pool-take' );
			check( $block. ': a form that calls no component of a feature that is gone is imported on its own', $takeStatus === 200 );
		}
	}

	// A block of the working theme that has no requires and gets a form that calls a component of the feature: the feature is joined to it, so that the block is read without the folder of the feature and only the form rests
	$fresh = dlvInstance( 'theme-lab-pool-delivered-bare-own', $lab );
	$joined = 0;

	foreach( $needy as $block => [ $files, $json ] ) {

		$forms = dlvForms( $files );
		$keys = array_map( 'strval', array_keys( $forms ) );
		$rests = array_values( array_filter( $keys, static fn( string $form ): bool => dlvAbsent( $fresh, $forms[$form] ) !== [] ) );
		$stays = array_values( array_diff( $keys, $rests, [ '' ] ) );

		// Only a block whose standard form and one other form call nothing of the feature can be made by hand without it
		if( in_array( '', $rests, true ) === true || $rests === [] || $stays === [] )
			continue;

		$joined++;
		$made = dlvOwnBlock( $fresh, $pool, $block, [ $stays[0] ] );
		[ $takeStatus ] = dlvCall( $fresh, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'forms' => [ $rests[0] ], 'stamp' => Theme::stamp( $fresh ) ] );
		$row = \Nino\Blocks::all( $fresh )[$block] ?? [];
		$brought = (array) ( dlvWorkingJson( $fresh, $block )['requires'] ?? [] );
		check( $block. ': the form '. $rests[0]. ' put to a block that has no requires brings the feature, and without the folder of the feature the block is read, its form '. $stays[0]. ' stays and only '. $rests[0]. ' rests',
			$made === true && $takeStatus === 200 && $brought !== [] && array_diff( $brought, (array) $json['requires'] ) === [] && ( $row['variants'][$stays[0]]['missing'] ?? null ) === []
			&& ( $row['variants'][$rests[0]]['missing'] ?? [] ) !== [] && array_diff( (array) ( $row['variants'][$rests[0]]['missing'] ?? [] ), $brought ) === [] );
	}

	if( $needy !== [] && $joined === 0 )
		echo "  --  no such block has a standard form and another form that call nothing of the feature beside one that calls it, so there is none to make by hand without the feature\n";

	\Nino\Filesystem::removeDir( ninoSandboxDir( $fresh ) );
	\Nino\Filesystem::removeDir( $goneDir );
	check( 'the second process ended without a warning', ninoWarnings() === [] );
	ninoDone( $gone );
}

/** The templates of the forms of a block, as its block.json names them: the form ('' for block.tpl) => the source */
function dlvForms( array $files ): array {

	$forms = [ '' => (string) ( $files['block.tpl'] ?? '' ) ];

	foreach( array_keys( (array) ( ( (array) json_decode( (string) ( $files['block.json'] ?? '' ), true ) )['variants'] ?? [] ) ) as $form )
		$forms[(string) $form] = (string) ( $files['variants/'. $form. '.tpl'] ?? '' );

	return $forms;
}

/** The names a template calls: every [name that opens a call */
function dlvCalls( string $source ): array {

	preg_match_all( '/\[([a-z][a-z0-9-]*)(?=[\s\]])/', $source, $found );

	return array_values( array_unique( $found[1] ) );
}

/** The names a template calls that nobody registered in this request: the components of a feature that is off or not there, which is what lets a form rest */
function dlvAbsent( array &$appData, string $source ): array {

	return array_values( array_diff( dlvCalls( $source ), array_keys( \Nino\Components::containers( $appData ) ) ) );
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

// A block of a feature, the first there is: what the check takes as it is and refuses with one change
$delivered = glob( dirname( __DIR__, 2 ). '/*/blocks/*/block.json' ) ?: [];
$sample = $delivered !== [] ? dlvFilesOf( dirname( $delivered[0] ) ) : [];
$sampleKey = $delivered !== [] ? basename( dirname( $delivered[0] ) ) : 'none';
check( 'the features of the lab are on, and so is every other one the catalogue has that this kernel runs', array_diff( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ], array_keys( \Nino\Features::all( $appData ) ) ) === [] && array_intersect( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ], array_keys( $off ) ) === [] );
check( 'a block of a feature is valid to the check', $sample !== [] && dlvReason( $appData, $sampleKey, $sample ) === '' );
check( 'a block that names no place is not', dlvReason( $appData, 'no-place', [ 'block.tpl' => "[section-wrap]\n[/section-wrap]" ] + $sample ) !== '' );
check( 'a block whose block.json says nothing is not', dlvReason( $appData, 'empty-json', [ 'block.json' => '{}' ] + $sample ) !== '' );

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

	if( array_keys( $forms ) !== array_keys( $expect ) || array_filter( $forms, static fn( array $form ): bool => array_diff_key( $form, [ 'key' => 1, 'label' => 1, 'standard' => 1, 'hidden' => 1, 'missing' => 1, 'loop' => 1 ] ) !== [] || array_keys( $form ) !== [ 'key', 'label', 'standard', 'hidden', 'missing', 'loop' ] ) !== [] )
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
// The lab speaks the languages of its own text/: a delivered block has its texts in each of them, and its name, its description and every label it gives - of the block, of a form, of a picture - in each,
// none empty. The kernel asks for en_US alone, so a block without a language is read and drawn in the other: only this rule sees it
$locales = array_map( static fn( string $file ): string => basename( $file, '.php' ), glob( dirname( __DIR__ ). '/text/*.php' ) ?: [] );
sort( $locales );
$spoken = static fn( mixed $map ): bool => is_array( $map ) === true && array_diff( $locales, array_keys( $map ) ) === [] && array_filter( array_intersect_key( $map, array_flip( $locales ) ), static fn( mixed $text ): bool => is_string( $text ) === false || trim( $text ) === '' ) === [];
$mute = [];

foreach( $names as $name ) {

	$files = dlvFilesOf( $pool. '/'. $name );
	$json = (array) json_decode( (string) ( $files['block.json'] ?? '' ), true );
	$texts = array_map( static fn( string $path ): string => basename( $path, '.json' ), array_values( array_filter( array_keys( $files ), static fn( string $path ): bool => str_starts_with( $path, 'text/' ) === true ) ) );
	sort( $texts );
	$labels = array_merge( [ 'name' => $json['name'] ?? null, 'description' => $json['description'] ?? null ], array_key_exists( 'label', $json ) === true ? [ 'label' => $json['label'] ] : [] );

	foreach( (array) ( $json['variants'] ?? [] ) as $form => $entry )
		if( is_array( $entry ) === true && array_key_exists( 'label', $entry ) === true )
			$labels['variants/'. $form] = $entry['label'];

	foreach( (array) ( $json['images'] ?? [] ) as $slot => $entry )
		if( is_array( $entry ) === true && array_key_exists( 'label', $entry ) === true )
			$labels['images/'. $slot] = $entry['label'];

	if( $texts !== $locales )
		$mute[$name][] = 'text/ '. implode( ', ', $texts );

	foreach( $labels as $where => $map )
		if( $spoken( $map ) === false )
			$mute[$name][] = $where;
}

check( 'every block the feature delivers has its texts, its name, its description and each label in each language of the lab'. ( $mute !== [] ? ': '. json_encode( $mute ) : '' ), $names !== [] && $locales !== [] && in_array( 'en_US', $locales, true ) === true && $mute === [] );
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

			if( array_diff( array_keys( $json ), [ 'contract', 'looks', 'mods' ] ) !== [] )
				$extra[] = $path;

			foreach( (array) ( $json['looks'] ?? [] ) as $component => $looks )
				foreach( array_keys( (array) $looks ) as $look )
					$named['parts/'. $found[1]. '/looks/'. $component. '.'. $look. '.css'] = true;
		}

	foreach( array_keys( $files ) as $path )
		if( str_starts_with( $path, 'parts/' ) === true && str_ends_with( $path, '/part.json' ) === false && isset( $named[$path] ) === false )
			$stray[] = $path;

	check( $name. ': a part.json holds the contract, the looks and the additions and no more, and the list of the pool has no reason for the block with its looks', $extra === [] && ( $rows[$name]['reason'] ?? 'not listed' ) === '' );
	check( $name. ': every look file belongs to a look the part.json of its part names, and no part.css is delivered'. ( $stray !== [] ? ': '. json_encode( $stray ) : '' ), $stray === [] && array_filter( array_keys( $files ), static fn( string $path ): bool => str_ends_with( $path, '/part.css' ) === true ) === [] );
}

echo "\nD. The pool as a whole\n";

// Nothing below names a block, a form, a look or a number of them: what a block is - a head, a foot or a block of pages, its forms, the looks it brings, the features it requires - is read
// from its own block.json, its templates and its parts, and the rules go over every block the folder holds. A block more, a form more or another look is no line of this suite
$containers = \Nino\Components::containers( $appData );
$parse = static fn( string $source ): array => \Nino\Markup::parse( $source, $containers );
$wraps = \Nino\Blocks::wraps( $appData );
$folders = [];
$jsons = [];

foreach( $names as $name ) {
	$folders[$name] = dlvFilesOf( $pool. '/'. $name );
	$jsons[$name] = (array) json_decode( $folders[$name]['block.json'] ?? '', true );
}

/** The templates of a block, path => source: block.tpl and the files of variants/ */
$templates = static fn( array $folder ): array => array_filter( $folder, static fn( string $path ): bool => $path === 'block.tpl' || str_starts_with( $path, 'variants/' ) === true, ARRAY_FILTER_USE_KEY );

/** The side of a page a block stands on, by its category: header, footer, or page for every other */
$sideOf = static fn( string $name ): string => in_array( (string) ( $jsons[$name]['category'] ?? '' ), [ 'header', 'footer' ], true ) === true ? (string) $jsons[$name]['category'] : 'page';

/** The looks the parts of a block name: component => the words */
$looksOf = static function( array $folder ): array {

	$own = [];

	foreach( $folder as $path => $bytes )
		if( preg_match( '#^parts/[a-z-]+/part\.json$#D', $path ) === 1 )
			foreach( (array) ( ( (array) json_decode( $bytes, true ) )['looks'] ?? [] ) as $component => $words )
				foreach( array_keys( (array) $words ) as $look )
					$own[(string) $component][] = (string) $look;

	return $own;
};

/** The additions the parts of a block name: component => the words */
$modsOf = static function( array $folder ): array {

	$own = [];

	foreach( $folder as $path => $bytes )
		if( preg_match( '#^parts/[a-z-]+/part\.json$#D', $path ) === 1 )
			foreach( (array) ( ( (array) json_decode( $bytes, true ) )['mods'] ?? [] ) as $component => $words )
				foreach( array_keys( (array) $words ) as $word )
					$own[(string) $component][] = (string) $word;

	return $own;
};

// The forms: block.json names the files of variants/ and no other, and its category is one the kernel files a block under
$told = [];

foreach( $names as $name ) {

	$files = array_keys( array_filter( $folders[$name], static fn( string $path ): bool => str_starts_with( $path, 'variants/' ) === true, ARRAY_FILTER_USE_KEY ) );
	$forms = array_map( static fn( string $form ): string => 'variants/'. $form. '.tpl', array_map( 'strval', array_keys( (array) ( $jsons[$name]['variants'] ?? [] ) ) ) );
	sort( $files );
	sort( $forms );

	if( in_array( $jsons[$name]['category'] ?? null, \Nino\Blocks::CATEGORIES, true ) === false )
		$told[$name] = 'category '. json_encode( $jsons[$name]['category'] ?? null );
	elseif( $files !== $forms || isset( $folders[$name]['block.tpl'] ) === false )
		$told[$name] = 'forms '. json_encode( [ $files, $forms ] );
}

check( 'each block has a category of the kernel, a block.tpl and, for each form its block.json names, the template of that form and no other'. ( $told !== [] ? ': '. json_encode( $told ) : '' ), $told === [] );

// The root of every form: one component, a wrap of the side the category says - the wrap of the header or of the footer with the side as its id, and for a block of pages a wrap of a page with the key of
// the block as its id. The forms of a head or a foot name one look at their root
$roots = [];

foreach( $names as $name ) {

	$side = $sideOf( $name );
	$looks = [];

	foreach( $templates( $folders[$name] ) as $path => $source ) {

		$wrap = array_values( array_filter( $parse( $source ), static fn( array $node ): bool => isset( $node['n'] ) === true ) );

		if( count( $wrap ) !== 1 || ( $wraps[$wrap[0]['n']] ?? '' ) !== $side || ( $wrap[0]['a']['id'] ?? '' ) !== ( $side === 'page' ? $name : $side ) )
			$roots[] = $name. '/'. $path;
		else
			$looks[(string) ( $wrap[0]['a']['look'] ?? '' )] = true;
	}

	// A head or a foot is a look of its wrap: every form of it names that look at its root, the same one
	if( $side !== 'page' && ( count( $looks ) !== 1 || isset( $looks[''] ) === true ) )
		$roots[] = $name. ': the looks '. json_encode( array_keys( $looks ) );
}

check( 'the root of each form of each block is one wrap of the side its category says, with the side as its id on a head or a foot and the key of the block on a block of pages, and the forms of a head or a foot name one look, the same in each'. ( $roots !== [] ? ': '. json_encode( array_slice( $roots, 0, 8 ) ) : '' ), $roots === [] && $wraps !== [] && $names !== [] );
check( 'no key of the pool is a key of the register of the blocks', array_intersect( $names, array_keys( \Nino\Blocks::all( $appData ) ) ) === [] );

// A source attribute of a component of a feature other than the base that starts with / or . is read only where that feature is on: with the feature off it makes the whole block refused, not off, and the tile
// shows a sentence of the kernel and no note that the block needs a feature. A ~name is read as a text of the block with or without the feature, so it is allowed (the sandbox at the end of this file holds that).
// Inside a loop over a collection a call reads .field and the loop reads /_placeholder, which leaves the block off
$base = \Nino\Features::componentNames( NINO_FEATURES_DIR. '/Basis' );
$sources = [];
$calls = 0;

foreach( $folders as $name => $folder )
	foreach( $templates( $folder ) as $path => $bytes ) {

		$calls += count( dlvNodes( $parse( $bytes ) ) );

		foreach( dlvForeignSources( $parse( $bytes ), $base ) as $found )
			$sources[] = $name. '/'. $path. ': '. $found;
	}

// The names of the base are components of the register, so that the rule tells the base from the other features; and it went over the calls of the templates
check( 'no component of a feature other than the base carries a value that starts with / or . in a template of the pool, but a .field inside a loop over a collection'. ( $sources !== [] ? ': '. json_encode( array_slice( $sources, 0, 5 ) ) : '' ), $sources === [] && $base !== [] && array_diff( $base, array_keys( $containers ) ) === [] && $calls > 0 );

// A head or a foot whose standard form reads the contact details of the project - anything under /project/company/contact/ - has a form that leaves them out: one that reads none of them
$reads = static function( string $source ) use ( $parse ): array {

	$found = [];

	foreach( dlvNodes( $parse( $source ) ) as $node )
		foreach( array_merge( [ (string) ( $node['s'] ?? '' ) ], array_filter( array_values( (array) ( $node['a'] ?? [] ) ), 'is_string' ) ) as $value )
			if( str_contains( $value, '/project/company/contact/' ) === true )
				$found[] = $node['n']. ' '. $value;

	return $found;
};
$contact = [];
$reading = 0;

foreach( $names as $name ) {

	$forms = dlvForms( $folders[$name] );

	if( $sideOf( $name ) === 'page' || $reads( $forms[''] ) === [] )
		continue;

	$reading++;

	if( array_filter( array_diff_key( $forms, [ '' => true ] ), static fn( string $source ): bool => $reads( $source ) === [] ) === [] )
		$contact[] = $name;
}

if( $reading === 0 )
	echo "  --  no head and no foot of the pool reads the contact details in its standard form, so there is none to leave them out of\n";

check( 'a head or a foot whose standard form reads the contact details of the project has a form that reads none of them'. ( $contact !== [] ? ': '. json_encode( $contact ) : '' ), $contact === [] );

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

foreach( $folders as $name => $folder )
	foreach( $folder as $path => $bytes )
		if( preg_match( '#^parts/([a-z-]+)/part\.json$#D', $path ) === 1 )
			foreach( (array) ( ( (array) json_decode( $bytes, true ) )['mods'] ?? [] ) as $component => $words )
				foreach( (array) $words as $word => $entry )
					$modEntries[$component. '.'. $word][$name] = json_encode( $entry );

$modDiffer = array_keys( array_filter( $modEntries, static fn( array $blocks ): bool => count( array_unique( $blocks ) ) > 1 ) );

if( array_filter( $modEntries, static fn( array $blocks ): bool => count( $blocks ) > 1 ) === [] )
	echo "  --  no addition is brought by more than one block, so there is none to compare between blocks\n";

check( 'an addition that several blocks bring has the same entry in the part.json of each of them'. ( $modDiffer !== [] ? ': '. json_encode( $modDiffer ) : '' ), $modDiffer === [] );
$modFiles = [];

foreach( $folders as $name => $folder )
	foreach( array_keys( $folder ) as $path )
		if( preg_match( '#^parts/[a-z-]+/looks/([a-z-]+)\.([a-z-]+)\.css$#D', $path, $found ) === 1 && in_array( $found[2], $modsOf( $folder )[$found[1]] ?? [], true ) === true )
			$modFiles[] = $name. '/'. $path;

check( 'an addition has tokens and nothing else in the part.json of a block, and no css file: no label, no ground'. ( $modFiles !== [] ? ': '. json_encode( $modFiles ) : '' ), array_filter( $modEntries, static fn( array $blocks ): bool => array_filter( $blocks, static fn( string $entry ): bool => array_keys( (array) json_decode( $entry, true ) ) !== [ 'tokens' ] ) !== [] ) === [] && $modFiles === [] );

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

// An addition a block brings that the look pool has under the same name (mod-<component>-<word>) is that addition: the tokens are the ones of the look pool
$comparedMods = 0;

foreach( $folders as $name => $folder )
	foreach( $folder as $path => $bytes )
		if( preg_match( '#^parts/([a-z-]+)/part\.json$#D', $path, $found ) === 1 )
			foreach( (array) ( ( (array) json_decode( $bytes, true ) )['mods'] ?? [] ) as $component => $words )
				foreach( (array) $words as $word => $entry ) {

					$base = $poolLooks. '/mod-'. $component. '-'. $word. '/parts/'. $found[1];

					if( is_dir( $poolLooks. '/mod-'. $component. '-'. $word ) === false )
						continue;

					$comparedMods++;

					if( $entry !== ( ( (array) json_decode( (string) @file_get_contents( $base. '/part.json' ), true ) )['mods'][$component][$word] ?? null ) )
						$poolDiffer[] = $name. ': '. $component. '.'. $word. ' addition';
				}

if( $comparedMods === 0 )
	echo "  --  no addition a block brings is one the look pool has under the same name, so there is none to compare with the look pool\n";

if( $comparedEntries === 0 )
	echo "  --  no look a block brings is one the look pool has under the same name, so there is none to compare with the look pool\n";

check( 'a look or an addition that a block brings and the look pool has has the bytes of the look pool and its entry'. ( $poolDiffer !== [] ? ': '. json_encode( $poolDiffer ) : '' ), $poolDiffer === [] && $comparedEntries >= $comparedFiles );

// A theme holds at most MAX_LOOKS looks of a component, so the blocks of the pool together bring no more words of a component than that
$most = array_map( 'count', $words );
arsort( $most );
check( 'the blocks of the pool together bring at most '. \Nino\Modules\ThemeLab\BlockPool::MAX_LOOKS. ' words of each component'. ( max( $most ?: [ 0 ] ) > \Nino\Modules\ThemeLab\BlockPool::MAX_LOOKS ? ': '. json_encode( array_filter( $most, static fn( int $count ): bool => $count > \Nino\Modules\ThemeLab\BlockPool::MAX_LOOKS ) ) : '' ), max( $most ?: [ 0 ] ) <= \Nino\Modules\ThemeLab\BlockPool::MAX_LOOKS );

// Each look a template names is a look the block brings in its own part.json or one the component has of its own
$named = [];

foreach( $folders as $name => $folder ) {

	$own = $looksOf( $folder );

	foreach( $templates( $folder ) as $path => $bytes )
		foreach( dlvNodes( $parse( $bytes ) ) as $node )
			if( isset( $node['a']['look'] ) === true && in_array( (string) $node['a']['look'], array_merge( $own[$node['n']] ?? [], array_keys( \Nino\Components::looks( $appData, $node['n'] )['looks'] ) ), true ) === false )
				$named[] = $name. '/'. $path. ': '. $node['n']. ' look="'. $node['a']['look']. '"';
}

check( 'each look that a template of the pool names is one the block brings or one the component has'. ( $named !== [] ? ': '. json_encode( $named ) : '' ), $named === [] );

// Each addition a template names is one the block brings in its own part.json: a block calls nothing it does not carry (the word is not a look of the component beside)
$namedMods = [];

foreach( $folders as $name => $folder ) {

	$own = $modsOf( $folder );

	foreach( $templates( $folder ) as $path => $bytes )
		foreach( dlvNodes( $parse( $bytes ) ) as $node )
			foreach( isset( $node['a']['mod'] ) === true ? preg_split( '/\s+/', trim( (string) $node['a']['mod'] ) ) : [] as $word )
				if( in_array( $word, $own[$node['n']] ?? [], true ) === false )
					$namedMods[] = $name. '/'. $path. ': '. $node['n']. ' mod="'. $word. '"';
}

check( 'each addition that a template of the pool names is one the block brings'. ( $namedMods !== [] ? ': '. json_encode( $namedMods ) : '' ), $namedMods === [] );

// Each look a block of pages brings in a part.json is named by one of its templates: a block brings what it uses and nothing else. Heads and feet bring looks to choose from
$unused = [];

foreach( $folders as $name => $folder ) {

	if( $sideOf( $name ) !== 'page' )
		continue;

	$used = [];

	foreach( $templates( $folder ) as $bytes )
		foreach( dlvNodes( $parse( $bytes ) ) as $node )
			if( isset( $node['a']['look'] ) === true )
				$used[$node['n']][(string) $node['a']['look']] = true;

	foreach( $looksOf( $folder ) as $component => $looks )
		foreach( $looks as $look )
			if( isset( $used[$component][$look] ) === false )
				$unused[] = $name. ': '. $component. '.'. $look;
}

check( 'each look a block of pages brings is named by one of its templates'. ( $unused !== [] ? ': '. json_encode( $unused ) : '' ), $unused === [] );

// Each addition a block of pages brings is named by one of its templates
$unusedMods = [];

foreach( $folders as $name => $folder ) {

	if( $sideOf( $name ) !== 'page' )
		continue;

	$used = [];

	foreach( $templates( $folder ) as $bytes )
		foreach( dlvNodes( $parse( $bytes ) ) as $node )
			foreach( isset( $node['a']['mod'] ) === true ? preg_split( '/\s+/', trim( (string) $node['a']['mod'] ) ) : [] as $word )
				$used[$node['n']][$word] = true;

	foreach( $modsOf( $folder ) as $component => $words )
		foreach( $words as $word )
			if( isset( $used[$component][$word] ) === false )
				$unusedMods[] = $name. ': '. $component. '.'. $word;
}

check( 'each addition a block of pages brings is named by one of its templates'. ( $unusedMods !== [] ? ': '. json_encode( $unusedMods ) : '' ), $unusedMods === [] );

// Every rule of the css of a look starts with the class of that look: the kernel does not ask it of the look of a component, and a rule that starts otherwise meets the forms of other looks
$loose = [];

foreach( $folders as $name => $folder )
	foreach( $folder as $path => $bytes )
		if( preg_match( '#^parts/[a-z-]+/looks/([a-z-]+)\.([a-z-]+)\.css$#D', $path, $found ) === 1 )
			foreach( dlvSelectors( $bytes ) as $selector ) {

				$own = '\.'. preg_quote( $found[1], '/' ). '--look-'. preg_quote( $found[2], '/' ). '(?![a-z0-9-])';

				// A rule names the class of its own look, and starts with it, with the class of its component (.header-nav.header-nav--look-fade) or with the class of a look (the head a strip is meant for)
				$start = '\.(?:'. preg_quote( $found[1], '/' ). '(?![a-z0-9-])|[a-z][a-z0-9-]*--look-[a-z][a-z0-9-]*(?![a-z0-9-]))';

				if( preg_match( '/'. $own. '/', $selector ) !== 1 || preg_match( '/^'. $start. '/', $selector ) !== 1 )
					$loose[] = $name. '/'. $path. ': '. $selector;
			}

check( 'every rule of the css of a look starts with the class of its look'. ( $loose !== [] ? ': '. json_encode( array_slice( $loose, 0, 5 ) ) : '' ), $loose === [] );

// What a block names in requires are features of the catalogue
$strange = [];

foreach( $names as $name )
	if( array_diff( (array) ( $jsons[$name]['requires'] ?? [] ), array_keys( \Nino\Features::all( $appData ) ) ) !== [] )
		$strange[] = $name;

check( 'a block that names features in requires names features of the catalogue'. ( $strange !== [] ? ': '. json_encode( $strange ) : '' ), $strange === [] );

echo "\nE. A project that has the features of the lab alone, and a form that brings a feature\n";

// A project whose other features were never switched on has only the features of the lab on: a form of a block of the pool that calls a component of one of them rests, it is not refused, and every
// other form is drawn. A fresh sandbox, because the register of a request keeps the schemas of a feature that was switched off in it, so switching a feature off in the sandbox above would leave the block valid
$lab = [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ];
$quiet = dlvInstance( 'theme-lab-pool-delivered-quiet', $lab );
[ $status, $answer ] = dlvCall( $quiet, 'pool-list' );
$refused = [];
$seen = 0;

foreach( $answer['blocks'] ?? [] as $row )
	if( $row['source']['key'] === 'pool' && in_array( $row['key'], $names, true ) === true ) {

		$seen++;

		if( $row['reason'] !== '' )
			$refused[$row['key']] = $row['reason'];
	}

check( 'with only the features of the lab on, no block of the pool is refused'. ( $refused !== [] ? ': '. json_encode( $refused ) : '' ), $status === 200 && $refused === [] && $seen === count( $names ) );

$tiles = [ 'ok' => 0, 'off' => 0, 'wrong' => [], 'told' => [] ];
$said = [];

foreach( $answer['blocks'] ?? [] as $row )
	if( $row['source']['key'] === 'pool' )
		$said[$row['key']] = array_column( (array) $row['forms'], null, 'key' );

foreach( $names as $name )
	foreach( dlvForms( $folders[$name] ) as $form => $source ) {

		$rests = dlvAbsent( $quiet, $source ) !== [];
		[ $tileStatus, $tile ] = dlvCall( $quiet, 'pool-tile', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $name, 'variant' => (string) $form, 'token' => '' ] );
		$tiles[$rests === true ? 'off' : 'ok']++;

		// The list says of the form what the tile says of it: it misses a feature where the tile says off, and it names the features the tile of the form lacks the components of
		if( ( ( $said[$name][(string) $form]['missing'] ?? null ) !== [] ) !== ( ( $tile['state'] ?? '' ) === 'off' ) || isset( $said[$name][(string) $form]['loop'] ) === false )
			$tiles['told'][] = $name. ' "'. $form. '"';

		if( $tileStatus !== 200 || ( $tile['state'] ?? '' ) !== ( $rests === true ? 'off' : 'ok' ) || ( $rests === true && isset( $tile['reason'] ) === true ) )
			$tiles['wrong'][] = $name. ' "'. $form. '" '. json_encode( [ $tileStatus, $tile['state'] ?? null ] );
	}

if( $tiles['off'] === 0 )
	echo "  --  no form of the pool calls a component of a feature that is none of the lab, so there is none to rest\n";

check( 'with a feature never switched on, each form that calls a component of it rests - its tile says off and has no sentence of the kernel - and the tile of every other form is drawn: '. $tiles['ok']. ' drawn, '. $tiles['off']. ' at rest'. ( $tiles['wrong'] !== [] ? ' - NOT: '. implode( ', ', array_slice( $tiles['wrong'], 0, 8 ) ) : '' ), $tiles['wrong'] === [] && $tiles['ok'] > 0 );
check( 'with a feature never switched on, the list says of each form of every block of the pool that it misses a feature exactly where its tile says off, and says whether it loops'. ( $tiles['told'] !== [] ? ' - NOT: '. implode( ', ', array_slice( $tiles['told'], 0, 8 ) ) : '' ), $tiles['told'] === [] && $tiles['off'] > 0 && $tiles['ok'] > 0 );
\Nino\Filesystem::removeDir( ninoSandboxDir( $quiet ) );

// A form taken from the pool brings the features its block requires: into a theme that has no such block, into a block that has no requires, and not for a form that needs none. The block this is shown
// on is the first of the pool that names a feature in requires, has a form that calls a component of it and a standard form and two other forms that call none; the pool says which that is
$owner = [];

foreach( \Nino\Features::all( $appData ) as $key => $feature )
	foreach( \Nino\Features::componentNames( $feature['dir'] ) as $component )
		$owner[$component] = (string) $key;

$probe = null;

foreach( $names as $name ) {

	$requires = array_values( (array) ( $jsons[$name]['requires'] ?? [] ) );
	$needs = [];

	foreach( dlvForms( $folders[$name] ) as $form => $source )
		$needs[(string) $form] = array_values( array_intersect( $requires, array_map( static fn( string $call ): string => $owner[$call] ?? '', dlvCalls( $source ) ) ) );

	$with = array_keys( array_filter( $needs, static fn( array $features ): bool => $features !== [] ) );
	$without = array_values( array_diff( array_keys( array_filter( $needs, static fn( array $features ): bool => $features === [] ) ), [ '' ] ) );

	// A block with one plain form shows the take of a form, not that a second plain form leaves requires out: the probe waits for a block with two
	if( $probe === null && $requires !== [] && $with !== [] && count( $without ) >= 2 && $needs[''] === [] )
		$probe = [ 'block' => $name, 'requires' => $requires, 'form' => (string) $with[0], 'needs' => $needs[$with[0]], 'plain' => array_map( 'strval', $without ) ];
}

if( $probe === null )
	echo "  --  no block of the pool names a feature in requires and has a form with a component of it beside two forms without: there is none to show on what a form brings\n";

$every = array_keys( \Nino\Features::all( $appData ) );

if( $probe !== null ) {

	$block = $probe['block'];
	$form = $probe['form'];

	/** Whether what a block.json requires is what the form brought: the features of its components, each once, and none the block of the pool does not name */
	$brought = static fn( mixed $requires ): bool => is_array( $requires ) === true && array_is_list( $requires ) === true && array_diff( $probe['needs'], $requires ) === [] && array_diff( $requires, $probe['requires'] ) === [] && count( array_unique( $requires ) ) === count( $requires );

	$work = dlvInstance( 'theme-lab-pool-delivered-take', $every );
	[ $takeStatus ] = dlvCall( $work, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'forms' => [ $form ], 'stamp' => Theme::stamp( $work ) ] );
	check( 'a form that calls a component of a feature its block requires ('. $block. ', '. $form. '), taken into a theme that has no such block, makes the block with requires and the form', $takeStatus === 200 && $brought( dlvWorkingJson( $work, $block )['requires'] ?? null ) === true && array_key_exists( $form, (array) ( dlvWorkingJson( $work, $block )['variants'] ?? [] ) ) === true );
	\Nino\Filesystem::removeDir( ninoSandboxDir( $work ) );

	$work = dlvInstance( 'theme-lab-pool-delivered-take-own', $every );
	$made = dlvOwnBlock( $work, $pool, $block, [ $probe['plain'][0] ] );
	$has = [ $probe['plain'][0] ];
	check( 'a block of the pool is made by hand in the working theme with one form that needs no feature, and has no requires', $made === true && array_key_exists( 'requires', dlvWorkingJson( $work, $block ) ) === false );

	[ $olderStatus ] = dlvCall( $work, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'forms' => [ $probe['plain'][1] ], 'stamp' => Theme::stamp( $work ) ] );
	$has[] = $probe['plain'][1];
	check( 'a form that needs no feature put to a block that has no requires leaves it without', $olderStatus === 200 && array_key_exists( 'requires', dlvWorkingJson( $work, $block ) ) === false );

	[ $neededStatus ] = dlvCall( $work, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'forms' => [ $form ], 'stamp' => Theme::stamp( $work ) ] );
	$has[] = $form;
	$first = dlvWorkingJson( $work, $block )['requires'] ?? null;
	check( 'the form that needs a feature put to it brings the feature: requires names it, and the kernel reads the block with each form it has', $neededStatus === 200 && $brought( $first ) === true && array_map( 'strval', array_keys( (array) ( \Nino\Blocks::all( $work )[$block]['variants'] ?? [] ) ) ) === $has );
	[ $twiceStatus ] = dlvCall( $work, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'forms' => [ $form ], 'stamp' => Theme::stamp( $work ) ] );
	check( 'the same form taken a second time names the feature once, as the kernel takes it', $twiceStatus === 200 && ( dlvWorkingJson( $work, $block )['requires'] ?? null ) === $first );

	[ $duplicateStatus, $duplicate ] = dlvCall( $work, 'pool-duplicate', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'names' => [ 'en_US' => 'A copy of the test', 'de_DE' => 'Eine Kopie des Tests' ], 'stamp' => Theme::stamp( $work ) ] );
	$copied = (array) json_decode( (string) @file_get_contents( ninoSandboxDir( $work ). '/private/data/theme-lab/pool/'. ( $duplicate['key'] ?? 'none' ). '/block.json' ), true );
	check( 'a block of the pool duplicated into the own pool keeps requires and its forms', $duplicateStatus === 200 && ( $copied['requires'] ?? null ) === $probe['requires'] && array_key_exists( $form, (array) ( $copied['variants'] ?? [] ) ) === true );
	\Nino\Filesystem::removeDir( ninoSandboxDir( $work ) );

	// A block that already names as many features as the kernel takes does not get a ninth from a form: nothing is written
	$full = dlvInstance( 'theme-lab-pool-delivered-most', $every );
	$eight = array_map( static fn( int $number ): string => 'absent-'. $number, range( 1, 8 ) );
	$made = dlvOwnBlock( $full, $pool, $block, [ $probe['plain'][0] ], $eight );
	$before = Theme::current( $full )['files'];
	[ $mostStatus, $most ] = dlvCall( $full, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => $block, 'forms' => [ $form ], 'stamp' => Theme::stamp( $full ) ] );
	check( 'a form that would bring a ninth feature to a block is refused with 409 theme-lab_block_requires_most and the most, and nothing is written', $made === true && $mostStatus === 409 && ( $most['code'] ?? '' ) === 'theme-lab_block_requires_most' && ( $most['params'] ?? [] ) === [ 8 ] && Theme::current( $full )['files'] === $before );
	\Nino\Filesystem::removeDir( ninoSandboxDir( $full ) );
}

// The folders of the other features are not there: a second process of this file runs on a copy of the features that holds those of the lab alone (the run above has every feature installed, on and off)
$copy = sys_get_temp_dir(). '/nino-theme-lab-pool-delivered-'. bin2hex( random_bytes( 6 ) );
register_shutdown_function( static fn() => dlvRemove( $copy ) );

foreach( [ 'Basis', 'Design', 'Theme', 'Builder', 'ThemeLab' ] as $feature ) {

	dlvCopy( NINO_FEATURES_DIR. '/'. $feature, $copy. '/'. $feature );
	dlvRemove( $copy. '/'. $feature. '/tests' );
}

$child = proc_open( [ PHP_BINARY, __FILE__ ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, null, [ 'NINO_ROOT' => $kernel, 'NINO_THEME_LAB_POOL_BARE' => $copy ] + getenv() );
$output = is_resource( $child ) === true ? (string) stream_get_contents( $pipes[1] ). (string) stream_get_contents( $pipes[2] ) : '';
$code = is_resource( $child ) === true ? proc_close( $child ) : -1;
$failed = array_values( array_filter( explode( "\n", $output ), static fn( string $line ): bool => str_starts_with( $line, 'FAIL' ) === true ) );
check( 'without the folders of the other features the blocks that name one of them in requires are listed, drawn in the forms that call no component of it and imported, and only the forms that call one rest'. ( $failed !== [] ? ': '. json_encode( $failed ) : '' ), $code === 0 && $failed === [] && preg_match( '/^(\d+) checks, 0 failed/m', $output, $found ) === 1 && (int) $found[1] > 0 );

check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $appData );

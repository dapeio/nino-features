<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-pool-delivered-smoke.php		Contract test for the blocks the feature delivers in pool/<block>/: what holds of them alone and not of a block of another feature - the list of the pool says of each that it is offered and without a
 *																				reason, it is no block of the project, the folder holds nothing else, the id and the look at the root of a head or a foot of the pool, and a project that has the features of the lab alone.
 *																				The folder is not there while the maintainer has put no block in it: the suite then says so and holds what it can - the check itself, with a block that is valid and two that are not
 *
 *																				What holds of every block of the catalogue, in a feature's blocks/ as in pool/ - the block to the kernel, its languages, category and forms, requires, the wrap at its root, the sources of a
 *																				component of another feature, the contact details of a head or a foot, the looks and additions the blocks bring and their budget - is held by tests/pool-blocks-smoke.php
 *
 *																				Nothing here names a block, a form or a look of the pool, or counts them: every rule goes over what the folder holds and reads what it needs of a block from the block's
 *																				own block.json, templates and parts, so that a block more, a form more, another look or another css is no line of this suite
 *
 *																				A. the check: a block of a feature is valid, a block that names no place and one whose block.json says nothing are not
 *																				B. the folder pool/ of the feature: what is in it, the list of the pool for each block, and that none of it is in the register of the blocks of the project
 *																				C. the list of the pool has no reason for a block that brings looks
 *																				D. the root of each form of a block of the pool: its id, and the look of the root of a head or a foot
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

$unlisted = [];

foreach( $names as $name ) {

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
check( 'the list of the pool has each of them, as the feature\'s and with no reason, and no other block of the pool is listed', $status === 200 && $unlisted === [] && array_diff( array_keys( array_filter( $rows, static fn( array $row ): bool => $row['own'] === false ) ), $names ) === [] );
check( 'no block the feature delivers is unlisted: none has the key in its block.json, and the list says of each that it is offered', $names !== [] && array_filter( $names, static fn( string $name ): bool => array_key_exists( 'unlisted', (array) json_decode( (string) ( dlvFilesOf( $pool. '/'. $name )['block.json'] ?? '' ), true ) ) === true || ( $rows[$name]['unlisted'] ?? null ) !== false ) === [] );
check( 'none of them is a block of the register of the project: it reads no place that is not the project, the working theme or a feature with a folder of blocks, and the folder pool/ is none', array_diff( $origins, $places ) === [] && in_array( 'theme-lab', $origins, true ) === false );
echo "\nC. The looks the delivered blocks bring\n";

// The form of the parts of a block of the catalogue is held by tests/pool-blocks-smoke.php. Here: the list of the pool names no reason for a block that brings looks
$withParts = array_values( array_filter( $names, static fn( string $name ): bool => array_filter( array_keys( dlvFilesOf( $pool. '/'. $name ) ), static fn( string $path ): bool => str_starts_with( $path, 'parts/' ) === true ) !== [] ) );

if( $withParts === [] )
	echo "  --  no block the feature delivers brings parts/, so there is no list to hold to its looks\n";

check( 'the list of the pool has no reason for a block with its looks'. ( array_filter( $withParts, static fn( string $name ): bool => ( $rows[$name]['reason'] ?? 'not listed' ) !== '' ) !== [] ? ': '. json_encode( array_values( array_filter( $withParts, static fn( string $name ): bool => ( $rows[$name]['reason'] ?? 'not listed' ) !== '' ) ) ) : '' ), array_filter( $withParts, static fn( string $name ): bool => ( $rows[$name]['reason'] ?? 'not listed' ) !== '' ) === [] );

echo "\nD. The pool as a whole\n";

// Nothing below names a block, a form, a look or a number of them: what a block is - a head, a foot or a block of pages, its forms, the looks it brings, the features it requires - is read
// from its own block.json, its templates and its parts, and the rules go over every block the folder holds. A block more, a form more or another look is no line of this suite
$containers = \Nino\Components::containers( $appData );
$parse = static fn( string $source ): array => \Nino\Markup::parse( $source, $containers );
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

// The root of every form of a block of the lab: one component, with the side as its id on a head or a foot and the key of the block on a block of pages. The forms of a head or a foot name one look at their
// root. That the root is a wrap of the side its category says, for every block of the catalogue, is held by tests/pool-blocks-smoke.php
$roots = [];

foreach( $names as $name ) {

	$side = $sideOf( $name );
	$looks = [];

	foreach( $templates( $folders[$name] ) as $path => $source ) {

		$wrap = array_values( array_filter( $parse( $source ), static fn( array $node ): bool => isset( $node['n'] ) === true ) );

		if( count( $wrap ) !== 1 || ( $wrap[0]['a']['id'] ?? '' ) !== ( $side === 'page' ? $name : $side ) )
			$roots[] = $name. '/'. $path;
		else
			$looks[(string) ( $wrap[0]['a']['look'] ?? '' )] = true;
	}

	// A head or a foot is a look of its wrap: every form of it names that look at its root, the same one
	if( $side !== 'page' && ( count( $looks ) !== 1 || isset( $looks[''] ) === true ) )
		$roots[] = $name. ': the looks '. json_encode( array_keys( $looks ) );
}

check( 'the root of each form of each block of the pool has the side as its id on a head or a foot and the key of the block on a block of pages, and the forms of a head or a foot name one look, the same in each'. ( $roots !== [] ? ': '. json_encode( array_slice( $roots, 0, 8 ) ) : '' ), $roots === [] && $names !== [] );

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

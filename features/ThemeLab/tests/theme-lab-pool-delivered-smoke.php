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
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-pool-delivered-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-pool-delivered-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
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

check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $appData );

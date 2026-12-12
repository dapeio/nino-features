<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-take-smoke.php		Contract test for taking a block from another theme and for keeping the block of a page or a frame in the working theme, through the real actions of the panel
 *											of the lab, the real action of the Builder and real requests of the website
 *
 *											A. the actions, the log line and the words of the two codes this suite holds
 *											B. what the sources have to take, in one request: every source with its blocks, side, variants and reason; looking changes nothing; the right; a source that is none
 *											C. taking a block: every file of the folder - variants, texts, images - byte-equal, the source in block.json, soft - no state -, no key taken over: -2 and -3, a key of a feature -2;
 *											   the refusals - a stale stamp, a key the source has not - and nothing written for them
 *											D. the looks the block names: the ones the working theme has not are told, the ones the source has are fetched by the path of a look, the ones the source lacks too are told
 *											   as drawn in the standard look
 *											E. the hook /builder/keep: check says yes only with the right of the lab; a block of a page - with the picture a person chose and the one the page holds - and of a frame
 *											   is written into blocks/<key>/ of the working theme, the id of the root from the key, never into the blocks of the project; a key the working theme, the project or a
 *											   feature holds is refused with the field key; a picture over what the kernel takes stays a placeholder and the answer names the place; what the Builder asks of the page
 *											   and the frame comes first; nothing is written without the right of the lab
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-take-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-take-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;

/** The files of a folder, relative path => md5; what the kernel keeps on its own - the hidden folders (locks, logs, sessions) and the register - is left out */
function tklTree( string $base ): array {

	$tree = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && preg_match( '~/\\.|^/private/config\\.php$|^/private/data/cache/|/live/report\\.php$~', substr( $file->getPathname(), strlen( $base ) ) ) !== 1 )
			$tree[substr( $file->getPathname(), strlen( $base ) )] = md5_file( $file->getPathname() );

	ksort( $tree );

	return $tree;
}

/** The next request: the register is read anew and the modules start */
function tklRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Navigation' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of a panel, as the workbench sends it: an action with no panel is one of the lab */
function tklCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => 'de_DE' ];
	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, str_contains( $action, '/' ) === true ? $action : 'theme-lab/'. $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** The files of a folder of a theme, path below the folder => bytes */
function tklFilesOf( string $base ): array {

	$files = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true )
			$files[substr( $file->getPathname(), strlen( $base ) + 1 )] = (string) file_get_contents( $file->getPathname() );

	ksort( $files );

	return $files;
}

$words = static fn( string $de, string $en ): array => [ 'de_DE' => $de, 'en_US' => $en ];
$json = static fn( array $data ): string => (string) json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
$features = dirname( __DIR__, 2 );
$shippedDir = $features. '/Theme/install/data/theme/start';

$project = static function(): array {

	$appData = ninoSandbox( 'theme-lab-take' );
	$dir = ninoSandboxDir( $appData );

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

	foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] as $key )
		if( \Nino\Features::activate( $appData, $key ) !== true )
			throw new \RuntimeException( 'cannot switch on '. $key );

	tklRestart( $appData );
	ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

	return $appData;
};

$said = [];
$sentences = [ 'en_US' => (array) include dirname( __DIR__ ). '/text/en_US.php', 'de_DE' => (array) include dirname( __DIR__ ). '/text/de_DE.php' ];

echo "\nA. The actions\n";

$app = $project();
$dir = ninoSandboxDir( $app );
$working = static function() use ( &$app ): array { return Theme::current( $app )['files']; };
$states = static function() use ( &$app ): array { return \Nino\Modules\Theme\States::ids( $app ); };
$write = static function( array $files ) use ( &$app ): array { return Theme::write( $app, $files, Theme::stamp( $app ) ); };
$folder = static function( string $key ) use ( $working ): array {
	return array_filter( $working(), static fn( string $path ): bool => str_starts_with( $path, 'blocks/'. $key. '/' ), ARRAY_FILTER_USE_KEY );
};

$actions = array_values( array_filter( array_keys( \Nino\Modules\ThemeLab\Admin::actions() ), static fn( string $action ): bool => str_starts_with( $action, 'theme-lab/pool-' ) === true || str_starts_with( $action, 'theme-lab/take-' ) === true ) );
check( 'the panel has the three actions of the block pool, the four of the own pool and none of the dialog that took a block from a theme, and the log has a line for taking one with the block and the theme and one for the pool', $actions === [ 'theme-lab/pool-list', 'theme-lab/pool-tile', 'theme-lab/pool-take', 'theme-lab/pool-copy', 'theme-lab/pool-duplicate', 'theme-lab/pool-remove', 'theme-lab/pool-download' ]
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/pool-take', [ 'block' => 'hero-band', 'kind' => 'own', 'key' => 'second' ] ), 'hero-band' ) === true
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/pool-take', [ 'block' => 'hero-band', 'kind' => 'own', 'key' => 'second' ] ), 'second' ) === true
	&& str_contains( \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/pool-take', [ 'block' => 'hero-band', 'kind' => 'pool', 'key' => 'pool' ] ), 'pool' ) === true
	&& \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/pool-list', [ 'key' => 'second' ] ) === '' && \Nino\Modules\ThemeLab\Admin::log( 'theme-lab/pool-tile', [ 'block' => 'hero-band' ] ) === '' );
check( 'the two codes of this suite have a sentence in both languages, and a sentence of one parameter', ( function() use ( $sentences ): bool {

	foreach( [ 'en_US', 'de_DE' ] as $locale )
		foreach( [ 'theme-lab_take_block', 'theme-lab_keep_placeholder' ] as $code ) {
			$text = $sentences[$locale]['[[/_admin/error/'. $code. ']]'] ?? '';

			if( $text === '' || substr_count( $text, '%s' ) !== 1 )
				return false;
		}

	return true;
} )() );

// Two own themes to take from: the shipped files, the one with a block of every file form and the key of a block of a feature, the other with a section that has no look of its own
$ownTheme = static function( string $key, array $changes ) use ( $dir, $shippedDir, $json, $words ): void {

	$files = tklFilesOf( $shippedDir );
	$info = json_decode( $files['theme.json'], true );
	$info['key'] = $key;
	$info['version'] = '9.0.0';
	$info['name'] = $words( 'Quelle '. $key, 'Source '. $key );
	$files['theme.json'] = $json( $info );

	foreach( $changes + $files as $path => $bytes ) {

		if( array_key_exists( $path, $changes ) === true && $changes[$path] === null )
			continue;

		$file = $dir. '/private/data/theme/own/'. $key. '/'. $path;
		is_dir( dirname( $file ) ) === true || mkdir( dirname( $file ), 0777, true );
		file_put_contents( $file, $changes[$path] ?? $bytes );
	}
};
$basis = static fn( string $name ): string => (string) file_get_contents( $features. '/Basis/blocks/hero-full/'. $name );
$svg = \Nino\Images::cleanSvg( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10" fill="#9a4b1d"/></svg>' );
$blockFiles = static function( string $key ) use ( $basis, $svg ): array {
	return [
		'blocks/'. $key. '/block.json'	=> $basis( 'block.json' ),
		'blocks/'. $key. '/block.tpl'	=> $basis( 'block.tpl' ),
		'blocks/'. $key. '/variants/plain.tpl'	=> $basis( 'variants/plain.tpl' ),
		'blocks/'. $key. '/variants/image-compact.tpl'	=> $basis( 'variants/image-compact.tpl' ),
		'blocks/'. $key. '/text/de_DE.json'	=> $basis( 'text/de_DE.json' ),
		'blocks/'. $key. '/text/en_US.json'	=> $basis( 'text/en_US.json' ),
		'blocks/'. $key. '/images/background.svg'	=> $svg,
	];
};
$shippedSection = json_decode( (string) file_get_contents( $shippedDir. '/parts/section/part.json' ), true );
unset( $shippedSection['looks'] );
$line = [];

foreach( [ 'block.json', 'block.tpl', 'text/de_DE.json', 'text/en_US.json' ] as $name )
	$line['blocks/top-line/'. $name] = (string) file_get_contents( $features. '/Basis/blocks/header-line/'. $name );

$ownTheme( 'second', $blockFiles( 'pic-hero' ) + $blockFiles( 'hero-full' ) + $line );
$ownTheme( 'bare', [ 'parts/section/part.json' => $json( $shippedSection ), 'parts/section/looks/section-wrap.band.css' => null ] );

// The working theme has no block and no look of the band: it is the one the blocks come to
$gone = [ 'parts/section/part.json' => $json( $shippedSection ), 'parts/section/looks/section-wrap.band.css' => null ];

foreach( array_keys( $folder( 'hero-band' ) ) as $path )
	$gone[$path] = null;

$made = $write( $gone );
check( 'the working theme has no band and no block hero-band to begin with', $made['problem'] === null && $folder( 'hero-band' ) === [] && isset( $working()['parts/section/looks/section-wrap.band.css'] ) === false );

// The words of the way to keep a block say where the block goes: the working theme - the sheet's words for it - and not a place the project has none of
$builderWords = [ 'en_US' => (array) include dirname( __DIR__, 2 ). '/Builder/text/en_US.php', 'de_DE' => (array) include dirname( __DIR__, 2 ). '/Builder/text/de_DE.php' ];
check( 'the button and the dialog of the Builder say Save as block / Als Block speichern, and the dialog and the sentence of the answer say the block goes into the working theme; no words name Own blocks', ( $builderWords['en_US']['[[/_admin/builder/own/open]]'] ?? '' ) === 'Save as block' && ( $builderWords['de_DE']['[[/_admin/builder/own/open]]'] ?? '' ) === 'Als Block speichern'
	&& ( $builderWords['en_US']['[[/_admin/builder/own/title]]'] ?? '' ) === 'Save as block' && ( $builderWords['de_DE']['[[/_admin/builder/own/title]]'] ?? '' ) === 'Als Block speichern'
	&& str_contains( $builderWords['en_US']['[[/_admin/builder/own/note]]'] ?? '', 'working theme' ) === true && str_contains( $builderWords['en_US']['[[/_admin/builder/own/saved]]'] ?? '', 'working theme' ) === true
	&& str_contains( $builderWords['de_DE']['[[/_admin/builder/own/note]]'] ?? '', 'Arbeits-Theme' ) === true && str_contains( $builderWords['de_DE']['[[/_admin/builder/own/saved]]'] ?? '', 'Arbeits-Theme' ) === true
	&& preg_grep( '/Own blocks|Eigene Blocks/', array_filter( array_merge( $builderWords['en_US'], $builderWords['de_DE'] ), static fn( $text, $key ): bool => str_contains( (string) $key, '/own/' ), ARRAY_FILTER_USE_BOTH ) ) === [] );

echo "\nB. What a source has to take\n";

$before = tklTree( $dir );
[ $status, $body ] = tklCall( $app, 'pool-list', [] );
$sources = array_column( $body['sources'] ?? [], null, 'key' );
$blocks = array_column( array_filter( $body['blocks'] ?? [], static fn( array $row ): bool => ( $row['source']['key'] ?? '' ) === 'second' ), null, 'key' );
check( 'one request lists every source - the pool first, then the themes there are to take from, never the working theme - each with its name, version, how many blocks it lists and none that failed', $status === 200
	&& array_column( $body['sources'] ?? [], 'key' ) === [ 'pool', 'nino', 'bare', 'second' ] && array_column( $body['sources'], 'kind' ) === [ 'pool', 'shipped', 'own', 'own' ] && ( $sources['second']['name'] ?? '' ) === 'Quelle second' && ( $sources['second']['version'] ?? '' ) === '9.0.0'
	&& ( $sources['second']['count'] ?? 0 ) === 6 && ( $sources['second']['more'] ?? 1 ) === 0 && array_column( $body['sources'], 'failed' ) === [ false, false, false, false ] );
check( 'the blocks of a source are listed by key with their names in every language, side, category, the number of variants and no reason where the kernel reads the block, each with the source it is of', array_keys( $blocks ) === [ 'hero-band', 'hero-full', 'pic-hero', 'start-footer', 'start-header', 'top-line' ]
	&& $blocks['pic-hero']['side'] === 'page' && $blocks['top-line']['side'] === 'header' && $blocks['top-line']['variants'] === 0 && ( $blocks['pic-hero']['names']['de_DE'] ?? '' ) === 'Hero mit Vollbild' && ( $blocks['pic-hero']['names']['en_US'] ?? '' ) === 'Hero, full screen'
	&& $blocks['pic-hero']['variants'] === 2 && $blocks['pic-hero']['reason'] === '' && $blocks['pic-hero']['category'] === 'intro' && $blocks['pic-hero']['own'] === false && $blocks['pic-hero']['source'] === [ 'kind' => 'own', 'key' => 'second' ] );
check( 'looking changed nothing on the disk of the project', tklTree( $dir ) === $before && $states() === [] );

foreach( [ [ 'own', 'nothing' ], [ 'shipped', 'other' ], [ 'nonsense', 'second' ], [ '', '' ] ] as [ $kind, $key ] ) {
	[ $status, $body ] = tklCall( $app, 'pool-take', [ 'kind' => $kind, 'key' => $key, 'block' => 'hero-band', 'stamp' => Theme::stamp( $app ) ] );
	check( 'a source that is none ('. $kind. ':'. $key. ') is refused by the take: 409 and the code theme_source of the panel Theme, and nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'theme_source' && tklTree( $dir ) === $before );
}

ninoUser( $app, 'theme-only@example.com', [ Theme::PERM ] );
[ $listStatus ] = tklCall( $app, 'pool-list', [] );
[ $tileStatus ] = tklCall( $app, 'pool-tile', [ 'kind' => 'own', 'key' => 'second', 'block' => 'pic-hero', 'locale' => 'en_US' ] );
[ $takeStatus ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'second', 'block' => 'pic-hero', 'stamp' => Theme::stamp( $app ) ] );
check( 'with the right of Theme alone nothing is listed, no picture is made and nothing is taken: 403 for all three, nothing written', $listStatus === 403 && $tileStatus === 403 && $takeStatus === 403 && tklTree( $dir ) === $before );
ninoUser( $app, 'maker@example.com', [ ThemeLab::PERM ] );

echo "\nC. Taking a block\n";

$idsBefore = $states();
$treeBefore = tklTree( $dir );
[ $status, $body ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'second', 'block' => 'pic-hero', 'stamp' => 'not the stamp' ] );
check( 'a stamp that is not the working theme\'s is refused: 409 and the code theme-lab_changed, nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_changed' && tklTree( $dir ) === $treeBefore );
[ $status, $body ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'second', 'block' => 'nothing-of-that', 'stamp' => Theme::stamp( $app ) ] );
$said['theme-lab_take_block'] = $body['code'] ?? '';
check( 'a block the source has not is 404 with the code theme-lab_take_block, the key as its parameter and the field block', $status === 404 && ( $body['code'] ?? '' ) === 'theme-lab_take_block' && ( $body['params'] ?? [] ) === [ 'nothing-of-that' ] && ( $body['field'] ?? '' ) === 'block' && tklTree( $dir ) === $treeBefore );
foreach( [ '', 'Hero', 'a/b', '../x', str_repeat( 'a', 41 ) ] as $bad ) {
	[ $status, $body ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'second', 'block' => $bad, 'stamp' => Theme::stamp( $app ) ] );
	check( 'a block that is no key ('. substr( $bad, 0, 12 ). ') is 400 with the same code, and nothing is written', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_take_block' && tklTree( $dir ) === $treeBefore );
}

// A theme writes its json in one form, so that the json of a source - written by hand here - is compared as what it says and every other file as its bytes
$sameFiles = static function( array $got, array $wanted, string $key ): bool {

	foreach( $wanted as $path => $bytes ) {

		if( isset( $got[$path] ) === false )
			return false;

		// block.json of the copy has the source besides: it is held on its own
		if( $path === 'blocks/'. $key. '/block.json' )
			continue;

		if( ( str_ends_with( $path, '.json' ) === true ? json_decode( $got[$path], true ) !== json_decode( $bytes, true ) : $got[$path] !== $bytes ) === true )
			return false;
	}

	return true;
};
$stamp = Theme::stamp( $app );
[ $status, $taken ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'second', 'block' => 'pic-hero', 'stamp' => $stamp ] );
$copy = $folder( 'pic-hero' );
$want = $blockFiles( 'pic-hero' );
ksort( $want );
$copyJson = json_decode( $copy['blocks/pic-hero/block.json'] ?? 'null', true );
$wantJson = json_decode( $want['blocks/pic-hero/block.json'], true );
$source = $copyJson['source'] ?? null;
unset( $copyJson['source'] );

// The name of the source's block is held by the block of the feature the key of which it was made of: the copy has a free name - the name and 2 - in each language
$wantJson['name'] = array_map( static fn( string $text ): string => $text. ' 2', $wantJson['name'] );
check( 'a block is taken: 200, the key the copy has is as, the stamp is the new one, and the working theme has every file of the block of the source - variants, texts and images - byte-equal but for block.json',
	$status === 200 && ( $taken['as'] ?? '' ) === 'pic-hero' && ( $taken['stamp'] ?? '' ) === Theme::stamp( $app ) && $taken['stamp'] !== $stamp && array_keys( $copy ) === array_keys( $want )
	&& $sameFiles( $copy, $want, 'pic-hero' ) === true && $copyJson === $wantJson && ( $taken['named'] ?? '' ) === 'Hero mit Vollbild 2' );
check( '...block.json says where the block came from: the theme, its name and its version, and nothing else is added', is_array( $source ) === true && ( $source['theme'] ?? '' ) === 'second' && ( $source['version'] ?? '' ) === '9.0.0' && ( $source['name']['en_US'] ?? '' ) === 'Source second' );
check( '...it is soft: no state of the theme is saved; the kernel lists the copy as a block of the theme, with its picture', $states() === $idsBefore && ( \Nino\Blocks::all( $app )['pic-hero']['origin'] ?? '' ) === 'theme' && ( \Nino\Blocks::all( $app )['pic-hero']['pictures'] ?? [] ) !== [] );
check( '...the answer names the source and the block, and says no look is to be fetched: the block names none', ( $taken['taken']['block'] ?? '' ) === 'pic-hero' && ( $taken['taken']['source']['key'] ?? '' ) === 'second' && $taken['looks'] === [] );

// The key is taken: the copy gets -2, then -3, and the answer says so
[ $status, $second ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'second', 'block' => 'pic-hero', 'stamp' => Theme::stamp( $app ) ] );
[ $statusThree, $third ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'second', 'block' => 'pic-hero', 'stamp' => Theme::stamp( $app ) ] );
check( 'a key the working theme holds is not taken over: the copy is pic-hero-2, and the next pic-hero-3; the first copy is as it was', $status === 200 && ( $second['as'] ?? '' ) === 'pic-hero-2' && $statusThree === 200 && ( $third['as'] ?? '' ) === 'pic-hero-3'
	&& ( $second['taken']['block'] ?? '' ) === 'pic-hero' && array_keys( $folder( 'pic-hero-2' ) ) === array_keys( array_diff_key( $folder( 'pic-hero-2' ), [ 'x' => 1 ] ) ) && array_map( static fn( string $path ): string => str_replace( 'pic-hero-2/', 'pic-hero/', $path ), array_keys( $folder( 'pic-hero-2' ) ) ) === array_keys( $copy ) && $folder( 'pic-hero' ) === $copy );
$nameOf = static fn( string $key ): string => (string) ( \Nino\Blocks::all( $app )[$key]['name']['de_DE'] ?? '' );
check( 'the copy of a key that was taken has a name of its own, as the key has a number: the three copies are called Hero mit Vollbild 2, 3 and 4, and the answer of the take says the name it gave - the lab then takes each of them as a block of its own', ( $second['named'] ?? '' ) === 'Hero mit Vollbild 3' && ( $third['named'] ?? '' ) === 'Hero mit Vollbild 4'
	&& [ $nameOf( 'pic-hero' ), $nameOf( 'pic-hero-2' ), $nameOf( 'pic-hero-3' ) ] === [ 'Hero mit Vollbild 2', 'Hero mit Vollbild 3', 'Hero mit Vollbild 4' ] && count( array_unique( array_map( $nameOf, array_keys( \Nino\Blocks::all( $app ) ) ) ) ) === count( \Nino\Blocks::all( $app ) ) - 0 );
[ $status, $feature ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'second', 'block' => 'hero-full', 'stamp' => Theme::stamp( $app ) ] );
check( 'a key a block of a feature holds is taken as well: hero-full comes as hero-full-2, and the block of the feature is not hidden', $status === 200 && ( $feature['as'] ?? '' ) === 'hero-full-2' && $folder( 'hero-full' ) === []
	&& ( \Nino\Blocks::all( $app )['hero-full']['origin'] ?? 'theme' ) !== 'theme' );

echo "\nD. The looks a block names\n";

$beforeBand = tklTree( $dir );
[ $status, $band ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'bare', 'block' => 'hero-band', 'stamp' => Theme::stamp( $app ) ] );
check( 'a block that names a look the working theme has not and its source has not either: the answer says so - no group, nothing to fetch', $status === 200 && ( $band['as'] ?? '' ) === 'hero-band'
	&& ( $band['looks'] ?? [] ) === [ [ 'component' => 'section-wrap', 'look' => 'band', 'group' => '', 'label' => '', 'fetch' => false ] ] );
check( '...and nothing else is written: the working theme has the block and no look of the band', array_keys( array_diff_key( tklTree( $dir ), $beforeBand ) ) !== [] && isset( $working()['parts/section/looks/section-wrap.band.css'] ) === false
	&& str_contains( $working()['parts/section/part.json'], 'band' ) === false );

[ $status, $second ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'second', 'block' => 'hero-band', 'stamp' => Theme::stamp( $app ) ] );
check( 'the same block from a source that has the look: the key is taken, so the copy is hero-band-2, and the look is offered - its group, its label in the language of the session, to be fetched',
	$status === 200 && ( $second['as'] ?? '' ) === 'hero-band-2' && ( $second['looks'] ?? [] ) === [ [ 'component' => 'section-wrap', 'look' => 'band', 'group' => 'section', 'label' => 'Band', 'fetch' => true ] ] );
check( '...the offer is of what is missing: the look is in no part of the working theme yet', isset( $working()['parts/section/looks/section-wrap.band.css'] ) === false );

$offer = $second['looks'][0];
[ $status, $fetched ] = tklCall( $app, 'take', [ 'stamp' => $second['stamp'], 'kind' => 'own', 'key' => 'second', 'group' => $offer['group'], 'component' => $offer['component'], 'look' => $offer['look'] ] );
$part = json_decode( $working()['parts/section/part.json'] ?? 'null', true );
check( 'the look is fetched by the path of a look: 200, soft, and the working theme has the look of the source - its file byte-equal - with its source', $status === 200 && ( $fetched['hard'] ?? true ) === false
	&& ( $working()['parts/section/looks/section-wrap.band.css'] ?? '' ) === (string) file_get_contents( $shippedDir. '/parts/section/looks/section-wrap.band.css' ) && ( $part['looks']['section-wrap']['band']['source']['theme'] ?? '' ) === 'second' && $states() === $idsBefore );
[ $status, $after ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'second', 'block' => 'hero-band', 'stamp' => Theme::stamp( $app ) ] );
check( 'once the look is there a block that names it leaves nothing to fetch: hero-band-3 comes with no looks', $status === 200 && ( $after['as'] ?? '' ) === 'hero-band-3' && $after['looks'] === [] );

// A look the working theme has not and no theme has, whatever the word: the block is taken whole, and the answer says the block draws the standard look there
$ghost = [];

foreach( tklFilesOf( $shippedDir. '/blocks/hero-band' ) as $path => $bytes )
	$ghost['blocks/ghost-block/'. $path] = str_replace( 'look="band"', 'look="missing"', $bytes );

$ownTheme( 'ghosts', $ghost );
[ $status, $ghosted ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'ghosts', 'block' => 'ghost-block', 'stamp' => Theme::stamp( $app ) ] );
check( 'a look of a word the working theme has not and the source has not is named whatever the word: the block is taken, and the answer lists the word as one the block draws in the standard look',
	$status === 200 && ( $ghosted['as'] ?? '' ) === 'ghost-block' && ( $ghosted['looks'] ?? [] ) === [ [ 'component' => 'section-wrap', 'look' => 'missing', 'group' => '', 'label' => '', 'fetch' => false ] ] );

// A look that only a variant of the block names: the list of a source and the answer of a take both have it, as they have the look of block.tpl
$varLook = $blockFiles( 'var-look' );
$varLook['blocks/var-look/variants/plain.tpl'] = str_replace( 'ground="dark"', 'ground="dark" look="variantonly"', $varLook['blocks/var-look/variants/plain.tpl'] );
$longKey = 'long-'. str_repeat( 'k', \Nino\Components::NAME_LENGTH - 5 );
$ownTheme( 'varlook', $varLook + $blockFiles( $longKey ) );
[ $status, $listed ] = tklCall( $app, 'pool-list', [] );
$byKey = array_column( array_filter( (array) ( $listed['blocks'] ?? [] ), static fn( array $row ): bool => ( $row['source']['key'] ?? '' ) === 'varlook' ), null, 'key' );
check( 'a block whose variant names a look the list does not carry is listed with its source like any other: the list says nothing of looks, the answer of the take does', $status === 200 && ( $byKey['var-look']['reason'] ?? 'x' ) === '' && ( $byKey['var-look']['variants'] ?? 0 ) >= 1 && array_key_exists( 'looks', $byKey['var-look'] ) === false );
[ $status, $named ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'varlook', 'block' => 'var-look', 'stamp' => Theme::stamp( $app ) ] );
check( 'a look that only a variant names is offered by the answer of the take as well: the working theme has not got it and its source has not either, so it draws the standard look', $status === 200 && ( $named['as'] ?? '' ) === 'var-look'
	&& in_array( [ 'component' => 'section-wrap', 'look' => 'variantonly', 'group' => '', 'label' => '', 'fetch' => false ], (array) ( $named['looks'] ?? [] ), true ) === true );

// A key of the most characters is kept as it is called; its copy is cut so that it still is a key, and ends in -2
[ , $longOne ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'varlook', 'block' => $longKey, 'stamp' => Theme::stamp( $app ) ] );
[ , $longTwo ] = tklCall( $app, 'pool-take', [ 'kind' => 'own', 'key' => 'varlook', 'block' => $longKey, 'stamp' => Theme::stamp( $app ) ] );
check( 'a key of the most characters is taken as it is called, the next copy of it is cut to the most characters and ends in -2: the answer says it and the working theme has both', strlen( $longKey ) === \Nino\Components::NAME_LENGTH && ( $longOne['as'] ?? '' ) === $longKey
	&& strlen( (string) ( $longTwo['as'] ?? '' ) ) === \Nino\Components::NAME_LENGTH && str_ends_with( (string) ( $longTwo['as'] ?? '' ), '-2' ) === true && preg_match( \Nino\Components::NAME, (string) ( $longTwo['as'] ?? '' ) ) === 1 && $folder( (string) $longTwo['as'] ) !== [] );

echo "\nD2. The looks a block of the block pool brings\n";

$poolFiles = [];

foreach( $blockFiles( 'pool-looks' ) as $path => $bytes )
	$poolFiles[substr( $path, strlen( 'blocks/pool-looks/' ) )] = $bytes;

$poolFiles['variants/plain.tpl'] = str_replace( 'ground="dark"', 'ground="dark" look="ghostly"', $poolFiles['variants/plain.tpl'] );
$poolFiles['parts/section/part.json'] = $json( [ 'contract' => 'basis@^1.0', 'looks' => [ 'section-wrap' => [ 'band' => [ 'label' => $words( 'Band', 'Band' ) ], 'edge' => [ 'label' => $words( 'Kante', 'Edge' ) ] ] ] ] );
$poolFiles['parts/section/looks/section-wrap.band.css'] = ".section-wrap--look-band { padding: 2px; }\n";
$poolFiles['parts/section/looks/section-wrap.edge.css'] = ".section-wrap--look-edge { padding: 3px; }\n";

foreach( $poolFiles as $path => $bytes ) {
	$target = $dir. '/private/data/theme-lab/pool/pool-looks/'. $path;
	is_dir( dirname( $target ) ) === true || mkdir( dirname( $target ), 0777, true );
	file_put_contents( $target, $bytes );
}

[ $status, $poolTaken ] = tklCall( $app, 'pool-take', [ 'kind' => 'pool', 'key' => 'pool', 'block' => 'pool-looks', 'stamp' => Theme::stamp( $app ) ] );
$byLook = array_column( (array) ( $poolTaken['looks'] ?? [] ), null, 'look' );
ksort( $byLook );
check( 'the looks a block of the pool brings are all offered, each with its group and its label in the language of the session: the one the working theme has is marked have and is not to fetch, the one it lacks is to fetch whether a template names it or not, and a look that is named and not brought is said', $status === 200
	&& array_keys( $byLook ) === [ 'band', 'edge', 'ghostly' ] && ( $byLook['edge'] ?? [] ) === [ 'component' => 'section-wrap', 'look' => 'edge', 'group' => 'section', 'label' => 'Kante', 'fetch' => true, 'named' => false, 'have' => false, 'room' => 7, 'limit' => 8 ]
	&& ( $byLook['band']['have'] ?? false ) === true && ( $byLook['band']['fetch'] ?? true ) === false && ( $byLook['ghostly'] ?? [] ) === [ 'component' => 'section-wrap', 'look' => 'ghostly', 'group' => '', 'label' => '', 'fetch' => false, 'named' => true, 'have' => false, 'room' => 0, 'limit' => 8 ] );
check( '...the files of the parts are not copied into the block, and the working theme has no look it did not have', array_filter( array_keys( $folder( (string) ( $poolTaken['as'] ?? 'none' ) ) ), static fn( string $path ): bool => str_contains( $path, '/parts/' ) === true ) === []
	&& isset( $working()['parts/section/looks/section-wrap.edge.css'] ) === false );
[ $status, $edge ] = tklCall( $app, 'take', [ 'stamp' => $poolTaken['stamp'], 'kind' => 'pool', 'key' => 'pool', 'block' => 'pool-looks', 'group' => 'section', 'component' => 'section-wrap', 'look' => 'edge' ] );
[ $status2 ] = tklCall( $app, 'take', [ 'stamp' => $edge['stamp'] ?? '', 'kind' => 'pool', 'key' => 'pool', 'block' => 'pool-looks', 'group' => 'section', 'component' => 'section-wrap', 'look' => 'band' ] );
$part = json_decode( $working()['parts/section/part.json'] ?? 'null', true );
check( 'a look is taken from the block with the kind pool and the block: the file and the entry are the block\'s, with the pool as the source; the one the theme has is 409 and stays what it was', $status === 200 && ( $working()['parts/section/looks/section-wrap.edge.css'] ?? '' ) === $poolFiles['parts/section/looks/section-wrap.edge.css']
	&& ( $part['looks']['section-wrap']['edge']['source']['theme'] ?? '' ) === 'theme-lab' && $status2 === 409 && ( $working()['parts/section/looks/section-wrap.band.css'] ?? '' ) !== $poolFiles['parts/section/looks/section-wrap.band.css'] );

echo "\nE. The hook /builder/keep\n";

/** A block of the library put into the page as the editor does it: the ids, the words, and the claim the save holds the root to - [ 'tree', 'texts', 'inserted', 'id', 'at' ] */
function tklPut( array &$appData, array $page, string $template, string $key ): array {

	[ , $block ] = tklCall( $appData, 'builder/block', [ 'key' => $key ] );
	$registry = \Nino\Components::components( $appData );
	$taken = \Nino\Modules\Builder\Tree::taken( $page['tree'], $registry, array_merge( array_keys( (array) $page['texts'] ), (array) $page['slots'] ) );
	$base = (string) preg_replace( '/-\d+$/', '', $block['id'] );
	$placed = null;

	for( $count = 1; $placed === null; $count++ ) {

		$candidate = $count === 1 ? $block['id'] : $base. '-'. $count;
		$placed = in_array( $candidate, $taken, true ) === true || array_filter( array_keys( (array) $page['texts'] ), static fn( string $name ): bool => str_starts_with( $name, '/template/'. $template. '/'. $candidate. '/' ) ) !== [] ? null : $candidate;
	}

	$walk = static function( array $nodes ) use ( &$walk, $registry, $block, $placed ): array {

		foreach( $nodes as $index => $node ) {

			$name = isset( $node['n'] ) === true && isset( $registry[$node['n']] ) === true ? \Nino\Modules\Builder\Tree::idAttribute( $registry[$node['n']] ) : '';

			if( $name !== '' && isset( $node['a'][$name] ) === true )
				$nodes[$index]['a'][$name] = $node['a'][$name] === $block['id'] ? $placed : \Nino\Modules\Builder\Tree::inner( $node['a'][$name], $block['id'], $placed );

			if( is_array( $node['c'] ?? null ) === true )
				$nodes[$index]['c'] = $walk( $node['c'] );
		}

		return $nodes;
	};

	$tree = $page['tree'];
	$at = (int) array_key_last( array_filter( $tree, static fn( array $node ): bool => ( $node['n'] ?? '' ) === 'section-wrap' ) ) + 2;
	array_splice( $tree, $at - 1, 0, [ [ 't' => "\n" ], $walk( $block['tree'] )[0] ] );
	$texts = [];

	foreach( $block['slots'] as $slot ) {

		if( $slot['kind'] !== 'text' )
			continue;

		$was = $slot['scope'] === '' ? $block['id'] : $block['id']. '-'. $slot['scope'];
		$scope = $was === $block['id'] ? $placed : \Nino\Modules\Builder\Tree::inner( $was, $block['id'], $placed );

		foreach( $block['texts'] as $locale => $words )
			$texts['/template/'. $template. '/'. $scope. '/'. $slot['word']][$locale] = $words[$slot['name']];
	}

	return [ 'tree' => $tree, 'texts' => $texts, 'inserted' => [ $placed => $key ], 'id' => $placed, 'at' => $at ];
}

/** A small picture of a kind, as the upload of a request: png, 64 x 48 in a colour */
function tklUpload( int $width = 64, int $height = 48, bool $noise = false, int $red = 200 ): string {

	$image = imagecreatetruecolor( $width, $height );

	if( $noise === true )
		for( $x = 0; $x < $width; $x++ )
			for( $y = 0; $y < $height; $y++ )
				imagesetpixel( $image, $x, $y, (int) imagecolorallocate( $image, random_int( 0, 255 ), random_int( 0, 255 ), random_int( 0, 255 ) ) );
	else
		imagefill( $image, 0, 0, (int) imagecolorallocate( $image, $red, 30, 30 ) );

	ob_start();
	imagepng( $image );
	$bytes = (string) ob_get_clean();
	$path = (string) tempnam( sys_get_temp_dir(), 'nino-up-' );
	file_put_contents( $path, $bytes );
	$_FILES['file'] = [ 'name' => 'a.png', 'type' => 'image/png', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => strlen( $bytes ) ];

	return $bytes;
}

ninoUser( $app, 'keeper@example.com', [ '/*' ] );
$keeps = \Nino\Modules\Builder::keep( $app );
ninoUser( $app, 'designer@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*' ] );
$designerKeeps = \Nino\Modules\Builder::keep( $app );
ninoUser( $app, 'keeper@example.com', [ '/*' ] );
check( 'the lab answers the check of the hook: yes for the account that holds its right on a theme website, no for the one that only builds', $keeps === true && $designerKeeps === false );

// A page with a picture of its own: made of a block of the Basis, so that it has one place for a picture
[ $made, $page ] = tklCall( $app, 'builder/create', [ 'names' => [ 'de_DE' => 'Bild', 'en_US' => 'Picture' ], 'addresses' => [ 'de_DE' => '/bild', 'en_US' => '/picture' ], 'navs' => [], 'block' => 'split-image-text' ] );
$template = (string) ( $page['template'] ?? '' );
[ , $open ] = tklCall( $app, 'builder/open', [ 'template' => $template ] );
$uri = (string) ( $open['slots'][0] ?? '' );
$at = '1';

// The words as the editor holds them: a link a block may not hold is an address of the site
$texts = (array) ( $open['texts'] ?? [] );

foreach( $texts as $key => $values )
	if( str_ends_with( (string) $key, '/link' ) === true )
		$texts[$key] = array_map( static fn( $value ) => 'https://example.com/', $values );

$keep = static function( array $more = [] ) use ( &$app, $template, $open, $texts, $at ): array {
	return tklCall( $app, 'builder/keep', $more + [ 'template' => $template, 'tree' => $open['tree'] ?? [], 'at' => $at, 'key' => 'mit-bild', 'name' => 'Block '. ( $more['key'] ?? 'mit-bild' ), 'description' => 'x', 'category' => 'content', 'texts' => $texts, 'pictures' => [] ] );
};
$pageFile = $dir. '/private/templates/'. $template. '.tpl';
$pageBefore = (string) file_get_contents( $pageFile );
$treeBefore = tklTree( $dir );
$projectBlocks = static fn(): array => array_keys( tklTree( $dir. '/private/blocks' ) );

check( 'the page is made, has one place for a picture and the root of the block at the place 1', $made === 200 && $uri === '/template/page-bild/split/picture' && ( $open['tree'][1]['n'] ?? '' ) === 'section-wrap' );

// What the Builder asks first: the right of the lab comes before everything, then the door of the pages
ninoUser( $app, 'builder-only@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*' ] );
[ $status, $body ] = $keep();
check( 'an account that builds and has no right of the lab keeps nothing: 403, and nothing is written', $status === 403 && tklTree( $dir ) === $treeBefore && $projectBlocks() === [] );
ninoUser( $app, 'lab-only@example.com', [ ThemeLab::PERM ] );
[ $status, $body ] = $keep();
check( 'an account that holds the right of the lab and not the door of the pages is refused by the door of the pages: 403, and nothing is written', $status === 403 && tklTree( $dir ) === $treeBefore );
ninoUser( $app, 'keeper@example.com', [ '/*' ] );

// The picture a person chose and did not save: staged by the upload, named in the request
tklUpload();
[ $status, $upload ] = tklCall( $app, 'builder/upload', [ 'template' => $template, 'uri' => $uri ] );
$staged = (string) ( $upload['file'] ?? '' );
// The Builder keeps a picture it is given as a webp of the size of the place: those are the bytes the block has to carry
$bytes = \Nino\Images::read( $app, $staged );
$stampBefore = Theme::stamp( $app );
$idsBefore = $states();
[ $status, $kept ] = $keep( [ 'pictures' => [ $uri => [ 'file' => $staged ] ] ] );
$files = $folder( 'mit-bild' );
$blockJson = json_decode( $files['blocks/mit-bild/block.json'] ?? 'null', true );
$tpl = $files['blocks/mit-bild/block.tpl'] ?? '';
check( 'a block of a page is kept in the working theme: 200, the key, the picture kept, and the folder has its template, its json, a text for each language and the picture of the place', $status === 200 && ( $kept['key'] ?? '' ) === 'mit-bild' && ( $kept['pictures']['kept'] ?? [] ) === [ 'picture.webp' ] && ( $kept['pictures']['left'] ?? [ 'x' ] ) === []
	&& isset( $kept['note'] ) === false && array_keys( $files ) === [ 'blocks/mit-bild/block.json', 'blocks/mit-bild/block.tpl', 'blocks/mit-bild/images/picture.webp', 'blocks/mit-bild/text/de_DE.json', 'blocks/mit-bild/text/en_US.json' ] );
check( '...the picture is the one that was chosen, byte-equal, as images/picture.webp, and the place of the block says so', ( $files['blocks/mit-bild/images/picture.webp'] ?? '' ) === $bytes && array_keys( (array) ( $blockJson['images'] ?? [] ) ) === [ 'picture' ] );
check( '...the kernel lists it as a block of the theme with its picture, and not of the project: the folder of the project has none', ( \Nino\Blocks::all( $app )['mit-bild']['origin'] ?? '' ) === 'theme' && $projectBlocks() === [] && is_dir( $dir. '/private/blocks/mit-bild' ) === false );
check( '...the id of its root is the key, in place of the id the page had', str_contains( $tpl, '[section-wrap id="mit-bild" ' ) === true && str_contains( $tpl, 'id="split"' ) === false );
check( '...nothing of the page changes, and no state of the theme is saved: the page is byte-equal, the stamp of the working theme moved, the id of the page\'s own words are as they were', (string) file_get_contents( $pageFile ) === $pageBefore && Theme::stamp( $app ) !== $stampBefore && $states() === $idsBefore );

// A name another block of the library has is refused at the field of the name, whatever the case: the key is free, nothing is written
$treeName = tklTree( $dir );
[ $status, $body ] = $keep( [ 'key' => 'neuer-schluessel', 'name' => 'BLOCK mit-bild' ] );
check( 'a name another block has is refused with 409, the code of the lab for it and the field name, and nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_block_name_taken' && ( $body['field'] ?? '' ) === 'name' && $folder( 'neuer-schluessel' ) === [] && tklTree( $dir ) === $treeName );

// A key the working theme, a block of a feature or the project holds is refused with the field key, and nothing is written
$treeKept = tklTree( $dir );
mkdir( $dir. '/private/blocks/vom-projekt', 0777, true );
file_put_contents( $dir. '/private/blocks/vom-projekt/block.json', $json( [ 'name' => [ 'de_DE' => 'P', 'en_US' => 'P' ], 'category' => 'content', 'images' => [] ] ) );
file_put_contents( $dir. '/private/blocks/vom-projekt/block.tpl', "[section-wrap id=\"vom-projekt\"]\n[/section-wrap]" );
$treeProject = tklTree( $dir );
foreach( [ 'mit-bild' => 'the working theme', 'hero-full' => 'a feature', 'vom-projekt' => 'the project' ] as $key => $holder ) {
	[ $status, $body ] = $keep( [ 'key' => $key ] );
	check( 'a key that '. $holder. ' holds is refused: 409, the code builder_own_taken, the field key, and nothing is written', $status === 409 && ( $body['code'] ?? '' ) === 'builder_own_taken' && ( $body['field'] ?? '' ) === 'key' && tklTree( $dir ) === $treeProject );
}

// A block that is taken from another theme holds its key as well: a block that was made of a source is not made twice
[ $status, $body ] = $keep( [ 'key' => 'pic-hero' ] );
check( 'the key of a block taken from another theme is held as any other: refused with the field key', $status === 409 && ( $body['code'] ?? '' ) === 'builder_own_taken' && ( $body['field'] ?? '' ) === 'key' && tklTree( $dir ) === $treeProject );

// Put into a page, a block of the working theme brings its picture: the kept block and the taken one - both are blocks of the origin theme, the folder of the Theme feature has neither
$inserted = static function( string $block, string $slug ) use ( &$app ): array {

	[ $status, $made ] = tklCall( $app, 'builder/create', [ 'names' => [ 'de_DE' => $slug, 'en_US' => $slug ], 'addresses' => [ 'de_DE' => '/'. $slug, 'en_US' => '/'. $slug. '-en' ], 'navs' => [], 'block' => $block ] );
	[ , $opened ] = tklCall( $app, 'builder/open', [ 'template' => (string) ( $made['template'] ?? '' ) ] );
	$slots = (array) ( $opened['slots'] ?? [] );
	$slot = $slots === [] ? [] : (array) \Nino\Images::getSlot( $app, (string) $slots[0] );

	return [ $status, count( $slots ), is_string( $slot['filename'] ?? null ) === true ? \Nino\Images::read( $app, $slot['filename'] ) : null ];
};
$placeholder = $inserted( 'split-image-text', 'platzhalter' )[2];
[ $keptStatus, $keptSlots, $keptBytes ] = $inserted( 'mit-bild', 'gesichert' );
check( 'a block that was kept with its picture draws the picture where it is put into a page, not the placeholder: Library::picture() finds the file in the root of the theme although another root of the same origin comes first', $keptStatus === 200 && $keptSlots === 1 && is_array( \Nino\Modules\Builder\Library::picture( $app, 'mit-bild', 'picture' ) ) === true
	&& ( \Nino\Modules\Builder\Library::picture( $app, 'mit-bild', 'picture' )['bytes'] ?? '' ) === $bytes && is_string( $keptBytes ) === true && $keptBytes !== $placeholder );
[ $takenStatus, $takenSlots, $takenBytes ] = $inserted( 'pic-hero', 'genommen' );
check( 'a block that was taken from another theme with its images/ draws its picture as well', $takenStatus === 200 && $takenSlots >= 1 && is_array( \Nino\Modules\Builder\Library::picture( $app, 'pic-hero', 'background' ) ) === true && is_string( $takenBytes ) === true && $takenBytes !== $placeholder );

// The picture the page holds: saved with the page, and kept with no upload in the request
tklUpload( 80, 60 );
[ , $upload ] = tklCall( $app, 'builder/upload', [ 'template' => $template, 'uri' => $uri ] );
[ $saved ] = tklCall( $app, 'builder/save', [ 'template' => $template, 'tree' => $open['tree'], 'texts' => [], 'pictures' => [ $uri => [ 'file' => (string) ( $upload['file'] ?? '' ) ] ], 'base' => $open['stamp'] ?? '' ] );
$slot = \Nino\Images::getSlot( $app, $uri );
$slotBytes = \Nino\Images::read( $app, (string) ( $slot['filename'] ?? '' ) );
[ $status, $kept ] = $keep( [ 'key' => 'mit-gespeichert' ] );
check( 'the picture the page holds is kept when the request names none: the block has the bytes of the file of the slot as images/picture.webp', $saved === 200 && is_string( $slotBytes ) === true && $status === 200 && ( $folder( 'mit-gespeichert' )['blocks/mit-gespeichert/images/picture.webp'] ?? '' ) === $slotBytes );

// A file the request names for a place is the one the upload of that place made: the file of another page, and a name with a way out of the folder, are not taken - the place keeps what the page holds
[ , $otherPage ] = tklCall( $app, 'builder/create', [ 'names' => [ 'de_DE' => 'Fremd', 'en_US' => 'Foreign' ], 'addresses' => [ 'de_DE' => '/fremd', 'en_US' => '/foreign' ], 'navs' => [], 'block' => 'split-image-text' ] );
[ , $otherOpen ] = tklCall( $app, 'builder/open', [ 'template' => (string) ( $otherPage['template'] ?? '' ) ] );
$otherUri = (string) ( $otherOpen['slots'][0] ?? '' );
tklUpload( 50, 40, false, 20 );
[ , $otherUpload ] = tklCall( $app, 'builder/upload', [ 'template' => (string) ( $otherPage['template'] ?? '' ), 'uri' => $otherUri ] );
$otherFile = (string) ( $otherUpload['file'] ?? '' );
$otherBytes = $otherFile === '' ? false : \Nino\Images::read( $app, $otherFile );
[ $statusOther, ] = $keep( [ 'key' => 'fremdes-bild', 'pictures' => [ $uri => [ 'file' => $otherFile ] ] ] );
[ $statusOut, ] = $keep( [ 'key' => 'aus-dem-ordner', 'pictures' => [ $uri => [ 'file' => '../'. $otherFile ] ] ] );
check( 'the file of the upload of another page is not taken for this place, nor is a name that leaves the folder: the block has the picture the page holds',
	$otherFile !== '' && is_string( $otherBytes ) === true && $statusOther === 200 && $statusOut === 200 && $otherBytes !== $slotBytes
	&& ( $folder( 'fremdes-bild' )['blocks/fremdes-bild/images/picture.webp'] ?? '' ) === $slotBytes && ( $folder( 'aus-dem-ordner' )['blocks/aus-dem-ordner/images/picture.webp'] ?? '' ) === $slotBytes );

// A block that is put in and not yet saved is kept: the editor marks the root with the key of the answer and claims the block that was kept - the save takes that, and refuses the claim of the block the root was made of
[ , $fresh ] = tklCall( $app, 'builder/open', [ 'template' => $template ] );
$put = tklPut( $app, $fresh, $template, 'text-narrow' );
$putTexts = $texts + $put['texts'];
[ $statusPut, $keptPut ] = tklCall( $app, 'builder/keep', [ 'template' => $template, 'tree' => $put['tree'], 'at' => (string) $put['at'], 'key' => 'eingefuegt', 'name' => 'Eingefügt', 'description' => 'x', 'category' => 'content', 'texts' => $putTexts, 'pictures' => [] ] );
$markedTree = $put['tree'];
$markedAttrs = [];

foreach( $markedTree[$put['at']]['a'] as $name => $value ) {

	if( $name === 'block' || $name === 'variant' )
		continue;

	$markedAttrs[$name] = $value;

	if( $name === 'id' )
		$markedAttrs['block'] = 'eingefuegt';
}

$markedTree[$put['at']]['a'] = $markedAttrs;
[ $oldClaim ] = tklCall( $app, 'builder/save', [ 'template' => $template, 'tree' => $markedTree, 'texts' => $putTexts, 'pictures' => [], 'inserted' => $put['inserted'], 'base' => $fresh['stamp'] ?? '' ] );
[ $newClaim ] = tklCall( $app, 'builder/save', [ 'template' => $template, 'tree' => $markedTree, 'texts' => $putTexts, 'pictures' => [], 'inserted' => [ $put['id'] => 'eingefuegt' ], 'base' => $fresh['stamp'] ?? '' ] );
check( 'a block put in and kept before the page is saved: the answer is 200, the save of the root marked with the kept block is refused with the claim of the block it was made of and taken with the claim of the block that was kept', $statusPut === 200 && ( $keptPut['key'] ?? '' ) === 'eingefuegt' && $oldClaim === 403 && $newClaim === 200 );

// A picture over what the kernel takes stays the placeholder, and the answer names the place and carries the sentence of the lab
$big = tklUpload( 900, 900, true );
[ $bigStatus, $bigUpload ] = tklCall( $app, 'builder/upload', [ 'template' => $template, 'uri' => $uri ] );
[ $status, $kept ] = $keep( [ 'key' => 'zu-gross', 'pictures' => [ $uri => [ 'file' => (string) ( $bigUpload['file'] ?? '' ) ] ] ] );
$said['theme-lab_keep_placeholder'] = ( $kept['note']['code'] ?? '' );
check( 'a picture the kernel would not take for a block is left: 200, the block has no images/, the answer names the place and carries the note with the code of the lab and the place as its parameter', $bigStatus === 200 && strlen( $big ) > \Nino\Blocks::MAX_PICTURE && $status === 200
	&& ( $kept['pictures']['left'] ?? [] ) === [ 'picture' ] && ( $kept['pictures']['kept'] ?? [ 'x' ] ) === [] && ( $kept['note'] ?? [] ) === [ 'code' => 'theme-lab_keep_placeholder', 'params' => [ 'picture' ] ]
	&& array_filter( array_keys( $folder( 'zu-gross' ) ), static fn( string $path ): bool => str_contains( $path, '/images/' ) === true ) === [] && ( \Nino\Blocks::all( $app )['zu-gross']['origin'] ?? '' ) === 'theme' );

// A frame: the block of the side of the header, written into the working theme with the root id the key makes; the frame itself stays
\Nino\Filesystem::putFileContent( $app, '/templates/frame-header.tpl', "[header-wrap id=\"header\" sticky]\n\t[header-logo]\n[/header-wrap]\n" );
$frameBefore = (string) file_get_contents( $dir. '/private/templates/frame-header.tpl' );
$names = [ 'de_DE' => 'Mein Kopf', 'en_US' => 'My head' ];
[ $status, $checked ] = tklCall( $app, 'builder/keep', [ 'template' => 'frame-header', 'key' => 'mein-kopf', 'name' => $names, 'description' => [], 'check' => true ] );
check( 'a frame asked with check says what it would keep and writes nothing', $status === 200 && ( $checked['checked'] ?? false ) === true && $folder( 'mein-kopf' ) === [] );
[ $status, $frame ] = tklCall( $app, 'builder/keep', [ 'template' => 'frame-header', 'key' => 'mein-kopf', 'name' => $names, 'description' => [] ] );
$frameJson = json_decode( $folder( 'mein-kopf' )['blocks/mein-kopf/block.json'] ?? 'null', true );
check( 'a frame is kept as a block of the side header: 200, the key, the category header, and the kernel lists it as a block of the header of the theme', $status === 200 && ( $frame['key'] ?? '' ) === 'mein-kopf' && ( $frameJson['category'] ?? '' ) === 'header'
	&& ( \Nino\Blocks::all( $app )['mein-kopf']['side'] ?? '' ) === 'header' && ( \Nino\Blocks::all( $app )['mein-kopf']['origin'] ?? '' ) === 'theme' && $projectBlocks() === [ '/vom-projekt/block.json', '/vom-projekt/block.tpl' ] );
// The header of the project is the build's here (the theme names start-header): the build that follows the keeping writes it from the block anew, so the frame is the block's and not the text the test wrote
check( '...its root has the key as its id, and the frame is the one the theme builds, not the text written over it', str_contains( $folder( 'mein-kopf' )['blocks/mein-kopf/block.tpl'] ?? '', '[header-wrap id="mein-kopf" ' ) === true && (string) file_get_contents( $dir. '/private/templates/frame-header.tpl' ) === ( $folder( 'start-header' )['blocks/start-header/block.tpl'] ?? '' ) && $frameBefore !== (string) file_get_contents( $dir. '/private/templates/frame-header.tpl' ) );
[ $status, $body ] = tklCall( $app, 'builder/keep', [ 'template' => 'frame-header', 'key' => 'mein-kopf', 'name' => $names, 'description' => [] ] );
check( 'a key of a frame that is taken is refused with the code of the frames and the field key', $status === 409 && ( $body['code'] ?? '' ) === 'builder_frame_taken' && ( $body['field'] ?? '' ) === 'key' );
// The mark the Builder sets after the answer: the root says the block it was kept as, and the page and the frame take it with their next save
$marked = static function( array $tree, string $key ): array {

	$root = [];

	foreach( $tree[1]['a'] ?? [] as $name => $value ) {

		if( $name === 'block' )
			continue;

		$root[$name] = $value;

		if( $name === 'id' )
			$root['block'] = $key;
	}

	$tree[1]['a'] = $root;

	return $tree;
};
[ , $reopened ] = tklCall( $app, 'builder/open', [ 'template' => $template ] );
[ $saved ] = tklCall( $app, 'builder/save', [ 'template' => $template, 'tree' => $marked( $reopened['tree'], 'mit-bild' ), 'texts' => [], 'pictures' => [], 'base' => $reopened['stamp'] ?? '' ] );
[ , $reopened ] = tklCall( $app, 'builder/open', [ 'template' => $template ] );
check( 'the page saves with the mark of the block it was kept as at its root: 200, and the next opening has it behind the id', $saved === 200 && ( $reopened['tree'][1]['a']['block'] ?? '' ) === 'mit-bild' && array_keys( $reopened['tree'][1]['a'] ?? [] )[1] === 'block' );
[ , $head ] = tklCall( $app, 'builder/frame-open', [ 'template' => 'frame-header' ] );
$headTree = $head['tree'] ?? [];
$at = array_key_first( array_filter( $headTree, static fn( array $node ): bool => ( $node['n'] ?? '' ) === 'header-wrap' ) );
$mark = $headTree;
$mark[$at]['a'] = array_slice( $mark[$at]['a'], 0, 1, true ) + [ 'block' => 'mein-kopf' ] + array_slice( $mark[$at]['a'], 1, null, true );
[ $saved ] = tklCall( $app, 'builder/frame-save', [ 'template' => 'frame-header', 'tree' => $mark, 'texts' => [], 'base' => $head['stamp'] ?? '' ] );
[ , $head ] = tklCall( $app, 'builder/frame-open', [ 'template' => 'frame-header' ] );
check( 'the frame saves with the mark as well', $saved === 200 && ( $head['tree'][$at]['a']['block'] ?? '' ) === 'mein-kopf' );

// A frame is the design's: an account that holds the right of the lab and the door of the pages, and not the design, keeps no frame - and its page it keeps
ninoUser( $app, 'no-design@example.com', [ ThemeLab::PERM, '/_admin/builder/manage' ] );
$treeDoor = tklTree( $dir );
[ $statusDoor ] = tklCall( $app, 'builder/keep', [ 'template' => 'frame-header', 'key' => 'ohne-design', 'name' => $names, 'description' => [] ] );
check( 'a frame is kept by no account that lacks the door of the design: 403, nothing is written', $statusDoor === 403 && tklTree( $dir ) === $treeDoor && $folder( 'ohne-design' ) === [] );

ninoUser( $app, 'builder-only@example.com', [ '/_admin/builder/manage', '/_admin/builder/design/*' ] );
$treeAfter = tklTree( $dir );
[ $status ] = tklCall( $app, 'builder/keep', [ 'template' => 'frame-header', 'key' => 'ohne-recht', 'name' => $names, 'description' => [] ] );
check( 'a frame is kept by no account that lacks the right of the lab: 403, nothing is written', $status === 403 && tklTree( $dir ) === $treeAfter );


check( 'the codes this suite got are the two the words of the lab have for it, each with its sentence in both languages', ( function() use ( $said, $sentences ): bool {

	$codes = array_values( array_unique( array_filter( $said ) ) );
	sort( $codes );

	return $codes === [ 'theme-lab_keep_placeholder', 'theme-lab_take_block' ] && array_filter( [ 'en_US', 'de_DE' ], static fn( string $locale ): bool => isset( $sentences[$locale]['[[/_admin/error/theme-lab_keep_placeholder]]'], $sentences[$locale]['[[/_admin/error/theme-lab_take_block]]'] ) === false ) === [];
} )() );

ninoDone( $app );

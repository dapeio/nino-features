<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-lookpool-resting-smoke.php		Contract test for the looks the feature delivers whose feature is switched off: a look of the pool may style a sister of its own component (table-price styles
 *																					.table-cell, slider-cards styles .slide), and the look of a feature that is off rests - the lab is not refused for it, through the real actions of the panel with every feature of
 *																					the catalogue installed
 *
 *																					A. the file of the look pool is made with Collections switched off, and holds the looks of its components
 *																					B. a look of Slider is taken, Slider is switched off, and the lab saves
 *																					C. a state that holds the working theme with the look of Slider is put back with Slider switched off, and the build says the group rests
 *																					D. a class of a component that is no component of the feature stays foreign with the feature off
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-lookpool-resting-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-lookpool-resting-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;

/** The next request: nothing of the register is kept from the last one, it is read anew and the modules start */
function restRestart( array &$appData ): void {

	foreach( array_keys( $appData ) as $key )
		if( str_starts_with( (string) $key, './nino/register/' ) === true )
			unset( $appData[$key] );

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Navigation' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of the workbench, as the panel sends it; the body of an answer that is no json (the file of the pool) is as it is */
function restCall( array &$appData, string $action, array $data = [] ): array {

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data + [ 'locale' => 'en_US' ], $action );

	return [ $status, is_string( $body ) === true ? $body : json_decode( (string) json_encode( $body ), true ) ];
}

/** A feature switched off, and the next request */
function restOff( array &$appData, string $key ): bool {

	$result = \Nino\Features::deactivate( $appData, $key );
	restRestart( $appData );

	return $result === true && ( \Nino\Features::get( $appData, $key )['active'] ?? true ) === false;
}

/** A feature switched on, and the next request */
function restOn( array &$appData, string $key ): bool {

	$result = \Nino\Features::activate( $appData, $key );
	restRestart( $appData );

	return $result === true && ( \Nino\Features::get( $appData, $key )['active'] ?? false ) === true;
}

$appData = ninoSandbox( 'theme-lab-lookpool-resting' );
$dir = ninoSandboxDir( $appData );

foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
	is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

// Every feature of the catalogue is on, as the website of an editor has them before one of them is switched off
$off = [];

foreach( array_keys( \Nino\Features::all( $appData ) ) as $key )
	if( ( $result = \Nino\Features::activate( $appData, $key ) ) !== true )
		$off[$key] = (string) $result;

restRestart( $appData );
ninoUser( $appData, 'maker@example.com' );

$stamp = static function() use ( &$appData ): string { return Theme::stamp( $appData ); };
$working = static function() use ( &$appData ): array { return Theme::current( $appData )['files']; };
$problem = static function( array $answer ): string { return (string) ( $answer[1]['code'] ?? '' ). ' '. json_encode( $answer[1]['params'] ?? [] ); };

echo "A. The file of the look pool\n";

check( 'the features of the looks are on: Collections, Slider and the lab', array_diff( [ 'collections', 'slider', 'theme', 'theme-lab' ], array_keys( \Nino\Features::all( $appData ) ) ) === [] && array_intersect( [ 'collections', 'slider', 'theme', 'theme-lab' ], array_keys( $off ) ) === [] );
check( 'Collections is switched off, its components are not in the register, and the table of Basis is', restOff( $appData, 'collections' ) === true && array_key_exists( 'collection-list', \Nino\Components::components( $appData ) ) === false && array_key_exists( 'table-cell', \Nino\Components::components( $appData ) ) === true );

$file = restCall( $appData, 'theme-lab/pool-download' );
$in = is_string( $file[1] ) === true ? \Nino\Archive::read( $file[1], 'ThemeLab', \Nino\Modules\ThemeLab\BlockPool::fileEntries(), \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS[\Nino\Packages::THEME]['bytes'] ) : null;
check( 'the file of the pool is made: 200'. ( $file[0] === 200 ? '' : ' - '. $problem( $file ) ), $file[0] === 200 && is_array( $in ) === true );
check( 'it holds the look table-price, which styles .table-cell, byte for byte as it is delivered', is_array( $in ) === true && count( array_filter( array_keys( $in ), static fn( string $path ): bool => str_starts_with( $path, 'pool-looks/table-price/' ) === true ) ) === 2
	&& ( $in['pool-looks/table-price/parts/table/looks/table.price.css'] ?? '' ) === (string) file_get_contents( NINO_FEATURES_DIR. '/ThemeLab/pool-looks/table-price/parts/table/looks/table.price.css' ) );
check( 'it holds the look collection-list-cards of the feature that is off, byte for byte as well', is_array( $in ) === true && ( $in['pool-looks/collection-list-cards/parts/collection/looks/collection-list.cards.css'] ?? '' ) === (string) file_get_contents( NINO_FEATURES_DIR. '/ThemeLab/pool-looks/collection-list-cards/parts/collection/looks/collection-list.cards.css' ) );
check( 'Collections is switched on', restOn( $appData, 'collections' ) === true );

echo "\nB. A look of Slider, Slider switched off, a save\n";

[ $status ] = restCall( $appData, 'theme-lab/lookpool-take', [ 'entry' => 'slider-cards', 'stamp' => $stamp() ] );
check( 'the look slider-cards is taken with Slider on: 200', $status === 200 && ( $working()['parts/slider/looks/slider.cards.css'] ?? '' ) !== '' );

// The state that holds the working theme with the look: the shipped theme is activated over it, through Theme, which the lab requires
$status = Theme::activate( $appData, 'shipped', 'nino', $stamp() )['problem'] === null ? 200 : 0;
$states = restCall( $appData, 'theme/states' );
$held = array_values( array_filter( (array) ( $states[1]['states'] ?? [] ), static fn( array $state ): bool => ( $state['whole'] ?? false ) === true ) )[0] ?? [];
check( 'the shipped theme is activated over it and a state holds the working theme with the look', $status === 200 && ( $held['id'] ?? '' ) !== '' && isset( $working()['parts/slider/looks/slider.cards.css'] ) === false );

[ $status, $back ] = restCall( $appData, 'theme/restore', [ 'id' => $held['id'] ?? '', 'stamp' => $stamp() ] );
check( 'the state is put back with everything on: 200'. ( $status === 200 ? '' : ' - '. $problem( [ $status, $back ] ) ), $status === 200 && isset( $working()['parts/slider/looks/slider.cards.css'] ) === true );

check( 'Slider is switched off, its components are not in the register', restOff( $appData, 'slider' ) === true && array_key_exists( 'slide', \Nino\Components::components( $appData ) ) === false );

// The standard look of a section title is switched: a change of a group the lab has, saved while the working theme holds the look of the group that rests
$sectionPart = (array) json_decode( (string) ( $working()['parts/section/part.json'] ?? '' ), true );
$sectionPart['standard'] = $sectionPart['standard'] ?? [];

if( isset( $sectionPart['standard']['section-title'] ) === true )
	unset( $sectionPart['standard']['section-title'] );
else
	$sectionPart['standard']['section-title'] = 'regular';

$before = $working();
[ $status, $saved ] = restCall( $appData, 'theme-lab/save', [ 'stamp' => $stamp(), 'files' => [ 'parts/section/part.json' => (string) json_encode( $sectionPart, JSON_PRETTY_PRINT ) ] ] );
check( 'the lab saves with Slider off, though the look in the working theme styles .slide: 200'. ( $status === 200 ? '' : ' - '. $problem( [ $status, $saved ] ) ), $status === 200 && $working() !== $before && isset( $working()['parts/slider/looks/slider.cards.css'] ) === true );

echo "\nC. A state put back with Slider switched off\n";

[ $status, $back ] = restCall( $appData, 'theme/restore', [ 'id' => $held['id'] ?? '', 'stamp' => $stamp() ] );
check( 'the state is put back with Slider off: 200'. ( $status === 200 ? '' : ' - '. $problem( [ $status, $back ] ) ), $status === 200 && isset( $working()['parts/slider/looks/slider.cards.css'] ) === true );

$report = Theme::report( $appData );
check( 'the build says the group slider rests: it is absent', in_array( 'slider', (array) ( $report['absent'] ?? [] ), true ) === true );

echo "\nD. A class of another group\n";

// The preview of the lab holds the css of the look to the rule of a part: the class of the component of the group that is off is its own, the class of a component of another group is not, whether that feature is on or off
$cards = static function( string $css ) use ( &$appData, $stamp ): array {
	return restCall( $appData, 'theme-lab/preview', [ 'stamp' => $stamp(), 'files' => [ 'parts/slider/looks/slider.cards.css' => $css ] ] );
};

$own = $cards( ".slider--look-cards .slide { padding: 0; }\n" );
$basis = $cards( ".slider--look-cards .section-col { padding: 0; }\n" );
$collection = $cards( ".slider--look-cards .collection-list-row { padding: 0; }\n" );
check( 'with Slider off the preview takes the class .slide, which is a component of Slider: 200'. ( $own[0] === 200 ? '' : ' - '. $problem( $own ) ), $own[0] === 200 );
check( 'and refuses .section-col, a class of Basis: 400', $basis[0] === 400 && str_contains( json_encode( $basis[1] ), 'section-col' ) === true );
check( 'and refuses .collection-list-row with Collections on: 400', $collection[0] === 400 && str_contains( json_encode( $collection[1] ), 'collection-list-row' ) === true );
check( 'and refuses .collection-list-row with Collections off as well: 400', restOff( $appData, 'collections' ) === true && ( $also = $cards( ".slider--look-cards .collection-list-row { padding: 0; }\n" ) )[0] === 400 && str_contains( json_encode( $also[1] ), 'collection-list-row' ) === true );

ninoDone( $appData );

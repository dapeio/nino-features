<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-files-seed-smoke.php		The place of the app icon of the files: what activating the package puts in the project is a slot of 512 by 512 pixels that the images of the kernel know, with the label in the language of the project,
 *															empty until the owner uploads a picture, and a second activation leaves it as the owner made it.
 *
 *	Usage: php features/CrmFiles/tests/crm-files-seed-smoke.php
 *	       NINO_ROOT=../nino php features/CrmFiles/tests/crm-files-seed-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-files-seed-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static function() use ( $features ): void {
	cfRemove( $features );
} );

foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'CrmFiles' ] as $name )
	cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-files-seed-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

$a = ninoSandbox( 'crm-files-seed' );
$slot = '/icon/crm-files';

check( 'before the package is on the kernel does not know the place of the icon of the files', \Nino\Images::getSlot( $a, $slot ) === false );

foreach( [ 'basis', 'members', 'files', 'crm', 'crm-files' ] as $key )
	\Nino\Features::activate( $a, $key ) === true || exit( "the suite cannot switch on ". $key. "\n" );

check( 'activating the package gives the kernel the place of the icon: 512 by 512 pixels, the label of the project language, no picture yet', \Nino\Images::getSlot( $a, $slot ) === [ 'label' => 'App-Icon Dateien', 'width' => 512, 'height' => 512, 'filename' => null ] );
\Nino\Images::putSlot( $a, $slot, [ 'label' => 'Meine Dateien', 'width' => 512, 'height' => 512 ] );
\Nino\Features::activate( $a, 'crm-files' );
check( 'a second activation leaves the place as the owner made it', ( \Nino\Images::getSlot( $a, $slot )['label'] ?? '' ) === 'Meine Dateien' );

// A project whose own language is English gets the English label of the same place
$e = ninoSandbox( 'crm-files-seed-en' );
$e['/nino/locales/native'] = 'en_US';
$e['./nino/locales/current'] = 'en_US';
foreach( [ 'basis', 'members', 'files', 'crm', 'crm-files' ] as $key )
	\Nino\Features::activate( $e, $key ) === true || exit( "the suite cannot switch on ". $key. " in English\n" );
check( 'in a project in English the place of the icon has the English label', ( \Nino\Images::getSlot( $e, $slot )['label'] ?? '' ) === 'App icon files' );

echo "\n";
ninoDone( $a );

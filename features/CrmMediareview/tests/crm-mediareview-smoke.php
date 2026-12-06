<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-mediareview-smoke.php		The test of the feature CrmMediareview, over real requests to the endpoint of the CRM and to the route of the portal. Written as a probe first.
 *
 *	Usage: php features/CrmMediareview/tests/crm-mediareview-smoke.php
 *	       NINO_ROOT=../nino php features/CrmMediareview/tests/crm-mediareview-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

if( in_array( $argv[1] ?? '', [ 'worker' ], true ) )
	$features = (string) $argv[2];
else {
	$features = sys_get_temp_dir(). '/nino-crm-mediareview-features-'. bin2hex( random_bytes( 6 ) );
	mkdir( $features, 0755, true );

	foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'Pdf', 'CrmDocuments', 'CrmFiles', 'CrmPortal', 'CrmMediareview' ] as $name )
		cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

	// The package that answers the hook of the page with a text the suite sets: for the answers the package must not trust
	cfCopy( __DIR__. '/fixtures/CrmPageProbe', $features. '/CrmPageProbe' );
}

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-mediareview-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

$signals = sys_get_temp_dir(). '/nino-crm-mediareview-signals-'. bin2hex( random_bytes( 6 ) );

if( ( $argv[1] ?? '' ) !== 'worker' ) {
	mkdir( $signals, 0755, true );

	register_shutdown_function( static function() use ( $features, $signals ): void {

		foreach( (array) ( $GLOBALS['cfSandboxes'] ?? [] ) as $folder )
			cfRemove( (string) $folder );

		cfRemove( $features );
		cfRemove( $signals );
	} );
}

require __DIR__. '/world.php';
require __DIR__. '/workers.php';
require __DIR__. '/checks-main.php';
require __DIR__. '/checks-erase.php';
require __DIR__. '/checks-race.php';

ninoDone( $GLOBALS['cfMain'] );

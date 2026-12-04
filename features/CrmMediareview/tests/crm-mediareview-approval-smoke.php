<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-mediareview-approval-smoke.php		The approval of a version, on the server: the route of the customer, the record and its entry of the logbook, the mail, what keeps an approved version as it is (the hold of Files, the hold of the project, the comments that are closed),
 *																				the action of the owner, the first screen, the deletion of a client, the test phase, and the races of an approval with a change of the file and with the deletion of the client - with a second process, by files and never by a sleep.
 *
 *	Usage: php features/CrmMediareview/tests/crm-mediareview-approval-smoke.php
 *	       NINO_ROOT=../nino php features/CrmMediareview/tests/crm-mediareview-approval-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

if( in_array( $argv[1] ?? '', [ 'worker' ], true ) )
	$features = (string) $argv[2];
else {
	$features = sys_get_temp_dir(). '/nino-crm-mediareview-approval-'. bin2hex( random_bytes( 6 ) );
	mkdir( $features, 0755, true );

	foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'Pdf', 'CrmDocuments', 'CrmFiles', 'CrmMediareview' ] as $name )
		cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

	cfCopy( __DIR__. '/fixtures/CrmPortal', $features. '/CrmPortal' );
}

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-mediareview-approval-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

$signals = sys_get_temp_dir(). '/nino-crm-mediareview-approval-signals-'. bin2hex( random_bytes( 6 ) );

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
require __DIR__. '/functions-approval.php';
require __DIR__. '/workers-approval.php';
require __DIR__. '/checks-approval.php';
require __DIR__. '/checks-approval-race.php';

ninoDone( $web );

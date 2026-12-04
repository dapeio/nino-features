<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-files-smoke.php		The test of the feature CrmFiles, over real requests to the endpoint of the CRM and to the routes of the package: the schema and what the package enters, the folder of a project and the upload folder of a client, the
 *												download of a project, the rules of Access for a member of a client, the actions of the files and the folders, the hook of the packages that hold a file (with a package of the fixtures), the ZIPs (no leftover,
 *												no database opened, the memory held flat for a large file), the overview and the figures, the deletion of a client and the test phase against uploads, moves and releases of a second process, the status, the
 *												hooks the package hears and the setting that is its own. One pin for each behaviour, over the structure and never the words.
 *
 *	Usage: php features/CrmFiles/tests/crm-files-smoke.php
 *	       NINO_ROOT=../nino php features/CrmFiles/tests/crm-files-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

if( in_array( $argv[1] ?? '', [ 'worker', 'locker' ], true ) )
	$features = (string) $argv[2];
else {
	$features = sys_get_temp_dir(). '/nino-crm-files-features-'. bin2hex( random_bytes( 6 ) );
	mkdir( $features, 0755, true );

	foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'Pdf', 'CrmDocuments', 'CrmFiles' ] as $name )
		cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

	// The package of the fixtures that listens to the hook of the held files: it is a package of its own, with its own folder and namespace
	cfCopy( __DIR__. '/fixtures/CrmFilesHold', $features. '/CrmFilesHold' );
}

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-files-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

// The files the processes of the suite wait for one another by lie in a folder of their own, which goes with the run
$signals = sys_get_temp_dir(). '/nino-crm-files-signals-'. bin2hex( random_bytes( 6 ) );

if( in_array( $argv[1] ?? '', [ 'worker', 'locker' ], true ) === false ) {
	mkdir( $signals, 0755, true );

	register_shutdown_function( static function() use ( $features, $signals ): void {

		foreach( (array) ( $GLOBALS['cfSandboxes'] ?? [] ) as $folder )
			cfRemove( (string) $folder );

		cfRemove( $features );
		cfRemove( $signals );
	} );
}

require __DIR__. '/world.php';

// --- The processes the suite starts -------------------------------------------------------------------------------------

require __DIR__. '/workers.php';

// --- The world of the suite -----------------------------------------------------------------------------------------------

require __DIR__. '/checks-main.php';
require __DIR__. '/checks-surface.php';

ninoDone( $GLOBALS['cfMain'] );

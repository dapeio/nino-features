<?php
declare(strict_types=1);

/**
 *	A second and a third process on a sandbox that design-smoke.php made: a restore of a backup, and a save of the values of the brand that lands while
 *	the restore is under way - each a request of its own, as two sessions of the same project would run them.
 *
 *	Usage: php restore-save.php <sandbox> <restore|save> <signals> [<backup>]
 *
 *	restore <backup>		restores the backup; after the callback of this feature and before the kernel copies the files of the archive it stops
 *											and waits for the save: for the save to have been built where the stylesheet is not held, and for the save to be at its build
 *											where it is. Writes <signals>/restore-held (1 where the restore holds the lock of the stylesheet), then <signals>/restore-answer
 *	save								waits for the restore to stand still, writes the values the way design/save does, tells the restore it is about to build,
 *											builds, tells it is built, and writes <signals>/save-answer
 *
 *	The kernel is the one NINO_ROOT names, the features are the directory above the one this file stands in.
 */

$root = (string) getenv( 'NINO_ROOT' );
define( 'NINO_FEATURES_DIR', dirname( __DIR__, 3 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Design;

[ , $sandbox, $role, $signals ] = $argv;

/** Wait for a signal file; a process that waits for good is a failure of the suite, not a hang of it */
$waitFor = static function( string $name ) use ( $signals ): void {

	$deadline = microtime( true ) + 60;

	while( is_file( $signals. '/'. $name ) === false ) {

		if( microtime( true ) > $deadline )
			exit( 3 );

		usleep( 1000 );
		clearstatcache();
	}
};

$app = [ './nino/uid' => $sandbox ];
\Nino\AppData::prepare( $app );
$app['./nino/filesystem/path'] = $sandbox;
$app['./nino/filesystem/configpath'] = $sandbox. '/private';
$app['./nino/filesystem/contentpath'] = $sandbox. '/private';
$app['./nino/filesystem/publicpath'] = $sandbox. '/public';
$app['./nino/locales/current'] = 'de_DE';
$app['/nino/locales/native'] = 'de_DE';
$app['/nino/locales/available'] = [ 'de_DE', 'en_US' ];
$app['/nino/dir'] = '';
$app['/nino/install/texts'] = \Nino\VERSION;
$app['./nino/test/sandbox'] = $sandbox;
$app['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $app, '/config.php', [] )['/nino/modules'] ?? [] );
\Nino\Modules::callModules( $app, 'init' );

if( $role === 'restore' ) {

	// Registered after the callback of the feature, so that it runs when that has done its part and the kernel has not copied a file yet
	\Nino\Callbacks::registerCallback( $app, '/nino/admin/restore', static function( array &$appData, array &$args ) use ( $signals, $waitFor ): void {

		$held = \Nino\Filesystem::isLocked( $appData, Design::SHEET );
		file_put_contents( $signals. '/restore-held', $held === true ? '1' : '0' );
		touch( $signals. '/restore-paused' );
		$waitFor( $held === true ? 'save-to-build' : 'save-built' );
	} );

	$answer = \Nino\Modules\Backups\Admin::restore( $app, $argv[4], $notice );
	file_put_contents( $signals. '/restore-answer', json_encode( $answer ) );
}
else {

	$waitFor( 'restore-paused' );
	\Nino\Filesystem::putFileContent( $app, Design::VALUES, [ 'color-1' => '#00aa00' ] );
	touch( $signals. '/save-to-build' );
	$built = Design::build( $app );
	touch( $signals. '/save-built' );
	file_put_contents( $signals. '/save-answer', json_encode( $built ) );
}

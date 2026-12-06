<?php
declare(strict_types=1);

/**
 *	Nino features
 *	answers-smoke.php	The hooks of backup and restore that the features of this catalogue register, held to the answers of their manifests: every feature that registers
 *										\Nino\Backup::HOOK or ::RESTORE_HOOK in init() names it in 'answers', and every feature that names one in 'answers' registers it. What
 *										registers is read from the run - every feature of this repository is switched on, init() of every module is called, and each callback
 *										of the two hooks is traced to its feature the way \Nino\Backup does it (the class of the callback is the module of the feature or below
 *										its namespace) - and what is named from \Nino\Features::all(), so no list of features is kept by hand. A callback of the two hooks that
 *										no feature owns is a line of its own.
 *
 *	Usage: php tests/answers-smoke.php
 *	       NINO_ROOT=/path/to/nino php tests/answers-smoke.php
 */

$repo = dirname( __DIR__ );
$root = getenv( 'NINO_ROOT' ) ?: dirname( $repo ). '/nino';
$root = realpath( $root ) ?: $root;

if( is_file( $root. '/tests/harness.php' ) === false ) {
	fwrite( STDERR, 'No Nino checkout with tests/harness.php at '. $root. ' - clone https://github.com/dapeio/nino beside this repository or set NINO_ROOT'. "\n" );
	exit( 2 );
}

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $repo. '/features' );
require $root. '/tests/harness.php';

$appData = ninoSandbox( 'answers' );
$appData[\Nino\Html::TREES_SWITCH] = false;

// Every feature of this repository by the module its manifest names, as /nino/modules lists it
$modules = [];

foreach( (array) scandir( $repo. '/features' ) as $directory )
	if( $directory[0] !== '.' && is_file( $repo. '/features/'. $directory. '/feature.php' ) === true )
		$modules[] = '\\Nino\\Modules\\'. $directory;

$appData['/nino/modules'] = $modules;
$features = \Nino\Features::all( $appData );
ninoWarnings();

check( 'every feature of the catalogue is read by the kernel', count( $features ) === count( $modules ) );

\Nino\Modules::callModules( $appData, 'init' );
$initWarnings = ninoWarnings();
check( 'init() of every module runs without a warning'. ( $initWarnings === [] ? '' : ' - NOT: '. implode( ' | ', array_map( 'json_encode', $initWarnings ) ) ), $initWarnings === [] );

$hooks = [ \Nino\Backup::HOOK, \Nino\Backup::RESTORE_HOOK ];

// The hooks each feature registers, by the key of the feature
$registers = [];

foreach( $hooks as $hook )
	foreach( \Nino\Callbacks::registered( $appData, $hook ) as $callback ) {

		$owner = \Nino\Callbacks::owner( $callback );
		$found = null;

		foreach( $features as $key => $feature ) {

			$module = ltrim( (string) $feature['module'], '\\' );

			if( $owner !== null && ( $owner === $module || str_starts_with( $owner, $module. '\\' ) === true ) ) {
				$found = (string) $key;
				break;
			}
		}

		check( 'a callback of the hook '. $hook. ' belongs to a feature'. ( $found === null ? ' - NOT: '. ( $owner ?? 'a callback without a class' ). ' registers it and no feature owns it' : '' ), $found !== null );

		if( $found !== null )
			$registers[$found][$hook] = true;
	}

foreach( $hooks as $hook )
	check( 'at least one feature registers the hook '. $hook, count( array_filter( $registers, static fn( array $own ): bool => isset( $own[$hook] ) ) ) >= 1 );

$without = array_keys( array_filter( $features, static fn( array $feature ): bool => is_array( $feature['answers'] ?? null ) === false ) );
check( 'Features::all() carries answers for every feature'. ( $without === [] ? '' : ' - NOT: '. implode( ', ', $without ). ' without' ), $without === [] );

foreach( $features as $key => $feature ) {

	$answers = (array) ( $feature['answers'] ?? [] );

	foreach( $hooks as $hook ) {

		$registered = isset( $registers[$key][$hook] );
		$named = in_array( $hook, $answers, true );

		if( $registered === true || $named === true )
			check( 'the feature '. $key. ' '. ( $registered === true ? 'registers' : 'does not register' ). ' the hook '. $hook. ' and '. ( $named === true ? 'names' : 'does not name' ). ' it in answers', $registered === $named );
	}
}

ninoDone( $appData );

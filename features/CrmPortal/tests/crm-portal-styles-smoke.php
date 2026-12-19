<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-portal-styles-smoke.php		The sheets of the styles of the portal (assets/styles/<key>.css) and the roles of assets/portal.css they set: a sheet sets only roles that section 1 of the portal's sheet says, each of them is
 *													read - by a rule of the portal or of a package, or by another role that is - and a sheet paints nothing through the roles of the brand (--brand-*), which the language picker and the switch of the mode in
 *													the bar read as well. Structure over the files that ship: no value and no name of a role is held here.
 *
 *	Usage: php features/CrmPortal/tests/crm-portal-styles-smoke.php
 *	       NINO_ROOT=../nino php features/CrmPortal/tests/crm-portal-styles-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$a = ninoSandbox( 'crm-portal-styles' );

/**
 *	A stylesheet without its comments
 *
 *	@param		string		$file
 *
 *	@return 	string
 */
function psCss( string $file ): string {

	return (string) preg_replace( '~/\*.*?\*/~s', '', (string) file_get_contents( $file ) );
}

/**
 *	The custom properties a text declares (a name followed by a colon), with their values, in order
 *
 *	@param		string		$css
 *
 *	@return 	array													Name => value
 */
function psDeclared( string $css ): array {

	preg_match_all( '~(--[a-z0-9-]+)\s*:\s*([^;]*);~', $css, $found, PREG_SET_ORDER );

	return array_column( $found, 2, 1 );
}

/**
 *	The names a text reads with var()
 *
 *	@param		string		$css
 *
 *	@return 	array
 */
function psRead( string $css ): array {

	preg_match_all( '~var\(\s*(--[a-z0-9-]+)~', $css, $found );

	return array_values( array_unique( $found[1] ) );
}

$catalogue = dirname( __DIR__, 2 );
$portal = psCss( __DIR__. '/../assets/portal.css' );
$open = strpos( $portal, ':where(:root) {' );
$close = $open === false ? false : strpos( $portal, "\n}", $open );
$block = $open === false || $close === false ? '' : substr( $portal, $open, $close - $open );
$roles = psDeclared( $block );
$rules = substr( $portal, (int) $close );

foreach( (array) glob( $catalogue. '/Crm*/assets/*.css' ) as $file )
	if( realpath( (string) $file ) !== realpath( __DIR__. '/../assets/portal.css' ) )
		$rules .= "\n". psCss( (string) $file );

// A role is read when a rule reads it or a role that is read does
$reached = psRead( $rules );

do {

	$before = count( $reached );

	foreach( $roles as $name => $value )
		if( in_array( $name, $reached, true ) === true )
			$reached = array_values( array_unique( array_merge( $reached, psRead( $value ) ) ) );
} while( count( $reached ) !== $before );

$sheets = (array) glob( __DIR__. '/../assets/styles/*.css' );
check( 'section 1 of the sheet of the portal sets roles, and the portal brings at least one style sheet', $roles !== [] && $sheets !== [] );

foreach( $sheets as $sheet ) {

	$name = basename( (string) $sheet, '.css' );
	$css = psCss( (string) $sheet );
	$set = psDeclared( $css );
	$reads = array_filter( psRead( $css ), static fn( string $role ): bool => str_starts_with( $role, '--crm-' ) );

	check( "the sheet of the style $name sets roles and every one of them is a role that section 1 of the portal's sheet sets", $set !== [] && array_diff( array_keys( $set ), array_keys( $roles ) ) === [] );
	check( "the sheet of the style $name reads only roles of the portal that section 1 sets", array_diff( $reads, array_keys( $roles ) ) === [] );
	check( "the sheet of the style $name sets no role of the brand: a role of the brand moved in a rule of the bar or the menu turns the picker of the language and the switch of the mode", array_filter( array_keys( $set ), static fn( string $role ): bool => str_starts_with( $role, '--brand-' ) ) === [] );
	check( "every role the sheet of the style $name sets is read by a rule of the portal or of a package, or by a role that is", array_diff( array_keys( $set ), $reached ) === [] );
}

echo "\n";
ninoDone( $a );

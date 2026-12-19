<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-portal-styles-smoke.php		The sheets of the styles of the portal (assets/styles/<key>.css) and the roles of assets/portal.css they set: a sheet sets only roles that section 1 of the portal's sheet says, each of them is
 *													read - by a rule of the portal or of a package, or by another role that is - and a sheet sets no role of the brand (--brand-*) in the block of values: the language picker and the switch of the mode in
 *													the bar read them, so a sheet that paints the bar sets them in a rule of the bar (.crm-bar) and nowhere else. The roles a style needs beyond the standard (the border of a card, the type of a title that is no heading, the size of a title, the two filters) are set by section 1 and read by the rules that paint the part, in the portal and in the packages. Structure over the files that ship: no value is held here.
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

/**
 *	The rules of a stylesheet (comments gone) as [ selector, body ], the rules inside an at-rule (@media, @supports) with them
 *
 *	@param		string		$css
 *
 *	@return 	array
 */
function psRules( string $css ): array {

	$rules = [];
	$depth = 0;
	$start = 0;
	$head = '';

	for( $at = 0, $end = strlen( $css ); $at < $end; $at++ ) {

		if( $css[$at] === '{' ) {

			if( $depth === 0 || $head === '' )
				$head = trim( substr( $css, $start, $at - $start ) );

			$depth++;
			$start = $at + 1;

			if( str_starts_with( $head, '@' ) === true ) {

				$head = '';
				$depth--;
			}
		} elseif( $css[$at] === '}' ) {

			$depth = max( 0, $depth - 1 );

			if( $head !== '' ) {

				$rules[] = [ $head, substr( $css, $start, $at - $start ) ];
				$head = '';
			}

			$start = $at + 1;
		}
	}

	return $rules;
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
	$rulesOf = psRules( $css );
	$valueBlocks = array_filter( $rulesOf, static fn( array $rule ): bool => $rule[0] === ':where(:root)' );
	$set = psDeclared( implode( "\n", array_column( $valueBlocks, 1 ) ) );
	$others = array_filter( $rulesOf, static fn( array $rule ): bool => $rule[0] !== ':where(:root)' );
	$reads = array_filter( psRead( $css ), static fn( string $role ): bool => str_starts_with( $role, '--crm-' ) );
	// A role of the brand is set in a rule of the bar and nowhere else; a rule outside the block of values sets no other custom property
	$barSets = [];
	$strays = [];

	foreach( $others as [ $selector, $body ] )
		foreach( array_keys( psDeclared( $body ) ) as $declared )
			if( $selector === '.crm-bar' && str_starts_with( $declared, '--brand-' ) === true )
				$barSets[] = $declared;
			else
				$strays[] = $declared;

	check( "the sheet of the style $name has one block of values (:where(:root)), it sets roles and every one of them is a role that section 1 of the portal's sheet sets", count( $valueBlocks ) === 1 && $set !== [] && array_diff( array_keys( $set ), array_keys( $roles ) ) === [] );
	check( "the sheet of the style $name reads only roles of the portal that section 1 sets", array_diff( $reads, array_keys( $roles ) ) === [] );
	check( "the sheet of the style $name sets no role of the brand in its block of values: a role of the brand moved there turns the picker of the language and the switch of the mode in the dark", array_filter( array_keys( $set ), static fn( string $role ): bool => str_starts_with( $role, '--brand-' ) ) === [] );
	check( "the sheet of the style $name sets a role of the brand only in a rule of the bar (.crm-bar), where the picker of the language and the switch of the mode stand, and no other custom property outside its block of values", $strays === [] );
	check( "every role the sheet of the style $name sets is read by a rule of the portal or of a package, or by a role that is", array_diff( array_keys( $set ), $reached ) === [] );
}

/**
 *	The value a rule body gives a property (the last declaration), or null where it gives none; the prefixed twin of a property is another property
 *
 *	@param		string		$body
 *	@param		string		$property
 *
 *	@return 	string|null
 */
function psProp( string $body, string $property ): ?string {

	preg_match_all( '~(?<![\w-])'. preg_quote( $property, '~' ). '\s*:\s*([^;]*)~', $body, $found );

	return $found[1] === [] ? null : trim( (string) end( $found[1] ) );
}

/**
 *	The bodies of the rules of a stylesheet whose selector is exactly one of the given ones
 *
 *	@param		array			$rules									As psRules() gives them
 *	@param		array			$selectors
 *
 *	@return 	array
 */
function psBodies( array $rules, array $selectors ): array {

	return array_column( array_filter( $rules, static fn( array $rule ): bool => in_array( $rule[0], $selectors, true ) ), 1 );
}

// The roles a style needs that the standard did not have: section 1 sets each, as the value the standard has (the role that painted the part, or no filter), and the rules that paint the part read the role
$allRules = psRules( $rules );
$wanted = [ '--crm-card-line', '--crm-font-title', '--crm-head-size', '--crm-bar-filter', '--crm-menu-filter' ];
check( 'section 1 of the sheet of the portal sets the border of a card, the type of a title that is no heading, the size of the title of a page and the filters behind the bar and the bar of tabs', array_diff( $wanted, array_keys( $roles ) ) === [] );
check( 'the border of a card is the line of the rows, the type of a title that is no heading is the type of the surface and the size of the title of a page is a step of the type, and neither filter filters', ( $roles['--crm-card-line'] ?? '' ) !== '' && psRead( $roles['--crm-card-line'] ) === [ '--crm-line' ]
	&& psRead( $roles['--crm-font-title'] ?? '' ) === [ '--crm-font-text' ] && count( psRead( $roles['--crm-head-size'] ?? '' ) ) === 1 && str_starts_with( psRead( $roles['--crm-head-size'] ?? '' )[0] ?? '', '--crm-text-' ) === true && ( $roles['--crm-bar-filter'] ?? '' ) === 'none' && ( $roles['--crm-menu-filter'] ?? '' ) === 'none' );
$filtered = static function( string $selector, string $role ) use ( $allRules ): bool {

	$bodies = psBodies( $allRules, [ $selector ] );

	return array_filter( $bodies, static fn( string $body ): bool => psProp( $body, 'backdrop-filter' ) === "var($role)" && psProp( $body, '-webkit-backdrop-filter' ) === "var($role)" ) !== [];
};
check( 'the bar reads its filter and the bar of tabs reads its own, each as backdrop-filter and as its prefixed twin', $filtered( '.crm-bar', '--crm-bar-filter' ) && $filtered( '.crm-nav', '--crm-menu-filter' ) );
$sizeOf = psBodies( $allRules, [ '.crm-head__title', '.crm-overview__title' ] );
check( 'every rule that sizes the title of a page, of the portal or of a package, reads the size of the role, and both titles have one', count( $sizeOf ) >= 2 && array_filter( $sizeOf, static fn( string $body ): bool => psProp( $body, 'font-size' ) !== 'var(--crm-head-size)' ) === [] && array_filter( psBodies( $allRules, [ '.crm-overview__title' ] ), static fn( string $body ): bool => psProp( $body, 'font-size' ) === 'var(--crm-head-size)' ) !== [] );
$titles = [ '.crm-overview__title', '.crm-greeting__hello', '.crm-projects__title', '.crm-kpi__value', '.crm-home__title', '.crm-documents__title' ];
check( 'every title that is no heading reads the type of the role, the portal\'s and the package\'s',
	array_filter( $titles, static fn( string $selector ): bool => array_filter( psBodies( $allRules, [ $selector ] ), static fn( string $body ): bool => psProp( $body, 'font-family' ) === 'var(--crm-font-title)' ) === [] ) === [] );
$cardBorders = psBodies( $allRules, [ '.crm-card' ] );
check( 'the border of a card is drawn in the role of the card', $cardBorders !== [] && array_filter( $cardBorders, static fn( string $body ): bool => str_contains( (string) psProp( $body, 'border' ), 'var(--crm-card-line)' ) === false ) === [] );
$boxes = [];

foreach( (array) glob( $catalogue. '/Crm*/assets/*.css' ) as $file )
	if( realpath( (string) $file ) !== realpath( __DIR__. '/../assets/portal.css' ) )
		foreach( psRules( psCss( (string) $file ) ) as [ , $body ] )
			if( str_contains( (string) psProp( $body, 'border' ), 'var(--crm-line)' ) === true || str_contains( (string) psProp( $body, 'border-color' ), 'var(--crm-line)' ) === true )
				$boxes[] = $body;

check( 'a package draws no box in the line between rows: the frame of a card in a package reads the role of the card', $boxes === [] );

// The app style is one of the styles, with a sheet, and its bar of the browser is the ground of the page
$app = \Nino\Modules\CrmPortal\Chrome::STYLES['app'] ?? null;
check( 'the app style is in the list of styles, with a sheet and the ground of the page for the bar of the browser', is_array( $app ) && $app['sheet'] === true && $app['bar'] === 'page' && is_file( __DIR__. '/../assets/styles/app.css' ) );


echo "\n";
ninoDone( $a );

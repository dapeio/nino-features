<?php
declare(strict_types=1);

/**
 *	Nino features
 *	basis-smoke.php	Contract test for the feature Basis - the thirty-one components in thirteen groups, switched off, and the standard
 *									part of each group:
 *
 *										A. the folders: thirty-one schemas read and accepted, each as clean as validate() makes it, the places they
 *										   offer, the thirteen groups, the standard parts that keep the rule of mixing; the feature is listed,
 *										   off, with the scripts its manifest names, and nothing in the kernel names it
 *										B. what every component draws: the classes of every value of every attribute, computed from the schema;
 *										   the markup of each one, the pictures, the menus, the links that are none; the fall-back rules
 *										C. the contract of group, part and token: the seven things a group keeps, the tokens that Nino.css
 *										   sets and the parts read, the parts in the bundle and what the hook of the parts does to them
 *										D. both states: where basis is off text, button, image, spacer and html are names nobody registered, where it
 *										   is on the register draws them; [title] is such a name in both
 *										E. what must never be read: a text, a field, an alt text, a caption and the title of a menu that spell a call,
 *										   a fill, a quote, a null byte, a megabyte; an address that is none
 *										F. the fixture page - all the components but the table, its row and its cell, the list and the filter, cards, header and footer - drawn in both languages and compared
 *										   byte for byte with tests/fixtures/basis/page.<locale>.html, but for the words of the feature (wording.php)
 *										G. the words of the feature, the activation, the sizes, the cost of a page of seven sections
 *
 *									Runs against an isolated sandbox directory; the kernel is the checkout's own, and the feature is the folder features/Basis of the
 *									checkout. What the docs of the kernel said of Basis is the manual of its feature.php (see tests/manual-smoke.php).
 *
 *	Usage: php features/Basis/tests/basis-smoke.php
 *				 NINO_ROOT=../nino php features/Basis/tests/basis-smoke.php
 *				 php features/Basis/tests/basis-smoke.php --record=DIR	writes the drawn fixture pages into DIR
 */

require __DIR__. '/prepare.php';
$GLOBALS['basisSandboxes'] = [];
register_shutdown_function( static function(): void {

	foreach( $GLOBALS['basisSandboxes'] as $sandbox )
		if( is_dir( $sandbox ) === true )
			\Nino\Filesystem::removeDir( $sandbox );
} );

require $root. '/tests/harness.php';
require __DIR__. '/support.php';
require __DIR__. '/wording.php';

$notes			= [];
$basisDir = basisUnderTest();
$basisUri		= substr( $basisDir, strlen( $root ) );
$probe			= [];
$textRoot		= \Nino\Features::textRoot( $probe, 'basis' );
$fixtureDir	= __DIR__. '/fixtures/basis';
$record			= getopt( '', [ 'record:' ] )['record'] ?? null;

// What the feature is made of, by the order of the table in docs/features.md
const BASIS_COMPONENTS = [
	'header'	=> [ 'header-wrap', 'header-logo', 'header-nav', 'header-actions' ],
	'footer'	=> [ 'footer-wrap', 'footer-col', 'footer-logo', 'footer-nav', 'footer-legal' ],
	'locale'	=> [ 'locale-switch' ],
	'section'	=> [ 'section-wrap', 'section-row', 'section-col', 'section-title', 'section-subtitle' ],
	'button'	=> [ 'button', 'button-group' ],
	'image'		=> [ 'image' ],
	'text'		=> [ 'text', 'spacer', 'html' ],
	'accordion'	=> [ 'accordion', 'accordion-item' ],
	'icon'		=> [ 'icon' ],
	'quote'		=> [ 'quote' ],
	'loop'		=> [ 'collection' ],
	'collection'	=> [ 'collection-list', 'collection-filter' ],
	'table'		=> [ 'table', 'table-row', 'table-cell' ],
];

/**
 *	A project with basis switched on and a site to draw in: two languages, the menus main and footer, a few pages with a
 *	name in each language, a logo and a few pictures. As \Nino\init() registers it: the components are read from the folders
 *
 *	@param		string		$locale
 *	@param		bool			$on						Whether basis is in the list of the modules
 *
 *	@return 	array										$appData
 */
function basisSite( string $locale = 'de_DE', bool $on = true ): array {

	$appData = ninoSandbox( 'basis' );
	$GLOBALS['basisSandboxes'][] = ninoSandboxDir( $appData );
	$appData['./nino/locales/current'] = $locale;

	// The root of the site is the checkout: the standard parts are files below it (/features/Basis/...), which the hook of the parts is told to be there. Private and public stay in the sandbox
	$appData['./nino/filesystem/path'] = $GLOBALS['root'];
	$appData['/nino/modules'] = $on === true ? [ '\\Nino\\Modules\\Basis' ] : [];
	$appData['/nino/html/navs'] = [ 'main', 'footer', 'empty' ];

	// A page is a route with the menus it is in; its name is a text of each language
	$appData['/nino/http/routes'] = [
		'GET://'					=> [ 'uri' => '/home', 'navs' => [ 'main' => 1 ] ],
		'GET://contact'		=> [ 'uri' => '/contact', 'navs' => [ 'main' => 2, 'footer' => 1 ] ],
		'GET://about'			=> [ 'uri' => '/about', 'navs' => [ 'main' => 3, 'footer' => 2 ] ],
		'GET://imprint'		=> [ 'uri' => '/imprint', 'navs' => [ 'legal' => 1 ] ],
		'GET://privacy'		=> [ 'uri' => '/privacy', 'navs' => [ 'legal' => 2 ] ],
		'POST://send'			=> [ 'uri' => '/send', 'navs' => [ 'main' => 4 ] ],
	];

	// The pictures: the logo for a light and for a dark ground, and the places of the fixture page
	$slot = static fn( string $file, int $width, int $height, array $alt = [] ): array => [ 'label' => $file, 'width' => $width, 'height' => $height, 'filename' => $file, 'alt' => $alt ];
	$appData['/nino/html/images'] = [
		'/logo'												=> $slot( 'logo.png', 160, 48 ),
		'/logo/dark'									=> $slot( 'logo-dark.png', 160, 48 ),
		'/template/page-basis/hero/background'	=> $slot( 'hero.jpg', 1600, 900 ),
		'/template/page-basis/card-1/photo'		=> $slot( 'card.jpg', 800, 450, [ 'de_DE' => 'Ein Bild im Speicher', 'en_US' => 'A stored picture' ] ),
		'/template/page-basis/story/photo'		=> $slot( 'story.jpg', 800, 600 ),
		'/template/page-basis/words/portrait'	=> $slot( 'portrait.jpg', 400, 400 ),
		'/template/page-basis/picture/background'	=> $slot( 'picture.jpg', 1600, 900 ),
		'/nosize'											=> $slot( 'plain.png', 0, 0 ),
		'/odd'												=> $slot( 'a&b"c.png', 10, 10 ),
		'/empty'											=> [ 'label' => 'Empty', 'width' => 100, 'height' => 100, 'filename' => '', 'alt' => [] ],
	];

	// What the site says, in both languages: the words of the project, of the page and of the feature
	$words = include __DIR__. '/fixtures/basis/text.php';

	foreach( [ 'de_DE', 'en_US' ] as $language ) {

		$fills = $words[$language];

		foreach( (array) include $GLOBALS['basisDir']. '/install/text/'. $language. '.php' as $key => $text )
			$fills[trim( (string) $key, '[]' )] = $text;

		\Nino\Html::addFills( $appData, $fills, $language );
	}

	\Nino\Html::addFills( $appData, [ '/nino/date/year' => '2026' ], '*' );

	// As \Nino\init() does it: the register first, then the standard parts
	\Nino\Features::registerComponents( $appData );
	\Nino\Features::registerParts( $appData );

	return $appData;
}

/**
 *	A source drawn the way a page is, in the template page-basis
 *
 *	@param		array 		&$appData			(reference) A project of basisSite()
 *	@param		string		$source				html+
 *	@param		array			$context			More of the context the nodes are drawn in
 *
 *	@return 	string
 */
function basisDraw( array &$appData, string $source, array $context = [] ): string {

	$notes = [];

	return \Nino\Components::render( $appData, \Nino\Markup::parse( $source, \Nino\Components::containers( $appData ), $notes ), $context + [ 'template' => 'page-basis' ] );
}


/**
 *	One call of a component as the smallest thing that draws: a container with nothing in it, or a leaf with the word it reads
 *
 *	@param		string		$name
 *	@param		array			$schema				The clean schema
 *	@param		string		$attributes		What stands after the name, '' or ' size="m"'
 *
 *	@return 	string
 */
function basisCall( string $name, array $schema, string $attributes ): string {

	$source = $schema['source'] === 'image' ? ' /logo' : ( $schema['source'] === 'text' ? ' text="Hi"' : '' );

	return isset( $schema['offers'] ) === true ? '['. $name. $source. $attributes. ']'. ( $name === 'html' ? '<p>x</p>' : '' ). '[/'. $name. ']' : '['. $name. $source. $attributes. ' /]';
}

/**
 *	The classes a call writes, worked out of the schema: the name, then for each attribute that is a class a choice that is not
 *	its default (name--attribute-value), a bool that is on (name--attribute), and for a responsive choice the value for every
 *	width and each breakpoint that is named (name--m-attribute-value)
 *
 *	@param		string		$name
 *	@param		array			$schema
 *	@param		array			$given				attribute => the word written, for a bool true
 *
 *	@return 	string
 */
function basisClasses( string $name, array $schema, array $given ): string {

	$class = $name;

	foreach( $schema['attributes'] as $attribute => $declared ) {

		if( $declared['class'] !== true )
			continue;

		// A bool that is on by default writes its class, unless the call turns it off
		if( $declared['type'] === 'bool' && $declared['default'] === true && ( $given[$attribute] ?? true ) !== false )
			$class .= ' '. $name. '--'. $attribute;

		if( isset( $given[$attribute] ) === false )
			continue;

		if( $declared['type'] === 'bool' ) {

			if( $declared['default'] !== true )
				$class .= ' '. $name. '--'. $attribute;
		}
		else if( ( $declared['responsive'] ?? false ) === true ) {

			foreach( explode( ' ', (string) $given[$attribute] ) as $index => $part ) {

				[ $width, $value ] = str_contains( $part, ':' ) === true ? explode( ':', $part, 2 ) : [ '', $part ];

				if( $width === '' && $value !== $declared['default'] )
					$class .= ' '. $name. '--'. $attribute. '-'. $value;
				else if( $width !== '' )
					$class .= ' '. $name. '--'. $width. '-'. $attribute. '-'. $value;
			}
		}
		else if( $given[$attribute] !== $declared['default'] )
			$class .= ' '. $name. '--'. $attribute. '-'. $given[$attribute];
	}

	return $class;
}

/**	The classes of the first element a drawing writes	*/
function basisFirstClass( string $html ): string {
	return preg_match( '/class="([^"]*)"/', $html, $found ) === 1 ? $found[1] : '';
}

/**	The table of the components docs/features.md has, worked out of the registered schemas	*/
function basisTable( array $schemas ): string {

	$rows = "| Group | Component | In | Holds | Source | Renderer | Classes next to the name | Tokens of the template |\n|---|---|---|---|---|---|---|---|\n";
	$last = '';

	foreach( BASIS_COMPONENTS as $group => $names )
		foreach( $names as $name ) {

			$schema = $schemas[$name];
			$classes = [];
			$tokens = [];

			foreach( $schema['attributes'] as $attribute => $declared ) {

				if( $declared['class'] === true && $declared['type'] === 'choice' ) {

					$responsive = ( $declared['responsive'] ?? false ) === true;
					$values = $responsive === true ? $declared['options'] : array_values( array_diff( $declared['options'], [ $declared['default'] ] ) );
					$classes[] = '`--'. ( $responsive === true ? '[m-\|l-]' : '' ). $attribute. '-{'. implode( ',', $values ). '}`';
				}
				else if( $declared['class'] === true )
					$classes[] = '`--'. $attribute. '`';
				else
					$tokens[] = '`[['. ( $declared['type'] === 'id' ? 'id' : $attribute ). ']]`';
			}

			foreach( array_diff( $schema['looks'], [ 'regular' ] ) as $look )
				$classes[] = '`--look-'. $look. '`';

			$rows .= '| '. ( $group === $last ? '' : '**'. $group. '**' ). ' | `'. $name. '`'. ( $schema['once'] === true ? ' (once)' : '' ). ' | '. implode( ', ', $schema['in'] ). ' | '
				. ( isset( $schema['offers'] ) === true ? ( $schema['offers'] === [] ? 'itself' : 'itself, '. implode( ', ', $schema['offers'] ) ) : '- (a leaf)' ). ' | '
				. $schema['source']. ( isset( $schema['format'] ) === true ? '/'. $schema['format'] : '' ). ' | '. ( is_callable( [ '\\Nino\\Modules\\Basis', 'component'. str_replace( ' ', '', ucwords( str_replace( '-', ' ', $name ) ) ) ] ) === true ? 'yes' : '-' ). ' | '
				. ( implode( ' ', $classes ) ?: '-' ). ' | '. ( implode( ' ', $tokens ) ?: '-' ). " |\n";
			$last = $group;
		}

	return $rows;
}

/**
 *	The rules of a css text, the ones inside @media and @supports among them: [ 'at' => the prelude of the at-rule they stand in, '' for none,
 *	'selector' => as written with one space for each run of white space, 'body' => the declarations ]. Comments are left out
 *
 *	@param		string		$css
 *
 *	@return 	array
 */
function basisRules( string $css ): array {

	$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	$rules = [];
	$stack = [];
	$buffer = '';

	for( $at = 0, $length = strlen( $css ); $at < $length; $at++ ) {

		$char = $css[$at];

		if( $char === '{' ) {

			$prelude = trim( (string) preg_replace( '/\s+/', ' ', $buffer ) );
			$stack[] = [ $prelude, $at + 1 ];
			$buffer = '';
		}
		else if( $char === '}' ) {

			[ $prelude, $from ] = array_pop( $stack );
			$inner = substr( $css, $from, $at - $from );

			if( str_contains( $inner, '{' ) === false )
				$rules[] = [ 'at' => implode( ' ', array_column( $stack, 0 ) ), 'selector' => $prelude, 'body' => trim( (string) preg_replace( '/\s+/', ' ', $inner ) ) ];

			$buffer = '';
		}
		else
			$buffer .= $char;
	}

	return $rules;
}

/**	The rules of a text whose selector holds a word: the declarations of each, joined	*/
function basisBody( array $rules, string $word, string $at = '' ): string {

	$bodies = [];

	foreach( $rules as $rule )
		if( $rule['at'] === $at && str_contains( $rule['selector'], $word ) === true )
			$bodies[] = $rule['body'];

	return implode( ' ', $bodies );
}

/**
 *	What a css text says about one element, by the rules of the layer nino.reset alone: the declarations of every rule whose selector is a :where( ... ) list the element
 *	meets, the later rule over the earlier, as none of them has a specificity. An item of the list is made of tests on the class (the end of it, a part of it) and at most one
 *	:has( > [class$="..."] ) - the shape the contract of the grounds has - and nothing else: an item with a type, another pseudo-class or any other part is met by no element,
 *	so that a narrower selector shows as a rule that does not apply. A rule of another shape is left out
 *
 *	@param		array			$rules				As basisRules() answers
 *	@param		string		$class				The value of class of the element
 *	@param		string		$child				The value of class of a child of it, '' where it has none
 *	@param		string		$at						The at-rule the rules stand in
 *
 *	@return 	array											property => value, with no blank in either
 */
function basisResolve( array $rules, string $class, string $child = '', string $at = '@layer nino.reset' ): array {

	$flat = static fn( string $text ): string => (string) preg_replace( '/\s+/', '', $text );
	$tests = static function( string $item, string $text ): bool {

		preg_match_all( '/\[class(\$|\*)="([^"]*)"\]/', $item, $found, PREG_SET_ORDER );

		foreach( $found as [ , $how, $word ] )
			if( ( $how === '$' ? str_ends_with( $text, $word ) : str_contains( $text, $word ) ) === false )
				return false;

		return true;
	};
	$resolved = [];

	foreach( $rules as $rule ) {

		if( $rule['at'] !== $at || preg_match( '/^:where\( (.*) \)$/', $rule['selector'], $list ) !== 1 )
			continue;

		$meets = false;

		foreach( explode( ', ', $list[1] ) as $item )
			if( preg_match( '/^((?:\[class[$*]="[^"]*"\])*)(?::has\( > (\[class\$="[^"]*"\]) \))?$/', $item, $shape ) === 1 && $item !== '' && $tests( $shape[1], $class ) === true
				&& ( ( $shape[2] ?? '' ) === '' || ( $child !== '' && $tests( $shape[2], $child ) === true ) ) )
				$meets = true;

		if( $meets === true )
			foreach( explode( ';', $rule['body'] ) as $declaration )
				if( str_contains( $declaration, ':' ) === true ) {

					[ $property, $value ] = explode( ':', $declaration, 2 );
					$resolved[$flat( $property )] = $flat( $value );
				}
	}

	return $resolved;
}

/**
 *	The declarations of the rules whose selector is $selector, inside $at: property => value, with no blank in either and no regard to the blanks of $selector and $at
 *
 *	@param		array			$rules				As basisRules() answers
 *	@param		string		$selector
 *	@param		string		$at
 *
 *	@return 	array
 */
function basisDeclared( array $rules, string $selector, string $at = '' ): array {

	$flat = static fn( string $text ): string => (string) preg_replace( '/\s+/', '', $text );
	$found = [];

	foreach( $rules as $rule )
		if( $flat( $rule['at'] ) === $flat( $at ) && $flat( $rule['selector'] ) === $flat( $selector ) )
			foreach( explode( ';', $rule['body'] ) as $declaration )
				if( str_contains( $declaration, ':' ) === true ) {

					[ $property, $value ] = explode( ':', $declaration, 2 );
					$found[$flat( $property )] = $flat( $value );
				}

	return $found;
}

/**	The contrast of two colours given as [ r, g, b ], 1 to 21	*/
function basisContrast( array $one, array $two ): float {

	$light = static function( array $colour ): float {

		$channels = array_map( static function( float $value ): float {

			$value /= 255;

			return $value <= 0.03928 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
		}, $colour );

		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	};

	$a = $light( $one );
	$b = $light( $two );

	return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
}

/**	A colour written as #rgb or #rrggbb as [ r, g, b ]; null for anything else - a colour with an alpha, a name, a var()	*/
function basisHex( ?string $colour ): ?array {

	$colour = trim( (string) $colour );

	if( preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $colour, $found ) !== 1 )
		return null;

	$digits = strlen( $found[1] ) === 3 ? (string) preg_replace( '/(.)/', '$1$1', $found[1] ) : $found[1];

	return [ (int) hexdec( substr( $digits, 0, 2 ) ), (int) hexdec( substr( $digits, 2, 2 ) ), (int) hexdec( substr( $digits, 4, 2 ) ) ];
}

/**	A length of px or rem in px (the root size of the browser is 16px); -1 for anything else	*/
function basisPx( ?string $value ): float {

	return preg_match( '/^(\d*\.?\d+)(px|rem)$/', trim( (string) $value ), $found ) === 1 ? (float) $found[1] * ( $found[2] === 'rem' ? 16 : 1 ) : -1.0;
}

/**	Whether writing in one colour holds 4.5 : 1 on another (WCAG 2.2 SC 1.4.3), both written as #rgb or #rrggbb; false where either is no such colour	*/
function basisLegible( ?string $ink, ?string $ground ): bool {

	return basisHex( $ink ) !== null && basisHex( $ground ) !== null && basisContrast( basisHex( $ink ), basisHex( $ground ) ) >= 4.5;
}

if( in_array( '--table', $argv, true ) === true ) {

	$appData = basisSite();
	echo basisTable( \Nino\Components::components( $appData ) );
	exit( 0 );
}


// --- A. The folders -----------------------------------------------------------------------------------

echo "A. The folders of the feature: schemas, groups, parts\n";

$read = \Nino\Features::readComponents( $basisDir, 'basis' );
check( 'the folders are read and nothing is refused: no component, no group and no standard part', is_array( $read ) === true && $read['rejected'] === [] && count( $read['groups'] ) === 13
	&& array_column( $read['groups'], 'part' ) === [ true, true, true, true, true, true, true, true, true, true, true, true, true ] );

$names = array_merge( ...array_values( BASIS_COMPONENTS ) );
sort( $names );
$have = array_keys( $read['components'] );
sort( $have );
check( 'thirty-one components in thirteen groups: header, footer, section, button, image, text, accordion, icon, quote, loop, collection, table and locale', count( $have ) === 31 && $have === $names
	&& array_keys( $read['groups'] ) !== [] && count( $read['groups'] ) === 13 );

$members = [];
foreach( $read['components'] as $name => $clean )
	$members[$clean['group']][] = $name;
$byGroup = [];
foreach( BASIS_COMPONENTS as $group => $list ) {
	sort( $list );
	$byGroup[$group] = $list;
}
ksort( $byGroup );
ksort( $members );
foreach( $members as &$list )
	sort( $list );
unset( $list );
check( 'every component names its group, and the groups hold what the table says', $members === $byGroup );

$unstable = [];
foreach( $read['components'] as $name => $clean )
	if( \Nino\Components::validate( $name, $clean ) !== $clean )
		$unstable[] = $name;
check( 'validate() accepts every clean schema as it is, unchanged'. ( $unstable === [] ? '' : ' - '. implode( ', ', $unstable ) ), $unstable === [] );

$appData = basisSite();
$schemas = \Nino\Components::components( $appData );
check( 'switched on, the register holds the thirty-one and the thirteen groups', count( $schemas ) === 31 && count( \Nino\Components::groups( $appData ) ) === 13
	&& array_keys( array_diff_key( \Nino\Components::groups( $appData ), array_flip( [ 'accordion', 'button', 'footer', 'header', 'collection', 'icon', 'image', 'locale', 'loop', 'quote', 'section', 'table', 'text' ] ) ) ) === [] );

// every choice of the thirty-one whose options are a list names each option in both languages, and the schema says so by itself: nothing here lists a word (a list a method answers brings its own labels)
$unlabelled = [];

foreach( $schemas as $name => $schema )
	foreach( $schema['attributes'] as $attribute => $declared )
		if( $declared['type'] === 'choice' && is_array( $declared['options'] ) === true && isset( $declared['optionLabels'] ) === false )
			foreach( $declared['options'] as $option )
				foreach( [ 'de_DE', 'en_US' ] as $language )
					if( is_array( $declared['labels'][$option] ?? null ) === false || is_string( $declared['labels'][$option][$language] ?? null ) === false || $declared['labels'][$option][$language] === '' )
						$unlabelled[] = $name. '.'. $attribute. '='. $option. ' ('. $language. ')';

check( 'every option of every choice of basis has a label in de_DE and en_US'. ( $unlabelled === [] ? '' : ' - '. implode( ', ', array_slice( $unlabelled, 0, 5 ) ) ), $unlabelled === [] );

// ...and so does every look a component of basis has beside the regular one, as the register answers it
$unnamed = [];

foreach( array_keys( $schemas ) as $name )
	foreach( \Nino\Components::looks( $appData, $name )['looks'] as $look => $label )
		if( $look !== 'regular' )
			foreach( [ 'de_DE', 'en_US' ] as $language )
				if( is_array( $label ) === false || is_string( $label[$language] ?? null ) === false || $label[$language] === '' )
					$unnamed[] = $name. '.'. $look. ' ('. $language. ')';

check( 'every look of basis but the regular one has a label in de_DE and en_US'. ( $unnamed === [] ? '' : ' - '. implode( ', ', $unnamed ) ), $unnamed === [] && array_key_exists( 'card', \Nino\Components::looks( $appData, 'section-col' )['looks'] ) === true );

// every component of basis names an icon, and it is one the workbench draws: the table of icon() in the script is the table of the register, name for name
$unpictured = [];

foreach( $schemas as $name => $schema )
	if( is_string( $schema['icon'] ?? null ) === false || in_array( $schema['icon'], \Nino\Components::ICONS, true ) === false )
		$unpictured[] = $name;

check( 'every component of basis names an icon of the table'. ( $unpictured === [] ? '' : ' - '. implode( ', ', $unpictured ) ), $unpictured === [] );

preg_match( '/const ICONS = \{\n(.*?)\n\t\};/s', (string) file_get_contents( $root. '/_admin/assets/Nino.admin.js' ), $table );
$drawn = array_map( static fn( string $line ): string => trim( explode( ' :', trim( $line ), 2 )[0], "'" ), explode( "\n", $table[1] ?? '' ) );
sort( $drawn );
$named = \Nino\Components::ICONS;
sort( $named );

check( 'the icons the register accepts are the icons the script of the workbench draws, name for name', $drawn !== [ '' ] && $drawn === $named );

// what a tool offers where: the fourteen that hold something
$holds = [
	''							=> [ 'collection', 'collection-filter', 'footer-wrap', 'header-wrap', 'html', 'section-wrap' ],
	'accordion'			=> [ 'accordion-item', 'collection' ],
	'accordion-item'	=> [ 'accordion', 'button', 'button-group', 'collection', 'collection-filter', 'collection-list', 'html', 'icon', 'image', 'locale-switch', 'quote', 'spacer', 'table', 'text' ],
	'header-wrap'		=> [ 'header-actions', 'header-logo', 'header-nav', 'section-row' ],
	'section-wrap'	=> [ 'section-row' ],
	'section-row'		=> [ 'collection', 'collection-filter', 'section-col' ],
	'section-col'		=> [ 'accordion', 'button', 'button-group', 'collection', 'collection-filter', 'collection-list', 'html', 'icon', 'image', 'locale-switch', 'quote', 'section-subtitle', 'section-title', 'spacer', 'table', 'text' ],
	'footer-wrap'		=> [ 'footer-col', 'footer-legal', 'section-row' ],
	'footer-col'		=> [ 'accordion', 'button', 'button-group', 'collection', 'collection-filter', 'collection-list', 'footer-logo', 'footer-nav', 'html', 'icon', 'image', 'locale-switch', 'quote', 'spacer', 'table', 'text' ],
	'button-group'	=> [ 'button' ],
	'html'					=> [],
	'collection'		=> [ 'accordion', 'button', 'button-group', 'collection', 'collection-filter', 'collection-list', 'footer-wrap', 'header-wrap', 'html', 'icon', 'image', 'locale-switch', 'quote', 'section-col', 'section-wrap', 'spacer', 'table', 'text' ],
	'header-actions'	=> [ 'accordion', 'button', 'button-group', 'collection', 'collection-filter', 'collection-list', 'html', 'icon', 'image', 'locale-switch', 'quote', 'spacer', 'table', 'text' ],
	'collection-filter'	=> [ 'collection', 'collection-list', 'table' ],
	'collection-list'	=> [ 'accordion', 'button', 'button-group', 'collection', 'collection-filter', 'collection-list', 'html', 'icon', 'image', 'locale-switch', 'quote', 'spacer', 'table', 'text' ],
];
$wrong = [];
foreach( $holds as $parent => $expected ) {
	$allowed = \Nino\Components::allowed( $appData, $parent );
	sort( $allowed );
	if( $allowed !== $expected )
		$wrong[] = $parent;
}
// A name is a component or a shortcode and never both, where every module of the kernel is at work and basis is on: the register would draw the one and never ask the other
$both = basisSite( 'de_DE' );
ninoWarnings();
\Nino\Html::init( $both );

foreach( (array) glob( $root. '/_nino/Nino/Modules/*', GLOB_ONLYDIR ) as $moduleDir )
	if( method_exists( '\\Nino\\Modules\\'. basename( $moduleDir ), 'init' ) === true )
		( '\\Nino\\Modules\\'. basename( $moduleDir ) )::init( $both );

check( 'the modules of the kernel and the components of basis share no name: every shortcode is one the register does not draw, and the registrations are no warning',
	count( \Nino\Html::shortcodes( $both ) ) >= 13 && array_intersect( \Nino\Html::shortcodes( $both ), array_keys( \Nino\Components::components( $both ) ) ) === [] && ninoWarnings() === [] );

check( 'allowed() answers for the fourteen components that hold something, and for the page, what each may hold - no row in a column, no column in a column'. ( $wrong === [] ? '' : ' - '. implode( ', ', $wrong ) ), $wrong === [] );
$containers = array_keys( array_filter( \Nino\Components::containers( $appData ) ) );
sort( $containers );
check( 'the containers are the sixteen', $containers === [ 'accordion', 'accordion-item', 'button-group', 'collection', 'collection-filter', 'collection-list', 'footer-col', 'footer-wrap', 'header-actions', 'header-wrap', 'html', 'section-col', 'section-row', 'section-wrap', 'table', 'table-row' ] );
$once = array_keys( array_filter( array_map( static fn( array $schema ): bool => $schema['once'], $schemas ) ) );
sort( $once );
check( 'header-logo, header-nav and footer-legal are once, and the column has the look card', $once === [ 'footer-legal', 'header-logo', 'header-nav' ]
	&& $schemas['section-col']['looks'] === [ 'regular', 'card' ] );

$renderers = array_keys( (array) $appData[\Nino\Components::RENDERERS] );
sort( $renderers );
check( 'twenty-three of the thirty-one have a renderer, the ones that compute; the others are drawn from their template alone', $renderers === [ 'accordion', 'accordion-item', 'button', 'collection', 'collection-filter', 'collection-list', 'footer-legal', 'footer-logo', 'footer-nav', 'footer-wrap', 'header-logo', 'header-nav', 'header-wrap', 'html', 'icon', 'image', 'locale-switch', 'quote', 'section-title', 'section-wrap', 'table', 'table-cell', 'table-row' ] );

// the feature: listed, off, with its scripts, and nothing of the kernel names it
$manifestWarnings = ninoWarnings();
$all = \Nino\Features::all( $appData );
check( 'the feature is listed: off, its class the module of its directory, its manifest read with no warning', isset( $all['basis'] ) === true
	&& $all['basis']['module'] === '\\Nino\\Modules\\Basis' && $all['basis']['dir'] === $basisDir && $all['basis']['problems'] === [] && $manifestWarnings === [] );
$fresh = ninoSandbox( 'basis-fresh' );
check( 'it is off on a fresh project, and the wizard does not list it', in_array( '\\Nino\\Modules\\Basis', \Nino\AppData::DEFAULTS['/nino/modules'] ?? [], true ) === false
	&& \Nino\Features::get( $fresh, 'basis' )['active'] === false && is_file( $basisDir. '/install/manifest.php' ) === false );
\Nino\Filesystem::removeDir( ninoSandboxDir( $fresh ) );

$scripts = [];
$mentions = [];
foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $basisDir, \FilesystemIterator::SKIP_DOTS ) ) as $file )
	if( str_starts_with( $file->getPathname(), $basisDir. '/tests/' ) === false )
		$scripts[] = $file->getExtension() === 'js' ? substr( $file->getPathname(), strlen( $basisDir ) ) : null;
foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root. '/_nino', \FilesystemIterator::SKIP_DOTS ) ) as $file )
	if( str_starts_with( $file->getPathname(), $basisDir. '/' ) === false && $file->getExtension() === 'php' && preg_match( '/Modules\\\\+Basis\b/', (string) file_get_contents( $file->getPathname() ) ) === 1 )
		$mentions[] = $file->getPathname();
foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root. '/_admin', \FilesystemIterator::SKIP_DOTS ) ) as $file )
	if( $file->getExtension() === 'php' && preg_match( '/Modules\\\\+Basis\b/', (string) file_get_contents( $file->getPathname() ) ) === 1 )
		$mentions[] = $file->getPathname();
$named = array_map( static fn( string $asset ): string => substr( $asset, strlen( '/features/Basis' ) ), (array) ( include $basisDir. '/feature.php' )['assets'] );
$scripts = array_values( array_filter( $scripts ) );
sort( $named );
sort( $scripts );
check( 'the scripts of the feature are the ones its manifest names, and no file of the kernel or of the workbench names the class: nothing uses it'. ( $mentions === [] ? '' : ' - '. implode( ', ', $mentions ) ), $scripts !== [] && $scripts === $named && $mentions === [] );

// the cache of the register: a request that finds it as it was includes no component.php and no group.php - a process of its own says what it included
$warm = ninoSandbox( 'basis-warm' );
$warmDir = ninoSandboxDir( $warm );
$request = static function() use ( $warmDir ): array {

	$script = sys_get_temp_dir(). '/nino-basis-warm-'. getmypid(). '.php';
	file_put_contents( $script, '<?php define( "NINO_FEATURES_DIR", '. var_export( NINO_FEATURES_DIR, true ). ' ); require '. var_export( $GLOBALS['root']. '/tests/harness.php', true ). ';
		$a = [ "./nino/uid" => '. var_export( $warmDir, true ). ' ]; \\Nino\\AppData::prepare( $a );
		$a["./nino/filesystem/path"] = '. var_export( $GLOBALS['root'], true ). '; $a["./nino/filesystem/configpath"] = $a["./nino/filesystem/contentpath"] = '. var_export( $warmDir. '/private', true ). '; $a["./nino/filesystem/publicpath"] = '. var_export( $warmDir. '/public', true ). ';
		$a["/nino/modules"] = [ "\\\\Nino\\\\Modules\\\\Basis" ]; $a["/nino/dir"] = ""; $a["./nino/locales/current"] = "de_DE"; $a["/nino/locales/native"] = "de_DE"; $a["/nino/locales/available"] = [ "de_DE", "en_US" ];
		\\Nino\\Features::registerComponents( $a );
		echo json_encode( [ count( \\Nino\\Components::components( $a ) ), count( \\Nino\\Components::groups( $a ) ), array_values( array_filter( get_included_files(), static fn( string $file ): bool => preg_match( "#/Basis/(components/[^/]+/component|groups/[^/]+/group)\\.php$#", $file ) === 1 ) ) ] );' );
	$out = (string) shell_exec( escapeshellarg( PHP_BINARY ). ' '. escapeshellarg( $script ). ' 2>&1' );
	unlink( $script );

	return (array) json_decode( $out, true );
};
$first = $request();
$second = $request();
check( 'the first request reads the thirty-one component.php and the thirteen group.php and writes the cache of the register; the second registers the same from it and includes none of them', ( $first[0] ?? 0 ) === 31 && ( $first[1] ?? 0 ) === 13 && count( $first[2] ?? [] ) === 44
	&& is_file( $warmDir. '/private/data/cache/register/basis.php' ) === true && ( $second[0] ?? 0 ) === 31 && ( $second[1] ?? 0 ) === 13 && ( $second[2] ?? [ 'x' ] ) === [] );
\Nino\Filesystem::removeDir( $warmDir );

// --- B. What every component draws ----------------------------------------------------------------

echo "\nB. What every component draws\n";

$classProblems = [];
$cases = 0;

foreach( $schemas as $name => $schema ) {

	// A list and a filter draw nothing but the rounds of what they hold, over the elements of a type: basis-collections-smoke holds their classes, with elements to draw
	if( in_array( $name, [ 'collection-list', 'collection-filter' ], true ) === true )
		continue;

	foreach( $schema['attributes'] as $attribute => $declared ) {

		if( $declared['class'] !== true )
			continue;

		$tries = [];

		if( $declared['type'] === 'bool' )
			$tries[] = [ ' '. $attribute, true ];
		else if( ( $declared['responsive'] ?? false ) === true ) {

			foreach( $declared['options'] as $value )
				$tries[] = [ ' '. $attribute. '="'. $value. '"', $value ];

			$tries[] = [ ' '. $attribute. '="'. $declared['options'][0]. ' m:'. end( $declared['options'] ). ' l:'. $declared['options'][1]. '"', $declared['options'][0]. ' m:'. end( $declared['options'] ). ' l:'. $declared['options'][1] ];
		}
		else
			foreach( $declared['options'] as $value )
				$tries[] = [ ' '. $attribute. '="'. $value. '"', $value ];

		foreach( $tries as [ $written, $value ] ) {

			$cases++;
			$html = basisDraw( $appData, basisCall( $name, $schema, $written ) );
			$expected = basisClasses( $name, $schema, [ $attribute => $value ] );

			if( basisFirstClass( $html ) !== $expected )
				$classProblems[] = $name. $written. ' is '. basisFirstClass( $html ). ', not '. $expected;
		}
	}

	foreach( array_diff( $schema['looks'], [ 'regular' ] ) as $look ) {

		$cases++;
		$html = basisDraw( $appData, basisCall( $name, $schema, ' look="'. $look. '"' ) );

		if( basisFirstClass( $html ) !== $name. ' '. $name. '--look-'. $look )
			$classProblems[] = $name. ' look '. $look;
	}

	// nothing written: the name, and the class of each bool that is on by default - except a loop, which draws the rounds of its children and no element of its own (its classes are the ones of what it holds)
	// A table is drawn in a box of its own (table-wrap): its classes are the ones of the <table> in it. A row and a cell are nothing outside of a table, so each is drawn in the smallest table
	// and its classes are the ones of its tr and td
	$call = basisCall( $name, $schema, '' );
	$call = $name === 'table-row' ? '[table-row][table-cell text="Hi"][/table-row]' : $call;
	$written = basisDraw( $appData, in_array( $name, [ 'table-row', 'table-cell' ], true ) === true ? '[table head="off"]'. ( $name === 'table-cell' ? '[table-row]'. $call. '[/table-row]' : $call ). '[/table]' : $call );
	$tag = [ 'table' => 'table', 'table-row' => 'tr', 'table-cell' => 'td' ][$name] ?? '';
	$first = $tag !== '' ? ( preg_match( '/<'. $tag. ' class="([^"]*)"/', $written, $found ) === 1 ? $found[1] : '' ) : basisFirstClass( $written );

	if( $name !== 'collection' && $first !== basisClasses( $name, $schema, [] ) )
		$classProblems[] = $name. ' with nothing written';
}
check( 'every component with every value of every attribute that is a class, and every look, writes the classes the schema says ('. $cases. ' calls)'. ( $classProblems === [] ? '' : ' - '. implode( '; ', array_slice( $classProblems, 0, 5 ) ) ), $classProblems === [] && $cases > 100 );
ninoWarnings();

// the markup each one writes, by what it is for
$draw = static fn( string $source ): string => basisDraw( $appData, $source );

check( 'a section is a section with an id, a row a div, a column a div that may hold a card', $draw( '[section-wrap id="a" ground="alt"][section-row][section-col look="card"]x[/section-col][/section-row][/section-wrap]' )
	=== '<section id="a" class="section-wrap section-wrap--ground-alt"><div class="section-row"><div class="section-col section-col--look-card">x</div></div></section>' );
check( 'a title is the element its tag says, in a link where it has an address that is one; the subtitle is a paragraph', $draw( '[section-title text="T" tag="h3" size="s" href="page:/contact"]' ) === '<h3 class="section-title section-title--size-s"><a href="/contact">T</a></h3>'
	&& $draw( '[section-title text="T" tag="h4"]' ) === '<h4 class="section-title">T</h4>' && $draw( '[section-subtitle text="S"]' ) === '<p class="section-subtitle">S</p>' );
check( 'a title with a tag that is none of the list is the default', $draw( '[section-title text="T" tag="script"]' ) === '<h2 class="section-title">T</h2>' );
check( 'a button is a link, opens in a new window with rel where it says so, and is a span of the same classes without an address', $draw( '[button text="Go" href="/x" size="l" tone="quiet" wide]' ) === '<a class="button button--tone-quiet button--size-l button--wide" href="/x">Go</a>'
	&& $draw( '[button text="Go" href="https://example.test/" target="blank"]' ) === '<a class="button" href="https://example.test/" target="_blank" rel="noopener">Go</a>' && $draw( '[button text="Go"]' ) === '<span class="button">Go</span>' );
$btnIcon = '<span class="button-icon" aria-hidden="true">'. trim( (string) file_get_contents( $basisDir. '/icons/download.svg' ) ). '</span>';
check( 'a button shows a symbol before its word or after it, in a box that is no label; no name of the list, no word or an empty call shows none', $draw( '[button text="Go" icon="download"]' ) === '<span class="button">'. $btnIcon. 'Go</span>'
	&& $draw( '[button text="Go" icon="download" iconPlace="end" href="/x"]' ) === '<a class="button" href="/x">Go'. $btnIcon. '</a>' && $draw( '[button text="Go" icon="download" iconPlace="start"]' ) === '<span class="button">'. $btnIcon. 'Go</span>'
	&& $draw( '[button text="Go" icon="nope"]' ) === '<span class="button">Go</span>' && $draw( '[button text="Go" icon="../icons/download"]' ) === '<span class="button">Go</span>' && $draw( '[button text="Go" icon="Download"]' ) === '<span class="button">Go</span>'
	&& $draw( '[button icon="download"]' ) === '' && $draw( '[button text=" " icon="download"]' ) === '<span class="button"> </span>' && $draw( '[button text="Go" iconPlace="end"]' ) === '<span class="button">Go</span>' );
check( 'the schema of the button offers the empty choice first for its symbol', array_key_first( $schemas['button']['attributes']['icon']['optionLabels'] ) === '' && ( $schemas['button']['attributes']['icon']['options'][0] ?? null ) === '' );
$noneOr = \Nino\Modules\Basis::iconsOrNone( $appData, 'icon' );
check( 'the list of a button symbol starts with the empty choice and goes on with the list of the icon component', array_key_first( $noneOr ) === '' && array_slice( $noneOr, 1 ) === \Nino\Modules\Basis::icons( $appData, 'name' ) && array_keys( $noneOr ) !== array_keys( \Nino\Modules\Basis::icons( $appData, 'name' ) ) );
check( 'a text keeps its paragraphs and lists, its format is the one the call says', $draw( '[text text="<p>a</p><ul><li>b</li></ul><script>x()</script>"]' ) === '<div class="text"><p>a</p><ul><li>b</li></ul></div>'
	&& $draw( '[text text="a b" format="inline" size="l"]' ) === '<div class="text text--size-l">a b</div>' );
check( 'a spacer is empty and hidden from a screen reader; a group of buttons is a div', $draw( '[spacer size="4"]' ) === '<div class="spacer spacer--size-4" aria-hidden="true"></div>'
	&& $draw( '[button-group align="end"][button text="A" href="/a"][/button-group]' ) === '<div class="button-group button-group--align-end"><a class="button" href="/a">A</a></div>' );
check( 'html is what is left of its markup after it is cleaned: paragraphs, lists and the inline tags; nothing, where nothing is left', $draw( '[html]<p>Hi <b>x</b></p><script>alert(1)</script><iframe src="x"></iframe><ul><li onclick="x()">a</li></ul>[/html]' ) === '<div class="html"><p>Hi x</p><ul><li>a</li></ul></div>'
	&& $draw( '[html]<script>alert(1)</script>[/html]' ) === '' && $draw( '[html]<p>a \[b] and \[c]</p>[/html]' ) === '<div class="html"><p>a [b] and [c]</p></div>' );
$brackets = basisSite();
\Nino\Html::addFills( $brackets, [ '/template/page-basis/ev/br' => 'a &#91;x&#93; &#91;&#91;y&#93;&#93;' ], '*' );
check( 'the brackets of the markup stay what they were written as, and a bracket that a fill spells as an entity stays an entity: it is text and is read by nobody', basisDraw( $brackets, '[html]<p>[[/template/page-basis/ev/br]] \[z]</p>[/html]' ) === '<div class="html"><p>a &#91;x&#93; &#91;&#91;y&#93;&#93; [z]</p></div>' );

// the accordion: details with a summary, the name the entries of one accordion share, and the count that makes it
$faq = '[accordion][accordion-item title="A?"]a[/accordion-item][accordion-item title="B?" tag="h4"]b[/accordion-item][/accordion]';
$entry = static fn( string $name, string $open, string $tag, string $title, string $body ): string => '<details class="accordion-item"'. $name. $open. '><summary class="accordion-item-head"><'. $tag. ' class="accordion-item-title">'. $title. '</'. $tag. '></summary><div class="accordion-item-body">'. $body. '</div></details>';
$request = basisSite();
check( 'an accordion is a div of details: each entry has the name its accordion shares, a summary with its title in a heading - h3 where the call says no tag, the tag where it says one - and the body',
	basisDraw( $request, $faq ) === '<div class="accordion accordion--single">'. $entry( ' name="accordion-1"', '', 'h3', 'A?', 'a' ). $entry( ' name="accordion-1"', '', 'h4', 'B?', 'b' ). '</div>' );

$request = basisSite();
$names = [];
preg_match_all( '/ name="([^"]*)"/', basisDraw( $request, $faq. $faq ), $names );
check( 'the entries of one accordion share a name and two accordions of a page have two: the count of the request, one for each accordion', $names[1] === [ 'accordion-1', 'accordion-1', 'accordion-2', 'accordion-2' ] );

$requests = [];
foreach( [ 1, 2 ] as $round ) {

	$request = basisSite();
	$requests[$round] = basisDraw( $request, $faq. $faq );
}
check( 'the names are the same on every request, so that a page that is kept is the page that a later request draws: the count starts at one with each request', $requests[1] === $requests[2] && str_contains( $requests[2], 'name="accordion-1"' ) === true );

$request = basisSite();
check( 'single off writes no name and no class: the entries are details of their own', basisDraw( $request, '[accordion single="0"][accordion-item title="A?"]a[/accordion-item][/accordion]' ) === '<div class="accordion">'. $entry( '', '', 'h3', 'A?', 'a' ). '</div>' );

$request = basisSite();
$first = basisDraw( $request, '[accordion open="first"][accordion-item title="A?"]a[/accordion-item][accordion-item title="B?"]b[/accordion-item][/accordion]' );
$none = basisDraw( $request, '[accordion open="none"][accordion-item title="A?"]a[/accordion-item][/accordion]' );
check( 'open first opens the first entry and no other; open none opens none', substr_count( $first, ' open>' ) === 1 && str_contains( $first, $entry( ' name="accordion-1"', ' open', 'h3', 'A?', 'a' ) ) === true
	&& str_contains( $first, $entry( ' name="accordion-1"', '', 'h3', 'B?', 'b' ) ) === true && str_contains( $none, ' open' ) === false );

$request = basisSite();
$text = basisDraw( $request, '[accordion open="first"]
	[accordion-item title="A?"]a[/accordion-item]
	[accordion-item title="B?"]b[/accordion-item]
[/accordion]' );
check( 'the entries are told apart from the text between them: the first entry is the one that opens, whatever stands before it', substr_count( $text, ' open>' ) === 1 && strpos( $text, ' open>' ) < strpos( $text, 'B?' ) );

$request = basisSite();
\Nino\Html::addFills( $request, [ '/template/page-basis/ev/q' => '<b>A</b> & "q" [x]' ], '*' );
check( 'a tag that is none of div, h2, h3 and h4 is h3, and a title with markup in it is text: escaped, its bracket left as it is, since nothing reads it a second time',
	basisDraw( $request, '[accordion-item title="A?" tag="script"]a[/accordion-item]' ) === $entry( '', '', 'h3', 'A?', 'a' ) && basisDraw( $request, '[accordion-item title="A?" tag="div"]a[/accordion-item]' ) === $entry( '', '', 'div', 'A?', 'a' )
	&& basisDraw( $request, '[accordion-item title="/template/page-basis/ev/q"]a[/accordion-item]' ) === $entry( '', '', 'h3', '&lt;b&gt;A&lt;/b&gt; &amp; &quot;q&quot; [x]', 'a' ) );

// ...and a preview follows each entry by its place in the tree, text between the entries counted, as it follows any call
$request = basisSite();
$request['./nino/preview/held'] = [];
$request['./nino/preview/trace'] = true;
$tree = \Nino\Markup::parse( "[accordion]\n\t[accordion-item title=\"A?\"]a[/accordion-item]\n\t[accordion-item title=\"B?\"]b[/accordion-item]\n[/accordion]", \Nino\Components::containers( $request ) );
$places = array_keys( array_filter( $tree[0]['c'], static fn( array $node ): bool => ( $node['n'] ?? '' ) === 'accordion-item' ) );
$traced = \Nino\Components::render( $request, $tree, [ 'template' => 'page-x' ] );
check( 'the entries of an accordion carry the place they have among the nodes of it for a preview, one comment for each entry: 0.1 and 0.3 where a line stands between them',
	$places === [ 1, 3 ] && str_contains( $traced, '<!--nino:n page-x:0.1--><details' ) === true && str_contains( $traced, '<!--nino:n page-x:0.3--><details' ) === true && substr_count( $traced, '<!--nino:n page-x:0.' ) === 2 && str_contains( $traced, '<!--nino:n page-x:0--><div class="accordion' ) === true );

// an accordion in an entry of another one: its entries have its name, and the entries of the outer one still have theirs when it is drawn
$nested = basisDraw( $request, '[accordion open="first"][accordion-item title="A?"][accordion open="first"][accordion-item title="B?"]b[/accordion-item][/accordion][/accordion-item][accordion-item title="C?"]c[/accordion-item][/accordion]' );
preg_match_all( '/<details class="accordion-item"( name="[^"]*")?( open)?>/', $nested, $nestedEntries, PREG_SET_ORDER );
$nestedMarks = array_map( static fn( array $found ): array => [ $found[1] ?? '', ( $found[2] ?? '' ) === ' open' ], $nestedEntries );
check( 'an accordion in an entry gives its own entries its own name and gives the state back: the entry of the outer one drawn after it has the name of the outer one and is not open, the first is open',
	count( $nestedMarks ) === 3 && $nestedMarks[0][0] !== '' && $nestedMarks[1][0] !== '' && $nestedMarks[0][0] !== $nestedMarks[1][0] && $nestedMarks[2][0] === $nestedMarks[0][0] && array_column( $nestedMarks, 1 ) === [ true, true, false ] );

// the entries of an accordion may come from a loop: the entry takes its number from the state its accordion holds, so the round of a loop counts like an entry that is written
$loopSite = static function(): array {

	$request = basisSite();
	$request['/nino/modules'] = [ '\\Nino\\Modules\\Basis' ];
	\Nino\Features::registerComponents( $request );

	foreach( [ 'de_DE', 'en_US' ] as $language ) {

		$fills = [];

		foreach( (array) include basisUnderTest(). '/install/text/'. $language. '.php' as $key => $text )
			$fills[trim( (string) $key, '[]' )] = $text;

		\Nino\Html::addFills( $request, $fills, $language );
	}

	\Nino\Modules\Elements::init( $request );

	return $request;
};
$round = '[accordion-item title=".title"][text .text /][/accordion-item]';

$request = $loopSite();
$looped = basisDraw( $request, '[accordion open="first"][collection /_placeholder limit="6"]'. $round. '[/collection][/accordion]' );
preg_match_all( '/<details class="accordion-item"( name="[^"]*")?( open)?>/', $looped, $loopedEntries, PREG_SET_ORDER );
check( 'a loop of six in an accordion that opens the first entry draws six entries that share one name, and the first of them is the one that is open',
	count( $loopedEntries ) === 6 && count( array_unique( array_column( $loopedEntries, 1 ) ) ) === 1 && $loopedEntries[0][1] === ' name="accordion-1"'
	&& array_map( static fn( array $found ): bool => ( $found[2] ?? '' ) === ' open', $loopedEntries ) === [ true, false, false, false, false, false ] );

$request = $loopSite();
$plain = basisDraw( $request, '[collection-filter by=".title"][collection /_placeholder limit="6"][text .title /][/collection][/collection-filter]' );
$request = $loopSite();
$filtered = basisDraw( $request, '[collection-filter by=".title"][accordion open="first"][collection /_placeholder limit="6"]'. $round. '[/collection][/accordion][/collection-filter]' );
preg_match( '/ data-order="([^"]*)"/', $plain, $plainOrder );
preg_match( '/ data-order="([^"]*)"/', $filtered, $filteredOrder );
check( 'a filter over an accordion of a loop is a filter still: the box of the filter and the order of its buttons are those over a plain list, and each round is in the box that the filter finds it by',
	str_starts_with( $filtered, '<div class="collection-filter" data-collection-filter ' ) === true && isset( $plainOrder[1] ) === true && ( $filteredOrder[1] ?? '' ) === $plainOrder[1] && substr_count( $plainOrder[1], '&quot;' ) === 12
	&& substr_count( $filtered, '<div class="collection-item" data-collection-value="' ) === 6 && substr_count( $plain, '<div class="collection-item" data-collection-value="' ) === 6
	&& substr_count( $filtered, '<details class="accordion-item" name="accordion-1"' ) === 6 && substr_count( $filtered, ' open>' ) === 1 );

// the entries that are written keep the bytes they had: the hash of what each source draws (loose text between them, an accordion in an entry, text before the first entry, six, none)
$written = [
	'loose'		=> [ "[accordion open=\"first\"]\n\t[accordion-item title=\"A?\"]a[/accordion-item]\n\tloose\n\t[accordion-item title=\"B?\"]b[/accordion-item]\n[/accordion]", 'c9e02094721034f3' ],
	'nested'	=> [ '[accordion open="first"][accordion-item title="A?"][accordion open="first"][accordion-item title="B?"]b[/accordion-item][/accordion][/accordion-item][accordion-item title="C?"]c[/accordion-item][/accordion]', '8e8a924f41b25340' ],
	'before'	=> [ '[accordion open="first"][text text="t" /][accordion-item title="A?"]a[/accordion-item][accordion-item title="B?"]b[/accordion-item][/accordion]', 'd07719cd8be401dc' ],
	'six'			=> [ '[accordion open="first"]'. implode( '', array_map( static fn( string $letter ): string => '[accordion-item title="'. $letter. '?"]'. $letter. '[/accordion-item]', [ 'a', 'b', 'c', 'd', 'e', 'f' ] ) ). '[/accordion]', 'a477d7e6155b58f9' ],
	'empty'		=> [ '[accordion][/accordion]', '07f6229a38169e47' ],
];
$moved = [];

foreach( $written as $label => [ $source, $hash ] ) {

	$request = basisSite();
	$drawn = substr( hash( 'sha256', basisDraw( $request, $source ) ), 0, 16 );

	if( $drawn !== $hash )
		$moved[] = $label. ' '. $drawn;
}

check( 'the entries that are written draw the bytes they drew before the entries could come from a loop: five sources, five hashes'. ( $moved === [] ? '' : ' - '. implode( ', ', $moved ) ), $moved === [] );

// pictures
check( 'an image is the figure of the picture of a slot: its size, lazy, the alt text of the call before the one stored for the language - and none where the call says decorative - a caption, a link', $draw( '[image /template/page-basis/card-1/photo alt="Call" caption="Cap" ratio="4-3" href="/x"]' )
	=== '<figure class="image image--ratio-4-3"><a href="/x"><img src="/public/images/card.jpg" width="800" height="450" alt="Call" loading="lazy" decoding="async"></a><figcaption class="image-caption">Cap</figcaption></figure>'
	&& str_contains( $draw( '[image /template/page-basis/card-1/photo]' ), ' alt="Ein Bild im Speicher" ' ) && str_contains( $draw( '[image /template/page-basis/card-1/photo decorative]' ), ' alt="" ' ) && str_contains( $draw( '[image /template/page-basis/card-1/photo decorative alt="Call"]' ), ' alt="Call" ' )
	&& $draw( '[image /logo alt="Call"]' ) === '<figure class="image"><img src="/public/images/logo.png" width="160" height="48" alt="Call" loading="lazy" decoding="async"></figure>' );
check( 'the caption of an image carries the class image-caption, and an image with no caption draws no caption', str_contains( $draw( '[image /logo alt="Call" caption="Cap"]' ), '<figcaption class="image-caption">Cap</figcaption></figure>' ) === true && str_contains( $draw( '[image /logo alt="Call"]' ), 'figcaption' ) === false );
check( 'the list of a footer menu carries the class footer-nav-list', str_contains( $draw( '[footer-nav menu="footer"]' ), '<ul class="footer-nav-list"><li>' ) === true );
// a picture fitted or of a fixed height, a row that stands in the middle, columns of a fifth and a sixth: each is a class of its own, and a value the schema does not list is no class
check( 'an image takes fit (a bool) and a fixed height (a choice of four steps): each is a class of the figure and nothing else of the markup, and a height outside the steps is none',
	$schemas['image']['attributes']['fit']['type'] === 'bool' && $schemas['image']['attributes']['fit']['default'] === false
	&& $schemas['image']['attributes']['height']['options'] === [ 'auto', '1', '2', '3', '4' ] && $schemas['image']['attributes']['height']['default'] === 'auto'
	&& $draw( '[image /logo decorative fit height="3" ratio="16-9"]' ) === '<figure class="image image--ratio-16-9 image--fit image--height-3"><img src="/public/images/logo.png" width="160" height="48" alt="" loading="lazy" decoding="async"></figure>'
	&& $draw( '[image /logo decorative height="9" fit="no"]' ) === $draw( '[image /logo decorative]' ) && $draw( '[image /logo decorative height="auto"]' ) === '<figure class="image"><img src="/public/images/logo.png" width="160" height="48" alt="" loading="lazy" decoding="async"></figure>' );
check( 'a row takes where its columns stand when they do not fill it, and a column takes a fifth and a sixth of the row at every width; the default of each is the markup of a row and a column that say nothing',
	$schemas['section-row']['attributes']['halign']['options'] === [ 'start', 'center', 'end', 'between' ] && $schemas['section-row']['attributes']['halign']['default'] === 'start'
	&& $draw( '[section-row halign="between"][section-col size="16 m:20 l:25"][/section-col][/section-row]' ) === '<div class="section-row section-row--halign-between"><div class="section-col section-col--size-16 section-col--m-size-20 section-col--l-size-25"></div></div>'
	&& $draw( '[section-row halign="start"][section-col size="17"][/section-col][/section-row]' ) === '<div class="section-row"><div class="section-col"></div></div>' );
$noticed = ninoWarnings();
$anchored = $draw( '[image /template/page-basis/story/photo href="/x"][image /template/page-basis/story/photo href="/y" decorative][image /template/page-basis/story/photo alt="Named" href="/z"]' );
$said = ninoWarnings();
check( 'a picture with no alt text is no link: without a name the anchor would be one nobody can use, so it is left out, and the log says it once for the picture', substr_count( $anchored, '<a ' ) === 1 && str_contains( $anchored, '<a href="/z">' ) && count( $said ) === 1 && str_contains( $said[0], 'no alt text' ) && str_contains( $said[0], 'story/photo' ) );
check( 'a picture whose size is not known has no width and no height: a box of nothing is no size', $draw( '[image /nosize]' ) === '<figure class="image"><img src="/public/images/plain.png" alt="" loading="lazy" decoding="async"></figure>' );
// In a loop the fields of the round are in the words of a call: a button, an image, a title, a text and the name of a menu
$loopContext = [ 'fills' => [ '[[title]]' => 'Ärzte &amp; &quot;Co&quot; &#91;x]', '[[.slug]]' => 'aerzte', '[[.id]]' => '2' ], 'element' => [ 'uri' => '/x', 'id' => 2, 'element' => [ '.uri' => '/x/aerzte' ], 'model' => [] ] ];
check( 'in a loop the fields of the round are put into the text of a button, its link, the alt text and the caption of an image, a title, a text and the name of a menu - escaped as the text they are',
	basisDraw( $appData, '[button text="Mehr zu [[title]]" href="/leistungen/[[.slug]]"]', $loopContext ) === '<a class="button" href="/leistungen/aerzte">Mehr zu Ärzte &amp; &quot;Co&quot; [x]</a>'
	&& basisDraw( $appData, '[image /logo alt="[[title]]" caption="Nr. [[.id]]: [[title]]" href="/p/[[.slug]]"]', $loopContext ) === '<figure class="image"><a href="/p/aerzte"><img src="/public/images/logo.png" width="160" height="48" alt="Ärzte &amp; &quot;Co&quot; [x]" loading="lazy" decoding="async"></a><figcaption class="image-caption">Nr. 2: Ärzte &amp; &quot;Co&quot; [x]</figcaption></figure>'
	&& basisDraw( $appData, '[section-title text="[[title]]"][text text="[[title]] [[.slug]]"]', $loopContext ) === '<h2 class="section-title">Ärzte &amp; "Co" [x]</h2><div class="text"><p>Ärzte &amp; "Co" [x] aerzte</p></div>'
	&& str_contains( basisDraw( $appData, '[footer-nav label="[[title]]"]', $loopContext ), '<nav class="footer-nav" aria-label="Ärzte &amp; &quot;Co&quot; [x]">' ) === true );
$pageRound = static fn( string $v ): array => [ 'fills' => [ '[[v]]' => $v, '[[.slug]]' => 'holz' ], 'element' => [ 'uri' => '/x', 'id' => 0, 'element' => [ '.uri' => '/x/holz' ], 'model' => [] ] ];
$pageSite = $appData;
$pageSite['/nino/http/routes']['GET://leistungen/holz'] = [ 'uri' => '/leistungen/holz' ];
check( 'a field after page: is the path of a page of the site, checked as one: a routed page is the link, a page nobody routes and a way out of the site are none',
	basisDraw( $pageSite, '[button text="Holz" href="page:[[v]]"]', $pageRound( '/leistungen/holz' ) ) === '<a class="button" href="/leistungen/holz">Holz</a>'
	&& basisDraw( $pageSite, '[button text="Holz" href="page:/leistungen/[[.slug]]#top"]', $pageRound( '/' ) ) === '<a class="button" href="/leistungen/holz#top">Holz</a>'
	&& basisDraw( $pageSite, '[button text="Holz" href="page:[[v]]"]', $pageRound( '/nowhere' ) ) === '<span class="button">Holz</span>'
	&& basisDraw( $pageSite, '[button text="Holz" href="page:[[v]]"]', $pageRound( '/leistungen/../contact' ) ) === '<span class="button">Holz</span>' );
// The picture of an image field of the element of a loop: the call names the field, the model of the field names the field that holds its alt text
$photoModel = [ 'title' => [ 'type' => 'string' ], 'photo' => [ 'type' => 'image', 'alt' => 'photoAlt' ], 'photoAlt' => [ 'type' => 'string' ], 'empty' => [ 'type' => 'image' ] ];
$photoRound = static fn( string $file, string $alt = 'Holz & "Stein"' ): array => [ 'fills' => [ '[[title]]' => 'Holz' ], 'element' => [ 'uri' => '/x', 'id' => 0, 'element' => [ '.uri' => '/x/holz', 'title' => 'Holz', 'photo' => $file, 'photoAlt' => $alt ], 'model' => $photoModel ] ];
$photoCalls = '[image .photo][footer-logo .photo][section-wrap image=".photo"]x[/section-wrap][image .photo alt="[[title]]"]';
check( 'the picture of an image field of a loop is drawn by an image, a logo and the picture behind a section: the file the field holds, the alt text of the field named by its model and the one of the call before it, none behind a section',
	basisDraw( $appData, $photoCalls, $photoRound( 'elements/h/holz.jpg' ) ) === '<figure class="image"><img src="/public/images/elements/h/holz.jpg" alt="Holz &amp; &quot;Stein&quot;" loading="lazy" decoding="async"></figure>'
	. '<span class="footer-logo"><img src="/public/images/elements/h/holz.jpg" alt="Holz &amp; &quot;Stein&quot;" loading="lazy" decoding="async"></span>'
	. '<section class="section-wrap"><div class="section-wrap-image"><img class="section-wrap-picture" src="/public/images/elements/h/holz.jpg" alt="" decoding="async"></div>x</section>'
	. '<figure class="image"><img src="/public/images/elements/h/holz.jpg" alt="Holz" loading="lazy" decoding="async"></figure>'
	&& basisDraw( $appData, '[image .empty][image .title][image .nothing]', $photoRound( 'elements/h/holz.jpg' ) ) === '' && basisDraw( $appData, '[image .photo]', $photoRound( '' ) ) === '' );
$hostilePhotos = [];
ninoWarnings();

foreach( [ '../../private/config.php', '/etc/passwd', 'a/../b.jpg', '"><script>alert(1)</script>.jpg', '[template /templates/evil].jpg', "a\0b.jpg", "a\x01b.jpg" ] as $hostileFile )
	$hostilePhotos[$hostileFile] = basisDraw( $appData, $photoCalls, $photoRound( $hostileFile, '[template /x] "><b>' ) );

check( 'a file name in an image field that climbs out of the directory, is absolute, spells a tag or a call or holds a control character draws no picture of the site and nothing that runs: no path out, no tag, no call read',
	$hostilePhotos['../../private/config.php'] === '<section class="section-wrap">x</section>' && $hostilePhotos['/etc/passwd'] === '<section class="section-wrap">x</section>' && $hostilePhotos['a/../b.jpg'] === '<section class="section-wrap">x</section>'
	&& $hostilePhotos["a\0b.jpg"] === '<section class="section-wrap">x</section>' && $hostilePhotos["a\x01b.jpg"] === '<section class="section-wrap">x</section>' && ninoWarnings() === []
	&& array_filter( $hostilePhotos, static fn( string $html ): bool => str_contains( $html, '<script' ) || str_contains( $html, '<b>' ) || str_contains( $html, 'private/config' ) || str_contains( $html, '/etc/passwd' ) ) === []
	&& str_contains( $hostilePhotos['"><script>alert(1)</script>.jpg'], 'src="/public/images/&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;.jpg"' ) === true && str_contains( $hostilePhotos['[template /templates/evil].jpg'], 'src="/public/images/&#91;template /templates/evil&#93;.jpg"' ) === true );
ninoWarnings();
check( '...a link that a field makes is no link where it is none of a site: a script, another host - and outside a loop the same words are what they are written as',
	basisDraw( $appData, '[button text="Mehr" href="javascript:[[.slug]]"][button text="Mehr" href="//[[.slug]]"]', $loopContext ) === '<span class="button">Mehr</span><span class="button">Mehr</span>'
	&& basisDraw( $appData, '[button text="Mehr zu [[title]]" href="/leistungen/[[.slug]]"]' ) === '<a class="button" href="/leistungen/[[.slug]]">Mehr zu [[title]]</a>' );
check( 'a slot with no file, one that is none and a field that holds none draw no image and no logo: an empty box is no picture', $draw( '[image /empty][image /nothing][footer-logo /empty][footer-logo /nothing]' ) === ''
	&& $draw( '[section-wrap image="/empty"][/section-wrap]' ) === '<section class="section-wrap"></section>' );
check( 'a section with a picture puts it behind its content, with no alt text, since it is no content, and not lazy: it is what a visitor sees first', str_contains( $draw( '[section-wrap image="/template/page-basis/hero/background" dim][/section-wrap]' ), '<div class="section-wrap-image"><img class="section-wrap-picture" src="/public/images/hero.jpg" width="1600" height="900" alt="" decoding="async"></div></section>' ) );
$hidden = $draw( '[section-wrap image="/template/page-basis/hero/background" dim picture="off"][/section-wrap]' );
check( 'a section whose picture is off draws no picture, no veil and no reference to the file, and keeps the source in the call: on draws it', str_contains( $hidden, 'section-wrap-image' ) === false && str_contains( $hidden, '<img' ) === false && str_contains( $hidden, 'hero.jpg' ) === false
	&& str_contains( $draw( '[section-wrap image="/template/page-basis/hero/background" picture="on"][/section-wrap]' ), 'src="/public/images/hero.jpg"' ) === true );
check( 'the logo of the header is the picture for a light and the one for a dark ground and the name of the company, which is the name of the link; with no picture the name stays', $draw( '[header-logo]' )
	=== '<a class="header-logo" href="/"><img class="header-logo-light" src="/public/images/logo.png" width="160" height="48" alt=""><img class="header-logo-dark" src="/public/images/logo-dark.png" width="160" height="48" alt=""><span class="header-logo-name">Muster &amp; Söhne</span></a>'
	&& $draw( '[header-logo light="/empty" dark="/empty" href="/start"]' ) === '<a class="header-logo" href="/start"><span class="header-logo-name">Muster &amp; Söhne</span></a>' );
check( 'the logo of the footer is an image in a span, with the alt text of the call before the one stored for the picture', $draw( '[footer-logo /logo alt="L"]' ) === '<span class="footer-logo"><img src="/public/images/logo.png" width="160" height="48" alt="L" loading="lazy" decoding="async"></span>'
	&& str_contains( $draw( '[footer-logo /template/page-basis/card-1/photo alt="L"]' ), ' alt="L" ' ) && str_contains( $draw( '[footer-logo /template/page-basis/card-1/photo]' ), ' alt="Ein Bild im Speicher" ' ) && str_contains( $draw( '[footer-logo /template/page-basis/card-1/photo decorative]' ), ' alt="" ' ) );

// menus
$menuSite = basisSite();
// The names of the menus for a screen reader are the words of the feature, as its install/text has them
$basisWord = static fn( string $name, string $language = 'de_DE' ): string => (string) ( ( include $basisDir. '/install/text/'. $language. '.php' )['[['. $textRoot. $name. ']]'] ?? '' );
$menu = basisDraw( $menuSite, '[header-nav]' );
check( 'the menu of the header is a details with a button that opens and closes it, no script and no popover, the entries of the pages in the menu in their order, the page that is shown marked, a route that is no page left out',
	str_contains( $menu, '<nav class="header-nav" aria-label="'. $basisWord( 'navigation/primary' ). '"><details class="header-nav-details"><summary class="header-nav-toggle" aria-label="'. $basisWord( 'navigation/menu' ). '"><span aria-hidden="true"></span></summary><ul class="header-nav-list">' )
	&& str_contains( $menu, '<ul class="header-nav-list"><li><a href="/" aria-current="page">Start</a></li><li><a href="/contact">Kontakt</a></li><li><a href="/about">Über uns</a></li></ul></details></nav>' ) && str_contains( $menu, 'popover' ) === false && str_contains( $menu, 'script' ) === false && str_contains( $menu, 'id=' ) === false );
check( 'a menu that is never collapsed is a details that is open, one that collapses always or on a small screen is closed - the classes say which', str_contains( basisDraw( $menuSite, '[header-nav collapse="never"]' ), 'header-nav--collapse-never" aria-label="'. $basisWord( 'navigation/primary' ). '"><details class="header-nav-details" open>' )
	&& str_contains( basisDraw( $menuSite, '[header-nav collapse="always"]' ), 'header-nav--collapse-always" aria-label="'. $basisWord( 'navigation/primary' ). '"><details class="header-nav-details">' ) && str_contains( $menu, '<details class="header-nav-details">' ) );
check( 'a menu with no entry draws nothing - no list, no button - in the header and in the footer', $draw( '[header-nav menu="empty"][footer-nav menu="empty"]' ) === '' );
check( 'the menu of the footer is a list named by the word of the feature, or by the label the call gives it - a key, ~name or a text - so that two of them have two names', $draw( '[footer-nav menu="footer"]' ) === '<nav class="footer-nav" aria-label="'. $basisWord( 'navigation/footer' ). '"><ul class="footer-nav-list"><li><a href="/contact">Kontakt</a></li><li><a href="/about">Über uns</a></li></ul></nav>'
	&& str_contains( $draw( '[footer-nav menu="main" label="Seiten &quot;x&quot;"]' ), '<nav class="footer-nav" aria-label="Seiten &quot;x&quot;">' ) && str_contains( $draw( '[footer-nav label="/template/page-basis/top/signin"]' ), 'aria-label="Anmelden"' )
	&& str_contains( $draw( '[header-nav label="Haupt"]' ), 'aria-label="Haupt"' ) && str_contains( $draw( '[header-nav]' ), 'aria-label="'. $basisWord( 'navigation/primary' ). '"' ) );
check( 'the foot of the page: the year and the company, the legal pages and - after them - the languages, which are what the language switch draws with its defaults', $draw( '[footer-legal]' )
	=== '<div class="footer-legal"><p class="footer-legal-copyright">&copy; 2026 Muster &amp; Söhne</p><ul class="footer-legal-pages"><li><a href="/imprint">Impressum</a></li><li><a href="/privacy">Datenschutz</a></li></ul>'. $draw( '[locale-switch]' ). '</div>'
	&& str_contains( $draw( '[locale-switch]' ), 'locale-switch-current' ) === true && $draw( '[locale-switch]' ) !== '' );

// The markup stored before the wraps took rows - the parts of a header directly in the header, the columns of the footer - is drawn byte for byte as it was: each source with the output the kernel before the rows gave it
$stored = [
	'header' => [ "[header-wrap id=\"header\" sticky]\n\t[header-logo]\n\t[header-nav menu=\"main\"]\n\t[header-actions]\n\t\t[button text=\"Kontakt\" href=\"page:/contact\" size=\"s\"]\n\t[/header-actions]\n[/header-wrap]",
		"<header id=\"header\" class=\"header-wrap header-wrap--sticky\"><div class=\"header-wrap-inner\"><a class=\"header-logo\" href=\"/\"><img class=\"header-logo-light\" src=\"/public/images/logo.png\" width=\"160\" height=\"48\" alt=\"\"><img class=\"header-logo-dark\" src=\"/public/images/logo-dark.png\" width=\"160\" height=\"48\" alt=\"\"><span class=\"header-logo-name\">Muster &amp; Söhne</span></a><nav class=\"header-nav\" aria-label=\"". $basisWord( 'navigation/primary' ). "\"><details class=\"header-nav-details\"><summary class=\"header-nav-toggle\" aria-label=\"". $basisWord( 'navigation/menu' ). "\"><span aria-hidden=\"true\"></span></summary><ul class=\"header-nav-list\"><li><a href=\"/\" aria-current=\"page\">Start</a></li><li><a href=\"/contact\">Kontakt</a></li><li><a href=\"/about\">Über uns</a></li></ul></details></nav><div class=\"header-actions\">\n\t\t<a class=\"button button--size-s\" href=\"/contact\">Kontakt</a>\n\t</div>\n\t\n\t\n\t\n</div></header>" ],
	'header-nav-never' => [ "[header-wrap][header-logo light=\"/empty\" dark=\"/empty\" href=\"/start\"][header-nav collapse=\"never\" label=\"Haupt\"][/header-wrap]",
		"<header class=\"header-wrap\"><div class=\"header-wrap-inner\"><a class=\"header-logo\" href=\"/start\"><span class=\"header-logo-name\">Muster &amp; Söhne</span></a><nav class=\"header-nav header-nav--collapse-never\" aria-label=\"Haupt\"><details class=\"header-nav-details\" open><summary class=\"header-nav-toggle\" aria-label=\"". $basisWord( 'navigation/menu' ). "\"><span aria-hidden=\"true\"></span></summary><ul class=\"header-nav-list\"><li><a href=\"/\" aria-current=\"page\">Start</a></li><li><a href=\"/contact\">Kontakt</a></li><li><a href=\"/about\">Über uns</a></li></ul></details></nav></div></header>" ],
	'header-empty' => [ "[header-wrap][/header-wrap]",
		"<header class=\"header-wrap\"><div class=\"header-wrap-inner\"></div></header>" ],
	'footer' => [ "[footer-wrap id=\"footer\"]\n\t[footer-col size=\"100 m:50\"]\n\t\t[footer-logo /logo alt=\"L\"]\n\t\t[text text=\"Hallo\" format=\"inline\" size=\"s\"]\n\t[/footer-col]\n\t[footer-col size=\"100 m:50\"]\n\t\t[footer-nav menu=\"footer\"]\n\t[/footer-col]\n\t[footer-legal]\n[/footer-wrap]",
		"<footer id=\"footer\" class=\"footer-wrap\"><div class=\"footer-wrap-inner\">\n\t<div class=\"footer-col footer-col--m-size-50\">\n\t\t<span class=\"footer-logo\"><img src=\"/public/images/logo.png\" width=\"160\" height=\"48\" alt=\"L\" loading=\"lazy\" decoding=\"async\"></span>\n\t\t<div class=\"text text--size-s\">Hallo</div>\n\t</div>\n\t<div class=\"footer-col footer-col--m-size-50\">\n\t\t<nav class=\"footer-nav\" aria-label=\"". $basisWord( 'navigation/footer' ). "\"><ul class=\"footer-nav-list\"><li><a href=\"/contact\">Kontakt</a></li><li><a href=\"/about\">Über uns</a></li></ul></nav>\n\t</div>\n\t\n</div><div class=\"footer-legal\"><p class=\"footer-legal-copyright\">&copy; 2026 Muster &amp; Söhne</p><ul class=\"footer-legal-pages\"><li><a href=\"/imprint\">Impressum</a></li><li><a href=\"/privacy\">Datenschutz</a></li></ul><div class=\"locale-switch\"><ul class=\"locale-switch-list\"><li class=\"locale-switch-item\"><span class=\"locale-switch-current\" aria-current=\"true\" lang=\"de-DE\">Deutsch</span></li><li class=\"locale-switch-item\"><a class=\"locale-switch-link\" href=\"?/_nino/localepicker/current=en_US\" lang=\"en-US\" hreflang=\"en-US\">English</a></li></ul></div></div></footer>" ],
	'footer-empty' => [ "[footer-wrap][/footer-wrap]",
		"<footer class=\"footer-wrap\"><div class=\"footer-wrap-inner\"></div></footer>" ],
	'footer-legal-only' => [ "[footer-wrap][footer-legal][/footer-wrap]",
		"<footer class=\"footer-wrap\"><div class=\"footer-wrap-inner\"></div><div class=\"footer-legal\"><p class=\"footer-legal-copyright\">&copy; 2026 Muster &amp; Söhne</p><ul class=\"footer-legal-pages\"><li><a href=\"/imprint\">Impressum</a></li><li><a href=\"/privacy\">Datenschutz</a></li></ul><div class=\"locale-switch\"><ul class=\"locale-switch-list\"><li class=\"locale-switch-item\"><span class=\"locale-switch-current\" aria-current=\"true\" lang=\"de-DE\">Deutsch</span></li><li class=\"locale-switch-item\"><a class=\"locale-switch-link\" href=\"?/_nino/localepicker/current=en_US\" lang=\"en-US\" hreflang=\"en-US\">English</a></li></ul></div></div></footer>" ],
];
$storedWrong = [];

foreach( $stored as $storedName => [ $storedSource, $storedHtml ] )
	if( $draw( $storedSource ) !== $storedHtml )
		$storedWrong[] = $storedName;

check( 'the old markup of a header and of a footer - parts in the wrap, footer-col - is drawn as it always was, byte for byte ('. count( $stored ). ' sources)'. ( $storedWrong === [] ? '' : ' - '. implode( ', ', $storedWrong ) ), $storedWrong === [] );

// A header and a footer made of rows, as a page is: the rows stand beside the inner box of the old line, after it, and in the footer before the legal line wherever it is written
$logoHtml = $draw( '[header-logo]' );
check( 'a header of rows holds its rows outside the inner box of the old line - the box stays, empty, in front of them - and the parts of a column are drawn where they stand',
	$draw( '[header-wrap id="h"][section-row][section-col size="auto"][header-logo][/section-col][section-col size="fill" align="end"][header-nav][/section-col][/section-row][/header-wrap]' )
	=== '<header id="h" class="header-wrap"><div class="header-wrap-inner"></div><div class="section-row"><div class="section-col section-col--size-auto">'. $logoHtml. '</div><div class="section-col section-col--size-fill section-col--align-end">'. $draw( '[header-nav]' ). '</div></div></header>' );
check( 'a footer of rows has them after the inner box and before the legal line, whichever of them is written first',
	$draw( '[footer-wrap][footer-legal][section-row][section-col]x[/section-col][/section-row][/footer-wrap]' ) === '<footer class="footer-wrap"><div class="footer-wrap-inner"></div><div class="section-row"><div class="section-col">x</div></div>'. $draw( '[footer-legal]' ). '</footer>'
	&& $draw( '[footer-wrap][section-row][/section-row][footer-col][/footer-col][footer-legal][/footer-wrap]' ) === '<footer class="footer-wrap"><div class="footer-wrap-inner"><div class="footer-col"></div></div><div class="section-row"></div>'. $draw( '[footer-legal]' ). '</footer>' );

// The wraps have what a section has: a ground, a picture behind the content, picture on or off, dim, a height - and nothing of it where the call says none
$behind = static fn( string $wrap, string $call ): string => $draw( '['. $wrap. ' '. $call. '][/'. $wrap. ']' );
$pictured = [];

foreach( [ 'header-wrap', 'footer-wrap', 'section-wrap' ] as $wrapName ) {

	$bare = $behind( $wrapName, '' );
	$image = '<div class="'. $wrapName. '-image"><img class="'. $wrapName. '-picture" src="/public/images/hero.jpg" width="1600" height="900" alt="" decoding="async"></div>';

	if( $behind( $wrapName, 'image="/template/page-basis/hero/background" dim height="60"' ) !== substr( $bare, 0, strpos( $bare, 'class="' ) + 7 + strlen( $wrapName ) ). ' '. $wrapName. '--dim '. $wrapName. '--height-60">'. $image. substr( $bare, strpos( $bare, '>', 5 ) + 1 ) )
		$pictured[] = $wrapName. ' with a picture';

	if( $behind( $wrapName, 'image="/template/page-basis/hero/background" picture="off"' ) !== substr( $bare, 0, strpos( $bare, 'class="' ) + 7 + strlen( $wrapName ) ). ' '. $wrapName. '--picture-off">'. substr( $bare, strpos( $bare, '>', 5 ) + 1 ) )
		$pictured[] = $wrapName. ' with the picture off';

	if( $behind( $wrapName, 'ground="base" picture="on" height="auto"' ) !== $bare && $wrapName !== 'footer-wrap' )
		$pictured[] = $wrapName. ' with the defaults written';

	// A picture that is none: a way out of the folder, an address of another site, a slot nobody has - the wrap draws what it draws without one, as the section does
	foreach( [ '../../private/config.php', '//evil.example/x.png', 'https://evil.example/x.png', '/nobody/here', "a\0b.jpg" ] as $hostile )
		if( $behind( $wrapName, 'image="'. $hostile. '"' ) !== $bare )
			$pictured[] = $wrapName. ' with the picture '. $hostile;
}

check( 'a header, a footer and a section draw a picture behind their content, under the classes of their own wrap, dim and a height as classes, no picture where it is off, and none for a source that is a way out, an address of another site or a slot nobody has'. ( $pictured === [] ? '' : ' - '. implode( '; ', $pictured ) ), $pictured === [] );
// What the three wraps share they share to the letter; the veil, the focus and the place of the content are a section's own (a header over a picture comes later), and the hint of dim speaks of the veil
$wrapShared = static function( array $attributes, array $without ): array {

	unset( $attributes['dim']['hint'] );

	return array_diff_key( $attributes, $without + [ 'veil' => 1, 'focus' => 1, 'valign' => 1 ] );
};
check( 'the ground of a header is the section\'s ground: the default writes no class, the other four do; the ground of a footer is alt where it says none, and base is a class there',
	$behind( 'header-wrap', 'ground="base"' ) === $behind( 'header-wrap', '' ) && str_contains( $behind( 'header-wrap', 'ground="dark"' ), 'header-wrap header-wrap--ground-dark' ) && str_contains( $behind( 'header-wrap', 'ground="primary"' ), '--ground-primary' )
	&& $behind( 'footer-wrap', 'ground="alt"' ) === $behind( 'footer-wrap', '' ) && str_contains( $behind( 'footer-wrap', 'ground="base"' ), 'footer-wrap footer-wrap--ground-base' ) && str_contains( $behind( 'footer-wrap', 'ground="tint"' ), '--ground-tint' )
	&& $schemas['header-wrap']['attributes']['ground']['default'] === 'base' && $schemas['footer-wrap']['attributes']['ground']['default'] === 'alt'
	&& $wrapShared( $schemas['section-wrap']['attributes'], [ 'id' => 1, 'ground' => 1 ] ) === $wrapShared( $schemas['header-wrap']['attributes'], [ 'id' => 1, 'sticky' => 1, 'over' => 1, 'ground' => 1 ] )
	&& $wrapShared( $schemas['section-wrap']['attributes'], [ 'id' => 1, 'ground' => 1 ] ) === $wrapShared( $schemas['footer-wrap']['attributes'], [ 'id' => 1, 'ground' => 1 ] )
	&& array_diff_key( $schemas['section-wrap']['attributes']['ground'], [ 'default' => 1 ] ) === array_diff_key( $schemas['footer-wrap']['attributes']['ground'], [ 'default' => 1 ] ) );

// A section says how its picture is veiled, which part of it stays when the picture is cropped and where its content stands in a height: a class for every word but the default, none for the default, and dim beside a veil as two classes
$classOf = static fn( string $call ): string => preg_match( '/<section class="([^"]*)"/', $draw( '[section-wrap '. $call. '][/section-wrap]' ), $found ) === 1 ? $found[1] : '';
$placed = $classOf( '' ) === 'section-wrap' ? [] : [ 'a bare section has classes' ];

foreach( [ 'veil', 'focus', 'valign' ] as $placing )
	foreach( $schemas['section-wrap']['attributes'][$placing]['options'] as $option )
		if( $classOf( $placing. '="'. $option. '"' ) !== ( $option === $schemas['section-wrap']['attributes'][$placing]['default'] ? 'section-wrap' : 'section-wrap section-wrap--'. $placing. '-'. $option ) )
			$placed[] = $placing. ' '. $option;

check( 'a section writes the class of its veil, its focus and its place for the content - none for the word that is the default, and the default of a veil is the standard one'. ( $placed === [] ? '' : ' - '. implode( ', ', $placed ) ), $placed === [] && $schemas['section-wrap']['attributes']['veil']['default'] === $schemas['section-wrap']['attributes']['veil']['options'][0]
	&& str_contains( $classOf( 'dim veil="light"' ), 'section-wrap--dim' ) && str_contains( $classOf( 'dim veil="light"' ), 'section-wrap--veil-light' ) );

// ...the focus has the words, the labels and the default of the focus of an image, the place those of a row, dim is one word in the three wraps, and what is said of dim and of the others is said in both languages
$focusOf = static fn( string $component ): array => array_intersect_key( $schemas[$component]['attributes']['focus'], [ 'options' => 1, 'labels' => 1, 'default' => 1 ] );
$valignLabels = array_intersect_key( $schemas['section-row']['attributes']['valign']['labels'], array_flip( $schemas['section-wrap']['attributes']['valign']['options'] ) );
$said = [];

foreach( [ 'veil', 'focus', 'valign', 'dim' ] as $placing )
	foreach( [ 'label', 'hint' ] as $field ) {

		$words = $schemas['section-wrap']['attributes'][$placing][$field] ?? null;

		if( $words !== null && ( ( $words['de_DE'] ?? '' ) === '' || ( $words['en_US'] ?? '' ) === '' || $words['de_DE'] === $words['en_US'] ) || ( $words === null && $field === 'label' ) )
			$said[] = $placing. ' '. $field;
	}

foreach( [ 'header-wrap', 'footer-wrap' ] as $wrapName )
	if( $schemas[$wrapName]['attributes']['dim']['label'] !== $schemas['section-wrap']['attributes']['dim']['label'] )
		$said[] = 'dim of '. $wrapName;

check( 'the focus of a section is the focus of an image, its place for the content is the vertical alignment of a row, dim has one label in the section, the header and the footer, and the labels and hints are said in two words'. ( $said === [] ? '' : ' - '. implode( ', ', $said ) ),
	$said === [] && $focusOf( 'section-wrap' ) === $focusOf( 'image' ) && $schemas['section-wrap']['attributes']['valign']['labels'] === $valignLabels && isset( $schemas['section-wrap']['attributes']['dim']['hint'] ) );

// a preview marks each call of the source it draws, and the switch the foot draws for itself is in no source: it carries no mark of its own, whichever place the foot stands in
$marked = basisSite();
$marked['./nino/preview/held'] = [];
$marked['./nino/preview/trace'] = true;
$markedTree = \Nino\Markup::parse( '[footer-wrap][footer-legal][/footer-wrap]', \Nino\Components::containers( $marked ) );
$markedHtml = \Nino\Components::render( $marked, $markedTree, [ 'template' => 'page-x' ] );
check( 'the foot in a preview has one mark for the foot and one for its line of the law, and none for the languages it draws itself: the switch is there and no mark names it', str_contains( $markedHtml, 'locale-switch-list' ) === true && substr_count( $markedHtml, '<!--nino:n ' ) === 2 );

// where the project says nothing: the right to see it
$one = basisSite();
$one['/nino/locales/available'] = [ 'de_DE' ];
$one['/nino/http/routes'] = [];
check( 'a site of one language and no legal page draws only the line of the copyright', \Nino\Components::render( $one, \Nino\Markup::parse( '[footer-legal]', \Nino\Components::containers( $one ), $notes ), [ 'template' => 'page-basis' ] ) === '<div class="footer-legal"><p class="footer-legal-copyright">&copy; 2026 Muster &amp; Söhne</p></div>' );

// the language switch: the languages of the site as the module of the kernel lists them, drawn from the register and read as html, not as a string
$switchDraw = static fn( array &$site, string $call ): \DOMXPath => ( static function( string $html ): \DOMXPath {

	$document = new \DOMDocument();
	$document->loadHTML( '<?xml encoding="utf-8"?><body>'. $html. '</body>', LIBXML_NOERROR );

	return new \DOMXPath( $document );
} )( basisDraw( $site, $call ) );
$switchSite = basisSite( 'de_DE' );
$languages = \Nino\Modules\Localepicker::entries( $switchSite );
$list = $switchDraw( $switchSite, '[locale-switch]' );
$items = $list->query( '//div[contains(concat(" ",@class," ")," locale-switch ")]/ul[@class="locale-switch-list"]/li[@class="locale-switch-item"]' );
$links = $list->query( '//li/a[@class="locale-switch-link"]' );
$here = $list->query( '//li/span[@class="locale-switch-current"]' );
check( 'a site of two languages draws them in the order of the site as a list in the box of the component: the others are links to the module that switches, with the language and its tag, the current one is a span marked as the current one and no link',
	$items->length === 2 && $links->length === 1 && $here->length === 1 && $links->item( 0 )?->getAttribute( 'href' ) === $languages[1]['href'] && $links->item( 0 )->getAttribute( 'lang' ) === $languages[1]['lang']
	&& $links->item( 0 )->getAttribute( 'hreflang' ) === $languages[1]['lang'] && $links->item( 0 )->textContent === $languages[1]['name'] && $here->item( 0 )?->getAttribute( 'aria-current' ) === 'true'
	&& $here->item( 0 )->getAttribute( 'lang' ) === $languages[0]['lang'] && $here->item( 0 )->textContent === $languages[0]['name'] && $list->query( '//a[@aria-current]' )->length === 0 && $list->query( '//a[@href="'. $languages[0]['href']. '"]' )->length === 0
	&& $items->item( 0 )?->firstChild?->nodeName === 'span' && $items->item( 1 )?->firstChild?->nodeName === 'a' && $list->query( '//details|//script' )->length === 0 );
$english = basisSite( 'en_US' );
$other = $switchDraw( $english, '[locale-switch]' );
check( 'the order is the one of the site, whichever language is the current one: the current one of the other language stands second, and the link leads to the first', $other->query( '//li' )->item( 0 )?->firstChild?->nodeName === 'a' && $other->query( '//li' )->item( 1 )?->firstChild?->nodeName === 'span'
	&& $other->query( '//li/a' )->item( 0 )?->getAttribute( 'href' ) === $languages[0]['href'] );
$titled = basisSite( 'de_DE' );
// A text of the site is stored escaped (the Text panel writes &quot; for a quote), so the name is what the editor typed once it is decoded and written
\Nino\Html::addFills( $titled, [ '/module/localepicker/menu/title' => 'Pick &quot;one&quot; &amp; &#039;x&#039;' ], '*' );
check( 'the list has the name the kernel gives its own list, as it is stored: read back it is what was typed, written once as an attribute', $switchDraw( $titled, '[locale-switch]' )->query( '//ul[@class="locale-switch-list"]' )->item( 0 )?->getAttribute( 'aria-label' ) === 'Pick "one" & \'x\'' && str_contains( basisDraw( $titled, '[locale-switch]' ), 'aria-label="Pick &quot;one&quot; &amp; &#039;x&#039;"' ) );
$single = basisSite( 'de_DE' );
$single['/nino/locales/available'] = [ 'de_DE' ];
check( 'a site of one language draws nothing at all - no box, no empty list - whatever the call says, and a header beside a button is the header without it', basisDraw( $single, '[locale-switch]' ) === '' && basisDraw( $single, '[locale-switch collapse="always" show="code" current="false"]' ) === '' && basisDraw( $single, '[header-actions][locale-switch][button text="Go"][/header-actions]' ) === basisDraw( $single, '[header-actions][button text="Go"][/header-actions]' ) );
$wide = basisSite( 'de_DE' );
$wide['/nino/locales/available'] = [ 'de_DE', 'en_US', 'en_GB' ];
\Nino\Html::addFills( $wide, [ '/_nino/locale/en_GB/name' => 'English (UK)', '/_nino/locale/en_US/name' => 'English (US)' ], '*' );
$wideLanguages = \Nino\Modules\Localepicker::entries( $wide );
$codes = $switchDraw( $wide, '[locale-switch show="code"]' );
$texts = array_map( static fn( \DOMNode $node ): string => $node->textContent, iterator_to_array( $codes->query( '//li/*' ) ) );
$titles = array_map( static fn( \DOMElement $node ): string => $node->getAttribute( 'title' ), iterator_to_array( $codes->query( '//li/*' ) ) );
check( 'show code writes the two letters of the language in capitals, and the region as well for the two languages that have the same two letters; the name of each stands as its title - and show name writes the names, with no title',
	count( $texts ) === 3 && $texts[1] !== $texts[2] && strtoupper( substr( $wideLanguages[1]['locale'], 0, 2 ) ) === substr( $texts[1], 0, 2 ) && $texts[1] === str_replace( '_', '-', strtoupper( $wideLanguages[1]['locale'] ) ) && $texts[2] === str_replace( '_', '-', strtoupper( $wideLanguages[2]['locale'] ) )
	&& strlen( $texts[0] ) === 2 && $titles === array_column( $wideLanguages, 'name' ) && $switchDraw( $wide, '[locale-switch]' )->query( '//li/*[@title]' )->length === 0
	&& array_map( static fn( \DOMNode $node ): string => $node->textContent, iterator_to_array( $switchDraw( $wide, '[locale-switch]' )->query( '//li/*' ) ) ) === array_column( $wideLanguages, 'name' ) );
$plain = $switchDraw( $switchSite, '[locale-switch show="code"]' );
check( 'two languages with two different pairs of letters are written with the letters alone', array_map( static fn( \DOMNode $node ): int => strlen( $node->textContent ), iterator_to_array( $plain->query( '//li/*' ) ) ) === [ 2, 2 ] );
$without = $switchDraw( $wide, '[locale-switch current="false"]' );
check( 'current false leaves the current language out of the list; one that is left alone is drawn all the same, as the way to the other language - and the call that says current is the same as no call',
	$without->query( '//span' )->length === 0 && $without->query( '//li/a' )->length === 2 && $switchDraw( $switchSite, '[locale-switch current="false"]' )->query( '//li' )->length === 1 && $switchDraw( $switchSite, '[locale-switch current="false"]' )->query( '//li/a' )->length === 1
	&& basisDraw( $switchSite, '[locale-switch current]' ) === basisDraw( $switchSite, '[locale-switch]' ) );
$folded = $switchDraw( $wide, '[locale-switch collapse="always"]' );
check( 'collapse always is a details that is closed, with the current language in its button and the list in it; the button is no link, and the box says which way it folds',
	$folded->query( '//details[@class="locale-switch-menu"][not(@open)]/summary[@class="locale-switch-button"]' )->item( 0 )?->textContent === $wideLanguages[0]['name'] && $folded->query( '//details/ul[@class="locale-switch-list"]/li' )->length === 3
	&& $folded->query( '//summary//a' )->length === 0 && $folded->query( '//*[@data-header-menu]' )->length === 0 && str_contains( basisDraw( $wide, '[locale-switch collapse="always"]' ), 'locale-switch--collapse-always' ) && str_contains( basisDraw( $wide, '[locale-switch]' ), 'locale-switch--collapse' ) === false
	&& $switchDraw( $wide, '[locale-switch]' )->query( '//details|//summary' )->length === 0 );
$foldedOut = $switchDraw( $wide, '[locale-switch collapse="always" show="code" current="false"]' );
check( 'a folded switch that leaves the current language out of its list still has it in its button, in the form show says', $foldedOut->query( '//summary' )->item( 0 )?->textContent === $texts[0] && $foldedOut->query( '//details/ul/li' )->length === 2 && $foldedOut->query( '//details//span' )->length === 0 );
$lost = basisSite( 'fr_FR' );
check( 'a folded switch of a site whose current language is none of its own is drawn as a list: a button with no name cannot be used', $switchDraw( $lost, '[locale-switch collapse="always"]' )->query( '//summary|//details' )->length === 0 && $switchDraw( $lost, '[locale-switch collapse="always"]' )->query( '//li/a' )->length === 2 );
$spelled = basisSite( 'de_DE' );
$spelled['/nino/locales/available'] = [ 'de_DE', 'en_US' ];
\Nino\Html::addFills( $spelled, [ '/_nino/locale/de_DE/name' => "<b>\"De\0ut\x07sch\"</b>", '/_nino/locale/en_US/name' => "<i onclick=\"x\">En</i> [text text=\"y\"]" ], '*' );
$spelledAs = [ 'plain' => '[locale-switch]', 'code' => '[locale-switch show="code"]', 'folded' => '[locale-switch collapse="always"]' ];
$bad = [];
foreach( $spelledAs as $label => $call ) {

	$html = basisDraw( $spelled, $call );
	$parsed = $switchDraw( $spelled, $call );

	if( preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $html ) === 1 || $parsed->query( '//b|//i|//*[@onclick]' )->length !== 0 || str_contains( $html, '[text' ) === true || str_contains( $html, '[[' ) === true )
		$bad[] = $label;
}
check( 'the name of a language that is written with a tag, a quote, a control character or a call is text in the list, in the button and in the title, and nothing in it is read'. ( $bad === [] ? '' : ' - '. implode( ', ', $bad ) ),
	$bad === [] && str_contains( $switchDraw( $spelled, '[locale-switch]' )->query( '//li' )->item( 0 )?->textContent ?? '', '<b>"Deutsch"</b>' ) === true && $switchDraw( $spelled, '[locale-switch show="code"]' )->query( '//li/*' )->item( 1 )?->getAttribute( 'title' ) === '<i onclick="x">En</i> [text text="y"]' );

// the fall-back rules, each at a component of this feature
$home = basisSite( 'de_DE', false );
ninoWarnings();
$gone = basisDraw( $home, '[section-wrap][section-row][section-col]x[/section-col][/section-row][/section-wrap][section-wrap][/section-wrap]' );
$said = ninoWarnings();
check( 'F1: a component of a feature that is off is no component: it and what it holds draw nothing, and the log says so once', $gone === '' && count( $said ) === 1 && str_contains( $said[0], 'section-wrap' ) && str_contains( $said[0], 'no component that is registered' ) );
// ...and the next requests do not say it a second time within the hour: a request is a new run of the register, the counter is the folder of the project's data
unset( $home[\Nino\Components::NOTICED] );
basisDraw( $home, '[section-wrap][/section-wrap]' );
$second = ninoWarnings();
unset( $home[\Nino\Components::NOTICED] );
basisDraw( $home, '[section-wrap][/section-wrap][section-row][/section-row]' );
$other = ninoWarnings();
ninoCounterSet( $home, 'component-notices', array_map( static fn( array $entry ): array => [ 'reset' => time() - 1 ] + $entry, ninoCounter( $home, 'component-notices' ) ) );
unset( $home[\Nino\Components::NOTICED] );
basisDraw( $home, '[section-wrap][/section-wrap]' );
$later = ninoWarnings();
check( 'F1b: the log says it once an hour for each name and not at every request - a second request is silent, another name says it, and when the hour is over it says it once more', $second === [] && count( $other ) === 1 && str_contains( $other[0], 'section-row' ) && count( $later ) === 1 && str_contains( $later[0], 'section-wrap' ) );
check( 'F2: a look that the schema does not have is the standard one', $draw( '[section-col look="fancy"]x[/section-col]' ) === '<div class="section-col">x</div>' );
check( 'F3: a value outside its list is the default and an attribute the schema does not have falls away', $draw( '[section-row gap="9" colour="red" width="wide"][/section-row]' ) === '<div class="section-row section-row--width-wide"></div>' );
check( 'F7: a component at a place that is not meant for it is drawn all the same', $draw( '[section-col]x[/section-col][section-row]y[/section-row]' ) === '<div class="section-col">x</div><div class="section-row">y</div>' );

$words = $basisDir. '/../../../../tests/fixtures/basis';
$lang = basisSite( 'en_US' );
\Nino\Filesystem::putFileContent( $lang, '/text/de_DE.php', [ '[[/template/page-basis/fall/back]]' => 'Nur deutsch' ] );
unset( $lang['./nino/html/filecache'] );
check( 'F8: a text that is missing in the language of the page is the text of the native language, with its lang; one that is missing everywhere draws nothing', basisDraw( $lang, '[section-title /template/page-basis/fall/back]' ) === '<h2 class="section-title" lang="de-DE">Nur deutsch</h2>'
	&& basisDraw( $lang, '[section-title /template/page-basis/fall/none][button /template/page-basis/fall/none href="/x"]' ) === '' );

// quote: the words in a blockquote and, where the call names an author, the line under them
$quoteLine = static fn( string $inner ): string => '<figure class="quote"><blockquote class="quote-text">Words</blockquote>'. $inner. '</figure>';
check( 'a quote with no name is the words in a blockquote and no line under them: the role, the portrait and the address belong to the name and fall away with it',
	$draw( '[quote text="Words"]' ) === $quoteLine( '' ) && $draw( '[quote text="Words" role="Boss" image="/logo" href="/x"]' ) === $quoteLine( '' ) );
check( 'a quote with a name has it in a line under the words, in a span of its own',
	$draw( '[quote text="Words" name="Ann"]' ) === $quoteLine( '<figcaption class="quote-by"><span class="quote-by-name">Ann</span></figcaption>' ) );
check( 'a quote with a role has it after the name, in a span of its own',
	$draw( '[quote text="Words" name="Ann" role="Boss"]' ) === $quoteLine( '<figcaption class="quote-by"><span class="quote-by-name">Ann</span><span class="quote-by-role">Boss</span></figcaption>' ) );
check( 'a quote with a portrait has the picture before the name, with no alt text - the name beside it is the one that is read - and a portrait that is no picture is none',
	$draw( '[quote text="Words" name="Ann" image="/logo"]' ) === $quoteLine( '<figcaption class="quote-by"><img class="quote-by-image" src="/public/images/logo.png" width="160" height="48" alt="" loading="lazy" decoding="async"><span class="quote-by-name">Ann</span></figcaption>' )
	&& $draw( '[quote text="Words" name="Ann" image="/template/page-basis/none/portrait"]' ) === $draw( '[quote text="Words" name="Ann"]' ) );
check( 'a quote with an address makes the name a link, as a title does, and the role and the portrait stay outside it',
	$draw( '[quote text="Words" name="Ann" role="Boss" href="/src"]' ) === $quoteLine( '<figcaption class="quote-by"><span class="quote-by-name"><a href="/src">Ann</a></span><span class="quote-by-role">Boss</span></figcaption>' ) );
check( 'the words of a quote are lines: a br is kept, and the text of a quote is a blockquote of the class quote-text',
	$draw( '[quote text="One<br>Two"]' ) === '<figure class="quote"><blockquote class="quote-text">One<br>Two</blockquote></figure>' );
check( 'the address, the name, the role and the portrait of a quote are written escaped: an ampersand and a quote of each stand as entities, and a bracket of the name is no call',
	$draw( '[quote text="Words" name="A &amp; &quot;B&quot; &#91;x]" role="R &amp; &quot;S&quot;" href="/a?b=1&amp;c=2"]' ) === $quoteLine( '<figcaption class="quote-by"><span class="quote-by-name"><a href="/a?b=1&amp;c=2">A &amp; &quot;B&quot; [x]</a></span><span class="quote-by-role">R &amp; &quot;S&quot;</span></figcaption>' )
	&& str_contains( $draw( '[quote text="Words" name="Ann" image="/odd"]' ), 'src="/public/images/a&amp;b&quot;c.png"' ) === true );
// The mark before the words is the opening mark of the language of the text (quotes: auto reads the lang of the element): a text of the fallback language carries its lang, and the standard part leaves the mark to the browser
\Nino\Filesystem::putFileContent( $lang, '/text/de_DE.php', [ '[[/template/page-basis/fall/back]]' => 'Nur deutsch' ] );
unset( $lang['./nino/html/filecache'] );
// Chromium 158, measured: quotes: auto reads the lang of the element and its ancestors, and a lang on the blockquote itself is not read (a text of the fallback language drew the mark of the page, not its own) - on the figure it is
check( 'the words of a quote that exist only in the native language carry its lang on the figure, where quotes: auto reads it, and a text of the language of the page carries none',
	basisDraw( $lang, '[quote /template/page-basis/fall/back]' ) === '<figure class="quote" lang="de-DE"><blockquote class="quote-text">Nur deutsch</blockquote></figure>'
	&& basisDraw( $lang, '[quote text="Words"]' ) === $quoteLine( '' ) );

// --- C. group, part and token ----------------------------------------------------------------------------

echo "\nC. The contract of group, part and token\n";

$nino = (string) file_get_contents( $root. '/_nino/Nino.css' );
$problems = [];
$declaredTokens = [];

preg_match_all( '/^\s*(--(?:brand|page)-[a-z0-9-]+)\s*:/m', $nino, $tokens );
$declaredTokens = array_unique( $tokens[1] );
$bytes = 0;

foreach( $read['groups'] as $group => $declared ) {

	$css = (string) file_get_contents( $basisDir. '/groups/'. $group. '/part/part.css' );
	$bytes += strlen( $css );
	$own = $members[$group];

	if( $declared['part'] !== true || \Nino\Components::partProblems( $css, $own ) !== [] )
		$problems[] = $group. ': the part breaks the rule of mixing';

	if( is_array( $declared['label'] ) === false || isset( $declared['label']['de_DE'], $declared['label']['en_US'] ) === false )
		$problems[] = $group. ': no name in both languages';

	$per = [];

	foreach( $declared['tokens'] as $key => $token ) {

		[ $component, $tokenName ] = explode( '.', $key );
		$per[$component] = ( $per[$component] ?? 0 ) + 1;

		if( in_array( $component, $own, true ) === false || $token['token'] !== '--'. $component. '-'. $tokenName || in_array( $token['kind'] ?? null, \Nino\Components::KINDS, true ) === false )
			$problems[] = $key. ': not a token of a component of the group, not its custom property, or not of a kind';

		// the default the kernel reports is the line the part sets in its first :root
		$firstRoot = preg_match( '/^\s*:root\s*\{([^}]*)\}/', (string) preg_replace( '#/\*.*?\*/#s', '', $css ), $found ) === 1 ? $found[1] : '';

		if( isset( $token['default'] ) === false || preg_match( '/(?:^|[\s;])'. preg_quote( $token['token'], '/' ). ':\s*'. preg_quote( (string) $token['default'], '/' ). '\s*;/', $firstRoot ) !== 1 )
			$problems[] = $key. ': the default the kernel reports is not what the part sets';

		if( preg_match( '/--[a-z-]+:[^;]*;/', explode( '}', $css )[0] ) !== 1 || str_starts_with( ltrim( preg_replace( '#/\*.*?\*/#s', '', $css ) ), ':root' ) === false )
			$problems[] = $group. ': the part does not begin with :root';

		if( preg_match_all( '/var\(\s*(--(?:brand|page)-[a-z0-9-]+)/', (string) ( $token['default'] ?? '' ), $used ) > 0 )
			foreach( $used[1] as $usedToken )
				if( in_array( $usedToken, $declaredTokens, true ) === false )
					$problems[] = $key. ': the default reads '. $usedToken. ', which Nino.css does not set';
	}

	foreach( $per as $component => $count )
		if( $count > \Nino\Components::TOKENS )
			$problems[] = $component. ': more than '. \Nino\Components::TOKENS. ' tokens';

	// what a part reads of the brand and of the page is set in Nino.css
	preg_match_all( '/var\(\s*(--(?:brand|page)-[a-z0-9-]+)/', $css, $reads );

	foreach( array_unique( $reads[1] ) as $token )
		if( in_array( $token, $declaredTokens, true ) === false )
			$problems[] = $group. ' reads '. $token. ', which Nino.css does not set';

	if( preg_match( '/!important|@import|url\s*\(/i', $css ) === 1 )
		$problems[] = $group. ': important, import or url';
}
check( 'every group: components, a name in both languages, tokens of its components with their custom property and a kind, the default the kernel reports set in the part, at most the limit of tokens for a component, a part that keeps the rule of mixing and reads only what Nino.css sets'
	. ( $problems === [] ? '' : ' - '. implode( '; ', array_slice( $problems, 0, 5 ) ) ), $problems === [] && count( $read['groups'] ) === 13 );

// Mutations of the rule, in the suite: the check has to see a foreign class, a foreign token, an unknown key of a token and a component with more tokens than the limit
$section = (string) file_get_contents( $basisDir. '/groups/section/part/part.css' );
check( 'T3 sees a class that is no component of the group\'s, a token that is none of the brand, the page or the group\'s, and an important', \Nino\Components::partProblems( $section. "\n.card { color: red; }", $members['section'] ) !== []
	&& \Nino\Components::partProblems( $section. "\n.section-col { color: var(--foreign-ink); }", $members['section'] ) !== [] && \Nino\Components::partProblems( $section. "\n.section-col { color: red !important; }", $members['section'] ) !== []
	&& \Nino\Components::partProblems( (string) file_get_contents( $basisDir. '/groups/button/part/part.css' ), $members['section'] ) !== [] );
$group = include $basisDir. '/groups/section/group.php';
$six = $group;
$six['tokens']['section-wrap.space']['nope'] = 'x';
$seven = $group;
for( $more = 0; $more <= \Nino\Components::TOKENS; $more++ )
	$seven['tokens']['section-wrap.more'. $more] = [ 'token' => '--section-wrap-more'. $more, 'label' => 'x', 'kind' => 'space' ];
check( 'an unknown key of a token is refused, and so is a component with more tokens than the limit, and a token of a component that is in no such group', is_string( \Nino\Components::validateGroup( 'section', $six, $members['section'] ) ) === true
	&& is_string( \Nino\Components::validateGroup( 'section', $seven, $members['section'] ) ) === true && is_string( \Nino\Components::validateGroup( 'section', $group, $members['button'] ) ) === true
	&& is_array( \Nino\Components::validateGroup( 'section', $group, $members['section'] ) ) === true );

// a helper token of a part is --<component>--<name>: a part may set it, since it is its own, and no token can be named so - a name has no hyphen at its start
$twoHyphens = $group;
$twoHyphens['tokens']['section-row.-f'] = [ 'token' => '--section-row--f', 'label' => 'x', 'kind' => 'space' ];
check( 'a helper token of two hyphens (--section-row--f) is a token of its component for a part, and the group refuses a token that would be named so',
	\Nino\Components::partProblems( ".section-row { --section-row--f: 1; gap: calc( var(--section-row-gap) * var(--section-row--f) ); }", [ 'section-row' ] ) === []
	&& is_string( \Nino\Components::validateGroup( 'section', $twoHyphens, $members['section'] ) ) === true );

// what a standard part sets itself is a token of a group or a helper of two hyphens: a helper of one hyphen has the form of a token and would meet one
$basisGroups = $basisDir. '/groups';
$groupTokens = [];
$setAside = [];

foreach( (array) glob( $basisGroups. '/*/group.php' ) as $groupFile )
	if( preg_match_all( '/--[a-z0-9-]+/', (string) file_get_contents( (string) $groupFile ), $found ) > 0 )
		$groupTokens = array_merge( $groupTokens, $found[0] );

foreach( (array) glob( $basisGroups. '/*/part/part.css' ) as $partFile )
	if( preg_match_all( '/(?<![\w-])(--[a-z0-9-]+)\s*:/', (string) preg_replace( '~/\*.*?\*/~s', '', (string) file_get_contents( (string) $partFile ) ), $found ) > 0 )
		foreach( array_unique( $found[1] ) as $token )
			if( in_array( $token, $groupTokens, true ) === false && preg_match( '/^--[a-z]+(?:-[a-z]+)*--[a-z]+(?:-[a-z]+)*$/', $token ) !== 1 )
				$setAside[] = basename( dirname( (string) $partFile, 2 ) ). ': '. $token;

check( 'a standard part sets no token but the tokens of the groups and helpers named --<component>--<name>'. ( $setAside === [] ? '' : ' - '. implode( ', ', $setAside ) ), $setAside === [] && count( $groupTokens ) >= 16 );

// the tokens of the brand and of the page are the contract: all of them in Nino.css, in the layer of the reset
$required = [ '--brand-scheme', '--brand-color-1', '--brand-color-2', '--brand-font-title', '--brand-font-text', '--brand-font-button', '--brand-ground-base', '--brand-ground-alt', '--brand-ground-tint', '--brand-ink-base',
	'--brand-ink-quiet-base', '--brand-line-base', '--brand-accent-base', '--brand-on-accent-base', '--brand-on-color-1', '--brand-on-color-2', '--brand-ground', '--brand-ink', '--brand-ink-quiet', '--brand-line', '--brand-accent',
	'--brand-on-accent', '--brand-second-base', '--brand-on-second-base', '--brand-second-from-1', '--brand-second', '--brand-on-second', '--page-size', '--page-width', '--page-radius', '--page-line', '--page-motion', '--page-leading', '--page-space-1', '--page-space-2', '--page-space-3', '--page-space-4', '--page-space-5', '--page-space-6',
	'--page-scroll-pad', '--page-weight-title', '--page-weight-text', '--page-bleed', '--page-text-1', '--page-text-2', '--page-text-3', '--page-text-4', '--page-text-5', '--page-text-6' ];
// The whole of Nino.css is the layer nino.reset
$resetLayer = $nino;
check( 'Nino.css sets every token of the brand and of the page - '. count( $required ). ' of them - in the layer nino.reset, and no part reads another', array_diff( $required, $declaredTokens ) === [] && array_filter( $required, static fn( string $token ): bool => str_contains( $resetLayer, $token. ':' ) === false ) === [] );

// the weights are tokens of the page, and what wrote a weight of a title or of the text reads them; bleed is told to the first child by the reset alone and read by the picture
$formCss = (string) file_get_contents( $root. '/_nino/Nino/Modules/Form/assets/form.css' );
$imageCss = (string) file_get_contents( $basisDir. '/groups/image/part/part.css' );
$partOf = static fn( string $group ): string => (string) file_get_contents( $basisDir. '/groups/'. $group. '/part/part.css' );
$weightOf = static function( string $group, string $key ) use ( $read ): string { return (string) ( $read['groups'][$group]['tokens'][$key]['default'] ?? '' ); };
check( 'the weight of a title and of the text are --page-weight-title (700) and --page-weight-text (400): the headings, the name of the logo, the body and the check of a form read them, the weight of a title, of a subtitle and of the entries of the menu is a token that says them, and no part writes a fixed 700 or 400'
	, preg_match( '/^\s*--page-weight-title:\s*700;/m', $nino ) === 1 && preg_match( '/^\s*--page-weight-text:\s*400;/m', $nino ) === 1
	&& preg_match( '/h1, h2, h3, h4, h5, h6 \{[^}]*font-weight: var\(--page-weight-title\);/', $nino ) === 1 && str_contains( basisBody( array_filter( basisRules( $nino ), static fn( array $rule ): bool => $rule['selector'] === 'body' ), 'body', '@layer nino.reset' ), 'font-weight: var(--page-weight-text);' ) === true
	&& str_contains( basisBody( basisRules( $partOf( 'header' ) ), '.header-logo' ), 'font-weight: var(--page-weight-title);' ) === true && str_contains( $formCss, '.nino-forms-check { display: flex; align-items: center; gap: var(--page-space-2); font-weight: var(--page-weight-text); }' ) === true
	&& preg_match( '/font-weight:\s*(?:700|400|normal|bold)\b/', $nino. $partOf( 'header' ). $imageCss. $partOf( 'text' ). $partOf( 'section' ). $partOf( 'button' ). str_replace( '.footer-nav a[aria-current], .footer-legal-pages a[aria-current] { font-weight: 700; text-decoration: none; }', '', $partOf( 'footer' ) ). $formCss ) !== 1
	&& str_contains( $partOf( 'footer' ), '.footer-legal-pages a[aria-current] { font-weight: 700; text-decoration: none; }' ) === true
	&& str_contains( basisBody( array_filter( basisRules( $partOf( 'section' ) ), static fn( array $rule ): bool => $rule['selector'] === '.section-title' ), '.section-title' ), 'font-family: var(--brand-font-title); font-size: var(--section-title-size); font-weight: var(--section-title-weight);' ) === true
	&& $weightOf( 'section', 'section-title.weight' ) === 'var(--page-weight-title)' && $weightOf( 'section', 'section-subtitle.weight' ) === 'var(--page-weight-text)' && $weightOf( 'header', 'header-nav.weight' ) === 'var(--page-weight-text)'
	&& str_contains( basisBody( basisRules( $partOf( 'section' ) ), '.section-subtitle' ), 'font-weight: var(--section-subtitle-weight);' ) === true && str_contains( basisBody( basisRules( $partOf( 'header' ) ), '.header-nav a' ), 'font-weight: var(--header-nav-weight);' ) === true );
// the header that stays lets go in the preview of the workbench: the mark that previewFrame() writes on the page, a rule after the one that makes it stay
$headerSelectors = array_column( basisRules( $partOf( 'header' ) ), 'selector' );
$looseAt = array_search( '[data-nino-preview="loose"] .header-wrap--sticky', $headerSelectors, true );
check( 'the sticky header is static under the mark the preview of the workbench sets on its page, by a rule that stands after the one that sticks it - and nothing else of the part reads the mark'
	, $looseAt !== false && $looseAt > array_search( '.header-wrap--sticky', $headerSelectors, true ) && trim( basisBody( basisRules( $partOf( 'header' ) ), '[data-nino-preview="loose"] .header-wrap--sticky' ) ) === 'position: static;'
	&& substr_count( $partOf( 'header' ), 'data-nino-preview' ) === 1 );
// the alignment of the menu is read by one rule only: the list of the menu from 768 px with the room for ::details-content, not the list that is never folded (collapse-never, under 768 px as well) and not the base rule of the list
$alignReaders = array_values( array_filter( basisRules( $partOf( 'header' ) ), static fn( array $rule ): bool => str_contains( $rule['body'], 'var(--header-nav-align)' ) ) );
check( 'the token header-nav.align is read by the one rule of the list of the menu that stands from 768 px with ::details-content, as the value of justify-content - no other rule of the part reads it'
	, count( $alignReaders ) === 1 && $alignReaders[0]['at'] === '@media (min-width: 768px) @supports selector( ::details-content )'
	&& $alignReaders[0]['selector'] === '.header-nav:not( .header-nav--collapse-always ) .header-nav-list' && str_contains( $alignReaders[0]['body'], ' justify-content: var(--header-nav-align);' ) === true );
// the part of the footer speaks of the legal pages by their own class: a rule for the lists and links below .footer-legal would reach the list of the language switch as well, with a higher weight than the one-class rules of its own part
$reaching = array_filter( basisRules( $partOf( 'footer' ) ), static fn( array $rule ): bool => preg_match( '/\.footer-legal\s+(?:ul|a|li|span)\b/', $rule['selector'] ) === 1 );
check( 'no rule of the footer part reaches a list, a link or a span below the line of the law by the element: the legal pages have a class of their own, and the language switch keeps its own part', $reaching === [] && array_filter( basisRules( $partOf( 'footer' ) ), static fn( array $rule ): bool => str_contains( $rule['selector'], '.footer-legal-pages' ) === true ) !== [] );
// the tokens of basis are the ones the group.php files hold, a hundred and nine of them: a custom property, a kind and the default the kernel reports from the part, each
$rows = [];

foreach( $read['groups'] as $declared )
	foreach( $declared['tokens'] as $tokenKey => $tokenOf )
		$rows[] = '| `'. $tokenKey. '` | `'. $tokenOf['token']. '` | '. ( $tokenOf['kind'] ?? '' ). ' | `'. ( $tokenOf['default'] ?? '' ). '` |';

check( 'the groups hold '. count( $rows ). ' tokens of basis, each with a custom property, a kind of space, text, length, number, choice, colour, font or gradient and a default',
	count( $rows ) === 109 && count( array_filter( $rows, static fn( string $row ): bool => preg_match( '/^\| `[a-z-]+\.[a-z-]+` \| `--[a-z-]+` \| (?:space|text|length|number|choice|colour|font|gradient) \| `[^`]+` \|$/', $row ) === 1 ) ) === 109 );

// the tokens that carry the size, the weight, the case, the spacing and the lines of the writing and of the controls: each with its kind, a number with its bounds, a choice with its options.
// What the default is, is the part's to say (that it is set in the part, the check of every group holds); the heights of a button and of the button of the menu are targets, held to 24 px
// (WCAG 2.2 SC 2.5.8) by the default of the token that the rule of the target reads as its height
$baseTokens = [
	'button.size-s' => 'text', 'button.size-l' => 'text',
	'button.height' => 'length', 'button.height-s' => 'length', 'button.height-l' => 'length',
	'button.space-inline' => 'space', 'button.line' => 'length', 'button.weight' => 'number',
	'button.transform' => 'choice', 'button.tracking' => 'length', 'button-group.gap' => 'space',
	'section-title.size-s' => 'text', 'section-title.size' => 'text', 'section-title.size-l' => 'text',
	'section-title.size-xl' => 'text', 'section-title.weight' => 'number', 'section-title.leading' => 'number',
	'section-title.transform' => 'choice', 'section-title.tracking' => 'length', 'section-title.colour' => 'colour', 'section-title.rule' => 'length',
	'section-subtitle.size' => 'text', 'section-subtitle.weight' => 'number', 'section-subtitle.transform' => 'choice',
	'section-subtitle.tracking' => 'length', 'section-subtitle.colour' => 'colour',
	'section-row.narrow' => 'length', 'section-row.wide' => 'length', 'section-col.line' => 'length',
	'text.size-s' => 'text', 'text.size-l' => 'text', 'text.measure' => 'length',
	'image.caption-size' => 'text', 'header-wrap.line' => 'length', 'header-logo.size' => 'text',
	'header-nav.size' => 'text', 'header-nav.weight' => 'number', 'header-nav.transform' => 'choice', 'header-nav.tracking' => 'length',
	'header-nav.align' => 'choice', 'header-nav.font' => 'font', 'header-nav.toggle' => 'length', 'header-nav.radius' => 'length', 'header-actions.display' => 'choice', 'header-actions.gap' => 'space',
	'footer-wrap.size' => 'text', 'footer-logo.height' => 'length',
	'accordion.line' => 'length', 'accordion-item.size' => 'text', 'accordion-item.weight' => 'number', 'accordion-item.marker' => 'choice',
];
// the token of a target => the group, the rule that sizes the target and what it sizes with the token
$baseTargets = [ 'button.height' => [ 'button', '.button', 'min-height' ], 'button.height-s' => [ 'button', '.button--size-s', 'min-height' ], 'button.height-l' => [ 'button', '.button--size-l', 'min-height' ],
	'header-nav.toggle' => [ 'header', '.header-nav-toggle', 'height' ] ];
$baseSeen = [];
$baseProblems = [];

foreach( $read['groups'] as $declared )
	foreach( $declared['tokens'] as $tokenKey => $tokenOf )
		if( isset( $baseTokens[$tokenKey] ) === true ) {

			$baseSeen[] = $tokenKey;
			$baseKind = $baseTokens[$tokenKey];

			if( $tokenOf['kind'] !== $baseKind )
				$baseProblems[] = $tokenKey. ' is '. $tokenOf['kind']. ' '. ( $tokenOf['default'] ?? '' );

			if( $baseKind === 'number' && ( ( $tokenOf['min'] ?? null ) === null || ( $tokenOf['max'] ?? null ) === null || ( $tokenOf['step'] ?? null ) === null ) )
				$baseProblems[] = $tokenKey. ' has no min, max and step';

			if( $baseKind === 'choice' && array_keys( $tokenOf['options'] ?? [] ) !== ( [ 'header-actions.display' => [ 'flex', 'none' ], 'header-nav.align' => [ 'flex-start', 'center', 'flex-end' ], 'accordion-item.marker' => [ 'plus', 'chevron', 'none' ] ][$tokenKey] ?? [ 'none', 'uppercase' ] ) )
				$baseProblems[] = $tokenKey. ' has not its options';

			if( isset( $baseTargets[$tokenKey] ) === true ) {

				[ $targetGroup, $targetRule, $targetSide ] = $baseTargets[$tokenKey];

				if( ( basisDeclared( basisRules( $partOf( $targetGroup ) ), $targetRule )[$targetSide] ?? '' ) !== 'var('. $tokenOf['token']. ')' || basisPx( (string) ( $tokenOf['default'] ?? '' ) ) < 24 )
					$baseProblems[] = $tokenKey. ' is no target of 24 px by the '. $targetSide. ' of '. $targetRule;
			}
		}

check( 'the '. count( $baseTokens ). ' tokens of the size, the weight, the case, the spacing and the lines are declared with their kind, and the heights of a button and of the button of the menu are targets of 24 px or more'. ( $baseProblems === [] ? '' : ' - '. implode( ', ', $baseProblems ) ),
	count( $baseSeen ) === count( $baseTokens ) && $baseProblems === [] && count( $baseTokens ) === 51 );

// the four letter spacings may be negative and no other token may; a spacing of -0.02em is a value they take, a share of the default or a rounding with a minus is not
$signed = [];

foreach( $read['groups'] as $declared )
	foreach( $declared['tokens'] as $tokenKey => $tokenOf )
		if( ( $tokenOf['signed'] ?? false ) === true )
			$signed[] = $tokenKey;

sort( $signed );
$tracking = $read['groups']['section']['tokens']['section-title.tracking'];
check( 'the letter spacing of the button, the title, the subtitle and the navigation say signed, no other token does, and -0.02em is a value of them - -5% and a minus on a radius are not',
	$signed === [ 'button.tracking', 'header-nav.tracking', 'section-subtitle.tracking', 'section-title.tracking' ] && \Nino\Components::validValue( $tracking, '-0.02em' ) === true && \Nino\Components::written( $tracking, '-0.02em' ) === '-0.02em'
	&& \Nino\Components::validValue( $tracking, '-5%' ) === false && \Nino\Components::validValue( $read['groups']['section']['tokens']['section-col.radius'], '-0.02em' ) === false );


// the leading of a title is a number from 0.8 to 2.4 in steps of a twentieth, every weight one from 100 to 900 in steps of a hundred
$numbers = [];

foreach( $read['groups'] as $declared )
	foreach( $declared['tokens'] as $tokenKey => $tokenOf )
		if( $tokenOf['kind'] === 'number' )
			$numbers[$tokenKey] = $tokenOf;

$leading = $numbers['section-title.leading'] ?? [];
$stroke = $numbers['icon.stroke'] ?? [];
$weights = array_diff_key( $numbers, [ 'section-title.leading' => 1, 'icon.stroke' => 1, 'section-col.shadow' => 1, 'section-wrap.rule' => 1, 'text.columns' => 1, 'collection-list.columns' => 1, 'footer-logo.grayscale' => 1, 'footer-logo.opacity' => 1, 'header-wrap.shadow' => 1, 'image.grayscale' => 1 ] );
check( 'the leading of a title is a number from 0.8 to 2.4 in steps of 0.05, the stroke of an icon one from 0.5 to 3 in steps of 0.25, and the '. count( $weights ). ' weights are numbers from 100 to 900 in steps of 100',
	( $leading['min'] ?? null ) === 0.8 && ( $leading['max'] ?? null ) === 2.4 && ( $leading['step'] ?? null ) === 0.05
	&& \Nino\Components::validValue( $leading, '1.2' ) === true && \Nino\Components::validValue( $leading, '2.5' ) === false && \Nino\Components::validValue( $leading, '1.22' ) === false
	&& ( $stroke['min'] ?? null ) === 0.5 && ( $stroke['max'] ?? null ) === 3 && ( $stroke['step'] ?? null ) === 0.25
	&& \Nino\Components::validValue( $stroke, '1.75' ) === true && \Nino\Components::validValue( $stroke, '3.25' ) === false && \Nino\Components::validValue( $stroke, '1.6' ) === false
	&& count( $weights ) === 5 && array_filter( $weights, static fn( array $weight ): bool => $weight['min'] !== 100 || $weight['max'] !== 900 || $weight['step'] !== 100 ) === [] );

// the six tokens of the style of a title and a subtitle, of the shadow of a column, of the rule above a section and of the columns of a text: each with its kind, its grid and its default, and the rule of the part that reads it -
// the default draws what the part drew before the token, so that a page that sets none is drawn as it was
$styleTokens = [ 'section-title.style' => 'section-title', 'section-subtitle.style' => 'section-subtitle' ];
$styleBad = [];

foreach( $styleTokens as $styleKey => $styleSelector ) {

	$styleToken = $read['groups']['section']['tokens'][$styleKey] ?? [];

	if( ( $styleToken['kind'] ?? '' ) !== 'choice' || array_keys( $styleToken['options'] ?? [] ) !== [ 'normal', 'italic' ] || ( $styleToken['default'] ?? '' ) !== 'normal'
		|| basisDeclared( basisRules( $partOf( 'section' ) ), '.'. $styleSelector )['font-style'] !== 'var('. ( $styleToken['token'] ?? '' ). ')' )
		$styleBad[] = $styleKey;
}

$shadow = $read['groups']['section']['tokens']['section-col.shadow'] ?? [];
$rule = $read['groups']['section']['tokens']['section-wrap.rule'] ?? [];
$ruleColour = $read['groups']['section']['tokens']['section-wrap.rule-colour'] ?? [];
$columns = $read['groups']['text']['tokens']['text.columns'] ?? [];
$sectionRules = basisRules( $partOf( 'section' ) );
$columnRule = basisDeclared( $sectionRules, '.section-col' );
$wrapRule = basisDeclared( $sectionRules, '.section-wrap' );
$textRules = basisRules( $partOf( 'text' ) );
$textColumns = basisDeclared( $textRules, '.text', '@media (min-width: 768px)' );
$countRules = array_filter( $textRules, static fn( array $rule ): bool => str_contains( $rule['body'], 'column-count' ) === true );
check( 'a title and a subtitle say a font style of normal or italic, a choice that the rule of each reads, normal where none is set',
	$styleBad === [] );
check( 'the shadow of a column is a number from 0 to 1 in steps of a twentieth, 0 where none is set, and the rule of the column works the offset, the blur and the strength of the shadow and its radius out of it',
	( $shadow['kind'] ?? '' ) === 'number' && ( $shadow['min'] ?? null ) === 0 && ( $shadow['max'] ?? null ) === 1 && ( $shadow['step'] ?? null ) === 0.05 && ( $shadow['default'] ?? '' ) === '0'
	&& substr_count( $columnRule['box-shadow'] ?? '', 'var(--section-col-shadow)' ) === 3 && preg_match( '/^calc\(var\(--section-col-radius\)\*min\(1,var\(--section-col-shadow\)\*\d+\)\)$/', $columnRule['border-radius'] ?? '' ) === 1 );
check( 'the rule above a section is a number from 0 to 8 in steps of one, 0 where none is set, and its colour a colour of the brand; the border above the section is the line of the page times the number, in that colour',
	( $rule['kind'] ?? '' ) === 'number' && ( $rule['min'] ?? null ) === 0 && ( $rule['max'] ?? null ) === 8 && ( $rule['step'] ?? null ) === 1 && ( $rule['default'] ?? '' ) === '0'
	&& ( $ruleColour['kind'] ?? '' ) === 'colour' && ( $ruleColour['default'] ?? '' ) === 'var(--brand-line)'
	&& preg_match( '/^calc\(var\(--page-line\)\*var\(--section-wrap-rule\)\)solidvar\(--section-wrap-rule-colour\)$/', $wrapRule['border-top'] ?? '' ) === 1 );
check( 'the columns of a text are a number from 0 to 2 in steps of one, 0 where none is set (0 is no column count: a box with one, 1 too, prints on fewer sheets), and the one rule of the part that sets a column count reads it, from 768 px up',
	( $columns['kind'] ?? '' ) === 'number' && ( $columns['min'] ?? null ) === 0 && ( $columns['max'] ?? null ) === 2 && ( $columns['step'] ?? null ) === 1 && ( $columns['default'] ?? '' ) === '0'
	&& count( $countRules ) === 1 && ( $textColumns['column-count'] ?? '' ) === 'var(--text-columns)' && isset( $textColumns['column-gap'] ) === true );

// the tokens of the fill and the writing of a button, of the stacking of a group of buttons, of the legal line and the menu of a footer, of the picture of a footer and of an image, of the line above a footer and of the shadow of a header:
// each with its kind, its grid and its default, the rule of the part that reads it, and, where a filter or a query is the way it is read, the gate after the rule it overrides
$tokenAt = static fn( string $group, string $key ): array => $read['groups'][$group]['tokens'][$key] ?? [];
$readers = static fn( string $group, string $token ): array => array_values( array_filter( basisRules( $partOf( $group ) ), static fn( array $rule ): bool => $rule['selector'] !== ':root' && str_contains( $rule['body'], 'var('. $token. ')' ) ) );
$placeOf = static function( string $group, string $selector, string $at = '' ) use ( $partOf ): int {

	$flat = static fn( string $text ): string => (string) preg_replace( '/\s+/', '', $text );

	foreach( basisRules( $partOf( $group ) ) as $place => $rule )
		if( $flat( $rule['selector'] ) === $flat( $selector ) && $flat( $rule['at'] ) === $flat( $at ) )
			return $place;

	return -1;
};
$choiceOf = static fn( array $token, array $words, string $default ): bool => ( $token['kind'] ?? '' ) === 'choice' && array_keys( $token['options'] ?? [] ) === $words && ( $token['default'] ?? '' ) === $default;
$numberOf = static fn( array $token, float $min, float $max, string $default ): bool => ( $token['kind'] ?? '' ) === 'number' && ( $token['min'] ?? null ) == $min && ( $token['max'] ?? null ) == $max && ( $token['step'] ?? null ) == 0.05 && ( $token['default'] ?? '' ) === $default;
$buttonRule = basisDeclared( basisRules( $partOf( 'button' ) ), '.button' );
$grounded = \Nino\Components::groundedRule( $appData );
$buttonFill = $tokenAt( 'button', 'button.fill' );
$buttonText = $tokenAt( 'button', 'button.text' );
$buttonGradient = $tokenAt( 'button', 'button.gradient' );
check( 'the fill and the writing of a button are colours of the brand, read by the rule of the button itself - its line and its fill, its writing - and by no rule of a tone, each tone says its own line, and the kernel sets them under every ground',
	( $buttonFill['kind'] ?? '' ) === 'colour' && ( $buttonFill['default'] ?? '' ) === 'var(--brand-accent)' && ( $buttonText['kind'] ?? '' ) === 'colour' && ( $buttonText['default'] ?? '' ) === 'var(--brand-on-accent)'
	&& str_contains( $buttonRule['border'] ?? '', 'var(--button-fill)' ) === true && ( $buttonRule['background-color'] ?? '' ) === 'var(--button-fill)' && ( $buttonRule['color'] ?? '' ) === 'var('. $buttonGradient['token']. '-on,var(--button-text))'
	&& array_column( $readers( 'button', '--button-fill' ), 'selector' ) === [ '.button' ] && array_column( $readers( 'button', '--button-text' ), 'selector' ) === [ '.button' ]
	&& ( $tones = array_filter( basisRules( $partOf( 'button' ) ), static fn( array $rule ): bool => $rule['at'] === '' && preg_match( '/^\.button--tone-[a-z]+$/', $rule['selector'] ) === 1 ) ) !== []
	&& array_filter( $tones, static fn( array $rule ): bool => isset( basisDeclared( [ $rule ], $rule['selector'] )['border-color'] ) === false ) === []
	&& str_contains( $grounded, '--button-fill: var(--brand-accent);' ) === true && str_contains( $grounded, '--button-text: var(--brand-on-accent);' ) === true );
// the gradient of a button: the token is a gradient that is none until a theme says one; the rule of the button alone reads it, as the image of its fill, and stands before the rule of paper, which takes every image away;
// the tones paint their own flat fill, so one rule after the rule of the button takes the image from every class that carries a tone (the first weight writes none), and no rule of a tone sets an image of its own
$printAt = $placeOf( 'button', '.button', '@media print' );
$toneAll = array_values( array_filter( basisRules( $partOf( 'button' ) ), static fn( array $rule ): bool => $rule['at'] === '' && str_contains( $rule['selector'], '[class*=' ) === true ) );
$toneMark = count( $toneAll ) === 1 && preg_match( '/^\.button:where\( \[class\*="([^"]+)"\] \)$/', $toneAll[0]['selector'], $toneFound ) === 1 ? $toneFound[1] : '';
$toneWords = array_values( array_diff( ( include $basisDir. '/components/button/component.php' )['attributes']['tone']['options'], [ 'primary' ] ) );
// every rule of the button outside paper that reads the token or paints an image, wherever it stands: paper comes after each of them, and so does the rule of the tones
$imagePlaces = array_keys( array_filter( basisRules( $partOf( 'button' ) ), static fn( array $rule ): bool => $rule['at'] === '' && preg_match( '/^\.button(?::[a-z-]+)?$/', $rule['selector'] ) === 1
	&& ( str_contains( $rule['body'], 'var('. ( $buttonGradient['token'] ?? '-' ). ')' ) || isset( basisDeclared( [ $rule ], $rule['selector'] )['background-image'] ) || isset( basisDeclared( [ $rule ], $rule['selector'] )['background'] ) ) ) );
check( 'the token of the gradient of a button is a gradient that is none by default, read by the rule of the button only, which stands before the rule of paper',
	( $buttonGradient['kind'] ?? '' ) === 'gradient' && ( $buttonGradient['default'] ?? '' ) === 'none' && ( $buttonRule['background-image'] ?? '' ) === 'var('. ( $buttonGradient['token'] ?? '' ). ')'
	&& array_column( $readers( 'button', $buttonGradient['token'] ?? '' ), 'selector' ) === [ '.button' ] && $printAt > $placeOf( 'button', '.button' ) && $placeOf( 'button', '.button' ) >= 0
	&& $imagePlaces !== [] && max( $imagePlaces ) < $printAt );
check( 'every class of a tone but the first is met by the one rule that takes the image away: it stands after the rule of the button, says none, and no rule of a tone sets an image',
	$toneMark !== '' && $toneWords !== [] && array_filter( $toneWords, static fn( string $word ): bool => str_contains( 'button--tone-'. $word, $toneMark ) === false ) === []
	&& basisDeclared( [ $toneAll[0] ], $toneAll[0]['selector'] )['background-image'] === 'none' && $placeOf( 'button', $toneAll[0]['selector'] ) > $placeOf( 'button', '.button' ) && $imagePlaces !== [] && $placeOf( 'button', $toneAll[0]['selector'] ) > max( $imagePlaces )
	&& array_filter( basisRules( $partOf( 'button' ) ), static fn( array $rule ): bool => $rule['at'] === '' && preg_match( '/^a?\.button--tone-[a-z]+(?::[a-z-]+)?$/', $rule['selector'] ) === 1 && ( isset( basisDeclared( [ $rule ], $rule['selector'] )['background-image'] ) || isset( basisDeclared( [ $rule ], $rule['selector'] )['background'] ) ) ) === []
	&& array_filter( basisRules( $partOf( 'button' ) ), static fn( array $rule ): bool => $rule['at'] === '' && preg_match( '/^a?\.button--tone-[a-z]+(?::[a-z-]+)?$/', $rule['selector'] ) === 1 && str_contains( $rule['body'], 'var(--button-gradient' ) ) === [] );
$groupRule = basisDeclared( basisRules( $partOf( 'button' ) ), '.button-group' );
check( 'a group of buttons says its direction, its distribution and its width in choices that the rule of the group reads as css values, and the align of the call stands after that rule, which it wins over',
	$choiceOf( $tokenAt( 'button', 'button-group.direction' ), [ 'row', 'column' ], 'row' ) === true && $choiceOf( $tokenAt( 'button', 'button-group.justify' ), [ 'flex-start', 'space-between' ], 'flex-start' ) === true
	&& $choiceOf( $tokenAt( 'button', 'button-group.width' ), [ 'auto', 'stretch' ], 'auto' ) === true
	&& ( $groupRule['flex-direction'] ?? '' ) === 'var(--button-group-direction)' && ( $groupRule['justify-content'] ?? '' ) === 'var(--button-group-justify)' && ( $groupRule['align-self'] ?? '' ) === 'var(--button-group-width)'
	&& array_column( $readers( 'button', '--button-group-direction' ), 'selector' ) === [ '.button-group' ] && array_column( $readers( 'button', '--button-group-justify' ), 'selector' ) === [ '.button-group' ]
	&& array_column( $readers( 'button', '--button-group-width' ), 'selector' ) === [ '.button-group' ] && $placeOf( 'button', '.button-group' ) >= 0 && $placeOf( 'button', '.button-group' ) < $placeOf( 'button', '.button-group--align-center' ) && $placeOf( 'button', '.button-group' ) < $placeOf( 'button', '.button-group--align-end' ) );
$legalRule = basisDeclared( basisRules( $partOf( 'footer' ) ), '.footer-legal' );
$legalGate = '@container style( --footer-legal-direction: column )';
check( 'the legal line of a footer is a choice of a row and a column, read as a css value by its own rule; stacked, its children - the text, the copyright, the pages - are centred by a style query that stands after the rule of the copyright',
	$choiceOf( $tokenAt( 'footer', 'footer-legal.direction' ), [ 'row', 'column' ], 'row' ) === true && ( $legalRule['flex-direction'] ?? '' ) === 'var(--footer-legal-direction)'
	&& isset( basisDeclared( basisRules( $partOf( 'footer' ) ), '.footer-legal > *', $legalGate )['text-align'] ) === true && isset( basisDeclared( basisRules( $partOf( 'footer' ) ), '.footer-legal-copyright', $legalGate )['margin-inline-end'] ) === true
	&& isset( basisDeclared( basisRules( $partOf( 'footer' ) ), '.footer-legal-pages', $legalGate )['justify-content'] ) === true
	&& $placeOf( 'footer', '.footer-legal-copyright' ) >= 0 && $placeOf( 'footer', '.footer-legal-copyright' ) < $placeOf( 'footer', '.footer-legal-copyright', $legalGate ) );
check( 'the list of the menu of a footer is a choice of a row and a column, read as a css value by the rule of the list',
	$choiceOf( $tokenAt( 'footer', 'footer-nav.direction' ), [ 'row', 'column' ], 'row' ) === true && ( basisDeclared( basisRules( $partOf( 'footer' ) ), '.footer-nav-list' )['flex-direction'] ?? '' ) === 'var(--footer-nav-direction)' );
$logoGate = '@container not style( --footer-logo-grayscale: 0 )';
check( 'the logo of a footer is greyed by a number from 0 to 1 and veiled by one from .5 to 1, both in steps of a twentieth, no grey and no veil where none is set; the filter is read in a gate that is shut at 0, on the picture, after the rule of the picture, and by no rule outside it',
	$numberOf( $tokenAt( 'footer', 'footer-logo.grayscale' ), 0, 1, '0' ) === true && $numberOf( $tokenAt( 'footer', 'footer-logo.opacity' ), 0.5, 1, '1' ) === true
	&& ( basisDeclared( basisRules( $partOf( 'footer' ) ), '.footer-logo' )['opacity'] ?? '' ) === 'var(--footer-logo-opacity)'
	&& ( basisDeclared( basisRules( $partOf( 'footer' ) ), '.footer-logo img', $logoGate )['filter'] ?? '' ) === 'grayscale(var(--footer-logo-grayscale))'
	&& array_column( $readers( 'footer', '--footer-logo-grayscale' ), 'at' ) === [ $logoGate ] && $placeOf( 'footer', '.footer-logo img' ) >= 0 && $placeOf( 'footer', '.footer-logo img' ) < $placeOf( 'footer', '.footer-logo img', $logoGate ) );
$lineToken = $tokenAt( 'footer', 'footer-wrap.line' );
check( 'the line above a footer is a length that is the line of the page where none is set, read by the top border of the footer and by no other rule - the line of the legal line keeps the line of the page',
	( $lineToken['kind'] ?? '' ) === 'length' && ( $lineToken['default'] ?? '' ) === 'var(--page-line)' && str_starts_with( basisDeclared( basisRules( $partOf( 'footer' ) ), '.footer-wrap' )['border-top'] ?? '', 'var(--footer-wrap-line)' ) === true
	&& array_column( $readers( 'footer', '--footer-wrap-line' ), 'selector' ) === [ '.footer-wrap' ] && str_starts_with( $legalRule['border-top'] ?? '', 'var(--page-line)' ) === true );
$headerShadow = $tokenAt( 'header', 'header-wrap.shadow' );
$shadowOf = basisDeclared( basisRules( $partOf( 'header' ) ), '.header-wrap' )['box-shadow'] ?? '';
check( 'the shadow of a header is a number from 0 to 1 in steps of a twentieth, 0 where none is set; the offset, the blur and the strength of the shadow are each worked out with it, so that a shadow of 0 is none at all',
	$numberOf( $headerShadow, 0, 1, '0' ) === true && substr_count( $shadowOf, 'var(--header-wrap-shadow)' ) === 3 && str_contains( $shadowOf, 'var(--page-space-1)*var(--header-wrap-shadow)' ) === true
	&& str_contains( $shadowOf, 'var(--page-space-3)*var(--header-wrap-shadow)' ) === true && preg_match( '/color-mix\(insrgb,var\(--brand-ink\)calc\(var\(--header-wrap-shadow\)\*[0-9.]+%\),transparent\)/', $shadowOf ) === 1 );
$imageGate = '@container not style( --image-grayscale: 0 )';
check( 'an image is greyed by a number from 0 to 1 in steps of a twentieth, no grey where none is set; the filter, its transition and the colour at the pointer are read in a gate that is shut at 0, on the child of the component, and by no rule outside it',
	$numberOf( $tokenAt( 'image', 'image.grayscale' ), 0, 1, '0' ) === true && ( basisDeclared( basisRules( $imageCss ), '.image > *', $imageGate )['filter'] ?? '' ) === 'grayscale(var(--image-grayscale))'
	&& str_starts_with( basisDeclared( basisRules( $imageCss ), '.image > *', $imageGate )['transition'] ?? '', 'filter' ) === true && str_contains( basisDeclared( basisRules( $imageCss ), '.image > *', $imageGate )['transition'] ?? '', 'var(--page-' ) === true
	&& ( basisDeclared( basisRules( $imageCss ), '.image:hover > *', $imageGate )['filter'] ?? 'var(' ) !== '' && str_contains( basisDeclared( basisRules( $imageCss ), '.image:hover > *', $imageGate )['filter'] ?? 'var(', 'var(' ) === false
	&& array_column( $readers( 'image', '--image-grayscale' ), 'at' ) === [ $imageGate ] && $placeOf( 'image', '.image img' ) >= 0 && $placeOf( 'image', '.image img' ) < $placeOf( 'image', '.image > *', $imageGate ) );

// every token of a group is read by a rule of its part that is no :root rule, and only the rule of the roles sets one below :root: the colours of a title and of a subtitle, said where a ground stands
$unread = [];
$setBelow = [];

foreach( $read['groups'] as $groupName => $declared ) {

	$rules = basisRules( $partOf( $groupName ) );
	$reads = implode( ' ', array_column( array_filter( $rules, static fn( array $rule ): bool => $rule['selector'] !== ':root' ), 'body' ) );

	foreach( $declared['tokens'] as $tokenKey => $tokenOf ) {

		if( str_contains( $reads, 'var('. $tokenOf['token']. ')' ) === false )
			$unread[] = $tokenKey;

		foreach( $rules as $rule )
			if( $rule['selector'] !== ':root' && preg_match( '/(?<![\w-])'. preg_quote( $tokenOf['token'], '/' ). '\s*:/', $rule['body'] ) === 1 )
				$setBelow[] = $tokenKey. ' in '. $rule['selector'];
	}
}

check( 'a rule of a part reads each of the '. count( $rows ). ' tokens, and none is set below :root'. ( $unread === [] ? '' : ' - unread: '. implode( ', ', $unread ) ). ( $setBelow === [] ? '' : ' - set below :root: '. implode( ', ', $setBelow ) ),
	$unread === [] && $setBelow === [] );
$bleedRule = array_values( array_filter( basisRules( $nino ), static fn( array $rule ): bool => str_contains( $rule['body'], '--page-bleed' ) ) );
$bleedWhole = ':where( [class$="--bleed"], [class*="--bleed "] ) > :first-child';
check( 'bleed is a name of the page and is for the first child only: the reset sets --page-bleed to 1 there, whole word, and to 0 on everything inside it, and nothing else sets it; the figure of a picture works its corner out of it, with 0 where it is not set, and the picture reads that'
	, count( $bleedRule ) === 2 && $bleedRule[0]['selector'] === $bleedWhole. ' *' && trim( $bleedRule[0]['body'] ) === '--page-bleed: 0;' && $bleedRule[1]['selector'] === $bleedWhole && trim( $bleedRule[1]['body'] ) === '--page-bleed: 1;'
	&& substr_count( $partOf( 'section' ). $partOf( 'text' ). $partOf( 'button' ). $partOf( 'header' ). $partOf( 'footer' ), '--page-bleed:' ) === 0
	&& str_contains( basisBody( array_filter( basisRules( $imageCss ), static fn( array $rule ): bool => $rule['selector'] === '.image' ), '.image' ), '--image--corner: calc( var(--image-radius) * ( 1 - var(--page-bleed, 0) ) );' ) === true
	&& str_contains( basisBody( array_filter( basisRules( $imageCss ), static fn( array $rule ): bool => $rule['selector'] === '.image img' ), '.image img' ), 'border-radius: var(--image--corner);' ) === true );

// the contract of the grounds: what the register writes is what the reset meets - the word whole, and what each word does to the roles
$rules = basisRules( $resetLayer );
$grounds = $schemas['section-wrap']['attributes']['ground']['options'];
$meets = [];

foreach( [ 'section-wrap', 'section-col' ] as $name )
	foreach( array_diff( $schemas[$name]['attributes']['ground']['options'], [ 'none' ] ) as $ground ) {

		$written = basisFirstClass( basisDraw( $appData, basisCall( $name, $schemas[$name], ' ground="'. $ground. '"' ) ) );

		if( $ground !== $schemas[$name]['attributes']['ground']['default'] && str_contains( $written, '--ground-'. $ground ) === false )
			$meets[] = $name. ' '. $ground;
	}

$whole = static fn( string $word ): string => '[class$="--ground-'. $word. '"], [class*="--ground-'. $word. ' "]';
$ofRoles = static fn( string $selector ): string => basisBody( array_filter( $rules, static fn( array $rule ): bool => $rule['at'] === '@layer nino.reset' && $rule['selector'] === ':where( '. $selector. ' )' ), ':where', '@layer nino.reset' );

foreach( $grounds as $ground )
	if( $ofRoles( $whole( $ground ) ) === '' && in_array( $ground, [ 'base', 'dark' ], true ) === false )
		$meets[] = 'no rule for '. $ground;

$palette = [ 'ground', 'ink', 'ink-quiet', 'line', 'accent', 'on-accent', 'second', 'on-second' ];
$page = $ofRoles( implode( ', ', array_map( $whole, [ 'base', 'alt', 'tint', 'dark' ] ) ). ', [class*="--ground-"]:has( > [class$="-wrap-image"] )' );

foreach( $palette as $role )
	if( str_contains( $page, '--brand-'. $role. ': var(--brand-'. $role. '-base);' ) === false )
		$meets[] = 'base does not set '. $role;

if( str_contains( $page, 'color-scheme: var(--brand-scheme);' ) === false )
	$meets[] = 'base does not set the mode';

$meets = array_merge( $meets,
	str_contains( $ofRoles( $whole( 'alt' ) ), '--brand-ground: var(--brand-ground-alt);' ) === true ? [] : [ 'alt does not change the ground' ],
	str_contains( $ofRoles( $whole( 'tint' ) ), '--brand-ground: var(--brand-ground-tint);' ) === true ? [] : [ 'tint does not change the ground' ],
	$ofRoles( $whole( 'dark' ). ', [class*="--ground-"]:has( > [class$="-wrap-image"] )' ) === 'color-scheme: dark;' ? [] : [ 'dark does not turn the mode' ],
	array_filter( [ '--brand-ground: var(--brand-color-1);', '--brand-ink: var(--brand-on-color-1);', '--brand-accent: var(--brand-on-color-1);', '--brand-on-accent: var(--brand-color-1);', '--brand-second: var(--brand-color-2,', '--brand-on-second: var(--brand-on-color-2,' ], static fn( string $line ): bool => str_contains( $ofRoles( $whole( 'primary' ) ), $line ) === false ),
	str_contains( $ofRoles( implode( ', ', array_map( $whole, [ 'base', 'alt', 'tint', 'dark', 'primary' ] ) ) ), 'background-color: var(--brand-ground); color: var(--brand-ink);' ) === true ? [] : [ 'a ground does not paint itself' ] );
// where light-dark() is not known the dark ground writes its ground and its ink out, as colours of a dark page: the ground darker than the ink, the ink 4.5 : 1 on it
$fallback = basisResolve( $rules, 'x x--ground-dark', '', '@layer nino.reset @supports not ( color: light-dark( #000, #fff ) )' );
check( 'the ground of a section and of a column is the class <name>--ground-<word>; Nino.css names the roles for each word, whole, for every ground the register knows and a component offers: base the palette, alt and tint the ground, primary the colour of the brand, dark the mode, and a ground paints itself; dark is written out where light-dark() is not known, in a dark ground and an ink that reads on it'
	. ( $meets === [] ? '' : ' - '. implode( '; ', $meets ) ), $meets === [] && $grounds === array_values( array_diff( \Nino\Components::GROUNDS, [ 'none' ] ) )
	&& basisLegible( $fallback['--brand-ink'] ?? null, $fallback['--brand-ground'] ?? null ) && basisContrast( basisHex( $fallback['--brand-ground'] ) ?? [], [ 0, 0, 0 ] ) < basisContrast( basisHex( $fallback['--brand-ink'] ) ?? [], [ 0, 0, 0 ] )
	&& preg_match( '/\[class\*="--ground-[a-z]+"\]/', $resetLayer ) !== 1 );
// every component that offers a ground offers every ground the register knows - none apart, which only a column that sits on the ground of its row says - and names each in both languages
$groundGaps = [];

foreach( $schemas as $name => $schema )
	if( isset( $schema['attributes']['ground'] ) === true ) {

		$offered = $schema['attributes']['ground'];

		foreach( array_diff( \Nino\Components::GROUNDS, [ 'none' ], $offered['options'] ) as $word )
			$groundGaps[] = $name. ' offers no '. $word;

		foreach( $offered['options'] as $word )
			foreach( [ 'de_DE', 'en_US' ] as $locale )
				if( trim( (string) ( $offered['labels'][$word][$locale] ?? '' ) ) === '' )
					$groundGaps[] = $name. ' has no '. $locale. ' label for '. $word;
	}

check( 'every component with a ground offers every ground of the register, each with a label in both languages'. ( $groundGaps === [] ? '' : ' - '. implode( '; ', $groundGaps ) ), $groundGaps === [] && count( array_filter( $schemas, static fn( array $schema ): bool => isset( $schema['attributes']['ground'] ) ) ) === 4 );
check( 'no class of the old Nino.css has --ground- in it, so the selector meets only what the register writes', preg_match( '/\.nino-[a-z0-9-]*--ground-/', $nino ) !== 1 );

// a ground with a picture in it - the picture a wrap draws, a child <wrap>-image - is the dark page whatever the word is: the roles of the palette, the mode dark, the ground kept where alt and tint say it,
// and the line the quiet ink, for a wrap that says no ground too; none of it for a ground with no picture and for a child that is no picture
$shape = [];

foreach( [ 'section-wrap', 'header-wrap', 'footer-wrap' ] as $wrapName )
	foreach( [ '' => false, ' image="/template/page-basis/hero/background"' => true ] as $attributes => $with )
		if( ( preg_match( '/^<[a-z]+ class="[^"]*--ground-primary"><div class="([^"]*)">/', basisDraw( $appData, '['. $wrapName. ' ground="primary"'. $attributes. '][/'. $wrapName. ']' ), $drawn ) === 1 && $drawn[1] === $wrapName. '-image' ) !== $with )
			$shape[] = $wrapName. ( $with === true ? ' with' : ' without' ). ' a picture draws its child as '. ( $drawn[1] ?? 'none' );

$inDark = static fn( array $resolved, string $ground ): bool => ( $resolved['color-scheme'] ?? '' ) === 'dark' && ( $resolved['--brand-ground'] ?? '' ) === 'var(--brand-ground-'. $ground. ')'
	&& array_filter( [ 'ink', 'ink-quiet', 'accent', 'on-accent', 'second', 'on-second' ], static fn( string $role ): bool => ( $resolved['--brand-'. $role] ?? '' ) !== 'var(--brand-'. $role. '-base)' ) === [] && ( $resolved['--brand-line'] ?? '' ) === 'var(--brand-ink-quiet-base)';
$pictured = static fn( string $word ): array => basisResolve( $rules, 'x x--ground-'. $word, 'x-wrap-image' );
$bare = static fn( string $word ): array => basisResolve( $rules, 'x x--ground-'. $word );

foreach( [ 'base', 'alt', 'tint', 'primary', 'dark' ] as $word )
	if( $inDark( $pictured( $word ), in_array( $word, [ 'alt', 'tint' ], true ) === true ? $word : 'base' ) === false )
		$shape[] = $word. ' with a picture is not the dark page';

$primaryBare = $bare( 'primary' );
// where light-dark() is not known a ground with a picture writes every role out as a colour, the line the quiet ink, and each writing reads on what it stands on (4.5 : 1)
$noLightDark = '@layer nino.reset @supports not ( color: light-dark( #000, #fff ) )';
$writtenOut = basisResolve( $rules, 'x x--ground-primary', 'x-wrap-image', $noLightDark );
$writtenRead = array_keys( $writtenOut ) === [ '--brand-ground', '--brand-ink', '--brand-ink-quiet', '--brand-line', '--brand-accent', '--brand-on-accent', '--brand-second', '--brand-on-second' ]
	&& array_filter( $writtenOut, static fn( string $colour ): bool => basisHex( $colour ) === null ) === [] && $writtenOut['--brand-line'] === $writtenOut['--brand-ink-quiet']
	&& basisLegible( $writtenOut['--brand-ink'], $writtenOut['--brand-ground'] ) && basisLegible( $writtenOut['--brand-ink-quiet'], $writtenOut['--brand-ground'] ) && basisLegible( $writtenOut['--brand-accent'], $writtenOut['--brand-ground'] )
	&& basisLegible( $writtenOut['--brand-on-accent'], $writtenOut['--brand-accent'] ) && basisLegible( $writtenOut['--brand-on-second'], $writtenOut['--brand-second'] );
$shape = array_merge( $shape,
	( $primaryBare['--brand-ink'] ?? '' ) === 'var(--brand-on-color-1)' && ( $primaryBare['--brand-ground'] ?? '' ) === 'var(--brand-color-1)' && isset( $primaryBare['color-scheme'] ) === false ? [] : [ 'primary with no picture is not the brand' ],
	$bare( 'alt' )['color-scheme'] === 'var(--brand-scheme)' && $bare( 'tint' )['--brand-ground'] === 'var(--brand-ground-tint)' && ( $bare( 'dark' )['color-scheme'] ?? '' ) === 'dark' ? [] : [ 'a ground with no picture changed' ],
	basisResolve( $rules, 'x', 'x-wrap-image' ) === [ '--brand-line' => 'var(--brand-ink-quiet-base)' ] && basisResolve( $rules, 'x', 'x-col' ) === [] ? [] : [ 'a picture with no ground says more than its line, or a child that is no picture says it' ],
	basisResolve( $rules, 'x x--ground-primary', 'x-col' ) === $primaryBare ? [] : [ 'a child that is no picture changes the roles' ],
	$writtenRead === true && basisResolve( $rules, 'x x--ground-primary', '', $noLightDark ) === [] && basisResolve( $rules, 'x', 'x-wrap-image', $noLightDark ) === [ '--brand-line' => $writtenOut['--brand-ink-quiet'] ] ? [] : [ 'the picture ground is not written out where light-dark() is not known' ] );
check( 'a ground with a picture in it is the dark page whatever the word: Nino.css gives it the roles of the palette and the mode dark, keeps the ground of alt and tint, makes the line the quiet ink (for a wrap with no ground too) and writes the colours out where light-dark() is not known; a ground with no picture and a child that is no picture are not touched, and the wraps draw the picture as a child <wrap>-image'
	. ( $shape === [] ? '' : ' - '. implode( '; ', $shape ) ), $shape === [] );

// on paper a link in a text is in an ink of the paper, whatever ground it stood on - a colour written out that reads on white paper (4.5 : 1); the screen's accent is untouched
$textRules = basisRules( (string) file_get_contents( $basisDir. '/groups/text/part/part.css' ) );
check( 'on paper a link in a text is dark on white, and on a screen it is not touched by the rule', basisLegible( basisDeclared( $textRules, '.text a', '@media print' )['color'] ?? null, '#fff' ) && basisDeclared( $textRules, '.text a' ) === [] );

// what the parts do about the mode, the grounds and the picture
$partRules = [];
foreach( array_keys( $read['groups'] ) as $partGroup )
	$partRules[$partGroup] = basisRules( (string) file_get_contents( $basisDir. '/groups/'. $partGroup. '/part/part.css' ) );
$css = [ 'header' => (string) file_get_contents( $basisDir. '/groups/header/part/part.css' ), 'section' => (string) file_get_contents( $basisDir. '/groups/section/part/part.css' ), 'footer' => (string) file_get_contents( $basisDir. '/groups/footer/part/part.css' ), 'button' => (string) file_get_contents( $basisDir. '/groups/button/part/part.css' ) ];
$bad = [];

// The items of a selector list, and the compounds of an item (the last is the subject), by the combinators outside of brackets
$selectorItems = static function( string $selector ): array {

	$items = [ '' ];
	$depth = 0;

	foreach( str_split( $selector ) as $char ) {

		$depth += $char === '(' || $char === '[' ? 1 : ( $char === ')' || $char === ']' ? -1 : 0 );

		if( $char === ',' && $depth === 0 )
			$items[] = '';
		else
			$items[count( $items ) - 1] .= $char;
	}

	return array_map( 'trim', $items );
};
$subjectOf = static function( string $item ): string {

	$depth = 0;
	$subject = '';

	foreach( str_split( $item ) as $char ) {

		$depth += $char === '(' || $char === '[' ? 1 : ( $char === ')' || $char === ']' ? -1 : 0 );

		if( $depth === 0 && ( $char === ' ' || $char === '>' || $char === '~' || $char === '+' ) )
			$subject = '';
		else
			$subject .= $char;
	}

	return $subject;
};

// a header, a footer and a section that has no ground of its own set no mode: they take the one of the page (the dark ground of the page reaches them), and the ground dark keeps its own (Nino.css).
// A rule whose subject is the wrap itself, in any spelling (:where, :is, :not, an attribute), sets a mode only for a wrap with a picture, or on paper
foreach( [ 'header' => '.header-wrap', 'footer' => '.footer-wrap', 'section' => '.section-wrap' ] as $partGroup => $wrapSelector ) {

	foreach( $partRules[$partGroup] as $rule )
		if( str_contains( $rule['body'], 'color-scheme' ) === true && str_contains( $rule['at'], '@media print' ) === false )
			foreach( $selectorItems( $rule['selector'] ) as $item ) {

				$subject = $subjectOf( $item );

				if( preg_match( '/'. preg_quote( $wrapSelector, '/' ). '(?![\w-])/', $subject ) === 1 && str_contains( $subject, ':has( > '. $wrapSelector. '-image )' ) === false )
					$bad[] = $partGroup. ' that is not dark sets a mode of its own and hides the mode of the page from its pairs';
			}

	if( str_contains( basisBody( $partRules[$partGroup], $wrapSelector. ':has( > '. $wrapSelector. '-image )' ), 'color-scheme: dark;' ) === false )
		$bad[] = $partGroup. ' with a picture is not dark';
}

// the look window: a section with a picture is cut to its box, and its picture is moved from the place the rule of every picture gives it, to the height of the tall viewport. Both stand under its own class and inside a test
// that names the unit the rule uses, so that a browser without it draws the plain picture; nothing else cuts a section or moves a picture
$declared = static function( string $body ): array {

	$found = [];

	foreach( explode( ';', $body ) as $declaration )
		if( str_contains( $declaration, ':' ) === true ) {

			[ $property, $value ] = explode( ':', $declaration, 2 );
			$found[trim( $property )] = trim( $value );
		}

	return $found;
};
$ownClass = '.section-wrap--look-window';
$windowRules = array_filter( $partRules['section'], static fn( array $rule ): bool => str_contains( $rule['selector'], '--look-window' ) );
$cutters = array_filter( $partRules['section'], static fn( array $rule ): bool => ( $declared( $rule['body'] )['clip-path'] ?? 'none' ) !== 'none' );
$movers = array_filter( $partRules['section'], static fn( array $rule ): bool => in_array( '.section-wrap-image', array_map( $subjectOf, $selectorItems( $rule['selector'] ) ), true ) && isset( $declared( $rule['body'] )['position'] ) );
$windowCut = array_filter( $cutters, static fn( array $rule ): bool => in_array( $rule, $windowRules, true ) );
$windowMove = array_filter( $movers, static fn( array $rule ): bool => in_array( $rule, $windowRules, true ) );
$baseRule = array_filter( $partRules['section'], static fn( array $rule ): bool => $rule['selector'] === '.section-wrap-image' && $rule['at'] === '' );
$basePosition = $declared( (string) ( reset( $baseRule )['body'] ?? '' ) )['position'] ?? '';

if( $windowRules === [] || array_filter( $windowRules, static fn( array $rule ): bool => array_filter( $selectorItems( $rule['selector'] ), static fn( string $item ): bool => str_starts_with( $item, $ownClass ) === false ) !== [] ) !== [] )
	$bad[] = 'a rule of the look window stands outside its own class';

if( count( $windowCut ) !== 1 || count( $windowMove ) !== 1 )
	$bad[] = 'the look window has not one rule that cuts the section and one that moves its picture';
else {

	$cut = reset( $windowCut );
	$move = reset( $windowMove );
	$unit = preg_match( '/^[\d.]+([a-z]+)$/', $declared( $move['body'] )['height'] ?? '', $found ) === 1 ? $found[1] : '';

	if( str_starts_with( $cut['at'], '@supports' ) === false || $cut['at'] !== $move['at'] || $unit === '' || str_contains( $move['at'], $unit ) === false )
		$bad[] = 'the rules of the look window are not inside a test that names the unit of the height of its picture';

	if( $basePosition === '' || ( $declared( $move['body'] )['position'] ?? $basePosition ) === $basePosition )
		$bad[] = 'the look window does not move its picture from the place of every picture';

	if( str_contains( $cut['selector'], ':has( > .section-wrap-image )' ) === false )
		$bad[] = 'the look window cuts a section that has no picture';
}

if( count( $cutters ) !== count( $windowCut ) || count( $movers ) !== count( $windowMove ) + 1 )
	$bad[] = 'a section is cut, or a picture is moved from its place, outside the look window';

$windowPlain = basisDraw( $appData, '[section-wrap image="/logo"][section-row][/section-row][/section-wrap]' );
$windowLook = basisDraw( $appData, '[section-wrap image="/logo" look="window"][section-row][/section-row][/section-wrap]' );

if( str_contains( $windowPlain, 'look-window' ) === true || str_contains( $windowLook, 'section-wrap--look-window' ) === false || str_replace( ' section-wrap--look-window', '', $windowLook ) !== $windowPlain )
	$bad[] = 'the look window changes more of a section than its class';

// a card that is a link: the link of its title covers it and nothing else does; what is in the card is above the cover and has its own focus
$cover = basisBody( $partRules['section'], '.section-col--link > .section-title a::after' );
$above = basisBody( $partRules['section'], '.section-col--link :where( [href] ):not( .section-title * )' );
$ring = basisBody( $partRules['section'], '.section-col--link:has( > .section-title a:focus-visible )' );

if( str_contains( $cover, 'position: absolute;' ) === false || str_contains( $cover, 'inset: 0;' ) === false || str_contains( $above, 'position: relative;' ) === false || str_contains( $above, 'z-index: 1;' ) === false || str_contains( $ring, 'outline:' ) === false
	|| str_contains( $css['section'], 'first-of-type' ) === true || str_contains( $css['section'], 'outline: none' ) === true )
	$bad[] = 'the card that is a link does not cover with the link of its title alone';

// a card with bleed lets a picture reach the edge, and only a picture: the rule asks the first child for a picture, in a link or not, as the image component draws it, not whatever comes first
$bleeds = array_values( array_filter( $partRules['section'], static fn( array $rule ): bool => str_contains( $rule['selector'], '--bleed' ) ) );
$figure = (string) file_get_contents( $basisDir. '/components/image/template.tpl' );

if( count( $bleeds ) !== 1 || $bleeds[0]['selector'] !== '.section-col--bleed > :first-child:has( > img, > a > img )' || str_contains( $bleeds[0]['body'], 'margin: calc( -1 * var(--section-col--inset) ) calc( -1 * var(--section-col--inset) ) 0;' ) === false || preg_match( '#^<figure [^>]*>\\[\\[open\\]\\]\\[\\[picture\\]\\]#', $figure ) !== 1 )
	$bad[] = 'a card with bleed does not leave the padding to a first child that is no picture';

if( str_contains( basisBody( $partRules['button'], '.button:focus-visible' ), 'outline:' ) === false )
	$bad[] = 'a button has no ring of its own';

// the accordion: as wide as its column, a ring of its own, the plus drawn by plain rules (no style query, so that a browser that has none shows it), and the marker with an empty alternative text
$accordionOf = static fn( string $selector, string $at = '' ): string => implode( ' ', array_column( array_filter( $partRules['accordion'], static fn( array $rule ): bool => $rule['selector'] === $selector && $rule['at'] === $at ), 'body' ) );

if( str_contains( $accordionOf( '.accordion' ), 'align-self: stretch;' ) === false )
	$bad[] = 'an accordion does not stretch to the width of its column';

// a ring of the focus is 2 CSS px at least (WCAG 2.2 SC 2.4.13): an outline of a style that draws, its width read from the rule
$ringOf = static fn( string $body ): float => preg_match( '/(?:^|[ ;])outline: (\S+) (?:solid|dashed|dotted|double|groove|ridge|inset|outset) /', $body, $found ) === 1 ? basisPx( $found[1] ) : -1.0;

if( $ringOf( $accordionOf( '.accordion-item-head:focus-visible' ) ) < 2 )
	$bad[] = 'the head of an entry has no ring of its own';

if( str_contains( $accordionOf( '.accordion-item-head' ), '--accordion-item--glyph: "+";' ) === false || str_contains( $accordionOf( '.accordion-item-head::after' ), 'content: var(--accordion-item--glyph);' ) === false )
	$bad[] = 'the plus of an accordion is not drawn by plain rules';

foreach( $partRules['accordion'] as $rule )
	if( str_contains( $rule['at'], 'style(' ) === true && str_contains( $rule['body'], '"+"' ) === true )
		$bad[] = 'the plus of an accordion is drawn by a style query';

if( str_contains( $accordionOf( '.accordion-item-head::after', '@supports ( content: "" / "" )' ), 'content: var(--accordion-item--glyph) / "";' ) === false )
	$bad[] = 'the marker of an accordion has no empty alternative text';

// a word longer than the box it stands in breaks where the box ends: the boxes whose width is that of their content - a button, a text, the name of a
// logo, a menu entry, a column of the foot and its line - say anywhere, since the break-word of the page leaves them as wide as the word
foreach( [ 'button' => [ '.button' ], 'text' => [ '.text' ], 'header' => [ '.header-logo', '.header-nav a' ], 'footer' => [ '.footer-col', '.footer-legal' ] ] as $wrapGroup => $wrapSelectors )
	foreach( $wrapSelectors as $wrapSelector )
		if( str_contains( basisBody( array_filter( $partRules[$wrapGroup], static fn( array $rule ): bool => $rule['selector'] === $wrapSelector ), $wrapSelector ), 'overflow-wrap: anywhere;' ) === false )
			$bad[] = $wrapSelector. ' lets a word longer than the box leave it';

// a row that is turned round turns when its columns stand one under the other as well
foreach( [ '', 'm-', 'l-' ] as $width )
	if( str_contains( basisBody( $partRules['section'], '.section-row--'. $width. 'reverse-on', $width === '' ? '' : ( $width === 'm-' ? '@media (min-width: 768px)' : '@media (min-width: 1024px)' ) ), 'flex-wrap: wrap-reverse;' ) === false )
		$bad[] = 'reverse '. $width. 'on does not turn wrapped rows';

// the picture of a section is under a veil that leaves the words of the dark page legible over a white picture, and dim is stronger
$veil = [];
foreach( [ '.section-wrap', '.section-wrap--dim' ] as $veilSelector )
	$veil[] = preg_match( '/--section-wrap--veil: rgb\( 0 0 0 \/ (\.\d+) \)/', implode( ' ', array_column( array_filter( $partRules['section'], static fn( array $rule ): bool => $rule['selector'] === $veilSelector && $rule['at'] === '' ), 'body' ) ), $found ) === 1 ? (float) $found[1] : 0.0;

preg_match_all( '/--brand-(ink-base|ink-quiet-base|accent-base): light-dark\( [^,]+, (#[0-9a-f]{6}) \)/', $nino, $dark );
$onWhite = (int) round( 255 * ( 1 - $veil[0] ) );
$weakest = 21.0;

foreach( $dark[2] as $hex )
	$weakest = min( $weakest, basisContrast( [ hexdec( substr( $hex, 1, 2 ) ), hexdec( substr( $hex, 3, 2 ) ), hexdec( substr( $hex, 5, 2 ) ) ], [ $onWhite, $onWhite, $onWhite ] ) );

$dimmed = (int) round( 255 * ( 1 - $veil[1] ) );
$weakestDim = 21.0;

foreach( $dark[2] as $hex )
	$weakestDim = min( $weakestDim, basisContrast( [ hexdec( substr( $hex, 1, 2 ) ), hexdec( substr( $hex, 3, 2 ) ), hexdec( substr( $hex, 5, 2 ) ) ], [ $dimmed, $dimmed, $dimmed ] ) );

if( count( $dark[2] ) !== 3 || $veil[0] <= 0 || $veil[1] <= $veil[0] || $veil[1] > 0.85 || $weakest < 4.5 || $weakest > 5.0 || $weakestDim < 4.5 )
	$bad[] = 'the veil leaves '. sprintf( '%.2f', $weakest ). ' : 1 over a white picture, and '. sprintf( '%.2f', $weakestDim ). ' : 1 with dim, which is stronger by a step and not by more than it needs';

// ...and the rows that follow the picture say that they are dark themselves, which needs no :has()
// ...where light-dark() is not known, in a colour written out that reads on the dark ground Nino.css writes out
if( str_contains( basisBody( $partRules['section'], '.section-wrap-image ~ .section-row' ), 'color-scheme: dark; color: var(--brand-ink);' ) === false
	|| basisLegible( basisDeclared( $partRules['section'], '.section-wrap-image ~ .section-row', '@supports not ( color: light-dark( #000, #fff ) )' )['color'] ?? null, $fallback['--brand-ground'] ?? null ) === false )
	$bad[] = 'a row after a picture does not say it is dark without :has()';

// the header that folds its menu lays it over the whole window when it is open - fixed, with every edge at 0, scrolling in itself, the page behind not scrolling with it - and never pushes the page down: in the three places that
// say "folded" (always, under 768 px, no ::details-content), the entries large by the tokens of the page, the line of the header with the button staying in the line
$overlay = static fn( string $body ): bool => str_contains( $body, 'position: fixed;' ) === true && str_contains( $body, 'inset: 0;' ) === true && str_contains( $body, 'overflow-y: auto;' ) === true && str_contains( $body, 'overscroll-behavior: contain;' ) === true && str_contains( $body, 'position: static' ) === false && str_contains( $body, 'position: sticky' ) === false;
$anyOpen = '.header-wrap:has( .header-nav:not( .header-nav--collapse-never ) .header-nav-details[open], [data-header-menu][open] )';
if( $overlay( basisBody( $partRules['header'], '.header-wrap:has( .header-nav--collapse-always .header-nav-details[open] )' ) ) === false
	|| $overlay( basisBody( $partRules['header'], $anyOpen, '@media (max-width: 767.98px)' ) ) === false || $overlay( basisBody( $partRules['header'], $anyOpen, '@supports not ( selector( ::details-content ) )' ) ) === false && $overlay( basisBody( $partRules['header'], $anyOpen, '@supports not selector( ::details-content )' ) ) === false
	|| str_contains( $partRules['header'] ? json_encode( $partRules['header'] ) : '', 'header-wrap--sticky:has(' ) === true
	|| str_contains( basisBody( $partRules['header'], '.header-nav-details[open] > .header-nav-list a' ), 'font-size: var(--page-text-5);' ) === false
	|| str_contains( basisBody( $partRules['header'], '.header-nav-details', '@supports selector( ::details-content )' ), 'display: contents;' ) === false || str_contains( basisBody( $partRules['header'], '.header-nav-details::details-content', '@supports selector( ::details-content )' ), 'flex: 1 0 100%;' ) === false
	|| str_contains( basisBody( $partRules['header'], '.header-nav-toggle' ), 'margin-inline-start: auto;' ) === false || str_contains( basisBody( $partRules['header'], '.header-nav a' ), 'overflow-wrap: anywhere;' ) === false )
	$bad[] = 'the menu does not keep its button in the line or its open list is no overlay over the window, or it pushes the page';

// ...and so is the open menu of another component that says it is one - data-header-menu at its details, whatever its classes are -, in the two places that say "folded" that do not
// depend on the menu of Basis (under 768 px, no ::details-content); the mark stands in these two rules and nowhere else, since the rule for "always" is the menu of Basis's own
$marked = '.header-wrap:has( .header-nav:not( .header-nav--collapse-never ) .header-nav-details[open], [data-header-menu][open] )';
if( $overlay( basisBody( $partRules['header'], $marked, '@media (max-width: 767.98px)' ) ) === false || $overlay( basisBody( $partRules['header'], $marked, '@supports not selector( ::details-content )' ) ) === false
	|| str_contains( basisBody( $partRules['header'], '.header-wrap:has( .header-nav--collapse-always .header-nav-details[open] )' ), 'position: fixed;' ) === false
	|| substr_count( (string) json_encode( $partRules['header'] ), 'data-header-menu' ) !== 2 )
	$bad[] = 'the open menu of another component that says data-header-menu is not an overlay under 768 px or where ::details-content is not known, or the mark stands in more or in fewer places than these two';

// over: a header can stand clear over the picture that begins the first section; the rules live in the part, in screen and only where anchors are known, the scroll timeline is its own step
$overAttribute = $schemas['header-wrap']['attributes']['over'] ?? [];
$overScreen = '@media screen @supports ( anchor-name: --a )';
$overTimeline = $overScreen. ' @supports ( animation-timeline: scroll() )';
$overHeader = array_values( array_filter( $partRules['header'], static fn( array $rule ): bool => str_contains( $rule['selector'], '.header-wrap--over' ) === true && $rule['at'] !== '@keyframes header-wrap--over' ) );
$overBody = static fn( string $at, string $word ): string => basisBody( $partRules['header'], $word, $at );
$overHtml = $behind( 'header-wrap', 'over="1"' );

if( ( $overAttribute['type'] ?? '' ) !== 'bool' || ( $overAttribute['default'] ?? null ) !== false || ( $overAttribute['label']['de_DE'] ?? '' ) === '' || ( $overAttribute['label']['en_US'] ?? '' ) === ''
	|| ( $overAttribute['hint']['de_DE'] ?? '' ) === '' || ( $overAttribute['hint']['en_US'] ?? '' ) === '' || $overAttribute['hint']['de_DE'] === $overAttribute['hint']['en_US'] )
	$bad[] = 'over is no switch, off by default, with a label and a hint in both languages';

if( str_contains( $overHtml, 'header-wrap--over' ) === false || str_contains( $behind( 'header-wrap', '' ), '--over' ) === true || $behind( 'header-wrap', 'over="0"' ) !== $behind( 'header-wrap', '' ) )
	$bad[] = 'a header draws the class of over only when over is on, and one without over draws the markup it drew without the attribute';

$overBodies = implode( ' ', array_column( array_filter( $overHeader, static fn( array $rule ): bool => $rule['at'] === $overScreen ), 'body' ) );

if( $overHeader === [] || array_filter( $overHeader, static fn( array $rule ): bool => str_starts_with( $rule['at'], '@media screen' ) === false ) !== []
	|| str_contains( $overBodies, 'anchor-name:' ) === false || str_contains( $overBodies, 'bottom: anchor(' ) === false
	|| str_contains( basisBody( $partRules['header'], '0%', '@keyframes header-wrap--over' ), 'background: transparent;' ) === false || str_contains( basisBody( $partRules['header'], '0%', '@keyframes header-wrap--over' ), 'color-scheme: dark;' ) === false )
	$bad[] = 'the rules of over are not all in the part, in screen, where anchors are known, or the part has no keyframes for the header clear at the top';

// the rules that keep the header clear leave an open menu alone (it is an overlay with its ground), the closed one that scrolls away lies over the picture, the section stays in its place and is cut above the picture only
$overRule = static function( callable $match ) use ( $overHeader ): string {

	foreach( $overHeader as $rule )
		if( $match( $rule['selector'] ) === true )
			return $rule['selector']. ' { '. $rule['body']. ' }';

	return '';
};
$overOwn = $overRule( static fn( string $selector ): bool => str_ends_with( $selector, '+ * > :first-child' ) );
$overFlow = $overRule( static fn( string $selector ): bool => str_contains( $selector, ':not( .header-wrap--sticky' ) === true );
$overFixed = $overRule( static fn( string $selector ): bool => str_starts_with( $selector, '.header-wrap--sticky.header-wrap--over' ) );

if( str_contains( $overOwn, 'position: static;' ) === false || str_contains( $overOwn, 'clip-path:' ) === false || str_contains( $overFlow, 'z-index:' ) === false || str_contains( $overFlow, 'animation:' ) === false
	|| str_contains( $overFlow, ':has( [open] )' ) === false || str_contains( $overFixed, ':not( :has( [open] ) )' ) === false )
	$bad[] = 'a header over the picture is not clear in an open menu, or the closed one that scrolls away does not lie over the picture, or the first section is not kept in its place and cut above the picture';

$overStick = $overBody( $overTimeline, '.header-wrap--sticky.header-wrap--over:has(' );

if( str_contains( $overStick, 'animation-timeline: scroll();' ) === false || str_contains( $overStick, 'step-end' ) === false || str_contains( $overStick, 'animation-range: 0 ' ) === false
	|| str_contains( (string) file_get_contents( $basisDir. '/groups/header/part/part.css' ), '@property' ) === true )
	$bad[] = 'a sticky header over the picture does not take its ground back in one step within a short range of scrolling by the scroll timeline, or the part declares a property';

if( basisBody( $partRules['section'], '.section-wrap:has( > .section-wrap-image )', '@supports not ( color: light-dark( #000, #fff ) )' ) === '' )
	$bad[] = 'a section with a picture has no colours of its own where light-dark() is not known';

// the logo for a dark ground follows the colour scheme of its element: both pictures stand in one cell, each under a mask of light-dark() that is the other's reverse; where light-dark() is not known the one for a light ground stands
$cell = basisBody( $partRules['header'], '.header-logo img' );
$lightMask = basisBody( $partRules['header'], '.header-logo-light:not( :only-of-type )' );
$darkMask = basisBody( $partRules['header'], '.header-logo-dark:not( :only-of-type )' );
$noPair = basisBody( $partRules['header'], '.header-logo-dark:not( :only-of-type )', '@supports not ( color: light-dark( #000, #fff ) )' );
$forced = basisBody( $partRules['header'], '.header-logo', '@media (forced-colors: active)' );

if( str_contains( $cell, 'grid-area: 1 / 1;' ) === false || str_contains( basisBody( $partRules['header'], '.header-logo' ), 'display: grid;' ) === false
	// the mask of each is opaque in its own scheme - any colour with no alpha - and transparent in the other
	|| preg_match( '/mask-image: linear-gradient\( light-dark\( (#[0-9a-fA-F]{3}|#[0-9a-fA-F]{6}), transparent \), light-dark\( \1, transparent \) \);/', $lightMask ) !== 1
	|| preg_match( '/mask-image: linear-gradient\( light-dark\( transparent, (#[0-9a-fA-F]{3}|#[0-9a-fA-F]{6}) \), light-dark\( transparent, \1 \) \);/', $darkMask ) !== 1
	|| str_contains( $noPair, 'display: none;' ) === false || str_contains( $forced, 'color-scheme: light dark;' ) === false
	// a picture that stands alone is on every ground: no mask or hiding names it without :not( :only-of-type ), and the pair's own rules are the only ones to
	|| preg_match( '/\.header-logo-(?:light|dark)(?!:not\( :only-of-type \))[^{]*\{[^}]*(?:mask-image|display: none)/', $css['header'] ) === 1 || str_contains( $css['header'], 'prefers-color-scheme' ) === true || str_contains( $css['header'], '.header-logo:has( .header-logo-dark )' ) === true )
	$bad[] = 'the logo for a dark ground does not follow the colour scheme of the header it stands in';

// a fixed step of a gap, a pad and a height is a factor on the token of the same size: it never sets the token itself, so a theme that turns the token turns the steps with it, in the same order
// ...by the factors the manual names: 0, a half, one, one and a half, two and a half for a gap and a pad, an eighth under and over for a size; each grounds rule of the component says its own 1, so that no factor is inherited by what stands in it
$steps = [ 'section' => [ 'section-row' => [ 'gap', '--section-row--f', '--section-row-gap', [ 0.0, 0.5, 1.0, 1.5, 2.5 ] ], 'section-col' => [ 'pad', '--section-col--f', '--section-col-pad', [ 0.0, 0.5, 1.0, 1.5, 2.5 ] ] ],
	'image' => [ 'image' => [ 'height', '--image--f', '--image-height', [ 0.5, 1.0, 1.5, 2.5 ] ] ] ];

foreach( $steps as $stepGroup => $stepComponents )
	foreach( $stepComponents as $stepComponent => [ $stepName, $factor, $sizeToken, $values ] ) {

		$options = array_values( array_diff( $schemas[$stepComponent]['attributes'][$stepName]['options'], [ 'auto' ] ) );
		$default = $schemas[$stepComponent]['attributes'][$stepName]['default'];
		$last = -1.0;
		$got = [];

		if( str_contains( basisBody( array_filter( $partRules[$stepGroup], static fn( array $rule ): bool => $rule['selector'] === '.'. $stepComponent ), '.'. $stepComponent ), $factor. ': 1;' ) === false )
			$bad[] = $stepComponent. ' does not say its own factor of 1, and so inherits the one of what it stands in';

		foreach( $options as $option ) {

			$body = basisBody( array_filter( $partRules[$stepGroup], static fn( array $rule ): bool => $rule['selector'] === '.'. $stepComponent. '--'. $stepName. '-'. $option ), '.'. $stepComponent. '--'. $stepName. '-'. $option );
			$value = $option === $default && $body === '' ? 1.0 : ( preg_match( '/^'. preg_quote( $factor, '/' ). ': (\d*\.?\d+);/', $body, $found ) === 1 ? (float) $found[1] : -2.0 );

			if( $value <= $last || str_contains( $body, $sizeToken ) === true )
				$bad[] = $stepComponent. ' '. $stepName. '="'. $option. '" is no factor above the step before it';

			$last = $value;
			$got[] = $value;
		}

		if( $got !== $values )
			$bad[] = $stepComponent. ' '. $stepName. ' has the factors '. implode( ' ', $got ). ' and not '. implode( ' ', $values );
	}

// a fixed size of a text and of a button is a token of its own, whose default is the factor on the token of the size - an eighth under and over it - and the class of the step reads that token: it never sets the size token or a factor, so the steps keep their order
// and follow a token that is set on :root. The default is worked out on :root, so a size set below it does not reach the steps
$sizeSteps = [ 'text' => [ 'text', '--text-size', [ 0.875, 1.0, 1.125 ] ], 'button' => [ 'button', '--button-size', [ 0.875, 1.0, 1.125 ] ] ];

foreach( $sizeSteps as $sizeGroup => [ $sizeComponent, $sizeToken, $sizeFactors ] ) {

	$sizeOptions = array_values( array_diff( $schemas[$sizeComponent]['attributes']['size']['options'], [ 'auto' ] ) );
	$sizeDefault = $schemas[$sizeComponent]['attributes']['size']['default'];
	$sizeGot = [];
	$sizeLast = -1.0;

	if( str_contains( basisBody( array_filter( $partRules[$sizeGroup], static fn( array $rule ): bool => $rule['selector'] === '.'. $sizeComponent ), '.'. $sizeComponent ), 'font-size: var('. $sizeToken. ');' ) === false )
		$bad[] = $sizeComponent. ' does not read the token of its size';

	foreach( $sizeOptions as $option ) {

		$body = basisBody( array_filter( $partRules[$sizeGroup], static fn( array $rule ): bool => $rule['selector'] === '.'. $sizeComponent. '--size-'. $option ), '.'. $sizeComponent. '--size-'. $option );
		$stepToken = $read['groups'][$sizeGroup]['tokens'][$sizeComponent. '.size-'. $option] ?? null;

		if( $option === $sizeDefault ) {

			$sizeValue = $body === '' && $stepToken === null ? 1.0 : -2.0;
		}
		else {

			$sizeValue = $stepToken !== null && preg_match( '/^calc\( var\('. preg_quote( $sizeToken, '/' ). '\) \* (\d*\.?\d+) \)$/', (string) ( $stepToken['default'] ?? '' ), $found ) === 1 && str_contains( $body, 'font-size: var('. $stepToken['token']. ');' ) === true ? (float) $found[1] : -2.0;
		}

		if( $sizeValue <= $sizeLast || str_contains( $body, $sizeToken. ':' ) === true || str_contains( $body, '--'. $sizeComponent. '--f' ) === true )
			$bad[] = $sizeComponent. ' size="'. $option. '" is no factor above the step before it, or its class sets the size token or reads no token of its own';

		$sizeLast = $sizeValue;
		$sizeGot[] = $sizeValue;
	}

	if( $sizeGot !== $sizeFactors )
		$bad[] = $sizeComponent. ' size has the factors '. implode( ' ', $sizeGot ). ' and not '. implode( ' ', $sizeFactors );

	if( str_contains( $partOf( $sizeGroup ), '--'. $sizeComponent. '--f' ) === true )
		$bad[] = $sizeComponent. ' still says a factor of its own on the element';
}

if( str_contains( basisBody( $partRules['section'], '.section-row' ), '--section-row--space: calc( var(--section-row-gap) * var(--section-row--f) );' ) === false
	|| str_contains( basisBody( array_filter( $partRules['section'], static fn( array $rule ): bool => $rule['selector'] === '.section-row' ), '.section-row' ), 'gap: var(--section-row--space);' ) === false
	|| str_contains( basisBody( $partRules['section'], '.section-col', '' ), '--section-col--inset: calc( var(--section-col-pad) * var(--section-col--f) );' ) === false
	|| substr_count( $css['section'], 'var(--section-row-gap)' ) !== 1 || substr_count( $css['section'], 'var(--section-col-pad)' ) !== 1 )
	$bad[] = 'a part reads the token of a step where it should read the token times the factor';

// a picture is fitted by object-fit and a fixed height is a factor on the token of its own, which the step never sets: the width follows the picture and is cut at the column, and the picture is fitted into what is left
$imageRules = $partRules['image'];

if( str_contains( basisBody( $imageRules, '.image--fit img' ), 'object-fit: contain;' ) === false
	|| str_contains( basisBody( $imageRules, '.image:where( [class*="--height-"] ) img' ), 'height: calc( var(--image-height) * var(--image--f) );' ) === false
	|| str_contains( basisBody( $imageRules, '.image:where( [class*="--height-"] ) img' ), 'width: auto;' ) === false || str_contains( basisBody( $imageRules, '.image:where( [class*="--height-"] ) img' ), 'object-fit: contain;' ) === false
	|| trim( basisBody( array_filter( $imageRules, static fn( array $rule ): bool => $rule['selector'] === '.image:where( [class*="--height-"] )' ), 'image:where' ) ) !== 'width: auto;'
	|| trim( basisBody( array_filter( $imageRules, static fn( array $rule ): bool => $rule['selector'] === '.image:where( [class*="--height-"] ) img' && str_contains( $rule['body'], 'inline-block' ) ), 'image:where' ) ) !== 'display: inline-block; vertical-align: top;'
	|| str_contains( basisBody( $imageRules, '.image--height-' ), '--image-height' ) === true )
	$bad[] = 'a fitted picture or one of a fixed height is not fitted by object-fit, or a step of the height sets the token and not a factor';

// the columns of a fifth and a sixth stand at every width, and a row says where its columns stand with the line that wraps
foreach( [ '16' => '6', '20' => '5' ] as $size => $count )
	foreach( [ '' => [ '', '' ], 'm-' => [ 'm-', '@media (min-width: 768px)' ], 'l-' => [ 'l-', '@media (min-width: 1024px)' ] ] as $width => [ $prefix, $at ] )
		if( str_contains( basisBody( array_filter( $partRules['section'], static fn( array $rule ): bool => $rule['selector'] === '.section-col--'. $prefix. 'size-'. $size ), '.section-col--'. $prefix. 'size-'. $size, $at ), '--section-col--n: '. $count. ';' ) === false )
			$bad[] = 'a column of size '. $size. ' at '. ( $width === '' ? 'every width' : $width ). ' is not one of '. $count;

foreach( [ 'center' => 'center', 'end' => 'flex-end', 'between' => 'space-between' ] as $halign => $justify )
	if( trim( basisBody( array_filter( $partRules['section'], static fn( array $rule ): bool => $rule['selector'] === '.section-row--halign-'. $halign ), '.section-row--halign-'. $halign ) ) !== 'justify-content: '. $justify. ';' )
		$bad[] = 'halign '. $halign. ' is not justify-content: '. $justify;

// a title that is a link is underlined - no rule of the part takes the underline away from it - and thicker at the pointer: a length above the 1 px an underline of the text has; a title that is none has no rule of its own for it
$titleLink = basisBody( array_filter( $partRules['section'], static fn( array $rule ): bool => $rule['selector'] === '.section-title a' ), '.section-title a' );

if( str_contains( $titleLink, 'text-decoration' ) === true || str_contains( $titleLink, 'color: inherit;' ) === false || basisPx( basisDeclared( $partRules['section'], '.section-title a:hover' )['text-decoration-thickness'] ?? null ) <= 1
	|| substr_count( $css['section'], 'text-decoration: none' ) !== 0 )
	$bad[] = 'a title that is a link is not underlined, or an underline is taken from it';

// the menu is a details, with no popover, and a wide screen shows its list where the browser lets the rules reach it
$nav = basisBody( $partRules['header'], '.header-nav-details::details-content', '@media (min-width: 768px) @supports selector( ::details-content )' );

if( str_contains( $css['header'], 'popover' ) === true || str_contains( $nav, 'content-visibility: visible;' ) === false || str_contains( basisBody( $partRules['header'], '.header-nav-toggle', '@media (min-width: 768px) @supports selector( ::details-content )' ), 'display: none;' ) === false )
	$bad[] = 'the menu is no details that a wide screen shows open where it can';

// the weights of a button: four, in this order, main the default; each is drawn as its class and has a rule in the standard part; the quiet one names no colour of the brand, the others the roles of their ground
$tone = $schemas['button']['attributes']['tone'];

if( $tone['options'] !== [ 'primary', 'secondary', 'outline', 'quiet' ] || $tone['default'] !== 'primary' || array_keys( $tone['labels'] ) !== $tone['options'] )
	$bad[] = 'the weights of a button are not main, second colour, outline and quiet, main the default, each with a label';

foreach( [ 'secondary', 'outline', 'quiet' ] as $weight ) {

	if( $draw( '[button text="Go" tone="'. $weight. '"]' ) !== '<span class="button button--tone-'. $weight. '">Go</span>' )
		$bad[] = 'a button of the weight '. $weight. ' does not draw its class';

	if( array_filter( $partRules['button'], static fn( array $rule ): bool => $rule['at'] === '' && $rule['selector'] === '.button--tone-'. $weight ) === [] )
		$bad[] = 'the standard part has no rule for the weight '. $weight;
}

$quietRules = implode( ' ', array_column( array_filter( $partRules['button'], static fn( array $rule ): bool => str_contains( $rule['selector'], '.button--tone-quiet' ) ), 'body' ) );

if( preg_match( '/--brand-(?:accent|on-accent|second|on-second|color)/', $quietRules ) === 1 || str_contains( $quietRules, '--brand-ink' ) === false )
	$bad[] = 'the quiet weight names a colour of the brand, or is not the ink of its ground';

$secondRule = basisBody( array_filter( $partRules['button'], static fn( array $rule ): bool => $rule['selector'] === '.button--tone-secondary' ), '.button--tone-secondary' );

if( str_contains( $secondRule, 'background-color: var(--brand-second);' ) === false || str_contains( $secondRule, 'color: var(--brand-on-second);' ) === false || str_contains( basisBody( $partRules['button'], '.button--tone-outline' ), 'color: var(--brand-accent);' ) === false )
	$bad[] = 'second colour and outline do not read the roles of their ground';

// quiet: its fill and its ink are two helpers of the group, the ring and the words read the ink, the pointer turns the fill
$quietOwn = basisBody( array_filter( $partRules['button'], static fn( array $rule ): bool => $rule['selector'] === '.button--tone-quiet' ), '.button--tone-quiet' );

if( preg_match( '/--button--quiet-fill: color-mix\( in srgb, var\(--brand-ink\) 10%, var\(--brand-ground\) \);/', $quietOwn ) !== 1 || str_contains( $quietOwn, '--button--quiet-ink: var(--brand-ink);' ) === false
	|| str_contains( $quietOwn, 'background-color: var(--button--quiet-fill);' ) === false || str_contains( $quietOwn, 'color: var(--button--quiet-ink);' ) === false
	|| str_contains( basisBody( array_filter( $partRules['button'], static fn( array $rule ): bool => $rule['selector'] === '.button--tone-quiet:focus-visible' ), '.button--tone-quiet:focus-visible' ), 'outline-color: var(--button--quiet-ink);' ) === false
	|| preg_match( '/--button--quiet-fill: color-mix\( in srgb, var\(--brand-ink\) 14%, var\(--brand-ground\) \);/', basisBody( $partRules['button'], 'a.button--tone-quiet:hover' ) ) !== 1 )
	$bad[] = 'the quiet weight does not run on its two helpers, or its ring is not its ink, or the pointer does not turn its fill';

// the outline is filled under the pointer, and with forced colours the four weights stay apart by the line
$outlineHover = basisBody( $partRules['button'], 'a.button--tone-outline:hover' );
// with forced colours the line is all that tells the weights apart: each weight draws one - the line of .button, with the width and the style its own rule changes - and no two draw the same
$forcedOf = static fn( string $forcedSelector ): string => basisBody( array_filter( $partRules['button'], static fn( array $rule ): bool => $rule['selector'] === $forcedSelector ), $forcedSelector, '@media (forced-colors: active)' );
$forcedBase = preg_match( '/(?:^|[ ;])border: (\S+) (\S+) /', $forcedOf( '.button' ), $found ) === 1 ? [ $found[1], $found[2] ] : [ '', '' ];
$forcedLines = [];

foreach( [ '.button', '.button--tone-secondary', '.button--tone-outline', '.button--tone-quiet' ] as $forcedSelector ) {

	$forcedWidth = preg_match( '/(?:^|[ ;])border-width: (\S+);/', $forcedOf( $forcedSelector ), $found ) === 1 ? $found[1] : $forcedBase[0];
	$forcedStyle = preg_match( '/(?:^|[ ;])border-style: (\S+);/', $forcedOf( $forcedSelector ), $found ) === 1 ? $found[1] : $forcedBase[1];

	if( basisPx( $forcedWidth ) <= 0 || in_array( $forcedStyle, [ 'solid', 'dashed', 'dotted', 'double', 'groove', 'ridge', 'inset', 'outset' ], true ) === false || in_array( basisPx( $forcedWidth ). ' '. $forcedStyle, $forcedLines, true ) === true )
		$bad[] = 'with forced colours '. $forcedSelector. ' has not its line';

	$forcedLines[] = basisPx( $forcedWidth ). ' '. $forcedStyle;
}

if( str_contains( $outlineHover, 'background-color: var(--brand-accent);' ) === false || str_contains( $outlineHover, 'color: var(--brand-on-accent);' ) === false )
	$bad[] = 'the outline is not filled under the pointer';

// the second colour in Nino.css: a light page has the colour of the brand, a dark page lightens it by half with white under dark writing that holds 4.5 : 1 on the default colour;
// a brand with one colour has the first colour at a share that leaves white writing 4.5 : 1 on it for every first colour (white is the worst); no light-dark() leaves the roles written out
$bareNino = (string) preg_replace( '~/\*.*?\*/~s', '', $nino );
// the colours, the shares and the colours they are mixed with are read from Nino.css; what is held is the contrast they give
$hexIn = '(#[0-9a-fA-F]{3}|#[0-9a-fA-F]{6})';
$secondRead = preg_match( '/--brand-second-base: light-dark\( var\(--brand-color-2, var\(--brand-second-from-1\)\), color-mix\( in srgb, var\(--brand-color-2, var\(--brand-second-from-1\)\) (\d+)%, '. $hexIn. ' \) \);/', $bareNino, $secondMix ) === 1
	&& preg_match( '/--brand-on-second-base: light-dark\( var\(--brand-on-color-2, '. $hexIn. '\), '. $hexIn. ' \);/', $bareNino, $secondInk ) === 1
	&& preg_match( '/--brand-color-2: '. $hexIn. ';/', $bareNino, $secondDefault ) === 1 && preg_match( '/--brand-ground-base: light-dark\( [^;]*, '. $hexIn. ' \);/', $bareNino, $darkGround ) === 1;

if( $secondRead === false )
	$bad[] = 'the second colour of the palette is not the colour of the brand on a light page and that colour mixed with a light one under a writing of its own on a dark page';

if( preg_match( '/--brand-second-from-1: color-mix\( in srgb, var\(--brand-color-1\) (\d+)%, '. $hexIn. ' \);/', $bareNino, $share ) !== 1 || $secondRead === false )
	$bad[] = 'a brand with one colour has no second colour from the first';
else {
	$mixShare = (int) $share[1] / 100;
	$mixedWith = (array) basisHex( $share[2] );
	$derived = array_map( static fn( int $i ): int => (int) round( 255 * $mixShare + $mixedWith[$i] * ( 1 - $mixShare ) ), [ 0, 1, 2 ] );

	if( $mixShare <= 0 || $mixShare >= 1 || basisContrast( (array) basisHex( $secondInk[1] ), $derived ) < 4.5 )
		$bad[] = 'the writing of a brand with one colour on its second colour, made from a white first colour, is '. sprintf( '%.2f', basisContrast( (array) basisHex( $secondInk[1] ), $derived ) ). ' : 1';
}

if( $secondRead === true ) {

	$lightened = array_map( static fn( int $value, int $with ): int => (int) round( $value * (int) $secondMix[1] / 100 + $with * ( 1 - (int) $secondMix[1] / 100 ) ), (array) basisHex( $secondDefault[1] ), (array) basisHex( $secondMix[2] ) );

	if( basisContrast( (array) basisHex( $secondInk[2] ), $lightened ) < 4.5 || basisContrast( $lightened, (array) basisHex( $darkGround[1] ) ) < 3.0 )
		$bad[] = 'the second colour of the dark page, lightened from the default, has not its writing at 4.5 : 1 or its ground at 3 : 1';
}

if( basisHex( $fallback['--brand-second'] ?? null ) === null || basisLegible( $fallback['--brand-on-second'] ?? null, $fallback['--brand-second'] ?? null ) === false )
	$bad[] = 'without light-dark() a dark ground does not write out the second colour and its writing';

// every weight of the demo stands on a light and on a dark ground
$demoGrounds = [];
foreach( (array) preg_split( '/\[section-wrap /', (string) file_get_contents( $basisDir. '/groups/button/demo.tpl' ) ) as $demoChunk )
	if( preg_match( '/^ground="(\w+)"/', $demoChunk, $demoGround ) === 1 && preg_match_all( '/tone="(\w+)"/', $demoChunk, $demoTone ) > 0 )
		$demoGrounds[$demoGround[1]] = array_values( array_unique( array_merge( $demoGrounds[$demoGround[1]] ?? [], $demoTone[1] ) ) );

foreach( [ 'base', 'dark' ] as $demoGround )
	foreach( [ 'primary', 'secondary', 'outline', 'quiet' ] as $demoWeight )
		if( in_array( $demoWeight, $demoGrounds[$demoGround] ?? [], true ) === false )
			$bad[] = 'the demo has no '. $demoWeight. ' button on a '. $demoGround. ' ground';

// on paper: no ground, dark writing - a colour written out that reads on white paper (4.5 : 1) -, a button with a frame
foreach( [ 'header' => '.header-wrap', 'footer' => '.footer-wrap', 'section' => '.section-wrap', 'button' => '.button' ] as $partGroup => $printed )
	if( preg_match( '/(?:^|[ ;])color: (#[0-9a-fA-F]{3,6});/', basisBody( $partRules[$partGroup], $printed, '@media print' ), $found ) !== 1 || basisLegible( $found[1], '#fff' ) === false )
		$bad[] = $partGroup. ' is not printed in dark writing';

check( 'the parts: the mode of the device reaches header, footer and a section; a card that is a link is covered by the link of its title alone; reverse turns wrapped rows; the picture of a section is under a veil that is legible over white ('. sprintf( '%.1f', $weakest ). ' : 1); the logo and the menu fall back; paper is dark on white'
	. ( $bad === [] ? '' : ' - '. implode( '; ', $bad ) ), $bad === [] );

// The veil, the focus and the place of a section are answered by the part: a rule for the class of every word but the default, the veil words after dim (the same weight: the later one wins), one variable for the strength of the veil that the plain veil, dim and the fade read,
// the focus read by the picture, the place after the rule that centres a height - and the writing legible: light holds a large title over white, bright holds the dark writing over black
$sectionAt = [];
$flat = static fn( string $text ): string => (string) preg_replace( '/\s+/', '', $text );

foreach( $partRules['section'] as $position => $rule )
	if( $rule['at'] === '' )
		$sectionAt[$rule['selector']] ??= $position;

$sectionSays = static fn( string $selector, string $property = '' ): array|string|null => $property === '' ? basisDeclared( $partRules['section'], $selector ) : ( basisDeclared( $partRules['section'], $selector )[$property] ?? null );
$placeBad = [];
$dimmedBy = array_keys( $sectionSays( '.section-wrap--dim' ) )[0] ?? '';

foreach( [ 'veil', 'focus', 'valign' ] as $placing )
	foreach( $schemas['section-wrap']['attributes'][$placing]['options'] as $option )
		if( $option !== $schemas['section-wrap']['attributes'][$placing]['default'] && isset( $sectionAt['.section-wrap--'. $placing. '-'. $option] ) === false )
			$placeBad[] = 'no rule for '. $placing. ' '. $option;

foreach( $schemas['section-wrap']['attributes']['veil']['options'] as $option )
	if( isset( $sectionAt['.section-wrap--veil-'. $option] ) === true && ( $sectionAt['.section-wrap--veil-'. $option] < ( $sectionAt['.section-wrap--dim'] ?? PHP_INT_MAX ) || $sectionSays( '.section-wrap--veil-'. $option, $dimmedBy ) === null ) )
		$placeBad[] = 'the veil '. $option. ' does not stand after dim and say what dim says';

foreach( [ 'start', 'end' ] as $option )
	if( ( $sectionAt['.section-wrap--valign-'. $option] ?? 0 ) <= ( $sectionAt['.section-wrap:where( [class*="--height-"] )'] ?? PHP_INT_MAX ) || str_ends_with( (string) $sectionSays( '.section-wrap--valign-'. $option, 'justify-content' ), $option ) === false )
		$placeBad[] = 'the place '. $option. ' is not set after the height';

// the default place is the one a height has: the content in the middle
if( $sectionSays( '.section-wrap:where( [class*="--height-"] )', 'justify-content' ) !== $schemas['section-wrap']['attributes']['valign']['default'] )
	$placeBad[] = 'the default place is not the middle of a height';

foreach( $schemas['section-wrap']['attributes']['focus']['options'] as $option )
	if( $option !== $schemas['section-wrap']['attributes']['focus']['default'] && $sectionSays( '.section-wrap--focus-'. $option, '--section-wrap--focus' ) !== str_replace( '-', '', $option ) )
		$placeBad[] = 'the focus '. $option. ' is not that position';

if( str_contains( (string) $sectionSays( '.section-wrap-picture', 'object-position' ), 'var(--section-wrap--focus' ) === false )
	$placeBad[] = 'the picture does not read the focus';

if( $dimmedBy === '' || str_contains( (string) $sectionSays( '.section-wrap-image::after', 'background' ), 'var('. $dimmedBy. ')' ) === false )
	$placeBad[] = 'the veil does not read the variable dim sets';

// end with a height and the standard veil (dim included): the veil begins above the first row and runs to the foot of the section whatever the length of the writing - one state of four rules (the section cuts the veil off, the flat veil of the picture is gone,
// the row is a layer of its own, the veil is drawn by the row and reads the variable of the strength); without a height or with a veil word of its own, nothing of it - and on paper it is not drawn
$endRules = array_values( array_filter( $partRules['section'], static fn( array $rule ): bool => $rule['at'] === '' && str_starts_with( $rule['selector'], '.section-wrap--valign-end' ) && $rule['selector'] !== '.section-wrap--valign-end' ) );
$endState = [];

foreach( $endRules as $endRule ) {

	[ $endHead, $endTail ] = array_pad( explode( ' > ', $endRule['selector'], 2 ), 2, '' );
	$endState[$endHead] = ( $endState[$endHead] ?? 0 ) + 1;
	$endBody = $flat( $endRule['body'] );

	if( ( $endTail === '' && $endBody !== 'overflow:clip;' ) || ( str_ends_with( $endTail, '::after' ) && $endBody !== 'content:none;' ) || ( str_ends_with( $endTail, '.section-row' ) && $endBody !== 'isolation:isolate;' ) )
		$placeBad[] = 'the rule of the veil from the content '. $endRule['selector']. ' says '. $endBody;

	if( str_ends_with( $endTail, '::before' ) && ( preg_match( '/position:absolute;z-index:-\d+;[^}]*top:-[\d.]+rem;/', $endBody ) !== 1 || str_contains( $endBody, 'linear-gradient(transparent,var('. $dimmedBy. ')' ) === false ) )
		$placeBad[] = 'the veil of the row does not begin above it, below the writing, with the strength dim sets';
}

$endHead = (string) array_key_first( $endState );

// the state is a height and no veil word: the head names both classes, and no rule of end but the place holds more than that
if( count( $endState ) !== 1 || reset( $endState ) !== 4 || str_contains( $endHead, 'height-' ) === false || str_contains( $endHead, ':not(' ) === false || str_contains( $endHead, 'veil-' ) === false )
	$placeBad[] = 'the veil from the content is not four rules of one state - a height and no veil word';

if( count( array_filter( $partRules['section'], static fn( array $rule ): bool => str_starts_with( $rule['selector'], '.section-wrap--valign-end' ) && str_contains( $rule['selector'], 'height-' ) === false && trim( $rule['body'] ) !== 'justify-content: flex-end;' ) ) !== 0 )
	$placeBad[] = 'the place end draws a veil with no height';

if( count( array_filter( $partRules['section'], static fn( array $rule ): bool => $rule['at'] === '@media print' && str_contains( $rule['selector'], '.section-wrap-image + .section-row::before' ) && trim( $rule['body'] ) === 'display: none;' ) ) !== 1 )
	$placeBad[] = 'the veil of the row is drawn on paper';

$channels = static fn( string $colour ): array => [ hexdec( substr( $colour, 1, 2 ) ), hexdec( substr( $colour, 3, 2 ) ), hexdec( substr( $colour, 5, 2 ) ) ];
$veilOf = static fn( string $word ): array => preg_match( '/rgb\( (\d+) (\d+) (\d+) \/ (\.\d+) \)/', implode( ' ', array_column( array_filter( $partRules['section'], static fn( array $rule ): bool => $rule['selector'] === '.section-wrap--veil-'. $word && $rule['at'] === '' ), 'body' ) ), $found ) === 1 ? [ (int) $found[1], (float) $found[4] ] : [ 0, 0.0 ];
$underVeil = static fn( array $veilOfWord, int $picture ): int => (int) round( $picture * ( 1 - $veilOfWord[1] ) + $veilOfWord[0] * $veilOfWord[1] );

preg_match_all( '/--brand-(ink-base|ink-quiet-base): light-dark\( (#[0-9a-f]{6}), (#[0-9a-f]{6}) \)/', $nino, $inks, PREG_SET_ORDER );
$inkOf = array_column( $inks, null, 1 );

$leastBright = 21.0;
$onBlack = $underVeil( $veilOf( 'bright' ), 0 );

foreach( $inks as $ink )
	$leastBright = min( $leastBright, basisContrast( $channels( $ink[2] ), [ $onBlack, $onBlack, $onBlack ] ) );

$onWhiteLight = $underVeil( $veilOf( 'light' ), 255 );
$titleLight = isset( $inkOf['ink-base'] ) ? basisContrast( $channels( $inkOf['ink-base'][3] ), [ $onWhiteLight, $onWhiteLight, $onWhiteLight ] ) : 0.0;

if( count( $inks ) !== 2 || $veilOf( 'bright' )[0] < 128 || $leastBright < 4.5 || $titleLight < 3.0 || $veilOf( 'light' )[1] >= $veil[0] )
	$placeBad[] = 'the bright veil leaves '. sprintf( '%.2f', $leastBright ). ' : 1 to the dark writing over black, the light one '. sprintf( '%.2f', $titleLight ). ' : 1 to a large title over white';

if( $sectionSays( '.section-wrap--veil-bright > .section-wrap-image ~ .section-row', 'color-scheme' ) !== 'light' )
	$placeBad[] = 'the rows over a bright veil are not light';

check( 'the veil, the focus and the place of a section have their rules: the veil words after dim, one strength for the veil, dim and the fade, the focus read by the picture, the place after the height; a light veil keeps a large title and a bright one the dark writing legible ('. sprintf( '%.1f', $leastBright ). ' and '. sprintf( '%.1f', $titleLight ). ' : 1)'
	. ( $placeBad === [] ? '' : ' - '. implode( '; ', $placeBad ) ), $placeBad === [] );

// a card with a cover: the first child fills it, the veil begins at the first text and runs out above it, the text is dark scheme (after nothing that would give back the quiet ink - before .section-subtitle) while the card is not (its ring has the accent of the page),
// the caption is hidden, the card has the minimum height of the token, and on paper the picture and the veil are gone and the writing is black
$coverBad = [];
$coverAttribute = $schemas['section-col']['attributes']['cover'] ?? [];
$coverTokenOf = $read['groups']['section']['tokens']['section-col.cover'] ?? [];

if( ( $coverAttribute['type'] ?? '' ) !== 'bool' || ( $coverAttribute['default'] ?? null ) !== false || ( $coverAttribute['label']['de_DE'] ?? '' ) === '' || ( $coverAttribute['label']['en_US'] ?? '' ) === '' || ( $coverAttribute['label']['de_DE'] ?? '' ) === ( $coverAttribute['label']['en_US'] ?? '' )
	|| ( $coverAttribute['hint']['de_DE'] ?? '' ) === '' || ( $coverAttribute['hint']['en_US'] ?? '' ) === '' || ( $coverAttribute['hint']['de_DE'] ?? '' ) === ( $coverAttribute['hint']['en_US'] ?? '' ) )
	$coverBad[] = 'cover is no switch with a label and a hint in both languages';

if( ( $coverTokenOf['token'] ?? '' ) !== '--section-col-cover' || ( $coverTokenOf['kind'] ?? '' ) !== 'length' || ( $coverTokenOf['label']['de_DE'] ?? '' ) === '' || ( $coverTokenOf['label']['en_US'] ?? '' ) === '' )
	$coverBad[] = 'the minimum height of the card has no token with a label in both languages';

$coverRules = array_filter( $partRules['section'], static fn( array $rule ): bool => str_contains( $rule['selector'], '.section-col--cover' ) === true );
$coverIn = static fn( string $at, callable $test ): array => array_filter( $coverRules, static fn( array $rule ): bool => $rule['at'] === $at && $test( $rule ) === true );
$coverCard = $coverIn( '', static fn( array $rule ): bool => $rule['selector'] === '.section-col--cover' );
$coverCardBody = (string) ( array_values( $coverCard )[0]['body'] ?? '' );

if( count( $coverCard ) !== 1 || str_contains( $coverCardBody, 'min-height: var('. ( $coverTokenOf['token'] ?? '-' ). ')' ) === false || str_contains( $coverCardBody, 'overflow: hidden' ) === false || str_contains( $coverCardBody, 'color-scheme' ) === true || str_contains( $coverCardBody, 'outline' ) === true
	|| str_contains( $coverCardBody, 'isolation: isolate;' ) === false || str_contains( $coverCardBody, 'position: relative;' ) === false || str_contains( $coverCardBody, 'justify-content: flex-end;' ) === false )
	$coverBad[] = 'the card of a cover has no height from its token, no clip, no stacking context of its own, no foot for the text, or is dark itself (its ring would take the accent of the dark scheme)';

$coverFill = $coverIn( '', static fn( array $rule ): bool => str_ends_with( $rule['selector'], '> :first-child' ) && str_contains( $rule['body'], 'position: absolute;' ) && str_contains( $rule['body'], 'inset: 0;' ) );
$coverVeil = $coverIn( '', static fn( array $rule ): bool => str_ends_with( $rule['selector'], '> :first-child + *::before' ) );
$coverVeilBody = (string) ( array_values( $coverVeil )[0]['body'] ?? '' );

if( count( $coverFill ) !== 1 || count( $coverVeil ) !== 1 || str_contains( $coverVeilBody, 'position: absolute;' ) === false || str_contains( $coverVeilBody, 'linear-gradient(' ) === false || preg_match( '/margin-top: -\d/', $coverVeilBody ) !== 1
	|| str_contains( $coverVeilBody, 'inset: ' ) === true || array_key_first( $coverFill ) > array_key_first( $coverVeil ) || str_contains( $coverVeilBody, 'z-index: -1;' ) === false )
	$coverBad[] = 'the veil of a cover does not begin at the first element after the picture, or does not run out above it, or the picture does not fill the card';

// the veil is as strong as the quiet ink needs over white (4.5 : 1, read from the sheet), reaches below any text of the card (a height in the units of the window, not the length of its ramp), and is lifted above the text
$veilStrength = preg_match( '/rgb\( 0 0 0 \/ (\.\d+) \) (\S+) \)/', $coverVeilBody, $found ) === 1 ? [ (float) $found[1], $found[2] ] : [ 0.0, '' ];
$veilQuiet = isset( $inkOf['ink-quiet-base'] ) ? basisContrast( $channels( $inkOf['ink-quiet-base'][3] ), [ $underVeil( [ 0, $veilStrength[0] ], 255 ), $underVeil( [ 0, $veilStrength[0] ], 255 ), $underVeil( [ 0, $veilStrength[0] ], 255 ) ] ) : 0.0;
$veilLift = preg_match( '/margin-top: -(\S+);/', $coverVeilBody, $found ) === 1 ? $found[1] : '';

if( $veilQuiet < 4.5 || preg_match( '/(?:^|\s)height: (?:[1-9]\d{2,}|[2-9]\d)(?:vh|svh|dvh|lvh);/', $coverVeilBody ) !== 1 || (float) $veilLift <= 0.0 )
	$coverBad[] = 'the veil of a cover leaves '. sprintf( '%.2f', $veilQuiet ). ' : 1 to the quiet ink over white, or does not reach the foot of a tall card, or is not lifted above the text';

$coverDark = $coverIn( '', static fn( array $rule ): bool => str_contains( $rule['body'], 'color-scheme: dark;' ) );
$coverInk = $coverIn( '', static fn( array $rule ): bool => preg_match( '/(?:^|\s)color: var\(--brand-ink\);/', $rule['body'] ) === 1 );
$subtitleAt = array_keys( array_filter( $partRules['section'], static fn( array $rule ): bool => $rule['at'] === '' && $rule['selector'] === '.section-subtitle' ) )[0] ?? -1;

$inkSelector = (string) ( array_values( $coverInk )[0]['selector'] ?? '' );

// the ink is the one of the dark scheme and stands before the subtitle (which keeps its quiet one); a button, a link or a span, keeps its own ink
if( count( $coverDark ) !== 1 || count( $coverInk ) !== 1 || array_key_first( $coverDark ) > $subtitleAt || array_key_first( $coverInk ) > $subtitleAt || str_contains( (string) array_values( $coverDark )[0]['selector'], '> :where(' ) === false
	|| str_contains( $inkSelector, '> :where(' ) === false || preg_match( '/:not\( a, span \)/', $inkSelector ) !== 1 || str_contains( (string) array_values( $coverDark )[0]['selector'], ':not(' ) === true )
	$coverBad[] = 'the writing of a cover is not in the dark scheme with the ink of it, before the subtitle (which would turn into ink), or a button that stands in it has not its own ink';

$coverFitted = $coverIn( '', static fn( array $rule ): bool => str_ends_with( $rule['selector'], '> :first-child *' ) && str_contains( $rule['body'], 'height: 100%;' ) );
$coverRing = $coverIn( '', static fn( array $rule ): bool => str_contains( $rule['selector'], ':focus-visible' ) );
$coverRingBody = (string) ( array_values( $coverRing )[0]['body'] ?? '' );

if( count( $coverFitted ) !== 1 || count( $coverRing ) !== 1 || str_contains( $coverRingBody, 'outline: ' ) === false || preg_match( '/outline-offset: \d/', $coverRingBody ) !== 1 || str_contains( $coverRingBody, 'var(--brand-accent)' ) === false )
	$coverBad[] = 'the picture of a cover does not fill the card to its link, or a link of the picture has no ring of the page accent round the card (its own ring is clipped by the card and under the veil)';

$coverHide = $coverIn( '', static fn( array $rule ): bool => trim( $rule['body'] ) === 'display: none;' );

if( count( $coverHide ) !== 1 || str_contains( (string) array_values( $coverHide )[0]['selector'], '> :first-child >' ) === false )
	$coverBad[] = 'the caption of the picture of a cover is not hidden';

$coverPaper = $coverIn( '@media print', static fn( array $rule ): bool => str_contains( $rule['body'], 'display: none;' ) );
$paperInk = $coverIn( '@media print', static fn( array $rule ): bool => preg_match( '/(?:^|\s)color: #[0-9a-f]{3,6};/', $rule['body'] ) === 1 && str_contains( $rule['body'], 'min-height: ' ) );

if( count( $coverPaper ) !== 1 || str_contains( (string) array_values( $coverPaper )[0]['selector'], '::before' ) === false || in_array( '.section-col--cover > :first-child', array_map( 'trim', explode( ',', (string) array_values( $coverPaper )[0]['selector'] ) ), true ) === false || count( $paperInk ) !== 1 || str_contains( (string) array_values( $paperInk )[0]['selector'], '.section-col--cover > *' ) === false )
	$coverBad[] = 'on paper the picture and the veil of a cover are not gone, or its writing is not black without the height';

check( 'a card with a cover: its schema, its token, the picture that fills it, the veil from the first text, the writing in the dark scheme before the subtitle and the card not, the caption hidden, paper'. ( $coverBad === [] ? '' : ' - '. implode( '; ', $coverBad ) ), $coverBad === [] );

// a column that stands its last element at the foot: a switch with a label in both languages, the class only when it is on, the rule in the part of the section and no other class in it
$footBad = [];
$footAttribute = $schemas['section-col']['attributes']['foot'] ?? [];

if( ( $footAttribute['type'] ?? '' ) !== 'bool' || ( $footAttribute['default'] ?? null ) !== false || ( $footAttribute['label']['de_DE'] ?? '' ) === '' || ( $footAttribute['label']['en_US'] ?? '' ) === '' || ( $footAttribute['label']['de_DE'] ?? '' ) === ( $footAttribute['label']['en_US'] ?? '' ) )
	$footBad[] = 'foot is no switch with a label in both languages';

$footSite = basisSite( 'de_DE' );
$footColumn = static fn( string $attributes ): string => basisDraw( $footSite, '[section-wrap][section-row][section-col'. $attributes. '][text text="a"][button href="#" text="b"][/section-col][/section-row][/section-wrap]' );
$footOff = $footColumn( '' );
$footOn = $footColumn( ' foot' );

if( str_contains( $footOff, 'section-col--foot' ) === true || str_contains( $footOn, 'section-col--foot' ) === false || str_replace( ' section-col--foot', '', $footOn ) !== $footOff )
	$footBad[] = 'a column without foot is not the column it was, or foot adds more than its class';

$footRules = array_filter( $partRules['section'], static fn( array $rule ): bool => str_contains( $rule['selector'], '.section-col--foot' ) === true );

if( count( $footRules ) !== 1 || str_contains( (string) array_values( $footRules )[0]['selector'], ':last-child' ) === false || preg_match( '/:where\(\s*:not\(\s*\.section-col--beside\s*,\s*\.section-col--cover\s*\)\s*\)/', (string) array_values( $footRules )[0]['selector'] ) !== 1 || trim( (string) array_values( $footRules )[0]['body'] ) === '' )
	$footBad[] = 'the part of the section has no single rule for the last child of a column with foot that leaves beside and cover out, and in :where() keeps the weight of a class and a pseudo class: a picture to the edge stays at the edge';

check( 'a column with foot: its schema, the class only when it is on, the rule of the last child in the part of the section'. ( $footBad === [] ? '' : ' - '. implode( '; ', $footBad ) ), $footBad === [] );

// the header and the footer are built like a section: the same veil over a picture behind them (.75, and .82 with dim), the same three heights with the content in the middle, no picture on paper.
// What a rule says is read as rule: selector to declarations, with no regard to the blanks in either
$wrapBad = [];
$flat = static fn( string $text ): string => (string) preg_replace( '/\s+/', '', $text );
$says = static fn( string $group, string $selector, string $property, string $at = '' ): ?string => basisDeclared( $partRules[$group], $selector, $at )[$flat( $property )] ?? null;

foreach( [ 'header' => '.header-wrap', 'footer' => '.footer-wrap' ] as $wrapGroup => $wrapClass ) {

	foreach( [ $wrapClass. '-image::after' => '.75', $wrapClass. '--dim > '. $wrapClass. '-image::after' => '.82' ] as $veilOf => $strength )
		if( $says( $wrapGroup, $veilOf, 'background' ) !== $flat( 'rgb( 0 0 0 / '. $strength. ' )' ) )
			$wrapBad[] = $wrapGroup. ' has no veil of '. $strength. ' over its picture';

	// every height a wrap offers is a share of the window that rises with the option: what the share is, is the part's to say
	$heightLast = 0.0;

	foreach( array_values( array_diff( $schemas[$wrapGroup. '-wrap']['attributes']['height']['options'], [ 'auto' ] ) ) as $heightOf ) {

		$heightIs = preg_match( '/^(\d*\.?\d+)(?:vh|svh|dvh|lvh)$/', (string) $says( $wrapGroup, $wrapClass. '--height-'. $heightOf, 'min-height' ), $found ) === 1 ? (float) $found[1] : 0.0;

		if( $heightIs <= $heightLast )
			$wrapBad[] = $wrapGroup. ' has not the height '. $heightOf;

		$heightLast = $heightIs;
	}

	if( $says( $wrapGroup, $wrapClass. ':where( [class*="--height-"] )', 'justify-content' ) !== 'center' )
		$wrapBad[] = $wrapGroup. ' does not put its content in the middle of a height';

	if( $says( $wrapGroup, $wrapClass. '-image', 'display', '@media print' ) !== 'none' )
		$wrapBad[] = $wrapGroup. ' prints its picture';

	// the picture stands first and what is positioned after it is above it: the header is no stacking context, so that what a menu lays over the page below stays over it
	if( $says( $wrapGroup, $wrapClass, 'isolation' ) !== null || $says( $wrapGroup, $wrapClass. ':has( > '. $wrapClass. '-image )', 'isolation' ) !== null || $says( $wrapGroup, $wrapClass. '-image', 'z-index' ) !== null
		|| $says( $wrapGroup, $wrapClass, 'position' ) !== 'relative' || $says( $wrapGroup, $wrapClass. '-image', 'position' ) !== 'absolute'
		|| ( $says( $wrapGroup, $wrapClass. '-inner', 'position' ) ?? $says( $wrapGroup, $wrapClass. '-inner, .footer-legal', 'position' ) ) !== 'relative' )
		$wrapBad[] = $wrapGroup. ' is a stacking context, or does not keep its picture under what stands in it';
}

// a footer with no ground stands on the ground alt, one with a ground on the ground it says; the space above and below belongs to the header as it does to the footer
if( $says( 'footer', '.footer-wrap', 'background-color' ) !== 'var(--brand-ground-alt)' || $says( 'footer', '.footer-wrap:where( [class*="--ground-"] )', 'background-color' ) !== 'var(--brand-ground)'
	|| $says( 'header', '.header-wrap', 'padding-block' ) !== 'var(--header-wrap-space)' || str_contains( implode( ' ', array_keys( basisDeclared( $partRules['header'], '.header-wrap-inner' ) ) ), 'padding' ) === true )
	$wrapBad[] = 'a footer with no ground is not on the ground alt, or the space of the header is not the header\'s';

// a menu in a column of a row: the button stands where the column puts it - the margin that pushes it to the end is for the old line alone -, the open list is laid under the row, over the width
// of the row, and the row is what it is laid under; the header that is open and has a height keeps its line at the top; the box of the open list has no room of its own in the column
$columnOf = ':where( .header-nav:not( .header-nav--collapse-never, .header-wrap-inner .header-nav ) ) .header-nav-details[open]';

if( $says( 'header', $columnOf. ' > .header-nav-list', 'position' ) !== 'absolute' || $says( 'header', $columnOf. ' > .header-nav-list', 'inset-inline' ) !== '0' || $says( 'header', $columnOf. ' > .header-nav-list', 'top' ) !== $flat( 'calc( 100% + var(--header-nav-gap) )' )
	|| $says( 'header', '.header-nav-toggle', 'margin-inline-start' ) !== null
	|| $says( 'header', '.header-wrap-inner .header-nav-toggle', 'margin-inline-start' ) !== 'auto' || $says( 'header', '.header-wrap-inner > .header-nav', 'margin-inline-start' ) !== 'auto'
	|| $says( 'section', '.section-row', 'position' ) !== 'relative'
	|| $says( 'header', '.header-nav:not( .header-nav--collapse-always ) .header-nav-list', 'position', '@media (min-width: 768px) @supports selector( ::details-content )' ) !== 'static' )
	$wrapBad[] = 'a menu in a column does not lay its open list under the row, or keeps the margin of the old line';

if( $says( 'header', $columnOf. '::details-content', 'display', '@supports selector( ::details-content )' ) !== 'contents' )
	$wrapBad[] = 'the box of the open list of a menu in a column takes room of its own in the column';

foreach( [ [ '.header-wrap:has( .header-nav--collapse-always .header-nav-details[open] )', '' ], [ '.header-wrap:has( .header-nav:not( .header-nav--collapse-never ) .header-nav-details[open], [data-header-menu][open] )', '@media (max-width: 767.98px)' ], [ '.header-wrap:has( .header-nav:not( .header-nav--collapse-never ) .header-nav-details[open], [data-header-menu][open] )', '@supports not selector( ::details-content )' ] ] as [ $overlayOf, $overlayAt ] )
	if( $says( 'header', $overlayOf, 'justify-content', $overlayAt ) !== 'start' || $says( 'header', $overlayOf, 'position', $overlayAt ) !== 'fixed' )
		$wrapBad[] = 'the header that is open does not keep its line at the top where it has a height ('. ( $overlayAt === '' ? 'always' : $overlayAt ). ')';

// a column is as wide as its content, or takes the rest of the row, at every width: a size that is a number gives the share of the row back
$colFlex = [ '' => '' , 'm' => '@media (min-width: 768px)', 'l' => '@media (min-width: 1024px)' ];

foreach( $colFlex as $width => $colAt ) {

	$prefix = $width === '' ? '' : $width. '-';

	// at the widest the two weigh two classes, as the rule that gives a number of the middle width its share back does: the later one wins, so that "50 m:25 l:fill" fills
	$heavy = $width === 'l' ? '.section-col' : '';

	if( $says( 'section', $heavy. '.section-col--'. $prefix. 'size-auto', 'flex', $colAt ) !== '01auto' || $says( 'section', $heavy. '.section-col--'. $prefix. 'size-fill', 'flex', $colAt ) !== '110' )
		$wrapBad[] = 'a column of size '. $prefix. 'auto or '. $prefix. 'fill is not as wide as its content or the rest of the row';

	if( $width !== '' && $says( 'section', '.section-col:where( [class*="--'. $prefix. 'size-"] ):not( .section-col--'. $prefix. 'size-auto, .section-col--'. $prefix. 'size-fill )', 'flex', $colAt ) !== '00var(--section-col--w)' )
		$wrapBad[] = 'a column of a size '. $prefix. 'that is a number does not take the share of the row back from auto or fill';
}

if( $says( 'section', '.section-col', 'flex' ) !== '00var(--section-col--w)' || str_contains( (string) $says( 'section', '.section-col', '--section-col--w' ), 'var(--section-col--n)' ) === false )
	$wrapBad[] = 'a column has not the share of the row as its width';

check( 'the parts of the header and of the footer: the veil, the heights, the picture behind the rows and no stacking context, no picture on paper, the ground alt of a footer, the open list of a menu in a column, the header that is open with a height and the columns auto and fill at every width'. ( $wrapBad === [] ? '' : ' - '. implode( '; ', $wrapBad ) ), $wrapBad === [] );

// the fill of a section: a section that says no ground paints the ground of the brand unless the ground it stands on says another (a gradient: transparent), a look of a pool (the sheet laid over the section above) has no fill of its own and stands on it.
// Worked out of the classes the drawer writes and the rules of the part as a browser meets them: the longhand and the shorthand, in any at-rule that is not paper, the fallback or forced colours,
// the rule of the higher specificity, then the later
$matches = static function( string $compound, string $class ) use ( &$matches ): bool {

	$words = explode( ' ', $class );
	$rest = trim( $compound );

	while( $rest !== '' ) {

		if( preg_match( '/^\.([\w-]+)\s*/', $rest, $found ) === 1 )
			$ok = in_array( $found[1], $words, true );
		else if( preg_match( '/^\[class(\$|\*)="([^"]*)"\]\s*/', $rest, $found ) === 1 )
			$ok = $found[1] === '$' ? str_ends_with( $class, $found[2] ) : str_contains( $class, $found[2] );
		else if( preg_match( '/^:(where|not)\( ((?:[^()]|\((?:[^()])*\))*) \)\s*/', $rest, $found ) === 1 ) {

			$any = false;

			foreach( explode( ', ', $found[2] ) as $item )
				$any = $any || $matches( $item, $class );

			$ok = $found[1] === 'where' ? $any : $any === false;
		}
		else
			return false;

		if( $ok === false )
			return false;

		$rest = substr( $rest, strlen( $found[0] ) );
	}

	return true;
};
$sectionFill = static function( string $class ) use ( $partRules, $matches ): array {

	$fill = null;
	$best = [ -1, -1 ];

	foreach( $partRules['section'] as $order => $rule ) {

		if( preg_match( '/print|supports not|forced-colors/', $rule['at'] ) === 1 || $matches( $rule['selector'], $class ) === false )
			continue;

		$declared = basisDeclared( [ $rule ], $rule['selector'], $rule['at'] );
		$value = $declared['background-color'] ?? $declared['background'] ?? null;
		// :where( ) weighs nothing, whatever stands in it, a :not( ) outside it weighs one
		$weighed = (string) preg_replace( '/:where\( (?:[^()]|\((?:[^()])*\))* \)/', '', $rule['selector'] );
		$specificity = (int) preg_match_all( '/\.[\w-]+|\[/', $weighed ) + (int) preg_match_all( '/:not\(/', $weighed );

		if( $value !== null && [ $specificity, $order ] > $best ) {

			$best = [ $specificity, $order ];
			$fill = $value;
		}
	}

	return [ $fill, $best[0] ];
};
$fillBad = [];
$bare = basisFirstClass( $behind( 'section-wrap', '' ) );
[ $bareFill, $bareWeight ] = $sectionFill( $bare );
$marker = preg_match( '/(--brand-[a-z-]+):\s*transparent;/', $nino, $markerFound ) === 1 ? $markerFound[1] : '';
$groundFill = 'var(--brand-ground)';

if( $bare !== 'section-wrap' || $marker === '' || $bareFill !== 'var('. $marker. ','. $groundFill. ')' )
	$fillBad[] = 'a section with no ground does not paint what the gradient ground of Nino.css says, with the ground of the brand where it says none';

// a look of the section is one class and comes after the part: the fill of a section with no ground weighs no more, or it would cover the fill of a look
if( $bareWeight !== 1 )
	$fillBad[] = 'the fill of a section with no ground weighs '. $bareWeight. ' classes, more than a look of the section';

foreach( array_diff( $schemas['section-wrap']['attributes']['ground']['options'], [ $schemas['section-wrap']['attributes']['ground']['default'] ] ) as $word )
	if( $sectionFill( basisFirstClass( $behind( 'section-wrap', 'ground="'. $word. '"' ) ) )[0] !== $groundFill )
		$fillBad[] = 'a section on the ground '. $word. ' does not paint its ground';

check( 'a section with no ground paints what the gradient ground of Nino.css says and, where it says none, the ground of the brand; a section with a ground word paints that ground: a look that has no fill of its own stands on it'. ( $fillBad === [] ? '' : ' - '. implode( '; ', $fillBad ) ), $fillBad === [] );

// an element - a, p, li, img - is met only below a component that holds nothing: a container never styles what the page put into it
$leaves = array_keys( array_filter( $schemas, static fn( array $schema ): bool => isset( $schema['offers'] ) === false ) );
$owner = static function( string $class ) use ( $schemas ): ?string {

	$found = null;

	foreach( array_keys( $schemas ) as $component )
		if( ( $class === $component || str_starts_with( $class, $component. '-' ) ) && strlen( (string) $found ) < strlen( $component ) )
			$found = $component;

	return $found;
};
$elements = [];

foreach( $partRules as $partGroup => $groupRules )
	foreach( $groupRules as $rule ) {

		if( str_starts_with( $rule['selector'], '@' ) === true || $rule['selector'] === ':root' )
			continue;

		foreach( preg_split( '/,(?![^(]*\))/', $rule['selector'] ) ?: [] as $selector ) {

			// what is only a state or a part of a thing is not a thing: the pseudo-classes and elements and the attributes are cut away
			$plain = (string) preg_replace( [ '/::?[a-z-]+\((?:[^()]|\([^()]*\))*\)/', '/::?[a-z-]+/', '/\[[^\]]*\]/' ], '', $selector );
			$seen = [];

			foreach( preg_split( '/\s*[>+~]\s*|\s+/', trim( $plain ) ) ?: [] as $compound ) {

				preg_match_all( '/\.([a-z][a-z0-9-]*)/', $compound, $classes );
				$classes = array_map( $owner, $classes[1] );
				$typed = preg_match( '/^[a-z][a-z0-9]*(?=[.#]|$)/', $compound ) === 1;

				if( $typed === true && array_intersect( array_merge( $seen, $classes ), $leaves ) === [] )
					$elements[] = $partGroup. ': '. trim( $selector );

				$seen = array_merge( $seen, $classes );
			}
		}
	}
check( 'an element selector (a, p, li, img, ul) stands below a component that holds nothing, or beside its class - no container styles what the page put into it'. ( $elements === [] ? '' : ' - '. implode( '; ', array_slice( array_unique( $elements ), 0, 5 ) ) ), $elements === [] );

// the parts in the bundle, and the hook that asks for them
$bundle = $appData['/nino/html/assets']['/.cache/style.css'] ?? [];
sort( $bundle );
check( 'the thirteen standard parts are in the style bundle, once each, as files of the feature', array_map( static fn( string $path ): string => substr( $path, strlen( $GLOBALS['basisUri']. '/groups/' ) ), $bundle ) === [ 'accordion/part/part.css', 'button/part/part.css', 'collection/part/part.css', 'footer/part/part.css', 'header/part/part.css', 'icon/part/part.css', 'image/part/part.css', 'locale/part/part.css', 'loop/part/part.css', 'quote/part/part.css', 'section/part/part.css', 'table/part/part.css', 'text/part/part.css' ]
	&& array_filter( $bundle, static fn( string $path ): bool => is_file( $GLOBALS['root']. $path ) === false ) === [] );

// the loop: the box a mark asks for round a round stands in no layout, a round that is hidden is out of it - and on paper every round is shown
$loopCss = (string) file_get_contents( $basisDir. '/groups/loop/part/part.css' );
preg_match( '/@media print\s*\{(.*)\}\s*$/s', $loopCss, $loopPrint );
check( 'a round that a mark hides stays hidden: the box that is out of the layout and the hidden round both say none, the text of an empty loop takes the line, and on paper the hidden round is shown too',
	preg_match( '/\.collection-item\s*\{\s*display:\s*contents;/', $loopCss ) === 1 && preg_match( '/\.collection-item\[hidden\]\s*\{\s*display:\s*none;/', $loopCss ) === 1
	&& preg_match( '/\.collection-empty\s*\{[^}]*width:\s*100%/', $loopCss ) === 1
	&& isset( $loopPrint[1] ) === true && preg_match( '/\.collection-item\[hidden\]\s*\{\s*display:\s*contents/', $loopPrint[1] ) === 1 );

// The mark of a quote as the delivered bundle has it: the rules of every part in the order the bundle holds them, a selector of a list counted as its own rule, the later declaration over the earlier one (the selectors are equal, so
// is their specificity). The mark is the opening mark of the language of the element, whatever the language is (quotes: auto, content: open-quote), and the depth goes back by
// no-close-quote after the words - without it the second quotation of a page opens with the single mark. A rule after the part that sets another mark, or none, shows here
$bundleRules = [];

foreach( $bundle as $bundlePath )
	$bundleRules = array_merge( $bundleRules, basisRules( (string) file_get_contents( $GLOBALS['root']. $bundlePath ) ) );

$lastOf = static function( string $selector, string $property ) use ( $bundleRules ): string {

	$value = '';

	foreach( $bundleRules as $rule )
		if( $rule['at'] === '' && in_array( $selector, array_map( 'trim', explode( ',', $rule['selector'] ) ), true ) === true )
			foreach( explode( ';', $rule['body'] ) as $declaration )
				if( str_starts_with( trim( $declaration ), $property. ':' ) === true )
					$value = trim( substr( trim( $declaration ), strlen( $property ) + 1 ) );

	return $value;
};
check( 'the mark of a quote is open-quote of the language of the text, and the words close it with no-close-quote: the last rule of the bundle for each of them says so, and no rule names another mark',
	$lastOf( '.quote-text', 'quotes' ) === 'auto' && $lastOf( '.quote-text::before', 'content' ) === 'open-quote' && $lastOf( '.quote-text::after', 'content' ) === 'no-close-quote'
	&& array_filter( $bundleRules, static fn( array $rule ): bool => str_contains( $rule['selector'], '.quote-text' ) === true && preg_match( '/(?:^|; )quotes: (?!auto(?:;|$))/', $rule['body'] ) === 1 ) === [] );

$asked = new \ArrayObject();
$themed = ninoSandbox( 'basis-theme' );
$themed['./nino/filesystem/path'] = $root;
$themed['/nino/modules'] = [ '\\Nino\\Modules\\Basis' ];
\Nino\Callbacks::registerCallback( $themed, \Nino\Components::PARTS, static function( array &$appData, array $answer ) use ( $asked, $basisUri ): array {

	$asked[] = $answer['group'];

	// the text part is taken away, the image part is another file of the feature, the section part is answered with a file that is no feature's
	return match( $answer['group'] ) {
		'text'		=> [ 'css' => '' ] + $answer,
		'image'		=> [ 'css' => $basisUri. '/groups/button/part/part.css' ] + $answer,
		'section'	=> [ 'css' => '/assets/image.css' ] + $answer,
		default		=> $answer,
	};
} );
\Nino\Features::registerComponents( $themed );
\Nino\Features::registerParts( $themed );
$themedBundle = $themed['/nino/html/assets']['/.cache/style.css'];
$themedSaid = ninoWarnings();
check( 'a theme is asked for each of the thirteen parts and may replace one (a file the bundle holds already stands once), take one away - and an answer that is no stylesheet of a feature is said once and leaves the standard part', count( $asked ) === 13 && array_diff( [ 'accordion', 'button', 'collection', 'footer', 'header', 'icon', 'image', 'locale', 'loop', 'quote', 'section', 'table', 'text' ], $asked->getArrayCopy() ) === []
	&& count( $themedBundle ) === 11 && count( array_keys( $themedBundle, $basisUri. '/groups/button/part/part.css', true ) ) === 1 && in_array( $basisUri. '/groups/section/part/part.css', $themedBundle, true ) === true
	&& array_filter( $themedBundle, static fn( string $path ): bool => str_contains( $path, '/text/part' ) || str_contains( $path, '/image/part' ) || str_contains( $path, '/assets/' ) ) === []
	&& count( $themedSaid ) === 1 && str_contains( $themedSaid[0], 'section' ) );
\Nino\Filesystem::removeDir( ninoSandboxDir( $themed ) );

// --- D. Both states --------------------------------------------------------------------------------------

echo "\nD. Both states: the names basis has and the names it does not\n";

$sources = [
	'text'		=> '[text /template/page-basis/hero/title]',
	'button'	=> '[button /template/page-basis/hero/start href="/x"]',
	'image'		=> '[image /logo]',
	'spacer'	=> '[spacer size="2"]',
	'html'		=> '[html]<p>x</p>[/html]',
];
$off = basisSite( 'de_DE', false );
$on = basisSite();
$states = [];
$quiet = [];

foreach( $sources as $name => $source ) {

	ninoWarnings();
	$before = \Nino\Html::renderSource( $off, $source, [ 'template' => 'page-basis' ] );
	$saidOff = ninoWarnings();
	$after = \Nino\Html::renderSource( $on, $source, [ 'template' => 'page-basis' ] );
	$saidOn = ninoWarnings();
	$states[$name] = $before === '' && $after !== '' && preg_match( '/class="'. preg_quote( $name, '/' ). '[" ]/', $after ) === 1;
	$quiet[$name] = count( $saidOff ) === 1 && str_contains( $saidOff[0], '"'. $name. '"' ) && $saidOn === [];
}
check( 'where basis is off text, button, image, spacer and html are names nobody registered: nothing is drawn and the log says so once for each; where it is on the register draws each with the class of its name and the log says nothing',
	array_filter( $states ) === $states && array_filter( $quiet ) === $quiet );

// A page of the first releases: it calls [title] and the five. [title] is no name of basis, so the page is drawn without it in
// either state; the rest of the page is the register's where basis is on and is not drawn where it is off. A request says an
// unknown name once, so each state is a site of its own
$page = "<main>\n[title /template/page-basis/hero/title]\n". implode( "\n", $sources ). "\n</main>";
$pageSites = [ 'off' => basisSite( 'de_DE', false ), 'on' => basisSite() ];
ninoWarnings();
$pageOff = \Nino\Html::renderSource( $pageSites['off'], $page, [ 'template' => 'page-basis' ] );
$saidPageOff = ninoWarnings();
$pageOn = \Nino\Html::renderSource( $pageSites['on'], $page, [ 'template' => 'page-basis' ] );
$saidPageOn = ninoWarnings();
check( 'a page that calls [title] and the five: without basis it is the page with its six calls left out and one line in the log for each, with basis the five are drawn by the register and [title] alone is left out and said once',
	$pageOff === '<main>'. str_repeat( "\n", 7 ). '</main>' && count( $saidPageOff ) === 6 && str_contains( $saidPageOff[0], '"title"' )
	&& str_starts_with( $pageOn, "<main>\n\n" ) && str_ends_with( $pageOn, "\n</main>" ) && count( $saidPageOn ) === 1 && str_contains( $saidPageOn[0], '"title"' )
	&& array_filter( array_keys( $sources ), static fn( string $name ): bool => preg_match( '/class="'. preg_quote( $name, '/' ). '[" ]/', $pageOn ) !== 1 ) === [] );

// --- E. What must never be read -------------------------------------------------------------------------------

echo "\nE. What a value must never do\n";

$evil = [
	'a call'			=> '[template /templates/x] [section-title text="called"]',
	'a fill'			=> '[[/project/company/general/name]] [[content]] [[class]]',
	'a quote'			=> '"><script>alert(1)</script>\' onmouseover="x()',
	'a null byte'		=> "a\0b<scr\0ipt>x()</scr\0ipt>",
	'a megabyte'		=> str_repeat( 'x [y] ', 175000 ),
];
$element = static fn( string $value ): array => [ 'uri' => '/p', 'id' => 1, 'element' => [ 'f' => $value, 'h' => $value ], 'model' => [ 'f' => [ 'type' => 'string' ], 'h' => [ 'type' => 'string' ] ] ];
// What a page is made of is what a browser reads of it: no script, no frame, no attribute that runs, whatever the text says
$clean = static function( string $html ): bool {

	$document = new \DOMDocument();
	@$document->loadHTML( '<?xml encoding="utf-8"?><body>'. $html. '</body>', LIBXML_NOERROR | LIBXML_NOWARNING );

	foreach( $document->getElementsByTagName( '*' ) as $element ) {

		if( in_array( $element->nodeName, [ 'script', 'iframe', 'style', 'object', 'embed', 'form', 'input' ], true ) === true )
			return false;

		foreach( $element->attributes as $attribute )
			if( str_starts_with( $attribute->nodeName, 'on' ) === true || in_array( $attribute->nodeName, [ 'src', 'href', 'class', 'alt', 'id', 'width', 'height', 'loading', 'decoding', 'lang', 'hreflang', 'aria-label', 'aria-current', 'aria-hidden', 'target', 'rel', 'type', 'popover', 'popovertarget', 'popovertargetaction' ], true ) === false )
				return false;
	}

	return str_contains( $html, 'Söhne' ) === false;
};
$bad = [];

foreach( $evil as $label => $value ) {

	$context = [ 'element' => $element( $value ) ];
	ninoWarnings();

	foreach( [
		'section-title'		=> '[section-title .f]',
		'section-subtitle'	=> '[section-subtitle .f]',
		'text'				=> '[text .f]',
		'button'			=> '[button .f href="/x"]',
		'an alt text'		=> '[image /logo alt=".f"]',
		'a caption'			=> '[image /logo caption=".f"]',
		'an alt text of a logo'	=> '[footer-logo /logo alt=".f"]',
		'the words of a quote'	=> '[quote .f]',
		'the name of a quote'	=> '[quote text="x" name=".f"]',
		'the role of a quote'	=> '[quote text="x" name="n" role=".f"]',
		'the address of a quote'	=> '[quote text="x" name="n" href=".f"]',
		'the portrait of a quote'	=> '[quote text="x" name="n" image=".f"]',
	] as $where => $source ) {

		$html = basisDraw( $appData, $source, $context );

		if( $clean( $html ) === false || strlen( $html ) > 7 * strlen( $value ) + 400 )
			$bad[] = $where. ' with '. $label;
	}

	$warned = ninoWarnings();

	if( $warned !== [] )
		$bad[] = $label. ' was said in the log';
}
check( 'a text, a field, an alt text, a caption, a label and the words, the name, the role, the address and the portrait of a quote that spell a call, a fill, a quote, a null byte or fill a megabyte come out as text - nothing is read, nothing is drawn but what was asked, nothing stands as a tag'. ( $bad === [] ? '' : ' - '. implode( '; ', array_slice( $bad, 0, 5 ) ) ), $bad === [] );

// the same words stored as the Text panel stores them - entities for the angle brackets, the quotes and the square brackets - and written raw by a hand that bypassed it,
// read through the key of a text and through ~name: they are text, and what the entities spell is the text they spell
$stored = [
	'stored with entities'	=> '&lt;script&gt;alert(1)&lt;/script&gt; &quot;&gt;&lt;img src=x onerror=alert(1)&gt; &#91;template /templates/x&#93; &#91;&#91;/project/company/general/name&#93;&#93; &#91;section-title text=&quot;called&quot;&#93;',
	'stored raw'			=> '<script>alert(1)</script> "><img src=x onerror=alert(1)> [template /templates/x] [section-title text="called"]',
	'stored as control entities'	=> 'a&#1;b&#x7f;c&#0;d&#x1f;e <b>f&#x7f;g</b>',
	'stored with a control'	=> "a&#0;b\0c&#7;d<scr\0ipt>x()</scr\0ipt>",
];
$bad = [];

foreach( $stored as $label => $value ) {

	$keyed = basisSite();
	\Nino\Html::addFills( $keyed, [ '/template/page-basis/ev/t' => $value, '/template/page-basis/ev/blocks' => '<p>'. $value. '</p>' ], 'de_DE' );
	ninoWarnings();

	foreach( [
		'section-title'		=> '[section-title /template/page-basis/ev/t]',
		'section-subtitle'	=> '[section-subtitle /template/page-basis/ev/t]',
		'text'				=> '[text /template/page-basis/ev/blocks]',
		'button'			=> '[button /template/page-basis/ev/t href="/x"]',
		'an alt text'		=> '[image /logo alt="/template/page-basis/ev/t"]',
		'a caption'			=> '[image /logo caption="/template/page-basis/ev/t"]',
		'a logo'			=> '[footer-logo /logo alt="/template/page-basis/ev/t"]',
		'html'				=> '[html]<p>[[/template/page-basis/ev/t]]</p>[/html]',
		'a title in a link'	=> '[section-title /template/page-basis/ev/t href="page:/contact"]',
	] as $where => $source ) {

		$html = basisDraw( $keyed, $source );

		if( $clean( $html ) === false || preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $html ) === 1 )
			$bad[] = $where. ' with '. $label;
	}

	if( ninoWarnings() !== [] )
		$bad[] = $label. ' was said in the log';
}
check( 'a text that was stored - with entities, raw, with a control character - and is read through a key or ~name comes out as text in a title, a text, a button, an alt text, a caption and a block of html'. ( $bad === [] ? '' : ' - '. implode( '; ', array_slice( $bad, 0, 5 ) ) ), $bad === [] );

// the title of a menu: as the lines of the menu say it, whatever it holds
$lines = new \ArrayObject();
\Nino\Callbacks::registerCallback( $appData, '/nino/navigation/lines', static function( array &$appData, array $args ) use ( $lines ): array {

	foreach( $lines as $line )
		$args['lines'][] = $line;

	return $args;
} );
$bad = [];

foreach( $evil as $label => $value ) {

	$lines->exchangeArray( [ '/evil:'. $value, '/second:fine', '/blank:   ', ':'. $value ] );
	unset( $appData[\Nino\Components::OPTIONS] );
	$html = basisDraw( $appData, '[footer-nav][footer-nav menu="footer"][header-nav]' );

	if( $clean( $html ) === false || str_contains( $html, "\0" ) === true || str_contains( $html, 'fine' ) === false || str_contains( $html, 'blank' ) === true )
		$bad[] = $label;
}
check( 'the title of an entry of a menu that spells a call, a fill, a quote, a null byte or fills a megabyte is text in the list; an entry with no title is none; no bracket is left to read'. ( $bad === [] ? '' : ' - '. implode( ', ', $bad ) ), $bad === [] );
$lines->exchangeArray( [ '/x:[a] [[b]]' ] );
check( 'every bracket of a title is an entity', str_contains( basisDraw( $appData, '[footer-nav]' ), '&#91;a&#93; &#91;&#91;b&#93;&#93;' ) );
$lines->exchangeArray( [] );

// what the feature writes itself - the alt text stored with a picture, the name of a language - has no control character, whatever was stored
$control = basisSite();
$control['/nino/html/images']['/logo']['alt'] = [ 'de_DE' => "L\0o\x01go<b>" ];
\Nino\Html::addFills( $control, [ '/_nino/locale/de_DE/name' => "De\0ut\x07sch" ], '*' );
$written = basisDraw( $control, '[image /logo][footer-logo /logo][footer-legal]' );
check( 'the alt text stored for a picture and the name of a language are written with no null byte and no control character, and what is left of them is text', preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $written ) !== 1 && substr_count( $written, 'alt="Logo&lt;b&gt;"' ) === 2 && str_contains( $written, '>Deutsch</span>' ) );

// an address that is none is no link: the button is a span, the title and the image have no anchor
$addresses = [ 'javascript:alert(1)', '//evil.test/x', '/\\evil.test', "java\tscript:alert(1)", "/ok\x01", "data:text/html,x", 'vbscript:x' ];
$bad = [];

foreach( $addresses as $address ) {

	$context = [ 'element' => $element( $address ) ];
	$html = basisDraw( $appData, '[button text="Go" href=".f"][section-title text="T" href=".f"][image /logo href=".f"]', $context );

	if( str_contains( $html, '<span class="button">Go</span>' ) === false || str_contains( $html, '<a ' ) === true || str_contains( $html, 'href=' ) === true )
		$bad[] = $address;
}
check( 'an address with javascript:, //host, a backslash, a scheme that is none or a control character is no link: the button is a span, the title and the picture have no anchor'. ( $bad === [] ? '' : ' - '. implode( ', ', $bad ) ), $bad === [] );
check( 'an address a browser may take is a link, with its characters escaped', basisDraw( $appData, '[button text="Go" href="https://example.test/?a=1&b=\'2\'"]' ) === '<a class="button" href="https://example.test/?a=1&amp;b=&#039;2&#039;">Go</a>' );

// --- F. The fixture page, drawn in both languages --------------------------------------------------------

echo "\nF. The fixture page, drawn in both languages\n";

$pages = [];

foreach( [ 'de_DE', 'en_US' ] as $locale ) {

	$site = basisSite( $locale );
	$pages[$locale] = basisDraw( $site, (string) file_get_contents( $fixtureDir. '/page.tpl' ) );

	$said = ninoWarnings();
	check( 'the page of '. $locale. ' is drawn with one thing said in the log: its picture that is a link and has no alt text', count( $said ) === 1 && str_contains( $said[0], 'no alt text' ) && str_contains( $said[0], 'story/photo' ) );
}

if( is_string( $record ) === true ) {

	is_dir( $record ) === true || mkdir( $record, 0755, true );

	foreach( $pages as $locale => $page )
		file_put_contents( $record. '/page.'. $locale. '.html', $page );

	echo 'recorded '. count( $pages ). " files\n";
	exit( 0 );
}

foreach( $pages as $locale => $page ) {

	// The names of the menus are the words of the feature, which the page shows as its install/text has them
	$expected = (string) @file_get_contents( $fixtureDir. '/page.'. $locale. '.html' );
	check( 'the page of '. $locale. ' is drawn byte for byte as tests/fixtures/basis/page.'. $locale. '.html has it ('. strlen( $page ). ' bytes)', $expected !== '' && basisDrawnAs( $page, $expected, array_values( include $basisDir. '/install/text/'. $locale. '.php' ) ) === true );
}

// The table, its row and its cell, the list and the filter are the components this page does not call: a call would change the bytes of the recorded pages, and basis-table-smoke and basis-collections-smoke draw them
$allCalled = [];
foreach( array_diff_key( $schemas, [ 'table' => true, 'table-row' => true, 'table-cell' => true, 'collection-list' => true, 'collection-filter' => true ] ) as $name => $schema )
	if( preg_match( '/\['. preg_quote( $name, '/' ). '[\s\]\/]/', (string) file_get_contents( $fixtureDir. '/page.tpl' ) ) !== 1 )
		$allCalled[] = $name;
check( 'the fixture page calls every one of the components but the table, its row and its cell, the list and the filter'. ( $allCalled === [] ? '' : ' - '. implode( ', ', $allCalled ) ), $allCalled === [] );
check( 'a card is a column: one h1 on the page, three cards in one row, the whole card a link where it says link', substr_count( $pages['de_DE'], '<h1' ) === 1 && substr_count( $pages['de_DE'], 'section-col--look-card' ) === 3 && substr_count( $pages['de_DE'], 'section-col--link' ) === 1 );

// --- H. The demos of the groups --------------------------------------------------------------------------

echo "\nH. The demos: a piece of a page for each group, read and drawn\n";

$demoSite = basisSite( 'en_US' );
$demoSource = static fn( string $group ): string => (string) \Nino\Components::groups( $demoSite )[$group]['demo'];
$demoGroups = array_keys( BASIS_COMPONENTS );

check( 'the folders hand over a demo for each of the thirteen groups, and nothing is refused for it', $read['rejected'] === [] && array_column( $read['groups'], 'demo' ) !== [] && count( array_filter( array_column( $read['groups'], 'demo' ), static fn( string $text ): bool => $text !== '' ) ) === 13
	&& array_map( $demoSource, $demoGroups ) === array_map( static fn( string $group ): string => (string) file_get_contents( $basisDir. '/groups/'. $group. '/demo.tpl' ), $demoGroups ) );

$demoProblems = [];
$demoSeen = [];

foreach( BASIS_COMPONENTS as $group => $members ) {

	$source = $demoSource( $group );
	$notes = [];
	$tree = \Nino\Markup::parse( $source, \Nino\Components::containers( $demoSite ), $notes );

	if( $notes !== [] )
		$demoProblems[] = $group. ' is read with a note: '. $notes[0]['code'];

	if( \Nino\Components::demoProblem( $source, array_keys( $schemas ) ) !== null )
		$demoProblems[] = $group. ' breaks the rule of its file: '. \Nino\Components::demoProblem( $source, array_keys( $schemas ) );

	// Every call of the demo, in the order of the document: name => the attributes of each
	$calls = [];
	$walk = static function( array $nodes ) use ( &$walk, &$calls ): void {

		foreach( $nodes as $node )
			if( isset( $node['n'] ) === true ) {

				$calls[$node['n']][] = $node['a'];
				$walk( (array) $node['c'] );
			}
	};
	$walk( $tree );
	$demoSeen[$group] = $calls;

	// Every component of the group is in it
	foreach( $members as $name )
		if( isset( $calls[$name] ) === false )
			$demoProblems[] = $group. ' does not call '. $name;

	// Where a token hangs on a choice of its component - section-row.gap on the gap of a row - every value of the choice is in it, a default one as a call that does not say it
	foreach( \Nino\Components::groups( $demoSite )[$group]['tokens'] as $key => $token ) {

		[ $name, $word ] = explode( '.', $key );
		$declared = $schemas[$name]['attributes'][$word] ?? null;

		if( $declared === null || $declared['type'] !== 'choice' )
			continue;

		foreach( $declared['options'] as $value ) {

			$found = array_filter( $calls[$name] ?? [], static fn( array $attributes ): bool => ( $attributes[$word] ?? $declared['default'] ) === $value );

			if( $found === [] )
				$demoProblems[] = $group. ': '. $key. ' has no call with '. $word. '="'. $value. '"';
		}
	}

	// ...and every look of a component of the group, the regular one as a call that names none
	foreach( $members as $name )
		foreach( $schemas[$name]['looks'] as $look ) {

			$found = array_filter( $calls[$name] ?? [], static fn( array $attributes ): bool => ( $attributes['look'] ?? 'regular' ) === $look );

			if( $found === [] )
				$demoProblems[] = $group. ': '. $name. ' has no call of the look '. $look;
		}
}
$demoTones = array_unique( array_column( $demoSeen['button']['button'] ?? [], 'tone' ) );
sort( $demoTones );
check( 'the demo of the buttons shows every weight, and the ground dark as well as the light one', $demoTones === [ 'outline', 'primary', 'quiet', 'secondary' ] && in_array( 'dark', array_column( $demoSeen['button']['section-wrap'] ?? [], 'ground' ), true ) === true && in_array( 'base', array_column( $demoSeen['button']['section-wrap'] ?? [], 'ground' ), true ) === true );
check( 'each demo is read with no note, calls every component of its group, and shows every value of a choice a token hangs on and every look: the schema says which ('. count( $demoSeen ). ' demos)'
	. ( $demoProblems === [] ? '' : ' - '. implode( '; ', array_slice( $demoProblems, 0, 6 ) ) ), $demoProblems === [] );

// Drawn the way a caller draws it: renderSource() with nothing of the project's but its menus
ninoWarnings();
$drawProblems = [];

foreach( BASIS_COMPONENTS as $group => $members ) {

	$html = \Nino\Html::renderSource( $demoSite, $demoSource( $group ) );

	if( $html === '' )
		$drawProblems[] = $group. ' draws nothing';

	// The loop draws no element of its own: its demo draws the section it holds, once for each round
	foreach( $members as $name )
		if( $name !== 'collection' && preg_match( '/class="'. preg_quote( $name, '/' ). '[ "]/', $html ) !== 1 )
			$drawProblems[] = $group. ' draws no '. $name;

	// What the project holds - the company in the copyright line apart, which is a component's own - is not in it, and a reference is not left written
	if( str_contains( $html, '/nino/placeholder/' ) === true || str_contains( $html, '[' ) === true || str_contains( $html, 'logo.png' ) === true )
		$drawProblems[] = $group. ' leaves a reference, a bracket or a picture of the project in the page';
}
$demoWarnings = ninoWarnings();
check( 'each demo is drawn by renderSource(), with every component of its group in the page, no picture of the project and nothing said in the log'. ( $drawProblems === [] ? '' : ' - '. implode( '; ', array_slice( $drawProblems, 0, 6 ) ) ), $drawProblems === [] && $demoWarnings === [] );

$landscape = \Nino\Html::renderSource( $demoSite, '[image /nino/placeholder/landscape decorative]' );
check( 'a placeholder is a picture of the kernel: a data: address with its size, in the figure, whatever slots the project has - even one of the same uri', str_contains( $landscape, '<img src="data:image/svg+xml;base64,' ) && str_contains( $landscape, ' width="800" height="600"' )
	&& ( static function() use ( $demoSite ): bool {

		$demoSite['/nino/html/images']['/nino/placeholder/landscape'] = [ 'label' => 'x', 'width' => 1, 'height' => 1, 'filename' => 'logo.png', 'alt' => [] ];

		return str_contains( \Nino\Html::renderSource( $demoSite, '[image /nino/placeholder/landscape decorative]' ), 'data:image/svg+xml' ) && str_contains( \Nino\Html::renderSource( $demoSite, '[image /nino/placeholder/landscape decorative]' ), 'logo.png' ) === false;
	} )()
	&& array_keys( \Nino\Images::PLACEHOLDERS ) === [ '/nino/placeholder/landscape', '/nino/placeholder/mark' ]
	&& array_filter( \Nino\Images::PLACEHOLDERS, static fn( array $placeholder ): bool => ( simplexml_load_string( $placeholder['svg'] ) !== false ) === false ) === [] );
ninoWarnings();

// --- G. Words, activation, sizes, cost -----------------------------------------------------------------------

echo "\nG. The words, the activation, the sizes and what a page costs\n";

$grammar = [];
foreach( [ 'de_DE', 'en_US' ] as $language ) {

	$fragment = include $basisDir. '/install/text/'. $language. '.php';

	foreach( array_keys( $fragment ) as $key )
		if( \Nino\Text::isGrammarKey( trim( $key, '[]' ) ) === false || str_starts_with( $key, '[['. $textRoot ) === false )
			$grammar[] = $language. ' '. $key;
}
check( 'the words of the feature are keys of the grammar of the module basis, and the same in both languages'. ( $grammar === [] ? '' : ' - '. implode( ', ', $grammar ) ), $grammar === []
	&& array_keys( include $basisDir. '/install/text/de_DE.php' ) === array_keys( include $basisDir. '/install/text/en_US.php' ) );

$project = ninoSandbox( 'basis-activate' );
\Nino\AppData::writeContentData( $project, [ '/nino/modules', '/nino/locales/available', '/nino/locales/native', '/nino/http/routes' ] );
ninoWarnings();
$result = \Nino\Features::activate( $project, 'basis' );
$config = (array) \Nino\Filesystem::getFileContent( $project, '/config.php', [] );
$de = (array) \Nino\Filesystem::getFileContent( $project, '/text/de_DE.php', [] );
$en = (array) \Nino\Filesystem::getFileContent( $project, '/text/en_US.php', [] );
check( 'it is switched on in the Features panel: the class is listed, the version recorded, the words of the unit are in the Text of both languages', $result === true && in_array( '\\Nino\\Modules\\Basis', (array) ( $config['/nino/modules'] ?? [] ), true ) === true
	&& ( $config['/nino/features']['basis']['version'] ?? '' ) === ( include $basisDir. '/feature.php' )['version'] && $de === ( include $basisDir. '/install/text/de_DE.php' ) && $en === ( include $basisDir. '/install/text/en_US.php' ) && $de !== []
	&& array_filter( array_merge( array_values( $de ), array_values( $en ) ), static fn( mixed $word ): bool => trim( (string) $word ) === '' ) === [] && $de !== $en );
unset( $project['./nino/features/all'] );
check( 'switching it off lists it off again', \Nino\Features::deactivate( $project, 'basis' ) === true
	&& in_array( '\\Nino\\Modules\\Basis', (array) \Nino\Filesystem::getFileContent( $project, '/config.php', [] )['/nino/modules'], true ) === false );
ninoWarnings();
\Nino\Filesystem::removeDir( ninoSandboxDir( $project ) );

// the script of the menu: a boot with Basis on lists it in the script bundle of the site, the bundle that is built carries it, and a boot with Basis off does neither
$bootSandbox = ninoSandbox( 'basis-script' );
$bootDir = ninoSandboxDir( $bootSandbox );
$bootScript = static function( array $modules ) use ( $bootDir ): array {

	$run = $bootDir. '/run-'. count( $modules );
	mkdir( $run. '/private', 0755, true );
	file_put_contents( $run. '/private/config.php', '<?php return '. var_export( [
		'/nino/modules'							=> $modules,
		'/nino/locales/available'		=> [ 'de_DE', 'en_US' ],
		'/nino/locales/native'			=> 'de_DE',
		'/nino/install/completed'		=> true,
	], true ). ';' );
	file_put_contents( $run. '/boot.php', '<?php declare(strict_types=1);
define( \'NINO_FEATURES_DIR\', '. var_export( NINO_FEATURES_DIR, true ). ' );
define( \'NINO_PRIVATE_DIR\', '. var_export( $run. '/private', true ). ' );
require '. var_export( $GLOBALS['root']. '/_nino/Nino.php', true ). ';
$appData = \\Nino\\init();
echo json_encode( $appData[\'/nino/html/assets\'][\'/.cache/script.js\'] ?? [] );' );

	return json_decode( (string) shell_exec( escapeshellarg( PHP_BINARY ). ' '. escapeshellarg( $run. '/boot.php' ). ' 2>/dev/null' ), true ) ?? [];
};
$scriptsOn = $bootScript( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Basis' ] );
$scriptsOff = $bootScript( [ '\\Nino\\Modules\\Assets' ] );

// The bundle those lists make, written where the sandbox keeps its public files
$scriptBundle = static function( array $files ) use ( $bootSandbox ): string {

	$site = $bootSandbox;
	$site['./nino/filesystem/path'] = $GLOBALS['root'];
	$site['/nino/html/assets'] = [ '/.cache/script.js' => $files ];
	\Nino\Modules\Assets::doShortcode( $site, [ '/.cache/script.js' ] );

	return (string) file_get_contents( \Nino\Filesystem::path( $site, '/.cache/script.js' ) );
};
$menuScript = trim( (string) file_get_contents( $basisDir. '/assets/header-nav.js' ) );
$filterScript = trim( (string) file_get_contents( $basisDir. '/assets/collection-filter.js' ) );
check( 'a boot with Basis on lists the script of the menu and the script of the filter in the script bundle, behind Nino.js, once, and the bundle that is built from the list carries it',
	$scriptsOn === [ '/_nino/Nino.js', $basisUri. '/assets/header-nav.js', $basisUri. '/assets/collection-filter.js' ] && str_contains( $scriptBundle( $scriptsOn ), $menuScript ) === true && str_contains( $scriptBundle( $scriptsOn ), $filterScript ) === true );
check( '...and a boot with Basis off lists it nowhere, and the bundle of that list has none of it', $scriptsOff === [ '/_nino/Nino.js' ] && str_contains( $scriptBundle( $scriptsOff ), 'header-nav-details' ) === false && str_contains( $scriptBundle( $scriptsOff ), $filterScript ) === false );
\Nino\Filesystem::removeDir( $bootDir );

// sizes
$total = $bytes;
$parts = array_map( static fn( string $group ): int => (int) filesize( $basisDir. '/groups/'. $group. '/part/part.css' ), array_keys( $read['groups'] ) );
// The thirteen parts measure 54040 bytes (the sum of the sizes in the label, read with filesize()); the limit is 54050: the part of the section 17083, the header 11456, the footer 4969, the button 4490, the accordion 3292, the collection 3692, the image 2319, the text 2033, the quote 1195, the table 1189, the locale switch 1108, the icon 705 and the loop 509; the next group of the feature adds its own part and measures the limit anew
check( 'the thirteen standard parts are 54050 bytes together at most ('. $total. ' bytes: '. implode( ', ', $parts ). ')', $total <= 54050 && count( $parts ) === 13 );

$listing = [];
$pictures = [];
foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $basisDir, \FilesystemIterator::SKIP_DOTS ) ) as $file )
	// The mark bin/check.sh writes into a folder it copies is none of the feature's files
	if( str_starts_with( $file->getPathname(), $basisDir. '/tests/' ) === false && $file->getFilename() !== '.check-sh-mark' ) {

		// The pictures of the component icon and the two licences that go with them are the only files of their kinds, and they are in icons/
		if( str_starts_with( $file->getPathname(), $basisDir. '/icons/' ) === true )
			$pictures[] = $file->getFilename();
		else
			$listing[] = $file->getExtension();
	}
check( 'the feature brings the scripts its manifest names, and its parts no font or image: a file of css, php, json, a template and those scripts, and nothing else - but for the svg files of icons/ and the two licences of Lucide beside them, which are in no other folder', array_diff( array_unique( $listing ), [ 'php', 'tpl', 'css', 'json', 'js' ] ) === [] && count( array_filter( $listing, static fn( string $extension ): bool => $extension === 'js' ) ) === count( (array) ( include $basisDir. '/feature.php' )['assets'] )
	&& array_filter( $pictures, static fn( string $name ): bool => str_ends_with( $name, '.svg' ) === false && in_array( $name, [ 'LICENSE', 'LICENSE-0.577.0' ], true ) === false ) === [] && count( array_intersect( $pictures, [ 'LICENSE', 'LICENSE-0.577.0' ] ) ) === 2 );

// The table of the components of docs/features.md of the kernel is worked out of the schemas by basisTable(), which --record prints: the table is the one the kernel's manual holds while it
// carries the folder, and the feature has no table to hold - its manual is the manual of feature.php, a sentence for each handle
// the cost of a start page of seven sections: 70 calls, 28 of them texts. A clock says nothing on a machine that does other things as well, so the cost is what it is made
// of: the calls that are drawn and the elements they make grow with the sections of the page and no faster, the same tree is the same page at every draw, and a draw reads
// nothing from disk - no file is included while a tree is drawn. The time is told, and nothing hangs on it
$startPage = static function( int $sections ): array {

	$home = '';
	$fills = [];

	for( $s = 1; $s <= $sections; $s++ ) {

		$k = '/template/page-basis/s'. $s. '/';

		foreach( [ 'title' => 'Title '. $s, 'subtitle' => 'A subtitle that is a little longer', 'text' => 'A paragraph of text as a start page has it. It has two sentences.', 'more' => 'Learn more', 'side' => 'A second paragraph in the right column.', 'note' => 'And a third, short one.' ] as $n => $v )
			$fills[$k. $n] = $v;

		$home .= "[section-wrap id=\"s$s\" ground=\"alt\"]\n\t[section-row]\n\t\t[section-col size=\"100 m:50\"]\n\t\t\t[section-title ~title]\n\t\t\t[section-subtitle ~subtitle]\n\t\t\t[text ~text]\n\t\t\t[text ~more]\n\t\t[/section-col]\n\t\t[section-col size=\"100 m:50\" look=\"card\"]\n\t\t\t[text ~side]\n\t\t\t[text ~note]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]\n";
	}


	return [ $home, $fills ];
};

[ $home, $fills ] = $startPage( 7 );
[ $homeBig, $fillsBig ] = $startPage( 28 );

$timed = basisSite();
\Nino\Html::addFills( $timed, $fills + $fillsBig, '*' );
$tree = \Nino\Markup::parse( $home, \Nino\Components::containers( $timed ), $notes );
$treeBig = \Nino\Markup::parse( $homeBig, \Nino\Components::containers( $timed ), $notes );
$calls = preg_match_all( '/\[(?!\/)[a-z]/', $home );
$callsBig = preg_match_all( '/\[(?!\/)[a-z]/', $homeBig );
$texts = preg_match_all( '/\[text /', $home );
$output = \Nino\Components::render( $timed, $tree, [ 'template' => 'page-basis' ] );
$outputBig = \Nino\Components::render( $timed, $treeBig, [ 'template' => 'page-basis' ] );
$included = count( get_included_files() );
$same = true;

for( $i = 0; $i < 50; $i++ )
	$same = $same === true && \Nino\Components::render( $timed, $tree, [ 'template' => 'page-basis' ] ) === $output;

$started = hrtime( true );

for( $i = 0; $i < 200; $i++ )
	\Nino\Components::render( $timed, $tree, [ 'template' => 'page-basis' ] );

echo sprintf( "  %d calls, %d of them texts, %d bytes drawn: %.3f ms a draw (told, not pinned)\n", $calls, $texts, strlen( $output ), ( hrtime( true ) - $started ) / 1e6 / 200 );
check( 'a start page of seven sections - 70 calls, 28 of them texts in the format blocks - is drawn whole: seven sections, no call left in it', $calls === 70 && $texts === 28 && substr_count( $output, '<section' ) === 7 && preg_match( '/\[[a-z]/', $output ) !== 1 );
check( '...and the same tree is the same page at every one of fifty draws, and no file is included while it is drawn', $same === true && count( get_included_files() ) === $included );
check( '...four times the sections are four times the calls, the sections and the paragraphs drawn, and the bytes follow the calls (the numbers of the titles apart): what is drawn grows with the page and no faster',
	$callsBig === 4 * $calls && substr_count( $outputBig, '<section' ) === 4 * substr_count( $output, '<section' ) && substr_count( $outputBig, '<p ' ) === 4 * substr_count( $output, '<p ' )
	&& strlen( $outputBig ) > 3.9 * strlen( $output ) && strlen( $outputBig ) < 4.2 * strlen( $output ) );

$cold = ninoSandbox( 'basis-cold' );
$cold['./nino/filesystem/path'] = $root;
$cold['/nino/modules'] = [ '\\Nino\\Modules\\Basis' ];
\Nino\Features::registerComponents( $cold );

/**	What a registration of the thirty-one includes, in a process of its own - so that nothing of what the suite included before is in the count: how many files of components/ and groups/ of Basis
 *	it includes (the schemas are read from them), how many files of the cache of the register, and how many components it registers. From the cache the first is 0 and the second 1: the
 *	cache is the one file it reads, and not one of the schemas is included; with the cache turned off the files are read and the cache is none	*/
$register = static function( bool $cache ) use ( $cold ): ?array {

	$script = sys_get_temp_dir(). '/nino-basis-register-'. getmypid(). '.php';
	file_put_contents( $script, '<?php define( "NINO_FEATURES_DIR", '. var_export( NINO_FEATURES_DIR, true ). ' ); require '. var_export( $GLOBALS['root']. '/tests/harness.php', true ). ';
		$cold = [ "./nino/uid" => '. var_export( ninoSandboxDir( $cold ), true ). ' ]; \\Nino\\AppData::prepare( $cold );
		$cold["./nino/filesystem/path"] = '. var_export( $GLOBALS['root'], true ). '; $cold["./nino/filesystem/configpath"] = $cold["./nino/filesystem/contentpath"] = '. var_export( ninoSandboxDir( $cold ). '/private', true ). '; $cold["./nino/filesystem/publicpath"] = '. var_export( ninoSandboxDir( $cold ). '/public', true ). ';
		$cold["/nino/modules"] = [ "\\\\Nino\\\\Modules\\\\Basis" ]; $cold["/nino/dir"] = ""; $cold["/nino/markup/cache"] = '. ( $cache === true ? 'true' : 'false' ). ';
		\\Nino\\Features::registerComponents( $cold );
		$files = get_included_files();
		echo json_encode( [ count( array_filter( $files, static fn( string $file ): bool => preg_match( "~/Basis/(components|groups)/~", $file ) === 1 ) ), count( array_filter( $files, static fn( string $file ): bool => str_contains( $file, "/cache/register/" ) ) ), count( \\Nino\\Components::components( $cold ) ) ] );' );
	$out = trim( (string) shell_exec( escapeshellarg( PHP_BINARY ). ' '. escapeshellarg( $script ). ' 2>&1' ) );
	unlink( $script );

	return json_decode( $out, true );
};
$fromCache = $register( true );
$fromFiles = $register( false );
echo sprintf( "  registering the thirty-one: from the cache of the register %s, from the files %s (files of components and groups included, files of the cache included, components)\n", json_encode( $fromCache ), json_encode( $fromFiles ) );
check( 'the thirty-one register from the cache of the register without one of the files of components/ and groups/ being included - the cache is the one file read - and from the files where the cache is turned off',
	is_array( $fromCache ) === true && $fromCache === [ 0, 1, 31 ] && is_array( $fromFiles ) === true && $fromFiles[0] >= 31 && $fromFiles[1] === 0 && $fromFiles[2] === 31 );
\Nino\Filesystem::removeDir( ninoSandboxDir( $cold ) );

// The script of the menu of the header, run over the stand-in of a page of the kernel (basis-header-nav-js-smoke.js)
$node = function_exists( 'shell_exec' ) === true ? trim( (string) @shell_exec( 'command -v node 2>/dev/null' ) ) : '';

if( $node === '' || function_exists( 'exec' ) === false )
	echo "  --  - node is not available here: basis-header-nav-js-smoke.js was NOT run\n";
else {

	$output = [];
	$exit = 1;
	exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( __DIR__. '/basis-header-nav-js-smoke.js' ). ' 2>&1', $output, $exit );
	check( 'basis-header-nav-js-smoke.js passes - '. ( $output === [] ? 'no output' : end( $output ) ), $exit === 0 );
}

ninoDone( $appData );

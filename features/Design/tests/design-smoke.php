<?php
declare(strict_types=1);

/**
 *	Nino features
 *	design-smoke.php	Contract test for the feature Design: the palette and the brand as pure functions, the values and what is kept of them, the suggestion
 *										that is asked for, the stylesheet and its few rules, the file and the bundle, and a backup that comes back whole. No standard of the
 *										brand, no factor of a size, no stack of a font and no colour the palette works out is written here: they are read from the Nino.css of the checkout (designStandard()),
 *										Design::FACTORS, Brand::fonts() and the Nino.css of the checkout, and the palette is held by its rules, so that another colour, factor
 *										or shade is no line of this suite
 *
 *										A. the palette: the pairs are the contrasts of the colours they name, the accent that is kept or moved, the contrast, a colour
 *										B. the brand: what a value may be, what is refused, the fonts of public/fonts/, the colours of the reset
 *										C. the values: the file, medium and the reset of a value, the stamp
 *										D. the suggestion: own value, suggestion, none - in every mix - and an answer that is none
 *										E. the stylesheet: only --brand-*, only :root, the same bytes, a colour alone, the 27 sizes, a font that is gone, no file for nothing
 *										F. the bundle: behind style.css, the value of the panel against a style.css of the project, a colour of the same length written over a file
 *										G. a backup, a change and a restore: design.json and brand.css are what they were
 *										H. the panel: each action with the right, without it and with the right of another tab, what open answers, a save on its stamp - the conflict, the
 *										   refused value, the font that is gone, medium - the stylesheet it builds, a preview that writes nothing
 *										I. the preview on the website: the page with the token has the draft in the bundle of that request and the page without it the stored one,
 *										   whose file is untouched; whose token it is; a draft before anything was saved; a bundle of a foreign draft is left alone
 *										J. the script of the panel (design-panel-js-smoke.js), where node is on the path
 *										K. a backup made before any value was set: a restore of it takes the values set later away
 *										L. what a save leaves, the lock of the build, the style element of a draft
 *										M. a save that lands while a restore is under way, with a second process; a restore that cannot put the values back
 *										N. the palette of the panel where only the second colour or a tone is set
 *										O. the roles that are painted - nobody, none, second, a bad answer, the own css - and the second colour that follows the first
 *
 *	Usage: php features/Design/tests/design-smoke.php
 *				 NINO_ROOT=../nino php features/Design/tests/design-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

// The kernel of the run: $root is a name the checks below use for the lines of a stylesheet
$kernelRoot = $root;

use Nino\Modules\Design;
use Nino\Modules\Design\Brand;
use Nino\Modules\Design\Palette;

$dir = dirname( __DIR__ );
$manifest = \Nino\Features::manifest( $dir );
check( 'the manifest validates and is written for this kernel: the key design, nothing required, the folder of its data, the two settings of the repository of the fonts', is_array( $manifest ) === true && $manifest['key'] === 'design' && \Nino\Features::satisfies( (string) $manifest['nino'] ) === true
	&& $manifest['requires'] === [] && $manifest['data'] === [ '/data/design' ] && array_keys( $manifest['settings'] ) === [ 'fontsUrl', 'fontsKey' ] );

/**
 *	A project with the feature Design switched on and nothing else, the kernel's stylesheet and the one of the project in the bundle, the register read as \Nino\init() reads it
 *
 *	@param		string		$name
 *	@param		bool			$own							Whether the project has a stylesheet of its own that sets --brand-color-1
 *
 *	@return 	array												The project's app data
 */
function designSite( string $name, bool $own = false ): array {

	global $kernelRoot;

	$appData = ninoSandbox( $name );
	$sandbox = ninoSandboxDir( $appData );
	mkdir( $sandbox. '/_nino', 0755, true );
	copy( $kernelRoot. '/_nino/Nino.css', $sandbox. '/_nino/Nino.css' );
	check( 'the feature is switched on in '. $name, \Nino\Features::activate( $appData, 'design' ) === true );
	$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
	\Nino\Filesystem::putFileContent( $appData, '/assets/style.css', $own === true ? ":root { --brand-color-1: #ff0000; }\n.own { color: red; }\n" : ".own { color: red; }\n" );
	$appData['/nino/html/assets']['/.cache/style.css'] = [ '/_nino/Nino.css', '/assets/style.css' ];
	\Nino\Html::init( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	ninoWarnings();

	return $appData;
}

/** A font of public/fonts/: a folder with its font.json and the file it names */
function designFont( array &$appData, string $slug, string $name, string $fallback = 'sans-serif', array $weights = [ 400 ] ): void {

	\Nino\Filesystem::putFileContent( $appData, '/fonts/'. $slug. '/font.json', [
		'name' => $name, 'fallback' => $fallback,
		'faces' => array_map( static fn( int $weight ): array => [ 'weight' => $weight, 'style' => 'normal', 'file' => $slug. '-'. $weight. '.woff2' ], $weights ),
	] );

	foreach( $weights as $weight )
		file_put_contents( \Nino\Filesystem::path( $appData, '/fonts/'. $slug ). '/'. $slug. '-'. $weight. '.woff2', 'wOF2' );
}

/** The bundle of the site's stylesheets, built as a page asks for it, and its text */
function designBundle( array &$appData ): string {

	\Nino\Modules\Assets::doShortcode( $appData, [ '/.cache/style.css' ] );

	return (string) file_get_contents( \Nino\Filesystem::path( $appData, '/.cache/style.css' ) );
}

/** What a stylesheet gives a token last: the one that wins where the rules stand in one layer in this order */
function designLast( string $css, string $token ): ?string {
	return preg_match_all( '/'. preg_quote( $token, '/' ). ':\s*([^;]+);/', $css, $found ) > 0 ? trim( end( $found[1] ) ) : null;
}

/** What the kernel's own stylesheet gives a token: the standard a page has where neither the brand nor the project names a value. Read from the Nino.css of the checkout, never written here */
function designKernel( string $token ): ?string {
	return designLast( (string) file_get_contents( ( getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 ) ). '/_nino/Nino.css' ), $token );
}

/** What the page has for each key of the brand where nothing names a value: the two colours as the Nino.css of the checkout sets them, the words the code has for the rest */
function designStandard(): array {
	return [ 'color-1' => designKernel( '--brand-color-1' ), 'color-2' => designKernel( '--brand-color-2' ) ] + Brand::STANDARD;
}

/** The colour the page makes of a first colour that is followed by the second: the share and the ink of the line --brand-second-from-1 - the one given, else that of the Nino.css of the checkout - each channel rounded */
function designMixed( string $colour, ?string $line = null ): string {

	preg_match( '/^color-mix\( in srgb, var\(--brand-color-1\) (\d+)%, (#[0-9a-f]{6}) \)$/', $line ?? (string) designKernel( '--brand-second-from-1' ), $mix );

	return '#'. implode( '', array_map( static fn( int $at ): string => sprintf( '%02x', intdiv( (int) $mix[1] * (int) hexdec( substr( $colour, $at, 2 ) ) + ( 100 - (int) $mix[1] ) * (int) hexdec( substr( $mix[2], $at, 2 ) ) + 50, 100 ) ), [ 1, 3, 5 ] ) );
}

/** The next request of the project: the list of the bundle is read from the register anew and init() is run, which takes in the stylesheet of the brand where there is one */
function designRestart( array &$appData ): void {

	$appData['/nino/html/assets']['/.cache/style.css'] = [ '/_nino/Nino.css', '/assets/style.css' ];
	\Nino\Modules::callModules( $appData, 'init' );
}

/** The lines of the rule :where( :root ) of a stylesheet: token => value */
function designWhere( string $css ): array {

	preg_match( '/:where\( :root \) \{\n(.*?)\}/s', $css, $block );
	preg_match_all( '/^\t(--[a-z0-9-]+): ([^;\n]+);$/m', $block[1] ?? '', $lines, PREG_SET_ORDER );

	return array_column( $lines, 2, 1 );
}

/** The lines of the :root rule of a stylesheet: token => value */
function designRoot( string $css ): array {

	preg_match( '/:root \{\n(.*?)\}/s', $css, $block );
	preg_match_all( '/^\t(--[a-z0-9-]+): ([^;\n]+);$/m', $block[1] ?? '', $lines, PREG_SET_ORDER );

	return array_column( $lines, 2, 1 );
}

/** The mix of two colours at a point of a run as the screen draws linear-gradient() with no colour space named: sRGB on the encoded channels, eight bits per channel */
function designMix( string $a, string $b, float $at ): string {

	$mixed = '#';

	foreach( [ 1, 3, 5 ] as $offset ) {

		$x = (int) hexdec( substr( $a, $offset, 2 ) );
		$y = (int) hexdec( substr( $b, $offset, 2 ) );
		$mixed .= sprintf( '%02x', (int) round( $x + ( $y - $x ) * $at ) );
	}

	return $mixed;
}

/** The least contrast of a writing over the eleven points of a run */
function designLeast( string $on, string $from, string $to ): float {

	$least = INF;

	for( $point = 0; $point <= 10; $point++ )
		$least = min( $least, Palette::contrast( $on, designMix( $from, $to, $point / 10 ) ) );

	return $least;
}

/** What a page draws of gradient n from a stylesheet that names the first colour: its start, its end and the writing, a line of the brand where there is one, else what the kernel makes of the colours */
function designRun( array $root, int $number ): array {

	$colour = static fn( int $which ): string => $root['--brand-color-'. $which] ?? designMixed( $root['--brand-color-1'] );

	return [ $root['--brand-gradient-'. $number. '-from'] ?? $colour( $number ), $root['--brand-gradient-'. $number. '-to'] ?? $colour( 3 - $number ), $root['--brand-on-gradient-'. $number] ?? $root['--brand-on-color-'. $number] ?? '#ffffff' ];
}

/** The private colour arithmetic of the palette, reached for what a pin has to see: OKLCH of a colour, and the colour of an OKLCH on the screen */
function designOklch( string $color ): array {
	return Closure::bind( static fn(): array => Palette::_oklch( $color ), null, Palette::class )();
}

function designScreen( float $lightness, float $chroma, float $hue ): string {
	return Closure::bind( static fn(): string => Palette::_color( $lightness, $chroma, $hue ), null, Palette::class )();
}

/** An opacity in whole percent as the eight bits of an alpha channel */
function designAlpha( int $percent ): int {
	return (int) round( $percent * 255 / 100 );
}

/** Whether the ink and the quiet ink hold on a colour of an alpha channel laid over a ground, composited in sRGB: the ink 7 : 1, the quiet ink as much as the target */
function designVeilHolds( string $color, string $ground, string $ink, string $quiet, int $alpha ): bool {

	$over = designMix( $ground, $color, $alpha / 255 );

	return Palette::contrast( $ink, $over ) >= Palette::TARGET_INK && Palette::contrast( $quiet, $over ) >= Palette::TARGET;
}

/** A light-dark( a, b ) pair of a stylesheet: [ a, b ] */
function designPair( string $value ): array {

	preg_match( '/^light-dark\( ([^,]+), ([^)]+) \)$/', $value, $pair );

	return [ $pair[1] ?? '', $pair[2] ?? '' ];
}

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nA. The palette\n";

/** The grounds of a mode a colour is read on: base, alt and tint, and in the dark mode the picture under the veil */
$stands = static fn( array $palette, string $mode ): array => [ 'base' => $palette[$mode]['base'], 'alt' => $palette[$mode]['alt'], 'tint' => $palette[$mode]['tint'] ] + ( $mode === 'dark' ? [ 'picture' => Palette::VEIL ] : [] );

// The pairs of a palette, each named by the two colours it is the contrast of - the palette of the standard of the brand, whatever its colours are
$palette = Palette::make( designStandard()['color-1'], designStandard()['color-2'], designStandard()['tone'] );
$named = [ 'primary' => [ $palette['on-color-1'], designStandard()['color-1'] ], 'second' => [ $palette['on-color-2'], designStandard()['color-2'] ] ];

foreach( [ 'light', 'dark' ] as $mode ) {

	foreach( $stands( $palette, $mode ) as $ground => $colour )
		foreach( [ 'ink', 'quiet', 'accent' ] as $role )
			$named[$mode. ' '. $role. '/'. $ground] = [ $palette[$mode][$role], $colour ];

	$named[$mode. ' button'] = [ $palette[$mode]['on'], $palette[$mode]['accent'] ];
}

$worked = Palette::pairs( $palette, designStandard()['color-1'], designStandard()['color-2'] );
$off = array_keys( array_filter( $named, static fn( array $pair, string $name ): bool => abs( ( $worked[$name] ?? 0.0 ) - Palette::contrast( $pair[0], $pair[1] ) ) > 1e-9, ARRAY_FILTER_USE_BOTH ) );
check( 'the pairs of the palette of the standard of the brand are every pair a part reads and no other, each the contrast of the two colours it names'. ( $off === [] ? '' : ' - NOT: '. implode( ', ', $off ) ),
	$off === [] && array_diff_key( $worked, $named ) === [] && count( $worked ) === count( $named ) && array_filter( array_merge( array_values( $palette['light'] ), array_values( $palette['dark'] ) ), static fn( string $colour ): bool => Palette::color( $colour ) === null ) === [] );
mt_srand( 20261116 );
$colours = [ '#ffffff', '#000000', '#777777', '#00ff00', '#ffd400', '#00c8ff', '#ff6a00', '#1c5db8' ];

for( $i = 0; $i < 150; $i++ )
	$colours[] = sprintf( '#%06x', mt_rand( 0, 0xffffff ) );

$lowest = [];
$made = 0;
$accents = [ 'kept' => 0, 'moved' => 0, 'wrong' => [] ];
$tones = [ 'warm' => 0, 'cool' => 0, 'wrong' => [] ];

/** The channels of a colour: red, green, blue */
$channels = static fn( string $colour ): array => [ (int) hexdec( substr( $colour, 1, 2 ) ), (int) hexdec( substr( $colour, 3, 2 ) ), (int) hexdec( substr( $colour, 5, 2 ) ) ];

/** The channel a colour has the most of: its hue, as far as a colour of some chroma (a spread of 40 of 255) has one, else null */
$leading = static function( string $colour ) use ( $channels ): ?int {
	$rgb = $channels( $colour );
	return max( $rgb ) - min( $rgb ) < 40 ? null : (int) array_search( max( $rgb ), $rgb, true );
};

foreach( $colours as $colour )
	foreach( array_keys( Palette::TONES ) as $tone ) {

		$made++;
		$palette = Palette::make( $colour, '#123456', $tone );

		foreach( Palette::pairs( $palette, $colour, '#123456' ) as $pair => $ratio )
			$lowest[$pair] = min( $lowest[$pair] ?? INF, $ratio );

		// The accent of a mode: the colour itself where it reads on every ground of the mode, and else another of its lightness - darker on the light grounds, lighter on the dark ones
		foreach( [ 'light', 'dark' ] as $mode ) {

			$reads	= min( array_map( static fn( string $ground ): float => Palette::contrast( $colour, $ground ), $stands( $palette, $mode ) ) ) >= Palette::TARGET;
			$accent	= $palette[$mode]['accent'];
			$accents[$reads === true ? 'kept' : 'moved']++;

			if( $reads === true ? $accent !== $colour : $accent === $colour || ( Palette::contrast( $accent, '#000000' ) > Palette::contrast( $colour, '#000000' ) ) !== ( $mode === 'dark' )
				|| ( $leading( $colour ) !== null && $leading( $accent ) !== null && $leading( $accent ) !== $leading( $colour ) ) )
				$accents['wrong'][] = $colour. ' '. $tone. ' '. $mode;

			// The grey of a tone: the warm one leans to red, the cool one to blue, on the grounds and the line of both modes - the base of the light mode is white in each
			if( $tone !== 'neutral' )
				foreach( [ 'base', 'alt', 'line' ] as $role ) {

					if( $mode === 'light' && $role === 'base' )
						continue;

					[ $red, , $blue ] = $channels( $palette[$mode][$role] );
					$tones[$tone]++;

					if( ( $tone === 'warm' ? $red <= $blue : $blue <= $red ) === true )
						$tones['wrong'][] = $colour. ' '. $tone. ' '. $mode. ' '. $role;
				}
		}
	}

check( 'the accent is the colour where it holds on every ground of the mode, and where it does not its hue - the channel it has the most of - in the lightness that reads, darker in the light mode, lighter in the dark one: '. $accents['kept']. ' kept, '. $accents['moved']. ' moved'. ( $accents['wrong'] === [] ? '' : ' - NOT: '. implode( ', ', array_slice( $accents['wrong'], 0, 6 ) ) ),
	$accents['wrong'] === [] && $accents['kept'] > 0 && $accents['moved'] > 0 );
check( 'the tone is the grey of the grounds and the line: more red than blue where it is warm, more blue than red where it is cool, '. ( $tones['warm'] + $tones['cool'] ). ' of them'. ( $tones['wrong'] === [] ? '' : ' - NOT: '. implode( ', ', array_slice( $tones['wrong'], 0, 6 ) ) ),
	$tones['wrong'] === [] && $tones['warm'] > 0 && $tones['cool'] > 0 );
check( 'over '. $made. ' palettes - '. count( $colours ). ' colours, three tones - the ink holds 7 : 1 on every ground, the quiet ink and the accent 4.5 : 1, in both modes and in the dark one on the picture under the veil',
	$made === 3 * count( $colours ) && count( $lowest ) === 25 && array_filter( $lowest, static fn( float $ratio, string $pair ): bool => $ratio < ( str_contains( $pair, ' ink/' ) === true ? 7.0 : 4.5 ) && $pair !== 'primary' && $pair !== 'second', ARRAY_FILTER_USE_BOTH ) === [] );
check( 'the colour written on a colour is the better of white and black, and never under the square root of 21', $lowest['primary'] >= 4.58 && $lowest['second'] >= 4.58 && $lowest['light button'] >= 4.5 && Palette::on( '#ffffff' ) === '#000000' && Palette::on( '#000000' ) === '#ffffff' && Palette::on( '#777777' ) === '#000000' );
check( 'the contrast is that of WCAG 2: black on white is 21 : 1, a colour on itself 1 : 1', round( Palette::contrast( '#000000', '#ffffff' ), 3 ) === 21.0 && Palette::contrast( '#123456', '#123456' ) === 1.0 );
check( 'a colour is six hexadecimal digits and is written in lower case', Palette::color( '#9A4B1D' ) === '#9a4b1d' && Palette::color( '#fff' ) === null && Palette::color( 'red' ) === null && Palette::color( '#12345g' ) === null && Palette::color( '#123456; }' ) === null && Palette::color( 123456 ) === null && Palette::color( null ) === null );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nB. The brand\n";

$appData = designSite( 'design-brand' );
$sandbox = ninoSandboxDir( $appData );

check( 'the keys of the brand and the stacks of the system are what the other features read: four fonts, the mono font last, system-mono as its default', Brand::KEYS === array_merge( [ 'color-1', 'color-2', 'tone', 'mode', 'font-title', 'font-text', 'font-button', 'font-mono' ], Brand::GRADIENT_KEYS )
	&& Brand::GRADIENT_KEYS === [ 'gradient-1-from', 'gradient-1-to', 'gradient-1-off', 'gradient-2-from', 'gradient-2-to', 'gradient-2-off' ]
	&& designStandard()['font-mono'] === 'system-mono' && array_keys( designStandard() ) === array_values( array_diff( Brand::KEYS, Brand::GRADIENT_KEYS ) )
	&& array_keys( Brand::SYSTEM ) === [ 'system-sans', 'system-serif', 'system-mono' ] && Brand::SYSTEM['system-sans'] === Brand::fonts( $appData )['system-sans']['stack'] );

$clean = Brand::clean( $appData, [ 'color-1' => '#9A4B1D' ] );
check( 'the brand is a flat map of the values that are set: a colour is kept in lower case, and what is not said is not there', $clean === [ 'color-1' => '#9a4b1d' ] && Brand::clean( $appData, [] ) === []
	&& array_keys( Brand::clean( $appData, [ 'mode' => 'dark', 'tone' => 'warm', 'color-2' => '#112233', 'color-1' => '#445566' ] ) ) === [ 'color-1', 'color-2', 'tone', 'mode' ] );

$refused = [];
$wrong = [
	'color-1'		=> [ '#fff', 'red', '#12345g', '#1234567', 'url(x)', '#123456;}body{x:y', '', null, 123456, [ '#123456' ], "#12345\0", 'rgb(1,2,3)', '#123456 ', 'var(--x)', true ],
	'color-2'		=> [ 'expression(1)', '#GGGGGG', "#123456\n" ],
	'font-title'	=> [ 'nope', '../x', 'Open Sans', 'open-sans/../..', str_repeat( 'a', 300 ), 'system-sans ', 'OPEN-SANS', 'open-sans;', '', null, 5, [] ],
	'font-text'		=> [ '../../etc/passwd', 'https://evil.example/f.css' ],
	'font-button'	=> [ "system-sans\0" ],
	'font-mono'		=> [ "system-mono\0", '../x' ],
	'tone'			=> [ 'hot', 'Warm', null, '' ],
	'mode'			=> [ 'blue', 'dark ', 'Auto', 1 ],
];

foreach( $wrong as $key => $values )
	foreach( $values as $value )
		$refused[] = Brand::clean( $appData, [ $key => $value ] ) === $key;

check( 'a value the key does not take is refused by name, whatever it holds: '. count( $refused ). ' colours, fonts, tones and modes that are none, among them a colour with a semicolon, a path in a font, a url, a null byte', count( $refused ) === 43 && array_values( array_unique( $refused ) ) === [ true ] );
check( 'and so is a key that is not one of the brand - a logo among them - and an input that is no map', Brand::clean( $appData, [ 'logo' => 'x.svg' ] ) === 'logo' && Brand::clean( $appData, [ 'color-1' => '#123456', 'favicon' => 'x' ] ) === 'favicon' && Brand::clean( $appData, 'no' ) === '' && Brand::clean( $appData, [ 'size' => 'large' ] ) === 'size' );

check( 'a suggestion is a map of the keys of the brand with a value each takes, and a font of it is not looked for - it may be installed later', Brand::suggestion( [ 'color-1' => '#9A4B1D', 'font-title' => 'not-installed-yet', 'mode' => 'dark', 'font-mono' => 'mono-not-installed-yet' ] ) === [ 'color-1' => '#9a4b1d', 'font-title' => 'not-installed-yet', 'mode' => 'dark', 'font-mono' => 'mono-not-installed-yet' ]
	&& Brand::suggestion( [] ) === [] );
check( '...and anything else is the key that is wrong: a value, a key there is none of, a font that is a path, an answer that is no map', Brand::suggestion( [ 'color-1' => 'red' ] ) === 'color-1' && Brand::suggestion( [ 'size' => 'large' ] ) === 'size' && Brand::suggestion( [ 'font-text' => '../x' ] ) === 'font-text'
	&& Brand::suggestion( 'dark' ) === 'brand' && Brand::suggestion( null ) === 'brand' && Brand::suggestion( [ 'mode' => 'blue' ] ) === 'mode' );

check( 'the font of the code is its own: it does not follow the font of the titles, and it is its standard where nothing says otherwise, the own or the suggested font before that',
	Brand::effective( $appData, [ 'font-title' => 'system-serif' ], [] )['font-mono'] === designStandard()['font-mono'] && Brand::effective( $appData, [ 'font-title' => 'system-serif', 'font-mono' => 'system-sans' ], [] )['font-mono'] === 'system-sans'
	&& Brand::effective( $appData, [], [ 'font-mono' => 'system-serif' ] )['font-mono'] === 'system-serif' && Brand::effective( $appData, [ 'font-mono' => 'system-sans' ], [ 'font-mono' => 'system-serif' ] )['font-mono'] === 'system-sans' && Brand::named( [ 'font-title' => 'system-serif' ], [] ) === [ 'font-title' ] );
check( 'the value of every key: the own one, else the suggestion, else the default of Nino.css - and the keys that are named are those with an own value or a suggestion',
	Brand::effective( $appData, [ 'color-1' => '#111111' ], [ 'color-1' => '#222222', 'tone' => 'warm' ] ) === array_replace( designStandard(), [ 'color-1' => '#111111', 'color-2' => designMixed( '#111111' ), 'tone' => 'warm', 'font-text' => designStandard()['font-title'], 'font-button' => designStandard()['font-title'] ] )
	&& Brand::named( [ 'mode' => 'dark' ], [ 'tone' => 'warm', 'mode' => 'light' ] ) === [ 'tone', 'mode' ] && Brand::named( [], [] ) === [] );
check( 'the font of the text and of the buttons is the font of the titles where nothing else says - as it is in Nino.css - the own or suggested font of the titles included, and their own value or suggestion before that',
	Brand::effective( $appData, [ 'font-title' => 'system-serif' ], [] )['font-text'] === 'system-serif' && Brand::effective( $appData, [], [ 'font-title' => 'system-mono' ] )['font-button'] === 'system-mono'
	&& Brand::effective( $appData, [ 'font-title' => 'system-serif', 'font-text' => 'system-mono' ], [ 'font-button' => 'system-mono' ] ) === array_replace( designStandard(), [ 'font-title' => 'system-serif', 'font-text' => 'system-mono', 'font-button' => 'system-mono' ] )
	&& Brand::effective( $appData, [], [] )['font-text'] === designStandard()['font-title'] && array_keys( designStandard() ) === array_values( array_diff( Brand::KEYS, Brand::GRADIENT_KEYS ) ) && Brand::named( [ 'font-title' => 'system-serif' ], [] ) === [ 'font-title' ] );

// The two gradients have no default: what the kernel makes of a gradient that is not named is not a value of the brand
$named = Brand::effective( $appData, [ 'gradient-1-from' => '#112233', 'gradient-2-off' => 'none' ], [ 'gradient-1-from' => '#445566', 'gradient-1-to' => 'transparent' ] );
check( 'a key of a gradient has no default: effective() names a value for it only where the project or the suggestion does, the own value before the suggestion, and none of them is a key of STANDARD',
	array_intersect( Brand::GRADIENT_KEYS, array_keys( Brand::effective( $appData, [], [] ) ) ) === [] && array_intersect( Brand::GRADIENT_KEYS, array_keys( designStandard() ) ) === []
	&& array_intersect( Brand::GRADIENT_KEYS, array_keys( Brand::effective( $appData, [ 'color-1' => '#112233', 'tone' => 'warm' ], [] ) ) ) === []
	&& array_values( array_intersect( Brand::KEYS, array_keys( $named ) ) ) === array_merge( array_diff( Brand::KEYS, Brand::GRADIENT_KEYS ), [ 'gradient-1-from', 'gradient-1-to', 'gradient-2-off' ] )
	&& $named['gradient-1-from'] === '#112233' && $named['gradient-1-to'] === 'transparent' && $named['gradient-2-off'] === 'none' );
check( 'a key of a gradient is named, and a gradient alone is no palette to work out', Brand::named( [ 'gradient-2-from' => '#112233' ], [] ) === [ 'gradient-2-from' ] && Brand::named( [], [ 'gradient-1-off' => 'none' ] ) === [ 'gradient-1-off' ]
	&& Brand::colours( Brand::effective( $appData, [ 'gradient-2-from' => '#112233' ], [] ), [ 'gradient-2-from' ] ) === false );

// What each key of a gradient takes: -from a colour, -to a colour or the word transparent, -off the word none - by the check of a request, of the file and of a suggestion
$takes = [ 'gradient-1-from' => [ [ '#112233', '#AABBCC' ], [ 'transparent', 'none', 'red', '#123', '', 5, null, [ '#112233' ] ] ], 'gradient-2-from' => [ [ '#445566' ], [ 'transparent', 'none' ] ],
	'gradient-1-to' => [ [ '#112233', 'transparent' ], [ 'none', 'Transparent', 'clear', '#12', 7, false ] ], 'gradient-2-to' => [ [ '#112233', 'transparent' ], [ 'none', 'transparent ' ] ],
	'gradient-1-off' => [ [ 'none' ], [ 'None', 'off', 'transparent', '#112233', true, '' ] ], 'gradient-2-off' => [ [ 'none' ], [ 'off', '#112233', 1 ] ] ];
$gradients = [];

foreach( $takes as $key => [ $good, $bad ] ) {

	foreach( $good as $value ) {

		$clean = Brand::clean( $appData, [ $key => $value ] );
		$gradients[$key. ' takes '. json_encode( $value )] = $clean === [ $key => is_string( $value ) === true && $value[0] === '#' ? strtolower( $value ) : $value ] && Brand::read( $appData, [ $key => $value ] ) === $clean && Brand::suggestion( [ $key => $value ] ) === $clean;
	}

	foreach( $bad as $value )
		$gradients[$key. ' refuses '. json_encode( $value )] = Brand::clean( $appData, [ $key => $value ] ) === $key && Brand::read( $appData, [ $key => $value ] ) === [] && Brand::suggestion( [ $key => $value ] ) === $key;
}

check( 'each key of a gradient takes what it takes and refuses the rest, in the check of a request, of the stored values and of a suggestion, '. count( $gradients ). ' cases'. ( array_keys( $gradients, false, true ) === [] ? '' : ' - NOT: '. implode( ', ', array_keys( $gradients, false, true ) ) ), array_values( array_unique( $gradients ) ) === [ true ] );
check( 'the keys of a gradient stand in the order of KEYS in the clean values, whatever order they come in', array_keys( (array) Brand::clean( $appData, [ 'gradient-2-off' => 'none', 'gradient-1-to' => '#112233', 'font-mono' => 'system-mono', 'color-1' => '#445566', 'gradient-1-from' => '#778899' ] ) ) === [ 'color-1', 'font-mono', 'gradient-1-from', 'gradient-1-to', 'gradient-2-off' ] );
check( 'there is a palette to work out where a colour is named, or a tone that is not the neutral one, and not otherwise', Brand::colours( [ 'tone' => 'neutral' ] + designStandard(), [ 'color-2' ] ) === true && Brand::colours( [ 'tone' => 'warm' ] + designStandard(), [ 'tone' ] ) === true
	&& Brand::colours( [ 'tone' => 'neutral' ] + designStandard(), [ 'tone', 'mode' ] ) === false && Brand::colours( [ 'tone' => 'neutral' ] + designStandard(), [] ) === false );

$reset = Brand::reset( $appData );
check( 'the colours of the reset are read from the Nino.css of this kernel: the two colours, the colours written on them and every pair of both modes, each a colour', $reset !== [] && $reset['color-1'] === designStandard()['color-1'] && $reset['color-2'] === designStandard()['color-2']
	&& count( $reset['light'] ) === 8 && count( $reset['dark'] ) === 8 && Palette::color( $reset['on-color-1'] ) !== null );

// fonts: what a folder has to be
foreach( [
	'evil-name'		=> [ 'name' => 'Evil"; } body { x', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 400, 'style' => 'normal', 'file' => 'a.woff2' ] ] ],
	'no-file'			=> [ 'name' => 'No File', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 400, 'style' => 'normal', 'file' => 'missing.woff2' ] ] ],
	'bad-weight'	=> [ 'name' => 'Bad Weight', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 50, 'style' => 'normal', 'file' => 'a.woff2' ] ] ],
	'loose-file'	=> [ 'name' => 'Loose', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 400, 'style' => 'normal', 'file' => '../a.woff2' ] ] ],
	'bad-style'		=> [ 'name' => 'Style', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 400, 'style' => 'oblique', 'file' => 'a.woff2' ] ] ],
	'bad-fallback'	=> [ 'name' => 'Fallback', 'fallback' => 'url(x)', 'faces' => [ [ 'weight' => 400, 'style' => 'normal', 'file' => 'a.woff2' ] ] ],
	'no-faces'		=> [ 'name' => 'No Faces', 'fallback' => 'serif', 'faces' => [] ],
	'Not-Slug'		=> [ 'name' => 'Not Slug', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 400, 'style' => 'normal', 'file' => 'a.woff2' ] ] ],
	'good-font'		=> [ 'name' => 'Good Font', 'fallback' => 'serif', 'faces' => [ [ 'weight' => 400, 'style' => 'normal', 'file' => 'a.woff2' ] ] ],
] as $slug => $font ) {
	\Nino\Filesystem::putFileContent( $appData, '/fonts/'. $slug. '/font.json', $font );
	file_put_contents( \Nino\Filesystem::path( $appData, '/fonts' ). '/'. $slug. '/a.woff2', 'wOF2' );
	file_put_contents( $sandbox. '/public/a.woff2', 'wOF2' );
}

$fonts = Brand::fonts( $appData );
check( 'a font is a folder of public/fonts/ with a font.json that says a name without a quote, a fallback of the three, faces of a weight, a style and a .woff2 file of the folder that is there: of nine folders, one is a font', array_keys( $fonts ) === array_merge( array_keys( Brand::SYSTEM ), [ 'good-font' ] ) && preg_match( '/^"Good Font", (.+, )?serif$/D', $fonts['good-font']['stack'] ) === 1 );
designFont( $appData, 'zeta-mono', 'Zeta Mono', 'monospace' );
$fonts = Brand::fonts( $appData );
check( 'a font says whether its letters are of equal width: system-mono, and a folder whose fallback is monospace - the others are not', array_map( static fn( array $font ): bool => ( $font['mono'] ?? null ) === true, $fonts ) === [ 'system-sans' => false, 'system-serif' => false, 'system-mono' => true, 'good-font' => false, 'zeta-mono' => true ]
	&& preg_match( '/^"Zeta Mono", (.+, )?monospace$/D', $fonts['zeta-mono']['stack'] ) === 1 );
\Nino\Filesystem::removeDir( \Nino\Filesystem::path( $appData, '/fonts/zeta-mono' ) );

// a folder that is a link is no font, though what it points at is one
mkdir( $sandbox. '/font-elsewhere' );
copy( \Nino\Filesystem::path( $appData, '/fonts/good-font/font.json' ), $sandbox. '/font-elsewhere/font.json' );
copy( \Nino\Filesystem::path( $appData, '/fonts/good-font/a.woff2' ), $sandbox. '/font-elsewhere/a.woff2' );
symlink( $sandbox. '/font-elsewhere', \Nino\Filesystem::path( $appData, '/fonts' ). '/linked-font' );
check( 'a folder of public/fonts/ that is a link is no font, though what it points at is one', isset( Brand::fonts( $appData )['linked-font'] ) === false && isset( Brand::fonts( $appData )['good-font'] ) === true && Brand::clean( $appData, [ 'font-title' => 'linked-font' ] ) === 'font-title' );
check( 'a font of the project is a value of a font key, and one that is stored stays one without its folder - a request that leaves it alone does not refuse it', Brand::clean( $appData, [ 'font-title' => 'good-font' ] ) === [ 'font-title' => 'good-font' ]
	&& Brand::clean( $appData, [ 'font-title' => 'gone-font' ] ) === 'font-title' && Brand::clean( $appData, [ 'font-title' => 'gone-font' ], [ 'font-title' => 'gone-font' ] ) === [ 'font-title' => 'gone-font' ]
	&& Brand::clean( $appData, [ 'font-title' => 'other-gone' ], [ 'font-title' => 'gone-font' ] ) === 'font-title' && Brand::clean( $appData, [ 'font-title' => '../x' ], [ 'font-title' => '../x' ] ) === 'font-title' );
check( 'the stored values are read for what they say, each by itself: a value that is wrong is not set and the others stay, and a font whose folder is gone stays', Brand::read( $appData, [ 'color-1' => 'red', 'tone' => 'warm', 'font-text' => 'gone-font', 'font-title' => '../x', 'size' => 'large', 'logo' => 'x' ] ) === [ 'tone' => 'warm', 'font-text' => 'gone-font' ]
	&& Brand::read( $appData, 'no' ) === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nC. The values\n";

$appData = designSite( 'design-values' );
$file = ninoSandboxDir( $appData ). '/private/data/design/design.json';

check( 'a project that set nothing has no values, the empty map the unit put there and no stylesheet', Design::values( $appData ) === [] && trim( (string) file_get_contents( $file ) ) === '{}' && is_file( ninoSandboxDir( $appData ). '/private/assets/brand.css' ) === false );
check( 'the values are written whole: a colour in lower case, a size of medium left out, in the order of the brand and then the sizes', Design::restore( $appData, [ 'text' => 'large', 'size' => 'medium', 'color-1' => '#9A4B1D', 'space' => 'small' ] ) === true
	&& json_decode( (string) file_get_contents( $file ), true ) === [ 'color-1' => '#9a4b1d', 'text' => 'large', 'space' => 'small' ] && array_keys( json_decode( (string) file_get_contents( $file ), true ) ) === [ 'color-1', 'text', 'space' ]
	&& Design::values( $appData ) === [ 'color-1' => '#9a4b1d', 'text' => 'large', 'space' => 'small' ] );
check( 'a value that is taken back is not there, and so is a size set back to medium: set and not set are the two states of a value', Design::restore( $appData, [ 'color-1' => '#9a4b1d', 'text' => 'medium' ] ) === true && Design::values( $appData ) === [ 'color-1' => '#9a4b1d' ]
	&& Design::restore( $appData, [] ) === true && Design::values( $appData ) === [] && trim( (string) file_get_contents( $file ) ) === '{}' );

Design::restore( $appData, [ 'color-1' => '#9a4b1d', 'size' => 'large' ] );
$before = (string) file_get_contents( $file );
$wrong = [ [ 'size' => 'huge' ], [ 'size' => 1 ], [ 'text' => null ], [ 'space' => [ 'small' ] ], [ 'logo' => 'x.svg' ], [ 'color-1' => 'red' ], [ 'font-title' => '../x' ], [ 'mode' => 'blue' ] ];
$said = [];

foreach( $wrong as $input ) {
	$said[] = Design::clean( $appData, $input ) === array_key_first( $input ) && Design::restore( $appData, $input ) === false && count( ninoWarnings() ) === 1;
}

check( 'a value the key does not take - a size that is none, a key there is none of - is refused by name and nothing is written: '. count( $said ). ' of them, each with a warning', array_values( array_unique( $said ) ) === [ true ] && (string) file_get_contents( $file ) === $before );
check( 'an input that is no map is refused with the empty name, the values are looked at by their keys and a size is a word of the three', Design::clean( $appData, 'no' ) === '' && Design::clean( $appData, [ 'size' => 'small', 'text' => 'medium', 'space' => 'large' ] ) === [ 'size' => 'small', 'space' => 'large' ]
	&& Design::clean( $appData, [] ) === [] );

file_put_contents( $file, json_encode( [ 'color-1' => 'red', 'tone' => 'warm', 'size' => 'medium', 'text' => 'large', 'space' => 'huge', 'logo' => 'x', 'font-title' => '../x' ] ) );
check( 'a file that was written by hand is read for what it says, each value by itself: what is wrong or medium is not set', Design::values( $appData ) === [ 'tone' => 'warm', 'text' => 'large' ] );
file_put_contents( $file, 'not json' );
check( 'a file that is no json holds no value', Design::values( $appData ) === [] );
ninoWarnings();

$said = [];

foreach( [ 'a text that is no json' => 'not json', 'a list' => '[ 1, 2 ]', 'a string' => '"dark"', 'a null' => 'null', 'nothing at all' => '' ] as $what => $bytes ) {
	file_put_contents( $file, $bytes );
	unset( $appData['./nino/filesystem/cache'] );
	clearstatcache();
	$said[$what] = Design::values( $appData ) === [] && count( ninoWarnings() ) === 1;
}

file_put_contents( $file, '{}' );
unset( $appData['./nino/filesystem/cache'] );
clearstatcache();
$quiet = Design::values( $appData ) === [] && ninoWarnings() === [];
file_put_contents( $file, '[]' );
unset( $appData['./nino/filesystem/cache'] );
clearstatcache();
check( 'a file that holds no map - no json, a list, a string, a null, nothing - holds no value and raises one warning; the empty map and the empty list are quiet', array_values( array_unique( $said ) ) === [ true ] && count( $said ) === 5 && $quiet === true && Design::values( $appData ) === [] && ninoWarnings() === [] );

check( 'the stamp is the same for the same values in any order, and another for another value or none', Design::stamp( [ 'color-1' => '#111111', 'size' => 'large' ] ) === Design::stamp( [ 'size' => 'large', 'color-1' => '#111111' ] )
	&& Design::stamp( [ 'color-1' => '#111111' ] ) !== Design::stamp( [ 'color-1' => '#111112' ] ) && Design::stamp( [] ) !== Design::stamp( [ 'size' => 'large' ] ) && preg_match( '/^[0-9a-f]{64}$/', Design::stamp( [] ) ) === 1 );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nD. The suggestion\n";

$appData = designSite( 'design-hook' );
designFont( $appData, 'open-sans', 'Open Sans' );
$answer = [ 'value' => [] ];
\Nino\Callbacks::registerCallback( $appData, Design::SUGGESTION, static function( array &$appData, mixed &$args ) use ( &$answer ): mixed { return $answer['value']; } );
$cssFile = ninoSandboxDir( $appData ). '/private/assets/brand.css';

$answer['value'] = [];
check( 'an answer of nothing is no suggestion', Design::suggestion( $appData ) === [] && ninoWarnings() === [] );
$answer['value'] = [ 'color-2' => '#112233', 'mode' => 'dark', 'font-text' => 'open-sans' ];
check( 'an answer is a map of the values of the brand, checked: it is what the hook gave', Design::suggestion( $appData ) === [ 'color-2' => '#112233', 'mode' => 'dark', 'font-text' => 'open-sans' ] && ninoWarnings() === [] );

$notSuggestions = [ 'a string' => 'dark', 'a list of colours' => [ '#112233' ], 'a key of nobody' => [ 'color-2' => '#112233', 'logo' => 'x.svg' ], 'a size' => [ 'size' => 'large' ], 'a colour that is none' => [ 'color-1' => 'red' ], 'a font that is a path' => [ 'font-title' => '../x' ], 'a mode that is none' => [ 'mode' => 'blue' ], 'a number' => 7 ];
$counted = [];

foreach( $notSuggestions as $what => $bad ) {
	$answer['value'] = $bad;
	$result = Design::suggestion( $appData );
	$warnings = ninoWarnings();
	$counted[$what] = $result === [] && count( $warnings ) === 1 && str_contains( $warnings[0], Design::SUGGESTION ) === true;
}

check( 'an answer that is none counts as none, with one warning that names the hook: '. implode( ', ', array_keys( $notSuggestions ) ), array_values( array_unique( $counted ) ) === [ true ] && count( $counted ) === count( $notSuggestions ) );

// Per value: the own one, else the suggestion, else nothing - for each of the keys and in every mix of the three states
$sample = [ 'color-1' => [ '#aa0000', '#bb0000' ], 'color-2' => [ '#00aa00', '#00bb00' ], 'tone' => [ 'warm', 'cool' ], 'mode' => [ 'dark', 'light' ], 'font-title' => [ 'open-sans', 'system-serif' ], 'font-text' => [ 'open-sans', 'system-mono' ], 'font-button' => [ 'system-serif', 'open-sans' ], 'font-mono' => [ 'open-sans', 'system-serif' ] ];
$mixes = [];

foreach( $sample as $key => [ $mine, $theirs ] )
	foreach( [ 'own' => [ [ $key => $mine ], [] ], 'suggested' => [ [], [ $key => $theirs ] ], 'both' => [ [ $key => $mine ], [ $key => $theirs ] ], 'none' => [ [], [] ] ] as $state => [ $values, $suggestion ] ) {

		$effective = Brand::effective( $appData, $values, $suggestion );
		$named = Brand::named( $values, $suggestion );
		$expected = [ 'own' => $mine, 'suggested' => $theirs, 'both' => $mine, 'none' => designStandard()[$key] ][$state];
		$mixes[$key. ' '. $state] = $effective[$key] === $expected && $named === ( $state === 'none' ? [] : [ $key ] );
	}

check( 'for each of the values and each of the four states - own, suggested, both, none - the value is the own one, else the suggestion, else the default, and it is named where there is an own value or a suggestion: '. count( $mixes ). ' mixes', array_values( array_unique( $mixes ) ) === [ true ] && count( $mixes ) === 32 );

// The same, as the stylesheet the build writes through the hook: all values in one go, three parts of them own, two suggested, two of both
$all = [ 'color-1' => '#aa0000', 'tone' => 'warm', 'font-title' => 'open-sans', 'font-button' => 'system-serif' ];
$suggested = [ 'color-1' => '#bb0000', 'color-2' => '#00bb00', 'mode' => 'dark', 'font-title' => 'system-mono', 'font-text' => 'open-sans' ];
$answer['value'] = $suggested;
check( 'the build asks the hook: with no value of the project the stylesheet follows the suggestion, in every value it names', Design::build( $appData ) === true && designRoot( (string) file_get_contents( $cssFile ) )['--brand-color-1'] === '#bb0000' && designRoot( (string) file_get_contents( $cssFile ) )['--brand-color-2'] === '#00bb00'
	&& designRoot( (string) file_get_contents( $cssFile ) )['--brand-scheme'] === 'dark' && designRoot( (string) file_get_contents( $cssFile ) )['--brand-font-title'] === Brand::SYSTEM['system-mono'] && designRoot( (string) file_get_contents( $cssFile ) )['--brand-font-text'] === Brand::fonts( $appData )['open-sans']['stack']
	&& isset( designRoot( (string) file_get_contents( $cssFile ) )['--brand-font-button'] ) === false );
check( '...and the suggestion is never written as a value of the project', Design::values( $appData ) === [] && trim( (string) file_get_contents( ninoSandboxDir( $appData ). '/private/data/design/design.json' ) ) === '{}' );

check( 'the values of the project go before the suggestion in every value they set, and the suggestion stands in the others', Design::restore( $appData, $all ) === true && Design::values( $appData ) === $all
	&& designRoot( (string) file_get_contents( $cssFile ) )['--brand-color-1'] === '#aa0000' && designRoot( (string) file_get_contents( $cssFile ) )['--brand-color-2'] === '#00bb00'
	&& designRoot( (string) file_get_contents( $cssFile ) )['--brand-scheme'] === 'dark' && designRoot( (string) file_get_contents( $cssFile ) )['--brand-font-title'] === Brand::fonts( $appData )['open-sans']['stack']
	&& designRoot( (string) file_get_contents( $cssFile ) )['--brand-font-text'] === Brand::fonts( $appData )['open-sans']['stack'] && designRoot( (string) file_get_contents( $cssFile ) )['--brand-font-button'] === Brand::SYSTEM['system-serif'] );
check( 'taking an own value back lets the suggestion stand, the others stay: the file holds what the project set and no suggestion', Design::restore( $appData, [ 'tone' => 'warm', 'font-button' => 'system-serif' ] ) === true
	&& designRoot( (string) file_get_contents( $cssFile ) )['--brand-color-1'] === '#bb0000' && designRoot( (string) file_get_contents( $cssFile ) )['--brand-font-title'] === Brand::SYSTEM['system-mono']
	&& json_decode( (string) file_get_contents( ninoSandboxDir( $appData ). '/private/data/design/design.json' ), true ) === [ 'tone' => 'warm', 'font-button' => 'system-serif' ] );

$answer['value'] = [ 'color-1' => 'red' ];
check( 'a bad answer of the hook is none: the build is that of the values of the project alone, with a warning', Design::build( $appData ) === true && count( ninoWarnings() ) === 1 && isset( designRoot( (string) file_get_contents( $cssFile ) )['--brand-color-1'] ) === false
	&& isset( designRoot( (string) file_get_contents( $cssFile ) )['--brand-ground-base'] ) === true && designRoot( (string) file_get_contents( $cssFile ) )['--brand-font-button'] === Brand::SYSTEM['system-serif'] && isset( designRoot( (string) file_get_contents( $cssFile ) )['--brand-scheme'] ) === false );
$answer['value'] = [];

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nE. The stylesheet\n";

$appData = designSite( 'design-css' );
designFont( $appData, 'open-sans', 'Open Sans', 'sans-serif', [ 400, 700 ] );
designFont( $appData, 'lora', 'Lora', 'serif' );
$cssFile = ninoSandboxDir( $appData ). '/private/assets/brand.css';

check( 'where nothing is named there is no text and no file', Design::css( $appData, [], [] ) === '' && Design::build( $appData ) === true && is_file( $cssFile ) === false );

$cases = [
	'nothing'				=> [ [], [] ],
	'a colour'			=> [ [ 'color-1' => '#9a4b1d' ], [] ],
	'colour 2 alone'	=> [ [ 'color-2' => '#112233' ], [] ],
	'a tone'				=> [ [ 'tone' => 'warm' ], [] ],
	'the mode'			=> [ [ 'mode' => 'light' ], [ 'mode' => 'dark' ] ],
	'fonts'					=> [ [ 'font-title' => 'open-sans', 'font-text' => 'lora', 'font-button' => 'open-sans', 'font-mono' => 'lora' ], [] ],
	'sizes'					=> [ [ 'size' => 'large', 'text' => 'small', 'space' => 'large' ], [] ],
	'everything'		=> [ [ 'color-1' => '#9a4b1d', 'color-2' => '#112233', 'tone' => 'cool', 'mode' => 'auto', 'font-title' => 'lora', 'font-text' => 'open-sans', 'font-button' => 'system-mono', 'size' => 'small', 'text' => 'large', 'space' => 'small' ], [] ],
	'a suggestion'	=> [ [ 'size' => 'large' ], [ 'color-1' => '#bb0000', 'tone' => 'warm', 'font-title' => 'lora' ] ],
	'a gradient'		=> [ [ 'gradient-1-from' => '#9a4b1d' ], [] ],
	'both ends'			=> [ [ 'color-1' => '#9a4b1d', 'gradient-2-from' => '#112233', 'gradient-2-to' => '#445566' ], [] ],
	'a veil'				=> [ [ 'gradient-1-to' => 'transparent', 'mode' => 'light' ], [] ],
	'a gradient off'	=> [ [ 'color-1' => '#9a4b1d', 'gradient-1-off' => 'none', 'gradient-1-from' => '#112233', 'gradient-2-off' => 'none' ], [] ],
	'a gradient suggested'	=> [ [ 'size' => 'large' ], [ 'gradient-2-to' => '#112233', 'gradient-1-off' => 'none' ] ],
];
$shape = [];
$same = [];
$quiet = [];

foreach( $cases as $what => [ $values, $suggestion ] ) {

	$css = Design::css( $appData, $values, $suggestion );
	$text = (string) preg_replace( '/^@font-face \{[^{}\n]*\}\n/m', '', $css );
	$follows = preg_match( '/^:where\( :root \) \{\n\t--brand-color-2: initial;\n\t--brand-on-color-2: initial;\n\}\n/m', $text ) === 1;
	$text = (string) preg_replace( '/^:where\( :root \) \{\n\t--brand-color-2: initial;\n\t--brand-on-color-2: initial;\n\}\n/m', '', $text );
	$quiet[$what] = str_contains( $css, 'gradient' ) === in_array( $what, [ 'a gradient', 'both ends', 'a veil', 'a gradient off', 'a gradient suggested' ], true );
	// The one line that is not a --brand-* token is --page-gradient-<n>-on: initial, the writing of a gradient that is off
	$shape[$what] = $css === '' ? $what === 'nothing' : preg_match( '/^:root \{\n(\t--brand-[a-z0-9-]+: [^;\n]+;\n|\t--page-gradient-[12]-on: initial;\n)+\}\n$/', $text ) === 1 && substr_count( $css, '{' ) === substr_count( $text, '{' ) + substr_count( $css, '@font-face' ) + ( $follows === true ? 1 : 0 ) && substr_count( $text, '{' ) === 1;
	$same[$what] = $css === Design::css( $appData, $values, $suggestion ) && $css === Design::css( $appData, array_reverse( $values, true ), array_reverse( $suggestion, true ) );
}

check( 'the stylesheet holds font faces and one :root rule of --brand-* tokens, and where the second colour follows the first one rule :where( :root ) of its two initial lines - no other selector, no other property - for each of '. count( $cases ). ' sets of values', array_values( array_unique( $shape ) ) === [ true ] );
check( 'a brand that names nothing of a gradient writes no line of a gradient, one that does writes them: '. implode( ', ', array_keys( $cases ) ), array_values( array_unique( $quiet ) ) === [ true ] );
check( 'the same values give the same bytes, whatever the order they are given in', array_values( array_unique( $same ) ) === [ true ] );

$colour1 = designRoot( Design::css( $appData, [ 'color-1' => '#9a4b1d' ], [] ) );
$colour2 = designRoot( Design::css( $appData, [ 'color-2' => '#112233' ], [] ) );
$tone = designRoot( Design::css( $appData, [ 'tone' => 'warm' ], [] ) );
$pairLines = [ '--brand-ground-base', '--brand-ground-alt', '--brand-ground-tint', '--brand-ink-base', '--brand-ink-quiet-base', '--brand-line-base', '--brand-accent-base', '--brand-on-accent-base' ];
// What the second colour and the tone make without the first colour: not the tint, which is the first colour's, nor the accent and what is written on it
$otherLines = [ '--brand-ground-base', '--brand-ground-alt', '--brand-ink-base', '--brand-ink-quiet-base', '--brand-line-base' ];
$palette2 = Palette::make( designStandard()['color-1'], '#112233', 'neutral' );
check( 'a colour that is named has its line and the colour written on it, the second colour that is not named follows it, and the eight pairs of the palette follow', array_keys( $colour1 ) === array_merge( [ '--brand-color-1', '--brand-on-color-1' ], $pairLines ) && array_keys( designWhere( Design::css( $appData, [ 'color-1' => '#9a4b1d' ], [] ) ) ) === [ '--brand-color-2', '--brand-on-color-2' ] && $colour1['--brand-color-1'] === '#9a4b1d' && $colour1['--brand-on-color-1'] === Palette::make( '#9a4b1d', designStandard()['color-2'], 'neutral' )['on-color-1']
	&& $colour1['--brand-accent-base'] === 'light-dark( '. Palette::make( '#9a4b1d', designStandard()['color-2'], 'neutral' )['light']['accent']. ', '. Palette::make( '#9a4b1d', designStandard()['color-2'], 'neutral' )['dark']['accent']. ' )' );
check( 'the second colour alone writes no line for the first - a style.css that sets the first colour stays what the page shows, the accent and the tint of its grounds with it - and the grounds are worked out from the first colour as it stands', array_keys( $colour2 ) === array_merge( [ '--brand-color-2', '--brand-on-color-2' ], $otherLines )
	&& isset( $colour2['--brand-color-1'] ) === false && isset( $colour2['--brand-on-color-1'] ) === false && $colour2['--brand-color-2'] === '#112233' && $colour2['--brand-ground-alt'] === 'light-dark( '. $palette2['light']['alt']. ', '. $palette2['dark']['alt']. ' )' );
check( 'a tone that is not neutral writes the pairs and no colour at all, and the neutral tone named is nothing to write', array_keys( $tone ) === $otherLines && Design::css( $appData, [ 'tone' => 'neutral' ], [] ) === '' && Design::css( $appData, [ 'tone' => 'neutral', 'mode' => 'dark' ], [] ) === ":root {\n\t--brand-scheme: dark;\n}\n" );
check( 'the mode is a scheme: light dark for auto, and it is written alone where it is named alone', designRoot( Design::css( $appData, [ 'mode' => 'auto' ], [] ) ) === [ '--brand-scheme' => 'light dark' ] && designRoot( Design::css( $appData, [], [ 'mode' => 'light' ] ) ) === [ '--brand-scheme' => 'light' ] );

// The gradients: what a brand names of one is written, the part it does not name is written out from the colours as they stand, and a gradient that is not named is the kernel's
$first = designRoot( Design::css( $appData, [ 'gradient-1-from' => '#f2c200' ], [] ) );
$toOnly = designRoot( Design::css( $appData, [ 'color-1' => '#9a4b1d', 'gradient-2-to' => '#112233' ], [] ) );
$veil = array_filter( designRoot( Design::css( $appData, [ 'color-1' => '#9a4b1d', 'gradient-1-to' => 'transparent' ], [] ) ), static fn( string $token ): bool => str_contains( $token, 'gradient' ), ARRAY_FILTER_USE_KEY );
$lone = designRoot( Design::css( $appData, [ 'gradient-1-to' => 'transparent' ], [] ) );
$off = designRoot( Design::css( $appData, [ 'gradient-1-off' => 'none', 'gradient-1-from' => '#112233', 'gradient-1-to' => '#445566' ], [] ) );
$effective = Brand::effective( $appData, [ 'color-1' => '#9a4b1d' ], [] );
check( 'a start alone writes the start and the colour written on it, in that order, and nothing of the end - the brand does not know the second colour, which the own css of the project may set, so that the end is the kernel\'s and is not corrected - no palette, no colour and nothing of the other gradient',
	array_keys( $first ) === [ '--brand-gradient-1-from', '--brand-on-gradient-1' ] && $first['--brand-gradient-1-from'] === '#f2c200'
	&& $first['--brand-on-gradient-1'] === Palette::on( '#f2c200' ) && $first['--brand-on-gradient-1'] !== Palette::on( designStandard()['color-2'] ) && designWhere( Design::css( $appData, [ 'gradient-1-from' => '#f2c200' ], [] ) ) === [] );
check( 'gradient 2 runs from the second colour to the first where its end alone is named, and the second colour that follows the first is the one written; the writing is the one of its start',
	array_keys( array_filter( $toOnly, static fn( string $token ): bool => str_contains( $token, 'gradient' ), ARRAY_FILTER_USE_KEY ) ) === [ '--brand-gradient-2-from', '--brand-gradient-2-to', '--brand-on-gradient-2' ]
	&& $toOnly['--brand-gradient-2-from'] === $effective['color-2'] && $toOnly['--brand-gradient-2-to'] === '#112233' && $toOnly['--brand-on-gradient-2'] === Palette::on( $effective['color-2'] ) && isset( $toOnly['--brand-gradient-1-from'] ) === false );
check( 'an end that is transparent is written as the word, with the start - the first colour, which the brand names - written out beside it as a pair of its colour with an opacity for the light page and the dark one, the page\'s own ground under it and the ink of the page on it; where the brand does not know the start the word is all that is written',
	$lone === [ '--brand-gradient-1-to' => 'transparent' ] && $veil['--brand-gradient-1-to'] === 'transparent' && array_map( static fn( string $color ): string => substr( $color, 0, 7 ), designPair( $veil['--brand-gradient-1-from'] ) ) === [ '#9a4b1d', '#9a4b1d' ]
	&& preg_match( '/^#[0-9a-f]{8}$/', designPair( $veil['--brand-gradient-1-from'] )[0] ) === 1 && $veil['--brand-gradient-1-under'] === 'var(--brand-ground-base)' && $veil['--brand-on-gradient-1'] === 'var(--brand-ink-base)'
	&& array_keys( $veil ) === [ '--brand-gradient-1-from', '--brand-gradient-1-to', '--brand-gradient-1-under', '--brand-on-gradient-1' ] );
check( 'a gradient that is off writes the two lines - its no and the writing of the page gradient as initial - and no colour of it, whatever else the brand names of that gradient; the other gradient is the kernel\'s',
	array_keys( $off ) === [ '--brand-gradient-1-off', '--page-gradient-1-on' ] && $off['--brand-gradient-1-off'] === 'none' && $off['--page-gradient-1-on'] === 'initial' );
check( 'no line of a gradient that has a run of two colours is a light-dark() pair: its colours are the same in a light and a dark page',
	str_contains( implode( "\n", array_filter( array_merge( $first, $toOnly, $off ), static fn( string $token ): bool => str_contains( $token, 'gradient' ), ARRAY_FILTER_USE_KEY ) ), 'light-dark' ) === false );

// The pins of the end and of the veil work in a function of their own: they name many variables the rest of the suite uses
( static function() use ( &$appData ): void {

	// The end of a gradient moves until the writing on the start holds along the run. The pairs are inputs: a pair that holds as the kernel has it, and a pair of each kind that does not
	$ends = [ 'dark and blue' => [ '#1c5db8', '#17233a' ], 'warm' => [ '#9a4b1d', '#e8b04a' ], 'violet' => [ '#7b2ff7', '#f107a3' ], 'one colour' => [ '#1c5db8', null ], 'bright, one colour' => [ '#f2c200', null ], 'bright and dark' => [ '#f2c200', '#17233a' ] ];
	$holding = [];
	$moved = [];
	$grid = [];
	$stands = [];

	foreach( $ends as $what => [ $colour1, $colour2 ] ) {

		$values = [ 'color-1' => $colour1 ] + ( $colour2 === null ? [] : [ 'color-2' => $colour2 ] );
		$css = Design::css( $appData, $values, [] );
		$root = designRoot( $css );
		$second = $colour2 ?? designMixed( $colour1 );

		foreach( [ 1 => [ $colour1, $second ], 2 => [ $second, $colour1 ] ] as $number => [ $start, $end ] ) {

			// The kernel's gradient as it stands: the writing is the one of the start, white or black, whichever carries better
			$kernel = designLeast( Palette::contrast( '#ffffff', $start ) >= Palette::contrast( '#000000', $start ) ? '#ffffff' : '#000000', $start, $end );
			[ $from, $to, $on ] = designRun( $root, $number );
			$token = '--brand-gradient-'. $number. '-to';
			$stands[$what. ' '. $number] = $from === $start && designLeast( $on, $from, $to ) >= Palette::TARGET && Palette::contrast( $on, $from ) >= Palette::TARGET;

			if( $kernel >= Palette::TARGET )
				$holding[$what. ' '. $number] = str_contains( $css, 'gradient-'. $number ) === false && isset( $root[$token] ) === false;
			else {

				// The end is on the grid the search walks - the lightness of the end that was chosen moved by whole steps of .005 away from the writing, its chroma and its hue kept
				// - and one step back towards the end that was chosen does not hold
				[ $lightness, $chroma, $hue ] = designOklch( $end );
				$sign = $on === '#ffffff' ? -1 : 1;
				$steps = (int) round( ( designOklch( $to )[0] - $lightness ) / ( 0.005 * $sign ) );
				$grid[$what. ' '. $number] = $steps >= 1 && $to === designScreen( $lightness + $sign * $steps * 0.005, $chroma, $hue )
					&& designLeast( $on, $from, designScreen( $lightness + $sign * ( $steps - 1 ) * 0.005, $chroma, $hue ) ) < Palette::TARGET;
			}

			if( $kernel < Palette::TARGET )
				$moved[$what. ' '. $number] = isset( $root[$token] ) === true && $root[$token] !== $end && $root['--brand-gradient-'. $number. '-from'] === $start && isset( $root['--brand-on-gradient-'. $number] ) === true
				&& array_keys( array_filter( $root, static fn( string $key ): bool => str_ends_with( $key, 'gradient-'. $number. '-from' ) || str_ends_with( $key, 'gradient-'. $number. '-to' ) || str_ends_with( $key, 'gradient-'. $number ), ARRAY_FILTER_USE_KEY ) ) === [ '--brand-gradient-'. $number. '-from', $token, '--brand-on-gradient-'. $number ];
		}
	}

	check( 'the writing on a gradient of the brand holds the target along the whole run - eleven points, the first of them the start - for every pair of '. count( $ends ). ' brands and both gradients, worked out from the stylesheet it writes',
		count( $stands ) === 12 && array_values( array_unique( $stands ) ) === [ true ] );
	check( 'the end that is moved is the one the search reaches in whole steps of .005 of lightness from the end that was chosen, away from the writing, with its chroma and its hue, and one step back does not hold: '. count( $grid ). ' ends',
		count( $grid ) === count( $moved ) && $grid !== [] && array_values( array_unique( $grid ) ) === [ true ] );
	check( 'a gradient the kernel draws with the writing holding the target along the run is left to the kernel: no line, and one that does not hold has its three lines written whole, the start, the moved end and the writing - at least one of each',
		$holding !== [] && $moved !== [] && array_values( array_unique( $holding ) ) === [ true ] && array_values( array_unique( $moved ) ) === [ true ] );

	// A start whose writing does not reach the target by itself leaves no end that holds: the end is the extreme, and where that is the end that was chosen nothing moved
	$lone = Palette::gradient( '#006cff', '#ffffff', Palette::on( '#006cff' ) );
	$wide = Palette::gradient( '#006cff', '#f0f0f0', Palette::on( '#006cff' ) );
	check( 'the end is said to be moved only where the end that is answered is another one than the end that was given',
		Palette::contrast( Palette::on( '#006cff' ), '#006cff' ) < Palette::TARGET && $lone['to'] === '#ffffff' && $lone['adjusted'] === false && $wide['to'] === '#ffffff' && $wide['adjusted'] === true );

	// An end that the brand names moves like the kernel's, the start named moves the writing with it, and a veil has no run of two colours to hold
	$named = designRoot( Design::css( $appData, [ 'color-1' => '#1c5db8', 'gradient-1-from' => '#f2c200', 'gradient-1-to' => '#222222' ], [] ) );
	[ $from, $to, $on ] = designRun( $named, 1 );
	check( 'an end the brand names that does not hold is moved as the end of the kernel is: the start, the end that is written and the writing of the start are all written, and the writing holds along the run',
		$from === '#f2c200' && $to !== '#222222' && $on === Palette::on( '#f2c200' ) && designLeast( $on, $from, $to ) >= Palette::TARGET && designLeast( $on, $from, '#222222' ) < Palette::TARGET );
	check( 'the end that is written is one colour, the same for a light and a dark page',
		preg_match( '/^#[0-9a-f]{6}$/', $to ) === 1 && preg_match( '/^#[0-9a-f]{6}$/', designRun( designRoot( Design::css( $appData, [ 'color-1' => '#f2c200' ], [] ) ), 2 )[1] ) === 1 );

	// The veil: the opacity is the largest one, in whole percent, at which the ink and the quiet ink hold on the ground of the page, for the light mode and for the dark one
	$veils = [];
	$limits = [];

	foreach( [ 'dark and blue' => [ '#1c5db8', '#17233a' ], 'warm' => [ '#9a4b1d', '#e8b04a' ], 'violet' => [ '#7b2ff7', '#f107a3' ], 'bright' => [ '#f2c200', null ] ] as $what => [ $colour1, $colour2 ] )
		foreach( [ 1, 2 ] as $number ) {

			$values = [ 'color-1' => $colour1, 'gradient-'. $number. '-to' => 'transparent' ] + ( $colour2 === null ? [] : [ 'color-2' => $colour2 ] );
			$root = designRoot( Design::css( $appData, $values, [] ) );
			$pairs = [ 'light' => [], 'dark' => [] ];
			[ $pairs['light']['color'], $pairs['dark']['color'] ] = designPair( $root['--brand-gradient-'. $number. '-from'] );
			[ $pairs['light']['ground'], $pairs['dark']['ground'] ] = designPair( $root['--brand-ground-base'] );
			[ $pairs['light']['ink'], $pairs['dark']['ink'] ] = designPair( $root['--brand-ink-base'] );
			[ $pairs['light']['quiet'], $pairs['dark']['quiet'] ] = designPair( $root['--brand-ink-quiet-base'] );

			foreach( $pairs as $mode => $pair ) {

				$alpha = (int) hexdec( substr( $pair['color'], 7, 2 ) );
				$start = substr( $pair['color'], 0, 7 );
				$percent = 0;

				// The opacity in percent that the byte of the stylesheet is: the largest one of the whole percents whose byte is not above it
				for( $step = 0; $step <= 100; $step++ )
					if( designAlpha( $step ) <= $alpha )
						$percent = $step;

				$veils[$what. ' '. $number. ' '. $mode] = $start === ( $number === 1 ? $colour1 : ( $colour2 ?? designMixed( $colour1 ) ) ) && designVeilHolds( $start, $pair['ground'], $pair['ink'], $pair['quiet'], $alpha ) === true
					&& ( $percent === 100 || designVeilHolds( $start, $pair['ground'], $pair['ink'], $pair['quiet'], designAlpha( $percent + 1 ) ) === false );
				$limits[$what. ' '. $mode] = $percent;
			}
		}

	check( 'the opacity of a veil holds the ink and the quiet ink over the ground of the page in the light mode and in the dark one, and one percent more does not, unless the whole of it holds: '. count( $veils ). ' veils of 4 brands and both gradients',
		count( $veils ) === 16 && array_values( array_unique( $veils ) ) === [ true ] );
	check( 'the opacity is worked out for the brand and the mode: a bright start allows another opacity than a dark one, and the light mode another than the dark one',
		$limits['bright light'] !== $limits['dark and blue light'] && $limits['bright dark'] !== $limits['dark and blue dark'] && $limits['dark and blue light'] !== $limits['dark and blue dark'] );

	// The kernel's gradient of a brand that names nothing of it, where the writing holds, is not touched; the gradient that is off has no figures
	check( 'a gradient that is off has no run to hold and a veil has no end to move: neither writes a colour of a run',
		str_contains( implode( "\n", array_keys( array_filter( designRoot( Design::css( $appData, [ 'color-1' => '#f2c200', 'gradient-1-off' => 'none', 'gradient-2-off' => 'none' ], [] ) ), static fn( string $value, string $token ): bool => str_starts_with( $token, '--brand-gradient' ) && str_ends_with( $token, '-off' ) === false, ARRAY_FILTER_USE_BOTH ) ) ), 'gradient' ) === false );

} )();

// The three sizes: every combination of small, medium and large, each with the factor the one constant has for it - no factor is written here
$combinations = [];
$right = [];

foreach( [ 'small', 'medium', 'large' ] as $size )
	foreach( [ 'small', 'medium', 'large' ] as $text )
		foreach( [ 'small', 'medium', 'large' ] as $space ) {

			$values = [ 'size' => $size, 'text' => $text, 'space' => $space ];
			$expected = [];

			foreach( $values as $key => $step )
				if( $step !== 'medium' )
					$expected['--brand-scale-'. $key] = Design::FACTORS[$key][$step];

			$css = Design::css( $appData, $values, [] );
			$combinations[] = $size. '/'. $text. '/'. $space;
			$right[] = array_map( 'floatval', designRoot( $css ) ) === $expected && ( $expected === [] ? $css === '' : substr_count( $css, 'brand-scale' ) === count( $expected ) );
		}

check( 'all '. count( $combinations ). ' combinations of the three sizes give the factors of the constant, each as a plain number, and medium writes no line', count( $combinations ) === 27 && array_values( array_unique( $right ) ) === [ true ] && array_sum( array_map( 'intval', $right ) ) === 27
	&& preg_match( '/^\d+(\.\d*[1-9])?$/D', (string) ( designRoot( Design::css( $appData, [ 'size' => 'large' ], [] ) )['--brand-scale-size'] ?? '' ) ) === 1 );
check( 'a size is written by the file the project keeps: medium never reaches it', Design::restore( $appData, [ 'size' => 'medium', 'text' => 'large', 'space' => 'medium' ] ) === true && array_map( 'floatval', designRoot( (string) file_get_contents( $cssFile ) ) ) === [ '--brand-scale-text' => Design::FACTORS['text']['large'] ] );
check( 'the factors are the one constant: three sizes of three steps, small under the standard, large over it, and every standard of it is 1', array_keys( Design::FACTORS ) === [ 'size', 'text', 'space' ]
	&& array_filter( Design::FACTORS, static fn( array $steps ): bool => array_keys( $steps ) !== [ 'small', 'medium', 'large' ] || $steps['medium'] !== 1.0 || $steps['small'] >= 1.0 || $steps['small'] <= 0.0 || $steps['large'] <= 1.0 ) === [] );

// A draft is looked at before it is written: a value that breaks out of the rule, a mode that is none and a suggestion that is none write nothing
$break = Design::css( $appData, [ 'color-1' => '#000000; } body { display: none', 'mode' => 'x', 'size' => 'huge', 'tone' => 'cool' ], [ 'mode' => 'x' ] );
$suggestedBreak = Design::css( $appData, [], [ 'color-2' => '#112233; } body { display: none', 'tone' => 'warm' ] );
check( 'css() checks what it is given: a value that is none of its key is not written - the rest of the draft is - and a suggestion that is none is none', str_contains( $break, 'display' ) === false && str_contains( $break, '--brand-scheme' ) === false && isset( designRoot( $break )['--brand-color-1'] ) === false
	&& isset( designRoot( $break )['--brand-ground-base'] ) === true && substr_count( $break, '{' ) === 1 && $suggestedBreak === '' && ninoWarnings() === [] );

// Fonts
$fontCss = Design::css( $appData, [ 'font-title' => 'open-sans', 'font-text' => 'lora', 'font-button' => 'open-sans' ], [] );
check( 'a font named has its stack and a face for each file of its folder, once however often it is named', designRoot( $fontCss ) === [ '--brand-font-title' => Brand::fonts( $appData )['open-sans']['stack'], '--brand-font-text' => Brand::fonts( $appData )['lora']['stack'], '--brand-font-button' => Brand::fonts( $appData )['open-sans']['stack'] ]
	&& substr_count( $fontCss, '@font-face' ) === 3 && str_contains( $fontCss, '@font-face { font-family: "Open Sans"; font-style: normal; font-weight: 700; font-display: swap; src: url("[[/nino/public]]/fonts/open-sans/open-sans-700.woff2") format("woff2"); }' ) === true
	&& str_starts_with( $fontCss, '@font-face' ) === true );
check( 'a system font has its stack and no face', Design::css( $appData, [ 'font-title' => 'system-serif' ], [] ) === ":root {\n\t--brand-font-title: ". Brand::SYSTEM['system-serif']. ";\n}\n" );

// The font of the code: a line of its own with its face, and the stack of equal width of the system where its folder is gone
designFont( $appData, 'zeta-mono', 'Zeta Mono', 'monospace' );
$monoCss = Design::css( $appData, [ 'font-mono' => 'zeta-mono' ], [] );
check( 'the font of the code has its stack on --brand-font-mono and a face for its folder, and the font of the titles is not written for it', designRoot( $monoCss ) === [ '--brand-font-mono' => Brand::fonts( $appData )['zeta-mono']['stack'] ] && substr_count( $monoCss, '@font-face' ) === 1
	&& str_contains( $monoCss, 'url("[[/nino/public]]/fonts/zeta-mono/zeta-mono-400.woff2")' ) === true && designRoot( Design::css( $appData, [ 'font-mono' => 'system-serif' ], [] ) ) === [ '--brand-font-mono' => Brand::SYSTEM['system-serif'] ]
	&& designRoot( Design::css( $appData, [ 'font-title' => 'zeta-mono' ], [] ) ) === [ '--brand-font-title' => Brand::fonts( $appData )['zeta-mono']['stack'] ] );
Design::restore( $appData, [ 'font-mono' => 'zeta-mono' ] );
\Nino\Filesystem::removeDir( \Nino\Filesystem::path( $appData, '/fonts/zeta-mono' ) );
check( 'a font of the code whose folder is gone is the system stack of equal width with no face for it, not the one of the titles, and the value stays what the project set', Design::build( $appData ) === true && designRoot( (string) file_get_contents( $cssFile ) ) === [ '--brand-font-mono' => Brand::SYSTEM['system-mono'] ]
	&& str_contains( (string) file_get_contents( $cssFile ), '@font-face' ) === false && Design::values( $appData ) === [ 'font-mono' => 'zeta-mono' ] );
Design::restore( $appData, [] );

// A font that is named and whose folder is gone: the stack of the system, no face, and the value stays the project's own
Design::restore( $appData, [ 'font-title' => 'lora', 'font-text' => 'open-sans' ] );
\Nino\Filesystem::removeDir( \Nino\Filesystem::path( $appData, '/fonts/lora' ) );
check( 'a font whose folder is gone is the stack of the system with no face for it, while the others keep theirs and the value stays what the project set', Design::build( $appData ) === true && designRoot( (string) file_get_contents( $cssFile ) )['--brand-font-title'] === Brand::SYSTEM['system-sans']
	&& designRoot( (string) file_get_contents( $cssFile ) )['--brand-font-text'] === Brand::fonts( $appData )['open-sans']['stack'] && str_contains( (string) file_get_contents( $cssFile ), 'lora' ) === false && substr_count( (string) file_get_contents( $cssFile ), '@font-face' ) === 2
	&& Design::values( $appData ) === [ 'font-title' => 'lora', 'font-text' => 'open-sans' ] );
check( 'a request for the values that leaves that font alone does not refuse it, and one that names another font that is not there does', Design::clean( $appData, [ 'font-title' => 'lora', 'size' => 'large' ], Design::values( $appData ) ) === [ 'font-title' => 'lora', 'size' => 'large' ] && Design::clean( $appData, [ 'font-title' => 'lora' ] ) === 'font-title' );

// No file for nothing, and the file taken away when the last value goes
check( 'the file is there where something is named, written whole, and gone when the last value is taken back', is_file( $cssFile ) === true && Design::restore( $appData, [] ) === true && is_file( $cssFile ) === false && Design::build( $appData ) === true && is_file( $cssFile ) === false );
check( 'a file that was made by hand is taken away where nothing is named, and no temporary file stays', file_put_contents( $cssFile, ":root { --brand-color-1: #123456; }\n" ) > 0 && Design::build( $appData ) === true && is_file( $cssFile ) === false && glob( dirname( $cssFile ). '/*' ) === [ dirname( $cssFile ). '/style.css' ] );
check( 'building leaves the values as they are', Design::values( $appData ) === [] && ninoWarnings() === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nF. The bundle\n";

$appData = designSite( 'design-bundle' );
$cssFile = ninoSandboxDir( $appData ). '/private/assets/brand.css';
check( 'no stylesheet of the brand is in the bundle where there is no file', \Nino\Html::getAssets( $appData, '/.cache/style.css' ) === [ '/_nino/Nino.css', '/assets/style.css' ] && str_contains( designBundle( $appData ), '--brand-' ) === true );

Design::restore( $appData, [ 'color-1' => '#00aa00' ] );
$appData2 = designSite( 'design-bundle-second' );
copy( $cssFile, ninoSandboxDir( $appData2 ). '/private/assets/brand.css' );
\Nino\Html::init( $appData2 );
$appData2['/nino/html/assets']['/.cache/style.css'] = [ '/_nino/Nino.css', '/assets/style.css' ];
\Nino\Modules::callModules( $appData2, 'init' );
check( 'the stylesheet is added at the start where the file is there, at the end of the list, behind style.css, once however often it is asked', \Nino\Html::getAssets( $appData2, '/.cache/style.css' ) === [ '/_nino/Nino.css', '/assets/style.css', '/assets/brand.css' ]
	&& ( \Nino\Modules\Design::init( $appData2 ) ?? true ) === true && \Nino\Html::getAssets( $appData2, '/.cache/style.css' ) === [ '/_nino/Nino.css', '/assets/style.css', '/assets/brand.css' ] );

$bundle = designBundle( $appData2 );
check( 'the delivered bundle has the stylesheet of the project and then the brand, both in the layer of the project, after the kernel\'s', strpos( $bundle, '.own { color: red; }' ) !== false && strpos( $bundle, '--brand-color-1: #00aa00;' ) !== false
	&& strpos( $bundle, '.own { color: red; }' ) < strpos( $bundle, '--brand-color-1: #00aa00;' ) && strpos( $bundle, '@layer nino.reset' ) < strpos( $bundle, '.own { color: red; }' )
	&& substr_count( $bundle, '@layer project {' ) === 2 );

// A style.css of the project that sets the first colour by hand: it loses only where the project set that colour
$own = designSite( 'design-own', true );
Design::restore( $own, [ 'color-2' => '#112233', 'size' => 'large' ] );
\Nino\Html::init( $own );
$own['/nino/html/assets']['/.cache/style.css'] = [ '/_nino/Nino.css', '/assets/style.css' ];
\Nino\Modules::callModules( $own, 'init' );
check( 'with no value for the first colour in the panel, the colour of style.css stands, though a second colour and a size are set', designLast( designBundle( $own ), '--brand-color-1' ) === '#ff0000' && designLast( designBundle( $own ), '--brand-color-2' ) === '#112233' && (float) designLast( designBundle( $own ), '--brand-scale-size' ) === Design::FACTORS['size']['large'] );
Design::restore( $own, [ 'color-1' => '#00aa00', 'color-2' => '#112233' ] );
check( 'with a value for it, the value of the panel stands against style.css', designLast( designBundle( $own ), '--brand-color-1' ) === '#00aa00' );
Design::restore( $own, [ 'color-2' => '#112233' ] );
check( 'and taking it back leaves the colour to style.css', designLast( designBundle( $own ), '--brand-color-1' ) === '#ff0000' );
// The first colour is the project's, set in its style.css, and the brand names the second one: the first is not known to Design, so that no gradient is worked out with the colour of
// the standard in its place - the writing on gradient 1 and the ends of both are the kernel's, which read the colour of the project
Design::restore( $own, [ 'color-2' => '#88b764' ] );
$text = designBundle( $own );
$mine = [];

foreach( [ '--brand-gradient-1-from', '--brand-gradient-1-to', '--brand-on-gradient-1', '--brand-gradient-2-from', '--brand-gradient-2-to', '--brand-on-gradient-2' ] as $token )
	$mine[$token] = designLast( $text, $token ) === designKernel( $token ) && designKernel( $token ) !== null;

check( 'a first colour that style.css sets and the brand does not name is not worked with by a gradient: no gradient line of the brand, and the page keeps the lines of the kernel, which read the first colour of the project',
	array_values( array_unique( $mine ) ) === [ true ] && designLast( $text, '--brand-color-1' ) === '#ff0000' && array_filter( array_keys( designRoot( Design::css( $own, [ 'color-2' => '#88b764' ], [] ) ) ), static fn( string $token ): bool => str_contains( $token, 'gradient' ) ) === []
	&& str_contains( implode( "\n", designRoot( Design::css( $own, [ 'color-2' => '#88b764' ], [] ) ) ), designStandard()['color-1'] ) === false );
Design::restore( $own, [] );
// Sheet 5.2: what the project did not set stays with its stylesheet - the accent follows the first colour of style.css where only the second colour or only a tone is set
$followed = [];

foreach( [ 'the second colour' => [ 'color-2' => '#112233' ], 'a warm tone' => [ 'tone' => 'warm' ], 'the first colour' => [ 'color-1' => '#00aa00' ] ] as $what => $values ) {

	Design::restore( $own, $values );
	$text = designBundle( $own );
	$accent = designLast( $text, '--brand-accent-base' );
	$followed[$what] = $what === 'the first colour' ? str_starts_with( (string) $accent, 'light-dark( #' ) === true
		: str_contains( (string) $accent, 'var(--brand-color-1)' ) === true && designLast( $text, '--brand-color-1' ) === '#ff0000' && designLast( $text, '--brand-on-accent-base' ) !== null && str_contains( (string) designLast( $text, '--brand-on-accent-base' ), 'var(' ) === true
		&& designLast( $text, '--brand-ground-tint' ) === designKernel( '--brand-ground-tint' ) && designKernel( '--brand-ground-tint' ) !== null && str_contains( (string) designLast( $text, '--brand-ground-alt' ), 'light-dark( #' ) === true;
}

check( 'a style.css that sets the first colour is followed by the accent, what is written on it and the tint of the kernel where only the second colour or only a tone is set, and the first colour of the panel makes them its own: '. implode( ', ', array_keys( $followed ) ), array_values( array_unique( $followed ) ) === [ true ] && count( $followed ) === 3 );
Design::restore( $own, [] );
check( 'with nothing set the bundle holds no rule of the brand but those of the kernel and of style.css', designLast( designBundle( $own ), '--brand-scale-size' ) === designKernel( '--brand-scale-size' ) && substr_count( designBundle( $own ), '--brand-scale-size:' ) === 1 && designLast( designBundle( $own ), '--brand-color-1' ) === '#ff0000' );

// A colour of the same length saved over the file of the one before it: the size is the same, and the bundle sees the save by the modification time
// alone (path, size and time, see Assets::_getFileHashes()). The file before is given a time ahead, so that the case does not hang on the clock; two saves
// in one second with the same size are not told apart
$site = designSite( 'design-stamp' );
$one = ninoSandboxDir( $site ). '/private/assets/brand.css';
Design::restore( $site, [ 'color-1' => '#00aa00' ] );
\Nino\Html::init( $site );
$site['/nino/html/assets']['/.cache/style.css'] = [ '/_nino/Nino.css', '/assets/style.css' ];
\Nino\Modules::callModules( $site, 'init' );
touch( $one, time() + 100 );
clearstatcache();
$first = designBundle( $site );
Design::restore( $site, [ 'color-1' => '#0000aa' ] );
clearstatcache();
$next = designBundle( $site );
check( 'a colour of the same length written over the file of the one before it, at another modification time, is one the bundle follows', designLast( $first, '--brand-color-1' ) === '#00aa00' && designLast( $next, '--brand-color-1' ) === '#0000aa' );

check( 'building drops the cache of the finished pages', ( static function(): bool {
	$site = designSite( 'design-cache' );
	$site['./nino/html/cache'] = [ 'x' => 'y' ];
	Design::restore( $site, [ 'mode' => 'dark' ] );
	$dropped = isset( $site['./nino/html/cache'] ) === false;
	$site['./nino/html/cache'] = [ 'x' => 'y' ];
	Design::restore( $site, [] );

	return $dropped && isset( $site['./nino/html/cache'] ) === false;
} )() );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nG. A backup, a change and a restore\n";

$appData = ninoSandbox( 'design-backup' );
$sandbox = ninoSandboxDir( $appData );
mkdir( $sandbox. '/private', 0755, true );
mkdir( $sandbox. '/public', 0755, true );
mkdir( $sandbox. '/_nino', 0755, true );
copy( $kernelRoot. '/_nino/Nino.css', $sandbox. '/_nino/Nino.css' );
\Nino\Filesystem::putFileContent( $appData, '/config.php', [
	'/nino/error/display'			=> true,
	'/nino/auth/maxtries'			=> 5,
	'/nino/auth/cooldown'			=> 3600,
	'/nino/locales/native'		=> $appData['/nino/locales/native'],
	'/nino/locales/available'	=> $appData['/nino/locales/available'],
] );
$appData['/nino/auth/roles'] = \Nino\Modules\Users\Roles::defaults( $appData );
ninoUser( $appData, 'dev@example.com' );
check( 'the feature is switched on in the project that is backed up', \Nino\Features::activate( $appData, 'design' ) === true );
$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
\Nino\Modules::callModules( $appData, 'init' );
designFont( $appData, 'open-sans', 'Open Sans' );
check( 'the feature puts its values back itself at a restore, once however often it starts, and hands nothing over for a backup', \Nino\Callbacks::registered( $appData, '/nino/admin/restore' ) === [ [ Design::class, 'callbackRestore' ] ] && \Nino\Callbacks::registered( $appData, '/nino/admin/backup' ) === [] );

$kept = [ 'color-1' => '#9a4b1d', 'font-title' => 'open-sans', 'font-mono' => 'open-sans', 'text' => 'large' ];
Design::restore( $appData, $kept );
$files = [ 'design' => $sandbox. '/private/data/design/design.json', 'brand' => $sandbox. '/private/assets/brand.css', 'font' => $sandbox. '/public/fonts/open-sans/font.json' ];
$read = static fn(): array => array_map( static fn( string $path ): string|false => is_file( $path ) === true ? (string) file_get_contents( $path ) : false, $files );
$state = $read();
$id = \Nino\Modules\Backups::now( $appData );
check( 'a backup is made of the project with its values, its stylesheet and its font', is_string( $id ) === true && $state['design'] !== false && $state['brand'] !== false && str_contains( $state['brand'], '--brand-color-1: #9a4b1d;' ) === true && str_contains( $state['brand'], '--brand-font-mono: "Open Sans"' ) === true );

Design::restore( $appData, [ 'color-1' => '#112233', 'mode' => 'dark', 'font-mono' => 'system-serif', 'size' => 'small' ] );
unlink( $sandbox. '/public/fonts/open-sans/font.json' );
check( 'the values and the stylesheet are changed after it - and the stylesheet follows the values', $read()['design'] !== $state['design'] && $read()['brand'] !== $state['brand'] && str_contains( $read()['brand'], '--brand-scheme: dark;' ) === true && Design::values( $appData )['size'] === 'small' );

$restored = ninoCall( $appData, [ \Nino\Modules\Backups\Admin::class, 'apiRestore' ], [ 'date' => (string) $id ] );
check( 'the restore is made', $restored[0] === 200 );
\Nino\Auth::loginUser( $appData, 'dev@example.com', 'correct horse battery staple' );
unset( $appData['./nino/filesystem/cache'] );
clearstatcache();
check( 'after the restore the values, the stylesheet and the font are what they were, byte for byte', $read() === $state );
check( 'and the stylesheet is the one the values and the font make', Design::values( $appData ) === $kept && Design::css( $appData, Design::values( $appData ), [] ) === $state['brand'] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nH. The panel\n";

/**
 *	One action of the panel as the workbench posts it: through the registry of the panels, the token and the account that is signed in
 *
 *	@param		array 		&$site				A project
 *	@param		string		$action				eg. 'design/save'
 *	@param		array			$data
 *
 *	@return 	array											[ status, body as an array ]
 */
function designCall( array &$site, string $action, array $data = [] ): array {

	[ $status, $body ] = ninoCall( $site, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );

	return [ $status, is_array( $body ) === true ? json_decode( (string) json_encode( $body ), true ) : $body ];
}

$site = designSite( 'design-panel' );
$sandbox = ninoSandboxDir( $site );
designFont( $site, 'open-sans', 'Open Sans' );
$brandFile = $sandbox. '/private/assets/brand.css';
$valuesFile = $sandbox. '/private/data/design/design.json';

ninoUser( $site, 'maker@example.com', [ Design::PERM ] );
$panel = \Nino\Admin\Admin::panels( $site )['design'] ?? [];
check( 'the panel is the feature\'s own, behind one right that no role has by itself: /_admin/design/manage, three actions, a rail entry of its own', ( $panel['perm'] ?? null ) === '/_admin/design/manage' && Design::PERM === '/_admin/design/manage'
	&& array_keys( \Nino\Modules\Design\Admin::actions() ) === [ 'design/open', 'design/save', 'design/preview' ] && ( $panel['label'] ?? null ) === '/_admin/design/nav' && ( $panel['group'] ?? null ) === 'features'
	&& in_array( \Nino\Modules\Design\Admin::class, Design::adminPanels( $site ), true ) === true && array_key_exists( '/_admin/design/manage', \Nino\Modules\Users\Roles::defaults( $site ) ) === false );

// The pages a preview may show: the routes that answer html, not the wildcards and not an error
$site['/nino/http/routes']['GET://'] = [ 'uri' => '/', 'body' => '<p>Home</p>' ];
$site['/nino/http/routes']['GET://about'] = [ 'uri' => '/about', 'body' => '<p>About</p>' ];
$site['/nino/http/routes']['GET://blog/*'] = [ 'uri' => '/blog/*', 'body' => '<p>Post</p>' ];
$site['/nino/http/routes']['GET://gone'] = [ 'uri' => '/gone', 'body' => '<p>Gone</p>', 'statusCode' => 404 ];
$site['/nino/http/routes']['GET://data.json'] = [ 'uri' => '/data.json', 'body' => '{}', 'header' => [ 'Content-Type' => 'application/json' ] ];

[ $status, $open ] = designCall( $site, 'design/open' );
check( 'open answers the pages a preview may show: the paths of the routes that answer html, with no wildcard and none that answers an error', $status === 200 && array_column( $open['pages'], 'path' ) === [ '/', '/about' ] && $open['pages'][1]['title'] === '' );
check( 'open answers what nothing is set: no value, the stamp of none, no suggestion, the standard of Nino.css, three sizes of three steps, the fonts of the system and of the folder, and the palette of the page as it is',
	$status === 200 && $open['values'] === [] && $open['stamp'] === Design::stamp( [] ) && $open['suggested'] === [] && $open['defaults'] === designStandard() && $open['sizes'] === array_map( 'array_keys', Design::FACTORS )
	&& array_column( $open['fonts'], 'key' ) === array_merge( array_keys( Brand::SYSTEM ), [ 'open-sans' ] ) && $open['fonts'][3] === [ 'key' => 'open-sans', 'name' => 'Open Sans', 'system' => false, 'mono' => false ] && array_column( $open['fonts'], 'mono' ) === [ false, false, true, false ] && $open['named'] === [] && $open['effective'] === designStandard()
	&& $open['palette']['source'] === 'reset' && $open['palette']['colors']['color-1'] === ( Brand::reset( $site )['color-1'] ?? null ) && $open['unavailable'] === [] && is_array( $open['pages'] ) === true );

// A suggestion, from a registered callback: what the screen shows where the project set nothing
$answer = [ 'value' => [ 'color-1' => '#aa0000', 'mode' => 'dark', 'font-text' => 'open-sans', 'font-mono' => 'system-serif' ] ];
\Nino\Callbacks::registerCallback( $site, Design::SUGGESTION, static function( array &$appData, mixed &$args ) use ( &$answer ): mixed { return $answer['value']; } );
[ , $open ] = designCall( $site, 'design/open' );
check( 'with a suggestion the answer carries it apart from the values, the effective values follow it, the palette is the one of the suggested colour, and the palette says where it comes from',
	$open['values'] === [] && $open['suggested'] === $answer['value'] && $open['effective']['color-1'] === '#aa0000' && $open['effective']['font-title'] === designStandard()['font-title'] && $open['effective']['font-mono'] === 'system-serif' && $open['named'] === [ 'color-1', 'mode', 'font-text', 'font-mono' ]
	&& $open['palette']['source'] === 'brand' && $open['palette']['colors']['color-1'] === '#aa0000' && $open['palette']['contrast']['primary'] > 4.5 );

// Each action: with the right, without any right, and with the right of the other tab only
$cases = [ 'design/open' => [], 'design/save' => [ 'values' => [ 'color-1' => '#334455' ], 'base' => $open['stamp'] ], 'design/preview' => [ 'values' => [ 'color-1' => '#334455' ] ] ];
$seen = [];
$files = static fn(): array => [ is_file( $valuesFile ) === true ? (string) file_get_contents( $valuesFile ) : null, is_file( $brandFile ) === true ? (string) file_get_contents( $brandFile ) : null ];

foreach( [ 'with the right' => [ [ Design::PERM ], 200 ], 'with no right' => [ [], 403 ], 'with the right of the css only' => [ [ '/_admin/design/css' ], 403 ] ] as $who => [ $perms, $expected ] ) {

	ninoUser( $site, 'user-'. count( $seen ). '@example.com', $perms );
	$kept = $files();

	// A refused request posts a colour of its own, so that a refusal that writes what it was given shows in the bytes
	foreach( $cases as $action => $data ) {

		if( $expected === 403 && isset( $data['values'] ) === true )
			$data['values'] = [ 'color-1' => '#667788' ];

		[ $status, $body ] = designCall( $site, $action, $data );
		$seen[$who. ' '. $action] = $status === $expected && ( $expected === 200 || ( $body['code'] ?? '' ) === 'not_allowed' );
	}

	// What a refused save did not write: the bytes of both files are the ones they were, with a value posted
	if( $expected === 403 )
		$seen[$who. ' wrote nothing'] = $files() === $kept && $kept[0] !== null && str_contains( $kept[0], '#334455' ) === true && str_contains( $kept[0], '#667788' ) === false;
}

check( 'the three actions answer 200 with the right of the panel and 403 not_allowed with none and with /_admin/design/css only: '. implode( ', ', array_keys( $seen ) ), array_values( array_unique( $seen ) ) === [ true ] );

ninoUser( $site, 'maker2@example.com', [ Design::PERM ] );
[ , $open ] = designCall( $site, 'design/open' );
$base = $open['stamp'];

// A save: the values as they stand on the screen, with the stamp they were opened with
$mine = [ 'color-1' => '#9a4b1d', 'font-title' => 'open-sans', 'size' => 'large', 'text' => 'medium', 'space' => 'small' ];
[ $status, $saved ] = designCall( $site, 'design/save', [ 'values' => $mine, 'base' => $base ] );
check( 'a save writes design.json without the medium and builds brand.css, with the suggestion standing where the project set nothing; it answers the values, the new stamp and the palette',
	$status === 200 && $saved['values'] === [ 'color-1' => '#9a4b1d', 'font-title' => 'open-sans', 'size' => 'large', 'space' => 'small' ] && $saved['stamp'] === Design::stamp( $saved['values'] ) && $saved['stamp'] !== $base
	&& json_decode( (string) file_get_contents( $valuesFile ), true ) === $saved['values'] && Design::values( $site ) === $saved['values']
	&& designRoot( (string) file_get_contents( $brandFile ) )['--brand-color-1'] === '#9a4b1d' && designRoot( (string) file_get_contents( $brandFile ) )['--brand-scheme'] === 'dark' && (float) designRoot( (string) file_get_contents( $brandFile ) )['--brand-scale-size'] === Design::FACTORS['size']['large']
	&& (float) designRoot( (string) file_get_contents( $brandFile ) )['--brand-scale-space'] === Design::FACTORS['space']['small'] && isset( designRoot( (string) file_get_contents( $brandFile ) )['--brand-scale-text'] ) === false && $saved['effective']['font-text'] === 'open-sans' && $saved['palette']['source'] === 'brand' );

// The stamp: the values were changed by somebody else since they were opened
$before = [ (string) file_get_contents( $valuesFile ), (string) file_get_contents( $brandFile ) ];
[ $status, $refused ] = designCall( $site, 'design/save', [ 'values' => [ 'color-1' => '#112233' ], 'base' => $base ] );
check( 'a save on a stamp that is not the stored values\' is a conflict: 409 design_changed, and nothing is written - not the values, not the stylesheet', $status === 409 && $refused['code'] === 'design_changed' && $refused['field'] === 'values'
	&& $before === [ (string) file_get_contents( $valuesFile ), (string) file_get_contents( $brandFile ) ] );
[ $status ] = designCall( $site, 'design/save', [ 'values' => [ 'color-1' => '#112233' ] ] );
check( 'a save with no stamp is the same conflict', $status === 409 );
[ $status, $forced ] = designCall( $site, 'design/save', [ 'values' => [ 'color-1' => '#112233' ], 'base' => $base, 'force' => true ] );
check( 'Overwrite sends the save once more with force: it writes over what is there', $status === 200 && $forced['values'] === [ 'color-1' => '#112233' ] && Design::values( $site ) === [ 'color-1' => '#112233' ] && designRoot( (string) file_get_contents( $brandFile ) )['--brand-color-1'] === '#112233' );

// A value that is none: refused as the brand refuses it, with the key, and nothing is written
$before = (string) file_get_contents( $valuesFile );
$refusals = [];

foreach( [ 'a colour' => [ 'color-1' => 'red' ], 'a tone' => [ 'tone' => 'hot' ], 'a font of nobody' => [ 'font-text' => 'nobody' ], 'a size' => [ 'size' => 'huge' ], 'a start that is no colour' => [ 'gradient-1-from' => 'red' ], 'a start that is transparent' => [ 'gradient-2-from' => 'transparent' ], 'an end that is none' => [ 'gradient-1-to' => 'none' ],
	'an end that is no word' => [ 'gradient-2-to' => 'clear' ], 'a no that is a colour' => [ 'gradient-1-off' => '#112233' ], 'a no that is no word' => [ 'gradient-2-off' => 'off' ], 'a key of nobody' => [ 'logo' => 'x' ], 'a list' => [ '#112233' ], 'no map' => 'dark' ] as $what => $values ) {

	[ $status, $bad ] = designCall( $site, 'design/save', [ 'values' => $values, 'base' => $forced['stamp'] ] );
	$refusals[$what] = $status === 400 && $bad['code'] === 'design_values' && $bad['field'] === 'values' && count( $bad['params'] ) === 1;
}

check( 'a value that is none is refused with 400 design_values and the key: '. implode( ', ', array_keys( $refusals ) ), array_values( array_unique( $refusals ) ) === [ true ] && (string) file_get_contents( $valuesFile ) === $before );

// A save that names the gradients keeps them in the order of the keys, builds them and answers them; the next save takes them back, and the stamp of the values is the one it was
$gradient = [ 'gradient-2-off' => 'none', 'gradient-1-to' => 'transparent', 'gradient-1-from' => '#445566' ];
[ $status, $kept ] = designCall( $site, 'design/save', [ 'values' => $gradient + $forced['values'], 'base' => $forced['stamp'] ] );
$sheet = designRoot( (string) file_get_contents( $brandFile ) );
check( 'a save of the keys of the gradients writes them to design.json, builds their lines and answers them as named; a gradient that is not named has no value in the answer',
	$status === 200 && array_keys( $kept['values'] ) === array_values( array_intersect( Brand::KEYS, array_keys( $kept['values'] ) ) ) && array_intersect_key( $kept['values'], $gradient ) == $gradient
	&& json_decode( (string) file_get_contents( $valuesFile ), true ) === $kept['values'] && designPair( $sheet['--brand-gradient-1-from'] )[0] === '#445566'. substr( designPair( $sheet['--brand-gradient-1-from'] )[0], 7 ) && $sheet['--brand-gradient-1-to'] === 'transparent' && $sheet['--brand-gradient-2-off'] === 'none' && $sheet['--page-gradient-2-on'] === 'initial'
	&& isset( $sheet['--brand-gradient-1-off'] ) === false && isset( $kept['effective']['gradient-2-from'] ) === false && $kept['effective']['gradient-1-from'] === '#445566' && in_array( 'gradient-2-off', $kept['named'], true ) === true );
[ $status, $back ] = designCall( $site, 'design/save', [ 'values' => $forced['values'], 'base' => $kept['stamp'] ] );
check( 'a save without the keys of the gradients takes them back: no value, no line', $status === 200 && $back['stamp'] === $forced['stamp'] && str_contains( (string) file_get_contents( $brandFile ), 'gradient' ) === false && str_contains( (string) file_get_contents( $valuesFile ), 'gradient' ) === false );
( static function() use ( &$site, $open ): void {

	// What the panel is told of the gradients: the figures the stylesheet is written from, and none of them is a pair of the contrast the badge counts
	[ $status, $told ] = designCall( $site, 'design/preview', [ 'values' => [ 'color-1' => '#f2c200', 'gradient-2-to' => 'transparent' ] ] );
	$run = designRun( designRoot( Design::css( $site, [ 'color-1' => '#f2c200', 'gradient-2-to' => 'transparent' ], [] ) ), 1 );
	$gradients = $told['palette']['gradients'] ?? [];
	[ , $reset ] = designCall( $site, 'design/preview', [ 'values' => [ 'color-1' => '#1c5db8', 'gradient-1-off' => 'none' ] ] );
	check( 'the answer says for each gradient its start, its end as it is written and whether it was moved, the writing, the least contrast along the run before and after, and for a veil its opacity for the light page and the dark one',
		$status === 200 && array_keys( $gradients ) === [ 1, 2 ] && $gradients[1]['start'] === $run[0] && $gradients['1']['end'] === $run[1] && $gradients['1']['on'] === $run[2] && $gradients['1']['adjusted'] === true && $gradients['1']['chosen'] === false
		&& $gradients['1']['before'] < Palette::TARGET && $gradients['1']['after'] >= Palette::TARGET && $gradients['1']['veil'] === null
		&& $gradients['2']['chosen'] === true && $gradients['2']['end'] === 'transparent' && $gradients['2']['adjusted'] === false && $gradients['2']['after'] === null
		&& array_keys( $gradients['2']['veil'] ) === [ 'light', 'dark' ] && $gradients['2']['veil']['light'] > 0 && $gradients['2']['veil']['dark'] > 0 && $gradients['2']['veil']['light'] !== $gradients['2']['veil']['dark'] );
	// The figures of the answer are those of the stylesheet: the opacity of the light page is the one of the first of the pair and of the dark page the second, the writing on a veil is
	// the ink of each mode, and the contrast is told to two places, rounded down as the pairs of the badge are
	$written = designRoot( Design::css( $site, [ 'color-1' => '#f2c200', 'gradient-2-to' => 'transparent' ], [] ) );
	$percents = [];

	foreach( designPair( $written['--brand-gradient-2-from'] ) as $mode => $color ) {

		$percents[$mode] = 0;

		for( $step = 0; $step <= 100; $step++ )
			if( designAlpha( $step ) <= (int) hexdec( substr( $color, 7, 2 ) ) )
				$percents[$mode] = $step;
	}

	$floor = static fn( float $ratio ): float => floor( $ratio * 100 + 1e-9 ) / 100;
	$chosen = designMixed( '#f2c200' );
	check( 'the opacity of a veil is told for the light page and the dark one as the stylesheet writes them, not the one for the other, and the writing on a veil is the ink of each mode',
		$percents[0] !== $percents[1] && $gradients[2]['veil'] === [ 'light' => $percents[0], 'dark' => $percents[1] ] && $gradients[2]['on'] === [ 'light' => designPair( $written['--brand-ink-base'] )[0], 'dark' => designPair( $written['--brand-ink-base'] )[1] ] );
	check( 'the least contrast of a run is told to two places, rounded down: before with the end that was chosen and after with the end that is written',
		$gradients[1]['before'] === $floor( designLeast( $run[2], $run[0], $chosen ) ) && $gradients[1]['after'] === $floor( designLeast( $run[2], $run[0], $run[1] ) ) && $gradients[1]['known'] === true );
	$plain = designSite( 'design-unknown' );
	ninoUser( $plain, 'maker@example.com', [ Design::PERM ] );
	[ , $unknown ] = designCall( $plain, 'design/preview', [ 'values' => [ 'color-2' => '#88b764' ] ] );
	check( 'where the brand does not name the first colour it is not known to a gradient of it, which is told: not corrected, though it would not hold with the colour of the standard',
		$unknown['palette']['gradients'][1]['known'] === false && $unknown['palette']['gradients'][1]['adjusted'] === false && $unknown['palette']['gradients'][1]['end'] === '#88b764' && $unknown['palette']['gradients'][2]['known'] === false );
	// A veil whose start the brand does not know is no veil: the opacity needs the start, and the writing is the one of a colour that may be set by the own css
	[ , $lonely ] = designCall( $plain, 'design/preview', [ 'values' => [ 'gradient-1-to' => 'transparent' ] ] );
	[ , $named ] = designCall( $plain, 'design/preview', [ 'values' => [ 'color-1' => '#9a4b1d', 'gradient-1-to' => 'transparent' ] ] );
	check( 'a veil whose start is not known has no opacity and no writing in the answer, and its stylesheet is the one line of the end; with a start that is named it has both',
		$lonely['palette']['gradients'][1]['known'] === false && $lonely['palette']['gradients'][1]['veil'] === null && $lonely['palette']['gradients'][1]['on'] === null && $lonely['palette']['gradients'][1]['end'] === 'transparent'
		&& designRoot( Design::css( $plain, [ 'gradient-1-to' => 'transparent' ], [] ) ) === [ '--brand-gradient-1-to' => 'transparent' ]
		&& $named['palette']['gradients'][1]['known'] === true && is_array( $named['palette']['gradients'][1]['veil'] ) === true && is_array( $named['palette']['gradients'][1]['on'] ) === true );
	check( 'the gradients are no pair of the contrast the badge counts, and one that is off has no run',
		array_diff( array_keys( $told['palette']['contrast'] ), array_keys( $open['palette']['contrast'] ) ) === [] && str_contains( implode( ' ', array_keys( $told['palette']['contrast'] ) ), 'gradient' ) === false
		&& $reset['palette']['gradients']['1']['off'] === true && $reset['palette']['gradients']['1']['after'] === null && $reset['palette']['gradients']['2']['off'] === false && $reset['palette']['gradients']['2']['adjusted'] === false );

} )();
[ $status, $bad ] = designCall( $site, 'design/save', [ 'values' => [ "lo\x01go" => 'x' ], 'base' => $forced['stamp'] ] );
[ , $long ] = designCall( $site, 'design/save', [ 'values' => [ str_repeat( 'k', 100 ) => 'x' ], 'base' => $forced['stamp'] ] );
check( 'a key that is none stands in the sentence of the refusal cut to 60 characters and with no control character', $status === 400 && $bad['params'] === [ 'logo' ] && $long['params'] === [ str_repeat( 'k', 60 ) ] );

// A font of the project whose folder is gone stays the value: a save that leaves it alone is no request to change it
designCall( $site, 'design/save', [ 'values' => [ 'font-title' => 'open-sans', 'font-mono' => 'open-sans', 'color-1' => '#112233' ], 'base' => $forced['stamp'] ] );
\Nino\Filesystem::removeDir( \Nino\Filesystem::path( $site, '/fonts/open-sans' ) );
[ , $open ] = designCall( $site, 'design/open' );
[ $status, $kept ] = designCall( $site, 'design/save', [ 'values' => $open['values'] + [ 'size' => 'small' ], 'base' => $open['stamp'] ] );
check( 'a font that is the stored value or the suggested one and has no folder is said as unavailable, the stored one stays through a save of other values, and both are drawn as the system font in the stylesheet',
	$open['unavailable'] === [ 'font-title', 'font-text', 'font-mono' ] && $status === 200 && $kept['values']['font-title'] === 'open-sans' && designRoot( (string) file_get_contents( $brandFile ) )['--brand-font-title'] === Brand::SYSTEM['system-sans'] && designRoot( (string) file_get_contents( $brandFile ) )['--brand-font-text'] === Brand::SYSTEM['system-sans'] && designRoot( (string) file_get_contents( $brandFile ) )['--brand-font-mono'] === Brand::SYSTEM['system-mono'] );
[ $status ] = designCall( $site, 'design/save', [ 'values' => [ 'font-text' => 'open-sans' ], 'base' => $kept['stamp'] ] );
check( 'while a font that is not the stored value and has no folder is refused', $status === 400 );

// Taking every value back: the suggestion stands, none of it is written as a value of the project
[ $status, $none ] = designCall( $site, 'design/save', [ 'values' => [], 'base' => $kept['stamp'] ] );
check( 'a save of no values writes an empty file and the stylesheet of the suggestion alone: the suggestion is never a value of the project',
	$status === 200 && $none['values'] === [] && json_decode( (string) file_get_contents( $valuesFile ), true ) === [] && designRoot( (string) file_get_contents( $brandFile ) )['--brand-color-1'] === '#aa0000' && designRoot( (string) file_get_contents( $brandFile ) )['--brand-scheme'] === 'dark'
	&& isset( designRoot( (string) file_get_contents( $brandFile ) )['--brand-scale-size'] ) === false );
$answer['value'] = [];
[ $status ] = designCall( $site, 'design/save', [ 'values' => [], 'base' => $none['stamp'] ] );
check( 'and with no suggestion either, nothing is named and there is no stylesheet', $status === 200 && is_file( $brandFile ) === false );

// The preview: a draft of the kernel's kind, and nothing written to a file of the project
$before = [ is_file( $brandFile ), (string) file_get_contents( $valuesFile ) ];
[ $status, $draft ] = designCall( $site, 'design/preview', [ 'values' => [ 'color-1' => '#445566', 'size' => 'large' ] ] );
$token = (string) ( $draft['token'] ?? '' );
check( 'a preview answers the token of a draft, the query that asks for it, how long it holds and the palette of the draft - and writes no file of the project',
	$status === 200 && preg_match( \Nino\Preview::TOKEN, $token ) === 1 && $draft['query'] === \Nino\Preview::QUERY. '='. $token && $draft['ttl'] === \Nino\Preview::TTL && $draft['palette']['colors']['color-1'] === '#445566'
	&& $draft['effective']['color-1'] === '#445566' && $before === [ is_file( $brandFile ), (string) file_get_contents( $valuesFile ) ] && is_file( $brandFile ) === false );
$held = \Nino\Filesystem::getFileContent( $site, \Nino\Preview::DIR. '/design/'. $token. '/draft.json', null );
check( 'the draft holds the stylesheet the values make and nothing else', is_array( $held ) === true && array_keys( $held ) === [ 'css' ] && $held['css'] === Design::css( $site, [ 'color-1' => '#445566', 'size' => 'large' ], [] ) );
[ , $renewed ] = designCall( $site, 'design/preview', [ 'values' => [ 'color-1' => '#778899' ], 'token' => $token ] );
check( 'the next preview with the token the session holds renews it, in place', ( $renewed['token'] ?? '' ) === $token
	&& ( \Nino\Filesystem::getFileContent( $site, \Nino\Preview::DIR. '/design/'. $token. '/draft.json', [] )['css'] ?? '' ) === Design::css( $site, [ 'color-1' => '#778899' ], [] ) );
[ $status, $bad ] = designCall( $site, 'design/preview', [ 'values' => [ 'color-1' => 'red' ] ] );
check( 'a draft with a value that is none is refused as a save refuses it', $status === 400 && $bad['code'] === 'design_values' );
[ $status, $stored ] = designCall( $site, 'design/preview', [] );
check( 'a preview that names no values is the preview of the stored ones', $status === 200 && $stored['effective'] === designStandard() );


// Every sentence of a refusal the panel says is the sentence of a code the server sent, and every code has its sentence in both languages (the codes of the tabs Fonts and Own CSS are held by design-fonts-smoke.php and design-css-smoke.php)
$sent = [ 'design_build', 'design_changed', 'design_values' ];
$sentences = [];

// The sentences of the failures of the fonts are those of the tab, which design-fonts-smoke.php holds
foreach( [ 'en_US', 'de_DE' ] as $locale ) {

	$words = require $dir. '/text/'. $locale. '.php';
	$sentences[$locale] = array_values( array_filter( array_map( static fn( string $key ): string => substr( $key, strlen( '[[/_admin/error/' ), -2 ), array_keys( array_filter( $words, static fn( string $key ): bool => str_starts_with( $key, '[[/_admin/error/' ) && str_starts_with( $key, '[[/_admin/error/design_fonts_' ) === false && str_starts_with( $key, '[[/_admin/error/design_css_' ) === false, ARRAY_FILTER_USE_KEY ) ) ) ) );
	sort( $sentences[$locale] );
}

check( 'the codes the panel answered - design_values for a value that is none, design_changed for a stamp that is not the stored values\' - are the sentences of both languages, and there is no sentence of a code it never sends', $sentences === [ 'en_US' => $sent, 'de_DE' => $sent ] );
check( 'nothing of it was a warning', ninoWarnings() === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nI. The preview on the website\n";

$site = designSite( 'design-preview' );
$sandbox = ninoSandboxDir( $site );
$publicFile = $sandbox. '/public/.cache/style.css';
$brandFile = $sandbox. '/private/assets/brand.css';
ninoUser( $site, 'maker@example.com', [ Design::PERM ] );
Design::restore( $site, [ 'color-1' => '#9a4b1d' ] );
designRestart( $site );

/** The page as a request asks for it: the link to the bundle, or what a preview puts in its place */
$visit = static function( string $query ) use ( &$site ): string {

	ninoVisit( $site, '/'. ( $query === '' ? '' : '?'. $query ) );

	return (string) \Nino\Modules\Assets::doShortcode( $site, [ '/.cache/style.css' ] );
};
$inside = static function( string $html ): string {

	preg_match( '#<style data-nino-design-preview>(.*?)</style>#s', $html, $found );

	return str_replace( '<\\/', '</', $found[1] ?? '' );
};

[ , $draft ] = designCall( $site, 'design/preview', [ 'values' => [ 'color-1' => '#112233', 'size' => 'large' ] ] );
$token = (string) $draft['token'];
$plain = $visit( '' );
$publicBefore = (string) file_get_contents( $publicFile );
$page = $visit( \Nino\Preview::QUERY. '='. $token );
$styled = $inside( $page );

check( 'the page that asks with the token has the bundle built in memory with the draft in the place of the stylesheet of the brand: the colour and the factor of the draft, the stylesheet of the project as it is, the layers',
	$styled !== '' && str_contains( $page, '<link' ) === false && designLast( $styled, '--brand-color-1' ) === '#112233' && (float) designLast( $styled, '--brand-scale-size' ) === Design::FACTORS['size']['large'] && str_contains( $styled, '#9a4b1d' ) === false
	&& str_contains( $styled, '.own { color: red; }' ) === true && str_contains( $styled, '@layer nino.reset, nino.components, nino.theme, project;' ) === true && strpos( $styled, '.own { color: red; }' ) < strpos( $styled, '--brand-color-1: #112233;' ) );
check( 'the page without the token has the link to the stored bundle and the stored colour: the file is the one it was, byte for byte, and holds none of the draft',
	str_contains( $plain, '<link rel="stylesheet"' ) === true && str_contains( $plain, 'data-nino-design-preview' ) === false && (string) file_get_contents( $publicFile ) === $publicBefore && designLast( $publicBefore, '--brand-color-1' ) === '#9a4b1d'
	&& str_contains( $publicBefore, '#112233' ) === false && str_contains( (string) file_get_contents( $brandFile ), '#112233' ) === false );
check( 'and the page without the token, asked for after the page with it in the same process, has the link: the draft does not stay in the template of the bundle', str_contains( $visit( '' ), '<link rel="stylesheet"' ) === true && str_contains( $visit( 'x=1' ), 'data-nino-design-preview' ) === false );
// A page that links the stylesheet of the site and a bundle of its own - the portal of a feature: the draft takes the place of the first link, and the second keeps its link
\Nino\Filesystem::putFileContent( $site, '/assets/portal.css', '.portal-rule { margin: 3px; }' );
$site['/nino/html/assets']['/.cache/portal.css'] = [ '/assets/portal.css' ];
ninoVisit( $site, '/?'. \Nino\Preview::QUERY. '='. $token );
$twoLinks = (string) \Nino\Modules\Assets::doShortcode( $site, [ '/.cache/style.css' ] ). (string) \Nino\Modules\Assets::doShortcode( $site, [ '/.cache/portal.css' ] );
check( 'a page with a second bundle has the draft in place of the link to the stylesheet of the site, once, and the link to the second bundle as it is',
	substr_count( $twoLinks, '<style data-nino-design-preview>' ) === 1 && str_contains( $twoLinks, '#112233' ) === true && substr_count( $twoLinks, '<link rel="stylesheet" href="' ) === 1 && str_contains( $twoLinks, '/.cache/portal.css?v=' ) === true );
ninoVisit( $site, '/' );

check( 'a request that holds a draft is a preview request of the kernel: not to be kept and not to be indexed', ( ninoVisit( $site, '/?'. \Nino\Preview::QUERY. '='. $token )['/nino/http/response']['header']['X-Robots-Tag'] ?? '' ) === 'noindex' && ( ninoVisit( $site, '/' )['/nino/http/response']['header']['X-Robots-Tag'] ?? '' ) !== 'noindex' );

// Whose the token is: the session's, the account's, and the right is asked of the request
$shows = static fn( string $query ): bool => str_contains( $visit( $query ), '#112233' ) === true;
$held = $_SESSION[$site['./nino/uid']]['/nino/preview/'. Design::KIND] ?? [];
$_SESSION[$site['./nino/uid']]['/nino/preview/'. Design::KIND] = [];
$otherSession = $shows( \Nino\Preview::QUERY. '='. $token );
$_SESSION[$site['./nino/uid']]['/nino/preview/'. Design::KIND] = $held;
$sameOne = $shows( \Nino\Preview::QUERY. '='. $token );
$perms = $site['./nino/auth/current']['perms'] ?? null;
$site['./nino/auth/current']['perms'] = [ '/_admin/design/css' ];
$withoutRight = $shows( \Nino\Preview::QUERY. '='. $token );
$site['./nino/auth/current']['perms'] = $perms;
$onceMore = $shows( \Nino\Preview::QUERY. '='. $token );
$session = $_SESSION[$site['./nino/uid']];
ninoUser( $site, 'maker3@example.com', [ Design::PERM ] );
$otherAccount = $shows( \Nino\Preview::QUERY. '='. $token );
$_SESSION[$site['./nino/uid']] = $session;

check( 'the token is the session\'s and the account\'s, and the right is asked of the request and not only of the one that made the draft: another session, another account and the same account with the right taken from it get the page as it is - and the one that holds the token has the draft',
	$sameOne === true && $otherSession === false && $withoutRight === false && $onceMore === true && $otherAccount === false );
check( 'a token that is none, and a token of another kind, draw the page as it is', $shows( \Nino\Preview::QUERY. '=nothing' ) === false && $shows( \Nino\Preview::QUERY. '='. str_repeat( 'a', 32 ) ) === false );

// A draft that names nothing takes the stored stylesheet out of the page of the preview, which is how the standard is seen
[ , $nothing ] = designCall( $site, 'design/preview', [ 'values' => [] ] );
$empty = $inside( $visit( \Nino\Preview::QUERY. '='. $nothing['token'] ) );
check( 'a draft of no values shows the page without the brand of the stored ones, in the same bundle', $empty !== '' && designLast( $empty, '--brand-color-1' ) === designKernel( '--brand-color-1' ) && designKernel( '--brand-color-1' ) !== null && str_contains( $empty, '#9a4b1d' ) === false && is_file( $brandFile ) === true );

// Before anything was saved: no stylesheet of the brand is in the bundle, and the draft has one
$site = designSite( 'design-preview-first' );
$sandbox = ninoSandboxDir( $site );
ninoUser( $site, 'maker@example.com', [ Design::PERM ] );
[ , $draft ] = designCall( $site, 'design/preview', [ 'values' => [ 'mode' => 'dark', 'text' => 'small' ] ] );
$first = $inside( $visit( \Nino\Preview::QUERY. '='. $draft['token'] ) );
check( 'a draft shows before the first save: the project has no stylesheet of the brand, the bundle of the draft has the lines of the draft behind the project\'s own, and the plain page has none of it',
	designLast( $first, '--brand-scheme' ) === 'dark' && (float) designLast( $first, '--brand-scale-text' ) === Design::FACTORS['text']['small'] && strpos( $first, '.own { color: red; }' ) < strpos( $first, '--brand-scheme: dark;' ) && is_file( $sandbox. '/private/assets/brand.css' ) === false
	&& str_contains( $visit( '' ), '<link rel="stylesheet"' ) === true && \Nino\Html::getAssets( $site, '/.cache/style.css' ) === [ '/_nino/Nino.css', '/assets/style.css' ] );

// The suggestion stands in the draft where the draft names no value, as it does in the stylesheet
\Nino\Callbacks::registerCallback( $site, Design::SUGGESTION, static fn( array &$appData, mixed &$args ): array => [ 'color-2' => '#00bb00' ] );
[ , $draft ] = designCall( $site, 'design/preview', [ 'values' => [ 'mode' => 'dark' ] ] );
$followed = $inside( $visit( \Nino\Preview::QUERY. '='. $draft['token'] ) );
check( 'a suggestion stands in the draft where the draft names no value', designLast( $followed, '--brand-color-2' ) === '#00bb00' && designLast( $followed, '--brand-scheme' ) === 'dark' );

// A draft of another feature in the same bundle: the template that a second callback made of its own is left as it is
$foreign = static function( array &$appData, string $template ): string { return '<style data-foreign-preview>.f { color: red; }</style>'; };
$site = designSite( 'design-foreign' );
ninoUser( $site, 'maker@example.com', [ Design::PERM ] );
\Nino\Callbacks::registerCallback( $site, '/nino/shortcodes/assets/output/css', $foreign, 4 );
[ , $draft ] = designCall( $site, 'design/preview', [ 'values' => [ 'color-1' => '#112233' ] ] );
$theirs = $visit( \Nino\Preview::QUERY. '='. $draft['token'] );
check( 'where a callback before it has made the link a style of its own, the draft of the brand leaves it as it is', $theirs === '<style data-foreign-preview>.f { color: red; }</style>' );
// What the callback answered is the template of the bundle for the rest of the process: the plain link is put back the way the kernel's own test does
( new ReflectionProperty( \Nino\Modules\Assets::class, '_template' ) )->setValue( null, [ 'css' => '<link rel="stylesheet" href="[[filename]]" type="text/css" />', 'js' => '<script src="[[filename]]"></script>' ] );
$site = designSite( 'design-foreign-after' );
ninoUser( $site, 'maker@example.com', [ Design::PERM ] );
$after = $visit( '' );
check( 'and the page that asks for no preview afterwards has the plain link', str_contains( $after, '<link rel="stylesheet"' ) === true && str_contains( $after, 'preview' ) === false );
check( 'nothing of it was a warning', ninoWarnings() === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nJ. The script of the panel\n";

$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );

if( $node === '' )
	echo "  --  - node is not available here: design-panel-js-smoke.js was NOT run\n";
else {
	$exit = 1;
	$output = [];

	exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( __DIR__. '/design-panel-js-smoke.js' ). ' 2>&1', $output, $exit );
	check( 'design-panel-js-smoke.js passes - '. ( $output === [] ? 'no output' : end( $output ) ), $exit === 0 );
}

echo "\nK. A backup before any value\n";

// A backup made before any value was set: the folder is there from the switching on, so that a restore takes the values set later away
$appData = ninoSandbox( 'design-backup-empty' );
$sandbox = ninoSandboxDir( $appData );
mkdir( $sandbox. '/private', 0755, true );
mkdir( $sandbox. '/public', 0755, true );
mkdir( $sandbox. '/_nino', 0755, true );
copy( $kernelRoot. '/_nino/Nino.css', $sandbox. '/_nino/Nino.css' );
\Nino\Filesystem::putFileContent( $appData, '/config.php', [
	'/nino/error/display'			=> true,
	'/nino/auth/maxtries'			=> 5,
	'/nino/auth/cooldown'			=> 3600,
	'/nino/locales/native'		=> $appData['/nino/locales/native'],
	'/nino/locales/available'	=> $appData['/nino/locales/available'],
] );
$appData['/nino/auth/roles'] = \Nino\Modules\Users\Roles::defaults( $appData );
ninoUser( $appData, 'dev@example.com' );
check( 'the feature is switched on in a project that has a stylesheet of its own and no value', \Nino\Features::activate( $appData, 'design' ) === true && \Nino\Filesystem::putFileContent( $appData, '/assets/style.css', ".own { color: red; }\n" ) === true );
$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
\Nino\Modules::callModules( $appData, 'init' );
check( 'the unit has put the empty map there, and nothing is built from it', trim( (string) file_get_contents( $sandbox. '/private/data/design/design.json' ) ) === '{}' && Design::values( $appData ) === [] && is_file( $sandbox. '/private/assets/brand.css' ) === false );
$id = \Nino\Modules\Backups::now( $appData );
Design::restore( $appData, [ 'color-1' => '#112233', 'font-mono' => 'system-serif', 'size' => 'small' ] );
check( 'values are set after the backup, the font of the code among them', is_string( $id ) === true && Design::values( $appData ) === [ 'color-1' => '#112233', 'font-mono' => 'system-serif', 'size' => 'small' ] && is_file( $sandbox. '/private/assets/brand.css' ) === true );

// The files the restore may sweep are older than the second it is made in
foreach( [ '/private/assets/brand.css', '/private/data/design/design.json', '/private/assets/style.css' ] as $made )
	touch( $sandbox. $made, time() - 10 );

clearstatcache();
\Nino\Backup::$second = time() + 100;
$restored = ninoCall( $appData, [ \Nino\Modules\Backups\Admin::class, 'apiRestore' ], [ 'date' => (string) $id ] );
\Nino\Backup::$second = null;
unset( $appData['./nino/filesystem/cache'] );
clearstatcache();
check( 'a restore of that backup takes the values away with the stylesheet that was built from them', $restored[0] === 200 && Design::values( $appData ) === [] && is_file( $sandbox. '/private/assets/brand.css' ) === false && trim( (string) file_get_contents( $sandbox. '/private/data/design/design.json' ) ) === '{}' );

// The same archive at once: values saved in the second of the restore, nothing touched and no second named
\Nino\Auth::loginUser( $appData, 'dev@example.com', 'correct horse battery staple' );
Design::restore( $appData, [ 'color-1' => '#223344' ] );
$restored = ninoCall( $appData, [ \Nino\Modules\Backups\Admin::class, 'apiRestore' ], [ 'date' => (string) $id ] );
unset( $appData['./nino/filesystem/cache'] );
clearstatcache();
check( 'a restore at once, in the second the values were saved in, takes them and the stylesheet away as well', $restored[0] === 200 && Design::values( $appData ) === [] && is_file( $sandbox. '/private/assets/brand.css' ) === false && trim( (string) file_get_contents( $sandbox. '/private/data/design/design.json' ) ) === '{}' );

// What the restore does with the file of the archive, as the kernel hands it over: a staging folder with the layout of the archive
$staging = static function( ?string $bytes, bool $sheet = false ) use ( $sandbox ): string {

	static $count = 0;
	$folder = $sandbox. '/staging-'. ++$count;
	mkdir( $folder. '/data/design', 0755, true );

	if( $bytes !== null )
		file_put_contents( $folder. '/data/design/design.json', $bytes );

	// An archive of values that write a stylesheet holds the stylesheet
	if( $sheet === true ) {
		mkdir( $folder. '/assets', 0755, true );
		file_put_contents( $folder. '/assets/brand.css', ":root {\n}\n" );
	}

	return $folder;
};
$said = [];

foreach( [
	'values'		=> [ '{ "color-1": "#445566", "size": "large" }', [ 'color-1' => '#445566', 'size' => 'large' ], 0 ],
	'no file'		=> [ null, [], 0 ],
	'no json'		=> [ 'not json', [], 1 ],
	'a list'		=> [ '[ 1, 2 ]', [], 1 ],
	'a bad value'	=> [ '{ "color-1": "red", "mode": "dark" }', [ 'mode' => 'dark' ], 0 ],
	'gradients'		=> [ '{ "color-1": "#445566", "gradient-1-to": "transparent", "gradient-2-from": "#112233", "gradient-2-off": "none" }', [ 'color-1' => '#445566', 'gradient-1-to' => 'transparent', 'gradient-2-from' => '#112233', 'gradient-2-off' => 'none' ], 0 ],
	'a bad gradient'	=> [ '{ "gradient-1-from": "transparent", "gradient-1-off": "none" }', [ 'gradient-1-off' => 'none' ], 0 ],
] as $what => [ $bytes, $expected, $warned ] ) {

	Design::restore( $appData, [ 'color-2' => '#112233' ] );
	ninoWarnings();
	$args = [ 'dataDir' => $sandbox. '/private/data', 'staging' => $staging( $bytes, $expected !== [] ) ];
	Design::callbackRestore( $appData, $args );
	unset( $appData['./nino/filesystem/cache'] );
	clearstatcache();
	$said[$what] = Design::values( $appData ) === $expected && is_file( $args['staging']. '/data/design/design.json' ) === false && count( ninoWarnings() ) === $warned
		&& is_file( $sandbox. '/private/assets/brand.css' ) === ( $expected !== [] );
}

check( 'the file of the archive is read as a map and nothing else: its values are put back and built, a file that holds no map or none at all is no value, a value that is none is left out - and the staged file is taken away', array_values( array_unique( $said ) ) === [ true ] && count( $said ) === 7 );

// An archive of a project that had no brand: the working theme suggests values, and a stylesheet built from them is no part of that project. Where the archive holds a stylesheet the callback builds as it does
\Nino\Callbacks::registerCallback( $appData, Design::SUGGESTION, static function( array &$appData, mixed &$args ): mixed { return [ 'color-2' => '#112233', 'mode' => 'dark' ]; } );
$liveSheet = $sandbox. '/private/assets/brand.css';
Design::restore( $appData, [ 'color-2' => '#445566' ] );
$was = is_file( $liveSheet ) === true;
$bare = $staging( null );
$args = [ 'dataDir' => $sandbox. '/private/data', 'staging' => $bare ];
Design::callbackRestore( $appData, $args );
unset( $appData['./nino/filesystem/cache'] );
clearstatcache();
check( 'an archive that holds no design.json and no stylesheet, on a project whose suggestion is not empty: the values are none, brand.css is taken away and none is built from the suggestion', $was === true && Design::suggestion( $appData ) !== [] && Design::values( $appData ) === [] && is_file( $liveSheet ) === false );
$withSheet = $staging( null, true );
$args = [ 'dataDir' => $sandbox. '/private/data', 'staging' => $withSheet ];
Design::callbackRestore( $appData, $args );
unset( $appData['./nino/filesystem/cache'] );
clearstatcache();
check( '...where the archive holds a stylesheet it is built as the suggestion and the values say, the kernel puts the one of the archive over it', is_file( $liveSheet ) === true && str_contains( (string) file_get_contents( $liveSheet ), '#112233' ) === true );

// Values that write no stylesheet are saved with none: an archive of them holds none, and the suggestion of the working theme builds none for it
Design::restore( $appData, [ 'color-2' => '#445566' ] );
$quiet = $staging( '{ "tone": "neutral" }' );
$args = [ 'dataDir' => $sandbox. '/private/data', 'staging' => $quiet ];
Design::callbackRestore( $appData, $args );
unset( $appData['./nino/filesystem/cache'] );
clearstatcache();
check( 'an archive of values that write no stylesheet, with no brand.css, on a project whose suggestion is not empty: the values are put back and no brand.css is built', Design::values( $appData ) === [ 'tone' => 'neutral' ] && is_file( $liveSheet ) === false );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nL. What a save leaves, the lock of the build, the style element of a draft\n";

// A save of nothing is a save of no values: the file holds {} and the stamp is the one of no values
$site = designSite( 'design-save-empty' );
ninoUser( $site, 'maker@example.com', [ Design::PERM ] );
$valuesFile = ninoSandboxDir( $site ). '/private/data/design/design.json';
[ , $open ] = designCall( $site, 'design/open' );
[ $status, $none ] = designCall( $site, 'design/save', [ 'values' => [ 'mode' => 'dark' ], 'base' => $open['stamp'] ] );
[ $status, $empty ] = designCall( $site, 'design/save', [ 'values' => [], 'base' => $none['stamp'] ] );
check( 'a save with no values writes the empty map {} and not a list, and answers the stamp of no values', $status === 200 && trim( (string) file_get_contents( $valuesFile ) ) === '{}' && $empty['stamp'] === Design::stamp( [] ) );

// The standard of the text and of the buttons is the font of the titles: what open answers as the value in force
[ $status, $titled ] = designCall( $site, 'design/save', [ 'values' => [ 'font-title' => 'system-serif' ], 'base' => $empty['stamp'] ] );
[ , $reopened ] = designCall( $site, 'design/open' );
check( 'the value in force of the text and of the buttons is the font of the titles that was saved, and the standard of the others is the standard', $status === 200 && $reopened['effective']['font-text'] === 'system-serif' && $reopened['effective']['font-button'] === 'system-serif' && $reopened['effective']['font-title'] === 'system-serif'
	&& $reopened['effective']['color-1'] === designStandard()['color-1'] && $titled['effective']['font-text'] === 'system-serif' && $reopened['named'] === [ 'font-title' ] );

// A request that sends no values is refused with the key "values", in a sentence that does not read an empty name, and writes nothing
$before = (string) file_get_contents( $valuesFile );
$refused = [];

foreach( [ 'no key' => [ 'base' => $empty['stamp'] ], 'a text' => [ 'values' => 'dark', 'base' => $empty['stamp'] ], 'null' => [ 'values' => null, 'base' => $empty['stamp'] ] ] as $what => $data ) {

	[ $status, $bad ] = designCall( $site, 'design/save', $data );
	$refused[$what] = $status === 400 && $bad['code'] === 'design_values' && $bad['params'] === [ 'values' ] && $bad['field'] === 'values';
}

check( 'a save with no values, or values that are no map, is refused as design_values with the key "values": '. implode( ', ', array_keys( $refused ) ), array_values( array_unique( $refused ) ) === [ true ] && (string) file_get_contents( $valuesFile ) === $before );

// A build that fails after the values were written: the answer carries what is stored and its stamp, so that the next save is no conflict with itself
$site = designSite( 'design-build-fails' );
ninoUser( $site, 'maker@example.com', [ Design::PERM ] );
$valuesFile = ninoSandboxDir( $site ). '/private/data/design/design.json';
$brandFile = ninoSandboxDir( $site ). '/private/assets/brand.css';
[ , $open ] = designCall( $site, 'design/open' );
mkdir( $brandFile, 0755, true );
[ $status, $failed ] = designCall( $site, 'design/save', [ 'values' => [ 'color-1' => '#123456' ], 'base' => $open['stamp'] ] );
check( 'a build that fails is 500 design_build, and the answer has the values that are stored and their stamp',
	$status === 500 && $failed['code'] === 'design_build' && $failed['values'] === [ 'color-1' => '#123456' ] && $failed['stamp'] === Design::stamp( [ 'color-1' => '#123456' ] ) && Design::values( $site ) === [ 'color-1' => '#123456' ] && json_decode( (string) file_get_contents( $valuesFile ), true ) === [ 'color-1' => '#123456' ] );
rmdir( $brandFile );
[ $status ] = designCall( $site, 'design/save', [ 'values' => [ 'color-1' => '#654321' ], 'base' => $failed['stamp'] ] );
check( 'the next save on that stamp is no conflict, and builds', $status === 200 && is_file( $brandFile ) === true );
ninoWarnings();

// A build holds the lock of the stylesheet from before it reads the values: a second process that asks for the lock while the first is in the hook of the suggestion is told it is taken
if( function_exists( 'pcntl_fork' ) === false )
	echo "  --  - pcntl is not available here: the lock of the build was NOT pinned\n";
else {

	$site = designSite( 'design-lock' );
	$result = ninoSandboxDir( $site ). '/child.txt';
	$parent = getmypid();
	$fired = false;

	\Nino\Callbacks::registerCallback( $site, Design::SUGGESTION, static function( array &$appData, mixed &$args ) use ( &$fired, $parent, $result ): mixed {

		if( getmypid() !== $parent || $fired === true )
			return null;

		$fired = true;
		$child = pcntl_fork();

		if( $child === 0 ) {

			// A request of its own: it has no handle on the lock the parent holds
			$appData['./nino/filesystem/locks'] = [];
			file_put_contents( $result, \Nino\Filesystem::lockFile( $appData, Design::SHEET, false ) === true ? 'free' : 'taken' );
			posix_kill( getmypid(), SIGKILL );
		}

		pcntl_waitpid( $child, $state );

		return null;
	} );
	Design::restore( $site, [ 'color-1' => '#aa0000' ] );
	check( 'a second process that asks for the lock of the stylesheet while a build is in the hook of the suggestion is told it is taken', $fired === true && is_file( $result ) === true && file_get_contents( $result ) === 'taken' );
	check( 'and the lock is free after the build', \Nino\Filesystem::lockFile( $site, Design::SHEET, false ) === true && ( \Nino\Filesystem::unlockFile( $site, Design::SHEET ) ?? true ) !== null );
}

// The style element of a draft ends at the first closing tag in it: a style.css that holds one cannot end it
$site = designSite( 'design-style-close' );
\Nino\Filesystem::putFileContent( $site, '/assets/style.css', ".a::after { content: \"</style><script>alert(1)</script>\"; }\n" );
ninoUser( $site, 'maker@example.com', [ Design::PERM ] );
[ , $draft ] = designCall( $site, 'design/preview', [ 'values' => [ 'color-1' => '#112233' ] ] );
ninoVisit( $site, '/?'. \Nino\Preview::QUERY. '='. $draft['token'] );
$page = (string) \Nino\Modules\Assets::doShortcode( $site, [ '/.cache/style.css' ] );
check( 'the page of a draft has exactly one closing style tag, at its very end, so that the script of the project\'s stylesheet stays text inside the style element - and the draft follows it', str_contains( $page, 'data-nino-design-preview' ) === true && substr_count( strtolower( $page ), '</style' ) === 1 && str_ends_with( rtrim( $page ), '</style>' ) === true
	&& strpos( $page, '<script' ) !== false && strpos( $page, '<script' ) < strpos( $page, '</style' ) && strpos( $page, '<script' ) > strpos( $page, 'data-nino-design-preview' ) && strpos( $page, '#112233' ) > strpos( $page, '<script' ) );

// The plain link goes back to a later request of the same process: a draft is held by the first one, the second is a plain page of a fresh request
$first = designSite( 'design-hand-back-a' );
ninoUser( $first, 'maker@example.com', [ Design::PERM ] );
[ , $draft ] = designCall( $first, 'design/preview', [ 'values' => [ 'color-1' => '#112233' ] ] );
ninoVisit( $first, '/?'. \Nino\Preview::QUERY. '='. $draft['token'] );
$drawn = (string) \Nino\Modules\Assets::doShortcode( $first, [ '/.cache/style.css' ] );
$second = designSite( 'design-hand-back-b' );
ninoVisit( $second, '/' );
$next = (string) \Nino\Modules\Assets::doShortcode( $second, [ '/.cache/style.css' ] );
check( 'a draft request is followed by a plain request of a fresh project in the same process: the link, and none of the draft', str_contains( $drawn, 'data-nino-design-preview' ) === true && str_contains( $next, '<link rel="stylesheet"' ) === true && str_contains( $next, 'data-nino-design-preview' ) === false && str_contains( $next, '#112233' ) === false );
check( 'nothing of it was a warning', ninoWarnings() === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nM. A save while a restore is under way, a restore that fails\n";

// Two processes of their own on one project (fixtures/restore-save.php): a restore that stops between the callback of the feature and the kernel's copy of the files,
// and a save that lands there. Signal files, no waiting of a set length
$site = designSite( 'design-restore-save' );
$sandbox = ninoSandboxDir( $site );
mkdir( $sandbox. '/private', 0755, true );
mkdir( $sandbox. '/public', 0755, true );
Design::restore( $site, [ 'color-1' => '#0000a1' ] );
$id = \Nino\Modules\Backups::now( $site );
$rounds = [];

foreach( [ 1, 2, 3 ] as $round ) {

	Design::restore( $site, [ 'color-1' => '#000000' ] );
	$signals = $sandbox. '/signals-'. $round;
	mkdir( $signals );
	$procs = [];

	foreach( [ 'restore', 'save' ] as $role )
		$procs[$role] = proc_open( [ PHP_BINARY, '-d', 'sys_temp_dir='. sys_get_temp_dir(), __DIR__. '/fixtures/restore-save.php', $sandbox, $role, $signals, (string) $id ], [ 1 => [ 'file', $signals. '/'. $role. '.out', 'w' ], 2 => [ 'file', $signals. '/'. $role. '.err', 'w' ] ], $pipes, null, [ 'NINO_ROOT' => $root, 'PATH' => (string) getenv( 'PATH' ) ] );

	$codes = array_map( static fn( mixed $proc ): int => proc_close( $proc ), $procs );
	clearstatcache();
	$json = json_decode( (string) @file_get_contents( $sandbox. '/private/data/design/design.json' ), true );
	preg_match( '/--brand-color-1: (#[0-9a-f]{6})/', (string) @file_get_contents( $sandbox. '/private/assets/brand.css' ), $sheet );
	$rounds[] = [ $codes, trim( (string) @file_get_contents( $signals. '/restore-held' ) ), (string) @file_get_contents( $signals. '/restore-answer' ), (string) @file_get_contents( $signals. '/save-answer' ), $json['color-1'] ?? 'none', $sheet[1] ?? 'none' ];
}

check( 'a save that lands while a restore has done the part of this feature and not yet the kernel\'s copy waits for the copy and builds from its own values: in each of 3 rounds both processes end well, the restore holds the lock of the stylesheet, the save is built, and design.json and brand.css both say the colour that was saved',
	$rounds === array_fill( 0, 3, [ [ 'restore' => 0, 'save' => 0 ], '1', 'true', 'true', '#00aa00', '#00aa00' ] ) );

// A restore that cannot put the values back: the kernel is told by the callback, and names the feature in its answer; the staged file stays for the kernel to copy
$site = designSite( 'design-restore-fails' );
$sandbox = ninoSandboxDir( $site );
mkdir( $sandbox. '/private', 0755, true );
mkdir( $sandbox. '/public', 0755, true );
\Nino\Filesystem::putFileContent( $site, '/config.php', [
	'/nino/error/display'			=> true,
	'/nino/auth/maxtries'			=> 5,
	'/nino/auth/cooldown'			=> 3600,
	'/nino/locales/native'		=> $site['/nino/locales/native'],
	'/nino/locales/available'	=> $site['/nino/locales/available'],
	'/nino/modules'						=> $site['/nino/modules'],
] );
$site['/nino/auth/roles'] = \Nino\Modules\Users\Roles::defaults( $site );
ninoUser( $site, 'dev@example.com' );
Design::restore( $site, [ 'color-1' => '#9a4b1d' ] );
$id = \Nino\Modules\Backups::now( $site );
Design::restore( $site, [ 'color-1' => '#112233' ] );
$valuesPath = $sandbox. '/private/data/design/design.json';

// The fault: a folder stands where design.json goes, so that the values cannot be written
unlink( $valuesPath );
mkdir( $valuesPath );
$restored = ninoCall( $site, [ \Nino\Modules\Backups\Admin::class, 'apiRestore' ], [ 'date' => (string) $id ] );
rmdir( $valuesPath );
ninoWarnings();

$staging = $sandbox. '/staging-failed';
mkdir( $staging. '/data/design', 0755, true );
file_put_contents( $staging. '/data/design/design.json', '{ "color-1": "#0000a1" }' );
mkdir( $valuesPath );
$args = [ 'dataDir' => $sandbox. '/private/data', 'staging' => $staging ];
$thrown = null;

try {
	Design::callbackRestore( $site, $args );
}
catch( \Throwable $caught ) {
	$thrown = get_class( $caught );
}

rmdir( $valuesPath );
ninoWarnings();
check( 'a restore whose values cannot be written is one the kernel names: the answer is a restore done in part, and the feature is in the list of those whose callback failed',
	$restored[0] === 500 && ( $restored[1]['code'] ?? '' ) === 'backups_restore_partial' && ( $restored[1]['features'] ?? [] ) === [ 'design' ] );
check( 'and the callback throws and leaves the staged file where it is, for the kernel to copy: it is taken out only after the values are written', $thrown === \RuntimeException::class && is_file( $staging. '/data/design/design.json' ) === true );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nN. The palette of the panel is the page's\n";

// The tint, the accent and the colour written on it are the reset's where the first colour is not named: the stylesheet writes none of them, and the panel shows what the page has.
// A contrast of whole figures comes back from json as an integer: it is compared as a number
$site = designSite( 'design-palette-page' );
ninoUser( $site, 'maker@example.com', [ Design::PERM ] );
$reset = Brand::reset( $site );
$page = [];

foreach( [ 'colour 2 alone' => [ 'color-2' => '#112233' ], 'a tone alone' => [ 'tone' => 'warm' ], 'colour 2 and a tone' => [ 'color-2' => '#112233', 'tone' => 'cool' ] ] as $what => $values ) {

	Design::restore( $site, $values );
	[ $status, $open ] = designCall( $site, 'design/open' );
	$colors = (array) ( $open['palette']['colors'] ?? [] );
	$page[$what] = $status === 200 && $open['palette']['source'] === 'brand'
		&& array_map( static fn( string $mode ): array => array_map( static fn( string $role ): string => $colors[$mode][$role], [ 'tint', 'accent', 'on' ] ), [ 'light', 'dark' ] ) === array_map( static fn( string $mode ): array => array_map( static fn( string $role ): string => $reset[$mode][$role], [ 'tint', 'accent', 'on' ] ), [ 'light', 'dark' ] )
		&& (float) $open['palette']['contrast']['light button'] === floor( Palette::contrast( $reset['light']['on'], $reset['light']['accent'] ) * 100 + 1e-9 ) / 100
		&& str_contains( (string) file_get_contents( ninoSandboxDir( $site ). '/private/assets/brand.css' ), '--brand-accent' ) === false;
}

check( 'the panel shows the reset\'s tint, accent and on-accent, and the contrast of the reset\'s button, where only colour 2 or a tone is set: '. implode( ', ', array_keys( $page ) ), array_values( array_unique( $page ) ) === [ true ] && $reset !== [] );

Design::restore( $site, [ 'color-1' => '#9a4b1d' ] );
[ , $named ] = designCall( $site, 'design/open' );
check( 'and the worked-out ones where colour 1 is named: its accent is not the reset\'s', $named['palette']['colors']['light']['accent'] !== $reset['light']['accent'] && $named['palette']['colors']['dark']['accent'] !== $reset['dark']['accent'] );
check( 'nothing of it was a warning', ninoWarnings() === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nO. The roles that are painted, the second colour that follows the first\n";

// What a stylesheet reads of the second colour: a var() of one of the six names that carry it, outside a comment
$reads = [
	'--brand-second' => 'a { color: var(--brand-second); }', '--brand-on-second' => 'a { color: var( --brand-on-second ); }', '--brand-color-2' => 'a { color: var(--brand-color-2); }',
	'--brand-on-color-2' => 'a { color: var(--brand-on-color-2, #fff); }', '--brand-second-base' => 'a { color: var(--brand-second-base); }', '--brand-on-second-base' => 'a { color: var(--brand-on-second-base); }',
	'a fallback' => 'a { color: var(--brand-second, red); }', 'a rule after a comment' => "/* var(--brand-second) */\na { color: var(--brand-second); }", 'VAR' => 'a { color: VAR(--brand-second); }',
];
$silent = [
	'nothing' => '', 'a rule that reads the first colour' => 'a { color: var(--brand-color-1); background: var(--brand-accent); }', 'a comment' => '/* a { color: var(--brand-second); } */ a { color: red; }',
	'a comment that is not closed' => "a { color: red; }\n/* var(--brand-second)", 'a definition' => ':root { --brand-second: red; --brand-on-second: blue; --brand-color-2: #fff; }',
	'a longer name' => 'a { color: var(--brand-second-from-1); }', 'a name of its own' => 'a { color: var(--brand-second-hue); background: var(--my-brand-second); }',
];
$seen = [];

foreach( $reads as $what => $css )
	$seen['reads '. $what] = Design::usesSecond( $css ) === true;

foreach( $silent as $what => $css )
	$seen['no use: '. $what] = Design::usesSecond( $css ) === false;

check( 'a stylesheet uses the second colour where it has a var() of one of the six names - --brand-second, --brand-on-second, --brand-color-2, --brand-on-color-2, --brand-second-base, --brand-on-second-base - outside a comment, and not for a comment, a definition or another name: '. count( $seen ). ' cases',
	array_values( array_unique( $seen ) ) === [ true ] && count( $seen ) === 16 );

$site = designSite( 'design-roles' );
ninoUser( $site, 'maker@example.com', [ Design::PERM ] );
$ownCss = static function( string $css ) use ( &$site ): void {
	\Nino\Filesystem::putFileContent( $site, '/assets/style.css', $css );
};

[ $status, $open ] = designCall( $site, 'design/open' );
check( 'where nobody answers the hook there are no roles: null, in the answer of open as well - and the own css of the project cannot change that', Design::roles( $site ) === null && $status === 200 && array_key_exists( 'roles', $open ) === true && $open['roles'] === null
	&& ( $ownCss( 'a { color: var(--brand-second); }' ) ?? true ) && Design::roles( $site ) === null && ninoWarnings() === [] );
$ownCss( ".own { color: red; }\n" );

$answer = [ 'value' => [] ];
\Nino\Callbacks::registerCallback( $site, Design::ROLES, static function( array &$appData, mixed &$args ) use ( &$answer ): mixed { return $answer['value']; } );

[ , $open ] = designCall( $site, 'design/open' );
check( 'an answer of the empty list is the empty list - somebody answers and paints no role - and open carries it', Design::roles( $site ) === [] && $open['roles'] === [] && ninoWarnings() === [] );

$answer['value'] = [ 'second', 'ink' ];
[ , $open ] = designCall( $site, 'design/open' );
check( 'an answer is a list of the words of the roles of the brand: it is kept, in the order of the words, and open carries it', Design::roles( $site ) === [ 'ink', 'second' ] && $open['roles'] === [ 'ink', 'second' ] && ninoWarnings() === [] );

// A second answerer is handed what the first one answered, and adds to it
\Nino\Callbacks::registerCallback( $site, Design::ROLES, static function( array &$appData, mixed &$args ): mixed { return array_merge( (array) $args, [ 'accent' ] ); } );
$answer['value'] = [ 'line' ];
check( 'several answerers add to one list: the second one is handed the answer of the first', Design::roles( $site ) === [ 'accent', 'line' ] && ninoWarnings() === [] );

// An answerer that answers nothing leaves the list as it was handed to it
$answer['value'] = null;
check( 'an answerer that answers null leaves the answer of the others, and is no bad answer', Design::roles( $site ) === [ 'accent' ] && ninoWarnings() === [] );

$bad = designSite( 'design-roles-bad' );
$answer = [ 'value' => [] ];
\Nino\Callbacks::registerCallback( $bad, Design::ROLES, static function( array &$appData, mixed &$args ) use ( &$answer ): mixed { return $answer['value']; } );
$notRoles = [ 'a string' => 'second', 'a number' => 7, 'a map' => [ 'second' => true ], 'a map of the words' => [ 'x' => 'second' ], 'a word that is no role' => [ 'second', 'primary' ], 'a role that is no word' => [ 'second', 7 ], 'a list in a list' => [ [ 'second' ] ], 'a word of the brand that is no role' => [ 'color-2' ],
	'the word of no gradient' => [ 'none' ], 'a gradient there is not' => [ 'gradient-3' ], 'a gradient that is written otherwise' => [ 'gradient1' ] ];
$counted = [];

foreach( $notRoles as $what => $wrong ) {

	$answer['value'] = $wrong;
	$result = Design::roles( $bad );
	$warnings = ninoWarnings();
	$counted[$what] = $result === null && count( $warnings ) === 1 && str_contains( $warnings[0], Design::ROLES ) === true;
}

check( 'an answer that is no list of the words of the roles counts as no answer - null, as where nobody answers - with one warning that names the hook: '. implode( ', ', array_keys( $notRoles ) ), array_values( array_unique( $counted ) ) === [ true ] && count( $counted ) === count( $notRoles ) );

// The own css of the project, with the same rule as a use
$site = designSite( 'design-roles-css' );
ninoUser( $site, 'maker@example.com', [ Design::PERM ] );
$ownCss = static function( string $css ) use ( &$site ): void {
	\Nino\Filesystem::putFileContent( $site, '/assets/style.css', $css );
};
$answer = [ 'value' => [ 'accent' ] ];
\Nino\Callbacks::registerCallback( $site, Design::ROLES, static function( array &$appData, mixed &$args ) use ( &$answer ): mixed { return $answer['value']; } );

$ownCss( ".own { color: red; }\n/* var(--brand-second) */\n:root { --brand-second: red; }\n" );
[ , $open ] = designCall( $site, 'design/open' );
check( 'the own css of the project that has a comment and a definition of the second colour and no use of it adds nothing', $open['roles'] === [ 'accent' ] );

$ownCss( ".own { color: red; }\n.card { background: var(--brand-color-2); }\n" );
[ , $open ] = designCall( $site, 'design/open' );
check( 'the own css of the project that reads the second colour adds second to the answer - the stylesheet is read at every opening, so that what the tab Own CSS saved counts at once', $open['roles'] === [ 'accent', 'second' ] );

$answer['value'] = [ 'second' ];
check( 'an answer that names second names it once', Design::roles( $site ) === [ 'second' ] );

\Nino\Filesystem::putFileContent( $site, '/assets/style.css', '' );
unset( $answer );
check( 'nothing of it was a warning', ninoWarnings() === [] );

// The gradients: the words of the two gradients are roles of the brand, and what paints them is read from the same places as the second colour - and from the templates of the pages
check( 'the words of the gradients an answer may carry are those of the kernel\'s gradients but none', Design::GRADIENT_ROLES === array_values( array_diff( \Nino\Components::GRADIENTS, [ 'none' ] ) ) && Design::GRADIENT_ROLES !== [] );

$paints = [
	'--page-gradient-1' => [ 'a { background: var(--page-gradient-1); }', [ 'gradient-1' ] ], '--page-gradient-2 with a fallback and spaces' => [ 'a { background: var( --page-gradient-2 , none ); }', [ 'gradient-2' ] ],
	'a class of the ground' => [ '.card--ground-gradient-2 { color: red; }', [ 'gradient-2' ] ], 'both' => [ ".a--ground-gradient-2 { color: red; }\nb { background: var(--page-gradient-1); }", [ 'gradient-1', 'gradient-2' ] ],
	'a rule after a comment' => [ "/* var(--page-gradient-1) */\na { background: var(--page-gradient-2); }", [ 'gradient-2' ] ], 'VAR' => [ 'a { background: VAR(--page-gradient-1); }', [ 'gradient-1' ] ],
	'a class and a selector list' => [ '.x--ground-gradient-1, .y { color: red; }', [ 'gradient-1' ] ],
];
$silent = [
	'nothing' => '', 'a comment' => '/* a { background: var(--page-gradient-1); } */ a { color: red; }', 'a comment that is not closed' => "a { color: red; }\n/* var(--page-gradient-1)",
	'a definition' => ':root { --page-gradient-1: none; --page-gradient-2: red; }', 'the switch of a gradient' => 'a { background: var(--page-gradient-1-off); }', 'a longer name' => 'a { background: var(--page-gradient-12); } .x--ground-gradient-12 { color: red; }',
	'a gradient there is not' => 'a { background: var(--page-gradient-3); } .x--ground-gradient-0 { color: red; }', 'the colours of the brand' => 'a { color: var(--brand-gradient-1-from); }',
];
$seen = [];

foreach( $paints as $what => [ $css, $words ] )
	$seen['paints '. $what] = Design::usesGradients( $css ) === $words;

foreach( $silent as $what => $css )
	$seen['no use: '. $what] = Design::usesGradients( $css ) === [];

check( 'a stylesheet paints a gradient where it has a var() of --page-gradient-<n> or a class --ground-gradient-<n> outside a comment, in the order of the gradients, and not for a comment, a definition, the switch of a gradient or another name: '. count( $seen ). ' cases',
	array_values( array_unique( $seen ) ) === [ true ] && count( $seen ) === 15 );

$site = designSite( 'design-roles-gradients' );
ninoUser( $site, 'maker@example.com', [ Design::PERM ] );
$answer = [ 'value' => [] ];
\Nino\Callbacks::registerCallback( $site, Design::ROLES, static function( array &$appData, mixed &$args ) use ( &$answer ): mixed { return $answer['value']; } );
$page = static function( string $name, string $markup ) use ( &$site ): void {
	\Nino\Filesystem::putFileContent( $site, '/templates/'. $name, $markup );
};

$answer['value'] = [ 'gradient-2', 'second', 'gradient-1' ];
[ , $open ] = designCall( $site, 'design/open' );
check( 'an answer may name the gradients: they are kept, behind the colours, in the order of the gradients, and open carries them', Design::roles( $site ) === [ 'second', 'gradient-1', 'gradient-2' ] && $open['roles'] === [ 'second', 'gradient-1', 'gradient-2' ] && ninoWarnings() === [] );

$answer['value'] = [];
$page( 'page-none.tpl', "<h1>[section-wrap ground=\"gradient-3\"]</h1>\n[section-wrap ground=\"gradient-12\"][section-wrap ground=\"base\"] a ground=gradient-1x\n" );
check( 'a template that names no gradient ground adds nothing: no ground of a gradient there is not, a longer word, other grounds', Design::roles( $site ) === [] );

$page( 'page-one.tpl', "<main>\n[section-wrap ground=\"gradient-1\" id=\"hero\"]x[/section-wrap]\n</main>\n" );
[ , $open ] = designCall( $site, 'design/open' );
check( 'a template of a page that has a component on the ground gradient-1 adds that gradient to the answer - the templates are read at every opening - and not the other', $open['roles'] === [ 'gradient-1' ] );

$page( 'page-quotes.tpl', "[section-wrap ground = 'gradient-2']x[/section-wrap]" );
check( 'the value may stand in single quotes and the sign of equality between spaces', Design::roles( $site ) === [ 'gradient-1', 'gradient-2' ] );

// A template in a folder counts, a link does not lead out of the folder
\Nino\Filesystem::putFileContent( $site, '/templates/page-quotes.tpl', '' );
$page( 'sub/deep/page-deep.tpl', '[section-wrap ground=gradient-2]x[/section-wrap]' );
check( 'a template in a folder of the templates counts, the value without quotes as well', Design::roles( $site ) === [ 'gradient-1', 'gradient-2' ] );

$outside = ninoSandboxDir( $site ). '/outside';
mkdir( $outside, 0755, true );
file_put_contents( $outside. '/page-linked.tpl', '[section-wrap ground="gradient-2"]x[/section-wrap]' );
\Nino\Filesystem::putFileContent( $site, '/templates/sub/deep/page-deep.tpl', '' );
symlink( $outside, ninoSandboxDir( $site ). '/private/templates/linked-folder' );
symlink( $outside. '/page-linked.tpl', ninoSandboxDir( $site ). '/private/templates/page-link.tpl' );
check( 'a link to a folder and a link to a file lead out of the templates and are not followed', Design::roles( $site ) === [ 'gradient-1' ] );

\Nino\Filesystem::putFileContent( $site, '/templates/page-one.tpl', '' );
$answer['value'] = [ 'ink' ];
\Nino\Filesystem::putFileContent( $site, '/assets/style.css', "a { background: var(--page-gradient-2); }\n" );
check( 'the own css of the project that paints a gradient adds it, behind the colours of the answer', Design::roles( $site ) === [ 'ink', 'gradient-2' ] );

\Nino\Filesystem::putFileContent( $site, '/assets/style.css', '' );

$bare = designSite( 'design-roles-gradients-none' );
\Nino\Filesystem::putFileContent( $bare, '/templates/page-one.tpl', '[section-wrap ground="gradient-1"]x[/section-wrap]' );
check( 'where nobody answers the hook the templates change nothing: nothing is known of what paints the brand, null', Design::roles( $bare ) === null );
check( 'nothing of the gradients was a warning', ninoWarnings() === [] );

// The second colour follows the first: the stylesheet sets it to initial, the panel shows what the page shows for it
$site = designSite( 'design-second-follows' );
ninoUser( $site, 'maker@example.com', [ Design::PERM ] );
$suggested = [ 'value' => [] ];
\Nino\Callbacks::registerCallback( $site, Design::SUGGESTION, static function( array &$appData, mixed &$args ) use ( &$suggested ): mixed { return $suggested['value']; } );
$cases = [
	'colour 1 alone'								=> [ [ 'color-1' => '#9a4b1d' ], [], true ],
	'colour 1 suggested'						=> [ [], [ 'color-1' => '#9a4b1d' ], true ],
	'colour 1 and a tone'						=> [ [ 'color-1' => '#9a4b1d', 'tone' => 'warm' ], [], true ],
	'colour 1 own, colour 2 suggested'	=> [ [ 'color-1' => '#9a4b1d' ], [ 'color-2' => '#112233' ], false ],
	'colour 1 and colour 2'					=> [ [ 'color-1' => '#9a4b1d', 'color-2' => '#112233' ], [], false ],
	'colour 2 alone'								=> [ [ 'color-2' => '#112233' ], [], false ],
	'a tone alone'									=> [ [ 'tone' => 'warm' ], [], false ],
	'a size alone'									=> [ [ 'size' => 'large' ], [], false ],
];
$written = [];

foreach( $cases as $what => [ $values, $suggestion, $initial ] ) {

	$css = Design::css( $site, $values, $suggestion );
	$root = designRoot( $css );
	$where = designWhere( $css );
	$written[$what] = $where === ( $initial === true ? [ '--brand-color-2' => 'initial', '--brand-on-color-2' => 'initial' ] : [] ) && isset( $root['--brand-color-2'] ) === ( $initial === false && ( $values['color-2'] ?? $suggestion['color-2'] ?? null ) !== null );
}

check( 'a first colour that is named and no second colour - own or suggested - writes --brand-color-2 and --brand-on-color-2 as initial, in the rule :where( :root ) and not in :root: '. implode( ', ', array_keys( $cases ) ), array_values( array_unique( $written ) ) === [ true ] );

$root = designRoot( Design::css( $site, [ 'color-1' => '#9a4b1d' ], [] ) );
$css = Design::css( $site, [ 'color-1' => '#9a4b1d' ], [] );
check( 'the colour of the first and the colour written on it are in :root, the two lines of the second stand in a rule of their own, :where( :root ), after it - a rule without specificity', array_slice( array_keys( $root ), 0, 2 ) === [ '--brand-color-1', '--brand-on-color-1' ] && isset( $root['--brand-color-2'] ) === false && $root['--brand-color-1'] === '#9a4b1d'
	&& strpos( $css, ':where( :root ) {' ) > strpos( $css, ':root {' ) && substr_count( $css, ':root' ) === 2 );
check( 'the second colour that is named is written as it is: its own colour and the colour that is written on it', designRoot( Design::css( $site, [ 'color-1' => '#9a4b1d', 'color-2' => '#112233' ], [] ) )['--brand-color-2'] === '#112233'
	&& designRoot( Design::css( $site, [ 'color-1' => '#9a4b1d' ], [ 'color-2' => '#112233' ] ) )['--brand-on-color-2'] === Palette::make( '#9a4b1d', '#112233', 'neutral' )['on-color-2'] );

// The saved stylesheet, as a request writes it
[ $status ] = designCall( $site, 'design/save', [ 'values' => [ 'color-1' => '#9a4b1d' ], 'base' => Design::stamp( [] ) ] );
$savedCss = (string) file_get_contents( ninoSandboxDir( $site ). '/private/assets/brand.css' );
$saved = designWhere( $savedCss );
designRestart( $site );
check( 'a save of the first colour alone writes the second as initial into brand.css, in :where( :root ), and the bundle of the page has it last', $status === 200 && $saved === [ '--brand-color-2' => 'initial', '--brand-on-color-2' => 'initial' ] && isset( designRoot( $savedCss )['--brand-color-2'] ) === false && designLast( designBundle( $site ), '--brand-color-2' ) === 'initial' );
// A second colour that the project keeps in its own style.css by hand: the lines of the brand that make the second follow the first must lose against it
$own = designSite( 'design-second-own' );
ninoUser( $own, 'maker@example.com', [ Design::PERM, Design::CSS_PERM ] );
$ownText = ":root { --brand-color-2: #663399; --brand-on-color-2: #ffffff; }\n.own { color: red; }\n";
[ $status ] = designCall( $own, 'design/css-save', [ 'css' => $ownText, 'base' => hash( 'sha256', (string) \Nino\Filesystem::getFileContent( $own, '/assets/style.css', '' ) ) ] );
$saved = $status === 200 && (string) \Nino\Filesystem::getFileContent( $own, '/assets/style.css', '' ) === $ownText;
[ $status ] = designCall( $own, 'design/save', [ 'values' => [ 'color-1' => '#9a4b1d' ], 'base' => Design::stamp( [] ) ] );
designRestart( $own );
$bundle = designBundle( $own );

/** What the cascade gives a token among the rules of the layer of the project in a bundle that are on :root or :where( :root ): the one of the highest specificity, the last of them where it is the same */
$winner = static function( string $css, string $token ): ?string {

	$won = null;
	$best = [ -1, -1 ];

	// The layer of the project is the last of the layers, and a layer that comes later wins against an earlier one whatever the specificity: only what stands in it competes
	$css = substr( $css, (int) strpos( $css, '@layer project {' ) );

	preg_match_all( '/(:where\( :root \)|:root)\s*\{([^{}]*)\}/', $css, $rules, PREG_SET_ORDER );

	foreach( $rules as $index => $rule ) {

		if( preg_match( '/'. preg_quote( $token, '/' ). ':\s*([^;}]+)/', $rule[2], $found ) !== 1 )
			continue;

		$rank = [ $rule[1] === ':root' ? 1 : 0, $index ];

		if( $rank > $best ) {
			$best = $rank;
			$won = trim( $found[1] );
		}
	}

	return $won;
};
check( 'a second colour that the own style.css sets wins against the brand that has the first colour alone: the bundle built from both gives #663399 and #ffffff, and for the second colour of a project that keeps none the lines of the brand follow', $saved === true && $status === 200
	&& $winner( $bundle, '--brand-color-2' ) === '#663399' && $winner( $bundle, '--brand-on-color-2' ) === '#ffffff' && str_contains( $bundle, ':where( :root )' ) === true
	&& $winner( designBundle( $site ), '--brand-color-2' ) === 'initial' );

[ $status ] = designCall( $site, 'design/save', [ 'values' => [ 'color-1' => '#9a4b1d', 'color-2' => '#112233' ], 'base' => Design::stamp( [ 'color-1' => '#9a4b1d' ] ) ] );
$saved = designRoot( (string) file_get_contents( ninoSandboxDir( $site ). '/private/assets/brand.css' ) );
check( 'a save with the second colour writes it, and no initial', $status === 200 && $saved['--brand-color-2'] === '#112233' && in_array( 'initial', $saved, true ) === false );

// What the panel shows for the second colour: the colour that follows the first - the mix of the first with the ink that Nino.css makes of it - and the colour that reads on it
Design::restore( $site, [ 'color-1' => '#9a4b1d' ] );
[ , $open ] = designCall( $site, 'design/open' );
$second = Brand::derived( $site, '#9a4b1d' );
$derived = Palette::contrast( Palette::on( $second ), $second );
check( 'the panel shows for the second colour what the page shows: effective, the palette, the colour written on it and its contrast are those of the colour that follows the first', Palette::color( $second ) === $second && $second !== '#9a4b1d' && $open['effective']['color-2'] === $second
	&& $open['palette']['colors']['color-2'] === $second && $open['palette']['colors']['on-color-2'] === Palette::on( $second ) && $open['palette']['contrast']['second'] === floor( $derived * 100 + 1e-9 ) / 100 && $open['defaults']['color-2'] === designStandard()['color-2'] );

// The mix is the one the kernel writes: the share of the first colour and the ink are read from the line --brand-second-from-1 of its Nino.css (designMixed()), and each channel is rounded as the page rounds it
check( 'the colours that mix with the ink come out as the page computes them from the line of Nino.css - the ends included, without a tie to round the wrong way', preg_match( '/^color-mix\( in srgb, var\(--brand-color-1\) (\d+)%, (#[0-9a-f]{6}) \)$/', (string) designKernel( '--brand-second-from-1' ) ) === 1
	&& array_filter( array_merge( $colours, [ '#000000', '#ffffff', '#111111', '#9a4b1d' ] ), static fn( string $colour ): bool => Brand::derived( $site, $colour ) !== designMixed( $colour ) ) === [] );

$suggested['value'] = [ 'color-1' => '#aa0000' ];
Design::restore( $site, [] );
[ , $open ] = designCall( $site, 'design/open' );
check( 'a first colour that is suggested is as good as an own one: the second follows it', $open['effective']['color-2'] === designMixed( '#aa0000' ) && $open['palette']['colors']['color-2'] === designMixed( '#aa0000' ) && designMixed( '#aa0000' ) !== '#aa0000' );

$suggested['value'] = [];
Design::restore( $site, [ 'tone' => 'warm' ] );
[ , $open ] = designCall( $site, 'design/open' );
check( 'where the first colour is not named the second is the reset\'s: nothing follows nothing', $open['effective']['color-2'] === designStandard()['color-2'] && $open['palette']['colors']['color-2'] === designStandard()['color-2'] );
// The colours of the reset and the mix that makes the second colour follow the first are what the Nino.css of the project says: a file with other colours, another share and another ink gives other colours
$changed = designSite( 'design-nino-css' );
ninoUser( $changed, 'maker@example.com', [ Design::PERM ] );
$file = ninoSandboxDir( $changed ). '/_nino/Nino.css';
$text = (string) preg_replace( [ '/(--brand-color-1:\s*)#[0-9a-fA-F]{6}/', '/(--brand-color-2:\s*)#[0-9a-fA-F]{6}/', '/(--brand-second-from-1:\s*color-mix\( in srgb, var\(--brand-color-1\) )\d+%, #[0-9a-fA-F]{6}/' ], [ '${1}#2a7f62', '${1}#6b2d5c', '${1}60%, #301c10' ], (string) file_get_contents( $file ), 1 );
file_put_contents( $file, $text );
[ , $open ] = designCall( $changed, 'design/open' );
check( 'the colours the page has where nothing is named are those of the Nino.css of the project, as the panel is told of them: another file, other colours', designLast( $text, '--brand-color-1' ) !== designKernel( '--brand-color-1' ) && designLast( $text, '--brand-color-2' ) !== designKernel( '--brand-color-2' )
	&& $open['defaults']['color-1'] === designLast( $text, '--brand-color-1' ) && $open['defaults']['color-2'] === designLast( $text, '--brand-color-2' ) && $open['effective']['color-1'] === $open['defaults']['color-1'] && $open['effective']['color-2'] === $open['defaults']['color-2']
	&& Brand::defaults( $changed )['color-1'] === designLast( $text, '--brand-color-1' ) && Brand::reset( $changed )['color-1'] === $open['defaults']['color-1'] );

$line = (string) designLast( $text, '--brand-second-from-1' );
Design::restore( $changed, [ 'color-1' => '#9a4b1d' ] );
[ , $open ] = designCall( $changed, 'design/open' );
check( 'the second colour that follows the first is the mix of the line of the Nino.css of the project, its share and its ink and not those of the kernel: the colour, the panel and the figures it is told agree',
	designMixed( '#9a4b1d', $line ) !== designMixed( '#9a4b1d' ) && Brand::derived( $changed, '#9a4b1d' ) === designMixed( '#9a4b1d', $line ) && $open['effective']['color-2'] === designMixed( '#9a4b1d', $line ) && $open['palette']['colors']['color-2'] === $open['effective']['color-2']
	&& $open['follow'] === [ 'share' => 60, 'ink' => '#301c10' ] );

// A file that gives no colour: nothing is made up - no colour of the reset, no second colour, no gradient to run between them, and no palette where there is no first colour
$line = (string) designLast( $text, '--brand-second-from-1' );
$text = (string) preg_replace( '/^\s*--brand-second-from-1:[^;]*;\n/m', '', $text );
file_put_contents( $file, $text );
check( 'where the Nino.css has no line for the colour that follows the first there is no such colour: no derived colour and none made up for effective', $line !== '' && designLast( $text, '--brand-second-from-1' ) === null && Brand::derived( $changed, '#9a4b1d' ) === null && isset( Brand::effective( $changed, [ 'color-1' => '#9a4b1d' ], [] )['color-2'] ) === false && Brand::effective( $changed, [ 'color-1' => '#9a4b1d' ], [] )['color-1'] === '#9a4b1d' );
unlink( $file );
[ $status, $open ] = designCall( $changed, 'design/open' );
check( 'where the Nino.css cannot be read the panel opens with no colour of the reset, no palette, no gradient and no mix; the stylesheet has the first colour that is named and no gradient, and no palette where there is no first colour to work from', $status === 200 && isset( $open['defaults']['color-1'] ) === false && isset( $open['defaults']['color-2'] ) === false && $open['defaults']['tone'] === designStandard()['tone'] && isset( $open['effective']['color-2'] ) === false
	&& $open['follow'] === null && $open['palette']['source'] === 'reset' && (array) $open['palette']['colors'] === [] && (array) $open['palette']['gradients'] === [] && Brand::defaults( $changed ) === Brand::STANDARD && Brand::reset( $changed ) === []
	&& designRoot( Design::css( $changed, [ 'color-1' => '#9a4b1d', 'gradient-1-from' => '#445566' ], [] ) )['--brand-color-1'] === '#9a4b1d' && str_contains( Design::css( $changed, [ 'color-1' => '#9a4b1d', 'gradient-1-from' => '#445566' ], [] ), 'gradient' ) === false
	&& Design::css( $changed, [ 'color-2' => '#9a4b1d', 'tone' => 'warm' ], [] ) === '' && Design::css( $changed, [ 'mode' => 'dark' ], [] ) !== '' );
check( 'nothing of it was a warning', ninoWarnings() === [] );

ninoDone( $appData );

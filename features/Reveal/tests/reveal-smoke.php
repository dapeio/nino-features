<?php
declare(strict_types=1);

// The test of the feature Reveal: structure and behaviour, one pin each. php features/Reveal/tests/reveal-smoke.php
$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$dir = dirname( __DIR__ );
$manifest = \Nino\Features::manifest( $dir );
check( 'the manifest validates and is written for this kernel: category ui, Basis required, no data, no setting, no component and the stylesheet and the script as assets',
	is_array( $manifest ) === true && $manifest['key'] === 'reveal' && \Nino\Features::satisfies( (string) $manifest['nino'] ) === true && isset( $manifest['components'] ) === false
	&& $manifest['category'] === 'ui' && $manifest['requires'] === [ 'basis' ] && $manifest['data'] === [] && $manifest['settings'] === []
	&& $manifest['assets'] === [ '/features/Reveal/assets/reveal.css', '/features/Reveal/assets/reveal.js' ] );
check( 'every file the manifest names is a file of the feature', array_filter( $manifest['assets'], static fn( string $path ): bool => is_file( $dir. substr( $path, strlen( '/features/Reveal' ) ) ) === false ) === [] );

// The names and the words of the tokens are what a theme and a look write for good: they are pinned as they are
$page = (array) $manifest['page'];
check( 'the feature names nine tokens of the page, in this order, and their kinds are three choices, two numbers and four choices', array_keys( $page ) === [ 'image', 'column', 'title', 'pace', 'stagger', 'drift', 'header', 'top', 'preload' ]
	&& array_column( $page, 'kind' ) === [ 'choice', 'choice', 'choice', 'number', 'number', 'choice', 'choice', 'choice', 'choice' ] );
check( 'the three choices of the entrance offer the same five words, none first, and the picture of a section, the header and the way back to the top each offer none and one word, the curtain none and four, none first and the start',
	array_keys( $page['image']['options'] ) === [ 'none', 'fade', 'rise', 'slide', 'unfold' ] && $page['column']['options'] === $page['image']['options'] && $page['title']['options'] === $page['image']['options']
	&& array_keys( $page['drift']['options'] ) === [ 'none', 'drift' ] && $page['drift']['value'] === 'none' && array_keys( $page['header']['options'] ) === [ 'none', 'shrink' ] && $page['header']['value'] === 'none'
	&& array_keys( $page['top']['options'] ) === [ 'none', 'button' ] && $page['top']['value'] === 'none' && array_keys( $page['preload']['options'] ) === [ 'none', 'veil', 'pulse', 'sweep', 'dots' ] && $page['preload']['value'] === 'none' );
check( 'the start of a choice is one of its words, and the start of a number lies within its bounds, on its step',
	array_filter( $page, static fn( array $token ): bool => $token['kind'] === 'choice' && array_key_exists( $token['value'], $token['options'] ) === false ) === []
	&& array_filter( $page, static fn( array $token ): bool => $token['kind'] === 'number' && ( $token['min'] >= $token['max'] || $token['step'] <= 0 || (float) $token['value'] < $token['min'] || (float) $token['value'] > $token['max']
		|| abs( fmod( (float) $token['value'] - $token['min'], $token['step'] ) ) > 1e-9 ) ) === [] );
$labels = array_merge( array_column( $page, 'label' ), ...array_values( array_column( array_filter( $page, static fn( array $token ): bool => isset( $token['options'] ) ), 'options' ) ) );
// The word pulse is named Logo in both languages
$same = array_column( [ $page['preload']['options']['pulse'] ], 'de_DE' );
check( 'every token and every word has a label in both languages, and the two differ, but for the one that names the same thing in both', $labels !== [] && array_filter( $labels, static fn( mixed $label ): bool => is_array( $label ) === false || ( $label['de_DE'] ?? '' ) === '' || ( $label['en_US'] ?? '' ) === '' || ( $label['de_DE'] === $label['en_US'] && in_array( $label['de_DE'], $same, true ) === false ) ) === [] );

check( 'the picture of a section and the header carry one hint, the same in both, in both languages: their value shows only as the preview scrolls; no other token has one',
	array_keys( array_filter( $page, static fn( array $token ): bool => array_key_exists( 'hint', $token ) ) ) === [ 'drift', 'header' ] && $page['drift']['hint'] === $page['header']['hint']
	&& $page['drift']['hint'] === [ 'de_DE' => 'Zeigt sich beim Rollen der Vorschau', 'en_US' => 'Shows as the preview scrolls' ] );

// A project with the feature on and one with it off
$boot = static function( string $name, bool $on ) use ( $root ): array {

	$appData = ninoSandbox( $name );
	$appData['./nino/filesystem/path'] = $root;
	\Nino\Features::activate( $appData, 'basis' );

	if( $on === true )
		\Nino\Features::activate( $appData, 'reveal' );

	$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
	\Nino\Features::registerPage( $appData );
	\Nino\Features::registerAssets( $appData );
	return $appData;
};
$on = $boot( 'reveal-on', true );

$off = $boot( 'reveal-off', false );
ninoWarnings();

$styles = \Nino\Modules\Assets::stylesheet( $on, '/.cache/style.css' );
$stylesOff = \Nino\Modules\Assets::stylesheet( $off, '/.cache/style.css' );
$kernel = array_keys( \Nino\Components::PAGE );
check( 'with the feature on the page has the tokens of the manifest behind those of the kernel, as --page-reveal-<name>', array_keys( \Nino\Components::page( $on ) ) === [ ...$kernel, ...array_map( static fn( string $name ): string => '--page-reveal-'. $name, array_keys( $page ) ) ] );
check( 'the entries of the tokens are what the manifest says: kind, label and value', array_map( static fn( string $name ): array => array_intersect_key( \Nino\Components::page( $on )['--page-reveal-'. $name], [ 'kind' => 1, 'label' => 1, 'value' => 1 ] ), array_keys( $page ) )
	=== array_map( static fn( array $token ): array => array_intersect_key( $token, [ 'kind' => 1, 'label' => 1, 'value' => 1 ] ), array_values( $page ) ) );
check( 'the hints of the manifest are in the entries of the page, and the tokens without one have no key hint', array_map( static fn( string $name ): mixed => \Nino\Components::page( $on )['--page-reveal-'. $name]['hint'] ?? null, array_keys( $page ) )
	=== array_map( static fn( array $token ): mixed => $token['hint'] ?? null, array_values( $page ) ) && array_key_exists( 'hint', \Nino\Components::page( $on )['--page-reveal-image'] ) === false );
check( 'with the feature on the style bundle gives each token its value without a theme: one line in the rule of the page, written by the kernel',
	array_filter( $page, static fn( array $token, string $name ): bool => preg_match( '/--page-reveal-'. $name. ': '. preg_quote( $token['value'], '/' ). ';/', $styles ) !== 1, ARRAY_FILTER_USE_BOTH ) === [] );
check( 'the stylesheet of the feature and its script are in the bundles, once each', count( array_keys( $on['/nino/html/assets']['/.cache/style.css'] ?? [], $manifest['assets'][0], true ) ) === 1
	&& count( array_keys( $on['/nino/html/assets']['/.cache/script.js'] ?? [], $manifest['assets'][1], true ) ) === 1 && str_contains( $styles, '.reveal-item' ) === true );
check( 'with the feature off there is no stylesheet, no script and no value of it: the page is the page of the kernel, and the bundle holds nothing of the feature',
	\Nino\Components::page( $off ) === \Nino\Components::PAGE && in_array( $manifest['assets'][0], $off['/nino/html/assets']['/.cache/style.css'] ?? [], true ) === false && in_array( $manifest['assets'][1], $off['/nino/html/assets']['/.cache/script.js'] ?? [], true ) === false
	&& str_contains( $stylesOff, '.reveal-item' ) === false && str_contains( $stylesOff, '--page-reveal-' ) === false );

// The stylesheet, read by braces: a rule is what stands before a { and between it and its }. It knows the classes the script sets and no other, so that an element the script
// did not mark is never touched, and it is what hides: the script is the only one that marks
$sheet = (string) file_get_contents( $dir. '/assets/reveal.css' );
$rules = [];
$readRules = static function( string $css, string $in ) use ( &$readRules, &$rules ): void {
	$css = (string) preg_replace( '~/\*.*?\*/~s', '', $css );
	$at = 0;
	while( preg_match( '/\G\s*([^{}]+)\{/A', $css, $head, 0, $at ) === 1 ) {
		$depth = 1;
		$from = $at + strlen( $head[0] );
		$to = $from;
		for( ; $to < strlen( $css ) && $depth > 0; $to++ )
			$depth += $css[$to] === '{' ? 1 : ( $css[$to] === '}' ? -1 : 0 );
		$inner = substr( $css, $from, $to - $from - 1 );
		$selector = trim( $head[1] );
		if( str_starts_with( $selector, '@media' ) === true )
			$readRules( $inner, trim( $in. ' '. trim( substr( $selector, 6 ) ) ) );
		elseif( str_starts_with( $selector, '@supports' ) === true )
			$readRules( $inner, trim( $in. ' supports '. trim( substr( $selector, 9 ) ) ) );
		else
			$rules[] = [ $in, $selector, $inner ];
		$at = $to;
	}
};
$readRules( $sheet, '' );
$styled = array_values( array_filter( $rules, static fn( array $rule ): bool => str_starts_with( $rule[1], '@' ) === false ) );
$classes = [ 'reveal-item', 'reveal-image', 'reveal-column', 'reveal-title', 'reveal-in', 'reveal-now', 'reveal-top', 'reveal-next', 'reveal-play', 'reveal-loaded' ];
$ruleOf = static function( string $selector, string $in = '' ) use ( $styled ): string {
	foreach( $styled as $rule )
		if( $rule[0] === $in && $rule[1] === $selector )
			return $rule[2];
	return '';
};
// The picture of a section drifts and a header that stays at the top shrinks, which names the classes of Basis that draw them. Those, the img inside, a preview and the rule of over are the only selectors besides
// the classes of the feature, and Basis has each class. The rule of over is the rule of Basis with one more class: it is read from there
$basisCss = (string) file_get_contents( dirname( __DIR__, 2 ). '/Basis/groups/section/part/part.css' );
$basisHeader = (string) file_get_contents( dirname( __DIR__, 2 ). '/Basis/groups/header/part/part.css' );
$ownRules = $rules;
$rules = [];
$readRules( $basisHeader, '' );
$basisRules = $rules;
$rules = [];
$readRules( $basisCss, '' );
$basisSectionRules = $rules;
$rules = $ownRules;
$overBasis = array_values( array_filter( $basisRules, static fn( array $rule ): bool => str_contains( $rule[1], 'header-wrap--over' ) === true && str_contains( $rule[2], 'animation-timeline' ) === true ) );
$overSelector = '.header-wrap'. ( $overBasis[0][1] ?? '' );
$stick = '.header-wrap--sticky:not( :has( [open] ) )';
// The arrow of reveal-next reaches Basis in four ways, each named from the rule of Basis it follows: the room of the section (both rules name the arrow as a child, so a section without one is never touched), the light scheme
// of the row on a bright veil, the preview, and the anchor of Basis under a header over the picture
$room = [ '.section-wrap:has( > .reveal-next )', '.section-wrap--height-100:has( > .reveal-next )' ];
$staticOver = array_values( array_filter( $basisRules, static fn( array $rule ): bool => str_contains( $rule[1], 'header-wrap--over' ) === true && str_contains( $rule[2], 'anchor-name:' ) === true ) );
$brightRow = array_values( array_filter( $basisSectionRules, static fn( array $rule ): bool => $rule[1] === '.section-wrap--veil-bright > .section-wrap-image ~ .section-row' && str_contains( $rule[2], 'color-scheme: light' ) === true ) );
$veilSelector = '.section-wrap--veil-bright > .section-wrap-image ~ .reveal-next';
$previewSelector = '[data-nino-preview] .reveal-next[hidden]';
$anchorSelector = ( $staticOver[0][1] ?? '' ). ' > .reveal-next';
$curtain = 'html::before, html::after';
$curtainEnd = '.reveal-loaded::before, .reveal-loaded::after';
$ground = 'html::before';
$mark = 'html::after';
$foreign = [ ...$room, $curtain, $curtainEnd, $ground, $mark, '.reveal-loaded::before', '.reveal-loaded::after', $veilSelector, $previewSelector, $anchorSelector, '.section-wrap', '.section-wrap:not( .section-wrap--look-window ) > .section-wrap-image > img', '[data-nino-preview]', $stick, $stick. ' > :not( .header-wrap-image )', $stick. ' .header-logo', $stick. ' > *', $overSelector ];
$selectors = static fn( string $head ): array => array_map( 'trim', (array) preg_split( '/,(?![^(]*\))/', $head ) );
check( 'every selector of the stylesheet is made of the classes of the feature, or is one of those that reach the picture of a section or the header, and nothing else, and Basis has the classes of those',
	$styled !== [] && count( $overBasis ) === 1 && array_filter( $styled, static fn( array $rule ): bool => array_filter( $selectors( $rule[1] ), static fn( string $one ): bool => preg_match( '/^(\.reveal-[a-z]+)+$/', $one ) !== 1 && in_array( $one, $foreign, true ) === false ) !== [] ) === []
	&& array_filter( [ 'section-wrap', 'section-wrap--look-window', 'section-wrap-image' ], static fn( string $class ): bool => preg_match( '/\.'. $class. '(?![\w-])/', $basisCss ) !== 1 ) === []
	&& array_filter( [ 'header-wrap', 'header-wrap--sticky', 'header-wrap--over', 'header-wrap-image' ], static fn( string $class ): bool => preg_match( '/\.'. $class. '(?![\w-])/', $basisHeader ) !== 1 ) === [] && preg_match( '/\.header-logo(?![\w-])/', $basisHeader ) === 1 );
check( 'there is a rule for each class the script sets, and the classes the stylesheet uses are those', array_filter( $classes, static fn( string $class ): bool => preg_grep( '/\.'. $class. '(?![\w-])/', array_column( $styled, 1 ) ) === [] ) === []
	&& array_diff( array_unique( (array) preg_match_all( '/\.(reveal-[a-z]+)/', implode( ' ', array_column( $styled, 1 ) ), $used ) === false ? [] : $used[1] ), $classes ) === [] );
$declared = static function( string $body ): array {
	$found = [];
	foreach( explode( ';', $body ) as $line )
		if( str_contains( $line, ':' ) === true )
			$found[trim( substr( $line, 0, (int) strpos( $line, ':' ) ) )] = (string) preg_replace( '/\s+/', '', substr( $line, (int) strpos( $line, ':' ) + 1 ) );
	return $found;
};
$item = $declared( $ruleOf( '.reveal-item' ) );
$shown = $declared( $ruleOf( '.reveal-item.reveal-in' ) );
check( 'a marked element stands paused until it has reveal-in, and with it the animation runs', ( $item['animation-play-state'] ?? '' ) === 'paused' && ( $shown['animation-play-state'] ?? '' ) === 'running' );
check( 'the class that shows an element at once takes the animation away', preg_match( '/(^|[\s;])animation:\s*none/', $ruleOf( '.reveal-item.reveal-now' ) ) === 1 );
// The button of reveal-top is the one thing of the page the stylesheet may hide, and only for print: on a screen the script hides it with the attribute hidden, which the kernel's stylesheet answers. The veil of
// reveal-preload is a pseudo-element of the root that no page has: it is invisible in its own rule (opacity 0) and shows by its keyframes alone
$hiding = static fn( array $rule ): bool => array_intersect( array_keys( $declared( $rule[2] ) ), [ 'opacity', 'visibility', 'display', 'content-visibility', 'clip-path' ] ) !== [];
check( 'no rule but the keyframes hides anything: none sets opacity, visibility, display, content-visibility or clip-path, so the paused animation is all that hides a marked element, the one rule that hides the button of reveal-top is a rule of print for that class alone, and the one that is invisible of itself is the veil, by opacity and nothing else',
	array_filter( $styled, static fn( array $rule ): bool => $hiding( $rule ) === true && ( $rule[1] !== '.reveal-top' || $rule[0] !== 'print' ) && $rule[1] !== $previewSelector
		&& ( $rule[1] !== $curtain || array_values( array_intersect( array_keys( $declared( $rule[2] ) ), [ 'opacity', 'visibility', 'display', 'content-visibility', 'clip-path' ] ) ) !== [ 'opacity' ] ) ) === [] && count( array_filter( $styled, $hiding ) ) === 3 );
check( 'the duration reads the pace and the motion of the page, and the delay reads the stagger of the page and the place of the column in its row',
	str_contains( $item['animation-duration'] ?? '', 'var(--page-reveal-pace)' ) === true && str_contains( $item['animation-duration'] ?? '', 'var(--page-motion)' ) === true
	&& str_contains( $item['animation-delay'] ?? '', 'var(--page-reveal-stagger)' ) === true && str_contains( $item['animation-delay'] ?? '', 'var(--reveal-step' ) === true && str_contains( $item['animation-delay'] ?? '', 'var(--page-motion)' ) === true );
check( 'what the visitor prints is not moved: a rule of the media print takes the animation of a marked element away', preg_match( '/(^|[\s;])animation:\s*none/', $ruleOf( '.reveal-item', 'print' ) ) === 1 );
check( 'each kind takes the name of its animation from the token of the page of its kind', array_filter( [ 'image', 'column', 'title' ], static fn( string $name ): bool => str_contains( $ruleOf( '.reveal-'. $name ), 'var(--page-reveal-'. $name. ')' ) === false && str_contains( $ruleOf( '.reveal-'. $name ), 'var( --page-reveal-'. $name. ' )' ) === false ) === [] );
$keyframes = array_map( static fn( array $rule ): string => trim( substr( $rule[1], strlen( '@keyframes' ) ) ), array_filter( $rules, static fn( array $rule ): bool => str_starts_with( $rule[1], '@keyframes' ) === true ) );
// The word of a choice the stylesheet reads as the name of an animation is the name of one; reveal-top is read by the script, which makes the button, so its word is no name of an animation
$read = array_filter( array_keys( $page ), static fn( string $name ): bool => $page[$name]['kind'] === 'choice' && str_contains( $sheet, 'var(--page-reveal-'. $name. ')' ) === true );
$animationWords = array_unique( array_merge( ...array_map( static fn( string $name ): array => array_keys( $page[$name]['options'] ), $read ) ) );
check( 'every word of the choices the stylesheet reads but none is the name of an animation of the stylesheet, and none is not one; the choices it does not read are the one of the button alone, and its word is no animation',
	array_diff( $animationWords, [ 'none' ], $keyframes ) === [] && in_array( 'none', $keyframes, true ) === false && array_values( array_diff( array_keys( $page ), $read, [ 'pace', 'stagger' ] ) ) === [ 'top' ]
	&& array_diff( array_keys( $page['top']['options'] ), [ 'none' ], $keyframes ) === array_diff( array_keys( $page['top']['options'] ), [ 'none' ] ) );

// The picture of a section: it moves slower than the page only where a browser has the timelines, on a screen, off a window, and by an amount that is nothing for less motion, a preview and a theme that stopped motion
$bare = static fn( string $css ): string => (string) preg_replace( '/\s+/', '', $css );
$headed = static fn( array $rule ): bool => str_contains( $rule[1], 'header-wrap' ) === true && $rule[1] !== $anchorSelector;
$timed = array_values( array_filter( $styled, static fn( array $rule ): bool => preg_match( '/(animation|view)-timeline/', $rule[2] ) === 1 && $headed( $rule ) === false ) );
check( 'a rule gives a timeline only on a screen and only where the browser has timelines: both wrap every such rule, so print and a browser without them show a plain picture',
	count( $timed ) === 2 && array_filter( $timed, static fn( array $rule ): bool => str_starts_with( $rule[0], 'screen' ) === false || preg_match( '/^screen supports \(\s*animation-timeline\s*:\s*[a-z-]+\(\)\s*\)$/', $rule[0] ) !== 1 ) === [] );
$picture = array_values( array_filter( $timed, static fn( array $rule ): bool => str_contains( $rule[1], '> img' ) === true ) );
$section = array_values( array_filter( $timed, static fn( array $rule ): bool => str_contains( $rule[1], '> img' ) === false ) );
$picked = $declared( $picture[0][2] ?? '' );
// With the token at none nothing of the page may change: a rule that reaches a foreign element declares the timelines and the animation and nothing that paints or lays out (custom properties paint nothing)
$quiet = [ 'view-timeline', 'animation', 'animation-name', 'animation-timeline', 'animation-range', 'animation-timing-function' ];
check( 'a rule of the stylesheet that reaches an element of Basis declares only timelines and the animation, and the rule of the section declares its timeline and nothing else, so a page with none looks as it did',
	array_filter( $styled, static fn( array $rule ): bool => preg_match( '/^(\.reveal-[a-z]+)+$/', $rule[1] ) !== 1 && in_array( $rule[1], [ ...$room, $veilSelector, $previewSelector, $anchorSelector, $curtain, $curtainEnd, $ground, $mark ], true ) === false
		&& array_filter( array_keys( $declared( $rule[2] ) ), static fn( string $property ): bool => in_array( $property, $quiet, true ) === false && str_starts_with( $property, '--' ) === false ) !== [] ) === []
	&& array_keys( $declared( $section[0][2] ?? '' ) ) === [ 'view-timeline' ] );
$named = (string) preg_replace( '/^.*view-timeline:(--[\w-]+).*$/s', '$1', $bare( $section[0][2] ?? '' ) );
check( 'the picture takes the timeline the section names, not view() of its own, the name of its animation is the token as a longhand after the shorthand, and a window section is left out',
	count( $picture ) === 1 && count( $section ) === 1 && $section[0][1] === '.section-wrap' && ( $picked['animation-timeline'] ?? '' ) === $named && str_starts_with( $named, '--' ) === true
	&& ( $picked['animation-name'] ?? '' ) === 'var(--page-reveal-drift)' && str_contains( $picked['animation'] ?? '', 'var(' ) === false
	&& array_keys( $picked ) === [ 'animation', 'animation-name', 'animation-timeline' ] && str_contains( $picture[0][1], ':not( .section-wrap--look-window )' ) === true );
$drift = '';
foreach( $rules as $rule )
	if( $rule[1] === '@keyframes drift' )
		$drift = $rule[2];
preg_match_all( '/([^{}]+)\{([^}]*)\}/', $drift, $frames, PREG_SET_ORDER );
$moves = [];
foreach( $frames as $frame )
	foreach( $declared( $frame[2] ) as $property => $value )
		$moves[$property][] = $value;
$factor = 'var(--reveal-on,sign(var(--page-motion)))';
check( 'the keyframes of drift move the height and the translation of the picture and nothing else, and every amount is multiplied by a factor that is 0 for less motion and for motion at 0s (sign of the motion of the page), and is the value of a preview if there is one',
	array_keys( $moves ) === [ 'height', 'translate' ] && array_filter( array_merge( ...array_values( $moves ) ), static fn( string $value ): bool => str_ends_with( $value, '*'. $factor. ')' ) === false ) === [] );
$extra = (float) preg_replace( '/^calc\(100%\+([\d.]+)%\*.*$/', '$1', $moves['height'][0] ?? '' );
$shift = preg_match( '/^0calc\(-100%\*(\d+)\/(\d+)\*/', $moves['translate'][0] ?? '', $ratio ) === 1 ? (float) $ratio[1] / (float) $ratio[2] : -1.0;
check( 'the picture is taller than its box by an amount and starts shifted up by the same amount, so that no edge of the box is ever bare: the shift is the extra over the new height',
	$extra > 0 && count( $moves['height'] ?? [] ) === 1 && abs( $shift - $extra / ( 100 + $extra ) ) < 1e-9 );
check( 'a preview sets the factor to 0 and the kernel sets the motion of the page for less motion', $bare( $ruleOf( '[data-nino-preview]' ) ) === '--reveal-on:0;'
	&& preg_match( '/@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{[^}]*--page-motion:/', (string) file_get_contents( $root. '/_nino/Nino.css' ) ) === 1 );
check( 'with the feature on the bundle carries the drift of the picture and with it off the bundle has nothing of it', str_contains( $styles, '@keyframes drift' ) === true && str_contains( $styles, '--reveal-drift' ) === true
	&& str_contains( $stylesOff, 'drift' ) === false );

// The header: a header that stays at the top (sticky) shrinks by transforms alone, and only where the picture of a section may drift: on a screen, where the browser has the timelines, with no menu open
$headRules = array_values( array_filter( $styled, $headed ) );
$wrapsOf = static function( string $in ) use ( $bare ): array {
	$wraps = array_map( $bare, explode( ' supports ', $in ) );
	sort( $wraps );
	return $wraps;
};
$animated = array_values( array_filter( $headRules, static fn( array $rule ): bool => array_key_exists( 'animation-name', $declared( $rule[2] ) ) === true ) );
check( 'every rule of the header names its element with the class of a sticky header, so a header that is not sticky is never touched, and a rule that moves the children of the header leaves out its picture',
	count( $headRules ) === 4 && array_filter( $headRules, static fn( array $rule ): bool => array_filter( $selectors( $rule[1] ), static fn( string $one ): bool => str_contains( $one, '.header-wrap--sticky' ) === false ) !== [] ) === []
	&& array_filter( $animated, static fn( array $rule ): bool => array_filter( $selectors( $rule[1] ), static fn( string $one ): bool => str_contains( $one, $stick. ' > ' ) === true && str_contains( $one, $stick. ' > :not( .header-wrap-image )' ) === false ) !== [] ) === [] );
check( 'every selector of the rules of the header has the condition that no menu is open (an open menu makes the header fixed, and then nothing moves)',
	array_filter( $headRules, static fn( array $rule ): bool => array_filter( $selectors( $rule[1] ), static fn( string $one ): bool => str_contains( $one, ':not( :has( [open] ) )' ) === false ) !== [] ) === [] );
check( 'every rule that animates the header is wrapped by the media screen and by the support of the timelines, so print and a browser without them show a plain header',
	count( $animated ) === 2 && array_filter( $animated, static fn( array $rule ): bool => str_starts_with( $rule[0], 'screen' ) === false || str_contains( $bare( $rule[0] ), 'supports(animation-timeline:scroll())' ) === false ) === [] );
$general = array_values( array_filter( $animated, static fn( array $rule ): bool => str_contains( $rule[1], 'header-wrap--over' ) === false ) );
$over = array_values( array_filter( $animated, static fn( array $rule ): bool => str_contains( $rule[1], 'header-wrap--over' ) === true ) );
$basisOver = $declared( $overBasis[0][2] ?? '' );
check( 'the header, its children but the picture and its logo take the name of their animation from the token of the page as a longhand after the shorthand, with the timeline of the scroll and a range from the top',
	count( $general ) === 1 && in_array( $stick, $selectors( $general[0][1] ), true ) === true && in_array( $stick. ' .header-logo', $selectors( $general[0][1] ), true ) === true && in_array( $stick. ' > :not( .header-wrap-image )', $selectors( $general[0][1] ), true ) === true && ( $declared( $general[0][2] )['animation-name'] ?? '' ) === 'var(--page-reveal-header)' && str_contains( $declared( $general[0][2] )['animation'] ?? '', 'var(' ) === false
	&& array_keys( $declared( $general[0][2] ) ) === [ 'animation', 'animation-name', 'animation-timeline', 'animation-range' ] && ( $declared( $general[0][2] )['animation-timeline'] ?? '' ) === 'scroll()' && preg_match( '/^0[\d.]+rem$/', $declared( $general[0][2] )['animation-range'] ?? '' ) === 1 );
$overBody = $declared( $over[0][2] ?? '' );
$overBasisParts = preg_match( '/(?:^|;)\s*animation:\s*(\S+)\s+(\S+)/', $overBasis[0][2] ?? '', $parts ) === 1 ? [ $parts[1], $parts[2] ] : [];
check( 'with over the header has both animations in a list, over first, with the function and the range of Basis, in the rule of Basis with one more class and in the wrapping of Basis',
	count( $over ) === 1 && $over[0][1] === $overSelector && $wrapsOf( $over[0][0] ) === $wrapsOf( $overBasis[0][0] ) && count( $overBasisParts ) === 2
	&& ( $overBody['animation-name'] ?? '' ) === $overBasisParts[0]. ',var(--page-reveal-header)' && str_starts_with( $overBody['animation-timing-function'] ?? '', $overBasisParts[1]. ',' )
	&& str_starts_with( $overBody['animation-range'] ?? '', ( $basisOver['animation-range'] ?? '' ). ',' ) && ( $basisOver['animation-range'] ?? '' ) !== '' );
$shrink = '';
foreach( $rules as $rule )
	if( $rule[1] === '@keyframes shrink' )
		$shrink = $rule[2];
preg_match_all( '/([^{}]+)\{([^}]*)\}/', $shrink, $shrinks, PREG_SET_ORDER );
$shrunk = [];
foreach( $shrinks as $frame )
	foreach( $declared( $frame[2] ) as $property => $value )
		$shrunk[$property][] = $value;
check( 'the keyframes of shrink move the header by transforms alone (translate and scale: nothing that changes the layout, so nothing shifts), and every amount is multiplied by the factor that is 0 for less motion, motion at 0s and a preview',
	$shrunk !== [] && array_keys( $shrunk ) === [ 'translate', 'scale' ] && array_filter( array_merge( ...array_values( $shrunk ) ), static fn( string $value ): bool => str_ends_with( $value, '*'. $factor. ')' ) === false ) === [] );
check( 'with the feature on the bundle carries the shrink of the header and with it off the bundle has nothing of it', str_contains( $styles, '@keyframes shrink' ) === true && str_contains( $stylesOff, 'shrink' ) === false );

// A theme that sets the tokens of the feature: with the feature on its values are in the stylesheet of the theme, with it off they are left out and named, and the files of the theme
// still say them, so that the feature finds them when it is switched on
$words = static fn( string $de, string $en ): array => [ 'de_DE' => $de, 'en_US' => $en ];
$json = static fn( array $data ): string => json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
$themed = static function( string $name, bool $on ) use ( $root ): array {

	$appData = ninoSandbox( $name );
	$appData['./nino/filesystem/path'] = $root;

	foreach( [ 'basis', 'design', 'theme', ...( $on === true ? [ 'reveal' ] : [] ) ] as $key )
		\Nino\Features::activate( $appData, $key );

	$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
	\Nino\Features::registerPage( $appData );
	return $appData;
};
$files = [
	'theme.json' => $json( [ 'key' => 'probe', 'version' => '1.0.0', 'name' => $words( 'Probe', 'Probe' ), 'description' => $words( 'Ein Theme zum Prüfen.', 'A theme to test.' ), 'license' => 'MIT', 'brand' => [ 'color-1' => '#9a4b1d', 'mode' => 'dark', 'font-title' => 'system-serif', 'font-mono' => 'system-serif' ] ] ),
	'parts/page/part.json' => $json( [ 'contract' => 'kernel@^2.0', 'tokens' => [ 'reveal-image' => 'fade', 'reveal-pace' => '2.5' ] ] ),
];
$themeOn = \Nino\Modules\Theme\Compiler::compile( $themed( 'reveal-theme-on', true ), $files );
$themeOff = \Nino\Modules\Theme\Compiler::compile( $themed( 'reveal-theme-off', false ), $files );
$themeBack = \Nino\Modules\Theme\Compiler::compile( $themed( 'reveal-theme-back', true ), $files );
check( 'a theme that sets the tokens of the feature has them in its stylesheet while the feature is on, and nothing of the page is dropped', $themeOn['dropped'] === [] && str_contains( $themeOn['css'], '--page-reveal-image: fade;' ) === true && str_contains( $themeOn['css'], '--page-reveal-pace: 2.5;' ) === true );
check( 'with the feature off the build leaves the values out of the stylesheet and names them, and the same files build the same stylesheet once it is back on',
	str_contains( $themeOff['css'], 'reveal' ) === false && array_column( $themeOff['dropped'], 'token' ) === [ 'reveal-image', 'reveal-pace' ] && $themeBack['css'] === $themeOn['css'] );

// The button of reveal-top stands under what must cover it, is a target a finger can hit, is fixed to the window and takes its colours from the page and the brand: the layers are read from Basis (the open menu, which is a
// fixed header) and from Consent (the banner), the size from the rem of the rule
$button = $declared( $ruleOf( '.reveal-top' ) );
$layer = static fn( array $body ): int => (int) ( $body['z-index'] ?? 0 );
$menus = array_values( array_filter( $basisRules, static fn( array $rule ): bool => str_contains( $rule[1], '[open]' ) === true && ( $declared( $rule[2] )['position'] ?? '' ) === 'fixed' ) );
$banner = array_values( array_filter( ( static function( string $css ) use ( $readRules, &$rules ): array { $keep = $rules; $rules = []; $readRules( $css, '' ); $found = $rules; $rules = $keep; return $found; } )( (string) file_get_contents( dirname( __DIR__, 2 ). '/Consent/groups/consent/part/part.css' ) ),
	static fn( array $rule ): bool => $rule[1] === '.consent' ) );
check( 'the button stands under the open menu of the header and under the banner of Consent: its layer is a number below the layer of each, so neither is ever covered by it',
	$menus !== [] && $banner !== [] && preg_match( '/^\d+$/', $button['z-index'] ?? '' ) === 1 && $layer( $button ) > 0 && $layer( $button ) < min( array_map( static fn( array $rule ): int => $layer( $declared( $rule[2] ) ), $menus ) ) && $layer( $button ) < $layer( $declared( $banner[0][2] ?? '' ) ) );
check( 'the button is fixed to the window and is a target of 44 px and more, by the rem of its width and its height', ( $button['position'] ?? '' ) === 'fixed'
	&& preg_match( '/^([\d.]+)rem$/', $button['width'] ?? '', $w ) === 1 && preg_match( '/^([\d.]+)rem$/', $button['height'] ?? '', $h ) === 1 && (float) $w[1] * 16 >= 44 && (float) $h[1] * 16 >= 44 );
check( 'the button takes its colours from the brand and its shape from the page: fill, line and icon are var( --brand-… ), and no colour is written out',
	preg_match( '/^var\(--brand-[a-z-]+\)$/', $button['background'] ?? '' ) === 1 && preg_match( '/^var\(--brand-[a-z-]+\)$/', $button['color'] ?? '' ) === 1 && str_contains( $button['border'] ?? '', 'var(--brand-' ) === true
	&& preg_match( '/#[0-9a-f]{3,8}\b|\b(?:rgb|hsl|oklch|oklab|lab|lch)a?\(|\b(?:white|black)\b/i', $ruleOf( '.reveal-top' ) ) !== 1 );

// The word of the button: one unit of text, the same keys in both languages, each with a word of its own, and the prefix of the key is published to the script while the feature is on
$unit = [ 'de_DE' => (array) include $dir. '/install/text/de_DE.php', 'en_US' => (array) include $dir. '/install/text/en_US.php' ];
check( 'the unit has the same keys in German and English, each with a word, and the two words differ', array_keys( $unit['de_DE'] ) === array_keys( $unit['en_US'] ) && $unit['de_DE'] !== []
	&& array_filter( $unit['de_DE'], static fn( string $word, string $key ): bool => $word === '' || $unit['en_US'][$key] === '' || $unit['en_US'][$key] === $word, ARRAY_FILTER_USE_BOTH ) === [] );
// A key the unit brings is read by the script (through Nino.content) or by a template (at the request): only the first kind is published
preg_match_all( "~getText\( '([^']+)'~", (string) file_get_contents( $dir. '/assets/reveal.js' ), $read );
$prefixes = array_map( static fn( string $key ): string => (string) preg_replace( '~^(.*/)[^/]+$~', '$1', $key ), $read[1] );
check( 'the page publishes the prefix of each key the script reads while the feature is on, and with it off the page publishes none of them',
	$prefixes !== [] && array_filter( $read[1], static fn( string $key ): bool => isset( $unit['en_US']['[['. $key. ']]'] ) === false ) === [] &&
	array_diff( $prefixes, (array) ( $on['./nino/jstext/keys'] ?? [] ) ) === [] && array_intersect( $prefixes, (array) ( $off['./nino/jstext/keys'] ?? [] ) ) === [] );

// The arrow of reveal-next: a component of the feature that stands in a section, once, and is drawn hidden: the renderer does not know the section after it, so the script gives it its address and shows it
$notes = [];
$inSection = \Nino\Components::offer( $on, [ 'section-wrap' ], [] );
check( 'with the feature on the arrow is offered in a section, once there, and in no other place; with it off it is offered nowhere', ( $inSection['reveal-next'] ?? null ) === true
	&& ( \Nino\Components::offer( $on, [ 'section-wrap' ], \Nino\Markup::parse( '[reveal-next /]', \Nino\Components::containers( $on ), $notes ) )['reveal-next'] ?? null ) === 'once'
	&& in_array( 'reveal-next', \Nino\Components::allowed( $on, 'section-col' ), true ) === false && in_array( 'reveal-next', \Nino\Components::allowed( $on, '' ), true ) === false
	&& array_key_exists( 'reveal-next', \Nino\Components::offer( $off, [ 'section-wrap' ], [] ) ) === false );
$drawn = \Nino\Html::renderSource( $on, '[section-wrap][reveal-next][/section-wrap]', \Nino\Html::context( $on ) );
$names = array_column( $unit, '[[/feature/reveal/next/label]]' );
preg_match( '~<a class="([^"]*)"([^>]*)>~', $drawn, $anchor );
check( 'the template draws a link of the class the stylesheet knows, hidden, with no address yet and a name of its own that is the word the unit brings, and its icon is for the eye alone',
	$anchor !== [] && preg_match( '/(^|\s)reveal-next(\s|$)/', $anchor[1] ) === 1 && preg_match( '/\shidden(\s|$)/', ' '. $anchor[2] ) === 1 && str_contains( $anchor[2], 'href' ) === false && str_contains( $anchor[2], 'tabindex' ) === false
	&& count( $names ) === 2 && array_filter( $names, static fn( string $name ): bool => $name === '' ) === [] && array_filter( $names, static fn( string $name ): bool => str_contains( $drawn, 'aria-label="'. $name. '"' ) === true ) !== []
	&& str_contains( $drawn, '[[' ) === false && str_contains( $drawn, 'aria-hidden="true"' ) === true );
$partCss = (string) file_get_contents( $dir. '/groups/reveal/part/part.css' );
check( 'the group of the arrow has its part, which keeps the rule of mixing of the kernel, and its demo, and the feature names the component', \Nino\Components::partProblems( $partCss, [ 'reveal-next' ] ) === []
	&& is_file( $dir. '/groups/reveal/demo.tpl' ) === true && in_array( 'reveal-next', \Nino\Features::componentNames( $dir ), true ) === true );
// The arrow stands still where nothing may move: its centring is a translation of its own and the hop a transform, so they add; the hop needs the factor of the drift (0 for less motion, motion at 0s and a preview) and a screen
$rules = [];
$readRules( $partCss, '' );
$partStyled = array_values( array_filter( $rules, static fn( array $rule ): bool => str_starts_with( $rule[1], '@' ) === false ) );
$rules = $ownRules;
$partRule = static function( string $selector, string $in = '' ) use ( $partStyled, $declared ): array {
	foreach( $partStyled as $rule )
		if( $rule[0] === $in && $rule[1] === $selector )
			return $declared( $rule[2] );
	return [];
};
$hopRule = array_values( array_filter( $styled, static fn( array $rule ): bool => $rule[1] === '.reveal-next' && array_key_exists( 'animation-duration', $declared( $rule[2] ) ) === true ) );
$hopKeys = '';
foreach( $rules as $rule )
	if( $rule[1] === '@keyframes reveal-next' )
		$hopKeys = $rule[2];
check( 'the arrow hops by a transform alone, the centring is a translation, so the arrow stays in the middle; the hop runs on a screen only and its duration is multiplied by the factor that is 0 for less motion, motion at 0s and a preview',
	count( $hopRule ) === 1 && $hopRule[0][0] === 'screen' && str_ends_with( $declared( $hopRule[0][2] )['animation-duration'] ?? '', '*'. $factor. ')' ) === true
	&& array_keys( $declared( preg_replace( '/^[^{]*\{|\}\s*$/', '', $hopKeys ) ) ) === [ 'transform' ] && array_key_exists( 'translate', $partRule( '.reveal-next' ) ) === true && array_key_exists( 'transform', $partRule( '.reveal-next' ) ) === false );
check( 'a hidden arrow is not displayed, though the rule of the link sets a display, and print draws no arrow', ( $partRule( '.reveal-next[hidden]' )['display'] ?? '' ) === 'none' && ( $partRule( '.reveal-next', 'print' )['display'] ?? '' ) === 'none' );
$roomRules = array_values( array_filter( $styled, static fn( array $rule ): bool => in_array( $rule[1], $room, true ) === true ) );
check( 'the room of the arrow under the content of a section is the padding of the section and nothing else, only where it has the arrow as a child; the rise of a section as high as the screen is the measure the kernel names for a bar at the top',
	count( $roomRules ) === 2 && array_filter( $roomRules, static fn( array $rule ): bool => array_diff( array_keys( $declared( $rule[2] ) ), [ 'padding-bottom', '--reveal-lift' ] ) !== [] ) === []
	&& str_contains( $ruleOf( $room[1] ), 'var(--page-scroll-pad)' ) === true && str_contains( (string) file_get_contents( $root. '/_nino/Nino.css' ), '--page-scroll-pad:' ) === true );
// The room and the place of the arrow are one measure: both read the rise, so that the arrow never stands higher than the room it has under the content, nor the room smaller than the rise
check( 'the padding that makes room and the bottom of the arrow both read the rise of the section, and the arrow is hung at the foot and at the middle of the section',
	str_contains( $declared( $ruleOf( $room[0] ) )['padding-bottom'] ?? '', 'var(--reveal-lift)' ) === true && str_contains( $declared( $ruleOf( '.reveal-next' ) )['bottom'] ?? '', 'var(--reveal-lift' ) === true
	&& ( $partRule( '.reveal-next' )['position'] ?? '' ) === 'absolute' && ( $partRule( '.reveal-next' )['left'] ?? '' ) === '50%' );
check( 'the arrow takes the ink of its section as the row does, and on a bright veil the light scheme of the row of Basis, so that it is never the dark ink on the bright veil',
	count( $brightRow ) === 1 && count( array_filter( $styled, static fn( array $rule ): bool => $rule[1] === $veilSelector && $declared( $rule[2] ) === [ 'color-scheme' => 'light' ] ) ) === 1
	&& str_contains( $partRule( '.reveal-next' )['color'] ?? '', 'var(--brand-ink)' ) === true );
$previewRule = array_values( array_filter( $styled, static fn( array $rule ): bool => $rule[1] === $previewSelector ) );
check( 'in a preview a hidden arrow is displayed: the page of the preview may not run the script, and the editor has to see where the arrow is',
	count( $previewRule ) === 1 && ( $declared( $previewRule[0][2] )['display'] ?? 'none' ) !== 'none' && $declared( $previewRule[0][2] ) !== [] && count( $staticOver ) === 1 );
$anchorRule = array_values( array_filter( $styled, static fn( array $rule ): bool => $rule[1] === $anchorSelector ) );
check( 'under a header over the picture, where Basis makes the section static, the arrow is hung on the anchor Basis names, under the same support as Basis, so that it stays at the foot of the section',
	count( $anchorRule ) === 1 && str_contains( $declared( $anchorRule[0][2] )['bottom'] ?? '', 'anchor('. ( (string) preg_replace( '/^.*anchor-name:\s*(--[\w-]+).*$/s', '$1', $staticOver[0][2] ?? '' ) ). 'bottom)' ) === true
	&& str_contains( $declared( $anchorRule[0][2] )['bottom'] ?? '', 'var(--reveal-lift' ) === true && str_contains( $bare( $anchorRule[0][0] ), 'supports(anchor-name:' ) === true );

// The veil of reveal-preload: a pseudo-element of the root, fixed over the page, drawn from the first frame by CSS alone (the script runs after the first paint on a slow line, so it cannot set it in time). The rule is invisible of itself and
// the keyframes of the word cover the page, so that the word none draws nothing, and a load that never comes still shows the page: the length is read from the rule and held to a norm, not written out here
$curtainWrap = $bare( 'screen and ( scripting: enabled )' );
$curtainRule = array_values( array_filter( $styled, static fn( array $rule ): bool => $rule[1] === $curtain ) );
$curtainBody = $declared( $curtainRule[0][2] ?? '' );
$curtainEndRule = array_values( array_filter( $styled, static fn( array $rule ): bool => $rule[1] === $curtainEnd ) );
$endBody = $declared( $curtainEndRule[0][2] ?? '' );
$lengthOf = static fn( string $css ): float => preg_match( '/(?<![\w.-])([\d.]+)(m?s)(?![\w-])/', $css, $length ) === 1 ? (float) $length[1] * ( $length[2] === 'ms' ? .001 : 1 ) : INF;
$kept = $declared( $ruleOf( '[data-nino-preview]' ) );
$groundRule = array_values( array_filter( $styled, static fn( array $rule ): bool => $rule[1] === $ground ) );
$markRule = array_values( array_filter( $styled, static fn( array $rule ): bool => $rule[1] === $mark ) );
$groundBody = $declared( $groundRule[0][2] ?? '' );
$markBody = $declared( $markRule[0][2] ?? '' );
check( 'the veil is one rule for the root and its two pseudo-elements, one rule each for the ground and the sign, in the media of a screen with scripting, and every rule that reaches a ::before or ::after of the root is in the same media: print and a page that runs no script have none',
	count( $curtainRule ) === 1 && $bare( $curtainRule[0][0] ) === $curtainWrap && count( $curtainEndRule ) === 1 && $bare( $curtainEndRule[0][0] ) === $curtainWrap && count( $groundRule ) === 1 && count( $markRule ) === 1
	&& $bare( $groundRule[0][0] ) === $curtainWrap && $bare( $markRule[0][0] ) === $curtainWrap
	&& array_filter( $styled, static fn( array $rule ): bool => ( str_contains( $rule[1], '::before' ) === true || str_contains( $rule[1], '::after' ) === true ) && $bare( $rule[0] ) !== $curtainWrap ) === [] );
check( 'the veil is invisible of itself and takes its word from the token of the page, so that none draws nothing, and it never keeps a fill after its animation: what covers is the keyframes alone',
	( $curtainBody['opacity'] ?? '' ) === '0' && ( $curtainBody['animation-name'] ?? '' ) === 'var(--page-reveal-preload)' && array_key_exists( 'animation-fill-mode', $curtainBody ) === false && array_key_exists( 'animation', $curtainBody ) === false
	&& in_array( 'none', $keyframes, true ) === false && array_key_exists( 'animation-iteration-count', $curtainBody ) === false );
check( 'the veil is over the whole page, takes no click and takes its colour from the ground of the page: fixed, all four sides, a layer above the open menu, the viewer and the banner, and no colour is written out',
	( $curtainBody['position'] ?? '' ) === 'fixed' && ( $curtainBody['inset'] ?? '' ) === '0' && ( $curtainBody['pointer-events'] ?? '' ) === 'none' && ( $curtainBody['content'] ?? '' ) === '""'
	&& preg_match( '/^var\(--brand-ground\)$/', $groundBody['background'] ?? '' ) === 1 && preg_match( '/#[0-9a-f]{3,8}\b|\b(?:rgb|hsl|oklch|oklab|lab|lch)a?\(|\b(?:white|black)\b/i', ( $curtainRule[0][2] ?? '' ). ( $groundRule[0][2] ?? '' ). ( $markRule[0][2] ?? '' ) ) !== 1
	&& $layer( $curtainBody ) > max( $layer( $button ), $layer( $declared( $banner[0][2] ?? '' ) ), ...array_map( static fn( array $rule ): int => $layer( $declared( $rule[2] ) ), $menus ) ) );
// The length is one custom property of the rule: the animation reads it, and so does the rule that ends the veil at the load
$curtainTime = $curtainBody['--reveal-time'] ?? '';
// Nothing else may hold or shift the curtain: the rules of the veil declare exactly what they need, so that no play state, delay, direction, count, fill or extra animation can keep a page covered for good
$playBody = $declared( $ruleOf( '.reveal-play', $curtainRule[0][0] ) );
check( 'nothing holds or shifts the veil: its rules declare no more than the name, the length and the timing of one run, the sign takes the place, the layer and the passing of clicks from the shared rule alone, and the fade at the load adds nothing but its name, length and fill - no play state, delay, direction, count or shorthand, and the length is one number of seconds times the switch factor, with no other factor or term',
	array_keys( $curtainBody ) === [ 'content', 'position', 'inset', 'z-index', 'pointer-events', 'opacity', '--reveal-time', 'animation-name', 'animation-duration', 'animation-timing-function' ]
	&& array_keys( $endBody ) === [ 'animation-name', 'animation-duration', 'animation-fill-mode' ] && array_keys( $playBody ) === [ '--reveal-play' ] && array_diff( array_keys( $groundBody ), [ 'background', 'background-color' ] ) === []
	&& array_filter( array_keys( $markBody ), static fn( string $name ): bool => str_starts_with( $name, 'animation' ) === true || in_array( $name, [ 'content', 'position', 'inset', 'z-index', 'pointer-events', 'opacity' ], true ) === true ) === [] && ( $curtainBody['animation-timing-function'] ?? '' ) === 'linear'
	&& preg_match( '/^calc\(([\d.]+)s\*var\(--reveal-play,var\(--reveal-on,sign\(var\(--page-motion\)\)\)\)\)$/', $curtainTime, $timeParts ) === 1 && (float) $timeParts[1] > 0 && (float) $timeParts[1] <= 1.5 );
check( 'the veil lasts a moment: the length the rule gives is at most a second and a half, and the animation takes it, so that a page whose load never comes is bare after that',
	$lengthOf( $curtainTime ) > 0 && $lengthOf( $curtainTime ) <= 1.5 && ( $curtainBody['animation-duration'] ?? '' ) === 'var(--reveal-time)' && str_starts_with( $endBody['animation-duration'] ?? '', 'var(--reveal-time),' ) === true );
check( 'the length is multiplied by the factor that is 0 for less motion, motion at 0s and a preview, and that the script sets to 1 with reveal-play for the one run in the Theme lab; the preview sets the factor of the rule to 0',
	str_contains( $curtainTime, 'var(--page-motion)' ) === true && str_contains( $curtainTime, 'var(--reveal-on' ) === true && str_contains( $curtainTime, 'var(--reveal-play' ) === true && array_keys( $declared( $ruleOf( '.reveal-play', $curtainRule[0][0] ) ) ) === [ '--reveal-play' ]
	&& ( $declared( $ruleOf( '.reveal-play', $curtainRule[0][0] ) )['--reveal-play'] ?? '' ) === '1' && ( $kept['--reveal-on'] ?? '' ) === '0' );
// The keyframes of a word: they carry the covering (an opacity above 0), end bare, and hold nothing but opacity and the sizes of the layers of the sign. Frames of one time come in several blocks, so they are merged
$wordsOfVeil = array_values( array_diff( array_keys( $page['preload']['options'] ), [ 'none' ] ) );
$framesOf = static function( string $word ) use ( $rules, $selectors, $declared ): array {
	$covers = [];
	foreach( $rules as $rule )
		if( $rule[1] === '@keyframes '. $word ) {
			preg_match_all( '/([^{}]+)\{([^}]*)\}/', $rule[2], $coverFrames, PREG_SET_ORDER );
			foreach( $coverFrames as $frame )
				foreach( $selectors( $frame[1] ) as $at )
					$covers[$at] = array_merge( $covers[$at] ?? [], $declared( $frame[2] ) );
		}
	return $covers;
};
$endsOf = static fn( array $covers ): array => array_filter( array_keys( $covers ), static fn( string $at ): bool => in_array( $at, [ '100%', 'to' ], true ) === true );
$coverOk = static function( string $word ) use ( $framesOf, $endsOf ): bool {
	$covers = $framesOf( $word );
	return $covers !== [] && array_filter( $covers, static fn( array $body ): bool => array_diff( array_keys( $body ), [ 'opacity', 'background-size', 'scale' ] ) !== [] ) === [] && max( array_map( static fn( array $body ): float => (float) ( $body['opacity'] ?? 0 ), $covers ) ) > 0
		&& array_filter( $endsOf( $covers ), static fn( string $at ): bool => (float) ( $covers[$at]['opacity'] ?? 0 ) > 0 || isset( $covers[$at]['background-size'] ) === true || isset( $covers[$at]['scale'] ) === true ) === [];
};
check( 'every word of the veil is the name of an animation that covers and ends bare: its keyframes hold nothing but opacity, the pulse of the sign and its sizes, some frame has more than 0, and no frame at its end keeps the page covered or the sign drawn',
	count( $wordsOfVeil ) === 4 && array_filter( $wordsOfVeil, static fn( string $word ): bool => $coverOk( $word ) === false ) === [] );
// The sign is the layers of ::after, each of size 0 until the keyframes of a word give it one: a word that names no size (veil, and the animation of a theme) shows none, and the sizes of a frame are as many as the layers, so that they move
$layers = static function( string $list ): array {
	$found = [ '' ];
	$depth = 0;
	foreach( str_split( $list ) as $char ) {
		$depth += $char === '(' ? 1 : ( $char === ')' ? -1 : 0 );
		if( $char === ',' && $depth === 0 )
			$found[] = '';
		else
			$found[count( $found ) - 1] .= $char;
	}
	return array_map( 'trim', $found );
};
$layerCount = count( $layers( (string) ( $markBody['background-image'] ?? '' ) ) );
$sizesOf = static fn( string $word ): array => array_values( array_filter( array_column( $framesOf( $word ), 'background-size' ) ) );
$zero = static fn( string $size ): bool => preg_match( '/^(?:auto)?0(?:px)?(?:auto)?0?(?:px)?$/', $size ) === 1;
check( 'the sign draws nothing of itself: every layer of ::after has the size 0 in its rule, the rule has no animation of its own and the first layer is the picture of the logo that the script may set, none without it, so that pulse with no logo is the bare veil',
	$layerCount > 1 && count( $layers( $markBody['background-size'] ?? '' ) ) === $layerCount && array_filter( $layers( $markBody['background-size'] ?? '' ), static fn( string $size ): bool => $zero( $size ) === false ) === []
	&& array_filter( array_keys( $markBody ), static fn( string $name ): bool => str_starts_with( $name, 'animation' ) === true ) === [] && ( $layers( $markBody['background-image'] ?? '' )[0] ?? '' ) === 'var(--reveal-logo,none)'
	&& str_contains( $sheet, '--reveal-logo:' ) === false );
check( 'the word veil names no size, so it draws no sign, and every other word of the veil gives a size to some layer, in as many entries as there are layers in every frame',
	$sizesOf( 'veil' ) === [] && array_filter( array_diff( $wordsOfVeil, [ 'veil' ] ), static fn( string $word ): bool => $sizesOf( $word ) === [] || array_filter( $framesOf( $word ), static fn( array $body ): bool => isset( $body['background-size'] ) === true && count( $layers( $body['background-size'] ) ) !== $layerCount ) !== []
		|| array_filter( $sizesOf( $word ), static fn( string $list ): bool => array_filter( $layers( $list ), static fn( string $size ): bool => $zero( $size ) === false ) !== [] ) === [] ) === [] );
// The logo is contained in a box in the middle (the content box of ::after, a tenth of the width of the screen away from each side), so that a logo as wide as the screen is never cut; the line has the whole width
$origins = $layers( (string) ( $markBody['background-origin'] ?? '' ) );
$contained = array_filter( $wordsOfVeil, static fn( string $word ): bool => array_filter( $sizesOf( $word ), static fn( string $list ): bool => $layers( $list )[0] === 'contain' ) !== [] );
check( 'a logo cannot exceed its box: the sign has a box of its content in the middle, away from both sides by at least 5vw and less than half, the logo layer is laid out in that box and in every frame that gives it a size it is contained in it, never a length of its own, and a scale of a frame never grows the box beyond the screen',
	preg_match( '/^calc\(.+\)([\d.]+)vw$/', $markBody['padding'] ?? '', $side ) === 1 && (float) $side[1] >= 5 && (float) $side[1] < 50 && ( $markBody['box-sizing'] ?? '' ) === 'border-box' && ( $curtainBody['inset'] ?? '' ) === '0'
	&& count( $origins ) === $layerCount && ( $origins[0] ?? '' ) === 'content-box' && ( $origins[1] ?? '' ) === 'border-box' && $contained !== []
	&& array_filter( $wordsOfVeil, static fn( string $word ): bool => array_filter( $sizesOf( $word ), static fn( string $list ): bool => in_array( $layers( $list )[0], [ 'contain', '00' ], true ) === false ) !== [] ) === []
	// A pulse grows the box: at its largest it still stays within the screen
	&& array_filter( $wordsOfVeil, static fn( string $word ): bool => array_filter( $framesOf( $word ), static fn( array $body ): bool => isset( $body['scale'] ) === true && (float) $body['scale'] * ( 100 - 2 * (float) $side[1] ) > 100 ) !== [] ) === [] );
check( 'the sign takes its colour from the accent of the brand and no colour is written out: every layer that is no picture is a gradient of the accent token',
	array_filter( array_slice( $layers( (string) ( $markBody['background-image'] ?? '' ) ), 1 ), static fn( string $layer ): bool => str_contains( $layer, 'var(--brand-accent)' ) === false && str_contains( $layer, 'var(--reveal-dot)' ) === false ) === []
	&& str_contains( $markRule[0][2] ?? '', 'var(--brand-accent)' ) === true );
$outKeys = '';
foreach( $rules as $rule )
	if( $rule[1] === '@keyframes reveal-out' )
		$outKeys = $rule[2];
$outFrames = preg_match( '/^\s*to\s*\{([^}]*)\}\s*$/', $outKeys, $outFrame ) === 1 ? $declared( $outFrame[1] ) : [];
$outFills = array_map( 'trim', explode( ',', $endBody['animation-fill-mode'] ?? '' ) );
check( 'the load fades the veil out from what it shows at that moment: the animation of the end is added after the word of the token, its keyframes name no start, so that they begin where the veil is, and the veil itself takes no fill, only the fade does',
	array_keys( $outFrames ) === [ 'opacity' ] && (float) ( $outFrames['opacity'] ?? 1 ) === 0.0 && $bare( $endBody['animation-name'] ?? '' ) === 'var(--page-reveal-preload),reveal-out' && $outFills === [ 'none', 'forwards' ]
	&& $lengthOf( explode( ',', $endBody['animation-duration'] ?? '' )[1] ?? '' ) <= 1.5 );
check( 'the stylesheet has the class that ends the veil, which the script adds at the load, and the class the script adds in the Theme lab', preg_grep( '/\.reveal-loaded(?![\w-])/', array_column( $styled, 1 ) ) !== [] && preg_grep( '/^\.reveal-play$/', array_column( $styled, 1 ) ) !== [] );
check( 'with the feature on the bundle carries the veil and with it off the bundle has nothing of it', str_contains( $styles, '@keyframes veil' ) === true && str_contains( $stylesOff, '@keyframes veil' ) === false && str_contains( $stylesOff, 'reveal-out' ) === false );

// The sizes: the script and the stylesheet are part of every page of the site, so they have a ceiling that was measured. The ceilings hold the whole of the round that brings the way back to the top, the arrow
// below a section and the veil with its styles: the script was measured at 5.9 KB with the first of them and the stylesheet at 3.7 KB. The two ceilings cover the way back to the top, the arrow and the veil with the styles it gets next
check( 'the script stays within 8192 bytes and the stylesheet within 8192', filesize( $dir. '/assets/reveal.js' ) <= 8192 && filesize( $dir. '/assets/reveal.css' ) <= 8192 );

ninoDone( $on );

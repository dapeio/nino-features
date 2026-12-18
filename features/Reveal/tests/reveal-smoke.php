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
check( 'the feature names five tokens of the page, in this order, and their kinds are three choices and two numbers', array_keys( $page ) === [ 'image', 'column', 'title', 'pace', 'stagger' ]
	&& array_column( $page, 'kind' ) === [ 'choice', 'choice', 'choice', 'number', 'number' ] );
check( 'the three choices offer the same five words, none first', array_keys( $page['image']['options'] ) === [ 'none', 'fade', 'rise', 'slide', 'unfold' ] && $page['column']['options'] === $page['image']['options'] && $page['title']['options'] === $page['image']['options'] );
check( 'the start of a choice is one of its words, and the start of a number lies within its bounds, on its step',
	array_filter( $page, static fn( array $token ): bool => $token['kind'] === 'choice' && array_key_exists( $token['value'], $token['options'] ) === false ) === []
	&& array_filter( $page, static fn( array $token ): bool => $token['kind'] === 'number' && ( $token['min'] >= $token['max'] || $token['step'] <= 0 || (float) $token['value'] < $token['min'] || (float) $token['value'] > $token['max']
		|| abs( fmod( (float) $token['value'] - $token['min'], $token['step'] ) ) > 1e-9 ) ) === [] );
$labels = array_merge( array_column( $page, 'label' ), ...array_values( array_column( array_filter( $page, static fn( array $token ): bool => isset( $token['options'] ) ), 'options' ) ) );
check( 'every token and every word has a label in both languages, and the two differ', $labels !== [] && array_filter( $labels, static fn( mixed $label ): bool => is_array( $label ) === false || ( $label['de_DE'] ?? '' ) === '' || ( $label['en_US'] ?? '' ) === '' || $label['de_DE'] === $label['en_US'] ) === [] );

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
check( 'with the feature on the page has the five tokens behind those of the kernel, as --page-reveal-<name>', array_keys( \Nino\Components::page( $on ) ) === [ ...$kernel, ...array_map( static fn( string $name ): string => '--page-reveal-'. $name, array_keys( $page ) ) ] );
check( 'the entries of the tokens are what the manifest says: kind, label and value', array_map( static fn( string $name ): array => array_intersect_key( \Nino\Components::page( $on )['--page-reveal-'. $name], [ 'kind' => 1, 'label' => 1, 'value' => 1 ] ), array_keys( $page ) )
	=== array_map( static fn( array $token ): array => array_intersect_key( $token, [ 'kind' => 1, 'label' => 1, 'value' => 1 ] ), array_values( $page ) ) );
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
			$readRules( $inner, trim( substr( $selector, 6 ) ) );
		else
			$rules[] = [ $in, $selector, $inner ];
		$at = $to;
	}
};
$readRules( $sheet, '' );
$styled = array_values( array_filter( $rules, static fn( array $rule ): bool => str_starts_with( $rule[1], '@' ) === false ) );
$classes = [ 'reveal-item', 'reveal-image', 'reveal-column', 'reveal-title', 'reveal-in', 'reveal-now' ];
$ruleOf = static function( string $selector, string $in = '' ) use ( $styled ): string {
	foreach( $styled as $rule )
		if( $rule[0] === $in && $rule[1] === $selector )
			return $rule[2];
	return '';
};
check( 'every selector of the stylesheet is made of the classes of the feature and nothing else', $styled !== [] && array_filter( $styled, static fn( array $rule ): bool => preg_match( '/^(\.reveal-[a-z]+)+$/', $rule[1] ) !== 1 ) === [] );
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
check( 'no rule but the keyframes hides anything: none sets opacity, visibility, display, content-visibility or clip-path, so the paused animation is all that hides a marked element',
	array_filter( $styled, static fn( array $rule ): bool => array_intersect( array_keys( $declared( $rule[2] ) ), [ 'opacity', 'visibility', 'display', 'content-visibility', 'clip-path' ] ) !== [] ) === [] );
check( 'the duration reads the pace and the motion of the page, and the delay reads the stagger of the page and the place of the column in its row',
	str_contains( $item['animation-duration'] ?? '', 'var(--page-reveal-pace)' ) === true && str_contains( $item['animation-duration'] ?? '', 'var(--page-motion)' ) === true
	&& str_contains( $item['animation-delay'] ?? '', 'var(--page-reveal-stagger)' ) === true && str_contains( $item['animation-delay'] ?? '', 'var(--reveal-step' ) === true && str_contains( $item['animation-delay'] ?? '', 'var(--page-motion)' ) === true );
check( 'what the visitor prints is not moved: a rule of the media print takes the animation of a marked element away', preg_match( '/(^|[\s;])animation:\s*none/', $ruleOf( '.reveal-item', 'print' ) ) === 1 );
check( 'each kind takes the name of its animation from the token of the page of its kind', array_filter( [ 'image', 'column', 'title' ], static fn( string $name ): bool => str_contains( $ruleOf( '.reveal-'. $name ), 'var(--page-reveal-'. $name. ')' ) === false && str_contains( $ruleOf( '.reveal-'. $name ), 'var( --page-reveal-'. $name. ' )' ) === false ) === [] );
$keyframes = array_map( static fn( array $rule ): string => trim( substr( $rule[1], strlen( '@keyframes' ) ) ), array_filter( $rules, static fn( array $rule ): bool => str_starts_with( $rule[1], '@keyframes' ) === true ) );
check( 'every word of the choices but none is the name of an animation of the stylesheet, and none is not one', array_diff( array_keys( $page['image']['options'] ), [ 'none' ], $keyframes ) === [] && in_array( 'none', $keyframes, true ) === false );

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

// The sizes: the script and the stylesheet are part of every page of the site, so they have a ceiling that was measured
check( 'the script stays within 4096 bytes and the stylesheet within 2048', filesize( $dir. '/assets/reveal.js' ) <= 4096 && filesize( $dir. '/assets/reveal.css' ) <= 2048 );

ninoDone( $on );

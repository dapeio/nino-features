<?php
declare(strict_types=1);

// The test of the feature Slider: structure and behaviour, one pin each. php features/Slider/tests/slider-smoke.php
$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$dir = dirname( __DIR__ );
// The name of the region as the unit's own file holds it: what a page draws is compared with it
$regionName = ( require __DIR__. '/../install/text/de_DE.php' )['[[/feature/slider/region/name]]'];
$manifest = \Nino\Features::manifest( $dir );
check( 'the manifest validates and is written for this kernel: category ui, version 1.3.0, Basis required, no data, no setting and the one script', is_array( $manifest ) === true && $manifest['key'] === 'slider' && \Nino\Features::satisfies( (string) $manifest['nino'] ) === true
	&& isset( $manifest['components'] ) === false && $manifest['category'] === 'ui' && $manifest['version'] === '1.3.0' && $manifest['requires'] === [ 'basis' ] && $manifest['data'] === [] && $manifest['settings'] === []
	&& $manifest['assets'] === [ '/features/Slider/assets/slider.js' ] );

$appData = ninoSandbox( 'slider' );
$appData['./nino/filesystem/path'] = $root;
check( 'Basis and the feature are switched on', \Nino\Features::activate( $appData, 'basis' ) === true && \Nino\Features::activate( $appData, 'slider' ) === true );
$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
\Nino\Html::init( $appData );
\Nino\Features::registerComponents( $appData );
\Nino\Modules::callModules( $appData, 'init' );
\Nino\Features::registerParts( $appData );
// By reference: the page is drawn from the app data as it is when it is drawn. Every drawing is a request of its own, so the count of the request starts at nothing
$draw = static function( string $source ) use ( &$appData ): string {
	unset( $appData['./nino/components/count'] );
	return trim( \Nino\Html::renderSource( $appData, $source, [ 'template' => 'page-home' ] + \Nino\Html::context( $appData ) ) );
};
$ids = static fn( string $html ): array => preg_match_all( '/<div id="([^"]*)" class="slide"/', $html, $found ) === false ? [] : $found[1];
$ignored = ninoWarnings();

check( 'the folders are read without a reason', \Nino\Features::componentProblems( $appData, 'slider' ) === [] );
$schemas = \Nino\Components::components( $appData );
$slider = $schemas['slider'] ?? [];
$slide = $schemas['slide'] ?? [];
check( 'both components are in the group slider, labelled in both languages, with an icon of the table', ( $slider['group'] ?? '' ) === 'slider' && ( $slide['group'] ?? '' ) === 'slider'
	&& isset( $slider['label']['de_DE'], $slider['label']['en_US'], $slide['label']['de_DE'], $slide['label']['en_US'] ) === true
	&& in_array( $slider['icon'] ?? '', \Nino\Components::ICONS, true ) === true && in_array( $slide['icon'] ?? '', \Nino\Components::ICONS, true ) === true );
check( 'the two components have names that tell them apart in the tree of a page, in both languages: Slider and Folie, Slider and Slide', ( $slider['label']['de_DE'] ?? '' ) === 'Slider' && ( $slide['label']['de_DE'] ?? '' ) === 'Folie' && ( $slider['label']['en_US'] ?? '' ) === 'Slider' && ( $slide['label']['en_US'] ?? '' ) === 'Slide' );
check( 'every attribute of both has a label in both languages', array_filter( array_merge( $slider['attributes'] ?? [], $slide['attributes'] ?? [] ), static fn( array $a ): bool => isset( $a['label']['de_DE'], $a['label']['en_US'] ) === false ) === [] );
check( 'slider stands in the flow, offers slider and takes its children as nodes; slide stands in slider and offers the flow; slide has an id and slider has the seven attributes of the sheet',
	( $slider['in'] ?? [] ) === [ 'flow' ] && ( $slider['offers'] ?? [] ) === [ 'slider', 'loop' ] && ( $slider['children'] ?? '' ) === 'nodes' && array_keys( $slider['attributes'] ?? [] ) === [ 'id', 'show', 'gap', 'arrows', 'points', 'loop', 'label' ]
	&& ( $slide['in'] ?? [] ) === [ 'slider' ] && ( $slide['offers'] ?? [] ) === [ 'flow' ] && array_keys( $slide['attributes'] ?? [] ) === [ 'id' ] );
$attributes = $slider['attributes'] ?? [];
check( 'show is a choice of one to four that the editor makes for every width, gap a choice of nought to four, arrows and points are on and loop is off, and the label is a text',
	( $attributes['show']['type'] ?? '' ) === 'choice' && ( $attributes['show']['options'] ?? [] ) === [ '1', '2', '3', '4' ] && ( $attributes['show']['responsive'] ?? false ) === true && ( $attributes['show']['default'] ?? '' ) === '1'
	&& ( $attributes['gap']['options'] ?? [] ) === [ '0', '1', '2', '3', '4' ] && ( $attributes['gap']['default'] ?? '' ) === '2'
	&& ( $attributes['arrows']['type'] ?? '' ) === 'bool' && ( $attributes['arrows']['default'] ?? null ) === true && ( $attributes['points']['type'] ?? '' ) === 'bool' && ( $attributes['points']['default'] ?? null ) === true
	&& ( $attributes['loop']['type'] ?? '' ) === 'bool' && ( $attributes['loop']['default'] ?? null ) === false && ( $attributes['label']['type'] ?? '' ) === 'text' && ( $attributes['label']['default'] ?? null ) === '' );

$group = \Nino\Components::groups( $appData )['slider'] ?? [];
check( 'the group carries these four tokens and no other, of the kinds the sheet names',
	array_keys( $group['tokens'] ?? [] ) === [ 'slider.gap', 'slider.radius', 'slider.arrow-size', 'slider.point-size' ]
	&& array_column( $group['tokens'] ?? [], 'kind' ) === [ 'space', 'length', 'length', 'length' ]
	&& array_column( $group['tokens'] ?? [], 'token' ) === [ '--slider-gap', '--slider-radius', '--slider-arrow-size', '--slider-point-size' ] );
check( 'every token has a label in both languages', array_filter( $group['tokens'] ?? [], static fn( array $t ): bool => isset( $t['label']['de_DE'], $t['label']['en_US'] ) === false ) === [] );
$part = (string) file_get_contents( $dir. '/groups/slider/part/part.css' );
check( 'the standard part keeps the rule of mixing and is in the style bundle', ( $group['part'] ?? false ) === true && \Nino\Components::partProblems( $part, [ 'slider', 'slide' ] ) === []
	&& str_contains( \Nino\Modules\Assets::stylesheet( $appData, '/.cache/style.css' ), '.slider-track' ) === true );
check( 'no colour is written in the part: only the brand and the page give one', preg_match( '/#[0-9a-fA-F]{3,8}\b|\brgba?\(|\bhsla?\(/', $part ) === 0 );
check( 'a state is a class of the component: slider-point-is-current, and the part has no other', preg_match_all( '/\.(slider[a-z-]*-is-[a-z-]+)/', $part, $states ) > 0 && array_values( array_unique( $states[1] ) ) === [ 'slider-is-ready', 'slider-point-is-current' ] );
check( 'nothing moves unless the visitor has not asked for less: a transition and a smooth roll stand inside prefers-reduced-motion: no-preference',
	preg_match( '/\btransition\b|\bscroll-behavior\b|@keyframes|\banimation\b/', (string) preg_replace( '/@media \(prefers-reduced-motion: no-preference\) \{.*?\n\}/s', '', $part ) ) === 0
	&& preg_match( '/@media \(prefers-reduced-motion: no-preference\) \{[^}]*\.slider-track \{ scroll-behavior: smooth; \}/s', $part ) === 1 );
// The rules of the part as [ the condition they stand in, selector, declarations ], read by braces and not by words: a rule is what stands before a { and between it and its }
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
$readRules( $part, '' );
$declared = static function( string $in, string $selector ) use ( &$rules ): string {
	foreach( $rules as $rule )
		if( $rule[0] === $in && $rule[1] === $selector )
			return $rule[2];
	return '';
};
$track = $declared( '', '.slider-track' );
check( 'the row scrolls sideways and snaps: overflow-x auto, a mandatory snap on x, and every slide is a snap point at its start',
	str_contains( $track, 'overflow-x: auto' ) === true && str_contains( $track, 'scroll-snap-type: x mandatory' ) === true && str_contains( $declared( '', '.slide' ), 'scroll-snap-align: start' ) === true );
check( 'a slide takes its share of the row from the variable the classes of show set, and the gap between slides is the gap of the row',
	str_contains( $declared( '', '.slide' ), 'var(--slider-show)' ) === true && str_contains( $declared( '', '.slide' ), 'var(--slider-gap)' ) === true && str_contains( $track, 'gap: var(--slider-gap)' ) === true
	&& str_contains( $declared( '', '.slider--show-3' ), '--slider-show: 3' ) === true && str_contains( $declared( '(min-width: 768px)', '.slider--m-show-2' ), '--slider-show: 2' ) === true && str_contains( $declared( '(min-width: 1024px)', '.slider--l-show-4' ), '--slider-show: 4' ) === true );
check( 'the controls and the buttons and points of them stay hidden where the attribute hidden says so, whatever display the rule of the part gives them',
	str_contains( $declared( '', '.slider-controls[hidden], .slider-arrow[hidden], .slider-points[hidden]' ), 'display: none' ) === true );
check( 'the ring of the focus on the row lies inside it, which rolls and so cuts off what reaches out of it, and on a button or a point it lies outside; every ring is drawn in the ink of the ground',
	preg_match( '/outline: \d+px solid var\(--brand-ink\)/', $declared( '', '.slider-track:focus-visible' ) ) === 1 && preg_match( '/outline-offset: -\d+px/', $declared( '', '.slider-track:focus-visible' ) ) === 1
	&& preg_match( '/outline: \d+px solid var\(--brand-ink\)/', $declared( '', '.slider-arrow:focus-visible, .slider-point:focus-visible' ) ) === 1 && preg_match( '/outline-offset: \d+px/', $declared( '', '.slider-arrow:focus-visible, .slider-point:focus-visible' ) ) === 1 );
$ring = $declared( '', '.slider-point::before' );
$filled = $declared( '', '.slider-point.slider-point-is-current::before' );
check( 'the point of the place the row is at is not the colour of the others: the others are a ring over the ground, the current one is filled with the ink of the ground, and neither is made of the line or the accent of the brand, which are one colour on the brand ground',
	preg_match( '/(?:^|[\s;])border: (\d*\.?\d+)(?:px|rem|em) solid var\(--brand-ink\);/', $ring, $line ) === 1 && (float) $line[1] > 0 && str_contains( $ring, 'background: transparent' ) === true && str_contains( $filled, 'background: var(--brand-ink)' ) === true
	&& str_contains( $part, '--brand-line' ) === false && str_contains( $part, '--brand-accent' ) === false );
check( 'a button that is disabled looks it, and a button with the pointer over it changes: the disabled one is not fully opaque',
	preg_match( '/opacity: (0?\.\d+)\b/', $declared( '', '.slider-arrow:disabled' ), $opacity ) === 1 && (float) $opacity[1] < 1 && (float) $opacity[1] > 0 && str_contains( $declared( '', '.slider-arrow:hover:not( :disabled )' ), 'background: color-mix' ) === true );
check( 'the picture of a button is drawn in the ink of the ground, whatever colour the text around it has', str_contains( $declared( '', '.slider-arrow svg' ), 'color: var(--brand-ink)' ) === true );
$showOk = true;
$gapOk = true;
foreach( [ 1, 2, 3, 4 ] as $n )
	$showOk = $showOk && str_contains( $declared( '', '.slider--show-'. $n ), '--slider-show: '. $n. ';' ) === true && str_contains( $declared( '(min-width: 768px)', '.slider--m-show-'. $n ), '--slider-show: '. $n. ';' ) === true
		&& str_contains( $declared( '(min-width: 1024px)', '.slider--l-show-'. $n ), '--slider-show: '. $n. ';' ) === true;
foreach( [ 1, 3, 4 ] as $n )
	$gapOk = $gapOk && str_contains( $declared( '', '.slider--gap-'. $n ), '--slider-gap: var(--page-space-'. $n. ')' ) === true;
check( 'every choice of how many slides are in view has its class for each width, and every gap its class: nought is no gap, the others are the space of the page of the same number, and the default is the one of the root',
	$showOk === true && $gapOk === true && preg_match( '/^\s*--slider-gap: 0(?:\.0+)?(?:px|rem|em)?;\s*$/', $declared( '', '.slider--gap-0' ) ) === 1 && str_contains( $declared( '', ':root' ), '--slider-gap: var(--page-space-2)' ) === true && str_contains( $declared( '', ':root' ), '--slider-show: 1' ) === true
	&& $declared( '', '.slider--gap-2' ) === '' && $declared( '(min-width: 768px)', '.slider--m-show-5' ) === '' );
check( 'a tool offers a slider in a column and a slide only in a slider', in_array( 'slider', \Nino\Components::allowed( $appData, 'section-col' ), true ) === true && \Nino\Components::allowed( $appData, 'slider' ) === [ 'collection', 'slide' ]
	&& in_array( 'slide', \Nino\Components::allowed( $appData, 'section-col' ), true ) === false );

// The room of the controls: kept from the first frame where a script is going to run, in nothing else
$reserve = '.slider:not(.slider-is-ready):not(.slider--still) > .slider-controls';
$reserveDots = '.slider.slider--dots:not(.slider-is-ready):not(.slider--still) > .slider-controls';
check( 'where a script runs the controls keep their room from the first frame: shown but not visible, as high as a button, and as high as a point where there are no buttons, with the buttons out of the room',
	str_contains( $declared( '(scripting: enabled)', $reserve ), 'display: flex' ) === true && str_contains( $declared( '(scripting: enabled)', $reserve ), 'visibility: hidden' ) === true
	&& str_contains( $declared( '(scripting: enabled)', $reserve ), 'min-block-size: var(--slider-arrow-size)' ) === true
	&& preg_match( '/(?:^|[\s;])min-block-size: ([^;]+);/', $declared( '(scripting: enabled)', $reserveDots ), $dotsRoom ) === 1 && preg_match( '/(?:^|[\s;])block-size: ([^;]+);/', $declared( '', '.slider-point' ), $pointHeight ) === 1 && trim( $dotsRoom[1] ) === trim( $pointHeight[1] )
	&& str_contains( $declared( '(scripting: enabled)', $reserveDots. ' > .slider-arrow' ), 'display: none' ) === true );
check( 'the room is kept nowhere else: where no script runs, and for a slider that is still, the rules of the room stand in scripting: enabled alone, and a slider that is ready is left to the attribute hidden',
	$declared( '', $reserve ) === '' && $declared( '', $reserveDots ) === '' && str_contains( $reserve, ':not(.slider--still)' ) === true && str_contains( $reserve, ':not(.slider-is-ready)' ) === true
	&& substr_count( $part, 'visibility: hidden' ) === 1 && substr_count( $part, '@media (scripting: enabled)' ) === 1 );

// The markup: the row, then the controls, hidden
$html = $draw( '[slider show="1 m:2 l:3" gap="0" label="Our work"][slide][text text="a"][/slide][slide][text text="b"][/slide][/slider]' );
check( 'the slider is a region with a name and a role description, the row is a list that can take the focus, and each slide is an item of it',
	str_contains( $html, '<div class="slider slider--m-show-2 slider--l-show-3 slider--gap-0" role="region" aria-roledescription="' ) === true && str_contains( $html, '" aria-label="Our work" ' ) === true
	&& str_contains( $html, '<div class="slider-track" role="list" tabindex="0"><div id="slider-1-1" class="slide" role="listitem">' ) === true && substr_count( $html, 'role="listitem"' ) === 2 );
check( 'the controls come after the row and are hidden until the script shows them: two buttons of the type button, each with a name, the pictures from the component icon, and the place of the points',
	str_contains( $html, '</div><div class="slider-controls" hidden><button type="button" class="slider-arrow slider-arrow-previous" aria-label="' ) === true && str_contains( $html, '<button type="button" class="slider-arrow slider-arrow-next" aria-label="' ) === true
	&& substr_count( $html, '<span class="icon" aria-hidden="true"><svg ' ) === 2 && str_ends_with( $html, '<div class="slider-points"></div></div></div>' ) === true && substr_count( $html, '<button' ) === 2 && str_contains( $html, 'nino:' ) === false );
check( 'the script is told what the slider asked for - arrows, points, loop - and the words of a point, and nothing else is attribute data',
	preg_match( '/data-slider-arrows="1" data-slider-points="1" data-slider-loop="0" data-slider-point="[^"]*%d[^"]*%d[^"]*"/', $html ) === 1 && substr_count( $html, ' data-' ) === 4 );
$set = $draw( '[slider arrows="0" points="0" loop="1"][slide][/slide][/slider]' );
check( 'arrows, points and loop are written as they were asked for', str_contains( $set, 'data-slider-arrows="0" data-slider-points="0" data-slider-loop="1"' ) === true );
$stateOf = static function( string $source ) use ( $draw ): string {
	preg_match( '/<div class="slider([^"]*)"/', $draw( $source ), $found );
	return $found[1] ?? 'none';
};
check( 'the server says whether there is anything for the script to show: a slider of one slide, or without arrows and points, is still; without arrows it is dots; otherwise it has no class of the kind',
	$stateOf( '[slider][slide][/slide][/slider]' ) === ' slider--still' && $stateOf( '[slider][/slider]' ) === ' slider--still' && $stateOf( '[slider arrows="0" points="0"][slide][/slide][slide][/slide][/slider]' ) === ' slider--still'
	&& $stateOf( '[slider arrows="0"][slide][/slide][slide][/slide][/slider]' ) === ' slider--dots' && $stateOf( '[slider points="0"][slide][/slide][slide][/slide][/slider]' ) === ''
	&& $stateOf( '[slider][slide][/slide][slide][/slide][/slider]' ) === '' && $stateOf( '[slider show="2" arrows="0"][slide][/slide][slide][/slide][slide][/slide][/slider]' ) === ' slider--show-2 slider--dots' );
check( 'it says nothing in the log', ninoWarnings() === [] );
check( 'nothing in the markup moves on its own: no autoplay, no timer, no animation', preg_match( '/autoplay|data-slider-(?:interval|delay|auto)|animation/i', $html ) === 0 );

// The words of the buttons come from the texts of the page, escaped, in the template
\Nino\Html::addFills( $appData, [ '/feature/slider/button/previous' => 'Back "x" <b>' ], '*' );
\Nino\Html::addFills( $appData, [ '/feature/slider/button/next' => 'Onward & up' ], '*' );
$buttons = $draw( '[slider][slide][/slide][/slider]' );
check( 'a button has the word of the page for its name, escaped, and each button its own: Back is the previous one, Onward the next one', str_contains( $buttons, 'aria-label="Back &quot;x&quot; &lt;b&gt;"' ) === true
	&& preg_match( '/slider-arrow-previous" aria-label="Back &quot;x&quot; &lt;b&gt;"><span/', $buttons ) === 1 && preg_match( '/slider-arrow-next" aria-label="Onward &amp; up"><span/', $buttons ) === 1 );
$icon = static fn( string $name ): string => \Nino\Html::renderSource( $appData, '[icon name="'. $name. '"]', [ 'trace' => false ] );
check( 'the previous button holds the arrow that points left and the next one the arrow that points right, and the two differ',
	$icon( 'arrow-left' ) !== '' && $icon( 'arrow-left' ) !== $icon( 'arrow-right' ) && str_contains( $buttons, 'slider-arrow-previous" aria-label="Back &quot;x&quot; &lt;b&gt;">'. $icon( 'arrow-left' ). '</button>' ) === true
	&& str_contains( $buttons, 'slider-arrow-next" aria-label="Onward &amp; up">'. $icon( 'arrow-right' ). '</button>' ) === true );
// A drawing in the preview leaves a comment at each component; the buttons are no place for one
$held = $appData;
$held['./nino/preview/held'] = [ 'kind' => 'page', 'token' => 'slider-test' ];
\Nino\Preview::trace( $held );
unset( $held['./nino/components/count'] );
$traced = trim( \Nino\Html::renderSource( $held, '[slider][slide][/slide][/slider]', [ 'template' => 'page-home' ] + \Nino\Html::context( $held ) ) );
$inside = preg_match_all( '/<button.*?<\/button>/s', $traced, $inButtons ) === 2 ? implode( '', $inButtons[0] ) : '?';
check( 'in the preview the drawing carries its comments (so the test sees the trace), and none of them is inside a button', str_contains( $traced, '<!--' ) === true && $inside !== '?' && str_contains( $inside, '<!--' ) === false && str_contains( $inside, '<svg' ) === true );
ninoWarnings();

// Ids
check( 'a slide without an id is slider-<slider>-<place>, and a slide with one keeps it and still counts its place',
	$ids( $draw( '[slider][slide][/slide][slide id="own"][/slide][slide][/slide][/slider]' ) ) === [ 'slider-1-1', 'own', 'slider-1-3' ] );
$two = $draw( '[slider][slide][/slide][slide][/slide][/slider][slider][slide][/slide][/slider]' );
check( 'two sliders of one request have different ids, which are the same on every request', $ids( $two ) === [ 'slider-1-1', 'slider-1-2', 'slider-2-1' ] && $ids( $draw( '[slider][slide][/slide][slide][/slide][/slider][slider][slide][/slide][/slider]' ) ) === $ids( $two ) );
$nested = $draw( '[slider][slide][slider][slide][text text="i"][/slide][/slider][/slide][slide][/slide][/slider]' );
check( 'a slider in a slide of another one - written by hand, a tool refuses it - numbers its own slides, and the outer one keeps its own state when the inner one is drawn: the slide after it still has its id',
	$ids( $nested ) === [ 'slider-1-1', 'slider-2-1', 'slider-1-2' ] );
check( 'a request that has drawn other sliders before carries on counting', str_contains( (string) ( static function() use ( &$appData ): string {
	unset( $appData['./nino/components/count'] );
	return \Nino\Html::renderSource( $appData, '[slider][slide][/slide][/slider]', \Nino\Html::context( $appData ) ). \Nino\Html::renderSource( $appData, '[slider][slide][/slide][/slider]', \Nino\Html::context( $appData ) );
} )(), '<div id="slider-2-1" class="slide"' ) === true );
check( 'a call may carry an id of its own on the slider', str_contains( $draw( '[slider id="set-one"][slide][/slide][/slider]' ), '<div id="set-one" class="slider' ) === true );
check( 'a slide that stands alone has the id of its call, if any, and none of its own', str_contains( $draw( '[slide id="solo"][/slide]' ), '<div id="solo" class="slide" role="listitem">' ) === true && str_contains( $draw( '[slide][/slide]' ), '<div class="slide" role="listitem">' ) === true );

// Slides that come from a loop of the collection: every slide drawn takes its own id and counts for "still", the rounds are direct children of the row
$trackKids = static function( string $html ): array {
	$doc = new \DOMDocument();
	@$doc->loadHTML( '<?xml encoding="utf-8"?>'. $html );
	$kids = [];
	foreach( ( new \DOMXPath( $doc ) )->query( '//div[contains(concat(" ",normalize-space(@class)," ")," slider-track ")]/*' ) as $kid )
		$kids[] = [ $kid->getAttribute( 'class' ), $kid->getAttribute( 'id' ) ];
	return $kids;
};
$six = $draw( '[slider][collection /_placeholder limit="6"][slide][text .title][/slide][/collection][/slider]' );
check( 'a loop of six elements over the placeholder draws six slides that are direct children of the row, with the ids slider-1-1 to slider-1-6, and the row is not still',
	$ids( $six ) === [ 'slider-1-1', 'slider-1-2', 'slider-1-3', 'slider-1-4', 'slider-1-5', 'slider-1-6' ] && count( $trackKids( $six ) ) === 6 && array_filter( $trackKids( $six ), static fn( array $k ): bool => $k[0] !== 'slide' ) === []
	&& str_contains( $six, 'slider--still' ) === false );
check( 'the slider draws its loop once: the six rounds are the six slides, none twice', substr_count( $six, 'class="slide"' ) === 6 && ninoWarnings() === [] );
check( 'slides written before and after a loop of two count with it: one run of ids, none twice',
	$ids( $draw( '[slider][slide][/slide][collection /_placeholder limit="2"][slide][/slide][/collection][slide][/slide][/slider]' ) ) === [ 'slider-1-1', 'slider-1-2', 'slider-1-3', 'slider-1-4' ] );
check( 'an id on a slide in a loop is dropped by the loop and the slide takes its place number; one written in the row keeps its own',
	$ids( $draw( '[slider][slide id="own"][/slide][collection /_placeholder limit="2"][slide id="lost"][/slide][/collection][/slider]' ) ) === [ 'own', 'slider-1-2', 'slider-1-3' ] );
check( 'a loop of exactly one element is a slider that is still, a loop of two is not, and a loop with nothing in it keeps the empty row',
	str_contains( $draw( '[slider][collection /_placeholder limit="1"][slide][/slide][/collection][/slider]' ), 'class="slider slider--still"' ) === true
	&& str_contains( $draw( '[slider][collection /_placeholder limit="2"][slide][/slide][/collection][/slider]' ), 'slider--still' ) === false
	&& str_contains( $draw( '[slider][collection /_placeholder limit="2"][slide][/slide][/collection][/slider]' ), 'class="slider"' ) === true
	&& str_contains( $draw( '[slider][collection /_placeholder query="title=nothing" empty="None"][slide][/slide][/collection][/slider]' ), '<div class="slider-track" role="list" tabindex="0"><p class="collection-empty">None</p></div>' ) === true );
check( 'a slider written inside slides, one of them in a loop, numbers each slider on its own and the outer one carries on after the inner one is drawn',
	$ids( $draw( '[slider][slide][slider][slide][/slide][slide][/slide][/slider][/slide][slide][/slide][/slider]' ) ) === [ 'slider-1-1', 'slider-2-1', 'slider-2-2', 'slider-1-2' ]
	&& $ids( $draw( '[slider][slide][slider][slide][/slide][slide][/slide][/slider][/slide][collection /_placeholder limit="2"][slide][slider][slide][/slide][slide][/slide][/slider][/slide][/collection][/slider]' ) )
		=== [ 'slider-1-1', 'slider-2-1', 'slider-2-2', 'slider-1-2', 'slider-3-1', 'slider-3-2', 'slider-1-3', 'slider-4-1', 'slider-4-2' ] );
// The slider takes the mark of a filter off: the rounds stay bare slides. A filter above it is another feature, so this drawing has it on
$filtered = ninoSandbox( 'slider-filter' );
$filtered['./nino/filesystem/path'] = $root;
foreach( [ 'basis', 'slider', 'collections' ] as $key )
	\Nino\Features::activate( $filtered, $key );
$filtered['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $filtered, '/config.php', [] )['/nino/modules'] ?? [] );
\Nino\Html::init( $filtered );
\Nino\Features::registerComponents( $filtered );
\Nino\Modules::callModules( $filtered, 'init' );
\Nino\Features::registerParts( $filtered );
$inFilter = trim( \Nino\Html::renderSource( $filtered, '[collection-filter by=".title"][slider][collection /_placeholder limit="6"][slide][text .title][/slide][/collection][/slider][/collection-filter]', [ 'template' => 'page-home' ] + \Nino\Html::context( $filtered ) ) );
check( 'a slider inside a filter: its six slides are direct children of the row, with ids slider-1-1 to slider-1-6 and no wrapper of the loop around a slide',
	$ids( $inFilter ) === [ 'slider-1-1', 'slider-1-2', 'slider-1-3', 'slider-1-4', 'slider-1-5', 'slider-1-6' ] && count( $trackKids( $inFilter ) ) === 6 && array_filter( $trackKids( $inFilter ), static fn( array $k ): bool => $k[0] !== 'slide' ) === []
	&& str_contains( $inFilter, 'collection-item' ) === false );
ninoWarnings();
// Slides written by hand draw the bytes they always drew. The words the feature brings for the region and the points are content: for these drawings they are words of this suite's own,
// and the words of the page come back after them
$shipped = $appData;
\Nino\Html::addFills( $appData, [ '/feature/slider/region/name' => 'Region', '/feature/slider/region/role' => 'Role', '/feature/slider/button/point' => 'Point %d of %d' ], '*' );
$bytes = [
	'6fd877a24eaf69dd65b8db938e934b87' => '[slider show="1 m:2 l:3" gap="0" label="Our work"][slide][text text="a"][/slide][slide][text text="b"][/slide][/slider]',
	'e08cae1c317ac20e763afe344c61bebd' => '[slider arrows="0" points="0" loop="1"][slide][/slide][/slider]',
	'3517c44429d4d0484ac452b621f254a8' => '[slider][slide][/slide][/slider]',
	'cddd00e19e9e4a84260884588416ae2c' => '[slider][/slider]',
	'7fb7c790d7f862f644c44530bf47d5a3' => '[slider arrows="0" points="0"][slide][/slide][slide][/slide][/slider]',
	'0814fd884c3d31a60551a3ad8e056c9e' => '[slider arrows="0"][slide][/slide][slide][/slide][/slider]',
	'0e039c0add87d9747b408365e9b4d1d0' => '[slider points="0"][slide][/slide][slide][/slide][/slider]',
	'f09130e76cd7d2e35fc3b111c1981314' => '[slider][slide][/slide][slide][/slide][/slider]',
	'adc027acec24458070485b0a66bbe116' => '[slider show="2" arrows="0"][slide][/slide][slide][/slide][slide][/slide][/slider]',
	'50d2e7594b80d9fb4d32b06f0d37c08c' => '[slider][slide][/slide][slide id="own"][/slide][slide][/slide][/slider]',
	'3eb2fb73649e8e1c8fba6ba1335bb94e' => '[slider][slide][/slide][slide][/slide][/slider][slider][slide][/slide][/slider]',
	'56098c9dab2835246c715ad33541e0da' => '[slider][slide][slider][slide][text text="i"][/slide][/slider][/slide][slide][/slide][/slider]',
	'92c8432b77feb5e85f3b806635494772' => '[slider id="set-one"][slide][/slide][/slider]',
	'1e61f6581886988bbd645f2fce4d7eb5' => '[slide id="solo"][/slide]',
	'ddbb394dd219b09c6af0ea14a5a4016c' => '[slide][/slide]',
	'0198cec14d7cedf8ba1903ba21d879ae' => '[slider label="&lt;b&gt;x&lt;/b&gt; &quot;q&quot; [csrf]"][slide][/slide][/slider]',
	'927a3c8ca60239f524603f6f15f4852f' => '[slider label="a<b \\"c\\" & d"][slide][/slide][/slider]',
	'143cd7ee362e50c073345d5dd4056908' => '[slider label="[[previous]] [[content]] [[arrows]]"][slide][text text="body"][/slide][/slider]',
	'8502dd38892533e4c78d012ec048f02a' => "[slider]\n\t[slide]\n\t\t[text text=\"a\"]\n\t[/slide]\n\t[text text=\"lose\"]\n\t[slide][text text=\"b\"][/slide]\n[/slider]",
];
$changed = [];
foreach( $bytes as $md5 => $source )
	if( md5( $draw( $source ) ) !== (string) $md5 )
		$changed[] = $source;
check( 'every call of this suite that writes its slides by hand draws the same bytes, loop or none: '. count( $bytes ). ' sources', count( $bytes ) === 19 && $changed === [] );
$appData = $shipped;
ninoWarnings();

// What the label may hold
$hostile = $draw( '[slider label="&lt;b&gt;x&lt;/b&gt; &quot;q&quot; [csrf]"][slide][/slide][/slider]' );
check( 'a label that spells a tag, a quote or a call is text in the name of the region and opens nothing', str_contains( $hostile, '<b>' ) === false && str_contains( $hostile, 'name="csrf"' ) === false
	&& str_contains( $hostile, 'aria-label="&lt;b&gt;x&lt;/b&gt; &quot;q&quot; [csrf]"' ) === true );
$quote = $draw( '[slider label="a<b \"c\" & d"][slide][/slide][/slider]' );
check( 'a label with < and " and & is escaped once and cannot leave the attribute', str_contains( $quote, 'aria-label="a&lt;b &quot;c&quot; &amp; d"' ) === true && str_contains( $quote, '&amp;amp;' ) === false && str_contains( $quote, '<b ' ) === false );
$token = $draw( '[slider label="[[previous]] [[content]] [[arrows]]"][slide][text text="body"][/slide][/slider]' );
check( 'a label that spells the tokens of the markup is text there: the buttons and the slides are not filled into it', str_contains( $token, 'aria-label="[[previous]] [[content]] [[arrows]]"' ) === true && substr_count( $token, '<button' ) === 2 && substr_count( $token, '<p>body</p>' ) === 1 );
$named = $draw( '[slider][slide][/slide][/slider]' );
check( 'a slider with no label has the name of the region from the words of the page', str_contains( $named, 'aria-label="'. $regionName. '"' ) === true && trim( $regionName ) !== '' );
\Nino\Html::addFills( $appData, [ '/feature/slider/region/name' => 'Karussell <b>' ], '*' );
check( 'and the word is escaped where a project writes one that holds a tag', str_contains( $draw( '[slider][slide][/slide][/slider]' ), 'aria-label="Karussell &lt;b&gt;"' ) === true );
ninoWarnings();

// What stands between the slides
$loose = $draw( "[slider]\n\t[slide]\n\t\t[text text=\"a\"]\n\t[/slide]\n\t[text text=\"lose\"]\n\t[slide][text text=\"b\"][/slide]\n[/slider]" );
check( 'text and whitespace between the slides break nothing: two slides in order with ids of their places, and the loose text is drawn where it stands', $ids( $loose ) === [ 'slider-1-1', 'slider-1-2' ] && strpos( $loose, '>lose<' ) > strpos( $loose, 'id="slider-1-1"' ) && strpos( $loose, '>lose<' ) < strpos( $loose, 'id="slider-1-2"' ) );
check( 'a slider with no slide draws an empty row, and says nothing in the log', str_contains( $draw( '[slider][/slider]' ), '<div class="slider-track" role="list" tabindex="0"></div>' ) === true && ninoWarnings() === [] );

// What a tool lets stand where
$checked = static function( string $source ) use ( &$appData ): array {
	$found = \Nino\Components::check( $appData, \Nino\Html::tree( $appData, '[section-wrap][section-row][section-col]'. $source. '[/section-col][/section-row][/section-wrap]' ) );
	return array_values( array_unique( array_column( array_merge( [], ...array_values( $found ) ), 'code' ) ) );
};
check( 'a slider with slides in it is fine in a column', $checked( '[slider][slide][text text="a"][/slide][slide][/slide][/slider]' ) === [] );
check( 'a slide outside a slider is refused as out of place', $checked( '[slide][text text="a"][/slide]' ) === [ 'place' ] );
check( 'something that is no slide inside a slider is refused as out of place', $checked( '[slider][text text="a"][/slider]' ) === [ 'place' ] );
check( 'a slider inside a slide is refused: a container of the flow does not stand in itself', $checked( '[slider][slide][slider][slide][/slide][/slider][/slide][/slider]' ) === [ 'self' ] );
check( 'a loop of slides in a slider is allowed by the register, and a text straight in that loop is refused as out of place',
	$checked( '[slider][collection /_placeholder][slide][text .title][/slide][/collection][/slider]' ) === [] && $checked( '[slider][collection /_placeholder][text .title][/collection][/slider]' ) === [ 'place' ] );

// The demo and the block
$demo = (string) ( $group['demo'] ?? '' );
$drawnDemo = $draw( $demo );
check( 'the demo of the group is read without a note and draws a slider of four slides, the row before the controls', $demo !== '' && substr_count( $drawnDemo, 'class="slide"' ) === 4 && strpos( $drawnDemo, 'class="slider-track"' ) < strpos( $drawnDemo, 'class="slider-controls"' ) && ninoWarnings() === [] );
$block = \Nino\Blocks::get( $appData, 'slider-cards' );
check( 'the block is listed with the feature as its origin, valid and without a missing feature; no block is rejected', is_array( $block ) === true && in_array( 'slider', $block['features'] ?? [], true ) === true && ( $block['missing'] ?? [] ) === [] && \Nino\Blocks::rejected( $appData ) === [] );
check( 'the block has the rank 64 and an id of at most 32 characters in every call, each beginning with the id of the block', ( $block['rank'] ?? 0 ) === 64 && preg_match_all( '/id="([^"]+)"/', (string) ( $block['source'] ?? '' ), $blockIds ) === 6
	&& array_filter( $blockIds[1], static fn( string $id ): bool => strlen( $id ) > 32 || str_starts_with( $id, 'slider-cards' ) === false ) === [] );
check( 'the block is in the list of the blocks of the site, in the category content', isset( \Nino\Blocks::all( $appData )['slider-cards'] ) === true && ( \Nino\Blocks::all( $appData )['slider-cards']['category'] ?? '' ) === 'content' );

// Put in a page as a tool does: the words of each source under the page and the id of the call that holds it
$lines = [];
foreach( $block['slots'] ?? [] as $slot )
	$lines['/template/page-x/'. $block['id']. ( $slot['scope'] === '' ? '' : '-'. $slot['scope'] ). '/'. substr( $slot['source'], 1 )] = $block['texts']['de_DE'][$slot['name']];
\Nino\Html::addFills( $appData, $lines, 'de_DE' );
unset( $appData['./nino/components/count'] );
$drawnBlock = \Nino\Components::render( $appData, $block['tree'], [ 'template' => 'page-x' ] );
check( 'the words of the block are the places set-label, a-title, a-text and so on, and they are in the region name, the heading of a slide and its text', array_column( $block['slots'], 'name' ) === [ 'set-label', 'a-title', 'a-text', 'b-title', 'b-text', 'c-title', 'c-text', 'd-title', 'd-text' ]
	&& str_contains( $drawnBlock, 'aria-label="'. $block['texts']['de_DE']['set-label']. '"' ) === true && str_contains( $drawnBlock, $block['texts']['de_DE']['a-title'] ) === true && str_contains( $drawnBlock, $block['texts']['de_DE']['d-text'] ) === true );
check( 'the block keeps its own ids, and says nothing in the log', $ids( $drawnBlock ) === [ 'slider-cards-a', 'slider-cards-b', 'slider-cards-c', 'slider-cards-d' ] && str_contains( $drawnBlock, '<div id="slider-cards-set" class="slider' ) === true && ninoWarnings() === [] );
$texts = [];
foreach( [ 'de_DE', 'en_US' ] as $locale )
	$texts[$locale] = array_keys( (array) json_decode( (string) file_get_contents( $dir. '/blocks/slider-cards/text/'. $locale. '.json' ), true ) );
check( 'the block has the same nine texts in both languages', $texts['de_DE'] === $texts['en_US'] && count( $texts['de_DE'] ) === 9 );

// The words the markup asks for are shipped in both languages, with the same keys
$words = [];
foreach( [ 'de_DE', 'en_US' ] as $locale )
	$words[$locale] = (array) require $dir. '/install/text/'. $locale. '.php';
check( 'the words of the buttons, the points and the region are in both languages under the same keys, the point words with two places for a number', array_keys( $words['de_DE'] ) === array_keys( $words['en_US'] ) && count( $words['de_DE'] ) === 5
	&& substr_count( $words['de_DE']['[[/feature/slider/button/point]]'], '%d' ) === 2 && substr_count( $words['en_US']['[[/feature/slider/button/point]]'], '%d' ) === 2
	&& array_filter( array_merge( $words['de_DE'], $words['en_US'] ), static fn( $w ): bool => is_string( $w ) === false || $w === '' ) === [] );

// The name of the region as the Text panel writes it: stored as html (a quote is &#039;) and read aloud as it was typed
$typed = 'Tom\'s "Fotos" & <i>mehr</i>';
$panel = ninoSandbox( 'slider-panel' );
$panel['./nino/filesystem/path'] = $root;
\Nino\Features::activate( $panel, 'basis' );
\Nino\Features::activate( $panel, 'slider' );
$panel['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $panel, '/config.php', [] )['/nino/modules'] ?? [] );
\Nino\Html::init( $panel );
\Nino\Features::registerComponents( $panel );
\Nino\Modules::callModules( $panel, 'init' );
\Nino\Features::registerParts( $panel );
\Nino\Text::saveBatch( $panel, [ [ 'key' => '/feature/slider/region/name', 'locale' => 'de_DE', 'value' => $typed ] ], false );
\Nino\Html::init( $panel );
unset( $panel['./nino/components/count'] );
$panelHtml = trim( \Nino\Html::renderSource( $panel, '[slider][slide][/slide][/slider]', [ 'template' => 'page-home' ] + \Nino\Html::context( $panel ) ) );
$labelOf = preg_match( '/aria-label="([^"]*)" data-slider/', $panelHtml, $found ) === 1 ? $found[1] : '?';
check( 'a name written in the Text panel with an apostrophe, quotes, an ampersand and a tag (the panel drops the tag) is escaped once: read aloud it is what was typed, and no &amp; stands before an entity',
	$labelOf !== '?' && html_entity_decode( $labelOf, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) === 'Tom\'s "Fotos" & mehr' && str_contains( $labelOf, '&amp;#' ) === false && str_contains( $labelOf, '&amp;quot;' ) === false
	&& str_contains( $labelOf, '"' ) === false && str_contains( $panelHtml, '<i>' ) === false );
ninoWarnings();

// Where the feature is off the call draws nothing
$off = ninoSandbox( 'slider-off' );
\Nino\Html::init( $off );
\Nino\Features::registerComponents( $off );
check( 'where the feature is off the call draws nothing', \Nino\Html::renderSource( $off, '[slider][slide][/slide][/slider]', \Nino\Html::context( $off ) ) === '' );
$ignored = ninoWarnings();

// Nothing of the old vocabulary is left in the folder
$old = [];
foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) ) as $file )
	if( str_contains( (string) $file, '/tests/' ) === false && preg_match( '/Feature::shortcode|addShortcode|Modules\\\\Components|nino-slider|--color-|--space-[0-9]|--radius-|--fontsize-|--text-[0-9]/', (string) file_get_contents( (string) $file ) ) === 1 )
		$old[] = (string) $file;
check( 'no file of the feature names the vocabulary of Nino 1', $old === [] && is_dir( $dir. '/design' ) === false && is_dir( $dir. '/templates' ) === false );

// The script runs over a stand-in of a page (slider-js-smoke.js)
$node = function_exists( 'shell_exec' ) === true ? trim( (string) @shell_exec( 'command -v node 2>/dev/null' ) ) : '';
if( $node === '' || function_exists( 'exec' ) === false )
	echo "  --  - node is not available here: slider-js-smoke.js was NOT run\n";
else {
	$output = [];
	$exit = 1;
	exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( __DIR__. '/slider-js-smoke.js' ). ' 2>&1', $output, $exit );
	check( 'slider-js-smoke.js passes - '. ( $output === [] ? 'no output' : end( $output ) ), $exit === 0 );
}

ninoDone( $appData );

<?php
declare(strict_types=1);

// The test of the feature Counter: structure and behaviour, one pin each. php features/Counter/tests/counter-smoke.php
$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$dir = dirname( __DIR__ );
$manifest = \Nino\Features::manifest( $dir );
check( 'the manifest validates and is written for this kernel: category ui, version 1.1.0, Basis required, no data, no setting and the one script', is_array( $manifest ) === true && $manifest['key'] === 'counter' && \Nino\Features::satisfies( (string) $manifest['nino'] ) === true
	&& isset( $manifest['components'] ) === false && $manifest['category'] === 'ui' && $manifest['version'] === '1.1.0' && $manifest['requires'] === [ 'basis' ] && $manifest['data'] === [] && $manifest['settings'] === []
	&& $manifest['assets'] === [ '/features/Counter/assets/counter.js' ] );

$appData = ninoSandbox( 'counter' );
$appData['./nino/filesystem/path'] = $root;
check( 'Basis and the feature are switched on', \Nino\Features::activate( $appData, 'basis' ) === true && \Nino\Features::activate( $appData, 'counter' ) === true );
$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
\Nino\Html::init( $appData );
\Nino\Features::registerComponents( $appData );
\Nino\Modules::callModules( $appData, 'init' );
\Nino\Features::registerParts( $appData );
// By reference: the page is drawn from the app data as it is when it is drawn, the language of the page included
$draw = static function( string $source, string $locale = 'de_DE' ) use ( &$appData ): string {
	$appData['./nino/locales/current'] = $locale;
	return trim( \Nino\Html::renderSource( $appData, $source, [ 'template' => 'page-home' ] + \Nino\Html::context( $appData ) ) );
};
$ignored = ninoWarnings();

check( 'the folders are read without a reason', \Nino\Features::componentProblems( $appData, 'counter' ) === [] );
$schema = \Nino\Components::components( $appData )['counter'] ?? [];
check( 'the component is in its group, labelled in both languages, with an icon of the table and a standard part', ( $schema['group'] ?? '' ) === 'counter' && isset( $schema['label']['de_DE'], $schema['label']['en_US'] ) === true
	&& in_array( $schema['icon'] ?? '', \Nino\Components::ICONS, true ) === true && ( \Nino\Components::groups( $appData )['counter']['part'] ?? false ) === true );
check( 'every attribute has a label in both languages', array_filter( $schema['attributes'] ?? [], static fn( array $a ): bool => isset( $a['label']['de_DE'], $a['label']['en_US'] ) === false ) === [] );
$attributes = $schema['attributes'] ?? [];
check( 'it stands in the flow and has these five attributes: to, prefix and suffix are strings, label is a text, duration is a choice of short, regular and long that starts on regular',
	( $schema['in'] ?? [] ) === [ 'flow' ] && array_keys( $attributes ) === [ 'to', 'prefix', 'suffix', 'label', 'duration' ]
	&& array_column( $attributes, 'type' ) === [ 'string', 'string', 'string', 'text', 'choice' ]
	&& ( $attributes['duration']['options'] ?? [] ) === [ 'short', 'regular', 'long' ] && ( $attributes['duration']['default'] ?? '' ) === 'regular' );
check( 'the number is no class of the component, and neither is the duration', ( $attributes['to']['class'] ?? null ) === false && ( $attributes['duration']['class'] ?? null ) === false );
check( 'the number says its format with an example, in both languages', preg_match( '/1250\.5/', (string) ( $attributes['to']['hint']['de_DE'] ?? '' ) ) === 1 && preg_match( '/1250\.5/', (string) ( $attributes['to']['hint']['en_US'] ?? '' ) ) === 1 );
check( 'a tool offers it in a column', in_array( 'counter', \Nino\Components::allowed( $appData, 'section-col' ), true ) === true );

$group = \Nino\Components::groups( $appData )['counter'] ?? [];
check( 'the group carries these six tokens and no other, the weight is a number with its bounds, the order a choice of number-first and label-first',
	array_keys( $group['tokens'] ?? [] ) === [ 'counter.size', 'counter.weight', 'counter.colour', 'counter.label-size', 'counter.gap', 'counter.order' ]
	&& array_column( $group['tokens'] ?? [], 'kind' ) === [ 'text', 'number', 'colour', 'text', 'space', 'choice' ]
	&& array_keys( $group['tokens']['counter.order']['options'] ?? [] ) === [ 'number-first', 'label-first' ]
	&& ( $group['tokens']['counter.order']['default'] ?? null ) === 'number-first'
	&& ( $group['tokens']['counter.weight']['min'] ?? null ) === 100 && ( $group['tokens']['counter.weight']['max'] ?? null ) === 900 && ( $group['tokens']['counter.weight']['step'] ?? null ) === 100
	&& array_filter( $group['tokens'] ?? [], static fn( array $t ): bool => isset( $t['label']['de_DE'], $t['label']['en_US'] ) === false ) === [] );

// The part, read by braces: a rule is what stands before a { and between it and its }
$part = (string) file_get_contents( $dir. '/groups/counter/part/part.css' );
check( 'the standard part keeps the rule of mixing and is in the style bundle', \Nino\Components::partProblems( $part, [ 'counter' ] ) === [] && str_contains( \Nino\Modules\Assets::stylesheet( $appData, '/.cache/style.css' ), '.counter-said' ) === true );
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
$declared = static function( string $selector ) use ( &$rules ): string {
	foreach( $rules as $rule )
		if( $rule[0] === '' && $rule[1] === $selector )
			return $rule[2];
	return '';
};
check( 'the order starts as number-first in the first :root rule, and the label moves only inside the style query on label-first: the label has no order of its own, and no other rule reads the token',
	str_contains( $declared( ':root' ), '--counter-order: number-first;' ) === true && str_contains( $declared( '.counter-label' ), 'order' ) === false
	&& str_contains( $declared( '@container style( --counter-order: label-first )' ), '.counter-label { order: -1; }' ) === true && substr_count( $part, 'order: -1' ) === 1 );
check( 'no colour is written in the part: only the brand and the page give one', preg_match( '/#[0-9a-fA-F]{3,8}\b|\brgba?\(|\bhsla?\(/', $part ) === 0 );
check( 'the colour of the number is the token, whose default is the ink of the ground: the one colour that reads on base, alt, tint, primary and dark, where the line and the accent of the brand are one colour on the brand ground',
	str_contains( $declared( ':root' ), '--counter-colour: var(--brand-ink);' ) === true && str_contains( $declared( '.counter-value' ), 'color: var(--counter-colour)' ) === true
	&& str_contains( $part, '--brand-line' ) === false && str_contains( $part, '--brand-accent' ) === false );
check( 'the label is in the quiet ink of the ground', str_contains( $declared( '.counter-label' ), 'color: var(--brand-ink-quiet)' ) === true );
check( 'the digits are as wide as each other and the line never breaks, so that the number does not move what stands round it while it counts',
	str_contains( $declared( '.counter-value' ), 'font-variant-numeric: tabular-nums' ) === true && str_contains( $declared( '.counter-value' ), 'white-space: nowrap' ) === true
	&& str_contains( $declared( '.counter-number' ), 'display: inline-block' ) === true );
// Out of the eye's way and still read: out of the flow, clipped to nothing, and a box of a set size that keeps its text in - how small the box is, is the part's to say
$said = $declared( '.counter-said' );
$saidSize = static fn( string $side ): bool => preg_match( '/(?:^|[ ;])'. $side. ': (\d*\.?\d+)(?:px|rem|em)?;/', $said, $found ) === 1;
check( 'the copy for a screen reader is out of the eye\'s way: a box of a set size, clipped, out of the flow', str_contains( $said, 'position: absolute' ) === true && str_contains( $said, 'clip-path: inset(50%)' ) === true
	&& $saidSize( 'width' ) === true && $saidSize( 'height' ) === true && str_contains( $said, 'overflow: hidden' ) === true );
check( 'the counter takes the alignment of its column', str_contains( $declared( '.counter' ), 'align-items: inherit' ) === true );
check( 'a state is a class of the component and the part has none that is not', preg_match_all( '/\.((?:[a-z]+-)*is-[a-z-]+)/', $part, $states ) === 0 || array_filter( $states[1], static fn( string $s ): bool => str_starts_with( $s, 'counter-is-' ) === false ) === [] );
check( 'nothing in the part moves: no animation, no transition, so there is nothing for "less motion" to take away', preg_match( '/\banimation\b|\btransition\b|@keyframes|\bscroll-behavior\b/', $part ) === 0 );

// The markup: the final value, in the words of the page
$html = $draw( '[counter to="1250.5" prefix="ca. " suffix=" m²" label="Fläche"]' );
check( 'the final value stands in the markup in German, with the signs of the page: 1.250,5, the signs are on the counter for the script, and the text before, after and the label are where they were written',
	$html === '<div class="counter" data-counter-to="1250.5" data-counter-duration="regular" data-counter-decimal="," data-counter-thousands="."><span class="counter-value" aria-hidden="true"><span class="counter-prefix">ca. </span><span class="counter-number">1.250,5</span><span class="counter-suffix"> m²</span></span><span class="counter-said">ca. 1.250,5 m²</span><span class="counter-label">Fläche</span></div>' );
$english = $draw( '[counter to="1250.5" prefix="ca. " suffix=" m²" label="Fläche"]', 'en_US' );
check( 'the same call in English is 1,250.5: the number is the same and the signs are the other language\'s',
	str_contains( $english, '<span class="counter-number">1,250.5</span>' ) === true && str_contains( $english, 'data-counter-to="1250.5"' ) === true && str_contains( $english, 'data-counter-decimal="." data-counter-thousands=","' ) === true
	&& str_contains( $english, '<span class="counter-said">ca. 1,250.5 m²</span>' ) === true );
$word = static function( string $key, string $locale ) use ( &$appData ): string {
	$appData['./nino/locales/current'] = $locale;
	return (string) \Nino\Html::resolveTextfill( $appData, $key );
};
check( 'the signs are words of the Text panel, one pair for each language, and what the page writes is what they say',
	$word( '/feature/counter/number/decimal', 'de_DE' ) === ',' && $word( '/feature/counter/number/thousands', 'de_DE' ) === '.' && $word( '/feature/counter/number/decimal', 'en_US' ) === '.' && $word( '/feature/counter/number/thousands', 'en_US' ) === ',' );
check( 'it says nothing in the log', ninoWarnings() === [] );

// The words are the project's: the Text panel stores what is typed as HTML (a quote is &#039;, a tag is dropped), and the page says it as the text it is
$texts = [];
foreach( [ 'en_US', 'de_DE' ] as $locale )
	$texts[$locale] = \Nino\Filesystem::getFileContent( $appData, '/text/'. $locale. '.php', [] );
$with = static function( array $words ) use ( &$appData, $texts ): void {
	foreach( $texts as $locale => $content ) {
		foreach( $words as $key => $text )
			if( $text === null )
				unset( $content['[['. $key. ']]'] );
			else
				$content['[['. $key. ']]'] = $content['[['. $key. ']]'] ?? '';
		\Nino\Filesystem::putFileContent( $appData, '/text/'. $locale. '.php', $content );
	}
	$items = [];
	foreach( $words as $key => $text )
		foreach( array_keys( $texts ) as $locale )
			if( $text !== null )
				$items[] = [ 'key' => $key, 'locale' => $locale, 'value' => $text ];
	if( $items !== [] )
		\Nino\Text::saveBatch( $appData, $items, false );
};
$with( [ '/feature/counter/number/decimal' => '.', '/feature/counter/number/thousands' => '’' ] );
$swiss = $draw( '[counter to="1234567.5"]' );
check( 'a project that writes other signs has them on the page and on the counter, in whatever language: 1’234’567.5', str_contains( $swiss, '<span class="counter-number">1’234’567.5</span>' ) === true && str_contains( $swiss, 'data-counter-thousands="’"' ) === true );
$with( [ '/feature/counter/number/decimal' => '.', '/feature/counter/number/thousands' => "'" ] );
$ascii = $draw( '[counter to="1234.5"]' );
check( 'a thousands sign typed as an apostrophe in the Text panel is one apostrophe, escaped once, in the number, in the data of the counter and in the copy: 1&#039;234.5 and never 1&amp;#039;234.5',
	str_contains( $ascii, '<span class="counter-number">1&#039;234.5</span>' ) === true && str_contains( $ascii, 'data-counter-thousands="&#039;"' ) === true && str_contains( $ascii, '<span class="counter-said">1&#039;234.5</span>' ) === true && str_contains( $ascii, '&amp;' ) === false );
$with( [ '/feature/counter/number/decimal' => '"', '/feature/counter/number/thousands' => '&' ] );
$ascii = $draw( '[counter to="1234.5"]' );
check( 'a quote and an ampersand typed in the Text panel are one quote and one ampersand, escaped once, in the number, in the data of the counter and in the copy',
	str_contains( $ascii, '<span class="counter-number">1&amp;234&quot;5</span>' ) === true && str_contains( $ascii, 'data-counter-decimal="&quot;" data-counter-thousands="&amp;"' ) === true && str_contains( $ascii, '<span class="counter-said">1&amp;234&quot;5</span>' ) === true
	&& str_contains( $ascii, '&amp;amp;' ) === false && str_contains( $ascii, '&amp;quot;' ) === false );
$with( [ '/feature/counter/number/decimal' => '"><b>x</b>[csrf][[said]]', '/feature/counter/number/thousands' => '<i>&' ] );
$words = $draw( '[counter to="1234.5"]' );
check( 'a sign that spells a tag, a quote, a call or a token is text in the number and in the data of the counter: it opens nothing and is no token',
	str_contains( $words, '<b>' ) === false && str_contains( $words, '<i>' ) === false && str_contains( $words, 'name="csrf"' ) === false
	&& str_contains( $words, 'data-counter-decimal="&quot;&gt;x[csrf][[said]]"' ) === true && str_contains( $words, 'data-counter-thousands="&amp;"' ) === true
	&& str_contains( $words, '<span class="counter-number">1&amp;234&quot;&gt;x[csrf][[said]]5</span>' ) === true && substr_count( $words, 'class="counter-said"' ) === 1 );
$with( [ '/feature/counter/number/decimal' => null, '/feature/counter/number/thousands' => null ] );
check( 'a language that has no sign for the number writes it the way "to" does, and no key stands in the middle of a figure', str_contains( $draw( '[counter to="1234.5"]' ), '<span class="counter-number">1234.5</span>' ) === true );
foreach( $texts as $locale => $content )
	\Nino\Filesystem::putFileContent( $appData, '/text/'. $locale. '.php', $content );
check( 'the words are back', str_contains( $draw( '[counter to="1234.5"]' ), '<span class="counter-number">1.234,5</span>' ) === true );

// The formats of "to": digits, a minus, one point - and what is none of that is drawn as written, not counted, and the log says so
$read = static fn( string $to ): ?string => @\Nino\Modules\Counter::number( $to );
$valid = [ '1250' => '1250', '1250.5' => '1250.5', '-3.25' => '-3.25', '0' => '0', '0.5' => '0.5', '007' => '7', '0.50' => '0.50', '1250.50' => '1250.50', ' 12 ' => '12', '-0' => '0', '-0.00' => '0.00', '999999999999999' => '999999999999999', '12345678.1234567' => '12345678.1234567', '0.12345678901234' => '0.12345678901234' ];
check( 'a number of digits, an optional minus and an optional point is read as it was written, the digits after the point as many as there were, leading zeros dropped and a minus in front of nothing dropped',
	array_filter( $valid, static fn( string $want, string $to ): bool => $read( (string) $to ) !== $want, ARRAY_FILTER_USE_BOTH ) === [] );
$canonical = [ ' 1250 ' => '1250', '0012.50' => '12.50', '-0' => '0', '007' => '7' ];
check( 'the number on the counter for the script is the one that was read, not the one that was typed: a space and leading zeros do not reach it',
	array_filter( $canonical, fn( string $want, string $to ): bool => str_contains( $draw( '[counter to="'. $to. '"]' ), ' data-counter-to="'. $want. '" ' ) === false, ARRAY_FILTER_USE_BOTH ) === [] && str_contains( $draw( '[counter to=" 1250 "]' ), '<div class="counter" data-counter-to="1250" ' ) === true && str_contains( $draw( '[counter to="0012.50"]' ), '<div class="counter" data-counter-to="12.50" ' ) === true );
$ignored = ninoWarnings();
$invalid = [ '', ' ', '1,5', '1.250,5', '1,250.5', '1 250', "1\u{202f}250", '.5', '5.', '-', '-.5', '1.2.3', '--1', '+1', '1e3', 'abc', '12abc', '0x1A', '1/2', '٣', '1234567890123456', '0.1234567890123456', '12345678.12345678' ];
$unread = array_filter( $invalid, static function( string $to ) use ( $draw ): bool {
	$html = $draw( '[counter to="'. $to. '" prefix="a" suffix="b" label="c"]' );
	return str_contains( $html, 'data-counter-to' ) === true || str_contains( $html, '<span class="counter-number">'. htmlspecialchars( $to, ENT_QUOTES | ENT_SUBSTITUTE ). '</span>' ) === false
		|| str_contains( $html, '<span class="counter-prefix">a</span>' ) === false || str_contains( $html, '<span class="counter-suffix">b</span>' ) === false || str_contains( $html, '<span class="counter-label">c</span>' ) === false;
} );
check( 'a number that is not written so is drawn as it was written, with its text before, after and its label, and with no number on the counter, so that the script leaves it alone: a comma, a thousands sign, a space, a point with no digit beside it, a letter, a form of the exponent, more than fifteen digits'. ( $unread === [] ? '' : ' - not drawn so: '. implode( ' | ', $unread ) ), $unread === [] );
$said = ninoWarnings();
check( 'and each is said out loud in the log, which is where the editor finds it', count( $said ) === count( $invalid ) && array_filter( $said, static fn( string $w ): bool => str_contains( $w, '[counter to="' ) === false || str_contains( $w, 'is not a number this can read.' ) === false ) === [] );
$none = $draw( '[counter label="x"]' );
check( 'a counter with no "to" at all is drawn with its label and no number, and says so', str_contains( $none, 'data-counter-to' ) === false && str_contains( $none, '<span class="counter-label">x</span>' ) === true && count( ninoWarnings() ) === 1 );
$ignored = ninoWarnings();
\Nino\Modules\Counter::number( "x\n[FORGED] ". str_repeat( 'y', 400 ) );
$long = ninoWarnings();
check( 'a long number and one with line ends in it reach the log on one line, cut', count( $long ) === 1 && preg_match( '/[\x00-\x1F]/', $long[0] ) === 0 && strlen( $long[0] ) < 320 );
$hostile = $draw( '[counter to="&quot;><script>alert(1)</script> [csrf]" prefix="a" label="b"]' );
check( 'a "to" that spells a tag or a call is drawn as text and opens nothing: it is escaped, it is no call, and no number is on the counter',
	str_contains( $hostile, '<script' ) === false && str_contains( $hostile, 'name="csrf"' ) === false && str_contains( $hostile, 'data-counter-to' ) === false
	&& str_contains( $hostile, '<span class="counter-number">&amp;quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt; [csrf]</span>' ) === true && substr_count( $hostile, 'class="counter-number"' ) === 1 );
$ignored = ninoWarnings();

// The words of the page, written
$format = static fn( string $number, string $decimal = ',', string $thousands = '.' ): string => \Nino\Modules\Counter::format( $number, $decimal, $thousands );
check( 'the whole part is in groups of three from the right, the digits after the point are the written ones, a minus stays in front',
	$format( '1' ) === '1' && $format( '999' ) === '999' && $format( '1000' ) === '1.000' && $format( '12345' ) === '12.345' && $format( '123456' ) === '123.456' && $format( '1234567' ) === '1.234.567'
	&& $format( '-1234.5' ) === '-1.234,5' && $format( '1250.50' ) === '1.250,50' && $format( '0.5' ) === '0,5' && $format( '-0.25' ) === '-0,25' && $format( '999999999999999' ) === '999.999.999.999.999' );
check( 'the signs are the ones given, a thousands sign of more than one character included, and none at all is none', $format( '1234567.5', '.', ' ' ) === '1 234 567.5' && $format( '1234567.5', '·', '' ) === '1234567·5' && $format( '1234.5', ',', '&#39;' ) === '1&#39;234,5' );

// The reader: the figure in view is hidden from it, a copy of the final value is there for it
check( 'the number in view is hidden from a screen reader, the copy of the final value carries the text before and after it, and the label stands outside of what is hidden',
	preg_match( '~<span class="counter-value" aria-hidden="true">.*?counter-number.*?</span></span><span class="counter-said">ca\. 1\.250,5 m²</span><span class="counter-label">Fläche</span></div>$~', $html ) === 1
	&& substr_count( $html, 'aria-hidden' ) === 1 && str_contains( $html, 'aria-label' ) === false && str_contains( $html, 'role=' ) === false );
check( 'the copy is the final value in the language of the page, the text before and after it trimmed, and never a figure from the middle of the count', str_contains( $draw( '[counter to="98" suffix=" %"]' ), '<span class="counter-said">98 %</span>' ) === true
	&& str_contains( $draw( '[counter to="98" suffix=" %"]', 'en_US' ), '<span class="counter-said">98 %</span>' ) === true && str_contains( $draw( '[counter to="1250" prefix="€ "]' ), '<span class="counter-said">€ 1.250</span>' ) === true );
check( 'a counter without a label has no label: no empty element stands there', str_contains( $draw( '[counter to="5"]' ), 'counter-label' ) === false );

// What the text and the label may hold
$hostile = $draw( '[counter to="5" prefix="<b>\"[csrf]" suffix="\"><img src=x onerror=alert(1)>[[number]]" label="<i>x</i> \"q\" [csrf]"]' );
check( 'a text before, a text after and a label that spell a tag, a quote, a call or a token are text in the page, in the counter and in the copy: they open nothing',
	str_contains( $hostile, '<b>' ) === false && str_contains( $hostile, '<img' ) === false && str_contains( $hostile, '<i>' ) === false && str_contains( $hostile, 'name="csrf"' ) === false
	&& str_contains( $hostile, '<span class="counter-prefix">&lt;b&gt;&quot;[csrf]</span>' ) === true && str_contains( $hostile, '<span class="counter-label">&lt;i&gt;x&lt;/i&gt; &quot;q&quot; [csrf]</span>' ) === true
	&& substr_count( $hostile, '&quot;&gt;&lt;img src=x onerror=alert(1)&gt;[[number]]' ) === 2 && substr_count( $hostile, '&lt;b&gt;&quot;[csrf]' ) === 2 && substr_count( $hostile, 'class="counter-number"' ) === 1 );
check( 'a text before and a text after are escaped once', str_contains( $draw( '[counter to="5" prefix="a & b" suffix="c < d"]' ), '<span class="counter-prefix">a &amp; b</span>' ) === true && str_contains( $draw( '[counter to="5" suffix="c < d"]' ), '<span class="counter-suffix">c &lt; d</span>' ) === true );
check( 'nothing of it stands in the data of the counter but the number, the duration and the two signs', preg_match_all( '/ (data-counter-[a-z]+)="/', $hostile, $data ) === 4 && $data[1] === [ 'data-counter-to', 'data-counter-duration', 'data-counter-decimal', 'data-counter-thousands' ] );

// The duration, the class
check( 'the duration is regular where the call says none, and the call\'s where it is one of the three, and no other', str_contains( $html, 'data-counter-duration="regular"' ) === true
	&& str_contains( $draw( '[counter to="5" duration="short"]' ), 'data-counter-duration="short"' ) === true && str_contains( $draw( '[counter to="5" duration="long"]' ), 'data-counter-duration="long"' ) === true
	&& str_contains( $draw( '[counter to="5" duration="fast"]' ), 'data-counter-duration="regular"' ) === true );
check( 'the number is no class: the component has its own class alone', str_contains( $html, '<div class="counter" ' ) === true && str_contains( $draw( '[counter to="5" duration="long"]' ), '<div class="counter" ' ) === true );
check( 'two counters on a page are two counters, each with its own figure', substr_count( $draw( '[counter to="5"][counter to="1250"]' ), 'class="counter"' ) === 2 && str_contains( $draw( '[counter to="5"][counter to="1250"]' ), '<span class="counter-number">1.250</span>' ) === true );

// The demo and the block
$demo = (string) ( $group['demo'] ?? '' );
$drawnDemo = $draw( $demo );
check( 'the demo of the group is read without a note and draws two counters, each with its final value', $demo !== '' && substr_count( $drawnDemo, 'class="counter-number"' ) === 2 && str_contains( $drawnDemo, '<span class="counter-number">1.250,5</span>' ) === true && ninoWarnings() === [] );
$block = \Nino\Blocks::get( $appData, 'counter-row' );
check( 'the block is listed with the feature as its origin, valid and without a missing feature; no block is rejected', is_array( $block ) === true && in_array( 'counter', $block['features'] ?? [], true ) === true && ( $block['missing'] ?? [] ) === [] && \Nino\Blocks::rejected( $appData ) === [] );
check( 'the block has the rank 65 and an id of at most 32 characters in every call', ( $block['rank'] ?? 0 ) === 65 && preg_match_all( '/\bid="([^"]+)"/', (string) ( $block['source'] ?? '' ), $blockIds ) >= 1
	&& array_filter( $blockIds[1], static fn( string $id ): bool => strlen( $id ) > 32 || str_starts_with( $id, 'counter-row' ) === false ) === [] );
$drawBlock = static function( string $locale ) use ( &$appData, $block ): string {
	if( is_array( $block['tree'] ?? null ) === false )
		return '';
	$lines = [];
	foreach( $block['slots'] ?? [] as $slot )
		$lines['/template/page-x/'. $block['id']. ( $slot['scope'] === '' ? '' : '-'. $slot['scope'] ). '/'. substr( $slot['source'], 1 )] = $block['texts'][$locale][$slot['name']];
	\Nino\Html::addFills( $appData, $lines, $locale );
	$appData['./nino/locales/current'] = $locale;
	return \Nino\Components::render( $appData, $block['tree'], [ 'template' => 'page-x' ] );
};
$drawnBlock = $drawBlock( 'de_DE' );
check( 'a label read from the block is the place a-label, b-label or c-label, and each of the three counters has its own label and its final value',
	array_column( $block['slots'], 'name' ) === [ 'a-label', 'b-label', 'c-label' ] && substr_count( $drawnBlock, 'class="counter-number"' ) === 3
	&& str_contains( $drawnBlock, '<span class="counter-number">250</span><span class="counter-suffix">+</span></span><span class="counter-said">250+</span><span class="counter-label">'. $block['texts']['de_DE']['a-label']. '</span>' ) === true
	&& str_contains( $drawnBlock, '<span class="counter-number">1.250</span>' ) === true && str_contains( $drawnBlock, '<span class="counter-label">'. $block['texts']['de_DE']['c-label']. '</span>' ) === true
	&& str_contains( $drawnBlock, '<span class="counter-said">98 %</span>' ) === true );
check( 'the block in English writes 1,250 and says nothing in the log', str_contains( $drawBlock( 'en_US' ), '<span class="counter-number">1,250</span>' ) === true && str_contains( $drawBlock( 'en_US' ), '<span class="counter-label">'. $block['texts']['en_US']['b-label']. '</span>' ) === true && ninoWarnings() === [] );
$blockTexts = [];
foreach( [ 'de_DE', 'en_US' ] as $locale )
	$blockTexts[$locale] = array_keys( (array) json_decode( (string) file_get_contents( $dir. '/blocks/counter-row/text/'. $locale. '.json' ), true ) );
check( 'the block has the same three texts in both languages', $blockTexts['de_DE'] === $blockTexts['en_US'] && count( $blockTexts['de_DE'] ) === 3 );

// The words the unit brings: both languages, the same keys, and exactly the ones the code asks for
$ofUnit = [];
foreach( [ 'de_DE', 'en_US' ] as $locale )
	$ofUnit[$locale] = (array) include $dir. '/install/text/'. $locale. '.php';
check( 'both languages bring the same two words, the decimal sign and the thousands sign, which are the ones the code asks for', array_keys( $ofUnit['de_DE'] ) === array_keys( $ofUnit['en_US'] )
	&& array_keys( $ofUnit['en_US'] ) === [ '[['. \Nino\Modules\Counter::DECIMAL. ']]', '[['. \Nino\Modules\Counter::THOUSANDS. ']]' ] );

// Where the feature is off the call draws nothing
$off = ninoSandbox( 'counter-off' );
\Nino\Html::init( $off );
\Nino\Features::registerComponents( $off );
check( 'where the feature is off the call draws nothing', \Nino\Html::renderSource( $off, '[counter to="5"]', \Nino\Html::context( $off ) ) === '' );
$ignored = ninoWarnings();

// Nothing of the old vocabulary is left in the folder
$old = [];
foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) ) as $file )
	if( str_contains( (string) $file, '/tests/' ) === false && preg_match( '/Feature::shortcode|addShortcode|Modules\\\\Components|nino-counter|--color-|--space-[0-9]|--radius-|--fontsize-|--text-[0-9]/', (string) file_get_contents( (string) $file ) ) === 1 )
		$old[] = (string) $file;
check( 'no file of the feature names the vocabulary of Nino 1', $old === [] && is_dir( $dir. '/design' ) === false && is_dir( $dir. '/templates' ) === false );

// The script runs over a stand-in of a page (counter-js-smoke.js)
$node = function_exists( 'shell_exec' ) === true ? trim( (string) @shell_exec( 'command -v node 2>/dev/null' ) ) : '';
if( $node === '' || function_exists( 'exec' ) === false )
	echo "  --  - node is not available here: counter-js-smoke.js was NOT run\n";
else {
	$output = [];
	$exit = 1;
	exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( __DIR__. '/counter-js-smoke.js' ). ' 2>&1', $output, $exit );
	check( 'counter-js-smoke.js passes - '. ( $output === [] ? 'no output' : end( $output ) ), $exit === 0 );
}

ninoDone( $appData );

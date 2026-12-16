<?php
declare(strict_types=1);

// The test of the feature Tabs: structure and behaviour, one pin each. php features/Tabs/tests/tabs-smoke.php
$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$dir = dirname( __DIR__ );
$manifest = \Nino\Features::manifest( $dir );
check( 'the manifest validates and is written for this kernel: category ui, version 1.1.0, Basis required, no data, no setting and the one script', is_array( $manifest ) === true && $manifest['key'] === 'tabs' && \Nino\Features::satisfies( (string) $manifest['nino'] ) === true
	&& isset( $manifest['components'] ) === false && $manifest['category'] === 'ui' && $manifest['version'] === '1.1.0' && $manifest['requires'] === [ 'basis' ] && $manifest['data'] === [] && $manifest['settings'] === []
	&& $manifest['assets'] === [ '/features/Tabs/assets/tabs.js' ] );

$appData = ninoSandbox( 'tabs' );
$appData['./nino/filesystem/path'] = $root;
check( 'Basis, Collections (the filter around a loop) and the feature are switched on', \Nino\Features::activate( $appData, 'basis' ) === true && \Nino\Features::activate( $appData, 'collections' ) === true && \Nino\Features::activate( $appData, 'tabs' ) === true );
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
$ids = static fn( string $html ): array => preg_match_all( '/<section id="([^"]*)"/', $html, $found ) === false ? [] : $found[1];
$ignored = ninoWarnings();

check( 'the folders are read without a reason', \Nino\Features::componentProblems( $appData, 'tabs' ) === [] );
$schemas = \Nino\Components::components( $appData );
$tabs = $schemas['tabs'] ?? [];
$tab = $schemas['tab'] ?? [];
check( 'both components are in the group tabs, labelled in both languages, with an icon of the table', ( $tabs['group'] ?? '' ) === 'tabs' && ( $tab['group'] ?? '' ) === 'tabs'
	&& isset( $tabs['label']['de_DE'], $tabs['label']['en_US'], $tab['label']['de_DE'], $tab['label']['en_US'] ) === true
	&& in_array( $tabs['icon'] ?? '', \Nino\Components::ICONS, true ) === true && in_array( $tab['icon'] ?? '', \Nino\Components::ICONS, true ) === true );
check( 'the two components have names that tell them apart in the tree of a page, in both languages: Reiter and Reiterfeld, Tabs and Tab', ( $tabs['label']['de_DE'] ?? '' ) === 'Reiter' && ( $tab['label']['de_DE'] ?? '' ) === 'Reiterfeld' && ( $tabs['label']['en_US'] ?? '' ) === 'Tabs' && ( $tab['label']['en_US'] ?? '' ) === 'Tab' );
check( 'every attribute of both has a label in both languages', array_filter( array_merge( $tabs['attributes'] ?? [], $tab['attributes'] ?? [] ), static fn( array $a ): bool => isset( $a['label']['de_DE'], $a['label']['en_US'] ) === false ) === [] );
check( 'tabs stands in the flow, offers tabs and a loop and takes its children as nodes; tab stands in tabs and offers the flow; tab has an id and a title of the kind text and tabs has an id',
	( $tabs['in'] ?? [] ) === [ 'flow' ] && ( $tabs['offers'] ?? [] ) === [ 'tabs', 'loop' ] && ( $tabs['children'] ?? '' ) === 'nodes' && array_keys( $tabs['attributes'] ?? [] ) === [ 'id' ]
	&& ( $tab['in'] ?? [] ) === [ 'tabs' ] && ( $tab['offers'] ?? [] ) === [ 'flow' ] && array_keys( $tab['attributes'] ?? [] ) === [ 'id', 'title' ] && ( $tab['attributes']['title']['type'] ?? '' ) === 'text' );

$group = \Nino\Components::groups( $appData )['tabs'] ?? [];
check( 'the group carries these eight tokens and no other, the width and the alignment are choices, and the weight is a number with its bounds',
	array_keys( $group['tokens'] ?? [] ) === [ 'tabs.gap', 'tabs.line', 'tabs.width', 'tabs.align', 'tab.pad', 'tab.size', 'tab.weight', 'tab.radius' ]
	&& array_column( $group['tokens'] ?? [], 'kind' ) === [ 'space', 'length', 'choice', 'choice', 'space', 'text', 'number', 'length' ]
	&& array_keys( $group['tokens']['tabs.width']['options'] ?? [] ) === [ 'auto', 'equal' ] && array_keys( $group['tokens']['tabs.align']['options'] ?? [] ) === [ 'start', 'center' ]
	&& array_filter( $group['tokens'] ?? [], static fn( array $t ): bool => isset( $t['label']['de_DE'], $t['label']['en_US'] ) === false ) === []
	&& ( $group['tokens']['tab.weight']['min'] ?? null ) === 100 && ( $group['tokens']['tab.weight']['max'] ?? null ) === 900 && ( $group['tokens']['tab.weight']['step'] ?? null ) === 100 );
$part = (string) file_get_contents( $dir. '/groups/tabs/part/part.css' );
check( 'the standard part keeps the rule of mixing and is in the style bundle', ( $group['part'] ?? false ) === true && \Nino\Components::partProblems( $part, [ 'tabs', 'tab' ] ) === []
	&& str_contains( \Nino\Modules\Assets::stylesheet( $appData, '/.cache/style.css' ), '.tabs-tab' ) === true );
// The part as a browser reads it, comments cut: the body of the block behind a prelude and the part without that block; the first :root rule; whitespace folded
$cssOf = static fn( string $file ): string => (string) preg_replace( '~/\*.*?\*/~s', '', (string) file_get_contents( $file ) );
$blockOf = static function( string $css, string $prelude ): array {
	$at = strpos( $css, $prelude. ' {' );
	if( $at === false )
		return [ '', $css ];
	$from = $at + strlen( $prelude ) + 2;
	$depth = 1;
	for( $to = $from; $to < strlen( $css ) && $depth > 0; $to++ )
		$depth += $css[$to] === '{' ? 1 : ( $css[$to] === '}' ? -1 : 0 );
	return [ trim( (string) preg_replace( '/\s+/', ' ', substr( $css, $from, $to - $from - 1 ) ) ), substr( $css, 0, $at ). substr( $css, $to ) ];
};
$rootOf = static fn( string $css ): string => preg_match( '/:root \{([^}]*)\}/', $css, $found ) === 1 ? (string) preg_replace( '/\s+/', ' ', $found[1] ) : '';
$plain = $cssOf( $dir. '/groups/tabs/part/part.css' );
[ $equal, $rest ] = $blockOf( $plain, '@container style( --tabs-width: equal )' );
check( 'the standard of the new tokens is the bar as it is: labels as wide as their text, at the start', str_contains( $rootOf( $plain ), '--tabs-width: auto;' ) === true && str_contains( $rootOf( $plain ), '--tabs-align: start;' ) === true );
check( 'equal labels are read inside the gate of their token and nowhere else', $equal === '.tabs-tab { flex: 1 1 0; text-align: center; }' && str_contains( $rest, 'flex: 1 1 0' ) === false && str_contains( $rest, 'text-align: center' ) === false );
check( 'the gate of equal labels stands after the rule of the label, which it overrides', preg_match( '/\n\.tabs-tab \{[^}]*flex: none;/', $plain, $found, PREG_OFFSET_CAPTURE ) === 1 && strpos( $plain, '@container style( --tabs-width: equal )' ) !== false && $found[0][1] < strpos( $plain, '@container style( --tabs-width: equal )' ) );
check( 'the bar is aligned with safe, so that the first label of a bar that rolls stays within reach', str_contains( $rest, '.tabs-bar { display: flex; justify-content: safe var(--tabs-align);' ) === true );
check( 'no colour is written in the part: only the brand and the page give one', preg_match( '/#[0-9a-fA-F]{3,8}\b|\brgba?\(|\bhsla?\(/', $part ) === 0 );
check( 'a state is a class of the component: tabs-is-ready and tabs-tab-is-selected, and the part has no other', preg_match_all( '/\.(tabs?[a-z-]*-is-[a-z-]+)/', $part, $states ) > 0 && array_values( array_unique( $states[1] ) ) === [ 'tabs-tab-is-selected', 'tabs-is-ready' ] );
check( 'nothing moves unless the visitor has not asked for less: a transition and a smooth roll stand inside prefers-reduced-motion: no-preference',
	preg_match( '/\btransition\b|\bscroll-behavior\b|@keyframes|\banimation\b/', (string) preg_replace( '/@media \(prefers-reduced-motion: no-preference\) \{.*?\n\}/s', '', $part ) ) === 0 );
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
$scripting = '(scripting: enabled)';
check( 'while a script is about to run, rules that stand under (scripting: enabled) hide every field after the first and the titles the bar repeats, and :target shows the field the address names',
	str_contains( $declared( $scripting, '.tabs:not(.tabs-is-ready) > .tabs-panels > .tab ~ .tab' ), 'display: none' ) === true
	&& str_contains( $declared( $scripting, '.tabs:not(.tabs-is-ready) > .tabs-panels:has(> .tab:target) > .tab:not(:target)' ), 'display: none' ) === true
	&& str_contains( $declared( $scripting, '.tabs:not(.tabs-is-ready) > .tabs-panels > .tab:target' ), 'display: block' ) === true
	&& str_contains( $declared( $scripting, '.tab-title' ), 'position: absolute' ) === true && str_contains( $declared( $scripting, '.tab-title' ), 'clip-path: inset(50%)' ) === true
	&& array_filter( $rules, static fn( array $rule ): bool => str_contains( $rule[2], 'display: none' ) === true && $rule[1] !== '.tab[hidden]' && $rule[0] !== $scripting ) === [] );
check( 'the ring of the focus on a label lies inside the bar, which rolls and so cuts off what reaches out of it, and is drawn in the ink of the ground',
	preg_match( '/outline: \d+px solid var\(--brand-ink\)/', $declared( '', '.tabs-tab:focus-visible' ) ) === 1 && preg_match( '/outline-offset: -\d+px/', $declared( '', '.tabs-tab:focus-visible' ) ) === 1 );
$line = $declared( '', '.tabs-bar' );
$chosen = $declared( '', '.tabs-tab.tabs-tab-is-selected' );
check( 'the line of the bar and the edge of the chosen label are not one colour: the chosen one is the ink of the ground, the line a mix of it with nothing, and neither is the line or the accent of the brand, which are one colour on the brand ground',
	str_contains( $chosen, 'border-bottom-color: var(--brand-ink)' ) === true && preg_match( '/box-shadow: [^;]*color-mix\( in srgb, var\(--brand-ink\) (\d+)%, transparent \)/', $line, $share ) === 1
	// The share is what keeps the two apart: at 25 % the edge stands 3.8 : 1 against the line on the brand ground, at 100 % 1 : 1 (measured in Chromium)
	&& (int) $share[1] <= 40
	&& str_contains( $line. $chosen, '--brand-line' ) === false && str_contains( $line. $chosen, '--brand-accent' ) === false );
check( 'a tool offers tabs in a column, and a tab and a loop in tabs, and a tab only in tabs', in_array( 'tabs', \Nino\Components::allowed( $appData, 'section-col' ), true ) === true && \Nino\Components::allowed( $appData, 'tabs' ) === [ 'collection', 'tab' ]
	&& in_array( 'tab', \Nino\Components::allowed( $appData, 'section-col' ), true ) === false );

// The markup: the bar first, then the fields, each under its title
$html = $draw( '[tabs][tab title="Eins"][text text="a"][/tab][tab title="Zwei"][text text="b"][/tab][/tabs]' );
check( 'the bar stands in the markup before the fields, a link to each of them, and every field has its title above its body',
	str_contains( $html, '<div class="tabs"><div class="tabs-bar"><a class="tabs-tab" href="#tabs-1-1" id="tabs-1-1-tab">Eins</a><a class="tabs-tab" href="#tabs-1-2" id="tabs-1-2-tab">Zwei</a></div><div class="tabs-panels">' ) === true
	&& str_contains( $html, '<section id="tabs-1-1" class="tab" aria-labelledby="tabs-1-1-tab"><h3 class="tab-title">Eins</h3><div class="tab-body">' ) === true
	&& strpos( $html, 'class="tabs-bar"' ) < strpos( $html, 'class="tabs-panels"' ) && substr_count( $html, '<section ' ) === 2 );
check( 'it says nothing in the log', ninoWarnings() === [] );

// Ids
check( 'a tab without an id is tabs-<set>-<place>, and a tab with one keeps it and still counts its place',
	$ids( $draw( '[tabs][tab title="a"][/tab][tab id="own" title="b"][/tab][tab title="c"][/tab][/tabs]' ) ) === [ 'tabs-1-1', 'own', 'tabs-1-3' ] );
$two = $draw( '[tabs][tab title="a"][/tab][tab title="b"][/tab][/tabs][tabs][tab title="c"][/tab][/tabs]' );
check( 'two sets of one request have different ids, which are the same on every request', $ids( $two ) === [ 'tabs-1-1', 'tabs-1-2', 'tabs-2-1' ] && $ids( $draw( '[tabs][tab title="a"][/tab][tab title="b"][/tab][/tabs][tabs][tab title="c"][/tab][/tabs]' ) ) === $ids( $two ) );
$nested = $draw( '[tabs][tab title="Aussen"][tabs][tab title="Innen"][text text="i"][/tab][/tabs][/tab][tab title="Zweiter"][/tab][/tabs]' );
check( 'a set in a field of another one numbers its own tabs, and the outer set keeps its own state when the inner one is drawn: each bar names its own fields',
	$ids( $nested ) === [ 'tabs-1-1', 'tabs-2-1', 'tabs-1-2' ] && str_contains( $nested, '<div class="tabs-bar"><a class="tabs-tab" href="#tabs-1-1" id="tabs-1-1-tab">Aussen</a><a class="tabs-tab" href="#tabs-1-2" id="tabs-1-2-tab">Zweiter</a></div>' ) === true
	&& str_contains( $nested, '<div class="tabs-bar"><a class="tabs-tab" href="#tabs-2-1" id="tabs-2-1-tab">Innen</a></div>' ) === true );
check( 'a request that has drawn other sets before carries on counting', str_contains( (string) ( static function() use ( &$appData ): string {
	unset( $appData['./nino/components/count'] );
	$drawn = \Nino\Html::renderSource( $appData, '[tabs][tab title="a"][/tab][/tabs]', \Nino\Html::context( $appData ) ). \Nino\Html::renderSource( $appData, '[tabs][tab title="b"][/tab][/tabs]', \Nino\Html::context( $appData ) );
	return $drawn;
} )(), '<section id="tabs-2-1"' ) === true );

// What a title may hold
$hostile = $draw( '[tabs][tab title="&lt;b&gt;x&lt;/b&gt; &quot;q&quot; [csrf]"][text text="a"][/tab][/tabs]' );
check( 'a title that spells a tag, a quote or a call is text in the bar and in the heading and opens nothing', str_contains( $hostile, '<b>' ) === false && str_contains( $hostile, 'name="csrf"' ) === false
	&& substr_count( $hostile, '&lt;b&gt;x&lt;/b&gt; &quot;q&quot; [csrf]' ) === 2 && str_contains( $hostile, 'id="tabs-1-1-tab">&lt;b&gt;' ) === true && str_contains( $hostile, '<h3 class="tab-title">&lt;b&gt;' ) === true );
$quote = $draw( '[tabs][tab title="a<b \"c\" & d"][/tab][/tabs]' );
check( 'a title with < and " and & is escaped once in both places', substr_count( $quote, 'a&lt;b' ) === 2 && str_contains( $quote, '<b ' ) === false && str_contains( $quote, '&amp;amp;' ) === false );
$token = $draw( '[tabs][tab title="[[bar]] [[content]] [[panel]]"][text text="body"][/tab][/tabs]' );
check( 'a title that spells the tokens of the markup is text there: the bar and the field are not filled into it', substr_count( $token, '[[bar]] [[content]] [[panel]]' ) === 2 && substr_count( $token, 'class="tabs-bar"' ) === 1 && substr_count( $token, '<p>body</p>' ) === 1 );

// What stands between the tabs
$loose = $draw( "[tabs]\n\t[tab title=\"Eins\"]\n\t\t[text text=\"a\"]\n\t[/tab]\n\t[text text=\"lose\"]\n\t[tab title=\"Zwei\"][text text=\"b\"][/tab]\n[/tabs]" );
check( 'text and whitespace between the tabs break nothing: two labels, two fields in order, and the loose text is drawn where it stands and has no label',
	substr_count( $loose, 'class="tabs-tab"' ) === 2 && $ids( $loose ) === [ 'tabs-1-1', 'tabs-1-2' ] && strpos( $loose, '>lose<' ) > strpos( $loose, 'id="tabs-1-1"' ) && strpos( $loose, '>lose<' ) < strpos( $loose, 'id="tabs-1-2"' ) );
check( 'a set with no tab draws an empty bar and no field, and says nothing in the log', str_contains( $draw( '[tabs][/tabs]' ), '<div class="tabs-bar"></div><div class="tabs-panels"></div>' ) === true && ninoWarnings() === [] );
check( 'a call may carry an id of its own on the set', str_contains( $draw( '[tabs id="set-one"][tab title="a"][/tab][/tabs]' ), '<div id="set-one" class="tabs">' ) === true );
check( 'a tab that stands alone is a field with its title and no label anywhere: it says what it is where it is drawn', str_contains( $draw( '[tab id="solo" title="Allein"][text text="a"][/tab]' ), '<section id="solo" class="tab" aria-labelledby="solo-tab"><h3 class="tab-title">Allein</h3>' ) === true
	&& str_contains( $draw( '[tab title="Allein"][/tab]' ), '<section class="tab"><h3 class="tab-title">Allein</h3>' ) === true );
ninoWarnings();

// What a tool lets stand where
$checked = static function( string $source ) use ( &$appData ): array {
	$found = \Nino\Components::check( $appData, \Nino\Html::tree( $appData, '[section-wrap][section-row][section-col]'. $source. '[/section-col][/section-row][/section-wrap]' ) );
	return array_values( array_unique( array_column( array_merge( [], ...array_values( $found ) ), 'code' ) ) );
};
check( 'tabs with tabs in it is fine in a column', $checked( '[tabs][tab title="a"][text text="a"][/tab][tab title="b"][/tab][/tabs]' ) === [] );
check( 'a tab outside tabs is refused as out of place', $checked( '[tab title="a"][text text="a"][/tab]' ) === [ 'place' ] );
check( 'tabs inside a tab is refused: a container of the flow does not stand in itself', $checked( '[tabs][tab title="a"][tabs][tab title="b"][/tab][/tabs][/tab][/tabs]' ) === [ 'self' ] );
check( 'something that is no tab inside tabs is refused as out of place', $checked( '[tabs][text text="a"][/tabs]' ) === [ 'place' ] );

// The demo and the block
$demo = (string) ( $group['demo'] ?? '' );
$drawnDemo = $draw( $demo );
check( 'the demo of the group is read without a note and draws a set of three tabs with the bar before the fields', $demo !== '' && substr_count( $drawnDemo, 'class="tabs-tab"' ) === 3 && substr_count( $drawnDemo, 'class="tab"' ) === 3 && ninoWarnings() === [] );
$block = \Nino\Blocks::get( $appData, 'tabs-simple' );
check( 'the block is listed with the feature as its origin, valid and without a missing feature; no block is rejected', is_array( $block ) === true && in_array( 'tabs', $block['features'] ?? [], true ) === true && ( $block['missing'] ?? [] ) === [] && \Nino\Blocks::rejected( $appData ) === [] );
check( 'the block has the rank 63 and an id of at most 32 characters in every call', ( $block['rank'] ?? 0 ) === 63 && preg_match_all( '/id="([^"]+)"/', (string) ( $block['source'] ?? '' ), $blockIds ) === 4
	&& array_filter( $blockIds[1], static fn( string $id ): bool => strlen( $id ) > 32 || str_starts_with( $id, 'tabs-simple' ) === false ) === [] );

// Put in a page as a tool does: the words of each source under the page and the id of the call that holds it
$lines = [];
foreach( $block['slots'] ?? [] as $slot )
	$lines['/template/page-x/'. $block['id']. ( $slot['scope'] === '' ? '' : '-'. $slot['scope'] ). '/'. substr( $slot['source'], 1 )] = $block['texts']['de_DE'][$slot['name']];
\Nino\Html::addFills( $appData, $lines, 'de_DE' );
unset( $appData['./nino/components/count'] );
$drawnBlock = \Nino\Components::render( $appData, $block['tree'], [ 'template' => 'page-x' ] );
check( 'a title read from the block is the place a-title or b-title, and it is the label in the bar and the heading of its field', array_column( $block['slots'], 'name' ) === [ 'a-title', 'a-text', 'b-title', 'b-text' ]
	&& str_contains( $drawnBlock, '<a class="tabs-tab" href="#tabs-simple-a" id="tabs-simple-a-tab">'. $block['texts']['de_DE']['a-title']. '</a>' ) === true
	&& str_contains( $drawnBlock, '<h3 class="tab-title">'. $block['texts']['de_DE']['b-title']. '</h3>' ) === true && str_contains( $drawnBlock, $block['texts']['de_DE']['b-text'] ) === true );
check( 'the block keeps its own ids, and says nothing in the log', $ids( $drawnBlock ) === [ 'tabs-simple', 'tabs-simple-a', 'tabs-simple-b' ] && str_contains( $drawnBlock, '<div id="tabs-simple-set" class="tabs">' ) === true && ninoWarnings() === [] );
$texts = [];
foreach( [ 'de_DE', 'en_US' ] as $locale )
	$texts[$locale] = array_keys( (array) json_decode( (string) file_get_contents( $dir. '/blocks/tabs-simple/text/'. $locale. '.json' ), true ) );
check( 'the block has the same four texts in both languages', $texts['de_DE'] === $texts['en_US'] && count( $texts['de_DE'] ) === 4 );

// Tabs from a loop: every round is a tab that reports itself like a tab written by hand
$loop = $draw( '[tabs][collection /_placeholder limit="6"][tab title=".title"][text .text][/tab][/collection][/tabs]' );
preg_match_all( '/<a class="tabs-tab" href="#([^"]*)" id="[^"]*-tab">([^<]*)<\/a>/', $loop, $labels );
check( 'a loop of six in tabs draws six fields with six distinct ids tabs-1-1 to tabs-1-6 in the panels, directly below them',
	$ids( $loop ) === [ 'tabs-1-1', 'tabs-1-2', 'tabs-1-3', 'tabs-1-4', 'tabs-1-5', 'tabs-1-6' ] && substr_count( $loop, '<section ' ) === 6 && substr_count( $loop, 'class="tabs-panels"><section ' ) === 1
	&& substr_count( $loop, '</section><section ' ) === 5 && str_ends_with( $loop, '</section></div></div>' ) === true && str_contains( $loop, 'collection-item' ) === false );
check( 'the bar of a loop has six labels, in the order of the rounds, each pointing to its field and each with the title of its element', $labels[1] === $ids( $loop ) && substr_count( $loop, 'class="tabs-tab"' ) === 6
	&& count( array_unique( $labels[2] ) ) === 6 && $labels[2][0] === 'Harbour Lights' && str_contains( $loop, '<h3 class="tab-title">'. $labels[2][5]. '</h3>' ) === true
	&& preg_match_all( '/aria-labelledby="(tabs-1-\d)-tab"/', $loop, $named ) === 6 && $named[1] === $ids( $loop ) );
check( 'an id on a tab in a loop is dropped by the loop: the tabs take their numbers', $ids( $draw( '[tabs][collection /_placeholder limit="2"][tab id="own" title=".title"][/tab][/collection][/tabs]' ) ) === [ 'tabs-1-1', 'tabs-1-2' ] );
check( 'tabs written by hand, a loop and a last tab written by hand count on without a duplicate, and the bar names all of them in order',
	( static function() use ( $draw, $ids ): bool {
		$mixed = $draw( '[tabs][tab title="Erst"][/tab][collection /_placeholder limit="2"][tab title=".title"][/tab][/collection][tab title="Letzt"][/tab][/tabs]' );
		preg_match_all( '/id="[^"]*-tab">([^<]*)</', $mixed, $titles );
		return $ids( $mixed ) === [ 'tabs-1-1', 'tabs-1-2', 'tabs-1-3', 'tabs-1-4' ] && $titles[1] === [ 'Erst', 'Harbour Lights', 'Atlas of Quiet Places', 'Letzt' ];
	} )() );
$filtered = $draw( '[collection-filter by=".title"][tabs][collection /_placeholder limit="3"][tab title=".title"][/tab][/collection][/tabs][/collection-filter]' );
preg_match( '/<div class="tabs-panels">(.*?)<\/div><\/div>/s', $filtered, $inside );
check( 'the same set inside a filter draws its fields as direct children of the panels as without it, with their ids and all labels',
	$ids( $filtered ) === [ 'tabs-1-1', 'tabs-1-2', 'tabs-1-3' ] && substr_count( $filtered, 'class="tabs-tab"' ) === 3 && str_contains( $filtered, 'collection-item' ) === false
	&& substr_count( (string) ( $inside[1] ?? '' ), '</section><section ' ) === 2 && str_starts_with( (string) ( $inside[1] ?? '' ), '<section ' ) === true );
check( 'an empty loop in a set writes its empty text in the panels and no label, as an empty set writes an empty bar',
	str_contains( $draw( '[tabs][collection /_placeholder query="category=Gibtsnicht" empty="Nichts"][tab title=".title"][/tab][/collection][/tabs]' ), '<div class="tabs-bar"></div><div class="tabs-panels"><p class="collection-empty">Nichts</p></div>' ) === true );
$deep = $draw( '[tabs][collection /_placeholder limit="2"][tab title=".title"][tabs][tab title="Innen"][/tab][/tabs][/tab][/collection][/tabs]' );
check( 'a set in a field of a loop keeps the ids and the bar of both sets: the outer tabs are tabs-1-1 and tabs-1-2, each inner set has its own count',
	$ids( $deep ) === [ 'tabs-1-1', 'tabs-2-1', 'tabs-1-2', 'tabs-3-1' ] && substr_count( $deep, 'class="tabs-bar"><a class="tabs-tab" href="#tabs-2-1"' ) === 1
	&& str_contains( $deep, '<div class="tabs-bar"><a class="tabs-tab" href="#tabs-1-1" id="tabs-1-1-tab">Harbour Lights</a><a class="tabs-tab" href="#tabs-1-2" id="tabs-1-2-tab">Atlas of Quiet Places</a></div>' ) === true );
check( 'it says nothing in the log', ninoWarnings() === [] );

// Every drawing of tabs written by hand, as recorded before the loop: the bytes are the same
$recorded = [
	'[tabs][tab title="Eins"][text text="a"][/tab][tab title="Zwei"][text text="b"][/tab][/tabs]' => '380f27540b30e23f6780615016f9ffac40d6f4de84aa75a529d76ec777f2ec93',
	'[tabs][tab title="a"][/tab][tab id="own" title="b"][/tab][tab title="c"][/tab][/tabs]' => 'db9eeac4e3b0a8b1aef30a7a139c0f430604427f78755ded4885a0f9085a1fe3',
	'[tabs][tab title="a"][/tab][tab title="b"][/tab][/tabs][tabs][tab title="c"][/tab][/tabs]' => '23451b33d93398d67c35b871b8f699a77f2d353c4e90525aee9c10db919b308c',
	'[tabs][tab title="Aussen"][tabs][tab title="Innen"][text text="i"][/tab][/tabs][/tab][tab title="Zweiter"][/tab][/tabs]' => 'a0a3362d3c22fc3eaa4460152f29cce5bb33fed60d7b6238f82f53eb143bf625',
	'[tabs][tab title="&lt;b&gt;x&lt;/b&gt; &quot;q&quot; [csrf]"][text text="a"][/tab][/tabs]' => 'b6623dbc34fbe44df94486ca322020b0ccf2fad4bc43052b820d848a5906f419',
	'[tabs][tab title="a<b \"c\" & d"][/tab][/tabs]' => '00ff00e30f5e035591da321d07bd3041549658a41de3ba70c1f3650093b246e0',
	'[tabs][tab title="[[bar]] [[content]] [[panel]]"][text text="body"][/tab][/tabs]' => '9f53b564cac083ab9d0aa8cd9944081bc83e275382429074a8f65e7feddfb7a8',
	"[tabs]\n\t[tab title=\"Eins\"]\n\t\t[text text=\"a\"]\n\t[/tab]\n\t[text text=\"lose\"]\n\t[tab title=\"Zwei\"][text text=\"b\"][/tab]\n[/tabs]" => '2f9b56f797873bffb014748fb93c4196498fe4bd6b5591ef1092e480d65c52ea',
	'[tabs][/tabs]' => '9d149a7c20d9af2ccaad8678c446ca882f667752bd6501d28f7cdea8fb46c0ae',
	'[tabs id="set-one"][tab title="a"][/tab][/tabs]' => 'd78dff45aef1d6fd68f5be87a991936a2b4da978c5669d83826017141ce4a5fe',
	'[tab id="solo" title="Allein"][text text="a"][/tab]' => '16d2646f3f933546444b6136dd913a9d66a350a04253ca62b4de4e90143e01a7',
	'[tab title="Allein"][/tab]' => '2068a87e210af77b2bd92c9b54bf334311ba7317d24c1d64735668cdbcc11445',
	'[tabs][text text="vor"][tab title="A"][tabs][tab title="B"][tabs][tab title="C"][/tab][/tabs][/tab][/tabs][/tab][tab title="D"][/tab][/tabs]' => 'b3a6965b29a5e35434649455d8ddc0927cfdcc2fb3a87f7c68e374004237c5b4',
	'[tabs][tab title="A"][/tab][tabs][tab title="X"][/tab][/tabs][tab title="B"][/tab][/tabs]' => 'e4437046ece32a7071231179012c9271adf2f25dd204475d76f5cbd38557eb1a',
	$demo => '6978d975caa031a5bbfa831b91c641ef454291aa4613ec9e54d9c083dbaca708',
];
$moved = [];
foreach( $recorded as $source => $hash )
	if( hash( 'sha256', $draw( (string) $source ) ) !== $hash )
		$moved[] = substr( (string) $source, 0, 40 );
check( 'sixteen drawings of tabs written by hand, among them nested sets, loose text and a solo tab, have the same bytes as recorded: '. ( $moved === [] ? 'none moved' : implode( ' | ', $moved ) ), $moved === [] && count( $recorded ) === 15 );
check( 'the drawing of the block is the same bytes as recorded', hash( 'sha256', $drawnBlock ) === '6e2595904b464261c31160c27ea92b9abbfafb4964a1ed6fb53d15ef89130c4e' );
ninoWarnings();

// The register: a loop of tabs stands in tabs, and only what tabs holds stands in that loop
check( 'a loop of tabs inside tabs is fine in a column, beside tabs written by hand too', $checked( '[tabs][collection /_placeholder limit="3"][tab title=".title"][text .text][/tab][/collection][/tabs]' ) === []
	&& $checked( '[tabs][tab title="a"][/tab][collection /_placeholder limit="3"][tab title=".title"][/tab][/collection][/tabs]' ) === [] );
$refused = static function( string $source ) use ( &$appData ): array {
	$found = \Nino\Components::check( $appData, \Nino\Html::tree( $appData, '[section-wrap][section-row][section-col]'. $source. '[/section-col][/section-row][/section-wrap]' ) );
	return array_values( array_unique( array_column( array_merge( [], ...array_values( $found ) ), 'detail' ) ) );
};
check( 'text written directly in a loop in tabs is refused as out of place, and it is the text that is refused and not the loop; a tab in a loop outside tabs is refused too',
	$checked( '[tabs][collection /_placeholder limit="3"][text .text][/collection][/tabs]' ) === [ 'place' ] && $refused( '[tabs][collection /_placeholder limit="3"][text .text][/collection][/tabs]' ) === [ 'text' ]
	&& $checked( '[collection /_placeholder limit="3"][tab title=".title"][/tab][/collection]' ) === [ 'place' ] );

// Where the feature is off the call draws nothing
$off = ninoSandbox( 'tabs-off' );
\Nino\Html::init( $off );
\Nino\Features::registerComponents( $off );
check( 'where the feature is off the call draws nothing', \Nino\Html::renderSource( $off, '[tabs][tab title="a"][/tab][/tabs]', \Nino\Html::context( $off ) ) === '' );
$ignored = ninoWarnings();

// Nothing of the old vocabulary is left in the folder
$old = [];
foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) ) as $file )
	if( str_contains( (string) $file, '/tests/' ) === false && preg_match( '/Feature::shortcode|addShortcode|Modules\\\\Components|nino-tabs|--color-|--space-[0-9]|--radius-|--fontsize-|--text-[0-9]/', (string) file_get_contents( (string) $file ) ) === 1 )
		$old[] = (string) $file;
check( 'no file of the feature names the vocabulary of Nino 1', $old === [] && is_dir( $dir. '/design' ) === false && is_dir( $dir. '/templates' ) === false );

// The script runs over the kernel's stand-in of a page (tabs-js-smoke.js)
$node = function_exists( 'shell_exec' ) === true ? trim( (string) @shell_exec( 'command -v node 2>/dev/null' ) ) : '';
if( $node === '' || function_exists( 'exec' ) === false )
	echo "  --  - node is not available here: tabs-js-smoke.js was NOT run\n";
else {
	$output = [];
	$exit = 1;
	exec( 'NINO_ROOT='. escapeshellarg( $root ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( __DIR__. '/tabs-js-smoke.js' ). ' 2>&1', $output, $exit );
	check( 'tabs-js-smoke.js passes - '. ( $output === [] ? 'no output' : end( $output ) ), $exit === 0 );
}

ninoDone( $appData );

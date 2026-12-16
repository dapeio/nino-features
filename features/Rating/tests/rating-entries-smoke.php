<?php
declare(strict_types=1);

/**
 *	Nino
 *	rating-entries-smoke.php	The test of the element type of the feature Rating and of what draws it: the type the unit installs (no entry, and an
 *														existing type is left as it is), the choice of an entry, any visible one, a list sorted by position, date, score or
 *														at random with its limit, what an entry that is hidden, invalid or missing draws, what the fields of an entry may spell,
 *														the text in the language of the page, the fixed attributes that stay what they were, the feature off. A page is a real
 *														request of the site, answered by the whole of the request of the kernel (\Nino\request()).
 *
 *	Usage: php features/Rating/tests/rating-entries-smoke.php
 *	       NINO_ROOT=../nino php features/Rating/tests/rating-entries-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

/*	The rules of size read the standard part as the browser reads it: the value of a property, a length in px	*/
// The value the last declaration of a property in the body of a rule gives - the last one wins, as in the browser; '' where there is none
function cssValue( string $body, string $property ): string {
	return preg_match_all( '/(?:^|[;{\s])'. preg_quote( $property, '/' ). ':\s*([^;]+)(?:;|$)/', $body, $found ) > 0 ? trim( (string) end( $found[1] ) ) : '';
}
// A length of px or rem in px (the root size of the browser is 16px); NAN for anything else
function lengthPx( string $value ): float {
	return preg_match( '/^(-?\d*\.?\d+)(px|rem)$/', trim( $value ), $length ) === 1 ? (float) $length[1] * ( $length[2] === 'rem' ? 16 : 1 ) : NAN;
}

$dir = dirname( __DIR__ );
$type = require $dir. '/install/rating.php';
// The words the unit delivers, and the sentence and the count of votes a page draws from them
$unit = [ 'de_DE' => require $dir. '/install/text/de_DE.php', 'en_US' => require $dir. '/install/text/en_US.php' ];
$said = static fn( string $locale, string $score ): string => htmlspecialchars( str_replace( '{score}', $score, $unit[$locale]['[[/feature/rating/score/said]]'] ), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
$votes = static fn( string $locale, int $count, string $number ): string => htmlspecialchars( str_replace( '{count}', $number, $unit[$locale][$count === 1 ? '[[/feature/rating/count/one]]' : '[[/feature/rating/count/many]]'] ), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );

/**
 *	A project with Basis and the feature on and a page of its own for every call the suite draws
 *
 *	@param		string		$name
 *	@param		array			$pages				word => source
 *	@param		callable|null	$before				Called with the app data before the feature is switched on: the project's own files
 *
 *	@return 	array											The app data of the sandbox
 */
function entriesSite( string $name, array $pages, ?callable $before = null ): array {

	$site = ninoSandbox( $name );
	$sandbox = ninoSandboxDir( $site );
	mkdir( $sandbox. '/private', 0755, true );
	mkdir( $sandbox. '/public', 0755, true );
	\Nino\Features::activate( $site, 'basis' );

	if( $before !== null )
		$before( $site );

	\Nino\Features::activate( $site, 'rating' );

	\Nino\Filesystem::mutate( $site, '/config.php', static function( array $config ) use ( $pages ): array {

		foreach( $pages as $word => $source )
			$config['/nino/http/routes']['GET://'. $word] = [ 'uri' => '/'. $word, 'body' => $source, 'statusCode' => 200 ];

		return $config;
	} );

	$site['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/modules'] ?? [] );
	$site['/nino/features'] = (array) ( \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/features'] ?? [] );
	ninoWarnings();

	return $site;
}

/** One request for an address answered by the whole of the request of the kernel; the body, 'status <n>' for another status than 200 */
function entriesGet( string $sandbox, string $uri, ?callable $prepare = null ): string {

	$_SESSION = [];
	$appData = [ './nino/uid' => $sandbox ];
	\Nino\AppData::prepare( $appData );

	foreach( [ 'path' => $sandbox, 'configpath' => $sandbox. '/private', 'contentpath' => $sandbox. '/private', 'publicpath' => $sandbox. '/public' ] as $name => $value )
		$appData['./nino/filesystem/'. $name] = $value;

	$appData['./nino/test/sandbox'] = $sandbox;
	\Nino\Filesystem::init( $appData );
	\Nino\AppData::init( $appData );
	$appData['/nino/dir'] = '';
	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements' ], (array) ( $appData['/nino/modules'] ?? [] ) ) ) );
	\Nino\Locales::init( $appData );
	\Nino\Csrf::init( $appData );
	\Nino\Html::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
	$appData['/nino/locales/native'] = 'de_DE';
	$appData['/nino/locales/available'] = [ 'de_DE', 'en_US' ];
	$appData['./nino/locales/current'] = 'de_DE';
	$appData['./nino/jstext/nonce'] = str_repeat( 'a', 32 );

	if( $prepare !== null )
		$prepare( $appData );

	$request = \Nino\request( $appData, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'example.com', 'HTTPS' => 'on' ] );
	$response = $request['/nino/http/response'];

	return $response['statusCode'] === 200 ? (string) ( $response['body'] ?? '' ) : 'status '. $response['statusCode'];
}

$inEnglish = static function( array &$appData ): void {
	$appData['./nino/locales/current'] = 'en_US';
};
$preview = static function( array &$appData ): void {
	$appData['./nino/preview/held'] = [ 'kind' => 'builder', 'token' => 'probe' ];
};

$wild = '"><script>alert(1)</script> [csrf] [[/project/company/general/name]] <img src=x onerror=y>';
// The entries of the project: global fields in the bucket of every language, the text in the buckets of the languages
$entries = [
	'anna'		=> [ 'title' => 'Anna', 'score' => 4.8, 'label' => 'bei Google', 'link' => 'https://example.com/a?x=1&y=2', 'date' => '2026-03-01', 'count' => 127, 'order' => 20 ],
	'ben'			=> [ 'title' => 'Ben', 'score' => 4.0, 'date' => '2026-05-01', 'count' => 1, 'order' => 10 ],
	'cora'		=> [ 'title' => 'Cora', 'score' => 4.8, 'order' => 30 ],
	'dora'		=> [ 'title' => 'Dora', 'score' => 5, 'date' => '2026-01-01', 'order' => 0 ],
	'eli'			=> [ 'title' => 'Eli', 'score' => 5, 'order' => 5, 'hidden' => true ],
	'fritz'		=> [ 'title' => 'Fritz', 'score' => 9, 'order' => 1 ],
	'gina'		=> [ 'title' => 'Gina', 'score' => 2.5, 'date' => '2026-05-01', 'order' => 15 ],
	'wild'		=> [ 'title' => $wild, 'score' => 3, 'label' => $wild, 'link' => 'javascript:alert(1)', 'order' => 40 ],
	'wildlink'	=> [ 'title' => 'Wildlink', 'score' => 1, 'label' => 'Quelle', 'link' => '"><script>', 'order' => 50 ],
	'nan'			=> [ 'title' => 'Nan', 'score' => 4.85, 'order' => 2 ],
	'minus'		=> [ 'title' => 'Minus', 'score' => -1, 'order' => 3 ],
	'random'	=> [ 'title' => 'Random', 'score' => 5, 'order' => 4 ],
];
$visible = [ 'anna', 'ben', 'cora', 'dora', 'gina', 'wild', 'wildlink' ];
$write = static function( array &$site, array $rows, array $texts = [] ) use ( $type ): void {

	$data = $type;
	$data['*'] = [ '*' => [ 'hidden' => false ] ] + $rows;
	foreach( $texts as $locale => $byId )
		$data[$locale] = $byId;
	\Nino\Filesystem::putFileContent( $site, '/elements/rating.php', $data );
};
$texts = [
	'de_DE' => [ 'anna' => [ 'text' => "Sehr gut.\nZweite Zeile." ], 'wild' => [ 'text' => $wild ] ],
	'en_US' => [ 'anna' => [ 'text' => 'Very good.' ], 'ben' => [ 'text' => 'Only in English.' ] ],
];

// What a page draws is a call; the pages that need no variation are all made here
$pages = [
	'anna'			=> '[rating-entry entry="anna" show="both"]',
	'ben'				=> '[rating-entry entry="ben"]',
	'cora'			=> '[rating-entry entry="cora"]',
	'stars'			=> '[rating-entry entry="anna" show="stars"]',
	'value'			=> '[rating-entry entry="anna" show="value"]',
	'fixedwins'	=> '[rating-entry entry="anna" score="1" count="9" label="fest" href="https://example.org"]',
	'eli'				=> '[rating-entry entry="eli"]',
	'fritz'			=> '[rating-entry entry="fritz"]',
	'nan'				=> '[rating-entry entry="nan"]',
	'minus'			=> '[rating-entry entry="minus"]',
	'ghost'			=> '[rating-entry entry="ghost"]',
	'ghostfixed'=> '[rating-entry entry="ghost" score="4.8" count="127" label="fest" href="https://example.com"]',
	'nochoice'	=> '[rating-entry]',
	'nochoicefixed'	=> '[rating-entry score="4.8" label="fest"]',
	'oldcall'		=> '[rating score="4.8" label="fest" entry="anna"]',
	'oldghost'	=> '[rating score="4.8" label="fest" entry="weg"]',
	'plainfixed'=> '[rating score="4.8" label="fest"]',
	'wild'			=> '[rating-entry entry="wild"]',
	'wildlink'	=> '[rating-entry entry="wildlink"]',
	'random'		=> '[rating-entry entry="random"]',
	'fixed'			=> '[rating score="4.8" count="127" label="bei Google" href="https://example.com/x?a=1&b=2"]',
	'order'			=> '[ratings sort="order" limit="0"]',
	'date'			=> '[ratings sort="date" limit="0"]',
	'score'			=> '[ratings sort="score" limit="0"]',
	'default'		=> '[ratings]',
	'one'				=> '[ratings limit="1"]',
	'big'				=> '[ratings limit="100"]',
	'over'			=> '[ratings limit="101" sort="order"]',
	'below'			=> '[ratings limit="-4" sort="order"]',
	'word'			=> '[ratings limit="viele"]',
	'badsort'		=> '[ratings sort="bogus" limit="0"]',
	'rand3'			=> '[ratings sort="random" limit="3"]',
	'rand0'			=> '[ratings sort="random" limit="0"]',
	'rand1'			=> '[ratings sort="random" limit="1"]',
	'stars-list'=> '[ratings sort="order" limit="2" show="stars"]',
	'loop'			=> '[elements /rating query="title=Anna"][rating score="[[score]]"][/elements]',
	'loopdot'		=> '[elements /rating query="title=Anna"][rating score=".score"][/elements]',
	'among'			=> 'vor [rating-entry entry="ben"] nach',
	'plain'			=> '[section-wrap ground="base"][section-row][section-col][section-title tag="h2" text="Hallo"][/section-col][/section-row][/section-wrap]',
	'page'			=> '[template /templates/html-header]Hallo[template /templates/html-footer]',
];
$site = entriesSite( 'rating-entries', $pages );
$sandbox = ninoSandboxDir( $site );
$write( $site, $entries, $texts );
$get = static fn( string $word, ?callable $prepare = null ): string => entriesGet( $sandbox, '/'. $word, $prepare );
// The names a body shows, in order, and the sentences of its ratings
$names = static function( string $body ): array {
	preg_match_all( '/<span class="rating-name">(.*?)<\/span>/', $body, $found );
	return array_map( static fn( string $n ): string => strtolower( $n ), $found[1] );
};

echo "A. The type, the unit and the schema\n";

$fresh = ninoSandbox( 'rating-entries-fresh' );
mkdir( ninoSandboxDir( $fresh ). '/private', 0755, true );
\Nino\Features::activate( $fresh, 'basis' );
check( 'the feature switched on puts the type Ratings into the project: the model of the file, the one row of defaults and no entry',
	\Nino\Features::activate( $fresh, 'rating' ) === true && \Nino\Filesystem::getFileContent( $fresh, '/elements/rating.php', false ) === $type && array_keys( $type['*'] ) === [ '*' ] && ( $type['*']['*'] ?? null ) === [ 'hidden' => false ] );
check( 'the panel limits the length of what is typed: the name 120, the text 1000, the source 120 and the link 500 signs',
	array_map( static fn( string $field ): int => (int) ( $type['model'][$field]['maxlength'] ?? 0 ), [ 'title', 'text', 'label', 'link' ] ) === [ 120, 1000, 120, 500 ] );
check( 'the model has these nine fields and the title and the score are required, the text is per language and keeps its line breaks, the position is a whole number, the date a date',
	array_keys( $type['model'] ) === [ 'title', 'score', 'text', 'label', 'link', 'date', 'count', 'order', 'hidden' ] && ( $type['model']['title']['required'] ?? null ) === true && ( $type['model']['score']['required'] ?? null ) === true
	&& $type['model']['score']['type'] === 'double' && ( $type['model']['text']['locale'] ?? null ) === true && ( $type['model']['text']['breaks'] ?? null ) === true && $type['model']['order']['type'] === 'integer'
	&& $type['model']['date']['type'] === 'date' && $type['model']['count']['type'] === 'integer' && $type['model']['hidden']['type'] === 'boolean' && ( $type['model']['label']['locale'] ?? false ) === false );

$own = ninoSandbox( 'rating-entries-own' );
mkdir( ninoSandboxDir( $own ). '/private', 0755, true );
\Nino\Features::activate( $own, 'basis' );
$mine = [ 'title' => 'Meine', 'model' => [ 'title' => [ 'type' => 'string' ] ], '*' => [ '*' => [], 'x' => [ 'title' => 'Mein Eintrag' ] ] ];
\Nino\Filesystem::putFileContent( $own, '/elements/rating.php', $mine );
\Nino\Features::activate( $own, 'rating' );
check( 'a type of the project with that name is left as it is: the unit overwrites nothing', \Nino\Filesystem::getFileContent( $own, '/elements/rating.php', false ) === $mine );

$withData = ninoSandbox( 'rating-entries-off' );
mkdir( ninoSandboxDir( $withData ). '/private', 0755, true );
\Nino\Features::activate( $withData, 'basis' );
\Nino\Features::activate( $withData, 'rating' );
$write( $withData, $entries, $texts );
$before = \Nino\Filesystem::getFileContent( $withData, '/elements/rating.php', false );
check( 'the feature switched off leaves the type and its entries as they are', \Nino\Features::deactivate( $withData, 'rating' ) === true && \Nino\Filesystem::getFileContent( $withData, '/elements/rating.php', false ) === $before && is_array( $before ) === true && isset( $before['*']['anna'] ) === true );

$appData = $site;
\Nino\Html::init( $appData );
\Nino\Features::registerAssets( $appData );
\Nino\Features::registerComponents( $appData );
\Nino\Modules::callModules( $appData, 'init' );
\Nino\Features::registerParts( $appData );
$log = ninoWarnings();
check( 'the folders are read without a reason and the register says nothing in the log', \Nino\Features::componentProblems( $appData, 'rating' ) === [] && $log === [] );
$schemas = \Nino\Components::components( $appData );
$single = $schemas['rating-entry'] ?? [];
$entry = $single['attributes']['entry'] ?? [];
check( 'rating has the five attributes of the fixed values and no entry: a call with an entry has a component of its own, rating-entry',
	array_keys( $schemas['rating']['attributes'] ?? [] ) === [ 'score', 'count', 'label', 'href', 'show' ] && isset( $schemas['rating']['attributes']['entry'] ) === false );
check( 'rating-entry is a component of the group rating in the flow, labelled Einzelne Bewertung and Single rating, with an icon of the table, and has entry (a choice that is no class and starts on nothing) and show as rating has it, and no other attribute',
	( $single['group'] ?? '' ) === 'rating' && ( $single['in'] ?? [] ) === [ 'flow' ] && ( $single['label']['de_DE'] ?? '' ) === 'Einzelne Bewertung' && ( $single['label']['en_US'] ?? '' ) === 'Single rating' && in_array( $single['icon'] ?? '', \Nino\Components::ICONS, true ) === true
	&& array_keys( $single['attributes'] ?? [] ) === [ 'entry', 'show' ] && $entry['type'] === 'choice' && $entry['default'] === '' && ( $entry['class'] ?? null ) === false && isset( $entry['label']['de_DE'], $entry['label']['en_US'], $entry['hint']['de_DE'], $entry['hint']['en_US'] ) === true
	&& ( $single['attributes']['show']['options'] ?? [] ) === [ 'stars', 'both', 'value' ] && ( $single['attributes']['show']['default'] ?? '' ) === 'both' && ( $single['attributes']['show']['class'] ?? null ) === false );
check( 'a tool offers the single rating in a column', in_array( 'rating-entry', \Nino\Components::allowed( $appData, 'section-col' ), true ) === true );
$list = $schemas['ratings'] ?? [];
check( 'ratings is a component of the group rating in the flow with a label in both languages, an icon of the table, and sort, limit and show with labels in both languages: sort is order, date, score or random and starts on order, limit starts on 3 and is 0 to 100, show is as rating has it',
	( $list['group'] ?? '' ) === 'rating' && ( $list['in'] ?? [] ) === [ 'flow' ] && isset( $list['label']['de_DE'], $list['label']['en_US'] ) === true && in_array( $list['icon'] ?? '', \Nino\Components::ICONS, true ) === true
	&& array_keys( $list['attributes'] ?? [] ) === [ 'sort', 'limit', 'show' ] && ( $list['attributes']['sort']['options'] ?? [] ) === [ 'order', 'date', 'score', 'random' ] && ( $list['attributes']['sort']['default'] ?? '' ) === 'order'
	&& ( $list['attributes']['limit']['default'] ?? null ) === 3 && ( $list['attributes']['limit']['min'] ?? null ) === 0 && ( $list['attributes']['limit']['max'] ?? null ) === 100 && ( $list['attributes']['show']['options'] ?? [] ) === [ 'stars', 'both', 'value' ]
	&& array_filter( $list['attributes'] ?? [], static fn( array $a ): bool => isset( $a['label']['de_DE'], $a['label']['en_US'] ) === false || ( $a['class'] ?? null ) !== false ) === [] );
check( 'a tool offers the list in a column', in_array( 'ratings', \Nino\Components::allowed( $appData, 'section-col' ), true ) === true );
$options = \Nino\Modules\Rating::entryOptions( $appData, 'entry' );
check( 'the choice offers no choice first, then random, then every entry by its position with its name - a hidden one and ones with a score that is none among them, so that the register keeps them - and not the entry named random',
	array_keys( $options ) === [ '', 'random', 'fritz', 'nan', 'minus', 'eli', 'ben', 'gina', 'anna', 'cora', 'wild', 'wildlink', 'dora' ]
	&& $options['anna'] === 'Anna' && isset( $options['random'] ) === true && is_array( $options['random'] ) === true );

$part = (string) preg_replace( '~/\*.*?\*/~s', '', (string) file_get_contents( $dir. '/groups/rating/part/part.css' ) );
$rule = static function( string $selector ) use ( $part ): string {
	return preg_match( '/(?:^|\})\s*'. preg_quote( $selector, '/' ). '\s*\{([^}]*)\}/', $part, $found ) === 1 ? $found[1] : '';
};
// The text of an entry keeps the line breaks it was written with; the columns of the list fill the line, each at least the width of a card and never wider than the line, so that the list is one column where the line is narrower than a card
check( 'the part gives the text its line breaks (pre-line), and the list is a grid of columns at least as wide as a card that is one column where the line is narrow',
	cssValue( $rule( '.rating-text' ), 'white-space' ) === 'pre-line' && cssValue( $rule( '.ratings' ), 'display' ) === 'grid'
	&& preg_match( '/^repeat\(\s*auto-fit,\s*minmax\(\s*min\(\s*100%,\s*(\S+)\s*\),\s*1fr\s*\)\s*\)$/', cssValue( $rule( '.ratings' ), 'grid-template-columns' ), $card ) === 1 && lengthPx( $card[1] ) > 0 );
check( 'the stars, the score, the votes and the name are held apart by the gap token, as far as something follows, and a link of a source is in the colour of its text, the votes in the quiet one',
	str_contains( $rule( '.rating-stars, .rating-value:not( :last-child ), .rating-count:not( :last-child ), .rating-name:not( :last-child )' ), 'margin-inline-end: var(--rating-gap)' ) === true
	&& str_contains( $rule( '.rating-link' ), 'color: inherit' ) === true && str_contains( $rule( '.rating-count' ), 'color: var(--brand-ink-quiet)' ) === true && str_contains( $rule( '.rating-text' ), 'margin-block: var(--rating-gap)' ) === true );
check( 'the list brings no token of its own and writes no colour: the first :root rule still holds the three tokens of the group, and the gap of the grid is a token of the page',
	preg_match_all( '/--rating-[a-z]+:/', $rule( ':root' ) ) === 3 && str_contains( $rule( '.ratings' ), 'gap: var(--page-space-3)' ) === true && preg_match( '/#[0-9a-fA-F]{3,8}\b|\brgba?\(|\bhsla?\(/', $part ) === 0 );
check( 'the demo of the group draws the fixed calls, a single rating and the list, so that they are shown beside each other where there are no entries', substr_count( (string) file_get_contents( $dir. '/groups/rating/demo.tpl' ), '[rating ' ) === 3 && substr_count( (string) file_get_contents( $dir. '/groups/rating/demo.tpl' ), '[ratings ' ) === 1 && substr_count( (string) file_get_contents( $dir. '/groups/rating/demo.tpl' ), '[rating-entry ' ) === 1 );

echo "\nB. One entry\n";

$star = static function( string $fill ): string {
	$d = 'M12 3.4L14.35 9.66L21.04 9.96L15.8 14.14L17.58 20.59L12 16.9L6.42 20.59L8.2 14.14L2.96 9.96L9.65 9.66Z';
	return '<svg class="rating-star rating-star--'. $fill. '" viewBox="0 0 24 24" focusable="false"><path class="rating-star-fill" d="'. $d. '"/><path d="'. $d. '"/></svg>';
};
$stars = static fn( string ...$fills ): string => '<span class="rating-stars" aria-hidden="true">'. implode( '', array_map( $star, $fills ) ). '</span>';
$anna = '<div class="rating">'. $stars( 'full', 'full', 'full', 'full', 'full' ). '<span class="rating-value">'. $said( 'de_DE', '4,8' ). '</span><span class="rating-text">Sehr gut.'."\n".'Zweite Zeile.</span> <span class="rating-name">Anna</span> <span class="rating-count">'. $votes( 'de_DE', 127, '127' ). '</span> <span class="rating-by"><a class="rating-link" href="https://example.com/a?x=1&amp;y=2">bei Google</a></span></div>';
check( 'an entry is drawn whole: the stars and the score, then the text with its line break, the name, the votes and the source with its link, each escaped once', $get( 'anna' ) === $anna );
check( 'a look of the single rating keeps its class beside the class rating, so that the rules of the list and those of the look both apply',
	str_starts_with( \Nino\Modules\Rating::componentRatingEntry( $appData, [ 'class' => 'rating-entry rating-entry--look-card', 'entry' => 'anna', 'show' => 'both' ], '', [] ), '<div class="rating rating-entry--look-card">' ) === true );
check( 'in English the sentence, the votes and the text are English, and the number has a point', str_contains( $get( 'anna', $inEnglish ), '<span class="rating-value">'. $said( 'en_US', '4.8' ). '</span><span class="rating-text">Very good.</span>' ) === true && str_contains( $get( 'anna', $inEnglish ), $votes( 'en_US', 127, '127' ) ) === true
	&& $unit['en_US']['[[/feature/rating/score/said]]'] !== $unit['de_DE']['[[/feature/rating/score/said]]'] && $unit['en_US']['[[/feature/rating/count/many]]'] !== $unit['de_DE']['[[/feature/rating/count/many]]'] );
check( 'a text that only another language has is drawn in that one, and the tag of its language stands on it', str_contains( $get( 'ben' ), '<span class="rating-text" lang="en-US">Only in English.</span>' ) === true && str_contains( $get( 'ben', $inEnglish ), '<span class="rating-text">Only in English.</span>' ) === true );
check( 'empty fields leave no shell: an entry with a score and a name only is the stars, the sentence and the name - no text, no votes, no source, no empty tag',
	$get( 'cora' ) === '<div class="rating">'. $stars( 'full', 'full', 'full', 'full', 'full' ). '<span class="rating-value">'. $said( 'de_DE', '4,8' ). '</span> <span class="rating-name">Cora</span></div>' );
check( 'one vote is the singular', str_contains( $get( 'ben' ), '<span class="rating-count">'. $votes( 'de_DE', 1, '1' ). '</span>' ) === true && $votes( 'de_DE', 1, '1' ) !== $votes( 'de_DE', 2, '1' ) );
check( 'show works on an entry: stars hide the sentence for the eye and keep it for a screen reader, value draws no star',
	str_contains( $get( 'stars' ), '<span class="rating-said">'. $said( 'de_DE', '4,8' ). '</span>' ) === true && str_contains( $get( 'stars' ), 'class="rating-stars"' ) === true
	&& str_contains( $get( 'value' ), 'class="rating-stars"' ) === false && str_contains( $get( 'value' ), '<span class="rating-value">'. $said( 'de_DE', '4,8' ). '</span>' ) === true );
check( 'with an entry the fixed attributes do not apply: score, votes, source and link of the call are not drawn', $get( 'fixedwins' ) === $anna );
check( 'an entry that is hidden, one whose score is none (9, 4.85, -1), one that does not exist and the entry named random as an id draw nothing on the website',
	array_filter( [ 'eli', 'fritz', 'nan', 'minus', 'ghost' ], static fn( string $word ): bool => $get( $word ) !== '' ) === [] );
$note = static fn( string $locale ): string => '<div class="rating"><span class="rating-note">'. htmlspecialchars( ( require $GLOBALS['dir']. '/install/text/'. $locale. '.php' )['[[/feature/rating/entry/missing]]'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</span></div>';
$score = static fn( string $locale ): string => '<div class="rating"><span class="rating-note">'. htmlspecialchars( ( require $GLOBALS['dir']. '/install/text/'. $locale. '.php' )['[[/feature/rating/score/missing]]'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</span></div>';
check( 'in the preview of the Builder each of them says what is missing in a sentence of the project\'s words, in the language of the page - an entry that does not exist as well',
	array_filter( [ 'ghost', 'eli', 'fritz', 'nan', 'minus' ], static fn( string $word ): bool => $get( $word, $preview ) !== $note( 'de_DE' ) ) === []
	&& $get( 'eli', static function( array &$appData ) use ( $preview, $inEnglish ): void { $preview( $appData ); $inEnglish( $appData ); } ) === $note( 'en_US' ) && $get( 'anna', $preview ) === $anna );
$spelled = $get( 'wild' ). $get( 'wildlink' );
$escaped = htmlspecialchars( $wild, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
check( 'a name, a text and a source that spell a tag, a script, a call and a fill are text, once escaped, in every field: nothing of them runs, no tag of them is on the page',
	preg_match_all( '/<span class="rating-name">'. preg_quote( $escaped, '/' ). '<\/span>/', $get( 'wild' ) ) === 1 && str_contains( $get( 'wild' ), '<span class="rating-text">'. $escaped. '</span>' ) === true
	&& str_contains( $get( 'wild' ), '<span class="rating-by">'. $escaped. '</span>' ) === true && str_contains( $spelled, '<script' ) === false && str_contains( $spelled, '<img' ) === false && str_contains( $spelled, 'name="csrf"' ) === false );
check( 'an address that is javascript: or spells a tag is no address: the source is a word and the page has no link, and an address that is one is a link',
	str_contains( $get( 'wild' ), '<a ' ) === false && str_contains( $get( 'wildlink' ), '<a ' ) === false && str_contains( $get( 'wildlink' ), '<span class="rating-by">Quelle</span>' ) === true && str_contains( $get( 'anna' ), '<a class="rating-link" href="https://example.com/a?x=1&amp;y=2">' ) === true );
$safe = [ 'javascript:alert(1)', 'JavaScript:x', ' javascript:x', 'data:text/html,x', '//evil.example', '/\\evil.example', "/\t/evil.example", 'https://a@b.example', 'https://', 'vbscript:x', 'ftp://x.example', '', 'mailto:' ];
check( 'safeUrl lets through http(s) with a host, mailto:, tel: and a path of the site, and nothing else - not javascript: in any case, data:, a host without a scheme, a tab, a name in front of the host',
	array_filter( $safe, static fn( string $url ): bool => \Nino\Modules\Rating::safeUrl( $url ) !== null ) === [] && array_filter( [ 'https://example.com', 'http://x.example/a?b#c', 'mailto:a@b.example', 'tel:+4989123', '/kontakt' ], static fn( string $url ): bool => \Nino\Modules\Rating::safeUrl( $url ) !== $url ) === [] );
$withLink = static function( string $link ) use ( $write, $site, $entries, $texts ): void {
	$changed = $entries;
	$changed['anna']['link'] = $link;
	$write( $site, $changed, $texts );
};
$withLink( '/kontakt' );
check( 'a path of the site is a link to it, and on a site that lives in a folder the link has the folder in front',
	str_contains( $get( 'anna' ), 'href="/kontakt"' ) === true && str_contains( $get( 'anna', static function( array &$appData ): void { $appData['/nino/dir'] = '/unterordner'; } ), 'href="/unterordner/kontakt"' ) === true );
$write( $site, $entries, $texts );
$noSource = $entries;
$noSource['anna']['label'] = '';
$write( $site, $noSource, $texts );
check( 'an entry with a link and no source has no link and no empty one: the link is only where there is a word to click', str_contains( $get( 'anna' ), '<a ' ) === false && str_contains( $get( 'anna' ), 'rating-by' ) === false && str_contains( $get( 'anna' ), 'rating-link' ) === false );
$write( $site, $entries, $texts );
$gone = $entries;
unset( $gone['anna'] );
$write( $site, $gone, $texts );
check( 'an entry that was chosen and is deleted afterwards draws nothing on the website - not the fixed values of the call, whatever the call also holds - and the preview says that there is no entry',
	$get( 'anna' ) === '' && $get( 'ghostfixed' ) === '' && $get( 'anna', $preview ) === $note( 'de_DE' ) && $get( 'ghostfixed', $preview ) === $note( 'de_DE' ) && $get( 'anna', static function( array &$appData ) use ( $preview, $inEnglish ): void { $preview( $appData ); $inEnglish( $appData ); } ) === $note( 'en_US' ) );
$write( $site, $entries, $texts );
check( 'an entry that was never there, and a call with no choice at all, draw nothing on the website and say so in the preview - the fixed values of the call do not come back',
	array_filter( [ 'ghost', 'ghostfixed', 'nochoice', 'nochoicefixed' ], static fn( string $word ): bool => $get( $word ) !== '' || $get( $word, $preview ) !== $note( 'de_DE' ) ) === [] );
check( 'the entry of an older call of rating is no attribute of it: a call of rating with an entry, one that is there and one that is gone, draws the fixed values and only them',
	$get( 'oldcall' ) === $get( 'plainfixed' ) && $get( 'oldghost' ) === $get( 'plainfixed' ) && $get( 'plainfixed' ) !== '' && str_contains( $get( 'oldcall' ), 'rating-name' ) === false && str_contains( $get( 'oldcall' ), 'fest' ) === true );
check( 'no structured data on any page of the entries: no microdata attribute, no json-ld, no schema.org', preg_match( '/itemscope|itemprop|itemtype|ld\+json|schema\.org/i', $get( 'anna' ). $get( 'order' ). $get( 'wild' ). $get( 'ben', $inEnglish ) ) === 0 );

echo "\nC. Any visible entry\n";

$seen = [];
$wrong = [];
for( $i = 0; $i < 40; $i++ ) {
	$one = $names( $get( 'random' ) );
	if( count( $one ) !== 1 || in_array( $one[0], array_map( 'strtolower', array_map( static fn( string $id ): string => $entries[$id]['title'] === $GLOBALS['wild'] ? htmlspecialchars( $GLOBALS['wild'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ) : $entries[$id]['title'], $visible ) ), true ) === false )
		$wrong[] = implode( ',', $one );
	$seen[$one[0] ?? ''] = true;
}
check( 'random draws exactly one entry that is visible and valid, never a hidden one, one with a score that is none or the entry whose id is random - and over forty draws more than one of them'. ( $wrong === [] ? '' : ' - '. implode( ' | ', $wrong ) ), $wrong === [] && count( $seen ) > 1 );
$allHidden = array_map( static fn( array $row ): array => $row + [ 'hidden' => true ], $entries );
$write( $site, $allHidden, $texts );
check( 'with every entry hidden random draws nothing, and a note in the preview', $get( 'random' ) === '' && $get( 'random', $preview ) === $note( 'de_DE' ) );
$write( $site, [], [] );
check( 'with a type that holds no entry the call draws nothing and a note in the preview, and so does a list', $get( 'random' ) === '' && $get( 'anna' ) === '' && $get( 'order' ) === '' && $get( 'order', $preview ) === $note( 'de_DE' ) && $get( 'anna', $preview ) === $note( 'de_DE' ) );
unlink( \Nino\Filesystem::path( $site, '/elements/rating.php' ) );
check( 'with no type file at all the same: nothing on the website, a note in the preview, and a page that stands', $get( 'random' ) === '' && $get( 'order' ) === '' && $get( 'plain' ) !== '' && $get( 'order', $preview ) === $note( 'de_DE' ) );
$write( $site, $entries, $texts );

echo "\nD. A list: sorted, limited, at random\n";

check( 'by position: the lowest first, an entry with no position last, equal positions as the type holds them; hidden and invalid entries are not in it',
	$names( $get( 'order' ) ) === [ 'ben', 'gina', 'anna', 'cora', htmlspecialchars( strtolower( $wild ), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ), 'wildlink', 'dora' ] );
check( 'by date: the newest first, equal dates by position, no date last by position', $names( $get( 'date' ) ) === [ 'ben', 'gina', 'anna', 'dora', 'cora', htmlspecialchars( strtolower( $wild ), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ), 'wildlink' ] );
check( 'by score: the best first, equal scores by position', $names( $get( 'score' ) ) === [ 'dora', 'anna', 'cora', 'ben', htmlspecialchars( strtolower( $wild ), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ), 'gina', 'wildlink' ] );
check( 'a sort that is none is by position', $get( 'badsort' ) === $get( 'order' ) );
$count = static fn( string $body ): int => substr_count( $body, '<li class="ratings-item">' );
check( 'the limit: 3 where the call says nothing, 1, 100, a number above 100 and one below 0 are held to 100 and 0 (all), a word is 3 and 0 is all',
	$count( $get( 'default' ) ) === 3 && $count( $get( 'one' ) ) === 1 && $count( $get( 'big' ) ) === 7 && $count( $get( 'over' ) ) === 7 && $count( $get( 'below' ) ) === 7 && $count( $get( 'word' ) ) === 3 && $count( $get( 'order' ) ) === 7 );
check( 'the limit takes the first of the sorted list: the default is the first three by position', $names( $get( 'default' ) ) === [ 'ben', 'gina', 'anna' ] && $names( $get( 'one' ) ) === [ 'ben' ] );
$list = $get( 'stars-list' );
check( 'the list is a ul with an li for each entry and the markup of one entry in it, drawn as a lone entry is, with show', str_starts_with( $list, '<ul class="ratings"><li class="ratings-item"><div class="rating">' ) === true && str_ends_with( $list, '</div></li></ul>' ) === true
	&& substr_count( $list, 'class="rating-stars"' ) === 2 && str_contains( $list, 'class="rating-said"' ) === true && str_contains( $list, 'class="rating-value"' ) === false );
check( 'an entry of a list is what the same entry is alone', str_contains( $get( 'order' ), substr( $anna, 0, 40 ) ) === true && str_contains( $get( 'order' ), '<li class="ratings-item">'. $anna. '</li>' ) === true );
$wrong = [];
$every = [];
for( $i = 0; $i < 25; $i++ ) {
	$three = $names( $get( 'rand3' ) );
	$all = $names( $get( 'rand0' ) );
	$one = $names( $get( 'rand1' ) );
	$ids = array_map( static fn( string $n ): string => html_entity_decode( $n, ENT_QUOTES ), $all );
	if( count( $three ) !== 3 || count( array_unique( $three ) ) !== 3 || count( $one ) !== 1 || count( $all ) !== 7 || count( array_unique( $all ) ) !== 7 || in_array( 'eli', $all . '' === '' ? [] : array_merge( $all, $three, $one ), true ) === true
		|| array_intersect( array_merge( $all, $three, $one ), [ 'fritz', 'nan', 'minus', 'random' ] ) !== [] )
		$wrong[] = implode( ',', $three ). ' / '. implode( ',', $all );
	foreach( $three as $name )
		$every[$name] = true;
}
check( 'at random: at most limit entries, each once, only visible ones with a valid score, all of them for 0 - and over 25 draws of 3 more than 3 different ones'. ( $wrong === [] ? '' : ' - '. implode( ' | ', $wrong ) ), $wrong === [] && count( $every ) > 3 );
check( 'the list has no style attribute and no structured data', str_contains( $get( 'order' ), 'style=' ) === false && preg_match( '/itemscope|itemprop|ld\+json|schema\.org/i', $get( 'order' ) ) === 0 );
check( 'in the preview a list with entries is drawn as the website draws it', $get( 'order', $preview ) === $get( 'order' ) );

echo "\nE. What stays as it was\n";

$fixed = $get( 'fixed' );
$bare = entriesSite( 'rating-entries-bare', $pages );
check( 'a call with fixed values is the same bytes with the type full of entries, with none and with no type: the entries change nothing of it', $fixed === entriesGet( ninoSandboxDir( $bare ), '/fixed' ) && str_contains( $fixed, '<span class="rating-value">'. $said( 'de_DE', '4,8' ). '</span> <span class="rating-count">'. $votes( 'de_DE', 127, '127' ). '</span>' ) === true && str_contains( $fixed, 'rating-text' ) === false && str_contains( $fixed, 'rating-name' ) === false );
check( 'in a loop over the entries of the type a call with the score of the entry in its fixed attributes draws as a call with fixed values: the stars and the sentence, no name and no text - and the address of a field, .score, is no score',
	$get( 'loop' ) === '<div class="rating">'. $stars( 'full', 'full', 'full', 'full', 'full' ). '<span class="rating-value">'. $said( 'de_DE', '4,8' ). '</span></div>' && $get( 'loopdot' ) === '' );
check( 'a call among text is the div in its place, and the rest of the page is the same', str_starts_with( $get( 'among' ), 'vor <div class="rating">' ) === true && str_ends_with( $get( 'among' ), '</div> nach' ) === true );
$words = (array) \Nino\Filesystem::getFileContent( $site, '/text/de_DE.php', [] );
\Nino\Filesystem::putFileContent( $site, '/text/de_DE.php', [ '[[/feature/rating/score/said]]' => 'Note &amp; <b>{score}</b> &lt;5&gt;' ] + $words );
check( 'a sentence the editor changed in the Text panel, which keeps it as html, is drawn as its characters and escaped once: & stays one ampersand, a tag of it is gone, and a sign is not escaped twice',
	str_contains( $get( 'fixed' ), '<span class="rating-value">Note &amp; 4,8 &lt;5&gt;</span>' ) === true && str_contains( $get( 'anna' ), '<span class="rating-value">Note &amp; 4,8 &lt;5&gt;</span>' ) === true );
\Nino\Filesystem::putFileContent( $site, '/text/de_DE.php', $words );
$log = ninoWarnings();
check( 'it says nothing in the log'. ( $log === [] ? '' : ' - '. json_encode( array_slice( $log, 0, 3 ) ) ), $log === [] );
$plain = $get( 'page' );
$off = entriesSite( 'rating-entries-pageoff', $pages );
\Nino\Features::deactivate( $off, 'rating' );
check( 'a page without a call of the component is the same bytes with the feature on and off, and a page of Basis too', $plain !== '' && entriesGet( ninoSandboxDir( $off ), '/page' ) === $plain && entriesGet( ninoSandboxDir( $off ), '/plain' ) === $get( 'plain' ) );
check( 'with the feature off the calls are nothing but text, and the type and its entries are still there', str_contains( entriesGet( ninoSandboxDir( $off ), '/anna' ), 'class="rating' ) === false && is_array( \Nino\Filesystem::getFileContent( $off, '/elements/rating.php', false ) ) === true );

echo "\nF. The manual and the words\n";

$manifest = \Nino\Features::manifest( $dir );
$lines = [];
foreach( (array) $manifest['manual'] as $handles )
	foreach( (array) $handles as $handle => $line )
		foreach( (array) $line as $locale => $text )
			$lines[$locale][$handle] = (string) $text;
$words = [ 'de_DE' => require $dir. '/install/text/de_DE.php', 'en_US' => require $dir. '/install/text/en_US.php' ];
check( 'the manual names the call with an entry (rating-entry, with its show), the loop over the entries with [[score]] and not .score, the list, the type, the random choice with its cache and the id random, in both languages',
	array_filter( [ 'en_US', 'de_DE' ], static fn( string $locale ): bool => isset( $lines[$locale]['[rating-entry entry="anna" show="both"]'], $lines[$locale]['[rating score="[[score]]"]'], $lines[$locale]['[ratings sort="score" limit="3" show="both"]'], $lines[$locale]['Elements: Ratings'], $lines[$locale]['elements/rating.php'], $lines[$locale]['sort="random"'] ) === false
		|| str_contains( $lines[$locale]['[rating-entry entry="anna" show="both"]'], $locale === 'en_US' ? 'id random' : 'random heißen' ) === false ) === []
	&& str_contains( $lines['en_US']['[rating score="[[score]]"]'], '[[score]]' ) === true && str_contains( $lines['de_DE']['[rating score="[[score]]"]'], 'nicht als .score' ) === true && str_contains( $lines['en_US']['sort="random"'], 'cache' ) === true && str_contains( $lines['de_DE']['sort="random"'], 'Cache' ) === true );
check( 'the words of the unit are the same keys in both languages, each at most 400 bytes with no markup, and the labels of the nine fields and the type are in the list of the unit that the Text panel leaves out',
	array_keys( $words['de_DE'] ) === array_keys( $words['en_US'] ) && array_filter( array_merge( $words['de_DE'], $words['en_US'] ), static fn( string $w ): bool => $w === '' || strlen( $w ) > 400 || preg_match( '/[<>&]/', $w ) === 1 ) === []
	&& array_filter( array_keys( $type['model'] ), static fn( string $field ): bool => isset( $words['de_DE']['[[/_admin/elements/field/rating/'. $field. ']]'], $words['en_US']['[[/_admin/elements/field/rating/'. $field. ']]'] ) === false || in_array( '/_admin/elements/field/rating/'. $field, ( require $GLOBALS['dir']. '/install/manifest.php' )['blacklist'], true ) === false ) === []
	&& isset( $words['de_DE']['[[/_admin/elements/type/rating/title]]'] ) === true && in_array( '/_admin/elements/type/rating/title', ( require $GLOBALS['dir']. '/install/manifest.php' )['blacklist'], true ) === true );

echo "\n";
ninoDone( $appData );

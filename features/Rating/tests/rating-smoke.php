<?php
declare(strict_types=1);

/**
 *	Nino
 *	rating-smoke.php			The test of the feature Rating: its manifest, schema, group and part, the stars a page draws for a score (full, half or
 *												empty, on both sides of each rounding), the sentence in the language of the page, the number of votes in one form or the
 *												other, the three ways to show it, the source with and without its link, what a label or an address that spells a tag or
 *												a script stays, what a score that is none draws (nothing on the website, a sentence in the preview of the Builder), that
 *												no structured data is written and that a page without the component is the same with the feature on and off. A page is a
 *												real request of the site, answered by the whole of the request of the kernel (\Nino\request()).
 *
 *	Usage: php features/Rating/tests/rating-smoke.php
 *	       NINO_ROOT=../nino php features/Rating/tests/rating-smoke.php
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
// The words the unit delivers, and the sentence and the count of votes a page draws from them
$words = [ 'de_DE' => require $dir. '/install/text/de_DE.php', 'en_US' => require $dir. '/install/text/en_US.php' ];
$said = static fn( string $locale, string $score ): string => htmlspecialchars( str_replace( '{score}', $score, $words[$locale]['[[/feature/rating/score/said]]'] ), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
$votes = static fn( string $locale, int $count, string $number ): string => htmlspecialchars( str_replace( '{count}', $number, $words[$locale][$count === 1 ? '[[/feature/rating/count/one]]' : '[[/feature/rating/count/many]]'] ), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );

/**
 *	A project with Basis, and with the feature where asked, and a page of its own for every call the suite draws - the route of a page is a body that is a source
 *
 *	@param		string		$name
 *	@param		array			$pages				word => source
 *	@param		bool			$withRating
 *
 *	@return 	array											The app data of the sandbox
 */
function ratingSite( string $name, array $pages, bool $withRating = true ): array {

	$site = ninoSandbox( $name );
	$sandbox = ninoSandboxDir( $site );
	mkdir( $sandbox. '/private', 0755, true );
	mkdir( $sandbox. '/public', 0755, true );
	\Nino\Features::activate( $site, 'basis' );

	if( $withRating === true )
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

/**
 *	A project booted the way a request of the site boots it, and one request for an address answered by the whole of the request of the kernel
 *
 *	@param		string		$sandbox
 *	@param		string		$uri
 *	@param		callable|null	$prepare		Called with the app data before the request, to put the project in a state: the language of the page, a draft
 *
 *	@return 	string										The body of the answer, 'status <n>' for any other status than 200
 */
function ratingGet( string $sandbox, string $uri, ?callable $prepare = null ): string {

	$_SESSION = [];
	$appData = [ './nino/uid' => $sandbox ];
	\Nino\AppData::prepare( $appData );

	foreach( [ 'path' => $sandbox, 'configpath' => $sandbox. '/private', 'contentpath' => $sandbox. '/private', 'publicpath' => $sandbox. '/public' ] as $name => $value )
		$appData['./nino/filesystem/'. $name] = $value;

	$appData['./nino/test/sandbox'] = $sandbox;
	\Nino\Filesystem::init( $appData );
	\Nino\AppData::init( $appData );
	$appData['/nino/dir'] = '';
	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Csrf' ], (array) ( $appData['/nino/modules'] ?? [] ) ) ) );
	\Nino\Locales::init( $appData );
	\Nino\Csrf::init( $appData );
	\Nino\Html::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
	// A site whose own language is German, with English beside it, shown in German unless a test says another language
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

/** The page in English */
$inEnglish = static function( array &$appData ): void {
	$appData['./nino/locales/current'] = 'en_US';
};

/** A request that holds a draft, which only an account of the workbench can make: the preview of the Builder */
$preview = static function( array &$appData ): void {
	$appData['./nino/preview/held'] = [ 'kind' => 'builder', 'token' => 'probe' ];
};

// The outline of one star as the page writes it, and the markup of one star
$outline = 'M12 3.4L14.35 9.66L21.04 9.96L15.8 14.14L17.58 20.59L12 16.9L6.42 20.59L8.2 14.14L2.96 9.96L9.65 9.66Z';
$star = static fn( string $fill ): string => '<svg class="rating-star rating-star--'. $fill. '" viewBox="0 0 24 24" focusable="false"><path class="rating-star-fill" d="'. $outline. '"/><path d="'. $outline. '"/></svg>';
$stars = static fn( string ...$fills ): string => '<span class="rating-stars" aria-hidden="true">'. implode( '', array_map( $star, $fills ) ). '</span>';
// The fills of the stars a body draws, in order
$fills = static function( string $body ): array {
	preg_match_all( '/rating-star--(full|half|empty)"/', $body, $found );
	return $found[1];
};

$wild = '"><script>alert(1)</script>';
// Each score the website and the preview draw nothing for, with what it is
$invalid = [ 'none' => [ '', 'no score' ], 'nine' => [ '9', 'nine' ], 'comma' => [ '4,85', 'two decimals with a comma' ], 'commaone' => [ '4,8', 'a comma' ], 'text' => [ 'abc', 'a word' ], 'above' => [ '5.1', 'above five' ],
	'two' => [ '4.85', 'two decimals' ], 'minus' => [ '-1', 'below zero' ], 'blank' => [ ' ', 'a blank' ], 'exp' => [ '1e0', 'an exponent' ], 'dot' => [ '.5', 'no digit before the point' ], 'long' => [ '00.5', 'a leading zero' ] ];

$pages = [
	'full'			=> '[rating score="4.8" count="127" label="bei Google" href="https://example.com/x?a=1&b=2"]',
	'zero'			=> '[rating score="0"]',
	'p2'				=> '[rating score="0.2"]',
	'p3'				=> '[rating score="0.3"]',
	'p25'				=> '[rating score="2.5"]',
	'p47'				=> '[rating score="4.7"]',
	'p48'				=> '[rating score="4.8"]',
	'padded'		=> '[rating score=" 4.8 "]',
	'five'			=> '[rating score="5"]',
	'fivezero'	=> '[rating score="5.0"]',
	'one'				=> '[rating score="4" count="1"]',
	'many'			=> '[rating score="4" count="1234"]',
	'nocount'		=> '[rating score="4" count="0"]',
	'negative'	=> '[rating score="4" count="-5"]',
	'wordy'			=> '[rating score="4" count="viele"]',
	'stars'			=> '[rating score="3.5" show="stars" count="9" label="Quelle"]',
	'value'			=> '[rating score="3.5" show="value" count="9" label="Quelle"]',
	'both'			=> '[rating score="3.5" show="both"]',
	'odd'				=> '[rating score="3.5" show="all"]',
	'plain'			=> '[rating score="4" label="bei Google"]',
	'linked'		=> '[rating score="4" label="bei Google" href="/kontakt"]',
	'nolabel'		=> '[rating score="4" href="https://example.com"]',
	'wildlabel'	=> '[rating score="4" label="'. htmlspecialchars( $wild, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '" href="https://example.com"]',
	'wildplain'	=> '[rating score="4" label="'. htmlspecialchars( $wild, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '"]',
	'wildhref'	=> '[rating score="4" label="Quelle" href="'. htmlspecialchars( $wild, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '"]',
	'script'		=> '[rating score="4" label="Quelle" href="javascript:alert(1)"]',
	'scripted'	=> '[rating score="4" label="Quelle" href="JavaScript:alert(1)"]',
	'plus'			=> 'before [rating score="4" count="2"] after',
	'plain-page'	=> '[section-wrap ground="base"][section-row][section-col][section-title tag="h2" text="Hallo"][/section-col][/section-row][/section-wrap]',
];

foreach( $invalid as $word => [ $score ] )
	$pages['bad-'. $word] = '[rating score="'. $score. '" count="3" label="Quelle"]';

$pages['demo'] = (string) file_get_contents( $dir. '/groups/rating/demo.tpl' );
$pages['page'] = '[template /templates/html-header][rating score="4"][template /templates/html-footer]';
$pages['empty-page'] = '[template /templates/html-header]Hallo[template /templates/html-footer]';

$site = ratingSite( 'rating', $pages );
$sandbox = ninoSandboxDir( $site );
$get = static fn( string $word, ?callable $prepare = null ): string => ratingGet( $sandbox, '/'. $word, $prepare );

echo "A. The manifest, the schema, the group and the part\n";

$manifest = \Nino\Features::manifest( $dir );
check( 'the manifest validates and is written for this kernel: category ui, version 1.0.0, Basis required, no data, no setting and no script',
	is_array( $manifest ) === true && $manifest['key'] === 'rating' && \Nino\Features::satisfies( (string) $manifest['nino'] ) === true && isset( $manifest['components'] ) === false
	&& $manifest['category'] === 'ui' && $manifest['version'] === '1.0.0' && $manifest['requires'] === [ 'basis' ] && $manifest['data'] === [] && $manifest['settings'] === [] && $manifest['assets'] === []
	&& $manifest['name'] === [ 'en_US' => 'Rating', 'de_DE' => 'Bewertung' ] );

$appData = $site;
\Nino\Html::init( $appData );
\Nino\Features::registerAssets( $appData );
\Nino\Features::registerComponents( $appData );
\Nino\Modules::callModules( $appData, 'init' );
\Nino\Features::registerParts( $appData );
$ignored = ninoWarnings();

check( 'the folders are read without a reason, and the register says nothing in the log about the component, its icon included', \Nino\Features::componentProblems( $appData, 'rating' ) === [] && $ignored === [] );
$schema = \Nino\Components::components( $appData )['rating'] ?? [];
$attributes = $schema['attributes'] ?? [];
check( 'the component is in its group, labelled in both languages, with an icon of the table and a standard part; it stands in the flow and has one style: regular',
	( $schema['group'] ?? '' ) === 'rating' && isset( $schema['label']['de_DE'], $schema['label']['en_US'] ) === true && in_array( $schema['icon'] ?? '', \Nino\Components::ICONS, true ) === true
	&& ( \Nino\Components::groups( $appData )['rating']['part'] ?? false ) === true && ( $schema['in'] ?? [] ) === [ 'flow' ] && array_keys( \Nino\Components::looks( $appData, 'rating' )['looks'] ) === [ 'regular' ] );
check( 'every attribute has a label in both languages', array_filter( $attributes, static fn( array $a ): bool => isset( $a['label']['de_DE'], $a['label']['en_US'] ) === false ) === [] );
check( 'it has these five attributes and no other: score is a string, count an int from 0, label a text, href a link, show a choice of stars, both and value that starts on both - and none of them is a class',
	array_keys( $attributes ) === [ 'score', 'count', 'label', 'href', 'show' ] && array_column( $attributes, 'type' ) === [ 'string', 'int', 'text', 'link', 'choice' ]
	&& ( $attributes['count']['min'] ?? null ) === 0 && ( $attributes['show']['options'] ?? [] ) === [ 'stars', 'both', 'value' ] && ( $attributes['show']['default'] ?? '' ) === 'both'
	&& array_filter( $attributes, static fn( array $a ): bool => ( $a['class'] ?? null ) !== false ) === [] );
check( 'a tool offers it in a column', in_array( 'rating', \Nino\Components::allowed( $appData, 'section-col' ), true ) === true );

$group = \Nino\Components::groups( $appData )['rating'] ?? [];
check( 'the group carries these three tokens and no other: the size is a text, the colour a colour, the gap a space - each labelled in both languages',
	array_keys( $group['tokens'] ?? [] ) === [ 'rating.size', 'rating.colour', 'rating.gap' ] && array_column( $group['tokens'] ?? [], 'kind' ) === [ 'text', 'colour', 'space' ]
	&& array_filter( $group['tokens'] ?? [], static fn( array $t ): bool => isset( $t['label']['de_DE'], $t['label']['en_US'] ) === false ) === [] );

// The part, read by braces: a rule is what stands before a { and between it and its }
$part = (string) file_get_contents( $dir. '/groups/rating/part/part.css' );
check( 'the standard part keeps the rule of mixing and is in the style bundle', \Nino\Components::partProblems( $part, [ 'rating', 'rating-entry', 'ratings' ] ) === [] && str_contains( \Nino\Modules\Assets::stylesheet( $appData, '/.cache/style.css' ), '.rating-stars' ) === true );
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
$declared = static function( string $selector, string $in = '' ) use ( &$rules ): string {
	foreach( $rules as $rule )
		if( $rule[0] === $in && $rule[1] === $selector )
			return $rule[2];
	return '';
};
check( 'the tokens start on the text size, the accent of the brand and the second space of the page',
	str_contains( $declared( ':root' ), '--rating-size: var(--page-text-3);' ) === true && str_contains( $declared( ':root' ), '--rating-colour: var(--brand-accent);' ) === true && str_contains( $declared( ':root' ), '--rating-gap: var(--page-space-2);' ) === true );
$elements = [];
foreach( $rules as [ , $selector ] )
	foreach( explode( ',', $selector ) as $one ) {
		// What is left when the classes, the pseudo classes and their arguments are taken away is a tag or an id if there is anything
		$bare = trim( (string) preg_replace( [ '/:not\(\s*[^)]*\)/', '/\.[a-z][a-z0-9-]*/', '/::?[a-z-]+/' ], '', trim( $one ) ) );
		if( $bare !== '' || ( trim( $one ) !== ':root' && str_starts_with( trim( $one ), '.rating' ) === false ) )
			$elements[] = trim( $one );
	}
check( 'every selector of the part is a class of the component or the root: no element selector of its own, no id', $elements === [], implode( ' | ', $elements ) );
check( 'the stars are in the colour of the token and an empty star keeps the outline of a full one: the fill is what is left out',
	str_contains( $declared( '.rating-stars' ), 'color: var(--rating-colour)' ) === true && str_contains( $declared( '.rating-star--empty .rating-star-fill' ), 'display: none' ) === true
	&& str_contains( $declared( '.rating-star' ), 'fill: none' ) === true && str_contains( $declared( '.rating-star' ), 'stroke: currentColor' ) === true );
check( 'a half star is the fill cut at the middle', str_contains( $declared( '.rating-star--half .rating-star-fill' ), 'clip-path: inset( 0 50% 0 0 )' ) === true );
check( 'paper has no ground: the stars and the count take the colour of the text in print', str_contains( $declared( '.rating-stars, .rating-count', 'print' ), 'color: inherit' ) === true );
// The copy keeps its place for a screen reader and takes none from the eye: out of the flow, clipped from every side to the middle, and a box of a fixed length that keeps what overflows it, so that its words give the page no width and no scroll
check( 'the copy for a screen reader is out of the eye\'s way: a box of a fixed size, clipped whole, out of the flow',
	cssValue( $declared( '.rating-said' ), 'position' ) === 'absolute' && preg_match( '/^inset\(\s*(\d+)%\s*\)$/', cssValue( $declared( '.rating-said' ), 'clip-path' ), $clipped ) === 1 && (int) $clipped[1] >= 50
	&& cssValue( $declared( '.rating-said' ), 'overflow' ) === 'hidden' && is_nan( lengthPx( cssValue( $declared( '.rating-said' ), 'width' ) ) ) === false && is_nan( lengthPx( cssValue( $declared( '.rating-said' ), 'height' ) ) ) === false );
check( 'no colour is written in the part: only the brand and the page give one', preg_match( '/#[0-9a-fA-F]{3,8}\b|\brgba?\(|\bhsla?\(/', $part ) === 0 );

echo "\nB. The stars: full, half and empty on both sides of each rounding\n";

$cases = [ 'zero' => [ 'empty', 'empty', 'empty', 'empty', 'empty' ], 'p2' => [ 'empty', 'empty', 'empty', 'empty', 'empty' ], 'p3' => [ 'half', 'empty', 'empty', 'empty', 'empty' ],
	'p25' => [ 'full', 'full', 'half', 'empty', 'empty' ], 'p47' => [ 'full', 'full', 'full', 'full', 'half' ], 'p48' => [ 'full', 'full', 'full', 'full', 'full' ],
	'five' => [ 'full', 'full', 'full', 'full', 'full' ], 'fivezero' => [ 'full', 'full', 'full', 'full', 'full' ] ];
$wrong = [];

foreach( $cases as $word => $expected )
	if( $fills( $get( $word ) ) !== $expected )
		$wrong[] = $word. ' is '. implode( ',', $fills( $get( $word ) ) );

check( '0 and 0.2 are five empty stars, 0.3 is half a star, 2.5 is two and a half, 4.7 is four and a half, 4.8 and 5 and 5.0 are five full ones'. ( $wrong === [] ? '' : ' - '. implode( '; ', $wrong ) ), $wrong === [] );
check( '0 is a score: five empty stars and the sentence, not nothing', $get( 'zero' ) === '<div class="rating">'. $stars( 'empty', 'empty', 'empty', 'empty', 'empty' ). '<span class="rating-value">'. $said( 'de_DE', '0' ). '</span></div>' );
check( 'the whole call: five full stars, the sentence with the sign of the page, the votes, the source as a link with its address escaped once - all in one div, in this order',
	$get( 'full' ) === '<div class="rating">'. $stars( 'full', 'full', 'full', 'full', 'full' ). '<span class="rating-value">'. $said( 'de_DE', '4,8' ). '</span> <span class="rating-count">'. $votes( 'de_DE', 127, '127' ). '</span> <span class="rating-by"><a class="rating-link" href="https://example.com/x?a=1&amp;b=2">bei Google</a></span></div>' );
$basis = (string) file_get_contents( dirname( $dir ). '/Basis/icons/star.svg' );
preg_match( '/ d="([^"]+)"/', $basis, $basisStar );
check( 'the star is the outline of this feature, not the one of an icon of Basis', ( $basisStar[1] ?? '' ) !== '' && str_contains( $get( 'full' ), $basisStar[1] ?? '' ) === false && str_contains( $get( 'full' ), 'd="'. $outline. '"' ) === true );
check( 'each star is one class of its own and the stars are hidden from a screen reader as a whole', substr_count( $get( 'p25' ), 'class="rating-star rating-star--' ) === 5 && str_contains( $get( 'p25' ), '<span class="rating-stars" aria-hidden="true">' ) === true );
check( 'a call among text is the div in its place, and nothing else of the page changes', $get( 'plus' ) === 'before <div class="rating">'. $stars( 'full', 'full', 'full', 'full', 'empty' ). '<span class="rating-value">'. $said( 'de_DE', '4' ). '</span> <span class="rating-count">'. $votes( 'de_DE', 2, '2' ). '</span></div> after' );
check( 'no call of the suite writes a style attribute', array_filter( array_keys( $pages ), static fn( string $word ): bool => str_contains( $get( $word ), 'style=' ) === true ) === [] );

echo "\nC. The sentence and the votes in the language of the page\n";

check( 'a score with blanks around it is the score: " 4.8 " is drawn as 4.8', $get( 'padded' ) === $get( 'p48' ) && $get( 'p48' ) !== '' );
check( 'the sentence of the score has the place of the score, and each count the place of the number, in both languages; one vote and many are two words',
	array_filter( [ 'de_DE', 'en_US' ], static fn( string $locale ): bool => str_contains( $words[$locale]['[[/feature/rating/score/said]]'], '{score}' ) === false || str_contains( $words[$locale]['[[/feature/rating/count/one]]'], '{count}' ) === false
		|| str_contains( $words[$locale]['[[/feature/rating/count/many]]'], '{count}' ) === false || $votes( $locale, 1, '1' ) === $votes( $locale, 2, '1' ) ) === [] );
check( 'in German the number has a comma and the words are German: 4,8 and the German sentence', str_contains( $get( 'p48' ), '<span class="rating-value">'. $said( 'de_DE', '4,8' ). '</span>' ) === true );
check( 'in English the number has a point and the words are English: 4.8 and the English sentence', str_contains( $get( 'p48', $inEnglish ), '<span class="rating-value">'. $said( 'en_US', '4.8' ). '</span>' ) === true );
check( '5.0 is said as 5 in both', str_contains( $get( 'fivezero' ), '>'. $said( 'de_DE', '5' ). '<' ) === true && str_contains( $get( 'five', $inEnglish ), '>'. $said( 'en_US', '5' ). '<' ) === true );
check( 'one vote is the singular, in both languages', str_contains( $get( 'one' ), '<span class="rating-count">'. $votes( 'de_DE', 1, '1' ). '</span>' ) === true && str_contains( $get( 'one', $inEnglish ), '<span class="rating-count">'. $votes( 'en_US', 1, '1' ). '</span>' ) === true );
check( 'more than one vote is the plural with the thousands sign of the language: 1.234 in German, 1,234 in English',
	str_contains( $get( 'many' ), '<span class="rating-count">'. $votes( 'de_DE', 1234, '1.234' ). '</span>' ) === true && str_contains( $get( 'many', $inEnglish ), '<span class="rating-count">'. $votes( 'en_US', 1234, '1,234' ). '</span>' ) === true );
check( 'no votes - 0, below zero, no number - show no count and leave no space of it behind',
	$get( 'nocount' ) === '<div class="rating">'. $stars( 'full', 'full', 'full', 'full', 'empty' ). '<span class="rating-value">'. $said( 'de_DE', '4' ). '</span></div>' && $get( 'negative' ) === $get( 'nocount' ) && $get( 'wordy' ) === $get( 'nocount' ) );
check( 'the words are the same keys in both languages, each word of the page a text of its own language, and at most 400 bytes',
	array_keys( $words['de_DE'] ) === array_keys( $words['en_US'] ) && count( $words['de_DE'] ) === 15 && array_filter( array_merge( $words['de_DE'], $words['en_US'] ), static fn( string $w ): bool => $w === '' || strlen( $w ) > 400 || preg_match( '/[<>&]/', $w ) === 1 ) === []
	&& array_filter( array_keys( $words['de_DE'] ), static fn( string $key ): bool => str_starts_with( $key, '[[/feature/' ) === true && $words['de_DE'][$key] === $words['en_US'][$key] ) === [] );

echo "\nD. What is shown: stars, both, value\n";

check( 'show="stars" draws the stars, and the sentence stays on the page for a screen reader, out of the eye\'s way, with the votes and the source beside it',
	$get( 'stars' ) === '<div class="rating">'. $stars( 'full', 'full', 'full', 'half', 'empty' ). '<span class="rating-said">'. $said( 'de_DE', '3,5' ). '</span> <span class="rating-count">'. $votes( 'de_DE', 9, '9' ). '</span> <span class="rating-by">Quelle</span></div>' );
check( 'show="value" draws the sentence and no star', $get( 'value' ) === '<div class="rating"><span class="rating-value">'. $said( 'de_DE', '3,5' ). '</span> <span class="rating-count">'. $votes( 'de_DE', 9, '9' ). '</span> <span class="rating-by">Quelle</span></div>' );
check( 'show="both" is the standard: the call without it and a word that is no choice draw the same', $get( 'both' ) === $get( 'odd' ) && str_contains( $get( 'both' ), 'class="rating-stars"' ) === true && str_contains( $get( 'both' ), 'class="rating-value"' ) === true );
check( 'in every way of showing the sentence of the score is on the page', array_filter( [ 'stars', 'value', 'both' ], static fn( string $word ): bool => str_contains( $get( $word ), $said( 'de_DE', '3,5' ) ) === false ) === [] );

echo "\nE. The source and what its words may spell\n";

check( 'a source without an address is a word, not a link', $get( 'plain' ) === '<div class="rating">'. $stars( 'full', 'full', 'full', 'full', 'empty' ). '<span class="rating-value">'. $said( 'de_DE', '4' ). '</span> <span class="rating-by">bei Google</span></div>' );
check( 'a source with an address is a link to it', str_contains( $get( 'linked' ), '<span class="rating-by"><a class="rating-link" href="/kontakt">bei Google</a></span>' ) === true );
check( 'an address without a source is no link, and no empty one: nothing of it is on the page', $get( 'nolabel' ) === '<div class="rating">'. $stars( 'full', 'full', 'full', 'full', 'empty' ). '<span class="rating-value">'. $said( 'de_DE', '4' ). '</span></div>' );
$wildHtml = htmlspecialchars( $wild, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
check( 'a source that spells a tag and a script is text, once escaped, in the link and without it: no tag of it is on the page, no second attribute of the link',
	$get( 'wildlabel' ) === '<div class="rating">'. $stars( 'full', 'full', 'full', 'full', 'empty' ). '<span class="rating-value">'. $said( 'de_DE', '4' ). '</span> <span class="rating-by"><a class="rating-link" href="https://example.com">'. $wildHtml. '</a></span></div>'
	&& str_contains( $get( 'wildplain' ), '<span class="rating-by">'. $wildHtml. '</span>' ) === true && str_contains( $get( 'wildlabel' ). $get( 'wildplain' ), '<script' ) === false );
$wildLink = (string) strstr( $get( 'wildhref' ), '<span class="rating-by">' );
check( 'an address that spells a tag and a script stays inside the attribute, escaped: it opens no tag and no second attribute', str_contains( $wildLink, '<script' ) === false && $wildLink === '<span class="rating-by"><a class="rating-link" href="'. $wildHtml. '">Quelle</a></span></div>' );
check( 'an address with the scheme javascript is no address, in any case: the source is a word and the page has no link',
	str_contains( $get( 'script' ), '<a ' ) === false && str_contains( $get( 'script' ), 'javascript' ) === false && str_contains( $get( 'script' ), '<span class="rating-by">Quelle</span>' ) === true
	&& $get( 'scripted' ) === $get( 'script' ) );

echo "\nF. A score that is none\n";

$drawn = [];
$said = [];
$preview_ = [];

foreach( $invalid as $word => [ $score, $what ] ) {

	if( $get( 'bad-'. $word ) !== '' )
		$drawn[] = $what;

	$noted = $get( 'bad-'. $word, $preview );
	$german = '<div class="rating"><span class="rating-note">'. htmlspecialchars( $words['de_DE']['[[/feature/rating/score/missing]]'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</span></div>';

	if( $noted !== $german )
		$preview_[] = $what;

	if( $get( 'bad-'. $word, static function( array &$appData ) use ( $preview, $inEnglish ): void { $preview( $appData ); $inEnglish( $appData ); } ) !== '<div class="rating"><span class="rating-note">'. htmlspecialchars( $words['en_US']['[[/feature/rating/score/missing]]'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</span></div>' )
		$said[] = $what;
}

check( 'on the website no score, 9, 4,85, 4,8 (a comma is no sign of a score), abc, 5.1, 4.85, -1, a blank, an exponent, .5 and 00.5 draw nothing: no stars, no count, no source, not an empty div'. ( $drawn === [] ? '' : ' - drawn for '. implode( ', ', $drawn ) ), $drawn === [] );
check( 'in the preview of the Builder each of them says what is missing, in one sentence of the project\'s words, so that the component keeps a handle'. ( $preview_ === [] ? '' : ' - '. implode( ', ', $preview_ ) ), $preview_ === [] );
check( 'the sentence is in the language of the page'. ( $said === [] ? '' : ' - '. implode( ', ', $said ) ), $said === [] );
check( 'in the preview a score that is one is drawn as the website draws it, 0 included, and a query that only spells the token of a preview is none',
	$get( 'full', $preview ) === $get( 'full' ) && $get( 'zero', $preview ) === $get( 'zero' ) && $get( 'bad-nine?nino-preview=0123456789abcdef0123456789abcdef' ) === '' );
// The renderer asked for a score the register would not have handed it: it draws nothing for it either
$direct = [];
foreach( [ '', '9', '4,8', 'abc', '5.5', '4.85' ] as $score )
	$direct[] = \Nino\Modules\Rating::componentRating( $appData, [ 'score' => $score, 'count' => 0, 'label' => '', 'href' => '', 'show' => 'both', 'class' => 'rating' ], '', [] );
check( 'the renderer draws nothing for a score that is none, whoever asks', array_filter( $direct, static fn( string $html ): bool => $html !== '' ) === [] );

echo "\nG. No structured data, a part without a finding and a page without the component\n";

$every = '';
foreach( array_keys( $pages ) as $word )
	$every .= $get( $word ). $get( $word, $inEnglish ). $get( $word, $preview );

check( 'no page of the suite carries a microdata attribute, a json-ld script or the vocabulary of schema.org', preg_match( '/itemscope|itemprop|itemtype|ld\+json|schema\.org|<script/i', str_replace( $wildHtml, '', $every ) ) === 0 );
check( 'the demo of the group draws its three calls, in a section of Basis', substr_count( $get( 'demo' ), '<div class="rating">' ) === 3 && str_contains( $get( 'demo' ), 'section-col' ) === true );
$log = ninoWarnings();
check( 'it says nothing in the log'. ( $log === [] ? '' : ' - '. json_encode( $log ) ), $log === [] );
$plain = $get( 'empty-page' );
$other = ratingSite( 'rating-off', $pages, false );
check( 'a page without the component is the same bytes with the feature on and off - the whole page, with its head and the link to the style bundle', $plain !== '' && str_contains( $plain, 'Hallo' ) === true && ratingGet( ninoSandboxDir( $other ), '/empty-page' ) === $plain );
check( 'a page that has the component differs from it by the component, and the plain page of Basis is the same bytes on and off',
	$get( 'page' ) !== $plain && ratingGet( ninoSandboxDir( $other ), '/plain-page' ) === $get( 'plain-page' ) );

echo "\nH. The manual\n";

$manual = (array) ( $manifest['manual'] ?? [] );
$lines = [];
foreach( $manual as $handles )
	foreach( (array) $handles as $handle => $line )
		foreach( (array) $line as $locale => $text )
			$lines[$locale][] = [ (string) $handle, (string) $text ];

$handles = implode( ' ', array_filter( array_keys( (array) ( $manual['shortcodes'] ?? [] ) ), static fn( string $call ): bool => str_starts_with( $call, '[rating ' ) === true ) );
check( 'every attribute of the component is named in a call of the manual', array_filter( array_keys( $attributes ), static fn( string $attribute ): bool => str_contains( $handles, $attribute. '=' ) === false ) === [] );
check( 'every line of the manual and every text of the component is at most 400 bytes and no markup',
	array_filter( array_merge( ...array_values( $lines ) ), static fn( array $line ): bool => strlen( $line[1] ) > 400 || preg_match( '/[<>]/', $line[1] ) === 1 ) === []
	&& array_filter( array_merge( ...array_map( static fn( array $a ): array => array_merge( array_values( (array) ( $a['hint'] ?? [] ) ), array_values( (array) ( $a['label'] ?? [] ) ) ), array_values( $attributes ) ) ), static fn( string $text ): bool => strlen( $text ) > 400 ) === [] );
check( 'the manual says in both languages that the figures must be true and that whoever shows ratings of consumers says whether and how he checks them (§ 5b (3) UWG)',
	count( array_filter( $lines['en_US'] ?? [], static fn( array $line ): bool => str_contains( $line[1], 'UWG' ) === true && str_contains( $line[1], 'true' ) === true && str_contains( $line[1], 'checked' ) === true ) ) === 1
	&& count( array_filter( $lines['de_DE'] ?? [], static fn( array $line ): bool => str_contains( $line[1], 'UWG' ) === true && str_contains( $line[1], 'stimmen' ) === true && str_contains( $line[1], 'prüft' ) === true ) ) === 1 );

echo "\n";
ninoDone( $appData );

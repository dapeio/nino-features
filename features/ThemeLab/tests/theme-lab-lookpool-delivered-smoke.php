<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-lookpool-delivered-smoke.php		Contract test for the looks the feature delivers in pool-looks/<entry>/: every one is an entry to the check of the look pool with every feature of the catalogue switched
 *																						on, one look of one component, a word the schema of the component has not, labels in both languages, only the tokens of its own component and the brand in its css, and the
 *																						working theme takes it. A look says what a token can say - a radius, a transform, the padding at the sides - as a value of that token and keeps the rest in its css; a look
 *																						of values alone has no css. The folder is not there while the maintainer has put no entry in it: the suite then says so and holds what it can
 *
 *																						A. the folder pool-looks/ of the feature: what is in it, and no folder parts/ or looks/ beside it that the kernel would read as a part or the looks of the feature
 *																						B. each entry: listed without a reason, not off, one part.json with one look and its css and no other file, the key <component>-<look>, the word, the labels, the contract; an addition (mod-<component>-<word>)
																						 is one part.json with the values of one word of an axis of the kernel for its own component, and no css, no label, no tile; no two additions of a component from different axes say the same token with different values, bar a short list
 *																						C. the rule of the build: no colour and no measure of its own in the css - the values are tokens of its component, of the page or of the brand
 *																						D. importing: every entry is taken into the working theme - in rounds of as many looks of a component as the working theme has room for - and the css of the website has the look
 *																						E. the values: the ones each look delivers, the checker of the kernel and the compiler take them all, round by round, without a word dropped, and the stylesheet writes them under the class of the look
 *																						   and keeps the at-rules of the css of each look
 *
 *																						Nothing here names an entry or counts them: every rule goes over what the folder holds, so that an entry more, another word, label, value or css is no line of this suite
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-lookpool-delivered-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-lookpool-delivered-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;
use Nino\Modules\ThemeLab\LookPool;

/** The next request: the register is read anew and the modules start */
function ldvRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Navigation' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** The files of a folder, path below it => bytes; a link is none */
function ldvFilesOf( string $base ): array {

	$files = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && $file->isLink() === false )
			$files[substr( $file->getPathname(), strlen( $base ) + 1 )] = (string) file_get_contents( $file->getPathname() );

	ksort( $files );

	return $files;
}

/** The rules of a stylesheet, in their order: [ the at-rule they stand in ('' for none, collapsed spaces), the selector, the declarations as a list ] - the comments are left out and a block that opens with @ is read for its rules */
function ldvRules( string $css, string $within = '' ): array {

	$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	$rules = [];
	$at = 0;

	while( preg_match( '#\s*([^{}]+?)\s*\{#', $css, $open, PREG_OFFSET_CAPTURE, $at ) === 1 ) {

		$depth = 1;
		$from = $open[0][1] + strlen( $open[0][0] );

		for( $end = $from; $end < strlen( $css ) && $depth > 0; $end++ )
			$depth += $css[$end] === '{' ? 1 : ( $css[$end] === '}' ? -1 : 0 );

		$body = substr( $css, $from, $end - $from - 1 );
		$head = (string) preg_replace( '#\s+#', ' ', $open[1][0] );

		if( $head[0] === '@' )
			$rules = array_merge( $rules, ldvRules( $body, $within === '' ? $head : $within. ' > '. $head ) );
		else
			$rules[] = [ $within, $head, array_values( array_filter( array_map( static fn( string $line ): string => (string) preg_replace( '#\s+#', ' ', trim( $line ) ), explode( ';', $body ) ), static fn( string $line ): bool => $line !== '' ) ) ];

		$at = $end;
	}

	return $rules;
}

/** What is wrong with the values of a look, '' for none: a string each, for a token of the component of the look, in the order of the names - the names of a look of the page have no prefix, they are the names of its tokens */
function ldvValuesProblem( array $values, string $component ): string {

	$keys = array_map( 'strval', array_keys( $values ) );
	$sorted = $keys;
	sort( $sorted );
	$tokens = array_map( static fn( string $name ): string => substr( $name, strlen( '--page-' ) ), array_keys( \Nino\Components::PAGE ) );

	foreach( $values as $key => $value )
		if( is_string( $value ) === false || $value === '' || ( $component === 'page' ? in_array( (string) $key, $tokens, true ) === false : str_starts_with( (string) $key, $component. '.' ) === false ) )
			return 'the value of '. $key. ' is no string or the token is no token of '. $component;

	return $keys === $sorted ? '' : 'the names are not in order';
}

/**
 *	What is wrong with the part.json of an entry that holds an addition, '' for nothing: the contract and one word of one axis of the kernel for one component, nothing but values of tokens of that component
 *
 *	@param		array 		&$appData
 *	@param		string		$name					The key of the entry
 *	@param		array			$json					The part.json, decoded
 *	@param		string		$group				The folder below parts/
 *
 *	@return 	array											[ the problem or '', the component, the word, the axis ]
 */
function ldvModProblem( array &$appData, string $name, array $json, string $group ): array {

	$component = (string) array_key_first( (array) ( $json['mods'] ?? [] ) );
	$words = array_keys( (array) ( $json['mods'][$component] ?? [] ) );
	$word = (string) ( $words[0] ?? '' );
	$entry = (array) ( $json['mods'][$component][$word] ?? [] );
	$axis = '';

	foreach( \Nino\Components::MODS as $key => $of )
		if( in_array( $word, $of, true ) === true )
			$axis = (string) $key;

	if( array_keys( $json ) !== [ 'contract', 'mods' ] || count( (array) $json['mods'] ) !== 1 || count( $words ) !== 1 )
		$problem = 'part.json is more than the contract and one addition of one component';
	elseif( $name !== LookPool::MOD_KEY. $component. '-'. $word || $group !== ( $appData[\Nino\Components::REGISTRY][$component]['group'] ?? '' ) )
		$problem = 'key or folder does not say mod-<component>-<word>, or the part is no part of the group of the component';
	elseif( $axis === '' || in_array( $word, (array) ( $appData[\Nino\Components::REGISTRY][$component]['looks'] ?? [] ), true ) === true )
		$problem = 'the word is no addition of the kernel, or it is a look of the schema of the component';
	elseif( array_keys( $entry ) !== [ 'tokens' ] || $entry['tokens'] === [] || ldvValuesProblem( (array) $entry['tokens'], $component ) !== '' )
		$problem = 'the addition says more than values of tokens of its own component'. ( ldvValuesProblem( (array) ( $entry['tokens'] ?? [] ), $component ) !== '' ? ': '. ldvValuesProblem( (array) $entry['tokens'], $component ) : '' );
	else
		$problem = '';

	return [ $problem, $component, $word, $axis ];
}

/** One action of the panel of the lab, as the workbench sends it */
function ldvCall( array &$appData, string $action, array $data = [] ): array {

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data + [ 'locale' => 'en_US' ], 'theme-lab/'. $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

$appData = ninoSandbox( 'theme-lab-lookpool-delivered' );
$dir = ninoSandboxDir( $appData );

foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
	is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

// Every feature of the catalogue is on: a look may be one of the component of any of them
$off = [];

foreach( array_keys( \Nino\Features::all( $appData ) ) as $key )
	if( ( $result = \Nino\Features::activate( $appData, $key ) ) !== true )
		$off[$key] = (string) $result;

ldvRestart( $appData );
ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

$feature = dirname( __DIR__, 2 ). '/ThemeLab';
$pool = $feature. '/pool-looks';

echo "A. The folder of the feature\n";

// The features of the lab and the feature of the contract of every entry: each is a feature of the catalogue, and it is on - the contract kernel of the entries of the page is the kernel, no feature
$wanted = [ 'basis', 'builder', 'design', 'theme', 'theme-lab' ];
$contracts = glob( $pool. '/*/parts/*/part.json' ) ?: [];

foreach( $contracts as $file )
	$wanted[] = explode( '@', (string) ( ( (array) json_decode( (string) file_get_contents( $file ), true ) )['contract'] ?? '' ) )[0];

$wanted = array_values( array_diff( array_unique( $wanted ), [ 'kernel' ] ) );
sort( $wanted );

check( 'the features of the lab are on, and so is the feature of the contract of every entry: each is a feature of the catalogue'. ( array_diff( $wanted, array_keys( \Nino\Features::all( $appData ) ) ) !== [] ? ': '. json_encode( array_values( array_diff( $wanted, array_keys( \Nino\Features::all( $appData ) ) ) ) ) : '' ),
	array_diff( $wanted, array_keys( \Nino\Features::all( $appData ) ) ) === [] && array_intersect( $wanted, array_keys( $off ) ) === [] && ( $contracts !== [] || is_dir( $pool ) === false ) );
check( 'the feature has no folder parts/ and no folder looks/ of its own: the kernel would read them as the part and the looks of the feature', is_dir( $feature. '/parts' ) === false && is_dir( $feature. '/looks' ) === false );

$names = is_dir( $pool ) === true ? array_values( array_diff( (array) scandir( $pool ), [ '.', '..' ] ) ) : [];
$names = array_values( array_filter( $names, static fn( string $name ): bool => $name[0] !== '.' ) );

if( $names === [] )
	echo "  --  the feature delivers no look yet: features/ThemeLab/pool-looks/ is ". ( is_dir( $pool ) === true ? 'empty' : 'not there' ). ", so there is none to hold to the check\n";

check( 'the folder holds folders of entries and nothing else: no file, no link, and a name that is a key', array_filter( $names, static fn( string $name ): bool => is_dir( $pool. '/'. $name ) === false || is_link( $pool. '/'. $name ) === true || preg_match( '/^[a-z][a-z0-9-]*$/D', $name ) !== 1 ) === [] );

[ $status, $list ] = ldvCall( $appData, 'lookpool-list' );
$rows = [];

foreach( $list['entries'] ?? [] as $row )
	if( $row['own'] === false )
		$rows[$row['key']] = $row;

check( 'the list of the look pool answers and has each entry of the folder as the feature\'s own, and no other', $status === 200 && array_keys( $rows ) === $names && ( $list['more'] ?? -1 ) === 0 );

echo "\nB. The entries\n";

$problems = [];
$looks = [];
$mods = [];

foreach( $names as $name ) {

	$files = ldvFilesOf( $pool. '/'. $name );
	$row = $rows[$name] ?? [];
	$parts = array_values( array_filter( array_keys( $files ), static fn( string $path ): bool => preg_match( '#^parts/[a-z][a-z0-9-]*/part\.json$#D', $path ) === 1 ) );
	$css = array_values( array_filter( array_keys( $files ), static fn( string $path ): bool => preg_match( '#^parts/[a-z][a-z0-9-]*/looks/[a-z][a-z0-9-]*\.[a-z][a-z0-9-]*\.css$#D', $path ) === 1 ) );

	if( ( $row['reason'] ?? 'not listed' ) !== '' || ( $row['off'] ?? true ) !== false ) {
		$problems[$name] = 'refused or off: '. (string) ( $row['reason'] ?? 'not listed' );
		continue;
	}

	// One part.json, and the css of the look where the look has anything to say that a token cannot
	if( count( $parts ) !== 1 || count( $css ) > 1 || count( $files ) !== 1 + count( $css ) ) {
		$problems[$name] = 'files: '. implode( ', ', array_keys( $files ) );
		continue;
	}

	$json = (array) json_decode( $files[$parts[0]], true );

	// An addition: the values of one word of one axis of the kernel for a component of the register, and nothing else - no css, no label, no ground, no directions
	if( str_starts_with( $name, LookPool::MOD_KEY ) === true ) {

		[ $problem, $component, $word, $axis ] = ldvModProblem( $appData, $name, $json, basename( dirname( $parts[0] ) ) );

		if( $css !== [] )
			$problems[$name] = 'the entry has css';
		elseif( $problem !== '' )
			$problems[$name] = $problem;
		elseif( ( $row['kind'] ?? '' ) !== 'mod' || ( $row['component'] ?? '' ) !== $component || ( $row['word'] ?? '' ) !== $word || ( $row['axis'] ?? '' ) !== $axis || ( $row['labels'] ?? 'x' ) !== [] )
			$problems[$name] = 'the list does not say what the entry says';
		else
			$mods[$name] = [ 'component' => $component, 'word' => $word, 'axis' => $axis, 'tokens' => (array) $json['mods'][$component][$word]['tokens'], 'group' => (string) $row['group'] ];

		continue;
	}

	$component = (string) array_key_first( (array) ( $json['looks'] ?? [] ) );
	$words = array_keys( (array) ( $json['looks'][$component] ?? [] ) );
	$word = (string) ( $words[0] ?? '' );
	$entry = (array) ( $json['looks'][$component][$word] ?? [] );

	if( array_keys( $json ) !== [ 'contract', 'looks' ] || count( (array) $json['looks'] ) !== 1 || count( $words ) !== 1 )
		$problems[$name] = 'part.json is more than the contract and one look of one component';
	elseif( $name !== $component. '-'. $word || ( $css !== [] && basename( $css[0] ) !== $component. '.'. $word. '.css' ) )
		$problems[$name] = 'key or file does not say <component>-<look>';
	elseif( array_diff_key( $entry, [ 'label' => 1, 'ground' => 1, 'directions' => 1, 'tokens' => 1 ] ) !== [] || ldvValuesProblem( (array) ( $entry['tokens'] ?? [] ), $component ) !== '' )
		$problems[$name] = 'the entry says more than labels, a ground and values'. ( ldvValuesProblem( (array) ( $entry['tokens'] ?? [] ), $component ) !== '' ? ': '. ldvValuesProblem( (array) ( $entry['tokens'] ?? [] ), $component ) : '' );
	elseif( $word === 'regular' || in_array( $word, (array) ( $appData[\Nino\Components::REGISTRY][$component]['looks'] ?? [] ), true ) === true )
		$problems[$name] = 'the word is one of the schema of the component';
	elseif( array_keys( (array) ( $entry['label'] ?? [] ) ) !== [ 'de_DE', 'en_US' ] || in_array( '', (array) $entry['label'], true ) === true )
		$problems[$name] = 'labels in de_DE and en_US are missing';
	elseif( ( $row['labels'] ?? [] ) !== $entry['label'] || ( $row['component'] ?? '' ) !== $component || ( $row['look'] ?? '' ) !== $word )
		$problems[$name] = 'the list does not say what the entry says';
	else
		$looks[$name] = [ 'component' => $component, 'word' => $word, 'css' => $css === [] ? null : $files[$css[0]], 'tokens' => (array) ( $entry['tokens'] ?? [] ), 'ground' => $entry['ground'] ?? null, 'directions' => $entry['directions'] ?? null, 'group' => $row['group'] ?? '' ];
}

check( 'every entry the feature delivers - '. count( $names ). ' - is an entry to the check of the look pool, one look of one component, with a word of its own, its key and its labels, or one addition of an axis of the kernel'. ( $problems !== [] ? ': '. json_encode( $problems ) : '' ), $problems === [] );

// Two additions of one component from different axes that say the same token with different values: the one of the axis that comes later in Components::MODS wins, and the word before it draws nothing of that token. The token
// that makes a word belongs to the axis of the word (the size to size, the weight to weight, the measure to layout), so no addition says it beside it. The pairs that stand here are the ones where the first word of the pair
// says the token as a side effect of its own and the second, later in the order, is meant to win: a letter case sets a weight, and a weight word beside it has to draw (caps bold draws bold). A pair of the list that does not clash is a stale line
$allowedClash = [ 'button bold caps', 'header-nav bold caps', 'section-title caps light' ];
$clashes = [];
$byComponent = [];

foreach( $mods as $mod )
	$byComponent[$mod['component']][] = $mod;

foreach( $byComponent as $component => $of )
	foreach( $of as $at => $one )
		foreach( array_slice( $of, $at + 1 ) as $two ) {

			$shared = array_filter( array_intersect_key( $one['tokens'], $two['tokens'] ), static fn( string $value, string $key ): bool => $value !== $two['tokens'][$key], ARRAY_FILTER_USE_BOTH );
			$pair = [ $one['word'], $two['word'] ];
			sort( $pair );

			if( $one['axis'] !== $two['axis'] && $shared !== [] )
				$clashes[] = $component. ' '. implode( ' ', $pair );
		}

check( 'no two additions of a component from different axes say the same token with different values, but the pairs of the list'. ( array_diff( $clashes, $allowedClash ) !== [] ? ': '. json_encode( array_values( array_diff( $clashes, $allowedClash ) ) ) : '' ), array_diff( $clashes, $allowedClash ) === [] );
check( 'every pair of that list clashes: no line of it is left over'. ( array_diff( $allowedClash, $clashes ) !== [] ? ': '. json_encode( array_values( array_diff( $allowedClash, $clashes ) ) ) : '' ), array_diff( $allowedClash, $clashes ) === [] );

// The page is no component of the register: its looks are the looks of the page
check( 'the components the entries are of are all in the register of this project, and the page is the one that is not', array_diff( array_merge( array_column( $looks, 'component' ), array_column( $mods, 'component' ) ), array_keys( $appData[\Nino\Components::REGISTRY] ), [ 'page' ] ) === [] && isset( $appData[\Nino\Components::REGISTRY]['page'] ) === false );

echo "\nC. The rule of the build\n";

$loose = [];

foreach( $looks as $name => $look ) {

	// What a stylesheet does not carry of its own: a colour (hex, a function, a name of one the way a keyword is) and a length that has a unit - a number with no unit is a ratio, 0 is none
	$bare = (string) preg_replace( [ '#/\*.*?\*/#s', '#var\(\s*--[a-z0-9-]+\s*\)#i' ], '', (string) $look['css'] );

	if( preg_match( '/#[0-9a-f]{3,8}\b|\b(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch|color)\(/i', $bare ) === 1 )
		$loose[$name][] = 'a colour of its own';

	if( preg_match( '/(?<![\w.-])-?\d*\.?\d+(?:px|rem|em|ex|ch|vw|vh|vmin|vmax|svh|svw|dvh|dvw|pt|pc|cm|mm|in|q)\b/i', preg_replace( '/@(?:media|container)[^{]*/i', '', $bare ) ?? $bare ) === 1 )
		$loose[$name][] = 'a measure of its own';

	if( preg_match( '/\b(?:white|black|red|green|blue|gr[ae]y|silver|orange|yellow|purple|pink|brown|navy|teal)\b/i', $bare ) === 1 )
		$loose[$name][] = 'a colour by its name';
}

check( 'no entry has a colour or a measure of its own in its css'. ( $loose !== [] ? ': '. json_encode( $loose ) : '' ), $loose === [] );

echo "\nD. Importing\n";

// The working theme starts with looks of the button of its own, as the working theme of a website has them: the entries of the button then need more than one round
$part = (array) json_decode( (string) ( Theme::current( $appData )['files']['parts/button/part.json'] ?? '' ), true );
$part['contract'] ??= 'basis@^1.0';
$ownFiles = [];

foreach( [ 'one', 'two', 'three' ] as $word ) {
	$part['looks']['button']['mine-'. $word] = [ 'label' => [ 'de_DE' => 'Eigener '. $word, 'en_US' => 'Own '. $word ] ];
	$ownFiles['parts/button/looks/button.mine-'. $word. '.css'] = '.button--look-mine-'. $word. " { text-decoration: underline; }\n";
}

[ $status ] = ldvCall( $appData, 'save', [ 'stamp' => Theme::stamp( $appData ), 'files' => [ 'parts/button/part.json' => (string) json_encode( $part ) ] + $ownFiles ] );

check( 'the working theme starts with three looks of the button of its own, written through the lab', $status === 200 && count( (array) ( (array) json_decode( (string) ( Theme::current( $appData )['files']['parts/button/part.json'] ?? '' ), true )['looks']['button'] ?? [] ) ) >= 3 );

// A working theme holds at most BlockPool::MAX_LOOKS looks of a component, so the entries go in rounds: a round has of a component as many entries as the working theme before the first round has room for, and
// before every further round the working theme is written back to the files it had then. A component with no room there has all its entries in the first round, where the lab refuses them and the check names them
$start = Theme::current( $appData )['files'];
$rounds = [];
$filled = [];
$roundOf = [];

foreach( $looks as $name => $look ) {

	$room = ThemeLab\BlockPool::room( $start, $look['group'], $look['component'] );

	for( $round = 0; $room > 0 && ( $filled[$round][$look['component']] ?? 0 ) >= $room; $round++ );

	$filled[$round][$look['component']] = ( $filled[$round][$look['component']] ?? 0 ) + 1;
	$rounds[$round][] = $name;
	$roundOf[$name] = $round;
}

$taken = [];
$refused = [];
$missing = [];
$absent = [];
$roundFiles = [];
$cssChecked = 0;
$siteChecked = 0;
$pageGrounds = [];

foreach( $rounds as $round => $names ) {

	if( $round > 0 ) {

		$current = Theme::current( $appData )['files'];
		$laid = Theme::write( $appData, array_fill_keys( array_keys( array_diff_key( $current, $start ) ), null ) + array_diff_assoc( $start, $current ), Theme::stamp( $appData ) );

		if( $laid['problem'] !== null )
			$refused['round '. $round] = [ 0, json_encode( $laid['problem'] ) ];
	}

	foreach( $names as $name ) {

		[ $status, $body ] = ldvCall( $appData, 'lookpool-take', [ 'entry' => $name, 'stamp' => Theme::stamp( $appData ) ] );
		$status === 200 ? $taken[] = $name : $refused[$name] = [ $status, $body['code'] ?? '' ];
	}

	$roundFiles[$round] = Theme::current( $appData )['files'];

	foreach( $names as $name )
		if( ++$cssChecked && ( $roundFiles[$round]['parts/'. $looks[$name]['group']. '/looks/'. $looks[$name]['component']. '.'. $looks[$name]['word']. '.css'] ?? null ) !== $looks[$name]['css'] )
			$missing[] = $name;

	$request = [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/', 'REMOTE_ADDR' => '127.0.0.1' ];
	\Nino\Http::request( $appData, $request );
	\Nino\Http::response( $appData, $request );
	\Nino\Html::response( $appData, $request );
	// The ground of a look of the page is a class of the <body> that the page asks the working theme for: it is said there, and in no rule of the stylesheet
	$pageGrounds += \Nino\Components::pageLooks( $appData )['grounds'];
	$site = (string) @file_get_contents( $dir. '/private/assets/theme.css' );

	foreach( glob( $dir. '/public/.cache/*.css' ) ?: [] as $file )
		$site .= (string) file_get_contents( $file );

	foreach( $names as $name ) {

		// A look of the page writes its values as one rule on :root, else its css as it is; a look that has neither (only a ground, a class of the <body>) writes no rule
		$asked = $looks[$name]['component'] === 'page' ? ( $looks[$name]['tokens'] !== [] ? ':root.page--look-'. $looks[$name]['word']. ' {' : ( $looks[$name]['css'] !== null ? '/* page look '. $looks[$name]['word']. ' */' : '' ) ) : $looks[$name]['component']. '--look-'. $looks[$name]['word'];

		if( ++$siteChecked && ( $asked === '' ? str_contains( $site, 'page--look-'. $looks[$name]['word'] ) === true : str_contains( $site, $asked ) === false ) )
			$absent[] = $name;
	}
}

// An addition is no look and takes no room of a component: each is imported once, into the working theme as the last round left it, and the compiler writes the rule of its class
$modsTaken = [];
$modsRefused = [];
$modsLacking = [];
$modsCompiled = [];

foreach( $mods as $name => $mod ) {

	[ $status, $body ] = ldvCall( $appData, 'lookpool-take', [ 'entry' => $name, 'stamp' => Theme::stamp( $appData ) ] );
	$status === 200 ? $modsTaken[] = $name : $modsRefused[$name] = [ $status, $body['code'] ?? '' ];
}

$modFiles = Theme::current( $appData )['files'];
$modCss = (string) ( Theme\Compiler::compile( $appData, $modFiles )['css'] ?? '' );
$modGroups = \Nino\Components::groups( $appData );

foreach( $mods as $name => $mod ) {

	$part = (array) json_decode( (string) ( $modFiles['parts/'. $mod['group']. '/part.json'] ?? '' ), true );
	$from = strpos( $modCss, '.'. $mod['component']. '--mod-'. $mod['word']. ' {' );
	$rule = $from === false ? '' : (string) strstr( substr( $modCss, $from ), '}', true );

	if( ( $part['mods'][$mod['component']][$mod['word']]['tokens'] ?? null ) !== $mod['tokens'] )
		$modsLacking[$name][] = 'the part.json of the working theme';

	foreach( $mod['tokens'] as $key => $value )
		if( str_contains( $rule, $modGroups[$mod['group']]['tokens'][$key]['token']. ': '. \Nino\Components::written( $modGroups[$mod['group']]['tokens'][$key], $value ). ';' ) === false )
			$modsLacking[$name][] = 'the rule of '. $key. ' in the stylesheet';
}

check( 'the working theme takes every addition, whatever its components hold of looks'. ( $modsRefused !== [] ? ': '. json_encode( $modsRefused ) : '' ), $modsRefused === [] && $modsTaken === array_keys( $mods ) );
check( 'each addition is in the part.json of the working theme as it is delivered, and the stylesheet writes its values under the class of its word'. ( $modsLacking !== [] ? ': '. json_encode( $modsLacking ) : '' ), $modsLacking === [] );

sort( $taken );

check( 'the working theme takes every entry, in rounds that the room of its components allows'. ( $refused !== [] ? ': '. json_encode( $refused ) : '' ), $refused === [] && $taken === array_keys( $looks ) );
check( 'the css of each is in the working theme of its round, byte for byte, and a look with no css has no file'. ( $missing !== [] ? ': '. json_encode( $missing ) : '' ), $missing === [] );
check( 'the page knows the ground of each look of the page after the import of its round: the one delivered, and of no other look of the page', array_map( static fn( array $look ): ?string => $look['ground'], array_filter( $looks, static fn( array $look, string $name ): bool => $look['component'] === 'page' && $look['ground'] !== null, ARRAY_FILTER_USE_BOTH ) ) === array_combine( array_map( static fn( string $look ): string => 'page-'. $look, array_keys( $pageGrounds ) ), array_values( $pageGrounds ) ) );
check( 'the css of the website has each look after the import of its round'. ( $absent !== [] ? ': '. json_encode( $absent ) : '' ), $absent === [] );

echo "\nE. The values\n";

// What each look says as a value of a token - what a token says exactly or in its effect (a radius, a letter case, the padding at the sides), where css says the rest - by the key of the look
$said = array_filter( array_map( static fn( array $look ): array => $look['tokens'], $looks ) );

if( $said === [] )
	echo "  --  no look the feature delivers says a value of a token, so there is no value to follow into the working theme and its stylesheet\n";

check( 'every delivered look carries directions the kernel accepts: one to three different words of its list, in its order', $looks !== [] && array_keys( array_filter( $looks, static fn( array $look ): bool => \Nino\Components::directionsValid( $look['directions'] ) === false ) ) === [] );

$travelled = [];

foreach( $said as $name => $values )
	if( ( (array) json_decode( (string) ( $roundFiles[$roundOf[$name] ?? 0]['parts/'. $looks[$name]['group']. '/part.json'] ?? '' ), true )['looks'][$looks[$name]['component']][$looks[$name]['word']]['tokens'] ?? [] ) !== $values )
		$travelled[] = $name;

check( 'the values of each look are in the part.json of the working theme of its round as they are delivered'. ( $travelled !== [] ? ': '. json_encode( $travelled ) : '' ), $travelled === [] );
// The control: the checker refuses a value of no form and a token of another component; a word the kind has not is the compiler's to drop. It is made on the first look of values of a component - the page
// has tokens of its own - with its first value
$poisoned = static function( array $files, string $group, string $component, string $look, array $values ) use ( &$appData ): ?array {

	$part = (array) json_decode( (string) $files['parts/'. $group. '/part.json'], true );
	$part['looks'][$component][$look]['tokens'] = $values;
	$files['parts/'. $group. '/part.json'] = (string) json_encode( $part );

	return \Nino\Packages::check( $appData, 'theme', $files );
};
$probe = array_key_first( array_filter( $said, static fn( string $name ): bool => $looks[$name]['component'] !== 'page', ARRAY_FILTER_USE_KEY ) );

if( $probe === null )
	echo "  --  no look of a component says a value of a token, so there is none to poison for the checker and the compiler\n";

$probeLook = $probe !== null ? $looks[$probe] : [ 'group' => '', 'component' => '', 'word' => '' ];
$probeFiles = $probe !== null ? $roundFiles[$roundOf[$probe] ?? 0] : [];
$probeToken = $probe !== null ? (string) array_key_first( $said[$probe] ) : '';
$checkedOf = array_filter( $roundFiles, static fn( array $files ): bool => \Nino\Packages::check( $appData, 'theme', $files ) === null );

check( 'the checker of the kernel takes the working theme of every round, and refuses it with a value of no form or a token of another component in one of the looks'. ( $probe !== null ? ' ('. $probe. ')' : '' ),
	$roundFiles !== [] && count( $checkedOf ) === count( $roundFiles ) && ( $probe === null || (
		$poisoned( $probeFiles, $probeLook['group'], $probeLook['component'], $probeLook['word'], [ $probeToken => 'UPPER' ] ) !== null
		&& $poisoned( $probeFiles, $probeLook['group'], $probeLook['component'], $probeLook['word'], [ 'another-'. $probeToken => $said[$probe][$probeToken] ] ) !== null
		&& $poisoned( $probeFiles, $probeLook['group'], $probeLook['component'], $probeLook['word'], $said[$probe] ) === null ) ) );

$compiledOf = array_map( static fn( array $files ): array => Theme\Compiler::compile( $appData, $files ), $roundFiles );
$dropped = array_merge( ...array_column( $compiledOf, 'dropped' ) );
// The control: a word the kind has not passes the checker (its form is good) and is dropped by the compiler, with its look
$shouted = [ 'dropped' => [] ];

if( $probe !== null ) {

	$shout = (array) json_decode( $probeFiles['parts/'. $probeLook['group']. '/part.json'], true );
	$shout['looks'][$probeLook['component']][$probeLook['word']]['tokens'] = [ $probeToken => 'shout' ];
	$shouted = Theme\Compiler::compile( $appData, array_replace( $probeFiles, [ 'parts/'. $probeLook['group']. '/part.json' => (string) json_encode( $shout ) ] ) );
}

check( 'the compiler drops none of the values of the looks - and drops a word the kind has not, with its look'. ( $dropped !== [] ? ': '. json_encode( $dropped ) : '' ),
	$dropped === [] && ( $probe === null || ( $poisoned( $probeFiles, $probeLook['group'], $probeLook['component'], $probeLook['word'], [ $probeToken => 'shout' ] ) === null
	&& $shouted['dropped'] === [ [ 'part' => $probeLook['group'], 'token' => $probeToken, 'value' => 'shout', 'why' => 'value', 'look' => $probeLook['component']. '.'. $probeLook['word'] ] ] ) ) );

$groups = \Nino\Components::groups( $appData );
$unwritten = [];
// The token a look says writes the custom property it names: the tokens of the page are named without the page and written as --page-<name>, unless the entry of the kernel says a property of its own
// (the switch of a gradient, --page-gradient-<n>, sets --page-gradient-<n>-off): the entry wins, so it stands on the left of the sum
$specOf = static fn( string $group, bool $page, string $key ): array => $page ? \Nino\Components::PAGE['--page-'. $key] + [ 'token' => '--page-'. $key ] : $groups[$group]['tokens'][$key];

foreach( $said as $name => $values ) {

	$look = $looks[$name];
	$page = $look['component'] === 'page';
	$css = (string) ( $compiledOf[$roundOf[$name] ?? 0]['css'] ?? '' );
	$selector = $page ? ':root.page--look-'. $look['word']. ' {' : '.'. $look['component']. '--look-'. $look['word']. ' {';
	$from = strpos( $css, $page ? $selector : '/* look '. $look['component']. '.'. $look['word']. ' */' );
	$rule = $from === false ? '' : (string) strstr( substr( $css, $from ), '}', true );

	foreach( $values as $key => $value ) {

		$spec = $specOf( $look['group'], $page, (string) $key );

		if( str_contains( $rule, $selector ) === false || str_contains( $rule, $spec['token']. ': '. \Nino\Components::written( $spec, $value ). ';' ) === false )
			$unwritten[] = $name. ' '. $key;
	}
}

// Every entry is held to the checker and the compiler in its round, and to the import in D: a round the loops leave out leaves entries unchecked
$covered = array_sum( array_map( static fn( int $round ): int => count( $rounds[$round] ), array_keys( array_intersect_key( $compiledOf, $checkedOf ) ) ) );

check( 'every entry is checked in its round - '. count( $looks ). ': arrived with its css, on the website, held to the checker and the compiler'. ( [ $cssChecked, $siteChecked, $covered ] !== [ count( $looks ), count( $looks ), count( $looks ) ] ? ': '. json_encode( [ $cssChecked, $siteChecked, $covered ] ) : '' ), [ $cssChecked, $siteChecked, $covered ] === [ count( $looks ), count( $looks ), count( $looks ) ] );

check( 'the stylesheet has each value under the class of its look, as the kernel writes the value of the kind'. ( $unwritten !== [] ? ': '. json_encode( $unwritten ) : '' ), $unwritten === [] );

// The control for a look of the page that says a switch: an entry of the pool says none of them, so a throwaway look of the page that turns the first gradient off is put into the part.json of the first round, and its
// rule has the property of the switch (--page-gradient-1-off: none) and not the key of the token
$pageName = (string) array_key_first( array_filter( $looks, static fn( array $look ): bool => $look['component'] === 'page' ) );
$switchRule = '';
$switchSpec = [ 'token' => '' ];

if( $pageName !== '' ) {

	$switchFiles = $roundFiles[$roundOf[$pageName] ?? 0];
	$switchPart = (array) json_decode( (string) $switchFiles['parts/'. $looks[$pageName]['group']. '/part.json'], true );
	$switchPart['looks']['page']['zz-switch'] = [ 'label' => [ 'de_DE' => 'Wegwerf', 'en_US' => 'Throwaway' ], 'tokens' => [ 'gradient-1' => 'none' ] ];
	$switchCss = (string) ( Theme\Compiler::compile( $appData, array_replace( $switchFiles, [ 'parts/'. $looks[$pageName]['group']. '/part.json' => (string) json_encode( $switchPart ) ] ) )['css'] ?? '' );
	$switchFrom = strpos( $switchCss, ':root.page--look-zz-switch {' );
	$switchRule = $switchFrom === false ? '' : (string) strstr( substr( $switchCss, $switchFrom ), '}', true );
	$switchSpec = $specOf( '', true, 'gradient-1' );
}
else
	echo "  --  no look of the page is delivered, so there is none to put a throwaway switch beside\n";

check( 'a look of the page that says the switch of a gradient is written as the property of the switch, not as the key of the token',
	$pageName === '' || ( $switchSpec['token'] === '--page-gradient-1-off' && str_contains( $switchRule, '--page-gradient-1-off: '. \Nino\Components::written( $switchSpec, 'none' ). ';' ) === true && str_contains( $switchRule, '--page-gradient-1: ' ) === false ) );

// The at-rules a look stands rules in - a query of the width, a query of a style of the page such as the gate of a placeholder that answers the fill of the fields - are kept by the compiler: each one stands
// in the stylesheet of the round of its look, with the rules of the look in it
$atLost = [];
$atRead = 0;

foreach( $looks as $name => $look ) {

	if( $look['css'] === null )
		continue;

	$compiled = (string) preg_replace( '#\s+#', ' ', (string) ( $compiledOf[$roundOf[$name] ?? 0]['css'] ?? '' ) );

	foreach( ldvRules( $look['css'] ) as [ $within, $selector ] )
		if( $within !== '' ) {

			$atRead++;

			$at = strpos( $compiled, explode( ' > ', $within )[0]. ' {' );

			if( $at === false || strpos( $compiled, $selector. ' {', $at ) === false )
				$atLost[$name][] = $within. ' '. $selector;
		}
}

if( $atRead === 0 )
	echo "  --  no look the feature delivers stands a rule in an at-rule, so there is none to follow into the stylesheet\n";

check( 'the stylesheet of the website keeps each at-rule of the css of a look, and the rules of the look in it'. ( $atLost !== [] ? ': '. json_encode( array_slice( $atLost, 0, 5 ) ) : '' ), $atLost === [] );

// The looks that paint a surface from the ground of the section and let a gradient ground show through it. A veil mixed from the ground of more than a few per cent takes white text under 4.5 : 1 at the end of gradient 1, and a surface that covers a fill of its own must stay opaque, so only these looks are held to it
$showThrough = [ 'collection-list-cards', 'form-card', 'form-contrast', 'hours-table', 'image-frame', 'image-polaroid', 'image-screen', 'newsletter-signup-card', 'newsletter-signup-contrast', 'newsletter-signup-inside', 'protected-form-card', 'section-row-panel', 'section-subtitle-tag', 'tabs-segmented' ];
$bareSurface = [];

foreach( $showThrough as $name ) {

	$declared = [];

	preg_match_all( '/background(?:-color)?:[^;]*;/', (string) preg_replace( '#/\*.*?\*/#s', '', (string) ( $looks[$name]['css'] ?? '' ) ), $declared );

	$reading = array_filter( $declared[0], static fn( string $declaration ): bool => str_contains( $declaration, 'var(--brand-ground' ) );

	if( $reading === [] || array_filter( $reading, static fn( string $declaration ): bool => str_contains( $declaration, 'var(--brand-ground-fill, var(--brand-ground))' ) === false ) !== [] )
		$bareSurface[] = $name;
}

check( 'a look that lets a gradient ground show through paints each surface it reads from the ground with the fill of the ground'. ( $bareSurface !== [] ? ': '. implode( ', ', $bareSurface ) : '' ), $bareSurface === [] );

check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $appData );

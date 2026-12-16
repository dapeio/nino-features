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
																						 is one part.json with the values of one word of an axis of the kernel for its own component, and no css, no label, no tile
 *																						C. the rule of the build: no colour and no measure of its own in the css - the values are tokens of its component, of the page or of the brand
 *																						D. importing: every entry is taken into the working theme - in rounds of as many looks of a component as the working theme has room for - and the css of the website has the look
 *																						E. the values: the ones each look delivers, the checker of the kernel and the compiler take them all, round by round, without a word dropped, and the stylesheet writes them under the class of the look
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

// The features the lab needs and the features whose components the entries are of: one a line, in the order of the alphabet
$needed = [
	'basis',
	'builder',
	'collections',
	'consent',
	'copy',
	'counter',
	'design',
	'events',
	'forms',
	'gallery',
	'hours',
	'menu',
	'newsletter',
	'posts',
	'protected',
	'search',
	'slider',
	'social',
	'tabs',
	'theme',
	'theme-lab',
	'ticker',
];

// The list holds the features the lab asks for and the feature of the contract of every entry, no more and no less
$wanted = [ 'basis', 'builder', 'design', 'theme', 'theme-lab' ];

foreach( glob( $pool. '/*/parts/*/part.json' ) ?: [] as $file )
	$wanted[] = explode( '@', (string) ( ( (array) json_decode( (string) file_get_contents( $file ), true ) )['contract'] ?? '' ) )[0];

// The contract kernel of the entries of the page is the kernel, no feature
$wanted = array_values( array_diff( array_unique( $wanted ), [ 'kernel' ] ) );
sort( $wanted );

check( 'the list of the features is the features the lab asks for and the features of the contracts of the entries, no more and no less', $needed === $wanted );
check( 'the features of the lab are on, and so are the features whose components the entries are of, the ones listed above', array_diff( $needed, array_keys( \Nino\Features::all( $appData ) ) ) === [] && array_intersect( $needed, array_keys( $off ) ) === [] );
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
check( 'the look pool has no entry for the eyebrow of a title: the kicker of a subtitle is the line above a title', in_array( 'section-title-eyebrow', $names, true ) === false && array_key_exists( 'section-title-eyebrow', $rows ) === false && in_array( 'section-subtitle-kicker', $names, true ) === true );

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

// What each look says as a value of a token - the planned split of what a token says exactly or in its effect (a radius, a letter case, the padding at the sides) from what only css says
$said = [
	'accordion-boxed' => [ 'accordion.gap' => '0.75rem', 'accordion.radius' => '0.75rem' ],
	'accordion-filled' => [ 'accordion.gap' => '0.5rem', 'accordion.line' => '0', 'accordion.radius' => '0.5rem' ],
	'accordion-item-chevron' => [ 'accordion-item.marker' => 'chevron' ],
	'accordion-item-large' => [ 'accordion-item.pad' => '150%', 'accordion-item.size' => '125%', 'accordion-item.weight' => '400' ],
	'accordion-item-plain' => [ 'accordion-item.marker' => 'none' ],
	'button-big' => [ 'button.height' => '125%', 'button.size' => '115%', 'button.space-inline' => '140%' ],
	'button-bold' => [ 'button.line' => '300%', 'button.weight' => '800' ],
	'button-bracket' => [ 'button.radius' => '0', 'button.space-inline' => '50%' ],
	'button-caps' => [ 'button.radius' => '0', 'button.transform' => 'uppercase' ],
	'button-cut' => [ 'button.radius' => '0' ],
	'button-fine' => [ 'button.radius' => '0', 'button.size' => '85%', 'button.tracking' => '0.14em', 'button.transform' => 'uppercase', 'button.weight' => '400' ],
	'button-group-joined' => [ 'button-group.gap' => '0' ],
	'button-key' => [ 'button.radius' => '150%' ],
	'button-link' => [ 'button.radius' => '0', 'button.space-inline' => '0' ],
	'button-offset' => [ 'button.radius' => '0' ],
	'button-pill' => [ 'button.radius' => '999px', 'button.space-inline' => '125%' ],
	'button-slant' => [ 'button.radius' => '0', 'button.transform' => 'uppercase', 'button.weight' => '800' ],
	'button-soft' => [ 'button.radius' => '200%' ],
	'button-square' => [ 'button.radius' => '0' ],
	'button-underline' => [ 'button.radius' => '0', 'button.space-inline' => '0' ],
	'collection-list-cards' => [ 'collection-list.gap' => '150%' ],
	'collection-list-steps' => [ 'collection-list.gap' => '200%' ],
	'consent-compact' => [ 'consent.space' => '50%' ],
	'consent-float' => [ 'consent.radius' => '300%' ],
	'counter-accent' => [ 'counter.colour' => 'accent' ],
	'counter-circle' => [ 'counter.size' => '70%' ],
	'counter-display' => [ 'counter.size' => '150%', 'counter.weight' => '800' ],
	'counter-light' => [ 'counter.weight' => '300' ],
	'event-when-pill' => [ 'event-when.radius' => '999px', 'event-when.space' => '200%' ],
	'footer-logo-large' => [ 'footer-logo.height' => '150%' ],
	'footer-wrap-brand' => [ 'footer-wrap.space' => '125%' ],
	'footer-wrap-large' => [ 'footer-wrap.size' => '115%' ],
	'footer-wrap-slim' => [ 'footer-wrap.space' => '50%' ],
	'footer-wrap-tall' => [ 'footer-wrap.space' => '175%' ],
	'form-bold' => [ 'form.radius' => '0' ],
	'form-compact' => [ 'form.gap' => '60%' ],
	'form-large' => [ 'form.gap' => '150%', 'form.size' => '115%' ],
	'form-offset' => [ 'form.radius' => '0' ],
	'form-pill' => [ 'form.radius' => '999px' ],
	'gallery-airy' => [ 'gallery.gap' => '250%' ],
	'gallery-circle' => [ 'gallery.radius' => '999px' ],
	'gallery-rounded' => [ 'gallery.radius' => '1.5rem' ],
	'gallery-tight' => [ 'gallery.gap' => '25%', 'gallery.radius' => '0' ],
	'header-logo-large' => [ 'header-logo.height' => '150%', 'header-logo.size' => '140%' ],
	'header-logo-small' => [ 'header-logo.height' => '75%' ],
	'header-nav-bold' => [ 'header-nav.weight' => '700' ],
	'header-nav-caps' => [ 'header-nav.size' => '85%', 'header-nav.tracking' => '0.08em', 'header-nav.transform' => 'uppercase', 'header-nav.weight' => '600' ],
	'header-nav-center' => [ 'header-nav.align' => 'center' ],
	'header-nav-fine' => [ 'header-nav.size' => '80%', 'header-nav.tracking' => '0.16em', 'header-nav.transform' => 'uppercase', 'header-nav.weight' => '300' ],
	'header-nav-large' => [ 'header-nav.font' => 'title', 'header-nav.gap' => '125%', 'header-nav.size' => '125%' ],
	'header-nav-wide' => [ 'header-nav.gap' => '175%' ],
	'header-wrap-dark' => [ 'header-wrap.line' => '0' ],
	'header-wrap-plain' => [ 'header-wrap.line' => '0' ],
	'header-wrap-shadow' => [ 'header-wrap.line' => '0' ],
	'header-wrap-slim' => [ 'header-wrap.space' => '50%' ],
	'header-wrap-tall' => [ 'header-wrap.space' => '200%' ],
	'hours-airy' => [ 'hours.days' => '125%', 'hours.row-gap' => '300%' ],
	'hours-dense' => [ 'hours.row-gap' => '50%' ],
	'hours-table' => [ 'hours.row-gap' => '200%' ],
	'hours-wide' => [ 'hours.width' => '200%' ],
	'icon-bold' => [ 'icon.stroke' => '3' ],
	'icon-ink' => [ 'icon.colour' => 'ink' ],
	'icon-offset' => [ 'icon.colour' => 'ink' ],
	'icon-quiet' => [ 'icon.colour' => 'ink-quiet' ],
	'icon-thin' => [ 'icon.stroke' => '1' ],
	'image-arch' => [ 'image.radius' => '0' ],
	'image-frame' => [ 'image.radius' => '0' ],
	'image-offset' => [ 'image.radius' => '0' ],
	'image-polaroid' => [ 'image.radius' => '0' ],
	'image-round' => [ 'image.radius' => '999px' ],
	'image-square' => [ 'image.radius' => '0' ],
	'menu-float' => [ 'menu.offset' => '150%', 'menu.radius' => '200%' ],
	'newsletter-signup-bold' => [ 'newsletter-signup.radius' => '0' ],
	'newsletter-signup-inside' => [ 'newsletter-signup.gap' => '0', 'newsletter-signup.radius' => '999px' ],
	'newsletter-signup-joined' => [ 'newsletter-signup.gap' => '0' ],
	'newsletter-signup-large' => [ 'newsletter-signup.size' => '115%' ],
	'newsletter-signup-line' => [ 'newsletter-signup.radius' => '0' ],
	'newsletter-signup-pill' => [ 'newsletter-signup.radius' => '999px' ],
	'page-compact' => [ 'space-1' => '85%', 'space-spread' => '0.8', 'text-5' => '90%', 'text-6' => '85%' ],
	'page-legal' => [ 'text-5' => '80%', 'text-6' => '70%', 'weight-title' => '600', 'width' => '44rem' ],
	'page-reading' => [ 'leading' => '1.75', 'text-2' => '112%', 'width' => '46rem' ],
	'posts-pager-joined' => [ 'posts-pager.gap' => '0' ],
	'posts-pager-round' => [ 'posts-pager.radius' => '999px' ],
	'posts-pager-square' => [ 'posts-pager.radius' => '0' ],
	'protected-form-bold' => [ 'protected-form.radius' => '0' ],
	'protected-form-line' => [ 'protected-form.radius' => '0' ],
	'protected-form-pill' => [ 'protected-form.radius' => '999px' ],
	'quote-bar' => [ 'quote.size' => '125%' ],
	'search-form-bold' => [ 'search-form.radius' => '0' ],
	'search-form-joined' => [ 'search-form.gap' => '0' ],
	'search-form-line' => [ 'search-form.radius' => '0' ],
	'search-form-pill' => [ 'search-form.radius' => '999px' ],
	'section-col-bracket' => [ 'section-col.radius' => '0' ],
	'section-col-bubble' => [ 'section-col.radius' => '300%' ],
	'section-col-dashed' => [ 'section-col.line' => '200%' ],
	'section-col-feature' => [ 'section-col.pad' => '150%' ],
	'section-col-glass' => [ 'section-col.radius' => '200%' ],
	'section-col-gradient' => [ 'section-col.line' => '200%' ],
	'section-col-offset' => [ 'section-col.line' => '300%', 'section-col.radius' => '0' ],
	'section-col-outline' => [ 'section-col.line' => '200%' ],
	'section-col-polaroid' => [ 'section-col.radius' => '0' ],
	'section-subtitle-accent' => [ 'section-subtitle.colour' => 'accent', 'section-subtitle.weight' => '600' ],
	'section-subtitle-caps' => [ 'section-subtitle.size' => '85%', 'section-subtitle.tracking' => '0.1em', 'section-subtitle.transform' => 'uppercase' ],
	'section-subtitle-kicker' => [ 'section-subtitle.colour' => 'accent', 'section-subtitle.size' => '80%', 'section-subtitle.tracking' => '0.12em', 'section-subtitle.transform' => 'uppercase', 'section-subtitle.weight' => '600' ],
	'section-subtitle-lead' => [ 'section-subtitle.colour' => 'ink', 'section-subtitle.size' => '125%' ],
	'section-subtitle-lined' => [ 'section-subtitle.size' => '85%', 'section-subtitle.tracking' => '0.1em', 'section-subtitle.transform' => 'uppercase' ],
	'section-subtitle-tag' => [ 'section-subtitle.colour' => 'accent', 'section-subtitle.size' => '80%', 'section-subtitle.weight' => '600' ],
	'section-title-accent' => [ 'section-title.colour' => 'accent' ],
	'section-title-caps' => [ 'section-title.size' => '85%', 'section-title.size-l' => '85%', 'section-title.size-s' => '85%', 'section-title.size-xl' => '85%', 'section-title.tracking' => '0.08em', 'section-title.transform' => 'uppercase', 'section-title.weight' => '600' ],
	'section-title-display' => [ 'section-title.leading' => '1.05', 'section-title.size' => '125%', 'section-title.size-l' => '125%', 'section-title.size-xl' => '130%', 'section-title.tracking' => '-0.02em', 'section-title.weight' => '800' ],
	'section-title-italic' => [ 'section-title.weight' => '400' ],
	'section-title-label' => [ 'section-title.colour' => 'ground' ],
	'section-title-light' => [ 'section-title.leading' => '1.25', 'section-title.tracking' => '0.01em', 'section-title.weight' => '300' ],
	'section-title-outline' => [ 'section-title.weight' => '800' ],
	'section-title-quiet' => [ 'section-title.colour' => 'ink-quiet', 'section-title.weight' => '400' ],
	'section-title-rule' => [ 'section-title.rule' => '0.125rem' ],
	'section-wrap-hero' => [ 'section-wrap.space' => '200%' ],
	'section-wrap-sheet' => [ 'section-wrap.space' => '125%' ],
	'section-wrap-slant' => [ 'section-wrap.space' => '130%' ],
	'section-wrap-slim' => [ 'section-wrap.space' => '40%' ],
	'slider-cards' => [ 'slider.gap' => '150%', 'slider.radius' => '200%' ],
	'slider-plain' => [ 'slider.radius' => '0' ],
	'social-plain' => [ 'social.size' => '85%' ],
	'table-striped' => [ 'table.pad' => '150%' ],
	'tabs-boxed' => [ 'tabs.line' => '0' ],
	'tabs-pills' => [ 'tabs.line' => '0' ],
	'text-code' => [ 'text.size' => '95%' ],
	'text-columns' => [ 'text.measure' => '170%' ],
	'text-fine' => [ 'text.size' => '85%' ],
	'text-lead' => [ 'text.measure' => '60ch', 'text.size' => '130%' ],
];

check( 'the looks of values are the ones planned and say the values planned: no other look has a value', array_filter( array_map( static fn( array $look ): array => $look['tokens'], $looks ) ) === $said );
// The control: the rule that takes the additions refuses a word of no axis and a token of another component, and takes the one delivered
$goodMod = [ 'contract' => 'basis@^1.0', 'mods' => [ 'table' => [ 'dense' => [ 'tokens' => [ 'table.pad' => '50%' ] ] ] ] ];
$wrongAxis = $goodMod;
$wrongAxis['mods']['table'] = [ 'tight' => $goodMod['mods']['table']['dense'] ];
$foreignToken = $goodMod;
$foreignToken['mods']['table']['dense']['tokens'] = [ 'button.radius' => '0' ];
check( 'the rule for an addition takes mod-table-dense and refuses a word that is no addition of the kernel (mod-table-tight) and a value of a token of another component (button.radius in mod-table-dense)',
	ldvModProblem( $appData, 'mod-table-dense', $goodMod, 'table' )[0] === '' && ldvModProblem( $appData, 'mod-table-tight', $wrongAxis, 'table' )[0] !== '' && ldvModProblem( $appData, 'mod-table-dense', $foreignToken, 'table' )[0] !== ''
	&& ldvModProblem( $appData, 'mod-table-dense', $goodMod, 'collection' )[0] !== '' );
check( 'the additions delivered are the ones planned, each with the values planned: the density of a table', array_map( static fn( array $mod ): array => [ $mod['component'], $mod['axis'], $mod['word'], $mod['tokens'] ], $mods ) === [
	'mod-table-airy' => [ 'table', 'density', 'airy', [ 'table.pad' => '175%' ] ],
	'mod-table-dense' => [ 'table', 'density', 'dense', [ 'table.pad' => '50%' ] ],
] );
// The bar form of the quote component draws no mark: of all the declarations of content the pool delivers for each pseudo-element of the words, in the order of the rules and of
// the declarations within one, the last says none (each selector of a list counts), or the mark of the standard part would show above the words
$noMark = [ 'before' => '', 'after' => '' ];
$barCss = (string) preg_replace( '#/\*.*?\*/#s', '', (string) ( $looks['quote-bar']['css'] ?? '' ) );

if( preg_match_all( '#([^{}]+)\{([^{}]*)\}#', $barCss, $rules, PREG_SET_ORDER ) > 0 )
	foreach( $rules as $rule )
		foreach( explode( ',', $rule[1] ) as $selector )
			if( preg_match( '#^\.quote--look-bar \.quote-text::(before|after)$#', trim( $selector ), $pseudo ) === 1 )
				foreach( explode( ';', $rule[2] ) as $declaration )
					if( preg_match( '#^\s*content\s*:\s*(.*?)\s*$#s', $declaration, $value ) === 1 )
						$noMark[$pseudo[1]] = $value[1];

check( 'the bar form of the quote draws no mark: the words of the quote have content none before and after', $noMark === [ 'before' => 'none', 'after' => 'none' ] );

// The ground each look stands on
$grounds = [
	'footer-wrap-brand' => 'primary',
	'footer-wrap-inset' => 'tint',
	'footer-wrap-rounded' => 'dark',
	'header-wrap-dark' => 'dark',
	'page-brand' => 'primary',
	'page-dark' => 'dark',
	'section-col-bubble' => 'tint',
	'section-col-cap' => 'base',
	'section-col-feature' => 'primary',
	'section-col-glow' => 'base',
	'section-col-lift' => 'base',
	'section-col-polaroid' => 'base',
	'section-col-shadow' => 'base',
	'section-col-tile' => 'tint',
	'section-wrap-boxed' => 'tint',
	'section-wrap-slim' => 'alt',
];

check( 'the looks that stand on a ground are the ones planned, each on the ground planned: no other look has one', array_filter( array_map( static fn( array $look ): ?string => $look['ground'], $looks ) ) === $grounds );

// The looks that have nothing left for their css
$withoutCss = [
	'accordion-boxed',
	'accordion-item-chevron',
	'accordion-item-large',
	'accordion-item-plain',
	'button-big',
	'button-bold',
	'button-fine',
	'button-pill',
	'button-square',
	'counter-accent',
	'counter-display',
	'counter-light',
	'event-when-pill',
	'footer-logo-large',
	'footer-wrap-large',
	'footer-wrap-slim',
	'footer-wrap-tall',
	'form-large',
	'gallery-airy',
	'gallery-rounded',
	'gallery-tight',
	'header-logo-large',
	'header-logo-small',
	'header-nav-bold',
	'header-nav-caps',
	'header-nav-center',
	'header-nav-fine',
	'header-nav-large',
	'header-nav-wide',
	'header-wrap-dark',
	'header-wrap-plain',
	'header-wrap-slim',
	'header-wrap-tall',
	'hours-airy',
	'hours-dense',
	'hours-wide',
	'icon-bold',
	'icon-ink',
	'icon-quiet',
	'icon-thin',
	'image-round',
	'image-square',
	'newsletter-signup-large',
	'newsletter-signup-pill',
	'page-compact',
	'page-legal',
	'page-reading',
	'posts-pager-round',
	'posts-pager-square',
	'protected-form-pill',
	'search-form-pill',
	'section-subtitle-accent',
	'section-subtitle-caps',
	'section-subtitle-kicker',
	'section-subtitle-lead',
	'section-title-accent',
	'section-title-caps',
	'section-title-display',
	'section-title-light',
	'section-title-quiet',
	'section-wrap-hero',
	'section-wrap-slim',
	'text-lead',
];

check( 'a look that has nothing left for its css has no css: the ones planned, and no other look is without', array_keys( array_filter( $looks, static fn( array $look ): bool => $look['css'] === null ) ) === $withoutCss );

// The directions each look speaks, in the order the kernel keeps them in
$directions = [
	'accordion-accent' => [ 'classic', 'modern' ],
	'accordion-boxed' => [ 'soft', 'classic' ],
	'accordion-filled' => [ 'soft', 'modern' ],
	'accordion-item-chevron' => [ 'clear', 'classic', 'modern' ],
	'accordion-item-large' => [ 'editorial', 'fine', 'poster' ],
	'accordion-item-lead' => [ 'technical', 'classic' ],
	'accordion-item-plain' => [ 'editorial', 'fine' ],
	'accordion-minimal' => [ 'clear', 'editorial', 'fine' ],
	'accordion-numbered' => [ 'clear', 'editorial' ],
	'button-arrow' => [ 'classic', 'modern' ],
	'button-big' => [ 'poster', 'modern' ],
	'button-bold' => [ 'sharp', 'poster' ],
	'button-bracket' => [ 'technical' ],
	'button-caps' => [ 'clear', 'sharp' ],
	'button-cut' => [ 'sharp', 'technical' ],
	'button-double' => [ 'fine', 'classic' ],
	'button-fill' => [ 'editorial', 'modern' ],
	'button-fine' => [ 'fine' ],
	'button-ghost' => [ 'clear', 'fine' ],
	'button-glow' => [ 'modern' ],
	'button-gradient' => [ 'modern' ],
	'button-group-joined' => [ 'clear', 'technical', 'modern' ],
	'button-group-spread' => [ 'editorial' ],
	'button-group-stacked' => [ 'classic' ],
	'button-ink' => [ 'clear', 'sharp', 'fine' ],
	'button-key' => [ 'soft', 'playful' ],
	'button-lift' => [ 'classic', 'modern' ],
	'button-link' => [ 'clear', 'editorial', 'modern' ],
	'button-offset' => [ 'sharp', 'playful' ],
	'button-pill' => [ 'soft', 'modern' ],
	'button-slant' => [ 'poster', 'playful' ],
	'button-soft' => [ 'soft', 'modern' ],
	'button-square' => [ 'clear', 'sharp' ],
	'button-underline' => [ 'editorial', 'fine' ],
	'collection-list-cards' => [ 'soft', 'classic' ],
	'collection-list-columns' => [ 'editorial', 'classic' ],
	'collection-list-cross' => [ 'classic' ],
	'collection-list-divided' => [ 'clear', 'editorial' ],
	'collection-list-inline' => [ 'clear', 'editorial' ],
	'collection-list-steps' => [ 'classic', 'modern' ],
	'collection-list-tags' => [ 'soft', 'modern' ],
	'collection-list-timeline' => [ 'editorial', 'classic' ],
	'consent-compact' => [ 'clear', 'technical' ],
	'consent-contrast' => [ 'sharp', 'poster' ],
	'consent-float' => [ 'soft', 'modern' ],
	'copy-field' => [ 'classic', 'modern' ],
	'counter-accent' => [ 'playful', 'classic', 'modern' ],
	'counter-circle' => [ 'playful', 'classic' ],
	'counter-display' => [ 'poster' ],
	'counter-label-first' => [ 'technical', 'classic' ],
	'counter-light' => [ 'fine' ],
	'counter-rule' => [ 'clear', 'editorial' ],
	'counter-tile' => [ 'soft', 'classic' ],
	'event-when-pill' => [ 'soft', 'modern' ],
	'event-when-solid' => [ 'poster', 'classic' ],
	'footer-col-divided' => [ 'editorial', 'classic' ],
	'footer-legal-centred' => [ 'fine', 'classic' ],
	'footer-logo-large' => [ 'poster' ],
	'footer-logo-mono' => [ 'clear', 'fine' ],
	'footer-nav-column' => [ 'classic' ],
	'footer-wrap-brand' => [ 'poster', 'playful' ],
	'footer-wrap-inset' => [ 'soft', 'modern' ],
	'footer-wrap-large' => [ 'editorial', 'poster' ],
	'footer-wrap-rounded' => [ 'soft', 'modern' ],
	'footer-wrap-slim' => [ 'clear', 'technical' ],
	'footer-wrap-tall' => [ 'fine', 'poster' ],
	'form-bold' => [ 'sharp', 'poster' ],
	'form-card' => [ 'classic', 'modern' ],
	'form-columns' => [ 'classic', 'modern' ],
	'form-compact' => [ 'technical', 'classic' ],
	'form-contrast' => [ 'sharp', 'poster' ],
	'form-large' => [ 'fine', 'poster' ],
	'form-offset' => [ 'sharp', 'playful' ],
	'form-pill' => [ 'soft', 'playful' ],
	'form-quiet' => [ 'clear', 'fine' ],
	'form-soft' => [ 'soft', 'modern' ],
	'form-wide' => [ 'poster', 'modern' ],
	'gallery-airy' => [ 'fine' ],
	'gallery-circle' => [ 'soft', 'playful' ],
	'gallery-mono' => [ 'clear', 'editorial', 'fine' ],
	'gallery-rounded' => [ 'soft' ],
	'gallery-strip' => [ 'editorial', 'modern' ],
	'gallery-tight' => [ 'clear', 'technical' ],
	'header-logo-large' => [ 'poster' ],
	'header-logo-small' => [ 'clear', 'technical' ],
	'header-nav-bold' => [ 'sharp', 'poster' ],
	'header-nav-box' => [ 'sharp', 'classic' ],
	'header-nav-caps' => [ 'clear', 'sharp' ],
	'header-nav-center' => [ 'editorial', 'classic' ],
	'header-nav-dot' => [ 'playful', 'modern' ],
	'header-nav-fine' => [ 'fine' ],
	'header-nav-large' => [ 'editorial', 'poster' ],
	'header-nav-wide' => [ 'clear', 'fine' ],
	'header-wrap-dark' => [ 'poster', 'modern' ],
	'header-wrap-plain' => [ 'clear', 'fine' ],
	'header-wrap-shadow' => [ 'classic', 'modern' ],
	'header-wrap-slim' => [ 'clear', 'technical' ],
	'header-wrap-tall' => [ 'fine', 'poster' ],
	'hours-airy' => [ 'editorial', 'fine' ],
	'hours-dense' => [ 'technical' ],
	'hours-dots' => [ 'editorial', 'classic' ],
	'hours-table' => [ 'technical', 'classic' ],
	'hours-today' => [ 'classic', 'modern' ],
	'hours-today-badge' => [ 'soft', 'modern' ],
	'hours-today-dot' => [ 'clear', 'modern' ],
	'hours-wide' => [ 'classic' ],
	'icon-blob' => [ 'soft', 'playful' ],
	'icon-bold' => [ 'sharp', 'poster', 'playful' ],
	'icon-circle' => [ 'clear', 'classic' ],
	'icon-hex' => [ 'technical' ],
	'icon-ink' => [ 'clear', 'fine' ],
	'icon-offset' => [ 'sharp', 'playful' ],
	'icon-quiet' => [ 'fine', 'classic' ],
	'icon-square' => [ 'sharp', 'technical' ],
	'icon-thin' => [ 'clear', 'fine' ],
	'icon-tint' => [ 'soft', 'modern' ],
	'image-arch' => [ 'soft', 'fine' ],
	'image-caption-over' => [ 'editorial', 'modern' ],
	'image-frame' => [ 'fine', 'classic' ],
	'image-mono' => [ 'clear', 'editorial', 'fine' ],
	'image-offset' => [ 'sharp', 'playful' ],
	'image-polaroid' => [ 'playful' ],
	'image-round' => [ 'soft', 'playful' ],
	'image-square' => [ 'clear', 'sharp', 'editorial' ],
	'image-stack' => [ 'editorial', 'playful' ],
	'image-tilt' => [ 'playful' ],
	'menu-float' => [ 'soft', 'modern' ],
	'menu-pill' => [ 'soft', 'modern' ],
	'menu-underline' => [ 'clear', 'classic' ],
	'newsletter-signup-bold' => [ 'sharp', 'poster' ],
	'newsletter-signup-card' => [ 'classic', 'modern' ],
	'newsletter-signup-contrast' => [ 'sharp', 'poster' ],
	'newsletter-signup-inside' => [ 'soft', 'modern' ],
	'newsletter-signup-joined' => [ 'clear', 'modern' ],
	'newsletter-signup-large' => [ 'poster' ],
	'newsletter-signup-line' => [ 'clear', 'editorial', 'fine' ],
	'newsletter-signup-pill' => [ 'soft', 'playful' ],
	'newsletter-signup-soft' => [ 'soft', 'modern' ],
	'page-brand' => [ 'poster', 'playful' ],
	'page-compact' => [ 'clear', 'technical' ],
	'page-dark' => [ 'poster', 'modern' ],
	'page-legal' => [ 'clear', 'classic' ],
	'page-reading' => [ 'editorial', 'fine' ],
	'posts-pager-joined' => [ 'technical', 'classic' ],
	'posts-pager-plain' => [ 'clear', 'editorial', 'fine' ],
	'posts-pager-round' => [ 'soft', 'modern' ],
	'posts-pager-square' => [ 'clear', 'sharp' ],
	'protected-form-bold' => [ 'sharp', 'poster' ],
	'protected-form-card' => [ 'classic', 'modern' ],
	'protected-form-line' => [ 'clear', 'fine' ],
	'protected-form-pill' => [ 'soft', 'playful' ],
	'protected-form-soft' => [ 'soft', 'modern' ],
	'quote-bar' => [ 'editorial', 'fine' ],
	'search-form-bold' => [ 'sharp', 'poster' ],
	'search-form-joined' => [ 'clear', 'modern' ],
	'search-form-line' => [ 'clear', 'fine' ],
	'search-form-pill' => [ 'soft', 'playful' ],
	'search-form-soft' => [ 'soft', 'modern' ],
	'section-col-accent' => [ 'clear', 'classic' ],
	'section-col-bracket' => [ 'fine', 'technical' ],
	'section-col-bubble' => [ 'soft', 'playful' ],
	'section-col-cap' => [ 'classic' ],
	'section-col-dashed' => [ 'playful', 'technical' ],
	'section-col-feature' => [ 'poster' ],
	'section-col-glass' => [ 'modern' ],
	'section-col-glow' => [ 'modern' ],
	'section-col-gradient' => [ 'modern' ],
	'section-col-lift' => [ 'classic', 'modern' ],
	'section-col-note' => [ 'technical', 'classic' ],
	'section-col-numbered' => [ 'editorial', 'poster' ],
	'section-col-offset' => [ 'sharp', 'playful' ],
	'section-col-outline' => [ 'clear', 'technical' ],
	'section-col-polaroid' => [ 'playful' ],
	'section-col-ruled' => [ 'clear', 'editorial' ],
	'section-col-shadow' => [ 'classic', 'modern' ],
	'section-col-stat' => [ 'poster', 'classic' ],
	'section-col-tile' => [ 'soft', 'modern' ],
	'section-col-tilt' => [ 'playful' ],
	'section-row-panel' => [ 'soft', 'classic' ],
	'section-row-ruled' => [ 'clear', 'editorial', 'technical' ],
	'section-row-steps' => [ 'classic', 'modern' ],
	'section-row-timeline' => [ 'editorial', 'classic' ],
	'section-subtitle-accent' => [ 'playful', 'classic' ],
	'section-subtitle-caps' => [ 'fine', 'technical' ],
	'section-subtitle-italic' => [ 'editorial', 'fine' ],
	'section-subtitle-kicker' => [ 'clear', 'classic', 'modern' ],
	'section-subtitle-lead' => [ 'editorial', 'poster' ],
	'section-subtitle-lined' => [ 'fine', 'classic' ],
	'section-subtitle-tag' => [ 'soft', 'modern' ],
	'section-title-accent' => [ 'playful', 'modern' ],
	'section-title-bar' => [ 'poster', 'classic' ],
	'section-title-caps' => [ 'clear', 'fine', 'technical' ],
	'section-title-display' => [ 'sharp', 'poster' ],
	'section-title-gradient' => [ 'modern' ],
	'section-title-highlight' => [ 'editorial', 'playful' ],
	'section-title-italic' => [ 'editorial', 'fine' ],
	'section-title-label' => [ 'sharp', 'poster' ],
	'section-title-light' => [ 'fine' ],
	'section-title-lined' => [ 'editorial', 'fine' ],
	'section-title-marker' => [ 'sharp', 'classic' ],
	'section-title-outline' => [ 'poster', 'modern' ],
	'section-title-overline' => [ 'sharp', 'editorial' ],
	'section-title-quiet' => [ 'clear', 'fine' ],
	'section-title-rule' => [ 'editorial', 'classic' ],
	'section-wrap-boxed' => [ 'soft', 'modern' ],
	'section-wrap-divider' => [ 'clear', 'editorial' ],
	'section-wrap-dots' => [ 'playful', 'technical' ],
	'section-wrap-double' => [ 'editorial', 'classic' ],
	'section-wrap-fade' => [ 'soft', 'fine' ],
	'section-wrap-frame' => [ 'sharp', 'poster' ],
	'section-wrap-gradient' => [ 'soft', 'modern' ],
	'section-wrap-grid' => [ 'technical' ],
	'section-wrap-hero' => [ 'fine', 'poster' ],
	'section-wrap-numbered' => [ 'editorial', 'poster' ],
	'section-wrap-rail' => [ 'editorial', 'fine' ],
	'section-wrap-sheet' => [ 'soft', 'modern' ],
	'section-wrap-slant' => [ 'poster', 'playful' ],
	'section-wrap-slim' => [ 'clear', 'technical' ],
	'section-wrap-split' => [ 'editorial', 'modern' ],
	'section-wrap-spotlight' => [ 'modern' ],
	'section-wrap-stripe' => [ 'sharp', 'classic' ],
	'slider-cards' => [ 'classic', 'modern' ],
	'slider-peek' => [ 'modern' ],
	'slider-plain' => [ 'clear', 'editorial' ],
	'social-pills' => [ 'soft', 'modern' ],
	'social-plain' => [ 'clear', 'fine' ],
	'social-solid' => [ 'poster', 'modern' ],
	'social-stack' => [ 'classic' ],
	'spacer-bar' => [ 'poster', 'classic' ],
	'spacer-dots' => [ 'editorial', 'fine' ],
	'spacer-line' => [ 'clear', 'editorial', 'classic' ],
	'spacer-zigzag' => [ 'playful' ],
	'table-boxed' => [ 'soft', 'modern' ],
	'table-head' => [ 'sharp', 'classic' ],
	'table-price' => [ 'editorial', 'classic' ],
	'table-ruled' => [ 'editorial', 'fine' ],
	'table-striped' => [ 'technical', 'classic' ],
	'tabs-boxed' => [ 'technical', 'classic' ],
	'tabs-centred' => [ 'editorial', 'classic' ],
	'tabs-justified' => [ 'technical', 'classic' ],
	'tabs-pills' => [ 'soft', 'modern' ],
	'tabs-segmented' => [ 'soft', 'modern' ],
	'tabs-underline' => [ 'clear', 'classic' ],
	'tabs-vertical' => [ 'technical', 'classic' ],
	'text-check' => [ 'classic', 'modern' ],
	'text-code' => [ 'technical' ],
	'text-columns' => [ 'editorial' ],
	'text-dropcap' => [ 'editorial', 'fine' ],
	'text-fine' => [ 'technical', 'classic' ],
	'text-justify' => [ 'editorial', 'classic' ],
	'text-lead' => [ 'editorial', 'poster' ],
	'text-note' => [ 'soft', 'classic' ],
	'ticker-band' => [ 'editorial', 'classic' ],
	'ticker-caps' => [ 'sharp', 'poster' ],
	'ticker-divided' => [ 'editorial', 'playful' ],
	'ticker-fade' => [ 'fine', 'modern' ],
	'ticker-mono' => [ 'fine', 'classic' ],
];

check( 'every delivered look carries directions the kernel accepts: one to three different words of its list, in its order', array_keys( array_filter( $looks, static fn( array $look ): bool => \Nino\Components::directionsValid( $look['directions'] ) === false ) ) === [] );
check( 'the directions of each look are the ones planned: no look lacks them, none has others', array_map( static fn( array $look ): mixed => $look['directions'], $looks ) === $directions );

$travelled = [];

foreach( $said as $name => $values )
	if( ( (array) json_decode( (string) ( $roundFiles[$roundOf[$name] ?? 0]['parts/'. $looks[$name]['group']. '/part.json'] ?? '' ), true )['looks'][$looks[$name]['component']][$looks[$name]['word']]['tokens'] ?? [] ) !== $values )
		$travelled[] = $name;

check( 'the values of each look are in the part.json of the working theme of its round as they are delivered'. ( $travelled !== [] ? ': '. json_encode( $travelled ) : '' ), $travelled === [] );
// The control: the checker refuses a value of no form and a token of another component; a word the kind has not is the compiler's to drop
$poisoned = static function( array $files, string $group, string $component, string $look, array $values ) use ( &$appData ): ?array {

	$part = (array) json_decode( (string) $files['parts/'. $group. '/part.json'], true );
	$part['looks'][$component][$look]['tokens'] = $values;
	$files['parts/'. $group. '/part.json'] = (string) json_encode( $part );

	return \Nino\Packages::check( $appData, 'theme', $files );
};
$capsFiles = $roundFiles[$roundOf['button-caps'] ?? 0];
$checkedOf = array_filter( $roundFiles, static fn( array $files ): bool => \Nino\Packages::check( $appData, 'theme', $files ) === null );

check( 'the checker of the kernel takes the working theme of every round, and refuses it with a value of no form or a token of another component in one of the looks',
	count( $checkedOf ) === count( $roundFiles ) && $poisoned( $capsFiles, 'button', 'button', 'caps', [ 'button.transform' => 'UPPER' ] ) !== null && $poisoned( $capsFiles, 'button', 'button', 'caps', [ 'form.radius' => '0' ] ) !== null
	&& $poisoned( $capsFiles, 'button', 'button', 'caps', [ 'button.radius' => '0', 'button.transform' => 'uppercase' ] ) === null );

$compiledOf = array_map( static fn( array $files ): array => Theme\Compiler::compile( $appData, $files ), $roundFiles );
$dropped = array_merge( ...array_column( $compiledOf, 'dropped' ) );
// The control: a word the kind has not passes the checker (its form is good) and is dropped by the compiler, with its look
$shout = (array) json_decode( $capsFiles['parts/button/part.json'], true );
$shout['looks']['button']['caps']['tokens'] = [ 'button.transform' => 'shout' ];
$shouted = Theme\Compiler::compile( $appData, array_replace( $capsFiles, [ 'parts/button/part.json' => (string) json_encode( $shout ) ] ) );

check( 'the compiler drops none of the values of the looks - and drops a word the kind has not, with its look'. ( $dropped !== [] ? ': '. json_encode( $dropped ) : '' ),
	$dropped === [] && $poisoned( $capsFiles, 'button', 'button', 'caps', [ 'button.transform' => 'shout' ] ) === null
	&& $shouted['dropped'] === [ [ 'part' => 'button', 'token' => 'button.transform', 'value' => 'shout', 'why' => 'value', 'look' => 'button.caps' ] ] );

$groups = \Nino\Components::groups( $appData );
$unwritten = [];

foreach( $said as $name => $values ) {

	$look = $looks[$name];
	$page = $look['component'] === 'page';
	$css = (string) ( $compiledOf[$roundOf[$name] ?? 0]['css'] ?? '' );
	$selector = $page ? ':root.page--look-'. $look['word']. ' {' : '.'. $look['component']. '--look-'. $look['word']. ' {';
	$from = strpos( $css, $page ? $selector : '/* look '. $look['component']. '.'. $look['word']. ' */' );
	$rule = $from === false ? '' : (string) strstr( substr( $css, $from ), '}', true );

	foreach( $values as $key => $value ) {

		// The tokens of the page are named without the page and written as --page-<name>
		$spec = $page ? [ 'token' => '--page-'. $key ] + \Nino\Components::PAGE['--page-'. $key] : $groups[$look['group']]['tokens'][$key];

		if( str_contains( $rule, $selector ) === false || str_contains( $rule, $spec['token']. ': '. \Nino\Components::written( $spec, $value ). ';' ) === false )
			$unwritten[] = $name. ' '. $key;
	}
}

// Every entry is held to the checker and the compiler in its round, and to the import in D: a round the loops leave out leaves entries unchecked
$covered = array_sum( array_map( static fn( int $round ): int => count( $rounds[$round] ), array_keys( array_intersect_key( $compiledOf, $checkedOf ) ) ) );

check( 'every entry is checked in its round - '. count( $looks ). ': arrived with its css, on the website, held to the checker and the compiler'. ( [ $cssChecked, $siteChecked, $covered ] !== [ count( $looks ), count( $looks ), count( $looks ) ] ? ': '. json_encode( [ $cssChecked, $siteChecked, $covered ] ) : '' ), [ $cssChecked, $siteChecked, $covered ] === [ count( $looks ), count( $looks ), count( $looks ) ] );

check( 'the stylesheet has each value under the class of its look, as the kernel writes the value of the kind'. ( $unwritten !== [] ? ': '. json_encode( $unwritten ) : '' ), $unwritten === [] );

check( 'the pill says the padding at the sides as a share of the default of the token, which reads the padding of the button: the rule works it out where it is set', str_contains( (string) ( $compiledOf[$roundOf['button-pill'] ?? 0]['css'] ?? '' ), '--button-space-inline: calc( ( calc( var(--button-space) * 2.5 ) ) * 1.25 );' ) === true );

// A look that paints a field of its own sets what the fill of the page that is ink sets for the field it paints (the writing and the placeholder of the gate are the ground, which reads on ink only): the writing the
// component has on the ground of the page, and the placeholder where the gate would leave one that does not read; a look whose fill stays the one of the gate sets its placeholder only where the fill is not ink.
// Each entry: [ the at-rule, the selector, a declaration it has ] - and the entries of the placeholder that the gate answers have no rule of this selector outside of it
$gate = '@container not style( --page-field-fill: ink )';
$inkQuiet = 'color: var(--brand-ink-quiet)';
$ownFill = [
	'form-soft' => [ [ '', '.form--look-soft .form-control', 'color: inherit' ], [ '', '.form--look-soft .form-control::placeholder', 'color: revert' ] ],
	'newsletter-signup-line' => [ [ '', '.newsletter-signup--look-line .newsletter-signup-control', 'color: inherit' ], [ '', '.newsletter-signup--look-line .newsletter-signup-control::placeholder', $inkQuiet ] ],
	'newsletter-signup-soft' => [ [ '', '.newsletter-signup--look-soft .newsletter-signup-control', 'color: inherit' ], [ '', '.newsletter-signup--look-soft .newsletter-signup-control::placeholder', $inkQuiet ] ],
	'search-form-line' => [ [ '', '.search-form--look-line .search-form-input', 'color: var(--brand-ink)' ], [ '', '.search-form--look-line .search-form-input::placeholder', $inkQuiet ], [ '', '.search-form--look-line .search-form-input::placeholder', 'opacity: 1' ] ],
	'search-form-soft' => [ [ '', '.search-form--look-soft .search-form-input', 'color: var(--brand-ink)' ], [ '', '.search-form--look-soft .search-form-input::placeholder', $inkQuiet ] ],
	'protected-form-line' => [ [ '', '.protected-form--look-line .protected-form-input', 'color: var(--brand-ink)' ] ],
	'protected-form-soft' => [ [ '', '.protected-form--look-soft .protected-form-input', 'color: var(--brand-ink)' ] ],
	'newsletter-signup-bold' => [ [ $gate, '.newsletter-signup--look-bold .newsletter-signup-control::placeholder', $inkQuiet ] ],
	'newsletter-signup-card' => [ [ $gate, '.newsletter-signup--look-card .newsletter-signup-control::placeholder', $inkQuiet ] ],
	'newsletter-signup-joined' => [ [ $gate, '.newsletter-signup--look-joined .newsletter-signup-control::placeholder', $inkQuiet ] ],
	'newsletter-signup-inside' => [
		[ '@media ( min-width: 640px )', '.newsletter-signup--look-inside.newsletter-signup--inline .newsletter-signup-control', 'color: inherit' ],
		[ '@media ( min-width: 640px )', '.newsletter-signup--look-inside.newsletter-signup--inline .newsletter-signup-control::placeholder', $inkQuiet ],
		[ $gate, '.newsletter-signup--look-inside .newsletter-signup-control::placeholder', $inkQuiet ],
	],
];
$gated = [ 'newsletter-signup-bold', 'newsletter-signup-card', 'newsletter-signup-joined', 'newsletter-signup-inside' ];
$ownFillLacks = [];

foreach( $ownFill as $name => $wanted ) {

	$rules = ldvRules( (string) ( $looks[$name]['css'] ?? '' ) );

	foreach( $wanted as [ $within, $selector, $declaration ] )
		if( array_filter( $rules, static fn( array $rule ): bool => $rule[0] === $within && $rule[1] === $selector && in_array( $declaration, $rule[2], true ) ) === [] )
			$ownFillLacks[$name][] = ( $within === '' ? '' : $within. ' ' ). $selector. ' { '. $declaration. ' }';

	// The placeholder that the gate answers stands only in the gate, and the compiled style sheet of the website keeps the gate
	if( in_array( $name, $gated, true ) === true ) {

		$ungated = array_filter( $rules, static fn( array $rule ): bool => $rule[0] === '' && str_ends_with( $rule[1], '::placeholder' ) );
		$kept = str_contains( (string) preg_replace( '#\s+#', ' ', (string) ( $compiledOf[$roundOf[$name] ?? 0]['css'] ?? '' ) ), $gate. ' { .'. $looks[$name]['component']. '--look-'. $looks[$name]['word']. ' .newsletter-signup-control::placeholder {' );

		if( $ungated !== [] || $kept === false )
			$ownFillLacks[$name][] = $ungated !== [] ? 'a placeholder outside of the gate' : 'the gate in the style sheet of the website';
	}
}

check( 'the looks that paint a field of their own set its writing and the placeholder as the component has them on the ground of the page, the others answer the fill ink in a gate'. ( $ownFillLacks !== [] ? ': '. json_encode( $ownFillLacks ) : '' ), $ownFillLacks === [] );

check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $appData );

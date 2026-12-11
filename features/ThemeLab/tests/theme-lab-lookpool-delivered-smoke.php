<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-lookpool-delivered-smoke.php		Contract test for the looks the feature delivers in pool-looks/<entry>/: every one is an entry to the check of the look pool with every feature of the catalogue switched
 *																						on, one look of one component, a word the schema of the component has not, labels in both languages, only the tokens of its own component and the brand in its css, and the
 *																						working theme takes it. The folder is not there while the maintainer has put no entry in it: the suite then says so and holds what it can
 *
 *																						A. the folder pool-looks/ of the feature: what is in it, and no folder parts/ or looks/ beside it that the kernel would read as a part or the looks of the feature
 *																						B. each entry: listed without a reason, not off, one part.json with one look and its css and no other file, the key <component>-<look>, the word, the labels, the contract
 *																						C. the rule of the build: no colour and no measure of its own in the css - the values are tokens of its component, of the page or of the brand
 *																						D. importing: every entry is taken into the working theme, and the css of the website has the look
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-lookpool-delivered-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-lookpool-delivered-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;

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

check( 'the features of the lab are on, and so is Forms, whose component form two of the entries are of', array_diff( [ 'basis', 'design', 'theme', 'builder', 'theme-lab', 'forms' ], array_keys( \Nino\Features::all( $appData ) ) ) === [] && array_intersect( [ 'basis', 'design', 'theme', 'builder', 'theme-lab', 'forms' ], array_keys( $off ) ) === [] );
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

foreach( $names as $name ) {

	$files = ldvFilesOf( $pool. '/'. $name );
	$row = $rows[$name] ?? [];
	$parts = array_values( array_filter( array_keys( $files ), static fn( string $path ): bool => preg_match( '#^parts/[a-z][a-z0-9-]*/part\.json$#D', $path ) === 1 ) );
	$css = array_values( array_filter( array_keys( $files ), static fn( string $path ): bool => preg_match( '#^parts/[a-z][a-z0-9-]*/looks/[a-z][a-z0-9-]*\.[a-z][a-z0-9-]*\.css$#D', $path ) === 1 ) );

	if( ( $row['reason'] ?? 'not listed' ) !== '' || ( $row['off'] ?? true ) !== false ) {
		$problems[$name] = 'refused or off: '. (string) ( $row['reason'] ?? 'not listed' );
		continue;
	}

	if( count( $parts ) !== 1 || count( $css ) !== 1 || count( $files ) !== 2 ) {
		$problems[$name] = 'files: '. implode( ', ', array_keys( $files ) );
		continue;
	}

	$json = (array) json_decode( $files[$parts[0]], true );
	$component = (string) array_key_first( (array) ( $json['looks'] ?? [] ) );
	$words = array_keys( (array) ( $json['looks'][$component] ?? [] ) );
	$word = (string) ( $words[0] ?? '' );
	$entry = (array) ( $json['looks'][$component][$word] ?? [] );

	if( array_keys( $json ) !== [ 'contract', 'looks' ] || count( (array) $json['looks'] ) !== 1 || count( $words ) !== 1 )
		$problems[$name] = 'part.json is more than the contract and one look of one component';
	elseif( $name !== $component. '-'. $word || basename( $css[0] ) !== $component. '.'. $word. '.css' )
		$problems[$name] = 'key or file does not say <component>-<look>';
	elseif( $word === 'regular' || in_array( $word, (array) ( $appData[\Nino\Components::REGISTRY][$component]['looks'] ?? [] ), true ) === true )
		$problems[$name] = 'the word is one of the schema of the component';
	elseif( array_keys( (array) ( $entry['label'] ?? [] ) ) !== [ 'de_DE', 'en_US' ] || in_array( '', (array) $entry['label'], true ) === true )
		$problems[$name] = 'labels in de_DE and en_US are missing';
	elseif( ( $row['labels'] ?? [] ) !== $entry['label'] || ( $row['component'] ?? '' ) !== $component || ( $row['look'] ?? '' ) !== $word )
		$problems[$name] = 'the list does not say what the entry says';
	else
		$looks[$name] = [ 'component' => $component, 'word' => $word, 'css' => $files[$css[0]], 'ground' => $entry['ground'] ?? null, 'group' => $row['group'] ?? '' ];
}

check( 'every look the feature delivers - '. count( $names ). ' - is an entry to the check of the look pool, one look of one component, with a word of its own, its key and its labels'. ( $problems !== [] ? ': '. json_encode( $problems ) : '' ), $problems === [] );

check( 'the components the entries are of are all in the register of this project', array_diff( array_column( $looks, 'component' ), array_keys( $appData[\Nino\Components::REGISTRY] ) ) === [] );

echo "\nC. The rule of the build\n";

$loose = [];

foreach( $looks as $name => $look ) {

	// What a stylesheet does not carry of its own: a colour (hex, a function, a name of one the way a keyword is) and a length that has a unit - a number with no unit is a ratio, 0 is none
	$bare = (string) preg_replace( [ '#/\*.*?\*/#s', '#var\(\s*--[a-z0-9-]+\s*\)#i' ], '', $look['css'] );

	if( preg_match( '/#[0-9a-f]{3,8}\b|\b(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch|color)\(/i', $bare ) === 1 )
		$loose[$name][] = 'a colour of its own';

	if( preg_match( '/(?<![\w.-])-?\d*\.?\d+(?:px|rem|em|ex|ch|vw|vh|vmin|vmax|svh|svw|dvh|dvw|pt|pc|cm|mm|in|q)\b/i', preg_replace( '/@media[^{]*/i', '', $bare ) ?? $bare ) === 1 )
		$loose[$name][] = 'a measure of its own';

	if( preg_match( '/\b(?:white|black|red|green|blue|gr[ae]y|silver|orange|yellow|purple|pink|brown|navy|teal)\b/i', $bare ) === 1 )
		$loose[$name][] = 'a colour by its name';
}

check( 'no entry has a colour or a measure of its own in its css'. ( $loose !== [] ? ': '. json_encode( $loose ) : '' ), $loose === [] );

echo "\nD. Importing\n";

$taken = [];
$refused = [];

foreach( array_keys( $looks ) as $name ) {

	[ $status, $body ] = ldvCall( $appData, 'lookpool-take', [ 'entry' => $name, 'stamp' => Theme::stamp( $appData ) ] );
	$status === 200 ? $taken[] = $name : $refused[$name] = [ $status, $body['code'] ?? '' ];
}

check( 'the working theme takes every entry, one after the other'. ( $refused !== [] ? ': '. json_encode( $refused ) : '' ), $refused === [] && $taken === array_keys( $looks ) );

$working = Theme::current( $appData )['files'];
$missing = [];

foreach( $looks as $name => $look )
	if( ( $working['parts/'. $look['group']. '/looks/'. $look['component']. '.'. $look['word']. '.css'] ?? null ) !== $look['css'] )
		$missing[] = $name;

check( 'the css of each is in the working theme, byte for byte'. ( $missing !== [] ? ': '. json_encode( $missing ) : '' ), $missing === [] );

$request = [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/', 'REMOTE_ADDR' => '127.0.0.1' ];
\Nino\Http::request( $appData, $request );
\Nino\Http::response( $appData, $request );
\Nino\Html::response( $appData, $request );
$site = (string) @file_get_contents( $dir. '/private/assets/theme.css' );

foreach( glob( $dir. '/public/.cache/*.css' ) ?: [] as $file )
	$site .= (string) file_get_contents( $file );

$absent = [];

foreach( $looks as $name => $look )
	if( str_contains( $site, $look['component']. '--look-'. $look['word'] ) === false )
		$absent[] = $name;

check( 'the css of the website has each look after the import'. ( $absent !== [] ? ': '. json_encode( $absent ) : '' ), $absent === [] );

check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $appData );

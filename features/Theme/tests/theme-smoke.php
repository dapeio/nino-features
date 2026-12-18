<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-smoke.php		Contract test for the engine of the feature Theme: the store of the working theme, the compiler, the sources, the activation, the file of a theme
 *										and the picture of it - and the hooks of the website and the panel
 *
 *										A. the feature: the manifest, the project it runs in, the paths and the forms of a theme
 *										B. every file form of a theme through read, write, build, pack, unpack and activate from each kind of source: none is lost, a pack is the same bytes
 *										C. what is not a theme file: a .git folder, a note and a foreign file in a part stay through write, build and activate; more than 1 000 files are refused with a sentence
 *										D. the store: the one form of the json, a result that is no theme is refused whole, a write that changes nothing writes nothing, a stale stamp is refused
 *										E. the compiler: each kind of token in theme.css, a part without a group, a contract that is not met, an unknown token and a value the kind refuses, a theme that
 *										   sets nothing, the order of the file, the report, a draft that writes nothing
 *										F. a folder that is no theme: the last output stays and the report names the file; a stylesheet changed by hand is said
 *										G. the swap: a reader of the live files, in a process of its own, never meets half an output nor a looks.php that is newer than the stylesheet
 *										H. the lock: two writers - one is refused; reading under a held lock frees nothing
 *										I. the brand: what activating changes of the suggestion, own values of Design that stay, brand.css built anew; a brand that is refused
 *										J. a package is a source only: removing an installed theme leaves the working theme alone
 *										K. the picture of a theme
 *										L. the hooks of the website: a request of a visitor writes nothing where the stamp is stale, the request of the workbench builds and does not wait for a writer, the looks are
 *										   answered from looks.php alone, the stylesheet is under the stylesheets of the project in the cascade, a draft is drawn for the account that holds it, the panel
 *
 *										N. a change of several files that stops midway: a place that cannot take a file is found before the first file is written and nothing changes; one that stops after some files
 *										   (a write that fails, a process that is killed) is marked: the build refuses, the panel says it, every change but a whole activation is refused, and the stamp it answers is the folder's
 *
 *										O. the states: every hard change saves one first - every file form of the theme, the values of Design, the state.json - and changes nothing where it cannot; the ten youngest stay;
 *										   a state is put back with or without the values of Design, kept in the own themes and deleted; the maintenance mode goes with a change by the dialog's tick, for the account that may,
 *										   the website answers 503 to a visitor until the panel's button ends it; every action asks for the right of the panel

 *										S. taking a part or a look from another theme: what a source has, the forms that are nothing to take (unknown), a part taken hard with its state, occasion, maintenance tick and its source,
 *										   a look taken soft, a taken word, replace, a copy that stays whatever happens to its source, a source the kernel refuses
 *
 *										T. the roles of the brand the working theme paints: nobody answers where there is no working theme, the empty list for a theme that reads no second colour, second for a rule,
 *										   a token or a block that does, the two gradients by a rule, a token of the kind gradient, a class of a ground or a block, and not for a comment or a definition
 *
 *										U. the looks of the page: the compiler writes the values of each look under :root.page--look-<look> and its css after the theme.css, looks.php and the answer of the kernel
 *										   hold them (live and in a draft), a page of the website has its class by a request, a css that breaks the rule of the kernel is refused, the pages the cache keeps go with a
 *										   change of the looks, a look a page names that the new theme has not is unmet, a look and the part of the page are taken from another theme

 *										V. the additions of a part (mod): the compiler writes a rule .<component>--mod-<word> for each, in the order of the axes of the kernel, after the rules of all looks of every group
 *										   and before the theme.css; a component with additions and no look has an entry in looks.php and the kernel's answer; a call with mod draws the classes; a value the token does not
 *										   take is left out and named under mod; the form of a part.json puts mods last and keeps an empty one a map; a theme without additions is built to the same bytes

 *										W. the tokens of the page that a feature brings: the compiler writes them for the theme and for a look of the page while the feature is on; off or removed they are left out and named; a theme
 *										   that sets none is the same bytes with the feature on and off

 *										P. a restore of a backup of the kernel: the working theme, the themes of the project and the states are those of the archive, whole, and what is built is what the folder builds; an archive
 *										   from before the working theme leaves no working theme and the conversion is offered; the entries of git are not touched; the marker of an unfinished change goes with the archive

 *	Usage: php features/Theme/tests/theme-smoke.php
 *				 NINO_ROOT=../nino php features/Theme/tests/theme-smoke.php
 */

// The two helper processes of this test: one that holds the lock of the writers until it is told to let go, one that reads the live files in a loop
if( ( $argv[1] ?? '' ) === '--hold' ) {

	[ , , $lock, $ready, $release ] = $argv;
	$handle = fopen( $lock, 'c' );
	flock( $handle, LOCK_EX );
	touch( $ready );

	while( is_file( $release ) === false )
		usleep( 1000 );

	exit( 0 );
}

if( ( $argv[1] ?? '' ) === '--read' ) {

	[ , , $sheet, $looks, $ready, $stop, $result ] = $argv;
	$seen = 0;
	$bad = [];
	touch( $ready );

	while( is_file( $stop ) === false ) {

		// The order of a reader that is safe: looks.php first, the stylesheet after it
		$phpText = @file_get_contents( $looks );
		$cssText = @file_get_contents( $sheet );
		$seen++;

		$whole = is_string( $cssText ) === true && preg_match( '/^\/\* nino-theme ([0-9a-f]{64}) [^\n]*\*\/\n/D', $cssText, $head ) === 1 && hash( 'sha256', substr( $cssText, strlen( $head[0] ) ) ) === $head[1];
		$array = null;

		if( is_string( $phpText ) === true )
			try {
				$array = eval( '?>'. $phpText );
			}
			catch( \Throwable ) {
			}

		if( $whole === false || is_array( $array ) === false ) {
			$bad[] = 'a file that is not whole';
			continue;
		}

		$inLooks = preg_match( '/v(\d+)/', (string) ( $array['probe-box']['looks']['calm'] ?? '' ), $one ) === 1 ? (int) $one[1] : -1;
		$inSheet = preg_match( '/\/\* v(\d+) \*\//', $cssText, $two ) === 1 ? (int) $two[1] : -1;

		if( $inLooks > $inSheet )
			$bad[] = 'looks v'. $inLooks. ' with the stylesheet of v'. $inSheet;
	}

	file_put_contents( $result, json_encode( [ 'seen' => $seen, 'bad' => array_slice( $bad, 0, 5 ), 'count' => count( $bad ) ] ) );
	exit( 0 );
}

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

/**
 *	Copy a folder with everything in it
 *
 *	@param		string		$from
 *	@param		string		$to
 *
 *	@return 	void
 */
function themeCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( (array) scandir( $from ) as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $from. '/'. $name ) === true ? themeCopy( $from. '/'. $name, $to. '/'. $name ) : copy( $from. '/'. $name, $to. '/'. $name );
}

/** Remove a folder this test made */
function themeRemove( string $dir ): void {

	foreach( is_dir( $dir ) === true ? (array) scandir( $dir ) : [] as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $dir. '/'. $name ) === true && is_link( $dir. '/'. $name ) === false ? themeRemove( $dir. '/'. $name ) : unlink( $dir. '/'. $name );

	@rmdir( $dir );
}

// The features directory of this run: Basis and Design as they are here, the feature under test, the feature of the fixtures with a token of every kind, and the theme
// the feature delivers - made by this test, since the copy of the feature has none
$features = sys_get_temp_dir(). '/nino-theme-features-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );
register_shutdown_function( static fn() => themeRemove( $features ) );

foreach( [ 'Basis', 'Design', 'Theme' ] as $name )
	themeCopy( dirname( __DIR__, 2 ). '/'. $name, $features. '/'. $name );

themeCopy( __DIR__. '/fixtures/probe/Probe', $features. '/Probe' );
// A block of this feature under a key with a number: a copy of the block of the key before it must not take that key
themeCopy( $features. '/Basis/blocks/hero-full', $features. '/Probe/blocks/num-key-2' );
themeRemove( $features. '/Theme/tests' );
// The install unit places the theme Nino as the working theme of a project with no page: this test makes its own themes, and the unit has its own suite
themeRemove( $features. '/Theme/install' );

defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\Theme\Compiler;
use Nino\Modules\Theme\Package;
use Nino\Modules\Theme\Sources;
use Nino\Modules\Theme\Store;

$words = static fn( string $de, string $en ): array => [ 'de_DE' => $de, 'en_US' => $en ];
$json = static fn( array $data ): string => json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
$svg = \Nino\Images::cleanSvg( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10" fill="#9a4b1d"/></svg>' );

/**
 *	A theme with every file form of a theme
 *
 *	@param		string		$key
 *	@param		string		$version
 *	@param		string		$mark					What the theme.css and the label of a look say, to tell one build from another
 *
 *	@return 	array											path => bytes
 */
function themeFiles( string $key, string $version = '1.0.0', string $mark = 'v1' ): array {

	global $json, $words, $svg, $features;

	$block = static fn( string $name ): string => (string) file_get_contents( $features. '/Basis/blocks/hero-full/'. $name );
	$blockJson = (array) json_decode( $block( 'block.json' ), true );
	$blockJson['source'] = [ 'theme' => 'nino', 'name' => 'Nino', 'version' => '1.0.0' ];

	return themeForm( [
		'theme.json'	=> $json( [ 'key' => $key, 'version' => $version, 'name' => $words( 'Probe '. $key, 'Probe '. $key ), 'description' => $words( 'Ein Theme zum Prüfen.', 'A theme to test.' ), 'license' => 'MIT', 'brand' => [ 'color-1' => '#9a4b1d', 'mode' => 'dark', 'font-title' => 'system-serif', 'font-mono' => 'system-serif' ] ] ),
		'theme.css'		=> ".theme-note { color: var(--brand-ink); }\n/* ". $mark. " */\n",
		'preview.webp'	=> (string) base64_decode( 'UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==' ),
		'LICENSE.txt'	=> "MIT\n",
		'README.md'		=> "# Probe\n",
		'parts/page/part.json'	=> $json( [ 'contract' => 'kernel@^2.0', 'tokens' => [ 'motion' => '0.3s', 'radius' => '120%', 'weight-title' => '600' ] ] ),
		'parts/section/part.json'	=> $json( [ 'contract' => 'basis@^1.0', 'tokens' => [ 'section-col.radius' => '150%', 'section-title.transform' => 'uppercase', 'section-wrap.space' => '3rem' ], 'looks' => [ 'section-wrap' => [ 'band' => [ 'label' => $words( 'Band', 'Band' ) ] ] ], 'standard' => [ 'section-wrap' => 'band' ] ] ),
		'parts/section/part.css'	=> ".section-wrap { border-top: var(--page-line) solid var(--brand-line); }\n",
		'parts/section/looks/section-wrap.band.css'	=> ".section-wrap--look-band { background-color: var(--brand-ground-alt); }\n",
		'parts/probe/part.json'	=> $json( [ 'contract' => 'probe@^1.0', 'tokens' => [
			'probe-box.case' => 'uppercase', 'probe-box.face' => 'title', 'probe-box.fade' => '0.3s', 'probe-box.gap' => '120%', 'probe-box.ink' => 'accent', 'probe-box.radius' => '999px', 'probe-box.size' => '1.5rem', 'probe-box.weight' => '600',
		], 'looks' => [ 'probe-box' => [ 'calm' => [ 'label' => $mark, 'source' => [ 'theme' => 'nino', 'name' => $words( 'Nino', 'Nino' ), 'version' => '1.0.0' ] ] ] ], 'standard' => [ 'probe-box' => 'soft' ], 'source' => [ 'theme' => 'nino', 'name' => $words( 'Nino', 'Nino' ), 'version' => '1.0.0' ] ] ),
		'parts/probe/part.css'	=> ".probe-box { padding: var(--probe-box-gap); }\n",
		'parts/probe/looks/probe-box.calm.css'	=> ".probe-box--look-calm { color: var(--brand-ink-quiet); }\n",
		'blocks/hero-probe/block.json'	=> $json( $blockJson ),
		'blocks/hero-probe/block.tpl'	=> $block( 'block.tpl' ),
		'blocks/hero-probe/variants/plain.tpl'	=> $block( 'variants/plain.tpl' ),
		'blocks/hero-probe/variants/image-compact.tpl'	=> $block( 'variants/image-compact.tpl' ),
		'blocks/hero-probe/text/de_DE.json'	=> $block( 'text/de_DE.json' ),
		'blocks/hero-probe/text/en_US.json'	=> $block( 'text/en_US.json' ),
		'blocks/hero-probe/images/background.svg'	=> $svg,
	] );
}

/** The json files of a set in the one form they are written in */
function themeForm( array $files ): array {

	foreach( $files as $path => $bytes )
		if( is_string( $bytes ) === true && str_ends_with( $path, '.json' ) === true )
			$files[$path] = \Nino\Modules\Theme\Store::form( $path, $bytes );

	ksort( $files, SORT_STRING );

	return $files;
}

/** The files below a folder, path => bytes, all of them */
function themeTree( string $dir, string $below = '' ): array {

	$found = [];

	foreach( is_dir( $dir. $below ) === true ? (array) scandir( $dir. $below ) : [] as $name ) {

		if( $name === '.' || $name === '..' )
			continue;

		$path = ltrim( $below. '/'. $name, '/' );

		if( is_dir( $dir. '/'. $path ) === true )
			$found += themeTree( $dir, '/'. $path );
		else
			$found[$path] = (string) file_get_contents( $dir. '/'. $path );
	}

	ksort( $found, SORT_STRING );

	return $found;
}

/** The next request: the register is read anew and the modules start */
function themeRestart( array &$appData ): void {

	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Features::registerParts( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
}

/** Put the working theme in place the way a first write does, and build */
function themePut( array &$appData, array $files ): array {

	return Theme::write( $appData, $files, Theme::stamp( $appData ) );
}

$sandboxApp = ninoSandbox( 'theme' );
$appData = &$sandboxApp;
$sandbox = ninoSandboxDir( $appData );
$private = $sandbox. '/private';
$current = $private. '/data/theme/current';
$sheet = $private. '/assets/theme.css';
$looksFile = $private. '/data/theme/live/looks.php';
$reportFile = $private. '/data/theme/live/report.php';

echo "\nA. The feature, the project and the forms of a theme\n";

$manifest = \Nino\Features::manifest( dirname( __DIR__ ) );
check( 'the manifest validates and is written for this kernel: the key theme, Basis and Design required, the folder of its data, no setting', is_array( $manifest ) === true && $manifest['key'] === 'theme' && \Nino\Features::satisfies( (string) $manifest['nino'] ) === true
	&& $manifest['requires'] === [ 'basis', 'design' ] && $manifest['data'] === [ '/data/theme' ] && $manifest['settings'] === [] );

foreach( [ 'basis', 'design', 'probe', 'theme' ] as $key )
	check( 'the feature '. $key. ' is switched on', \Nino\Features::activate( $appData, $key ) === true );

$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
themeRestart( $appData );
check( 'the project has the groups of Basis and the group of the fixture with a token of every kind, and starts without a warning', array_keys( \Nino\Components::groups( $appData ) ) === [ 'accordion', 'button', 'loop', 'footer', 'header', 'text', 'icon', 'image', 'locale', 'quote', 'section', 'table', 'probe' ] && ninoWarnings() === [] );
check( 'the paths: the working theme, the themes of the project, the output and the lock, below the data of the project', Theme::CURRENT === '/data/theme/current' && Theme::OWN === '/data/theme/own' && Theme::LOOKS === '/data/theme/live/looks.php'
	&& Theme::REPORT === '/data/theme/live/report.php' && Theme::SHEET === '/assets/theme.css' && Theme::LOCK === '/data/theme/state.lock' && Store::dir( $appData ) === $current );
check( 'there is no working theme before the first write: no theme website, nothing built, no source of the shipped kind', Theme::isTheme( $appData ) === false && Theme::build( $appData ) === [ 'problem' => null, 'built' => false, 'report' => null ]
	&& is_file( $sheet ) === false && Theme::report( $appData ) === [] && Theme::sources( $appData ) === [] );

$base = themeFiles( 'probe-one' );
check( 'the theme of these tests has a file of every form of a theme and the kernel takes it', \Nino\Packages::check( $appData, 'theme', $base ) === null
	&& ( $shapes = array_unique( array_map( static fn( string $path ): string => (string) \Nino\Packages::shape( 'theme', $path ), array_keys( $base ) ) ) ) !== [] && count( $shapes ) === 13 && in_array( '', $shapes, true ) === false );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nB. Every form through read, write, build, pack, unpack and activate\n";

$stamp = Theme::stamp( $appData );
$put = Theme::write( $appData, $base, $stamp );
check( 'the first write makes the working theme: every file is written - none is lost', $put['problem'] === null && $put['removed'] === [] && count( $put['written'] ) === count( $base ) && Theme::isTheme( $appData ) === true && themeTree( $current ) === $base );
check( 'it built: the stylesheet with its head, the looks and the report are there, and the stamp it answers is the stamp of the folder', is_file( $sheet ) === true && Compiler::isOwn( (string) file_get_contents( $sheet ) ) === true && is_file( $looksFile ) === true
	&& is_file( $reportFile ) === true && $put['stamp'] === Theme::stamp( $appData ) && $put['stamp'] !== $stamp && Theme::report( $appData )['stamp'] === $put['stamp'] && $put['report'] === Theme::report( $appData ) );

$read = Theme::current( $appData );
check( 'the working theme is read through the list of the kernel: all the files, nothing skipped, no fault, its theme.json, the stamp', $read['files'] === $base && $read['skipped'] === [] && $read['problem'] === null && $read['theme']['key'] === 'probe-one' && $read['stamp'] === $put['stamp'] && $read['dir'] === $current );

$packed = Theme::pack( $appData, $current );
$reread = Theme::pack( $appData, $current );
check( 'it is packed - every file of it - and packed twice is the same bytes', $packed['problem'] === null && $packed['files'] === count( $base ) && $packed['file'] === 'probe-one-1.0.0.tar.gz' && $packed['bytes'] === $reread['bytes'] && strlen( $packed['bytes'] ) > 0
	&& \Nino\Archive::read( $packed['bytes'], 'probe-one', 3000, \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS['theme']['bytes'] ) === $base );

$unpacked = Theme::unpack( $appData, $packed['bytes'] );
check( 'it is unpacked into the own themes of the project, every file of it, and where a folder is there it is refused, and nothing changes', $unpacked['problem'] === null && $unpacked['key'] === 'probe-one' && $unpacked['dir'] === $private. '/data/theme/own/probe-one' && $unpacked['files'] === count( $base )
	&& themeTree( $unpacked['dir'] ) === $base && ( $twice = Theme::unpack( $appData, $packed['bytes'] ) )['problem']['code'] === 'exists' && themeTree( $unpacked['dir'] ) === $base && Theme::why( $twice['problem'] ) === 'there is a folder for the theme "probe-one" already' );

foreach( [ 'a file that is no archive' => 'no archive', 'an archive of a folder that is no theme' => (string) \Nino\Archive::write( 'nothing', [ 'notes.md' => 'x' ], 10, 100, 1000, 0 ) ] as $label => $bytes ) {

	$refused = Theme::unpack( $appData, $bytes, $private. '/data/theme/own/refused' );
	check( $label. ' is refused with a sentence, and nothing is written', $refused['problem'] !== null && Theme::why( $refused['problem'] ) !== '' && file_exists( $private. '/data/theme/own/refused' ) === false );
}

// The three kinds of source: the shipped theme (a folder of the feature), an installed theme, an own one
$shipped = themeFiles( 'probe-ship', '2.0.0', 'v2' );
$shipped['theme.json'] = $json( [ 'key' => 'probe-ship', 'version' => '2.0.0', 'name' => $words( 'Mitgeliefert', 'Shipped' ), 'description' => $words( 'Das gelieferte Theme.', 'The delivered theme.' ), 'license' => 'MIT', 'brand' => [ 'mode' => 'light' ] ] );
$shipped = themeForm( $shipped );
unset( $shipped['parts/probe/part.json'], $shipped['parts/probe/part.css'], $shipped['parts/probe/looks/probe-box.calm.css'], $shipped['blocks/hero-probe/variants/plain.tpl'], $shipped['LICENSE.txt'] );
$shipped['blocks/hero-probe/block.json'] = $json( array_diff_key( (array) json_decode( $shipped['blocks/hero-probe/block.json'], true ), [ 'variants' => 1 ] ) + [ 'variants' => [ 'image-compact' => [ 'label' => $words( 'Kompakt', 'Compact' ) ] ] ] );
$shipped = themeForm( $shipped );
check( 'a second theme, with fewer files, is a theme', \Nino\Packages::check( $appData, 'theme', $shipped ) === null );

foreach( $shipped as $path => $bytes ) {
	mkdir( dirname( $features. '/Theme'. Theme::SHIPPED. '/'. $path ), 0755, true );
	file_put_contents( $features. '/Theme'. Theme::SHIPPED. '/'. $path, $bytes );
}

$installed = themeFiles( 'probe-pack', '3.0.0', 'v3' );
check( 'a theme is installed the way an installed package is placed', \Nino\Packages::place( $appData, 'theme', 'probe-pack', $installed ) === true && \Nino\Packages::installed( $appData, 'theme' ) === [ 'probe-pack' => '3.0.0' ] );

$list = Theme::sources( $appData );
check( 'the sources: the shipped theme first, the installed ones and the own ones, each with its key, version, name and folder', array_map( static fn( array $source ): string => $source['kind']. ':'. $source['key']. '@'. $source['version'], $list ) === [ 'shipped:probe-ship@2.0.0', 'installed:probe-pack@3.0.0', 'own:probe-one@1.0.0' ]
	&& $list[0]['name'] === $words( 'Mitgeliefert', 'Shipped' ) && $list[0]['dir'] === $features. '/Theme/install/data/theme/start' && $list[1]['dir'] === $private. '/packages/themes/probe-pack' && $list[2]['dir'] === $private. '/data/theme/own/probe-one'
	&& Sources::get( $appData, 'own', 'nothing' ) === null && Sources::get( $appData, 'theme', 'probe-one' ) === null );

// The licence a source says and whether it has a picture; the reader of the picture, which is held to the limit of a package and to what the kernel takes for a picture. The themes of the fixtures
// have a preview.webp; the file of the own theme is changed for the checks and put back as it was
$ownPreview = $private. '/data/theme/own/probe-one/preview.webp';
$webp = (string) file_get_contents( $ownPreview );
check( 'a source says its licence - the word of its theme.json - and that it has a picture, and the reader answers the bytes of the file of each kind of source', $list[0]['license'] === 'MIT' && $list[1]['license'] === 'MIT' && $list[2]['license'] === 'MIT'
	&& $list[0]['preview'] === true && $list[1]['preview'] === true && $list[2]['preview'] === true && Theme::preview( $appData, 'own', 'probe-one' ) === $webp && Sources::preview( $appData, 'own', 'probe-one' ) === $webp
	&& Theme::preview( $appData, 'installed', 'probe-pack' ) === (string) file_get_contents( $private. '/packages/themes/probe-pack/preview.webp' ) && Theme::preview( $appData, 'shipped', 'probe-ship' ) === (string) file_get_contents( $features. '/Theme'. Theme::SHIPPED. '/preview.webp' ) );

unlink( $ownPreview );
check( 'a folder with no preview.webp says it has none, and the reader answers none', Sources::get( $appData, 'own', 'probe-one' )['preview'] === false && Theme::preview( $appData, 'own', 'probe-one' ) === null );

foreach( [ 'an empty file' => '', 'a file that is no WebP' => 'not a picture', 'a file over the limit of a package' => $webp. str_repeat( "\0", \Nino\Packages::MAX_PREVIEW ) ] as $what => $bytes ) {
	file_put_contents( $ownPreview, $bytes );
	check( $what. ' is no picture: the reader answers none and the source says it has none', Theme::preview( $appData, 'own', 'probe-one' ) === null && Sources::get( $appData, 'own', 'probe-one' )['preview'] === false );
}

unlink( $ownPreview );
file_put_contents( $private. '/data/theme/own/probe-one/target.webp', $webp );
symlink( $private. '/data/theme/own/probe-one/target.webp', $ownPreview );
check( 'a link is no picture, and a theme that is not there, a kind that is none and a key that is no folder name answer none', Theme::preview( $appData, 'own', 'probe-one' ) === null && Sources::get( $appData, 'own', 'probe-one' )['preview'] === false
	&& Theme::preview( $appData, 'own', 'nothing' ) === null && Theme::preview( $appData, 'theme', 'probe-one' ) === null && Theme::preview( $appData, 'own', '../probe-one' ) === null );
unlink( $ownPreview );
unlink( $private. '/data/theme/own/probe-one/target.webp' );
file_put_contents( $ownPreview, $webp );

// What a source gives is its files with its own theme.json and the source it was taken from; what the old theme had and the source has not is gone
$expected = static function( array $source, string $kind, string $key ): array {

	global $json;

	$theme = (array) json_decode( $source['theme.json'], true );
	$theme['source'] = [ 'theme' => $key, 'name' => $theme['name'], 'version' => $theme['version'] ];
	$source['theme.json'] = \Nino\Modules\Theme\Store::form( 'theme.json', (string) json_encode( $theme ) );

	foreach( $source as $path => $bytes )
		if( str_ends_with( $path, '.json' ) === true )
			$source[$path] = \Nino\Modules\Theme\Store::form( $path, $bytes );

	return $source;
};

$was = themeTree( $current );
$activated = Theme::activate( $appData, 'shipped', 'probe-ship', Theme::stamp( $appData ) );
check( 'the shipped theme is taken: the working theme is its files, the files the old theme had and it has not are gone (a part, a look, a variant, the licence), and it has the key, name and version of the source and says where it came from',
	$activated['problem'] === null && themeTree( $current ) === $expected( $shipped, 'shipped', 'probe-ship' ) && count( $activated['removed'] ) === 5 && $activated['source'] === [ 'kind' => 'shipped', 'key' => 'probe-ship', 'version' => '2.0.0', 'name' => $words( 'Mitgeliefert', 'Shipped' ) ]
	&& Theme::current( $appData )['theme']['source'] === [ 'theme' => 'probe-ship', 'name' => $words( 'Mitgeliefert', 'Shipped' ), 'version' => '2.0.0' ] && is_dir( $current. '/parts/probe' ) === false );
check( 'and built: the report is of the stamp the activation answers and of the new theme', $activated['stamp'] === Theme::stamp( $appData ) && $activated['report']['stamp'] === $activated['stamp'] && $activated['report']['theme']['key'] === 'probe-ship' && Theme::report( $appData ) === $activated['report'] );

$installedSource = Store::readDir( $appData, $private. '/packages/themes/probe-pack' );
$activated = Theme::activate( $appData, 'installed', 'probe-pack', Theme::stamp( $appData ) );
check( 'an installed theme is taken: every file of it, and what the last theme had that it has not is gone', $activated['problem'] === null && themeTree( $current ) === $expected( $installedSource['files'], 'installed', 'probe-pack' ) && $installedSource['files'] === $installed && $activated['removed'] === [] && count( $activated['written'] ) > 0 );
$activated = Theme::activate( $appData, 'own', 'probe-one', Theme::stamp( $appData ) );
check( 'an own theme is taken: every file of it', $activated['problem'] === null && themeTree( $current ) === $expected( $base, 'own', 'probe-one' ) );

// The hook of what the pages use: what an answerer says that pages and the head and foot of the website name, and the new theme lacks, is in the answer of the activation - a block that is not there, a variant the block has not, a look the component
// has not - and nothing that the theme has, no entry of no page and no frame, nothing where nobody answers
check( 'the hook of what the pages use is asked through Theme::uses(): where nobody answers it, the answer is null and not an empty map - what no one says is not zero', Theme::uses( $appData ) === null );
$usesOn = false;
$usesAsked = 0;
\Nino\Callbacks::registerCallback( $appData, Theme::USES, static function( array &$appData, mixed &$answer = null ) use ( &$usesOn, &$usesAsked ): array {

	$usesAsked++;

	return $usesOn === false ? ( is_array( $answer ) === true ? $answer : [] ) : [
		'blocks' => [ 'hero-probe' => [ '' => [ 'pages' => 2, 'frames' => 0 ], 'plain' => [ 'pages' => 3, 'frames' => 1 ], 'image-compact' => [ 'pages' => 1, 'frames' => 0 ] ], 'ghost' => [ '' => [ 'pages' => 1, 'frames' => 1 ] ], 'empty-ghost' => [ '' => [ 'pages' => 0, 'frames' => 0 ] ] ],
		'looks' => [ 'probe-box' => [ 'calm' => [ 'pages' => 4, 'frames' => 0 ], 'folder' => [ 'pages' => 0, 'frames' => 0, 'last' => 0, 'other' => 2 ], 'regular' => [ 'pages' => 9, 'frames' => 9 ] ], 'no-such-component' => [ 'x' => [ 'pages' => 1, 'frames' => 0 ] ] ],
	];
} );
$activated = Theme::activate( $appData, 'own', 'probe-one', Theme::stamp( $appData ) );
check( 'where nobody names anything the report names nothing missing', $activated['problem'] === null && $activated['unmet'] === [ 'blocks' => [], 'looks' => [] ] && $usesAsked === 1 );
$usesOn = true;
$answered = Theme::uses( $appData );
check( '...and where one does, the answer is what it said, as it said it: the blocks and the looks', is_array( $answered ) === true && ( $answered['looks']['probe-box']['calm'] ?? [] ) === [ 'pages' => 4, 'frames' => 0 ] && isset( $answered['blocks']['ghost'][''] ) === true && $usesAsked === 2 );
$usesAsked = 1;
$activated = Theme::activate( $appData, 'shipped', 'probe-ship', Theme::stamp( $appData ) );
check( 'the activation of the theme that has fewer parts says what the pages name that it lacks: the block that is not there, and the variant the block has not - the block and the variant it has are not named, nor an entry of no page',
	$activated['problem'] === null && $activated['unmet']['blocks'] === [ [ 'block' => 'ghost', 'variant' => '', 'pages' => 1, 'frames' => 1 ], [ 'block' => 'hero-probe', 'variant' => 'plain', 'pages' => 3, 'frames' => 1 ] ] );
check( '...and the look the component has not - a template of the folder that is no page and no frame counts with the pages - the standard look is there for every component, and a component that is none is not named', $activated['unmet']['looks'] === [ [ 'component' => 'probe-box', 'look' => 'calm', 'pages' => 4, 'frames' => 0 ], [ 'component' => 'probe-box', 'look' => 'folder', 'pages' => 2, 'frames' => 0 ] ] && $usesAsked === 2 );
$refusedActivate = Theme::activate( $appData, 'shipped', 'probe-ship', 'a stamp that is not the working theme\'s' );
check( 'an activation that is refused names nothing, and the hook is not asked', $refusedActivate['problem'] !== null && $refusedActivate['unmet'] === [ 'blocks' => [], 'looks' => [] ] && $usesAsked === 2 );
$usesOn = false;
$activated = Theme::activate( $appData, 'own', 'probe-one', Theme::stamp( $appData ) );

$packed2 = Theme::pack( $appData, $current );
check( 'the theme that was taken is packed and unpacked as the one it came from, with its source in the theme.json - every file, the same bytes twice', $packed2['problem'] === null && $packed2['bytes'] === Theme::pack( $appData, $current )['bytes'] && $packed2['files'] === count( $base )
	&& \Nino\Archive::read( $packed2['bytes'], 'probe-one', 3000, \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS['theme']['bytes'] ) === themeTree( $current ) );

// A theme that took itself as its source says nothing by it: where the caller asks, the file goes without it - the source of another theme stays, and every other file is as it is
$ownSource = (array) json_decode( themeTree( $current )['theme.json'], true )['source'];
$bare = Theme::pack( $appData, $current, true );
$bareFiles = \Nino\Archive::read( $bare['bytes'], 'probe-one', 3000, \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS['theme']['bytes'] );
check( 'a packing that drops the own source leaves the source out of a theme.json that names the theme itself, in the one form of the store, and no other file is changed - and a packing that does not ask keeps it',
	$ownSource['theme'] === 'probe-one' && $bare['problem'] === null && is_array( $bareFiles ) === true && array_key_exists( 'source', (array) json_decode( $bareFiles['theme.json'], true ) ) === false && $bareFiles['theme.json'] === Store::form( 'theme.json', $bareFiles['theme.json'] )
	&& array_diff_key( $bareFiles, [ 'theme.json' => 1 ] ) === array_diff_key( themeTree( $current ), [ 'theme.json' => 1 ] ) && $bare['files'] === $packed2['files'] && $bare['file'] === $packed2['file'] && $bare['bytes'] !== $packed2['bytes'] && $bare['bytes'] === Theme::pack( $appData, $current, true )['bytes'] );
$strangerDir = $sandbox. '/probe-stranger';
$stranger = themeTree( $current );
$strangerInfo = (array) json_decode( $stranger['theme.json'], true );
$strangerInfo['source']['theme'] = 'probe-other';
$stranger['theme.json'] = Store::form( 'theme.json', (string) json_encode( $strangerInfo ) );
$strangerMade = \Nino\Modules\Theme\Package::write( $strangerDir, $stranger );
$strangerPacked = Theme::pack( $appData, $strangerDir, true );
check( 'and a source of another theme stays in the file, the packing being the same bytes as one that does not drop anything', $strangerMade === null && $strangerPacked['problem'] === null && $strangerPacked['bytes'] === Theme::pack( $appData, $strangerDir )['bytes']
	&& ( \Nino\Archive::read( $strangerPacked['bytes'], 'probe-one', 3000, \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS['theme']['bytes'] ) ?: [] ) === $stranger );
\Nino\Filesystem::removeDir( $strangerDir );

foreach( [ [ 'shipped', 'nothing' ], [ 'own', 'probe-ship' ], [ 'installed', 'probe-one' ], [ 'catalogue', 'probe-one' ] ] as [ $kind, $key ] ) {

	$now = themeTree( $current );
	$refused = Theme::activate( $appData, $kind, $key, Theme::stamp( $appData ) );
	check( 'there is no source '. $kind. ':'. $key. ': refused with a sentence, and the working theme is as it was', $refused['problem']['code'] === 'source' && Theme::why( $refused['problem'] ) !== '' && themeTree( $current ) === $now );
}

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nC. What is no file of a theme stays, and the limits\n";

$unknown = [ '.git/HEAD' => "ref: refs/heads/main\n", '.gitignore' => "x\n", 'notes.md' => "my notes\n", 'parts/section/extra.css' => ".x { color: red; }\n", 'node_modules/a/b.txt' => "x\n", 'blocks/hero-probe/notes.md' => "block notes\n" ];
ksort( $unknown, SORT_STRING );

foreach( $unknown as $path => $bytes ) {
	is_dir( dirname( $current. '/'. $path ) ) === true || mkdir( dirname( $current. '/'. $path ), 0755, true );
	file_put_contents( $current. '/'. $path, $bytes );
}

$read = Theme::current( $appData );
check( 'a folder with a .git, a note, a node_modules and a foreign file in a part and a block is a theme, and what is not a file of a theme is named and left', $read['problem'] === null && $read['skipped'] === [ '.git', '.gitignore', 'blocks/hero-probe/notes.md', 'node_modules/', 'notes.md', 'parts/section/extra.css' ] && array_keys( $read['files'] ) === array_keys( $expected( $base, 'own', 'probe-one' ) ) );

$files = themeFiles( 'probe-one', '1.0.1', 'v4' );
$wrote = Theme::write( $appData, [ 'theme.css' => $files['theme.css'], 'parts/section/part.css' => ".section-wrap { border-bottom: var(--page-line) solid var(--brand-line); }\n" ], Theme::stamp( $appData ) );
check( 'a write leaves them where they are, and builds', $wrote['problem'] === null && $wrote['written'] === [ 'theme.css', 'parts/section/part.css' ] && array_diff_key( themeTree( $current ), $expected( $base, 'own', 'probe-one' ) ) === $unknown && str_contains( (string) file_get_contents( $sheet ), '/* v4 */' ) === true );
$built = Theme::build( $appData, true );
check( 'a build leaves them where they are, and does not name them as a fault', $built['problem'] === null && $built['built'] === true && array_diff_key( themeTree( $current ), $expected( $base, 'own', 'probe-one' ) ) === $unknown && $built['report']['skipped'] === Theme::current( $appData )['skipped'] && $built['report']['problem'] === null );
$activated = Theme::activate( $appData, 'shipped', 'probe-ship', Theme::stamp( $appData ) );
check( 'an activation, which takes the files of another theme and removes those of the last one, leaves them where they are - the folder of a block that had a note in it too', $activated['problem'] === null && array_diff_key( themeTree( $current ), $expected( $shipped, 'shipped', 'probe-ship' ) ) === $unknown
	&& is_file( $current. '/blocks/hero-probe/block.json' ) === true );

// A name on the disk that is no UTF-8 is named in the report, which has to be a file json can carry
file_put_contents( $current. "/bad\xFFname.txt", 'x' );
$built = Theme::build( $appData, true );
check( 'a file whose name is no UTF-8 is named in the skipped paths with ? for the bytes that are none, so that the report and the answer are json', $built['problem'] === null && in_array( 'bad?name.txt', $built['report']['skipped'], true ) === true && json_encode( $built['report'] ) !== false
	&& json_encode( Theme::current( $appData )['skipped'] ) !== false && in_array( 'bad?name.txt', Theme::report( $appData )['skipped'], true ) === true );
unlink( $current. "/bad\xFFname.txt" );

$removed = Theme::write( $appData, [ 'blocks/hero-probe/images/background.svg' => null ], Theme::stamp( $appData ) );
check( 'a file is removed: the folders it leaves empty go, a folder that holds a note stays', $removed['problem'] === null && $removed['removed'] === [ 'blocks/hero-probe/images/background.svg' ] && is_dir( $current. '/blocks/hero-probe/images' ) === false && is_file( $current. '/blocks/hero-probe/notes.md' ) === true );

// More files than a theme may have
$many = [];

for( $number = 1; $number <= 1001; $number++ )
	$many[sprintf( 'blocks/b%04d/block.tpl', $number )] = 'x';

$before = themeTree( $current );
$refused = Theme::write( $appData, $many, Theme::stamp( $appData ) );
check( 'more than 1 000 files in a write are refused with a sentence, and nothing is written', $refused['problem']['code'] === 'files-many' && Theme::why( $refused['problem'] ) === 'the package holds more than 1000 files' && themeTree( $current ) === $before );

$huge = $sandbox. '/huge';
mkdir( $huge );
file_put_contents( $huge. '/theme.json', $files['theme.json'] );

for( $number = 1; $number <= 1000; $number++ ) {
	mkdir( $huge. '/blocks/b'. $number, 0755, true );
	file_put_contents( $huge. '/blocks/b'. $number. '/block.tpl', 'x' );
}

$packedHuge = Theme::pack( $appData, $huge );
check( 'a folder of more than 1 000 files is refused by the pack with a sentence, and by the reading of it: no file of it is read', $packedHuge['problem']['code'] === 'files-many' && $packedHuge['bytes'] === '' && Theme::why( $packedHuge['problem'] ) !== '' && Store::readDir( $appData, $huge )['files'] === [] && Store::readDir( $appData, $huge )['problem']['code'] === 'files-many' );
themeRemove( $huge );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nD. The store\n";

themeRemove( $current );
themeRemove( $private. '/data/theme/live' );
@unlink( $sheet );
$put = Theme::write( $appData, themeFiles( 'probe-one' ), Theme::stamp( $appData ) );
check( 'the working theme is made anew, with no folder before it', $put['problem'] === null && themeTree( $current ) === themeFiles( 'probe-one' ) );

$unsorted = $json( [ 'source' => [ 'version' => '1.0.0', 'name' => $words( 'Nino', 'Nino' ), 'theme' => 'nino' ], 'brand' => [ 'font-mono' => 'system-mono', 'font-button' => 'system-serif', 'font-title' => 'system-serif', 'color-1' => '#9a4b1d' ], 'license' => 'MIT', 'description' => [ 'en_US' => 'A theme to test.', 'de_DE' => 'Ein Theme zum Prüfen.' ], 'name' => [ 'en_US' => 'Probe', 'de_DE' => 'Probe' ], 'version' => '1.0.0', 'key' => 'probe-one' ] );
$part = (string) json_encode( [ 'standard' => [ 'section-wrap' => 'band' ], 'looks' => [ 'section-wrap' => [ 'band' => [ 'source' => [ 'version' => '1.0.0', 'theme' => 'nino', 'name' => 'Nino' ], 'label' => [ 'en_US' => 'Band', 'de_DE' => 'Band' ] ] ] ], 'tokens' => [ 'section-wrap.space' => '3rem', 'section-col.radius' => '150%' ], 'contract' => 'basis@^1.0' ], JSON_UNESCAPED_SLASHES );
$wrote = Theme::write( $appData, [ 'theme.json' => $unsorted, 'parts/section/part.json' => $part ], Theme::stamp( $appData ) );
$text = (string) file_get_contents( $current. '/theme.json' );
check( 'a json file is written in one form: the keys of its kind in their order, the maps of words and tokens sorted, the indentation of php, slashes and umlauts as they are, a line feed at the end', $wrote['problem'] === null
	&& array_keys( (array) json_decode( $text, true ) ) === [ 'key', 'version', 'name', 'description', 'license', 'brand', 'source' ] && array_keys( (array) json_decode( $text, true )['brand'] ) === [ 'color-1', 'font-title', 'font-button', 'font-mono' ] && array_keys( (array) json_decode( $text, true )['source'] ) === [ 'theme', 'name', 'version' ]
	&& str_contains( $text, "\n    \"key\": \"probe-one\",\n" ) === true && str_contains( $text, 'Prüfen' ) === true && str_ends_with( $text, "}\n" ) === true && array_keys( (array) json_decode( $text, true )['name'] ) === [ 'de_DE', 'en_US' ]
	&& array_keys( (array) json_decode( (string) file_get_contents( $current. '/parts/section/part.json' ), true ) ) === [ 'contract', 'tokens', 'looks', 'standard' ]
	&& array_keys( (array) json_decode( (string) file_get_contents( $current. '/parts/section/part.json' ), true )['tokens'] ) === [ 'section-col.radius', 'section-wrap.space' ]
	&& array_keys( (array) json_decode( (string) file_get_contents( $current. '/parts/section/part.json' ), true )['looks']['section-wrap']['band'] ) === [ 'label', 'source' ] );
check( 'and the form is the one it is read in: written again it is the same bytes', Store::form( 'theme.json', $text ) === $text && Store::form( 'parts/section/part.json', (string) file_get_contents( $current. '/parts/section/part.json' ) ) === (string) file_get_contents( $current. '/parts/section/part.json' ) && Store::form( 'notes.json', '{ "b": 1, "a": 2 }' ) === "{\n    \"b\": 1,\n    \"a\": 2\n}\n" );

$time = filemtime( $current. '/theme.css' );
touch( $current. '/theme.css', $time - 100 );
clearstatcache();
$same = Theme::write( $appData, [ 'theme.css' => (string) file_get_contents( $current. '/theme.css' ), 'LICENSE.txt' => "MIT\n" ], Theme::stamp( $appData ) );
clearstatcache();
check( 'a file whose bytes are the ones it holds is not written: its time is the time it had', $same['problem'] === null && $same['written'] === [] && filemtime( $current. '/theme.css' ) === $time - 100 );

$before = themeTree( $current );
foreach( [
	'a file the list of the forms does not name'	=> [ [ 'notes.md' => 'x' ], 'not-allowed', 'notes.md' ],
	'a file in a part with a name no form has'		=> [ [ 'parts/section/extra.css' => '.x {}' ], 'not-allowed', 'parts/section/extra.css' ],
	'a part.json that is no json'							=> [ [ 'parts/section/part.json' => '{ nope' ], 'json', 'parts/section/part.json' ],
	'a part that names a look no file has css of'	=> [ [ 'parts/section/looks/section-wrap.nothing.css' => '.section-wrap--look-nothing { color: red; }' ], 'look-file', 'parts/section/looks/section-wrap.nothing.css' ],
	'a token form that is none'								=> [ [ 'parts/section/part.json' => $json( [ 'contract' => 'basis@^1.0', 'tokens' => [ 'section-wrap.space' => '3rem; } body { x' ] ] ) ], 'part-token', 'parts/section/part.json' ],
	'the theme.json removed'									=> [ [ 'theme.json' => null ], 'missing', '' ],
	'a stylesheet that breaks the rule of a theme'	=> [ [ 'theme.css' => '.a { background: url(x.png); } </style>' ], 'theme-css', 'theme.css' ],
	'a value that is no text'									=> [ [ 'theme.css' => 5 ], 'text', 'theme.css' ],
] as $label => [ $changes, $code, $path ] ) {

	$refused = Theme::write( $appData, $changes, Theme::stamp( $appData ) );
	check( $label. ' is refused as '. $code. ' with the file, and nothing is written', ( $refused['problem']['code'] ?? '' ) === $code && ( $refused['problem']['path'] ?? '' ) === $path && Theme::why( $refused['problem'] ) !== '' && themeTree( $current ) === $before );
}

$stale = Theme::stamp( $appData );
file_put_contents( $current. '/README.md', "# Changed by hand\n" );
touch( $current. '/README.md', time() + 5 );
$late = Theme::write( $appData, [ 'theme.css' => ".a-note { color: red; }\n" ], $stale );
check( 'a writer that holds a stamp from before a change on the disk is refused: changed meanwhile, and nothing is written', $late['problem']['code'] === 'changed' && Theme::why( $late['problem'] ) === 'the working theme was changed meanwhile' && (string) file_get_contents( $current. '/theme.css' ) !== ".a-note { color: red; }\n" && $late['written'] === [] );
check( 'with the stamp of now it is done', Theme::write( $appData, [ 'theme.css' => ".a-note { color: red; }\n" ], Theme::stamp( $appData ) )['problem'] === null );

$stamp = Theme::stamp( $appData );
check( 'the stamp is the same where nothing changed, and reads no file: it is sha1 of a few hundred bytes of names, sizes and times', $stamp === Theme::stamp( $appData ) && preg_match( '/^[0-9a-f]{40}$/D', $stamp ) === 1 );
file_put_contents( $current. '/notes.md', "a note\n" );
check( 'a file the list does not know changes no stamp', $stamp === Theme::stamp( $appData ) );
file_put_contents( $current. '/parts/section/part.css', ".section-wrap { color: red; }\n" );
check( 'a file that it knows, changed on the disk, does', $stamp !== Theme::stamp( $appData ) );

$stamp = Theme::stamp( $appData );
$groups = $appData[\Nino\Components::GROUPS];
unset( $appData[\Nino\Components::GROUPS]['probe'] );
$without = Theme::stamp( $appData );
$appData[\Nino\Components::GROUPS] = $groups;
$version = $appData[\Nino\Components::VERSION];
$appData[\Nino\Components::VERSION] = 'another';
$other = Theme::stamp( $appData );
$appData[\Nino\Components::VERSION] = $version;
check( 'the stamp holds the groups of the register and the version of it: one less, or another version, is another stamp', $stamp === Theme::stamp( $appData ) && $without !== $stamp && $other !== $stamp && $other !== $without );
unlink( $current. '/notes.md' );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nE. The compiler\n";

themeRemove( $current );
$put = Theme::write( $appData, $base, Theme::stamp( $appData ) );
$css = (string) file_get_contents( $sheet );
$report = Theme::report( $appData );
$root = static function( string $css, int $at ): array {

	preg_match_all( '/:root \{\n(.*?)\}/s', $css, $found );
	preg_match_all( '/^\t(--[a-z0-9-]+): ([^;\n]+);$/m', $found[1][$at] ?? '', $lines, PREG_SET_ORDER );

	return array_column( $lines, 2, 1 );
};

check( 'the stylesheet is whole: a head with the checksum of the rest', Compiler::isOwn( $css ) === true && Compiler::isOwn( $css. ' ' ) === false && Compiler::isOwn( str_replace( 'v1', 'v2', $css ) ) === false );
check( 'the tokens of the page are written by the list of the kernel, the ones the theme sets and no other: a duration as it is, a share of the default, a number', $root( $css, 0 ) === [
	'--page-weight-title' => '600', '--page-radius' => 'calc( ( .375rem ) * 1.2 )', '--page-motion' => '0.3s' ] );
check( 'the tokens of the components are written by their kinds, in the order of the groups and of the names: a length as a share of the default, a fixed length with the factor of the space, a word of a choice',
	$root( $css, 1 ) === [
		'--probe-box-case' => 'uppercase', '--probe-box-face' => 'var(--brand-font-title)', '--probe-box-fade' => '0.3s', '--probe-box-gap' => 'calc( ( var(--page-space-3) ) * 1.2 )',
		'--probe-box-radius' => '999px', '--probe-box-size' => 'calc( 1.5rem * var(--brand-scale-text) )', '--probe-box-weight' => '600',
		'--section-col-radius' => 'calc( ( var(--page-radius) ) * 1.5 )', '--section-title-transform' => 'uppercase', '--section-wrap-space' => 'calc( 3rem * var(--brand-scale-space) )',
	] );
check( 'each kind of token of the kernel is among them: space, text, length, number, time, choice, colour, font and gradient - the kinds Basis has no token of among them (time, colour, gradient)',
	array_values( array_unique( array_column( array_map( static fn( string $key ): array => \Nino\Components::groups( $appData )['probe']['tokens'][$key], array_keys( \Nino\Components::groups( $appData )['probe']['tokens'] ) ), 'kind' ) ) ) === [ 'space', 'text', 'length', 'number', 'time', 'choice', 'colour', 'font', 'gradient' ] );

$order = [ strpos( $css, '/* nino-theme ' ), strpos( $css, ':root {' ), strrpos( $css, ':root {' ), strpos( $css, '/* part probe */' ), strpos( $css, '/* part section */' ), strpos( $css, '/* look probe-box.calm */' ), strpos( $css, '/* look section-wrap.band */' ), strpos( $css, '/* theme.css */' ) ];
check( 'the order of the file: the head, the tokens of the page, the tokens of the components, the css of each part, the css of each look, the theme.css of the theme - and no word of the brand',
	$order === [ 0, strpos( $css, ':root {' ), strrpos( $css, ':root {' ), $order[3], $order[4], $order[5], $order[6], $order[7] ] && $order === array_values( $order ) && $order[0] === 0 && $order[1] < $order[2] && $order[2] < $order[3] && $order[3] < $order[4] && $order[4] < $order[5] && $order[5] < $order[6] && $order[6] < $order[7]
	&& substr_count( $css, ':root {' ) === 2 && str_contains( $css, '--brand-color' ) === false && str_contains( $css, '.theme-note { color: var(--brand-ink); }' ) === true && str_contains( $css, '.probe-box { padding: var(--probe-box-gap); }' ) === true
	&& str_contains( $css, '.section-wrap--look-band { background-color: var(--brand-ground-alt); }' ) === true );
check( 'the report: when and for which stamp, the theme, no fault, nothing skipped, passed over, resting or left out, no foreign stylesheet, no fault of the brand', $report['stamp'] === $put['stamp'] && $report['built']['stamp'] === $put['stamp'] && $report['built']['at'] > 0 && $report['theme'] === [ 'key' => 'probe-one', 'name' => $words( 'Probe probe-one', 'Probe probe-one' ), 'version' => '1.0.0', 'source' => null ]
	&& $report['problem'] === null && $report['skipped'] === [] && $report['absent'] === [] && $report['resting'] === [] && $report['dropped'] === [] && $report['foreign'] === false && $report['brand'] === null );

$looks = include $looksFile;
check( 'looks.php holds, for each component that has a look added or a standard other than regular, the looks with their labels and the standard - the shape the hook of the looks is answered from',
	$looks === [ 'probe-box' => [ 'looks' => [ 'calm' => 'v1' ], 'standard' => 'soft' ], 'section-wrap' => [ 'looks' => [ 'band' => $words( 'Band', 'Band' ) ], 'standard' => 'band' ] ] );

$files = $base;
$files['parts/cards/part.json'] = $json( [ 'contract' => 'cards@^1.0', 'tokens' => [ 'card.space' => '120%' ] ] );
$files['parts/cards/part.css'] = ".card { color: red; }\n";
$files['parts/header/part.json'] = $json( [ 'contract' => 'basis@^9.0', 'tokens' => [ 'header-wrap.space' => '120%' ] ] );
$files['parts/header/part.css'] = ".header-wrap { color: red; }\n";
$files['parts/page/part.json'] = $json( [ 'contract' => 'kernel@^9.0', 'tokens' => [ 'radius' => '120%' ] ] );
$files['parts/section/part.json'] = $json( [ 'contract' => 'basis@^1.0', 'tokens' => [ 'section-col.radius' => 'huge', 'section-nothing.space' => '120%', 'section-wrap.space' => '3rem', 'section-title.weight' => '650', 'section-title.transform' => 'sideways' ],
	'looks' => [ 'section-wrap' => [ 'band' => [ 'label' => 'Band' ] ] ], 'standard' => [ 'section-wrap' => 'nothing', 'section-col' => 'card' ] ] );
check( 'the theme with a part of a group the project has not, a part whose contract is not met, a token the group has not and values the kind refuses is a theme', \Nino\Packages::check( $appData, 'theme', $files ) === null );

$put = Theme::write( $appData, $files, Theme::stamp( $appData ) );
$css = (string) file_get_contents( $sheet );
$basisVersion = ( include dirname( __DIR__, 2 ). '/Basis/feature.php' )['version'];
$report = Theme::report( $appData );
$lines = $root( $css, 0 );
check( 'a part whose group the project has not is passed over and named, and stays in the folder', $put['problem'] === null && $report['absent'] === [ 'cards' ] && is_file( $current. '/parts/cards/part.json' ) === true && str_contains( $css, '.card {' ) === false );
check( 'a part whose contract is not met - of a feature, and of the kernel - rests: nothing of it is written, the report names it with the version there is',
	$report['resting'] === [ [ 'part' => 'header', 'contract' => 'basis@^9.0', 'why' => 'version', 'have' => $basisVersion ], [ 'part' => 'page', 'contract' => 'kernel@^9.0', 'why' => 'version', 'have' => \Nino\VERSION ] ]
	&& str_contains( $css, '.header-wrap { color: red; }' ) === false && str_contains( $css, '--header-wrap-space' ) === false && str_contains( $css, '--page-radius' ) === false );
check( 'a token the group has not, a value its kind refuses and a standard that is no look are left out and named - the part stands: its value that is good, its css and its look are in',
	$report['dropped'] === [
		[ 'part' => 'section', 'token' => 'section-col.radius', 'value' => 'huge', 'why' => 'value' ], [ 'part' => 'section', 'token' => 'section-nothing.space', 'value' => '120%', 'why' => 'token' ],
		[ 'part' => 'section', 'token' => 'section-title.transform', 'value' => 'sideways', 'why' => 'value' ], [ 'part' => 'section', 'token' => 'section-title.weight', 'value' => '650', 'why' => 'value' ],
		[ 'part' => 'section', 'token' => 'section-wrap', 'value' => 'nothing', 'why' => 'standard' ],
	] && $root( $css, 0 )['--probe-box-case'] === 'uppercase' && array_filter( $root( $css, 0 ), static fn( string $token ): bool => str_starts_with( $token, '--section' ), ARRAY_FILTER_USE_KEY ) === [ '--section-wrap-space' => 'calc( 3rem * var(--brand-scale-space) )' ]
	&& str_contains( $css, '.section-wrap--look-band' ) === true && ( include $looksFile )['section-wrap'] === [ 'looks' => [ 'band' => 'Band' ] ] && ( include $looksFile )['section-col'] ?? null === null );
check( 'the standard look of a component is a look the schema has or the theme adds: card is one of the schema', ( include $looksFile )['probe-box']['standard'] === 'soft' );

// ---------------------------------------------------------------------------------------------------------------------------------
// The token values of a look: the rule of the look sets them under its class, and the tokens that are worked out from them at :root are repeated
$lookRule = static function( string $css, string $component, string $look ): string {

	preg_match( '/\/\* look '. preg_quote( $component. '.'. $look, '/' ). ' \*\/\n(\.'. preg_quote( $component. '--look-'. $look, '/' ). ' \{\n(?:\t[^\n]*\n)*\})/', $css, $found );

	return $found[1] ?? '';
};
// The working theme as the suites after this one have it, put back when the looks are done
$kept = $features. '/kept-working-theme';
themeCopy( $current, $kept );

// A build of exactly these files: the folder of the working theme is emptied first, a file of the last one does not stay
$rebuild = static function( array $files ) use ( &$appData, $current ): array {

	themeRemove( $current );

	return Theme::write( $appData, $files, Theme::stamp( $appData ) );
};
$buttonLooks = static fn( array $tokens, array $looks, array $more = [] ): array => [ 'contract' => 'basis@^1.0', 'tokens' => $tokens, 'looks' => [ 'button' => $looks ] ] + $more;

$mine = $base;
$mine['parts/button/part.json'] = $json( $buttonLooks( [], [
	'x' => [ 'label' => 'X', 'tokens' => [ 'button.space' => '2rem', 'button.size' => '120%' ] ],
	'y' => [ 'label' => 'Y', 'tokens' => [ 'button.radius' => '200%' ] ],
] ) );
$mine['parts/button/looks/button.y.css'] = ".button--look-y { text-transform: none; }\n";
$put = $rebuild( $mine );
$css = (string) file_get_contents( $sheet );
$report = Theme::report( $appData );
check( 'a look with token values and no file has its section: the values of the look, then each token of the group that is worked out from them, with the text it has on :root, in the order of the keys',
	$put['problem'] === null && $lookRule( $css, 'button', 'x' ) === ".button--look-x {\n\t--button-size: calc( ( var(--page-text-2) ) * 1.2 );\n\t--button-space: calc( 2rem * var(--brand-scale-space) );\n\t--button-size-l: calc( var(--button-size) * 1.125 );\n\t--button-size-s: calc( var(--button-size) * .875 );\n\t--button-space-inline: calc( var(--button-space) * 2.5 );\n}"
	&& $report['dropped'] === [] );
check( 'a look whose values read by no other token has the rule alone, before its css: the section is the mark, the rule, then the file of the look - and the looks stay in the order of their words',
	str_contains( $css, "/* look button.y */\n.button--look-y {\n\t--button-radius: calc( ( var(--page-radius) ) * 2 );\n}\n.button--look-y { text-transform: none; }" ) === true
	&& strpos( $css, '/* look button.x */' ) < strpos( $css, '/* look button.y */' ) && strpos( $css, '/* look button.y */' ) < strpos( $css, '/* look probe-box.calm */' ) && strpos( $css, '/* look probe-box.calm */' ) < strpos( $css, '/* look section-wrap.band */' ) );
$rebuild( $base );
check( 'a theme that sets no token in a look is built to the same bytes whatever the compiler does for the looks that have them: the stylesheet of the theme of this suite, with its looks of a file alone',
	hash( 'sha256', (string) file_get_contents( $sheet ) ) === '1d51a356ab224dc5002a580de14075b6d4e95ba0b8479c101b120da136556f10' );

// The theme sets a token that is worked out: a share of it keeps the reading of the token the look sets, a fixed length reads none
$mine['parts/button/part.json'] = $json( $buttonLooks( [ 'button.space-inline' => '120%' ], [ 'x' => [ 'label' => 'X', 'tokens' => [ 'button.space' => '2rem' ] ] ] ) );
unset( $mine['parts/button/looks/button.y.css'] );
$rebuild( $mine );
$shared = $lookRule( (string) file_get_contents( $sheet ), 'button', 'x' );
$mine['parts/button/part.json'] = $json( $buttonLooks( [ 'button.space-inline' => '3rem' ], [ 'x' => [ 'label' => 'X', 'tokens' => [ 'button.space' => '2rem' ] ] ] ) );
$rebuild( $mine );
$fixed = $lookRule( (string) file_get_contents( $sheet ), 'button', 'x' );
check( 'a token the theme sets as a share of its default is repeated with the text the theme wrote for it, which still reads the token of the look; one the theme sets as a length is not repeated',
	$shared === ".button--look-x {\n\t--button-space: calc( 2rem * var(--brand-scale-space) );\n\t--button-space-inline: calc( ( calc( var(--button-space) * 2.5 ) ) * 1.2 );\n}" && $fixed === ".button--look-x {\n\t--button-space: calc( 2rem * var(--brand-scale-space) );\n}" );

// A look that sets a token that is worked out itself: it is set once
$mine['parts/button/part.json'] = $json( $buttonLooks( [], [ 'x' => [ 'label' => 'X', 'tokens' => [ 'button.space-inline' => '4rem', 'button.space' => '2rem' ] ] ] ) );
$rebuild( $mine );
$both = $lookRule( (string) file_get_contents( $sheet ), 'button', 'x' );
check( 'a look that sets a token that is worked out as well as the token it reads sets each once, its own values and no other line', $both === ".button--look-x {\n\t--button-space: calc( 2rem * var(--brand-scale-space) );\n\t--button-space-inline: calc( 4rem * var(--brand-scale-space) );\n}" );

// A token of another component of the group, a token the group has not, a value the kind refuses: left out and named with the look
$mine['parts/button/part.json'] = $json( $buttonLooks( [], [
	'x' => [ 'label' => 'X', 'tokens' => [ 'button.nothing' => '1rem', 'button.weight' => '650', 'button.radius' => '999px' ] ],
	'z' => [ 'label' => 'Z', 'tokens' => [ 'button.nothing' => '1rem' ] ],
] ) );
$section = (array) json_decode( $mine['parts/section/part.json'], true );
$section['looks']['section-col']['card'] = [ 'label' => 'Card', 'tokens' => [ 'section-col.radius' => '200%' ] ];
$section['standard']['section-col'] = 'card';
$mine['parts/section/part.json'] = $json( $section );
$put = $rebuild( $mine );
$css = (string) file_get_contents( $sheet );
$report = Theme::report( $appData );
check( 'a token the group has not and a value the kind refuses are dropped, each with the look; what is good is written',
	$put['problem'] === null && $report['dropped'] === [
		[ 'part' => 'button', 'token' => 'button.nothing', 'value' => '1rem', 'why' => 'token', 'look' => 'button.x' ], [ 'part' => 'button', 'token' => 'button.weight', 'value' => '650', 'why' => 'value', 'look' => 'button.x' ],
		[ 'part' => 'button', 'token' => 'button.nothing', 'value' => '1rem', 'why' => 'token', 'look' => 'button.z' ],
	] && $lookRule( $css, 'button', 'x' ) === ".button--look-x {\n\t--button-radius: 999px;\n}" );

// A token of another component of the group is one the kernel refuses in a theme; the compiler is not the one that asked, and leaves it out too
$foreign = $mine;
$foreign['parts/button/part.json'] = $json( $buttonLooks( [], [ 'x' => [ 'label' => 'X', 'tokens' => [ 'button-group.gap' => '1rem', 'button.radius' => '999px' ] ] ] ) );
$compiled = Compiler::compile( $appData, $foreign );
check( 'a token of another component of the group is dropped with the look, whatever the kernel says of the folder: the token of the component stands',
	\Nino\Packages::check( $appData, 'theme', $foreign ) !== null && $compiled['dropped'] === [ [ 'part' => 'button', 'token' => 'button-group.gap', 'value' => '1rem', 'why' => 'token', 'look' => 'button.x' ] ]
	&& $lookRule( $compiled['css'], 'button', 'x' ) === ".button--look-x {\n\t--button-radius: 999px;\n}" && str_contains( $compiled['css'], '--button-group-gap' ) === false );
check( 'a look whose values are all dropped and that has no file has no section', str_contains( $css, '/* look button.z */' ) === false );
check( 'the look of the schema that the theme gives values, and the look it makes the standard, are written as any other: the class is the one of the component and the word',
	$lookRule( $css, 'section-col', 'card' ) === ".section-col--look-card {\n\t--section-col-radius: calc( ( var(--page-radius) ) * 2 );\n}" && ( include $looksFile )['section-col']['standard'] === 'card' );

// A colour token: the rule stands after the block of the colours of the theme and has no :where(), so that it wins against it and the rule of the grounds
$mine['parts/probe/part.json'] = $json( [ 'contract' => 'probe@^1.0', 'tokens' => [ 'probe-box.ink' => 'ink-quiet' ], 'looks' => [ 'probe-box' => [ 'calm' => [ 'label' => 'Calm', 'tokens' => [ 'probe-box.ink' => 'accent' ] ] ] ] ] );
$mine['parts/probe/looks/probe-box.calm.css'] = ".probe-box--look-calm { margin: 0; }\n";
$rebuild( $mine );
$css = (string) file_get_contents( $sheet );
$colours = strpos( $css, ':root, :where(' );
check( 'the values of a look of a colour token stand after the block of the colours of the theme and before the css of the look, on the class alone - no :where() in front of it',
	$colours !== false && $lookRule( $css, 'probe-box', 'calm' ) === ".probe-box--look-calm {\n\t--probe-box-ink: var(--brand-accent);\n}" && strpos( $css, '.probe-box--look-calm {' ) > $colours && strpos( $css, "--brand-accent);\n}\n.probe-box--look-calm { margin: 0; }" ) !== false
	&& str_contains( $css, ':where(.probe-box--look-calm' ) === false && substr_count( $css, ':where(' ) === 1 );

// Two steps: a token that reads one that reads the token of the look. The group of the register is made so, for this one pin
$chain = $appData;
$chain[\Nino\Components::GROUPS]['probe']['tokens'] += [
	'probe-box.m' => [ 'token' => '--probe-box-m', 'kind' => 'space', 'default' => 'calc( 1rem * 2 )', 'label' => [ 'de_DE' => 'M', 'en_US' => 'M' ] ],
	'probe-box.l' => [ 'token' => '--probe-box-l', 'kind' => 'space', 'default' => 'calc( var(--probe-box-m) * 2 )', 'label' => [ 'de_DE' => 'L', 'en_US' => 'L' ] ],
	'probe-box.k' => [ 'token' => '--probe-box-k', 'kind' => 'space', 'default' => 'calc( var(--probe-box-l) + 1px )', 'label' => [ 'de_DE' => 'K', 'en_US' => 'K' ] ],
	'probe-box.j' => [ 'token' => '--probe-box-j', 'kind' => 'space', 'default' => 'calc( var(--probe-box-d) + var(--probe-box-m) )', 'label' => [ 'de_DE' => 'J', 'en_US' => 'J' ] ],
	'probe-side.n' => [ 'token' => '--probe-side-n', 'kind' => 'space', 'default' => 'calc( var(--probe-box-m) + 1px )', 'label' => [ 'de_DE' => 'N', 'en_US' => 'N' ] ],
	'probe-box.d' => [ 'token' => '--probe-box-d', 'kind' => 'space', 'default' => 'var(--probe-box-gap)', 'label' => [ 'de_DE' => 'D', 'en_US' => 'D' ] ],
];
$chained = static function( array $theme ) use ( &$chain, $base, $json, $lookRule ): string {

	$files = $base;
	$files['parts/probe/part.json'] = $json( [ 'contract' => 'probe@^1.0', 'tokens' => $theme, 'looks' => [ 'probe-box' => [ 'chain' => [ 'label' => 'Chain', 'tokens' => [ 'probe-box.m' => '2rem' ] ] ] ] ] );

	return $lookRule( Compiler::compile( $chain, $files )['css'], 'probe-box', 'chain' );
};
check( 'a token that reads a token that reads the one of the look is repeated as well, whatever the order of their keys, and one that reads none of them is not',
	$chained( [] ) === ".probe-box--look-chain {\n\t--probe-box-m: calc( 2rem * var(--brand-scale-space) );\n\t--probe-box-j: calc( var(--probe-box-d) + var(--probe-box-m) );\n\t--probe-box-k: calc( var(--probe-box-l) + 1px );\n\t--probe-box-l: calc( var(--probe-box-m) * 2 );\n\t--probe-side-n: calc( var(--probe-box-m) + 1px );\n}" );
check( 'the theme sets the token in the middle as a length: it reads none of the look, and the one behind it reads only that - neither is repeated; as a share, both are',
	$chained( [ 'probe-box.l' => '3rem' ] ) === ".probe-box--look-chain {\n\t--probe-box-m: calc( 2rem * var(--brand-scale-space) );\n\t--probe-box-j: calc( var(--probe-box-d) + var(--probe-box-m) );\n\t--probe-side-n: calc( var(--probe-box-m) + 1px );\n}"
	&& $chained( [ 'probe-box.l' => '120%' ] ) === ".probe-box--look-chain {\n\t--probe-box-m: calc( 2rem * var(--brand-scale-space) );\n\t--probe-box-j: calc( var(--probe-box-d) + var(--probe-box-m) );\n\t--probe-box-k: calc( var(--probe-box-l) + 1px );\n\t--probe-box-l: calc( ( calc( var(--probe-box-m) * 2 ) ) * 1.2 );\n\t--probe-side-n: calc( var(--probe-box-m) + 1px );\n}" );

// The draft of the workbench is the same compile
$draft = Theme::draft( $appData, $mine );
check( 'the draft that the preview draws carries the values of a look as the build does', Compiler::isOwn( $draft ) === true && str_contains( $draft, ".probe-box--look-calm {\n\t--probe-box-ink: var(--brand-accent);\n}" ) === true );

themeRemove( $current );
themeCopy( $kept, $current );
themeRemove( $kept );

// A token of the page that the kernel does not list and a value its kind refuses are passed over and named, as the tokens of a group are: the folder is a theme and the tokens that are good stand
$files = $base;
$files['parts/page/part.json'] = $json( [ 'contract' => 'kernel@^2.0', 'tokens' => [ 'nope' => '1rem', 'radius' => '120%', 'weight-title' => '1000' ] ] );
check( 'a theme whose part of the page has a token the kernel does not list and a value of the wrong kind is a theme', \Nino\Packages::check( $appData, 'theme', $files ) === null );
$put = Theme::write( $appData, $files, Theme::stamp( $appData ) );
$css = (string) file_get_contents( $sheet );
$report = Theme::report( $appData );
check( '...it is built, the token that is no token of the page and the value of the wrong kind are dropped and named with their part, and the token that is good is written',
	$put['problem'] === null && $report['problem'] === null && $report['dropped'] === [ [ 'part' => 'page', 'token' => 'nope', 'value' => '1rem', 'why' => 'token' ], [ 'part' => 'page', 'token' => 'weight-title', 'value' => '1000', 'why' => 'value' ] ]
	&& array_key_exists( '--page-radius', $root( $css, 0 ) ) === true && array_key_exists( '--page-nope', $root( $css, 0 ) ) === false && array_key_exists( '--page-weight-title', $root( $css, 0 ) ) === false );
$files['parts/page/part.json'] = $json( [ 'contract' => 'kernel@^2.0', 'tokens' => [ '--page-radius' => '120%' ] ] );
check( 'a token of the page that has no form of a token is still no theme: the folder is refused with the code page-token', ( \Nino\Packages::check( $appData, 'theme', $files )['code'] ?? '' ) === 'page-token' );

// A token of the kind colour is set where the kernel sets it: on :root and under every ground; the other kinds stay on :root
$grounded = static function( string $css ): array {

	preg_match_all( '/^'. preg_quote( ':root, '. \Nino\Components::GROUNDED, '/' ). ' \{\n(.*?)\}/ms', $css, $found );
	preg_match_all( '/^\t(--[a-z0-9-]+): ([^;\n]+);$/m', implode( "\n", $found[1] ), $lines, PREG_SET_ORDER );

	return [ count( $found[1] ), array_column( $lines, 2, 1 ) ];
};
$files = themeFiles( 'probe-one' );
$sectionPart = (array) json_decode( $files['parts/section/part.json'], true );
$sectionPart['tokens'] = [ 'section-title.colour' => 'accent', 'section-title.tracking' => '-0.02em', 'section-title.transform' => 'uppercase', 'section-subtitle.tracking' => '-1px' ];
$files['parts/section/part.json'] = $json( $sectionPart );
check( 'a part with a signed letter spacing is a theme', \Nino\Packages::check( $appData, 'theme', $files ) === null );
$put = Theme::write( $appData, $files, Theme::stamp( $appData ) );
$css = (string) file_get_contents( $sheet );
$report = Theme::report( $appData );
$plain = $root( $css, 1 );
[ $count, $under ] = $grounded( $css );
check( 'a theme that sets a token of the kind colour writes it on :root and under every ground, in a rule of its own after the tokens of the components: the kind colour of a component of Basis and of the probe',
	$put['problem'] === null && $report['dropped'] === [] && $count === 1 && $under === [ '--probe-box-ink' => 'var(--brand-accent)', '--section-title-colour' => 'var(--brand-accent)' ]
	&& strpos( $css, ':root, '. \Nino\Components::GROUNDED. ' {' ) > strrpos( $css, ':root {' ) && strpos( $css, ':root, '. \Nino\Components::GROUNDED. ' {' ) < strpos( $css, '/* part probe */' ) );
check( 'no other kind is written there, and a colour is not written on the rule of :root: a share, a number, a choice, a duration, a font, a length with a minus as it is',
	array_diff_key( $plain, [ '--probe-box-case' => 1, '--probe-box-face' => 1, '--probe-box-fade' => 1, '--probe-box-gap' => 1, '--probe-box-radius' => 1, '--probe-box-size' => 1, '--probe-box-weight' => 1 ] ) === [ '--section-subtitle-tracking' => '-1px', '--section-title-tracking' => '-0.02em', '--section-title-transform' => 'uppercase' ]
	&& isset( $plain['--probe-box-ink'] ) === false && isset( $plain['--section-title-colour'] ) === false && substr_count( $css, ':root {' ) === 2 );

// The gradients: the switch of a page gradient is written as --page-gradient-<n>-off and never as the gradient itself, a token of the kind gradient has the writing on it beside it (initial where
// it is none, since the property is inherited), in the tokens of the theme, in a look of a component, in an addition and in a look of the page
$gradientFiles = themeFiles( 'probe-gradient' );
$gradientPage = (array) json_decode( $gradientFiles['parts/page/part.json'], true );
$gradientPage['tokens'] = [ 'gradient-1' => 'none', 'gradient-1-angle' => '90', 'gradient-1-start' => '10', 'gradient-2' => 'initial', 'gradient-2-end' => '80' ];
$gradientPage['looks']['page'] = [ 'narrow' => [ 'label' => 'Narrow', 'tokens' => [ 'gradient-1' => 'initial', 'gradient-2' => 'none', 'gradient-2-angle' => '45' ] ] ];
$gradientFiles['parts/page/part.json'] = $json( $gradientPage );
$gradientProbe = (array) json_decode( $gradientFiles['parts/probe/part.json'], true );
$gradientProbe['tokens']['probe-box.fill'] = 'gradient-1';
$gradientProbe['looks']['probe-box']['flat'] = [ 'label' => 'Flat', 'tokens' => [ 'probe-box.fill' => 'none' ] ];
$gradientProbe['looks']['probe-box']['second'] = [ 'label' => 'Second', 'tokens' => [ 'probe-box.fill' => 'gradient-2' ] ];
$gradientProbe['mods'] = [ 'probe-box' => [ 'shadow' => [ 'tokens' => [ 'probe-box.fill' => 'none' ] ] ] ];
$gradientFiles['parts/probe/part.json'] = $json( $gradientProbe );
$put = Theme::write( $appData, $gradientFiles, Theme::stamp( $appData ) );
$css = (string) file_get_contents( $sheet );
$report = Theme::report( $appData );
$gradientRoot = $root( $css, 0 );
check( 'a theme that sets the gradients of the page is a theme and builds with nothing dropped',
	\Nino\Packages::check( $appData, 'theme', $gradientFiles ) === null && $put['problem'] === null && $report['dropped'] === [] );
check( 'the switch of a gradient of the page is written as --page-gradient-<n>-off - none, and initial where the theme says on - with the writing on the gradient behind it (--page-gradient-<n>-on: initial for none, the writing of the brand for on), in the order of the list, with the angle, the beginning and the end as numbers, and never as the gradient itself',
	array_intersect_key( $gradientRoot, array_flip( [ '--page-gradient-1', '--page-gradient-2' ] ) ) === [] && $gradientRoot === [ '--page-gradient-1-off' => 'none', '--page-gradient-1-on' => 'initial', '--page-gradient-1-angle' => '90', '--page-gradient-1-start' => '10', '--page-gradient-2-off' => 'initial', '--page-gradient-2-on' => 'var(--brand-on-gradient-2)', '--page-gradient-2-end' => '80' ]
	&& str_contains( $css, '--page-gradient-1:' ) === false && str_contains( $css, '--page-gradient-2:' ) === false );
$gradientBlocks = $root( $css, 1 );
check( 'a token of the kind gradient is written with the writing on it beside it, --probe-box-fill-on: var(--page-gradient-1-on) for a gradient, which is initial where the page switches the gradient off, in the tokens of the components',
	( $gradientBlocks['--probe-box-fill'] ?? '' ) === 'var(--page-gradient-1)' && ( $gradientBlocks['--probe-box-fill-on'] ?? '' ) === 'var(--page-gradient-1-on)' && array_search( '--probe-box-fill-on', array_keys( $gradientBlocks ), true ) === array_search( '--probe-box-fill', array_keys( $gradientBlocks ), true ) + 1 );
check( 'a look of a component that sets the token to none writes -on: initial beside it, and one that sets a gradient writes the writing of that gradient - without it the look would inherit the writing of the gradient of :root',
	str_contains( $css, ".probe-box--look-flat {\n\t--probe-box-fill: none;\n\t--probe-box-fill-on: initial;\n}" ) === true && str_contains( $css, ".probe-box--look-second {\n\t--probe-box-fill: var(--page-gradient-2);\n\t--probe-box-fill-on: var(--page-gradient-2-on);\n}" ) === true );
check( 'an addition that sets the token to none writes -on: initial as well',
	str_contains( $css, ".probe-box--mod-shadow {\n\t--probe-box-fill: none;\n\t--probe-box-fill-on: initial;\n}" ) === true );
check( 'the values of a look of the page are written under :root.page--look-<look> as the theme writes them: the switch as --page-gradient-<n>-off with the writing on the gradient behind it, and the angle, never the gradient itself',
	str_contains( $css, ":root.page--look-narrow {\n\t--page-gradient-1-off: initial;\n\t--page-gradient-1-on: var(--brand-on-gradient-1);\n\t--page-gradient-2-off: none;\n\t--page-gradient-2-on: initial;\n\t--page-gradient-2-angle: 45;\n}" ) === true && str_contains( $css, '--page-gradient-1:' ) === false );
$gradientPage['tokens'] = [ 'gradient-1-angle' => '90deg' ];
$gradientFiles['parts/page/part.json'] = $json( $gradientPage );
check( 'an angle with a unit is no theme: a number is a number and the unit is the kernel\'s', \Nino\Packages::check( $appData, 'theme', $gradientFiles ) !== null );
$gradientPage['tokens'] = [ 'gradient-1' => 'inherit', 'gradient-1-angle' => '361', 'gradient-2-start' => '90%' ];
$gradientFiles['parts/page/part.json'] = $json( $gradientPage );
$gradientProbe['tokens']['probe-box.fill'] = 'gradient-3';
$gradientFiles['parts/probe/part.json'] = $json( $gradientProbe );
$gradientDraft = Compiler::draft( $appData, $gradientFiles );
check( 'a switch that is no word of its choice, an angle outside 0 to 360, a percent where a number is asked and a gradient that is none of the two are no value: no line of them is written, and the page has no rule of :root',
	\Nino\Packages::check( $appData, 'theme', $gradientFiles ) === null && $gradientDraft !== '' && array_filter( array_keys( $root( $gradientDraft, 0 ) ), static fn( string $name ): bool => str_starts_with( $name, '--page-gradient' ) === true || $name === '--probe-box-fill' || $name === '--probe-box-fill-on' ) === []
	&& preg_match_all( '/^:root \{$/m', $gradientDraft ) === 1 );

$files['parts/header/part.json'] = $json( [ 'contract' => 'basis@^1.0', 'tokens' => [ 'header-actions.display' => 'none' ] ] );
$put = Theme::write( $appData, $files, Theme::stamp( $appData ) );
$css = (string) file_get_contents( $sheet );
check( 'a theme that sets header-actions.display to none writes --header-actions-display: none on :root',
	$put['problem'] === null && Theme::report( $appData )['dropped'] === [] && ( $root( $css, 1 )['--header-actions-display'] ?? null ) === 'none' );
$files['parts/header/part.json'] = $json( [ 'contract' => 'basis@^1.0', 'tokens' => [ 'header-actions.display' => 'block' ] ] );
Theme::write( $appData, $files, Theme::stamp( $appData ) );
check( 'the word block is not an option of header-actions.display: it is named as dropped and not written',
	Theme::report( $appData )['dropped'] === [ [ 'part' => 'header', 'token' => 'header-actions.display', 'value' => 'block', 'why' => 'value' ] ] && isset( $root( (string) file_get_contents( $sheet ), 1 )['--header-actions-display'] ) === false );

$files['parts/header/part.json'] = $json( [ 'contract' => 'basis@^1.0', 'tokens' => [ 'header-nav.align' => 'center' ] ] );
$put = Theme::write( $appData, $files, Theme::stamp( $appData ) );
$css = (string) file_get_contents( $sheet );
check( 'a theme that sets header-nav.align to center writes --header-nav-align: center on :root',
	$put['problem'] === null && Theme::report( $appData )['dropped'] === [] && ( $root( $css, 1 )['--header-nav-align'] ?? null ) === 'center' );
$files['parts/header/part.json'] = $json( [ 'contract' => 'basis@^1.0', 'tokens' => [ 'header-nav.align' => 'space-between' ] ] );
Theme::write( $appData, $files, Theme::stamp( $appData ) );
check( 'the word space-between is not an option of header-nav.align: it is named as dropped and not written',
	Theme::report( $appData )['dropped'] === [ [ 'part' => 'header', 'token' => 'header-nav.align', 'value' => 'space-between', 'why' => 'value' ] ] && isset( $root( (string) file_get_contents( $sheet ), 1 )['--header-nav-align'] ) === false );

$empty = [ 'theme.json' => $base['theme.json'] ];
$put = Theme::write( $appData, array_fill_keys( array_diff( array_keys( themeTree( $current ) ), [ 'theme.json' ] ), null ), Theme::stamp( $appData ) );
$css = (string) file_get_contents( $sheet );
check( 'a theme that sets nothing has no line of a token: the stylesheet is its head and nothing else, and it is there', $put['problem'] === null && themeTree( $current ) === $empty && Compiler::isOwn( $css ) === true && substr_count( $css, "\n" ) === 2 && str_contains( $css, ':root' ) === false && ( include $looksFile ) === [] );

$files = themeFiles( 'probe-one' );
$files['theme.css'] = ".theme-note { color: red; }\n";
$before = themeTree( $current );
$draft = Theme::draft( $appData, $files );
$time = filemtime( $sheet );
check( 'a draft is the stylesheet a set of files would give, in memory: the head, the tokens, the parts - and nothing is written: not the folder, not the stylesheet, not the looks nor the report',
	Compiler::isOwn( $draft ) === true && str_contains( $draft, '.theme-note { color: red; }' ) === true && str_contains( $draft, '--probe-box-case: uppercase;' ) === true && themeTree( $current ) === $before && filemtime( $sheet ) === $time && (string) file_get_contents( $sheet ) !== $draft );
$built = Theme::write( $appData, $files, Theme::stamp( $appData ) );
check( 'and it is what the build writes for those files, to the byte', $built['problem'] === null && (string) file_get_contents( $sheet ) === $draft );
check( 'a set that is no theme gives no stylesheet', Theme::draft( $appData, [ 'notes.md' => 'x' ] ) === '' && Theme::draft( $appData, [] ) === '' );

$fresh = Theme::build( $appData );
$time = filemtime( $sheet );
check( 'where the report holds the stamp of the folder there is nothing to build: nothing is written, and always builds it', $fresh === [ 'problem' => null, 'built' => false, 'report' => Theme::report( $appData ) ] && filemtime( $sheet ) === $time && Theme::build( $appData, true )['built'] === true );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nF. A folder that is no theme\n";

$sheetBefore = (string) file_get_contents( $sheet );
$looksBefore = (string) file_get_contents( $looksFile );
$reportBefore = Theme::report( $appData );
$good = (string) file_get_contents( $current. '/theme.json' );
file_put_contents( $current. '/theme.json', '{ "key": "probe-one", broken' );
touch( $current. '/theme.json', time() + 7 );
$built = Theme::build( $appData );
$report = Theme::report( $appData );
check( 'a theme.json broken by hand: the build leaves the stylesheet and the looks as they were and writes no half of an output', $built['problem'] === null && $built['built'] === false && (string) file_get_contents( $sheet ) === $sheetBefore && (string) file_get_contents( $looksFile ) === $looksBefore );
check( 'the report names the file, the code and the sentence, is the report of the stamp of the broken folder, and holds the build of the output that stays', $report['problem']['code'] === 'json' && $report['problem']['path'] === 'theme.json' && $report['problem']['message'] === 'theme.json: the file is no json map of at most 8 levels'
	&& $report['stamp'] === Theme::stamp( $appData ) && $report['built'] === $reportBefore['built'] && $report['theme'] === $reportBefore['theme'] );
check( 'the folder is read again where its stamp is the same: the next build does nothing and the report is not written again', ( $time = filemtime( $reportFile ) ) > 0 && Theme::build( $appData )['built'] === false && filemtime( $reportFile ) === $time && Theme::current( $appData )['problem']['path'] === 'theme.json' && Theme::current( $appData )['theme'] === null );

file_put_contents( $current. '/theme.json', $good );
touch( $current. '/theme.json', time() + 9 );
$built = Theme::build( $appData );
check( 'mended, it is built again and the fault is gone from the report', $built['built'] === true && $built['report']['problem'] === null && $built['report']['stamp'] === Theme::stamp( $appData ) );

$sheetBefore = (string) file_get_contents( $sheet );
unlink( $current. '/theme.json' );
$built = Theme::build( $appData );
check( 'a theme.json that is gone is a fault of the folder too: the output stays and the report says what is missing', $built['built'] === false && $built['report']['problem']['code'] === 'missing' && (string) file_get_contents( $sheet ) === $sheetBefore && Theme::isTheme( $appData ) === false );
file_put_contents( $current. '/theme.json', $good );
touch( $current. '/theme.json', time() + 11 );
check( 'and the folder with its theme.json again is built', Theme::build( $appData )['report']['problem'] === null );

$own = ".mine { color: red; }\n";
file_put_contents( $sheet, $own );
$built = Theme::build( $appData, true );
check( 'a stylesheet that was changed by hand is replaced - and the report says it was not what the compiler wrote, once', $built['report']['foreign'] === true && Compiler::isOwn( (string) file_get_contents( $sheet ) ) === true && Theme::build( $appData, true )['report']['foreign'] === false );
file_put_contents( $sheet, str_replace( 'uppercase', 'lowercase', (string) file_get_contents( $sheet ) ) );
check( 'a stylesheet of the compiler with a letter changed is foreign as well', Theme::build( $appData, true )['report']['foreign'] === true );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nG. The swap: a reader in a process of its own\n";

$signals = $sandbox. '/signals';
mkdir( $signals );
$put = Theme::write( $appData, themeFiles( 'probe-one', '1.0.0', 'v0' ), Theme::stamp( $appData ) );
$reader = proc_open( [ PHP_BINARY, __FILE__, '--read', $sheet, $looksFile, $signals. '/ready', $signals. '/stop', $signals. '/result' ], [ [ 'file', '/dev/null', 'r' ], [ 'file', '/dev/null', 'w' ], [ 'file', '/dev/null', 'w' ] ], $pipes );

for( $wait = 0; $wait < 200000 && is_file( $signals. '/ready' ) === false; $wait++ )
	usleep( 100 );

$failed = 0;

for( $round = 1; $round <= 250; $round++ )
	$failed += Theme::write( $appData, [ 'theme.css' => ".theme-note { color: var(--brand-ink); }\n/* v". $round. " */\n", 'parts/probe/part.json' => str_replace( '"label": "v0"', '"label": "v'. $round. '"', preg_replace( '/"label": "v\d+"/', '"label": "v0"', (string) file_get_contents( $current. '/parts/probe/part.json' ) ) ) ], Theme::stamp( $appData ) )['problem'] === null ? 0 : 1;

touch( $signals. '/stop' );
proc_close( $reader );
$seen = (array) json_decode( (string) @file_get_contents( $signals. '/result' ), true );
check( 'the swap of 250 builds: all of them were done and built', $failed === 0 && Theme::report( $appData )['theme']['key'] === 'probe-one' && ( include $looksFile )['probe-box']['looks']['calm'] === 'v250' && str_contains( (string) file_get_contents( $sheet ), '/* v250 */' ) === true );
check( 'a reader that read the files all the while ('. (int) ( $seen['seen'] ?? 0 ). ' times) met each of them whole, and never a looks.php that was newer than the stylesheet it read after it', ( $seen['seen'] ?? 0 ) > 1000 && ( $seen['count'] ?? -1 ) === 0 && ( $seen['bad'] ?? [ 'no result' ] ) === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nH. The lock\n";

$lockFile = \Nino\Filesystem::path( $appData, '/data' ). '/.locks/'. sha1( \Nino\Filesystem::lockKey( $appData, Theme::LOCK ) ). '.lock';
$holder = proc_open( [ PHP_BINARY, __FILE__, '--hold', $lockFile, $signals. '/held', $signals. '/let-go' ], [ [ 'file', '/dev/null', 'r' ], [ 'file', '/dev/null', 'w' ], [ 'file', '/dev/null', 'w' ] ], $pipes );

for( $wait = 0; $wait < 200000 && is_file( $signals. '/held' ) === false; $wait++ )
	usleep( 100 );

$before = themeTree( $current );
$stamp = Theme::stamp( $appData );
$refused = Theme::write( $appData, [ 'theme.css' => ".a-note { color: blue; }\n" ], $stamp );
check( 'a second writer, with the first holding the lock, is refused as busy after a short wait: nothing is written', $refused['problem']['code'] === 'busy' && Theme::why( $refused['problem'] ) === 'another change of the working theme is running' && themeTree( $current ) === $before );
check( 'an activation is refused the same way, and a build that does not wait at once', Theme::activate( $appData, 'shipped', 'probe-ship', $stamp )['problem']['code'] === 'busy' && Theme::build( $appData, true, false )['problem']['code'] === 'busy' && Theme::build( $appData, true )['problem']['code'] === 'busy' && themeTree( $current ) === $before );

$handle = fopen( $lockFile, 'c' );
$read = [ Theme::current( $appData ), Theme::stamp( $appData ), Theme::report( $appData ), Theme::sources( $appData ), Theme::brand( $appData ), Theme::draft( $appData, $before ), Theme::isTheme( $appData ), Theme::pack( $appData, $current )['problem'] ];
check( 'reading with the lock held by another takes it nowhere, frees nothing and heals nothing: the holder still has it', flock( $handle, LOCK_EX | LOCK_NB ) === false && $read[1] === $stamp && $read[0]['problem'] === null && $read[7] === null && \Nino\Filesystem::isLocked( $appData, Theme::LOCK ) === false && themeTree( $current ) === $before );

touch( $signals. '/let-go' );
proc_close( $holder );
check( 'where the other has let go, the writer is not refused, and it releases its own lock when it is done', flock( $handle, LOCK_EX | LOCK_NB ) === true && flock( $handle, LOCK_UN ) === true && Theme::write( $appData, [ 'theme.css' => ".a-note { color: blue; }\n" ], $stamp )['problem'] === null
	&& \Nino\Filesystem::isLocked( $appData, Theme::LOCK ) === false && flock( $handle, LOCK_EX | LOCK_NB ) === true );
fclose( $handle );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nI. The brand\n";

themeRemove( $current );
// No build of a working theme is on record: its brand is none
themeRemove( $private. '/data/theme/live' );
@unlink( $sheet );
$design = '\\Nino\\Modules\\Design';
\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Design::SUGGESTION, static function( array &$appData, array &$args ): array {
	return \Nino\Modules\Theme::brand( $appData );
} );
$brandCss = static fn(): string => is_file( $private. '/assets/brand.css' ) === true ? (string) file_get_contents( $private. '/assets/brand.css' ) : '';

\Nino\Modules\Design::restore( $appData, [ 'color-1' => '#112233' ] );
check( 'a project that sets one colour of its own has it in brand.css, and the working theme suggests nothing yet', Theme::brand( $appData ) === [] && str_contains( $brandCss(), '--brand-color-1: #112233;' ) === true && str_contains( $brandCss(), '--brand-scheme' ) === false );

Theme::write( $appData, themeFiles( 'probe-one' ), Theme::stamp( $appData ) );
check( 'the brand of the working theme is its suggestion, held to what Design takes', Theme::brand( $appData ) === [ 'color-1' => '#9a4b1d', 'mode' => 'dark', 'font-title' => 'system-serif', 'font-mono' => 'system-serif' ] );
$values = \Nino\Filesystem::getFileContent( $appData, \Nino\Modules\Design::VALUES, [] );

$activated = Theme::activate( $appData, 'shipped', 'probe-ship', Theme::stamp( $appData ) );
check( 'activating a theme changes the suggestion: the mode the theme suggests is in brand.css, which Design built anew - the colour the project set is still the project\'s, and so are the values of Design as they are stored',
	$activated['problem'] === null && Theme::brand( $appData ) === [ 'mode' => 'light' ] && str_contains( $brandCss(), '--brand-scheme: light;' ) === true && str_contains( $brandCss(), '--brand-color-1: #112233;' ) === true && str_contains( $brandCss(), '#9a4b1d' ) === false
	&& \Nino\Filesystem::getFileContent( $appData, \Nino\Modules\Design::VALUES, [] ) === $values && \Nino\Modules\Design::values( $appData ) === [ 'color-1' => '#112233' ] );
Theme::activate( $appData, 'own', 'probe-one', Theme::stamp( $appData ) );
check( 'and the next theme changes it; values of the project stay', str_contains( $brandCss(), '--brand-scheme: dark;' ) === true && str_contains( $brandCss(), '--brand-font-title: Georgia' ) === true && str_contains( $brandCss(), '--brand-font-mono: Georgia' ) === true && \Nino\Modules\Design::values( $appData ) === [ 'color-1' => '#112233' ] );

$bad = themeFiles( 'probe-one' );
$bad['theme.json'] = $json( [ 'key' => 'probe-one', 'version' => '1.0.0', 'name' => $words( 'Probe', 'Probe' ), 'description' => $words( 'Ein Theme.', 'A theme.' ), 'brand' => [ 'mode' => 'blue', 'color-1' => '#9a4b1d' ] ] );
$put = Theme::write( $appData, $bad, Theme::stamp( $appData ) );
check( 'a brand that Design refuses is no suggestion, and the report names the key that is wrong; the theme is built', $put['problem'] === null && Theme::brand( $appData ) === [] && $put['report']['brand'] === [ 'key' => 'mode' ] && $put['report']['problem'] === null );
$put = Theme::write( $appData, [ 'theme.json' => $base['theme.json'] ], Theme::stamp( $appData ) );
check( 'a good brand clears it from the report', $put['report']['brand'] === null && Theme::brand( $appData ) !== [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nJ. A package is a source only\n";

$now = themeTree( $current );
$report = Theme::report( $appData );
Theme::activate( $appData, 'installed', 'probe-pack', Theme::stamp( $appData ) );
$now = themeTree( $current );
check( 'the working theme is a copy of the installed one', Theme::current( $appData )['theme']['key'] === 'probe-pack' && Theme::current( $appData )['theme']['source']['theme'] === 'probe-pack' );
check( 'the installed theme is removed the way the kernel removes one: it is gone from the sources, and the working theme is as it was - every file, built', \Nino\Packages::remove( $appData, 'theme', 'probe-pack' ) === true && Theme::sources( $appData ) !== [] && array_filter( Theme::sources( $appData ), static fn( array $source ): bool => $source['kind'] === 'installed' ) === []
	&& themeTree( $current ) === $now && Theme::build( $appData )['built'] === false && Theme::isTheme( $appData ) === true && Theme::report( $appData )['theme']['key'] === 'probe-pack' );
check( 'and it is no source to take: refused', Theme::activate( $appData, 'installed', 'probe-pack', Theme::stamp( $appData ) )['problem']['code'] === 'source' && themeTree( $current ) === $now );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nK. The picture of a theme\n";

$webp = (string) base64_decode( 'UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==' );
check( 'a still WebP within the limits is the picture as it is', Theme::picture( $appData, $webp ) === [ 'webp' => $webp ] && \Nino\Modules\Theme\Picture::fits( $webp ) === true && \Nino\Modules\Theme\Picture::moves( $webp ) === false );
check( 'an empty file, a file that is no picture and a file of the wrong type are refused with the codes of the theme', Theme::picture( $appData, '' )['failure'][2] === 'theme_picture_empty' && Theme::picture( $appData, 'no picture at all' )['failure'][2] === 'theme_picture_type' && isset( Theme::picture( $appData, '<svg xmlns="http://www.w3.org/2000/svg"/>' )['failure'] ) === true );

if( function_exists( 'imagepng' ) === true && \Nino\Modules\Theme\Picture::writes( $appData ) === true ) {

	$image = imagecreatetruecolor( 2400, 1500 );
	imagefill( $image, 0, 0, (int) imagecolorallocate( $image, 154, 75, 29 ) );
	ob_start();
	imagepng( $image );
	$png = (string) ob_get_clean();
	$made = Theme::picture( $appData, $png );
	$size = isset( $made['webp'] ) === true ? \Nino\Images::size( $made['webp'] ) : false;
	check( 'a screenshot of 2400 x 1500 is made a WebP of at most 1600 pixels wide that the check of the kernel takes as the picture of a theme', $size !== false && $size['type'] === IMAGETYPE_WEBP && $size['width'] === 1600 && \Nino\Packages::check( $appData, 'theme', [ 'theme.json' => $base['theme.json'], 'preview.webp' => $made['webp'] ] ) === null );
}
else
	check( 'this server writes no WebP: the one thing to say of it is that a screenshot is refused with the code of the theme', Theme::picture( $appData, "\x89PNG\r\n\x1a\n" )['failure'][2] !== '' );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nL. The hooks of the website and the panel\n";

/** The three files the website reads, and what a person who looks at the disk can tell of each: size, time, bytes */
$outputs = static function( string $private ): array {

	clearstatcache();

	return array_map( static fn( string $file ): array => is_file( $file ) === true ? [ filesize( $file ), filemtime( $file ), md5_file( $file ) ] : [], [ $private. '/assets/theme.css', $private. '/data/theme/live/looks.php', $private. '/data/theme/live/report.php' ] );
};

$site = ninoSandbox( 'theme-hooks' );
$siteDir = ninoSandboxDir( $site );
$sitePrivate = $siteDir. '/private';
$siteCurrent = $sitePrivate. '/data/theme/current';

foreach( [ 'basis', 'design', 'probe', 'theme' ] as $key )
	\Nino\Features::activate( $site, $key );

\Nino\Filesystem::putFileContent( $site, '/assets/style.css', ".site-rule { margin: 0; }\n" );
$site['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/modules'] ?? [] );
themeRestart( $site );
$site['/nino/html/assets']['/.cache/style.css'] = [ '/_nino/Nino.css', '/assets/style.css' ];
ninoWarnings();
$hooked = themePut( $site, themeFiles( 'probe-one' ) );
themeRestart( $site );
check( 'a project that has a working theme answers the hooks of the website: the sheet is in the bundle, and the working theme is built from the stamp of its folder', $hooked['problem'] === null && in_array( Theme::SHEET, \Nino\Html::getAssets( $site, '/.cache/style.css' ), true ) === true
	&& \Nino\Callbacks::registered( $site, \Nino\Components::LOOKS ) !== [] && \Nino\Callbacks::registered( $site, '/nino/http/request' ) !== [] );

// The folder is changed by hand - the stylesheet of the theme, in the way a git pull changes it - and the stamp is not the one of the output
$stale = static function() use ( &$site, $siteCurrent ): void {

	static $round = 0;

	$round++;
	file_put_contents( $siteCurrent. '/theme.css', ".hand-note { margin: ". $round. "px; }\n" );
	touch( $siteCurrent. '/theme.css', time() + 10 + $round );
	clearstatcache();
};
$stale();
$seen = $outputs( $sitePrivate );
$tree = themeTree( $siteCurrent );
check( 'the folder was changed by hand: its stamp is not the one of the report, and the output is the one built before', Theme::report( $site )['stamp'] !== Theme::stamp( $site ) && ! str_contains( (string) file_get_contents( $sitePrivate. '/assets/theme.css' ), 'hand-note' ) );

ninoVisit( $site, '/' );
ninoVisit( $site, '/legal' );
check( 'a request of a visitor writes nothing where the stamp is stale: the stylesheet, the looks and the report are what they were, to the byte and the time, and so is the folder', $outputs( $sitePrivate ) === $seen && themeTree( $siteCurrent ) === $tree );
ninoVisit( $site, '/_admin' );
ninoVisit( $site, '/_admin/theme/open' );
check( 'so does a request of the workbench by nobody who is signed in', $outputs( $sitePrivate ) === $seen );

ninoUser( $site, 'maker@example.com', [ Theme::PERM ] );
ninoVisit( $site, '/' );
check( 'and a signed-in account on a page of the website: the workbench is where the build is', $outputs( $sitePrivate ) === $seen );

ninoVisit( $site, '/_admin' );
check( 'a request of the workbench by a signed-in account builds: the report holds the stamp of the folder and the stylesheet has the file the person changed', Theme::report( $site )['stamp'] === Theme::stamp( $site ) && str_contains( (string) file_get_contents( $sitePrivate. '/assets/theme.css' ), '.hand-note' )
	&& $outputs( $sitePrivate ) !== $seen );

$seen = $outputs( $sitePrivate );
ninoVisit( $site, '/_admin' );
ninoVisit( $site, '/_admin/theme' );
check( 'and the next one finds the output built from the folder, and writes nothing', $outputs( $sitePrivate ) === $seen );
check( 'none of it was a warning', ninoWarnings() === [] );

// A request of the workbench does not wait for a writer: it goes on with the output there is
$stale();
$lockFile = \Nino\Filesystem::path( $site, '/data' ). '/.locks/'. sha1( \Nino\Filesystem::lockKey( $site, Theme::LOCK ) ). '.lock';
$holder = proc_open( [ PHP_BINARY, __FILE__, '--hold', $lockFile, $signals. '/held-hooks', $signals. '/let-go-hooks' ], [ [ 'file', '/dev/null', 'r' ], [ 'file', '/dev/null', 'w' ], [ 'file', '/dev/null', 'w' ] ], $pipes );

for( $wait = 0; $wait < 200000 && is_file( $signals. '/held-hooks' ) === false; $wait++ )
	usleep( 100 );

$seen = $outputs( $sitePrivate );
$began = microtime( true );
$request = ninoVisit( $site, '/_admin' );
$took = microtime( true ) - $began;
check( 'a writer holds the lock: the request of the workbench is answered without a fault, builds nothing, and does not wait the length of a writer that waits for the lock (a whole second and more)', $took < ( \Nino\Modules\Theme\Store::WAIT_TRIES * \Nino\Modules\Theme\Store::WAIT_PAUSE ) / 2000000 && $request['/nino/http/response']['statusCode'] === 200
	&& $outputs( $sitePrivate ) === $seen && Theme::report( $site )['stamp'] !== Theme::stamp( $site ) && ninoWarnings() === [] );
touch( $signals. '/let-go-hooks' );
proc_close( $holder );
ninoVisit( $site, '/_admin' );
check( 'the next request of the workbench, with the lock free, builds', Theme::report( $site )['stamp'] === Theme::stamp( $site ) && $outputs( $sitePrivate ) !== $seen );

// The looks are those of looks.php: the folder is not read
unset( $site['./nino/theme/looks'] );
$expected = \Nino\Components::looks( $site, 'section-wrap' );
check( 'the looks of a component are the schema\'s and those of the theme, the standard is the one the theme chose', isset( $expected['looks']['band'] ) === true && $expected['standard'] === 'band' && isset( \Nino\Components::looks( $site, 'probe-box' )['looks']['calm'] ) === true );

$moved = $sitePrivate. '/data/theme/current-moved';
rename( $siteCurrent, $moved );
file_put_contents( $siteCurrent, 'no folder: a file' );
unset( $site['./nino/theme/looks'] );
check( 'the folder of the working theme is gone, a file is in its place: the looks are still those of looks.php, and the standard too', \Nino\Components::looks( $site, 'section-wrap' ) === $expected && Theme::isTheme( $site ) === false );
unlink( $siteCurrent );
mkdir( $siteCurrent );
file_put_contents( $siteCurrent. '/theme.json', 'this is no json' );
unset( $site['./nino/theme/looks'] );
check( 'a folder with a theme.json that is no json: the same answer', \Nino\Components::looks( $site, 'section-wrap' ) === $expected && Theme::isTheme( $site ) === true );

$looksText = (string) file_get_contents( $sitePrivate. '/data/theme/live/looks.php' );
file_put_contents( $sitePrivate. '/data/theme/live/looks.php', 'this is no php, and it is not a map' );
unset( $site['./nino/theme/looks'] );
ob_start();
$schemaOnly = \Nino\Components::looks( $site, 'section-wrap' );
$said = ob_get_clean();
check( 'a looks.php that is no php says nothing to the page and leaves the looks of the schema', $said === '' && isset( $schemaOnly['looks']['band'] ) === false && $schemaOnly['standard'] === 'regular' );
file_put_contents( $sitePrivate. '/data/theme/live/looks.php', $looksText );
unlink( $siteCurrent. '/theme.json' );
rmdir( $siteCurrent );
rename( $moved, $siteCurrent );
unset( $site['./nino/theme/looks'] );

// The cascade: the stylesheet of the theme is the last file of the bundle and stands in the layer under the project's
\Nino\Modules\Design::restore( $site, [ 'color-1' => '#9a4b1d' ] );
$site['/nino/html/assets']['/.cache/style.css'] = [ '/_nino/Nino.css', '/assets/style.css' ];
themeRestart( $site );
$list = \Nino\Html::getAssets( $site, '/.cache/style.css' );
\Nino\Modules\Assets::doShortcode( $site, [ '/.cache/style.css' ] );
$bundle = (string) file_get_contents( \Nino\Filesystem::path( $site, '/.cache/style.css' ) );
$layerOf = static function( string $marker ) use ( $bundle ): string {

	$at = strpos( $bundle, $marker );

	return $at === false || preg_match_all( '/@layer ([a-z.]+)\s*\{/', substr( $bundle, 0, $at ), $found ) < 1 ? '' : end( $found[1] );
};
check( 'the bundle lists the stylesheet of the project, the stylesheet of the brand and the stylesheet of the theme, in this order, and the stylesheet of the theme is the last', array_slice( $list, -3 ) === [ '/assets/style.css', '/assets/brand.css', Theme::SHEET ] );
check( 'in the cascade the theme is under both: its rule is in the layer of the theme, the rule of the project and the colour of the brand are in the layer of the project, and the layer of the theme is named before it',
	$layerOf( '.hand-note' ) === 'nino.theme' && $layerOf( '.site-rule' ) === 'project' && $layerOf( '--brand-color-1' ) === 'project' && preg_match( '/@layer [^;{]*nino\.theme[^;{]*,\s*project/', $bundle ) === 1 );

// A draft: the page that asks with the token has it in place of the sheet, for the account that holds it and nobody else
$files = array_replace( array_filter( Theme::current( $site )['files'], static fn( string $bytes ): bool => mb_check_encoding( $bytes, 'UTF-8' ) === true ), [ 'parts/probe/part.css' => ".probe-box { padding: 77px; }\n" ] );
$token = \Nino\Preview::issue( $site, Theme::KIND, Theme::PERM, [ 'files' => $files ], '', 5 );
$deliveredBefore = (string) file_get_contents( \Nino\Filesystem::path( $site, '/.cache/style.css' ) );
ninoVisit( $site, '/?'. \Nino\Preview::QUERY. '='. $token );
$drawn = (string) \Nino\Modules\Assets::doShortcode( $site, [ '/.cache/style.css' ] );
check( 'a request that asks for the draft with its token has it in a style element of its own in place of the stylesheet of the theme: the draft, the stylesheet of the project, and not the theme that is built',
	str_contains( $drawn, '<style data-nino-theme-preview>' ) === true && str_contains( $drawn, 'padding: 77px' ) === true && str_contains( $drawn, '.site-rule' ) === true && str_contains( $drawn, '.probe-box { padding: var(--probe-box-gap); }' ) === false );
check( 'the bundle the visitors have is not touched by it', (string) file_get_contents( \Nino\Filesystem::path( $site, '/.cache/style.css' ) ) === $deliveredBefore );

// A page that links the stylesheet of the site and a bundle of its own - the portal of a feature: the draft takes the place of the first link, and the second keeps its link
\Nino\Filesystem::putFileContent( $site, '/assets/portal.css', '.portal-rule { margin: 3px; }' );
$site['/nino/html/assets']['/.cache/portal.css'] = [ '/assets/portal.css' ];
$twoLinks = (string) \Nino\Modules\Assets::doShortcode( $site, [ '/.cache/style.css' ] ). (string) \Nino\Modules\Assets::doShortcode( $site, [ '/.cache/portal.css' ] );
check( 'a page with a second bundle has the draft in place of the link to the stylesheet of the site, once, and the link to the second bundle as it is',
	substr_count( $twoLinks, '<style data-nino-theme-preview>' ) === 1 && str_contains( $twoLinks, 'padding: 77px' ) === true && substr_count( $twoLinks, '<link rel="stylesheet" href="' ) === 1 && str_contains( $twoLinks, '/.cache/portal.css?v=' ) === true );
ninoVisit( $site, '/' );
check( 'the next request that asks for none has the link', str_contains( (string) \Nino\Modules\Assets::doShortcode( $site, [ '/.cache/style.css' ] ), '<link rel="stylesheet"' ) === true );

ninoUser( $site, 'other@example.com', [] );
ninoVisit( $site, '/?'. \Nino\Preview::QUERY. '='. $token );
check( 'an account that is not the one the draft was made for - and has not the right - has the link', str_contains( (string) \Nino\Modules\Assets::doShortcode( $site, [ '/.cache/style.css' ] ), '<link rel="stylesheet"' ) === true );
ninoUser( $site, 'maker@example.com', [ Theme::PERM ] );
ninoVisit( $site, '/' );

$bad = \Nino\Preview::issue( $site, Theme::KIND, Theme::PERM, [ 'files' => [ 'notes.md' => 'a note' ] ], '', 5 );
ninoVisit( $site, '/?'. \Nino\Preview::QUERY. '='. $bad );
check( 'a draft that is no theme draws the page as it is', str_contains( (string) \Nino\Modules\Assets::doShortcode( $site, [ '/.cache/style.css' ] ), '<link rel="stylesheet"' ) === true );
ninoVisit( $site, '/' );

// The looks of a draft: the looks hook answers from the draft - what the compiler would write as looks.php from its files, in memory - and not from live/looks.php
$wildPart = (array) json_decode( $files['parts/section/part.json'], true );
$wildPart['looks']['section-wrap']['wild'] = [ 'label' => $words( 'Wild', 'Wild' ) ];
$wildPart['looks']['section-wrap']['wild']['ground'] = 'alt';
$wildPart['standard']['section-wrap'] = 'wild';
$wildFiles = array_replace( $files, [ 'parts/section/part.json' => \Nino\Modules\Theme\Store::form( 'parts/section/part.json', (string) json_encode( $wildPart ) ), 'parts/section/looks/section-wrap.wild.css' => ".section-wrap--look-wild { outline: 1px solid; }\n" ] );
$liveLooks = (string) file_get_contents( $sitePrivate. '/data/theme/live/looks.php' );
$token = \Nino\Preview::issue( $site, Theme::KIND, Theme::PERM, [ 'files' => $wildFiles ], '', 5 );
ninoVisit( $site, '/?'. \Nino\Preview::QUERY. '='. $token );
$drawnLooks = \Nino\Components::looks( $site, 'section-wrap' );
check( 'a request that holds a draft has the looks of the draft: the look it adds is there with its label, and it is the standard look of the component', ( $drawnLooks['looks']['wild'] ?? null ) === $words( 'Wild', 'Wild' ) && $drawnLooks['standard'] === 'wild' && array_key_exists( 'band', $drawnLooks['looks'] ) === true );
check( 'a request that holds a draft has the grounds of the draft: the ground the look names, and none for the look of the theme that names none', ( $drawnLooks['grounds'] ?? null ) === [ 'wild' => 'alt' ] );
check( 'and the draft wrote nothing: live/looks.php is as it was, to the byte', (string) file_get_contents( $sitePrivate. '/data/theme/live/looks.php' ) === $liveLooks );
ninoVisit( $site, '/' );
$plainLooks = \Nino\Components::looks( $site, 'section-wrap' );
check( 'the next request that holds none has the looks of live/looks.php: the draft\'s look is not among them and the standard look is the one of the theme', array_key_exists( 'wild', $plainLooks['looks'] ) === false && $plainLooks['standard'] === 'band' );

// A draft that is the theme Nino with its blocks: the check of its blocks asks the register of the components for looks, and that asks the hook of the looks while the draft is held
$nino = \Nino\Modules\Theme\Store::readDir( $site, dirname( __DIR__ ). '/install/data/theme/start' );
// A draft is json, which carries text: the picture of the theme (a binary file) is no part of it - the screen of the Theme-Lab sends the text files that differ from the working theme and never a picture - and a draft that held it is not issued
$picture = array_filter( $nino['files'], static fn( string $bytes ): bool => json_encode( $bytes ) === false );
check( 'the theme Nino has one file that is no text, its picture, and a draft that holds it is not issued', array_keys( $picture ) === [ 'preview.webp' ] && \Nino\Preview::issue( $site, Theme::KIND, Theme::PERM, [ 'files' => $nino['files'] ], '', 5 ) === '' );
$nino['files'] = array_diff_key( $nino['files'], $picture );
$ninoToken = \Nino\Preview::issue( $site, Theme::KIND, Theme::PERM, [ 'files' => $nino['files'] ], '', 5 );
check( 'and the draft of its text files is issued', preg_match( \Nino\Preview::TOKEN, $ninoToken ) === 1 );
ninoVisit( $site, '/?'. \Nino\Preview::QUERY. '='. $ninoToken );
$ninoLooks = \Nino\Components::looks( $site, 'section-wrap' );
check( 'a draft with blocks answers a question of looks without a loop: the looks of the draft, those of the theme Nino, and not those of the theme that is built', $nino['problem'] === null && isset( $nino['files']['blocks/hero-band/block.json'] ) === true && array_key_exists( 'band', $ninoLooks['looks'] ) === true && array_key_exists( 'wild', $ninoLooks['looks'] ) === false
	&& array_key_exists( 'bar', \Nino\Components::looks( $site, 'header-wrap' )['looks'] ) === true );
ninoVisit( $site, '/' );

$badToken = \Nino\Preview::issue( $site, Theme::KIND, Theme::PERM, [ 'files' => [ 'notes.md' => 'a note' ] ], '', 5 );
ninoVisit( $site, '/?'. \Nino\Preview::QUERY. '='. $badToken );
check( 'a draft that is no theme has the looks of live/looks.php', \Nino\Components::looks( $site, 'section-wrap' ) === $plainLooks );
ninoVisit( $site, '/' );

// A draft of a caller with its own kind and right: the caller says them once, and a request that holds its token has the draft - the stylesheet and the looks - as for the panel of this feature
check( 'a kind that is no kind and a right that is none are not taken, a kind and a right are', Theme::draftFor( $site, 'Not A Kind', '/_admin/probe/lab' ) === false && Theme::draftFor( $site, 'probe-lab', '' ) === false && Theme::draftFor( $site, 'probe-lab', '/_admin/probe/lab' ) === true && Theme::draftFor( $site, 'probe-lab', '/_admin/probe/lab' ) === true );
ninoUser( $site, 'lab@example.com', [ '/_admin/probe/lab' ] );
$labToken = \Nino\Preview::issue( $site, 'probe-lab', '/_admin/probe/lab', [ 'files' => $wildFiles ], '', 5 );
ninoVisit( $site, '/?'. \Nino\Preview::QUERY. '='. $labToken );
$labLooks = \Nino\Components::looks( $site, 'section-wrap' );
$labDrawn = (string) \Nino\Modules\Assets::doShortcode( $site, [ '/.cache/style.css' ] );
check( 'the account that holds the right of the caller has the draft of the caller: the style element with the draft in it and the looks of the draft', str_contains( $labDrawn, '<style data-nino-theme-preview>' ) === true && str_contains( $labDrawn, 'section-wrap--look-wild' ) === true && $labLooks['standard'] === 'wild' && array_key_exists( 'wild', $labLooks['looks'] ) === true );
ninoVisit( $site, '/' );
check( 'the next request that asks for none has the link and the looks of the theme', str_contains( (string) \Nino\Modules\Assets::doShortcode( $site, [ '/.cache/style.css' ] ), '<link rel="stylesheet"' ) === true && \Nino\Components::looks( $site, 'section-wrap' ) === $plainLooks );
ninoUser( $site, 'maker@example.com', [ Theme::PERM ] );
ninoVisit( $site, '/?'. \Nino\Preview::QUERY. '='. $labToken );
check( 'an account with the right of the panel and not the right of the caller has not the draft of the caller', str_contains( (string) \Nino\Modules\Assets::doShortcode( $site, [ '/.cache/style.css' ] ), '<link rel="stylesheet"' ) === true && array_key_exists( 'wild', \Nino\Components::looks( $site, 'section-wrap' )['looks'] ) === false );
ninoVisit( $site, '/' );

// The panel: its own action builds where the stamp is stale, and says the folder as it is
$stale();
$seen = $outputs( $sitePrivate );
[ $status, $open ] = ninoCall( $site, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );
$open = json_decode( (string) json_encode( $open ), true );
check( 'the panel opens the theme and the report of its build: the action built what the stamp asked for first, and the report is of the folder as it is', $status === 200 && $open['theme']['key'] === 'probe-one' && $open['theme']['name'] === 'Probe probe-one' && $open['theme']['version'] === '1.0.0'
	&& $open['theme']['source'] === null && $open['report']['problem'] === null && Theme::report( $site )['stamp'] === Theme::stamp( $site ) && $outputs( $sitePrivate ) !== $seen && $open['report']['built'] > 0 );

// Resting parts, values left out, a part without a group, a path no part of a theme names - the name of which is no text - and a stylesheet changed by hand
$changed = themeFiles( 'probe-one' );
$changed['parts/section/part.json'] = $json( [ 'contract' => 'basis@^9.0', 'tokens' => [] ] );
$changed['parts/probe/part.json'] = $json( [ 'contract' => 'probe@^1.0', 'tokens' => [ 'probe-box.gap' => '120%', 'probe-box.nothing' => '1px' ] ] );
$changed['parts/cards/part.json'] = $json( [ 'contract' => 'cards@^1.0', 'tokens' => [] ] );
$changed['theme.json'] = $json( [ 'key' => 'probe-one', 'version' => '1.0.0', 'name' => $words( 'Probe eins', 'Probe one' ), 'description' => $words( 'Ein Theme zum Prüfen.', 'A theme to test.' ), 'brand' => [ 'mode' => 'sideways' ], 'source' => [ 'theme' => 'nino', 'name' => $words( 'Nino', 'Nino' ), 'version' => '1.0.0' ] ] );
$changed = themeForm( $changed );
unset( $changed['parts/probe/part.css'], $changed['parts/probe/looks/probe-box.calm.css'], $changed['parts/section/looks/section-wrap.band.css'] );
$changed['parts/probe/part.json'] = themeForm( [ 'parts/probe/part.json' => $json( [ 'contract' => 'probe@^1.0', 'tokens' => [ 'probe-box.gap' => '120%', 'probe-box.nothing' => '1px' ] ] ) ] )['parts/probe/part.json'];
$set = Theme::write( $site, array_diff_key( $changed, [ 'parts/section/looks/section-wrap.band.css' => 1 ] ) + [ 'parts/section/looks/section-wrap.band.css' => null, 'parts/probe/part.css' => null, 'parts/probe/looks/probe-box.calm.css' => null ], Theme::stamp( $site ) );
file_put_contents( $siteCurrent. "/\xff\xfe.txt", 'a name that is no text' );
file_put_contents( $sitePrivate. '/assets/theme.css', "/* changed by hand */\n" );
$stale();
[ $status, $open ] = ninoCall( $site, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );
$encoded = json_encode( $open );
$open = (array) json_decode( (string) $encoded, true );
check( 'what the build left out is in the answer of the panel, as text it can set: the part that rests with what it asks for and what there is, the value the token does not take and the token there is none of, the part without a group, the path that is no text, the brand and the stylesheet changed by hand',
	$status === 200 && $encoded !== false && ( $open['report']['resting'][0]['part'] ?? '' ) === 'section' && $open['report']['resting'][0]['why'] === 'version' && $open['report']['resting'][0]['contract'] === 'basis@^9.0' && $open['report']['resting'][0]['have'] === $basisVersion
	&& array_column( $open['report']['dropped'], 'why', 'token' ) === [ 'probe-box.nothing' => 'token' ] && $open['report']['absent'] === [ 'cards' ] && $open['report']['brand'] === 'mode' && $open['report']['foreign'] === true && count( $open['report']['skipped'] ) === 1 && $open['report']['more']['skipped'] === 1
	&& mb_check_encoding( (string) $open['report']['skipped'][0], 'UTF-8' ) === true && $open['theme']['name'] === 'Probe eins' && $open['theme']['source']['key'] === 'nino' && $open['report']['problem'] === null );

// The folder is no theme: the panel names the file, and the theme it shows is the one that is built
file_put_contents( $siteCurrent. '/theme.json', '{ "key": "probe-one", "version": "one" }' );
$stale();
$sheetBefore = md5_file( $sitePrivate. '/assets/theme.css' );
[ $status, $open ] = ninoCall( $site, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );
$open = json_decode( (string) json_encode( $open ), true );
check( 'a folder that is no theme: the panel names theme.json and says why, the website keeps the output of the last good build', $status === 200 && $open['report']['problem']['path'] === 'theme.json' && $open['report']['problem']['code'] === 'file-version' && $open['report']['problem']['own'] === false && $open['report']['built'] > 0
	&& $open['theme']['key'] === 'probe-one' && md5_file( $sitePrivate. '/assets/theme.css' ) === $sheetBefore );

check( 'the theme the panel names is the one the website shows: the name and the version of the last good build - not the version the refused theme.json says - and the problem is the one it shows', $open['theme']['name'] === 'Probe eins' && $open['theme']['version'] === '1.0.0' && $open['theme']['source']['key'] === 'nino' && $open['report']['problem']['path'] === 'theme.json' );

// A theme.json changed by hand in its name and a part that makes the folder no theme: the build is refused, and the panel still names the theme of the build
$handJson = (array) json_decode( (string) file_get_contents( $siteCurrent. '/theme.json' ), true );
file_put_contents( $siteCurrent. '/theme.json', \Nino\Modules\Theme\Store::form( 'theme.json', (string) json_encode( [ 'key' => 'probe-one', 'version' => '1.0.0', 'name' => 'Renamed by hand', 'description' => 'By hand.' ] ) ) );
file_put_contents( $siteCurrent. '/parts/section/part.css', ".section-wrap { --brand-line: red; }\n" );
touch( $siteCurrent. '/parts/section/part.css', time() + 60 );
clearstatcache();
[ $status, $open ] = ninoCall( $site, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );
$open = json_decode( (string) json_encode( $open ), true );
check( 'a name changed by hand and a part that is refused: the panel names the theme of the build and not the disk, with no description of the disk, and shows the problem of the refusal', $status === 200 && $open['theme']['name'] === 'Probe eins' && $open['theme']['description'] === '' && $open['report']['problem'] !== null && $open['report']['problem']['path'] !== '' );
file_put_contents( $siteCurrent. '/theme.json', "{ \"key\": \"probe-one\", \"version\": \"one\" }" );
file_put_contents( $siteCurrent. '/parts/section/part.css', ".section-wrap { border-top: var(--page-line) solid var(--brand-line); }\n" );
touch( $siteCurrent. '/parts/section/part.css', time() + 61 );
clearstatcache();
$stale();
ninoCall( $site, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );

$looksKept = \Nino\Components::looks( $site, 'section-wrap' );
// The theme.json is taken away by hand: the website keeps what the last build gave it - the sheet in the bundle, the looks - and the panel names the file
unlink( $siteCurrent. '/theme.json' );
$stale();
$sheetBefore = md5_file( $sitePrivate. '/assets/theme.css' );
themeRestart( $site );
[ $status, $open ] = ninoCall( $site, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );
$open = json_decode( (string) json_encode( $open ), true );
check( 'the theme.json is gone: the project is still a theme website for the website - the sheet is in the bundle, the looks are the theme\'s, the output is the one of the last build - and the panel names theme.json and shows the theme of that build',
	Theme::isTheme( $site ) === false && Theme::working( $site ) === true && in_array( Theme::SHEET, \Nino\Html::getAssets( $site, '/.cache/style.css' ), true ) === true && \Nino\Components::looks( $site, 'section-wrap' ) === $looksKept
	&& md5_file( $sitePrivate. '/assets/theme.css' ) === $sheetBefore && $status === 200 && $open['report']['problem']['path'] === 'theme.json' && $open['theme']['key'] === 'probe-one' && ninoWarnings() === [] );

// No build yet: the panel reads theme.json from the disk
$first = ninoSandbox( 'theme-first' );
$firstCurrent = ninoSandboxDir( $first ). '/private/data/theme/current';
mkdir( $firstCurrent, 0777, true );
file_put_contents( $firstCurrent. '/theme.json', '{ "key": "first-one", "version": "one", "name": "First" }' );

foreach( [ 'basis', 'design', 'theme' ] as $key )
	\Nino\Features::activate( $first, $key );

themeRestart( $first );
ninoUser( $first, 'maker@example.com', [ Theme::PERM ] );
[ $status, $open ] = ninoCall( $first, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );
$open = json_decode( (string) json_encode( $open ), true );
check( 'where there is no build yet the panel names the theme.json of the disk, and the problem that refused it', $status === 200 && $open['theme']['key'] === 'first-one' && $open['theme']['name'] === 'First' && $open['theme']['version'] === 'one' && $open['report']['built'] === null && $open['report']['problem']['path'] === 'theme.json' );

// A project that is no theme website: the panel says so and has nothing else
$none = ninoSandbox( 'theme-none' );
\Nino\Features::activate( $none, 'theme' );
ninoUser( $none, 'maker@example.com', [ Theme::PERM ] );
[ $status, $open ] = ninoCall( $none, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );
check( 'where there is no working theme the answer has none and no report, offers no conversion where the project has no page, and says what the maintenance mode is', $status === 200 && $open === [ 'theme' => null, 'report' => null, 'convert' => null, 'mode' => [ 'on' => false, 'may' => false, 'design' => false ] ] && is_dir( ninoSandboxDir( $none ). '/private/data/theme/live' ) === false );
ninoUser( $none, 'nobody@example.com', [] );
[ $status ] = ninoCall( $none, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );
check( 'an account without the right is refused', $status === 403 );
check( 'none of it was a warning', ninoWarnings() === [] );


// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nM. The output of the working theme: the brand reaches the stylesheet of Design, a missing file is made, a folder that was taken away is said, the words of the panel\n";

$brandFiles = static function( array $files, array $brand ) use ( $json ): array {

	$theme = (array) json_decode( $files['theme.json'], true );
	$theme['brand'] = $brand;
	$files['theme.json'] = \Nino\Modules\Theme\Store::form( 'theme.json', (string) json_encode( $theme ) );

	return $files;
};

$site = ninoSandbox( 'theme-output' );
$siteDir = ninoSandboxDir( $site );
$sitePrivate = $siteDir. '/private';
$siteCurrent = $sitePrivate. '/data/theme/current';
$brandFile = $sitePrivate. '/assets/brand.css';

foreach( [ 'basis', 'design', 'probe', 'theme' ] as $key )
	\Nino\Features::activate( $site, $key );

themeRestart( $site );
ninoWarnings();
$set = themePut( $site, $brandFiles( themeFiles( 'probe-one' ), [ 'color-1' => '#9a4b1d', 'mode' => 'dark' ] ) );
check( 'a theme is put into a project that was no theme website: the first build has Design build its stylesheet of the brand, with the suggestion of the theme although the hook of the website was not there when the build began', $set['problem'] === null
	&& is_file( $brandFile ) === true && str_contains( (string) file_get_contents( $brandFile ), '#9a4b1d' ) === true );

themeRestart( $site );
ninoUser( $site, 'maker@example.com', [ Theme::PERM ] );
$brandMtime = filemtime( $brandFile );
ninoVisit( $site, '/_admin' );
check( 'a request of the workbench that has nothing to build leaves the stylesheet of the brand alone', filemtime( $brandFile ) === $brandMtime && md5_file( $brandFile ) === md5( (string) file_get_contents( $brandFile ) ) );

$set = Theme::write( $site, $brandFiles( themeFiles( 'probe-one' ), [ 'color-1' => '#112233', 'mode' => 'dark' ] ), Theme::stamp( $site ) );
$css = (string) file_get_contents( $brandFile );
check( 'the brand of theme.json is written: the stylesheet of the brand has the new colour at once, and not the old one', $set['problem'] === null && str_contains( $css, '#112233' ) === true && str_contains( $css, '#9a4b1d' ) === false );

$theme = (array) json_decode( (string) file_get_contents( $siteCurrent. '/theme.json' ), true );
$theme['brand']['color-1'] = '#223344';
file_put_contents( $siteCurrent. '/theme.json', \Nino\Modules\Theme\Store::form( 'theme.json', (string) json_encode( $theme ) ) );
touch( $siteCurrent. '/theme.json', time() + 20 );
clearstatcache();
ninoVisit( $site, '/' );
check( 'the brand of theme.json was changed by hand: a visitor\'s request does not have Design build', str_contains( (string) file_get_contents( $brandFile ), '#223344' ) === false );
ninoVisit( $site, '/_admin' );
check( 'and the next request of the workbench does', str_contains( (string) file_get_contents( $brandFile ), '#223344' ) === true && ninoWarnings() === [] );

// The output is three files; a visitor builds only where the stylesheet is not there, and the next request of the workbench makes the others
$looksFile = $sitePrivate. '/data/theme/live/looks.php';
$reportFile = $sitePrivate. '/data/theme/live/report.php';
$sheetFile = $sitePrivate. '/assets/theme.css';
$partCss = $siteCurrent. '/parts/probe/part.css';
unlink( $looksFile );
file_put_contents( $partCss, (string) file_get_contents( $partCss ). ".probe-box { margin: 3px; }\n" );
touch( $partCss, time() + 30 );
clearstatcache();
$sheetBytes = (string) file_get_contents( $sheetFile );
$reportStamp = Theme::report( $site )['stamp'];
ninoVisit( $site, '/legal' );
clearstatcache();
check( 'the looks are gone and a part was changed by hand: the request of a visitor writes nothing - no looks.php, the stylesheet as it was, the report of the stamp it had', is_file( $looksFile ) === false && (string) file_get_contents( $sheetFile ) === $sheetBytes
	&& Theme::report( $site )['stamp'] === $reportStamp && Theme::stamp( $site ) !== $reportStamp );
unlink( $reportFile );
ninoVisit( $site, '/legal' );
check( 'the report is gone as well: the request of a visitor makes neither', is_file( $reportFile ) === false && is_file( $looksFile ) === false && (string) file_get_contents( $sheetFile ) === $sheetBytes );
ninoVisit( $site, '/_admin' );
clearstatcache();
check( 'the request of the workbench by an account builds: looks.php and the report are there, the report is of the folder as it is, and the change by hand is in the stylesheet', is_file( $looksFile ) === true && is_file( $reportFile ) === true && Theme::report( $site )['stamp'] === Theme::stamp( $site )
	&& str_contains( (string) file_get_contents( $sheetFile ), 'margin: 3px' ) === true && Theme::report( $site )['problem'] === null );
$seen = [ md5_file( $looksFile ), md5_file( $reportFile ), md5_file( $sheetFile ) ];
ninoVisit( $site, '/legal' );
check( 'the next request of a visitor finds all three and writes nothing', $seen === [ md5_file( $looksFile ), md5_file( $reportFile ), md5_file( $sheetFile ) ] );
unlink( $looksFile );
ninoVisit( $site, '/_admin' );
check( 'a request of the workbench makes a missing looks.php', is_file( $looksFile ) === true );
unlink( $looksFile );
[ $status, $open ] = ninoCall( $site, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );
check( 'and so does the panel when it opens', $status === 200 && is_file( $looksFile ) === true && isset( \Nino\Components::looks( $site, 'section-wrap' )['looks'] ) === true );
check( 'none of it was a warning', ninoWarnings() === [] );

// The stylesheet is later than it was, whatever the clock of the disk says
$changed = themeFiles( 'probe-one' );
$changed = $brandFiles( $changed, [ 'color-1' => '#223344', 'mode' => 'dark' ] );
$changed['parts/probe/part.css'] = ".probe-box { padding: 5px; }\n";
touch( $sheetFile, time() + 500 );
clearstatcache();
$pushed = filemtime( $sheetFile );
$set = Theme::write( $site, $changed, Theme::stamp( $site ) );
clearstatcache();
check( 'a stylesheet whose time is ahead of the clock is given a later time by the build that replaces it, so that the bundle of the site is rebuilt', $set['problem'] === null && str_contains( (string) file_get_contents( $sheetFile ), 'padding: 5px' ) === true && filemtime( $sheetFile ) > $pushed );

// A write does not go through a link
$outside = sys_get_temp_dir(). '/nino-theme-outside-'. bin2hex( random_bytes( 4 ) );
mkdir( $outside );
symlink( $outside, $siteCurrent. '/parts/cards' );
$withCards = Theme::current( $site )['files'];
$set = Theme::write( $site, [ 'parts/cards/part.json' => $json( [ 'contract' => 'cards@^1.0', 'tokens' => [] ] ) ], Theme::stamp( $site ) );
check( 'a file below a folder that is a link is refused as a path, and nothing is written through the link', ( $set['problem']['code'] ?? '' ) === 'path' && scandir( $outside ) === [ '.', '..' ] );
unlink( $siteCurrent. '/parts/cards' );
rmdir( $outside );

// A map with nothing in it is a map
$form = \Nino\Modules\Theme\Store::form( 'parts/section/part.json', '{"contract":"basis@^1.0","tokens":{},"standard":{},"looks":{"section-wrap":{}}}' );
$theme = \Nino\Modules\Theme\Store::form( 'theme.json', '{"key":"probe","version":"1.0.0","name":"P","description":"D","brand":{}}' );
check( 'the form of a file keeps an empty map a map: tokens, standard, looks and brand are objects, not lists', str_contains( $form, '"tokens": {}' ) === true && str_contains( $form, '"standard": {}' ) === true && str_contains( $form, '"section-wrap": {}' ) === true && str_contains( $theme, '"brand": {}' ) === true );

// The standard look is the one a theme names, and none where it names none
$asked = [ 'name' => 'section-wrap', 'looks' => [ 'regular' ], 'standard' => 'card', 'labels' => [] ];
$partFile = (array) json_decode( (string) file_get_contents( $siteCurrent. '/parts/section/part.json' ), true );
$withStandard = Theme::looks( $site, $asked )['standard'];
unset( $partFile['standard'] );
$set = Theme::write( $site, [ 'parts/section/part.json' => $json( $partFile ) ], Theme::stamp( $site ) );
check( 'a theme that adds a look and names no standard leaves the standard that was chosen before it; one that names a standard sets it', $withStandard === 'band' && $set['problem'] === null && Theme::looks( $site, $asked )['standard'] === 'card'
	&& array_key_exists( 'band', Theme::looks( $site, $asked )['labels'] ) === true && Theme::looks( $site, [ 'name' => 'probe-box' ] + $asked )['standard'] === 'soft' && array_key_exists( 'standard', ( include $looksFile )['section-wrap'] ) === false );

// A look that names a ground: the compiler writes it to looks.php, the hook answers it before what an earlier callback gave, and a look that names none has none
$bandPart = $partFile;
$bandPart['looks']['section-wrap']['band']['ground'] = 'alt';
$bandPart['looks']['section-wrap']['plain'] = [ 'label' => $words( 'Plain', 'Plain' ) ];
$set = Theme::write( $site, [ 'parts/section/part.json' => $json( $bandPart ) ], Theme::stamp( $site ) );
$groundLooks = ( include $looksFile )['section-wrap'] ?? [];
$groundAsked = Theme::looks( $site, [ 'grounds' => [ 'band' => 'dark', 'other' => 'tint' ] ] + $asked );
check( 'a look that names a ground has it in looks.php beside its label, and a look that names none has no word there', $set['problem'] === null && ( $groundLooks['grounds'] ?? null ) === [ 'band' => 'alt' ] && array_key_exists( 'plain', $groundLooks['looks'] ) === true );
check( 'the answer of the hook has the grounds of the theme before those an earlier callback gave, and keeps the others; the kernel gets the ground of the look in the end', ( $groundAsked['grounds'] ?? null ) === [ 'band' => 'alt', 'other' => 'tint' ] && Theme::looks( $site, $asked )['grounds'] === [ 'band' => 'alt' ]
	&& \Nino\Components::looks( $site, 'section-wrap' )['grounds'] === [ 'band' => 'alt' ] && Theme::looks( $site, [ 'name' => 'probe-box' ] + $asked )['grounds'] === [] );
check( 'the form of the file puts the ground of a look between its label and its source, and the file the build wrote has it', array_keys( (array) json_decode( \Nino\Modules\Theme\Store::form( 'parts/section/part.json', $json( [ 'contract' => 'basis@^1.0', 'looks' => [ 'section-wrap' => [ 'x' => [ 'source' => [ 'theme' => 'a' ], 'ground' => 'alt', 'label' => 'X' ] ] ] ] ) ), true )['looks']['section-wrap']['x'] ) === [ 'label', 'ground', 'source' ]
	&& array_keys( (array) json_decode( (string) file_get_contents( $siteCurrent. '/parts/section/part.json' ), true )['looks']['section-wrap']['band'] ) === [ 'label', 'ground' ] );
check( 'the form of the file puts the directions of a look after its ground and before its tokens and its source, and keeps the words in the order they have', array_keys( (array) json_decode( \Nino\Modules\Theme\Store::form( 'parts/section/part.json', $json( [ 'contract' => 'basis@^1.0', 'looks' => [ 'section-wrap' => [ 'x' => [ 'source' => [ 'theme' => 'a' ], 'tokens' => [ 'section-wrap.space' => '1rem' ], 'directions' => [ 'soft', 'modern' ], 'ground' => 'alt', 'label' => 'X' ] ] ] ] ) ), true )['looks']['section-wrap']['x'] ) === [ 'label', 'ground', 'directions', 'tokens', 'source' ]
	&& ( (array) json_decode( \Nino\Modules\Theme\Store::form( 'parts/section/part.json', $json( [ 'contract' => 'basis@^1.0', 'looks' => [ 'section-wrap' => [ 'x' => [ 'directions' => [ 'soft', 'modern' ], 'label' => 'X' ] ] ] ] ) ), true )['looks']['section-wrap']['x']['directions'] ?? null ) === [ 'soft', 'modern' ] );
check( 'the form of the file puts the tokens of a look between its ground and its source, each map by name; a look with no tokens, or an empty map, has the keys it had', array_keys( (array) json_decode( \Nino\Modules\Theme\Store::form( 'parts/section/part.json', $json( [ 'contract' => 'basis@^1.0', 'looks' => [ 'section-wrap' => [ 'x' => [ 'source' => [ 'theme' => 'a' ], 'tokens' => [ 'section-wrap.space' => '1rem', 'section-wrap.line' => '1px' ], 'ground' => 'alt', 'label' => 'X' ] ] ] ] ) ), true )['looks']['section-wrap']['x'] ) === [ 'label', 'ground', 'tokens', 'source' ]
	&& array_keys( (array) json_decode( \Nino\Modules\Theme\Store::form( 'parts/section/part.json', $json( [ 'contract' => 'basis@^1.0', 'looks' => [ 'section-wrap' => [ 'x' => [ 'tokens' => [ 'b.b' => '1', 'a.a' => '2' ], 'label' => 'X' ] ] ] ] ) ), true )['looks']['section-wrap']['x']['tokens'] ) === [ 'a.a', 'b.b' ]
	&& array_keys( (array) json_decode( \Nino\Modules\Theme\Store::form( 'parts/section/part.json', $json( [ 'contract' => 'basis@^1.0', 'looks' => [ 'section-wrap' => [ 'x' => [ 'tokens' => [], 'source' => [ 'theme' => 'a' ], 'label' => 'X' ] ] ] ] ) ), true )['looks']['section-wrap']['x'] ) === [ 'label', 'source' ] );
$set = Theme::write( $site, [ 'parts/section/part.json' => $json( $partFile ) ], Theme::stamp( $site ) );
check( 'a part that names no ground leaves no grounds in looks.php and in the answer', $set['problem'] === null && array_key_exists( 'grounds', ( include $looksFile )['section-wrap'] ) === false && Theme::looks( $site, $asked )['grounds'] === [] );

// A report that prints says nothing to the page
file_put_contents( $reportFile, '<?php echo "noise"; return '. var_export( Theme::report( $site ), true ). ';' );
ob_start();
$read = Theme::report( $site );
$said = ob_get_clean();
check( 'a report.php that prints is read and prints nothing', $said === '' && ( $read['stamp'] ?? '' ) !== '' );
ninoVisit( $site, '/_admin' );
ninoWarnings();

// The folder is taken away after a good build: the output stays, and the report and the panel say so
$away = $sitePrivate. '/data/theme/current-away';
$sheetBytes = (string) file_get_contents( $sheetFile );
rename( $siteCurrent, $away );
ninoVisit( $site, '/_admin' );
$report = Theme::report( $site );
check( 'the folder of the working theme is taken away: the report says so with the build that is live, and the output is as it was', in_array( $report['problem']['code'] ?? '', [ 'empty', 'unreadable' ], true ) === true && ( $report['built']['at'] ?? 0 ) > 0
	&& (string) file_get_contents( $sheetFile ) === $sheetBytes && is_file( $looksFile ) === true && Theme::working( $site ) === true );
$locale = static function( string $name ) use ( &$site ): void {
	\Nino\Runtime::setSessionValue( $site, './admin/locale', $name );
};
$locale( 'de_DE' );
[ $status, $open ] = ninoCall( $site, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );
$open = json_decode( (string) json_encode( $open ), true );
check( 'the panel names the problem, with the words of the panel for it, and shows the theme of the build that is live', $status === 200 && $open['theme']['key'] === 'probe-one' && $open['report']['problem']['own'] === true && $open['report']['problem']['message'] === '' && in_array( $open['report']['problem']['code'], [ 'empty', 'unreadable' ], true ) === true );
$asked = (string) file_get_contents( __DIR__. '/../text/de_DE.php' );
check( 'the panel has a sentence of its own for it in German and in English', str_contains( $asked, '[[/_admin/theme/why/'. $open['report']['problem']['code']. ']]' ) === true && str_contains( (string) file_get_contents( __DIR__. '/../text/en_US.php' ), '[[/_admin/theme/why/'. $open['report']['problem']['code']. ']]' ) === true );
rename( $away, $siteCurrent );
touch( $siteCurrent. '/theme.json', time() + 30 );
clearstatcache();
ninoVisit( $site, '/_admin' );
check( 'the folder is back: the next request of the workbench builds, and the report holds no problem', Theme::report( $site )['problem'] === null && Theme::report( $site )['stamp'] === Theme::stamp( $site ) );
check( 'none of it was a warning', ninoWarnings() === [] );


// The brand is the one of the output the visitors see, whatever the folder holds at the moment
$goodBrand = (string) file_get_contents( $brandFile );
$theme223 = '#223344';
$away = $sitePrivate. '/data/theme/current-away';
rename( $siteCurrent, $away );
\Nino\Modules\Design::build( $site );
check( 'a build of Design while the folder of the theme is gone - a save of the Design panel - keeps the brand of the theme in brand.css: the suggestion is the one of the last good build', Theme::brand( $site )['color-1'] === $theme223 && (string) file_get_contents( $brandFile ) === $goodBrand );
rename( $away, $siteCurrent );
file_put_contents( $siteCurrent. '/theme.json', '{ "key": "probe-one", "version": "one" }' );
\Nino\Modules\Design::build( $site );
check( 'and while its theme.json is broken', (string) file_get_contents( $brandFile ) === $goodBrand );
$changedFiles = $brandFiles( themeFiles( 'probe-one' ), [ 'color-1' => '#223344', 'mode' => 'dark' ] );
\Nino\Filesystem::putFileContent( $site, \Nino\Modules\Design::VALUES, [ 'text' => 'large' ] );
\Nino\Modules\Design::build( $site );
file_put_contents( $siteCurrent. '/theme.json', $changedFiles['theme.json'] );
touch( $siteCurrent. '/theme.json', time() + 60 );
clearstatcache();
ninoVisit( $site, '/_admin' );
check( 'the folder is as it was: the build that follows leaves brand.css with the theme\'s colour, and the values of the project stay', str_contains( (string) file_get_contents( $brandFile ), $theme223 ) === true && str_contains( (string) file_get_contents( $brandFile ), '--brand-scale-text' ) === true && Theme::report( $site )['problem'] === null );
\Nino\Filesystem::putFileContent( $site, \Nino\Modules\Design::VALUES, [] );
\Nino\Modules\Design::build( $site );

// Design that cannot build is asked afresh by the next check of the workbench
unlink( $brandFile );
mkdir( $brandFile );
$set = Theme::write( $site, $brandFiles( themeFiles( 'probe-one' ), [ 'color-1' => '#445566', 'mode' => 'dark' ] ), Theme::stamp( $site ) );
check( 'a brand that Design could not build is said in the report: handed is false, and the theme is built', $set['problem'] === null && ( Theme::report( $site )['handed'] ?? null ) === false && Theme::report( $site )['stamp'] === Theme::stamp( $site ) );
ninoVisit( $site, '/legal' );
check( 'a request of a visitor does not ask Design', is_dir( $brandFile ) === true && ( Theme::report( $site )['handed'] ?? null ) === false );
rmdir( $brandFile );
ninoVisit( $site, '/_admin' );
check( 'the next request of the workbench asks Design, which builds the brand of the theme, and the report says it was handed', is_file( $brandFile ) === true && str_contains( (string) file_get_contents( $brandFile ), '#445566' ) === true && ( Theme::report( $site )['handed'] ?? null ) === true );
$seen = md5_file( $brandFile );
$mtime = filemtime( $brandFile );
ninoVisit( $site, '/_admin' );
check( 'and the one after it asks nothing', filemtime( $brandFile ) === $mtime && md5_file( $brandFile ) === $seen );
check( 'none of it was a warning', ninoWarnings() === [] );

// The words of the panel: the sentence of the kernel is English, and is said in an English panel only
file_put_contents( $siteCurrent. '/theme.json', '{ "key": "probe-one", "version": "one" }' );
touch( $siteCurrent. '/theme.json', time() + 40 );
clearstatcache();
$locale( 'de_DE' );
[ , $open ] = ninoCall( $site, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );
$german = json_decode( (string) json_encode( $open ), true )['report']['problem'];
$locale( 'en_US' );
[ , $open ] = ninoCall( $site, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );
$english = json_decode( (string) json_encode( $open ), true )['report']['problem'];
check( 'a problem the kernel names is said with its file and its code in a German panel, and with the English sentence of the log in an English one', $german['path'] === 'theme.json' && $german['code'] === 'file-version' && $german['own'] === false && $german['message'] === ''
	&& $english['message'] !== '' && $english['code'] === 'file-version' );
check( 'none of it was a warning', ninoWarnings() === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nN. A change of several files that stops midway\n";

/** The files of a theme put into a folder */
function themePlace( string $dir, array $files ): void {

	foreach( $files as $path => $bytes ) {
		is_dir( dirname( $dir. '/'. $path ) ) === true || mkdir( dirname( $dir. '/'. $path ), 0755, true );
		file_put_contents( $dir. '/'. $path, $bytes );
	}
}

/** The files of a theme as an own theme of the project: the folder of the key below own/ */
function themeOwn( string $private, string $key, array $files ): void {
	themePlace( $private. '/data/theme/own/'. $key, $files );
}

/** The themes of this section: A has no looks for the part of the fixture, so that B needs a folder there; B has a large stylesheet in the part section */
$halfTheme = static function( string $key, string $mark ): array {

	$files = themeFiles( $key, '1.0.0', $mark );

	if( $key === 'half-a' ) {

		$part = (array) json_decode( $files['parts/probe/part.json'], true );
		unset( $part['looks'], $files['parts/probe/looks/probe-box.calm.css'] );
		$files['parts/probe/part.json'] = Store::form( 'parts/probe/part.json', (string) json_encode( $part ) );
	}
	else
		$files['parts/section/part.css'] = ".section-wrap { /* ". str_repeat( 'x', 30000 ). " */ }\n";

	return $files;
};

$half = ninoSandbox( 'theme-half' );
$halfDir = ninoSandboxDir( $half );
$halfPrivate = $halfDir. '/private';
$halfCurrent = $halfPrivate. '/data/theme/current';
$halfSheet = $halfPrivate. '/assets/theme.css';
$halfMark = $halfPrivate. '/data/theme/unfinished.php';

foreach( [ 'basis', 'design', 'probe', 'theme' ] as $key )
	\Nino\Features::activate( $half, $key );

themeRestart( $half );
ninoWarnings();
ninoUser( $half, 'half@example.com', [ Theme::PERM ] );
$treeA = $halfTheme( 'half-a', 'A' );
$treeB = $halfTheme( 'half-b', 'B' );
themeOwn( $halfPrivate, 'half-a', $treeA );
themeOwn( $halfPrivate, 'half-b', $treeB );
$opened = static function() use ( &$half ): array {

	[ $status, $open ] = ninoCall( $half, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );

	return [ $status, json_decode( (string) json_encode( $open ), true ) ];
};
// The files of the folder as the theme they were taken from has them: an activation adds where the theme came from to its theme.json
$is = static fn( array $theme ): bool => array_diff_key( Store::read( $half )['files'], [ 'theme.json' => 1 ] ) === array_diff_key( $theme, [ 'theme.json' => 1 ] );
$files = static fn(): array => Store::read( $half )['files'];

check( 'a theme A is the working theme, built, and the mark is not there', themePut( $half, $treeA )['problem'] === null && Theme::report( $half )['theme']['key'] === 'half-a' && is_file( $halfMark ) === false && Store::unfinished( $half ) === false );

// A file where the theme to take needs a folder: found before the first file, nothing is changed
file_put_contents( $halfCurrent. '/parts/probe/looks', "a note of the project\n" );
$tree = themeTree( $halfCurrent );
$sheetBytes = (string) file_get_contents( $halfSheet );
$reportBytes = (string) file_get_contents( $halfPrivate. '/data/theme/live/report.php' );
$stamp = Theme::stamp( $half );
$refused = Theme::activate( $half, 'own', 'half-b', $stamp );
check( 'a file where the new theme needs a folder: the activation is refused as it was, with the code write and the file that cannot be written', $refused['problem'] === [ 'code' => 'write', 'path' => 'parts/probe/looks/probe-box.calm.css', 'params' => [] ] && $refused['written'] === [] && $refused['removed'] === [] );
check( 'and nothing is changed: the folder is byte-equal to what it was, the note is there, no mark is set, the output is the one it was, and the stamp is the same', themeTree( $halfCurrent ) === $tree && is_file( $halfMark ) === false && Store::unfinished( $half ) === false
	&& (string) file_get_contents( $halfSheet ) === $sheetBytes && (string) file_get_contents( $halfPrivate. '/data/theme/live/report.php' ) === $reportBytes && $refused['stamp'] === $stamp && Theme::stamp( $half ) === $stamp );
[ $status, $open ] = $opened();
check( 'the panel is quiet: theme A, no problem', $status === 200 && $open['theme']['key'] === 'half-a' && $open['report']['problem'] === null );
check( 'the same for a write of two files, one of them where a folder is', Theme::write( $half, [ 'theme.css' => ".a-note { color: blue; }\n", 'parts/probe/looks/probe-box.calm.css' => ".x {}\n" ], $stamp )['problem']['path'] === 'parts/probe/looks/probe-box.calm.css' && themeTree( $halfCurrent ) === $tree && Store::unfinished( $half ) === false );
unlink( $halfCurrent. '/parts/probe/looks' );

// A folder where the theme to take has a file
unlink( $halfCurrent. '/parts/section/part.css' );
mkdir( $halfCurrent. '/parts/section/part.css' );
file_put_contents( $halfCurrent. '/parts/section/part.css/note.txt', "a note\n" );
$tree = themeTree( $halfCurrent );
$refused = Theme::activate( $half, 'own', 'half-b', Theme::stamp( $half ) );
check( 'a folder where the new theme has a file: refused with the code write and the file, nothing is written, no mark is set', ( $refused['problem']['code'] ?? '' ) === 'write' && $refused['problem']['path'] === 'parts/section/part.css' && $refused['written'] === [] && themeTree( $halfCurrent ) === $tree && Store::unfinished( $half ) === false );
unlink( $halfCurrent. '/parts/section/part.css/note.txt' );
rmdir( $halfCurrent. '/parts/section/part.css' );
file_put_contents( $halfCurrent. '/parts/section/part.css', $treeA['parts/section/part.css'] );

// A folder the process may not write into: the process of the user nobody, since root ignores the rights of a folder
if( function_exists( 'pcntl_fork' ) === true && function_exists( 'posix_setuid' ) === true && is_array( posix_getpwnam( 'nobody' ) ) === true ) {

	$nobody = (array) posix_getpwnam( 'nobody' );
	$folders = [ $halfPrivate. '/data/theme', $halfPrivate. '/data/theme/current', $halfCurrent. '/parts', $halfCurrent. '/parts/section' ];

	foreach( $folders as $folder )
		@chown( $folder, (int) $nobody['uid'] );

	chmod( $halfCurrent. '/parts/section', 0555 );
	$tree = themeTree( $halfCurrent );
	[ $parent, $child ] = (array) stream_socket_pair( STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP );
	$pid = pcntl_fork();

	if( $pid === 0 ) {

		fclose( $parent );

		if( posix_getuid() === 0 ) {
			posix_setgid( (int) $nobody['gid'] );
			posix_setuid( (int) $nobody['uid'] );
		}

		$app = $half;
		fwrite( $child, json_encode( [ Store::write( $app, [ 'theme.css' => ".a-note { color: green; }\n", 'parts/section/part.css' => ".section-wrap { color: green; }\n" ] ), Store::write( $app, [ 'theme.css' => null, 'parts/section/part.css' => null ] ) ] ). "\n" );
		posix_kill( getmypid(), SIGKILL );
	}

	fclose( $child );
	$told = (array) json_decode( (string) fgets( $parent ), true );
	pcntl_waitpid( $pid, $status );
	fclose( $parent );
	chmod( $halfCurrent. '/parts/section', 0755 );
	check( 'a folder the process may not write into is found before the first file: refused with the code write and the file, nothing is written, no mark is set', ( $told[0]['problem']['code'] ?? '' ) === 'write' && $told[0]['problem']['path'] === 'parts/section/part.css' && ( $told[0]['written'] ?? [ 'none' ] ) === [] && themeTree( $halfCurrent ) === $tree && Store::unfinished( $half ) === false );
	check( 'and so is a file to be removed from it: refused with the code remove and the file, nothing is removed', ( $told[1]['problem']['code'] ?? '' ) === 'remove' && ( $told[1]['problem']['path'] ?? '' ) === 'parts/section/part.css' && ( $told[1]['removed'] ?? [ 'none' ] ) === [] && themeTree( $halfCurrent ) === $tree );
}
else
	check( 'the process of the user nobody needs pcntl, posix and that user', false );

// A change that stops after some files, in a process of its own that has its limit for the size of a file: the file that is too large is the second it writes
$limit = static function( bool $kill, \Closure $change ) use ( $half ): array {

	[ $parent, $child ] = (array) stream_socket_pair( STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP );
	$pid = pcntl_fork();

	if( $pid === 0 ) {

		fclose( $parent );
		pcntl_async_signals( true );

		// The kill is the parent's: the child says where it is and waits to be killed. Without a kill the signal is ignored and the write that is too large fails
		pcntl_signal( SIGXFSZ, $kill === true ? static function() use ( $child ): void {
			fwrite( $child, "stopped\n" );
			fgets( $child );
		} : SIG_IGN );
		posix_setrlimit( POSIX_RLIMIT_FSIZE, 20000, 20000 );

		$app = $half;
		$answer = $change( $app );
		posix_setrlimit( POSIX_RLIMIT_FSIZE, POSIX_RLIMIT_INFINITY, POSIX_RLIMIT_INFINITY );
		fwrite( $child, json_encode( [ 'answer' => $answer, 'folder' => Theme::stamp( $app ) ] ). "\n" );
		posix_kill( getmypid(), SIGKILL );
	}

	fclose( $child );
	$said = (string) fgets( $parent );

	if( $kill === true )
		posix_kill( $pid, SIGKILL );

	pcntl_waitpid( $pid, $status );
	fclose( $parent );

	return [ $said, $status ];
};

if( function_exists( 'pcntl_fork' ) === true && function_exists( 'posix_setrlimit' ) === true ) {

	$stamp = Theme::stamp( $half );
	[ $said, ] = $limit( false, static fn( array &$app ): array => Theme::activate( $app, 'own', 'half-b', Theme::stamp( $app ) ) );
	$told = (array) json_decode( $said, true );
	$answer = (array) ( $told['answer'] ?? [] );
	check( 'a change that fails after its first file answers the code write, and the files it wrote', ( $answer['problem']['code'] ?? '' ) === 'write' && ( $answer['written'] ?? [] ) !== [] && $answer['problem']['path'] === 'parts/section/part.css' );
	check( 'the stamp of that answer is the stamp of the folder as it is, not the one the caller passed in', ( $answer['stamp'] ?? '' ) === ( $told['folder'] ?? 'none' ) && $answer['stamp'] === Theme::stamp( $half ) && $answer['stamp'] !== $stamp );
	check( 'the mark stands, and the folder holds files of both themes', is_file( $halfMark ) === true && Store::unfinished( $half ) === true && Theme::current( $half )['theme']['key'] === 'half-b' && $is( $treeA ) === false && $is( $treeB ) === false );
	$healed = Theme::activate( $half, 'own', 'half-b', Theme::stamp( $half ) );
	check( 'a whole activation ends it: the mark is gone, the folder is the theme, built', $healed['problem'] === null && is_file( $halfMark ) === false && $is( $treeB ) === true && Theme::report( $half )['theme']['key'] === 'half-b' && str_contains( (string) file_get_contents( $halfSheet ), '/* B */' ) === true );

	// The same, with the process killed between two files
	check( 'theme A is the working theme once more, by a whole activation', Theme::activate( $half, 'own', 'half-a', Theme::stamp( $half ) )['problem'] === null && $is( $treeA ) === true && is_file( $halfMark ) === false );
	$sheetBytes = (string) file_get_contents( $halfSheet );
	[ $said, $status ] = $limit( true, static fn( array &$app ): array => Theme::activate( $app, 'own', 'half-b', Theme::stamp( $app ) ) );
	check( 'the process that wrote the second file of the activation was killed by SIGKILL in the middle of it', $said === "stopped\n" && pcntl_wifsignaled( $status ) === true && pcntl_wtermsig( $status ) === SIGKILL );
	check( 'the mark stands, the folder is a mix: the first file of B and the rest of A', Store::unfinished( $half ) === true && Theme::current( $half )['theme']['key'] === 'half-b' && $is( $treeA ) === false && $is( $treeB ) === false && $files()['theme.css'] === $treeA['theme.css'] );
	$mixed = themeTree( $halfCurrent );
	$built = Theme::build( $half, true );
	check( 'a build refuses with the code unfinished, whatever it is asked, and the output is the one it was', $built['problem']['code'] === 'unfinished' && $built['built'] === false && (string) file_get_contents( $halfSheet ) === $sheetBytes && Theme::build( $half )['problem']['code'] === 'unfinished' );
	check( 'a request of the workbench does not build it either, and the report names the mark', Theme::refresh( $half, true ) === false && (string) file_get_contents( $halfSheet ) === $sheetBytes && Theme::report( $half )['problem']['code'] === 'unfinished' && Theme::report( $half )['theme']['key'] === 'half-a' );
	[ $status, $open ] = $opened();
	check( 'the panel names it, with words of its own, and still shows the theme of the build', $status === 200 && $open['report']['problem']['code'] === 'unfinished' && $open['report']['problem']['own'] === true && $open['theme']['key'] === 'half-a' );
	check( 'a single write is refused with the code unfinished, and so is one that changes nothing', Theme::write( $half, [ 'theme.css' => ".a-note { color: red; }\n" ], Theme::stamp( $half ) )['problem']['code'] === 'unfinished' && themeTree( $halfCurrent ) === $mixed
		&& Theme::write( $half, [ 'theme.css' => $files()['theme.css'] ], Theme::stamp( $half ) )['problem']['code'] === 'unfinished' && Theme::why( [ 'code' => 'unfinished', 'path' => '', 'params' => [] ] ) !== '' );
	$healed = Theme::activate( $half, 'own', 'half-b', Theme::stamp( $half ) );
	check( 'a whole activation heals it: the mark is gone, the folder is the theme, and it is built', $healed['problem'] === null && is_file( $halfMark ) === false && $is( $treeB ) === true && Theme::report( $half )['theme']['key'] === 'half-b' && Theme::report( $half )['problem'] === null
		&& str_contains( (string) file_get_contents( $halfSheet ), '/* B */' ) === true && $opened()[1]['report']['problem'] === null );
	check( 'and a write goes through once the change has ended', Theme::write( $half, [ 'theme.css' => ".a-note { color: red; }\n" ], Theme::stamp( $half ) )['problem'] === null );

	// A step that fails at the first file leaves no mark: nothing of the change was written
	$tree = themeTree( $halfCurrent );
	[ $said, ] = $limit( false, static fn( array &$app ): array => Theme::write( $app, [ 'theme.css' => ".a-note { /* ". str_repeat( 'x', 30000 ). " */ }\n", 'README.md' => "# Another\n" ], Theme::stamp( $app ) ) );
	$told = (array) json_decode( $said, true );
	check( 'a change whose first file cannot be written leaves nothing and no mark, and answers the stamp of the folder', ( $told['answer']['problem']['path'] ?? '' ) === 'theme.css' && $told['answer']['written'] === [] && themeTree( $halfCurrent ) === $tree && Store::unfinished( $half ) === false && $told['answer']['stamp'] === Theme::stamp( $half ) );

	// The mark is set before the first file: a process killed while it writes the first file of a change leaves it
	[ $said, $status ] = $limit( true, static fn( array &$app ): array => Theme::write( $app, [ 'theme.css' => ".a-note { /* ". str_repeat( 'x', 30000 ). " */ }\n", 'README.md' => "# Another\n" ], Theme::stamp( $app ) ) );
	check( 'a process killed while it writes the first file of a change of two files leaves the mark', $said === "stopped\n" && pcntl_wifsignaled( $status ) === true && Store::unfinished( $half ) === true && ( $files()['README.md'] ?? '' ) === $treeB['README.md'] );
	check( 'and a whole activation ends it', Theme::activate( $half, 'own', 'half-b', Theme::stamp( $half ) )['problem'] === null && Store::unfinished( $half ) === false );

	// A mark that is a folder is no mark that can be set or taken away: refused with a code of its own and the name of the mark, nothing is written
	mkdir( $halfMark );
	$tree = themeTree( $halfCurrent );
	$refused = Theme::activate( $half, 'own', 'half-a', Theme::stamp( $half ) );
	check( 'a mark that is a folder refuses even a whole activation, with the code mark and its name, and writes nothing', ( $refused['problem'] ?? [] ) === [ 'code' => 'mark', 'path' => 'unfinished.php', 'params' => [] ] && themeTree( $halfCurrent ) === $tree && Theme::why( $refused['problem'] ) !== '' );
	rmdir( $halfMark );

	// The mark of a folder that holds two themes - more files than a theme may have - is ended by a whole activation, which replaces what it cannot read; and a change that stops
	// takes its removals first, so that it leaves no such folder
	$many = static function( array $base, string $prefix ): array {

		$block = array_filter( $base, static fn( string $path ): bool => str_starts_with( $path, 'blocks/hero-probe/' ), ARRAY_FILTER_USE_KEY );
		$base = array_diff_key( $base, $block );

		for( $number = 1; $number <= 85; $number++ )
			foreach( $block as $path => $bytes )
				$base['blocks/'. $prefix. '-'. $number. '/'. substr( $path, strlen( 'blocks/hero-probe/' ) )] = $bytes;

		return $base;
	};
	$bigA = $many( themeFiles( 'many-a', '1.0.0', 'A' ), 'aa' );
	$bigB = $many( themeFiles( 'many-b', '1.0.0', 'B' ), 'bb' );
	$bigB['theme.css'] = "/* B ". str_repeat( 'y', 30000 ). " */\n";
	themeOwn( $halfPrivate, 'many-a', $bigA );
	themeOwn( $halfPrivate, 'many-b', $bigB );
	check( 'a theme of more than 500 files is the working theme', Theme::activate( $half, 'own', 'many-a', Theme::stamp( $half ) )['problem'] === null && count( $files() ) === count( $bigA ) );
	[ $said, ] = $limit( false, static fn( array &$app ): array => Theme::activate( $app, 'own', 'many-b', Theme::stamp( $app ) ) );
	$told = (array) ( ( (array) json_decode( $said, true ) )['answer'] ?? [] );
	check( 'an activation of another such theme that stops at its last file leaves the mark and a folder that can be read', ( $told['problem']['path'] ?? '' ) === 'theme.css' && ( $told['removed'] ?? [] ) !== [] && Store::unfinished( $half ) === true && Store::read( $half )['problem'] === null );
	check( 'and a whole activation ends it', Theme::activate( $half, 'own', 'many-b', Theme::stamp( $half ) )['problem'] === null && Store::unfinished( $half ) === false && count( $files() ) === count( $bigB ) );
	themePlace( $halfCurrent, $bigA );
	file_put_contents( $halfMark, "<?php return [];\n" );
	check( 'the folder of two such themes with the mark is more than a theme may be', Store::read( $half )['problem']['code'] === 'files-many' && Theme::write( $half, [ 'README.md' => "# x\n" ], Theme::stamp( $half ) )['problem']['code'] === 'unfinished' );
	// The change names the removals itself, as the way back to a state and the conversion do: what it names is removed as well
	$named = $bigB + array_fill_keys( array_diff( array_keys( $bigA ), array_keys( $bigB ) ), null );
	$made = Store::write( $half, $named, true );
	check( 'a whole change that names the files of the other theme as removals removes them, and ends the mark', $made['problem'] === null && $made['removed'] !== [] && Store::unfinished( $half ) === false && Store::read( $half )['problem'] === null && ( static fn( array $a, array $b ): bool => array_keys( $a ) === array_keys( $b ) )( $files(), themeForm( $bigB ) ) );
	themePlace( $halfCurrent, $bigA );
	file_put_contents( $halfMark, "<?php return [];\n" );
	is_dir( $halfCurrent. '/blocks/aa-1/images' ) === true || mkdir( $halfCurrent. '/blocks/aa-1/images', 0755, true );
	$fifo = function_exists( 'posix_mkfifo' ) === true && posix_mkfifo( $halfCurrent. '/blocks/aa-1/images/pipe.svg', 0644 );
	check( 'a fifo at a path of the list does not stop the activation that replaces the folder, and is left where it is', Theme::activate( $half, 'own', 'many-a', Theme::stamp( $half ) )['problem'] === null && Store::unfinished( $half ) === false && Store::read( $half )['problem'] === null && $fifo === true && ( ( @filetype( $halfCurrent. '/blocks/aa-1/images/pipe.svg' ) ) ?: 'none' ) === 'fifo' );
	@unlink( $halfCurrent. '/blocks/aa-1/images/pipe.svg' );
	themePlace( $halfCurrent, $bigB );
	file_put_contents( $halfMark, "<?php return [];\n" );
	check( 'a whole activation of one of them goes on, replaces it, and ends the mark', Theme::activate( $half, 'own', 'many-a', Theme::stamp( $half ) )['problem'] === null && Store::unfinished( $half ) === false && Store::read( $half )['problem'] === null );
	$stateOfMany = \Nino\Modules\Theme\States::get( $half, \Nino\Modules\Theme\States::ids( $half )[0] );
	check( 'the state that activation saved first, over a folder too large to be a theme, holds the values of Design alone and says it was not finished', $stateOfMany !== null && $stateOfMany['unfinished'] === true && $stateOfMany['theme'] === null && $stateOfMany['occasion'] === 'activate'
		&& is_dir( \Nino\Modules\Theme\States::dir( $half ). '/'. $stateOfMany['id']. '/theme' ) === false && is_file( \Nino\Modules\Theme\States::dir( $half ). '/'. $stateOfMany['id']. '/design.json' ) === true );
	// The way back to a state is a whole change too: over the folder of two such themes with the mark it replaces the folder and ends the mark, and removes what the state does not have
	$ofMany = array_values( array_filter( \Nino\Modules\Theme\States::all( $half ), static fn( array $one ): bool => ( $one['theme']['key'] ?? '' ) === 'many-a' && $one['whole'] === true ) );
	themePlace( $halfCurrent, $bigB );
	themePlace( $halfCurrent, $bigA );
	file_put_contents( $halfMark, "<?php return [];\n" );
	$backToMany = $ofMany === [] ? [ 'problem' => [ 'code' => 'none' ] ] : Theme::restore( $half, $ofMany[0]['id'], Theme::stamp( $half ) );
	check( 'a state put back over the folder of two themes too large to be one, with the mark, replaces it by the theme of the state and ends the mark', $backToMany['problem'] === null && Store::unfinished( $half ) === false && Store::read( $half )['problem'] === null && Store::read( $half )['files'] === themeTree( \Nino\Modules\Theme\States::dir( $half ). '/'. $ofMany[0]['id']. '/theme' ) );
	Theme::activate( $half, 'own', 'half-b', Theme::stamp( $half ) );

	// The mark is a file a person can set and take away: the next request of the workbench says what the folder holds
	$sheetBytes = (string) file_get_contents( $halfSheet );
	file_put_contents( $halfMark, "<?php return [];\n" );
	check( 'a mark that is set with the stamp of the folder the same: the next request of the workbench has the report name it and builds nothing', Theme::refresh( $half, true ) === false && Theme::report( $half )['problem']['code'] === 'unfinished' && (string) file_get_contents( $halfSheet ) === $sheetBytes );
	unlink( $halfMark );
	check( 'and when it is taken away, the next request builds, and the report holds no problem', Theme::refresh( $half, true ) === true && Theme::report( $half )['problem'] === null && Store::unfinished( $half ) === false );
	Theme::activate( $half, 'own', 'half-b', Theme::stamp( $half ) );
	file_put_contents( $halfMark, "<?php return [];\n" );
	$repeat = Theme::activate( $half, 'own', 'half-b', Theme::stamp( $half ) );
	check( 'a whole activation of the theme that is the working theme changes no file and ends the change that did not end', $repeat['problem'] === null && $repeat['written'] === [] && $repeat['removed'] === [] && is_file( $halfMark ) === false && Theme::report( $half )['problem'] === null );
}
else
	check( 'the processes of this section need pcntl and posix', false );

// The fifo is a block the kernel rejects, and the report names it: the kernel says so once in its log, and that is the only thing it says
check( 'none of it was a warning but the kernel saying that it does not list the block with the fifo in it', array_values( array_filter( ninoWarnings(), static fn( string $said ): bool => preg_match( '/^Blocks: block "aa-1" of "theme": images\/pipe\.svg is a link, no file, too long or cannot be read - not listed$/D', $said ) !== 1 ) ) === [] );

// O-BEGIN

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nO. The states\n";

use Nino\Modules\Theme\States;

$sts = ninoSandbox( 'theme-states' );
$stsDir = ninoSandboxDir( $sts );
$stsPrivate = $stsDir. '/private';
$stsCurrent = $stsPrivate. '/data/theme/current';
$stsStates = $stsPrivate. '/data/theme/states';
$stsSheet = $stsPrivate. '/assets/theme.css';
$stsBrand = $stsPrivate. '/assets/brand.css';
$stsDesign = $stsPrivate. '/data/design/design.json';

foreach( [ 'basis', 'design', 'probe', 'theme' ] as $key )
	\Nino\Features::activate( $sts, $key );

themeRestart( $sts );
ninoWarnings();
ninoUser( $sts, 'states@example.com', [ Theme::PERM ] );
$sts['/nino/modules'][] = '\\Nino\\Modules\\Maintenance';

$call = static function( string $action, array $data = [] ) use ( &$sts ): array {

	[ $status, $body ] = ninoCall( $sts, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
};

// How many lines of the activity log of the workbench hold a text
$logged = static fn( string $text ): int => count( array_filter( array_map( static fn( mixed $line ): string => is_array( $line ) === true ? implode( ' ', array_map( 'strval', $line ) ) : (string) $line, \Nino\Modules\Logs\Admin::recentLines( $sts, 500 ) ), static fn( string $line ): bool => str_contains( $line, $text ) === true ) );
$stateTree = static fn( string $id ): array => themeTree( $stsStates. '/'. $id. '/theme' );
$stateJson = static fn( string $id ): array => (array) json_decode( (string) file_get_contents( $stsStates. '/'. $id. '/state.json' ), true );
$bytes = static fn( string $file ): string => is_file( $file ) === true ? (string) file_get_contents( $file ) : '';

// Three themes that differ in what the stylesheet says and in the brand they suggest
$treeOf = static function( string $key, string $mark, array $brand ) use ( $json ): array {

	$files = themeFiles( $key, '1.0.0', $mark );
	$theme = (array) json_decode( $files['theme.json'], true );
	$theme['brand'] = $brand;
	$files['theme.json'] = Store::form( 'theme.json', (string) json_encode( $theme ) );

	return $files;
};
$themes = [ 'st-a' => $treeOf( 'st-a', 'A', [ 'mode' => 'dark' ] ), 'st-b' => $treeOf( 'st-b', 'B', [ 'mode' => 'light' ] ), 'st-c' => $treeOf( 'st-c', 'C', [ 'mode' => 'dark' ] ) ];

foreach( $themes as $key => $files )
	themeOwn( $stsPrivate, $key, $files );

// A project that has no theme: the state holds the values of Design alone, and says there is no theme
\Nino\Modules\Design::restore( $sts, [ 'color-1' => '#112233' ] );
$bare = Store::under( $sts, static fn(): array => States::save( $sts, 'probe', 'none' ), $problem );
$bareState = $stateJson( (string) $bare['id'] );
check( 'a project with no theme: a state is saved with design.json and state.json and no theme/, the state says it holds no theme', $bare['problem'] === null && is_dir( $stsStates. '/'. $bare['id'] ) === true && is_dir( $stsStates. '/'. $bare['id']. '/theme' ) === false
	&& $bytes( $stsStates. '/'. $bare['id']. '/design.json' ) === Store::form( 'design.json', (string) json_encode( [ 'color-1' => '#112233' ] ) ) && $bareState['theme'] === null && $bareState['occasion'] === 'probe' && $bareState['detail'] === 'none'
	&& States::get( $sts, (string) $bare['id'] )['whole'] === false );
check( '...and putting it back is refused with the code notheme, the answer of the panel has words, and nothing is changed', ( $refused = Theme::restore( $sts, (string) $bare['id'], Theme::stamp( $sts ) ) )['problem']['code'] === 'notheme' && Theme::why( $refused['problem'] ) !== ''
	&& $call( 'theme/restore', [ 'id' => $bare['id'], 'stamp' => Theme::stamp( $sts ) ] )[0] === 409 && is_dir( $stsCurrent ) === false && Theme::keepState( $sts, (string) $bare['id'] )['problem']['code'] === 'notheme' );
check( '...and it is deleted', Theme::removeState( $sts, (string) $bare['id'] )['problem'] === null && States::ids( $sts ) === [] );

// The first theme, and the values of Design of the project
check( 'theme A is the working theme', themePut( $sts, $themes['st-a'] )['problem'] === null && Theme::report( $sts )['theme']['key'] === 'st-a' );
themeRestart( $sts );
$valuesOne = [ 'color-1' => '#112233', 'font-title' => 'system-serif', 'font-mono' => 'system-serif' ];
\Nino\Modules\Design::restore( $sts, $valuesOne );
$wasFiles = Store::read( $sts )['files'];
$wasDesign = $bytes( $stsDesign );
$t0 = time();
$one = Theme::activate( $sts, 'own', 'st-b', Theme::stamp( $sts ) );
$t1 = time();
$oneId = $one['state'];
$meta = $stateJson( $oneId );
check( 'an activation saves a state first, in the same request: the answer names it', $one['problem'] === null && preg_match( States::ID, $oneId ) === 1 && is_dir( $stsStates. '/'. $oneId ) === true && States::ids( $sts ) === [ $oneId ] && $one['maintenance'] === null );
check( 'the state holds every file form of the working theme as it was - the same bytes, all of them - and no more', $stateTree( $oneId ) === $wasFiles && count( $wasFiles ) === count( $themes['st-a'] ) && Theme::current( $sts )['theme']['key'] === 'st-b' );
check( 'it holds the values of Design as they were, as Design::values() gives them', json_decode( $bytes( $stsStates. '/'. $oneId. '/design.json' ), true ) === $valuesOne && States::design( $sts, $oneId ) === $valuesOne && \Nino\Modules\Design::values( $sts ) === $valuesOne );
check( 'and a state.json that says when, by what, which theme and which account', $meta['time'] >= $t0 && $meta['time'] <= $t1 && $meta['occasion'] === 'activate' && $meta['detail'] === 'st-b' && $meta['theme'] === [ 'key' => 'st-a', 'name' => $words( 'Probe st-a', 'Probe st-a' ), 'version' => '1.0.0' ]
	&& $meta['account'] === 'states@example.com' && $meta['unfinished'] === false && array_keys( $meta ) === [ 'time', 'occasion', 'detail', 'theme', 'account', 'unfinished' ] );
check( 'nothing else is in the folder of the state, and no stage is left beside it', array_values( array_diff( (array) scandir( $stsStates. '/'. $oneId ), [ '.', '..' ] ) ) === [ 'design.json', 'state.json', 'theme' ] && array_values( array_diff( (array) scandir( $stsStates ), [ '.', '..' ] ) ) === [ $oneId ] );

// A change that is refused before it wrote a file leaves no state and no mode: the project is as it was. A link in the place of a file of the theme is refused by the store
$readme = $stsCurrent. '/README.md';
$readmeBytes = $bytes( $readme );
unlink( $readme );
file_put_contents( $stsDir. '/linked-note', "a note that is somewhere else\n" );
symlink( $stsDir. '/linked-note', $readme );
$treeNow = themeTree( $stsCurrent );
$refusedAt = Theme::activate( $sts, 'own', 'st-a', Theme::stamp( $sts ) );
check( 'an activation that is refused before its first file leaves no state of its own', $refusedAt['problem']['code'] === 'path' && $refusedAt['problem']['path'] === 'README.md' && $refusedAt['state'] === '' && States::ids( $sts ) === [ $oneId ] && themeTree( $stsCurrent ) === $treeNow );
check( 'and one that is refused for the stamp saves none either', ( $stale = Theme::activate( $sts, 'own', 'st-a', 'a stamp that is not the stamp' ) )['problem']['code'] === 'changed' && $stale['state'] === '' && States::ids( $sts ) === [ $oneId ] );
unlink( $readme );
file_put_contents( $readme, $readmeBytes );

// The door of another feature to a hard change: the files it names are written with a state saved first, on the stamp it read
$idsChange = States::ids( $sts );
$sheetWas = $bytes( $stsCurrent. '/theme.css' );
$changed = Theme::change( $sts, [ 'theme.css' => $sheetWas. "/* a hard change */\n" ], Theme::stamp( $sts ), 'remove-look', 'section-wrap.band' );
$metaChange = $stateJson( $changed['state'] );
check( 'a change through Theme::change() saves a state first - the answer names it, it is the first of the list, the list is one longer - and writes the files: the answer says what it wrote and the stamp of the folder after it',
	$changed['problem'] === null && preg_match( States::ID, $changed['state'] ) === 1 && States::ids( $sts )[0] === $changed['state'] && count( States::ids( $sts ) ) === min( States::KEEP, count( $idsChange ) + 1 ) && $changed['written'] === [ 'theme.css' ] && $changed['stamp'] === Theme::stamp( $sts )
	&& $bytes( $stsCurrent. '/theme.css' ) === $sheetWas. "/* a hard change */\n" && $changed['maintenance'] === null );
check( '...the state holds the theme as it was before, and says the occasion and what it was about', $stateTree( $changed['state'] )['theme.css'] === $sheetWas && $metaChange['occasion'] === 'remove-look' && $metaChange['detail'] === 'section-wrap.band' );
$idsAfter = States::ids( $sts );
$treeChange = themeTree( $stsCurrent );
$refusedChange = Theme::change( $sts, [ '../outside.txt' => "x\n" ], Theme::stamp( $sts ), 'remove-look', 'section-wrap.band' );
check( 'a change that is refused before its first file leaves no state of its own, and the folder is as it was', $refusedChange['problem'] !== null && $refusedChange['state'] === '' && States::ids( $sts ) === $idsAfter && themeTree( $stsCurrent ) === $treeChange && $refusedChange['written'] === [] );
$staleChange = Theme::change( $sts, [ 'theme.css' => "/* x */\n" ], 'a stamp that is not the stamp', 'remove-look', 'section-wrap.band' );
check( 'and one on a stamp that is not the folder\'s is refused with the code changed, saves no state and writes nothing', $staleChange['problem']['code'] === 'changed' && $staleChange['state'] === '' && States::ids( $sts ) === $idsAfter && themeTree( $stsCurrent ) === $treeChange );

// What the probe changed is put back, so that what follows begins as it did
file_put_contents( $stsCurrent. '/theme.css', $sheetWas );
Theme::removeState( $sts, $changed['state'] );

// Three activations in a row: three states, each of them puts its theme back
Theme::activate( $sts, 'own', 'st-c', Theme::stamp( $sts ) );
$last = Theme::activate( $sts, 'own', 'st-a', Theme::stamp( $sts ) );
$ids = States::ids( $sts );
check( 'three activations in a row leave three states, the youngest first, each of the theme that was the working theme before it', count( $ids ) === 3 && $ids[2] === $oneId && $ids[0] === $last['state'] && array_map( static fn( string $id ): string => $stateJson( $id )['theme']['key'], $ids ) === [ 'st-c', 'st-b', 'st-a' ] );

$sheetOf = static fn( string $mark ): bool => str_contains( $bytes( $stsSheet ), '/* '. $mark. ' */' );

foreach( [ 'st-a' => $ids[2], 'st-b' => $ids[1], 'st-c' => $ids[0] ] as $key => $id ) {

	$wasState = $stateTree( $id );
	$back = Theme::restore( $sts, $id, Theme::stamp( $sts ) );
	check( 'the state of '. $key. ' puts that theme back: the folder is the state, byte for byte, and it is built', $back['problem'] === null && $back['restored'] === $id && Store::read( $sts )['files'] === $wasState && Theme::report( $sts )['theme']['key'] === $key && $sheetOf( strtoupper( substr( $key, -1 ) ) ) === true
		&& Theme::report( $sts )['problem'] === null );
	check( '...and it saved a state of the project as it was first, which is the next in the list', States::ids( $sts )[0] === $back['state'] && $stateJson( $back['state'] )['occasion'] === 'restore' && count( States::ids( $sts ) ) <= States::KEEP );
}


// Restoring: the values of Design stay as they are, unless the tick brings the ones of the state. The project sets one colour of its own; the mode comes from the suggestion of the theme
$stateOfC = $ids[0];
$stateOfB = $ids[1];
\Nino\Modules\Design::restore( $sts, [ 'color-1' => '#445566' ] );
$designBefore = $bytes( $stsDesign );
$brandBefore = $bytes( $stsBrand );
$toA = Theme::activate( $sts, 'own', 'st-a', Theme::stamp( $sts ) );
check( 'a theme with the same suggestion of the brand leaves design.json and brand.css byte for byte as they were: the colour of the project is in it, and the mode is the one the themes suggest', $toA['problem'] === null && $bytes( $stsDesign ) === $designBefore && $bytes( $stsBrand ) === $brandBefore
	&& str_contains( $brandBefore, '--brand-color-1: #445566;' ) === true && str_contains( $brandBefore, '--brand-scheme: dark;' ) === true );
$back = Theme::restore( $sts, $stateOfC, Theme::stamp( $sts ) );
check( 'putting a state back without the tick keeps the values of Design: design.json is byte for byte what it was, and brand.css too where the suggestion of the theme is the same', $back['problem'] === null && $back['design'] === null && $bytes( $stsDesign ) === $designBefore && $bytes( $stsBrand ) === $brandBefore );
$toLight = Theme::restore( $sts, $stateOfB, Theme::stamp( $sts ) );
check( 'a theme with another suggestion changes brand.css by that suggestion only: the colour of the project is in it still, design.json is byte for byte what it was', $toLight['problem'] === null && Theme::report( $sts )['theme']['key'] === 'st-b' && $bytes( $stsDesign ) === $designBefore
	&& str_contains( $bytes( $stsBrand ), '--brand-scheme: light;' ) === true && str_contains( $bytes( $stsBrand ), '--brand-color-1: #445566;' ) === true && \Nino\Modules\Design::values( $sts ) === [ 'color-1' => '#445566' ] );
$withValues = Theme::restore( $sts, $oneId, Theme::stamp( $sts ), true );
check( 'with the tick the colours, fonts and sizes of the state come back too: Design holds the values of the state and builds brand.css from them', $withValues['problem'] === null && $withValues['design'] === true && \Nino\Modules\Design::values( $sts ) === $valuesOne
	&& str_contains( $bytes( $stsBrand ), '--brand-color-1: #112233;' ) === true && str_contains( $bytes( $stsBrand ), '#445566' ) === false && Theme::report( $sts )['theme']['key'] === 'st-a' );

$stateWithout = Theme::activate( $sts, 'own', 'st-b', Theme::stamp( $sts ) )['state'];
$lost = $toLight['state'];
unlink( $stsStates. '/'. $lost. '/design.json' );
$noDesign = Theme::restore( $sts, $lost, Theme::stamp( $sts ), true );
check( 'a state that has lost its design.json is put back as far as it goes, and the answer says the values did not come back', $noDesign['problem'] === null && $noDesign['design'] === false && Theme::report( $sts )['theme']['key'] === $stateJson( $lost )['theme']['key'] && \Nino\Modules\Design::values( $sts ) === $valuesOne );

// A state whose design.json has no font-mono brings the other values back and the mono font goes to the standard of the page
$older = Theme::activate( $sts, 'own', 'st-c', Theme::stamp( $sts ) )['state'];
$olderValues = \Nino\Modules\Design::values( $sts );
$olderJson = (array) json_decode( (string) file_get_contents( $stsStates. '/'. $older. '/design.json' ), true );
unset( $olderJson['font-mono'] );
file_put_contents( $stsStates. '/'. $older. '/design.json', Store::form( 'design.json', (string) json_encode( $olderJson ) ) );
$noMono = Theme::restore( $sts, $older, Theme::stamp( $sts ), true );
check( 'a state with no font-mono in its design.json is put back with its other values, and the font of the code is not set: the standard of the page', $olderValues['font-mono'] === 'system-serif' && $noMono['problem'] === null && $noMono['design'] === true
	&& \Nino\Modules\Design::values( $sts ) === [ 'color-1' => '#112233', 'font-title' => 'system-serif' ] && str_contains( $bytes( $stsBrand ), '--brand-font-title: Georgia' ) === true && str_contains( $bytes( $stsBrand ), '--brand-font-mono' ) === false );

// A stale stamp: two people at once
$stampBefore = Theme::stamp( $sts );
Theme::write( $sts, [ 'theme.css' => ".a-note { color: green; }\n" ], $stampBefore );
$treeStale = themeTree( $stsCurrent );
$idsStale = States::ids( $sts );
$late = Theme::restore( $sts, $stateWithout, $stampBefore );
check( 'a restore with the stamp of a folder that was changed meanwhile is refused with the code changed: no state is saved, nothing is changed', $late['problem']['code'] === 'changed' && $late['state'] === '' && themeTree( $stsCurrent ) === $treeStale && States::ids( $sts ) === $idsStale );
[ $status, $answer ] = $call( 'theme/restore', [ 'id' => $stateWithout, 'stamp' => $stampBefore ] );
check( 'and the panel is told with the words of the workbench, status and code', $status === 409 && $answer['code'] === 'theme_changed' );
// The panel's restore says what the theme that came back lacks of the frames pages choose - the words of the hook USES - and nothing of it where nobody names a word
$restoreWords = false;
\Nino\Callbacks::registerCallback( $sts, Theme::USES, static function( array &$appData, mixed &$answer = null ) use ( &$restoreWords ): array {
	return $restoreWords === false ? ( is_array( $answer ) === true ? $answer : [] ) : [ 'blocks' => [], 'looks' => [], 'words' => [ 'footer' => [ 'nobody' => 4 ] ] ];
} );
[ $quietStatus, $quiet ] = $call( 'theme/restore', [ 'id' => $lost, 'stamp' => Theme::stamp( $sts ) ] );
$restoreWords = true;
[ $wordStatus, $worded ] = $call( 'theme/restore', [ 'id' => $lost, 'stamp' => Theme::stamp( $sts ) ] );
$restoreWords = false;
check( 'the restore of the panel names the words of frames that pages choose and the restored theme has none for, with their number - and says nothing of frames where nobody names a word', $quietStatus === 200 && isset( $quiet['unmet']['words'] ) === false && array_key_exists( 'frames', $quiet ) === false
	&& $wordStatus === 200 && ( $worded['unmet']['words'] ?? [] ) === [ [ 'side' => 'footer', 'word' => 'nobody', 'pages' => 4 ] ] && ( $worded['more']['words'] ?? 0 ) === 1 );
[ $status, $answer ] = $call( 'theme/restore', [ 'id' => '20200101000000-1', 'stamp' => Theme::stamp( $sts ) ] );
check( 'a state that is not there is refused with its code, and so is a name that is no name of a state', $status === 404 && $answer['code'] === 'theme_nostate' && $call( 'theme/restore', [ 'id' => '../data', 'stamp' => Theme::stamp( $sts ) ] )[0] === 404 );
// A side whose frame the build wrote, a state that holds no frame of it and a theme that names none: the restore of the panel names the side, since its file stays as the project's - and
// names none where there is no frame of the build to release (the restore of $lost above)
check( 'a restore of the panel where the build owns no frame names no side', array_key_exists( 'kept', $quiet ) === true && $quiet['kept'] === [] && $worded['kept'] === [] );
\Nino\Filesystem::forceDir( $sts, '/templates' );
file_put_contents( \Nino\Filesystem::path( $sts, '/templates/frame-header.tpl' ), '<header>built</header>' );
Theme\Frames::adopt( $sts, [ 'header' ] );
[ $keptStatus, $keptAnswer ] = $call( 'theme/restore', [ 'id' => $stateWithout, 'stamp' => Theme::stamp( $sts ) ] );
check( 'a restore of the panel where the build owns the header names it: the state holds no frame and its theme names none, so the file stays as the project\'s', $keptStatus === 200 && ( $keptAnswer['kept'] ?? null ) === [ 'header' ]
	&& is_file( \Nino\Filesystem::path( $sts, '/templates/frame-header.tpl' ) ) === true && in_array( 'frame-header.tpl', Theme\Frames::map( $sts )['files'], true ) === false );
// ...and with the footer alone owned by the build, only the footer is named: one side in kept names that side and no other
file_put_contents( \Nino\Filesystem::path( $sts, '/templates/frame-footer.tpl' ), '<footer>built</footer>' );
Theme\Frames::adopt( $sts, [ 'footer' ] );
[ $footStatus, $footAnswer ] = $call( 'theme/restore', [ 'id' => $stateWithout, 'stamp' => Theme::stamp( $sts ) ] );
check( 'a restore of the panel where the build owns the footer alone names the footer alone', $footStatus === 200 && ( $footAnswer['kept'] ?? null ) === [ 'footer' ]
	&& in_array( 'frame-footer.tpl', Theme\Frames::map( $sts )['files'], true ) === false );

// A state is kept in the own themes, by the rule of every own theme, and deleted
$keepId = $stateWithout;
$keptKey = (string) $stateJson( $keepId )['theme']['key'];
$wasOwn = themeTree( $stsPrivate. '/data/theme/own/st-c' );
check( 'the own themes hold a theme of the key of the state: the state is refused with the code exists, the folder is as it was', ( $refused = Theme::keepState( $sts, $keepId ) )['problem'] === [ 'code' => 'exists', 'path' => '', 'params' => [ $keptKey ] ] && Theme::why( $refused['problem'] ) !== ''
	&& themeTree( $stsPrivate. '/data/theme/own/'. $keptKey ) === $themes[$keptKey] );
themeRemove( $stsPrivate. '/data/theme/own/'. $keptKey );
$kept = Theme::keepState( $sts, $keepId );
check( 'keeping a state copies its theme to own/<key>/ - every file of it, the folder is a source of the own kind - and the state stays; no other own theme is touched', $kept['problem'] === null && $kept['key'] === $keptKey && $kept['dir'] === $stsPrivate. '/data/theme/own/'. $keptKey
	&& themeTree( $kept['dir'] ) === $stateTree( $keepId ) && Sources::get( $sts, 'own', $keptKey ) !== null && is_dir( $stsStates. '/'. $keepId ) === true && themeTree( $stsPrivate. '/data/theme/own/st-c' ) === $wasOwn && glob( $stsPrivate. '/data/theme/own/*.tmp' ) === [] );
[ $status, $answer ] = $call( 'theme/state-keep', [ 'id' => $keepId ] );
check( 'through the panel the refusal has its status and its code and the key in its words', $status === 409 && $answer['code'] === 'theme_exists' && $answer['params'] === [ $keptKey ] );
check( '...and a refusal writes no line into the activity log', $logged( 'Keep theme state "'. $keepId. '"' ) === 0 );
$before = States::ids( $sts );
$gone = Theme::removeState( $sts, $keepId );
check( 'a state is deleted: the folder is gone, the others stay, and it cannot be deleted twice', $gone['problem'] === null && is_dir( $stsStates. '/'. $keepId ) === false && States::ids( $sts ) === array_values( array_diff( $before, [ $keepId ] ) ) && Theme::removeState( $sts, $keepId )['problem']['code'] === 'nostate' );
$victim = States::ids( $sts )[1];
[ $status, $answer ] = $call( 'theme/state-delete', [ 'id' => $victim ] );
check( 'through the panel a deletion answers the list that is left, with the stamp of the working theme and how many stay', $status === 200 && in_array( $victim, array_column( $answer['states'], 'id' ), true ) === false && $answer['keep'] === 10 && $answer['stamp'] === Theme::stamp( $sts ) );
check( '...and writes one line into the activity log that names the state', $logged( 'Delete theme state "'. $victim. '"' ) === 1 );

// Eleven states: the oldest goes, and only it
$cycle = [ 'st-b', 'st-a', 'st-c' ];

for( $n = 0; count( States::ids( $sts ) ) < States::KEEP && $n < 30; $n++ )
	Theme::activate( $sts, 'own', $cycle[$n % 3], Theme::stamp( $sts ) );

$ten = States::ids( $sts );
$treesOfTen = array_map( $stateTree, $ten );
$eleventh = Theme::activate( $sts, 'own', $cycle[$n % 3], Theme::stamp( $sts ) );
$after = States::ids( $sts );
check( 'ten states are there and an eleventh is written: the ten youngest stay - the new one and the nine youngest of the ten - and the oldest is gone from the disk and from the list', count( $ten ) === 10 && $after === array_merge( [ $eleventh['state'] ], array_slice( $ten, 0, 9 ) ) && is_dir( $stsStates. '/'. $ten[9] ) === false && count( glob( $stsStates. '/*' ) ) === 10 );
check( '...the nine that stay are as they were, byte for byte', array_map( $stateTree, array_slice( $ten, 0, 9 ) ) === array_slice( $treesOfTen, 0, 9 ) );
check( 'a state that is refused before its first file does not push the oldest out', ( function() use ( &$sts, $stsCurrent, $stsDir, $after ): bool {

	$readme = $stsCurrent. '/README.md';
	$kept = (string) file_get_contents( $readme );
	unlink( $readme );
	file_put_contents( $stsDir. '/linked-note', 'x' );
	symlink( $stsDir. '/linked-note', $readme );
	$refused = Theme::activate( $sts, 'own', 'st-a', Theme::stamp( $sts ) );
	unlink( $readme );
	file_put_contents( $readme, $kept );

	return $refused['problem'] !== null && States::ids( $sts ) === $after;
} )() );

// A state that cannot be written: a regular file where the folder of the states goes. Nothing is changed, and the answer says why
$idsKept = States::ids( $sts );
$statesAside = $stsDir. '/states-aside';
rename( $stsStates, $statesAside );
file_put_contents( $stsStates, 'not a folder' );
$stillTree = themeTree( $stsCurrent );
$stillDesign = $bytes( $stsDesign );
$stillSheet = $bytes( $stsSheet );
$stillBrand = $bytes( $stsBrand );
$stillStamp = Theme::stamp( $sts );
$failed = Theme::activate( $sts, 'own', 'st-b', $stillStamp, true );
check( 'an activation that cannot save its state changes nothing - current/, design.json, theme.css and brand.css are byte for byte as they were - and answers with the code state and words', $failed['problem']['code'] === 'state' && Theme::why( $failed['problem'] ) !== '' && $failed['state'] === '' && $failed['written'] === []
	&& themeTree( $stsCurrent ) === $stillTree && $bytes( $stsDesign ) === $stillDesign && $bytes( $stsSheet ) === $stillSheet && $bytes( $stsBrand ) === $stillBrand && Theme::stamp( $sts ) === $stillStamp );
check( '...the file is as it was and no state folder was made, and no mode was switched on', is_file( $stsStates ) === true && file_get_contents( $stsStates ) === 'not a folder' && Theme::maintenanceOn( $sts ) === false );
unlink( $stsStates );
rename( $statesAside, $stsStates );

check( 'every code the panel can send has its words in both languages: the list is the one the panel sends them from, so a code cannot be added without them', ( static function() use ( $call ): bool {

	$codes = array_merge( array_keys( ( new \ReflectionClassConstant( \Nino\Modules\Theme\Admin::class, 'REFUSED' ) )->getValue() ), [ 'maintenance' ] );

	foreach( $codes as $code )
		foreach( [ 'de_DE', 'en_US' ] as $language )
			if( is_string( ( require __DIR__. '/../text/'. $language. '.php' )['[[/_admin/error/theme_'. $code. ']]'] ?? null ) === false )
				return false;

	return count( $codes ) >= 14;
} )() );

// The marker of an unfinished change: a state saves what is there and says so, and putting it back sets the marker; a whole state clears it
$wholeId = States::ids( $sts )[0];
$wholeKey = (string) $stateJson( $wholeId )['theme']['key'];
Store::mark( $sts, true );
$half = Store::under( $sts, static fn(): array => States::save( $sts, 'probe', 'half' ), $problem );
$halfMeta = $stateJson( (string) $half['id'] );
check( 'a working theme with the marker is saved as far as it is there, and the state says unfinished', $half['problem'] === null && $halfMeta['unfinished'] === true && $stateTree( (string) $half['id'] ) === Store::readDir( $sts, $stsCurrent )['files'] && States::get( $sts, (string) $half['id'] )['unfinished'] === true );
Store::mark( $sts, false );
check( 'a state saved while the marker was not there says it did not', $stateJson( $wholeId )['unfinished'] === false && Store::unfinished( $sts ) === false );
$setBack = Theme::restore( $sts, (string) $half['id'], Theme::stamp( $sts ) );
check( 'putting the unfinished state back sets the marker: the folder is the state, the answer says unfinished, and the build is not run', $setBack['problem'] === null && $setBack['unfinished'] === true && Store::unfinished( $sts ) === true && Store::read( $sts )['files'] === $stateTree( (string) $half['id'] ) );
check( 'and the marker is the marker: a restore of a whole state clears it', Theme::restore( $sts, $wholeId, Theme::stamp( $sts ) )['unfinished'] === false && Store::unfinished( $sts ) === false && Theme::report( $sts )['theme']['key'] === $wholeKey );
$setAgain = Theme::restore( $sts, (string) $half['id'], Theme::stamp( $sts ) );
$cleared = Theme::activate( $sts, 'own', 'st-a', Theme::stamp( $sts ) );
check( 'and so does an activation: whole', $setAgain['unfinished'] === true && $cleared['problem'] === null && Store::unfinished( $sts ) === false && Theme::report( $sts )['theme']['key'] === 'st-a' );

// The rights
ninoUser( $sts, 'nobody@example.com', [] );
$actions = [ 'theme/states' => [], 'theme/restore' => [ 'id' => States::ids( $sts )[0], 'stamp' => Theme::stamp( $sts ) ], 'theme/state-keep' => [ 'id' => States::ids( $sts )[0] ], 'theme/state-delete' => [ 'id' => States::ids( $sts )[0] ], 'theme/maintenance' => [ 'on' => true ] ];
$treeNobody = themeTree( $stsCurrent );
$idsNobody = States::ids( $sts );

foreach( $actions as $action => $data ) {

	[ $status, $answer ] = $call( $action, $data );
	check( $action. ' without the right of the panel is refused with 403, and nothing is changed', $status === 403 && States::ids( $sts ) === $idsNobody && themeTree( $stsCurrent ) === $treeNobody && Theme::maintenanceOn( $sts ) === false && glob( $stsPrivate. '/data/theme/own/*' ) !== [] );
}

ninoUser( $sts, 'themer@example.com', [ Theme::PERM ] );
[ $status, $answer ] = $call( 'theme/states' );
check( 'with the right of the panel and not the one of the maintenance, the panel is told the account may not switch the mode', $status === 200 && $answer['mode'] === [ 'on' => false, 'may' => false, 'design' => false ] );
[ $status, $answer ] = $call( 'theme/restore', [ 'id' => States::ids( $sts )[0], 'stamp' => Theme::stamp( $sts ), 'maintenance' => true ] );
check( '...a restore with the tick of the maintenance is refused with 403 before anything is done', $status === 403 && $answer['code'] === 'not_allowed' && States::ids( $sts ) === $idsNobody && themeTree( $stsCurrent ) === $treeNobody && Theme::maintenanceOn( $sts ) === false );
$designNobody = $bytes( $stsDesign );
[ $status, $answer ] = $call( 'theme/restore', [ 'id' => States::ids( $sts )[0], 'stamp' => Theme::stamp( $sts ), 'design' => true ] );
check( '...and so is a restore with the tick of Design, for an account without the right of Design: 403 before anything is done, design.json is byte for byte as it was', $status === 403 && $answer['code'] === 'not_allowed' && States::ids( $sts ) === $idsNobody && themeTree( $stsCurrent ) === $treeNobody && $bytes( $stsDesign ) === $designNobody );
[ $status, $answer ] = $call( 'theme/maintenance', [ 'on' => true ] );
check( '...and so is the button of the mode', $status === 403 && Theme::maintenanceOn( $sts ) === false );
$plainId = States::ids( $sts )[0];
$linesBefore = $logged( 'Restore theme state "'. $plainId. '"' );
[ $status, $answer ] = $call( 'theme/restore', [ 'id' => $plainId, 'stamp' => Theme::stamp( $sts ) ] );
check( '...a restore without the tick runs and does not touch the mode', $status === 200 && $answer['maintenance'] === null && Theme::maintenanceOn( $sts ) === false );
check( '...and writes one line into the activity log, which the refusals before it did not', $linesBefore === 0 && $logged( 'Restore theme state "'. $plainId. '"' ) === 1 );

// The maintenance mode, through real requests
ninoUser( $sts, 'operator@example.com', [ Theme::PERM, \Nino\Modules\Maintenance\Admin::MANAGE_PERM, \Nino\Modules\Design::PERM ] );
[ $status, $answer ] = $call( 'theme/states' );
check( 'with the rights of the panel, of the maintenance and of Design, and the module active, the panel is told the account may do both', $status === 200 && $answer['mode'] === [ 'on' => false, 'may' => true, 'design' => true ] );
$idsBefore = States::ids( $sts );
[ $status, $answer ] = $call( 'theme/restore', [ 'id' => $idsBefore[1], 'stamp' => Theme::stamp( $sts ), 'maintenance' => true ] );
check( 'a restore with the tick saves the state first, switches the mode on and puts the theme back; the answer says the mode is on', $status === 200 && $answer['maintenance'] === true && $answer['mode']['on'] === true && $answer['state'] === States::ids( $sts )[0] && count( States::ids( $sts ) ) === 10 && Theme::maintenanceOn( $sts ) === true
	&& ( \Nino\Filesystem::getFileContent( $sts, '/config.php', [] )['/nino/maintenance/status'] ?? null ) === true );

$visitor = $sts;
unset( $visitor['./nino/auth/current'] );
$home = ninoVisit( $visitor, '/' );
$seen = ninoVisit( $sts, '/' );
check( 'a visitor is answered 503, an account that is signed in sees the website', \Nino\Modules\Maintenance::_prepare( $visitor, $home ) === true && $home['/nino/http/response']['statusCode'] === 503 && \Nino\Modules\Maintenance::_prepare( $sts, $seen ) === false && $seen['/nino/http/response']['statusCode'] === 200 );

$told = $answer['state'];
$restoreAgain = Theme::restore( $sts, $told, Theme::stamp( $sts ), false, true );
check( 'the mode stays on until somebody ends it: a change that asks for it while it is on leaves it on and says it is', $restoreAgain['problem'] === null && $restoreAgain['maintenance'] === true && Theme::maintenanceOn( $sts ) === true );
[ $status, $answer ] = $call( 'theme/maintenance', [ 'on' => false ] );
$visitor = $sts;
unset( $visitor['./nino/auth/current'] );
$home = ninoVisit( $visitor, '/' );
check( 'the button of the panel ends it: the mode is off, config.php says so, and a visitor sees the website', $status === 200 && $answer['mode']['on'] === false && Theme::maintenanceOn( $sts ) === false && ( \Nino\Filesystem::getFileContent( $sts, '/config.php', [] )['/nino/maintenance/status'] ?? null ) === false
	&& \Nino\Modules\Maintenance::_prepare( $visitor, $home ) === false && $home['/nino/http/response']['statusCode'] === 200 );

// The mode cannot be switched: the change still runs, and the answer says the mode was not switched
$config = \Nino\Filesystem::path( $sts, '/config.php' );
$configBytes = (string) file_get_contents( $config );
unlink( $config );
mkdir( $config );
$noSwitch = Theme::activate( $sts, 'own', 'st-c', Theme::stamp( $sts ), true );
check( 'when the mode cannot be switched the change still runs, and the answer says the mode was not switched', $noSwitch['problem'] === null && $noSwitch['maintenance'] === false && Theme::report( $sts )['theme']['key'] === 'st-c' && Theme::maintenanceOn( $sts ) === false && $noSwitch['state'] !== '' );
rmdir( $config );
file_put_contents( $config, $configBytes );
$noModule = $sts;
$noModule['/nino/modules'] = [];
check( 'where the module is not active the mode is not offered and not switched', Theme::maintenanceMay( $noModule ) === false && Theme::maintenance( $noModule, true ) === false && Theme::activate( $noModule, 'own', 'st-a', Theme::stamp( $noModule ), true )['maintenance'] === false );



// ---------------------------------------------------------------------------------------------------------------------------------
// What a change leaves where it stops, and what a state is held to
$mode = static fn(): mixed => \Nino\Filesystem::getFileContent( $sts, '/config.php', [] )['/nino/maintenance/status'] ?? null;
$stageNames = static fn(): array => array_values( array_filter( (array) scandir( $stsStates ), static fn( string $name ): bool => str_ends_with( $name, '.tmp' ) ) );

// A change that is refused before its first file, with the tick: no state, no mode that it switched on - and a mode that was on before stays on
$readme = $stsCurrent. '/README.md';
$readmeBytes = $bytes( $readme );
unlink( $readme );
symlink( $stsDir. '/linked-note', $readme );
$idsRefused = States::ids( $sts );
$refusedTick = Theme::activate( $sts, 'own', 'st-a', Theme::stamp( $sts ), true );
check( 'a change that is refused before its first file, with the tick of the maintenance, saves no state and leaves the website out of the maintenance mode: config.php says it was never on', $refusedTick['problem']['code'] === 'path' && $refusedTick['state'] === '' && $refusedTick['maintenance'] === null
	&& States::ids( $sts ) === $idsRefused && Theme::maintenanceOn( $sts ) === false && $mode() !== true );
Theme::maintenance( $sts, true );
$refusedOn = Theme::activate( $sts, 'own', 'st-a', Theme::stamp( $sts ), true );
check( '...and where the mode was on before, the refused change leaves it on: it did not switch it', $refusedOn['problem']['code'] === 'path' && Theme::maintenanceOn( $sts ) === true && $mode() === true );
Theme::maintenance( $sts, false );
unlink( $readme );
file_put_contents( $readme, $readmeBytes );

// The stages of a write that was killed are swept by the next state, and only they; a state that fails leaves no stage
$handStage = $stsStates. '/20200101000000-1.0123456789ab.tmp';
mkdir( $handStage. '/theme', 0755, true );
file_put_contents( $handStage. '/state.json', '{}' );
mkdir( $stsStates. '/notes.tmp' );
Theme::activate( $sts, 'own', 'st-c', Theme::stamp( $sts ) );
check( 'a stage that a killed write left is gone with the next state, a folder that is no stage of a state stays', is_dir( $handStage ) === false && is_dir( $stsStates. '/notes.tmp' ) === true );
rmdir( $stsStates. '/notes.tmp' );

if( function_exists( 'pcntl_fork' ) === true && function_exists( 'posix_setrlimit' ) === true ) {

	// A process of its own that has its limit for the size of a file: what is larger than the limit cannot be written, and the signal that says so is ignored
	$limited = static function( \Closure $change ) use ( $sts ): array {

		[ $parent, $child ] = (array) stream_socket_pair( STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP );
		$pid = pcntl_fork();

		if( $pid === 0 ) {

			fclose( $parent );
			pcntl_signal( SIGXFSZ, SIG_IGN );
			posix_setrlimit( POSIX_RLIMIT_FSIZE, 20000, 20000 );

			$app = $sts;
			$answer = $change( $app );
			posix_setrlimit( POSIX_RLIMIT_FSIZE, POSIX_RLIMIT_INFINITY, POSIX_RLIMIT_INFINITY );
			fwrite( $child, json_encode( $answer ). "\n" );
			posix_kill( getmypid(), SIGKILL );
		}

		fclose( $child );
		$said = (string) fgets( $parent );
		pcntl_waitpid( $pid, $status );
		fclose( $parent );

		return (array) json_decode( $said, true );
	};

	$big = themeFiles( 'st-big', '1.0.0', 'Z' );
	$big['theme.css'] = "/* Z ". str_repeat( 'z', 30000 ). " */\n";
	themeOwn( $stsPrivate, 'st-big', $big );

	// The working theme is too large for a state to be written in that process: the state fails, no stage is left, nothing is changed
	Theme::activate( $sts, 'own', 'st-big', Theme::stamp( $sts ) );
	$tooLarge = $limited( static fn( array &$app ): array => Theme::activate( $app, 'own', 'st-a', Theme::stamp( $app ), true ) );
	check( 'a state that fails while it is written leaves no stage of it behind, the answer is the code state, and nothing is changed - not the folder, not the mode', ( $tooLarge['problem']['code'] ?? '' ) === 'state' && $stageNames() === [] && Theme::report( $sts )['theme']['key'] === 'st-big' && Theme::maintenanceOn( $sts ) === false && $mode() !== true );

	// The same for the way back to a state, through the panel: nothing is changed, the answer is the code state with the words of the workbench
	$treeBig = themeTree( $stsCurrent );
	$sheetBig = $bytes( $stsSheet );
	$designBig = $bytes( $stsDesign );
	$idsBig = States::ids( $sts );
	$cannot = $limited( static function( array &$app ) use ( $idsBig ): array {

		[ $status, $body ] = ninoCall( $app, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'id' => $idsBig[1], 'stamp' => Theme::stamp( $app ), 'design' => true, 'maintenance' => true ], 'theme/restore' );

		return [ 'status' => $status, 'body' => json_decode( (string) json_encode( $body ), true ) ];
	} );
	check( 'a restore that cannot save the state of the present changes nothing either: 500 and the code theme_state, the folder, design.json and the stylesheet are as they were, no state is added and no mode is on', ( $cannot['status'] ?? 0 ) === 500 && ( $cannot['body']['code'] ?? '' ) === 'theme_state'
		&& themeTree( $stsCurrent ) === $treeBig && $bytes( $stsSheet ) === $sheetBig && $bytes( $stsDesign ) === $designBig && States::ids( $sts ) === $idsBig && $stageNames() === [] && $mode() !== true );

	// A restore that stops after it began: the state is saved, the mode is on, the mark stands - and the answer says it
	Theme::activate( $sts, 'own', 'st-a', Theme::stamp( $sts ) );
	$bigState = States::ids( $sts )[0];
	$countBefore = count( States::ids( $sts ) );
	$stopped = $limited( static function( array &$app ) use ( $bigState ): array {

		[ $status, $body ] = ninoCall( $app, [ \Nino\Admin\Admin::class, 'handlePost' ], [ 'id' => $bigState, 'stamp' => Theme::stamp( $app ), 'maintenance' => true ], 'theme/restore' );

		return [ 'status' => $status, 'body' => json_decode( (string) json_encode( $body ), true ) ];
	} );
	clearstatcache();
	check( 'a restore that fails after it began answers with the code of the failure, the state it saved and the mode the website is in', ( $stopped['status'] ?? 0 ) === 500 && ( $stopped['body']['code'] ?? '' ) === 'theme_write' && ( $stopped['body']['params'] ?? [] ) === [ 'theme.css' ]
		&& ( $stopped['body']['state'] ?? '' ) === States::ids( $sts )[0] && ( $stopped['body']['mode'] ?? [] ) === [ 'on' => true, 'may' => true, 'design' => true ] );
	check( '...the activity log holds one line for it, which says the restore failed, and none for the restore that could not save the state first', $logged( 'Restore theme state "'. $bigState. '" failed: ' ) === 1 && $logged( 'Restore theme state "'. $idsBig[1]. '" failed' ) === 0 );
	check( '...and it is true on the disk: the state it says is the youngest, the website is in the maintenance mode, the folder is marked as one that did not end', $countBefore > 0 && in_array( $stopped['body']['state'] ?? '', States::ids( $sts ), true ) === true && $mode() === true && Store::unfinished( $sts ) === true && is_dir( $stsStates. '/'. ( $stopped['body']['state'] ?? 'none' ) ) === true );
	$sts['/nino/maintenance/status'] = true;
	Theme::restore( $sts, States::ids( $sts )[0], Theme::stamp( $sts ) );
	Theme::maintenance( $sts, false );
}
else
	check( 'a process that has a limit for the size of a file needs pcntl and posix', false );

// A state is a name below states/ and nothing else: a way out of the folder with a valid name at its end is no state
$elsewhere = $stsPrivate. '/data/elsewhere/20990101000000-1';
mkdir( $elsewhere, 0755, true );
file_put_contents( $elsewhere. '/state.json', '{"time":1,"occasion":"probe","detail":"","theme":null,"account":"","unfinished":false}' );
[ $status, $answer ] = $call( 'theme/state-delete', [ 'id' => '../../elsewhere/20990101000000-1' ] );
check( 'a name that leaves the folder of the states and ends in a name of a state is refused as no state, and the folder it points to is where it was', $status === 404 && $answer['code'] === 'theme_nostate' && is_dir( $elsewhere ) === true && is_file( $elsewhere. '/state.json' ) === true );

// A link in the place of the folder of the states, and a link in the place of the theme of a state, are read and deleted through by nobody
$linkedStates = $stsPrivate. '/data/elsewhere/states';
rename( $stsStates, $linkedStates );
symlink( $linkedStates, $stsStates );
$inLink = (string) basename( (string) glob( $linkedStates. '/*' )[0] );
[ $status, $answer ] = $call( 'theme/state-delete', [ 'id' => $inLink ] );
check( 'a folder of the states that is a link is no folder of states: a state in it is no state, and is not deleted through the link', $status === 404 && is_dir( $linkedStates. '/'. $inLink ) === true && States::get( $sts, $inLink ) === null && States::ids( $sts ) === [] );
unlink( $stsStates );
rename( $linkedStates, $stsStates );

$linkId = States::ids( $sts )[0];
$linkTheme = $stsStates. '/'. $linkId. '/theme';
rename( $linkTheme, $stsDir. '/theme-aside' );
symlink( $stsPrivate. '/data/theme/own/st-a', $linkTheme );
[ $status, $answer ] = $call( 'theme/restore', [ 'id' => $linkId, 'stamp' => Theme::stamp( $sts ) ] );
check( 'a state whose theme/ is a link holds no theme: it is not read through the link, and is refused', States::get( $sts, $linkId )['whole'] === false && $status === 409 && $answer['code'] === 'theme_notheme' && Theme::keepState( $sts, $linkId )['problem']['code'] === 'notheme' );
unlink( $linkTheme );
rename( $stsDir. '/theme-aside', $linkTheme );

// The way back to a state of a change that did not end sets the mark and leaves it standing: it is not taken away and then set
Store::mark( $sts, true );
$markFile = \Nino\Filesystem::path( $sts, \Nino\Modules\Theme::UNFINISHED );
$sentinel = "<?php return [ 'sentinel' ];\n";
file_put_contents( $markFile, $sentinel );
$markInode = fileinode( $markFile );
Store::mark( $sts, true );
$mixMade = Store::under( $sts, static fn(): array => States::save( $sts, 'probe', 'mix' ), $problem );
Store::mark( $sts, false );
$mixId = (string) $mixMade['id'];
Store::mark( $sts, true );
file_put_contents( $markFile, $sentinel );
$markInode = fileinode( $markFile );
$overMark = Theme::restore( $sts, $mixId, Theme::stamp( $sts ) );
clearstatcache();
check( 'the way back to the state of an unfinished change goes over a folder that is marked, and the mark that stands is the one that stood: the same file, not rewritten', $overMark['problem'] === null && $overMark['unfinished'] === true && file_get_contents( $markFile ) === $sentinel && fileinode( $markFile ) === $markInode );
Theme::restore( $sts, $wholeId, Theme::stamp( $sts ) );

// A change that is refused for what the kernel says of a file, or because of the mark, has words and a code
$goodTheme = $stsStates. '/'. States::ids( $sts )[0]. '/theme/theme.json';
$goodJson = $bytes( $goodTheme );
file_put_contents( $goodTheme, '[1, 2' );
[ $status, $answer ] = $call( 'theme/restore', [ 'id' => States::ids( $sts )[0], 'stamp' => Theme::stamp( $sts ) ] );
check( 'a state whose theme was changed by hand into no theme is refused with the code fault, the file and the kernel\'s code in its words', $status === 409 && $answer['code'] === 'theme_fault' && $answer['params'][0] === 'theme.json' && is_string( $answer['params'][1] ) === true && $answer['params'][1] !== '' );
file_put_contents( $goodTheme, $goodJson );
unlink( $markFile );
Store::mark( $sts, true );
unlink( $markFile );
mkdir( $markFile );
[ $status, $answer ] = $call( 'theme/restore', [ 'id' => States::ids( $sts )[0], 'stamp' => Theme::stamp( $sts ) ] );
check( 'a mark that is no file is refused with the code mark and its name', $status === 409 && $answer['code'] === 'theme_mark' && $answer['params'] === [ 'unfinished.php' ] );
rmdir( $markFile );

// Keeping a state: a key that is taken is a question - Replace or Keep both - and a key of a shipped or an installed theme is never taken over
$keepable = static fn( string $key ): string => (string) ( array_values( array_filter( States::all( $sts ), static fn( array $one ): bool => ( $one['theme']['key'] ?? '' ) === $key && $one['whole'] === true && $one['unfinished'] === false ) )[0]['id'] ?? '' );
$aId = $keepable( 'st-a' );
$ownA = themeTree( $stsPrivate. '/data/theme/own/st-a' );
check( 'the own themes hold the key of the state: keeping it asks - the answer is the problem exists - and changes nothing', $aId !== '' && Theme::keepState( $sts, $aId )['problem']['code'] === 'exists' && themeTree( $stsPrivate. '/data/theme/own/st-a' ) === $ownA && glob( $stsPrivate. '/data/theme/own/st-a-*' ) === [] );
[ $status, $answer ] = $call( 'theme/states' );
$target = array_values( array_filter( $answer['states'], static fn( array $one ): bool => $one['id'] === $aId ) )[0]['target'] ?? null;
check( 'the list of the panel tells the question what it needs: the own theme with its version and the time of its folder, that no other theme has the key, and the key that is free beside it', $target !== null && $target['own']['version'] === '1.0.0' && $target['own']['time'] > 0 && $target['other'] === false && $target['as'] === 'st-a-2' );
$both = Theme::keepState( $sts, $aId, 'both' );
check( 'Keep both puts the theme of the state beside the other under the next free key, and says that key in its theme.json: the own theme of the old key is as it was', $both['problem'] === null && $both['key'] === 'st-a-2' && $both['replaced'] === false && Sources::get( $sts, 'own', 'st-a-2' ) !== null
	&& ( json_decode( $bytes( $stsPrivate. '/data/theme/own/st-a-2/theme.json' ), true )['key'] ?? '' ) === 'st-a-2' && themeTree( $stsPrivate. '/data/theme/own/st-a' ) === $ownA );
[ $status, $answer ] = $call( 'theme/state-keep', [ 'id' => $aId, 'how' => 'both' ] );
check( '...and a second time under the next one, through the panel', $status === 200 && $answer['key'] === 'st-a-3' && $answer['replaced'] === false && is_dir( $stsPrivate. '/data/theme/own/st-a-3' ) === true );
check( '...and a keep through the panel that was made writes one line into the activity log, with how the key was taken', $logged( 'Keep theme state "'. $aId. '" as an own theme (both)' ) === 1 );
$replaced = Theme::keepState( $sts, $aId, 'replace' );
check( 'Replace puts the theme of the state in the place of the one there: the folder is the state, the theme of that key is the one of the state, and no stage is left', $replaced['problem'] === null && $replaced['key'] === 'st-a' && $replaced['replaced'] === true && themeTree( $stsPrivate. '/data/theme/own/st-a' ) === $stateTree( $aId )
	&& glob( $stsPrivate. '/data/theme/own/*.tmp' ) === [] );

$ship = Theme::activate( $sts, 'shipped', 'probe-ship', Theme::stamp( $sts ) );
Theme::activate( $sts, 'own', 'st-b', Theme::stamp( $sts ) );
$shippedId = $keepable( 'probe-ship' );
$first = Theme::keepState( $sts, $shippedId );
$second = Theme::keepState( $sts, $shippedId );
check( 'the key of the shipped theme is never taken over: the state of it is kept as the key with -2 without a question, and with -3 the next time; no folder probe-ship is made', $shippedId !== '' && $first['problem'] === null && $first['key'] === 'probe-ship-2' && $second['key'] === 'probe-ship-3'
	&& is_dir( $stsPrivate. '/data/theme/own/probe-ship' ) === false && ( json_decode( $bytes( $stsPrivate. '/data/theme/own/probe-ship-2/theme.json' ), true )['key'] ?? '' ) === 'probe-ship-2' && Sources::get( $sts, 'own', 'probe-ship-3' ) !== null );

// An own folder that cannot take a theme says so with its own words: it is not the working theme that could not be written
$ownDir = $stsPrivate. '/data/theme/own';
rename( $ownDir, $stsDir. '/own-aside' );
file_put_contents( $ownDir, 'a file' );
[ $status, $answer ] = $call( 'theme/state-keep', [ 'id' => $aId ] );
check( 'a keep that cannot write the own themes answers the code keepwrite - 500 and its words, not those of the working theme', $status === 500 && $answer['code'] === 'theme_keepwrite' );
unlink( $ownDir );
rename( $stsDir. '/own-aside', $ownDir );

// The stages of a replace that a killed process left: they are not own themes, the next keep clears them, and a theme that was set aside is given back to its place
$ownParent = $stsPrivate. '/data/theme/own';
$dotted = static fn(): array => array_values( array_filter( (array) scandir( $ownParent ), static fn( string $name ): bool => $name[0] === '.' && $name !== '.' && $name !== '..' ) );
themeOwn( $stsPrivate, 'st-rec', themeFiles( 'st-rec', '1.0.0', 'R' ) );
$recTree = themeTree( $ownParent. '/st-rec' );
rename( $ownParent. '/st-rec', $ownParent. '/.st-rec.0123456789ab.old' );
themePlace( $ownParent. '/.st-gone.ba9876543210.tmp', themeFiles( 'st-gone', '1.0.0', 'G' ) );
themePlace( $ownParent. '/.st-a.0123456789ab.old', themeFiles( 'st-a', '9.9.9', 'X' ) );
check( 'what a killed replace left - a stage, a theme set aside - is not an own theme', in_array( 'st-rec', array_column( Sources::all( $sts ), 'key' ), true ) === false && array_filter( array_column( Sources::all( $sts ), 'key' ), static fn( string $key ): bool => $key === '' || $key[0] === '.' || $key === 'st-gone' ) === [] );
$ownA = themeTree( $ownParent. '/st-a' );
Theme::keepState( $sts, $aId, 'both' );
check( 'the next keep clears them: the stage is gone, the theme that was set aside is back in its place where the place was empty, and removed where the place is taken - the theme there is as it was', $dotted() === [] && themeTree( $ownParent. '/st-rec' ) === $recTree && Sources::get( $sts, 'own', 'st-rec' ) !== null && themeTree( $ownParent. '/st-a' ) === $ownA );

// A replace that fails at its second step gives the old theme back: the stage is removed and nothing is left beside it
$replaceOwn = new \ReflectionMethod( Theme::class, '_replaceOwn' );
$ownABefore = themeTree( $ownParent. '/st-a' );
$seen = [];
$failedSwap = Store::under( $sts, static function() use ( &$sts, $replaceOwn, $themes, &$seen, $dotted ): array {

	return $replaceOwn->invokeArgs( null, [ &$sts, $themes['st-a'], 'st-a', static function( string $new ) use ( &$seen, &$sts, $dotted ): void {

		$seen = [ 'listed' => array_column( Sources::all( $sts ), 'key' ), 'dotted' => $dotted() ];
		\Nino\Filesystem::removeDir( $new );
	} ] );
}, $problem );
check( 'a replace whose second step fails answers the code write and gives the old theme back: the own theme is as it was, and no stage and no theme set aside is left', ( $failedSwap['problem']['code'] ?? '' ) === 'write' && themeTree( $ownParent. '/st-a' ) === $ownABefore && $dotted() === [] );
check( '...and while it runs the stages stand beside it under names the listing passes over: no stage is an own theme', count( $seen['dotted'] ?? [] ) === 2 && array_filter( $seen['listed'] ?? [], static fn( string $key ): bool => $key === '' || $key[0] === '.' ) === [] );

// A state folder that is a link is no state: a request is answered as for no state, and nothing is put back through the link
$linkedId = States::ids( $sts )[1];
rename( $stsStates. '/'. $linkedId, $stsDir. '/state-aside' );
symlink( $stsDir. '/state-aside', $stsStates. '/'. $linkedId );
$treeLinked = themeTree( $stsCurrent );
[ $status, $answer ] = $call( 'theme/restore', [ 'id' => $linkedId, 'stamp' => Theme::stamp( $sts ) ] );
check( 'a state whose folder is a link is answered 404 as no state, and the theme is not put back through the link', $status === 404 && $answer['code'] === 'theme_nostate' && themeTree( $stsCurrent ) === $treeLinked && States::get( $sts, $linkedId ) === null );
unlink( $stsStates. '/'. $linkedId );
rename( $stsDir. '/state-aside', $stsStates. '/'. $linkedId );

// The script of the panel, over the real blocks of the workbench, where node is on the path
$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );

if( $node === '' )
	echo "  --  - node is not available here: theme-panel-js-smoke.js was NOT run\n";
else {
	$exit = 1;
	$output = [];

	exec( 'NINO_ROOT='. escapeshellarg( getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 ) ). ' '. escapeshellarg( $node ). ' '. escapeshellarg( __DIR__. '/theme-panel-js-smoke.js' ). ' 2>&1', $output, $exit );
	check( 'theme-panel-js-smoke.js passes - '. ( $output === [] ? 'no output' : end( $output ) ), $exit === 0 );
}

check( 'none of it was a warning', ninoWarnings() === [] );
// O-END

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nP. A restore of a backup of the kernel\n";

// Theme registers no callback for a backup or a restore: the kernel copies private/data/theme/ back from the archive and removes what was made after it, which it does for
// the files of a feature that has no such callback only. Every file is made older than the second the restore counts as its own, so that no check stands on the edge of a second
$restoreOf = static function( array &$app, string $id ): array {

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( ninoSandboxDir( $app ). '/private', \FilesystemIterator::SKIP_DOTS ) ) as $file )
		@touch( (string) $file, time() - 10 );

	clearstatcache();
	\Nino\Backup::$second = time() + 100;

	try {
		[ $status, $body ] = ninoCall( $app, [ \Nino\Modules\Backups\Admin::class, 'apiRestore' ], [ 'date' => $id ] );
	}
	finally {
		\Nino\Backup::$second = null;
		clearstatcache();
	}

	// The archive holds the accounts as they were, and the session of the request ends with it: the account signs in as the next request does
	\Nino\Auth::loginUser( $app, $app['./nino/test/restore-mail'], 'correct horse battery staple' );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
};
// A project with the four features and an account that may open the panel and restore
$restoreSite = static function( string $name ): array {

	$app = ninoSandbox( $name );

	foreach( [ 'basis', 'design', 'probe', 'theme' ] as $key )
		\Nino\Features::activate( $app, $key );

	$app['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $app, '/config.php', [] )['/nino/modules'] ?? [] );
	themeRestart( $app );
	ninoWarnings();
	$app['./nino/test/restore-mail'] = $name. '@example.com';
	ninoUser( $app, $app['./nino/test/restore-mail'], [ Theme::PERM, \Nino\Modules\Backups\Admin::MANAGE_PERM ] );

	return $app;
};
// The files of a folder but those below a dot entry
$undotted = static fn( array $tree ): array => array_filter( $tree, static fn( string $path ): bool => preg_match( '/(^|\/)\./', $path ) !== 1, ARRAY_FILTER_USE_KEY );
$bytesOf = static fn( string $file ): ?string => is_file( $file ) === true ? (string) file_get_contents( $file ) : null;
$panelOf = static function( array &$app ): array {

	[ $status, $open ] = ninoCall( $app, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );

	return [ $status, json_decode( (string) json_encode( $open ), true ) ];
};

// 1. Two changes of the working theme, a theme of the project and a deleted state after the backup: the restore puts the folders back whole
$rs = $restoreSite( 'theme-restore' );
$rsPrivate = ninoSandboxDir( $rs ). '/private';
$rsData = $rsPrivate. '/data/theme';
$rsTrees = static fn(): array => [ 'current' => $undotted( themeTree( $rsData. '/current' ) ), 'own' => $undotted( themeTree( $rsData. '/own' ) ), 'states' => $undotted( themeTree( $rsData. '/states' ) ) ];
$rsOutput = static fn(): array => [ $bytesOf( $rsPrivate. '/assets/theme.css' ), $bytesOf( $rsPrivate. '/assets/brand.css' ), $bytesOf( $rsData. '/live/looks.php' ) ];

themeOwn( $rsPrivate, 'rs-a', themeFiles( 'rs-a', '1.0.0', 'A' ) );
themeOwn( $rsPrivate, 'rs-b', themeFiles( 'rs-b', '1.0.0', 'B' ) );
$first = themePut( $rs, themeFiles( 'rs-a', '1.0.0', 'A' ) );
$toB = Theme::activate( $rs, 'own', 'rs-b', Theme::stamp( $rs ) );
$toA = Theme::activate( $rs, 'own', 'rs-a', Theme::stamp( $rs ) );
// What the folder of the working theme may hold that no form of a theme names: a note, and the entries of git
file_put_contents( $rsData. '/current/notes.md', "my notes\n" );
mkdir( $rsData. '/current/.git/objects/ab', 0755, true );
file_put_contents( $rsData. '/current/.git/HEAD', "ref: refs/heads/main\n" );
file_put_contents( $rsData. '/current/.git/objects/ab/cdef', 'blob' );
check( 'a working theme that is built, two themes of the project and two states are there', $first['problem'] === null && $toB['problem'] === null && $toA['problem'] === null && Theme::report( $rs )['theme']['key'] === 'rs-a'
	&& count( Theme::states( $rs ) ) === 2 && is_dir( $rsData. '/own/rs-a' ) === true && is_dir( $rsData. '/own/rs-b' ) === true && in_array( null, $rsOutput(), true ) === false );

$names = array_values( array_filter( \Nino\Backup::manifest( $rs ), static fn( $name ): bool => str_starts_with( (string) $name, 'data/theme/' ) ) );
check( 'the manifest of the kernel names the working theme with the note of its folder, a theme of the project, the states and the built files - and no dot entry', in_array( 'data/theme/current/theme.json', $names, true ) === true && in_array( 'data/theme/current/notes.md', $names, true ) === true
	&& in_array( 'data/theme/own/rs-b/theme.json', $names, true ) === true && array_filter( $names, static fn( $name ): bool => str_starts_with( (string) $name, 'data/theme/states/' ) ) !== [] && in_array( 'data/theme/live/looks.php', $names, true ) === true
	&& in_array( 'data/theme/live/report.php', $names, true ) === true && array_filter( $names, static fn( $name ): bool => preg_match( '/(^|\/)\./', (string) $name ) === 1 ) === [] );

$rsBefore = $rsTrees();
$rsLive = themeTree( $rsData. '/live' );
$rsBuilt = $rsOutput();
$rsId = \Nino\Modules\Backups::now( $rs );
$rsStates = array_column( Theme::states( $rs ), 'id' );

// After the backup: a file of the working theme changed, a part added, a theme of the project added and a file of another changed, a state deleted, a file made in the folder, the entries of git changed
$later = Theme::write( $rs, [ 'theme.css' => ".rs-later { color: red; }\n", 'parts/button/part.json' => json_encode( [ 'contract' => 'basis@^1.0', 'tokens' => [] ] ) ], Theme::stamp( $rs ) );
themeOwn( $rsPrivate, 'rs-c', themeFiles( 'rs-c', '1.0.0', 'C' ) );
file_put_contents( $rsData. '/own/rs-b/README.md', "changed after\n" );
file_put_contents( $rsData. '/current/extra.md', "made after\n" );
file_put_contents( $rsData. '/current/.git/HEAD', "changed\n" );
file_put_contents( $rsData. '/current/.git/later', "made after\n" );
$laterState = Store::under( $rs, static fn(): array => States::save( $rs, 'probe', 'later' ), $problem );
$gone = Theme::removeState( $rs, $rsStates[0] );
$rsAfter = $rsTrees();
check( 'the backup is made, and the folders are not the ones it holds: another stylesheet, a part and a theme of the project more, a file of another theme changed, a state deleted and a state made, another output', is_string( $rsId ) === true && $later['problem'] === null && $gone['problem'] === null && $laterState['problem'] === null
	&& isset( $rsAfter['current']['parts/button/part.json'] ) === true && $rsAfter['current']['theme.css'] !== $rsBefore['current']['theme.css'] && isset( $rsAfter['own']['rs-c/theme.json'] ) === true && $rsAfter['own']['rs-b/README.md'] === "changed after\n"
	&& array_column( Theme::states( $rs ), 'id' ) !== $rsStates && in_array( $laterState['id'], array_column( Theme::states( $rs ), 'id' ), true ) === true && in_array( $rsStates[0], array_column( Theme::states( $rs ), 'id' ), true ) === false && $rsOutput() !== $rsBuilt );

[ $status, $answer ] = $restoreOf( $rs, (string) $rsId );
$rsNow = $rsTrees();
check( 'the restore answers 200 for the archive', $status === 200 && $answer['ok'] === true && $answer['restoredDate'] === $rsId );
check( 'the working theme is the one of the archive, file for file: the stylesheet is back, the part and the file made in the folder are gone, the note is there', $rsNow['current'] === $rsBefore['current'] && isset( $rsNow['current']['parts/button/part.json'] ) === false
	&& isset( $rsNow['current']['extra.md'] ) === false && $rsNow['current']['notes.md'] === "my notes\n" );
check( 'the themes of the project are those of the archive: the one made after it is gone, and the file changed in the other is as it was', $rsNow['own'] === $rsBefore['own'] && is_dir( $rsData. '/own/rs-c' ) === false );
check( 'the states are those of the archive: the one that was deleted is back, with every file, and the one made after it is gone', $rsNow['states'] === $rsBefore['states'] && array_column( Theme::states( $rs ), 'id' ) === $rsStates && is_dir( $rsData. '/states/'. $laterState['id'] ) === false );
check( 'the built files are those of the archive, byte for byte: the stylesheet of the theme, the stylesheet of the brand, the looks and the report', $rsOutput() === $rsBuilt && themeTree( $rsData. '/live' ) === $rsLive );
$rsKept = [];

foreach( $rsBefore as $folder => $files )
	foreach( array_keys( $files ) as $path )
		$rsKept[] = $folder. '/'. $path;

foreach( array_keys( $undotted( $rsLive ) ) as $path )
	$rsKept[] = 'live/'. $path;

check( 'no file is in the folder of the data but the ones of the archive', array_values( array_diff( array_keys( $undotted( themeTree( $rsData ) ) ), $rsKept ) ) === [] && array_values( array_diff( $rsKept, array_keys( $undotted( themeTree( $rsData ) ) ) ) ) === [] );

[ $status, $open ] = $panelOf( $rs );
$refreshed = Theme::refresh( $rs, true );
check( 'the workbench after the restore builds nothing different: its check finds no build to make, a build it is asked for says the bytes of the archive, and the panel names the theme and no problem',
	$status === 200 && $open['theme']['key'] === 'rs-a' && $open['report']['problem'] === null && Theme::build( $rs, true )['problem'] === null && $rsOutput() === $rsBuilt && Theme::report( $rs )['stamp'] === Theme::stamp( $rs ) && $refreshed === false );

// 3. A dot entry is neither in the archive nor touched by the restore
check( 'the entries of git are as they were left: what was changed after the backup is changed, what was made after it is there', $bytesOf( $rsData. '/current/.git/HEAD' ) === "changed\n" && $bytesOf( $rsData. '/current/.git/later' ) === "made after\n" && $bytesOf( $rsData. '/current/.git/objects/ab/cdef' ) === 'blob' );
check( 'none of it was a warning', ninoWarnings() === [] );

// 2. An archive made before the working theme: it holds no folder of Theme
$rb = $restoreSite( 'theme-restore-before' );
$rbPrivate = ninoSandboxDir( $rb ). '/private';
$rbData = $rbPrivate. '/data/theme';
// A project the wizard made: a page of its own, a template of the unit, a style.css with rules, and the unit of the feature, which the dialog of the conversion is made from
copy( dirname( __DIR__ ). '/install/manifest.php', $features. '/Theme/install/manifest.php' );
themeCopy( dirname( __DIR__ ). '/install/templates', $features. '/Theme/install/templates' );
\Nino\Filesystem::putFileContent( $rb, '/config.php', array_merge( (array) \Nino\Filesystem::getFileContent( $rb, '/config.php', [] ), [ '/nino/http/routes' => [ 'GET://about' => [ 'uri' => '/about', 'body' => '[template /templates/page-home]' ] ] ] ) );
\Nino\Filesystem::putFileContent( $rb, '/templates/page-home.tpl', "<main>mine</main>\n" );
\Nino\Filesystem::putFileContent( $rb, '/assets/style.css', "body { color: red; }\n" );
themeRestart( $rb );
\Nino\Modules\Design::restore( $rb, [ 'color-1' => '#336699' ] );
$rbOffer = Theme::offer( $rb );
$rbBrand = $bytesOf( $rbPrivate. '/assets/brand.css' );
check( 'a project with a page and no working theme is offered the conversion, has a stylesheet of the brand and no folder of Theme', is_array( $rbOffer ) === true && in_array( 'page-home', $rbOffer['replaces'], true ) === true && $rbBrand !== null && file_exists( $rbData ) === false && Theme::working( $rb ) === false );

$rbId = \Nino\Modules\Backups::now( $rb );
$rbMade = themePut( $rb, themeFiles( 'rb-a', '1.0.0', 'A' ) );
$rbWith = $bytesOf( $rbPrivate. '/assets/brand.css' );
check( 'a working theme made after the backup is a theme website with a stylesheet of its own and a brand that is not the one of the archive', is_string( $rbId ) === true && $rbMade['problem'] === null && Theme::isTheme( $rb ) === true && is_file( $rbPrivate. '/assets/theme.css' ) === true && $rbWith !== $rbBrand && Theme::offer( $rb ) === null );

[ $status, $answer ] = $restoreOf( $rb, (string) $rbId );
check( 'the restore answers 200 for the archive', $status === 200 && $answer['ok'] === true && $answer['restoredDate'] === $rbId );
check( 'there is no working theme after it: no theme.json, no folder of the working theme, no built looks and no report', Theme::isTheme( $rb ) === false && is_dir( $rbData. '/current' ) === false && is_file( $rbData. '/live/looks.php' ) === false && is_file( $rbData. '/live/report.php' ) === false );
check( 'the project is not a theme website: nothing claims a theme, the stylesheet of the theme is gone from assets, and the stylesheet of the brand is the one of the archive', Theme::working( $rb ) === false && Theme::refresh( $rb, true ) === false && Theme::report( $rb ) === [] && is_file( $rbPrivate. '/assets/theme.css' ) === false
	&& $bytesOf( $rbPrivate. '/assets/brand.css' ) === $rbBrand );
[ $status, $open ] = $panelOf( $rb );
check( 'the panel says there is no theme and offers the conversion as it did before the working theme was made, with no stopped conversion in it', $status === 200 && $open['theme'] === null && $open['report'] === null && $open['convert'] === $rbOffer && Theme::offer( $rb ) === $rbOffer && array_key_exists( 'stopped', $open['convert'] ) === true && $open['convert']['stopped'] === null );
check( 'the template and the style.css of the project are those of the archive', $bytesOf( $rbPrivate. '/templates/page-home.tpl' ) === "<main>mine</main>\n" && $bytesOf( $rbPrivate. '/assets/style.css' ) === "body { color: red; }\n" );
unlink( $features. '/Theme/install/manifest.php' );
themeRemove( $features. '/Theme/install/templates' );
check( 'none of it was a warning', ninoWarnings() === [] );

// 4. The marker of an unfinished change goes with the archive: it comes back with one that holds it and goes with one that does not
$marked = $restoreSite( 'theme-restore-marked' );
$markedPrivate = ninoSandboxDir( $marked ). '/private';
$markedFile = $markedPrivate. '/data/theme/unfinished.php';
$markedMade = themePut( $marked, themeFiles( 'mk-a', '1.0.0', 'A' ) );
Store::mark( $marked, true );
$markedBytes = $bytesOf( $markedFile );
$markedId = \Nino\Modules\Backups::now( $marked );
Store::mark( $marked, false );
check( 'the marker is there when the backup is made and taken away after it', $markedMade['problem'] === null && $markedBytes !== null && is_string( $markedId ) === true && is_file( $markedFile ) === false && Store::unfinished( $marked ) === false );
[ $status, $answer ] = $restoreOf( $marked, (string) $markedId );
[ $statusOpen, $open ] = $panelOf( $marked );
check( 'an archive that holds the marker brings it back: the file is as it was, the build refuses, and the panel names the unfinished change', $status === 200 && Store::unfinished( $marked ) === true && $bytesOf( $markedFile ) === $markedBytes && Theme::build( $marked, true )['problem']['code'] === 'unfinished'
	&& $statusOpen === 200 && $open['report']['problem']['code'] === 'unfinished' && $open['theme']['key'] === 'mk-a' );

$clear = $restoreSite( 'theme-restore-clear' );
$clearPrivate = ninoSandboxDir( $clear ). '/private';
$clearFile = $clearPrivate. '/data/theme/unfinished.php';
$clearMade = themePut( $clear, themeFiles( 'ck-a', '1.0.0', 'A' ) );
$clearId = \Nino\Modules\Backups::now( $clear );
Store::mark( $clear, true );
check( 'the marker is there after the backup that does not hold it', $clearMade['problem'] === null && is_string( $clearId ) === true && is_file( $clearFile ) === true && Store::unfinished( $clear ) === true );
[ $status, $answer ] = $restoreOf( $clear, (string) $clearId );
[ $statusOpen, $open ] = $panelOf( $clear );
check( 'an archive that does not hold the marker takes it away: the file is gone, the working theme builds, and the panel names no problem', $status === 200 && Store::unfinished( $clear ) === false && is_file( $clearFile ) === false && Theme::build( $clear, true )['problem'] === null
	&& $statusOpen === 200 && $open['report']['problem'] === null && $open['theme']['key'] === 'ck-a' );
check( 'none of it was a warning', ninoWarnings() === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nQ. A block the kernel rejects is named, a state that did not end is not kept, a copy has a name of its own, a stage is swept\n";

$rej = ninoSandbox( 'theme-rejected' );
$rejPrivate = ninoSandboxDir( $rej ). '/private';
$rejBlock = $rejPrivate. '/data/theme/current/blocks/hero-probe';

foreach( [ 'basis', 'design', 'probe', 'theme' ] as $key )
	\Nino\Features::activate( $rej, $key );

themeRestart( $rej );
ninoWarnings();
ninoUser( $rej, 'rejected@example.com', [ Theme::PERM ] );
$rejPut = themePut( $rej, themeFiles( 'rej-a', '1.0.0', 'R' ) );
$rejOpen = static function() use ( &$rej ): array {

	[ $status, $open ] = ninoCall( $rej, [ \Nino\Admin\Admin::class, 'handlePost' ], [], 'theme/open' );

	return [ $status, (array) json_decode( (string) json_encode( $open ), true ) ];
};
[ $status, $open ] = $rejOpen();
check( 'a theme whose blocks the kernel lists has no rejected block: the report and the answer of the panel say none', $rejPut['problem'] === null && Theme::report( $rej )['rejected'] === [] && $status === 200 && $open['report']['rejected'] === [] && $open['report']['more']['rejected'] === 0
	&& Theme::build( $rej, true )['report']['rejected'] === [] );

// Each of these is no entry of a block: the kernel rejects the whole block, and the build leaves the entry where it is
$foreign = [
	'a note'										=> [ 'notes.md', 'file' ],
	'a folder of drafts'				=> [ 'drafts', 'dir' ],
	'a text in the pictures'		=> [ 'images/extra.txt', 'file' ],
	'a temporary file'					=> [ 'block.json.tmp', 'file' ],
];

foreach( $foreign as $what => [ $path, $type ] ) {

	$type === 'dir' ? mkdir( $rejBlock. '/'. $path, 0755, true ) : file_put_contents( $rejBlock. '/'. $path, 'x' );
	$built = Theme::build( $rej, true );
	[ $status, $open ] = $rejOpen();
	$line = $open['report']['rejected'][0] ?? [];
	check( $what. ' in a block of the working theme: the report names the block with the reason of the kernel, in the answer of the build, in the report and in the panel', $built['problem'] === null && $built['built'] === true
		&& array_column( $built['report']['rejected'], 'block' ) === [ 'hero-probe' ] && is_string( $built['report']['rejected'][0]['why'] ) === true && $built['report']['rejected'][0]['why'] !== ''
		&& Theme::report( $rej )['rejected'] === $built['report']['rejected'] && $status === 200 && ( $line['block'] ?? '' ) === 'hero-probe' && ( $line['why'] ?? '' ) === $built['report']['rejected'][0]['why'] && $open['report']['more']['rejected'] === 1
		&& $built['report']['rejected'][0]['why'] === \Nino\Blocks::rejected( $rej )['theme/hero-probe'] );
	$type === 'dir' ? rmdir( $rejBlock. '/'. $path ) : unlink( $rejBlock. '/'. $path );
	check( '...and when the entry is taken away the block is listed and the report names none', Theme::build( $rej, true )['report']['rejected'] === [] && Theme::report( $rej )['rejected'] === [] );
}

file_put_contents( $rejBlock. '/.hidden', 'x' );
Theme::build( $rej, true );
check( 'an entry with a dot at the front is no fault of a block: nothing is named', Theme::report( $rej )['rejected'] === [] && isset( \Nino\Blocks::rejected( $rej )['theme/hero-probe'] ) === false && $rejOpen()[1]['report']['rejected'] === [] );
unlink( $rejBlock. '/.hidden' );

// A block of the project that the kernel rejects is its owner's to name, not the theme's
mkdir( $rejPrivate. '/blocks/probe-foreign', 0755, true );
file_put_contents( $rejPrivate. '/blocks/probe-foreign/notes.md', 'x' );
\Nino\Blocks::forget( $rej );
check( 'a block of the project that the kernel rejects is no line of the theme', isset( \Nino\Blocks::rejected( $rej )['project/probe-foreign'] ) === true && Theme::build( $rej, true )['report']['rejected'] === [] );
themeRemove( $rejPrivate. '/blocks/probe-foreign' );
check( 'none of it was a warning but the kernel saying which blocks it does not list', array_values( array_filter( ninoWarnings(), static fn( string $said ): bool => preg_match( '/^Blocks: block "(hero-probe|probe-foreign)" of "(theme|project)": .* - not listed$/D', $said ) !== 1 ) ) === [] );

// The states, the keeps and the stage
$kp = ninoSandbox( 'theme-keep-names' );
$kpPrivate = ninoSandboxDir( $kp ). '/private';
$kpOwn = $kpPrivate. '/data/theme/own';

foreach( [ 'basis', 'design', 'probe', 'theme' ] as $key )
	\Nino\Features::activate( $kp, $key );

themeRestart( $kp );
ninoWarnings();
ninoUser( $kp, 'keeps@example.com', [ Theme::PERM ] );
$kpCall = static function( string $action, array $data = [] ) use ( &$kp ): array {

	[ $status, $body ] = ninoCall( $kp, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
};
$kpName = static fn( string $key ): array => (array) ( json_decode( (string) @file_get_contents( $kpOwn. '/'. $key. '/theme.json' ), true )['name'] ?? [] );
$kpState = static fn( string $key ): string => (string) ( array_values( array_filter( States::all( $kp ), static fn( array $one ): bool => ( $one['theme']['key'] ?? '' ) === $key && $one['whole'] === true && $one['unfinished'] === false ) )[0]['id'] ?? '' );

$long = themeFiles( 'kp-long', '1.0.0', 'L' );
$longJson = (array) json_decode( $long['theme.json'], true );
$longJson['name'] = [ 'de_DE' => str_repeat( 'Lang', 30 ), 'en_US' => str_repeat( 'Long', 30 ) ];
$long['theme.json'] = Store::form( 'theme.json', (string) json_encode( $longJson ) );

foreach( [ 'kp-a' => themeFiles( 'kp-a', '1.0.0', 'A' ), 'kp-b' => themeFiles( 'kp-b', '1.0.0', 'B' ), 'kp-long' => $long ] as $key => $files )
	themeOwn( $kpPrivate, $key, $files );

Theme::activate( $kp, 'own', 'kp-a', Theme::stamp( $kp ) );
Theme::activate( $kp, 'own', 'kp-long', Theme::stamp( $kp ) );
Theme::activate( $kp, 'own', 'kp-b', Theme::stamp( $kp ) );
$aId = $kpState( 'kp-a' );
$longId = $kpState( 'kp-long' );
themeRemove( $kpOwn. '/kp-a' );
$one = Theme::keepState( $kp, $aId );
$two = Theme::keepState( $kp, $aId, 'both' );
$three = Theme::keepState( $kp, $aId, 'both' );
check( 'three keeps of one state - the key is free, then Keep both twice - are kept under kp-a, kp-a-2 and kp-a-3', $aId !== '' && [ $one['key'], $two['key'], $three['key'] ] === [ 'kp-a', 'kp-a-2', 'kp-a-3' ] && $one['problem'] === null && $two['problem'] === null && $three['problem'] === null );
check( '...each with a name of its own: the name, then the name and the number of its key in brackets, in every language', $kpName( 'kp-a' ) === [ 'de_DE' => 'Probe kp-a', 'en_US' => 'Probe kp-a' ] && $kpName( 'kp-a-2' ) === [ 'de_DE' => 'Probe kp-a (2)', 'en_US' => 'Probe kp-a (2)' ]
	&& $kpName( 'kp-a-3' ) === [ 'de_DE' => 'Probe kp-a (3)', 'en_US' => 'Probe kp-a (3)' ] && Sources::get( $kp, 'own', 'kp-a-3' )['name'] === $kpName( 'kp-a-3' ) );
check( 'the key and the name are all that change: every other file of the copy and every other key of its theme.json is the one of the state', ( static function() use ( $kpOwn, $aId, $kpPrivate ): bool {

	$copy = themeTree( $kpOwn. '/kp-a-3' );
	$state = themeTree( $kpPrivate. '/data/theme/states/'. $aId. '/theme' );
	$ofCopy = (array) json_decode( $copy['theme.json'], true );
	$ofState = (array) json_decode( $state['theme.json'], true );

	return array_diff_key( $copy, [ 'theme.json' => 1 ] ) === array_diff_key( $state, [ 'theme.json' => 1 ] ) && array_diff_key( $ofCopy, [ 'key' => 1, 'name' => 1 ] ) === array_diff_key( $ofState, [ 'key' => 1, 'name' => 1 ] );
} )() );

$cut = Theme::keepState( $kp, $longId, 'both' );
$cutName = $kpName( 'kp-long-2' );
check( 'a name that is long is cut so that the number fits in the length the kernel allows a name, and the copy is a theme the kernel takes', $cut['problem'] === null && $cut['key'] === 'kp-long-2' && $kpName( 'kp-long' ) !== $cutName
	&& array_map( 'mb_strlen', $cutName ) === [ 'de_DE' => \Nino\Blocks::MAX_NAME, 'en_US' => \Nino\Blocks::MAX_NAME ] && str_ends_with( $cutName['en_US'], 'Long (2)' ) === true && str_starts_with( $cutName['de_DE'], 'LangLang' ) === true
	&& \Nino\Packages::check( $kp, \Nino\Packages::THEME, themeTree( $kpOwn. '/kp-long-2' ) ) === null && Sources::get( $kp, 'own', 'kp-long-2' ) !== null );

// A state saved from a change that did not end is not kept: it is no theme to put among the own ones
Store::mark( $kp, true );
$unfinished = Store::under( $kp, static fn(): array => States::save( $kp, 'probe', 'half' ), $problem );
Store::mark( $kp, false );
$halfId = (string) $unfinished['id'];
$ownBefore = (array) scandir( $kpOwn );
$refused = Theme::keepState( $kp, $halfId, 'both' );
check( 'a state saved from a change that did not end is whole and says so', States::get( $kp, $halfId )['unfinished'] === true && States::get( $kp, $halfId )['whole'] === true );
check( 'it is refused with the code state_unfinished, whatever is asked, and nothing is written under the own themes', $refused['problem'] === [ 'code' => 'state_unfinished', 'path' => '', 'params' => [ $halfId ] ] && Theme::keepState( $kp, $halfId )['problem']['code'] === 'state_unfinished'
	&& (array) scandir( $kpOwn ) === $ownBefore );
[ $status, $answer ] = $kpCall( 'theme/state-keep', [ 'id' => $halfId, 'how' => 'both' ] );
[ $listed, $list ] = $kpCall( 'theme/states' );
check( 'the panel answers 409 with its code and writes nothing, and its list says the state is whole and not finished', $status === 409 && $answer['code'] === 'theme_state_unfinished' && (array) scandir( $kpOwn ) === $ownBefore
	&& array_column( array_filter( $list['states'], static fn( array $one ): bool => $one['id'] === $halfId ), 'unfinished' ) === [ true ] );
check( 'it can be put back: a restore takes it', ( $back = Theme::restore( $kp, $halfId, Theme::stamp( $kp ) ) )['problem'] === null && $back['unfinished'] === true );
Theme::activate( $kp, 'own', 'kp-b', Theme::stamp( $kp ) );

// The stage of a theme that is unpacked carries a dot at the front of its name: a request that was stopped while it wrote leaves one, and the sweep of the own themes takes it
if( function_exists( 'pcntl_fork' ) === true && function_exists( 'posix_setrlimit' ) === true ) {

	$stage = themeFiles( 'kp-stage', '1.0.0', 'S' );
	$stage['theme.css'] = ".theme-note { color: var(--brand-ink); }\n/* ". str_repeat( 'x', 30000 ). " */\n";
	[ $parent, $child ] = (array) stream_socket_pair( STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP );
	$pid = pcntl_fork();

	if( $pid === 0 ) {

		fclose( $parent );
		pcntl_async_signals( true );

		// The css is larger than the process may write: the signal says where the process is, and the process waits to be killed
		pcntl_signal( SIGXFSZ, static function() use ( $child ): void {
			fwrite( $child, "stopped\n" );
			fgets( $child );
		} );
		posix_setrlimit( POSIX_RLIMIT_FSIZE, 20000, 20000 );
		Package::place( $kp, $stage );
		fwrite( $child, "ended\n" );
		posix_kill( getmypid(), SIGKILL );
	}

	fclose( $child );
	$said = (string) fgets( $parent );
	posix_kill( $pid, SIGKILL );
	pcntl_waitpid( $pid, $status );
	fclose( $parent );
	$left = array_values( array_filter( (array) scandir( $kpOwn ), static fn( string $name ): bool => str_contains( $name, 'kp-stage' ) ) );
	check( 'a process stopped while it writes the files of a theme leaves the stage of it with a dot at the front of its name, and no theme', $said === "stopped\n" && count( $left ) === 1 && preg_match( '/^\.kp-stage\.[0-9a-f]{12}\.tmp$/D', $left[0] ) === 1 && is_dir( $kpOwn. '/'. $left[0] ) === true
		&& Sources::get( $kp, 'own', 'kp-stage' ) === null && in_array( 'kp-stage', array_column( Sources::all( $kp ), 'key' ), true ) === false );

	// A folder of the form without the dot is not looked for
	mkdir( $kpOwn. '/kp-stage.0123456789ab.tmp' );
	Theme::keepState( $kp, '20200101000000-1' );
	check( 'the next change of the own themes sweeps the stage with the dot, and leaves a folder of the form without it as it is', array_values( array_filter( (array) scandir( $kpOwn ), static fn( string $name ): bool => str_contains( $name, 'kp-stage' ) ) ) === [ 'kp-stage.0123456789ab.tmp' ] );
	rmdir( $kpOwn. '/kp-stage.0123456789ab.tmp' );
}
else
	check( 'the process of this section needs pcntl and posix', false );

// The label of the blocks of the working theme is a name the kernel takes: a theme file may carry a name that is longer than a label may be, and the kernel says so in its log at every read of the blocks, so the
// label is cut here and nothing is said
$activated = Theme::activate( $kp, 'own', 'kp-long', Theme::stamp( $kp ) );
\Nino\Blocks::forget( $kp );
$entry = Theme::blocks( $kp, [] )[0] ?? [];
$read = \Nino\Blocks::roots( $kp );

check( 'the label of the blocks of a working theme with a long name is the name cut to what the kernel takes of a label, in both languages, and the kernel reads the blocks of it',
	$activated['problem'] === null && ( $entry['label'] ?? null ) === [ 'de_DE' => mb_substr( str_repeat( 'Lang', 30 ), 0, \Nino\Blocks::MAX_NAME ), 'en_US' => mb_substr( str_repeat( 'Long', 30 ), 0, \Nino\Blocks::MAX_NAME ) ] && is_array( $read ) === true );
check( 'a name that is none, or is of no language, is the word Theme', ( new \ReflectionMethod( Theme::class, '_label' ) )->invoke( null, null ) === 'Theme' && ( new \ReflectionMethod( Theme::class, '_label' ) )->invoke( null, [ 'xx' => 'a', 'de_DE' => '' ] ) === 'Theme' );

// A restore that fails after its first file keeps the states: the one it was to bring back is among the oldest, and a prune that follows a failure would drop it. The sheet of the build is a folder, which no
// write replaces, so the build is what fails, after the files of the state are in place
$rk = ninoSandbox( 'theme-restore-fails' );
$rkPrivate = ninoSandboxDir( $rk ). '/private';

foreach( [ 'basis', 'design', 'probe', 'theme' ] as $key )
	\Nino\Features::activate( $rk, $key );

themeRestart( $rk );
ninoWarnings();
themeOwn( $rkPrivate, 'rk-a', themeFiles( 'rk-a', '1.0.0', 'A' ) );
themeOwn( $rkPrivate, 'rk-b', themeFiles( 'rk-b', '1.0.0', 'B' ) );

// States::KEEP + 2 activations: the state of the project with no theme and the one after it are pruned, and ten states of a theme stand
for( $count = 0; $count < States::KEEP + 2; $count++ )
	Theme::activate( $rk, 'own', $count % 2 === 0 ? 'rk-a' : 'rk-b', Theme::stamp( $rk ) );

$rkIds = States::ids( $rk );
$rkOldest = $rkIds[count( $rkIds ) - 1];
$rkWorking = Theme::current( $rk );
$rkJson = (array) json_decode( (string) $rkWorking['files']['theme.json'], true );
$rkJson['version'] = '9.9.9';
$rkMoved = Theme::write( $rk, [ 'theme.json' => Store::form( 'theme.json', (string) json_encode( $rkJson ) ) ], $rkWorking['stamp'] );
$rkSheet = $rkPrivate. '/assets/theme.css';
is_file( $rkSheet ) === true && unlink( $rkSheet );
mkdir( $rkSheet. '/x', 0755, true );
$rkFailed = Theme::restore( $rk, $rkOldest, Theme::stamp( $rk ) );
check( 'a restore that fails after the first file is refused with the code of the failure, has written the file of the state and has saved the state of the project before it', $rkMoved['problem'] === null && count( $rkIds ) === States::KEEP && $rkFailed['problem'] !== null && count( $rkFailed['written'] ) > 0 && $rkFailed['state'] !== '' );
check( '...and no state is pruned: the one to bring back is there, and so are the other ones with the new one', States::get( $rk, $rkOldest ) !== null && count( States::ids( $rk ) ) === States::KEEP + 1 && array_diff( $rkIds, States::ids( $rk ) ) === [] );
rmdir( $rkSheet. '/x' );
rmdir( $rkSheet );
$rkAgain = Theme::restore( $rk, $rkOldest, Theme::stamp( $rk ) );
check( 'the same restore is made when the cause is gone: it finds its state, and that change prunes down to the states that stay', $rkAgain['problem'] === null && $rkAgain['restored'] === $rkOldest && count( States::ids( $rk ) ) === States::KEEP && States::get( $rk, $rkOldest ) === null );
ninoWarnings();

echo "\nR. A draft that holds the changed files only, as a caller asks for it\n";

$mg = ninoSandbox( 'theme-merged' );

foreach( [ 'basis', 'design', 'probe', 'theme' ] as $key )
	\Nino\Features::activate( $mg, $key );

\Nino\Filesystem::putFileContent( $mg, '/assets/style.css', ".site-rule { margin: 0; }\n" );
$mg['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $mg, '/config.php', [] )['/nino/modules'] ?? [] );
themeRestart( $mg );
$mg['/nino/html/assets']['/.cache/style.css'] = [ '/_nino/Nino.css', '/assets/style.css' ];
ninoWarnings();
$mgPut = themePut( $mg, themeFiles( 'probe-merged' ) );
themeRestart( $mg );

// Two callers: one whose draft is the whole theme, one whose draft is the files that differ from the working theme and the stamp it was made on
check( 'a caller says whether its draft holds the changed files only: the two are taken, and the working theme is built', $mgPut['problem'] === null && Theme::draftFor( $mg, 'probe-whole', '/_admin/probe/whole' ) === true && Theme::draftFor( $mg, 'probe-merged', '/_admin/probe/merged', true ) === true );
ninoUser( $mg, 'merge@example.com', [ '/_admin/probe/whole', '/_admin/probe/merged' ] );

$mgWorking = Theme::current( $mg )['files'];
$mgPart = array_values( array_filter( array_keys( $mgWorking ), static fn( string $path ): bool => preg_match( '~^parts/[^/]+/part\\.css$~', $path ) === 1 ) )[0] ?? '';
$mgLine = trim( strtok( (string) ( $mgWorking[$mgPart] ?? '' ), "\n" ) );
$mgChange = [ 'theme.css' => ".merged-probe { padding: 33px; }\n" ];
$mgDrawn = static function( string $kind, string $perm, array $draft ) use ( &$mg ): string {
	$token = \Nino\Preview::issue( $mg, $kind, $perm, $draft, '', 5 );
	ninoVisit( $mg, '/?'. \Nino\Preview::QUERY. '='. $token );
	$bundle = (string) \Nino\Modules\Assets::doShortcode( $mg, [ '/.cache/style.css' ] );
	ninoVisit( $mg, '/' );

	return $bundle;
};

$merged = $mgDrawn( 'probe-merged', '/_admin/probe/merged', [ 'files' => $mgChange, 'stamp' => Theme::stamp( $mg ) ] );
check( 'a draft of the changed files and the stamp is laid over the working theme: the changed file is drawn and the css of a part that it does not change is the working theme\'s', $mgPart !== '' && $mgLine !== '' && str_contains( $merged, '<style data-nino-theme-preview>' ) === true && str_contains( $merged, 'merged-probe' ) === true && str_contains( $merged, $mgLine ) === true );

$whole = $mgDrawn( 'probe-whole', '/_admin/probe/whole', [ 'files' => $mgChange ] );
check( 'the draft of a caller that does not say so is the whole theme as it is: the same changed file alone is no theme, and the page is drawn as it is, with the link', str_contains( $whole, 'merged-probe' ) === false && str_contains( $whole, '<link rel="stylesheet"' ) === true );

check( 'a draft of the changed files with no stamp is not drawn: the link and the working theme', str_contains( $mgDrawn( 'probe-merged', '/_admin/probe/merged', [ 'files' => $mgChange ] ), '<style data-nino-theme-preview>' ) === false );
check( 'nor is one that was made on another stamp', str_contains( $mgDrawn( 'probe-merged', '/_admin/probe/merged', [ 'files' => $mgChange, 'stamp' => 'not-the-stamp' ] ), 'merged-probe' ) === false );
check( 'a changed file that is no text is left out and the text beside it is laid over the working theme: the text is drawn, the working theme\'s css of its parts is there, and the one that is no text is nowhere', ( static function() use ( $mgDrawn, $mg, $mgLine ): bool {
	$bundle = $mgDrawn( 'probe-merged', '/_admin/probe/merged', [ 'files' => [ 'theme.css' => ".merged-text { padding: 5px; }\n", 'notes.txt' => [ 'x' ], 7 => 'seven' ], 'stamp' => Theme::stamp( $mg ) ] );

	return str_contains( $bundle, 'merged-text' ) === true && str_contains( $bundle, $mgLine ) === true && str_contains( $bundle, 'seven' ) === false;
} )() );

$mgStamp = Theme::stamp( $mg );
$mgToken = \Nino\Preview::issue( $mg, 'probe-merged', '/_admin/probe/merged', [ 'files' => $mgChange, 'stamp' => $mgStamp ], '', 5 );
$mgMoved = Theme::write( $mg, [ 'theme.css' => ".moved { color: inherit; }\n" ], $mgStamp );
themeRestart( $mg );
ninoVisit( $mg, '/?'. \Nino\Preview::QUERY. '='. $mgToken );
check( 'a draft whose stamp the working theme has left since is not drawn over the new theme', $mgMoved['problem'] === null && Theme::stamp( $mg ) !== $mgStamp && str_contains( (string) \Nino\Modules\Assets::doShortcode( $mg, [ '/.cache/style.css' ] ), 'merged-probe' ) === false );
ninoVisit( $mg, '/' );
check( 'the lab\'s draft wrote nothing to the working theme: its theme.css is the one that was written', str_contains( (string) ( Theme::current( $mg )['files']['theme.css'] ?? '' ), 'merged-probe' ) === false && ninoWarnings() === [] );

echo "\nS. Taking a part or a look from another theme\n";

$tk = ninoSandbox( 'theme-take' );
$tkDir = ninoSandboxDir( $tk );
$tkPrivate = $tkDir. '/private';

foreach( [ 'basis', 'design', 'probe', 'theme' ] as $key )
	\Nino\Features::activate( $tk, $key );

$tk['/nino/modules'][] = '\\Nino\\Modules\\Maintenance';
themeRestart( $tk );
ninoWarnings();
ninoUser( $tk, 'take@example.com', [ Theme::PERM, \Nino\Modules\Maintenance\Admin::MANAGE_PERM ] );

$tkStamp = static function() use ( &$tk ): string { return Theme::stamp( $tk ); };
$tkTree = static function() use ( &$tk ): array { return Theme::current( $tk )['files']; };
$tkDigest = static fn(): array => themeTree( $tkPrivate. '/data/theme/current' );
$tkPart = static function( string $group ) use ( $tkTree ): array {
	$files = array_filter( $tkTree(), static fn( string $path ): bool => str_starts_with( $path, 'parts/'. $group. '/' ), ARRAY_FILTER_USE_KEY );
	ksort( $files );
	return $files;
};
$tkJson = static fn( string $path ): array => (array) json_decode( $tkTree()[$path] ?? 'null', true );

// The working theme, its copy among the own themes (the same key and version: it is the working theme, no source), and a source with a section of its own
$tkWork = themeFiles( 'tk-work', '1.0.0', 'W' );
$tkPut = themePut( $tk, $tkWork );
themeOwn( $tkPrivate, 'tk-work', $tkWork );
$tkSrc = themeFiles( 'tk-src', '2.0.0', 'S' );
$sectionSrc = (array) json_decode( $tkSrc['parts/section/part.json'], true );
$sectionSrc['looks']['section-wrap']['wide'] = [ 'label' => [ 'de_DE' => 'Breit', 'en_US' => 'Wide' ] ];
$tkSrc['parts/section/part.json'] = Store::form( 'parts/section/part.json', (string) json_encode( $sectionSrc ) );
$tkSrc['parts/section/looks/section-wrap.wide.css'] = ".section-wrap--look-wide { padding-inline: 4rem; }\n";
$tkSrc['parts/section/part.css'] = ".section-wrap { border-bottom: var(--page-line) solid var(--brand-line); }\n";
themeOwn( $tkPrivate, 'tk-src', $tkSrc );
// The working theme has a look of its own in the section, which a part taken takes away
$sectionWork = $tkJson( 'parts/section/part.json' );
$sectionWork['looks']['section-wrap']['old'] = [ 'label' => [ 'de_DE' => 'Alt', 'en_US' => 'Old' ] ];
$tkOld = Theme::write( $tk, [ 'parts/section/part.json' => (string) json_encode( $sectionWork ), 'parts/section/looks/section-wrap.old.css' => ".section-wrap--look-old { margin: 0; }\n" ], $tkStamp() );
check( 'the fixtures are in place: a working theme with a section that has a look of its own, and a source with another section', $tkPut['problem'] === null && $tkOld['problem'] === null && isset( $tkTree()['parts/section/looks/section-wrap.old.css'] ) === true );

echo "\n- what there is to take from\n";

$tkSources = Theme::takeSources( $tk );
check( 'the sources are every theme there is, the original of the working theme - the copy of it among the own themes, with the same key and version - among them and marked, the others not: the shipped theme first, then the own ones', array_column( $tkSources, 'key' ) === [ 'probe-ship', 'tk-src', 'tk-work' ] && array_column( $tkSources, 'kind' ) === [ 'shipped', 'own', 'own' ] && array_column( $tkSources, 'original' ) === [ false, false, true ] && $tkSources[1]['version'] === '2.0.0' );
$read = Theme::sourceParts( $tk, 'own', 'tk-src' );
check( 'the reader lists the parts of a source by group - the part of the page and the blocks are not among them - each with its contract, its tokens counted, whether it has css, and its looks as words; no path of the disk', $read['problem'] === null && array_column( $read['parts'], 'group' ) === [ 'probe', 'section' ]
	&& array_column( $read['parts'], 'contract', 'group' ) === [ 'probe' => 'probe@^1.0', 'section' => 'basis@^1.0' ] && array_map( static fn( array $look ): string => $look['component']. '.'. $look['look'], array_column( $read['parts'], 'looks', 'group' )['section'] ) === [ 'section-wrap.band', 'section-wrap.wide' ] && str_contains( (string) json_encode( $read ), $tkPrivate ) === false );
$tkBefore = $tkDigest();
check( '...the original is read like any source, and a part is taken back from it: the part is the original\'s, with its source saying the original', Theme::sourceParts( $tk, 'own', 'tk-work' )['problem'] === null && ( $back = Theme::take( $tk, 'own', 'tk-work', 'parts/probe', $tkStamp() ) )['problem'] === null && ( json_decode( $tkTree()['parts/probe/part.json'], true )['source']['theme'] ?? '' ) === 'tk-work' && $tkDigest() !== $tkBefore );

$tkBefore = $tkDigest();
$tkIds = States::ids( $tk );
foreach( [ 'blocks/', 'blocks/Hero', 'blocks/hero-probe/block.json', 'blocks/hero-probe/', 'blocks/a/b', 'blocks/-x', 'parts/section/part.css', 'parts/page/looks/section-wrap.band.css', 'parts/section/looks/page.band.css', 'parts/../x', 'theme.css', '', 'parts/section/looks/section-wrap.band.txt', 'parts/section/looks/band.css' ] as $path ) {
	$answer = Theme::take( $tk, 'own', 'tk-src', $path, $tkStamp(), false );
	check( 'the path "'. $path. '" is a form of nothing to take: the problem is unknown, nothing is written and no state is saved', ( $answer['problem']['code'] ?? '' ) === 'unknown' && $tkDigest() === $tkBefore && States::ids( $tk ) === $tkIds );
}
check( 'a theme that is none is the problem source, a part the source has not is missing, a look it has not is missing, a stamp that is not the working theme\'s is changed - nothing is written, no state is saved', ( Theme::take( $tk, 'own', 'nothing', 'parts/section', $tkStamp() )['problem']['code'] ?? '' ) === 'source'
	&& ( Theme::take( $tk, 'own', 'tk-src', 'parts/footer', $tkStamp() )['problem']['code'] ?? '' ) === 'missing' && ( Theme::take( $tk, 'own', 'tk-src', 'parts/section/looks/section-wrap.nope.css', $tkStamp() )['problem']['code'] ?? '' ) === 'missing'
	&& ( Theme::take( $tk, 'own', 'tk-src', 'parts/section', 'not the stamp' )['problem']['code'] ?? '' ) === 'changed' && $tkDigest() === $tkBefore && States::ids( $tk ) === $tkIds );

echo "\n- a part is hard: a state first, the source's part whole, the source written\n";

$taken = Theme::take( $tk, 'own', 'tk-src', 'parts/section', $tkStamp(), true );
$tkNow = $tkPart( 'section' );
$tkJsonNow = $tkJson( 'parts/section/part.json' );
$tkSays = $tkJsonNow['source'] ?? null;
unset( $tkJsonNow['source'] );
$tkWant = [];
foreach( $tkSrc as $path => $bytes )
	if( str_starts_with( $path, 'parts/section/' ) === true )
		$tkWant[$path] = $bytes;
ksort( $tkWant );
check( 'a part is taken hard: a state is saved first and named - it is the first of the list, one more - with the occasion take-part and the group, and the maintenance mode goes on with the tick', $taken['problem'] === null && $taken['hard'] === true && $taken['state'] === ( States::ids( $tk )[0] ?? 'x' ) && count( States::ids( $tk ) ) === count( $tkIds ) + 1
	&& ( States::get( $tk, $taken['state'] )['occasion'] ?? '' ) === 'take-part' && ( States::get( $tk, $taken['state'] )['detail'] ?? '' ) === 'section' && $taken['maintenance'] === true && Theme::maintenanceOn( $tk ) === true && ( $taken['part']['word'] ?? '' ) === 'applies' );
check( 'the part is the source\'s whole: every file of the part is the source\'s byte for byte, part.json too but for the source, and nothing of the old part is left - not the look of its own, not its file', array_keys( $tkNow ) === array_keys( $tkWant ) && array_diff_key( $tkNow, [ 'parts/section/part.json' => 1 ] ) === array_diff_key( $tkWant, [ 'parts/section/part.json' => 1 ] )
	&& $tkJsonNow === (array) json_decode( $tkWant['parts/section/part.json'], true ) && isset( $tkNow['parts/section/looks/section-wrap.old.css'] ) === false && str_contains( $tkNow['parts/section/part.json'], '"old"' ) === false && is_file( $tkPrivate. '/data/theme/current/parts/section/looks/section-wrap.old.css' ) === false );
check( 'the part says where it came from: the theme, its name in both languages and its version - and nothing else', $tkSays === [ 'theme' => 'tk-src', 'name' => [ 'de_DE' => 'Probe tk-src', 'en_US' => 'Probe tk-src' ], 'version' => '2.0.0' ] );
Theme::maintenance( $tk, false );
$tkOnce = $tkDigest();
$tkIds = States::ids( $tk );
Theme::take( $tk, 'own', 'tk-src', 'parts/section', $tkStamp(), false );
check( 'the part taken twice is the same bytes the second time (the second change saves a state of its own)', $tkDigest() === $tkOnce && count( States::ids( $tk ) ) === min( 10, count( $tkIds ) + 1 ) );

echo "\n- a look is soft: no state, the source on the entry, a taken word is exists\n";

Theme::write( $tk, [ 'parts/section/looks/section-wrap.wide.css' => null, 'parts/section/looks/section-wrap.band.css' => null, 'parts/section/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0' ] ) ], $tkStamp() );
$tkIds = States::ids( $tk );
$look = 'parts/section/looks/section-wrap.wide.css';
$one = Theme::take( $tk, 'own', 'tk-src', $look, $tkStamp(), false );
$entry = $tkJson( 'parts/section/part.json' )['looks']['section-wrap']['wide'] ?? null;
check( 'a look is taken soft: no state is saved, the file is the source\'s, the entry carries the label of the source and its source, and the part itself no source', $one['problem'] === null && $one['hard'] === false && $one['state'] === '' && States::ids( $tk ) === $tkIds && ( $tkTree()[$look] ?? '' ) === $tkSrc[$look]
	&& $entry === [ 'label' => [ 'de_DE' => 'Breit', 'en_US' => 'Wide' ], 'source' => [ 'theme' => 'tk-src', 'name' => [ 'de_DE' => 'Probe tk-src', 'en_US' => 'Probe tk-src' ], 'version' => '2.0.0' ] ] && isset( $tkJson( 'parts/section/part.json' )['source'] ) === false );
$tkOnce = $tkDigest();
$reread = Theme::take( $tk, 'own', 'tk-src', $look, $tkStamp(), false );
check( 'a word that is taken is exists, with the look in its words, and nothing is written; any how but replace is the same', ( $reread['problem']['code'] ?? '' ) === 'exists' && ( $reread['problem']['params'] ?? [] ) === [ 'section-wrap.wide' ] && ( Theme::take( $tk, 'own', 'tk-src', $look, $tkStamp(), false, 'Replace' )['problem']['code'] ?? '' ) === 'exists' && $tkDigest() === $tkOnce );
// A look whose entry says more than a label is taken whole, with where it came from: the copy is the whole entry, so the check of the kernel decides. A key it takes - the ground - is kept; one it takes none of refuses the copy, nothing is written
$groundSrc = $tkSrc;
$groundPart = (array) json_decode( $groundSrc['parts/section/part.json'], true );
$groundPart['looks']['section-wrap']['wide']['ground'] = 'alt';
$groundSrc['parts/section/part.json'] = Store::form( 'parts/section/part.json', (string) json_encode( $groundPart ) );
$groundSrc['theme.json'] = str_replace( 'tk-src', 'tk-ground', $groundSrc['theme.json'] );
themeOwn( $tkPrivate, 'tk-ground', $groundSrc );
$oddSrc = $tkSrc;
$oddPart = (array) json_decode( $oddSrc['parts/section/part.json'], true );
$oddPart['looks']['section-wrap']['wide']['weight'] = 'heavy';
$oddSrc['parts/section/part.json'] = Store::form( 'parts/section/part.json', (string) json_encode( $oddPart ) );
$oddSrc['theme.json'] = str_replace( 'tk-src', 'tk-odd', $oddSrc['theme.json'] );
themeOwn( $tkPrivate, 'tk-odd', $oddSrc );
Theme::write( $tk, [ $look => null, 'parts/section/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0' ] ) ], $tkStamp() );
$tkOnce = $tkDigest();
$tkIds = States::ids( $tk );
$odd = Theme::take( $tk, 'own', 'tk-odd', $look, $tkStamp(), false );
check( 'a look whose entry has a key beside the label that the kernel takes none of is not thinned to its label: the copy is the whole entry, so the check of the kernel decides, and refuses it, nothing is written and no state is saved', $odd['problem'] !== null && $tkDigest() === $tkOnce && States::ids( $tk ) === $tkIds && isset( $tkJson( 'parts/section/part.json' )['looks']['section-wrap']['wide'] ) === false );
$grounded = Theme::take( $tk, 'own', 'tk-ground', $look, $tkStamp(), false );
check( 'a look whose entry has a ground is taken with it: the entry is the source\'s label and ground and where it came from, in this order, and no state is saved', $grounded['problem'] === null && States::ids( $tk ) === $tkIds
	&& array_keys( $tkJson( 'parts/section/part.json' )['looks']['section-wrap']['wide'] ?? [] ) === [ 'label', 'ground', 'source' ] && $tkJson( 'parts/section/part.json' )['looks']['section-wrap']['wide']['ground'] === 'alt' );
Theme::removeOwn( $tk, 'tk-odd' );
Theme::removeOwn( $tk, 'tk-ground' );
Theme::write( $tk, [ $look => ".section-wrap--look-wide { padding: 0; }\n", 'parts/section/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'looks' => [ 'section-wrap' => [ 'wide' => $entry ] ] ] ) ], $tkStamp() );
$replaced = Theme::take( $tk, 'own', 'tk-src', $look, $tkStamp(), false, 'replace' );
check( 'with how replace the look of the source takes the place of the one there', $replaced['problem'] === null && ( $tkTree()[$look] ?? '' ) === $tkSrc[$look] && $tkJson( 'parts/section/part.json' )['looks']['section-wrap']['wide'] === $entry );

echo "\n- a look of files that are not a theme's: takeLook() puts the look beside the looks of the part, soft\n";

$lookJson = (array) json_decode( $tkSrc['parts/section/part.json'], true );
$lookSays = [ 'theme' => 'pool-x', 'name' => [ 'de_DE' => 'Pool X', 'en_US' => 'Pool X' ], 'version' => '3.1.0' ];
Theme::write( $tk, [ $look => null, 'parts/section/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0' ] ) ], $tkStamp() );
$tkIds = States::ids( $tk );
$given = Theme::takeLook( $tk, $lookJson, $tkSrc[$look], $lookSays, $look, $tkStamp() );
$entry = $tkJson( 'parts/section/part.json' )['looks']['section-wrap']['wide'] ?? null;
check( 'a look that is given as a part.json and a css is taken soft: no state is saved, the file is the css given, and the entry has the label and the source it is told', $given['problem'] === null && $given['hard'] === false && $given['state'] === '' && States::ids( $tk ) === $tkIds
	&& ( $tkTree()[$look] ?? '' ) === $tkSrc[$look] && ( $entry['label'] ?? [] ) === ( $lookJson['looks']['section-wrap']['wide']['label'] ?? null ) && ( $entry['source'] ?? [] ) === $lookSays );
$tkOnce = $tkDigest();
check( 'a look the working theme has is exists, with the look in its words, and nothing is written', ( Theme::takeLook( $tk, $lookJson, $tkSrc[$look], $lookSays, $look, $tkStamp() )['problem']['code'] ?? '' ) === 'exists' && $tkDigest() === $tkOnce );
check( 'with how replace it is taken over the one there', Theme::takeLook( $tk, $lookJson, ".section-wrap--look-wide { padding: 1px; }\n", $lookSays, $look, $tkStamp(), 'replace' )['problem'] === null );
check( 'an entry that has no label (and so no look) and a path that is no look are missing and unknown, a stamp that is not the working theme\'s is changed - and none of them writes', ( Theme::takeLook( $tk, [ 'looks' => [ 'section-wrap' => [ 'wide' => [ 'ground' => 'alt' ] ] ] ], $tkSrc[$look], $lookSays, $look, $tkStamp(), 'replace' )['problem']['code'] ?? '' ) === 'missing'
	&& ( Theme::takeLook( $tk, $lookJson, 'x', $lookSays, 'parts/section/part.css', $tkStamp(), 'replace' )['problem']['code'] ?? '' ) === 'unknown'
	&& ( Theme::takeLook( $tk, $lookJson, $tkSrc[$look], $lookSays, $look, 'not the stamp', 'replace' )['problem']['code'] ?? '' ) === 'changed' && ( $tkTree()[$look] ?? '' ) === ".section-wrap--look-wide { padding: 1px; }\n" );
Theme::write( $tk, [ $look => ".section-wrap--look-wide { padding: 0; }\n", 'parts/section/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0', 'looks' => [ 'section-wrap' => [ 'wide' => $entry ] ] ] ) ], $tkStamp() );

echo "\n- a look that sets tokens: listed and taken with or without a css file\n";

// A source whose section has a look of tokens alone, one with tokens and css, and one that says only its label: the first two are looks of the source, the third is none
$tokSrc = themeFiles( 'tk-tok', '2.0.0', 'T' ) + $tkSrc;
$tokPart = (array) json_decode( $tokSrc['parts/section/part.json'], true );
$tokPart['looks']['section-wrap'] = [
	'wide'	=> [ 'label' => 'Wide', 'tokens' => [ 'section-wrap.space' => '4rem' ] ],
	'tall'	=> [ 'label' => 'Tall', 'tokens' => [ 'section-wrap.space' => '6rem' ] ],
	'bare'	=> [ 'label' => 'Bare' ],
];
$tokSrc['parts/section/part.json'] = Store::form( 'parts/section/part.json', (string) json_encode( $tokPart ) );
$tokSrc['parts/section/looks/section-wrap.tall.css'] = ".section-wrap--look-tall { margin: 0; }\n";
unset( $tokSrc['parts/section/looks/section-wrap.wide.css'] );
themeOwn( $tkPrivate, 'tk-tok', $tokSrc );
$tokRead = Theme::sourceParts( $tk, 'own', 'tk-tok' );
check( 'a look of tokens alone and a look with tokens and css are looks of a source; a look that says only its label, with no css, is none', $tokRead['problem'] === null && array_map( static fn( array $look ): string => $look['look'], array_column( $tokRead['parts'], 'looks', 'group' )['section'] ?? [] ) === [ 'tall', 'wide' ] );
check( 'tokened() is the one question the readers ask of an entry: a map with something in it', Theme::tokened( [ 'tokens' => [ 'a.b' => '1px' ] ] ) === true && Theme::tokened( [ 'tokens' => [] ] ) === false && Theme::tokened( [ 'label' => 'X' ] ) === false && Theme::tokened( [ 'tokens' => 'x' ] ) === false && Theme::tokened( 'x' ) === false );
Theme::write( $tk, [ $look => null, 'parts/section/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0' ] ) ], $tkStamp() );
$tokTaken = Theme::take( $tk, 'own', 'tk-tok', 'parts/section/looks/section-wrap.wide.css', $tkStamp() );
$tokEntry = $tkJson( 'parts/section/part.json' )['looks']['section-wrap']['wide'] ?? [];
check( 'a look of tokens alone is taken from a theme with its tokens and no file: the part.json is the one file written, and the entry keeps its keys in the order of the form', $tokTaken['problem'] === null && $tokTaken['written'] === [ 'parts/section/part.json' ]
	&& isset( $tkTree()['parts/section/looks/section-wrap.wide.css'] ) === false && array_keys( $tokEntry ) === [ 'label', 'tokens', 'source' ] && $tokEntry['tokens'] === [ 'section-wrap.space' => '4rem' ] );
$tokTaken = Theme::take( $tk, 'own', 'tk-tok', 'parts/section/looks/section-wrap.tall.css', $tkStamp() );
check( 'a look with tokens and css is taken with both', $tokTaken['problem'] === null && ( $tkTree()['parts/section/looks/section-wrap.tall.css'] ?? '' ) === ".section-wrap--look-tall { margin: 0; }\n" && ( $tkJson( 'parts/section/part.json' )['looks']['section-wrap']['tall']['tokens'] ?? [] ) === [ 'section-wrap.space' => '6rem' ] );
Theme::write( $tk, [ 'parts/section/part.json' => null, 'parts/section/looks/section-wrap.tall.css' => null ], $tkStamp() );
Theme::write( $tk, [ $look => null, 'parts/section/part.json' => (string) json_encode( [ 'contract' => 'basis@^1.0' ] ) ], $tkStamp() );

echo "\n- a block of the source is taken as a copy\n";

// A source with the blocks of the fixture: the one the working theme has under the same key, one it has not, one whose key a feature holds, and one with a key as long as a key may be
$tkBlocks = $tkSrc;
$tkLong = 'hero-with-a-key-as-long-as-a-key-may-bee';

foreach( [ 'hero-free', 'hero-full', $tkLong ] as $name )
	foreach( array_filter( $tkSrc, static fn( string $path ): bool => str_starts_with( $path, 'blocks/hero-probe/' ), ARRAY_FILTER_USE_KEY ) as $path => $bytes )
		$tkBlocks['blocks/'. $name. substr( $path, strlen( 'blocks/hero-probe' ) )] = $bytes;

$tkBlocks['theme.json'] = str_replace( 'tk-src', 'tk-blocks', $tkBlocks['theme.json'] );
themeOwn( $tkPrivate, 'tk-blocks', $tkBlocks );
check( 'the key of the long name is as long as a key may be', strlen( $tkLong ) === \Nino\Components::NAME_LENGTH );

$listed = Theme::sourceBlocks( $tk, 'own', 'tk-blocks' );
$one = array_column( $listed['blocks'], null, 'key' )['hero-free'] ?? [];
check( 'a source says its blocks by key: the name, the description, the category, the side, the variants with their labels, the looks of every template, the slots that have a picture - words only, no path of the disk and no bytes',
	$listed['problem'] === null && $listed['more'] === 0 && array_column( $listed['blocks'], 'key' ) === [ 'hero-free', 'hero-full', 'hero-probe', $tkLong ] && ( $one['reason'] ?? 'x' ) === '' && ( $one['side'] ?? '' ) === 'page' && ( $one['category'] ?? '' ) === 'intro'
	&& array_keys( $one['variants'] ?? [] ) === array_keys( (array) json_decode( $tkSrc['blocks/hero-probe/block.json'], true )['variants'] ) && ( $one['pictures'] ?? [] ) === [ 'background' ] && is_array( $one['looks'] ?? null ) === true && is_array( $one['name'] ?? null ) === true
	&& str_contains( (string) json_encode( $listed ), $tkPrivate ) === false && str_contains( (string) json_encode( $listed ), '<svg' ) === false );
check( '...a source that is none is the problem source, and a source with no block lists none', ( Theme::sourceBlocks( $tk, 'own', 'nothing' )['problem']['code'] ?? '' ) === 'source' && Theme::sourceBlocks( $tk, 'shipped', 'probe-ship' )['problem'] === null );

$tkBefore = $tkDigest();
$tkIds = States::ids( $tk );
check( 'a block the source has not is missing, a stamp that is not the working theme\'s is changed, a source that is none is source: nothing is written, no state is saved', ( Theme::take( $tk, 'own', 'tk-blocks', 'blocks/nothing', $tkStamp() )['problem']['code'] ?? '' ) === 'missing'
	&& ( Theme::take( $tk, 'own', 'tk-blocks', 'blocks/hero-free', 'not the stamp' )['problem']['code'] ?? '' ) === 'changed' && ( Theme::take( $tk, 'own', 'nothing', 'blocks/hero-free', $tkStamp() )['problem']['code'] ?? '' ) === 'source'
	&& $tkDigest() === $tkBefore && States::ids( $tk ) === $tkIds );

$free = Theme::take( $tk, 'own', 'tk-blocks', 'blocks/hero-free', $tkStamp() );
$copied = array_filter( $tkTree(), static fn( string $path ): bool => str_starts_with( $path, 'blocks/hero-free/' ), ARRAY_FILTER_USE_KEY );
check( 'a block whose key nothing holds is taken as it is called: every file of its folder - the template, the variants, the texts, the picture - is in the working theme with the bytes the source has, soft: no state, and the answer says the key it was taken as',
	$free['problem'] === null && $free['as'] === 'hero-free' && $free['hard'] === false && $free['state'] === '' && States::ids( $tk ) === $tkIds && array_keys( $copied ) === array_keys( array_filter( $tkBlocks, static fn( string $path ): bool => str_starts_with( $path, 'blocks/hero-free/' ), ARRAY_FILTER_USE_KEY ) )
	&& array_diff_key( $copied, [ 'blocks/hero-free/block.json' => 1 ] ) === array_diff_key( array_filter( $tkBlocks, static fn( string $path ): bool => str_starts_with( $path, 'blocks/hero-free/' ), ARRAY_FILTER_USE_KEY ), [ 'blocks/hero-free/block.json' => 1 ] )
	&& isset( $copied['blocks/hero-free/images/background.svg'], $copied['blocks/hero-free/variants/plain.tpl'] ) === true );
$freeJson = (array) json_decode( $copied['blocks/hero-free/block.json'] ?? '', true );
$srcJson = (array) json_decode( $tkBlocks['blocks/hero-free/block.json'], true );
check( 'the copy says where it comes from - the theme, its name and its version - and the source it was taken from before is not kept; the rest of block.json is the source\'s', ( $freeJson['source']['theme'] ?? '' ) === 'tk-blocks' && ( $freeJson['source']['version'] ?? '' ) === '2.0.0' && ( $srcJson['source']['theme'] ?? '' ) === 'nino'
	&& array_diff_key( $freeJson, [ 'source' => 1, 'name' => 1 ] ) === array_diff_key( $srcJson, [ 'source' => 1, 'name' => 1 ] ) );
check( '...the name of the block is held by another block - the block of the feature the key of which the source made it of - so the copy is given a free one, the name and 2 in each language, and the answer says it', $free['named'] !== '' && $free['named'] === $freeJson['name']
	&& $freeJson['name'] === array_map( static fn( string $text ): string => $text. ' 2', (array) $srcJson['name'] ) );
check( '...the kernel lists the copy as a block of the working theme with the variants of the source, and the picture of the slot', ( \Nino\Blocks::all( $tk )['hero-free']['origin'] ?? '' ) === 'theme' && array_keys( \Nino\Blocks::all( $tk )['hero-free']['variants'] ) === array_keys( \Nino\Blocks::all( $tk )['hero-probe']['variants'] )
	&& array_keys( \Nino\Blocks::all( $tk )['hero-free']['pictures'] ) === [ 'background' ] );

$twice = Theme::take( $tk, 'own', 'tk-blocks', 'blocks/hero-free', $tkStamp() );
$thrice = Theme::take( $tk, 'own', 'tk-blocks', 'blocks/hero-free', $tkStamp() );
check( 'a key that is taken - a block of the working theme - is taken as -2, and the next time as -3: the copy is a block of its own, the first stays as it was', $twice['as'] === 'hero-free-2' && $thrice['as'] === 'hero-free-3' && isset( $tkTree()['blocks/hero-free-2/block.tpl'], $tkTree()['blocks/hero-free-3/images/background.svg'] )
	&& ( $tkTree()['blocks/hero-free/block.json'] ?? '' ) === $copied['blocks/hero-free/block.json'] );
$probe = Theme::take( $tk, 'own', 'tk-blocks', 'blocks/hero-probe', $tkStamp() );
check( 'the block the working theme has under the key is taken as -2 as well', $probe['problem'] === null && $probe['as'] === 'hero-probe-2' && ( \Nino\Blocks::all( $tk )['hero-probe-2']['origin'] ?? '' ) === 'theme' );
$feature = Theme::take( $tk, 'own', 'tk-blocks', 'blocks/hero-full', $tkStamp() );
$displaced = array_values( array_filter( \Nino\Blocks::rejected( $tk ), static fn( string $why ): bool => str_contains( $why, '"theme"' ) === true ) );
check( 'a key that only a block of a feature holds is kept: the copy is hero-full, the block of the theme the register lists, and the block of the feature is the one the kernel refuses for the key of the block of "theme" - which it does not say, the key is the theme\'s by intent', $feature['problem'] === null && $feature['as'] === 'hero-full'
	&& ( \Nino\Blocks::all( $tk )['hero-full']['origin'] ?? '' ) === 'theme' && isset( \Nino\Blocks::all( $tk )['hero-full-2'] ) === false && count( $displaced ) === 1 && array_keys( \Nino\Blocks::rejected( $tk ) ) === [ 'basis/hero-full' ]
	&& ninoWarnings() === [] && ( \Nino\Blocks::rejected( $tk )['basis/hero-full'] ?? '' ) === 'the key is the one of the block of "theme" already' );
check( 'a key the working theme has a folder of that the kernel does not list as a block - a block of the project of that key hides it - and a folder of the project hold it as well', ( static function() use ( &$tk, $tkStamp, $tkPrivate ): bool {

	mkdir( $tkPrivate. '/blocks/hero-free-4', 0755, true );
	$next = Theme::take( $tk, 'own', 'tk-blocks', 'blocks/hero-free', $tkStamp() );

	// The kernel says of a folder that is no block that it does not list it: the one warning this section expects
	return is_dir( $tkPrivate. '/blocks/hero-free-4' ) === true && $next['as'] === 'hero-free-5' && ninoWarnings() === [ 'Blocks: block "hero-free-4" of "project": the folder has no block.json - not listed' ];
} )() );
$longOne = Theme::take( $tk, 'own', 'tk-blocks', 'blocks/'. $tkLong, $tkStamp() );
$longTwo = Theme::take( $tk, 'own', 'tk-blocks', 'blocks/'. $tkLong, $tkStamp() );
check( 'a key of the longest length is kept as it is, and its copy is cut so that the whole is a key still: at most 40 characters, ending in -2', $longOne['as'] === $tkLong && strlen( $longTwo['as'] ) <= \Nino\Components::NAME_LENGTH && str_ends_with( $longTwo['as'], '-2' ) === true && isset( \Nino\Blocks::all( $tk )[$longTwo['as']] ) === true );

// The folder of a block taken whole, and given back whole: takeFolder() puts the folder it is given where take() puts a block of a source - the same files, the same key, the same name, the same
// answer - and blockFolder() reads the folder of a block of the working theme the one way the theme is read
$folderOf = static fn( array $files, string $key ): array => array_combine( array_map( static fn( string $path ): string => substr( $path, strlen( 'blocks/'. $key. '/' ) ), array_keys( array_filter( $files, static fn( string $path ): bool => str_starts_with( $path, 'blocks/'. $key. '/' ), ARRAY_FILTER_USE_KEY ) ) ), array_values( array_filter( $files, static fn( string $path ): bool => str_starts_with( $path, 'blocks/'. $key. '/' ), ARRAY_FILTER_USE_KEY ) ) );
$poolFolder = $folderOf( $tkBlocks, 'hero-free' );
$says = (array) ( $freeJson['source'] ?? [] );
$viaTake = Theme::take( $tk, 'own', 'tk-blocks', 'blocks/hero-free', $tkStamp() );
$takenFiles = $folderOf( $tkTree(), (string) $viaTake['as'] );
$viaFolder = Theme::takeFolder( $tk, $poolFolder, $says, 'hero-free', $tkStamp() );
$folderFiles = $folderOf( $tkTree(), (string) $viaFolder['as'] );
$takenJson = (array) json_decode( $takenFiles['block.json'] ?? '', true );
$folderJson = (array) json_decode( $folderFiles['block.json'] ?? '', true );
$nextOf = static fn( string $as ): string => 'hero-free-'. ( (int) substr( $as, (int) strrpos( $as, '-' ) + 1 ) + 1 );

check( 'takeFolder() writes the files that take() writes of the same block: every file of the folder with the bytes it has, under the next key that is free, and block.json says the source it was given - the answer has the keys of the answer of take()',
	$viaTake['problem'] === null && $viaFolder['problem'] === null && $viaFolder['as'] === $nextOf( (string) $viaTake['as'] ) && array_keys( $folderFiles ) === array_keys( $takenFiles ) && array_keys( $folderFiles ) === array_keys( $poolFolder )
	&& array_diff_key( $folderFiles, [ 'block.json' => 1 ] ) === array_diff_key( $takenFiles, [ 'block.json' => 1 ] ) && ( $folderJson['source'] ?? null ) === $says && ( $takenJson['source'] ?? null ) === $says
	&& array_keys( $viaFolder ) === array_keys( $viaTake ) && $viaFolder['hard'] === false && $viaFolder['state'] === '' && $viaFolder['written'] !== [] && $viaFolder['path'] === 'blocks/hero-free' && $viaFolder['source'] === null );
$numbered = static fn( array $name ): array => array_map( static fn( string $text ): array => [ preg_replace( '/ [0-9]+$/D', '', $text ), (int) substr( $text, (int) strrpos( $text, ' ' ) + 1 ) ], $name );
check( '...the name is the one take() gives: the name of the block and the first number behind it that no block holds, in each language - the next one after the copy that take() made - and the answer says it',
	$viaFolder['named'] !== '' && $viaFolder['named'] === $folderJson['name'] && array_column( $numbered( $folderJson['name'] ), 0 ) === array_values( (array) $srcJson['name'] ) && array_column( $numbered( $takenJson['name'] ), 0 ) === array_values( (array) $srcJson['name'] )
	&& array_map( static fn( array $one ): int => $one[1] - 1, $numbered( $folderJson['name'] ) ) === array_map( static fn( array $one ): int => $one[1], $numbered( $takenJson['name'] ) ) && array_diff_key( $folderJson, [ 'name' => 1 ] ) === array_diff_key( $takenJson, [ 'name' => 1 ] ) );

$first = Theme::takeFolder( $tk, $poolFolder, $says, 'pool-block', $tkStamp() );
$second = Theme::takeFolder( $tk, $poolFolder, $says, 'pool-block', $tkStamp() );
check( 'a key that nothing holds is the key of the block, and the next one of it is -2: a folder is taken twice as two blocks', $first['as'] === 'pool-block' && $second['as'] === 'pool-block-2' && isset( $tkTree()['blocks/pool-block/block.tpl'], $tkTree()['blocks/pool-block-2/images/background.svg'] ) );

// What holds a key besides a feature: a block of the project the kernel lists, a folder of the project that is no block, a block of the working theme that a block of the project of its key displaces - the kernel
// refuses each under project/ or theme/ - and a block of the working theme. The key of a copy of such a key is numbered; a key only a feature holds is the copy's own
foreach( [ 'pj-listed', 'th-bad' ] as $project )
	foreach( $poolFolder as $name => $bytes ) {
		is_dir( dirname( $tkPrivate. '/blocks/'. $project. '/'. $name ) ) === true || mkdir( dirname( $tkPrivate. '/blocks/'. $project. '/'. $name ), 0755, true );
		file_put_contents( $tkPrivate. '/blocks/'. $project. '/'. $name, $bytes );
	}

mkdir( $tkPrivate. '/blocks/pj-bad', 0755, true );
file_put_contents( $tkPrivate. '/blocks/pj-bad/note.txt', 'no block' );
$tkHeld = Theme::write( $tk, array_combine( array_map( static fn( string $name ): string => 'blocks/th-bad/'. $name, array_keys( $poolFolder ) ), array_values( $poolFolder ) ), $tkStamp() );
$keptKeys = [ 'pj-listed' => Theme::takeFolder( $tk, $poolFolder, $says, 'pj-listed', $tkStamp() )['as'], 'pj-bad' => Theme::takeFolder( $tk, $poolFolder, $says, 'pj-bad', $tkStamp() )['as'], 'th-bad' => Theme::takeFolder( $tk, $poolFolder, $says, 'th-bad', $tkStamp() )['as'] ];
$refusedBy = array_map( static fn( string $where ): string => (string) strtok( $where, '/' ), array_keys( array_filter( \Nino\Blocks::rejected( $tk ), static fn( string $why, string $where ): bool => in_array( substr( $where, (int) strrpos( $where, '/' ) + 1 ), [ 'pj-bad', 'th-bad' ], true ) === true, ARRAY_FILTER_USE_BOTH ) ) );
sort( $refusedBy );
$numFirst = Theme::takeFolder( $tk, $poolFolder, $says, 'num-key', $tkStamp() );
$numSecond = Theme::takeFolder( $tk, $poolFolder, $says, 'num-key', $tkStamp() );
check( 'a copy of a key the working theme holds does not take the numbered key that a block of a feature holds: num-key is kept, the next copy is num-key-3, and the block of the feature under num-key-2 is listed as it is', $numFirst['as'] === 'num-key' && $numSecond['as'] === 'num-key-3'
	&& ( \Nino\Blocks::all( $tk )['num-key-2']['origin'] ?? '' ) === 'probe' && isset( \Nino\Blocks::rejected( $tk )['probe/num-key-2'] ) === false );

check( 'a key that a block of the project holds, one that a folder of the project holds which is no block, and one that the block of the working theme holds which the block of the project displaces, are numbered: the copy is -2 of each - the kernel refused the folder under project/ and the block under theme/',
	$tkHeld['problem'] === null && ( \Nino\Blocks::all( $tk )['pj-listed']['origin'] ?? '' ) === 'project' && $refusedBy === [ 'project', 'theme' ] && $keptKeys === [ 'pj-listed' => 'pj-listed-2', 'pj-bad' => 'pj-bad-2', 'th-bad' => 'th-bad-2' ]
	&& ( static function(): bool {

		$said = ninoWarnings();

		// The folder of the project that is no block is said once; the block of the theme that the block of the project displaces is the project's by intent and is not said
		return count( array_filter( $said, static fn( string $line ): bool => str_starts_with( $line, 'Blocks: block "pj-bad" of "project": ' ) === true ) ) === 1
			&& array_filter( $said, static fn( string $line ): bool => str_contains( $line, 'block "th-bad"' ) === true ) === [];
	} )() );

$tkBefore = $tkDigest();
$tkIds = States::ids( $tk );
$badSays = [ [], [ 'theme' => 'tk-blocks', 'name' => (array) $says['name'] ], $says + [ 'more' => 'x' ], [ 'theme' => 'Tk Blocks' ] + $says, [ 'version' => 'x' ] + $says ];
$refused = array_map( static fn( array $bad ): string => (string) ( Theme::takeFolder( $tk, $poolFolder, $bad, 'hero-free', $tkStamp() )['problem']['code'] ?? '' ), $badSays );
$lacking = array_diff_key( $poolFolder, [ 'block.tpl' => 1 ] );
check( 'a source that is none - not the three words of a theme, a key that is no key, a version that is none - is the problem source and nothing is written; a folder with no block.tpl or a block.json that is no object is missing, and a stamp that is not the working theme\'s is changed',
	$refused === array_fill( 0, count( $badSays ), 'source' ) && ( Theme::takeFolder( $tk, $lacking, $says, 'hero-free', $tkStamp() )['problem']['code'] ?? '' ) === 'missing'
	&& ( Theme::takeFolder( $tk, [ 'block.json' => '[1', 'block.tpl' => 'x' ], $says, 'hero-free', $tkStamp() )['problem']['code'] ?? '' ) === 'missing' && ( Theme::takeFolder( $tk, $poolFolder, $says, 'hero-free', 'not the stamp' )['problem']['code'] ?? '' ) === 'changed'
	&& $tkDigest() === $tkBefore && States::ids( $tk ) === $tkIds );

$byHand = Store::dir( $tk ). '/blocks/hero-free/.note';
file_put_contents( $byHand, 'by hand' );
$read = Theme::blockFolder( $tk, 'hero-free' );
unlink( $byHand );
check( 'blockFolder() is the files of blocks/<key>/ of the working theme, the path below the folder and the bytes, and a path that begins with a dot is not among them; a key the theme has no folder of is []',
	$read === $folderOf( $tkTree(), 'hero-free' ) && isset( $read['block.json'], $read['block.tpl'], $read['images/background.svg'], $read['variants/plain.tpl'] ) === true && array_filter( array_keys( $read ), static fn( string $path ): bool => str_contains( $path, '.note' ) === true ) === []
	&& Theme::blockFolder( $tk, 'nothing-here' ) === [] && Theme::blockFolder( $tk, '' ) === [] );
check( 'a key that is no key of a block names no folder: .., a path through a folder of another block, ., a path of two parts, a subfolder of a block and an absolute path give [] - nothing of the working theme beside the folder of a block is read',
	array_filter( array_map( static fn( string $odd ): array => Theme::blockFolder( $tk, $odd ), [ '..', 'hero-free/../hero-probe', '.', 'a/b', '/etc', 'hero-free/', 'hero-free/images', 'hero-free/text' ] ) ) === [] );
$reread = Theme::takeFolder( $tk, Theme::blockFolder( $tk, 'hero-free' ), $says, 'hero-reread', $tkStamp() );
$rereadFiles = $folderOf( $tkTree(), (string) $reread['as'] );
check( '...what blockFolder() gives is what takeFolder() takes: the folder of a block, read and put in, is a block with the same files - block.json has the source it was given and the name of a copy',
	$reread['problem'] === null && $reread['as'] === 'hero-reread' && array_keys( $rereadFiles ) === array_keys( $read ) && array_diff_key( $rereadFiles, [ 'block.json' => 1 ] ) === array_diff_key( $read, [ 'block.json' => 1 ] )
	&& array_diff_key( (array) json_decode( $rereadFiles['block.json'], true ), [ 'name' => 1 ] ) === array_diff_key( (array) json_decode( $read['block.json'], true ), [ 'name' => 1 ] ) );

// A path of the folder that goes up, stands on itself or is empty is no path of a block, though it names a file a block has once it is cleaned: the kernel refuses it and nothing is written - not in the folder of the block, not beside it
$tkBefore = $tkDigest();
$tkIds = States::ids( $tk );
$outside = static fn(): array => [ is_file( $tkPrivate. '/data/theme/evil.txt' ), is_file( $tkPrivate. '/data/theme/current/blocks/evil.txt' ), is_file( $tkPrivate. '/data/theme/current/evil.txt' ), is_dir( $tkPrivate. '/data/theme/current/blocks/hero-bad' ) ];
$codes = [];

foreach( [ '../evil.txt', 'a/../../evil.txt', './evil.txt', 'sub/./evil.txt', 'sub//evil.txt', '.evil', 'x/../block.tpl', 'images/../images/background.svg', './block.json', 'text//de_DE.json' ] as $bad ) {

	$told = Theme::takeFolder( $tk, $poolFolder + [ $bad => 'x' ], $says, 'hero-bad', $tkStamp() );
	$codes[] = $told['problem']['code'] ?? '';
	$codes[] = $told['as'] === '' && $told['written'] === [] ? 'nothing' : 'written';
}

check( 'a folder with a path that goes up, one that stands on itself, an empty one or a hidden one is refused with a code and nothing is written - no file of the working theme changes, no state is saved, and nothing is made beside the folder of the block',
	$codes === array_merge( ...array_fill( 0, 10, [ 'not-allowed', 'nothing' ] ) ) && $tkDigest() === $tkBefore && States::ids( $tk ) === $tkIds && $outside() === [ false, false, false, false ] );

$partsOf = Theme::blockParts( $poolFolder );
check( 'blockParts() is what the kernel is given to check a block by: block.json and block.tpl as they are written, the text of each language, the picture by the name of its file and each variant by its name - and the kernel takes it',
	$partsOf === [ 'json' => $tkBlocks['blocks/hero-free/block.json'], 'tpl' => $tkBlocks['blocks/hero-free/block.tpl'], 'texts' => [ 'de_DE' => $tkBlocks['blocks/hero-free/text/de_DE.json'], 'en_US' => $tkBlocks['blocks/hero-free/text/en_US.json'] ],
		'pictures' => [ 'background.svg' => $tkBlocks['blocks/hero-free/images/background.svg'] ], 'variants' => [ 'image-compact' => $tkBlocks['blocks/hero-free/variants/image-compact.tpl'], 'plain' => $tkBlocks['blocks/hero-free/variants/plain.tpl'] ] ]
	&& is_array( \Nino\Blocks::validate( $tk, 'hero-free', $partsOf ) ) === true && Theme::blockParts( [] ) === [ 'json' => '', 'tpl' => '', 'texts' => [], 'pictures' => [], 'variants' => [] ] );

// A block the check of the kernel refuses is refused whole
$tkBroken = $tkSrc;
$tkBroken['theme.json'] = str_replace( 'tk-src', 'tk-broken', $tkBroken['theme.json'] );
$tkBroken['blocks/hero-broken/block.json'] = $tkSrc['blocks/hero-probe/block.json'];
$tkBroken['blocks/hero-broken/block.tpl'] = $tkSrc['blocks/hero-probe/block.tpl'];
themeOwn( $tkPrivate, 'tk-broken', $tkBroken );
$tkBefore = $tkDigest();
$broken = Theme::take( $tk, 'own', 'tk-broken', 'blocks/hero-broken', $tkStamp() );
$reason = array_column( Theme::sourceBlocks( $tk, 'own', 'tk-broken' )['blocks'], 'reason', 'key' )['hero-broken'] ?? '';
check( 'a block the kernel does not take - it has no texts - is refused whole with the kernel\'s words and nothing is written; the list of the source says why', $broken['problem'] !== null && $broken['as'] === '' && $tkDigest() === $tkBefore && $reason !== '' );
Theme::removeOwn( $tk, 'tk-broken' );
Theme::removeOwn( $tk, 'tk-blocks' );

echo "\n- the copy is own goods\n";

$tkAfter = $tkDigest();
check( 'the source is deleted afterwards and the working theme is the same bytes: nothing of it follows the source', Theme::removeOwn( $tk, 'tk-src' )['problem'] === null && is_dir( $tkPrivate. '/data/theme/own/tk-src' ) === false && $tkDigest() === $tkAfter );

// A source the check of the kernel refuses is refused whole: a part with a css the rule of the kernel does not take
$tkBad = $tkSrc;
$tkBad['theme.json'] = Store::form( 'theme.json', (string) json_encode( [ 'key' => 'tk-bad' ] + (array) json_decode( $tkSrc['theme.json'], true ) ) );
$tkBad['parts/section/part.css'] = ".section-wrap { background: url(x.png); }\n";
themeOwn( $tkPrivate, 'tk-bad', $tkBad );
$tkBefore = $tkDigest();
$refused = Theme::take( $tk, 'own', 'tk-bad', 'parts/section', $tkStamp(), false );
check( 'a part whose css the check of the kernel refuses is refused whole, with a problem and the working theme in the same bytes', ( $refused['problem'] ?? null ) !== null && $tkDigest() === $tkBefore );
check( 'no section of this suite raised a warning', ninoWarnings() === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nT. The roles of the brand that the working theme paints\n";

$ro = ninoSandbox( 'theme-roles' );

foreach( [ 'basis', 'design', 'probe', 'theme' ] as $key )
	\Nino\Features::activate( $ro, $key );

\Nino\Filesystem::putFileContent( $ro, '/assets/style.css', ".site-rule { margin: 0; }\n" );
$ro['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $ro, '/config.php', [] )['/nino/modules'] ?? [] );
themeRestart( $ro );
ninoWarnings();

$design = \Nino\Modules\Design::class;
check( 'where there is no working theme nobody answers the hook of the roles - Theme registers it with its other hooks, and a project that is no theme website has none of them - and Design says null', Theme::working( $ro ) === false
	&& \Nino\Callbacks::registered( $ro, \Nino\Modules\Design::ROLES ) === [] && $design::roles( $ro ) === null );

// Every case is a theme built whole, and the answer is asked for after it: nothing is kept between two answers
$roles = static function( array $changes ) use ( &$ro, $design ): ?array {

	$files = themeFiles( 'probe-one' );

	foreach( $changes as $path => $bytes )
		$files[$path] = $bytes;

	$put = themePut( $ro, $files );
	themeRestart( $ro );

	return $put['problem'] === null ? $design::roles( $ro ) : [ 'problem', (string) json_encode( $put['problem'] ) ];
};
$tone = static fn( string $name ): string => str_replace( 'size="l"]', 'size="l" tone="'. $name. '"]', (string) file_get_contents( $features. '/Basis/blocks/hero-full/block.tpl' ) );
$plain = static fn( string $name ): string => str_replace( 'size="l"]', 'size="l" tone="'. $name. '"]', (string) file_get_contents( $features. '/Basis/blocks/hero-full/variants/plain.tpl' ) );

check( 'a theme with one rule on the ink and a token on the accent, and no second colour anywhere, answers the empty list: somebody answers, and paints no second colour', $roles( [] ) === [] && ninoWarnings() === [] && \Nino\Callbacks::registered( $ro, \Nino\Modules\Design::ROLES ) !== [] );
check( 'a rule in the css of the theme that has a var() of --brand-second answers second', $roles( [ 'theme.css' => ".theme-note { color: var(--brand-second); }\n" ] ) === [ 'second' ] );
check( 'so does --brand-on-second, the colours they are made of and the two values of the brand: one of the six names, in a var() with or without a fallback', array_values( array_unique( array_map( static fn( string $name ): array => $roles( [ 'theme.css' => ".theme-note { color: var(--brand-". $name. ", red); }\n" ] ) ?? [], [ 'on-second', 'second-base', 'on-second-base', 'color-2', 'on-color-2' ] ), SORT_REGULAR ) ) === [ [ 'second' ] ] );
check( 'a token of the kind colour set to second in a part is a use: the compiler writes var(--brand-second) for it', $roles( [ 'parts/probe/part.json' => str_replace( '"probe-box.ink": "accent"', '"probe-box.ink": "second"', themeFiles( 'probe-one' )['parts/probe/part.json'] ) ] ) === [ 'second' ] );
check( 'a rule in a part and one in a look of a part is a use as well - the built sheet has them all', $roles( [ 'parts/section/part.css' => ".section-wrap { background: var(--brand-second); }\n" ] ) === [ 'second' ] && $roles( [ 'parts/section/looks/section-wrap.band.css' => ".section-wrap--look-band { color: var(--brand-on-second); }\n" ] ) === [ 'second' ] );

$unused = [
	'a comment'							=> [ 'theme.css' => "/* .theme-note { color: var(--brand-second); } */\n.theme-note { color: var(--brand-ink); }\n" ],
	'the colour of the first'	=> [ 'theme.css' => ".theme-note { color: var(--brand-color-1); background: var(--brand-accent); }\n" ],
	'a token on the accent'		=> [ 'parts/probe/part.json' => str_replace( '"probe-box.ink": "accent"', '"probe-box.ink": "ink-quiet"', themeFiles( 'probe-one' )['parts/probe/part.json'] ) ],
	'a block of the quiet tone'	=> [ 'blocks/hero-probe/block.tpl' => $tone( 'quiet' ), 'blocks/hero-probe/variants/plain.tpl' => $plain( 'primary' ) ],
];
$silent = [];

foreach( $unused as $what => $changes )
	$silent[$what] = $roles( $changes ) === [];

check( 'a comment, the first colour, another role and a block of another tone are no use of the second colour: '. implode( ', ', array_keys( $silent ) ), array_values( array_unique( $silent ) ) === [ true ] && ninoWarnings() === [] );

// The theme that ships with the feature, as it is delivered: it paints no second colour, in its parts, its looks and its blocks
$shipped = \Nino\Packages::read( \Nino\Packages::THEME, dirname( __DIR__ ). '/install/data/theme/start' );
$put = themePut( $ro, $shipped['files'] );
themeRestart( $ro );
check( 'the theme Nino that the feature delivers answers the empty list: its css, its parts and its looks and its blocks name no second colour', $shipped['problem'] === null && count( $shipped['files'] ) > 5 && $put['problem'] === null && $design::roles( $ro ) === []
	&& str_contains( (string) file_get_contents( ninoSandboxDir( $ro ). '/private/assets/theme.css' ), '--brand-' ) === true && ninoWarnings() === [] );

// A definition of the second colour is no use of it. The checker of a theme refuses one in its css, so the built sheet is given one by hand - what a sheet that was changed
// on the disk holds - and the answer is read from it
$roles( [] );
$built = (string) file_get_contents( ninoSandboxDir( $ro ). '/private/assets/theme.css' );
file_put_contents( ninoSandboxDir( $ro ). '/private/assets/theme.css', $built. ":root { --brand-second: #112233; --brand-on-second: #ffffff; --brand-color-2: #112233; --brand-second-base: red; }\n" );
clearstatcache();
check( 'a definition of the second colour in the built sheet is no use of it', $design::roles( $ro ) === [] && str_contains( (string) file_get_contents( ninoSandboxDir( $ro ). '/private/assets/theme.css' ), '--brand-second-base: red' ) === true );
file_put_contents( ninoSandboxDir( $ro ). '/private/assets/theme.css', $built. ".by-hand { color: var(--brand-second-base); }\n" );
clearstatcache();
check( 'and a var() of it that stands in a sheet that was changed by hand is one', $design::roles( $ro ) === [ 'second' ] );

check( 'a block of the working theme that names tone="secondary" - in block.tpl - answers second, although a block has no css', $roles( [ 'blocks/hero-probe/block.tpl' => $tone( 'secondary' ) ] ) === [ 'second' ] );
check( 'so does a variant of a block', $roles( [ 'blocks/hero-probe/variants/plain.tpl' => $plain( 'secondary' ) ] ) === [ 'second' ] );

// The gradients: the word of a gradient is answered where the sheet the website reads paints it, or a block of the theme puts a component on it
// Basis offers no gradient as the ground of a component yet, so that the checker of a theme refuses a block that names one: the file is put there by hand, as a theme of a
// newer Basis would have it, after a valid theme was written - what the answer reads is the file as it stands
$byHand = static function( string $path, string $bytes ) use ( &$ro, $design ): ?array {
	file_put_contents( ninoSandboxDir( $ro ). '/private/data/theme/current/'. $path, $bytes );
	clearstatcache();

	return $design::roles( $ro );
};
$ground = static fn( string $name ): string => str_replace( 'ground="dark"', 'ground="'. $name. '"', (string) file_get_contents( $features. '/Basis/blocks/hero-full/block.tpl' ) );
$groundPlain = static fn( string $name ): string => str_replace( 'ground="dark"', 'ground="'. $name. '"', (string) file_get_contents( $features. '/Basis/blocks/hero-full/variants/plain.tpl' ) );

check( 'a rule in the css of the theme that has a var() of --page-gradient-1 answers gradient-1, and one of --page-gradient-2 answers gradient-2', $roles( [ 'theme.css' => ".theme-note { background: var(--page-gradient-1); }\n" ] ) === [ 'gradient-1' ]
	&& $roles( [ 'theme.css' => ".theme-note { background: var(--page-gradient-2, none); }\n" ] ) === [ 'gradient-2' ] );
check( 'a class of the ground of a component, --ground-gradient-<n>, in the css of the theme is a use of that gradient', $roles( [ 'theme.css' => ".card--ground-gradient-2 { color: red; }\n" ] ) === [ 'gradient-2' ] );
check( 'a token of the kind gradient that a part sets to gradient-1 is a use: the compiler writes var(--page-gradient-1) for it', $roles( [ 'parts/probe/part.json' => str_replace( '"probe-box.ink": "accent"', '"probe-box.ink": "accent", "probe-box.fill": "gradient-1"', themeFiles( 'probe-one' )['parts/probe/part.json'] ) ] ) === [ 'gradient-1' ] );
$roles( [ 'blocks/hero-probe/block.tpl' => $tone( 'quiet' ), 'blocks/hero-probe/variants/plain.tpl' => $plain( 'primary' ) ] );
check( 'a block of the working theme that names ground="gradient-2" answers gradient-2, in block.tpl and in a variant', $byHand( 'blocks/hero-probe/block.tpl', $ground( 'gradient-2' ) ) === [ 'gradient-2' ]
	&& $byHand( 'blocks/hero-probe/block.tpl', $ground( 'dark' ) ) === [] && $byHand( 'blocks/hero-probe/variants/plain.tpl', $groundPlain( 'gradient-1' ) ) === [ 'gradient-1' ] );
$byHand( 'blocks/hero-probe/block.tpl', $ground( 'gradient-2' ) );
file_put_contents( ninoSandboxDir( $ro ). '/private/assets/theme.css', (string) file_get_contents( ninoSandboxDir( $ro ). '/private/assets/theme.css' ). ".theme-note { background: var(--page-gradient-1); }\n" );
check( 'the second colour and the gradients are answered together: behind the colours, in the order of the words, and the answers of the others stay', $byHand( 'blocks/hero-probe/variants/plain.tpl', $plain( 'secondary' ) ) === [ 'second', 'gradient-1', 'gradient-2' ] );
$roles( [] );

$noGradient = [
	'a comment'								=> [ 'theme.css' => "/* .theme-note { background: var(--page-gradient-1); } */\n.theme-note { color: var(--brand-ink); }\n" ],
	'the switch of a gradient'	=> [ 'theme.css' => ".theme-note { background: var(--page-gradient-1-off); }\n" ],
];
$silent = [];

foreach( $noGradient as $what => $changes )
	$silent[$what] = $roles( $changes ) === [];

check( 'a comment and the switch of a gradient are no use of a gradient: '. implode( ', ', array_keys( $silent ) ), array_values( array_unique( $silent ) ) === [ true ] && ninoWarnings() === [] );

// The answer is made at each asking: the theme that painted it and the one that does not, one after the other, from the same working theme
$roles( [ 'theme.css' => ".theme-note { color: var(--brand-second); }\n" ] );
$was = $design::roles( $ro );
$after = $roles( [] );
check( 'the answer is made at each asking, from the files as they are: the theme that reads the second colour, then one that does not', $was === [ 'second' ] && $after === [] );

// The answers of the others stay: Theme adds to the list it is handed
\Nino\Callbacks::registerCallback( $ro, \Nino\Modules\Design::ROLES, static function( array &$appData, mixed &$args ): array { return [ 'accent' ]; }, 1 );
check( 'Theme adds to what the answerers before it said, and Design gives the roles in the order of their words', $roles( [] ) === [ 'accent' ] && $roles( [ 'theme.css' => ".theme-note { color: var(--brand-second); }\n" ] ) === [ 'accent', 'second' ] );
check( 'no answer of this section raised a warning', ninoWarnings() === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nU. The looks of the page\n";

$pl = ninoSandbox( 'theme-page-looks' );
$plDir = ninoSandboxDir( $pl );
$plPrivate = $plDir. '/private';
$plSheet = $plPrivate. '/assets/theme.css';
$plLooksFile = $plPrivate. '/data/theme/live/looks.php';

foreach( [ 'basis', 'design', 'probe', 'theme' ] as $key )
	\Nino\Features::activate( $pl, $key );

$pl['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $pl, '/config.php', [] )['/nino/modules'] ?? [] );
themeRestart( $pl );
\Nino\Csrf::init( $pl );
\Nino\Modules\Template::init( $pl );
ninoWarnings();
ninoUser( $pl, 'looks@example.com', [ Theme::PERM ] );

// A theme with three looks of the page: narrow sets two values and has css that sets a token of a component, dark stands on a ground and has css, quiet is hidden and sets a value
// that is no token and a value that is none. Narrow is the standard
$plFiles = themeFiles( 'probe-pages' );
$plPart = (array) json_decode( $plFiles['parts/page/part.json'], true );
$plPart['looks']['page'] = [
	'narrow'	=> [ 'label' => $words( 'Schmal', 'Narrow' ), 'tokens' => [ 'width' => '70%', 'space-1' => '150%' ] ],
	'dark'		=> [ 'label' => $words( 'Dunkel', 'Dark' ), 'ground' => 'dark' ],
	'quiet'		=> [ 'label' => 'Quiet', 'hidden' => true, 'tokens' => [ 'nothing' => '1rem', 'weight-title' => '650' ] ],
];
$plPart['standard'] = [ 'page' => 'narrow' ];
$plFiles['parts/page/part.json'] = $json( $plPart );
$plFiles['parts/page/looks/page.dark.css'] = ":root.page--look-dark { color-scheme: dark; }\n.page--look-dark .section-wrap { border: 0; }\n";
$plFiles['parts/page/looks/page.narrow.css'] = ".page--look-narrow .button { --button-radius: 0; }\n";
$plPut = themePut( $pl, $plFiles );
themeRestart( $pl );
$plCss = (string) file_get_contents( $plSheet );
$plReport = Theme::report( $pl );

check( 'a theme with looks of the page is a theme to the kernel, and builds', \Nino\Packages::check( $pl, 'theme', $plFiles ) === null && $plPut['problem'] === null && Compiler::isOwn( $plCss ) === true );

$plOrder = [ strpos( $plCss, ':root {' ), strpos( $plCss, ':root.page--look-narrow {' ), strpos( $plCss, ':root {', (int) strpos( $plCss, ':root.page--look-narrow {' ) ), strpos( $plCss, '/* part probe */' ), strpos( $plCss, '/* look section-wrap.band */' ), strpos( $plCss, '/* theme.css */' ), strpos( $plCss, '/* page look dark */' ), strpos( $plCss, '/* page look narrow */' ) ];
check( 'the stylesheet has the values of each look of the page in a rule of its own behind the :root of the tokens of the page, by the name of the look, and the css of each look after the theme.css, by the name of the look',
	$plOrder[0] === strpos( $plCss, ':root' ) && min( $plOrder ) > 0 && $plOrder === array_values( array_filter( $plOrder, static fn( int|false $at ): bool => $at !== false ) ) && $plOrder[0] < $plOrder[1] && $plOrder[1] < $plOrder[2] && $plOrder[2] < $plOrder[3] && $plOrder[3] < $plOrder[4] && $plOrder[4] < $plOrder[5]
	&& $plOrder[5] < $plOrder[6] && $plOrder[6] < $plOrder[7] && substr( $plCss, $plOrder[6] ) === "/* page look dark */\n:root.page--look-dark { color-scheme: dark; }\n.page--look-dark .section-wrap { border: 0; }\n\n/* page look narrow */\n.page--look-narrow .button { --button-radius: 0; }\n" );
check( '...with the value written as the value of a token of the page is, and the factor of the brand that the token has at :root: a share of the width of the page, and a space with the factor of the space',
	str_contains( $plCss, ":root.page--look-narrow {\n\t--page-width: calc( ( 72rem ) * 0.7 );\n\t--page-space-1: calc( ( .25rem ) * 1.5 * var(--brand-scale-space) );\n}" ) === true );
check( 'a token that is none and a value that its kind refuses are left out and named with the look; a look with nothing that can be written has no rule', $plReport['dropped'] === [
	[ 'part' => 'page', 'token' => 'nothing', 'value' => '1rem', 'why' => 'token', 'look' => 'page.quiet' ], [ 'part' => 'page', 'token' => 'weight-title', 'value' => '650', 'why' => 'value', 'look' => 'page.quiet' ],
] && str_contains( $plCss, 'page--look-quiet' ) === false );

$plLooks = include $plLooksFile;
check( 'looks.php has an entry for the page in the form of a component: the looks with their labels, the ground of each that stands on one, the looks that are hidden, and the standard',
	$plLooks['page'] === [ 'looks' => [ 'dark' => $words( 'Dunkel', 'Dark' ), 'narrow' => $words( 'Schmal', 'Narrow' ), 'quiet' => 'Quiet' ], 'grounds' => [ 'dark' => 'dark' ], 'hidden' => [ 'quiet' ], 'standard' => 'narrow' ] );
check( '...and the kernel is answered from it: the looks, the standard, the grounds and the hidden looks of the page',
	\Nino\Components::pageLooks( $pl ) === [ 'standard' => 'narrow', 'looks' => [ 'dark' => $words( 'Dunkel', 'Dark' ), 'narrow' => $words( 'Schmal', 'Narrow' ), 'quiet' => 'Quiet' ], 'grounds' => [ 'dark' => 'dark' ], 'hidden' => [ 'quiet' ] ] && ninoWarnings() === [] );

// A page of the website, drawn by a request: the class is on the <html>, the ground is on the <body>
\Nino\Filesystem::putFileContent( $pl, '/templates/html-header.tpl', "<!DOCTYPE html>\n<html lang=\"de\"><head><title>t</title></head><body>" );
\Nino\Filesystem::putFileContent( $pl, '/templates/html-footer.tpl', '</body></html>' );
$plRespond = static function( string $source, array $site, string $query = '' ): string {

	$request = ninoVisit( $site, '/x'. $query );
	$request['/nino/http/response']['body'] = $source;
	\Nino\Html::response( $site, $request );

	return (string) $request['/nino/http/response']['body'];
};
$plScaffold = '[template /templates/html-header]';
$plFooter = '[template /templates/html-footer]';
check( 'a page that names a look of the theme has its class on the <html>, and the ground of the look on the <body>', str_contains( $plRespond( $plScaffold. '[page look="dark"]T'. $plFooter, $pl ), '<html class="page--look-dark" lang="de"><head><title>t</title></head><body class="page--ground-dark">T' ) === true );
check( '...a page that names none has the standard of the theme, a page that names regular has none, and a page that names a look the theme has not has the standard',
	str_contains( $plRespond( $plScaffold. 'T'. $plFooter, $pl ), '<html class="page--look-narrow" lang="de">' ) === true && $plRespond( $plScaffold. '[page look="regular"]T'. $plFooter, $pl ) === "<!DOCTYPE html>\n<html lang=\"de\"><head><title>t</title></head><body>T</body></html>"
	&& str_contains( $plRespond( $plScaffold. '[page look="gone"]T'. $plFooter, $pl ), '<html class="page--look-narrow" lang="de">' ) === true );
check( '...a look that is hidden is a look that a page has all the same, and the standard has no ground of a look it is not', str_contains( $plRespond( $plScaffold. '[page look="quiet"]T'. $plFooter, $pl ), '<html class="page--look-quiet"' ) === true && str_contains( $plRespond( $plScaffold. 'T'. $plFooter, $pl ), 'page--ground' ) === false );

// A draft: the looks of the page are those of its files, and the live looks.php is not touched
$plLive = (string) file_get_contents( $plLooksFile );
$plDraftPart = $plPart;
$plDraftPart['standard'] = [ 'page' => 'dark' ];
$plDraftPart['looks']['page']['quiet']['hidden'] = false;
$plDraftPart['looks']['page']['wide'] = [ 'label' => 'Wide' ];
$plDraft = array_replace( array_filter( $plFiles, static fn( string $bytes ): bool => mb_check_encoding( $bytes, 'UTF-8' ) === true ), [ 'parts/page/part.json' => Store::form( 'parts/page/part.json', (string) json_encode( $plDraftPart ) ) ] );
$plToken = \Nino\Preview::issue( $pl, Theme::KIND, Theme::PERM, [ 'files' => $plDraft ], '', 5 );
ninoVisit( $pl, '/?'. \Nino\Preview::QUERY. '='. $plToken );
$plDrawn = \Nino\Components::pageLooks( $pl );
check( 'a request that holds a draft has the looks of the page of the draft: the look it adds, its standard, and no hidden look where the draft hides none - and live/looks.php is as it was',
	array_keys( $plDrawn['looks'] ) === [ 'dark', 'narrow', 'quiet', 'wide' ] && $plDrawn['standard'] === 'dark' && $plDrawn['hidden'] === [] && $plDrawn['grounds'] === [ 'dark' => 'dark' ] && (string) file_get_contents( $plLooksFile ) === $plLive );
ninoVisit( $pl, '/' );
check( 'the next request that holds none has the looks of live/looks.php', \Nino\Components::pageLooks( $pl )['standard'] === 'narrow' && \Nino\Components::pageLooks( $pl )['hidden'] === [ 'quiet' ] );

// What the kernel refuses, the build and the import do not take: css of a look of the page that is not held to its class, a standard that is no look
$plBefore = themeTree( $plPrivate. '/data/theme/current' );
foreach( [
	'an element'								=> [ 'parts/page/looks/page.dark.css', ".page--look-dark .a { color: red; }\nbody { margin: 0; }\n" ],
	'the class of another look'	=> [ 'parts/page/looks/page.dark.css', ".page--look-narrow .a { color: red; }\n" ],
	'the :root alone'						=> [ 'parts/page/looks/page.dark.css', ":root { color-scheme: dark; }\n" ],
	'a token of the page'				=> [ 'parts/page/looks/page.dark.css', ":root.page--look-dark { --page-width: 5rem; }\n" ],
] as $label => [ $path, $css ] ) {

	$refused = Theme::write( $pl, [ $path => $css ], Theme::stamp( $pl ) );
	check( 'css of a look of the page with '. $label. ' is refused as page-look-css with its file, and nothing is written', ( $refused['problem']['code'] ?? '' ) === 'page-look-css' && ( $refused['problem']['path'] ?? '' ) === $path && Theme::why( $refused['problem'] ) !== '' && themeTree( $plPrivate. '/data/theme/current' ) === $plBefore );
}

$plWrong = $plPart;
$plWrong['standard'] = [ 'page' => 'gone' ];
$plRefused = Theme::write( $pl, [ 'parts/page/part.json' => $json( $plWrong ) ], Theme::stamp( $pl ) );
check( 'a standard of the page that is no look of it is refused, and nothing is written', ( $plRefused['problem']['code'] ?? '' ) === 'page-standard' && themeTree( $plPrivate. '/data/theme/current' ) === $plBefore );

$plBadPack = $plFiles;
$plBadPack['parts/page/looks/page.dark.css'] = "body { margin: 0; }\n";
$plBadPack['theme.json'] = $json( [ 'key' => 'pl-bad', 'version' => '1.0.0', 'name' => $words( 'Bad', 'Bad' ), 'description' => $words( 'Bad', 'Bad' ), 'license' => 'MIT' ] );
check( 'and a theme that is unpacked with such css is refused, whole', ( Theme::unpack( $pl, (string) \Nino\Archive::write( 'pl-bad', $plBadPack, 3000, \Nino\Blocks::MAX_PICTURE, \Nino\Packages::LIMITS['theme']['bytes'], 0 ) )['problem']['code'] ?? '' ) !== '' && is_dir( $plPrivate. '/data/theme/own/pl-bad' ) === false );

// The compiler holds the css to the rule as well, for a set of files that nobody checked: the look is named, its css is not written
$plUnchecked = Compiler::compile( $pl, array_replace( $plFiles, [ 'parts/page/looks/page.dark.css' => "body { margin: 0; }\n" ] ) );
check( 'css of a look of the page that breaks the rule is not written by the compiler, and is named with its look', str_contains( $plUnchecked['css'], '/* page look dark */' ) === false && str_contains( $plUnchecked['css'], 'body { margin: 0; }' ) === false && str_contains( $plUnchecked['css'], '/* page look narrow */' ) === true
	&& in_array( [ 'part' => 'page', 'token' => 'css', 'value' => 'dark', 'why' => 'value', 'look' => 'page.dark' ], $plUnchecked['dropped'], true ) === true );

// The pages that are kept have the class of the look: a build that changes the looks leaves none of them. A build that changes the stylesheet only leaves them
\Nino\Filesystem::putFileContent( $pl, '/data/cache/kept.php', [ 'expires' => time() + 600, 'body' => 'x' ] );
Theme::write( $pl, [ 'theme.css' => ".theme-note { color: red; }\n" ], Theme::stamp( $pl ) );
check( 'a build that changes the stylesheet and not the looks leaves the pages the cache keeps', is_file( $plPrivate. '/data/cache/kept.php' ) === true );
$plStandard = $plPart;
$plStandard['standard'] = [ 'page' => 'dark' ];
$plMoved = Theme::write( $pl, [ 'parts/page/part.json' => $json( $plStandard ) ], Theme::stamp( $pl ) );
check( 'a build that changes the standard look of the page takes the pages the cache keeps, as the build that changes the look of a component does - the class is in the page that is kept', $plMoved['problem'] === null && is_file( $plPrivate. '/data/cache/kept.php' ) === false && \Nino\Components::pageLooks( $pl )['standard'] === 'dark' );
\Nino\Filesystem::putFileContent( $pl, '/data/cache/kept.php', [ 'expires' => time() + 600, 'body' => 'x' ] );
Theme::write( $pl, [ 'parts/page/part.json' => $json( $plPart ) ], Theme::stamp( $pl ) );
check( '...as does the one that changes a look of the page that is no standard: its label, its ground, whether it is hidden', is_file( $plPrivate. '/data/cache/kept.php' ) === false && \Nino\Components::pageLooks( $pl )['standard'] === 'narrow' );
$plRegular = $plPart;
$plRegular['standard'] = [ 'page' => 'regular' ];
$plRegularPut = Theme::write( $pl, [ 'parts/page/part.json' => $json( $plRegular ) ], Theme::stamp( $pl ) );
check( 'a standard of the page that is regular is built as it is and dropped nowhere: the page has no schema, and regular is its own look',
	$plRegularPut['problem'] === null && array_filter( Theme::report( $pl )['dropped'] ?? [], static fn( array $row ): bool => ( $row['why'] ?? '' ) === 'standard' ) === [] && \Nino\Components::pageLooks( $pl )['standard'] === 'regular' );
Theme::write( $pl, [ 'parts/page/part.json' => $json( $plPart ) ], Theme::stamp( $pl ) );

// A page that names a look the new theme has not: the activation says so, and says how many pages. regular is no look the theme has to have
$plAsked = true;
\Nino\Callbacks::registerCallback( $pl, Theme::USES, static function( array &$appData, mixed &$answer = null ) use ( &$plAsked ): array {

	return $plAsked === false ? ( is_array( $answer ) === true ? $answer : [] ) : [ 'looks' => [ 'page' => [
		'narrow' => [ 'pages' => 2, 'frames' => 0 ], 'quiet' => [ 'pages' => 1, 'frames' => 0 ], 'gone' => [ 'pages' => 0, 'frames' => 0 ], 'regular' => [ 'pages' => 5, 'frames' => 0 ], 'wide' => [ 'pages' => 0, 'frames' => 0, 'other' => 3 ],
	] ] ];
} );
$plPlain = themeFiles( 'pl-plain' );
themeOwn( $plPrivate, 'pl-plain', $plPlain );
$plSwitched = Theme::activate( $pl, 'own', 'pl-plain', Theme::stamp( $pl ) );
check( 'a theme that has no looks of the page, activated where pages name them, names them as unmet - the look, the pages - and not regular, nor a look no page names; the page has the standard, which is regular',
	$plSwitched['problem'] === null && $plSwitched['unmet']['looks'] === [ [ 'component' => 'page', 'look' => 'narrow', 'pages' => 2, 'frames' => 0 ], [ 'component' => 'page', 'look' => 'quiet', 'pages' => 1, 'frames' => 0 ], [ 'component' => 'page', 'look' => 'wide', 'pages' => 3, 'frames' => 0 ] ]
	&& \Nino\Components::pageLooks( $pl ) === [ 'standard' => 'regular', 'looks' => [], 'grounds' => [], 'hidden' => [] ] );

themeOwn( $plPrivate, 'pl-looked', array_replace( $plFiles, [ 'theme.json' => $json( [ 'key' => 'pl-looked', 'version' => '1.0.0', 'name' => $words( 'Looked', 'Looked' ), 'description' => $words( 'Looked', 'Looked' ), 'license' => 'MIT' ] ) ] ) );
$plSwitched = Theme::activate( $pl, 'own', 'pl-looked', Theme::stamp( $pl ) );
check( 'a theme that has them names only the look it has not', $plSwitched['problem'] === null && $plSwitched['unmet']['looks'] === [ [ 'component' => 'page', 'look' => 'wide', 'pages' => 3, 'frames' => 0 ] ] );
$plAsked = false;

// What is taken: a look of the page - a file and an entry - and the part of the page
$plSrc = themeFiles( 'pl-src', '2.0.0', 'S' );
$plSrcPart = (array) json_decode( $plSrc['parts/page/part.json'], true );
$plSrcPart['looks']['page'] = [
	'wide'		=> [ 'label' => $words( 'Breit', 'Wide' ), 'ground' => 'tint', 'hidden' => true ],
	'tight'	=> [ 'label' => 'Tight', 'tokens' => [ 'width' => '60%' ] ],
];
$plSrcPart['standard'] = [ 'page' => 'wide' ];
$plSrc['parts/page/part.json'] = Store::form( 'parts/page/part.json', (string) json_encode( $plSrcPart ) );
$plSrc['parts/page/looks/page.wide.css'] = ".page--look-wide .section-wrap { padding: 0; }\n";
themeOwn( $plPrivate, 'pl-src', $plSrc );
Theme::activate( $pl, 'own', 'pl-plain', Theme::stamp( $pl ) );
$plRead = Theme::sourceParts( $pl, 'own', 'pl-src' );
check( 'the reader lists the part of a source for the page apart from its groups: its contract, its tokens counted, its standard and the looks of the page as words; a source with no such part has none',
	$plRead['problem'] === null && array_column( $plRead['parts'], 'group' ) === [ 'probe', 'section' ] && ( $plRead['page']['group'] ?? '' ) === 'page' && $plRead['page']['contract'] === 'kernel@^2.0' && $plRead['page']['standard'] === [ 'page' => 'wide' ]
	&& array_map( static fn( array $look ): string => $look['component']. '.'. $look['look'], $plRead['page']['looks'] ) === [ 'page.tight', 'page.wide' ] && $plRead['page']['css'] === false );

$plId = States::ids( $pl );
$plTake = Theme::take( $pl, 'own', 'pl-src', 'parts/page/looks/page.wide.css', Theme::stamp( $pl ) );
$plEntry = (array) ( ( (array) json_decode( Theme::current( $pl )['files']['parts/page/part.json'], true ) )['looks']['page']['wide'] ?? [] );
check( 'a look of the page is taken as a look of a component is, soft: its file and its entry with the label, the ground, the hidden mark and where it comes from; the part keeps its tokens and has no standard it was not given',
	$plTake['problem'] === null && $plTake['hard'] === false && States::ids( $pl ) === $plId && ( Theme::current( $pl )['files']['parts/page/looks/page.wide.css'] ?? '' ) === $plSrc['parts/page/looks/page.wide.css']
	&& array_values( array_diff( array_keys( $plEntry ), [ 'ground', 'hidden', 'label', 'source' ] ) ) === [] && count( $plEntry ) === 4 && $plEntry['ground'] === 'tint' && $plEntry['source']['theme'] === 'pl-src' && isset( json_decode( Theme::current( $pl )['files']['parts/page/part.json'], true )['tokens']['motion'] ) === true
	&& isset( json_decode( Theme::current( $pl )['files']['parts/page/part.json'], true )['standard'] ) === false && ( \Nino\Components::pageLooks( $pl )['looks']['wide'] ?? null ) === $words( 'Breit', 'Wide' ) && \Nino\Components::pageLooks( $pl )['hidden'] === [ 'wide' ] && \Nino\Components::pageLooks( $pl )['grounds'] === [ 'wide' => 'tint' ] );
check( 'a word that is taken is exists, and with replace the look is taken as the source has it',
	( Theme::take( $pl, 'own', 'pl-src', 'parts/page/looks/page.wide.css', Theme::stamp( $pl ) )['problem']['code'] ?? '' ) === 'exists' && Theme::take( $pl, 'own', 'pl-src', 'parts/page/looks/page.wide.css', Theme::stamp( $pl ), false, 'replace' )['problem'] === null );
$plTight = Theme::take( $pl, 'own', 'pl-src', 'parts/page/looks/page.tight.css', Theme::stamp( $pl ) );
check( 'a look of the page that has tokens and no file is taken: the entry, and no file; the page has the look, and its rule', $plTight['problem'] === null && isset( Theme::current( $pl )['files']['parts/page/looks/page.tight.css'] ) === false
	&& str_contains( (string) file_get_contents( $plSheet ), ":root.page--look-tight {\n\t--page-width: calc( ( 72rem ) * 0.6 );\n}" ) === true && array_key_exists( 'tight', \Nino\Components::pageLooks( $pl )['looks'] ) === true );
check( 'a look of the page that the source has not is missing, and a path of the page with the component of a group, or of a group with the page, is nothing to take',
	( Theme::take( $pl, 'own', 'pl-src', 'parts/page/looks/page.none.css', Theme::stamp( $pl ) )['problem']['code'] ?? '' ) === 'missing' && ( Theme::take( $pl, 'own', 'pl-src', 'parts/page/looks/section-wrap.band.css', Theme::stamp( $pl ) )['problem']['code'] ?? '' ) === 'unknown'
	&& ( Theme::take( $pl, 'own', 'pl-src', 'parts/section/looks/page.wide.css', Theme::stamp( $pl ) )['problem']['code'] ?? '' ) === 'unknown' );

$plMine = (array) json_decode( Theme::current( $pl )['files']['parts/page/part.json'], true );
$plMine['looks']['page']['mine'] = [ 'label' => 'Mine' ];
Theme::write( $pl, [ 'parts/page/part.json' => $json( $plMine ), 'parts/page/looks/page.mine.css' => ".page--look-mine .a { margin: 0; }\n" ], Theme::stamp( $pl ) );
$plId = States::ids( $pl );
$plWhole = Theme::take( $pl, 'own', 'pl-src', 'parts/page', Theme::stamp( $pl ) );
$plNow = (array) json_decode( Theme::current( $pl )['files']['parts/page/part.json'], true );
check( 'the part of the page is taken as the part of a group is, hard: a state is saved first, the part is the source\'s, each look of it saying where it comes from, and what the working theme had of the page and the source has not is gone',
	$plWhole['problem'] === null && $plWhole['hard'] === true && $plWhole['state'] !== '' && count( States::ids( $pl ) ) === count( $plId ) + 1 && $plNow['looks']['page']['wide']['source']['theme'] === 'pl-src' && isset( $plNow['source'] ) === false && array_keys( $plNow['looks']['page'] ) === [ 'tight', 'wide' ] && $plNow['standard'] === [ 'page' => 'wide' ]
	&& isset( Theme::current( $pl )['files']['parts/page/looks/page.mine.css'] ) === false && $plWhole['part']['word'] === 'applies' && \Nino\Components::pageLooks( $pl )['standard'] === 'wide' );

ninoVisit( $pl, '/' );
check( 'no section of the looks of the page raised a warning', ninoWarnings() === [] );

echo "\nV. The additions of a part\n";

$mo = ninoSandbox( 'theme-mods' );
$moPrivate = ninoSandboxDir( $mo ). '/private';
$moSheet = $moPrivate. '/assets/theme.css';
$moLooksFile = $moPrivate. '/data/theme/live/looks.php';

foreach( [ 'basis', 'design', 'probe', 'theme' ] as $key )
	\Nino\Features::activate( $mo, $key );

$mo['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $mo, '/config.php', [] )['/nino/modules'] ?? [] );
themeRestart( $mo );
\Nino\Csrf::init( $mo );
\Nino\Modules\Template::init( $mo );
ninoWarnings();

// The additions of the button, written in the order of the file that is not the order of the axes: type (caps) before corner (pill). The theme has a look of the button with a file and a look of the
// section, whose group sorts behind the button's, so that the place of the rules of the additions is behind the looks of every group, not of their own
$moFiles = themeFiles( 'probe-mods' );
$moFiles['parts/button/part.json'] = $json( [ 'contract' => 'basis@^1.0', 'tokens' => [], 'looks' => [ 'button' => [ 'card' => [ 'label' => 'Card', 'tokens' => [ 'button.radius' => '200%' ] ] ] ], 'mods' => [ 'button' => [
	'caps'	=> [ 'tokens' => [ 'button.transform' => 'uppercase' ] ],
	'pill'	=> [ 'tokens' => [ 'button.radius' => '999px' ] ],
] ] ] );
$moFiles['parts/button/looks/button.card.css'] = ".button--look-card { box-shadow: none; }\n";
// A build of exactly these files: the folder of the working theme is emptied first, as a write only adds to what is there
$moBuild = static function( array $files ) use ( &$mo, $moPrivate ): array {

	themeRemove( $moPrivate. '/data/theme/current' );
	$put = Theme::write( $mo, $files, Theme::stamp( $mo ) );

	// The looks of the theme are read once for a request: the next one reads the file that was just made
	unset( $mo['./nino/theme/looks'] );

	return $put;
};
$moPut = $moBuild( $moFiles );
themeRestart( $mo );
$moCss = (string) file_get_contents( $moSheet );
$moReport = Theme::report( $mo );
$moRule = static function( string $css, string $component, string $word ): string {

	preg_match( '/\/\* mod '. preg_quote( $component. '.'. $word, '/' ). ' \*\/\n(\.'. preg_quote( $component. '--mod-'. $word, '/' ). ' \{\n(?:\t[^\n]*\n)*\})/', $css, $found );

	return $found[1] ?? '';
};

check( 'a theme with additions is a theme to the kernel, builds, and reports nothing left out', \Nino\Packages::check( $mo, 'theme', $moFiles ) === null && $moPut['problem'] === null && Compiler::isOwn( $moCss ) === true && $moReport['dropped'] === [] );
check( 'each addition has a rule of its own under the class <component>--mod-<word> that sets the tokens it names, written as the tokens of a look are',
	$moRule( $moCss, 'button', 'pill' ) === ".button--mod-pill {\n\t--button-radius: 999px;\n}" && $moRule( $moCss, 'button', 'caps' ) === ".button--mod-caps {\n\t--button-transform: uppercase;\n}" );

$moOrder = [ strpos( $moCss, '/* look button.card */' ), strpos( $moCss, '/* look section-wrap.band */' ), strpos( $moCss, '/* mod button.pill */' ), strpos( $moCss, '/* mod button.caps */' ), strpos( $moCss, '/* theme.css */' ) ];
check( 'the rules of the additions stand behind the sections of all looks of every group - the looks of a group that sorts after the button as well - and before the theme.css, in the order of the axes of the kernel (corner, then type) and not of the file',
	min( $moOrder ) > 0 && $moOrder === array_values( $moOrder ) && $moOrder[0] < $moOrder[1] && $moOrder[1] < $moOrder[2] && $moOrder[2] < $moOrder[3] && $moOrder[3] < $moOrder[4] );

$moLooks = include $moLooksFile;
check( 'looks.php has the words of the additions of a component in the order of the axes, after the looks of the entry; a component with no addition has no such key',
	$moLooks['button'] === [ 'looks' => [ 'card' => 'Card' ], 'mods' => [ 'pill', 'caps' ] ] && array_key_exists( 'mods', $moLooks['section-wrap'] ) === false );

// The kernel is answered from it, the word of a look that sets none stays; the hook of the looks adds to what an earlier callback gave and leaves out a word that is none of the additions of the kernel
$moAsked = [ 'name' => 'button', 'looks' => [ 'regular' ], 'standard' => 'regular', 'labels' => [] ];
check( 'the hook of the looks answers the additions of the theme behind those an earlier callback gave, a word that is none of the additions is not passed on, and a component with none has no key',
	Theme::looks( $mo, $moAsked )['mods'] === [ 'pill', 'caps' ] && Theme::looks( $mo, [ 'mods' => [ 'dense', 'pill' ] ] + $moAsked )['mods'] === [ 'dense', 'pill', 'caps' ]
	&& array_key_exists( 'mods', Theme::looks( $mo, [ 'name' => 'section-wrap' ] + $moAsked ) ) === false && \Nino\Components::looks( $mo, 'button' )['mods'] === [ 'pill', 'caps' ] && ninoWarnings() === [] );

// A component that has additions and no look: the entry stands and the early return of the hook does not swallow it
$moOnly = $moFiles;
$moOnly['parts/button/part.json'] = $json( [ 'contract' => 'basis@^1.0', 'tokens' => [], 'mods' => [ 'button' => [ 'pill' => [ 'tokens' => [ 'button.radius' => '999px' ] ] ] ] ] );
unset( $moOnly['parts/button/looks/button.card.css'] );
$moOnlyPut = $moBuild( $moOnly );
themeRestart( $mo );
$moOnlyLooks = include $moLooksFile;
check( 'a component that has additions and no look has an entry in looks.php with no looks, and the kernel is answered the additions all the same',
	$moOnlyPut['problem'] === null && $moOnlyLooks['button'] === [ 'looks' => [], 'mods' => [ 'pill' ] ] && Theme::looks( $mo, $moAsked ) == [ 'looks' => [ 'regular' ], 'standard' => 'regular', 'labels' => [], 'grounds' => [], 'mods' => [ 'pill' ], 'name' => 'button' ]
	&& \Nino\Components::looks( $mo, 'button' ) === [ 'standard' => 'regular', 'looks' => [ 'regular' => null ], 'grounds' => [], 'mods' => [ 'pill' ] ] );

// The call: the class of each addition the theme has, in the order of the axes, and none for a word the theme lacks
// By reference: the project changes with each build below, and a function that took a copy of it would draw by the looks of the day it was made
$moDraw = static function( string $call ) use ( &$mo ): string {
	return \Nino\Html::renderSource( $mo, $call, \Nino\Html::context( $mo ) );
};
check( 'a call that names the additions draws a class for each one the live theme has, in the order of the axes and not of the call, and no class for a word it lacks; the rule of the class is in the stylesheet that is served',
	$moDraw( '[button text="Go" mod="pill"]' ) === '<span class="button button--mod-pill">Go</span>' && $moDraw( '[button text="Go" mod="bold pill"]' ) === '<span class="button button--mod-pill">Go</span>'
	&& $moDraw( '[button text="Go" mod="caps pill"]' ) === '<span class="button button--mod-pill">Go</span>' && str_contains( (string) file_get_contents( $moSheet ), '.button--mod-pill {' ) === true );

$moBuild( $moFiles );
themeRestart( $mo );
check( 'with both additions the class of the corner comes before the class of the type, whatever the call has first; the same word twice is drawn once',
	$moDraw( '[button text="Go" mod="caps pill"]' ) === '<span class="button button--mod-pill button--mod-caps">Go</span>' && $moDraw( '[button text="Go" mod="pill caps"]' ) === '<span class="button button--mod-pill button--mod-caps">Go</span>'
	&& $moDraw( '[button text="Go" look="card" mod="caps caps"]' ) === '<span class="button button--look-card button--mod-caps">Go</span>' && $moDraw( '[button text="Go"]' ) === '<span class="button">Go</span>' );

// A looks.php that names a word that is none of the additions of the kernel beside good ones: the hook passes on the good ones only - the kernel takes an answer that holds a foreign word for no list
// at all and the component would lose every addition - and the call draws them
$moLooksText = (string) file_get_contents( $moLooksFile );
file_put_contents( $moLooksFile, "<?php return [ 'button' => [ 'looks' => [], 'mods' => [ 'pill', 'glow', 'caps' ] ] ];" );
unset( $mo['./nino/theme/looks'] );
ninoWarnings();
check( 'a word of mods in looks.php that is none of the additions of the kernel is not passed on, and the others are: the answer of the hook, and the class of each in a call, without a warning',
	Theme::looks( $mo, $moAsked )['mods'] === [ 'pill', 'caps' ] && $moDraw( '[button text="Go" mod="caps pill glow"]' ) === '<span class="button button--mod-pill button--mod-caps">Go</span>' && ninoWarnings() === [] );
file_put_contents( $moLooksFile, $moLooksText );
unset( $mo['./nino/theme/looks'] );

// What a token does not take is left out and named under mod, the other values of the addition stay, and an addition with nothing that can be written has no rule; additions are no looks, so the eight of the looks is not theirs
$moDrop = $moFiles;
unset( $moDrop['parts/button/looks/button.card.css'] );
$moDrop['parts/button/part.json'] = $json( [ 'contract' => 'basis@^1.0', 'tokens' => [], 'mods' => [ 'button' => [
	'bold'	=> [ 'tokens' => [ 'button.weight' => '650', 'button.space' => '2rem', 'button.nothing' => '1' ] ],
	'quiet'	=> [ 'tokens' => [ 'button.transform' => 'sideways' ] ],
] ] ] );
$moDropPut = $moBuild( $moDrop );
$moDropCss = (string) file_get_contents( $moSheet );
check( 'a value its token does not take and a token the group has not are left out and named with the addition under the key mod, as they are with a look; the values that can be written stay; an addition with none has no rule',
	\Nino\Packages::check( $mo, 'theme', $moDrop ) === null && $moDropPut['problem'] === null && Theme::report( $mo )['dropped'] === [
		[ 'part' => 'button', 'token' => 'button.nothing', 'value' => '1', 'why' => 'token', 'mod' => 'button.bold' ], [ 'part' => 'button', 'token' => 'button.weight', 'value' => '650', 'why' => 'value', 'mod' => 'button.bold' ],
		[ 'part' => 'button', 'token' => 'button.transform', 'value' => 'sideways', 'why' => 'value', 'mod' => 'button.quiet' ],
	] && str_contains( $moRule( $moDropCss, 'button', 'bold' ), '--button-space: calc( 2rem * var(--brand-scale-space) );' ) === true && str_contains( $moDropCss, '.button--mod-quiet' ) === false
	&& ( include $moLooksFile )['button']['mods'] === [ 'bold', 'quiet' ] );

// A standard that names the word of an addition is a standard that is no look: it is left out and named as any standard that is none, and the addition is never made a look - no class of a look, no standard in looks.php
$moStandard = $moFiles;
unset( $moStandard['parts/button/looks/button.card.css'] );
$moStandard['parts/button/part.json'] = $json( [ 'contract' => 'basis@^1.0', 'tokens' => [], 'standard' => [ 'button' => 'caps' ], 'mods' => [ 'button' => [ 'caps' => [ 'tokens' => [ 'button.transform' => 'uppercase' ] ] ] ] ] );
$moStandardPut = $moBuild( $moStandard );
themeRestart( $mo );
check( 'a standard look that is the word of an addition is dropped as a standard that is none; the addition stays an addition: the class of a look is not written, looks.php has no standard, and a call draws no look',
	$moStandardPut['problem'] === null && Theme::report( $mo )['dropped'] === [ [ 'part' => 'button', 'token' => 'button', 'value' => 'caps', 'why' => 'standard' ] ] && str_contains( (string) file_get_contents( $moSheet ), '--look-caps' ) === false
	&& ( include $moLooksFile )['button'] === [ 'looks' => [], 'mods' => [ 'caps' ] ] && $moDraw( '[button text="Go" mod="caps"]' ) === '<span class="button button--mod-caps">Go</span>' );

// The additions that depend on a value that an addition sets are worked out under the class as the tokens of a look are: the tokens that read the one the addition sets are repeated there
$moRead = $moFiles;
unset( $moRead['parts/button/looks/button.card.css'] );
$moRead['parts/button/part.json'] = $json( [ 'contract' => 'basis@^1.0', 'tokens' => [], 'mods' => [ 'button' => [ 'large' => [ 'tokens' => [ 'button.size' => '120%' ] ] ] ] ] );
$moBuild( $moRead );
check( 'the tokens that are worked out from a token an addition sets are written under its class as well, as for a look', str_contains( $moRule( (string) file_get_contents( $moSheet ), 'button', 'large' ), "\n\t--button-size-l: calc( var(--button-size) * 1.125 );\n" ) === true
	&& str_contains( $moRule( (string) file_get_contents( $moSheet ), 'button', 'large' ), "\n\t--button-size-s: calc( var(--button-size) * .875 );\n" ) === true );

// A theme without additions is built to the same bytes: an empty mods adds nothing - no rule, no key in looks.php, no comment
$plainFiles = $moFiles;
$plainFiles['parts/button/part.json'] = $json( [ 'contract' => 'basis@^1.0', 'tokens' => [], 'looks' => [ 'button' => [ 'card' => [ 'label' => 'Card', 'tokens' => [ 'button.radius' => '200%' ] ] ] ] ] );
$moBuild( $plainFiles );
$plainCss = (string) file_get_contents( $moSheet );
$plainLooks = (string) file_get_contents( $moLooksFile );
$emptyFiles = $plainFiles;
$emptyFiles['parts/button/part.json'] = $json( [ 'contract' => 'basis@^1.0', 'tokens' => [], 'looks' => [ 'button' => [ 'card' => [ 'label' => 'Card', 'tokens' => [ 'button.radius' => '200%' ] ] ] ], 'mods' => [] ] );
$moBuild( $emptyFiles );
check( 'a theme without additions - and one whose mods is empty - is built to the same bytes: the stylesheet and looks.php hold no mark of them',
	$plainCss === (string) file_get_contents( $moSheet ) && $plainLooks === (string) file_get_contents( $moLooksFile ) && str_contains( $plainCss, '--mod-' ) === false && str_contains( $plainLooks, 'mods' ) === false && Compiler::isOwn( $plainCss ) === true );

// The form of a part.json: mods after source, an empty one - and the component of it - stays a map
$moForm = (array) json_decode( Store::form( 'parts/button/part.json', '{"note":"x","mods":{"button":{"pill":{"tokens":{"button.radius":"999px"}}}},"source":{"theme":"a"},"standard":{},"looks":{},"tokens":{},"contract":"basis@^1.0"}' ), true );
check( 'the form of a part.json puts the additions after the source and before a key it does not know, and an empty mods, or one with a component that has none, is an object and not a list',
	array_keys( $moForm ) === [ 'contract', 'tokens', 'looks', 'standard', 'source', 'mods', 'note' ] && str_contains( Store::form( 'parts/button/part.json', '{"contract":"basis@^1.0","mods":{}}' ), '"mods": {}' ) === true
	&& str_contains( Store::form( 'parts/button/part.json', '{"contract":"basis@^1.0","mods":{"button":{}}}' ), '"button": {}' ) === true );

// The additions of a part stand by component and word, the tokens of an addition by name, as the looks do: the same additions written in another order are the same bytes
$moOrdered = Store::form( 'parts/button/part.json', '{"contract":"basis@^1.0","mods":{"button-group":{"round":{"tokens":{"button-group.gap":"1rem"}}},"button":{"pill":{"tokens":{"button.radius":"999px","button.height":"125%"}},"caps":{"tokens":{"button.transform":"uppercase","button.tracking":"1px"}}}}}' );
$moMixed = (array) json_decode( $moOrdered, true );
check( 'the form of a part.json sorts the additions by component and word and the tokens of each by name, and the form of that form is the same bytes',
	array_keys( $moMixed['mods'] ) === [ 'button', 'button-group' ] && array_keys( $moMixed['mods']['button'] ) === [ 'caps', 'pill' ] && array_keys( $moMixed['mods']['button']['pill']['tokens'] ) === [ 'button.height', 'button.radius' ]
	&& array_keys( $moMixed['mods']['button']['caps']['tokens'] ) === [ 'button.tracking', 'button.transform' ] && Store::form( 'parts/button/part.json', $moOrdered ) === $moOrdered
	&& Store::form( 'parts/button/part.json', '{"contract":"basis@^1.0","mods":{"button":{"caps":{"tokens":{"button.tracking":"1px","button.transform":"uppercase"}},"pill":{"tokens":{"button.height":"125%","button.radius":"999px"}}},"button-group":{"round":{"tokens":{"button-group.gap":"1rem"}}}}}' ) === $moOrdered );

check( 'no section of the additions raised a warning', ninoWarnings() === [] );

// ---------------------------------------------------------------------------------------------------------------------------------
echo "\nW. The tokens of the page that a feature brings\n";

// A feature of this run that names tokens of the page: the catalogue has none, so it is made in the directory of the run
$pfDir = $features. '/Reveal';
mkdir( $pfDir, 0755, true );
file_put_contents( $pfDir. '/feature.php', '<?php return '. var_export( [
	'key' => 'reveal', 'name' => $words( 'Einblenden', 'Reveal' ), 'description' => $words( 'Tokens der Seite.', 'Tokens of the page.' ), 'category' => 'content', 'version' => '1.0.0',
	'page' => [
		'image' => [ 'kind' => 'choice', 'label' => $words( 'Bild', 'Image' ), 'value' => 'rise', 'options' => [ 'rise' => $words( 'Aufsteigen', 'Rise' ), 'fade' => $words( 'Blenden', 'Fade' ) ] ],
		'pace' => [ 'kind' => 'number', 'label' => $words( 'Tempo', 'Pace' ), 'value' => '1', 'min' => 1, 'max' => 8, 'step' => .5 ],
	],
], true ). ';' );
file_put_contents( $pfDir. '/Reveal.php', "<?php\nnamespace Nino\\Modules {\n\tclass Reveal {\n\t}\n}\n" );

$pf = ninoSandbox( 'theme-page-feature' );

foreach( [ 'basis', 'design', 'theme' ] as $key )
	\Nino\Features::activate( $pf, $key );

// The stamp of the working theme of a project that has no feature with tokens of the page
$pfStamp = Theme::stamp( $pf );
\Nino\Features::activate( $pf, 'reveal' );

$pf['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $pf, '/config.php', [] )['/nino/modules'] ?? [] );
\Nino\Features::registerPage( $pf );
ninoWarnings();

/** The state of the feature as the next request reads it: the modules the project lists, and what the features that are on name of the page */
$pfBoot = static function( array &$appData, array $modules ): void {

	$appData['/nino/modules'] = $modules;
	unset( $appData['./nino/features/listed'] );
	\Nino\Features::registerPage( $appData );
};
$pfModules = $pf['/nino/modules'];

$pfFiles = themeFiles( 'probe-feature' );
$pfPart = (array) json_decode( $pfFiles['parts/page/part.json'], true );
$pfPart['tokens'] += [ 'reveal-image' => 'fade', 'reveal-pace' => '2' ];
$pfPart['looks']['page'] = [ 'calm' => [ 'label' => $words( 'Ruhig', 'Calm' ), 'tokens' => [ 'reveal-image' => 'rise', 'width' => '70%' ] ] ];
$pfFiles['parts/page/part.json'] = $json( $pfPart );
$pfNames = static fn( array $report ): array => array_map( static fn( array $one ): string => $one['token']. ( isset( $one['look'] ) === true ? '@'. $one['look'] : '' ), array_filter( $report['dropped'], static fn( array $one ): bool => $one['part'] === 'page' ) );
$pfOn = Compiler::compile( $pf, $pfFiles );
$pfOnStamp = Theme::stamp( $pf );

check( 'the page list of a project with the feature on has its tokens behind those of the kernel', array_keys( \Nino\Components::page( $pf ) ) === [ ...array_keys( \Nino\Components::PAGE ), '--page-reveal-image', '--page-reveal-pace' ] && ninoWarnings() === [] );
check( 'a theme and a look of the page that set a token of the feature are built with it: the values of the theme in the :root of the page, the value of the look in the rule of the look, and nothing of the page is dropped',
	str_contains( $pfOn['css'], "\t--page-reveal-image: fade;\n\t--page-reveal-pace: 2;\n" ) === true && str_contains( $pfOn['css'], ":root.page--look-calm {\n\t--page-width: calc( ( 72rem ) * 0.7 );\n\t--page-reveal-image: rise;\n}" ) === true && $pfNames( $pfOn ) === [] );

// The same theme with the feature off: the values stay in the files, the compiler leaves them out and names them
$pfBoot( $pf, array_values( array_diff( $pfModules, [ '\\Nino\\Modules\\Reveal' ] ) ) );
$pfOff = Compiler::compile( $pf, $pfFiles );
check( 'with the feature off the values of its tokens - of the theme and of the look - are left out of the stylesheet and named, the rest of the part is written, and the page list is the list of the kernel',
	\Nino\Components::page( $pf ) === \Nino\Components::PAGE && str_contains( $pfOff['css'], 'reveal' ) === false && $pfNames( $pfOff ) === [ 'reveal-image', 'reveal-pace', 'reveal-image@page.calm' ]
	&& str_contains( $pfOff['css'], ":root.page--look-calm {\n\t--page-width: calc( ( 72rem ) * 0.7 );\n}" ) === true && str_contains( $pfOff['css'], '--page-radius' ) === true );
check( '...the files of the theme are not changed by it: the part of the page still says the values', ( (array) json_decode( $pfFiles['parts/page/part.json'], true ) )['tokens']['reveal-image'] === 'fade' );

// Switched on once more: no change of the files is needed
$pfBoot( $pf, $pfModules );
check( 'with the feature switched on once more the same files are built as they were the first time, byte for byte', Compiler::compile( $pf, $pfFiles )['css'] === $pfOn['css'] );

// Removed: the class is still listed, the folder is gone
themeRemove( $pfDir );
$pfBoot( $pf, $pfModules );
$pfGone = Compiler::compile( $pf, $pfFiles );
check( 'a feature that is removed is as one that is off', \Nino\Components::page( $pf ) === \Nino\Components::PAGE && $pfGone['css'] === $pfOff['css'] && $pfNames( $pfGone ) === $pfNames( $pfOff ) );
check( '...and the stamp of the working theme is then the one it had before the feature was switched on, and it differs from it while the feature is on', Theme::stamp( $pf ) === $pfStamp && $pfOnStamp !== $pfStamp );

// A value the kind of the token refuses is named with its reason, for a token of a feature as for one of the kernel
mkdir( $pfDir, 0755, true );
file_put_contents( $pfDir. '/feature.php', '<?php return '. var_export( [ 'key' => 'reveal', 'name' => 'Reveal', 'version' => '1.0.0', 'page' => [
	'image' => [ 'kind' => 'choice', 'label' => 'Image', 'value' => 'rise', 'options' => [ 'rise' => 'Rise', 'zoom' => 'Zoom' ] ],
	'pace' => [ 'kind' => 'number', 'label' => 'Pace', 'value' => '1', 'min' => 1, 'max' => 8, 'step' => .5 ],
] ], true ). ';' );
file_put_contents( $pfDir. '/Reveal.php', "<?php\nnamespace Nino\\Modules {\n\tclass Reveal {\n\t}\n}\n" );
$pfBoot( $pf, $pfModules );
$pfWord = Compiler::compile( $pf, $pfFiles );
check( 'a feature that changes the words of a token in its manifest, with the same tokens, moves the stamp of the working theme, so that the next request of the workbench builds',
	array_keys( array_diff_key( \Nino\Components::page( $pf ), \Nino\Components::PAGE ) ) === [ '--page-reveal-image', '--page-reveal-pace' ] && Theme::stamp( $pf ) !== $pfOnStamp );
check( 'a word of the choice that the feature has dropped is no value of it: the value is left out and named with the reason value, and the value that is still a word is written',
	in_array( [ 'part' => 'page', 'token' => 'reveal-image', 'value' => 'fade', 'why' => 'value' ], $pfWord['dropped'], true ) === true && str_contains( $pfWord['css'], '--page-reveal-image: fade' ) === false && str_contains( $pfWord['css'], "\t--page-reveal-pace: 2;\n" ) === true
	&& str_contains( $pfWord['css'], ":root.page--look-calm {\n\t--page-width: calc( ( 72rem ) * 0.7 );\n\t--page-reveal-image: rise;\n}" ) === true );

// A theme that sets nothing of a feature is the same bytes whether the feature is on or not
$pfPlain = themeFiles( 'probe-feature-plain' );
$pfBoot( $pf, $pfModules );
$pfPlainOn = Compiler::compile( $pf, $pfPlain )['css'];
$pfBoot( $pf, array_values( array_diff( $pfModules, [ '\\Nino\\Modules\\Reveal' ] ) ) );
check( 'a theme that names no token of a feature is built to the same stylesheet with the feature on and with it off', Compiler::compile( $pf, $pfPlain )['css'] === $pfPlainOn );

check( 'no section of the tokens of a feature raised a warning', ninoWarnings() === [] );

// Nothing the theme says of itself is a fault of the kernel's reading: not a single warning of the whole suite
check( 'the kernel read the blocks of the long name without a word, and no section of this suite raised a warning', ninoWarnings() === [] );

ninoDone( $appData );
